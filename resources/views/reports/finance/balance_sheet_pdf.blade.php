@extends('reports.layouts.base', [
    'title'            => $report->title(),
    'subtitle'         => 'كما في تاريخ ' . $as_of_date,
    'periodText'       => 'المركز المالي كما في ' . $as_of_date,
    'reportCode'       => 'FIN-BAL-SHEET',
    'serialNo'         => $serialNo ?? null,
    'verificationCode' => $verificationCode ?? null,
    'verifyUrl'        => $verifyUrl ?? null,
    'issuedBy'         => $issuedBy ?? (auth()->user()?->name ?? 'مدير النظام'),
])

@section('content')

    @if(empty($is_balanced))
        <div style="background-color: #fee2e2; border: 1px solid #ef4444; color: #b91c1c; padding: 10px; margin-bottom: 12px; font-weight: bold;">
            تحذير تدقيق جنائي: الميزانية العمومية غير متزنة بفارق قدره {{ number_format(abs($difference), 2) }} ج.م.
        </div>
    @endif

    <x-report.table>
        <thead>
            <tr>
                <th style="width: 15%; text-align: center;">الكود</th>
                <th style="width: 55%; text-align: right;">البيــــــان</th>
                <th style="width: 30%; text-align: left;">الرصيد (ج.م)</th>
            </tr>
        </thead>
        <tbody>
            <!-- 1. الأصول -->
            <tr style="background-color: #f1f5f9; font-weight: bold;">
                <td colspan="3" style="padding: 6px 10px; color: #1e3a8a;">أولاً: الأصـــــــــــول</td>
            </tr>
            <tr style="font-weight: bold; color: #475569;">
                <td colspan="3" style="padding-right: 15px;">( أ ) الأصول المتداولة</td>
            </tr>
            @foreach($current_assets as $item)
                <tr>
                    <td style="text-align: center; font-family: monospace;">{{ $item['code'] }}</td>
                    <td style="text-align: right; padding-right: 25px;">{{ $item['name'] }}</td>
                    <td style="text-align: left; font-family: monospace; font-weight: bold;">{{ number_format($item['current'], 2) }}</td>
                </tr>
            @endforeach
            <tr style="font-weight: bold; background-color: #f8fafc;">
                <td style="text-align: center;">11</td>
                <td style="text-align: right; padding-right: 15px;">مجموع الأصول المتداولة</td>
                <td style="text-align: left; font-family: monospace;">{{ number_format($total_current_assets, 2) }}</td>
            </tr>

            <tr style="font-weight: bold; color: #475569;">
                <td colspan="3" style="padding-right: 15px;">( ب ) الأصول غير المتداولة والاستثمارات</td>
            </tr>
            @foreach($non_current_assets as $item)
                <tr>
                    <td style="text-align: center; font-family: monospace;">{{ $item['code'] }}</td>
                    <td style="text-align: right; padding-right: 25px;">{{ $item['name'] }}</td>
                    <td style="text-align: left; font-family: monospace; font-weight: bold;">{{ number_format($item['current'], 2) }}</td>
                </tr>
            @endforeach
            <tr style="font-weight: bold; background-color: #f8fafc;">
                <td style="text-align: center;">12</td>
                <td style="text-align: right; padding-right: 15px;">مجموع الأصول غير المتداولة</td>
                <td style="text-align: left; font-family: monospace;">{{ number_format($total_non_current_assets, 2) }}</td>
            </tr>

            <!-- إجمالي الأصول -->
            <tr style="font-weight: bold; font-size: 10.5pt; background-color: #f0fdf4;">
                <td style="text-align: center;">1</td>
                <td style="text-align: right;">إجمالي الأصــــــول</td>
                <td style="text-align: left; font-family: monospace; border-top: 2px solid #1e3a8a; border-bottom: 4px double #1e3a8a; color: #059669;">
                    {{ number_format($total_assets_current, 2) }}
                </td>
            </tr>

            <!-- فاصل -->
            <tr><td colspan="3" style="border: none; padding: 6px;"></td></tr>

            <!-- 2. الخصوم وحقوق الملكية -->
            <tr style="background-color: #f1f5f9; font-weight: bold;">
                <td colspan="3" style="padding: 6px 10px; color: #dc2626;">ثانياً: الخصوم وحقوق الملكية</td>
            </tr>
            <tr style="font-weight: bold; color: #475569;">
                <td colspan="3" style="padding-right: 15px;">( أ ) الخصوم المتداولة</td>
            </tr>
            @foreach($current_liabilities as $item)
                <tr>
                    <td style="text-align: center; font-family: monospace;">{{ $item['code'] }}</td>
                    <td style="text-align: right; padding-right: 25px;">{{ $item['name'] }}</td>
                    <td style="text-align: left; font-family: monospace;">{{ number_format($item['current'], 2) }}</td>
                </tr>
            @endforeach

            <tr style="font-weight: bold; color: #475569;">
                <td colspan="3" style="padding-right: 15px;">( ب ) الخصوم طويلة الأجل والالتزامات</td>
            </tr>
            @foreach($long_term_liabilities as $item)
                <tr>
                    <td style="text-align: center; font-family: monospace;">{{ $item['code'] }}</td>
                    <td style="text-align: right; padding-right: 25px;">{{ $item['name'] }}</td>
                    <td style="text-align: left; font-family: monospace;">{{ number_format($item['current'], 2) }}</td>
                </tr>
            @endforeach

            <tr style="font-weight: bold; color: #475569;">
                <td colspan="3" style="padding-right: 15px;">( ج ) حقوق الملكية والاحتياطيات</td>
            </tr>
            @foreach($equity_items as $item)
                <tr>
                    <td style="text-align: center; font-family: monospace;">{{ $item['code'] }}</td>
                    <td style="text-align: right; padding-right: 25px;">{{ $item['name'] }}</td>
                    <td style="text-align: left; font-family: monospace;">{{ number_format($item['current'], 2) }}</td>
                </tr>
            @endforeach
            <tr>
                <td style="text-align: center; font-family: monospace;">SURPLUS</td>
                <td style="text-align: right; padding-right: 25px;">فائض / عجز الفترة الجارية غير المقفل</td>
                <td style="text-align: left; font-family: monospace; font-weight: bold; color: {{ bccomp($period_surplus_current, '0', 2) >= 0 ? '#059669' : '#dc2626' }};">
                    {{ bccomp($period_surplus_current, '0', 2) < 0 ? '(' . number_format(abs($period_surplus_current), 2) . ')' : number_format($period_surplus_current, 2) }}
                </td>
            </tr>

            <!-- إجمالي الخصوم وحقوق الملكية -->
            <tr style="font-weight: bold; font-size: 10.5pt; background-color: #f0fdf4;">
                <td style="text-align: center;">2+3</td>
                <td style="text-align: right;">إجمالي الخصوم وحقوق الملكية</td>
                <td style="text-align: left; font-family: monospace; border-top: 2px solid #1e3a8a; border-bottom: 4px double #1e3a8a; color: #059669;">
                    {{ number_format($total_liab_equity_current, 2) }}
                </td>
            </tr>
        </tbody>
    </x-report.table>

@endsection
