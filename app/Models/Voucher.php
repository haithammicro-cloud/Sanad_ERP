<?php

namespace App\Models;

use App\Traits\Auditable;
use App\Traits\HasApproval;
use App\Traits\HasAttachments;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Voucher extends Model
{
    use Auditable, HasApproval, HasAttachments, HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'voucher_date' => 'date',
        'date' => 'date',
        'amount' => 'float',
        'approved_at' => 'datetime',
    ];

    public function bank()
    {
        return $this->belongsTo(Bank::class);
    }

    public function account()
    {
        return $this->belongsTo(Account::class);
    }

    public function member()
    {
        return $this->belongsTo(Member::class);
    }

    public function journalEntry()
    {
        return $this->belongsTo(JournalEntry::class);
    }

    public function loanSettlement()
    {
        return $this->hasOne(LoanSettlement::class, 'voucher_id');
    }

    public function benefitClaim()
    {
        return $this->belongsTo(BenefitClaim::class, 'benefit_claim_id');
    }

    public function monthlySubscriptions()
    {
        return $this->hasMany(MonthlySubscription::class, 'voucher_id');
    }

    public function items()
    {
        return $this->hasMany(VoucherItem::class, 'voucher_id');
    }

    public function voucherType()
    {
        return $this->belongsTo(VoucherType::class, 'voucher_type_id');
    }

    /**
     * فحص ما إذا كان السند ملغى أو سند تسوية عكسي/مقاصة (TRS-03)
     */
    public function isOffsetOrCancelled(): bool
    {
        return ($this->journalEntry && $this->journalEntry->status === 'reversed')
            || str_contains((string) $this->notes, 'عكسي')
            || str_contains((string) $this->notes, 'ملغى')
            || str_contains((string) $this->notes, 'تسوية إلغاء');
    }
}
