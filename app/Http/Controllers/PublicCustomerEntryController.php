<?php

namespace App\Http\Controllers;

use App\Models\CustomerEntry;
use App\Models\Customer;
use App\Models\Notification;
use App\Models\Qualification;
use App\Models\User;
use App\Support\GapYearCalculator;
use App\Services\PidGenerator;
use App\Services\RegistrationConfirmationNotifier;
use App\Support\PhoneNumber;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class PublicCustomerEntryController extends Controller
{
    public function create()
    {
        return view('customer-entries.public-create', [
            'qualifications' => $this->qualificationOptions(),
        ]);
    }

    public function store(Request $request)
    {
        if ($request->has('qualification_year')) {
            $request->merge([
                'gap_years' => GapYearCalculator::fromPassOutYear($request->input('qualification_year')),
            ]);
        }

        if ($request->has('phone')) {
            $request->merge([
                'phone' => PhoneNumber::normalize($request->input('phone'), $request->input('phone_country_code')),
            ]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30', Rule::unique('customers', 'phone')],
            'phone_country_code' => ['required', Rule::in(array_values(config('phone.calling_codes', [])))],
            'email' => ['required', 'email', 'max:255'],
            'passport' => ['nullable', 'string', 'max:100'],
            'dob' => ['nullable', 'date', 'before:today'],
            'gender' => ['nullable', Rule::in(config('crm.genders'))],
            'marital_status' => ['nullable', Rule::in(config('crm.marital_statuses'))],
            'father_spouse_name' => ['nullable', 'string', 'max:255'],
            'residence_country' => ['nullable', Rule::in(array_keys(config('crm.countries')))],
            'qualification' => ['nullable', 'string', 'max:120', Rule::in($this->qualificationOptions()->all())],
            'qualification_year' => ['nullable', 'integer', 'min:1950', 'max:' . (date('Y') + 1)],
            'gap_years' => ['nullable', Rule::in(config('crm.gap_options'))],
            'score' => ['nullable', 'string', 'max:50'],
            'visa_type' => ['required', Rule::in(config('crm.course_types'))],
            'country' => ['required', Rule::in(config('crm.durations'))],
            'whatsapp_opt_in' => ['sometimes', 'accepted'],
        ]);

        $whatsappOptIn = isset($validated['whatsapp_opt_in']);
        unset($validated['whatsapp_opt_in']);
        unset($validated['phone_country_code']);

        $customer = DB::transaction(function () use ($validated, $whatsappOptIn) {
            $entry = CustomerEntry::create($validated);
            $assignee = $this->nextAssignee();

            $customer = Customer::create([
                'pid' => PidGenerator::next(),
                'name' => $validated['name'],
                'phone' => $validated['phone'],
                'email' => $validated['email'],
                'whatsapp_opt_in_at' => $whatsappOptIn ? now() : null,
                'passport' => $validated['passport'] ?? null,
                'dob' => $validated['dob'] ?? null,
                'gender' => $validated['gender'] ?? null,
                'marital_status' => $validated['marital_status'] ?? null,
                'father_spouse_name' => $validated['father_spouse_name'] ?? null,
                'residence_country' => $validated['residence_country'] ?? null,
                'qualification' => $validated['qualification'] ?? null,
                'qualification_year' => $validated['qualification_year'] ?? null,
                'gap_years' => $validated['gap_years'] ?? null,
                'score' => $validated['score'] ?? null,
                'visa_type' => $validated['visa_type'],
                'country' => $validated['country'],
                'source' => 'Online',
                'telecaller_id' => $assignee && $assignee->role === 'telecaller' ? $assignee->id : null,
                'assigned_counselor_id' => $assignee && $assignee->role !== 'telecaller' ? $assignee->id : null,
                'english_test' => 'no',
                'previous_refusal' => 'no',
                'status' => 'assigned',
            ]);

            $entry->update([
                'converted_customer_id' => $customer->id,
                'converted_by' => null,
                'converted_at' => now(),
            ]);

            if ($assignee) {
                Notification::create([
                    'user_id' => $assignee->id,
                    'customer_id' => $customer->id,
                    'title' => 'New case assigned',
                    'message' => 'New online customer ' . $customer->activitySummary() . ' assigned to ' . $assignee->name,
                ]);
            }

            return $customer;
        });

        app()->terminating(function () use ($customer) {
            app(RegistrationConfirmationNotifier::class)->send($customer);
        });

        return redirect()->route('public.customer-entry.thanks');
    }

    public function thanks()
    {
        return view('customer-entries.thanks');
    }

    private function qualificationOptions()
    {
        if (!Schema::hasTable('qualifications')) {
            return collect(['10th', '12th', 'graduated', 'master']);
        }

        return Qualification::active()->orderBy('name')->pluck('name');
    }

    private function nextAssignee(): ?User
    {
        foreach (['telecaller', 'counselor', 'admin'] as $role) {
            $user = User::where('role', $role)
                ->where('status', 'active')
                ->orderBy('id')
                ->first();

            if ($user) {
                return $user;
            }
        }

        return null;
    }
}
