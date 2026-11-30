@extends('layouts.app')

@section('content')
<div class="container-fluid px-3 mt-3" dir="rtl">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 border-bottom pb-2 gap-2">
        <div>
            <h4 class="fw-bold mb-1"><i class="fas fa-balance-scale text-primary me-2"></i>ميزان المراجعة بالمجاميع والأرصدة</h4>
            <small class="text-muted">التحقق المحاسبي الشامل من توازن القيود اليومية وأرصدة الحسابات عن الفترة من {{ $startDate }} إلى {{ $endDate }}</small>
        </div>
        <div class="d-flex flex-wrap gap-2 no-print">
            <a href="{{ route('reports.general_ledger', ['start_date' => $startDate, 'end_date' => $endDate]) }}" class="btn btn-sm btn-outline-secondary fw-bold">
                <i class="fas fa-book-open me-1"></i> الأستاذ العام
            </a>
            <a href="{{ route('reports.income_statement', ['start_date' => $startDate, 'end_date' => $endDate]) }}" class="btn btn-sm btn-outline-secondary fw-bold">
                <i class="fas fa-chart-pie me-1"></i> الإيرادات والمصروفات
            </a>
            <a href="{{ route('reports.balance_sheet', ['as_of' => $endDate]) }}" class="btn btn-sm btn-outline-secondary fw-bold">
                <i class="fas fa-landmark me-1"></i> المركز المالي
            </a>
            <a href="{{ route('reports.trial_balance.export', ['start_date' => $startDate, 'end_date' => $endDate]) }}" class="btn btn-sm btn-success fw-bold px-3">
                <i class="fas fa-file-excel me-1"></i> تصدير إكسيل
            </a>
            <button onclick="window.print()" class="btn btn-sm btn-primary fw-bold px-3">
                <i class="fas fa-print me-1"></i> طباعة التقرير
            </button>
        </div>
    </div>

    <!-- فلتر التاريخ -->
    <div class="card shadow-sm mb-3 border-0 no-print">
        <div class="card-body p-3">
            <form action="{{ route('reports.trial_balance') }}" method="GET" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label fw-bold small mb-1">من تاريخ</label>
                    <input type="date" name="start_date" class="form-control form-control-sm" value="{{ $startDate }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-bold small mb-1">إلى تاريخ</label>
                    <input type="date" name="end_date" class="form-control form-control-sm" value="{{ $endDate }}">
                </div>
                <div class="col-md-4 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-primary w-100 fw-bold"><i class="fas fa-filter me-1"></i> تحديث ميزان المراجعة</button>
                </div>
            </form>
        </div>
    </div>

    <!-- مؤشر التوازن المحاسبي -->
    @php
        $isBalanced = round($grandTotal['close_debit'], 2) === round($grandTotal['close_credit'], 2)
                   && round($grandTotal['period_debit'], 2) === round($grandTotal['period_credit'], 2);
    @endphp
    <div class="alert {{ $isBalanced ? 'alert-success' : 'alert-danger' }} py-2 px-3 mb-3 d-flex justify-content-between align-items-center shadow-sm">
        <div class="fw-bold">
            @if($isBalanced)
                <i class="fas fa-check-circle me-1"></i> ميزان المراجعة متزن محاسبياً بالكامل (إجمالي المدين يطابق إجمالي الدائن).
            @else
                <i class="fas fa-exclamation-triangle me-1"></i> تنبيه رقابي: يوجد فرق في التوازن قدره ({{ number_format(abs($grandTotal['close_debit'] - $grandTotal['close_credit']), 2) }} ج.م).
            @endif
        </div>
        <span class="badge {{ $isBalanced ? 'bg-success' : 'bg-danger' }} font-monospace">
            {{ number_format($grandTotal['close_debit'], 2) }} = {{ number_format($grandTotal['close_credit'], 2) }} ج.م
        </span>
    </div>

    <!-- جدول ميزان المراجعة ذو الـ 6 خانات المحاسبي -->
    <div class="card shadow-sm border-0">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-striped table-hover table-sm mb-0 text-center align-middle" style="font-size: 0.86rem;">
                    <thead class="table-dark align-middle text-nowrap">
                        <tr>
                            <th rowspan="2" style="width: 10%;">كود الحساب</th>
                            <th rowspan="2" style="width: 24%; text-align: right; padding-right: 12px;">اسم الحساب</th>
                            <th colspan="2" class="bg-secondary text-white" style="width: 22%;">الرصيد الافتتاحي</th>
                            <th colspan="2" class="bg-primary text-white" style="width: 22%;">حركات الفترة</th>
                            <th colspan="2" class="bg-success text-white" style="width: 22%;">الرصيد الختامي</th>
                        </tr>
                        <tr>
                            <th class="bg-light text-dark">مدين</th>
                            <th class="bg-light text-dark">دائن</th>
                            <th class="bg-light text-dark">مدين</th>
                            <th class="bg-light text-dark">دائن</th>
                            <th class="bg-light text-dark">مدين</th>
                            <th class="bg-light text-dark">دائن</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($reportData as $row)
                        <tr>
                            <td class="fw-bold font-monospace">{{ $row['code'] }}</td>
                            <td class="text-end pe-2 fw-bold">
                                <a href="{{ route('reports.general_ledger', ['account_id' => $row['id'], 'start_date' => $startDate, 'end_date' => $endDate]) }}" class="text-decoration-none fw-bold" title="عرض الأستاذ العام">
                                    {{ $row['name'] }}
                                </a>
                            </td>
                            <td class="font-monospace">{{ $row['open_debit'] > 0 ? number_format($row['open_debit'], 2) : '-' }}</td>
                            <td class="font-monospace">{{ $row['open_credit'] > 0 ? number_format($row['open_credit'], 2) : '-' }}</td>
                            <td class="text-primary fw-bold font-monospace">{{ $row['period_debit'] > 0 ? number_format($row['period_debit'], 2) : '-' }}</td>
                            <td class="text-primary fw-bold font-monospace">{{ $row['period_credit'] > 0 ? number_format($row['period_credit'], 2) : '-' }}</td>
                            <td class="text-success fw-bold font-monospace">{{ $row['close_debit'] > 0 ? number_format($row['close_debit'], 2) : '-' }}</td>
                            <td class="text-danger fw-bold font-monospace">{{ $row['close_credit'] > 0 ? number_format($row['close_credit'], 2) : '-' }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="py-4 text-muted fw-bold">لا توجد حركات مالية مسجلة خلال الفترة المحددة.</td>
                        </tr>
                        @endforelse
                    </tbody>
                    <tfoot class="table-light fw-bold" style="border-top: 2px solid #000;">
                        <tr>
                            <td colspan="2" class="text-end pe-3 fs-6">الإجمالــــــــــي العام:</td>
                            <td class="font-monospace">{{ number_format($grandTotal['open_debit'], 2) }}</td>
                            <td class="font-monospace">{{ number_format($grandTotal['open_credit'], 2) }}</td>
                            <td class="text-primary font-monospace">{{ number_format($grandTotal['period_debit'], 2) }}</td>
                            <td class="text-primary font-monospace">{{ number_format($grandTotal['period_credit'], 2) }}</td>
                            <td class="text-success fs-6 font-monospace">{{ number_format($grandTotal['close_debit'], 2) }}</td>
                            <td class="text-danger fs-6 font-monospace">{{ number_format($grandTotal['close_credit'], 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    <!-- التوقيعات الرسمية المعتمدة للقوائم المالية -->
    @include('partials.print_signatures', ['department' => 'financial_reports'])
</div>
@endsection