<?php

namespace Tests\Feature;

use App\Imports\InstallmentsImport;
use App\Models\Account;
use App\Models\Loan;
use App\Models\LoanInstallment;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class LoanInstallmentImportValidationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Account::create(['code' => '1101', 'name' => 'البنك', 'type' => 'asset', 'is_active' => true]);
        Account::create(['code' => '1103', 'name' => 'القروض', 'type' => 'asset', 'is_active' => true]);
        Account::create(['code' => '4104', 'name' => 'إيرادات إدارية', 'type' => 'revenue', 'is_active' => true]);
        Account::create(['code' => '4105', 'name' => 'غرامات تأخير', 'type' => 'revenue', 'is_active' => true]);
    }

    public function test_process_excel_upload_validates_year_and_month(): void
    {
        $admin = $this->createSuperAdmin();
        $this->actingAs($admin);

        // 1. Non-integer target_year
        $response = $this->post(route('loans.installments.process_upload'), [
            'excel_file' => UploadedFile::fake()->create('installments.xlsx', 100),
            'target_year' => 'abc',
            'target_month' => 5,
        ]);
        $response->assertSessionHasErrors(['target_year']);

        // 2. Out of range target_month
        $response2 = $this->post(route('loans.installments.process_upload'), [
            'excel_file' => UploadedFile::fake()->create('installments.xlsx', 100),
            'target_year' => 2026,
            'target_month' => 13,
        ]);
        $response2->assertSessionHasErrors(['target_month']);

        // 3. Out of range target_year
        $response3 = $this->post(route('loans.installments.process_upload'), [
            'excel_file' => UploadedFile::fake()->create('installments.xlsx', 100),
            'target_year' => 1995,
            'target_month' => 1,
        ]);
        $response3->assertSessionHasErrors(['target_year']);
    }

    public function test_installments_import_enforces_maker_checker_check_not_self(): void
    {
        $creator = $this->createSuperAdmin();

        $member = Member::create([
            'national_id' => '29001011234567',
            'name' => 'عضو مقترض',
            'join_date' => '2020-01-01',
            'hiring_date' => '2020-01-01',
            'birth_date' => '1985-01-01',
            'basic_salary' => 5000,
        ]);

        $loan = Loan::create([
            'member_id' => $member->id,
            'total_paid_subscriptions' => 5000,
            'allowed_loan_amount' => 3750,
            'requested_loan_amount' => 1000,
            'loan_amount' => 1000,
            'interest_rate' => 20,
            'duration_months' => 1,
            'total_amount_with_interest' => 1200,
            'monthly_installment' => 1200,
            'loan_date' => '2026-09-01',
            'status' => 'active',
            'created_by' => $creator->id,
        ]);

        $installment = LoanInstallment::create([
            'loan_id' => $loan->id,
            'member_id' => $member->id,
            'installment_number' => 1,
            'due_date' => '2026-09-15',
            'principal_amount' => 1000.00,
            'interest_amount' => 200.00,
            'status' => 'pending',
            'is_paid' => false,
        ]);

        // When creator attempts to import payment for their own loan, it must be rejected (403)
        $this->actingAs($creator);
        $import = new InstallmentsImport(2026, 9);

        $this->expectException(HttpException::class);
        $import->model([
            'national_id' => $member->national_id,
            'amount' => 1200.00,
        ]);
    }

    public function test_installments_import_succeeds_for_different_user(): void
    {
        $creator = $this->createSuperAdmin();
        $otherUser = $this->createSuperAdmin();

        $member = Member::create([
            'national_id' => '29001011234568',
            'name' => 'عضو مقترض 2',
            'join_date' => '2020-01-01',
            'hiring_date' => '2020-01-01',
            'birth_date' => '1985-01-01',
            'basic_salary' => 5000,
        ]);

        $loan = Loan::create([
            'member_id' => $member->id,
            'total_paid_subscriptions' => 5000,
            'allowed_loan_amount' => 3750,
            'requested_loan_amount' => 1000,
            'loan_amount' => 1000,
            'interest_rate' => 20,
            'duration_months' => 1,
            'total_amount_with_interest' => 1200,
            'monthly_installment' => 1200,
            'loan_date' => '2026-09-01',
            'status' => 'active',
            'created_by' => $creator->id,
        ]);

        $installment = LoanInstallment::create([
            'loan_id' => $loan->id,
            'member_id' => $member->id,
            'installment_number' => 1,
            'due_date' => '2026-09-15',
            'principal_amount' => 1000.00,
            'interest_amount' => 200.00,
            'status' => 'pending',
            'is_paid' => false,
        ]);

        // When a different user imports, it succeeds
        $this->actingAs($otherUser);
        $import = new InstallmentsImport(2026, 9);
        $import->model([
            'national_id' => $member->national_id,
            'amount' => 1200.00,
        ]);

        $installment->refresh();
        $this->assertTrue((bool) $installment->is_paid);
        $this->assertSame('paid', $installment->status);
        $this->assertEquals(1200.00, (float) $installment->paid_amount);
    }
}
