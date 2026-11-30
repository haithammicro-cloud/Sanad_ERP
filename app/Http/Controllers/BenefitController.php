<?php

namespace App\Http\Controllers;

use App\Models\Bank;
use App\Models\BenefitType;
use App\Models\Loan;
use App\Models\Member;
use App\Services\BenefitCalculationService;
use App\Services\TafqeetService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class BenefitController extends Controller
{
    /**
     * عرض شاشة إدخال حساب الميزة التأمينية ومعالجة نتائج الحساب
     */
    public function calculate(Request $request, BenefitCalculationService $benefitCalculationService)
    {
        abort_unless(
            auth()->user()->can('benefits.view') ||
            auth()->user()->can('benefits.create') ||
            auth()->user()->hasRole('super_admin'),
            403,
            'غير مصرح لك باستعراض أو حساب المزايا التأمينية.'
        );

        // جلب قائمة الأعضاء وأنواع المزايا والبنوك للقائمة المنسدلة
        $members = Member::select('id', 'name', 'employee_id', 'national_id', 'basic_salary', 'join_date')->get();
        $benefitTypes = BenefitType::all()->keyBy('code');
        $banks = Bank::where('is_active', true)->orderBy('name')->get();

        // 1. في حالة فتح الصفحة للعرض والمراجعة الاسترشادية (GET)
        if ($request->isMethod('get')) {
            $selectedMember = $request->filled('member_id') ? Member::find($request->member_id) : null;
            $isFractionDeductionEnabled = app(\App\Services\FundConfigService::class)->isBenefitFractionDeductionEnabled(now());
            return view('benefits.calculate', compact('members', 'benefitTypes', 'banks', 'selectedMember', 'isFractionDeductionEnabled'));
        }

        // 2. التحقق من صحة المدخلات عند طلب الحساب وعرض المذكرة
        $validated = $request->validate([
            'member_id' => 'required|exists:members,id',
            'settlement_date' => 'nullable|date',
            'disbursement_date' => 'nullable|date',
            'reason' => 'nullable|string|max:255',
            'excluded_service_months' => 'nullable|integer|min:0|max:600',
            'service_exclusion_reason' => 'nullable|string|max:500',
            'loan_settlement_type' => 'nullable|string|in:without_interest,with_interest,custom_exemption,manual,none',
            'loan_exempt_months' => 'nullable|integer|min:0|max:600',
            'manual_loan_deduction' => 'nullable|numeric|min:0|max:100000000',
            'custom_deductions' => 'nullable|array',
            'custom_deductions.*.name' => 'nullable|string|max:255',
            'custom_deductions.*.amount' => 'nullable|numeric|min:0|max:100000000',
            'custom_deductions.*.notes' => 'nullable|string|max:500',
            'unpaid_secondment_contributions' => 'nullable|numeric|min:0|max:100000000',
            'secondment_deduction_type' => 'nullable|string|in:unpaid_leave,secondment,subscription_arrears,custom',
            'secondment_deduction_label' => 'nullable|string|max:255',
            'secondment_delay_interest_rate' => 'nullable|numeric|min:0|max:100',
            'secondment_delay_interest' => 'nullable|numeric|min:0|max:100000000',
            'is_mass_exit' => 'nullable|boolean',
            'historical_entry_mode' => 'nullable|boolean',
            'historical_disbursed_amount' => 'nullable|numeric|min:0|max:100000000',
            'historical_first_check_number' => 'nullable|string|max:100',
            'historical_first_disbursed_at' => 'nullable|date',
            'historical_first_bank_id' => 'nullable|exists:banks,id',
            'historical_check_number' => 'nullable|string|max:100',
            'historical_check_date' => 'nullable|date',
            'historical_bank_id' => 'nullable|exists:banks,id',
            'difference_status' => 'nullable|string|in:paid,pending',
            'retroactive_difference_amount' => 'nullable|numeric|min:0|max:100000000',
            'difference_check_number' => 'nullable|string|max:100',
            'difference_disbursed_at' => 'nullable|date',
            'difference_bank_id' => 'nullable|exists:banks,id',
        ], [
            'member_id.required' => 'يرجى اختيار العضو المراد احتساب الميزة له.',
            'member_id.exists' => 'العضو المحدد غير مسجل بقاعدة البيانات.',
            'settlement_date.date' => 'صيغة تاريخ الخروج أو الاستحقاق غير صالحة.',
            'loan_settlement_type.in' => 'نوع تسوية القرض غير صالح.',
            'secondment_delay_interest_rate.max' => 'نسبة فائدة التأخير لا يمكن أن تتجاوز 100%.',
        ]);

        $member = Member::findOrFail($validated['member_id']);
        $settlementDate = ! empty($validated['settlement_date']) ? Carbon::parse($validated['settlement_date']) : now();
        $reason = $validated['reason'] ?? 'بلوغ سن التقاعد القانوني';

        $options = [
            'excluded_service_months' => isset($validated['excluded_service_months']) && $validated['excluded_service_months'] !== '' ? (int) $validated['excluded_service_months'] : 0,
            'service_exclusion_reason' => $validated['service_exclusion_reason'] ?? null,
            'historical_entry_mode' => ! empty($validated['historical_entry_mode']),
            'historical_disbursed_amount' => isset($validated['historical_disbursed_amount']) && $validated['historical_disbursed_amount'] !== '' ? (float) $validated['historical_disbursed_amount'] : null,
            'disbursement_date' => $validated['disbursement_date'] ?? null,
            'historical_first_disbursed_at' => $validated['historical_check_date'] ?? ($validated['historical_first_disbursed_at'] ?? ($validated['disbursement_date'] ?? null)),
            'historical_first_check_number' => $validated['historical_check_number'] ?? ($validated['historical_first_check_number'] ?? null),
            'historical_first_bank_id' => $validated['historical_bank_id'] ?? ($validated['historical_first_bank_id'] ?? null),
            'loan_settlement_type' => $validated['loan_settlement_type'] ?? 'without_interest',
            'loan_exempt_months' => isset($validated['loan_exempt_months']) && $validated['loan_exempt_months'] !== '' ? (int) $validated['loan_exempt_months'] : null,
            'manual_loan_deduction' => ($validated['loan_settlement_type'] ?? '') === 'manual' || (isset($validated['manual_loan_deduction']) && (float) $validated['manual_loan_deduction'] > 0)
                ? (float) ($validated['manual_loan_deduction'] ?? 0)
                : null,
            'custom_deductions' => $validated['custom_deductions'] ?? [],
            'unpaid_secondment_contributions' => isset($validated['unpaid_secondment_contributions']) ? (float) $validated['unpaid_secondment_contributions'] : 0.0,
            'secondment_deduction_type' => $validated['secondment_deduction_type'] ?? null,
            'secondment_deduction_label' => $validated['secondment_deduction_label'] ?? null,
            'secondment_delay_interest_rate' => isset($validated['secondment_delay_interest_rate']) && $validated['secondment_delay_interest_rate'] !== '' ? (float) $validated['secondment_delay_interest_rate'] : 0.0,
            'secondment_delay_interest' => isset($validated['secondment_delay_interest']) && $validated['secondment_delay_interest'] !== '' ? (float) $validated['secondment_delay_interest'] : null,
            'is_mass_exit' => ! empty($validated['is_mass_exit']),
        ];

        try {
            $calculation = $benefitCalculationService->calculateForMember($member, $settlementDate, $reason, $options);
            $data = $calculation['data'];
            $result = $calculation['result'];
        } catch (\Throwable $e) {
            return back()->withErrors(['error' => $e->getMessage()])->withInput();
        }

        // فحص المطابقة المالي الجنائي (Reconciliation Analysis)
        $isHistorical = ! empty($validated['historical_entry_mode']);
        $histDisbursed = (float) ($validated['historical_disbursed_amount'] ?? 0);
        $diffStatus = $validated['difference_status'] ?? 'paid';
        $hasEnteredDiff = isset($validated['retroactive_difference_amount']) && $validated['retroactive_difference_amount'] !== '';
        $retroDiffAmount = $hasEnteredDiff ? (float) $validated['retroactive_difference_amount'] : null;
        $netBenefit = round((float) ($result['net_benefit'] ?? 0), 2);
        $retroEnt = $result['retroactive_entitlement'] ?? [];
        $effectiveTargetNet = ! empty($retroEnt['is_eligible'])
            ? round((float) ($retroEnt['post_amendment_net'] ?? $netBenefit), 2)
            : $netBenefit;
        $calculatedDiffDue = max(0, round((float) bcsub((string) $effectiveTargetNet, (string) $histDisbursed, 4), 2));

        $reconciliation = null;
        if ($isHistorical && $histDisbursed > 0) {
            $totalPreviouslyPaid = ($diffStatus === 'paid' && $hasEnteredDiff && $retroDiffAmount > 0)
                ? round((float) bcadd((string) $histDisbursed, (string) $retroDiffAmount, 4), 2)
                : $histDisbursed;

            $variance = round((float) bcsub((string) $effectiveTargetNet, (string) $totalPreviouslyPaid, 4), 2);

            if (abs($variance) < 0.01) {
                $reconciliation = [
                    'status' => 'matched',
                    'title' => 'مطابق تماماً للاستحقاق القانوني (لا توجد فروق)',
                    'badge' => 'مطابق تماماً 100%',
                    'alert_class' => 'alert-success border-success text-dark',
                    'badge_class' => 'bg-success text-white',
                    'icon' => 'fas fa-check-circle text-success',
                    'variance' => 0.0,
                    'total_paid' => $totalPreviouslyPaid,
                    'net_entitlement' => $effectiveTargetNet,
                    'baseline_net' => $netBenefit,
                    'historical_disbursed' => $histDisbursed,
                    'retroactive_difference' => $retroDiffAmount ?? $calculatedDiffDue,
                    'calculated_diff_due' => $calculatedDiffDue,
                    'difference_status' => $diffStatus,
                    'message' => 'إجمالي الصرف السابق للعضو مطابق تماماً بالقرش للاستحقاق اللائحي القانوني الصافي؛ لا يوجد عجز ولا زيادة، والذمة المالية مسواة بالكامل.',
                    'action_text' => 'لا توجد فروق مالية مستحقة للصرف أو للاسترداد.',
                    'tafqeet' => '',
                ];
            } elseif ($variance > 0) {
                $reconciliation = [
                    'status' => 'underpaid',
                    'title' => 'صرف بالنقص (عجز في الصرف السابق / فروق مستحقة للعضو)',
                    'badge' => 'صرف بالنقص (مستحق فروق)',
                    'alert_class' => 'alert-warning border-warning text-dark',
                    'badge_class' => 'bg-warning text-dark',
                    'icon' => 'fas fa-exclamation-triangle text-warning',
                    'variance' => $variance,
                    'total_paid' => $totalPreviouslyPaid,
                    'net_entitlement' => $effectiveTargetNet,
                    'baseline_net' => $netBenefit,
                    'historical_disbursed' => $histDisbursed,
                    'retroactive_difference' => $retroDiffAmount ?? $calculatedDiffDue,
                    'calculated_diff_due' => $calculatedDiffDue,
                    'difference_status' => $diffStatus,
                    'message' => "صُرف للعضو سابقاً إجمالي ({$totalPreviouslyPaid} ج.م) وهو أقل من استحقاقه الصافي القانوني ({$effectiveTargetNet} ج.م) بمقدار ({$variance} ج.م).",
                    'action_text' => "يستحق العضو صرف فروق أثر رجعي تعويضية بقيمة {$variance} ج.م.",
                    'tafqeet' => TafqeetService::inWords($variance),
                ];
            } else {
                $overpaidAmount = abs($variance);
                $reconciliation = [
                    'status' => 'overpaid',
                    'title' => 'صرف بالزيادة (مبالغ زائدة منصرفة بالخطأ / مديونية مستردة للصندوق)',
                    'badge' => 'صرف بالزيادة (مديونية للصندوق)',
                    'alert_class' => 'alert-danger border-danger text-dark',
                    'badge_class' => 'bg-danger text-white',
                    'icon' => 'fas fa-times-circle text-danger',
                    'variance' => $variance,
                    'overpaid_amount' => $overpaidAmount,
                    'total_paid' => $totalPreviouslyPaid,
                    'net_entitlement' => $effectiveTargetNet,
                    'baseline_net' => $netBenefit,
                    'historical_disbursed' => $histDisbursed,
                    'retroactive_difference' => $retroDiffAmount ?? $calculatedDiffDue,
                    'calculated_diff_due' => $calculatedDiffDue,
                    'difference_status' => $diffStatus,
                    'message' => "صُرف للعضو سابقاً إجمالي ({$totalPreviouslyPaid} ج.م) بزيادة قدرها ({$overpaidAmount} ج.م) عن استحقاقه الصافي القانوني ({$effectiveTargetNet} ج.م).",
                    'action_text' => "تُثبت مديونية استرداد لصالح الصندوق في ذمة العضو بقيمة {$overpaidAmount} ج.م وتُسجل كأمانات/مطالبة استرداد.",
                    'tafqeet' => TafqeetService::inWords($overpaidAmount),
                ];
            }
        }

        // عرض صفحة النتيجة مع تمرير البيانات المحسوبة
        if (view()->exists('benefits.result')) {
            return view('benefits.result', compact('member', 'data', 'result', 'settlementDate', 'reason', 'members', 'options', 'reconciliation', 'validated', 'banks'));
        }

        return view('benefits.calculate', compact('members', 'benefitTypes', 'banks', 'member', 'data', 'result', 'settlementDate', 'reason', 'options', 'reconciliation', 'validated'));
    }

    /**
     * جلب بيانات العضو وتفاصيل قروضه النشطة وتواريخ خدمته عبر AJAX
     */
    public function memberInfo(Member $member)
    {
        abort_unless(
            auth()->user()->can('benefits.view') ||
            auth()->user()->can('benefits.create') ||
            auth()->user()->hasRole('super_admin'),
            403,
            'غير مصرح لك باستعراض بيانات العضو التأمينية.'
        );

        $activeLoans = Loan::where('member_id', $member->id)
            ->where('status', 'active')
            ->with(['installments' => function ($q) {
                $q->whereIn('status', ['pending', 'delayed'])->orderBy('due_date')->orderBy('installment_number');
            }])->get();

        $allUnpaidInstallments = collect();
        foreach ($activeLoans as $l) {
            foreach ($l->installments as $inst) {
                $allUnpaidInstallments->push($inst);
            }
        }

        $totalRemainingMonths = $allUnpaidInstallments->count();
        $unpaidPrincipal = (float) $allUnpaidInstallments->sum('principal_amount');
        $totalFutureInterest = (float) $allUnpaidInstallments->sum('interest_amount');
        $delayPenalties = (float) $allUnpaidInstallments->sum('delay_penalty');

        $installmentsSummary = $allUnpaidInstallments->map(fn ($inst) => [
            'number' => $inst->installment_number,
            'principal' => (float) $inst->principal_amount,
            'interest' => (float) $inst->interest_amount,
            'penalty' => (float) $inst->delay_penalty,
            'due_date' => $inst->due_date ? Carbon::parse($inst->due_date)->format('Y-m-d') : null,
        ])->values()->all();

        $asOfDate = request('settlement_date') ? Carbon::parse(request('settlement_date')) : now();
        $preDetails = $member->activeSalaryDetailsAsOf($asOfDate, $asOfDate);
        $postLimit = $asOfDate->gt(now()) ? $asOfDate->copy() : now();
        $postDetails = $member->activeSalaryDetailsAsOf($asOfDate, $postLimit);

        $activeSalary = (float) ($preDetails['salary'] ?? 0);
        if ($activeSalary <= 0) {
            $activeSalary = (float) $member->basic_salary;
        }
        $postSalary = (float) ($postDetails['salary'] ?? 0);
        $hasRetroSalaryDiff = $postSalary > $activeSalary && $postSalary > 0;

        $unpaidLeaves = 0.0;
        $unpaidLeavesDetails = [];
        if (\Illuminate\Support\Facades\Schema::hasTable('member_unpaid_leaves')) {
            $leaveRows = \Illuminate\Support\Facades\DB::table('member_unpaid_leaves')
                ->where('member_id', $member->id)
                ->whereIn('payment_status', ['unpaid', 'partially_paid'])
                ->get([
                    'id', 'request_number', 'leave_type', 'start_date', 'end_date',
                    'months_count', 'base_amount', 'delay_penalty_amount',
                    'investment_return_amount', 'total_required_amount', 'paid_amount', 'remaining_amount',
                ]);
            $unpaidLeaves = (float) $leaveRows->sum('remaining_amount');
            $unpaidLeavesDetails = $leaveRows->all();
        }

        return response()->json([
            'id' => $member->id,
            'name' => $member->name,
            'employee_id' => $member->employee_id,
            'national_id' => $member->national_id,
            'entity' => $member->entity?->name ?? ($member->organization ?: '---'),
            'department' => $member->departmentRef?->name ?? ($member->department ?: '---'),
            'hiring_date' => $member->hiring_date ? Carbon::parse($member->hiring_date)->format('Y-m-d') : null,
            'join_date' => $member->join_date ? Carbon::parse($member->join_date)->format('Y-m-d') : null,
            'birth_date' => $member->birth_date ? Carbon::parse($member->birth_date)->format('Y-m-d') : null,
            'retirement_date' => ($member->legal_retirement_date ?? $member->retirement_date) ? Carbon::parse($member->legal_retirement_date ?? $member->retirement_date)->format('Y-m-d') : null,
            'basic_salary' => $activeSalary,
            'settlement_date' => $asOfDate->toDateString(),
            'pre_amendment_salary_details' => $preDetails,
            'post_amendment_salary_details' => $postDetails,
            'has_retroactive_salary_diff' => $hasRetroSalaryDiff,
            'is_founder' => (bool) $member->is_founder,
            'has_active_loan' => $activeLoans->count() > 0,
            'active_loans_count' => $activeLoans->count(),
            'loan_summary' => [
                'total_remaining_months' => $totalRemainingMonths,
                'unpaid_principal' => round($unpaidPrincipal, 2),
                'total_future_interest' => round($totalFutureInterest, 2),
                'delay_penalties' => round($delayPenalties, 2),
                'contractual_balance' => round($unpaidPrincipal + $totalFutureInterest + $delayPenalties, 2),
                'installments' => $installmentsSummary,
            ],
            'has_unpaid_leaves' => $unpaidLeaves > 0,
            'unpaid_leaves_amount' => round($unpaidLeaves, 2),
            'unpaid_leaves_details' => $unpaidLeavesDetails,
        ]);
    }

    /**
     * مسار موازي لضمان التوافق مع أي استدعاء قديم لدالة create
     */
    public function create(Request $request, BenefitCalculationService $benefitCalculationService)
    {
        return $this->calculate($request, $benefitCalculationService);
    }
}
