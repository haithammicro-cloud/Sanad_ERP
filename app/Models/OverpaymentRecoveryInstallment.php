<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OverpaymentRecoveryInstallment extends Model
{
    use Auditable, HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'due_date' => 'date',
        'paid_at' => 'date',
        'amount' => 'float',
        'installment_number' => 'integer',
    ];

    public function recovery(): BelongsTo
    {
        return $this->belongsTo(OverpaymentRecovery::class, 'overpayment_recovery_id');
    }

    public function bank(): BelongsTo
    {
        return $this->belongsTo(Bank::class);
    }

    public function voucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class);
    }

    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class);
    }

    public function getStatusNameAttribute(): string
    {
        return match ($this->status) {
            'pending' => 'مستحق السداد',
            'paid' => 'تم التحصيل والإيداع',
            'delayed' => 'متأخر عن موعد الاستحقاق',
            default => $this->status ?: 'غير محدد',
        };
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return match ($this->status) {
            'pending' => 'bg-warning text-dark',
            'paid' => 'bg-success',
            'delayed' => 'bg-danger',
            default => 'bg-secondary',
        };
    }
}
