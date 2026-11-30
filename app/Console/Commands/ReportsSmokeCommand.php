<?php

namespace App\Console\Commands;

use App\Models\Account;
use App\Models\Loan;
use App\Models\Member;
use App\Reports\Contracts\ReportDefinition;
use App\Reports\Export\CsvExporter;
use App\Reports\Export\ExcelExporter;
use App\Reports\Export\PdfExporter;
use App\Reports\Support\ReportRegistry;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ReportsSmokeCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'reports:smoke 
                            {--only= : تصفية حسب وحدة محددة (finance, investments, loans, benefits, members, subscriptions)}
                            {--format=all : صيغة محددة للاختبار (all, pdf, xlsx, csv)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'الفحص الآلي الشامل لكافة تقارير منظومة سند وتأكيد سلامة تصديرها بالصيغ المعتمدة';

    /**
     * Execute the console command.
     */
    public function handle(
        ReportRegistry $registry,
        PdfExporter $pdfExporter,
        ExcelExporter $excelExporter,
        CsvExporter $csvExporter
    ): int {
        $onlyModule = $this->option('only');
        $formatOpt = strtolower($this->option('format') ?: 'all');
        $formats = $formatOpt === 'all' ? ['pdf', 'xlsx', 'csv'] : [$formatOpt];

        $reports = $registry->all();
        if ($onlyModule) {
            $reports = $reports->filter(fn (ReportDefinition $r) => $r->module() === $onlyModule);
        }

        $totalReports = $reports->count();
        $this->info("بدء الفحص الشامل لـ {$totalReports} تقريراً مسجلاً بالصيغ [" . implode(', ', $formats) . ']...');

        // استخراج قيم نموذجية للفلاتر الإلزامية
        $firstAccount = Account::where('is_active', true)->whereRaw('LENGTH(code) >= 2')->first() ?? Account::first();
        $firstMember = Member::first();
        $firstLoan = Loan::first();
        $firstEntity = \App\Models\Entity::first();

        $typicalFilters = [
            'date_from' => date('Y-01-01'),
            'date_to' => date('Y-m-d'),
            'as_of_date' => date('Y-m-d'),
            'year' => (int) date('Y'),
            'year_from' => (int) date('Y'),
            'year_to' => (int) date('Y'),
            'month' => (int) date('m'),
            'account_id' => $firstAccount?->id,
            'member_id' => $firstMember?->id,
            'loan_id' => $firstLoan?->id,
            'entity_id' => $firstEntity?->id,
            'level' => 'all',
            'days_ahead' => 90,
            'period_key' => date('Y'),
        ];

        $tableRows = [];
        $hasFailure = false;
        $passedCount = 0;
        $failedCount = 0;

        foreach ($reports as $report) {
            $key = $report::key();

            // بناء الفلاتر لهذا التقرير
            $filters = [];
            foreach ($report->filters() as $field) {
                $val = $typicalFilters[$field->name] ?? $field->getDefault();
                if ($val === null && $field->isRequired()) {
                    $val = match ($field->name) {
                        'account_id' => $firstAccount?->id,
                        'member_id' => $firstMember?->id,
                        'loan_id' => $firstLoan?->id,
                        default => '1',
                    };
                }
                $filters[$field->name] = $val;
            }

            foreach ($formats as $fmt) {
                $memStart = memory_get_usage();
                $t0 = microtime(true);
                $status = 'OK';
                $errorMsg = '-';
                $rowsCount = 0;

                try {
                    // حساب الصفوف
                    $rows = $report->rows($filters);
                    $rowsCount = is_countable($rows) ? count($rows) : iterator_count($rows);

                    if ($fmt === 'pdf') {
                        $raw = $pdfExporter->renderRaw($report, $filters);
                        if (! str_starts_with($raw, '%PDF')) {
                            throw new \Exception('توليد PDF غير سليم (لا يبدأ برأسية %PDF)');
                        }
                    } elseif ($fmt === 'xlsx') {
                        $tempPath = 'temp_smoke_' . uniqid() . '.xlsx';
                        $excelExporter->store($report, $filters, null, $tempPath, 'local');
                        Storage::disk('local')->delete($tempPath);
                    } elseif ($fmt === 'csv') {
                        $rawCsv = $csvExporter->renderRaw($report, $filters);
                        if (strlen($rawCsv) === 0) {
                            throw new \Exception('ملف CSV فارغ');
                        }
                    }

                    $passedCount++;
                } catch (Throwable $e) {
                    $status = 'FAIL';
                    $errorMsg = mb_substr($e->getMessage(), 0, 60);
                    $hasFailure = true;
                    $failedCount++;
                }

                $t1 = microtime(true);
                $duration = round(($t1 - $t0) * 1000, 1);
                $memUsed = round((memory_get_usage() - $memStart) / (1024 * 1024), 2);

                $tableRows[] = [
                    $key,
                    strtoupper($fmt),
                    $status === 'OK' ? '<info>OK</info>' : '<error>FAIL</error>',
                    "{$duration} ms",
                    "{$memUsed} MB",
                    $rowsCount,
                    $errorMsg,
                ];
            }
        }

        $headers = ['المفتاح (Key)', 'الصيغة', 'النتيجة', 'الزمن', 'الذاكرة', 'الصفوف', 'رسالة الخطأ'];
        $this->table($headers, $tableRows);

        $this->newLine();
        $this->info("إجمالي الفحوصات: " . ($passedCount + $failedCount) . " | ناجح: {$passedCount} | فاشل: {$failedCount}");

        return $hasFailure ? 1 : 0;
    }
}
