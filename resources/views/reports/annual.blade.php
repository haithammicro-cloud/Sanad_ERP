@extends('layouts.app')

@section('content')
<style>
    /* إعدادات الطباعة للتقرير السنوي */
    @media print {
        body { background-color: #fff; font-size: 14px; }
        .no-print, .navbar, .btn, form { display: none !important; }
        .card { border: 1px solid #ddd !important; box-shadow: none !important; margin-bottom: 15px !important; page-break-inside: avoid; }
        .table { width: 100% !important; border: 1px solid #000 !important; }
        .table th, .table td { border: 1px solid #000 !important; padding: 8px !important; }
        .print-header { display: block !important; text-align: center; margin-bottom: 30px; }
        .print-footer { display: flex !important; margin-top: 50px; text-align: center; justify-content: space-around; }
        /* ضبط الأعمدة لتظهر بجوار بعضها في الطباعة */
        .row { display: flex !important; flex-wrap: nowrap !important; gap: 10px; }
        .col-md-3 { width: 25% !important; }
        .col-md-2 { width: 16.66% !important; }
    }
    .print-header, .print-footer { display: none; }
</style>

<!-- الشريط العلوي (يختفي عند الطباعة) -->
<div class="d-flex justify-content-between align-items-center mb-4 pb-2 border-bottom no-print">
    <div>
        <h3 class="fw-bold text-dark mb-1">📈 التقرير المالي والإداري السنوي</h3>
        <p class="text-muted mb-0">السنة المالية: {{ $year }}</p>
    </div>
    <div class="d-flex gap-2">
        <button onclick="window.print()" class="btn btn-dark fw-bold px-4">🖨️ طباعة / تصدير PDF</button>
        <a href="{{ route('reports.index') }}" class="btn btn-outline-secondary">مركز التقارير</a>
    </div>
</div>

<!-- ترويسة الطباعة الرسمية -->
<x-print-header docTitle="التقرير المالي والإداري السنوي الشامل" :date="$year" class="d-none d-print-block">
    <p class="text-muted small mb-0">عن السنة المالية المنتهية في {{ $year }}</p>
</x-print-header>

<!-- أداة اختيار السنة (تختفي في الطباعة) -->
<div class="card border-0 shadow-sm mb-4 no-print bg-light">
    <div class="card-body">
        <form class="row g-3 align-items-end" method="GET">
            <div class="col-md-3">
                <label class="form-label fw-bold">اختر السنة المالية</label>
                <input type="number" name="year" value="{{ $year }}" class="form-control" min="1994" max="2100">
            </div>
            <div class="col-md-2">
                <button class="btn btn-primary w-100 fw-bold">عرض التقرير</button>
            </div>
        </form>
    </div>
</div>

<!-- الإحصائيات والمؤشرات العلوية -->
<div class="row g-3 mb-4 text-center">
    <div class="col-md-3">
        <div class="card border-0 shadow-sm h-100 border-start border-4 border-success">
            <div class="card-body">
                <small class="text-muted fw-bold">إجمالي المقبوضات</small>
                <div class="fs-4 fw-bold text-success">{{ number_format($totalReceipts, 2) }} ج.م</div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm h-100 border-start border-4 border-danger">
            <div class="card-body">
                <small class="text-muted fw-bold">إجمالي المصروفات</small>
                <div class="fs-4 fw-bold text-danger">{{ number_format($totalPayments, 2) }} ج.م</div>
            </div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="card border-0 shadow-sm h-100 border-start border-4 border-primary">
            <div class="card-body">
                <small class="text-muted fw-bold">المطالبات المصروفة</small>
                <div class="fs-4 fw-bold text-primary">{{ $paidClaims }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="card border-0 shadow-sm h-100 border-start border-4 border-warning">
            <div class="card-body">
                <small class="text-muted fw-bold">القروض المعتمدة</small>
                <div class="fs-4 fw-bold text-warning">{{ $approvedLoans }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="card border-0 shadow-sm h-100 border-start border-4 border-info">
            <div class="card-body">
                <small class="text-muted fw-bold">الاشتراكات المحصلة (سندات)</small>
                <div class="fs-5 fw-bold text-info">{{ number_format($paidSubscriptions, 2) }} ج.م</div>
                @if(isset($subscriptionReconciliationDifference) && $subscriptionReconciliationDifference != 0)
                    <small class="text-danger fw-bold d-block mt-1">فرق الدفتر (4101): {{ number_format($subscriptionReconciliationDifference, 2) }}</small>
                @else
                    <small class="text-success fw-bold d-block mt-1"><i class="fas fa-check-circle"></i> مطابقة تامة مع الدفتر (4101)</small>
                @endif
            </div>
        </div>
    </div>
</div>

<!-- جدول الحركة الشهرية التفصيلي -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-dark text-white fw-bold">
        الحركة المالية الشهرية لعام {{ $year }}
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover table-striped mb-0 text-center align-middle">
                <thead class="table-light">
                    <tr>
                        <th>الشهر</th>
                        <th>المقبوضات (ج.م)</th>
                        <th>المصروفات (ج.م)</th>
                        <th>الصافي (ج.م)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($monthly as $month => $values)
                    <tr>
                        <td class="fw-bold">{{ $month }}</td>
                        <td class="text-success fw-bold">{{ number_format($values['receipts'], 2) }}</td>
                        <td class="text-danger fw-bold">{{ number_format($values['payments'], 2) }}</td>
                        <td class="fw-bold {{ ($values['receipts'] - $values['payments']) >= 0 ? 'text-primary' : 'text-danger' }}">
                            {{ number_format($values['receipts'] - $values['payments'], 2) }}
                        </td>
                    </tr>
                    @endforeach
                </tbody>
                <tfoot class="table-dark">
                    <tr>
                        <th>الإجمالي السنوي</th>
                        <th class="text-success">{{ number_format($totalReceipts, 2) }}</th>
                        <th class="text-danger">{{ number_format($totalPayments, 2) }}</th>
                        <th class="{{ ($totalReceipts - $totalPayments) >= 0 ? 'text-primary' : 'text-danger' }}">
                            {{ number_format($totalReceipts - $totalPayments, 2) }}
                        </th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<!-- توقيعات الاعتماد الرسمية -->
@include('partials.print_signatures', ['department' => 'financial_reports'])
@endsection