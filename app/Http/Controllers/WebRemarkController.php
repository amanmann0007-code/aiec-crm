<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Notification;
use App\Models\Remark;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\CertificateIssuer;
use App\Services\FollowUpService;
use App\Services\GoogleChatNotifier;
use App\Services\RemarkTagService;
use App\Services\RegistrationConfirmationNotifier;
use App\Support\CustomerProfileLock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class WebRemarkController extends Controller
{
    public function storeReminder(Request $request, Customer $customer)
    {
        $this->authorizeCustomerAccess($customer);
        CustomerProfileLock::assertEditable($customer);

        $validated = $request->validate([
            'hours' => ['required', 'integer', Rule::in([1, 2, 3, 4, 5])],
        ]);

        $hours = (int) $validated['hours'];
        $actor = Auth::user();

        Notification::create([
            'user_id' => $actor->id,
            'customer_id' => $customer->id,
            'title' => 'Customer callback reminder',
            'message' => "Reminder set by {$actor->name}: call back {$customer->activitySummary()} in {$hours} " . ($hours === 1 ? 'hour' : 'hours') . '.',
            'remind_at' => now()->addHours($hours),
        ]);

        return back()->with('success', "Reminder set for {$hours} " . ($hours === 1 ? 'hour' : 'hours') . ' from now.');
    }

    public function store(Request $request, Customer $customer)
    {
        $this->authorizeCustomerAccess($customer);
        CustomerProfileLock::assertEditable($customer);

        $remarkStatusOptions = $this->remarkStatusOptions();
        $isCompleting = $request->input('status_update') === 'completed';

        if ($isCompleting && !in_array(Auth::user()->role, config('crm.completion_allowed_roles', []), true)) {
            return back()
                ->withErrors(['status_update' => 'You do not have permission to mark a customer as completed.'])
                ->withInput();
        }

        $validated = $request->validate([
            'message' => 'required|string',
            'status_update' => ['required', Rule::in($remarkStatusOptions)],
            'follow_up_date' => 'nullable|date',
            'course_completed_date' => [$isCompleting ? 'required' : 'nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'grade' => [$isCompleting ? 'required' : 'nullable', Rule::in(config('crm.certificate_grades', []))],
            'tagged_user_ids' => 'nullable|array',
            'tagged_user_ids.*' => 'exists:users,id',
        ]);

        if (Auth::user()->role === 'agent' && !empty($validated['tagged_user_ids'])) {
            $taggedUserIds = collect($validated['tagged_user_ids'])->unique()->values();
            $allowedAgentIds = $this->allowedAgentIds($customer);
            $allowedTaggedCount = User::whereIn('id', $taggedUserIds)
                ->whereIn('id', $allowedAgentIds)
                ->where('role', 'agent')
                ->where('status', 'active')
                ->count();

            if ($allowedTaggedCount !== $taggedUserIds->count()) {
                return back()
                    ->withErrors(['message' => 'Agents can only tag active agents collaborating on this case.'])
                    ->withInput();
            }
        }

        $status = $validated['status_update'];
        $requiresFollowUp = config('crm.statuses_requiring_follow_up', []);
        $noFollowUp = config('crm.statuses_no_follow_up', []);

        if (in_array($status, $noFollowUp, true)) {
            $validated['follow_up_date'] = null;
        } elseif (in_array($status, $requiresFollowUp, true) && empty($validated['follow_up_date'])) {
            return back()->withErrors(['follow_up_date' => 'Follow-up date is required for this status.'])->withInput();
        }

        [$remark, $certificate] = DB::transaction(function () use ($customer, $validated, $status, $noFollowUp) {
            $lockedCustomer = Customer::whereKey($customer->id)->lockForUpdate()->firstOrFail();
            CustomerProfileLock::assertEditable($lockedCustomer);

            $certificate = null;
            if ($status === 'completed') {
                $certificate = CertificateIssuer::issue(
                    $lockedCustomer,
                    $validated['course_completed_date'],
                    $validated['grade'],
                    Auth::user()
                );
            } else {
                $lockedCustomer->update(['status' => $status]);
                if (in_array($status, $noFollowUp, true)) {
                    $lockedCustomer->followUps()->where('status', 'pending')->update(['status' => 'done']);
                }
            }

            $remark = Remark::create([
                'customer_id' => $lockedCustomer->id,
                'user_id' => Auth::id(),
                'message' => $validated['message'],
                'status_update' => $status,
                'follow_up_date' => $validated['follow_up_date'] ?? null,
            ]);

            if (!empty($validated['follow_up_date'])) {
                FollowUpService::setNextForCustomer(
                    $lockedCustomer->id,
                    $validated['follow_up_date'],
                    $lockedCustomer->assigned_counselor_id ?: ($lockedCustomer->telecaller_id ?: Auth::id())
                );
            }

            return [$remark, $certificate];
        });

        RemarkTagService::process(
            $remark,
            $customer,
            $validated['message'],
            $validated['tagged_user_ids'] ?? [],
            Auth::user()
        );

        GoogleChatNotifier::send($this->googleChatRemarkMessage(
            Auth::user()->name,
            $customer,
            $validated['message'],
            $validated['status_update'] ?? null
        ), 'remarks');

        ActivityLogger::forCustomer(Auth::id(), 'REMARK', $customer, 'added remark');

        if ($certificate) {
            ActivityLogger::log(
                Auth::id(),
                'ISSUE_CERTIFICATE',
                'Issued certificate ' . $certificate->certificate_number . ' to ' . $certificate->candidate_name,
                $customer->id
            );

            $customer->refresh();
            app(RegistrationConfirmationNotifier::class)->sendCourseCompletionEmail($customer, $certificate);

            return redirect()->route('customers.show', $customer)->with('success', 'Certificate ' . $certificate->certificate_number . ' issued and the candidate profile is now locked.');
        }

        return back()->with('success', 'Remark added.');
    }

    private function remarkStatusOptions(): array
    {
        $options = config('crm.remark_statuses', []);

        if (!in_array(Auth::user()->role, config('crm.completion_allowed_roles', []), true)) {
            $options = array_values(array_diff($options, ['completed']));
        }

        return $options;
    }

    private function googleChatRemarkMessage(string $actorName, Customer $customer, string $message, ?string $status): string
    {
        $lines = [
            "Remark added by {$actorName}",
            'Customer: ' . $customer->activitySummary(),
            'Remark: ' . trim($message),
            'Status: ' . ($status ?: 'No status update'),
        ];

        return implode("\n", $lines);
    }

    private function authorizeCustomerAccess(Customer $customer): void
    {
        $user = Auth::user();

        if (!$user) {
            abort(403);
        }

        if (in_array($user->role, ['admin', 'director', 'receptionist'], true)) {
            return;
        }

        if ($user->role === 'counselor' && $customer->assigned_counselor_id === $user->id) {
            return;
        }

        if ($user->role === 'telecaller' && $customer->telecaller_id === $user->id) {
            return;
        }

        if ($user->role === 'agent' && $this->agentHasAccess($customer)) {
            return;
        }

        abort(403);
    }

    private function agentHasAccess(Customer $customer): bool
    {
        $user = Auth::user();

        return $user && $user->role === 'agent'
            && ((int) $customer->agent_id === (int) $user->id
                || $customer->collaborators()->whereKey($user->id)->exists());
    }

    private function allowedAgentIds(Customer $customer)
    {
        return collect([$customer->agent_id])
            ->merge($customer->collaborators()->where('users.status', 'active')->pluck('users.id'))
            ->filter()
            ->unique()
            ->values();
    }
}
