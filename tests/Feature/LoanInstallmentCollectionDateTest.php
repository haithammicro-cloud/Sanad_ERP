<?php

namespace Tests\Feature;

use App\Models\Loan;
use App\Models\LoanInstallment;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoanInstallmentCollectionDateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        \App\Models\Account::firstOrCreate(['code' => '1101'], ['name' => 'البنك الرئيسي', 'type' => 'asset', 'is_active' => true]);
        \App\Models\Account::firstOrCreate(['code' => '1103'], ['name' => 'أصول القروض', 'type' => 'asset', 'is_active' => true]);
        \App\Models\Account::firstOrCreate(['code' => '4104'], ['name' => 'إيرادات فوائد القروض', 'type' => 'revenue', 'is_active' => true]);
        \App\Models\Account::firstOrCreate(['code' => '4105'], ['name' => 'إيرادات غرامات التأخير', 'type' => 'revenue', 'is_active' => true]);
    }

    public function test_ln14_manual_collection_populates_unified_paid_date_and_paid_at(): void
    {
        $user = User::first() ?? User::factory()->create();
        $creator = User::factory()->create();

        $member = Member::create([
            'name' => 'عضو فحص تاريخ تحصيل القسط',
            'national_id' => '29001011239999',
            'status' => 'active',
            'basic_salary' => 5000,
        ]);

        $loan = Loan::create([
            'member_id' => $member->id,
            'loan_memo_id' => null,
            'total_paid_subscriptions' => 10000.00,
            'allowed_loan_amount' => 12000.00,
            'requested_loan_amount' => 12000.00,
            'interest_rate' => 5.0,
            'duration_months' => 12,
            'total_amount_with_interest' => 12600.00,
            'monthly_installment' => 1050.00,
            'loan_date' => '2026-01-01',
            'status' => 'active',
            'created_by' => $creator->id,
        ]);

        $installment = LoanInstallment::create([
            'loan_id' => $loan->id,
            'member_id' => $member->id,
            'installment_number' => 1,
            'due_date' => '2026-06-01',
            'principal_amount' => 1000.00,
            'interest_amount' => 50.00,
            'status' => 'pending',
            'is_paid' => false,
        ]);

        $targetPaidDate = '2026-06-05';

        $response = $this->actingAs($user)->post(route('loans.installments.update', $installment->id), [
            'is_paid' => 1,
            'paid_at' => $targetPaidDate,
            'paid_amount' => 1050.00,
            'penalty_amount' => 0.00,
            'notes' => 'تحصيل يدوي اختباري',
        ]);

        $response->assertRedirect();

        $installment->refresh();

        // التحقق من تعبئة paid_date و paid_at بالتاريخ الموحد
        $this->assertEquals($targetPaidDate, $installment->paid_date->format('Y-m-d'));
        $this->assertEquals($targetPaidDate, $installment->paid_at->format('Y-m-d'));
        $this->assertTrue((bool) $installment->is_paid);
        $this->assertEquals('paid', $installment->status);
    }

    public function test_ln15_delay_penalty_and_penalty_amount_are_synchronized(): void
    {
        $member = Member::create([
            'name' => 'عضو فحص الغرامات',
            'national_id' => '29001011238888',
            'status' => 'active',
            'basic_salary' => 5000,
        ]);

        $creator = User::factory()->create();

        $loan = Loan::create([
            'member_id' => $member->id,
            'total_paid_subscriptions' => 10000.00,
            'allowed_loan_amount' => 12000.00,
            'requested_loan_amount' => 12000.00,
            'interest_rate' => 5.0,
            'duration_months' => 12,
            'total_amount_with_interest' => 12600.00,
            'monthly_installment' => 1050.00,
            'loan_date' => '2026-01-01',
            'status' => 'active',
            'created_by' => $creator->id,
        ]);

        $installment = LoanInstallment::create([
            'loan_id' => $loan->id,
            'member_id' => $member->id,
            'installment_number' => 1,
            'due_date' => '2026-06-01',
            'principal_amount' => 1000.00,
            'interest_amount' => 50.00,
            'delay_penalty' => 75.50,
            'status' => 'pending',
            'is_paid' => false,
        ]);

        // التحقق من تعيين penalty_amount بنفس القيمة تلقائياً
        $this->assertEquals(75.50, $installment->penalty_amount);
        $this->assertEquals(75.50, $installment->delay_penalty);

        // محاكاة تحديث مباشر عبر query builder لأحد العمودين فقط
        \Illuminate\Support\Facades\DB::table('loan_installments')
            ->where('id', $installment->id)
            ->update(['delay_penalty' => 120.00, 'penalty_amount' => 0.00]);

        $reloaded = LoanInstallment::find($installment->id);
        // التحقق من أن القراءة عبر كلا الخاصيتين تعيد القيمة الموحدة النشطة دون انحراف
        $this->assertEquals(120.00, $reloaded->delay_penalty);
        $this->assertEquals(120.00, $reloaded->penalty_amount);
    }

    public function test_ln16_total_installment_is_computed_accessor_without_dead_schema_columns(): void
    {
        $installment = new LoanInstallment([
            'principal_amount' => 1000.00,
            'interest_amount' => 50.00,
            'delay_penalty' => 25.00,
        ]);

        // التحقق من حساب القيمة ديناميكياً بدقة
        $this->assertEquals(1075.00, $installment->total_installment);
        $this->assertEquals(1075.00, $installment->installment_amount);

        // التحقق من خلو $fillable من الحقل الميت
        $this->assertNotContains('total_installment', $installment->getFillable());
    }

    public function test_ln17_approve_single_loan_creates_payment_voucher_and_journal_entry(): void
    {
        $creator = User::factory()->create();
        $approver = User::factory()->create();

        $member = Member::create([
            'name' => 'عضو صرف القرض الفردي',
            'national_id' => '29001011237777',
            'status' => 'active',
            'basic_salary' => 6000,
        ]);

        $loan = Loan::create([
            'member_id' => $member->id,
            'loan_memo_id' => null,
            'total_paid_subscriptions' => 15000.00,
            'allowed_loan_amount' => 20000.00,
            'requested_loan_amount' => 10000.00,
            'interest_rate' => 5.0,
            'duration_months' => 10,
            'total_amount_with_interest' => 10500.00,
            'monthly_installment' => 1050.00,
            'loan_date' => '2026-02-01',
            'status' => 'pending',
            'created_by' => $creator->id,
        ]);

        $service = app(\App\Services\LoanApprovalService::class);
        $result = $service->approveSingleLoan($loan, $approver->id, paymentMethod: 'bank_transfer');

        $this->assertNotNull($result['voucher'], 'يجب إصدار سند صرف رسمي للقرض');
        $this->assertEquals('payment', $result['voucher']->type);
        $this->assertEquals(10000.00, (float) $result['voucher']->amount);

        $this->assertNotNull($result['journal_entry'], 'يجب إنشاء قيد محاسبي للصرف');
        $this->assertEquals(Loan::class, $result['journal_entry']->reference_type);
        $this->assertEquals($loan->id, $result['journal_entry']->reference_id);

        $loan->refresh();
        $this->assertEquals('active', $loan->status);
        $this->assertEquals(10, $loan->installments()->count());
    }
}
