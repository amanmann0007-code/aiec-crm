<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserDocument;
use App\Models\UserLetter;
use App\Services\ActivityLogger;
use App\Services\UserLetterPdfGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;

class UserFileController extends Controller
{
    private array $employmentTypes = ['full_time', 'part_time', 'internship'];

    public function show(User $user)
    {
        $this->ensureDirectorCanManage($user);

        $user->load([
            'documents.uploader',
            'letters.issuer',
        ]);

        return view('users.file', [
            'managedUser' => $user,
            'employmentTypes' => $this->employmentTypes,
        ]);
    }

    public function updateEmployment(Request $request, User $user)
    {
        $this->ensureDirectorCanManage($user);

        $leavingRules = ['nullable', 'date'];
        if ($request->filled('date_of_joining')) {
            $leavingRules[] = 'after_or_equal:date_of_joining';
        }

        $validated = $request->validate([
            'salary' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'working_hours' => ['nullable', 'string', 'max:60'],
            'employment_type' => ['nullable', Rule::in($this->employmentTypes)],
            'date_of_joining' => ['nullable', 'date'],
            'date_of_leaving' => $leavingRules,
        ]);

        $user->update($validated);

        ActivityLogger::log(
            Auth::id(),
            'UPDATE_USER_EMPLOYMENT',
            'Updated employment details for ' . $user->name
        );

        return redirect()->route('users.file', $user)->with('success', 'Employment details saved.');
    }

    public function uploadDocuments(Request $request, User $user)
    {
        $this->ensureDirectorCanManage($user);

        $request->validate([
            'document_name' => ['nullable', 'string', 'max:255'],
            'documents' => ['required', 'array', 'min:1'],
            'documents.*' => ['file', 'mimes:jpg,jpeg,png,pdf', 'max:20480'],
        ]);

        $documentName = trim((string) $request->input('document_name'));

        foreach ($request->file('documents') as $file) {
            $originalName = $file->getClientOriginalName();
            $path = $file->store("uploads/users/{$user->id}/documents", 'public');

            UserDocument::create([
                'user_id' => $user->id,
                'uploaded_by' => Auth::id(),
                'document_name' => $documentName !== '' ? $documentName : pathinfo($originalName, PATHINFO_FILENAME),
                'original_name' => $originalName,
                'file_path' => $path,
                'mime_type' => $file->getMimeType(),
                'size' => $file->getSize(),
            ]);

            ActivityLogger::log(
                Auth::id(),
                'UPLOAD_USER_DOCUMENT',
                "Uploaded {$originalName} to the file of {$user->name}"
            );
        }

        return redirect()->route('users.file', $user)->with('success', 'Documents uploaded.');
    }

    public function showDocument(UserDocument $document)
    {
        $this->ensureDirectorCanManage($document->user);

        if (!Storage::disk('public')->exists($document->file_path)) {
            abort(404, 'Document file not found.');
        }

        return Storage::disk('public')->response($document->file_path, $document->original_name);
    }

    public function destroyDocument(UserDocument $document)
    {
        $this->ensureDirectorCanManage($document->user);

        Storage::disk('public')->delete($document->file_path);
        ActivityLogger::log(
            Auth::id(),
            'DELETE_USER_DOCUMENT',
            "Deleted {$document->original_name} from the file of " . $document->user->name
        );
        $document->delete();

        return redirect()->route('users.file', $document->user_id)->with('success', 'Document deleted.');
    }

    public function generateOfferLetter(User $user)
    {
        $this->ensureDirectorCanManage($user);

        $validator = Validator::make($user->only([
            'salary',
            'working_hours',
            'employment_type',
            'date_of_joining',
        ]), [
            'salary' => ['required', 'numeric', 'min:0'],
            'working_hours' => ['required', 'string', 'max:60'],
            'employment_type' => ['required', Rule::in($this->employmentTypes)],
            'date_of_joining' => ['required', 'date'],
        ], [
            'salary.required' => 'Fill in the salary before generating an offer letter.',
            'working_hours.required' => 'Fill in the working hours before generating an offer letter.',
            'employment_type.required' => 'Select the employment type before generating an offer letter.',
            'date_of_joining.required' => 'Fill in the date of joining before generating an offer letter.',
        ]);

        if ($validator->fails()) {
            return redirect()->route('users.file', $user)->withErrors($validator);
        }

        $issuedAt = now();

        try {
            $letter = $this->issueLetter($user, 'offer_letter', 'MMSEI-OFF', $issuedAt);
        } catch (Throwable $e) {
            return $this->letterGenerationFailed($user, 'offer letter', $e);
        }

        ActivityLogger::log(
            Auth::id(),
            'GENERATE_OFFER_LETTER',
            'Generated offer letter ' . $letter->reference_number . ' for ' . $user->name
        );

        return redirect()->route('users.file', $user)->with('success', 'Offer letter generated: ' . $letter->reference_number);
    }

    public function generateExperienceCertificate(User $user)
    {
        $this->ensureDirectorCanManage($user);

        $leavingRules = ['nullable', 'date'];
        if ($user->date_of_joining) {
            $leavingRules[] = 'after_or_equal:date_of_joining';
        }

        $validator = Validator::make($user->only(['date_of_joining', 'date_of_leaving']), [
            'date_of_joining' => ['required', 'date'],
            'date_of_leaving' => $leavingRules,
        ], [
            'date_of_joining.required' => 'Fill in the date of joining before generating an experience certificate.',
        ]);

        if ($validator->fails()) {
            return redirect()->route('users.file', $user)->withErrors($validator);
        }

        $issuedAt = now();

        try {
            $letter = $this->issueLetter($user, 'experience_certificate', 'MMSEI-EXP', $issuedAt);
        } catch (Throwable $e) {
            return $this->letterGenerationFailed($user, 'experience certificate', $e);
        }

        ActivityLogger::log(
            Auth::id(),
            'GENERATE_EXPERIENCE_CERTIFICATE',
            'Generated experience certificate ' . $letter->reference_number . ' for ' . $user->name
        );

        return redirect()->route('users.file', $user)
            ->with('success', 'Experience certificate generated: ' . $letter->reference_number);
    }

    public function showLetter(UserLetter $letter)
    {
        $this->ensureDirectorCanManage($letter->user);

        if (!$letter->file_path || !Storage::disk('public')->exists($letter->file_path)) {
            abort(404, 'Generated PDF not found.');
        }

        return Storage::disk('public')->response($letter->file_path, $letter->reference_number . '.pdf');
    }

    private function issueLetter(User $user, string $type, string $prefix, $issuedAt): UserLetter
    {
        $currentlyWorking = !$user->date_of_leaving;
        $generated = null;

        DB::transaction(function () use ($user, $type, $prefix, $issuedAt, $currentlyWorking, &$generated) {
            $letter = UserLetter::create([
                'user_id' => $user->id,
                'type' => $type,
                'reference_number' => 'TEMP-' . Str::upper(Str::random(20)),
                'issued_at' => $issuedAt,
                'issued_by_user_id' => Auth::id(),
                'candidate_name' => $user->name,
                'designation' => ucfirst(str_replace('_', ' ', $user->role)),
                'employment_type' => $user->employment_type,
                'salary' => $user->salary,
                'working_hours' => $user->working_hours,
                'date_of_joining' => $user->date_of_joining,
                'date_of_leaving' => $user->date_of_leaving,
                'period_start' => $user->date_of_joining,
                'period_end' => $currentlyWorking ? $issuedAt->toDateString() : $user->date_of_leaving,
                'currently_working' => $currentlyWorking,
                'file_path' => '',
            ]);

            $letter->reference_number = sprintf('%s-%s-%06d', $prefix, $issuedAt->format('Y'), $letter->id);
            $letter->file_path = (new UserLetterPdfGenerator())->generate($letter);
            $letter->save();

            $generated = $letter;
        });

        return $generated;
    }

    private function letterGenerationFailed(User $user, string $label, Throwable $exception)
    {
        Log::error('Failed to generate ' . $label . ' PDF for user ' . $user->id . ': ' . $exception->getMessage(), [
            'exception' => $exception,
        ]);

        return redirect()->route('users.file', $user)
            ->withErrors(['letter' => 'Could not generate the ' . $label . ' PDF. Please try again or check the server log.']);
    }

    private function ensureDirectorCanManage(User $user): void
    {
        $actor = Auth::user();

        if ($actor && $actor->role === 'director' && $user->role === 'admin') {
            abort(403, 'Directors cannot manage admin accounts.');
        }
    }
}
