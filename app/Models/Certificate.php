<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Certificate extends Model
{
    use HasFactory;

    protected $fillable = [
        'customer_id',
        'certificate_number',
        'course_completed_date',
        'grade',
        'issued_by_name',
        'issued_by_user_id',
        'candidate_name',
        'candidate_gender',
        'father_name',
        'course_name',
        'course_start_date',
        'course_end_date',
        'signature',
        'issued_at',
    ];

    protected $casts = [
        'course_completed_date' => 'date',
        'course_start_date' => 'date',
        'course_end_date' => 'date',
        'issued_at' => 'datetime',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function signaturePayload(): string
    {
        return json_encode([
            'certificate_number' => $this->certificate_number,
            'candidate_name' => $this->candidate_name,
            'candidate_gender' => $this->candidate_gender,
            'father_name' => $this->father_name,
            'course_name' => $this->course_name,
            'course_start_date' => optional($this->course_start_date)->format('Y-m-d'),
            'course_end_date' => optional($this->course_end_date)->format('Y-m-d'),
            'course_completed_date' => optional($this->course_completed_date)->format('Y-m-d'),
            'grade' => $this->grade,
            'issued_by_name' => $this->issued_by_name,
            'issued_at' => optional($this->issued_at)->toIso8601String(),
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    public function createSignature(): string
    {
        return hash_hmac('sha256', $this->signaturePayload(), (string) config('app.key'));
    }

    public function signatureIsValid(): bool
    {
        return $this->signature
            && config('app.key')
            && hash_equals($this->createSignature(), $this->signature);
    }
}
