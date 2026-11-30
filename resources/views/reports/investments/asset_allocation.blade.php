@extends('layouts.app')

@section('content')
<div class="container-fluid py-4" dir="rtl">

    <!-- شريط المسار والعودة -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="{{ route('reports.index') }}">مركز التقارير</a></li>
                <li class="breadcrumb-item active" aria-current="page">{{ $report->title() }}</li>
            </ol>
        </nav>
        <a href="{{ route('reports.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-arrow-right me-1"></i> العودة لفهرس التقارير
        </a>
    </div>

    <!-- رأس التقرير وأزرار التصدير -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4 d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div>
                <h3 class="fw-bold mb-1 text-dark" style="color: #1A5276 !important;">
                    {{ $report->title() }}
                </h3>
                <p class="text-muted mb-0 small">
                    توزيع الأصول الاستثمارية والسيولة النقدية كما في <strong>{{ $as_of_date }}</strong>
                    — إجمالي المحفظة: <strong>{{ number_format($total_portfolio_value, 2) }} ج.م</strong>
                </p>
            </div>

            <div class="d-flex align-items-center gap-2 flex-wrap">
                <a href="{{ route('reports.export', array_merge($filters, ['key' => $report::key(), 'format' => 'pdf'])) }}" target="_blank" class="btn btn-danger fw-bold shadow-sm">
                    <i class="fas fa-file-pdf me-1"></i> تصدير PDF
                </a>
                <a href="{{ route('reports.export', array_merge($filters, ['key' => $report::key(), 'format' => 'xlsx'])) }}" class="btn btn-success fw-bold shadow-sm">
                    <i class="fas fa-file-excel me-1"></i> تصدير Excel
                </a>
                <a href="{{ route('reports.export', array_merge($filters, ['key' => $report::key(), 'format' => 'csv'])) }}" class="btn btn-outline-secondary fw-bold shadow-sm">
                    <i class="fas fa-file-csv me-1"></i> تصدير CSV
                </a>
            </div>
        </div>
    </div>

    <!-- بطاقة التوزيع النسبي (أعمدة بيانية CSS محلية 100% بدون إنترنت) -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
            <h6 class="fw-bold mb-0 text-dark">
                <i class="fas fa-chart-pie text-primary me-2"></i> الوزن النسبي للأوعية في المحفظة
            </h6>
        </div>
        <div class="card-body p-4">
            <div class="row g-4">
                @forelse($rows as $item)
                    <div class="col-md-6">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="fw-bold">{{ $item->type_name }}</span>
                            <span class="badge bg-primary-subtle text-primary border font-monospace fs-6 px-2">
                                {{ $item->percentage }}%
                            </span>
                        </div>
                        <div class="progress" style="height: 14px; background-color: #E2E8F0;">
                            <div class="progress-bar bg-primary" role="progressbar" style="width: {{ $item->percentage }}%;" aria-valuenow="{{ $item->percentage }}" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                        <div class="d-flex justify-content-between text-muted small mt-1">
                            <span>العدد: {{ $item->count }} وعاء</span>
                            <span class="font-monospace fw-bold">{{ number_format($item->total_value, 2) }} ج.م</span>
                        </div>
                    </div>
                @empty
                    <div class="col-12 text-center py-4 text-muted">
                        لا توجد أصول استثمارية مسجلة في التاريخ المحدد.
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    <!-- جدول البيانات التفصيلي -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-striped align-middle mb-0" style="font-size: 0.95rem;">
                    <thead class="table-dark" style="background-color: #1A5276 !important;">
                        <tr>
                            <th style="width: 35%;">فئة الأصل الاستثماري</th>
                            <th class="text-center" style="width: 15%;">عدد الأوعية</th>
                            <th class="text-end" style="width: 20%;">التكلفة الاسمية (ج.م)</th>
                            <th class="text-end" style="width: 20%;">القيمة الحالية الدفترية (ج.م)</th>
                            <th class="text-center" style="width: 10%;">الوزن النسبي (%)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($rows as $item)
                            <tr>
                                <td class="fw-bold">{{ $item->type_name }}</td>
                                <td class="text-center font-monospace">{{ $item->count }}</td>
                                <td class="text-end font-monospace">{{ number_format($item->total_capital, 2) }}</td>
                                <td class="text-end font-monospace fw-bold text-success">{{ number_format($item->total_value, 2) }}</td>
                                <td class="text-center font-monospace fw-bold">{{ $item->percentage }}%</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-4 text-muted">
                                    لا توجد بيانات استثمارية متاحة.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if(!empty($rows))
                        <tfoot class="table-light">
                            <tr class="fw-bold" style="background-color: #E2E8F0 !important;">
                                <td>إجمالي المحفظة الاستثمارية</td>
                                <td class="text-center font-monospace">{{ $total_count }}</td>
                                <td class="text-end font-monospace">{{ number_format($total_portfolio_capital, 2) }}</td>
                                <td class="text-end font-monospace text-success border-top-2" style="border-bottom: 3px double #1A5276;">
                                    {{ number_format($total_portfolio_value, 2) }}
                                </td>
                                <td class="text-center font-monospace">100.00%</td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>
    </div>

</div>
@endsection
