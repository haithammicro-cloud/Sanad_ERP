<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class DatabaseBackupCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_backup_database_command_generates_backup_file_and_prunes(): void
    {
        $backupDir = storage_path('framework/testing/backups_'.uniqid());
        File::makeDirectory($backupDir, 0755, true, true);

        // 1. إنشاء ملف قديم لاختبار عملية الـ Pruning
        $oldFile = $backupDir.'/sanad_db_backup_old_test.sql';
        file_put_contents($oldFile, '-- Old backup file');
        touch($oldFile, now()->subDays(40)->timestamp);

        $this->assertFileExists($oldFile);

        // 2. تشغيل أمر النسخ الاحتياطي مع تحديد مسار مخصص وفترة احتفاظ 30 يوماً
        $exitCode = $this->artisan('sanad:backup-database', [
            '--path' => $backupDir,
            '--keep' => 30,
            '--filename' => 'sanad_test_backup.sql',
        ])->run();

        $output = Artisan::output();
        if ($exitCode !== 0) {
            $this->fail('Artisan failed with output: '.$output);
        }

        // 3. التحقق من إنشاء ملف النسخة الاحتياطية بنجاح
        $newBackupFile = $backupDir.'/sanad_test_backup.sql';
        $this->assertFileExists($newBackupFile);
        $this->assertGreaterThan(0, File::size($newBackupFile));

        // 4. التحقق من حذف الملف القديم عبر آلية التقليم (Pruning)
        $this->assertFileDoesNotExist($oldFile);

        // تنظيف مجلد الاختبار
        File::deleteDirectory($backupDir);
    }
}
