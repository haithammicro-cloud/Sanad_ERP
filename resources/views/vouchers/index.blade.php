@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-1 fw-bold"><i class="fas fa-receipt text-primary me-2"></i>سندات القبض والصرف</h1>
        <p class="text-muted mb-0">إدارة الحركات المالية وإيصالات التوريد وأذون الصرف</p>
    </div>
    <div class="d-flex gap-2">
        @can('settings.view')
            <a href="{{ route('payment-methods.index') }}" class="btn btn-outline-dark fw-bold">
                <i class="fas fa-credit-card me-1"></i> طرق الدفع والحسابات
            </a>
        @endcan
        <a href="{{ route('voucher-types.index') }}" class="btn btn-outline-primary fw-bold">
            <i class="fas fa-tags me-1"></i> أنواع وفئات السندات
        </a>
        <a href="{{ route('vouchers.create') }}" class="btn btn-primary fw-bold">
            <i class="fas fa-plus me-1"></i> إضافة سند جديد
        </a>
    </div>
</div>

@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>رقم السند</th>
                        <th>النوع</th>
                        <th>المبلغ</th>
                        <th>اسم العضو / المستفيد</th>
                        <th>طريقة الدفع</th>
                        <th>التاريخ</th>
                        <th>البيان</th>
                        <th class="text-center">الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($vouchers as $voucher)
                        <tr>
                            <td class="fw-bold font-monospace">
                                <a href="{{ route('vouchers.show', $voucher) }}" class="text-decoration-none">{{ $voucher->voucher_number }}</a>
                            </td>
                            <td>
                                @if($voucher->type === 'receipt')
                                    <span class="badge bg-success">سند قبض</span>
                                @else
                                    <span class="badge bg-danger">سند صرف</span>
                                @endif
                                @if($voucher->voucherType)
                                    <div class="small fw-semibold text-secondary mt-1">{{ $voucher->voucherType->name }}</div>
                                @endif
                            </td>
                            <td class="fw-bold font-monospace">{{ number_format($voucher->amount, 2) }} ج.م</td>
                            <td>{{ $voucher->member->name ?? 'غير محدد / عام' }}</td>
                            <td>{{ payment_method_label($voucher->payment_method) }}</td>
                            <td class="font-monospace">{{ ($voucher->voucher_date ?? $voucher->date)?->format('Y-m-d') }}</td>
                            <td>{{ Str::limit($voucher->notes ?? $voucher->description, 35) }}</td>
                            <td class="text-center">
                                <div class="d-flex justify-content-center gap-1">
                                    <a href="{{ route('vouchers.show', $voucher) }}" class="btn btn-sm btn-outline-primary" title="عرض وطباعة السند">
                                        <i class="fas fa-print"></i>
                                    </a>
                                    <a href="{{ route('vouchers.edit', $voucher) }}" class="btn btn-sm btn-outline-secondary" title="تعديل السند">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">لا توجد سندات مالية مسجلة حتى الآن.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        <!-- روابط التصفح Pagination -->
        <div class="d-flex justify-content-center p-3">
            {{ $vouchers->links() }}
        </div>
    </div>
</div>
@endsection