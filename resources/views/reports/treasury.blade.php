@extends('layouts.app')

@section('content')
<style>
    /* إعدادات الطباعة: إخفاء القوائم والأزرار وتنسيق الجدول للورقة A4 */
    @media print {
        body { background-color: #fff; font-size: 12px; }
        .no-print, .navbar, .btn, .card-header, form { display: none !important; }
        .card { border: none !important; box-shadow: none !important; }
        .table { width: 100% !important; border: 1px solid #000 !important; }
        .table th, .table td { border: 1px solid #000 !important; padding: 4px 8px !important; }
        .print-header { display: block !important; text-align: center; margin-bottom: 20px; }
        .print-footer { display: flex !important; margin-top: 40px; text-align: center; }
    }
    .print-header, .print-footer { display: none; }
</style>

<!-- الشريط العلوي (يختفي عند الطباعة) -->
<div class="d-flex justify-content-between align-items-center mb-4 pb-2 border-bottom no-print">
    <div>
        <h3 class="fw-bold text-dark mb-1">💵 تقرير حركة الخزينة</h3>
        <p class="text-muted mb-0">
            الفترة المحددة: من {{ $from }} إلى {{ $to }}
            @if($isDefaultPeriod ?? false)
                <span class="badge bg-info text-dark ms-2">نافذة افتراضية: من بداية الشهر الحالي حتى تاريخه</span>
            @endif
        </p>
    </div>
    <div class="d-flex gap-2">
        <button onclick="window.print()" class="btn btn-dark fw-bold px-4">🖨️ طباعة / تصدير PDF</button>
        <a href="{{ route('reports.index') }}" class="btn btn-outline-secondary">مركز التقارير</a>
    </div>
</div>

<!-- ترويسة التقرير الرسمية (تظهر فقط عند الطباعة) -->
<x-print-header docTitle="تقرير حركة المقبوضات والمصروفات (الخزينة)" :date="date('Y/m/d')" class="d-none d-print-block">
    <p class="text-muted small mb-0">
        عن المدة من {{ $from }} إلى {{ $to }}
        @if($isDefaultPeriod ?? false)
            (الفترة الافتراضية من بداية الشهر حتى تاريخه)
        @endif
    </p>
</x-print-header>

<!-- أدوات التصفية والفرز (تختفي عند الطباعة) -->
<div class="card border-0 shadow-sm mb-4 no-print bg-light">
    <div class="card-body">
        <form method="GET" action="{{ route('reports.treasury') }}" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label for="from" class="form-label fw-bold">من تاريخ</label>
                <input type="date" id="from" name="from" value="{{ $from }}" class="form-control" required>
            </div>
            <div class="col-md-3">
                <label for="to" class="form-label fw-bold">إلى تاريخ</label>
                <input type="date" id="to" name="to" value="{{ $to }}" class="form-control" required>
            </div>
            <div class="col-md-2">
                <label for="type" class="form-label fw-bold">نوع السند</label>
                <select id="type" name="type" class="form-select">
                    <option value="">-- الكل --</option>
                    <option value="receipt" {{ request('type') === 'receipt' ? 'selected' : '' }}>قبض فقط</option>
                    <option value="payment" {{ request('type') === 'payment' ? 'selected' : '' }}>صرف فقط</option>
                </select>
            </div>
            <div class="col-md-2">
                <label for="sort" class="form-label fw-bold">الترتيب</label>
                <select id="sort" name="sort" class="form-select">
                    <option value="asc" {{ request('sort') === 'asc' ? 'selected' : '' }}>الأقدم أولاً</option>
                    <option value="desc" {{ request('sort', 'desc') === 'desc' ? 'selected' : '' }}>الأحدث أولاً</option>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100 fw-bold">تحديث وفرز</button>
            </div>
        </form>
    </div>
</div>

<!-- ملخص الأرقام الإجمالية والصافية (TRS-03) -->
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card border-0 shadow-sm h-100 border-start border-4 border-success">
            <div class="card-body">
                <div class="text-muted fw-bold">إجمالي المقبوضات (حركة إجمالية)</div>
                <div class="fs-4 fw-bold text-success">{{ number_format($totalReceipts, 2) }} ج.م</div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm h-100 border-start border-4 border-danger">
            <div class="card-body">
                <div class="text-muted fw-bold">إجمالي المصروفات (حركة إجمالية)</div>
                <div class="fs-4 fw-bold text-danger">{{ number_format($totalPayments, 2) }} ج.م</div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm h-100 border-start border-4 border-primary">
            <div class="card-body">
                <div class="text-muted fw-bold">صافي حركة السيولة (بعد الإلغاء)</div>
                <div class="fs-4 fw-bold text-primary">{{ number_format($totalReceipts - $totalPayments, 2) }} ج.م</div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm h-100 border-start border-4 border-warning">
            <div class="card-body">
                <div class="text-muted fw-bold">سندات مقاصة / تسويات عكسية</div>
                <div class="fs-4 fw-bold text-warning">{{ $cancelledVouchersCount ?? 0 }} <span class="fs-6 text-muted">سند ({{ number_format($cancelledAmount ?? 0, 2) }} ج.م)</span></div>
            </div>
        </div>
    </div>
</div>

<!-- جدول البيانات -->
<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover table-striped align-middle mb-0 text-center">
                <thead class="table-dark">
                    <tr>
                        <th>رقم السند</th>
                        <th>التاريخ</th>
                        <th>النوع</th>
                        <th>المبلغ</th>
                        <th>طريقة الدفع</th>
                        <th>العضو / المستفيد</th>
                        <th>البيان والملاحظات</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($vouchers as $voucher)
                        @php $isOffset = $voucher->isOffsetOrCancelled(); @endphp
                        <tr class="{{ $isOffset ? 'table-light text-muted' : '' }}">
                            <td class="fw-bold">
                                {{ $voucher->voucher_number }}
                                @if($isOffset)
                                    <span class="badge bg-warning text-dark ms-1">عكسي / مقاصة</span>
                                @endif
                            </td>
                            <td>{{ optional($voucher->voucher_date)->format('Y-m-d') }}</td>
                            <td>
                                <span class="badge {{ $voucher->type === 'receipt' ? 'bg-success' : 'bg-danger' }}">
                                    {{ $voucher->type === 'receipt' ? 'قبض' : 'صرف' }}
                                </span>
                            </td>
                            <td class="fw-bold">{{ number_format($voucher->amount, 2) }} ج.م</td>
                            <td>{{ payment_method_label($voucher->payment_method) }}</td>
                            <td>{{ $voucher->member?->name ?? 'عام / الصندوق' }}</td>
                            <td class="text-start">
                                {{ $voucher->notes ?: 'لا يوجد' }}
                                @if($voucher->journalEntry && $voucher->journalEntry->status === 'reversed')
                                    <span class="badge bg-secondary ms-1">القيد المحاسبي معكوس</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">لا توجد حركة مسجلة خلال المعايير المحددة.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- توقيعات اعتماد التقرير -->
<div class="print-footer mt-4">
    @include('partials.print_signatures', ['department' => \App\Models\ReportSignature::DEPARTMENT_VOUCHERS])
</div>
@endsection