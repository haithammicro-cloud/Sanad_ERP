@extends('reports.layouts.base', [
    'title'            => $report->title(),
    'subtitle'         => $report->description(),
    'periodText'       => $periodText ?? null,
    'reportCode'       => strtoupper(str_replace('.', '-', $report::key())),
    'serialNo'         => $serialNo ?? null,
    'verificationCode' => $verificationCode ?? null,
    'verifyUrl'        => $verifyUrl ?? null,
    'issuedBy'         => $issuedBy ?? (auth()->user()?->name ?? 'مدير النظام'),
])

@section('content')

    <x-report.table>
        <thead>
            <tr>
                @foreach($report->columns() as $col)
                    <th style="{{ $col->getWidth() ? 'width: ' . $col->getWidth() . ';' : '' }}">
                        {{ $col->label }}
                    </th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $row)
                <tr>
                    @foreach($report->columns() as $col)
                        <td class="text-{{ $col->getAlign() }} {{ $col->type === 'money' ? 'font-money' : '' }} {{ $col->type === 'int' ? 'font-num' : '' }}">
                            {{ $col->formatValue($col->getValue($row), $row) }}
                        </td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($report->columns()) }}" class="text-center text-muted" style="padding: 18px;">
                        لا توجد بيانات مطابقة لمعايير البحث والفلاتر المحددة.
                    </td>
                </tr>
            @endforelse
        </tbody>
        @if(!empty($totals))
            <tfoot>
                <x-report.totals-row>
                    @foreach($report->columns() as $index => $col)
                        <td class="text-{{ $col->getAlign() }} {{ $col->type === 'money' ? 'font-money' : '' }} {{ $col->type === 'int' ? 'font-num' : '' }}">
                            @if(isset($totals[$col->key]))
                                <strong>{{ $totals[$col->key] }}</strong>
                            @elseif($index === 0)
                                <strong>الإجمالي</strong>
                            @else
                                -
                            @endif
                        </td>
                    @endforeach
                </x-report.totals-row>
            </tfoot>
        @endif
    </x-report.table>

@endsection
