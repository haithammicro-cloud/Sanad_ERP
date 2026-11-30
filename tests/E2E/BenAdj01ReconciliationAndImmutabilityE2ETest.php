<?php

namespace Tests\E2E;

use App\Models\Account;
use App\Models\AuditLog;
use App\Models\BenefitClaim;
use App\Models\BenefitVoucher;
use App\Models\Check;
use App\Models\FinancialPeriod;
use App\Models\JournalEntry;
use App\Models\JournalEntryLine;
use App\Models\Loan;
use App\Models\LoanInstallment;
use App\Models\Member;
use App\Models\MemberSalary;
use App\Models\MonthlyClosing;
use App\Models\MonthlySubscription;
use App\Models\SalaryUpdate;
use App\Models\Voucher;
use Illuminate\Support\Facades\DB;

class BenAdj01ReconciliationAndImmutabilityE2ETest extends E2ETestCase
{
    private function createMember581HistoricalPair(string $diffStatus = 'pending'): array
    {
        $member = $this->createMember581Fixture(withUnpaidLeave: false);

        $this->actingAs($this->maker)
            ->post(route('benefits.claims.store'), [
                'member_id' => $member->id,
                'settlement_date' => '2026-01-02',
                'reason' => 'بلوغ سن التقاعد القانوني',
                'historical_entry_mode' => 1,
                'historical_disbursed_amount' => 141512.00,
                'historical_check_number' => '00991700361562',
                'historical_disbursed_at' => '2026-02-15',
                'difference_status' => $diffStatus,
                'retroactive_difference_amount' => 14654.62,
                'difference_check_number' => $diffStatus === 'paid' ? '990011' : null,
                'difference_check_date' => $diffStatus === 'paid' ? '2026-04-01' : null,
                'unpaid_secondment_contributions' => 1931.36,
                'secondment_deduction_type' => 'unpaid_leave',
                'secondment_delay_interest_rate' => 0,
                'custom_deductions' => [
                    ['name' => 'فرق تحصيل الاشتراكات', 'amount' => 107.72, 'notes' => '07/2025-01/2026'],
                ],
            ])
            ->assertRedirect();

        $original = BenefitClaim::where('member_id', $member->id)->where('claim_type', 'original')->firstOrFail();
        $adjustment = BenefitClaim::where('parent_claim_id', $original->id)->where('claim_type', 'adjustment')->firstOrFail();

        return [$member, $original, $adjustment];
    }

    // =========================================================================
    // TIER 1 — F4: Destroy Immutability, Reversal & Audit Trail (R5 / AGENTS.md)
    // =========================================================================

    public function test_t1_f4_01_destroy_unapproved_draft_claim_succeeds_without_touching_ledger(): void
    {
        $member = $this->createMember581Fixture(withUnpaidLeave: false);

        $this->actingAs($this->maker)
            ->post(route('benefits.claims.store'), [
                'member_id' => $member->id,
                'settlement_date' => '2026-01-02',
                'reason' => 'بلوغ سن التقاعد القانوني',
            ])
            ->assertRedirect();

        $claim = BenefitClaim::where('member_id', $member->id)->firstOrFail();
        $this->assertSame('submitted', $claim->status);
        $jeCountBefore = JournalEntry::count();

        $res = $this->actingAs($this->maker)->delete(route('benefits.claims.destroy', $claim));
        $res->assertRedirect(route('benefits.claims.index'));
        $res->assertSessionHas('success');

        $this->assertNull(BenefitClaim::find($claim->id));
        $this->assertSame($jeCountBefore, JournalEntry::count());
        $this->assertDatabaseHas('audit_logs', [
            'route_name' => 'benefits.claims.destroy',
            'auditable_type' => BenefitClaim::class,
            'auditable_id' => $claim->id,
        ]);
    }

    public function test_t1_f4_02_destroy_approved_unpaid_claim_blocked_until_unapproved(): void
    {
        $member = $this->createMember581Fixture(withUnpaidLeave: false);

        $this->actingAs($this->maker)
            ->post(route('benefits.claims.store'), [
                'member_id' => $member->id,
                'settlement_date' => '2026-01-02',
                'reason' => 'بلوغ سن التقاعد القانوني',
            ])
            ->assertRedirect();

        $claim = BenefitClaim::where('member_id', $member->id)->firstOrFail();

        $this->actingAs($this->checker)
            ->post(route('benefits.claims.approve', $claim), ['confirm_resources_verified' => 1])
            ->assertRedirect();
        $this->assertSame('approved', $claim->fresh()->status);

        // Attempt delete while approved -> blocked
        $blocked = $this->actingAs($this->maker)->delete(route('benefits.claims.destroy', $claim));
        $blocked->assertSessionHasErrors('error');
        $this->assertNotNull(BenefitClaim::find($claim->id));

        // Unapprove -> succeeds, then destroy succeeds
        $this->actingAs($this->checker)
            ->post(route('benefits.claims.unapprove', $claim))
            ->assertRedirect();
        $this->assertNotSame('approved', $claim->fresh()->status);

        $this->actingAs($this->maker)
            ->delete(route('benefits.claims.destroy', $claim))
            ->assertRedirect(route('benefits.claims.index'));
        $this->assertNull(BenefitClaim::find($claim->id));
    }

    public function test_t1_f4_03_force_destroy_paid_claim_reverses_journal_entries_without_physical_delete(): void
    {
        $member = $this->createMember581Fixture(withUnpaidLeave: false);
        $claim = $this->createAndPayStandardBenefitClaim($member, '2026-01-02', '2026-02-10');

        $originalEntry = JournalEntry::where('reference_type', BenefitClaim::class)
            ->where('reference_id', $claim->id)
            ->firstOrFail();

        $res = $this->actingAs($this->superAdmin)
            ->delete(route('benefits.claims.destroy', ['claim' => $claim->id, 'force' => 1]));

        $res->assertRedirect(route('benefits.claims.index'));

        // AGENTS.md Invariant: Original JournalEntry MUST still exist and be reversed, NEVER deleted!
        $refreshedEntry = JournalEntry::find($originalEntry->id);
        $this->assertNotNull($refreshedEntry, 'AGENTS.md violation: JournalEntry was physically deleted instead of reversed!');
        $this->assertSame('reversed', $refreshedEntry->status);
        $this->assertNotNull($refreshedEntry->reversed_by_id);

        $reversalEntry = JournalEntry::find($refreshedEntry->reversed_by_id);
        $this->assertNotNull($reversalEntry);
        $this->assertSame('posted', $reversalEntry->status);
        $this->assertSame($originalEntry->id, $reversalEntry->reversal_of_id);

        $this->assertNoPhysicalDeleteOnLedger();
        $this->assertTrialBalanceBalanced();
    }

    public function test_t1_f4_04_accounting_service_reverse_journal_entry_maintains_bank_balance_and_trial_balance(): void
    {
        $account5101 = Account::where('code', '5101')->firstOrFail();
        $balanceBefore = (float) $this->primaryBank->fresh()->current_balance;

        // Post manual JE debiting 5101 and crediting Bank 1101 via HTTP (journal_entries.store)
        $this->actingAs($this->maker)
            ->post(route('journal_entries.store'), [
                'date' => '2026-02-10',
                'description' => 'قيد يدوي لاختبار العكس وتحديث رصيد البنك',
                'account_id' => [$account5101->id, $this->defaultBankAccount->id],
                'debit' => [5000.00, 0],
                'credit' => [0, 5000.00],
                'memo' => ['مصروف ميزة', 'بنك'],
            ])
            ->assertRedirect(route('journal_entries.index'));

        $entry = JournalEntry::latest('id')->firstOrFail();
        $balanceAfterPost = (float) $this->primaryBank->fresh()->current_balance;
        $this->assertSame(
            number_format($balanceBefore - 5000.00, 2, '.', ''),
            number_format($balanceAfterPost, 2, '.', '')
        );

        // Reverse via HTTP journal_entries.reverse route as superAdmin (Maker-Checker respected)
        $revRes = $this->actingAs($this->superAdmin)
            ->post(route('journal_entries.reverse', $entry->id), [
                'reason' => 'عكس قيد اختباري للتحقق من رصيد البنك',
            ]);
        $revRes->assertRedirect();

        $entry->refresh();
        $this->assertSame('reversed', $entry->status);
        $this->assertNotNull($entry->reversed_by_id);

        $balanceAfterReverse = (float) $this->primaryBank->fresh()->current_balance;
        $this->assertSame(
            number_format($balanceAfterPost + 5000.00, 2, '.', ''),
            number_format($balanceAfterReverse, 2, '.', '')
        );

        $this->assertTrialBalanceBalanced();
        $this->assertNoPhysicalDeleteOnLedger();
    }

    public function test_t1_f4_05_all_benefit_and_check_mutations_write_audit_logs_with_user_and_ip(): void
    {
        $member = $this->createMember581Fixture(withUnpaidLeave: false);
        $claim = $this->createAndPayStandardBenefitClaim($member, '2026-01-02', '2026-02-10');
        $check = $claim->checks()->firstOrFail();

        $this->assertDatabaseHas('audit_logs', [
            'auditable_type' => BenefitClaim::class,
            'auditable_id' => $claim->id,
        ]);

        // Cancel check (or M2 approve) and verify AuditLog includes action, user_id & ip_address
        $cancelRes = $this->actingAs($this->checker)
            ->post(route('checks.cancel', $check), ['cancellation_reason' => 'اختبار سجل التدقيق']);
        $cancelRes->assertRedirect()->assertSessionHas('success');
        $this->assertSame('cancelled', $check->fresh()->status);

        $log = AuditLog::where('auditable_type', Check::class)
            ->where('auditable_id', $check->id)
            ->where('action', '!=', 'created')
            ->latest('id')
            ->first();

        $this->assertNotNull($log);
        $this->assertContains($log->action, ['checks.cancel', 'post checks.cancel', 'cancelled', 'updated']);
        $this->assertSame($this->checker->id, $log->user_id);
        $this->assertNotEmpty($log->ip_address);
    }

    // =========================================================================
    // TIER 1 — F5: BEN-ADJ-01 Reconciliation Cards & Salary Display (R4)
    // =========================================================================

    public function test_t1_f5_01_historical_child_adjustment_claim_has_historical_entry_mode_false(): void
    {
        [, $original, $adjustment] = $this->createMember581HistoricalPair('pending');

        $this->assertTrue((bool) $original->historical_entry_mode);
        $this->assertFalse((bool) $adjustment->historical_entry_mode, 'Child adjustment claim MUST have historical_entry_mode = false.');
    }

    public function test_t1_f5_02_ben_adj_01_show_renders_non_inverted_amounts_for_child_claim(): void
    {
        [, , $adjustment] = $this->createMember581HistoricalPair('pending');

        $response = $this->actingAs($this->checker)
            ->get(route('benefits.claims.show', $adjustment));

        $response->assertOk();
        $response->assertSee('BEN-ADJ-01');
        $response->assertDontSee('بيانات الإدخال التاريخي المركب');
        $response->assertDontSee('المنصرف فعلياً وقت الخروج:');
        $response->assertSeeInOrder([
            'إجمالي استحقاق الميزة المعاد احتسابه بموجب التعديل/اللائحة:',
            '156,166.62',
            'يخصم: ما سبق صرفه للعضو بالمطالبة الأصلية',
            '141,512.00',
            'صافي فروق الاستحقاق المستحقة للصرف:',
            '14,654.62',
        ]);

        // Adjacent label-to-value check on tag-stripped HTML (catches swapping 141,512.00 and 14,654.62 even if net box shows 14,654.62)
        $plainText = preg_replace('/\s+/u', ' ', strip_tags($response->getContent()));
        $this->assertStringContainsString(
            'إجمالي استحقاق الميزة المعاد احتسابه بموجب التعديل/اللائحة: 156,166.62 ج.م',
            $plainText
        );
        $this->assertStringContainsString(
            'يخصم: ما سبق صرفه للعضو بالمطالبة الأصلية رقم #'.$adjustment->parent_claim_id.': - 141,512.00 ج.م',
            $plainText
        );
        $this->assertStringContainsString(
            'صافي فروق الاستحقاق المستحقة للصرف: 14,654.62 ج.م',
            $plainText
        );
    }

    public function test_t1_f5_03_ben_adj_01_show_displays_post_amendment_salary_and_decision_without_parent_overwrite(): void
    {
        [, $original, $adjustment] = $this->createMember581HistoricalPair('pending');

        // Force parent claim salary_used to 3,140.34 (the pre-fix bug case) to confirm show() never overwrites child 3,575.27
        $origSnap = $original->snapshot;
        $origSnap['data']['basic_salary'] = 3140.34;
        $original->update(['snapshot' => $origSnap]);

        $response = $this->actingAs($this->checker)
            ->get(route('benefits.claims.show', $adjustment));

        $response->assertOk();
        $response->assertSee('3,575.27');
        $response->assertSee('691 لسنة 2026');
        $response->assertDontSee('نفس أجر الاحتساب المعتمد لأصل الميزة التأمينية');
        $response->assertDontSee('3,140.34');
    }

    public function test_t1_f5_04_ben_adj_01_parent_claim_show_and_create_adjustment_page_consistent(): void
    {
        [$member] = $this->createMember581HistoricalPair('pending');

        // Create a second member who retired normally at 3,234.55 before 691/2026, then got 691/2026
        $member2 = Member::create([
            'employee_id' => '582-ADJ',
            'national_id' => '26604042401493',
            'name' => 'عضو مسار التسوية العادي',
            'birth_date' => '1966-01-02',
            'hiring_date' => '1995-12-02',
            'join_date' => '1996-08-01',
            'retirement_date' => '2026-01-02',
            'basic_salary' => 3234.55,
            'is_founder' => false,
            'status' => 'active',
        ]);
        $suOld = SalaryUpdate::create([
            'title' => 'أجر 2025',
            'salary_date' => '2025-01-01',
            'effective_date' => '2025-01-01',
            'approval_date' => '2026-01-06',
            'decision_number' => '15 لسنة 2026',
            'total_members' => 1,
            'status' => 'active',
        ]);
        MemberSalary::create([
            'member_id' => $member2->id,
            'salary_update_id' => $suOld->id,
            'basic_salary' => 3234.55,
            'salary_date' => '2025-01-01',
            'effective_date' => '2025-01-01',
            'effective_from' => '2025-01-01',
            'effective_to' => '2025-12-31',
        ]);

        $parentClaim = $this->createAndPayStandardBenefitClaim($member2, '2026-01-02', '2026-02-15');
        $paidAmount = (float) $parentClaim->calculated_amount; // 143,128.84

        // Now Decision 691/2026 arrives retroactively
        $suNew = SalaryUpdate::create([
            'title' => 'الأجر الوظيفي في 01-07-2024 + 3.5%',
            'salary_date' => '2026-01-01',
            'effective_date' => '2026-01-01',
            'approval_date' => '2026-03-09',
            'decision_number' => '691 لسنة 2026',
            'total_members' => 1,
            'status' => 'active',
        ]);
        MemberSalary::create([
            'member_id' => $member2->id,
            'salary_update_id' => $suNew->id,
            'basic_salary' => 3575.27,
            'salary_date' => '2026-01-01',
            'effective_date' => '2026-01-01',
            'effective_from' => '2026-01-01',
            'effective_to' => '2026-12-31',
        ]);

        $expectedNew = 158205.70;
        $expectedDiff = round($expectedNew - $paidAmount, 2); // 15,076.86

        $showParent = $this->actingAs($this->maker)->get(route('benefits.claims.show', $parentClaim));
        $showParent->assertOk();
        $showParent->assertSee(number_format($paidAmount, 2));
        $showParent->assertSee(number_format($expectedNew, 2));
        $showParent->assertSee(number_format($expectedDiff, 2));

        $createAdj = $this->actingAs($this->maker)->get(route('benefits.claims.adjustments.create', $parentClaim));
        $createAdj->assertOk();
        $createAdj->assertSee(number_format($paidAmount, 2));
        $createAdj->assertSee(number_format($expectedNew, 2));
        $createAdj->assertSee(number_format($expectedDiff, 2));
    }

    public function test_t1_f5_05_ben_adj_01_pdf_and_dossier_views_match_show_numbers(): void
    {
        [, , $adjustment] = $this->createMember581HistoricalPair('paid');

        $dossier = $this->actingAs($this->checker)->get(route('benefits.claims.dossier', $adjustment));
        $dossier->assertOk();
        $dossier->assertSee('3,575.27');
        $dossier->assertSee('14,654.62');

        $pdf = $this->actingAs($this->checker)->get(route('benefits.claims.pdf', $adjustment));
        $pdf->assertOk();
        $pdf->assertHeader('Content-Type', 'application/pdf');
    }

    // =========================================================================
    // TIER 1 — F9: sanad:verify-integrity & Forensic DB Consistency (R5)
    // =========================================================================

    public function test_t1_f9_01_sanad_verify_integrity_passes_after_proper_claim_and_check_flow(): void
    {
        $member = $this->createMember581Fixture(withUnpaidLeave: false);
        $this->createAndPayStandardBenefitClaim($member, '2026-01-02', '2026-02-10');

        $this->artisan('sanad:verify-integrity')->assertExitCode(0);
    }

    public function test_t1_f9_02_sanad_verify_integrity_detects_paid_claim_without_benefit_voucher(): void
    {
        $member = $this->createMember581Fixture(withUnpaidLeave: false);

        // Simulate pre-fix sanad4 Claim 20: status='paid' with NO Voucher.benefit_claim_id and NO BenefitVoucher
        BenefitClaim::create([
            'member_id' => $member->id,
            'case_type' => 'retirement',
            'reason' => 'بلوغ سن التقاعد',
            'settlement_date' => '2026-01-02',
            'status' => 'paid',
            'calculated_amount' => 141512.00,
            'claim_type' => 'original',
            'rule_version' => 'v1',
            'snapshot' => ['data' => ['basic_salary' => 3234.55], 'result' => ['net_benefit' => 141512.00]],
        ]);

        $this->artisan('sanad:verify-integrity')->assertExitCode(1);
    }

    public function test_t1_f9_03_sanad_verify_integrity_detects_dangling_voucher_pointing_to_missing_je(): void
    {
        $member = $this->createMember581Fixture(withUnpaidLeave: false);

        // Simulate dangling Vouchers 4583/4584 pointing to a non-existent JournalEntry ID
        DB::statement('PRAGMA defer_foreign_keys = ON');
        Voucher::create([
            'voucher_number' => 'PV-DANGLING-01',
            'type' => 'payment',
            'amount' => 141512.00,
            'member_id' => $member->id,
            'payment_method' => 'cheque',
            'voucher_date' => '2026-02-15',
            'journal_entry_id' => 999999,
            'notes' => 'سند معلق لقيد محذوف',
        ]);

        $this->artisan('sanad:verify-integrity')->assertExitCode(1);
    }

    public function test_t1_f9_04_retroactive_differences_report_identifies_members_after_salary_update_approval(): void
    {
        $member = Member::create([
            'employee_id' => '581-RETRO',
            'national_id' => '26605052401493',
            'name' => 'عضو تقرير الأثر الرجعي',
            'birth_date' => '1966-01-02',
            'hiring_date' => '1995-12-02',
            'join_date' => '1996-08-01',
            'retirement_date' => '2026-01-02',
            'basic_salary' => 3234.55,
            'status' => 'active',
        ]);

        $suOld = SalaryUpdate::create([
            'title' => 'أجر قبل التعديل',
            'salary_date' => '2025-01-01',
            'effective_date' => '2025-01-01',
            'approval_date' => '2026-01-06',
            'decision_number' => '15 لسنة 2026',
            'total_members' => 1,
            'status' => 'active',
        ]);
        MemberSalary::create([
            'member_id' => $member->id,
            'salary_update_id' => $suOld->id,
            'basic_salary' => 3234.55,
            'salary_date' => '2025-01-01',
            'effective_date' => '2025-01-01',
            'effective_from' => '2025-01-01',
            'effective_to' => '2025-12-31',
        ]);

        $this->createAndPayStandardBenefitClaim($member, '2026-01-02', '2026-02-15');

        $suNew = SalaryUpdate::create([
            'title' => 'قرار 691 لسنة 2026',
            'salary_date' => '2026-01-01',
            'effective_date' => '2026-01-01',
            'approval_date' => '2026-03-09',
            'decision_number' => '691 لسنة 2026',
            'total_members' => 1,
            'status' => 'active',
        ]);
        MemberSalary::create([
            'member_id' => $member->id,
            'salary_update_id' => $suNew->id,
            'basic_salary' => 3575.27,
            'salary_date' => '2026-01-01',
            'effective_date' => '2026-01-01',
            'effective_from' => '2026-01-01',
            'effective_to' => '2026-12-31',
        ]);

        $res = $this->actingAs($this->checker)->get(route('benefits.claims.retroactive'));
        $res->assertOk();
        $res->assertSee('عضو تقرير الأثر الرجعي');
        $res->assertSee('15,076.86');
    }

    public function test_t1_f9_05_closed_period_prevents_journal_entry_reversal_and_posting(): void
    {
        $account5101 = Account::where('code', '5101')->firstOrFail();

        $this->actingAs($this->maker)
            ->post(route('journal_entries.store'), [
                'date' => '2026-02-10',
                'description' => 'قيد يدوي لاختبار حظر العكس في فترة مقفلة',
                'account_id' => [$account5101->id, $this->defaultBankAccount->id],
                'debit' => [1000.00, 0],
                'credit' => [0, 1000.00],
            ])
            ->assertRedirect(route('journal_entries.index'));

        $entry = JournalEntry::latest('id')->firstOrFail();

        // Close FinancialPeriod for 2026
        FinancialPeriod::where('year', 2026)->update(['status' => 'closed']);

        $rev = $this->actingAs($this->superAdmin)->post(route('journal_entries.reverse', $entry->id), [
            'reason' => 'محاولة عكس في فترة مقفلة',
        ]);
        $rev->assertSessionHasErrors();
        $this->assertSame('posted', $entry->fresh()->status);

        $jeCountBeforePost = JournalEntry::count();
        $postInClosed = $this->actingAs($this->maker)->post(route('journal_entries.store'), [
            'date' => '2026-02-10',
            'description' => 'محاولة ترحيل قيد في فترة مقفلة',
            'account_id' => [$account5101->id, $this->defaultBankAccount->id],
            'debit' => [500.00, 0],
            'credit' => [0, 500.00],
        ]);
        $postInClosed->assertSessionHasErrors();
        $this->assertSame($jeCountBeforePost, JournalEntry::count());
    }

    // =========================================================================
    // TIER 2 — F4 Boundary & Corner Cases
    // =========================================================================

    public function test_t2_f4_01_non_super_admin_force_delete_on_paid_claim_blocked(): void
    {
        $member = $this->createMember581Fixture(withUnpaidLeave: false);
        $claim = $this->createAndPayStandardBenefitClaim($member, '2026-01-02', '2026-02-10');

        $regularUser = $this->createUserWithPermissions(['benefits.view', 'benefits.create']);

        $res = $this->actingAs($regularUser)
            ->delete(route('benefits.claims.destroy', ['claim' => $claim->id, 'force' => 1]));

        $res->assertSessionHasErrors('error');
        $this->assertNotNull(BenefitClaim::find($claim->id));
        $this->assertSame('paid', $claim->fresh()->status);
    }

    public function test_t2_f4_02_double_reversal_prevention_on_already_reversed_je(): void
    {
        $account5101 = Account::where('code', '5101')->firstOrFail();

        $this->actingAs($this->maker)
            ->post(route('journal_entries.store'), [
                'date' => '2026-02-10',
                'description' => 'قيد يدوي لاختبار منع العكس المزدوج',
                'account_id' => [$account5101->id, $this->defaultBankAccount->id],
                'debit' => [2500.00, 0],
                'credit' => [0, 2500.00],
            ])
            ->assertRedirect(route('journal_entries.index'));

        $entry = JournalEntry::latest('id')->firstOrFail();

        // First reversal via HTTP (superAdmin !== maker, Maker-Checker satisfied)
        $this->actingAs($this->superAdmin)
            ->post(route('journal_entries.reverse', $entry->id), ['reason' => 'عكس أول'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $countAfterFirst = JournalEntry::count();
        $this->assertSame('reversed', $entry->fresh()->status);

        // Second reversal attempt on already-reversed JE via HTTP -> blocked with session errors
        $secondRev = $this->actingAs($this->superAdmin)
            ->post(route('journal_entries.reverse', $entry->id), ['reason' => 'عكس ثانٍ ممنوع']);

        $secondRev->assertSessionHasErrors('error');
        $this->assertSame($countAfterFirst, JournalEntry::count());
        $this->assertSame('reversed', $entry->fresh()->status);
        $this->assertTrialBalanceBalanced();
        $this->assertNoPhysicalDeleteOnLedger();
    }

    public function test_t2_f4_03_reversing_a_reversal_entry_is_blocked(): void
    {
        $account5101 = Account::where('code', '5101')->firstOrFail();

        $this->actingAs($this->maker)
            ->post(route('journal_entries.store'), [
                'date' => '2026-02-10',
                'description' => 'قيد يدوي لاختبار منع عكس القيد العكسي',
                'account_id' => [$account5101->id, $this->defaultBankAccount->id],
                'debit' => [3000.00, 0],
                'credit' => [0, 3000.00],
            ])
            ->assertRedirect(route('journal_entries.index'));

        $entry = JournalEntry::latest('id')->firstOrFail();

        // First reversal by checker (creates $reversalEntry with created_by = $checker->id)
        $this->actingAs($this->checker)
            ->post(route('journal_entries.reverse', $entry->id), ['reason' => 'عكس أول'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $reversalEntry = JournalEntry::findOrFail($entry->fresh()->reversed_by_id);
        $countBefore = JournalEntry::count();

        // Attempt to reverse the reversal entry by superAdmin (!== checker, so not blocked by checkNotSelf)
        $revOfRev = $this->actingAs($this->superAdmin)
            ->post(route('journal_entries.reverse', $reversalEntry->id), ['reason' => 'عكس قيد عكسي ممنوع']);

        $revOfRev->assertSessionHasErrors('error');
        $this->assertSame($countBefore, JournalEntry::count());
        $this->assertSame('posted', $reversalEntry->fresh()->status);
        $this->assertNull($reversalEntry->fresh()->reversed_by_id);
        $this->assertTrialBalanceBalanced();
        $this->assertNoPhysicalDeleteOnLedger();
    }

    public function test_t2_f4_04_restrict_on_delete_prevents_deleting_account_with_journal_lines(): void
    {
        $member = $this->createMember581Fixture(withUnpaidLeave: false);
        $this->createAndPayStandardBenefitClaim($member, '2026-01-02', '2026-02-10');

        $account5101 = Account::where('code', '5101')->firstOrFail();
        $linesBefore = JournalEntryLine::where('account_id', $account5101->id)->count();
        $this->assertGreaterThan(0, $linesBefore);

        $res = $this->actingAs($this->superAdmin)
            ->delete(route('accounts.destroy', $account5101));

        $res->assertSessionHasErrors('error');
        $this->assertNotNull(Account::find($account5101->id));
        $this->assertSame($linesBefore, JournalEntryLine::where('account_id', $account5101->id)->count());
    }

    public function test_t2_f4_05_maker_checker_self_approve_and_self_pay_blocked_on_benefit_claim(): void
    {
        config(['sanad.enforce_maker_checker' => true]);

        $member = $this->createMember581Fixture(withUnpaidLeave: false);

        $this->actingAs($this->maker)
            ->post(route('benefits.claims.store'), [
                'member_id' => $member->id,
                'settlement_date' => '2026-01-02',
                'reason' => 'بلوغ سن التقاعد القانوني',
            ])
            ->assertRedirect();

        $claim = BenefitClaim::where('member_id', $member->id)->firstOrFail();

        // Same user (maker) attempts self-approve -> 403 Forbidden
        $selfApprove = $this->actingAs($this->maker)
            ->post(route('benefits.claims.approve', $claim), ['confirm_resources_verified' => 1]);
        $selfApprove->assertForbidden();
        $this->assertSame('submitted', $claim->fresh()->status);

        // Checker approves, then maker attempts self-pay -> 403 Forbidden
        $this->actingAs($this->checker)
            ->post(route('benefits.claims.approve', $claim), ['confirm_resources_verified' => 1])
            ->assertRedirect();

        $selfPay = $this->actingAs($this->maker)
            ->post(route('benefits.claims.pay', $claim), [
                'payment_method' => 'cheque',
                'checkbook_id' => $this->primaryCheckbook->id,
                'payment_date' => '2026-02-10',
            ]);
        $selfPay->assertForbidden();
        $this->assertSame('approved', $claim->fresh()->status);
    }

    // =========================================================================
    // TIER 2 — F5 Boundary & Corner Cases
    // =========================================================================

    public function test_t2_f5_01_adjustment_claim_on_submitted_or_rejected_parent_returns_422(): void
    {
        $member = $this->createMember581Fixture(withUnpaidLeave: false);

        $submitted = BenefitClaim::create([
            'member_id' => $member->id,
            'case_type' => 'retirement',
            'reason' => 'تقاعد',
            'settlement_date' => '2026-01-02',
            'status' => 'submitted',
            'calculated_amount' => 100000.00,
            'rule_version' => 'v1',
            'snapshot' => ['data' => []],
        ]);

        $this->actingAs($this->maker)
            ->get(route('benefits.claims.adjustments.create', $submitted))
            ->assertStatus(422);

        $this->actingAs($this->maker)
            ->post(route('benefits.claims.adjustments.store', $submitted), [
                'reason' => 'تسوية مرفوضة',
                'settlement_date' => '2026-03-15',
            ])
            ->assertStatus(422);

        $rejected = BenefitClaim::create([
            'member_id' => $member->id,
            'case_type' => 'retirement',
            'reason' => 'تقاعد',
            'settlement_date' => '2026-01-02',
            'status' => 'rejected',
            'calculated_amount' => 100000.00,
            'rule_version' => 'v1',
            'snapshot' => ['data' => []],
        ]);

        $this->actingAs($this->maker)
            ->post(route('benefits.claims.adjustments.store', $rejected), [
                'reason' => 'تسوية على مرفوضة',
                'settlement_date' => '2026-03-15',
            ])
            ->assertStatus(422);
    }

    public function test_t2_f5_02_zero_retroactive_difference_adjustment_attempt_rejected(): void
    {
        $member = Member::create([
            'employee_id' => '582-NODIFF',
            'national_id' => '26606062401493',
            'name' => 'عضو بدون فروق أثر رجعي',
            'birth_date' => '1966-01-02',
            'hiring_date' => '1995-12-02',
            'join_date' => '1996-08-01',
            'retirement_date' => '2026-01-02',
            'basic_salary' => 3234.55,
            'status' => 'active',
        ]);
        $su = SalaryUpdate::create([
            'title' => 'أجر وحيد ثابت',
            'salary_date' => '2025-01-01',
            'effective_date' => '2025-01-01',
            'approval_date' => '2026-01-06',
            'decision_number' => '15 لسنة 2026',
            'total_members' => 1,
            'status' => 'active',
        ]);
        MemberSalary::create([
            'member_id' => $member->id,
            'salary_update_id' => $su->id,
            'basic_salary' => 3234.55,
            'salary_date' => '2025-01-01',
            'effective_date' => '2025-01-01',
            'effective_from' => '2025-01-01',
            'effective_to' => null,
        ]);

        $paidClaim = $this->createAndPayStandardBenefitClaim($member, '2026-01-02', '2026-02-15');

        $countBefore = BenefitClaim::count();

        $res = $this->actingAs($this->maker)
            ->post(route('benefits.claims.adjustments.store', $paidClaim), [
                'reason' => 'لا توجد فروق',
                'settlement_date' => '2026-03-15',
            ]);

        $res->assertSessionHasErrors('error');
        $this->assertSame($countBefore, BenefitClaim::count());
    }

    public function test_t2_f5_03_multiple_sequential_adjustments_do_not_double_count(): void
    {
        $member = $this->createMember581Fixture(withUnpaidLeave: false);

        $parent = BenefitClaim::create([
            'member_id' => $member->id,
            'case_type' => 'retirement',
            'reason' => 'بلوغ سن التقاعد القانوني',
            'settlement_date' => '2026-01-02',
            'status' => 'paid',
            'claim_type' => 'original',
            'calculated_amount' => 141512.00,
            'original_disbursed_amount' => 141512.00,
            'rule_version' => 'v1',
            'snapshot' => [
                'data' => ['basic_salary' => 3234.55],
                'result' => ['final_benefit' => 143128.84, 'total_deductions' => 2039.08, 'net_benefit' => 141089.76],
            ],
        ]);

        // First partial adjustment of 10,000.00 already paid
        BenefitClaim::create([
            'member_id' => $member->id,
            'claim_type' => 'adjustment',
            'parent_claim_id' => $parent->id,
            'case_type' => 'retirement',
            'reason' => 'تسوية جزئية أولى',
            'settlement_date' => '2026-03-10',
            'status' => 'paid',
            'calculated_amount' => 10000.00,
            'rule_version' => 'v1',
            'snapshot' => ['data' => []],
        ]);

        // Total previously settled = 141,512.00 + 10,000.00 = 151,512.00
        // New entitlement = 158,205.70 - 2,039.08 = 156,166.62
        // Remaining difference due MUST be 4,654.62 (NOT 14,654.62)
        $res = $this->actingAs($this->maker)
            ->post(route('benefits.claims.adjustments.store', $parent), [
                'reason' => 'تسوية متبقية ثانية',
                'settlement_date' => '2026-03-20',
            ]);
        $res->assertRedirect();

        $secondAdj = BenefitClaim::where('parent_claim_id', $parent->id)
            ->orderByDesc('id')
            ->firstOrFail();

        $this->assertSame('4654.62', number_format((float) $secondAdj->calculated_amount, 2, '.', ''));
    }

    public function test_t2_f5_04_adjustment_claim_never_overwrites_post_amendment_salary_with_parent_salary(): void
    {
        [, $original, $adjustment] = $this->createMember581HistoricalPair('pending');

        // Ensure parent claim carries 3,140.34 while adjustment carries 3,575.27
        $origSnap = $original->snapshot;
        $origSnap['data']['basic_salary'] = 3140.34;
        $original->update(['snapshot' => $origSnap]);

        $adjSnap = $adjustment->snapshot;
        $adjSnap['data']['basic_salary'] = 3575.27;
        $adjustment->update(['snapshot' => $adjSnap]);

        $res = $this->actingAs($this->checker)->get(route('benefits.claims.show', $adjustment));
        $res->assertOk();
        $res->assertSee('3,575.27');
        $res->assertDontSee('3,140.34');
    }

    public function test_t2_f5_05_unauthorized_viewer_without_benefits_view_gets_403(): void
    {
        [, , $adjustment] = $this->createMember581HistoricalPair('pending');

        $noBenefitsUser = $this->createUserWithPermissions(['checks.view']);

        $this->actingAs($noBenefitsUser)
            ->get(route('benefits.claims.show', $adjustment))
            ->assertForbidden();
    }

    // =========================================================================
    // TIER 2 — F9 Boundary & Corner Cases (sanad:verify-integrity)
    // =========================================================================

    public function test_t2_f9_01_verify_integrity_detects_active_voucher_with_reversed_je_unless_marked_cancelled(): void
    {
        $member = $this->createMember581Fixture(withUnpaidLeave: false);
        $account5101 = Account::where('code', '5101')->firstOrFail();

        $je = JournalEntry::create([
            'date' => '2026-02-15',
            'description' => 'قيد معكوس لاختبار السند',
            'status' => 'reversed',
            'created_by' => $this->maker->id,
        ]);
        JournalEntryLine::create([
            'journal_entry_id' => $je->id,
            'account_id' => $account5101->id,
            'debit' => 1000.00,
            'credit' => 0.00,
        ]);
        JournalEntryLine::create([
            'journal_entry_id' => $je->id,
            'account_id' => $this->defaultBankAccount->id,
            'debit' => 0.00,
            'credit' => 1000.00,
        ]);

        $voucher = Voucher::create([
            'voucher_number' => 'PV-F9-01',
            'type' => 'payment',
            'amount' => 1000.00,
            'member_id' => $member->id,
            'payment_method' => 'cheque',
            'voucher_date' => '2026-02-15',
            'journal_entry_id' => $je->id,
            'notes' => 'سند صرف نشط',
        ]);

        $this->artisan('sanad:verify-integrity')->assertExitCode(1);

        $voucher->update(['notes' => 'سند صرف [ملغى - قيد عكسي]']);

        $this->artisan('sanad:verify-integrity')->assertExitCode(0);
    }

    public function test_t2_f9_02_verify_integrity_enforces_0_01_egp_je_line_balance_boundary(): void
    {
        $account5101 = Account::where('code', '5101')->firstOrFail();

        $je = JournalEntry::create([
            'date' => '2026-02-15',
            'description' => 'قيد اختبار حد التوازن 0.01 ج.م',
            'status' => 'posted',
            'created_by' => $this->maker->id,
        ]);
        JournalEntryLine::create([
            'journal_entry_id' => $je->id,
            'account_id' => $account5101->id,
            'debit' => 1000.00,
            'credit' => 0.00,
        ]);
        $creditLine = JournalEntryLine::create([
            'journal_entry_id' => $je->id,
            'account_id' => $this->defaultBankAccount->id,
            'debit' => 0.00,
            'credit' => 999.99,
        ]);

        // 0.01 diff <= 0.01 tolerance passes Checks 1 & 2
        $this->artisan('sanad:verify-integrity')->assertExitCode(0);

        // 0.02 diff > 0.01 tolerance fails Checks 1 & 2
        $creditLine->update(['credit' => 999.98]);
        $this->artisan('sanad:verify-integrity')->assertExitCode(1);
    }

    public function test_t2_f9_03_verify_integrity_detects_dangling_je_reference_and_duplicate_active_jes(): void
    {
        $member = $this->createMember581Fixture(withUnpaidLeave: false);
        $account5101 = Account::where('code', '5101')->firstOrFail();

        // (A) Dangling non-reversed JournalEntry reference (reference_id = 999999)
        $danglingJe = JournalEntry::create([
            'date' => '2026-02-15',
            'description' => 'قيد بمرجع مفقود',
            'status' => 'posted',
            'reference_type' => BenefitClaim::class,
            'reference_id' => 999999,
            'created_by' => $this->maker->id,
        ]);
        JournalEntryLine::create(['journal_entry_id' => $danglingJe->id, 'account_id' => $account5101->id, 'debit' => 500.00, 'credit' => 0.00]);
        JournalEntryLine::create(['journal_entry_id' => $danglingJe->id, 'account_id' => $this->defaultBankAccount->id, 'debit' => 0.00, 'credit' => 500.00]);

        $this->artisan('sanad:verify-integrity')->assertExitCode(1);

        $danglingJe->update(['status' => 'reversed']);
        $this->artisan('sanad:verify-integrity')->assertExitCode(0);

        // (B) Duplicate active JEs for the same valid BenefitClaim
        $claim = BenefitClaim::create([
            'member_id' => $member->id,
            'case_type' => 'retirement',
            'reason' => 'تقاعد اختبار تكرار القيد',
            'settlement_date' => '2026-01-02',
            'status' => 'approved',
            'calculated_amount' => 1000.00,
            'rule_version' => 'v1',
            'snapshot' => ['data' => []],
        ]);

        foreach (['قيد نشط أول', 'قيد نشط ثانٍ مكرر'] as $desc) {
            $je = JournalEntry::create([
                'date' => '2026-02-16',
                'description' => $desc,
                'status' => 'posted',
                'reference_type' => BenefitClaim::class,
                'reference_id' => $claim->id,
                'created_by' => $this->maker->id,
            ]);
            JournalEntryLine::create(['journal_entry_id' => $je->id, 'account_id' => $account5101->id, 'debit' => 1000.00, 'credit' => 0.00]);
            JournalEntryLine::create(['journal_entry_id' => $je->id, 'account_id' => $this->defaultBankAccount->id, 'debit' => 0.00, 'credit' => 1000.00]);
        }

        $this->artisan('sanad:verify-integrity')->assertExitCode(1);
    }

    public function test_t2_f9_04_verify_integrity_loan_ledger_1103_25_egp_tolerance_boundary(): void
    {
        $member = $this->createMember581Fixture(withUnpaidLeave: false);
        $account1103 = Account::where('code', '1103')->firstOrFail();

        $loan = Loan::create([
            'member_id' => $member->id,
            'total_paid_subscriptions' => 5000.00,
            'allowed_loan_amount' => 3750.00,
            'requested_loan_amount' => 1000.00,
            'interest_rate' => 12.50,
            'duration_months' => 12,
            'total_amount_with_interest' => 1065.00,
            'monthly_installment' => 88.75,
            'first_installment' => 88.75,
            'status' => 'active',
            'loan_date' => '2026-02-01',
            'created_by' => $this->maker->id,
        ]);

        LoanInstallment::create([
            'loan_id' => $loan->id,
            'member_id' => $member->id,
            'installment_number' => 1,
            'due_date' => '2026-03-01',
            'principal_amount' => 1000.00,
            'interest_amount' => 0.00,
            'status' => 'pending',
            'is_paid' => false,
        ]);

        $jeBase = JournalEntry::create([
            'date' => '2026-02-01',
            'description' => 'قيد قرض بفارق 25.00 ج.م ضمن السماحية',
            'status' => 'posted',
            'created_by' => $this->maker->id,
        ]);
        JournalEntryLine::create(['journal_entry_id' => $jeBase->id, 'account_id' => $account1103->id, 'debit' => 1025.00, 'credit' => 0.00]);
        JournalEntryLine::create(['journal_entry_id' => $jeBase->id, 'account_id' => $this->defaultBankAccount->id, 'debit' => 0.00, 'credit' => 1025.00]);

        // Variance == 25.00 (<= 25.00): PASS without WARN
        $this->artisan('sanad:verify-integrity')
            ->doesntExpectOutputToContain('WARN')
            ->assertExitCode(0);

        // Add 0.01 -> Variance == 25.01 (> 25.00): Check 7 emits WARN (still exits 0)
        $jeExtra = JournalEntry::create([
            'date' => '2026-02-02',
            'description' => 'فرق 0.01 ج.م يتجاوز سماحية 25.00',
            'status' => 'posted',
            'created_by' => $this->maker->id,
        ]);
        JournalEntryLine::create(['journal_entry_id' => $jeExtra->id, 'account_id' => $account1103->id, 'debit' => 0.01, 'credit' => 0.00]);
        JournalEntryLine::create(['journal_entry_id' => $jeExtra->id, 'account_id' => $this->defaultBankAccount->id, 'debit' => 0.00, 'credit' => 0.01]);

        $this->artisan('sanad:verify-integrity')
            ->expectsOutputToContain('WARN')
            ->expectsOutputToContain('25.01')
            ->assertExitCode(0);
    }

    public function test_t2_f9_05_verify_integrity_detects_closed_month_retroactive_je_and_unlinked_paid_subscription(): void
    {
        $member = $this->createMember581Fixture(withUnpaidLeave: false);
        $account5101 = Account::where('code', '5101')->firstOrFail();

        MonthlyClosing::create([
            'year' => 2026,
            'month' => 2,
            'starts_at' => '2026-02-01',
            'ends_at' => '2026-02-28',
            'status' => 'closed',
            'closed_at' => '2026-02-28 18:00:00',
            'closed_by' => $this->superAdmin->id,
        ]);

        $je = JournalEntry::create([
            'date' => '2026-02-15',
            'description' => 'قيد في شهر مقفل',
            'status' => 'posted',
            'created_by' => $this->maker->id,
        ]);
        JournalEntryLine::create(['journal_entry_id' => $je->id, 'account_id' => $account5101->id, 'debit' => 500.00, 'credit' => 0.00]);
        JournalEntryLine::create(['journal_entry_id' => $je->id, 'account_id' => $this->defaultBankAccount->id, 'debit' => 0.00, 'credit' => 500.00]);

        DB::table('journal_entries')->where('id', $je->id)->update(['created_at' => '2026-02-28 17:00:00']);
        $this->artisan('sanad:verify-integrity')->assertExitCode(0);

        // (A) created_at > closed_at triggers Check 4 -> exit 1
        DB::table('journal_entries')->where('id', $je->id)->update(['created_at' => '2026-03-01 09:00:00']);
        $this->artisan('sanad:verify-integrity')->assertExitCode(1);

        // Reset created_at back before closed_at -> exit 0
        DB::table('journal_entries')->where('id', $je->id)->update(['created_at' => '2026-02-28 17:00:00']);
        $this->artisan('sanad:verify-integrity')->assertExitCode(0);

        // (B) Paid MonthlySubscription without journal_entry_id triggers Check 10 -> exit 1
        MonthlySubscription::create([
            'member_id' => $member->id,
            'month' => 2,
            'year' => 2026,
            'basic_salary' => 3500.00,
            'deduction_percentage' => 7.0,
            'subscription_amount' => 245.00,
            'is_paid' => true,
            'paid_at' => '2026-02-20',
            'journal_entry_id' => null,
        ]);

        $this->artisan('sanad:verify-integrity')->assertExitCode(1);
    }
}
