<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class BackupSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function shouldAuthenticate(): bool
    {
        return false;
    }

    protected function getSuperAdmin(): User
    {
        $admin = User::factory()->create();
        $role = Role::firstOrCreate(['name' => 'super_admin', 'display_name' => 'مدير النظام']);
        $admin->roles()->attach($role->id);

        return $admin;
    }

    public function test_path_traversal_in_backup_download_is_rejected(): void
    {
        $admin = $this->getSuperAdmin();

        // محاولة path traversal للوصول لملف .env
        $response = $this->actingAs($admin)->get('/settings/backups/download/..%2F..%2F.env');
        $response->assertNotFound();

        // محاولة اسم ملف بامتداد غير sql
        $response2 = $this->actingAs($admin)->get('/settings/backups/download/malicious.php');
        $response2->assertNotFound();
    }

    public function test_download_backup_logs_audit_trail_with_sha256(): void
    {
        $admin = $this->getSuperAdmin();
        $backupDir = storage_path('app/backups');
        if (! File::exists($backupDir)) {
            File::makeDirectory($backupDir, 0700, true);
        }

        $testFile = 'backup_download_audit_test.sql';
        $testPath = $backupDir . DIRECTORY_SEPARATOR . $testFile;
        File::put($testPath, '-- Sanad test backup content');

        try {
            $response = $this->actingAs($admin)->get(route('settings.backups.download', $testFile));
            $response->assertOk();

            $this->assertDatabaseHas('audit_logs', [
                'user_id' => $admin->id,
                'action' => 'backup_downloaded',
                'route_name' => 'settings.backups.download',
            ]);
        } finally {
            if (File::exists($testPath)) {
                File::delete($testPath);
            }
        }
    }

    public function test_non_super_admin_cannot_access_backups(): void
    {
        $regularUser = User::factory()->create();

        $response = $this->actingAs($regularUser)->get(route('settings.backups.index'));
        $response->assertForbidden();

        $createResponse = $this->actingAs($regularUser)->post(route('settings.backups.create'));
        $createResponse->assertForbidden();

        $restoreResponse = $this->actingAs($regularUser)->post(route('settings.backups.restore', 'sample.sql'));
        $restoreResponse->assertForbidden();

        $uploadResponse = $this->actingAs($regularUser)->post(route('settings.backups.upload_restore'));
        $uploadResponse->assertForbidden();

        $destroyResponse = $this->actingAs($regularUser)->delete(route('settings.backups.destroy', 'sample.sql'));
        $destroyResponse->assertForbidden();
    }

    public function test_super_admin_can_create_backup_streamed_with_sha256(): void
    {
        $admin = $this->getSuperAdmin();
        $backupDir = storage_path('app/backups');
        if (! File::exists($backupDir)) {
            File::makeDirectory($backupDir, 0755, true);
        }

        $beforeFiles = collect(File::files($backupDir))->map(fn($f) => $f->getFilename())->all();

        $response = $this->actingAs($admin)->post(route('settings.backups.create'));
        $response->assertRedirect();
        $response->assertSessionHas('success');

        $afterFiles = collect(File::files($backupDir))->map(fn($f) => $f->getFilename())->all();
        $newFiles = array_diff($afterFiles, $beforeFiles);

        $sqlFile = null;
        foreach ($newFiles as $f) {
            if (str_ends_with($f, '.sql')) {
                $sqlFile = $f;
                break;
            }
        }

        $this->assertNotNull($sqlFile, 'يجب إنشاء ملف نسخة احتياطية بامتداد .sql');
        $sqlPath = $backupDir . DIRECTORY_SEPARATOR . $sqlFile;
        $shaPath = $sqlPath . '.sha256';

        try {
            $this->assertFileExists($sqlPath);
            $this->assertGreaterThan(0, File::size($sqlPath));
            $this->assertFileExists($shaPath);

            $content = File::get($sqlPath);
            $this->assertStringContainsString('-- نظام سند المالي', $content);
            $this->assertEquals(hash_file('sha256', $sqlPath), trim(File::get($shaPath)));
        } finally {
            if (File::exists($sqlPath)) File::delete($sqlPath);
            if (File::exists($shaPath)) File::delete($shaPath);
        }
    }

    public function test_super_admin_can_restore_valid_sql_backup(): void
    {
        $admin = $this->getSuperAdmin();
        $backupDir = storage_path('app/backups');
        if (! File::exists($backupDir)) {
            File::makeDirectory($backupDir, 0755, true);
        }

        $testFile = 'backup_test_restore_valid.sql';
        $testPath = $backupDir.DIRECTORY_SEPARATOR.$testFile;
        File::put($testPath, '-- Sanad test backup file');

        try {
            $response = $this->actingAs($admin)->post(route('settings.backups.restore', $testFile));
            $response->assertRedirect();
            $response->assertSessionHas('success');
        } finally {
            if (File::exists($testPath)) {
                File::delete($testPath);
            }
        }
    }

    public function test_restore_nonexistent_file_returns_error(): void
    {
        $admin = $this->getSuperAdmin();

        $response = $this->actingAs($admin)->post(route('settings.backups.restore', 'non_existent_backup_file.sql'));
        $response->assertRedirect();
        $response->assertSessionHas('error', 'الملف المحدد غير موجود.');
    }

    public function test_upload_and_restore_rejects_non_sql_files(): void
    {
        $admin = $this->getSuperAdmin();
        $fakeScript = UploadedFile::fake()->create('malicious.php', 20, 'application/x-php');

        $response = $this->actingAs($admin)->post(route('settings.backups.upload_restore'), [
            'backup_file' => $fakeScript,
            'admin_password' => 'password',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('error', 'يجب أن يكون الملف بصيغة SQL فقط.');
    }

    public function test_upload_and_restore_valid_sql_file(): void
    {
        $admin = $this->getSuperAdmin();
        $fakeSql = UploadedFile::fake()->createWithContent('upload_test.sql', '-- Sanad valid SQL backup dump');

        $response = $this->actingAs($admin)->post(route('settings.backups.upload_restore'), [
            'backup_file' => $fakeSql,
            'admin_password' => 'password',
            'reason' => 'اختبار استعادة نسخة معتمدة',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        // تنظيف الملف المرفوع ولSnapshots من مجلد النسخ
        $backupDir = storage_path('app/backups');
        $files = File::files($backupDir);
        foreach ($files as $file) {
            if (str_contains($file->getFilename(), 'upload_test') || str_contains($file->getFilename(), 'snapshot_before_upload_restore')) {
                File::delete($file->getRealPath());
                $shaFile = $file->getRealPath() . '.sha256';
                if (File::exists($shaFile)) File::delete($shaFile);
            }
        }
    }

    public function test_upload_and_restore_rejects_non_sanad_header(): void
    {
        $admin = $this->getSuperAdmin();
        $fakeSql = UploadedFile::fake()->createWithContent('random_script.sql', 'CREATE TABLE random_users (id INT);');

        $response = $this->actingAs($admin)->post(route('settings.backups.upload_restore'), [
            'backup_file' => $fakeSql,
            'admin_password' => 'password',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('error', 'تم رفض الاستعادة: ترويسة الملف غير صالحة أو لا تمثل نسخة احتياطية أصيلة معتمدة لنظام سند.');
    }

    public function test_stored_backup_restore_rejects_non_sanad_header(): void
    {
        $admin = $this->getSuperAdmin();
        $backupDir = storage_path('app/backups');
        if (! File::exists($backupDir)) {
            File::makeDirectory($backupDir, 0755, true);
        }

        $testFile = 'backup_arbitrary_test.sql';
        $testPath = $backupDir . DIRECTORY_SEPARATOR . $testFile;
        File::put($testPath, "SELECT * FROM settings;\nINSERT INTO test VALUES(1);");

        try {
            $response = $this->actingAs($admin)->post(route('settings.backups.restore', $testFile));
            $response->assertRedirect();
            $response->assertSessionHas('error', 'تم رفض الاستعادة: ترويسة الملف غير صالحة أو لا تمثل نسخة احتياطية أصيلة معتمدة لنظام سند.');
        } finally {
            if (File::exists($testPath)) {
                File::delete($testPath);
            }
        }
    }

    public function test_upload_and_restore_requires_valid_admin_password(): void
    {
        $admin = $this->getSuperAdmin();
        $fakeSql = UploadedFile::fake()->createWithContent('upload_pass_test.sql', '-- Valid SQL');

        // بدون كلمة مرور
        $responseNoPass = $this->actingAs($admin)->post(route('settings.backups.upload_restore'), [
            'backup_file' => $fakeSql,
        ]);
        $responseNoPass->assertSessionHasErrors(['admin_password']);

        // بكلمة مرور خاطئة
        $responseWrongPass = $this->actingAs($admin)->post(route('settings.backups.upload_restore'), [
            'backup_file' => $fakeSql,
            'admin_password' => 'wrong-pass-12345',
        ]);
        $responseWrongPass->assertSessionHasErrors(['admin_password']);
    }

    public function test_upload_and_restore_rejects_malicious_sql_patterns(): void
    {
        $admin = $this->getSuperAdmin();
        $maliciousSql = UploadedFile::fake()->createWithContent('malicious_dump.sql', "SELECT * FROM users INTO OUTFILE '/tmp/dump.txt';");

        $response = $this->actingAs($admin)->post(route('settings.backups.upload_restore'), [
            'backup_file' => $maliciousSql,
            'admin_password' => 'password',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('error', 'تم رفض الملف: يحتوي على أوامر غير مصرح بها أمنياً في النسخ الاحتياطية.');
    }

    public function test_super_admin_can_destroy_backup(): void
    {
        $admin = $this->getSuperAdmin();
        $backupDir = storage_path('app/backups');
        if (! File::exists($backupDir)) {
            File::makeDirectory($backupDir, 0755, true);
        }

        $testFile = 'backup_to_be_destroyed.sql';
        $testPath = $backupDir.DIRECTORY_SEPARATOR.$testFile;
        File::put($testPath, '-- Disposable backup');

        $response = $this->actingAs($admin)->delete(route('settings.backups.destroy', $testFile));
        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertFalse(File::exists($testPath));
    }

    public function test_destroy_nonexistent_backup_returns_error(): void
    {
        $admin = $this->getSuperAdmin();

        $response = $this->actingAs($admin)->delete(route('settings.backups.destroy', 'ghost_file.sql'));
        $response->assertRedirect();
        $response->assertSessionHas('error', 'الملف المراد حذفه غير موجود.');
    }

    /**
     * SG-08: التحقق من عمل بوابة الصلاحيات settings.backups.manage على مستوى المسارات
     */
    public function test_user_with_explicit_permission_can_access_backups(): void
    {
        $user = User::factory()->create();
        $perm = \App\Models\Permission::firstOrCreate(
            ['name' => 'settings.backups.manage'],
            ['group' => 'settings', 'display_name' => 'إدارة النسخ', 'description' => 'إدارة النسخ']
        );
        $role = \App\Models\Role::firstOrCreate(
            ['name' => 'backup_manager_role'],
            ['display_name' => 'Backup Manager', 'description' => 'Backup Manager']
        );
        $role->permissions()->syncWithoutDetaching([$perm->id]);
        $user->roles()->syncWithoutDetaching([$role->id]);

        $response = $this->actingAs($user)->get(route('settings.backups.index'));
        $response->assertOk();
    }

    /**
     * SG-08: ترتيب ملفات النسخ الاحتياطي بالتاريخ الحقيقي بدلاً من الترتيب الأبجدي للاسم
     */
    public function test_backups_are_sorted_by_timestamp_not_alphabetical_name(): void
    {
        $admin = $this->getSuperAdmin();
        $backupDir = storage_path('app/backups');
        if (! File::exists($backupDir)) {
            File::makeDirectory($backupDir, 0755, true);
        }

        $oldFile = 'uploaded_2020_01_01.sql';
        $newFile = 'backup_sandoq_2026_10_25.sql';

        $oldPath = $backupDir . DIRECTORY_SEPARATOR . $oldFile;
        $newPath = $backupDir . DIRECTORY_SEPARATOR . $newFile;

        File::put($oldPath, '-- Old file');
        touch($oldPath, now()->subDays(5)->timestamp);

        File::put($newPath, '-- New file');
        touch($newPath, now()->timestamp);

        try {
            $response = $this->actingAs($admin)->get(route('settings.backups.index'));
            $response->assertOk();
            $backups = $response->viewData('backups');
            $this->assertNotEmpty($backups);
            // newFile must come before oldFile even though 'uploaded' > 'backup' alphabetically
            $firstBackup = $backups[0]['name'];
            $this->assertEquals($newFile, $firstBackup);
        } finally {
            if (File::exists($oldPath)) File::delete($oldPath);
            if (File::exists($newPath)) File::delete($newPath);
        }
    }

    /**
     * SG-08: أخذ لقطة أمان احتياطية تلقائية قبل تنفيذ الاستعادة
     */
    public function test_restore_creates_safety_snapshot_before_execution(): void
    {
        $admin = $this->getSuperAdmin();
        $backupDir = storage_path('app/backups');
        if (! File::exists($backupDir)) {
            File::makeDirectory($backupDir, 0755, true);
        }

        $testFile = 'backup_test_safety_check.sql';
        $testPath = $backupDir . DIRECTORY_SEPARATOR . $testFile;
        File::put($testPath, '-- Sanad test valid restore content');

        try {
            $response = $this->actingAs($admin)->post(route('settings.backups.restore', $testFile));
            $response->assertRedirect();
            $response->assertSessionHas('success');

            // التحقق من إنشاء لقطة الأمان
            $files = File::files($backupDir);
            $hasSafetySnapshot = false;
            foreach ($files as $file) {
                if (str_contains($file->getFilename(), 'safety_snapshot_before_restore')) {
                    $hasSafetySnapshot = true;
                    File::delete($file->getRealPath());
                    $shaFile = $file->getRealPath() . '.sha256';
                    if (File::exists($shaFile)) File::delete($shaFile);
                }
            }
            $this->assertTrue($hasSafetySnapshot, 'يجب توليد نسخة أمان تلقائية قبل تنفيذ الاستعادة');
        } finally {
            if (File::exists($testPath)) File::delete($testPath);
        }
    }

    /**
     * SG-08: رفض استعادة الملفات الفارغة أو المحتوية على أكواد خبيثة
     */
    public function test_restore_rejects_empty_and_malicious_files(): void
    {
        $admin = $this->getSuperAdmin();
        $backupDir = storage_path('app/backups');
        if (! File::exists($backupDir)) {
            File::makeDirectory($backupDir, 0755, true);
        }

        // 1. ملف فارغ
        $emptyFile = 'backup_empty_test.sql';
        $emptyPath = $backupDir . DIRECTORY_SEPARATOR . $emptyFile;
        File::put($emptyPath, "   \n\t  ");

        // 2. ملف خبيث
        $maliciousFile = 'backup_malicious_test.sql';
        $maliciousPath = $backupDir . DIRECTORY_SEPARATOR . $maliciousFile;
        File::put($maliciousPath, "SELECT * FROM users INTO OUTFILE '/tmp/bad.txt';");

        try {
            $resEmpty = $this->actingAs($admin)->post(route('settings.backups.restore', $emptyFile));
            $resEmpty->assertRedirect();
            $resEmpty->assertSessionHas('error', 'الملف المحدد فارغ ولا يمكن استعادته.');

            $resMal = $this->actingAs($admin)->post(route('settings.backups.restore', $maliciousFile));
            $resMal->assertRedirect();
            $resMal->assertSessionHas('error', 'تم رفض الاستعادة: يحتوي الملف على أوامر غير مصرح بها أمنياً.');
        } finally {
            if (File::exists($emptyPath)) File::delete($emptyPath);
            if (File::exists($maliciousPath)) File::delete($maliciousPath);
        }
    }
}
