<?php

namespace Tests\E2E;

use App\Models\BankStatement;
use App\Models\BankStatementLine;
use App\Models\BenefitClaim;
use App\Models\BenefitVoucher;
use App\Models\Check;
use App\Models\JournalEntry;
use App\Models\JournalEntryLine;
use App\Models\Loan;
use App\Models\Member;
use App\Models\Voucher;
use App\Support\DisbursementLifecycle;

class CrossFeaturePairwiseE2ETest extends E2ETestCase
{
    public function test_t3_01_benefits_pay_and_5_stage_cheque_lifecycle_integration(): void
    {
        $member = $this->createMember581Fixture(withUnpaidLeave: false);
        $claim = $this->createAndPayStandardBenefitClaim($member, '2026-01-02', '2026-02-15');
        $check = $claim->checks()->firstOrFail();

        // Stage 1: issued
        $this->assertSame('issued', $check->status);
        $p1 = DisbursementLifecycle::resolveClaimProgress($claim->fresh());
        $this->assertTrue($p1['is_issued']);
        $this->assertFalse($p1['is_cashed']);

        // cashing_date cannot short-circuit Stages 2-4
        $jump = $this->actingAs($this->checker)->post(route('checks.tracking', $check), ['cashing_date' => '2026-03-10']);
        $this->assertTrue($jump->getStatusCode() === 422 || session()->has('error') || session()->has('errors'));
        $this->assertNotSame('cashed', $check->fresh()->status);

        // Stage 2 -> 3 -> 4 -> 5
        $this->assertRouteRegistered('checks.approve', 'T3-01 Stage 2');
        $this->actingAs($this->checker)->post(route('checks.approve', $check))->assertRedirect();
        $this->assertSame('approved', $check->fresh()->status);

        $this->assertRouteRegistered('checks.deliver', 'T3-01 Stage 3');
        $this->actingAs($this->treasury)->post(route('checks.deliver', $check), ['delivery_date' => '2026-03-11'])->assertRedirect();
        $this->assertSame('handed_over', $check->fresh()->status);

        $line = $this->createBankStatementLineForCheck($check, '2026-03-12');
        $this->assertRouteRegistered('checks.review_bank', 'T3-01 Stage 4');
        $this->actingAs($this->bankReviewer)->post(route('checks.review_bank', $check), [
            'bank_statement_line_id' => $line->id,
            'review_date' => '2026-03-12',
        ])->assertRedirect();
        $this->assertSame('bank_reviewed', $check->fresh()->status);

        $this->assertRouteRegistered('checks.clear', 'T3-01 Stage 5');
        $this->actingAs($this->checker)->post(route('checks.clear', $check), [
            'cashing_date' => '2026-03-13',
            'bank_statement_line_id' => $line->id,
        ])->assertRedirect();
        $this->assertSame('cashed', $check->fresh()->status);

        $p5 = DisbursementLifecycle::resolveClaimProgress($claim->fresh(['checks', 'voucher']));
        $this->assertTrue($p5['is_cashed']);
        $this->assertSame('cashed', $p5['stage']);

        $show = $this->actingAs($this->checker)->get(route('benefits.claims.show', $claim));
        $show->assertOk();
        $show->assertSee($check->check_number);
    }

    public function test_t3_02_ben_adj_01_with_check_return_and_replace_preserves_parent_and_cards(): void
    {
        $member = $this->createMember581Fixture(withUnpaidLeave: false);

        // Store historical claim (#P paid) + pending child adjustment (#A)
        $this->actingAs($this->maker)
            ->post(route('benefits.claims.store'), [
                'member_id' => $member->id,
                'settlement_date' => '2026-01-02',
                'reason' => 'بلوغ سن التقاعد القانوني',
                'historical_entry_mode' => 1,
                'historical_disbursed_amount' => 141512.00,
                'historical_check_number' => '00991700361562',
                'historical_disbursed_at' => '2026-02-15',
                'difference_status' => 'pending',
                'retroactive_difference_amount' => 14654.62,
                'unpaid_secondment_contributions' => 1931.36,
                'secondment_delay_interest_rate' => 0,
                'custom_deductions' => [
                    ['name' => 'فرق تحصيل الاشتراكات', 'amount' => 107.72],
                ],
            ])
            ->assertRedirect();

        $parent = BenefitClaim::where('member_id', $member->id)->where('claim_type', 'original')->firstOrFail();
        $adj = BenefitClaim::where('parent_claim_id', $parent->id)->firstOrFail();
        $parentCheck = $parent->checks()->firstOrFail();

        // Approve and pay adjustment claim (#A) via Check #A1
        $this->actingAs($this->checker)
            ->post(route('benefits.claims.approve', $adj), ['confirm_resources_verified' => 1])
            ->assertRedirect();

        $this->actingAs($this->treasury)
            ->post(route('benefits.claims.pay', $adj), [
                'payment_method' => 'cheque',
                'checkbook_id' => $this->primaryCheckbook->id,
                'payment_date' => '2026-03-20',
            ])
            ->assertRedirect();

        $checkA1 = $adj->fresh()->checks()->firstOrFail();
        $this->assertRouteRegistered('checks.approve', 'T3-02 Stage 2');
        $this->actingAs($this->checker)->post(route('checks.approve', $checkA1))->assertRedirect();
        $this->assertRouteRegistered('checks.deliver', 'T3-02 Stage 3');
        $this->actingAs($this->treasury)->post(route('checks.deliver', $checkA1), ['delivery_date' => '2026-03-21'])->assertRedirect();

        // Return Check #A1 then replace with #A2
        $this->assertRouteRegistered('checks.return', 'T3-02 return check');
        $this->actingAs($this->checker)
            ->post(route('checks.return', $checkA1), ['return_reason' => 'خطأ بيانات المستفيد'])
            ->assertRedirect();
        $this->assertSame('returned', $checkA1->fresh()->status);

        $this->actingAs($this->checker)
            ->post(route('checks.replace', $checkA1->fresh()), [
                'cancellation_reason' => 'إصدار شيك بديل للتسوية',
                'checkbook_id' => $this->primaryCheckbook->id,
                'writing_date' => '2026-03-22',
            ])
            ->assertRedirect();

        $checkA2 = Check::where('original_check_id', $checkA1->id)->firstOrFail();
        $this->assertSame('issued', $checkA2->status);
        $this->assertSame($checkA2->check_number, BenefitVoucher::where('benefit_claim_id', $adj->id)->firstOrFail()->cheque_number);
        $this->assertSame($checkA2->check_number, $adj->fresh()->snapshot['issued_checks'][0]['check_number'] ?? null);

        // Parent claim and parent check remain completely untouched
        $this->assertSame('paid', $parent->fresh()->status);
        $this->assertSame('00991700361562', $parentCheck->fresh()->check_number);

        // BEN-ADJ-01 cards on adjustment claim still display non-inverted amounts
        $showAdj = $this->actingAs($this->checker)->get(route('benefits.claims.show', $adj->fresh()));
        $showAdj->assertOk()
            ->assertSee('141,512.00')
            ->assertSee('156,166.62')
            ->assertSee('14,654.62');

        $this->assertTrialBalanceBalanced();
    }

    public function test_t3_03_unpaid_leave_and_subscription_diff_with_historical_mode_no_double_deduction(): void
    {
        $member = $this->createMember581Fixture(withUnpaidLeave: true);

        $this->actingAs($this->maker)
            ->post(route('benefits.claims.store'), [
                'member_id' => $member->id,
                'settlement_date' => '2026-01-02',
                'reason' => 'بلوغ سن التقاعد القانوني',
                'historical_entry_mode' => 1,
                'historical_disbursed_amount' => 141512.00,
                'historical_check_number' => '00991700361562',
                'historical_disbursed_at' => '2026-02-15',
                'difference_status' => 'pending',
                'unpaid_secondment_contributions' => 1931.36,
                'secondment_deduction_type' => 'unpaid_leave',
                'secondment_delay_interest_rate' => 0,
                'custom_deductions' => [
                    ['name' => 'فرق تحصيل الاشتراكات', 'amount' => 107.72, 'notes' => '07/2025-01/2026'],
                ],
            ])
            ->assertRedirect();

        $original = BenefitClaim::where('member_id', $member->id)->where('claim_type', 'original')->firstOrFail();
        $adjustment = BenefitClaim::where('parent_claim_id', $original->id)->firstOrFail();

        $this->assertSame('2039.08', number_format((float) ($original->snapshot['result']['total_deductions'] ?? 0), 2, '.', ''));
        $this->assertSame('141089.76', number_format((float) ($original->snapshot['result']['net_benefit'] ?? 0), 2, '.', ''));
        $this->assertSame('156166.62', number_format((float) ($original->snapshot['post_amendment_result']['net_benefit'] ?? 0), 2, '.', ''));
        $this->assertSame('14654.62', number_format((float) $adjustment->calculated_amount, 2, '.', ''));

        // Approving and paying child adjustment must NOT double-deduct 1,931.36 or 107.72
        $this->actingAs($this->checker)
            ->post(route('benefits.claims.approve', $adjustment), ['confirm_resources_verified' => 1])
            ->assertRedirect();

        $this->actingAs($this->treasury)
            ->post(route('benefits.claims.pay', $adjustment), [
                'payment_method' => 'cheque',
                'checkbook_id' => $this->primaryCheckbook->id,
                'payment_date' => '2026-03-20',
            ])
            ->assertRedirect();

        $adjJe = JournalEntry::where('reference_type', BenefitClaim::class)
            ->where('reference_id', $adjustment->id)
            ->with('lines.account')
            ->firstOrFail();

        $debit5101 = $adjJe->lines->firstWhere('account.code', '5101');
        $this->assertSame('14654.62', number_format((float) $debit5101->debit, 2, '.', ''));
        $this->assertTrialBalanceBalanced();
    }

    public function test_t3_04_bank_statement_auto_match_advances_handed_over_to_bank_reviewed_only(): void
    {
        $member1 = $this->createMember581Fixture(withUnpaidLeave: false);
        $claim1 = $this->createAndPayStandardBenefitClaim($member1, '2026-01-02', '2026-03-10');
        $check1 = $claim1->checks()->firstOrFail();

        // Advance check1 to Stage 3 (handed_over)
        $this->assertRouteRegistered('checks.approve', 'T3-04 Stage 2');
        $this->actingAs($this->checker)->post(route('checks.approve', $check1))->assertRedirect();
        $this->assertRouteRegistered('checks.deliver', 'T3-04 Stage 3');
        $this->actingAs($this->treasury)->post(route('checks.deliver', $check1), ['delivery_date' => '2026-03-11'])->assertRedirect();
        $check1->refresh();
        $this->assertSame('handed_over', $check1->status);

        // Second check stays at Stage 1 (issued - NOT approved/delivered)
        $member2 = Member::create([
            'employee_id' => '582-AM',
            'national_id' => '26609092401493',
            'name' => 'عضو غير مسلم شيكه',
            'birth_date' => '1966-01-02',
            'hiring_date' => '1995-12-02',
            'join_date' => '1996-08-01',
            'basic_salary' => 3575.27,
            'status' => 'active',
        ]);
        $claim2 = $this->createAndPayStandardBenefitClaim($member2, '2026-01-02', '2026-03-10');
        $check2 = $claim2->checks()->firstOrFail();
        $this->assertSame('issued', $check2->status);

        // Create BankStatement with 2 lines matching check1 & check2
        $statement = BankStatement::create([
            'bank_id' => $this->primaryBank->id,
            'statement_number' => 'STMT-T3-04',
            'start_date' => '2026-03-01',
            'end_date' => '2026-03-31',
            'opening_balance' => 1000000.00,
            'closing_balance' => 1000000.00 - (float) $check1->amount - (float) $check2->amount,
            'status' => 'open',
        ]);

        $line1 = BankStatementLine::create([
            'bank_statement_id' => $statement->id,
            'bank_id' => $this->primaryBank->id,
            'transaction_date' => '2026-03-12',
            'description' => "صرف شيك {$check1->check_number}",
            'reference_number' => $check1->check_number,
            'withdrawal' => (float) $check1->amount,
            'deposit' => 0,
            'is_reconciled' => false,
        ]);

        BankStatementLine::create([
            'bank_statement_id' => $statement->id,
            'bank_id' => $this->primaryBank->id,
            'transaction_date' => '2026-03-12',
            'description' => "صرف شيك {$check2->check_number}",
            'reference_number' => $check2->check_number,
            'withdrawal' => (float) $check2->amount,
            'deposit' => 0,
            'is_reconciled' => false,
        ]);

        $this->actingAs($this->bankReviewer)
            ->post(route('bank_reconciliations.auto_match', $statement->id))
            ->assertRedirect();

        $check1->refresh();
        $check2->refresh();
        $line1->refresh();

        $this->assertSame('bank_reviewed', $check1->status, 'Auto-match on Stage 3 handed_over check must advance to Stage 4 bank_reviewed (NOT cashed).');
        $this->assertSame($check1->id, $line1->check_id);
        $this->assertSame('issued', $check2->status, 'Stage 1 issued check must NOT jump to bank_reviewed or cashed during auto-match.');

        // Complete Stage 5
        $this->assertRouteRegistered('checks.clear', 'T3-04 Stage 5');
        $this->actingAs($this->checker)->post(route('checks.clear', $check1), [
            'cashing_date' => '2026-03-13',
            'bank_statement_line_id' => $line1->id,
        ])->assertRedirect();

        $this->assertSame('cashed', $check1->fresh()->status);
    }

    public function test_t3_05_loan_disbursement_5_stage_cheque_lifecycle_return_and_replace(): void
    {
        $member = Member::create([
            'employee_id' => '581-LN',
            'national_id' => '27601012401493',
            'name' => 'عضو قرض ودورة الشيك',
            'birth_date' => '1976-01-01',
            'hiring_date' => '2000-01-01',
            'join_date' => '2000-01-01',
            'basic_salary' => 5000.00,
            'status' => 'active',
        ]);

        $loan = $this->createAndApproveLoanViaHttp($member, 30000.00, 12, '2026-03-01');
        $check1 = $loan->checks()->firstOrFail();

        // (a) loans.check_tracking with check_cashing_date alone MUST NOT set check cashed
        $trackRes = $this->actingAs($this->treasury)
            ->post(route('loans.check_tracking', $loan->id), ['check_cashing_date' => '2026-03-10']);
        $this->assertNotSame('cashed', $check1->fresh()->status);

        // (b) Stage 2 approve -> Stage 3 deliver -> returnCheck reverses 1103/1101 JE
        $this->assertRouteRegistered('checks.approve', 'T3-05 loan check Stage 2');
        $this->actingAs($this->checker)->post(route('checks.approve', $check1))->assertRedirect();
        $this->assertRouteRegistered('checks.deliver', 'T3-05 loan check Stage 3');
        $this->actingAs($this->treasury)->post(route('checks.deliver', $check1), ['delivery_date' => '2026-03-11'])->assertRedirect();

        $loanJe = JournalEntry::where('reference_type', Loan::class)->where('reference_id', $loan->id)->firstOrFail();

        $this->assertRouteRegistered('checks.return', 'T3-05 loan check return');
        $this->actingAs($this->checker)->post(route('checks.return', $check1), [
            'return_reason' => 'عدم مطابقة التوقيع',
        ])->assertRedirect();

        $this->assertSame('returned', $check1->fresh()->status);
        $this->assertSame('reversed', $loanJe->fresh()->status);

        // (c) Replace check -> Stages 2-5 complete -> Loan active
        $this->actingAs($this->checker)->post(route('checks.replace', $check1->fresh()), [
            'cancellation_reason' => 'إصدار شيك بديل للقرض',
            'checkbook_id' => $this->primaryCheckbook->id,
            'writing_date' => '2026-03-12',
        ])->assertRedirect();

        $check2 = Check::where('original_check_id', $check1->id)->firstOrFail();
        $loan->refresh();
        $this->assertSame($check2->check_number, $loan->check_number);

        $this->actingAs($this->checker)->post(route('checks.approve', $check2))->assertRedirect();
        $this->actingAs($this->treasury)->post(route('checks.deliver', $check2), ['delivery_date' => '2026-03-13'])->assertRedirect();
        $line = $this->createBankStatementLineForCheck($check2, '2026-03-14');
        $this->assertRouteRegistered('checks.review_bank', 'T3-05 Stage 4');
        $this->actingAs($this->bankReviewer)->post(route('checks.review_bank', $check2), [
            'bank_statement_line_id' => $line->id,
            'review_date' => '2026-03-14',
        ])->assertRedirect();
        $this->assertRouteRegistered('checks.clear', 'T3-05 Stage 5');
        $this->actingAs($this->checker)->post(route('checks.clear', $check2), [
            'cashing_date' => '2026-03-15',
            'bank_statement_line_id' => $line->id,
        ])->assertRedirect();

        $this->assertSame('cashed', $check2->fresh()->status);
        $this->assertSame('active', $loan->fresh()->status);
        $this->assertSame(12, $loan->installments()->count());
        $this->assertTrialBalanceBalanced();
    }

    public function test_t3_06_fraction_deduction_4201_with_multi_heir_split_and_cross_bank_replace(): void
    {
        $member = Member::create([
            'employee_id' => '581-HEIRS',
            'national_id' => '27006062401493',
            'name' => 'عضو متوفى متعدد الورثة',
            'birth_date' => '1970-06-06',
            'hiring_date' => '2000-01-01',
            'join_date' => '2000-01-01',
            'basic_salary' => 5000.175,
            'status' => 'active',
        ]);

        // Approved Death claim with net 50,001.75
        $claim = BenefitClaim::create([
            'member_id' => $member->id,
            'case_type' => 'death_disability',
            'reason' => 'وفاة أثناء الخدمة',
            'settlement_date' => '2026-02-01',
            'status' => 'approved',
            'created_by' => $this->maker->id,
            'approved_by' => $this->checker->id,
            'approved_at' => now(),
            'calculated_amount' => 50001.75,
            'rule_version' => 'v1',
            'snapshot' => [
                'data' => ['basic_salary' => 5000.175],
                'result' => ['final_benefit' => 50001.75, 'net_benefit' => 50001.75, 'total_deductions' => 0],
            ],
        ]);

        $this->actingAs($this->treasury)
            ->post(route('benefits.claims.pay', $claim), [
                'payment_method' => 'cheque',
                'check_mode' => 'multiple',
                'checkbook_id' => $this->primaryCheckbook->id,
                'payment_date' => '2026-02-15',
                'beneficiaries' => [
                    ['name' => 'أرملة العضو', 'national_id' => '27501011111111', 'relationship' => 'زوجة', 'amount' => 30000.90],
                    ['name' => 'ابن العضو', 'national_id' => '30501011111111', 'relationship' => 'ابن', 'amount' => 20000.85],
                ],
            ])
            ->assertRedirect();

        $claim->refresh();
        $checks = $claim->checks()->orderBy('id')->get();
        $this->assertCount(2, $checks);
        $this->assertSame('30000.00', number_format((float) $checks[0]->amount, 2, '.', ''));
        $this->assertSame('20000.00', number_format((float) $checks[1]->amount, 2, '.', ''));

        // Cross-bank replace Heir 1 check (#H1) onto Bank B (#H3)
        ['bank' => $bankB, 'account' => $accountB] = $this->createBankWithAccount('بنك مصر للورثة', '110105', 'E2E-BANK-HEIR');
        $bookB = $this->createCheckbookWithLeaves($bankB, 'BK-HEIR-B', ['3001', '3002']);

        $this->actingAs($this->checker)
            ->post(route('checks.replace', $checks[0]), [
                'cancellation_reason' => 'تحويل شيك الوريث الأول على بنك مصر',
                'checkbook_id' => $bookB->id,
                'writing_date' => '2026-02-20',
            ])
            ->assertRedirect();

        $checkH3 = Check::where('checkbook_id', $bookB->id)->where('check_number', '3001')->firstOrFail();
        // MUST preserve exact whole-pound 30,000.00 (not 30,000.90)
        $this->assertSame('30000.00', number_format((float) $checkH3->amount, 2, '.', ''));

        $issuedCheckNumbers = collect($claim->fresh()->snapshot['issued_checks'] ?? [])->pluck('check_number')->all();
        $this->assertContains('3001', $issuedCheckNumbers);
        $this->assertContains($checks[1]->check_number, $issuedCheckNumbers);

        $this->assertTrialBalanceBalanced();
        $this->assertNoPhysicalDeleteOnLedger();
    }

    public function test_t3_07_force_destroy_reversal_with_verify_integrity_and_audit_immutability(): void
    {
        $member = $this->createMember581Fixture(withUnpaidLeave: false);
        $claim = $this->createAndPayStandardBenefitClaim($member, '2026-01-02', '2026-02-10');

        $this->actingAs($this->superAdmin)
            ->delete(route('benefits.claims.destroy', ['claim' => $claim->id, 'force' => 1]))
            ->assertRedirect(route('benefits.claims.index'));

        $this->assertNoPhysicalDeleteOnLedger();
        $this->assertTrialBalanceBalanced();
        $this->artisan('sanad:verify-integrity')->assertExitCode(0);
    }
}
