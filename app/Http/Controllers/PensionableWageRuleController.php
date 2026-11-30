<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\BylawVersion;
use App\Models\Member;
use App\Models\PensionableWageRule;
use App\Services\PensionableWageRuleService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PensionableWageRuleController extends Controller
{
    public function __construct(
        protected PensionableWageRuleService $wageRuleService
    ) {}

    /**
     * عرض قائمة القواعد المنظمة لوعاء الأجر التأميني
     */
    public function index(Request $request): View
    {
        $rules = PensionableWageRule::with(['bylawVersion', 'creator'])
            ->orderBy('effective_from', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        $bylawVersions = BylawVersion::orderBy('effective_from', 'desc')->get();

        $activeRule = $this->wageRuleService->ruleAsOf(now());

        $stats = [
            'total_rules' => $rules->count(),
            'active_rules_count' => $rules->where('is_active', true)->count(),
            'current_rule_name' => $activeRule->name,
            'current_rule_method' => $activeRule->method_label,
            'current_rule_effective_from' => $activeRule->effective_from?->format('Y-m-d'),
        ];

        return view('settings.pensionable_wage_rules.index', compact('rules', 'bylawVersions', 'activeRule', 'stats'));
    }

    /**
     * تسجيل قاعدة جديدة لوعاء احتساب الميزة
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'code' => 'required|string|max:50|unique:pensionable_wage_rules,code',
            'calculation_method' => 'required|string|in:latest_effective,average_months,average_years,actuarial_study_escalated,highest_historical,custom_formula',
            'months_count' => 'nullable|integer|min:1|max:120',
            'years_count' => 'nullable|integer|min:1|max:20',
            'cap_amount' => 'nullable|numeric|min:0',
            'min_amount' => 'nullable|numeric|min:0',
            'max_annual_growth_cap_pct' => 'nullable|numeric|min:0|max:100',
            'bylaw_version_id' => 'nullable|exists:bylaw_versions,id',
            'approval_date' => 'nullable|date',
            'decision_number' => 'nullable|string|max:150',
            'legal_reference' => 'nullable|string|max:255',
            'effective_from' => 'required|date',
            'effective_to' => 'nullable|date|after_or_equal:effective_from',
            'description' => 'nullable|string|max:1000',
            'is_active' => 'nullable|boolean',
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);
        $validated['created_by'] = auth()->id();

        DB::transaction(function () use ($validated) {
            $rule = PensionableWageRule::create($validated);

            // إعادة معايرة التتابع الزمني لتفادي الفجوات
            $this->wageRuleService->recalibrateRuleTimelines();

            AuditLog::create([
                'user_id' => auth()->id() ?? 1,
                'action' => 'pensionable_wage_rule_created',
                'model_type' => PensionableWageRule::class,
                'model_id' => $rule->id,
                'new_values' => $validated,
                'ip_address' => request()?->ip() ?? '127.0.0.1',
                'user_agent' => request()?->userAgent() ?? 'System',
            ]);
        });

        return back()->with('success', 'تم حفظ وتفعيل القاعدة المنظمة لوعاء الأجر التأميني بنجاح ومعايرة التتابع الزمني.');
    }

    /**
     * تعديل بيانات أو تاريخ سريان قاعدة قائمة
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $rule = PensionableWageRule::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'calculation_method' => 'required|string|in:latest_effective,average_months,average_years,actuarial_study_escalated,highest_historical,custom_formula',
            'months_count' => 'nullable|integer|min:1|max:120',
            'years_count' => 'nullable|integer|min:1|max:20',
            'cap_amount' => 'nullable|numeric|min:0',
            'min_amount' => 'nullable|numeric|min:0',
            'max_annual_growth_cap_pct' => 'nullable|numeric|min:0|max:100',
            'bylaw_version_id' => 'nullable|exists:bylaw_versions,id',
            'approval_date' => 'nullable|date',
            'decision_number' => 'nullable|string|max:150',
            'legal_reference' => 'nullable|string|max:255',
            'effective_from' => 'required|date',
            'effective_to' => 'nullable|date|after_or_equal:effective_from',
            'description' => 'nullable|string|max:1000',
            'is_active' => 'nullable|boolean',
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);
        $validated['updated_by'] = auth()->id();

        $oldValues = $rule->only(array_keys($validated));

        DB::transaction(function () use ($rule, $validated, $oldValues) {
            $rule->update($validated);

            $this->wageRuleService->recalibrateRuleTimelines();

            AuditLog::create([
                'user_id' => auth()->id() ?? 1,
                'action' => 'pensionable_wage_rule_updated',
                'model_type' => PensionableWageRule::class,
                'model_id' => $rule->id,
                'old_values' => $oldValues,
                'new_values' => $validated,
                'ip_address' => request()?->ip() ?? '127.0.0.1',
                'user_agent' => request()?->userAgent() ?? 'System',
            ]);
        });

        return back()->with('success', 'تم تحديث بيانات القاعدة اللائحية ومعايرة التتابع الزمني بنجاح.');
    }

    /**
     * تفعيل / تعطيل قاعدة لائحية
     */
    public function toggleStatus(int $id): RedirectResponse
    {
        $rule = PensionableWageRule::findOrFail($id);

        $newStatus = ! $rule->is_active;
        $rule->update([
            'is_active' => $newStatus,
            'updated_by' => auth()->id(),
        ]);

        $this->wageRuleService->recalibrateRuleTimelines();

        AuditLog::create([
            'user_id' => auth()->id() ?? 1,
            'action' => 'pensionable_wage_rule_status_toggled',
            'model_type' => PensionableWageRule::class,
            'model_id' => $rule->id,
            'old_values' => ['is_active' => ! $newStatus],
            'new_values' => ['is_active' => $newStatus],
            'ip_address' => request()?->ip() ?? '127.0.0.1',
            'user_agent' => request()?->userAgent() ?? 'System',
        ]);

        $statusText = $newStatus ? 'تفعيل' : 'تعطيل';

        return back()->with('success', "تم {$statusText} القاعدة اللائحية بنجاح.");
    }

    /**
     * محاكاة واختبار حي لحساب وعاء الأجر لعضو محدد
     */
    public function simulate(Request $request): JsonResponse
    {
        try {
            $memberInput = trim((string) ($request->input('member_id') ?: $request->input('member_identifier')));

            if (empty($memberInput)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'يرجى إدخال رقم العضوية أو المعرف الرقمي أو الرقم القومي أو اسم العضو المراد اختباره.',
                ], 422);
            }

            // تحويل الأرقام العربية المشرقية (٠-٩) إلى أرقام لاتينية قياسية (0-9)
            $normalizedInput = strtr($memberInput, [
                '٠'=>'0', '١'=>'1', '٢'=>'2', '٣'=>'3', '٤'=>'4',
                '٥'=>'5', '٦'=>'6', '٧'=>'7', '٨'=>'8', '٩'=>'9'
            ]);

            $member = Member::where(function ($q) use ($normalizedInput) {
                if (is_numeric($normalizedInput)) {
                    $q->where('id', $normalizedInput)
                      ->orWhere('code', $normalizedInput)
                      ->orWhere('national_id', $normalizedInput)
                      ->orWhere('employee_id', $normalizedInput);
                } else {
                    $q->where('code', $normalizedInput)
                      ->orWhere('national_id', $normalizedInput)
                      ->orWhere('employee_id', $normalizedInput);
                }
            })->first();

            if (! $member) {
                $member = Member::where('name', 'like', "%{$memberInput}%")
                    ->orWhere('national_id', 'like', "%{$normalizedInput}%")
                    ->orWhere('code', 'like', "%{$normalizedInput}%")
                    ->first();
            }

            if (! $member) {
                return response()->json([
                    'status' => 'error',
                    'message' => "لم يتم العثور على أي عضو مسجل بالبيان ({$memberInput}). يرجى التحقق من الرقم القومي أو كود العضو أو الاسم.",
                ], 404);
            }

            $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
                'settlement_date' => 'required',
                'calculation_method' => 'required|string|in:latest_effective,average_months,average_years,actuarial_study_escalated,highest_historical',
                'months_count' => 'nullable|integer|min:1|max:120',
                'years_count' => 'nullable|integer|min:1|max:20',
                'cap_amount' => 'nullable|numeric|min:0',
                'min_amount' => 'nullable|numeric|min:0',
            ], [
                'settlement_date.required' => 'تاريخ التسوية مطلوب.',
                'calculation_method.required' => 'طريقة حساب الوعاء مطلوبة.',
                'calculation_method.in' => 'طريقة الحساب المختارة غير صالحة.',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => 'error',
                    'message' => $validator->errors()->first(),
                    'errors' => $validator->errors(),
                ], 422);
            }

            $validated = $validator->validated();

            $dateRaw = trim((string) $validated['settlement_date']);
            // تحويل الأرقام العربية إن وجدت في التاريخ
            $dateRaw = strtr($dateRaw, [
                '٠'=>'0', '١'=>'1', '٢'=>'2', '٣'=>'3', '٤'=>'4',
                '٥'=>'5', '٦'=>'6', '٧'=>'7', '٨'=>'8', '٩'=>'9'
            ]);

            $settlementDate = null;
            $possibleFormats = ['Y-m-d', 'm/d/Y', 'd/m/Y', 'Y/m/d', 'd-m-Y'];
            foreach ($possibleFormats as $fmt) {
                try {
                    $d = Carbon::createFromFormat($fmt, $dateRaw);
                    if ($d && $d->format($fmt) === $dateRaw) {
                        $settlementDate = $d;
                        break;
                    }
                } catch (\Throwable) {
                    continue;
                }
            }

            if (! $settlementDate) {
                try {
                    $settlementDate = Carbon::parse($dateRaw);
                } catch (\Throwable $e) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'صيغة تاريخ التسوية غير صالحة. يرجى إدخال تاريخ صحيح بصيغة YYYY-MM-DD.',
                    ], 422);
                }
            }

            // إنشاء كائن قاعدة مؤقت للمحاكاة
            $simulatedRule = new PensionableWageRule([
                'name' => 'قاعدة محاكاة افتراضية',
                'code' => 'SIMULATED_TEST',
                'calculation_method' => $validated['calculation_method'],
                'months_count' => !empty($validated['months_count']) ? (int) $validated['months_count'] : 24,
                'years_count' => !empty($validated['years_count']) ? (int) $validated['years_count'] : 2,
                'cap_amount' => !empty($validated['cap_amount']) ? (float) $validated['cap_amount'] : null,
                'min_amount' => !empty($validated['min_amount']) ? (float) $validated['min_amount'] : null,
                'effective_from' => $settlementDate->copy()->startOfYear(),
                'is_active' => true,
            ]);

            $result = $this->wageRuleService->resolvePensionableWage($member, $settlementDate, null, $simulatedRule);

            return response()->json([
                'status' => 'success',
                'member' => [
                    'id' => $member->id,
                    'name' => $member->name,
                    'membership_number' => $member->code ?: (string) $member->id,
                    'national_id' => $member->national_id,
                    'current_basic_salary' => (float) $member->basic_salary,
                ],
                'simulation' => $result,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'حدث خطأ أثناء معالجة المحاكاة: ' . $e->getMessage(),
            ], 500);
        }
    }
}
