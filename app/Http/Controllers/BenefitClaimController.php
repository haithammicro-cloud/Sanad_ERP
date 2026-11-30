<?php

namespace App\Http\Controllers;

use App\FinancialPeriodService;
use App\Models\Account;
use App\Models\ActuarialStudy;
use App\Models\Bank;
use App\Models\BenefitClaim;
use App\Models\BenefitVoucher;
use App\Models\BylawVersion;
use App\Models\Check;
use App\Models\Checkbook;
use App\Models\JournalEntry;
use App\Models\JournalEntryLine;
use App\Models\Loan;
use App\Models\Member;
use App\Models\MemberSalary;
use App\Models\MemberUnpaidLeave;
use App\Models\MonthlySubscription;
use App\Models\PaymentMethod;
use App\Models\SalaryUpdate;
use App\Models\Voucher;
use App\Services\AccountingService;
use App\Services\BenefitCalculationService;
use App\Services\CheckDisbursementService;
use App\Services\FundConfigService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class BenefitClaimController extends Controller
{
    public function index(): View
    {
        abort_unless(auth()->user()->can('benefits.view') || auth()->user()->hasRole('super_admin'), 403, 'غير مصرح لك باستعراض مطالبات المزايا.');

        $claims = BenefitClaim::with(['member', 'checks', 'voucher'])->latest()->paginate(15);

        return view('benefits.claims.index', compact('claims'));
    }

    public function create()
    {
        abort_unless(auth()->user()->can('benefits.create') || auth()->user()->hasRole('super_admin'), 403, 'غير مصرح لك بإنشاء مطالبة ميزة تأمينية.');

        $selectedMember = null;
        if (request()->filled('member_id')) {
            $selectedMember = Member::find(request('member_id'));
        }

        $benefitTypes = \App\Models\BenefitType::where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('effective_to')
                    ->orWhere('effective_to', '>=', now()->toDateString());
            })
            ->orderBy('id')
            ->get();

        $banks = Bank::where('is_active', true)->orderBy('name')->get();
        $isFractionDeductionEnabled = app(FundConfigService::class)->isBenefitFractionDeductionEnabled(now());

        return view('benefits.claims.create', compact('benefitTypes', 'banks', 'isFractionDeductionEnabled', 'selectedMember'));
    }

    /**
     * معاينة وتدقيق حسابات الميزة التأمينية قبل الإنشاء والاعتماد النهائي (AJAX Preview)
     */
    public function preview(Request $request, BenefitCalculationService $calculationService): JsonResponse
    {
        abort_unless(
            auth()->user()->can('benefits.create') ||
            auth()->user()->can('benefits.view') ||
            auth()->user()->hasRole('super_admin'),
            403,
            'غير مصرح لك بحساب أو معاينة المزايا.'
        );

        $validated = $request->validate([
            'member_id' => 'required|exists:members,id',
            'reason' => 'required|string|max:255',
            'settlement_date' => 'required|date',
            'disbursement_date' => 'nullable|date',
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
            'historical_disbursed_amount' => 'nullable|numeric|min:0',
            'historical_check_date' => 'nullable|date',
            'historical_disbursed_at' => 'nullable|date',
            'historical_first_disbursed_at' => 'nullable|date',
            'historical_check_number' => 'nullable|string|max:100',
            'historical_first_check_number' => 'nullable|string|max:100',
            'difference_status' => 'nullable|string|in:paid,pending',
            'retroactive_difference_amount' => 'nullable|numeric|min:0',
            'difference_amount' => 'nullable|numeric|min:0',
        ]);

        $member = Member::with(['entity', 'departmentRef'])->findOrFail($validated['member_id']);
        $settlementDate = Carbon::parse($validated['settlement_date']);

        // فحص وجود مطالبة سابقة
        $existingClaim = BenefitClaim::where('member_id', $validated['member_id'])
            ->whereIn('status', ['submitted', 'approved', 'paid'])
            ->first();

        // استرجاع الدراسة الاكتوارية السارية
        $exactStudy = app(FundConfigService::class)->actuarialStudyAsOf($settlementDate);
        $actuarialStudy = $exactStudy ?? ActuarialStudy::where('is_active', true)
            ->where(function ($q) {
                $q->where('status', 'published')->orWhereNull('status');
            })
            ->whereDate('effective_from', '<=', $settlementDate->toDateString())
            ->orderByDesc('effective_from')
            ->first();

        $statutoryInterestRate = (float) ($actuarialStudy?->secondment_delay_interest_rate ?? fund_rule('secondment_delay_interest_rate', '12.5'));
        $resolvedSecondmentRate = $request->filled('secondment_delay_interest_rate')
            ? min((float) $validated['secondment_delay_interest_rate'], $statutoryInterestRate)
            : ($request->filled('secondment_delay_interest') ? $statutoryInterestRate : 0.0);

        $isHistorical = $request->boolean('historical_entry_mode');
        $rawHistDate = $validated['historical_check_date']
            ?? ($validated['historical_disbursed_at']
            ?? ($validated['historical_first_disbursed_at'] ?? null));
        $histDisbursed = $isHistorical ? round((float) ($validated['historical_disbursed_amount'] ?? 0), 2) : 0.0;
        $histCheckNumber = $validated['historical_check_number']
            ?? ($validated['historical_first_check_number'] ?? null);

        $options = [
            'loan_settlement_type' => $validated['loan_settlement_type'] ?? 'without_interest',
            'loan_exempt_months' => isset($validated['loan_exempt_months']) && $validated['loan_exempt_months'] !== '' ? (int) $validated['loan_exempt_months'] : null,
            'manual_loan_deduction' => isset($validated['manual_loan_deduction']) && $validated['manual_loan_deduction'] !== '' ? (float) $validated['manual_loan_deduction'] : null,
            'custom_deductions' => $request->input('custom_deductions', []),
            'unpaid_secondment_contributions' => isset($validated['unpaid_secondment_contributions']) ? (float) $validated['unpaid_secondment_contributions'] : 0.0,
            'secondment_deduction_type' => $validated['secondment_deduction_type'] ?? null,
            'secondment_deduction_label' => $validated['secondment_deduction_label'] ?? null,
            'secondment_delay_interest_rate' => $resolvedSecondmentRate,
            'excluded_service_months' => isset($validated['excluded_service_months']) && $validated['excluded_service_months'] !== '' ? (int) $validated['excluded_service_months'] : 0,
            'service_exclusion_reason' => $validated['service_exclusion_reason'] ?? null,
            'is_mass_exit' => ! empty($validated['is_mass_exit']),
            'disbursement_date' => $validated['disbursement_date'] ?? null,
            'study' => $actuarialStudy,
        ];

        if ($isHistorical) {
            $options['historical_entry_mode'] = true;
            $options['historical_first_disbursed_at'] = ! empty($rawHistDate)
                ? Carbon::parse($rawHistDate)->toDateString()
                : $settlementDate->toDateString();
            $options['historical_disbursed_amount'] = $histDisbursed > 0 ? $histDisbursed : null;
            $options['historical_first_check_number'] = $histCheckNumber;
        }

        try {
            $calculation = $calculationService->calculateForMember($member, $settlementDate, $validated['reason'], $options);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'تعذر حساب الميزة: ' . $e->getMessage(),
            ], 422);
        }

        $calcData = $calculation['data'] ?? [];
        $calcResult = $calculation['result'] ?? [];

        $bylawVersion = app(FundConfigService::class)->versionAsOf($settlementDate);

        // تفاصيل الخصومات المخصصة
        $customDeds = [];
        $customDedsTotal = 0.0;
        foreach ($request->input('custom_deductions', []) as $cd) {
            if (!empty($cd['name']) && !empty($cd['amount']) && (float)$cd['amount'] > 0) {
                $amt = round((float)$cd['amount'], 2);
                $customDeds[] = [
                    'name' => $cd['name'],
                    'amount' => $amt,
                    'notes' => $cd['notes'] ?? '',
                ];
                $customDedsTotal += $amt;
            }
        }

        $grossBenefit = round((float)($calcResult['final_benefit'] ?? ($calcResult['base_benefit'] ?? ($calcResult['gross_benefit'] ?? 0))), 2);
        $loanDeduction = round((float)($calcResult['loan_deductions'] ?? ($calcResult['loan_settlement']['deducted_amount'] ?? ($validated['manual_loan_deduction'] ?? 0))), 2);
        $secondmentDeduction = round((float)($calcResult['secondment_deductions'] ?? 0), 2);
        $totalDeductions = round((float)($calcResult['total_deductions'] ?? ($loanDeduction + $secondmentDeduction + $customDedsTotal)), 2);
        $netBenefit = round((float)($calcResult['net_benefit'] ?? max(0, $grossBenefit - $totalDeductions)), 2);

        // تفاصيل الإدخال التاريخي والمطابقة المالية
        $diffStatus = $request->input('difference_status', 'paid');
        $rawDiffAmount = $request->filled('retroactive_difference_amount')
            ? $request->input('retroactive_difference_amount')
            : $request->input('difference_amount');
        $hasEnteredDiff = $rawDiffAmount !== null && $rawDiffAmount !== '' && is_numeric($rawDiffAmount);
        $retroDiffAmount = $hasEnteredDiff ? round((float) $rawDiffAmount, 2) : null;

        $retroEnt = $calcResult['retroactive_entitlement'] ?? [];
        $effectiveTargetNet = ! empty($retroEnt['is_eligible'])
            ? round((float) ($retroEnt['post_amendment_net'] ?? $netBenefit), 2)
            : $netBenefit;

        // الفروق المحسوبة آلياً
        $calculatedDiffDue = max(0, round((float) bcsub((string) $effectiveTargetNet, (string) $histDisbursed, 4), 2));
        $diffDue = $hasEnteredDiff ? $retroDiffAmount : $calculatedDiffDue;

        // فحص المطابقة المالي الجنائي (Reconciliation Analysis)
        $fundConfig = app(FundConfigService::class);
        $isFractionDeductionEnabled = $fundConfig->isBenefitFractionDeductionEnabled($settlementDate);
        $targetDisbursedNet = ($isHistorical && $diffDue !== null && $diffDue > 0) ? $diffDue : $netBenefit;
        $split = BenefitCalculationService::splitWholeAndFraction($targetDisbursedNet);
        $fractionAmount = $isFractionDeductionEnabled ? $split['fraction'] : 0.00;
        $finalCheckAmount = $isFractionDeductionEnabled ? $split['disbursed'] : $targetDisbursedNet;

        $reconciliation = null;
        if ($isHistorical && $histDisbursed > 0) {
            $totalPreviouslyPaid = ($diffStatus === 'paid' && $retroDiffAmount !== null && $retroDiffAmount > 0)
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
                    'message' => "صُرف للعضو سابقاً إجمالي ({$totalPreviouslyPaid} ج.م) وهو أقل من استحقاقه الصافي القانوني ({$effectiveTargetNet} ج.م) بمقدار ({$variance} ج.م).",
                    'action_text' => "يستحق العضو صرف فروق أثر رجعي تعويضية بقيمة {$variance} ج.م.",
                    'tafqeet' => \App\Services\TafqeetService::inWords($variance),
                ];
            } else {
                $overpaidAmount = abs($variance);
                $reconciliation = [
                    'status' => 'overpaid',
                    'title' => 'صرف بالزيادة (مبلغ زائد عن الاستحقاق / مديونية مستردة لصالح الصندوق)',
                    'badge' => 'صرف بالزيادة (مديونية استرداد)',
                    'alert_class' => 'alert-danger border-danger text-dark',
                    'badge_class' => 'bg-danger text-white',
                    'icon' => 'fas fa-times-circle text-danger',
                    'variance' => $overpaidAmount,
                    'total_paid' => $totalPreviouslyPaid,
                    'net_entitlement' => $effectiveTargetNet,
                    'message' => "صُرف للعضو سابقاً إجمالي ({$totalPreviouslyPaid} ج.م) وهو أكبر من استحقاقه الصافي القانوني ({$effectiveTargetNet} ج.م) بمقدار ({$overpaidAmount} ج.م).",
                    'action_text' => "يمثل هذا المبلغ زيادة غير مستحقة ومديونية واجبة الاسترداد لصالح الصندوق بقيمة {$overpaidAmount} ج.م.",
                    'tafqeet' => \App\Services\TafqeetService::inWords($overpaidAmount),
                ];
            }
        }

        $baseBenefit = round((float)($calcResult['base_benefit'] ?? ($calcResult['gross_benefit'] ?? 0)), 2);
        $exitAge = (int)($calcData['exit_age'] ?? ($calcResult['exit_age'] ?? 0));
        if (isset($calcResult['exit_age_percentage']) && is_numeric($calcResult['exit_age_percentage'])) {
            $rawAgePct = (float) $calcResult['exit_age_percentage'];
            $exitAgePercentage = $rawAgePct <= 1.0 ? round((float) bcmul((string) $rawAgePct, '100', 4), 1) : round($rawAgePct, 1);
        } elseif ($baseBenefit > 0 && $grossBenefit < $baseBenefit) {
            $exitAgePercentage = round(($grossBenefit / $baseBenefit) * 100, 1);
        } else {
            $exitAgePercentage = 100.0;
        }
        $hasExitAgeReduction = ($baseBenefit > $grossBenefit + 0.05);
        $reductionPercentage = $hasExitAgeReduction ? round(100.0 - $exitAgePercentage, 1) : 0.0;

        $fraApprovalDate = !empty($actuarialStudy?->approved_at)
            ? Carbon::parse($actuarialStudy->approved_at)->format('Y/m/d')
            : (!empty($salaryDetails['approval_date'])
                ? Carbon::parse($salaryDetails['approval_date'])->format('Y/m/d')
                : (!empty($bylawVersion?->approval_date)
                    ? Carbon::parse($bylawVersion->approval_date)->format('Y/m/d')
                    : (!empty($bylawVersion?->created_at)
                        ? Carbon::parse($bylawVersion->created_at)->format('Y/m/d')
                        : '1994/06/01')));

        $legalRef = $actuarialStudy?->legal_reference
            ?: (!empty($salaryDetails['decision_number'])
                ? 'قرار الرقابة المالية رقم ' . $salaryDetails['decision_number']
                : ($bylawVersion ? ('إصدار رقم ' . $bylawVersion->version_no . ' (' . ($bylawVersion->decree_number ?: 'قرار 548') . ')') : 'قرار 548 لسنة 1994'));

        $paidClaim = BenefitClaim::where('member_id', $validated['member_id'])
            ->where('status', 'paid')
            ->latest('id')
            ->first();

        return response()->json([
            'success' => true,
            'has_existing_claim' => (bool)$existingClaim,
            'existing_claim_status' => $existingClaim?->status,
            'existing_claim_id' => $existingClaim?->id,
            'has_paid_claim' => (bool)$paidClaim,
            'paid_claim_number' => $paidClaim ? ('CLM-' . $paidClaim->id) : null,
            'paid_claim_amount' => $paidClaim ? (float)($paidClaim->snapshot['fraction_settlement']['actual_disbursed_amount'] ?? $paidClaim->calculated_amount) : null,
            'member' => [
                'id' => $member->id,
                'name' => $member->name,
                'code' => $member->code ?? $member->id,
                'national_id' => $member->national_id,
                'entity' => $member->entity?->name ?? ($member->organization ?: '---'),
                'department' => $member->departmentRef?->name ?? ($member->department ?: '---'),
                'hiring_date' => $member->hiring_date ? Carbon::parse($member->hiring_date)->format('Y-m-d') : '---',
                'join_date' => $member->join_date ? Carbon::parse($member->join_date)->format('Y-m-d') : '---',
                'retirement_date' => $member->retirement_date ? Carbon::parse($member->retirement_date)->format('Y-m-d') : '---',
                'settlement_date' => $settlementDate->format('Y-m-d'),
                'reason' => $validated['reason'],
            ],
            'calculation' => [
                'basic_salary' => round((float)($calcData['basic_salary'] ?? 0), 2),
                'salary_date' => $calcResult['salary_reference_date'] ?? ($calcData['salary_date'] ?? null),
                'salary_source' => $calcResult['salary_source'] ?? ($calcData['salary_notes'] ?? null),
                'actual_duration_text' => $calcResult['detailed_breakdown']['actual_duration_text'] ?? '',
                'actual_months' => $calcResult['actual_months'] ?? ($calcData['actual_months'] ?? 0),
                'actual_years' => $calcResult['actual_years'] ?? ($calcData['actual_years'] ?? 0),
                'actual_factor' => $calcResult['actual_service_factor'] ?? 1.5,
                'actual_service_benefit' => round((float)($calcResult['actual_service_benefit'] ?? 0), 2),
                'previous_duration_text' => $calcResult['detailed_breakdown']['previous_duration_text'] ?? '',
                'previous_months' => $calcResult['previous_months'] ?? ($calcData['previous_months'] ?? 0),
                'previous_years' => $calcResult['previous_years'] ?? ($calcData['previous_years'] ?? 0),
                'previous_factor' => $calcResult['previous_service_factor'] ?? 0.2,
                'past_service_benefit' => round((float)($calcResult['past_service_benefit'] ?? 0), 2),
                'case_title' => $calcResult['case_title'] ?? '',
                'breakdown_text' => $calcResult['breakdown_text'] ?? '',
                'legal_text' => $calcResult['legal_text'] ?? '',
                'rule_applied' => $calcResult['rule_applied'] ?? '',
                'calculation_details' => $calcResult['calculation_details'] ?? null,
                'service_years' => $calcData['actual_years'] ?? 0,
                'service_months' => $calcData['actual_months'] ?? 0,
                'service_days' => $calcData['service_days'] ?? 0,
                'total_months' => ($calcData['actual_months'] ?? 0) + ($calcData['previous_months'] ?? 0),
                'multiplier' => round((float)($calcResult['multiplier'] ?? (($calcResult['actual_months'] ?? 0) * 1.5 / 12)), 2),
                'bylaw_version_name' => $bylawVersion ? ('إصدار رقم ' . $bylawVersion->version_no . ' (' . ($bylawVersion->decree_number ?: 'قرار 548') . ')') : 'اللائحة القياسية',
                'gross_benefit' => $grossBenefit,
                'base_benefit' => $baseBenefit,
                'exit_age' => $exitAge,
                'exit_age_percentage' => $exitAgePercentage,
                'has_exit_age_reduction' => $hasExitAgeReduction,
                'reduction_percentage' => $reductionPercentage,
                'loan_deduction' => $loanDeduction,
                'secondment_deduction' => $secondmentDeduction,
                'secondment_deduction_label' => $calcResult['secondment_deduction_label'] ?? 'صافي متأخرات الإجازة / الإعارة',
                'custom_deductions' => $customDeds,
                'custom_deductions_total' => $customDedsTotal,
                'total_deductions' => $totalDeductions,
                'net_benefit' => $netBenefit,
                'tafqeet' => \App\Services\TafqeetService::inWords($netBenefit),
                'is_fraction_deduction_enabled' => $isFractionDeductionEnabled,
                'fraction_deduction_amount' => $fractionAmount,
                'final_check_amount' => $finalCheckAmount,
                'final_check_tafqeet' => \App\Services\TafqeetService::inWords($finalCheckAmount),
                'actuarial_study' => [
                    'name' => $actuarialStudy?->study_name ?? 'دراسة اللائحة',
                    'number' => $actuarialStudy?->study_number ?? 14,
                    'effective_from' => $actuarialStudy?->effective_from ? Carbon::parse($actuarialStudy->effective_from)->format('Y/m/d') : '---',
                    'approved_at' => $fraApprovalDate,
                    'legal_reference' => $legalRef,
                ],
                'retroactive_entitlement' => $calcResult['retroactive_entitlement'] ?? ['is_eligible' => false, 'difference_due' => 0.0],
                'is_historical' => $isHistorical,
                'historical_disbursed' => $histDisbursed,
                'diff_status' => $diffStatus,
                'diff_due' => $diffDue,
                'diff_tafqeet' => $diffDue > 0 ? \App\Services\TafqeetService::inWords($diffDue) : '',
                'reconciliation' => $reconciliation,
            ],
            // حقول إضافية مباشرة على المستوى الأعلى للتوافق مع واجهات الجافاسكريبت
            'bylaw_version' => $bylawVersion ? ('إصدار رقم ' . $bylawVersion->version_no . ' (' . ($bylawVersion->decree_number ?: 'قرار 548') . ')') : 'اللائحة القياسية',
            'study_name' => $actuarialStudy?->study_name ?? 'دراسة اللائحة',
            'study_effective_from' => $actuarialStudy?->effective_from ? Carbon::parse($actuarialStudy->effective_from)->format('Y/m/d') : '---',
            'fra_approval_date' => $fraApprovalDate,
            'legal_reference' => $legalRef,
            'basic_salary' => round((float)($calcData['basic_salary'] ?? 0), 2),
            'salary_rule_label' => $calcResult['salary_source'] ?? ($calcData['salary_notes'] ?? 'الأجر الوظيفي الساري'),
            'salary_rule_as_of' => $calcResult['salary_reference_date'] ?? ($calcData['salary_date'] ?? null),
            'actual_service_duration_text' => $calcResult['detailed_breakdown']['actual_duration_text'] ?? '',
            'actual_benefit_amount' => round((float)($calcResult['actual_service_benefit'] ?? 0), 2),
            'previous_service_duration_text' => $calcResult['detailed_breakdown']['previous_duration_text'] ?? '',
            'previous_benefit_amount' => round((float)($calcResult['past_service_benefit'] ?? 0), 2),
            'has_previous_service' => (bool)(($calcData['previous_months'] ?? 0) > 0),
            'base_benefit' => $baseBenefit,
            'exit_age' => $exitAge,
            'exit_age_percentage' => $exitAgePercentage,
            'has_exit_age_reduction' => $hasExitAgeReduction,
            'reduction_percentage' => $reductionPercentage,
            'case_title' => $calcResult['case_title'] ?? '',
            'breakdown_text' => $calcResult['breakdown_text'] ?? '',
            'legal_text' => $calcResult['legal_text'] ?? '',
            'rule_applied' => $calcResult['rule_applied'] ?? '',
            'calculation_details' => $calcResult['calculation_details'] ?? null,
            'gross_benefit' => $grossBenefit,
            'total_deductions' => $totalDeductions,
            'net_benefit' => $netBenefit,
            'tafqeet' => \App\Services\TafqeetService::inWords($netBenefit),
            'final_check_amount' => $finalCheckAmount,
            'final_check_tafqeet' => \App\Services\TafqeetService::inWords($finalCheckAmount),
        ]);
    }

    /**
     * تفقيط مالي مباشر لأي مبلغ بالجنيه والقرش عبر AJAX
     */
    public function tafqeet(Request $request): JsonResponse
    {
        $amount = (float) $request->input('amount', 0);

        return response()->json([
            'amount' => $amount,
            'tafqeet' => \App\Services\TafqeetService::inWords($amount),
        ]);
    }

    public function store(Request $request, BenefitCalculationService $calculationService): RedirectResponse
    {
        abort_unless(auth()->user()->can('benefits.create') || auth()->user()->hasRole('super_admin'), 403, 'غير مصرح لك بإنشاء مطالبة ميزة تأمينية.');

        $validated = $request->validate([
            'member_id' => 'required|exists:members,id',
            'reason' => 'required|string|max:255',
            'settlement_date' => 'required|date',
            'disbursement_date' => 'nullable|date',
            'excluded_service_months' => 'nullable|integer|min:0|max:600',
            'service_exclusion_reason' => 'nullable|string|max:500',
            'documents' => 'nullable|array',
            'documents.*' => 'file|mimes:pdf,jpg,jpeg,png,doc,docx|max:10240',
            'review_notes' => 'nullable|string|max:2000',
            'loan_settlement_type' => 'nullable|string|in:without_interest,with_interest,custom_exemption,manual,none',
            'loan_exempt_months' => 'nullable|integer|min:0|max:600',
            'manual_loan_deduction' => 'nullable|numeric|min:0|max:100000000',
            'custom_deductions' => 'nullable|array',
            'custom_deductions.*.name' => 'required_with:custom_deductions|string|max:255',
            'custom_deductions.*.amount' => 'required_with:custom_deductions|numeric|min:0.01|max:100000000',
            'custom_deductions.*.notes' => 'nullable|string|max:500',
            'unpaid_secondment_contributions' => 'nullable|numeric|min:0|max:100000000',
            'secondment_deduction_type' => 'nullable|string|in:unpaid_leave,secondment,subscription_arrears,custom',
            'secondment_deduction_label' => 'nullable|string|max:255',
            'secondment_delay_interest_rate' => 'nullable|numeric|min:0|max:100',
            'secondment_delay_interest' => 'nullable|numeric|min:0|max:100000000',
            'is_mass_exit' => 'nullable|boolean',
            'create_retroactive_adjustment_claim' => 'nullable|boolean',
        ]);

        $member = Member::findOrFail($validated['member_id']);
        $settlementDate = Carbon::parse($validated['settlement_date']);

        // منع تكرار مطالبات المزايا لنفس العضو (منع الازدواج المالي وازدواج المزايا)
        $existingClaim = BenefitClaim::where('member_id', $validated['member_id'])
            ->where('claim_type', 'original')
            ->whereIn('status', ['submitted', 'approved', 'paid'])
            ->first();

        if ($existingClaim) {
            $statusText = match ($existingClaim->status) {
                'submitted' => 'قيد المراجعة والاعتماد (مطالبة رقم #' . $existingClaim->id . ')',
                'approved' => 'معتمدة وبانتظار إصدار أمر الصرف والشيكات (مطالبة رقم #' . $existingClaim->id . ')',
                'paid' => 'تم صرفها وتسويتها بالفعل مسبقاً (مطالبة رقم #' . $existingClaim->id . ')',
                default => $existingClaim->status,
            };

            return back()->withInput()->withErrors([
                'member_id' => "لا يمكن إنشاء مطالبة جديدة للعضو [{$member->name}]؛ توجد مطالبة سابقة مسجلة بحالة [{$statusText}]. يُحظر تكرار مطالبات الصرف لنفس العضو منعاً للازدواج المالي.",
            ]);
        }

        // BC-02: استرجاع الدراسة الاكتوارية السارية واعتماد المعدلات النظامية حصراً
        $studyResolution = app(FundConfigService::class)->actuarialStudyResolutionAsOf($settlementDate);
        $actuarialStudy = $studyResolution['study'] ?? null;
        $studyBasis = $studyResolution['basis'] ?? 'exact';
        $actuarialStudyId = $actuarialStudy?->id;
        $statutoryInterestRate = (float) ($actuarialStudy?->secondment_delay_interest_rate ?? fund_rule('secondment_delay_interest_rate', '12.5'));
        $resolvedSecondmentRate = $request->filled('secondment_delay_interest_rate')
            ? min((float) $validated['secondment_delay_interest_rate'], $statutoryInterestRate)
            : ($request->filled('secondment_delay_interest') ? $statutoryInterestRate : 0.0);

        $options = [
            'loan_settlement_type' => $validated['loan_settlement_type'] ?? 'without_interest',
            'loan_exempt_months' => isset($validated['loan_exempt_months']) && $validated['loan_exempt_months'] !== '' ? (int) $validated['loan_exempt_months'] : null,
            'manual_loan_deduction' => isset($validated['manual_loan_deduction']) && $validated['manual_loan_deduction'] !== '' ? (float) $validated['manual_loan_deduction'] : null,
            'custom_deductions' => $request->input('custom_deductions', []),
            'unpaid_secondment_contributions' => isset($validated['unpaid_secondment_contributions']) ? (float) $validated['unpaid_secondment_contributions'] : 0.0,
            'secondment_deduction_type' => $validated['secondment_deduction_type'] ?? null,
            'secondment_deduction_label' => $validated['secondment_deduction_label'] ?? null,
            'secondment_delay_interest_rate' => $resolvedSecondmentRate,
            'excluded_service_months' => isset($validated['excluded_service_months']) && $validated['excluded_service_months'] !== '' ? (int) $validated['excluded_service_months'] : 0,
            'service_exclusion_reason' => $validated['service_exclusion_reason'] ?? null,
            'is_mass_exit' => ! empty($validated['is_mass_exit']),
            'disbursement_date' => $validated['disbursement_date'] ?? null,
            'study' => $actuarialStudy,
        ];

        $calculation = $calculationService->calculateForMember($member, $settlementDate, $validated['reason'], $options);

        // ربط وتجميد إصدار اللائحة والدراسة الاكتوارية السارية في تاريخ التسوية (T-11)
        $bylawVersion = app(FundConfigService::class)->versionAsOf($settlementDate);
        $bylawVersionId = $bylawVersion?->id;
        $ruleVersion = $bylawVersion ? ('benefit_rules_2026_v'.$bylawVersion->version_no) : 'benefit_rules_2026_v1';
        $exitAgeTableVersion = 'v1_standard';

        $documents = collect($request->file('documents', []))
            ->map(fn ($document): string => $document->store('benefit-claims', 'public'))
            ->values()
            ->all();

        // [معالجة الإدخال التاريخي المركب - صرف أولي + تسوية فروق أثر رجعي]
        if ($request->boolean('historical_entry_mode')) {
            $histValidated = $request->validate([
                'historical_disbursed_amount' => 'required|numeric|min:0.01',
                'historical_check_number' => 'nullable|string|max:100',
                'historical_first_check_number' => 'nullable|string|max:100',
                'historical_check_date' => 'nullable|date',
                'historical_disbursed_at' => 'nullable|date',
                'historical_first_disbursed_at' => 'nullable|date',
                'historical_bank_id' => 'nullable|exists:banks,id',
                'historical_first_bank_id' => 'nullable|exists:banks,id',
                'difference_status' => 'required|in:paid,pending',
                'retroactive_difference_amount' => 'nullable|numeric|min:0',
                'difference_amount' => 'nullable|numeric|min:0',
                'difference_check_number' => 'nullable|string|max:100',
                'difference_check_date' => 'nullable|date',
                'difference_disbursed_at' => 'nullable|date',
                'difference_bank_id' => 'nullable|exists:banks,id',
            ]);

            $rawHistDate = $histValidated['historical_check_date']
                ?? ($histValidated['historical_disbursed_at']
                ?? ($histValidated['historical_first_disbursed_at'] ?? null));
            $histDate = ! empty($rawHistDate) ? Carbon::parse($rawHistDate) : $settlementDate;
            $histCheckNumber = $histValidated['historical_check_number']
                ?? ($histValidated['historical_first_check_number'] ?? null);
            $histBankId = $histValidated['historical_bank_id']
                ?? ($histValidated['historical_first_bank_id'] ?? null);
            $diffBankId = $histValidated['difference_bank_id'] ?? $histBankId;
            $histDisbursed = round((float) $histValidated['historical_disbursed_amount'], 2);

            if (! empty($histCheckNumber)) {
                $checkTargetBankId = $histBankId ?? (Bank::first()?->id ?? 1);
                if (Check::where('bank_id', $checkTargetBankId)->where('check_number', $histCheckNumber)->exists()) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'historical_check_number' => 'رقم الشيك مسجل مسبقاً على هذا البنك ولا يمكن تكراره.',
                        'historical_first_check_number' => 'رقم الشيك مسجل مسبقاً على هذا البنك ولا يمكن تكراره.',
                    ]);
                }
            }

            // 1. إعادة حساب الاستحقاق الأصلي وقت الصرف الأول بدقة وفق الأجر المعتمد حينها (Decision 15 of 2026)
            $baselineOptions = array_merge($options, [
                'historical_entry_mode' => true,
                'historical_first_disbursed_at' => $histDate->toDateString(),
                'historical_disbursed_amount' => $histDisbursed,
                'historical_first_check_number' => $histCheckNumber,
                'apply_retroactive_amendments' => false,
                'excluded_service_months' => isset($validated['excluded_service_months']) ? (int) $validated['excluded_service_months'] : 0,
                'service_exclusion_reason' => $validated['service_exclusion_reason'] ?? null,
            ]);
            $baselineCalculation = $calculationService->calculateForMember($member, $settlementDate, $validated['reason'], $baselineOptions);
            $baselineCalculation['data']['historical_first_disbursed_at'] = $histDate->toDateString();
            $baselineCalculation['data']['historical_check_date'] = $histDate->toDateString();
            $baselineCalculation['data']['historical_bank_id'] = $histBankId;

            // 2. حساب الاستحقاق الجديد بعد قرارات الرقابة المالية المعدلة بأثر رجعي (Decision 691 of 2026)
            $retroOptions = array_merge($options, [
                'apply_retroactive_amendments' => true,
                'excluded_service_months' => isset($validated['excluded_service_months']) ? (int) $validated['excluded_service_months'] : 0,
                'service_exclusion_reason' => $validated['service_exclusion_reason'] ?? null,
            ]);
            $retroCalculation = $calculationService->calculateForMember($member, $settlementDate, $validated['reason'], $retroOptions);

            $newEntitlement = round((float) ($retroCalculation['result']['net_benefit'] ?? $retroCalculation['result']['final_benefit'] ?? 0), 2);
            $origBaselineNet = round((float) ($baselineCalculation['result']['net_benefit'] ?? $baselineCalculation['result']['final_benefit'] ?? 0), 2);

            $rawDiffAmount = $histValidated['retroactive_difference_amount']
                ?? ($histValidated['difference_amount'] ?? null);
            $diffAmount = ($rawDiffAmount !== null && $rawDiffAmount !== '')
                ? round((float) $rawDiffAmount, 2)
                : max(0.0, round((float) bcsub((string) $newEntitlement, (string) $histDisbursed, 4), 2));

            return DB::transaction(function () use (
                $member, $baselineCalculation, $retroCalculation, $validated, $histValidated, $settlementDate, $ruleVersion,
                $bylawVersionId, $actuarialStudyId, $exitAgeTableVersion, $documents, $histDisbursed, $diffAmount, $newEntitlement, $origBaselineNet,
                $histDate, $histCheckNumber, $histBankId, $diffBankId
            ) {
                $resolveHistCheckbook = static function (?Bank $targetBank): ?Checkbook {
                    if (! $targetBank) {
                        return null;
                    }
                    $existing = Checkbook::where('bank_id', $targetBank->id)
                        ->where('book_number', 'like', 'HIST-DEFAULT%')
                        ->first();
                    if ($existing) {
                        return $existing;
                    }
                    $histBookNumber = Checkbook::where('book_number', 'HIST-DEFAULT')->exists()
                        ? 'HIST-DEFAULT-' . $targetBank->id
                        : 'HIST-DEFAULT';

                    return Checkbook::firstOrCreate(
                        ['book_number' => $histBookNumber],
                        [
                            'bank_id' => $targetBank->id,
                            'bank_name' => $targetBank->name,
                            'start_check_number' => '1',
                            'end_check_number' => '999999',
                            'total_checks' => 999999,
                            'status' => 'active',
                        ]
                    );
                };

                // 1. إنشاء المطالبة الأصلية بحالة مسددة (لأنها صُرفت تاريخياً)
                $originalClaim = BenefitClaim::create([
                    'member_id' => $member->id,
                    'case_type' => $baselineCalculation['case_type'],
                    'reason' => $validated['reason'],
                    'settlement_date' => $settlementDate,
                    'status' => 'paid',
                    'claim_type' => 'original',
                    'created_by' => auth()->id(),
                    'approved_by' => auth()->id(),
                    'approved_at' => $histDate,
                    'calculated_amount' => $histDisbursed,
                    'original_disbursed_amount' => $histDisbursed,
                    'retroactive_difference_amount' => $diffAmount,
                    'historical_entry_mode' => true,
                    'rule_version' => $ruleVersion,
                    'bylaw_version_id' => $bylawVersionId,
                    'actuarial_study_id' => $actuarialStudyId,
                    'exit_age_table_version' => $exitAgeTableVersion,
                    'calculation_snapshot' => $baselineCalculation,
                    'documents' => $documents,
                    'review_notes' => $validated['review_notes'] ?? 'إدخال تاريخي مركب (صرف أولي وقت الخروج)',
                    'snapshot' => [
                        'rule_version' => $ruleVersion,
                        'bylaw_version_id' => $bylawVersionId,
                        'actuarial_study_id' => $actuarialStudyId,
                        'historical_disbursed' => $histDisbursed,
                        'new_entitlement' => $newEntitlement,
                        'original_baseline_net' => $origBaselineNet,
                        'difference_amount' => $diffAmount,
                        'retroactive_entitlement' => $baselineCalculation['result']['retroactive_entitlement'] ?? [],
                        'reconciliation' => [
                            'status' => $newEntitlement > $histDisbursed ? 'underpaid' : (abs($newEntitlement - $histDisbursed) < 0.01 ? 'matched' : 'overpaid'),
                            'historical_disbursed' => $histDisbursed,
                            'baseline_net' => $origBaselineNet,
                            'initial_baseline_net' => $origBaselineNet,
                            'initial_variance' => round((float) bcsub((string) $origBaselineNet, (string) $histDisbursed, 4), 2),
                            'new_entitlement' => $newEntitlement,
                            'difference_amount' => $diffAmount,
                            'total_paid' => ($histValidated['difference_status'] === 'paid' ? round((float) bcadd((string) $histDisbursed, (string) $diffAmount, 4), 2) : $histDisbursed),
                        ],
                        'member' => [
                            'id' => $member->id,
                            'name' => $member->name,
                            'national_id' => $member->national_id,
                        ],
                        'reason' => $validated['reason'],
                        'settlement_date' => $settlementDate->toDateString(),
                        'data' => $baselineCalculation['data'],
                        'result' => $baselineCalculation['result'],
                        'post_amendment_data' => $retroCalculation['data'],
                        'post_amendment_result' => $retroCalculation['result'],
                    ],
                ]);

                // سند صرف للمطالبة الأصلية
                $origPaymentMethod = ! empty($histCheckNumber) ? 'cheque' : 'bank_transfer';
                $voucherNumber = app(\App\Services\SequenceService::class)->nextVoucherNumber('payment', $histDate->format('Y-m-d'));
                $originalVoucher = Voucher::create([
                    'voucher_number' => $voucherNumber,
                    'type' => 'payment',
                    'amount' => $histDisbursed,
                    'member_id' => $member->id,
                    'benefit_claim_id' => $originalClaim->id,
                    'payment_method' => $origPaymentMethod,
                    'voucher_date' => $histDate->format('Y-m-d'),
                    'notes' => "صرف الميزة التأمينية الأصلية للعضو: {$member->name} (إدخال تاريخي)" . (! empty($histCheckNumber) ? " - شيك رقم {$histCheckNumber}" : ''),
                    'created_by' => auth()->id(),
                ]);

                // قيد محاسبي للمطالبة الأصلية
                $origBank = $histBankId ? Bank::find($histBankId) : Bank::first();
                $expenseAccount = fund_account('benefit_expense', '5101');
                $bankAccount = ($origBank && $origBank->account_id)
                    ? (Account::find($origBank->account_id) ?? fund_account('default_bank', '1101'))
                    : fund_account('default_bank', '1101');
                $accountingService = app(\App\Services\AccountingService::class);

                $entry = $accountingService->createJournalEntry(
                    date: $histDate->format('Y-m-d'),
                    description: "صرف ميزة تأمينية أصلية للعضو: {$member->name} (تسجيل تاريخي) - مطالبة #{$originalClaim->id}",
                    lines: [
                        [
                            'account_id' => $expenseAccount->id,
                            'debit' => $histDisbursed,
                            'credit' => 0,
                            'memo' => "مصروف ميزة تأمينية - {$member->name}",
                        ],
                        [
                            'account_id' => $bankAccount->id,
                            'debit' => 0,
                            'credit' => $histDisbursed,
                            'memo' => "صرف بنكي لميزة العضو {$member->name}" . (! empty($histCheckNumber) ? " شيك {$histCheckNumber}" : ''),
                        ],
                    ],
                    referenceType: BenefitClaim::class,
                    referenceId: $originalClaim->id
                );

                $originalVoucher->update(['journal_entry_id' => $entry->id]);

                BenefitVoucher::create([
                    'benefit_claim_id' => $originalClaim->id,
                    'voucher_id' => $originalVoucher->id,
                    'member_id' => $member->id,
                    'amount' => $histDisbursed,
                    'payment_method' => $origPaymentMethod,
                    'cheque_number' => $histCheckNumber ?: null,
                    'payment_date' => $histDate->format('Y-m-d'),
                    'status' => 'paid',
                    'notes' => $originalVoucher->notes,
                ]);

                // إذا وجد شيك تاريخي، نوثقه
                if (! empty($histCheckNumber)) {
                    $checkbook = $resolveHistCheckbook($origBank);

                    Check::create([
                        'check_number' => $histCheckNumber,
                        'bank_id' => $origBank?->id ?? 1,
                        'checkbook_id' => $checkbook?->id,
                        'amount' => $histDisbursed,
                        'beneficiary_name' => $member->name,
                        'national_id' => $member->national_id,
                        'relationship' => 'العضو المستحق',
                        'payable_type' => BenefitClaim::class,
                        'payable_id' => $originalClaim->id,
                        'writing_date' => $histDate->format('Y-m-d'),
                        'status' => 'issued',
                        'created_by' => auth()->id(),
                    ]);
                }

                // 2. معالجة مطالبة الفروق بأثر رجعي إذا كان هناك فرق
                if ($diffAmount > 0) {
                    $isDiffPaid = ($histValidated['difference_status'] === 'paid');
                    $rawDiffDate = $histValidated['difference_check_date']
                        ?? ($histValidated['difference_disbursed_at'] ?? null);
                    $diffDate = ! empty($rawDiffDate) ? Carbon::parse($rawDiffDate) : now();
                    $adjRef = 'ADJ-CLM-' . $originalClaim->id . '-' . date('Ymd');

                    $retroEntForChild = $baselineCalculation['result']['retroactive_entitlement'] ?? [];
                    if (empty($retroEntForChild['is_eligible'])) {
                        $preSalDet = $baselineCalculation['data']['salary_details'] ?? [];
                        $postSalDet = $retroCalculation['data']['salary_details'] ?? [];
                        $retroEntForChild = [
                            'is_eligible' => true,
                            'pre_amendment_salary' => round((float) ($baselineCalculation['data']['basic_salary'] ?? 0), 2),
                            'pre_amendment_salary_title' => $preSalDet['title'] ?? ($baselineCalculation['result']['salary_source'] ?? null),
                            'pre_amendment_decision' => $preSalDet['decision_number'] ?? null,
                            'pre_amendment_approval_date' => $preSalDet['approval_date'] ?? null,
                            'post_amendment_salary' => round((float) ($retroCalculation['data']['basic_salary'] ?? 0), 2),
                            'post_amendment_salary_title' => $postSalDet['title'] ?? ($retroCalculation['result']['salary_source'] ?? null),
                            'post_amendment_decision' => $postSalDet['decision_number'] ?? null,
                            'post_amendment_effective_from' => $postSalDet['effective_from'] ?? null,
                            'post_amendment_approval_date' => $postSalDet['approval_date'] ?? null,
                            'pre_amendment_gross' => round((float) ($baselineCalculation['result']['final_benefit'] ?? 0), 2),
                            'pre_amendment_net' => $origBaselineNet,
                            'post_amendment_gross' => round((float) ($retroCalculation['result']['final_benefit'] ?? 0), 2),
                            'post_amendment_net' => $newEntitlement,
                            'historical_disbursed_amount' => $histDisbursed,
                            'historical_disbursed_at' => $histDate->toDateString(),
                            'historical_first_check_number' => $histCheckNumber,
                            'difference_due' => $diffAmount,
                        ];
                    }

                    $parentTotalDeductions = round((float) ($baselineCalculation['result']['total_deductions'] ?? 0.0), 2);
                    $parentSettledTotal = round((float) bcadd((string) $histDisbursed, (string) $parentTotalDeductions, 4), 2);
                    $newGrossAmount = round((float) ($retroCalculation['result']['final_benefit'] ?? $newEntitlement), 2);

                    $cleanRetroResult = collect($retroCalculation['result'] ?? [])->all();
                    $cleanRetroResult['loan_deductions'] = [];
                    $cleanRetroResult['loan_deductions_total'] = 0.0;
                    $cleanRetroResult['secondment_deductions'] = [];
                    $cleanRetroResult['secondment_deductions_total'] = 0.0;
                    $cleanRetroResult['manual_deductions'] = [];
                    $cleanRetroResult['manual_deductions_total'] = 0.0;
                    $cleanRetroResult['total_deductions'] = 0.0;
                    $cleanRetroResult['net_benefit'] = $diffAmount;
                    $cleanRetroResult['final_benefit'] = $diffAmount;

                    $parentBreakdown = [
                        'total_settled' => $parentSettledTotal,
                        'net_disbursed' => $histDisbursed,
                        'loan_deductions' => (float) ($baselineCalculation['result']['loan_deductions_total'] ?? 0.0),
                        'secondment_deductions' => (float) ($baselineCalculation['result']['secondment_deductions_total'] ?? 0.0),
                        'manual_deductions' => $baselineCalculation['result']['manual_deductions'] ?? [],
                        'manual_deductions_total' => (float) ($baselineCalculation['result']['manual_deductions_total'] ?? 0.0),
                        'total_deductions' => $parentTotalDeductions,
                    ];

                    $adjustmentClaim = BenefitClaim::create([
                        'member_id' => $member->id,
                        'claim_type' => 'adjustment',
                        'parent_claim_id' => $originalClaim->id,
                        'case_type' => $retroCalculation['case_type'] ?? ($baselineCalculation['case_type'] ?? 'retirement'),
                        'reason' => 'تسوية فروق ميزة تأمينية بأثر رجعي لقرار الرقابة المالية',
                        'settlement_date' => $diffDate,
                        'status' => $isDiffPaid ? 'paid' : 'submitted',
                        'created_by' => auth()->id(),
                        'approved_by' => $isDiffPaid ? auth()->id() : null,
                        'approved_at' => $isDiffPaid ? $diffDate : null,
                        'calculated_amount' => $diffAmount,
                        'rule_version' => $ruleVersion,
                        'bylaw_version_id' => $bylawVersionId,
                        'actuarial_study_id' => $actuarialStudyId,
                        'exit_age_table_version' => $exitAgeTableVersion,
                        'adjustment_reason' => 'صرف فروق لائحة جديدة بأثر رجعي لقرار الرقابة المالية',
                        'adjustment_ref' => $adjRef,
                        'historical_entry_mode' => false,
                        'calculation_snapshot' => [
                            'original_paid' => $parentSettledTotal,
                            'new_calculated' => $newGrossAmount,
                            'difference_due' => $diffAmount,
                            'retroactive_entitlement' => $retroEntForChild,
                            'result' => $cleanRetroResult,
                            'data' => $retroCalculation['data'] ?? [],
                            'parent_settlement_breakdown' => $parentBreakdown,
                        ],
                        'snapshot' => [
                            'claim_type' => 'adjustment',
                            'parent_claim_id' => $originalClaim->id,
                            'adjustment_ref' => $adjRef,
                            'retroactive_entitlement' => $retroEntForChild,
                            'difference_summary' => [
                                'original_paid' => $parentSettledTotal,
                                'new_calculated' => $newGrossAmount,
                                'gross_difference' => $diffAmount,
                                'adjustment_deductions_total' => 0.0,
                                'difference_due' => $diffAmount,
                                'previous_adjustments_total' => 0.0,
                            ],
                            'parent_settlement_breakdown' => $parentBreakdown,
                            'result' => $cleanRetroResult,
                            'data' => $retroCalculation['data'] ?? [],
                            'member' => [
                                'id' => $member->id,
                                'name' => $member->name,
                                'national_id' => $member->national_id,
                            ],
                        ],
                    ]);

                    if ($isDiffPaid) {
                        $diffPaymentMethod = ! empty($histValidated['difference_check_number']) ? 'cheque' : 'bank_transfer';
                        $diffVoucherNumber = app(\App\Services\SequenceService::class)->nextVoucherNumber('payment', $diffDate->format('Y-m-d'));

                        $isFractionDeductionEnabled = app(\App\Services\FundConfigService::class)->isBenefitFractionDeductionEnabled($diffDate);
                        $split = BenefitCalculationService::splitWholeAndFraction($diffAmount);
                        $actualDiffDisbursed = $isFractionDeductionEnabled ? $split['disbursed'] : $diffAmount;
                        $diffFractionDeducted = $isFractionDeductionEnabled ? $split['fraction'] : 0.00;

                        $diffVoucherNotes = "صرف فروق ميزة تأمينية للعضو: {$member->name} - تسوية #{$adjRef}" . (! empty($histValidated['difference_check_number']) ? " - شيك رقم {$histValidated['difference_check_number']}" : '');
                        if ($diffFractionDeducted > 0) {
                            $diffVoucherNotes .= " | خصم كسور عشرية (إيرادات أخرى 4201): {$diffFractionDeducted} ج.م | صافي الشيك: {$actualDiffDisbursed} ج.م";
                        }

                        $diffVoucher = Voucher::create([
                            'voucher_number' => $diffVoucherNumber,
                            'type' => 'payment',
                            'amount' => $actualDiffDisbursed,
                            'member_id' => $member->id,
                            'benefit_claim_id' => $adjustmentClaim->id,
                            'payment_method' => $diffPaymentMethod,
                            'voucher_date' => $diffDate->format('Y-m-d'),
                            'notes' => $diffVoucherNotes,
                            'created_by' => auth()->id(),
                        ]);

                        $diffBank = $diffBankId ? Bank::find($diffBankId) : ($origBank ?? Bank::first());
                        $diffBankAccount = ($diffBank && $diffBank->account_id)
                            ? (Account::find($diffBank->account_id) ?? $bankAccount)
                            : $bankAccount;

                        $diffLines = [
                            [
                                'account_id' => $expenseAccount->id,
                                'debit' => $diffAmount,
                                'credit' => 0,
                                'memo' => "مصروف فروق ميزة تأمينية - {$member->name}",
                            ],
                            [
                                'account_id' => $diffBankAccount->id,
                                'debit' => 0,
                                'credit' => $actualDiffDisbursed,
                                'memo' => "صرف شيك فروق ميزة تأمينية للعضو {$member->name}" . (! empty($histValidated['difference_check_number']) ? " شيك {$histValidated['difference_check_number']}" : ''),
                            ],
                        ];

                        if ($diffFractionDeducted > 0) {
                            $otherRevenuesAccountId = fund_account_id('other_revenues', '4201');
                            if (! $otherRevenuesAccountId) {
                                $otherRevenuesAccountId = Account::firstOrCreate(
                                    ['code' => '4201'],
                                    ['name' => 'إيرادات أخرى - كسور صرف المزايا', 'type' => 'revenue', 'is_active' => true]
                                )->id;
                            }
                            $diffLines[] = [
                                'account_id' => $otherRevenuesAccountId,
                                'debit' => 0,
                                'credit' => $diffFractionDeducted,
                                'memo' => "إيراد كسور عشرية (قروش) مخصومة من شيك فروق الميزة للعضو {$member->name}",
                            ];
                        }

                        $diffEntry = $accountingService->createJournalEntry(
                            date: $diffDate->format('Y-m-d'),
                            description: "صرف فروق ميزة تأمينية للعضو: {$member->name} - مطالبة تسوية #{$adjustmentClaim->id}",
                            lines: $diffLines,
                            referenceType: BenefitClaim::class,
                            referenceId: $adjustmentClaim->id
                        );

                        $diffVoucher->update(['journal_entry_id' => $diffEntry->id]);

                        BenefitVoucher::create([
                            'benefit_claim_id' => $adjustmentClaim->id,
                            'voucher_id' => $diffVoucher->id,
                            'member_id' => $member->id,
                            'amount' => $actualDiffDisbursed,
                            'payment_method' => $diffPaymentMethod,
                            'cheque_number' => $histValidated['difference_check_number'] ?: null,
                            'payment_date' => $diffDate->format('Y-m-d'),
                            'status' => 'paid',
                            'notes' => $diffVoucher->notes,
                        ]);

                        if (! empty($histValidated['difference_check_number'])) {
                            $diffCheckbook = $resolveHistCheckbook($diffBank);

                            Check::create([
                                'check_number' => $histValidated['difference_check_number'],
                                'bank_id' => $diffBank?->id ?? 1,
                                'checkbook_id' => $diffCheckbook?->id,
                                'amount' => $actualDiffDisbursed,
                                'beneficiary_name' => $member->name,
                                'national_id' => $member->national_id,
                                'relationship' => 'العضو المستحق',
                                'payable_type' => BenefitClaim::class,
                                'payable_id' => $adjustmentClaim->id,
                                'writing_date' => $diffDate->format('Y-m-d'),
                                'status' => 'issued',
                                'created_by' => auth()->id(),
                            ]);
                        }
                    }
                }

                $msg = $diffAmount > 0
                    ? "تم تسجيل الحالة التاريخية المركبة بنجاح: تم إثبات الصرف الأولي بمبلغ (" . number_format($histDisbursed, 2) . " ج.م)، ومطالبة الفروق بمبلغ (" . number_format($diffAmount, 2) . " ج.م)."
                    : "تم تسجيل المطالبة التاريخية بنجاح بمبلغ (" . number_format($histDisbursed, 2) . " ج.م).";

                return redirect()->route('benefits.claims.show', $originalClaim)->with('success', $msg);
            });
        }

        $settlementWarning = null;
        if ($member->retirement_date && (str_contains($validated['reason'], 'تقاعد') || $calculation['case_type'] === 'retirement')) {
            $diffInDays = abs($settlementDate->diffInDays($member->retirement_date));
            if ($diffInDays > 30) {
                $settlementWarning = "تنبيه: تاريخ التسوية ({$settlementDate->format('Y-m-d')}) يختلف عن تاريخ التقاعد القانوني ({$member->retirement_date->format('Y-m-d')}) بأكثر من 30 يوماً.";
            }
        }

        $salaryResolution = $calculation['salary_resolution'] ?? [];
        if (!empty($actuarialStudy)) {
            $salaryResolution['study_id'] = $actuarialStudy->id;
            $salaryResolution['study_number'] = $actuarialStudy->study_number;
            $salaryResolution['study_basis'] = $studyBasis;
        }

        $retroEntitlement = $calculation['result']['retroactive_entitlement'] ?? ['is_eligible' => false, 'difference_due' => 0.0];
        $hasEligibleRetroDiff = ! empty($retroEntitlement['is_eligible']) && (float) ($retroEntitlement['difference_due'] ?? 0) > 0;
        $retroDiffDue = $hasEligibleRetroDiff ? round((float) $retroEntitlement['difference_due'], 2) : null;

        $createdBundle = DB::transaction(function () use (
            $member,
            $calculation,
            $validated,
            $settlementDate,
            $ruleVersion,
            $bylawVersionId,
            $actuarialStudyId,
            $studyBasis,
            $salaryResolution,
            $settlementWarning,
            $exitAgeTableVersion,
            $documents,
            $retroEntitlement,
            $hasEligibleRetroDiff,
            $retroDiffDue,
            $request
        ) {
            $claim = BenefitClaim::create([
                'member_id' => $member->id,
                'claim_type' => 'original',
                'case_type' => $calculation['case_type'],
                'reason' => $validated['reason'],
                'settlement_date' => $settlementDate,
                'status' => 'submitted',
                'created_by' => auth()->id(),
                'calculated_amount' => $calculation['result']['net_benefit'] ?? $calculation['result']['final_benefit'],
                'retroactive_difference_amount' => $retroDiffDue,
                'rule_version' => $ruleVersion,
                'bylaw_version_id' => $bylawVersionId,
                'actuarial_study_id' => $actuarialStudyId,
                'exit_age_table_version' => $exitAgeTableVersion,
                'calculation_snapshot' => $calculation,
                'documents' => $documents,
                'review_notes' => $validated['review_notes'] ?? null,
                'snapshot' => [
                    'rule_version' => $ruleVersion,
                    'bylaw_version_id' => $bylawVersionId,
                    'actuarial_study_id' => $actuarialStudyId,
                    'study_basis' => $studyBasis,
                    'salary_resolution' => $salaryResolution,
                    'settlement_date_warning' => $settlementWarning,
                    'retroactive_entitlement' => $retroEntitlement,
                    'member' => [
                        'id' => $member->id,
                        'name' => $member->name,
                        'national_id' => $member->national_id,
                    ],
                    'reason' => $validated['reason'],
                    'settlement_date' => $settlementDate->toDateString(),
                    'data' => $calculation['data'],
                    'result' => $calculation['result'],
                ],
            ]);

            $adjustmentClaim = null;
            if ($request->boolean('create_retroactive_adjustment_claim') && $hasEligibleRetroDiff && $retroDiffDue > 0) {
                $adjRef = 'ADJ-CLM-'.$claim->id.'-'.date('YmdHis');
                $postDecision = $retroEntitlement['post_amendment_decision'] ?? null;
                $postApproval = $retroEntitlement['post_amendment_approval_date'] ?? null;
                $adjReason = 'صرف فرق ميزة تأمينية بأثر رجعي'
                    .($postDecision ? " ({$postDecision})" : '')
                    .($postApproval ? " [اعتماد {$postApproval}]" : '');

                $postCalcData = $retroEntitlement['post_calculation']['data'] ?? $calculation['data'];
                $postCalcResult = $retroEntitlement['post_calculation']['result'] ?? $calculation['result'];

                $parentNetDisbursed = isset($options['historical_disbursed_amount']) && (float) $options['historical_disbursed_amount'] > 0
                    ? round((float) $options['historical_disbursed_amount'], 2)
                    : (float) ($retroEntitlement['historical_disbursed_amount'] ?? ($retroEntitlement['pre_amendment_net'] ?? $claim->calculated_amount));
                $parentTotalDeductions = (float) ($calculation['result']['total_deductions'] ?? 0.0);
                $parentSettledTotal = round((float) bcadd((string) $parentNetDisbursed, (string) $parentTotalDeductions, 4), 2);
                $newCalculatedAmount = (float) ($retroEntitlement['post_amendment_gross'] ?? ($retroEntitlement['post_amendment_net'] ?? $claim->calculated_amount));

                $parentBreakdown = [
                    'total_settled' => $parentSettledTotal,
                    'net_disbursed' => $parentNetDisbursed,
                    'loan_deductions' => (float) ($calculation['result']['loan_deductions_total'] ?? 0.0),
                    'secondment_deductions' => (float) ($calculation['result']['secondment_deductions_total'] ?? 0.0),
                    'manual_deductions' => $calculation['result']['manual_deductions'] ?? [],
                    'manual_deductions_total' => (float) ($calculation['result']['manual_deductions_total'] ?? 0.0),
                    'total_deductions' => $parentTotalDeductions,
                ];

                $cleanAdjustmentResult = collect($postCalcResult)->all();
                $cleanAdjustmentResult['loan_deductions'] = [];
                $cleanAdjustmentResult['loan_deductions_total'] = 0.0;
                $cleanAdjustmentResult['secondment_deductions'] = [];
                $cleanAdjustmentResult['secondment_deductions_total'] = 0.0;
                $cleanAdjustmentResult['manual_deductions'] = [];
                $cleanAdjustmentResult['manual_deductions_total'] = 0.0;
                $cleanAdjustmentResult['total_deductions'] = 0.0;
                $cleanAdjustmentResult['net_benefit'] = $retroDiffDue;
                $cleanAdjustmentResult['final_benefit'] = $retroDiffDue;

                $adjustmentClaim = BenefitClaim::create([
                    'member_id' => $member->id,
                    'claim_type' => 'adjustment',
                    'parent_claim_id' => $claim->id,
                    'case_type' => $calculation['case_type'],
                    'reason' => $adjReason,
                    'settlement_date' => $settlementDate,
                    'status' => 'submitted',
                    'created_by' => auth()->id(),
                    'calculated_amount' => $retroDiffDue,
                    'rule_version' => $ruleVersion,
                    'bylaw_version_id' => $bylawVersionId,
                    'actuarial_study_id' => $actuarialStudyId,
                    'exit_age_table_version' => $exitAgeTableVersion,
                    'adjustment_reason' => $adjReason,
                    'adjustment_ref' => $adjRef,
                    'historical_entry_mode' => false,
                    'calculation_snapshot' => [
                        'original_paid_amount' => $claim->calculated_amount,
                        'pre_amendment_net' => $parentNetDisbursed,
                        'new_calculated_amount' => $newCalculatedAmount,
                        'difference_due' => $retroDiffDue,
                        'retroactive_entitlement' => $retroEntitlement,
                        'post_calculation' => $retroEntitlement['post_calculation'] ?? [],
                        'result' => $cleanAdjustmentResult,
                        'data' => $postCalcData,
                        'parent_settlement_breakdown' => $parentBreakdown,
                    ],
                    'snapshot' => [
                        'claim_type' => 'adjustment',
                        'parent_claim_id' => $claim->id,
                        'adjustment_ref' => $adjRef,
                        'retroactive_entitlement' => $retroEntitlement,
                        'member' => [
                            'id' => $member->id,
                            'name' => $member->name,
                            'national_id' => $member->national_id,
                        ],
                        'reason' => $adjReason,
                        'settlement_date' => $settlementDate->toDateString(),
                        'difference_summary' => [
                            'original_paid' => $parentSettledTotal,
                            'new_calculated' => $newCalculatedAmount,
                            'gross_difference' => $retroDiffDue,
                            'adjustment_deductions_total' => 0.0,
                            'difference_due' => $retroDiffDue,
                            'previous_adjustments_total' => 0.0,
                        ],
                        'parent_settlement_breakdown' => $parentBreakdown,
                        'result' => $cleanAdjustmentResult,
                        'data' => $postCalcData,
                    ],
                ]);
            }

            return ['claim' => $claim, 'adjustment' => $adjustmentClaim];
        });

        $claim = $createdBundle['claim'];
        $adjustmentClaim = $createdBundle['adjustment'];

        if ($studyBasis === 'last_effective' && $actuarialStudy) {
            \App\Models\AuditLog::create([
                'user_id' => auth()->id(),
                'action' => 'benefits.claims.study_fallback',
                'auditable_type' => BenefitClaim::class,
                'auditable_id' => $claim->id,
                'metadata' => [
                    'study_id' => $actuarialStudy->id,
                    'study_number' => $actuarialStudy->study_number,
                    'study_basis' => 'last_effective',
                    'settlement_date' => $settlementDate->toDateString(),
                ],
            ]);
        }

        $successMsg = $adjustmentClaim
            ? 'تم إنشاء المطالبة الأصلية (قبل التعديل) ومطالبة صرف الفرق المستحق بأثر رجعي رقم #'.$adjustmentClaim->id.' وإحالتهما للاعتماد والصرف.'
            : ($hasEligibleRetroDiff
                ? 'تم إنشاء المطالبة بالقيمة قبل التعديل مع توضيح استحقاق صرف فرق بأثر رجعي بقيمة '.number_format((float) $retroDiffDue, 2).' ج.م.'
                : 'تم إنشاء المطالبة وإرسالها للمراجعة بنجاح.');

        $redirect = redirect()->route('benefits.claims.show', $claim)->with('success', $successMsg);
        if ($settlementWarning) {
            $redirect->with('warning', $settlementWarning);
        }

        return $redirect;
    }

    public function show(BenefitClaim $claim): View
    {
        abort_unless(auth()->user()->can('benefits.view') || auth()->user()->hasRole('super_admin'), 403, 'غير مصرح لك باستعراض بيانات المطالبة.');

        $claim->load([
            'member',
            'voucher',
            'benefitVoucher',
            'approver',
            'adjustmentClaims.checks',
            'adjustmentClaims.voucher',
            'parentClaim',
            'checks' => fn ($q) => $q->orderByRaw('CAST(check_number AS UNSIGNED) ASC'),
            'checks.originalCheck',
            'checks.replacedByCheck',
            'checks.bank',
            'checks.checkbook',
        ]);

        $checkbooks = Checkbook::query()
            ->where('status', 'active')
            ->where('book_number', '!=', 'HIST-DEFAULT')
            ->whereHas('checks', function ($q) {
                $q->where('status', 'available');
            })
            ->with(['bank', 'checks' => function ($q) {
                $q->where('status', 'available')->orderByRaw('CAST(check_number AS UNSIGNED) ASC, id ASC');
            }])
            ->orderBy('book_number')
            ->get();

        $activeCheckbooks = $checkbooks;

        ['data' => $data, 'result' => $result] = $this->resolveClaimSnapshotDataAndResult($claim);

        $isFractionDeductionEnabled = app(FundConfigService::class)->isBenefitFractionDeductionEnabled($claim->settlement_date);
        $fractionBreakdown = $this->resolveFractionBreakdown($claim, $isFractionDeductionEnabled);

        $liveRetroDiff = null;
        if (! $claim->isAdjustment() && $claim->member && in_array($claim->status, ['submitted', 'approved', 'paid'], true)) {
            try {
                $liveRetroDiff = app(BenefitCalculationService::class)->calculateAdjustmentDifferenceForClaim($claim);
            } catch (\Throwable) {
                $liveRetroDiff = null;
            }
        }

        $benefitType = \App\Models\BenefitType::where('code', $claim->case_type)->first();
        $requiresCommitteeApproval = $benefitType ? (bool) $benefitType->requires_committee_approval : false;

        return view('benefits.claims.show', compact('claim', 'checkbooks', 'activeCheckbooks', 'result', 'data', 'isFractionDeductionEnabled', 'fractionBreakdown', 'liveRetroDiff', 'benefitType', 'requiresCommitteeApproval'));
    }

    /**
     * احتساب أو استرجاع تفصيل خصم الكسور العشرية (القروش) للمطالبة.
     */
    private function resolveFractionBreakdown(BenefitClaim $claim, bool $isEnabled): array
    {
        $snapshot = $claim->snapshot ?? [];
        if (isset($snapshot['fraction_deduction']) && is_array($snapshot['fraction_deduction'])) {
            return $snapshot['fraction_deduction'];
        }

        if ($isEnabled) {
            $split = BenefitCalculationService::splitWholeAndFraction($claim->calculated_amount);

            return [
                'enabled' => true,
                'original_net_amount' => $split['original'],
                'fraction_deducted' => $split['fraction'],
                'actual_disbursed_amount' => $split['disbursed'],
                'account_code' => '4201',
            ];
        }

        return [
            'enabled' => false,
            'original_net_amount' => (float) $claim->calculated_amount,
            'fraction_deducted' => 0.00,
            'actual_disbursed_amount' => (float) $claim->calculated_amount,
            'account_code' => '4201',
        ];
    }

    /**
     * استخراج بيانات ونتيجة احتساب المطالبة مع دعم لقطات ما بعد التعديل لمطالبات الفروق
     * والحالات التاريخية الجزئية (minimal legacy stubs) دون تسريب أجر المطالبة الأصلية.
     *
     * @return array{data: array, result: array}
     */
    private function resolveClaimSnapshotDataAndResult(BenefitClaim $claim): array
    {
        $snapshot = $claim->snapshot ?? [];
        $calculationSnapshot = $claim->calculation_snapshot ?? [];

        $data = $snapshot['data'] ?? ($calculationSnapshot['data'] ?? ($calculationSnapshot['new_calculation']['data'] ?? []));
        $result = $snapshot['result'] ?? ($calculationSnapshot['result'] ?? ($calculationSnapshot['new_calculation']['result'] ?? []));

        $retroEnt = $snapshot['retroactive_entitlement']
            ?? ($calculationSnapshot['retroactive_entitlement'] ?? []);
        $postSalDet = $calculationSnapshot['post_salary_details'] ?? [];

        $parentClaim = $claim->isAdjustment() ? $claim->parentClaim : null;
        $parentSnapshot = $parentClaim?->snapshot ?? [];
        $parentCalcSnapshot = $parentClaim?->calculation_snapshot ?? [];
        $parentData = $parentSnapshot['data'] ?? ($parentCalcSnapshot['data'] ?? []);
        $parentResult = ! empty($parentSnapshot['result']['total_deductions'])
            ? $parentSnapshot['result']
            : ($parentCalcSnapshot['result'] ?? ($parentSnapshot['result'] ?? []));

        $hasDistinctPostSalary = false;
        $postSalary = 0.0;

        if ($claim->isAdjustment()) {
            $parentSalary = (float) ($parentClaim?->salary_used
                ?? ($parentData['basic_salary']
                ?? ($parentData['salary_details']['salary'] ?? 0)));

            $claimOwnSalaryUsed = isset($claim->attributes['salary_used']) ? (float) $claim->attributes['salary_used'] : 0.0;
            $postSalary = (float) ($retroEnt['post_amendment_salary']
                ?? ($calculationSnapshot['post_amendment_salary']
                ?? ($postSalDet['salary'] ?? 0)));

            if ($postSalary <= 0 && $claimOwnSalaryUsed > 0 && ($parentSalary <= 0 || abs($claimOwnSalaryUsed - $parentSalary) >= 0.01)) {
                $postSalary = $claimOwnSalaryUsed;
            }

            $postDecision = $retroEnt['post_amendment_decision'] ?? ($postSalDet['decision_number'] ?? null);
            $postApprovalDate = $retroEnt['post_amendment_approval_date'] ?? ($postSalDet['approval_date'] ?? null);
            $postEffectiveFrom = $retroEnt['post_amendment_effective_from'] ?? ($postSalDet['effective_from'] ?? null);
            $postSalaryTitle = $retroEnt['post_amendment_salary_title']
                ?? ($postSalDet['title'] ?? ($postDecision ? 'أجر ما بعد التعديل' : null));

            $hasDistinctPostSalary = $postSalary > 0 && ($parentSalary <= 0 || abs($postSalary - $parentSalary) >= 0.01);

            if (empty($data)) {
                $postData = $snapshot['retroactive_entitlement']['post_calculation']['data']
                    ?? ($calculationSnapshot['post_calculation']['data']
                    ?? ($calculationSnapshot['new_calculation']['data'] ?? []));

                if (! empty($postData)) {
                    $data = $postData;
                } elseif ($postSalary > 0) {
                    // وراثة حقول الخدمة غير المرتبطة بالأجر فقط، وعدم تسريب أجر أو قرار المطالبة الأصلية
                    $data = collect($parentData)->except(['basic_salary', 'salary_details'])->all();
                    $data['basic_salary'] = $postSalary;
                    $data['salary_details'] = array_filter([
                        'salary' => $postSalary,
                        'title' => $postSalaryTitle,
                        'decision_number' => $postDecision,
                        'effective_from' => $postEffectiveFrom,
                        'approval_date' => $postApprovalDate,
                    ], fn ($v) => $v !== null && $v !== '');
                } else {
                    $data = $parentData;
                }
            }

            if (empty($result) || ! isset($result['detailed_breakdown'])) {
                $postCalcResult = $snapshot['retroactive_entitlement']['post_calculation']['result']
                    ?? ($calculationSnapshot['post_calculation']['result']
                    ?? ($calculationSnapshot['new_calculation']['result'] ?? null));
                if (! empty($postCalcResult) && isset($postCalcResult['detailed_breakdown'])) {
                    $result = $postCalcResult;
                } elseif (! $hasDistinctPostSalary && empty($result)) {
                    $result = $parentResult;
                }
            }

            // الحفاظ على أجر الاحتساب المعتمد لمطالبة التسوية (ما بعد التعديل) ولا نستبدله بأجر الأصل إلا عند غيابه
            $claimBasicSalary = (float) ($data['basic_salary'] ?? ($data['salary_details']['salary'] ?? 0));
            if ($claimBasicSalary <= 0) {
                if ($postSalary > 0) {
                    $data['basic_salary'] = $postSalary;
                } else {
                    $fallbackSalary = $claimOwnSalaryUsed > 0
                        ? $claimOwnSalaryUsed
                        : ($parentSalary > 0 ? $parentSalary : null);
                    if ($fallbackSalary) {
                        $data['basic_salary'] = (float) $fallbackSalary;
                    }
                }
            } elseif (empty($data['basic_salary']) && ! empty($data['salary_details']['salary'])) {
                $data['basic_salary'] = (float) $data['salary_details']['salary'];
            }

            if ($postSalary > 0 && empty($data['salary_details'])) {
                $data['salary_details'] = array_filter([
                    'salary' => (float) ($data['basic_salary'] ?? $postSalary),
                    'title' => $postSalaryTitle,
                    'decision_number' => $postDecision,
                    'effective_from' => $postEffectiveFrom,
                    'approval_date' => $postApprovalDate,
                ], fn ($v) => $v !== null && $v !== '');
            } elseif (! empty($data['salary_details']) && empty($data['salary_details']['title']) && ! empty($data['salary_details']['decision_number'])) {
                $data['salary_details']['title'] = $postSalaryTitle ?: 'أجر ما بعد التعديل';
            }
        }

        // إذا كانت تفاصيل الحساب غير مخزنة أو ناقصة باللقطة (وخاصةً لمطالبات الفروق ذات اللقطات التاريخية الجزئية)
        $needsRecompute = empty($result) || ($claim->isAdjustment() && ! isset($result['detailed_breakdown']));
        if ($needsRecompute && $claim->member) {
            try {
                $calcService = app(\App\Services\BenefitCalculationService::class);
                $evalDate = $claim->isAdjustment() && $parentClaim
                    ? ($parentClaim->exit_date ?? $parentClaim->settlement_date)
                    : ($claim->exit_date ?? $claim->settlement_date ?? now());
                $evalDate = $evalDate ? \Carbon\Carbon::parse($evalDate) : now();

                $origReason = ($claim->isAdjustment() && $parentClaim)
                    ? ($parentClaim->reason ?? 'بلوغ سن التقاعد')
                    : ($claim->reason ?? 'بلوغ سن التقاعد');

                $calcOptions = [];
                if ($claim->isAdjustment()) {
                    $calcOptions = [
                        '_skip_retro_check' => true,
                        'loan_settlement_type' => 'none',
                        'unpaid_secondment_contributions' => 0.0,
                        'secondment_delay_interest_rate' => 0.0,
                    ];
                    $adjSalary = ($data['basic_salary'] ?? null)
                        ?: ($postSalary > 0 ? $postSalary : null)
                        ?: ($claim->attributes['salary_used']
                        ?? ($parentClaim?->salary_used
                        ?? ($parentData['basic_salary'] ?? null)));
                    if ($adjSalary) {
                        $calcOptions['override_basic_salary'] = (float) $adjSalary;
                    }
                    if ($parentClaim?->case_type) {
                        $calcOptions['case_type'] = $parentClaim->case_type;
                    }
                    $excludedMonths = (int) ($data['excluded_service_months']
                        ?? ($parentClaim?->excluded_service_months
                        ?? ($parentData['excluded_service_months'] ?? 0)));
                    if ($excludedMonths > 0) {
                        $calcOptions['excluded_service_months'] = $excludedMonths;
                        $calcOptions['service_exclusion_reason'] = $data['service_exclusion_reason']
                            ?? ($parentClaim?->service_exclusion_reason
                            ?? ($parentData['service_exclusion_reason'] ?? null));
                    }
                    if (! empty($retroEnt['post_amendment_approval_date']) || ! empty($postSalDet['approval_date'])) {
                        $calcOptions['approval_date'] = $retroEnt['post_amendment_approval_date'] ?? $postSalDet['approval_date'];
                        $calcOptions['apply_retroactive_amendments'] = true;
                    }
                }

                $calculation = $calcService->calculateForMember($claim->member, $evalDate, $origReason, $calcOptions);
                $computedResult = $calculation['result'] ?? [];
                $computedData = $calculation['data'] ?? [];

                $preservedBasicSalary = $data['basic_salary'] ?? null;
                $preservedSalaryDetails = $data['salary_details'] ?? [];
                $data = array_merge($computedData, $data);
                if ($preservedBasicSalary) {
                    $data['basic_salary'] = $preservedBasicSalary;
                }
                if (! empty($preservedSalaryDetails)) {
                    $data['salary_details'] = array_merge($computedData['salary_details'] ?? [], $preservedSalaryDetails);
                }

                if ($claim->isAdjustment()) {
                    if (! empty($snapshot['result'])) {
                        $result = $snapshot['result'];
                    } else {
                        $result = $computedResult;
                        $result['loan_deductions'] = 0.0;
                        $result['secondment_deductions'] = 0.0;
                        $result['loan_settlement'] = null;
                        $result['secondment_settlement'] = null;
                        $result['total_deductions'] = (float) ($result['manual_deductions_total'] ?? 0);
                    }
                } else {
                    $result = $computedResult;
                }
            } catch (\Throwable $e) {
                // استمرار العرض بالبيانات الأساسية
            }
        }

        if ($claim->isAdjustment() && empty($result)) {
            $postGross = (float) ($retroEnt['post_amendment_gross'] ?? 0);
            $postNet = (float) ($retroEnt['post_amendment_net']
                ?? ($snapshot['difference_summary']['new_calculated']
                ?? ($calculationSnapshot['new_calculated'] ?? $claim->calculated_amount)));
            $result = [
                'base_benefit' => $postGross > 0 ? $postGross : $postNet,
                'final_benefit' => $postGross > 0 ? $postGross : $postNet,
                'net_benefit' => $postNet,
                'loan_deductions' => 0.0,
                'secondment_deductions' => 0.0,
                'manual_deductions' => [],
                'manual_deductions_total' => 0.0,
                'total_deductions' => 0.0,
            ];
            if (! empty($parentResult['total_deductions']) && (float) $parentResult['total_deductions'] > 0) {
                $result = $this->applyParentDeductionsToResult($result, $parentResult, $postNet);
            }
        }

        if ($claim->isAdjustment() && ! empty($data['salary_details'])) {
            $result['salary_details'] = array_merge($result['salary_details'] ?? [], $data['salary_details']);
            $title = $result['salary_details']['title'] ?? null;
            $dec = $result['salary_details']['decision_number'] ?? null;
            $app = $result['salary_details']['approval_date'] ?? null;
            if ($dec && (empty($result['salary_source']) || ! str_contains((string) $result['salary_source'], (string) $dec))) {
                $result['salary_source'] = trim(($title ?: 'أجر ما بعد التعديل') . " - قرار {$dec}" . ($app ? " (اعتماد: {$app})" : ''));
            }
        }

        return ['data' => $data, 'result' => $result];
    }

    /**
     * توريث تفاصيل الاستقطاعات المجمدة من المطالبة الأصلية إلى نتيجة مطالبة تسوية الفروق.
     */
    private function applyParentDeductionsToResult(array $result, array $parentResult, ?float $targetPostNet = null): array
    {
        $origDeductions = round((float) ($parentResult['total_deductions'] ?? 0), 2);
        if ($origDeductions <= 0) {
            return $result;
        }

        $result['loan_deductions'] = round((float) ($parentResult['loan_deductions'] ?? 0), 2);
        if (! empty($parentResult['loan_settlement'])) {
            $result['loan_settlement'] = $parentResult['loan_settlement'];
        } elseif ($result['loan_deductions'] > 0 && empty($result['loan_settlement'])) {
            $result['loan_settlement'] = [
                'has_active_loan' => true,
                'settlement_type' => 'manual',
                'deducted_amount' => $result['loan_deductions'],
                'notes' => 'خصم مديونية قرض من المطالبة الأصلية',
            ];
        }
        if (! empty($parentResult['loan_deduction_details'])) {
            $result['loan_deduction_details'] = $parentResult['loan_deduction_details'];
        }

        $result['secondment_deductions'] = round((float) ($parentResult['secondment_deductions'] ?? 0), 2);
        if (! empty($parentResult['secondment_settlement'])) {
            $result['secondment_settlement'] = $parentResult['secondment_settlement'];
        } elseif ($result['secondment_deductions'] > 0 && empty($result['secondment_settlement'])) {
            $result['secondment_settlement'] = [
                'deduction_type' => $parentResult['secondment_deduction_type'] ?? null,
                'deduction_label' => $parentResult['secondment_deduction_label'] ?? 'صافي متأخرات الإجازة بدون مرتب / الإعارة / الاشتراكات',
                'total_secondment_deduction' => $result['secondment_deductions'],
            ];
        }
        foreach ([
            'secondment_deduction_type',
            'secondment_deduction_label',
            'unpaid_secondment_principal',
            'unpaid_secondment_interest',
            'secondment_interest',
        ] as $key) {
            if (array_key_exists($key, $parentResult)) {
                $result[$key] = $parentResult[$key];
            }
        }

        $result['manual_deductions'] = $parentResult['manual_deductions'] ?? [];
        $result['manual_deductions_total'] = round((float) ($parentResult['manual_deductions_total'] ?? 0), 2);
        $result['total_deductions'] = $origDeductions;

        if ($targetPostNet !== null && (float) $targetPostNet > 0) {
            $result['net_benefit'] = round((float) $targetPostNet, 2);
        } else {
            $gross = (float) ($result['final_benefit'] ?? ($result['base_benefit'] ?? 0));
            $result['net_benefit'] = round(max(0.0, (float) bcsub((string) $gross, (string) $origDeductions, 4)), 2);
        }

        return $result;
    }

    /**
     * تفعيل أو إلغاء نظام خصم الكسور العشرية (القروش) للمطالبة وتحديث اللقطة والقيمة المنصرفة بالشيك.
     */
    public function toggleFractionDeduction(Request $request, BenefitClaim $claim): RedirectResponse
    {
        abort_unless(
            auth()->user()->can('benefits.approve') ||
            auth()->user()->can('benefits.create') ||
            auth()->user()->hasRole('super_admin'),
            403,
            'غير مصرح لك بتعديل خيارات خصم الكسور العشرية للمطالبة.'
        );

        if ($claim->status === 'paid') {
            return redirect()->route('benefits.claims.show', $claim)->with('error', 'لا يمكن تعديل خيار خصم الكسور العشرية لمطالبة تم صرفها وتسويتها مالياً بالفعل.');
        }

        return DB::transaction(function () use ($request, $claim) {
            $lockedClaim = BenefitClaim::lockForUpdate()->findOrFail($claim->id);
            $snapshot = $lockedClaim->snapshot ?? [];
            $curDeduction = $snapshot['fraction_deduction'] ?? null;

            // تحديد الحالة المطلوبة: قيمة صريحة أو قلب الحالة الحالية
            if ($request->has('enable_fraction')) {
                $enableFraction = $request->boolean('enable_fraction');
            } elseif (isset($curDeduction['enabled'])) {
                $enableFraction = ! (bool) $curDeduction['enabled'];
            } else {
                $enableFraction = true;
            }

            $netAmount = (float) $lockedClaim->calculated_amount;
            if ($enableFraction) {
                $split = BenefitCalculationService::splitWholeAndFraction($netAmount);
                $fractionData = [
                    'enabled' => true,
                    'original_net_amount' => $split['original'],
                    'fraction_deducted' => $split['fraction'],
                    'actual_disbursed_amount' => $split['disbursed'],
                    'account_code' => '4201',
                    'updated_by' => auth()->id(),
                    'updated_at' => now()->toDateTimeString(),
                ];
            } else {
                $fractionData = [
                    'enabled' => false,
                    'original_net_amount' => $netAmount,
                    'fraction_deducted' => 0.00,
                    'actual_disbursed_amount' => $netAmount,
                    'account_code' => '4201',
                    'updated_by' => auth()->id(),
                    'updated_at' => now()->toDateTimeString(),
                ];
            }

            $snapshot['fraction_deduction'] = $fractionData;
            $lockedClaim->snapshot = $snapshot;

            if (! empty($lockedClaim->calculation_snapshot)) {
                $calcSnap = $lockedClaim->calculation_snapshot;
                $calcSnap['fraction_deduction'] = $fractionData;
                $lockedClaim->calculation_snapshot = $calcSnap;
            }

            $lockedClaim->save();

            \App\Models\AuditLog::create([
                'user_id' => auth()->id(),
                'action' => 'benefits.claims.toggle_fraction_deduction',
                'auditable_type' => BenefitClaim::class,
                'auditable_id' => $lockedClaim->id,
                'metadata' => [
                    'enabled' => $enableFraction,
                    'original_net_amount' => $fractionData['original_net_amount'],
                    'fraction_deducted' => $fractionData['fraction_deducted'],
                    'actual_disbursed_amount' => $fractionData['actual_disbursed_amount'],
                ],
            ]);

            $msg = $enableFraction
                ? 'تم تفعيل واعتماد نظام خصم الكسور العشرية بنجاح: سيصدر الشيك بقيمة صحيحة قدرها (' . number_format($fractionData['actual_disbursed_amount'], 2) . ' ج.م) مع توريد كسور القروش (' . number_format($fractionData['fraction_deducted'], 2) . ' ج.م) لحساب إيرادات أخرى (4201).'
                : 'تم إلغاء خصم الكسور العشرية للمطالبة: سيصدر الشيك بكامل القيمة متضمنة القروش (' . number_format($fractionData['actual_disbursed_amount'], 2) . ' ج.م).';

            return redirect()->route('benefits.claims.show', $lockedClaim)->with('success', $msg);
        });
    }

    public function pdf(BenefitClaim $claim, \App\Services\Reports\PdfRenderer $renderer): \Illuminate\Http\Response
    {
        abort_unless(auth()->user()->can('benefits.view') || auth()->user()->hasRole('super_admin'), 403, 'غير مصرح لك باستعراض مذكرة الصرف.');

        $claim->loadMissing('parentClaim');
        ['data' => $data, 'result' => $result] = $this->resolveClaimSnapshotDataAndResult($claim);

        $isFractionDeductionEnabled = app(FundConfigService::class)->isBenefitFractionDeductionEnabled($claim->settlement_date);
        $fractionBreakdown = $this->resolveFractionBreakdown($claim, $isFractionDeductionEnabled);

        return $renderer->stream(
            view: 'benefits.claims.pdf',
            data: compact('claim', 'data', 'result', 'isFractionDeductionEnabled', 'fractionBreakdown'),
            filename: "claim_{$claim->id}.pdf"
        );
    }

    /**
     * استعراض وطباعة الحزمة المالية الشاملة للمطالبة (المرحلة 4):
     * مذكرة احتساب الميزة وتفصيل الاستقطاعات + سند صرف الشيك المعتمد + إشعار قيد اليومية العامة المزدوج.
     */
    public function dossier(BenefitClaim $claim): View
    {
        abort_unless(auth()->user()->can('benefits.view') || auth()->user()->hasRole('super_admin'), 403, 'غير مصرح لك باستعراض الحزمة المستندية للمطالبة.');

        $claim->load([
            'member.entity',
            'member.departmentRef',
            'member.jobTitleRef',
            'voucher.bank',
            'voucher.account',
            'voucher.journalEntry.lines.account',
            'journalEntry.lines.account',
            'checks.checkbook.bank',
            'actuarialStudy',
            'adjustmentClaims',
            'parentClaim',
        ]);

        $voucher = $claim->voucher ?? \App\Models\Voucher::where('benefit_claim_id', $claim->id)->first();
        $journalEntry = $claim->journalEntry
            ?? $voucher?->journalEntry
            ?? \App\Models\JournalEntry::where('reference_type', BenefitClaim::class)->where('reference_id', $claim->id)->first();

        ['data' => $data, 'result' => $result] = $this->resolveClaimSnapshotDataAndResult($claim);
        $isFractionDeductionEnabled = app(FundConfigService::class)->isBenefitFractionDeductionEnabled($claim->settlement_date);
        $fractionBreakdown = $this->resolveFractionBreakdown($claim, $isFractionDeductionEnabled);

        return view('benefits.claims.dossier', compact('claim', 'voucher', 'journalEntry', 'data', 'result', 'isFractionDeductionEnabled', 'fractionBreakdown'));
    }

    public function edit(BenefitClaim $claim): View
    {
        abort_unless(auth()->user()->can('benefits.create') || auth()->user()->hasRole('super_admin'), 403, 'غير مصرح لك بتعديل المطالبة.');

        if (in_array($claim->status, ['paid', 'rejected'], true)) {
            abort(422, 'لا يمكن تعديل المطالبة بعد اعتمادها وصرفها النهائي أو رفضها؛ لقطة التسوية مجمدة.');
        }

        return view('benefits.claims.edit', compact('claim'));
    }

    public function update(Request $request, BenefitClaim $claim): RedirectResponse
    {
        abort_unless(auth()->user()->can('benefits.create') || auth()->user()->hasRole('super_admin'), 403, 'غير مصرح لك بتحديث المطالبة.');

        if (in_array($claim->status, ['paid', 'rejected'], true)) {
            abort(422, 'لا يمكن تعديل المطالبة بعد اعتمادها وصرفها النهائي أو رفضها؛ لقطة التسوية مجمدة.');
        }

        $validated = $request->validate([
            'review_notes' => 'nullable|string|max:2000',
        ]);
        $claim->update($validated);

        return redirect()->route('benefits.claims.show', $claim)->with('success', 'تم تحديث ملاحظات المطالبة.');
    }

    /**
     * إعادة مزامنة وتحديث استحقاق المطالبة والمديونيات من واقع أحدث السجلات الحية للعضو
     */
    public function syncSnapshot(BenefitClaim $claim, BenefitCalculationService $calculationService): RedirectResponse
    {
        abort_unless(auth()->user()->can('benefits.create') || auth()->user()->hasRole('super_admin'), 403, 'غير مصرح لك بإعادة مزامنة المطالبة.');

        if (in_array($claim->status, ['paid', 'rejected'], true)) {
            abort(422, 'لا يمكن إعادة مزامنة المطالبة بعد صرفها المالي النهائي أو رفضها.');
        }

        if ($claim->isAdjustment()) {
            return redirect()->route('benefits.claims.show', $claim)->with('warning', 'مطالبات تسوية الفروق تُعاد مواءمتها عبر تحديث المطالبة الأصلية أو إعادة احتساب الفروق.');
        }

        DB::transaction(function () use ($claim, $calculationService) {
            $lockedClaim = BenefitClaim::where('id', $claim->id)->lockForUpdate()->firstOrFail();
            $member = $lockedClaim->member;

            $settlementDate = $lockedClaim->settlement_date ? Carbon::parse($lockedClaim->settlement_date) : now();
            $reason = $lockedClaim->reason ?: 'retirement';

            // استرجاع خيارات الحساب المحفوظة في بيانات اللقطة
            $snapshotData = $lockedClaim->snapshot['data'] ?? [];
            $options = [
                'case_type' => $lockedClaim->case_type,
                'excluded_service_months' => (int) ($snapshotData['excluded_service_months'] ?? 0),
                'service_exclusion_reason' => $snapshotData['service_exclusion_reason'] ?? null,
                'unpaid_secondment_contributions' => (float) ($snapshotData['unpaid_secondment_contributions'] ?? 0),
                'secondment_deduction_type' => $snapshotData['secondment_deduction_type'] ?? 'secondment',
                'secondment_delay_interest_rate' => (float) ($snapshotData['secondment_delay_interest_rate'] ?? 0),
                'custom_deductions' => $lockedClaim->snapshot['result']['manual_deductions'] ?? ($snapshotData['custom_deductions'] ?? []),
                'disbursement_date' => $snapshotData['disbursement_date'] ?? null,
            ];

            if ($lockedClaim->bylaw_version_id) {
                $options['bylaw_version_id'] = $lockedClaim->bylaw_version_id;
            }
            if ($lockedClaim->actuarial_study_id) {
                $options['actuarial_study_id'] = $lockedClaim->actuarial_study_id;
            }

            // إعادة احتساب كاملة تجلب أحدث رصيد للقروض الحية والاشتراكات
            $freshCalc = $calculationService->calculateForMember($member, $settlementDate, $reason, $options);

            $oldCalculated = (float) $lockedClaim->calculated_amount;
            $newCalculated = (float) ($freshCalc['result']['net_benefit'] ?? ($freshCalc['result']['final_benefit'] ?? 0));

            $oldSnapshot = $lockedClaim->snapshot ?? [];
            $newSnapshot = $oldSnapshot;
            $newSnapshot['data'] = $freshCalc['data'];
            $newSnapshot['result'] = $freshCalc['result'];

            if (isset($oldSnapshot['documents'])) {
                $newSnapshot['documents'] = $oldSnapshot['documents'];
            }

            $lockedClaim->calculated_amount = $newCalculated;
            $lockedClaim->snapshot = $newSnapshot;

            if ($lockedClaim->status === 'approved') {
                $lockedClaim->status = 'under_review';
                $lockedClaim->approved_by = null;
                $lockedClaim->approved_at = null;
            }

            $lockedClaim->save();

            \App\Models\AuditLog::create([
                'user_id' => auth()->id(),
                'action' => 'benefits.claims.resynced',
                'auditable_type' => BenefitClaim::class,
                'auditable_id' => $lockedClaim->id,
                'metadata' => [
                    'old_calculated_amount' => $oldCalculated,
                    'new_calculated_amount' => $newCalculated,
                    'old_loan_deductions' => $oldSnapshot['result']['loan_deductions'] ?? 0,
                    'new_loan_deductions' => $freshCalc['result']['loan_deductions'] ?? 0,
                ],
            ]);
        });

        return redirect()->route('benefits.claims.show', $claim)->with('success', 'تمت إعادة مزامنة وتحديث استحقاق المطالبة ورصيد القروض بنجاح من واقع أحدث السجلات.');
    }

    /**
     * إلغاء وحذف مطالبة ميزة تأمينية (مع التزام حتمي بعدم الحذف المادي للقيود المحاسبية واستخدام القيد العكسي فقط)
     */
    public function destroy(BenefitClaim $claim): RedirectResponse
    {
        abort_unless(auth()->user()->can('benefits.create') || auth()->user()->hasRole('super_admin'), 403, 'غير مصرح لك بإلغاء أو حذف المطالبة.');

        $isSuperAdmin = auth()->user()->hasRole('super_admin');
        $isForceAdmin = $isSuperAdmin && request()->boolean('force');

        try {
            return DB::transaction(function () use ($claim, $isSuperAdmin, $isForceAdmin): RedirectResponse {
                $lockedClaim = BenefitClaim::query()->lockForUpdate()->findOrFail($claim->id);

                // حظر حذف المطالبات بعد اعتمادها أو صرفها رسمياً
                // إذا كانت المطالبة معتمدة، يجب إلغاء اعتمادها أولاً (unapprove) للعودة لحالة قيد المراجعة ثم حذفها،
                // إلا في حالات الحذف الإجباري للتسوية والاختبار من قِبل مدير النظام (Super Admin مع بارامتر force=1).
                if (! in_array($lockedClaim->status, ['submitted', 'under_review', 'rejected'], true) && ! $isForceAdmin) {
                    return back()->withErrors(['error' => 'لا يمكن حذف المطالبة بعد اعتمادها أو صرفها رسمياً حفاظاً على السلامة المحاسبية والمالية. (إذا كانت المطالبة معتمدة فقط، يرجى إلغاء اعتمادها أولاً ثم حذفها).']);
                }

                $claimId = $lockedClaim->id;
                $memberName = $lockedClaim->member->name ?? 'عضو';
                $childClaims = BenefitClaim::where('parent_claim_id', $claimId)->lockForUpdate()->get();
                $targets = $childClaims->concat([$lockedClaim]);
                $claimIds = $targets->pluck('id')->all();

                $hasPostedFinancials = $targets->contains(fn (BenefitClaim $t) => $t->status === 'paid')
                    || JournalEntry::where('reference_type', BenefitClaim::class)->whereIn('reference_id', $claimIds)->where('status', '!=', 'reversed')->exists()
                    || Voucher::whereIn('benefit_claim_id', $claimIds)->exists()
                    || BenefitVoucher::whereIn('benefit_claim_id', $claimIds)->exists()
                    || Check::where('payable_type', BenefitClaim::class)->whereIn('payable_id', $claimIds)->exists();

                if ($hasPostedFinancials) {
                    // مبدأ الفصل بين المهام (Maker-Checker) عند إلغاء المطالبات المنصرفة
                    $isStrict = config('sanad.enforce_maker_checker') === true;
                    if (app(FundConfigService::class)->isMakerCheckerEnforced()
                        && ($isStrict || ! $isSuperAdmin)
                        && $lockedClaim->created_by
                        && (int) $lockedClaim->created_by === (int) auth()->id()) {
                        abort(403, 'مبدأ الفصل بين المهام (Maker-Checker): لا يجوز لمنشئ المطالبة إلغاء مطالبة منصرفة بنفسه.');
                    }

                    // حظر الإلغاء أو الحذف إذا كان أي شيك مرتبط قد تم صرفه فعلياً من البنك
                    $hasCashedCheck = Check::where('payable_type', BenefitClaim::class)
                        ->whereIn('payable_id', $claimIds)
                        ->where('status', 'cashed')
                        ->lockForUpdate()
                        ->exists();

                    if ($hasCashedCheck) {
                        return back()->withErrors(['error' => 'لا يمكن حذف أو إلغاء مطالبة تم صرف شيكها من البنك فعلياً.']);
                    }
                }

                $periods = app(FinancialPeriodService::class);
                $accountingService = app(AccountingService::class);
                $reversalDate = now()->toDateString();

                $reversedAllIds = [];
                $cancelledAllCheckIds = [];
                $cancelledAllVoucherIds = [];

                foreach ($targets as $target) {
                    $targetVoucherJeIds = Voucher::where('benefit_claim_id', $target->id)
                        ->whereNotNull('journal_entry_id')
                        ->pluck('journal_entry_id')
                        ->filter()
                        ->all();

                    $activeEntries = JournalEntry::where(function ($q) use ($target, $targetVoucherJeIds) {
                        $q->where(function ($sub) use ($target) {
                            $sub->where('reference_type', BenefitClaim::class)
                                ->where('reference_id', $target->id);
                        });
                        if (! empty($targetVoucherJeIds)) {
                            $q->orWhereIn('id', $targetVoucherJeIds);
                        }
                    })
                        ->where('status', '!=', 'reversed')
                        ->lockForUpdate()
                        ->get();

                    if ($activeEntries->isNotEmpty()) {
                        $periods->assertOpen($reversalDate);
                        foreach ($activeEntries as $entry) {
                            $periods->assertOpen($entry->date);
                        }
                    }

                    $reversedEntryIds = [];
                    foreach ($activeEntries as $entry) {
                        $accountingService->reverseJournalEntry(
                            $entry,
                            "عكس قيد إلغاء/حذف مطالبة الميزة التأمينية رقم #{$target->id}",
                            $reversalDate,
                            auth()->id()
                        );
                        $reversedEntryIds[] = $entry->id;
                        $reversedAllIds[] = $entry->id;
                    }

                    // إلغاء الشيكات دون حذفها مادياً للحفاظ على تسلسل الدفاتر وسجل الرقابة
                    $cancelledTargetCheckIds = [];
                    $activeChecks = Check::where('payable_type', BenefitClaim::class)
                        ->where('payable_id', $target->id)
                        ->where('status', '!=', 'cancelled')
                        ->lockForUpdate()
                        ->get();

                    foreach ($activeChecks as $chk) {
                        $chk->update([
                            'status' => 'cancelled',
                            'cancellation_reason' => "إلغاء الشيك بسبب حذف/إلغاء المطالبة رقم #{$target->id}",
                            'cancelled_at' => now(),
                            'cancelled_by' => auth()->id(),
                            'payable_type' => null,
                            'payable_id' => null,
                        ]);
                        $cancelledTargetCheckIds[] = $chk->id;
                        $cancelledAllCheckIds[] = $chk->id;
                    }

                    // وسم السندات المرتبطة كـ [ملغى] دون حذفها للحفاظ على التسلسل واستيفاء فحص النزاهة
                    $cancelledTargetVoucherIds = [];
                    $linkedVouchers = Voucher::where(function ($q) use ($target, $reversedEntryIds) {
                        $q->where('benefit_claim_id', $target->id);
                        if (! empty($reversedEntryIds)) {
                            $q->orWhereIn('journal_entry_id', $reversedEntryIds);
                        }
                    })->lockForUpdate()->get();

                    foreach ($linkedVouchers as $v) {
                        $cancelNote = "[ملغى] تم عكس أثر السند وإلغاء المطالبة رقم #{$target->id}";
                        $newNotes = $v->notes
                            ? (str_contains($v->notes, '[ملغى]') ? $v->notes : $v->notes . ' | ' . $cancelNote)
                            : $cancelNote;
                        $v->update([
                            'benefit_claim_id' => null,
                            'notes' => $newNotes,
                        ]);
                        $cancelledTargetVoucherIds[] = $v->id;
                        $cancelledAllVoucherIds[] = $v->id;
                    }

                    // فك تجميد سجلات الأجور المجمدة بسبب هذه المطالبة إن لم توجد مطالبة منصرفة أخرى للعضو
                    if (Schema::hasColumn('member_salaries', 'is_locked_by_settlement')) {
                        $hasOtherPaidClaim = BenefitClaim::where('member_id', $target->member_id)
                            ->whereNotIn('id', $claimIds)
                            ->where('status', 'paid')
                            ->exists();
                        if (! $hasOtherPaidClaim) {
                            MemberSalary::where('member_id', $target->member_id)
                                ->where('is_locked_by_settlement', true)
                                ->where('lock_reason', 'like', "%مطالبة ميزة تأمينية رقم #{$target->id}%")
                                ->update([
                                    'is_locked_by_settlement' => false,
                                    'lock_reason' => null,
                                ]);
                        }
                    }

                    $targetStatus = $target->status;
                    \App\Models\AuditLog::create([
                        'user_id' => auth()->id(),
                        'action' => 'إلغاء وحذف مطالبة ميزة تأمينية' . ($targetStatus === 'paid' ? ' (مسددة - عكس قيود)' : ''),
                        'route_name' => 'benefits.claims.destroy',
                        'method' => 'DELETE',
                        'response_status' => 200,
                        'ip_address' => request()->ip(),
                        'auditable_type' => BenefitClaim::class,
                        'auditable_id' => $target->id,
                        'metadata' => [
                            'member_name' => $memberName,
                            'claim_id' => $target->id,
                            'previous_status' => $targetStatus,
                            'reversed_journal_entry_ids' => $reversedEntryIds,
                            'cancelled_check_ids' => $cancelledTargetCheckIds,
                            'cancelled_voucher_ids' => $cancelledTargetVoucherIds,
                            'reason' => 'حذف وإلغاء المطالبة مع الالتزام بثوابت عدم الحذف المادي للقيود المحاسبية',
                        ],
                    ]);

                    $target->delete();
                }

                return redirect()->route('benefits.claims.index')->with('success', "تم حذف المطالبة رقم #{$claimId} بنجاح.");
            });
        } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e) {
            throw $e;
        } catch (\Illuminate\Validation\ValidationException $e) {
            $firstErr = collect($e->errors())->flatten()->first() ?? $e->getMessage();

            return back()->withErrors(['error' => $firstErr]);
        } catch (\Throwable $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * إلغاء اعتماد مطالبة ميزة تأمينية وإعادتها لقيد المراجعة قبل الصرف المالي
     */
    public function unapprove(BenefitClaim $claim): RedirectResponse
    {
        abort_unless(auth()->user()->can('benefits.approve') || auth()->user()->hasRole('super_admin'), 403, 'غير مصرح لك بإلغاء اعتماد المطالبة.');

        return DB::transaction(function () use ($claim): RedirectResponse {
            $lockedClaim = BenefitClaim::query()->lockForUpdate()->findOrFail($claim->id);
            if ($lockedClaim->status !== 'approved' || $lockedClaim->voucher_id || $lockedClaim->benefitVoucher()->exists()) {
                return back()->withErrors(['error' => 'لا يمكن إلغاء اعتماد المطالبة بعد صرفها المالي أو في حالتها الحالية.']);
            }

            $lockedClaim->update([
                'status' => 'submitted',
                'approved_by' => null,
                'approved_at' => null,
            ]);

            \App\Models\AuditLog::create([
                'user_id' => auth()->id(),
                'action' => 'إلغاء اعتماد مطالبة ميزة تأمينية وإعادتها للمراجعة',
                'route_name' => 'benefits.claims.unapprove',
                'method' => 'POST',
                'response_status' => 200,
                'ip_address' => request()->ip(),
                'auditable_type' => BenefitClaim::class,
                'auditable_id' => $lockedClaim->id,
                'metadata' => [
                    'claim_id' => $lockedClaim->id,
                    'member_id' => $lockedClaim->member_id,
                    'reason' => 'إلغاء الاعتماد بطلب المستخدم لإعادة المراجعة أو الحذف قبل الصرف',
                ],
            ]);

            return redirect()->route('benefits.claims.show', $lockedClaim)->with('success', 'تم إلغاء اعتماد المطالبة بنجاح وإعادتها لحالة قيد المراجعة، يمكنك الآن تعديلها أو حذفها.');
        });
    }

    public function approve(Request $request, BenefitClaim $claim, \App\Services\BenefitClaimApprovalService $approvalService): RedirectResponse
    {
        abort_unless(auth()->user()->can('benefits.approve') || auth()->user()->hasRole('super_admin'), 403, 'غير مصرح لك باعتماد المطالبة.');

        try {
            $approvalService->approveClaim($claim, $request, auth()->user(), allowCommitteeInRequest: true);

            return back()->with('success', 'تم اعتماد المطالبة بنجاح وأصبحت جاهزة لإصدار أمر الصرف والشيكات.');
        } catch (\DomainException $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function reject(Request $request, BenefitClaim $claim): RedirectResponse
    {
        $validated = $request->validate(['review_notes' => 'required|string|max:2000']);

        return DB::transaction(function () use ($claim, $validated): RedirectResponse {
            $lockedClaim = BenefitClaim::query()->lockForUpdate()->findOrFail($claim->id);
            if ($lockedClaim->status !== \App\Enums\ClaimStatus::SUBMITTED->value) {
                return back()->withErrors(['error' => 'لا يمكن رفض المطالبة في حالتها الحالية.']);
            }

            \App\Traits\HasApproval::checkNotSelf($lockedClaim->created_by, auth()->id(), 'رفض المطالبة التأمينية');

            $lockedClaim->update([
                'status' => \App\Enums\ClaimStatus::REJECTED->value,
                'review_notes' => $validated['review_notes'],
            ]);

            return back()->with('success', 'تم رفض المطالبة وتسجيل سبب الرفض.');
        });
    }

    public function pay(Request $request, BenefitClaim $claim, FinancialPeriodService $periods, AccountingService $accountingService, CheckDisbursementService $disbursementService): RedirectResponse
    {
        abort_unless(auth()->user()->can('benefits.pay') || auth()->user()->hasRole('super_admin'), 403, 'غير مصرح لك بصرف المطالبة.');

        if ($claim->status !== 'approved') {
            return back()->withErrors(['error' => 'لا يمكن صرف مطالبة غير معتمدة.']);
        }

        $validated = $request->validate([
            'payment_method' => PaymentMethod::validationRule(),
            'check_mode' => 'nullable|in:single,multiple',
            'checkbook_id' => 'nullable|exists:checkbooks,id|required_if:payment_method,cheque',
            'single_beneficiary_name' => 'nullable|string|max:255',
            'single_national_id' => 'nullable|string|max:14',
            'payment_date' => 'required|date',
            'notes' => 'nullable|string|max:500',
            'beneficiaries' => 'nullable|array',
            'beneficiaries.*.name' => 'required_with:beneficiaries|string|max:255',
            'beneficiaries.*.national_id' => 'nullable|string|max:14',
            'beneficiaries.*.relationship' => 'nullable|string|max:100',
            'beneficiaries.*.amount' => 'required_with:beneficiaries|numeric|min:0.01',
            'beneficiaries.*.checkbook_id' => 'nullable|exists:checkbooks,id',
            'beneficiaries.*.check_number' => 'nullable|string|max:50',
            'beneficiaries.*.expected_check_number' => 'nullable|string|max:50',
            'check_number' => 'nullable|string|max:50',
            'manual_check_number' => 'nullable|string|max:50',
            'expected_check_number' => 'nullable|string|max:50',
        ]);

        $periods->assertOpen($validated['payment_date']);

        if ($validated['payment_method'] === 'cheque') {
            $checkMode = $validated['check_mode'] ?? 'single';
            if ($checkMode === 'multiple' && ! empty($validated['beneficiaries'])) {
                $seen = [];
                foreach ($validated['beneficiaries'] as $b) {
                    $num = $b['expected_check_number'] ?? ($b['check_number'] ?? ($b['manual_check_number'] ?? null));
                    if ($num !== null && $num !== '') {
                        $norm = preg_replace('/\D/', '', (string) $num);
                        $norm = ltrim($norm, '0') ?: '0';
                        if (in_array($norm, $seen, true)) {
                            return back()->withErrors(['error' => 'رقم الشيك مكرر بين الورثة (' . $num . '). يرجى استخدام شيكات مختلفة لكل وريث.']);
                        }
                        $seen[] = $norm;
                    }
                }
            }
        }

        try {
            $entry_id = DB::transaction(function () use ($claim, $validated, $request, $accountingService, $disbursementService) {
                $lockedClaim = BenefitClaim::query()->lockForUpdate()->findOrFail($claim->id);
                if ($lockedClaim->status !== 'approved') {
                    throw new \RuntimeException('لا يمكن صرف مطالبة غير معتمدة.');
                }

                // فرض مبدأ الفصل بين المهام (Maker-Checker): لا يجوز لمنشئ المطالبة صرفها بنفسه إلا إذا كان مدير نظام
                $isStrict = config('sanad.enforce_maker_checker') === true;
                if (app(FundConfigService::class)->isMakerCheckerEnforced()
                    && ($isStrict || ! auth()->user()->hasRole('super_admin'))
                    && $lockedClaim->created_by
                    && (int) $lockedClaim->created_by === (int) auth()->id()) {
                    abort(403, 'مبدأ الفصل بين المهام (Maker-Checker): لا يجوز لمنشئ المطالبة صرفها بنفسه.');
                }

                if ($lockedClaim->benefitVoucher()->exists() || $lockedClaim->voucher()->exists()) {
                    throw new \RuntimeException('تم صرف هذه المطالبة مسبقاً.');
                }

                $issuedChecks = [];
                $checkNumbersText = '';
                $claimFractionPref = $lockedClaim->snapshot['fraction_deduction']['enabled'] ?? null;
                $isFractionDeductionEnabled = $claimFractionPref !== null
                    ? (bool) $claimFractionPref
                    : app(FundConfigService::class)->isBenefitFractionDeductionEnabled($validated['payment_date']);
                $netBeforeFraction = round((float) $lockedClaim->calculated_amount, 2);
                $totalFractionDeducted = 0.00;
                $actualDisbursedTotal = $netBeforeFraction;
                $heirsDisbursementBreakdown = [];

                if ($validated['payment_method'] === 'cheque') {
                    $checkMode = $validated['check_mode'] ?? 'single';

                    if ($checkMode === 'multiple' && ! empty($validated['beneficiaries'])) {
                        // التحقق من تطابق مجموع مبالغ الورثة مع المبلغ المستحق قبل جبر الكسور
                        $totalHeirsAmount = collect($validated['beneficiaries'])->sum(fn ($b) => (float) $b['amount']);
                        if (abs($totalHeirsAmount - $lockedClaim->calculated_amount) > 0.05) {
                            throw new \RuntimeException('مجموع مبالغ شيكات الورثة ('.number_format($totalHeirsAmount, 2).' ج.م) لا يتطابق مع صافي الميزة المستحقة ('.number_format($lockedClaim->calculated_amount, 2).' ج.م).');
                        }

                        $actualDisbursedTotal = 0.00;

                        // صرف شيك لكل وريث / مستحق (مع تطبيق خصم الكسور العشرية لكل شيك عند تفعيل القاعدة)
                        foreach ($validated['beneficiaries'] as $b) {
                            $heirOrigAmount = round((float) $b['amount'], 2);
                            if ($isFractionDeductionEnabled) {
                                $split = BenefitCalculationService::splitWholeAndFraction($heirOrigAmount);
                                $heirDisbursed = $split['disbursed'];
                                $heirFraction = $split['fraction'];
                            } else {
                                $heirDisbursed = $heirOrigAmount;
                                $heirFraction = 0.00;
                            }

                            if ($heirDisbursed <= 0) {
                                throw new \RuntimeException("صافي نصيب الوريث ({$b['name']}) بعد خصم الكسور العشرية يساوي صفراً ولا يكفي لتحرير شيك مصرفي.");
                            }

                            $targetBookId = !empty($b['checkbook_id']) ? $b['checkbook_id'] : ($validated['checkbook_id'] ?? null);
                            $heirCheckNumber = !empty($b['check_number']) ? trim($b['check_number']) : (!empty($b['manual_check_number']) ? trim($b['manual_check_number']) : null);
                            $heirExpectedNumber = !empty($b['expected_check_number']) ? trim($b['expected_check_number']) : null;
                            try {
                                $physicalCheck = $disbursementService->issueCheck(
                                    checkbook: $targetBookId,
                                    amount: $heirDisbursed,
                                    beneficiaryName: $b['name'],
                                    nationalId: $b['national_id'] ?? null,
                                    relationship: $b['relationship'] ?? null,
                                    payableType: BenefitClaim::class,
                                    payableId: $lockedClaim->id,
                                    writingDate: $validated['payment_date'],
                                    status: 'issued',
                                    expectedCheckNumber: $heirExpectedNumber,
                                    manualCheckNumber: $heirCheckNumber
                                );
                            } catch (\Throwable $e) {
                                throw new \RuntimeException("خطأ في شيك الوريث ({$b['name']}): " . $e->getMessage());
                            }

                            $issuedChecks[] = $physicalCheck;
                            $actualDisbursedTotal = (float) bcadd(
                                number_format($actualDisbursedTotal, 2, '.', ''),
                                number_format($heirDisbursed, 2, '.', ''),
                                2
                            );
                            $heirsDisbursementBreakdown[$physicalCheck->id] = [
                                'original_amount' => $heirOrigAmount,
                                'fraction_deducted' => $heirFraction,
                                'disbursed_amount' => $heirDisbursed,
                            ];
                        }

                        if ($isFractionDeductionEnabled && $netBeforeFraction > 0) {
                            $totalFractionDeducted = max(0.00, (float) bcsub(
                                number_format($netBeforeFraction, 2, '.', ''),
                                number_format($actualDisbursedTotal, 2, '.', ''),
                                2
                            ));
                        }

                        $checkNumbersText = collect($issuedChecks)->pluck('check_number')->implode(', ');
                    } else {
                        // شيك واحد للعضو أو المستحق الوحيد مع خصم الكسور العشرية إذا كانت القاعدة مفعلة
                        if ($isFractionDeductionEnabled && $netBeforeFraction > 0) {
                            $split = BenefitCalculationService::splitWholeAndFraction($netBeforeFraction);
                            $actualDisbursedTotal = $split['disbursed'];
                            $totalFractionDeducted = $split['fraction'];
                        }

                        $beneficiaryName = ($validated['single_beneficiary_name'] ?? null) ?: ($lockedClaim->member?->name ?? 'غير محدد');
                        $manualCheckNumber = $request->input('check_number') ?: ($request->input('manual_check_number') ?: null);
                        $expectedCheckNumber = $request->input('expected_check_number');

                        if ($actualDisbursedTotal > 0) {
                            try {
                                $physicalCheck = $disbursementService->issueCheck(
                                    checkbook: $validated['checkbook_id'],
                                    amount: $actualDisbursedTotal,
                                    beneficiaryName: $beneficiaryName,
                                    nationalId: $validated['single_national_id'] ?? $lockedClaim->member?->national_id,
                                    relationship: 'العضو المستحق',
                                    payableType: BenefitClaim::class,
                                    payableId: $lockedClaim->id,
                                    writingDate: $validated['payment_date'],
                                    status: 'issued',
                                    expectedCheckNumber: $expectedCheckNumber,
                                    manualCheckNumber: $manualCheckNumber
                                );
                            } catch (\Throwable $e) {
                                throw new \RuntimeException($e->getMessage());
                            }

                            $issuedChecks[] = $physicalCheck;
                            $checkNumbersText = $physicalCheck->check_number;
                        }
                    }
                } else {
                    // طرق الصرف غير الشيك (تحويل بنكي / نقدي)
                    if ($isFractionDeductionEnabled && $netBeforeFraction > 0) {
                        $split = BenefitCalculationService::splitWholeAndFraction($netBeforeFraction);
                        $actualDisbursedTotal = $split['disbursed'];
                        $totalFractionDeducted = $split['fraction'];
                    }
                }

            $voucherNotes = ($validated['notes'] ?? 'صرف ميزة تأمينية للمطالبة رقم '.$lockedClaim->id);
            if (! empty($checkNumbersText)) {
                $voucherNotes .= ' - شيكات أرقام: ('.$checkNumbersText.')';
            }
            if ($totalFractionDeducted > 0) {
                $voucherNotes .= ' | خصم كسور عشرية (إيرادات أخرى 4201): '.number_format($totalFractionDeducted, 2).' ج.م | صافي المنصرف: '.number_format($actualDisbursedTotal, 2).' ج.م';
            }

            $voucher = Voucher::create([
                'voucher_number' => app(\App\Services\SequenceService::class)->nextVoucherNumber('payment', $validated['payment_date']),
                'type' => 'payment',
                'amount' => $actualDisbursedTotal,
                'member_id' => $lockedClaim->member_id,
                'payment_method' => $validated['payment_method'],
                'voucher_date' => $validated['payment_date'],
                'notes' => $voucherNotes,
                'benefit_claim_id' => $lockedClaim->id,
            ]);

            $primaryCheckNumber = count($issuedChecks) > 0 ? $issuedChecks[0]->check_number : null;

            $benefitVoucher = BenefitVoucher::create([
                'benefit_claim_id' => $lockedClaim->id,
                'voucher_id' => $voucher->id,
                'member_id' => $lockedClaim->member_id,
                'amount' => $actualDisbursedTotal,
                'payment_method' => $validated['payment_method'],
                'cheque_number' => $primaryCheckNumber,
                'payment_date' => $validated['payment_date'],
                'status' => 'paid',
                'notes' => $voucherNotes,
            ]);

            // تحديث لقطة المطالبة ببيانات الشيكات الصادرة وتفصيل الكسور المخصومة
            $snapshot = $lockedClaim->snapshot ?? [];
            $snapshot['fraction_deduction'] = [
                'enabled' => $isFractionDeductionEnabled,
                'original_net_amount' => $netBeforeFraction,
                'fraction_deducted' => $totalFractionDeducted,
                'actual_disbursed_amount' => $actualDisbursedTotal,
                'account_code' => '4201',
            ];
            if (! empty($issuedChecks)) {
                $snapshot['issued_checks'] = collect($issuedChecks)->map(fn ($c) => [
                    'check_id' => $c->id,
                    'check_number' => $c->check_number,
                    'amount' => $c->amount,
                    'original_amount' => $heirsDisbursementBreakdown[$c->id]['original_amount'] ?? $netBeforeFraction,
                    'fraction_deducted' => $heirsDisbursementBreakdown[$c->id]['fraction_deducted'] ?? $totalFractionDeducted,
                    'beneficiary_name' => $c->beneficiary_name,
                    'national_id' => $c->national_id,
                    'relationship' => $c->relationship,
                ])->all();
            }

            $lockedClaim->update([
                'status' => 'paid',
                'snapshot' => $snapshot,
            ]);

            // تسوية وإغلاق قروض والتزامات وإجازات العضو عند صرف المطالبة الأصلية فقط وإثبات القيد المحاسبي (BC-01)
            if (! $lockedClaim->isAdjustment()) {
                $activeLoans = Loan::where('member_id', $lockedClaim->member_id)
                    ->where('status', 'active')
                    ->get();

                foreach ($activeLoans as $loan) {
                    $loan->update(['status' => 'completed']);
                    $loan->installments()->whereIn('status', ['pending', 'delayed'])->update(['status' => 'paid']);
                }

                if (Schema::hasTable('member_unpaid_leaves')) {
                    MemberUnpaidLeave::where('member_id', $lockedClaim->member_id)
                        ->whereIn('payment_status', ['unpaid', 'partially_paid'])
                        ->update([
                            'payment_status' => 'paid',
                            'remaining_amount' => 0,
                        ]);
                }
            }

            // تجميد سجلات الأجور التاريخية للعضو التي بنيت عليها المطالبة المنصرفة (Forensic Settlement Freezing)
            if (Schema::hasColumn('member_salaries', 'is_locked_by_settlement')) {
                $cutoffDate = $lockedClaim->settlement_date ?? $lockedClaim->incident_date ?? $validated['payment_date'];
                MemberSalary::where('member_id', $lockedClaim->member_id)
                    ->where('salary_date', '<=', $cutoffDate)
                    ->update([
                        'is_locked_by_settlement' => true,
                        'lock_reason' => "مجمد لصرف مطالبة ميزة تأمينية رقم #{$lockedClaim->id} بتاريخ {$validated['payment_date']}",
                    ]);
            }

            // ==========================================
            // التوجيه المحاسبي الآلي الديناميكي (T-46 & Invariants)
            // ==========================================
            try {
                $bankAccountId = PaymentMethod::resolveAccount($validated['payment_method'], 'default_bank', '1101')->id;
            } catch (\Throwable) {
                $bankAccountId = fund_account_id('default_bank', '1101');
            }
            $benefitAccountId = fund_account_id('benefit_settlement_expense', '5101');
            $loanSubledgerAccountId = fund_account_id('member_loans_asset', '1103');
            $secondmentRevenueAccountId = fund_account_id('subscriptions_revenue', '4101');

            if (! $bankAccountId || ! $benefitAccountId) {
                throw new \Exception('لم يتم العثور على حساب البنك أو المزايا التأمينية في دليل الحسابات.');
            }

            $netPaid = (float) $lockedClaim->calculated_amount;
            if ($lockedClaim->isAdjustment()) {
                $snapshotResult = $lockedClaim->snapshot['result'] ?? [];
                $rawManualDeductions = (float) ($snapshotResult['manual_deductions_total'] ?? 0);
                $manualItems = $snapshotResult['manual_deductions'] ?? [];
                $finalBenefit = (float) bcadd((string) $netPaid, (string) $rawManualDeductions, 4);
                $rawLoanDeduction = 0.0;
                $rawSecondmentDeduction = 0.0;
            } else {
                $snapshotResult = $lockedClaim->snapshot['result'] ?? [];
                $finalBenefit = (float) ($snapshotResult['final_benefit'] ?? 0);
                $rawLoanDeduction = (float) ($snapshotResult['loan_deductions'] ?? ($snapshotResult['loan_settlement']['deducted_amount'] ?? 0));
                $rawSecondmentDeduction = (float) ($snapshotResult['secondment_deductions'] ?? ($snapshotResult['secondment_settlement']['total_secondment_deduction'] ?? 0));
                $rawManualDeductions = (float) ($snapshotResult['manual_deductions_total'] ?? 0);
                $manualItems = $snapshotResult['manual_deductions'] ?? [];
            }

            // إذا لم يكن final_benefit مسجلاً في اللقطة يتم حسابه من المكونات
            if ($finalBenefit <= 0) {
                $finalBenefit = round($netPaid + $rawLoanDeduction + $rawSecondmentDeduction + $rawManualDeductions, 2);
            }

            // حظر تجاوز حساب 5101 لإجمالي استحقاق الميزة (T-46 & A-04)
            $availableForDeductions = max(0, round($finalBenefit - $netPaid, 2));

            // تسوية متأخرات الإعارة من الاستحقاق المتاح
            $settledSecondment = min($rawSecondmentDeduction, $availableForDeductions);
            $remainingForLoan = max(0, round($availableForDeductions - $settledSecondment, 2));

            // تسوية القرض بما لا يتجاوز الباقي من الاستحقاق (حظر تحميل 5101 بأي ديون معدومة)
            $settledLoan = min($rawLoanDeduction, $remainingForLoan);
            $remainingForManual = max(0, round($remainingForLoan - $settledLoan, 2));

            // تسوية الاستقطاعات الإضافية (مصاريف إدارية، دمغات، مديونيات أخرى)
            $settledManual = min($rawManualDeductions, $remainingForManual);

            // إجمالي مصروف الميزة الفعلي المعترف به
            $grossBenefitExpense = round($netPaid + $settledLoan + $settledSecondment + $settledManual, 2);

            $lines = [];
            // الطرف المدين: إجمالي مصروفات المزايا التأمينية الفعلية
            $lines[] = [
                'account_id' => $benefitAccountId,
                'debit' => $grossBenefitExpense,
                'credit' => 0,
                'memo' => 'إثبات استحقاق الميزة التأمينية ('.($lockedClaim->reason ?? 'ميزة').')',
            ];

            // الطرف الدائن: تسوية مديونية القرض إن وجدت (حظر المقاصة المطلقة)
            if ($settledLoan > 0 && $loanSubledgerAccountId) {
                $lines[] = [
                    'account_id' => $loanSubledgerAccountId,
                    'debit' => 0,
                    'credit' => $settledLoan,
                    'memo' => 'تسوية مديونية القرض المتبقية مع ميزة نهاية الخدمة',
                ];
            }

            // الطرف الدائن: تسوية متأخرات اشتراكات وعوائد الإعارة / الإجازة (المادة 12 - T-46)
            if ($settledSecondment > 0 && $secondmentRevenueAccountId) {
                $lines[] = [
                    'account_id' => $secondmentRevenueAccountId,
                    'debit' => 0,
                    'credit' => $settledSecondment,
                    'memo' => 'تسوية متأخرات اشتراكات وعوائد الإعارة/الإجازة من الميزة التأمينية',
                ];
            }

            // الطرف الدائن: الاستقطاعات الإضافية / المصاريف الإدارية
            if ($settledManual > 0) {
                $adminFeesAccountId = fund_account_id('loan_admin_fees_revenue', '4104');
                $delayInterestAccountId = fund_account_id('delay_interest_revenue', '4105');

                if (! empty($manualItems) && is_array($manualItems)) {
                    $runningSettledManual = $settledManual;
                    foreach ($manualItems as $mItem) {
                        if ($runningSettledManual <= 0) {
                            break;
                        }
                        $itemAmt = (float) ($mItem['amount'] ?? 0);
                        $itemDed = min($itemAmt, $runningSettledManual);
                        if ($itemDed <= 0) {
                            continue;
                        }
                        $runningSettledManual = round($runningSettledManual - $itemDed, 2);
                        $itemName = trim($mItem['name'] ?? 'استقطاع إداري');
                        $itemNotes = trim($mItem['notes'] ?? '');

                        // توجيه القيد حسب نوع الاستقطاع
                        if (str_contains($itemName, 'قرض') || str_contains($itemName, 'سلف')) {
                            $targetAccount = $loanSubledgerAccountId ?: $adminFeesAccountId;
                        } elseif (str_contains($itemName, 'تأخير') || str_contains($itemName, 'غرامة')) {
                            $targetAccount = $delayInterestAccountId ?: $adminFeesAccountId;
                        } else {
                            $targetAccount = $adminFeesAccountId;
                        }

                        if ($targetAccount) {
                            $lines[] = [
                                'account_id' => $targetAccount,
                                'debit' => 0,
                                'credit' => $itemDed,
                                'memo' => 'استقطاع من الميزة التأمينية: ' . $itemName . ($itemNotes ? ' (' . $itemNotes . ')' : ''),
                            ];
                        }
                    }
                } else {
                    if ($adminFeesAccountId) {
                        $lines[] = [
                            'account_id' => $adminFeesAccountId,
                            'debit' => 0,
                            'credit' => $settledManual,
                            'memo' => 'استقطاعات ومصاريف إدارية من الميزة التأمينية',
                        ];
                    }
                }
            }

            // الطرف الدائن: البنك بصافي المنصرف الفعلي (بعد خصم الكسور العشرية إن وُجدت)
            if ($actualDisbursedTotal > 0) {
                $lines[] = [
                    'account_id' => $bankAccountId,
                    'debit' => 0,
                    'credit' => $actualDisbursedTotal,
                    'memo' => $checkNumbersText ? 'صرف بشيكات أرقام: '.$checkNumbersText : 'تم الصرف نقداً/تحويل',
                ];
            }

            // الطرف الدائن: إيرادات أخرى (4201) بقيمة الكسور العشرية (القروش) المخصومة لصالح الصندوق
            if ($totalFractionDeducted > 0) {
                $otherRevenuesAccountId = fund_account_id('other_revenues', '4201');
                if (! $otherRevenuesAccountId) {
                    $revRoot = Account::where('code', '4')->first();
                    $otherGroup = Account::firstOrCreate(
                        ['code' => '42'],
                        ['name' => 'إيرادات أخرى ومتنوعة', 'type' => 'revenue', 'parent_id' => $revRoot?->id, 'is_active' => true]
                    );
                    $otherLeaf = Account::firstOrCreate(
                        ['code' => '4201'],
                        ['name' => 'إيرادات أخرى - كسور صرف المزايا', 'type' => 'revenue', 'parent_id' => $otherGroup->id, 'is_active' => true]
                    );
                    $otherRevenuesAccountId = $otherLeaf->id;
                }

                $lines[] = [
                    'account_id' => $otherRevenuesAccountId,
                    'debit' => 0,
                    'credit' => $totalFractionDeducted,
                    'memo' => 'إيراد كسور عشرية (قروش) مخصومة من صافي الميزة المنصرفة للعضو: '.($lockedClaim->member->name ?? 'غير محدد'),
                ];
            }

            $entry = $accountingService->createJournalEntry(
                date: $validated['payment_date'],
                description: 'صرف ميزة تأمينية للعضو: '.($lockedClaim->member->name ?? 'غير محدد').($checkNumbersText ? ' - شيكات: '.$checkNumbersText : ''),
                lines: $lines,
                referenceType: 'App\Models\BenefitClaim',
                referenceId: $lockedClaim->id
            );

            $voucher->update(['journal_entry_id' => $entry->id]);

            return $entry->id;
        });
        } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e) {
            throw $e;
        } catch (\Throwable $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }

        if ($entry_id instanceof RedirectResponse) {
            return $entry_id;
        }

        return redirect()->route('benefits.claims.show', $claim->id)
            ->with('success', 'تم إثبات المطالبة، وإصدار الشيكات، وتسجيل القيود المحاسبية بنجاح (الشيكات الآن بالخزينة بانتظار التسليم للمستفيدين). يمكنك متابعة التسليم وطباعة الحزمة المالية الشاملة.')
            ->with('just_paid', true)
            ->with('entry_id', $entry_id);
    }

    /**
     * شاشة إعداد واحتساب مطالبة تسوية فروق الميزة التأمينية (BEN-ADJ-01)
     */
    public function createAdjustment(BenefitClaim $claim, BenefitCalculationService $calculationService): View
    {
        if (! in_array($claim->status, ['approved', 'paid'], true)) {
            abort(422, 'لا يمكن إنشاء مطالبة تسوية فروق إلا للمطالبات المعتمدة أو المصروفة.');
        }

        $differenceData = $calculationService->calculateAdjustmentDifferenceForClaim($claim);

        return view('benefits.claims.create_adjustment', compact('claim', 'differenceData'));
    }

    /**
     * حفظ واعتماد تسجيل مطالبة تسوية الفروق دون المساس بالمطالبة الأصلية (BEN-ADJ-01 & Settlement Freezing)
     */
    public function storeAdjustment(Request $request, BenefitClaim $claim, BenefitCalculationService $calculationService): RedirectResponse
    {
        if (! in_array($claim->status, ['approved', 'paid'], true)) {
            abort(422, 'لا يمكن إنشاء مطالبة تسوية فروق إلا للمطالبات المعتمدة أو المصروفة.');
        }

        $validated = $request->validate([
            'reason' => 'required|string|max:500',
            'settlement_date' => 'required|date',
            'review_notes' => 'nullable|string|max:2000',
            'custom_deductions' => 'nullable|array',
            'custom_deductions.*.name' => 'required_with:custom_deductions|string|max:255',
            'custom_deductions.*.amount' => 'required_with:custom_deductions|numeric|min:0.01',
            'custom_deductions.*.notes' => 'nullable|string|max:500',
        ]);

        $settlementDate = Carbon::parse($validated['settlement_date']);
        app(\App\FinancialPeriodService::class)->assertOpen($settlementDate->toDateString());

        $diffData = $calculationService->calculateAdjustmentDifferenceForClaim($claim, $settlementDate);

        if ($diffData['difference_due'] <= 0) {
            return back()->withErrors(['error' => 'لا توجد فروق استحقاق موجبة مستحقة للصرف لهذا العضو بناءً على البيانات المحسوبة.']);
        }

        // معالجة أي استقطاعات جديدة مستجدة تم إدخالها على الفروق
        $newManualDeductions = [];
        $newManualDeductionsTotal = 0.0;
        if (! empty($validated['custom_deductions'])) {
            foreach ($validated['custom_deductions'] as $item) {
                $amt = round((float) ($item['amount'] ?? 0), 2);
                $name = trim($item['name'] ?? '');
                if ($amt > 0 && ! empty($name)) {
                    $newManualDeductions[] = [
                        'name' => $name,
                        'amount' => $amt,
                        'notes' => trim($item['notes'] ?? ''),
                    ];
                    $newManualDeductionsTotal = (float) bcadd((string) $newManualDeductionsTotal, (string) $amt, 4);
                }
            }
        }
        $newManualDeductionsTotal = round($newManualDeductionsTotal, 2);

        if ($newManualDeductionsTotal >= $diffData['difference_due']) {
            return back()->withInput()->withErrors(['error' => 'إجمالي الاستقطاعات الجديدة (' . number_format($newManualDeductionsTotal, 2) . ' ج.م) يجب أن يكون أقل من إجمالي الفروق المستحقة (' . number_format($diffData['difference_due'], 2) . ' ج.م).']);
        }

        $netDifferenceDue = round((float) bcsub((string) $diffData['difference_due'], (string) $newManualDeductionsTotal, 4), 2);
        $adjustmentRef = 'ADJ-CLM-'.$claim->id.'-'.date('YmdHis');

        $adjustmentClaim = DB::transaction(function () use ($claim, $validated, $settlementDate, $diffData, $adjustmentRef, $newManualDeductions, $newManualDeductionsTotal, $netDifferenceDue) {
            $postCalcResult = $diffData['new_calculation']['result'] ?? [];
            $postCalcData = $diffData['new_calculation']['data'] ?? [];
            $postSalDet = $diffData['post_salary_details'] ?? ($postCalcData['salary_details'] ?? []);

            // لقطة نتيجة الفروق: الاستحقاق الإجمالي هو إجمالي الفروق، والاستقطاعات تقتصر حصراً على الاستقطاعات المستجدة على الفروق
            $adjustmentResult = [
                'final_benefit' => $diffData['difference_due'],
                'base_benefit' => $diffData['difference_due'],
                'loan_deductions' => 0.0,
                'loan_settlement' => null,
                'secondment_deductions' => 0.0,
                'secondment_settlement' => null,
                'manual_deductions' => $newManualDeductions,
                'manual_deductions_total' => $newManualDeductionsTotal,
                'total_deductions' => $newManualDeductionsTotal,
                'net_benefit' => $netDifferenceDue,
                'case_title' => 'تسوية فروق ميزة تأمينية (BEN-ADJ-01)',
                'rule_applied' => $postCalcResult['rule_applied'] ?? 'قرار 548 لسنة 1994',
                'breakdown_text' => 'فروق إعادة احتساب الميزة بالأجر المستحدث بموجب قرار الرقابة المالية بعد خصم ما تم تسويته بالمطالبة الأصلية ككتلة واحدة',
                'detailed_breakdown' => $postCalcResult['detailed_breakdown'] ?? [],
                'calculation_details' => $postCalcResult['calculation_details'] ?? [],
            ];

            $retroEntSummary = [
                'is_eligible' => true,
                'pre_amendment_salary' => $diffData['pre_amendment_salary'] ?? null,
                'post_amendment_salary' => $diffData['post_amendment_salary'] ?? null,
                'post_amendment_decision' => $postSalDet['decision_number'] ?? null,
                'post_amendment_approval_date' => $postSalDet['approval_date'] ?? null,
                'pre_amendment_net' => $diffData['original_paid_amount'] ?? 0,
                'post_amendment_gross' => $diffData['new_calculated_amount'] ?? 0,
                'post_amendment_net' => $diffData['new_calculated_amount'] ?? 0,
                'difference_due' => $diffData['difference_due'] ?? 0,
                'adjustment_deductions_total' => $newManualDeductionsTotal,
                'net_difference_due' => $netDifferenceDue,
            ];

            $created = BenefitClaim::create([
                'member_id' => $claim->member_id,
                'claim_type' => 'adjustment',
                'parent_claim_id' => $claim->id,
                'case_type' => $claim->case_type,
                'reason' => $validated['reason'],
                'settlement_date' => $settlementDate,
                'status' => 'submitted',
                'created_by' => auth()->id(),
                'calculated_amount' => $netDifferenceDue,
                'rule_version' => $claim->rule_version,
                'bylaw_version_id' => $claim->bylaw_version_id,
                'actuarial_study_id' => $claim->actuarial_study_id,
                'exit_age_table_version' => $claim->exit_age_table_version,
                'adjustment_reason' => $validated['reason'],
                'adjustment_ref' => $adjustmentRef,
                'historical_entry_mode' => false,
                'calculation_snapshot' => array_merge($diffData, [
                    'adjustment_deductions' => $newManualDeductions,
                    'adjustment_deductions_total' => $newManualDeductionsTotal,
                    'net_difference_due' => $netDifferenceDue,
                ]),
                'review_notes' => $validated['review_notes'] ?? null,
                'snapshot' => [
                    'claim_type' => 'adjustment',
                    'parent_claim_id' => $claim->id,
                    'adjustment_ref' => $adjustmentRef,
                    'retroactive_entitlement' => $retroEntSummary,
                    'member' => [
                        'id' => $claim->member->id,
                        'name' => $claim->member->name,
                        'national_id' => $claim->member->national_id,
                    ],
                    'reason' => $validated['reason'],
                    'settlement_date' => $settlementDate->toDateString(),
                    'difference_summary' => [
                        'original_paid' => $diffData['original_paid_amount'],
                        'previous_adjustments_total' => $diffData['previous_adjustments_total'] ?? 0,
                        'new_calculated' => $diffData['new_calculated_amount'],
                        'gross_difference' => $diffData['difference_due'],
                        'adjustment_deductions_total' => $newManualDeductionsTotal,
                        'adjustment_deductions' => $newManualDeductions,
                        'difference_due' => $netDifferenceDue,
                    ],
                    'parent_settlement_breakdown' => $diffData['parent_settlement_breakdown'] ?? [],
                    'result' => $adjustmentResult,
                    'data' => $postCalcData,
                ],
            ]);

            \App\Models\AuditLog::create([
                'user_id' => auth()->id(),
                'action' => 'create_benefit_adjustment_claim',
                'route_name' => 'benefits.claims.adjustments.store',
                'method' => 'POST',
                'ip_address' => request()->ip(),
                'auditable_type' => BenefitClaim::class,
                'auditable_id' => $created->id,
                'metadata' => [
                    'parent_claim_id' => $claim->id,
                    'difference_amount' => $diffData['difference_due'],
                    'reason' => $validated['reason'],
                ],
            ]);

            return $created;
        });

        return redirect()->route('benefits.claims.show', $adjustmentClaim)->with('success', 'تم إنشاء مطالبة تسوية الفروق بنجاح وإحالتها لدورة الاعتماد والصرف دون المساس بالمطالبة الأصلية.');
    }

    /**
     * شاشة حصر ومتابعة فروق قرارات الرقابة المالية بالأثر الرجعي (اللائحة وأوعية الأجور)
     */
    public function retroactiveDifferences(Request $request): View
    {
        abort_unless(auth()->user()->can('benefits.view') || auth()->user()->hasRole('super_admin'), 403, 'غير مصرح لك.');

        $retroactiveVersions = BylawVersion::whereNotNull('approval_date')
            ->whereNotNull('effective_from')
            ->whereColumn('approval_date', '>', 'effective_from')
            ->orderByDesc('version_no')
            ->get();

        $retroactiveSalaryUpdates = SalaryUpdate::whereNotNull('approval_date')
            ->whereNotNull('effective_date')
            ->whereColumn('approval_date', '>', 'effective_date')
            ->orderByDesc('approval_date')
            ->get();

        $selectedVersionId = $request->input('bylaw_version_id');
        $selectedSalaryUpdateId = $request->input('salary_update_id');

        $selectedVersion = null;
        $selectedSalaryUpdate = null;

        if ($selectedSalaryUpdateId) {
            $selectedSalaryUpdate = SalaryUpdate::find($selectedSalaryUpdateId);
        } elseif ($selectedVersionId) {
            $selectedVersion = BylawVersion::find($selectedVersionId);
        } elseif ($retroactiveVersions->isNotEmpty()) {
            $selectedVersion = $retroactiveVersions->first();
        } elseif ($retroactiveSalaryUpdates->isNotEmpty()) {
            $selectedSalaryUpdate = $retroactiveSalaryUpdates->first();
        }

        $eligibleClaims = collect();
        $totalOriginal = 0;
        $totalDifference = 0;
        $windowFrom = null;
        $windowTo = null;
        $evalApprovalDate = null;

        if ($selectedVersion && $selectedVersion->approval_date) {
            $windowFrom = $selectedVersion->effective_from->format('Y-m-d');
            $windowTo = $selectedVersion->approval_date->format('Y-m-d');
            $evalApprovalDate = $selectedVersion->approval_date;
        } elseif ($selectedSalaryUpdate && $selectedSalaryUpdate->approval_date && $selectedSalaryUpdate->effective_date) {
            $windowFrom = Carbon::parse($selectedSalaryUpdate->effective_date)->format('Y-m-d');
            $windowTo = Carbon::parse($selectedSalaryUpdate->approval_date)->format('Y-m-d');
            $evalApprovalDate = Carbon::parse($selectedSalaryUpdate->approval_date);
        }

        if ($windowFrom && $windowTo && $evalApprovalDate) {
            $eligibleClaims = BenefitClaim::with(['member', 'adjustmentClaims', 'voucher'])
                ->where('claim_type', 'original')
                ->whereIn('status', ['approved', 'paid'])
                ->whereBetween('settlement_date', [$windowFrom, $windowTo])
                ->orderBy('settlement_date', 'asc')
                ->get();

            $calcService = app(BenefitCalculationService::class);

            foreach ($eligibleClaims as $claim) {
                $diffData = $calcService->calculateAdjustmentDifferenceForClaim($claim, $evalApprovalDate);
                $claim->setAttribute('retro_diff_data', $diffData);
                $totalOriginal += (float) $diffData['original_paid_amount'];
                $totalDifference += (float) $diffData['difference_due'];
            }
        }

        return view('benefits.claims.retroactive', compact(
            'retroactiveVersions',
            'retroactiveSalaryUpdates',
            'selectedVersion',
            'selectedSalaryUpdate',
            'windowFrom',
            'windowTo',
            'eligibleClaims',
            'totalOriginal',
            'totalDifference'
        ));
    }
}
