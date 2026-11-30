<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Bank;
use App\Models\BenefitClaim;
use App\Models\BenefitType;
use App\Models\BenefitVoucher;
use App\Models\Check;
use App\Models\Checkbook;
use App\Models\Loan;
use App\Models\LoanInstallment;
use App\Models\Member;
use App\Models\Permission;
use App\Models\ReportSignature;
use App\Models\Role;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BenefitClaimTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $user = User::first() ?? $this->createSuperAdmin();
        $this->actingAs($user);
    }

    public function test_member_can_submit_and_approve_a_benefit_claim_with_a_rule_snapshot(): void
    {
        $member = $this->createMember();

        $response = $this->post(route('benefits.claims.store'), [
            'member_id' => $member->id,
            'reason' => 'بلوغ سن التقاعد القانوني',
            'settlement_date' => '2026-09-05',
        ]);

        $claim = BenefitClaim::firstOrFail();

        $response->assertRedirectToRoute('benefits.claims.show', $claim);
        $this->assertSame('submitted', $claim->status);
        $this->assertSame('benefit_rules_2026_v1', $claim->rule_version);
        $this->assertSame($claim->calculated_amount, (float) $claim->snapshot['result']['final_benefit']);

        $approver = $this->createSuperAdmin();
        $this->actingAs($approver);

        $this->post(route('benefits.claims.approve', $claim))
            ->assertRedirect();

        $this->assertDatabaseHas('benefit_claims', [
            'id' => $claim->id,
            'status' => 'approved',
        ]);

        // إعداد متطلبات الصرف المحاسبي والبنكي
        Account::create(['code' => '1101', 'name' => 'البنك', 'type' => 'asset', 'is_active' => true]);
        Account::create(['code' => '5101', 'name' => 'المزايا التأمينية', 'type' => 'expense', 'is_active' => true]);

        $bank = Bank::create([
            'name' => 'بنك الاختبار',
            'branch' => 'الفرع الرئيسي',
            'account_type' => 'جاري',
            'account_number' => 'ACC-001',
            'iban' => 'EG001002003',
            'current_balance' => 5000000,
        ]);

        $checkbook = Checkbook::create([
            'bank_id' => $bank->id,
            'bank_name' => $bank->name,
            'book_number' => 'BOOK-001',
            'start_check_number' => 'CHK-0001',
            'end_check_number' => 'CHK-0050',
            'total_checks' => 50,
            'status' => 'active',
        ]);

        $check = Check::create([
            'bank_id' => $bank->id,
            'checkbook_id' => $checkbook->id,
            'check_number' => 'CHK-0001',
            'status' => 'available',
        ]);

        $this->post(route('benefits.claims.pay', $claim), [
            'payment_method' => 'cheque',
            'checkbook_id' => $checkbook->id,
            'payment_date' => '2026-09-05',
        ])->assertRedirect();

        $this->assertDatabaseHas('benefit_claims', ['id' => $claim->id, 'status' => 'paid']);
        $this->assertDatabaseHas('benefit_vouchers', [
            'benefit_claim_id' => $claim->id,
            'cheque_number' => 'CHK-0001',
            'status' => 'paid',
        ]);
        $this->assertDatabaseHas('vouchers', [
            'benefit_claim_id' => $claim->id,
            'type' => 'payment',
            'amount' => $claim->calculated_amount,
        ]);
        $this->assertSame(1, BenefitVoucher::where('benefit_claim_id', $claim->id)->count());
        $this->assertSame(1, Voucher::where('benefit_claim_id', $claim->id)->count());
        $this->assertDatabaseHas('checks', [
            'checkbook_id' => $checkbook->id,
            'check_number' => 'CHK-0001',
            'status' => 'issued',
        ]);
    }

    public function test_pay_rejects_expected_check_number_that_does_not_match_the_next_available_check(): void
    {
        $claim = BenefitClaim::create([
            'member_id' => $this->createMember()->id,
            'case_type' => 'retirement',
            'reason' => 'بلوغ سن التقاعد القانوني',
            'settlement_date' => '2026-09-05',
            'status' => 'approved',
            'calculated_amount' => 5000,
            'rule_version' => 'benefit_rules_2026_v1',
            'snapshot' => ['result' => ['final_benefit' => 5000]],
        ]);

        $bank = Bank::create([
            'name' => 'بنك اختبار الرقم المتوقع',
            'branch' => 'الفرع الرئيسي',
            'account_type' => 'جاري',
            'account_number' => 'ACC-EXP-001',
            'iban' => 'EG00EXP0000000000001',
            'current_balance' => 1000000,
        ]);

        $checkbook = Checkbook::create([
            'bank_id' => $bank->id,
            'bank_name' => $bank->name,
            'book_number' => 'BOOK-EXP-001',
            'start_check_number' => 'CHK-0101',
            'end_check_number' => 'CHK-0110',
            'total_checks' => 10,
            'status' => 'active',
        ]);

        $nextCheck = Check::create([
            'bank_id' => $bank->id,
            'checkbook_id' => $checkbook->id,
            'check_number' => 'CHK-0101',
            'status' => 'available',
        ]);

        Check::create([
            'bank_id' => $bank->id,
            'checkbook_id' => $checkbook->id,
            'check_number' => 'CHK-0102',
            'status' => 'available',
        ]);

        $response = $this->post(route('benefits.claims.pay', $claim), [
            'payment_method' => 'cheque',
            'checkbook_id' => $checkbook->id,
            'payment_date' => '2026-09-05',
            // المستخدم رأى رقماً غير الرقم التالي المتاح فعلياً
            'expected_check_number' => 'CHK-0102',
        ]);

        $response->assertSessionHasErrors('error');
        $this->assertStringContainsString('لا يطابق', session('errors')->first('error'));

        // لا صرف ولا شيك مستهلك ولا سند
        $this->assertDatabaseHas('benefit_claims', ['id' => $claim->id, 'status' => 'approved']);
        $this->assertSame(0, Voucher::where('benefit_claim_id', $claim->id)->count());
        $this->assertSame(0, BenefitVoucher::where('benefit_claim_id', $claim->id)->count());

        $nextCheck->refresh();
        $this->assertSame('available', $nextCheck->status);
        $this->assertNull($nextCheck->amount);
        $this->assertNull($nextCheck->beneficiary_name);
        $this->assertSame(2, Check::where('checkbook_id', $checkbook->id)->where('status', 'available')->count());
    }

    public function test_pay_accepts_matching_expected_check_number_and_issues_exactly_that_check(): void
    {
        Account::create(['code' => '1101', 'name' => 'البنك', 'type' => 'asset', 'is_active' => true]);
        Account::create(['code' => '5101', 'name' => 'المزايا التأمينية', 'type' => 'expense', 'is_active' => true]);

        $claim = BenefitClaim::create([
            'member_id' => $this->createMember()->id,
            'case_type' => 'retirement',
            'reason' => 'بلوغ سن التقاعد القانوني',
            'settlement_date' => '2026-09-05',
            'status' => 'approved',
            'calculated_amount' => 3000,
            'rule_version' => 'benefit_rules_2026_v1',
            'snapshot' => ['result' => ['final_benefit' => 3000]],
        ]);

        $bank = Bank::create([
            'name' => 'بنك اختبار مطابقة الرقم',
            'branch' => 'الفرع الرئيسي',
            'account_type' => 'جاري',
            'account_number' => 'ACC-EXP-002',
            'iban' => 'EG00EXP0000000000002',
            'current_balance' => 1000000,
        ]);

        $checkbook = Checkbook::create([
            'bank_id' => $bank->id,
            'bank_name' => $bank->name,
            'book_number' => 'BOOK-EXP-002',
            'start_check_number' => 'CHK-0201',
            'end_check_number' => 'CHK-0210',
            'total_checks' => 10,
            'status' => 'active',
        ]);

        Check::create([
            'bank_id' => $bank->id,
            'checkbook_id' => $checkbook->id,
            'check_number' => 'CHK-0201',
            'status' => 'available',
        ]);

        Check::create([
            'bank_id' => $bank->id,
            'checkbook_id' => $checkbook->id,
            'check_number' => 'CHK-0202',
            'status' => 'available',
        ]);

        // الرقم يصل من الشاشة دون البادئة النصية والأصفار البادئة
        $this->post(route('benefits.claims.pay', $claim), [
            'payment_method' => 'cheque',
            'checkbook_id' => $checkbook->id,
            'payment_date' => '2026-09-05',
            'expected_check_number' => '201',
        ])->assertRedirect();

        $this->assertDatabaseHas('benefit_claims', ['id' => $claim->id, 'status' => 'paid']);
        $this->assertDatabaseHas('benefit_vouchers', [
            'benefit_claim_id' => $claim->id,
            'cheque_number' => 'CHK-0201',
            'status' => 'paid',
        ]);
        $this->assertDatabaseHas('checks', [
            'checkbook_id' => $checkbook->id,
            'check_number' => 'CHK-0201',
            'status' => 'issued',
        ]);
        $this->assertSame('available', Check::where('checkbook_id', $checkbook->id)->where('check_number', 'CHK-0202')->value('status'));
    }

    public function test_approved_claim_cannot_be_rejected(): void
    {
        $claim = BenefitClaim::create([
            'member_id' => $this->createMember()->id,
            'case_type' => 'retirement',
            'reason' => 'بلوغ سن التقاعد القانوني',
            'settlement_date' => '2026-09-05',
            'status' => 'approved',
            'calculated_amount' => 1000,
            'rule_version' => 'benefit_rules_2026_v1',
            'snapshot' => ['result' => ['final_benefit' => 1000]],
        ]);

        $this->post(route('benefits.claims.reject', $claim), [
            'review_notes' => 'لا يمكن الرفض بعد الاعتماد',
        ])->assertSessionHasErrors('error');

        $this->assertDatabaseHas('benefit_claims', ['id' => $claim->id, 'status' => 'approved']);
    }

    public function test_member_info_endpoint_returns_employment_dates_and_loan_summary(): void
    {
        $member = $this->createMember();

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

        $response = $this->get(route('benefits.member_info', $member));

        $response->assertOk()
            ->assertJson([
                'id' => $member->id,
                'name' => $member->name,
                'hiring_date' => '2020-01-01',
                'join_date' => '2020-01-01',
                'has_active_loan' => true,
                'loan_summary' => [
                    'total_remaining_months' => 2,
                    'unpaid_principal' => 600,
                    'total_future_interest' => 60,
                    'delay_penalties' => 25,
                    'contractual_balance' => 685,
                ],
            ]);
    }

    public function test_benefit_calculate_and_claim_submission_with_loan_exempt_months(): void
    {
        $member = $this->createMember();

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

        // 1. حساب الميزة مع تحديد شهر إعفاء واحد من أصل شهرين
        $response = $this->post(route('benefits.process'), [
            'member_id' => $member->id,
            'reason' => 'بلوغ سن التقاعد القانوني',
            'settlement_date' => '2026-09-05',
            'loan_settlement_type' => 'custom_exemption',
            'loan_exempt_months' => 1,
        ]);

        $response->assertOk()
            ->assertSee('أشهر الإعفاء: <strong>1 شهراً</strong>', false)
            ->assertSee('الأشهر المسدد عنها الفائدة: <strong>1 شهراً</strong>', false)
            ->assertSee('فوائد معفاة: 30.00 ج.م')
            ->assertSee('فوائد محتسبة: 30.00 ج.م');

        // 2. إنشاء المطالبة المالية بناءً على خيار الإعفاء
        $claimResponse = $this->post(route('benefits.claims.store'), [
            'member_id' => $member->id,
            'reason' => 'بلوغ سن التقاعد القانوني',
            'settlement_date' => '2026-09-05',
            'loan_settlement_type' => 'custom_exemption',
            'loan_exempt_months' => 1,
        ]);

        $claim = BenefitClaim::firstOrFail();
        $claimResponse->assertRedirectToRoute('benefits.claims.show', $claim);

        $this->assertSame(1, $claim->snapshot['result']['loan_settlement']['exempt_months']);
        $this->assertSame(1, $claim->snapshot['result']['loan_settlement']['interest_paid_months']);
        $this->assertSame(30.0, (float) $claim->snapshot['result']['loan_settlement']['waived_interest']);
        $this->assertSame(30.0, (float) $claim->snapshot['result']['loan_settlement']['future_interest']);
        $this->assertSame(655.0, (float) $claim->snapshot['result']['loan_settlement']['deducted_amount']); // 600 + 30 + 25
    }

    public function test_benefit_claim_store_validates_calculation_parameters(): void
    {
        $member = $this->createMember();

        // 1. Invalid loan_settlement_type and out-of-range secondment_delay_interest_rate
        $response = $this->post(route('benefits.claims.store'), [
            'member_id' => $member->id,
            'reason' => 'بلوغ سن التقاعد القانوني',
            'settlement_date' => '2026-09-05',
            'loan_settlement_type' => 'bogus',
            'secondment_delay_interest_rate' => 99999,
        ]);

        $response->assertSessionHasErrors(['loan_settlement_type', 'secondment_delay_interest_rate']);

        // 2. Negative unpaid_secondment_contributions
        $responseNegative = $this->post(route('benefits.claims.store'), [
            'member_id' => $member->id,
            'reason' => 'بلوغ سن التقاعد القانوني',
            'settlement_date' => '2026-09-05',
            'unpaid_secondment_contributions' => -500,
        ]);

        $responseNegative->assertSessionHasErrors(['unpaid_secondment_contributions']);
    }

    public function test_benefit_calculate_validates_calculation_parameters(): void
    {
        $member = $this->createMember();

        // 1. Invalid loan_settlement_type and out-of-range secondment_delay_interest_rate
        $response = $this->post(route('benefits.process'), [
            'member_id' => $member->id,
            'reason' => 'بلوغ سن التقاعد القانوني',
            'settlement_date' => '2026-09-05',
            'loan_settlement_type' => 'bogus',
            'secondment_delay_interest_rate' => 99999,
        ]);

        $response->assertSessionHasErrors(['loan_settlement_type', 'secondment_delay_interest_rate']);

        // 2. Negative values
        $responseNegative = $this->post(route('benefits.process'), [
            'member_id' => $member->id,
            'reason' => 'بلوغ سن التقاعد القانوني',
            'settlement_date' => '2026-09-05',
            'secondment_delay_interest' => -100,
        ]);

        $responseNegative->assertSessionHasErrors(['secondment_delay_interest']);
    }

    public function test_claim_snapshot_freezes_salary_resolution_with_source_and_reference_date(): void
    {
        $member = $this->createMember();

        \App\Models\ActuarialStudy::create([
            'study_number' => 911,
            'study_name' => 'دراسة اختبار تجميد الأجر',
            'effective_from' => '2026-01-01',
            'actual_service_factor' => 1.5,
            'credited_service_factor' => 0.2,
            'salary_type' => 'functional',
            'reference_salary_date' => '2024-07-01',
            'annual_escalation_rate' => 3.0,
            'escalation_start_date' => '2026-06-01',
            'resignation_refund_type' => 'contributions_percentage',
            'resignation_refund_percentage' => 80,
            'is_active' => true,
            'status' => 'published',
        ]);

        $this->post(route('benefits.claims.store'), [
            'member_id' => $member->id,
            'reason' => 'بلوغ سن التقاعد القانوني',
            'settlement_date' => '2026-09-05',
        ])->assertRedirectToRoute('benefits.claims.show', BenefitClaim::firstOrFail());

        $claim = BenefitClaim::firstOrFail();
        $snapshot = $claim->snapshot;

        $this->assertArrayHasKey('salary_resolution', $snapshot);
        $resolution = $snapshot['salary_resolution'];

        $this->assertSame((int) $claim->actuarial_study_id, (int) $resolution['study_id']);
        $this->assertSame(911, (int) $resolution['study_number']);
        $this->assertSame('2024-07-01', $resolution['reference_date']);
        $this->assertNotEmpty($resolution['source']);
        $this->assertGreaterThan(0, (float) $resolution['salary']);
        $this->assertSame($resolution['source'], $snapshot['result']['salary_source']);
        $this->assertSame('2024/07/01', $snapshot['result']['salary_reference_date']);
    }

    public function test_claim_freezes_study_id_and_basis_for_exact_and_last_effective_selection(): void
    {
        $study13 = \App\Models\ActuarialStudy::create([
            'study_number' => 913,
            'study_name' => 'دراسة اختبار الفجوة 2024',
            'effective_from' => '2024-04-05',
            'effective_to' => '2025-07-29',
            'actual_service_factor' => 1.5,
            'credited_service_factor' => 0.2,
            'salary_type' => 'functional',
            'reference_salary_date' => '2024-07-01',
            'annual_escalation_rate' => 3.5,
            'escalation_start_date' => '2026-01-01',
            'resignation_refund_type' => 'contributions_percentage',
            'resignation_refund_percentage' => 80,
            'is_active' => true,
            'status' => 'published',
        ]);

        $study14 = \App\Models\ActuarialStudy::create([
            'study_number' => 914,
            'study_name' => 'دراسة اختبار 2026',
            'effective_from' => '2026-10-26',
            'actual_service_factor' => 1.5,
            'credited_service_factor' => 0.2,
            'salary_type' => 'functional',
            'reference_salary_date' => '2024-07-01',
            'annual_escalation_rate' => 3.0,
            'escalation_start_date' => '2026-06-01',
            'resignation_refund_type' => 'contributions_percentage',
            'resignation_refund_percentage' => 80,
            'is_active' => true,
            'status' => 'published',
        ]);

        // 1) تاريخ داخل الفجوة (2025-07-30 → 2026-10-25): آخر دراسة معتمدة #13
        $gapMember = $this->createMember();
        $this->post(route('benefits.claims.store'), [
            'member_id' => $gapMember->id,
            'reason' => 'بلوغ سن التقاعد القانوني',
            'settlement_date' => '2026-06-09',
        ])->assertRedirect();

        $gapClaim = BenefitClaim::where('member_id', $gapMember->id)->firstOrFail();
        $this->assertSame($study13->id, (int) $gapClaim->actuarial_study_id);
        $this->assertSame('last_effective', $gapClaim->snapshot['study_basis']);
        $this->assertSame($study13->id, (int) $gapClaim->snapshot['actuarial_study_id']);
        $this->assertSame($study13->id, (int) $gapClaim->snapshot['salary_resolution']['study_id']);
        $this->assertSame('last_effective', $gapClaim->snapshot['salary_resolution']['study_basis']);

        // P0-2c: شاشة المطالبة تعرض الدراسة المطبقة وتنبيه «آخر دراسة معتمدة»
        $this->get(route('benefits.claims.show', $gapClaim))
            ->assertOk()
            ->assertSee('آخر دراسة معتمدة')
            ->assertSee('دراسة رقم (913)');

        // P0-2d: سطر تدقيق صريح عند التطبيق الاحتياطي
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'benefits.claims.study_fallback',
            'auditable_id' => $gapClaim->id,
        ]);

        // 2) تاريخ تغطيه الدراسة #14: اختيار مطابق
        $exactMember = $this->createMember();
        $this->post(route('benefits.claims.store'), [
            'member_id' => $exactMember->id,
            'reason' => 'بلوغ سن التقاعد القانوني',
            'settlement_date' => '2026-11-01',
        ])->assertRedirect();

        $exactClaim = BenefitClaim::where('member_id', $exactMember->id)->firstOrFail();
        $this->assertSame($study14->id, (int) $exactClaim->actuarial_study_id);
        $this->assertSame('exact', $exactClaim->snapshot['study_basis']);

        $this->get(route('benefits.claims.show', $exactClaim))
            ->assertOk()
            ->assertSee('تغطية مطابقة')
            ->assertSee('دراسة رقم (914)');

        // لا سطر «تطبيق احتياطي» عند وجود دراسة مطابقة
        $this->assertDatabaseMissing('audit_logs', [
            'action' => 'benefits.claims.study_fallback',
            'auditable_id' => $exactClaim->id,
        ]);
    }

    public function test_member_info_exposes_retirement_date_and_create_page_wires_settlement_autofill(): void
    {
        $member = $this->createMember();
        $member->update(['retirement_date' => '2026-03-15']);

        // P0-3a: نقطة JSON تُرجع تاريخ التقاعد القانوني
        $this->get(route('benefits.member_info', $member))
            ->assertOk()
            ->assertJsonPath('id', $member->id)
            ->assertJsonPath('retirement_date', '2026-03-15');

        // صفحة الإنشاء تحمل ربط التعبئة التلقائية ونص التلميح
        $this->get(route('benefits.claims.create'))
            ->assertOk()
            ->assertSee('benefits/member-info')
            ->assertSee('settlement_autofill_hint')
            ->assertSee('يُملأ التاريخ تلقائياً');
    }

    public function test_retirement_claim_with_settlement_far_from_retirement_date_is_created_with_warning_only(): void
    {
        $member = $this->createMember();
        $member->update(['retirement_date' => '2026-01-15']);

        $this->post(route('benefits.claims.store'), [
            'member_id' => $member->id,
            'reason' => 'بلوغ سن التقاعد القانوني',
            'settlement_date' => '2026-06-09',
        ])->assertRedirect()->assertSessionHas('warning');

        $claim = BenefitClaim::where('member_id', $member->id)->firstOrFail();

        // لم تُمنع المطالبة، لكن التحذير محفوظ في اللقطة وظاهر في الشاشة
        $this->assertSame('submitted', $claim->status);
        $warning = $claim->snapshot['settlement_date_warning'];
        $this->assertNotEmpty($warning);
        $this->assertStringContainsString('يختلف عن تاريخ التقاعد القانوني', $warning);

        $this->get(route('benefits.claims.show', $claim))
            ->assertOk()
            ->assertSee('يختلف عن تاريخ التقاعد القانوني');
    }

    public function test_retirement_claim_within_thirty_days_has_no_settlement_warning(): void
    {
        $member = $this->createMember();
        $member->update(['retirement_date' => '2026-01-15']);

        $this->post(route('benefits.claims.store'), [
            'member_id' => $member->id,
            'reason' => 'بلوغ سن التقاعد القانوني',
            'settlement_date' => '2026-02-10',
        ])->assertRedirect()->assertSessionMissing('warning');

        $claim = BenefitClaim::where('member_id', $member->id)->firstOrFail();
        $this->assertNull($claim->snapshot['settlement_date_warning']);
    }

    public function test_users_without_approve_or_pay_permissions_see_disabled_actions_instead_of_silent_403(): void
    {
        $member = $this->createMember();

        $this->post(route('benefits.claims.store'), [
            'member_id' => $member->id,
            'reason' => 'بلوغ سن التقاعد القانوني',
            'settlement_date' => '2026-09-05',
        ])->assertRedirect();

        $claim = BenefitClaim::where('member_id', $member->id)->firstOrFail();

        // مستخدم يملك صلاحية العرض فقط (لا اعتماد ولا صرف)
        $role = Role::firstOrCreate(['name' => 'benefit_viewer'], ['display_name' => 'Benefit Viewer']);
        $viewPerm = Permission::firstOrCreate(['name' => 'benefits.view'], ['display_name' => 'benefits.view']);
        $role->permissions()->sync([$viewPerm->id]);

        $viewer = User::factory()->create();
        $viewer->roles()->attach($role->id);
        $this->actingAs($viewer);

        // حالة «قيد المراجعة»: زر الاعتماد معطّل بتلميح بدل 403 صامت
        $this->get(route('benefits.claims.show', $claim))
            ->assertOk()
            ->assertSee('الاعتماد غير متاح (صلاحية مفقودة)')
            ->assertDontSee('اعتماد المطالبة رسمياً')
            ->assertDontSee(route('benefits.claims.approve', $claim->id));

        // الحماية الخادمية تبقى قائمة
        $this->post(route('benefits.claims.approve', $claim->id))->assertForbidden();

        // حالة «معتمدة»: زر الصرف معطّل بتلميح بدل 403 صامت
        $claim->update(['status' => 'approved']);

        $this->get(route('benefits.claims.show', $claim->fresh()))
            ->assertOk()
            ->assertSee('الصرف غير متاح (صلاحية مفقودة)')
            ->assertDontSee('اعتماد وإصدار الشيكات وإثبات القيد')
            ->assertSee('onsubmit="return false;"', false);
    }

    public function test_approve_state_error_is_shown_as_form_error_instead_of_422_page(): void
    {
        $member = $this->createMember();
        $claim = BenefitClaim::create([
            'member_id' => $member->id,
            'case_type' => 'retirement',
            'reason' => 'بلوغ سن التقاعد',
            'settlement_date' => '2026-09-05',
            'status' => 'approved',
            'calculated_amount' => 1000,
            'rule_version' => 'benefit_rules_2026_v1',
            'snapshot' => ['result' => ['final_benefit' => 1000]],
        ]);

        $response = $this->from(route('benefits.claims.show', $claim))
            ->post(route('benefits.claims.approve', $claim));

        // P0-4b: خطأ قاعدة العمل يعود إلى النموذج برسالة، لا صفحة 422
        $response->assertRedirect(route('benefits.claims.show', $claim));
        $response->assertSessionHasErrors(['error' => 'لا يمكن اعتماد المطالبة في حالتها الحالية.']);
    }

    public function test_pay_state_error_is_shown_as_form_error_instead_of_422_page(): void
    {
        $member = $this->createMember();
        $claim = BenefitClaim::create([
            'member_id' => $member->id,
            'case_type' => 'retirement',
            'reason' => 'بلوغ سن التقاعد',
            'settlement_date' => '2026-09-05',
            'status' => 'submitted',
            'calculated_amount' => 1000,
            'rule_version' => 'benefit_rules_2026_v1',
            'snapshot' => ['result' => ['final_benefit' => 1000]],
        ]);

        $response = $this->from(route('benefits.claims.show', $claim))
            ->post(route('benefits.claims.pay', $claim), [
                'payment_method' => 'bank_transfer',
                'payment_date' => '2026-09-06',
            ]);

        // P0-4b: محاولة صرف مطالبة غير معتمدة تظهر كخطأ في النموذج
        $response->assertRedirect(route('benefits.claims.show', $claim));
        $response->assertSessionHasErrors(['error' => 'لا يمكن صرف مطالبة غير معتمدة.']);
        $this->assertSame('submitted', $claim->fresh()->status);
    }

    public function test_committee_required_claim_without_committee_data_is_rejected_with_validation_errors(): void
    {
        $claim = $this->createCommitteeClaim();

        $response = $this->from(route('benefits.claims.show', $claim))
            ->post(route('benefits.claims.approve', $claim));

        $response->assertRedirect(route('benefits.claims.show', $claim));
        $response->assertSessionHasErrors(['committee_decision', 'committee_reference', 'committee_date']);
        $this->assertSame('submitted', $claim->fresh()->status);
        $this->assertNull($claim->fresh()->snapshot['committee'] ?? null);
    }

    public function test_show_page_renders_committee_modal_for_committee_required_claims(): void
    {
        $claim = $this->createCommitteeClaim();

        $this->get(route('benefits.claims.show', $claim))
            ->assertOk()
            ->assertSee('committeeApproveModal')
            ->assertSee('اعتماد اللجنة والمطالبة')
            ->assertSee('رقم محضر / قرار اللجنة')
            ->assertSee('تاريخ صدور القرار / انعقاد اللجنة')
            ->assertSee('موافقة اللجنة على صرف الميزة');
    }

    public function test_committee_decision_is_saved_in_snapshot_and_written_to_audit_log(): void
    {
        $claim = $this->createCommitteeClaim();

        $response = $this->from(route('benefits.claims.show', $claim))
            ->post(route('benefits.claims.approve', $claim), [
                'committee_decision' => 'approved',
                'committee_reference' => '2026/45',
                'committee_date' => '2026-10-01',
                'committee_notes' => 'موافقة بالإجماع على صرف الميزة.',
                'confirm_resources_verified' => true,
            ]);

        $response->assertRedirect(route('benefits.claims.show', $claim));

        $claim->refresh();
        $this->assertSame('approved', $claim->status);
        $committee = $claim->snapshot['committee'];
        $this->assertSame('approved', $committee['decision']);
        $this->assertSame('2026/45', $committee['reference']);
        $this->assertSame('2026-10-01', $committee['date']);
        $this->assertSame('موافقة بالإجماع على صرف الميزة.', $committee['notes']);
        $this->assertSame(auth()->id(), $committee['recorded_by']);

        // الأثر الرقابي على قرار اللجنة
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'benefits.claims.committee_decision',
            'auditable_id' => $claim->id,
            'auditable_type' => BenefitClaim::class,
        ]);

        // القرار ظاهر في شاشة المطالبة
        $this->get(route('benefits.claims.show', $claim))
            ->assertOk()
            ->assertSee('قرار اللجنة / مجلس الإدارة')
            ->assertSee('2026/45')
            ->assertSee('2026-10-01');
    }

    public function test_committee_rejection_decision_does_not_approve_the_claim(): void
    {
        $claim = $this->createCommitteeClaim();

        $response = $this->from(route('benefits.claims.show', $claim))
            ->post(route('benefits.claims.approve', $claim), [
                'committee_decision' => 'rejected',
                'committee_reference' => '2026/46',
                'committee_date' => '2026-10-02',
            ]);

        $response->assertRedirect(route('benefits.claims.show', $claim));
        $response->assertSessionHasErrors(['error' => 'قرار اللجنة بالرفض لا يسمح باعتماد الصرف. استخدم زر «رفض المطالبة» لتسجيل الرفض رسمياً مع سببه.']);

        $claim->refresh();
        $this->assertSame('submitted', $claim->status);
        $this->assertNull($claim->snapshot['committee'] ?? null);

        $this->assertDatabaseMissing('audit_logs', [
            'action' => 'benefits.claims.committee_decision',
            'auditable_id' => $claim->id,
        ]);
    }

    private function createCommitteeClaim(): BenefitClaim
    {
        BenefitType::firstOrCreate(
            ['code' => 'PARTIAL_DISABILITY'],
            [
                'name' => 'العجز الجزئي المستديم',
                'calculation_method' => 'HALF_OR_EXIT_AGE',
                'effective_from' => '2026-01-01',
                'requires_committee_approval' => true,
                'is_active' => true,
            ]
        );

        $member = $this->createMember();

        return BenefitClaim::create([
            'member_id' => $member->id,
            'case_type' => 'PARTIAL_DISABILITY',
            'reason' => 'عجز جزئي مستديم',
            'settlement_date' => '2026-10-01',
            'status' => 'submitted',
            'created_by' => null,
            'calculated_amount' => 1000,
            'rule_version' => 'benefit_rules_2026_v1',
            'snapshot' => ['result' => ['final_benefit' => 1000]],
        ]);
    }

    public function test_approve_with_active_article_5_waiver_skips_check_and_freezes_snapshot_with_audit(): void
    {
        $member = $this->createMemberWithoutSubscriptions();
        $claim = $this->createSubmittedClaimFor($member);

        $until = now()->addDays(14)->toDateString();
        $this->activateResourcesWaiver($until);

        // لافتة تحذير قبل الاعتماد
        $this->get(route('benefits.claims.show', $claim))
            ->assertOk()
            ->assertSee('فحص المادة 5 معطَّل مؤقتاً');

        $this->post(route('benefits.claims.approve', $claim))->assertRedirect();

        $claim->refresh();
        $this->assertSame('approved', $claim->status);

        $record = $claim->snapshot['resources_check'];
        $this->assertTrue($record['skipped']);
        $this->assertSame('min_annual_resources_enforcement_disabled', $record['reason']);
        $this->assertSame($until, $record['enforcement_until']);
        $this->assertSame(5500000.0, (float) $record['min_annual_resources']);
        $this->assertSame(auth()->id(), $record['waived_by']);

        // سطر تدقيق لكل اعتماد بدون فحص
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'benefits.claims.resources_check_waived',
            'auditable_type' => BenefitClaim::class,
            'auditable_id' => $claim->id,
        ]);

        // لافتة دائمة بعد الاعتماد
        $this->get(route('benefits.claims.show', $claim))
            ->assertOk()
            ->assertSee('تم اعتماد هذه المطالبة دون فحص شرط الحد الأدنى');
    }

    public function test_expired_article_5_waiver_does_not_bypass_the_minimum_resources_check(): void
    {
        $member = $this->createMemberWithoutSubscriptions();
        $claim = $this->createSubmittedClaimFor($member);

        $this->activateResourcesWaiver(now()->subDay()->toDateString());

        $response = $this->from(route('benefits.claims.show', $claim))
            ->post(route('benefits.claims.approve', $claim));

        $response->assertRedirect(route('benefits.claims.show', $claim));
        $response->assertSessionHasErrors('error');

        $claim->refresh();
        $this->assertSame('submitted', $claim->status);
        $this->assertArrayNotHasKey('resources_check', $claim->snapshot ?? []);
        $this->assertDatabaseMissing('audit_logs', [
            'action' => 'benefits.claims.resources_check_waived',
            'auditable_id' => $claim->id,
        ]);
    }

    private function createMemberWithoutSubscriptions(): Member
    {
        return Member::create([
            'national_id' => (string) random_int(29001010000000, 29001019999999),
            'name' => 'عضو بدون اشتراكات',
            'join_date' => '2020-01-01',
            'hiring_date' => '2020-01-01',
            'birth_date' => '1960-01-01',
            'basic_salary' => 10000,
        ]);
    }

    private function createSubmittedClaimFor(Member $member): BenefitClaim
    {
        return BenefitClaim::create([
            'member_id' => $member->id,
            'case_type' => 'retirement',
            'reason' => 'بلوغ سن التقاعد',
            'settlement_date' => '2026-09-05',
            'status' => 'submitted',
            'created_by' => null,
            'calculated_amount' => 5000,
            'rule_version' => 'benefit_rules_2026_v1',
            'review_notes' => null,
            'snapshot' => ['result' => ['final_benefit' => 5000]],
        ]);
    }

    private function activateResourcesWaiver(string $until): void
    {
        app(\App\Services\FundConfigService::class)->updateRules([
            'enforce_min_annual_resources' => false,
            'min_resources_enforcement_until' => $until,
        ], [
            'effective_from' => now()->toDateString(),
            'legal_reference' => 'قرار اختبار تعطيل المادة 5',
            'reason' => 'تعطيل مؤقت لفحص المادة 5 لأغراض الاختبار',
        ]);

        \App\Services\FundConfigService::clearCache();
    }

    private function createMember(): Member
    {
        $member = Member::create([
            'national_id' => (string) random_int(29001010000000, 29001019999999),
            'name' => 'عضو مطالبة',
            'join_date' => '2020-01-01',
            'hiring_date' => '2020-01-01',
            'birth_date' => '1960-01-01',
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

        return $member;
    }

    /**
     * BC-01: تسوية وإغلاق قروض والتزامات العضو عند الصرف الفعلي (pay) وليس عند مجرد الاعتماد (approve)
     */
    public function test_bc01_loans_and_leaves_are_settled_at_pay_not_at_approve(): void
    {
        $member = $this->createMember();

        // 1. إنشاء قرض نشط مع أقساط معلقة
        $loan = \App\Models\Loan::create([
            'member_id' => $member->id,
            'total_paid_subscriptions' => 10000,
            'allowed_loan_amount' => 7500,
            'requested_loan_amount' => 6000,
            'interest_rate' => 12.5,
            'duration_months' => 2,
            'total_amount_with_interest' => 6600,
            'monthly_installment' => 3300,
            'first_installment' => 3300,
            'loan_date' => '2026-07-04',
            'status' => 'active',
        ]);

        $installment = \App\Models\LoanInstallment::create([
            'loan_id' => $loan->id,
            'member_id' => $member->id,
            'installment_number' => 1,
            'principal_amount' => 3000,
            'interest_amount' => 300,
            'due_date' => '2026-08-04',
            'status' => 'pending',
        ]);

        // 2. إنشاء إجازة غير مسددة
        $leave = \App\Models\MemberUnpaidLeave::create([
            'member_id' => $member->id,
            'request_number' => 'LV-BC01-99',
            'leave_type' => 'إجازة خاصة',
            'start_date' => '2025-01-01',
            'end_date' => '2025-03-31',
            'months_count' => 3,
            'basic_salary' => 10000,
            'contribution_percentage' => 10.0,
            'monthly_subscription_amount' => 1000,
            'total_required_amount' => 3000,
            'paid_amount' => 0,
            'remaining_amount' => 3000,
            'payment_status' => 'unpaid',
        ]);

        // 3. إنشاء مطالبة
        $claim = BenefitClaim::create([
            'member_id' => $member->id,
            'case_type' => 'retirement',
            'reason' => 'بلوغ سن التقاعد',
            'settlement_date' => '2026-09-05',
            'status' => 'submitted',
            'calculated_amount' => 50000.00,
            'rule_version' => 'benefit_rules_2026_v1',
            'snapshot' => [
                'result' => [
                    'final_benefit' => 60000.00,
                    'loan_deductions' => 10000.00,
                    'net_benefit' => 50000.00,
                ],
            ],
        ]);

        // 4. اعتماد المطالبة
        $approver = $this->createSuperAdmin();
        $this->actingAs($approver);

        $resApprove = $this->post(route('benefits.claims.approve', $claim));
        $resApprove->assertRedirect();

        $claim->refresh();
        $loan->refresh();
        $installment->refresh();
        $leave->refresh();

        $this->assertSame('approved', $claim->status);
        // عند الاعتماد فقط: يجب أن يظل القرض والأقساط والإجازة بحالتها دون تسوية مبكرة
        $this->assertSame('active', $loan->status, 'لا يجوز إغلاق القرض عند مجرد الاعتماد قبل الصرف الفعلي');
        $this->assertSame('pending', $installment->status, 'لا يجوز سداد الأقساط عند الاعتماد');
        $this->assertSame('unpaid', $leave->payment_status, 'لا يجوز تسوية الإجازة عند الاعتماد');

        // 5. الآن نقوم بالصرف الفعلي
        \App\Models\Account::firstOrCreate(['code' => '1101'], ['name' => 'البنك', 'type' => 'asset', 'is_active' => true]);
        \App\Models\Account::firstOrCreate(['code' => '1103'], ['name' => 'سلف وقروض الأعضاء', 'type' => 'asset', 'is_active' => true]);
        \App\Models\Account::firstOrCreate(['code' => '5101'], ['name' => 'المزايا التأمينية', 'type' => 'expense', 'is_active' => true]);

        $bank = \App\Models\Bank::firstOrCreate(
            ['account_number' => 'ACC-BC01'],
            ['name' => 'بنك مصر', 'branch' => 'الرئيسي', 'account_type' => 'جاري', 'iban' => 'EG999', 'current_balance' => 5000000]
        );

        $checkbook = \App\Models\Checkbook::firstOrCreate(
            ['book_number' => 'BK-BC01'],
            ['bank_id' => $bank->id, 'bank_name' => $bank->name, 'start_check_number' => '5001', 'end_check_number' => '5050', 'total_checks' => 50, 'status' => 'active']
        );

        \App\Models\Check::firstOrCreate(
            ['check_number' => '5001'],
            ['bank_id' => $bank->id, 'checkbook_id' => $checkbook->id, 'status' => 'available']
        );

        $resPay = $this->post(route('benefits.claims.pay', $claim), [
            'payment_method' => 'cheque',
            'checkbook_id' => $checkbook->id,
            'payment_date' => '2026-09-05',
        ]);
        $resPay->assertRedirect();

        $claim->refresh();
        $loan->refresh();
        $installment->refresh();
        $leave->refresh();

        // عند الصرف الفعلي: تمت التسوية وإغلاق القرض والأقساط والإجازة
        $this->assertSame('paid', $claim->status);
        $this->assertSame('completed', $loan->status);
        $this->assertSame('paid', $installment->status);
        $this->assertSame('paid', $leave->payment_status);
        $this->assertEquals(0, $leave->remaining_amount);
    }

    /**
     * منع تكرار مطالبات المزايا التأمينية لنفس العضو وحظر الازدواج المالي
     */
    public function test_duplicate_benefit_claim_for_same_member_is_strictly_rejected(): void
    {
        $member = $this->createMember();

        // 1. المطالبة الأولى تنجح
        $response1 = $this->post(route('benefits.claims.store'), [
            'member_id' => $member->id,
            'reason' => 'بلوغ سن التقاعد القانوني',
            'settlement_date' => '2026-09-05',
        ]);
        $response1->assertRedirect();
        $this->assertSame(1, BenefitClaim::where('member_id', $member->id)->count());

        // 2. محاولة إنشاء مطالبة ثانية لنفس العضو ترفض وتُعيد خطأ
        $response2 = $this->post(route('benefits.claims.store'), [
            'member_id' => $member->id,
            'reason' => 'بلوغ سن التقاعد القانوني',
            'settlement_date' => '2026-09-05',
        ]);
        $response2->assertSessionHasErrors(['member_id']);
        $this->assertSame(1, BenefitClaim::where('member_id', $member->id)->count());
    }

    /**
     * إتاحة حذف المطالبة المكررة أو المسودة قبل اعتمادها وصرفها
     */
    public function test_draft_submitted_claim_can_be_deleted(): void
    {
        $member = $this->createMember();

        $this->post(route('benefits.claims.store'), [
            'member_id' => $member->id,
            'reason' => 'بلوغ سن التقاعد القانوني',
            'settlement_date' => '2026-09-05',
        ]);

        $claim = BenefitClaim::where('member_id', $member->id)->firstOrFail();
        $this->assertSame('submitted', $claim->status);

        $resDelete = $this->delete(route('benefits.claims.destroy', $claim));
        $resDelete->assertRedirect(route('benefits.claims.index'));
        $this->assertDatabaseMissing('benefit_claims', ['id' => $claim->id]);
    }

    /**
     * حظر حذف المطالبة بعد اعتمادها
     */
    public function test_approved_claim_cannot_be_deleted(): void
    {
        $member = $this->createMember();

        $this->post(route('benefits.claims.store'), [
            'member_id' => $member->id,
            'reason' => 'بلوغ سن التقاعد القانوني',
            'settlement_date' => '2026-09-05',
        ]);

        $claim = BenefitClaim::where('member_id', $member->id)->firstOrFail();
        $approver = $this->createSuperAdmin();
        $this->actingAs($approver);
        $this->post(route('benefits.claims.approve', $claim));
        $claim->refresh();
        $this->assertSame('approved', $claim->status);

        $resDelete = $this->delete(route('benefits.claims.destroy', $claim));
        $resDelete->assertSessionHasErrors(['error']);
        $this->assertDatabaseHas('benefit_claims', ['id' => $claim->id]);
    }

    /**
     * إلغاء اعتماد المطالبة بنجاح وإعادتها لقيد المراجعة ثم إمكانية حذفها قبل الصرف
     */
    public function test_approved_claim_can_be_unapproved_and_then_deleted(): void
    {
        $member = $this->createMember();

        $this->post(route('benefits.claims.store'), [
            'member_id' => $member->id,
            'reason' => 'بلوغ سن التقاعد القانوني',
            'settlement_date' => '2026-09-05',
        ]);

        $claim = BenefitClaim::where('member_id', $member->id)->firstOrFail();
        $approver = $this->createSuperAdmin();
        $this->actingAs($approver);
        $this->post(route('benefits.claims.approve', $claim));
        $claim->refresh();
        $this->assertSame('approved', $claim->status);

        // إلغاء الاعتماد
        $resUnapprove = $this->post(route('benefits.claims.unapprove', $claim));
        $resUnapprove->assertRedirect(route('benefits.claims.show', $claim));
        $claim->refresh();
        $this->assertSame('submitted', $claim->status);
        $this->assertNull($claim->approved_by);
        $this->assertNull($claim->approved_at);

        // بعد إلغاء الاعتماد تصبح المطالبة قابلة للحذف
        $resDelete = $this->delete(route('benefits.claims.destroy', $claim));
        $resDelete->assertRedirect(route('benefits.claims.index'));
        $this->assertDatabaseMissing('benefit_claims', ['id' => $claim->id]);
    }

    /**
     * اختبار إنشاء مطالبة مع استقطاعات يدوية وقروض افتراضية والتحقق من توازن القيد المركب عند الصرف
     */
    public function test_claim_with_manual_deductions_and_loan_deductions_calculates_and_pays_balanced_compound_journal(): void
    {
        $member = $this->createMember();
        Account::firstOrCreate(['code' => '1101'], ['name' => 'البنك', 'type' => 'asset', 'is_active' => true]);
        Account::firstOrCreate(['code' => '5101'], ['name' => 'المزايا التأمينية', 'type' => 'expense', 'is_active' => true]);
        Account::firstOrCreate(['code' => '1103'], ['name' => 'سلف وقروض الأعضاء', 'type' => 'asset', 'is_active' => true]);
        Account::firstOrCreate(['code' => '4104'], ['name' => 'أتعاب وعوائد السلف والقروض', 'type' => 'revenue', 'is_active' => true]);

        $bank = Bank::create([
            'name' => 'بنك مصر',
            'branch' => 'الفرع الرئيسي',
            'account_type' => 'جاري',
            'account_number' => '123456789',
            'iban' => 'EG001002003004',
            'current_balance' => 5000000,
        ]);
        $checkbook = Checkbook::create([
            'bank_id' => $bank->id,
            'bank_name' => $bank->name,
            'book_number' => 'BK-TEST-DED',
            'start_check_number' => '1001',
            'end_check_number' => '1010',
            'total_checks' => 10,
            'status' => 'active',
        ]);
        Check::create([
            'check_number' => '1001',
            'bank_id' => $bank->id,
            'checkbook_id' => $checkbook->id,
            'amount' => 0,
            'status' => 'available',
        ]);

        $response = $this->post(route('benefits.claims.store'), [
            'member_id' => $member->id,
            'reason' => 'بلوغ سن التقاعد القانوني',
            'settlement_date' => '2026-09-05',
            'loan_settlement_type' => 'manual',
            'manual_loan_deduction' => 2000.00,
            'custom_deductions' => [
                ['name' => 'مصاريف إدارية', 'amount' => 500.00, 'notes' => 'أتعاب إدارية للصرف'],
                ['name' => 'دمغات نقابة', 'amount' => 150.00, 'notes' => 'دمغات رسمية'],
            ],
        ]);

        $claim = BenefitClaim::where('member_id', $member->id)->firstOrFail();
        $response->assertRedirectToRoute('benefits.claims.show', $claim);

        $res = $claim->snapshot['result'];
        $finalBenefit = (float) $res['final_benefit'];
        $this->assertEquals(2000.00, (float) $res['loan_deductions']);
        $this->assertEquals(650.00, (float) $res['manual_deductions_total']);
        $this->assertEquals(2650.00, (float) $res['total_deductions']);
        $this->assertEquals(round($finalBenefit - 2650.00, 2), (float) $claim->calculated_amount);

        // اعتماد المطالبة
        $approver = $this->createSuperAdmin();
        $this->actingAs($approver);
        $this->post(route('benefits.claims.approve', $claim));
        $claim->refresh();
        $this->assertSame('approved', $claim->status);

        // صرف المطالبة
        $payer = $this->createSuperAdmin();
        $this->actingAs($payer);
        $resPay = $this->post(route('benefits.claims.pay', $claim), [
            'payment_method' => 'cheque',
            'checkbook_id' => $checkbook->id,
            'payment_date' => '2026-09-10',
            'notes' => 'صرف مع استقطاعات يدوية وقرض',
        ]);

        $resPay->assertRedirect();
        $claim->refresh();
        $this->assertSame('paid', $claim->status);

        // التحقق من توازن القيد المحاسبي المركب
        $voucher = Voucher::where('benefit_claim_id', $claim->id)->firstOrFail();
        $entry = $claim->journalEntry ?? \App\Models\JournalEntry::where('reference_type', BenefitClaim::class)->where('reference_id', $claim->id)->firstOrFail();

        $lines = $entry->lines;
        $totalDebit = (float) $lines->sum('debit');
        $totalCredit = (float) $lines->sum('credit');

        $this->assertEquals($totalDebit, $totalCredit, 'القيد المحاسبي يجب أن يكون متوازناً تماماً');
        $this->assertEquals($finalBenefit, $totalDebit, 'الطرف المدين يجب أن يمثل إجمالي مصروف الميزة قبل الاستقطاعات (حظر المقاصة)');

        // التحقق من أطراف القيد الدائنة
        $loanLine = $lines->where('credit', 2000.00)->first();
        $this->assertNotNull($loanLine, 'يجب وجود سطر دائن لتسوية القرض بمبلغ 2000');

        $adminFeesLine = $lines->where('credit', 500.00)->first();
        $this->assertNotNull($adminFeesLine, 'يجب وجود سطر دائن للمصاريف الإدارية بمبلغ 500');

        $stampsLine = $lines->where('credit', 150.00)->first();
        $this->assertNotNull($stampsLine, 'يجب وجود سطر دائن للدمغات بمبلغ 150');

        $bankLine = $lines->where('credit', (float) $claim->calculated_amount)->first();
        $this->assertNotNull($bankLine, 'يجب وجود سطر دائن للبنك بصافي المنصرف بالشيك');
    }

    public function test_claim_dossier_renders_all_three_parts_with_voucher_and_journal_entry(): void
    {
        $admin = $this->createSuperAdmin();
        $this->actingAs($admin);

        $member = $this->createMember(['name' => 'عضو اختبار الحزمة']);
        $claim = BenefitClaim::create([
            'member_id' => $member->id,
            'case_type' => 'retirement',
            'reason' => 'بلوغ سن التقاعد القانوني',
            'settlement_date' => '2026-09-05',
            'status' => 'paid',
            'calculated_amount' => 150000,
            'rule_version' => 'قرار 548 لسنة 1994',
            'snapshot' => [
                'data' => ['basic_salary' => 3500],
                'result' => [
                    'final_benefit' => 160000,
                    'gross_benefit' => 160000,
                    'total_deductions' => 10000,
                    'net_benefit' => 150000,
                    'loan_deductions' => 10000,
                ],
            ],
        ]);

        $response = $this->get(route('benefits.claims.dossier', $claim));
        $response->assertOk();
        $response->assertSee('الحزمة المالية والمستندية الشاملة للمطالبة');
        $response->assertSee('مستند رقم (1 من 3)');
        $response->assertSee('مستند رقم (2 من 3)');
        $response->assertSee('مستند رقم (3 من 3)');
        $response->assertSee('مذكرة تفصيل استحقاق الميزة التأمينية والديون المخصومة');
        $response->assertSee('سند صرف شيكات الميزة التأمينية');
        $response->assertSee('إشعار قيد اليومية العامة المزدوج المعتمد');
        $response->assertSee($member->name);
    }

    public function test_benefit_claim_five_stage_workflow_reflects_issued_handed_over_cashed_and_direct_transfer(): void
    {
        Account::firstOrCreate(['code' => '1101'], ['name' => 'البنك الأهلي', 'type' => 'asset', 'is_active' => true]);
        Account::firstOrCreate(['code' => '5101'], ['name' => 'مصروفات المزايا التأمينية', 'type' => 'expense', 'is_active' => true]);

        $bank = Bank::create([
            'name' => 'البنك الأهلي المصري',
            'branch' => 'الرئيسي',
            'account_type' => 'جاري',
            'account_number' => '111222333',
            'iban' => 'EG12345678901234567890111222',
            'is_active' => true,
        ]);

        $checkbook = Checkbook::create([
            'bank_id' => $bank->id,
            'bank_name' => $bank->name,
            'book_number' => 'BK-5STG-01',
            'start_check_number' => '8001',
            'end_check_number' => '8005',
            'total_checks' => 5,
            'remaining_checks' => 5,
            'status' => 'active',
        ]);

        for ($i = 8001; $i <= 8005; $i++) {
            Check::create([
                'bank_id' => $bank->id,
                'checkbook_id' => $checkbook->id,
                'check_number' => (string) $i,
                'status' => 'available',
            ]);
        }

        $member = $this->createMember();

        // 1. إنشاء المطالبة (المرحلة 1 مكتملة، المرحلة 2 بانتظار الاعتماد)
        $claim = BenefitClaim::create([
            'member_id' => $member->id,
            'case_type' => 'retirement',
            'reason' => 'بلوغ سن التقاعد',
            'settlement_date' => '2026-09-05',
            'status' => 'submitted',
            'calculated_amount' => 10000.00,
            'rule_version' => 'benefit_rules_2026_v1',
            'snapshot' => ['result' => ['final_benefit' => 10000.00]],
        ]);

        $this->get(route('benefits.claims.show', $claim))
            ->assertOk()
            ->assertSee('المراحل الخمس المتتالية')
            ->assertSee('إنشاء المطالبة')
            ->assertSee('الاعتماد')
            ->assertSee('إصدار الشيك')
            ->assertSee('تسليم الشيك')
            ->assertSee('صرف الشيك')
            ->assertSee('2. بانتظار الاعتماد المالي');

        // 2. الاعتماد -> جاهزة لإصدار الشيك (المرحلة 3)
        $claim->update(['status' => 'approved', 'approved_by' => auth()->id(), 'approved_at' => now()]);

        $this->get(route('benefits.claims.show', $claim))
            ->assertOk()
            ->assertSee('3. إصدار الشيك وإثبات الاستحقاق')
            ->assertSee('إصدار الشيك الآن');

        // 3. إصدار الشيك -> يصبح بالخزينة بانتظار التسليم (المرحلة 4 نشطة، ولا يُعرض "تم تحرير وصرف الشيك" إطلاقاً)
        $this->post(route('benefits.claims.pay', $claim->id), [
            'payment_method' => 'cheque',
            'checkbook_id' => $checkbook->id,
            'check_mode' => 'single',
            'single_beneficiary_name' => $member->name,
            'single_national_id' => $member->national_id,
            'payment_date' => '2026-09-10',
        ])->assertRedirect();

        $claim->refresh();
        $issuedCheck = $claim->checks()->firstOrFail();
        $this->assertSame('issued', $issuedCheck->status);
        $this->assertSame('تم إصدار الشيك (بالخزينة)', $claim->status_name);

        $this->get(route('benefits.claims.show', $claim))
            ->assertOk()
            ->assertSee('تم تحرير وإصدار الشيك')
            ->assertSee('تم إصدار الشيك (بالخزينة)')
            ->assertSee('تسجيل تسليم الشيك')
            ->assertDontSee('تم تحرير وصرف الشيك')
            ->assertDontSee('مصروفة بالكامل');

        $this->get(route('benefits.claims.index'))
            ->assertOk()
            ->assertSee('تم إصدار الشيك (بالخزينة)');

        $this->get(route('benefits.claims.dossier', $claim))
            ->assertOk()
            ->assertSee('تم إصدار الشيك (بالخزينة)')
            ->assertDontSee('تم تحرير وصرف الشيك');

        // 4. تسليم الشيك للمستفيد -> المرحلة 5 نشطة بانتظار الصرف البنكي
        $this->post(route('checks.tracking', $issuedCheck->id), [
            'delivery_date' => '2026-09-12',
        ])->assertRedirect();

        $claim->refresh();
        $this->assertSame('تم تسليم الشيك للمستفيد', $claim->status_name);

        $this->get(route('benefits.claims.show', $claim))
            ->assertOk()
            ->assertSee('تم تسليم الشيك للمستفيد')
            ->assertSee('تأكيد صرف الشيك');

        // 5. مطابقة كشف الحساب البنكي (المرحلة 4) ثم صرف الشيك من البنك (المرحلة 5)
        $issuedCheck->update(['status' => 'bank_reviewed']);
        $this->post(route('checks.tracking', $issuedCheck->id), [
            'cashing_date' => '2026-09-15',
        ])->assertRedirect();

        $claim->refresh();
        $this->assertSame('تم صرف الشيك من البنك', $claim->status_name);

        $this->get(route('benefits.claims.show', $claim))
            ->assertOk()
            ->assertSee('تم صرف الشيك من البنك');

        // 6. مسار التحويل البنكي المباشر بدون شيك
        $directClaim = BenefitClaim::create([
            'member_id' => $member->id,
            'case_type' => 'retirement',
            'reason' => 'تحويل مباشر',
            'settlement_date' => '2026-09-05',
            'status' => 'approved',
            'calculated_amount' => 5000.00,
            'rule_version' => 'benefit_rules_2026_v1',
            'approved_by' => auth()->id(),
            'approved_at' => now(),
            'snapshot' => ['result' => ['final_benefit' => 5000.00]],
        ]);

        $this->post(route('benefits.claims.pay', $directClaim->id), [
            'payment_method' => 'bank_transfer',
            'payment_date' => '2026-09-16',
        ])->assertRedirect();

        $directClaim->refresh();
        $this->assertSame('مصروفة بتحويل بنكي', $directClaim->status_name);
        $this->get(route('benefits.claims.show', $directClaim))
            ->assertOk()
            ->assertSee('مصروفة بتحويل بنكي');
    }

    public function test_claim_memo_and_dossier_render_configured_department_signatures_with_print_containment(): void
    {
        Account::firstOrCreate(['code' => '1101'], ['name' => 'البنك الأهلي', 'type' => 'asset', 'is_active' => true]);
        Account::firstOrCreate(['code' => '5101'], ['name' => 'مصروفات المزايا التأمينية', 'type' => 'expense', 'is_active' => true]);

        ReportSignature::create([
            'department' => ReportSignature::DEPARTMENT_BENEFITS,
            'role' => 'المختص بإدارة المزايا',
            'title' => 'محاسب',
            'name' => 'ولاء مصطفى محمد عبد الرحمن الشناوي',
            'sort_order' => 1,
        ]);
        ReportSignature::create([
            'department' => ReportSignature::DEPARTMENT_VOUCHERS,
            'role' => 'مسؤول الصرف والخزينة',
            'title' => 'أستاذ',
            'name' => 'أحمد محمود عبد العزيز القاضي',
            'sort_order' => 1,
        ]);
        ReportSignature::create([
            'department' => ReportSignature::DEPARTMENT_FINANCIAL_REPORTS,
            'role' => 'المدير المالي العام',
            'title' => 'دكتور',
            'name' => 'طارق عبد الحميد سالم',
            'sort_order' => 1,
        ]);

        $bank = Bank::create([
            'name' => 'البنك الأهلي المصري',
            'branch' => 'الرئيسي',
            'account_type' => 'جاري',
            'account_number' => '444555666',
            'iban' => 'EG12345678901234567890444555',
            'is_active' => true,
        ]);

        $checkbook = Checkbook::create([
            'bank_id' => $bank->id,
            'bank_name' => $bank->name,
            'book_number' => 'BK-SIG-PRINT',
            'start_check_number' => '9101',
            'end_check_number' => '9105',
            'total_checks' => 5,
            'remaining_checks' => 5,
            'status' => 'active',
        ]);

        Check::create([
            'bank_id' => $bank->id,
            'checkbook_id' => $checkbook->id,
            'check_number' => '9101',
            'status' => 'available',
        ]);

        $member = $this->createMember();

        $claim = BenefitClaim::create([
            'member_id' => $member->id,
            'case_type' => 'retirement',
            'reason' => 'بلوغ سن التقاعد',
            'settlement_date' => '2026-09-20',
            'status' => 'approved',
            'calculated_amount' => 17954.85,
            'rule_version' => 'benefit_rules_2026_v1',
            'approved_by' => auth()->id(),
            'approved_at' => now(),
            'snapshot' => ['result' => ['final_benefit' => 17954.85]],
        ]);

        $this->post(route('benefits.claims.pay', $claim->id), [
            'payment_method' => 'cheque',
            'checkbook_id' => $checkbook->id,
            'check_mode' => 'single',
            'single_beneficiary_name' => $member->name,
            'single_national_id' => $member->national_id,
            'payment_date' => '2026-09-22',
        ])->assertRedirect();

        $claim->refresh();

        $this->get(route('benefits.claims.show', $claim))
            ->assertOk()
            ->assertSee('ولاء مصطفى محمد عبد الرحمن الشناوي')
            ->assertSee('overflow-wrap: break-word')
            ->assertSee('.print-area .table-responsive');

        $this->get(route('benefits.claims.dossier', $claim))
            ->assertOk()
            ->assertSee('ولاء مصطفى محمد عبد الرحمن الشناوي')
            ->assertSee('أحمد محمود عبد العزيز القاضي')
            ->assertSee('طارق عبد الحميد سالم')
            ->assertSee('overflow-wrap: break-word')
            ->assertDontSee('text-truncate');

        $pdfResponse = $this->get(route('benefits.claims.pdf', $claim));
        $pdfResponse->assertOk();
    }
}
