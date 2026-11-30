@extends('layouts.app')

@section('content')
<div class="container-fluid py-3" dir="rtl">

    <!-- الترويسة الرئيسية لمركز التقارير (مدمجة وأنيقة) -->
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2 border-bottom pb-2">
        <div>
            <h3 class="fw-bold mb-1 text-primary" style="color: #1A5276 !important;">
                <i class="fas fa-file-invoice me-2"></i> منظومة التقارير والمستخرجات المعتمدة
            </h3>
            <p class="text-muted small mb-0">
                الفهرس الموحد لتقارير صندوق التأمين الخاص للعاملين بالهيئة العامة للطرق والكباري (قرار 548 لسنة 1994)
            </p>
        </div>

        <div class="d-flex align-items-center gap-2 flex-wrap">
            <a href="{{ route('reports.dashboard') }}" class="btn btn-sm btn-primary fw-bold shadow-sm">
                <i class="fas fa-tachometer-alt me-1"></i> لوحة المؤشرات
            </a>
            <a href="{{ route('reports.verify') }}" class="btn btn-sm btn-outline-primary" target="_blank">
                <i class="fas fa-qrcode me-1"></i> فحص QR
            </a>
            <a href="{{ route('reports.custom_builder') }}" class="btn btn-sm btn-outline-warning text-dark fw-bold">
                <i class="fas fa-magic me-1"></i> صانع التقارير المخصصة
            </a>
            <a href="{{ route('reports.regulatory.index') }}" class="btn btn-sm btn-outline-success fw-bold">
                <i class="fas fa-file-contract me-1"></i> النماذج الرقابية (FRA)
            </a>
        </div>
    </div>

    <!-- بطاقة متابعة طابور التصدير (مطوية تلقائياً لتوفير المساحة وتفتح بضغطة زر أو عند وجود عمليات نشطة) -->
    @if(isset($recentRuns) && $recentRuns->isNotEmpty())
        @php
            $hasActiveJobs = $recentRuns->contains(fn($r) => in_array($r->status, ['queued', 'running']));
        @endphp
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-light py-2 px-3 border-0 d-flex justify-content-between align-items-center cursor-pointer" 
                 data-bs-toggle="collapse" data-bs-target="#recentRunsCollapse" aria-expanded="{{ $hasActiveJobs ? 'true' : 'false' }}">
                <div class="d-flex align-items-center gap-2">
                    <i class="fas fa-tasks text-primary"></i>
                    <strong class="text-dark small">طابور التصدير والتقارير المطلوبة حديثاً</strong>
                    <span class="badge bg-white text-muted border small">{{ $recentRuns->count() }} عمليات</span>
                    @if($hasActiveJobs)
                        <span class="badge bg-warning text-dark small"><i class="fas fa-spinner fa-spin me-1"></i> جارٍ التجهيز...</span>
                    @endif
                </div>
                <div class="d-flex align-items-center gap-1 text-primary small fw-bold">
                    <span>{{ $hasActiveJobs ? 'إخفاء السجل' : 'عرض السجل' }}</span>
                    <i class="fas fa-chevron-down"></i>
                </div>
            </div>
            <div class="collapse {{ $hasActiveJobs ? 'show' : '' }}" id="recentRunsCollapse">
                <div class="card-body p-0 border-top">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" style="font-size: 0.85rem;">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 25%;">التقرير</th>
                                    <th style="width: 15%; text-align: center;">الرقم المسلسل</th>
                                    <th style="width: 10%; text-align: center;">الصيغة</th>
                                    <th style="width: 15%; text-align: center;">الحالة</th>
                                    <th style="width: 15%; text-align: center;">تاريخ الطلب</th>
                                    <th style="width: 20%; text-align: center;">الإجراء</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($recentRuns as $run)
                                    <tr id="run-row-{{ $run->id }}" data-run-id="{{ $run->id }}" data-status="{{ $run->status }}">
                                        <td class="fw-bold text-dark">{{ $run->report_key }}</td>
                                        <td class="text-center font-monospace">{{ $run->serial_no ?: '-' }}</td>
                                        <td class="text-center font-monospace uppercase">
                                            <span class="badge bg-secondary-subtle text-secondary">{{ strtoupper($run->format) }}</span>
                                        </td>
                                        <td class="text-center" id="run-status-cell-{{ $run->id }}">
                                            @if($run->status === 'done')
                                                <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">
                                                    <i class="fas fa-check-circle me-1"></i> مكتمل ({{ $run->duration_ms }}ms)
                                                </span>
                                            @elseif($run->status === 'running')
                                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2 py-1">
                                                    <i class="fas fa-spinner fa-spin me-1"></i> جارٍ التجهيز...
                                                </span>
                                            @elseif($run->status === 'queued')
                                                <span class="badge bg-info-subtle text-info border border-info-subtle px-2 py-1">
                                                    <i class="far fa-clock me-1"></i> في الطابور
                                                </span>
                                            @elseif($run->status === 'failed')
                                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1" title="{{ $run->error }}">
                                                    <i class="fas fa-times-circle me-1"></i> فشل
                                                </span>
                                            @endif
                                        </td>
                                        <td class="text-center text-muted small font-monospace">
                                            {{ $run->created_at?->format('Y-m-d H:i') }}
                                        </td>
                                        <td class="text-center" id="run-action-cell-{{ $run->id }}">
                                            @if($run->status === 'done' && $run->file_path)
                                                <a href="{{ route('reports.download', $run->id) }}" class="btn btn-sm btn-success fw-bold py-0 px-2">
                                                    <i class="fas fa-download me-1"></i> تنزيل
                                                </a>
                                            @elseif($run->status === 'failed')
                                                <small class="text-danger" title="{{ $run->error }}">
                                                    <i class="fas fa-exclamation-triangle"></i> حدث خطأ
                                                </small>
                                            @else
                                                <span class="text-muted small"><i class="fas fa-hourglass-half me-1"></i> انتظر التجهيز</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- شريط البحث الفوري وتبويبات الأقسام (دمج أنيق ومدمج لتقليل الارتفاع) -->
    <div class="row g-2 mb-3 align-items-center">
        <!-- شريط التبويبات السريع -->
        <div class="col-lg-8 col-md-12">
            <div class="d-flex align-items-center gap-1 overflow-auto py-1" id="sectionPillsNav" style="white-space: nowrap;">
                <button type="button" class="btn btn-sm px-3 rounded-pill fw-bold transition-all section-pill-btn active" data-target="overview" id="pill-overview" onclick="switchSection('overview')">
                    <i class="fas fa-th-large me-1"></i> كافة الأقسام
                </button>

                @foreach($modules as $moduleKey => $moduleMeta)
                    @if(isset($grouped[$moduleKey]) && $grouped[$moduleKey]->isNotEmpty())
                        <button type="button" class="btn btn-sm px-2 rounded-pill fw-bold transition-all section-pill-btn" data-target="{{ $moduleKey }}" id="pill-{{ $moduleKey }}" onclick="switchSection('{{ $moduleKey }}')">
                            <i class="{{ $moduleMeta['icon'] }} me-1" style="color: {{ $moduleMeta['color'] }};"></i>
                            {{ $moduleMeta['title'] }}
                            <span class="badge rounded-pill bg-light text-dark ms-1 border">{{ $grouped[$moduleKey]->count() }}</span>
                        </button>
                    @endif
                @endforeach

                @if(isset($statutoryRecords) && count($statutoryRecords) > 0)
                    <button type="button" class="btn btn-sm px-2 rounded-pill fw-bold transition-all section-pill-btn" data-target="statutory" id="pill-statutory" onclick="switchSection('statutory')">
                        <i class="fas fa-book-bookmark text-primary me-1"></i> سجلات مادة 23
                        <span class="badge rounded-pill bg-primary text-white ms-1">10</span>
                    </button>
                @endif
            </div>
        </div>

        <!-- حقل البحث السريع -->
        <div class="col-lg-4 col-md-12">
            <form action="{{ route('reports.index') }}" method="GET" id="reportsSearchForm">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white border-end-0 text-muted">
                        <i class="fas fa-search"></i>
                    </span>
                    <input type="text" name="q" id="reportsSearchInput" value="{{ $queryTerm ?? '' }}" class="form-control border-start-0" placeholder="ابحث باسم التقرير أو الكود...">
                    @if(!empty($queryTerm))
                        <a href="{{ route('reports.index') }}" class="btn btn-light border" title="إلغاء التصفية">
                            <i class="fas fa-times"></i>
                        </a>
                    @endif
                    <button type="submit" class="btn btn-primary fw-bold">بحث</button>
                </div>
            </form>
        </div>
    </div>

    @if($grouped->isEmpty())
        <div class="card border-0 shadow-sm text-center py-5">
            <div class="card-body">
                <i class="fas fa-folder-open text-muted fa-3x mb-3"></i>
                <h5 class="fw-bold text-dark">لا توجد تقارير مطابقة</h5>
                <p class="text-muted">لم يتم العثور على أي تقارير مطابقة لمصطلح البحث أو لا تملك الصلاحية الكافية لعرضها.</p>
                <a href="{{ route('reports.index') }}" class="btn btn-outline-primary btn-sm">عرض كافة التقارير</a>
            </div>
        </div>
    @else

        <!-- 1. واجهة نظرة عامة: شبكة شرائح الأقسام المدمجة (تظهر جميعها في صفحة واحدة دون سكرول) -->
        <div id="section-view-overview" class="section-container">
            <div class="row g-3">
                @foreach($modules as $moduleKey => $moduleMeta)
                    @if(isset($grouped[$moduleKey]) && $grouped[$moduleKey]->isNotEmpty())
                        @php
                            $modReports = $grouped[$moduleKey];
                            $shortDesc = match($moduleKey) {
                                'members'       => 'سجلات العضوية، الكشوف الديموغرافية، وتاريخ الالتحاق والسن',
                                'subscriptions' => 'التحصيل الشهري، فجوات ومتأخرات السداد، ومطابقة الأجور',
                                'loans'         => 'محفظة القروض، الأقساط المسددة والمتأخرة، وتكلفة 12.5%',
                                'benefits'      => 'المزايا المنصرفة، مطالبات الوفاة والتقاعد، ومذكرات الصرف',
                                'finance'       => 'ميزان المراجعة، الأستاذ العام، والميزانية العمومية والحسابات',
                                'investments'   => 'محفظة الودائع، عوائد الأصول، الاستحقاقات والحدود اللائحية',
                                'governance'    => 'النماذج الرقابية (FRA)، محاضر المجلس، والقرارات الإلزامية',
                                'system'        => 'مسار التدقيق الرقابي، طابور التصدير، وسجلات التشغيل والأمان',
                                default         => 'المستخرجات والتقارير الإحصائية المعتمدة للقسم',
                            };
                        @endphp
                        <div class="col-xl-3 col-lg-3 col-md-6 col-12 department-card-wrapper" data-module="{{ $moduleKey }}">
                            <div class="card h-100 border-0 shadow-sm transition-card cursor-pointer department-tile position-relative" 
                                 style="border-right: 5px solid {{ $moduleMeta['color'] }} !important; background: #ffffff;"
                                 onclick="switchSection('{{ $moduleKey }}')">
                                <div class="card-body p-3 d-flex flex-column justify-content-between">
                                    
                                    <!-- السطر العلوي: أيقونة القسم + شارة عدد التقارير -->
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <div class="rounded-3 d-flex align-items-center justify-content-center" 
                                             style="width: 40px; height: 40px; background-color: {{ $moduleMeta['color'] }}18;">
                                            <i class="{{ $moduleMeta['icon'] }} fs-5" style="color: {{ $moduleMeta['color'] }};"></i>
                                        </div>
                                        <span class="badge rounded-pill fw-bold px-2 py-1" 
                                              style="background-color: {{ $moduleMeta['color'] }}15; color: {{ $moduleMeta['color'] }}; font-size: 0.8rem; border: 1px solid {{ $moduleMeta['color'] }}30;">
                                            {{ $modReports->count() }} تقارير
                                        </span>
                                    </div>

                                    <!-- اسم القسم: كبير، بارز، وجذاب للعين تلقائياً -->
                                    <div class="my-1">
                                        <h5 class="fw-bolder mb-1 department-title-prominent" 
                                            style="color: {{ $moduleMeta['color'] }}; font-size: 1.18rem; line-height: 1.35; letter-spacing: -0.2px;">
                                            {{ $moduleMeta['title'] }}
                                        </h5>
                                        <p class="text-muted small mb-0 text-truncate" style="font-size: 0.77rem;" title="{{ $shortDesc }}">
                                            {{ $shortDesc }}
                                        </p>
                                    </div>

                                    <!-- السطر السفلي: رابط دخول القسم المدمج -->
                                    <div class="d-flex justify-content-between align-items-center pt-2 mt-2 border-top border-light">
                                        <span class="small fw-bold" style="color: {{ $moduleMeta['color'] }}; font-size: 0.82rem;">
                                            دخول القسم واستعراض التقارير
                                        </span>
                                        <i class="fas fa-arrow-left small" style="color: {{ $moduleMeta['color'] }};"></i>
                                    </div>

                                </div>
                            </div>
                        </div>
                    @endif
                @endforeach
            </div>

            <!-- شريحة السجلات العشرة الإلزامية (المادة 23) مدمجة أفقياً في الأسفل -->
            @if(isset($statutoryRecords) && count($statutoryRecords) > 0)
            <div class="card border-0 shadow-sm mt-3 transition-card cursor-pointer" 
                 style="border-right: 5px solid #0d6efd !important; background: #f8fbff;"
                 onclick="switchSection('statutory')">
                <div class="card-body py-2 px-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-3 d-flex align-items-center justify-content-center bg-primary text-white" style="width: 38px; height: 38px;">
                            <i class="fas fa-book-bookmark fs-5"></i>
                        </div>
                        <div>
                            <span class="fw-bolder text-primary fs-6 me-2">السجلات الدفترية الإلزامية (المادة 23 من اللائحة التنفيذية - قرار 548 لسنة 1994)</span>
                            <span class="text-muted small d-none d-md-inline">| السجلات العشرة المقررة قانوناً الخاضعة للتفتيش الجنائي والرقابي من الهيئة (FRA)</span>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-primary px-3 py-1 fw-bold fs-7">10 سجلات رسمية</span>
                        <span class="btn btn-sm btn-outline-primary fw-bold py-1 px-3">
                            دخول السجلات العشرة <i class="fas fa-arrow-left ms-1"></i>
                        </span>
                    </div>
                </div>
            </div>
            @endif
        </div>

        <!-- 2. واجهات تفاصيل كل قسم على حدة (Detailed Section Views) -->
        @foreach($grouped as $moduleKey => $moduleReports)
            @php
                $moduleMeta = $modules[$moduleKey] ?? [
                    'title' => ucfirst($moduleKey),
                    'icon'  => 'fas fa-folder',
                    'color' => '#1A5276',
                ];
            @endphp
            <div id="section-view-{{ $moduleKey }}" class="section-container d-none" data-section-name="{{ $moduleKey }}">
                <!-- ترويسة القسم وزر الرجوع -->
                <div class="card border-0 shadow-sm mb-3" style="border-right: 5px solid {{ $moduleMeta['color'] }} !important;">
                    <div class="card-body p-3 d-flex justify-content-between align-items-center flex-wrap gap-3">
                        <div class="d-flex align-items-center gap-3">
                            <button type="button" class="btn btn-outline-secondary btn-sm fw-bold px-3 py-2 shadow-sm" onclick="switchSection('overview')">
                                <i class="fas fa-arrow-right me-1"></i> العودة لكافة الأقسام
                            </button>
                            <div>
                                <h4 class="fw-bold mb-0" style="color: {{ $moduleMeta['color'] }}; font-size: 1.35rem;">
                                    <i class="{{ $moduleMeta['icon'] }} me-2"></i>
                                    {{ $moduleMeta['title'] }}
                                </h4>
                                <small class="text-muted">عرض تفصيلي لتقارير هذا القسم ({{ $moduleReports->count() }} تقريراً معتمداً)</small>
                            </div>
                        </div>

                        <div class="d-flex align-items-center gap-2">
                            <input type="text" class="form-control form-control-sm live-table-filter" placeholder="تصفية سريعة داخل القسم..." data-table="table-{{ $moduleKey }}" style="width: 240px;">
                            <span class="badge bg-light text-dark border px-3 py-2 fs-6">
                                {{ $moduleReports->count() }} تقارير
                            </span>
                        </div>
                    </div>
                </div>

                <!-- جدول تقارير القسم -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0" id="table-{{ $moduleKey }}">
                                <thead class="bg-light text-muted small">
                                    <tr>
                                        <th style="width: 30%;" class="ps-3 py-3">اسم التقرير والمفتاح التعريفي</th>
                                        <th style="width: 40%;" class="py-3">الوصف والغرض المحاسبي / الرقابي</th>
                                        <th style="width: 15%;" class="text-center py-3">الخصائص والاعتماد</th>
                                        <th style="width: 15%;" class="text-center pe-3 py-3">الإجراءات</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($moduleReports as $report)
                                        <tr class="report-row">
                                            <td class="ps-3 py-3">
                                                <div class="fw-bold text-dark fs-6 report-title-text">{{ $report->title() }}</div>
                                                <div class="font-monospace text-muted small report-key-text" style="font-size: 0.78rem;">
                                                    <code>{{ $report::key() }}</code>
                                                </div>
                                            </td>
                                            <td class="py-3">
                                                <div class="text-muted small report-desc-text">
                                                    {{ $report->description() ?: 'تقرير إحصائي ومحاسبي معتمد لصندوق التأمين الخاص.' }}
                                                </div>
                                            </td>
                                            <td class="text-center py-3">
                                                @if($report->isOfficial())
                                                    <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1" title="وثيقة رسمية معتمدة برقم تسلسلي ورمز QR">
                                                        <i class="fas fa-stamp me-1"></i> وثيقة رسمية (QR)
                                                    </span>
                                                @else
                                                    <span class="badge bg-light text-muted border px-2 py-1">
                                                        تقرير تشغيلي
                                                    </span>
                                                @endif

                                                @if($report->isHeavy())
                                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2 py-1 ms-1" title="تقرير كثيف البيانات يُنفذ في الخلفية">
                                                        <i class="fas fa-bolt me-1"></i> معالجة خلفية
                                                    </span>
                                                @endif
                                            </td>
                                            <td class="text-center pe-3 py-3">
                                                <a href="{{ route('reports.show', $report::key()) }}" class="btn btn-sm btn-primary fw-bold shadow-sm px-3 py-1">
                                                    <i class="fas fa-eye me-1"></i> معاينة وتشغيل
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach

        <!-- 3. واجهة السجلات الإلزامية (المادة 23 من اللائحة) -->
        @if(isset($statutoryRecords) && count($statutoryRecords) > 0)
        <div id="section-view-statutory" class="section-container d-none" data-section-name="statutory">
            <!-- ترويسة السجلات الإلزامية -->
            <div class="card border-0 shadow-sm mb-3" style="border-right: 5px solid #0d6efd !important;">
                <div class="card-body p-3 d-flex justify-content-between align-items-center flex-wrap gap-3">
                    <div class="d-flex align-items-center gap-3">
                        <button type="button" class="btn btn-outline-secondary btn-sm fw-bold px-3 py-2 shadow-sm" onclick="switchSection('overview')">
                            <i class="fas fa-arrow-right me-1"></i> العودة لكافة الأقسام
                        </button>
                        <div>
                            <h4 class="fw-bold mb-0 text-primary" style="font-size: 1.35rem;">
                                <i class="fas fa-book-bookmark me-2"></i> سجلات الصندوق العشرة الإلزامية (المادة 23 من اللائحة التنفيذية - قرار 548 لسنة 1994)
                            </h4>
                            <small class="text-muted">طبقا للمادة 23 من اللائحة التنفيذية (قرار 548 لسنة 1994) الخاضعة للتفتيش الجنائي والرقابي</small>
                        </div>
                    </div>

                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-primary fs-6 px-3 py-2">
                            <i class="fas fa-check-double me-1"></i> 10 سجلات رسمية معتمدة
                        </span>
                    </div>
                </div>
            </div>

            <!-- جدول السجلات الإلزامية -->
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover table-striped mb-0 align-middle text-center border-0">
                            <thead class="table-light text-secondary small">
                                <tr>
                                    <th style="width: 50px;" class="py-3">#</th>
                                    <th style="width: 220px;" class="text-start pe-3 py-3">اسم السجل القانوني</th>
                                    <th style="width: 190px;" class="py-3">السند اللائحي</th>
                                    <th class="text-start py-3">البيان والوصف المحاسبي والإداري</th>
                                    <th style="width: 170px;" class="py-3">الجدول / الوحدة</th>
                                    <th style="width: 130px;" class="py-3">الحركات المسجلة</th>
                                    <th style="width: 120px;" class="py-3">الإجراء</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php $i = 1; @endphp
                                @foreach($statutoryRecords as $key => $rec)
                                <tr>
                                    <td class="fw-bold text-muted">{{ $i++ }}</td>
                                    <td class="text-start pe-3">
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="rounded-circle bg-{{ $rec['color'] }} bg-opacity-10 text-{{ $rec['color'] }} d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; min-width: 32px;">
                                                <i class="fas {{ $rec['icon'] }} small"></i>
                                            </div>
                                            <span class="fw-bold text-dark">{{ $rec['title'] }}</span>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border px-2 py-1 small">
                                            {{ $rec['article'] }}
                                        </span>
                                    </td>
                                    <td class="text-start text-muted small" style="line-height: 1.4;">
                                        {{ $rec['desc'] }}
                                    </td>
                                    <td>
                                        <code class="text-primary small fw-bold">{{ $rec['model_label'] ?? $rec['route'] }}</code>
                                    </td>
                                    <td>
                                        <span class="badge bg-{{ $rec['count'] > 0 ? $rec['color'] : 'secondary' }} fs-6 px-2 py-1">
                                            {{ number_format($rec['count']) }}
                                        </span>
                                    </td>
                                    <td>
                                        <a href="{{ route($rec['route']) }}" class="btn btn-sm btn-outline-{{ $rec['color'] }} fw-bold px-3 py-1">
                                            <i class="fas fa-folder-open me-1"></i> فتح السجل
                                        </a>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        @endif

    @endif

</div>

<!-- CSS للتأثيرات البصرية والراحة التامة للعين -->
<style>
    .cursor-pointer {
        cursor: pointer;
    }
    .department-tile {
        min-height: 132px;
        border-radius: 10px;
        transition: transform 0.18s ease, box-shadow 0.18s ease, border-color 0.18s ease;
    }
    .department-tile:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 18px rgba(0, 0, 0, 0.08) !important;
    }
    .department-title-prominent {
        transition: color 0.15s ease;
    }
    .department-tile:hover .department-title-prominent {
        filter: brightness(0.85);
    }
    .section-pill-btn {
        background-color: #f8f9fa;
        color: #495057;
        border: 1px solid #dee2e6;
        font-size: 0.82rem;
    }
    .section-pill-btn:hover {
        background-color: #e9ecef;
        color: #212529;
    }
    .section-pill-btn.active {
        background-color: #0d6efd !important;
        color: #fff !important;
        border-color: #0d6efd !important;
        box-shadow: 0 2px 6px rgba(13, 110, 253, 0.35);
    }
    .section-pill-btn.active span.badge {
        background-color: #fff !important;
        color: #0d6efd !important;
    }
    .report-row:hover {
        background-color: #f8fbff !important;
    }
</style>

<!-- سكريبت التنقل الفوري بين الأقسام والبحث اللحظي -->
<script>
    function switchSection(targetKey) {
        // إخفاء كافة الحاويات
        document.querySelectorAll('.section-container').forEach(function(el) {
            el.classList.add('d-none');
        });

        // إزالة التنشيط عن كافة أزرار الـ Pills
        document.querySelectorAll('.section-pill-btn').forEach(function(btn) {
            btn.classList.remove('active');
        });

        // تنشيط الحاوية والزر المطلوب
        const targetView = document.getElementById('section-view-' + targetKey);
        const targetPill = document.getElementById('pill-' + targetKey);

        if (targetView) {
            targetView.classList.remove('d-none');
        } else {
            // fallback to overview
            document.getElementById('section-view-overview').classList.remove('d-none');
        }

        if (targetPill) {
            targetPill.classList.add('active');
        }

        // تحديث الرابط دون إعادة تحميل الصفحة (Deep Linking)
        const url = new URL(window.location);
        if (targetKey === 'overview') {
            url.searchParams.delete('section');
        } else {
            url.searchParams.set('section', targetKey);
        }
        window.history.pushState({ section: targetKey }, '', url);

        // التمرير اللطيف لأعلى المحتوى
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    document.addEventListener('DOMContentLoaded', function () {
        // فحص هل يوجد معامل section في الرابط عند التحميل
        const urlParams = new URLSearchParams(window.location.search);
        const sectionParam = urlParams.get('section') || '{{ $activeSection ?? "all" }}';
        const queryParam = urlParams.get('q');

        if (queryParam) {
            switchSection('overview');
        } else if (sectionParam && sectionParam !== 'all' && sectionParam !== 'overview') {
            switchSection(sectionParam);
        } else {
            switchSection('overview');
        }

        // التعامل مع زر الرجوع والتنقل بالمتصفح (Browser Back/Forward)
        window.addEventListener('popstate', function(e) {
            const currentParams = new URLSearchParams(window.location.search);
            const currentSec = currentParams.get('section') || 'overview';
            switchSection(currentSec);
        });

        // فلترة داخلية سريعة داخل جداول الأقسام (Live Table Filter)
        document.querySelectorAll('.live-table-filter').forEach(function(input) {
            input.addEventListener('keyup', function() {
                const term = this.value.trim().toLowerCase();
                const tableId = this.getAttribute('data-table');
                const table = document.getElementById(tableId);
                if (!table) return;

                const rows = table.querySelectorAll('tbody tr.report-row');
                rows.forEach(function(row) {
                    const text = row.textContent.toLowerCase();
                    if (text.includes(term)) {
                        row.style.display = '';
                    } else {
                        row.style.display = 'none';
                    }
                });
            });
        });
    });
</script>
@endsection
