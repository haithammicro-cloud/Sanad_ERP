<?php

namespace App\Services;

use App\Exceptions\ContributionRateMissingException;
use App\Exceptions\ExitAgePercentageMissingException;
use App\Models\ActuarialStudy;
use App\Models\Loan;
use App\Models\Member;
use App\Services\PensionableWageRuleService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class BenefitCalculationService
{
    public function __construct(
        protected ?FundConfigService $fundConfig = null
    ) {
        $this->fundConfig = $this->fundConfig ?? app(FundConfigService::class);
    }

    /**
     * استرجاع نسبة رد الاشتراكات عند الاستقالة أو الخروج وفق الدراسة الاكتوارية السارية أو اللائحة (T-17)
     */
    public function getResignationRefundPercentage(?ActuarialStudy $study = null, ?Carbon $settlementDate = null): float
    {
        if ($study && $study->resignation_refund_percentage !== null) {
            return (float) $study->resignation_refund_percentage;
        }

        $date = $settlementDate ?? now();

        return (float) $this->fundConfig->ruleAsOf('resignation_refund_percentage', $date);
    }

    /**
     * استرجاع حد مدة الخدمة القصيرة (الافتراضي 5 سنوات) كقاعدة لائحية سارية في تاريخ التسوية (T-19)
     */
    public function getShortServiceThresholdYears(?ActuarialStudy $study = null, ?Carbon $settlementDate = null): float
    {
        $date = $settlementDate ?? ($study?->effective_from ?? now());

        return (float) $this->fundConfig->ruleAsOf('short_service_threshold_years', $date);
    }

    /**
     * احتساب الميزة التأمينية الكاملة للعضو مع تطبيق كافة القواعد اللائحية وتسوية القروض
     */
    public function calculateForMember(Member $member, Carbon $settlementDate, string $reason, array $options = []): array
    {
        $totalSubscriptionMonths = $this->completedSubscriptionMonths($member, $settlementDate);
        $excludedMonths = max(0, (int) ($options['excluded_service_months'] ?? 0));
        $exclusionReason = ! empty($options['service_exclusion_reason']) ? trim((string) $options['service_exclusion_reason']) : null;

        // صافي شهور الاشتراك المعتمدة بعد استبعاد أي مدد مسقطة بقرارات رسمية (مثل عقوبة حبس / انقطاع)
        $actualMonths = max(0, $totalSubscriptionMonths - $excludedMonths);
        $actualYears = round((float) ($actualMonths / 12), 4);
        $previousMonths = $this->eligiblePreviousServiceMonths($member);
        $previousYears = $this->eligiblePreviousServiceYears($member);
        $totalContributions = (float) $member->subscriptions()->where('is_paid', true)->sum('subscription_amount');

        // 1. تحديد الدراسة الاكتوارية السارية في تاريخ انتهاء الخدمة / التسوية (T-29)
        $study = $options['study'] ?? $this->fundConfig->actuarialStudyAsOf($settlementDate);

        $caseType = $options['case_type'] ?? $this->resolveCaseType($reason, $actualYears, $settlementDate, $study);

        // 2. تحديد الأجر المعتمد وفق محرك قواعد وعاء الأجر التأميني وتاريخ تنفيذ صرف الميزة
        $applyRetroactiveAmendments = ! empty($options['apply_retroactive_amendments']);
        $rawDisbursementDate = $options['disbursement_date']
            ?? ($options['historical_first_disbursed_at']
            ?? ($options['historical_check_date'] ?? null));

        if (! empty($rawDisbursementDate) && ! $applyRetroactiveAmendments) {
            // تاريخ تنفيذ صرف الميزة الفعلي هو الحد الزمني الحاكم لاعتماد الأجر والقرارات الرقابية وقت الصرف الأصلي
            $approvalDate = Carbon::parse($rawDisbursementDate)->endOfDay();
        } elseif (isset($options['approval_date']) && $options['approval_date'] !== '') {
            $approvalDate = Carbon::parse($options['approval_date']);
        } elseif ($applyRetroactiveAmendments) {
            $approvalDate = $settlementDate->gt(now()) ? $settlementDate->copy() : now();
        } else {
            $approvalDate = $settlementDate->copy();
        }

        $wageRuleService = app(PensionableWageRuleService::class);
        $pensionableWage = $wageRuleService->resolvePensionableWage($member, $settlementDate, $study, null, $approvalDate);
        $salaryResolution = $this->resolveSalaryForStudy($member, $study, $settlementDate, $approvalDate);
        $salaryDetails = $pensionableWage['breakdown']['salary_details'] ?? $member->activeSalaryDetailsAsOf($settlementDate, $approvalDate);

        // اعتماد وعاء الأجر المحسوب من المحرك اللائحي (أو الأجر الممرر صراحة في مطالبات تسوية الفروق)
        if (isset($options['override_basic_salary']) && (float) $options['override_basic_salary'] > 0) {
            $basicSalary = (float) $options['override_basic_salary'];
        } else {
            $basicSalary = $pensionableWage['wage'];
        }
        $salaryResolution['pensionable_wage_rule'] = $pensionableWage;

        $exitAge = $member->birth_date ? (int) $member->birth_date->diffInYears($settlementDate) : 0;

        $data = [
            'basic_salary' => $basicSalary,
            'total_subscription_months' => $totalSubscriptionMonths,
            'excluded_service_months' => $excludedMonths,
            'service_exclusion_reason' => $exclusionReason,
            'actual_months' => $actualMonths,
            'actual_years' => $actualYears,
            'previous_months' => $previousMonths,
            'previous_years' => $previousYears,
            'exit_age' => $exitAge,
            'total_contributions' => $totalContributions,
            'case_type' => $caseType,
            'reason' => $reason,
            'is_founder' => (bool) $member->is_founder,
            'settlement_date' => $settlementDate->format('Y-m-d'),
            'disbursement_date' => ! empty($rawDisbursementDate) ? Carbon::parse($rawDisbursementDate)->format('Y-m-d') : null,
            'approval_date_limit' => $approvalDate->format('Y-m-d'),
            'salary_details' => $salaryDetails,
            'study' => $study,
        ];

        $calculatedResult = $this->calculate($data);

        // =========================================================================
        // 3. تسوية القروض النشطة: سداد بفائدة أو سداد بدون فائدة (بند 5 و 6 بالدليل)
        // =========================================================================
        $loanSettlementType = $options['loan_settlement_type'] ?? 'without_interest'; // without_interest | with_interest | custom_exemption | none

        $activeLoans = Loan::where('member_id', $member->id)
            ->where('status', 'active')
            ->with(['installments' => function ($q) {
                $q->whereIn('status', ['pending', 'delayed'])->orderBy('due_date')->orderBy('installment_number');
            }])->get();

        $activeLoansCount = $activeLoans->count();
        $allUnpaidInstallments = collect();
        foreach ($activeLoans as $loan) {
            foreach ($loan->installments as $inst) {
                $allUnpaidInstallments->push($inst);
            }
        }
        $totalRemainingMonths = $allUnpaidInstallments->count();

        $unpaidPrincipal = (float) $allUnpaidInstallments->sum('principal_amount');
        $totalFutureInterest = (float) $allUnpaidInstallments->sum('interest_amount');
        $delayPenalties = (float) $allUnpaidInstallments->sum('delay_penalty');
        $contractualLoanBalance = round($unpaidPrincipal + $totalFutureInterest + $delayPenalties, 2);

        $loanDeduction = 0.0;
        $chargedInterest = 0.0;
        $waivedInterest = 0.0;
        $exemptMonths = 0;
        $interestPaidMonths = 0;
        $notesText = 'لا توجد قروض نشطة على العضو.';

        if (isset($options['manual_loan_deduction']) && is_numeric($options['manual_loan_deduction']) && (float) $options['manual_loan_deduction'] > 0) {
            $loanDeduction = round((float) $options['manual_loan_deduction'], 2);
            $loanSettlementType = 'manual';
            $notesText = 'تم تحديد خصم مديونية القرض/السلفة يدوياً بمبلغ ' . number_format($loanDeduction, 2) . ' ج.م';
        } elseif ($activeLoansCount > 0) {
            if (isset($options['loan_exempt_months']) && $options['loan_exempt_months'] !== '' && $options['loan_exempt_months'] !== null) {
                $exemptMonths = max(0, min($totalRemainingMonths, (int) $options['loan_exempt_months']));
                $interestPaidMonths = max(0, $totalRemainingMonths - $exemptMonths);
                $loanSettlementType = 'custom_exemption';

                $chargedInterest = round((float) $allUnpaidInstallments->take($interestPaidMonths)->sum('interest_amount'), 2);
                $waivedInterest = round((float) $allUnpaidInstallments->slice($interestPaidMonths)->sum('interest_amount'), 2);
                $loanDeduction = round($unpaidPrincipal + $chargedInterest + $delayPenalties, 2);
                $notesText = "تم إعفاء العضو من فوائد {$exemptMonths} شهر، وسداد الفائدة عن {$interestPaidMonths} شهر، وسداد كامل أصل القرض والغرامات.";
            } elseif ($loanSettlementType === 'with_interest') {
                // سداد بفائدة: إجمالي الرصيد التعاقدي المتبقي (أصل + فوائد مستقبلية + غرامات)
                $exemptMonths = 0;
                $interestPaidMonths = $totalRemainingMonths;
                $chargedInterest = round($totalFutureInterest, 2);
                $waivedInterest = 0.0;
                $loanDeduction = $contractualLoanBalance;
                $notesText = 'تم اختيار السداد بفائدة كاملة (خصم كامل الرصيد التعاقدي شاملاً الفوائد المستقبلية).';
            } elseif ($loanSettlementType === 'without_interest') {
                // سداد بدون فائدة: أصل القرض المتبقي فقط + غرامات التأخير (إسقاط الفوائد المستقبلية غير المكتسبة)
                $exemptMonths = $totalRemainingMonths;
                $interestPaidMonths = 0;
                $chargedInterest = 0.0;
                $waivedInterest = round($totalFutureInterest, 2);
                $loanDeduction = round($unpaidPrincipal + $delayPenalties, 2);
                $notesText = 'تم اختيار السداد بدون فائدة (خصم أصل القرض والغرامات وإسقاط كامل الفوائد المستقبلية).';
            } else {
                // عدم الخصم من الميزة
                $exemptMonths = 0;
                $interestPaidMonths = 0;
                $chargedInterest = 0.0;
                $waivedInterest = 0.0;
                $loanDeduction = 0.0;
                $notesText = 'لم يتم خصم مديونية القرض من الميزة التأمينية.';
            }
        }

        // =========================================================================
        // 4. تسوية صافي متأخرات الإجازة بدون مرتب / الإعارة / متأخرات الاشتراكات
        // =========================================================================
        $unpaidSecondment = (float) ($options['unpaid_secondment_contributions'] ?? 0.0);
        $autoLeaveTypes = [];
        if (Schema::hasTable('member_unpaid_leaves')) {
            $unpaidLeavesQuery = DB::table('member_unpaid_leaves')
                ->where('member_id', $member->id)
                ->whereIn('payment_status', ['unpaid', 'partially_paid']);
            $autoLeaveTypes = $unpaidLeavesQuery->pluck('leave_type')->filter()->unique()->values()->all();
            if (! isset($options['unpaid_secondment_contributions'])) {
                $unpaidSecondment = (float) $unpaidLeavesQuery->sum('remaining_amount');
            }
        }

        $secondmentDeductionType = trim((string) ($options['secondment_deduction_type'] ?? ''));
        $customSecondmentLabel = trim((string) ($options['secondment_deduction_label'] ?? ''));
        $secondmentDeductionLabel = match ($secondmentDeductionType) {
            'unpaid_leave' => 'صافي متأخرات إجازة خاصة بدون مرتب (شاملاً غرامة التأخير وعائد الاستثمار)',
            'secondment' => 'صافي متأخرات إعارة (شاملاً غرامة التأخير وعائد الاستثمار)',
            'subscription_arrears' => 'صافي متأخرات اشتراكات شهرية سابقة',
            'custom' => $customSecondmentLabel !== '' ? $customSecondmentLabel : 'صافي متأخرات إجازة / إعارة / اشتراكات',
            default => $customSecondmentLabel !== ''
                ? $customSecondmentLabel
                : (! empty($autoLeaveTypes)
                    ? 'صافي متأخرات ('.implode(' / ', $autoLeaveTypes).') شاملاً غرامة التأخير وعائد الاستثمار'
                    : 'صافي متأخرات الإجازة بدون مرتب / الإعارة / الاشتراكات'),
        };

        if (array_key_exists('secondment_delay_interest_rate', $options)
            && $options['secondment_delay_interest_rate'] !== null
            && $options['secondment_delay_interest_rate'] !== ''
        ) {
            $secondmentInterestRate = (string) $options['secondment_delay_interest_rate'];
        } else {
            $secondmentInterestRate = (string) ($study?->secondment_delay_interest_rate ?? fund_rule('secondment_delay_interest_rate', '12.5'));
        }

        if ((float) $secondmentInterestRate <= 0) {
            $secondmentInterest = 0.0;
        } elseif (isset($options['secondment_delay_interest'])) {
            // BC-02: إلزام أي فائدة يدوية بعدم تجاوز السقف الحسابي النظامي
            $statutoryFraction = bcdiv($secondmentInterestRate, '100', 4);
            $maxAllowedInterest = round((float) bcmul((string) $unpaidSecondment, $statutoryFraction, 4), 2);
            $secondmentInterest = min((float) $options['secondment_delay_interest'], $maxAllowedInterest);
        } elseif (bccomp((string) $unpaidSecondment, '0', 4) > 0) {
            $rateFraction = bcdiv($secondmentInterestRate, '100', 4);
            $secondmentInterest = round((float) bcmul((string) $unpaidSecondment, $rateFraction, 4), 2);
        } else {
            $secondmentInterest = 0.0;
        }
        $totalSecondmentDeductions = round((float) bcadd((string) $unpaidSecondment, (string) $secondmentInterest, 4), 2);

        // =========================================================================
        // 5. فحص عتبة الخروج الجماعي وموافقة الهيئة (المادة 12 مكرر 3 و BEN-06)
        // =========================================================================
        $isMassExit = ($caseType === 'mass_exit') || ! empty($options['is_mass_exit']);

        // PENDING_LEGAL_CONFIRMATION: L-09 (إلغاء الرقم الوهمي 100 مليون واستخراج الأصول الفعلية من واقع الدفاتر المحاسبية)
        if (isset($options['fund_total_assets'])) {
            $fundTotalAssets = (float) $options['fund_total_assets'];
        } elseif ($isMassExit) {
            $fundTotalAssets = app(FundAssetsProvider::class)->getTotalAssetsAsOf($settlementDate, allowZero: false);
        } else {
            try {
                $fundTotalAssets = app(FundAssetsProvider::class)->getTotalAssetsAsOf($settlementDate, allowZero: true);
            } catch (\Throwable) {
                $fundTotalAssets = 0.0;
            }
        }

        $massExitThresholdRatio = (float) (($study?->mass_exit_threshold_percentage ?? fund_rule('mass_exit_threshold_percentage')) / 100);
        $claimRatioToAssets = $fundTotalAssets > 0 ? ($calculatedResult['final_benefit'] / $fundTotalAssets) : 0;
        $requiresAuthorityApproval = $isMassExit && ($claimRatioToAssets >= $massExitThresholdRatio);

        // =========================================================================
        // 6. الصافي النهائي المستحق للمستفيد بعد الاستقطاعات
        // =========================================================================
        $customDeductions = [];
        $manualDeductionsTotal = 0.0;
        if (! empty($options['custom_deductions']) && is_array($options['custom_deductions'])) {
            foreach ($options['custom_deductions'] as $item) {
                if (! is_array($item)) {
                    continue;
                }
                $itemName = trim($item['name'] ?? '');
                $itemAmount = round((float) ($item['amount'] ?? 0), 2);
                $itemNotes = trim($item['notes'] ?? '');
                if ($itemName !== '' && $itemAmount > 0) {
                    $customDeductions[] = [
                        'name' => $itemName,
                        'amount' => $itemAmount,
                        'notes' => $itemNotes,
                    ];
                    $manualDeductionsTotal = round((float) bcadd((string) $manualDeductionsTotal, (string) $itemAmount, 4), 2);
                }
            }
        }

        $totalDeductions = round((float) bcadd((string) bcadd((string) $loanDeduction, (string) $totalSecondmentDeductions, 4), (string) $manualDeductionsTotal, 4), 2);
        $netBenefit = round(max(0, (float) bcsub((string) $calculatedResult['final_benefit'], (string) $totalDeductions, 4)), 2);

        // دمج كافة تفاصيل التسوية اللائحية
        $calculatedResult['loan_deductions'] = round($loanDeduction, 2);
        $calculatedResult['secondment_deductions'] = round($totalSecondmentDeductions, 2);
        $calculatedResult['unpaid_secondment_principal'] = round($unpaidSecondment, 2);
        $calculatedResult['unpaid_secondment_interest'] = round($secondmentInterest, 2);
        $calculatedResult['manual_deductions'] = $customDeductions;
        $calculatedResult['manual_deductions_total'] = $manualDeductionsTotal;
        $calculatedResult['total_deductions'] = $totalDeductions;
        $calculatedResult['net_benefit'] = $netBenefit;
        $calculatedResult['study_name'] = $study ? $study->study_name : fund_name();
        $calculatedResult['study_number'] = $study ? $study->study_number : 14;
        $calculatedResult['salary_source'] = $salaryResolution['source'] ?? ($pensionableWage['formula_explanation'] ?? '');
        $calculatedResult['pensionable_wage_explanation'] = $pensionableWage['formula_explanation'] ?? '';
        $calculatedResult['salary_details'] = $salaryDetails;
        $calculatedResult['salary_reference_date'] = ! empty($salaryResolution['reference_date'])
            ? Carbon::parse($salaryResolution['reference_date'])->format('Y/m/d')
            : (! empty($pensionableWage['breakdown']['reference_date']) ? Carbon::parse($pensionableWage['breakdown']['reference_date'])->format('Y/m/d') : '');
        $calculatedResult['secondment_deduction_type'] = $secondmentDeductionType;
        $calculatedResult['secondment_deduction_label'] = $secondmentDeductionLabel;

        $actualDurationText = '';
        if ($member->join_date) {
            $diffA = $member->join_date->diff($settlementDate);
            $actualDurationText = "{$diffA->y} سنة و {$diffA->m} شهر و {$diffA->d} يوم ({$actualMonths} شهر)";
        }

        $prevDurationText = '';
        $prevMonthsCount = $previousMonths;
        if ($member->is_founder && $member->hiring_date) {
            $fundStartRaw = fund_rule('fund_start_date', '1994-06-01');
            $fundStart = $fundStartRaw ? Carbon::parse($fundStartRaw) : Carbon::parse('1994-06-01');
            $maxYears = (float) (fund_rule('past_service_max_years') ?: 20);
            $capStartRaw = fund_rule('past_service_cutoff_date');
            $capStart = $capStartRaw ? Carbon::parse($capStartRaw) : $fundStart->copy()->subYears((int) $maxYears);

            $prevStart = $member->hiring_date->lessThan($capStart) ? $capStart : $member->hiring_date;
            if ($prevStart->lessThan($fundStart)) {
                $prevEnd = $fundStart->copy()->subDay();
                $diffP = $prevStart->diff($prevEnd);
                $prevDurationText = "{$diffP->y} سنة و {$diffP->m} شهر و {$diffP->d} يوم ({$prevMonthsCount} شهر)";
            }
        }

        $calculatedResult['detailed_breakdown'] = [
            'actual_duration_text' => $actualDurationText,
            'total_subscription_months' => $totalSubscriptionMonths,
            'excluded_service_months' => $excludedMonths,
            'service_exclusion_reason' => $exclusionReason,
            'actual_months' => $actualMonths,
            'actual_factor' => $calculatedResult['actual_service_factor'] ?? 1.50,
            'actual_amount' => $calculatedResult['actual_service_benefit'] ?? 0.0,
            'previous_duration_text' => $prevDurationText,
            'previous_months' => $prevMonthsCount,
            'previous_factor' => $calculatedResult['previous_service_factor'] ?? 0.20,
            'previous_amount' => $calculatedResult['past_service_benefit'] ?? 0.0,
            'base_benefit' => $calculatedResult['base_benefit'] ?? 0.0,
        ];

        // تفاصيل القرض والسداد المعجل
        $calculatedResult['loan_settlement'] = [
            'has_active_loan' => ($activeLoansCount > 0 || $loanDeduction > 0),
            'loans_count' => $activeLoansCount,
            'settlement_type' => $loanSettlementType,
            'total_remaining_months' => $totalRemainingMonths,
            'exempt_months' => $exemptMonths,
            'interest_paid_months' => $interestPaidMonths,
            'unpaid_principal' => round($unpaidPrincipal, 2),
            'future_interest' => round($chargedInterest, 2), // الفوائد المحتسبة المسددة
            'total_future_interest' => round($totalFutureInterest, 2), // إجمالي الفوائد التعاقدية
            'waived_interest' => round($waivedInterest, 2), // الفوائد المعفاة
            'delay_penalties' => round($delayPenalties, 2),
            'contractual_balance' => $contractualLoanBalance,
            'deducted_amount' => round($loanDeduction, 2),
            'notes' => $notesText,
        ];

        // تفاصيل متأخرات الإعارة / الإجازة بدون مرتب / الاشتراكات
        $calculatedResult['secondment_settlement'] = [
            'deduction_type' => $secondmentDeductionType,
            'deduction_label' => $secondmentDeductionLabel,
            'delay_interest_rate' => (float) $secondmentInterestRate,
            'unpaid_contributions' => $unpaidSecondment,
            'delay_interest' => $secondmentInterest,
            'total_secondment_deduction' => $totalSecondmentDeductions,
        ];

        // تقييم الخروج الجماعي
        $calculatedResult['mass_exit_evaluation'] = [
            'is_mass_exit' => $isMassExit,
            'fund_total_assets' => $fundTotalAssets,
            'claim_ratio_to_assets' => round($claimRatioToAssets, 4),
            'claim_ratio_percentage' => round($claimRatioToAssets * 100, 2),
            'requires_authority_approval' => $requiresAuthorityApproval,
            'warning_message' => $requiresAuthorityApproval
                ? '⚠️ تنبيه رقابي (المادة 11): بلغت مستحقات الخروج الجماعي 20% فأكثر من أموال الصندوق؛ يتوقف الصرف لحين موافقة الهيئة وإعداد دراسة اكتوارية.'
                : null,
        ];

        // 7. فحص آلي لقرارات الرقابة المالية الصادرة لاحقاً بأثر رجعي وتوضيح استحقاق صرف فرق
        $calculatedResult['retroactive_entitlement'] = [
            'is_eligible' => false,
            'difference_due' => 0.0,
        ];

        if (empty($options['_skip_retro_check'])
            && ! $applyRetroactiveAmendments
            && ! (isset($options['override_basic_salary']) && (float) $options['override_basic_salary'] > 0)
        ) {
            $postApprovalLimit = $settlementDate->gt(now()) ? $settlementDate->copy() : now();
            if ($postApprovalLimit->gt($approvalDate)) {
                $postSalaryCheck = $member->activeSalaryDetailsAsOf($settlementDate, $postApprovalLimit);
                $hasNewerApprovedSalary = ((float) ($postSalaryCheck['salary'] ?? 0) > (float) $basicSalary)
                    || (($postSalaryCheck['salary_record_id'] ?? null) !== ($salaryDetails['salary_record_id'] ?? null));

                if ($hasNewerApprovedSalary) {
                    $postOptions = $options;
                    $postOptions['apply_retroactive_amendments'] = true;
                    $postOptions['approval_date'] = $postApprovalLimit->toDateString();
                    $postOptions['_skip_retro_check'] = true;

                    try {
                        $postCalc = $this->calculateForMember($member, $settlementDate, $reason, $postOptions);
                        $preGross = (float) ($calculatedResult['final_benefit'] ?? 0);
                        $preNet = (float) ($calculatedResult['net_benefit'] ?? 0);
                        $postGross = (float) ($postCalc['result']['final_benefit'] ?? $preGross);
                        $postNet = (float) ($postCalc['result']['net_benefit'] ?? $preNet);
                        $postWage = (float) ($postCalc['data']['basic_salary'] ?? $basicSalary);
                        $netDiff = round(max(0.0, (float) bcsub((string) $postNet, (string) $preNet, 4)), 2);
                        $grossDiff = round(max(0.0, (float) bcsub((string) $postGross, (string) $preGross, 4)), 2);

                        $histDisbursed = isset($options['historical_disbursed_amount']) && (float) $options['historical_disbursed_amount'] > 0
                            ? round((float) $options['historical_disbursed_amount'], 2)
                            : null;

                        if ($histDisbursed !== null && $histDisbursed > 0) {
                            $differenceDue = round(max(0.0, (float) bcsub((string) $postNet, (string) $histDisbursed, 4)), 2);
                            $forensicVariance = round((float) bcsub((string) $histDisbursed, (string) $preNet, 4), 2);
                        } else {
                            $differenceDue = $netDiff;
                            $forensicVariance = 0.0;
                        }

                        if ($differenceDue > 0 || $netDiff > 0 || $grossDiff > 0) {
                            $postSalDet = $postCalc['result']['salary_details'] ?? $postSalaryCheck;
                            $calculatedResult['retroactive_entitlement'] = [
                                'is_eligible' => true,
                                'pre_amendment_salary' => round((float) $basicSalary, 2),
                                'pre_amendment_salary_title' => $salaryDetails['title'] ?? ($calculatedResult['salary_source'] ?? null),
                                'pre_amendment_decision' => $salaryDetails['decision_number'] ?? null,
                                'pre_amendment_approval_date' => $salaryDetails['approval_date'] ?? null,
                                'post_amendment_salary' => round($postWage, 2),
                                'post_amendment_salary_title' => $postSalDet['title'] ?? ($postCalc['result']['salary_source'] ?? null),
                                'post_amendment_decision' => $postSalDet['decision_number'] ?? null,
                                'post_amendment_effective_from' => $postSalDet['effective_from'] ?? null,
                                'post_amendment_approval_date' => $postSalDet['approval_date'] ?? null,
                                'pre_amendment_gross' => round($preGross, 2),
                                'pre_amendment_net' => round($preNet, 2),
                                'post_amendment_gross' => round($postGross, 2),
                                'post_amendment_net' => round($postNet, 2),
                                'gross_difference_due' => $grossDiff,
                                'difference_due' => $differenceDue,
                                'difference_tafqeet' => TafqeetService::inWords($differenceDue),
                                'historical_disbursed_amount' => $histDisbursed,
                                'historical_disbursed_at' => $options['historical_first_disbursed_at'] ?? null,
                                'historical_first_check_number' => $options['historical_first_check_number'] ?? null,
                                'forensic_variance' => $forensicVariance,
                                'post_calculation' => [
                                    'data' => $postCalc['data'],
                                    'result' => collect($postCalc['result'])->except(['retroactive_entitlement'])->all(),
                                ],
                            ];
                        }
                    } catch (\Throwable) {
                        // الإبقاء على النتيجة الأساسية عند تعذر التقييم المقارن
                    }
                }
            }
        }

        return [
            'data' => $data,
            'result' => $calculatedResult,
            'case_type' => $caseType,
            'study' => $study,
            'salary_resolution' => $salaryResolution,
            'pensionable_wage' => $pensionableWage,
        ];
    }

    /**
     * حساب الميزة التأمينية الأساسية والنهائية وفق نصوص اللائحة المعتمدة لعام 2026
     */
    public function calculate(array $data): array
    {
        $basicSalary = (float) $data['basic_salary'];
        $actualYears = (float) $data['actual_years'];
        $previousYears = (float) ($data['previous_years'] ?? 0);
        $actualMonthsCount = isset($data['actual_months']) ? (int) $data['actual_months'] : (int) round($actualYears * 12);
        $prevMonthsCount = isset($data['previous_months']) ? (int) $data['previous_months'] : (int) round($previousYears * 12);
        $exitAge = (int) ($data['exit_age'] ?? 0);
        $totalContributions = (float) ($data['total_contributions'] ?? 0);
        $caseType = $data['case_type'];
        $isFounder = (bool) ($data['is_founder'] ?? false);

        // جلب الدراسة من المدخلات إن وجدت، أو استدعاؤها بناءً على تاريخ التسوية (T-29)
        $study = $data['study'] ?? null;
        if (! $study && isset($data['settlement_date'])) {
            $study = $this->fundConfig->actuarialStudyAsOf($data['settlement_date']);
        }

        $settlementDate = isset($data['settlement_date']) ? Carbon::parse($data['settlement_date']) : now();

        // تحديد معاملات الخدمة الفعلية والسابقة وفق الدراسة المنطبقة أو القواعد اللائحية النشطة
        $actualFactor = $study ? (float) $study->actual_service_factor : (float) fund_rule('actual_service_factor');
        $previousFactor = $study ? (float) $study->credited_service_factor : (float) fund_rule('previous_service_factor');
        $studyName = $study ? $study->study_name : fund_name();
        $refundPct = $this->getResignationRefundPercentage($study, $settlementDate);
        $shortServiceThreshold = $this->getShortServiceThresholdYears($study, $settlementDate);

        $previousYears = $isFounder ? $previousYears : 0;
        $prevMonthsCount = $isFounder ? $prevMonthsCount : 0;

        // حساب الميزة الأساسية بالأشهر مباشرة لضمان أعلى دقة اكتوارية وتجنب تآكل القروش الناتج عن اختصار الكسور
        $actualEntitledMonths = bcdiv(bcmul((string) $actualMonthsCount, (string) $actualFactor, 8), '12', 8);
        $actualServiceBenefit = round((float) bcmul((string) $basicSalary, $actualEntitledMonths, 8), 2);

        if ($isFounder && $prevMonthsCount > 0) {
            $pastEntitledMonths = bcdiv(bcmul((string) $prevMonthsCount, (string) $previousFactor, 8), '12', 8);
            $pastServiceBenefit = round((float) bcmul((string) $basicSalary, $pastEntitledMonths, 8), 2);
        } else {
            $pastServiceBenefit = 0.0;
        }

        $baseBenefit = round((float) bcadd((string) $actualServiceBenefit, (string) $pastServiceBenefit, 4), 2);

        $finalBenefit = 0.0;
        $caseTitle = '';
        $ruleApplied = '';
        $breakdownText = '';
        $legalText = '';
        $calculationDetails = null;

        switch ($caseType) {
            case 'retirement':
                $finalBenefit = $baseBenefit;
                $caseTitle = 'انتهاء الخدمة ببلوغ سن التقاعد القانونية (المادة 10 / بند 3.1)';
                $breakdownText = "الميزة الأساسية = أجر الاشتراك ({$basicSalary}) × [({$actualFactor} × {$actualYears} سنة فعلي) + ({$previousFactor} × {$previousYears} سنة سابقة للمؤسس)] = ".number_format($baseBenefit, 2).' ج.م.';
                $legalText = "يستحق العضو الميزة الأساسية الناتجة عن سنوات الاشتراك الفعلي والخدمة السابقة كاملة دون تطبيق نسبة سن الخروج وفق أحكام ({$studyName}).";
                $ruleApplied = "تقاعد قانوني: الميزة الأساسية كاملة وفق ({$studyName}) بمعدل {$actualFactor} شهر/سنة فعلي و {$previousFactor} شهر/سنة اعتباري.";
                $calculationDetails = [
                    'type' => 'retirement',
                    'title' => 'الميزة التأمينية لبلوغ سن التقاعد القانوني (المادة 8 بند 1)',
                    'method_1' => [
                        'title' => 'المعادلة الأساسية المعتمدة (استحقاق كامل بنسبة 100%)',
                        'law_ref' => 'المادة (8) بند (1) من القرار 548 لسنة 1994',
                        'amount' => $baseBenefit,
                        'steps' => [
                            "مدة الاشتراك الفعلي ({$actualYears} سنة - {$actualMonthsCount} شهر) × معامل الخدمة الفعلية ({$actualFactor} شهر/سنة) = " . number_format($actualServiceBenefit, 2) . ' ج.م.',
                            ($previousYears > 0 ? "مدة الخدمة السابقة للمؤسس ({$previousYears} سنة - {$prevMonthsCount} شهر) × معامل الخدمة السابقة ({$previousFactor} شهر/سنة) = " . number_format($pastServiceBenefit, 2) . ' ج.م.' : 'لا توجد خدمة سابقة قبل التأسيس.'),
                            'المستحق بالكامل دون تطبيق أي نسبة تخفيض لسن الخروج = ' . number_format($baseBenefit, 2) . ' ج.م.',
                        ],
                    ],
                    'winner' => 'method_1',
                    'winner_amount' => $finalBenefit,
                    'winner_title' => 'الميزة الأساسية الكاملة بنسبة 100%',
                    'winner_reason' => 'يستحق العضو الميزة الأساسية كاملة بنسبة 100% دون أي تخفيض بسن الخروج لبلوغه سن التقاعد القانوني (المادة 8 بند 1).',
                ];
                break;

            case 'death_disability':
                $minMonths = $study ? (int) $study->min_death_disability_months : (int) fund_rule('min_death_disability_months');
                $minLimit = round((float) bcmul((string) $minMonths, (string) $basicSalary, 4), 2);
                $finalBenefit = max($baseBenefit, $minLimit);
                $caseTitle = 'الوفاة أو العجز الكلي المستديم المنهي للخدمة (المادة 10 / بند 3.2)';
                $ruleApplied = "وفاة أو عجز كلي: الأكبر بين الميزة الأساسية وفق ({$studyName}) وحد أدنى {$minMonths} أشهر من أجر الاشتراك.";
                $breakdownText = 'المعادلة الأساسية ('.number_format($baseBenefit, 2).' ج.م) مقارنة بالحد الأدنى ('.number_format($minLimit, 2)." ج.م = {$minMonths} أشهر × أجر الاشتراك). المستحق: ".number_format($finalBenefit, 2).' ج.م.';
                $legalText = 'تطبق المعادلة الأساسية على ألا تقل الميزة عن أجر 10 أشهر. وتصرف للمستفيدين بإقرار العضو أو الورثة الشرعيين وفق المادة 11.';
                $calculationDetails = [
                    'type' => 'death_disability',
                    'title' => "مقارنة الميزة الأساسية مع الحد الأدنى القانوني ({$minMonths} أشهر) (المادة 8 بند 2)",
                    'method_1' => [
                        'title' => 'الحسبة الأولى: المعادلة الأساسية بسنوات الخدمة والأجر',
                        'law_ref' => 'المادة (8) بند (1) من القرار 548 لسنة 1994',
                        'amount' => $baseBenefit,
                        'steps' => [
                            "المعادلة الأساسية = أجر الاشتراك (" . number_format($basicSalary, 2) . " ج.م) × [({$actualFactor} × {$actualYears} سنة فعلي) + ({$previousFactor} × {$previousYears} سنة مؤسس)] = " . number_format($baseBenefit, 2) . " ج.م.",
                        ],
                    ],
                    'method_2' => [
                        'title' => "الحسبة الثانية: الحد الأدنى القانوني الإلزامي ({$minMonths} أشهر)",
                        'law_ref' => 'المادة (8) بند (2) من القرار 548 لسنة 1994',
                        'min_months' => $minMonths,
                        'amount' => $minLimit,
                        'steps' => [
                            "الحد الأدنى القانوني = {$minMonths} أشهر × أجر الاشتراك (" . number_format($basicSalary, 2) . " ج.م) = " . number_format($minLimit, 2) . " ج.م.",
                        ],
                    ],
                    'winner' => ($baseBenefit >= $minLimit) ? 'method_1' : 'method_2',
                    'winner_amount' => $finalBenefit,
                    'winner_title' => ($baseBenefit >= $minLimit) ? 'الحسبة الأولى (المعادلة الأساسية)' : 'الحسبة الثانية (الحد الأدنى القانوني)',
                    'winner_reason' => ($baseBenefit >= $minLimit)
                        ? "المعادلة الأساسية (" . number_format($baseBenefit, 2) . " ج.م) تجاوزت الحد الأدنى القانوني (" . number_format($minLimit, 2) . " ج.م) وتُصرف بالكامل دون تخفيض."
                        : "تم رفع الاستحقاق إلى الحد الأدنى القانوني الإلزامي مقرر اللائحة (" . number_format($minLimit, 2) . " ج.م = {$minMonths} أشهر) تطبيقاً لصريح نص المادة 8 بند 2.",
                ];
                break;

            case 'partial_disability':
                $minMonths = $study ? (int) $study->min_death_disability_months : (int) fund_rule('min_death_disability_months');
                $minLimit = round((float) bcmul((string) $minMonths, (string) $basicSalary, 4), 2);
                $totalDisabilityBenefit = max($baseBenefit, $minLimit);
                $halfDeathBenefit = round((float) bcmul((string) $totalDisabilityBenefit, '0.5', 4), 2);

                $isOverThreshold = ($actualYears >= $shortServiceThreshold);
                $agePercentage = 0.0;
                $benefitByAge = 0.0;
                $refundRatio = bcdiv((string) $refundPct, '100', 4);
                $refundLimit = round((float) bcmul($refundRatio, (string) $totalContributions, 4), 2);

                if (! $isOverThreshold) {
                    $exitBenefit = $refundLimit;
                } else {
                    $agePercentage = $this->getAgeExitPercentage($exitAge);
                    $benefitByAge = round((float) bcmul((string) $baseBenefit, (string) $agePercentage, 4), 2);
                    $exitBenefit = $this->calculateExitAbove5($baseBenefit, $exitAge, $totalContributions, $basicSalary, $study, $settlementDate);
                }

                $finalBenefit = max($halfDeathBenefit, $exitBenefit);
                $caseTitle = 'العجز الجزئي المستديم (المادة 10 / بند 3.3)';
                $ruleApplied = 'عجز جزئي: يؤدى للعضو الأفضل بين 50% من ميزة العجز الكلي ('.number_format($halfDeathBenefit, 2).' ج.م) وميزة الخروج المنطبقة ('.number_format($exitBenefit, 2).' ج.م).';
                $breakdownText = '50% من ميزة العجز الكلي = '.number_format($halfDeathBenefit, 2).' ج.م | ميزة الخروج المنطبقة = '.number_format($exitBenefit, 2).' ج.م. الأفضل للعضو: '.number_format($finalBenefit, 2).' ج.م.';
                $legalText = 'يؤدى للعضو 50% من الميزة المستحقة في حالة العجز الكلي المستديم أو يعامل وفق معاملة الخروج الأخرى المنطبقة، أيهما أفضل (المادة 10).';

                $calculationDetails = [
                    'type' => 'partial_disability',
                    'title' => 'مقارنة الحسبتين اللائحيتين لحالة العجز الجزئي المستديم (المادتان 8 بند 3 و 9)',
                    'method_1' => [
                        'title' => 'الحسبة الأولى: 50% من ميزة العجز الكلي المستديم',
                        'law_ref' => 'المادة (8) بند (3) من القرار 548 لسنة 1994',
                        'base_benefit' => $baseBenefit,
                        'min_months' => $minMonths,
                        'min_limit' => $minLimit,
                        'total_disability_benefit' => $totalDisabilityBenefit,
                        'rate' => 0.50,
                        'amount' => $halfDeathBenefit,
                        'steps' => [
                            "ميزة العجز الكلي = الأكبر بين الميزة الأساسية (" . number_format($baseBenefit, 2) . " ج.م) والحد الأدنى القانوني (" . number_format($minLimit, 2) . " ج.م = {$minMonths} أشهر × " . number_format($basicSalary, 2) . " ج.م) = " . number_format($totalDisabilityBenefit, 2) . " ج.م.",
                            "حصة العجز الجزئي المقررة (50%) = 50% × " . number_format($totalDisabilityBenefit, 2) . " ج.م = " . number_format($halfDeathBenefit, 2) . " ج.م.",
                        ],
                    ],
                    'method_2' => [
                        'title' => 'الحسبة الثانية: ميزة إنهاء الخدمة وفق المادة (9) وجدول سن الخروج',
                        'law_ref' => 'المادة (9) - إنهاء الخدمة لغير التقاعد - قرار 548 لسنة 1994',
                        'service_years' => $actualYears,
                        'short_threshold' => $shortServiceThreshold,
                        'is_over_threshold' => $isOverThreshold,
                        'exit_age' => $exitAge,
                        'exit_age_percentage' => $agePercentage,
                        'benefit_by_age' => $benefitByAge,
                        'refund_percentage' => $refundPct,
                        'total_contributions' => $totalContributions,
                        'refund_limit' => $refundLimit,
                        'amount' => $exitBenefit,
                        'steps' => $isOverThreshold ? [
                            "مدة الاشتراك الفعلي (" . number_format($actualYears, 2) . " سنة) بلغت 5 سنوات فأكثر ← تخضع للبند (2) من المادة (9).",
                            "تطبيق نسبة سن الخروج عند عمر {$exitAge} سنة (" . number_format($agePercentage * 100, 1) . "%): الميزة الأساسية (" . number_format($baseBenefit, 2) . " ج.م) × " . number_format($agePercentage * 100, 1) . "% = " . number_format($benefitByAge, 2) . " ج.م.",
                            "فحص حد الضمان الأدنى (رد {$refundPct}% من الاشتراكات المسددة = " . number_format($refundLimit, 2) . " ج.م) ← المستحق بعد فحص الضمان = " . number_format($exitBenefit, 2) . " ج.م.",
                        ] : [
                            "مدة الاشتراك الفعلي (" . number_format($actualYears, 2) . " سنة) أقل من 5 سنوات ← تخضع للبند (1) من المادة (9) (رد اشتراكات فقط دون تطبيق جدول السن).",
                            "المستحق = رد {$refundPct}% من إجمالي الاشتراكات المسددة (" . number_format($totalContributions, 2) . " ج.م) = " . number_format($exitBenefit, 2) . " ج.م.",
                        ],
                    ],
                    'winner' => ($halfDeathBenefit >= $exitBenefit) ? 'method_1' : 'method_2',
                    'winner_amount' => $finalBenefit,
                    'winner_title' => ($halfDeathBenefit >= $exitBenefit) ? 'الحسبة الأولى (50% من ميزة العجز الكلي المستديم)' : 'الحسبة الثانية (ميزة المادة 9 وجدول سن الخروج)',
                    'winner_reason' => ($halfDeathBenefit >= $exitBenefit)
                        ? "تم اعتماد الحسبة الأولى (50% من ميزة العجز الكلي بمبلغ " . number_format($halfDeathBenefit, 2) . " ج.م) لأنها الأفضل مالياً للعضو مقارنة بميزة المادة 9 (" . number_format($exitBenefit, 2) . " ج.م) تطبيقاً لقاعدة الأفضل الواردة بالمادة 8 بند 3."
                        : "تم اعتماد الحسبة الثانية (المعاملة طبقاً للمادة 9 وجدول سن الخروج بمبلغ " . number_format($exitBenefit, 2) . " ج.م) لأنها الأفضل مالياً للعضو مقارنة بـ 50% من ميزة العجز الكلي (" . number_format($halfDeathBenefit, 2) . " ج.م) تطبيقاً للمادة 8 بند 3.",
                ];
                break;

            case 'resignation_continued_service':
                $ratio = bcdiv((string) $refundPct, '100', 4);
                $finalBenefit = round((float) bcmul($ratio, (string) $totalContributions, 4), 2);
                $caseTitle = 'الفصل أو الاستقالة من الصندوق مع استمرار الخدمة (المادة 10 / بند 3.4)';
                $ruleApplied = "استقالة من الصندوق مع استمرار الخدمة: رد {$refundPct}% من إجمالي الاشتراكات المسددة من العضو وفق ({$studyName}).";
                $breakdownText = "المستحق = {$refundPct}% × إجمالي اشتراكات العضو المسددة (".number_format($totalContributions, 2).' ج.م) = '.number_format($finalBenefit, 2).' ج.م.';
                $legalText = "يرد للعضو {$refundPct}% من إجمالي الاشتراكات المسددة منه مع استمرار خدمته بالجهة (المادة 10).";
                break;

            case 'exit_under_5':
                $refundType = $study ? $study->resignation_refund_type : 'contributions_percentage';
                $caseTitle = "أسباب الخروج المحددة - مدة اشتراك أقل من {$shortServiceThreshold} سنوات (المادة 10 / بند 3.5)";
                $ratio = bcdiv((string) $refundPct, '100', 4);

                if ($refundType === 'salary_percentage') {
                    $finalBenefit = round((float) bcmul($ratio, (string) $basicSalary, 4), 2);
                    $ruleApplied = "خروج بمدة أقل من {$shortServiceThreshold} سنوات: {$refundPct}% من أساسي المرتب وفق ({$studyName}).";
                    $breakdownText = "المستحق = {$refundPct}% × أساسي المرتب (".number_format($basicSalary, 2).' ج.م) = '.number_format($finalBenefit, 2).' ج.م.';
                } else {
                    $finalBenefit = round((float) bcmul($ratio, (string) $totalContributions, 4), 2);
                    $ruleApplied = "خروج بمدة أقل من {$shortServiceThreshold} سنوات: {$refundPct}% من إجمالي اشتراكات العضو المسددة وفق ({$studyName}).";
                    $breakdownText = "المستحق = {$refundPct}% × الاشتراكات المسددة (".number_format($totalContributions, 2).' ج.م) = '.number_format($finalBenefit, 2).' ج.م.';
                }
                $legalText = "يشمل الفصل، الاستقالة، المعاش المبكر، النقل برغبة العضو، انتهاء التعاقد، انتهاء الإعارة بمدة اشتراك أقل من {$shortServiceThreshold} سنوات (المادة 10).";
                $calculationDetails = [
                    'type' => 'exit_under_5',
                    'title' => "إنهاء الخدمة بمدة اشتراك أقل من {$shortServiceThreshold} سنوات (المادة 9 بند 1)",
                    'method_1' => [
                        'title' => "رد {$refundPct}% من الاشتراكات المسددة فقط (حظر تطبيق جدول سن الخروج)",
                        'law_ref' => 'المادة (9) بند (1) من القرار 548 لسنة 1994',
                        'amount' => $finalBenefit,
                        'steps' => [
                            "مدة الاشتراك الفعلي للعضو (" . number_format($actualYears, 2) . " سنة) أقل من الحد اللائحي المؤهل للمكافأة ({$shortServiceThreshold} سنوات).",
                            "يُحظر لائحياً واكتوارياً تطبيق جدول سن الخروج لمن لم يستوفِ مدة الـ 5 سنوات.",
                            "المستحق = رد {$refundPct}% من إجمالي الاشتراكات المسددة (" . number_format($totalContributions, 2) . " ج.م) = " . number_format($finalBenefit, 2) . " ج.م.",
                        ],
                    ],
                    'winner' => 'method_1',
                    'winner_amount' => $finalBenefit,
                    'winner_title' => "رد نسبة الاشتراكات ({$refundPct}%) فقط",
                    'winner_reason' => "نظراً لعدم استيفاء مدة الـ 5 سنوات، يقتصر الصرف لائحياً على رد {$refundPct}% من الاشتراكات المسددة وفق المادة 9 بند 1.",
                ];
                break;

            case 'exit_above_5':
                $finalBenefit = $this->calculateExitAbove5($baseBenefit, $exitAge, $totalContributions, $basicSalary, $study, $settlementDate);
                $agePercentage = $this->getAgeExitPercentage($exitAge);
                $caseTitle = "أسباب الخروج المحددة - مدة اشتراك {$shortServiceThreshold} سنوات فأكثر (المادة 10 / بند 3.6)";
                $ruleApplied = "خروج بمدة {$shortServiceThreshold} سنوات فأكثر: الأكبر بين (الميزة الأساسية × نسبة سن الخروج) والحد الأدنى للرد ({$refundPct}% من الاشتراكات) وفق ({$studyName}).";
                $agePercentageDisplay = round((float) bcmul((string) $agePercentage, '100', 4), 1);
                $benefitByAge = round((float) bcmul((string) $baseBenefit, (string) $agePercentage, 4), 2);
                $refundRatio = bcdiv((string) $refundPct, '100', 4);
                $refundLimit = round((float) bcmul($refundRatio, (string) $totalContributions, 4), 2);
                $breakdownText = 'الميزة بالسن ('.number_format($baseBenefit, 2).' × '.$agePercentageDisplay.'% = '.number_format($benefitByAge, 2)." ج.م) مقارنة بحد الرد {$refundPct}% (".number_format($refundLimit, 2).' ج.م). المستحق: '.number_format($finalBenefit, 2).' ج.م.';
                $legalText = "تحسب الميزة الأساسية ثم تضرب في نسبة سن الخروج المقابلة لسن العضو، مع حد أدنى يساوي {$refundPct}% من إجمالي الاشتراكات المسددة (المادة 10).";

                $calculationDetails = [
                    'type' => 'exit_above_5',
                    'title' => 'تفصيل احتساب ميزة إنهاء الخدمة بالسن وحد رد الاشتراكات (المادة 9 بند 2)',
                    'method_1' => [
                        'title' => 'الحسبة الأولى: المكافأة بنسبة سن الخروج من الجدول',
                        'law_ref' => 'المادة (9) بند (2) وجدول نسب سن الخروج',
                        'base_benefit' => $baseBenefit,
                        'exit_age' => $exitAge,
                        'exit_age_percentage' => $agePercentage,
                        'amount' => $benefitByAge,
                        'steps' => [
                            "الميزة الأساسية المحسوبة بمعدلات الخدمة والأجر (المادة 8 بند 1) = " . number_format($baseBenefit, 2) . " ج.م.",
                            "نسبة سن الخروج لعمر {$exitAge} سنة من جدول نسب سن الخروج = {$agePercentageDisplay}%.",
                            "المستحق بالحسبة بالسن = " . number_format($baseBenefit, 2) . " ج.م × {$agePercentageDisplay}% = " . number_format($benefitByAge, 2) . " ج.م.",
                        ],
                    ],
                    'method_2' => [
                        'title' => "الحسبة الثانية: حد الضمان الأدنى لرد الاشتراكات ({$refundPct}%)",
                        'law_ref' => 'المادة (9) بند (1) (كحد حماية لعدم غبن العضو)',
                        'refund_percentage' => $refundPct,
                        'total_contributions' => $totalContributions,
                        'amount' => $refundLimit,
                        'steps' => [
                            "إجمالي اشتراكات العضو المسددة بالصندوق = " . number_format($totalContributions, 2) . " ج.م.",
                            "حد الرد الأدنى لعدم الغبن = {$refundPct}% × " . number_format($totalContributions, 2) . " ج.م = " . number_format($refundLimit, 2) . " ج.م.",
                        ],
                    ],
                    'winner' => ($benefitByAge >= $refundLimit) ? 'method_1' : 'method_2',
                    'winner_amount' => $finalBenefit,
                    'winner_title' => ($benefitByAge >= $refundLimit) ? 'الحسبة الأولى (المكافأة بنسبة سن الخروج)' : 'الحسبة الثانية (حد الضمان لرد الاشتراكات)',
                    'winner_reason' => ($benefitByAge >= $refundLimit)
                        ? "تم اعتماد المكافأة بنسبة سن الخروج (" . number_format($benefitByAge, 2) . " ج.م) لأنها أكبر من حد رد الاشتراكات (" . number_format($refundLimit, 2) . " ج.م) تطبيقاً للمادة 9 بند 2."
                        : "تم تفعيل حد الضمان الأدنى لرد الاشتراكات (" . number_format($refundLimit, 2) . " ج.م) لصالح العضو لكونه أكبر من الحسبة بالسن (" . number_format($benefitByAge, 2) . " ج.م) حمايةً لحقوقه.",
                ];
                break;

            case 'sovereign_transfer_continue':
                $finalBenefit = 0.0;
                $fullRate = $this->getFullContributionRateForAge($exitAge);
                $rateRatio = bcdiv((string) $fullRate, '100', 4);
                $monthlyDeduction = round((float) bcmul($rateRatio, (string) $basicSalary, 4), 2);
                $caseTitle = 'النقل بقرار سيادي أو الوظائف القيادية - خيار الاستمرار (المادة 10 / بند 3.7)';
                $ruleApplied = "خيار الاستمرار في العضوية: سداد كامل الاشتراكات بالمعدل الكامل ({$fullRate}%) = {$monthlyDeduction} ج.م شهرياً دون صرف ميزة إنهاء.";
                $breakdownText = "يستمر العضو بالصندوق مع التزامه بسداد كامل الاشتراكات بمعدل {$fullRate}% من الأجر (".number_format($monthlyDeduction, 2).' ج.م/شهر).';
                $legalText = 'للعضو الاختيار بين الاستمرار في عضوية الصندوق مع سداد كامل الاشتراكات أو معاملته معاملة المستقيل (المادة 10).';
                break;

            case 'sovereign_transfer':
                $ratio = bcdiv((string) $refundPct, '100', 4);
                $finalBenefit = ($actualYears < $shortServiceThreshold)
                    ? round((float) bcmul($ratio, (string) $totalContributions, 4), 2)
                    : $this->calculateExitAbove5($baseBenefit, $exitAge, $totalContributions, $basicSalary, $study, $settlementDate);
                $caseTitle = 'النقل بقرار سيادي أو الوظائف القيادية - معاملة المستقيل (المادة 10 / بند 3.7)';
                $ruleApplied = 'النقل بقرار سيادي (معاملة المستقيل): تطبق قاعدة الخروج حسب مدة الاشتراك والسن.';
                $breakdownText = 'تم تطبيق معاملة العضو المستقيل بناءً على طلب العضو وسنوات اشتراكه.';
                $legalText = 'معاملة العضو المستقيل وفق مدة الاشتراك وسن الخروج (المادة 10).';
                break;

            case 'secondment_death_disability':
                $minMonths = $study ? (int) $study->min_death_disability_months : (int) fund_rule('min_death_disability_months');
                $minLimit = round((float) bcmul((string) $minMonths, (string) $basicSalary, 4), 2);
                $finalBenefit = max($baseBenefit, $minLimit);
                $caseTitle = 'الوفاة أو العجز أثناء الإعارة / الإجازة بدون مرتب (المادة 10 / بند 3.8)';
                $ruleApplied = "وفاة أو عجز أثناء الإعارة: صرف ميزة الوفاة والعجز (حد أدنى {$minMonths} أشهر) مع خصم متأخرات الاشتراكات وعوائدها.";
                $breakdownText = 'الميزة المستحقة = '.number_format($finalBenefit, 2).' ج.م قبل خصم متأخرات الاشتراكات وعائد التأخير المقرر.';
                $legalText = 'إذا حدثت وفاة أو عجز كلي أثناء فترة الإعارة، تصرف الميزة مع خصم الاشتراكات المستحقة والعائد المقرر (المادة 10).';
                break;

            case 'mass_exit':
                $ratio = bcdiv((string) $refundPct, '100', 4);
                $finalBenefit = ($actualYears < $shortServiceThreshold)
                    ? round((float) bcmul($ratio, (string) $totalContributions, 4), 2)
                    : $this->calculateExitAbove5($baseBenefit, $exitAge, $totalContributions, $basicSalary, $study, $settlementDate);
                $caseTitle = 'حالة خروج جماعي (المادة 11 / بند 3.9)';
                $ruleApplied = 'خروج جماعي: تطبيق قاعدة الخروج المنطبقة مع فحص سقف الـ 20% وموافقة الهيئة.';
                $breakdownText = 'المستحق وفق المعادلة = '.number_format($finalBenefit, 2).' ج.م (يخضع لموافقة الهيئة إذا بلغت المستحقات 20% من أموال الصندوق).';
                $legalText = 'إذا بلغت المستحقات 20% فأكثر من أموال الصندوق خلال السنة المالية، لا تصرف إلا بعد موافقة الهيئة ودراسة اكتوارية (المادة 11).';
                break;
        }

        return [
            'base_benefit' => round($baseBenefit, 2),
            'gross_benefit' => round($finalBenefit, 2),
            'actual_service_benefit' => round($actualServiceBenefit, 2),
            'past_service_benefit' => round($pastServiceBenefit, 2),
            'actual_service_factor' => $actualFactor,
            'previous_service_factor' => $previousFactor,
            'actual_years' => $actualYears,
            'previous_years' => $previousYears,
            'actual_months' => $actualMonthsCount,
            'previous_months' => $prevMonthsCount,
            'final_benefit' => round($finalBenefit, 2),
            'case_title' => $caseTitle,
            'rule_applied' => $ruleApplied,
            'breakdown_text' => $breakdownText,
            'legal_text' => $legalText,
            'calculation_details' => $calculationDetails,
        ];
    }

    public function calculateActuarialDifference(float $newBenefit, float $alreadyPaidBenefit): array
    {
        $difference = (float) bcsub((string) $newBenefit, (string) $alreadyPaidBenefit, 4);

        return [
            'new_benefit' => round($newBenefit, 2),
            'already_paid' => round($alreadyPaidBenefit, 2),
            'difference_due' => round(max(0, $difference), 2),
            'note' => 'تم حساب الفرق بمقارنة الميزة الجديدة بالصرف الفعلي.',
        ];
    }

    /**
     * حساب فروق المزايا التأمينية لمطالبة مسددة أو معتمدة سابقاً دون المساس بالأصل (BEN-ADJ-01 & Settlement Freezing)
     */
    public function calculateAdjustmentDifferenceForClaim(\App\Models\BenefitClaim $originalClaim, ?Carbon $effectiveDate = null): array
    {
        $member = $originalClaim->member;

        // تجميد تاريخ خروج العضو الأصلي لمنع قفز شهور الخدمة (T-20 & Settlement Freezing)
        $origExitDate = $originalClaim->exit_date
            ? Carbon::parse($originalClaim->exit_date)
            : Carbon::parse($originalClaim->settlement_date);

        $evalApprovalDate = $effectiveDate ? $effectiveDate->copy() : now();
        if ($evalApprovalDate->lt($origExitDate)) {
            $evalApprovalDate = $origExitDate->copy();
        }

        // الأجر الوظيفي المحسوب عليه أصل الميزة
        $origSalary = (float) ($originalClaim->salary_used
            ?? ($originalClaim->snapshot['data']['basic_salary']
            ?? ($originalClaim->calculation_snapshot['data']['basic_salary']
            ?? 0)));

        $origReason = $originalClaim->reason ?: ($originalClaim->snapshot['data']['reason'] ?? 'retirement');
        $origCaseType = $originalClaim->case_type ?: ($originalClaim->snapshot['data']['case_type'] ?? null);

        // استرجاع المدد المسقطة رسمياً (مثل قرارات إسقاط الحبس أو الإجازات) لتطبيقها على كافة مراحل إعادة الحساب
        $excludedMonths = (int) ($originalClaim->excluded_service_months
            ?? ($originalClaim->snapshot['data']['excluded_service_months']
            ?? ($originalClaim->calculation_snapshot['data']['excluded_service_months']
            ?? 0)));

        $exclusionReason = $originalClaim->service_exclusion_reason
            ?? ($originalClaim->snapshot['data']['service_exclusion_reason']
            ?? ($originalClaim->calculation_snapshot['data']['service_exclusion_reason']
            ?? null));

        // تفاصيل ما تم تسويته بالمطالبة الأصلية ككتلة واحدة وتفاصيلها التوثيقية
        $parentSnapshotRes = $originalClaim->snapshot['result'] ?? ($originalClaim->calculation_snapshot['result'] ?? []);
        $origDeductions = round((float) ($parentSnapshotRes['total_deductions'] ?? 0), 2);
        
        // صافي ما تم صرفه بشيك المطالبة الأصلية فعلياً للعضو
        $origPaidNet = round((float) ($originalClaim->original_disbursed_amount ?: ($parentSnapshotRes['net_benefit'] ?? $originalClaim->calculated_amount)), 2);

        // إجمالي ما تم صرفه وتسويته بالمطالبة الأصلية ككتلة واحدة (صافي المنصرف فعلياً + كافة الاستقطاعات المسواة)
        $parentGross = round((float) bcadd((string) $origPaidNet, (string) $origDeductions, 4), 2);

        // تحديد السند اللائحي / الدراسة الاكتوارية السارية
        $targetStudy = $effectiveDate ? $this->fundConfig->actuarialStudyAsOf($effectiveDate) : null;

        $postSalaryDetails = $member ? $member->activeSalaryDetailsAsOf($origExitDate, $evalApprovalDate) : [];
        $postApprovalSalary = (float) ($postSalaryDetails['salary'] ?? 0);

        $options = [
            'apply_retroactive_amendments' => true,
            'approval_date' => $evalApprovalDate->toDateString(),
            '_skip_retro_check' => true,
            'loan_settlement_type' => 'none',
            'unpaid_secondment_contributions' => 0.0,
            'secondment_delay_interest_rate' => 0.0,
        ];
        if ($excludedMonths > 0) {
            $options['excluded_service_months'] = $excludedMonths;
            $options['service_exclusion_reason'] = $exclusionReason;
        }
        // لا نُثبت الأجر القديم قسراً إذا كان هناك أجر أحدث معتمد بأثر رجعي في تاريخ الخروج
        if ($origSalary > 0 && $postApprovalSalary <= $origSalary) {
            $options['override_basic_salary'] = $origSalary;
        }
        if ($targetStudy) {
            $options['study'] = $targetStudy;
        }
        if ($origCaseType) {
            $options['case_type'] = $origCaseType;
        }

        // 1. إعادة الحساب على تاريخ خروج العضو بالأجر المستحدث بالكامل ككتلة استحقاق جديدة
        $newCalculation = $this->calculateForMember($member, $origExitDate, $origReason, $options);
        $newGross = round((float) ($newCalculation['result']['final_benefit'] ?? 0), 2);

        // 2. مقارنة الحساب الجديد بإجمالي ما تم تسويته وصرفه بالمطالبة الأصلية ككتلة واحدة
        $grossDifference = round(max(0.0, (float) bcsub((string) $newGross, (string) $parentGross, 4)), 2);

        // احتساب أي مطالبات تسوية فروق سابقة منصرفة أو معتمدة/مقدمة لنفس المطالبة الأصلية
        $paidAdjustmentsTotal = round((float) $originalClaim->adjustmentClaims()
            ->where('status', 'paid')
            ->sum('calculated_amount'), 2);
        $pendingAdjustmentsTotal = round((float) $originalClaim->adjustmentClaims()
            ->whereIn('status', ['submitted', 'approved'])
            ->sum('calculated_amount'), 2);
        $previousAdjustmentsTotal = round((float) bcadd((string) $paidAdjustmentsTotal, (string) $pendingAdjustmentsTotal, 4), 2);

        $totalAdjustmentDifference = round(max(0.0, (float) bcsub((string) $grossDifference, (string) $paidAdjustmentsTotal, 4)), 2);
        $differenceDue = round(max(0.0, (float) bcsub((string) $grossDifference, (string) $previousAdjustmentsTotal, 4)), 2);

        // التدقيق الجنائي المالي: فحص ما تم صرفه فعلياً مقارنة بالمستحق اللائحي القديم (قبل التعديل) وقت الخروج
        $theoreticalOld = $parentGross;
        $auditVariance = 0.0;
        $auditStatus = 'exact';
        $auditStatusAr = 'متطابق لائحياً';

        $settlementCarbon = Carbon::parse($originalClaim->settlement_date);
        $retroBylaw = \App\Models\BylawVersion::where('effective_from', '<=', $settlementCarbon->toDateString())
            ->whereNotNull('approval_date')
            ->where('approval_date', '>', $settlementCarbon->toDateString())
            ->first();

        $firstDisbursedAt = $originalClaim->snapshot['data']['historical_first_disbursed_at']
            ?? ($originalClaim->snapshot['data']['historical_check_date']
            ?? ($originalClaim->checks()->min('writing_date')
            ?? ($originalClaim->approved_at ? $originalClaim->approved_at->toDateString() : $origExitDate->toDateString())));

        try {
            $oldOptions = [
                'approval_date' => Carbon::parse($firstDisbursedAt)->toDateString(),
                'historical_first_disbursed_at' => Carbon::parse($firstDisbursedAt)->toDateString(),
                '_skip_retro_check' => true,
                'loan_settlement_type' => 'none',
                'unpaid_secondment_contributions' => 0.0,
                'secondment_delay_interest_rate' => 0.0,
            ];
            if ($excludedMonths > 0) {
                $oldOptions['excluded_service_months'] = $excludedMonths;
                $oldOptions['service_exclusion_reason'] = $exclusionReason;
            }
            if ($retroBylaw && $retroBylaw->effective_from) {
                $oldOptions['study'] = $this->fundConfig->actuarialStudyAsOf($retroBylaw->effective_from->copy()->subDay());
            }
            if ($origCaseType) {
                $oldOptions['case_type'] = $origCaseType;
            }
            $oldCalc = $this->calculateForMember($member, $origExitDate, $origReason, $oldOptions);
            $theoreticalOldGross = (float) ($oldCalc['result']['final_benefit'] ?? $parentGross);
            $theoreticalOld = round($theoreticalOldGross, 2);
            $auditVariance = round((float) bcsub((string) $parentGross, (string) $theoreticalOld, 4), 2);
            if ($auditVariance > 0.01) {
                $auditStatus = 'overpaid';
                $auditStatusAr = 'صرف بالزيادة في الماضي';
            } elseif ($auditVariance < -0.01) {
                $auditStatus = 'underpaid';
                $auditStatusAr = 'صرف بالنقصان في الماضي';
            }
        } catch (\Throwable $e) {
            $theoreticalOld = $parentGross;
        }

        return [
            'original_claim_id' => $originalClaim->id,
            'member_id' => $member->id,
            'member_name' => $member->name,
            'original_paid_amount' => $parentGross,
            'original_net_disbursed' => $origPaidNet,
            'original_deductions_total' => $origDeductions,
            'parent_settlement_breakdown' => [
                'total_settled' => $parentGross,
                'net_disbursed' => $origPaidNet,
                'loan_deductions' => (float) ($parentSnapshotRes['loan_deductions'] ?? 0),
                'secondment_deductions' => (float) ($parentSnapshotRes['secondment_deductions'] ?? 0),
                'manual_deductions' => $parentSnapshotRes['manual_deductions'] ?? [],
                'manual_deductions_total' => (float) ($parentSnapshotRes['manual_deductions_total'] ?? 0),
                'total_deductions' => $origDeductions,
            ],
            'theoretical_old_amount' => $theoreticalOld,
            'audit_variance' => $auditVariance,
            'audit_status' => $auditStatus,
            'audit_status_ar' => $auditStatusAr,
            'paid_adjustments_total' => $paidAdjustmentsTotal,
            'pending_adjustments_total' => $pendingAdjustmentsTotal,
            'previous_adjustments_total' => $previousAdjustmentsTotal,
            'total_previously_settled' => round((float) bcadd((string) $parentGross, (string) $previousAdjustmentsTotal, 4), 2),
            'new_calculated_amount' => $newGross,
            'total_adjustment_difference' => $totalAdjustmentDifference,
            'remaining_unclaimed_difference' => $differenceDue,
            'difference_due' => $differenceDue,
            'is_eligible' => $differenceDue > 0,
            'pre_amendment_salary' => $origSalary > 0 ? $origSalary : ($member ? $member->activeSalaryAsOf($origExitDate, $origExitDate) : 0),
            'post_amendment_salary' => $postApprovalSalary,
            'post_salary_details' => $postSalaryDetails,
            'new_calculation' => $newCalculation,
        ];
    }

    /**
     * حساب ميزة الخروج بمدة مدة الخدمة المؤهلة فأكثر بمراعاة الدراسة الاكتوارية وجدول سن الخروج (T-20 & T-21)
     */
    private function calculateExitAbove5(float $baseBenefit, int $age, float $totalContributions, float $basicSalary = 0, ?ActuarialStudy $study = null, ?Carbon $settlementDate = null): float
    {
        $agePercentage = $this->getAgeExitPercentage($age);
        $calculated = round((float) bcmul((string) $baseBenefit, (string) $agePercentage, 4), 2);

        $refundPct = $this->getResignationRefundPercentage($study, $settlementDate);
        $refundType = $study ? $study->resignation_refund_type : 'contributions_percentage';
        $ratio = bcdiv((string) $refundPct, '100', 4);

        if ($refundType === 'salary_percentage' && $basicSalary > 0) {
            $minLimit = round((float) bcmul((string) $basicSalary, $ratio, 4), 2);
        } else {
            $minLimit = round((float) bcmul((string) $totalContributions, $ratio, 4), 2);
        }

        return max($calculated, $minLimit);
    }

    /**
     * جلب نسبة ميزة سن الخروج من جدول نسب سن الخروج (من 20 إلى 60 سنة) ككسر عشري حصراً (T-20)
     */
    public function getAgeExitPercentage(int $age): float
    {
        $setting = DB::table('exit_age_percentages')
            ->where(function ($query) use ($age) {
                $query->where('age', $age)
                    ->orWhere('exit_age', $age);
            })
            ->first();

        if (! $setting) {
            // PENDING_LEGAL_CONFIRMATION: L-07 (تحديد السلوك اللائحي للأعمار خارج نطاق 20-60 سنة)
            throw new ExitAgePercentageMissingException("نسبة ميزة سن الخروج غير مسجلة باللائحة لعمر {$age} سنة.");
        }

        return (float) $setting->percentage;
    }

    /**
     * جلب المعدل الكامل لاشتراك العضو للإعارات والاستمرار وفق فئته العمرية
     */
    public function getFullContributionRateForAge(int $age): float
    {
        $rate = DB::table('contribution_rates')
            ->where('age_from', '<=', $age)
            ->where(function ($q) use ($age) {
                $q->whereNull('age_to')
                    ->orWhere('age_to', '>=', $age);
            })
            ->value('full_rate');

        if ($rate !== null) {
            return (float) $rate;
        }

        // PENDING_LEGAL_CONFIRMATION: L-02 (إلغاء القيم الاحتياطية الثابتة وإلقاء استثناء عند غياب الشريحة)
        throw new ContributionRateMissingException("شريحة معدل اشتراك العضو الكامل غير مسجلة باللائحة لعمر {$age} سنة.");
    }

    /**
     * حساب شهور الاشتراك الفعلي مع جبر كسر الشهر إلى شهر كامل
     */
    public function completedSubscriptionMonths(Member $member, Carbon $endDate): int
    {
        if (! $member->join_date || $member->join_date->greaterThanOrEqualTo($endDate)) {
            return 0;
        }

        $startDate = $member->join_date->copy()->startOfDay();
        $targetDate = $endDate->copy()->startOfDay();

        $months = (int) $startDate->diffInMonths($targetDate);
        if ($startDate->copy()->addMonths($months)->lessThan($targetDate)) {
            $months += 1; // جبر كسر الشهر إلى شهر كامل وفق اللائحة
        }

        return (int) $months;
    }

    /**
     * حساب شهور الخدمة السابقة المؤهلة للمؤسسين مع مراعاة السقف اللائحي وجبر كسر الشهر (المادة 3 و 8)
     */
    public function eligiblePreviousServiceMonths(Member $member): int
    {
        if (! $member->is_founder || ! $member->hiring_date) {
            return 0;
        }

        // التحقق من تفعيل ميزة الخدمة السابقة للمؤسسين
        if (! (bool) fund_rule('has_founder_privilege')) {
            return 0;
        }

        $start = $member->hiring_date->copy()->startOfDay();
        $fundStartRaw = fund_rule('fund_start_date', '1994-06-01');
        $fundStart = $fundStartRaw ? Carbon::parse($fundStartRaw) : Carbon::parse('1994-06-01');
        $maxYears = (float) (fund_rule('past_service_max_years') ?: 20);
        $capStartRaw = fund_rule('past_service_cutoff_date');
        $capStart = $capStartRaw ? Carbon::parse($capStartRaw) : $fundStart->copy()->subYears((int) $maxYears);

        if ($start->lessThan($capStart)) {
            $start = $capStart;
        }

        if ($start->greaterThanOrEqualTo($fundStart)) {
            return 0;
        }

        $months = (int) $start->diffInMonths($fundStart);
        if ($start->copy()->addMonths($months)->lessThan($fundStart)) {
            $months += 1; // جبر كسر الشهر (المادة 3 بند ط)
        }

        $maxMonths = (int) round($maxYears * 12);

        return min($months, $maxMonths);
    }

    /**
     * حساب مدة الخدمة السابقة المؤهلة للمؤسسين وفق القواعد المحددة للصندوق
     */
    public function eligiblePreviousServiceYears(Member $member): float
    {
        $months = $this->eligiblePreviousServiceMonths($member);
        $maxYears = (float) (fund_rule('past_service_max_years') ?: 20);

        return min(round((float) ($months / 12), 4), $maxYears);
    }

    /**
     * فك وتحديد نوع الحالة اللائحية بدقة وفق نصوص المواد والحد الفاصل للخروج القصير (T-19)
     */
    public function resolveCaseType(string $reason, float $actualYears, ?Carbon $settlementDate = null, ?ActuarialStudy $study = null): string
    {
        $shortThreshold = $this->getShortServiceThresholdYears($study, $settlementDate);
        $trimmed = trim($reason);
        $upper = strtoupper($trimmed);

        if ($upper === 'RETIREMENT') {
            return 'retirement';
        }
        if ($upper === 'DEATH_TOTAL_DISABILITY' || $upper === 'DEATH' || $upper === 'TOTAL_DISABILITY') {
            return 'death_disability';
        }
        if ($upper === 'PARTIAL_DISABILITY') {
            return 'partial_disability';
        }
        if ($upper === 'RESIGNATION_CONTINUED_SERVICE') {
            return 'resignation_continued_service';
        }
        if ($upper === 'EXIT_UNDER_5_YEARS') {
            return 'exit_under_5';
        }
        if ($upper === 'EXIT_OVER_5_YEARS') {
            return 'exit_above_5';
        }
        if ($upper === 'SOVEREIGN_TRANSFER') {
            return 'sovereign_transfer';
        }

        // مطابقة ذكية مع جدول أنواع المزايا وحالات الصرف اللائحية المسجلة بالإعدادات
        if (\Illuminate\Support\Facades\Schema::hasTable('benefit_types')) {
            $bt = \App\Models\BenefitType::where('code', $trimmed)
                ->orWhere('name', $trimmed)
                ->first();

            if ($bt) {
                if ($bt->code === 'RETIREMENT' || $bt->calculation_method === 'BASIC_EQUATION') {
                    return 'retirement';
                }
                if ($bt->code === 'DEATH_TOTAL_DISABILITY' || $bt->calculation_method === 'MIN_10_MONTHS') {
                    return 'death_disability';
                }
                if ($bt->code === 'PARTIAL_DISABILITY' || $bt->calculation_method === 'HALF_OR_EXIT_AGE') {
                    return 'partial_disability';
                }
                if ($bt->code === 'RESIGNATION_CONTINUED_SERVICE') {
                    return 'resignation_continued_service';
                }
                if ($bt->code === 'EXIT_UNDER_5_YEARS') {
                    return 'exit_under_5';
                }
                if ($bt->code === 'EXIT_OVER_5_YEARS') {
                    return 'exit_above_5';
                }
                if ($bt->calculation_method === 'REFUND_PERCENTAGE') {
                    return $actualYears < $shortThreshold ? 'exit_under_5' : 'resignation_continued_service';
                }
                if ($bt->calculation_method === 'AGE_PERCENTAGE_OR_REFUND') {
                    return 'exit_above_5';
                }
                if ($bt->calculation_method === 'MEMBER_CHOICE' || $bt->code === 'SOVEREIGN_TRANSFER') {
                    return 'sovereign_transfer';
                }
            }
        }

        if ($trimmed === 'retirement' || str_contains($trimmed, 'التقاعد') || (str_contains($trimmed, 'معاش') && ! str_contains($trimmed, 'مبكر'))) {
            return 'retirement';
        }

        if ($trimmed === 'death' || $trimmed === 'وفاة' || str_contains($trimmed, 'الوفاة')) {
            return 'death_disability';
        }

        if ($trimmed === 'total_disability' || (str_contains($trimmed, 'عجز') && str_contains($trimmed, 'كلي')) || str_contains($trimmed, 'العجز الكلي') || str_contains($trimmed, 'عجز كلي')) {
            return 'death_disability';
        }

        if ($trimmed === 'partial_disability' || (str_contains($trimmed, 'عجز') && str_contains($trimmed, 'جزئي')) || str_contains($trimmed, 'العجز الجزئي') || str_contains($trimmed, 'عجز جزئي')) {
            return 'partial_disability';
        }

        if ($trimmed === 'resignation_continued_service' || str_contains($trimmed, 'استمرار الخدمة') || str_contains($trimmed, 'الاستقالة من الصندوق مع استمرار')) {
            return 'resignation_continued_service';
        }

        if ($trimmed === 'sovereign_transfer_continue' || (str_contains($trimmed, 'سيادي') && str_contains($trimmed, 'استمرار'))) {
            return 'sovereign_transfer_continue';
        }

        if ($trimmed === 'sovereign_transfer_exit' || (str_contains($trimmed, 'سيادي') && (str_contains($trimmed, 'خروج') || str_contains($trimmed, 'مستقيل')))) {
            return $actualYears < $shortThreshold ? 'exit_under_5' : 'exit_above_5';
        }

        if (str_contains($trimmed, 'سيادي') || str_contains($trimmed, 'قيادية')) {
            return 'sovereign_transfer';
        }

        if ($trimmed === 'secondment_death_disability' || str_contains($trimmed, 'إعارة') || str_contains($trimmed, 'إجازة بدون مرتب') || str_contains($trimmed, 'ندب')) {
            return 'secondment_death_disability';
        }

        if ($trimmed === 'mass_exit' || str_contains($trimmed, 'جماعي')) {
            return 'mass_exit';
        }

        if ($trimmed === 'exit_under_5') {
            return 'exit_under_5';
        }

        if ($trimmed === 'exit_above_5') {
            return 'exit_above_5';
        }

        if (str_contains($trimmed, 'استقالة') || str_contains($trimmed, 'خروج') || str_contains($trimmed, 'معاش مبكر') || str_contains($trimmed, 'فصل') || str_contains($trimmed, 'نقل') || str_contains($trimmed, 'تعاقد')) {
            return $actualYears < $shortThreshold ? 'exit_under_5' : 'exit_above_5';
        }

        return 'retirement';
    }

    /**
     * استخراج وتحديد الأجر المعتمد للعضو وفق الدراسة الاكتوارية السارية وحوكمة تاريخ الاعتماد
     */
    public function resolveSalaryForStudy(Member $member, ?ActuarialStudy $study, Carbon $settlementDate, ?Carbon $approvalDate = null): array
    {
        if (! $study || ! $study->reference_salary_date) {
            $salary = $member->activeSalaryAsOf($settlementDate, $approvalDate);

            return [
                'salary' => $salary > 0 ? $salary : (float) ($member->basic_salary ?? 0),
                'reference_date' => $settlementDate->format('Y-m-d'),
                'source' => 'الأجر الساري في تاريخ التسوية',
                'escalation_applied' => false,
            ];
        }

        $refDate = $study->reference_salary_date;

        // إذا كان تاريخ التسوية يسبق تاريخ مرجع الدراسة، يُعتمد الأجر الساري في تاريخ التسوية دون تصعيد
        if ($settlementDate->lt($refDate)) {
            $salary = $member->activeSalaryAsOf($settlementDate, $approvalDate);

            return [
                'salary' => $salary > 0 ? $salary : (float) ($member->basic_salary ?? 0),
                'reference_date' => $settlementDate->format('Y-m-d'),
                'source' => 'الأجر الساري في تاريخ التسوية (التسوية تسبق تاريخ مرجع الدراسة)',
                'escalation_applied' => false,
            ];
        }

        // البحث عن الأجر الساري في تاريخ المرجع للدراسة مع مراعاة تواريخ السريان والاعتماد
        $refSalary = $member->activeSalaryAsOf($refDate, $approvalDate);
        if ($refSalary <= 0) {
            $refSalary = $member->activeSalaryAsOf($settlementDate, $approvalDate);
            if ($refSalary <= 0) {
                $refSalary = (float) ($member->basic_salary ?? 0);
            }
        }

        // في حال وجود أجر مسجل بتاريخ المرجع للدراسة
        if ($refSalary > 0) {
            if ($study->hasEscalationAsOf($settlementDate)) {
                $activeDetails = $member->activeSalaryDetailsAsOf($settlementDate, $approvalDate);
                $activeAtSettlement = (float) ($activeDetails['salary'] ?? 0);
                $salTitle = $activeDetails['title'] ?? null;
                $decNo = $activeDetails['decision_number'] ?? null;
                $apprDate = $activeDetails['approval_date'] ?? null;

                $sourceStr = $salTitle ?: "أجر معتمد مسجل بالنظام متضمناً الزيادة المقررة بنسبة {$study->annual_escalation_rate}%";
                if (! empty($decNo)) {
                    $sourceStr .= " - قرار {$decNo}";
                }
                if (! empty($apprDate)) {
                    $sourceStr .= " (اعتماد: {$apprDate})";
                }

                if ($activeAtSettlement > $refSalary) {
                    return [
                        'salary' => $activeAtSettlement,
                        'reference_date' => $refDate->format('Y-m-d'),
                        'source' => $sourceStr,
                        'escalation_applied' => true,
                    ];
                }

                $years = (int) $study->getEscalationYearsCount($settlementDate);
                $annualRate = (string) $study->annual_escalation_rate;
                $rateFraction = bcdiv($annualRate, '100', 8);
                $growthFactor = bcadd('1', $rateFraction, 8);

                $compounded = (string) $refSalary;
                for ($y = 0; $y < $years; $y++) {
                    $compounded = bcmul($compounded, $growthFactor, 8);
                }
                $escalatedSalary = round((float) $compounded, 2);

                $refDetails = $member->activeSalaryDetailsAsOf($refDate, $approvalDate);
                $refTitle = $refDetails['title'] ?? "أجر تاريخ {$refDate->format('Y-m-d')}";

                return [
                    'salary' => $escalatedSalary,
                    'reference_date' => $refDate->format('Y-m-d'),
                    'source' => "{$refTitle} ({$refSalary}) مع زيادة سنوية {$study->annual_escalation_rate}% لعدد {$years} سنة",
                    'escalation_applied' => true,
                ];
            }

            $refDetails = $member->activeSalaryDetailsAsOf($refDate, $approvalDate);
            $sourceStr = $refDetails['title'] ?? "الأجر المعتمد للدراسة بتاريخ {$refDate->format('Y-m-d')}";
            if (! empty($refDetails['decision_number'])) {
                $sourceStr .= " - قرار {$refDetails['decision_number']}";
            }
            if (! empty($refDetails['approval_date'])) {
                $sourceStr .= " (اعتماد: {$refDetails['approval_date']})";
            }

            return [
                'salary' => $refSalary,
                'reference_date' => $refDate->format('Y-m-d'),
                'source' => $sourceStr,
                'escalation_applied' => false,
            ];
        }

        // بديل احتياطي: في حال تعذر وجود أجر مؤرشف للسنوات التأسيسية
        $fallbackSalary = $member->activeSalaryAsOf($settlementDate, $approvalDate);
        if ($fallbackSalary <= 0) {
            $fallbackSalary = (float) ($member->basic_salary ?? 0);
        }

        return [
            'salary' => $fallbackSalary,
            'reference_date' => $refDate->format('Y-m-d'),
            'source' => "الأجر الساري لتعذر وجود أجر مؤرشف بتاريخ {$refDate->format('Y-m-d')}",
            'escalation_applied' => false,
        ];
    }

    /**
     * فصل الجنيهات الصحيحة عن الكسور العشرية (القروش) بدقة محاسبية باستخدام bcmath لتفادي أخطاء IEEE 754.
     *
     * @return array{original: float, disbursed: float, fraction: float}
     */
    public static function splitWholeAndFraction(float|string $amount): array
    {
        $numeric = round((float) $amount, 2);
        if ($numeric <= 0) {
            return [
                'original' => 0.00,
                'disbursed' => 0.00,
                'fraction' => 0.00,
            ];
        }

        $formatted = number_format($numeric, 2, '.', '');
        [$wholeStr] = explode('.', $formatted);
        $disbursedStr = $wholeStr . '.00';
        $fractionStr = bcsub($formatted, $disbursedStr, 2);

        return [
            'original' => (float) $formatted,
            'disbursed' => (float) $disbursedStr,
            'fraction' => (float) $fractionStr,
        ];
    }
}
