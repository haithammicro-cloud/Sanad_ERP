@extends('layouts.app')

@section('content')
<style>
    @media print {
        body { background-color: #fff !important; color: #000 !important; }
        .no-print, .navbar, .btn, form, .attachments-section { display: none !important; }
        .voucher-official-card { border: 2px solid #000 !important; box-shadow: none !important; }
    }
</style>

<div class="container px-3 mt-3" dir="rtl" style="max-width: 920px;">
    
    <!-- الترويسة وأزرار التحكم -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 border-bottom pb-2 no-print gap-2">
        <div>
            <h4 class="fw-bold mb-1">
                <i class="fas fa-file-invoice text-primary me-2"></i>تفاصيل {{ $voucher->type == 'receipt' ? 'سند قبض / إيصال توريد' : 'سند صرف / أمر دفع' }}
            </h4>
            <small class="text-muted font-monospace">
                رقم السند: <strong>{{ $voucher->voucher_number }}</strong> |
                التاريخ: <strong>{{ ($voucher->voucher_date ?? $voucher->date)?->format('Y-m-d') }}</strong>
            </small>
        </div>
        <div class="d-flex gap-2">
            <button onclick="window.print()" class="btn btn-sm btn-primary fw-bold px-3">
                <i class="fas fa-print me-1"></i> طباعة السند الرسمي
            </button>
            <a href="{{ route('vouchers.edit', $voucher) }}" class="btn btn-sm btn-outline-secondary fw-bold px-3">
                <i class="fas fa-edit me-1"></i> تعديل
            </a>
            <a href="{{ route('vouchers.index') }}" class="btn btn-sm btn-secondary fw-bold px-3">
                ← قائمة السندات
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success py-2 fw-bold shadow-sm mb-3 no-print">{{ session('success') }}</div>
    @endif

    <!-- بطاقة السند المالي الرسمي -->
    <div class="card shadow-sm border-0 mb-4 voucher-official-card" style="border-top: 5px solid var(--bs-primary, #114952) !important;">
        <div class="card-body p-4">
            <!-- ترويسة السند للطباعة والعرض -->
            <div class="d-flex justify-content-between align-items-center border-bottom pb-3 mb-4">
                <div>
                    <h4 class="fw-bold mb-1" style="color: var(--bs-primary, #114952);">صندوق الزمالة والمزايا — نظام سند 4</h4>
                    <span class="badge {{ $voucher->type == 'receipt' ? 'bg-success' : 'bg-danger' }} fs-6 px-3 py-1">
                        {{ $voucher->voucherType?->name ?: ($voucher->type == 'receipt' ? 'سند قبض / إيصال توريد نقدية' : 'سند صرف / إذن دفع مالي') }}
                    </span>
                    @if($voucher->voucherType)
                        <span class="badge bg-light text-dark border ms-1 fs-6 px-2 py-1">
                            {{ $voucher->type == 'receipt' ? 'سند قبض' : 'سند صرف' }}
                        </span>
                    @endif
                </div>
                <div class="text-end font-monospace">
                    <div class="fw-bold fs-5">رقم السند: {{ $voucher->voucher_number }}</div>
                    <div class="text-muted">التاريخ: {{ ($voucher->voucher_date ?? $voucher->date)?->format('Y-m-d') }}</div>
                </div>
            </div>

            <div class="row g-3">
                <div class="col-md-6 border-bottom pb-2">
                    <small class="text-muted d-block fw-bold">
                        {{ $voucher->type == 'receipt' ? 'وصلنا من السيد / الجهة' : 'يصرف للسيد / الجهة المستفيدة' }}
                    </small>
                    <span class="fs-6 fw-bold">{{ $voucher->beneficiary_name ?? $voucher->member?->name ?? 'جهة عامة / غير محدد' }}</span>
                </div>
                <div class="col-md-6 border-bottom pb-2">
                    <small class="text-muted d-block fw-bold">المبلغ المالي</small>
                    <span class="fs-4 fw-bold {{ $voucher->type == 'receipt' ? 'text-success' : 'text-danger' }} font-monospace">
                        {{ number_format($voucher->amount, 2) }} ج.م
                    </span>
                </div>
                <div class="col-md-6 border-bottom pb-2">
                    <small class="text-muted d-block fw-bold">طريقة الدفع / التحصيل</small>
                    <span class="fw-bold text-primary">
                        {{ $voucher->payment_method ? payment_method_label($voucher->payment_method) : ($voucher->bank?->name ?? 'الخزينة الرئيسية') }}
                    </span>
                </div>
                <div class="col-md-6 border-bottom pb-2">
                    <small class="text-muted d-block fw-bold">الحساب المالي / المرجع</small>
                    <span class="fw-bold">
                        @if($voucher->account)
                            {{ $voucher->account->code }} - {{ $voucher->account->name }}
                        @elseif($voucher->loanSettlement)
                            تسوية قرض رقم #{{ $voucher->loanSettlement->loan_id }}
                        @else
                            حركة خزينة / بنك مباشرة
                        @endif
                    </span>
                </div>
                <div class="col-12 pt-2">
                    <small class="text-muted d-block fw-bold mb-1">وذلك عن (البيان والشرح التفصيلي):</small>
                    <div class="p-3 rounded border" style="background: rgba(128,128,128,0.05);">
                        <p class="mb-0 fw-semibold">{{ $voucher->notes ?? $voucher->description ?? 'لا يوجد بيان مسجل.' }}</p>
                    </div>
                </div>

                @if($voucher->items && $voucher->items->count() > 0)
                <div class="col-12 pt-3">
                    <h6 class="fw-bold text-dark mb-2"><i class="fas fa-list-ol text-primary me-1"></i> بنود وتفاصيل السند المالي الموزعة (Itemized Breakdown):</h6>
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm text-center align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 40px;">#</th>
                                    <th>التصنيف</th>
                                    <th class="text-start">البيان التفصيلي</th>
                                    <th>الحساب الدفتري المقابل</th>
                                    <th class="text-end" style="width: 140px;">المبلغ (ج.م)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($voucher->items as $idx => $item)
                                    <tr>
                                        <td>{{ $idx + 1 }}</td>
                                        <td>
                                            @switch($item->category)
                                                @case('subscription') <span class="badge bg-primary">اشتراك شهري</span> @break
                                                @case('loan_installment') <span class="badge bg-success">قسط قرض</span> @break
                                                @case('loan_interest') <span class="badge bg-info text-dark">فائدة قرض</span> @break
                                                @case('membership_fee') <span class="badge bg-warning text-dark">رسم عضوية</span> @break
                                                @case('admin_expense') <span class="badge bg-secondary">مصروف إداري</span> @break
                                                @default <span class="badge bg-light text-dark border">أخرى</span>
                                            @endswitch
                                        </td>
                                        <td class="text-start fw-semibold">{{ $item->description }}</td>
                                        <td class="small">{{ $item->account ? ($item->account->code . ' - ' . $item->account->name) : 'تلقائي' }}</td>
                                        <td class="text-end fw-bold font-monospace">{{ number_format($item->amount, 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="table-light">
                                <tr>
                                    <th colspan="4" class="text-end fw-bold">الإجمالي:</th>
                                    <th class="text-end fw-bold font-monospace text-primary">{{ number_format($voucher->amount, 2) }} ج.م</th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
                @endif

                @if($voucher->journalEntry)
                <div class="col-12 pt-2 no-print">
                    <div class="alert alert-light border d-flex justify-content-between align-items-center mb-0 py-2">
                        <span>
                            <i class="fas fa-link text-info me-1"></i> مرتبط بقيد اليومية العام رقم: 
                            <strong class="font-monospace">#{{ $voucher->journalEntry->entry_number ?? $voucher->journalEntry->id }}</strong>
                        </span>
                        <a href="{{ route('accounting.voucher.print', $voucher->journalEntry->id) }}" target="_blank" class="btn btn-sm btn-outline-info fw-bold">
                            🔍 عرض قيد اليومية
                        </a>
                    </div>
                </div>
                @endif
            </div>

            <!-- التوقيعات الرسمية المعتمدة لسندات الخزينة والبنك -->
            @include('partials.print_signatures', ['department' => 'vouchers'])
        </div>
    </div>

    <!-- صندوق المرفقات والمستندات -->
    <div class="attachments-section no-print">
        @include('partials.attachments_card', ['model' => $voucher])
    </div>

</div>
@endsection