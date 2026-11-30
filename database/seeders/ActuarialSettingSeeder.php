<?php

namespace Database\Seeders;

use App\Models\ActuarialStudy;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ActuarialSettingSeeder extends Seeder
{
    public function run(): void
    {
        // 1. تسجيل الإصدار الاكتواري الساري ديناميكياً (DEPRECATED TABLE: actuarial_settings - T-13)
        // يتم جلب البيانات ديناميكياً من جدول الدراسات الاكتوارية دون أي أسماء أو تواريخ ثابتة في الكود
        $activeStudy = ActuarialStudy::where('is_active', true)->orderBy('effective_from', 'desc')->first();
        $versionName = $activeStudy ? "دراسة رقم {$activeStudy->study_number} ({$activeStudy->name})" : 'الإصدار الاكتواري النشط';
        $effectiveDate = $activeStudy?->effective_from?->toDateString() ?? '1994-06-01';
        $studyId = $activeStudy?->id;

        if (Schema::hasTable('actuarial_settings')) {
            $data = [
                'version_name' => $versionName,
                'effective_date' => $effectiveDate,
                'is_active' => true,
                'updated_at' => now(),
            ];

            if (Schema::hasColumn('actuarial_settings', 'actuarial_study_id')) {
                $data['actuarial_study_id'] = $studyId;
            }

            DB::table('actuarial_settings')->updateOrInsert(
                ['is_active' => true],
                $data
            );
        }

        // 2. إدخال جدول نسب سن الخروج (من 20 إلى 60)
        $exitPercentages = [
            20 => 0.05, 21 => 0.05, 22 => 0.05, 23 => 0.06, 24 => 0.06,
            25 => 0.07, 26 => 0.07, 27 => 0.08, 28 => 0.09, 29 => 0.09,
            30 => 0.10, 31 => 0.11, 32 => 0.12, 33 => 0.13, 34 => 0.14,
            35 => 0.15, 36 => 0.16, 37 => 0.17, 38 => 0.18, 39 => 0.20,
            40 => 0.21, 41 => 0.23, 42 => 0.25, 43 => 0.27, 44 => 0.29,
            45 => 0.32, 46 => 0.34, 47 => 0.37, 48 => 0.40, 49 => 0.43,
            50 => 0.46, 51 => 0.50, 52 => 0.54, 53 => 0.58, 54 => 0.63,
            55 => 0.68, 56 => 0.74, 57 => 0.79, 58 => 0.86, 59 => 0.93,
            60 => 1.00,
        ];

        $hasExitAge = Schema::hasColumn('exit_age_percentages', 'exit_age');
        $hasAge = Schema::hasColumn('exit_age_percentages', 'age');
        $matchCol = $hasExitAge ? 'exit_age' : 'age';

        foreach ($exitPercentages as $age => $percentage) {
            $data = [
                'percentage' => $percentage,
                'created_at' => now(),
                'updated_at' => now(),
            ];
            if ($hasExitAge) {
                $data['exit_age'] = $age;
            }
            if ($hasAge) {
                $data['age'] = $age;
            }

            DB::table('exit_age_percentages')->updateOrInsert(
                [$matchCol => $age],
                $data
            );
        }

        // 3. إدخال معدلات الاشتراك الشهري للإعارات والاستمرار
        $contributionRates = [
            [
                'age_category' => 'أقل من 20 سنة',
                'age_from' => 0,
                'age_to' => 19,
                'member_rate' => 4.00,
                'full_rate' => 10.50,
            ],
            [
                'age_category' => 'من 20 إلى أقل من 40 سنة',
                'age_from' => 20,
                'age_to' => 39,
                'member_rate' => 5.00,
                'full_rate' => 13.00,
            ],
            [
                'age_category' => 'من 40 إلى أقل من 50 سنة',
                'age_from' => 40,
                'age_to' => 49,
                'member_rate' => 6.00,
                'full_rate' => 15.50,
            ],
            [
                'age_category' => '50 سنة فأكثر',
                'age_from' => 50,
                'age_to' => null,
                'member_rate' => 7.00,
                'full_rate' => 18.00,
            ],
        ];

        foreach ($contributionRates as $rate) {
            DB::table('contribution_rates')->updateOrInsert(
                ['age_category' => $rate['age_category']],
                array_merge($rate, ['created_at' => now(), 'updated_at' => now()])
            );
        }
    }
}
