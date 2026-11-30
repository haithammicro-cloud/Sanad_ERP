<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>ملف إغلاق الشهر المحاسبي - {{ $monthlyClosing->month }}/{{ $monthlyClosing->year }}</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/css/bootstrap.rtl.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
    <style>
        body { font-family: 'Tahoma', 'Segoe UI', sans-serif; background: #fff; color: #000; }
        .print-container { max-width: 1000px; margin: 25px auto; padding: 25px; }
        .table th { background-color: #f1f3f5 !important; font-weight: 700; }
        @media print {
            .no-print { display: none !important; }
            .print-container { margin: 0; width: 100%; max-width: 100%; padding: 0; }
            .table th { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body>

<div class="print-container">
    <div class="d-flex justify-content-between mb-3 no-print border-bottom pb-2">
        <button onclick="window.print()" class="btn btn-primary px-4 fw-bold">🖨️ طباعة ملف الإغلاق المعتمد</button>
        <button onclick="window.close()" class="btn btn-secondary">إغلاق</button>
    </div>

    <!-- الترويسة الرسمية -->
    <div class="text-center border-bottom pb-3 mb-4">
        <h4 class="fw-bold mb-1">صندوق التأمين الخاص للعاملين</h4>
        <h3 class="fw-bold text-primary mb-1">ملف إغلاق الشهر المحاسبي والدورة المستندية</h3>
        <p class="text-muted mb-0">
            تقرير الإغلاق المعتمد لشهر: <strong>{{ $monthlyClosing->month }} / {{ $monthlyClosing->year }}</strong> 
            (الفترة من {{ $monthlyClosing->starts_at->format('Y/m/d') }} إلى {{ $monthlyClosing->ends_at->format('Y/m/d') }})
        </p>
    </div>

    <!-- بيانات التوثيق -->
    <div class="row g-2 mb-4 bg-light p-3 rounded border">
        <div class="col-6">
            <div>حالة الإقفال: <strong class="text-success">مغلق ومعتمد نهائياً</strong></div>
            <div>تاريخ وساعة الإقفال: <strong>{{ $monthlyClosing->closed_at?->format('Y/m/d H:i') ?? '---' }}</strong></div>
        </div>
        <div class="col-6 text-end">
            <div>المسؤول عن الإقفال: <strong>{{ $monthlyClosing->closedByUser->name ?? 'مدير الحسابات' }}</strong></div>
            <div>كود الدورة المستندية: <strong class="font-monospace">MC-{{ $monthlyClosing->year }}-{{ str_pad($monthlyClosing->month, 2, '0', STR_PAD_LEFT) }}</strong></div>
        </div>
    </div>

    <!-- 1. ملخص العمليات المالية والمتحصلات/المنصرفات -->
    <h5 class="fw-bold border-bottom pb-2 mb-3 text-dark">
        <i class="fas fa-chart-pie text-primary me-2"></i>أولاً: الحركات المالية والمتحصلات والمنصرفات المنفذة خلال الشهر
    </h5>

    <table class="table table-bordered text-center align-middle mb-4">
        <thead class="table-light">
            <tr>
                <th style="width: 35%;">البند / الحركة المالية</th>
                <th style="width: 20%;">العدد / المعاملات</th>
                <th style="width: 25%;">القيمة الإجمالية (ج.م)</th>
                <th style="width: 20%;">طبيعة الحركة</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="text-start fw-bold ps-3">الاشتراكات الشهرية المحصلة من الأعضاء</td>
                <td>{{ number_format($data['subscriptions']['count'] ?? 0) }} عضو</td>
                <td class="fw-bold text-success font-monospace">+ {{ number_format($data['subscriptions']['total_amount'] ?? 0, 2) }}</td>
                <td><span class="badge bg-success">متحصلات (تدفق داخل)</span></td>
            </tr>
            <tr>
                <td class="text-start fw-bold ps-3">أقساط القروض المحصلة</td>
                <td>{{ number_format($data['installments_collected']['count'] ?? 0) }} قسط</td>
                <td class="fw-bold text-success font-monospace">+ {{ number_format($data['installments_collected']['total_amount'] ?? 0, 2) }}</td>
                <td><span class="badge bg-success">متحصلات (تدفق داخل)</span></td>
            </tr>
            <tr>
                <td class="text-start fw-bold ps-3">القروض المنصرفة للأعضاء</td>
                <td>{{ number_format($data['loans_disbursed']['count'] ?? 0) }} قرض</td>
                <td class="fw-bold text-danger font-monospace">- {{ number_format($data['loans_disbursed']['total_amount'] ?? 0, 2) }}</td>
                <td><span class="badge bg-danger">منصرفات (تدفق خارج)</span></td>
            </tr>
            <tr>
                <td class="text-start fw-bold ps-3">المزايا التأمينية المنصرفة لمستحقيها</td>
                <td>{{ number_format($data['benefits_paid']['count'] ?? 0) }} مطالبة</td>
                <td class="fw-bold text-danger font-monospace">- {{ number_format($data['benefits_paid']['total_amount'] ?? 0, 2) }}</td>
                <td><span class="badge bg-danger">منصرفات (تدفق خارج)</span></td>
            </tr>
        </tbody>
        <tfoot>
            <tr class="table-light fw-bold fs-6">
                <td colspan="2" class="text-end">صافي التدفق النقدي المحقق للشهر:</td>
                <td class="font-monospace {{ ($data['cash_flow']['net_flow'] ?? 0) >= 0 ? 'text-success' : 'text-danger' }}">
                    {{ number_format($data['cash_flow']['net_flow'] ?? 0, 2) }} ج.م
                </td>
                <td></td>
            </tr>
        </tfoot>
    </table>

    <!-- 2. ملخص التوجيه المحاسبي واليومية العامة -->
    <h5 class="fw-bold border-bottom pb-2 mb-3 text-dark">
        <i class="fas fa-book text-primary me-2"></i>ثانياً: مطابقة القيود المحاسبية لدفتر اليومية العامة
    </h5>

    <div class="row g-3 mb-4">
        <div class="col-4">
            <div class="p-3 border rounded text-center">
                <small class="text-muted d-block">عدد القيود المحاسبية المعتمدة</small>
                <strong class="fs-5">{{ $data['journal_entries']['count'] ?? 0 }} قيد</strong>
            </div>
        </div>
        <div class="col-4">
            <div class="p-3 border rounded text-center">
                <small class="text-muted d-block">إجمالي الجانب المدين</small>
                <strong class="fs-5 text-primary font-monospace">{{ number_format($data['journal_entries']['total_debit'] ?? 0, 2) }} ج.م</strong>
            </div>
        </div>
        <div class="col-4">
            <div class="p-3 border rounded text-center">
                <small class="text-muted d-block">إجمالي الجانب الدائن</small>
                <strong class="fs-5 text-primary font-monospace">{{ number_format($data['journal_entries']['total_credit'] ?? 0, 2) }} ج.م</strong>
            </div>
        </div>
    </div>

    @if($monthlyClosing->closing_notes)
    <div class="alert alert-secondary mb-4">
        <strong>ملاحظات وتوصيات الإغلاق:</strong> {{ $monthlyClosing->closing_notes }}
    </div>
    @endif

    <p class="small text-muted mb-4">
        * إقرار: تم إقفال هذا الشهر المحاسبي بموجب الدورة المستندية واللائحة المعتمدة، ولا يسمح النظام بإجراء أي تعديل رجعي على حركات هذا الشهر.
    </p>

    <!-- توقيعات الاعتماد الرسمية -->
    @include('partials.print_signatures', ['department' => 'financial_reports'])
</div>

</body>
</html>
