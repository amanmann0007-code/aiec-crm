<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    use HasFactory;

    protected $fillable = [
        'pid',
        'name',
        'phone',
        'email',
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

    protected $casts = [
        'visit_date' => 'date',
        'special_remark_at' => 'datetime',
        'actual_cost' => 'decimal:2',
        'b2b_cost' => 'decimal:2',
        'margin' => 'decimal:2',
        'total_fees' => 'decimal:2',
    ];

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

    public function processSteps()
    {
        return $this->hasMany(CustomerProcessStep::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
