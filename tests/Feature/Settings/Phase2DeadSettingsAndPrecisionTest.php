<?php

namespace Tests\Feature\Settings;

use App\Models\ExitAgePercentage;
use App\Models\Role;
use App\Models\User;
use App\Services\BenefitCalculationService;
use App\Services\ComplianceService;
use App\Services\FundConfigService;
use Carbon\Carbon;
use Database\Seeders\BylawVersionSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Phase2DeadSettingsAndPrecisionTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected FundConfigService $fundConfig;

    protected BenefitCalculationService $benefitService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
        $superRole = Role::firstOrCreate(['name' => 'super_admin'], ['display_name' => 'مدير النظام']);
        $this->admin->roles()->attach($superRole->id);

        $this->seed(BylawVersionSeeder::class);
        $this->fundConfig = app(FundConfigService::class);
        $this->benefitService = app(BenefitCalculationService::class);
    }

    /**
     * T-19: فحص قراءة حد الخروج القصير (short_service_threshold_years) كقاعدة لائحية سارية حسب التاريخ
     */
    public function test_short_service_threshold_years_is_read_dynamically_from_bylaw_version_t19(): void
    {
        // 1. في النسخة التأسيسية (1994): الحد الافتراضي هو 5.0 سنوات
        $defaultThreshold = $this->benefitService->getShortServiceThresholdYears(null, Carbon::parse('2015-01-01'));
        $this->assertEquals(5.0, $defaultThreshold);

        // 6 سنوات خدمة في 2015 -> خروج 5 سنوات فأكثر (exit_above_5)
        $case2015 = $this->benefitService->resolveCaseType('استقالة', 6.0, Carbon::parse('2015-01-01'));
        $this->assertEquals('exit_above_5', $case2015);

        // 4 سنوات خدمة في 2015 -> خروج أقل من 5 سنوات (exit_under_5)
        $caseUnder2015 = $this->benefitService->resolveCaseType('استقالة', 4.0, Carbon::parse('2015-01-01'));
        $this->assertEquals('exit_under_5', $caseUnder2015);

        // 2. تحديث اللائحة بإصدار جديد سارٍ من 2020-01-01 برفع عتبة الخروج القصير إلى 7 سنوات
        $this->actingAs($this->admin);
        $this->fundConfig->updateRules(
            ['short_service_threshold_years' => 7.00],
            [
                'effective_from' => '2020-01-01',
                'legal_reference' => 'تعديل وزاري لرفع مدة استحقاق الخروج إلى 7 سنوات',
                'reason' => 'اختبار التغير التاريخي لحد الخروج القصير T-19',
            ]
        );

        // 3. فحص التاريخ الجديد (2022-01-01): 6 سنوات أصبحت الآن أقل من العتبة الجديدة (7 سنوات) -> exit_under_5
        $threshold2022 = $this->benefitService->getShortServiceThresholdYears(null, Carbon::parse('2022-01-01'));
        $this->assertEquals(7.0, $threshold2022);

        $case2022 = $this->benefitService->resolveCaseType('استقالة', 6.0, Carbon::parse('2022-01-01'));
        $this->assertEquals('exit_under_5', $case2022);

        // 8 سنوات خدمة في 2022 -> أعلى من العتبة (7 سنوات) -> exit_above_5
        $caseAbove2022 = $this->benefitService->resolveCaseType('استقالة', 8.0, Carbon::parse('2022-01-01'));
        $this->assertEquals('exit_above_5', $caseAbove2022);

        // 4. فحص الأثر الرجعي: تاريخ ما قبل التعديل (2018-01-01) لا يزال يخضع للنسخة القديمة (5 سنوات)
        $threshold2018 = $this->benefitService->getShortServiceThresholdYears(null, Carbon::parse('2018-01-01'));
        $this->assertEquals(5.0, $threshold2018);

        $case2018 = $this->benefitService->resolveCaseType('استقالة', 6.0, Carbon::parse('2018-01-01'));
        $this->assertEquals('exit_above_5', $case2018);
    }

    /**
     * T-20: التحقق من رفض القيمة 1.5 وقبول القيم بين 0 و 1 في إعدادات نسب سن الخروج
     */
    public function test_exit_age_percentage_input_validation_rejects_values_greater_than_one_t20(): void
    {
        $this->actingAs($this->admin);

        // محاولة إدخال قيمة 1.5 (يجب أن ترفض)
        $responseFail = $this->post(route('settings.exitAge.store'), [
            'exit_age' => 45,
            'percentage' => 1.5,
        ]);
        $responseFail->assertSessionHasErrors(['percentage']);

        // محاولة إدخال قيمة 100 (يجب أن ترفض لأنها ليست كسراً بين 0 و 1)
        $responseFail100 = $this->post(route('settings.exitAge.store'), [
            'exit_age' => 45,
            'percentage' => 100,
        ]);
        $responseFail100->assertSessionHasErrors(['percentage']);

        // إدخال قيمة كسر عشري صحيحة 0.75 (75%)
        $responseSuccess = $this->post(route('settings.exitAge.store'), [
            'exit_age' => 45,
            'percentage' => 0.75,
        ]);
        $responseSuccess->assertSessionHasNoErrors();
        $this->assertDatabaseHas('exit_age_percentages', [
            'percentage' => 0.75,
        ]);

        $record = ExitAgePercentage::where('percentage', 0.75)->first();
        $this->assertNotNull($record);

        // محاولة تعديل القيمة إلى 1.25 (يجب أن ترفض)
        $responseUpdateFail = $this->put(route('settings.exitAge.update', $record->id), [
            'exit_age' => 45,
            'percentage' => 1.25,
        ]);
        $responseUpdateFail->assertSessionHasErrors(['percentage']);

        // تعديل القيمة بنجاح إلى 0.80
        $responseUpdateSuccess = $this->put(route('settings.exitAge.update', $record->id), [
            'exit_age' => 45,
            'percentage' => 0.80,
        ]);
        $responseUpdateSuccess->assertSessionHasNoErrors();
        $this->assertDatabaseHas('exit_age_percentages', [
            'id' => $record->id,
            'percentage' => 0.80,
        ]);
    }

    /**
     * T-20: فحص جلب نسبة سن الخروج مباشرة ككسر عشري دون heuristic أو استعلام أعمدة
     */
    public function test_get_age_exit_percentage_returns_exact_decimal_without_heuristic_t20(): void
    {
        DB::table('exit_age_percentages')->updateOrInsert(
            ['age' => 52],
            [
                'exit_age' => 52,
                'percentage' => 0.5400,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        $pct = $this->benefitService->getAgeExitPercentage(52);
        $this->assertSame(0.54, $pct);
    }

    /**
     * T-21: فحص الدقة الحسابية عبر bcmath وعدم وجود انحراف بالفاصلة العائمة
     */
    public function test_bcmath_calculation_precision_and_no_floating_drift_t21(): void
    {
        DB::table('exit_age_percentages')->updateOrInsert(
            ['age' => 60],
            [
                'exit_age' => 60,
                'percentage' => 1.0000,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        $calc = $this->benefitService->calculate([
            'basic_salary' => 3456.78,
            'actual_years' => 25.5,
            'previous_years' => 0,
            'exit_age' => 60,
            'total_contributions' => 50000.0,
            'case_type' => 'retirement',
            'is_founder' => false,
            'settlement_date' => '2026-01-01',
        ]);

        // 3456.78 * (1.50 * 25.5 = 38.25) = 132221.835 -> rounded to 132221.84
        $this->assertEquals(132221.84, $calc['actual_service_benefit']);
        $this->assertEquals(132221.84, $calc['final_benefit']);
    }

    /**
     * T-23: فحص idempotent في SettingsSeeder وإمكانية تشغيله عدة مرات دون أخطاء
     */
    public function test_settings_seeder_is_idempotent_t23(): void
    {
        $seeder = new SettingsSeeder;

        // التشغيل الأول
        $seeder->run();

        // التشغيل الثاني (يجب ألا يرمي استثناء تكرار الفهرس الفريد)
        $seeder->run();

        $this->assertDatabaseHas('settings', [
            'key' => 'admin_expenses_limit',
            'effective_from' => '1994-06-01',
        ]);

        $this->assertDatabaseHas('age_category_deductions', [
            'min_age' => 20,
            'effective_from' => '1994-06-01',
        ]);
    }

    /**
     * T-18: فحص ربط الإعدادات (سقف القروض وسقف المصروفات الإدارية) بخدمة الامتثال الرقابي
     */
    public function test_compliance_service_reads_max_loan_percentage_fund_and_admin_expenses_limit_t18(): void
    {
        $compliance = app(ComplianceService::class);
        $metrics = $compliance->getComplianceMetrics();

        // السقف الافتراضي للقروض 25% من أموال الصندوق والمصروفات الإدارية 3%
        $this->assertEquals(25.0, $metrics['loans_ceiling']['max_limit']);
        $this->assertEquals(3.0, $metrics['admin_expenses']['max_limit']);

        // تحديث اللائحة بنسب جديدة
        $this->actingAs($this->admin);
        $this->fundConfig->updateRules([
            'max_loan_percentage_fund' => 30.00,
            'admin_expenses_limit' => 5.00,
        ], [
            'effective_from' => now()->toDateString(),
            'legal_reference' => 'تعديل سقف السلف والمصروفات الإدارية T-18',
        ]);

        $updatedMetrics = $compliance->getComplianceMetrics();
        $this->assertEquals(30.0, $updatedMetrics['loans_ceiling']['max_limit']);
        $this->assertEquals(5.0, $updatedMetrics['admin_expenses']['max_limit']);
    }
}
