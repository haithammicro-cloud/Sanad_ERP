<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MemberUnpaidLeavePayment extends Model
{
    use Auditable, HasFactory;

    protected $fillable = [
        'member_unpaid_leave_id',
        'member_id',
        'payment_number',
        'payment_date',
        'amount',
        'payment_method',
        'bank_id',
        'check_number',
        'voucher_id',
        'journal_entry_id',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'payment_date' => 'date',
        'amount' => 'float',
    ];

    public function unpaidLeave()
    {
        return $this->belongsTo(MemberUnpaidLeave::class, 'member_unpaid_leave_id');
    }

    public function member()
    {
        return $this->belongsTo(Member::class);
    }

    public function bank()
    {
        return $this->belongsTo(Bank::class);
    }

    public function voucher()
    {
        return $this->belongsTo(Voucher::class);
    }

    public function journalEntry()
    {
        return $this->belongsTo(JournalEntry::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getPaymentMethodNameAttribute(): string
    {
        return match ($this->payment_method) {
            'bank_transfer' => 'تحويل بنكي / إيداع',
            'cheque' => 'شيك مصرفي',
            default => 'نقداً بالخزينة',
        };
    }
}
