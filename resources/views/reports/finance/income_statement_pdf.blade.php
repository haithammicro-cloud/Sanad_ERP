@extends('reports.layouts.base', [
    'title'            => $report->title(),
    'subtitle'         => 'عن الفترة المالية من ' . $date_from . ' إلى ' . $date_to,
    'periodText'       => 'الفترة من ' . $date_from . ' إلى ' . $date_to,
    'reportCode'       => 'FIN-INC-STMT',
    'serialNo'         => $serialNo ?? null,
    'verificationCode' => $verificationCode ?? null,
    'verifyUrl'        => $verifyUrl ?? null,
    'issuedBy'         => $issuedBy ?? (auth()->user()?->name ?? 'مدير النظام'),
])

@section('content')

    <x-report.table>
        <thead>
            <tr>
                <th style="width: 15%; text-align: center;">الكود</th>
                <th style="width: 55%; text-align: right;">البيــــــان</th>
                <th style="width: 30%; text-align: left;">المبلغ (ج.م)</th>
            </tr>
        </thead>
        <tbody>
            <!-- 1. الإيرادات -->
            <tr style="background-color: #f1f5f9; font-weight: bold;">
                <td colspan="3" style="padding: 6px 10px; color: #1e3a8a;">
                    أولاً: الإيرادات التأمينية والاستثمارية
                </td>
            </tr>
            @forelse($revenues as $rev)
                <tr>
                    <td style="text-align: center; font-family: monospace;">{{ $rev['code'] }}</td>
                    <td style="text-align: right; padding-right: 20px;">{{ $rev['name'] }}</td>
                    <td style="text-align: left; font-family: monospace; font-weight: bold;">
                        {{ number_format($rev['current'], 2) }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="3" style="text-align: center; color: #64748b;">لا توجد إيرادات مسجلة خلال الفترة</td>
                </tr>
            @endforelse
            <tr style="font-weight: bold; background-color: #f8fafc;">
                <td style="text-align: center;">4</td>
                <td style="text-align: right;">إجمالي الإيرادات</td>
                <td style="text-align: left; font-family: monospace; border-top: 1px solid #1e3a8a; border-bottom: 3px double #1e3a8a; color: #059669;">
                    {{ number_format($total_revenues_current, 2) }}
                </td>
            </tr>

            <!-- سطر فاصل -->
            <tr><td colspan="3" style="border: none; padding: 4px;"></td></tr>

            <!-- 2. المصروفات -->
            <tr style="background-color: #f1f5f9; font-weight: bold;">
                <td colspan="3" style="padding: 6px 10px; color: #dc2626;">
                    ثانياً: المصروفات التأمينية والإدارية
                </td>
            </tr>
            @forelse($expenses as $exp)
                <tr>
                    <td style="text-align: center; font-family: monospace;">{{ $exp['code'] }}</td>
                    <td style="text-align: right; padding-right: 20px;">{{ $exp['name'] }}</td>
                    <td style="text-align: left; font-family: monospace; font-weight: bold;">
                        {{ number_format($exp['current'], 2) }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="3" style="text-align: center; color: #64748b;">لا توجد مصروفات مسجلة خلال الفترة</td>
                </tr>
            @endforelse
            <tr style="font-weight: bold; background-color: #f8fafc;">
                <td style="text-align: center;">5</td>
                <td style="text-align: right;">إجمالي المصروفات</td>
                <td style="text-align: left; font-family: monospace; border-top: 1px solid #dc2626; border-bottom: 3px double #dc2626; color: #dc2626;">
                    {{ number_format($total_expenses_current, 2) }}
                </td>
            </tr>

            <!-- سطر فاصل -->
            <tr><td colspan="3" style="border: none; padding: 6px;"></td></tr>

            <!-- 3. صافي الفائض أو العجز -->
            <tr style="font-weight: bold; font-size: 11pt; background-color: #f0fdf4;">
                <td style="text-align: center;">#</td>
                <td style="text-align: right;">
                    {{ bccomp($net_surplus_current, '0', 2) >= 0 ? 'صافي فائض الفترة (مرحل للاحتياطي العام)' : 'صافي عجز الفترة (يُغطى من الاحتياطي)' }}
                </td>
                <td style="text-align: left; font-family: monospace; border-top: 2px solid #1e3a8a; border-bottom: 4px double #1e3a8a; color: {{ bccomp($net_surplus_current, '0', 2) >= 0 ? '#059669' : '#dc2626' }};">
                    {{ bccomp($net_surplus_current, '0', 2) < 0 ? '(' . number_format(abs($net_surplus_current), 2) . ')' : number_format($net_surplus_current, 2) }}
                </td>
            </tr>
        </tbody>
    </x-report.table>

@endsection
