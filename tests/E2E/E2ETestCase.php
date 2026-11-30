<?php

namespace Tests\E2E;

use App\Models\Account;
use App\Models\AuditLog;
use App\Models\Bank;
use App\Models\BankStatement;
use App\Models\BankStatementLine;
use App\Models\BenefitClaim;
use App\Models\Check;
use App\Models\Checkbook;
use App\Models\FinancialPeriod;
use App\Models\JournalEntry;
use App\Models\JournalEntryLine;
use App\Models\Loan;
use App\Models\Member;
use App\Models\MemberSalary;
use App\Models\MemberUnpaidLeave;
use App\Models\MonthlySubscription;
use App\Models\Permission;
use App\Models\Role;
use App\Models\SalaryUpdate;
use App\Models\Setting;
use App\Models\User;
use App\Services\PensionableWageRuleService;
use Database\Seeders\AccountSeeder;
use Database\Seeders\ActuarialSettingSeeder;
use Database\Seeders\ActuarialStudySeeder;
use Database\Seeders\BenefitTypeSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

abstract class E2ETestCase extends TestCase
{
    use RefreshDatabase;

    protected Account $defaultBankAccount;

    protected Bank $primaryBank;

    protected Checkbook $primaryCheckbook;

    protected User $maker;

    protected User $checker;

    protected User $treasury;

    protected User $bankReviewer;

    protected User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        // Seed statutory chart of accounts, actuarial studies (1..14), exit percentages, contribution rates, and benefit types
        (new AccountSeeder)->run();
        (new ActuarialStudySeeder)->run();
        (new ActuarialSettingSeeder)->run();
        (new BenefitTypeSeeder)->run();

        // Ensure default settings align with Decision 548/1994
        Setting::updateOrCreate(['key' => 'loan_delay_penalty_percentage'], ['value' => '5', 'display_name' => 'نسبة غرامة التأخير', 'type' => 'decimal']);
        Setting::updateOrCreate(['key' => 'loan_delay_rate'], ['value' => '12.5', 'display_name' => 'معدل عائد الاستثمار السنوي', 'type' => 'decimal']);
        Setting::updateOrCreate(['key' => 'loan_interest_rate'], ['value' => '12.5', 'display_name' => 'معدل الفائدة السنوي للقروض', 'type' => 'decimal']);
        Setting::updateOrCreate(['key' => 'loan_max_duration_months'], ['value' => '36', 'display_name' => 'أقصى مدة للقرض بالشهور', 'type' => 'integer']);
        Setting::updateOrCreate(['key' => 'max_loan_percentage_member'], ['value' => '75', 'display_name' => 'الحد الأقصى للقرض من الاشتراكات', 'type' => 'decimal']);

        // Open financial periods for 2025 & 2026
        foreach ([2025, 2026] as $year) {
            FinancialPeriod::firstOrCreate(
                ['year' => $year],
                [
                    'starts_at' => "{$year}-01-01",
                    'ends_at' => "{$year}-12-31",
                    'status' => 'open',
                ]
            );
        }

        // Ensure active pensionable wage rule exists (latest_effective)
        app(PensionableWageRuleService::class)->ruleAsOf('2026-01-02');

        // Default Bank explicitly bound to account 1101 + non-HIST-DEFAULT checkbook with available leaves
        $this->defaultBankAccount = Account::where('code', '1101')->firstOrFail();

        $this->primaryBank = Bank::create([
            'name' => 'البنك الأهلي المصري',
            'branch' => 'الفرع الرئيسي',
            'account_type' => 'جاري',
            'account_number' => 'E2E-BANK-001',
            'iban' => 'EG1000000000000000000000001',
            'account_id' => $this->defaultBankAccount->id,
            'current_balance' => 10000000.00,
            'is_active' => true,
        ]);

        $this->primaryCheckbook = $this->createCheckbookWithLeaves(
            $this->primaryBank,
            'BK-E2E-PRIMARY',
            array_map(fn (int $n) => (string) $n, range(1001, 1030))
        );

        // Distinct operational actors for Maker-Checker isolation
        $this->maker = $this->createSuperAdmin(['name' => 'E2E Maker']);
        $this->checker = $this->createSuperAdmin(['name' => 'E2E Checker']);
        $this->treasury = $this->createSuperAdmin(['name' => 'E2E Treasury']);
        $this->bankReviewer = $this->createSuperAdmin(['name' => 'E2E Bank Reviewer']);
        $this->superAdmin = $this->createSuperAdmin(['name' => 'E2E Super Admin']);

        $this->actingAs($this->maker);
    }

    /**
     * Create Member 581 (بدر أحمد محمود إبراهيم) with exact ORIGINAL_REQUEST.md salary batches and optional unpaid leave.
     */
    protected function createMember581Fixture(bool $withUnpaidLeave = true, bool $withBatch9Future = false): Member
    {
        $member = Member::create([
            'code' => '581',
            'employee_id' => '581',
            'national_id' => '26601022401493',
            'name' => 'بدر احمد محمود ابراهيم',
            'birth_date' => '1966-01-02',
            'hiring_date' => '1995-12-02',
            'join_date' => '1996-08-01',
            'retirement_date' => '2026-01-02',
            'basic_salary' => 3575.27,
            'is_founder' => false,
            'status' => 'active',
        ]);

        // Batch 5: 3,140.34 (Decision 2278 / 2024, approved 2024-09-19, effective 2024-06-05..2024-12-31)
        $su5 = SalaryUpdate::create([
            'title' => 'الأجر الوظيفي في 01-07-2023',
            'salary_date' => '2023-07-01',
            'effective_date' => '2024-06-05',
            'approval_date' => '2024-09-19',
            'decision_number' => '2278 لسنة 2024',
            'total_members' => 1,
            'status' => 'active',
        ]);
        MemberSalary::create([
            'member_id' => $member->id,
            'salary_update_id' => $su5->id,
            'title' => 'الأجر الوظيفي في 01-07-2023',
            'basic_salary' => 3140.34,
            'salary_date' => '2023-07-01',
            'effective_date' => '2024-06-05',
            'effective_from' => '2024-06-05',
            'effective_to' => '2024-12-31',
        ]);

        // Batch 6: 3,234.55 (Decision 15 / 2026, approved 2026-01-06, effective 2025-01-01..2025-07-29)
        $su6 = SalaryUpdate::create([
            'title' => 'الأجر الوظيفي في 01-07-2023 + 3%',
            'salary_date' => '2025-01-01',
            'effective_date' => '2025-01-01',
            'approval_date' => '2026-01-06',
            'decision_number' => '15 لسنة 2026',
            'total_members' => 1,
            'status' => 'active',
        ]);
        MemberSalary::create([
            'member_id' => $member->id,
            'salary_update_id' => $su6->id,
            'title' => 'الأجر الوظيفي في 01-07-2023 + 3%',
            'basic_salary' => 3234.55,
            'salary_date' => '2025-01-01',
            'effective_date' => '2025-01-01',
            'effective_from' => '2025-01-01',
            'effective_to' => '2025-07-29',
        ]);

        // Batch 7: 3,454.37 (Decision 691 / 2026, approved 2026-03-09, effective 2025-07-30..2025-12-31)
        $su7 = SalaryUpdate::create([
            'title' => 'الأجر الوظيفي في 01-07-2024',
            'salary_date' => '2024-07-01',
            'effective_date' => '2025-07-30',
            'approval_date' => '2026-03-09',
            'decision_number' => '691 لسنة 2026',
            'total_members' => 1,
            'status' => 'active',
        ]);
        MemberSalary::create([
            'member_id' => $member->id,
            'salary_update_id' => $su7->id,
            'title' => 'الأجر الوظيفي في 01-07-2024',
            'basic_salary' => 3454.37,
            'salary_date' => '2024-07-01',
            'effective_date' => '2025-07-30',
            'effective_from' => '2025-07-30',
            'effective_to' => '2025-12-31',
        ]);

        // Batch 8: 3,575.27 (Decision 691 / 2026, approved 2026-03-09, effective 2026-01-01..2026-12-31)
        $su8 = SalaryUpdate::create([
            'title' => 'الأجر الوظيفي في 01-07-2024 + 3.5%',
            'salary_date' => '2026-01-01',
            'effective_date' => '2026-01-01',
            'approval_date' => '2026-03-09',
            'decision_number' => '691 لسنة 2026',
            'total_members' => 1,
            'status' => 'active',
        ]);
        MemberSalary::create([
            'member_id' => $member->id,
            'salary_update_id' => $su8->id,
            'title' => 'الأجر الوظيفي في 01-07-2024 + 3.5%',
            'basic_salary' => 3575.27,
            'salary_date' => '2026-01-01',
            'effective_date' => '2026-01-01',
            'effective_from' => '2026-01-01',
            'effective_to' => '2026-12-31',
        ]);

        if ($withBatch9Future) {
            $su9 = SalaryUpdate::create([
                'title' => 'الأجر الوظيفي المستقبلي 2027',
                'salary_date' => '2027-01-01',
                'effective_date' => '2027-01-01',
                'approval_date' => null,
                'decision_number' => null,
                'total_members' => 1,
                'status' => 'active',
            ]);
            MemberSalary::create([
                'member_id' => $member->id,
                'salary_update_id' => $su9->id,
                'title' => 'الأجر الوظيفي المستقبلي 2027',
                'basic_salary' => 3700.40,
                'salary_date' => '2027-01-01',
                'effective_date' => '2027-01-01',
                'effective_from' => '2027-01-01',
                'effective_to' => null,
            ]);
        }

        if ($withUnpaidLeave) {
            MemberUnpaidLeave::create([
                'member_id' => $member->id,
                'request_number' => 'UL-581-2025',
                'leave_type' => 'إجازة خاصة بدون مرتب',
                'start_date' => '2025-05-08',
                'end_date' => '2025-08-08',
                'months_count' => 3,
                'basic_salary' => 3234.55,
                'contribution_percentage' => 18.00,
                'monthly_subscription_amount' => 582.22,
                'base_amount' => 1786.23,
                'has_delay_penalty' => true,
                'delay_penalty_rate' => 5.00,
                'delay_penalty_amount' => 89.31,
                'has_investment_return' => true,
                'investment_return_rate' => 12.50,
                'investment_return_amount' => 55.82,
                'total_required_amount' => 1931.36,
                'paid_amount' => 0.00,
                'remaining_amount' => 1931.36,
                'payment_status' => 'unpaid',
            ]);
        }

        return $member;
    }

    /**
     * Create a Bank with an explicit GL Account (required in multi-bank setups).
     *
     * @return array{bank: Bank, account: Account}
     */
    protected function createBankWithAccount(
        string $name,
        string $accountCode,
        string $accountNumber,
        float $balance = 5000000.00
    ): array {
        $parent = Account::where('code', '1101')->first();
        $account = Account::firstOrCreate(
            ['code' => $accountCode],
            [
                'name' => $name,
                'type' => 'asset',
                'parent_id' => $parent?->id,
                'is_active' => true,
            ]
        );

        $bank = Bank::create([
            'name' => $name,
            'branch' => 'فرع الاختبار',
            'account_type' => 'جاري',
            'account_number' => $accountNumber,
            'iban' => 'EG'.str_pad(preg_replace('/\D/', '', $accountNumber) ?: '99', 24, '0', STR_PAD_LEFT),
            'account_id' => $account->id,
            'current_balance' => $balance,
            'is_active' => true,
        ]);

        return ['bank' => $bank, 'account' => $account];
    }

    /**
     * Create an active Checkbook populated with available check leaves.
     *
     * @param  array<int, string>  $checkNumbers
     */
    protected function createCheckbookWithLeaves(Bank $bank, string $bookNumber, array $checkNumbers): Checkbook
    {
        $checkbook = Checkbook::create([
            'bank_id' => $bank->id,
            'bank_name' => $bank->name,
            'book_number' => $bookNumber,
            'start_check_number' => (string) $checkNumbers[0],
            'end_check_number' => (string) $checkNumbers[count($checkNumbers) - 1],
            'total_checks' => count($checkNumbers),
            'status' => 'active',
        ]);

        foreach ($checkNumbers as $num) {
            Check::create([
                'bank_id' => $bank->id,
                'checkbook_id' => $checkbook->id,
                'check_number' => (string) $num,
                'status' => 'available',
                'amount' => 0,
            ]);
        }

        return $checkbook;
    }

    /**
     * Create a non-super_admin user with explicit permissions from config/permissions.php.
     *
     * @param  array<int, string>  $permissionNames
     */
    protected function createUserWithPermissions(array $permissionNames, ?string $roleName = null): User
    {
        (new RolePermissionSeeder)->run();

        $roleKey = $roleName ?: 'e2e_role_'.uniqid();
        $role = Role::firstOrCreate(['name' => $roleKey], ['display_name' => $roleKey]);

        $permIds = [];
        foreach ($permissionNames as $name) {
            $perm = Permission::firstOrCreate(
                ['name' => $name],
                ['display_name' => $name, 'group' => 'e2e']
            );
            $permIds[] = $perm->id;
        }

        $role->permissions()->sync($permIds);

        $user = User::factory()->create();
        $user->roles()->sync([$role->id]);
        $user->flushCachedPermissions();

        return $user;
    }

    /**
     * Create and pay a standard BenefitClaim via HTTP routes using separate Maker, Checker, and Treasury users.
     */
    protected function createAndPayStandardBenefitClaim(
        Member $member,
        string $settlementDate = '2026-02-01',
        string $paymentDate = '2026-02-10',
        ?Checkbook $checkbook = null,
        string $reason = 'بلوغ سن التقاعد القانوني',
        array $storeOverrides = []
    ): BenefitClaim {
        $checkbook = $checkbook ?? $this->primaryCheckbook;

        $this->actingAs($this->maker)
            ->post(route('benefits.claims.store'), array_merge([
                'member_id' => $member->id,
                'reason' => $reason,
                'settlement_date' => $settlementDate,
            ], $storeOverrides))
            ->assertRedirect();

        $claim = BenefitClaim::where('member_id', $member->id)->latest('id')->firstOrFail();

        $this->actingAs($this->checker)
            ->post(route('benefits.claims.approve', $claim), [
                'confirm_resources_verified' => 1,
            ])
            ->assertRedirect();

        $this->actingAs($this->treasury)
            ->post(route('benefits.claims.pay', $claim), [
                'payment_method' => 'cheque',
                'checkbook_id' => $checkbook->id,
                'payment_date' => $paymentDate,
            ])
            ->assertRedirect();

        return $claim->fresh(['checks', 'voucher', 'benefitVoucher']);
    }

    /**
     * Seed paid monthly subscriptions so a member qualifies for a Loan and create + approve it via HTTP.
     */
    protected function createAndApproveLoanViaHttp(
        Member $member,
        float $loanAmount = 30000.00,
        int $durationMonths = 12,
        string $loanDate = '2026-03-01',
        ?Checkbook $checkbook = null,
        ?User $approver = null
    ): Loan {
        $checkbook = $checkbook ?? $this->primaryCheckbook;

        // Ensure paid subscriptions >= 40,000 so 75% allows 30,000
        $subAmount = max(50000.00, $loanAmount * 2);
        $subJe = app(\App\Services\AccountingService::class)->createJournalEntry(
            date: '2026-01-31',
            description: "سداد اشتراكات شهر 2026/01 للعضو {$member->name}",
            lines: [
                [
                    'account_id' => $this->defaultBankAccount->id,
                    'debit' => $subAmount,
                    'credit' => 0,
                    'memo' => "تحصيل اشتراك العضو {$member->name}",
                ],
                [
                    'account_id' => Account::where('code', '4101')->value('id') ?? $this->defaultBankAccount->id,
                    'debit' => 0,
                    'credit' => $subAmount,
                    'memo' => "إيرادات اشتراكات العضو {$member->name}",
                ],
            ],
            referenceType: Member::class,
            referenceId: $member->id,
            createdBy: $this->superAdmin->id
        );

        MonthlySubscription::create([
            'member_id' => $member->id,
            'month' => 1,
            'year' => 2026,
            'basic_salary' => $member->basic_salary ?: 5000,
            'deduction_percentage' => 7.0,
            'subscription_amount' => $subAmount,
            'is_paid' => true,
            'paid_at' => '2026-01-31',
            'journal_entry_id' => $subJe->id,
        ]);

        $this->actingAs($this->maker)
            ->post(route('loans.store'), [
                'member_id' => $member->id,
                'requested_loan_amount' => $loanAmount,
                'duration_months' => $durationMonths,
                'loan_date' => $loanDate,
            ])
            ->assertRedirect();

        $loan = Loan::where('member_id', $member->id)->latest('id')->firstOrFail();

        $this->actingAs($approver ?? $this->superAdmin)
            ->post(route('loans.approve', $loan->id), [
                'payment_method' => 'cheque',
                'checkbook_id' => $checkbook->id,
                'return_to_loan' => 1,
            ])
            ->assertRedirect();

        return $loan->fresh(['checks', 'installments']);
    }

    /**
     * Create an open BankStatement with a single withdrawal line for a given check.
     */
    protected function createBankStatementLineForCheck(
        Check $check,
        string $transactionDate = '2026-03-15',
        ?Bank $bank = null,
        string $statementNumber = null
    ): BankStatementLine {
        $bank = $bank ?? $check->bank;
        $statementNumber = $statementNumber ?: 'STMT-'.uniqid();

        $statement = BankStatement::create([
            'bank_id' => $bank->id,
            'statement_number' => $statementNumber,
            'start_date' => substr($transactionDate, 0, 7).'-01',
            'end_date' => date('Y-m-t', strtotime($transactionDate)),
            'opening_balance' => 1000000.00,
            'closing_balance' => 1000000.00 - (float) $check->amount,
            'status' => 'open',
        ]);

        return BankStatementLine::create([
            'bank_statement_id' => $statement->id,
            'bank_id' => $bank->id,
            'transaction_date' => $transactionDate,
            'description' => "صرف شيك رقم {$check->check_number}",
            'reference_number' => $check->check_number,
            'withdrawal' => (float) $check->amount,
            'deposit' => 0.00,
            'is_reconciled' => false,
        ]);
    }

    /**
     * Assert that an expected M2 / feature route is registered before invoking route(...).
     */
    protected function assertRouteRegistered(string $routeName, string $contractContext = ''): void
    {
        $this->assertTrue(
            Route::has($routeName),
            "Missing route contract [{$routeName}]" . ($contractContext ? " ({$contractContext})" : '') . '. Waiting on M2 5-stage cheque lifecycle routes.'
        );
    }

    /**
     * Assert that an HTTP request was cleanly rejected (HTTP 422, session flash 'error', or ValidationException 'errors').
     */
    protected function assertRejection(TestResponse $response, string $message = 'Expected request to be rejected.'): void
    {
        $this->assertTrue(
            $response->getStatusCode() === 422 || session()->has('error') || session()->has('errors'),
            $message." (Actual HTTP status: {$response->getStatusCode()})"
        );
    }

    /**
     * Assert global and per-entry Double-Entry Trial Balance invariant (SUM Debit == SUM Credit) via bcmath.
     */
    protected function assertTrialBalanceBalanced(): void
    {
        $totalDebit = number_format((float) JournalEntryLine::sum('debit'), 4, '.', '');
        $totalCredit = number_format((float) JournalEntryLine::sum('credit'), 4, '.', '');

        $this->assertSame(
            0,
            bccomp($totalDebit, $totalCredit, 4),
            "Trial balance mismatch! Total Debit ({$totalDebit}) !== Total Credit ({$totalCredit})."
        );

        $unbalanced = DB::table('journal_entry_lines')
            ->select('journal_entry_id', DB::raw('SUM(debit) as deb'), DB::raw('SUM(credit) as crd'))
            ->groupBy('journal_entry_id')
            ->get()
            ->filter(fn ($row) => bccomp(number_format((float) $row->deb, 4, '.', ''), number_format((float) $row->crd, 4, '.', ''), 4) !== 0);

        $this->assertCount(0, $unbalanced, 'Found unbalanced individual journal entries: '.$unbalanced->pluck('journal_entry_id')->implode(', '));
    }

    /**
     * Assert zero physical deletions occurred on JournalEntry (AGENTS.md §2.أ.1).
     */
    protected function assertNoPhysicalDeleteOnLedger(): void
    {
        $deletedJeLogs = AuditLog::where('auditable_type', JournalEntry::class)
            ->where('action', 'deleted')
            ->count();

        $this->assertSame(0, $deletedJeLogs, 'AGENTS.md violation: physical DELETE detected on JournalEntry!');
    }
}
