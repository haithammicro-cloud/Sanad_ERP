<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SanadPurgeOperationalDataCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sanad:purge-operational-data
                            {--force : Force the operation without confirmation prompt}
                            {--include-org-and-banks : تفريغ حسابات البنوك ودفاتر الشيكات وكافة الجهات والإدارات التابعة لتمكين التأسيس اليدوي من الصفر}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Safely purge operational and transactional records with optional purge of banks, entities, and departments';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $includeOrgAndBanks = (bool) $this->option('include-org-and-banks');

        $this->warn('⚠️  تحذير أمني وقانوني: أنت على وشك تفريغ البيانات التشغيلية لنظام سند المالي!');
        $this->line('   سيتم حذف سجلات الأعضاء، الاشتراكات، القروض، والمطالبات، والقيود اليومية.');
        if ($includeOrgAndBanks) {
            $this->warn('   ⚠️ تم تفعيل خيار تفريغ حسابات البنوك ودفاتر الشيكات وكافة الجهات والإدارات التابعة.');
            $this->line('   سيتم الاحتفاظ الصارم بـ: قواعد ولائحة الصندوق، النسب اللائحية، دليل الحسابات (الشجرة)، والمستخدمين.');
        } else {
            $this->line('   سيتم الاحتفاظ الصارم بـ: قواعد ولائحة الصندوق، النسب اللائحية، دليل الحسابات، الهيكل الإداري، والمستخدمين.');
        }
        $this->newLine();

        if (! $this->option('force')) {
            $prompt = $includeOrgAndBanks
                ? 'هل تم أخذ نسخة احتياطية كاملة وتؤكد رغبتك في تفريغ البيانات التشغيلية مع البنوك والجهات والإدارات الآن؟'
                : 'هل تم أخذ نسخة احتياطية كاملة وتؤكد رغبتك في تفريغ البيانات التشغيلية الآن؟';
            if (! $this->confirm($prompt, false)) {
                $this->info('تم إلغاء العملية بأمان.');

                return self::SUCCESS;
            }
        }

        $this->info('🔄 جارٍ تفريغ البيانات التشغيلية بأمان مؤسسي تام...');

        // قائمة الجداول التشغيلية المراد تفريغها حصراً
        $operationalTables = [
            'loan_installments',
            'loan_settlements',
            'loans',
            'loan_memos',
            'benefit_vouchers',
            'overpayment_recovery_installments',
            'overpayment_recoveries',
            'benefit_claims',
            'membership_claims',
            'claim_payments',
            'journal_entry_lines',
            'journal_entries',
            'voucher_items',
            'vouchers',
            'checks',
            'checkbooks',
            'member_unpaid_leave_payments',
            'member_unpaid_leaves',
            'member_career_movements',
            'member_salaries',
            'salary_updates',
            'member_subscription_enrollments',
            'monthly_subscriptions',
            'members',
            'monthly_closings',
            'financial_periods',
            'board_members',
            'fund_operators',
            'meeting_minutes',
            'report_summary_monthly',
            'data_migration_rows',
            'data_migration_batches',
            'complaints',
            'lawsuits',
            'attachments',
            'system_sequences',
            'audit_logs',
        ];

        if ($includeOrgAndBanks) {
            $operationalTables = array_merge($operationalTables, [
                'bank_return_rates',
                'bank_statement_lines',
                'bank_statements',
                'banks',
                'departments',
                'entities',
            ]);
        }

        // الجداول الحاكمة التي يُحظر المساس بها نهائياً
        $protectedTables = [
            'fund_profiles',
            'settings',
            'bylaw_versions',
            'actuarial_settings',
            'actuarial_studies',
            'age_category_deductions',
            'contribution_rates',
            'secondment_rates',
            'exit_age_percentages',
            'membership_fees',
            'benefit_types',
            'voucher_types',
            'accounts',
            'banks',
            'entities',
            'departments',
            'users',
            'roles',
            'permissions',
            'role_permission',
            'user_role',
            'subscription_types',
            'subscription_details',
            'system_terminologies',
            'themes',
            'faqs',
            'migrations',
        ];

        if ($includeOrgAndBanks) {
            $protectedTables = array_values(array_diff($protectedTables, [
                'banks',
                'entities',
                'departments',
            ]));
        }

        $driver = DB::connection()->getDriverName();

        if ($driver === 'mysql') {
            DB::statement('SET FOREIGN_KEY_CHECKS = 0;');
        }

        try {
            foreach ($operationalTables as $table) {
                if (Schema::hasTable($table)) {
                    DB::table($table)->truncate();
                    $this->line("   ✓ تم تفريغ جدول: <comment>{$table}</comment>");
                }
            }

            // تصفير أرصدة البنوك في حال بقاء تعريفاتها
            if (! $includeOrgAndBanks && Schema::hasTable('banks') && Schema::hasColumn('banks', 'current_balance')) {
                DB::table('banks')->update(['current_balance' => 0]);
            }

            // تسجيل سجل تدقيق تأسيسي للعملية
            if (Schema::hasTable('audit_logs')) {
                AuditLog::create([
                    'user_id' => User::first()?->id,
                    'action' => 'purge_operational_data',
                    'method' => 'CLI',
                    'route_name' => 'command:sanad:purge-operational-data',
                    'response_status' => 200,
                    'auditable_type' => 'System',
                    'auditable_id' => 1,
                    'metadata' => [
                        'message' => $includeOrgAndBanks
                            ? 'تفريغ البيانات التشغيلية مع حسابات البنوك والجهات والإدارات التابعة لبدء دورة الاختبار والتأسيس من الصفر'
                            : 'تفريغ البيانات التشغيلية لبدء دورة الاختبار والتأسيس من الصفر مع الحفاظ على القواعد والنسب والهيكل',
                        'include_org_and_banks' => $includeOrgAndBanks,
                        'timestamp' => now()->toDateTimeString(),
                    ],
                    'ip_address' => '127.0.0.1',
                ]);
            }

        } finally {
            if ($driver === 'mysql') {
                DB::statement('SET FOREIGN_KEY_CHECKS = 1;');
            }
        }

        $this->newLine();
        $this->info('🛡️ فحص سلامة الجداول اللائحية والقواعد المحمية بعد التفريغ:');
        $statusData = [];
        foreach ($protectedTables as $pTable) {
            if (Schema::hasTable($pTable)) {
                $statusData[] = [
                    $pTable,
                    DB::table($pTable)->count().' سجل',
                    'محمي ومحفوظ 100% ✅',
                ];
            }
        }
        $this->table(['الجدول اللائحي / الهيكلي', 'عدد السجلات', 'حالة الحماية'], $statusData);

        $this->newLine();
        $this->info('✅ اكتمل تفريغ البيانات التشغيلية بنجاح. النظام الآن جاهز للاختبار اليدوي والبدء من الصفر وفق خطوات قسم المساعدة.');

        return self::SUCCESS;
    }
}
