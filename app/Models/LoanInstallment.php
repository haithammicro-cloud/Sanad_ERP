<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LoanInstallment extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'loan_id',
        'member_id',
        'installment_number',
        'due_date',
        'principal_amount',
        'interest_amount',
        'delay_penalty',
        'penalty_amount',
        'paid_amount',
        'is_paid',
        'paid_at',
        'paid_date',
        'status',
        'notes',
        'journal_entry_id',
    ];

    protected $casts = [
        'principal_amount' => 'float',
        'interest_amount' => 'float',
        'delay_penalty' => 'float',
        'penalty_amount' => 'float',
        'paid_amount' => 'float',
        'due_date' => 'date',
        'paid_at' => 'date',
        'paid_date' => 'date',
        'is_paid' => 'boolean',
        'journal_entry_id' => 'integer',
    ];

    protected static function booted()
    {
        static::saving(function ($installment) {
            $penalty = $installment->attributes['delay_penalty']
                ?? $installment->attributes['penalty_amount']
                ?? 0.0;
            $installment->attributes['delay_penalty'] = $penalty;
            $installment->attributes['penalty_amount'] = $penalty;
        });
    }

    public function getDelayPenaltyAttribute($value)
    {
        return (float) ($value ?: ($this->attributes['penalty_amount'] ?? 0.0));
    }

    public function getPenaltyAmountAttribute($value)
    {
        return (float) ($value ?: ($this->attributes['delay_penalty'] ?? 0.0));
    }

    public function setDelayPenaltyAttribute($value)
    {
        $this->attributes['delay_penalty'] = $value;
        $this->attributes['penalty_amount'] = $value;
    }

    public function setPenaltyAmountAttribute($value)
    {
        $this->attributes['penalty_amount'] = $value;
        $this->attributes['delay_penalty'] = $value;
    }

    // العلاقة مع القرض الأساسي
    public function loan()
    {
        return $this->belongsTo(Loan::class);
    }

    // العلاقة مع العضو
    public function member()
    {
        return $this->belongsTo(Member::class);
    }

    // العلاقة مع قيد اليومية العام الناتج عن التحصيل
    public function journalEntry()
    {
        return $this->belongsTo(JournalEntry::class, 'journal_entry_id');
    }

    public function getTotalInstallmentAttribute(): float
    {
        return (float) bcadd(
            (string) ($this->principal_amount ?? 0),
            bcadd((string) ($this->interest_amount ?? 0), (string) ($this->delay_penalty ?? 0), 4),
            2
        );
    }

    public function getInstallmentAmountAttribute(): float
    {
        return $this->total_installment;
    }

    public function getIsPaidAttribute(): bool
    {
        return $this->status === 'paid' || (bool) ($this->attributes['is_paid'] ?? false);
    }
}
