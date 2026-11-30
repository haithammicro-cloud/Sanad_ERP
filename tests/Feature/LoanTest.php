<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Bank;
use App\Models\Check;
use App\Models\Checkbook;
use App\Models\FinancialPeriod;
use App\Models\JournalEntry;
use App\Models\Loan;
use App\Models\LoanInstallment;
use App\Models\LoanMemo;
use App\Models\LoanSettlement;
use App\Models\Member;
use App\Models\Role;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LoanTest extends TestCase
{
    use RefreshDatabase;

    public function test_loan_request_uses_the_2026_duration_and_annual_cost_rules(): void
    {
        $member = Member::create([
            'national_id' => '29001011234567',
            'name' => 'عضو اختبار',
            'hiring_date' => '2020-01-01',
            'join_date' => '2020-01-01',
            'birth_date' => '1990-01-01',
        ]);

        DB::table('monthly_subscriptions')->insert([
            'member_id' => $member->id,
            'month' => 1,
            'year' => 2026,
            'basic_salary' => 10000,
            'deduction_percentage' => 5,
            'subscription_amount' => 1500,
            'is_paid' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->post(route('loans.store'), [
            'member_id' => $member->id,
            'requested_loan_amount' => 1000,
            'duration_months' => 24,
            'loan_date' => '2026-09-04',
        ]);

        $response->assertRedirectToRoute('loans.approvals');
        $this->assertDatabaseHas('loans', [
            'member_id' => $member->id,
            'requested_loan_amount' => 1000,
            'total_amount_with_interest' => 1250,
            'status' => 'pending',
        ]);
    }

    public function test_accelerated_settlement_can_exclude_future_interest_and_fund_delay_penalty(): void
    {
        $loan = $this->createActiveLoan();

        $this->get(route('loans.settlement.form', $loan))->assertOk();

        $response = $this->post(route('loans.settle', $loan), [
            'settlement_date' => '2026-09-04',
            'include_future_interest' => false,
            'delay_penalty_responsibility' => 'fund',
            'payment_method' => 'cash',
        ]);

        $response->assertRedirectToRoute('loans.index');
        $settlement = LoanSettlement::firstOrFail();

        $this->get(route('loans.settlement.show', $settlement))->assertOk();

        $this->assertSame(600.0, $settlement->total_amount);
        $this->assertSame(0.0, $settlement->future_interest_amount);
        $this->assertSame(0.0, $settlement->delay_penalty_amount);
        $this->assertNotNull($settlement->voucher_id);
        $this->assertDatabaseHas('vouchers', [
            'id' => $settlement->voucher_id,
            'type' => 'receipt',
            'amount' => 600,
        ]);
        $this->assertDatabaseHas('loans', ['id' => $loan->id, 'status' => 'completed']);
        $this->assertSame(0, LoanInstallment::where('loan_id', $loan->id)->where('status', '!=', 'paid')->count());
    }

    public function test_accelerated_settlement_can_include_future_interest_and_member_delay_penalty(): void
    {
        $loan = $this->createActiveLoan();

        $this->post(route('loans.settle', $loan), [
            'settlement_date' => '2026-09-04',
            'include_future_interest' => true,
            'delay_penalty_responsibility' => 'member',
            'payment_method' => 'bank_transfer',
        ])->assertRedirectToRoute('loans.index');

        $settlement = LoanSettlement::firstOrFail();

        $this->assertSame(685.0, $settlement->total_amount);
        $this->assertSame(60.0, $settlement->future_interest_amount);
        $this->assertSame(25.0, $settlement->delay_penalty_amount);
        $this->assertSame('accelerated_settlement_v1', $settlement->rule_version);
        $this->assertSame(685.0, Voucher::findOrFail($settlement->voucher_id)->amount);
        $this->assertSame(685.0, (float) $settlement->snapshot['amounts']['total']);
    }

    public function test_accelerated_settlement_with_custom_exempt_months_deduces_charged_months_and_amounts(): void
    {
        $loan = $this->createActiveLoan(); // 2 installments, each 300 principal + 30 interest, first has 25 penalty

        $this->post(route('loans.settle', $loan), [
            'settlement_date' => '2026-09-04',
            'include_future_interest' => true,
            'exempt_months' => 1, // 1 month exempt out of 2 => 1 month charged
            'delay_penalty_responsibility' => 'member',
            'payment_method' => 'bank_transfer',
        ])->assertRedirectToRoute('loans.index');

        $settlement = LoanSettlement::firstOrFail();

        $this->assertSame(2, $settlement->total_remaining_months);
        $this->assertSame(1, $settlement->exempt_months);
        $this->assertSame(1, $settlement->interest_paid_months);
        $this->assertSame(600.0, $settlement->unpaid_principal_amount);
        $this->assertSame(30.0, $settlement->future_interest_amount); // 1 month charged
        $this->assertSame(30.0, $settlement->waived_interest_amount); // 1 month waived
        $this->assertSame(25.0, $settlement->delay_penalty_amount);
        $this->assertSame(655.0, $settlement->total_amount); // 600 + 30 + 25

        $this->get(route('loans.settlement.show', $settlement))
            ->assertOk()
            ->assertSee('عدد أشهر الإعفاء المعتمدة من الفوائد')
            ->assertSee('1 شهراً (معفاة)')
            ->assertSee('1 شهراً (محصلة)');
    }

    public function test_accelerated_settlement_creates_balanced_journal_entry(): void
    {
        $loan = $this->createActiveLoan();

        $this->post(route('loans.settle', $loan), [
            'settlement_date' => '2026-09-04',
            'include_future_interest' => true,
            'delay_penalty_responsibility' => 'member',
            'payment_method' => 'bank_transfer',
        ])->assertRedirectToRoute('loans.index');

        $settlement = LoanSettlement::firstOrFail();

        $this->assertNotNull($settlement->journal_entry_id);
        $journalEntry = JournalEntry::where('reference_type', LoanSettlement::class)
            ->where('reference_id', $settlement->id)
            ->firstOrFail();

        $this->assertEquals('posted', $journalEntry->status);
        $this->assertEquals(685.0, (float) $journalEntry->lines()->sum('debit'));
        $this->assertEquals(685.0, (float) $journalEntry->lines()->sum('credit'));
        $this->assertDatabaseHas('journal_entry_lines', [
            'journal_entry_id' => $journalEntry->id,
            'credit' => 600.0,
        ]);
        $this->assertDatabaseHas('journal_entry_lines', [
            'journal_entry_id' => $journalEntry->id,
            'credit' => 60.0,
        ]);
        $this->assertDatabaseHas('journal_entry_lines', [
            'journal_entry_id' => $journalEntry->id,
            'credit' => 25.0,
        ]);
    }

    private function createActiveLoan(): Loan
    {
        $member = Member::create([
            'national_id' => (string) random_int(29001010000000, 29001019999999),
            'name' => 'عضو سداد معجل',
            'hiring_date' => '2020-01-01',
            'join_date' => '2020-01-01',
            'birth_date' => '1990-01-01',
        ]);

        $loan = Loan::create([
            'member_id' => $member->id,
            'total_paid_subscriptions' => 1000,
            'allowed_loan_amount' => 750,
            'requested_loan_amount' => 600,
            'interest_rate' => 12.5,
            'duration_months' => 2,
            'total_amount_with_interest' => 660,
            'monthly_installment' => 330,
            'first_installment' => 330,
            'loan_date' => '2026-07-04',
            'status' => 'active',
        ]);

        LoanInstallment::create([
            'loan_id' => $loan->id,
            'member_id' => $member->id,
            'installment_number' => 1,
            'principal_amount' => 300,
            'interest_amount' => 30,
            'delay_penalty' => 25,
            'due_date' => '2026-08-04',
            'status' => 'delayed',
        ]);
        LoanInstallment::create([
            'loan_id' => $loan->id,
            'member_id' => $member->id,
            'installment_number' => 2,
            'principal_amount' => 300,
            'interest_amount' => 30,
            'delay_penalty' => 0,
            'due_date' => '2026-09-04',
            'status' => 'pending',
        ]);

        return $loan;
    }

    public function test_approve_memo_issues_checks_vouchers_and_double_entry_journals(): void
    {
        $bankAccount = Account::create(['code' => '1101', 'name' => 'البنك', 'type' => 'asset', 'is_active' => true]);
        $loanAccount = Account::create(['code' => '1103', 'name' => 'قروض وسلف الأعضاء', 'type' => 'asset', 'is_active' => true]);

        $bank = Bank::create([
            'name' => 'البنك الأهلي',
            'branch' => 'الفرع الرئيسي',
            'account_type' => 'current',
            'account_number' => '123456789',
            'iban' => 'EG1234567890123456789012345',
            'current_balance' => 100000,
        ]);

        $checkbook = Checkbook::create([
            'bank_id' => $bank->id,
            'bank_name' => 'البنك الأهلي',
            'book_number' => 'CH-2026',
            'start_check_number' => '1001',
            'end_check_number' => '1005',
            'total_checks' => 5,
            'status' => 'active',
        ]);

        $check = Check::create([
            'bank_id' => $bank->id,
            'checkbook_id' => $checkbook->id,
            'check_number' => '1001',
            'status' => 'available',
        ]);

        $memo = LoanMemo::create([
            'serial_number' => '2026-09-001',
            'memo_date' => '2026-09-10',
            'status' => 'draft',
        ]);

        $member = Member::create([
            'national_id' => '29001011234567',
            'name' => 'عضو مستفيد من القرض',
            'birth_date' => '1990-01-01',
            'basic_salary' => 10000,
        ]);

        $loan = Loan::create([
            'loan_memo_id' => $memo->id,
            'member_id' => $member->id,
            'total_paid_subscriptions' => 5000,
            'allowed_loan_amount' => 5000,
            'requested_loan_amount' => 4000,
            'interest_rate' => 10,
            'duration_months' => 12,
            'total_amount_with_interest' => 4400,
            'monthly_installment' => 366.67,
            'first_installment' => 366.67,
            'loan_date' => '2026-09-10',
            'status' => 'pending',
        ]);

        $response = $this->post(route('loans.memos.approve', $memo->id), [
            'checkbook_id' => $checkbook->id,
        ]);

        $response->assertRedirect();

        // 1. Check check status (issued in treasury under 5-stage lifecycle)
        $this->assertTrue(in_array($check->fresh()->status, ['used', 'issued'], true));

        // 2. Check loan status and check number
        $loan->refresh();
        $this->assertSame('approved', $loan->status);
        $this->assertSame('1001', $loan->check_number);

        // 3. Check Voucher created (payment voucher)
        $voucher = Voucher::where('member_id', $member->id)->where('type', 'payment')->first();
        $this->assertNotNull($voucher);
        $this->assertEquals(4000, $voucher->amount);
        $this->assertStringContainsString('1001', $voucher->notes);

        // 4. Check Double-entry Journal Entry created
        $entry = JournalEntry::where('reference_type', Loan::class)->where('reference_id', $loan->id)->first();
        $this->assertNotNull($entry);
        $this->assertCount(2, $entry->lines);

        $loanLine = $entry->lines->firstWhere('account_id', $loanAccount->id);
        $this->assertEquals(4000, $loanLine->debit);
        $this->assertEquals(0, $loanLine->credit);

        $bankLine = $entry->lines->firstWhere('account_id', $bankAccount->id);
        $this->assertEquals(0, $bankLine->debit);
        $this->assertEquals(4000, $bankLine->credit);

        // 5. Check installments generated
        $this->assertCount(12, $loan->installments);
    }

    public function test_loan_can_be_rejected_and_status_is_set_to_rejected(): void
    {
        $member = Member::create([
            'national_id' => '29001011234599',
            'name' => 'عضو مرفوض',
            'birth_date' => '1990-01-01',
        ]);

        $loan = Loan::create([
            'member_id' => $member->id,
            'requested_loan_amount' => 5000,
            'duration_months' => 12,
            'loan_date' => '2026-09-01',
            'total_paid_subscriptions' => 10000,
            'allowed_loan_amount' => 7500,
            'interest_rate' => 12.5,
            'total_amount_with_interest' => 5625,
            'monthly_installment' => 468.75,
            'status' => 'pending',
        ]);

        $response = $this->post(route('loans.reject', $loan->id));
        $response->assertRedirectToRoute('loans.approvals');

        $this->assertEquals('rejected', $loan->fresh()->status);
    }

    public function test_installment_update_sets_status_to_pending_when_not_paid(): void
    {
        $member = Member::create([
            'national_id' => '29001011234598',
            'name' => 'عضو قسط',
            'birth_date' => '1990-01-01',
        ]);

        $loan = Loan::create([
            'member_id' => $member->id,
            'requested_loan_amount' => 3000,
            'duration_months' => 6,
            'loan_date' => '2026-09-01',
            'total_paid_subscriptions' => 10000,
            'allowed_loan_amount' => 7500,
            'interest_rate' => 12.5,
            'total_amount_with_interest' => 3375,
            'monthly_installment' => 562.5,
            'status' => 'active',
        ]);

        $inst = LoanInstallment::create([
            'loan_id' => $loan->id,
            'member_id' => $member->id,
            'installment_number' => 1,
            'principal_amount' => 500,
            'interest_amount' => 62.5,
            'due_date' => '2026-10-01',
            'status' => 'paid',
            'is_paid' => true,
        ]);

        $response = $this->post(route('loans.installments.update', $inst->id), [
            'is_paid' => 0,
            'paid_amount' => 0,
        ]);

        $response->assertRedirect();
        $this->assertEquals('pending', $inst->fresh()->status);
        $this->assertFalse((bool) $inst->fresh()->is_paid);
    }

    protected function ensureLoanAccounts(): void
    {
        Account::firstOrCreate(['code' => '1101'], ['name' => 'البنك', 'type' => 'asset', 'is_active' => true]);
        Account::firstOrCreate(['code' => '1103'], ['name' => 'قروض وسلف الأعضاء', 'type' => 'asset', 'is_active' => true]);
        Account::firstOrCreate(['code' => '4104'], ['name' => 'إيراد فوائد القروض', 'type' => 'revenue', 'is_active' => true]);
        Account::firstOrCreate(['code' => '4105'], ['name' => 'إيراد غرامات التأخير', 'type' => 'revenue', 'is_active' => true]);
    }

    public function test_installment_update_with_is_paid_creates_voucher_and_balanced_journal_entry_and_completes_loan(): void
    {
        $this->ensureLoanAccounts();

        $member = Member::create([
            'national_id' => '29001011234597',
            'name' => 'عضو سداد قسط',
            'birth_date' => '1990-01-01',
        ]);

        $loan = Loan::create([
            'member_id' => $member->id,
            'requested_loan_amount' => 500,
            'duration_months' => 1,
            'loan_date' => '2026-09-01',
            'total_paid_subscriptions' => 10000,
            'allowed_loan_amount' => 7500,
            'interest_rate' => 12.5,
            'total_amount_with_interest' => 562.5,
            'monthly_installment' => 562.5,
            'status' => 'active',
        ]);

        $inst = LoanInstallment::create([
            'loan_id' => $loan->id,
            'member_id' => $member->id,
            'installment_number' => 1,
            'principal_amount' => 500,
            'interest_amount' => 62.5,
            'due_date' => '2026-10-01',
            'status' => 'pending',
            'is_paid' => false,
        ]);

        $response = $this->post(route('loans.installments.update', $inst->id), [
            'is_paid' => 1,
            'paid_amount' => 562.5,
            'penalty_amount' => 50.0,
            'paid_at' => '2026-10-15',
            'notes' => 'سداد القسط الأخير مع الغرامة',
        ]);

        $response->assertRedirect();

        $freshInst = $inst->fresh();
        $this->assertTrue((bool) $freshInst->is_paid);
        $this->assertEquals('paid', $freshInst->status);
        $this->assertNotNull($freshInst->journal_entry_id);

        // التحقق من إنشاء سند القبض
        $voucher = Voucher::where('member_id', $member->id)
            ->where('type', 'receipt')
            ->latest('id')
            ->first();
        $this->assertNotNull($voucher);
        $this->assertStringStartsWith('REC-', $voucher->voucher_number);
        $this->assertEquals(612.50, (float) $voucher->amount);

        // التحقق من إنشاء قيد اليومية المتوازن
        $entry = JournalEntry::find($freshInst->journal_entry_id);
        $this->assertNotNull($entry);
        $this->assertEquals(LoanInstallment::class, $entry->reference_type);
        $this->assertEquals($inst->id, $entry->reference_id);

        $debitTotal = (float) $entry->lines->sum('debit');
        $creditTotal = (float) $entry->lines->sum('credit');
        $this->assertEquals(612.50, $debitTotal);
        $this->assertEquals(612.50, $creditTotal);

        // التحقق من اكتمال القرض عند سداد آخر قسط
        $this->assertEquals('completed', $loan->fresh()->status);
    }

    public function test_installment_unpay_reverses_journal_entry_and_reverts_loan_status(): void
    {
        $this->ensureLoanAccounts();

        $member = Member::create([
            'national_id' => '29001011234596',
            'name' => 'عضو إلغاء سداد قسط',
            'birth_date' => '1990-01-01',
        ]);

        $loan = Loan::create([
            'member_id' => $member->id,
            'requested_loan_amount' => 500,
            'duration_months' => 1,
            'loan_date' => '2026-09-01',
            'total_paid_subscriptions' => 10000,
            'allowed_loan_amount' => 7500,
            'interest_rate' => 12.5,
            'total_amount_with_interest' => 562.5,
            'monthly_installment' => 562.5,
            'status' => 'active',
        ]);

        $inst = LoanInstallment::create([
            'loan_id' => $loan->id,
            'member_id' => $member->id,
            'installment_number' => 1,
            'principal_amount' => 500,
            'interest_amount' => 62.5,
            'due_date' => '2026-10-01',
            'status' => 'pending',
            'is_paid' => false,
        ]);

        // 1. سداد القسط أولاً
        $this->post(route('loans.installments.update', $inst->id), [
            'is_paid' => 1,
            'paid_amount' => 562.5,
        ]);

        $freshInst = $inst->fresh();
        $this->assertTrue((bool) $freshInst->is_paid);
        $originalEntryId = $freshInst->journal_entry_id;
        $this->assertNotNull($originalEntryId);

        // 2. إلغاء سداد القسط (unpay)
        $response = $this->post(route('loans.installments.update', $inst->id), [
            'is_paid' => 0,
        ]);
        $response->assertRedirect();

        $freshInstAfterUnpay = $inst->fresh();
        $this->assertFalse((bool) $freshInstAfterUnpay->is_paid);
        $this->assertEquals('pending', $freshInstAfterUnpay->status);
        $this->assertNull($freshInstAfterUnpay->journal_entry_id);

        // التحقق من عكس القيد الأصلي رسمياً
        $originalEntry = JournalEntry::find($originalEntryId);
        $this->assertEquals('reversed', $originalEntry->status);
        $this->assertNotNull($originalEntry->reversed_by_id);

        // التحقق من عودة حالة القرض إلى نشط (active) بدلاً من مكتمل
        $this->assertEquals('active', $loan->fresh()->status);
    }

    public function test_installment_update_validates_inputs(): void
    {
        $member = Member::create([
            'national_id' => '29001011234595',
            'name' => 'عضو فحص التحقق',
            'birth_date' => '1990-01-01',
        ]);

        $loan = Loan::create([
            'member_id' => $member->id,
            'requested_loan_amount' => 500,
            'duration_months' => 1,
            'loan_date' => '2026-09-01',
            'total_paid_subscriptions' => 10000,
            'allowed_loan_amount' => 7500,
            'interest_rate' => 12.5,
            'total_amount_with_interest' => 562.5,
            'monthly_installment' => 562.5,
            'status' => 'active',
        ]);

        $inst = LoanInstallment::create([
            'loan_id' => $loan->id,
            'member_id' => $member->id,
            'installment_number' => 1,
            'principal_amount' => 500,
            'interest_amount' => 62.5,
            'due_date' => '2026-10-01',
            'status' => 'pending',
            'is_paid' => false,
        ]);

        // إرسال مبلغ غير رقمي وملاحظات تتجاوز 500 حرف
        $response = $this->post(route('loans.installments.update', $inst->id), [
            'is_paid' => 1,
            'paid_amount' => 'not-numeric',
            'notes' => str_repeat('B', 600),
        ]);

        $response->assertSessionHasErrors(['paid_amount', 'notes']);
    }

    public function test_single_loan_approval_happy_path_issues_check_generates_installments_and_posts_balanced_entry(): void
    {
        $this->ensureLoanAccounts();

        $bank = Bank::create([
            'name' => 'بنك مصر',
            'branch' => 'الفرع الرئيسي',
            'account_type' => 'جاري',
            'account_number' => '1234567890',
            'iban' => 'EG123456789012345678901234567',
        ]);
        $book = Checkbook::create([
            'bank_id' => $bank->id,
            'bank_name' => 'بنك مصر',
            'book_number' => 'BK-LOAN-01',
            'start_check_number' => '5001',
            'end_check_number' => '5010',
            'total_checks' => 10,
            'status' => 'active',
        ]);
        $check = Check::create([
            'bank_id' => $bank->id,
            'checkbook_id' => $book->id,
            'check_number' => '5001',
            'status' => 'available',
        ]);

        $superRole = Role::where('name', 'super_admin')->first();
        $maker = User::factory()->create();
        $maker->roles()->syncWithoutDetaching([$superRole->id]);

        $checker = User::factory()->create();
        $checker->roles()->syncWithoutDetaching([$superRole->id]);

        $member = Member::create([
            'national_id' => '29001011234599',
            'name' => 'عضو اعتماد القرض الناجح',
            'birth_date' => '1985-05-05',
        ]);

        $loan = Loan::create([
            'member_id' => $member->id,
            'requested_loan_amount' => 3000,
            'duration_months' => 3,
            'loan_date' => '2026-10-01',
            'total_paid_subscriptions' => 12000,
            'allowed_loan_amount' => 10000,
            'interest_rate' => 10.0,
            'total_amount_with_interest' => 3300,
            'monthly_installment' => 1100,
            'status' => 'pending',
            'created_by' => $maker->id,
        ]);

        $response = $this->actingAs($checker)->post(route('loans.approve', $loan->id));

        $freshLoan = $loan->fresh();
        $this->assertEquals('active', $freshLoan->status);
        $this->assertEquals('5001', $freshLoan->check_number);

        // التحقق من تحديث حالة ورقة الشيك إلى used أو issued وفق دورة المراحل الخمس
        $freshCheck = $check->fresh();
        $this->assertTrue(in_array($freshCheck->status, ['used', 'issued'], true));

        // التحقق من توليد الأقساط بعدد شهور السداد (duration_months = 3)
        $this->assertCount(3, $freshLoan->installments);

        // التحقق من إنشاء القيد المحاسبي المتوازن الصارم
        $entry = JournalEntry::where('reference_type', Loan::class)
            ->where('reference_id', $loan->id)
            ->first();
        $this->assertNotNull($entry);
        $this->assertEquals(3000.0, (float) $entry->lines()->sum('debit'));
        $this->assertEquals(3000.0, (float) $entry->lines()->sum('credit'));

        // التحقق من ربط الشيك بالقرض (LN-03)
        $this->assertEquals($freshLoan->id, $freshCheck->payable_id);
        $this->assertEquals(Loan::class, $freshCheck->payable_type);
        $this->assertCount(1, $freshLoan->checks);

        // التحقق من إنشاء سند صرف رسمي (Voucher) مرتبط بالقيد (LN-17)
        $this->assertNotNull(Voucher::where('journal_entry_id', $entry->id)->where('type', 'payment')->first());

        // التحقق من التوجيه لصفحة طباعة السند
        $response->assertRedirect(route('accounting.voucher.print', [
            'id' => $entry->id,
            'law_text' => 'تم اعتماد وصرف القرض للعضو المذكور بموجب شيك رقم (5001) بناءً على استيفاء الشروط وتسديد الحد الأدنى من الاشتراكات المقررة باللائحة.',
        ]));
    }

    public function test_single_loan_approval_prevents_duplicate_approval_and_duplicate_journal_entry(): void
    {
        $this->ensureLoanAccounts();

        $bank = Bank::create([
            'name' => 'بنك مصر',
            'branch' => 'الفرع الرئيسي',
            'account_type' => 'جاري',
            'account_number' => '1234567891',
            'iban' => 'EG123456789012345678901234568',
        ]);
        $book = Checkbook::create([
            'bank_id' => $bank->id,
            'bank_name' => 'بنك مصر',
            'book_number' => 'BK-LOAN-02',
            'start_check_number' => '6001',
            'end_check_number' => '6010',
            'total_checks' => 10,
            'status' => 'active',
        ]);
        Check::create([
            'bank_id' => $bank->id,
            'checkbook_id' => $book->id,
            'check_number' => '6001',
            'status' => 'available',
        ]);
        Check::create([
            'bank_id' => $bank->id,
            'checkbook_id' => $book->id,
            'check_number' => '6002',
            'status' => 'available',
        ]);

        $superRole = Role::where('name', 'super_admin')->first();
        $maker = User::factory()->create();
        $maker->roles()->syncWithoutDetaching([$superRole->id]);

        $checker = User::factory()->create();
        $checker->roles()->syncWithoutDetaching([$superRole->id]);

        $member = Member::create([
            'national_id' => '29001011234598',
            'name' => 'عضو فحص منع التكرار',
            'birth_date' => '1985-05-05',
        ]);

        $loan = Loan::create([
            'member_id' => $member->id,
            'requested_loan_amount' => 2000,
            'duration_months' => 2,
            'loan_date' => '2026-10-01',
            'total_paid_subscriptions' => 12000,
            'allowed_loan_amount' => 10000,
            'interest_rate' => 10.0,
            'total_amount_with_interest' => 2200,
            'monthly_installment' => 1100,
            'status' => 'pending',
            'created_by' => $maker->id,
        ]);

        // الاعتماد الأول: ينجح
        $this->actingAs($checker)->post(route('loans.approve', $loan->id))->assertRedirect();

        $entriesCountBefore = JournalEntry::where('reference_type', Loan::class)->where('reference_id', $loan->id)->count();
        $this->assertEquals(1, $entriesCountBefore);

        // محاولة الاعتماد الثاني (إعادة إرسال أو نقرة مزدوجة): تُرفض
        $secondResponse = $this->actingAs($checker)->post(route('loans.approve', $loan->id));
        $secondResponse->assertSessionHasErrors('error');

        // لا يتم توليد أي قيد ثانٍ
        $entriesCountAfter = JournalEntry::where('reference_type', Loan::class)->where('reference_id', $loan->id)->count();
        $this->assertEquals(1, $entriesCountAfter);

        // الشيك الثاني يبقى متاحاً ولا يُستهلك
        $check2 = Check::where('check_number', '6002')->first();
        $this->assertEquals('available', $check2->status);
    }

    public function test_loan_deletion_reverses_disbursement_and_installments_and_passes_check_7(): void
    {
        $this->ensureLoanAccounts();

        FinancialPeriod::firstOrCreate(
            ['year' => 2026],
            ['starts_at' => '2026-01-01', 'ends_at' => '2026-12-31', 'status' => 'open']
        );

        $bank = Bank::create([
            'name' => 'بنك مصر فرع الدقي',
            'branch' => 'الدقي',
            'account_type' => 'جاري',
            'account_number' => '99887766',
            'iban' => 'EG998877661122334455667788',
        ]);
        $book = Checkbook::create([
            'bank_id' => $bank->id,
            'bank_name' => 'بنك مصر',
            'book_number' => 'BK-DEL-01',
            'start_check_number' => '7001',
            'end_check_number' => '7010',
            'total_checks' => 10,
            'status' => 'active',
        ]);
        $check = Check::create([
            'bank_id' => $bank->id,
            'checkbook_id' => $book->id,
            'check_number' => '7001',
            'status' => 'available',
        ]);

        $superRole = Role::where('name', 'super_admin')->first();
        $maker = User::factory()->create();
        $maker->roles()->syncWithoutDetaching([$superRole->id]);

        $checker = User::factory()->create();
        $checker->roles()->syncWithoutDetaching([$superRole->id]);

        $member = Member::create([
            'national_id' => '29001011234501',
            'name' => 'عضو فحص حذف القرض',
            'birth_date' => '1985-05-05',
        ]);

        $loan = Loan::create([
            'member_id' => $member->id,
            'requested_loan_amount' => 1000,
            'duration_months' => 2,
            'loan_date' => '2026-08-01',
            'total_paid_subscriptions' => 12000,
            'allowed_loan_amount' => 10000,
            'interest_rate' => 10.0,
            'total_amount_with_interest' => 1100,
            'monthly_installment' => 550,
            'status' => 'pending',
            'created_by' => $maker->id,
        ]);

        // 1. اعتماد وصرف القرض
        $this->actingAs($checker)->post(route('loans.approve', $loan->id))->assertRedirect();

        $loanEntry = JournalEntry::where('reference_type', Loan::class)
            ->where('reference_id', $loan->id)
            ->firstOrFail();
        $this->assertEquals('posted', $loanEntry->status);

        // 2. سداد القسط الأول
        $firstInstallment = $loan->installments()->orderBy('installment_number')->firstOrFail();
        $this->actingAs($checker)->post(route('loans.installments.update', $firstInstallment->id), [
            'is_paid' => 1,
            'paid_amount' => 550,
            'penalty_amount' => 0,
            'paid_at' => '2026-08-15',
            'notes' => 'سداد القسط الأول قبل الحذف',
        ])->assertRedirect();

        $firstInstallment->refresh();
        $this->assertNotNull($firstInstallment->journal_entry_id);
        $installmentEntry = JournalEntry::findOrFail($firstInstallment->journal_entry_id);
        $this->assertEquals('posted', $installmentEntry->status);

        // التحقق من أن سلامة البيانات مطابقة قبل الحذف
        $exitCode = Artisan::call('sanad:verify-integrity');
        $this->assertEquals(0, $exitCode);

        // 3. حذف القرض بواسطة مستخدم Checker (لتجنب انتهاك Maker-Checker)
        $deleteResponse = $this->actingAs($checker)->delete(route('loans.destroy', $loan->id));
        $deleteResponse->assertRedirect(route('loans.index'));
        $deleteResponse->assertSessionHas('success');

        // التحقق من الحذف الناعم للقرض وأقساطه
        $this->assertSoftDeleted('loans', ['id' => $loan->id]);
        $this->assertSoftDeleted('loan_installments', ['id' => $firstInstallment->id]);

        // التحقق من عكس قيد الصرف
        $refreshedLoanEntry = $loanEntry->fresh();
        $this->assertEquals('reversed', $refreshedLoanEntry->status);
        $this->assertNotNull($refreshedLoanEntry->reversed_by_id);

        // التحقق من عكس قيد القسط
        $refreshedInstEntry = $installmentEntry->fresh();
        $this->assertEquals('reversed', $refreshedInstEntry->status);
        $this->assertNotNull($refreshedInstEntry->reversed_by_id);

        // التحقق من إلغاء الشيك
        $refreshedCheck = $check->fresh();
        $this->assertEquals('cancelled', $refreshedCheck->status);

        // 4. التحقق الحاسم: فحص 7 في sanad:verify-integrity ينجح 100%
        $exitCodeAfter = Artisan::call('sanad:verify-integrity');
        $this->assertEquals(0, $exitCodeAfter);
    }

    public function test_loan_deletion_blocked_if_check_is_cashed(): void
    {
        $superRole = Role::where('name', 'super_admin')->first();
        $admin = User::factory()->create();
        $admin->roles()->syncWithoutDetaching([$superRole->id]);

        $member = Member::create([
            'national_id' => '29001011234502',
            'name' => 'عضو شيك مصرف',
            'birth_date' => '1985-05-05',
        ]);

        $loan = Loan::create([
            'member_id' => $member->id,
            'requested_loan_amount' => 1000,
            'duration_months' => 2,
            'loan_date' => '2026-08-01',
            'total_paid_subscriptions' => 12000,
            'allowed_loan_amount' => 10000,
            'interest_rate' => 10.0,
            'total_amount_with_interest' => 1100,
            'monthly_installment' => 550,
            'status' => 'active',
            'check_number' => '8888',
        ]);

        $bank = Bank::create([
            'name' => 'بنك مصر للصرف',
            'branch' => 'الفرع الرئيسي',
            'account_type' => 'جاري',
            'account_number' => '55443322',
            'iban' => 'EG554433221122334455667788',
        ]);
        $book = Checkbook::create([
            'bank_id' => $bank->id,
            'bank_name' => 'بنك مصر',
            'book_number' => 'BK-CASH-01',
            'start_check_number' => '8880',
            'end_check_number' => '8890',
            'total_checks' => 10,
            'status' => 'active',
        ]);

        Check::create([
            'bank_id' => $bank->id,
            'checkbook_id' => $book->id,
            'check_number' => '8888',
            'status' => 'cashed',
            'payable_type' => Loan::class,
            'payable_id' => $loan->id,
            'amount' => 1000,
        ]);

        $response = $this->actingAs($admin)->delete(route('loans.destroy', $loan->id));
        $response->assertSessionHasErrors('error');
        $this->assertDatabaseHas('loans', ['id' => $loan->id]);
    }

    public function test_loan_deletion_blocked_if_settlement_exists(): void
    {
        $superRole = Role::where('name', 'super_admin')->first();
        $admin = User::factory()->create();
        $admin->roles()->syncWithoutDetaching([$superRole->id]);

        $loan = $this->createActiveLoan();

        LoanSettlement::create([
            'loan_id' => $loan->id,
            'member_id' => $loan->member_id,
            'clearance_number' => 'CLR-TEST-01',
            'settlement_date' => '2026-09-04',
            'unpaid_principal_amount' => 600,
            'future_interest_amount' => 0,
            'delay_penalty_amount' => 0,
            'total_amount' => 600,
            'rule_version' => 'v1.0',
            'snapshot' => ['test' => true],
        ]);

        $response = $this->actingAs($admin)->delete(route('loans.destroy', $loan->id));
        $response->assertSessionHasErrors('error');
        $this->assertDatabaseHas('loans', ['id' => $loan->id]);
    }

    public function test_loan_deletion_blocked_if_period_is_closed(): void
    {
        $superRole = Role::where('name', 'super_admin')->first();
        $admin = User::factory()->create();
        $admin->roles()->syncWithoutDetaching([$superRole->id]);

        FinancialPeriod::firstOrCreate(
            ['year' => 2024],
            ['starts_at' => '2024-01-01', 'ends_at' => '2024-12-31', 'status' => 'closed']
        );

        $member = Member::create([
            'national_id' => '29001011234503',
            'name' => 'عضو فترة مغلقة',
            'birth_date' => '1985-05-05',
        ]);

        $loan = Loan::create([
            'member_id' => $member->id,
            'requested_loan_amount' => 1000,
            'duration_months' => 2,
            'loan_date' => '2024-05-01',
            'start_date' => '2024-05-01',
            'total_paid_subscriptions' => 12000,
            'allowed_loan_amount' => 10000,
            'interest_rate' => 10.0,
            'total_amount_with_interest' => 1100,
            'monthly_installment' => 550,
            'status' => 'active',
        ]);

        $response = $this->actingAs($admin)->delete(route('loans.destroy', $loan->id));
        $response->assertSessionHasErrors('date');
        $this->assertDatabaseHas('loans', ['id' => $loan->id]);
    }

    public function test_loan_deletion_enforces_maker_checker(): void
    {
        $superRole = Role::where('name', 'super_admin')->first();
        $creator = User::factory()->create();
        $creator->roles()->syncWithoutDetaching([$superRole->id]);

        $member = Member::create([
            'national_id' => '29001011234504',
            'name' => 'عضو فصل المهام',
            'birth_date' => '1985-05-05',
        ]);

        $loan = Loan::create([
            'member_id' => $member->id,
            'requested_loan_amount' => 1000,
            'duration_months' => 2,
            'loan_date' => '2026-08-01',
            'total_paid_subscriptions' => 12000,
            'allowed_loan_amount' => 10000,
            'interest_rate' => 10.0,
            'total_amount_with_interest' => 1100,
            'monthly_installment' => 550,
            'status' => 'pending',
            'created_by' => $creator->id,
        ]);

        // المستخدم الذي أنشأ القرض يحاول حذفه بنفسه
        $response = $this->actingAs($creator)->delete(route('loans.destroy', $loan->id));
        $response->assertForbidden();
        $this->assertDatabaseHas('loans', ['id' => $loan->id]);
    }

    public function test_calc_03_golden_vectors_for_loan_installments_and_penalties(): void
    {
        $this->ensureLoanAccounts();

        $member = Member::create([
            'national_id' => '29001011234509',
            'name' => 'عضو المتجهات الذهبية',
            'birth_date' => '1985-05-05',
        ]);

        // =========================================================================
        // المتجه الذهبي 1: غرامة 1234.56 × 5% × 3 شهور = 185.18
        // =========================================================================
        $loan1 = Loan::create([
            'member_id' => $member->id,
            'requested_loan_amount' => 1234.56,
            'duration_months' => 3,
            'loan_date' => now()->subMonths(4)->format('Y-m-d'),
            'total_paid_subscriptions' => 10000,
            'allowed_loan_amount' => 7500,
            'interest_rate' => 0,
            'total_amount_with_interest' => 1234.56,
            'monthly_installment' => 411.52,
            'status' => 'active',
        ]);

        $instOverdue = LoanInstallment::create([
            'loan_id' => $loan1->id,
            'member_id' => $member->id,
            'installment_number' => 1,
            'principal_amount' => 1234.56,
            'interest_amount' => 0.0,
            'due_date' => now()->subMonths(3)->subDays(2)->format('Y-m-d'),
            'status' => 'pending',
            'is_paid' => false,
        ]);

        // ضبط إعدادات الغرامة: 5% شهرياً تراكمي على أصل القسط
        \App\Models\Setting::updateOrCreate(['key' => 'loan_delay_penalty_rate'], ['value' => '5.0', 'display_name' => 'نسبة الغرامة', 'group' => 'loans', 'type' => 'string']);
        \App\Models\Setting::updateOrCreate(['key' => 'enable_loan_delay_penalty'], ['value' => '1', 'display_name' => 'تفعيل الغرامة', 'group' => 'loans', 'type' => 'string']);
        \App\Models\Setting::updateOrCreate(['key' => 'enable_loan_opportunity_cost'], ['value' => '0', 'display_name' => 'تكلفة الفرصة', 'group' => 'loans', 'type' => 'string']);
        \App\Models\Setting::updateOrCreate(['key' => 'loan_penalty_calc_mode'], ['value' => 'monthly_cumulative', 'display_name' => 'طريقة الحساب', 'group' => 'loans', 'type' => 'string']);
        \App\Models\Setting::updateOrCreate(['key' => 'loan_penalty_calc_base'], ['value' => 'principal', 'display_name' => 'أساس الحساب', 'group' => 'loans', 'type' => 'string']);

        $service = app(\App\Services\LoanInstallmentService::class);
        $result = $service->applyDelayPenalties();

        $instOverdue->refresh();
        $this->assertEquals(185.18, (float) $instOverdue->delay_penalty);

        // =========================================================================
        // المتجه الذهبي 2: جدول 10000/12 شهر/12.5% = 11250.00 وفق LN-20 (أول قسط 943.00 والباقي 937.00)
        // ومع مرونة تعطيل القاعدة في تاريخ سريان لاحق لإنتاج أقساط عشرية متساوية (937.50)
        // =========================================================================
        $loan2 = Loan::create([
            'member_id' => $member->id,
            'requested_loan_amount' => 10000.00,
            'duration_months' => 12,
            'loan_date' => '2026-01-01',
            'total_paid_subscriptions' => 20000,
            'allowed_loan_amount' => 15000,
            'interest_rate' => 12.5,
            'total_amount_with_interest' => 11250.00,
            'monthly_installment' => 937.00,
            'first_installment' => 943.00,
            'status' => 'approved',
        ]);

        $approvalService = app(\App\Services\LoanApprovalService::class);
        $approvalService->generateInstallments($loan2);

        $installments = $loan2->installments()->orderBy('installment_number')->get();
        $this->assertCount(12, $installments);

        $sumPrincipal = round((float) $installments->sum('principal_amount'), 2);
        $sumInterest = round((float) $installments->sum('interest_amount'), 2);
        $sumTotal = round((float) $installments->sum(fn ($i) => round($i->principal_amount + $i->interest_amount, 2)), 2);

        $this->assertEquals(10000.00, $sumPrincipal);
        $this->assertEquals(1250.00, $sumInterest);
        $this->assertEquals(11250.00, $sumTotal);

        // القسط الأول يحمل كافة الكسور (943.00)، وباقي الـ 11 قسطاً متساوية كأرقام صحيحة (937.00)
        $this->assertEquals(943.00, round($installments[0]->principal_amount + $installments[0]->interest_amount, 2));
        for ($idx = 1; $idx < 12; $idx++) {
            $instTotal = round($installments[$idx]->principal_amount + $installments[$idx]->interest_amount, 2);
            $this->assertEquals(937.00, $instTotal);
        }

        // عند تعطيل القاعدة في تاريخ سريان 2026-06-01 يصبح القرض التالي 937.50 متساوياً بالكامل
        app(\App\Services\FundConfigService::class)->updateRules(
            ['allocate_loan_fractions_to_first_installment' => false],
            ['effective_from' => '2026-06-01', 'reason' => 'تعطيل اختباري مؤقت لقاعدة LN-20']
        );

        $loan3 = Loan::create([
            'member_id' => $member->id,
            'requested_loan_amount' => 10000.00,
            'duration_months' => 12,
            'loan_date' => '2026-06-15',
            'total_paid_subscriptions' => 20000,
            'allowed_loan_amount' => 15000,
            'interest_rate' => 12.5,
            'total_amount_with_interest' => 11250.00,
            'monthly_installment' => 937.50,
            'first_installment' => 937.50,
            'status' => 'approved',
        ]);
        $approvalService->generateInstallments($loan3);
        $inst3 = $loan3->installments()->orderBy('installment_number')->get();
        $this->assertCount(12, $inst3);
        foreach ($inst3 as $inst) {
            $this->assertEquals(937.50, round($inst->principal_amount + $inst->interest_amount, 2));
        }
    }

    public function test_calc_07_partial_excel_import_accumulates_and_creates_proportional_entries(): void
    {
        Account::firstOrCreate(['code' => '1101'], ['name' => 'البنك الأهلي', 'type' => 'asset', 'is_active' => true]);
        Account::firstOrCreate(['code' => '1103'], ['name' => 'سلف وقروض الأعضاء', 'type' => 'asset', 'is_active' => true]);
        Account::firstOrCreate(['code' => '4104'], ['name' => 'إيرادات فوائد ومصاريف القروض', 'type' => 'revenue', 'is_active' => true]);
        Account::firstOrCreate(['code' => '4105'], ['name' => 'إيرادات غرامات التأخير', 'type' => 'revenue', 'is_active' => true]);

        $member = Member::create([
            'national_id' => '29001011234999',
            'employee_id' => 'EMP-PARTIAL',
            'name' => 'عضو سداد جزئي',
            'hiring_date' => '2020-01-01',
            'join_date' => '2020-01-01',
            'birth_date' => '1990-01-01',
        ]);

        $loan = Loan::create([
            'member_id' => $member->id,
            'requested_loan_amount' => 800.00,
            'duration_months' => 1,
            'loan_date' => '2026-09-01',
            'total_paid_subscriptions' => 5000,
            'allowed_loan_amount' => 3750,
            'interest_rate' => 25.0,
            'total_amount_with_interest' => 1000.00,
            'monthly_installment' => 1000.00,
            'status' => 'active',
        ]);

        $installment = LoanInstallment::create([
            'loan_id' => $loan->id,
            'member_id' => $member->id,
            'installment_number' => 1,
            'due_date' => '2026-09-15',
            'principal_amount' => 800.00,
            'interest_amount' => 200.00,
            'status' => 'pending',
            'is_paid' => false,
        ]);

        // إثبات صرف القرض بالدفاتر لتكون هناك مديونية 1103 (800.00)
        $bankAccount = fund_account('default_bank', '1101');
        $loanPrincipalAccount = fund_account('loans_asset', '1103');
        app(\App\Services\AccountingService::class)->createJournalEntry(
            date: '2026-09-01',
            description: 'صرف قرض العضو',
            lines: [
                ['account_id' => $loanPrincipalAccount->id, 'debit' => 800.00, 'credit' => 0, 'memo' => 'مدين قرض'],
                ['account_id' => $bankAccount->id, 'debit' => 0, 'credit' => 800.00, 'memo' => 'دائن بنك'],
            ],
            referenceType: Loan::class,
            referenceId: $loan->id
        );

        // الاستيراد الأول: سداد 40% (400 جنيه من أصل 1000)
        $import1 = new \App\Imports\InstallmentsImport(2026, 9);
        $import1->model([
            'national_id' => $member->national_id,
            'amount' => 400.00,
        ]);

        $installment->refresh();
        $this->assertFalse((bool) $installment->is_paid);
        $this->assertSame('pending', $installment->status);
        $this->assertEquals(400.00, (float) $installment->paid_amount);

        // التحقق من إنشاء قيد اليومية الأول بمبلغ 400
        $entries = JournalEntry::where('reference_type', LoanInstallment::class)
            ->where('reference_id', $installment->id)
            ->with('lines')
            ->get();
        $this->assertCount(1, $entries);
        $this->assertEquals(400.00, (float) $entries->first()->lines->sum('debit'));
        $this->assertEquals(400.00, (float) $entries->first()->lines->sum('credit'));

        // فحص 7 للسلامة ينجح لأن الخصم الجزئي من 1103 متطابق مع الجدول
        $exitCode1 = Artisan::call('sanad:verify-integrity');
        $this->assertSame(0, $exitCode1);

        // الاستيراد الثاني: سداد الـ 60% المتبقية (600 جنيه)
        $import2 = new \App\Imports\InstallmentsImport(2026, 9);
        $import2->model([
            'national_id' => $member->national_id,
            'amount' => 600.00,
        ]);

        $installment->refresh();
        $this->assertTrue((bool) $installment->is_paid);
        $this->assertSame('paid', $installment->status);
        $this->assertEquals(1000.00, (float) $installment->paid_amount);

        // التحقق من إنشاء القيد الثاني والمجموع = القسط كاملاً
        $entriesAll = JournalEntry::where('reference_type', LoanInstallment::class)
            ->where('reference_id', $installment->id)
            ->with('lines')
            ->get();
        $this->assertCount(2, $entriesAll);
        $totalDebitAll = $entriesAll->sum(fn ($e) => $e->lines->sum('debit'));
        $this->assertEquals(1000.00, (float) $totalDebitAll);

        // فحص 7 للسلامة ينجح بنسبة 100%
        $exitCode2 = Artisan::call('sanad:verify-integrity');
        $this->assertSame(0, $exitCode2);
    }

    public function test_calc_10_update_installment_validates_money_inputs(): void
    {
        $this->ensureLoanAccounts();

        $superRole = Role::where('name', 'super_admin')->first();
        $user = User::factory()->create();
        $user->roles()->syncWithoutDetaching([$superRole->id]);

        $member = Member::create([
            'national_id' => '29001011239999',
            'name' => 'عضو فحص المدخلات المالية',
            'hiring_date' => '2020-01-01',
            'join_date' => '2020-01-01',
            'birth_date' => '1990-01-01',
        ]);

        $loan = Loan::create([
            'member_id' => $member->id,
            'requested_loan_amount' => 1000,
            'duration_months' => 2,
            'loan_date' => '2026-08-01',
            'status' => 'active',
            'total_amount_with_interest' => 1000,
            'monthly_installment' => 500,
            'total_paid_subscriptions' => 0,
            'allowed_loan_amount' => 1000,
            'interest_rate' => 0.0,
        ]);

        $installment = LoanInstallment::create([
            'loan_id' => $loan->id,
            'member_id' => $member->id,
            'installment_number' => 1,
            'due_date' => '2026-09-01',
            'principal_amount' => 500,
            'interest_amount' => 0,
            'status' => 'pending',
            'is_paid' => 0,
        ]);

        // 1. إدخال نصوص غير رقمية يجب أن يفشل
        $res1 = $this->actingAs($user)->post(route('loans.installments.update', $installment->id), [
            'paid_amount' => 'غير_رقمي',
            'penalty_amount' => 'عشرة_جنيهات',
        ]);
        $res1->assertSessionHasErrors(['paid_amount', 'penalty_amount']);

        // 2. إدخال أرقام بكسور تزيد عن منزلتين عشريتين يجب أن يفشل (decimal:0,2)
        $res2 = $this->actingAs($user)->post(route('loans.installments.update', $installment->id), [
            'paid_amount' => '500.555',
            'penalty_amount' => '10.123',
        ]);
        $res2->assertSessionHasErrors(['paid_amount', 'penalty_amount']);

        // 3. إدخال قيم مالية صحيحة بدقة قرشين ينجح
        $res3 = $this->actingAs($user)->post(route('loans.installments.update', $installment->id), [
            'is_paid' => 1,
            'paid_amount' => '500.50',
            'penalty_amount' => '10.25',
            'paid_at' => '2026-09-05',
        ]);
        $res3->assertSessionHasNoErrors();
        $res3->assertRedirect();

        $installment->refresh();
        $this->assertEquals(500.50, (float) $installment->paid_amount);
        $this->assertEquals(10.25, (float) $installment->penalty_amount);
    }

    public function test_member_with_existing_active_or_pending_loan_cannot_apply_or_store_second_loan(): void
    {
        $admin = $this->createSuperAdmin();
        $this->actingAs($admin);

        $member = Member::create([
            'national_id' => '29101010100115',
            'name' => 'عضو القرض المتكرر',
            'hiring_date' => '2015-01-01',
            'join_date' => '2015-01-01',
            'birth_date' => '1991-01-01',
            'membership_status' => 'active',
            'basic_salary' => 10000,
        ]);

        Loan::create([
            'member_id' => $member->id,
            'total_paid_subscriptions' => 5000,
            'allowed_loan_amount' => 3750,
            'requested_loan_amount' => 1000,
            'loan_amount' => 1000,
            'interest_rate' => 12.5,
            'duration_months' => 12,
            'total_amount_with_interest' => 1125,
            'monthly_installment' => 93.75,
            'loan_date' => '2026-09-01',
            'status' => 'pending',
            'created_by' => $admin->id,
        ]);

        // 1. شاشة create ترفض التحويل
        $responseCreate = $this->get(route('loans.create', ['member' => $member->id]));
        $responseCreate->assertRedirect(route('loans.index'));
        $responseCreate->assertSessionHas('error');

        // 2. محاولة الحفظ store ترفض التحويل بقفل تشاؤمي
        $responseStore = $this->post(route('loans.store'), [
            'member_id' => $member->id,
            'requested_loan_amount' => 500,
            'duration_months' => 12,
            'loan_date' => '2026-10-01',
        ]);
        $responseStore->assertRedirect(route('loans.index'));
        $responseStore->assertSessionHas('error');

        // التحقق من عدم إنشاء قرض ثانٍ
        $this->assertEquals(1, Loan::where('member_id', $member->id)->count());
    }

    public function test_ln04_installments_import_captures_memo_approved_loans(): void
    {
        Account::firstOrCreate(['code' => '1101'], ['name' => 'البنك الأهلي', 'type' => 'asset', 'is_active' => true]);
        Account::firstOrCreate(['code' => '1103'], ['name' => 'سلف وقروض الأعضاء', 'type' => 'asset', 'is_active' => true]);
        Account::firstOrCreate(['code' => '4104'], ['name' => 'إيرادات فوائد ومصاريف القروض', 'type' => 'revenue', 'is_active' => true]);
        Account::firstOrCreate(['code' => '4105'], ['name' => 'إيرادات غرامات التأخير', 'type' => 'revenue', 'is_active' => true]);

        $member = Member::create([
            'national_id' => '29505051234567',
            'name' => 'عضو مذكرة قرض معتمد',
            'birth_date' => '1995-05-05',
            'basic_salary' => 8000,
            'status' => 'active',
        ]);

        $loan = Loan::create([
            'member_id' => $member->id,
            'requested_loan_amount' => 1000.00,
            'duration_months' => 1,
            'loan_date' => '2026-10-01',
            'total_paid_subscriptions' => 5000,
            'allowed_loan_amount' => 3750,
            'interest_rate' => 10.0,
            'total_amount_with_interest' => 1100.00,
            'monthly_installment' => 1100.00,
            'status' => 'approved',
        ]);

        $installment = LoanInstallment::create([
            'loan_id' => $loan->id,
            'member_id' => $member->id,
            'installment_number' => 1,
            'due_date' => '2026-10-15',
            'principal_amount' => 1000.00,
            'interest_amount' => 100.00,
            'status' => 'pending',
            'is_paid' => false,
        ]);

        // إثبات صرف القرض بالدفاتر
        $bankAccount = fund_account('default_bank', '1101');
        $loanPrincipalAccount = fund_account('loans_asset', '1103');
        app(\App\Services\AccountingService::class)->createJournalEntry(
            date: '2026-10-01',
            description: 'صرف قرض مذكرة معتمد',
            lines: [
                ['account_id' => $loanPrincipalAccount->id, 'debit' => 1000.00, 'credit' => 0, 'memo' => 'مدين قرض'],
                ['account_id' => $bankAccount->id, 'debit' => 0, 'credit' => 1000.00, 'memo' => 'دائن بنك'],
            ],
            referenceType: Loan::class,
            referenceId: $loan->id
        );

        $import = new \App\Imports\InstallmentsImport(2026, 10);
        $import->model([
            'national_id' => $member->national_id,
            'amount' => 1100.00,
        ]);

        $installment->refresh();
        $this->assertTrue((bool) $installment->is_paid);
        $this->assertSame('paid', $installment->status);
        $this->assertEquals(1100.00, (float) $installment->paid_amount);
    }

    public function test_ln05_update_installment_reverses_and_updates_journal_entry_when_amount_changes(): void
    {
        $creator = User::factory()->create();
        $payer = User::factory()->create();

        $role = \App\Models\Role::create(['name' => 'role_' . uniqid(), 'display_name' => 'Loan Manager']);
        $permission = \App\Models\Permission::firstOrCreate(['name' => 'loans.manage'], ['display_name' => 'loans.manage', 'group' => 'loans']);
        $role->permissions()->sync([$permission->id]);
        $payer->roles()->sync([$role->id]);

        Account::firstOrCreate(['code' => '1101'], ['name' => 'البنك الأهلي', 'type' => 'asset', 'is_active' => true]);
        Account::firstOrCreate(['code' => '1103'], ['name' => 'سلف وقروض الأعضاء', 'type' => 'asset', 'is_active' => true]);
        Account::firstOrCreate(['code' => '4104'], ['name' => 'إيرادات فوائد ومصاريف القروض', 'type' => 'revenue', 'is_active' => true]);
        Account::firstOrCreate(['code' => '4105'], ['name' => 'إيرادات غرامات التأخير', 'type' => 'revenue', 'is_active' => true]);

        $member = Member::create([
            'national_id' => '29606061234567',
            'name' => 'عضو قسط قابل للتعديل',
            'birth_date' => '1996-06-06',
            'basic_salary' => 9000,
            'status' => 'active',
        ]);

        $loan = Loan::create([
            'member_id' => $member->id,
            'requested_loan_amount' => 500.00,
            'duration_months' => 1,
            'loan_date' => '2026-10-01',
            'total_paid_subscriptions' => 5000,
            'allowed_loan_amount' => 3750,
            'interest_rate' => 10.0,
            'total_amount_with_interest' => 550.00,
            'monthly_installment' => 550.00,
            'status' => 'active',
            'created_by' => $creator->id,
        ]);

        $installment = LoanInstallment::create([
            'loan_id' => $loan->id,
            'member_id' => $member->id,
            'installment_number' => 1,
            'due_date' => '2026-10-15',
            'principal_amount' => 500.00,
            'interest_amount' => 50.00,
            'status' => 'pending',
            'is_paid' => false,
        ]);

        // 1. السداد الأولي للقسط
        $resp = $this->actingAs($payer)->post(route('loans.installments.update', $installment->id), [
            'is_paid' => 1,
            'paid_at' => '2026-10-15',
            'paid_amount' => 550.00,
            'penalty_amount' => 0.00,
        ]);
        $resp->assertSessionHas('success');

        $installment->refresh();
        $this->assertNotNull($installment->journal_entry_id);
        $firstEntry = JournalEntry::find($installment->journal_entry_id);
        $this->assertNotNull($firstEntry);
        $this->assertSame('posted', $firstEntry->status);
        $this->assertEquals(550.00, (float) $firstEntry->lines()->where('debit', '>', 0)->sum('debit'));

        // 2. تعديل القسط بإضافة غرامة تأخير 50 جنيه
        $this->actingAs($payer)->post(route('loans.installments.update', $installment->id), [
            'is_paid' => 1,
            'paid_at' => '2026-10-15',
            'paid_amount' => 550.00,
            'penalty_amount' => 50.00,
        ])->assertSessionHas('success');

        $installment->refresh();
        $secondEntry = JournalEntry::find($installment->journal_entry_id);
        $this->assertNotNull($secondEntry);
        $this->assertNotEquals($firstEntry->id, $secondEntry->id);

        // تم عكس القيد الأول
        $this->assertSame('reversed', $firstEntry->fresh()->status);
        $this->assertNotNull($firstEntry->fresh()->reversed_by_id);

        // القيد الجديد يعكس إجمالي المبلغ مع الغرامة (600.00)
        $this->assertSame('posted', $secondEntry->status);
        $this->assertEquals(600.00, (float) $secondEntry->lines()->where('debit', '>', 0)->sum('debit'));
    }

    public function test_ln06_update_check_tracking_rejects_completed_or_rejected_loans_and_preserves_dates(): void
    {
        $creator = User::factory()->create();
        $manager = User::factory()->create();

        $role = \App\Models\Role::create(['name' => 'role_' . uniqid(), 'display_name' => 'Loan Manager']);
        $permission = \App\Models\Permission::firstOrCreate(['name' => 'loans.manage'], ['display_name' => 'loans.manage', 'group' => 'loans']);
        $role->permissions()->sync([$permission->id]);
        $manager->roles()->sync([$role->id]);

        $member = Member::create([
            'national_id' => '29707071234567',
            'name' => 'عضو تتبع الشيك',
            'birth_date' => '1997-07-07',
            'basic_salary' => 9500,
            'status' => 'active',
        ]);

        // 1. قرض مكتمل: يجب رفض تحديث تتبع الشيك (حظر الرجوع إلى نشط أو معتمد)
        $completedLoan = Loan::create([
            'member_id' => $member->id,
            'requested_loan_amount' => 500.00,
            'duration_months' => 1,
            'loan_date' => '2026-10-01',
            'total_paid_subscriptions' => 5000,
            'allowed_loan_amount' => 3750,
            'interest_rate' => 10.0,
            'total_amount_with_interest' => 550.00,
            'monthly_installment' => 550.00,
            'status' => 'completed',
            'created_by' => $creator->id,
        ]);

        $this->actingAs($manager)->post(route('loans.check_tracking', $completedLoan->id), [
            'check_cashing_date' => '2026-10-20',
        ])->assertStatus(422);

        $this->assertSame('completed', $completedLoan->fresh()->status);

        // 2. قرض معتمد مع تاريخ تسليم قائم: تحديث تاريخ الصرف يحافظ على تاريخ التسليم
        $approvedLoan = Loan::create([
            'member_id' => $member->id,
            'requested_loan_amount' => 500.00,
            'duration_months' => 1,
            'loan_date' => '2026-10-01',
            'total_paid_subscriptions' => 5000,
            'allowed_loan_amount' => 3750,
            'interest_rate' => 10.0,
            'total_amount_with_interest' => 550.00,
            'monthly_installment' => 550.00,
            'status' => 'approved',
            'check_delivery_date' => '2026-10-10',
            'created_by' => $creator->id,
        ]);

        $this->actingAs($manager)->post(route('loans.check_tracking', $approvedLoan->id), [
            'check_cashing_date' => '2026-10-20',
        ])->assertRedirect();

        $refreshed = $approvedLoan->fresh();
        $this->assertSame('active', $refreshed->status);
        $this->assertStringStartsWith('2026-10-10', (string) $refreshed->check_delivery_date);
        $this->assertStringStartsWith('2026-10-20', (string) $refreshed->check_cashing_date);
    }

    public function test_ln07_store_memo_rejects_non_pending_or_already_attached_loans(): void
    {
        $admin = User::first() ?? $this->createSuperAdmin();

        $member = Member::create([
            'national_id' => '29808081234567',
            'name' => 'عضو مذكرات القروض',
            'birth_date' => '1998-08-08',
            'basic_salary' => 8500,
            'status' => 'active',
        ]);

        $approvedLoan = Loan::create([
            'member_id' => $member->id,
            'requested_loan_amount' => 500.00,
            'duration_months' => 1,
            'loan_date' => '2026-10-01',
            'total_paid_subscriptions' => 5000,
            'allowed_loan_amount' => 3750,
            'interest_rate' => 10.0,
            'total_amount_with_interest' => 550.00,
            'monthly_installment' => 550.00,
            'status' => 'approved',
        ]);

        $pendingLoan = Loan::create([
            'member_id' => $member->id,
            'requested_loan_amount' => 500.00,
            'duration_months' => 1,
            'loan_date' => '2026-10-01',
            'total_paid_subscriptions' => 5000,
            'allowed_loan_amount' => 3750,
            'interest_rate' => 10.0,
            'total_amount_with_interest' => 550.00,
            'monthly_installment' => 550.00,
            'status' => 'pending',
        ]);

        // 1. محاولة ضم قرض معتمد لمذكرة جديدة ترفض
        $resp = $this->actingAs($admin)->post(route('loans.memos.store'), [
            'loan_ids' => [$approvedLoan->id],
            'target_memo_id' => 'new',
        ]);
        $resp->assertSessionHas('error');
        $this->assertNull($approvedLoan->fresh()->loan_memo_id);

        // 2. ضم قرض سليم بحالة pending ينجح
        $respOk = $this->actingAs($admin)->post(route('loans.memos.store'), [
            'loan_ids' => [$pendingLoan->id],
            'target_memo_id' => 'new',
        ]);
        $respOk->assertSessionHas('success');
        $this->assertNotNull($pendingLoan->fresh()->loan_memo_id);

        // 3. محاولة ضم القرض المربوط سلفاً لمذكرة جديدة أخرى ترفض
        $respDup = $this->actingAs($admin)->post(route('loans.memos.store'), [
            'loan_ids' => [$pendingLoan->id],
            'target_memo_id' => 'new',
        ]);
        $respDup->assertSessionHas('error');

        // 4. استبعاد قرض معتمد يرفض
        $respRem = $this->actingAs($admin)->post(route('loans.memos.loans.remove', $approvedLoan->id));
        $respRem->assertSessionHas('error');

        // 5. استبعاد القرض المعلق ينجح
        $respRemOk = $this->actingAs($admin)->post(route('loans.memos.loans.remove', $pendingLoan->id));
        $respRemOk->assertSessionHas('success');
        $this->assertNull($pendingLoan->fresh()->loan_memo_id);
    }

    public function test_ln08_scheduled_delay_penalties_command_updates_overdue_and_writes_audit_log(): void
    {
        $member = Member::create([
            'national_id' => '29909091234567',
            'name' => 'عضو أقساط متأخرة',
            'birth_date' => '1999-09-09',
            'basic_salary' => 8000,
            'status' => 'active',
        ]);

        $loan = Loan::create([
            'member_id' => $member->id,
            'requested_loan_amount' => 1000.00,
            'duration_months' => 1,
            'loan_date' => '2026-01-01',
            'total_paid_subscriptions' => 5000,
            'allowed_loan_amount' => 3750,
            'interest_rate' => 10.0,
            'total_amount_with_interest' => 1100.00,
            'monthly_installment' => 1100.00,
            'status' => 'active',
        ]);

        $installment = LoanInstallment::create([
            'loan_id' => $loan->id,
            'member_id' => $member->id,
            'installment_number' => 1,
            'due_date' => '2026-02-01', // Overdue
            'principal_amount' => 1000.00,
            'interest_amount' => 100.00,
            'status' => 'pending',
            'is_paid' => false,
        ]);

        // تمكين غرامة التأخير
        \App\Models\Setting::updateOrCreate(['key' => 'enable_loan_delay_penalty'], ['value' => '1', 'display_name' => 'تمكين غرامة التأخير', 'type' => 'boolean']);
        \App\Models\Setting::updateOrCreate(['key' => 'loan_delay_penalty_percentage'], ['value' => '5.00', 'display_name' => 'نسبة غرامة التأخير', 'type' => 'number']);

        // تشغيل الأمر المجدول
        $this->artisan('loans:apply-penalties')->assertExitCode(0);

        // التحقق من تحديث الغرامة على القسط
        $installment->refresh();
        $this->assertGreaterThan(0, (float) $installment->penalty_amount);

        // التحقق من تسجيل سجل التدقيق
        $auditLog = \App\Models\AuditLog::where('action', 'schedule.apply_delay_penalties')->first();
        $this->assertNotNull($auditLog);
        $this->assertGreaterThanOrEqual(1, $auditLog->metadata['updated_count'] ?? 0);
    }

    public function test_ln09_unified_loan_settings_precedence_and_historical_actuarial_study(): void
    {
        $installmentService = app(\App\Services\LoanInstallmentService::class);

        // إنشاء دراسة اكتوارية تاريخية محددة لعام 2024
        \App\Models\ActuarialStudy::create([
            'study_number' => 'STUDY-HIST-2024',
            'study_name' => 'دراسة 2024 التاريخية',
            'study_date' => '2024-01-01',
            'effective_from' => '2024-01-01',
            'effective_to' => '2024-12-31',
            'loan_delay_penalty_rate' => 14.50,
            'loan_interest_rate' => 16.00,
            'max_loan_duration_months' => 24,
            'max_loan_percentage_of_contributions' => 80.00,
            'is_active' => true,
        ]);

        // التحقق من أن القراءة بتاريخ سريان الدراسة التاريخية تأخذ قيم الدراسة أولاً
        $historicalDate = '2024-06-15';
        $this->assertEquals(14.50, (float) $installmentService->settingValue('loan_delay_rate', 10.0, $historicalDate));
        $this->assertEquals(16.00, (float) $installmentService->settingValue('loan_interest_rate', 10.0, $historicalDate));
        $this->assertEquals(24, (int) $installmentService->settingValue('loan_max_duration_months', 36, $historicalDate));
        $this->assertEquals(80.00, (float) $installmentService->settingValue('max_loan_percentage_member', 75.0, $historicalDate));

        // سياسة «آخر دراسة معتمدة تظل سارية» (P0-2): التاريخ اللاحق لنهاية الدراسة
        // يبقى خاضعاً لآخر دراسة معتمدة ما لم تصدر دراسة أحدث، ولا يرجع للائحة.
        $afterStudyEnd = '2028-01-01';
        $this->assertEquals(14.50, (float) $installmentService->settingValue('loan_delay_rate', 10.0, $afterStudyEnd));

        // تاريخ يسبق أول دراسة معتمدة: يعود للائحة/الإعدادات الافتراضية
        $beforeFirstStudy = '2023-01-01';
        $this->assertNotEquals(14.50, (float) $installmentService->settingValue('loan_delay_rate', 10.0, $beforeFirstStudy));
    }

    public function test_ln10_delay_penalty_policy_warning_on_dual_activation_and_monthly_minimum(): void
    {
        \Illuminate\Support\Facades\Log::spy();

        $member = Member::create([
            'national_id' => '29808081234567',
            'name' => 'عضو اختبار سياسة التأخير',
            'birth_date' => '1998-08-08',
            'status' => 'active',
        ]);

        $loan = Loan::create([
            'member_id' => $member->id,
            'requested_loan_amount' => 1000.00,
            'duration_months' => 2,
            'loan_date' => '2026-01-01',
            'total_paid_subscriptions' => 5000,
            'allowed_loan_amount' => 3750,
            'interest_rate' => 10.0,
            'total_amount_with_interest' => 1100.00,
            'monthly_installment' => 550.00,
            'status' => 'active',
        ]);

        $installment = LoanInstallment::create([
            'loan_id' => $loan->id,
            'member_id' => $member->id,
            'installment_number' => 1,
            'due_date' => now()->subDays(3)->format('Y-m-d'), // تأخير 3 أيام
            'principal_amount' => 500.00,
            'interest_amount' => 50.00,
            'status' => 'pending',
            'is_paid' => false,
        ]);

        // تفعيل كلا المكونين معاً لاختبار إطلاق التحذير الرقابي ومنع التفعيل المزدوج الصامت
        \App\Models\Setting::updateOrCreate(['key' => 'enable_loan_delay_penalty'], ['value' => '1', 'display_name' => 'تفعيل الغرامة', 'type' => 'boolean']);
        \App\Models\Setting::updateOrCreate(['key' => 'enable_loan_opportunity_cost'], ['value' => '1', 'display_name' => 'تفعيل تكلفة الفرصة', 'type' => 'boolean']);

        $service = app(\App\Services\LoanInstallmentService::class);
        $service->applyDelayPenalties();

        // التحقق من إطلاق التحذير الرقابي عند التفعيل المزدوج
        \Illuminate\Support\Facades\Log::shouldHaveReceived('warning')
            ->with('تنبيه رقابي: تفعيل مزدوج لغرامة التأخير وعائد الفرصة البديلة معاً على الأقساط المتأخرة.')
            ->once();

        // التحقق من تطبيق الحد الأدنى الشهري للائحة (شهر واحد للقسط المتأخر)
        $installment->refresh();
        $this->assertGreaterThan(0, (float) $installment->delay_penalty);
    }

    public function test_ln11_destroy_memo_safely_deletes_draft_and_resets_pending_loans_while_rejecting_approved_memos(): void
    {
        $role = Role::create(['name' => 'role_' . uniqid(), 'display_name' => 'Loan Manager']);
        $permission = \App\Models\Permission::firstOrCreate(['name' => 'loans.manage'], ['display_name' => 'loans.manage', 'group' => 'loans']);
        $role->permissions()->sync([$permission->id]);

        $manager = User::factory()->create();
        $manager->roles()->sync([$role->id]);

        $member = Member::create([
            'national_id' => '29707071234567',
            'name' => 'عضو مذكرة اختبار',
            'birth_date' => '1997-07-07',
            'status' => 'active',
        ]);

        $memo = \App\Models\LoanMemo::create([
            'serial_number' => 'MEMO-TEST-DRAFT',
            'memo_date' => '2026-05-01',
            'status' => 'draft',
            'created_by' => $manager->id,
        ]);

        $loan = Loan::create([
            'member_id' => $member->id,
            'loan_memo_id' => $memo->id,
            'requested_loan_amount' => 1000.00,
            'duration_months' => 2,
            'loan_date' => '2026-05-01',
            'total_paid_subscriptions' => 5000,
            'allowed_loan_amount' => 3750,
            'interest_rate' => 10.0,
            'total_amount_with_interest' => 1100.00,
            'monthly_installment' => 550.00,
            'status' => 'pending',
        ]);

        // حذف المذكرة المسودة
        $response = $this->actingAs($manager)->delete(route('loans.memos.destroy', $memo->id));
        $response->assertSessionHas('success');

        // التحقق من حذف المذكرة وفصل القرض
        $this->assertDatabaseMissing('loan_memos', ['id' => $memo->id]);
        $this->assertNull($loan->fresh()->loan_memo_id);

        // التحقق من تسجيل سجل التدقيق
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'loan_memo.destroy',
            'auditable_type' => \App\Models\LoanMemo::class,
            'auditable_id' => $memo->id,
        ]);

        // اختبار رفض حذف مذكرة معتمدة
        $approvedMemo = \App\Models\LoanMemo::create([
            'serial_number' => 'MEMO-TEST-APPROVED',
            'memo_date' => '2026-05-01',
            'status' => 'approved',
            'created_by' => $manager->id,
        ]);

        $responseApproved = $this->actingAs($manager)->delete(route('loans.memos.destroy', $approvedMemo->id));
        $responseApproved->assertSessionHas('error');
        $this->assertDatabaseHas('loan_memos', ['id' => $approvedMemo->id]);
    }

    public function test_ln12_installments_upload_and_template_download_are_protected_by_loans_manage_permission(): void
    {
        $unauthorizedUser = User::factory()->create();

        // محاولة دخول غير مصرح
        $this->actingAs($unauthorizedUser)->get(route('loans.installments.upload_view'))->assertForbidden();
        $this->actingAs($unauthorizedUser)->get(route('loans.installments.download_template'))->assertForbidden();

        // منح الصلاحية
        $role = Role::create(['name' => 'role_' . uniqid(), 'display_name' => 'Loan Manager']);
        $permission = \App\Models\Permission::firstOrCreate(['name' => 'loans.manage'], ['display_name' => 'loans.manage', 'group' => 'loans']);
        $role->permissions()->sync([$permission->id]);

        $authorizedUser = User::factory()->create();
        $authorizedUser->roles()->sync([$role->id]);

        $this->actingAs($authorizedUser)->get(route('loans.installments.upload_view'))->assertOk();
        $this->actingAs($authorizedUser)->get(route('loans.installments.download_template'))->assertOk();
    }

    public function test_loan_settlement_draft_preview_and_installments_report_remaining_and_print(): void
    {
        $admin = User::first() ?? $this->createSuperAdmin();
        $loan = $this->createActiveLoan();

        // تسجيل سداد جزئي على القسط الأول (330 = 300 + 30، مدفوع 100 فقط -> متبقي 230)
        $inst1 = $loan->installments()->where('installment_number', 1)->firstOrFail();
        $inst1->update([
            'is_paid' => false,
            'status' => 'pending',
            'paid_amount' => 100.00,
            'notes' => 'سداد جزئي',
        ]);

        // 1. فحص صفحة السداد المعجل وتضمين مسودة المراجعة القابلة للطباعة
        $settleResp = $this->actingAs($admin)->get(route('loans.settlement.form', $loan->id));
        $settleResp->assertOk()
            ->assertSee('openSettlementDraftPreview()', false)
            ->assertSee('printSettlementDraftDirect()', false)
            ->assertSee('id="settlementDraftPrintArea"', false)
            ->assertSee('id="settlementDraftPreviewModal"', false)
            ->assertSee('100.00');

        // 2. فحص تقرير الأقساط وعرض باقي قيمة القسط وإجمالي المسدد والمتبقي ومودالات خارج الجدول
        $reportResp = $this->actingAs($admin)->get(route('loans.installments_report', $loan->id));
        $reportResp->assertOk()
            ->assertSee('باقي قيمة القسط')
            ->assertSee('المسدد فعلياً')
            ->assertSee('سداد جزئي')
            ->assertSee('100.00')
            ->assertSee('255.00') // القسط 1: 300 + 30 + 25 غرامة - 100 مسدد
            ->assertSee('585.00') // إجمالي المتبقي: 255.00 (قسط 1) + 330.00 (قسط 2)
            ->assertSee('printInstallmentsReport()', false);

        $html = $reportResp->getContent();
        $tableEnd = strpos($html, '</table>', strpos($html, 'class="table table-bordered table-striped text-center align-middle table-data'));
        $modalPos = strpos($html, 'id="editModal1"');
        $this->assertNotFalse($tableEnd);
        $this->assertNotFalse($modalPos);
        $this->assertGreaterThan($tableEnd, $modalPos);
    }

    public function test_ln20_allocate_fractions_setting_can_be_toggled_with_effective_from_date(): void
    {
        $admin = $this->createSuperAdmin();

        $settingsPage = $this->actingAs($admin)->get(route('settings.index', ['tab' => 'loans']));
        $settingsPage->assertOk()
            ->assertSee('allocateFirstInstallmentCheck')
            ->assertSee('جمع كسور الأقساط وإضافتها للقسط الأول');

        $m1 = Member::create([
            'national_id' => '28604030100237',
            'name' => 'عضو قرض قاعدة الكسور 1',
            'hiring_date' => '2015-01-01',
            'join_date' => '2015-01-01',
            'birth_date' => '1986-04-03',
        ]);
        $m2 = Member::create([
            'national_id' => '28604030100238',
            'name' => 'عضو قرض قاعدة الكسور 2',
            'hiring_date' => '2015-01-01',
            'join_date' => '2015-01-01',
            'birth_date' => '1986-04-03',
        ]);
        $m3 = Member::create([
            'national_id' => '28604030100239',
            'name' => 'عضو قرض قاعدة الكسور 3',
            'hiring_date' => '2015-01-01',
            'join_date' => '2015-01-01',
            'birth_date' => '1986-04-03',
        ]);

        foreach ([$m1, $m2, $m3] as $m) {
            DB::table('monthly_subscriptions')->insert([
                'member_id' => $m->id,
                'month' => 1,
                'year' => 2026,
                'basic_salary' => 10000,
                'deduction_percentage' => 5,
                'subscription_amount' => 30000,
                'is_paid' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // 1. القاعدة مفعلة افتراضياً: 21,000 / 36 شهر / 12.5% = 28,875 -> أول قسط 805.00 والباقي 802.00
        $this->actingAs($admin)->post(route('loans.store'), [
            'member_id' => $m1->id,
            'requested_loan_amount' => 21000,
            'duration_months' => 36,
            'loan_date' => '2026-12-15',
        ])->assertRedirectToRoute('loans.approvals');

        $loan1 = Loan::where('member_id', $m1->id)->firstOrFail();
        $this->assertEquals(805.00, (float) $loan1->first_installment);
        $this->assertEquals(802.00, (float) $loan1->monthly_installment);

        // 2. تعطيل القاعدة اعتباراً من 2027-01-01 من شاشة الإعدادات
        $this->actingAs($admin)->post(route('settings.fund.rules.update'), [
            'redirect_tab' => 'loans',
            'effective_from' => '2027-01-01',
            'legal_reference' => 'قرار تعديل نظام تقسيط الكسور 2027',
            'reason' => 'تجربة التبديل الزمني لقاعدة القسط الأول',
            'rules' => [
                'max_loan_percentage_member' => 75,
                'loan_max_multiplier' => 5,
                'loan_max_term_months' => 36,
                'loan_interest_rate' => 12.5,
                'loan_delay_penalty_percentage' => 5,
                'loan_delay_rate' => 12.5,
                'enable_loan_delay_penalty' => '0',
                'enable_loan_opportunity_cost' => '1',
                'loan_delay_calculation_mode' => 'monthly_cumulative',
                'loan_delay_base' => 'principal',
                'allocate_loan_fractions_to_first_installment' => '0',
                'waive_future_interest_on_early_settle' => '1',
            ],
        ])->assertRedirect();

        // القرض بتاريخ 2027-01-10 يخضع للتعطيل -> 802.08 لكل الأقساط
        $this->actingAs($admin)->post(route('loans.store'), [
            'member_id' => $m2->id,
            'requested_loan_amount' => 21000,
            'duration_months' => 36,
            'loan_date' => '2027-01-10',
        ])->assertRedirectToRoute('loans.approvals');

        $loan2 = Loan::where('member_id', $m2->id)->firstOrFail();
        $this->assertEquals(802.08, (float) $loan2->first_installment);
        $this->assertEquals(802.08, (float) $loan2->monthly_installment);

        // 3. إعادة تفعيل القاعدة اعتباراً من 2027-02-01 من شاشة الإعدادات -> يرجع 805.00 / 802.00
        $this->actingAs($admin)->post(route('settings.fund.rules.update'), [
            'redirect_tab' => 'loans',
            'effective_from' => '2027-02-01',
            'legal_reference' => 'إعادة تفعيل جمع الكسور بالقسط الأول',
            'reason' => 'إرجاع باقي الأقساط المتساوية',
            'rules' => [
                'max_loan_percentage_member' => 75,
                'loan_max_multiplier' => 5,
                'loan_max_term_months' => 36,
                'loan_interest_rate' => 12.5,
                'loan_delay_penalty_percentage' => 5,
                'loan_delay_rate' => 12.5,
                'enable_loan_delay_penalty' => '0',
                'enable_loan_opportunity_cost' => '1',
                'loan_delay_calculation_mode' => 'monthly_cumulative',
                'loan_delay_base' => 'principal',
                'allocate_loan_fractions_to_first_installment' => '1',
                'waive_future_interest_on_early_settle' => '1',
            ],
        ])->assertRedirect();

        $this->actingAs($admin)->post(route('loans.store'), [
            'member_id' => $m3->id,
            'requested_loan_amount' => 21000,
            'duration_months' => 36,
            'loan_date' => '2027-02-15',
        ])->assertRedirectToRoute('loans.approvals');

        $loan3 = Loan::where('member_id', $m3->id)->firstOrFail();
        $this->assertEquals(805.00, (float) $loan3->first_installment);
        $this->assertEquals(802.00, (float) $loan3->monthly_installment);

        // 4. التحقق من عرض التقرير الاسترشادي للقروض وفق تاريخ سريان كل قرض (مفعل 805/802 مقابل معطل 802.08)
        $this->actingAs($admin)->get(route('loans.installments_report', $loan1->id))
            ->assertOk()
            ->assertSee('805.00')
            ->assertSee('802.00');
        $this->actingAs($admin)->get(route('loans.installments_report', $loan2->id))
            ->assertOk()
            ->assertSee('802.08');
    }

    public function test_underpayment_closes_current_and_carries_remainder_forward_preserving_ledger(): void
    {
        $this->ensureLoanAccounts();
        $admin = $this->createSuperAdmin();
        $creator = User::factory()->create();

        $member = Member::create([
            'national_id' => '29002021234567',
            'name' => 'عضو سداد بالنقصان والترحيل',
            'birth_date' => '1990-02-02',
            'hiring_date' => '2020-01-01',
            'join_date' => '2020-01-01',
        ]);

        // قرض بقسطين: #1 = 805 (595 P + 210 I)، #2 = 802 (583 P + 219 I)، إجمالي أصل = 1178، إجمالي قرض = 1607
        $loan = Loan::create([
            'member_id' => $member->id,
            'requested_loan_amount' => 1178.00,
            'duration_months' => 2,
            'loan_date' => '2026-08-01',
            'total_paid_subscriptions' => 5000,
            'allowed_loan_amount' => 3000,
            'interest_rate' => 12.5,
            'total_amount_with_interest' => 1607.00,
            'monthly_installment' => 802.00,
            'first_installment' => 805.00,
            'status' => 'active',
            'created_by' => $creator->id,
        ]);

        $inst1 = LoanInstallment::create([
            'loan_id' => $loan->id,
            'member_id' => $member->id,
            'installment_number' => 1,
            'due_date' => '2026-09-01',
            'principal_amount' => 595.00,
            'interest_amount' => 210.00,
            'status' => 'pending',
            'is_paid' => 0,
        ]);

        $inst2 = LoanInstallment::create([
            'loan_id' => $loan->id,
            'member_id' => $member->id,
            'installment_number' => 2,
            'due_date' => '2026-10-01',
            'principal_amount' => 583.00,
            'interest_amount' => 219.00,
            'status' => 'pending',
            'is_paid' => 0,
        ]);

        $bankAcc = fund_account('default_bank', '1101');
        $loanAcc = fund_account('loans_asset', '1103');
        app(\App\Services\AccountingService::class)->createJournalEntry(
            date: '2026-08-01',
            description: 'صرف سلفة للعضو',
            lines: [
                ['account_id' => $loanAcc->id, 'debit' => 1178.00, 'credit' => 0, 'memo' => 'أصل قرض'],
                ['account_id' => $bankAcc->id, 'debit' => 0, 'credit' => 1178.00, 'memo' => 'صرف بنك'],
            ],
            referenceType: Loan::class,
            referenceId: $loan->id
        );

        // 1. سداد 500.00 فقط على القسط #1 (من 805.00 -> عجز 305.00 يرحل للقسط #2)
        $resp = $this->actingAs($admin)->post(route('loans.installments.update', $inst1->id), [
            'is_paid' => 1,
            'paid_at' => '2026-09-05',
            'paid_amount' => 500.00,
            'penalty_amount' => 0.00,
            'carry_variance_to_next' => 1,
            'notes' => 'خصم جزئي من الراتب',
        ]);
        $resp->assertRedirect();
        $resp->assertSessionHas('success');

        $inst1->refresh();
        $inst2->refresh();

        // القسط #1 مغلق بالكامل (is_paid=1) بالمحصل الفعلي: 210 فائدة + 290 أصل = 500
        $this->assertTrue((bool) $inst1->is_paid);
        $this->assertSame('paid', $inst1->status);
        $this->assertEquals(500.00, (float) $inst1->paid_amount);
        $this->assertEquals(290.00, (float) $inst1->principal_amount);
        $this->assertEquals(210.00, (float) $inst1->interest_amount);
        $this->assertNotNull($inst1->journal_entry_id);

        // القسط #2 رحّل إليه العجز 305.00 أصل -> ليصبح 583 + 305 = 888 أصل + 219 فائدة = 1107.00
        $this->assertFalse((bool) $inst2->is_paid);
        $this->assertEquals(888.00, (float) $inst2->principal_amount);
        $this->assertEquals(219.00, (float) $inst2->interest_amount);

        // تطابق كامل مع أستاذ 1103 عبر sanad:verify-integrity
        $this->assertSame(0, Artisan::call('sanad:verify-integrity'));

        // 2. سداد بالنقصان على آخر قسط (#2: مطلوب 1107.00، دُفع 900.00 -> يولد قسط ترحيلي #3 بمبلغ 207.00)
        $respLast = $this->actingAs($admin)->post(route('loans.installments.update', $inst2->id), [
            'is_paid' => 1,
            'paid_at' => '2026-10-05',
            'paid_amount' => 900.00,
            'penalty_amount' => 0.00,
            'carry_variance_to_next' => 1,
        ]);
        $respLast->assertRedirect();
        $respLast->assertSessionHas('success');

        $inst2->refresh();
        $inst3 = LoanInstallment::where('loan_id', $loan->id)->where('installment_number', 3)->firstOrFail();

        $this->assertTrue((bool) $inst2->is_paid);
        $this->assertEquals(900.00, (float) $inst2->paid_amount);
        $this->assertEquals(207.00, (float) $inst3->principal_amount);
        $this->assertEquals(0.00, (float) $inst3->interest_amount);
        $this->assertFalse((bool) $inst3->is_paid);
        $this->assertSame('active', $loan->fresh()->status);

        $this->assertSame(0, Artisan::call('sanad:verify-integrity'));
    }

    public function test_overpayment_closes_next_installments_and_reduces_partial_advance_via_manual_and_excel(): void
    {
        $this->ensureLoanAccounts();
        $admin = $this->createSuperAdmin();
        $creator = User::factory()->create();

        $member = Member::create([
            'national_id' => '29003031234567',
            'name' => 'عضو سداد بالزيادة والترحيل',
            'birth_date' => '1990-03-03',
            'hiring_date' => '2020-01-01',
            'join_date' => '2020-01-01',
        ]);

        // 3 أقساط متساوية بـ 802.00 (583 P + 219 I)، إجمالي أصل = 1749، إجمالي = 2406
        $loan = Loan::create([
            'member_id' => $member->id,
            'requested_loan_amount' => 1749.00,
            'duration_months' => 3,
            'loan_date' => '2026-07-01',
            'total_paid_subscriptions' => 5000,
            'allowed_loan_amount' => 3000,
            'interest_rate' => 12.5,
            'total_amount_with_interest' => 2406.00,
            'monthly_installment' => 802.00,
            'first_installment' => 802.00,
            'status' => 'active',
            'created_by' => $creator->id,
        ]);

        $insts = [];
        foreach ([1 => '2026-08-01', 2 => '2026-09-01', 3 => '2026-10-01'] as $num => $due) {
            $insts[$num] = LoanInstallment::create([
                'loan_id' => $loan->id,
                'member_id' => $member->id,
                'installment_number' => $num,
                'due_date' => $due,
                'principal_amount' => 583.00,
                'interest_amount' => 219.00,
                'status' => 'pending',
                'is_paid' => 0,
            ]);
        }

        $bankAcc = fund_account('default_bank', '1101');
        $loanAcc = fund_account('loans_asset', '1103');
        app(\App\Services\AccountingService::class)->createJournalEntry(
            date: '2026-07-01',
            description: 'صرف سلفة للعضو',
            lines: [
                ['account_id' => $loanAcc->id, 'debit' => 1749.00, 'credit' => 0, 'memo' => 'أصل قرض'],
                ['account_id' => $bankAcc->id, 'debit' => 0, 'credit' => 1749.00, 'memo' => 'صرف بنك'],
            ],
            referenceType: Loan::class,
            referenceId: $loan->id
        );

        // استيراد إكسيل مع الترحيل التلقائي: تحصيل 1804.00 على القسط #1 (يغطي #1=802 و #2=802 بالكامل + 200 مقدم من #3)
        $import = new \App\Imports\InstallmentsImport(2026, 8, true);
        $this->actingAs($admin);
        $import->model([
            'national_id' => $member->national_id,
            'amount' => 1804.00,
        ]);

        $insts[1]->refresh();
        $insts[2]->refresh();
        $insts[3]->refresh();

        $this->assertTrue((bool) $insts[1]->is_paid);
        $this->assertTrue((bool) $insts[2]->is_paid);
        $this->assertFalse((bool) $insts[3]->is_paid);
        $this->assertEquals(802.00, (float) $insts[1]->paid_amount);
        $this->assertEquals(1002.00, (float) $insts[2]->paid_amount);
        // القسط #3 انخفض بمقدار الـ 200.00 المقدم من فائدة (219 -> 19) ليبقى 602.00 فقط (583 أصل + 19 فائدة)
        $this->assertEquals(583.00, (float) $insts[3]->principal_amount);
        $this->assertEquals(19.00, (float) $insts[3]->interest_amount);

        // سند وقيد واحد بـ 1804.00 + تطابق 1103 بنسبة 100%
        $this->assertSame(0, Artisan::call('sanad:verify-integrity'));
    }

    public function test_loan_memo_print_renders_formatted_a4_landscape_layout(): void
    {
        $admin = $this->createSuperAdmin();

        $member = Member::create([
            'national_id' => '28302212701736',
            'name' => 'محمود يوسف عزيز عبدالمنعم',
            'department' => 'قنا',
            'job_title' => 'فني طرق',
            'hiring_date' => '2005-09-23',
            'join_date' => '2006-02-28',
            'basic_salary' => 3247.78,
        ]);

        $memo = LoanMemo::create([
            'serial_number' => '2026-11-TEST',
            'memo_date' => '2026-11-10',
            'status' => 'draft',
            'created_by' => $admin->id,
        ]);

        Loan::create([
            'member_id' => $member->id,
            'loan_memo_id' => $memo->id,
            'total_paid_subscriptions' => 30932.10,
            'allowed_loan_amount' => 23000.00,
            'requested_loan_amount' => 23000.00,
            'interest_rate' => 10,
            'total_amount_with_interest' => 25300.00,
            'duration_months' => 36,
            'first_installment' => 895.00,
            'monthly_installment' => 878.00,
            'status' => 'pending',
            'loan_date' => '2026-11-10',
        ]);

        $resp = $this->actingAs($admin)->get(route('loans.memos.print', $memo->id));

        $resp->assertOk();
        $resp->assertSee('fonts/fonts.css', false);
        $resp->assertSee('size: A4 landscape', false);
        $resp->assertSee('print-sheet', false);
        $resp->assertSee('table-layout: fixed', false);
        $resp->assertSee('2026-11-TEST');
        $resp->assertSee('محمود يوسف عزيز عبدالمنعم');
        $resp->assertSee('23,000.00');
        $resp->assertSee('30,932.10');
        $resp->assertSee('895.00');
        $resp->assertSee('878.00');
    }
}

