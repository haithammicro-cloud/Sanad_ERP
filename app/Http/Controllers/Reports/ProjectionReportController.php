<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Services\Reports\BenefitProjectionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProjectionReportController extends Controller
{
    /**
     * عرض واجهة محاكاة وإسقاط المزايا المستقبلية
     */
    public function create(Request $request): View
    {
        $memberId = $request->query('member_id');
        $selectedMember = $memberId ? Member::find($memberId) : null;

        return view('reports.projection.create', compact('selectedMember'));
    }

    /**
     * تنفيذ الإسقاط وإرجاع النتيجة التقديرية غير الملزمة
     */
    public function project(Request $request, BenefitProjectionService $service): JsonResponse
    {
        $validated = $request->validate([
            'member_id' => ['required', 'integer', 'exists:members,id'],
            'scenario' => ['required', 'string', 'in:retirement_at_60,resignation_today,death_hypothetical,group_exit_hypothetical'],
            'as_of_date' => ['nullable', 'date'],
            'assumed_salary_growth_pct' => ['nullable', 'numeric', 'min:0', 'max:50'],
        ]);

        $result = $service->project($validated);

        return response()->json([
            'success' => true,
            'result' => $result,
        ]);
    }
}
