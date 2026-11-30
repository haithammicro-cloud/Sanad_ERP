<?php

namespace App\Http\Controllers;

use App\Http\Requests\ActuarialStudyRequest;
use App\Models\ActuarialStudy;
use Illuminate\Http\Request;

class ActuarialStudyController extends Controller
{
    /**
     * عرض شاشة السجل العام للدراسات واللوائح الاكتوارية
     */
    public function index(Request $request)
    {
        abort_unless(auth()->user()->can('settings.view') || auth()->user()->can('settings.studies.manage') || auth()->user()->hasRole('super_admin'), 403, 'غير مصرح لك باستعراض الدراسات الاكتوارية.');

        $query = ActuarialStudy::query();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('study_name', 'like', "%{$search}%")
                    ->orWhere('salary_description', 'like', "%{$search}%")
                    ->orWhere('notes', 'like', "%{$search}%");
            });
        }

        if ($request->filled('year')) {
            $year = $request->year;
            $query->whereYear('effective_from', '<=', $year)
                ->where(function ($q) use ($year) {
                    $q->whereNull('effective_to')
                        ->orWhereYear('effective_to', '>=', $year);
                });
        }

        $studies = $query->orderBy('study_number', 'asc')->get();
        $totalStudiesCount = ActuarialStudy::count();
        $activeStudy = ActuarialStudy::current();

        return view('actuarial_studies.index', compact('studies', 'totalStudiesCount', 'activeStudy'));
    }

    /**
     * عرض الملف الشامل لدراسة محددة مع كافة تنظيماتها اللائحية
     */
    public function show($id)
    {
        abort_unless(auth()->user()->can('settings.view') || auth()->user()->can('settings.studies.manage') || auth()->user()->hasRole('super_admin'), 403, 'غير مصرح لك باستعراض الدراسات الاكتوارية.');

        $study = ActuarialStudy::findOrFail($id);
        $allStudies = ActuarialStudy::orderBy('study_number', 'asc')->get();

        return view('actuarial_studies.show', compact('study', 'allStudies'));
    }

    /**
     * حفظ دراسة / لائحة اكتوارية جديدة (SET-03)
     */
    public function store(ActuarialStudyRequest $request)
    {
        $validated = $request->validatedStudyData();
        $validated['created_by'] = auth()->id();
        if (($validated['status'] ?? 'published') === 'published') {
            $validated['approved_by'] = auth()->id();
            $validated['approved_at'] = now();
        }

        $study = ActuarialStudy::create($validated);

        return redirect()->route('actuarial_studies.show', $study->id)
            ->with('success', "تم إضافة الدراسة الاكتوارية ({$study->study_name}) بنجاح مع إدراج حزمتها اللائحية والتنظيمية الكاملة.");
    }

    /**
     * تحديث بيانات وتنظيمات دراسة اكتوارية (SET-03)
     */
    public function update(ActuarialStudyRequest $request, $id)
    {
        $study = ActuarialStudy::findOrFail($id);
        $validated = $request->validatedStudyData();
        $study->update($validated);

        // مزامنة موحدة مع اللائحة وأنواع المزايا حصرياً إذا كانت الدراسة هي السارية حالياً
        if ($study->isCurrent()) {
            app(\App\Services\FundConfigService::class)->syncFromStudyToBylawsAndBenefitTypes($study);
        } else {
            \App\Services\FundConfigService::clearCache();
        }

        if ($request->ajax()) {
            return response()->json(['success' => true, 'message' => 'تم حفظ التعديلات بنجاح.']);
        }

        return redirect()->back()
            ->with('success', "تم تحديث الدراسة الاكتوارية ({$study->study_name}) بنجاح.");
    }

    /**
     * اعتماد ونشر دراسة اكتوارية مع فحص Maker-Checker (SET-08)
     */
    public function approve(Request $request, $id)
    {
        abort_unless(auth()->user()->can('settings.studies.manage') || auth()->user()->hasRole('super_admin'), 403, 'غير مصرح لك باعتماد دراسة اكتوارية.');

        $study = ActuarialStudy::findOrFail($id);

        // Maker-Checker: لا يجوز لمنشئ المسودة اعتمادها بنفسه
        if ($study->created_by && $study->created_by === auth()->id() && !auth()->user()->hasRole('super_admin')) {
            return redirect()->back()
                ->with('error', 'مبدأ الفصل بين المهام (Maker-Checker): لا يجوز لمنشئ مسودة الدراسة اعتمادها بنفسه.');
        }

        $study->update([
            'status' => 'published',
            'is_active' => true,
            'approved_by' => auth()->id(),
            'approved_at' => now(),
            'legal_reference' => $request->input('legal_reference', $study->legal_reference),
        ]);

        // مزامنة موحدة مع اللائحة وأنواع المزايا فور اعتمادها
        app(\App\Services\FundConfigService::class)->syncFromStudyToBylawsAndBenefitTypes($study);

        return redirect()->back()
            ->with('success', "تم اعتماد ونشر الدراسة الاكتوارية رقم ({$study->study_number}) بنجاح.");
    }

    /**
     * حذف دراسة مضافة مالم تكن أساسية
     */
    public function destroy($id)
    {
        abort_unless(auth()->user()->can('settings.studies.manage') || auth()->user()->hasRole('super_admin'), 403, 'غير مصرح لك بحذف دراسة اكتوارية.');

        $study = ActuarialStudy::findOrFail($id);
        $studyName = $study->study_name;
        $study->delete();

        return redirect()->route('actuarial_studies.index')
            ->with('success', "تم حذف سجل الدراسة الاكتوارية ({$studyName}) بنجاح.");
    }
}
