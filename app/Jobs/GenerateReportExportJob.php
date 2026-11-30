<?php

namespace App\Jobs;

use App\Models\ReportRun;
use App\Reports\Contracts\ReportDefinition;
use App\Reports\Export\CsvExporter;
use App\Reports\Export\ExcelExporter;
use App\Reports\Export\PdfExporter;
use App\Reports\Support\ReportRegistry;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

class GenerateReportExportJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    /**
     * المهلة الزمنية القصوى بالثواني (10 دقائق)
     */
    public int $timeout = 600;

    /**
     * عدد محاولات التشغيل
     */
    public int $tries = 1;

    public function __construct(
        public int $reportRunId
    ) {}

    /**
     * تنفيذ مهمة التصدير الثقيل وحفظ الملف الناتج على القرص الخاص
     */
    public function handle(
        ReportRegistry $registry,
        PdfExporter $pdfExporter,
        ExcelExporter $excelExporter,
        CsvExporter $csvExporter
    ): void {
        /** @var ReportRun|null $run */
        $run = ReportRun::find($this->reportRunId);
        if (! $run) {
            return;
        }

        $run->update([
            'status' => 'running',
        ]);

        $report = $registry->find($run->report_key);
        if (! $report) {
            $run->update([
                'status' => 'failed',
                'error' => "التقرير [{$run->report_key}] غير مسجل في السجل المعتمد.",
                'finished_at' => now(),
            ]);
            return;
        }

        $startTime = microtime(true);
        $year = date('Y');
        $serialSafe = $run->serial_no ? str_replace(['/', '\\'], '-', $run->serial_no) : (string) $run->id;
        $filename = "{$serialSafe}.{$run->format}";
        $relativePath = "reports/{$year}/{$filename}";

        try {
            $filters = $run->filters ?? [];
            $format = strtolower($run->format);

            // حساب عدد الصفوف
            $rows = $report->rows($filters);
            $rowsCount = is_countable($rows) ? count($rows) : iterator_count($rows);

            if ($format === 'pdf') {
                $rawContent = $pdfExporter->renderRaw($report, $filters, $run);
                Storage::disk('local')->put($relativePath, $rawContent);
            } elseif ($format === 'xlsx') {
                $excelExporter->store($report, $filters, $run, $relativePath, 'local');
            } elseif ($format === 'csv') {
                $rawContent = $csvExporter->renderRaw($report, $filters);
                Storage::disk('local')->put($relativePath, $rawContent);
            } else {
                throw new \InvalidArgumentException("صيغة التصدير [{$format}] غير مدعومة.");
            }

            $durationMs = (int) round((microtime(true) - $startTime) * 1000);

            $run->update([
                'status' => 'done',
                'file_path' => $relativePath,
                'rows_count' => $rowsCount,
                'duration_ms' => $durationMs,
                'finished_at' => now(),
                'error' => null,
            ]);

            Log::info("تقرير ثقيل أُنجز بنجاح [{$run->report_key}] - مدة: {$durationMs}ms - ملف: {$relativePath}");
        } catch (Throwable $e) {
            $durationMs = (int) round((microtime(true) - $startTime) * 1000);

            $run->update([
                'status' => 'failed',
                'error' => $e->getMessage(),
                'duration_ms' => $durationMs,
                'finished_at' => now(),
            ]);

            Log::error("فشل تصدير التقرير الثقيل [{$run->report_key}]: " . $e->getMessage(), [
                'run_id' => $run->id,
                'trace' => $e->getTraceAsString(),
            ]);
        }
    }
}
