<?php

namespace App\Services\Licensing;

use Carbon\Carbon;

class LicenseSecurityService
{
    /**
     * فحص وتأكيد بصمة الملكية الفكرية لصاحب المشروع عبر فك التوقيع الرقمي
     */
    public static function verifyOwnershipCertificate(): array
    {
        $certConfig = config('licensing.ownership_certificate', []);
        $publicKeyBase64 = config('licensing.public_key');

        if (empty($certConfig) || empty($publicKeyBase64)) {
            return [
                'verified' => false,
                'message' => 'ملف إعدادات البصمة أو المفتاح العام غير مكتمل.',
                'details' => [],
            ];
        }

        $signatureBase64 = $certConfig['signature'] ?? '';
        $certificateData = [
            'developer' => $certConfig['developer'] ?? '',
            'role' => $certConfig['role'] ?? '',
            'company' => $certConfig['company'] ?? '',
            'system_name' => $certConfig['system_name'] ?? '',
            'governing_legislation' => $certConfig['governing_legislation'] ?? '',
            'jurisdiction' => $certConfig['jurisdiction'] ?? '',
            'copyright_notice' => $certConfig['copyright_notice'] ?? '',
            'created_year' => $certConfig['created_year'] ?? '',
            'engine_version' => $certConfig['engine_version'] ?? '',
        ];

        $payloadJson = json_encode($certificateData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $publicKey = base64_decode($publicKeyBase64);
        $signature = base64_decode($signatureBase64);

        $isValid = false;
        if (function_exists('sodium_crypto_sign_verify_detached') && strlen($publicKey) === 32 && strlen($signature) === 64) {
            $isValid = sodium_crypto_sign_verify_detached($signature, $payloadJson, $publicKey);
        }

        return [
            'verified' => $isValid,
            'message' => $isValid
                ? 'تم التحقق من صحة التوقيع الرقمي لبصمة الملكية الفكرية بنجاح 100% (غير قابلة للتزوير).'
                : 'تحذير أمني: تم التلاعب ببيانات الملكية الفكرية أو أن التوقيع الرقمي غير متطابق!',
            'certificate' => $certificateData,
            'signature' => $signatureBase64,
            'public_key' => $publicKeyBase64,
        ];
    }

    /**
     * فحص شامل لحالة الترخيص الحالي على الجهاز
     */
    public static function validateLicense(): array
    {
        // إذا كان الفحص معطلاً (في بيئة التطوير الأساسية Sanad5)
        if (! config('licensing.enabled', false)) {
            return [
                'enforced' => false,
                'valid' => true,
                'status' => 'development_unrestricted',
                'type' => 'developer_master',
                'message' => 'بيئة التطوير المفتوحة (غير مقيدة بترخيص).',
                'watermark' => false,
                'watermark_text' => null,
                'days_remaining' => 9999,
                'max_members' => null,
                'client_name' => 'بيئة التطوير الرئيسية للمطور',
                'hwid' => HardwareFingerprintService::getHwid(),
            ];
        }

        $licenseFile = config('licensing.license_file');
        if (! file_exists($licenseFile)) {
            return [
                'enforced' => true,
                'valid' => false,
                'status' => 'missing_license',
                'type' => 'unlicensed',
                'message' => 'البرنامج غير مرخص على هذا الجهاز. يرجى إدخال كود التفعيل للتشغيل.',
                'watermark' => true,
                'watermark_text' => 'نسخة غير مرخصة',
                'days_remaining' => 0,
                'max_members' => 0,
                'client_name' => 'غير مسجل',
                'hwid' => HardwareFingerprintService::getHwid(),
            ];
        }

        $rawContent = trim((string) @file_get_contents($licenseFile));

        return self::validateLicenseString($rawContent);
    }

    /**
     * التحقق من صحة كود وحزمة الترخيص برمجياً دون الحاجة لكتابتها على القرص (LIC-04)
     */
    public static function validateLicenseString(string $rawContent): array
    {
        $rawContent = trim($rawContent);
        $decoded = self::decodeLicensePayload($rawContent);

        if (! $decoded || ! isset($decoded['payload']) || ! isset($decoded['signature'])) {
            return [
                'enforced' => true,
                'valid' => false,
                'status' => 'corrupted_license',
                'type' => 'unlicensed',
                'message' => 'ملف الترخيص تالف أو غير صالح.',
                'watermark' => true,
                'watermark_text' => 'نسخة تالفة الترخيص',
                'days_remaining' => 0,
                'max_members' => 0,
                'client_name' => 'غير معروف',
                'hwid' => HardwareFingerprintService::getHwid(),
            ];
        }

        $payload = $decoded['payload'];
        $signatureBase64 = $decoded['signature'];
        $publicKey = base64_decode(config('licensing.public_key'));

        // 1. التحقق من التوقيع الرقمي للترخيص
        $payloadJson = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $signature = base64_decode($signatureBase64);

        $isSigValid = false;
        if (function_exists('sodium_crypto_sign_verify_detached') && strlen($publicKey) === 32 && strlen($signature) === 64) {
            $isSigValid = sodium_crypto_sign_verify_detached($signature, $payloadJson, $publicKey);
        }

        if (! $isSigValid) {
            return [
                'enforced' => true,
                'valid' => false,
                'status' => 'invalid_signature',
                'type' => 'counterfeit',
                'message' => 'سيريال الترخيص مزور أو غير صادر من مطور النظام المعتمد.',
                'watermark' => true,
                'watermark_text' => 'ترخيص غير صالح أو مزور',
                'days_remaining' => 0,
                'max_members' => 0,
                'client_name' => $payload['client_name'] ?? 'مجهول',
                'hwid' => HardwareFingerprintService::getHwid(),
            ];
        }

        // 2. التحقق من مطابقة عتاد الجهاز (Node-Locking)
        $currentHwid = HardwareFingerprintService::getHwid();
        $licensedHwid = $payload['hwid'] ?? '';

        if ($licensedHwid !== '*' && $licensedHwid !== $currentHwid) {
            return [
                'enforced' => true,
                'valid' => false,
                'status' => 'hwid_mismatch',
                'type' => 'node_locked_error',
                'message' => "تم حظر التشغيل: هذا الترخيص مخصص لجهاز آخر ({$licensedHwid}) ولا يطابق كود هذا الجهاز ({$currentHwid}).",
                'watermark' => true,
                'watermark_text' => 'نسخة غير مصرح بتشغيلها على هذا الجهاز',
                'days_remaining' => 0,
                'max_members' => 0,
                'client_name' => $payload['client_name'] ?? 'مجهول',
                'hwid' => $currentHwid,
                'licensed_hwid' => $licensedHwid,
            ];
        }

        // 3. التحقق من عدم التلاعب بساعة الويندوز (Anti-Clock Rollback)
        if (! self::verifyAntiClockRollback()) {
            return [
                'enforced' => true,
                'valid' => false,
                'status' => 'clock_tampered',
                'type' => 'clock_rollback_detected',
                'message' => 'تم اكتشاف تراجع في ساعة وتوقيت النظام عن أحدث حركة مسجلة. تم إيقاف البرنامج حمايةً للبيانات المالية.',
                'watermark' => true,
                'watermark_text' => 'تجميد أمني: تم التلاعب بساعة النظام',
                'days_remaining' => 0,
                'max_members' => 0,
                'client_name' => $payload['client_name'] ?? 'مجهول',
                'hwid' => $currentHwid,
            ];
        }

        // 4. التحقق من تاريخ الصلاحية
        $isTrial = ($payload['type'] ?? '') === 'trial';
        $expiresAtStr = $payload['expires_at'] ?? null;
        $daysRemaining = 9999;
        $isExpired = false;

        if (! empty($expiresAtStr)) {
            $expiresAt = Carbon::parse($expiresAtStr)->endOfDay();
            $now = Carbon::now();

            if ($now->greaterThan($expiresAt)) {
                $isExpired = true;
                $daysRemaining = 0;
            } else {
                $daysRemaining = max(0, $now->diffInDays($expiresAt, false) + 1);
            }
        }

        if ($isExpired) {
            return [
                'enforced' => true,
                'valid' => false,
                'status' => 'expired',
                'type' => $isTrial ? 'trial_expired' : 'lease_expired',
                'message' => $isTrial
                    ? 'انتهت الفترة التجريبية المحددة للبرنامج. يرجى التواصل مع المطور لشراء الترخيص الدائم.'
                    : 'انتهت فترة الاشتراك المصرح بها لهذا الترخيص.',
                'watermark' => true,
                'watermark_text' => 'فترة تجريبية منتهية',
                'days_remaining' => 0,
                'expires_at' => $expiresAtStr,
                'max_members' => $payload['max_members'] ?? null,
                'client_name' => $payload['client_name'] ?? 'مجهول',
                'hwid' => $currentHwid,
            ];
        }

        // 5. الترخيص سارٍ بنجاح (سواء تجريبي نشط أو دائم)
        return [
            'enforced' => true,
            'valid' => true,
            'status' => $isTrial ? 'active_trial' : 'active_commercial',
            'type' => $payload['type'] ?? 'commercial',
            'message' => $isTrial
                ? "النسخة التجريبية نشطة (متبقي {$daysRemaining} يوم)."
                : 'النسخة مفعلة ومرخصة رسمياً لصالح: '.($payload['client_name'] ?? 'الجهة المصرح لها'),
            'watermark' => $isTrial || ($payload['watermark'] ?? false),
            'watermark_text' => ($payload['watermark_text'] ?? null) ?: config('licensing.trial.watermark_text'),
            'days_remaining' => $daysRemaining,
            'expires_at' => $expiresAtStr,
            'max_members' => $payload['max_members'] ?? null,
            'client_name' => $payload['client_name'] ?? 'الجهة المصرح لها',
            'hwid' => $currentHwid,
            'payload' => $payload,
        ];
    }

    /**
     * فحص الارتفاع التصاعدي الزمني لمنع إرجاع ساعة النظام للوراء (LIC-03)
     */
    public static function verifyAntiClockRollback(): bool
    {
        $guardFile = config('licensing.guard_file');
        $nowTimestamp = time();

        $lastTimestamp = 0;
        if (file_exists($guardFile)) {
            $raw = @file_get_contents($guardFile);
            if ($raw) {
                if (str_contains($raw, ':')) {
                    [$sig, $ts] = explode(':', trim($raw), 2);
                    $expectedSig = hash_hmac('sha256', (string) $ts, config('app.key') ?: 'SANAD_GUARD_KEY');
                    if (hash_equals($expectedSig, $sig)) {
                        $lastTimestamp = (int) $ts;
                    } else {
                        // تم التلاعب بمحتوى ملف الحارس يدوياً
                        \Illuminate\Support\Facades\Log::warning("تم اكتشاف تلاعب في توقيع ملف حارس الساعة: {$guardFile}");

                        return false;
                    }
                } else {
                    $lastTimestamp = (int) base64_decode($raw);
                }
            }
        }

        // تقاطع مع مصدر زمني مستقل في قاعدة البيانات (أحدث سجل تدقيق جنائي) لمنع تجاوز الحماية بحذف الملف (LIC-03)
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('audit_logs')) {
                $latestAudit = \Illuminate\Support\Facades\DB::table('audit_logs')->latest('id')->value('created_at');
                if ($latestAudit) {
                    $latestDbTimestamp = \Carbon\Carbon::parse($latestAudit)->timestamp;
                    if ($latestDbTimestamp > $lastTimestamp) {
                        $lastTimestamp = $latestDbTimestamp;
                    }
                }
            }
        } catch (\Throwable) {
            // تجاهل أخطاء الاتصال بالقاعدة أثناء التهيئة الأولية
        }

        // إذا كان توقيت الجهاز أقدم من آخر توقيت تم تشغيله بأكثر من 60 ثانية (هامش أمان للثواني)
        if ($lastTimestamp > 0 && ($nowTimestamp + 60) < $lastTimestamp) {
            return false;
        }

        // حفظ التوقيت الأحدث تصاعدياً
        if ($nowTimestamp > $lastTimestamp) {
            $guardDir = dirname($guardFile);
            if (! is_dir($guardDir)) {
                @mkdir($guardDir, 0700, true);
            }

            $payload = hash_hmac('sha256', (string) $nowTimestamp, config('app.key') ?: 'SANAD_GUARD_KEY').':'.$nowTimestamp;
            $written = @file_put_contents($guardFile, $payload);
            if ($written === false) {
                // فشل الكتابة خطأ صريح لمنع تجاوز حماية الساعة عبر حظر الكتابة (LIC-03)
                \Illuminate\Support\Facades\Log::error("فشل كتابة ملف حارس الساعة المضاد للتراجع: {$guardFile}");

                return false;
            }
            @chmod($guardFile, 0600);
        }

        return true;
    }

    /**
     * تثبيت كود أو ملف ترخيص جديد
     */
    public static function installLicense(string $licenseKey): bool
    {
        $licenseFile = config('licensing.license_file');
        $dir = dirname($licenseFile);
        if (! is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        return (bool) @file_put_contents($licenseFile, trim($licenseKey));
    }

    /**
     * فك تشفير محتوى حزمة الترخيص
     */
    public static function decodeLicensePayload(string $rawContent): ?array
    {
        $cleaned = preg_replace('/\s+/', '', $rawContent);

        // إمكانية فك الترخيص سواء كان JSON مباشر أو Base64
        $json = base64_decode($cleaned, true);
        if (! $json || ! str_starts_with(trim($json), '{')) {
            $json = $rawContent;
        }

        $data = json_decode($json, true);

        return is_array($data) ? $data : null;
    }
}
