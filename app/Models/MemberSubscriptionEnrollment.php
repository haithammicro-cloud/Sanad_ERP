<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MemberSubscriptionEnrollment extends Model
{
    use HasFactory;

    protected $fillable = [
        'member_id',
        'start_date',
        'first_payment_date',
        'salary_at_enrollment',
        'salary_share_percentage',
        'age_rate_percentage',
        'initial_claim_amount',
        'status',
        'notes',
    ];

    protected $casts = [
        'start_date' => 'date',
        'first_payment_date' => 'date',
        'salary_at_enrollment' => 'float',
        'salary_share_percentage' => 'float',
        'age_rate_percentage' => 'float',
        'initial_claim_amount' => 'float',
    ];

    public function member()
    {
        return $this->belongsTo(Member::class);
    }
}
