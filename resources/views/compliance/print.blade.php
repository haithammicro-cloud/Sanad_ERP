<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تقرير الامتثال والرقابة اللائحية لصندوق التأمين الخاص</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/css/bootstrap.rtl.min.css') }}">
    <link rel="stylesheet" href="{{ asset('fonts/fonts.css') }}">
    <style>
        body {
            font-family: 'Amiri', 'Tajawal', serif;
            background-color: #f8fafc;
            color: #111827;
            padding: 20px;
            font-size: 13.5pt;
            line-height: 1.6;
        }
        .print-container {
            max-width: 950px;
            margin: 0 auto;
            background: #fff;
            padding: 35px 45px;
            border: 2px solid #000;
        }
        .official-header {
            border-bottom: 2px solid #000;
            padding-bottom: 12px;
            margin-bottom: 20px;
        }
        .bismillah {
            font-size: 15pt;
            font-weight: bold;
            text-align: center;
            margin-bottom: 10px;
        }
        .table-compliance th {
            background-color: #f3f4f6 !important;
            border: 1px solid #000 !important;
            font-weight: bold;
            text-align: center;
            vertical-align: middle;
            font-size: 11.5pt;
        }
        .table-compliance td {
            border: 1px solid #000 !important;
            vertical-align: middle;
            font-size: 11.5pt;
        }
        .signature-table td {
            padding: 20px 10px 5px;
            text-align: center;
            vertical-align: top;
        }
        @media print {
            body { background: #fff; padding: 0; font-size: 12.5pt; }
            .print-container { border: 2px solid #000; padding: 20px 30px; max-width: 100%; }
            .no-print { display: none !important; }
            @page { size: A4 portrait; margin: 12mm 15mm; }
        }
    </style>
</head>
<body>

    <div class="text-center mb-4 no-print">
        <button onclick="window.print()" class="btn btn-primary btn-lg px-4 fw-bold shadow-sm">
            🖨️ طباعة التقرير الرقابي الرسمي (A4)
        </button>
        <button onclick="window.close()" class="btn btn-outline-secondary btn-lg px-4 ms-2">
            إغلاق
        </button>
    </div>

    <div class="print-container">
        <div class="bismillah">بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ</div>

        <div class="official-header">
            <div class="row align-items-center">
                <div class="col-8">
                    <div class="fw-bold fs-6">جمهورية مصر العربية</div>
                    <div class="fw-bold fs-6">الهيئة العامة للرقابة المالية - الإدارة المركزية للإشراف والرقابة على صناديق التأمين الخاصة</div>
                    <div class="fw-bold fs-5 text-dark">صندوق التأمين الخاص للعاملين</div>
                </div>
                <div class="col-4 text-start">
                    <div class="border p-2 text-center bg-light">
                        <div class="small fw-bold">تقرير السلامة الرقابية</div>
                        <div class="small text-muted">الموقف بتاريخ: {{ optional($asOfDate)->format('Y/m/d') ?: date('Y/m/d') }}</div>
                        <div class="small text-muted">السنة المالية: {{ optional($asOfDate)->format('Y') ?: date('Y') }}</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="text-center my-3 pb-2 border-bottom border-dark">
            <h4 class="fw-bold mb-1">شهادة الموقف الرقابي والامتثال لأحكام اللائحة التنفيذية</h4>
            <div class="small text-muted">شهادة معتمدة موجهة لمجلس الإدارة وللجهات الرقابية والمحاسبية المختصة</div>
        </div>

        <!-- 1. بيان أموال وأصول الصندوق -->
        <div class="mb-3">
            <h6 class="fw-bold mb-2">أولاً: أصول وأموال الصندوق الحاكمة لاحتساب السقوف اللائحية</h6>
            <table class="table table-bordered table-sm text-center align-middle mb-0" style="border: 1px solid #000;">
                <thead class="table-light">
                    <tr>
                        <th>السيولة النقدية والبنوك</th>
                        <th>المحفظة الاستثمارية والودائع</th>
                        <th>إجمالي أموال الصندوق الرقابية</th>
                    </tr>
                </thead>
                <tbody>
                    <tr class="fw-bold font-monospace">
                        <td>{{ number_format($metrics['liquid_balance'], 2) }} ج.م</td>
                        <td>{{ number_format($metrics['investments_balance'], 2) }} ج.م</td>
                        <td class="bg-light fs-6 text-primary">{{ number_format($metrics['total_fund_assets'], 2) }} ج.م</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- 2. جدول الحدود اللائحية الأربعة الإلزامية -->
        <div class="mb-4">
            <h6 class="fw-bold mb-2">ثانياً: فحص الامتثال للحدود والسقوف القانونية المقررة باللائحة</h6>
            <table class="table table-compliance w-100 text-center">
                <thead>
                    <tr>
                        <th style="width: 14%;">مادة اللائحة</th>
                        <th style="width: 26%;">البند الرقابي</th>
                        <th style="width: 15%;">الحد الأقصى القانوني</th>
                        <th style="width: 18%;">الرصيد الفعلي الحالي</th>
                        <th style="width: 12%;">النسبة المحققة</th>
                        <th style="width: 15%;">الموقف الرقابي</th>
                    </tr>
                </thead>
                <tbody>
                    <!-- سقف القروض -->
                    <tr>
                        <td class="fw-bold">المادة 17 (12)</td>
                        <td class="text-end">سقف القروض والسلف الممنوحة للأعضاء</td>
                        <td class="fw-bold">25% من أموال الصندوق ({{ number_format($metrics['loans_ceiling']['ceiling_amount'], 2) }} ج)</td>
                        <td class="font-monospace fw-bold">{{ number_format($metrics['loans_ceiling']['current_value'], 2) }} ج</td>
                        <td class="font-monospace fw-bold">{{ $metrics['loans_ceiling']['ratio'] }}%</td>
                        <td class="fw-bold {{ $metrics['loans_ceiling']['status'] == 'safe' ? 'text-success' : 'text-danger' }}">
                            {{ $metrics['loans_ceiling']['status'] == 'safe' ? 'مطابق ولائحي' : 'غير مطابق' }}
                        </td>
                    </tr>

                    <!-- سقف المصروفات الإدارية -->
                    <tr>
                        <td class="fw-bold">المادة 21</td>
                        <td class="text-end">سقف المصروفات الإدارية والعمومية</td>
                        <td class="fw-bold">3% من جملة الاشتراكات ({{ number_format($metrics['admin_expenses']['ceiling_amount'], 2) }} ج)</td>
                        <td class="font-monospace fw-bold">{{ number_format($metrics['admin_expenses']['current_value'], 2) }} ج</td>
                        <td class="font-monospace fw-bold">{{ $metrics['admin_expenses']['ratio'] }}%</td>
                        <td class="fw-bold {{ $metrics['admin_expenses']['status'] == 'safe' ? 'text-success' : 'text-danger' }}">
                            {{ $metrics['admin_expenses']['status'] == 'safe' ? 'مطابق ولائحي' : 'غير مطابق' }}
                        </td>
                    </tr>

                    <!-- سقف العهدة النقدية -->
                    <tr>
                        <td class="fw-bold">المادة 18</td>
                        <td class="text-end">سقف العهدة النقدية بالخزينة (مصروفات نثرية)</td>
                        <td class="fw-bold">500.00 ج (الحد الأقصى للصرف 100 ج)</td>
                        <td class="font-monospace fw-bold">{{ number_format($metrics['petty_cash']['current_value'], 2) }} ج</td>
                        <td>---</td>
                        <td class="fw-bold {{ $metrics['petty_cash']['status'] == 'safe' ? 'text-success' : 'text-danger' }}">
                            {{ $metrics['petty_cash']['status'] == 'safe' ? 'مطابق ولائحي' : 'تجاوز السقف' }}
                        </td>
                    </tr>

                    <!-- عتبة السيولة والخروج -->
                    <tr>
                        <td class="fw-bold">المادة 12 مكرر 3</td>
                        <td class="text-end">مؤشر أمان السيولة وسحوبات المزايا</td>
                        <td class="fw-bold">ألا تتجاوز 20% من أموال الصندوق</td>
                        <td class="font-monospace fw-bold">{{ number_format($metrics['liquidity_exit']['current_value'], 2) }} ج</td>
                        <td class="font-monospace fw-bold">{{ $metrics['liquidity_exit']['ratio'] }}%</td>
                        <td class="fw-bold {{ $metrics['liquidity_exit']['status'] == 'safe' ? 'text-success' : 'text-warning' }}">
                            {{ $metrics['liquidity_exit']['status'] == 'safe' ? 'مطابق ومستقر' : 'تنبيه سيولة' }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- 3. إقرار المطابقة والاعتماد الرسمي -->
        <div class="p-3 border bg-light my-3">
            <h6 class="fw-bold mb-1">الشهادة والإقرار المهني:</h6>
            <p class="mb-0 small text-justify">
                نقر نحن الموقعين أدناه بأن البيانات الواردة بهذا التقرير مستخرجة بدقة تامة من القيود المحاسبية الدفترية وسجلات الصندوق الآلية المعتمدة عن السنة المالية الحالية، وأن المعاملات المنفذة تمت في إطار الحدود المقررة بلائحة النظام الأساسي للصندوق وقانون صناديق التأمين الخاصة وتعديلاته وقرارات الهيئة العامة للرقابة المالية.
            </p>
        </div>

        <!-- التوقيعات الرسمية -->
        <div class="mt-4 pt-2">
            @include('partials.print_signatures', ['department' => \App\Models\ReportSignature::DEPARTMENT_FINANCIAL_REPORTS])

            <div class="text-center mt-3 pt-2 border-top small text-muted">
                نظام سند المالي لإدارة صناديق التأمين الخاصة — تم استخراج هذا التقرير في {{ date('Y/m/d H:i') }}
            </div>
        </div>
    </div>

</body>
</html>
