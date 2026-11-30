<?php

namespace Tests\Feature\Settings;

use App\Exceptions\ContributionRateMissingException;
use App\Exceptions\ExitAgePercentageMissingException;
use App\Exceptions\FundAssetsUnavailableException;
use App\Exceptions\FundProfileMissingException;
use App\Models\Account;
use App\Models\BenefitType;
use App\Models\BylawVersion;
use App\Models\FundProfile;
use App\Models\Member;
use App\Models\MembershipFee;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\AccountingService;
use App\Services\BenefitCalculationService;
use App\Services\FundConfigService;
use Carbon\Carbon;
use Database\Seeders\ActuarialSettingSeeder;
use Database\Seeders\BylawVersionSeeder;
use Database\Seeders\FundProfileSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingsGovernanceTest extends TestCase
{
    use RefreshDatabase;

    protected function shouldAuthenticate(): bool
    {
        return false; // نتحكم بالمستخدم وصلاحياته يدوياً في كل اختبار
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ActuarialSettingSeeder::class);
    }

    protected function grantPermission(User $user, string $permissionName): void
    {
        $perm = Permission::firstOrCreate(
            ['name' => $permissionName],
            ['display_name' => $permissionName, 'group' => 'settings']
        );
        $role = Role::firstOrCreate(['name' => 'manager_'.md5($permissionName), 'display_name' => 'مدير مخصص']);
        $role->permissions()->syncWithoutDetaching([$perm->id]);
        $user->roles()->syncWithoutDetaching([$role->id]);
    }

    public function test_user_without_permission_is_forbidden_from_updating_rules(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('settings.fund.rules.update'), [
            'rules' => ['retirement_age' => 60],
        ]);

        $response->assertForbidden();
    }

    public function test_user_without_permission_is_forbidden_from_updating_accounting_mappings(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('settings.fund.mappings.update'), [
            'mappings' => ['bank_account' => 1],
        ]);

        $response->assertForbidden();
    }

    public function test_user_without_permission_is_forbidden_from_updating_signers(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('settings.fund.signers.update'), [
            'signers' => ['chairman' => 'Test'],
        ]);

        $response->assertForbidden();
    }

    public function test_user_without_permission_is_forbidden_from_managing_exit_age(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('settings.exitAge.store'), [
            'exit_age' => 45,
            'percentage' => 0.35,
        ]);

        $response->assertForbidden();
    }

    public function test_user_without_permission_is_forbidden_from_managing_secondment_rates(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('settings.secondment.store'), [
            'age_category' => '20-30',
            'member_share' => 5,
            'total_rate' => 13,
        ]);

        $response->assertForbidden();
    }

    public function test_user_without_permission_is_forbidden_from_updating_globals(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('settings.globals.store'), [
            'batch_title' => 'Test',
            'effective_date' => '2026-01-01',
            'mass_exit_threshold_percentage' => 20,
            'loan_max_months' => 60,
            'loan_delay_penalty_percentage' => 5,
        ]);

        $response->assertForbidden();
    }

    public function test_user_with_permission_can_manage_rules(): void
    {
        $user = User::factory()->create();
        $perm = Permission::firstOrCreate(
            ['name' => 'settings.rules.manage'],
            ['display_name' => 'إدارة القواعد اللائحية', 'group' => 'settings']
        );
        $role = Role::firstOrCreate(['name' => 'financial_manager', 'display_name' => 'المدير المالي']);
        $role->permissions()->syncWithoutDetaching([$perm->id]);
        $user->roles()->attach($role->id);

        $response = $this->actingAs($user)->post(route('settings.fund.rules.update'), [
            'rules' => ['retirement_age' => 60],
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertEquals(60, (int) app(\App\Services\FundConfigService::class)->rule('retirement_age'));
    }

    public function test_super_admin_has_full_access_to_all_settings(): void
    {
        $admin = User::factory()->create();
        $role = Role::firstOrCreate(['name' => 'super_admin', 'display_name' => 'مدير النظام الأعلى']);
        $admin->roles()->attach($role->id);

        $response = $this->actingAs($admin)->get(route('settings.index'));
        $response->assertOk();

        $respRules = $this->actingAs($admin)->post(route('settings.fund.rules.update'), [
            'rules' => ['retirement_age' => 62],
        ]);
        $respRules->assertRedirect();
        $respRules->assertSessionHas('success');
        $this->assertEquals(62, (int) app(\App\Services\FundConfigService::class)->rule('retirement_age'));
    }

    public function test_mass_exit_throws_exception_when_ledger_assets_are_unavailable(): void
    {
        $member = Member::create([
            'employee_id' => 'EMP-T02-NOASSET',
            'national_id' => '27001011234991',
            'name' => 'عضو اختبار بدون أصول',
            'birth_date' => '1970-01-01',
            'join_date' => '2000-01-01',
            'basic_salary' => 5000,
        ]);

        $service = new BenefitCalculationService;

        $this->expectException(FundAssetsUnavailableException::class);

        // لم يتم إنشاء أي قيود يومية، وبالتالي لا توجد أصول بالدفاتر
        $service->calculateForMember(
            $member,
            Carbon::parse('2026-01-01'),
            'خروج جماعي',
            ['is_mass_exit' => true]
        );
    }

    public function test_mass_exit_triggers_authority_approval_when_benefit_exceeds_twenty_percent_of_real_assets(): void
    {
        $member = Member::create([
            'employee_id' => 'EMP-T02-EXCEED',
            'national_id' => '27001011234992',
            'name' => 'عضو تجاوز نسبة الـ 20',
            'birth_date' => '1966-01-01',
            'join_date' => '1996-01-01',
            'basic_salary' => 10000,
        ]);

        // نثبت أصولاً حقيقية بالدفاتر بقيمة 500,000 ج.م
        $accounting = app(AccountingService::class);
        $bankAcc = Account::firstOrCreate(['code' => '1101'], ['name' => 'البنك الرئيسي', 'type' => 'asset', 'is_active' => true]);
        $capAcc = Account::firstOrCreate(['code' => '3101'], ['name' => 'المال الاحتياطي', 'type' => 'equity', 'is_active' => true]);
        $accounting->createJournalEntry('2025-12-31', 'إيداع أصول الصندوق', [
            ['account_id' => $bankAcc->id, 'debit' => 500000, 'credit' => 0],
            ['account_id' => $capAcc->id, 'debit' => 0, 'credit' => 500000],
        ]);

        $service = new BenefitCalculationService;

        // مستحق الميزة لعضو خدم 30 سنة بأجر 10,000 هو حوالي 450,000 ج.م (يمثل 90% من أصول الصندوق 500,000 ج.م > 20%)
        $calc = $service->calculateForMember(
            $member,
            Carbon::parse('2026-01-01'),
            'خروج جماعي',
            ['is_mass_exit' => true]
        );

        $this->assertTrue($calc['result']['mass_exit_evaluation']['requires_authority_approval']);
        $this->assertGreaterThanOrEqual(0.20, $calc['result']['mass_exit_evaluation']['claim_ratio_to_assets']);
    }

    public function test_exit_age_percentage_throws_exception_for_missing_ages(): void
    {
        $service = new BenefitCalculationService;

        // 1. فحص سن 20 (موجود بالجدول) -> يجب أن ينجح
        $this->assertEquals(0.05, $service->getAgeExitPercentage(20));

        // 2. فحص سن 60 (موجود بالجدول) -> يجب أن ينجح
        $this->assertEquals(1.00, $service->getAgeExitPercentage(60));

        // 3. فحص سن 19 (خارج النطاق) -> يرمي استثناء صريح
        try {
            $service->getAgeExitPercentage(19);
            $this->fail('Expected ExitAgePercentageMissingException was not thrown for age 19');
        } catch (ExitAgePercentageMissingException $e) {
            $this->assertStringContainsString('19', $e->getMessage());
        }

        // 4. فحص سن 61 (خارج النطاق) -> يرمي استثناء صريح
        try {
            $service->getAgeExitPercentage(61);
            $this->fail('Expected ExitAgePercentageMissingException was not thrown for age 61');
        } catch (ExitAgePercentageMissingException $e) {
            $this->assertStringContainsString('61', $e->getMessage());
        }
    }

    public function test_full_contribution_rate_uses_open_ended_category_and_throws_when_missing(): void
    {
        $service = new BenefitCalculationService;

        // 1. عمر 35 سنة -> يجب أن يطابق فئة 20-39 (13.00%)
        $this->assertEquals(13.00, $service->getFullContributionRateForAge(35));

        // 2. عمر 75 سنة -> يجب أن يطابق فئة 50 سنة فأكثر المفتوحة (18.00%)
        $this->assertEquals(18.00, $service->getFullContributionRateForAge(75));

        // 3. عمر سالب غير منطقي (-5) ولا يطابق أي فئة -> يرمي استثناء صريح
        $this->expectException(ContributionRateMissingException::class);
        $service->getFullContributionRateForAge(-5);
    }

    public function test_maker_checker_cannot_be_changed_by_regular_manager_and_is_logged_for_super_admin(): void
    {
        $fundConfig = app(FundConfigService::class);
        // التحقق من أن الضابط مفعل افتراضياً
        $this->assertTrue($fundConfig->isMakerCheckerEnforced());

        // 1. مستخدم عادي بصلاحية القواعد يحاول تعطيل الضابط
        $manager = User::factory()->create();
        $this->grantPermission($manager, 'settings.rules.manage');

        $this->actingAs($manager)->post(route('settings.fund.rules.update'), [
            'rules' => ['enable_maker_checker' => 0],
        ]);

        // يجب أن تظل القيمة true ولم يتم تغييرها
        $this->assertTrue((bool) $fundConfig->rule('enable_maker_checker', true));

        // 2. مدير النظام الأعلى (super_admin) يقوم بتغييرها
        $superAdmin = User::factory()->create();
        $superRole = Role::firstOrCreate(['name' => 'super_admin', 'display_name' => 'مدير النظام']);
        $superAdmin->roles()->attach($superRole->id);

        $this->actingAs($superAdmin)->post(route('settings.fund.rules.update'), [
            'rules' => ['enable_maker_checker' => 0],
        ]);

        // تم التغيير بنجاح
        $this->assertFalse((bool) $fundConfig->rule('enable_maker_checker', true));

        // تم توثيق التغيير في سجل التدقيق
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $superAdmin->id,
            'action' => 'update_maker_checker_rule',
        ]);
    }

    public function test_settings_update_rejects_unwhitelisted_keys(): void
    {
        $user = User::factory()->create();
        $this->grantPermission($user, 'settings.globals.manage');

        // محاولة إرسال مفتاح غير مصرح به
        $response = $this->actingAs($user)->post(route('settings.update'), [
            'settings' => [
                'unauthorized_backdoor_key' => 'evil_value',
                'new_member_fixed_fee_months' => 2.5,
            ],
        ]);

        $response->assertSessionHasErrors(['settings']);
        $this->assertDatabaseMissing('settings', ['key' => 'unauthorized_backdoor_key']);

        // إرسال المفاتيح المصرح بها فقط
        $validResponse = $this->actingAs($user)->post(route('settings.update'), [
            'settings' => [
                'new_member_fixed_fee_months' => 2.5,
                'base_salary_date' => '2024-01-01',
            ],
        ]);

        $validResponse->assertRedirect();
        $validResponse->assertSessionHas('success');
        $this->assertDatabaseHas('settings', [
            'key' => 'new_member_fixed_fee_months',
            'value' => '2.5',
        ]);
        $this->assertDatabaseHas('settings', [
            'key' => 'base_salary_date',
            'value' => '2024-01-01',
        ]);
    }

    public function test_settings_sub_entities_use_explicit_validation_and_reject_invalid_data(): void
    {
        $user = User::factory()->create();
        $this->grantPermission($user, 'settings.exit_age.manage');
        $this->grantPermission($user, 'settings.membership_fees.manage');
        $this->grantPermission($user, 'settings.secondment.manage');
        $this->grantPermission($user, 'settings.benefit_types.manage');

        // 1. ExitAgePercentage: فحص التحقق من صحة سن الخروج
        $resExit = $this->actingAs($user)->post(route('settings.exitAge.store'), [
            'exit_age' => 18,
            'percentage' => 0.04,
            'injected_garbage' => 'not_allowed',
        ]);
        $resExit->assertRedirect();
        $this->assertDatabaseHas('exit_age_percentages', [
            'exit_age' => 18,
            'percentage' => 0.04,
        ]);

        // 2. MembershipFee: فحص التحقق من صحة رسوم الانضمام (SG-05 & SG-10)
        $resFee = $this->actingAs($user)->post(route('settings.membershipFees.store'), [
            'age' => 28,
            'remaining_years' => 32,
            'multiplier_months' => 1.25,
        ]);
        $resFee->assertRedirect();
        $this->assertDatabaseHas('membership_fees', [
            'age' => 28,
            'remaining_years' => 32,
            'multiplier_months' => 1.25,
        ]);

        $feeRecord = MembershipFee::where('age', 28)->first();
        $this->assertNotNull($feeRecord);

        // فحص تحديث رسم الانضمام عبر مسار PUT (SG-05)
        $resFeeUpdate = $this->actingAs($user)->put(route('settings.membershipFees.update', $feeRecord->id), [
            'age' => 28,
            'remaining_years' => 32,
            'multiplier_months' => 1.50,
        ]);
        $resFeeUpdate->assertRedirect();
        $this->assertDatabaseHas('membership_fees', [
            'id' => $feeRecord->id,
            'multiplier_months' => 1.50,
        ]);

        // 3. SecondmentRate: فحص معدلات الإعارة
        $resSec = $this->actingAs($user)->post(route('settings.secondment.store'), [
            'age_category' => 'فئة اختبارية جديدة',
            'member_share' => 6.0,
            'total_rate' => 14.5,
        ]);
        $resSec->assertRedirect();
        $this->assertDatabaseHas('secondment_rates', [
            'age_category' => 'فئة اختبارية جديدة',
            'member_share' => 6.0,
            'total_rate' => 14.5,
        ]);

        // 4. BenefitType: فحص تعديل ثوابت الميزة
        $benefit = BenefitType::create([
            'name' => 'ميزة تجريبية',
            'code' => 'test_benefit',
            'calculation_method' => 'formula',
            'effective_from' => '2026-01-01',
            'actual_service_factor' => 1.5,
        ]);

        $resBen = $this->actingAs($user)->put(route('benefitTypes.update', $benefit->id), [
            'effective_from' => '2026-01-01',
            'actual_service_factor' => 2.0,
            'is_active' => '1',
        ]);
        $resBen->assertRedirect();
        $this->assertDatabaseHas('benefit_types', [
            'id' => $benefit->id,
            'actual_service_factor' => 2.0,
            'is_active' => 1,
        ]);

        // 5. فحص إضافة وحذف واستعادة أنواع المزايا
        $resStore = $this->actingAs($user)->post(route('benefitTypes.store'), [
            'name' => 'ميزة خروج خاص جديدة',
            'code' => 'CUSTOM_SPECIAL_EXIT',
            'calculation_method' => 'BASIC_EQUATION',
            'effective_from' => '2026-01-01',
            'actual_service_factor' => 1.8,
            'is_active' => '1',
        ]);
        $resStore->assertRedirect();
        $this->assertDatabaseHas('benefit_types', [
            'code' => 'CUSTOM_SPECIAL_EXIT',
            'name' => 'ميزة خروج خاص جديدة',
        ]);

        $customBenefit = BenefitType::where('code', 'CUSTOM_SPECIAL_EXIT')->first();
        $resDel = $this->actingAs($user)->delete(route('benefitTypes.destroy', $customBenefit->id));
        $resDel->assertRedirect();
        $this->assertDatabaseMissing('benefit_types', ['id' => $customBenefit->id]);

        $resRestore = $this->actingAs($user)->post(route('benefitTypes.restoreDefaults'));
        $resRestore->assertRedirect();
        $this->assertGreaterThanOrEqual(7, BenefitType::count());
    }

    /**
     * T-10 (الحوكمة اللائحية): إضافة نسخة جديدة وإغلاق النسخة السابقة تلقائياً
     */
    public function test_t10_updating_rules_creates_new_bylaw_version_and_closes_previous_version(): void
    {
        $this->seed(BylawVersionSeeder::class);

        $admin = User::factory()->create();
        $superRole = Role::firstOrCreate(['name' => 'super_admin', 'display_name' => 'مدير النظام الأعلى']);
        $admin->roles()->attach($superRole->id);

        $response = $this->actingAs($admin)->post(route('settings.fund.rules.update'), [
            'effective_from' => '2026-06-01',
            'legal_reference' => 'قرار مجلس الإدارة رقم 15 لسنة 2026',
            'reason' => 'تعديل سن التقاعد إلى 65 سنة',
            'rules' => [
                'retirement_age' => 65,
            ],
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseCount('bylaw_versions', 2);

        $v1 = BylawVersion::where('version_no', 1)->first();
        $this->assertEquals('2026-05-31', $v1->effective_to->toDateString());

        $v2 = BylawVersion::where('version_no', 2)->first();
        $this->assertEquals('2026-06-01', $v2->effective_from->toDateString());
        $this->assertNull($v2->effective_to);
        $this->assertEquals(65, $v2->values['retirement_age']);
    }

    /**
     * T-14 (حوكمة الثوابت): القراءة فقط لملف الصندوق وعدم إجراء أي كتابة صامتة عند القراءة
     */
    public function test_t14_fund_profile_read_only_invariant_does_not_mutate_database_on_read(): void
    {
        FundProfile::truncate();
        FundConfigService::clearCache();

        $this->expectException(FundProfileMissingException::class);

        $service = app(FundConfigService::class);
        $service->profile();

        $this->assertEquals(0, FundProfile::count());
    }

    /**
     * T-15 (حوكمة الذاكرة والكاش): تفريغ الكاش فورياً بعد التعديل وانعكاسه في الطلبات المتتالية
     */
    public function test_t15_cache_invalidation_governance_on_rule_and_profile_updates(): void
    {
        $this->seed(FundProfileSeeder::class);
        $this->seed(BylawVersionSeeder::class);

        $admin = User::factory()->create();
        $superRole = Role::firstOrCreate(['name' => 'super_admin', 'display_name' => 'مدير النظام الأعلى']);
        $admin->roles()->attach($superRole->id);

        $service = app(FundConfigService::class);
        $this->assertEquals(60, $service->rule('retirement_age'));

        $this->actingAs($admin)->post(route('settings.fund.rules.update'), [
            'effective_from' => '2026-12-01',
            'legal_reference' => 'تعديل سن التقاعد',
            'reason' => 'رفع سن المعاش',
            'rules' => ['retirement_age' => 65],
        ]);

        $updatedVal = $service->ruleAsOf('retirement_age', '2026-12-05');
        $this->assertEquals(65, $updatedVal);

        $historicalVal = $service->ruleAsOf('retirement_age', '2026-11-20');
        $this->assertEquals(60, $historicalVal);
    }

    /**
     * SG-04: السجل المرجعي يُولَّد ديناميكياً من قاعدة البيانات ومحمي ببوابة الصلاحيات
     */
    public function test_sg04_reference_document_is_generated_dynamically_from_database_and_secured(): void
    {
        $this->seed(\Database\Seeders\FundProfileSeeder::class);
        $this->seed(\Database\Seeders\ActuarialStudySeeder::class);

        // 1. فحص عدم وجود ملف ثابت في public
        $this->assertFalse(file_exists(public_path('SANAD_SETTINGS_AND_RULES_REFERENCE.doc')));

        // 2. مستخدم غير مخول يُرفض بـ 403
        $unauthorized = User::factory()->create();
        $this->actingAs($unauthorized)->get(route('settings.reference_doc.download'))->assertForbidden();

        // 3. مستخدم مخول بصلاحية settings.view يستلم المستند المولد ديناميكياً
        $user = User::factory()->create();
        $this->grantPermission($user, 'settings.view');

        $response = $this->actingAs($user)->get(route('settings.reference_doc.download'));
        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/msword; charset=UTF-8');
        $this->assertStringContainsString('قرار وزير الاقتصاد رقم 548 لسنة 1994', $response->getContent());
        $this->assertStringContainsString('الدراسة الاكتوارية السارية حالياً', $response->getContent());
    }

    /**
     * SG-06: توثيق تعديلات الجداول المستقلة في AuditLog وحفظ تاريخ السريان
     */
    public function test_sg06_audit_logging_and_effective_date_on_standalone_rate_tables(): void
    {
        $user = User::factory()->create();
        $this->grantPermission($user, 'settings.globals.manage');
        $this->grantPermission($user, 'settings.secondment.manage');

        // 1. إنشاء شريحة اشتراك مع تاريخ سريان
        $resStore = $this->actingAs($user)->post(route('settings.contributionRates.store'), [
            'age_category' => 'فئة اختبارية 30',
            'age_from' => 20,
            'age_to' => 30,
            'member_rate' => 5.50,
            'full_rate' => 14.00,
            'effective_from' => '2026-01-01',
        ]);
        $resStore->assertRedirect();

        $rate = \App\Models\ContributionRate::where('age_category', 'فئة اختبارية 30')->first();
        $this->assertNotNull($rate);
        $this->assertEquals('2026-01-01', $rate->effective_from);

        // التحقق من وجود سجل في AuditLog لعملية الإنشاء
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'action' => 'contribution_rate.created',
            'auditable_type' => \App\Models\ContributionRate::class,
            'auditable_id' => $rate->id,
        ]);

        // 2. تحديث الشريحة
        $resUpdate = $this->actingAs($user)->put(route('settings.contributionRates.update', $rate->id), [
            'age_category' => 'فئة اختبارية 30 محدثة',
            'age_from' => 20,
            'age_to' => 30,
            'member_rate' => 6.00,
            'full_rate' => 15.00,
            'effective_from' => '2026-07-01',
        ]);
        $resUpdate->assertRedirect();

        // التحقق من وجود سجل في AuditLog لعملية التحديث
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'action' => 'contribution_rate.updated',
            'auditable_type' => \App\Models\ContributionRate::class,
            'auditable_id' => $rate->id,
        ]);
    }

    /**
     * SG-07: تطابق القيم الافتراضية المعروضة في الواجهة مع السجل القانوني للائحة 1994
     */
    public function test_sg07_default_rules_in_view_align_with_legal_register(): void
    {
        $this->seed(\Database\Seeders\FundProfileSeeder::class);
        $this->seed(\Database\Seeders\ActuarialStudySeeder::class);

        $user = User::factory()->create();
        $this->grantPermission($user, 'settings.view');

        // استعراض تبويب الاشتراكات والتحقق من نسبة الأساسي الافتراضية 3.00%
        $resSubs = $this->actingAs($user)->get(route('settings.index', ['tab' => 'subscriptions']));
        $resSubs->assertOk();
        $resSubs->assertSee('name="rules[subscription_rate_basic]" class="form-control text-center fw-bold" value="3"', false);

        // استعراض تبويب القروض والتحقق من سقف الصرف النقدي 100 وسقف الخزينة 500
        $resLoans = $this->actingAs($user)->get(route('settings.index', ['tab' => 'loans']));
        $resLoans->assertOk();
        $resLoans->assertSee('name="rules[max_cash_payment_amount]" class="form-control text-center" value="100"', false);
        $resLoans->assertSee('name="rules[max_cash_on_hand]" class="form-control text-center" value="500"', false);
    }

    /**
     * SG-09: وسم أرشيف الثوابت بوضوح كسجل توثيق تاريخي غير مؤثر على محرك الحسابات الفعلي
     */
    public function test_sg09_write_only_global_archive_is_explicitly_labeled_as_historical(): void
    {
        $this->seed(\Database\Seeders\FundProfileSeeder::class);
        $this->seed(\Database\Seeders\ActuarialStudySeeder::class);

        $user = User::factory()->create();
        $this->grantPermission($user, 'settings.view');

        \App\Models\FinancialSettingArchive::create([
            'batch_title' => 'إصدار تجريبي قديم',
            'effective_date' => now()->subYear(),
            'mass_exit_threshold_percentage' => 20,
            'loan_max_months' => 36,
            'loan_delay_penalty_percentage' => 5,
        ]);

        $res = $this->actingAs($user)->get(route('settings.index', ['tab' => 'loans']));
        $res->assertOk();
        $res->assertSee('سجل التوثيق التاريخي (SG-09)');
        $res->assertSee('أرشيف فترات الثوابت التاريخية');
        $res->assertSee('أرشيف مرجعي');
        $res->assertDontSee('ساري حالياً');
    }

    /**
     * التحقق من حفظ واسترجاع تاريخ سريان النسخة اللائحية بدقة وعدم إعادة تعيينه لتاريخ اليوم
     */
    public function test_bylaw_version_effective_date_persists_and_renders_correctly(): void
    {
        $this->seed(\Database\Seeders\FundProfileSeeder::class);
        $this->seed(\Database\Seeders\BylawVersionSeeder::class);

        $admin = User::factory()->create();
        $this->grantPermission($admin, 'settings.view');
        $this->grantPermission($admin, 'settings.rules.manage');

        // 1. تحديث القواعد اللائحية وتحديد تاريخ سريان 2025-07-01
        $response = $this->actingAs($admin)->post(route('settings.fund.rules.update'), [
            'redirect_tab' => 'loans',
            'effective_from' => '2025-07-01',
            'legal_reference' => 'قرار تعديل واعتماد قواعد السلف والرقابة',
            'reason' => 'تحديث وتدقيق شروط السلف وضوابط السيولة',
            'rules' => [
                'max_loan_percentage_member' => 75,
                'loan_max_term_months' => 36,
            ],
        ]);

        $response->assertRedirect(route('settings.fund.index', ['tab' => 'loans']));
        $response->assertSessionHas('success');

        // 2. التحقق من الحفظ في قاعدة البيانات
        $latestVersion = BylawVersion::orderBy('version_no', 'desc')->first();
        $this->assertNotNull($latestVersion);
        $this->assertEquals('2025-07-01', $latestVersion->effective_from->format('Y-m-d'));

        // 3. التحقق من عرض التاريخ المحفوظ داخل حقل الإدخال في الشاشة وعدم عرض تاريخ اليوم
        $viewResponse = $this->actingAs($admin)->get(route('settings.fund.index', ['tab' => 'loans']));
        $viewResponse->assertOk();
        $viewResponse->assertSee('value="2025-07-01"', false);
    }

    /**
     * التحقق من تفعيل وتعطيل مفاتيح القواعد (Toggle Switches) وحفظها بدقة في جدول الإعدادات والنسخة اللائحية
     */
    public function test_settings_toggle_switches_can_be_activated_and_deactivated_reliably(): void
    {
        $this->seed(\Database\Seeders\FundProfileSeeder::class);
        $this->seed(\Database\Seeders\BylawVersionSeeder::class);

        $superAdmin = User::factory()->create();
        $superRole = Role::firstOrCreate(['name' => 'super_admin', 'display_name' => 'مدير النظام الأعلى']);
        $superAdmin->roles()->syncWithoutDetaching([$superRole->id]);

        // 1. تعطيل السويتشات بإرسال 0
        $response = $this->actingAs($superAdmin)->post(route('settings.fund.rules.update'), [
            'redirect_tab' => 'loans',
            'effective_from' => '2025-07-01',
            'legal_reference' => 'قرار تعديل قواعد السلف',
            'reason' => 'تعطيل غرامات التأخير وفصل المهام تجريبياً',
            'rules' => [
                'enable_loan_delay_penalty' => '0',
                'enable_loan_opportunity_cost' => '0',
                'waive_future_interest_on_early_settle' => '0',
                'enable_maker_checker' => '0',
            ],
        ]);

        $response->assertRedirect(route('settings.fund.index', ['tab' => 'loans']));
        $response->assertSessionHas('success');

        $latestVersion = BylawVersion::orderBy('version_no', 'desc')->first();
        $rules = $latestVersion->rules;
        $this->assertFalse((bool) ($rules['enable_loan_delay_penalty'] ?? true));
        $this->assertFalse((bool) ($rules['enable_loan_opportunity_cost'] ?? true));
        $this->assertFalse((bool) ($rules['waive_future_interest_on_early_settle'] ?? true));
        $this->assertFalse((bool) ($rules['enable_maker_checker'] ?? true));

        // التحقق من التزامن في جدول settings
        $penaltySetting = \App\Models\Setting::where('key', 'enable_loan_delay_penalty')->first();
        $this->assertNotNull($penaltySetting);
        $this->assertEquals('0', (string) $penaltySetting->value);

        // 2. إعادة تفعيل السويتشات بإرسال 1
        $response2 = $this->actingAs($superAdmin)->post(route('settings.fund.rules.update'), [
            'redirect_tab' => 'loans',
            'effective_from' => '2025-07-02',
            'legal_reference' => 'قرار إعادة التفعيل',
            'reason' => 'إعادة تفعيل السويتشات',
            'rules' => [
                'enable_loan_delay_penalty' => '1',
                'enable_loan_opportunity_cost' => '1',
                'waive_future_interest_on_early_settle' => '1',
                'enable_maker_checker' => '1',
            ],
        ]);

        $response2->assertSessionHas('success');
        $reActivatedVersion = BylawVersion::orderBy('version_no', 'desc')->first();
        $reActivatedRules = $reActivatedVersion->rules;
        $this->assertTrue((bool) ($reActivatedRules['enable_loan_delay_penalty'] ?? false));
        $this->assertTrue((bool) ($reActivatedRules['enable_loan_opportunity_cost'] ?? false));
        $this->assertTrue((bool) ($reActivatedRules['waive_future_interest_on_early_settle'] ?? false));
        $this->assertTrue((bool) ($reActivatedRules['enable_maker_checker'] ?? false));

        // 3. فحص سويتش الاشتراكات (ميزة المؤسسين)
        $subResponse = $this->actingAs($superAdmin)->post(route('settings.fund.rules.update'), [
            'redirect_tab' => 'subscriptions',
            'effective_from' => '2025-07-03',
            'legal_reference' => 'قرار تعديل الاشتراكات',
            'reason' => 'تعطيل ميزة المؤسسين',
            'rules' => [
                'has_founder_privilege' => '0',
            ],
        ]);
        $subResponse->assertSessionHas('success');
        $subVersion = BylawVersion::orderBy('version_no', 'desc')->first();
        $this->assertFalse((bool) ($subVersion->rules['has_founder_privilege'] ?? true));
    }

    /**
     * التحقق من تفعيل وتعطيل الدراسة الاكتوارية (actuarial-studies) وحفظ سويتش is_active بدقة
     */
    public function test_actuarial_study_switch_can_be_deactivated_and_activated(): void
    {
        $admin = User::factory()->create();
        $superRole = Role::firstOrCreate(['name' => 'super_admin', 'display_name' => 'مدير النظام الأعلى']);
        $admin->roles()->syncWithoutDetaching([$superRole->id]);

        $study = \App\Models\ActuarialStudy::create([
            'study_number' => 99,
            'study_name' => 'دراسة اختبار السويتش',
            'effective_from' => '2027-01-01',
            'status' => 'published',
            'actual_service_factor' => 1.5,
            'credited_service_factor' => 0.2,
            'salary_type' => 'functional',
            'resignation_refund_type' => 'contributions_percentage',
            'resignation_refund_percentage' => 100,
            'is_active' => true,
        ]);

        // 1. تعطيل الدراسة (إرسال is_active = 0)
        $res = $this->actingAs($admin)->put(route('actuarial_studies.update', $study->id), [
            'study_name' => 'دراسة اختبار السويتش (معطلة)',
            'effective_from' => '2027-01-01',
            'status' => 'published',
            'actual_service_factor' => 1.5,
            'credited_service_factor' => 0.2,
            'salary_type' => 'functional',
            'resignation_refund_type' => 'contributions_percentage',
            'resignation_refund_percentage' => 100,
            'is_active' => '0',
            'loan_settlement_waive_interest' => '0',
            'secondment_advance_annual_payment' => '0',
        ]);

        $res->assertSessionHas('success');
        $study->refresh();
        $this->assertFalse((bool) $study->is_active);
        $this->assertFalse((bool) $study->loan_settlement_waive_interest);
        $this->assertFalse((bool) $study->secondment_advance_annual_payment);

        // 2. إعادة تفعيل الدراسة (إرسال is_active = 1)
        $res2 = $this->actingAs($admin)->put(route('actuarial_studies.update', $study->id), [
            'study_name' => 'دراسة اختبار السويتش (مفعلة)',
            'effective_from' => '2027-01-01',
            'status' => 'published',
            'actual_service_factor' => 1.5,
            'credited_service_factor' => 0.2,
            'salary_type' => 'functional',
            'resignation_refund_type' => 'contributions_percentage',
            'resignation_refund_percentage' => 100,
            'is_active' => '1',
            'loan_settlement_waive_interest' => '1',
            'secondment_advance_annual_payment' => '1',
        ]);

        $res2->assertSessionHas('success');
        $study->refresh();
        $this->assertTrue((bool) $study->is_active);
        $this->assertTrue((bool) $study->loan_settlement_waive_interest);
        $this->assertTrue((bool) $study->secondment_advance_annual_payment);
    }

    /**
     * التحقق من ظهور شريط الإصدار اللائحي الموحد وحقول المزامنة في شاشة الإعدادات
     */
    public function test_unified_master_bylaw_header_renders_in_settings_view(): void
    {
        $this->seed(\Database\Seeders\FundProfileSeeder::class);
        $this->seed(\Database\Seeders\BylawVersionSeeder::class);

        $admin = User::factory()->create();
        $this->grantPermission($admin, 'settings.view');

        $viewResponse = $this->actingAs($admin)->get(route('settings.fund.index'));
        $viewResponse->assertOk();
        $viewResponse->assertSee('masterSettingsBylawHeader');
        $viewResponse->assertSee('master_effective_from');
        $viewResponse->assertSee('master_legal_reference');
        $viewResponse->assertSee('master_reason');
        $viewResponse->assertSee('tab-sync-effective-from');
        $viewResponse->assertSee('شريط ضبط الإصدار اللائحي وتاريخ السريان الموحد');
    }
}
