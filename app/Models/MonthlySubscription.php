<?php

namespace App\Models;

use App\Traits\HasApproval;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MonthlySubscription extends Model
{
    use HasApproval, HasFactory;

    protected static function booted(): void
    {
        static::deleting(function (MonthlySubscription $subscription) {
            if ($subscription->is_paid || $subscription->voucher_id || $subscription->journal_entry_id) {
                throw new \DomainException('لا يمكن حذف اشتراك مسدد بالفعل أو مرتبط بسند مالي أو قيد يومية.');
            }
        });
    }

    protected $fillable = [
        'member_id',
        'month',
        'year',
        'deduction_date',
        'subscription_type_id',
        'subscription_detail_id',
        'basic_salary',
        'deduction_percentage',
        'subscription_amount',
        'is_paid',
        'paid_at',
        'voucher_id',
        'journal_entry_id',
        'notes',
        'created_by',
        'approved_by',
        'approved_at',
    ];

    protected $casts = [
        'basic_salary' => 'float',
        'deduction_percentage' => 'float',
        'subscription_amount' => 'float',
        'is_paid' => 'boolean',
        'deduction_date' => 'date',
        'paid_at' => 'date',
        'approved_at' => 'datetime',
    ];

    public function member()
    {
        return $this->belongsTo(Member::class);
    }

    public function subscriptionType()
    {
        return $this->belongsTo(SubscriptionType::class);
    }

    public function subscriptionDetail()
    {
        return $this->belongsTo(SubscriptionDetail::class);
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
