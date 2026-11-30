<?php

namespace App\Services;

use App\Models\InsuranceSetting;
use App\Models\Member;
use Carbon\Carbon;

class SettlementService
{
    /**
     * حساب مكافأة نهاية الخدمة والتسوية العمرية لعضو معين.
     *
     * @param  string|null  $endDate  تاريخ انتهاء الخدمة (افتراضياً اليوم)
     */
    public function calculate(Member $member, ?string $endDate = null): array
    {
        $endDate = $endDate ? Carbon::parse($endDate) : Carbon::now();
        if (! $member->hiring_date || ! $member->birth_date) {
            throw new \InvalidArgumentException('لا يمكن حساب التسوية قبل استكمال تاريخ التعيين وتاريخ الميلاد.');
        }

        $hiringDate = Carbon::parse($member->hiring_date);
        $birthDate = Carbon::parse($member->birth_date);

        // 1. حساب مدة الخدمة الفعلية (بالسنوات والأشهر)
        $serviceYears = $hiringDate->diffInYears($endDate);
        $serviceMonths = $hiringDate->copy()->addYears($serviceYears)->diffInMonths($endDate);

        // 2. حساب عمر العضو بدقة عند تاريخ التسوية
        $ageAtSettlement = $birthDate->diffInYears($endDate);

        // 3. تحديد معامل الخصم أو الاستحقاق بناءً على الفئة العمرية للعضو
        $ageMultiplier = $this->getAgeCategoryRate($ageAtSettlement);

        // 4. حساب المكافأة الأساسية (مثال معتمد: أجر شهر عن كل سنة خدمة)
        $totalServiceYearsFloat = $serviceYears + ($serviceMonths / 12);
        $activeSalary = $member->activeSalaryAsOf($endDate);
        $baseReward = $totalServiceYearsFloat * $activeSalary;

        // 5. تطبيق نسبة الفئة العمرية على إجمالي المكافأة
        $netReward = $baseReward * $ageMultiplier;

        return [
            'service_duration' => "{$serviceYears} سنة و {$serviceMonths} شهر",
            'age' => $ageAtSettlement,
            'basic_salary' => $activeSalary,
            'base_reward' => round($baseReward, 2),
            'age_multiplier' => $ageMultiplier,
            'net_reward' => round($netReward, 2),
        ];
    }

    /**
     * تحديد نسب الخصم أو التعديل المالي لكل فئة عمرية (حسب لوحة الصندوق).
     *
     * @float
     */
    private function getAgeCategoryRate(int $age): float
    {
        $setting = InsuranceSetting::where('age_from', '<=', $age)
            ->where('age_to', '>=', $age)
            ->where('is_active', true)
            ->orderBy('age_from', 'asc')
            ->first();

        // إذا وُجدت الشريحة يتم إرجاع المعامل المحدد، وإلا يتم الاعتماد على المعامل الافتراضي (1.00)
        return $setting ? (float) $setting->discount_rate : 1.00;
    }
}
