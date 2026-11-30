<?php

namespace App\Models;

use App\Traits\Auditable;
use App\Traits\HasApproval;
use App\Traits\HasAttachments;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Loan extends Model
{
    use Auditable, HasApproval, HasAttachments, HasFactory, SoftDeletes;

    protected $fillable = [
        'loan_memo_id',
        'member_id',
        'total_paid_subscriptions',
        'allowed_loan_amount',
        'requested_loan_amount',
        'interest_rate',
        'duration_months',
        'total_amount_with_interest',
        'monthly_installment',
        'first_installment',
        'status',
        'created_by',
        'approved_by',
        'approved_at',
        'check_number',
        'check_issue_date',
        'check_delivery_date',
        'check_cashing_date',
        'loan_date',
        'is_refinance',
        'settled_loan_id',
        'settlement_amount',
        'settlement_principal',
        'settlement_interest',
        'settlement_waived_interest',
        'net_disbursed_amount',
    ];

    protected $casts = [
        'start_date' => 'date',
        'loan_date' => 'date',
        'check_issue_date' => 'date',
        'loan_amount' => 'float',
        'requested_loan_amount' => 'float',
        'allowed_loan_amount' => 'float',
        'total_paid_subscriptions' => 'float',
        'interest_rate' => 'float',
        'total_amount_with_interest' => 'float',
        'monthly_installment' => 'float',
        'first_installment' => 'float',
        'installment_amount' => 'float',
        'is_refinance' => 'boolean',
        'settlement_amount' => 'float',
        'settlement_principal' => 'float',
        'settlement_interest' => 'float',
        'settlement_waived_interest' => 'float',
        'net_disbursed_amount' => 'float',
    ];

    public function member()
    {
        return $this->belongsTo(Member::class);
    }

    public function guarantor()
    {
        return $this->belongsTo(Member::class, 'guarantor_id');
    }

    public function installments()
    {
        return $this->hasMany(LoanInstallment::class);
    }

    public function settlement()
    {
        return $this->hasOne(LoanSettlement::class);
    }

    public function settledLoan()
    {
        return $this->belongsTo(Loan::class, 'settled_loan_id');
    }

    public function refinancingLoan()
    {
        return $this->hasOne(Loan::class, 'settled_loan_id');
    }

    public function getEffectiveDisbursementAmountAttribute(): float
    {
        return (float) ($this->net_disbursed_amount ?: ($this->requested_loan_amount ?: 0));
    }

    public function memo()
    {
        return $this->belongsTo(LoanMemo::class, 'loan_memo_id');
    }

    public function loanMemo()
    {
        return $this->belongsTo(LoanMemo::class, 'loan_memo_id');
    }

    public function checks()
    {
        return $this->morphMany(Check::class, 'payable');
    }

    public function getAmountAttribute(): float
    {
        return (float) ($this->loan_amount ?: ($this->requested_loan_amount ?: 0));
    }

    public function getTotalAmountAttribute(): float
    {
        return (float) ($this->total_amount_with_interest ?: $this->amount);
    }

    public function getDisbursementProgressAttribute(): array
    {
        return \App\Support\DisbursementLifecycle::resolveLoanProgress($this);
    }

    public function getDisbursementStatusNameAttribute(): string
    {
        return $this->disbursement_progress['label'];
    }

    public function getDisbursementStatusBadgeClassAttribute(): string
    {
        return $this->disbursement_progress['badge_class'];
    }

    public function getStatusNameAttribute(): string
    {
        return system_term('loans.status.'.$this->status, match ($this->status) {
            'approved' => 'معتمدة وجاهزة للصرف',
            'active' => 'سلفة سارية ومنتظمة',
            'paid' => 'مسددة بالكامل',
            'pending' => 'طلب سلفة قيد المراجعة',
            'overdue' => 'متعثرة ومتأخرة في السداد',
            'cancelled' => 'ملغاة',
            default => $this->status ?: 'غير محدد',
        });
    }
}
