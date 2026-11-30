<?php

namespace Tests\Feature;

use App\Services\Licensing\HardwareFingerprintService;
use App\Services\Licensing\LicenseGeneratorService;
use App\Services\Licensing\LicenseSecurityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SanadLicensingAndTrialTest extends TestCase
{
    use RefreshDatabase;

    /**
     * اختبار التحقق من بصمة وتوقيع الملكية الفكرية لصاحب المشروع
     */
    public function test_ownership_certificate_is_verified_successfully(): void
    {
        $result = LicenseSecurityService::verifyOwnershipCertificate();

        $this->assertTrue($result['verified']);
        $this->assertEquals('هيثم محمد (Haitham Mohamed)', $result['certificate']['developer']);
        $this->assertNotEmpty($result['signature']);
    }

    /**
     * اختبار استخراج كود الجهاز HWID بتنسيق SND-XXXX-XXXX-XXXX-XXXX
     */
    public function test_hardware_fingerprint_is_generated_and_formatted_correctly(): void
    {
        $hwid1 = HardwareFingerprintService::getHwid();
        $this->assertMatchesRegularExpression('/^SND-[A-Z0-9]{4}-[A-Z0-9]{4}-[A-Z0-9]{4}-[A-Z0-9]{4}$/', $hwid1);

        // التحقق من ثبات واستقرار البصمة لنفس الجهاز
        HardwareFingerprintService::resetCache();
        $hwid2 = HardwareFingerprintService::getHwid();
        $this->assertEquals($hwid1, $hwid2);
    }

    /**
     * LIC-02: اختبار أن بيئتين مختلفتين تنتجان بصمتين مختلفتين
     */
    public function test_different_environments_produce_different_hwid(): void
    {
        $origKey = config('app.key');
        try {
            HardwareFingerprintService::resetCache();
            $cacheFile = storage_path('app/.hwid');
            if (file_exists($cacheFile)) {
                @unlink($cacheFile);
            }

            config(['app.key' => 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=']);
            $hwidA = HardwareFingerprintService::getHwid();

            HardwareFingerprintService::resetCache();
            if (file_exists($cacheFile)) {
                @unlink($cacheFile);
            }

            config(['app.key' => 'base64:BBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBB=']);
            $hwidB = HardwareFingerprintService::getHwid();

            $this->assertNotEquals($hwidA, $hwidB);
        } finally {
            config(['app.key' => $origKey]);
            HardwareFingerprintService::resetCache();
            $cacheFile = storage_path('app/.hwid');
            if (file_exists($cacheFile)) {
                @unlink($cacheFile);
            }
        }
    }

    /**
     * اختبار توليد ترخيص تجريبي وتثبيته والتحقق من صلاحيته
     */
    public function test_trial_license_can_be_generated_and_validated(): void
    {
        config(['licensing.enabled' => true]);

        $hwid = HardwareFingerprintService::getHwid();
        $generated = LicenseGeneratorService::generateLicense([
            'hwid' => $hwid,
            'type' => 'trial',
            'days' => 15,
            'client_name' => 'صندوق فحص التراخيص',
            'max_members' => 50,
        ]);

        $tempLicenseFile = sys_get_temp_dir().'/sanad_test_'.uniqid().'.license';
        config(['licensing.license_file' => $tempLicenseFile]);

        // تثبيت الترخيص
        file_put_contents($tempLicenseFile, $generated['serial_key']);

        // التحقق من صحة الترخيص
        $validation = LicenseSecurityService::validateLicense();

        $this->assertTrue($validation['valid']);
        $this->assertEquals('active_trial', $validation['status']);
        $this->assertEquals('trial', $validation['type']);
        $this->assertEquals(50, $validation['max_members']);
        $this->assertTrue($validation['watermark']);
        $this->assertEquals($hwid, $validation['hwid']);

        if (file_exists($tempLicenseFile)) {
            @unlink($tempLicenseFile);
        }
    }

    /**
     * اختبار كشف عدم مطابقة عتاد الجهاز (HWID Mismatch / Node-Locking)
     */
    public function test_license_fails_when_hwid_does_not_match(): void
    {
        config(['licensing.enabled' => true]);

        $foreignHwid = 'SND-0000-1111-2222-3333';
        $generated = LicenseGeneratorService::generateLicense([
            'hwid' => $foreignHwid,
            'type' => 'commercial',
            'days' => 0,
            'client_name' => 'عميل آخر',
        ]);

        $tempLicenseFile = sys_get_temp_dir().'/sanad_mismatch_'.uniqid().'.license';
        config(['licensing.license_file' => $tempLicenseFile]);

        file_put_contents($tempLicenseFile, $generated['serial_key']);

        $validation = LicenseSecurityService::validateLicense();

        $this->assertFalse($validation['valid']);
        $this->assertEquals('hwid_mismatch', $validation['status']);

        if (file_exists($tempLicenseFile)) {
            @unlink($tempLicenseFile);
        }
    }

    /**
     * اختبار كشف انتهاء صلاحية النسخة التجريبية (Expired License)
     */
    public function test_license_fails_when_expired(): void
    {
        config(['licensing.enabled' => true]);

        $hwid = HardwareFingerprintService::getHwid();
        $generated = LicenseGeneratorService::generateLicense([
            'hwid' => $hwid,
            'type' => 'trial',
            'expires_at' => '2020-01-01', // تاريخ منتهٍ في الماضي
            'client_name' => 'عميل منتهي التجربة',
        ]);

        $tempLicenseFile = sys_get_temp_dir().'/sanad_expired_'.uniqid().'.license';
        config(['licensing.license_file' => $tempLicenseFile]);

        file_put_contents($tempLicenseFile, $generated['serial_key']);

        $validation = LicenseSecurityService::validateLicense();

        $this->assertFalse($validation['valid']);
        $this->assertEquals('expired', $validation['status']);

        if (file_exists($tempLicenseFile)) {
            @unlink($tempLicenseFile);
        }
    }

    /**
     * LIC-03: اختبار أن فشل كتابة ملف الحارس يؤدي إلى رفض صريح وليس تمرير صامت
     */
    public function test_clock_rollback_fails_explicitly_when_guard_file_cannot_be_written(): void
    {
        $origGuard = config('licensing.guard_file');
        // مسار غير صالح للكتابة على الإطلاق
        config(['licensing.guard_file' => '://invalid_path/file.guard']);

        try {
            $result = LicenseSecurityService::verifyAntiClockRollback();
            $this->assertFalse($result, 'يجب أن يفشل الفحص صراحةً عند تعذر كتابة ملف الحارس');
        } finally {
            config(['licensing.guard_file' => $origGuard]);
        }
    }

    /**
     * LIC-03: اختبار كشف التلاعب اليدوي بملف حارس الساعة
     */
    public function test_clock_rollback_detects_tampered_guard_file(): void
    {
        $origGuard = config('licensing.guard_file');
        $tempGuard = sys_get_temp_dir().'/sanad_tampered_'.uniqid().'.guard';
        config(['licensing.guard_file' => $tempGuard]);

        // كتابة قيمة بدون توقيع HMAC الصحيح
        file_put_contents($tempGuard, 'fake_invalid_hmac_signature:'.time());

        try {
            $result = LicenseSecurityService::verifyAntiClockRollback();
            $this->assertFalse($result, 'يجب كشف التلاعب اليدوي بملف الحارس ورفضه');
        } finally {
            config(['licensing.guard_file' => $origGuard]);
            if (file_exists($tempGuard)) @unlink($tempGuard);
        }
    }

    /**
     * LIC-03: اختبار أن التقاطع مع قاعدة البيانات يكشف تراجع الساعة حتى لو حُذف ملف الحارس
     */
    public function test_clock_rollback_cross_checks_database_timestamps(): void
    {
        $origGuard = config('licensing.guard_file');
        $tempGuard = sys_get_temp_dir().'/sanad_db_clock_'.uniqid().'.guard';
        config(['licensing.guard_file' => $tempGuard]);

        // تسجيل حركة في المستقبل في جدول التدقيق (ساعة النظام كانت متقدمة بساعتين)
        \Illuminate\Support\Facades\DB::table('audit_logs')->insert([
            'user_id' => null,
            'action' => 'future_activity',
            'route_name' => 'test',
            'method' => 'POST',
            'ip_address' => '127.0.0.1',
            'created_at' => now()->addHours(2)->toDateTimeString(),
            'updated_at' => now()->addHours(2)->toDateTimeString(),
        ]);

        try {
            // حتى لو لم يكن هناك ملف حارس، يجب أن يكشف تراجع الساعة عن تواريخ الحركات المسجلة في القاعدة
            $result = LicenseSecurityService::verifyAntiClockRollback();
            $this->assertFalse($result, 'يجب أن يكتشف تراجع الساعة بناء على أحدث سجل بقاعدة البيانات');
        } finally {
            config(['licensing.guard_file' => $origGuard]);
            if (file_exists($tempGuard)) @unlink($tempGuard);
        }
    }

    /**
     * LIC-01: اختبار فرض حد النسخة التجريبية على إنشاء واستيراد الأعضاء
     */
    public function test_trial_max_members_limit_blocks_member_creation_and_import(): void
    {
        config(['licensing.enabled' => true]);

        $hwid = HardwareFingerprintService::getHwid();
        $generated = LicenseGeneratorService::generateLicense([
            'hwid' => $hwid,
            'type' => 'trial',
            'days' => 15,
            'client_name' => 'صندوق تجريبي',
            'max_members' => 2,
        ]);

        $tempLicenseFile = sys_get_temp_dir().'/sanad_trial_limit_'.uniqid().'.license';
        config(['licensing.license_file' => $tempLicenseFile]);
        file_put_contents($tempLicenseFile, $generated['serial_key']);

        try {
            // إنشاء عضوين للوصول إلى الحد الأقصى (2)
            \App\Models\Member::create([
                'national_id' => '29001011234567',
                'name' => 'عضو تجريبي أول',
                'hiring_date' => '2010-01-01',
                'join_date' => '2010-01-01',
            ]);
            \App\Models\Member::create([
                'national_id' => '29001011234568',
                'name' => 'عضو تجريبي ثان',
                'hiring_date' => '2010-01-01',
                'join_date' => '2010-01-01',
            ]);

            $this->assertEquals(2, \App\Models\Member::count());

            // محاولة إنشاء عضو ثالث عبر Eloquent يجب أن تُرمى باستثناء
            $this->expectException(\RuntimeException::class);
            $this->expectExceptionMessage('الحد الأقصى المسموح به في النسخة التجريبية');

            \App\Models\Member::create([
                'national_id' => '29001011234569',
                'name' => 'عضو تجريبي ثالث يتجاوز السقف',
                'hiring_date' => '2010-01-01',
                'join_date' => '2010-01-01',
            ]);
        } finally {
            config(['licensing.enabled' => false]);
            if (file_exists($tempLicenseFile)) {
                @unlink($tempLicenseFile);
            }
        }
    }

    /**
     * LIC-04: اختبار أن إدخال سيريال غير صالح لا يُفسد الترخيص السليم القائم
     */
    public function test_invalid_license_key_does_not_corrupt_existing_valid_license(): void
    {
        config(['licensing.enabled' => true]);

        $hwid = HardwareFingerprintService::getHwid();
        $generated = LicenseGeneratorService::generateLicense([
            'hwid' => $hwid,
            'type' => 'trial',
            'days' => 20,
            'client_name' => 'صندوق تجريبي قائم',
        ]);

        $tempLicenseFile = sys_get_temp_dir().'/sanad_valid_preserve_'.uniqid().'.license';
        config(['licensing.license_file' => $tempLicenseFile]);
        file_put_contents($tempLicenseFile, $generated['serial_key']);

        try {
            // التحقق أن الترخيص سليم ونشط
            $initialState = LicenseSecurityService::validateLicense();
            $this->assertTrue($initialState['valid']);

            // استدعاء التفعيل بسيريال معطوب من قبل مدير نظام
            $admin = \App\Models\User::factory()->create();
            $role = \App\Models\Role::firstOrCreate(['name' => 'super_admin'], ['display_name' => 'مدير النظام']);
            $admin->roles()->syncWithoutDetaching([$role->id]);

            $response = $this->actingAs($admin)->post(route('license.activate'), [
                'serial_key' => 'corrupted-non-base64-random-garbage',
            ]);

            $response->assertSessionHasErrors(['serial_key']);

            // التحقق أن محتوى الملف لم يُستبدل ولا يزال الترخيص الأصلي صالحاً تماماً
            $afterState = LicenseSecurityService::validateLicense();
            $this->assertTrue($afterState['valid']);
            $this->assertEquals($generated['serial_key'], file_get_contents($tempLicenseFile));
        } finally {
            config(['licensing.enabled' => false]);
            if (file_exists($tempLicenseFile)) @unlink($tempLicenseFile);
        }
    }

    /**
     * LIC-04: اختبار منع استبدال ترخيص سارٍ من قِبل مستخدم غير مصرح له
     */
    public function test_active_license_cannot_be_replaced_without_super_admin(): void
    {
        config(['licensing.enabled' => true]);

        $hwid = HardwareFingerprintService::getHwid();
        $generated = LicenseGeneratorService::generateLicense([
            'hwid' => $hwid,
            'type' => 'commercial',
            'days' => 0,
            'client_name' => 'صندوق الطرق',
        ]);

        $tempLicenseFile = sys_get_temp_dir().'/sanad_comm_'.uniqid().'.license';
        config(['licensing.license_file' => $tempLicenseFile]);
        file_put_contents($tempLicenseFile, $generated['serial_key']);

        try {
            // محاولة استبدال من زائر غير مسجل (Guest)
            auth()->logout();
            $responseGuest = $this->post(route('license.activate'), [
                'serial_key' => 'any-key',
            ]);
            $responseGuest->assertSessionHasErrors(['serial_key']);

            // محاولة استبدال من مستخدم عادي ليس super_admin
            $regularUser = \App\Models\User::factory()->create();
            $responseRegular = $this->actingAs($regularUser)->post(route('license.activate'), [
                'serial_key' => 'any-key',
            ]);
            $responseRegular->assertForbidden();
        } finally {
            config(['licensing.enabled' => false]);
            if (file_exists($tempLicenseFile)) @unlink($tempLicenseFile);
        }
    }
}
