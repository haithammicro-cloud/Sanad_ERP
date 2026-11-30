<?php

namespace Tests\Feature;

use App\Models\BenefitClaim;
use App\Models\Loan;
use App\Models\LoanMemo;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MakerCheckerEnforcementTest extends TestCase
{
    use RefreshDatabase;

    protected User $maker;

    protected User $checker;

    protected Member $member;

    protected function setUp(): void
    {
        parent::setUp();

        $superRole = \App\Models\Role::firstOrCreate(['name' => 'super_admin'], ['display_name' => 'مدير النظام الأعلى']);

        $this->maker = User::factory()->create(['name' => 'المحاسب المنشئ (Maker)']);
        $this->checker = User::factory()->create(['name' => 'المدير المعتمد (Checker)']);

        $this->maker->roles()->attach($superRole->id);
        $this->checker->roles()->attach($superRole->id);

        $this->member = Member::create([
            'membership_number' => 'MEM-9901',
            'national_id' => '29001011234567',
            'name' => 'عضو الاختبار المحاسبي',
            'birth_date' => '1970-01-01',
            'join_date' => '1995-01-01',
            'basic_salary' => 5000,
            'status' => 'active',
        ]);
    }

    public function test_maker_cannot_approve_their_own_benefit_claim_when_enforced(): void
    {
        config(['sanad.enforce_maker_checker' => true]);

        // 1. المنشئ يقوم بتقديم المطالبة
        $this->actingAs($this->maker);
        $claim = BenefitClaim::create([
            'member_id' => $this->member->id,
            'case_type' => 'retirement',
            'reason' => 'بلوغ سن التقاعد',
            'settlement_date' => '2026-09-01',
            'status' => 'submitted',
            'created_by' => $this->maker->id,
            'calculated_amount' => 150000.00,
            'rule_version' => 'v1',
            'review_notes' => 'تم استيفاء وفحص الموارد والمستندات واعتمادها',
            'snapshot' => ['result' => ['net_benefit' => 150000.00]],
        ]);

        // 2. المنشئ يحاول اعتماد نفس المطالبة بنفسه -> يُحظر بـ 403
        $response = $this->post(route('benefits.claims.approve', $claim));
        $response->assertStatus(403);

        $claim->refresh();
        $this->assertSame('submitted', $claim->status);

        // 3. مستخدم مستقل (Checker) يقوم بالاعتماد -> ينجح
        $this->actingAs($this->checker);
        $approveResponse = $this->post(route('benefits.claims.approve', $claim));
        $approveResponse->assertRedirect();

        $claim->refresh();
        $this->assertSame('approved', $claim->status);
        $this->assertSame($this->checker->id, $claim->approved_by);
    }

    public function test_maker_cannot_disburse_their_own_benefit_claim_when_enforced(): void
    {
        config(['sanad.enforce_maker_checker' => true]);

        $claim = BenefitClaim::create([
            'member_id' => $this->member->id,
            'case_type' => 'retirement',
            'reason' => 'بلوغ سن التقاعد',
            'settlement_date' => '2026-09-01',
            'status' => 'approved',
            'created_by' => $this->maker->id,
            'approved_by' => $this->checker->id,
            'calculated_amount' => 50000.00,
            'rule_version' => 'v1',
            'snapshot' => ['result' => ['net_benefit' => 50000.00]],
        ]);

        // المحاسب المنشئ يحاول صرف المطالبة -> يُمنع بـ 403
        $this->actingAs($this->maker);
        $response = $this->post(route('benefits.claims.pay', $claim), [
            'payment_method' => 'bank_transfer',
            'payment_date' => '2026-09-02',
        ]);
        $response->assertStatus(403);
    }

    public function test_maker_cannot_approve_their_own_loan_request_when_enforced(): void
    {
        config(['sanad.enforce_maker_checker' => true]);

        $loan = Loan::create([
            'member_id' => $this->member->id,
            'total_paid_subscriptions' => 10000,
            'allowed_loan_amount' => 20000,
            'requested_loan_amount' => 10000,
            'interest_rate' => 10,
            'duration_months' => 12,
            'total_amount_with_interest' => 11000,
            'monthly_installment' => 916,
            'first_installment' => 924,
            'loan_date' => '2026-09-01',
            'status' => 'pending',
            'created_by' => $this->maker->id,
        ]);

        $this->actingAs($this->maker);
        $response = $this->post(route('loans.approve', $loan->id));
        $response->assertStatus(403);

        $loan->refresh();
        $this->assertSame('pending', $loan->status);
    }

    public function test_maker_cannot_approve_their_own_loan_memo_when_enforced(): void
    {
        config(['sanad.enforce_maker_checker' => true]);

        $memo = LoanMemo::create([
            'serial_number' => 'MEMO-2026-001',
            'memo_date' => '2026-09-01',
            'status' => 'draft',
            'created_by' => $this->maker->id,
        ]);

        $this->actingAs($this->maker);
        $response = $this->post(route('loans.memos.approve', $memo->id), [
            'payment_method' => 'bank_transfer',
        ]);
        $response->assertStatus(403);

        $memo->refresh();
        $this->assertSame('draft', $memo->status);
    }

    public function test_maker_cannot_destroy_their_own_voucher_when_enforced(): void
    {
        config(['sanad.enforce_maker_checker' => true]);

        $voucher = \App\Models\Voucher::create([
            'voucher_number' => 'VCH-TEST-001',
            'type' => 'receipt',
            'amount' => 1000.00,
            'voucher_date' => '2026-09-01',
            'payment_method' => 'cash',
            'created_by' => $this->maker->id,
        ]);

        // المنشئ يحاول حذف السند بنفسه -> يُحظر بـ 403
        $this->actingAs($this->maker);
        $response = $this->delete(route('vouchers.destroy', $voucher));
        $response->assertStatus(403);

        $this->assertDatabaseHas('vouchers', ['id' => $voucher->id]);

        // مستخدم آخر (Checker) يقوم بالحذف -> ينجح
        $this->actingAs($this->checker);
        $response = $this->delete(route('vouchers.destroy', $voucher));
        $response->assertRedirect();
        $this->assertDatabaseMissing('vouchers', ['id' => $voucher->id]);
    }

    public function test_maker_cannot_reverse_their_own_manual_journal_entry_when_enforced(): void
    {
        config(['sanad.enforce_maker_checker' => true]);

        $acc1 = \App\Models\Account::firstOrCreate(['code' => '1101'], ['name' => 'البنك', 'type' => 'asset', 'is_active' => true]);
        $acc2 = \App\Models\Account::firstOrCreate(['code' => '4101'], ['name' => 'الاشتراكات', 'type' => 'revenue', 'is_active' => true]);

        $entry = \App\Models\JournalEntry::create([
            'date' => '2026-09-01',
            'description' => 'قيد يدوي تجريبي',
            'status' => 'posted',
            'created_by' => $this->maker->id,
        ]);

        $entry->lines()->create(['account_id' => $acc1->id, 'debit' => 500, 'credit' => 0]);
        $entry->lines()->create(['account_id' => $acc2->id, 'debit' => 0, 'credit' => 500]);

        // المنشئ يحاول عكس القيد بنفسه -> يُحظر بـ 403
        $this->actingAs($this->maker);
        $response = $this->delete(route('journal_entries.destroy', $entry->id));
        $response->assertStatus(403);

        // مستخدم آخر يعكس القيد -> ينجح
        $this->actingAs($this->checker);
        $response = $this->delete(route('journal_entries.destroy', $entry->id));
        $response->assertRedirect();
        $this->assertEquals('reversed', $entry->fresh()->status);
        $this->assertDatabaseHas('journal_entries', [
            'id' => $entry->id,
            'status' => 'reversed',
        ]);
    }

    public function test_closer_cannot_reopen_their_own_monthly_closing_when_enforced(): void
    {
        config(['sanad.enforce_maker_checker' => true]);

        $closing = \App\Models\MonthlyClosing::create([
            'year' => 2026,
            'month' => 8,
            'starts_at' => '2026-08-01',
            'ends_at' => '2026-08-31',
            'status' => 'closed',
            'closed_at' => '2026-09-01 10:00:00',
            'closed_by' => $this->maker->id,
        ]);

        // المستخدم الذي أغلق الشهر يحاول إعادة فتحه -> يُحظر بـ 403
        $this->actingAs($this->maker);
        $response = $this->post(route('monthly_closings.reopen', $closing), [
            'reopen_reason' => 'إعادة فتح لمراجعة الحسابات',
        ]);
        $response->assertStatus(403);

        $closing->refresh();
        $this->assertSame('closed', $closing->status);

        // مستخدم آخر (Checker) يعيد الفتح -> ينجح
        $this->actingAs($this->checker);
        $response = $this->post(route('monthly_closings.reopen', $closing), [
            'reopen_reason' => 'إعادة فتح معتمدة لمراجعة الحسابات',
        ]);
        $response->assertRedirect();

        $closing->refresh();
        $this->assertSame('open', $closing->status);
    }

    public function test_creator_cannot_toggle_payment_of_monthly_subscription_when_enforced(): void
    {
        config(['sanad.enforce_maker_checker' => true]);

        \App\Models\Account::firstOrCreate(['code' => '1101'], ['name' => 'البنك', 'type' => 'asset', 'is_active' => true]);
        \App\Models\Account::firstOrCreate(['code' => '4101'], ['name' => 'الاشتراكات', 'type' => 'revenue', 'is_active' => true]);

        $subscription = \App\Models\MonthlySubscription::create([
            'member_id' => $this->member->id,
            'month' => 9,
            'year' => 2026,
            'basic_salary' => 5000,
            'deduction_percentage' => 7.0,
            'subscription_amount' => 350,
            'is_paid' => false,
            'created_by' => $this->maker->id,
        ]);

        // المنشئ يحاول تسجيل السداد والاعتماد بنفسه -> يُحظر بـ 403
        $this->actingAs($this->maker);
        $response = $this->post(route('subscriptions.toggle', $subscription->id));
        $response->assertStatus(403);

        $subscription->refresh();
        $this->assertFalse((bool) $subscription->is_paid);

        // مستخدم آخر (Checker) يعتمد السداد -> ينجح
        $this->actingAs($this->checker);
        $response = $this->post(route('subscriptions.toggle', $subscription->id));
        $response->assertRedirect();

        $subscription->refresh();
        $this->assertTrue((bool) $subscription->is_paid);
        $this->assertSame($this->checker->id, $subscription->approved_by);
    }

    public function test_creator_cannot_commit_their_own_payroll_reconciliation_batch_when_enforced(): void
    {
        config(['sanad.enforce_maker_checker' => true]);

        $batch = \App\Models\PayrollReconciliationBatch::create([
            'batch_uuid' => 'reconciliation_test_uuid_123',
            'year' => 2026,
            'month' => 9,
            'stream' => 'all',
            'status' => 'previewed',
            'created_by' => $this->maker->id,
            'reconciliation_data' => [],
            'summary' => [],
        ]);

        // المنشئ يحاول ترحيل واعتماد التسوية بنفسه -> يُحظر بـ 403
        $this->actingAs($this->maker);
        $response = $this->post(route('payroll_reconciliation.commit'), [
            'cache_key' => 'reconciliation_test_uuid_123',
        ]);
        $response->assertStatus(403);
    }

    public function test_creator_cannot_cancel_check_when_enforced(): void
    {
        config(['sanad.enforce_maker_checker' => true]);

        $bank = \App\Models\Bank::create([
            'name' => 'بنك مصر',
            'branch' => 'الفرع الرئيسي',
            'account_type' => 'جاري',
            'account_number' => '1234567890',
            'iban' => 'EG123456789012345678901234567',
        ]);
        $book = \App\Models\Checkbook::create([
            'bank_id' => $bank->id,
            'bank_name' => 'بنك مصر',
            'book_number' => 'BK-100',
            'start_check_number' => '1001',
            'end_check_number' => '1010',
            'total_checks' => 10,
            'status' => 'active',
        ]);
        $check = \App\Models\Check::create([
            'bank_id' => $bank->id,
            'checkbook_id' => $book->id,
            'check_number' => '1001',
            'amount' => 5000,
            'status' => 'issued',
            'created_by' => $this->maker->id,
        ]);

        // منشئ الشيك يحاول إلغاءه بنفسه -> يُحظر بـ 403
        $this->actingAs($this->maker);
        $response = $this->post(route('checks.cancel', $check), [
            'cancellation_reason' => 'إلغاء لخطأ في الاسم',
        ]);
        $response->assertStatus(403);

        $check->refresh();
        $this->assertSame('issued', $check->status);

        // مستخدم آخر (Checker) يقوم بالإلغاء -> ينجح
        $this->actingAs($this->checker);
        $response = $this->post(route('checks.cancel', $check), [
            'cancellation_reason' => 'إلغاء معتمد لخطأ في الاسم',
        ]);
        $response->assertRedirect();

        $check->refresh();
        $this->assertSame('cancelled', $check->status);
    }

    public function test_maker_cannot_reject_their_own_benefit_claim_when_enforced(): void
    {
        config(['sanad.enforce_maker_checker' => true]);

        $claim = BenefitClaim::create([
            'member_id' => $this->member->id,
            'case_type' => 'retirement',
            'reason' => 'بلوغ سن التقاعد',
            'settlement_date' => '2026-09-01',
            'status' => 'submitted',
            'created_by' => $this->maker->id,
            'calculated_amount' => 150000.00,
            'rule_version' => 'v1',
            'review_notes' => 'تم استيفاء وفحص الموارد والمستندات واعتمادها',
            'snapshot' => ['result' => ['net_benefit' => 150000.00]],
        ]);

        // المنشئ يحاول رفض نفس المطالبة بنفسه -> يُحظر بـ 403
        $this->actingAs($this->maker);
        $response = $this->post(route('benefits.claims.reject', $claim), [
            'review_notes' => 'رفض غير مصرح به من المنشئ',
        ]);
        $response->assertStatus(403);

        $claim->refresh();
        $this->assertSame('submitted', $claim->status);

        // مستخدم مستقل (Checker) يقوم بالرفض -> ينجح
        $this->actingAs($this->checker);
        $response = $this->post(route('benefits.claims.reject', $claim), [
            'review_notes' => 'مستندات غير مستوفاة قانونياً',
        ]);
        $response->assertRedirect();

        $claim->refresh();
        $this->assertSame('rejected', $claim->status);
    }

    public function test_maker_cannot_reject_their_own_loan_when_enforced(): void
    {
        config(['sanad.enforce_maker_checker' => true]);

        $loan = Loan::create([
            'member_id' => $this->member->id,
            'requested_loan_amount' => 5000,
            'duration_months' => 12,
            'loan_date' => '2026-09-01',
            'total_paid_subscriptions' => 10000,
            'allowed_loan_amount' => 7500,
            'interest_rate' => 12.5,
            'total_amount_with_interest' => 5625,
            'monthly_installment' => 468.75,
            'status' => 'pending',
            'created_by' => $this->maker->id,
        ]);

        // المنشئ يحاول رفض طلبه بنفسه -> يُحظر بـ 403
        $this->actingAs($this->maker);
        $response = $this->post(route('loans.reject', $loan->id));
        $response->assertStatus(403);

        $loan->refresh();
        $this->assertSame('pending', $loan->status);

        // مستخدم مستقل (Checker) يقوم بالرفض -> ينجح
        $this->actingAs($this->checker);
        $response = $this->post(route('loans.reject', $loan->id));
        $response->assertRedirectToRoute('loans.approvals');

        $loan->refresh();
        $this->assertSame('rejected', $loan->status);
    }
}

