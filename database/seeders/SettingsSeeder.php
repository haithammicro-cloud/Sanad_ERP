<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SettingsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * جعل البذر idempotent تماماً باستخدام updateOrInsert وإسناد الطوابع الزمنية (T-23)
     */
    public function run(): void
    {
        $startDate = '1994-06-01'; // تاريخ تأسيس الصندوق كبداية السريان الأولى

        // 1. استقطاعات الفئات العمرية (age_category_deductions)
        // PENDING_LEGAL_CONFIRMATION: L-02 (الإبقاء عليها كأرشيف مع الحفاظ على التوافق التام)
        if (Schema::hasTable('age_category_deductions')) {
            $deductions = [
                ['min_age' => 0,  'max_age' => 19,   'deduction_percentage' => 4.00, 'effective_from' => $startDate],
                ['min_age' => 20, 'max_age' => 39,   'deduction_percentage' => 5.00, 'effective_from' => $startDate],
                ['min_age' => 40, 'max_age' => 49,   'deduction_percentage' => 6.00, 'effective_from' => $startDate],
                ['min_age' => 50, 'max_age' => null, 'deduction_percentage' => 7.00, 'effective_from' => $startDate],
            ];

            foreach ($deductions as $deduction) {
                DB::table('age_category_deductions')->updateOrInsert(
                    [
                        'min_age' => $deduction['min_age'],
                        'effective_from' => $deduction['effective_from'],
                    ],
                    [
                        'max_age' => $deduction['max_age'],
                        'deduction_percentage' => $deduction['deduction_percentage'],
                        'effective_to' => null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );
            }
        }

        // 2. إعدادات جدول settings الأساسية (idempotent مع الفهرس الفريد key, effective_from)
        if (Schema::hasTable('settings')) {
            $settings = [
                ['key' => 'min_annual_resources',        'display_name' => 'الحد الأدنى للموارد السنوية (بالجنيه)',        'value' => '5500000', 'type' => 'number',  'effective_from' => $startDate],
                ['key' => 'loan_interest_rate',          'display_name' => 'فائدة القرض / الفرصة البديلة (%)',             'value' => '12.50',   'type' => 'decimal', 'effective_from' => $startDate],
                ['key' => 'loan_max_duration_months',    'display_name' => 'الحد الأقصى لمدة القرض (بالشهور)',            'value' => '36',      'type' => 'number',  'effective_from' => $startDate],
                ['key' => 'loan_delay_rate',             'display_name' => 'مصروف تأخير القسط لكل شهر (%)',                'value' => '12.50',   'type' => 'decimal', 'effective_from' => $startDate],
                ['key' => 'max_loan_percentage_fund',    'display_name' => 'الحد الأقصى للقروض من أموال الصندوق (%)',       'value' => '25',      'type' => 'decimal', 'effective_from' => $startDate],
                ['key' => 'max_loan_percentage_member',  'display_name' => 'الحد الأقصى للقرض من اشتراكات العضو (%)',      'value' => '75',      'type' => 'decimal', 'effective_from' => $startDate],
                ['key' => 'admin_expenses_limit',        'display_name' => 'الحد الأقصى للمصروفات الإدارية (%)',           'value' => '3',       'type' => 'decimal', 'effective_from' => $startDate],
                ['key' => 'retirement_age',              'display_name' => 'سن التقاعد القانوني (بالسنوات)',              'value' => '60',      'type' => 'number',  'effective_from' => $startDate],
            ];

            foreach ($settings as $setting) {
                DB::table('settings')->updateOrInsert(
                    [
                        'key' => $setting['key'],
                        'effective_from' => $setting['effective_from'],
                    ],
                    [
                        'display_name' => $setting['display_name'],
                        'value' => $setting['value'],
                        'type' => $setting['type'],
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );
            }
        }
    }
}
