@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4 pb-2 border-bottom flex-wrap gap-2">
    <div>
        <h3 class="fw-bold text-dark mb-1">📥 تحصيل وتسوية عجز استقطاعات الرواتب (حساب 1205)</h3>
        <p class="text-muted mb-0">إدارة ومتابعة تحصيل مبالغ العجز المعلقة على الأعضاء أو جهات العمل وفق القواعد المحاسبية (G5A-02)</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('payroll_reconciliation.index') }}" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-right me-1"></i> العودة لمطابقة الرواتب
        </a>
        <a href="{{ route('payroll_reconciliation.collections.create') }}" class="btn btn-success fw-bold">
            <i class="fas fa-plus-circle me-1"></i> تسجيل تحصيل عجز جديد
        </a>
    </div>
</div>

@if(session('success'))
    <div class="alert alert-success py-2 fw-bold shadow-sm mb-3">
        <i class="fas fa-check-circle me-1"></i> {{ session('success') }}
    </div>
@endif

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card border-0 shadow-sm bg-danger text-white">
            <div class="card-body p-3">
                <span class="small opacity-75">إجمالي رصيد العجز المستحق حالياً (حساب 1205)</span>
                <h3 class="fw-bold my-1 font-monospace">{{ number_format($balance, 2) }} ج.م</h3>
                <small class="opacity-75">مبالغ مدينة مرحلة كأصول متداولة مطلوب تحصيلها وإقفالها</small>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-light py-3 border-bottom d-flex justify-content-between align-items-center">
        <span class="fw-bold text-dark">
            <i class="fas fa-receipt text-success me-1"></i> سجل سندات القبض وتحصيل العجز الصادرة
        </span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 text-center">
                <thead class="table-light">
                    <tr>
                        <th>رقم سند القبض</th>
                        <th>تاريخ التحصيل</th>
                        <th>المبلغ المحصل (ج.م)</th>
                        <th>طريقة التحصيل</th>
                        <th>البيان والملاحظات</th>
                        <th>رقم القيد</th>
                        <th>إجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($collections as $col)
                        <tr>
                            <td class="fw-bold font-monospace text-primary">{{ $col->voucher_number }}</td>
                            <td>{{ $col->voucher_date?->format('Y-m-d') }}</td>
                            <td class="fw-bold font-monospace text-success">{{ number_format($col->amount, 2) }}</td>
                            <td>
                                <span class="badge bg-secondary">
                                    {{ payment_method_label($col->payment_method) }}
                                </span>
                            </td>
                            <td class="text-start small text-truncate" style="max-width: 300px;">{{ $col->notes }}</td>
                            <td>
                                @if($col->journal_entry_id)
                                    <span class="badge bg-info text-dark">#{{ $col->journal_entry_id }}</span>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td>
                                <a href="{{ route('accounting.voucher.print', $col->journal_entry_id ?? $col->id) }}" target="_blank" class="btn btn-sm btn-outline-dark" title="طباعة سند القبض">
                                    <i class="fas fa-print"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">
                                لا توجد سندات قبض تحصيل عجز مسجلة حتى الآن.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($collections->hasPages())
        <div class="card-footer bg-white border-top py-2">
            {{ $collections->links() }}
        </div>
    @endif
</div>
@endsection
