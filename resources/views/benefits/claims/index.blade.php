@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h1 class="h3 mb-1 fw-bold text-dark"><i class="fas fa-hand-holding-heart text-primary me-2"></i>مطالبات المزايا التأمينية</h1>
        <p class="text-muted mb-0 small">إدارة واعتماد وصرف مطالبات مكافأة نهاية الخدمة والمزايا التأمينية وتسوية الفروق</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('benefits.memos.index') }}" class="btn btn-outline-primary fw-bold shadow-sm">
            <i class="fas fa-file-signature me-1"></i> إدارة مذكرات الاعتماد الجماعي
        </a>
        <a href="{{ route('benefits.claims.retroactive') }}" class="btn btn-outline-warning text-dark fw-bold shadow-sm">
            <i class="fas fa-balance-scale me-1"></i> حصر فروق الرقابة المالية (أثر رجعي)
        </a>
        <a href="{{ route('benefits.claims.create') }}" class="btn btn-primary fw-bold shadow-sm">
            <i class="fas fa-plus me-1"></i> مطالبة جديدة
        </a>
    </div>
</div>

@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr><th>رقم</th><th>العضو</th><th>النوع</th><th>السبب</th><th>المبلغ</th><th>الحالة</th><th>التاريخ</th><th class="text-end">الإجراءات</th></tr></thead>
            <tbody>
            @forelse($claims as $claim)
                <tr>
                    <td class="font-monospace fw-bold">#{{ $claim->id }}</td>
                    <td>
                        <strong class="text-dark">{{ $claim->member?->name }}</strong>
                        @if($claim->historical_entry_mode)
                            <span class="badge bg-warning text-dark ms-1 small" title="إدخال تاريخي مركب">🔄 تاريخي</span>
                        @endif
                    </td>
                    <td>
                        @if($claim->isAdjustment())
                            <span class="badge bg-info text-dark">تسوية فروق</span>
                        @else
                            <span class="badge bg-secondary">ميزة أصلية</span>
                        @endif
                    </td>
                    <td>{{ $claim->reason }}</td>
                    <td class="font-monospace fw-bold text-primary">{{ number_format($claim->calculated_amount, 2) }} ج.م</td>
                    <td>
                        @php
                            $rowStatusBadgeClass = $claim->status === 'paid'
                                ? $claim->status_badge_class
                                : 'bg-' . (['approved' => 'success', 'rejected' => 'danger', 'submitted' => 'warning text-dark', 'under_review' => 'warning text-dark'][$claim->status] ?? 'secondary');
                        @endphp
                        <span class="badge {{ $rowStatusBadgeClass }}">{{ $claim->status_name }}</span>
                    </td>
                    <td class="font-monospace">{{ $claim->settlement_date ? $claim->settlement_date->format('Y-m-d') : '---' }}</td>
                    <td class="text-nowrap text-end">
                        <div class="d-flex gap-1 justify-content-end">
                            <a href="{{ route('benefits.claims.show', $claim) }}" class="btn btn-sm btn-outline-primary fw-bold" title="عرض تفاصيل المطالبة">
                                <i class="fas fa-eye me-1"></i> عرض
                            </a>
                            @if((in_array($claim->status, ['submitted', 'under_review', 'rejected']) && auth()->user()->can('benefits.create')) || auth()->user()->hasRole('super_admin'))
                            <form action="{{ route('benefits.claims.destroy', $claim->id) }}" method="POST" class="d-inline" onsubmit="return confirm('هل أنت متأكد من حذف المطالبة رقم #{{ $claim->id }} نهائياً؟ {{ $claim->status === 'paid' ? '(تحذير: سيتم إلغاء الشيكات وسندات الصرف والقيود المرتبطة بها)' : '' }}');">
                                @csrf
                                @method('DELETE')
                                @if(auth()->user()->hasRole('super_admin') && !in_array($claim->status, ['submitted', 'under_review', 'rejected']))
                                    <input type="hidden" name="force" value="1">
                                @endif
                                <button type="submit" class="btn btn-sm btn-outline-danger" title="حذف المطالبة">
                                    <i class="fas fa-trash-alt"></i>
                                </button>
                            </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center py-4 text-muted">لا توجد مطالبات.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white">{{ $claims->links() }}</div>
</div>
@endsection