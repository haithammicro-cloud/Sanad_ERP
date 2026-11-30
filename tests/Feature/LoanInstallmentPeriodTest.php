<?php

namespace Tests\Feature;

use App\Enums\InstallmentStatus;
use App\Models\Account;
use App\Models\FinancialPeriod;
use App\Models\Loan;
use App\Models\LoanInstallment;
use App\Models\Member;
use App\Models\MonthlyClosing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoanInstallmentPeriodTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_ln_01_installment_collection_in_closed_period_is_rejected(): void
    {
        $superRole = \App\Models\Role::firstOrCreate(['name' => 'super_admin'], ['slug' => 'super_admin']);
        $user = User::factory()->create();
        $user->roles()->syncWithoutDetaching([$superRole->id]);

        $member = Member::create([
            'national_id' => '29001011234501',
            'name' => 'عضو اختبار أقساط 1',
            'birth_date' => '1985-05-05',
        ]);

        $loan = Loan::create([
            'member_id' => $member->id,
            'requested_loan_amount' => 1000,
            'duration_months' => 2,
            'loan_date' => '2026-01-01',
            'status' => 'active',
            'total_amount_with_interest' => 1000,
            'monthly_installment' => 500,
            'total_paid_subscriptions' => 0,
            'allowed_loan_amount' => 1000,
            'interest_rate' => 0.0,
            'created_by' => User::factory()->create()->id, // different user
        ]);

        $installment = LoanInstallment::create([
            'loan_id' => $loan->id,
            'member_id' => $member->id,
            'installment_number' => 1,
            'due_date' => '2026-01-01',
            'principal_amount' => 500,
            'interest_amount' => 0,
            'status' => 'pending',
            'is_paid' => 0,
        ]);

        // Close January 2026
        MonthlyClosing::create([
            'year' => 2026,
            'month' => 1,
            'starts_at' => '2026-01-01',
            'ends_at' => '2026-01-31',
            'closed_at' => '2026-02-01 00:00:00',
            'closed_by' => $user->id,
            'status' => 'closed',
        ]);

        // Attempt to collect installment for January 2026
        $response = $this->actingAs($user)->post(route('loans.installments.update', $installment->id), [
            'is_paid' => 1,
            'paid_at' => '2026-01-15',
            'paid_amount' => '500.00',
        ]);

        $response->assertSessionHasErrors(['date']);
        $installment->refresh();
        $this->assertEquals(0, $installment->is_paid);
        $this->assertNull($installment->journal_entry_id);
    }

    public function test_ln_01_installment_collection_in_open_period_succeeds(): void
    {
        $superRole = \App\Models\Role::firstOrCreate(['name' => 'super_admin'], ['slug' => 'super_admin']);
        $checker = User::factory()->create();
        $checker->roles()->syncWithoutDetaching([$superRole->id]);
        $maker = User::factory()->create();
        $maker->roles()->syncWithoutDetaching([$superRole->id]);

        $member = Member::create([
            'national_id' => '29001011234502',
            'name' => 'عضو اختبار أقساط 2',
            'birth_date' => '1985-05-05',
        ]);

        $loan = Loan::create([
            'member_id' => $member->id,
            'requested_loan_amount' => 1000,
            'duration_months' => 2,
            'loan_date' => '2026-05-01',
            'status' => 'active',
            'total_amount_with_interest' => 1000,
            'monthly_installment' => 500,
            'total_paid_subscriptions' => 0,
            'allowed_loan_amount' => 1000,
            'interest_rate' => 0.0,
            'created_by' => $maker->id,
        ]);

        $installment = LoanInstallment::create([
            'loan_id' => $loan->id,
            'member_id' => $member->id,
            'installment_number' => 1,
            'due_date' => '2026-05-01',
            'principal_amount' => 500,
            'interest_amount' => 0,
            'status' => 'pending',
            'is_paid' => 0,
        ]);

        $response = $this->actingAs($checker)->post(route('loans.installments.update', $installment->id), [
            'is_paid' => 1,
            'paid_at' => '2026-05-15',
            'paid_amount' => '500.00',
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $installment->refresh();
        $this->assertEquals(1, $installment->is_paid);
        $this->assertNotNull($installment->journal_entry_id);
    }
}
