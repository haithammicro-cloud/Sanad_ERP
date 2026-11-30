<?php

namespace App\Reports\Export;

use App\Models\ReportRun;
use App\Reports\Contracts\ReportDefinition;
use App\Reports\Support\ColumnDef;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * مُصدّر تقارير CSV بتشفير UTF-8 مع BOM لدعم اللغة العربية في برامج الجداول
 */
class CsvExporter
{
    /**
     * تصدير التقرير كتدفق ملف CSV مباشر
     */
    public function export(ReportDefinition $report, array $filters = [], ?ReportRun $run = null): StreamedResponse
    {
        $filename = str_replace('.', '_', $report::key()) . '_' . date('Ymd_His') . '.csv';
        $columns = $report->columns();

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma'              => 'no-cache',
            'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
            'Expires'             => '0',
        ];

        return response()->streamDownload(function () use ($report, $filters, $columns) {
            $handle = fopen('php://output', 'w');

            // 1. كتابة UTF-8 BOM لضمان قراءة ملفات CSV العربية في Excel بدون تشويه
            fwrite($handle, "\xEF\xBB\xBF");

            // 2. كتابة رأس الأعمدة
            $headings = array_map(fn (ColumnDef $col) => $col->label, $columns);
            fputcsv($handle, $headings);

            // 3. كتابة صفوف البيانات
            $rows = $report->rows($filters);
            foreach ($rows as $row) {
                $line = [];
                foreach ($columns as $col) {
                    $raw = $col->getValue($row);
                    $line[] = $col->formatValue($raw, $row);
                }
                fputcsv($handle, $line);
            }

            // 4. كتابة صف الإجماليات إن وُجدت
            $totals = $report->totals($filters);
            if (! empty($totals)) {
                $totalLine = [];
                foreach ($columns as $index => $col) {
                    if (isset($totals[$col->key])) {
                        $totalLine[] = $totals[$col->key];
                    } elseif ($index === 0) {
                        $totalLine[] = 'الإجمالي العام المعتمد';
                    } else {
                        $totalLine[] = '-';
                    }
                }
                fputcsv($handle, $totalLine);
            }

            fclose($handle);
        }, $filename, $headers);
    }

    /**
     * تصيير محتوى ملف CSV كـ String (للحفظ عبر الطابور)
     */
    public function renderRaw(ReportDefinition $report, array $filters = []): string
    {
        $handle = fopen('php://temp', 'r+');

        // UTF-8 BOM
        fwrite($handle, "\xEF\xBB\xBF");

        $columns = $report->columns();
        $headings = array_map(fn (ColumnDef $col) => $col->label, $columns);
        fputcsv($handle, $headings);

        $rows = $report->rows($filters);
        foreach ($rows as $row) {
            $line = [];
            foreach ($columns as $col) {
                $raw = $col->getValue($row);
                $line[] = $col->formatValue($raw, $row);
            }
            fputcsv($handle, $line);
        }

        $totals = $report->totals($filters);
        if (! empty($totals)) {
            $totalLine = [];
            foreach ($columns as $index => $col) {
                if (isset($totals[$col->key])) {
                    $totalLine[] = $totals[$col->key];
                } elseif ($index === 0) {
                    $totalLine[] = 'الإجمالي العام المعتمد';
                } else {
                    $totalLine[] = '-';
                }
            }
            fputcsv($handle, $totalLine);
        }

        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return $csv;
    }
}
