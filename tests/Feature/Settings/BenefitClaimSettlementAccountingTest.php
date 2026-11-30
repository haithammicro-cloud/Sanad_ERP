<?php

namespace Tests\Feature\Settings;

use App\Models\Account;
use App\Models\Bank;
use App\Models\BenefitClaim;
use App\Models\Check;
use App\Models\Checkbook;
use App\Models\JournalEntry;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BenefitClaimSettlementAccountingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::first() ?? $this->createSuperAdmin());

        // دليل الحسابات
        Account::create(['code' => '1101', 'name' => 'البنك', 'type' => 'asset', 'is_active' => true]);
        Account::create(['code' => '1103', 'name' => 'سلف وقروض الأعضاء', 'type' => 'asset', 'is_active' => true]);
        Account::create(['code' => '4101', 'name' => 'إيراد اشتراكات الأعضاء', 'type' => 'revenue', 'is_active' => true]);
        Account::create(['code' => '5101', 'name' => 'المزايا التأمينية', 'type' => 'expense', 'is_active' => true]);
    }

    public function test_claim_settlement_with_secondment_and_loan_creates_balanced_compound_journal_entry(): void
    {
        $member = Member::create([
            'national_id' => '29001011234567',
            'name' => 'أحمد إعارة وتأمين',
            'join_date' => '2015-01-01',
            'hiring_date' => '2015-01-01',
            'birth_date' => '1965-01-01',
            'basic_salary' => 8000,
        ]);

        $bank = Bank::create([
            'name' => 'بنك مصر',
            'branch' => 'الرئيسي',
            'account_type' => 'جاري',
            'account_number' => '123456',
            'iban' => 'EG123456',
            'current_balance' => 1000000,
        ]);

        $checkbook = Checkbook::create([
            'bank_id' => $bank->id,
            'bank_name' => $bank->name,
            'book_number' => 'B-01',
            'start_check_number' => '1001',
            'end_check_number' => '1050',
            'total_checks' => 50,
            'status' => 'active',
        ]);

        Check::create([
            'bank_id' => $bank->id,
            'checkbook_id' => $checkbook->id,
            'check_number' => '1001',
            'status' => 'available',
        ]);

        // مطالبة بإجمالي استحقاق 50,000 ج.م
        // خصم قرض: 10,000 ج.م
        // خصم متأخرات إعارة: 5,000 ج.م
        // صافي الصرف: 35,000 ج.م
        $claim = BenefitClaim::create([
            'member_id' => $member->id,
            'case_type' => 'retirement',
            'reason' => 'بلوغ سن التقاعد',
            'settlement_date' => '2026-10-15',
            'status' => 'approved',
            'calculated_amount' => 35000.00,
            'rule_version' => 'bylaw_2026_v1',
            'snapshot' => [
                'result' => [
                    'final_benefit' => 50000.00,
                    'loan_deductions' => 10000.00,
                    'secondment_deductions' => 5000.00,
                    'net_benefit' => 35000.00,
                ],
            ],
        ]);

        $response = $this->post(route('benefits.claims.pay', $claim), [
            'payment_method' => 'cheque',
            'checkbook_id' => $checkbook->id,
            'payment_date' => '2026-10-15',
            'notes' => 'تسوية وصرف ميزة تقاعد',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('benefit_claims', ['id' => $claim->id, 'status' => 'paid']);

        // التحقق من إنشاء القيد المحاسبي المركب وتوازنه الصارم
        $entry = JournalEntry::where('reference_type', 'App\Models\BenefitClaim')
            ->where('reference_id', $claim->id)
            ->with('lines.account')
            ->firstOrFail();

        $this->assertSame('posted', $entry->status);
        $this->assertEquals(50000.00, (float) $entry->total_debit);
        $this->assertEquals(50000.00, (float) $entry->total_credit);

        // التحقق من أطراف القيد
        $benefitLine = $entry->lines->firstWhere('account.code', '5101');
        $this->assertNotNull($benefitLine);
        $this->assertEquals(50000.00, (float) $benefitLine->debit);
        $this->assertEquals(0.00, (float) $benefitLine->credit);

        $loanLine = $entry->lines->firstWhere('account.code', '1103');
        $this->assertNotNull($loanLine);
        $this->assertEquals(0.00, (float) $loanLine->debit);
        $this->assertEquals(10000.00, (float) $loanLine->credit);

        $secondmentLine = $entry->lines->firstWhere('account.code', '4101');
        $this->assertNotNull($secondmentLine);
        $this->assertEquals(0.00, (float) $secondmentLine->debit);
        $this->assertEquals(5000.00, (float) $secondmentLine->credit);

        $bankLine = $entry->lines->firstWhere('account.code', '1101');
        $this->assertNotNull($bankLine);
        $this->assertEquals(0.00, (float) $bankLine->debit);
        $this->assertEquals(35000.00, (float) $bankLine->credit);
    }

    public function test_claim_settlement_when_loan_exceeds_benefit_caps_5101_to_final_benefit(): void
    {
        $member = Member::create([
            'national_id' => '29001019999999',
            'name' => 'عضو مدين بقرض كبير',
            'join_date' => '2020-01-01',
            'hiring_date' => '2020-01-01',
            'birth_date' => '1970-01-01',
            'basic_salary' => 5000,
        ]);

        // استحقاق الميزة: 10,000 ج.م
        // مديونية القرض: 25,000 ج.م
        // صافي الصرف المنصرف: 0 ج.م
        $claim = BenefitClaim::create([
            'member_id' => $member->id,
            'case_type' => 'resignation',
            'reason' => 'استقالة',
            'settlement_date' => '2026-10-15',
            'status' => 'approved',
            'calculated_amount' => 0.00,
            'rule_version' => 'bylaw_2026_v1',
            'snapshot' => [
                'result' => [
                    'final_benefit' => 10000.00,
                    'loan_deductions' => 25000.00,
                    'secondment_deductions' => 0.00,
                    'net_benefit' => 0.00,
                ],
            ],
        ]);

        $response = $this->post(route('benefits.claims.pay', $claim), [
            'payment_method' => 'bank_transfer',
            'payment_date' => '2026-10-15',
            'notes' => 'تسوية ميزة استقالة مقابل مديونية قرض',
        ]);

        $response->assertRedirect();

        $entry = JournalEntry::where('reference_type', 'App\Models\BenefitClaim')
            ->where('reference_id', $claim->id)
            ->with('lines.account')
            ->firstOrFail();

        // يجب ألا يحمل حساب المصروف 5101 بأكثر من 10,000 ج.م (الاستحقاق الفعلي)
        $this->assertEquals(10000.00, (float) $entry->total_debit);
        $this->assertEquals(10000.00, (float) $entry->total_credit);

        $benefitLine = $entry->lines->firstWhere('account.code', '5101');
        $this->assertEquals(10000.00, (float) $benefitLine->debit);

        $loanLine = $entry->lines->firstWhere('account.code', '1103');
        $this->assertEquals(10000.00, (float) $loanLine->credit);

        // لا يوجد سطر للبنك لأن المبلغ الصافي صفر
        $this->assertNull($entry->lines->firstWhere('account.code', '1101'));
    }

    public function test_claim_payout_deducts_decimal_fraction_to_other_revenues_4201_when_enabled(): void
    {
        Account::create(['code' => '4201', 'name' => 'إيرادات أخرى - كسور صرف المزايا', 'type' => 'revenue', 'is_active' => true]);

        $member = Member::create([
            'national_id' => '28501011234567',
            'name' => 'عضو اختبار خصم الكسور',
            'join_date' => '2015-01-01',
            'hiring_date' => '2015-01-01',
            'birth_date' => '1965-01-01',
            'basic_salary' => 6000,
        ]);

        $bank = Bank::create([
            'name' => 'بنك مصر',
            'branch' => 'الرئيسي',
            'account_type' => 'جاري',
            'account_number' => 'ACC-FRAC-01',
            'iban' => 'EG00FRAC01',
            'current_balance' => 1000000,
        ]);

        $checkbook = Checkbook::create([
            'bank_id' => $bank->id,
            'bank_name' => $bank->name,
            'book_number' => 'BK-FRAC-01',
            'start_check_number' => '2001',
            'end_check_number' => '2010',
            'total_checks' => 10,
            'status' => 'active',
        ]);

        Check::create([
            'bank_id' => $bank->id,
            'checkbook_id' => $checkbook->id,
            'check_number' => '2001',
            'status' => 'available',
        ]);

        // إجمالي استحقاق 25,000.00 | خصم قرض 9,759.25 | صافي قبل جبر الكسور 15,240.75
        // المطلوب: الشيك والبنك = 15,240.00 | إيرادات أخرى (4201) = 0.75
        $claim = BenefitClaim::create([
            'member_id' => $member->id,
            'case_type' => 'retirement',
            'reason' => 'بلوغ سن التقاعد',
            'settlement_date' => '2026-10-15',
            'status' => 'approved',
            'calculated_amount' => 15240.75,
            'rule_version' => 'bylaw_2026_v1',
            'snapshot' => [
                'result' => [
                    'final_benefit' => 25000.00,
                    'loan_deductions' => 9759.25,
                    'net_benefit' => 15240.75,
                ],
            ],
        ]);

        $this->post(route('benefits.claims.pay', $claim), [
            'payment_method' => 'cheque',
            'checkbook_id' => $checkbook->id,
            'payment_date' => '2026-10-15',
            'notes' => 'صرف مع خصم القروش لصالح الصندوق',
        ])->assertRedirect();

        $claim->refresh();
        $this->assertSame('paid', $claim->status);
        $this->assertEquals(15240.00, (float) $claim->checks->first()->amount);
        $this->assertEquals(15240.00, (float) $claim->voucher->amount);
        $this->assertEquals(15240.00, (float) $claim->benefitVoucher->amount);
        $this->assertEquals(0.75, (float) $claim->snapshot['fraction_deduction']['fraction_deducted']);
        $this->assertEquals(15240.00, (float) $claim->snapshot['fraction_deduction']['actual_disbursed_amount']);

        $entry = JournalEntry::where('reference_type', BenefitClaim::class)
            ->where('reference_id', $claim->id)
            ->with('lines.account')
            ->firstOrFail();

        $this->assertEquals(25000.00, (float) $entry->total_debit);
        $this->assertEquals(25000.00, (float) $entry->total_credit);
        $this->assertEquals(25000.00, (float) $entry->lines->firstWhere('account.code', '5101')->debit);
        $this->assertEquals(9759.25, (float) $entry->lines->firstWhere('account.code', '1103')->credit);
        $this->assertEquals(15240.00, (float) $entry->lines->firstWhere('account.code', '1101')->credit);

        $otherRevLine = $entry->lines->firstWhere('account.code', '4201');
        $this->assertNotNull($otherRevLine);
        $this->assertEquals(0.00, (float) $otherRevLine->debit);
        $this->assertEquals(0.75, (float) $otherRevLine->credit);

        // التحقق من عرض الكسور وحساب 4201 في الحزمة المستندية (Dossier)
        $dossierResp = $this->get(route('benefits.claims.dossier', $claim));
        $dossierResp->assertOk();
        $dossierResp->assertSee('4201');
        $dossierResp->assertSee('15,240.00');
        $dossierResp->assertSee('0.75');
    }

    public function test_multiple_heirs_payout_deducts_fractions_per_heir_check_and_credits_4201(): void
    {
        // لاحظ: لم ننشئ 4201 مسبقاً للتحقق أيضاً من الإنشاء التلقائي الاحتياطي عند الغياب
        $member = Member::create([
            'national_id' => '28601011234567',
            'name' => 'عضو اختبار ورثة بالكسور',
            'join_date' => '2015-01-01',
            'hiring_date' => '2015-01-01',
            'birth_date' => '1965-01-01',
            'basic_salary' => 5000,
        ]);

        $bank = Bank::create([
            'name' => 'بنك القاهرة',
            'branch' => 'الفرع الرئيسي',
            'account_type' => 'جاري',
            'account_number' => 'ACC-FRAC-HEIRS',
            'iban' => 'EG00FRACHEIRS',
            'current_balance' => 1000000,
        ]);

        $checkbook = Checkbook::create([
            'bank_id' => $bank->id,
            'bank_name' => $bank->name,
            'book_number' => 'BK-FRAC-H',
            'start_check_number' => '3001',
            'end_check_number' => '3005',
            'total_checks' => 5,
            'status' => 'active',
        ]);

        foreach (['3001', '3002', '3003'] as $num) {
            Check::create([
                'bank_id' => $bank->id,
                'checkbook_id' => $checkbook->id,
                'check_number' => $num,
                'status' => 'available',
            ]);
        }

        $claim = BenefitClaim::create([
            'member_id' => $member->id,
            'case_type' => 'death',
            'reason' => 'وفاة طبيعية',
            'settlement_date' => '2026-10-15',
            'status' => 'approved',
            'calculated_amount' => 3000.90,
            'rule_version' => 'bylaw_2026_v1',
            'snapshot' => ['result' => ['final_benefit' => 3000.90, 'net_benefit' => 3000.90]],
        ]);

        $this->post(route('benefits.claims.pay', $claim), [
            'payment_method' => 'cheque',
            'check_mode' => 'multiple',
            'checkbook_id' => $checkbook->id,
            'payment_date' => '2026-10-15',
            'beneficiaries' => [
                ['name' => 'وريث 1', 'relationship' => 'زوجة', 'amount' => 1500.45, 'expected_check_number' => '3001'],
                ['name' => 'وريث 2', 'relationship' => 'ابن', 'amount' => 1500.45, 'expected_check_number' => '3002'],
            ],
        ])->assertRedirect();

        $checks = Check::where('checkbook_id', $checkbook->id)->where('status', 'issued')->orderBy('check_number')->get();
        $this->assertCount(2, $checks);
        $this->assertEquals(1500.00, (float) $checks[0]->amount);
        $this->assertEquals(1500.00, (float) $checks[1]->amount);
        $this->assertEquals(3000.00, (float) $claim->fresh()->voucher->amount);

        $entry = JournalEntry::where('reference_type', BenefitClaim::class)
            ->where('reference_id', $claim->id)
            ->with('lines.account')
            ->firstOrFail();

        $this->assertEquals(3000.90, (float) $entry->total_debit);
        $this->assertEquals(3000.90, (float) $entry->total_credit);
        $this->assertEquals(3000.00, (float) $entry->lines->firstWhere('account.code', '1101')->credit);
        $this->assertEquals(0.90, (float) $entry->lines->firstWhere('account.code', '4201')->credit);
    }

    public function test_claim_payout_preserves_full_decimal_amount_when_fraction_deduction_is_disabled(): void
    {
        $this->post(route('settings.fund.rules.update'), [
            'redirect_tab' => 'benefits',
            'rules' => [
                'enable_benefit_fraction_deduction' => '0',
            ],
            'effective_from' => '2026-10-01',
            'legal_reference' => 'تعطيل اختباري لخصم الكسور',
        ])->assertRedirect();

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'settings.benefit_fraction_deduction_rule',
        ]);

        $member = Member::create([
            'national_id' => '28701011234567',
            'name' => 'عضو اختبار تعطيل الكسور',
            'join_date' => '2015-01-01',
            'hiring_date' => '2015-01-01',
            'birth_date' => '1965-01-01',
            'basic_salary' => 5000,
        ]);

        $bank = Bank::create([
            'name' => 'بنك الإسكندرية',
            'branch' => 'الفرع الرئيسي',
            'account_type' => 'جاري',
            'account_number' => 'ACC-NOFRAC',
            'iban' => 'EG00NOFRAC',
            'current_balance' => 1000000,
        ]);

        $checkbook = Checkbook::create([
            'bank_id' => $bank->id,
            'bank_name' => $bank->name,
            'book_number' => 'BK-NOFRAC',
            'start_check_number' => '4001',
            'end_check_number' => '4005',
            'total_checks' => 5,
            'status' => 'active',
        ]);

        Check::create([
            'bank_id' => $bank->id,
            'checkbook_id' => $checkbook->id,
            'check_number' => '4001',
            'status' => 'available',
        ]);

        $claim = BenefitClaim::create([
            'member_id' => $member->id,
            'case_type' => 'retirement',
            'reason' => 'تقاعد',
            'settlement_date' => '2026-10-15',
            'status' => 'approved',
            'calculated_amount' => 15240.75,
            'rule_version' => 'bylaw_2026_v1',
            'snapshot' => ['result' => ['final_benefit' => 15240.75, 'net_benefit' => 15240.75]],
        ]);

        $this->post(route('benefits.claims.pay', $claim), [
            'payment_method' => 'cheque',
            'checkbook_id' => $checkbook->id,
            'payment_date' => '2026-10-15',
        ])->assertRedirect();

        $claim->refresh();
        $this->assertEquals(15240.75, (float) $claim->checks->first()->amount);
        $this->assertEquals(15240.75, (float) $claim->voucher->amount);

        $entry = JournalEntry::where('reference_type', BenefitClaim::class)
            ->where('reference_id', $claim->id)
            ->with('lines.account')
            ->firstOrFail();

        $this->assertEquals(15240.75, (float) $entry->lines->firstWhere('account.code', '1101')->credit);
        $this->assertNull($entry->lines->firstWhere('account.code', '4201'));
    }
}
