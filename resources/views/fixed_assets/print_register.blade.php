<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>السجل الشامل للأصول الثابتة والإهلاك - صندوق التأمين الخاص</title>
    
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
            padding: 15px;
            font-size: 11pt;
        }
        .sheet-container {
            max-width: 1100px;
            margin: 0 auto;
            background: #fff;
            padding: 25px 35px;
            border: 2px solid #0f172a;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }
        .official-header {
            border-bottom: 2px solid #0f172a;
            padding-bottom: 12px;
            margin-bottom: 15px;
        }
        .bismillah {
            font-size: 14pt;
            font-weight: bold;
            text-align: center;
            margin-bottom: 10px;
            font-family: 'Amiri', 'Tajawal', serif;
        }
        .table-register {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
            margin-bottom: 15px;
        }
        .table-register th, .table-register td {
            border: 1px solid #334155;
            padding: 6px 8px;
            text-align: center;
            vertical-align: middle;
            font-size: 10pt;
        }
        .table-register th {
            background-color: #f1f5f9;
            font-weight: bold;
        }
        .signature-table {
            width: 100%;
            margin-top: 25px;
            border-collapse: collapse;
        }
        .signature-table td {
            padding: 8px;
            text-align: center;
            vertical-align: top;
            font-size: 10pt;
            width: 25%;
        }
        .stamp-box {
            border: 2px dashed #94a3b8;
            border-radius: 8px;
            padding: 5px;
            display: inline-block;
            min-width: 110px;
            min-height: 80px;
        }
        @media print {
            * { box-sizing: border-box; }
            body { background: #fff; padding: 0; font-size: 9.5pt; }
            .sheet-container { border: 2px solid #000; padding: 10px 14px; max-width: 100%; width: 100%; box-shadow: none; overflow: visible !important; }
            .table-responsive { overflow: visible !important; }
            tr, .print-signatures-block { page-break-inside: avoid !important; break-inside: avoid !important; }
            .no-print { display: none !important; }
            @page { size: A4 landscape; margin: 8mm; }
        }
    </style>
</head>
<body>

    <div class="text-center mb-4 no-print">
        <button onclick="window.print()" class="btn btn-primary btn-lg px-4 fw-bold shadow-sm">
            <i class="fas fa-print me-1"></i> طباعة السجل الشامل للأصول (A4 Landscape)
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
                    <div class="small text-muted">المسجل برقم 548 لسنة 1994 | سجل حصر الأصول الثابتة والإهلاك المعتمد (AST-REG-01)</div>
                </div>
                <div class="col-4 text-start">
                    @if(fund_logo())
                        <img src="{{ fund_logo() }}" alt="شعار الصندوق" style="max-height: 70px; object-fit: contain;">
                    @else
                        <div class="fw-bold text-muted small border p-2 text-center rounded">شعار الصندوق الرسمي</div>
                    @endif
                </div>
            </div>
        </div>

        <div class="text-center mb-2">
            <h4 class="fw-bold mb-1 text-decoration-underline">السجل الشامل لحصر الأصول الثابتة ومجمع إهلاكها</h4>
            <div class="fw-bold text-secondary small">
                حتى تاريخ: {{ date('Y/m/d') }} — خاضع لرقابة الهيئة العامة للرقابة المالية والجهاز المركزي للمحاسبات
            </div>
        </div>

        <!-- ملخص أرقام السجل -->
        <div class="row g-2 mb-2 small bg-light p-2 rounded border">
            <div class="col-3">
                <strong>إجمالي عدد الأصول:</strong> <span class="fw-bold">{{ count($assets) }} أصل</span>
            </div>
            <div class="col-3">
                <strong>إجمالي التكلفة التاريخية:</strong> <span class="font-monospace fw-bold text-primary">{{ number_format($totalCost, 2) }} ج.م</span>
            </div>
            <div class="col-3">
                <strong>مجمع الإهلاك حتى تاريخه:</strong> <span class="font-monospace fw-bold text-danger">{{ number_format($totalAccumulated, 2) }} ج.م</span>
            </div>
            <div class="col-3">
                <strong>صافي القيمة الدفترية بالميزانية:</strong> <span class="font-monospace fw-bold text-success">{{ number_format($totalBookValue, 2) }} ج.م</span>
            </div>
        </div>

        <!-- جدول الأصول -->
        <table class="table-register">
            <thead>
                <tr>
                    <th style="width: 4%;">م</th>
                    <th style="width: 10%;">كود الأصل</th>
                    <th style="width: 24%;">اسم وتوصيف الأصل</th>
                    <th style="width: 14%;">الفئة</th>
                    <th style="width: 9%;">تاريخ الشراء</th>
                    <th style="width: 10%;">تكلفة الشراء</th>
                    <th style="width: 6%;">معدل %</th>
                    <th style="width: 11%;">مجمع الإهلاك</th>
                    <th style="width: 12%;">صافي القيمة الدفترية</th>
                </tr>
            </thead>
            <tbody>
                @forelse($assets as $idx => $ast)
                <tr>
                    <td class="fw-bold">{{ $idx + 1 }}</td>
                    <td class="font-monospace fw-bold">{{ $ast->asset_code }}</td>
                    <td class="text-end fw-bold ps-2">{{ $ast->name }}</td>
                    <td class="small">{{ $ast->category_label }}</td>
                    <td class="small font-monospace">{{ $ast->purchase_date->format('Y-m-d') }}</td>
                    <td class="font-monospace text-end pe-2">{{ number_format($ast->purchase_cost, 2) }}</td>
                    <td class="font-monospace">{{ number_format($ast->depreciation_rate, 0) }}%</td>
                    <td class="font-monospace text-end pe-2 text-danger fw-bold">{{ number_format($ast->total_accumulated_depreciation, 2) }}</td>
                    <td class="font-monospace text-end pe-2 fw-bold {{ $ast->current_book_value <= 1.00 ? 'text-muted' : 'text-success' }}">
                        {{ number_format($ast->current_book_value, 2) }}
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="9" class="py-3 text-muted">لا توجد أصول مسجلة في السجل.</td>
                </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr style="background-color: #f8fafc; font-weight: bold; border-top: 2px solid #0f172a;">
                    <td colspan="5" class="text-start ps-2 fs-6">الإجمالـــي العـــام:</td>
                    <td class="font-monospace text-end pe-2 text-primary fs-6">{{ number_format($totalCost, 2) }} ج.م</td>
                    <td></td>
                    <td class="font-monospace text-end pe-2 text-danger fs-6">{{ number_format($totalAccumulated, 2) }} ج.م</td>
                    <td class="font-monospace text-end pe-2 text-success fs-6">{{ number_format($totalBookValue, 2) }} ج.م</td>
                </tr>
            </tfoot>
        </table>

        <!-- جدول التوقيعات والاعتماد الرسمي والختم -->
        @include('partials.print_signatures', [
            'department' => \App\Models\ReportSignature::DEPARTMENT_GENERAL,
            'extraSigners' => [
                ['role' => 'أمين السجل والعهد', 'name' => 'شؤون العاملين', 'line' => 'التوقيع'],
            ],
        ])

        <div class="text-center text-muted small mt-3 pt-2 border-top">
            طُبع بواسطة نظام سند لإدارة الصناديق الخاصة في {{ date('Y-m-d H:i') }} | سجل معتمد وفق قواعد التدقيق الجنائي المالي ومعايير المحاسبة المصرية
        </div>
    </div>

</body>
</html>
