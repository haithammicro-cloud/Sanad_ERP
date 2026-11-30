<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use Database\Seeders\SettingsAndRulesSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

class FundRestoreSettingsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'fund:restore-settings {--from-backup : استرجاع من آخر نسخة أمان احتياطية محفوظة (Snapshot)} {--factory-defaults : إعادة تعيين الإعدادات إلى قيم المصنع اللائحية (قرار 548 لسنة 1994)} {--snapshot-file= : تحديد مسار ملف نسخة أمان معين}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'استعادة الإعدادات واللوائح لصندوق سند بنسبة 100% (من النسخة الاحتياطية أو قيم المصنع)';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('======================================================================');
        $this->info(' جاري استعادة إعدادات ولوائح صندوق سند... ');
        $this->info('======================================================================');

        $latestSnapshotPath = storage_path('app/settings_snapshots/settings_snapshot_latest.json');
        $customFile = $this->option('snapshot-file');
        $restoreFile = $customFile ?: $latestSnapshotPath;

        $fromBackup = $this->option('from-backup');
        $factoryDefaults = $this->option('factory-defaults');

        try {
            if ($fromBackup || ($customFile && ! $factoryDefaults)) {
                if (! File::exists($restoreFile)) {
                    $this->error("ملف النسخة الاحتياطية غير موجود: {$restoreFile}");

                    return Command::FAILURE;
                }

                $content = File::get($restoreFile);
                $data = json_decode($content, true);
                if (! is_array($data)) {
                    $this->error('ملف النسخة الاحتياطية معطوب أو تالف.');

                    return Command::FAILURE;
                }

                if (DB::getDriverName() === 'sqlite') {
                    DB::statement('PRAGMA foreign_keys = OFF;');
                }
                Schema::disableForeignKeyConstraints();

                $deleteOrder = [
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

                foreach ($deleteOrder as $table) {
                    if (Schema::hasTable($table)) {
                        DB::table($table)->delete();
                    }
                }

                $insertOrder = [
                    'fund_profiles',
                    'actuarial_studies',
                    'actuarial_settings',
                    'bylaw_versions',
                    'settings',
                    'benefit_types',
                    'membership_fees',
                    'secondment_rates',
                    'exit_age_percentages',
                    'age_category_deductions',
                ];

                foreach ($insertOrder as $table) {
                    if (isset($data[$table]) && Schema::hasTable($table) && ! empty($data[$table])) {
                        foreach (array_chunk($data[$table], 100) as $chunk) {
                            DB::table($table)->insert($chunk);
                        }
                    }
                }

                Schema::enableForeignKeyConstraints();
                if (DB::getDriverName() === 'sqlite') {
                    DB::statement('PRAGMA foreign_keys = ON;');
                }
                $this->info("✔ تمت استعادة كافة الإعدادات بنجاح من النسخة الاحتياطية: {$restoreFile}");
                $sourceLabel = "BackupSnapshot ({$restoreFile})";
            } else {
                $seeder = new SettingsAndRulesSeeder;
                $seeder->run();
                $this->info('✔ تم استعادة كافة الإعدادات والقواعد اللائحية الأصلية من قيم المصنع.');
                $sourceLabel = 'SettingsAndRulesSeeder (Factory Defaults)';
            }

            // توثيق في سجل التدقيق
            if (Schema::hasTable('audit_logs')) {
                AuditLog::create([
                    'user_id' => auth()->id() ?? 1,
                    'action' => 'RESTORE_SETTINGS_SNAPSHOT',
                    'route_name' => 'cli.fund.restore-settings',
                    'method' => 'CLI',
                    'response_status' => 200,
                    'ip_address' => '127.0.0.1',
                    'auditable_type' => 'App\\Models\\Setting',
                    'auditable_id' => 0,
                    'input' => ['command' => 'fund:restore-settings', 'from_backup' => $fromBackup, 'factory' => $factoryDefaults],
                    'metadata' => ['source' => $sourceLabel],
                ]);
            }

            $tables = [
                'settings' => 'الثوابت العامة',
                'bylaw_versions' => 'إصدارات اللائحة والمادة 19',
                'age_category_deductions' => 'شرائح الاستقطاع الشهري',
                'exit_age_percentages' => 'مصفوفة سن الخروج والمكافأة',
                'membership_fees' => 'رسوم الانضمام والعضوية',
                'benefit_types' => 'أنواع المزايا التأمينية',
                'actuarial_settings' => 'الإعدادات الاكتوارية',
                'actuarial_studies' => 'الدراسات الاكتوارية الـ 14',
                'secondment_rates' => 'نسب وقواعد الإعارات',
                'fund_profiles' => 'الملف التعريفي للصندوق',
            ];

            $reportData = [];
            foreach ($tables as $t => $label) {
                $count = Schema::hasTable($t) ? DB::table($t)->count() : 0;
                $reportData[] = [$t, $label, $count.' سجلات'];
            }

            $this->table(['اسم الجدول', 'الوصف', 'عدد السجلات المستعادة'], $reportData);
            $this->info('✔ تم استعادة كافة الإعدادات والقواعد بنجاح تام وبدقة 100%.');

            return Command::SUCCESS;
        } catch (\Throwable $e) {
            $this->error('حدث خطأ أثناء الاستعادة: '.$e->getMessage());

            return Command::FAILURE;
        }
    }
}
