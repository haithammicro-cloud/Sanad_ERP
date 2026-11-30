@extends('layouts.app')

@section('content')
<div class="container-fluid px-4 py-3" dir="rtl">

    <!-- Header -->
    <div class="mb-4 border-bottom pb-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h2 class="fw-bold text-dark mb-1"><i class="fas fa-sliders-h text-primary me-2"></i>مركز بناء التقارير المخصصة الشامل والاشتراكات</h2>
            <p class="text-muted mb-0">نظام تقارير متكامل يتيح استخراج التقارير التفصيلية للأعضاء والتقارير الإجمالية لكافة الصندوق والجهات وفقاً للائحة قرار 548 لسنة 1994.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('reports.index') }}" class="btn btn-outline-secondary fw-bold shadow-sm">
                ← العودة لمركز التقارير
            </a>
        </div>
    </div>

    <!-- 1. Module Selector -->
    <div class="row g-3 mb-4">
        @foreach($modules as $mKey => $mDef)
            <div class="col-md-2 col-sm-4 col-6">
                <a href="{{ route('reports.custom_builder', ['module' => $mKey]) }}" 
                   class="card text-decoration-none border-0 shadow-sm h-100 text-center p-3 transition-card {{ $selectedModuleKey == $mKey ? 'bg-primary text-white border-primary shadow' : 'bg-white text-dark hover-shadow' }}">
                    <div class="fs-3 mb-2">
                        @switch($mKey)
                            @case('members') 👥 @break
                            @case('loans') 💰 @break
                            @case('subscriptions') 📑 @break
                            @case('vouchers') 🧾 @break
                            @case('claims') 🛡️ @break
                            @case('career_movements') 🔄 @break
                            @case('salary_history') 📈 @break
                        @endswitch
                    </div>
                    <div class="fw-bold small">{{ $mDef['name'] }}</div>
                </a>
            </div>
        @endforeach
    </div>

    <!-- 2. Builder & Filters Form -->
    <div class="card shadow-sm border-0 mb-4 bg-white">
        <div class="card-header bg-dark text-white fw-bold py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <span>
                <i class="fas fa-cogs me-1"></i> إعدادات وتصفية تقرير: 
                <span class="text-warning">{{ $moduleInfo['name'] ?? $modules[$selectedModuleKey]['name'] }}</span>
            </span>
            <span class="small text-white-50">{{ $moduleInfo['description'] ?? $modules[$selectedModuleKey]['description'] }}</span>
        </div>
        <div class="card-body p-4">
            <form action="{{ route('reports.custom_builder.generate') }}" method="GET" id="customReportForm">
                <input type="hidden" name="module" value="{{ $selectedModuleKey }}">
                <input type="hidden" name="layout" id="activeLayoutInput" value="{{ $activeLayout ?? 'matrix' }}">
                <input type="hidden" name="year" id="summaryYearHidden" value="{{ $yearFilter ?? '' }}">
                <input type="hidden" name="all_years" id="allYearsInput" value="{{ request('all_years', '') }}">
                <input type="hidden" name="generate" value="1">

                @if($selectedModuleKey === 'subscriptions')
                <div class="alert alert-warning border-0 shadow-sm d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                    <div>
                        <i class="fas fa-exclamation-triangle me-2 fs-5 text-warning"></i>
                        <strong class="text-dark">هل تبحث عن حصر متأخرات سداد الاشتراكات الشهرية للأعضاء؟</strong>
                        <span class="d-block text-muted small mt-1">يمكنك استعراض التقرير الرقابي المعتمد لمتأخرات اشتراكات الأعضاء وحصر شهور الانقطاع والمبالغ المتأخرة مباشرة من مركز التقارير الموحد.</span>
                    </div>
                    <a href="{{ route('reports.show', 'subscriptions.arrears') }}" class="btn btn-warning fw-bold btn-sm shadow-sm">
                        <i class="fas fa-search-dollar me-1"></i> فتح تقرير متأخرات الاشتراكات المعتمد
                    </a>
                </div>
                <!-- اختيار نوع التقرير: تفصيلي أو إجمالي -->
                <div class="p-3 mb-4 bg-light rounded border border-2 border-primary border-opacity-25 shadow-sm">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                        <label class="form-label fw-bold text-dark fs-6 mb-0">
                            <i class="fas fa-layer-group text-primary me-1"></i> نوع التقرير المطلوب:
                        </label>
                        <span class="badge {{ ($reportType ?? 'summary') === 'summary' && !$targetMember ? 'bg-primary' : 'bg-success' }} fs-6">
                            النوع المعروض: {{ $targetMember || ($reportType ?? 'summary') === 'detailed' ? 'تقرير تفصيلي (لعضو)' : 'تقرير إجمالي (للصندوق والجهات)' }}
                        </span>
                    </div>

                    <div class="row g-2">
                        <div class="col-md-6">
                            <div class="form-check p-2 border rounded bg-white h-100 d-flex align-items-center {{ ($reportType ?? 'summary') === 'summary' && !$targetMember ? 'border-primary shadow-sm' : '' }}">
                                <input class="form-check-input ms-2 me-1" type="radio" name="report_type" id="rt_summary" value="summary" {{ ($reportType ?? 'summary') === 'summary' && !$targetMember ? 'checked' : '' }} onchange="onReportTypeChange('summary')">
                                <label class="form-check-label w-100 cursor-pointer" for="rt_summary">
                                    <strong class="d-block text-primary fs-6">📊 1. تقارير إجمالية (الصندوق / الجهات)</strong>
                                    <small class="text-muted">إجمالي استقطاعات الصندوق شهرياً حسب البنود، مصفوفة الشهور والجهات (Pivot)، والبيان المفصل بالجهات.</small>
                                </label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-check p-2 border rounded bg-white h-100 d-flex align-items-center {{ $targetMember || ($reportType ?? 'summary') === 'detailed' ? 'border-success shadow-sm' : '' }}">
                                <input class="form-check-input ms-2 me-1" type="radio" name="report_type" id="rt_detailed" value="detailed" {{ $targetMember || ($reportType ?? 'summary') === 'detailed' ? 'checked' : '' }} onchange="onReportTypeChange('detailed')">
                                <label class="form-check-label w-100 cursor-pointer" for="rt_detailed">
                                    <strong class="d-block text-success fs-6">👤 2. تقارير تفصيلية (كشف حساب عضو)</strong>
                                    <small class="text-muted">كشف حساب استقطاعات العضو التفصيلي بالبنود، الملخص المالي، الفحص السنوي الاكتواري، والسجل الزمني.</small>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
                @endif

                <!-- Column Checkboxes (فقط في التقارير الكلاسيكية) -->
                @if($selectedModuleKey !== 'subscriptions')
                <div class="mb-4 p-3 bg-light rounded border">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <label class="form-label fw-bold text-dark mb-0">
                            <i class="fas fa-columns text-primary me-1"></i> اختر الأعمدة المراد تضمينها بالتقرير:
                        </label>
                        <div>
                            <button type="button" class="btn btn-sm btn-outline-primary py-0" id="btn_check_all">تحديد الكل</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary py-0" id="btn_uncheck_all">إلغاء الكل</button>
                        </div>
                    </div>
                    <div class="row g-2 mt-1">
                        @foreach(($moduleInfo['columns'] ?? $modules[$selectedModuleKey]['columns']) as $colKey => $colDef)
                            @php
                                $isChecked = isset($selectedColumns) ? isset($selectedColumns[$colKey]) : ($colDef['default'] ?? false);
                            @endphp
                            <div class="col-md-3 col-sm-4 col-6">
                                <div class="form-check">
                                    <input class="form-check-input col-checkbox" type="checkbox" name="columns[]" value="{{ $colKey }}" id="col_{{ $colKey }}" {{ $isChecked ? 'checked' : '' }}>
                                    <label class="form-check-label small fw-semibold text-dark" for="col_{{ $colKey }}">
                                        {{ $colDef['label'] }}
                                        @if($colDef['numeric'] ?? false)
                                            <span class="text-muted">(رقم)</span>
                                        @endif
                                    </label>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
                @endif

                <!-- Filters -->
                <div class="row g-3 mb-4 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label fw-bold small text-muted">جهة العمل / الإدارة</label>
                        <select name="department" class="form-select form-select-sm select2" style="width: 100%;">
                            <option value="">-- كافة الإدارات --</option>
                            @foreach($departments as $dept)
                                <option value="{{ $dept }}" {{ ($departmentFilter ?? '') == $dept ? 'selected' : '' }}>{{ $dept }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label fw-bold small text-muted">حالة السداد / السجل</label>
                        <select name="status" class="form-select form-select-sm">
                            <option value="">-- الكل --</option>
                            @if($selectedModuleKey === 'members')
                                <option value="active" {{ ($statusFilter ?? '') === 'active' ? 'selected' : '' }}>على رأس العمل</option>
                                <option value="seconded" {{ ($statusFilter ?? '') === 'seconded' ? 'selected' : '' }}>إجازة / إعارة</option>
                            @elseif($selectedModuleKey === 'subscriptions')
                                <option value="paid" {{ ($statusFilter ?? '') === 'paid' ? 'selected' : '' }}>مسدد فقط</option>
                                <option value="unpaid" {{ ($statusFilter ?? '') === 'unpaid' ? 'selected' : '' }}>غير مسدد فقط</option>
                            @elseif($selectedModuleKey === 'vouchers')
                                <option value="receipt" {{ ($statusFilter ?? '') === 'receipt' ? 'selected' : '' }}>سندات قبض فقط</option>
                                <option value="payment" {{ ($statusFilter ?? '') === 'payment' ? 'selected' : '' }}>سندات صرف فقط</option>
                            @elseif($selectedModuleKey === 'loans')
                                <option value="approved" {{ ($statusFilter ?? '') === 'approved' ? 'selected' : '' }}>معتمد</option>
                                <option value="completed" {{ ($statusFilter ?? '') === 'completed' ? 'selected' : '' }}>مكتمل ومسدد</option>
                            @endif
                        </select>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label fw-bold small text-muted">من تاريخ</label>
                        <input type="date" name="date_from" class="form-control form-control-sm" value="{{ $dateFrom ?? '' }}">
                    </div>

                    <div class="col-md-2">
                        <label class="form-label fw-bold small text-muted">إلى تاريخ</label>
                        <input type="date" name="date_to" class="form-control form-control-sm" value="{{ $dateTo ?? '' }}">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-bold small text-muted">
                            {{ $selectedModuleKey === 'subscriptions' && ($reportType ?? 'summary') === 'detailed' ? 'ابحث عن العضو (مطلوب للكشف التفصيلي)' : 'بحث بالاسم / الرقم القومي' }}
                        </label>
                        <div class="input-group input-group-sm">
                            <input type="text" name="search" class="form-control" value="{{ $search ?? '' }}" placeholder="ابحث بالاسم أو الرقم القومي...">
                            @if(!empty($search))
                                <a href="{{ route('reports.custom_builder', ['module' => $selectedModuleKey, 'report_type' => $reportType ?? 'summary']) }}" class="btn btn-outline-secondary" title="مسح البحث">✕</a>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- إعدادات تنسيق الصفحة للطباعة الرسمية الموحدة -->
                <div class="row g-2 mb-3 pt-2 border-top">
                    <div class="col-md-3 col-sm-6">
                        <label class="form-label fw-bold small text-dark mb-1">
                            <i class="fas fa-file-alt text-secondary me-1"></i> اتجاه الورقة (A4):
                        </label>
                        <select name="orientation" class="form-select form-select-sm fw-bold">
                            <option value="landscape" {{ ($orientation ?? 'landscape') === 'landscape' ? 'selected' : '' }}>📄 A4 بالعرض (Landscape) — مفضل للجداول العريضة</option>
                            <option value="portrait" {{ ($orientation ?? '') === 'portrait' ? 'selected' : '' }}>📄 A4 بالطول (Portrait)</option>
                        </select>
                    </div>

                    <div class="col-md-3 col-sm-6">
                        <label class="form-label fw-bold small text-dark mb-1">
                            <i class="fas fa-list-ol text-secondary me-1"></i> كثافة السطور في الصفحة الورقية:
                        </label>
                        <select name="per_page" class="form-select form-select-sm fw-bold">
                            <option value="20" {{ ($perPage ?? 20) == 20 ? 'selected' : '' }}>20 سطراً بالصفحة (الافتراضي الذهبي)</option>
                            <option value="15" {{ ($perPage ?? 20) == 15 ? 'selected' : '' }}>15 سطراً بالصفحة (خط أكبر وتباعد واسع)</option>
                            <option value="25" {{ ($perPage ?? 20) == 25 ? 'selected' : '' }}>25 سطراً بالصفحة (مضغوط اقتصادي)</option>
                            <option value="30" {{ ($perPage ?? 20) == 30 ? 'selected' : '' }}>30 سطراً بالصفحة (أقصى كثافة للحبر والورق)</option>
                        </select>
                    </div>

                    <div class="col-md-6 d-flex align-items-center">
                        <small class="text-muted">
                            <i class="fas fa-check-circle text-success me-1"></i>
                            النظام يقسم السجلات تلقائياً إلى صفحات ورقية مستقلة مع ترقيم موحد <code>صفحة ( X ) من ( Y )</code> وترويسة رسمية وتذييل متكرر في كل صفحة.
                        </small>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 pt-2 border-top">
                    <div>
                        <button type="submit" class="btn btn-primary fw-bold px-4 shadow-sm">
                            <i class="fas fa-play me-1"></i> توليد ومعاينة التقرير
                        </button>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" formaction="{{ route('reports.custom_builder.export') }}" formmethod="GET" class="btn btn-success fw-bold px-3 shadow-sm">
                            <i class="fas fa-file-excel me-1"></i> تصدير إلى Excel (CSV)
                        </button>
                        <button type="submit" formaction="{{ route('reports.custom_builder.print') }}" formmethod="GET" formtarget="_blank" class="btn btn-danger fw-bold px-3 shadow-sm" id="btnPrintReport">
                            <i class="fas fa-print me-1"></i> طباعة رسمية مورقة (A4)
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- 3. Results Section -->
    @if(!($hasGenerated ?? false))
        <!-- بطاقة الانتظار الجاهزة للتوليد -->
        <div class="card shadow-sm border-0 mb-4 bg-white text-center py-5">
            <div class="card-body py-4">
                <div class="mb-3">
                    <span class="d-inline-flex align-items-center justify-content-center bg-light rounded-circle text-primary" style="width: 75px; height: 75px;">
                        <i class="fas fa-sliders-h fa-2x"></i>
                    </span>
                </div>
                <h4 class="fw-bold text-dark mb-2">جاهز لتوليد ومعاينة التقرير</h4>
                <p class="text-muted fs-6 mb-3">
                    قم باختيار الموديول وتحديد الفلاتر والأعمدة المطلوبة من الإعدادات بالأعلى، ثم اضغط على زر 
                    <span class="badge bg-primary px-3 py-2 fs-6 mx-1"><i class="fas fa-play me-1"></i> توليد ومعاينة التقرير</span>
                    لعرض النتائج.
                </p>
                <div class="text-secondary small">
                    <i class="fas fa-info-circle me-1"></i> لن يتم استدعاء أو تحميل أي بيانات تلقائياً حتى تضغط على زر التوليد لتفادي التمرير الطويل وإرهاق المتصفح.
                </div>
            </div>
        </div>
    @else

    @php
        $arabicMonths = [
            1 => 'يناير (01)', 2 => 'فبراير (02)', 3 => 'مارس (03)', 4 => 'أبريل (04)',
            5 => 'مايو (05)', 6 => 'يونيو (06)', 7 => 'يوليو (07)', 8 => 'أغسطس (08)',
            9 => 'سبتمبر (09)', 10 => 'أكتوبر (10)', 11 => 'نوفمبر (11)', 12 => 'ديسمبر (12)'
        ];

        $standardItemCols = [
            'ثابت الوظيفي',
            'متغير الوظيفي',
            'الدفعة',
            'السهر',
            'متغير1',
            'متغير2',
            'متغير3',
            'متغير4',
            'خصم سنوات سابقة',
            'اشتراك جديد',
            'إجازة بدون مرتب',
        ];
    @endphp

    {{-- =========================================================================
         قسم موديول الاشتراكات
         ========================================================================= --}}
    @if($selectedModuleKey === 'subscriptions')

        {{-- أولاً: في حال تحديد عضو معين (كشف حساب تفصيلي للعضو) --}}
        @if($targetMember)

            <!-- بطاقة بيانات وهوية العضو البارزة (الاسم والرقم القومي والإدارة بخط كبير) -->
            <div class="card shadow-sm border border-2 border-dark mb-3 bg-white">
                <div class="card-body p-3">
                    <div class="row align-items-center pb-3 mb-3 border-bottom border-2 border-dark">
                        <div class="col-md-5">
                            <small class="text-muted d-block fw-semibold">اسم العضو بالكامل:</small>
                            <div class="fs-4 fw-bold text-dark">{{ $targetMember->name }}</div>
                        </div>
                        <div class="col-md-4 text-center">
                            <small class="text-muted d-block fw-semibold">الرقم القومي (14 رقم):</small>
                            <span class="fs-5 font-monospace fw-bold bg-light px-3 py-1 border border-dark rounded d-inline-block text-dark">{{ $targetMember->national_id }}</span>
                        </div>
                        <div class="col-md-3 text-start">
                            <small class="text-muted d-block fw-semibold">جهة العمل / الإدارة:</small>
                            <div class="fs-5 fw-bold text-primary">{{ $targetMember->department ?: 'العام' }}</div>
                        </div>
                    </div>

                    <div class="row g-2 small text-dark">
                        <div class="col-md-3 col-6">
                            <span class="text-muted">رقم العضوية:</span>
                            <strong class="fs-6">{{ $memberSummary['code'] }}</strong>
                            @if($memberSummary['is_founder'])
                                <span class="badge bg-dark text-white ms-1">مؤسس 1994</span>
                            @endif
                            @if(!empty($memberSummary['is_seconded']))
                                <span class="badge bg-warning text-dark ms-1">معار / إجازة</span>
                            @endif
                        </div>
                        <div class="col-md-3 col-6">
                            <span class="text-muted">رقم الموظف:</span>
                            <strong class="fs-6">{{ $memberSummary['employee_id'] }}</strong>
                        </div>
                        <div class="col-md-3 col-6">
                            <span class="text-muted">المسمى الوظيفي:</span>
                            <strong>{{ $memberSummary['job_title'] }}</strong>
                        </div>
                        <div class="col-md-3 col-6">
                            <span class="text-muted">الأجر الأساسي الساري:</span>
                            <strong class="font-monospace text-primary fs-6">{{ number_format($memberSummary['basic_salary'], 2) }} ج.م</strong>
                        </div>
                        <div class="col-md-3 col-6">
                            <span class="text-muted">تاريخ التعيين بالهيئة:</span>
                            <strong>{{ $memberSummary['hiring_date'] }}</strong>
                        </div>
                        <div class="col-md-3 col-6">
                            <span class="text-muted">تاريخ الاشتراك بالصندوق:</span>
                            <strong>{{ $memberSummary['join_date'] }}</strong>
                        </div>
                        <div class="col-md-3 col-6">
                            <span class="text-muted">مدة الاشتراك الفعلية:</span>
                            <strong class="text-success">{{ $memberSummary['tenure_text'] }}</strong>
                        </div>
                        <div class="col-md-3 col-6">
                            <span class="text-muted">تاريخ المعاش المقدر:</span>
                            <strong>{{ $memberSummary['retirement_date'] }}</strong>
                        </div>
                    </div>
                </div>
            </div>

            <!-- بطاقات المؤشرات المالية التراكمية للعضو -->
            <div class="row g-2 mb-4 text-center">
                <div class="col">
                    <div class="border bg-white rounded p-2 shadow-sm">
                        <small class="text-muted d-block">إجمالي المطالبات المستحقة</small>
                        <strong class="fs-5 text-dark font-monospace">{{ number_format($memberSummary['total_due'], 2) }} ج.م</strong>
                    </div>
                </div>
                <div class="col">
                    <div class="border bg-white rounded p-2 shadow-sm">
                        <small class="text-muted d-block">المسدد فعلياً بالخزينة/البنك</small>
                        <strong class="fs-5 text-success font-monospace">{{ number_format($memberSummary['total_paid'], 2) }} ج.م</strong>
                    </div>
                </div>
                <div class="col">
                    <div class="border bg-white rounded p-2 shadow-sm">
                        <small class="text-muted d-block">المتأخرات غير المسددة</small>
                        <strong class="fs-5 font-monospace {{ $memberSummary['total_unpaid'] > 0 ? 'text-danger' : 'text-muted' }}">{{ number_format($memberSummary['total_unpaid'], 2) }} ج.م</strong>
                    </div>
                </div>
                <div class="col">
                    <div class="border bg-white rounded p-2 shadow-sm">
                        <small class="text-muted d-block">عدد الشهور المسددة</small>
                        <strong class="fs-5 text-primary">{{ $memberSummary['paid_months_count'] }} شهراً مسدداً</strong>
                    </div>
                </div>
                <div class="col">
                    <div class="border bg-white rounded p-2 shadow-sm">
                        <small class="text-muted d-block">نسبة الانتظام في السداد</small>
                        <strong class="fs-5 text-info">{{ $memberSummary['completion_rate'] }}%</strong>
                    </div>
                </div>
            </div>

            <!-- تبويبات التقارير التفصيلية للعضو -->
            <div class="card shadow-sm border-0 mb-4 bg-white">
                <div class="card-header bg-dark text-white py-2 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <span class="fw-bold"><i class="fas fa-palette me-1"></i> اختر نمط الكشف التفصيلي:</span>
                        <ul class="nav nav-pills gap-1" id="detailedTabs" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link py-1 px-3 text-white {{ in_array(($activeLayout ?? 'matrix'), ['matrix', 'detailed_items']) ? 'active bg-primary' : 'bg-secondary' }}" 
                                        id="tab-det-items-btn" data-bs-toggle="pill" data-bs-target="#tab-det-items" type="button" role="tab" onclick="setDesignLayout('matrix')">
                                    🌟 1. مصفوفي تحليلي شهري (صورة 5)
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link py-1 px-3 text-white {{ ($activeLayout ?? 'matrix') === 'condensed' ? 'active bg-primary' : 'bg-secondary' }}" 
                                        id="tab-det-condensed-btn" data-bs-toggle="pill" data-bs-target="#tab-det-condensed" type="button" role="tab" onclick="setDesignLayout('condensed')">
                                    📄 2. ملخص مالي (صورة 1)
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link py-1 px-3 text-white {{ ($activeLayout ?? 'matrix') === 'annual' ? 'active bg-primary' : 'bg-secondary' }}" 
                                        id="tab-det-annual-btn" data-bs-toggle="pill" data-bs-target="#tab-det-annual" type="button" role="tab" onclick="setDesignLayout('annual')">
                                    📊 3. فحص سنوي اكتواري (32 عاماً)
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link py-1 px-3 text-white {{ ($activeLayout ?? 'matrix') === 'chronological' ? 'active bg-primary' : 'bg-secondary' }}" 
                                        id="tab-det-chrono-btn" data-bs-toggle="pill" data-bs-target="#tab-det-chrono" type="button" role="tab" onclick="setDesignLayout('chronological')">
                                    📑 4. سجل زمني مبوب
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link py-1 px-3 text-white {{ ($activeLayout ?? 'matrix') === 'table' ? 'active bg-primary' : 'bg-secondary' }}" 
                                        id="tab-det-table-btn" data-bs-toggle="pill" data-bs-target="#tab-det-table" type="button" role="tab" onclick="setDesignLayout('table')">
                                    📋 5. جدول مالي مجمع
                                </button>
                            </li>
                        </ul>
                    </div>
                </div>

                <div class="card-body p-3">
                    <div class="tab-content" id="detailedTabsContent">

                        <!-- التبويب 1: تفصيلي بالبنود ومصفوفي (صورة 5) -->
                        <div class="tab-pane fade {{ in_array(($activeLayout ?? 'matrix'), ['matrix', 'detailed_items']) ? 'show active' : '' }}" id="tab-det-items" role="tabpanel">
                            @foreach($matrixGroupedByYear as $year => $months)
                                <div class="card mb-3 border shadow-sm">
                                    <div class="card-header bg-light py-2 d-flex justify-content-between align-items-center flex-wrap">
                                        <div class="fw-bold fs-6">
                                            📅 جدول الاستقطاعات الشهرية التحليلي والمصفوفي — لسنة ( {{ $year }} )
                                        </div>
                                        <div class="small">
                                            إجمالي استقطاعات السنة: <strong class="text-primary font-monospace">{{ number_format($matrixYearTotals[$year]['total'] ?? 0, 2) }} ج.م</strong> | 
                                            المسدد: <strong class="text-success font-monospace">{{ number_format($matrixYearTotals[$year]['paid'] ?? 0, 2) }}</strong> | 
                                            المتأخرات: <strong class="text-danger font-monospace">{{ number_format($matrixYearTotals[$year]['unpaid'] ?? 0, 2) }}</strong>
                                        </div>
                                    </div>
                                    <div class="table-responsive">
                                        <table class="table table-bordered table-sm text-center align-middle mb-0" style="font-size: 11px;">
                                            <thead class="table-secondary">
                                                <tr>
                                                    <th style="width: 30px;">#</th>
                                                    <th style="width: 90px;">الشهر</th>
                                                    <th style="width: 60px;">الحالة</th>
                                                    @foreach($uniqueDetailNames as $dName)
                                                        <th class="text-end">{{ $dName }}</th>
                                                    @endforeach
                                                    <th style="width: 90px;" class="text-end bg-light">اجمالي الثابت</th>
                                                    <th style="width: 90px;" class="text-end bg-light">اجمالي المتغير</th>
                                                    <th style="width: 100px;" class="text-end bg-primary text-white">اجمالي الاشتراكات</th>
                                                    <th style="width: 75px;">رقم السند</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($months as $mNum => $mData)
                                                    <tr>
                                                        <td>{{ $loop->iteration }}</td>
                                                        <td class="fw-bold font-monospace">{{ $arabicMonths[$mNum] ?? sprintf('%02d', $mNum) }}</td>
                                                        <td>
                                                            <span class="badge {{ $mData['is_paid'] ? 'bg-success' : 'bg-danger' }}">
                                                                {{ $mData['is_paid'] ? 'مسدد' : 'غير مسدد' }}
                                                            </span>
                                                        </td>
                                                        @foreach($uniqueDetailNames as $dName)
                                                            @php $val = $mData['items'][$dName] ?? 0; @endphp
                                                            <td class="text-end font-monospace {{ $val > 0 ? 'fw-bold' : 'text-muted' }}">
                                                                {{ $val > 0 ? number_format($val, 2) : '-' }}
                                                            </td>
                                                        @endforeach
                                                        <td class="text-end font-monospace fw-bold bg-light">{{ $mData['fixed_total'] > 0 ? number_format($mData['fixed_total'], 2) : '-' }}</td>
                                                        <td class="text-end font-monospace fw-bold bg-light">{{ $mData['variable_total'] > 0 ? number_format($mData['variable_total'], 2) : '-' }}</td>
                                                        <td class="text-end font-monospace fw-bold fs-6 bg-light text-primary">{{ number_format($mData['month_total'], 2) }}</td>
                                                        <td class="small">{{ $mData['voucher_ref'] ?: '---' }}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                            <tfoot class="table-secondary">
                                                <tr class="fw-bold">
                                                    <td colspan="3" class="text-center">إجمالي استقطاعات سنة ( {{ $year }} ):</td>
                                                    @foreach($uniqueDetailNames as $dName)
                                                        @php $val = $matrixYearTotals[$year]['item_totals'][$dName] ?? 0; @endphp
                                                        <td class="text-end font-monospace">{{ $val > 0 ? number_format($val, 2) : '-' }}</td>
                                                    @endforeach
                                                    <td class="text-end font-monospace">{{ number_format($matrixYearTotals[$year]['fixed_total'] ?? 0, 2) }}</td>
                                                    <td class="text-end font-monospace">{{ number_format($matrixYearTotals[$year]['variable_total'] ?? 0, 2) }}</td>
                                                    <td class="text-end font-monospace text-primary fs-6">{{ number_format($matrixYearTotals[$year]['total'] ?? 0, 2) }}</td>
                                                    <td class="small">{{ ($matrixYearTotals[$year]['unpaid'] ?? 0) == 0 ? 'مكتمل' : 'متأخرات' }}</td>
                                                </tr>
                                            </tfoot>
                                        </table>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <!-- التبويب 2: ملخص مالي مختصر (صورة 1) -->
                        <div class="tab-pane fade {{ ($activeLayout ?? 'matrix') === 'condensed' ? 'show active' : '' }}" id="tab-det-condensed" role="tabpanel">
                            <div class="table-responsive">
                                <table class="table table-bordered table-hover text-center align-middle mb-0" style="font-size: 12px;">
                                    <thead class="table-secondary">
                                        <tr>
                                            <th style="width: 40px;">#</th>
                                            <th style="width: 180px;">التاريخ</th>
                                            <th class="text-end" style="width: 180px;">اجمالي الثابت</th>
                                            <th class="text-end" style="width: 180px;">اجمالي المتغير</th>
                                            <th class="text-end bg-primary text-white" style="width: 200px;">اجمالي الاشتراكات</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @php
                                            $cIdx = 0;
                                            $grandFixed = 0;
                                            $grandVar = 0;
                                            $grandTotal = 0;
                                        @endphp
                                        @foreach($matrixByMonth as $ym => $mData)
                                            @php
                                                $cIdx++;
                                                $grandFixed += $mData['fixed_total'];
                                                $grandVar += $mData['variable_total'];
                                                $grandTotal += $mData['month_total'];
                                            @endphp
                                            <tr>
                                                <td>{{ $cIdx }}</td>
                                                <td class="fw-bold font-monospace">{{ $arabicMonths[$mData['month']] ?? sprintf('%02d', $mData['month']) }} ({{ $mData['year'] }})</td>
                                                <td class="text-end font-monospace">{{ number_format($mData['fixed_total'], 2) }}</td>
                                                <td class="text-end font-monospace">{{ number_format($mData['variable_total'], 2) }}</td>
                                                <td class="text-end font-monospace fw-bold fs-6 text-primary">{{ number_format($mData['month_total'], 2) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                    <tfoot class="table-secondary">
                                        <tr class="fw-bold fs-6">
                                            <td colspan="2" class="text-center">Grand Total (الإجمالي العام):</td>
                                            <td class="text-end font-monospace">{{ number_format($grandFixed, 2) }}</td>
                                            <td class="text-end font-monospace">{{ number_format($grandVar, 2) }}</td>
                                            <td class="text-end font-monospace text-warning fs-5">{{ number_format($grandTotal, 2) }}</td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>

                        <!-- التبويب 3: فحص سنوي اكتواري -->
                        <div class="tab-pane fade {{ ($activeLayout ?? 'matrix') === 'annual' ? 'show active' : '' }}" id="tab-det-annual" role="tabpanel">
                            <table class="table table-bordered table-sm text-center align-middle mb-0" style="font-size: 11px;">
                                <thead class="table-secondary">
                                    <tr>
                                        <th style="width: 40px;">م</th>
                                        <th style="width: 80px;">السنة</th>
                                        <th style="width: 120px;" class="text-end">إجمالي المستحق</th>
                                        <th style="width: 120px;" class="text-end">المسدد فعلياً</th>
                                        <th style="width: 120px;" class="text-end">المتأخرات</th>
                                        <th style="width: 100px;">شهور السداد</th>
                                        <th style="width: 90px;">النسبة %</th>
                                        <th>موقف السداد والتدقيق</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($yearlySummaries as $i => $ys)
                                        <tr>
                                            <td>{{ $i + 1 }}</td>
                                            <td class="fw-bold font-monospace">{{ $ys['year'] }}</td>
                                            <td class="text-end font-monospace">{{ number_format($ys['total_amount'] ?? $ys['total_due'] ?? 0, 2) }}</td>
                                            <td class="text-end font-monospace">{{ number_format($ys['paid_amount'] ?? $ys['total_paid'] ?? 0, 2) }}</td>
                                            <td class="text-end font-monospace">{{ number_format($ys['unpaid_amount'] ?? $ys['total_unpaid'] ?? 0, 2) }}</td>
                                            <td>{{ $ys['paid_months'] ?? $ys['paid_months_count'] ?? 0 }} / {{ $ys['active_months'] ?? $ys['total_months_count'] ?? 0 }}</td>
                                            <td class="fw-bold">{{ $ys['completion_rate'] }}%</td>
                                            <td>
                                                @if(($ys['unpaid_amount'] ?? $ys['total_unpaid'] ?? 0) == 0 && ($ys['paid_months'] ?? $ys['paid_months_count'] ?? 0) >= 12)
                                                    <span class="badge bg-success">سداد كامل منتظم</span>
                                                @elseif(($ys['paid_months'] ?? $ys['paid_months_count'] ?? 0) > 0)
                                                    <span class="badge bg-warning text-dark">سداد جزئي</span>
                                                @else
                                                    <span class="badge bg-danger">غير مسدد / انقطاع</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <!-- التبويب 4: سجل زمني مبوب -->
                        <div class="tab-pane fade {{ ($activeLayout ?? 'matrix') === 'chronological' ? 'show active' : '' }}" id="tab-det-chrono" role="tabpanel">
                            @foreach($groupedByYear as $year => $yData)
                                <div class="card mb-3 border shadow-sm">
                                    <div class="card-header bg-light py-2 d-flex justify-content-between align-items-center flex-wrap">
                                        <div class="fw-bold fs-6">📅 استقطاعات سنة ( {{ $year }} )</div>
                                        <div class="small">
                                            المستحق: <strong class="text-dark">{{ number_format($yData['year_total'], 2) }} ج.م</strong> |
                                            المسدد: <strong class="text-success">{{ number_format($yData['year_paid'], 2) }} ج.م</strong> |
                                            المتأخرات: <strong class="text-danger">{{ number_format($yData['year_unpaid'], 2) }} ج.م</strong>
                                        </div>
                                    </div>
                                    <div class="table-responsive">
                                        <table class="table table-sm table-bordered text-center align-middle mb-0">
                                            <thead class="table-secondary">
                                                <tr>
                                                    <th style="width: 45px;">الشهر</th>
                                                    <th>نوع الاستقطاع</th>
                                                    <th>بند الاشتراك</th>
                                                    <th style="width: 100px;" class="text-end">الأجر الأساسي</th>
                                                    <th style="width: 70px;">النسبة</th>
                                                    <th style="width: 105px;" class="text-end">المبلغ</th>
                                                    <th style="width: 95px;">تاريخ السداد</th>
                                                    <th style="width: 85px;">رقم السند</th>
                                                    <th style="width: 80px;">الحالة</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($yData['items'] as $item)
                                                    <tr>
                                                        <td class="fw-bold font-monospace">{{ $item['month'] }}</td>
                                                        <td>{{ $item['type_name'] }}</td>
                                                        <td class="fw-semibold">{{ $item['detail_name'] }}</td>
                                                        <td class="text-end font-monospace">{{ number_format($item['basic_salary'], 2) }}</td>
                                                        <td>{{ $item['deduction_percentage'] }}</td>
                                                        <td class="text-end font-monospace fw-bold">{{ number_format($item['amount'], 2) }}</td>
                                                        <td>{{ $item['paid_at'] ?: '---' }}</td>
                                                        <td class="small">{{ $item['voucher_number'] ?: '---' }}</td>
                                                        <td>
                                                            <span class="badge {{ $item['is_paid'] ? 'bg-success' : 'bg-danger' }}">
                                                                {{ $item['is_paid'] ? 'مسدد' : 'غير مسدد' }}
                                                            </span>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <!-- التبويب 5: جدول مالي مجمع -->
                        <div class="tab-pane fade {{ ($activeLayout ?? 'matrix') === 'table' ? 'show active' : '' }}" id="tab-det-table" role="tabpanel">
                            @php $tableCols = $selectedColumns; @endphp
                            <div class="table-responsive">
                                <table class="table table-bordered table-hover align-middle text-center mb-0">
                                    <thead class="table-secondary">
                                        <tr>
                                            <th style="width: 40px;">#</th>
                                            @foreach($tableCols as $colKey => $colDef)
                                                <th class="{{ ($colDef['numeric'] ?? false) ? 'text-end' : '' }}">{{ $colDef['label'] }}</th>
                                            @endforeach
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($rows as $i => $row)
                                            <tr>
                                                <td>{{ $i + 1 }}</td>
                                                @foreach($tableCols as $colKey => $colDef)
                                                    @php
                                                        $val = $row[$colKey] ?? '';
                                                        $isNum = $colDef['numeric'] ?? false;
                                                        $isProminent = in_array($colKey, ['member_name', 'national_id', 'department']);
                                                    @endphp
                                                    <td class="{{ $isNum ? 'text-end font-monospace fw-bold' : '' }} {{ $isProminent ? 'fw-bold fs-6 text-dark' : '' }}">
                                                        {{ $isNum && is_numeric($val) ? number_format((float)$val, 2) : $val }}
                                                    </td>
                                                @endforeach
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="{{ count($tableCols) + 1 }}" class="py-5 text-muted">
                                                    <h5>لا توجد سجلات تطابق محددات البحث المختارة.</h5>
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                    @if(!empty($totals) && count($rows) > 0)
                                    <tfoot class="table-secondary fw-bold">
                                        <tr>
                                            <th class="text-center">الإجمالي</th>
                                            @foreach($tableCols as $colKey => $colDef)
                                                @if($colDef['numeric'] ?? false)
                                                    <th class="text-end font-monospace">{{ number_format($totals[$colKey] ?? 0, 2) }}</th>
                                                @else
                                                    <th></th>
                                                @endif
                                            @endforeach
                                        </tr>
                                    </tfoot>
                                    @endif
                                </table>
                            </div>
                        </div>

                    </div>
                </div>
            </div>

        {{-- ثانياً: النمط الإجمالي للصندوق والجهات (عند عدم تحديد عضو مفرد وكان التقرير إجمالي) --}}
        @elseif(($reportType ?? 'summary') === 'summary')

            <div class="card shadow-sm border-0 mb-4 bg-white">
                <div class="card-header bg-dark text-white py-2 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <span class="fw-bold"><i class="fas fa-chart-pie me-1"></i> اختر نمط التقرير الإجمالي للعرض والطباعة:</span>
                        <ul class="nav nav-pills gap-1" id="summaryTabs" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link py-1 px-3 text-white {{ ($activeLayout ?? 'summary_monthly') === 'summary_monthly' ? 'active bg-primary' : 'bg-secondary' }}"
                                        id="tab-sum-monthly-btn" type="button" role="tab" onclick="switchSummaryLayout('summary_monthly')">
                                    📊 1. إجمالي الصندوق الشهري بالبنود (صورة 2)
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link py-1 px-3 text-white {{ ($activeLayout ?? 'summary_monthly') === 'summary_pivot' ? 'active bg-primary' : 'bg-secondary' }}"
                                        id="tab-sum-pivot-btn" type="button" role="tab" onclick="switchSummaryLayout('summary_pivot')">
                                    🏢 2. مصفوفة إجمالي الجهات والشهور (صورة 4)
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link py-1 px-3 text-white {{ ($activeLayout ?? 'summary_monthly') === 'summary_breakdown' ? 'active bg-primary' : 'bg-secondary' }}"
                                        id="tab-sum-breakdown-btn" type="button" role="tab" onclick="switchSummaryLayout('summary_breakdown')">
                                    📑 3. إجمالي الشهور والجهات مفصل بالبنود (صورة 3)
                                </button>
                            </li>
                        </ul>
                    </div>
                    @if(!empty($availableSummaryYears))
                    <div class="d-flex align-items-center gap-2">
                        <label class="small text-white-50 mb-0">السنة:</label>
                        <select class="form-select form-select-sm bg-light text-dark fw-bold" style="width: auto; min-width: 120px;" onchange="applySummaryYearFilter(this.value)">
                            <option value="" {{ empty($yearFilter) && !request()->boolean('all_years') ? 'selected' : '' }}>
                                {{ ($activeLayout ?? 'summary_monthly') === 'summary_breakdown' && !empty($breakdownEffectiveYear) ? "الافتراضي ({$breakdownEffectiveYear})" : 'كافة السنوات' }}
                            </option>
                            @if(($activeLayout ?? 'summary_monthly') === 'summary_breakdown')
                                <option value="__all__" {{ request()->boolean('all_years') ? 'selected' : '' }}>كافة السنوات (كل السجلات)</option>
                            @endif
                            @foreach($availableSummaryYears as $availYear)
                                <option value="{{ $availYear }}" {{ (int)($yearFilter ?? 0) === (int)$availYear ? 'selected' : '' }}>{{ $availYear }}</option>
                            @endforeach
                        </select>
                    </div>
                    @endif
                </div>

                <div class="card-body p-3">
                    <div class="tab-content" id="summaryTabsContent">

                        <!-- التبويب 1: إجمالي الصندوق الشهري حسب البنود (صورة 2) -->
                        <div class="tab-pane fade {{ ($activeLayout ?? 'summary_monthly') === 'summary_monthly' ? 'show active' : '' }}" id="tab-sum-monthly" role="tabpanel">
                            @if(($activeLayout ?? 'summary_monthly') === 'summary_monthly')
                            @forelse($summaryMonthlyByYear as $yKey => $yData)
                                <div class="card mb-4 border shadow-sm">
                                    <div class="card-header bg-light py-2 d-flex justify-content-between align-items-center flex-wrap">
                                        <div class="fw-bold fs-6 text-dark">
                                            📊 كشف إجمالي استقطاعات الصندوق الشهري حسب البنود — لسنة ( <strong>{{ $yKey }}</strong> )
                                        </div>
                                        <div class="small">
                                            الإجمالي العام: <strong class="text-primary font-monospace fs-6">{{ number_format($yData['year_grand_total'], 2) }} ج.م</strong> | 
                                            الثابت: <strong class="text-dark font-monospace">{{ number_format($yData['year_fixed_total'], 2) }}</strong> | 
                                            المتغير: <strong class="text-dark font-monospace">{{ number_format($yData['year_variable_total'], 2) }}</strong>
                                        </div>
                                    </div>
                                    <div class="table-responsive">
                                        <table class="table table-bordered table-sm table-hover text-center align-middle mb-0" style="font-size: 11px;">
                                            <thead class="table-secondary">
                                                <tr>
                                                    <th style="width: 35px;">#</th>
                                                    <th style="width: 105px;">التاريخ</th>
                                                    @foreach($standardItemCols as $colName)
                                                        <th class="text-end">{{ $colName }}</th>
                                                    @endforeach
                                                    <th style="width: 110px;" class="text-end bg-light">اجمالي الثابت</th>
                                                    <th style="width: 110px;" class="text-end bg-light">اجمالي المتغير</th>
                                                    <th style="width: 120px;" class="text-end bg-primary text-white">اجمالي الاشتراكات</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @for($m = 1; $m <= 12; $m++)
                                                    @php
                                                        $mData = $yData['months'][$m] ?? null;
                                                        $hasData = $mData && ($mData['month_total'] > 0);
                                                    @endphp
                                                    <tr class="{{ $hasData ? '' : 'text-muted' }}">
                                                        <td>{{ $m }}</td>
                                                        <td class="fw-bold font-monospace">{{ $arabicMonths[$m] ?? sprintf('%02d', $m) }}-{{ $yKey }}</td>
                                                        @foreach($standardItemCols as $colName)
                                                            @php $val = $mData['items'][$colName] ?? 0; @endphp
                                                            <td class="text-end font-monospace {{ $val > 0 ? 'fw-bold' : 'text-muted' }}">
                                                                {{ $val > 0 ? number_format($val, 2) : '-' }}
                                                            </td>
                                                        @endforeach
                                                        <td class="text-end font-monospace fw-bold bg-light">{{ $hasData && $mData['fixed_total'] > 0 ? number_format($mData['fixed_total'], 2) : '-' }}</td>
                                                        <td class="text-end font-monospace fw-bold bg-light">{{ $hasData && $mData['variable_total'] > 0 ? number_format($mData['variable_total'], 2) : '-' }}</td>
                                                        <td class="text-end font-monospace fw-bold fs-6 bg-light text-primary">{{ $hasData ? number_format($mData['month_total'], 2) : '-' }}</td>
                                                    </tr>
                                                @endfor
                                            </tbody>
                                            <tfoot class="table-secondary fw-bold">
                                                <tr class="fw-bold fs-6">
                                                    <td colspan="2" class="text-center">Grand Total (الإجمالي العام):</td>
                                                    @foreach($standardItemCols as $colName)
                                                        @php $val = $yData['year_items'][$colName] ?? 0; @endphp
                                                        <td class="text-end font-monospace">{{ $val > 0 ? number_format($val, 2) : '-' }}</td>
                                                    @endforeach
                                                    <td class="text-end font-monospace">{{ number_format($yData['year_fixed_total'], 2) }}</td>
                                                    <td class="text-end font-monospace">{{ number_format($yData['year_variable_total'], 2) }}</td>
                                                    <td class="text-end font-monospace text-primary fs-6">{{ number_format($yData['year_grand_total'], 2) }}</td>
                                                </tr>
                                            </tfoot>
                                        </table>
                                    </div>
                                </div>
                            @empty
                                <div class="alert alert-light text-center border p-4">
                                    لا توجد اشتراكات مسجلة للفترة المحددة.
                                </div>
                            @endforelse
                            @endif
                        </div>

                        <!-- التبويب 2: مصفوفة إجمالي الجهات والشهور Pivot (صورة 4) -->
                        <div class="tab-pane fade {{ ($activeLayout ?? 'summary_monthly') === 'summary_pivot' ? 'show active' : '' }}" id="tab-sum-pivot" role="tabpanel">
                            @if(($activeLayout ?? 'summary_monthly') === 'summary_pivot')
                            @forelse($summaryPivotByYear as $yKey => $pData)
                                <div class="card mb-4 border shadow-sm">
                                    <div class="card-header bg-light py-2 d-flex justify-content-between align-items-center flex-wrap">
                                        <div class="fw-bold fs-6 text-dark">
                                            🏢 مصفوفة إجمالي الاشتراكات حسب الجهات والشهور (Pivot) — لسنة ( <strong>{{ $yKey }}</strong> )
                                        </div>
                                        <div class="small">
                                            الإجمالي العام لكافة الجهات: <strong class="text-primary font-monospace fs-6">{{ number_format($pData['grand_total'], 2) }} ج.م</strong>
                                        </div>
                                    </div>
                                    <div class="table-responsive">
                                        <table class="table table-bordered table-sm table-hover text-center align-middle mb-0" style="font-size: 11px;">
                                            <thead class="table-secondary">
                                                <tr>
                                                    <th style="width: 105px;">Row Labels (التاريخ)</th>
                                                    @foreach($summaryEntities as $ent)
                                                        <th class="text-end">{{ $ent }}</th>
                                                    @endforeach
                                                    <th style="width: 120px;" class="text-end bg-primary text-white">Grand Total</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @for($m = 1; $m <= 12; $m++)
                                                    @php $mTot = $pData['month_totals'][$m] ?? 0; @endphp
                                                    <tr>
                                                        <td class="fw-bold font-monospace">01/{{ sprintf('%02d', $m) }}/{{ $yKey }}</td>
                                                        @foreach($summaryEntities as $ent)
                                                            @php $val = $pData['matrix'][$m][$ent] ?? 0; @endphp
                                                            <td class="text-end font-monospace {{ $val > 0 ? 'fw-bold' : 'text-muted' }}">
                                                                {{ $val > 0 ? number_format($val, 2) : '-' }}
                                                            </td>
                                                        @endforeach
                                                        <td class="text-end font-monospace fw-bold bg-light fs-6 text-primary">
                                                            {{ $mTot > 0 ? number_format($mTot, 2) : '-' }}
                                                        </td>
                                                    </tr>
                                                @endfor
                                            </tbody>
                                            <tfoot class="table-secondary fw-bold">
                                                <tr class="fw-bold fs-6">
                                                    <td class="text-center">Grand Total:</td>
                                                    @foreach($summaryEntities as $ent)
                                                        @php $entTot = $pData['entity_totals'][$ent] ?? 0; @endphp
                                                        <td class="text-end font-monospace">{{ $entTot > 0 ? number_format($entTot, 2) : '-' }}</td>
                                                    @endforeach
                                                    <td class="text-end font-monospace text-primary fs-6">{{ number_format($pData['grand_total'], 2) }}</td>
                                                </tr>
                                            </tfoot>
                                        </table>
                                    </div>
                                </div>
                            @empty
                                <div class="alert alert-light text-center border p-4">
                                    لا توجد اشتراكات مسجلة للفترة المحددة.
                                </div>
                            @endforelse
                            @endif
                        </div>

                        <!-- التبويب 3: إجمالي الشهور والجهات مفصل بالبنود (صورة 3) -->
                        <div class="tab-pane fade {{ ($activeLayout ?? 'summary_monthly') === 'summary_breakdown' ? 'show active' : '' }}" id="tab-sum-breakdown" role="tabpanel">
                            @if(($activeLayout ?? 'summary_monthly') === 'summary_breakdown')
                            @forelse($summaryBreakdownByYear as $yKey => $bData)
                                <div class="card mb-4 border shadow-sm">
                                    <div class="card-header bg-light py-2 d-flex justify-content-between align-items-center flex-wrap">
                                        <div class="fw-bold fs-6 text-dark">
                                            📑 كشف إجمالي اشتراكات الشهور والجهات مفصل بالبنود — لسنة ( <strong>{{ $yKey }}</strong> )
                                        </div>
                                        <div class="small">
                                            الإجمالي السنوي العام: <strong class="text-primary font-monospace fs-6">{{ number_format($bData['year_grand_total'], 2) }} ج.م</strong>
                                        </div>
                                    </div>
                                    <div class="p-3">
                                        @foreach($bData['months'] as $mNum => $mGroup)
                                            <div class="card mb-3 border">
                                                <div class="card-header bg-secondary text-white py-1 d-flex justify-content-between align-items-center flex-wrap" style="font-size: 11px;">
                                                    <span class="fw-bold">📅 شهر: 01/{{ sprintf('%02d', $mNum) }}/{{ $yKey }} ({{ $arabicMonths[$mNum] ?? '' }})</span>
                                                    <span>إجمالي استقطاعات الشهر: <strong class="font-monospace text-warning">{{ number_format($mGroup['month_subtotal'], 2) }} ج.م</strong></span>
                                                </div>
                                                <div class="table-responsive">
                                                    <table class="table table-bordered table-sm text-center align-middle mb-0" style="font-size: 10.5px;">
                                                        <thead class="table-light">
                                                            <tr>
                                                                <th style="width: 30px;">#</th>
                                                                <th style="width: 150px;" class="text-start">الجهة</th>
                                                                @foreach($standardItemCols as $colName)
                                                                    <th class="text-end">{{ $colName }}</th>
                                                                @endforeach
                                                                <th style="width: 95px;" class="text-end bg-light">اجمالي الثابت</th>
                                                                <th style="width: 95px;" class="text-end bg-light">اجمالي المتغير</th>
                                                                <th style="width: 105px;" class="text-end bg-primary text-white">اجمالي الاشتراكات</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            @php $entIdx = 0; @endphp
                                                            @foreach($mGroup['entities'] as $eName => $eData)
                                                                @php $entIdx++; @endphp
                                                                <tr>
                                                                    <td>{{ $entIdx }}</td>
                                                                    <td class="text-start fw-bold">{{ $eName }}</td>
                                                                    @foreach($standardItemCols as $colName)
                                                                        @php $val = $eData['items'][$colName] ?? 0; @endphp
                                                                        <td class="text-end font-monospace {{ $val > 0 ? 'fw-bold' : 'text-muted' }}">
                                                                            {{ $val > 0 ? number_format($val, 2) : '-' }}
                                                                        </td>
                                                                    @endforeach
                                                                    <td class="text-end font-monospace fw-bold bg-light">{{ $eData['fixed_total'] > 0 ? number_format($eData['fixed_total'], 2) : '-' }}</td>
                                                                    <td class="text-end font-monospace fw-bold bg-light">{{ $eData['variable_total'] > 0 ? number_format($eData['variable_total'], 2) : '-' }}</td>
                                                                    <td class="text-end font-monospace fw-bold bg-light text-primary">{{ number_format($eData['total'], 2) }}</td>
                                                                </tr>
                                                            @endforeach
                                                        </tbody>
                                                        <tfoot class="table-secondary">
                                                            <tr class="fw-bold">
                                                                <td colspan="2" class="text-center font-monospace">01/{{ sprintf('%02d', $mNum) }}/{{ $yKey }} Total:</td>
                                                                @foreach($standardItemCols as $colName)
                                                                    @php $val = $mGroup['item_subtotals'][$colName] ?? 0; @endphp
                                                                    <td class="text-end font-monospace">{{ $val > 0 ? number_format($val, 2) : '-' }}</td>
                                                                @endforeach
                                                                <td class="text-end font-monospace">{{ number_format($mGroup['month_fixed_subtotal'], 2) }}</td>
                                                                <td class="text-end font-monospace">{{ number_format($mGroup['month_variable_subtotal'], 2) }}</td>
                                                                <td class="text-end font-monospace text-primary fs-6">{{ number_format($mGroup['month_subtotal'], 2) }}</td>
                                                            </tr>
                                                        </tfoot>
                                                    </table>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @empty
                                <div class="alert alert-light text-center border p-4">
                                    لا توجد اشتراكات مسجلة للفترة المحددة.
                                </div>
                            @endforelse
                            @endif
                        </div>

                    </div>
                </div>
            </div>

        {{-- ثالثاً: النمط التفصيلي (بحث متعدد أو جدول عام للاشتراكات بدون عضو محدد) --}}
        @else
            <div class="card shadow-sm border-0 mb-4 bg-white">
                <div class="card-header bg-dark text-white fw-bold py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div>
                        <i class="fas fa-table me-1"></i> سجل الاشتراكات التفصيلي: 
                        <span class="badge bg-light text-dark ms-2">{{ count($rows) }} سجل</span>
                    </div>
                </div>

                @if(!empty($totals))
                <div class="bg-light p-3 border-bottom">
                    <div class="row g-2 text-center">
                        @foreach($totals as $tKey => $tVal)
                            <div class="col">
                                <div class="border bg-white rounded p-2">
                                    <small class="text-muted d-block">{{ $selectedColumns[$tKey]['label'] ?? $tKey }}</small>
                                    <strong class="fs-6 text-primary font-monospace">{{ number_format($tVal, 2) }}</strong>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
                @endif

                <div class="card-body p-0 table-responsive">
                    <table class="table table-bordered table-hover align-middle text-center mb-0" id="customResultsTable">
                        <thead class="table-secondary">
                            <tr>
                                <th style="width: 40px;">#</th>
                                @foreach($selectedColumns as $colKey => $colDef)
                                    <th class="{{ ($colDef['numeric'] ?? false) ? 'text-end' : '' }}">{{ $colDef['label'] }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($rows as $i => $row)
                                <tr>
                                    <td>{{ $i + 1 }}</td>
                                    @foreach($selectedColumns as $colKey => $colDef)
                                        @php
                                            $val = $row[$colKey] ?? '';
                                            $isNum = $colDef['numeric'] ?? false;
                                            $isProminent = in_array($colKey, ['member_name', 'national_id', 'department']);
                                        @endphp
                                        <td class="{{ $isNum ? 'text-end font-monospace fw-bold' : '' }} {{ $isProminent ? 'fw-bold fs-6 text-dark' : '' }}">
                                            {{ $isNum && is_numeric($val) ? number_format((float)$val, 2) : $val }}
                                        </td>
                                    @endforeach
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ count($selectedColumns) + 1 }}" class="py-5 text-muted">
                                        <h5>لا توجد سجلات تطابق محددات البحث المختارة.</h5>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if(!empty($totals) && count($rows) > 0)
                        <tfoot class="table-secondary fw-bold">
                            <tr>
                                <th colspan="1" class="text-center">الإجمالي</th>
                                @foreach($selectedColumns as $colKey => $colDef)
                                    @if($colDef['numeric'] ?? false)
                                        <th class="text-end font-monospace">{{ number_format($totals[$colKey] ?? 0, 2) }}</th>
                                    @else
                                        <th></th>
                                    @endif
                                @endforeach
                            </tr>
                        </tfoot>
                        @endif
                    </table>
                </div>
            </div>
        @endif

    {{-- =========================================================================
         قسم الموديولات الأخرى (الأعضاء، القروض، السندات، المطالبات)
         ========================================================================= --}}
    @else

        <div class="card shadow-sm border-0 mb-4 bg-white">
            <div class="card-header bg-secondary text-white fw-bold py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <i class="fas fa-table me-1"></i> نتيجة التقرير المعروضة: 
                    <span class="badge bg-light text-dark ms-2">{{ number_format($totalCount ?? count($rows)) }} سجل</span>
                    @if(isset($paginatedRows) && $paginatedRows->total() > $paginatedRows->perPage())
                        <span class="badge bg-info text-dark ms-1">معاينة مقسمة إلى صفحات ({{ $paginatedRows->perPage() }} بالصفحة)</span>
                    @endif
                </div>
                @if(isset($paginatedRows) && $paginatedRows->total() > 0)
                <div class="small">
                    <span class="text-white-50">الصفحة:</span> 
                    <strong>{{ $paginatedRows->currentPage() }}</strong> من <strong>{{ $paginatedRows->lastPage() }}</strong>
                </div>
                @endif
            </div>

            @if(!empty($totals))
            <div class="bg-light p-3 border-bottom">
                <div class="row g-2 text-center">
                    @foreach($totals as $tKey => $tVal)
                        <div class="col">
                            <div class="border bg-white rounded p-2">
                                <small class="text-muted d-block">{{ $selectedColumns[$tKey]['label'] }}</small>
                                <strong class="fs-6 text-primary font-monospace">{{ number_format($tVal, 2) }}</strong>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
            @endif

            <div class="card-body p-0 table-responsive" style="max-height: 650px; overflow-y: auto;">
                <table class="table table-bordered table-hover align-middle text-center mb-0" id="customResultsTable">
                    <thead class="table-secondary sticky-top">
                        <tr>
                            <th style="width: 50px;">#</th>
                            @foreach($selectedColumns as $colKey => $colDef)
                                <th class="{{ ($colDef['numeric'] ?? false) ? 'text-end' : '' }}">{{ $colDef['label'] }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse(($paginatedRows ?? $rows) as $i => $row)
                            <tr>
                                <td>{{ isset($paginatedRows) ? (($paginatedRows->currentPage() - 1) * $paginatedRows->perPage() + $i + 1) : ($i + 1) }}</td>
                                @foreach($selectedColumns as $colKey => $colDef)
                                    @php
                                        $val = $row[$colKey] ?? '';
                                        $isNum = $colDef['numeric'] ?? false;
                                    @endphp
                                    <td class="{{ $isNum ? 'text-end font-monospace fw-bold' : '' }}">
                                        {{ $isNum && is_numeric($val) ? number_format((float)$val, 2) : $val }}
                                    </td>
                                @endforeach
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ count($selectedColumns) + 1 }}" class="py-5 text-muted">
                                    <h5>لا توجد سجلات تطابق محددات البحث المختارة.</h5>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if(!empty($totals) && count($rows) > 0)
                    <tfoot class="table-secondary fw-bold sticky-bottom">
                        <tr>
                            <th colspan="1" class="text-center">الإجمالي العام</th>
                            @foreach($selectedColumns as $colKey => $colDef)
                                @if($colDef['numeric'] ?? false)
                                    <th class="text-end font-monospace">{{ number_format($totals[$colKey] ?? 0, 2) }}</th>
                                @else
                                    <th></th>
                                @endif
                            @endforeach
                        </tr>
                    </tfoot>
                    @endif
                </table>
            </div>

            @if(isset($paginatedRows) && $paginatedRows->hasPages())
            <div class="card-footer bg-light d-flex justify-content-between align-items-center flex-wrap gap-2 py-3" dir="rtl">
                <div class="text-muted small">
                    عرض السجلات من <strong>{{ $paginatedRows->firstItem() }}</strong> إلى <strong>{{ $paginatedRows->lastItem() }}</strong> من إجمالي <strong>{{ number_format($paginatedRows->total()) }}</strong> سجل.
                </div>
                <div dir="ltr">
                    {{ $paginatedRows->appends(request()->except(['_token', 'page']))->links('pagination::bootstrap-5') }}
                </div>
            </div>
            @endif
        </div>

    @endif
    @endif

</div>

<script>
    document.getElementById('btn_check_all')?.addEventListener('click', function() {
        document.querySelectorAll('.col-checkbox').forEach(cb => cb.checked = true);
    });
    document.getElementById('btn_uncheck_all')?.addEventListener('click', function() {
        document.querySelectorAll('.col-checkbox').forEach(cb => cb.checked = false);
    });

    function setDesignLayout(layout) {
        const layoutInput = document.getElementById('activeLayoutInput');
        if (layoutInput) {
            layoutInput.value = layout;
        }
    }

    function switchSummaryLayout(layout) {
        setDesignLayout(layout);
        const form = document.getElementById('customReportForm');
        if (form) {
            form.submit();
        }
    }

    function applySummaryYearFilter(yearVal) {
        const yearInput = document.getElementById('summaryYearHidden');
        const allYearsInput = document.getElementById('allYearsInput');
        if (yearVal === '__all__') {
            if (yearInput) yearInput.value = '';
            if (allYearsInput) allYearsInput.value = '1';
        } else {
            if (yearInput) yearInput.value = yearVal;
            if (allYearsInput) allYearsInput.value = '';
        }
        const form = document.getElementById('customReportForm');
        if (form) {
            form.submit();
        }
    }

    function onReportTypeChange(type) {
        const form = document.getElementById('customReportForm');
        if (form) {
            if (type === 'summary') {
                document.getElementById('activeLayoutInput').value = 'summary_monthly';
            } else {
                document.getElementById('activeLayoutInput').value = 'matrix';
            }
            form.submit();
        }
    }
</script>
@endsection
