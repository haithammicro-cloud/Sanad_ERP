<?php

namespace Tests\Unit;

use App\Models\Loan;
use App\Models\LoanInstallment;
use App\Models\Member;
use App\Services\BenefitCalculationService;
use Carbon\Carbon;
use Database\Seeders\ActuarialSettingSeeder;
use Database\Seeders\ActuarialStudySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BenefitManualAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ActuarialSettingSeeder::class);
        $this->seed(ActuarialStudySeeder::class);
    }

    /**
     * مثال 1: التقاعد - أجر 10,000؛ اشتراك فعلي 20 سنة؛ خدمة سابقة 5 سنوات = 310,000 ج.م
     */
    public function test_example_1_retirement(): void
    {
        $service = new BenefitCalculationService;

        $result = $service->calculate([
            'basic_salary' => 10000,
            'actual_years' => 20,
            'previous_years' => 5,
            'exit_age' => 60,
            'total_contributions' => 100000,
            'case_type' => 'retirement',
            'is_founder' => true,
            'settlement_date' => '2026-01-01',
        ]);

        // (1.5 * 20) + (0.2 * 5) = 30 + 1 = 31 شهر أجر => 310,000
        $this->assertSame(310000.0, $result['base_benefit']);
        $this->assertSame(310000.0, $result['final_benefit']);
    }

    /**
     * مثال 2: وفاة / عجز كلي مع مدة قصيرة 3 سنوات = 100,000 ج.م (حد الـ 10 أشهر)
     */
    public function test_example_2_death_or_total_disability_ten_months_minimum(): void
    {
        $service = new BenefitCalculationService;

        $result = $service->calculate([
            'basic_salary' => 10000,
            'actual_years' => 3,
            'previous_years' => 0,
            'exit_age' => 35,
            'total_contributions' => 15000,
            'case_type' => 'death_disability',
            'settlement_date' => '2026-01-01',
        ]);

        // الأساسية = 10000 * (1.5 * 3) = 45,000. الحد الأدنى 10 أشهر = 100,000
        $this->assertSame(45000.0, $result['base_benefit']);
        $this->assertSame(100000.0, $result['final_benefit']);
    }

    /**
     * مثال 3: عجز جزئي - أجر 10,000؛ 8 سنوات؛ عمر 35؛ اشتراكات 50,000 = 60,000 ج.م (الأفضل للعضو)
     */
    public function test_example_3_partial_disability_better_choice(): void
    {
        $service = new BenefitCalculationService;

        $result = $service->calculate([
            'basic_salary' => 10000,
            'actual_years' => 8,
            'previous_years' => 0,
            'exit_age' => 35,
            'total_contributions' => 50000,
            'case_type' => 'partial_disability',
            'settlement_date' => '2026-01-01',
        ]);

        // ميزة العجز الكلي = 10,000 * (1.5 * 8) = 120,000. نصفها = 60,000
        // ميزة الخروج عند سن 35 (15%): 120,000 * 15% = 18,000؛ حد 80% من الاشتراكات = 40,000 => ميزة الخروج = 40,000
        // الأفضل للعضو = 60,000
        $this->assertSame(120000.0, $result['base_benefit']);
        $this->assertSame(60000.0, $result['final_benefit']);
        $this->assertStringContainsString('60,000', $result['rule_applied']);
    }

    /**
     * مثال 4: خروج أقل من 5 سنوات - اشتراكات مسددة 42,000 = 33,600 ج.م (80% من الاشتراكات)
     */
    public function test_example_4_exit_under_five_years(): void
    {
        $service = new BenefitCalculationService;

        $result = $service->calculate([
            'basic_salary' => 10000,
            'actual_years' => 4,
            'previous_years' => 0,
            'exit_age' => 35,
            'total_contributions' => 42000,
            'case_type' => 'exit_under_5',
            'settlement_date' => '2026-01-01',
        ]);

        // 42,000 * 80% = 33,600
        $this->assertSame(33600.0, $result['final_benefit']);
    }

    /**
     * مثال 5: خروج 5 سنوات فأكثر - أجر 10,000؛ 10 سنوات؛ عمر 45؛ اشتراكات 50,000 = 48,000 ج.م
     */
    public function test_example_5_exit_above_five_years(): void
    {
        $service = new BenefitCalculationService;

        $result = $service->calculate([
            'basic_salary' => 10000,
            'actual_years' => 10,
            'previous_years' => 0,
            'exit_age' => 45,
            'total_contributions' => 50000,
            'case_type' => 'exit_above_5',
            'settlement_date' => '2026-01-01',
        ]);

        // الأساسية = 150,000. نسبة سن 45 = 32% => 48,000 ج.م. حد 80% من الاشتراكات = 40,000 ج.م
        // المستحق = 48,000 ج.م
        $this->assertSame(150000.0, $result['base_benefit']);
        $this->assertSame(48000.0, $result['final_benefit']);
    }

    /**
     * اختبار استقالة من الصندوق مع استمرار الخدمة بالجهة (بند 3.4)
     */
    public function test_resignation_continued_service(): void
    {
        $service = new BenefitCalculationService;

        $result = $service->calculate([
            'basic_salary' => 10000,
            'actual_years' => 12,
            'previous_years' => 0,
            'exit_age' => 50,
            'total_contributions' => 30000,
            'case_type' => 'resignation_continued_service',
            'settlement_date' => '2026-01-01',
        ]);

        // 80% * 30,000 = 24,000
        $this->assertSame(24000.0, $result['final_benefit']);
    }

    /**
     * اختبار النقل بقرار سيادي - خيار الاستمرار (بند 3.7)
     */
    public function test_sovereign_transfer_continue_rates(): void
    {
        $service = new BenefitCalculationService;

        $this->assertSame(10.5, $service->getFullContributionRateForAge(19));
        $this->assertSame(13.0, $service->getFullContributionRateForAge(35));
        $this->assertSame(15.5, $service->getFullContributionRateForAge(45));
        $this->assertSame(18.0, $service->getFullContributionRateForAge(55));

        $result = $service->calculate([
            'basic_salary' => 10000,
            'actual_years' => 15,
            'previous_years' => 0,
            'exit_age' => 45,
            'total_contributions' => 80000,
            'case_type' => 'sovereign_transfer_continue',
            'settlement_date' => '2026-01-01',
        ]);

        $this->assertSame(0.0, $result['final_benefit']);
        $this->assertStringContainsString('15.5%', $result['rule_applied']);
    }

    /**
     * اختبار السداد المعجل للقروض: سداد بدون فائدة مقابل سداد بفائدة
     */
    public function test_loan_settlement_options(): void
    {
        $member = Member::create([
            'employee_id' => 'EMP-LOAN-1',
            'national_id' => '28001011234567',
            'name' => 'عضو مقترض',
            'birth_date' => '1980-01-01',
            'join_date' => '2005-01-01',
            'basic_salary' => 10000,
        ]);

        $loan = Loan::create([
            'member_id' => $member->id,
            'total_paid_subscriptions' => 100000,
            'allowed_loan_amount' => 75000,
            'requested_loan_amount' => 100000,
            'interest_rate' => 16.0,
            'duration_months' => 24,
            'total_amount_with_interest' => 116000,
            'monthly_installment' => 4833.33,
            'loan_date' => '2024-01-01',
            'status' => 'active',
        ]);

        // إنشاء قسطين متبقيين: أصل 40,000 وفوائد 8,000 وغرامة تأخير 500
        LoanInstallment::create([
            'loan_id' => $loan->id,
            'member_id' => $member->id,
            'installment_number' => 1,
            'due_date' => '2026-02-01',
            'principal_amount' => 20000,
            'interest_amount' => 4000,
            'delay_penalty' => 500,
            'status' => 'delayed',
        ]);

        LoanInstallment::create([
            'loan_id' => $loan->id,
            'member_id' => $member->id,
            'installment_number' => 2,
            'due_date' => '2026-03-01',
            'principal_amount' => 20000,
            'interest_amount' => 4000,
            'delay_penalty' => 0,
            'status' => 'pending',
        ]);

        $service = new BenefitCalculationService;

        // 1. خيار سداد بدون فائدة (أصل القرض المتبقي 40,000 + غرامة 500 = 40,500 وفوائد معفاة 8,000)
        $calcNoInterest = $service->calculateForMember(
            $member,
            Carbon::parse('2026-01-01'),
            'بلوغ سن التقاعد',
            ['loan_settlement_type' => 'without_interest']
        );

        $this->assertSame(40500.0, $calcNoInterest['result']['loan_deductions']);
        $this->assertSame(8000.0, $calcNoInterest['result']['loan_settlement']['waived_interest']);

        // 2. خيار سداد بفائدة (الرصيد التعاقدي بالكامل = 40,000 + 8,000 + 500 = 48,500)
        $calcWithInterest = $service->calculateForMember(
            $member,
            Carbon::parse('2026-01-01'),
            'بلوغ سن التقاعد',
            ['loan_settlement_type' => 'with_interest']
        );

        $this->assertSame(48500.0, $calcWithInterest['result']['loan_deductions']);
        $this->assertSame(0.0, $calcWithInterest['result']['loan_settlement']['waived_interest']);

        // 3. خيار تحديد عدد أشهر الإعفاء (إعفاء شهر واحد من أصل شهرين = فوائد معفاة 4,000 وفوائد مسددة 4,000)
        $calcCustomExemption = $service->calculateForMember(
            $member,
            Carbon::parse('2026-01-01'),
            'بلوغ سن التقاعد',
            [
                'loan_settlement_type' => 'custom_exemption',
                'loan_exempt_months' => 1,
            ]
        );

        $this->assertSame(2, $calcCustomExemption['result']['loan_settlement']['total_remaining_months']);
        $this->assertSame(1, $calcCustomExemption['result']['loan_settlement']['exempt_months']);
        $this->assertSame(1, $calcCustomExemption['result']['loan_settlement']['interest_paid_months']);
        $this->assertSame(4000.0, $calcCustomExemption['result']['loan_settlement']['waived_interest']);
        $this->assertSame(4000.0, $calcCustomExemption['result']['loan_settlement']['future_interest']);
        $this->assertSame(44500.0, $calcCustomExemption['result']['loan_deductions']); // 40,000 أصل + 4,000 فائدة + 500 غرامة
    }

    /**
     * اختبار الخروج الجماعي وعتبة الـ 20% (BEN-06)
     */
    public function test_ben_06_mass_exit_threshold(): void
    {
        $member = Member::create([
            'employee_id' => 'EMP-MASS-1',
            'national_id' => '27001011234567',
            'name' => 'عضو خروج جماعي',
            'birth_date' => '1966-01-01',
            'join_date' => '1996-01-01',
            'basic_salary' => 10000,
        ]);

        $service = new BenefitCalculationService;

        // الحالة أ: أموال الصندوق 1,000,000 ومستحق الميزة 450,000 (يمثل 45% > 20%) -> تتطلب موافقة الهيئة
        $calcBlocked = $service->calculateForMember(
            $member,
            Carbon::parse('2026-01-01'),
            'خروج جماعي',
            [
                'is_mass_exit' => true,
                'fund_total_assets' => 1000000,
            ]
        );

        $this->assertTrue($calcBlocked['result']['mass_exit_evaluation']['requires_authority_approval']);
        $this->assertNotNull($calcBlocked['result']['mass_exit_evaluation']['warning_message']);

        // الحالة ب: أموال الصندوق 50,000,000 ومستحق الميزة 450,000 (يمثل 0.9% < 20%) -> لا تتطلب موافقة الهيئة
        $calcAllowed = $service->calculateForMember(
            $member,
            Carbon::parse('2026-01-01'),
            'خروج جماعي',
            [
                'is_mass_exit' => true,
                'fund_total_assets' => 50000000,
            ]
        );

        $this->assertFalse($calcAllowed['result']['mass_exit_evaluation']['requires_authority_approval']);
    }
}
