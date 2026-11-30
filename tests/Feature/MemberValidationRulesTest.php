<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Entity;
use App\Models\JobTitle;
use App\Models\Member;
use App\Models\MemberCareerMovement;
use App\Models\Role;
use App\Models\Section;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MemberValidationRulesTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->admin = User::factory()->create();
        $superAdminRole = Role::firstOrCreate(['name' => 'super_admin'], ['display_name' => 'مدير النظام']);
        $this->admin->roles()->attach($superAdminRole->id);
    }

    public function test_member_cannot_join_fund_before_hiring_date(): void
    {
        // محاولة إدخال تاريخ اشتراك يسبق تاريخ التعيين (الكارثة التي أشار إليها المستخدم)
        $payload = [
            'national_id' => '29505051234567',
            'name' => 'محمد أحمد إبراهيم',
            'basic_salary' => 3500.00,
            'hiring_date' => '2026-10-29', // تعيين في 2026
            'join_date' => '2015-01-01',   // اشتراك في 2015 (قبل التعيين بـ 11 سنة!)
        ];

        $response = $this->actingAs($this->admin)->post(route('members.store'), $payload);

        $response->assertSessionHasErrors(['join_date']);
        $this->assertDatabaseMissing('members', [
            'national_id' => '29505051234567',
        ]);
    }

    public function test_member_cannot_be_hired_before_birth_date(): void
    {
        // الرقم القومي: 2950505... يعني مواليد 1995/05/05
        $payload = [
            'national_id' => '29505051234567',
            'name' => 'محمد أحمد إبراهيم',
            'basic_salary' => 3500.00,
            'hiring_date' => '1990-01-01', // تعيين قبل الميلاد بـ 5 سنوات!
            'join_date' => '1995-06-01',
        ];

        $response = $this->actingAs($this->admin)->post(route('members.store'), $payload);

        $response->assertSessionHasErrors(['hiring_date']);
        $this->assertDatabaseMissing('members', [
            'national_id' => '29505051234567',
        ]);
    }

    public function test_member_cannot_join_before_fund_inception_1994(): void
    {
        $payload = [
            'national_id' => '27001011234567',
            'name' => 'سيد محمود علي',
            'basic_salary' => 4000.00,
            'hiring_date' => '1990-01-01',
            'join_date' => '1993-01-01', // الصندوق أُنشئ بقرار 548 لسنة 1994 في 1994/06/01
        ];

        $response = $this->actingAs($this->admin)->post(route('members.store'), $payload);

        $response->assertSessionHasErrors(['join_date']);
        $this->assertDatabaseMissing('members', [
            'national_id' => '27001011234567',
        ]);
    }

    public function test_member_created_with_valid_dates_and_organization_links(): void
    {
        $entity = Entity::create(['name' => 'الهيئة العامة للطرق والكباري', 'type' => 'internal']);
        $department = Department::create(['name' => 'الإدارة المركزية للشئون المالية', 'entity_id' => $entity->id]);
        $section = Section::create(['name' => 'قسم الحسابات']);
        $jobTitle = JobTitle::create(['name' => 'محاسب أول']);

        $payload = [
            'national_id' => '29505051234567',
            'name' => 'أحمد سمير فهمي',
            'basic_salary' => 4500.00,
            'hiring_date' => '2018-03-01',
            'join_date' => '2018-05-01', // بعد التعيين بشهرين
            'entity_id' => $entity->id,
            'department_id' => $department->id,
            'section_id' => $section->id,
            'job_title_id' => $jobTitle->id,
        ];

        $response = $this->actingAs($this->admin)->post(route('members.store'), $payload);

        $response->assertRedirect(route('members.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('members', [
            'national_id' => '29505051234567',
            'name' => 'أحمد سمير فهمي',
            'entity_id' => $entity->id,
            'department_id' => $department->id,
            'section_id' => $section->id,
            'job_title_id' => $jobTitle->id,
            'organization' => 'الهيئة العامة للطرق والكباري',
            'department' => 'الإدارة المركزية للشئون المالية',
            'job_title' => 'محاسب أول',
        ]);
    }

    public function test_member_update_validates_dates_and_org_links(): void
    {
        $entity = Entity::create(['name' => 'وزارة النقل', 'type' => 'external']);
        $jobTitle = JobTitle::create(['name' => 'مهندس استشاري']);

        $member = Member::create([
            'national_id' => '29001011234567',
            'name' => 'عضو تجريبي للتحديث',
            'basic_salary' => 5000.00,
            'hiring_date' => '2015-01-01',
            'join_date' => '2015-06-01',
        ]);

        // محاولة تعديل تاريخ الاشتراك ليسبق التعيين
        $invalidPayload = [
            'national_id' => '29001011234567',
            'name' => 'عضو تجريبي للتحديث',
            'hiring_date' => '2020-01-01',
            'join_date' => '2015-01-01', // قبل 2020
        ];

        $responseInvalid = $this->actingAs($this->admin)->put(route('members.update', $member->id), $invalidPayload);
        $responseInvalid->assertSessionHasErrors(['join_date']);

        // تعديل سليم بالربط مع الكيانات المعتمدة
        $validPayload = [
            'national_id' => '29001011234567',
            'name' => 'عضو تجريبي بعد التعديل',
            'hiring_date' => '2015-01-01',
            'join_date' => '2016-01-01',
            'entity_id' => $entity->id,
            'job_title_id' => $jobTitle->id,
        ];

        $responseValid = $this->actingAs($this->admin)->put(route('members.update', $member->id), $validPayload);
        $responseValid->assertRedirect(route('members.index'));

        $member->refresh();
        $this->assertEquals($entity->id, $member->entity_id);
        $this->assertEquals($jobTitle->id, $member->job_title_id);
        $this->assertEquals('وزارة النقل', $member->organization);
        $this->assertEquals('مهندس استشاري', $member->job_title);
    }

    public function test_member_cannot_be_seconded_to_internal_entity_on_create(): void
    {
        $internalEntity = Entity::create(['name' => 'إدارة الكباري والأنفاق', 'type' => 'internal']);

        $payload = [
            'national_id' => '29505051234567',
            'name' => 'طارق كمال سالم',
            'basic_salary' => 6000.00,
            'hiring_date' => '2016-01-01',
            'join_date' => '2016-01-01',
            'entity_id' => $internalEntity->id,
            'is_seconded' => 1, // تضارب: محاولة تسجيله كمنتدب/معار مع جهة داخلية
        ];

        $response = $this->actingAs($this->admin)->post(route('members.store'), $payload);

        $response->assertSessionHasErrors(['entity_id']);
        $this->assertDatabaseMissing('members', [
            'national_id' => '29505051234567',
        ]);
    }

    public function test_member_cannot_be_seconded_to_internal_entity_on_update(): void
    {
        $internalEntity = Entity::create(['name' => 'قطاع الطرق الإقليمية', 'type' => 'internal']);

        $member = Member::create([
            'national_id' => '29202021234567',
            'name' => 'خالد محمود رفعت',
            'basic_salary' => 5500.00,
            'hiring_date' => '2015-01-01',
            'join_date' => '2015-05-01',
            'is_seconded' => false,
            'entity_id' => $internalEntity->id,
        ]);

        $updatePayload = [
            'national_id' => '29202021234567',
            'name' => 'خالد محمود رفعت',
            'hiring_date' => '2015-01-01',
            'join_date' => '2015-05-01',
            'entity_id' => $internalEntity->id,
            'is_seconded' => 1, // تضارب: محاولة تفعيل الندب مع جهة داخلية
        ];

        $response = $this->actingAs($this->admin)->put(route('members.update', $member->id), $updatePayload);

        $response->assertSessionHasErrors(['entity_id']);
        $member->refresh();
        $this->assertFalse((bool) $member->is_seconded);
    }

    public function test_member_seconded_to_external_entity_creates_career_movement_record(): void
    {
        $internalEntity = Entity::create(['name' => 'الهيئة العامة للطرق والكباري', 'type' => 'internal']);
        $externalEntity = Entity::create(['name' => 'وزارة الإسكان والمجتمعات العمرانية', 'type' => 'external']);

        $member = Member::create([
            'national_id' => '29101011234567',
            'name' => 'سليمان عبد الله حماد',
            'basic_salary' => 7000.00,
            'hiring_date' => '2014-01-01',
            'join_date' => '2014-06-01',
            'is_seconded' => false,
            'entity_id' => $internalEntity->id,
        ]);

        $updatePayload = [
            'national_id' => '29101011234567',
            'name' => 'سليمان عبد الله حماد',
            'hiring_date' => '2014-01-01',
            'join_date' => '2014-06-01',
            'entity_id' => $externalEntity->id,
            'is_seconded' => 1,
            'secondment_type' => 'secondment',
            'secondment_start_date' => '2026-06-01',
            'secondment_notes' => 'قرار وزاري رقم 123 لسنة 2026 بالإعارة',
        ];

        $response = $this->actingAs($this->admin)->put(route('members.update', $member->id), $updatePayload);
        $response->assertRedirect(route('members.index'));

        $member->refresh();
        $this->assertTrue((bool) $member->is_seconded);
        $this->assertEquals($externalEntity->id, $member->entity_id);

        // التأكد من إنشاء السجل التاريخي للحركة تلقائياً
        $movement = MemberCareerMovement::where('member_id', $member->id)->first();
        $this->assertNotNull($movement);
        $this->assertEquals('secondment', $movement->movement_type);
        $this->assertEquals($externalEntity->id, $movement->to_entity_id);
        $this->assertEquals('2026-06-01', $movement->start_date->format('Y-m-d'));
        $this->assertEquals('full_share', $movement->financial_impact_type);
        $this->assertGreaterThan(0, (float) $movement->contribution_percentage);
    }

    public function test_ending_secondment_creates_secondment_end_career_movement_record(): void
    {
        $externalEntity = Entity::create(['name' => 'الهيئة القومية للأنفاق', 'type' => 'external']);
        $internalEntity = Entity::create(['name' => 'الإدارة العامة لصيانة الكباري', 'type' => 'internal']);

        $member = Member::create([
            'national_id' => '29101011234567',
            'name' => 'عادل فوزي مرزوق',
            'basic_salary' => 8000.00,
            'hiring_date' => '2010-01-01',
            'join_date' => '2010-01-01',
            'is_seconded' => true,
            'entity_id' => $externalEntity->id,
        ]);

        // حركة ندب مفتوحة
        $activeMovement = MemberCareerMovement::create([
            'member_id' => $member->id,
            'movement_type' => 'secondment',
            'start_date' => '2024-01-01',
            'to_entity_id' => $externalEntity->id,
            'contribution_percentage' => 18.0,
            'financial_impact_type' => 'full_share',
            'created_by' => $this->admin->id,
        ]);

        // إلغاء الندب والعودة لجهة داخلية
        $updatePayload = [
            'national_id' => '29101011234567',
            'name' => 'عادل فوزي مرزوق',
            'hiring_date' => '2010-01-01',
            'join_date' => '2010-01-01',
            'entity_id' => $internalEntity->id,
            'is_seconded' => 0, // إلغاء الندب
            'secondment_end_date' => '2026-10-01',
        ];

        $response = $this->actingAs($this->admin)->put(route('members.update', $member->id), $updatePayload);
        $response->assertRedirect(route('members.index'));

        $member->refresh();
        $this->assertFalse((bool) $member->is_seconded);
        $this->assertEquals($internalEntity->id, $member->entity_id);

        // التأكد من إغلاق الحركة السابقة
        $activeMovement->refresh();
        $this->assertEquals('2026-10-01', $activeMovement->end_date->format('Y-m-d'));

        // التأكد من إنشاء حركة إنهاء الندب
        $endMovement = MemberCareerMovement::where('member_id', $member->id)
            ->where('movement_type', 'secondment_end')
            ->first();
        $this->assertNotNull($endMovement);
        $this->assertEquals('normal_member_share', $endMovement->financial_impact_type);
        $this->assertEquals($internalEntity->id, $endMovement->to_entity_id);
    }

    public function test_member_can_join_fund_with_future_date_and_sync_after_payment(): void
    {
        \App\Models\Account::firstOrCreate(['code' => '1101'], ['name' => 'البنك الأهلي', 'type' => 'asset', 'is_active' => true]);
        \App\Models\Account::firstOrCreate(['code' => '4101'], ['name' => 'إيرادات الاشتراكات', 'type' => 'revenue', 'is_active' => true]);
        \App\Models\FinancialPeriod::firstOrCreate(
            ['year' => (int) date('Y')],
            ['starts_at' => date('Y').'-01-01', 'ends_at' => date('Y').'-12-31', 'status' => 'open']
        );

        $futureJoinDate = now()->addMonths(2)->format('Y-m-d'); // تاريخ مستقبلي مسموح به لتقديم الطلب

        $payload = [
            'national_id' => '29505051234567',
            'name' => 'عضو بتاريخ اشتراك مستقبلي',
            'basic_salary' => 5000.00,
            'hiring_date' => '2026-01-01',
            'join_date' => $futureJoinDate, // تاريخ مستقبلي
        ];

        $response = $this->actingAs($this->admin)->post(route('members.store'), $payload);
        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('members.index'));

        $member = Member::where('national_id', '29505051234567')->first();
        $this->assertNotNull($member);
        $this->assertEquals($futureJoinDate, $member->join_date->format('Y-m-d'));

        // الآن سداد رسوم الانضمام وتحديث تاريخ الاشتراك ليطابق تاريخ السداد الفعلي
        $actualPaymentDate = now()->format('Y-m-d');
        $payPayload = [
            'amount' => 500.00,
            'payment_date' => $actualPaymentDate,
            'receipt_number' => 'REC-FUTURE-SYNC-1',
            'bank_name' => 'الخزينة الرئيسية',
            'sync_join_date' => '1',
            'notes' => 'سداد وتحديث تاريخ الانضمام ليطابق السداد الفعلي',
        ];

        $payResponse = $this->actingAs($this->admin)->post(route('members.pay_joining_fee', $member->id), $payPayload);
        $payResponse->assertSessionHasNoErrors();

        $member->refresh();
        $this->assertEquals($actualPaymentDate, $member->join_date->format('Y-m-d'));
    }

    public function test_member_cannot_join_fund_after_retirement_date(): void
    {
        // رقم قومي لمولود 1960 (تقاعد 2020)
        $payload = [
            'national_id' => '26001011234567',
            'name' => 'عضو بتاريخ بعد التقاعد',
            'basic_salary' => 5000.00,
            'hiring_date' => '1990-01-01',
            'join_date' => '2025-01-01', // بعد تاريخ التقاعد 2020
        ];

        $response = $this->actingAs($this->admin)->post(route('members.store'), $payload);
        $response->assertSessionHasErrors(['join_date']);
        $this->assertDatabaseMissing('members', [
            'national_id' => '26001011234567',
        ]);
    }

    public function test_member_cannot_have_future_hiring_date(): void
    {
        $futureHiringDate = now()->addDays(5)->format('Y-m-d');

        $payload = [
            'national_id' => '29505051234567',
            'name' => 'عضو بتاريخ تعيين مستقبلي',
            'basic_salary' => 5000.00,
            'hiring_date' => $futureHiringDate,
            'join_date' => $futureHiringDate,
        ];

        $response = $this->actingAs($this->admin)->post(route('members.store'), $payload);
        $response->assertSessionHasErrors(['hiring_date']);
        $this->assertDatabaseMissing('members', [
            'national_id' => '29505051234567',
        ]);
    }

    public function test_member_joining_fee_can_be_paid_via_pay_joining_fee_route(): void
    {
        \App\Models\Account::firstOrCreate(['code' => '1101'], ['name' => 'البنك الأهلي', 'type' => 'asset', 'is_active' => true]);
        \App\Models\Account::firstOrCreate(['code' => '4101'], ['name' => 'إيرادات الاشتراكات', 'type' => 'revenue', 'is_active' => true]);
        \App\Models\FinancialPeriod::firstOrCreate(
            ['year' => (int) date('Y')],
            ['starts_at' => date('Y').'-01-01', 'ends_at' => date('Y').'-12-31', 'status' => 'open']
        );

        $member = Member::create([
            'national_id' => '29505051234567',
            'name' => 'حمزة هيثم محمد',
            'basic_salary' => 1150.00,
            'hiring_date' => '2026-10-29',
            'join_date' => '2026-10-29',
            'birth_date' => '1999-01-01',
            'retirement_date' => '2059-01-01',
            'is_seconded' => false,
        ]);

        $paymentPayload = [
            'amount' => 1200.00,
            'payment_date' => now()->format('Y-m-d'),
            'receipt_number' => 'REC-2026-5555',
            'bank_name' => 'الخزينة الرئيسية',
            'notes' => 'سداد رسوم الانضمام لأول مرة',
        ];

        $response = $this->actingAs($this->admin)->post(route('members.pay_joining_fee', $member->id), $paymentPayload);
        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        // التأكد من إنشاء المطالبة، الإيصال، سند القبض، وقيد اليومية
        $claim = \App\Models\MembershipClaim::where('national_id', $member->national_id)->first();
        $this->assertNotNull($claim);
        $this->assertGreaterThan(0, $claim->paid_amount);

        $voucher = \App\Models\Voucher::where('member_id', $member->id)->first();
        $this->assertNotNull($voucher);
        $this->assertEquals(1200.00, (float) $voucher->amount);
        $this->assertEquals('receipt', $voucher->type);
    }

    /**
     * اختبار حساب المدة المتبقية للتقاعد وعرضها في بيان العضو
     */
    public function test_member_remaining_years_to_retirement_is_calculated_correctly_and_displayed_in_statement(): void
    {
        // عضو عمره 42 سنة (متبقي 18 سنة على سن الستين)
        $member = Member::create([
            'national_id' => '28408190100973',
            'name' => 'عضو تجريبي لاختبار المدة المتبقية',
            'birth_date' => now()->subYears(42)->format('Y-m-d'),
            'hiring_date' => '2013-05-08',
            'join_date' => '2015-05-31',
            'basic_salary' => 3000.00,
        ]);

        $this->assertEquals(42, $member->age);
        $this->assertEquals(18, $member->remaining_years_to_retirement);

        // عضو متقاعد بلغ سن 62
        $retiredMember = Member::create([
            'national_id' => '26201011234567',
            'name' => 'عضو متقاعد',
            'birth_date' => now()->subYears(62)->format('Y-m-d'),
            'hiring_date' => '1985-01-01',
            'join_date' => '1994-06-01',
            'basic_salary' => 5000.00,
        ]);
        $this->assertEquals(0, $retiredMember->remaining_years_to_retirement);

        // التحقق من ظهور الرقم في كشف الحساب
        $response = $this->actingAs($this->admin)->get(route('members.statement', $member->id));
        $response->assertOk();
        $response->assertSee('18 سنة', false);
        $response->assertSee('باقٍ: 18 س', false);
    }
}
