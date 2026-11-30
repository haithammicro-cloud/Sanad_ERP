<?php

namespace Tests\E2E;

use App\Models\AuditLog;
use App\Models\BenefitClaim;
use App\Models\BenefitVoucher;
use App\Models\Check;
use App\Models\JournalEntry;
use App\Models\Loan;
use App\Models\Member;
use App\Models\MemberSalary;
use App\Models\SalaryUpdate;
use App\Models\Voucher;

class RealWorldScenariosE2ETest extends E2ETestCase
{
    public function test_scenario_1_full_member_581_retirement_retroactive_settlement_ben_adj_01_and_5_stage_cheque_lifecycle(): void
    {
        $member = $this->createMember581Fixture(withUnpaidLeave: true);

        // 1. Benefit calculator verification
        $calcRes = $this->actingAs($this->maker)->post(route('benefits.process'), [
            'member_id' => $member->id,
            'settlement_date' => '2026-01-02',
            'reason' => 'بلوغ سن التقاعد القانوني',
            'historical_entry_mode' => 1,
            'historical_disbursed_amount' => 141512.00,
            'historical_first_check_number' => '00991700361562',
            'historical_first_disbursed_at' => '2026-02-15',
            'historical_first_bank_id' => $this->primaryBank->id,
            'difference_status' => 'pending',
            'retroactive_difference_amount' => 14654.62,
            'unpaid_secondment_contributions' => 1931.36,
            'secondment_deduction_type' => 'unpaid_leave',
            'secondment_delay_interest_rate' => 0,
            'custom_deductions' => [
                ['name' => 'فرق تحصيل الاشتراكات عن الاجر الوظيفي', 'amount' => 107.72, 'notes' => '07/2025-01/2026'],
            ],
        ]);

        $calcRes->assertOk()
            ->assertSee('3,234.55')
            ->assertSee('143,128.84')
            ->assertSee('141,089.76')
            ->assertSee('3,575.27')
            ->assertSee('158,205.70')
            ->assertSee('156,166.62')
            ->assertSee('14,654.62');

        // 2. Store compound historical claim (#Orig paid + #Adj submitted)
        $this->actingAs($this->maker)->post(route('benefits.claims.store'), [
            'member_id' => $member->id,
            'settlement_date' => '2026-01-02',
            'reason' => 'بلوغ سن التقاعد القانوني',
            'historical_entry_mode' => 1,
            'historical_disbursed_amount' => 141512.00,
            'historical_check_number' => '00991700361562',
            'historical_disbursed_at' => '2026-02-15',
            'historical_bank_id' => $this->primaryBank->id,
            'difference_status' => 'pending',
            'difference_amount' => 14654.62,
            'unpaid_secondment_contributions' => 1931.36,
            'secondment_deduction_type' => 'unpaid_leave',
            'secondment_delay_interest_rate' => 0,
            'custom_deductions' => [
                ['name' => 'فرق تحصيل الاشتراكات عن الاجر الوظيفي', 'amount' => 107.72, 'notes' => '07/2025-01/2026'],
            ],
        ])->assertRedirect();

        $origClaim = BenefitClaim::where('member_id', $member->id)->where('claim_type', 'original')->firstOrFail();
        $adjClaim = BenefitClaim::where('parent_claim_id', $origClaim->id)->where('claim_type', 'adjustment')->firstOrFail();
        $origCheck = Check::where('check_number', '00991700361562')->firstOrFail();

        $this->assertSame('paid', $origClaim->status);
        $this->assertNotNull($origClaim->voucher);
        $this->assertNotNull($origClaim->voucher->journal_entry_id);
        $this->assertDatabaseHas('benefit_vouchers', ['benefit_claim_id' => $origClaim->id, 'cheque_number' => '00991700361562']);
        $this->assertFalse((bool) $adjClaim->historical_entry_mode);
        $this->assertSame('14654.62', number_format((float) $adjClaim->calculated_amount, 2, '.', ''));

        // 3. BEN-ADJ-01 UI verification on #Adj
        $showAdj = $this->actingAs($this->checker)->get(route('benefits.claims.show', $adjClaim));
        $showAdj->assertOk()
            ->assertSee('141,512.00')
            ->assertSee('156,166.62')
            ->assertSee('14,654.62')
            ->assertSee('3,575.27')
            ->assertSee('691 لسنة 2026')
            ->assertDontSee('3,140.34')
            ->assertDontSee('136,920.97');

        // 4. Check 00991700361562 5-stage lifecycle + anti-auto-clear + post-Stage-5 lock
        $jumpAttempt = $this->actingAs($this->checker)->post(route('checks.tracking', $origCheck), ['cashing_date' => '2026-03-15']);
        $this->assertTrue($jumpAttempt->getStatusCode() === 422 || session()->has('error') || session()->has('errors'));
        $this->assertNotSame('cashed', $origCheck->fresh()->status);

        $this->assertRouteRegistered('checks.approve', 'Scenario 1 Stage 2');
        $this->actingAs($this->checker)->post(route('checks.approve', $origCheck))->assertRedirect();
        $this->assertSame('approved', $origCheck->fresh()->status);

        $this->assertRouteRegistered('checks.deliver', 'Scenario 1 Stage 3');
        $this->actingAs($this->treasury)->post(route('checks.deliver', $origCheck), ['delivery_date' => '2026-03-15'])->assertRedirect();
        $this->assertSame('handed_over', $origCheck->fresh()->status);

        $line1 = $this->createBankStatementLineForCheck($origCheck, '2026-03-15');
        $this->assertRouteRegistered('checks.review_bank', 'Scenario 1 Stage 4');
        $this->actingAs($this->bankReviewer)->post(route('checks.review_bank', $origCheck), [
            'bank_statement_line_id' => $line1->id,
            'review_date' => '2026-03-15',
        ])->assertRedirect();
        $this->assertSame('bank_reviewed', $origCheck->fresh()->status);

        $this->assertRouteRegistered('checks.clear', 'Scenario 1 Stage 5');
        $this->actingAs($this->checker)->post(route('checks.clear', $origCheck), [
            'cashing_date' => '2026-03-16',
            'bank_statement_line_id' => $line1->id,
        ])->assertRedirect();
        $this->assertSame('cashed', $origCheck->fresh()->status);

        // Post-Stage-5 return / cancel / replace blocked
        $this->assertRouteRegistered('checks.return', 'Scenario 1 post-Stage-5 return block');
        $this->actingAs($this->superAdmin)->post(route('checks.return', $origCheck), ['return_reason' => 'ممنوع']);
        $this->assertSame('cashed', $origCheck->fresh()->status);
        $this->actingAs($this->superAdmin)->post(route('checks.cancel', $origCheck), ['cancellation_reason' => 'ممنوع'])->assertSessionHas('error');
        $this->actingAs($this->superAdmin)->post(route('checks.replace', $origCheck), ['cancellation_reason' => 'ممنوع', 'checkbook_id' => $this->primaryCheckbook->id])->assertSessionHas('error');

        // 5. Approve & pay #Adj -> test pre-Stage-5 return & replace -> finish replacement check Stages 2-5
        $this->actingAs($this->checker)
            ->post(route('benefits.claims.approve', $adjClaim), ['confirm_resources_verified' => 1])
            ->assertRedirect();
        $this->actingAs($this->treasury)
            ->post(route('benefits.claims.pay', $adjClaim), [
                'payment_method' => 'cheque',
                'checkbook_id' => $this->primaryCheckbook->id,
                'payment_date' => '2026-03-20',
            ])
            ->assertRedirect();

        $adjCheck1 = $adjClaim->fresh()->checks()->firstOrFail();
        $this->actingAs($this->checker)->post(route('checks.approve', $adjCheck1))->assertRedirect();
        $this->actingAs($this->checker)->post(route('checks.return', $adjCheck1), ['return_reason' => 'مراجعة الاسم قبل التسليم'])->assertRedirect();
        $this->assertSame('returned', $adjCheck1->fresh()->status);

        $this->actingAs($this->checker)->post(route('checks.replace', $adjCheck1->fresh()), [
            'cancellation_reason' => 'استبدال شيك تسوية الفروق',
            'checkbook_id' => $this->primaryCheckbook->id,
            'writing_date' => '2026-03-21',
        ])->assertRedirect();

        $adjCheck2 = Check::where('original_check_id', $adjCheck1->id)->firstOrFail();
        $this->actingAs($this->checker)->post(route('checks.approve', $adjCheck2))->assertRedirect();
        $this->actingAs($this->treasury)->post(route('checks.deliver', $adjCheck2), ['delivery_date' => '2026-03-22'])->assertRedirect();
        $line2 = $this->createBankStatementLineForCheck($adjCheck2, '2026-03-23');
        $this->actingAs($this->bankReviewer)->post(route('checks.review_bank', $adjCheck2), [
            'bank_statement_line_id' => $line2->id,
            'review_date' => '2026-03-23',
        ])->assertRedirect();
        $this->actingAs($this->checker)->post(route('checks.clear', $adjCheck2), [
            'cashing_date' => '2026-03-24',
            'bank_statement_line_id' => $line2->id,
        ])->assertRedirect();
        $this->assertSame('cashed', $adjCheck2->fresh()->status);

        // 6. Final forensic integrity & AGENTS.md verification
        $this->assertTrialBalanceBalanced();
        $this->assertNoPhysicalDeleteOnLedger();
        $this->artisan('sanad:verify-integrity')->assertExitCode(0);
    }

    public function test_scenario_2_loan_disbursement_delivery_pre_clearance_return_replacement_and_clearance(): void
    {
        $member = Member::create([
            'employee_id' => 'SC2-LN',
            'national_id' => '28001012401493',
            'name' => 'عضو سيناريو القرض الكامل',
            'birth_date' => '1980-01-01',
            'hiring_date' => '2005-01-01',
            'join_date' => '2005-01-01',
            'basic_salary' => 6000.00,
            'status' => 'active',
        ]);

        $loan = $this->createAndApproveLoanViaHttp($member, 30000.00, 12, '2026-03-01');
        $check1 = $loan->checks()->firstOrFail();

        // Anti-auto-clear check
        $this->actingAs($this->treasury)
            ->post(route('loans.check_tracking', $loan->id), ['check_cashing_date' => '2026-03-05']);
        $this->assertNotSame('cashed', $check1->fresh()->status);

        // Stage 2 -> Stage 3 -> Return -> Replace
        $this->assertRouteRegistered('checks.approve', 'Scenario 2 Stage 2');
        $this->actingAs($this->checker)->post(route('checks.approve', $check1))->assertRedirect();
        $this->assertRouteRegistered('checks.deliver', 'Scenario 2 Stage 3');
        $this->actingAs($this->treasury)->post(route('checks.deliver', $check1), ['delivery_date' => '2026-03-06'])->assertRedirect();

        $this->assertRouteRegistered('checks.return', 'Scenario 2 return');
        $this->actingAs($this->checker)->post(route('checks.return', $check1), ['return_reason' => 'عدم تطابق التوقيع'])->assertRedirect();
        $this->assertSame('returned', $check1->fresh()->status);

        $this->actingAs($this->checker)->post(route('checks.replace', $check1->fresh()), [
            'cancellation_reason' => 'استبدال شيك القرض المرتجع',
            'checkbook_id' => $this->primaryCheckbook->id,
            'writing_date' => '2026-03-08',
        ])->assertRedirect();

        $check2 = Check::where('original_check_id', $check1->id)->firstOrFail();
        $this->actingAs($this->checker)->post(route('checks.approve', $check2))->assertRedirect();
        $this->actingAs($this->treasury)->post(route('checks.deliver', $check2), ['delivery_date' => '2026-03-09'])->assertRedirect();
        $line = $this->createBankStatementLineForCheck($check2, '2026-03-10');
        $this->assertRouteRegistered('checks.review_bank', 'Scenario 2 Stage 4');
        $this->actingAs($this->bankReviewer)->post(route('checks.review_bank', $check2), [
            'bank_statement_line_id' => $line->id,
            'review_date' => '2026-03-10',
        ])->assertRedirect();
        $this->assertRouteRegistered('checks.clear', 'Scenario 2 Stage 5');
        $this->actingAs($this->checker)->post(route('checks.clear', $check2), [
            'cashing_date' => '2026-03-11',
            'bank_statement_line_id' => $line->id,
        ])->assertRedirect();

        $this->assertSame('cashed', $check2->fresh()->status);
        $this->assertSame('active', $loan->fresh()->status);
        $this->assertSame(12, $loan->installments()->count());
        $this->assertTrialBalanceBalanced();
        $this->artisan('sanad:verify-integrity')->assertExitCode(0);
    }

    public function test_scenario_3_cross_bank_cheque_replacement_after_stage_3_delivery(): void
    {
        $member = $this->createMember581Fixture(withUnpaidLeave: false);
        $claim = $this->createAndPayStandardBenefitClaim($member, '2026-01-02', '2026-02-15');
        $checkA = $claim->checks()->firstOrFail();

        $this->assertRouteRegistered('checks.approve', 'Scenario 3 Stage 2');
        $this->actingAs($this->checker)->post(route('checks.approve', $checkA))->assertRedirect();
        $this->assertRouteRegistered('checks.deliver', 'Scenario 3 Stage 3');
        $this->actingAs($this->treasury)->post(route('checks.deliver', $checkA), ['delivery_date' => '2026-02-16'])->assertRedirect();

        ['bank' => $bankB] = $this->createBankWithAccount('بنك مصر فرع التحويل', '110106', 'E2E-SC3-BANKB');
        $bookB = $this->createCheckbookWithLeaves($bankB, 'BK-SC3-B', ['9001', '9002']);

        $origJe = JournalEntry::where('reference_type', BenefitClaim::class)->where('reference_id', $claim->id)->firstOrFail();

        $this->actingAs($this->checker)->post(route('checks.replace', $checkA), [
            'cancellation_reason' => 'تجميد الحساب في البنك أ والتحويل على البنك ب',
            'checkbook_id' => $bookB->id,
            'writing_date' => '2026-02-20',
        ])->assertRedirect();

        $this->assertSame('reversed', $origJe->fresh()->status);
        $checkB = Check::where('checkbook_id', $bookB->id)->where('check_number', '9001')->firstOrFail();
        $this->assertSame('issued', $checkB->status);
        $this->assertSame('9001', BenefitVoucher::where('benefit_claim_id', $claim->id)->firstOrFail()->cheque_number);

        $this->actingAs($this->checker)->post(route('checks.approve', $checkB))->assertRedirect();
        $this->actingAs($this->treasury)->post(route('checks.deliver', $checkB), ['delivery_date' => '2026-02-21'])->assertRedirect();
        $lineB = $this->createBankStatementLineForCheck($checkB, '2026-02-22', $bankB, 'STMT-SC3-B');
        $this->assertRouteRegistered('checks.review_bank', 'Scenario 3 Stage 4');
        $this->actingAs($this->bankReviewer)->post(route('checks.review_bank', $checkB), [
            'bank_statement_line_id' => $lineB->id,
            'review_date' => '2026-02-22',
        ])->assertRedirect();
        $this->assertRouteRegistered('checks.clear', 'Scenario 3 Stage 5');
        $this->actingAs($this->checker)->post(route('checks.clear', $checkB), [
            'cashing_date' => '2026-02-23',
            'bank_statement_line_id' => $lineB->id,
        ])->assertRedirect();

        $this->assertSame('cashed', $checkB->fresh()->status);
        $this->assertTrialBalanceBalanced();
        $this->artisan('sanad:verify-integrity')->assertExitCode(0);
    }

    public function test_scenario_4_deceased_member_multi_heir_split_cheques_with_4201_and_single_heir_return(): void
    {
        $member = Member::create([
            'employee_id' => 'SC4-DEC',
            'national_id' => '27202022401493',
            'name' => 'عضو متوفى ثلاث ورثة',
            'birth_date' => '1972-02-02',
            'hiring_date' => '1998-01-01',
            'join_date' => '1998-01-01',
            'basic_salary' => 4000.00,
            'status' => 'active',
        ]);

        $claim = BenefitClaim::create([
            'member_id' => $member->id,
            'case_type' => 'death_disability',
            'reason' => 'وفاة أثناء الخدمة',
            'settlement_date' => '2026-02-01',
            'status' => 'approved',
            'created_by' => $this->maker->id,
            'approved_by' => $this->checker->id,
            'approved_at' => now(),
            'calculated_amount' => 120003.75,
            'rule_version' => 'v1',
            'snapshot' => [
                'data' => ['basic_salary' => 4000.00],
                'result' => ['final_benefit' => 120003.75, 'net_benefit' => 120003.75, 'total_deductions' => 0],
            ],
        ]);

        $this->actingAs($this->treasury)->post(route('benefits.claims.pay', $claim), [
            'payment_method' => 'cheque',
            'check_mode' => 'multiple',
            'checkbook_id' => $this->primaryCheckbook->id,
            'payment_date' => '2026-02-15',
            'beneficiaries' => [
                ['name' => 'الزوجة', 'national_id' => '27801011111111', 'relationship' => 'زوجة', 'amount' => 15000.50],
                ['name' => 'الابن', 'national_id' => '30501011111112', 'relationship' => 'ابن', 'amount' => 70002.15],
                ['name' => 'الابنة', 'national_id' => '30701011111113', 'relationship' => 'ابنة', 'amount' => 35001.10],
            ],
        ])->assertRedirect();

        $checks = $claim->fresh()->checks()->orderBy('id')->get();
        $this->assertCount(3, $checks);

        // Heir 1 & Heir 2 proceed to Stage 5 cashed
        foreach ([$checks[0], $checks[1]] as $idx => $chk) {
            $this->assertRouteRegistered('checks.approve', 'Scenario 4 Stage 2');
            $this->actingAs($this->checker)->post(route('checks.approve', $chk))->assertRedirect();
            $this->assertRouteRegistered('checks.deliver', 'Scenario 4 Stage 3');
            $this->actingAs($this->treasury)->post(route('checks.deliver', $chk), ['delivery_date' => '2026-02-16'])->assertRedirect();
            $line = $this->createBankStatementLineForCheck($chk, '2026-02-17', null, 'STMT-SC4-'.$idx);
            $this->assertRouteRegistered('checks.review_bank', 'Scenario 4 Stage 4');
            $this->actingAs($this->bankReviewer)->post(route('checks.review_bank', $chk), [
                'bank_statement_line_id' => $line->id,
                'review_date' => '2026-02-17',
            ])->assertRedirect();
            $this->assertRouteRegistered('checks.clear', 'Scenario 4 Stage 5');
            $this->actingAs($this->checker)->post(route('checks.clear', $chk), [
                'cashing_date' => '2026-02-18',
                'bank_statement_line_id' => $line->id,
            ])->assertRedirect();
            $this->assertSame('cashed', $chk->fresh()->status);
        }

        // Heir 3 check (at Stage 2 approved) is returned and replaced without disturbing Heirs 1 & 2
        $this->actingAs($this->checker)->post(route('checks.approve', $checks[2]))->assertRedirect();
        $this->assertRouteRegistered('checks.return', 'Scenario 4 Heir 3 return');
        $this->actingAs($this->checker)->post(route('checks.return', $checks[2]), ['return_reason' => 'تصحيح الرقم القومي للابنة'])->assertRedirect();
        $this->actingAs($this->checker)->post(route('checks.replace', $checks[2]->fresh()), [
            'cancellation_reason' => 'إصدار بديل برقم قومي صحيح',
            'checkbook_id' => $this->primaryCheckbook->id,
            'national_id' => '30701019999999',
            'writing_date' => '2026-02-20',
        ])->assertRedirect();

        $this->assertSame('cashed', $checks[0]->fresh()->status);
        $this->assertSame('cashed', $checks[1]->fresh()->status);
        $this->assertTrialBalanceBalanced();
    }

    public function test_scenario_5_regular_retirement_followed_by_retroactive_salary_amendment_ben_adj_01_path_c(): void
    {
        $member = Member::create([
            'employee_id' => 'SC5-PATHC',
            'national_id' => '26607072401493',
            'name' => 'عضو مسار التقاعد العادي ثم التسوية',
            'birth_date' => '1966-01-02',
            'hiring_date' => '1995-12-02',
            'join_date' => '1996-08-01',
            'retirement_date' => '2026-01-02',
            'basic_salary' => 3234.55,
            'status' => 'active',
        ]);
        $suOld = SalaryUpdate::create([
            'title' => 'أجر 15 لسنة 2026',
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

        // 1. Regular retirement claim approved and paid (143,128.84)
        $origClaim = $this->createAndPayStandardBenefitClaim($member, '2026-01-02', '2026-02-15');
        $this->assertSame('143128.84', number_format((float) $origClaim->calculated_amount, 2, '.', ''));

        // 2. Retroactive salary decision 691/2026 added later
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
            'member_id' => $member->id,
            'salary_update_id' => $suNew->id,
            'basic_salary' => 3575.27,
            'salary_date' => '2026-01-01',
            'effective_date' => '2026-01-01',
            'effective_from' => '2026-01-01',
            'effective_to' => '2026-12-31',
        ]);

        // 3. Retroactive report detects member
        $this->actingAs($this->checker)->get(route('benefits.claims.retroactive'))
            ->assertOk()
            ->assertSee($member->name)
            ->assertSee('15,076.86');

        // 4. Create Path C BEN-ADJ-01 adjustment claim
        $this->actingAs($this->maker)->post(route('benefits.claims.adjustments.store', $origClaim), [
            'reason' => 'فروق قرار الرقابة المالية 691 لسنة 2026',
            'settlement_date' => '2026-03-15',
        ])->assertRedirect();

        $adjClaim = BenefitClaim::where('parent_claim_id', $origClaim->id)->firstOrFail();
        $this->assertFalse((bool) $adjClaim->historical_entry_mode);
        $this->assertSame('15076.86', number_format((float) $adjClaim->calculated_amount, 2, '.', ''));

        // Parent snapshot remains frozen at 3,234.55 / 143,128.84
        $this->assertSame('3234.55', number_format((float) $origClaim->fresh()->snapshot['data']['basic_salary'], 2, '.', ''));

        $this->actingAs($this->checker)->get(route('benefits.claims.show', $adjClaim))
            ->assertOk()
            ->assertSee('3,575.27')
            ->assertSee('15,076.86');

        $this->actingAs($this->checker)->post(route('benefits.claims.approve', $adjClaim), ['confirm_resources_verified' => 1])->assertRedirect();
        $this->actingAs($this->treasury)->post(route('benefits.claims.pay', $adjClaim), [
            'payment_method' => 'cheque',
            'checkbook_id' => $this->primaryCheckbook->id,
            'payment_date' => '2026-03-20',
        ])->assertRedirect();

        $this->assertTrialBalanceBalanced();
        $this->artisan('sanad:verify-integrity')->assertExitCode(0);
    }

    public function test_scenario_6_pre_stage_5_permanent_cancellation_and_force_delete_immutability(): void
    {
        $member1 = $this->createMember581Fixture(withUnpaidLeave: false);
        $claim1 = $this->createAndPayStandardBenefitClaim($member1, '2026-01-02', '2026-02-10');
        $check1 = $claim1->checks()->firstOrFail();
        $je1 = JournalEntry::where('reference_type', BenefitClaim::class)->where('reference_id', $claim1->id)->firstOrFail();

        $this->assertRouteRegistered('checks.approve', 'Scenario 6 Stage 2');
        $this->actingAs($this->checker)->post(route('checks.approve', $check1))->assertRedirect();

        // Permanent cancellation reverses JE and reverts claim to approved
        $this->actingAs($this->superAdmin)->post(route('checks.cancel', $check1), [
            'cancellation_reason' => 'إلغاء نهائي للشيك قبل التسليم',
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertSame('cancelled', $check1->fresh()->status);
        $this->assertSame('reversed', $je1->fresh()->status);
        $this->assertSame('approved', $claim1->fresh()->status);

        // Second claim force-deleted by super_admin -> reverses JE, never physically deletes
        $member2 = Member::create([
            'employee_id' => 'SC6-FD',
            'national_id' => '26609092409876',
            'name' => 'عضو حذف قسري بالمعالجة العكسية',
            'birth_date' => '1966-01-02',
            'hiring_date' => '1995-12-02',
            'join_date' => '1996-08-01',
            'basic_salary' => 3575.27,
            'status' => 'active',
        ]);
        $claim2 = $this->createAndPayStandardBenefitClaim($member2, '2026-01-02', '2026-02-12');
        $je2 = JournalEntry::where('reference_type', BenefitClaim::class)->where('reference_id', $claim2->id)->firstOrFail();

        $this->actingAs($this->superAdmin)
            ->delete(route('benefits.claims.destroy', ['claim' => $claim2->id, 'force' => 1]))
            ->assertRedirect(route('benefits.claims.index'));

        $this->assertNotNull(JournalEntry::find($je2->id));
        $this->assertSame('reversed', $je2->fresh()->status);

        $this->assertNoPhysicalDeleteOnLedger();
        $this->assertTrialBalanceBalanced();
        $this->artisan('sanad:verify-integrity')->assertExitCode(0);
    }
}
