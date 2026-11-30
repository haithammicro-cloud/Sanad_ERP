<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>نموذج رقم (6) صناديق - حصر المتغيرات في عدد الأعضاء لسنة {{ $year }}</title>
    <link rel="stylesheet" href="{{ asset('fonts/fonts.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/css/bootstrap.rtl.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
    <style>
        @media print {
            @page {
                size: A4 portrait;
                margin: 12mm 10mm;
            }
            * { box-sizing: border-box; }
            body {
                font-size: 11px;
                color: #000;
                background: #fff;
                padding: 0 !important;
            }
            .report-box {
                box-shadow: none !important;
                padding: 12px 16px !important;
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
            padding: 24px;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0,0,0,0.05);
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
    <a href="{{ route('reports.regulatory.form6', ['report_id' => $reportData['report_id'], 'year' => $year]) }}" class="btn btn-secondary btn-sm fw-bold">
        &larr; العودة للتحرير
    </a>
    <button onclick="window.print()" class="btn btn-success btn-sm fw-bold px-4">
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
            <div class="badge bg-success text-white fs-6 px-3 py-1">نموذج رقم (6) صناديق</div>
            <div class="small text-muted mt-1 fw-bold">الإدارة المركزية لصناديق التأمين الخاصة</div>
        </div>
        <div class="col-4 text-end">
            <div class="small fw-bold">السنة المالية: <span class="font-monospace fs-6 text-success">{{ $year }}</span></div>
            <div class="small text-muted">تاريخ الطباعة: {{ date('Y-m-d H:i') }}</div>
            <div class="small text-muted">المسؤول: {{ auth()->user()->name ?? 'محرر النظام' }}</div>
        </div>
    </div>

    <!-- Title Banner -->
    <div class="bg-light p-2 text-center rounded fw-bold text-dark mb-4 border fs-6">
        {{ $reportData['title'] }}
    </div>

    @php
        $m = $reportData['metrics'] ?? [];
        $priorYear = $year - 1;
    @endphp

    <!-- Main Table -->
    <table class="table table-bordered table-sm text-center mb-4">
        <thead class="table-light">
            <tr>
                <th style="width: 45px;">م</th>
                <th class="text-start pe-3">بيان حركة المتغيرات في عدد الأعضاء</th>
                <th style="width: 180px;">العدد الفعلي (عضو)</th>
            </tr>
        </thead>
        <tbody>
            <!-- 1 -->
            <tr class="table-light">
                <td class="fw-bold">1</td>
                <td class="text-start pe-3 fw-bold">
                    عدد الأعضاء بالصندوق في 31 ديسمبر {{ $priorYear }} (نهاية العام المالي السابق)
                </td>
                <td class="fw-bold fs-6 font-monospace">{{ number_format($m['prior_year_members'] ?? 0) }}</td>
            </tr>

            <!-- 2 -->
            <tr>
                <td class="fw-bold">2</td>
                <td class="text-start pe-3 fw-bold text-primary">
                    عدد الأعضاء المنضمين للصندوق خلال العام المالي الحالي {{ $year }}
                </td>
                <td class="fw-bold fs-6 text-primary font-monospace">{{ number_format($m['joined_current_year'] ?? 0) }}</td>
            </tr>

            <!-- 3 -->
            <tr class="table-secondary">
                <td class="fw-bold">3</td>
                <td colspan="2" class="text-start pe-3 fw-bold">
                    حالات الخروج والإلغاء من الصندوق خلال العام المالي الحالي {{ $year }} (مفصلة بالأسباب):
                </td>
            </tr>

            <tr>
                <td></td>
                <td class="text-start pe-4">&bull; الوفاة بالخدمة</td>
                <td class="font-monospace">{{ number_format($m['death_exits'] ?? 0) }}</td>
            </tr>

            <tr>
                <td></td>
                <td class="text-start pe-4">&bull; للوفاء (صرف الميزة التأمينية - بلوغ سن التقاعد والمعاش)</td>
                <td class="font-monospace">{{ number_format($m['retirement_exits'] ?? 0) }}</td>
            </tr>

            <tr>
                <td></td>
                <td class="text-start pe-4">&bull; العجز الكلي المستديم المنهي للخدمة</td>
                <td class="font-monospace">{{ number_format($m['total_disability_exits'] ?? 0) }}</td>
            </tr>

            <tr>
                <td></td>
                <td class="text-start pe-4">&bull; العجز الجزئي المنهي للخدمة</td>
                <td class="font-monospace">{{ number_format($m['partial_disability_exits'] ?? 0) }}</td>
            </tr>

            <tr>
                <td></td>
                <td class="text-start pe-4">&bull; الاستقالة والانقطاع عن العمل</td>
                <td class="font-monospace">{{ number_format($m['resignation_exits'] ?? 0) }}</td>
            </tr>

            <tr>
                <td></td>
                <td class="text-start pe-4">&bull; أسباب أخرى (فصل / تسوية خاصة)</td>
                <td class="font-monospace">{{ number_format($m['other_exits'] ?? 0) }}</td>
            </tr>

            <!-- 4 -->
            <tr class="table-warning">
                <td class="fw-bold">4</td>
                <td class="text-start pe-3 fw-bold text-danger">
                    إجمالي الإلغاءات وحالات الخروج خلال العام المالي الحالي {{ $year }}
                </td>
                <td class="fw-bold fs-6 text-danger font-monospace">{{ number_format($m['total_exits'] ?? 0) }}</td>
            </tr>

            <!-- 5 -->
            <tr class="table-success" style="border-top: 3px solid #000 !important;">
                <td class="fw-bold fs-5">5</td>
                <td class="text-start pe-3 fw-bold fs-6">
                    إجمالي عدد السادة أعضاء الصندوق في 31 ديسمبر {{ $year }} (نهاية العام المالي الحالي)
                </td>
                <td class="fw-bold fs-5 text-success font-monospace">{{ number_format($m['ending_members'] ?? 0) }}</td>
            </tr>
        </tbody>
    </table>

    <div class="alert alert-light border small text-muted mb-4 py-2">
        <strong>سند المعادلة الرقابية:</strong> إجمالي عدد الأعضاء في 31 ديسمبر {{ $year }} ({{ number_format($m['ending_members'] ?? 0) }}) = رصيد أول المدة ({{ number_format($m['prior_year_members'] ?? 0) }}) + المنضمون الجدد ({{ number_format($m['joined_current_year'] ?? 0) }}) - إجمالي الإلغاءات ({{ number_format($m['total_exits'] ?? 0) }}).
    </div>

    @if(!empty($reportData['notes']))
        <div class="p-2 mb-4 border bg-light small rounded">
            <strong>ملاحظات الصندوق:</strong> {{ $reportData['notes'] }}
        </div>
    @endif

    <!-- Official Signatures -->
    <div class="row text-center mt-5 pt-3 border-top g-3 justify-content-around">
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
