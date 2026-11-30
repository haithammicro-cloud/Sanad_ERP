<?php

namespace App\Services;

use App\Models\MembershipFee;
use App\Models\Setting;
use Carbon\Carbon;

class MembershipFeeService
{
    /**
     * حساب رسوم الانضمام لعضو جديد وفق اللائحة (المادة 6 والمادة 8) (MF-01)
     * مع تطبيق الاستيفاء الخطي للشهور والكسور بين الشرائح العمرية (Linear Interpolation)
     */
    public function calculateJoiningFee(
        string $birthDate,
        string $joinDate,
        float $wageAtJoin,
        ?string $asOfDate = null,
        ?bool $interpolateMonths = null
    ): array {
        $birth = Carbon::parse($birthDate)->startOfDay();
        $join = Carbon::parse($joinDate)->startOfDay();
        $refDate = $asOfDate ? Carbon::parse($asOfDate)->startOfDay() : $join;

        $retirementDate = $birth->copy()->addYears(60);
        $isFounder = $join->between(Carbon::parse('1994-06-01'), Carbon::parse('1994-09-01'));

        $fixedFeeMonths = (float) fund_rule('new_member_fixed_fee_months', 0.5);
        $baseFee = round($wageAtJoin * $fixedFeeMonths, 2);

        // خيار احتساب أثر الشهور بنسبة وتناسب (الاستيفاء الخطي) من الإعدادات العامة واللائحة
        if ($interpolateMonths === null) {
            $interpolateMonths = filter_var(
                Setting::where('key', 'membership_fee_interpolate_months')->value('value')
                ?? Setting::where('key', 'enable_membership_fee_month_interpolation')->value('value')
                ?? fund_rule('membership_fee_interpolate_months', true),
                FILTER_VALIDATE_BOOLEAN
            );
        }

        // 1. حساب السن الدقيق بالسنوات والشهور والأيام في تاريخ المرجع
        $ageYears = (int) $birth->diffInYears($refDate);
        $lastBirthday = $birth->copy()->addYears($ageYears);
        $monthsDiff = (int) $lastBirthday->diffInMonths($refDate);
        $lastMonthDay = $lastBirthday->copy()->addMonths($monthsDiff);
        $daysDiff = (int) $lastMonthDay->diffInDays($refDate);

        // جبر كسر الشهر: إذا بلغت الأيام 15 يوماً فأكثر تُجبر لشهراً كاملاً وفق القواعد اللائحية
        $extraMonths = $monthsDiff;
        if ($daysDiff >= 15) {
            $extraMonths += 1;
        }
        if ($extraMonths >= 12) {
            $ageYears += 1;
            $extraMonths = 0;
        }

        $remainingYears = $ageYears >= 60 ? 0 : (60 - $ageYears);

        $multiplier = 0.00;
        $baseMultiplier = 0.00;
        $nextMultiplier = 0.00;
        $diff = 0.00;
        $monthlyIncrement = 0.00;

        if (! $isFounder && $ageYears >= 21 && $ageYears < 60) {
            $multipliers = $this->getMultipliers();

            // المعامل للشريحة العمرية الأساسية
            $baseMultiplier = (float) ($multipliers[(string) $remainingYears] ?? 0.00);

            if ($interpolateMonths && $extraMonths > 0 && $remainingYears > 0) {
                // الشريحة العمرية التالية (السن + 1 => متبقي - 1)
                $nextRemainingYears = $remainingYears - 1;
                $nextMultiplier = (float) ($multipliers[(string) $nextRemainingYears] ?? $baseMultiplier);

                // الفارق بين الشريحتين وتوزيعه خطياً بنسبة وتناسب على 12 شهراً
                $diff = $nextMultiplier - $baseMultiplier;
                $monthlyIncrement = ($diff / 12) * $extraMonths;
                $multiplier = $baseMultiplier + $monthlyIncrement;
            } else {
                $multiplier = $baseMultiplier;
                $nextMultiplier = $baseMultiplier;
                $diff = 0.00;
                $monthlyIncrement = 0.00;
            }
        }

        $variableFee = round($wageAtJoin * $multiplier, 2);
        $totalFee = $baseFee + $variableFee;

        return [
            'birth_date' => $birth->format('Y-m-d'),
            'retirement_date' => $retirementDate->format('Y-m-d'),
            'age_years' => $ageYears,
            'extra_months' => $extraMonths,
            'days_remainder' => $daysDiff,
            'remaining_years' => $remainingYears,
            'exact_years_remaining' => round($remainingYears - ($extraMonths / 12), 2),
            'is_founder' => $isFounder,
            'fixed_fee_months' => $fixedFeeMonths,
            'base_multiplier' => round($baseMultiplier, 4),
            'next_multiplier' => round($nextMultiplier, 4),
            'multiplier_diff' => round($diff, 4),
            'monthly_increment' => round($monthlyIncrement, 4),
            'multiplier' => round($multiplier, 4),
            'applied_multiplier' => round($multiplier, 4),
            'base_fee' => $baseFee,
            'base_half_month_fee' => $baseFee,
            'variable_fee' => $variableFee,
            'total_fee' => $totalFee,
            'total_joining_fee' => $totalFee,
            'interpolate_months' => $interpolateMonths,
            'is_proportional_months_enabled' => $interpolateMonths,
        ];
    }

    public function getMultipliers(): array
    {
        $dbFees = MembershipFee::all();
        if ($dbFees->isNotEmpty()) {
            $multipliers = [];
            foreach ($dbFees as $f) {
                $multipliers[(string) $f->remaining_years] = (float) $f->multiplier_months;
            }

            return $multipliers;
        }

        $savedMultipliers = Setting::where('key', 'joining_fee_multipliers')->value('value');
        if ($savedMultipliers) {
            $decoded = json_decode($savedMultipliers, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return [];
    }
}
