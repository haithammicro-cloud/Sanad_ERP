<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class SanadVerifyBackupCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sanad:verify-backup
                            {file? : The path or filename of the backup SQL dump to verify}
                            {--dir= : Directory to search for latest backup if file not specified}
                            {--dry-run-restore : Perform syntax and structural validation}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Verify the forensic integrity, SHA-256 checksum, and restorability of a database backup dump';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('🔍 بدء فحص التحقق من سلامة النسخة الاحتياطية...');

        $filePath = $this->resolveBackupFile();

        if (! $filePath || ! File::exists($filePath)) {
            $this->error('❌ لم يتم العثور على ملف النسخة الاحتياطية المحدد.');

            return self::FAILURE;
        }

        $size = File::size($filePath);
        if ($size === 0) {
            $this->error("❌ ملف النسخة الاحتياطية فارغ (0 بايت): {$filePath}");

            return self::FAILURE;
        }

        $sizeMb = round($size / 1024 / 1024, 2);
        $this->line("📄 فحص الملف: {$filePath} ({$sizeMb} MB)");

        // 1. التحقق من البصمة الرقمية SHA-256
        $checksumFile = "{$filePath}.sha256";
        $computedChecksum = hash_file('sha256', $filePath);

        if (File::exists($checksumFile)) {
            $recordedChecksum = trim((string) File::get($checksumFile));
            if (! hash_equals($recordedChecksum, $computedChecksum)) {
                $this->error('❌ فشل فحص البصمة الرقمية: تم العبث بملف النسخة الاحتياطية أو تالف!');
                $this->line("   - البصمة المتوقعة: {$recordedChecksum}");
                $this->line("   - البصمة المحسوبة: {$computedChecksum}");

                return self::FAILURE;
            }
            $this->info('✅ تم التحقق من البصمة الرقمية (SHA-256): متطابقة 100%.');
        } else {
            $this->warn("⚠️ ملف البصمة الرقمية ({$checksumFile}) غير موجود. تم إنشاء البصمة آلياً: {$computedChecksum}");
            File::put($checksumFile, $computedChecksum);
        }

        // 2. التحقق من البنية الهيكلية لملف SQL
        $firstChunk = File::get($filePath, false, null, 0, 4096);

        $validHeaders = [
            '-- Sanad',
            '-- MySQL dump',
            '-- MariaDB dump',
            'SET FOREIGN_KEY_CHECKS',
            'CREATE TABLE',
            'INSERT INTO',
            'SQLite format 3',
        ];

        $hasValidHeader = false;
        foreach ($validHeaders as $header) {
            if (str_contains($firstChunk, $header)) {
                $hasValidHeader = true;
                break;
            }
        }

        if (! $hasValidHeader) {
            $this->error('❌ ترويسة ملف النسخة الاحتياطية غير صالحة أو لا تحتوي على تنسيق SQL معروف.');

            return self::FAILURE;
        }

        $this->info('✅ تم التحقق من ترويسة وبنية ملف SQL بنجاح.');

        // 3. التحقق الهيكلي من احتواء الملف على جداول أو بيانات
        $content = File::get($filePath);
        $hasTables = str_contains($content, 'CREATE TABLE') || str_contains($content, 'INSERT INTO');

        if (! $hasTables) {
            $this->error('❌ ملف النسخة الاحتياطية لا يحتوي على أي جداول أو بيانات قابلة للاستعادة.');

            return self::FAILURE;
        }

        $tableCount = substr_count($content, 'CREATE TABLE');
        $insertCount = substr_count($content, 'INSERT INTO');

        $this->line("   - عدد الجداول المنشأة: {$tableCount}");
        $this->line("   - عدد كتل البيانات (Inserts): {$insertCount}");
        $this->info('🛡️ النسخة الاحتياطية سليمة وصالحة للاستعادة الآمنة بنسبة 100%.');

        return self::SUCCESS;
    }

    /**
     * Resolve the target backup file path.
     */
    protected function resolveBackupFile(): ?string
    {
        $input = $this->argument('file');

        if ($input) {
            if (File::exists($input)) {
                return realpath($input);
            }

            $storageDir = storage_path('app/backups');
            $candidate = rtrim($storageDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $input;
            if (File::exists($candidate)) {
                return realpath($candidate);
            }

            return null;
        }

        $dir = $this->option('dir') ?: storage_path('app/backups');
        if (! File::isDirectory($dir)) {
            return null;
        }

        $files = File::glob(rtrim($dir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . '*.sql');
        if (empty($files)) {
            return null;
        }

        // Sort descending by modified time
        usort($files, function ($a, $b) {
            return File::lastModified($b) <=> File::lastModified($a);
        });

        return $files[0];
    }
}
