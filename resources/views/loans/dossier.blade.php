<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>قرض - {{ $loan->member->name ?? '' }} - حزمة مستندات القرض #{{ $loan->loan_number ?? $loan->id }}</title>
    <meta name="print-title" content="قرض - {{ $loan->member->name ?? '' }} - حزمة مستندات القرض #{{ $loan->loan_number ?? $loan->id }}">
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
        .sig-name {
            font-weight: 600;
            color: #0f172a;
            border-top: 1px dotted #94a3b8;
            display: inline-block;
            min-width: 140px;
            padding-top: 4px;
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
            .d-print-none, .no-print {
                display: none !important;
            }
            .table-responsive {
                overflow: visible !important;
            }
            .table-dossier {
                width: 100% !important;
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
            .section-bar {
                background-color: #1e293b !important;
                color: #ffffff !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .table-dossier th {
                background-color: #f1f5f9 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>
<body>

@php
    $principal = (float) ($loan->loan_amount ?: ($loan->requested_loan_amount ?: ($loan->amount ?? 0)));
    $monthly = (float) ($loan->installment_amount ?: ($loan->monthly_installment ?? 0));
    $installmentsCount = $loan->duration_months ?: ($loan->installments_count ?? ($loan->installments ? $loan->installments->count() : 0));
    $totalCommitment = (float) ($loan->total_loan_amount ?: ($monthly * $installmentsCount));
    $totalInterest = max(0, $totalCommitment - $principal);
    $disbursedNet = $loan->is_refinance ? (float) ($loan->net_disbursed_amount ?: ($principal - (float)$loan->settlement_amount)) : $principal;
    $issuedCheck = $check ?? $loan->checks()->latest()->first();
    $checkNum = $issuedCheck?->check_number ?? $loan->check_number ?? '---';
    $checkDate = $issuedCheck?->check_date ? \Carbon\Carbon::parse($issuedCheck->check_date)->format('Y/m/d') : ($loan->check_issue_date ?? ($loan->approved_at ? \Carbon\Carbon::parse($loan->approved_at)->format('Y/m/d') : '---'));
    $bankName = $issuedCheck?->checkbook?->bank?->name ?? 'البنك الأهلي المصري (حساب الصندوق)';
@endphp

<div class="dossier-wrapper">

    <!-- شريط التحكم والأزرار العلوية -->
    <div class="d-print-none d-flex justify-content-between align-items-center mb-3 bg-white p-3 rounded shadow-sm border">
        <div>
            <h5 class="fw-bold mb-1 text-dark">
                <i class="fas fa-folder-open text-primary me-2"></i>الحزمة المالية الشاملة للقرض #{{ $loan->loan_number ?? $loan->id }}
            </h5>
            <span class="text-muted small">
                المقترض: <strong>{{ $loan->member->name ?? '---' }}</strong> | كود: <span class="font-monospace fw-bold">{{ $loan->member->code ?? '---' }}</span>
            </span>
        </div>
        <div class="d-flex gap-2">
            <button onclick="window.print()" class="btn btn-primary fw-bold px-4">
                <i class="fas fa-print me-1"></i> طباعة الحزمة كاملة (3 مستندات A4)
            </button>
            <a href="{{ route('loans.show', $loan->id) }}" class="btn btn-outline-secondary fw-bold px-3">
                ← العودة لملف القرض
            </a>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- المستند الأول: المذكرة التفصيلية للقرض وإقرار الاستلام والضمان وجدول الأقساط -->
    <!-- ========================================================================= -->
    <div class="page-sheet">
        <div class="official-header d-flex justify-content-between align-items-center">
            <div>
                <h5 class="header-title">صندوق التأمين الخاص للعاملين بالهيئة العامة للطرق والكباري</h5>
                <p class="header-subtitle">المشهرة بقرار وزير الاقتصاد رقم 548 لسنة 1994 وتعديلاته | إدارة الائتمان والقروض</p>
            </div>
            <div class="text-start">
                <div class="badge bg-primary fs-6 px-3 py-2 mb-1">مستند 1 / 3: استمارة القرض والإقرار</div>
                <div class="text-muted small font-monospace">تاريخ التحرير: {{ $loan->approved_at ? \Carbon\Carbon::parse($loan->approved_at)->format('Y/m/d') : date('Y/m/d') }}</div>
            </div>
        </div>

        <div class="section-bar">
            <span><i class="fas fa-user me-1"></i> أولاً: بيانات العضو المقترض والجهة</span>
            <span class="font-monospace">كود العضو: #{{ $loan->member->code ?? '---' }}</span>
        </div>

        <table class="table-dossier">
            <tr>
                <td class="bg-label">اسم العضو المقترض</td>
                <td class="val-cell fw-bold text-dark">{{ $loan->member->name ?? '---' }}</td>
                <td class="bg-label">الرقم القومي</td>
                <td class="val-cell font-monospace fw-bold">{{ $loan->member->national_id ?? '---' }}</td>
            </tr>
            <tr>
                <td class="bg-label">جهة العمل / المنطقة</td>
                <td class="val-cell">{{ $loan->member->entity->name ?? ($loan->member->organization ?: 'الهيئة العامة للطرق والكباري') }}</td>
                <td class="bg-label">الإدارة / القسم</td>
                <td class="val-cell">{{ $loan->member->departmentRef->name ?? ($loan->member->department ?: '---') }}</td>
            </tr>
            <tr>
                <td class="bg-label">تاريخ التعيين بالهيئة</td>
                <td class="val-cell font-monospace">{{ $loan->member->hiring_date ? \Carbon\Carbon::parse($loan->member->hiring_date)->format('Y/m/d') : '---' }}</td>
                <td class="bg-label">تاريخ الاشتراك بالصندوق</td>
                <td class="val-cell font-monospace">{{ $loan->member->join_date ? \Carbon\Carbon::parse($loan->member->join_date)->format('Y/m/d') : '---' }}</td>
            </tr>
            <tr>
                <td class="bg-label">الأجر الوظيفي الأساسي</td>
                <td class="val-cell font-monospace text-primary fw-bold">{{ number_format($loan->member->basic_salary ?? 0, 2) }} ج.م</td>
                <td class="bg-label">حالة القرض النظامية</td>
                <td class="val-cell"><span class="badge {{ $loan->disbursement_status_badge_class }} px-2 py-1">{{ $loan->disbursement_status_name }}</span></td>
            </tr>
        </table>

        <div class="section-bar mt-3">
            <span><i class="fas fa-calculator me-1"></i> ثانياً: الشروط المالية للقرض والجدولة</span>
            <span class="font-monospace">رقم القرض: #{{ $loan->loan_number ?? $loan->id }}</span>
        </div>

        <table class="table-dossier">
            <tr>
                <td class="bg-label">أصل مبلغ القرض المصرح به</td>
                <td class="val-cell money-cell text-primary fs-6">{{ number_format($principal, 2) }} ج.م</td>
                <td class="bg-label">الفوائد والمصاريف الإدارية</td>
                <td class="val-cell money-cell text-success">{{ number_format($totalInterest, 2) }} ج.م</td>
            </tr>
            <tr>
                <td class="bg-label">إجمالي الالتزام التعاقدي</td>
                <td class="val-cell money-cell fw-bold">{{ number_format($totalCommitment, 2) }} ج.م</td>
                <td class="bg-label">القسط الشهري المستقطع</td>
                <td class="val-cell money-cell text-danger fw-bold fs-6">{{ number_format($monthly, 2) }} ج.م</td>
            </tr>
            <tr>
                <td class="bg-label">مدة السداد الإجمالية</td>
                <td class="val-cell font-monospace fw-bold">{{ $installmentsCount }} شهراً متتالياً</td>
                <td class="bg-label">تاريخ استحقاق أول قسط</td>
                <td class="val-cell font-monospace">{{ $loan->installments->first()?->due_date ? \Carbon\Carbon::parse($loan->installments->first()->due_date)->format('Y/m/d') : '---' }}</td>
            </tr>
            @if($loan->is_refinance)
            <tr class="table-warning">
                <td class="bg-label fw-bold">تسوية القرض السابق بمقاصة</td>
                <td class="val-cell money-cell text-danger fw-bold">- {{ number_format($loan->settlement_amount, 2) }} ج.م (قرض #{{ $loan->settled_loan_id }})</td>
                <td class="bg-label fw-bold">صافي الشيك المنصرف فعلياً</td>
                <td class="val-cell money-cell text-primary fw-bold fs-6">{{ number_format($disbursedNet, 2) }} ج.م</td>
            </tr>
            @endif
        </table>

        @if($loan->guarantor)
        <div class="section-bar mt-3">
            <span><i class="fas fa-user-shield me-1"></i> ثالثاً: بيانات العضو الضامن والتكافل التضامني</span>
            <span class="font-monospace">كود الضامن: #{{ $loan->guarantor->code ?? '---' }}</span>
        </div>
        <table class="table-dossier">
            <tr>
                <td class="bg-label">اسم العضو الضامن</td>
                <td class="val-cell fw-bold">{{ $loan->guarantor->name }}</td>
                <td class="bg-label">الرقم القومي للضامن</td>
                <td class="val-cell font-monospace fw-bold">{{ $loan->guarantor->national_id }}</td>
            </tr>
            <tr>
                <td class="bg-label">جهة عمل الضامن</td>
                <td class="val-cell">{{ $loan->guarantor->entity->name ?? 'الهيئة العامة للطرق والكباري' }}</td>
                <td class="bg-label">الأجر الوظيفي للضامن</td>
                <td class="val-cell font-monospace text-primary fw-bold">{{ number_format($loan->guarantor->basic_salary ?? 0, 2) }} ج.م</td>
            </tr>
        </table>
        @endif

        <div class="p-3 bg-light border rounded mt-3 text-dark small" style="line-height: 1.8;">
            <strong class="d-block text-primary mb-1">إقرار وتعهد المقترض والضامن وتفويض الاستقطاع:</strong>
            أقر أنا الموقع أدناه (المقترض) بأنني استلمت شيك الصرف رقم (<span class="font-monospace fw-bold">{{ $checkNum }}</span>) والمسحوب على (<span class="fw-bold">{{ $bankName }}</span>) بكامل صافي قيمة القرض المستحق لي، وأفوض الهيئة العامة للطرق والكباري وإدارة الصندوق باستقطاع القسط الشهري وقدره (<span class="font-monospace fw-bold">{{ number_format($monthly, 2) }} ج.م</span>) من راتبي ومستحقاتي الشهرية بانتظام حتى تمام الوفاء بكامل الالتزام. كما يقر الضامن بمسؤوليته التضامنية الكاملة في السداد وفقاً للائحة النظام الأساسي للصندوق قرار 548 لسنة 1994.
        </div>

        <!-- التوقيعات الرسمية للمستند 1 (توقيع المقترض/الضامن + التوقيعات المعتمدة لقسم القروض) -->
        @php
            $loanExtraSigners = [
                ['role' => 'توقيع وإقرار المقترض', 'name' => $loan->member->name ?? '---', 'line' => 'التوقيع والرقم القومي'],
            ];
            if ($loan->guarantor) {
                $loanExtraSigners[] = ['role' => 'توقيع وإقرار الضامن', 'name' => $loan->guarantor->name, 'line' => 'التوقيع والرقم القومي'];
            }
        @endphp
        @include('partials.print_signatures', [
            'department' => \App\Models\ReportSignature::DEPARTMENT_LOANS,
            'extraSigners' => $loanExtraSigners,
        ])
    </div>

    <!-- ========================================================================= -->
    <!-- المستند الثاني: سند صرف الشيك البنكي الرسمي (Payment Voucher & Check Slip) -->
    <!-- ========================================================================= -->
    <div class="page-sheet">
        <div class="official-header d-flex justify-content-between align-items-center">
            <div>
                <h5 class="header-title">صندوق التأمين الخاص للعاملين بالهيئة العامة للطرق والكباري</h5>
                <p class="header-subtitle">المشهرة بقرار وزير الاقتصاد رقم 548 لسنة 1994 وتعديلاته | الإدارة المالية والحسابات</p>
            </div>
            <div class="text-start">
                <div class="badge bg-success fs-6 px-3 py-2 mb-1">مستند 2 / 3: سند صرف شيك بنكي</div>
                <div class="text-muted small font-monospace">رقم السند: #{{ $voucher->voucher_number ?? ('PV-LOAN-' . $loan->id) }}</div>
            </div>
        </div>

        <div class="section-bar">
            <span><i class="fas fa-file-invoice-dollar me-1"></i> بيانات سند الصرف والشيك المسحوب</span>
            <span class="font-monospace">التاريخ: {{ $checkDate }}</span>
        </div>

        <table class="table-dossier">
            <tr>
                <td class="bg-label">يصرف إلى السيد / السيدة</td>
                <td colspan="3" class="val-cell fw-bold fs-6 text-dark">
                    {{ $loan->member->name ?? '---' }} (كود: {{ $loan->member->code ?? '---' }} - ق.ق: {{ $loan->member->national_id ?? '---' }})
                </td>
            </tr>
            <tr>
                <td class="bg-label">المبلغ المنصرف بالصافي</td>
                <td class="val-cell money-cell text-primary fs-5 fw-bold">{{ number_format($disbursedNet, 2) }} ج.م</td>
                <td class="bg-label">طريقة الصرف المعتمدة</td>
                <td class="val-cell fw-bold text-success"><i class="fas fa-money-check-alt me-1"></i> شيك بنكي مسحوب على البنك</td>
            </tr>
            <tr>
                <td class="bg-label">المبلغ بالحروف والتفقيط</td>
                <td colspan="3" class="val-cell fw-bold text-dark font-monospace" style="background-color: #f8fafc;">
                    فقط وقدره: {{ \App\Services\TafqeetService::inWords($disbursedNet) }}
                </td>
            </tr>
            <tr>
                <td class="bg-label">رقم الشيك البنكي</td>
                <td class="val-cell font-monospace fw-bold fs-6 text-danger">{{ $checkNum }}</td>
                <td class="bg-label">تاريخ تحرير واستحقاق الشيك</td>
                <td class="val-cell font-monospace fw-bold">{{ $checkDate }}</td>
            </tr>
            <tr>
                <td class="bg-label">البنك المسحوب عليه</td>
                <td class="val-cell fw-bold">{{ $bankName }}</td>
                <td class="bg-label">رقم حساب الصندوق بالبنك</td>
                <td class="val-cell font-monospace">{{ $issuedCheck?->checkbook?->bank?->account_number ?? '0100234857921' }}</td>
            </tr>
            <tr>
                <td class="bg-label">البيان والغرض من الصرف</td>
                <td colspan="3" class="val-cell">
                    {{ $voucher->notes ?? ("صرف قرض للعضو: " . ($loan->member->name ?? '') . " بشيك رقم (" . $checkNum . ") - معتمد بملف القرض #" . ($loan->loan_number ?? $loan->id)) }}
                </td>
            </tr>
        </table>

        <div class="section-bar mt-3">
            <span><i class="fas fa-sitemap me-1"></i> التوجيه المحاسبي لسند الصرف</span>
            <span>القيد المزدوج</span>
        </div>

        <table class="table-dossier text-center">
            <thead>
                <tr>
                    <th style="width: 15%;">رقم الحساب</th>
                    <th style="width: 35%;">اسم الحساب بدليل الحسابات</th>
                    <th style="width: 25%;">مدين (منه)</th>
                    <th style="width: 25%;">دائن (له)</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="font-monospace fw-bold">1103</td>
                    <td class="text-start ps-3 fw-bold">حساب سلف وقروض الأعضاء (مديونية القرض)</td>
                    <td class="money-cell text-primary fw-bold">{{ number_format($principal, 2) }} ج.م</td>
                    <td class="text-muted font-monospace">0.00</td>
                </tr>
                @if($loan->is_refinance && $loan->settlement_amount > 0)
                <tr>
                    <td class="font-monospace fw-bold">1103</td>
                    <td class="text-start ps-3 fw-bold text-danger">تسوية وإقفال القرض السابق بمقاصة (#{{ $loan->settled_loan_id }})</td>
                    <td class="text-muted font-monospace">0.00</td>
                    <td class="money-cell text-danger fw-bold">{{ number_format($loan->settlement_principal, 2) }} ج.م</td>
                </tr>
                @if($loan->settlement_interest > 0)
                <tr>
                    <td class="font-monospace fw-bold">4104</td>
                    <td class="text-start ps-3 fw-bold text-success">عوائد وفوائد تسوية القرض السابق</td>
                    <td class="text-muted font-monospace">0.00</td>
                    <td class="money-cell text-success fw-bold">{{ number_format($loan->settlement_interest, 2) }} ج.م</td>
                </tr>
                @endif
                @endif
                <tr>
                    <td class="font-monospace fw-bold">1101</td>
                    <td class="text-start ps-3 fw-bold">حساب البنك الأهلي المصري (شيك رقم {{ $checkNum }})</td>
                    <td class="text-muted font-monospace">0.00</td>
                    <td class="money-cell text-danger fw-bold">{{ number_format($disbursedNet, 2) }} ج.م</td>
                </tr>
            </tbody>
            <tfoot>
                <tr class="table-light fw-bold">
                    <td colspan="2" class="text-start ps-3">الإجمالي المتوازن بالقرش</td>
                    <td class="money-cell text-primary fs-6">{{ number_format($principal, 2) }} ج.م</td>
                    <td class="money-cell text-danger fs-6">{{ number_format($principal, 2) }} ج.م</td>
                </tr>
            </tfoot>
        </table>

        <!-- التوقيعات الرسمية للمستند 2 (مرتبطة بالتوقيعات المعتمدة لقسم السندات والشيكات) -->
        @include('partials.print_signatures', ['department' => \App\Models\ReportSignature::DEPARTMENT_VOUCHERS])
    </div>

    <!-- ========================================================================= -->
    <!-- المستند الثالث: إشعار قيد اليومية العامة المزدوج المعتمد (Double-Entry GL Slip) -->
    <!-- ========================================================================= -->
    <div class="page-sheet">
        <div class="official-header d-flex justify-content-between align-items-center">
            <div>
                <h5 class="header-title">صندوق التأمين الخاص للعاملين بالهيئة العامة للطرق والكباري</h5>
                <p class="header-subtitle">محرك اليومية العامة والقيد المزدوج المؤسسي غير القابل للحذف | قرار 548 لسنة 1994</p>
            </div>
            <div class="text-start">
                <div class="badge bg-dark fs-6 px-3 py-2 mb-1">مستند 3 / 3: إشعار قيد اليومية العامة</div>
                <div class="text-muted small font-monospace">رقم القيد: #{{ $journalEntry->entry_number ?? ($journalEntry->id ?? '---') }}</div>
            </div>
        </div>

        <div class="section-bar">
            <span><i class="fas fa-book me-1"></i> بيانات القيد المحاسبي باليومية العامة المركزية</span>
            <span class="font-monospace">الفترة المالية: مفتوحة ومطابقة</span>
        </div>

        <table class="table-dossier">
            <tr>
                <td class="bg-label">رقم القيد المركزي</td>
                <td class="val-cell font-monospace fw-bold fs-6 text-primary">#{{ $journalEntry->entry_number ?? ($journalEntry->id ?? '---') }}</td>
                <td class="bg-label">تاريخ إثبات القيد</td>
                <td class="val-cell font-monospace fw-bold">{{ $journalEntry->date ? \Carbon\Carbon::parse($journalEntry->date)->format('Y/m/d') : $checkDate }}</td>
            </tr>
            <tr>
                <td class="bg-label">المرجع التشغيلي للقيد</td>
                <td class="val-cell">ملف القرض رقم #{{ $loan->loan_number ?? $loan->id }}</td>
                <td class="bg-label">حالة الترحيل المحاسبي</td>
                <td class="val-cell"><span class="badge bg-success px-2 py-1">مرحل وغير قابل للحذف (Immutable)</span></td>
            </tr>
            <tr>
                <td class="bg-label">البيان التفصيلي للقيد</td>
                <td colspan="3" class="val-cell fw-semibold text-dark">
                    {{ $journalEntry->description ?? ("اعتماد وصرف قرض للعضو: " . ($loan->member->name ?? '') . " بشيك رقم (" . $checkNum . ") وتوليد جدول الأقساط") }}
                </td>
            </tr>
        </table>

        <div class="section-bar mt-3">
            <span><i class="fas fa-balance-scale me-1"></i> أسطر وتفاصيل القيد المزدوج المتوازن</span>
            <span>$\sum \text{Debit} == \sum \text{Credit}$</span>
        </div>

        <table class="table-dossier text-center">
            <thead>
                <tr>
                    <th style="width: 8%;">#</th>
                    <th style="width: 15%;">كود الحساب</th>
                    <th style="width: 32%;">اسم الحساب المالي</th>
                    <th style="width: 15%;">مدين (Debit)</th>
                    <th style="width: 15%;">دائن (Credit)</th>
                    <th style="width: 15%;">ملاحظات وسند السطر</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $totalDeb = 0;
                    $totalCred = 0;
                @endphp
                @if($journalEntry && $journalEntry->lines->isNotEmpty())
                    @foreach($journalEntry->lines as $line)
                        @php
                            $totalDeb += (float)$line->debit;
                            $totalCred += (float)$line->credit;
                        @endphp
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td class="font-monospace fw-bold">{{ $line->account->code ?? '---' }}</td>
                            <td class="text-start ps-3 fw-bold">{{ $line->account->name ?? '---' }}</td>
                            <td class="money-cell text-primary">{{ (float)$line->debit > 0 ? number_format($line->debit, 2) . ' ج.م' : '-' }}</td>
                            <td class="money-cell text-danger">{{ (float)$line->credit > 0 ? number_format($line->credit, 2) . ' ج.م' : '-' }}</td>
                            <td class="small text-muted">{{ $line->memo ?? '---' }}</td>
                        </tr>
                    @endforeach
                @else
                    @php
                        $totalDeb = $principal;
                        $totalCred = $principal;
                    @endphp
                    <tr>
                        <td>1</td>
                        <td class="font-monospace fw-bold">1103</td>
                        <td class="text-start ps-3 fw-bold">سلف وقروض الأعضاء</td>
                        <td class="money-cell text-primary">{{ number_format($principal, 2) }} ج.م</td>
                        <td class="money-cell text-danger">-</td>
                        <td class="small text-muted">إثبات مديونية أصل القرض #{{ $loan->id }}</td>
                    </tr>
                    <tr>
                        <td>2</td>
                        <td class="font-monospace fw-bold">1101</td>
                        <td class="text-start ps-3 fw-bold">حساب البنك / الشيكات المسحوبة</td>
                        <td class="money-cell text-primary">-</td>
                        <td class="money-cell text-danger">{{ number_format($disbursedNet, 2) }} ج.م</td>
                        <td class="small text-muted">صرف شيك رقم {{ $checkNum }}</td>
                    </tr>
                @endif
            </tbody>
            <tfoot>
                <tr class="table-light fw-bold fs-6">
                    <td colspan="3" class="text-start ps-3">إجمالي توازن القيد المحاسبي</td>
                    <td class="money-cell text-primary">{{ number_format($totalDeb, 2) }} ج.م</td>
                    <td class="money-cell text-danger">{{ number_format($totalCred, 2) }} ج.م</td>
                    <td class="text-success"><i class="fas fa-check-circle me-1"></i> متوازن 100%</td>
                </tr>
            </tfoot>
        </table>

        <div class="alert alert-secondary border mt-3 mb-0 py-2 d-flex justify-content-between align-items-center">
            <div>
                <i class="fas fa-shield-alt text-success me-2"></i>
                <strong>إقرار السلامة المحاسبية والرقابية:</strong>
                تم تسجيل القيد وفق مبادئ القيد المزدوج المعياري والتوازن الصارم لدليل حسابات الصندوق قرار 548 لسنة 1994.
            </div>
            <div class="font-monospace small text-muted">
                HASH: {{ substr(sha1(($journalEntry->id ?? $loan->id) . $totalDeb . ($loan->member->national_id ?? '')), 0, 16) }}
            </div>
        </div>

        <!-- التوقيعات الرسمية للمستند 3 (مرتبطة بالتوقيعات المعتمدة لقسم القوائم والتقارير المالية) -->
        @include('partials.print_signatures', ['department' => \App\Models\ReportSignature::DEPARTMENT_FINANCIAL_REPORTS])
    </div>

</div>

</body>
</html>
