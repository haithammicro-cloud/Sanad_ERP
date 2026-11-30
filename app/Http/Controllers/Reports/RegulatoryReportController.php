<?php

namespace App\Services\Reports;
namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\RegulatoryReport;
use App\Models\ReportSignature;
use App\Services\Reports\RegulatoryReportService;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RegulatoryReportController extends Controller
{
    /**
     * لوحة مؤشرات النماذج الرقابية المعتمدة لهيئة الرقابة المالية
     */
    public function index()
    {
        abort_unless(
            auth()->user()->can('reports.view') || auth()->user()->hasRole('super_admin'),
            403,
            'غير مصرح لك باستعراض النماذج الرقابية.'
        );

        $savedReports = RegulatoryReport::with('creator:id,name')
            ->latest('id')
            ->paginate(10);

        return view('reports.regulatory.index', compact('savedReports'));
    }

    /**
     * شاشة نموذج (2) صناديق - حصر التعديلات اللائحية
     */
    public function form2(Request $request, RegulatoryReportService $service)
    {
        abort_unless(
            auth()->user()->can('reports.view') || auth()->user()->hasRole('super_admin'),
            403,
            'غير مصرح لك باستعراض نموذج 2 صناديق.'
        );

        $year = (int) $request->query('year', date('Y'));
        $reportId = $request->query('report_id') ? (int) $request->query('report_id') : null;

        $reportData = $service->getForm2Data($reportId, $year);

        return view('reports.regulatory.form2', compact('reportData', 'year'));
    }

    /**
     * حفظ مسودة أو اعتماد نموذج (2) صناديق
     */
    public function saveForm2(Request $request, RegulatoryReportService $service)
    {
        abort_unless(
            auth()->user()->can('reports.view') || auth()->user()->hasRole('super_admin'),
            403,
            'غير مصرح لك بحفظ نموذج 2 صناديق.'
        );

        $request->validate([
            'year' => 'required|integer|min:1994|max:2050',
            'title' => 'required|string|max:255',
            'items' => 'required|array|min:1',
            'items.*.item_no' => 'required|string',
            'items.*.current_text' => 'required|string',
            'items.*.amended_text' => 'required|string',
            'items.*.approval_reference' => 'nullable|string',
            'items.*.actuarial_basis' => 'nullable|string',
            'notes' => 'nullable|string',
            'status' => 'required|in:draft,submitted,approved',
            'report_id' => 'nullable|integer|exists:regulatory_reports,id',
        ]);

        $payload = [
            'items' => array_values($request->items),
            'notes' => $request->notes ?? '',
        ];

        $report = $service->saveReport(
            'form_2',
            (int) $request->year,
            $request->title,
            $payload,
            auth()->id() ?: 1,
            $request->status,
            $request->report_id ? (int) $request->report_id : null
        );

        return redirect()->route('reports.regulatory.form2', ['report_id' => $report->id])
            ->with('success', 'تم حفظ وتحديث نموذج (2) صناديق بنجاح.');
    }

    /**
     * طباعة رسمية لنموذج (2) صناديق
     */
    public function printForm2(Request $request, RegulatoryReportService $service)
    {
        $year = (int) $request->query('year', date('Y'));
        $reportId = $request->query('report_id') ? (int) $request->query('report_id') : null;

        $reportData = $service->getForm2Data($reportId, $year);
        $signatures = ReportSignature::where('department', ReportSignature::DEPARTMENT_GENERAL)->orderBy('sort_order')->get();

        return view('reports.regulatory.form2_print', compact('reportData', 'year', 'signatures'));
    }

    /**
     * تصدير نموذج (2) صناديق كملف إكسيل
     */
    public function exportForm2(Request $request, RegulatoryReportService $service): StreamedResponse
    {
        $year = (int) $request->query('year', date('Y'));
        $reportId = $request->query('report_id') ? (int) $request->query('report_id') : null;

        $reportData = $service->getForm2Data($reportId, $year);
        $spreadsheet = $service->exportForm2Excel($reportData, $year);
        $filename = "FRA_Form_2_Bylaws_Amendments_{$year}.xlsx";

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * شاشة نموذج (6) صناديق - حصر المتغيرات في عدد الأعضاء
     */
    public function form6(Request $request, RegulatoryReportService $service)
    {
        abort_unless(
            auth()->user()->can('reports.view') || auth()->user()->hasRole('super_admin'),
            403,
            'غير مصرح لك باستعراض نموذج 6 صناديق.'
        );

        $year = (int) $request->query('year', date('Y'));
        $reportId = $request->query('report_id') ? (int) $request->query('report_id') : null;

        $reportData = $service->getForm6Data($year, $reportId);
        $availableYears = range(date('Y'), 1994);

        return view('reports.regulatory.form6', compact('reportData', 'year', 'availableYears'));
    }

    /**
     * حفظ مسودة أو اعتماد نموذج (6) صناديق
     */
    public function saveForm6(Request $request, RegulatoryReportService $service)
    {
        abort_unless(
            auth()->user()->can('reports.view') || auth()->user()->hasRole('super_admin'),
            403,
            'غير مصرح لك بحفظ نموذج 6 صناديق.'
        );

        $request->validate([
            'year' => 'required|integer|min:1994|max:2050',
            'title' => 'required|string|max:255',
            'metrics' => 'required|array',
            'metrics.prior_year_members' => 'required|integer|min:0',
            'metrics.joined_current_year' => 'required|integer|min:0',
            'metrics.death_exits' => 'required|integer|min:0',
            'metrics.retirement_exits' => 'required|integer|min:0',
            'metrics.total_disability_exits' => 'required|integer|min:0',
            'metrics.partial_disability_exits' => 'required|integer|min:0',
            'metrics.resignation_exits' => 'required|integer|min:0',
            'metrics.other_exits' => 'required|integer|min:0',
            'metrics.total_exits' => 'required|integer|min:0',
            'metrics.ending_members' => 'required|integer|min:0',
            'notes' => 'nullable|string',
            'status' => 'required|in:draft,submitted,approved',
            'report_id' => 'nullable|integer|exists:regulatory_reports,id',
        ]);

        $payload = [
            'metrics' => $request->metrics,
            'notes' => $request->notes ?? '',
        ];

        $report = $service->saveReport(
            'form_6',
            (int) $request->year,
            $request->title,
            $payload,
            auth()->id() ?: 1,
            $request->status,
            $request->report_id ? (int) $request->report_id : null
        );

        return redirect()->route('reports.regulatory.form6', ['report_id' => $report->id, 'year' => $report->year])
            ->with('success', 'تم حفظ وتحديث نموذج (6) صناديق لحركة العضوية بنجاح.');
    }

    /**
     * طباعة رسمية لنموذج (6) صناديق
     */
    public function printForm6(Request $request, RegulatoryReportService $service)
    {
        $year = (int) $request->query('year', date('Y'));
        $reportId = $request->query('report_id') ? (int) $request->query('report_id') : null;

        $reportData = $service->getForm6Data($year, $reportId);
        $signatures = ReportSignature::where('department', ReportSignature::DEPARTMENT_GENERAL)->orderBy('sort_order')->get();

        return view('reports.regulatory.form6_print', compact('reportData', 'year', 'signatures'));
    }

    /**
     * تصدير نموذج (6) صناديق كملف إكسيل
     */
    public function exportForm6(Request $request, RegulatoryReportService $service): StreamedResponse
    {
        $year = (int) $request->query('year', date('Y'));
        $reportId = $request->query('report_id') ? (int) $request->query('report_id') : null;

        $reportData = $service->getForm6Data($year, $reportId);
        $spreadsheet = $service->exportForm6Excel($reportData, $year);
        $filename = "FRA_Form_6_Membership_Changes_{$year}.xlsx";

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
