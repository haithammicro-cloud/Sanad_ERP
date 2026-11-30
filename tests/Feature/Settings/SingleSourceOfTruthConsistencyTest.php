<?php

namespace Tests\Feature\Settings;

use App\Models\ActuarialStudy;
use App\Models\BylawVersion;
use App\Models\Member;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Services\BenefitCalculationService;
use App\Services\FundConfigService;
use Carbon\Carbon;
use Database\Seeders\BylawVersionSeeder;
use Database\Seeders\FundProfileSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SingleSourceOfTruthConsistencyTest extends TestCase
{
    use RefreshDatabase;

    protected FundConfigService $fundConfig;
    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        FundConfigService::clearCache();

        $this->seed(FundProfileSeeder::class);
        $this->seed(BylawVersionSeeder::class);

        $this->fundConfig = app(FundConfigService::class);

        $this->admin = User::factory()->create();
        $role = Role::firstOrCreate(['name' => 'super_admin'], ['display_name' => 'مدير النظام']);
        $this->admin->roles()->attach($role->id);
    }

    /**
     * SET-02: التحقق من تماسك قيم جدول settings المتوازية مع النسخة اللائحية السارية
     */
    public function test_settings_table_and_bylaws_version_are_consistent_when_synced(): void
    {
        // مزامنة الجدول المتوازي مع اللائحة
        $this->fundConfig->syncSettingsFromBylaws();

        $discrepancies = $this->fundConfig->checkParallelStoresConsistency();

        $this->assertEmpty($discrepancies, 'يجب ألا توجد أي فروقات بين جدول settings والنسخة اللائحية السارية بعد المزامنة.');
    }

    /**
     * SET-02: كشف التباعد المصطنع بين المخازن المتوازية بنجاح وإعادة المزامنة
     */
    public function test_check_parallel_stores_consistency_detects_artificial_divergence(): void
    {
        $this->fundConfig->syncSettingsFromBylaws();

        // إدخال تباعد مصطنع في جدول settings
        Setting::where('key', 'loan_interest_rate')->update(['value' => '99.99']);

        $discrepancies = $this->fundConfig->checkParallelStoresConsistency();

        $this->assertNotEmpty($discrepancies, 'يجب أن يكتشف الفاحص التباعد المصطنع.');
        $this->assertEquals('loan_interest_rate', $discrepancies[0]['key']);
        $this->assertEquals('99.99', $discrepancies[0]['setting_value']);

        // إعادة المزامنة لإصلاح التباعد
        $this->fundConfig->syncSettingsFromBylaws();
        $fixedDiscrepancies = $this->fundConfig->checkParallelStoresConsistency();
        $this->assertEmpty($fixedDiscrepancies, 'يجب إصلاح التباعد بعد إعادة المزامنة.');
    }

    /**
     * SET-02: التحقق من هرمية أسبقية معاملات المزايا (الدراسة الاكتوارية > النسخة اللائحية > الافتراضي)
     */
    public function test_benefit_calculation_follows_single_source_of_truth_hierarchy(): void
    {
        $benefitService = app(BenefitCalculationService::class);
        $testDate = Carbon::parse('2026-05-01');

        // 1. في غياب أي دراسة اكتوارية، تؤخذ النسبة من النسخة اللائحية
        $bylawVersion = BylawVersion::where('version_no', 1)->first();
        $bylawValues = $bylawVersion->values;
        $bylawValues['resignation_refund_percentage'] = 80.0;
        $bylawVersion->update(['values' => $bylawValues]);

        $refundPctNoStudy = $benefitService->getResignationRefundPercentage(null, $testDate);
        $this->assertEquals(80.0, $refundPctNoStudy);

        // 2. عند وجود دراسة اكتوارية سارية، تعلو قيمتها فوق اللائحة (أولوية قصوى للمزايا)
        $study = ActuarialStudy::create([
            'study_number' => 'ST-2026-01',
            'study_name' => 'الدراسة الاكتوارية 2026',
            'effective_from' => '2026-01-01',
            'effective_to' => null,
            'is_active' => true,
            'resignation_refund_percentage' => 85.0,
            'actual_service_factor' => 2.0,
            'credited_service_factor' => 0.5,
            'salary_type' => 'functional',
            'resignation_refund_type' => 'salary_percentage',
        ]);

        $refundPctWithStudy = $benefitService->getResignationRefundPercentage($study, $testDate);
        $this->assertEquals(85.0, $refundPctWithStudy, 'يجب أن تكون للدراسة الاكتوارية الأسبقية على اللائحة في حسابات المزايا.');
    }

    /**
     * SET-02: التأكد من أن جدول contribution_rates هو المصدر الحصري لنسب اشتراكات الأعضاء
     */
    public function test_contribution_rates_is_the_sole_source_for_member_rate_calculation(): void
    {
        DB::table('contribution_rates')->delete();
        DB::table('contribution_rates')->insert([
            'age_category' => 'من 20 إلى 39 سنة',
            'age_from' => 20,
            'age_to' => 39,
            'member_rate' => 5.50,
            'full_rate' => 13.50,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $member = Member::create([
            'national_id' => '29601011234567',
            'name' => 'عضو اختبار المصدر',
            'hiring_date' => '2020-01-01',
            'join_date' => '2020-01-01',
            'birth_date' => Carbon::now()->subYears(30)->toDateString(),
            'basic_salary' => 1000.00,
        ]);

        $deductionPercentage = $member->deduction_percentage;
        $this->assertEquals(5.50, (float) $deductionPercentage);
    }

    /**
     * التحقق من مطابقة الفئة العمرية المفتوحة (50 سنة فأكثر) التي يكون فيها age_to = NULL
     */
    public function test_contribution_rates_handles_open_ended_age_category_where_age_to_is_null(): void
    {
        DB::table('contribution_rates')->delete();
        DB::table('contribution_rates')->insert([
            [
                'age_category' => 'من 40 إلى أقل من 50 سنة',
                'age_from' => 40,
                'age_to' => 49,
                'member_rate' => 6.00,
                'full_rate' => 15.50,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'age_category' => '50 سنة فأكثر',
                'age_from' => 50,
                'age_to' => null,
                'member_rate' => 7.00,
                'full_rate' => 18.00,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $member59 = Member::create([
            'national_id' => '26601011234567',
            'name' => 'عضو عمره 59 سنة',
            'hiring_date' => '1995-01-01',
            'join_date' => '1995-01-01',
            'birth_date' => Carbon::now()->subYears(59)->toDateString(),
            'basic_salary' => 3000.00,
        ]);

        $rateInfo = $member59->getDeductionRateAsOf(now(), true);
        $this->assertEquals('50 سنة فأكثر', $rateInfo['age_category']);
        $this->assertEquals(18.00, (float) $rateInfo['percentage']);
        $this->assertEquals(59, $rateInfo['age']);
    }

    /**
     * SET-04: التحقق من أن قراءة دراسة القسط تعتمد تاريخ السريان (actuarialStudyAsOf) ولا تأخذ دراسة مستقبلية
     */
    public function test_loan_installment_setting_uses_historical_actuarial_study_as_of_date_and_ignores_future_study(): void
    {
        $installmentService = app(\App\Services\LoanInstallmentService::class);

        // 1. دراسة تاريخية سارية في 2024
        ActuarialStudy::create([
            'study_number' => 'ST-2020',
            'study_name' => 'دراسة 2020 التاريخية',
            'effective_from' => '2020-01-01',
            'effective_to' => '2025-12-31',
            'is_active' => true,
            'loan_delay_penalty_rate' => 10.00,
            'resignation_refund_percentage' => 80.0,
            'actual_service_factor' => 1.5,
            'credited_service_factor' => 0.2,
            'salary_type' => 'basic',
            'resignation_refund_type' => 'contributions_percentage',
        ]);

        // 2. دراسة مستقبلية نشطة برقم دراسة أعلى وتاريخ مستقبلي (2030)
        ActuarialStudy::create([
            'study_number' => 'ST-2030-FUTURE',
            'study_name' => 'دراسة مستقبلية 2030',
            'effective_from' => '2030-01-01',
            'effective_to' => null,
            'is_active' => true,
            'loan_delay_penalty_rate' => 25.00,
            'resignation_refund_percentage' => 90.0,
            'actual_service_factor' => 2.0,
            'credited_service_factor' => 0.5,
            'salary_type' => 'functional',
            'resignation_refund_type' => 'salary_percentage',
        ]);

        // مسح قيمة جدول settings لضمان قراءة معدل الدراسة
        Setting::where('key', 'loan_delay_rate')->delete();

        // 3. قسط بتاريخ 2024-06-01: يجب أن يقرأ الدراسة التاريخية (10%) وليس المستقبلية (25%)
        $ratePast = $installmentService->settingValue('loan_delay_rate', 12.5, '2024-06-01');
        $this->assertEquals(10.00, $ratePast, 'يجب أن تُستخدم الدراسة السارية في تاريخ 2024 (10%) وليس الدراسة المستقبلية ذات رقم الدراسة الأعلى.');

        // 4. قسط بتاريخ 2030-06-01: يجب أن يقرأ الدراسة المستقبلية حين يحين موعدها
        $rateFuture = $installmentService->settingValue('loan_delay_rate', 12.5, '2030-06-01');
        $this->assertEquals(25.00, $rateFuture, 'يجب أن تُستخدم الدراسة المنطبقة على تاريخ 2030.');
    }

    /**
     * SG-03: التحقق من أن تعديل نسبة الاشتراك عبر الواجهة (contributionRates.update) يغير حسابات العضو فوراً
     */
    public function test_updating_contribution_rate_via_web_route_updates_member_deduction_calculation(): void
    {
        $this->actingAs($this->admin);

        // إنشاء أو تحديث شريحة اشتراك أولية
        DB::table('contribution_rates')->delete();
        $rateId = DB::table('contribution_rates')->insertGetId([
            'age_category' => 'من 20 إلى أقل من 40 سنة',
            'age_from' => 20,
            'age_to' => 39,
            'member_rate' => 5.00,
            'full_rate' => 13.00,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $member = Member::create([
            'national_id' => '29501011234567',
            'name' => 'عضو فحص تعديل النسب',
            'hiring_date' => '2020-01-01',
            'join_date' => '2020-01-01',
            'birth_date' => Carbon::now()->subYears(30)->toDateString(),
            'basic_salary' => 2000.00,
        ]);

        // النسبة الأولية 5.0%
        $this->assertEquals(5.00, (float) $member->deduction_percentage);

        // تعديل النسبة عبر مسار الويب PUT /settings/contribution-rates/{id}
        $response = $this->put(route('settings.contributionRates.update', $rateId), [
            'age_category' => 'من 20 إلى أقل من 40 سنة (معدلة)',
            'age_from' => 20,
            'age_to' => 39,
            'member_rate' => 7.25,
            'full_rate' => 15.25,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        // التحقق من أن حساب العضو أصبح 7.25% فوراً
        $memberFresh = Member::find($member->id);
        $this->assertEquals(7.25, (float) $memberFresh->deduction_percentage);
    }
}
