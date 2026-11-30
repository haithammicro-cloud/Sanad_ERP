@extends('layouts.app')

@section('content')
<div class="container-fluid py-4" dir="rtl">
@include('reports.engine._chrome_top')

<!-- جدول كشف الصرف المعتمد -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-3 border-bottom d-flex align-items-center justify-content-between">
        <span class="fw-bold text-dark"><i class="fas fa-file-invoice-dollar text-primary me-2"></i> بيان المستفيدين والمبالغ المعتمدة للصرف</span>
        <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1">مستند صرف رسمي</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover table-striped align-middle mb-0">
            <thead class="table-light small text-secondary">
                <tr>
                    @foreach($columns as $col)
                        <th style="width: {{ $col->getWidth() }};" class="{{ $col->type === 'money' ? 'text-end' : ($col->type === 'integer' ? 'text-center' : '') }}">{{ $col->label }}</th>
                    @endforeach
                    <th style="width: 120px;" class="text-center">توقيع المستلم</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $row)
                    <tr>
                        @foreach($columns as $col)
                            <td class="{{ $col->type === 'money' ? 'text-end font-monospace fw-bold' : ($col->type === 'integer' ? 'text-center font-monospace' : '') }}">
                                @if($col->type === 'money')
                                    {{ number_format($row[$col->key] ?? 0, 2) }}
                                @else
                                    {{ $row[$col->key] ?? '---' }}
                                @endif
                            </td>
                        @endforeach
                        <td class="text-center text-muted" style="border-bottom: 1px dotted #ccc;">
                            &nbsp;
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ count($columns) + 1 }}" class="text-center py-4 text-muted">
                            <i class="fas fa-inbox fa-2x mb-2 d-block"></i>
                            لا توجد مطالبات أو مستحقات صرف مسجلة في الفترة المحددة
                        </td>
                    </tr>
                @endforelse
            </tbody>
            @if(!empty($totals))
            <tfoot class="table-light fw-bold">
                <tr>
                    <td colspan="5" class="text-start pe-3">إجمالي كشف الصرف:</td>
                    <td class="text-end font-monospace text-primary fs-6">{{ number_format($totals['calculated_amount'] ?? 0, 2) }}</td>
                    <td colspan="2" class="text-muted small">جنيه مصري</td>
                </tr>
                @if(!empty($totals['tafqeet']))
                <tr class="bg-light">
                    <td colspan="{{ count($columns) + 1 }}" class="py-2 text-dark">
                        <span class="text-secondary me-2">المبلغ بالحروف والتفقيط:</span>
                        <span class="text-primary fw-bold">{{ $totals['tafqeet'] }}</span>
                    </td>
                </tr>
                @endif
            </tfoot>
            @endif
        </table>
    </div>
</div>

<!-- خانات التوقيع الرسمية المعتمدة -->
<div class="card border-0 shadow-sm p-4 bg-white mt-4">
    <div class="row text-center">
        <div class="col-4">
            <div class="text-secondary small fw-bold mb-4">إعداد وتنظيم الحسابات</div>
            <div class="border-bottom mx-auto w-75 mb-2" style="border-style: dotted !important;"></div>
            <div class="text-dark small">المحاسب المسؤول</div>
        </div>
        <div class="col-4">
            <div class="text-secondary small fw-bold mb-4">مراجعة وتدقيق مالي</div>
            <div class="border-bottom mx-auto w-75 mb-2" style="border-style: dotted !important;"></div>
            <div class="text-dark small">رئيس قسم الحسابات</div>
        </div>
        <div class="col-4">
            <div class="text-secondary small fw-bold mb-4">اعتماد الصرف النهائي</div>
            <div class="border-bottom mx-auto w-75 mb-2" style="border-style: dotted !important;"></div>
            <div class="text-dark small">مدير عام الصندوق</div>
        </div>
    </div>
</div>

</div>
@endsection
