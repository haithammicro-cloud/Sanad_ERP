<?php

namespace App\Console\Commands;

use App\Models\ReportRun;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class ReportsPruneCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'reports:prune {--days=30 : عدد الأيام التي تُحذف الملفات الأقدم منها}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'تنظيف ملفات التقارير المؤقتة القديمة المصدرة وتحديث سجلات التشغيل';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $days = (int) $this->option('days');
        $cutoff = Carbon::now()->subDays($days);

        $this->info("بدء تنظيف ملفات التقارير الأقدم من {$days} يوماً (قبل {$cutoff->format('Y-m-d')})...");

        $runs = ReportRun::whereNotNull('file_path')
            ->where('created_at', '<', $cutoff)
            ->get();

        $deletedCount = 0;
        $totalBytes = 0;

        foreach ($runs as $run) {
            $path = $run->file_path;
            if ($path && Storage::disk('local')->exists($path)) {
                $totalBytes += Storage::disk('local')->size($path);
                Storage::disk('local')->delete($path);
                $deletedCount++;
            }

            $run->update([
                'file_path' => null,
            ]);
        }

        $mb = round($totalBytes / (1024 * 1024), 2);
        $this->info("اكتمل التنظيف بنجاح: تم حذف {$deletedCount} ملفاً وتحرير مساحة {$mb} ميجابايت.");

        return 0;
    }
}
