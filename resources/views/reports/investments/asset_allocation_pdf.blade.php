@extends('reports.layouts.base', [
    'title'            => $report->title(),
    'subtitle'         => 'كما في تاريخ ' . $as_of_date,
    'periodText'       => 'المحفظة الاستثمارية كما في ' . $as_of_date,
    'reportCode'       => 'INV-ALLOC',
    'serialNo'         => $serialNo ?? null,
    'verificationCode' => $verificationCode ?? null,
    'verifyUrl'        => $verifyUrl ?? null,
    'issuedBy'         => $issuedBy ?? (auth()->user()?->name ?? 'مدير النظام'),
])

@section('content')

    <x-report.table>
        <thead>
            <tr>
                <th style="width: 35%; text-align: right;">فئة الأصل الاستثماري</th>
                <th style="width: 15%; text-align: center;">عدد الأوعية</th>
                <th style="width: 25%; text-align: left;">التكلفة الاسمية (ج.م)</th>
                <th style="width: 25%; text-align: left;">القيمة الحالية الدفترية (ج.م)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $item)
                <tr>
                    <td style="text-align: right; font-weight: bold;">{{ $item->type_name }}</td>
                    <td style="text-align: center; font-family: monospace;">{{ $item->count }}</td>
                    <td style="text-align: left; font-family: monospace;">{{ number_format($item->total_capital, 2) }}</td>
                    <td style="text-align: left; font-family: monospace; font-weight: bold; color: #059669;">{{ number_format($item->total_value, 2) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" style="text-align: center; color: #64748b;">لا توجد استثمارات مسجلة</td>
                </tr>
            @endforelse
        </tbody>
        @if(!empty($rows))
            <tfoot>
                <x-report.totals-row>
                    <td style="text-align: right;"><strong>إجمالي المحفظة الاستثمارية</strong></td>
                    <td style="text-align: center; font-family: monospace;"><strong>{{ $total_count }}</strong></td>
                    <td style="text-align: left; font-family: monospace;"><strong>{{ number_format($total_portfolio_capital, 2) }}</strong></td>
                    <td style="text-align: left; font-family: monospace; color: #059669;"><strong>{{ number_format($total_portfolio_value, 2) }}</strong></td>
                </x-report.totals-row>
            </tfoot>
        @endif
    </x-report.table>

@endsection
