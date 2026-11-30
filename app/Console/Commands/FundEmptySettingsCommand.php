<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

class FundEmptySettingsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'fund:empty-settings {--force : تأكيد تفريغ الإعدادات لاختبار المتانة} {--allow-production : السماح الصريح بالتفريغ في بيئة الإنتاج}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'تفريغ تجريبي لكافة جداول الإعدادات والنسب لاختبار مرونة النظام مع أخذ نسخة أمان مسبقة';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        // SG-01: حظر التنفيذ في بيئة الإنتاج ما لم يُسمح بذلك صراحة
        if (app()->environment('production') && ! $this->option('allow-production')) {
            $this->error('خطأ فادح: يُمنع منعاً باتاً تفريغ جداول الإعدادات في بيئة الإنتاج (Production) حفاظاً على أموال الصندوق وبياناته الحية.');

            return Command::FAILURE;
        }

        if (! $this->option('force')) {
            if (! $this->confirm('هل أنت متأكد من تفريغ كافة جداول الإعدادات والنسب لاختبار متانة النظام؟ (سيتم أخذ نسخة أمان مسبقاً)')) {
                $this->warn('تم إلغاء العملية.');

                return Command::INVALID;
            }
        }

        $this->warn('======================================================================');
        $this->warn(' جاري حفظ نسخة أمان وتفريغ جداول الإعدادات والنسب تجريبياً... ');
        $this->warn('======================================================================');

        $tables = [
            'actuarial_settings',
            'actuarial_studies',
            'bylaw_versions',
            'settings',
            'benefit_types',
            'membership_fees',
            'secondment_rates',
            'exit_age_percentages',
            'age_category_deductions',
            'fund_profiles',
        ];

        // SG-01: أخذ نسخة أمان احتياطية تلقائية (Snapshot) قبل الحذف
        try {
            $snapshotDir = storage_path('app/settings_snapshots');
            if (! File::exists($snapshotDir)) {
                File::makeDirectory($snapshotDir, 0755, true);
            }
            $snapshotData = [];
            foreach ($tables as $t) {
                if (Schema::hasTable($t)) {
                    $snapshotData[$t] = DB::table($t)->get()->map(fn ($row) => (array) $row)->toArray();
                }
            }
            $timestamp = date('Y_m_d_His');
            $snapshotPath = $snapshotDir.DIRECTORY_SEPARATOR."settings_snapshot_{$timestamp}.json";
            $latestSnapshotPath = $snapshotDir.DIRECTORY_SEPARATOR.'settings_snapshot_latest.json';
            File::put($snapshotPath, json_encode($snapshotData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            File::put($latestSnapshotPath, json_encode($snapshotData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            $this->info("✔ تم حفظ نسخة أمان تلقائية للإعدادات في: {$snapshotPath}");
        } catch (\Throwable $e) {
            $this->error('فشل حفظ نسخة الأمان التلقائية للإعدادات: '.$e->getMessage());

            return Command::FAILURE;
        }

        try {
            Schema::disableForeignKeyConstraints();
            foreach ($tables as $t) {
                if (Schema::hasTable($t)) {
                    DB::table($t)->delete();
                }
            }
            Schema::enableForeignKeyConstraints();

            // توثيق في سجل التدقيق
            if (Schema::hasTable('audit_logs')) {
                AuditLog::create([
                    'user_id' => auth()->id() ?? 1,
                    'action' => 'EMPTY_SETTINGS_SANDBOX_TEST',
                    'route_name' => 'cli.fund.empty-settings',
                    'method' => 'CLI',
                    'response_status' => 200,
                    'ip_address' => '127.0.0.1',
                    'auditable_type' => 'App\\Models\\Setting',
                    'auditable_id' => 0,
                    'input' => ['command' => 'fund:empty-settings', 'force' => true],
                    'metadata' => ['action' => 'emptied_for_testing'],
                ]);
            }

            $this->info('✔ تم تفريغ جداول الإعدادات بنجاح. يمكنك الآن بدء اختباراتك على سير العمل.');
            $this->line('لاستعادة كافة البيانات كما كانت في أي وقت، شغّل الأمر: <comment>php artisan fund:restore-settings</comment>');

            return Command::SUCCESS;
        } catch (\Throwable $e) {
            DB::statement('SET FOREIGN_KEY_CHECKS = 1;');
            $this->error('حدث خطأ أثناء التفريغ: '.$e->getMessage());

            return Command::FAILURE;
        }
    }
}
