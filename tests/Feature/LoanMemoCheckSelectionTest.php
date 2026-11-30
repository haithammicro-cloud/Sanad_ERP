<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Bank;
use App\Models\Check;
use App\Models\Checkbook;
use App\Models\Loan;
use App\Models\LoanMemo;
use App\Models\Member;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class LoanMemoCheckSelectionTest extends TestCase
{
    use RefreshDatabase;

    private function createCheckbookWithChecks(): array
    {
        Account::firstOrCreate(['code' => '1101'], ['name' => 'البنك الأهلي - الحساب الجاري', 'type' => 'asset']);
        Account::firstOrCreate(['code' => '1103'], ['name' => 'سلف وقروض الأعضاء', 'type' => 'asset']);

        $bank = Bank::create([
            'name' => 'البنك الأهلي المصري',
            'branch' => 'الرئيسي',
            'account_type' => 'جاري',
            'account_number' => '991700',
            'iban' => 'EG9917000000000000000001',
            'is_active' => true,
        ]);

        $book = Checkbook::create([
            'bank_id' => $bank->id,
            'bank_name' => $bank->name,
            'book_number' => 'BK-1-035',
            'start_check_number' => '991700393201',
            'end_check_number' => '991700393210',
            'total_checks' => 10,
            'status' => 'active',
        ]);

        $checks = [];
        for ($i = 1; $i <= 10; $i++) {
            $num = '991700393'.str_pad((string) (200 + $i), 3, '0', STR_PAD_LEFT);
            $checks[] = Check::create([
                'bank_id' => $bank->id,
                'checkbook_id' => $book->id,
                'check_number' => $num,
                'status' => 'available',
            ]);
        }

        return [$bank, $book, $checks];
    }

    private function createChecker(): User
    {
        $role = Role::firstOrCreate(['name' => 'super_admin'], ['display_name' => 'مدير النظام']);
        $perm = Permission::firstOrCreate(['name' => 'loans.approve'], ['display_name' => 'اعتماد القروض']);
        $role->permissions()->syncWithoutDetaching([$perm->id]);

        $user = User::factory()->create(['name' => 'معتمد المذكرة']);
        $user->roles()->attach($role->id);

        return $user;
    }

    public function test_memo_approval_supports_per_loan_check_selection_and_blocks_duplicates(): void
    {
        [$bank, $book] = $this->createCheckbookWithChecks();
        $maker = User::factory()->create();
        $checker = $this->createChecker();

        $m1 = Member::create(['national_id' => '28302052100701', 'name' => 'أحمد عادل اختبار', 'birth_date' => '1983-02-05', 'basic_salary' => 5000]);
        $m2 = Member::create(['national_id' => '29409011404602', 'name' => 'محمد أشرف اختبار', 'birth_date' => '1994-09-01', 'basic_salary' => 4500]);

        $memo = LoanMemo::create([
            'serial_number' => '2026-11-008',
            'memo_date' => '2026-11-26',
            'status' => 'draft',
            'created_by' => $maker->id,
        ]);

        $loan1 = Loan::create([
            'loan_memo_id' => $memo->id,
            'member_id' => $m1->id,
            'requested_loan_amount' => 17500,
            'duration_months' => 10,
            'loan_date' => '2026-11-26',
            'total_paid_subscriptions' => 30000,
            'allowed_loan_amount' => 22500,
            'interest_rate' => 0,
            'total_amount_with_interest' => 17500,
            'monthly_installment' => 1750,
            'status' => 'pending',
            'created_by' => $maker->id,
        ]);

        $loan2 = Loan::create([
            'loan_memo_id' => $memo->id,
            'member_id' => $m2->id,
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

        // Approvals page shows per-loan selectors and start-check select
        $this->actingAs($checker)
            ->get(route('loans.approvals'))
            ->assertOk()
            ->assertSee("loan_checks[{$loan1->id}]")
            ->assertSee("loan_checks[{$loan2->id}]")
            ->assertSee('991700393201');

        // Duplicate check selection across two loans inside memo must fail cleanly
        $this->actingAs($checker)
            ->post(route('loans.memos.approve', $memo->id), [
                'payment_method' => 'cheque',
                'checkbook_id' => $book->id,
                'loan_checks' => [
                    $loan1->id => '991700393204',
                    $loan2->id => '991700393204',
                ],
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame('draft', $memo->fresh()->status);

        // Assign distinct custom check numbers (supporting both full number & suffix)
        $this->actingAs($checker)
            ->post(route('loans.memos.approve', $memo->id), [
                'payment_method' => 'cheque',
                'checkbook_id' => $book->id,
                'loan_checks' => [
                    $loan1->id => '991700393205',
                    $loan2->id => '393208',
                ],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('approved', $memo->fresh()->status);
        $this->assertSame('991700393205', $loan1->fresh()->check_number);
        $this->assertSame('991700393208', $loan2->fresh()->check_number);
        $this->assertSame('available', Check::where('check_number', '991700393201')->value('status'));
        $this->assertSame('issued', Check::where('check_number', '991700393205')->value('status'));
        $this->assertSame('issued', Check::where('check_number', '991700393208')->value('status'));
        $this->assertSame(0, Artisan::call('sanad:verify-integrity'));
    }

    public function test_memo_approval_start_check_suffix_matches_exact_check_and_respects_manual_policy(): void
    {
        [$bank, $book] = $this->createCheckbookWithChecks();
        $maker = User::factory()->create();
        $checker = $this->createChecker();

        $m1 = Member::create(['national_id' => '28302052100711', 'name' => 'عضو بداية شيك 1', 'birth_date' => '1983-02-05', 'basic_salary' => 5000]);
        $m2 = Member::create(['national_id' => '29409011404612', 'name' => 'عضو بداية شيك 2', 'birth_date' => '1994-09-01', 'basic_salary' => 4500]);

        $memo = LoanMemo::create([
            'serial_number' => '2026-11-009',
            'memo_date' => '2026-11-26',
            'status' => 'draft',
            'created_by' => $maker->id,
        ]);

        $loan1 = Loan::create([
            'loan_memo_id' => $memo->id,
            'member_id' => $m1->id,
            'requested_loan_amount' => 5000,
            'duration_months' => 5,
            'loan_date' => '2026-11-26',
            'total_paid_subscriptions' => 20000,
            'allowed_loan_amount' => 15000,
            'interest_rate' => 0,
            'total_amount_with_interest' => 5000,
            'monthly_installment' => 1000,
            'status' => 'pending',
            'created_by' => $maker->id,
        ]);

        $loan2 = Loan::create([
            'loan_memo_id' => $memo->id,
            'member_id' => $m2->id,
            'requested_loan_amount' => 6000,
            'duration_months' => 6,
            'loan_date' => '2026-11-26',
            'total_paid_subscriptions' => 20000,
            'allowed_loan_amount' => 15000,
            'interest_rate' => 0,
            'total_amount_with_interest' => 6000,
            'monthly_installment' => 1000,
            'status' => 'pending',
            'created_by' => $maker->id,
        ]);

        // Disabling manual selection policy blocks non-sequential check choice
        Setting::updateOrCreate(
            ['key' => 'enable_manual_check_selection'],
            ['value' => '0', 'display_name' => 'السماح بالتحديد اليدوي للشيكات']
        );

        $this->actingAs($checker)
            ->post(route('loans.memos.approve', $memo->id), [
                'payment_method' => 'cheque',
                'checkbook_id' => $book->id,
                'start_check_number' => '393204',
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        // Enabling manual selection allows starting from suffix 393204 -> 991700393204, 991700393205
        Setting::updateOrCreate(
            ['key' => 'enable_manual_check_selection'],
            ['value' => '1', 'display_name' => 'السماح بالتحديد اليدوي للشيكات']
        );

        $this->actingAs($checker)
            ->post(route('loans.memos.approve', $memo->id), [
                'payment_method' => 'cheque',
                'checkbook_id' => $book->id,
                'start_check_number' => '393204',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('991700393204', $loan1->fresh()->check_number);
        $this->assertSame('991700393205', $loan2->fresh()->check_number);
        $this->assertSame(0, Artisan::call('sanad:verify-integrity'));
    }

    public function test_reverting_loan_from_approved_memo_restores_memo_to_draft_and_keeps_link(): void
    {
        [$bank, $book] = $this->createCheckbookWithChecks();
        $maker = User::factory()->create();
        $checker = $this->createChecker();

        $m1 = Member::create(['national_id' => '28302052100751', 'name' => 'عضو مذكرة مرتجع 1', 'birth_date' => '1983-02-05', 'basic_salary' => 5000]);
        $m2 = Member::create(['national_id' => '29409011404652', 'name' => 'عضو مذكرة مرتجع 2', 'birth_date' => '1994-09-01', 'basic_salary' => 4500]);

        $memo = LoanMemo::create([
            'serial_number' => '2026-11-099',
            'memo_date' => '2026-11-26',
            'status' => 'draft',
            'created_by' => $maker->id,
        ]);

        $loan1 = Loan::create([
            'loan_memo_id' => $memo->id,
            'member_id' => $m1->id,
            'requested_loan_amount' => 5000,
            'duration_months' => 5,
            'loan_date' => '2026-11-26',
            'total_paid_subscriptions' => 20000,
            'allowed_loan_amount' => 15000,
            'interest_rate' => 0,
            'total_amount_with_interest' => 5000,
            'monthly_installment' => 1000,
            'status' => 'pending',
            'created_by' => $maker->id,
        ]);

        $loan2 = Loan::create([
            'loan_memo_id' => $memo->id,
            'member_id' => $m2->id,
            'requested_loan_amount' => 6000,
            'duration_months' => 6,
            'loan_date' => '2026-11-26',
            'total_paid_subscriptions' => 20000,
            'allowed_loan_amount' => 15000,
            'interest_rate' => 0,
            'total_amount_with_interest' => 6000,
            'monthly_installment' => 1000,
            'status' => 'pending',
            'created_by' => $maker->id,
        ]);

        $this->actingAs($checker)
            ->post(route('loans.memos.approve', $memo->id), [
                'payment_method' => 'cheque',
                'checkbook_id' => $book->id,
            ])
            ->assertRedirect();

        $this->assertSame('approved', $memo->fresh()->status);

        // Revert both loans to pending -> memo returns cleanly to draft WITH both loans attached
        $this->actingAs($checker)->delete(route('loans.destroy', $loan1->id), [
            'cancel_mode' => 'revert_pending',
            'check_action' => 'release',
            'cancellation_reason' => 'تغيير رقم الشيك',
        ])->assertRedirect();

        $this->assertSame('draft', $memo->fresh()->status);
        $this->assertSame($memo->id, $loan1->fresh()->loan_memo_id);

        $this->actingAs($checker)->delete(route('loans.destroy', $loan2->id), [
            'cancel_mode' => 'revert_pending',
            'check_action' => 'release',
            'cancellation_reason' => 'تغيير رقم الشيك',
        ])->assertRedirect();

        $this->assertSame('draft', $memo->fresh()->status);
        $this->assertNull($memo->fresh()->approved_at);
        $this->assertSame(2, $memo->fresh()->loans()->count());

        // Re-approve memo with new check numbers!
        $this->actingAs($checker)->post(route('loans.memos.approve', $memo->id), [
            'payment_method' => 'cheque',
            'checkbook_id' => $book->id,
            'loan_checks' => [
                $loan1->id => '991700393207',
                $loan2->id => '991700393209',
            ],
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertSame('approved', $memo->fresh()->status);
        $this->assertSame('991700393207', $loan1->fresh()->check_number);
        $this->assertSame('991700393209', $loan2->fresh()->check_number);
        $this->assertSame(0, Artisan::call('sanad:verify-integrity'));
    }
}
