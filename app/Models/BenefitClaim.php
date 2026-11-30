<?php

namespace App\Models;

use App\Traits\Auditable;
use App\Traits\HasApproval;
use App\Traits\HasAttachments;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BenefitClaim extends Model
{
    use Auditable, HasApproval, HasAttachments, HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'claim_date' => 'date',
        'settlement_date' => 'date',
        'approved_date' => 'date',
        'approved_at' => 'datetime',
        'amount' => 'float',
        'calculated_amount' => 'float',
        'original_disbursed_amount' => 'float',
        'retroactive_difference_amount' => 'float',
        'historical_entry_mode' => 'boolean',
        'snapshot' => 'array',
        'calculation_snapshot' => 'array',
        'documents' => 'array',
    ];

    public function member()
    {
        return $this->belongsTo(Member::class);
    }

    public function getExitDateAttribute(): ?\Carbon\Carbon
    {
        $raw = $this->attributes['exit_date'] 
            ?? ($this->snapshot['data']['settlement_date'] 
            ?? ($this->calculation_snapshot['data']['settlement_date'] 
            ?? ($this->parentClaim?->exit_date 
            ?? $this->settlement_date)));
        return $raw ? \Carbon\Carbon::parse($raw) : null;
    }

    public function getSalaryUsedAttribute(): ?float
    {
        $val = $this->attributes['salary_used'] 
            ?? ($this->snapshot['data']['basic_salary'] 
            ?? ($this->calculation_snapshot['data']['basic_salary'] 
            ?? ($this->parentClaim?->salary_used 
            ?? null)));
        return $val !== null ? (float) $val : null;
    }

    public function getExcludedServiceMonthsAttribute(): int
    {
        $val = $this->attributes['excluded_service_months']
            ?? ($this->snapshot['data']['excluded_service_months']
            ?? ($this->calculation_snapshot['data']['excluded_service_months']
            ?? ($this->snapshot['data']['excluded_months']
            ?? ($this->parentClaim?->excluded_service_months
            ?? 0))));

        return (int) $val;
    }

    public function getServiceExclusionReasonAttribute(): ?string
    {
        return $this->attributes['service_exclusion_reason']
            ?? ($this->snapshot['data']['service_exclusion_reason']
            ?? ($this->calculation_snapshot['data']['service_exclusion_reason']
            ?? ($this->parentClaim?->service_exclusion_reason
            ?? null)));
    }

    public function getCaseTypeNameAttribute(): string
    {
        return match ($this->case_type) {
            'retirement' => 'بلوغ سن التقاعد',
            'death' => 'وفاة أثناء الخدمة',
            'resignation' => 'استقالة أو إنهاء خدمة',
            'disability' => 'عجز كلي أو جزئي',
            default => $this->reason ?: ($this->case_type ?: 'ميزة تأمينية'),
        };
    }

    public function getDisbursementProgressAttribute(): array
    {
        return \App\Support\DisbursementLifecycle::resolveClaimProgress($this);
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return $this->disbursement_progress['badge_class'];
    }

    public function getStatusNameAttribute(): string
    {
        if ($this->status === 'paid') {
            return $this->disbursement_progress['label'];
        }

        return system_term('benefits.status.'.$this->status, match ($this->status) {
            'approved' => 'معتمدة وموافَق عليها',
            'rejected' => 'مرفوضة',
            'submitted', 'under_review' => 'قيد المراجعة والتدقيق',
            default => $this->status ?: 'غير محدد',
        });
    }

    public function benefitType()
    {
        return $this->belongsTo(BenefitType::class, 'benefit_type_id')->withDefault([
            'name' => $this->case_type_name,
        ]);
    }

    public function journalEntry()
    {
        return $this->belongsTo(JournalEntry::class);
    }

    public function voucher()
    {
        return $this->hasOne(Voucher::class);
    }

    public function benefitVoucher()
    {
        return $this->hasOne(BenefitVoucher::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function checks()
    {
        return $this->morphMany(Check::class, 'payable');
    }

    public function parentClaim()
    {
        return $this->belongsTo(BenefitClaim::class, 'parent_claim_id');
    }

    public function adjustmentClaims()
    {
        return $this->hasMany(BenefitClaim::class, 'parent_claim_id');
    }

    public function isAdjustment(): bool
    {
        return $this->claim_type === 'adjustment';
    }

    public function bylawVersion()
    {
        return $this->belongsTo(BylawVersion::class);
    }

    public function actuarialStudy()
    {
        return $this->belongsTo(ActuarialStudy::class);
    }

    public function benefitMemo()
    {
        return $this->belongsTo(BenefitMemo::class, 'benefit_memo_id');
    }
}
