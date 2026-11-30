<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @php
        $memoDateStr = $memo->memo_date ? $memo->memo_date->format('Y-m-d') : date('Y-m-d');
        $docTitle = 'مذكرة مزايا تأمينية - رقم ' . ($memo->serial_number ?: $memo->id) . ' - ' . $memoDateStr;
    @endphp
    <title>{{ $docTitle }}</title>
    <meta name="print-title" content="{{ $docTitle }}">
    <link rel="stylesheet" href="{{ asset('fonts/fonts.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/css/bootstrap.rtl.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
    <style>
        /* ========================================================
           تنسيق الطباعة الرسمي لمذكرات المزايا التأمينية (A4 Landscape / Eco-Ink)
           ======================================================== */
        * { box-sizing: border-box; }

        body {
            font-family: 'Cairo', 'Tajawal', 'Segoe UI', Tahoma, sans-serif;
            background-color: #f1f5f9;
            color: #000000;
            font-size: 11.5px;
            margin: 0;
            padding: 0;
        }

        .print-toolbar { max-width: 285mm; margin: 14px auto 0; }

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
        }

        .cell-nowrap { white-space: nowrap; }
        .cell-name { text-align: right !important; font-weight: 700; }

        .tafqeet-box {
            border: 1.5px solid #000000;
            background-color: #f8fafc;
            border-radius: 3px;
            padding: 7px 12px;
            margin-bottom: 12px;
            font-weight: 700;
            font-size: 12px;
        }

        .avoid-break { page-break-inside: avoid; break-inside: avoid; }

        .print-signatures-block {
            border-top: 1.5px solid #000000 !important;
            padding-top: 12px;
            margin-top: 10px;
        }

        @page { size: A4 landscape; margin: 10mm 9mm; }

        @media print {
            * {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            html, body { background-color: #ffffff !important; margin: 0 !important; padding: 0 !important; width: 100% !important; }
            .no-print { display: none !important; }
            .print-sheet { max-width: 100% !important; width: 100% !important; margin: 0 !important; padding: 0 !important; border: none !important; box-shadow: none !important; }
            .memo-table thead { display: table-header-group; }
            .memo-table tr { page-break-inside: avoid; break-inside: avoid; }
            .memo-table th, .memo-table td { border: 1px solid #000000 !important; color: #000000 !important; padding: 4px 3px !important; font-size: 10px !important; }
            .avoid-break { page-break-inside: avoid !important; break-inside: avoid !important; }
            .print-signatures-block .row { display: flex !important; flex-wrap: nowrap !important; }
        }
    </style>
</head>
<body>

@php
    $isApproved = $memo->status === 'approved';
    $letterTemplate = \App\Models\DisbursementLetterTemplate::findByKeyOrEnsure('benefits');
    $renderedLetter = $letterTemplate?->renderWithContext([
        'reference' => $memo->serial_number ?: $memo->id,
        'date' => $memoDateStr,
        'period' => $memo->memo_date ? $memo->memo_date->format('m / Y') : date('m / Y'),
        'count' => $memo->claims->count(),
        'amount' => $totals['net_amount'] ?? 0,
        'item_name' => 'المزايا التأمينية المستحقة للسادة الأعضاء',
    ]);
@endphp

<!-- شريط أدوات الطباعة -->
<div class="container-fluid no-print print-toolbar">
    <div class="card shadow-sm border bg-white p-2 px-3">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div class="d-flex align-items-center gap-2">
                <button type="button" onclick="window.print()" class="btn btn-dark btn-sm fw-bold px-4">
                    <i class="fas fa-print me-1"></i> طباعة المذكرة الرسمية (A4 أفقي)
                </button>
                <a href="{{ route('benefits.memos.index') }}" class="btn btn-outline-secondary btn-sm fw-bold">
                    <i class="fas fa-arrow-right me-1"></i> العودة لإدارة مذكرات المزايا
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
            <div class="small text-muted">لجنة فحص واعتماد المزايا التأمينية</div>
        </div>
        <div class="col-4 text-center">
            <h5 class="fw-bold mb-1">مذكرة اعتماد وصرف المزايا التأمينية للسادة الأعضاء</h5>
            <div class="mono-badge mt-1">سيريال المذكرة: {{ $memo->serial_number }}</div>
        </div>
        <div class="col-4 text-end">
            <div class="small">تاريخ المذكرة: <strong class="font-monospace">{{ $memoDateStr }}</strong></div>
            <div class="small mt-1">
                الحالة:
                <span class="mono-badge">
                    {{ $isApproved ? 'معتمدة وجاهزة للصرف' : 'مسودة قيد الاعتماد' }}
                </span>
            </div>
            <div class="small mt-1">تاريخ الطباعة: <strong class="font-monospace">{{ date('Y-m-d') }}</strong></div>
        </div>
    </div>

    <!-- شريط الملخص -->
    <div class="d-flex justify-content-between align-items-center memo-summary-strip">
        <div>
            إجمالي عدد الحالات المدرجة:
            <strong class="font-monospace text-primary">{{ $memo->claims->count() }} حالة</strong>
        </div>
        <div>
            إجمالي الاستحقاق اللائحي:
            <strong class="font-monospace">{{ number_format($totals['gross_amount'], 2) }} ج.م</strong>
        </div>
        <div>
            إجمالي خصم القروض والاستقطاعات:
            <strong class="font-monospace text-warning-emphasis">{{ number_format($totals['loan_deduction'] + $totals['other_deductions'], 2) }} ج.م</strong>
        </div>
        <div>
            صافي المستحق للصرف:
            <strong class="font-monospace text-danger">{{ number_format($totals['net_amount'], 2) }} ج.م</strong>
        </div>
    </div>

    @if($renderedLetter)
    <p class="fw-bold mb-2 small" style="line-height: 1.55;">
        @if(!empty($renderedLetter['addressee']))
            {{ $renderedLetter['addressee'] }}<br>
        @endif
        {{ $renderedLetter['preamble_text'] }}
        @if(!empty($renderedLetter['closing_text']))
            <br><span class="text-muted">{{ $renderedLetter['closing_text'] }}</span>
        @endif
    </p>
    @else
    <p class="fw-bold mb-2 small" style="line-height: 1.55;">
        السيد الأستاذ / رئيس وأعضاء مجلس الإدارة الموقرين،،<br>
        برجاء التكرم بالنظر والموافقة على اعتماد وصرف المزايا التأمينية المستحقة للسادة الأعضاء المدرجة أسماؤهم وبياناتهم بالجدول أدناه طبقاً لأحكام لائحة النظام الأساسي للصندوق:
    </p>
    @endif

    <!-- جدول المزايا التفصيلي A4 Landscape -->
    <table class="table table-bordered text-center align-middle memo-table">
        <thead>
            <tr>
                <th style="width: 3%;">م</th>
                <th style="width: 6%;">رقم الطلب</th>
                <th style="width: 7%;">الكود</th>
                <th style="width: 17%;">اسم العضو</th>
                <th style="width: 12%;">الرقم القومي</th>
                <th style="width: 11%;">الإدارة / القسم</th>
                <th style="width: 12%;">سبب الاستحقاق</th>
                <th style="width: 7%;">ت. التسوية</th>
                <th style="width: 7%;">إجمالي الميزة</th>
                <th style="width: 6%;">خصم قروض</th>
                <th style="width: 6%;">خصم آخر</th>
                <th style="width: 6%;">الصافي</th>
            </tr>
        </thead>
        <tbody>
            @foreach($memo->claims as $index => $claim)
            @php
                $member = $claim->member;
                $empCode = ! empty($member?->employee_id) ? $member->employee_id : (! empty($member?->code) ? $member->code : '---');
                $deptName = ! empty($member?->department) ? $member->department : ($member?->departmentRef?->name ?? '---');
                $grossAmt = (float) ($claim->memo_gross_amount ?? $claim->calculated_amount);
                $loanDed = (float) ($claim->memo_loan_deduction ?? 0);
                $otherDed = (float) ($claim->memo_other_deductions ?? 0);
                $netAmt = (float) ($claim->memo_net_amount ?? $claim->calculated_amount);
            @endphp
            <tr>
                <td class="cell-nowrap fw-bold">{{ $index + 1 }}</td>
                <td class="cell-nowrap font-monospace fw-bold">#{{ $claim->id }}</td>
                <td class="font-monospace fw-bold">{{ $empCode }}</td>
                <td class="cell-name">
                    {{ $member?->name ?? '---' }}
                    @if($claim->isAdjustment())
                        <span style="font-size: 8.5px; color: #0369a1;">(فروق)</span>
                    @endif
                </td>
                <td class="cell-nowrap font-monospace">{{ $member?->national_id ?: '---' }}</td>
                <td>{{ $deptName }}</td>
                <td>{{ $claim->reason ?: $claim->case_type_name }}</td>
                <td class="cell-nowrap font-monospace">{{ $claim->settlement_date ? $claim->settlement_date->format('Y/m/d') : '---' }}</td>
                <td class="cell-nowrap font-monospace fw-bold">{{ number_format($grossAmt, 2) }}</td>
                <td class="cell-nowrap font-monospace">{{ number_format($loanDed, 2) }}</td>
                <td class="cell-nowrap font-monospace">{{ number_format($otherDed, 2) }}</td>
                <td class="cell-nowrap font-monospace fw-bold text-danger">{{ number_format($netAmt, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td colspan="8" class="text-end px-3">الإجمالــــــــــــي العــــــــــــام ({{ $memo->claims->count() }} حالة):</td>
                <td class="cell-nowrap font-monospace">{{ number_format($totals['gross_amount'], 2) }}</td>
                <td class="cell-nowrap font-monospace">{{ number_format($totals['loan_deduction'], 2) }}</td>
                <td class="cell-nowrap font-monospace">{{ number_format($totals['other_deductions'], 2) }}</td>
                <td class="cell-nowrap font-monospace text-danger">{{ number_format($totals['net_amount'], 2) }}</td>
            </tr>
        </tfoot>
    </table>

    <div class="avoid-break">
        <div class="tafqeet-box">
            <i class="fas fa-file-invoice text-success me-1 no-print"></i>
            إجمالي صافي المزايا المستحقة للصرف بالحروف العربية (التفقيط المعتمد):
            <span class="text-primary ms-2">{{ \App\Services\TafqeetService::inWords($totals['net_amount']) }}</span>
        </div>

        @include('partials.print_signatures', ['department' => \App\Models\ReportSignature::DEPARTMENT_BENEFITS])
    </div>
</div>

</body>
</html>
