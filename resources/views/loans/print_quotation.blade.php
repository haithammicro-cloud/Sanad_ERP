<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>قرض - {{ $member->name }} - بيان عرض مدد السداد</title>
    <meta name="print-title" content="قرض - {{ $member->name }} - بيان عرض مدد السداد">
    <link rel="stylesheet" href="{{ asset('fonts/fonts.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/css/bootstrap.rtl.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
    <style>
        * {
            box-sizing: border-box;
        }

        @page {
            size: A4 portrait;
            margin: 6mm 10mm;
        }

        body {
            font-family: 'Cairo', 'Tajawal', 'Segoe UI', Tahoma, sans-serif;
            background-color: #f8fafc;
            color: #0f172a;
            font-size: 11px;
            margin: 0;
            padding: 0;
            direction: rtl;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .print-toolbar {
            max-width: 210mm;
            margin: 10px auto 0;
        }

        .print-sheet {
            max-width: 210mm;
            margin: 8px auto 16px;
            background: #ffffff;
            padding: 14px 20px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
            page-break-inside: avoid;
        }

        .official-header {
            border-bottom: 1.5px solid #0f172a;
            padding-bottom: 6px;
            margin-bottom: 8px;
        }

        .fund-logo-text {
            font-size: 10px;
            line-height: 1.35;
            color: #334155;
            font-weight: 600;
        }

        .doc-title-badge {
            display: inline-block;
            border: 2px solid #0f172a;
            padding: 4px 14px;
            border-radius: 4px;
            background-color: #f1f5f9;
            font-size: 14px;
            font-weight: 900;
            color: #0f172a;
        }

        .member-info-grid {
            border: 1px solid #cbd5e1;
            border-radius: 5px;
            padding: 6px 10px;
            background-color: #f8fafc;
            margin-bottom: 8px;
        }

        .info-label {
            font-weight: 700;
            color: #475569;
            font-size: 10px;
        }

        .info-value {
            font-weight: 700;
            color: #0f172a;
            font-size: 11px;
        }

        .comparison-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 4px;
            margin-bottom: 8px;
        }

        .comparison-table th {
            background-color: #0f172a;
            color: #ffffff;
            font-size: 10.5px;
            font-weight: 700;
            text-align: center;
            padding: 5px 4px;
            border: 1px solid #334155;
            vertical-align: middle;
        }

        .comparison-table td {
            font-size: 11px;
            text-align: center;
            padding: 4px 4px;
            border: 1px solid #cbd5e1;
            vertical-align: middle;
        }

        .comparison-table tr:nth-child(even) {
            background-color: #f8fafc;
        }

        .comparison-table tr:hover {
            background-color: #f1f5f9;
        }

        .member-ack-box {
            border: 1.5px dashed #0f172a;
            background-color: #fcfcfc;
            border-radius: 5px;
            padding: 6px 12px;
            margin-top: 6px;
            margin-bottom: 8px;
        }

        .tafqeet-note {
            font-size: 10px;
            font-weight: 600;
            color: #1e3a8a;
            background-color: #eff6ff;
            border-right: 3px solid #2563eb;
            padding: 4px 10px;
            margin-bottom: 8px;
            border-radius: 3px;
            line-height: 1.35;
        }

        .global-footer {
            border-top: 1px solid #cbd5e1;
            margin-top: 6px;
            padding-top: 3px;
            font-size: 9.5px;
            display: flex;
            justify-content: space-between;
            color: #64748b;
        }

        .avoid-break {
            page-break-inside: avoid !important;
        }

        @media print {
            @page {
                size: A4 portrait;
                margin: 5mm 8mm;
            }

            html, body {
                background: #ffffff !important;
                color: #000000 !important;
                font-size: 10.5px !important;
                margin: 0 !important;
                padding: 0 !important;
                width: 100% !important;
                height: auto !important;
            }

            .no-print {
                display: none !important;
            }

            .print-sheet {
                max-width: 100% !important;
                width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
                border: none !important;
                box-shadow: none !important;
                page-break-inside: avoid !important;
                page-break-after: avoid !important;
            }

            .official-header {
                padding-bottom: 4px !important;
                margin-bottom: 6px !important;
                border-bottom: 1.5px solid #0f172a !important;
            }

            .fund-logo-text {
                font-size: 9.5px !important;
                line-height: 1.3 !important;
            }

            .doc-title-badge {
                font-size: 13px !important;
                padding: 3px 12px !important;
            }

            .member-info-grid {
                padding: 5px 8px !important;
                margin-bottom: 6px !important;
                border: 1px solid #cbd5e1 !important;
                background-color: #f8fafc !important;
            }

            .info-label {
                font-size: 9.5px !important;
            }

            .info-value {
                font-size: 10.5px !important;
            }

            .member-info-grid .fs-6 {
                font-size: 11px !important;
            }

            .comparison-table {
                margin-top: 3px !important;
                margin-bottom: 6px !important;
            }

            .comparison-table th {
                background-color: #0f172a !important;
                color: #ffffff !important;
                padding: 3.5px 3px !important;
                font-size: 10px !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .comparison-table td {
                padding: 3px 3px !important;
                font-size: 10.5px !important;
            }

            .comparison-table .fs-6 {
                font-size: 10.5px !important;
            }

            .tafqeet-note {
                font-size: 9.5px !important;
                padding: 3px 8px !important;
                margin-bottom: 6px !important;
                line-height: 1.35 !important;
            }

            .member-ack-box {
                padding: 5px 8px !important;
                margin-top: 5px !important;
                margin-bottom: 5px !important;
                border: 1px dashed #0f172a !important;
            }

            .member-ack-box h6 {
                font-size: 10.5px !important;
                margin-bottom: 2px !important;
            }

            .member-ack-box p {
                font-size: 9.5px !important;
                line-height: 1.4 !important;
                margin-bottom: 4px !important;
            }

            .member-ack-box .row {
                font-size: 10px !important;
                padding-top: 0 !important;
            }

            body .print-sheet .print-signatures-block {
                margin-top: 5px !important;
                padding-top: 4px !important;
                border-top: 1.5px solid #334155 !important;
                page-break-inside: avoid !important;
            }

            body .print-sheet .print-signatures-block .signature-role {
                font-size: 8pt !important;
                margin-bottom: 1px !important;
            }

            body .print-sheet .print-signatures-block .signature-name {
                font-size: 7.5pt !important;
                margin: 1px 0 !important;
            }

            body .print-sheet .print-signatures-block .signature-line {
                font-size: 6.5pt !important;
                margin-top: 1px !important;
            }

            body .print-sheet .print-signatures-block img {
                max-height: 44px !important;
                max-width: 44px !important;
            }

            .global-footer {
                margin-top: 4px !important;
                padding-top: 2px !important;
                font-size: 8.5px !important;
            }
        }
    </style>
</head>
<body>

<!-- شريط أدوات الطباعة العلوي -->
<div class="print-toolbar no-print mb-3">
    <div class="d-flex justify-content-between align-items-center bg-white p-3 rounded shadow-sm border">
        <div>
            <h5 class="fw-bold mb-0 text-dark"><i class="fas fa-file-invoice-dollar text-primary me-2"></i>بيان مقارنة وعروض مدد سداد القرض</h5>
            <small class="text-muted">مستند رسمي لاختيار وإقرار العضو بمدة التقسيط المناسبة</small>
        </div>
        <div class="d-flex gap-2">
            <button onclick="window.print()" class="btn btn-primary fw-bold px-4">
                <i class="fas fa-print me-1"></i> طباعة البيان الآن
            </button>
            <button onclick="window.close()" class="btn btn-outline-secondary fw-bold px-3">
                <i class="fas fa-times me-1"></i> إغلاق النافذة
            </button>
        </div>
    </div>
</div>

<div class="print-sheet">
    
    <!-- الترويسة الرسمية -->
    <div class="official-header">
        <div class="row align-items-center">
            <div class="col-4 text-end">
                <div class="fund-logo-text">
                    جمهورية مصر العربية<br>
                    وزارة النقل<br>
                    الهيئة العامة للطرق والكباري<br>
                    <strong>صندوق التأمين الخاص للعاملين</strong><br>
                    <span class="small text-muted">المشهر بقرار وزير الاقتصاد رقم 548 لسنة 1994</span>
                </div>
            </div>
            <div class="col-4 text-center">
                <div class="doc-title-badge">
                    بيان عروض وبدائل مدد سداد القرض
                </div>
                <div class="mt-1 small text-muted fw-bold" style="font-size: 11px;">
                    قسم القروض والسلف التكافلية
                </div>
            </div>
            <div class="col-4 text-start">
                <div class="fund-logo-text">
                    <strong>تاريخ البيان:</strong> {{ now()->format('Y/m/d') }}<br>
                    <strong>رقم العضوية:</strong> {{ $member->membership_number ?? $member->code ?? $member->id }}<br>
                    <strong>الرقم القومي:</strong> <span class="font-monospace">{{ $member->national_id }}</span><br>
                    <strong>حالة الطلب:</strong> <span class="badge bg-secondary" style="font-size: 9.5px;">عرض استرشادي للمشترك</span>
                </div>
            </div>
        </div>
    </div>

    <!-- بطاقة البيانات الشاملة للعضو -->
    <div class="member-info-grid">
        <div class="row g-2">
            <div class="col-6 col-md-4">
                <span class="info-label">اسم العضو المقترض:</span>
                <span class="info-value d-block text-primary">{{ $member->name }}</span>
            </div>
            <div class="col-6 col-md-4">
                <span class="info-label">جهة العمل / الإدارة:</span>
                <span class="info-value d-block">{{ $member->departmentRef?->name ?? $member->department ?? '---' }}</span>
            </div>
            <div class="col-6 col-md-4">
                <span class="info-label">الوظيفة / الدرجة المالية:</span>
                <span class="info-value d-block">{{ $member->job_title ?: ($member->jobTitleRef?->name ?? '---') }}</span>
            </div>

            <div class="col-6 col-md-3">
                <span class="info-label">تاريخ التعيين:</span>
                <span class="info-value d-block font-monospace">{{ $member->hiring_date ? \Carbon\Carbon::parse($member->hiring_date)->format('Y/m/d') : '---' }}</span>
            </div>
            <div class="col-6 col-md-3">
                <span class="info-label">تاريخ الاشتراك بالصندوق:</span>
                <span class="info-value d-block font-monospace">{{ $member->join_date ? \Carbon\Carbon::parse($member->join_date)->format('Y/m/d') : '---' }}</span>
            </div>
            <div class="col-6 col-md-3">
                <span class="info-label">الأجر الأساسي / الوظيفي:</span>
                <span class="info-value d-block font-monospace text-dark">{{ number_format((float) $member->basic_salary, 2) }} ج.م</span>
            </div>
            <div class="col-6 col-md-3">
                <span class="info-label">إجمالي الاشتراكات المسددة:</span>
                <span class="info-value d-block font-monospace text-success">{{ number_format($totalPaidSubscriptions, 2) }} ج.م</span>
            </div>
        </div>

        <hr class="my-1 border-secondary opacity-25">

        <div class="row g-2 align-items-center">
            <div class="col-md-4">
                <span class="info-label">الحد الأقصى المسموح للقرض (75%):</span>
                <span class="info-value d-block font-monospace text-primary fs-6">{{ number_format($allowedLoanAmount, 2) }} ج.م</span>
            </div>
            <div class="col-md-4">
                <span class="info-label">مبلغ التمويل محل المقارنة:</span>
                <span class="info-value d-block font-monospace text-danger fs-6">{{ number_format($requestedAmount, 2) }} ج.م</span>
            </div>
            <div class="col-md-4">
                <span class="info-label">معدل الفائدة التكافلية السنوية:</span>
                <span class="info-value d-block font-monospace text-dark">{{ $interestRate }}% سنوياً (بسيطة)</span>
            </div>
        </div>
    </div>

    <!-- بطاقة السداد المعجل وإعادة التمويل إن وجدت -->
    @if($activeLoan && $settlementPayoff > 0)
    <div class="alert alert-warning py-1 px-2 border-warning mb-2" style="font-size: 10px;">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <strong><i class="fas fa-sync-alt me-1"></i> إعادة تمويل وسداد معجل للقرض القائم #{{ $activeLoan->id }} ({{ ($settlementMode ?? 'without_interest') === 'with_interest' ? 'سداد متضمناً الفائدة' : 'سداد بدون فائدة - إعفاء الفوائد المتبقية' }}):</strong>
                <span class="me-2">أصل الدين المتبقي: <strong>{{ number_format($unpaidPrincipal, 2) }} ج.م</strong></span>
                @if(($settlementMode ?? 'without_interest') === 'with_interest')
                <span class="me-2">| الفوائد المحتسبة: <strong class="text-danger">{{ number_format($waivedInterest, 2) }} ج.م</strong></span>
                @else
                <span class="me-2">| الفوائد المسقطة: <strong class="text-success">{{ number_format($waivedInterest, 2) }} ج.م</strong></span>
                @endif
                @if($delayPenalty > 0)
                <span class="me-2">| غرامات: <strong class="text-danger">{{ number_format($delayPenalty, 2) }} ج.م</strong></span>
                @endif
            </div>
            <div class="fw-bold font-monospace text-dark">
                إجمالي خصم التسوية: {{ number_format($settlementPayoff, 2) }} ج.م
            </div>
        </div>
    </div>
    @endif

    <!-- جدول مقارنة عروض ومدد السداد -->
    <div>
        <h6 class="fw-bold text-dark mb-1" style="font-size: 12px;">
            <i class="fas fa-table text-primary me-1"></i> جدول بدائل ومدد سداد القرض المتاحة للمشترك:
        </h6>
        <table class="comparison-table">
            <thead>
                <tr>
                    <th style="width: 5%;">م</th>
                    <th style="width: 16%;">مدة التقسيط</th>
                    <th style="width: 13%;">أصل القرض</th>
                    <th style="width: 10%;">معدل الفائدة</th>
                    <th style="width: 13%;">إجمالي الفائدة</th>
                    <th style="width: 14%;">إجمالي المستحق للرد</th>
                    <th style="width: 14%;">القسط الشهري</th>
                    @if($activeLoan && $settlementPayoff > 0)
                    <th style="width: 15%;">صافي الشيك المنصرف</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @foreach($comparisonTiers as $idx => $tier)
                <tr>
                    <td class="fw-bold">{{ $idx + 1 }}</td>
                    <td class="fw-bold text-dark">
                        {{ $tier['months'] }} شهراً 
                        <span class="text-muted small">({{ $tier['years_label'] }})</span>
                    </td>
                    <td class="font-monospace fw-bold">{{ number_format($tier['principal'], 2) }}</td>
                    <td class="font-monospace">{{ $tier['interest_rate'] }}%</td>
                    <td class="font-monospace text-danger fw-bold">{{ number_format($tier['interest_amount'], 2) }}</td>
                    <td class="font-monospace fw-bold text-dark">{{ number_format($tier['total_amount'], 2) }}</td>
                    <td class="font-monospace fw-bold text-primary fs-6">{{ number_format($tier['monthly_installment'], 2) }}</td>
                    @if($activeLoan && $settlementPayoff > 0)
                    <td class="font-monospace fw-bold text-success fs-6">
                        {{ number_format($tier['net_disbursed'], 2) }}
                    </td>
                    @endif
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <!-- ملاحظات تنظيمية -->
    <div class="tafqeet-note">
        <i class="fas fa-info-circle me-1"></i>
        <strong>ملاحظة هامة:</strong> تُحسب الفائدة التكافلية بنسبة {{ $interestRate }}% سنوياً طبقاً للمادة (12) من اللائحة التنفيذية لقرار وزير الاقتصاد رقم 548 لسنة 1994 وتعديلاته. يتم استنزال القسط الشهري من الراتب اعتباراً من الشهر التالي لتاريخ صرف الشيك.
    </div>

    <!-- إقرار واختيار العضو المقترض -->
    <div class="member-ack-box avoid-break">
        <h6 class="fw-bold text-dark mb-1" style="font-size: 11.5px;">
            <i class="fas fa-file-signature text-primary me-1"></i> إقرار واختيار العضو المقترض:
        </h6>
        <p class="mb-1" style="line-height: 1.5; font-size: 10px;">
            أقر أنا العضو الموقع أدناه / <strong>{{ $member->name }}</strong> (رقم قومي: <span class="font-monospace fw-bold">{{ $member->national_id }}</span>)، بأنني قد اطلعت على جدول عروض ومدد السداد الموضحة بعاليه، وبناءً على كامل إرادتي ورغبتي اخترت الاقتراض بمبلغ قدره:
            (...................................................... ج.م)، على مدة تقسيط: (..................) شهراً، وبقسط شهري منتظم قدره: (................................... ج.م). وأفوض إدارة الصندوق وجهة عملي في استقطاع هذا القسط شهرياً من راتبي حتى تمام السداد.
        </p>
        <div class="row pt-1 text-center" style="font-size: 10.5px;">
            <div class="col-4">
                <strong>الاسم:</strong> {{ $member->name }}
            </div>
            <div class="col-4">
                <strong>التوقيع:</strong> ....................................................
            </div>
            <div class="col-4">
                <strong>التاريخ:</strong> ..... / ..... / 2026 م
            </div>
        </div>
    </div>

    <!-- التوقيعات الرسمية المعتمدة لقسم القروض -->
    <div class="avoid-break mt-1">
        @include('partials.print_signatures', ['department' => 'loans'])
    </div>

    <!-- التذييل الرسمي -->
    <div class="global-footer">
        <span>تم الإصدار بواسطة: {{ auth()->user()->name ?? 'مدير النظام' }}</span>
        <span>تاريخ وتوقيت الطباعة: {{ now()->format('Y/m/d - h:i A') }}</span>
        <span>صفحة 1 من 1</span>
    </div>

</div>

<!-- تأكيد أخير لحسم أي تداخل في الطباعة من التضمينات الفرعية -->
<style>
@media print {
    body .print-sheet .print-signatures-block {
        margin-top: 5px !important;
        padding-top: 3px !important;
    }
}
</style>

</body>
</html>
