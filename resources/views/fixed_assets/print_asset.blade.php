<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>بطاقة أصل وجدول إهلاك تاريخي - {{ $asset->asset_code }}</title>
    
    @if(fund_logo())
        <link rel="icon" href="{{ fund_logo() }}">
    @else
        <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    @endif

    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/css/bootstrap.rtl.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('fonts/fonts.css') }}">

    <style>
        body {
            font-family: 'Cairo', 'Tajawal', Tahoma, sans-serif;
            background-color: #f8fafc;
            color: #111827;
            padding: 20px;
            font-size: 12pt;
        }
        .sheet-container {
            max-width: 950px;
            margin: 0 auto;
            background: #fff;
            padding: 30px 40px;
            border: 2px solid #0f172a;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }
        .official-header {
            border-bottom: 2px solid #0f172a;
            padding-bottom: 12px;
            margin-bottom: 20px;
        }
        .bismillah {
            font-size: 15pt;
            font-weight: bold;
            text-align: center;
            margin-bottom: 12px;
            font-family: 'Amiri', 'Tajawal', serif;
        }
        .table-data {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
            margin-bottom: 20px;
        }
        .table-data th, .table-data td {
            border: 1px solid #334155;
            padding: 7px 10px;
            text-align: center;
            vertical-align: middle;
        }
        .table-data th {
            background-color: #f1f5f9;
            font-weight: bold;
            font-size: 11pt;
        }
        .signature-table {
            width: 100%;
            margin-top: 30px;
            border-collapse: collapse;
        }
        .signature-table td {
            padding: 8px;
            text-align: center;
            vertical-align: top;
            font-size: 11pt;
            width: 25%;
        }
        .stamp-box {
            border: 2px dashed #94a3b8;
            border-radius: 8px;
            padding: 5px;
            display: inline-block;
            min-width: 120px;
            min-height: 90px;
        }
        @media print {
            * { box-sizing: border-box; }
            body { background: #fff; padding: 0; font-size: 10.5pt; }
            .sheet-container { border: 2px solid #000; padding: 14px 18px; max-width: 100%; width: 100%; box-shadow: none; overflow: visible !important; }
            .table-responsive { overflow: visible !important; }
            tr, .print-signatures-block { page-break-inside: avoid !important; break-inside: avoid !important; }
            .no-print { display: none !important; }
            @page { size: A4 portrait; margin: 10mm; }
        }
    </style>
</head>
<body>

    <div class="text-center mb-4 no-print">
        <button onclick="window.print()" class="btn btn-primary btn-lg px-4 fw-bold shadow-sm">
            <i class="fas fa-print me-1"></i> طباعة بطاقة الأصل وجدول الإهلاك (A4)
        </button>
        <button onclick="window.close()" class="btn btn-outline-secondary btn-lg px-4 ms-2">
            <i class="fas fa-times me-1"></i> إغلاق
        </button>
    </div>

    <div class="sheet-container">
        <div class="bismillah">بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ</div>

        <!-- الترويسة الرسمية -->
        <div class="official-header">
            <div class="row align-items-center">
                <div class="col-8">
                    <div class="fw-bold fs-6">جمهورية مصر العربية - وزارة النقل</div>
                    <div class="fw-bold fs-5 text-dark">صندوق التأمين الخاص للعاملين بالهيئة العامة للطرق والكباري</div>
                    <div class="small text-muted">المسجل برقم 548 لسنة 1994 | سجل الأصول الثابتة والعهد (AST-DEP-01)</div>
                </div>
                <div class="col-4 text-start">
                    @if(fund_logo())
                        <img src="{{ fund_logo() }}" alt="شعار الصندوق" style="max-height: 75px; object-fit: contain;">
                    @else
                        <div class="fw-bold text-muted small border p-2 text-center rounded">شعار الصندوق الرسمي</div>
                    @endif
                </div>
            </div>
        </div>

        <div class="text-center mb-3">
            <h4 class="fw-bold mb-1 text-decoration-underline">بطاقة أصل ثابت وسجل الإهلاك التاريخي</h4>
            <div class="fw-bold text-secondary">
                {{ $asset->name }} — كود الأصل: <span class="font-monospace fw-bold">{{ $asset->asset_code }}</span>
            </div>
        </div>

        <!-- بيانات الأصل الأساسية -->
        <table class="table-data mb-3">
            <tr>
                <th style="width: 20%;">فئة الأصل:</th>
                <td style="width: 30%;">{{ $asset->category_label }}</td>
                <th style="width: 20%;">تاريخ الشراء:</th>
                <td style="width: 30%;" class="font-monospace fw-bold">{{ $asset->purchase_date->format('Y/m/d') }}</td>
            </tr>
            <tr>
                <th>تكلفة الشراء الأصلية:</th>
                <td class="font-monospace fw-bold text-success">{{ number_format($asset->purchase_cost, 2) }} ج.م</td>
                <th>نسبة وطريقة الإهلاك:</th>
                <td class="fw-bold">{{ number_format($asset->depreciation_rate, 1) }}% سنوياً (قسط ثابت)</td>
            </tr>
            <tr>
                <th>الرقم المسلسل (S/N):</th>
                <td class="font-monospace">{{ $asset->serial_number ?: 'غير مسجل' }}</td>
                <th>القيمة التذكارية (الخردة):</th>
                <td class="font-monospace fw-bold">{{ number_format($asset->salvage_value, 2) }} ج.م</td>
            </tr>
            <tr>
                <th>أمين العهدة المسؤول:</th>
                <td class="fw-bold">{{ $asset->custodian ?: 'غير محدد' }}</td>
                <th>مكان التواجد / الإدارة:</th>
                <td>{{ $asset->location ?: 'مقر الصندوق' }}</td>
            </tr>
            <tr>
                <th>مجمع الإهلاك حتى تاريخه:</th>
                <td class="font-monospace fw-bold text-danger">{{ number_format($asset->total_accumulated_depreciation, 2) }} ج.م</td>
                <th>صافي القيمة الدفترية الحالية:</th>
                <td class="font-monospace fw-bold text-primary">{{ number_format($asset->current_book_value, 2) }} ج.م</td>
            </tr>
        </table>

        <!-- جدول تتبع الإهلاك التاريخي الممتد عبر السنوات -->
        <div class="fw-bold text-dark mb-1 fs-6"><i class="fas fa-history me-1"></i> جدول تتبع أقساط الإهلاك سنة بسنة من تاريخ الشراء:</div>
        <table class="table-data">
            <thead>
                <tr>
                    <th style="width: 12%;">السنة المالية</th>
                    <th style="width: 22%;">رصيد أول المدة (ج.م)</th>
                    <th style="width: 22%;">قسط إهلاك السنة (ج.م)</th>
                    <th style="width: 22%;">مجمع الإهلاك حتى تاريخه (ج.م)</th>
                    <th style="width: 22%;">صافي القيمة الدفترية آخر السنة</th>
                </tr>
            </thead>
            <tbody>
                @foreach($asset->depreciations as $dep)
                <tr>
                    <td class="font-monospace fw-bold">{{ $dep->financial_year }}</td>
                    <td class="font-monospace text-end pe-3">{{ number_format($dep->opening_book_value, 2) }}</td>
                    <td class="font-monospace text-end pe-3 fw-bold text-danger">{{ number_format($dep->depreciation_amount, 2) }}</td>
                    <td class="font-monospace text-end pe-3 fw-bold">{{ number_format($dep->accumulated_depreciation, 2) }}</td>
                    <td class="font-monospace text-end pe-3 fw-bold {{ $dep->ending_book_value <= 1.00 ? 'text-muted' : 'text-success' }}">
                        {{ number_format($dep->ending_book_value, 2) }}
                        @if($dep->ending_book_value <= 1.00)
                            <small>(قيمة تذكارية)</small>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr style="background-color: #f8fafc; font-weight: bold; border-top: 2px solid #0f172a;">
                    <td colspan="2" class="text-start ps-3">الإجمالي التراكمي:</td>
                    <td class="font-monospace text-end pe-3 text-danger fs-6">{{ number_format($asset->total_accumulated_depreciation, 2) }} ج.م</td>
                    <td class="text-start ps-3">القيمة الدفترية الحالية:</td>
                    <td class="font-monospace text-end pe-3 text-success fs-6">{{ number_format($asset->current_book_value, 2) }} ج.م</td>
                </tr>
            </tfoot>
        </table>

        <!-- إقرار الحوكمة والتوقيعات -->
        @include('partials.print_signatures', [
            'department' => \App\Models\ReportSignature::DEPARTMENT_GENERAL,
            'extraSigners' => [
                ['role' => 'أمين العهدة', 'name' => $asset->custodian ?: 'المستلم', 'line' => 'التوقيع'],
            ],
        ])

        <div class="text-center text-muted small mt-4 pt-2 border-top">
            طُبع بواسطة نظام سند لإدارة الصناديق الخاصة في {{ date('Y-m-d H:i') }} | وثيقة محاسبية ورقابية رسمية خاضعة لإشراف الهيئة العامة للرقابة المالية
        </div>
    </div>

</body>
</html>
