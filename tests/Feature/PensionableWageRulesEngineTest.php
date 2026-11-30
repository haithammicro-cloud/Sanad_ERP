<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Member;
use App\Models\MemberSalary;
use App\Models\MonthlySubscription;
use App\Models\PensionableWageRule;
use App\Models\User;
use App\Services\BenefitCalculationService;
use App\Services\PensionableWageRuleService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PensionableWageRulesEngineTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Member $member;
    protected PensionableWageRuleService $ruleService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::first() ?? $this->createSuperAdmin();
        $this->actingAs($this->user);

        $this->member = Member::create([
            'membership_number' => 'MEM-WAGE-01',
            'national_id' => '28501019999001',
            'name' => 'عضو فحص وعاء الأجر التأميني',
            'birth_date' => '1975-01-01',
            'join_date' => '2000-01-01',
            'basic_salary' => 5000.00,
            'status' => 'active',
        ]);

        $this->ruleService = app(PensionableWageRuleService::class);
    }

    /**
     * فحص استرجاع القاعدة اللائحية السارية حسب التتابع الزمني لتاريخ الخروج
     */
    public function test_retrieves_correct_wage_rule_as_of_settlement_date()
    {
        // 1. قاعدة تاريخية حتى 2016
        $ruleHistorical = PensionableWageRule::create([
            'name' => 'قاعدة الأجر الأساسي التاريخي',
            'code' => 'WAGE_RULE_BASIC_HISTORICAL',
            'calculation_method' => 'latest_effective',
            'effective_from' => '1994-06-01',
            'effective_to' => '2016-06-30',
            'is_active' => true,
        ]);

        // 2. قاعدة الأجر الوظيفي من 2016
        $ruleFunctional = PensionableWageRule::create([
            'name' => 'قاعدة الأجر الوظيفي الحديث',
            'code' => 'WAGE_RULE_FUNCTIONAL_2016',
            'calculation_method' => 'latest_effective',
            'effective_from' => '2016-07-01',
            'effective_to' => null,
            'is_active' => true,
        ]);

        // فحص الخروج في عام 2010 -> يجب أن يسترجع القاعدة التاريخية
        $rule2010 = $this->ruleService->ruleAsOf('2010-05-15');
        $this->assertEquals($ruleHistorical->id, $rule2010->id);

        // فحص الخروج في عام 2024 -> يجب أن يسترجع القاعدة الحديثة
        $rule2024 = $this->ruleService->ruleAsOf('2024-01-15');
        $this->assertEquals($ruleFunctional->id, $rule2024->id);
    }

    /**
     * فحص احتساب وعاء الأجر بطريقة متوسط أجر آخر 24 شهراً بدقة متناهية
     */
    public function test_calculates_average_months_wage_accurately()
    {
        $settlementDate = Carbon::parse('2024-12-31');

        // تسجيل أجر 4000 لسنة 2023 وأجر 6000 لسنة 2024
        MemberSalary::create([
            'member_id' => $this->member->id,
            'basic_salary' => 4000.00,
            'salary_date' => '2023-01-01',
            'effective_from' => '2023-01-01',
            'effective_to' => '2023-12-31',
        ]);

        MemberSalary::create([
            'member_id' => $this->member->id,
            'basic_salary' => 6000.00,
            'salary_date' => '2024-01-01',
            'effective_from' => '2024-01-01',
            'effective_to' => null,
        ]);

        // إنشاء قاعدة متوسط 24 شهراً
        $avgRule = PensionableWageRule::create([
            'name' => 'قاعدة متوسط أجر آخر 24 شهراً',
            'code' => 'WAGE_RULE_AVG_24M_TEST',
            'calculation_method' => 'average_months',
            'months_count' => 24,
            'effective_from' => '2024-01-01',
            'is_active' => true,
        ]);

        // استدعاء محرك احتساب الوعاء
        $result = $this->ruleService->resolvePensionableWage($this->member, $settlementDate, null, $avgRule);

        // الحساب المتوقع: (12 شهر * 4000 + 12 شهر * 6000) / 24 = 120,000 / 24 = 5,000.00 ج.م
        $this->assertEquals(5000.00, $result['wage']);
        $this->assertEquals('average_months', $result['calculation_method']);
        $this->assertCount(24, $result['breakdown']);
    }

    /**
     * فحص تطبيق سقف الحد الأقصى للأجر (Actuarial Cap Enforcement)
     */
    public function test_enforces_actuarial_wage_cap_ceiling()
    {
        $settlementDate = Carbon::parse('2025-06-30');

        MemberSalary::create([
            'member_id' => $this->member->id,
            'basic_salary' => 12000.00,
            'salary_date' => '2025-01-01',
            'effective_from' => '2025-01-01',
        ]);

        // قاعدة ذات سقف أقصى 8000 ج.م
        $cappedRule = PensionableWageRule::create([
            'name' => 'قاعدة الأجر الساري بسقف 8000 ج.م',
            'code' => 'WAGE_RULE_CAPPED_8000',
            'calculation_method' => 'latest_effective',
            'cap_amount' => 8000.00,
            'effective_from' => '2025-01-01',
            'is_active' => true,
        ]);

        $result = $this->ruleService->resolvePensionableWage($this->member, $settlementDate, null, $cappedRule);

        $this->assertEquals(12000.00, $result['raw_calculated_wage']);
        $this->assertEquals(8000.00, $result['wage']);
        $this->assertTrue($result['cap_applied']);
        $this->assertStringContainsString('تم تطبيق سقف الأجر المعتمد (8000 ج.م)', $result['formula_explanation']);
    }

    /**
     * فحص دمج المحرك اللائحي داخل BenefitCalculationService وتجميد الوعاء في اللقطة المالية
     */
    public function test_benefit_calculation_service_uses_pensionable_wage_engine()
    {
        $settlementDate = Carbon::parse('2026-05-15');

        MemberSalary::create([
            'member_id' => $this->member->id,
            'basic_salary' => 9500.00,
            'salary_date' => '2026-01-01',
            'effective_from' => '2026-01-01',
        ]);

        $rule = PensionableWageRule::create([
            'name' => 'قاعدة السقف اللائحي لعام 2026',
            'code' => 'WAGE_RULE_2026_TEST',
            'calculation_method' => 'latest_effective',
            'cap_amount' => 7000.00,
            'effective_from' => '2026-01-01',
            'is_active' => true,
        ]);

        $calcService = app(BenefitCalculationService::class);
        $calculation = $calcService->calculateForMember($this->member, $settlementDate, 'بلوغ سن التقاعد');

        // التحقق من أن حساب الميزة استخدم الأجر بعد السقف (7000 وليس 9500)
        $this->assertEquals(7000.00, (float) $calculation['data']['basic_salary']);
        $this->assertNotNull($calculation['pensionable_wage']);
        $this->assertEquals(7000.00, $calculation['pensionable_wage']['wage']);
        $this->assertTrue($calculation['pensionable_wage']['cap_applied']);
    }

    /**
     * فحص واجهة التحكم: إضافة وتعديل ومحاكاة القواعد اللائحية
     */
    public function test_admin_can_store_update_and_simulate_wage_rules()
    {
        // 1. إضافة قاعدة جديدة عبر الـ Controller
        $response = $this->post(route('settings.pensionable_wage_rules.store'), [
            'name' => 'قاعدة تجريبية مخصصة',
            'code' => 'WAGE_RULE_CUSTOM_01',
            'calculation_method' => 'average_months',
            'months_count' => 36,
            'cap_amount' => 15000,
            'effective_from' => '2026-01-01',
            'decision_number' => 'قرار رقم 1 لسنة 2026',
            'is_active' => 1,
        ]);

        $response->assertSessionHas('success');
        $this->assertDatabaseHas('pensionable_wage_rules', [
            'code' => 'WAGE_RULE_CUSTOM_01',
            'months_count' => 36,
            'cap_amount' => 15000.00,
        ]);

        $createdRule = PensionableWageRule::where('code', 'WAGE_RULE_CUSTOM_01')->first();

        // 2. تعديل القاعدة
        $updateResponse = $this->put(route('settings.pensionable_wage_rules.update', $createdRule->id), [
            'name' => 'قاعدة تجريبية معدلة',
            'calculation_method' => 'average_months',
            'months_count' => 12,
            'cap_amount' => 12000,
            'effective_from' => '2026-01-01',
            'is_active' => 1,
        ]);

        $updateResponse->assertSessionHas('success');
        $this->assertDatabaseHas('pensionable_wage_rules', [
            'id' => $createdRule->id,
            'name' => 'قاعدة تجريبية معدلة',
            'months_count' => 12,
        ]);

        // 3. محاكاة حساب وعاء الأجر عبر Ajax/API
        MemberSalary::create([
            'member_id' => $this->member->id,
            'basic_salary' => 6000.00,
            'salary_date' => '2026-01-01',
            'effective_from' => '2026-01-01',
        ]);

        $simResponse = $this->postJson(route('settings.pensionable_wage_rules.simulate'), [
            'member_id' => $this->member->id,
            'settlement_date' => '2026-06-01',
            'calculation_method' => 'latest_effective',
            'cap_amount' => 5000,
        ]);

        $simResponse->assertStatus(200);
        $simResponse->assertJsonPath('status', 'success');
        $simResponse->assertJsonPath('simulation.wage', 5000);
        $simResponse->assertJsonPath('simulation.cap_applied', true);

        // 4. فحص المحاكاة باستخدام اسم العضو وتاريخ بصيغة mm/dd/yyyy عبر مسار salaries.wage_rules.simulate
        $nameSearchResponse = $this->postJson(route('salaries.wage_rules.simulate'), [
            'member_id' => 'فحص وعاء الأجر',
            'settlement_date' => '06/01/2026',
            'calculation_method' => 'latest_effective',
            'cap_amount' => 5000,
        ]);

        $nameSearchResponse->assertStatus(200);
        $nameSearchResponse->assertJsonPath('status', 'success');
        $nameSearchResponse->assertJsonPath('member.id', $this->member->id);
    }
}
