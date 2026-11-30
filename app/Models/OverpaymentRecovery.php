<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class OverpaymentRecovery extends Model
{
    use Auditable, HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'settlement_date' => 'date',
        'discovery_date' => 'date',
        'formal_notice_date' => 'date',
        'due_date' => 'date',
        'original_check_date' => 'date',
        'approved_at' => 'datetime',
        'theoretical_entitlement' => 'float',
        'actual_disbursed_amount' => 'float',
        'overpayment_amount' => 'float',
        'recovered_amount' => 'float',
        'balance_due' => 'float',
        'functional_salary' => 'float',
        'service_months' => 'integer',
        'is_installment' => 'boolean',
        'audit_snapshot' => 'array',
    ];

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function benefitClaim(): BelongsTo
    {
        return $this->belongsTo(BenefitClaim::class);
    }

    public function bylawVersion(): BelongsTo
    {
        return $this->belongsTo(BylawVersion::class);
    }

    public function installments(): HasMany
    {
        return $this->hasMany(OverpaymentRecoveryInstallment::class, 'overpayment_recovery_id')->orderBy('installment_number');
    }

    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function getStatusNameAttribute(): string
    {
        return match ($this->status) {
            'draft' => 'مسودة قيد المراجعة والتدقيق',
            'approved' => 'معتمدة ومطالبة سارية',
            'partially_recovered' => 'تم استرداد جزء من المديونية',
            'recovered' => 'تم استرداد المديونية بالكامل',
            'legal_referred' => 'محال للشؤون القانونية للتحصيل القضائي',
            'written_off' => 'دين معدوم بقرار رسمي',
            default => $this->status ?: 'غير محدد',
        };
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return match ($this->status) {
            'draft' => 'bg-secondary',
            'approved' => 'bg-warning text-dark',
            'partially_recovered' => 'bg-info text-dark',
            'recovered' => 'bg-success',
            'legal_referred' => 'bg-danger',
            'written_off' => 'bg-dark',
            default => 'bg-secondary',
        };
    }

    /**
     * نسبة الاسترداد المحصلة مئوياً
     */
    public function getRecoveryPercentageAttribute(): float
    {
        if ($this->overpayment_amount <= 0) {
            return 100.0;
        }

        return round(($this->recovered_amount / $this->overpayment_amount) * 100, 2);
    }

    /**
     * توليد كود ملف الاسترداد بشكل تتابعي آمن
     */
    public static function generateNextNumber(): string
    {
        $year = date('Y');
        $prefix = "REC-OVP-{$year}-";

        $last = DB::table('overpayment_recoveries')
            ->where('recovery_number', 'like', "{$prefix}%")
            ->lockForUpdate()
            ->orderBy('id', 'desc')
            ->value('recovery_number');

        if ($last) {
            $lastSeq = (int) substr($last, -4);
            $nextSeq = $lastSeq + 1;
        } else {
            $nextSeq = 1;
        }

        return $prefix . str_pad($nextSeq, 4, '0', STR_PAD_LEFT);
    }
}
