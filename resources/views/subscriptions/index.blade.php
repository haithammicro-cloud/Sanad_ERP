@extends('layouts.app')

@section('content')
<div class="container-fluid py-4" dir="{{ app()->getLocale() == 'ar' ? 'rtl' : 'ltr' }}">
    <!-- ترويسة الصفحة -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h2 class="fw-bold mb-1"><i class="fas fa-hand-holding-usd text-primary me-2"></i>{{ __('subscriptions.page_title') ?? 'إدارة الاشتراكات الشهرية' }}</h2>
            <p class="text-muted mb-0">{{ __('subscriptions.page_desc') ?? 'استيراد، توليد، وإدارة اشتراكات الأعضاء الثابتة والمتغيرة حسب الشهر' }}</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('subscriptions.annual_entity_report', ['year' => $year]) }}" class="btn btn-outline-primary fw-bold shadow-sm">
                <i class="fas fa-calendar-alt me-1"></i> كشف الاستقطاعات السنوي للجهات
            </a>
            <a href="{{ route('subscriptions.department_batch') }}" class="btn btn-warning fw-bold shadow-sm text-dark">
                <i class="fas fa-building-user me-1"></i> حافظة استقطاعات الإدارات
            </a>
            <a href="{{ route('subscription-enrollments.create') }}" class="btn btn-primary fw-bold shadow-sm">
                <i class="fas fa-user-plus me-1"></i> تأسيس اشتراك عضو
            </a>
            <button class="btn btn-success fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#createMonthMatrixModal">
                <i class="fas fa-table me-1"></i> + إدخال اشتراكات شهر لعضو (كافة البنود دفعة واحدة)
            </button>
            <button class="btn btn-outline-success fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#createSubscriptionModal">
                <i class="fas fa-plus-circle me-1"></i> + بند فردي
            </button>
            <button type="button" class="btn btn-outline-danger fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#batchReversalModal">
                <i class="fas fa-undo me-1"></i> إلغاء السداد بالقيد العكسي (لبند أو شهر كامل)
            </button>
            <a href="{{ route('subscriptions.import_report', ['month' => $month, 'year' => $year]) }}" target="_blank" class="btn btn-outline-info fw-bold shadow-sm">
                <i class="fas fa-file-excel me-1"></i> 📊 تقرير وفحص الاستيراد
            </a>
            <a href="{{ route('subscriptions.print_report', ['month' => $month, 'year' => $year]) }}" target="_blank" class="btn btn-dark fw-bold shadow-sm">
                <i class="fas fa-print me-1"></i> تقرير إجمالي الشهر
            </a>
            <a href="{{ route('subscriptions.dossier', ['year' => $year, 'month' => $month]) }}" target="_blank" class="btn btn-outline-dark fw-bold shadow-sm">
                <i class="fas fa-file-invoice-dollar me-1"></i> 📑 الحزمة الشاملة والقيود للشهر
            </a>
        </div>
    </div>

    <!-- رسائل التنبيه -->
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show fw-bold shadow-sm mb-3" role="alert">
            <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show fw-bold shadow-sm mb-3" role="alert">
            <i class="fas fa-exclamation-triangle me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger shadow-sm mb-3">
            <div class="fw-bold mb-1"><i class="fas fa-times-circle me-1"></i> يرجى تصحيح الأخطاء التالية:</div>
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- كارت تقرير نتائج استيراد الإكسيل المباشر -->
    @if(session('import_report'))
        @php $report = session('import_report'); @endphp
        <div class="card border-0 shadow-sm rounded-4 bg-white mb-4 border-top border-4 border-success">
            <div class="card-header bg-success bg-opacity-10 py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <span class="fw-bold text-success fs-5">
                    <i class="fas fa-chart-line me-2"></i>📊 تقرير مراجعة نتائج استيراد الاشتراكات الشهرية لشهر {{ $report['month'] }} / {{ $report['year'] }}
                </span>
                <div class="d-flex gap-2">
                    <a href="{{ route('subscriptions.import_report') }}" target="_blank" class="btn btn-sm btn-outline-success fw-bold">
                        <i class="fas fa-external-link-alt me-1"></i> فتح التقرير بصفحة مستقلة
                    </a>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close" onclick="this.closest('.card').remove()"></button>
                </div>
            </div>
            <div class="card-body p-4">
                <div class="row g-3 text-center mb-3">
                    <div class="col-md-3">
                        <div class="p-3 bg-light rounded-3 border">
                            <small class="text-muted fw-bold d-block mb-1">إجمالي الاشتراكات المحصلة</small>
                            <span class="fs-4 fw-bold text-success font-monospace">{{ number_format($report['total_amount'], 2) }} ج.م</span>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="p-3 bg-light rounded-3 border">
                            <small class="text-muted fw-bold d-block mb-1">عدد الأعضاء المطابقين</small>
                            <span class="fs-4 fw-bold text-primary font-monospace">{{ number_format($report['distinct_members_count']) }} عضو</span>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="p-3 bg-light rounded-3 border">
                            <small class="text-muted fw-bold d-block mb-1">إجمالي السجلات المدرجة</small>
                            <span class="fs-4 fw-bold text-dark font-monospace">{{ number_format($report['inserted_count']) }} سجل</span>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="p-3 bg-light rounded-3 border">
                            <small class="text-muted fw-bold d-block mb-1">صفوف غير مسجلة / أخطاء</small>
                            <span class="fs-4 fw-bold {{ count($report['unmatched_rows']) > 0 ? 'text-danger' : 'text-secondary' }} font-monospace">
                                {{ number_format(count($report['unmatched_rows'])) }} صف
                            </span>
                        </div>
                    </div>
                </div>

                @if(!empty($report['voucher']))
                    <div class="alert alert-info py-2 px-3 d-flex flex-wrap justify-content-between align-items-center mb-0">
                        <div>
                            <i class="fas fa-receipt me-1 text-primary"></i> <strong>سند القبض المولد:</strong> <span class="font-monospace text-dark">{{ $report['voucher']->voucher_number }}</span>
                            @if(!empty($report['journal_entry_id']))
                                <span class="ms-3"><i class="fas fa-balance-scale me-1 text-warning"></i> <strong>قيد اليومية:</strong> <span class="font-monospace text-dark">#{{ $report['journal_entry_id'] }}</span></span>
                            @endif
                        </div>
                        <a href="{{ route('subscriptions.dossier', ['year' => $report['year'], 'month' => $report['month']]) }}" class="btn btn-sm btn-outline-primary fw-bold">
                            <i class="fas fa-folder-open me-1"></i> عرض الحزمة الشاملة والدوسيه
                        </a>
                    </div>
                @endif

                @if(count($report['unmatched_rows']) > 0)
                    <div class="mt-3">
                        <h6 class="fw-bold text-danger mb-2"><i class="fas fa-exclamation-triangle me-1"></i> الصفوف التي لم يتم استيرادها لعدم مطابقة الرقم القومي بالنظام ({{ count($report['unmatched_rows']) }} صف):</h6>
                        <div class="table-responsive" style="max-height: 200px; overflow-y: auto;">
                            <table class="table table-sm table-bordered table-hover mb-0 text-center small">
                                <thead class="table-danger">
                                    <tr>
                                        <th>الرقم القومي بالملف</th>
                                        <th>الاسم بالملف</th>
                                        <th>رقم الموظف</th>
                                        <th>المبلغ</th>
                                        <th>السبب</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($report['unmatched_rows'] as $unmatched)
                                        <tr>
                                            <td class="font-monospace">{{ $unmatched['national_id'] }}</td>
                                            <td>{{ $unmatched['name'] }}</td>
                                            <td>{{ $unmatched['employee_id'] }}</td>
                                            <td class="font-monospace">{{ number_format($unmatched['amount'], 2) }}</td>
                                            <td class="text-danger">{{ $unmatched['reason'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    @endif

    <!-- شريط التوجيه المرحلي المتتابع (4-Stage Guided Workflow Pipeline) -->
    <div class="card shadow-sm border-0 mb-4 bg-white">
        <div class="card-header bg-dark text-white py-2 px-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <span class="small fw-bold">
                <i class="fas fa-project-diagram text-primary me-2"></i> مسار دورة عمل الاشتراكات والتحصيل لشهر {{ $month }} / {{ $year }}
            </span>
            <span class="badge bg-primary font-monospace">سند - نظام مالي متكامل</span>
        </div>
        <div class="card-body py-3">
            <div class="row text-center g-2 align-items-center">
                <div class="col-md-3">
                    <a href="{{ route('subscriptions.print_report', ['month' => $month, 'year' => $year]) }}" target="_blank" class="text-decoration-none">
                        <div class="p-2 rounded bg-light border border-secondary text-dark fw-bold d-flex align-items-center justify-content-center gap-2 hover-shadow">
                            <span class="badge bg-secondary text-white rounded-pill fs-6">1</span>
                            <span>1. مراجعة وتدقيق الشهر</span>
                            <i class="fas fa-print ms-1 text-muted"></i>
                        </div>
                    </a>
                </div>
                <div class="col-md-3">
                    <a href="{{ route('payroll_reconciliation.matrix', ['month' => $month, 'year' => $year]) }}" class="text-decoration-none">
                        <div class="p-2 rounded bg-light border border-primary text-primary fw-bold d-flex align-items-center justify-content-center gap-2 hover-shadow">
                            <span class="badge bg-primary text-white rounded-pill fs-6">2</span>
                            <span>2. مطابقة الخصومات والاعتماد</span>
                            <i class="fas fa-tasks ms-1 text-primary"></i>
                        </div>
                    </a>
                </div>
                <div class="col-md-3">
                    <a href="{{ route('payroll_reconciliation.index') }}" class="text-decoration-none">
                        <div class="p-2 rounded bg-light border border-success text-success fw-bold d-flex align-items-center justify-content-center gap-2 hover-shadow">
                            <span class="badge bg-success text-white rounded-pill fs-6">3</span>
                            <span>3. تسجيل سند التحصيل والإيداع</span>
                            <i class="fas fa-money-bill-wave ms-1 text-success"></i>
                        </div>
                    </a>
                </div>
                <div class="col-md-3">
                    <a href="{{ route('subscriptions.dossier', ['year' => $year, 'month' => $month]) }}" target="_blank" class="text-decoration-none">
                        <div class="p-2 rounded bg-primary text-white fw-bold shadow-sm d-flex align-items-center justify-content-center gap-2">
                            <span class="badge bg-white text-primary rounded-pill fs-6">4</span>
                            <span>4. الحزمة الشاملة والقيود</span>
                            <i class="fas fa-file-invoice-dollar ms-1"></i>
                        </div>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- بطاقة محددات الفترة والجهات والإحصائيات الشاملة -->
    <div class="card shadow-sm border-0 mb-4 bg-white">
        <div class="card-header bg-light py-2 px-3 d-flex justify-content-between align-items-center flex-wrap gap-2 border-bottom">
            <div class="d-flex align-items-center gap-2">
                <span class="fw-bold text-dark">
                    <i class="fas fa-filter text-primary me-1"></i> تصفية الاشتراكات حسب الفترة والجهات
                </span>
                @if(($periodType ?? 'single') === 'range')
                    <span class="badge bg-primary">فترة مخصصة: {{ sprintf('%02d', $fromMonth) }}/{{ $fromYear }} ⬅ {{ sprintf('%02d', $toMonth) }}/{{ $toYear }}</span>
                @else
                    <span class="badge bg-secondary">شهر محدد: {{ sprintf('%02d', $month) }} / {{ $year }}</span>
                @endif

                @if(!empty($selectedEntityIds))
                    <span class="badge bg-info text-dark">{{ count($selectedEntityIds) }} جهة مختارة</span>
                @endif
                @if(!empty($selectedDepartmentIds))
                    <span class="badge bg-dark">{{ count($selectedDepartmentIds) }} إدارة مختارة</span>
                @endif
            </div>

            <div class="d-flex align-items-center gap-2">
                <button class="btn btn-sm btn-outline-primary fw-bold" type="button" data-bs-toggle="collapse" data-bs-target="#advancedSubscriptionFilter" aria-expanded="{{ (($periodType ?? 'single') === 'range' || !empty($selectedEntityIds) || !empty($selectedDepartmentIds)) ? 'true' : 'false' }}">
                    <i class="fas fa-sliders-h me-1"></i> التصفية المتقدمة (فترات مخصصة وجهات متعددة)
                </button>
                @if(($periodType ?? 'single') === 'range' || !empty($selectedEntityIds) || !empty($selectedDepartmentIds) || !empty($search))
                    <a href="{{ route('subscriptions.index', ['tab' => $tab]) }}" class="btn btn-sm btn-outline-danger fw-bold" title="إلغاء كافة شروط التصفية والعودة للشهر الافتراضي">
                        <i class="fas fa-undo me-1"></i> إلغاء التصفية
                    </a>
                @endif
            </div>
        </div>

        <div class="card-body p-3">
            <div class="row align-items-center g-3">
                <div class="col-lg-6">
                    <!-- نموذج التصفية السريعة (شهر وسنة محددة) -->
                    <form action="{{ route('subscriptions.index') }}" method="GET" class="d-flex align-items-center gap-2 flex-wrap mb-2">
                        <input type="hidden" name="tab" value="{{ $tab }}">
                        <input type="hidden" name="period_type" value="single">
                        <label class="fw-bold text-dark text-nowrap mb-0"><i class="fas fa-calendar-alt text-primary me-1"></i> الشهر السريع:</label>
                        
                        <!-- اختيار الشهر من 1 إلى 12 -->
                        <select name="month" class="form-select form-select-sm fw-bold border-primary" style="width: 105px;" onchange="this.form.submit()">
                            @for($m=1; $m<=12; $m++)
                                <option value="{{ $m }}" {{ $m == $month && ($periodType ?? 'single') === 'single' ? 'selected' : '' }}>شهر {{ $m }}</option>
                            @endfor
                        </select>

                        <!-- اختيار السنة من 1994 إلى العام الحالي -->
                        <select name="year" class="form-select form-select-sm fw-bold border-primary font-monospace" style="width: 110px;" onchange="this.form.submit()">
                            @foreach($availableYears ?? range(date('Y'), 1994) as $yOption)
                                <option value="{{ $yOption }}" {{ $yOption == $year && ($periodType ?? 'single') === 'single' ? 'selected' : '' }}>{{ $yOption }}</option>
                            @endforeach
                        </select>

                        <button type="submit" class="btn btn-sm btn-primary fw-bold text-nowrap px-3">
                            <i class="fas fa-search me-1"></i> عرض
                        </button>
                    </form>

                    <!-- شريط الشهور السريعة للاختيار بنقرة واحدة -->
                    <div class="d-flex gap-1 flex-wrap align-items-center">
                        <small class="text-muted fw-bold me-1">شهور {{ $year }}:</small>
                        @for($m=1; $m<=12; $m++)
                            <a href="{{ route('subscriptions.index', ['month' => $m, 'year' => $year, 'tab' => $tab, 'period_type' => 'single']) }}" 
                               class="btn btn-sm py-0 px-2 fw-bold font-monospace {{ ($m == $month && ($periodType ?? 'single') === 'single') ? 'btn-primary shadow-sm' : 'btn-outline-secondary' }}" 
                               style="font-size: 0.78rem;">
                                {{ $m }}
                            </a>
                        @endfor
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="row g-2 text-center">
                        <div class="col-4">
                            <div class="p-2 rounded bg-light border">
                                <small class="text-muted d-block fw-bold">إجمالي الاشتراكات</small>
                                <span class="fw-bold fs-6 text-dark">{{ number_format($stats['total_amount'] ?? 0, 2) }} ج.م</span>
                                <small class="text-muted d-block font-monospace">({{ $stats['total_count'] ?? 0 }} سجل)</small>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="p-2 rounded bg-success bg-opacity-10 border border-success border-opacity-25">
                                <small class="text-success d-block fw-bold">المسدد فعلياً</small>
                                <span class="fw-bold fs-6 text-success">{{ number_format($stats['paid_amount'] ?? 0, 2) }} ج.م</span>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="p-2 rounded bg-danger bg-opacity-10 border border-danger border-opacity-25">
                                <small class="text-danger d-block fw-bold">غير المسدد (معلق)</small>
                                <span class="fw-bold fs-6 text-danger">{{ number_format($stats['unpaid_amount'] ?? 0, 2) }} ج.م</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- لوحة التصفية المتقدمة للجهات والفترات المخصصة -->
            <div class="collapse {{ (($periodType ?? 'single') === 'range' || !empty($selectedEntityIds) || !empty($selectedDepartmentIds)) ? 'show' : '' }} mt-3 pt-3 border-top" id="advancedSubscriptionFilter">
                <form action="{{ route('subscriptions.index') }}" method="GET">
                    <input type="hidden" name="tab" value="{{ $tab }}">
                    <input type="hidden" name="period_type" value="range">
                    @if(!empty($search))
                        <input type="hidden" name="search" value="{{ $search }}">
                    @endif

                    <div class="row g-3 bg-light p-3 rounded border">
                        <!-- الفترة المخصصة من -->
                        <div class="col-md-3">
                            <label class="form-label fw-bold small text-primary">
                                <i class="fas fa-calendar me-1"></i> من فترة (شهر / سنة):
                            </label>
                            <div class="d-flex gap-1">
                                <select name="from_month" class="form-select form-select-sm fw-bold">
                                    @for($m=1; $m<=12; $m++)
                                        <option value="{{ $m }}" {{ $m == ($fromMonth ?? 1) ? 'selected' : '' }}>شهر {{ $m }}</option>
                                    @endfor
                                </select>
                                <select name="from_year" class="form-select form-select-sm fw-bold font-monospace">
                                    @foreach($availableYears ?? range(date('Y'), 1994) as $yOption)
                                        <option value="{{ $yOption }}" {{ $yOption == ($fromYear ?? $year) ? 'selected' : '' }}>{{ $yOption }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <!-- الفترة المخصصة إلى -->
                        <div class="col-md-3">
                            <label class="form-label fw-bold small text-primary">
                                <i class="fas fa-calendar-check me-1"></i> إلى فترة (شهر / سنة):
                            </label>
                            <div class="d-flex gap-1">
                                <select name="to_month" class="form-select form-select-sm fw-bold">
                                    @for($m=1; $m<=12; $m++)
                                        <option value="{{ $m }}" {{ $m == ($toMonth ?? $month) ? 'selected' : '' }}>شهر {{ $m }}</option>
                                    @endfor
                                </select>
                                <select name="to_year" class="form-select form-select-sm fw-bold font-monospace">
                                    @foreach($availableYears ?? range(date('Y'), 1994) as $yOption)
                                        <option value="{{ $yOption }}" {{ $yOption == ($toYear ?? $year) ? 'selected' : '' }}>{{ $yOption }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <!-- اختيار أكثر من جهة -->
                        <div class="col-md-3">
                            <label class="form-label fw-bold small text-dark">
                                <i class="fas fa-landmark me-1 text-primary"></i> الجهات المستهدفة (متعدد):
                            </label>
                            <select name="entity_ids[]" class="form-select form-select-sm" multiple size="3" title="اضغط باستمرار على Ctrl لاختيار أكثر من جهة">
                                @foreach($allEntities as $ent)
                                    <option value="{{ $ent->id }}" {{ in_array($ent->id, $selectedEntityIds ?? []) ? 'selected' : '' }}>
                                        {{ $ent->name }}
                                    </option>
                                @endforeach
                            </select>
                            <small class="text-muted" style="font-size: 0.72rem;">اضغط Ctrl لتحديد أكثر من جهة</small>
                        </div>

                        <!-- اختيار أكثر من إدارة -->
                        <div class="col-md-3">
                            <label class="form-label fw-bold small text-dark">
                                <i class="fas fa-sitemap me-1 text-primary"></i> الإدارات التابعة (متعدد):
                            </label>
                            <select name="department_ids[]" class="form-select form-select-sm" multiple size="3" title="اضغط باستمرار على Ctrl لاختيار أكثر من إدارة">
                                @foreach($allDepartments as $dept)
                                    <option value="{{ $dept->id }}" {{ in_array($dept->id, $selectedDepartmentIds ?? []) ? 'selected' : '' }}>
                                        {{ $dept->name }}
                                    </option>
                                @endforeach
                            </select>
                            <small class="text-muted" style="font-size: 0.72rem;">اضغط Ctrl لتحديد أكثر من إدارة</small>
                        </div>

                        <!-- زر التنفيذ والحفظ والتصدير -->
                        <div class="col-12 d-flex justify-content-between align-items-center flex-wrap gap-2 pt-2 border-top">
                            <div class="small text-muted">
                                <i class="fas fa-info-circle me-1"></i> عند تحديد فترة مخصصة وجهات معينة، يتم حصر واحتساب إجماليات الاشتراكات وتدرجها وتصديرها بدقة لكافة الجهات والشهور المحددة.
                            </div>
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary btn-sm fw-bold px-4 shadow-sm">
                                    <i class="fas fa-check me-1"></i> تطبيق التصفية المخصصة
                                </button>
                                <a href="{{ route('subscriptions.index', ['tab' => $tab]) }}" class="btn btn-outline-secondary btn-sm fw-bold">
                                    إعادة ضبط
                                </a>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- التبويبات الرئيسية (Tabs) لتنظيم العرض مع الحفاظ على الفلاتر -->
    <ul class="nav nav-pills nav-fill mb-4 bg-white p-2 rounded shadow-sm border" id="subscriptionsTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <a class="nav-link py-2 px-3 fw-bold {{ $tab == 'fixed' ? 'active bg-primary text-white shadow-sm' : 'text-dark' }}" 
               href="{{ route('subscriptions.index', array_merge(request()->query(), ['tab' => 'fixed'])) }}">
                <i class="fas fa-receipt me-1"></i> 1. الاشتراكات الثابتة
                <span class="small d-block opacity-75 fw-normal">(الأساسي، اشتراك أول مرة، إجازة، سنوات سابقة)</span>
            </a>
        </li>
        <li class="nav-item" role="presentation">
            <a class="nav-link py-2 px-3 fw-bold {{ $tab == 'variable' ? 'active bg-primary text-white shadow-sm' : 'text-dark' }}" 
               href="{{ route('subscriptions.index', array_merge(request()->query(), ['tab' => 'variable'])) }}">
                <i class="fas fa-coins me-1"></i> 2. الاشتراكات المتغيرة
                <span class="small d-block opacity-75 fw-normal">(المتغير، الدفعة، الحوافز، السهر، المكافآت)</span>
            </a>
        </li>
        <li class="nav-item" role="presentation">
            <a class="nav-link py-2 px-3 fw-bold {{ $tab == 'all' ? 'active bg-secondary text-white shadow-sm' : 'text-dark' }}" 
               href="{{ route('subscriptions.index', array_merge(request()->query(), ['tab' => 'all'])) }}">
                <i class="fas fa-list-ul me-1"></i> 3. كافة الاشتراكات
                <span class="small d-block opacity-75 fw-normal">(عرض شامل لجميع بنود اشتراكات الشهر)</span>
            </a>
        </li>
        <li class="nav-item" role="presentation">
            <a class="nav-link py-2 px-3 fw-bold {{ $tab == 'operations' ? 'active bg-dark text-white shadow-sm' : 'text-dark' }}" 
               href="{{ route('subscriptions.index', array_merge(request()->query(), ['tab' => 'operations'])) }}">
                <i class="fas fa-cogs me-1"></i> 4. العمليات والاستيراد
                <span class="small d-block opacity-75 fw-normal">(استيراد ملف Excel، التوليد المجمع)</span>
            </a>
        </li>
        <li class="nav-item" role="presentation">
            <a class="nav-link py-2 px-3 fw-bold {{ $tab == 'archive' ? 'active bg-info text-dark shadow-sm' : 'text-dark' }}" 
               href="{{ route('subscriptions.index', array_merge(request()->query(), ['tab' => 'archive'])) }}">
                <i class="fas fa-archive me-1"></i> 5. الأرشيف السنوي (32 عاماً)
                <span class="small d-block opacity-75 fw-normal">(إجماليات ومقارنة السنوات 1994 - {{ date('Y') }})</span>
            </a>
        </li>
    </ul>

    @if($tab == 'operations')
        <!-- ==================== تبويب العمليات والاستيراد والتوليد ==================== -->
        <div class="row g-4">
            <!-- 1. كارت استيراد وتصدير الإكسيل (النموذج الموحد) -->
            <div class="col-lg-6">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center py-3 flex-wrap gap-2">
                        <span class="fw-bold"><i class="fas fa-file-excel text-success me-2"></i>استيراد الاشتراكات الشهرية عبر Excel</span>
                        <div class="d-flex gap-2">
                            <a href="{{ route('subscriptions.import_report', ['month' => $month, 'year' => $year]) }}" target="_blank" class="btn btn-sm btn-outline-light fw-bold px-3">
                                <i class="fas fa-chart-line me-1 text-info"></i> تقرير فحص نتائج الاستيراد
                            </a>
                            <a href="{{ route('subscriptions.template') }}" class="btn btn-sm btn-success fw-bold text-white shadow-sm px-3">
                                <i class="fas fa-download me-1"></i> تحميل قالب ملف الإكسيل (4 أعمدة)
                            </a>
                        </div>
                    </div>
                    <div class="card-body bg-light p-4">
                        <form action="{{ route('subscriptions.import') }}" method="POST" enctype="multipart/form-data" onsubmit="const btn = this.querySelector('button[type=submit]'); if(btn){ btn.disabled = true; btn.innerHTML = '<i class=\'fas fa-spinner fa-spin me-1\'></i> جاري الاستيراد...'; }">
                            @csrf
                            
                            <div class="row g-3 mb-3">
                                <div class="col-md-4">
                                    <label class="form-label fw-bold text-primary">شهر الاستحقاق الرئيسي *</label>
                                    <input type="number" name="month" value="{{ $month }}" min="1" max="12" class="form-control" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-bold text-primary">السنة *</label>
                                    <input type="number" name="year" value="{{ $year }}" min="1994" class="form-control" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-bold text-primary">تاريخ الاستقطاع *</label>
                                    <input type="date" name="deduction_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                                </div>
                                <div class="col-12">
                                    <label class="form-label fw-bold text-muted small">تطبيق الاستيراد على عدة أشهر دفعة واحدة (اختياري - G7A-02):</label>
                                    <div class="d-flex flex-wrap gap-2 p-2 bg-white rounded border">
                                        @for($m = 1; $m <= 12; $m++)
                                            <div class="form-check form-check-inline m-0">
                                                <input class="form-check-input" type="checkbox" name="months[]" value="{{ $m }}" id="m_check_{{ $m }}" {{ $m == $month ? 'checked' : '' }}>
                                                <label class="form-check-label small px-1" for="m_check_{{ $m }}">شهر {{ $m }}</label>
                                            </div>
                                        @endfor
                                    </div>
                                    <small class="text-muted">عند تحديد عدة أشهر، يتم توليد سجلات مستقلة لكل شهر مع المفتاح الفريد، مع مراعاة حظر شهور الإجازات بدون مرتب آلياً.</small>
                                </div>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-bold text-primary">نوع الاشتراك *</label>
                                    <select name="subscription_type_id" id="import_subscription_type_id" class="form-select" required onchange="updateImportDetailsDropdown()">
                                        <option value="" disabled selected>-- اختر النوع --</option>
                                        @foreach($subscriptionTypes as $type)
                                            <option value="{{ $type->id }}">{{ $type->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold text-primary">بند الاشتراك *</label>
                                    <select name="subscription_detail_id" id="import_subscription_detail_id" class="form-select" required>
                                        <option value="" disabled selected>-- اختر البند --</option>
                                    </select>
                                </div>
                            </div>

                            <hr class="my-3">

                            <!-- بانر تحميل القالب المعتمد المباشر -->
                            <div class="p-3 bg-white border border-success border-2 rounded-3 mb-3 d-flex justify-content-between align-items-center flex-wrap gap-2 shadow-xs">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="fas fa-file-excel text-success fs-3"></i>
                                    <div>
                                        <div class="fw-bold text-success">قالب إكسيل تسجيل الاشتراكات الشهرية المعتمد (Excel Template)</div>
                                        <div class="small text-muted">قم بتحميل القالب وتعبئة بيانات الأعضاء والاشتراكات لضمان الاستيراد بدون أي أخطاء.</div>
                                    </div>
                                </div>
                                <a href="{{ route('subscriptions.template') }}" class="btn btn-success fw-bold px-3 py-2 text-white shadow-sm">
                                    <i class="fas fa-download me-1"></i> تحميل القالب المعتمد (.xlsx)
                                </a>
                            </div>

                            <div class="mb-3">
                                <label for="subscriptions-excel-file" class="form-label fw-bold">اختر ملف الإكسيل (Excel): <span class="text-danger">*</span></label>
                                <input id="subscriptions-excel-file" type="file" name="file" accept=".xlsx,.xls" class="form-control" required>
                                <small class="text-muted d-block mt-1">⚠️ يجب أن يحتوي الملف على 4 أعمدة فقط: (الرقم القومي، الاسم، كود الموظف، قيمة الاشتراك المستقطع).</small>
                            </div>

                            <div class="d-flex justify-content-between align-items-center mt-4">
                                <a href="{{ route('subscriptions.export', request()->all()) }}" class="btn btn-outline-success fw-bold">
                                    <i class="fas fa-file-export me-1"></i> تصدير الكشف الحالي Excel
                                </a>
                                <button type="submit" class="btn btn-dark fw-bold px-4 py-2">
                                    <i class="fas fa-upload me-1"></i> استيراد وتسجيل الاشتراكات
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- 2. كارت التوليد الآلي لاشتراكات الشهر -->
            <div class="col-lg-6">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-header bg-primary text-white fw-bold py-3">
                        <i class="fas fa-cogs me-2"></i>التوليد والاحتساب الآلي لاشتراكات الشهر
                    </div>
                    <div class="card-body bg-light p-4">
                        <form action="{{ route('subscriptions.generate') }}" method="POST" onsubmit="const btn = this.querySelector('button[type=submit]'); if(btn){ btn.disabled = true; btn.innerHTML = '<i class=\'fas fa-spinner fa-spin me-1\'></i> جاري الاحتساب والتوليد...'; }">
                            @csrf
                            <div class="alert alert-info py-2 small mb-3">
                                <i class="fas fa-info-circle me-1"></i> <strong>ملاحظة هامة:</strong> يتم التوليد الآلي للأعضاء ذوي تأسيس الاشتراك الفعال فقط، مع مراعاة نسبة الخصم المعتمدة والأجر الوظيفي النشط وحماية السجلات المسددة مسبقاً.
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">شهر الاستحقاق *</label>
                                    <input type="number" name="month" value="{{ $month }}" min="1" max="12" class="form-control" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">السنة المالية *</label>
                                    <input type="number" name="year" value="{{ $year }}" min="1994" class="form-control" required>
                                </div>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-12">
                                    <label class="form-label fw-bold">تاريخ الاستقطاع (التنفيذ الفعلي) *</label>
                                    <input type="date" name="deduction_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">نوع الاشتراك *</label>
                                    <select name="subscription_type_id" id="subscription_type_id" class="form-select" required onchange="updateDetailsDropdown()">
                                        <option value="" disabled selected>-- اختر النوع --</option>
                                        @foreach($subscriptionTypes as $type)
                                            <option value="{{ $type->id }}">{{ $type->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">بند الاشتراك *</label>
                                    <select name="subscription_detail_id" id="subscription_detail_id" class="form-select" required>
                                        <option value="" disabled selected>-- اختر البند --</option>
                                    </select>
                                </div>
                            </div>

                            <div class="text-end mt-4 pt-2">
                                <button type="submit" class="btn btn-primary btn-lg px-4 fw-bold shadow-sm" onclick="return confirm('تأكيد توليد واحتساب اشتراكات كافة الأعضاء لهذا الشهر؟');">
                                    <i class="fas fa-magic me-1"></i> توليد الاشتراكات آلياً
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- 3. كارت إلغاء السداد بالقيد العكسي المجمع (لبند كامل أو لشهر كامل) -->
            <div class="col-lg-12">
                <div class="card shadow-sm border-0 border-top border-4 border-danger">
                    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <span class="fw-bold text-danger fs-6">
                            <i class="fas fa-undo-alt me-2"></i> إلغاء السداد بالقيد العكسي المجمع (لبند كامل أو لشهر كامل لاشتراكات الأعضاء)
                        </span>
                        <span class="badge bg-danger bg-opacity-10 text-danger border border-danger px-3 py-1 rounded-pill fw-bold">
                            قيد عكسي نظامي (Reversal Only)
                        </span>
                    </div>
                    <div class="card-body bg-light p-4">
                        <div class="row align-items-center g-3">
                            <div class="col-lg-8">
                                <h6 class="fw-bold text-dark mb-1">
                                    <i class="fas fa-info-circle text-primary me-1"></i> إلغاء مجمع بدلاً من إلغاء قيد كل مبلغ على حدة:
                                </h6>
                                <p class="text-muted small mb-0">
                                    يتيح هذا الإجراء المحاسبي إلغاء سداد الاشتراكات وعكس قيودها اليومية وسندات القبض المترتبة عليها دفعة واحدة لبند كامل أو لشهر كامل، مع توليد <strong>قيد عكسي رسمي متزن في اليومية العامة</strong> وسند صرف عكسي وإعادة تعيين الاشتراكات كغير مسددة، دون الحاجة لإلغاء كل قيد منفرداً بالجدول.
                                </p>
                            </div>
                            <div class="col-lg-4 text-lg-end text-center">
                                <button type="button" class="btn btn-danger btn-lg fw-bold shadow-sm px-4" data-bs-toggle="modal" data-bs-target="#batchReversalModal">
                                    <i class="fas fa-undo me-1"></i> فتح نافذة القيد العكسي المجمع
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    @elseif($tab == 'archive')
        <!-- ==================== تبويب الأرشيف السنوي التراكمي (32 عاماً) ==================== -->
        <div class="card shadow-sm border-0 bg-white">
            <div class="card-header bg-dark text-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <h5 class="fw-bold mb-0">
                        <i class="fas fa-archive text-warning me-2"></i> الأرشيف السنوي التراكمي لاشتراكات الصندوق (1994 - {{ date('Y') }})
                    </h5>
                    <small class="text-light opacity-75">مقارنة المؤشرات المالية والتحصيلات عبر 32 عاماً لتدقيق الحسابات التاريخية للصندوق</small>
                </div>
                <span class="badge bg-primary px-3 py-2 fs-6 font-monospace">إجمالي السنوات: {{ count($yearlyRollups ?? []) }} سنة</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover table-striped text-center align-middle mb-0" style="font-size: 0.9rem;">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 10%;">السنة المالية</th>
                                <th style="width: 15%;">العقد الزمني</th>
                                <th style="width: 12%;">إجمالي القيود</th>
                                <th style="width: 13%;">الأعضاء المشاركون</th>
                                <th style="width: 18%;">إجمالي المحصل</th>
                                <th style="width: 16%;">المسدد فعلياً</th>
                                <th style="width: 16%;">غير المسدد</th>
                                <th style="width: 12%;">الإجراء</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($yearlyRollups ?? [] as $rollup)
                            @php
                                $rDecade = match(true) {
                                    $rollup->year >= 2020 => '2020 - 2026',
                                    $rollup->year >= 2010 => '2010 - 2019',
                                    $rollup->year >= 2000 => '2000 - 2009',
                                    default               => '1994 - 1999 (التأسيس)',
                                };
                            @endphp
                            <tr>
                                <td class="fw-bold fs-6 font-monospace text-primary">{{ $rollup->year }}</td>
                                <td><span class="badge bg-secondary bg-opacity-25 text-dark font-monospace">{{ $rDecade }}</span></td>
                                <td class="font-monospace fw-bold">{{ number_format($rollup->total_records) }} قيد</td>
                                <td class="font-monospace fw-bold">{{ number_format($rollup->active_members_count) }} عضو</td>
                                <td class="font-monospace fw-bold text-dark">{{ number_format($rollup->total_amount, 2) }} ج.م</td>
                                <td class="font-monospace fw-bold text-success">{{ number_format($rollup->paid_amount, 2) }} ج.م</td>
                                <td class="font-monospace fw-bold {{ $rollup->unpaid_amount > 0 ? 'text-danger' : 'text-muted' }}">{{ number_format($rollup->unpaid_amount, 2) }} ج.م</td>
                                <td>
                                    <a href="{{ route('subscriptions.index', ['year' => $rollup->year, 'month' => 1, 'tab' => 'all']) }}" class="btn btn-sm btn-outline-primary py-1 px-3 fw-bold">
                                        <i class="fas fa-eye me-1"></i> فتح كشف السنة
                                    </a>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="8" class="text-muted py-5 fw-bold">لا توجد بيانات اشتراكات مسجلة في الأرشيف حتى الآن.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    @else
        <!-- ==================== تبويبات الجداول المصفاة (الثابتة، المتغيرة، الشاملة) ==================== -->
        <div class="card shadow-sm border-0 bg-white">
            <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="d-flex align-items-center gap-2">
                    <span class="badge {{ $tab == 'fixed' ? 'bg-primary' : ($tab == 'variable' ? 'bg-success' : 'bg-secondary') }} fs-6">
                        @if($tab == 'fixed') 📋 جدول الاشتراكات الثابتة
                        @elseif($tab == 'variable') ⚡ جدول الاشتراكات المتغيرة
                        @else 📑 كافة اشتراكات الشهر (موحد)
                        @endif
                    </span>
                    <span class="text-muted small">| إجمالي معروض: <strong>{{ $subscriptions->total() }}</strong> سجل</span>
                </div>

                <!-- شريط البحث السريع داخل التبويب مع الحفاظ على الفلاتر المتقدمة -->
                <form action="{{ route('subscriptions.index') }}" method="GET" class="d-flex align-items-center gap-2 m-0">
                    <input type="hidden" name="period_type" value="{{ $periodType ?? 'single' }}">
                    <input type="hidden" name="month" value="{{ $month }}">
                    <input type="hidden" name="year" value="{{ $year }}">
                    <input type="hidden" name="from_month" value="{{ $fromMonth ?? $month }}">
                    <input type="hidden" name="from_year" value="{{ $fromYear ?? $year }}">
                    <input type="hidden" name="to_month" value="{{ $toMonth ?? $month }}">
                    <input type="hidden" name="to_year" value="{{ $toYear ?? $year }}">
                    <input type="hidden" name="tab" value="{{ $tab }}">
                    @foreach($selectedEntityIds ?? [] as $eid)
                        <input type="hidden" name="entity_ids[]" value="{{ $eid }}">
                    @endforeach
                    @foreach($selectedDepartmentIds ?? [] as $did)
                        <input type="hidden" name="department_ids[]" value="{{ $did }}">
                    @endforeach
                    <div class="input-group input-group-sm" style="width: 280px;">
                        <input type="text" name="search" class="form-control" placeholder="بحث بالاسم أو القومي أو الكود..." value="{{ $search ?? '' }}">
                        <button class="btn btn-primary" type="submit"><i class="fas fa-search"></i></button>
                        @if(!empty($search))
                            <a href="{{ route('subscriptions.index', array_merge(request()->except('search'), ['tab' => $tab])) }}" class="btn btn-outline-secondary" title="إلغاء البحث">✕</a>
                        @endif
                    </div>
                </form>
            </div>

            <div class="table-responsive">
                <table class="table table-striped table-bordered table-hover mb-0 align-middle text-center">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 8%;">كود الموظف</th>
                            <th style="width: 20%;" class="text-start ps-3">اسم العضو</th>
                            <th style="width: 12%;">الرقم القومي</th>
                            <th style="width: 14%;">الجهة / الإدارة</th>
                            <th style="width: 8%;">الفترة</th>
                            <th style="width: 10%;">نوع الاشتراك</th>
                            <th style="width: 10%;">بند الاشتراك</th>
                            <th style="width: 8%;">المبلغ (ج.م)</th>
                            <th style="width: 7%;">الحالة</th>
                            <th style="width: 13%;">الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($subscriptions as $subscription)
                        <tr>
                            <td class="font-monospace fw-bold">{{ $subscription->employee_id ?? '---' }}</td>
                            <td class="fw-bold text-start ps-3">{{ $subscription->name }}</td>
                            <td class="font-monospace small text-muted">{{ $subscription->national_id ?? '---' }}</td>
                            <td class="small">
                                <span class="badge bg-light text-dark border">{{ $subscription->entity_name ?? ($subscription->member_department_text ?? '---') }}</span>
                                @if(!empty($subscription->department_name) && $subscription->department_name !== ($subscription->entity_name ?? ''))
                                    <div class="text-muted" style="font-size: 0.72rem;">{{ $subscription->department_name }}</div>
                                @endif
                            </td>
                            <td class="font-monospace small fw-bold text-secondary">
                                {{ sprintf('%02d', $subscription->month) }}/{{ $subscription->year }}
                            </td>
                            <td><span class="badge bg-light text-dark border">{{ $subscription->type_name ?? '-' }}</span></td>
                            <td><span class="small fw-semibold">{{ $subscription->detail_name ?? '-' }}</span></td>
                            <td class="text-primary fw-bold fs-6">{{ number_format($subscription->subscription_amount, 2) }}</td>
                            <td>
                                <span class="badge {{ $subscription->is_paid ? 'bg-success' : 'bg-danger' }}">
                                    {{ $subscription->is_paid ? 'مسدد' : 'غير مسدد' }}
                                </span>
                            </td>
                            <td>
                                <div class="d-flex justify-content-center align-items-center gap-1 flex-nowrap">
                                    <form action="{{ route('subscriptions.toggle', $subscription->id) }}" method="POST" class="d-inline m-0"
                                          onsubmit="return confirm('{{ $subscription->is_paid ? 'هل أنت متأكد من إلغاء سداد هذا الاشتراك وعكس القيد المحاسبي؟' : 'هل أنت متأكد من تسجيل سداد هذا الاشتراك وإصدار سند قبض وقيد يومية؟' }}');">
                                        @csrf
                                        <button type="submit"
                                            class="btn btn-sm {{ $subscription->is_paid ? 'btn-outline-warning text-dark' : 'btn-success' }} fw-bold py-0 px-2"
                                            title="{{ $subscription->is_paid ? 'إلغاء السداد وعكس القيد المحاسبي' : 'تسجيل السداد وإصدار سند القبض والقيد المحاسبي' }}">
                                            <i class="fas {{ $subscription->is_paid ? 'fa-undo' : 'fa-check' }} me-1"></i>{{ $subscription->is_paid ? 'إلغاء' : 'سداد' }}
                                        </button>
                                    </form>
                                    <button type="button" class="btn btn-sm btn-warning fw-bold py-0 px-2 edit-sub-btn"
                                        data-id="{{ $subscription->id }}"
                                        data-name="{{ $subscription->name }}"
                                        data-amount="{{ $subscription->subscription_amount }}"
                                        data-date="{{ $subscription->deduction_date }}"
                                        data-type="{{ $subscription->subscription_type_id }}"
                                        data-detail="{{ $subscription->subscription_detail_id }}"
                                        data-bs-toggle="modal" data-bs-target="#editSubscriptionModal"
                                        title="تعديل بيانات الاشتراك">
                                        ✏️ تعديل
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="text-center text-muted py-5">
                                <i class="fas fa-folder-open fa-3x mb-3 text-secondary opacity-50 d-block"></i>
                                لا توجد اشتراكات مسجلة في هذا التبويب لشهر {{ $month }} / {{ $year }}.
                                <div class="mt-2">
                                    <a href="{{ route('subscriptions.index', ['month' => $month, 'year' => $year, 'tab' => 'operations']) }}" class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-upload me-1"></i> الانتقال لتبويب الاستيراد والتوليد
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>

            <!-- أزرار التنقل بين الصفحات (Pagination) -->
            <div class="d-flex justify-content-center py-3 border-top" dir="ltr">
                {{ $subscriptions->links('pagination::bootstrap-5') }}
            </div>
        </div>
    @endif
</div>

<!-- ==================== النافذة المنبثقة للتعديل الفردي ==================== -->
<div class="modal fade" id="editSubscriptionModal" tabindex="-1" aria-hidden="true" dir="rtl">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="editSubscriptionForm" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-header bg-warning">
                    <h5 class="modal-title fw-bold text-dark"><i class="fas fa-edit me-1"></i> تعديل بيانات الاشتراك الفردي</h5>
                    <button type="button" class="btn-close m-0" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body bg-light">
                    <div class="mb-3">
                        <label class="form-label fw-bold">اسم العضو</label>
                        <input type="text" id="edit_member_name" class="form-control fw-bold" readonly disabled>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">تاريخ الاستقطاع *</label>
                        <input type="date" name="deduction_date" id="edit_deduction_date" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">نوع الاشتراك *</label>
                        <select name="subscription_type_id" id="edit_subscription_type_id" class="form-select" required>
                            <option value="" disabled selected>-- اختر النوع --</option>
                            @foreach($subscriptionTypes as $type)
                                <option value="{{ $type->id }}">{{ $type->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">بند الاشتراك *</label>
                        <select name="subscription_detail_id" id="edit_subscription_detail_id" class="form-select" required>
                            <option value="" disabled selected>-- اختر البند --</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">مبلغ الاشتراك المستقطع *</label>
                        <div class="input-group">
                            <input type="number" step="0.01" min="0" name="subscription_amount" id="edit_subscription_amount" class="form-control fw-bold text-primary" required>
                            <span class="input-group-text">جنيه</span>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-success fw-bold">💾 حفظ التعديلات</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ==================== النافذة المنبثقة للإضافة الفردية ==================== -->
<div class="modal fade" id="createSubscriptionModal" tabindex="-1" aria-hidden="true" dir="rtl">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="{{ route('subscriptions.store_single') }}" method="POST">
                @csrf
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title fw-bold"><i class="fas fa-plus-circle me-1"></i> إضافة اشتراك فردي جديد</h5>
                    <button type="button" class="btn-close btn-close-white m-0" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body bg-light">
                    <div class="mb-3">
                        <label class="form-label fw-bold">ابحث واختر العضو *</label>
                        <select name="member_id" class="form-select w-100 select2-ajax-members" required>
                            <!-- تعبئة تلقائية عبر select2 -->
                        </select>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label fw-bold">شهر الاستحقاق *</label>
                            <input type="number" name="month" value="{{ $month }}" min="1" max="12" class="form-control" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-bold">السنة *</label>
                            <input type="number" name="year" value="{{ $year }}" min="1994" class="form-control" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">تاريخ الاستقطاع *</label>
                        <input type="date" name="deduction_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">نوع الاشتراك *</label>
                        <select name="subscription_type_id" id="create_subscription_type_id" class="form-select" required onchange="updateCreateDetailsDropdown()">
                            <option value="" disabled selected>-- اختر النوع --</option>
                            @foreach($subscriptionTypes as $type)
                                <option value="{{ $type->id }}">{{ $type->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">بند الاشتراك *</label>
                        <select name="subscription_detail_id" id="create_subscription_detail_id" class="form-select" required>
                            <option value="" disabled selected>-- اختر البند --</option>
                        </select>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label fw-bold">مبلغ الاشتراك *</label>
                            <div class="input-group">
                                <input type="number" step="0.01" min="0" name="subscription_amount" class="form-control fw-bold text-success" required>
                                <span class="input-group-text">جنيه</span>
                            </div>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-bold">حالة السداد *</label>
                            <select name="is_paid" class="form-select" required>
                                <option value="1">مسدد</option>
                                <option value="0" selected>غير مسدد</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-success fw-bold">💾 إضافة السجل</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ==================== النافذة المنبثقة لإدخال كافة اشتراكات الشهر للعضو دفعة واحدة (مصفوفة البنود) ==================== -->
<div class="modal fade" id="createMonthMatrixModal" tabindex="-1" aria-hidden="true" dir="rtl">
    <div class="modal-dialog modal-xl">
        <div class="modal-content shadow-lg border-0" dir="rtl">
            <form id="createMonthMatrixForm" method="POST" onsubmit="return handleMatrixFormSubmit(event)">
                @csrf
                <input type="hidden" name="redirect_to" value="{{ request()->fullUrl() }}">
                
                <div class="modal-header bg-success text-white py-3">
                    <h5 class="modal-title fw-bold">
                        <i class="fas fa-table me-2"></i> إدخال اشتراكات شهر لعضو (تسجيل كافة البنود دفعة واحدة)
                    </h5>
                    <button type="button" class="btn-close btn-close-white m-0" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body bg-light p-4">
                    <div class="alert alert-info py-2 small mb-3">
                        <i class="fas fa-info-circle me-1"></i>
                        يمكنك اختيار العضو وفترة الاستحقاق، ثم كتابة المبالغ المستقطعة لكافة بنود الاشتراكات (الثابتة أولاً ثم المتغيرة) وحفظها دفعة واحدة.
                    </div>

                    <!-- اختيار العضو والشهر والسنة -->
                    <div class="row g-3 mb-3 bg-white p-3 rounded border">
                        <div class="col-md-5">
                            <label class="form-label fw-bold text-dark">ابحث واختر العضو <span class="text-danger">*</span></label>
                            <select id="matrix_member_select" name="member_id" class="form-select w-100 select2-ajax-members" required>
                                <option value="">-- ابحث بالرقم القومي، الاسم، أو الكود --</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label fw-bold text-dark">شهر الاستحقاق <span class="text-danger">*</span></label>
                            <select name="month" id="matrix_month_select" class="form-select fw-bold border-primary" required>
                                @for($m=1; $m<=12; $m++)
                                    <option value="{{ $m }}" {{ $m == $month ? 'selected' : '' }}>شهر {{ $m }}</option>
                                @endfor
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label fw-bold text-dark">السنة المالية <span class="text-danger">*</span></label>
                            <input type="number" name="year" id="matrix_year_input" value="{{ $year }}" min="1994" max="2050" class="form-control fw-bold font-monospace border-primary" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold text-dark">تاريخ الاستقطاع <span class="text-danger">*</span></label>
                            <input type="date" name="deduction_date" id="matrix_deduction_date" class="form-control fw-bold" value="{{ date('Y-m-d') }}" required>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-2 px-1">
                        <h6 class="fw-bold text-dark mb-0">
                            <i class="fas fa-layer-group text-primary me-1"></i> جدول مصفوفة بنود الاشتراكات (الثابتة أولاً ثم المتغيرة):
                        </h6>
                        <div class="form-check form-switch m-0">
                            <input class="form-check-input" type="checkbox" name="is_paid" value="1" id="matrix_modal_is_paid" style="cursor: pointer;">
                            <label class="form-check-label fw-bold small text-success" for="matrix_modal_is_paid">تسجيل كمسدد فورياً</label>
                        </div>
                    </div>

                    <!-- جدول مصفوفة بنود الاشتراكات المضغوط -->
                    <div class="table-responsive bg-white rounded border shadow-xs mb-3">
                        <table class="table table-bordered table-sm align-middle text-center mb-0 smart-subscriptions-matrix">
                            <thead class="table-light">
                                <tr>
                                    @foreach($subscriptionTypes as $type)
                                    <th colspan="{{ count($type->details) }}" class="{{ str_contains($type->name, 'ثابت') ? 'bg-primary-subtle text-primary border-primary' : 'bg-info-subtle text-info-emphasis border-info' }} fw-bold py-1">
                                        {{ $type->name }}
                                    </th>
                                    @endforeach
                                    <th class="bg-warning-subtle text-dark fw-bold py-1" style="width: 100px;">
                                        إجمالي الشهر
                                    </th>
                                </tr>
                                <tr>
                                    @foreach($subscriptionTypes as $type)
                                        @foreach($type->details as $det)
                                        <th class="detail-th bg-light text-muted fw-semibold" title="{{ $det->name }}">
                                            {{ $det->name }}
                                        </th>
                                        @endforeach
                                    @endforeach
                                    <th class="bg-warning-subtle text-dark fw-bold">
                                        المجموع (ج.م)
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    @foreach($subscriptionTypes as $type)
                                        @foreach($type->details as $det)
                                        <td class="p-1">
                                            <input type="number" step="0.01" min="0" 
                                                   name="items[{{ $det->id }}][amount]" 
                                                   class="matrix-cell-input font-monospace text-primary matrix-modal-cell" 
                                                   placeholder="0.00" 
                                                   oninput="recalcModalMatrixTotal()" 
                                                   title="{{ $det->name }}">
                                        </td>
                                        @endforeach
                                    @endforeach
                                    <td class="bg-warning-subtle text-center fw-bold fs-6 font-monospace text-dark" id="modalMatrixTotalCell">
                                        0.00
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- تفاصيل وملاحظات إضافية اختيارية -->
                    <div class="row g-2">
                        <div class="col-md-12">
                            <input type="text" name="notes" class="form-control form-control-sm" placeholder="ملاحظات عامة على استقطاع الشهر (اختياري)...">
                        </div>
                    </div>
                </div>

                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-success fw-bold px-4 shadow-sm" id="matrixSubmitBtn">
                        <i class="fas fa-save me-1"></i> حفظ وتثبيت كافة استقطاعات الشهر
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    const subscriptionTypes = @json($subscriptionTypes);

    function recalcModalMatrixTotal() {
        let total = 0;
        const inputs = document.querySelectorAll('.matrix-modal-cell');
        inputs.forEach(inp => {
            const val = parseFloat(inp.value);
            if (!isNaN(val) && val > 0) {
                total += val;
            }
        });
        const totalCell = document.getElementById('modalMatrixTotalCell');
        if (totalCell) {
            totalCell.textContent = total.toFixed(2);
        }
    }

    function handleMatrixFormSubmit(e) {
        const memberSelect = document.getElementById('matrix_member_select');
        const memberId = memberSelect ? memberSelect.value : null;
        if (!memberId) {
            e.preventDefault();
            alert('يرجى اختيار العضو أولاً من قائمة البحث.');
            return false;
        }
        const form = document.getElementById('createMonthMatrixForm');
        form.action = "{{ url('members') }}/" + memberId + "/save-month";
        return true;
    }

    function updateImportDetailsDropdown() {
        const typeId = document.getElementById('import_subscription_type_id').value;
        const detailSelect = document.getElementById('import_subscription_detail_id');
        detailSelect.innerHTML = '<option value="" disabled selected>-- اختر البند --</option>';
        const selectedType = subscriptionTypes.find(t => t.id == typeId);
        if(selectedType && selectedType.details) {
            selectedType.details.forEach(detail => {
                const option = document.createElement('option');
                option.value = detail.id;
                option.text = detail.name;
                detailSelect.appendChild(option);
            });
        }
    }

    function updateDetailsDropdown() {
        const typeId = document.getElementById('subscription_type_id').value;
        const detailSelect = document.getElementById('subscription_detail_id');
        detailSelect.innerHTML = '<option value="" disabled selected>-- اختر البند --</option>';
        const selectedType = subscriptionTypes.find(t => t.id == typeId);
        if(selectedType && selectedType.details) {
            selectedType.details.forEach(detail => {
                const option = document.createElement('option');
                option.value = detail.id;
                option.text = detail.name;
                detailSelect.appendChild(option);
            });
        }
    }

    function updateCreateDetailsDropdown() {
        const typeId = document.getElementById('create_subscription_type_id').value;
        const detailSelect = document.getElementById('create_subscription_detail_id');
        detailSelect.innerHTML = '<option value="" disabled selected>-- اختر البند --</option>';
        const selectedType = subscriptionTypes.find(t => t.id == typeId);
        if(selectedType && selectedType.details) {
            selectedType.details.forEach(detail => {
                const option = document.createElement('option');
                option.value = detail.id;
                option.text = detail.name;
                detailSelect.appendChild(option);
            });
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        const editBtns = document.querySelectorAll('.edit-sub-btn');
        const editForm = document.getElementById('editSubscriptionForm');
        const editTypeSelect = document.getElementById('edit_subscription_type_id');
        const editDetailSelect = document.getElementById('edit_subscription_detail_id');

        if(editTypeSelect) {
            editTypeSelect.addEventListener('change', function() {
                updateEditDetailsDropdown(this.value, null);
            });
        }

        function updateEditDetailsDropdown(typeId, selectedDetailId) {
            editDetailSelect.innerHTML = '<option value="" disabled selected>-- اختر البند --</option>';
            const selectedType = subscriptionTypes.find(t => t.id == typeId);
            if(selectedType && selectedType.details) {
                selectedType.details.forEach(det => {
                    const option = document.createElement('option');
                    option.value = det.id;
                    option.text = det.name;
                    if (selectedDetailId && det.id == selectedDetailId) {
                        option.selected = true;
                    }
                    editDetailSelect.appendChild(option);
                });
            }
        }

        editBtns.forEach(btn => {
            btn.addEventListener('click', function () {
                const id = this.getAttribute('data-id');
                const name = this.getAttribute('data-name');
                const amount = this.getAttribute('data-amount');
                const date = this.getAttribute('data-date');
                const typeId = this.getAttribute('data-type');
                const detailId = this.getAttribute('data-detail');

                let actionUrl = "{{ route('subscriptions.update_single', ':id') }}";
                editForm.action = actionUrl.replace(':id', id);

                document.getElementById('edit_member_name').value = name;
                document.getElementById('edit_deduction_date').value = date;
                document.getElementById('edit_subscription_amount').value = amount;
                
                editTypeSelect.value = typeId;
                updateEditDetailsDropdown(typeId, detailId);
            });
        });
    });
</script>

<!-- ==================== النافذة المنبثقة لإلغاء السداد بالقيد العكسي المجمع ==================== -->
<div class="modal fade" id="batchReversalModal" tabindex="-1" aria-hidden="true" dir="rtl">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header bg-danger text-white py-3">
                <h5 class="modal-title fw-bold">
                    <i class="fas fa-undo-alt me-2"></i> إلغاء السداد بالقيد العكسي (لبند كامل أو لشهر كامل)
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('subscriptions.reverse_batch') }}" method="POST" id="batchReversalForm" onsubmit="return confirmBatchReversal();">
                @csrf
                <div class="modal-body p-4 bg-light">
                    <!-- تنبيه الرقابة المالية -->
                    <div class="alert alert-warning border-0 shadow-xs mb-3">
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <i class="fas fa-balance-scale fs-5 text-danger"></i>
                            <strong class="text-danger">ضوابط المحاسبة المؤسسية والرقابة المالية (قرار 548 لسنة 1994):</strong>
                        </div>
                        <p class="small mb-0 text-dark">
                            الحذف المادي لقيود الاشتراكات محظور قطعياً. عند تنفيذ هذا الإجراء، سيتم آلياً توليد <strong>قيد عكسي رسمي متزن في اليومية العامة</strong> (قلب أطراف المدين والدائن) وسند صرف عكسي لرد الأثر المالي، وتحويل اشتراكات الأعضاء المحددة إلى حالة <strong>غير مسدد</strong>، بدلاً من إلغاء قيد كل مبلغ منفرداً.
                        </p>
                    </div>

                    <!-- نطاق الإلغاء والعكس -->
                    <div class="card border-0 shadow-xs mb-3">
                        <div class="card-body p-3">
                            <label class="form-label fw-bold text-dark mb-2">اختر نطاق الإلغاء والقيد العكسي: <span class="text-danger">*</span></label>
                            <div class="row g-2">
                                <div class="col-md-4">
                                    <div class="form-check p-3 border rounded bg-white h-100">
                                        <input class="form-check-input" type="radio" name="scope" id="scopeMonth" value="month" checked onchange="toggleReversalScope()">
                                        <label class="form-check-label fw-bold text-dark d-block" for="scopeMonth">
                                            <i class="fas fa-calendar-alt text-primary me-1"></i> شهر كامل
                                            <small class="d-block text-muted fw-normal mt-1">كافة اشتراكات وبنود الشهر المحددة</small>
                                        </label>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-check p-3 border rounded bg-white h-100">
                                        <input class="form-check-input" type="radio" name="scope" id="scopeItem" value="item" onchange="toggleReversalScope()">
                                        <label class="form-check-label fw-bold text-dark d-block" for="scopeItem">
                                            <i class="fas fa-tag text-success me-1"></i> بند اشتراك كامل
                                            <small class="d-block text-muted fw-normal mt-1">بند أو نوع محدد فقط في هذا الشهر</small>
                                        </label>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-check p-3 border rounded bg-white h-100">
                                        <input class="form-check-input" type="radio" name="scope" id="scopeEntry" value="entry" onchange="toggleReversalScope()">
                                        <label class="form-check-label fw-bold text-dark d-block" for="scopeEntry">
                                            <i class="fas fa-file-invoice text-info me-1"></i> قيد يومي محدد
                                            <small class="d-block text-muted fw-normal mt-1">عكس قيد مجمع معين واشتراكاته</small>
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- محددات الفترة (السنة والشهر) -->
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">شهر الاستحقاق: <span class="text-danger">*</span></label>
                            <select name="month" id="reversalMonth" class="form-select fw-bold font-monospace" required>
                                @for($m = 1; $m <= 12; $m++)
                                    <option value="{{ $m }}" {{ $month == $m ? 'selected' : '' }}>شهر {{ str_pad($m, 2, '0', STR_PAD_LEFT) }}</option>
                                @endfor
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">السنة المالية: <span class="text-danger">*</span></label>
                            <select name="year" id="reversalYear" class="form-select fw-bold font-monospace" required>
                                @for($y = date('Y') + 1; $y >= 1994; $y--)
                                    <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>{{ $y }}</option>
                                @endfor
                            </select>
                        </div>
                    </div>

                    <!-- اختيار البند (يظهر عند اختيار نطاق "بند كامل") -->
                    <div id="reversalItemFields" class="p-3 bg-white rounded border mb-3" style="display: none;">
                        <h6 class="fw-bold text-success mb-2"><i class="fas fa-tags me-1"></i> تحديد بند الاشتراك المراد إلغاؤه:</h6>
                        <div class="row g-2">
                            <div class="col-md-6">
                                <label class="form-label fw-bold small">نوع الاشتراك:</label>
                                <select name="subscription_type_id" id="reversalTypeId" class="form-select form-select-sm" onchange="updateReversalDetailsDropdown()">
                                    <option value="" selected>-- كافة الأنواع / اختياري --</option>
                                    @foreach($subscriptionTypes as $type)
                                        <option value="{{ $type->id }}">{{ $type->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold small">بند الاشتراك المطلوب عكسه:</label>
                                <select name="subscription_detail_id" id="reversalDetailId" class="form-select form-select-sm">
                                    <option value="" selected>-- اختر بند الاشتراك --</option>
                                    @foreach($subscriptionTypes as $type)
                                        @foreach($type->details as $det)
                                            <option value="{{ $det->id }}" data-type="{{ $type->id }}">{{ $type->name }} - {{ $det->name }}</option>
                                        @endforeach
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- اختيار رقم القيد (يظهر عند اختيار نطاق "قيد يومي محدد") -->
                    <div id="reversalEntryFields" class="p-3 bg-white rounded border mb-3" style="display: none;">
                        <h6 class="fw-bold text-info mb-2"><i class="fas fa-balance-scale me-1"></i> إدخال رقم القيد اليومي:</h6>
                        <div class="row g-2">
                            <div class="col-md-12">
                                <label class="form-label fw-bold small">رقم قيد اليومية العامة المراد عكسه (#):</label>
                                <input type="number" name="journal_entry_id" id="reversalJournalEntryId" class="form-control font-monospace" placeholder="مثال: 5120">
                            </div>
                        </div>
                    </div>

                    <!-- سبب الإلغاء والعكس -->
                    <div class="mb-2">
                        <label class="form-label fw-bold">سبب الإلغاء والعكس (يوثق بالدفاتر وسجل التدقيق): <span class="text-danger">*</span></label>
                        <textarea name="reason" id="reversalReason" class="form-control" rows="2" required minlength="3" placeholder="اكتب سبب إلغاء السداد وعكس القيد المحاسبي هنا..."></textarea>
                    </div>
                </div>

                <div class="modal-footer bg-white">
                    <button type="button" class="btn btn-secondary fw-bold px-3" data-bs-dismiss="modal">تراجع</button>
                    <button type="submit" class="btn btn-danger fw-bold px-4 shadow-sm" id="btnSubmitReversal">
                        <i class="fas fa-check-circle me-1"></i> تأكيد القيد العكسي وإلغاء السداد
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function toggleReversalScope() {
    const isItem = document.getElementById('scopeItem').checked;
    const isEntry = document.getElementById('scopeEntry').checked;
    document.getElementById('reversalItemFields').style.display = isItem ? 'block' : 'none';
    document.getElementById('reversalEntryFields').style.display = isEntry ? 'block' : 'none';
}

function updateReversalDetailsDropdown() {
    const typeId = document.getElementById('reversalTypeId').value;
    const detailSelect = document.getElementById('reversalDetailId');
    const options = detailSelect.querySelectorAll('option');
    options.forEach(opt => {
        if (!opt.value) return;
        const optType = opt.getAttribute('data-type');
        opt.style.display = (!typeId || optType === typeId) ? '' : 'none';
    });
}

function confirmBatchReversal() {
    const scope = document.querySelector('input[name="scope"]:checked').value;
    let label = 'شهر كامل';
    if (scope === 'item') label = 'بند كامل';
    if (scope === 'entry') label = 'قيد يومي مجمع';

    const month = document.getElementById('reversalMonth').value;
    const year = document.getElementById('reversalYear').value;

    return confirm('تحذير مالي هام:\n\nهل أنت متأكد تماماً من إلغاء سداد وعكس قيود (' + label + ') لشهر ' + month + ' لسنة ' + year + '؟\n\nسيتم إثبات القيود العكسية وسندات الصرف في اليومية العامة آلياً.');
}
</script>

<style>
    /* أنماط مصفوفة الاشتراكات الموحدة */
    .smart-subscriptions-matrix {
        font-size: 0.76rem;
        table-layout: fixed;
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
    }
    .smart-subscriptions-matrix thead th {
        vertical-align: middle;
        padding: 4px 2px !important;
        border: 1px solid #dee2e6;
        text-align: center;
    }
    .smart-subscriptions-matrix tbody td {
        vertical-align: middle;
        padding: 2px 2px !important;
        border: 1px solid #e9ecef;
        text-align: center;
    }
    .smart-subscriptions-matrix .detail-th {
        font-size: 0.68rem;
        line-height: 1.15;
        white-space: normal;
        word-break: break-word;
        padding: 3px 2px !important;
    }
    .matrix-cell-input {
        width: 100%;
        height: 25px;
        border: 1px solid #ced4da;
        border-radius: 3px;
        padding: 1px 2px;
        font-size: 0.74rem;
        text-align: center;
        font-weight: 700;
        background-color: #ffffff;
        transition: all 0.15s ease-in-out;
    }
    .matrix-cell-input:focus {
        border-color: #0d6efd;
        background-color: #fffde7;
        box-shadow: 0 0 0 2px rgba(13, 110, 253, 0.25);
        outline: none;
    }
    .matrix-cell-input::-webkit-outer-spin-button,
    .matrix-cell-input::-webkit-inner-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }
    .matrix-cell-input[type=number] {
        -moz-appearance: textfield;
    }
</style>
@endsection