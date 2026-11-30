@extends('layouts.app')

@section('content')
<div class="container-fluid py-4" dir="rtl">
@include('reports.engine._chrome_top')

@php
    $stats = $report->getTypeBreakdown($filters);
@endphp

<!-- بطاقات المؤشرات الإحصائية -->
<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="card border-0 shadow-sm p-3 bg-white h-100 border-start border-primary border-4">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-secondary small fw-bold mb-1">إجمالي الحالات المصروفة</div>
                    <div class="h3 fw-bold text-primary mb-0 font-monospace">{{ number_format($stats['grand_count']) }}</div>
                </div>
                <div class="p-3 bg-primary-subtle text-primary rounded-circle">
                    <i class="fas fa-users-cog fa-lg"></i>
                </div>
            </div>
            <div class="small text-muted mt-2">مطالبة تأمينية تم صرفها وتسويتها خلال الفترة</div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card border-0 shadow-sm p-3 bg-white h-100 border-start border-success border-4">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-secondary small fw-bold mb-1">إجمالي المبالغ المنصرفة</div>
                    <div class="h3 fw-bold text-success mb-0 font-monospace">{{ number_format($stats['grand_total'], 2) }} <span class="fs-6">ج.م</span></div>
                </div>
                <div class="p-3 bg-success-subtle text-success rounded-circle">
                    <i class="fas fa-hand-holding-heart fa-lg"></i>
                </div>
            </div>
            <div class="small text-muted mt-2">إجمالي التعويضات والمكافآت المصروفة</div>
        </div>
    </div>
</div>

<!-- جدول التوزيع حسب نوع الميزة التأمينية -->
@if(count($stats['types']) > 0)
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-3 border-bottom d-flex align-items-center justify-content-between">
        <span class="fw-bold text-dark"><i class="fas fa-chart-pie text-primary me-2"></i> ملخص المبالغ المنصرفة حسب نوع الميزة التأمينية</span>
        <span class="badge bg-secondary-subtle text-secondary px-2 py-1">الأنواع: {{ count($stats['types']) }}</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 text-center">
            <thead class="table-light small text-secondary">
                <tr>
                    <th class="text-start pe-3">نوع الميزة التأمينية</th>
                    <th>عدد الحالات</th>
                    <th class="text-end">إجمالي المنصرف (ج.م)</th>
                    <th style="width: 200px;">النسبة من الإجمالي</th>
                </tr>
            </thead>
            <tbody>
                @foreach($stats['types'] as $t)
                    @php
                        $percentage = $stats['grand_total'] > 0
                            ? round(($t['total_amount'] / $stats['grand_total']) * 100, 1)
                            : 0;
                    @endphp
                    <tr>
                        <td class="text-start pe-3 fw-bold text-dark">{{ $t['name'] }}</td>
                        <td class="font-monospace fw-bold">{{ number_format($t['count']) }}</td>
                        <td class="text-end font-monospace fw-bold text-success">{{ number_format($t['total_amount'], 2) }}</td>
                        <td>
                            <div class="d-flex align-items-center gap-2 justify-content-end">
                                <span class="small font-monospace text-muted">{{ $percentage }}%</span>
                                <div class="progress flex-grow-1" style="height: 6px;">
                                    <div class="progress-bar bg-success" role="progressbar" style="width: {{ $percentage }}%"></div>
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

<!-- جدول السجلات التفصيلي -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3 border-bottom">
        <span class="fw-bold text-dark"><i class="fas fa-list text-primary me-2"></i> سجل المطالبات والمزايا المنصرفة بالتفصيل</span>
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
                                @if(in_array($col->type, ['badge', 'status'], true) && is_array($row[$col->key] ?? null))
                                    <span class="badge bg-{{ $row[$col->key]['class'] ?? 'secondary' }}-subtle text-{{ $row[$col->key]['class'] ?? 'secondary' }} border border-{{ $row[$col->key]['class'] ?? 'secondary' }}-subtle px-2 py-1">
                                        {{ $row[$col->key]['text'] ?? '---' }}
                                    </span>
                                @elseif($col->type === 'money')
                                    {{ number_format((float)($row[$col->key] ?? 0), 2) }}
                                @else
                                    {{ is_array($row[$col->key] ?? null) ? ($row[$col->key]['text'] ?? '---') : ($row[$col->key] ?? '---') }}
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ count($columns) }}" class="text-center py-4 text-muted">
                            <i class="fas fa-inbox fa-2x mb-2 d-block"></i>
                            لا توجد مزايا منصرفة مطابقة للفترة المحددة
                        </td>
                    </tr>
                @endforelse
            </tbody>
            @if(!empty($totals))
            <tfoot class="table-light fw-bold">
                <tr>
                    <td colspan="6" class="text-start pe-3">إجمالي المبالغ المنصرفة:</td>
                    <td class="text-end font-monospace text-success fs-6">{{ number_format($totals['calculated_amount'] ?? 0, 2) }}</td>
                </tr>
            </tfoot>
            @endif
        </table>
    </div>
</div>

</div>
@endsection
