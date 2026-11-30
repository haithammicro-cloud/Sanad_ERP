<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// جدولة النسخ الاحتياطي التلقائي لقاعدة البيانات يومياً الساعة 02:00 صباحاً مع الاحتفاظ بـ 30 يوماً
Schedule::command('sanad:backup-database --keep=30')
    ->dailyAt('02:00')
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/backup.log'));

// جدولة الفحص والتدقيق الجنائي المالي التلقائي يومياً الساعة 02:30 صباحاً لضمان اتزان الدفاتر
Schedule::command('sanad:verify-integrity')
    ->dailyAt('02:30')
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/forensic_integrity.log'));

// أمر وجدولة احتساب وتطبيق غرامات التأخير على الأقساط المتأخرة يومياً الساعة 01:00 صباحاً (LN-08)
Artisan::command('loans:apply-penalties', function (\App\Services\LoanInstallmentService $service) {
    $this->info('بدء فحص واحتساب غرامات ومصروفات التأخير على الأقساط...');
    $result = $service->applyDelayPenalties();

    \App\Models\AuditLog::create([
        'user_id' => null,
        'action' => 'schedule.apply_delay_penalties',
        'route_name' => 'loans:apply-penalties',
        'method' => 'CLI',
        'ip_address' => '127.0.0.1',
        'auditable_type' => \App\Models\LoanInstallment::class,
        'metadata' => [
            'updated_count' => $result['updated_count'] ?? 0,
            'total_penalties' => $result['total_penalties'] ?? 0.0,
            'executed_at' => now()->toIso8601String(),
        ],
    ]);

    $this->info("تم تحديث ({$result['updated_count']}) قسط متأخر بإجمالي غرامات: {$result['total_penalties']} ج.م.");
})->purpose('احتساب وتطبيق غرامات ومصروفات التأخير على الأقساط المتأخرة نظامياً');

Schedule::command('loans:apply-penalties')
    ->dailyAt('01:00')
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/loan_penalties.log'));

// جدولة بناء الملخصات الشهرية التجميعية للتقارير التاريخية شهرياً (REPX-04)
Schedule::command('reports:build-monthly-summaries')
    ->monthlyOn(1, '03:00')
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/report_monthly_summaries.log'));

// جدولة تنظيف ملفات التقارير المؤقتة القديمة يومياً (SANAD_REPORTS_06)
Schedule::command('reports:prune --days=30')
    ->dailyAt('03:30')
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/reports_prune.log'));
