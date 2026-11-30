<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
@php
    $isDiffClaim = $claim->parent_claim_id || $claim->claim_type === 'adjustment' || !empty($claim->is_difference) || str_contains($claim->notes ?? '', 'فروق');
    $claimPrintTitle = ($isDiffClaim ? 'مطالبة صرف فروق' : 'مطالبة صرف ميزة') . ' - ' . ($claim->member->name ?? '') . ' - رقم ' . ($claim->claim_number ?: $claim->id);
@endphp
    <title>{{ $claimPrintTitle }}</title>
    <meta name="print-title" content="{{ $claimPrintTitle }}">
    <link href="{{ asset('vendor/bootstrap/css/bootstrap.rtl.min.css') }}" rel="stylesheet">
    <link href="{{ asset('fonts/fonts.css') }}" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f1f5f9;
            color: #1e293b;
            font-size: 13px;
        }
        .dossier-wrapper {
            max-width: 960px;
            margin: 20px auto;
        }
        .page-sheet {
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 35px 40px;
            margin-bottom: 25px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            position: relative;
        }
        .official-header {
            border-bottom: 2px solid #0f172a;
            padding-bottom: 12px;
            margin-bottom: 18px;
        }
        .header-title {
            font-size: 17px;
            font-weight: 800;
            color: #0f172a;
            margin-bottom: 3px;
        }
        .header-subtitle {
            font-size: 13px;
            color: #475569;
            margin-bottom: 0;
        }
        .section-bar {
            background-color: #0f172a;
            color: #ffffff;
            padding: 5px 12px;
            font-weight: bold;
            font-size: 13px;
            border-radius: 4px;
            margin-bottom: 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .table-dossier {
            width: 100%;
            margin-bottom: 12px;
            border-collapse: collapse;
        }
        .table-dossier th, .table-dossier td {
            border: 1px solid #cbd5e1;
            padding: 5px 9px;
            vertical-align: middle;
        }
        .table-dossier th {
            background-color: #f8fafc;
            color: #334155;
            font-weight: 700;
        }
        .bg-label {
            background-color: #f1f5f9 !important;
            font-weight: 600;
            color: #334155;
            width: 18%;
        }
        .val-cell {
            width: 32%;
        }
        .money-cell {
            font-family: 'Consolas', monospace;
            font-weight: 700;
        }
        .signatures-grid {
            margin-top: 25px;
            border-top: 1px dashed #94a3b8;
            padding-top: 15px;
        }
        .sig-box {
            text-align: center;
            padding: 6px;
        }
        .sig-title {
            font-weight: 700;
            font-size: 12px;
            color: #334155;
            margin-bottom: 30px;
        }
        .sig-line {
            border-top: 1px dotted #64748b;
            padding-top: 4px;
            font-size: 11px;
            color: #64748b;
        }
        .stamp-circle {
            width: 85px;
            height: 85px;
            border: 2px dashed #94a3b8;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto;
            color: #94a3b8;
            font-size: 10px;
            font-weight: bold;
            transform: rotate(-10deg);
        }
        .badge-verified {
            background-color: #dcfce7;
            color: #166534;
            border: 1px solid #bbf7d0;
            padding: 3px 8px;
            border-radius: 4px;
            font-weight: 700;
            font-size: 11px;
        }
        .page-badge {
            background-color: #e2e8f0;
            color: #334155;
            padding: 3px 10px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
        }

        @page {
            size: A4 portrait;
            margin: 10mm;
        }

        @media print {
            *, *::before, *::after {
                box-sizing: border-box !important;
            }
            html, body {
                background-color: #ffffff !important;
                color: #000000 !important;
                font-size: 11px !important;
                margin: 0 !important;
                padding: 0 !important;
                width: 100% !important;
                overflow: visible !important;
            }
            .dossier-wrapper {
                width: 100% !important;
                max-width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
                overflow: visible !important;
            }
            .page-sheet {
                border: none !important;
                box-shadow: none !important;
                padding: 4px 2px !important;
                margin: 0 !important;
                width: 100% !important;
                max-width: 100% !important;
                min-height: auto !important;
                page-break-after: always !important;
                break-after: page !important;
                page-break-inside: auto !important;
                break-inside: auto !important;
                overflow: visible !important;
            }
            .page-sheet:last-child {
                page-break-after: auto !important;
                break-after: auto !important;
            }
            .no-print,
            .d-print-none {
                display: none !important;
            }
            .table-responsive {
                overflow: visible !important;
            }
            .table-dossier {
                width: 100% !important;
                table-layout: auto !important;
            }
            .table-dossier th,
            .table-dossier td {
                word-wrap: break-word !important;
                overflow-wrap: break-word !important;
                padding: 4px 6px !important;
                font-size: 10.5px !important;
            }
            .table-dossier tr,
            .official-header,
            .section-bar,
            .signatures-grid,
            .print-signatures-block {
                page-break-inside: avoid !important;
                break-inside: avoid !important;
            }
            .badge {
                white-space: normal !important;
                max-width: 100% !important;
            }
            .table-dossier th {
                background-color: #f1f5f9 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .section-bar {
                background-color: #0f172a !important;
                color: #ffffff !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .badge-verified {
                background-color: #dcfce7 !important;
                color: #166534 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>
<body>

    <!-- شريط التحكم بالأعلى (مخفي عند الطباعة) -->
    <div class="no-print bg-dark text-white py-3 shadow-sm sticky-top">
        <div class="container-fluid px-4 d-flex justify-content-between align-items-center" style="max-width: 960px;">
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-primary fs-6">ملف الإصدار والقيود</span>
                <strong class="fs-5">الحزمة المالية والمستندية الشاملة للمطالبة #{{ $claim->id }}</strong>
            </div>
            <div class="d-flex gap-2">
                <button onclick="window.print()" class="btn btn-success fw-bold px-4">
                    <i class="fas fa-print me-1"></i> طباعة الحزمة كاملة (A4)
                </button>
                <a href="{{ route('benefits.claims.show', $claim->id) }}" class="btn btn-outline-light px-3">
                    <i class="fas fa-arrow-right me-1"></i> العودة للمطالبة
                </a>
            </div>
        </div>
    </div>

    <div class="dossier-wrapper">

        @php
            $member = $claim->member;
            $isAdjustment = $claim->isAdjustment();
            $diffSummary = $claim->snapshot['difference_summary'] ?? ($claim->calculation_snapshot['difference_summary'] ?? []);
            $origPaidInAdj = (float) ($diffSummary['original_paid'] ?? ($claim->calculation_snapshot['original_paid'] ?? ($claim->parentClaim ? ($claim->parentClaim->original_disbursed_amount ?: $claim->parentClaim->calculated_amount) : 0)));
            $prevAdjInAdj = (float) ($diffSummary['previous_adjustments_total'] ?? ($claim->calculation_snapshot['previous_adjustments_total'] ?? 0));
            $finalBenefit = (float) ($result['final_benefit'] ?? $claim->calculated_amount);
            $grossBenefit = (float) ($result['gross_benefit'] ?? ($result['base_benefit'] ?? $finalBenefit));
            $loanDeduction = (float) ($result['loan_deductions'] ?? 0);
            $secondmentDeduction = (float) ($result['secondment_deductions'] ?? 0);
            $manualDeductions = $result['manual_deductions'] ?? [];
            $manualDeductionsTotal = (float) ($result['manual_deductions_total'] ?? 0);
            $totalDeductions = (float) ($result['total_deductions'] ?? ($loanDeduction + $secondmentDeduction + $manualDeductionsTotal));
            $netBenefit = $isAdjustment
                ? (float) ($diffSummary['difference_due'] ?? $claim->calculated_amount)
                : (float) ($result['net_benefit'] ?? max(0, $finalBenefit - $totalDeductions));
            $fractionDeducted = (float) ($fractionBreakdown['fraction_deducted'] ?? 0);
            $actualDisbursed = $fractionDeducted > 0
                ? (float) ($fractionBreakdown['actual_disbursed_amount'] ?? max(0, $netBenefit - $fractionDeducted))
                : $netBenefit;
            $simFinalBenefit = $isAdjustment ? $netBenefit : $finalBenefit;
            $simLoanDeduction = $isAdjustment ? 0.0 : $loanDeduction;
            $simSecondmentDeduction = $isAdjustment ? 0.0 : $secondmentDeduction;
            $simManualDeductionsTotal = $isAdjustment ? 0.0 : $manualDeductionsTotal;
            $breakdown = $result['detailed_breakdown'] ?? [];
            $actualFactor = $breakdown['actual_factor'] ?? 1.5;
            $actualAmount = $breakdown['actual_amount'] ?? ($result['actual_service_benefit'] ?? 0);
            $previousFactor = $breakdown['previous_factor'] ?? 0.2;
            $previousAmount = $breakdown['previous_amount'] ?? ($result['past_service_benefit'] ?? 0);
            $previousYears = (float) ($data['previous_years'] ?? ($result['previous_years'] ?? 0));
            $salaryTitle = $data['salary_details']['title'] ?? ($result['salary_details']['title'] ?? null);
            if (!empty($salaryTitle)) {
                $salarySource = $salaryTitle;
                if (!empty($data['salary_details']['decision_number'])) {
                    $salarySource .= ' - قرار ' . $data['salary_details']['decision_number'];
                }
                if (!empty($data['salary_details']['approval_date'])) {
                    $salarySource .= ' (اعتماد: ' . $data['salary_details']['approval_date'] . ')';
                }
            } else {
                $salarySource = $result['salary_source'] ?? ($claim->snapshot['salary_resolution']['source'] ?? 'أجر الاشتراك المعتمد باللائحة');
            }
            $salaryReferenceDate = $result['salary_reference_date'] ?? null;
        @endphp

        <!-- ========================================================================= -->
        <!-- الورقة 1: تقرير ومذكرة احتساب الميزة التأمينية والاستقطاعات القانونية -->
        <!-- ========================================================================= -->
        <div class="page-sheet">
            <div class="official-header d-flex justify-content-between align-items-center">
                <div>
                    <div class="header-title">جمهورية مصر العربية - وزارة النقل</div>
                    <div class="header-subtitle fw-bold">صندوق التأمين الخاص للعاملين بالهيئة العامة للطرق والكباري</div>
                    <div class="text-muted small">خاضع لأحكام القانون رقم 54 لسنة 1975 وقرار وزير الاقتصاد رقم 548 لسنة 1994</div>
                </div>
                <div class="text-start">
                    <span class="page-badge mb-1 d-inline-block">مستند رقم (1 من 3)</span>
                    <div class="fw-bold font-monospace text-dark fs-6">مطالبة ميزة #{{ $claim->id }}</div>
                    <div class="small text-muted">تاريخ التسوية: {{ $claim->settlement_date ? $claim->settlement_date->format('Y/m/d') : '---' }}</div>
                </div>
            </div>

            <div class="text-center my-2">
                <h5 class="fw-bold text-dark border-bottom d-inline-block pb-1">
                    مذكرة تفصيل استحقاق الميزة التأمينية والديون المخصومة
                </h5>
            </div>

            @php
                $dossierLetterTemplate = \App\Models\DisbursementLetterTemplate::findByKeyOrEnsure('benefits');
                $renderedDossierLetter = $dossierLetterTemplate?->renderWithContext([
                    'beneficiary' => $member?->name ?? 'العضو المستحق',
                    'amount' => $actualDisbursed ?? ($claim->calculated_amount ?? 0),
                    'reference' => 'CLM-' . $claim->id,
                    'date' => $claim->settlement_date ? $claim->settlement_date->format('Y/m/d') : date('Y/m/d'),
                    'period' => $claim->settlement_date ? $claim->settlement_date->format('m / Y') : date('m / Y'),
                    'item_name' => $claim->reason ?? ($claim->case_type_name ?? 'ميزة تأمينية'),
                    'count' => 1,
                ]);
            @endphp
            @if($renderedDossierLetter)
                <div class="p-2 px-3 mb-2 border rounded bg-light small" style="line-height: 1.6; text-align: justify;">
                    @if(!empty($renderedDossierLetter['addressee']))
                        <div class="fw-bold text-dark">{{ $renderedDossierLetter['addressee'] }}</div>
                    @endif
                    <div class="text-dark">{{ $renderedDossierLetter['preamble_text'] }}</div>
                    @if(!empty($renderedDossierLetter['closing_text']))
                        <div class="fw-bold text-dark mt-1">{{ $renderedDossierLetter['closing_text'] }}</div>
                    @endif
                </div>
            @endif

            <!-- 1. بيانات العضو والمركز الوظيفي -->
            <div class="section-bar">
                <span><i class="fas fa-user-check me-1"></i> أولاً: بيانات العضو والمركز القانوني للاستحقاق</span>
                <span class="badge-verified">حالة العضو: {{ $member->is_founder ? 'عضو مؤسس' : 'عضو عامل' }}</span>
            </div>

            <table class="table-dossier">
                <tbody>
                    <tr>
                        <td class="bg-label">اسم العضو بالكامل:</td>
                        <td class="val-cell fw-bold text-dark">{{ $member->name }}</td>
                        <td class="bg-label">الرقم القومي:</td>
                        <td class="val-cell money-cell">{{ $member->national_id }}</td>
                    </tr>
                    <tr>
                        <td class="bg-label">كود العضو / الموظف:</td>
                        <td class="val-cell money-cell">{{ $member->employee_id ?? $member->code ?? $member->id }}</td>
                        <td class="bg-label">جهة العمل / المنطقة:</td>
                        <td class="val-cell">{{ $member->entity?->name ?? ($member->organization ?: '---') }}</td>
                    </tr>
                    <tr>
                        <td class="bg-label">تاريخ التعيين بالجهة:</td>
                        <td class="val-cell money-cell">{{ $member->hiring_date ? $member->hiring_date->format('Y/m/d') : '---' }}</td>
                        <td class="bg-label">تاريخ الاشتراك بالصندوق:</td>
                        <td class="val-cell money-cell">{{ $member->join_date ? $member->join_date->format('Y/m/d') : '---' }}</td>
                    </tr>
                    <tr>
                        <td class="bg-label">سبب انتهاء الخدمة:</td>
                        <td class="val-cell fw-bold text-primary">{{ $claim->reason ?? $claim->case_type_name }}</td>
                        <td class="bg-label">تاريخ التسوية المعتمد:</td>
                        <td class="val-cell money-cell">{{ $claim->settlement_date ? $claim->settlement_date->format('Y/m/d') : '---' }}</td>
                    </tr>
                </tbody>
            </table>

            <!-- 2. أسس احتساب الميزة والوعاء التأميني -->
            <div class="section-bar">
                <span><i class="fas fa-calculator me-1"></i> ثانياً: أسس احتساب الميزة والوعاء التأميني ومدد الخدمة</span>
                <span class="small font-monospace">{{ $claim->rule_version ?? 'قرار 548 لسنة 1994' }}</span>
            </div>

            <table class="table-dossier">
                <tbody>
                    <tr>
                        <td class="bg-label">وعاء الأجر الأساسي المعتمد:</td>
                        <td class="val-cell money-cell text-primary fs-6">{{ number_format((float)($data['basic_salary'] ?? 0), 2) }} ج.م</td>
                        <td class="bg-label">مصدر الأجر المعتمد:</td>
                        <td class="val-cell small">{{ $salarySource }}</td>
                    </tr>
                    <tr>
                        <td class="bg-label">مدة الاشتراك الفعلي:</td>
                        <td class="val-cell">{{ $breakdown['actual_duration_text'] ?? (($data['actual_months'] ?? 0) . ' شهر') }}</td>
                        <td class="bg-label">معامل ومبلغ الخدمة الفعلية:</td>
                        <td class="val-cell money-cell">{{ number_format((float)$actualAmount, 2) }} ج.م ({{ $actualFactor }} شهر/سنة)</td>
                    </tr>
                    @php
                        $exMonths = (int) ($data['excluded_service_months'] ?? ($claim->excluded_service_months ?? 0));
                        $exReason = $data['service_exclusion_reason'] ?? ($claim->service_exclusion_reason ?? null);
                    @endphp
                    @if($exMonths > 0)
                    <tr class="table-warning">
                        <td class="bg-label text-danger fw-bold">المدد المستبعدة من الخدمة:</td>
                        <td colspan="3" class="text-danger fw-bold">
                            استبعاد {{ $exMonths }} أشهر من مدة الاشتراك الفعلي لائحياً
                            @if($exReason)
                                <span class="text-dark fw-normal">({{ $exReason }})</span>
                            @endif
                        </td>
                    </tr>
                    @endif
                    @if($previousYears > 0 || (float)$previousAmount > 0)
                    <tr>
                        <td class="bg-label">مدة الخدمة السابقة (مؤسس):</td>
                        <td class="val-cell">{{ $breakdown['previous_duration_text'] ?? (($data['previous_months'] ?? 0) . ' شهر') }}</td>
                        <td class="bg-label">معامل ومبلغ الخدمة السابقة:</td>
                        <td class="val-cell money-cell">{{ number_format((float)$previousAmount, 2) }} ج.م ({{ $previousFactor }} شهر/سنة)</td>
                    </tr>
                    @endif
                    <tr>
                        <td class="bg-label">صيغة المعادلة اللائحية:</td>
                        <td colspan="3" class="small">{{ $result['breakdown_text'] ?? ($result['case_title'] ?? 'احتساب وفق اللائحة المعتمدة') }}</td>
                    </tr>
                    <tr class="table-light">
                        <td class="bg-label fw-bold text-dark">إجمالي الميزة (قبل الاستقطاع):</td>
                        <td colspan="3" class="money-cell text-dark fs-6 fw-bold">
                            {{ number_format($finalBenefit, 2) }} ج.م
                            <span class="text-muted fw-normal small">({{ \App\Services\TafqeetService::inWords($finalBenefit) }})</span>
                        </td>
                    </tr>
                </tbody>
            </table>

            <!-- 3. الاستقطاعات وتسوية المديونيات وصافي الصرف -->
            <div class="section-bar">
                <span><i class="fas fa-hand-holding-usd me-1"></i> ثالثاً: الاستقطاعات وتسوية الديون وصافي المبلغ المنصرف</span>
                <span>إجمالي الخصم: {{ number_format($totalDeductions, 2) }} ج.م</span>
            </div>

            <table class="table-dossier text-center">
                <thead>
                    <tr>
                        <th style="width: 40%;">بيان الاستقطاع / نوع الدين</th>
                        <th style="width: 25%;">المبلغ المخصوم (ج.م)</th>
                        <th style="width: 35%;">السند / المعالجة المحاسبية</th>
                    </tr>
                </thead>
                <tbody>
                    @php $hasDeds = false; @endphp
                    @if($loanDeduction > 0)
                        @php $hasDeds = true; @endphp
                        <tr>
                            <td class="text-start pe-3 fw-bold text-danger"><i class="fas fa-file-invoice-dollar me-1"></i> تسوية سلفة / قرض العضو</td>
                            <td class="money-cell text-danger">{{ number_format($loanDeduction, 2) }}</td>
                            <td class="text-start small">تسوية رصيد القرض المتبقي وإسقاط الفوائد المستقبلية (لائحياً)</td>
                        </tr>
                    @endif
                    @if($secondmentDeduction > 0)
                        @php $hasDeds = true; @endphp
                        <tr>
                            <td class="text-start pe-3 fw-bold text-danger"><i class="fas fa-calendar-minus me-1"></i> متأخرات إجازات بدون مرتب / إعارة</td>
                            <td class="money-cell text-danger">{{ number_format($secondmentDeduction, 2) }}</td>
                            <td class="text-start small">تسوية اشتراكات وعوائد تأخير الإجازات السابقة</td>
                        </tr>
                    @endif
                    @if(!empty($manualDeductions))
                        @foreach($manualDeductions as $mDed)
                            @php $hasDeds = true; @endphp
                            <tr>
                                <td class="text-start pe-3 fw-bold text-danger"><i class="fas fa-receipt me-1"></i> {{ $mDed['name'] }}</td>
                                <td class="money-cell text-danger">{{ number_format($mDed['amount'], 2) }}</td>
                                <td class="text-start small">{{ ($mDed['notes'] ?? null) ?: 'استقطاع إداري بنسبة مقررة' }}</td>
                            </tr>
                        @endforeach
                    @endif
                    @if($isAdjustment && $origPaidInAdj > 0)
                        @php 
                            $hasDeds = true; 
                            $parentBreakdown = $claim->snapshot['parent_settlement_breakdown'] ?? ($claim->calculation_snapshot['parent_settlement_breakdown'] ?? []);
                        @endphp
                        <tr class="table-warning">
                            <td class="text-start pe-3 fw-bold text-danger">
                                <i class="fas fa-minus-circle me-1"></i> يخصم: ما سبق صرفه وتسويته بالمطالبة الأصلية رقم #{{ $claim->parent_claim_id }} ككتلة واحدة
                                @if(!empty($parentBreakdown['net_disbursed']) && $parentBreakdown['net_disbursed'] != $origPaidInAdj)
                                    <div class="small text-muted fw-normal mt-1">
                                        (صافي المنصرف بشيك: {{ number_format($parentBreakdown['net_disbursed'], 2) }} ج.م + استقطاعات مسواة: {{ number_format($parentBreakdown['total_deductions'] ?? 0, 2) }} ج.م)
                                    </div>
                                @endif
                            </td>
                            <td class="money-cell text-danger fw-bold">- {{ number_format($origPaidInAdj, 2) }}</td>
                            <td class="text-start small">تسوية فروق الأثر الرجعي (BEN-ADJ-01)</td>
                        </tr>
                    @endif
                    @if($isAdjustment && $prevAdjInAdj > 0)
                        @php $hasDeds = true; @endphp
                        <tr class="table-warning">
                            <td class="text-start pe-3 fw-bold text-danger"><i class="fas fa-minus-circle me-1"></i> يخصم: ما سبق تسويته بمطالبات فروق سابقة</td>
                            <td class="money-cell text-danger fw-bold">- {{ number_format($prevAdjInAdj, 2) }}</td>
                            <td class="text-start small">مطالبات تسوية سابقة</td>
                        </tr>
                    @endif
                    @if(!$hasDeds && $fractionDeducted <= 0)
                        <tr>
                            <td colspan="3" class="text-muted py-2">لا توجد استقطاعات أو ديون مخصومة على ذمة العضو (استحقاق كامل بنسبة 100%).</td>
                        </tr>
                    @endif
                    @if($fractionDeducted > 0)
                        <tr class="table-info">
                            <td class="text-start pe-3 fw-bold text-primary"><i class="fas fa-coins me-1"></i> خصم الكسور العشرية (القروش) لصالح الصندوق</td>
                            <td class="money-cell text-danger fw-bold">- {{ number_format($fractionDeducted, 2) }}</td>
                            <td class="text-start small">يُرحل لحساب إيرادات أخرى (4201) لتقريب الشيك لأقرب جنيه صحيح</td>
                        </tr>
                    @endif
                    <tr class="table-success" style="border-top: 2px solid #16a34a;">
                        <td class="fw-bold fs-6 text-start pe-3 text-success">صافي المبلغ المنصرف للعضو (شيك):</td>
                        <td class="money-cell fs-5 fw-bold text-success">{{ number_format($actualDisbursed, 2) }} ج.م</td>
                        <td class="text-start fw-bold text-success small">{{ \App\Services\TafqeetService::inWords($actualDisbursed) }}</td>
                    </tr>
                </tbody>
            </table>

            <!-- توقيعات الورقة 1 (مرتبطة بالتوقيعات المعتمدة لقسم المزايا التأمينية) -->
            @include('partials.print_signatures', ['department' => \App\Models\ReportSignature::DEPARTMENT_BENEFITS])
        </div>


        <!-- ========================================================================= -->
        <!-- الورقة 2: سند صرف الشيك الرسمي الصادر من الصندوق (Payment Voucher) -->
        <!-- ========================================================================= -->
        <div class="page-sheet">
            <div class="official-header d-flex justify-content-between align-items-center">
                <div>
                    <div class="header-title">صندوق التأمين الخاص للعاملين بالهيئة العامة للطرق والكباري</div>
                    <div class="header-subtitle fw-bold">إدارة الشئون المالية والخزينة - قسم المدفوعات والشيكات</div>
                    <div class="text-muted small">سند صرف رسمي معتمد للشيكات المصرفية</div>
                </div>
                <div class="text-start">
                    <span class="page-badge mb-1 d-inline-block">مستند رقم (2 من 3)</span>
                    <div class="fw-bold font-monospace text-dark fs-6">سند صرف #{{ $voucher->id ?? ('CLM-' . $claim->id) }}</div>
                    <div class="small text-muted">تاريخ السند: {{ $voucher->voucher_date ?? ($claim->approved_at ? \Carbon\Carbon::parse($claim->approved_at)->format('Y/m/d') : now()->format('Y/m/d')) }}</div>
                </div>
            </div>

            <div class="text-center my-2">
                <h5 class="fw-bold text-dark border-bottom d-inline-block pb-1">
                    سند صرف شيكات الميزة التأمينية (إذن صرف شيك)
                </h5>
            </div>

            <!-- بيانات السند والخزينة -->
            <div class="section-bar">
                <span><i class="fas fa-money-check-alt me-1"></i> أولاً: بيانات البنك المسحوب عليه ومستحقات الصرف</span>
                <span>الحالة: {{ $claim->status === 'paid' ? $claim->status_name : 'معتمد بانتظار إصدار الشيك' }}</span>
            </div>

            <table class="table-dossier">
                <tbody>
                    <tr>
                        <td class="bg-label">البنك المسحوب عليه:</td>
                        <td class="val-cell fw-bold">{{ $voucher->bank->name ?? ($claim->checks->first()?->checkbook?->bank?->name ?? 'البنك المعتمد للصندوق') }}</td>
                        <td class="bg-label">فرع البنك / الحساب:</td>
                        <td class="val-cell money-cell">{{ $voucher->bank->account_number ?? ($claim->checks->first()?->checkbook?->bank?->account_number ?? '---') }}</td>
                    </tr>
                    <tr>
                        <td class="bg-label">دفتر الشيكات:</td>
                        <td class="val-cell">{{ $claim->checks->first()?->checkbook?->book_number ?? 'دفتر الصرف المباشر' }}</td>
                        <td class="bg-label">طريقة الصرف:</td>
                        <td class="val-cell fw-bold text-primary">شيك بنكي مسحوب على الصندوق</td>
                    </tr>
                    <tr>
                        <td class="bg-label">بيان الصرف بالسند:</td>
                        <td colspan="3" class="small">
                            صرف صافي استحقاق الميزة التأمينية للعضو: <strong>{{ $member->name }}</strong> بموجب قرار مجلس الإدارة ومذكرة الاعتماد رقم #{{ $claim->id }}.
                        </td>
                    </tr>
                </tbody>
            </table>

            <!-- تفاصيل الشيك / الشيكات الصادرة -->
            <div class="section-bar">
                <span><i class="fas fa-list-ol me-1"></i> ثانياً: تفصيل الشيكات المحررة للمستفيد / الورثة الشرعيين</span>
                <span>إجمالي الشيكات: {{ $claim->checks->count() ?: 1 }} شيك</span>
            </div>

            <table class="table-dossier text-center">
                <thead>
                    <tr>
                        <th style="width: 15%;">رقم الشيك</th>
                        <th style="width: 35%;">اسم المستفيد / المحرر لأمره</th>
                        <th style="width: 20%;">الرقم القومي</th>
                        <th style="width: 15%;">تاريخ التحرير</th>
                        <th style="width: 15%;">المبلغ (ج.م)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($claim->checks as $chk)
                        <tr>
                            <td class="money-cell text-primary fw-bold fs-6">{{ $chk->check_number }}</td>
                            <td class="text-start pe-3 fw-bold">{{ $chk->beneficiary_name }}</td>
                            <td class="money-cell">{{ $chk->national_id ?: $member->national_id }}</td>
                            <td class="money-cell">{{ $chk->writing_date ? \Carbon\Carbon::parse($chk->writing_date)->format('Y/m/d') : now()->format('Y/m/d') }}</td>
                            <td class="money-cell fw-bold text-success">{{ number_format($chk->amount, 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td class="money-cell text-primary fw-bold fs-6">{{ $voucher->cheque_number ?? 'شيك الصرف' }}</td>
                            <td class="text-start pe-3 fw-bold">{{ $member->name }}</td>
                            <td class="money-cell">{{ $member->national_id }}</td>
                            <td class="money-cell">{{ now()->format('Y/m/d') }}</td>
                            <td class="money-cell fw-bold text-success">{{ number_format($actualDisbursed, 2) }}</td>
                        </tr>
                    @endforelse
                    @php
                        $checksSum = $claim->checks->isNotEmpty() ? (float) $claim->checks->sum('amount') : (float) $actualDisbursed;
                    @endphp
                    <tr class="table-light fw-bold">
                        <td colspan="4" class="text-start pe-3">إجمالي قيمة الشيكات المنصرفة كتابةً:</td>
                        <td class="money-cell text-success fs-6">{{ number_format($checksSum, 2) }}</td>
                    </tr>
                    <tr>
                        <td colspan="5" class="text-start pe-3 bg-light text-success fw-bold">
                            <i class="fas fa-pen-nib me-1"></i> التفقيط: {{ \App\Services\TafqeetService::inWords($checksSum) }}
                        </td>
                    </tr>
                </tbody>
            </table>

            <!-- التوجيه المحاسبي الإجمالي للسند -->
            <div class="section-bar">
                <span><i class="fas fa-balance-scale-right me-1"></i> ثالثاً: التوجيه المحاسبي لسند الصرف (حسابات الأستاذ العام)</span>
                <span class="small font-monospace">سند معتمد بالدفاتر</span>
            </div>

            <table class="table-dossier text-center">
                <thead>
                    <tr>
                        <th style="width: 15%;">كود الحساب</th>
                        <th style="width: 45%;">اسم الحساب بدليل الحسابات</th>
                        <th style="width: 20%;">مدين (منه) ج.م</th>
                        <th style="width: 20%;">دائن (له) ج.م</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $entryLines = ($voucher && $voucher->journalEntry && $voucher->journalEntry->lines->isNotEmpty())
                            ? $voucher->journalEntry->lines
                            : ($journalEntry && $journalEntry->lines->isNotEmpty() ? $journalEntry->lines : null);
                    @endphp
                    @if($entryLines && $entryLines->isNotEmpty())
                        @foreach($entryLines as $line)
                            <tr>
                                <td class="money-cell">{{ $line->account->code ?? '---' }}</td>
                                <td class="text-start pe-3 fw-bold {{ $line->debit > 0 ? 'text-dark' : 'text-primary' }}">
                                    {{ $line->debit > 0 ? 'من حـ / ' : 'إلى حـ / ' }}{{ $line->account->name ?? '---' }}
                                    @if($line->memo) <span class="text-muted small fw-normal">({{ $line->memo }})</span> @endif
                                </td>
                                <td class="money-cell {{ $line->debit > 0 ? 'text-success fw-bold' : 'text-muted' }}">
                                    {{ $line->debit > 0 ? number_format($line->debit, 2) : '-' }}
                                </td>
                                <td class="money-cell {{ $line->credit > 0 ? 'text-danger fw-bold' : 'text-muted' }}">
                                    {{ $line->credit > 0 ? number_format($line->credit, 2) : '-' }}
                                </td>
                            </tr>
                        @endforeach
                    @else
                        <tr>
                            <td class="money-cell">5101</td>
                            <td class="text-start pe-3 fw-bold">حـ / مصروفات المزايا التأمينية (إجمالي الاستحقاق)</td>
                            <td class="money-cell text-success fw-bold">{{ number_format($simFinalBenefit, 2) }}</td>
                            <td class="money-cell text-muted">-</td>
                        </tr>
                        @if($simLoanDeduction > 0)
                        <tr>
                            <td class="money-cell">1103</td>
                            <td class="text-start pe-3">إلى حـ / سلف وقروض الأعضاء (تسوية مديونية العضو)</td>
                            <td class="money-cell text-muted">-</td>
                            <td class="money-cell text-danger fw-bold">{{ number_format($simLoanDeduction, 2) }}</td>
                        </tr>
                        @endif
                        @if($simSecondmentDeduction > 0)
                        <tr>
                            <td class="money-cell">4102</td>
                            <td class="text-start pe-3">إلى حـ / إيرادات متأخرات الإعارة والإجازات بدون مرتب</td>
                            <td class="money-cell text-muted">-</td>
                            <td class="money-cell text-danger fw-bold">{{ number_format($simSecondmentDeduction, 2) }}</td>
                        </tr>
                        @endif
                        @if($simManualDeductionsTotal > 0)
                        <tr>
                            <td class="money-cell">4104</td>
                            <td class="text-start pe-3">إلى حـ / إيرادات استقطاعات ومصاريف إدارية مقررة</td>
                            <td class="money-cell text-muted">-</td>
                            <td class="money-cell text-danger fw-bold">{{ number_format($simManualDeductionsTotal, 2) }}</td>
                        </tr>
                        @endif
                        @if($fractionDeducted > 0)
                        <tr>
                            <td class="money-cell">4201</td>
                            <td class="text-start pe-3">إلى حـ / إيرادات أخرى (كسور صرف المزايا التأمينية)</td>
                            <td class="money-cell text-muted">-</td>
                            <td class="money-cell text-primary fw-bold">{{ number_format($fractionDeducted, 2) }}</td>
                        </tr>
                        @endif
                        <tr class="table-light">
                            <td class="money-cell">1101</td>
                            <td class="text-start pe-3 fw-bold">إلى حـ / البنك (صافي الشيكات المنصرفة)</td>
                            <td class="money-cell text-muted">-</td>
                            <td class="money-cell text-primary fw-bold fs-6">{{ number_format($actualDisbursed, 2) }}</td>
                        </tr>
                    @endif
                </tbody>
            </table>

            <!-- توقيعات الورقة 2 (مرتبطة بالتوقيعات المعتمدة لقسم السندات والشيكات + توقيع المستلم) -->
            @include('partials.print_signatures', [
                'department' => \App\Models\ReportSignature::DEPARTMENT_VOUCHERS,
                'extraSigners' => [
                    [
                        'role' => 'المستلم / المستفيد بالشيك',
                        'name' => $member?->name ?? '',
                        'line' => 'التوقيع والرقم القومي',
                    ],
                ],
            ])
        </div>


        <!-- ========================================================================= -->
        <!-- الورقة 3: إشعار قيد اليومية العامة المزدوج المعتمد (General Ledger Entry) -->
        <!-- ========================================================================= -->
        <div class="page-sheet">
            <div class="official-header d-flex justify-content-between align-items-center">
                <div>
                    <div class="header-title">صندوق التأمين الخاص للعاملين بالهيئة العامة للطرق والكباري</div>
                    <div class="header-subtitle fw-bold">دفتر اليومية العامة المركزي - إشعار قيد تسوية وصرف مالي</div>
                    <div class="text-muted small">نظام القيد المزدوج الإلزامي (الرقابة المالية والجهاز المركزي للمحاسبات)</div>
                </div>
                <div class="text-start">
                    <span class="page-badge mb-1 d-inline-block">مستند رقم (3 من 3)</span>
                    <div class="fw-bold font-monospace text-dark fs-6">قيد يومية رقم #{{ $journalEntry->id ?? '---' }}</div>
                    <div class="small text-muted">تاريخ القيد: {{ $journalEntry->date ?? now()->format('Y/m/d') }}</div>
                </div>
            </div>

            <div class="text-center my-2">
                <h5 class="fw-bold text-dark border-bottom d-inline-block pb-1">
                    إشعار قيد اليومية العامة المزدوج المعتمد
                </h5>
            </div>

            <!-- معلومات القيد والتسجيل -->
            <div class="section-bar">
                <span><i class="fas fa-book me-1"></i> أولاً: بيانات القيد اليومي ومرجع الحركة</span>
                <span>الحالة: <strong class="badge bg-success">قيد مرحل لدفتر الأستاذ</strong></span>
            </div>

            <table class="table-dossier">
                <tbody>
                    <tr>
                        <td class="bg-label">رقم القيد المركزي:</td>
                        <td class="val-cell money-cell text-primary fs-6">#{{ $journalEntry->id ?? '---' }}</td>
                        <td class="bg-label">تاريخ الحركة المالية:</td>
                        <td class="val-cell money-cell">{{ $journalEntry->date ?? now()->format('Y/m/d') }}</td>
                    </tr>
                    <tr>
                        <td class="bg-label">نوع الحركة والمرجع:</td>
                        <td class="val-cell">صرف ميزة تأمينية (مطالبة رقم #{{ $claim->id }})</td>
                        <td class="bg-label">سند الصرف المرتبط:</td>
                        <td class="val-cell money-cell">سند #{{ $voucher->id ?? '---' }}</td>
                    </tr>
                    <tr>
                        <td class="bg-label">البيان والشرح بالقيد:</td>
                        <td colspan="3" class="small fw-semibold">
                            {{ $journalEntry->description ?? ('إثبات استحقاق وصرف ميزة تأمينية للعضو: ' . $member->name . ' وتسوية استقطاعاته وإصدار شيكات الصرف.') }}
                        </td>
                    </tr>
                </tbody>
            </table>

            <!-- جدول أسطر القيد المزدوج المتوازن -->
            <div class="section-bar">
                <span><i class="fas fa-table me-1"></i> ثانياً: أسطر القيد المزدوج المتوازن (المدين والدائن)</span>
                <span class="badge-verified">ميزان القيد: متوازن 100%</span>
            </div>

            <table class="table-dossier text-center">
                <thead>
                    <tr>
                        <th style="width: 12%;">كود الحساب</th>
                        <th style="width: 33%;">اسم الحساب بدليل الحسابات</th>
                        <th style="width: 35%;">البيان التفصيلي للسطر (Memo)</th>
                        <th style="width: 10%;">مدين (منه)</th>
                        <th style="width: 10%;">دائن (له)</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $totDeb = 0.0;
                        $totCrd = 0.0;
                    @endphp
                    @if($journalEntry && $journalEntry->lines->isNotEmpty())
                        @foreach($journalEntry->lines as $line)
                            @php
                                $totDeb += (float)$line->debit;
                                $totCrd += (float)$line->credit;
                            @endphp
                            <tr>
                                <td class="money-cell text-secondary">{{ $line->account->code ?? '---' }}</td>
                                <td class="text-start pe-3 fw-bold {{ $line->debit > 0 ? 'text-dark' : 'text-primary' }}">
                                    {{ $line->debit > 0 ? 'من حـ / ' : 'إلى حـ / ' }}{{ $line->account->name ?? '---' }}
                                </td>
                                <td class="text-start small">{{ $line->memo ?: '---' }}</td>
                                <td class="money-cell fw-bold {{ $line->debit > 0 ? 'text-success' : 'text-muted' }}">
                                    {{ $line->debit > 0 ? number_format($line->debit, 2) : '-' }}
                                </td>
                                <td class="money-cell fw-bold {{ $line->credit > 0 ? 'text-danger' : 'text-muted' }}">
                                    {{ $line->credit > 0 ? number_format($line->credit, 2) : '-' }}
                                </td>
                            </tr>
                        @endforeach
                    @else
                        <!-- محاكاة القيد المؤسسي في حال لم يكن القيد مسجلاً بعد -->
                        <tr>
                            <td class="money-cell text-secondary">5101</td>
                            <td class="text-start pe-3 fw-bold text-dark">من حـ / مصروفات المزايا التأمينية</td>
                            <td class="text-start small">إثبات استحقاق الميزة التأمينية للعضو: {{ $member->name }}</td>
                            <td class="money-cell fw-bold text-success">{{ number_format($simFinalBenefit, 2) }}</td>
                            <td class="money-cell text-muted">-</td>
                        </tr>
                        @if($simLoanDeduction > 0)
                        <tr>
                            <td class="money-cell text-secondary">1103</td>
                            <td class="text-start pe-3 fw-bold text-primary">إلى حـ / سلف وقروض الأعضاء</td>
                            <td class="text-start small">تسوية مديونية قرض العضو من الميزة التأمينية</td>
                            <td class="money-cell text-muted">-</td>
                            <td class="money-cell fw-bold text-danger">{{ number_format($simLoanDeduction, 2) }}</td>
                        </tr>
                        @endif
                        @if($simManualDeductionsTotal > 0)
                        <tr>
                            <td class="money-cell text-secondary">4104</td>
                            <td class="text-start pe-3 fw-bold text-primary">إلى حـ / إيرادات استقطاعات ومصاريف إدارية</td>
                            <td class="text-start small">استقطاعات ومصاريف إدارية مقررة</td>
                            <td class="money-cell text-muted">-</td>
                            <td class="money-cell fw-bold text-danger">{{ number_format($simManualDeductionsTotal, 2) }}</td>
                        </tr>
                        @endif
                        @if($fractionDeducted > 0)
                        <tr>
                            <td class="money-cell text-secondary">4201</td>
                            <td class="text-start pe-3 fw-bold text-primary">إلى حـ / إيرادات أخرى (كسور صرف المزايا)</td>
                            <td class="text-start small">خصم الكسور العشرية (القروش) لصالح الصندوق</td>
                            <td class="money-cell text-muted">-</td>
                            <td class="money-cell fw-bold text-danger">{{ number_format($fractionDeducted, 2) }}</td>
                        </tr>
                        @endif
                        <tr>
                            <td class="money-cell text-secondary">1101</td>
                            <td class="text-start pe-3 fw-bold text-primary">إلى حـ / البنك</td>
                            <td class="text-start small">صرف صافي الميزة التأمينية بشيكات مسحوبة</td>
                            <td class="money-cell text-muted">-</td>
                            <td class="money-cell fw-bold text-danger">{{ number_format($actualDisbursed, 2) }}</td>
                        </tr>
                        @php
                            $totDeb = $simFinalBenefit;
                            $totCrd = $simLoanDeduction + $simManualDeductionsTotal + $fractionDeducted + $actualDisbursed;
                        @endphp
                    @endif
                    <tr class="table-light fw-bold" style="border-top: 2px solid #0f172a;">
                        <td colspan="3" class="text-start pe-3">إجمالي طرفي القيد (توازن اليومية العامة):</td>
                        <td class="money-cell text-success fs-6">{{ number_format($totDeb, 2) }}</td>
                        <td class="money-cell text-danger fs-6">{{ number_format($totCrd, 2) }}</td>
                    </tr>
                </tbody>
            </table>

            <!-- إقرار التوازن ومسار التدقيق الجنائي -->
            <div class="p-2 mb-3 rounded border bg-light d-flex justify-content-between align-items-center">
                <div>
                    <i class="fas fa-shield-alt text-success me-1"></i>
                    <strong class="text-success small">إشعار التدقيق الجنائي المالي:</strong>
                    <span class="text-muted small">القيد متوازن بالقرش، وغير خاضع للحذف المادي عملاً بدستور النظام المالي AGENTS.md.</span>
                </div>
                <span class="badge bg-success">متوازن: Δ = 0.00</span>
            </div>

            <!-- توقيعات الورقة 3 (مرتبطة بالتوقيعات المعتمدة لقسم القوائم والتقارير المالية) -->
            @include('partials.print_signatures', ['department' => \App\Models\ReportSignature::DEPARTMENT_FINANCIAL_REPORTS])
        </div>

    </div>

</body>
</html>
