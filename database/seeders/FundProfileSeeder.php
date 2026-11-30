<?php

namespace Database\Seeders;

use App\Models\FundProfile;
use App\Services\FundConfigService;
use Illuminate\Database\Seeder;

class FundProfileSeeder extends Seeder
{
    public function run(): void
    {
        FundProfile::firstOrCreate(
            ['is_active' => true],
            [
                'name' => 'صندوق التأمين الخاص للعاملين بالهيئة العامة للطرق والكباري',
                'short_name' => 'صندوق الطرق والكباري',
                'entity_name' => 'الهيئة العامة للطرق والكباري',
                'decree_number' => '548',
                'decree_year' => '1994',
                'decree_text' => 'قرار وزير الاقتصاد رقم 548 لسنة 1994',
                'registration_number' => '548/1994',
                'tax_number' => '100-245-890', // TODO_VERIFY: مراجعة الرقم الضريبي الفعلي
                'address' => 'مبنى وزارة النقل - الهيئة العامة للطرق والكباري - مدينة نصر - القاهرة', // TODO_VERIFY: مراجعة العنوان الرسمي
                'phone' => '02-23456789', // TODO_VERIFY: مراجعة الهاتف المعتمد
                'email' => 'info@roads-fund.gov.eg', // TODO_VERIFY: مراجعة البريد الإلكتروني الرسمي
                'website' => 'https://roads-fund.gov.eg', // TODO_VERIFY: مراجعة الموقع الرسمي
                'currency_name' => 'جنيه مصري',
                'currency_symbol' => 'ج.م',
                'fiscal_year_start_month' => 1,
                'fiscal_year_start_day' => 1,
                'supervisory_authority' => 'الهيئة العامة للرقابة المالية (FRA)',
                'governing_law' => 'قرار وزير الاقتصاد رقم 548 لسنة 1994 المنشئ للصندوق والقانون رقم 54 لسنة 1975',
                'signers' => [
                    'chairman' => 'رئيس مجلس الإدارة',
                    'treasurer' => 'أمين الصندوق',
                    'manager' => 'المدير التنفيذي',
                    'accountant' => 'المحاسب المالي',
                ],
                'account_mappings' => [
                    'benefit_settlement_expense' => '5101',
                    'member_loans_asset' => '1103',
                    'loans_asset' => '1103',
                    'default_bank' => '1101',
                    'default_cash' => '1102',
                    'subscriptions_revenue' => '4101',
                    'membership_fees_revenue' => '4102',
                    'investment_revenue' => '4103',
                    'loan_admin_fees_revenue' => '4104',
                    'loan_interest_revenue' => '4104',
                    'delay_interest_revenue' => '4105',
                    'loan_penalty_revenue' => '4105',
                    'other_revenues' => '4201',
                    'checks_under_collection' => '1104',
                    'bank_charges' => '5102',
                    'admin_expense' => '5105',
                ],
                'bylaw_rules' => FundConfigService::defaultBylawRules(),
                'is_active' => true,
                'is_configured' => false,
            ]
        );

        $existing = FundProfile::current();
        if ($existing) {
            $defaultRules = FundConfigService::defaultBylawRules();
            $defaultMappings = ['other_revenues' => '4201'];
            $existing->update([
                'bylaw_rules' => array_merge($defaultRules, $existing->bylaw_rules ?? []),
                'account_mappings' => array_merge($defaultMappings, $existing->account_mappings ?? []),
            ]);
        }
    }
}
