<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AuditLog;
use App\Models\Bank;
use App\Models\Check;
use App\Models\Checkbook;
use App\Models\JournalEntry;
use App\Models\Loan;
use App\Models\LoanMemo;
use App\Models\LoanSettlement;
use App\Models\Member;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class LoanCancellationBeforeDeliveryTest extends TestCase
{
    use RefreshDatabase;

    private function seedLoanAccountsAndBank(): array
    {
        Account::firstOrCreate(['code' => '1101'], ['name' => 'البنك الأهلي - الحساب الجاري', 'type' => 'asset']);
        Account::firstOrCreate(['code' => '1103'], ['name' => 'سلف وقروض الأعضاء', 'type' => 'asset']);
        Account::firstOrCreate(['code' => '4104'], ['name' => 'عوائد القروض والرسوم الإدارية', 'type' => 'revenue']);

        $bank = Bank::create([
            'name' => 'البنك الأهلي الاختباري',
            'branch' => 'الرئيسي',
            'account_type' => 'جاري',
            'account_number' => '11223344',
            'iban' => 'EG1122334455667788990011',
            'is_active' => true,
        ]);

        $book = Checkbook::create([
            'bank_id' => $bank->id,
            'bank_name' => $bank->name,
            'book_number' => 'BK-CANCEL-01',
            'start_check_number' => '1001',
            'end_check_number' => '1001',
            'total_checks' => 1,
            'status' => 'active',
        ]);

        $check = Check::create([
            'bank_id' => $bank->id,
            'checkbook_id' => $book->id,
            'check_number' => '1001',
            'status' => 'available',
        ]);

        return [$bank, $book, $check];
    }

    private function createCheckerUser(): User
    {
        $role = Role::firstOrCreate(['name' => 'super_admin'], ['display_name' => 'مدير النظام']);
        $perm = Permission::firstOrCreate(['name' => 'loans.manage'], ['display_name' => 'إدارة القروض']);
        $role->permissions()->syncWithoutDetaching([$perm->id]);

        $user = User::factory()->create(['name' => 'المراجع المعتمد']);
        $user->roles()->attach($role->id);

        return $user;
    }

    public function test_cancel_active_loan_before_delivery_with_release_restores_check_and_detaches_memo(): void
    {
        [$bank, $book, $check] = $this->seedLoanAccountsAndBank();

        $maker = User::factory()->create(['name' => 'منشئ الطلب']);
        $checker = $this->createCheckerUser();

        $member = Member::create([
            'national_id' => '28302052100799',
            'name' => 'أحمد عادل للاختبار',
            'birth_date' => '1983-02-05',
            'basic_salary' => 5000,
        ]);

        $memo = LoanMemo::create([
            'serial_number' => '2026-11-999',
            'memo_date' => '2026-11-26',
            'status' => 'draft',
            'created_by' => $maker->id,
        ]);

        $loan = Loan::create([
            'loan_memo_id' => $memo->id,
            'member_id' => $member->id,
            'requested_loan_amount' => 10000,
            'duration_months' => 10,
            'loan_date' => '2026-11-26',
            'total_paid_subscriptions' => 20000,
            'allowed_loan_amount' => 15000,
            'interest_rate' => 0,
            'total_amount_with_interest' => 10000,
            'monthly_installment' => 1000,
            'status' => 'pending',
            'created_by' => $maker->id,
        ]);

        $this->actingAs($checker)->post(route('loans.approve', $loan->id), [
            'payment_method' => 'cheque',
            'checkbook_id' => $book->id,
            'check_number' => '1001',
        ])->assertRedirect();

        $loan->refresh();
        $check->refresh();
        $book->refresh();

        $this->assertSame('active', $loan->status);
        $this->assertSame('issued', $check->status);
        $this->assertSame('exhausted', $book->status);

        // UI renders cancel modal on both loans.index and loans.show before delivery
        $this->actingAs($checker)
            ->get(route('loans.index'))
            ->assertOk()
            ->assertSee('cancelLoanModal'.$loan->id);

        $this->actingAs($checker)
            ->get(route('loans.show', $loan->id))
            ->assertOk()
            ->assertSee('cancelLoanShowModal');

        $je = JournalEntry::where('reference_type', Loan::class)->where('reference_id', $loan->id)->firstOrFail();
        $voucher = Voucher::where('journal_entry_id', $je->id)->firstOrFail();

        // Cancel & delete loan before delivery with check release
        $this->actingAs($checker)
            ->delete(route('loans.destroy', $loan->id), [
                'cancel_mode' => 'delete',
                'check_action' => 'release',
                'cancellation_reason' => 'تراجع العميل وإعادة اختبار اختيار الشيك',
            ])
            ->assertRedirect(route('loans.index'))
            ->assertSessionHas('success');

        $this->assertSoftDeleted('loans', ['id' => $loan->id]);
        $this->assertSame(0, $loan->installments()->count());

        // Check returns cleanly to available & exhausted book reactivates
        $check->refresh();
        $book->refresh();
        $this->assertSame('available', $check->status);
        $this->assertNull($check->payable_id);
        $this->assertNull($check->amount);
        $this->assertSame('active', $book->status);

        // Journal entry reversed, voucher preserved (non-deleted) and tagged
        $this->assertSame('reversed', $je->fresh()->status);
        $this->assertDatabaseHas('vouchers', ['id' => $voucher->id]);
        $this->assertStringContainsString('ملغى بالقيد العكسي', $voucher->fresh()->notes);

        // Memo detached cleanly so draft memo is no longer blocked
        $this->assertSame(0, $memo->loans()->count());
        $this->assertTrue(AuditLog::where('action', 'delete_loan')->where('auditable_id', $loan->id)->exists());
        $this->assertSame(0, Artisan::call('sanad:verify-integrity'));
    }

    public function test_cancel_loan_with_revert_pending_restores_pending_and_blocks_release_after_delivery(): void
    {
        [$bank, $book, $check] = $this->seedLoanAccountsAndBank();

        $maker = User::factory()->create();
        $checker = $this->createCheckerUser();

        $member = Member::create([
            'national_id' => '29409011404688',
            'name' => 'محمد أشرف للاختبار',
            'birth_date' => '1994-09-01',
            'basic_salary' => 4000,
        ]);

        $loan = Loan::create([
            'member_id' => $member->id,
            'requested_loan_amount' => 4500,
            'duration_months' => 9,
            'loan_date' => '2026-11-26',
            'total_paid_subscriptions' => 10000,
            'allowed_loan_amount' => 7500,
            'interest_rate' => 0,
            'total_amount_with_interest' => 4500,
            'monthly_installment' => 500,
            'status' => 'pending',
            'created_by' => $maker->id,
        ]);

        $this->actingAs($checker)->post(route('loans.approve', $loan->id), [
            'payment_method' => 'cheque',
            'checkbook_id' => $book->id,
        ])->assertRedirect();

        // Mark check handed over (delivered): release must be blocked!
        $check->refresh();
        $check->update(['status' => 'handed_over', 'delivery_date' => '2026-11-26']);
        $loan->update(['check_delivery_date' => '2026-11-26']);

        $this->actingAs($checker)
            ->delete(route('loans.destroy', $loan->id), [
                'cancel_mode' => 'revert_pending',
                'check_action' => 'release',
                'cancellation_reason' => 'محاولة غير صالحة بعد التسليم',
            ])
            ->assertSessionHasErrors('error');

        $this->assertSame('active', $loan->fresh()->status);

        // Reset delivery to simulate pre-delivery cancellation with revert_pending
        $check->update(['status' => 'issued', 'delivery_date' => null]);
        $loan->update(['check_delivery_date' => null]);

        $this->actingAs($checker)
            ->delete(route('loans.destroy', $loan->id), [
                'cancel_mode' => 'revert_pending',
                'check_action' => 'release',
                'cancellation_reason' => 'إرجاع للاختبار',
            ])
            ->assertRedirect(route('loans.show', $loan->id))
            ->assertSessionHas('success');

        $loan->refresh();
        $this->assertSame('pending', $loan->status);
        $this->assertNull($loan->check_number);
        $this->assertNull($loan->approved_by);
        $this->assertSame('available', $check->fresh()->status);
        $this->assertSame(0, $loan->installments()->count());
        $this->assertTrue(AuditLog::where('action', 'cancel_loan_to_pending')->where('auditable_id', $loan->id)->exists());
        $this->assertSame(0, Artisan::call('sanad:verify-integrity'));
    }

    public function test_cancel_refinance_loan_restores_settled_old_loan_and_passes_integrity(): void
    {
        [$bank, $book, $check] = $this->seedLoanAccountsAndBank();

        $maker = User::factory()->create();
        $checker = $this->createCheckerUser();

        $member = Member::create([
            'national_id' => '28801011234511',
            'name' => 'عضو إعادة تمويل',
            'birth_date' => '1988-01-01',
            'basic_salary' => 6000,
        ]);

        // Pre-existing active loan #1
        $oldBook = Checkbook::create([
            'bank_id' => $bank->id,
            'bank_name' => $bank->name,
            'book_number' => 'BK-OLD-01',
            'start_check_number' => '2001',
            'end_check_number' => '2001',
            'total_checks' => 1,
            'status' => 'active',
        ]);
        Check::create(['bank_id' => $bank->id, 'checkbook_id' => $oldBook->id, 'check_number' => '2001', 'status' => 'available']);

        $oldLoan = Loan::create([
            'member_id' => $member->id,
            'requested_loan_amount' => 3000,
            'duration_months' => 3,
            'loan_date' => '2026-10-01',
            'total_paid_subscriptions' => 20000,
            'allowed_loan_amount' => 15000,
            'interest_rate' => 0,
            'total_amount_with_interest' => 3000,
            'monthly_installment' => 1000,
            'status' => 'pending',
            'created_by' => $maker->id,
        ]);
        $this->actingAs($checker)->post(route('loans.approve', $oldLoan->id), [
            'payment_method' => 'cheque',
            'checkbook_id' => $oldBook->id,
        ])->assertRedirect();

        // Refinance loan #2
        $newLoan = Loan::create([
            'member_id' => $member->id,
            'requested_loan_amount' => 8000,
            'duration_months' => 8,
            'loan_date' => '2026-11-26',
            'total_paid_subscriptions' => 20000,
            'allowed_loan_amount' => 15000,
            'interest_rate' => 0,
            'total_amount_with_interest' => 8000,
            'monthly_installment' => 1000,
            'status' => 'pending',
            'created_by' => $maker->id,
            'is_refinance' => true,
            'settled_loan_id' => $oldLoan->id,
            'settlement_amount' => 3000,
            'settlement_principal' => 3000,
            'settlement_interest' => 0,
            'settlement_waived_interest' => 0,
            'net_disbursed_amount' => 5000,
        ]);

        $this->actingAs($checker)->post(route('loans.approve', $newLoan->id), [
            'payment_method' => 'cheque',
            'checkbook_id' => $book->id,
        ])->assertRedirect();

        $this->assertSame('completed', $oldLoan->fresh()->status);
        $this->assertSame(0, $oldLoan->fresh()->installments()->where('is_paid', false)->count());
        $this->assertSame(1, LoanSettlement::where('loan_id', $oldLoan->id)->count());

        // Cancel refinance loan before check delivery -> restores old loan & installments
        $this->actingAs($checker)
            ->delete(route('loans.destroy', $newLoan->id), [
                'cancel_mode' => 'delete',
                'check_action' => 'release',
                'cancellation_reason' => 'إلغاء إعادة التمويل قبل التسليم',
            ])
            ->assertRedirect(route('loans.index'))
            ->assertSessionHas('success');

        $this->assertSoftDeleted('loans', ['id' => $newLoan->id]);
        $this->assertSame('active', $oldLoan->fresh()->status);
        $this->assertSame(3, $oldLoan->fresh()->installments()->where('is_paid', false)->count());
        $this->assertSame(0, LoanSettlement::where('loan_id', $oldLoan->id)->count());
        $this->assertSame('available', $check->fresh()->status);
        $this->assertSame(0, Artisan::call('sanad:verify-integrity'));
    }
}
