<?php

namespace App\Console\Commands;

use App\Models\FundProfile;
use App\Services\FundConfigService;
use Database\Seeders\FundProfileSeeder;
use Illuminate\Console\Command;

class InitFundProfileCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'sanad:init-fund-profile
                            {--configured : Mark fund profile as officially configured}
                            {--force : Force initialization without prompt in production}';

    /**
     * The console command description.
     */
    protected $description = 'تهيئة ملف وهوية وقواعد الصندوق الأساسية في قاعدة البيانات (T-14 / G6A-01)';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('بدء فحص وتهيئة ملف الصندوق...');

        if (app()->environment('production') && ! $this->option('force')) {
            if (! $this->confirm('أنت تعمل في بيئة الإنتاج. هل ترغب بالتأكيد في تهيئة ملف الصندوق بالقيم الافتراضية؟')) {
                $this->warn('تم إلغاء العملية.');

                return Command::FAILURE;
            }
        }

        $existing = FundProfile::current();

        if ($existing) {
            $this->comment("ملف الصندوق مهيأ مسبقاً: {$existing->name}");
            if ($this->option('configured')) {
                $existing->update(['is_configured' => true]);
                $this->info('تم اعتماد حالة الضبط والتهيئة الرسمية للصندوق (is_configured = true).');
            }
        } else {
            (new FundProfileSeeder)->run();
            $existing = FundProfile::current();
            if ($this->option('configured') && $existing) {
                $existing->update(['is_configured' => true]);
            }
            $this->info('تم إنشاء وتهيئة ملف الصندوق بنجاح.');
        }

        FundConfigService::clearCache();
        $this->info('تم تنظيف الكاش المؤقت للملف والهوية.');

        return Command::SUCCESS;
    }
}
