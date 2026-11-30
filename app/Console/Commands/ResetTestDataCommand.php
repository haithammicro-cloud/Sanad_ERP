<?php

namespace App\Console\Commands;

use App\Models\Account;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

class ResetTestDataCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sanad:reset-test-data
                            {--username= : Admin username for confirmation}
                            {--password= : Admin password for confirmation}
                            {--force : Execute without extra confirmation}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Reset operational tables and journal entries to zero while preserving all settings, themes, users, and chart of accounts';

    /**
     * Operational & transaction tables to truncate
     */
    protected array $tablesToTruncate = [
        'journal_entry_lines',
        'journal_entries',
        'bank_statement_lines',
        'bank_statements',
        'claim_payments',
        'membership_claims',
        'benefit_vouchers',
        'benefit_claims',
        'loan_settlements',
        'loan_installments',
        'loans',
        'loan_memos',
        'monthly_subscriptions',
        'member_subscription_enrollments',
        'member_salaries',
        'salary_updates',
        'members',
        'voucher_items',
        'vouchers',
        'checks',
        'checkbooks',
        'investments',
        'monthly_closings',
        'financial_periods',
        'complaints',
        'lawsuits',
        'meeting_minutes',
        'attachments',
        'audit_logs',
    ];

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('======================================================================');
        $this->info('  SANAD 4 - SAFE DATABASE RESET UTILITY (TESTING MODE)');
        $this->info('  Preserves: Settings, Themes, Users, Roles & Chart of Accounts');
        $this->info('  Resets:    Members, Subscriptions, Loans, Vouchers & Journal Entries');
        $this->info('======================================================================');
        $this->newLine();

        $username = $this->option('username');
        $password = $this->option('password');

        if ($username === null || $username === '') {
            $this->output->write('  Enter Username: ');
            $username = trim((string) fgets(STDIN));
        }

        if ($password === null || $password === '') {
            $this->output->write('  Enter Password: ');
            $password = trim((string) fgets(STDIN));
        }

        $this->newLine();

        if (strtolower(trim((string) $username)) !== 'admin' || trim((string) $password) !== 'admin') {
            $this->error('  [ERROR] Invalid Username or Password! Database reset aborted.');

            return self::FAILURE;
        }

        $this->info('  [*] Credentials verified. Starting safe database reset...');
        $this->newLine();

        // 1. Automatic JSON backup snapshot before truncation
        try {
            $backupDir = storage_path('app/backups');
            if (! File::exists($backupDir)) {
                File::makeDirectory($backupDir, 0755, true);
            }

            $snapshot = [
                'created_at' => now()->toIso8601String(),
                'tables' => [],
            ];

            foreach ($this->tablesToTruncate as $table) {
                if (Schema::hasTable($table)) {
                    $snapshot['tables'][$table] = DB::table($table)->get()->toArray();
                }
            }

            $backupFile = $backupDir.'/pre_reset_snapshot_'.date('Ymd_His').'.json';
            File::put($backupFile, json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
            $this->line("  [BACKUP] Snapshot saved to: {$backupFile}");
        } catch (\Throwable $e) {
            $this->warn('  [WARN] Could not write backup snapshot: '.$e->getMessage());
        }

        // 2. Truncate operational & journal entry tables
        Schema::disableForeignKeyConstraints();

        $truncatedCount = 0;
        foreach ($this->tablesToTruncate as $table) {
            if (Schema::hasTable($table)) {
                DB::table($table)->truncate();
                $this->line("     [OK] Truncated table: [{$table}]");
                $truncatedCount++;
            }
        }

        // 3. Reset current_balance on banks while keeping bank definitions intact
        if (Schema::hasTable('banks') && Schema::hasColumn('banks', 'current_balance')) {
            DB::table('banks')->update(['current_balance' => 0]);
            $this->line('     [OK] Reset banks.current_balance to 0.00 (Bank definitions preserved).');
        }

        Schema::enableForeignKeyConstraints();

        // 4. Ensure core Chart of Accounts (accounts) exist
        if (Schema::hasTable('accounts')) {
            $coreAccounts = [
                ['code' => '1101', 'name' => 'حساب البنك الرئيسي', 'type' => 'asset'],
                ['code' => '1102', 'name' => 'الخزينة الرئيسية للصندوق', 'type' => 'asset'],
                ['code' => '1103', 'name' => 'قروض الأعضاء', 'type' => 'asset'],
                ['code' => '1205', 'name' => 'عجز تسويات المرتبات', 'type' => 'asset'],
                ['code' => '2205', 'name' => 'زيادة تسويات المرتبات', 'type' => 'liability'],
                ['code' => '3101', 'name' => 'المال الاحتياطي العام للصندوق', 'type' => 'equity'],
                ['code' => '4101', 'name' => 'إيرادات الاشتراكات الشهرية', 'type' => 'revenue'],
                ['code' => '4102', 'name' => 'إيرادات رسوم الانضمام والعضوية', 'type' => 'revenue'],
                ['code' => '4103', 'name' => 'إيرادات فوائد وعوائد القروض', 'type' => 'revenue'],
                ['code' => '4104', 'name' => 'عوائد الاستثمارات والودائع', 'type' => 'revenue'],
                ['code' => '4105', 'name' => 'عوائد وفوائد بنكية دائنة', 'type' => 'revenue'],
                ['code' => '5101', 'name' => 'مصروفات المزايا التأمينية والتكافلية', 'type' => 'expense'],
                ['code' => '5102', 'name' => 'مصروفات إدارية وعمومية', 'type' => 'expense'],
                ['code' => '5105', 'name' => 'مصاريف وعمولات بنكية', 'type' => 'expense'],
            ];

            foreach ($coreAccounts as $acc) {
                Account::firstOrCreate(
                    ['code' => $acc['code']],
                    ['name' => $acc['name'], 'type' => $acc['type'], 'is_active' => true]
                );
            }
            $this->line('     [OK] Verified Chart of Accounts (accounts) integrity.');
        }

        $this->newLine();
        $this->info("  [SUCCESS] Truncated ({$truncatedCount}) operational tables and reset all balances to 0.00!");
        $this->info('  [PROTECTED] All Settings, Themes, Users, Roles, and Chart of Accounts are untouched.');

        return self::SUCCESS;
    }
}
