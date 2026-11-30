<?php

namespace Tests\Feature\Settings;

use App\Exceptions\BylawRuleMissingException;
use App\Exceptions\FundProfileMissingException;
use App\Exceptions\OverlappingBylawVersionsException;
use App\Models\ActuarialStudy;
use App\Models\BenefitClaim;
use App\Models\BylawVersion;
use App\Models\FundProfile;
use App\Models\Member;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Services\BenefitCalculationService;
use App\Services\FundConfigService;
use Carbon\Carbon;
use Database\Seeders\ActuarialSettingSeeder;
use Database\Seeders\BylawVersionSeeder;
use Database\Seeders\FundProfileSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BylawVersioningTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
        $superRole = Role::firstOrCreate(['name' => 'super_admin'], ['display_name' => 'مدير النظام']);
        $this->admin->roles()->attach($superRole->id);

        // بذر النسخة الأولى التأسيسية
        $this->seed(BylawVersionSeeder::class);
    }

    /**
     * T-08: فحص إنشاء جدول bylaw_versions والبذر التأسيسي للائحة 1994
     */
    public function test_bylaw_versions_table_has_seeded_initial_open_ended_version(): void
    {
        $this->assertDatabaseCount('bylaw_versions', 1);

        $v1 = BylawVersion::where('version_no', 1)->first();
        $this->assertNotNull($v1);
        $this->assertEquals('1994-06-01', $v1->effective_from->toDateString());
        $this->assertNull($v1->effective_to);
        $this->assertIsArray($v1->values);
        $this->assertEquals(60, $v1->values['retirement_age']);
        $this->assertEquals(1.50, $v1->values['actual_service_factor']);
    }

    /**
     * T-09: قراءة القواعد اللائحية وفق تاريخ السريان (ruleAsOf)
     */
    public function test_rule_as_of_reads_the_correct_rule_value_for_historical_dates(): void
    {
        $fundConfig = app(FundConfigService::class);

        // إنشاء نسخة ثانية سارية من 2010-01-01
        BylawVersion::where('version_no', 1)->update(['effective_to' => '2009-12-31']);

        $v1Values = BylawVersion::where('version_no', 1)->first()->values;
        $v2Values = array_merge($v1Values, [
            'retirement_age' => 65,
            'actual_service_factor' => 2.00,
        ]);

        BylawVersion::create([
            'version_no' => 2,
            'effective_from' => '2010-01-01',
            'effective_to' => null,
            'values' => $v2Values,
            'legal_reference' => 'تعديل لائحية 2010',
            'reason' => 'رفع سن التقاعد وزيادة المعامل',
        ]);

        // 1. تاريخ في 2005 (يقع في نطاق النسخة 1):
        $age2005 = $fundConfig->ruleAsOf('retirement_age', '2005-06-01');
        $factor2005 = $fundConfig->ruleAsOf('actual_service_factor', '2005-06-01');
        $this->assertEquals(60, $age2005);
        $this->assertEquals(1.50, $factor2005);

        // 2. تاريخ في 2015 (يقع في نطاق النسخة 2):
        $age2015 = $fundConfig->ruleAsOf('retirement_age', '2015-06-01');
        $factor2015 = $fundConfig->ruleAsOf('actual_service_factor', '2015-06-01');
        $this->assertEquals(65, $age2005 !== $age2015 ? $age2015 : 0);
        $this->assertEquals(2.00, $factor2015);

        // 3. دالة rule() العادية تقرأ النسخة الحالية (النسخة 2)
        $this->assertEquals(65, $fundConfig->rule('retirement_age'));
    }

    /**
     * T-09 & T-12: إلقاء استثناء عند وجود تداخل غير قانوني بين نسختين في نفس التاريخ
     */
    public function test_rule_as_of_throws_exception_if_overlapping_versions_exist(): void
    {
        // إدخال نسختين متداخلتين عمداً لاختبار الحماية
        BylawVersion::create([
            'version_no' => 99,
            'effective_from' => '2000-01-01',
            'effective_to' => '2020-01-01',
            'values' => ['retirement_age' => 60],
        ]);

        $fundConfig = app(FundConfigService::class);

        $this->expectException(OverlappingBylawVersionsException::class);
        $fundConfig->ruleAsOf('retirement_age', '2010-01-01');
    }

    /**
     * T-10: تعديل القواعد يضيف نسخة جديدة ويغلق السابقة دون الكتابة في جدول settings
     */
    public function test_updating_rules_adds_new_bylaw_version_and_closes_previous_version(): void
    {
        $fundConfig = app(FundConfigService::class);

        $response = $this->actingAs($this->admin)->post(route('settings.fund.rules.update'), [
            'effective_from' => '2026-01-01',
            'legal_reference' => 'قرار مجلس الإدارة رقم 10 لسنة 2026',
            'reason' => 'تعديل نسبة ميزة الاستقالة',
            'rules' => [
                'resignation_refund_percentage' => 90.00,
            ],
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        // تحقق من وجود نسختين
        $this->assertDatabaseCount('bylaw_versions', 2);

        // النسخة 1 يجب أن تكون قد أغلقت في 2025-12-31
        $v1 = BylawVersion::where('version_no', 1)->first();
        $this->assertEquals('2025-12-31', $v1->effective_to->toDateString());

        // النسخة 2 يجب أن تبدأ من 2026-01-01 ومفتوحة (effective_to = null)
        $v2 = BylawVersion::where('version_no', 2)->first();
        $this->assertEquals('2026-01-01', $v2->effective_from->toDateString());
        $this->assertNull($v2->effective_to);
        $this->assertEquals(90.00, $v2->values['resignation_refund_percentage']);
        $this->assertEquals('قرار مجلس الإدارة رقم 10 لسنة 2026', $v2->legal_reference);

        // التأكد من عدم كتابة أي سجلات في جدول settings التاريخي
        $this->assertDatabaseMissing('settings', [
            'key' => 'resignation_refund_percentage',
        ]);
    }

    /**
     * T-10 & T-12: منع تداخل فترات سريان اللائحة عند التعديل
     */
    public function test_updating_rules_with_older_or_equal_date_fails_validation(): void
    {
        // محاولة إضافة نسخة بتاريخ سريان يسبق تاريخ سريان النسخة التأسيسية 1994
        $response = $this->actingAs($this->admin)->post(route('settings.fund.rules.update'), [
            'effective_from' => '1990-01-01',
            'rules' => [
                'retirement_age' => 60,
            ],
        ]);

        $response->assertSessionHasErrors(['effective_from']);
        $this->assertDatabaseCount('bylaw_versions', 1);
    }

    /**
     * T-11: تجميد لقطة القواعد والدراسة الاكتوارية على كل مطالبة وتسوية
     */
    public function test_benefit_claim_freezes_bylaw_version_and_actuarial_snapshot(): void
    {
        // 1. إنشاء دراسة اكتوارية
        $study = ActuarialStudy::create([
            'study_number' => 14,
            'study_name' => 'الدراسة الاكتوارية الرابعة عشرة',
            'effective_from' => '2020-01-01',
            'effective_to' => null,
            'actual_service_factor' => 1.5,
            'credited_service_factor' => 0.2,
            'salary_type' => 'basic',
            'resignation_refund_type' => 'salary_percentage',
            'resignation_refund_percentage' => 80,
            'is_active' => true,
        ]);

        $member = Member::create([
            'membership_number' => 'MEM-T11-001',
            'national_id' => '27001011234567',
            'name' => 'عضو اختبار تجميد اللقطة',
            'birth_date' => '1970-01-01',
            'join_date' => '1995-01-01',
            'basic_salary' => 5000,
            'status' => 'active',
        ]);

        // 2. إنشاء مطالبة
        $response = $this->actingAs($this->admin)->post(route('benefits.claims.store'), [
            'member_id' => $member->id,
            'reason' => 'بلوغ سن التقاعد',
            'settlement_date' => '2026-05-01',
        ]);

        $claim = BenefitClaim::firstOrFail();
        $this->assertNotNull($claim->bylaw_version_id);
        $this->assertEquals(1, $claim->bylaw_version_id);
        $this->assertEquals($study->id, $claim->actuarial_study_id);
        $this->assertNotNull($claim->calculation_snapshot);
        $this->assertIsArray($claim->calculation_snapshot);

        // 3. تعديل القواعد اللائحية بعد إنشاء المطالبة
        $v1 = BylawVersion::find($claim->bylaw_version_id);
        $fundConfig = app(FundConfigService::class);
        $fundConfig->updateRules(['retirement_age' => 67], ['effective_from' => '2027-01-01']);

        // 4. التحقق من أن لقطة المطالبة السابقة لم تتأثر إطلاقاً
        $claimFresh = $claim->fresh();
        $this->assertEquals(1, $claimFresh->bylaw_version_id);
        $this->assertEquals($claim->calculated_amount, $claimFresh->calculated_amount);
    }

    /**
     * T-12: منع تداخل فترات السريان في الدراسات الاكتوارية
     */
    public function test_actuarial_studies_prevent_overlapping_periods(): void
    {
        ActuarialStudy::create([
            'study_number' => 1,
            'study_name' => 'دراسة 1',
            'effective_from' => '2020-01-01',
            'effective_to' => '2024-12-31',
            'actual_service_factor' => 1.5,
            'credited_service_factor' => 0.2,
            'salary_type' => 'basic',
            'resignation_refund_type' => 'salary_percentage',
            'resignation_refund_percentage' => 80,
            'is_active' => true,
        ]);

        // محاولة إنشاء دراسة متداخلة في الفترة (2022 إلى 2026)
        $response = $this->actingAs($this->admin)->post(route('settings.actuarialStudies.store'), [
            'study_number' => 2,
            'study_name' => 'دراسة 2 متداخلة',
            'effective_from' => '2022-01-01',
            'effective_to' => '2026-12-31',
            'actual_service_factor' => 1.5,
            'credited_service_factor' => 0.2,
            'salary_type' => 'basic',
            'resignation_refund_type' => 'salary_percentage',
            'resignation_refund_percentage' => 80,
        ]);

        $response->assertSessionHasErrors(['effective_from']);
        $this->assertDatabaseMissing('actuarial_studies', ['study_number' => 2]);
    }

    /**
     * T-12: قيد فريد يمنع تكرار (key, effective_from) في جدول settings
     */
    public function test_settings_table_enforces_unique_key_and_effective_from(): void
    {
        Setting::create([
            'key' => 'test_unique_key',
            'value' => '100',
            'display_name' => 'قيمة تجريبية',
            'effective_from' => '2026-01-01',
        ]);

        $this->expectException(QueryException::class);

        Setting::create([
            'key' => 'test_unique_key',
            'value' => '200',
            'display_name' => 'قيمة مكررة',
            'effective_from' => '2026-01-01',
        ]);
    }

    /**
     * T-13: توحيد جدول الإصدار الاكتواري وربط actuarial_settings ديناميكياً بالدراسة السارية دون نصوص ثابتة
     */
    public function test_actuarial_settings_is_dynamically_linked_to_active_study_without_hardcoded_version_names(): void
    {
        $study = ActuarialStudy::create([
            'study_number' => 14,
            'study_name' => 'لائحة 2026 المعتمدة',
            'effective_from' => '2026-01-01',
            'effective_to' => null,
            'actual_service_factor' => 1.5,
            'credited_service_factor' => 0.2,
            'salary_type' => 'basic',
            'resignation_refund_type' => 'salary_percentage',
            'resignation_refund_percentage' => 80,
            'is_active' => true,
        ]);

        $this->seed(ActuarialSettingSeeder::class);

        $row = DB::table('actuarial_settings')->where('is_active', true)->first();
        $this->assertNotNull($row);
        $this->assertStringContainsString('14', $row->version_name);
        $this->assertEquals('2026-01-01', $row->effective_date);
        $this->assertEquals($study->id, $row->actuarial_study_id);
    }

    /**
     * T-14: دالة FundConfigService::profile() للقراءة فقط وترمي استثناءً إذا لم يوجد سجل دون إجراء أي INSERT
     */
    public function test_fund_config_profile_is_read_only_and_throws_exception_when_missing(): void
    {
        FundProfile::truncate();
        FundConfigService::clearCache();

        $this->expectException(FundProfileMissingException::class);

        $service = app(FundConfigService::class);
        $service->profile();

        // التأكد من عدم حدوث أي كتابة في قاعدة البيانات
        $this->assertEquals(0, FundProfile::count());
    }

    /**
     * T-15: تفريغ الكاش ينعكس فورياً في الطلبات المتتالية بعد تعديل القاعدة
     */
    public function test_cache_invalidation_reflects_updated_rules_across_consecutive_requests(): void
    {
        // تهيئة ملف الصندوق
        $this->seed(FundProfileSeeder::class);
        $service = app(FundConfigService::class);

        // القيمة الأولية من البذر
        $this->assertEquals(60, $service->rule('retirement_age'));

        // تعديل القاعدة عبر طلب
        $this->actingAs($this->admin)->post(route('settings.fund.rules.update'), [
            'effective_from' => '2026-11-01',
            'legal_reference' => 'قرار تعديل سن التقاعد',
            'reason' => 'رفع سن المعاش وفق التعديل التشريعي',
            'rules' => [
                'retirement_age' => 65,
            ],
        ]);

        // طلب لاحق يقرأ من التاريخ الجديد
        $newVal = $service->ruleAsOf('retirement_age', '2026-11-02');
        $this->assertEquals(65, $newVal);

        // طلب لتاريخ سابق يقرأ القيمة الأصلية
        $oldVal = $service->ruleAsOf('retirement_age', '2026-10-31');
        $this->assertEquals(60, $oldVal);
    }

    /**
     * T-16: fund_rule تفشل بصوت عالٍ بإلقاء BylawRuleMissingException عند غياب القاعدة دون افتراضيات سرية
     */
    public function test_fund_rule_fails_loudly_with_bylaw_rule_missing_exception_when_rule_is_missing(): void
    {
        $this->expectException(BylawRuleMissingException::class);

        fund_rule('non_existent_unregistered_rule_xyz');
    }

    /**
     * T-17: قراءة نسبة رد الاشتراكات عند الاستقالة (80%) ديناميكياً من اللائحة والدراسة دون أي أرقام ثابتة بالكود
     */
    public function test_resignation_refund_percentage_is_read_dynamically_from_bylaw_version_and_study(): void
    {
        $calculationService = app(BenefitCalculationService::class);

        // 1. القراءة من النسخة اللائحية النشطة
        $defaultPct = $calculationService->getResignationRefundPercentage(null, Carbon::parse('2025-01-01'));
        $this->assertEquals(80.0, $defaultPct);

        // 2. تحديث نسبة الاستقالة في إصدار جديد إلى 85%
        $fundConfig = app(FundConfigService::class);
        $fundConfig->updateRules(['resignation_refund_percentage' => 85.0], [
            'effective_from' => '2027-01-01',
            'legal_reference' => 'تعديل نسبة الاستقالة',
            'reason' => 'زيادة نسبة الرد',
        ]);

        $futurePct = $calculationService->getResignationRefundPercentage(null, Carbon::parse('2027-02-01'));
        $this->assertEquals(85.0, $futurePct);

        // 3. دراسة اكتوارية مخصصة بنسبة 75%
        $customStudy = new ActuarialStudy(['resignation_refund_percentage' => 75.0]);
        $studyPct = $calculationService->getResignationRefundPercentage($customStudy, Carbon::parse('2027-02-01'));
        $this->assertEquals(75.0, $studyPct);
    }

    /**
     * التحقق من SET-06: عدم السقوط الصامت لافتراضات اللائحة والتنبيه بسجل تحذيري عند غياب المفتاح
     */
    public function test_rule_as_of_logs_warning_on_fallback_when_rule_key_is_missing(): void
    {
        \Illuminate\Support\Facades\Log::spy();

        // إغلاق النسخة السابقة لمنع التداخل
        BylawVersion::whereNull('effective_to')->update(['effective_to' => '2049-12-31']);

        $fundConfig = app(FundConfigService::class);

        // إنشاء نسخة لائحية جديدة لكن بقيم خالية من مفتاح معين (مثل retirement_age)
        BylawVersion::create([
            'version_no' => 99,
            'effective_from' => '2050-01-01',
            'effective_to' => '2050-12-31',
            'values' => [
                'resignation_refund_percentage' => 80.0,
                // retirement_age غير موجود عمداً لاختبار التحذير
            ],
            'legal_reference' => 'اختبار النواقص',
            'reason' => 'فحص السقوط للافتراضي',
        ]);

        $val = $fundConfig->ruleAsOf('retirement_age', '2050-06-01');

        $this->assertEquals(60, $val); // رجع للقيمة التأسيسية لعام 1994
        \Illuminate\Support\Facades\Log::shouldHaveReceived('warning')->atLeast()->once();
    }
}
