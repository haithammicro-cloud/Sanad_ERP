<?php

namespace Tests\E2E;

use App\Models\BenefitClaim;
use App\Models\BenefitVoucher;
use App\Models\Check;
use App\Models\JournalEntry;
use App\Models\Member;
use App\Models\MemberSalary;
use App\Models\SalaryUpdate;
use App\Models\Voucher;

class BenefitsHistoricalAndPrecisionE2ETest extends E2ETestCase
{
    // =========================================================================
    // TIER 1 — F2: Historical Benefit Inputs & Snapshots (R2)
    // =========================================================================

    public function test_t1_f2_01_result_blade_historical_form_preserves_disbursement_date_and_diff_amount(): void
    {
        $member = $this->createMember581Fixture(withUnpaidLeave: false);

        // 1. Run calculator via POST route('benefits.process')
        $calcResponse = $this->actingAs($this->maker)
            ->post(route('benefits.process'), [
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
                    ['name' => 'فرق تحصيل الاشتراكات', 'amount' => 107.72, 'notes' => '07/2025-01/2026'],
                ],
            ]);

        $calcResponse->assertOk();
        $calcResponse->assertSee('name="historical_check_date" value="2026-02-15"', false);
        $calcResponse->assertSee('name="retroactive_difference_amount" value="14654.62"', false);
        $calcResponse->assertSee('name="historical_bank_id" value="'.$this->primaryBank->id.'"', false);

        // 2. Submit using exact result.blade.php hidden input names
        $storeResponse = $this->actingAs($this->maker)
            ->post(route('benefits.claims.store'), [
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
                    ['name' => 'فرق تحصيل الاشتراكات', 'amount' => 107.72, 'notes' => '07/2025-01/2026'],
                ],
            ]);

        $storeResponse->assertRedirect();
        $storeResponse->assertSessionHas('success');

        $originalClaim = BenefitClaim::where('member_id', $member->id)
            ->where('claim_type', 'original')
            ->firstOrFail();

        $this->assertSame('paid', $originalClaim->status);
        $this->assertSame('2026-02-15', $originalClaim->approved_at?->format('Y-m-d'));
        $this->assertSame('141512.00', number_format((float) $originalClaim->original_disbursed_amount, 2, '.', ''));
        $this->assertSame('14654.62', number_format((float) $originalClaim->retroactive_difference_amount, 2, '.', ''));
        $this->assertSame('2026-02-15', $originalClaim->snapshot['data']['historical_first_disbursed_at'] ?? null);
        $this->assertSame('3234.55', number_format((float) ($originalClaim->snapshot['data']['basic_salary'] ?? 0), 2, '.', ''));
    }

    public function test_t1_f2_02_create_blade_historical_check_date_alias_creates_matched_snapshots(): void
    {
        $member = $this->createMember581Fixture(withUnpaidLeave: false);
        ['bank' => $bankB] = $this->createBankWithAccount('بنك مصر', '110102', 'E2E-BANK-002');

        $response = $this->actingAs($this->maker)
            ->post(route('benefits.claims.store'), [
                'member_id' => $member->id,
                'settlement_date' => '2026-01-02',
                'reason' => 'بلوغ سن التقاعد القانوني',
                'historical_entry_mode' => 1,
                'historical_disbursed_amount' => 141512.00,
                'historical_check_number' => '00991700361562',
                'historical_check_date' => '2026-02-15',
                'historical_bank_id' => $bankB->id,
                'difference_status' => 'pending',
                'retroactive_difference_amount' => 14654.62,
                'unpaid_secondment_contributions' => 1931.36,
                'secondment_deduction_type' => 'unpaid_leave',
                'secondment_delay_interest_rate' => 0,
                'custom_deductions' => [
                    ['name' => 'فرق تحصيل الاشتراكات', 'amount' => 107.72, 'notes' => '07/2025-01/2026'],
                ],
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $originalClaim = BenefitClaim::where('member_id', $member->id)
            ->where('claim_type', 'original')
            ->firstOrFail();

        $baselineNet = $originalClaim->snapshot['reconciliation']['baseline_net']
            ?? ($originalClaim->snapshot['reconciliation']['initial_baseline_net'] ?? null);
        $this->assertSame('141089.76', number_format((float) $baselineNet, 2, '.', ''));
        $this->assertSame('156166.62', number_format((float) ($originalClaim->snapshot['new_entitlement'] ?? 0), 2, '.', ''));

        $check = Check::where('check_number', '00991700361562')->firstOrFail();
        $this->assertSame($bankB->id, $check->bank_id);
        $this->assertSame('2026-02-15', $check->writing_date?->format('Y-m-d'));
    }

    public function test_t1_f2_03_historical_store_links_voucher_benefit_voucher_and_claim_ids(): void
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
                'historical_check_date' => '2026-02-15',
                'difference_status' => 'pending',
                'retroactive_difference_amount' => 14654.62,
                'unpaid_secondment_contributions' => 1931.36,
                'secondment_delay_interest_rate' => 0,
                'custom_deductions' => [
                    ['name' => 'فرق تحصيل الاشتراكات', 'amount' => 107.72],
                ],
            ])
            ->assertRedirect();

        $originalClaim = BenefitClaim::where('member_id', $member->id)
            ->where('claim_type', 'original')
            ->firstOrFail();

        $voucher = $originalClaim->voucher;
        $this->assertNotNull($voucher, 'Original historical claim must have a linked Voucher.');
        $this->assertSame($originalClaim->id, $voucher->benefit_claim_id);
        $this->assertNotNull($voucher->journal_entry_id, 'Original historical Voucher must store journal_entry_id.');
        $this->assertDatabaseHas('journal_entries', [
            'id' => $voucher->journal_entry_id,
            'reference_type' => BenefitClaim::class,
            'reference_id' => $originalClaim->id,
        ]);

        $benefitVoucher = BenefitVoucher::where('benefit_claim_id', $originalClaim->id)->first();
        $this->assertNotNull($benefitVoucher, 'Historical compound store must create BenefitVoucher.');
        $this->assertSame($voucher->id, $benefitVoucher->voucher_id);
        $this->assertSame('00991700361562', $benefitVoucher->cheque_number);
        $this->assertSame('paid', $benefitVoucher->status);

        $this->artisan('sanad:verify-integrity')->assertExitCode(0);
    }

    public function test_t1_f2_04_historical_compound_with_paid_difference_creates_two_vouchers_two_jes_two_checks(): void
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
                'historical_check_date' => '2026-02-15',
                'difference_status' => 'paid',
                'retroactive_difference_amount' => 14654.62,
                'difference_check_number' => '990011',
                'difference_check_date' => '2026-04-01',
                'unpaid_secondment_contributions' => 1931.36,
                'secondment_delay_interest_rate' => 0,
                'custom_deductions' => [
                    ['name' => 'فرق تحصيل الاشتراكات', 'amount' => 107.72],
                ],
            ])
            ->assertRedirect();

        $originalClaim = BenefitClaim::where('member_id', $member->id)->where('claim_type', 'original')->firstOrFail();
        $adjustmentClaim = BenefitClaim::where('parent_claim_id', $originalClaim->id)->where('claim_type', 'adjustment')->firstOrFail();

        $this->assertSame('paid', $originalClaim->status);
        $this->assertSame('paid', $adjustmentClaim->status);
        $this->assertNotNull($originalClaim->voucher);
        $this->assertNotNull($adjustmentClaim->voucher);
        $this->assertDatabaseHas('benefit_vouchers', ['benefit_claim_id' => $originalClaim->id, 'cheque_number' => '00991700361562']);
        $this->assertDatabaseHas('benefit_vouchers', ['benefit_claim_id' => $adjustmentClaim->id, 'cheque_number' => '990011']);
        $this->assertDatabaseHas('checks', ['payable_type' => BenefitClaim::class, 'payable_id' => $originalClaim->id, 'check_number' => '00991700361562']);
        $this->assertDatabaseHas('checks', ['payable_type' => BenefitClaim::class, 'payable_id' => $adjustmentClaim->id, 'check_number' => '990011']);

        $this->assertSame(2, JournalEntry::where('reference_type', BenefitClaim::class)->count());
        $this->assertTrialBalanceBalanced();
        $this->artisan('sanad:verify-integrity')->assertExitCode(0);
    }

    public function test_t1_f2_05_historical_matched_amount_with_zero_difference_creates_no_adjustment_claim(): void
    {
        $member = $this->createMember581Fixture(withUnpaidLeave: false);

        $this->actingAs($this->maker)
            ->post(route('benefits.claims.store'), [
                'member_id' => $member->id,
                'settlement_date' => '2026-01-02',
                'reason' => 'بلوغ سن التقاعد القانوني',
                'historical_entry_mode' => 1,
                'historical_disbursed_amount' => 156166.62,
                'historical_check_number' => '00991700361599',
                'historical_check_date' => '2026-03-20',
                'difference_status' => 'pending',
                'retroactive_difference_amount' => 0,
                'unpaid_secondment_contributions' => 1931.36,
                'secondment_delay_interest_rate' => 0,
                'custom_deductions' => [
                    ['name' => 'فرق تحصيل الاشتراكات', 'amount' => 107.72],
                ],
            ])
            ->assertRedirect();

        $originalClaim = BenefitClaim::where('member_id', $member->id)->where('claim_type', 'original')->firstOrFail();

        $this->assertSame(0, BenefitClaim::where('parent_claim_id', $originalClaim->id)->count());
        $this->assertSame('matched', $originalClaim->snapshot['reconciliation']['status'] ?? null);

        $show = $this->actingAs($this->checker)->get(route('benefits.claims.show', $originalClaim));
        $show->assertOk();
        $show->assertSee('مطابق تماماً (100%)');
    }

    // =========================================================================
    // TIER 1 — F3: Salary Resolution, Precision, Deductions & Unpaid Leave (R2)
    // =========================================================================

    public function test_t1_f3_01_approval_date_filtering_selects_pre_and_post_amendment_salaries_accurately(): void
    {
        $member = $this->createMember581Fixture(withUnpaidLeave: false);

        $response = $this->actingAs($this->maker)
            ->post(route('benefits.process'), [
                'member_id' => $member->id,
                'settlement_date' => '2026-01-02',
                'reason' => 'بلوغ سن التقاعد القانوني',
                'historical_entry_mode' => 1,
                'historical_disbursed_amount' => 141512.00,
                'historical_first_check_number' => '00991700361562',
                'historical_first_disbursed_at' => '2026-02-15',
                'difference_status' => 'pending',
                'unpaid_secondment_contributions' => 1931.36,
                'secondment_deduction_type' => 'unpaid_leave',
                'secondment_delay_interest_rate' => 0,
                'custom_deductions' => [
                    ['name' => 'فرق تحصيل الاشتراكات', 'amount' => 107.72],
                ],
            ]);

        $response->assertOk();
        // Pre-amendment (Decision 15/2026 @ 2026-02-15): 3,234.55 -> gross 143,128.84 -> net 141,089.76
        $response->assertSee('3,234.55');
        $response->assertSee('143,128.84');
        $response->assertSee('141,089.76');
        // Post-amendment (Decision 691/2026 @ 2026-03-09): 3,575.27 -> gross 158,205.70 -> net 156,166.62 -> diff 14,654.62
        $response->assertSee('3,575.27');
        $response->assertSee('158,205.70');
        $response->assertSee('156,166.62');
        $response->assertSee('14,654.62');
    }

    public function test_t1_f3_02_r2_rounding_policy_consistency_between_143128_84_and_158205_70(): void
    {
        $member = $this->createMember581Fixture(withUnpaidLeave: false);

        // Verify exact mathematical property under ROUNDING_POLICY.md (bcmath scale=8 + ROUND_HALF_UP)
        $entitledMonths = bcdiv(bcmul('354', '1.50', 8), '12', 8);
        $this->assertSame('44.25000000', $entitledMonths);

        $preRaw = bcmul('3234.55', $entitledMonths, 8);
        $postRaw = bcmul('3575.27', $entitledMonths, 8);
        $this->assertSame('143128.83750000', $preRaw);
        $this->assertSame('158205.69750000', $postRaw);

        // ROUND_HALF_UP yields 143,128.84 and 158,205.70 (consistent .xxx75 -> .x4/.x0 rounding;
        // truncation would yield 143,128.83 and break R2's 143,128.84 requirement)
        $this->assertSame('143128.84', number_format(round((float) $preRaw, 2, PHP_ROUND_HALF_UP), 2, '.', ''));
        $this->assertSame('158205.70', number_format(round((float) $postRaw, 2, PHP_ROUND_HALF_UP), 2, '.', ''));

        // Verify via HTTP preview endpoint (post-amendment @ 2026-01-02)
        $previewPost = $this->actingAs($this->maker)
            ->postJson(route('benefits.claims.preview'), [
                'member_id' => $member->id,
                'reason' => 'بلوغ سن التقاعد القانوني',
                'settlement_date' => '2026-01-02',
                'unpaid_secondment_contributions' => 1931.36,
                'secondment_delay_interest_rate' => 0,
                'custom_deductions' => [
                    ['name' => 'فرق تحصيل الاشتراكات', 'amount' => 107.72],
                ],
            ]);

        $previewPost->assertOk();
        $calc = $previewPost->json('calculation');
        $this->assertSame(354, $calc['actual_months'] ?? null);
        $this->assertSame('44.25', number_format((float) ($calc['multiplier'] ?? 0), 2, '.', ''));
        // Note: preview runs at settlementDate approval limit (2026-01-02 -> 3,140.34) with retroactive_entitlement holding post (3,575.27)
        $retro = $calc['retroactive_entitlement'] ?? [];
        $this->assertSame('158205.70', number_format((float) ($retro['post_amendment_gross'] ?? 0), 2, '.', ''));
        $this->assertSame('156166.62', number_format((float) ($retro['post_amendment_net'] ?? 0), 2, '.', ''));

        // Verify pre-approval 2026-02-15 and post-approval 2026-03-09 via store() snapshot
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
                'secondment_delay_interest_rate' => 0,
                'custom_deductions' => [
                    ['name' => 'فرق تحصيل الاشتراكات', 'amount' => 107.72],
                ],
            ])
            ->assertRedirect();

        $claim = BenefitClaim::where('member_id', $member->id)->where('claim_type', 'original')->firstOrFail();
        $this->assertSame('143128.84', number_format((float) ($claim->snapshot['result']['final_benefit'] ?? 0), 2, '.', ''));
        $this->assertSame('141089.76', number_format((float) ($claim->snapshot['result']['net_benefit'] ?? 0), 2, '.', ''));
        $this->assertSame('158205.70', number_format((float) ($claim->snapshot['post_amendment_result']['final_benefit'] ?? 0), 2, '.', ''));
        $this->assertSame('156166.62', number_format((float) ($claim->snapshot['post_amendment_result']['net_benefit'] ?? 0), 2, '.', ''));
        $this->assertSame('14654.62', number_format((float) $claim->retroactive_difference_amount, 2, '.', ''));
    }

    public function test_t1_f3_03_unpaid_leave_three_month_split_across_salary_batches_equals_1931_36(): void
    {
        $member = $this->createMember581Fixture(withUnpaidLeave: false);

        // 1. Preview calculation via HTTP
        $preview = $this->actingAs($this->maker)
            ->getJson(route('unpaid_leaves.preview_calculation', [
                'member_id' => $member->id,
                'start_date' => '2025-05-08',
                'end_date' => '2025-08-08',
                'has_delay_penalty' => 1,
                'has_investment_return' => 1,
            ]));

        $preview->assertOk();
        $this->assertSame('1786.23', number_format((float) $preview->json('base_amount'), 2, '.', ''));
        $this->assertSame('89.31', number_format((float) $preview->json('delay_penalty_amount'), 2, '.', ''));
        $this->assertSame('55.82', number_format((float) $preview->json('investment_return_amount'), 2, '.', ''));
        $this->assertSame('1931.36', number_format((float) $preview->json('total_required_amount'), 2, '.', ''));

        // 2. Store unpaid leave via HTTP
        $store = $this->actingAs($this->maker)
            ->post(route('unpaid_leaves.store'), [
                'member_id' => $member->id,
                'start_date' => '2025-05-08',
                'end_date' => '2025-08-08',
                'leave_type' => 'إجازة خاصة بدون مرتب',
                'has_delay_penalty' => 1,
                'has_investment_return' => 1,
            ]);
        $store->assertRedirect();

        // 3. Verify benefit member_info reflects exact 1,931.36
        $info = $this->actingAs($this->maker)
            ->getJson(route('benefits.member_info', [
                'member' => $member->id,
                'settlement_date' => '2026-01-02',
            ]));

        $info->assertOk();
        $this->assertTrue((bool) $info->json('has_unpaid_leaves'));
        $this->assertSame('1931.36', number_format((float) $info->json('unpaid_leaves_amount'), 2, '.', ''));
    }

    public function test_t1_f3_04_manual_subscription_difference_custom_deduction_107_72_persisted_in_snapshot(): void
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
                'difference_status' => 'pending',
                'unpaid_secondment_contributions' => 1931.36,
                'secondment_deduction_type' => 'unpaid_leave',
                'secondment_delay_interest_rate' => 0,
                'custom_deductions' => [
                    ['name' => 'فرق تحصيل الاشتراكات', 'amount' => 107.72, 'notes' => '07/2025-01/2026'],
                ],
            ])
            ->assertRedirect();

        $claim = BenefitClaim::where('member_id', $member->id)->where('claim_type', 'original')->firstOrFail();

        $this->assertSame('2039.08', number_format((float) ($claim->snapshot['result']['total_deductions'] ?? 0), 2, '.', ''));
        $this->assertSame('141089.76', number_format((float) ($claim->snapshot['result']['net_benefit'] ?? 0), 2, '.', ''));
        $this->assertSame('156166.62', number_format((float) ($claim->snapshot['post_amendment_result']['net_benefit'] ?? 0), 2, '.', ''));

        $show = $this->actingAs($this->checker)->get(route('benefits.claims.show', $claim));
        $show->assertOk();
        $show->assertSee('1,931.36');
        $show->assertSee('107.72');
    }

    public function test_t1_f3_05_parent_claim_pending_difference_reflects_unpaid_submitted_adjustment(): void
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
                'difference_status' => 'pending',
                'unpaid_secondment_contributions' => 1931.36,
                'secondment_delay_interest_rate' => 0,
                'custom_deductions' => [
                    ['name' => 'فرق تحصيل الاشتراكات', 'amount' => 107.72],
                ],
            ])
            ->assertRedirect();

        $originalClaim = BenefitClaim::where('member_id', $member->id)->where('claim_type', 'original')->firstOrFail();
        $childClaim = BenefitClaim::where('parent_claim_id', $originalClaim->id)->firstOrFail();
        $this->assertSame('submitted', $childClaim->status);

        $show = $this->actingAs($this->checker)->get(route('benefits.claims.show', $originalClaim));
        $show->assertOk();
        $show->assertSee('14,654.62');
        $show->assertDontSee('مطابق تماماً (100%)');
    }

    public function test_t1_f3_06_founder_member_with_past_service_and_fraction_deduction_4201(): void
    {
        $founder = Member::create([
            'employee_id' => 'FND-01',
            'national_id' => '26602022401111',
            'name' => 'عضو مؤسس اختبار الكسور',
            'birth_date' => '1966-01-02',
            'hiring_date' => '1984-06-01',
            'join_date' => '1994-06-01',
            'retirement_date' => '2026-01-02',
            'basic_salary' => 3575.27,
            'is_founder' => true,
            'status' => 'active',
        ]);

        $su = SalaryUpdate::create([
            'title' => 'أجر 2025',
            'salary_date' => '2025-07-01',
            'effective_date' => '2025-07-30',
            'approval_date' => '2025-08-01',
            'decision_number' => '100 لسنة 2025',
            'total_members' => 1,
            'status' => 'active',
        ]);
        MemberSalary::create([
            'member_id' => $founder->id,
            'salary_update_id' => $su->id,
            'basic_salary' => 3575.27,
            'salary_date' => '2025-07-01',
            'effective_date' => '2025-07-30',
            'effective_from' => '2025-07-30',
            'effective_to' => null,
        ]);

        $claim = $this->createAndPayStandardBenefitClaim($founder, '2026-01-02', '2026-02-10');

        $pastAmount = (float) ($claim->snapshot['result']['past_service_benefit'] ?? 0);
        $this->assertGreaterThan(0, $pastAmount, 'Founder member must accrue past service benefit before 1994-06-01.');

        $net = (float) $claim->calculated_amount;
        $expectedWhole = floor($net);
        $expectedFraction = round($net - $expectedWhole, 2);

        $check = $claim->checks()->firstOrFail();
        $this->assertSame(number_format($expectedWhole, 2, '.', ''), number_format((float) $check->amount, 2, '.', ''));

        $entry = JournalEntry::where('reference_type', BenefitClaim::class)
            ->where('reference_id', $claim->id)
            ->with('lines.account')
            ->firstOrFail();

        $debit5101 = $entry->lines->firstWhere('account.code', '5101');
        $credit1101 = $entry->lines->firstWhere('account.code', '1101');
        $credit4201 = $entry->lines->firstWhere('account.code', '4201');

        $this->assertSame(number_format($net, 2, '.', ''), number_format((float) $debit5101->debit, 2, '.', ''));
        $this->assertSame(number_format($expectedWhole, 2, '.', ''), number_format((float) $credit1101->credit, 2, '.', ''));
        if ($expectedFraction > 0) {
            $this->assertNotNull($credit4201);
            $this->assertSame(number_format($expectedFraction, 2, '.', ''), number_format((float) $credit4201->credit, 2, '.', ''));
        }
        $this->assertTrialBalanceBalanced();
    }

    // =========================================================================
    // TIER 2 — F2 Boundary & Corner Cases
    // =========================================================================

    public function test_t2_f2_01_cutoff_date_boundary_around_decision_15_2026_approval_date(): void
    {
        $member = $this->createMember581Fixture(withUnpaidLeave: false);

        // -1 day (2026-01-05 < 2026-01-06) -> Decision 2278 (3,140.34 -> 138,960.05)
        $resBefore = $this->actingAs($this->maker)->post(route('benefits.process'), [
            'member_id' => $member->id,
            'settlement_date' => '2026-01-02',
            'historical_entry_mode' => 1,
            'historical_disbursed_amount' => 130000,
            'historical_first_disbursed_at' => '2026-01-05',
        ]);
        $resBefore->assertOk()->assertSee('3,140.34')->assertSee('138,960.05');

        // == cutoff (2026-01-06 == 2026-01-06) -> Decision 15/2026 (3,234.55 -> 143,128.84)
        $resExact = $this->actingAs($this->maker)->post(route('benefits.process'), [
            'member_id' => $member->id,
            'settlement_date' => '2026-01-02',
            'historical_entry_mode' => 1,
            'historical_disbursed_amount' => 130000,
            'historical_first_disbursed_at' => '2026-01-06',
        ]);
        $resExact->assertOk()->assertSee('3,234.55')->assertSee('143,128.84');

        // +1 day (2026-01-07 > 2026-01-06) -> Decision 15/2026 (3,234.55 -> 143,128.84)
        $resAfter = $this->actingAs($this->maker)->post(route('benefits.process'), [
            'member_id' => $member->id,
            'settlement_date' => '2026-01-02',
            'historical_entry_mode' => 1,
            'historical_disbursed_amount' => 130000,
            'historical_first_disbursed_at' => '2026-01-07',
        ]);
        $resAfter->assertOk()->assertSee('3,234.55')->assertSee('143,128.84');
    }

    public function test_t2_f2_02_both_historical_date_aliases_missing_defaults_to_settlement_date(): void
    {
        $member = $this->createMember581Fixture(withUnpaidLeave: false);

        $this->actingAs($this->maker)
            ->post(route('benefits.claims.store'), [
                'member_id' => $member->id,
                'settlement_date' => '2026-01-02',
                'reason' => 'بلوغ سن التقاعد القانوني',
                'historical_entry_mode' => 1,
                'historical_disbursed_amount' => 136920.97,
                'difference_status' => 'pending',
            ])
            ->assertRedirect();

        $claim = BenefitClaim::where('member_id', $member->id)->where('claim_type', 'original')->firstOrFail();
        // When both date inputs are omitted, fallback is settlement_date (2026-01-02 -> Decision 2278 = 3,140.34)
        $this->assertSame('3140.34', number_format((float) ($claim->snapshot['data']['basic_salary'] ?? 0), 2, '.', ''));
    }

    public function test_t2_f2_03_zero_or_negative_historical_disbursed_amount_rejected(): void
    {
        $member = $this->createMember581Fixture(withUnpaidLeave: false);

        foreach ([0, -500] as $badAmount) {
            $res = $this->actingAs($this->maker)->post(route('benefits.claims.store'), [
                'member_id' => $member->id,
                'settlement_date' => '2026-01-02',
                'reason' => 'بلوغ سن التقاعد القانوني',
                'historical_entry_mode' => 1,
                'historical_disbursed_amount' => $badAmount,
                'difference_status' => 'pending',
            ]);
            $res->assertSessionHasErrors('historical_disbursed_amount');
        }

        $this->assertSame(0, BenefitClaim::count());
        $this->assertSame(0, Voucher::count());
    }

    public function test_t2_f2_04_overpaid_historical_disbursement_records_overpaid_and_no_adjustment(): void
    {
        $member = $this->createMember581Fixture(withUnpaidLeave: false);

        $this->actingAs($this->maker)
            ->post(route('benefits.claims.store'), [
                'member_id' => $member->id,
                'settlement_date' => '2026-01-02',
                'reason' => 'بلوغ سن التقاعد القانوني',
                'historical_entry_mode' => 1,
                'historical_disbursed_amount' => 170000.00,
                'historical_check_number' => 'CHK-OVP-1',
                'historical_check_date' => '2026-02-15',
                'difference_status' => 'pending',
                'unpaid_secondment_contributions' => 1931.36,
                'secondment_delay_interest_rate' => 0,
                'custom_deductions' => [
                    ['name' => 'فرق تحصيل الاشتراكات', 'amount' => 107.72],
                ],
            ])
            ->assertRedirect();

        $claim = BenefitClaim::where('member_id', $member->id)->where('claim_type', 'original')->firstOrFail();

        $this->assertSame('overpaid', $claim->snapshot['reconciliation']['status'] ?? null);
        $this->assertSame(0, BenefitClaim::where('parent_claim_id', $claim->id)->count());

        $show = $this->actingAs($this->checker)->get(route('benefits.claims.show', $claim));
        $show->assertOk()->assertSee('صرف بالزيادة');
    }

    public function test_t2_f2_05_duplicate_historical_check_number_on_same_bank_handled_atomically(): void
    {
        $member1 = $this->createMember581Fixture(withUnpaidLeave: false);

        $this->actingAs($this->maker)
            ->post(route('benefits.claims.store'), [
                'member_id' => $member1->id,
                'settlement_date' => '2026-01-02',
                'reason' => 'بلوغ سن التقاعد القانوني',
                'historical_entry_mode' => 1,
                'historical_disbursed_amount' => 141512.00,
                'historical_check_number' => '00991700361562',
                'historical_check_date' => '2026-02-15',
                'historical_bank_id' => $this->primaryBank->id,
                'difference_status' => 'pending',
            ])
            ->assertRedirect();

        $member2 = Member::create([
            'employee_id' => '582',
            'national_id' => '26603032409999',
            'name' => 'عضو تكرار الشيك',
            'birth_date' => '1966-01-02',
            'hiring_date' => '1995-12-02',
            'join_date' => '1996-08-01',
            'basic_salary' => 3234.55,
            'status' => 'active',
        ]);

        $claimsBefore = BenefitClaim::count();
        $vouchersBefore = Voucher::count();

        $dupResponse = $this->actingAs($this->maker)
            ->post(route('benefits.claims.store'), [
                'member_id' => $member2->id,
                'settlement_date' => '2026-01-02',
                'reason' => 'بلوغ سن التقاعد القانوني',
                'historical_entry_mode' => 1,
                'historical_disbursed_amount' => 141512.00,
                'historical_check_number' => '00991700361562',
                'historical_check_date' => '2026-02-15',
                'historical_bank_id' => $this->primaryBank->id,
                'difference_status' => 'pending',
            ]);

        $dupResponse->assertSessionHasErrors();
        $this->assertSame($claimsBefore, BenefitClaim::count(), 'Duplicate check number must roll back BenefitClaim creation atomically.');
        $this->assertSame($vouchersBefore, Voucher::count(), 'Duplicate check number must roll back Voucher creation atomically.');
    }

    // =========================================================================
    // TIER 2 — F3 Boundary & Corner Cases
    // =========================================================================

    public function test_t2_f3_01_day_boundary_month_ceiling_353_vs_354_months(): void
    {
        $member = $this->createMember581Fixture(withUnpaidLeave: false);

        // 1996-08-01 -> 2026-01-01 = exact 353 months (29y 5m 0d)
        $res353 = $this->actingAs($this->maker)->postJson(route('benefits.claims.preview'), [
            'member_id' => $member->id,
            'reason' => 'بلوغ سن التقاعد القانوني',
            'settlement_date' => '2026-01-01',
        ]);
        $res353->assertOk();
        $this->assertSame(353, $res353->json('calculation.actual_months'));

        // +1 day -> 2026-01-02 rounds up to 354 months
        $res354 = $this->actingAs($this->maker)->postJson(route('benefits.claims.preview'), [
            'member_id' => $member->id,
            'reason' => 'بلوغ سن التقاعد القانوني',
            'settlement_date' => '2026-01-02',
        ]);
        $res354->assertOk();
        $this->assertSame(354, $res354->json('calculation.actual_months'));
    }

    public function test_t2_f3_02_future_effective_from_batch_never_selected_for_2026_settlement(): void
    {
        $member = $this->createMember581Fixture(withUnpaidLeave: false, withBatch9Future: true);

        $res = $this->actingAs($this->maker)->post(route('benefits.process'), [
            'member_id' => $member->id,
            'settlement_date' => '2026-01-02',
            'historical_entry_mode' => 1,
            'historical_disbursed_amount' => 141512.00,
            'historical_first_disbursed_at' => '2026-02-15',
        ]);

        $res->assertOk();
        $res->assertSee('3,575.27');
        $res->assertDontSee('3,700.40');
    }

    public function test_t2_f3_03_unapproved_salary_batch_excluded_over_approved_decision(): void
    {
        $member = $this->createMember581Fixture(withUnpaidLeave: false, withBatch9Future: true);

        // Also add an unapproved future-decision salary batch effective 2026-01-01 with approval_date > now()
        $draftBatch = SalaryUpdate::create([
            'title' => 'دفعة أجر لم تعتمد بعد',
            'salary_date' => '2026-01-01',
            'effective_date' => '2026-01-01',
            'approval_date' => now()->addYear()->toDateString(),
            'decision_number' => null,
            'total_members' => 1,
            'status' => 'active',
        ]);
        MemberSalary::create([
            'member_id' => $member->id,
            'salary_update_id' => $draftBatch->id,
            'basic_salary' => 4999.00,
            'salary_date' => '2026-01-01',
            'effective_date' => '2026-01-01',
            'effective_from' => '2026-01-01',
            'effective_to' => null,
        ]);

        $res = $this->actingAs($this->maker)->post(route('benefits.process'), [
            'member_id' => $member->id,
            'settlement_date' => '2026-01-02',
            'historical_entry_mode' => 1,
            'historical_disbursed_amount' => 141512.00,
            'historical_first_disbursed_at' => '2026-02-15',
        ]);

        $res->assertOk();
        $res->assertDontSee('3,700.40');
        $res->assertDontSee('4,999.00');
        $res->assertSee('3,575.27');
    }

    public function test_t2_f3_04_deductions_exceeding_gross_benefit_floors_net_at_zero(): void
    {
        $member = $this->createMember581Fixture(withUnpaidLeave: false);

        $this->actingAs($this->maker)
            ->post(route('benefits.claims.store'), [
                'member_id' => $member->id,
                'settlement_date' => '2026-01-02',
                'reason' => 'بلوغ سن التقاعد القانوني',
                'custom_deductions' => [
                    ['name' => 'مديونية تتجاوز الاستحقاق', 'amount' => 500000.00],
                ],
            ])
            ->assertRedirect();

        $claim = BenefitClaim::where('member_id', $member->id)->firstOrFail();
        $this->assertSame('0.00', number_format((float) $claim->calculated_amount, 2, '.', ''));
        $this->assertSame('0.00', number_format((float) ($claim->snapshot['result']['net_benefit'] ?? -1), 2, '.', ''));

        $this->actingAs($this->checker)
            ->post(route('benefits.claims.approve', $claim), ['confirm_resources_verified' => 1])
            ->assertRedirect();

        $this->actingAs($this->treasury)
            ->post(route('benefits.claims.pay', $claim), [
                'payment_method' => 'cheque',
                'checkbook_id' => $this->primaryCheckbook->id,
                'payment_date' => '2026-02-10',
            ])
            ->assertRedirect();

        $this->assertSame(0, Check::where('payable_type', BenefitClaim::class)->where('payable_id', $claim->id)->count(), 'Zero-net claim must never issue a 0.00 cheque.');
    }

    public function test_t2_f3_05_negative_custom_deduction_rejected_by_validation(): void
    {
        $member = $this->createMember581Fixture(withUnpaidLeave: false);

        $res = $this->actingAs($this->maker)
            ->post(route('benefits.claims.store'), [
                'member_id' => $member->id,
                'settlement_date' => '2026-01-02',
                'reason' => 'بلوغ سن التقاعد القانوني',
                'custom_deductions' => [
                    ['name' => 'خصم سالب غير قانوني', 'amount' => -10],
                ],
            ]);

        $res->assertSessionHasErrors('custom_deductions.0.amount');
        $this->assertSame(0, BenefitClaim::count());
    }

    public function test_t2_f3_06_settlement_date_before_join_date_never_produces_negative_service_months(): void
    {
        $member = $this->createMember581Fixture(withUnpaidLeave: false);

        $res = $this->actingAs($this->maker)->postJson(route('benefits.claims.preview'), [
            'member_id' => $member->id,
            'reason' => 'استقالة',
            'settlement_date' => '1995-01-01', // Before join_date 1996-08-01
        ]);

        $res->assertOk();
        $actualMonths = $res->json('calculation.actual_months');
        $serviceMonths = $res->json('calculation.service_months');
        $netBenefit = $res->json('calculation.net_benefit');

        $this->assertNotNull($actualMonths);
        $this->assertIsInt($actualMonths);
        $this->assertSame(0, $actualMonths);

        $this->assertNotNull($serviceMonths);
        $this->assertSame(0, $serviceMonths);

        $this->assertNotNull($netBenefit);
        $this->assertSame('0.00', number_format((float) $netBenefit, 2, '.', ''));
    }
}
