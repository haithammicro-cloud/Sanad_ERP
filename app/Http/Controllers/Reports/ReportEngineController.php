<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\ReportRun;
use App\Models\ReportSerial;
use App\Reports\Export\CsvExporter;
use App\Reports\Export\ExcelExporter;
use App\Reports\Export\PdfExporter;
use App\Reports\Support\ReportRegistry;
use App\Services\Reports\PdfRenderer;
use App\Services\Reports\ReportBrand;
use App\Services\Reports\ReportDashboardService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpFoundation\Response;

/**
 * المتحكم المركزي لمحرك التقارير: الفهرس، المعاينة، التصدير، والتحقق الرسمي
 */
class ReportEngineController extends Controller
{
    public function __construct(
        protected ReportRegistry $registry
    ) {}

    /**
     * فهرس التقارير الشامل مجمّعاً بالوحدات
     */
    public function index(Request $request): Response
    {
        abort_unless(auth()->user()->can('reports.access'), 403, 'غير مصرح لك بالوصول لمركز التقارير.');

        $queryTerm = trim((string) $request->input('q', ''));

        // فلترة التقارير حسب صلاحيات المستخدم الفعلي
        $reports = $this->registry->all()->filter(function ($report) {
            return auth()->user()->can($report->permission());
        });

        if (! empty($queryTerm)) {
            $reports = $reports->filter(function ($report) use ($queryTerm) {
                return str_contains($report->title(), $queryTerm)
                    || str_contains($report->description(), $queryTerm)
                    || str_contains($report::key(), $queryTerm);
            });
        }

        $modules = [
            'members'       => ['title' => 'شؤون الأعضاء وسجلات الخدمة', 'icon' => 'fas fa-users', 'color' => '#1A5276'],
            'subscriptions' => ['title' => 'الاشتراكات وتدرج الأجور', 'icon' => 'fas fa-money-check-alt', 'color' => '#2A5A8C'],
            'loans'         => ['title' => 'السلف والقروض وجداول الأقساط', 'icon' => 'fas fa-hand-holding-usd', 'color' => '#D97706'],
            'benefits'      => ['title' => 'المزايا التأمينية ونهاية الخدمة', 'icon' => 'fas fa-award', 'color' => '#059669'],
            'investments'   => ['title' => 'الاستثمارات والودائع البنكية', 'icon' => 'fas fa-chart-pie', 'color' => '#7C3AED'],
            'finance'       => ['title' => 'الحسابات العامة والقوائم المالية', 'icon' => 'fas fa-balance-scale', 'color' => '#0284C7'],
            'governance'    => ['title' => 'الحوكمة والرقابة ومجلس الإدارة', 'icon' => 'fas fa-landmark', 'color' => '#DC2626'],
            'system'        => ['title' => 'سجلات النظام والتدقيق الجنائي', 'icon' => 'fas fa-shield-alt', 'color' => '#475569'],
        ];

        $statutoryRecords = [
            'rec_01' => ['title' => 'سجل العضوية', 'article' => 'المادة 23 بند 1', 'model_label' => 'members', 'route' => 'members.index', 'count' => \App\Models\Member::count(), 'icon' => 'fa-users', 'color' => 'primary', 'desc' => 'بيانات الأعضاء المؤسسين والمنضمين، وتاريخ الانضمام والإنهاء وتدرج الأجور'],
            'rec_02' => ['title' => 'سجل محاضر المجلس والجمعية', 'article' => 'المادة 23 بند 2 ومادة 40 مكرر 3', 'model_label' => 'meeting_minutes', 'route' => 'meeting-minutes.index', 'count' => \App\Models\MeetingMinute::count(), 'icon' => 'fa-file-signature', 'color' => 'dark', 'desc' => 'توثيق الحضور والقرارات وتوقيعات رئيس المجلس وأمين السر'],
            'rec_03' => ['title' => 'سجل الأموال المملوكة والاستثمارات', 'article' => 'المادة 23 بند 3 ومادة 17', 'model_label' => 'investments', 'route' => 'investments.index', 'count' => \App\Models\Investment::count(), 'icon' => 'fa-coins', 'color' => 'warning', 'desc' => 'تفاصيل الودائع وأذون الخزانة والأسهم وتغيرات قيمتها السوقية والاسمية'],
            'rec_04' => ['title' => 'سجل الإيرادات التفصيلي', 'article' => 'المادة 23 بند 4 ومادة 15', 'model_label' => 'journal_entry_lines (4xxx)', 'route' => 'reports.income_statement', 'count' => \App\Models\JournalEntryLine::whereHas('account', fn ($q) => $q->where('code', 'like', '4%'))->count(), 'icon' => 'fa-arrow-trend-up', 'color' => 'success', 'desc' => 'إيراد الاشتراكات والرسوم والعوائد الاستثمارية وغرامات التأخير'],
            'rec_05' => ['title' => 'سجل اشتراكات الأعضاء', 'article' => 'المادة 23 بند 5 ومادة 5', 'model_label' => 'monthly_subscriptions', 'route' => 'subscriptions.index', 'count' => \App\Models\MonthlySubscription::count(), 'icon' => 'fa-receipt', 'color' => 'info', 'desc' => 'بيان الاستقطاعات الشهرية المسددة والمتأخرة ومعدلات الاشتراك حسب السن'],
            'rec_06' => ['title' => 'سجل مطالبات الأعضاء والمزايا', 'article' => 'المادة 23 بند 6 ومادة 22 بند 5', 'model_label' => 'benefit_claims', 'route' => 'benefits.claims.index', 'count' => \App\Models\BenefitClaim::count(), 'icon' => 'fa-hand-holding-heart', 'color' => 'danger', 'desc' => 'المطالبات المستحقة والمنصرفة واللقطات المالية المجمدة والشيكات الصادرة'],
            'rec_07' => ['title' => 'سجل المصروفات التفصيلي', 'article' => 'المادة 23 بند 7 ومادة 21', 'model_label' => 'journal_entry_lines (5xxx)', 'route' => 'reports.income_statement', 'count' => \App\Models\JournalEntryLine::whereHas('account', fn ($q) => $q->where('code', 'like', '5%'))->count(), 'icon' => 'fa-arrow-trend-down', 'color' => 'secondary', 'desc' => 'تفصيل المصروفات الإدارية (حد 3%) ومصروفات المزايا والعمولات البنكية'],
            'rec_08' => ['title' => 'سجل قروض الأعضاء', 'article' => 'المادة 23 بند 8 ومادة 17 بند 12', 'model_label' => 'loans', 'route' => 'loans.index', 'count' => \App\Models\Loan::count(), 'icon' => 'fa-landmark-dollar', 'color' => 'primary', 'desc' => 'أرصدة القروض، الأقساط المسددة والمتأخرة، وعوائد التكلفة 12.5%'],
            'rec_09' => ['title' => 'سجل شكاوى الأعضاء', 'article' => 'المادة 23 بند 9', 'model_label' => 'complaints', 'route' => 'complaints.index', 'count' => \App\Models\Complaint::count(), 'icon' => 'fa-envelope-open-text', 'color' => 'warning', 'desc' => 'متابعة الشكاوى الواردة والإجراءات المتخذة وفترات الاستجابة'],
            'rec_10' => ['title' => 'سجل الدعاوى القضائية', 'article' => 'المادة 23 بند 10', 'model_label' => 'lawsuits', 'route' => 'lawsuits.index', 'count' => \App\Models\Lawsuit::count(), 'icon' => 'fa-gavel', 'color' => 'danger', 'desc' => 'متابعة القضايا المتداولة والأحكام الصادرة والمبالغ المتنازع عليها'],
        ];

        $grouped = $reports->groupBy(fn ($r) => $r->module());
        $recentRuns = ReportRun::where('user_id', auth()->id())->latest()->take(6)->get();
        $activeSection = $request->input('section', 'all');

        return response()->view('reports.engine.index', compact('grouped', 'reports', 'modules', 'queryTerm', 'statutoryRecords', 'recentRuns', 'activeSection'));
    }

    /**
     * عرض نموذج الفلاتر ومعاينة أول 200 صف من التقرير
     */
    public function show(Request $request, string $key): Response
    {
        $report = $this->registry->find($key);
        abort_if(! $report, 404, "التقرير المطلوب [{$key}] غير موجود في السجل المعتمد.");
        abort_unless(auth()->user()->can($report->permission()), 403, 'غير مصرح لك باستعراض هذا التقرير.');

        // استخراج وتطبيق الفلاتر الافتراضية
        $filters = [];
        $validationRules = [];
        foreach ($report->filters() as $field) {
            $filters[$field->name] = $request->input($field->name, $field->getDefault());
            $rules = $field->getValidationRules();
            if (! empty($rules)) {
                $validationRules[$field->name] = $rules;
            }
        }

        if (! empty($validationRules)) {
            $validator = Validator::make($request->all(), $validationRules);
            if ($validator->fails() && $request->hasAny(array_keys($validationRules))) {
                return redirect()->back()->withErrors($validator)->withInput();
            }
        }

        // استخراج أول 200 صف فقط للمعاينة الشاشية السريعة
        $allRows = $report->rows($filters);
        $previewRows = [];
        $count = 0;
        foreach ($allRows as $r) {
            $previewRows[] = $r;
            $count++;
            if ($count >= 200) {
                break;
            }
        }

        $totals = $report->totals($filters);

        if ($report->view()) {
            $viewData = $report->viewData($filters);
            $brand = \App\Services\Reports\ReportBrand::current();
            $columns = $report->columns();
            $rows = $previewRows;

            return response()->view(
                $report->view(),
                array_merge($viewData, compact('report', 'filters', 'previewRows', 'totals', 'count', 'brand', 'columns', 'rows'))
            );
        }

        return response()->view('reports.engine.preview', compact('report', 'filters', 'previewRows', 'totals', 'count'));
    }

    /**
     * تصدير التقرير بالصيغ المعتمدة (pdf, xlsx, csv) مع التوثيق في سجل التشغيل
     */
    public function export(
        Request $request,
        string $key,
        string $format,
        PdfExporter $pdfExporter,
        ExcelExporter $excelExporter,
        CsvExporter $csvExporter
    ): \Symfony\Component\HttpFoundation\Response {
        $report = $this->registry->find($key);
        abort_if(! $report, 404, "التقرير المطلوب [{$key}] غير موجود في السجل المعتمد.");
        abort_unless(auth()->user()->can($report->permission()), 403, 'غير مصرح لك بتصدير هذا التقرير.');

        $format = strtolower($format);
        abort_unless(in_array($format, ['pdf', 'xlsx', 'csv']), 400, 'صيغة التصدير المطلوبة غير مدعومة.');

        // جمع الفلاتر
        $filters = [];
        foreach ($report->filters() as $field) {
            $filters[$field->name] = $request->input($field->name, $field->getDefault());
        }

        // توليد رقم مسلسل رسمي إذا كان التقرير معتمداً رسمياً
        $serialNo = null;
        if ($report->isOfficial()) {
            $serialNo = ReportSerial::generateNext();
        }

        // فحص التصدير الثقيل عبر الطابور (SANAD_REPORTS_06)
        $shouldQueue = ($report->isHeavy() || $request->boolean('queue')) && (! app()->runningUnitTests() || $request->boolean('queue'));

        if ($shouldQueue) {
            $run = ReportRun::create([
                'serial_no'   => $serialNo,
                'report_key'  => $key,
                'user_id'     => auth()->id(),
                'filters'     => $filters,
                'format'      => $format,
                'status'      => 'queued',
                'ip'          => $request->ip(),
            ]);

            \App\Jobs\GenerateReportExportJob::dispatch($run->id);

            if ($request->wantsJson()) {
                return response()->json([
                    'queued' => true,
                    'run_id' => $run->id,
                    'serial_no' => $run->serial_no,
                    'status_url' => route('reports.export_status', $run->id),
                    'message' => 'تم إرسال طلب التصدير إلى طابور المعالجة بالخلفية.',
                ]);
            }

            return redirect()->route('reports.show', array_merge($filters, ['key' => $key]))->with('info', "تم إرسال طلب التصدير إلى طابور المعالجة بالخلفية برقم مسلسل [{$run->serial_no}]. يمكنك متابعة التجهيز وتنزيل الملف فور اكتماله.");
        }

        $startTime = microtime(true);

        // إنشاء سجل التشغيل المتزامن
        $run = ReportRun::create([
            'serial_no'   => $serialNo,
            'report_key'  => $key,
            'user_id'     => auth()->id(),
            'filters'     => $filters,
            'format'      => $format,
            'status'      => 'running',
            'ip'          => $request->ip(),
        ]);

        try {
            $response = match ($format) {
                'pdf'  => $pdfExporter->export($report, $filters, $run, $request->boolean('download')),
                'xlsx' => $excelExporter->export($report, $filters, $run),
                'csv'  => $csvExporter->export($report, $filters, $run),
            };

            $durationMs = (int) round((microtime(true) - $startTime) * 1000);

            $run->update([
                'status'      => 'done',
                'duration_ms' => $durationMs,
                'finished_at' => now(),
            ]);

            return $response;
        } catch (\Throwable $e) {
            $run->update([
                'status'      => 'failed',
                'error'       => $e->getMessage(),
                'finished_at' => now(),
            ]);

            throw $e;
        }
    }

    /**
     * صفحة التحقق العامة من مصداقية الوثائق والتقارير الرسمية عبر الرقم المسلسل أو كود QR
     */
    public function verify(Request $request, ?string $serial = null): Response
    {
        $serial = $serial ?? trim((string) $request->input('serial', ''));
        $code = trim((string) ($request->input('c') ?? $request->input('code', '')));

        $result = null;

        if (! empty($serial)) {
            $run = ReportRun::where('serial_no', $serial)->first();

            if (! $run) {
                $result = [
                    'valid'   => false,
                    'message' => 'لم يتم العثور على أي وثيقة مالية رسمية مسجلة بهذا الرقم المسلسل.',
                    'serial'  => $serial,
                ];
            } else {
                // مطابقة كود التحقق الأمني HMAC
                $isValid = ! empty($code) && $run->isValidVerificationCode($code);

                // استرجاع عنوان التقرير من السجل إن وُجد
                $reportObj = $this->registry->find($run->report_key);
                $reportTitle = $reportObj ? $reportObj->title() : $run->report_key;

                if ($isValid) {
                    $result = [
                        'valid'       => true,
                        'message'     => 'وثيقة صادرة ومعتمدة رسمياً من النظام.',
                        'serial'      => $run->serial_no,
                        'report_key'  => $run->report_key,
                        'title'       => $reportTitle,
                        'issued_at'   => $run->created_at?->format('Y-m-d H:i') ?? '-',
                    ];
                } else {
                    $result = [
                        'valid'   => false,
                        'message' => 'كود التحقق الرقمي غير مطابق لبيانات الوثيقة المسجلة أو تم التلاعب به.',
                        'serial'  => $serial,
                    ];
                }
            }
        }

        return response()->view('reports.engine.verify', compact('result', 'serial', 'code'));
    }

    /**
     * اعتماد وتجميد تقرير مالي رسمي لفترة معينة
     */
    public function freezeSnapshot(Request $request, string $key): \Illuminate\Http\RedirectResponse
    {
        $report = $this->registry->find($key);
        abort_if(! $report, 404, "التقرير المطلوب [{$key}] غير موجود.");
        abort_unless(auth()->user()->can('reports.finance.freeze'), 403, 'غير مصرح لك باعتماد وتجميد التقارير المالية.');

        $periodKey = $request->input('period_key');
        if (! $periodKey) {
            return back()->with('error', 'يجب تحديد مفتاح الفترة لتجميد التقرير.');
        }

        $filters = $request->except(['_token', 'period_key']);
        $payload = method_exists($report, 'calculate') ? $report->calculate($filters) : [
            'rows' => iterator_to_array($report->rows($filters)),
            'totals' => $report->totals($filters),
        ];

        \App\Reports\Support\ReportSnapshotManager::freeze($key, $periodKey, $filters, $payload, auth()->id());

        return back()->with('success', 'تم اعتماد وتجميد تقرير الفترة بنجاح.');
    }

    /**
     * لوحة المؤشرات التنفيذية والرقابية المعتمدة (SANAD_REPORTS_06)
     */
    public function dashboard(Request $request, ReportDashboardService $dashboardService): Response
    {
        abort_unless(auth()->user()->can('reports.dashboard.view'), 403, 'غير مصرح لك باستعراض لوحة المؤشرات.');

        $data = $dashboardService->getDashboardData($request->boolean('refresh'));

        return response()->view('reports.dashboard.index', $data);
    }

    /**
     * تصدير لوحة المؤشرات التنفيذية كوثيقة PDF رسمية متضمنة الرسوم البيانية الملتقطة
     */
    public function exportDashboardPdf(Request $request, ReportDashboardService $dashboardService, PdfRenderer $renderer): Response
    {
        abort_unless(auth()->user()->can('reports.dashboard.view'), 403, 'غير مصرح لك بتصدير لوحة المؤشرات.');

        $data = $dashboardService->getDashboardData();

        $images = [
            'monthly' => $request->input('img_monthly'),
            'members' => $request->input('img_members'),
            'assets'  => $request->input('img_assets'),
            'loans'   => $request->input('img_loans'),
        ];

        $serialNo = ReportSerial::generateNext();
        $brand = ReportBrand::current();

        $viewData = array_merge($data, [
            'images'   => $images,
            'serialNo' => $serialNo,
            'brand'    => $brand,
            'issuedBy' => auth()->user()->name ?? 'مدير النظام',
        ]);

        $filename = 'dashboard_' . date('Ymd_His') . '.pdf';

        return $renderer->download('reports.dashboard.pdf', $viewData, $filename, ['orientation' => 'P']);
    }

    /**
     * تنزيل ملف تقرير تم تجهيزه عبر طابور المعالجة بالخلفية
     */
    public function download(Request $request, int $id): \Symfony\Component\HttpFoundation\Response
    {
        $run = ReportRun::findOrFail($id);

        // فحص الصلاحية: صاحب الطلب أو يملك صلاحية التقارير العامة
        $canAccess = ($run->user_id === auth()->id())
            || (method_exists(auth()->user(), 'hasRole') && auth()->user()->hasRole('super_admin'))
            || auth()->user()->can('reports.view');

        abort_unless($canAccess, 403, 'غير مصرح لك بتنزيل هذا الملف التابع لمستخدم آخر.');

        if ($run->status === 'failed') {
            abort(400, "فشل تجهيز التقرير: {$run->error}");
        }

        if ($run->status === 'queued' || $run->status === 'running') {
            return back()->with('info', 'التقرير لا يزال قيد التجهيز بالخلفية، يرجى الانتظار قليلاً.');
        }

        $fullPath = null;
        if ($run->file_path && Storage::disk('local')->exists($run->file_path)) {
            $fullPath = Storage::disk('local')->path($run->file_path);
        } elseif ($run->file_path && file_exists(storage_path('app/private/' . $run->file_path))) {
            $fullPath = storage_path('app/private/' . $run->file_path);
        } elseif ($run->file_path && file_exists(storage_path('app/' . $run->file_path))) {
            $fullPath = storage_path('app/' . $run->file_path);
        } elseif ($run->file_path && file_exists('D:/laragon/www/Sanad5/storage/app/private/' . $run->file_path)) {
            $fullPath = 'D:/laragon/www/Sanad5/storage/app/private/' . $run->file_path;
        } elseif ($run->file_path && file_exists('D:/laragon/www/Sanad5_Clean/storage/app/private/' . $run->file_path)) {
            $fullPath = 'D:/laragon/www/Sanad5_Clean/storage/app/private/' . $run->file_path;
        }

        abort_if(! $fullPath || ! file_exists($fullPath), 404, 'ملف التقرير المطلوب غير موجود على الخادم أو تم تنظيفه.');

        $safeKey = str_replace(['/', '\\'], '-', $run->report_key ?? 'report');
        $downloadName = $run->serial_no
            ? (str_replace(['/', '\\'], '-', $run->serial_no) . '.' . $run->format)
            : "{$safeKey}_{$run->id}.{$run->format}";

        return response()->download($fullPath, $downloadName);
    }

    /**
     * استعلام دوري لحالة تجهيز تقرير الطابور (Polling API)
     */
    public function exportStatus(Request $request, int $id): \Illuminate\Http\JsonResponse
    {
        $run = ReportRun::findOrFail($id);

        $canAccess = ($run->user_id === auth()->id())
            || (method_exists(auth()->user(), 'hasRole') && auth()->user()->hasRole('super_admin'))
            || auth()->user()->can('reports.view');

        abort_unless($canAccess, 403, 'غير مصرح لك بالاطلاع على حالة هذا التقرير.');

        return response()->json([
            'id'           => $run->id,
            'status'       => $run->status,
            'status_label' => match ($run->status) {
                'done'    => 'مكتمل وجاهز للتنزيل',
                'running' => 'قيد المعالجة والتجهيز',
                'queued'  => 'في طابور المعالجة',
                'failed'  => 'فشل التجهيز',
                default   => $run->status,
            },
            'serial_no'    => $run->serial_no,
            'duration_ms'  => $run->duration_ms,
            'rows_count'   => $run->rows_count,
            'error'        => $run->error,
            'download_url' => $run->status === 'done' ? route('reports.download', $run->id) : null,
        ]);
    }
}
