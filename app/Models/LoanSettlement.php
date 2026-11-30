<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LoanSettlement extends Model
{
    use HasFactory;

    protected $fillable = [
        'loan_id',
        'member_id',
        'voucher_id',
        'journal_entry_id',
        'settlement_date',
        'include_future_interest',
        'delay_penalty_responsibility',
        'total_remaining_months',
        'exempt_months',
        'interest_paid_months',
        'unpaid_principal_amount',
        'future_interest_amount',
        'waived_interest_amount',
        'delay_penalty_amount',
        'total_amount',
        'clearance_number',
        'rule_version',
        'snapshot',
    ];

    protected $casts = [
        'settlement_date' => 'date',
        'include_future_interest' => 'boolean',
        'total_remaining_months' => 'integer',
        'exempt_months' => 'integer',
        'interest_paid_months' => 'integer',
        'unpaid_principal_amount' => 'float',
        'future_interest_amount' => 'float',
        'waived_interest_amount' => 'float',
        'delay_penalty_amount' => 'float',
        'total_amount' => 'float',
        'snapshot' => 'array',
    ];

    public function getPaidPrincipalAttribute()
    {
        return (float) ($this->unpaid_principal_amount ?? 0);
    }

    public function getPaidInterestAttribute()
    {
        return (float) ($this->future_interest_amount ?? 0);
    }

    public function getWaivedInterestAttribute()
    {
        return (float) ($this->waived_interest_amount ?? 0);
    }

    public function getPaidPenaltiesAttribute()
    {
        return (float) ($this->delay_penalty_amount ?? 0);
    }

    public function getTotalPaidAmountAttribute()
    {
        return (float) ($this->total_amount ?? 0);
    }

    public function loan()
    {
        return $this->belongsTo(Loan::class);
    }

    public function member()
    {
        return $this->belongsTo(Member::class);
    }

    public function voucher()
    {
        return $this->belongsTo(Voucher::class);
    }

    public function journalEntry()
    {
        return $this->belongsTo(JournalEntry::class);
    }
}
