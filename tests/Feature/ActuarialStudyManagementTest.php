<?php

namespace Tests\Feature;

use App\Models\ActuarialStudy;
use App\Models\User;
use Database\Seeders\ActuarialStudySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActuarialStudyManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ActuarialStudySeeder::class);
    }

    public function test_can_view_independent_actuarial_studies_index_page(): void
    {
        $user = $this->createSuperAdmin();

        $response = $this->actingAs($user)->get(route('actuarial_studies.index'));

        $response->assertOk();
        $response->assertViewIs('actuarial_studies.index');
        $response->assertSee('سجل اللوائح والدراسات الاكتوارية (1994 - 2026)');
        $response->assertSee('لائحة ودراسة 2026 (السارية حالياً)');
    }

    public function test_can_view_study_master_dossier(): void
    {
        $user = $this->createSuperAdmin();
        $study = ActuarialStudy::where('study_number', 14)->first();

        $response = $this->actingAs($user)->get(route('actuarial_studies.show', $study->id));

        $response->assertOk();
        $response->assertViewIs('actuarial_studies.show');
        $response->assertSee('الدراسة رقم 14');
        $response->assertSee('الأجر الوظيفي');
        $response->assertSee('تنظيمات منح القروض وعوائدها');
        $response->assertSee('الإعارات والإجازات بدون مرتب');
        $response->assertSee('75'); // Loan limit
        $response->assertSee('12.5'); // Loan interest
    }

    public function test_can_update_study_dossier_fields(): void
    {
        $user = $this->createSuperAdmin();
        $study = ActuarialStudy::where('study_number', 14)->first();

        $response = $this->actingAs($user)->put(route('actuarial_studies.update', $study->id), [
            'study_name' => 'لائحة 2026 المحدثة',
            'effective_from' => '2025-07-30',
            'effective_to' => null,
            'actual_service_factor' => 1.50,
            'credited_service_factor' => 0.20,
            'salary_type' => 'functional',
            'reference_salary_date' => '2023-07-01',
            'salary_description' => 'الأجر الوظيفي المعتمد 2023',
            'annual_escalation_rate' => 3.00,
            'escalation_start_date' => '2025-01-01',
            'resignation_refund_type' => 'contributions_percentage',
            'resignation_refund_percentage' => 80.00,
            'min_death_disability_months' => 10,
            'max_loan_percentage_of_contributions' => 80.00,
            'max_loan_duration_months' => 36,
            'loan_interest_rate' => 12.50,
            'loan_delay_penalty_rate' => 12.50,
            'loan_settlement_waive_interest' => '1',
            'secondment_rate_under_20' => 10.50,
            'secondment_rate_20_40' => 13.00,
            'secondment_rate_40_50' => 15.50,
            'secondment_rate_50_plus' => 18.00,
            'secondment_delay_interest_rate' => 12.50,
            'secondment_advance_annual_payment' => '1',
            'member_rate_under_20' => 4.00,
            'member_rate_20_40' => 5.00,
            'member_rate_40_50' => 6.00,
            'member_rate_50_plus' => 7.00,
            'mass_exit_threshold_percentage' => 20.00,
            'max_admin_expenses_percentage' => 3.00,
            'petty_cash_limit' => 500.00,
            'cash_disbursement_limit' => 100.00,
            'membership_fee_base_months' => 0.50,
            'is_active' => '1',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $study->refresh();
        $this->assertEquals('لائحة 2026 المحدثة', $study->study_name);
        $this->assertEquals(80.00, $study->max_loan_percentage_of_contributions);
    }

    public function test_can_delete_actuarial_study(): void
    {
        $user = $this->createSuperAdmin();
        $study = ActuarialStudy::where('study_number', 1)->first();

        $response = $this->actingAs($user)->delete(route('actuarial_studies.destroy', $study->id));

        $response->assertRedirect(route('actuarial_studies.index'));
        $response->assertSessionHas('success');
        $this->assertDatabaseMissing('actuarial_studies', ['id' => $study->id]);
    }

    public function test_unauthorized_user_cannot_access_or_modify_actuarial_studies(): void
    {
        $unprivileged = User::factory()->create();
        $study = ActuarialStudy::first();

        $this->actingAs($unprivileged)->get(route('actuarial_studies.index'))->assertForbidden();
        $this->actingAs($unprivileged)->get(route('actuarial_studies.show', $study->id))->assertForbidden();
        $this->actingAs($unprivileged)->post(route('actuarial_studies.store'), [
            'study_number' => 999,
            'study_name' => 'اختبار غير مصرح',
        ])->assertForbidden();
        $this->actingAs($unprivileged)->put(route('actuarial_studies.update', $study->id), [
            'study_name' => 'تعديل غير مصرح',
        ])->assertForbidden();
        $this->actingAs($unprivileged)->delete(route('actuarial_studies.destroy', $study->id))->assertForbidden();
    }

    /**
     * التحقق من SET-03: اشتراط أن يكون تاريخ الانتهاء لاحقاً أو مساوياً لتاريخ البدء
     */
    public function test_effective_to_before_effective_from_fails_validation_on_update_and_store(): void
    {
        $user = $this->createSuperAdmin();
        $study = ActuarialStudy::where('study_number', 14)->first();

        // 1. فحص التحديث
        $responseUpdate = $this->actingAs($user)->putJson(route('actuarial_studies.update', $study->id), [
            'study_name' => 'لائحة بتواريخ معكوسة',
            'effective_from' => '2026-01-01',
            'effective_to' => '2025-12-31', // قبل تاريخ البدء
            'actual_service_factor' => 1.50,
            'credited_service_factor' => 0.20,
            'salary_type' => 'functional',
            'resignation_refund_type' => 'contributions_percentage',
            'resignation_refund_percentage' => 80.00,
        ]);

        $responseUpdate->assertStatus(422);
        $responseUpdate->assertJsonValidationErrors(['effective_to']);

        // 2. فحص الإنشاء
        $responseStore = $this->actingAs($user)->postJson(route('actuarial_studies.store'), [
            'study_number' => 99,
            'study_name' => 'لائحة جديدة بتواريخ معكوسة',
            'effective_from' => '2030-01-01',
            'effective_to' => '2029-12-31',
            'actual_service_factor' => 1.50,
            'credited_service_factor' => 0.20,
            'salary_type' => 'functional',
            'resignation_refund_type' => 'contributions_percentage',
            'resignation_refund_percentage' => 80.00,
        ]);

        $responseStore->assertStatus(422);
        $responseStore->assertJsonValidationErrors(['effective_to']);
    }

    /**
     * التحقق من SET-03: التفعيل التلقائي للدراسة الاكتوارية افتراضياً (is_active = true)
     */
    public function test_creating_actuarial_study_sets_is_active_to_true_by_default(): void
    {
        $user = $this->createSuperAdmin();

        // إغلاق سريان الدراسة رقم 14 لمنع التداخل مع الدراسة الجديدة
        ActuarialStudy::where('study_number', 14)->update(['effective_to' => '2034-12-31']);

        $response = $this->actingAs($user)->post(route('actuarial_studies.store'), [
            'study_number' => 88,
            'study_name' => 'دراسة اختبار التفعيل الافتراضي',
            'effective_from' => '2035-01-01',
            'effective_to' => '2035-12-31',
            'actual_service_factor' => 1.50,
            'credited_service_factor' => 0.20,
            'salary_type' => 'functional',
            'resignation_refund_type' => 'contributions_percentage',
            'resignation_refund_percentage' => 80.00,
            // عدم إرسال is_active لاختبار القيمة الافتراضية
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();
        $newStudy = ActuarialStudy::where('study_number', 88)->first();
        $this->assertNotNull($newStudy);
        $this->assertTrue((bool) $newStudy->is_active);
    }

    /**
     * التحقق من SET-03: توافق متحكم الإعدادات (SettingController) مع نفس الطلب الموحد
     */
    public function test_setting_controller_actuarial_study_methods_use_unified_request(): void
    {
        $user = $this->createSuperAdmin();
        $this->actingAs($user);

        $controller = new \App\Http\Controllers\SettingController();
        ActuarialStudy::where('study_number', 14)->update(['effective_to' => '2034-12-31']);

        $request = \App\Http\Requests\ActuarialStudyRequest::create('/settings/actuarial-studies', 'POST', [
            'study_number' => 77,
            'study_name' => 'دراسة تجريبية من متحكم الإعدادات',
            'effective_from' => '2035-01-01',
            'effective_to' => '2035-12-31',
            'actual_service_factor' => 1.50,
            'credited_service_factor' => 0.20,
            'salary_type' => 'functional',
            'resignation_refund_type' => 'contributions_percentage',
            'resignation_refund_percentage' => 80.00,
        ]);
        $request->setContainer(app());
        $request->setUserResolver(fn () => $user);
        $request->validateResolved();

        $controller->storeActuarialStudy($request);

        $study77 = ActuarialStudy::where('study_number', 77)->first();
        $this->assertNotNull($study77);
        $this->assertTrue((bool) $study77->is_active);
    }

    /**
     * التحقق من SET-05: رمي استثناء صريح OverlappingActuarialStudiesException عند تداخل دراستين نشطتين
     */
    public function test_overlapping_active_studies_throws_exception_in_actuarial_study_as_of(): void
    {
        // إنشاء دراستين نشطتين متداخلتين في نفس الفترة
        ActuarialStudy::create([
            'study_number' => 201,
            'study_name' => 'دراسة نشطة أ',
            'effective_from' => '2040-01-01',
            'effective_to' => '2045-12-31',
            'actual_service_factor' => 1.5,
            'credited_service_factor' => 0.2,
            'salary_type' => 'functional',
            'resignation_refund_type' => 'contributions_percentage',
            'resignation_refund_percentage' => 80.0,
            'is_active' => true,
        ]);

        ActuarialStudy::create([
            'study_number' => 202,
            'study_name' => 'دراسة نشطة ب متداخلة',
            'effective_from' => '2042-01-01',
            'effective_to' => '2046-12-31',
            'actual_service_factor' => 1.5,
            'credited_service_factor' => 0.2,
            'salary_type' => 'functional',
            'resignation_refund_type' => 'contributions_percentage',
            'resignation_refund_percentage' => 80.0,
            'is_active' => true,
        ]);

        $fundConfig = app(\App\Services\FundConfigService::class);

        $this->expectException(\App\Exceptions\OverlappingActuarialStudiesException::class);
        $this->expectExceptionMessage('يوجد تداخل غير قانوني بين دراستين اكتواريتين نشطتين');

        // استعلام التاريخ المتداخل يرمي استثناء بدلاً من الاختيار الصامت
        $fundConfig->actuarialStudyAsOf('2043-06-01');
    }

    /**
     * التحقق من SET-05: توحيد مصدر استرجاع الدراسة الحالية عبر ActuarialStudy::current()
     */
    public function test_current_actuarial_study_is_unified(): void
    {
        $currentStudy = ActuarialStudy::current();
        $this->assertNotNull($currentStudy);
        $this->assertSame(14, $currentStudy->study_number);
        $this->assertTrue((bool) $currentStudy->is_active);
    }

    /**
     * التحقق من SET-08: مسودة الدراسة (Draft) لا تؤثر على الحسابات الاكتوارية
     */
    public function test_draft_actuarial_study_is_not_picked_by_actuarial_study_as_of(): void
    {
        // إغلاق سريان الدراسة رقم 14
        ActuarialStudy::where('study_number', 14)->update(['effective_to' => '2030-12-31']);

        // إنشاء دراسة بحالة مسودة (draft) لعام 2031
        $draft = ActuarialStudy::create([
            'study_number' => 888,
            'study_name' => 'مسودة دراسة اكتوارية مستقبلية',
            'effective_from' => '2031-01-01',
            'effective_to' => null,
            'actual_service_factor' => 2.0,
            'credited_service_factor' => 0.5,
            'salary_type' => 'functional',
            'resignation_refund_type' => 'contributions_percentage',
            'resignation_refund_percentage' => 85.0,
            'status' => 'draft',
            'is_active' => false,
        ]);

        $fundConfig = app(\App\Services\FundConfigService::class);
        $resolution = $fundConfig->actuarialStudyResolutionAsOf('2031-06-01');
        $studyAsOf2031 = $resolution['study'];

        // المسودة لا تُلتقط أبداً؛ تُعاد آخر دراسة معتمدة (#14) كسارية
        $this->assertNotNull($studyAsOf2031);
        $this->assertNotEquals(888, $studyAsOf2031->study_number);
        $this->assertEquals(14, $studyAsOf2031->study_number);
        $this->assertSame('last_effective', $resolution['basis']);
    }

    /**
     * P0-2a: فجوة واقعية (2025-07-30 → 2026-10-25) — تُعاد آخر دراسة معتمدة (#13) كسارية.
     */
    public function test_gap_between_studies_returns_last_approved_study_as_effective(): void
    {
        // مطابقة تواريخ الإنتاج: #13 تنتهي 2025-07-29 و#14 تبدأ 2026-10-26
        ActuarialStudy::where('study_number', 14)->update(['effective_from' => '2026-10-26']);

        $fundConfig = app(\App\Services\FundConfigService::class);

        $resolution = $fundConfig->actuarialStudyResolutionAsOf('2026-06-09');

        $this->assertSame('last_effective', $resolution['basis']);
        $this->assertNotNull($resolution['study']);
        $this->assertSame(13, $resolution['study']->study_number);
        $this->assertSame(13, $fundConfig->actuarialStudyAsOf('2026-06-09')?->study_number);

        // بعد بدء #14: اختيار مطابق
        $after = $fundConfig->actuarialStudyResolutionAsOf('2026-10-27');
        $this->assertSame('exact', $after['basis']);
        $this->assertSame(14, $after['study']->study_number);

        // قبل أول دراسة: لا دراسة
        $before = $fundConfig->actuarialStudyResolutionAsOf('1990-01-01');
        $this->assertSame('none', $before['basis']);
        $this->assertNull($before['study']);
    }

    /**
     * التحقق من SET-08: دورة الاعتماد وتطبيق الفصل بين المهام (Maker-Checker)
     */
    public function test_maker_checker_enforced_on_actuarial_study_approval(): void
    {
        $perm = \App\Models\Permission::firstOrCreate(
            ['name' => 'settings.studies.manage'],
            ['display_name' => 'إدارة الدراسات الاكتوارية', 'group' => 'settings']
        );
        $role = \App\Models\Role::firstOrCreate(['name' => 'studies_manager', 'display_name' => 'مدير الدراسات']);
        $role->permissions()->syncWithoutDetaching([$perm->id]);

        // مستخدم منشئ (Maker)
        $maker = User::factory()->create();
        $maker->roles()->syncWithoutDetaching([$role->id]);

        // مستخدم معتمد (Checker)
        $checker = User::factory()->create();
        $checker->roles()->syncWithoutDetaching([$role->id]);

        // إغلاق سريان دراسة 14
        ActuarialStudy::where('study_number', 14)->update(['effective_to' => '2030-12-31']);

        // إنشاء مسودة بواسطة maker
        $draft = ActuarialStudy::create([
            'study_number' => 777,
            'study_name' => 'مسودة دراسة للمراجعة والاعتماد',
            'effective_from' => '2031-01-01',
            'effective_to' => null,
            'actual_service_factor' => 1.8,
            'credited_service_factor' => 0.3,
            'salary_type' => 'functional',
            'resignation_refund_type' => 'contributions_percentage',
            'resignation_refund_percentage' => 85.0,
            'status' => 'draft',
            'is_active' => false,
            'created_by' => $maker->id,
        ]);

        // 1. محاولة المنشئ اعتماد مسودته بنفسه يجب أن تفشل (Maker-Checker violation)
        $responseFail = $this->actingAs($maker)->post(route('actuarial_studies.approve', $draft->id));
        $responseFail->assertSessionHas('error');
        $draft->refresh();
        $this->assertEquals('draft', $draft->status);
        $this->assertNull($draft->approved_by);

        // 2. اعتماد المسودة بواسطة Checker آخر ينجح وينشر الدراسة
        $responseSuccess = $this->actingAs($checker)->post(route('actuarial_studies.approve', $draft->id), [
            'legal_reference' => 'قرار مجلس الإدارة رقم 5 لسنة 2031',
        ]);
        $responseSuccess->assertSessionHas('success');

        $draft->refresh();
        $this->assertEquals('published', $draft->status);
        $this->assertTrue((bool) $draft->is_active);
        $this->assertEquals($checker->id, $draft->approved_by);
        $this->assertNotNull($draft->approved_at);

        // 3. أصبحت الدراسة فعالة وتلتقطها دالة الحسابات
        $fundConfig = app(\App\Services\FundConfigService::class);
        $activeAsOf = $fundConfig->actuarialStudyAsOf('2031-06-01');
        $this->assertNotNull($activeAsOf);
        $this->assertEquals(777, $activeAsOf->study_number);
    }

    /**
     * التحقق من SET-09: عدم وسم أي دراسة غير نشطة (is_active=false) كـ "لائحة حالية"
     */
    public function test_inactive_study_without_effective_to_is_not_labeled_as_current(): void
    {
        $user = $this->createSuperAdmin();

        // تعطيل الدراسة 14
        $study14 = ActuarialStudy::where('study_number', 14)->first();
        $study14->update(['is_active' => false]);

        $response = $this->actingAs($user)->get(route('actuarial_studies.show', $study14->id));
        $response->assertOk();
        $response->assertDontSee('● اللائحة الحالية المعتمدة');
    }

    /**
     * التحقق من إتاحة تعديل الدراسات الاكتوارية السابقة (الدراسات 1 إلى 13) دون المساس باللائحة السارية حالياً
     */
    public function test_can_update_previous_historical_actuarial_study_without_affecting_current_bylaw(): void
    {
        $user = $this->createSuperAdmin();
        $study1 = ActuarialStudy::where('study_number', 1)->first();
        $study14 = ActuarialStudy::where('study_number', 14)->first();

        $originalStudy14Months = $study14->min_death_disability_months;
        $originalStudy14Factor = $study14->actual_service_factor;

        // تعديل الدراسة التاريخية رقم 1 (1994)
        $response = $this->actingAs($user)->put(route('actuarial_studies.update', $study1->id), [
            'study_name' => 'دراسة 1994 التأسيسية المعدلة',
            'effective_from' => $study1->effective_from->format('Y-m-d'),
            'effective_to' => $study1->effective_to->format('Y-m-d'),
            'actual_service_factor' => 1.75, // تعديل المعامل التاريخي
            'credited_service_factor' => 0.25,
            'salary_type' => 'basic',
            'resignation_refund_type' => 'contributions_percentage',
            'resignation_refund_percentage' => 70.00,
            'min_death_disability_months' => 15, // تعديل الحد الأدنى التاريخي
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        // التأكد من تحديث الدراسة 1
        $study1->refresh();
        $this->assertEquals('دراسة 1994 التأسيسية المعدلة', $study1->study_name);
        $this->assertEquals(1.75, $study1->actual_service_factor);
        $this->assertEquals(15, $study1->min_death_disability_months);

        // التأكد التام من عدم المساس بالدراسة الحالية 14 أو الكتابة فوقها
        $study14->refresh();
        $this->assertEquals($originalStudy14Months, $study14->min_death_disability_months);
        $this->assertEquals($originalStudy14Factor, $study14->actual_service_factor);

        // التأكد من أن جلب الدراسة التاريخية في 1995 يعطي القيم المعدلة الجديدة
        $fundConfig = app(\App\Services\FundConfigService::class);
        $historicalStudy = $fundConfig->actuarialStudyAsOf('1995-06-01');
        $this->assertNotNull($historicalStudy);
        $this->assertEquals(1, $historicalStudy->study_number);
        $this->assertEquals(1.75, $historicalStudy->actual_service_factor);
        $this->assertEquals(15, $historicalStudy->min_death_disability_months);
    }

    /**
     * التحقق من أن صفحة الدراسة الاكتوارية تبدأ مقفولة في وضع العرض (Locked Mode) افتراضياً
     */
    public function test_study_dossier_renders_in_locked_mode_by_default(): void
    {
        $user = $this->createSuperAdmin();
        $study = ActuarialStudy::where('study_number', 14)->first();

        $response = $this->actingAs($user)->get(route('actuarial_studies.show', $study->id));

        $response->assertOk();
        $response->assertSee('study-locked-mode');
        $response->assertSee('وضع العرض (محمي)');
        $response->assertSee('إلغاء القفل (تعديل الدراسة)');
        $response->assertSee('البيانات مقفولة في وضع العرض لحمايتها من التعديل العرضي');
    }
}
