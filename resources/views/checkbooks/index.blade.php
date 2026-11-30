@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0">دفاتر الشيكات</h1>
    <a href="{{ route('checkbooks.create') }}" class="btn btn-primary">إضافة دفتر</a>
</div>

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif

@if($errors->any())
    <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0 text-center align-middle">
            <thead class="table-light">
                <tr>
                    <th>البنك</th>
                    <th>رقم الدفتر</th>
                    <th>نطاق أرقام الشيكات</th>
                    <th>إجمالي الدفتر</th>
                    <th>المتاح بالدفتر</th>
                    <th>الرقم التالي</th>
                    <th>الحالة</th>
                    <th>المستخدم / الملغى</th>
                    <th>إجراء</th>
                </tr>
            </thead>
            <tbody>
                @forelse($checkbooks as $checkbook)
                    @php
                        $isVirtualHistorical = ($checkbook->book_number === 'HIST-DEFAULT');
                        $totalChecks = (int) ($checkbook->checks_count ?? $checkbook->checks()->count());
                        $availableCount = (int) ($checkbook->available_checks_count ?? $checkbook->checks()->where('status', 'available')->count());
                        $usedCount = (int) ($checkbook->used_checks_count ?? $checkbook->checks()->whereIn('status', ['used', 'issued', 'handed_over', 'cashed'])->count());
                        $cancelledCount = (int) ($checkbook->cancelled_checks_count ?? $checkbook->checks()->where('status', 'cancelled')->count());
                        $nextCheck = $availableCount > 0 ? $checkbook->nextAvailableCheck() : null;
                    @endphp
                    <tr>
                        <td>{{ $checkbook->bank?->name ?? $checkbook->bank_name }}</td>
                        <td class="fw-bold">
                            {{ $checkbook->book_number }}
                            @if($isVirtualHistorical)
                                <span class="badge bg-secondary d-block mt-1" style="font-size: 0.7rem;">دفتر تاريخي للقيود السابقة</span>
                            @endif
                        </td>
                        <td class="fw-bold text-primary font-monospace">
                            من ( {{ $checkbook->start_check_number }} ) إلى ( {{ $checkbook->end_check_number }} )
                        </td>
                        <td><span class="badge bg-info text-dark fs-6">{{ $totalChecks }}</span></td>
                        <td>
                            @if($isVirtualHistorical && $totalChecks === 0)
                                <span class="text-muted small">تاريخي</span>
                            @else
                                <span class="badge bg-{{ $availableCount > 5 ? 'success' : ($availableCount > 0 ? 'warning text-dark' : 'danger') }} fs-6">{{ $availableCount }}</span>
                            @endif
                        </td>
                        <td class="font-monospace fw-bold">
                            @if($isVirtualHistorical && $totalChecks === 0)
                                <span class="text-muted small">تاريخي</span>
                            @else
                                {{ $nextCheck ? $nextCheck->check_number : 'مكتمل' }}
                            @endif
                        </td>
                        <td>
                            <span class="badge bg-{{ $checkbook->status == 'active' ? 'success' : 'secondary' }}">
                                {{ $checkbook->status === 'active' ? 'نشط' : ($checkbook->status === 'closed' ? 'مغلق' : $checkbook->status) }}
                            </span>
                        </td>
                        <td>
                            <span class="badge bg-warning text-dark fs-6">{{ $usedCount }}</span>
                            @if($cancelledCount > 0)
                                <span class="badge bg-danger ms-1" title="ملغى / تالف">ملغي: {{ $cancelledCount }}</span>
                            @endif
                        </td>
                        <td>
                            <a href="{{ route('checkbooks.show', $checkbook) }}" class="btn btn-sm btn-outline-primary fw-bold">عرض</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="text-center py-4">لا توجد دفاتر شيكات مسجلة.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection