<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AuditLog;
use App\Models\FinancialPeriod;
use App\Models\JournalEntry;
use App\Models\Loan;
use App\Models\LoanInstallment;
use App\Models\Member;
use App\Models\PaymentMethod;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentMethodManagementTest extends TestCase
{
    use RefreshDatabase;

    private function createActiveTestLoan(float $principal, string $nationalId, string $name): Loan
    {
        $member = Member::create([
            'national_id' => $nationalId,
            'name' => $name,
            'hiring_date' => '2020-01-01',
            'join_date' => '2020-01-01',
            'birth_date' => '1990-01-01',
            'basic_salary' => 6000,
        ]);

        $loan = Loan::create([
            'member_id' => $member->id,
            'total_paid_subscriptions' => 5000,
            'allowed_loan_amount' => 3750,
            'requested_loan_amount' => $principal,
            'interest_rate' => 0,
            'duration_months' => 10,
            'monthly_installment' => $principal / 10,
            'first_installment' => $principal / 10,
            'total_amount_with_interest' => $principal,
            'loan_date' => '2026-01-01',
            'status' => 'active',
        ]);

        LoanInstallment::create([
            'loan_id' => $loan->id,
            'member_id' => $member->id,
            'installment_number' => 1,
            'principal_amount' => $principal,
            'interest_amount' => 0,
            'due_date' => '2026-10-01',
            'status' => 'pending',
            'is_paid' => 0,
        ]);

        return $loan;
    }

    public function test_unauthorized_user_cannot_access_or_modify_payment_methods(): void
    {
        $unauth = User::factory()->create();
        $bankMethod = PaymentMethod::where('code', 'bank_transfer')->firstOrFail();

        $this->actingAs($unauth)->get(route('payment-methods.index'))->assertForbidden();
        $this->actingAs($unauth)->post(route('payment-methods.store'), [])->assertForbidden();
        $this->actingAs($unauth)->put(route('payment-methods.update', $bankMethod), [])->assertForbidden();
        $this->actingAs($unauth)->delete(route('payment-methods.destroy', $bankMethod))->assertForbidden();
    }

    public function test_default_system_payment_methods_appear_in_settle_form_and_cannot_be_deleted(): void
    {
        $loan = $this->createActiveTestLoan(1200, '29005051234567', 'عضو اختبار السداد');

        $this->get(route('payment-methods.index'))
            ->assertOk()
            ->assertSee('تحويل بنكي')
            ->assertSee('نقدي (خزينة الصندوق)')
            ->assertSee('شيك مصرفي');

        $this->get(route('loans.settlement.form', $loan))
            ->assertOk()
            ->assertSee('تحويل بنكي')
            ->assertSee('نقدي (خزينة الصندوق)')
            ->assertSee('شيك مصرفي');

        $cash = PaymentMethod::where('code', 'cash')->firstOrFail();
        $this->delete(route('payment-methods.destroy', $cash))
            ->assertSessionHasErrors('error');
        $this->assertDatabaseHas('payment_methods', ['id' => $cash->id]);
    }

    public function test_custom_payment_method_can_be_added_linked_to_coa_and_used_in_settlement_and_vouchers(): void
    {
        $instapayAccount = Account::create([
            'code' => '110104',
            'name' => 'بنك قطر الوطني - QNB',
            'type' => 'asset',
            'is_active' => true,
        ]);
        $revAccount = Account::firstOrCreate(['code' => '4101'], ['name' => 'إيرادات اشتراكات', 'type' => 'revenue', 'is_active' => true]);
        Account::firstOrCreate(['code' => '1103'], ['name' => 'سلف وقروض الأعضاء', 'type' => 'asset', 'is_active' => true]);
        Account::firstOrCreate(['code' => '4104'], ['name' => 'أتعاب وعوائد السلف', 'type' => 'revenue', 'is_active' => true]);

        FinancialPeriod::create([
            'year' => 2026,
            'starts_at' => '2026-01-01',
            'ends_at' => '2026-12-31',
            'status' => 'open',
        ]);

        // 1. إضافة طريقة دفع جديدة مرتبطة بحساب محدد بشجرة الحسابات
        $this->post(route('payment-methods.store'), [
            'name' => 'تحويل إنستاباي (InstaPay)',
            'code' => 'instapay',
            'account_id' => $instapayAccount->id,
            'sort_order' => 4,
            'description' => 'التحصيل الفوري عبر شبكة إنستاباي',
            'is_active' => '1',
        ])->assertRedirect(route('payment-methods.index'));

        $method = PaymentMethod::where('code', 'instapay')->firstOrFail();
        $this->assertSame($instapayAccount->id, $method->account_id);
        $this->assertFalse($method->is_system);
        $this->assertTrue(AuditLog::where('auditable_type', PaymentMethod::class)->where('auditable_id', $method->id)->exists());

        // 2. ظهور الطريقة الجديدة في شاشة المخالصة وتوجيه القيد لحسابها الدفتري 110104
        $loan = $this->createActiveTestLoan(1000, '29201011234568', 'عضو إنستاباي');

        $this->get(route('loans.settlement.form', $loan))
            ->assertOk()
            ->assertSee('تحويل إنستاباي (InstaPay)');

        $this->get(route('vouchers.create'))
            ->assertOk()
            ->assertSee('تحويل إنستاباي (InstaPay)');

        $this->post(route('loans.settle', $loan), [
            'settlement_date' => '2026-09-10',
            'include_future_interest' => false,
            'delay_penalty_responsibility' => 'none',
            'payment_method' => 'instapay',
        ])->assertRedirectToRoute('loans.index');

        $voucher = Voucher::where('payment_method', 'instapay')->firstOrFail();
        $this->assertSame(1000.0, (float) $voucher->amount);

        $entry = JournalEntry::findOrFail($voucher->journal_entry_id);
        $this->assertEquals(
            1000.00,
            (float) $entry->lines()->where('account_id', $instapayAccount->id)->value('debit')
        );

        // 3. اختبار سند مالي مجمع يستخدم الطريقة المخصصة وتوجيه الطرف الدفتري تلقائياً لحساب 110104
        $this->post(route('vouchers.store'), [
            'type' => 'receipt',
            'amount' => 300,
            'payment_method' => 'instapay',
            'voucher_date' => '2026-09-15',
            'notes' => 'توريد إنستاباي متعدد البنود',
            'items' => [
                [
                    'category' => 'subscription',
                    'description' => 'سداد اشتراك عبر إنستاباي',
                    'amount' => 300,
                    'account_id' => $revAccount->id,
                ],
            ],
        ])->assertRedirectToRoute('vouchers.index');

        $receiptVoucher = Voucher::where('notes', 'توريد إنستاباي متعدد البنود')->firstOrFail();
        $receiptEntry = JournalEntry::findOrFail($receiptVoucher->journal_entry_id);
        $this->assertEquals(300.00, (float) $receiptEntry->lines()->where('account_id', $instapayAccount->id)->value('debit'));

        // 4. منع حذف طريقة الدفع بعد استخدامها، والسماح بتعديلها وتعطيلها مع حفظ مسماها التاريخي
        $this->delete(route('payment-methods.destroy', $method))
            ->assertSessionHasErrors('error');

        $this->put(route('payment-methods.update', $method), [
            'name' => 'تحويل إنستاباي الرسمي',
            'code' => 'instapay',
            'account_id' => $instapayAccount->id,
            'sort_order' => 4,
            'is_active' => '0',
        ])->assertRedirect(route('payment-methods.index'));

        $this->assertDatabaseHas('payment_methods', [
            'id' => $method->id,
            'name' => 'تحويل إنستاباي الرسمي',
            'is_active' => false,
        ]);
        $this->assertSame('تحويل إنستاباي الرسمي', payment_method_label('instapay'));

        $this->get(route('vouchers.show', $receiptVoucher))
            ->assertOk()
            ->assertSee('تحويل إنستاباي الرسمي');

        // 5. السماح بحذف طريقة دفع مخصصة غير مستخدمة
        $this->post(route('payment-methods.store'), [
            'name' => 'حوالة بريدية تجريبية',
            'code' => 'postal_temp',
            'account_id' => $instapayAccount->id,
            'is_active' => '1',
        ])->assertRedirect(route('payment-methods.index'));

        $tempMethod = PaymentMethod::where('code', 'postal_temp')->firstOrFail();
        $this->delete(route('payment-methods.destroy', $tempMethod))
            ->assertRedirect(route('payment-methods.index'));
        $this->assertDatabaseMissing('payment_methods', ['id' => $tempMethod->id]);
    }

    public function test_cash_settlement_routes_debit_to_1102_when_treasury_account_exists(): void
    {
        $acc1102 = Account::firstOrCreate(['code' => '1102'], ['name' => 'الخزينة الرئيسية', 'type' => 'asset', 'is_active' => true]);
        Account::firstOrCreate(['code' => '1101'], ['name' => 'البنك', 'type' => 'asset', 'is_active' => true]);
        Account::firstOrCreate(['code' => '1103'], ['name' => 'سلف وقروض الأعضاء', 'type' => 'asset', 'is_active' => true]);
        Account::firstOrCreate(['code' => '4104'], ['name' => 'أتعاب وعوائد السلف', 'type' => 'revenue', 'is_active' => true]);

        $loan = $this->createActiveTestLoan(500, '29301011234569', 'عضو سداد نقدي');

        $this->post(route('loans.settle', $loan), [
            'settlement_date' => '2026-09-12',
            'include_future_interest' => false,
            'delay_penalty_responsibility' => 'none',
            'payment_method' => 'cash',
        ])->assertRedirectToRoute('loans.index');

        $voucher = Voucher::where('payment_method', 'cash')->firstOrFail();
        $entry = JournalEntry::findOrFail($voucher->journal_entry_id);
        $this->assertEquals(500.00, (float) $entry->lines()->where('account_id', $acc1102->id)->value('debit'));
    }
}
