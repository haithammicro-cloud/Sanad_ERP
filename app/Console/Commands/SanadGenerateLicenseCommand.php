<?php

namespace App\Console\Commands;

use App\Services\Licensing\HardwareFingerprintService;
use App\Services\Licensing\LicenseGeneratorService;
use Illuminate\Console\Command;

class SanadGenerateLicenseCommand extends Command
{
    protected $signature = 'sanad:license-generate 
                            {--hwid= : كود الجهاز المستهدف (HWID)}
                            {--type=trial : نوع الترخيص (trial أو commercial)}
                            {--days=30 : عدد أيام الصلاحية (0 للترخيص الدائم)}
                            {--client=صندوق التأمين الخاص : اسم الجهة أو العميل}
                            {--max-members= : الحد الأقصى لعدد الأعضاء (فارغ لغير المحدود)}
                            {--out= : مسار حفظ ملف الترخيص الناتج}';

    protected $description = 'توليد ترخيص وسيريال مشفر وموقع رقمياً بالمفتاح الخاص للمطور';

    public function handle(): int
    {
        $hwid = $this->option('hwid') ?: HardwareFingerprintService::getHwid();
        $type = $this->option('type') ?: 'trial';
        $days = (int) $this->option('days');
        $client = $this->option('client') ?: 'صندوق التأمين الخاص';
        $maxMembers = $this->option('max-members');

        $this->info("جاري توليد ترخيص جديد من نوع ({$type}) لكود الجهاز: {$hwid}...");

        try {
            $license = LicenseGeneratorService::generateLicense([
                'hwid' => $hwid,
                'type' => $type,
                'days' => $days,
                'client_name' => $client,
                'max_members' => $maxMembers !== null ? (int) $maxMembers : ($type === 'trial' ? 50 : null),
                'watermark' => $type === 'trial',
            ]);

            $this->newLine();
            $this->info('====================================================================');
            $this->info('  تم توليد الترخيص والسيريال بنجاح!');
            $this->info('====================================================================');
            $this->table(['البند', 'القيمة'], [
                ['معرّف الترخيص', $license['license_id']],
                ['كود الجهاز المربوط به (HWID)', $license['payload']['hwid']],
                ['نوع الترخيص', $license['payload']['type']],
                ['اسم العميل / الصندوق', $license['payload']['client_name']],
                ['تاريخ الإصدار', $license['payload']['issued_at']],
                ['تاريخ انتهاء الصلاحية', $license['payload']['expires_at'] ?: 'دائم (غير محدد بمدة)'],
                ['الحد الأقصى للأعضاء', $license['payload']['max_members'] ?: 'غير محدود'],
                ['العلامة المائية', $license['payload']['watermark'] ? 'مفعلة' : 'معطلة'],
            ]);

            $this->newLine();
            $this->info('كود التفعيل (السيريال - Activation Serial Key):');
            $this->line('<fg=yellow>'.$license['serial_key'].'</>');
            $this->newLine();

            // حفظ في ملف إن طُلب
            $outFile = $this->option('out');
            if ($outFile) {
                file_put_contents($outFile, $license['serial_key']);
                $this->info("تم حفظ ملف الترخيص في: {$outFile}");
            }

            return Command::SUCCESS;
        } catch (\Throwable $e) {
            $this->error('فشل توليد الترخيص: '.$e->getMessage());

            return Command::FAILURE;
        }
    }
}
