<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Hash;

class Customer extends Authenticatable
{
    use HasFactory;

    protected $fillable = [
        'pid',
        'name',
        'phone',
        'email',
        'whatsapp_opt_in_at',
        'passport',
        'total_fees',
        'discount_code',
        'dob',
        'gender',
        'marital_status',
        'father_spouse_name',
        'residence_country',
        'qualification',
        'qualification_year',
        'gap_years',
        'english_exam',
        'score',
        'visa_type',
        'intake_month',
        'intake_year',
        'course_start_date',
        'course_end_date',
        'certificate_issued_at',
        'country',
        'source',
        'reference_name',
        'telecaller_id',
        'agent_id',
        'english_test',
        'english_subject_score',
        'test_type',
        'listening',
        'reading',
        'writing',
        'speaking',
        'overall',
        'test_expiry',
        'previous_refusal',
        'assigned_counselor_id',
        'status',
        'visit_date',
        'special_remark',
        'special_remark_by',
        'special_remark_at',
        'visa_duration',
        'actual_cost',
        'b2b_cost',
        'margin',
        'vendor_name',
        'vendor_quotation_path',
        'filing_by',
        'created_by',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'password_changed_at' => 'datetime',
        'visit_date' => 'date',
        'course_start_date' => 'date',
        'course_end_date' => 'date',
        'certificate_issued_at' => 'datetime',
        'whatsapp_opt_in_at' => 'datetime',
        'special_remark_at' => 'datetime',
        'actual_cost' => 'decimal:2',
        'b2b_cost' => 'decimal:2',
        'margin' => 'decimal:2',
        'total_fees' => 'decimal:2',
    ];

    /**
     * Default student password: DDMMYYYY from DOB, with a fixed fallback.
     */
    public function defaultStudentPassword(): string
    {
        if ($this->dob) {
            $date = Carbon::parse($this->dob);

            if ($date->year > 1900) {
                return $date->format('dmY');
            }
        }

        return '01011990';
    }

    /**
     * Used by the student auth guard until the student sets their own password.
     */
    public function getAuthPassword()
    {
        return $this->password ?: Hash::make($this->defaultStudentPassword());
    }

    public function hasChangedStudentPassword(): bool
    {
        return !empty($this->password_changed_at);
    }

    public function getDurationLabelAttribute(): ?string
    {
        if (!$this->country) {
            return null;
        }

        if (in_array($this->country, config('crm.durations', []), true)) {
            return $this->country;
        }

        // Old records stored destination country codes in this column.
        return config('crm.countries')[$this->country] ?? $this->country;
    }

    public function activitySummary(): string
    {
        $courseType = $this->visa_type ?: 'N/A';
        $duration = $this->duration_label ?: 'N/A';

        return "{$this->name} ({$courseType}) {$duration} - {$this->pid}";
    }

    public function counselor()
    {
        return $this->belongsTo(User::class, 'assigned_counselor_id');
    }

    public function telecaller()
    {
        return $this->belongsTo(User::class, 'telecaller_id');
    }

    public function agent()
    {
        return $this->belongsTo(User::class, 'agent_id');
    }

    public function collaborators()
    {
        return $this->belongsToMany(User::class, 'customer_agent_collaborations', 'customer_id', 'agent_id')
            ->withPivot('added_by')
            ->withTimestamps()
            ->where('users.role', 'agent');
    }

    public function remarks()
    {
        return $this->hasMany(Remark::class);
    }

    public function followUps()
    {
        return $this->hasMany(FollowUp::class);
    }

    public function nextFollowUp()
    {
        return $this->hasOne(FollowUp::class)
            ->where('status', 'pending')
            ->whereNotNull('follow_up_date')
            ->orderBy('follow_up_date');
    }

    public function documents()
    {
        return $this->hasMany(Document::class);
    }

    public function fees()
    {
        return $this->hasMany(CustomerFee::class);
    }

    public function discountCodeRecord()
    {
        return $this->belongsTo(DiscountCode::class, 'discount_code', 'code');
    }

    public function discountAmount(): float
    {
        return (float) optional($this->discountCodeRecord)->discount_amount;
    }

    public function netFees(): float
    {
        return max(0, (float) $this->total_fees - $this->discountAmount());
    }

    public function feesPaidTotal(): float
    {
        return $this->fees->sum(function ($fee) {
            return $fee->signedAmount();
        });
    }

    public function feesDue(): float
    {
        return max(0, $this->netFees() - $this->feesPaidTotal());
    }

    public function feeReceiptLogs()
    {
        return $this->hasMany(FeeReceiptLog::class);
    }

    public function specialRemarkAuthor()
    {
        return $this->belongsTo(User::class, 'special_remark_by');
    }

    public function refusals()
    {
        return $this->hasMany(CustomerRefusal::class);
    }

    public function activityLogs()
    {
        return $this->hasMany(ActivityLog::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function certificate()
    {
        return $this->hasOne(Certificate::class);
    }

    protected static function booted()
    {
        static::updating(function (Customer $customer) {
            if (!$customer->getOriginal('certificate_issued_at') || !$customer->isDirty()) {
                return;
            }

            $nonAuthChanges = array_diff(
                array_keys($customer->getDirty()),
                ['password', 'password_changed_at', 'remember_token']
            );

            if ($nonAuthChanges) {
                abort(423, 'This candidate profile is locked because a certificate has been issued.');
            }
        });
    }
}
