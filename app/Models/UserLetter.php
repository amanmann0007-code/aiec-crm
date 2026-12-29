<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserLetter extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'type',
        'reference_number',
        'issued_at',
        'issued_by_user_id',
        'candidate_name',
        'designation',
        'employment_type',
        'salary',
        'working_hours',
        'date_of_joining',
        'date_of_leaving',
        'period_start',
        'period_end',
        'currently_working',
        'file_path',
    ];

    protected $casts = [
        'issued_at' => 'datetime',
        'salary' => 'decimal:2',
        'date_of_joining' => 'date',
        'date_of_leaving' => 'date',
        'period_start' => 'date',
        'period_end' => 'date',
        'currently_working' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function issuer()
    {
        return $this->belongsTo(User::class, 'issued_by_user_id');
    }

    public function typeLabel(): string
    {
        return $this->type === 'offer_letter' ? 'Offer Letter' : 'Experience Certificate';
    }
}
