<?php

namespace App\Console\Commands;

use App\Services\Licensing\LicenseSecurityService;
use Illuminate\Console\Command;

class VerifyOwnershipCommand extends Command
{
    protected $signature = 'sanad:verify-ownership';

    protected $description = 'فحص وتأكيد بصمة الملكية الفكرية لصاحب المشروع عبر فك التوقيع الرقمي المشفر';

    public function handle(): int
    {
        $this->newLine();
        $this->info('====================================================================');
        $this->info('  نظام سند المالي والمحاسبي والاكتواري (قرار وزير الاقتصاد 548 لسنة 1994)');
        $this->info('  فحص بصمة الملكية الفكرية الرقمية المشفرة (Cryptographic Verification)');
        $this->info('====================================================================');
        $this->newLine();

        $result = LicenseSecurityService::verifyOwnershipCertificate();

        if ($result['verified']) {
            $this->info(' [✔] نتيجة الفحص: '.$result['message']);
            $this->newLine();

            $cert = $result['certificate'];
            $this->table(['البند', 'البيان الموثق رقمياً'], [
                ['اسم صاحب المشروع والمطور', $cert['developer']],
                ['الصفة المهنية', $cert['role']],
                ['الجهة / الشركة الاستشارية', $cert['company']],
                ['اسم المنظومة', $cert['system_name']],
                ['التشريع واللائحة الحاكمة', $cert['governing_legislation']],
                ['النطاق القضائي', $cert['jurisdiction']],
                ['إشعار حقوق الملكية', $cert['copyright_notice']],
                ['سنة التطوير الأساسية', $cert['created_year']],
                ['إصدار النواة', $cert['engine_version']],
                ['حالة التوقيع الرقمي (Ed25519)', 'صحيح 100% وغير قابل للتزوير أو التعديل'],
            ]);

            $this->newLine();
            $this->line('<fg=gray>التوقيع الرقمي المشفر (Signature): '.$result['signature'].'</>');
            $this->line('<fg=gray>المفتاح العام للمطور (Public Key): '.$result['public_key'].'</>');
            $this->newLine();

            return Command::SUCCESS;
        }

        $this->error(' [✘] تنبيه أمني: '.$result['message']);
        $this->newLine();

        return Command::FAILURE;
    }
}
