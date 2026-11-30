<?php

namespace Tests\Feature;

use App\Http\Controllers\MemberUnpaidLeaveController;
use App\Models\Account;
use App\Models\Bank;
use App\Models\Department;
use App\Models\Entity;
use App\Models\Loan;
use App\Models\Member;
use App\Models\MemberSalary;
use App\Models\MemberUnpaidLeave;
use App\Models\MemberUnpaidLeavePayment;
use App\Models\MonthlySubscription;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MemberUnpaidLeaveTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Member $member;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::first() ?? $this->createSuperAdmin();
        $this->actingAs($this->user);

        // إنشاء الحسابات المالية الأساسية
        Account::firstOrCreate(['code' => '1101'], ['name' => 'البنك الجاري', 'type' => 'asset']);
        Account::firstOrCreate(['code' => '1102'], ['name' => 'الخزينة', 'type' => 'asset']);
        Account::firstOrCreate(['code' => '4101'], ['name' => 'إيرادات الاشتراكات', 'type' => 'revenue']);

        $this->member = Member::create([
            'name' => 'أحمد محمود علي',
            'code' => 'MEM-5001',
            'national_id' => '29001010101234',
            'basic_salary' => 3000.00,
            'birth_date' => '1990-01-01',
            'subscription_date' => '2015-01-01',
            'status' => 'active',
            'is_seconded' => false,
            'deduction_percentage' => 7.00,
        ]);
    }

    public function test_career_movement_with_custom_rate_or_exempt_affects_member_deduction_rate(): void
    {
        // 1. تسجيل حركة إعارة أو ندب بنسبة مخصصة
        $response = $this->post(route('members.career_movements.store', $this->member->id), [
            'movement_type' => 'secondment',
            'financial_impact_type' => 'custom_percentage',
            'contribution_percentage' => 14.50,
            'start_date' => '2026-01-01',
            'destination_entity' => 'وزارة النقل',
            'notes' => 'إعارة لمدة عام',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('member_career_movements', [
            'member_id' => $this->member->id,
            'movement_type' => 'secondment',
            'financial_impact_type' => 'custom_rate',
            'contribution_percentage' => 14.50,
        ]);

        $this->member->refresh();
        $this->assertTrue((bool) $this->member->is_seconded);
        $this->assertEquals(14.50, (float) $this->member->deduction_percentage);

        // 2. تسجيل حركة إعفاء من الاشتراكات
        $resExempt = $this->post(route('members.career_movements.store', $this->member->id), [
            'movement_type' => 'unpaid_leave',
            'financial_impact_type' => 'exempt',
            'start_date' => '2026-03-01',
            'destination_entity' => 'إجازة خاصة',
        ]);

        $resExempt->assertRedirect();
        $this->member->refresh();
        $this->assertEquals(0.00, (float) $this->member->deduction_percentage);
    }

    public function test_can_create_unpaid_leave_and_calculates_subscriptions_and_creates_career_movement(): void
    {
        $response = $this->post(route('unpaid_leaves.store'), [
            'member_id' => $this->member->id,
            'start_date' => '2026-01-01',
            'end_date' => '2026-06-30', // 6 شهور
            'basic_salary' => 3000.00,
            'contribution_percentage' => 13.00, // 3000 * 13% = 390 شهرياً، إجمالي 2340
            'decision_number' => 'قرار 101 لسنة 2026',
            'notes' => 'إجازة رعاية طفل / بدون مرتب',
        ]);

        $response->assertRedirect(route('unpaid_leaves.index'));
        $this->assertDatabaseHas('member_unpaid_leaves', [
            'member_id' => $this->member->id,
            'months_count' => 6,
            'basic_salary' => 3000.00,
            'contribution_percentage' => 13.00,
            'monthly_subscription_amount' => 390.00,
            'total_required_amount' => 2340.00,
            'paid_amount' => 0.00,
            'remaining_amount' => 2340.00,
            'payment_status' => 'unpaid',
            'decision_number' => 'قرار 101 لسنة 2026',
        ]);

        // التحقق من إنشاء حركة وظيفية موازية
        $this->assertDatabaseHas('member_career_movements', [
            'member_id' => $this->member->id,
            'movement_type' => 'unpaid_leave',
            'contribution_percentage' => 13.00,
        ]);

        $this->member->refresh();
        $this->assertTrue((bool) $this->member->is_seconded);
    }

    public function test_can_record_partial_installment_payment_and_generates_balanced_journal_entry(): void
    {
        // إنشاء طلب إجازة
        $leave = MemberUnpaidLeave::create([
            'member_id' => $this->member->id,
            'request_number' => 'LV-2026-0001',
            'start_date' => '2026-01-01',
            'end_date' => '2026-06-30',
            'total_months' => 6,
            'basic_salary' => 3000.00,
            'contribution_percentage' => 13.00,
            'monthly_subscription_amount' => 390.00,
            'total_required_amount' => 2340.00,
            'paid_amount' => 0.00,
            'remaining_amount' => 2340.00,
            'payment_status' => 'unpaid',
        ]);

        // سداد دفعة أولى جزئية قدرها 780 ج.م (تغطي شهرين) نقداً بالخزينة
        $response = $this->post(route('unpaid_leaves.payments.store', $leave->id), [
            'amount' => 780.00,
            'payment_date' => '2026-02-15',
            'payment_method' => 'cash',
            'notes' => 'سداد دفعة أولى من الاشتراكات',
        ]);

        $response->assertRedirect();
        $leave->refresh();

        $this->assertEquals(780.00, (float) $leave->paid_amount);
        $this->assertEquals(1560.00, (float) $leave->remaining_amount);
        $this->assertEquals('partially_paid', $leave->payment_status);

        // التحقق من تسجيل دفعة السداد وسند القبض
        $payment = MemberUnpaidLeavePayment::where('member_unpaid_leave_id', $leave->id)->first();
        $this->assertNotNull($payment);
        $this->assertEquals(780.00, (float) $payment->amount);
        $this->assertEquals('cash', $payment->payment_method);
        $this->assertNotNull($payment->voucher_id);
        $this->assertNotNull($payment->journal_entry_id);

        // التحقق من توازن القيد المحاسبي
        $journalEntry = $payment->journalEntry;
        $this->assertNotNull($journalEntry);
        $totalDebit = $journalEntry->lines()->sum('debit');
        $totalCredit = $journalEntry->lines()->sum('credit');
        $this->assertEquals(780.00, (float) $totalDebit);
        $this->assertEquals(780.00, (float) $totalCredit);
        $this->assertEquals($totalDebit, $totalCredit);

        // التحقق من توثيق الشهور المسددة في سجل الاشتراكات
        $subsCount = MonthlySubscription::where('member_id', $this->member->id)
            ->where('is_paid', true)
            ->where('notes', 'like', '%إجازة بدون مرتب%')
            ->count();
        $this->assertEquals(2, $subsCount);
    }

    public function test_can_complete_full_payment_with_bank_transfer(): void
    {
        $bank = Bank::create([
            'name' => 'بنك مصر',
            'branch' => 'الفرع الرئيسي',
            'account_type' => 'جاري',
            'account_number' => 'BM-99001',
            'iban' => 'EG99BM000000000000099001',
            'is_active' => true,
        ]);

        $leave = MemberUnpaidLeave::create([
            'member_id' => $this->member->id,
            'request_number' => 'LV-2026-0002',
            'start_date' => '2026-07-01',
            'end_date' => '2026-08-31',
            'total_months' => 2,
            'basic_salary' => 4000.00,
            'contribution_percentage' => 10.00,
            'monthly_subscription_amount' => 400.00,
            'total_required_amount' => 800.00,
            'paid_amount' => 0.00,
            'remaining_amount' => 800.00,
            'payment_status' => 'unpaid',
        ]);

        // سداد كامل المبلغ دفعة واحدة عبر تحويل بنكي
        $response = $this->post(route('unpaid_leaves.payments.store', $leave->id), [
            'amount' => 800.00,
            'payment_date' => '2026-07-05',
            'payment_method' => 'bank_transfer',
            'bank_id' => $bank->id,
            'check_number' => 'TR-887766',
            'notes' => 'سداد كامل المبلغ بحوالة بنكية',
        ]);

        $response->assertRedirect();
        $leave->refresh();

        $this->assertEquals(800.00, (float) $leave->paid_amount);
        $this->assertEquals(0.00, (float) $leave->remaining_amount);
        $this->assertEquals('paid', $leave->payment_status);
        $this->assertEquals(100.00, (float) $leave->payment_percentage);
    }

    public function test_cannot_overpay_more_than_remaining_amount(): void
    {
        $leave = MemberUnpaidLeave::create([
            'member_id' => $this->member->id,
            'request_number' => 'LV-2026-0003',
            'start_date' => '2026-01-01',
            'end_date' => '2026-01-31',
            'total_months' => 1,
            'basic_salary' => 2000.00,
            'contribution_percentage' => 10.00,
            'monthly_subscription_amount' => 200.00,
            'total_required_amount' => 200.00,
            'paid_amount' => 0.00,
            'remaining_amount' => 200.00,
            'payment_status' => 'unpaid',
        ]);

        $response = $this->post(route('unpaid_leaves.payments.store', $leave->id), [
            'amount' => 500.00, // أكثر من المتبقي 200
            'payment_date' => '2026-01-10',
            'payment_method' => 'cash',
        ]);

        $response->assertSessionHasErrors('amount');
        $leave->refresh();
        $this->assertEquals(0.00, (float) $leave->paid_amount);
    }

    public function test_can_view_index_and_print_statement(): void
    {
        $leave = MemberUnpaidLeave::create([
            'member_id' => $this->member->id,
            'request_number' => 'LV-2026-0004',
            'start_date' => '2026-01-01',
            'end_date' => '2026-03-31',
            'total_months' => 3,
            'basic_salary' => 3000.00,
            'contribution_percentage' => 13.00,
            'monthly_subscription_amount' => 390.00,
            'total_required_amount' => 1170.00,
            'paid_amount' => 0.00,
            'remaining_amount' => 1170.00,
            'payment_status' => 'unpaid',
        ]);

        // استعراض صفحة السجل المركزي
        $resIndex = $this->get(route('unpaid_leaves.index'));
        $resIndex->assertOk();
        $resIndex->assertSee('LV-2026-0004');
        $resIndex->assertSee($this->member->name);

        // استعراض تقرير الطباعة الرسمي الموفر للحبر
        $resPrint = $this->get(route('unpaid_leaves.print', $leave->id));
        $resPrint->assertOk();
        $resPrint->assertSee('LV-2026-0004');
        $resPrint->assertSee($this->member->name);
        $resPrint->assertSee('Eco-Ink');
    }

    public function test_can_delete_leave_only_when_no_payments_exist(): void
    {
        $leave = MemberUnpaidLeave::create([
            'member_id' => $this->member->id,
            'request_number' => 'LV-2026-0005',
            'start_date' => '2026-01-01',
            'end_date' => '2026-02-28',
            'total_months' => 2,
            'basic_salary' => 3000.00,
            'contribution_percentage' => 13.00,
            'monthly_subscription_amount' => 390.00,
            'total_required_amount' => 780.00,
            'paid_amount' => 0.00,
            'remaining_amount' => 780.00,
            'payment_status' => 'unpaid',
        ]);

        // الحذف مسموح قبل السداد
        $delRes = $this->delete(route('unpaid_leaves.destroy', $leave->id));
        $delRes->assertRedirect();
        $this->assertDatabaseMissing('member_unpaid_leaves', ['id' => $leave->id]);
    }

    public function test_conc_09_cannot_delete_leave_with_payments_or_cascade_orphan_payments(): void
    {
        $leave = MemberUnpaidLeave::create([
            'member_id' => $this->member->id,
            'request_number' => 'LV-2026-CONC09',
            'start_date' => '2026-01-01',
            'end_date' => '2026-02-28',
            'total_months' => 2,
            'basic_salary' => 3000.00,
            'contribution_percentage' => 13.00,
            'monthly_subscription_amount' => 390.00,
            'total_required_amount' => 780.00,
            'paid_amount' => 390.00,
            'remaining_amount' => 390.00,
            'payment_status' => 'partially_paid',
        ]);

        MemberUnpaidLeavePayment::create([
            'member_unpaid_leave_id' => $leave->id,
            'member_id' => $this->member->id,
            'payment_number' => 'PAY-CONC09-001',
            'payment_date' => '2026-01-15',
            'amount' => 390.00,
            'payment_method' => 'cash',
        ]);

        // 1. Controller reject
        $delRes = $this->delete(route('unpaid_leaves.destroy', $leave->id));
        $delRes->assertSessionHasErrors('error');
        $this->assertDatabaseHas('member_unpaid_leaves', ['id' => $leave->id]);
        $this->assertDatabaseHas('member_unpaid_leave_payments', ['payment_number' => 'PAY-CONC09-001']);

        // 2. Model hook prevents orphan cascading delete
        $this->expectException(\DomainException::class);
        $leave->delete();
    }

    public function test_unpaid_leave_preview_calculation_returns_historical_salary_and_age_bracket_rate(): void
    {
        // إضافة سجل راتب تاريخي للعضو
        MemberSalary::create([
            'member_id' => $this->member->id,
            'basic_salary' => 4500.00,
            'effective_from' => '2024-01-01',
            'effective_to' => '2025-12-31',
        ]);

        MemberSalary::create([
            'member_id' => $this->member->id,
            'basic_salary' => 5500.00,
            'effective_from' => '2026-01-01',
            'effective_to' => null,
        ]);

        // طلب معاينة في فترة 2024 (الراتب يجب أن يكون 4500)
        $res = $this->getJson(route('unpaid_leaves.preview_calculation', [
            'member_id' => $this->member->id,
            'start_date' => '2024-06-01',
            'end_date' => '2024-11-30', // 6 شهور
        ]));

        $res->assertOk();
        $res->assertJsonFragment([
            'success' => true,
            'basic_salary' => 4500,
            'months_count' => 6,
        ]);
        $this->assertEquals(4500 * (13.0 / 100) * 6, $res->json('total_required_amount'));
    }

    public function test_career_movement_links_registered_entities_and_synchronizes_member_entity_and_department(): void
    {
        $entity1 = Entity::create(['name' => 'الهيئة العامة للطرق والكباري '.uniqid(), 'type' => 'internal']);
        $entity2 = Entity::create(['name' => 'قطاع الطرق السريعة '.uniqid(), 'type' => 'internal']);
        $dept1 = Department::create(['name' => 'إدارة الكباري '.uniqid(), 'entity_id' => $entity1->id]);
        $dept2 = Department::create(['name' => 'إدارة الطرق الحرة '.uniqid(), 'entity_id' => $entity2->id]);

        $this->member->update([
            'entity_id' => $entity1->id,
            'department_id' => $dept1->id,
        ]);

        $res = $this->post(route('members.career_movements.store', $this->member->id), [
            'movement_type' => 'transfer',
            'start_date' => '2026-02-01',
            'from_entity_id' => $entity1->id,
            'to_entity_id' => $entity2->id,
            'from_department_id' => $dept1->id,
            'to_department_id' => $dept2->id,
            'notes' => 'نقل رسمي',
        ]);

        $res->assertRedirect();
        $this->member->refresh();

        $this->assertEquals($entity2->id, $this->member->entity_id);
        $this->assertEquals($dept2->id, $this->member->department_id);

        $this->assertDatabaseHas('member_career_movements', [
            'member_id' => $this->member->id,
            'from_entity_id' => $entity1->id,
            'to_entity_id' => $entity2->id,
            'from_department_id' => $dept1->id,
            'to_department_id' => $dept2->id,
        ]);
    }

    public function test_one_full_year_leave_calculates_exactly_twelve_months_not_thirteen(): void
    {
        // اختبار أن إجازة سنة كاملة (15/10/2026 إلى 14/10/2027) تُحسب بدقة 12 شهراً وليس 13 شهراً
        $calcMonths = MemberUnpaidLeaveController::calculateMonthsCount('2026-10-15', '2027-10-14');
        $this->assertEquals(12, $calcMonths, 'A 1-year leave (15/10/2026 to 14/10/2027) must calculate exactly 12 months.');

        // فحص الـ API الخاص بالمعاينة اللحظية
        $previewRes = $this->getJson(route('unpaid_leaves.preview_calculation', [
            'member_id' => $this->member->id,
            'start_date' => '2026-10-15',
            'end_date' => '2027-10-14',
        ]));

        $previewRes->assertOk();
        $previewData = $previewRes->json();
        $this->assertEquals(12, $previewData['months_count']);
        $this->assertEquals(round($previewData['monthly_subscription_amount'] * 12, 2), $previewData['total_required_amount']);

        // فحص تسجيل الإجازة في قاعدة البيانات
        $storeRes = $this->post(route('unpaid_leaves.store'), [
            'member_id' => $this->member->id,
            'start_date' => '2026-10-15',
            'end_date' => '2027-10-14',
            'basic_salary' => 5045.28,
            'contribution_percentage' => 13.00,
            'decision_number' => 'قرار إجازة سنة',
        ]);

        $storeRes->assertRedirect();
        $leave = MemberUnpaidLeave::where('member_id', $this->member->id)->whereDate('start_date', '2026-10-15')->first();
        $this->assertNotNull($leave);
        $this->assertEquals(12, $leave->months_count);
        $this->assertEquals(12, $leave->total_months);
        $expectedMonthly = round(5045.28 * 0.13, 2); // 655.89
        $expectedTotal = round($expectedMonthly * 12, 2); // 7870.68
        $this->assertEquals($expectedMonthly, (float) $leave->monthly_subscription_amount);
        $this->assertEquals($expectedTotal, (float) $leave->total_required_amount);
    }

    public function test_loan_show_route_exists_and_member_statement_renders_loans_without_route_not_found_error(): void
    {
        // إنشاء قرض للعضو
        $loan = Loan::create([
            'member_id' => $this->member->id,
            'total_paid_subscriptions' => 5000.00,
            'allowed_loan_amount' => 10000.00,
            'requested_loan_amount' => 10000.00,
            'loan_amount' => 10000.00,
            'interest_rate' => 10.0,
            'total_amount_with_interest' => 11000.00,
            'duration_months' => 10,
            'monthly_installment' => 1100.00,
            'first_installment' => 1100.00,
            'installment_amount' => 1100.00,
            'status' => 'approved',
            'loan_date' => '2026-01-01',
        ]);

        // التحقق من أن مسار loans.show يعمل ويعيد 200
        $loanShowRes = $this->get(route('loans.show', $loan->id));
        $loanShowRes->assertOk();
        $loanShowRes->assertSee($this->member->name);

        // التحقق من أن صفحة كشف حساب العضو members/{id}/statement تعرض بيانات القرض وزر المعاينة بنجاح
        $statementRes = $this->get(route('members.statement', $this->member->id));
        $statementRes->assertOk();
        $statementRes->assertSee(route('loans.show', $loan->id));
        $statementRes->assertSee(route('loans.installments_report', $loan->id));
    }

    public function test_unpaid_leaves_index_contains_unified_select2_ajax_element(): void
    {
        $response = $this->get(route('unpaid_leaves.index'));
        $response->assertOk();
        $response->assertSee('select2-ajax-members');
    }

    public function test_pending_loan_displays_pending_badge_and_never_shows_paid_in_full(): void
    {
        // إنشاء قرض معلق بانتظار الاعتماد (مسودة بمذكرة)
        $loan = Loan::create([
            'member_id' => $this->member->id,
            'total_paid_subscriptions' => 5000.00,
            'allowed_loan_amount' => 20000.00,
            'requested_loan_amount' => 19500.00,
            'interest_rate' => 12.5,
            'total_amount_with_interest' => 21936.00,
            'duration_months' => 12,
            'monthly_installment' => 1828.00,
            'first_installment' => 1828.00,
            'installment_amount' => 1828.00,
            'status' => 'pending',
            'loan_date' => '2026-10-07',
        ]);

        $response = $this->get(route('members.statement', $this->member->id));
        $response->assertOk();

        // يجب أن تظهر حالة "بانتظار الاعتماد" وقيمة القرض، وألا تظهر عبارة "مسدد بالكامل" لهذا القرض
        $response->assertSee('بانتظار الاعتماد');
        $response->assertSee('19,500.00');
        $response->assertSee('21,936.00');
        $response->assertDontSee('مسدد بالكامل');
    }

    public function test_active_salary_as_of_infers_salary_via_salary_date_and_historical_milestones(): void
    {
        // إضافة سجلات تدرج أجور تاريخية بملاحظات وألقاب وتواريخ
        $this->member->salaries()->create([
            'basic_salary' => 1699.88,
            'salary_date' => '2019-06-30',
            'effective_from' => '2021-06-23',
            'effective_date' => '2021-06-23',
            'notes' => 'الاجر الوظيفي في 01/07/2019',
        ]);
        $this->member->salaries()->create([
            'basic_salary' => 2991.82,
            'salary_date' => '2025-12-31',
            'effective_from' => '2025-12-31',
            'effective_date' => '2025-12-31',
            'notes' => 'الاجر الوظيفي في 01/07/2024 + 3.5%',
        ]);

        // 1. في تاريخ الإجازة 2020-01-01 يجب أن يستنتج أجر 1699.88 ج.م وليس 0
        $this->assertEquals(1699.88, $this->member->activeSalaryAsOf('2020-01-01'));

        // 2. فحص المعاينة اللحظية للإجازة بدون مرتب لتاريخ 2020-01-01
        $previewRes = $this->getJson(route('unpaid_leaves.preview_calculation', [
            'member_id' => $this->member->id,
            'start_date' => '2020-01-01',
            'end_date' => '2021-12-31',
        ]));
        $previewRes->assertOk();
        $this->assertEquals(1699.88, $previewRes->json('basic_salary'));
        $this->assertEquals(24, $previewRes->json('months_count'));

        // 3. فحص عرض المسمى الوظيفي والأجر برقمين عشريين في كشف الحساب
        $stmtRes = $this->get(route('members.statement', $this->member->id));
        $stmtRes->assertOk();
        $stmtRes->assertSee('الاجر الوظيفي في 01/07/2019');
        $stmtRes->assertSee('1,699.88');
        $stmtRes->assertSee('2,991.82');
    }

    public function test_unpaid_leave_with_delay_penalty_and_investment_return_options(): void
    {
        // 1. فحص المعاينة مع تفعيل غرامة التأخير 5% وعائد الاستثمار 12.5%
        $previewRes = $this->getJson(route('unpaid_leaves.preview_calculation', [
            'member_id' => $this->member->id,
            'start_date' => '2025-01-01',
            'end_date' => '2025-12-31',
            'has_delay_penalty' => '1',
            'delay_penalty_rate' => 5.0,
            'has_investment_return' => '1',
            'investment_return_rate' => 12.5,
        ]));

        $previewRes->assertOk();
        $this->assertTrue($previewRes->json('has_delay_penalty'));
        $this->assertTrue($previewRes->json('has_investment_return'));
        $this->assertEquals(12, $previewRes->json('months_count'));
        $baseAmt = (float) $previewRes->json('base_amount');
        $penaltyAmt = (float) $previewRes->json('delay_penalty_amount');
        $investAmt = (float) $previewRes->json('investment_return_amount');
        $totalReq = (float) $previewRes->json('total_required_amount');

        $this->assertEquals(round($baseAmt * 0.05, 2), $penaltyAmt);
        $this->assertEquals(round($baseAmt * 0.125 * (12 / 12), 2), $investAmt);
        $this->assertEquals(round($baseAmt + $penaltyAmt + $investAmt, 2), $totalReq);
        $this->assertNotEmpty($previewRes->json('steps'));

        // 2. تسجيل الطلب بالخيارات وتأكيد حفظها في قاعدة البيانات
        $storeRes = $this->post(route('unpaid_leaves.store'), [
            'member_id' => $this->member->id,
            'start_date' => '2025-01-01',
            'end_date' => '2025-12-31',
            'basic_salary' => 2000.00,
            'contribution_percentage' => 10.00, // اشتراك شهري 200، أصل 2400 عن 12 شهر
            'has_delay_penalty' => '1',
            'delay_penalty_rate' => 5.0,
            'has_investment_return' => '1',
            'investment_return_rate' => 12.5,
            'decision_number' => 'DEC-2025-99',
        ]);

        $storeRes->assertRedirect(route('unpaid_leaves.index'));

        $leave = MemberUnpaidLeave::where('member_id', $this->member->id)
            ->where('decision_number', 'DEC-2025-99')
            ->first();

        $this->assertNotNull($leave);
        $this->assertEquals(2400.00, (float) $leave->base_amount);
        $this->assertTrue($leave->has_delay_penalty);
        $this->assertEquals(5.00, (float) $leave->delay_penalty_rate);
        $this->assertEquals(120.00, (float) $leave->delay_penalty_amount); // 2400 * 5% = 120
        $this->assertTrue($leave->has_investment_return);
        $this->assertEquals(12.50, (float) $leave->investment_return_rate);
        $this->assertEquals(300.00, (float) $leave->investment_return_amount); // 2400 * 12.5% * (12/12) = 300
        $this->assertEquals(2820.00, (float) $leave->total_required_amount); // 2400 + 120 + 300 = 2820
        $this->assertEquals(2820.00, (float) $leave->remaining_amount);

        // 3. فحص تقرير الطباعة للتأكد من ظهور خطوات الاحتساب والغرامة وعائد الاستثمار
        $printRes = $this->get(route('unpaid_leaves.print', $leave->id));
        $printRes->assertOk();
        $printRes->assertSee('تفصيل خطوات احتساب قيمة الاشتراكات والمطالبة المالية');
        $printRes->assertSee('غرامة التأخير');
        $printRes->assertSee('عائد الاستثمار (المادة 7)');
        $printRes->assertSee('2,400.00');
        $printRes->assertSee('120.00');
        $printRes->assertSee('300.00');
        $printRes->assertSee('2,820.00');
    }

    public function test_segment_leave_periods_across_multiple_years_with_salary_increments(): void
    {
        // تسجيل تدرج أجور للعضو عبر 3 سنوات
        MemberSalary::create([
            'member_id' => $this->member->id,
            'salary_date' => '2021-07-01',
            'effective_from' => '2021-07-01',
            'effective_date' => '2021-07-01',
            'basic_salary' => 2000.00,
        ]);
        MemberSalary::create([
            'member_id' => $this->member->id,
            'salary_date' => '2022-07-01',
            'effective_from' => '2022-07-01',
            'effective_date' => '2022-07-01',
            'basic_salary' => 2500.00,
        ]);
        MemberSalary::create([
            'member_id' => $this->member->id,
            'salary_date' => '2023-07-01',
            'effective_from' => '2023-07-01',
            'effective_date' => '2023-07-01',
            'basic_salary' => 3000.00,
        ]);

        // تقسيم إجازة مدتها 36 شهراً من 2021-07-01 إلى 2024-06-30
        $periods = MemberUnpaidLeaveController::segmentLeavePeriods($this->member, '2021-07-01', '2024-06-30');

        $this->assertCount(3, $periods);

        // الفترة الأولى
        $this->assertEquals('2021-07-01', $periods[0]['start_date']);
        $this->assertEquals('2022-06-30', $periods[0]['end_date']);
        $this->assertEquals(12, $periods[0]['months_count']);
        $this->assertEquals(2000.00, $periods[0]['basic_salary']);
        $this->assertEquals(13.00, $periods[0]['contribution_percentage']);
        $this->assertEquals(260.00, $periods[0]['monthly_amount']);
        $this->assertEquals(3120.00, $periods[0]['subtotal']);

        // الفترة الثانية
        $this->assertEquals('2022-07-01', $periods[1]['start_date']);
        $this->assertEquals('2023-06-30', $periods[1]['end_date']);
        $this->assertEquals(12, $periods[1]['months_count']);
        $this->assertEquals(2500.00, $periods[1]['basic_salary']);
        $this->assertEquals(13.00, $periods[1]['contribution_percentage']);
        $this->assertEquals(325.00, $periods[1]['monthly_amount']);
        $this->assertEquals(3900.00, $periods[1]['subtotal']);

        // الفترة الثالثة
        $this->assertEquals('2023-07-01', $periods[2]['start_date']);
        $this->assertEquals('2024-06-30', $periods[2]['end_date']);
        $this->assertEquals(12, $periods[2]['months_count']);
        $this->assertEquals(3000.00, $periods[2]['basic_salary']);
        $this->assertEquals(13.00, $periods[2]['contribution_percentage']);
        $this->assertEquals(390.00, $periods[2]['monthly_amount']);
        $this->assertEquals(4680.00, $periods[2]['subtotal']);

        // إجمالي أصل الاشتراكات
        $totalBase = array_sum(array_column($periods, 'subtotal'));
        $this->assertEquals(11700.00, $totalBase);
    }

    public function test_preview_calculation_with_multi_period_leave_and_penalty_and_investment_return(): void
    {
        MemberSalary::create([
            'member_id' => $this->member->id,
            'salary_date' => '2021-07-01',
            'effective_from' => '2021-07-01',
            'effective_date' => '2021-07-01',
            'basic_salary' => 2000.00,
        ]);
        MemberSalary::create([
            'member_id' => $this->member->id,
            'salary_date' => '2022-07-01',
            'effective_from' => '2022-07-01',
            'effective_date' => '2022-07-01',
            'basic_salary' => 2500.00,
        ]);
        MemberSalary::create([
            'member_id' => $this->member->id,
            'salary_date' => '2023-07-01',
            'effective_from' => '2023-07-01',
            'effective_date' => '2023-07-01',
            'basic_salary' => 3000.00,
        ]);

        $response = $this->getJson(route('unpaid_leaves.preview_calculation', [
            'member_id' => $this->member->id,
            'start_date' => '2021-07-01',
            'end_date' => '2024-06-30',
            'has_delay_penalty' => '1',
            'delay_penalty_rate' => 5.0,
            'has_investment_return' => '1',
            'investment_return_rate' => 12.5,
        ]));

        $response->assertOk();
        $this->assertTrue($response->json('is_multi_period'));
        $this->assertCount(3, $response->json('periods'));
        $this->assertEquals(36, $response->json('months_count'));
        $this->assertEquals(11700.00, (float) $response->json('base_amount'));
        $this->assertEquals(585.00, (float) $response->json('delay_penalty_amount')); // 11700 * 5% = 585
        $this->assertEquals(4387.50, (float) $response->json('investment_return_amount')); // 11700 * 12.5% * (36/12) = 4387.50
        $this->assertEquals(16672.50, (float) $response->json('total_required_amount')); // 11700 + 585 + 4387.50 = 16672.50
        $this->assertNotEmpty($response->json('steps'));
    }

    public function test_store_and_print_multi_period_unpaid_leave_with_breakdown_and_payment_allocation(): void
    {
        MemberSalary::create([
            'member_id' => $this->member->id,
            'salary_date' => '2021-07-01',
            'effective_from' => '2021-07-01',
            'effective_date' => '2021-07-01',
            'basic_salary' => 2000.00,
        ]);
        MemberSalary::create([
            'member_id' => $this->member->id,
            'salary_date' => '2022-07-01',
            'effective_from' => '2022-07-01',
            'effective_date' => '2022-07-01',
            'basic_salary' => 2500.00,
        ]);
        MemberSalary::create([
            'member_id' => $this->member->id,
            'salary_date' => '2023-07-01',
            'effective_from' => '2023-07-01',
            'effective_date' => '2023-07-01',
            'basic_salary' => 3000.00,
        ]);

        // 1. تسجيل الإجازة متضمنة خيارات الغرامة وعائد الاستثمار
        $storeRes = $this->post(route('unpaid_leaves.store'), [
            'member_id' => $this->member->id,
            'start_date' => '2021-07-01',
            'end_date' => '2024-06-30',
            'has_delay_penalty' => '1',
            'delay_penalty_rate' => 5.0,
            'has_investment_return' => '1',
            'investment_return_rate' => 12.5,
            'decision_number' => 'DEC-MULTI-3Y',
            'notes' => 'إجازة ممتدة 3 سنوات عبر فترات أجور متدرجة',
        ]);

        $storeRes->assertRedirect(route('unpaid_leaves.index'));

        $leave = MemberUnpaidLeave::where('decision_number', 'DEC-MULTI-3Y')->first();
        $this->assertNotNull($leave);
        $this->assertTrue($leave->is_multi_period);
        $this->assertCount(3, $leave->periods_breakdown);
        $this->assertEquals(11700.00, (float) $leave->base_amount);
        $this->assertEquals(585.00, (float) $leave->delay_penalty_amount);
        $this->assertEquals(4387.50, (float) $leave->investment_return_amount);
        $this->assertEquals(16672.50, (float) $leave->total_required_amount);

        // 2. فحص تقرير الطباعة للتأكد من ظهور جدول الفترات المتعددة والأرقام التفصيلية
        $printRes = $this->get(route('unpaid_leaves.print', $leave->id));
        $printRes->assertOk();
        $printRes->assertSee('جدول الفترات المتعددة لتدرج الأجور السارية', false);
        $printRes->assertSee('بيانات وقنوات السداد الرسمية المعتمدة');
        $printRes->assertSee('المجموع الكلي لأصل الاشتراكات');
        $printRes->assertSee('11,700.00');
        $printRes->assertSee('585.00');
        $printRes->assertSee('4,387.50');
        $printRes->assertSee('16,672.50');

        // 3. سداد دفعة تغطي شهور الفترة الأولى (أجر 2000، اشتراك 260)
        $payRes = $this->post(route('unpaid_leaves.payments.store', $leave->id), [
            'amount' => 520.00, // شهرين × 260
            'payment_date' => '2021-08-15',
            'payment_method' => 'cash',
            'notes' => 'سداد شهرين من الفترة الأولى',
        ]);
        $payRes->assertRedirect();

        $leave->refresh();
        $this->assertEquals(520.00, (float) $leave->paid_amount);

        // التحقق من توثيق الاشتراكات بأجر الفترة الأولى (2000.00) والنسبة (13%)
        $sub1 = MonthlySubscription::where('member_id', $this->member->id)->where('month', 7)->where('year', 2021)->first();
        $this->assertNotNull($sub1);
        $this->assertTrue((bool) $sub1->is_paid);
        $this->assertEquals(2000.00, (float) $sub1->basic_salary);
        $this->assertEquals(13.00, (float) $sub1->deduction_percentage);
        $this->assertEquals(260.00, (float) $sub1->subscription_amount);

        $sub2 = MonthlySubscription::where('member_id', $this->member->id)->where('month', 8)->where('year', 2021)->first();
        $this->assertNotNull($sub2);
        $this->assertTrue((bool) $sub2->is_paid);
        $this->assertEquals(2000.00, (float) $sub2->basic_salary);
        $this->assertEquals(260.00, (float) $sub2->subscription_amount);
    }

    public function test_can_view_aggregate_unpaid_leaves_report(): void
    {
        MemberUnpaidLeave::create([
            'request_number' => 'LV-TEST-001',
            'member_id' => $this->member->id,
            'start_date' => '2023-01-01',
            'end_date' => '2023-06-30',
            'total_months' => 6,
            'basic_salary' => 3000.00,
            'contribution_percentage' => 13.00,
            'monthly_subscription_amount' => 390.00,
            'base_amount' => 2340.00,
            'total_required_amount' => 2340.00,
            'paid_amount' => 0.00,
            'remaining_amount' => 2340.00,
            'payment_status' => 'unpaid',
        ]);

        $response = $this->get(route('unpaid_leaves.report'));
        $response->assertStatus(200);
        $response->assertSee('LV-TEST-001');
        $response->assertSee($this->member->name);
        $response->assertSee('2,340.00');
        $response->assertSee('تقرير حصر الإجازات بدون مرتب وموقف سداد الاشتراكات');
    }

    public function test_disabling_delay_penalty_and_investment_return_in_settings_reflects_in_unpaid_leaves(): void
    {
        // 1. تعطيل غرامة التأخير ومعدل الاستثمار في الإعدادات
        Setting::updateOrCreate(
            ['key' => 'enable_loan_delay_penalty'],
            ['value' => '0', 'display_name' => 'تفعيل تطبيق غرامة التأخير', 'type' => 'boolean', 'effective_from' => '2026-01-01']
        );
        Setting::updateOrCreate(
            ['key' => 'enable_loan_opportunity_cost'],
            ['value' => '0', 'display_name' => 'تفعيل تطبيق معدل استثمار الفرصة البديلة', 'type' => 'boolean', 'effective_from' => '2026-01-01']
        );

        // 2. فحص تحميل شاشة الإجازات بدون مرتب وتمرير المتغيرات المعطلة
        $indexRes = $this->get(route('unpaid_leaves.index'));
        $indexRes->assertOk();
        $indexRes->assertViewHas('enableDelayPenalty', false);
        $indexRes->assertViewHas('enableInvestmentReturn', false);
        $indexRes->assertSee('معطلة بالإعدادات العامة');
        $indexRes->assertSee('معطل بالإعدادات العامة');
        $indexRes->assertSee('id="has_delay_penalty_check" value="1" onchange="toggleDelayPenalty()" disabled', false);
        $indexRes->assertSee('id="has_investment_return_check" value="1" onchange="toggleInvestmentReturn()" disabled', false);

        // 3. فحص المعاينة اللحظية عند إرسال الطلب دون تفعيل الغرامة وعائد الاستثمار
        $previewRes = $this->getJson(route('unpaid_leaves.preview_calculation', [
            'member_id' => $this->member->id,
            'start_date' => '2026-01-01',
            'end_date' => '2026-06-30', // 6 شهور
            'basic_salary' => 3000.00,
            'contribution_percentage' => 13.00,
            'has_delay_penalty' => '0',
            'has_investment_return' => '0',
        ]));

        $previewRes->assertOk();
        $this->assertFalse($previewRes->json('has_delay_penalty'));
        $this->assertFalse($previewRes->json('has_investment_return'));
        $this->assertEquals(0.00, (float) $previewRes->json('delay_penalty_amount'));
        $this->assertEquals(0.00, (float) $previewRes->json('investment_return_amount'));
        // الإجمالي يساوي أصل الاشتراكات فقط: 3000 * 13% * 6 = 2340.00 ج.م
        $this->assertEquals(2340.00, (float) $previewRes->json('total_required_amount'));
    }

    /**
     * اختبار أن تقسيم فترات الإجازة وتدرج الأجور يتقيد بدقة بتواريخ السريان المسجلة للأجر الجديد (مثل 01/01/2027)
     */
    public function test_segment_leave_periods_accurately_snaps_to_salary_effective_dates(): void
    {
        // 1. تسجيل أجر ساري حتى نهاية 2026 وأجر جديد يبدأ سريانه في 01/01/2027
        $this->member->salaries()->create([
            'basic_salary' => 2634.20,
            'effective_from' => '2026-01-01',
            'effective_date' => '2026-01-01',
            'effective_to' => '2026-12-31',
            'salary_date' => '2026-01-01',
            'notes' => 'أجر 2026',
        ]);

        $this->member->salaries()->create([
            'basic_salary' => 2726.40,
            'effective_from' => '2027-01-01',
            'effective_date' => '2027-01-01',
            'effective_to' => null,
            'salary_date' => '2027-01-01',
            'notes' => 'أجر 2027 الجديد',
        ]);

        // 2. طلب إجازة لمدة 12 شهراً من 2026-09-29 إلى 2027-09-28
        $periods = MemberUnpaidLeaveController::segmentLeavePeriods($this->member, '2026-09-29', '2027-09-28');

        $this->assertCount(2, $periods);

        // الفترة الأولى: تنتهي بالضبط في 2026-12-31 وتغطي 3 شهور بأجر 2634.20
        $this->assertEquals('2026-09-29', $periods[0]['start_date']);
        $this->assertEquals('2026-12-31', $periods[0]['end_date']);
        $this->assertEquals(3, $periods[0]['months_count']);
        $this->assertEquals(2634.20, $periods[0]['basic_salary']);

        // الفترة الثانية: تبدأ بالضبط في 2027-01-01 (تاريخ سريان الأجر الجديد) وتغطي 9 شهور بأجر 2726.40
        $this->assertEquals('2027-01-01', $periods[1]['start_date']);
        $this->assertEquals('2027-09-28', $periods[1]['end_date']);
        $this->assertEquals(9, $periods[1]['months_count']);
        $this->assertEquals(2726.40, $periods[1]['basic_salary']);

        // التحقق من أن مجموع الشهور = 12 شهراً بالضبط
        $this->assertEquals(12, $periods[0]['months_count'] + $periods[1]['months_count']);
    }

    public function test_recalculate_unpaid_leave_updates_breakdown_and_amounts(): void
    {
        // 1. تسجيل رواتب متدرجة للعضو
        $this->member->salaries()->create([
            'basic_salary' => 2634.20,
            'effective_from' => '2026-01-01',
            'effective_to' => '2026-12-31',
            'salary_date' => '2026-01-01',
        ]);
        $this->member->salaries()->create([
            'basic_salary' => 2726.40,
            'effective_from' => '2027-01-01',
            'effective_to' => null,
            'salary_date' => '2027-01-01',
        ]);

        // 2. إنشاء إجازة بدون مرتب بقيم قديمة غير محدثة
        $leave = MemberUnpaidLeave::create([
            'member_id' => $this->member->id,
            'request_number' => 'UL-2026-9999',
            'leave_type' => 'إجازة خاصة بدون مرتب',
            'start_date' => '2026-09-29',
            'end_date' => '2027-09-28',
            'months_count' => 12,
            'periods_breakdown' => [],
            'basic_salary' => 2634.20,
            'contribution_percentage' => 13.00,
            'monthly_subscription_amount' => 342.45,
            'base_amount' => 4109.40,
            'total_required_amount' => 4109.40,
            'paid_amount' => 0.00,
            'remaining_amount' => 4109.40,
            'payment_status' => 'unpaid',
        ]);

        // 3. استدعاء مسار إعادة الاحتساب
        $response = $this->post(route('unpaid_leaves.recalculate', $leave->id));
        $response->assertRedirect();
        $response->assertSessionHas('success');

        $leave->refresh();
        $this->assertCount(2, $leave->periods_breakdown);
        $this->assertEquals(3, $leave->periods_breakdown[0]['months_count']);
        $this->assertEquals(9, $leave->periods_breakdown[1]['months_count']);
        $this->assertEquals(4217.22, (float) $leave->total_required_amount);
        $this->assertEquals(4217.22, (float) $leave->remaining_amount);

        // 4. لا يسمح بإعادة احتساب إجازة مسددة
        $leave->update(['paid_amount' => 1000.00, 'payment_status' => 'partially_paid']);
        $resPaid = $this->post(route('unpaid_leaves.recalculate', $leave->id));
        $resPaid->assertSessionHasErrors('error');
    }

    public function test_unpaid_leave_store_validates_periods_breakdown_and_penalty_rates(): void
    {
        // 1. Negative delay_penalty_rate is rejected
        $response1 = $this->post(route('unpaid_leaves.store'), [
            'member_id' => $this->member->id,
            'start_date' => '2026-10-15',
            'end_date' => '2027-10-14',
            'has_delay_penalty' => true,
            'delay_penalty_rate' => -5,
        ]);
        $response1->assertSessionHasErrors(['delay_penalty_rate']);

        // 2. Periods breakdown with invalid month (15) or negative amount
        $response2 = $this->post(route('unpaid_leaves.store'), [
            'member_id' => $this->member->id,
            'start_date' => '2026-10-15',
            'end_date' => '2027-10-14',
            'periods_breakdown' => [
                ['month' => 15, 'year' => 2026, 'amount' => -100],
            ],
        ]);
        $response2->assertSessionHasErrors(['periods_breakdown.0.month', 'periods_breakdown.0.amount']);

        // 3. Malformed JSON string for periods_breakdown
        $response3 = $this->post(route('unpaid_leaves.store'), [
            'member_id' => $this->member->id,
            'start_date' => '2026-10-15',
            'end_date' => '2027-10-14',
            'periods_breakdown' => 'invalid_not_json',
        ]);
        $response3->assertSessionHasErrors(['periods_breakdown']);
    }

    public function test_unpaid_leaves_index_does_not_crash_when_member_is_missing(): void
    {
        $leave = MemberUnpaidLeave::create([
            'member_id' => $this->member->id,
            'request_number' => 'LEAVE-ORPHAN-01',
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
            'total_months' => 12,
            'basic_salary' => 3000,
            'contribution_percentage' => 7.00,
            'monthly_subscription_amount' => 210,
            'total_required_amount' => 2520,
            'paid_amount' => 0,
            'remaining_amount' => 2520,
            'payment_status' => 'unpaid',
            'has_delay_penalty' => false,
            'has_investment_return' => false,
        ]);

        $leave->setRelation('member', null);
        $paginator = new \Illuminate\Pagination\LengthAwarePaginator([$leave], 1, 15);

        $view = $this->view('unpaid_leaves.index', [
            'errors' => new \Illuminate\Support\ViewErrorBag(),
            'leaves' => $paginator,
            'metrics' => [
                'total_count' => 1,
                'total_required' => 2520,
                'total_paid' => 0,
                'total_remaining' => 2520,
                'paid_count' => 0,
                'partially_paid_count' => 0,
                'unpaid_count' => 1,
            ],
            'years' => [2026],
            'banks' => [],
        ]);

        $view->assertSee('عضو غير مسجل (معرف: ' . $leave->member_id . ')');
        $view->assertSee('كود: --- | قومي: ---');
    }

    public function test_unpaid_leave_print_view_renders_successfully_even_with_missing_period_dates(): void
    {
        $leave = MemberUnpaidLeave::create([
            'member_id' => $this->member->id,
            'request_number' => 'UL-TEST-PRINT-01',
            'leave_type' => 'إجازة خاصة بدون مرتب',
            'start_date' => '2026-11-01',
            'end_date' => '2027-04-30',
            'months_count' => 6,
            'periods_breakdown' => [
                [
                    'basic_salary' => 2500.0,
                    'contribution_percentage' => 15.5,
                    'monthly_amount' => 387.5,
                    'months_count' => 2,
                    'subtotal' => 775.0,
                    // start_date and end_date omitted deliberately
                ],
                [
                    'basic_salary' => 2600.0,
                    'contribution_percentage' => 15.5,
                    'monthly_amount' => 403.0,
                    'months_count' => 4,
                    'subtotal' => 1612.0,
                ],
            ],
            'basic_salary' => 2500.0,
            'contribution_percentage' => 15.5,
            'monthly_subscription_amount' => 387.5,
            'base_amount' => 2387.0,
            'total_required_amount' => 2387.0,
            'remaining_amount' => 2387.0,
            'payment_status' => 'unpaid',
            'created_by' => $this->user->id,
        ]);

        $response = $this->get(route('unpaid_leaves.print', $leave->id));
        $response->assertOk();
        $response->assertSee('UL-TEST-PRINT-01');
        $response->assertSee('2026/11/01');
    }

    public function test_segment_leave_periods_captures_salary_increase_effective_towards_month_end(): void
    {
        $this->member->salaries()->create([
            'basic_salary' => 3234.55,
            'effective_from' => '2025-01-01',
            'effective_to' => '2025-07-29',
            'effective_date' => '2025-01-01',
            'salary_date' => '2025-01-01',
            'notes' => 'الاجر الوظيفي في 01-07-2023 + 3%',
        ]);

        $this->member->salaries()->create([
            'basic_salary' => 3454.37,
            'effective_from' => '2025-07-30',
            'effective_to' => '2025-12-31',
            'effective_date' => '2025-07-30',
            'salary_date' => '2024-07-01',
            'notes' => 'الاجر الوظيفي في 01-07-2024',
        ]);

        $periods = MemberUnpaidLeaveController::segmentLeavePeriods($this->member, '2025-05-08', '2025-08-08');

        $this->assertCount(2, $periods);

        $this->assertEquals('2025-05-08', $periods[0]['start_date']);
        $this->assertEquals('2025-07-29', $periods[0]['end_date']);
        $this->assertEquals(2, $periods[0]['months_count']);
        $this->assertEquals(3234.55, $periods[0]['basic_salary']);

        $this->assertEquals('2025-07-30', $periods[1]['start_date']);
        $this->assertEquals('2025-08-08', $periods[1]['end_date']);
        $this->assertEquals(1, $periods[1]['months_count']);
        $this->assertEquals(3454.37, $periods[1]['basic_salary']);

        $response = $this->get(route('unpaid_leaves.preview_calculation', [
            'member_id' => $this->member->id,
            'start_date' => '2025-05-08',
            'end_date' => '2025-08-08',
        ]));

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'is_multi_period' => true,
            'months_count' => 3,
        ]);
    }
}

