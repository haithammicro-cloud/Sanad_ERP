<?php

namespace App\Services\Reports;

use App\Models\BenefitClaim;
use App\Models\Loan;
use App\Models\Member;
use App\Models\MonthlySubscription;

class ReportFieldResolver
{
    /**
     * حل وتعيين قيمة حقل محسوب بناءً على الكائن المعني
     */
    public function resolve(string $sourceRef, mixed $model): mixed
    {
        if (method_exists($this, $sourceRef)) {
            return $this->{$sourceRef}($model);
        }

        // إذا كانت السمة موجودة كـ Accessor على النموذج مباشرة
        if (is_object($model) && isset($model->{$sourceRef})) {
            return $model->{$sourceRef};
        }

        return null;
    }

    /**
     * احتساب الحالة الإدارية للعضو
     */
    public function resolveMemberStatus(Member $member): string
    {
        if ($member->is_seconded) {
            return 'إعارة / إجازة خاصة';
        }

        if ($member->retirement_date && $member->retirement_date->isPast()) {
            return 'متقاعد (بلوغ السن)';
        }

        $hasClaim = $member->relationLoaded('benefitClaims')
            ? $member->benefitClaims->whereIn('status', ['approved', 'paid'])->isNotEmpty()
            : $member->benefitClaims()->whereIn('status', ['approved', 'paid'])->exists();

        if ($hasClaim) {
            return 'مسوى ومصروف المستحقات';
        }

        return 'عضو عامل نشط';
    }

    /**
     * صياغة فترة الاشتراك بصيغة YYYY-MM
     */
    public function resolveSubscriptionPeriod(MonthlySubscription $subscription): string
    {
        if ($subscription->year && $subscription->month) {
            return sprintf('%04d-%02d', $subscription->year, $subscription->month);
        }

        if ($subscription->deduction_date) {
            return $subscription->deduction_date->format('Y-m');
        }

        return '';
    }

    /**
     * احتساب رصيد القرض المتبقي
     */
    public function resolveLoanRemainingBalance(Loan $loan): float
    {
        if ($loan->relationLoaded('installments')) {
            return (float) $loan->installments->where('is_paid', false)->sum('amount');
        }

        return (float) $loan->installments()->where('is_paid', false)->sum('amount');
    }
}
