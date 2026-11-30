<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AuditLog;
use App\Models\Bank;
use App\Models\BenefitClaim;
use App\Models\Check;
use App\Models\Checkbook;
use App\Models\FinancialPeriod;
use App\Models\Loan;
use App\Models\LoanInstallment;
use App\Models\Member;
use App\Models\Role;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Notes14_15_16_EnhancementsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Bank $bank;
    private Checkbook $checkbook;

    protected function setUp(): void
    {
        parent::setUp();

        foreach ([2024, 2025, 2026] as $yr) {
            FinancialPeriod::firstOrCreate(
                ['year' => $yr],
                [
                    'starts_at' => "{$yr}-01-01",
                    'ends_at' => "{$yr}-12-31",
                    'status' => 'open',
                ]
            );
        }

        Account::firstOrCreate(['code' => '1101'], ['name' => 'البنك', 'type' => 'asset', 'is_active' => true]);
        Account::firstOrCreate(['code' => '5101'], ['name' => 'المزايا التأمينية', 'type' => 'expense', 'is_active' => true]);
        Account::firstOrCreate(['code' => '1103'], ['name' => 'سلف وقروض الأعضاء', 'type' => 'asset', 'is_active' => true]);

        $superRole = Role::firstOrCreate(['name' => 'super_admin'], ['display_name' => 'Super Admin']);
        $this->admin = User::factory()->create();
        $this->admin->roles()->attach($superRole->id);

        $this->bank = Bank::create([
            'name' => 'بنك الإسكندرية',
            'branch' => 'الرئيسي',
            'account_type' => 'جاري',
            'account_number' => 'ACC-TEST-NOTES',
            'iban' => 'EG00TESTNOTES0000001',
            'current_balance' => 10000000,
        ]);

        $this->checkbook = Checkbook::create([
            'bank_id' => $this->bank->id,
            'bank_name' => $this->bank->name,
            'book_number' => 'CHK-BOOK-NOTES',
            'start_check_number' => '5001',
            'end_check_number' => '5010',
            'total_checks' => 10,
            'status' => 'active',
        ]);

        for ($i = 5001; $i <= 5010; $i++) {
            Check::create([
                'bank_id' => $this->bank->id,
                'checkbook_id' => $this->checkbook->id,
                'check_number' => (string)$i,
                'status' => 'available',
                'amount' => 0,
            ]);
        }
    }

    /**
     * اختبار الملاحظة 15: نقطة فحص المعاينة تُفرّق بوضوح بين العضو الذي له صرف سابق والجديد
     */
    public function test_note_15_preview_endpoint_distinguishes_first_time_and_paid_claims(): void
    {
        $member = Member::create([
            'national_id' => '27001011234567',
            'name' => 'عضو جديد للصرف لأول مرة',
            'membership_number' => 'M-NEW-1',
            'status' => 'active',
            'hiring_date' => '1995-01-01',
            'join_date' => '1995-01-01',
            'birth_date' => '1965-01-01',
            'basic_salary' => 4500,
        ]);

        // 1. فحص قبل وجود أي مطالبة: has_paid_claim = false
        $response = $this->actingAs($this->admin)->postJson(route('benefits.claims.preview'), [
            'member_id' => $member->id,
            'reason' => 'reaching_retirement_age',
            'settlement_date' => '2025-01-01',
        ]);

        $response->assertStatus(200);
        $this->assertFalse($response->json('has_paid_claim'));
        $this->assertNull($response->json('paid_claim_number'));

        // 2. إنشاء مطالبة مدفوعة لنفس العضو
        $paidClaim = BenefitClaim::create([
            'member_id' => $member->id,
            'case_type' => 'retirement',
            'rule_version' => 'قرار 548 لسنة 1994',
            'status' => 'paid',
            'calculated_amount' => 120000,
            'reason' => 'reaching_retirement_age',
            'settlement_date' => '2024-01-01',
            'snapshot' => [
                'data' => [],
                'result' => [],
                'fraction_settlement' => [
                    'actual_disbursed_amount' => 120000,
                ],
            ],
        ]);

        // 3. فحص بعد وجود مطالبة مدفوعة: has_paid_claim = true
        $response2 = $this->actingAs($this->admin)->postJson(route('benefits.claims.preview'), [
            'member_id' => $member->id,
            'reason' => 'reaching_retirement_age',
            'settlement_date' => '2025-01-01',
        ]);

        $response2->assertStatus(200);
        $this->assertTrue($response2->json('has_paid_claim'));
        $this->assertEquals('CLM-' . $paidClaim->id, $response2->json('paid_claim_number'));
        $this->assertEquals(120000.0, (float)$response2->json('paid_claim_amount'));
    }

    /**
     * اختبار الملاحظة 16: إعادة مزامنة رصيد القروض والاشتراكات دون حذف المطالبة
     */
    public function test_note_16_sync_snapshot_refreshes_loan_deductions_without_deleting_claim(): void
    {
        $member = Member::create([
            'national_id' => '27001011234568',
            'name' => 'عضو عليه أقساط تم سدادها لاحقاً',
            'membership_number' => 'M-SYNC-1',
            'status' => 'active',
            'hiring_date' => '1995-01-01',
            'join_date' => '1995-01-01',
            'birth_date' => '1965-01-01',
            'basic_salary' => 5000,
        ]);

        // إنشاء قرض للعضو بقسطين
        $loan = Loan::create([
            'member_id' => $member->id,
            'loan_number' => 'LN-SYNC-01',
            'loan_amount' => 10000,
            'requested_loan_amount' => 10000,
            'total_paid_subscriptions' => 5000,
            'allowed_loan_amount' => 10000,
            'duration_months' => 12,
            'monthly_installment' => 833.33,
            'loan_date' => '2024-01-01',
            'interest_rate' => 0,
            'interest_amount' => 0,
            'total_amount' => 10000,
            'total_amount_with_interest' => 10000,
            'status' => 'approved',
            'is_active' => true,
        ]);

        $inst1 = LoanInstallment::create([
            'loan_id' => $loan->id,
            'member_id' => $member->id,
            'installment_number' => 1,
            'amount' => 5000,
            'principal_amount' => 5000,
            'interest_amount' => 0,
            'due_date' => '2024-01-01',
            'status' => 'pending',
            'paid_amount' => 0,
        ]);

        $inst2 = LoanInstallment::create([
            'loan_id' => $loan->id,
            'member_id' => $member->id,
            'installment_number' => 2,
            'amount' => 5000,
            'principal_amount' => 5000,
            'interest_amount' => 0,
            'due_date' => '2024-02-01',
            'status' => 'pending',
            'paid_amount' => 0,
        ]);

        // إنشاء مطالبة ميزة تأمينية مع لقطة سابقة
        $claim = BenefitClaim::create([
            'claim_number' => 'CLM-SYNC-01',
            'member_id' => $member->id,
            'case_type' => 'retirement',
            'rule_version' => 'قرار 548 لسنة 1994',
            'status' => 'under_review',
            'reason' => 'reaching_retirement_age',
            'settlement_date' => '2025-01-01',
            'calculated_amount' => 90000, // 100,000 - 10,000 قرض
            'snapshot' => [
                'data' => [
                    'basic_salary' => 5000,
                    'loan_settlement_type' => 'without_interest',
                ],
                'result' => [
                    'gross_benefit' => 100000,
                    'loan_deductions' => 10000,
                    'net_benefit' => 90000,
                ],
            ],
        ]);

        // سداد القسطين وتحديث حالة القرض بعد إنشاء المطالبة
        $inst1->update(['status' => 'paid', 'paid_amount' => 5000, 'paid_at' => now()]);
        $inst2->update(['status' => 'paid', 'paid_amount' => 5000, 'paid_at' => now()]);
        $loan->update(['status' => 'settled', 'is_active' => false]);

        // تنفيذ إعادة المزامنة
        $res = $this->actingAs($this->admin)->post(route('benefits.claims.sync_snapshot', $claim->id));
        $res->assertSessionHas('success');

        $claim->refresh();

        // التأكد من تحديث اللقطة والمبلغ المحسوب دون حذف المطالبة
        $this->assertNotNull($claim->id);
        $this->assertEquals(0, (float)($claim->snapshot['result']['loan_deductions'] ?? 0));
        
        // التحقق من توثيق سجل التدقيق
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'benefits.claims.resynced',
            'auditable_id' => $claim->id,
            'auditable_type' => BenefitClaim::class,
        ]);
    }

    /**
     * اختبار الملاحظة 14: صرف شيكات متعددة للورثة مع أرقام شيكات يدوية محددة
     */
    public function test_note_14_multiple_heirs_with_manual_check_numbers(): void
    {
        $member = Member::create([
            'national_id' => '27001011234569',
            'name' => 'عضو متوفى لصرف الورثة',
            'membership_number' => 'M-HEIR-1',
            'status' => 'deceased',
            'hiring_date' => '1995-01-01',
            'join_date' => '1995-01-01',
            'birth_date' => '1965-01-01',
            'basic_salary' => 5000,
        ]);

        $claim = BenefitClaim::create([
            'claim_number' => 'CLM-HEIR-01',
            'member_id' => $member->id,
            'case_type' => 'death',
            'rule_version' => 'قرار 548 لسنة 1994',
            'status' => 'approved',
            'reason' => 'death',
            'settlement_date' => date('Y-m-d'),
            'calculated_amount' => 10000,
            'snapshot' => [
                'result' => [
                    'net_benefit' => 10000,
                ],
            ],
        ]);

        // صرف الشيكات لوريثين مع تحديد أرقام الشيكات يدوياً (5003 و 5005)
        $response = $this->actingAs($this->admin)->post(route('benefits.claims.pay', $claim->id), [
            'payment_date' => date('Y-m-d'),
            'payment_method' => 'cheque',
            'check_mode' => 'multiple',
            'checkbook_id' => $this->checkbook->id,
            'beneficiaries' => [
                [
                    'name' => 'الزوجة الأولى',
                    'national_id' => '27501011234561',
                    'relationship' => 'زوجة',
                    'amount' => 6000,
                    'checkbook_id' => $this->checkbook->id,
                    'check_number' => '5003',
                ],
                [
                    'name' => 'الابن الأكبر',
                    'national_id' => '29801011234562',
                    'relationship' => 'ابن',
                    'amount' => 4000,
                    'checkbook_id' => $this->checkbook->id,
                    'check_number' => '5005',
                ],
            ],
        ]);

        $response->assertSessionHasNoErrors();
        $claim->refresh();

        $this->assertEquals('paid', $claim->status);
        $disbursed = $claim->snapshot['fraction_settlement']['actual_disbursed_amount'] ?? $claim->calculated_amount;
        $this->assertEquals(10000.0, (float)$disbursed);

        // التأكد من استهلاك الشيكين المحددين يدوياً بالضبط
        $check1 = Check::where('checkbook_id', $this->checkbook->id)->where('check_number', '5003')->first();
        $check2 = Check::where('checkbook_id', $this->checkbook->id)->where('check_number', '5005')->first();

        $this->assertNotNull($check1);
        $this->assertNotNull($check2);
        $this->assertEquals('issued', $check1->status);
        $this->assertEquals('issued', $check2->status);
        $this->assertEquals(6000.0, (float)$check1->amount);
        $this->assertEquals(4000.0, (float)$check2->amount);
        $this->assertEquals('الزوجة الأولى', $check1->beneficiary_name);
        $this->assertEquals('الابن الأكبر', $check2->beneficiary_name);
    }
}
