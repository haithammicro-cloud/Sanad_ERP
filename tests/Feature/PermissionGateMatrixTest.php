<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Bank;
use App\Models\BenefitClaim;
use App\Models\Check;
use App\Models\Checkbook;
use App\Models\Loan;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PermissionGateMatrixTest extends TestCase
{
    use RefreshDatabase;

    protected function shouldAuthenticate(): bool
    {
        return false;
    }

    protected function setUp(): void
    {
        parent::setUp();

        $account = Account::firstOrCreate(['code' => '1101'], ['name' => 'البنك', 'type' => 'asset', 'is_active' => true]);

        $member = Member::create([
            'name' => 'عضو الصلاحيات',
            'national_id' => '29101010100115',
            'employee_id' => 'EMP-GATE-01',
            'membership_status' => 'active',
            'join_date' => '2015-01-01',
            'hiring_date' => '2010-01-01',
            'birth_date' => '1991-01-01',
            'basic_salary' => 5000,
        ]);

        BenefitClaim::create([
            'id' => 1,
            'member_id' => $member->id,
            'case_type' => 'retirement',
            'reason' => 'بلوغ سن التقاعد',
            'settlement_date' => '2026-09-05',
            'status' => 'pending',
            'calculated_amount' => 1000,
            'rule_version' => 'benefit_rules_2026_v1',
            'snapshot' => ['result' => ['final_benefit' => 1000]],
        ]);

        Loan::create([
            'id' => 1,
            'member_id' => $member->id,
            'total_paid_subscriptions' => 5000,
            'allowed_loan_amount' => 3750,
            'requested_loan_amount' => 1000,
            'loan_amount' => 1000,
            'interest_rate' => 0,
            'duration_months' => 1,
            'total_amount_with_interest' => 1000,
            'monthly_installment' => 1000,
            'loan_date' => '2026-09-01',
            'status' => 'active',
        ]);

        $bank = Bank::create([
            'name' => 'بنك مصر',
            'code' => 'BM01',
            'branch' => 'الفرع الرئيسي',
            'account_number' => 'ACC-001',
            'account_type' => 'current',
            'iban' => 'EG000000000000000000000000001',
            'current_balance' => 100000,
            'account_id' => $account->id,
        ]);

        $checkbook = Checkbook::create([
            'bank_id' => $bank->id,
            'bank_name' => 'بنك مصر',
            'book_number' => 'BK-001',
            'start_check_number' => '1001',
            'end_check_number' => '1100',
            'total_checks' => 100,
            'status' => 'active',
        ]);

        Check::create([
            'id' => 1,
            'bank_id' => $bank->id,
            'checkbook_id' => $checkbook->id,
            'check_number' => '1001',
            'amount' => 500,
            'issue_date' => '2026-09-01',
            'status' => 'issued',
        ]);
    }

    #[DataProvider('permissionGatesProvider')]
    public function test_unauthorized_user_is_forbidden_from_gated_routes(string $permission, string $method, string $uri): void
    {
        $unauthorizedUser = User::factory()->create();

        $response = $this->actingAs($unauthorizedUser)->call($method, $uri);

        $response->assertForbidden();
    }

    public static function permissionGatesProvider(): array
    {
        return [
            'users.manage' => ['users.manage', 'GET', '/settings/users'],
            'journal_entry.create' => ['journal_entry.create', 'GET', '/journal-entries/create'],
            'journal_entry.view' => ['journal_entry.view', 'GET', '/journal-entries'],
            'journal_entry.reverse' => ['journal_entry.reverse', 'POST', '/journal-entries/1/reverse'],
            'journal_entry.delete' => ['journal_entry.delete', 'DELETE', '/journal-entries/1'],
            'accounts.manage' => ['accounts.manage', 'POST', '/accounting/accounts'],
            'audit_logs.view' => ['audit_logs.view', 'GET', '/audit-logs'],
            'forensic_audit.run' => ['forensic_audit.run', 'POST', '/audit-logs/verify-integrity'],
            'bank_reconciliation.view' => ['bank_reconciliation.view', 'GET', '/banks'],
            'bank_reconciliation.manage' => ['bank_reconciliation.manage', 'POST', '/banks/store'],
            'bank_reconciliation.reopen' => ['bank_reconciliation.reopen', 'POST', '/bank-reconciliations/1/reopen'],
            'benefits.view' => ['benefits.view', 'GET', '/benefits/calculate'],
            'benefits.create' => ['benefits.create', 'POST', '/benefits/calculate'],
            'benefits.approve' => ['benefits.approve', 'POST', '/benefits/claims/1/approve'],
            'benefits.pay' => ['benefits.pay', 'POST', '/benefits/claims/1/pay'],
            'checks.issue' => ['checks.issue', 'POST', '/checks/1/replace'],
            'checks.cancel' => ['checks.cancel', 'POST', '/checks/1/cancel'],
            'financial_period.view' => ['financial_period.view', 'GET', '/financial-periods'],
            'financial_period.close' => ['financial_period.close', 'GET', '/financial-periods/1/closing'],
            'financial_period.reopen' => ['financial_period.reopen', 'POST', '/financial-periods/1/reopen'],
            'governance.view' => ['governance.view', 'GET', '/board-members/print'],
            'governance.manage' => ['governance.manage', 'GET', '/board-members/create'],
            'loans.view' => ['loans.view', 'GET', '/loans/installments/download-template'],
            'loans.manage' => ['loans.manage', 'POST', '/loans/installments/upload'],
            'loans.create' => ['loans.create', 'POST', '/loans/memos/store'],
            'loans.approve' => ['loans.approve', 'POST', '/loans/memos/1/approve'],
            'loans.settle' => ['loans.settle', 'POST', '/loans/1/settle'],
            'members.view' => ['members.view', 'GET', '/ajax/members/search'],
            'members.manage' => ['members.manage', 'POST', '/salaries/import'],
            'registers.view' => ['registers.view', 'GET', '/legal-registers'],
            'reports.view' => ['reports.view', 'GET', '/reports'],
            'reports.export' => ['reports.export', 'GET', '/reports/trial-balance/export'],
            'settings.view' => ['settings.view', 'GET', '/settings/organization'],
            'settings.globals.manage' => ['settings.globals.manage', 'POST', '/settings/update'],
            'settings.rules.manage' => ['settings.rules.manage', 'POST', '/settings/organization/store'],
            'settings.studies.manage' => ['settings.studies.manage', 'POST', '/settings/actuarial-studies'],
            'settings.mappings.manage' => ['settings.mappings.manage', 'POST', '/settings/fund/mappings'],
            'settings.signers.manage' => ['settings.signers.manage', 'POST', '/settings/fund/signers'],
            'settings.branding.manage' => ['settings.branding.manage', 'GET', '/branding'],
            'subscriptions.post' => ['subscriptions.post', 'POST', '/payroll-reconciliation/commit'],
            'unpaid_leaves.manage' => ['unpaid_leaves.manage', 'POST', '/unpaid-leaves'],
        ];
    }
}
