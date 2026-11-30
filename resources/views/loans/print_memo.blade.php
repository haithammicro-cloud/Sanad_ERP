<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>مذكرة قروض - رقم {{ $memo->serial_number ?: $memo->id }} - {{ $memo->memo_date ? \Carbon\Carbon::parse($memo->memo_date)->format('Y-m-d') : date('Y-m-d') }}</title>
    <meta name="print-title" content="مذكرة قروض - رقم {{ $memo->serial_number ?: $memo->id }} - {{ $memo->memo_date ? \Carbon\Carbon::parse($memo->memo_date)->format('Y-m-d') : date('Y-m-d') }}">
    <link rel="stylesheet" href="{{ asset('fonts/fonts.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/css/bootstrap.rtl.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
    <style>
        /* ========================================================
           تنسيق الطباعة الرسمي لمذكرات القروض (A4 Landscape / Eco-Ink)
           ======================================================== */
        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Cairo', 'Tajawal', 'Segoe UI', Tahoma, sans-serif;
            background-color: #f1f5f9;
            color: #000000;
            font-size: 11.5px;
            margin: 0;
            padding: 0;
        }

        .print-toolbar {
            max-width: 285mm;
            margin: 14px auto 0;
        }

        .print-sheet {
            max-width: 285mm;
            margin: 14px auto 24px;
            background: #ffffff;
            padding: 16px 20px;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.06);
        }

        .memo-header {
            border-bottom: 2px solid #000000;
            padding-bottom: 10px;
            margin-bottom: 10px;
        }

        .mono-badge {
            display: inline-block;
            padding: 2px 9px;
            font-size: 11px;
            font-weight: 700;
            border: 1.5px solid #000000;
            background-color: #ffffff;
            color: #000000;
            border-radius: 3px;
            white-space: nowrap;
        }

        .memo-summary-strip {
            border: 1px solid #000000;
            background-color: #f8fafc;
            border-radius: 3px;
            padding: 6px 12px;
            margin-bottom: 10px;
        }

        .memo-table {
            width: 100% !important;
            table-layout: fixed;
            border-collapse: collapse !important;
            color: #000000 !important;
            margin-bottom: 12px;
        }

        .memo-table th,
        .memo-table td {
            border: 1px solid #000000 !important;
            padding: 5px 4px;
            vertical-align: middle;
            font-size: 10.5px;
            line-height: 1.3;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        .memo-table thead th {
            background-color: #e5e7eb !important;
            color: #000000 !important;
            font-weight: 800;
            font-size: 10px;
            border-bottom: 2px solid #000000 !important;
            text-align: center;
        }

        .memo-table tfoot td {
            background-color: #f3f4f6 !important;
            color: #000000 !important;
            font-weight: 800;
            border-top: 2px solid #000000 !important;
            font-size: 10.5px;
        }

        .cell-nowrap {
            white-space: nowrap;
            font-variant-numeric: tabular-nums;
        }

        .cell-name {
            text-align: right;
            font-weight: 700;
            padding-right: 6px !important;
            padding-left: 4px !important;
        }

        .tafqeet-box {
            border: 1.5px solid #000000;
            background-color: #f8fafc;
            border-radius: 3px;
            padding: 7px 12px;
            margin-bottom: 14px;
            font-weight: 700;
            text-align: center;
        }

        .avoid-break {
            page-break-inside: avoid;
            break-inside: avoid;
        }

        @page {
            size: A4 landscape;
            margin: 7mm 8mm;
        }

        @media print {
            html, body {
                background-color: #ffffff !important;
                margin: 0 !important;
                padding: 0 !important;
                font-size: 10px !important;
                color: #000000 !important;
                width: 100% !important;
            }

            .no-print {
                display: none !important;
            }

            .print-sheet {
                width: 100% !important;
                max-width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
                border: none !important;
                box-shadow: none !important;
                border-radius: 0 !important;
            }

            .memo-table {
                width: 100% !important;
                table-layout: fixed !important;
            }

            .memo-table thead {
                display: table-header-group;
            }

            .memo-table tfoot {
                display: table-row-group;
            }

            .memo-table tr {
                page-break-inside: avoid;
                break-inside: avoid;
            }

            .memo-table th,
            .memo-table td {
                border: 1px solid #000000 !important;
                padding: 3.5px 3px !important;
                font-size: 9.2px !important;
                color: #000000 !important;
            }

            .memo-table thead th {
                background-color: #e5e7eb !important;
                color: #000000 !important;
                font-size: 9px !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .memo-table tfoot td {
                background-color: #f3f4f6 !important;
                color: #000000 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .memo-summary-strip,
            .tafqeet-box {
                background-color: #ffffff !important;
                border: 1px solid #000000 !important;
                color: #000000 !important;
            }

            .mono-badge,
            .text-primary,
            .text-success,
            .text-danger,
            .text-warning,
            .text-muted {
                color: #000000 !important;
            }

            .memo-header,
            .memo-summary-strip {
                display: flex !important;
                flex-wrap: nowrap !important;
            }

            .print-signatures-block {
                border-top: 1.5px solid #000000 !important;
                page-break-inside: avoid !important;
                break-inside: avoid !important;
            }
        }
    </style>
</head>
<body>

@php
    $totalsData = $totals ?? [
        'paid_subscriptions' => $memo->loans->sum(fn ($l) => (float) ($l->computed_paid_subscriptions ?? $l->total_paid_subscriptions ?? 0)),
        'allowed_amount' => $memo->loans->sum(fn ($l) => (float) ($l->computed_allowed_amount ?? $l->allowed_loan_amount ?? 0)),
        'requested_amount' => (float) $memo->loans->sum('requested_loan_amount'),
        'first_installment' => $memo->loans->sum(fn ($l) => (float) ($l->computed_first_installment ?? $l->first_installment ?: $l->monthly_installment)),
        'monthly_installment' => (float) $memo->loans->sum('monthly_installment'),
    ];
    $isApproved = $memo->status === 'approved';
    $totalNetDisbursed = $memo->loans->sum(fn($l) => (float) ($l->is_refinance ? ($l->net_disbursed_amount ?: ($l->requested_loan_amount - $l->settlement_amount)) : $l->requested_loan_amount));
    $hasRefinanceLoans = $memo->loans->contains('is_refinance', true);
@endphp

<!-- شريط أدوات الطباعة (يُخفى عند الطباعة) -->
<div class="container-fluid no-print print-toolbar">
    <div class="card shadow-sm border bg-white p-2 px-3">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div class="d-flex align-items-center gap-2">
                <button type="button" onclick="window.print()" class="btn btn-dark btn-sm fw-bold px-4">
                    <i class="fas fa-print me-1"></i> طباعة المذكرة الرسمية (A4 أفقي)
                </button>
                <a href="{{ route('loans.approvals') }}" class="btn btn-outline-secondary btn-sm fw-bold">
                    <i class="fas fa-arrow-right me-1"></i> العودة لشاشة الاعتماد
                </a>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="small text-muted">ينصح بتوجيه الطباعة: <strong>أفقي (Landscape) — ورق A4</strong></span>
                <button type="button" onclick="window.close()" class="btn btn-outline-danger btn-sm fw-bold">
                    <i class="fas fa-times me-1"></i> إغلاق
                </button>
            </div>
        </div>
    </div>
</div>

<div class="print-sheet">
    <!-- الترويسة الرسمية المؤسسية -->
    <div class="row align-items-center memo-header">
        <div class="col-4 text-start">
            <div class="fw-bold">جمهورية مصر العربية</div>
            <div class="fw-bold">{{ fund_entity() ?: 'الهيئة العامة للطرق والكباري' }}</div>
            <div class="small fw-semibold">{{ fund_name() }} ({{ fund_decree() }})</div>
            <div class="small text-muted">لجنة إدارة القروض والمساعدات</div>
        </div>
        <div class="col-4 text-center">
            <h5 class="fw-bold mb-1">مذكرة اعتماد وصرف قروض السادة الأعضاء</h5>
            <div class="mono-badge mt-1">سيريال المذكرة: {{ $memo->serial_number }}</div>
        </div>
        <div class="col-4 text-end">
            <div class="small">تاريخ المذكرة: <strong class="font-monospace">{{ $memo->memo_date }}</strong></div>
            <div class="small mt-1">
                الحالة:
                <span class="mono-badge">
                    {{ $isApproved ? 'معتمدة ومنصرفة' : 'مسودة قيد الاعتماد' }}
                </span>
            </div>
            <div class="small mt-1">تاريخ الطباعة: <strong class="font-monospace">{{ date('Y-m-d') }}</strong></div>
        </div>
    </div>

    <!-- شريط الملخص والديباجة الرسمية -->
    <div class="d-flex justify-content-between align-items-center memo-summary-strip">
        <div>
            إجمالي عدد القروض المدرجة:
            <strong class="font-monospace text-primary">{{ $memo->loans->count() }} قرض</strong>
        </div>
        <div>
            إجمالي أصل القروض المطلوبة:
            <strong class="font-monospace text-danger">{{ number_format($totalsData['requested_amount'], 2) }} ج.م</strong>
        </div>
        @if($hasRefinanceLoans)
        <div>
            صافي مبالغ الشيكات المنصرفة:
            <strong class="font-monospace text-success">{{ number_format($totalNetDisbursed, 2) }} ج.م</strong>
        </div>
        @endif
        <div>
            إجمالي المبالغ المسموح بها:
            <strong class="font-monospace text-primary">{{ number_format($totalsData['allowed_amount'], 2) }} ج.م</strong>
        </div>
    </div>

    @php
        $loanLetterTemplate = \App\Models\DisbursementLetterTemplate::findByKeyOrEnsure('loans');
        $renderedLoanLetter = $loanLetterTemplate?->renderWithContext([
            'reference' => $memo->serial_number ?: $memo->id,
            'date' => $memo->memo_date,
            'period' => $memo->memo_date ? \Carbon\Carbon::parse($memo->memo_date)->format('m / Y') : date('m / Y'),
            'count' => $memo->loans->count(),
            'amount' => $totalsData['requested_amount'] ?? 0,
            'item_name' => 'قروض السادة الأعضاء',
        ]);
    @endphp
    @if($renderedLoanLetter)
    <p class="fw-bold mb-2 small" style="line-height: 1.55;">
        @if(!empty($renderedLoanLetter['addressee']))
            {{ $renderedLoanLetter['addressee'] }}<br>
        @endif
        {{ $renderedLoanLetter['preamble_text'] }}
        @if(!empty($renderedLoanLetter['closing_text']))
            <br><span class="text-muted">{{ $renderedLoanLetter['closing_text'] }}</span>
        @endif
    </p>
    @else
    <p class="fw-bold mb-2 small" style="line-height: 1.55;">
        السيد الأستاذ / رئيس وأعضاء مجلس الإدارة الموقرين،،<br>
        برجاء التكرم بالنظر والموافقة على اعتماد وصرف القروض الشخصية للسادة الأعضاء المدرجة أسماؤهم وبياناتهم بالجدول أدناه طبقاً لأحكام لائحة النظام الأساسي للصندوق:
    </p>
    @endif

    <!-- جدول القروض التفصيلي بميزان أعمدة دقيق 100% متوافق مع ورقة A4 أفقية -->
    <table class="table table-bordered text-center align-middle memo-table">
        <thead>
            <tr>
                <th style="width: 2.5%;">م</th>
                <th style="width: 5%;">الكود</th>
                <th style="width: 14%;">اسم العضو</th>
                <th style="width: 10.5%;">الرقم القومي</th>
                <th style="width: 7.5%;">الإدارة / القسم</th>
                <th style="width: 7%;">المسمى الوظيفي</th>
                <th style="width: 6.5%;">ت. التعيين</th>
                <th style="width: 6.5%;">ت. الاشتراك</th>
                <th style="width: 7%;">الاشتراكات</th>
                <th style="width: 7%;">المسموح به</th>
                <th style="width: 7%;">المطلوب</th>
                <th style="width: 3.5%;">المدة</th>
                <th style="width: 5.5%;">أول قسط</th>
                <th style="width: 5.5%;">بقية الأقساط</th>
                <th style="width: 5%;">رقم الشيك</th>
            </tr>
        </thead>
        <tbody>
            @foreach($memo->loans as $index => $loan)
            @php
                $member = $loan->member;
                $paidContributions = (float) ($loan->computed_paid_subscriptions ?? $loan->total_paid_subscriptions ?? 0);
                $allowedAmount = (float) ($loan->computed_allowed_amount ?? $loan->allowed_loan_amount ?? ($paidContributions * 0.75));
                $firstInst = (float) ($loan->computed_first_installment ?? ($loan->first_installment ?: $loan->monthly_installment));
                $empCode = ! empty($member?->employee_id) ? $member->employee_id : (! empty($member?->code) ? $member->code : '---');
                $deptName = ! empty($member?->department) ? $member->department : ($member?->departmentRef?->name ?? '---');
                $jobName = ! empty($member?->job_title) ? $member->job_title : ($member?->jobTitleRef?->name ?? '---');
            @endphp
            <tr>
                <td class="cell-nowrap fw-bold">{{ $index + 1 }}</td>
                <td class="font-monospace fw-bold">{{ $empCode }}</td>
                <td class="cell-name">
                    {{ $member?->name ?? '---' }}
                    @if($loan->is_refinance)
                        <div style="font-size: 8px; color: #b45309; font-weight: normal; margin-top: 1px;">
                            (إعادة تمويل بمقاصة قرض #{{ $loan->settled_loan_id }} - تسوية: {{ number_format($loan->settlement_amount, 2) }})
                        </div>
                    @endif
                </td>
                <td class="cell-nowrap font-monospace">{{ $member?->national_id ?: '---' }}</td>
                <td>{{ $deptName }}</td>
                <td>{{ $jobName }}</td>
                <td class="cell-nowrap font-monospace">{{ $member?->hiring_date ? \Carbon\Carbon::parse($member->hiring_date)->format('Y/m/d') : '---' }}</td>
                <td class="cell-nowrap font-monospace">{{ $member?->join_date ? \Carbon\Carbon::parse($member->join_date)->format('Y/m/d') : '---' }}</td>
                <td class="cell-nowrap fw-bold text-success font-monospace">{{ number_format($paidContributions, 2) }}</td>
                <td class="cell-nowrap fw-bold text-primary font-monospace">{{ number_format($allowedAmount, 2) }}</td>
                <td class="cell-nowrap fw-bold text-danger font-monospace">
                    {{ number_format((float) $loan->requested_loan_amount, 2) }}
                    @if($loan->is_refinance)
                        <div style="font-size: 8px; color: #1e3a8a; font-weight: normal; margin-top: 1px;">
                            [الصافي: {{ number_format($loan->net_disbursed_amount ?: ($loan->requested_loan_amount - $loan->settlement_amount), 2) }}]
                        </div>
                    @endif
                </td>
                <td class="cell-nowrap">{{ $loan->duration_months }} ش</td>
                <td class="cell-nowrap font-monospace fw-bold">{{ number_format($firstInst, 2) }}</td>
                <td class="cell-nowrap font-monospace">{{ number_format((float) $loan->monthly_installment, 2) }}</td>
                <td class="cell-nowrap font-monospace fw-bold text-primary">{{ ! empty($loan->check_number) ? $loan->check_number : '---' }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td colspan="8" class="text-end px-3">الإجمالــــــــــــي العــــــــــــام ({{ $memo->loans->count() }} قرض):</td>
                <td class="cell-nowrap text-success font-monospace">{{ number_format($totalsData['paid_subscriptions'], 2) }}</td>
                <td class="cell-nowrap text-primary font-monospace">{{ number_format($totalsData['allowed_amount'], 2) }}</td>
                <td class="cell-nowrap text-danger font-monospace">{{ number_format($totalsData['requested_amount'], 2) }}</td>
                <td class="cell-nowrap">---</td>
                <td class="cell-nowrap font-monospace">{{ number_format($totalsData['first_installment'], 2) }}</td>
                <td class="cell-nowrap font-monospace">{{ number_format($totalsData['monthly_installment'], 2) }}</td>
                <td class="cell-nowrap">---</td>
            </tr>
        </tfoot>
    </table>

    <div class="avoid-break">
        <!-- تفقيط المبالغ باللغة العربية -->
        <div class="tafqeet-box">
            <i class="fas fa-file-invoice text-success me-1 no-print"></i>
            إجمالي المبالغ المطلوبة للصرف بالحروف العربية (التفقيط المعتمد):
            <span class="text-primary ms-2">{{ \App\Services\TafqeetService::inWords($totalsData['requested_amount']) }}</span>
            @if($hasRefinanceLoans)
            <div class="small text-muted mt-1">
                (صافي مبالغ الشيكات المنصرفة بعد استنزال تسويات القروض القائمة: <strong class="text-success">{{ number_format($totalNetDisbursed, 2) }} ج.م</strong> — {{ \App\Services\TafqeetService::inWords($totalNetDisbursed) }})
            </div>
            @endif
        </div>

        <!-- توقيعات الاعتماد الرسمية المعتمدة لقسم القروض والسلف -->
        @include('partials.print_signatures', ['department' => 'loans'])
    </div>
</div>

</body>
</html>
