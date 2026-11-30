@extends('reports.layouts.base', [
    'title'            => 'مذكرة صرف ميزة تأمينية',
    'subtitle'         => 'المطالبة رقم #' . $claim->id . ' — ' . $claim->status_name,
    'periodText'       => $claim->settlement_date
        ? 'تاريخ التسوية: ' . \App\Support\Reports\Format::date($claim->settlement_date)
        : null,
    'reportCode'       => 'BEN-CLAIM-PDF',
    'referenceNumber'  => 'CLM-' . $claim->id,
    'department'       => \App\Models\ReportSignature::DEPARTMENT_BENEFITS,
])

@section('content')

    @php
        $member = $claim->member;
        $label = 'width: 18%; background-color: #F1F5F9; font-weight: bold; text-align: right;';
        $value = 'width: 32%;';
        $claimTypeName = $claim->isAdjustment()
            ? 'مطالبة تسوية فروق لائحية'
            : ($claim->claim_type === 'original' ? 'مطالبة أصلية' : ($claim->claim_type ?: 'مطالبة أصلية'));
        $hasFractionDeduction = ($fractionBreakdown['enabled'] ?? false) && ($fractionBreakdown['fraction_deducted'] ?? 0) > 0;
        $fractionDeducted = $hasFractionDeduction ? (float) $fractionBreakdown['fraction_deducted'] : 0.00;
        $actualDisbursedBenefit = $hasFractionDeduction ? (float) $fractionBreakdown['actual_disbursed_amount'] : (float) $claim->calculated_amount;
    @endphp

    @php
        $benefitLetterTemplate = \App\Models\DisbursementLetterTemplate::findByKeyOrEnsure('benefits');
        $renderedBenefitLetter = $benefitLetterTemplate?->renderWithContext([
            'beneficiary' => $member?->name ?? 'العضو المستحق',
            'amount' => $actualDisbursedBenefit,
            'reference' => 'CLM-' . $claim->id,
            'date' => $claim->settlement_date ? \Carbon\Carbon::parse($claim->settlement_date)->format('Y/m/d') : date('Y/m/d'),
            'period' => $claim->settlement_date ? \Carbon\Carbon::parse($claim->settlement_date)->format('m / Y') : date('m / Y'),
            'item_name' => $claimTypeName,
            'count' => 1,
        ]);
    @endphp

    @if($renderedBenefitLetter)
        <div style="border: 1px solid #CBD5E1; background-color: #F8FAFC; padding: 8px 12px; margin-bottom: 10px; border-radius: 4px; font-size: 9pt; line-height: 1.55;">
            @if(!empty($renderedBenefitLetter['addressee']))
                <div style="font-weight: bold; margin-bottom: 2px;">{{ $renderedBenefitLetter['addressee'] }}</div>
            @endif
            @if(!empty($renderedBenefitLetter['subject_line']))
                <div style="font-weight: bold; color: #1E3A8A; margin-bottom: 4px;">{{ $renderedBenefitLetter['subject_line'] }}</div>
            @endif
            <div>{{ $renderedBenefitLetter['preamble_text'] }}</div>
            @if(!empty($renderedBenefitLetter['closing_text']))
                <div style="font-weight: bold; margin-top: 4px;">{{ $renderedBenefitLetter['closing_text'] }}</div>
            @endif
        </div>
    @endif

    {{-- أولاً: بيانات المطالبة --}}
    <div class="section-header">أولاً: بيانات المطالبة</div>

    <table class="data-table">
        <tbody>
            <tr>
                <td style="{{ $label }}">رقم المطالبة</td>
                <td style="{{ $value }} font-weight: bold;">#{{ $claim->id }}</td>
                <td style="{{ $label }}">نوع المطالبة</td>
                <td style="{{ $value }}">{{ $claimTypeName }}</td>
            </tr>
            <tr>
                <td style="{{ $label }}">سبب الاستحقاق</td>
                <td style="{{ $value }}">{{ $claim->reason ?? $claim->case_type_name }}</td>
                <td style="{{ $label }}">حالة الخروج</td>
                <td style="{{ $value }}">{{ $claim->case_type_name }}</td>
            </tr>
            <tr>
                <td style="{{ $label }}">تاريخ التسوية</td>
                <td style="{{ $value }}" class="font-num">{{ \App\Support\Reports\Format::date($claim->settlement_date) }}</td>
                <td style="{{ $label }}">تاريخ التقديم</td>
                <td style="{{ $value }}" class="font-num">{{ \App\Support\Reports\Format::date($claim->created_at) }}</td>
            </tr>
            <tr>
                <td style="{{ $label }}">صافي الميزة المستحقة</td>
                <td style="{{ $value }} font-money">{{ number_format((float) $claim->calculated_amount, 2) }} ج.م</td>
                <td style="{{ $label }}">حالة المطالبة</td>
                <td style="{{ $value }} font-weight: bold;">{{ $claim->status_name }}</td>
            </tr>
            <tr>
                <td style="{{ $label }}">قاعدة الحساب (الإصدار)</td>
                <td style="{{ $value }} font-family: monospace;">{{ $claim->rule_version ?: '-' }}</td>
                <td style="{{ $label }}">تاريخ الاعتماد</td>
                <td style="{{ $value }}" class="font-num">
                    {{ $claim->approved_at ? \App\Support\Reports\Format::date($claim->approved_at) : 'بانتظار الاعتماد' }}
                </td>
            </tr>
            @if($claim->isAdjustment())
                <tr>
                    <td style="{{ $label }}">المطالبة الأصلية</td>
                    <td style="{{ $value }}">#{{ $claim->parent_claim_id ?: '-' }}</td>
                    <td style="{{ $label }}">كود التسوية</td>
                    <td style="{{ $value }} font-family: monospace;">{{ $claim->adjustment_ref ?: '-' }}</td>
                </tr>
                @if($claim->adjustment_reason)
                    <tr>
                        <td style="{{ $label }}">سبب التسوية</td>
                        <td colspan="3">{{ $claim->adjustment_reason }}</td>
                    </tr>
                @endif
            @endif
        </tbody>
    </table>

    {{-- تفقيط المبلغ المستحق --}}
    <table class="data-table">
        <tbody>
            <tr>
                <td style="width: 20%; background-color: #ECFDF5; font-weight: bold; text-align: right; color: #047857;">
                    {{ $hasFractionDeduction ? 'صافي الشيك كتابةً (بدون كسور)' : 'المبلغ المستحق كتابةً' }}
                </td>
                <td style="width: 55%; color: #047857; font-weight: bold;">
                    {{ \App\Services\TafqeetService::inWords($actualDisbursedBenefit) }}
                    @if($hasFractionDeduction)
                        <div style="font-size: 7.5pt; color: #0369A1; font-weight: normal; margin-top: 2px;">
                            (تم خصم كسور القروش بقيمة {{ number_format($fractionDeducted, 2) }} ج.م لحساب إيرادات أخرى 4201 لتقريب الشيك لأقرب جنيه صحيح)
                        </div>
                    @endif
                </td>
                <td style="width: 25%; background-color: #ECFDF5; text-align: center; font-weight: bold; color: #047857;">
                    {{ number_format((float) $actualDisbursedBenefit, 2) }} ج.م
                    @if($hasFractionDeduction)
                        <div style="font-size: 7.5pt; color: #64748B; font-weight: normal;">(أصل المستحق: {{ number_format((float) $claim->calculated_amount, 2) }} ج.م)</div>
                    @endif
                </td>
            </tr>
        </tbody>
    </table>

    {{-- ثانياً: بيانات العضو --}}
    <div class="section-header">ثانياً: بيانات العضو</div>

    <table class="data-table">
        <tbody>
            <tr>
                <td style="{{ $label }}">اسم العضو</td>
                <td style="{{ $value }} font-weight: bold;">{{ $member?->name ?? '-' }}</td>
                <td style="{{ $label }}">الرقم القومي</td>
                <td style="{{ $value }} font-family: monospace;">{{ $member?->national_id ?? '-' }}</td>
            </tr>
            <tr>
                <td style="{{ $label }}">كود الموظف</td>
                <td style="{{ $value }} font-family: monospace;">{{ $member?->employee_id ?? $member?->code ?? '-' }}</td>
                <td style="{{ $label }}">تاريخ الميلاد</td>
                <td style="{{ $value }}" class="font-num">{{ \App\Support\Reports\Format::date($member?->birth_date) }}</td>
            </tr>
            <tr>
                <td style="{{ $label }}">تاريخ التعيين</td>
                <td style="{{ $value }}" class="font-num">{{ \App\Support\Reports\Format::date($member?->hiring_date) }}</td>
                <td style="{{ $label }}">تاريخ الانضمام للصندوق</td>
                <td style="{{ $value }}" class="font-num">{{ \App\Support\Reports\Format::date($member?->join_date) }}</td>
            </tr>
            <tr>
                <td style="{{ $label }}">الإدارة / جهة العمل</td>
                <td style="{{ $value }}">{{ $member?->departmentRef?->name ?? $member?->department ?? '-' }}</td>
                <td style="{{ $label }}">الوظيفة</td>
                <td style="{{ $value }}">{{ $member?->jobTitleRef?->name ?? $member?->job_title ?? '-' }}</td>
            </tr>
            <tr>
                <td style="{{ $label }}">الراتب الأساسي</td>
                <td style="{{ $value }} font-money">{{ number_format((float) ($member?->basic_salary ?? 0), 2) }} ج.م</td>
                <td style="{{ $label }}">الصفة</td>
                <td style="{{ $value }}">{{ $member?->is_founder ? 'عضو مؤسس' : 'عضو عامل' }}</td>
            </tr>
        </tbody>
    </table>

    {{-- ثالثاً: تفصيل احتساب الميزة --}}
    @php
        $isAdjustment = $claim->isAdjustment();
        $diffSummary = $claim->snapshot['difference_summary'] ?? ($claim->calculation_snapshot['difference_summary'] ?? []);
        $parentBreakdown = $claim->snapshot['parent_settlement_breakdown'] ?? ($claim->calculation_snapshot['parent_settlement_breakdown'] ?? []);
        $origPaidInAdj = (float) ($diffSummary['original_paid'] ?? ($claim->calculation_snapshot['original_paid'] ?? ($claim->parentClaim ? ($claim->parentClaim->original_disbursed_amount ?: $claim->parentClaim->calculated_amount) : 0)));
        $prevAdjInAdj = (float) ($diffSummary['previous_adjustments_total'] ?? ($claim->calculation_snapshot['previous_adjustments_total'] ?? 0));
        $finalBenefit = (float) ($result['final_benefit'] ?? $claim->calculated_amount);
        $loanDeduction = (float) ($result['loan_deductions'] ?? 0);
        $secondmentDeduction = (float) ($result['secondment_deductions'] ?? 0);
        $manualDeductions = $result['manual_deductions'] ?? [];
        $manualDeductionsTotal = (float) ($result['manual_deductions_total'] ?? 0);
        $totalDeductions = (float) ($result['total_deductions'] ?? ($loanDeduction + $secondmentDeduction + $manualDeductionsTotal));
        $postEntitlementNet = (float) ($diffSummary['new_calculated'] ?? ($result['net_benefit'] ?? ($finalBenefit - $totalDeductions)));
        $netBenefit = $isAdjustment
            ? (float) ($diffSummary['difference_due'] ?? $claim->calculated_amount)
            : (float) ($result['net_benefit'] ?? ($finalBenefit - $totalDeductions));
        $breakdown = $result['detailed_breakdown'] ?? [];
        $actualFactor = $breakdown['actual_factor'] ?? null;
        $actualAmount = $breakdown['actual_amount'] ?? ($result['actual_service_benefit'] ?? null);
        $previousFactor = $breakdown['previous_factor'] ?? null;
        $previousAmount = $breakdown['previous_amount'] ?? ($result['past_service_benefit'] ?? null);
        $previousYears = (float) ($data['previous_years'] ?? ($result['previous_years'] ?? 0));
        $salarySource = $result['salary_source'] ?? ($claim->snapshot['salary_resolution']['source'] ?? null);
        $salaryReferenceDate = $result['salary_reference_date'] ?? null;
        $studyName = $result['study_name'] ?? $claim->actuarialStudy?->study_name;
        $studyNumber = $result['study_number'] ?? $claim->actuarialStudy?->study_number;
        $studyPeriod = $result['study_period'] ?? null;
        $committee = $claim->snapshot['committee'] ?? null;
        $resourcesCheck = $claim->snapshot['resources_check'] ?? null;
    @endphp

    <div class="section-header">ثالثاً: تفصيل احتساب الميزة التأمينية</div>

    <table class="data-table">
        <tbody>
            <tr>
                <td style="{{ $label }}">أجر الاشتراك المعتمد</td>
                <td style="{{ $value }} font-money">{{ number_format((float) ($data['basic_salary'] ?? 0), 2) }} ج.م</td>
                <td style="{{ $label }}">مصدر الأجر</td>
                <td style="{{ $value }}">{{ $salarySource ?: '-' }}</td>
            </tr>
            <tr>
                <td style="{{ $label }}">الحالة اللائحية المطبقة</td>
                <td colspan="3">{{ $result['case_title'] ?? $claim->case_type_name }}</td>
            </tr>
            <tr>
                <td style="{{ $label }}">مدة الاشتراك الفعلي</td>
                <td style="{{ $value }}">
                    {{ $breakdown['actual_duration_text'] ?? (isset($data['actual_years']) ? number_format((float) $data['actual_years'], 2) . ' سنة' : '-') }}
                </td>
                <td style="{{ $label }}">معامل الخدمة الفعلية</td>
                <td style="{{ $value }}">{{ $actualFactor !== null ? number_format((float) $actualFactor, 2) . ' شهر/سنة' : '-' }}</td>
            </tr>
            <tr>
                <td style="{{ $label }}">ميزة الخدمة الفعلية</td>
                <td style="{{ $value }} font-money">{{ $actualAmount !== null ? number_format((float) $actualAmount, 2) . ' ج.م' : '-' }}</td>
                <td style="{{ $label }}">ميزة الخدمة السابقة</td>
                <td style="{{ $value }} font-money">
                    @if($previousYears > 0 || (float) $previousAmount > 0)
                        {{ number_format((float) $previousAmount, 2) }} ج.م
                        <span style="color: #64748B;">({{ number_format((float) $previousYears, 2) }} سنة × {{ number_format((float) $previousFactor, 2) }})</span>
                    @else
                        لا تنطبق
                    @endif
                </td>
            </tr>
            <tr>
                <td style="{{ $label }}">الميزة الأساسية</td>
                <td style="{{ $value }} font-money">{{ number_format((float) ($result['base_benefit'] ?? 0), 2) }} ج.م</td>
                <td style="{{ $label }}">تاريخ الأجر المرجعي</td>
                <td style="{{ $value }}" class="font-num">{{ $salaryReferenceDate ? \App\Support\Reports\Format::date($salaryReferenceDate) : '-' }}</td>
            </tr>
            @if($isAdjustment)
                <tr>
                    <td style="{{ $label }}">إجمالي الميزة قبل الاستقطاعات</td>
                    <td style="{{ $value }} font-money">{{ number_format($finalBenefit, 2) }} ج.م</td>
                    <td style="{{ $label }}">صافي الاستحقاق بعد التعديل</td>
                    <td style="{{ $value }} font-money">{{ number_format($postEntitlementNet, 2) }} ج.م</td>
                </tr>
                <tr>
                    <td style="{{ $label }} color: #991B1B;">
                        يخصم ما سبق صرفه وتسويته (#{{ $claim->parent_claim_id }})
                        @if(!empty($parentBreakdown['net_disbursed']) && $parentBreakdown['net_disbursed'] != $origPaidInAdj)
                            <div style="font-size: 8px; color: #64748B; font-weight: normal;">(المنصرف بشيك: {{ number_format($parentBreakdown['net_disbursed'], 2) }} ج.م)</div>
                        @endif
                    </td>
                    <td style="{{ $value }} font-money; color: #991B1B;">- {{ number_format($origPaidInAdj, 2) }} ج.م</td>
                    <td style="{{ $label }}">مطالبات فروق سابقة</td>
                    <td style="{{ $value }} font-money">{{ $prevAdjInAdj > 0 ? ('- ' . number_format($prevAdjInAdj, 2) . ' ج.م') : 'لا توجد (0.00 ج.م)' }}</td>
                </tr>
                @if($hasFractionDeduction)
                    <tr>
                        <td style="{{ $label }} color: #0369A1;">يخصم كسور عشرية (إيرادات أخرى 4201)</td>
                        <td style="{{ $value }} font-money; color: #0369A1;">- {{ number_format($fractionDeducted, 2) }} ج.م</td>
                        <td style="{{ $label }}">أصل الفروق قبل خصم الكسور</td>
                        <td style="{{ $value }} font-money">{{ number_format($netBenefit, 2) }} ج.م</td>
                    </tr>
                    <tr class="totals-row">
                        <td style="text-align: right;">صافي الفروق المستحقة للصرف بالشيك (قيمة صحيحة)</td>
                        <td class="font-money" style="font-size: 11pt; color: #047857;">{{ number_format($actualDisbursedBenefit, 2) }} ج.م</td>
                        <td style="text-align: right; color: #065F46;">فقط وقدره</td>
                        <td style="font-size: 8.5pt; color: #065F46;">{{ \App\Services\TafqeetService::inWords($actualDisbursedBenefit) }}</td>
                    </tr>
                @else
                    <tr class="totals-row">
                        <td style="text-align: right;">صافي الفروق المستحقة للصرف</td>
                        <td class="font-money" style="font-size: 11pt; color: #047857;">{{ number_format($netBenefit, 2) }} ج.م</td>
                        <td style="text-align: right; color: #065F46;">فقط وقدره</td>
                        <td style="font-size: 8.5pt; color: #065F46;">{{ \App\Services\TafqeetService::inWords($netBenefit) }}</td>
                    </tr>
                @endif
            @else
                @if($hasFractionDeduction)
                    <tr>
                        <td style="{{ $label }}">إجمالي الميزة قبل الاستقطاعات</td>
                        <td style="{{ $value }} font-money">{{ number_format($finalBenefit, 2) }} ج.م</td>
                        <td style="{{ $label }} color: #0369A1;">يخصم كسور عشرية (إيرادات أخرى 4201)</td>
                        <td style="{{ $value }} font-money; color: #0369A1;">- {{ number_format($fractionDeducted, 2) }} ج.م</td>
                    </tr>
                    <tr class="totals-row">
                        <td style="text-align: right;">صافي الميزة المستحقة للصرف بالشيك (قيمة صحيحة)</td>
                        <td class="font-money" style="font-size: 11pt; color: #047857;">{{ number_format($actualDisbursedBenefit, 2) }} ج.م</td>
                        <td style="text-align: right; color: #065F46;">فقط وقدره</td>
                        <td style="font-size: 8.5pt; color: #065F46;">{{ \App\Services\TafqeetService::inWords($actualDisbursedBenefit) }}</td>
                    </tr>
                @else
                    <tr class="totals-row">
                        <td style="text-align: right;">إجمالي الميزة قبل الاستقطاعات</td>
                        <td class="font-money">{{ number_format($finalBenefit, 2) }} ج.م</td>
                        <td style="text-align: right;">صافي الميزة المستحقة للصرف</td>
                        <td class="font-money" style="font-size: 11pt; color: #047857;">{{ number_format($netBenefit, 2) }} ج.م</td>
                    </tr>
                @endif
            @endif
            @if($totalDeductions > 0)
                <tr>
                    <td style="{{ $label }}">خصم تسوية القروض</td>
                    <td style="{{ $value }} font-money">
                        @if($loanDeduction > 0)
                            - {{ number_format($loanDeduction, 2) }} ج.م
                        @else
                            لا توجد (0.00 ج.م)
                        @endif
                    </td>
                    <td style="{{ $label }}">خصم متأخرات الإعارة وعوائدها</td>
                    <td style="{{ $value }} font-money">
                        @if($secondmentDeduction > 0)
                            - {{ number_format($secondmentDeduction, 2) }} ج.م
                        @else
                            لا توجد (0.00 ج.م)
                        @endif
                    </td>
                </tr>
                @if(!empty($manualDeductions) && count($manualDeductions) > 0)
                    @foreach($manualDeductions as $mDed)
                        <tr>
                            <td style="{{ $label }}">استقطاع: {{ $mDed['name'] }}</td>
                            <td style="{{ $value }} font-money" style="color: #DC2626;">- {{ number_format((float) $mDed['amount'], 2) }} ج.م</td>
                            <td style="{{ $label }}">ملاحظات / السند</td>
                            <td style="{{ $value }}">{{ ($mDed['notes'] ?? null) ?: '-' }}</td>
                        </tr>
                    @endforeach
                @endif
                <tr style="background-color: #FEF2F2; font-weight: bold;">
                    <td style="text-align: right; color: #991B1B;">إجمالي كافة الاستقطاعات</td>
                    <td class="font-money" style="color: #991B1B;">- {{ number_format($totalDeductions, 2) }} ج.م</td>
                    <td style="text-align: right; color: #065F46;">فقط وقدره صافي الصرف</td>
                    <td style="font-size: 8.5pt; color: #065F46;">{{ \App\Services\TafqeetService::inWords($actualDisbursedBenefit) }}</td>
                </tr>
            @else
                <tr>
                    <td style="{{ $label }}">إجمالي الاستقطاعات</td>
                    <td style="{{ $value }} font-money">لا توجد استقطاعات (0.00 ج.م)</td>
                    <td style="{{ $label }}">فقط وقدره صافي الصرف</td>
                    <td style="{{ $value }} font-size: 8.5pt;">{{ \App\Services\TafqeetService::inWords($actualDisbursedBenefit) }}</td>
                </tr>
            @endif
        </tbody>
    </table>

    @if(!empty($result['rule_applied']))
        <div style="margin-bottom: 8px; font-size: 8.5pt; color: #334155;">
            <strong>السند المطبق:</strong> {{ $result['rule_applied'] }}
        </div>
    @endif

    {{-- رابعاً: الاعتمادات --}}
    <div class="section-header">رابعاً: الاعتمادات والسند اللائحي</div>

    <table class="data-table">
        <tbody>
            <tr>
                <td style="{{ $label }}">أعدّها</td>
                <td style="{{ $value }}">{{ $claim->creator?->name ?? '-' }}</td>
                <td style="{{ $label }}">تاريخ التقديم</td>
                <td style="{{ $value }}" class="font-num">{{ \App\Support\Reports\Format::date($claim->created_at) }}</td>
            </tr>
            <tr>
                <td style="{{ $label }}">اعتمدها</td>
                <td style="{{ $value }} font-weight: bold;">
                    {{ $claim->approver?->name ?? 'بانتظار الاعتماد' }}
                </td>
                <td style="{{ $label }}">تاريخ الاعتماد</td>
                <td style="{{ $value }}" class="font-num">
                    {{ $claim->approved_at ? \App\Support\Reports\Format::date($claim->approved_at) : '-' }}
                </td>
            </tr>
            <tr>
                <td style="{{ $label }}">السند اللائحي</td>
                <td style="{{ $value }}">
                    @if($claim->bylawVersion)
                        لائحة إصدار {{ $claim->bylawVersion->version_no }}
                    @else
                        {{ $claim->rule_version ?: '-' }}
                    @endif
                </td>
                <td style="{{ $label }}">الدراسة الاكتوارية</td>
                <td style="{{ $value }}">
                    @if($studyName)
                        {{ $studyName }}@if($studyNumber) (دراسة رقم {{ $studyNumber }})@endif
                    @else
                        -
                    @endif
                </td>
            </tr>
            @if($studyPeriod)
                <tr>
                    <td style="{{ $label }}">فترة سريان الدراسة</td>
                    <td colspan="3">{{ $studyPeriod }}</td>
                </tr>
            @endif
            @if($committee)
                <tr>
                    <td style="{{ $label }}">قرار اللجنة</td>
                    <td style="{{ $value }} font-weight: bold;">
                        {{ ($committee['decision'] ?? null) === 'approved' ? 'موافقة اللجنة' : 'رفض اللجنة' }}
                        @if(!empty($committee['reference']))
                            — {{ $committee['reference'] }}
                        @endif
                    </td>
                    <td style="{{ $label }}">تاريخ قرار اللجنة</td>
                    <td style="{{ $value }}" class="font-num">{{ \App\Support\Reports\Format::date($committee['date'] ?? null) }}</td>
                </tr>
                @if(!empty($committee['notes']))
                    <tr>
                        <td style="{{ $label }}">ملاحظات اللجنة</td>
                        <td colspan="3">{{ $committee['notes'] }}</td>
                    </tr>
                @endif
            @endif
            @if($resourcesCheck)
                <tr>
                    <td style="{{ $label }}">فحص المادة 5</td>
                    <td style="{{ $value }} font-weight: bold; color: #B45309;">تم تجاوز الفحص مؤقتاً</td>
                    <td style="{{ $label }}">سارٍ حتى</td>
                    <td style="{{ $value }}" class="font-num">{{ \App\Support\Reports\Format::date($resourcesCheck['enforcement_until'] ?? null) }}</td>
                </tr>
            @endif
            @if($claim->review_notes)
                <tr>
                    <td style="{{ $label }}">ملاحظات وقرار المراجعة</td>
                    <td colspan="3" style="line-height: 1.6;">{{ $claim->review_notes }}</td>
                </tr>
            @endif
        </tbody>
    </table>

    <div style="margin-top: 8px; font-size: 8pt; color: #64748B; text-align: center;">
        هذه المذكرة صادرة آلياً من نظام سند المالي والمحاسبي وتشمل بيانات المطالبة والعضو وتفصيل الاحتساب والاعتمادات؛
        تُستكمل القيود والشيكات والتسليم في القسم المخصص لها.
    </div>

@endsection
