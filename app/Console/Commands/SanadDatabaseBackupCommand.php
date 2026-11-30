<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

class SanadDatabaseBackupCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sanad:backup-database
                            {--keep=30 : Number of days to retain backups before pruning}
                            {--path= : Custom backup directory path}
                            {--filename= : Custom filename for the backup}
                            {--secondary-path= : Secondary offsite backup directory path}
                            {--include-files : Also archive attachments and license file}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Perform a forensic-grade database backup with retention management and pruning';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('🚀 بدء عملية النسخ الاحتياطي لقاعدة بيانات نظام سند...');

        $startTime = microtime(true);
        $connection = config('database.default');
        $dbConfig = config("database.connections.{$connection}");

        $backupDir = $this->option('path')
            ?: storage_path('app/backups');

        if (! File::isDirectory($backupDir)) {
            File::makeDirectory($backupDir, 0755, true, true);
        }

        $timestamp = now()->format('Y_m_d_His');
        $customName = $this->option('filename');
        $filename = $customName ?: "sanad_db_backup_{$connection}_{$timestamp}.sql";
        $targetFile = rtrim($backupDir, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.$filename;

        try {
            if ($dbConfig['driver'] === 'sqlite') {
                $this->backupSqlite($dbConfig, $targetFile);
            } elseif ($dbConfig['driver'] === 'mysql') {
                $this->backupMysql($dbConfig, $targetFile);
            } else {
                $this->backupGenericPdo($targetFile);
            }

            if (! File::exists($targetFile) || File::size($targetFile) === 0) {
                throw new \RuntimeException('فشل إنشاء ملف النسخة الاحتياطية أو الملف فارغ.');
            }

            $sizeMb = round(File::size($targetFile) / 1024 / 1024, 2);
            $duration = round(microtime(true) - $startTime, 2);

            // توليد البصمة الرقمية التشفيرية SHA-256 للملف
            $checksum = hash_file('sha256', $targetFile);
            File::put("{$targetFile}.sha256", $checksum);

            $this->info('✅ تم إنجاز النسخة الاحتياطية بنجاح:');
            $this->line("   - الملف: {$targetFile}");
            $this->line("   - الحجم: {$sizeMb} MB");
            $this->line("   - البصمة الرقمية (SHA-256): {$checksum}");
            $this->line("   - المدة المستغرقة: {$duration} ثانية");

            // نسخ المرفقات والرخصة كأرشيف مضغوط إذا طُلب ذلك أو وُجدت ملفات
            if ($this->option('include-files')) {
                $this->archiveAttachmentsAndLicense($backupDir, $timestamp);
            }

            // النسخ الاحتياطي الثانوي الخارجي (Offsite Backup)
            $secondaryDir = $this->option('secondary-path')
                ?: config('sanad.backup_secondary_path')
                ?: env('BACKUP_SECONDARY_PATH');

            if ($secondaryDir) {
                if (! File::isDirectory($secondaryDir)) {
                    File::makeDirectory($secondaryDir, 0755, true, true);
                }
                $secondaryTarget = rtrim($secondaryDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $filename;
                File::copy($targetFile, $secondaryTarget);
                File::copy("{$targetFile}.sha256", "{$secondaryTarget}.sha256");
                $this->info("💾 تم حفظ نسخة متطابقة في المسار الثانوي / الخارجي: {$secondaryTarget}");
            }

            // إدارة فترة الاحتفاظ وتدوير النسخ القديمة (Pruning)
            $keepDays = (int) $this->option('keep');
            if ($keepDays > 0) {
                $prunedCount = $this->pruneOldBackups($backupDir, $keepDays);
                if ($prunedCount > 0) {
                    $this->info("🧹 تم تنظيف {$prunedCount} من النسخ الاحتياطية القديمة (أقدم من {$keepDays} يوماً).");
                }
            }

            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error('❌ خطأ أثناء النسخ الاحتياطي: '.$e->getMessage());

            return self::FAILURE;
        }
    }

    /**
     * Backup SQLite database.
     */
    protected function backupSqlite(array $dbConfig, string $targetFile): void
    {
        $dbPath = $dbConfig['database'];
        if ($dbPath === ':memory:') {
            // For in-memory sqlite in testing, export schema + data as SQL text
            $this->backupGenericPdo($targetFile);

            return;
        }

        if (! File::exists($dbPath)) {
            throw new \RuntimeException("ملف قاعدة بيانات SQLite غير موجود: {$dbPath}");
        }

        File::copy($dbPath, $targetFile);
    }

    /**
     * Backup MySQL database via mysqldump or PDO fallback.
     */
    protected function backupMysql(array $dbConfig, string $targetFile): void
    {
        $mysqldump = $this->resolveMysqldumpPath();

        if ($mysqldump) {
            $this->comment("استخدام محرك mysqldump المعتمد: {$mysqldump}");
            $host = $dbConfig['host'] ?? '127.0.0.1';
            $port = $dbConfig['port'] ?? '3306';
            $user = $dbConfig['username'] ?? 'root';
            $pass = $dbConfig['password'] ?? '';
            $dbName = $dbConfig['database'];

            $cmd = [
                $mysqldump,
                "--host={$host}",
                "--port={$port}",
                "--user={$user}",
                '--single-transaction',
                '--quick',
                '--default-character-set=utf8mb4',
                "--result-file={$targetFile}",
            ];

            if (! empty($pass)) {
                $cmd[] = "--password={$pass}";
            }

            $cmd[] = $dbName;

            $process = new Process($cmd);
            $process->setTimeout(600);
            $process->run();

            if (! $process->isSuccessful()) {
                $this->warn("تعذر تشغيل mysqldump مباشرة ({$process->getErrorOutput()})، جاري التراجع إلى محرك PDO...");
                $this->backupGenericPdo($targetFile);
            }
        } else {
            $this->comment('لم يتم العثور على أداة mysqldump في النظام، جاري استخدام محرك PDO الداخلي...');
            $this->backupGenericPdo($targetFile);
        }
    }

    /**
     * Find mysqldump executable.
     */
    protected function resolveMysqldumpPath(): ?string
    {
        $custom = env('MYSQLDUMP_PATH');
        if ($custom && File::exists($custom)) {
            return $custom;
        }

        // Test if mysqldump is directly executable in PATH
        $testProcess = new Process(['mysqldump', '--version']);
        try {
            $testProcess->run();
            if ($testProcess->isSuccessful()) {
                return 'mysqldump';
            }
        } catch (\Throwable) {
            // Not in PATH
        }

        // Common Laragon and Windows paths
        $knownPaths = [
            'D:\\laragon\\bin\\mysql\\mysql-8.4.3-winx64\\bin\\mysqldump.exe',
            'D:\\laragon\\bin\\mysql\\mysql-8.4.6-winx64\\bin\\mysqldump.exe',
            'C:\\laragon\\bin\\mysql\\mysql-8.4.3-winx64\\bin\\mysqldump.exe',
            'C:\\xampp\\mysql\\bin\\mysqldump.exe',
            '/usr/bin/mysqldump',
            '/usr/local/bin/mysqldump',
        ];

        foreach ($knownPaths as $p) {
            if (File::exists($p)) {
                return $p;
            }
        }

        // Check dynamic Laragon bin directory
        if (File::isDirectory('D:\\laragon\\bin\\mysql')) {
            $found = File::glob('D:\\laragon\\bin\\mysql\\*\\bin\\mysqldump.exe');
            if (! empty($found)) {
                return $found[0];
            }
        }

        return null;
    }

    /**
     * Generic PDO fallback dumper for any database connection.
     */
    protected function backupGenericPdo(string $targetFile): void
    {
        $pdo = DB::connection()->getPdo();
        $handle = fopen($targetFile, 'w');

        if (! $handle) {
            throw new \RuntimeException("تعذر فتح ملف النسخة الاحتياطية للكتابة: {$targetFile}");
        }

        fwrite($handle, "-- Sanad Financial System Forensic Database Dump\n");
        fwrite($handle, '-- Generated at: '.now()->toIso8601String()."\n");
        fwrite($handle, '-- Connection: '.config('database.default')."\n\n");
        fwrite($handle, "SET FOREIGN_KEY_CHECKS=0;\n\n");

        $driver = config('database.connections.'.config('database.default').'.driver');

        if ($driver === 'sqlite') {
            $tables = DB::select("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'");
            $tableKey = 'name';
        } else {
            $tables = DB::select('SHOW TABLES');
            $tableKey = array_key_first((array) ($tables[0] ?? ['Tables_in_db' => '']));
        }

        foreach ($tables as $tObj) {
            $tArray = (array) $tObj;
            $table = $tArray[$tableKey] ?? null;
            if (! $table) {
                continue;
            }

            fwrite($handle, "\n-- --------------------------------------------------\n");
            fwrite($handle, "-- Table structure for table `{$table}`\n");
            fwrite($handle, "-- --------------------------------------------------\n");

            if ($driver === 'sqlite') {
                $createSqlObj = DB::select("SELECT sql FROM sqlite_master WHERE type='table' AND name = ?", [$table]);
                if (! empty($createSqlObj) && isset($createSqlObj[0]->sql)) {
                    fwrite($handle, "DROP TABLE IF EXISTS `{$table}`;\n");
                    fwrite($handle, $createSqlObj[0]->sql.";\n\n");
                }
            } else {
                $createSqlObj = DB::select("SHOW CREATE TABLE `{$table}`");
                $createSqlArr = (array) ($createSqlObj[0] ?? []);
                $createSql = $createSqlArr['Create Table'] ?? null;
                if ($createSql) {
                    fwrite($handle, "DROP TABLE IF EXISTS `{$table}`;\n");
                    fwrite($handle, $createSql.";\n\n");
                }
            }

            // Dump Data in chunks to preserve memory
            $count = DB::table($table)->count();
            if ($count > 0) {
                fwrite($handle, "-- Dumping data for table `{$table}` ({$count} rows)\n");
                DB::table($table)->orderBy(DB::raw('1'))->chunk(200, function ($rows) use ($handle, $table) {
                    foreach ($rows as $row) {
                        $rowArr = (array) $row;
                        $cols = array_keys($rowArr);
                        $colList = implode('`, `', $cols);
                        $vals = array_map(function ($val) {
                            if ($val === null) {
                                return 'NULL';
                            }

                            return "'".addslashes((string) $val)."'";
                        }, array_values($rowArr));
                        $valList = implode(', ', $vals);
                        fwrite($handle, "INSERT INTO `{$table}` (`{$colList}`) VALUES ({$valList});\n");
                    }
                });
            }
        }

        fwrite($handle, "\nSET FOREIGN_KEY_CHECKS=1;\n");
        fclose($handle);
    }

    /**
     * Delete backups older than specified retention days.
     */
    protected function pruneOldBackups(string $dir, int $keepDays): int
    {
        $cutoffTime = now()->subDays($keepDays)->timestamp;
        $pruned = 0;

        $files = File::files($dir);
        foreach ($files as $file) {
            if (in_array($file->getExtension(), ['sql', 'sqlite', 'json', 'zip', 'sha256'])) {
                if ($file->getMTime() < $cutoffTime) {
                    File::delete($file->getPathname());
                    $pruned++;
                }
            }
        }

        return $pruned;
    }

    /**
     * Archive attachments and license into a companion zip file with SHA-256 checksum.
     */
    protected function archiveAttachmentsAndLicense(string $backupDir, string $timestamp): ?string
    {
        if (! class_exists(\ZipArchive::class)) {
            $this->warn('امتداد Zip غير متوفر؛ تم تخطي نسخ المرفقات كأرشيف مضغوط.');

            return null;
        }

        $zipPath = rtrim($backupDir, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR."sanad_files_backup_{$timestamp}.zip";
        $zip = new \ZipArchive();

        if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            $this->warn('تعذر إنشاء أرشيف المرفقات.');

            return null;
        }

        $addedFiles = 0;

        // 1. License file
        $licensePath = storage_path('app/sanad.license');
        if (File::exists($licensePath)) {
            $zip->addFile($licensePath, 'sanad.license');
            $addedFiles++;
        }

        // 2. Private attachments
        $privateDir = storage_path('app/private');
        if (File::isDirectory($privateDir)) {
            $files = File::allFiles($privateDir);
            foreach ($files as $file) {
                $zip->addFile($file->getRealPath(), 'private/'.$file->getRelativePathname());
                $addedFiles++;
            }
        }

        $zip->close();

        if (File::exists($zipPath)) {
            $zipChecksum = hash_file('sha256', $zipPath);
            File::put("{$zipPath}.sha256", $zipChecksum);
            $this->line("   - أرشيف المرفقات والرخصة: {$zipPath} ({$addedFiles} ملفات)");

            return $zipPath;
        }

        return null;
    }
}
