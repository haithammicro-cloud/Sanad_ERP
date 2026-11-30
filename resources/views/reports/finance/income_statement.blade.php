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
                <div class="d-flex align-items-center gap-2 mb-1">
                    <h3 class="fw-bold mb-0 text-dark" style="color: #1A5276 !important;">
                        {{ $report->title() }}
                    </h3>
                    @if(!empty($is_frozen))
                        <span class="badge bg-primary px-3 py-2">
                            <i class="fas fa-lock me-1"></i> معتمد ومجمد رسمياً ({{ $snapshot?->locked_at?->format('Y-m-d') ?? date('Y-m-d') }})
                        </span>
                    @else
                        <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">
                            <i class="fas fa-stamp me-1"></i> وثيقة رسمية معتمدة
                        </span>
                    @endif
                </div>
                <p class="text-muted mb-0 small">
                    عن الفترة المالية من <strong>{{ $date_from }}</strong> إلى <strong>{{ $date_to }}</strong>
                    — لائحة الصندوق (قرار وزير الاقتصاد 548 لسنة 1994)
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

    <!-- نموذج الفلاتر -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-3">
            <form action="{{ route('reports.show', $report::key()) }}" method="GET" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small fw-bold">من تاريخ</label>
                    <input type="date" name="date_from" value="{{ $date_from }}" class="form-control form-control-sm" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold">إلى تاريخ</label>
                    <input type="date" name="date_to" value="{{ $date_to }}" class="form-control form-control-sm" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold">مقارنة بالسنة السابقة</label>
                    <select name="compare_previous" class="form-select form-select-sm">
                        <option value="0" {{ empty($compare_previous) ? 'selected' : '' }}>بدون مقارنة</option>
                        <option value="1" {{ !empty($compare_previous) ? 'selected' : '' }}>مقارنة بالسنة السابقة</option>
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm fw-bold px-3 w-100">
                        <i class="fas fa-sync-alt me-1"></i> تحديث القائمة
                    </button>
                    @if(!empty($is_frozen))
                        <button type="submit" name="recompute" value="1" class="btn btn-warning btn-sm fw-bold text-nowrap" title="إعادة الاحتساب مع تجاوز التجميد">
                            <i class="fas fa-bolt"></i> إعادة احتساب
                        </button>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- بطاقة القائمة المالية -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">
            <div class="table-responsive">
                <table class="table table-bordered align-middle mb-0" style="font-size: 0.95rem;">
                    <thead class="table-dark" style="background-color: #1A5276 !important;">
                        <tr>
                            <th class="text-center" style="width: 12%;">الكود</th>
                            <th style="width: 48%;">البيــــــان</th>
                            <th class="text-end" style="width: 20%;">الفترة الحالية (ج.م)</th>
                            @if(!empty($compare_previous))
                                <th class="text-end" style="width: 20%;">الفترة السابقة (ج.م)</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        <!-- 1. الإيرادات -->
                        <tr class="table-primary fw-bold">
                            <td colspan="{{ !empty($compare_previous) ? '4' : '3' }}" class="py-2">
                                <i class="fas fa-arrow-circle-up me-1 text-success"></i> أولاً: الإيرادات التأمينية والاستثمارية
                            </td>
                        </tr>
                        @forelse($revenues as $rev)
                            <tr>
                                <td class="text-center font-monospace">{{ $rev['code'] }}</td>
                                <td class="ps-4">{{ $rev['name'] }}</td>
                                <td class="text-end fw-bold font-monospace">{{ number_format($rev['current'], 2) }}</td>
                                @if(!empty($compare_previous))
                                    <td class="text-end font-monospace text-muted">{{ number_format($rev['previous'], 2) }}</td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ !empty($compare_previous) ? '4' : '3' }}" class="text-center py-3 text-muted">
                                    لا توجد إيرادات مسجلة خلال الفترة المحددة.
                                </td>
                            </tr>
                        @endforelse
                        <tr class="fw-bold" style="background-color: #E8F8F5;">
                            <td class="text-center">4</td>
                            <td class="fw-bold">إجمالي الإيرادات</td>
                            <td class="text-end fw-bold font-monospace text-success border-top-2" style="border-bottom: 3px double #1A5276;">
                                {{ number_format($total_revenues_current, 2) }}
                            </td>
                            @if(!empty($compare_previous))
                                <td class="text-end fw-bold font-monospace text-success border-top-2" style="border-bottom: 3px double #1A5276;">
                                    {{ number_format($total_revenues_previous, 2) }}
                                </td>
                            @endif
                        </tr>

                        <!-- سطر فاصل -->
                        <tr><td colspan="{{ !empty($compare_previous) ? '4' : '3' }}" class="py-2 bg-light border-0"></td></tr>

                        <!-- 2. المصروفات -->
                        <tr class="table-danger fw-bold">
                            <td colspan="{{ !empty($compare_previous) ? '4' : '3' }}" class="py-2">
                                <i class="fas fa-arrow-circle-down me-1 text-danger"></i> ثانياً: المصروفات التأمينية والإدارية
                            </td>
                        </tr>
                        @forelse($expenses as $exp)
                            <tr>
                                <td class="text-center font-monospace">{{ $exp['code'] }}</td>
                                <td class="ps-4">{{ $exp['name'] }}</td>
                                <td class="text-end fw-bold font-monospace">{{ number_format($exp['current'], 2) }}</td>
                                @if(!empty($compare_previous))
                                    <td class="text-end font-monospace text-muted">{{ number_format($exp['previous'], 2) }}</td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ !empty($compare_previous) ? '4' : '3' }}" class="text-center py-3 text-muted">
                                    لا توجد مصروفات مسجلة خلال الفترة المحددة.
                                </td>
                            </tr>
                        @endforelse
                        <tr class="fw-bold" style="background-color: #FDEDEC;">
                            <td class="text-center">5</td>
                            <td class="fw-bold">إجمالي المصروفات</td>
                            <td class="text-end fw-bold font-monospace text-danger border-top-2" style="border-bottom: 3px double #1A5276;">
                                {{ number_format($total_expenses_current, 2) }}
                            </td>
                            @if(!empty($compare_previous))
                                <td class="text-end fw-bold font-monospace text-danger border-top-2" style="border-bottom: 3px double #1A5276;">
                                    {{ number_format($total_expenses_previous, 2) }}
                                </td>
                            @endif
                        </tr>

                        <!-- سطر فاصل -->
                        <tr><td colspan="{{ !empty($compare_previous) ? '4' : '3' }}" class="py-2 bg-light border-0"></td></tr>

                        <!-- 3. صافي الفائض أو العجز -->
                        <tr class="fw-bold {{ bccomp($net_surplus_current, '0', 2) >= 0 ? 'table-success' : 'table-warning' }}" style="font-size: 1.1rem;">
                            <td class="text-center">#</td>
                            <td>
                                {{ bccomp($net_surplus_current, '0', 2) >= 0 ? 'صافي فائض الفترة التأمينية (يُرحّل للاحتياطي العام)' : 'صافي عجز الفترة التأمينية (يُغطى من الاحتياطي)' }}
                            </td>
                            <td class="text-end fw-bold font-monospace {{ bccomp($net_surplus_current, '0', 2) >= 0 ? 'text-success' : 'text-danger' }}" style="border-bottom: 4px double #1A5276;">
                                {{ bccomp($net_surplus_current, '0', 2) < 0 ? '(' . number_format(abs($net_surplus_current), 2) . ')' : number_format($net_surplus_current, 2) }}
                            </td>
                            @if(!empty($compare_previous))
                                <td class="text-end fw-bold font-monospace {{ bccomp($net_surplus_previous, '0', 2) >= 0 ? 'text-success' : 'text-danger' }}" style="border-bottom: 4px double #1A5276;">
                                    {{ bccomp($net_surplus_previous, '0', 2) < 0 ? '(' . number_format(abs($net_surplus_previous), 2) . ')' : number_format($net_surplus_previous, 2) }}
                                </td>
                            @endif
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- إيضاح وتوقيعات معتمدة -->
            <div class="row mt-5 pt-4 border-top text-center">
                <div class="col-4">
                    <p class="fw-bold mb-1">المحاسب المختص</p>
                    <p class="text-muted small">...................................</p>
                </div>
                <div class="col-4">
                    <p class="fw-bold mb-1">المدير المالي</p>
                    <p class="text-muted small">...................................</p>
                </div>
                <div class="col-4">
                    <p class="fw-bold mb-1">رئيس مجلس الإدارة</p>
                    <p class="text-muted small">...................................</p>
                </div>
            </div>
        </div>
    </div>

</div>
@endsection
