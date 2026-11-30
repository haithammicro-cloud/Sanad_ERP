@extends('layouts.app')

@section('content')
<div class="container-fluid py-4" dir="rtl">
@include('reports.engine._chrome_top')

@php
    $stats = $report->getMonthlyBreakdown($filters);
@endphp

<!-- بطاقات المؤشرات الإحصائية -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card border-0 shadow-sm p-3 bg-white h-100 border-start border-primary border-4">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-secondary small fw-bold mb-1">إجمالي القروض الممنوحة</div>
                    <div class="h3 fw-bold text-primary mb-0 font-monospace">{{ number_format($stats['grand_count']) }}</div>
                </div>
                <div class="p-3 bg-primary-subtle text-primary rounded-circle">
                    <i class="fas fa-hand-holding-usd fa-lg"></i>
                </div>
            </div>
            <div class="small text-muted mt-2">سلفة منصرفة خلال الفترة</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm p-3 bg-white h-100 border-start border-success border-4">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-secondary small fw-bold mb-1">إجمالي المبالغ المنصرفة</div>
                    <div class="h3 fw-bold text-success mb-0 font-monospace">{{ number_format($stats['grand_total'], 2) }} <span class="fs-6">ج.م</span></div>
                </div>
                <div class="p-3 bg-success-subtle text-success rounded-circle">
                    <i class="fas fa-money-bill-wave fa-lg"></i>
                </div>
            </div>
            <div class="small text-muted mt-2">سيولة نقدية مسحوبة للسلف</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm p-3 bg-white h-100 border-start border-info border-4">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-secondary small fw-bold mb-1">متوسط قيمة السلفة</div>
                    <div class="h3 fw-bold text-info mb-0 font-monospace">{{ number_format($stats['average_loan'], 2) }} <span class="fs-6">ج.م</span></div>
                </div>
                <div class="p-3 bg-info-subtle text-info rounded-circle">
                    <i class="fas fa-chart-line fa-lg"></i>
                </div>
            </div>
            <div class="small text-muted mt-2">متوسط الاستفادة لكل عضو</div>
        </div>
    </div>
</div>

<!-- جدول التوزيع الشهري للقروض الممنوحة -->
@if(count($stats['months']) > 0)
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-3 border-bottom d-flex align-items-center justify-content-between">
        <span class="fw-bold text-dark"><i class="fas fa-calendar-alt text-primary me-2"></i> ملخص التوزيع الشهري للسلف الممنوحة</span>
        <span class="badge bg-secondary-subtle text-secondary px-2 py-1">عدد الشهور: {{ count($stats['months']) }}</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 text-center">
            <thead class="table-light small text-secondary">
                <tr>
                    <th class="text-start pe-3">الشهر / الفترة</th>
                    <th>عدد السلف</th>
                    <th class="text-end">إجمالي المبلغ (ج.م)</th>
                    <th style="width: 200px;">النسبة من الإجمالي</th>
                </tr>
            </thead>
            <tbody>
                @foreach($stats['months'] as $m)
                    @php
                        $percentage = $stats['grand_total'] > 0
                            ? round(($m['total_amount'] / $stats['grand_total']) * 100, 1)
                            : 0;
                    @endphp
                    <tr>
                        <td class="text-start pe-3 fw-bold font-monospace">{{ $m['period'] }}</td>
                        <td class="font-monospace fw-bold">{{ number_format($m['count']) }}</td>
                        <td class="text-end font-monospace fw-bold text-dark">{{ number_format($m['total_amount'], 2) }}</td>
                        <td>
                            <div class="d-flex align-items-center gap-2 justify-content-end">
                                <span class="small font-monospace text-muted">{{ $percentage }}%</span>
                                <div class="progress flex-grow-1" style="height: 6px;">
                                    <div class="progress-bar bg-primary" role="progressbar" style="width: {{ $percentage }}%"></div>
                                </div>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif

<!-- جدول التفاصيل الشامل لكافة السجلات -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3 border-bottom">
        <span class="fw-bold text-dark"><i class="fas fa-list-alt text-primary me-2"></i> سجل السلف والقروض الفردية التفصيلي</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light small text-secondary">
                <tr>
                    @foreach($columns as $col)
                        <th style="width: {{ $col->getWidth() }};" class="{{ $col->type === 'money' ? 'text-end' : '' }}">{{ $col->label }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $row)
                    <tr>
                        @foreach($columns as $col)
                            <td class="{{ $col->type === 'money' ? 'text-end font-monospace' : '' }}">
                                @if($col->type === 'money')
                                    {{ number_format($row[$col->key] ?? 0, 2) }}
                                @else
                                    {{ $row[$col->key] ?? '---' }}
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ count($columns) }}" class="text-center py-4 text-muted">
                            <i class="fas fa-inbox fa-2x mb-2 d-block"></i>
                            لا توجد قروض ممنوحة مطابقة للفترة المحددة
                        </td>
                    </tr>
                @endforelse
            </tbody>
            @if(!empty($totals))
            <tfoot class="table-light fw-bold">
                <tr>
                    <td colspan="7" class="text-start pe-3">الإجمالي العام للمنصرف:</td>
                    <td class="text-end font-monospace text-primary fs-6">{{ number_format($totals['amount'] ?? 0, 2) }}</td>
                </tr>
            </tfoot>
            @endif
        </table>
    </div>
</div>

</div>
@endsection
