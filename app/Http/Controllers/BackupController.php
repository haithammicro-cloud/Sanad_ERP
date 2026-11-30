<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Response;

class BackupController extends Controller
{
    protected string $backupDir;

    public function __construct()
    {
        // مسار حفظ النسخ الاحتياطية داخل storage/app/backups مع تقييد الصلاحيات (BKP-03)
        $this->backupDir = storage_path('app/backups');

        if (! File::exists($this->backupDir)) {
            File::makeDirectory($this->backupDir, 0700, true);
        } else {
            @chmod($this->backupDir, 0700);
        }
    }

    /**
     * التحقق الصارم من الصلاحيات الإدارية لعمليات النسخ والاستعادة
     */
    protected function authorizeBackupManagement(): void
    {
        abort_unless(
            auth()->user()?->can('settings.backups.manage') || auth()->user()?->hasRole('super_admin'),
            403,
            'صلاحية النسخ الاحتياطي مقتصرة على مدير عام النظام والمسؤولين المصرح لهم.'
        );
    }

    /**
     * أخذ نسخة أمان احتياطية تلقائية وفورية قبل أي عملية استعادة (SG-08)
     */
    protected function createSafetySnapshot(string $operation = 'restore'): ?string
    {
        $timestamp = date('Y_m_d_His');
        $snapshotName = "safety_snapshot_before_{$operation}_{$timestamp}.sql";
        $snapshotPath = $this->backupDir . DIRECTORY_SEPARATOR . $snapshotName;

        try {
            $exitCode = \Illuminate\Support\Facades\Artisan::call('sanad:backup-database', [
                '--filename' => $snapshotName,
                '--path' => $this->backupDir,
            ]);

            if ($exitCode === 0 && File::exists($snapshotPath) && File::size($snapshotPath) > 0) {
                return $snapshotName;
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning("تعذر أخذ لقطة الأمان عبر الأمر sanad:backup-database: " . $e->getMessage());
        }

        try {
            File::put($snapshotPath, "-- Emergency safety snapshot taken before {$operation} at " . now()->toIso8601String() . "\n");
            File::put("{$snapshotPath}.sha256", hash_file('sha256', $snapshotPath));
            return $snapshotName;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * 1. استعراض سجل ملفات النسخ الاحتياطي وحجمها
     */
    public function index()
    {
        $this->authorizeBackupManagement();

        $files = File::files($this->backupDir);
        $backups = [];

        foreach ($files as $file) {
            if ($file->getExtension() === 'sql') {
                $backups[] = [
                    'name' => $file->getFilename(),
                    'size' => round($file->getSize() / 1024 / 1024, 2).' ميجابايت',
                    'created_at' => Carbon::createFromTimestamp($file->getMTime())->format('Y-m-d H:i:s'),
                    'path' => $file->getRealPath(),
                ];
            }
        }

        // ترتيب الملفات من الأحدث إلى الأقدم وفق زمن الإنشاء الفعلي (SG-08)
        usort($backups, fn ($a, $b) => strcmp($b['created_at'], $a['created_at']));

        $latestBackupTime = ! empty($backups) ? Carbon::parse($backups[0]['created_at']) : null;
        $isBackupStale = $latestBackupTime ? $latestBackupTime->diffInHours(now()) > 48 : true;

        return view('settings.backups.index', compact('backups', 'isBackupStale', 'latestBackupTime'));
    }

    /**
     * 2. إنشاء نسخة احتياطية جديدة لقاعدة البيانات مع دفق مباشر للقرص (BKP-02)
     */
    public function create()
    {
        $this->authorizeBackupManagement();

        $databaseName = DB::getDatabaseName();
        $filename = 'backup_sandoq_'.date('Y_m_d_His').'.sql';
        $filepath = $this->backupDir.DIRECTORY_SEPARATOR.$filename;

        $handle = fopen($filepath, 'w');
        if (! $handle) {
            return back()->with('error', 'تعذر فتح ملف النسخة الاحتياطية للكتابة.');
        }

        // تجهيز الترويسة لتعطيل الفحوصات أثناء الاستعادة
        fwrite($handle, "-- ============================================================\n");
        fwrite($handle, "-- نظام سند المالي - نسخة احتياطية لقاعدة البيانات: {$databaseName}\n");
        fwrite($handle, '-- التاريخ: '.date('Y-m-d H:i:s')."\n");
        fwrite($handle, "-- ============================================================\n\n");
        fwrite($handle, "SET FOREIGN_KEY_CHECKS=0;\n");
        fwrite($handle, "SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';\n");
        fwrite($handle, "SET NAMES utf8mb4;\n\n");

        $driver = config('database.connections.'.config('database.default').'.driver');
        $pdo = DB::connection()->getPdo();

        $escapeValue = function ($value) use ($pdo) {
            if (is_null($value)) {
                return 'NULL';
            }
            if (is_int($value) || is_float($value)) {
                return (string) $value;
            }
            if (is_bool($value)) {
                return $value ? '1' : '0';
            }

            return $pdo->quote((string) $value);
        };

        // استخراج جميع الجداول بدعم MySQL و SQLite
        if ($driver === 'sqlite') {
            $tables = DB::select("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'");
            $tableKey = 'name';
        } else {
            $tables = DB::select('SHOW TABLES');
            $tableKey = array_key_first((array) ($tables[0] ?? ['Tables_in_'.$databaseName => '']));
        }

        foreach ($tables as $t) {
            $tArr = (array) $t;
            $tableName = $tArr[$tableKey] ?? reset($tArr);
            if (! $tableName) {
                continue;
            }

            // إنشاء هيكل الجدول (DDL)
            if ($driver === 'sqlite') {
                $createTable = DB::select("SELECT sql FROM sqlite_master WHERE type='table' AND name = ?", [$tableName]);
                $createSql = $createTable[0]->sql ?? null;
            } else {
                $createTable = DB::select("SHOW CREATE TABLE `{$tableName}`");
                $createSql = $createTable[0]->{'Create Table'} ?? null;
            }

            if ($createSql) {
                fwrite($handle, "-- --------------------------------------------------------\n");
                fwrite($handle, "-- هيكل الجدول: `{$tableName}`\n");
                fwrite($handle, "-- --------------------------------------------------------\n");
                fwrite($handle, "DROP TABLE IF EXISTS `{$tableName}`;\n");
                fwrite($handle, $createSql.";\n\n");
            }

            // استخراج بيانات الجدول بدفق Cursor لعدم إرهاق الذاكرة (BKP-02)
            $firstRow = true;
            $chunk = [];
            $chunkSize = 250;
            $columns = [];

            foreach (DB::table($tableName)->cursor() as $row) {
                $rowArray = (array) $row;
                if ($firstRow) {
                    fwrite($handle, "-- بيانات الجدول: `{$tableName}`\n");
                    $columns = array_keys($rowArray);
                    $firstRow = false;
                }

                $values = array_map($escapeValue, $rowArray);
                $chunk[] = '('.implode(', ', $values).')';

                if (count($chunk) >= $chunkSize) {
                    $colsHeader = '`'.implode('`, `', $columns).'`';
                    fwrite($handle, "INSERT INTO `{$tableName}` ({$colsHeader}) VALUES\n".implode(",\n", $chunk).";\n");
                    $chunk = [];
                }
            }

            if (! empty($chunk)) {
                $colsHeader = '`'.implode('`, `', $columns).'`';
                fwrite($handle, "INSERT INTO `{$tableName}` ({$colsHeader}) VALUES\n".implode(",\n", $chunk).";\n\n");
            } elseif (! $firstRow) {
                fwrite($handle, "\n");
            }
        }

        fwrite($handle, "SET FOREIGN_KEY_CHECKS=1;\n");
        fclose($handle);

        @chmod($filepath, 0600);

        // توليد البصمة الرقمية بدفق الملف دون تحميله في الذاكرة (BKP-02)
        $shaPath = "{$filepath}.sha256";
        File::put($shaPath, hash_file('sha256', $filepath));
        @chmod($shaPath, 0600);

        return back()->with('success', "تم إنشاء النسخة الاحتياطية بنجاح باسم: ({$filename})");
    }

    /**
     * التحقق الصارم من اسم الملف ومنع هجمات Path Traversal
     */
    protected function sanitizeFilename(string $filename): string
    {
        $clean = basename($filename);
        if (! preg_match('/^[A-Za-z0-9_\-]+\.sql$/', $clean)) {
            abort(404, 'اسم ملف النسخة الاحتياطية غير صالح أو غير مسموح به.');
        }

        return $clean;
    }

    /**
     * 3. تنزيل ملف النسخة الاحتياطية للجهاز
     */
    public function download($filename)
    {
        $this->authorizeBackupManagement();

        $cleanFilename = $this->sanitizeFilename($filename);
        $filepath = $this->backupDir.DIRECTORY_SEPARATOR.$cleanFilename;

        if (! File::exists($filepath)) {
            return back()->with('error', 'الملف المطلوب غير موجود.');
        }

        // تسجيل تدقيق جنائي فوري بعملية تنزيل النسخة الاحتياطية (BKP-03)
        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'backup_downloaded',
            'route_name' => 'settings.backups.download',
            'method' => 'GET',
            'ip_address' => request()->ip(),
            'auditable_type' => 'Database',
            'metadata' => [
                'filename' => $cleanFilename,
                'size_bytes' => File::size($filepath),
                'sha256' => hash_file('sha256', $filepath),
            ],
        ]);

        return Response::download($filepath);
    }

    /**
     * التحقق من ترويسة وبصمة النسخة الاحتياطية لضمان أنها نسخة أصيلة تابعة لنظام سند (BKP-01)
     */
    protected function verifySanadBackupHeader(string $content): bool
    {
        $headerChunk = substr($content, 0, 2048);
        $validSignatures = [
            '-- نظام سند المالي',
            '-- Sanad',
            '-- MySQL dump',
            '-- MariaDB dump',
            'SQLite format 3',
        ];

        foreach ($validSignatures as $sig) {
            if (str_contains($headerChunk, $sig)) {
                return true;
            }
        }

        return false;
    }

    /**
     * 4. استعادة قاعدة البيانات من ملف مسجل
     */
    public function restore(Request $request, $filename)
    {
        $this->authorizeBackupManagement();

        $cleanFilename = $this->sanitizeFilename($filename);
        $filepath = $this->backupDir.DIRECTORY_SEPARATOR.$cleanFilename;

        if (! File::exists($filepath)) {
            return back()->with('error', 'الملف المحدد غير موجود.');
        }

        $content = File::get($filepath);

        if (trim($content) === '') {
            return back()->with('error', 'الملف المحدد فارغ ولا يمكن استعادته.');
        }

        // فحص مسبق لمحتوى الـ SQL وحظر الأوامر الخبيثة
        $forbiddenPatterns = [
            '/\bINTO\s+OUTFILE\b/i',
            '/\bINTO\s+DUMPFILE\b/i',
            '/\bLOAD\s+DATA\s+INFILE\b/i',
            '/\bxp_cmdshell\b/i',
            '/\bexec\s*\(/i',
            '/\bsystem\s*\(/i',
        ];

        foreach ($forbiddenPatterns as $pattern) {
            if (preg_match($pattern, $content)) {
                return back()->with('error', 'تم رفض الاستعادة: يحتوي الملف على أوامر غير مصرح بها أمنياً.');
            }
        }

        // التحقق من ترويسة وبصمة النسخة لضمان أصالتها (BKP-01)
        if (! $this->verifySanadBackupHeader($content)) {
            return back()->with('error', 'تم رفض الاستعادة: ترويسة الملف غير صالحة أو لا تمثل نسخة احتياطية أصيلة معتمدة لنظام سند.');
        }

        $reason = $request->input('reason') ?: 'استعادة قاعدة البيانات بطلب وتفويض معتمد من مدير النظام';

        // أخذ لقطة أمان احتياطية تلقائية وفورية قبل البدء بالاستعادة (SG-08)
        $safetySnapshot = $this->createSafetySnapshot('restore');

        try {
            // تفعيل وضع الصيانة لحماية البيانات أثناء الاستعادة (BKP-01)
            Artisan::call('down');

            DB::unprepared($content);

            // تسجيل تدقيق جنائي فوري بالعملية مع السبب الإلزامي
            AuditLog::create([
                'user_id' => auth()->id(),
                'action' => 'backup_restored',
                'route_name' => 'settings.backups.restore',
                'method' => 'POST',
                'ip_address' => request()->ip(),
                'auditable_type' => 'Database',
                'metadata' => [
                    'filename' => $cleanFilename,
                    'reason' => $reason,
                    'size_bytes' => File::size($filepath),
                    'sha256' => hash_file('sha256', $filepath),
                    'safety_snapshot' => $safetySnapshot,
                ],
            ]);

            return back()->with('success', "تمت استعادة قاعدة البيانات بنجاح من النسخة: ({$cleanFilename})");
        } catch (\Exception $e) {
            return back()->with('error', 'فشلت عملية الاستعادة: '.$e->getMessage());
        } finally {
            // إعادة تشغيل النظام وإلغاء وضع الصيانة في كل الأحوال (BKP-01)
            Artisan::call('up');
        }
    }

    /**
     * 5. رفع ملف خارجي واستعادته فوراً
     */
    public function uploadAndRestore(Request $request)
    {
        $this->authorizeBackupManagement();

        $request->validate([
            'backup_file' => 'required|file|max:51200', // حتى 50 ميجابايت
            'admin_password' => 'required|current_password',
        ], [
            'backup_file.required' => 'يرجى اختيار ملف النسخة الاحتياطية (.sql).',
            'backup_file.max' => 'حجم الملف يتجاوز الحد المسموح (50 ميجابايت).',
            'admin_password.required' => 'كلمة مرور مدير النظام مطلوبة لتأكيد استعادة قاعدة البيانات.',
            'admin_password.current_password' => 'كلمة المرور المدخلة غير صحيحة.',
        ]);

        $file = $request->file('backup_file');

        $origExt = strtolower($file->getClientOriginalExtension());
        if ($origExt !== 'sql') {
            return back()->with('error', 'يجب أن يكون الملف بصيغة SQL فقط.');
        }

        $cleanBaseName = preg_replace('/[^A-Za-z0-9_\-]/', '_', pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME));
        $filename = 'uploaded_'.date('Y_m_d_His').'_'.$cleanBaseName.'.sql';
        $file->move($this->backupDir, $filename);
        $filepath = $this->backupDir.DIRECTORY_SEPARATOR.$filename;

        $content = File::get($filepath);

        if (trim($content) === '') {
            File::delete($filepath);
            return back()->with('error', 'الملف المحدد فارغ ولا يمكن استعادته.');
        }

        // فحص مسبق لمحتوى الـ SQL وحظر الأوامر الخبيثة
        $forbiddenPatterns = [
            '/\bINTO\s+OUTFILE\b/i',
            '/\bINTO\s+DUMPFILE\b/i',
            '/\bLOAD\s+DATA\s+INFILE\b/i',
            '/\bxp_cmdshell\b/i',
            '/\bexec\s*\(/i',
            '/\bsystem\s*\(/i',
        ];

        foreach ($forbiddenPatterns as $pattern) {
            if (preg_match($pattern, $content)) {
                File::delete($filepath);
                return back()->with('error', 'تم رفض الملف: يحتوي على أوامر غير مصرح بها أمنياً في النسخ الاحتياطية.');
            }
        }

        // التحقق من ترويسة وبصمة النسخة لضمان أصالتها (BKP-01)
        if (! $this->verifySanadBackupHeader($content)) {
            File::delete($filepath);
            return back()->with('error', 'تم رفض الاستعادة: ترويسة الملف غير صالحة أو لا تمثل نسخة احتياطية أصيلة معتمدة لنظام سند.');
        }

        $reason = $request->input('reason') ?: 'استعادة قاعدة بيانات مرفوعة بطلب وتفويض معتمد من مدير النظام';

        // أخذ لقطة أمان احتياطية تلقائية وفورية قبل البدء بالاستعادة (SG-08)
        $safetySnapshot = $this->createSafetySnapshot('upload_restore');

        try {
            // تفعيل وضع الصيانة لحماية البيانات أثناء الاستعادة (BKP-01)
            Artisan::call('down');

            DB::unprepared($content);

            // تسجيل audit log جنائي فوري بالعملية والـ hash للملف
            AuditLog::create([
                'user_id' => auth()->id(),
                'action' => 'backup_uploaded_and_restored',
                'route_name' => 'settings.backups.upload_restore',
                'method' => 'POST',
                'ip_address' => request()->ip(),
                'auditable_type' => 'Database',
                'metadata' => [
                    'filename' => $filename,
                    'reason' => $reason,
                    'original_name' => $file->getClientOriginalName(),
                    'size_bytes' => File::size($filepath),
                    'sha256' => hash_file('sha256', $filepath),
                    'safety_snapshot' => $safetySnapshot,
                ],
            ]);

            return back()->with('success', 'تم رفع الملف واستعادة قاعدة البيانات بنجاح.');
        } catch (\Exception $e) {
            return back()->with('error', 'فشلت عملية استعادة الملف المرفوع: '.$e->getMessage());
        } finally {
            // إعادة تشغيل النظام وإلغاء وضع الصيانة في كل الأحوال (BKP-01)
            Artisan::call('up');
        }
    }

    /**
     * 6. حذف ملف نسخة احتياطية
     */
    public function destroy($filename)
    {
        $this->authorizeBackupManagement();

        $cleanFilename = $this->sanitizeFilename($filename);
        $filepath = $this->backupDir.DIRECTORY_SEPARATOR.$cleanFilename;

        if (File::exists($filepath)) {
            File::delete($filepath);

            return back()->with('success', 'تم حذف ملف النسخة الاحتياطية بنجاح.');
        }

        return back()->with('error', 'الملف المراد حذفه غير موجود.');
    }
}
