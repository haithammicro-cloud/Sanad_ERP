<?php

namespace App\Reports\Export;

use App\Models\ReportRun;
use App\Reports\Contracts\ReportDefinition;
use App\Services\Reports\PdfRenderer;
use App\Services\Reports\ReportBrand;
use Illuminate\Http\Response;

/**
 * مُصدّر تقارير PDF المعتمد والمربوط بالمحرك ونظام الترقيم الرسمي
 */
class PdfExporter
{
    public function __construct(
        protected PdfRenderer $renderer
    ) {}

    /**
     * تصيير التقرير كـ PDF وإرجاعه كاستجابة للمتصفح
     */
    public function export(ReportDefinition $report, array $filters = [], ?ReportRun $run = null, bool $download = false): Response
    {
        $view = (method_exists($report, 'pdfView') && $report->pdfView()) ? $report->pdfView() : 'reports.engine.table_standard';
        $rows = $report->rows($filters);

        // حماية معمارية: في حال تجاوز صفوف تقرير PDF حاجز الـ 2000 صف، نقتطع أول 2000 صف لتفادي تجاوز ذاكرة mPDF
        if (is_array($rows) && count($rows) > 2000) {
            $rows = array_slice($rows, 0, 2000);
        } elseif (is_iterable($rows) && ! is_array($rows)) {
            $capped = [];
            $i = 0;
            foreach ($rows as $r) {
                $capped[] = $r;
                if (++$i >= 2000) {
                    break;
                }
            }
            $rows = $capped;
        }

        $totals = $report->totals($filters);
        $viewData = $report->viewData($filters);

        $brand = ReportBrand::current();

        $data = array_merge($viewData, [
            'report'           => $report,
            'columns'          => $report->columns(),
            'brand'            => $brand,
            'rows'             => $rows,
            'totals'           => $totals,
            'filters'          => $filters,
            'serialNo'         => $run?->serial_no,
            'verificationCode' => $run?->generateVerificationCode(),
            'verifyUrl'        => $run?->verification_url,
            'issuedBy'         => $run?->user?->name ?? (auth()->user()?->name ?? 'مدير النظام'),
        ]);

        $options = [
            'orientation' => $report->orientation(),
        ];

        $filename = str_replace('.', '_', $report::key()) . '_' . date('Ymd_His') . '.pdf';

        if ($download) {
            return $this->renderer->download($view, $data, $filename, $options);
        }

        return $this->renderer->stream($view, $data, $filename, $options);
    }

    /**
     * تصيير التقرير كـ binary string (للحفظ بالقرص أو الإرسال)
     */
    public function renderRaw(ReportDefinition $report, array $filters = [], ?ReportRun $run = null): string
    {
        $view = (method_exists($report, 'pdfView') && $report->pdfView()) ? $report->pdfView() : 'reports.engine.table_standard';
        $rows = $report->rows($filters);

        // حماية معمارية: في حال تجاوز صفوف تقرير PDF حاجز الـ 2000 صف، نقتطع أول 2000 صف لتفادي تجاوز ذاكرة mPDF
        if (is_array($rows) && count($rows) > 2000) {
            $rows = array_slice($rows, 0, 2000);
        } elseif (is_iterable($rows) && ! is_array($rows)) {
            $capped = [];
            $i = 0;
            foreach ($rows as $r) {
                $capped[] = $r;
                if (++$i >= 2000) {
                    break;
                }
            }
            $rows = $capped;
        }

        $totals = $report->totals($filters);
        $viewData = $report->viewData($filters);

        $brand = ReportBrand::current();

        $data = array_merge($viewData, [
            'report'           => $report,
            'columns'          => $report->columns(),
            'brand'            => $brand,
            'rows'             => $rows,
            'totals'           => $totals,
            'filters'          => $filters,
            'serialNo'         => $run?->serial_no,
            'verificationCode' => $run?->generateVerificationCode(),
            'verifyUrl'        => $run?->verification_url,
            'issuedBy'         => $run?->user?->name ?? (auth()->user()?->name ?? 'مدير النظام'),
        ]);

        $options = [
            'orientation' => $report->orientation(),
        ];

        return $this->renderer->render($view, $data, $options);
    }
}
