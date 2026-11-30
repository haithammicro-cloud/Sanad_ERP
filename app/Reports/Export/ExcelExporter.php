<?php

namespace App\Reports\Export;

use App\Models\ReportRun;
use App\Reports\Contracts\ReportDefinition;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * مُصدّر جداول Excel المعتمد لنظام سند
 */
class ExcelExporter
{
    /**
     * تصدير التقرير كملف Excel (.xlsx) للتحميل الفوري
     */
    public function export(ReportDefinition $report, array $filters = [], ?ReportRun $run = null): BinaryFileResponse
    {
        $export = new ReportExcelExport($report, $filters, $run);
        $filename = str_replace('.', '_', $report::key()) . '_' . date('Ymd_His') . '.xlsx';

        return Excel::download($export, $filename);
    }

    /**
     * حفظ ملف Excel على القرص الخاص (للطابور والمعالجة الثقيلة)
     */
    public function store(ReportDefinition $report, array $filters = [], ?ReportRun $run = null, string $path = '', string $disk = 'local'): bool
    {
        $export = new ReportExcelExport($report, $filters, $run);

        return Excel::store($export, $path, $disk);
    }
}
