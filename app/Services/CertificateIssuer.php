<?php

namespace App\Services;

use App\Models\Certificate;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class CertificateIssuer
{
    public static function issue(Customer $customer, string $completedDate, string $grade, User $issuer): Certificate
    {
        if ($customer->certificate_issued_at || $customer->certificate()->exists()) {
            throw ValidationException::withMessages([
                'status_update' => 'A certificate has already been issued for this candidate.',
            ]);
        }

        if (!in_array($customer->gender, ['male', 'female'], true)) {
            throw ValidationException::withMessages([
                'status_update' => 'Set the candidate gender before issuing a certificate.',
            ]);
        }
        if (!$customer->father_spouse_name) {
            throw ValidationException::withMessages([
                'status_update' => 'Set the candidate father name before issuing a certificate.',
            ]);
        }
        if (!$customer->course_start_date) {
            throw ValidationException::withMessages([
                'status_update' => 'Set the course start date before issuing a certificate.',
            ]);
        }
        if (!$customer->visa_type) {
            throw ValidationException::withMessages([
                'status_update' => 'Set the course type before issuing a certificate.',
            ]);
        }
        if (!$customer->name || !$customer->father_spouse_name) {
            throw ValidationException::withMessages([
                'status_update' => 'Candidate name and father name are required to issue a certificate.',
            ]);
        }
        if (!config('app.key')) {
            throw ValidationException::withMessages([
                'status_update' => 'The application signing key is not configured. Contact the administrator.',
            ]);
        }

        $startDate = $customer->course_start_date->format('Y-m-d');
        if ($completedDate < $startDate) {
            throw ValidationException::withMessages([
                'course_completed_date' => 'Course completion date must be on or after the course start date.',
            ]);
        }

        $issuedAt = now();
        $certificate = Certificate::create([
            'customer_id' => $customer->id,
            'course_completed_date' => $completedDate,
            'grade' => $grade,
            'issued_by_name' => 'Amandeep Singh',
            'issued_by_user_id' => $issuer->id,
            'candidate_name' => $customer->name,
            'candidate_gender' => $customer->gender,
            'father_name' => $customer->father_spouse_name,
            'course_name' => $customer->visa_type,
            'course_start_date' => $startDate,
            'course_end_date' => $completedDate,
            'issued_at' => $issuedAt,
        ]);

        $certificate->certificate_number = sprintf('MMSEI-%s-%06d', $issuedAt->format('Y'), $certificate->id);
        $certificate->signature = $certificate->createSignature();
        $certificate->save();

        $customer->status = 'completed';
        $customer->course_end_date = $completedDate;
        $customer->certificate_issued_at = $issuedAt;
        $customer->save();
        $customer->followUps()->where('status', 'pending')->update(['status' => 'done']);

        return $certificate;
    }
}
