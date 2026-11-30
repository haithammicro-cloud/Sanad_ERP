<?php

namespace App\Http\Controllers\Migration;

use App\Http\Controllers\Controller;
use App\Models\DataMigrationBatch;
use App\Models\Department;
use App\Services\Migration\DataMigrationService;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DataMigrationController extends Controller
{
    /**
     * لوحة تحكم أداة الهجرة والفحص المسبق الذكية مع التبويب الذكي لمنع تراكم السجلات
     */
    public function index(Request $request)
    {
        $status = $request->query('status', 'pending');

        $counts = [
            'pending' => DataMigrationBatch::where('status', 'validated')->count(),
            'committed' => DataMigrationBatch::whereIn('status', ['committed', 'partially_committed'])->count(),
            'cancelled' => DataMigrationBatch::where('status', 'cancelled')->count(),
            'all' => DataMigrationBatch::count(),
        ];

        // في حال عدم وجود دفعات معلقة ولكن توجد دفعات سابقة مسجلة، نفتح على تبويب الكل افتراضياً
        if (!$request->has('status') && $counts['pending'] === 0 && $counts['all'] > 0) {
            $status = 'all';
        }

        $query = DataMigrationBatch::with('user:id,name')->latest('id');

        if ($status === 'pending') {
            $query->where('status', 'validated');
        } elseif ($status === 'committed') {
            $query->whereIn('status', ['committed', 'partially_committed']);
        } elseif ($status === 'cancelled') {
            $query->where('status', 'cancelled');
        }

        $batches = $query->paginate(15)->withQueryString();
        $departments = Department::orderBy('name')->get();
        $subscriptionTypes = \App\Models\SubscriptionType::with('details')->orderBy('id')->get();

        return view('migration.index', compact('batches', 'departments', 'status', 'counts', 'subscriptionTypes'));
    }

    /**
     * تنزيل قالب الإكسيل المبسط والمخصص لنوع الاستيراد
     */
    public function downloadTemplate(string $type, DataMigrationService $service): StreamedResponse
    {
        $spreadsheet = $service->generateTemplate($type);
        $filename = "sanad_template_{$type}_" . date('Ymd') . '.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * رفع الملف وإجراء الفحص الاستباقي الشامل وحفظ النتائج في منطقة الانتظار (Staging)
     */
    public function upload(Request $request, string $type, DataMigrationService $service)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:25600'], // حتى 25 ميجابايت
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'effective_date' => ['nullable', 'date'],
            'year' => ['nullable', 'integer', 'min:1990', 'max:2050'],
            'is_paid' => ['nullable', 'boolean'],
            'interest_rate' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:255'],
            'subscription_type_id' => ['nullable', 'integer', 'exists:subscription_types,id'],
            'subscription_detail_id' => ['nullable', 'integer', 'exists:subscription_details,id'],
        ]);

        $uiParams = $request->except(['file', '_token']);

        $batch = $service->parseAndValidate(
            $request->file('file'),
            $type,
            $uiParams,
            auth()->id() ?: 1
        );

        return redirect()->route('migration.show', $batch->id)
            ->with('success', "تم فحص الملف [{$batch->original_filename}] بنجاح، وتحليل ({$batch->total_rows}) سطراً مسبقاً قبل الترحيل.");
    }

    /**
     * استعراض نتائج الفحص الاستباقي وتفاصيل الأخطاء والتحذيرات
     */
    public function show(int $id, Request $request)
    {
        $batch = DataMigrationBatch::with('user:id,name')->findOrFail($id);

        $filter = $request->query('status', 'all');
        $query = $batch->rows();

        if (in_array($filter, ['valid', 'warning', 'error'])) {
            $query->where('validation_status', $filter);
        }

        $rows = $query->paginate(50)->withQueryString();

        return view('migration.show', compact('batch', 'rows', 'filter'));
    }

    /**
     * اعتماد وترحيل الصفوف السليمة إلى قاعدة البيانات الحية
     */
    public function commit(int $id, Request $request, DataMigrationService $service)
    {
        $skipErrors = $request->boolean('skip_errors', true);

        $result = $service->commitBatch($id, $skipErrors, auth()->id() ?: 1);

        return redirect()->route('migration.show', $id)
            ->with('success', "تم ترحيل واعتماد ({$result['committed_count']}) سجلاً بنجاح إلى قاعدة البيانات الحية.");
    }

    /**
     * إعادة فحص وتدقيق الدفعة لمطابقة صفوفها المرفوضة مع الأعضاء وقاعدة البيانات الحية الحالية
     */
    public function recheck(int $id, DataMigrationService $service)
    {
        $result = $service->recheckBatch($id);

        $msg = "تمت إعادة فحص وتدقيق الدفعة بنجاح.";
        if ($result['resolved_count'] > 0) {
            $msg .= " تم حل ومطابقة ({$result['resolved_count']}) صفاً جديداً وأصبحت جاهزة للاعتماد!";
        } else {
            $msg .= " لم يطرأ تغيير على السطور المرفوضة (تأكد من استيراد سجل الأعضاء أولاً).";
        }

        return redirect()->route('migration.show', $id)->with('success', $msg);
    }

    /**
     * إلغاء وحذف الدفعة من منطقة الانتظار دون أي أثر على قاعدة البيانات الحية
     */
    public function cancel(int $id)
    {
        $batch = DataMigrationBatch::findOrFail($id);

        if (in_array($batch->status, ['committed', 'partially_committed'])) {
            return back()->withErrors(['msg' => 'لا يمكن إلغاء دفعة تم اعتمادها أو ترحيل جزء منها إلى قاعدة البيانات الحية مسبقاً.']);
        }

        $batch->delete();

        return redirect()->route('migration.index')
            ->with('success', 'تم إلغاء وحذف دفعة الاستيراد من منطقة الانتظار المؤقتة بنجاح.');
    }

    /**
     * تنزيل تقرير الأخطاء في ملف إكسيل مستقل لمطابقته مع الدفاتر الورقية
     */
    public function exportErrors(int $id, DataMigrationService $service): StreamedResponse
    {
        $spreadsheet = $service->exportErrorsExcel($id);
        $filename = "migration_errors_batch_{$id}_" . date('Ymd') . '.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
