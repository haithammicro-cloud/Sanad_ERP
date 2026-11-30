<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Http\Requests\Reports\RunQueryReportRequest;
use App\Models\ReportField;
use App\Services\Reports\ReportQueryEngine;
use App\Services\Reports\ReportQuerySpec;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DynamicReportController extends Controller
{
    /**
     * عرض واجهة منشئ التقارير الديناميكية
     */
    public function builder(): View
    {
        $fieldsByDomain = ReportField::active()
            ->get()
            ->groupBy('domain');

        return view('reports.dynamic.builder', compact('fieldsByDomain'));
    }

    /**
     * استرجاع كتالوج الحقول المعتمدة والمتاحة
     */
    public function indexFields(Request $request): JsonResponse
    {
        $domain = $request->query('domain');

        $query = ReportField::active();
        if ($domain) {
            $query->domain($domain);
        }

        $fields = $query->get()->groupBy('domain');

        return response()->json([
            'success' => true,
            'domains' => $fields,
        ]);
    }

    /**
     * تنفيذ استعلام تقرير ديناميكي
     */
    public function run(RunQueryReportRequest $request, ReportQueryEngine $engine): JsonResponse
    {
        $spec = ReportQuerySpec::fromArray($request->validated());

        $result = $engine->run($spec, $request->user());

        return response()->json([
            'success' => true,
            'result' => $result,
        ]);
    }

    /**
     * استرجاع القوالب المحفوظة المتاحة للمستخدم (REPX-05)
     */
    public function savedViews(Request $request): JsonResponse
    {
        $views = \App\Models\SavedReportView::accessibleBy($request->user())
            ->with('user:id,name')
            ->latest('id')
            ->get();

        return response()->json([
            'success' => true,
            'views' => $views,
        ]);
    }

    /**
     * حفظ قالب استعلام جديد
     */
    public function storeSavedView(Request $request): JsonResponse
    {
        if (!$request->user()->can('reports.query.save')) {
            abort(403, 'غير مصرح لك بحفظ قوالب الاستعلامات.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'query_spec' => ['required', 'array'],
            'domain' => ['nullable', 'string', 'max:50'],
            'is_shared' => ['nullable', 'boolean'],
        ]);

        $isShared = (bool) ($validated['is_shared'] ?? false);
        if ($isShared && !$request->user()->can('reports.query.share')) {
            abort(403, 'غير مصرح لك بمشاركة قوالب الاستعلامات مع المستخدمين الآخرين.');
        }

        $view = \App\Models\SavedReportView::create([
            'user_id' => $request->user()->id,
            'name' => $validated['name'],
            'query_spec' => $validated['query_spec'],
            'domain' => $validated['domain'] ?? 'general',
            'is_shared' => $isShared,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'تم حفظ قالب الاستعلام بنجاح كتقرير استكشافي غير رسمي.',
            'view' => $view,
        ], 201);
    }

    /**
     * حذف قالب استعلام محفوظ
     */
    public function destroySavedView(int $id, Request $request): JsonResponse
    {
        $view = \App\Models\SavedReportView::findOrFail($id);

        if ($view->user_id !== $request->user()->id && !$request->user()->hasRole('super_admin')) {
            abort(403, 'لا تملك صلاحية حذف هذا القالب.');
        }

        $view->delete();

        return response()->json([
            'success' => true,
            'message' => 'تم حذف قالب الاستعلام المحفوظ بنجاح.',
        ]);
    }

    /**
     * مشاركة قالب استعلام مع الآخرين (تتطلب صلاحية reports.query.share)
     */
    public function shareSavedView(int $id, Request $request): JsonResponse
    {
        $view = \App\Models\SavedReportView::findOrFail($id);

        if ($view->user_id !== $request->user()->id && !$request->user()->hasRole('super_admin')) {
            abort(403, 'لا تملك صلاحية مشاركة هذا القالب.');
        }

        $view->update(['is_shared' => true]);

        return response()->json([
            'success' => true,
            'message' => 'تمت مشاركة قالب الاستعلام بنجاح مع كافة المستخدمين المصرح لهم.',
            'view' => $view,
        ]);
    }

    /**
     * استعراض قائمة الحقول الحساسة والمقيدة (تتطلب صلاحية reports.sensitive.view)
     */
    public function sensitiveFields(Request $request): JsonResponse
    {
        $fields = ReportField::active()
            ->where('sensitivity', 'restricted')
            ->get();

        return response()->json([
            'success' => true,
            'sensitive_fields' => $fields,
        ]);
    }
}
