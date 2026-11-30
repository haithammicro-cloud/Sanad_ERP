<?php

namespace Tests\Feature;

use App\Models\BenefitClaim;
use App\Models\Member;
use App\Models\User;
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

class BenefitCalculationComparisonTest extends TestCase
{
    use RefreshDatabase;

    protected BenefitCalculationService $service;
    protected User $admin;
    protected Member $member;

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

        $this->admin = $this->createSuperAdmin();

        $this->member = Member::create([
            'name' => 'عضو اختبار عجز جزئي',
            'national_id' => '27501011234567',
            'employee_id' => '9991',
            'basic_salary' => 10000.00,
            'birth_date' => Carbon::parse('1975-01-01'),
            'hiring_date' => Carbon::parse('2000-01-01'),
            'join_date' => Carbon::parse('2010-01-01'),
            'is_founder' => false,
            'status' => 'active',
        ]);
    }

    public function test_partial_disability_calculation_details_structures_both_methods(): void
    {
        $calc = $this->service->calculateForMember(
            $this->member,
            Carbon::parse('2026-01-01'),
            'العجز الجزئي المستديم'
        );

        $result = $calc['result'];
        $this->assertArrayHasKey('calculation_details', $result);
        $details = $result['calculation_details'];

        $this->assertNotNull($details);
        $this->assertSame('partial_disability', $details['type']);
        $this->assertArrayHasKey('method_1', $details);
        $this->assertArrayHasKey('method_2', $details);
        $this->assertArrayHasKey('winner', $details);
        $this->assertArrayHasKey('winner_amount', $details);

        // الحسبة الأولى: 50% من العجز الكلي
        $this->assertStringContainsString('50%', $details['method_1']['title']);
        $this->assertGreaterThan(0, $details['method_1']['amount']);

        // الحسبة الثانية: المادة 9 وجدول سن الخروج
        $this->assertStringContainsString('المادة (9)', $details['method_2']['title']);
        $this->assertNotEmpty($details['method_2']['steps']);

        // الفائز والأفضل للعضو
        $expectedWinner = ($details['method_1']['amount'] >= $details['method_2']['amount']) ? 'method_1' : 'method_2';
        $this->assertSame($expectedWinner, $details['winner']);
        $this->assertSame($result['final_benefit'], $details['winner_amount']);
    }

    public function test_exit_above_5_calculation_details_structures_both_methods(): void
    {
        $calc = $this->service->calculateForMember(
            $this->member,
            Carbon::parse('2026-01-01'),
            'معاش مبكر'
        );

        $result = $calc['result'];
        $this->assertArrayHasKey('calculation_details', $result);
        $details = $result['calculation_details'];

        $this->assertNotNull($details);
        $this->assertSame('exit_above_5', $details['type']);
        $this->assertArrayHasKey('method_1', $details);
        $this->assertArrayHasKey('method_2', $details);

        // الحسبة الأولى: الميزة بالسن
        $this->assertStringContainsString('نسبة سن الخروج', $details['method_1']['title']);

        // الحسبة الثانية: حد رد الاشتراكات
        $this->assertStringContainsString('حد الضمان الأدنى', $details['method_2']['title']);
    }

    public function test_benefit_result_view_renders_crystal_clear_dual_comparison(): void
    {
        $response = $this->actingAs($this->admin)->post(route('benefits.process'), [
            'member_id' => $this->member->id,
            'settlement_date' => '2026-01-01',
            'reason' => 'العجز الجزئي المستديم',
            'loan_settlement_type' => 'without_interest',
        ]);

        $response->assertStatus(200);
        $response->assertSee('تفصيل واشتقاق الحساب والمقارنة اللائحية');
        $response->assertSee('الحسبة الأولى: 50% من ميزة العجز الكلي المستديم');
        $response->assertSee('الحسبة الثانية: ميزة إنهاء الخدمة وفق المادة (9) وجدول سن الخروج');
        $response->assertSee('المعتمد (الأفضل للعضو)');
        $response->assertSee('القرار اللائحي المعتمد للصرف:');
    }

    public function test_claims_show_view_renders_crystal_clear_dual_comparison(): void
    {
        $calculation = $this->service->calculateForMember(
            $this->member,
            Carbon::parse('2026-01-01'),
            'العجز الجزئي المستديم'
        );

        $claim = BenefitClaim::create([
            'member_id' => $this->member->id,
            'case_type' => 'partial_disability',
            'reason' => 'العجز الجزئي المستديم',
            'settlement_date' => Carbon::parse('2026-01-01'),
            'status' => 'submitted',
            'created_by' => $this->admin->id,
            'calculated_amount' => $calculation['result']['net_benefit'],
            'rule_version' => 'benefit_rules_2026_v1',
            'bylaw_version_id' => 1,
            'actuarial_study_id' => 1,
            'exit_age_table_version' => 'v1_standard',
            'calculation_snapshot' => $calculation,
            'snapshot' => [
                'rule_version' => 'benefit_rules_2026_v1',
                'member' => [
                    'id' => $this->member->id,
                    'name' => $this->member->name,
                    'national_id' => $this->member->national_id,
                ],
                'reason' => 'العجز الجزئي المستديم',
                'settlement_date' => '2026-01-01',
                'result' => $calculation['result'],
                'data' => $calculation['data'],
            ],
        ]);

        $response = $this->actingAs($this->admin)->get(route('benefits.claims.show', $claim));

        $response->assertStatus(200);
        $response->assertSee('تفصيل واشتقاق الحساب والمقارنة اللائحية');
        $response->assertSee('الحسبة الأولى: 50% من ميزة العجز الكلي المستديم');
        $response->assertSee('الحسبة الثانية: ميزة إنهاء الخدمة وفق المادة (9) وجدول سن الخروج');
        $response->assertSee('المعتمد (الأفضل للعضو)');
    }

    public function test_print_styles_prevent_blank_first_page(): void
    {
        $resultView = file_get_contents(resource_path('views/benefits/result.blade.php'));
        $claimView = file_get_contents(resource_path('views/benefits/claims/show.blade.php'));
        $appLayout = file_get_contents(resource_path('views/layouts/app.blade.php'));

        // التأكد من إزالة القاعدة الكارثية التي كانت تنقل المحتوى لصفحة ثانية وتترك الأولى فارغة
        $this->assertStringNotContainsString('* { page-break-inside: avoid', $resultView);
        $this->assertStringNotContainsString('* { page-break-inside: avoid', $claimView);

        // التأكد من إخفاء القوائم العلوية والجانبية عند الطباعة لمنع إزاحة الصفحة
        $this->assertStringContainsString('.snow-topbar', $appLayout);
        $this->assertStringContainsString('.brutalist-nav', $appLayout);

        // التأكد من ضبط حواف A4 القياسية
        $this->assertStringContainsString('margin: 8mm 10mm 8mm 10mm;', $resultView);
        $this->assertStringContainsString('margin: 8mm 10mm 8mm 10mm;', $claimView);
    }
}
