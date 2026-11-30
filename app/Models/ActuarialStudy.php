<?php

namespace App\Models;

use App\Services\FundConfigService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ActuarialStudy extends Model
{
    use HasFactory;

    protected $table = 'actuarial_studies';

    protected $guarded = ['id'];

    protected $casts = [
        'effective_from' => 'date',
        'effective_to' => 'date',
        'reference_salary_date' => 'date',
        'escalation_start_date' => 'date',
        'actual_service_factor' => 'float',
        'credited_service_factor' => 'float',
        'annual_escalation_rate' => 'float',
        'resignation_refund_percentage' => 'float',
        'min_death_disability_months' => 'integer',
        'max_loan_percentage_of_contributions' => 'float',
        'max_loan_duration_months' => 'integer',
        'loan_interest_rate' => 'float',
        'loan_delay_penalty_rate' => 'float',
        'loan_settlement_waive_interest' => 'boolean',
        'secondment_rate_under_20' => 'float',
        'secondment_rate_20_40' => 'float',
        'secondment_rate_40_50' => 'float',
        'secondment_rate_50_plus' => 'float',
        'secondment_delay_interest_rate' => 'float',
        'secondment_advance_annual_payment' => 'boolean',
        'member_rate_under_20' => 'float',
        'member_rate_20_40' => 'float',
        'member_rate_40_50' => 'float',
        'member_rate_50_plus' => 'float',
        'mass_exit_threshold_percentage' => 'float',
        'max_admin_expenses_percentage' => 'float',
        'petty_cash_limit' => 'float',
        'cash_disbursement_limit' => 'float',
        'membership_fee_base_months' => 'float',
        'is_active' => 'boolean',
        'approved_at' => 'datetime',
    ];

    /**
     * منشئ مسودة الدراسة (Maker)
     */
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * معتمد الدراسة (Checker)
     */
    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function isPublished(): bool
    {
        return $this->status === 'published';
    }

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    /**
     * جلب الدراسة الاكتوارية السارية في تاريخ محدد (T-29: مفوضة لـ FundConfigService::actuarialStudyAsOf)
     */
    public static function getForDate($date): ?self
    {
        return app(FundConfigService::class)->actuarialStudyAsOf($date);
    }

    /**
     * جلب الدراسة الاكتوارية الحالية موحدة (SET-05)
     */
    public static function current(): ?self
    {
        return app(FundConfigService::class)->currentActuarialStudy();
    }

    /**
     * التحقق مما إذا كانت هذه الدراسة هي الدراسة السارية حالياً (المعتمدة)
     */
    public function isCurrent(): bool
    {
        $current = static::current();

        return $current && $current->id === $this->id;
    }

    /**
     * استعلام موحد للتحقق من عدم وجود تداخل زمني بين فترات سريان الدراسات الاكتوارية (SET-12)
     */
    public function scopeOverlapping($query, string $from, ?string $to = null, ?int $excludeId = null)
    {
        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }

        return $query->where(function ($q) use ($from, $to) {
            if ($to) {
                $q->where(function ($sub) use ($from, $to) {
                    $sub->where('effective_from', '<=', $to)
                        ->where(function ($inner) use ($from) {
                            $inner->whereNull('effective_to')
                                ->orWhere('effective_to', '>=', $from);
                        });
                });
            } else {
                $q->whereNull('effective_to')
                    ->orWhere('effective_to', '>=', $from);
            }
        });
    }

    /**
     * فحص وجود تداخل زمني موحد للدراسات الاكتوارية (SET-12)
     */
    public static function hasOverlap(string $from, ?string $to = null, ?int $excludeId = null): bool
    {
        return static::query()->overlapping($from, $to, $excludeId)->exists();
    }

    /**
     * التحقق مما إذا كان هناك تصعيد سنوي للأجر في تاريخ خروج العضو
     */
    public function hasEscalationAsOf($date): bool
    {
        if ($this->annual_escalation_rate <= 0 || ! $this->escalation_start_date) {
            return false;
        }

        $targetDate = Carbon::parse($date);

        return $targetDate->greaterThanOrEqualTo($this->escalation_start_date);
    }

    /**
     * حساب عدد سنوات التصعيد السنوي إن وجدت
     */
    public function getEscalationYearsCount($date): int
    {
        if (! $this->hasEscalationAsOf($date)) {
            return 0;
        }

        $targetDate = Carbon::parse($date);

        // كل سنة تمر بعد تاريخ بدء التصعيد تحتسب سنة زيادة
        return max(1, (int) $this->escalation_start_date->diffInYears($targetDate) + 1);
    }

    /**
     * @deprecated (SET-01) تُدار نسب اشتراكات الأعضاء حصرياً عبر جدول contribution_rates
     * نسبة اشتراك العضو الأساسية حسب الفئة العمرية (مادة 5 بند أ)
     */
    public function getMemberContributionRateForAge($age): float
    {
        $age = (int) $age;
        if ($age < 20) {
            return (float) ($this->member_rate_under_20 ?: 4.0);
        } elseif ($age < 40) {
            return (float) ($this->member_rate_20_40 ?: 5.0);
        } elseif ($age < 50) {
            return (float) ($this->member_rate_40_50 ?: 6.0);
        }

        return (float) ($this->member_rate_50_plus ?: 7.0);
    }

    /**
     * @deprecated (SET-01) تُدار نسب اشتراكات الإعارات والإجازات حصرياً عبر جدول secondment_rates
     * نسبة اشتراك الإعارات والإجازات بدون مرتب والندب والنقل السيادي (مادة 10 ومادة 12)
     */
    public function getSecondmentContributionRateForAge($age): float
    {
        $age = (int) $age;
        if ($age < 20) {
            return (float) ($this->secondment_rate_under_20 ?: 10.5);
        } elseif ($age < 40) {
            return (float) ($this->secondment_rate_20_40 ?: 13.0);
        } elseif ($age < 50) {
            return (float) ($this->secondment_rate_40_50 ?: 15.5);
        }

        return (float) ($this->secondment_rate_50_plus ?: 18.0);
    }
}
