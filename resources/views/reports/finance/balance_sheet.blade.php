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

    <!-- شريط تحذير الخلل في توازن الميزانية إن وجد (فحص النزاهة الصارم) -->
    @if(empty($is_balanced))
        <div class="alert alert-danger shadow-sm border-danger border-2 mb-4 p-3 d-flex align-items-center gap-3">
            <i class="fas fa-triangle-exclamation fa-2x text-danger"></i>
            <div>
                <h5 class="fw-bold mb-1 text-danger">تحذير تدقيق جنائي: الميزانية العمومية غير متزنة!</h5>
                <p class="mb-0 small text-dark">
                    يوجد فارق قدره <strong>{{ number_format(abs($difference), 2) }} ج.م</strong> بين إجمالي الأصول وإجمالي (الخصوم + حقوق الملكية). 
                    وفقاً لدستور النظام (AGENTS.md) يُمنع إخفاء الفارق أو معالجته بقيود وهمية، ويجب مراجعة وتدقيق قيود الفترة فوراً.
                </p>
            </div>
        </div>
    @endif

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
                            <i class="fas fa-lock me-1"></i> معتمدة ومجمدة رسمياً ({{ $snapshot?->locked_at?->format('Y-m-d') ?? date('Y-m-d') }})
                        </span>
                    @else
                        <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">
                            <i class="fas fa-stamp me-1"></i> وثيقة رسمية معتمدة
                        </span>
                    @endif
                </div>
                <p class="text-muted mb-0 small">
                    كما في تاريخ <strong>{{ $as_of_date }}</strong>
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
                <div class="col-md-4">
                    <label class="form-label small fw-bold">كما في تاريخ</label>
                    <input type="date" name="as_of_date" value="{{ $as_of_date }}" class="form-control form-control-sm" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-bold">تاريخ المقارنة (اختياري)</label>
                    <input type="date" name="compare_date" value="{{ $compare_date }}" class="form-control form-control-sm">
                </div>
                <div class="col-md-4 d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm fw-bold px-3 w-100">
                        <i class="fas fa-sync-alt me-1"></i> تحديث الميزانية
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

    <!-- جدول الميزانية العمومية -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">
            <div class="table-responsive">
                <table class="table table-bordered align-middle mb-0" style="font-size: 0.95rem;">
                    <thead class="table-dark" style="background-color: #1A5276 !important;">
                        <tr>
                            <th class="text-center" style="width: 12%;">الكود</th>
                            <th style="width: 48%;">البيــــــان</th>
                            <th class="text-end" style="width: 20%;">الرصيد كما في {{ $as_of_date }} (ج.م)</th>
                            @if(!empty($compare_date))
                                <th class="text-end" style="width: 20%;">رصيد المقارنة {{ $compare_date }} (ج.م)</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        <!-- ================= 1. الأصول ================= -->
                        <tr class="table-primary fw-bold" style="font-size: 1.05rem;">
                            <td colspan="{{ !empty($compare_date) ? '4' : '3' }}" class="py-2">
                                <i class="fas fa-wallet me-1 text-primary"></i> أولاً: الأصـــــــــــول
                            </td>
                        </tr>

                        <!-- أ. الأصول المتداولة -->
                        <tr class="table-light fw-bold">
                            <td colspan="{{ !empty($compare_date) ? '4' : '3' }}" class="ps-3 py-1 text-secondary">
                                ( أ ) الأصول المتداولة
                            </td>
                        </tr>
                        @foreach($current_assets as $item)
                            <tr>
                                <td class="text-center font-monospace">{{ $item['code'] }}</td>
                                <td class="ps-4">{{ $item['name'] }}</td>
                                <td class="text-end fw-bold font-monospace">{{ number_format($item['current'], 2) }}</td>
                                @if(!empty($compare_date))
                                    <td class="text-end font-monospace text-muted">{{ number_format($item['previous'], 2) }}</td>
                                @endif
                            </tr>
                        @endforeach
                        <tr class="fw-bold" style="background-color: #F8F9FA;">
                            <td class="text-center">11</td>
                            <td class="ps-3">مجموع الأصول المتداولة</td>
                            <td class="text-end fw-bold font-monospace">{{ number_format($total_current_assets, 2) }}</td>
                            @if(!empty($compare_date))
                                <td class="text-end font-monospace text-muted">{{ number_format($total_current_assets, 2) }}</td>
                            @endif
                        </tr>

                        <!-- ب. الأصول غير المتداولة والاستثمارات -->
                        <tr class="table-light fw-bold">
                            <td colspan="{{ !empty($compare_date) ? '4' : '3' }}" class="ps-3 py-1 text-secondary">
                                ( ب ) الأصول غير المتداولة والاستثمارات
                            </td>
                        </tr>
                        @foreach($non_current_assets as $item)
                            <tr>
                                <td class="text-center font-monospace">{{ $item['code'] }}</td>
                                <td class="ps-4">{{ $item['name'] }}</td>
                                <td class="text-end fw-bold font-monospace">{{ number_format($item['current'], 2) }}</td>
                                @if(!empty($compare_date))
                                    <td class="text-end font-monospace text-muted">{{ number_format($item['previous'], 2) }}</td>
                                @endif
                            </tr>
                        @endforeach
                        <tr class="fw-bold" style="background-color: #F8F9FA;">
                            <td class="text-center">12</td>
                            <td class="ps-3">مجموع الأصول غير المتداولة والاستثمارات</td>
                            <td class="text-end fw-bold font-monospace">{{ number_format($total_non_current_assets, 2) }}</td>
                            @if(!empty($compare_date))
                                <td class="text-end font-monospace text-muted">{{ number_format($total_non_current_assets, 2) }}</td>
                            @endif
                        </tr>

                        <!-- إجمالي الأصول -->
                        <tr class="fw-bold table-success" style="font-size: 1.1rem;">
                            <td class="text-center">1</td>
                            <td class="fw-bold">إجمالي الأصــــــول</td>
                            <td class="text-end fw-bold font-monospace text-success border-top-2" style="border-bottom: 4px double #1A5276;">
                                {{ number_format($total_assets_current, 2) }}
                            </td>
                            @if(!empty($compare_date))
                                <td class="text-end fw-bold font-monospace text-success border-top-2" style="border-bottom: 4px double #1A5276;">
                                    {{ number_format($total_assets_previous, 2) }}
                                </td>
                            @endif
                        </tr>

                        <!-- فاصل مرئي -->
                        <tr><td colspan="{{ !empty($compare_date) ? '4' : '3' }}" class="py-3 bg-white border-0"></td></tr>

                        <!-- ================= 2. الخصوم وحقوق الملكية ================= -->
                        <tr class="table-danger fw-bold" style="font-size: 1.05rem;">
                            <td colspan="{{ !empty($compare_date) ? '4' : '3' }}" class="py-2">
                                <i class="fas fa-scale-balanced me-1 text-danger"></i> ثانياً: الخصوم وحقوق الملكية
                            </td>
                        </tr>

                        <!-- أ. الخصوم المتداولة -->
                        <tr class="table-light fw-bold">
                            <td colspan="{{ !empty($compare_date) ? '4' : '3' }}" class="ps-3 py-1 text-secondary">
                                ( أ ) الخصوم المتداولة
                            </td>
                        </tr>
                        @foreach($current_liabilities as $item)
                            <tr>
                                <td class="text-center font-monospace">{{ $item['code'] }}</td>
                                <td class="ps-4">{{ $item['name'] }}</td>
                                <td class="text-end fw-bold font-monospace">{{ number_format($item['current'], 2) }}</td>
                                @if(!empty($compare_date))
                                    <td class="text-end font-monospace text-muted">{{ number_format($item['previous'], 2) }}</td>
                                @endif
                            </tr>
                        @endforeach

                        <!-- ب. الخصوم طويلة الأجل -->
                        <tr class="table-light fw-bold">
                            <td colspan="{{ !empty($compare_date) ? '4' : '3' }}" class="ps-3 py-1 text-secondary">
                                ( ب ) الخصوم طويلة الأجل والالتزامات التأمينية
                            </td>
                        </tr>
                        @foreach($long_term_liabilities as $item)
                            <tr>
                                <td class="text-center font-monospace">{{ $item['code'] }}</td>
                                <td class="ps-4">{{ $item['name'] }}</td>
                                <td class="text-end fw-bold font-monospace">{{ number_format($item['current'], 2) }}</td>
                                @if(!empty($compare_date))
                                    <td class="text-end font-monospace text-muted">{{ number_format($item['previous'], 2) }}</td>
                                @endif
                            </tr>
                        @endforeach
                        <tr class="fw-bold" style="background-color: #F8F9FA;">
                            <td class="text-center">2</td>
                            <td class="ps-3">مجموع الخصوم والالتزامات</td>
                            <td class="text-end fw-bold font-monospace">{{ number_format($total_liabilities_current, 2) }}</td>
                            @if(!empty($compare_date))
                                <td class="text-end font-monospace text-muted">{{ number_format($total_liabilities_previous, 2) }}</td>
                            @endif
                        </tr>

                        <!-- ج. حقوق الملكية -->
                        <tr class="table-light fw-bold">
                            <td colspan="{{ !empty($compare_date) ? '4' : '3' }}" class="ps-3 py-1 text-secondary">
                                ( ج ) حقوق الملكية والاحتياطيات
                            </td>
                        </tr>
                        @foreach($equity_items as $item)
                            <tr>
                                <td class="text-center font-monospace">{{ $item['code'] }}</td>
                                <td class="ps-4">{{ $item['name'] }}</td>
                                <td class="text-end fw-bold font-monospace">{{ number_format($item['current'], 2) }}</td>
                                @if(!empty($compare_date))
                                    <td class="text-end font-monospace text-muted">{{ number_format($item['previous'], 2) }}</td>
                                @endif
                            </tr>
                        @endforeach

                        <!-- فائض أو عجز الفترة الجارية -->
                        <tr class="{{ bccomp($period_surplus_current, '0', 2) >= 0 ? 'table-light' : 'table-warning' }}">
                            <td class="text-center font-monospace">SURPLUS</td>
                            <td class="ps-4">
                                {{ bccomp($period_surplus_current, '0', 2) >= 0 ? 'فائض الفترة الجاري غير المقفل' : 'عجز الفترة الجاري غير المقفل' }}
                                <small class="text-muted">(فرق الإيرادات والمصروفات حتى تاريخه)</small>
                            </td>
                            <td class="text-end fw-bold font-monospace {{ bccomp($period_surplus_current, '0', 2) >= 0 ? 'text-success' : 'text-danger' }}">
                                {{ bccomp($period_surplus_current, '0', 2) < 0 ? '(' . number_format(abs($period_surplus_current), 2) . ')' : number_format($period_surplus_current, 2) }}
                            </td>
                            @if(!empty($compare_date))
                                <td class="text-end font-monospace text-muted">
                                    {{ bccomp($period_surplus_previous, '0', 2) < 0 ? '(' . number_format(abs($period_surplus_previous), 2) . ')' : number_format($period_surplus_previous, 2) }}
                                </td>
                            @endif
                        </tr>

                        <!-- إجمالي الخصوم وحقوق الملكية -->
                        <tr class="fw-bold table-success" style="font-size: 1.1rem;">
                            <td class="text-center">2+3</td>
                            <td class="fw-bold">إجمالي الخصوم وحقوق الملكية</td>
                            <td class="text-end fw-bold font-monospace text-success border-top-2" style="border-bottom: 4px double #1A5276;">
                                {{ number_format($total_liab_equity_current, 2) }}
                            </td>
                            @if(!empty($compare_date))
                                <td class="text-end fw-bold font-monospace text-success border-top-2" style="border-bottom: 4px double #1A5276;">
                                    {{ number_format($total_liab_equity_previous, 2) }}
                                </td>
                            @endif
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- بطاقة التحقق من توازن المعادلة -->
            <div class="mt-4 p-3 rounded {{ !empty($is_balanced) ? 'bg-success-subtle text-success border border-success' : 'bg-danger-subtle text-danger border border-danger' }}">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <i class="fas {{ !empty($is_balanced) ? 'fa-check-circle' : 'fa-times-circle' }} me-2 fs-5"></i>
                        <strong>نتيجة فحص معادلة الميزانية:</strong>
                        <span>الأصول ({{ number_format($total_assets_current, 2) }} ج.م) = الخصوم وحقوق الملكية ({{ number_format($total_liab_equity_current, 2) }} ج.م)</span>
                    </div>
                    <div>
                        <span class="badge {{ !empty($is_balanced) ? 'bg-success' : 'bg-danger' }} fs-6 px-3 py-2">
                            {{ !empty($is_balanced) ? 'الميزانية متزنة تماماً (الفارق = 0.00 ج.م)' : 'اختلال توازن الميزانية (الفارق = ' . number_format($difference, 2) . ' ج.م)' }}
                        </span>
                    </div>
                </div>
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
