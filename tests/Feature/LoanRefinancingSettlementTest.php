<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Bank;
use App\Models\Check;
use App\Models\Checkbook;
use App\Models\JournalEntry;
use App\Models\Loan;
use App\Models\LoanMemo;
use App\Models\LoanSettlement;
use App\Models\Member;
use App\Models\User;
use App\Models\Voucher;
use App\Services\AccountingService;
use App\Services\FundConfigService;
use App\Services\LoanApprovalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoanRefinancingSettlementTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $checker;
    protected Bank $bank;
    protected Checkbook $checkbook;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. حسابات الدليل المحاسبي
        Account::firstOrCreate(['code' => '1101'], ['name' => 'البنك الأهلي المصري', 'type' => 'asset']);
        Account::firstOrCreate(['code' => '1103'], ['name' => 'قروض وسلف الأعضاء', 'type' => 'asset']);
        Account::firstOrCreate(['code' => '4104'], ['name' => 'عوائد سلف وقروض الأعضاء', 'type' => 'revenue']);
        Account::firstOrCreate(['code' => '4105'], ['name' => 'غرامات وفوائد التأخير', 'type' => 'revenue']);

        // 2. مستخدمين للميكر/تشيكر
        $this->admin = $this->createSuperAdmin();
        $this->checker = $this->createSuperAdmin();

        // 3. بنك ودفتر شيكات
        $this->bank = Bank::create([
            'name' => 'البنك الأهلي المصري - حساب الصندوق',
            'account_number' => '1234567890',
            'branch' => 'الفرع الرئيسي',
            'account_type' => 'جاري',
            'iban' => 'EG99MISR0000000000001',
            'current_balance' => 5000000,
        ]);

        $this->checkbook = Checkbook::create([
            'bank_id' => $this->bank->id,
            'bank_name' => 'البنك الأهلي المصري',
            'book_number' => 'CB-2026-01',
            'start_check_number' => '1001',
            'end_check_number' => '1050',
            'total_checks' => 50,
            'status' => 'active',
            'received_date' => now()->format('Y-m-d'),
        ]);

        for ($i = 1001; $i <= 1020; $i++) {
            Check::create([
                'bank_id' => $this->bank->id,
                'checkbook_id' => $this->checkbook->id,
                'check_number' => (string) $i,
                'status' => 'available',
            ]);
        }
    }

    /**
     * اختبار سيناريو القضية الواقعية:
     * عضو لديه قرض نشط بقيمة 20,000 ج.م على 36 شهراً، سدد منه 11 شهراً،
     * ويرغب في إعادة التمويل بقرض جديد قيمته 22,000 ج.م مع إسقاط الفوائد المستقبلية وصرف صافي الشيك.
     */
    public function test_member_with_active_loan_can_apply_for_refinancing_and_net_rollover(): void
    {
        $this->actingAs($this->admin);

        $member = Member::create([
            'national_id' => '29001011234567',
            'name' => 'أحمد إبراهيم المتولي',
            'hiring_date' => '2010-01-01',
            'join_date' => '2010-01-01',
            'birth_date' => '1985-05-15',
            'membership_status' => 'active',
            'basic_salary' => 8500,
        ]);

        // اشتراكات كافية تسمح باقتراض حتى 25,000 ج.م
        for ($m = 1; $m <= 36; $m++) {
            \DB::table('monthly_subscriptions')->insert([
                'member_id' => $member->id,
                'year' => 2023 + intdiv($m - 1, 12),
                'month' => (($m - 1) % 12) + 1,
                'basic_salary' => 8500,
                'deduction_percentage' => 5,
                'subscription_amount' => 1000,
                'is_paid' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // إنشاء القرض الأول النشط (20,000 ج.م على 36 شهراً بفائدة 12.5% سنوياً = 27,500 إجمالي)
        $activeLoan = Loan::create([
            'member_id' => $member->id,
            'total_paid_subscriptions' => 36000,
            'allowed_loan_amount' => 27000,
            'requested_loan_amount' => 20000,
            'loan_amount' => 20000,
            'interest_rate' => 12.5,
            'duration_months' => 36,
            'total_amount_with_interest' => 27500,
            'monthly_installment' => 763.89,
            'first_installment' => 763.85,
            'loan_date' => '2025-11-01',
            'status' => 'active',
            'created_by' => $this->admin->id,
        ]);

        // توليد أقساط القرض النشط: 11 قسطاً مسدداً و25 قسطاً غير مسدد
        for ($i = 1; $i <= 36; $i++) {
            $isPaid = ($i <= 11);
            $activeLoan->installments()->create([
                'member_id' => $member->id,
                'installment_number' => $i,
                'due_date' => date('Y-m-d', strtotime("2025-11-01 +{$i} months")),
                'principal_amount' => 555.56,
                'interest_amount' => 208.33,
                'total_amount' => 763.89,
                'paid_amount' => $isPaid ? 763.89 : 0,
                'is_paid' => $isPaid,
                'paid_at' => $isPaid ? '2026-10-15' : null,
                'status' => $isPaid ? 'paid' : 'pending',
            ]);
        }

        // 1. فحص شاشة تقديم طلب القرض (create): يجب أن تعرض بطاقة إعادة التمويل
        $responseCreate = $this->get(route('loans.create', ['member' => $member->id]));
        $responseCreate->assertStatus(200);
        $responseCreate->assertSee('إعادة تمويل وسداد معجل بمقاصة');
        $responseCreate->assertSee('تفعيل إعادة التمويل والمقاصة اللحظية');

        // أصل الدين المتبقي لـ 25 قسطاً: 25 * 555.56 = 13889.00
        $unpaidPrincipal = round(25 * 555.56, 2);

        // 2. إرسال طلب القرض الجديد (22,000 ج.م مع تفعيل إعادة التمويل والمقاصة)
        $responseStore = $this->post(route('loans.store'), [
            'member_id' => $member->id,
            'requested_loan_amount' => 22000,
            'duration_months' => 24,
            'loan_date' => date('Y-m-d'),
            'is_refinance' => 1,
            'settled_loan_id' => $activeLoan->id,
        ]);

        $responseStore->assertRedirect(route('loans.approvals'));
        $responseStore->assertSessionHas('success');

        // التحقق من إنشاء القرض بحالة انتظار مع بيانات المقاصة
        $newLoan = Loan::where('member_id', $member->id)->where('status', 'pending')->first();
        $this->assertNotNull($newLoan);
        $this->assertTrue((bool) $newLoan->is_refinance);
        $this->assertEquals($activeLoan->id, $newLoan->settled_loan_id);
        $this->assertEquals($unpaidPrincipal, (float) $newLoan->settlement_amount);
        $this->assertEquals($unpaidPrincipal, (float) $newLoan->settlement_principal);
        $this->assertEquals(round(22000 - $unpaidPrincipal, 2), (float) $newLoan->net_disbursed_amount);

        // 3. اعتماد وصرف القرض بموجب سند صرف وشيك بالصافي
        $this->actingAs($this->checker);
        $approvalService = app(LoanApprovalService::class);

        $result = $approvalService->approveSingleLoan(
            loan: $newLoan,
            approverId: $this->checker->id,
            paymentMethod: 'cheque',
            checkbookId: $this->checkbook->id
        );

        $this->assertNotNull($result['check']);
        // التحقق من أن الشيك تم تحريره بصافي المبلغ حصراً وليس بإجمالي القرض
        $this->assertEquals((float) $newLoan->net_disbursed_amount, (float) $result['check']->amount);
        $this->assertTrue(in_array($result['check']->status, ['used', 'issued'], true));

        // التحقق من اكتمال القرض القديم وتسوية كافة أقساطه
        $activeLoan->refresh();
        $this->assertEquals('completed', $activeLoan->status);
        $this->assertEquals(0, $activeLoan->installments()->where('is_paid', false)->count());

        // التحقق من إنشاء سجل المخالصة الرسمية
        $settlement = LoanSettlement::where('loan_id', $activeLoan->id)->first();
        $this->assertNotNull($settlement);
        $this->assertEquals($unpaidPrincipal, (float) $settlement->total_amount);

        // التحقق من القيد المحاسبي المزدوج المركب
        $journalEntry = $result['journal_entry'];
        $this->assertNotNull($journalEntry);

        // فحص توازن القيد الصارم
        $totalDebit = $journalEntry->lines->sum('debit');
        $totalCredit = $journalEntry->lines->sum('credit');
        $this->assertEquals(22000.00, (float) $totalDebit);
        $this->assertEquals(22000.00, (float) $totalCredit);
        $this->assertEquals((float) $totalDebit, (float) $totalCredit);

        // التحقق من سطور القيد:
        // مدين: 1103 (قروض وسلف الأعضاء - القرض الجديد) = 22000
        $newLoanDebit = $journalEntry->lines->where('account_id', fund_account('loans_asset', '1103')->id)->where('debit', '>', 0)->first();
        $this->assertNotNull($newLoanDebit);
        $this->assertEquals(22000.00, (float) $newLoanDebit->debit);

        // دائن: 1103 (تسوية أصل القرض القديم) = 13889.00
        $oldLoanCredit = $journalEntry->lines->where('account_id', fund_account('loans_asset', '1103')->id)->where('credit', '>', 0)->first();
        $this->assertNotNull($oldLoanCredit);
        $this->assertEquals($unpaidPrincipal, (float) $oldLoanCredit->credit);

        // دائن: 1101 (البنك - صافي الشيك المنصرف) = 8111.00
        $bankCredit = $journalEntry->lines->where('account_id', fund_account('default_bank', '1101')->id)->where('credit', '>', 0)->first();
        $this->assertNotNull($bankCredit);
        $this->assertEquals((float) $newLoan->net_disbursed_amount, (float) $bankCredit->credit);
    }

    /**
     * اختبار رفض طلب إعادة التمويل إذا كان المبلغ المطلوب أقل من أو يساوي قيمة تسوية القرض القائم
     */
    public function test_refinancing_request_fails_if_requested_amount_is_less_than_settlement_payoff(): void
    {
        $this->actingAs($this->admin);

        $member = Member::create([
            'national_id' => '29001019999999',
            'name' => 'عضو التجربة المحظورة',
            'hiring_date' => '2010-01-01',
            'join_date' => '2010-01-01',
            'birth_date' => '1985-05-15',
            'membership_status' => 'active',
            'basic_salary' => 8500,
        ]);

        \DB::table('monthly_subscriptions')->insert([
            'member_id' => $member->id,
            'year' => 2025,
            'month' => 1,
            'basic_salary' => 8500,
            'deduction_percentage' => 5,
            'subscription_amount' => 20000,
            'is_paid' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $activeLoan = Loan::create([
            'member_id' => $member->id,
            'total_paid_subscriptions' => 20000,
            'allowed_loan_amount' => 15000,
            'requested_loan_amount' => 10000,
            'loan_amount' => 10000,
            'interest_rate' => 12.5,
            'duration_months' => 12,
            'total_amount_with_interest' => 11250,
            'monthly_installment' => 937.5,
            'loan_date' => '2026-01-01',
            'status' => 'active',
            'created_by' => $this->admin->id,
        ]);

        // أقساط غير مسددة بقيمة أصل 10,000 ج.م
        for ($i = 1; $i <= 12; $i++) {
            $activeLoan->installments()->create([
                'member_id' => $member->id,
                'installment_number' => $i,
                'due_date' => date('Y-m-d', strtotime("2026-01-01 +{$i} months")),
                'principal_amount' => 833.33,
                'interest_amount' => 104.17,
                'total_amount' => 937.5,
                'paid_amount' => 0,
                'is_paid' => false,
                'status' => 'pending',
            ]);
        }

        // محاولة طلب 5,000 ج.م فقط (أقل من التسوية 10,000)
        $response = $this->post(route('loans.store'), [
            'member_id' => $member->id,
            'requested_loan_amount' => 5000,
            'duration_months' => 12,
            'loan_date' => date('Y-m-d'),
            'is_refinance' => 1,
            'settled_loan_id' => $activeLoan->id,
        ]);

        $response->assertSessionHasErrors(['error']);
        $this->assertEquals(1, Loan::where('member_id', $member->id)->count());
    }

    /**
     * اختبار الشفافية في واجهات العرض والطباعة
     */
    public function test_refinancing_details_are_rendered_transparently_in_views(): void
    {
        $this->actingAs($this->admin);

        $member = Member::create([
            'national_id' => '29001018888888',
            'name' => 'محمد سعيد الشربيني',
            'hiring_date' => '2012-01-01',
            'join_date' => '2012-01-01',
            'birth_date' => '1987-03-20',
            'membership_status' => 'active',
            'basic_salary' => 9000,
        ]);

        $oldLoan = Loan::create([
            'member_id' => $member->id,
            'total_paid_subscriptions' => 20000,
            'allowed_loan_amount' => 15000,
            'requested_loan_amount' => 10000,
            'loan_amount' => 10000,
            'interest_rate' => 12.5,
            'duration_months' => 12,
            'total_amount_with_interest' => 11250,
            'monthly_installment' => 937.5,
            'loan_date' => '2025-05-01',
            'status' => 'completed',
            'created_by' => $this->admin->id,
        ]);

        $refinancingLoan = Loan::create([
            'member_id' => $member->id,
            'total_paid_subscriptions' => 30000,
            'allowed_loan_amount' => 22500,
            'requested_loan_amount' => 20000,
            'loan_amount' => 20000,
            'interest_rate' => 12.5,
            'duration_months' => 24,
            'total_amount_with_interest' => 25000,
            'monthly_installment' => 1041.67,
            'loan_date' => '2026-05-01',
            'status' => 'active',
            'is_refinance' => true,
            'settled_loan_id' => $oldLoan->id,
            'settlement_amount' => 6000,
            'settlement_principal' => 6000,
            'settlement_waived_interest' => 750,
            'net_disbursed_amount' => 14000,
            'check_number' => '1005',
            'check_issue_date' => '2026-05-02',
            'created_by' => $this->admin->id,
        ]);

        // 1. شاشة show للقرض الجديد
        $responseShowNew = $this->get(route('loans.show', $refinancingLoan->id));
        $responseShowNew->assertStatus(200);
        $responseShowNew->assertSee('بيانات إعادة التمويل والمقاصة اللحظية');
        $responseShowNew->assertSee('خصم تسوية القرض السابق');
        $responseShowNew->assertSee('14,000.00');

        // 2. شاشة show للقرض القديم المسوى
        $responseShowOld = $this->get(route('loans.show', $oldLoan->id));
        $responseShowOld->assertStatus(200);
        $responseShowOld->assertSee('إقفال وتسوية القرض بمقاصة');
        $responseShowOld->assertSee('#'.$refinancingLoan->id);

        // 3. شاشة طباعة المذكرة الرسمية
        $memo = LoanMemo::create([
            'serial_number' => 'MEMO-2026-REF',
            'memo_date' => '2026-05-02',
            'status' => 'approved',
            'created_by' => $this->admin->id,
        ]);
        $refinancingLoan->update(['loan_memo_id' => $memo->id]);

        $responsePrintMemo = $this->get(route('loans.memos.print', $memo->id));
        $responsePrintMemo->assertStatus(200);
        $responsePrintMemo->assertSee('إعادة تمويل بمقاصة قرض #'.$oldLoan->id);
        $responsePrintMemo->assertSee('صافي مبالغ الشيكات المنصرفة');
    }
}
