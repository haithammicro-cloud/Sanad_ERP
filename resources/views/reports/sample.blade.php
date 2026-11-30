@extends('reports.layouts.base', [
    'title' => 'تقرير فحص الأساس — نموذج الكشف التجميعي المالي التجريبي',
    'subtitle' => 'فحص جودة واتصال الخطوط العربية (Cairo & Amiri) وتكرار الترويسات عبر الصفحات',
    'periodText' => 'السنة المالية 2025 / 2026',
    'reportCode' => 'RPT-TEST-01',
    'referenceNumber' => 'SANAD-TEST-' . date('Ymd-His'),
])

@section('content')

    <!-- كروت الملخص المالي -->
    <x-report.summary-cards :cards="[
        [
            'title' => 'إجمالي عدد العمليات',
            'value' => \App\Support\Reports\Format::number(count($rows)),
            'hint'  => '150 صف اختباري عبر عدة صفحات',
            'color' => $brand->primary,
        ],
        [
            'title' => 'إجمالي الاستحقاقات المقيدة',
            'value' => \App\Support\Reports\Format::money($totalCredit, false, true),
            'hint'  => 'حسابات المزايا والاستحقاق',
            'color' => $brand->ok,
        ],
        [
            'title' => 'إجمالي الاستقطاعات والسلف',
            'value' => \App\Support\Reports\Format::money($totalDebit, true, true),
            'hint'  => 'أقساط قروض وسلف أعضاء',
            'color' => $brand->danger,
        ],
        [
            'title' => 'صافي السيولة النقدية',
            'value' => \App\Support\Reports\Format::money($totalNet, false, true),
            'hint'  => 'صافي الشيكات الصادرة',
            'color' => $brand->secondary,
        ],
    ]" />

    <!-- قسم تفاصيل العمليات -->
    <x-report.section title="سجل العمليات التفصيلي للتحقق من الاتجاه RTL وتكرار الترويسة" badge="150 حركة" />

    <x-report.table>
        <thead>
            <tr>
                <th style="width: 5%;">م</th>
                <th style="width: 8%;">رقم العضو</th>
                <th style="width: 22%;">اسم العضو والصفة الوظيفية</th>
                <th style="width: 15%;">الجهة التابع لها</th>
                <th style="width: 14%;">رقم السند المالي</th>
                <th style="width: 12%;">الاستحقاق (EGP)</th>
                <th style="width: 12%;">الاستقطاع (EGP)</th>
                <th style="width: 12%;">الصافي (EGP)</th>
            </tr>
        </thead>
        <tbody>
            @foreach($rows as $row)
                <tr>
                    <td class="font-num">{{ \App\Support\Reports\Format::number($row['id']) }}</td>
                    <td class="font-num"><strong>#{{ $row['member_code'] }}</strong></td>
                    <td>
                        <div><strong>{{ $row['name'] }}</strong></div>
                        <div style="font-size: 7.5pt; color: {{ $brand->muted }};">{{ $row['job_title'] }} — Ref: {{ $row['english_code'] }}</div>
                    </td>
                    <td class="text-right">{{ $row['entity'] }}</td>
                    <td class="font-num" style="font-size: 7.5pt;">{{ $row['voucher_no'] }}</td>
                    <td class="font-money" style="color: {{ $brand->ok }};">
                        {{ \App\Support\Reports\Format::money($row['credit']) }}
                    </td>
                    <td class="font-money" style="color: {{ $brand->danger }};">
                        {{ \App\Support\Reports\Format::money($row['debit'], true) }}
                    </td>
                    <td class="font-money" style="color: {{ $row['net'] >= 0 ? $brand->text : $brand->danger }};">
                        {{ \App\Support\Reports\Format::money($row['net'], true) }}
                    </td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <x-report.totals-row>
                <td colspan="5" class="text-center" style="font-size: 9pt;">
                    <strong>الإجمالي العام المعتمد (عدد الحركات: {{ \App\Support\Reports\Format::number(count($rows)) }})</strong>
                </td>
                <td class="font-money" style="color: {{ $brand->ok }};">
                    {{ \App\Support\Reports\Format::money($totalCredit) }}
                </td>
                <td class="font-money" style="color: {{ $brand->danger }};">
                    {{ \App\Support\Reports\Format::money($totalDebit, true) }}
                </td>
                <td class="font-money" style="color: {{ $brand->secondary }};">
                    {{ \App\Support\Reports\Format::money($totalNet, true) }}
                </td>
            </x-report.totals-row>
        </tfoot>
    </x-report.table>

    <!-- فقرة فحص النصوص الطويلة المختلطة -->
    <div style="margin-top: 14px; padding: 8px 10px; background-color: #F8FAFC; border: 1px solid {{ $brand->border }}; font-size: 8pt; line-height: 1.5; page-break-inside: avoid;">
        <strong style="color: {{ $brand->primary }};">إقرار وتعهد المطابقة المحاسبية:</strong>
        نقر بصحة العمليات الواردة أعلاه والبالغ عددها {{ \App\Support\Reports\Format::number(count($rows)) }} حركة مالية مسجلة دفترياً، بإجمالي صافي منصرف مقداره {{ \App\Support\Reports\Format::money($totalNet, false, true) }} وفقاً لقرار وزير الاقتصاد رقم 548 لسنة 1994 المنظم لصندوق التأمين الخاص. تم تسوية الفروق وفق المعايير المصرية (Egyptian Accounting Standards - EAS 2026) والضوابط الصادرة عن FRA ومرجع الحسابات Ledger Ref #GL-2026-V1.
    </div>

@endsection
