@extends('layouts.app')

@section('content')
<div class="container-fluid px-3 mt-3" dir="rtl">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 border-bottom pb-2 gap-2">
        <div>
            <h4 class="fw-bold mb-1"><i class="fas fa-chart-pie text-primary me-2"></i>قائمة الإيرادات والمصروفات للصندوق</h4>
            <small class="text-muted">التقرير الختامي لقياس فائض / عجز النشاط المالي عن الفترة من {{ $startDate }} إلى {{ $endDate }}</small>
        </div>
        <div class="d-flex flex-wrap gap-2 no-print">
            <a href="{{ route('reports.trial_balance', ['start_date' => $startDate, 'end_date' => $endDate]) }}" class="btn btn-sm btn-outline-secondary fw-bold">
                <i class="fas fa-balance-scale me-1"></i> ميزان المراجعة
            </a>
            <a href="{{ route('reports.balance_sheet', ['as_of' => $endDate]) }}" class="btn btn-sm btn-outline-secondary fw-bold">
                <i class="fas fa-landmark me-1"></i> المركز المالي
            </a>
            <a href="{{ route('reports.income_statement.export', ['start_date' => $startDate, 'end_date' => $endDate]) }}" class="btn btn-sm btn-success fw-bold px-3">
                <i class="fas fa-file-excel me-1"></i> تصدير إكسيل
            </a>
            <button onclick="window.print()" class="btn btn-sm btn-primary fw-bold px-3">
                <i class="fas fa-print me-1"></i> طباعة القائمة
            </button>
        </div>
    </div>

    <!-- فلتر الفترة -->
    <div class="card shadow-sm mb-3 border-0 no-print">
        <div class="card-body p-3">
            <form action="{{ route('reports.income_statement') }}" method="GET" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label fw-bold small mb-1">من تاريخ</label>
                    <input type="date" name="start_date" class="form-control form-control-sm" value="{{ $startDate }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-bold small mb-1">إلى تاريخ</label>
                    <input type="date" name="end_date" class="form-control form-control-sm" value="{{ $endDate }}">
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-sm btn-primary w-100 fw-bold"><i class="fas fa-sync-alt me-1"></i> احتساب النتائج</button>
                </div>
            </form>
        </div>
    </div>

    <div class="row g-3">
        <!-- جدول الإيرادات -->
        <div class="col-md-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header bg-success text-white fw-bold py-2 px-3">
                    <i class="fas fa-arrow-down me-1"></i> أولاً: إيرادات وعوائد الصندوق
                </div>
                <div class="card-body p-0">
                    <table class="table table-bordered table-striped table-sm mb-0 align-middle">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 22%;">الكود</th>
                                <th style="width: 53%;">بند الإيراد</th>
                                <th style="width: 25%;" class="text-end">المبلغ (ج.م)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($revenues as $rev)
                            <tr>
                                <td class="font-monospace fw-bold">{{ $rev['code'] }}</td>
                                <td class="fw-bold">
                                    @if(!empty($rev['id']))
                                        <a href="{{ route('reports.general_ledger', ['account_id' => $rev['id'], 'start_date' => $startDate, 'end_date' => $endDate]) }}" class="text-decoration-none">
                                            {{ $rev['name'] }}
                                        </a>
                                    @else
                                        {{ $rev['name'] }}
                                    @endif
                                </td>
                                <td class="text-end text-success fw-bold font-monospace">{{ number_format($rev['amount'], 2) }}</td>
                            </tr>
                            @empty
                            <tr><td colspan="3" class="text-center py-3 text-muted">لا توجد إيرادات مسجلة خلال هذه الفترة</td></tr>
                            @endforelse
                        </tbody>
                        <tfoot class="table-light fw-bold">
                            <tr>
                                <td colspan="2" class="text-end">إجمالي الإيرادات:</td>
                                <td class="text-end text-success fs-6 font-monospace">{{ number_format($totalRevenues, 2) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        <!-- جدول المصروفات -->
        <div class="col-md-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header bg-danger text-white fw-bold py-2 px-3">
                    <i class="fas fa-arrow-up me-1"></i> ثانياً: المصروفات والأعباء المالية
                </div>
                <div class="card-body p-0">
                    <table class="table table-bordered table-striped table-sm mb-0 align-middle">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 22%;">الكود</th>
                                <th style="width: 53%;">بند المصروف</th>
                                <th style="width: 25%;" class="text-end">المبلغ (ج.م)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($expenses as $exp)
                            <tr>
                                <td class="font-monospace fw-bold">{{ $exp['code'] }}</td>
                                <td class="fw-bold">
                                    @if(!empty($exp['id']))
                                        <a href="{{ route('reports.general_ledger', ['account_id' => $exp['id'], 'start_date' => $startDate, 'end_date' => $endDate]) }}" class="text-decoration-none">
                                            {{ $exp['name'] }}
                                        </a>
                                    @else
                                        {{ $exp['name'] }}
                                    @endif
                                </td>
                                <td class="text-end text-danger fw-bold font-monospace">{{ number_format($exp['amount'], 2) }}</td>
                            </tr>
                            @empty
                            <tr><td colspan="3" class="text-center py-3 text-muted">لا توجد مصروفات مسجلة خلال هذه الفترة</td></tr>
                            @endforelse
                        </tbody>
                        <tfoot class="table-light fw-bold">
                            <tr>
                                <td colspan="2" class="text-end">إجمالي المصروفات:</td>
                                <td class="text-end text-danger fs-6 font-monospace">{{ number_format($totalExpenses, 2) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- صافي النتيجة (فائض أو عجز) -->
    <div class="card shadow-sm mt-4 text-center {{ $netSurplus >= 0 ? 'border-success' : 'border-danger' }}" style="border-width: 2px;">
        <div class="card-body py-4">
            <h5 class="fw-bold text-muted mb-2">صافي نتيجة نشاط الصندوق عن الفترة المحددة</h5>
            @if($netSurplus >= 0)
                <h2 class="fw-bold text-success mb-1 font-monospace">
                    <i class="fas fa-check-circle me-2"></i>فائض النشاط: {{ number_format($netSurplus, 2) }} ج.م
                </h2>
                <small class="text-muted">يمثل زيادة إيرادات الصندوق عن نفقاته ومصروفاته التشغيلية والبنكية</small>
            @else
                <h2 class="fw-bold text-danger mb-1 font-monospace">
                    <i class="fas fa-exclamation-triangle me-2"></i>عجز النشاط: {{ number_format(abs($netSurplus), 2) }} ج.م
                </h2>
                <small class="text-muted">يمثل زيادة المصروفات عن الإيرادات المحققة</small>
            @endif
        </div>
    </div>

    <!-- التوقيعات الرسمية المعتمدة لقائمة الدخل -->
    @include('partials.print_signatures', ['department' => 'financial_reports'])
</div>
@endsection