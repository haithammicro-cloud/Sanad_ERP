<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\AccountReportMapping;
use Illuminate\Database\Seeder;

class AccountReportMappingsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $accounts = Account::all()->keyBy('code');

        $mappings = [
            // =========================
            // 1. الميزانية العمومية (Balance Sheet)
            // =========================
            // أصول متداولة
            '11'     => ['statement' => 'balance_sheet', 'section' => 'current_assets', 'display_order' => 10, 'sign' => 1],
            '1101'   => ['statement' => 'balance_sheet', 'section' => 'current_assets', 'display_order' => 11, 'sign' => 1],
            '110101' => ['statement' => 'balance_sheet', 'section' => 'current_assets', 'display_order' => 12, 'sign' => 1],
            '1102'   => ['statement' => 'balance_sheet', 'section' => 'current_assets', 'display_order' => 13, 'sign' => 1],
            '1103'   => ['statement' => 'balance_sheet', 'section' => 'current_assets', 'display_order' => 14, 'sign' => 1],
            '1104'   => ['statement' => 'balance_sheet', 'section' => 'current_assets', 'display_order' => 15, 'sign' => 1],

            // أصول غير متداولة واستثمارات
            '12'     => ['statement' => 'balance_sheet', 'section' => 'non_current_assets', 'display_order' => 20, 'sign' => 1],
            '1201'   => ['statement' => 'balance_sheet', 'section' => 'non_current_assets', 'display_order' => 21, 'sign' => 1],
            '1202'   => ['statement' => 'balance_sheet', 'section' => 'non_current_assets', 'display_order' => 22, 'sign' => 1],
            '1205'   => ['statement' => 'balance_sheet', 'section' => 'non_current_assets', 'display_order' => 23, 'sign' => 1],

            // خصوم متداولة
            '21'     => ['statement' => 'balance_sheet', 'section' => 'current_liabilities', 'display_order' => 30, 'sign' => 1],
            '2101'   => ['statement' => 'balance_sheet', 'section' => 'current_liabilities', 'display_order' => 31, 'sign' => 1],
            '2102'   => ['statement' => 'balance_sheet', 'section' => 'current_liabilities', 'display_order' => 32, 'sign' => 1],

            // خصوم طويلة الأجل والتزامات
            '22'     => ['statement' => 'balance_sheet', 'section' => 'long_term_liabilities', 'display_order' => 40, 'sign' => 1],
            '2205'   => ['statement' => 'balance_sheet', 'section' => 'long_term_liabilities', 'display_order' => 41, 'sign' => 1],

            // حقوق الملكية والاحتياطيات
            '31'     => ['statement' => 'balance_sheet', 'section' => 'equity', 'display_order' => 50, 'sign' => 1],
            '3101'   => ['statement' => 'balance_sheet', 'section' => 'equity', 'display_order' => 51, 'sign' => 1],

            // =========================
            // 2. قائمة الإيرادات والمصروفات (Income Statement)
            // =========================
            // إيرادات
            '41'     => ['statement' => 'income_statement', 'section' => 'revenues', 'display_order' => 10, 'sign' => 1],
            '4101'   => ['statement' => 'income_statement', 'section' => 'revenues', 'display_order' => 11, 'sign' => 1],
            '4102'   => ['statement' => 'income_statement', 'section' => 'revenues', 'display_order' => 12, 'sign' => 1],
            '4103'   => ['statement' => 'income_statement', 'section' => 'revenues', 'display_order' => 13, 'sign' => 1],
            '4104'   => ['statement' => 'income_statement', 'section' => 'revenues', 'display_order' => 14, 'sign' => 1],
            '4105'   => ['statement' => 'income_statement', 'section' => 'revenues', 'display_order' => 15, 'sign' => 1],
            '42'     => ['statement' => 'income_statement', 'section' => 'revenues', 'display_order' => 16, 'sign' => 1],
            '4201'   => ['statement' => 'income_statement', 'section' => 'revenues', 'display_order' => 17, 'sign' => 1],

            // مصروفات
            '51'     => ['statement' => 'income_statement', 'section' => 'expenses', 'display_order' => 20, 'sign' => 1],
            '5101'   => ['statement' => 'income_statement', 'section' => 'expenses', 'display_order' => 21, 'sign' => 1],
            '5102'   => ['statement' => 'income_statement', 'section' => 'expenses', 'display_order' => 22, 'sign' => 1],
            '5105'   => ['statement' => 'income_statement', 'section' => 'expenses', 'display_order' => 23, 'sign' => 1],
        ];

        foreach ($mappings as $code => $data) {
            if (isset($accounts[$code])) {
                AccountReportMapping::updateOrCreate(
                    [
                        'account_id' => $accounts[$code]->id,
                        'statement' => $data['statement'],
                    ],
                    [
                        'section' => $data['section'],
                        'display_order' => $data['display_order'],
                        'sign' => $data['sign'],
                        'notes' => 'تصنيف أولي مبني على شجرة الحسابات (يتطلب مراجعة محاسبية)',
                    ]
                );
            }
        }
    }
}
