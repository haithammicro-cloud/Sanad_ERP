<?php

namespace Tests\Feature;

use App\Models\Bank;
use App\Models\Check;
use App\Models\Checkbook;
use App\Models\MeetingMinute;
use App\Models\Member;
use App\Models\MonthlyClosing;
use App\Models\Role;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RoadmapExtensionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // User for authentication
        $this->user = User::factory()->create();
        $role = Role::firstOrCreate(['name' => 'super_admin'], ['display_name' => 'مدير النظام']);
        $this->user->roles()->syncWithoutDetaching([$role->id]);
        $this->actingAs($this->user);
    }

    public function test_board_meeting_minute_calculates_quorum_and_prints(): void
    {
        // 0. Check index and create pages render successfully
        $this->get(route('meeting-minutes.index'))->assertOk();
        $this->get(route('meeting-minutes.create', ['type' => 'board']))->assertOk();
        $this->get(route('meeting-minutes.create', ['type' => 'general_assembly']))->assertOk();

        // 1. Board meeting with 5 attendees out of 7 (absolute majority > 3.5 -> quorum met)
        $response = $this->post(route('meeting-minutes.store'), [
            'meeting_type' => 'board',
            'session_number' => 'الجلسة رقم (1) لسنة 2026',
            'meeting_date' => '2026-10-01',
            'location' => 'مقر الصندوق الرئيسي',
            'total_members_count' => 7,
            'attendees_count' => 5,
            'decisions' => 'الموافقة على مذكرات صرف الميزة التأمينية واعتماد القروض.',
            'recommendations' => 'متابعة التحصيل الدوري للأقساط.',
            'status' => 'approved',
        ]);

        $minute = MeetingMinute::first();
        $this->assertNotNull($minute);
        $this->assertTrue((bool) $minute->quorum_met);
        $this->assertEquals(71.4, $minute->attendance_rate);
        $response->assertRedirect(route('meeting-minutes.show', $minute->id));

        // 2. View show & print pages
        $this->get(route('meeting-minutes.show', $minute->id))->assertOk();
        $this->get(route('meeting-minutes.print', $minute->id))->assertOk();
    }

    public function test_general_assembly_minute_and_second_call_quorum(): void
    {
        // 1. General assembly second call with 50 attendees out of 1000 members
        $response = $this->post(route('meeting-minutes.store'), [
            'meeting_type' => 'general_assembly',
            'session_number' => 'الجمعية العمومية العادية 2026',
            'meeting_date' => '2026-10-02',
            'assembly_nature' => 'ordinary',
            'assembly_call' => 'second_call',
            'total_members_count' => 1000,
            'attendees_count' => 50,
            'decisions' => 'اعتماد الميزانية العمومية والحسابات الختامية.',
            'status' => 'approved',
        ]);

        $minute = MeetingMinute::where('meeting_type', 'general_assembly')->first();
        $this->assertNotNull($minute);
        $this->assertTrue((bool) $minute->quorum_met);
    }

    public function test_monthly_closing_workflow(): void
    {
        // 1. Create open monthly closing for month 9 of 2026
        $closing = MonthlyClosing::create([
            'year' => 2026,
            'month' => 9,
            'starts_at' => '2026-09-01',
            'ends_at' => '2026-09-30',
            'status' => 'open',
        ]);

        $response = $this->post(route('monthly_closings.execute', $closing->id), [
            'closing_notes' => 'تم إقفال شهر سبتمبر 2026 ومطابقة كافة الحسابات.',
        ]);

        $response->assertRedirect();
        $this->assertTrue(MonthlyClosing::isMonthClosed(2026, 9));
        $this->assertTrue(MonthlyClosing::isDateClosed('2026-09-15'));
        $this->assertFalse(MonthlyClosing::isDateClosed('2026-10-01'));

        // 2. Attempting to add voucher in closed month must fail
        $voucherResponse = $this->post(route('vouchers.store'), [
            'type' => 'receipt',
            'amount' => 500,
            'payment_method' => 'cash',
            'voucher_date' => '2026-09-15',
        ]);
        $voucherResponse->assertSessionHasErrors('date');
        $this->assertDatabaseMissing('vouchers', ['amount' => 500]);

        // 3. Print monthly closing dossier report
        $closing->refresh();
        $this->get(route('monthly_closings.print', $closing->id))->assertOk();

        // 4. Reopen the month (بواسطة مدقق مستقل وفق مبدأ Maker-Checker)
        $auditor = \App\Models\User::factory()->create();
        $superRole = \App\Models\Role::firstOrCreate(['name' => 'super_admin'], ['display_name' => 'مدير النظام']);
        $auditor->roles()->attach($superRole->id);
        $this->actingAs($auditor);

        $this->post(route('monthly_closings.reopen', $closing->id), [
            'reopen_reason' => 'إعادة الفتح الاستثنائية للمراجعة',
        ])->assertRedirect();

        $this->assertFalse(MonthlyClosing::isMonthClosed(2026, 9));
    }

    public function test_check_voiding_and_replacement_workflow(): void
    {
        $bank = Bank::create([
            'name' => 'بنك مصر',
            'branch' => 'الفرع الرئيسي',
            'account_type' => 'جاري',
            'account_number' => '123456789',
            'iban' => 'EG123456789012345678901234567',
        ]);

        $checkbook = Checkbook::create([
            'bank_id' => $bank->id,
            'bank_name' => $bank->name,
            'book_number' => 'BK-001',
            'start_check_number' => '101',
            'end_check_number' => '105',
            'total_checks' => 5,
            'status' => 'active',
        ]);

        $check1 = Check::create([
            'bank_id' => $bank->id,
            'checkbook_id' => $checkbook->id,
            'check_number' => '101',
            'status' => 'issued',
            'amount' => 5000,
            'beneficiary_name' => 'محمد أحمد محمود',
            'national_id' => '28001011234567',
        ]);

        $check2 = Check::create([
            'bank_id' => $bank->id,
            'checkbook_id' => $checkbook->id,
            'check_number' => '102',
            'status' => 'available',
        ]);

        // 1. Cancel check 1
        $this->post(route('checks.cancel', $check1->id), [
            'cancellation_reason' => 'خطأ كتابي في اسم المستفيد',
        ])->assertRedirect();

        $check1->refresh();
        $this->assertEquals('cancelled', $check1->status);
        $this->assertEquals('خطأ كتابي في اسم المستفيد', $check1->cancellation_reason);

        // 2. Replace with check 2
        $this->post(route('checks.replace', $check1->id), [
            'replacement_check_id' => $check2->id,
            'cancellation_reason' => 'إعادة إصدار بشيك بديل',
        ])->assertRedirect();

        $check1->refresh();
        $check2->refresh();

        $this->assertEquals($check2->id, $check1->replaced_by_check_id);
        $this->assertEquals($check1->id, $check2->original_check_id);
        $this->assertEquals('issued', $check2->status);
        $this->assertEquals(5000, $check2->amount);
        $this->assertEquals('محمد أحمد محمود', $check2->beneficiary_name);
    }

    public function test_conc_07_check_cancellation_and_replacement_enforces_cashed_and_concurrency_invariants(): void
    {
        $bank = Bank::create([
            'name' => 'بنك الحوكمة للشيكات',
            'account_number' => 'ACC-CHK-07',
            'account_type' => 'جاري',
            'iban' => 'EG123456789012345678901234567',
            'branch' => 'الرئيسي',
        ]);
        $checkbook = Checkbook::create([
            'bank_id' => $bank->id,
            'bank_name' => 'بنك الحوكمة للشيكات',
            'book_number' => 'CB-CONC-07',
            'start_check_number' => '3001',
            'end_check_number' => '3010',
            'total_checks' => 10,
            'status' => 'active',
        ]);

        $cashedCheck = Check::create([
            'bank_id' => $bank->id,
            'checkbook_id' => $checkbook->id,
            'check_number' => '3001',
            'status' => 'cashed',
            'amount' => 12000,
            'beneficiary_name' => 'عضو الشيك المحصل',
            'cashing_date' => '2026-09-01',
        ]);

        $availCheck = Check::create([
            'bank_id' => $bank->id,
            'checkbook_id' => $checkbook->id,
            'check_number' => '3002',
            'status' => 'available',
        ]);

        // 1. محاولة إلغاء شيك محصل (cashed) يجب أن تُرْفَض
        $resCancel = $this->post(route('checks.cancel', $cashedCheck->id), [
            'cancellation_reason' => 'محاولة إلغاء شيك مصروف',
        ]);
        $resCancel->assertSessionHas('error', 'لا يمكن إلغاء شيك تم صرفه وتحصيله فعلياً من البنك.');
        $cashedCheck->refresh();
        $this->assertEquals('cashed', $cashedCheck->status);

        // 2. محاولة استبدال شيك محصل (cashed) بشيك آخر يجب أن تُرْفَض
        $resReplace = $this->post(route('checks.replace', $cashedCheck->id), [
            'replacement_check_id' => $availCheck->id,
            'cancellation_reason' => 'محاولة استبدال شيك مصروف',
        ]);
        $resReplace->assertSessionHas('error', 'لا يمكن استبدال شيك تم صرفه وتحصيله فعلياً من البنك.');
        $cashedCheck->refresh();
        $this->assertEquals('cashed', $cashedCheck->status);
        $this->assertNull($cashedCheck->replaced_by_check_id);
        $availCheck->refresh();
        $this->assertEquals('available', $availCheck->status);

        // 3. شيك تم استبداله مسبقاً لا يمكن استبداله مرة ثانية (منع السباق والتكرار)
        $issuedCheck = Check::create([
            'bank_id' => $bank->id,
            'checkbook_id' => $checkbook->id,
            'check_number' => '3003',
            'status' => 'issued',
            'amount' => 5000,
            'beneficiary_name' => 'عضو الاستبدال',
        ]);
        $secondAvailCheck = Check::create([
            'bank_id' => $bank->id,
            'checkbook_id' => $checkbook->id,
            'check_number' => '3004',
            'status' => 'available',
        ]);

        // الاستبدال الأول ينجح
        $this->post(route('checks.replace', $issuedCheck->id), [
            'replacement_check_id' => $availCheck->id,
            'cancellation_reason' => 'تعديل البيانات',
        ])->assertSessionHas('success');

        $issuedCheck->refresh();
        $this->assertEquals('cancelled', $issuedCheck->status);
        $this->assertEquals($availCheck->id, $issuedCheck->replaced_by_check_id);

        // الاستبدال الثاني المكرر يُرفض
        $resDupReplace = $this->post(route('checks.replace', $issuedCheck->id), [
            'replacement_check_id' => $secondAvailCheck->id,
            'cancellation_reason' => 'محاولة استبدال ثانية مكررة',
        ]);
        $resDupReplace->assertSessionHas('error', 'تم استبدال هذا الشيك مسبقاً بشيك بديل.');
        $secondAvailCheck->refresh();
        $this->assertEquals('available', $secondAvailCheck->status);

        // 4. تتبع الشيك الملغي لا يمكن تعديله
        $resTrackCancel = $this->post(route('checks.tracking', $issuedCheck->id), [
            'cashing_date' => '2026-09-10',
        ]);
        $resTrackCancel->assertSessionHas('error', 'لا يمكن تعديل بيانات تتبع شيك ملغي.');

        // 5. الشيك المحصل لا يمكن إخراجه من حالة cashed
        $resTrackCashed = $this->post(route('checks.tracking', $cashedCheck->id), [
            'status' => 'available',
        ]);
        $resTrackCashed->assertSessionHas('error', 'لا يمكن تغيير حالة شيك تم تحصيله وصرفه بنكياً.');
        $this->assertEquals('cashed', $cashedCheck->fresh()->status);
    }

    public function test_member_statement_renders_with_contributions_and_loans(): void
    {
        $member = Member::create([
            'national_id' => '28001011234567',
            'name' => 'أحمد علي حسن',
            'join_date' => '2020-01-01',
            'hiring_date' => '2020-01-01',
            'birth_date' => '1980-01-01',
            'basic_salary' => 10000,
        ]);

        DB::table('monthly_subscriptions')->insert([
            'member_id' => $member->id,
            'month' => 1,
            'year' => 2026,
            'basic_salary' => 10000,
            'deduction_percentage' => 5,
            'subscription_amount' => 500,
            'is_paid' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->get(route('members.statement', $member->id));
        $response->assertOk();
        $response->assertSee('كشف حساب تفصيلي للعضو');
        $response->assertSee('إجمالي الاشتراكات المسددة');
        $response->assertSee('سجل قروض وأقساط العضو');
    }

    public function test_compliance_dashboard_and_warning_letter(): void
    {
        $member = Member::create([
            'national_id' => '28501011234567',
            'name' => 'خالد محمود إبراهيم',
            'join_date' => '2020-01-01',
            'hiring_date' => '2020-01-01',
            'birth_date' => '1966-11-15',
            'basic_salary' => 8000,
        ]);

        \App\Models\Loan::create([
            'member_id' => $member->id,
            'total_paid_subscriptions' => 20000,
            'allowed_loan_amount' => 15000,
            'requested_loan_amount' => 10000,
            'interest_rate' => 7,
            'duration_months' => 24,
            'total_amount_with_interest' => 10700,
            'monthly_installment' => 445.83,
            'status' => 'active',
            'loan_date' => '2026-05-10',
        ]);

        // 1. Dashboard with compliance metrics
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('درع السلامة الرقابية والحدود اللائحية اللحظية');

        // 2. Dedicated compliance index page
        $this->get(route('compliance.index'))
            ->assertOk()
            ->assertSee('درع السلامة الرقابية')
            ->assertSee('المادة 17 بند (12)')
            ->assertSee('المادة 21')
            ->assertSee('المادة 18');

        // 3. Official A4 printable compliance report
        $this->get(route('compliance.print'))
            ->assertOk()
            ->assertSee('شهادة الموقف الرقابي والامتثال لأحكام اللائحة التنفيذية');

        // 4. Official Article 7 warning letter
        $this->get(route('compliance.warning_letter', $member->id))
            ->assertOk()
            ->assertSee('الموضوع: إنذار رسمي لتأخر سداد الاشتراكات الشهرية')
            ->assertSee('إعمالاً لنص المادة 7 من اللائحة')
            ->assertSee('خالد محمود إبراهيم');
    }

    public function test_cmp01_compliance_group_routes_are_guarded_by_governance_view_and_manage_permissions(): void
    {
        $member = Member::create([
            'national_id' => '28501019999999',
            'name' => 'عضو فحص الصلاحيات',
            'join_date' => '2020-01-01',
            'hiring_date' => '2020-01-01',
            'birth_date' => '1980-01-01',
            'basic_salary' => 5000,
        ]);

        $role = \App\Models\Role::firstOrCreate(['name' => 'regular_staff', 'display_name' => 'موظف']);
        $unprivilegedUser = \App\Models\User::factory()->create();
        $unprivilegedUser->roles()->sync([$role->id]);

        // 1. لا صلاحيات -> 403
        $this->actingAs($unprivilegedUser)->get(route('compliance.index'))->assertStatus(403);
        $this->actingAs($unprivilegedUser)->get(route('compliance.print'))->assertStatus(403);
        $this->actingAs($unprivilegedUser)->get(route('compliance.warning_letter', $member->id))->assertStatus(403);

        // 2. منح governance.view يسمح بالعرض والطباعة لكن ليس خطاب الإنذار
        $viewPerm = \App\Models\Permission::firstOrCreate(['name' => 'governance.view', 'display_name' => 'عرض الحوكمة']);
        $role->permissions()->sync([$viewPerm->id]);
        $unprivilegedUser->unsetRelation('roles');

        $this->actingAs($unprivilegedUser)->get(route('compliance.index'))->assertStatus(200);
        $this->actingAs($unprivilegedUser)->get(route('compliance.print'))->assertStatus(200);
        $this->actingAs($unprivilegedUser)->get(route('compliance.warning_letter', $member->id))->assertStatus(403);

        // 3. منح governance.manage يسمح بطباعة خطاب الإنذار
        $managePerm = \App\Models\Permission::firstOrCreate(['name' => 'governance.manage', 'display_name' => 'إدارة الحوكمة']);
        $role->permissions()->sync([$viewPerm->id, $managePerm->id]);
        $unprivilegedUser->unsetRelation('roles');

        $this->actingAs($unprivilegedUser)->get(route('compliance.warning_letter', $member->id))->assertStatus(200);
    }

    public function test_cmp02_warning_letter_rejects_non_delinquent_member_under_article_7(): void
    {
        $currentMonth = (int) date('n');
        $currentYear = (int) date('Y');

        $member = Member::create([
            'national_id' => '28501018888888',
            'name' => 'عضو منتظم في السداد',
            'join_date' => '2020-01-01',
            'hiring_date' => '2020-01-01',
            'birth_date' => '1985-05-15',
            'basic_salary' => 6000,
        ]);

        // تسجيل اشتراك مسدد للشهر الحالي
        \App\Models\MonthlySubscription::create([
            'member_id' => $member->id,
            'year' => $currentYear,
            'month' => $currentMonth,
            'basic_salary' => 6000,
            'deduction_percentage' => 10.0,
            'subscription_amount' => 600,
            'is_paid' => true,
            'paid_at' => now(),
        ]);

        // محاولة طباعة إنذار رسمي لعضو غير متأخر يجب أن تُرفض بـ 403 لمنع IDOR والإنذار الكيدي
        $this->get(route('compliance.warning_letter', $member->id))
            ->assertStatus(403);
    }

    public function test_cmp04_compliance_index_renders_critical_checkbooks_alert_without_null_bank_error(): void
    {
        $bank = Bank::create([
            'name' => 'بنك مصر التجاري',
            'branch' => 'الرئيسي',
            'account_type' => 'جاري',
            'account_number' => '777888999',
            'iban' => 'EG12345678901234567890777888',
            'is_active' => true,
        ]);

        $checkbook = Checkbook::create([
            'bank_id' => $bank->id,
            'bank_name' => $bank->name,
            'book_number' => 'BK-CRIT-01',
            'start_check_number' => '3001',
            'end_check_number' => '3005',
            'total_checks' => 5,
            'remaining_checks' => 2,
            'status' => 'active',
        ]);

        foreach (['3001', '3002'] as $num) {
            Check::create([
                'bank_id' => $bank->id,
                'checkbook_id' => $checkbook->id,
                'check_number' => $num,
                'status' => 'available',
            ]);
        }

        // محاولة إنشاء دفتر افتراضي تاريخي (HIST-DEFAULT بدون أوراق شيكات) لا يجب أن يُصدر تنبيهاً وهمياً
        Checkbook::create([
            'bank_id' => $bank->id,
            'bank_name' => $bank->name,
            'book_number' => 'HIST-DEFAULT',
            'start_check_number' => '1',
            'end_check_number' => '999999',
            'total_checks' => 999999,
            'status' => 'active',
        ]);

        $this->get(route('compliance.index'))
            ->assertOk()
            ->assertSee('تنبيه نفاذ دفاتر الشيكات البنكية')
            ->assertSee('بنك مصر التجاري')
            ->assertSee('BK-CRIT-01')
            ->assertSee('3001 - 3005')
            ->assertSee('متبقي 2 شيك فقط')
            ->assertDontSee('HIST-DEFAULT');
    }

    public function test_payroll_reconciliation_matrix_and_views(): void
    {
        // 1. Create test members
        $member1 = Member::create([
            'national_id' => '28001011111111',
            'name' => 'سعيد حسني محمود',
            'department' => 'الشؤون المالية',
            'join_date' => '2020-01-01',
            'hiring_date' => '2020-01-01',
            'birth_date' => '1985-05-15',
            'basic_salary' => 10000,
            'is_seconded' => false,
        ]);

        $member2 = Member::create([
            'national_id' => '28001022222222',
            'name' => 'منال كمال السيد',
            'department' => 'الشؤون القانونية',
            'join_date' => '2020-01-01',
            'hiring_date' => '2020-01-01',
            'birth_date' => '1990-08-20',
            'basic_salary' => 8000,
            'is_seconded' => true, // إجازة بدون مرتب / إعارة
        ]);

        // Monthly subscriptions
        DB::table('monthly_subscriptions')->insert([
            [
                'member_id' => $member1->id,
                'month' => 10,
                'year' => 2026,
                'basic_salary' => 10000,
                'deduction_percentage' => 5,
                'subscription_amount' => 500,
                'is_paid' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'member_id' => $member2->id,
                'month' => 10,
                'year' => 2026,
                'basic_salary' => 8000,
                'deduction_percentage' => 5,
                'subscription_amount' => 400,
                'is_paid' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        // Index page
        $this->get(route('payroll_reconciliation.index'))
            ->assertOk()
            ->assertSee('مطابقة وتسوية استقطاعات المرتبات');

        // Matrix page
        $response = $this->get(route('payroll_reconciliation.matrix', ['month' => 10, 'year' => 2026]));
        $response->assertOk();
        $response->assertSee('مصفوفة استحقاقات وفروق المرتبات الشهرية');
        $response->assertSee('سعيد حسني محمود');
        $response->assertSee('منال كمال السيد');
        $response->assertSee('إجازة بدون مرتب / إعارة');

        // Matrix print page
        $printResponse = $this->get(route('payroll_reconciliation.print', ['month' => 10, 'year' => 2026]));
        $printResponse->assertOk();
        $printResponse->assertSee('مذكرة مطابقة وفروق استقطاعات الرواتب الشهرية');
        $printResponse->assertSee('سعيد حسني محمود');

        // Status filter: leave
        $leaveResponse = $this->get(route('payroll_reconciliation.matrix', ['month' => 10, 'year' => 2026, 'status' => 'leave']));
        $leaveResponse->assertOk();
        $leaveResponse->assertSee('منال كمال السيد');
        $leaveResponse->assertDontSee('سعيد حسني محمود');
    }

    public function test_multi_item_voucher_creation_and_compound_journal_entry(): void
    {
        \App\Models\Account::firstOrCreate(['code' => '1102'], ['name' => 'الخزينة الرئيسية', 'type' => 'asset', 'is_active' => true]);
        \App\Models\Account::firstOrCreate(['code' => '4101'], ['name' => 'اشتراكات', 'type' => 'revenue', 'is_active' => true]);
        \App\Models\Account::firstOrCreate(['code' => '1103'], ['name' => 'قروض', 'type' => 'asset', 'is_active' => true]);
        \App\Models\Account::firstOrCreate(['code' => '4105'], ['name' => 'إيرادات أخرى', 'type' => 'revenue', 'is_active' => true]);

        // 1. View create page
        $this->get(route('vouchers.create'))
            ->assertOk()
            ->assertSee('سند مالي (قبض / صرف) مجمع ومتعدد البنود');

        // 2. Post multi-item receipt voucher
        $postData = [
            'type' => 'receipt',
            'payment_method' => 'cash',
            'voucher_date' => '2026-10-06',
            'amount' => 1700,
            'notes' => 'تحصيل اشتراك شهري وقسط قرض ورسم عضوية مجمعة نقداً',
            'items' => [
                [
                    'category' => 'subscription',
                    'description' => 'سداد اشتراك أكتوبر 2026',
                    'amount' => 500,
                ],
                [
                    'category' => 'loan_installment',
                    'description' => 'سداد قسط قرض شخصي رقم 5',
                    'amount' => 1000,
                ],
                [
                    'category' => 'membership_fee',
                    'description' => 'رسوم انضمام للعضوية',
                    'amount' => 200,
                ],
            ],
        ];

        $response = $this->post(route('vouchers.store'), $postData);

        $voucher = Voucher::latest('id')->first();
        $this->assertNotNull($voucher);
        $this->assertEquals(1700, (float) $voucher->amount);
        $this->assertCount(3, $voucher->items);
        $this->assertNotNull($voucher->journal_entry_id);

        $response->assertRedirect(route('vouchers.index'));

        // 3. Verify compound Journal Entry
        $entry = $voucher->journalEntry;
        $this->assertNotNull($entry);
        $this->assertCount(4, $entry->lines); // 1 Treasury debit line + 3 credit item lines
        $totalDebit = $entry->lines->sum('debit');
        $totalCredit = $entry->lines->sum('credit');
        $this->assertEquals(1700, (float) $totalDebit);
        $this->assertEquals(1700, (float) $totalCredit);

        // 4. Show and print views
        $this->get(route('vouchers.show', $voucher->id))
            ->assertOk()
            ->assertSee('Itemized Breakdown')
            ->assertSee('سداد اشتراك أكتوبر 2026')
            ->assertSee('سداد قسط قرض شخصي رقم 5');

        $this->get(route('vouchers.print', $voucher->id))
            ->assertOk()
            ->assertSee('سند قبض')
            ->assertSee('1,700.00');
    }

    public function test_custom_report_builder_and_help_documentation(): void
    {
        // 1. Verify /help documentation has the new governance & advanced sections
        $helpResponse = $this->get(route('help.index'));
        $helpResponse->assertOk();
        $helpResponse->assertSee('درع السلامة الرقابية والحوكمة');
        $helpResponse->assertSee('المطابقة وصانع التقارير والسندات');
        $helpResponse->assertSee('سقف محفظة القروض (25%)');

        // 2. Custom Report Builder index page
        $builderResponse = $this->get(route('reports.custom_builder'));
        $builderResponse->assertOk();
        $builderResponse->assertSee('مركز بناء التقارير المخصصة');
        $builderResponse->assertSee('سجل الأعضاء وشؤون العضوية');
        $builderResponse->assertSee('سجل القروض والتمويلات');

        // 3. Create sample member
        Member::create([
            'national_id' => '29005051234567',
            'name' => 'سامح وفيق عبد المنعم',
            'department' => 'الإدارة الهندسية',
            'join_date' => '2021-03-01',
            'hiring_date' => '2021-03-01',
            'birth_date' => '1988-07-12',
            'basic_salary' => 12500,
            'is_seconded' => false,
        ]);

        // 4. Generate custom members report
        $generateResponse = $this->post(route('reports.custom_builder.generate'), [
            'module' => 'members',
            'columns' => ['name', 'national_id', 'department', 'basic_salary', 'is_seconded'],
            'department' => 'الإدارة الهندسية',
        ]);
        $generateResponse->assertOk();
        $generateResponse->assertSee('نتيجة التقرير المعروضة');
        $generateResponse->assertSee('سامح وفيق عبد المنعم');
        $generateResponse->assertSee('12,500.00');

        // 5. Official Printable A4 Landscape custom report
        $printResponse = $this->get(route('reports.custom_builder.print', [
            'module' => 'members',
            'columns' => ['name', 'national_id', 'department', 'basic_salary'],
        ]));
        $printResponse->assertOk();
        $printResponse->assertSee('تقرير إحصائي مخصص');
        $printResponse->assertSee('سامح وفيق عبد المنعم');

        // 6. Export to CSV
        $exportResponse = $this->get(route('reports.custom_builder.export', [
            'module' => 'members',
            'columns' => ['name', 'national_id', 'basic_salary'],
        ]));
        $exportResponse->assertOk();
        $exportResponse->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }

    public function test_rpt05_custom_report_export_neutralizes_formula_injection_in_csv(): void
    {
        Member::create([
            'national_id' => '29005051234999',
            'name' => '=HYPERLINK("http://evil.com","Click")',
            'department' => '+cmd|calc!A0',
            'join_date' => '2021-03-01',
            'hiring_date' => '2021-03-01',
            'birth_date' => '1988-07-12',
            'basic_salary' => 5000,
            'is_seconded' => false,
        ]);

        $exportResponse = $this->get(route('reports.custom_builder.export', [
            'module' => 'members',
            'columns' => ['name', 'department'],
        ]));

        $exportResponse->assertOk();
        $csvContent = $exportResponse->streamedContent();

        // التأكد من تحييد البادئات الخطرة بعلامة الاقتباس
        $this->assertStringContainsString("'=HYPERLINK", $csvContent);
        $this->assertStringContainsString("'+cmd", $csvContent);
        // التأكد من عدم وجود البادئة دون تحييد
        $this->assertStringNotContainsString("\n=HYPERLINK", $csvContent);
    }
}
