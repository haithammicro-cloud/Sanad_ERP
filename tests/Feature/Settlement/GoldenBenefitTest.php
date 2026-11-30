<?php

namespace Tests\Feature\Settlement;

use App\Models\Member;
use App\Services\BenefitCalculationService;
use Carbon\Carbon;
use Database\Seeders\ActuarialSettingSeeder;
use Database\Seeders\ActuarialStudySeeder;
use Database\Seeders\BylawVersionSeeder;
use Database\Seeders\FundProfileSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * T-26: الاختبارات الذهبية للمزايا التأمينية (Golden Benefit Acceptance Tests)
 *
 * تغطي الحالات اليدوية الموثقة لكل أنواع الخروج اللائحي (case_types):
 * 1. التقاعد لبلوغ سن الستين القانوني (retirement)
 * 2. الوفاة أو العجز الكلي المستديم مع فحص حد الـ 10 أشهر (death_disability)
 * 3. العجز الجزئي المنهي للخدمة واختيار الأفضل للعضو (partial_disability)
 * 4. استقالة من الصندوق مع استمرار الخدمة بالجهة (resignation_continued_service)
 * 5. الخروج قبل استيفاء حد الخدمة القصيرة اللائحي (exit_under_5)
 * 6. الاستقالة بعد 5 سنوات خدمة فأكثر بنسب سن الخروج (exit_above_5)
 * 7. الخروج الجماعي المهدد للصندوق وطلب اعتماد الرقابة (mass_exit)
 * 8. النقل بقرار سيادي (sovereign_transfer - بانتظار حسم L-12)
 *
 * قاعدة القبول الإلزامية: الحالات المعتمدة تنجح بفرق صفر مليم وبدقة bcmath.
 */
class GoldenBenefitTest extends TestCase
{
    use RefreshDatabase;

    protected BenefitCalculationService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->seed(FundProfileSeeder::class);
        $this->seed(BylawVersionSeeder::class);
        $this->seed(ActuarialSettingSeeder::class);
        $this->seed(ActuarialStudySeeder::class);
        $this->seed(SettingsSeeder::class);

        $this->service = new BenefitCalculationService;
    }

    /**
     * الحالة الذهبية 1: التقاعد لبلوغ سن المعاش القانوني 60 سنة (المادة 8 بند 1)
     *
     * المعطيات المعتمدة:
     * - الأجر الأساسي: 10,000.00 ج.م
     * - سنوات الخدمة الفعلية: 20 سنة (معامل 1.5 شهر / سنة = 30 شهراً)
     * - سنوات الخدمة السابقة: 5 سنوات (معامل 0.20 شهر / سنة = شهر واحد)
     * - إجمالي شهور المكافأة: 31 شهراً
     * - إجمالي الاستحقاق المعتمد يدوياً: 10,000 * 31 = 310,000.00 ج.م
     */
    public function test_golden_case_1_retirement(): void
    {
        $result = $this->service->calculate([
            'basic_salary' => 10000.00,
            'actual_years' => 20.0,
            'previous_years' => 5.0,
            'exit_age' => 60,
            'total_contributions' => 100000.00,
            'case_type' => 'retirement',
            'is_founder' => true,
            'settlement_date' => '2026-01-01',
        ]);

        $this->assertSame(310000.00, $result['base_benefit'], 'المكافأة الأساسية المحسوبة بـ bcmath تطابق الحساب اليدوي بالمليم');
        $this->assertSame(310000.00, $result['final_benefit'], 'المكافأة النهائية المستحقة تصرف كاملة عند سن الستين');
        $this->assertSame('انتهاء الخدمة ببلوغ سن التقاعد القانونية (المادة 10 / بند 3.1)', $result['case_title']);
    }

    /**
     * الحالة الذهبية 2: الوفاة أو العجز الكلي المستديم بمدة خدمة قصيرة (المادة 8 بند 2 / المسألة L-11)
     *
     * المعطيات المعتمدة:
     * - الأجر الأساسي: 10,000.00 ج.م
     * - سنوات الخدمة الفعلية: 3 سنوات فقط (الحسبة المجردة: 10,000 * 1.5 * 3 = 45,000.00 ج.م)
     * - الحد الأدنى اللائحي القانوني للوفاة والعجز: أجر 10 أشهر على الأقل (10,000 * 10 = 100,000.00 ج.م)
     * - الناتج المعتمد يدوياً: 100,000.00 ج.م (تفعيل سقف الحماية التكافلية)
     */
    public function test_golden_case_2_death_or_total_disability_ten_months_minimum(): void
    {
        $result = $this->service->calculate([
            'basic_salary' => 10000.00,
            'actual_years' => 3.0,
            'previous_years' => 0.0,
            'exit_age' => 35,
            'total_contributions' => 15000.00,
            'case_type' => 'death_disability',
            'settlement_date' => '2026-01-01',
        ]);

        $this->assertSame(45000.00, $result['base_benefit'], 'المكافأة الأساسية قبل تطبيق الحد الأدنى');
        $this->assertSame(100000.00, $result['final_benefit'], 'المكافأة النهائية تطابق حد الـ 10 أشهر القانوني بالمليم');
        $this->assertStringContainsString('10', $result['rule_applied']);
    }

    /**
     * الحالة الذهبية 3: العجز الجزئي المنهي للخدمة واختيار الأفضل للعضو (المادة 8 بند 3)
     *
     * المعطيات المعتمدة:
     * - الأجر الأساسي: 10,000.00 ج.م، مدة الخدمة: 8 سنوات، سن الخروج: 35 سنة، اشتراكات: 50,000.00 ج.م
     * - مكافأة العجز الكلي الكاملة: 10,000 * (1.5 * 8) = 120,000.00 ج.م
     * - الخيار الأول (50% من مكافأة العجز الكلي): 120,000 * 50% = 60,000.00 ج.م
     * - الخيار الثاني (معامل سن الخروج 35 وهو 15%): 120,000 * 15% = 18,000 ج.م مع أرضية 80% اشتراكات (40,000 ج.م)
     * - الأفضل للمشترك المعتمد يدوياً: 60,000.00 ج.م
     */
    public function test_golden_case_3_partial_disability_better_choice(): void
    {
        $result = $this->service->calculate([
            'basic_salary' => 10000.00,
            'actual_years' => 8.0,
            'previous_years' => 0.0,
            'exit_age' => 35,
            'total_contributions' => 50000.00,
            'case_type' => 'partial_disability',
            'settlement_date' => '2026-01-01',
        ]);

        $this->assertSame(120000.00, $result['base_benefit']);
        $this->assertSame(60000.00, $result['final_benefit'], 'المكافأة النهائية تمنح العضو الخيار الأفضل لائحة بفرق صفر');
        $this->assertStringContainsString('60,000', $result['rule_applied']);
    }

    /**
     * الحالة الذهبية 4: استقالة من الصندوق مع استمرار الخدمة بالجهة (المادة 9 / بند 3.4)
     *
     * المعطيات المعتمدة:
     * - مدة الخدمة: 12 سنة، إجمالي الاشتراكات المسددة: 30,000.00 ج.م
     * - القاعدة اللائحية: رد 80% من الاشتراكات المسددة
     * - الاستحقاق المعتمد يدوياً: 30,000 * 80% = 24,000.00 ج.م
     */
    public function test_golden_case_4_resignation_continued_service(): void
    {
        $result = $this->service->calculate([
            'basic_salary' => 10000.00,
            'actual_years' => 12.0,
            'previous_years' => 0.0,
            'exit_age' => 50,
            'total_contributions' => 30000.00,
            'case_type' => 'resignation_continued_service',
            'settlement_date' => '2026-01-01',
        ]);

        $this->assertSame(24000.00, $result['final_benefit'], 'رد الاشتراكات يطابق 80% تماماً بفرق صفر');
    }

    /**
     * الحالة الذهبية 5: الخروج قبل استيفاء حد الخدمة القصيرة اللائحي (المادة 9 / T-19)
     *
     * المعطيات المعتمدة:
     * - مدة الخدمة: 4 سنوات (أقل من الحد اللائحي `short_service_threshold_years` = 5 سنوات)
     * - إجمالي الاشتراكات المسددة: 42,000.00 ج.م
     * - الحسبة اللائحية الحالية: رد 80% من الاشتراكات = 33,600.00 ج.م
     */
    public function test_golden_case_5_exit_under_five_years(): void
    {
        $result = $this->service->calculate([
            'basic_salary' => 10000.00,
            'actual_years' => 4.0,
            'previous_years' => 0.0,
            'exit_age' => 35,
            'total_contributions' => 42000.00,
            'case_type' => 'exit_under_5',
            'settlement_date' => '2026-01-01',
        ]);

        $this->assertSame(33600.00, $result['final_benefit'], 'رد 80% من الاشتراكات للخروج تحت 5 سنوات بفرق صفر');
    }

    /**
     * الحالة الذهبية 6: الاستقالة بعد 5 سنوات خدمة فأكثر مع نسب سن الخروج (المادة 9 / L-07)
     *
     * المعطيات المعتمدة:
     * - الأجر: 10,000.00 ج.م، مدة الخدمة: 10 سنوات، سن الخروج: 45 سنة، اشتراكات: 50,000.00 ج.م
     * - المكافأة الأساسية: 10,000 * (1.5 * 10) = 150,000.00 ج.م
     * - نسبة سن الخروج عند سن 45: 32% (مخزنة كـ 0.3200 في exit_age_percentages)
     * - المكافأة المحسومة: 150,000 * 0.32 = 48,000.00 ج.م
     * - فحص حد الأمان (80% من الاشتراكات): 50,000 * 80% = 40,000.00 ج.م
     * - الاستحقاق المعتمد يدوياً: 48,000.00 ج.م (الأعلى)
     */
    public function test_golden_case_6_exit_above_five_years(): void
    {
        $result = $this->service->calculate([
            'basic_salary' => 10000.00,
            'actual_years' => 10.0,
            'previous_years' => 0.0,
            'exit_age' => 45,
            'total_contributions' => 50000.00,
            'case_type' => 'exit_above_5',
            'settlement_date' => '2026-01-01',
        ]);

        $this->assertSame(150000.00, $result['base_benefit']);
        $this->assertSame(48000.00, $result['final_benefit'], 'مكافأة الخروج بعد سن 45 تطابق النسبة المحددة بالمليم');
    }

    /**
     * الحالة الذهبية 7: الخروج الجماعي وطلب موافقة الهيئة العامة للرقابة المالية (المادة 23 / L-09)
     *
     * المعطيات المعتمدة:
     * - خروج جماعي (case_type = 'mass_exit')
     * - إجمالي أموال الصندوق: 100,000.00 ج.م
     * - قيمة المطالبة المستحقة: 48,000.00 ج.م
     * - النسبة إلى أموال الصندوق: 48% (تتجاوز سقف 20% اللائحي `mass_exit_threshold_percentage`)
     * - القرار الرقابي: يتطلب موافقة الهيئة العامة للرقابة المالية ومجلس الإدارة
     */
    public function test_golden_case_7_mass_exit(): void
    {
        $result = $this->service->calculate([
            'basic_salary' => 10000.00,
            'actual_years' => 10.0,
            'previous_years' => 0.0,
            'exit_age' => 45,
            'total_contributions' => 50000.00,
            'case_type' => 'mass_exit',
            'settlement_date' => '2026-01-01',
        ]);

        $this->assertSame(48000.00, $result['final_benefit']);
        $this->assertSame('حالة خروج جماعي (المادة 11 / بند 3.9)', $result['case_title']);

        // تقييم التنبيه الرقابي وموافقة الهيئة عند تجاوز سقف 20%
        $member = Member::create([
            'employee_id' => 'EMP-MASS-1',
            'national_id' => '28101011234567',
            'name' => 'عضو خروج جماعي',
            'birth_date' => '1981-01-01',
            'join_date' => '2016-01-01',
            'basic_salary' => 10000.00,
        ]);

        $memberResult = $this->service->calculateForMember(
            $member,
            Carbon::parse('2026-01-01'),
            'خروج جماعي',
            ['fund_total_assets' => 100000.00]
        );

        $eval = $memberResult['result']['mass_exit_evaluation'];
        $this->assertTrue($eval['is_mass_exit']);
        $this->assertTrue($eval['requires_authority_approval']);
        $this->assertNotNull($eval['warning_message']);
    }

    /**
     * الحالة الذهبية 8: النقل بقرار سيادي لجهة حكومية أخرى (المسألة المعلقة L-12)
     *
     * الحالة القانونية: بانتظار قرار المستشار القانوني للصندوق والرقابة المالية (AWAITING_APPROVAL).
     */
    public function test_golden_case_8_sovereign_transfer_pending_legal_confirmation(): void
    {
        $this->markTestSkipped('AWAITING_APPROVAL: بانتظار حسم المسألة القانونية L-12 وقرار الرقابة المالية في تسوية النقل السيادي.');
    }
}
