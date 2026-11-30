<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>نموذج رقم (2) صناديق - حصر التعديلات اللائحية لسنة {{ $year }}</title>
    <link rel="stylesheet" href="{{ asset('fonts/fonts.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/css/bootstrap.rtl.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
    <style>
        @media print {
            @page {
                size: A4 landscape;
                margin: 10mm;
            }
            * { box-sizing: border-box; }
            body {
                font-size: 10.5px;
                color: #000;
                background: #fff;
            }
            .report-box {
                box-shadow: none !important;
                padding: 8px 12px !important;
                max-width: 100% !important;
                width: 100% !important;
                overflow: visible !important;
            }
            .table-responsive { overflow: visible !important; }
            tr, .print-signatures-block {
                page-break-inside: avoid !important;
                break-inside: avoid !important;
            }
            .no-print {
                display: none !important;
            }
        }
        body {
            font-family: 'Cairo', 'Segoe UI', Tahoma, sans-serif;
            background: #f8f9fa;
        }
        .report-box {
            background: #fff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0,0,0,0.05);
        }
        .header-logo {
            max-height: 70px;
        }
        table {
            border-color: #333 !important;
        }
        th, td {
            border-color: #333 !important;
            vertical-align: middle;
        }
    </style>
</head>
<body class="p-3">

<div class="no-print d-flex justify-content-between align-items-center mb-3">
    <a href="{{ route('reports.regulatory.form2', ['report_id' => $reportData['report_id'], 'year' => $year]) }}" class="btn btn-secondary btn-sm fw-bold">
        &larr; العودة للتحرير
    </a>
    <button onclick="window.print()" class="btn btn-primary btn-sm fw-bold px-4">
        طباعة المستند (Print)
    </button>
</div>

<div class="report-box border">
    <!-- Header -->
    <div class="row align-items-center mb-3 pb-2 border-bottom">
        <div class="col-4 text-start">
            <div class="fw-bold fs-6">الهيئة العامة للطرق والكباري</div>
            <div class="fw-bold text-dark fs-6">صندوق التأمين الخاص للعاملين بالهيئة</div>
            <div class="small text-muted font-monospace">قرار وزاري رقم 548 لسنة 1994</div>
        </div>
        <div class="col-4 text-center">
            <h5 class="fw-bold text-dark mb-1">الهيئة العامة للرقابة المالية (FRA)</h5>
            <div class="badge bg-dark text-white fs-6 px-3 py-1">نموذج رقم (2) صناديق</div>
            <div class="small text-muted mt-1 fw-bold">حصر التعديلات اللائحية التي تمت الموافقة عليها</div>
        </div>
        <div class="col-4 text-end">
            <div class="small fw-bold">السنة المالية: <span class="font-monospace fs-6 text-primary">{{ $year }}</span></div>
            <div class="small text-muted">تاريخ الطباعة: {{ date('Y-m-d H:i') }}</div>
            <div class="small text-muted">المسؤول: {{ auth()->user()->name ?? 'محرر النظام' }}</div>
        </div>
    </div>

    <!-- Title Banner -->
    <div class="bg-light p-2 text-center rounded fw-bold text-dark mb-3 border">
        {{ $reportData['title'] }}
    </div>

    <!-- Main Table -->
    <table class="table table-bordered table-sm text-center mb-3">
        <thead class="table-light">
            <tr>
                <th style="width: 40px;">م</th>
                <th style="width: 140px;">المادة / البند باللائحة</th>
                <th style="width: 25%;">النص الحالي المطبق باللائحة</th>
                <th style="width: 25%;">النص المعدل بموافقة الهيئة</th>
                <th style="width: 22%;">تاريخ ورقم قرار موافقة الرقابة المالية</th>
                <th>ملاحظات وسند التعديل الاكتواري</th>
            </tr>
        </thead>
        <tbody>
            @forelse($reportData['items'] as $idx => $item)
                <tr>
                    <td class="fw-bold">{{ $idx + 1 }}</td>
                    <td class="fw-bold text-dark">{{ $item['item_no'] ?? '' }}</td>
                    <td class="text-start pe-2" style="white-space: pre-line;">{{ $item['current_text'] ?? '' }}</td>
                    <td class="text-start pe-2 fw-bold text-dark" style="white-space: pre-line;">{{ $item['amended_text'] ?? '' }}</td>
                    <td class="text-start pe-2" style="white-space: pre-line;">{{ $item['approval_reference'] ?? '-' }}</td>
                    <td class="text-start pe-2 small" style="white-space: pre-line;">{{ $item['actuarial_basis'] ?? '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-muted py-4">لا توجد بيانات مسجلة في هذا النموذج.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    @if(!empty($reportData['notes']))
        <div class="p-2 mb-3 border bg-light small rounded">
            <strong>ملاحظات الصندوق:</strong> {{ $reportData['notes'] }}
        </div>
    @endif

    <!-- Official Signatures -->
    <div class="row text-center mt-4 pt-3 border-top g-3 justify-content-around">
        @php
            $signatures = (isset($signatures) && count($signatures) > 0)
                ? $signatures
                : \App\Models\ReportSignature::getSignaturesFor(\App\Models\ReportSignature::DEPARTMENT_FINANCIAL_REPORTS);
        @endphp
        @if(isset($signatures) && count($signatures) > 0)
            @foreach($signatures->take(4) as $sig)
                <div class="col-3 text-center">
                    <div class="fw-bold text-muted small mb-1">{{ $sig->role }}</div>
                    <div class="fw-bold text-dark fs-6">{{ $sig->title ? rtrim($sig->title, ' /') . ' / ' : '' }}{{ $sig->name ?? '.......................' }}</div>
                    <div class="text-muted small mt-4">التوقيع: .......................</div>
                </div>
            @endforeach
        @else
            <div class="col-4 text-center">
                <div class="fw-bold text-muted small mb-1">إعداد المحاسب المختص</div>
                <div class="fw-bold text-dark fs-6">.......................</div>
                <div class="text-muted small mt-4">التوقيع: .......................</div>
            </div>
            <div class="col-4 text-center">
                <div class="fw-bold text-muted small mb-1">مراجعة الحسابات / أمين الصندوق</div>
                <div class="fw-bold text-dark fs-6">.......................</div>
                <div class="text-muted small mt-4">التوقيع: .......................</div>
            </div>
            <div class="col-4 text-center">
                <div class="fw-bold text-muted small mb-1">يعتمد، رئيس مجلس الإدارة</div>
                <div class="fw-bold text-dark fs-6">.......................</div>
                <div class="text-muted small mt-4">التوقيع: .......................</div>
            </div>
        @endif
    </div>
</div>

</body>
</html>
