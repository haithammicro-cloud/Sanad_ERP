<?php

namespace Tests\E2E;

use App\Models\AuditLog;
use App\Models\BankStatement;
use App\Models\BenefitClaim;
use App\Models\BenefitVoucher;
use App\Models\Check;
use App\Models\JournalEntry;
use App\Models\Loan;
use App\Models\Voucher;

class ChequeFiveStageLifecycleE2ETest extends E2ETestCase
{
    private function issueStage1BenefitCheck(string $settlementDate = '2026-01-02', string $paymentDate = '2026-02-15'): array
    {
        $member = $this->createMember581Fixture(withUnpaidLeave: false);
        $claim = $this->createAndPayStandardBenefitClaim($member, $settlementDate, $paymentDate);
        $check = $claim->checks()->firstOrFail();

        return [$member, $claim, $check];
    }

    private function advanceCheckToStage(Check $check, string $targetStage): Check
    {
        if ($targetStage === 'issued') {
            return $check->fresh();
        }

        $this->assertRouteRegistered('checks.approve', 'Stage 2 check approval');
        $this->actingAs($this->checker)
            ->post(route('checks.approve', $check), ['notes' => 'اعتماد الشيك'])
            ->assertRedirect();
        $check->refresh();

        if ($targetStage === 'approved') {
            return $check;
        }

        $this->assertRouteRegistered('checks.deliver', 'Stage 3 check delivery');
        $this->actingAs($this->treasury)
            ->post(route('checks.deliver', $check), [
                'delivery_date' => '2026-03-15',
                'delivery_reference' => 'REC-E2E-01',
            ])
            ->assertRedirect();
        $check->refresh();

        if ($targetStage === 'handed_over') {
            return $check;
        }

        $line = $this->createBankStatementLineForCheck($check, '2026-03-16');
        $this->assertRouteRegistered('checks.review_bank', 'Stage 4 bank statement review');
        $this->actingAs($this->bankReviewer)
            ->post(route('checks.review_bank', $check), [
                'bank_statement_line_id' => $line->id,
                'review_date' => '2026-03-16',
                'bank_review_notes' => 'مطابقة كشف حساب البنك',
            ])
            ->assertRedirect();
        $check->refresh();

        if ($targetStage === 'bank_reviewed') {
            return $check;
        }

        $this->assertRouteRegistered('checks.clear', 'Stage 5 confirm cashed');
        $this->actingAs($this->checker)
            ->post(route('checks.clear', $check), [
                'cashing_date' => '2026-03-17',
                'bank_statement_line_id' => $line->id,
            ])
            ->assertRedirect();

        return $check->fresh();
    }

    // =========================================================================
    // TIER 1 — F6 & F7: 5-Stage Cheque Lifecycle & No-Auto-Clear (R3)
    // =========================================================================

    public function test_t1_f6_01_claim_pay_issues_check_at_stage_1_issued_without_auto_clearing(): void
    {
        [, $claim, $check] = $this->issueStage1BenefitCheck();

        $this->assertSame('issued', $check->status);
        $this->assertSame($this->treasury->id, $check->created_by);
        $this->assertNull($check->approved_by);
        $this->assertNull($check->delivery_date);
        $this->assertNull($check->cashing_date);

        $progress = $claim->fresh()->disbursement_progress;
        $this->assertTrue((bool) ($progress['is_issued'] ?? false));
        $this->assertFalse((bool) ($progress['is_cashed'] ?? true));
    }

    public function test_t1_f6_02_stage_1_to_stage_2_check_approval_with_maker_checker(): void
    {
        [, , $check] = $this->issueStage1BenefitCheck();

        $this->assertRouteRegistered('checks.approve', 'Stage 2 check approval');
        $res = $this->actingAs($this->checker)
            ->post(route('checks.approve', $check), ['notes' => 'موافق للاعتماد']);
        $res->assertRedirect();

        $check->refresh();
        $this->assertSame('approved', $check->status);
        $this->assertSame($this->checker->id, $check->approved_by);
        $this->assertNotNull($check->approved_at);

        $this->assertDatabaseHas('audit_logs', [
            'auditable_type' => Check::class,
            'auditable_id' => $check->id,
        ]);
    }

    public function test_t1_f6_03_stage_2_to_stage_3_beneficiary_delivery(): void
    {
        [, , $check] = $this->issueStage1BenefitCheck();
        $check = $this->advanceCheckToStage($check, 'approved');

        $this->assertRouteRegistered('checks.deliver', 'Stage 3 check delivery');
        $res = $this->actingAs($this->treasury)
            ->post(route('checks.deliver', $check), [
                'delivery_date' => '2026-03-15',
                'delivery_reference' => 'REC-581',
            ]);
        $res->assertRedirect();

        $check->refresh();
        $this->assertSame('handed_over', $check->status);
        $this->assertSame('2026-03-15', $check->delivery_date?->format('Y-m-d'));
        $this->assertSame($this->treasury->id, $check->delivered_by);
        $this->assertSame('REC-581', $check->delivery_reference);
        $this->assertNull($check->cashing_date);
    }

    public function test_t1_f6_04_stage_3_to_stage_4_via_bank_statement_reconciliation_never_auto_cashes(): void
    {
        [, , $check] = $this->issueStage1BenefitCheck();
        $check = $this->advanceCheckToStage($check, 'handed_over');

        $line = $this->createBankStatementLineForCheck($check, '2026-03-16');

        $this->assertRouteRegistered('checks.review_bank', 'Stage 4 bank statement review');
        $res = $this->actingAs($this->bankReviewer)
            ->post(route('checks.review_bank', $check), [
                'bank_statement_line_id' => $line->id,
                'review_date' => '2026-03-16',
                'bank_review_notes' => 'تمت المراجعة بكشف الحساب',
            ]);
        $res->assertRedirect();

        $check->refresh();
        $line->refresh();

        $this->assertSame('bank_reviewed', $check->status, 'Stage 4 must transition to bank_reviewed, NEVER auto-cashed.');
        $this->assertSame($this->bankReviewer->id, $check->bank_reviewed_by);
        $this->assertNotNull($check->bank_reviewed_at);
        $this->assertSame($line->id, $check->bank_statement_line_id);
        $this->assertSame($check->id, $line->check_id);
        $this->assertNull($check->cashing_date);
    }

    public function test_t1_f6_05_stage_4_to_stage_5_confirm_cashed_finalizes_cheque(): void
    {
        [, , $check] = $this->issueStage1BenefitCheck();
        $check = $this->advanceCheckToStage($check, 'bank_reviewed');

        $this->assertRouteRegistered('checks.clear', 'Stage 5 confirm cashed');
        $res = $this->actingAs($this->checker)
            ->post(route('checks.clear', $check), [
                'cashing_date' => '2026-03-17',
                'bank_statement_line_id' => $check->bank_statement_line_id,
            ]);
        $res->assertRedirect();

        $check->refresh();
        $this->assertSame('cashed', $check->status);
        $this->assertSame('2026-03-17', $check->cashing_date?->format('Y-m-d'));
        $this->assertSame($this->checker->id, $check->cleared_by);
        $this->assertNotNull($check->cleared_at);

        $index = $this->actingAs($this->checker)->get(route('checks.index'));
        $index->assertOk();
        $index->assertSee($check->check_number);
    }

    public function test_t1_f6_06_entering_cashing_date_in_tracking_without_stage_4_never_sets_cashed(): void
    {
        // 1. Benefit check at Stage 1 (issued): entering cashing_date via checks.tracking must NOT auto-clear
        [, , $check] = $this->issueStage1BenefitCheck();

        $res = $this->actingAs($this->checker)
            ->post(route('checks.tracking', $check), [
                'cashing_date' => '2026-03-15',
            ]);

        $this->assertTrue(
            $res->getStatusCode() === 422 || session()->has('error') || session()->has('errors'),
            'Submitting cashing_date before Stage 4 must be rejected.'
        );
        $check->refresh();
        $this->assertNotSame('cashed', $check->status, 'R3 Violation: cashing_date auto-transitioned check to cashed!');
        $this->assertNull($check->cashing_date);

        // 2. Loan check at Stage 1: entering check_cashing_date via loans.check_tracking must NOT auto-clear
        $member2 = \App\Models\Member::create([
            'employee_id' => '582-TRK',
            'national_id' => '27501012409999',
            'name' => 'عضو تتبع شيك القرض',
            'birth_date' => '1975-01-01',
            'hiring_date' => '2000-01-01',
            'join_date' => '2000-01-01',
            'basic_salary' => 5000,
            'status' => 'active',
        ]);
        $loan = $this->createAndApproveLoanViaHttp($member2, 20000.00, 12, '2026-03-01');
        $loanCheck = $loan->checks()->firstOrFail();

        $loanRes = $this->actingAs($this->treasury)
            ->post(route('loans.check_tracking', $loan->id), [
                'check_cashing_date' => '2026-03-15',
            ]);

        $loanCheck->refresh();
        $this->assertNotSame('cashed', $loanCheck->status, 'R3 Violation: loans.check_tracking auto-cleared check on date input!');
        $this->assertTrue(
            $loanRes->getStatusCode() === 422 || session()->has('error') || session()->has('errors') || $loanCheck->cashing_date === null
        );
    }

    // =========================================================================
    // TIER 1 — F8: Return, Permanent Cancel & Replace Controls (R3)
    // =========================================================================

    public function test_t1_f8_01_return_check_before_stage_5_reverses_je_and_reverts_claim_to_approved(): void
    {
        [, $claim, $check] = $this->issueStage1BenefitCheck();
        $check = $this->advanceCheckToStage($check, 'handed_over');

        $balanceBeforeReturn = $this->primaryBank->fresh()->current_balance;
        $origJe = JournalEntry::where('reference_type', BenefitClaim::class)
            ->where('reference_id', $claim->id)
            ->firstOrFail();

        $this->assertRouteRegistered('checks.return', 'Return check before Stage 5');
        $res = $this->actingAs($this->checker)
            ->post(route('checks.return', $check), [
                'return_reason' => 'خطأ في اسم المستفيد',
            ]);
        $res->assertRedirect();
        $res->assertSessionHas('success');

        $check->refresh();
        $origJe->refresh();
        $claim->refresh();

        $this->assertSame('returned', $check->status);
        $this->assertSame($this->checker->id, $check->returned_by);
        $this->assertNotNull($check->returned_at);
        $this->assertSame('خطأ في اسم المستفيد', $check->return_reason);
        $this->assertSame('handed_over', $check->return_stage);
        $this->assertNotNull($check->reversal_journal_entry_id);

        $this->assertSame('reversed', $origJe->status);
        $this->assertSame('approved', $claim->status);
        $this->assertGreaterThan($balanceBeforeReturn, $this->primaryBank->fresh()->current_balance);

        $this->assertTrialBalanceBalanced();
        $this->assertNoPhysicalDeleteOnLedger();
    }

    public function test_t1_f8_02_return_check_allowed_from_all_pre_clearance_stages_1_to_4(): void
    {
        $this->assertRouteRegistered('checks.return', 'Return check across stages 1-4');

        foreach (['issued', 'approved', 'handed_over', 'bank_reviewed'] as $idx => $stage) {
            $member = \App\Models\Member::create([
                'employee_id' => '590-'.$idx,
                'national_id' => '2660808240100'.$idx,
                'name' => "عضو رد شيك {$stage}",
                'birth_date' => '1966-01-02',
                'hiring_date' => '1995-12-02',
                'join_date' => '1996-08-01',
                'basic_salary' => 3500.00,
                'status' => 'active',
            ]);

            $claim = $this->createAndPayStandardBenefitClaim($member, '2026-01-02', '2026-02-10');
            $check = $claim->checks()->firstOrFail();
            $check = $this->advanceCheckToStage($check, $stage);

            $this->actingAs($this->superAdmin)
                ->post(route('checks.return', $check), [
                    'return_reason' => "رد الشيك من مرحلة {$stage}",
                ])
                ->assertRedirect()
                ->assertSessionHas('success');

            $check->refresh();
            $this->assertSame('returned', $check->status);
            $this->assertSame($stage, $check->return_stage);
        }

        $this->assertTrialBalanceBalanced();
    }

    public function test_t1_f8_03_permanent_cancel_issued_check_reverses_je_and_marks_voucher_cancelled(): void
    {
        [, $claim, $check] = $this->issueStage1BenefitCheck();
        $check = $this->advanceCheckToStage($check, 'approved');

        $origJe = JournalEntry::where('reference_type', BenefitClaim::class)
            ->where('reference_id', $claim->id)
            ->firstOrFail();
        $voucher = Voucher::where('benefit_claim_id', $claim->id)->firstOrFail();

        $res = $this->actingAs($this->superAdmin)
            ->post(route('checks.cancel', $check), [
                'cancellation_reason' => 'إلغاء نهائي لعدم الاستحقاق',
            ]);
        $res->assertRedirect();
        $res->assertSessionHas('success');

        $check->refresh();
        $origJe->refresh();
        $voucher->refresh();
        $claim->refresh();

        $this->assertSame('cancelled', $check->status);
        $this->assertNotNull($check->cancelled_by);
        $this->assertNotNull($check->cancelled_at);
        $this->assertSame('reversed', $origJe->status, 'Cancelling an issued check MUST reverse its JournalEntry via AccountingService.');
        $this->assertTrue($voucher->isOffsetOrCancelled());
        $this->assertSame('approved', $claim->status);

        $this->assertTrialBalanceBalanced();
        $this->assertNoPhysicalDeleteOnLedger();
    }

    public function test_t1_f8_04_permanent_cancel_available_blank_check_requires_no_je_reversal(): void
    {
        $blankCheck = Check::where('checkbook_id', $this->primaryCheckbook->id)
            ->where('status', 'available')
            ->firstOrFail();

        $jeCountBefore = JournalEntry::count();

        $res = $this->actingAs($this->checker)
            ->post(route('checks.cancel', $blankCheck), [
                'cancellation_reason' => 'شيك تالف بالطباعة',
            ]);
        $res->assertRedirect();
        $res->assertSessionHas('success');

        $this->assertSame('cancelled', $blankCheck->fresh()->status);
        $this->assertSame($jeCountBefore, JournalEntry::count());
        $this->assertDatabaseHas('audit_logs', [
            'auditable_type' => Check::class,
            'auditable_id' => $blankCheck->id,
        ]);
    }

    public function test_t1_f8_05_replace_check_same_bank_from_handed_over_syncs_all_records(): void
    {
        [, $claim, $oldCheck] = $this->issueStage1BenefitCheck();
        $oldCheck = $this->advanceCheckToStage($oldCheck, 'handed_over');

        $replacementLeaf = Check::where('checkbook_id', $this->primaryCheckbook->id)
            ->where('status', 'available')
            ->orderBy('id')
            ->firstOrFail();

        $res = $this->actingAs($this->checker)
            ->post(route('checks.replace', $oldCheck), [
                'cancellation_reason' => 'تلف الورقة بعد التسليم',
                'checkbook_id' => $this->primaryCheckbook->id,
                'writing_date' => '2026-03-18',
            ]);
        $res->assertRedirect();
        $res->assertSessionHas('success');

        $oldCheck->refresh();
        $replacementLeaf->refresh();
        $claim->refresh();

        $this->assertSame('cancelled', $oldCheck->status);
        $this->assertSame($replacementLeaf->id, $oldCheck->replaced_by_check_id);

        $this->assertSame('issued', $replacementLeaf->status);
        $this->assertSame($oldCheck->id, $replacementLeaf->original_check_id);
        $this->assertSame((float) $oldCheck->amount, (float) $replacementLeaf->amount);
        $this->assertSame($this->checker->id, $replacementLeaf->created_by);

        $benefitVoucher = BenefitVoucher::where('benefit_claim_id', $claim->id)->firstOrFail();
        $this->assertSame($replacementLeaf->check_number, $benefitVoucher->cheque_number);

        $issuedSnapshot = $claim->snapshot['issued_checks'][0] ?? [];
        $this->assertSame($replacementLeaf->check_number, $issuedSnapshot['check_number'] ?? null);

        $voucher = Voucher::where('benefit_claim_id', $claim->id)->firstOrFail();
        $this->assertStringContainsString($replacementLeaf->check_number, (string) $voucher->notes);

        $this->assertTrialBalanceBalanced();
    }

    public function test_t1_f8_06_replace_check_across_different_banks_reverses_old_bank_je_and_posts_new_bank_je(): void
    {
        [, $claim, $oldCheck] = $this->issueStage1BenefitCheck();
        $oldCheck = $this->advanceCheckToStage($oldCheck, 'handed_over');

        ['bank' => $bankB, 'account' => $accountB] = $this->createBankWithAccount('بنك مصر البديل', '110102', 'E2E-BANK-REP');
        $bookB = $this->createCheckbookWithLeaves($bankB, 'BK-E2E-BANKB', ['2001', '2002', '2003']);

        $origJe = JournalEntry::where('reference_type', BenefitClaim::class)
            ->where('reference_id', $claim->id)
            ->firstOrFail();
        $bankABalanceBefore = $this->primaryBank->fresh()->current_balance;
        $bankBBalanceBefore = $bankB->fresh()->current_balance;

        $res = $this->actingAs($this->checker)
            ->post(route('checks.replace', $oldCheck), [
                'cancellation_reason' => 'تحويل الصرف على بنك مصر البديل',
                'checkbook_id' => $bookB->id,
                'writing_date' => '2026-03-19',
            ]);
        $res->assertRedirect();
        $res->assertSessionHas('success');

        $origJe->refresh();
        $this->assertSame('reversed', $origJe->status, 'Cross-bank replacement MUST reverse old Bank A JournalEntry.');

        $newCheck = Check::where('checkbook_id', $bookB->id)->where('check_number', '2001')->firstOrFail();
        $this->assertSame('issued', $newCheck->status);
        $this->assertSame($bankB->id, $newCheck->bank_id);

        $newBankBJeLine = \App\Models\JournalEntryLine::where('account_id', $accountB->id)
            ->where('credit', '>', 0)
            ->first();
        $this->assertNotNull($newBankBJeLine, 'Cross-bank replacement MUST post new balanced JE crediting Bank B.');

        $this->assertGreaterThan($bankABalanceBefore, $this->primaryBank->fresh()->current_balance);
        $this->assertLessThan($bankBBalanceBefore, $bankB->fresh()->current_balance);

        $benefitVoucher = BenefitVoucher::where('benefit_claim_id', $claim->id)->firstOrFail();
        $this->assertSame('2001', $benefitVoucher->cheque_number);
        $this->assertSame('2001', $claim->fresh()->snapshot['issued_checks'][0]['check_number'] ?? null);

        $this->assertTrialBalanceBalanced();
        $this->assertNoPhysicalDeleteOnLedger();
    }

    // =========================================================================
    // TIER 2 — F6 & F7 Boundary & Corner Cases
    // =========================================================================

    public function test_t2_f6_01_self_approval_of_check_blocked_by_maker_checker(): void
    {
        config(['sanad.enforce_maker_checker' => true]);
        [, , $check] = $this->issueStage1BenefitCheck();

        $this->assertRouteRegistered('checks.approve', 'Maker-Checker self-approval block');
        $res = $this->actingAs($this->treasury) // treasury created the check in pay()
            ->post(route('checks.approve', $check));

        $res->assertForbidden();
        $this->assertSame('issued', $check->fresh()->status);
    }

    public function test_t2_f6_02_skip_stage_2_issued_to_handed_over_rejected(): void
    {
        [, , $check] = $this->issueStage1BenefitCheck();

        $this->assertRouteRegistered('checks.deliver', 'Cannot skip Stage 2 approve');
        $res = $this->actingAs($this->checker)
            ->post(route('checks.deliver', $check), ['delivery_date' => '2026-03-15']);

        $this->assertTrue($res->getStatusCode() === 422 || session()->has('error') || session()->has('errors'));
        $this->assertSame('issued', $check->fresh()->status);
    }

    public function test_t2_f6_03_skip_stage_3_approved_to_bank_reviewed_rejected(): void
    {
        [, , $check] = $this->issueStage1BenefitCheck();
        $check = $this->advanceCheckToStage($check, 'approved');
        $line = $this->createBankStatementLineForCheck($check, '2026-03-16');

        $this->assertRouteRegistered('checks.review_bank', 'Cannot skip Stage 3 deliver');
        $res = $this->actingAs($this->bankReviewer)
            ->post(route('checks.review_bank', $check), [
                'bank_statement_line_id' => $line->id,
                'review_date' => '2026-03-16',
            ]);

        $this->assertTrue($res->getStatusCode() === 422 || session()->has('error') || session()->has('errors'));
        $this->assertSame('approved', $check->fresh()->status);
    }

    public function test_t2_f6_04_skip_stage_4_handed_over_to_cashed_rejected(): void
    {
        [, , $check] = $this->issueStage1BenefitCheck();
        $check = $this->advanceCheckToStage($check, 'handed_over');

        $this->assertRouteRegistered('checks.clear', 'Cannot skip Stage 4 bank_reviewed');
        $res = $this->actingAs($this->checker)
            ->post(route('checks.clear', $check), ['cashing_date' => '2026-03-17']);

        $this->assertTrue($res->getStatusCode() === 422 || session()->has('error') || session()->has('errors'));
        $this->assertSame('handed_over', $check->fresh()->status);

        // Also ensure legacy tracking endpoint cannot jump handed_over -> cashed
        $trackRes = $this->actingAs($this->checker)
            ->post(route('checks.tracking', $check), ['cashing_date' => '2026-03-17']);
        $this->assertTrue($trackRes->getStatusCode() === 422 || session()->has('error') || session()->has('errors'));
        $this->assertSame('handed_over', $check->fresh()->status);
    }

    public function test_t2_f6_05_bank_mismatch_in_stage_4_review_rejected(): void
    {
        [, , $check] = $this->issueStage1BenefitCheck();
        $check = $this->advanceCheckToStage($check, 'handed_over');

        ['bank' => $bankB] = $this->createBankWithAccount('بنك آخر مختلف', '110103', 'E2E-BANK-MISMATCH');
        $wrongBankLine = $this->createBankStatementLineForCheck($check, '2026-03-16', $bankB, 'STMT-WRONG-BANK');

        $this->assertRouteRegistered('checks.review_bank', 'Reject mismatched bank statement line');
        $res = $this->actingAs($this->bankReviewer)
            ->post(route('checks.review_bank', $check), [
                'bank_statement_line_id' => $wrongBankLine->id,
                'review_date' => '2026-03-16',
            ]);

        $this->assertTrue($res->getStatusCode() === 422 || session()->has('error') || session()->has('errors'));
        $this->assertSame('handed_over', $check->fresh()->status);
        $this->assertNull($check->fresh()->bank_statement_line_id);
        $this->assertNull($wrongBankLine->fresh()->check_id);
    }

    public function test_t2_f6_06_closed_bank_statement_prevents_stage_4_link(): void
    {
        [, , $check] = $this->issueStage1BenefitCheck();
        $check = $this->advanceCheckToStage($check, 'handed_over');
        $line = $this->createBankStatementLineForCheck($check, '2026-03-16');

        BankStatement::where('id', $line->bank_statement_id)->update(['status' => 'reconciled']);

        $this->assertRouteRegistered('checks.review_bank', 'Closed bank statement blocks Stage 4');
        $res = $this->actingAs($this->bankReviewer)
            ->post(route('checks.review_bank', $check), [
                'bank_statement_line_id' => $line->id,
                'review_date' => '2026-03-16',
            ]);

        $this->assertTrue($res->getStatusCode() === 422 || session()->has('error') || session()->has('errors'));
        $this->assertSame('handed_over', $check->fresh()->status);
    }

    public function test_t2_f6_07_missing_granular_permissions_returns_403(): void
    {
        [, , $check] = $this->issueStage1BenefitCheck();
        $viewerOnly = $this->createUserWithPermissions(['checks.view']);

        $this->assertRouteRegistered('checks.approve', 'Granular permissions on stage routes');
        $this->actingAs($viewerOnly)->post(route('checks.approve', $check))->assertForbidden();

        $this->assertRouteRegistered('checks.deliver');
        $this->actingAs($viewerOnly)->post(route('checks.deliver', $check), ['delivery_date' => '2026-03-15'])->assertForbidden();

        $this->assertRouteRegistered('checks.review_bank');
        $this->actingAs($viewerOnly)->post(route('checks.review_bank', $check))->assertForbidden();

        $this->assertRouteRegistered('checks.clear');
        $this->actingAs($viewerOnly)->post(route('checks.clear', $check), ['cashing_date' => '2026-03-17'])->assertForbidden();

        $this->assertRouteRegistered('checks.return');
        $this->actingAs($viewerOnly)->post(route('checks.return', $check), ['return_reason' => 'test'])->assertForbidden();
    }

    // =========================================================================
    // TIER 2 — F8 Boundary & Corner Cases
    // =========================================================================

    public function test_t2_f8_01_post_stage_5_cashed_blocks_return_cancel_and_replace(): void
    {
        [, , $check] = $this->issueStage1BenefitCheck();
        $check = $this->advanceCheckToStage($check, 'cashed');
        $jeCountBefore = JournalEntry::count();

        $this->assertRouteRegistered('checks.return', 'Post-Stage-5 return block');
        $retRes = $this->actingAs($this->superAdmin)
            ->post(route('checks.return', $check), ['return_reason' => 'محاولة رد بعد الصرف']);
        $this->assertTrue($retRes->getStatusCode() === 422 || session()->has('error') || session()->has('errors'));
        $this->assertSame('cashed', $check->fresh()->status);

        $canRes = $this->actingAs($this->superAdmin)
            ->post(route('checks.cancel', $check), ['cancellation_reason' => 'محاولة إلغاء بعد الصرف']);
        $canRes->assertSessionHas('error');
        $this->assertSame('cashed', $check->fresh()->status);

        $repRes = $this->actingAs($this->superAdmin)
            ->post(route('checks.replace', $check), [
                'cancellation_reason' => 'محاولة استبدال بعد الصرف',
                'checkbook_id' => $this->primaryCheckbook->id,
            ]);
        $repRes->assertSessionHas('error');
        $this->assertSame('cashed', $check->fresh()->status);
        $this->assertNull($check->fresh()->replaced_by_check_id);
        $this->assertSame($jeCountBefore, JournalEntry::count());
    }

    public function test_t2_f8_02_maker_checker_blocks_self_return_cancel_and_replace(): void
    {
        config(['sanad.enforce_maker_checker' => true]);
        [, , $check] = $this->issueStage1BenefitCheck();

        // Creator ($this->treasury) cannot cancel, replace, or return own check
        $this->actingAs($this->treasury)
            ->post(route('checks.cancel', $check), ['cancellation_reason' => 'إلغاء ذاتي'])
            ->assertForbidden();

        $this->actingAs($this->treasury)
            ->post(route('checks.replace', $check), [
                'cancellation_reason' => 'استبدال ذاتي',
                'checkbook_id' => $this->primaryCheckbook->id,
            ])
            ->assertForbidden();

        $this->assertRouteRegistered('checks.return', 'Maker-Checker return block');
        $this->actingAs($this->treasury)
            ->post(route('checks.return', $check), ['return_reason' => 'رد ذاتي'])
            ->assertForbidden();
    }

    public function test_t2_f8_03_empty_reason_rejected_for_return_cancel_and_replace(): void
    {
        [, , $check] = $this->issueStage1BenefitCheck();

        $this->actingAs($this->checker)
            ->post(route('checks.cancel', $check), ['cancellation_reason' => ''])
            ->assertSessionHasErrors('cancellation_reason');

        $this->actingAs($this->checker)
            ->post(route('checks.replace', $check), [
                'cancellation_reason' => '',
                'checkbook_id' => $this->primaryCheckbook->id,
            ])
            ->assertSessionHasErrors('cancellation_reason');

        $this->assertRouteRegistered('checks.return', 'Empty return_reason validation');
        $this->actingAs($this->checker)
            ->post(route('checks.return', $check), ['return_reason' => ''])
            ->assertSessionHasErrors('return_reason');
    }

    public function test_t2_f8_04_re_replace_already_replaced_check_blocked(): void
    {
        [, , $check] = $this->issueStage1BenefitCheck();

        $this->actingAs($this->checker)
            ->post(route('checks.replace', $check), [
                'cancellation_reason' => 'استبدال أول',
                'checkbook_id' => $this->primaryCheckbook->id,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $secondAttempt = $this->actingAs($this->checker)
            ->post(route('checks.replace', $check->fresh()), [
                'cancellation_reason' => 'استبدال مكرر ممنوع',
                'checkbook_id' => $this->primaryCheckbook->id,
            ]);

        $secondAttempt->assertSessionHas('error');
    }

    public function test_t2_f8_05_replace_using_non_available_leaf_rejected(): void
    {
        [, , $check1] = $this->issueStage1BenefitCheck();

        // Issue a second check so it is no longer 'available'
        $nonAvailableLeaf = Check::where('checkbook_id', $this->primaryCheckbook->id)
            ->where('status', 'available')
            ->firstOrFail();
        $nonAvailableLeaf->update(['status' => 'cancelled', 'cancellation_reason' => 'تالف']);

        $res = $this->actingAs($this->checker)
            ->post(route('checks.replace', $check1), [
                'cancellation_reason' => 'استبدال بورقة ملغاة',
                'replacement_check_id' => $nonAvailableLeaf->id,
            ]);

        $res->assertSessionHas('error');
        $this->assertSame('issued', $check1->fresh()->status);
        $this->assertNull($check1->fresh()->replaced_by_check_id);
    }

    public function test_t2_f8_06_replace_when_target_checkbook_exhausted_rolls_back_atomically(): void
    {
        [, , $check] = $this->issueStage1BenefitCheck();

        $emptyBook = \App\Models\Checkbook::create([
            'bank_id' => $this->primaryBank->id,
            'bank_name' => $this->primaryBank->name,
            'book_number' => 'BK-EMPTY-E2E',
            'start_check_number' => '9901',
            'end_check_number' => '9901',
            'total_checks' => 1,
            'status' => 'exhausted',
        ]);

        $res = $this->actingAs($this->checker)
            ->post(route('checks.replace', $check), [
                'cancellation_reason' => 'استبدال من دفتر فارغ',
                'checkbook_id' => $emptyBook->id,
            ]);

        $res->assertSessionHas('error');
        $this->assertSame('issued', $check->fresh()->status, 'Exhausted checkbook must NOT leave old check cancelled.');
        $this->assertNull($check->fresh()->replaced_by_check_id);
    }

    public function test_t2_f8_07_double_return_or_cancel_already_cancelled_check_rejected_idempotently(): void
    {
        [, , $check] = $this->issueStage1BenefitCheck();

        $this->actingAs($this->checker)
            ->post(route('checks.cancel', $check), ['cancellation_reason' => 'إلغاء أول'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $jeCountAfterCancel = JournalEntry::count();

        $doubleCancel = $this->actingAs($this->checker)
            ->post(route('checks.cancel', $check->fresh()), ['cancellation_reason' => 'إلغاء مكرر']);
        $doubleCancel->assertSessionHas('error');
        $this->assertSame($jeCountAfterCancel, JournalEntry::count());

        $this->assertRouteRegistered('checks.return', 'Double return check');
        $member2 = \App\Models\Member::create([
            'code' => '581-2',
            'employee_id' => '581-2',
            'national_id' => '26601022401999',
            'name' => 'عضو رد مكرر',
            'birth_date' => '1966-01-02',
            'hiring_date' => '1995-12-02',
            'join_date' => '1996-08-01',
            'retirement_date' => '2026-01-02',
            'basic_salary' => 3575.27,
            'is_founder' => false,
            'status' => 'active',
        ]);
        $claim2 = $this->createAndPayStandardBenefitClaim($member2, '2026-01-03', '2026-02-16');
        $check2 = $claim2->checks()->firstOrFail();
        $this->actingAs($this->checker)
            ->post(route('checks.return', $check2), ['return_reason' => 'رد أول'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $jeCountAfterReturn = JournalEntry::count();
        $doubleReturn = $this->actingAs($this->checker)
            ->post(route('checks.return', $check2->fresh()), ['return_reason' => 'رد مكرر']);
        $this->assertTrue($doubleReturn->getStatusCode() === 422 || session()->has('error') || session()->has('errors'));
        $this->assertSame($jeCountAfterReturn, JournalEntry::count());
    }
}
