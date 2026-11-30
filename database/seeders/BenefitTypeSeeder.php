<?php

namespace Database\Seeders;

use App\Models\BenefitType;
use Illuminate\Database\Seeder;

class BenefitTypeSeeder extends Seeder
{
    public function run()
    {
        $types = [
            [
                'name' => 'انتهاء الخدمة ببلوغ سن التقاعد القانونية',
                'code' => 'RETIREMENT',
                'calculation_method' => 'BASIC_EQUATION',
                'effective_from' => '2026-01-01',
                'effective_to' => null,
                'actual_service_factor' => 1.5,
                'previous_service_factor' => 0.2,
                'description' => 'يستحق العضو الميزة الأساسية الناتجة عن سنوات الاشتراك الفعلي والخدمة السابقة المؤهلة.',
                'requires_committee_approval' => false,
            ],
            [
                'name' => 'الوفاة أو العجز الكلي المستديم المنهي للخدمة',
                'code' => 'DEATH_TOTAL_DISABILITY',
                'calculation_method' => 'MIN_10_MONTHS',
                'effective_from' => '2026-01-01',
                'effective_to' => null,
                'actual_service_factor' => 1.5,
                'previous_service_factor' => 0.2,
                'min_months_limit' => 10,
                'description' => 'تطبق المعادلة الأساسية، على ألا تقل الميزة عن أجر 10 أشهر من أجر الاشتراك.',
                'requires_committee_approval' => false,
            ],
            [
                'name' => 'العجز الجزئي المستديم',
                'code' => 'PARTIAL_DISABILITY',
                'calculation_method' => 'HALF_OR_EXIT_AGE',
                'effective_from' => '2026-01-01',
                'effective_to' => null,
                'percentage_of_other_benefit' => 50, // 50%
                'description' => 'يؤدى للعضو 50% من الميزة المستحقة في حالة العجز الكلي المستديم أو معاملة الخروج أيهما أفضل.',
                'requires_committee_approval' => true,
            ],
            [
                'name' => 'الفصل أو الاستقالة من الصندوق مع استمرار الخدمة',
                'code' => 'RESIGNATION_CONTINUED_SERVICE',
                'calculation_method' => 'REFUND_PERCENTAGE',
                'effective_from' => '2026-01-01',
                'effective_to' => null,
                'refund_percentage' => 80, // 80%
                'description' => 'يرد للعضو 80% من إجمالي الاشتراكات المسددة منه.',
                'requires_committee_approval' => false,
            ],
            [
                'name' => 'أسباب الخروج المحددة (مدة اشتراك أقل من 5 سنوات)',
                'code' => 'EXIT_UNDER_5_YEARS',
                'calculation_method' => 'REFUND_PERCENTAGE',
                'effective_from' => '2026-01-01',
                'effective_to' => null,
                'refund_percentage' => 80, // 80%
                'min_years_threshold' => 5, // أقل من 5
                'description' => 'الفصل، الاستقالة، المعاش المبكر، النقل، انتهاء التعاقد بمدة اشتراك أقل من 5 سنوات.',
                'requires_committee_approval' => false,
            ],
            [
                'name' => 'أسباب الخروج المحددة (مدة اشتراك 5 سنوات فأكثر)',
                'code' => 'EXIT_OVER_5_YEARS',
                'calculation_method' => 'AGE_PERCENTAGE_OR_REFUND',
                'effective_from' => '2026-01-01',
                'effective_to' => null,
                'actual_service_factor' => 1.5,
                'previous_service_factor' => 0.2,
                'refund_percentage' => 80,
                'min_years_threshold' => 5, // أكبر من أو يساوي 5
                'description' => 'الميزة الأساسية تضرب في نسبة سن الخروج، بحد أدنى 80% من إجمالي الاشتراكات.',
                'requires_committee_approval' => false,
            ],
            [
                'name' => 'النقل بقرار سيادي أو انتهاء الخدمة لشاغلي الوظائف القيادية',
                'code' => 'SOVEREIGN_TRANSFER',
                'calculation_method' => 'MEMBER_CHOICE',
                'effective_from' => '2026-01-01',
                'effective_to' => null,
                'description' => 'اختيار العضو بين الاستمرار كعضو عامل أو معاملته معاملة المستقيل.',
                'requires_committee_approval' => true,
            ],
        ];

        foreach ($types as $type) {
            BenefitType::updateOrCreate(
                ['code' => $type['code']],
                $type
            );
        }
    }
}
