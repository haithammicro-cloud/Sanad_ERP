<?php

namespace Tests\Feature\Settings;

use App\Models\ActuarialStudy;
use App\Models\BenefitClaim;
use App\Models\BylawVersion;
use App\Models\FundProfile;
use App\Models\Member;
use App\Models\Role;
use App\Models\User;
use App\Services\FundConfigService;
use Database\Seeders\ActuarialSettingSeeder;
use Database\Seeders\ActuarialStudySeeder;
use Database\Seeders\BylawVersionSeeder;
use Database\Seeders\FundProfileSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * اختبارات المرحلة الرابعة: الصيانة وتوحيد مصادر التاريخ وتحديث الواجهة (T-28 إلى T-30)
 */
class Phase4MaintenanceAndUITest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected FundConfigService $fundConfig;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->seed(FundProfileSeeder::class);
        $this->seed(BylawVersionSeeder::class);
        $this->seed(ActuarialSettingSeeder::class);
        $this->seed(ActuarialStudySeeder::class);
        $this->seed(SettingsSeeder::class);

        $this->fundConfig = app(FundConfigService::class);

        $this->admin = User::factory()->create();
        $superRole = Role::firstOrCreate(['name' => 'super_admin'], ['display_name' => 'مدير النظام']);
        $this->admin->roles()->attach($superRole->id);
    }

    /**
     * T-28: التحقق من توثيق TODO_VERIFY في البذر وعدم وجود نصوص صلبة في الكود
     */
    public function test_t28_fund_profile_seeder_has_todo_verify_and_service_is_dynamic(): void
    {
        $seederContent = file_get_contents(database_path('seeders/FundProfileSeeder.php'));
        $this->assertStringContainsString('TODO_VERIFY', $seederContent, 'ملف بذر ملف الصندوق يحتوي على علامات TODO_VERIFY للمراجعة الميدانية');

        // التحقق من أن القيم تسترجع ديناميكياً من ملف الصندوق
        $profile = FundProfile::current();
        $profile->update([
            'tax_number' => 'TEST-TAX-999',
            'phone' => '02-99998888',
            'email' => 'verify@fund-roads.gov.eg',
        ]);
        FundConfigService::clearCache();

        $this->assertEquals('TEST-TAX-999', $this->fundConfig->taxNumber());
        $this->assertEquals('02-99998888', $this->fundConfig->phone());
        $this->assertEquals('verify@fund-roads.gov.eg', $this->fundConfig->email());
    }

    /**
     * T-29: توحيد مصدر التاريخ للدراسات الاكتوارية عبر FundConfigService::actuarialStudyAsOf
     */
    public function test_t29_actuarial_study_as_of_unifies_date_resolution(): void
    {
        ActuarialStudy::truncate();

        $study1 = ActuarialStudy::create([
            'study_number' => 1,
            'study_name' => 'الدراسة الأولى 2020',
            'effective_from' => '2020-01-01',
            'effective_to' => '2024-12-31',
            'actual_service_factor' => 1.5,
            'credited_service_factor' => 0.2,
            'salary_type' => 'basic',
            'is_active' => true,
        ]);

        $study2 = ActuarialStudy::create([
            'study_number' => 2,
            'study_name' => 'الدراسة الثانية 2025',
            'effective_from' => '2025-01-01',
            'effective_to' => null,
            'actual_service_factor' => 1.75,
            'credited_service_factor' => 0.25,
            'salary_type' => 'basic',
            'is_active' => true,
        ]);

        // 1. فحص الاستدعاء المركزي عبر FundConfigService
        $found1 = $this->fundConfig->actuarialStudyAsOf('2022-05-15');
        $this->assertNotNull($found1);
        $this->assertEquals(1, $found1->study_number);

        $found2 = $this->fundConfig->actuarialStudyAsOf('2026-03-01');
        $this->assertNotNull($found2);
        $this->assertEquals(2, $found2->study_number);

        // 2. فحص التفويض التوافقي من دالة ActuarialStudy::getForDate
        $delegated1 = ActuarialStudy::getForDate('2022-05-15');
        $this->assertNotNull($delegated1);
        $this->assertEquals(1, $delegated1->study_number);

        $delegated2 = ActuarialStudy::getForDate('2026-03-01');
        $this->assertNotNull($delegated2);
        $this->assertEquals(2, $delegated2->study_number);
    }

    /**
     * T-30: شاشة القواعد تعرض رقم النسخة، تاريخ السريان، المرجع القانوني، والمنشئ، وتلزم بإدخال effective_from
     */
    public function test_t30_settings_index_displays_bylaw_version_metadata_and_effective_from_fields(): void
    {
        $v1 = BylawVersion::where('version_no', 1)->first();
        $this->assertNotNull($v1);

        $response = $this->actingAs($this->admin)->get(route('settings.index'));
        $response->assertOk();

        // 1. فحص ظهور بيانات النسخة الحالية
        $response->assertSee('النسخة اللائحية النشطة');
        $response->assertSee('الإصدار رقم 1');
        $response->assertSee('1994-06-01');
        $response->assertSee('قرار وزير الاقتصاد رقم 548 لسنة 1994 المنشئ للصندوق');

        // 2. فحص وجود حقل effective_from الإلزامي في نماذج التعديل
        $response->assertSee('name="effective_from"', false);
        $response->assertSee('تاريخ سريان التعديل اللائحي');
    }

    /**
     * T-30: عرض تنبيه رقابي عند وجود تسويات مرتبطة بنسخة لائحية تاريخية سابقة
     */
    public function test_t30_warning_banner_is_displayed_when_claims_on_older_versions_exist(): void
    {
        // 1. لا توجد مطالبات قديمة -> التنبيه لا يظهر
        $response = $this->actingAs($this->admin)->get(route('settings.index'));
        $response->assertDontSee('تسويات مرتبطة بنسخ لائحية سابقة مجمدة');

        // 2. إنشاء مطالبة مسندة للنسخة 1
        $member = Member::create([
            'employee_id' => 'EMP-V1-CLAIM',
            'national_id' => '27001011234568',
            'name' => 'عضو النسخة الأولى',
            'birth_date' => '1970-01-01',
            'join_date' => '1995-01-01',
            'basic_salary' => 5000,
        ]);

        BenefitClaim::create([
            'claim_number' => 'CLM-HIST-001',
            'member_id' => $member->id,
            'case_type' => 'retirement',
            'rule_version' => 'bylaw_version_1',
            'claim_date' => '2024-01-01',
            'settlement_date' => '2024-01-01',
            'reason' => 'بلوغ سن التقاعد',
            'calculated_amount' => 150000,
            'snapshot' => ['result' => ['final_benefit' => 150000]],
            'status' => 'paid',
            'bylaw_version_id' => 1,
        ]);

        // 3. إصدار نسخة لائحية جديدة برقم 2 سارية من 2025
        $this->fundConfig->updateRules(['retirement_age' => 65], [
            'effective_from' => '2025-01-01',
            'legal_reference' => 'تعديل 2025',
            'reason' => 'رفع سن المعاش',
        ]);

        // 4. زيارة الإعدادات مجدداً -> يجب أن يظهر التنبيه الرقابي بوجود تسوية على نسخة قديمة
        $responseAfter = $this->actingAs($this->admin)->get(route('settings.index'));
        $responseAfter->assertSee('تنبيه رقابي وتدقيقي: تسويات مرتبطة بنسخ لائحية سابقة مجمدة');
        $responseAfter->assertSee('مطالبة / تسوية ميزة تأمينية مرتبطة بإصدارات لائحية سابقة');
    }
}
