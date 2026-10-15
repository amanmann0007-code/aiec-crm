<?php

namespace Tests\Unit;

use App\Models\Certificate;
use Carbon\Carbon;
use Tests\TestCase;

class CertificateSignatureTest extends TestCase
{
    public function test_certificate_signature_detects_changes_to_issued_details(): void
    {
        config(['app.key' => 'test-signing-key']);

        $certificate = new Certificate([
            'certificate_number' => 'MMSEI-2026-000001',
            'candidate_name' => 'Aarav Example',
            'candidate_gender' => 'male',
            'father_name' => 'Parent Example',
            'course_name' => 'Basic Computer Fundamentals',
            'course_start_date' => '2026-01-01',
            'course_end_date' => '2026-03-31',
            'course_completed_date' => '2026-03-31',
            'grade' => 'A+',
            'issued_by_name' => 'Amandeep Singh',
            'issued_at' => Carbon::parse('2026-04-01 10:00:00'),
        ]);

        $certificate->signature = $certificate->createSignature();
        $this->assertTrue($certificate->signatureIsValid());

        $certificate->candidate_name = 'Changed Candidate';
        $this->assertFalse($certificate->signatureIsValid());
    }
}
