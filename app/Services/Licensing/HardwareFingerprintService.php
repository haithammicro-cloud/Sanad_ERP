<?php

namespace App\Services\Licensing;

class HardwareFingerprintService
{
    protected static ?string $cachedHwid = null;

    /**
     * إعادة ضبط الذاكرة المؤقتة (لأغراض الاختبار والتطوير)
     */
    public static function resetCache(): void
    {
        self::$cachedHwid = null;
    }

    /**
     * استخراج البصمة الفيزيائية الفريدة للجهاز (Hardware ID - HWID)
     * بتنسيق: SND-XXXX-XXXX-XXXX-XXXX (LIC-02)
     */
    public static function getHwid(): string
    {
        if (self::$cachedHwid !== null) {
            return self::$cachedHwid;
        }

        // 1. التحقق من وجود بصمة مخزنة محلياً لضمان الثبات والاستقرار
        $storageDir = storage_path('app');
        $cacheFile = $storageDir.DIRECTORY_SEPARATOR.'.hwid';
        if (file_exists($cacheFile)) {
            $saved = trim((string) @file_get_contents($cacheFile));
            if (preg_match('/^SND-[A-Z0-9]{4}-[A-Z0-9]{4}-[A-Z0-9]{4}-[A-Z0-9]{4}$/', $saved)) {
                self::$cachedHwid = $saved;

                return $saved;
            }
        }

        // 2. استخراج المكونات الفيزيائية للجهاز
        $baseboard = self::getBaseboardSerial();
        $cpuId = self::getCpuProcessorId();
        $diskSerial = self::getDiskVolumeSerial();
        $systemSeed = self::getSystemPersistentSeed();

        $rawFingerprint = implode('|', [
            'BASEBOARD:'.trim($baseboard),
            'CPU:'.trim($cpuId),
            'DISK:'.trim($diskSerial),
            'SEED:'.trim($systemSeed),
            'SALT:SANAD-GOV-548-1994',
        ]);

        $hash = strtoupper(hash('sha256', $rawFingerprint));

        // تقطيع الهاش إلى كود أنيق وسهل القراءة: SND-XXXX-XXXX-XXXX-XXXX
        $hwid = sprintf(
            'SND-%s-%s-%s-%s',
            substr($hash, 0, 4),
            substr($hash, 4, 4),
            substr($hash, 8, 4),
            substr($hash, 12, 4)
        );

        // 3. تخزين البصمة محلياً لضمان عدم تغيرها بتعطل الأوامر مستقبلاً
        try {
            if (! is_dir($storageDir)) {
                @mkdir($storageDir, 0700, true);
            }
            @file_put_contents($cacheFile, $hwid);
            @chmod($cacheFile, 0600);
        } catch (\Throwable) {
            // تجاهل أخطاء أنظمة الملفات المقروءة فقط
        }

        self::$cachedHwid = $hwid;

        return $hwid;
    }

    /**
     * الرقم التسلسلي للوحة الأم (Motherboard Serial)
     */
    protected static function getBaseboardSerial(): string
    {
        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            if (function_exists('shell_exec')) {
                $cmd = 'powershell -NoProfile -Command "(Get-CimInstance Win32_BaseBoard).SerialNumber"';
                $output = @shell_exec($cmd);
                if ($output && trim($output) !== '') {
                    return trim($output);
                }
            }
        } else {
            $linuxId = self::getLinuxMachineId();
            if ($linuxId) {
                return $linuxId;
            }
        }

        return gethostname() ?: 'UNKNOWN_BOARD';
    }

    /**
     * معرّف المعالج الفيزيائي (CPU Processor ID)
     */
    protected static function getCpuProcessorId(): string
    {
        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            if (function_exists('shell_exec')) {
                $cmd = 'powershell -NoProfile -Command "(Get-CimInstance Win32_Processor).ProcessorId"';
                $output = @shell_exec($cmd);
                if ($output && trim($output) !== '') {
                    return trim($output);
                }
            }
        }

        return php_uname('m') ?: 'UNKNOWN_CPU';
    }

    /**
     * الرقم التسلسلي للقرص الصلب الأساسي (System Drive Volume Serial)
     */
    protected static function getDiskVolumeSerial(): string
    {
        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            if (function_exists('shell_exec')) {
                $cmd = 'powershell -NoProfile -Command "(Get-CimInstance Win32_LogicalDisk)[0].VolumeSerialNumber"';
                $output = @shell_exec($cmd);
                if ($output && trim($output) !== '') {
                    return trim($output);
                }
            }
        }

        $space = @disk_total_space('/');

        return $space ? (string) $space : 'UNKNOWN_DISK';
    }

    /**
     * معرّف أجهزة Linux المعتمد (/etc/machine-id)
     */
    protected static function getLinuxMachineId(): ?string
    {
        $paths = [
            '/etc/machine-id',
            '/var/lib/dbus/machine-id',
            '/sys/class/dmi/id/product_uuid',
            '/sys/class/dmi/id/board_serial',
        ];

        foreach ($paths as $path) {
            if (@file_exists($path) && @is_readable($path)) {
                $content = trim((string) @file_get_contents($path));
                if ($content !== '') {
                    return $content;
                }
            }
        }

        return null;
    }

    /**
     * بذرة فريدة ومستقرة للبيئة تضمن التمايز التام حتى عند غياب shell_exec (LIC-02)
     */
    protected static function getSystemPersistentSeed(): string
    {
        $components = [
            base_path(),
            php_uname('n'),
            PHP_VERSION,
            config('app.key') ?: 'SANAD_DEFAULT_APP_KEY',
        ];

        return hash('sha256', implode('::', $components));
    }
}
