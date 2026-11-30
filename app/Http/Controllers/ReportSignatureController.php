<?php

namespace App\Http\Controllers;

use App\Models\FundProfile;
use App\Models\ReportSignature;
use App\Services\FundConfigService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReportSignatureController extends Controller
{
    /**
     * عرض شاشة إدارة توقيعات التقارير والسندات مع التصفية بالأقسام
     */
    public function index(Request $request)
    {
        $activeDept = $request->query('dept', 'all');
        $departments = ReportSignature::getDepartments();

        $query = ReportSignature::query();
        if ($activeDept !== 'all' && array_key_exists($activeDept, $departments)) {
            $query->where('department', $activeDept);
        }

        $signatures = $query->orderBy('department')->orderBy('sort_order')->get();

        // إحصائيات التوقيعات لكل قسم
        $counts = [];
        $counts['all'] = ReportSignature::count();
        foreach (array_keys($departments) as $deptKey) {
            $counts[$deptKey] = ReportSignature::where('department', $deptKey)->count();
        }

        return view('settings.signatures', compact('signatures', 'departments', 'activeDept', 'counts'));
    }

    /**
     * إضافة توقيع جديد مع تخصيص القسم
     */
    public function store(Request $request)
    {
        $validDepts = implode(',', array_keys(ReportSignature::getDepartments()));
        $department = $request->input('department') ?: ReportSignature::DEPARTMENT_GENERAL;

        $validated = $request->validate([
            'department' => "nullable|string|in:{$validDepts}",
            'role' => 'required|string|max:255',
            'title' => 'nullable|string|max:255',
            'name' => 'required|string|max:255',
            'sort_order' => [
                'required',
                'integer',
                'min:1',
                Rule::unique('report_signatures', 'sort_order')->where(fn ($q) => $q->where('department', $department)),
            ],
        ], [
            'sort_order.unique' => 'ترتيب التوقيع محجوز مسبقاً في هذا القسم، يرجى اختيار ترتيب آخر.',
        ]);

        $validated['department'] = $department;

        $signature = ReportSignature::create($validated);

        return redirect()->route('settings.signatures.index', ['dept' => $signature->department])
            ->with('success', 'تم إضافة التوقيع المعتمد بنجاح.');
    }

    /**
     * تعديل توقيع موجود
     */
    public function update(Request $request, $id)
    {
        $signature = ReportSignature::findOrFail($id);
        $validDepts = implode(',', array_keys(ReportSignature::getDepartments()));
        $department = $request->input('department') ?: $signature->department;

        $validated = $request->validate([
            'department' => "nullable|string|in:{$validDepts}",
            'role' => 'required|string|max:255',
            'title' => 'nullable|string|max:255',
            'name' => 'required|string|max:255',
            'sort_order' => [
                'required',
                'integer',
                'min:1',
                Rule::unique('report_signatures', 'sort_order')
                    ->where(fn ($q) => $q->where('department', $department))
                    ->ignore($signature->id),
            ],
        ], [
            'sort_order.unique' => 'ترتيب التوقيع محجوز مسبقاً في هذا القسم، يرجى اختيار ترتيب آخر.',
        ]);

        $validated['department'] = $department;

        $signature->update($validated);

        return redirect()->route('settings.signatures.index', ['dept' => $signature->department])
            ->with('success', 'تم تحديث بيانات التوقيع المعتمد بنجاح.');
    }

    /**
     * حذف توقيع
     */
    public function destroy($id)
    {
        $signature = ReportSignature::findOrFail($id);
        $dept = $signature->department;
        $signature->delete();

        return redirect()->route('settings.signatures.index', ['dept' => $dept])
            ->with('success', 'تم حذف التوقيع بنجاح.');
    }

    /**
     * تشغيل صريح لمزامنة توقيعات القسم العام مع ملف الصندوق
     */
    public function syncFundProfile(Request $request)
    {
        $this->syncToFundProfile();

        return redirect()->route('settings.signatures.index')
            ->with('success', 'تمت مزامنة توقيعات القسم العام مع ملف الصندوق الرئيسي بنجاح.');
    }

    /**
     * مزامنة التوقيعات العامة إلى عمود signers في ملف الصندوق (محصورة حصراً بالقسم العام general - SIG-02)
     */
    protected function syncToFundProfile(): void
    {
        $profile = FundProfile::current();
        if (! $profile) {
            return;
        }

        $generalQuery = ReportSignature::where('department', ReportSignature::DEPARTMENT_GENERAL);

        $chairman = (clone $generalQuery)->where('role', 'like', '%رئيس%')->value('name');
        $treasurer = (clone $generalQuery)->where('role', 'like', '%أمين%')->value('name');
        $manager = (clone $generalQuery)->where(function ($q) {
            $q->where('role', 'like', '%تنفيذي%')->orWhere('role', 'like', '%مدير%');
        })->value('name');
        $accountant = (clone $generalQuery)->where('role', 'like', '%محاسب%')->value('name');
        $auditor = (clone $generalQuery)->where('role', 'like', '%مراقب%')->value('name');

        $currentSigners = $profile->signers ?? [];
        if ($chairman) {
            $currentSigners['chairman'] = $chairman;
        }
        if ($treasurer) {
            $currentSigners['treasurer'] = $treasurer;
        }
        if ($manager) {
            $currentSigners['manager'] = $manager;
        }
        if ($accountant) {
            $currentSigners['accountant'] = $accountant;
        }
        if ($auditor) {
            $currentSigners['auditor'] = $auditor;
        }

        $profile->update(['signers' => $currentSigners]);
        app(FundConfigService::class)->clearCache();
    }
}
