<?php

namespace App\Console\Commands;

use App\Services\Licensing\HardwareFingerprintService;
use App\Services\Licensing\LicenseGeneratorService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class ExportTrialReleaseCommand extends Command
{
    protected $signature = 'sanad:export-trial 
                            {--target=d:\laragon\www\Sanad5_Trial : مسار المجلد المعزول للنسخة التجريبية}
                            {--days=30 : مدة الفترة التجريبية بالأيام}
                            {--max-members=50 : الحد الأقصى للأعضاء في النسخة التجريبية}
                            {--client=صندوق التأمين الخاص للعاملين بالهيئة العامة للطرق والكباري : اسم العميل التجريبي}';

    protected $description = 'تصدير نسخة تجريبية معزولة ومحمية بالكامل إلى مجلد Sanad5_Trial دون المساس بـ Sanad5';

    public function handle(): int
    {
        $targetDir = rtrim($this->option('target'), '\\/');
        $days = (int) $this->option('days');
        $maxMembers = (int) $this->option('max-members');
        $client = $this->option('client');
        $sourceDir = base_path();

        $this->newLine();
        $this->info('====================================================================');
        $this->info('  نظام سند المالي والمحاسبي والاكتواري (قرار 548 لسنة 1994)');
        $this->info('  أداة البناء والتصدير الآلي للنسخة التجريبية المعزولة (Trial Packager)');
        $this->info('====================================================================');
        $this->info("المصدر الأساسي: {$sourceDir}");
        $this->info("المجلد المستهدف المعزول: {$targetDir}");
        $this->newLine();

        if ($targetDir === $sourceDir) {
            $this->error('خطأ أمني: لا يمكن تحديد نفس مجلد التطوير الحالي كمجلد تصدير!');

            return Command::FAILURE;
        }

        if (! File::exists($targetDir)) {
            $this->info("إنشاء المجلد المستهدف: {$targetDir}");
            File::makeDirectory($targetDir, 0755, true);
        }

        // 1. نسخ ملفات المشروع مع استثناء الملفات الحساسة والتطويرية
        $this->info('1. نسخ هيكل المشروع وتجريده من الملفات التطويرية...');
        $this->copyProjectExcludingDevFiles($sourceDir, $targetDir);

        // 2. إعداد ملف البيئة .env الخاص بالنسخة التجريبية
        $this->info('2. إنشاء وضبط ملف .env الخاص بالنسخة التجريبية مع تفعيل الحماية...');
        $this->generateTrialEnvFile($sourceDir, $targetDir);

        // 3. استخراج كود الجهاز الحالي وتوليد ترخيص تجريبي لمدة 30 يوماً
        $this->info('3. استخراج بصمة عتاد الجهاز وتوليد ترخيص تجريبي رقمي موقّع...');
        $hwid = HardwareFingerprintService::getHwid();
        $license = LicenseGeneratorService::generateLicense([
            'hwid' => $hwid,
            'type' => 'trial',
            'days' => $days,
            'client_name' => $client,
            'max_members' => $maxMembers,
            'watermark' => true,
        ]);

        $licensePath = $targetDir.DIRECTORY_SEPARATOR.'storage'.DIRECTORY_SEPARATOR.'app'.DIRECTORY_SEPARATOR.'sanad.license';
        File::ensureDirectoryExists(dirname($licensePath));
        File::put($licensePath, $license['serial_key']);
        $this->info("تم تثبيت ملف الترخيص التجريبي في: {$licensePath}");

        // 4. كتابة دليل تشغيل النسخة التجريبية TRIAL_README.md
        $this->info('4. توليد دليل التشغيل والملاحظات الفنية للنسخة التجريبية...');
        $this->generateTrialReadme($targetDir, $hwid, $license, $days, $maxMembers, $client);

        $this->newLine();
        $this->info('====================================================================');
        $this->info('  [✔] تم تصدير النسخة التجريبية بنجاح إلى المجلد الجديد المعزول!');
        $this->info('====================================================================');
        $this->table(['المعلمة', 'القيمة'], [
            ['مسار النسخة التجريبية', $targetDir],
            ['كود الجهاز المربوط به الترخيص', $hwid],
            ['مدة التجربة المصرح بها', "{$days} يوماً (تنتهي في: {$license['payload']['expires_at']})"],
            ['الحد الأقصى للأعضاء', "{$maxMembers} عضواً"],
            ['العلامة المائية في التقارير', 'مفعلة تلقائياً'],
            ['حالة حماية التراخيص (SANAD_LICENSE_ENFORCEMENT)', 'مفعلة (TRUE)'],
            ['حالة مجلد التطوير الحالي (Sanad5)', 'آمن تماماً ولم يُمس (100% Intact)'],
        ]);
        $this->newLine();

        return Command::SUCCESS;
    }

    /**
     * نسخ المشروع باستثناء الملفات الحساسة
     */
    protected function copyProjectExcludingDevFiles(string $source, string $target): void
    {
        $excludedPaths = [
            '.git',
            '.github',
            '.vscode',
            '.idea',
            'tests',
            'Test',
            'storage/logs',
            'storage/framework/cache/data',
            'storage/framework/sessions',
            'storage/framework/views',
            'storage/app/.developer', // حظر المفاتيح السرية للمطور
            'node_modules',
            '.env',
            'sanad_secret.key',
        ];

        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($source, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($files as $item) {
            $relativePath = str_replace($source.DIRECTORY_SEPARATOR, '', $item->getPathname());
            $normalizedPath = str_replace('\\', '/', $relativePath);

            // التحقق من الاستثناء
            $isExcluded = false;
            foreach ($excludedPaths as $excluded) {
                if ($normalizedPath === $excluded || str_starts_with($normalizedPath, $excluded.'/')) {
                    $isExcluded = true;
                    break;
                }
            }

            if ($isExcluded) {
                continue;
            }

            $destPath = $target.DIRECTORY_SEPARATOR.$relativePath;
            if ($item->isDir()) {
                if (! File::exists($destPath)) {
                    File::makeDirectory($destPath, 0755, true);
                }
            } else {
                File::ensureDirectoryExists(dirname($destPath));
                File::copy($item->getPathname(), $destPath);
            }
        }

        // التأكد من وجود مجلدات storage المطلوبة
        foreach (['storage/app', 'storage/framework/cache/data', 'storage/framework/sessions', 'storage/framework/views', 'storage/logs', 'bootstrap/cache'] as $dir) {
            File::ensureDirectoryExists($target.DIRECTORY_SEPARATOR.$dir);
        }
    }

    /**
     * إنشاء ملف .env مخصص للنسخة التجريبية
     */
    protected function generateTrialEnvFile(string $source, string $target): void
    {
        $sourceEnv = File::exists($source.'/.env') ? File::get($source.'/.env') : '';

        // توليد مفتاح تطبيق مستقل
        $newAppKey = 'base64:'.base64_encode(random_bytes(32));

        $trialEnv = "APP_NAME=\"سند المالي - النسخة التجريبية\"\n".
                    "APP_ENV=production\n".
                    "APP_KEY={$newAppKey}\n".
                    "APP_DEBUG=false\n".
                    "APP_URL=http://localhost:8001\n\n".
                    "APP_LOCALE=ar\n".
                    "APP_FALLBACK_LOCALE=en\n\n".
                    "LOG_CHANNEL=stack\n".
                    "LOG_LEVEL=error\n\n".
                    "DB_CONNECTION=mysql\n".
                    "DB_HOST=127.0.0.1\n".
                    "DB_PORT=3306\n".
                    "DB_DATABASE=sanad5_trial\n".
                    "DB_USERNAME=root\n".
                    "DB_PASSWORD=\n\n".
                    "SESSION_DRIVER=file\n".
                    "SESSION_LIFETIME=120\n\n".
                    "# تفعيل منظومة حماية التراخيص وبصمة الملكية الفكرية\n".
                    "SANAD_LICENSE_ENFORCEMENT=true\n".
                    "SANAD_PUBLIC_KEY=\"8WI4dFnDV9+XIfcKZ3OaSzPH7pjyY2M/XuGXqcDTOUk=\"\n";

        File::put($target.'/.env', $trialEnv);
    }

    /**
     * كتابة دليل الاستخدام للنسخة التجريبية
     */
    protected function generateTrialReadme(string $target, string $hwid, array $license, int $days, int $maxMembers, string $client): void
    {
        $readme = "# نظام سند المالي والمحاسبي والاكتواري (النسخة التجريبية التقييمية)\n\n".
                  "مرحباً بك في النسخة التجريبية من **نظام سند المالي والمحاسبي والاكتواري لصناديق التأمين الخاصة** (قرار وزير الاقتصاد رقم 548 لسنة 1994).\n\n".
                  "## 1. بيانات الترخيص التجريبي الحالي:\n".
                  "- **الجهة المصرح لها:** {$client}\n".
                  "- **كود الجهاز المسجل عليه الترخيص (Hardware ID):** `{$hwid}`\n".
                  "- **مدة التجربة المصرح بها:** {$days} يوماً (تنتهي في: {$license['payload']['expires_at']})\n".
                  "- **الحد الأقصى للأعضاء التجريبيين:** {$maxMembers} عضواً\n".
                  "- **العلامة المائية:** مفعلة تلقائياً في شريط البرنامج وكافة المطبوعات\n\n".
                  "## 2. حقوق الملكية الفكرية والبصمة الرقمية:\n".
                  "- **صاحب المشروع والمطور:** هيثم محمد (Haitham Mohamed)\n".
                  "- **الصفة:** استشاري ومصمم ومطور النظم المالية والاكتوارية\n".
                  "- **الشركة:** تكافل للاستشارات المالية ونظم المعلومات\n".
                  "- **التواصل والدعم وطلب التفعيل الدائم:** +20 100 000 0000 | hmh@tkafol.com\n".
                  "- **كود التحقق المشفر:** موثق رقمياً بخوارزمية Ed25519 وغير قابل للتعديل\n\n".
                  "## 3. كيفية تشغيل النسخة:\n".
                  "1. إنشاء قاعدة بيانات جديدة في MySQL باسم: `sanad5_trial`\n".
                  "2. تشغيل سطر الأوامر في مجلد النسخة وتنفيذ: `php artisan migrate --seed`\n".
                  "3. تشغيل السيرفر عبر: `php artisan serve --port=8001` أو عبر Laragon مباشرة.\n\n".
                  "## 4. بعد انتهاء الفترة التجريبية أو للترقية للنسخة الكاملة:\n".
                  "توجه إلى مسار `/license/activate` وقم بنسخ كود جهازك وإرساله للمطور للحصول على كود التفعيل الدائم المفتوح.\n";

        File::put($target.'/TRIAL_README.md', $readme);
    }
}
