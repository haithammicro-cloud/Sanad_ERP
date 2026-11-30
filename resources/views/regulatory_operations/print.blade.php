<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @php
        $titles = [
            'monthly_checklist' => 'تقرير متابعة الإجراءات الرقابية الشهرية',
            'arrears_all' => 'تقرير رقابي شامل لتحصيل المتأخرات (اشتراكات - قروض - إجازات)',
            'arrears_subscriptions' => 'كشف متأخرات الاشتراكات الواجب تحصيلها',
            'arrears_loans' => 'كشف متأخرات أقساط القروض الواجب تحصيلها',
            'arrears_leaves' => 'كشف مستحقات الإجازات بدون مرتب الواجب تحصيلها',
            'refunds_all' => 'تقرير رقابي شامل لرد التحصيل عن طريق الخطأ',
            'refunds_subscriptions' => 'تقرير رد تحصيل الاشتراكات بالخطأ',
            'refunds_loans' => 'تقرير رد تحصيل أقساط القروض بالخطأ',
            'refunds_leaves' => 'تقرير رد تحصيل الإجازات بدون مرتب بالخطأ',
        ];
        $docTitle = ($titles[$reportType] ?? 'تقرير رقابي مالي') . ' - ' . str_pad($month, 2, '0', STR_PAD_LEFT) . '-' . $year;
    @endphp
    <title>{{ $docTitle }}</title>
    <meta name="print-title" content="{{ $docTitle }}">
    <link rel="stylesheet" href="{{ asset('fonts/fonts.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/css/bootstrap.rtl.min.css') }}">
    <style>
        @page { size: A4 portrait; margin: 8mm 10mm; }
        body { font-family: 'Cairo', 'Tajawal', Tahoma, sans-serif; background: #f8fafc; color: #000; font-size: 10pt; }
        .sheet { max-width: 210mm; margin: 10px auto; background: #fff; padding: 14px 18px; border: 1px solid #cbd5e1; }
        .rep-table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        .rep-table th, .rep-table td { border: 1px solid #000 !important; padding: 4px 6px !important; font-size: 8.8pt; vertical-align: middle; }
        .rep-table thead th { background: #e2e8f0 !important; font-weight: 800; text-align: center; }
        @media print {
            body { background: #fff !important; margin: 0; padding: 0; }
            .no-print { display: none !important; }
            .sheet { margin: 0; padding: 0; border: none; max-width: 100%; width: 100%; }
            .rep-table thead th { background: #e2e8f0 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            tr, .print-signatures-block { page-break-inside: avoid !important; break-inside: avoid !important; }
        }
    </style>
</head>
<body>

<div class="container py-2 text-center no-print">
    <button onclick="window.print()" class="btn btn-dark fw-bold px-4">طباعة التقرير (A4)</button>
    <button onclick="window.close()" class="btn btn-outline-secondary fw-bold px-3">إغلاق</button>
</div>

<div class="sheet">
    <div class="d-flex justify-content-between align-items-center border-bottom border-dark border-2 pb-2 mb-3">
        <div>
            <div class="fw-bold" style="font-size: 12pt;">{{ fund_name() }}</div>
            <div class="small text-muted">{{ fund_decree() }} — الإدارة المالية والرقابة الداخلية</div>
        </div>
        <div class="text-end small">
            <div>الفترة: <strong class="font-monospace">{{ str_pad($month, 2, '0', STR_PAD_LEFT) }} / {{ $year }}</strong></div>
            <div>تاريخ التسليم المحدد: <strong class="font-monospace">{{ $dueDate->format('Y-m-d') }}</strong></div>
            @if($selectedEntity)
                <div>الجهة: <strong>{{ $selectedEntity->name }}</strong></div>
            @endif
        </div>
    </div>

    <h5 class="text-center fw-bold text-decoration-underline mb-3">{{ $titles[$reportType] ?? 'تقرير رقابي مالي' }}</h5>

    @if($reportType === 'monthly_checklist')
        <table class="rep-table text-center">
            <thead>
                <tr><th>م</th><th>الإجراء الرقابي</th><th>الجهة المختصة</th><th>الموعد النهائي</th><th>الحالة</th><th>رقم الصادر</th></tr>
            </thead>
            <tbody>
                @foreach($tasks as $i => $t)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td class="text-start fw-bold">{{ $t->title }}</td>
                    <td>{{ $t->target_entity ?: '-' }}</td>
                    <td class="font-monospace">{{ $t->due_date?->format('Y-m-d') }}</td>
                    <td class="fw-bold">{{ $t->status_label }}</td>
                    <td class="font-monospace">{{ $t->delivery_reference ?: '-' }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    @elseif(str_starts_with($reportType, 'arrears_'))
        @if(!empty($arrearsData['entity_breakdown']) && $reportType === 'arrears_all')
            <h6 class="fw-bold mb-2">ملخص المتأخرات حسب الجهات:</h6>
            <table class="rep-table text-center">
                <thead><tr><th>الجهة</th><th>اشتراكات</th><th>قروض</th><th>إجازات</th><th>الإجمالي</th></tr></thead>
                <tbody>
                    @foreach($arrearsData['entity_breakdown'] as $eb)
                    <tr>
                        <td class="text-start fw-bold">{{ $eb['entity_name'] }}</td>
                        <td class="font-monospace">{{ number_format($eb['subscriptions'], 2) }}</td>
                        <td class="font-monospace">{{ number_format($eb['loans'], 2) }}</td>
                        <td class="font-monospace">{{ number_format($eb['leaves'], 2) }}</td>
                        <td class="font-monospace fw-bold">{{ number_format($eb['total'], 2) }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        @if($arrearsData['subscriptions']->isNotEmpty() && in_array($reportType, ['arrears_all', 'arrears_subscriptions'], true))
            <h6 class="fw-bold mb-1">أ. متأخرات الاشتراكات ({{ number_format($arrearsData['totals']['subscriptions_amount'], 2) }} ج.م):</h6>
            <table class="rep-table text-center">
                <thead><tr><th>م</th><th>العضو</th><th>الجهة</th><th>الشهر/السنة</th><th>البند</th><th>المبلغ</th></tr></thead>
                <tbody>
                    @foreach($arrearsData['subscriptions'] as $idx => $s)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td class="text-start fw-bold">{{ $s->member?->name ?? '-' }}</td>
                        <td>{{ $s->member?->entity?->name ?? '-' }}</td>
                        <td class="font-monospace">{{ $s->month }}/{{ $s->year }}</td>
                        <td>{{ $s->subscriptionDetail?->name ?? '-' }}</td>
                        <td class="font-monospace fw-bold">{{ number_format($s->subscription_amount, 2) }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        @if($arrearsData['loans']->isNotEmpty() && in_array($reportType, ['arrears_all', 'arrears_loans'], true))
            <h6 class="fw-bold mb-1">ب. متأخرات أقساط القروض ({{ number_format($arrearsData['totals']['loans_amount'], 2) }} ج.م):</h6>
            <table class="rep-table text-center">
                <thead><tr><th>م</th><th>العضو</th><th>الجهة</th><th>القرض / القسط</th><th>الاستحقاق</th><th>المبلغ</th></tr></thead>
                <tbody>
                    @foreach($arrearsData['loans'] as $idx => $inst)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td class="text-start fw-bold">{{ $inst->member?->name ?? '-' }}</td>
                        <td>{{ $inst->member?->entity?->name ?? '-' }}</td>
                        <td class="font-monospace">#{{ $inst->loan_id }} / {{ $inst->installment_number }}</td>
                        <td class="font-monospace">{{ $inst->due_date?->format('Y-m-d') }}</td>
                        <td class="font-monospace fw-bold">{{ number_format((float)$inst->principal_amount + (float)$inst->interest_amount + (float)$inst->delay_penalty, 2) }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        @if($arrearsData['leaves']->isNotEmpty() && in_array($reportType, ['arrears_all', 'arrears_leaves'], true))
            <h6 class="fw-bold mb-1">ج. مستحقات الإجازات بدون مرتب ({{ number_format($arrearsData['totals']['leaves_amount'], 2) }} ج.م):</h6>
            <table class="rep-table text-center">
                <thead><tr><th>م</th><th>العضو</th><th>الجهة</th><th>الفترة</th><th>المتبقي للتحصيل</th></tr></thead>
                <tbody>
                    @foreach($arrearsData['leaves'] as $idx => $lv)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td class="text-start fw-bold">{{ $lv->member?->name ?? '-' }}</td>
                        <td>{{ $lv->member?->entity?->name ?? '-' }}</td>
                        <td class="font-monospace">{{ $lv->start_date?->format('Y-m-d') }} : {{ $lv->end_date?->format('Y-m-d') }}</td>
                        <td class="font-monospace fw-bold">{{ number_format($lv->remaining_amount, 2) }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    @else
        @foreach(['subscriptions' => 'أ. ردود الاشتراكات بالخطأ', 'loans' => 'ب. ردود أقساط القروض بالخطأ', 'leaves' => 'ج. ردود الإجازات بدون مرتب بالخطأ'] as $k => $lbl)
            @if(in_array($reportType, ['refunds_all', 'refunds_' . $k], true))
                <h6 class="fw-bold mb-1">{{ $lbl }} ({{ number_format($refundsData[$k]->sum('amount'), 2) }} ج.م):</h6>
                <table class="rep-table text-center">
                    <thead><tr><th>رقم السند</th><th>التاريخ</th><th>العضو / المستفيد</th><th>الجهة</th><th>المبلغ</th><th>البيان</th></tr></thead>
                    <tbody>
                        @forelse($refundsData[$k] as $r)
                        <tr>
                            <td class="font-monospace">{{ $r['voucher_number'] }}</td>
                            <td class="font-monospace">{{ $r['date'] }}</td>
                            <td class="text-start fw-bold">{{ $r['member_name'] }}</td>
                            <td>{{ $r['entity_name'] }}</td>
                            <td class="font-monospace fw-bold">{{ number_format($r['amount'], 2) }}</td>
                            <td class="text-start">{{ $r['notes'] }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="6" class="text-muted">لا توجد حركات رد تحصيل بالخطأ مسجلة.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            @endif
        @endforeach
    @endif

    @include('partials.print_signatures', ['department' => \App\Models\ReportSignature::DEPARTMENT_FINANCIAL_REPORTS])
</div>

</body>
</html>
