@extends('layouts.app')

@section('content')
<div class="container-fluid py-4" dir="rtl">
    <!-- رسائل التنبيه والنجاح -->
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show fw-bold d-print-none shadow-sm mb-4" role="alert">
            <i class="fas fa-check-circle me-1"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show fw-bold d-print-none shadow-sm mb-4" role="alert">
            <i class="fas fa-exclamation-triangle me-1"></i>
            <ul class="mb-0 d-inline-block ps-3">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

        <!-- أزرار التحكم والتقارير الموحدة للعضو -->
    <div class="d-flex justify-content-between align-items-center mb-4 d-print-none flex-wrap gap-2">
        <div>
            <h3 class="fw-bold text-primary mb-0">📄 كشف حساب وبيانات العضو</h3>
            <span class="text-muted small">كود العضو: #{{ $member->member_code ?? $member->id }} | {{ $member->name }}</span>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <!-- 1. بيان الاشتراكات السنوي المطابق للنموذج الورقي (1994-2026) -->
            <a href="{{ route('members.reports.annual_subscriptions', $member->id) }}"
               class="btn btn-primary fw-bold px-3 shadow-sm js-member-report-preview"
               data-report-title="بيان الاشتراكات السنوي (ثابت / متغير) — {{ $member->name }}">
                <i class="fas fa-file-invoice-dollar me-1"></i> بيان الاشتراكات السنوي (ثابت / متغير)
            </a>

            <!-- 2. كشف الحساب الشامل المعتمد للطباعة A4 -->
            <a href="{{ route('members.print_statement', $member->id) }}"
               class="btn btn-dark fw-bold px-3 shadow-sm js-member-report-preview"
               data-report-title="كشف الحساب الشامل A4 — {{ $member->name }}">
                <i class="fas fa-print me-1"></i> كشف الحساب الشامل A4
            </a>

            <!-- 3. خطاب إنذار انقطاع السداد (المادتين 8 و 10 من اللائحة) -->
            <a href="{{ route('members.reports.default_notice', $member->id) }}"
               class="btn btn-outline-danger fw-bold px-3 shadow-sm js-member-report-preview"
               data-report-title="خطاب إنذار انقطاع سداد (شهرين) — {{ $member->name }}">
                <i class="fas fa-exclamation-triangle me-1"></i> خطاب إنذار انقطاع سداد (شهرين)
            </a>

            <!-- 4. سجل تدرج الأجور الوظيفية -->
            <a href="{{ route('members.salaries.index', $member->id) }}" class="btn btn-outline-secondary fw-bold px-3 shadow-sm">
                <i class="fas fa-money-bill-wave me-1"></i> سجل الأجور
            </a>

            <a href="{{ route('members.index') }}" class="btn btn-secondary fw-bold px-3 shadow-sm">
                <i class="fas fa-arrow-right me-1"></i> عودة للسجل
            </a>
        </div>
    </div>

    <!-- بطاقة كشف الحساب الرئيسية -->
    <div class="card shadow-sm border-0 mb-4" id="printableArea">
        <div class="card-header bg-dark text-white text-center py-3">
            <h4 class="mb-0 fw-bold">{{ fund_name() }}</h4>
            <p class="mb-0 mt-1 small opacity-75">كشف حساب تفصيلي للعضو</p>
        </div>
        
        <div class="card-body p-4">
            <!-- بطاقة بيانات وهوية العضو الأساسية (واضحة وبارزة ومتناسقة) -->
            <div class="member-profile-card bg-light border rounded-3 p-3 mb-4 shadow-xs">
                <!-- شريط اسم العضو والهوية -->
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 pb-3 mb-3 border-bottom">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center shadow-xs flex-shrink-0" style="width: 54px; height: 54px; font-size: 24px;">
                            <i class="fas fa-user-tie"></i>
                        </div>
                        <div>
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <h4 class="fw-bold text-dark mb-0">{{ $member->name }}</h4>
                                @can('members.manage')
                                <button type="button" class="btn btn-sm btn-outline-primary fw-bold shadow-xs py-0 px-2 d-print-none" data-bs-toggle="modal" data-bs-target="#editMemberProfileModal" title="تعديل البيانات الأساسية والوظيفية للعضو من داخل البطاقة">
                                    <i class="fas fa-user-edit me-1"></i> تعديل البيانات
                                </button>
                                @endcan
                                @if($member->is_founder)
                                    <span class="badge bg-warning text-dark border border-warning-subtle px-2 py-1">
                                        <i class="fas fa-award me-1"></i> عضو مؤسس (1994)
                                    </span>
                                @endif
                                @if($member->is_seconded)
                                    <span class="badge bg-warning-subtle text-dark border border-warning px-2 py-1">
                                        <i class="fas fa-plane-departure me-1"></i> معار / منتدب خارجياً
                                    </span>
                                @else
                                    <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">
                                        <i class="fas fa-check-circle me-1"></i> على رأس العمل
                                    </span>
                                @endif
                            </div>
                            <div class="d-flex align-items-center gap-3 text-muted small mt-1 flex-wrap">
                                <span><i class="fas fa-id-badge text-primary me-1"></i> كود الموظف: <strong class="text-dark font-monospace">{{ $member->employee_id ?: '---' }}</strong></span>
                                <span><i class="fas fa-id-card text-secondary me-1"></i> الرقم القومي: <strong class="text-dark font-monospace">{{ $member->national_id }}</strong></span>
                                <span><i class="fas fa-briefcase text-secondary me-1"></i> الوظيفة: <strong class="text-dark">{{ $member->job_title ?: 'موظف' }}</strong></span>
                            </div>
                        </div>
                    </div>
                    <div class="text-md-end bg-white border rounded px-3 py-2 shadow-xs">
                        <span class="text-muted small d-block mb-1">الأجر الوظيفي الأساسي المعتمد:</span>
                        <strong class="fs-5 text-primary font-monospace">{{ number_format($member->activeSalaryAsOf(now()), 2) }} ج.م</strong>
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle ms-1" style="font-size: 0.75rem;">استقطاع {{ $member->deduction_percentage }}%</span>
                    </div>
                </div>

                <!-- شبكة بيانات العضو الخدمية والتأمينية بالتفصيل وبخط واضح متناسق -->
                <div class="row g-2">
                    <!-- 1. تاريخ الميلاد والسن -->
                    <div class="col-md-3 col-sm-6">
                        <div class="p-2 px-3 bg-white rounded border h-100">
                            <span class="text-muted d-block small mb-1"><i class="fas fa-birthday-cake text-danger me-1"></i> تاريخ الميلاد والسن:</span>
                            <strong class="text-dark font-monospace">{{ $member->birth_date ? \Carbon\Carbon::parse($member->birth_date)->format('Y/m/d') : '---' }}</strong>
                            <span class="badge bg-secondary-subtle text-dark border ms-1" style="font-size: 0.75rem;">{{ $member->age }} سنة</span>
                        </div>
                    </div>
                    <!-- 2. تاريخ التعيين بالهيئة -->
                    <div class="col-md-3 col-sm-6">
                        <div class="p-2 px-3 bg-white rounded border h-100">
                            <span class="text-muted d-block small mb-1"><i class="fas fa-briefcase text-secondary me-1"></i> تاريخ التعيين بالهيئة:</span>
                            <strong class="text-dark font-monospace">{{ $member->hiring_date ? \Carbon\Carbon::parse($member->hiring_date)->format('Y/m/d') : '---' }}</strong>
                        </div>
                    </div>
                    <!-- 3. تاريخ الاشتراك بالصندوق -->
                    <div class="col-md-3 col-sm-6">
                        <div class="p-2 px-3 bg-white rounded border h-100">
                            <span class="text-muted d-block small mb-1"><i class="fas fa-id-card-alt text-primary me-1"></i> تاريخ الاشتراك بالصندوق:</span>
                            <strong class="text-primary font-monospace">{{ $member->join_date ? \Carbon\Carbon::parse($member->join_date)->format('Y/m/d') : '---' }}</strong>
                        </div>
                    </div>
                    <!-- 4. تاريخ التقاعد والمدة المتبقية -->
                    <div class="col-md-3 col-sm-6">
                        <div class="p-2 px-3 bg-white rounded border h-100">
                            <span class="text-muted d-block small mb-1"><i class="fas fa-hourglass-half text-warning me-1"></i> تاريخ المعاش المقدر:</span>
                            <strong class="text-danger font-monospace">{{ $member->retirement_date ? \Carbon\Carbon::parse($member->retirement_date)->format('Y/m/d') : '---' }}</strong>
                            @if($member->remaining_years_to_retirement !== null)
                                <span class="badge {{ $member->remaining_years_to_retirement > 0 ? 'bg-danger-subtle text-danger border border-danger-subtle' : 'bg-success-subtle text-success border border-success-subtle' }} ms-1" style="font-size: 0.72rem;">
                                    {{ $member->remaining_years_to_retirement > 0 ? 'باقٍ: ' . $member->remaining_years_to_retirement . ' س' : 'مكتمل السن' }}
                                </span>
                            @endif
                        </div>
                    </div>

                    <!-- 5. التبعية الإدارية والجهة والقطاع -->
                    <div class="col-md-6">
                        <div class="p-2 px-3 bg-white rounded border h-100">
                            <span class="text-muted d-block small mb-1"><i class="fas fa-building text-info me-1"></i> الجهة والقطاع والإدارة:</span>
                            <span class="badge {{ ($member->entity && $member->entity->isExternal()) ? 'bg-warning text-dark' : 'bg-primary-subtle text-primary border border-primary-subtle' }} me-1">
                                {{ $member->entity ? $member->entity->name : ($member->organization ?: 'الهيئة العامة للطرق والكباري') }}
                                ({{ ($member->entity && $member->entity->isExternal()) ? 'جهة خارجية' : 'داخلية' }})
                            </span>
                            <strong class="text-dark">{{ $member->departmentModel ? $member->departmentModel->name : ($member->department ?: '---') }}</strong>
                        </div>
                    </div>

                    <!-- 6. الموقف والصفة التأمينية -->
                    <div class="col-md-6">
                        <div class="p-2 px-3 bg-white rounded border h-100">
                            <span class="text-muted d-block small mb-1"><i class="fas fa-shield-alt text-success me-1"></i> الموقف والصفة التأمينية:</span>
                            @if($member->is_seconded)
                                <span class="badge bg-warning text-dark me-1"><i class="fas fa-plane-departure me-1"></i> معار / منتدب</span>
                                <span class="text-muted small">يتحمل حصة العضو وحصة الهيئة بالكامل ({{ $member->deduction_percentage }}%) بموجب المادتين 7 و 8.</span>
                            @else
                                <span class="badge bg-success-subtle text-success border border-success-subtle me-1"><i class="fas fa-check-circle me-1"></i> منتظم بالهيئة</span>
                                <span class="text-muted small">يتم الاستقطاع الشهري بنسبة ({{ $member->deduction_percentage }}%) وتتحمل الهيئة حصة مساهمة الصندوق.</span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- بطاقات ملخص الأرصدة المالية الثلاثة (متناسقة وواضحة بدون تضخيم زائد) -->
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <x-stat-card
                        title="إجمالي الاشتراكات المسددة"
                        :value="number_format($totalPaidContributions ?? 0, 2) . ' ج.م'"
                        icon="fa-wallet"
                        color="success"
                        :subtitle="($totalUnpaidContributions ?? 0) > 0 ? 'الرصيد المسدد فعلياً (ومقيد غير مسدد: ' . number_format($totalUnpaidContributions, 2) . ' ج.م)' : 'الرصيد الفعلي التراكمي لاشتراكات العضو'"
                        class="border-start border-4 border-success h-100"
                    />
                </div>
                <div class="col-md-4">
                    <x-stat-card
                        title="الاشتراكات الثابتة المسددة"
                        :value="number_format($fixedContributions ?? 0, 2) . ' ج.م'"
                        icon="fa-lock"
                        color="primary"
                        subtitle="اشتراكات أساسية ومستقطعة عن الإجازات"
                        class="border-start border-4 border-primary h-100"
                    />
                </div>
                <div class="col-md-4">
                    <x-stat-card
                        title="الاشتراكات المتغيرة (الحوافز 5%)"
                        :value="number_format($variableContributions ?? 0, 2) . ' ج.م'"
                        icon="fa-percentage"
                        color="info"
                        subtitle="استقطاعات الحوافز والمكافآت والجهود"
                        class="border-start border-4 border-info h-100"
                    />
                </div>
            </div>

            <!-- تنبيه سداد رسوم الانضمام لأول مرة -->
            @if(!$isJoiningFeePaid)
            <div class="alert alert-warning border border-warning shadow-sm mb-4 d-print-none">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div>
                        <h6 class="fw-bold text-dark mb-1">
                            <i class="fas fa-exclamation-triangle text-warning me-2 fs-5"></i>
                            تنبيه لائحـي ومحاسبي: لم يتم تسجيل سداد رسوم الاشتراك لأول مرة (رسم الانضمام) لهذا العضو!
                        </h6>
                        <div class="text-muted small">
                            طبقاً للمادتين 6 و8 من لائحة الصندوق (قرار 548 لسنة 1994)، يستحق رسم انضمام بقيمة إجمالية
                            <strong class="text-danger font-monospace fs-6">{{ number_format($joiningFeeCalculation['total_fee'] ?? 0, 2) }} ج.م</strong>
                            (رسم ثابت: {{ number_format($joiningFeeCalculation['base_fee'] ?? 0, 2) }} ج.م + رسم سن: {{ number_format($joiningFeeCalculation['variable_fee'] ?? 0, 2) }} ج.م).
                            لا تكتمل شروط العضوية لائحياً إلا بتوريد الرسوم وإصدار سند القبض المحاسبي.
                        </div>
                    </div>
                    <div>
                        <button type="button" class="btn btn-success fw-bold px-4 shadow-sm" data-bs-toggle="modal" data-bs-target="#payJoiningFeeModal">
                            <i class="fas fa-file-invoice-dollar me-1"></i> تسجيل وإثبات سداد رسوم الانضمام
                        </button>
                    </div>
                </div>
            </div>
            @else
            <div class="alert alert-success border border-success-subtle bg-success-subtle bg-opacity-25 py-2 px-3 mb-4 d-print-none">
                <small class="fw-bold text-success">
                    <i class="fas fa-check-circle me-1"></i>
                    رسوم الانضمام والاشتراك لأول مرة:
                    {{ $member->is_founder ? 'معفى بصفته عضواً مؤسساً (1994)' : 'مسددة ومعتمدة بسند قبض وقيد محاسبي بالدفتر الأستاذ' }}
                </small>
            </div>
            @endif

            <!-- شريط التبويبات المنظم (عرض البيانات بناءً على طلب العرض) -->
            <div class="d-print-none mb-4">
                <div class="d-flex align-items-center justify-content-between mb-2 px-1">
                    <span class="fw-bold text-dark small">
                        <i class="fas fa-layer-group text-primary me-2"></i>
                        أقسام وملفات بيان العضو (اضغط على أي تبويب للتنقل المباشر):
                    </span>
                    <span class="badge bg-white text-secondary border shadow-xs small px-2 py-1">
                        <i class="fas fa-mouse-pointer text-primary me-1"></i> 7 تبويبات تفاعلية
                    </span>
                </div>
                <div class="statement-tabs-wrapper p-2 bg-light rounded-3 border shadow-sm">
                    <ul class="nav nav-pills custom-statement-nav gap-2 flex-wrap" id="statementTab" role="tablist">
                        <li class="nav-item flex-grow-1" role="presentation">
                            <button class="nav-link w-100 active fw-bold px-3 py-2 text-center" id="tab-summary-btn" data-bs-toggle="pill" data-bs-target="#tab-summary" type="button" role="tab" aria-controls="tab-summary" aria-selected="true">
                                <i class="fas fa-info-circle me-1"></i> الملخص والبيانات العامة
                            </button>
                        </li>
                        <li class="nav-item flex-grow-1" role="presentation">
                            <button class="nav-link w-100 fw-bold px-3 py-2 text-center" id="tab-matrix-btn" data-bs-toggle="pill" data-bs-target="#tab-matrix" type="button" role="tab" aria-controls="tab-matrix" aria-selected="false">
                                <i class="fas fa-calendar-check me-1 text-warning"></i> مصفوفة الـ 32 عاماً (1994 - {{ $currentYear }})
                                <span class="badge bg-success ms-1">{{ $totalPaidMonths ?? 0 }} ش</span>
                            </button>
                        </li>
                        <li class="nav-item flex-grow-1" role="presentation">
                            <button class="nav-link w-100 fw-bold px-3 py-2 text-center" id="tab-subscriptions-btn" data-bs-toggle="pill" data-bs-target="#tab-subscriptions" type="button" role="tab" aria-controls="tab-subscriptions" aria-selected="false">
                                <i class="fas fa-list-ol me-1"></i> سجل الاشتراكات التفصيلي
                                <span class="badge bg-secondary ms-1">{{ $memberSubscriptions->total() }}</span>
                            </button>
                        </li>
                        <li class="nav-item flex-grow-1" role="presentation">
                            <button class="nav-link w-100 fw-bold px-3 py-2 text-center" id="tab-career-btn" data-bs-toggle="pill" data-bs-target="#tab-career" type="button" role="tab" aria-controls="tab-career" aria-selected="false">
                                <i class="fas fa-briefcase me-1 text-primary"></i> الحركات والندب والإعارة
                                <span class="badge bg-primary ms-1">{{ count($careerMovements ?? []) }}</span>
                            </button>
                        </li>
                        <li class="nav-item flex-grow-1" role="presentation">
                            <button class="nav-link w-100 fw-bold px-3 py-2 text-center" id="tab-leaves-btn" data-bs-toggle="pill" data-bs-target="#tab-leaves" type="button" role="tab" aria-controls="tab-leaves" aria-selected="false">
                                <i class="fas fa-calendar-minus me-1 text-danger"></i> الإجازات بدون مرتب (م 7 و 8)
                                <span class="badge bg-danger ms-1">{{ count($unpaidLeaves ?? []) }}</span>
                            </button>
                        </li>
                        <li class="nav-item flex-grow-1" role="presentation">
                            <button class="nav-link w-100 fw-bold px-3 py-2 text-center" id="tab-loans-btn" data-bs-toggle="pill" data-bs-target="#tab-loans" type="button" role="tab" aria-controls="tab-loans" aria-selected="false">
                                <i class="fas fa-hand-holding-usd me-1 text-success"></i> القروض والسلفيات
                                <span class="badge bg-warning text-dark ms-1">{{ count($memberLoans ?? []) }}</span>
                            </button>
                        </li>
                        <li class="nav-item flex-grow-1" role="presentation">
                            <button class="nav-link w-100 fw-bold px-3 py-2 text-center" id="tab-salaries-btn" data-bs-toggle="pill" data-bs-target="#tab-salaries" type="button" role="tab" aria-controls="tab-salaries" aria-selected="false">
                                <i class="fas fa-chart-line me-1 text-info"></i> تدرج الأجر الوظيفي
                                <span class="badge bg-info text-dark ms-1">{{ count($salaries ?? []) }}</span>
                            </button>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- محتوى التبويبات -->
            <div class="tab-content" id="statementTabContent">
                @include('members.statement_tabs.summary')
                @include('members.statement_tabs.matrix')
                @include('members.statement_tabs.subscriptions')
                @include('members.statement_tabs.career')
                @include('members.statement_tabs.leaves')
                @include('members.statement_tabs.loans')
                @include('members.statement_tabs.salaries')
            </div>
        </div>
    </div>
</div>

@include('members.statement_tabs.modals')

@include('members.statement_tabs.scripts')

@include('members.statement_tabs.styles')

<!-- نافذة المعاينة التفاعلية لتقارير العضو (A4) دون فرض الطباعة الفورية -->
<div class="modal fade" id="memberReportPreviewModal" tabindex="-1" aria-labelledby="memberReportPreviewModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered" style="max-width: 94vw;">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-dark text-white py-2 px-3 d-flex justify-content-between align-items-center">
                <h6 class="modal-title fw-bold mb-0 d-flex align-items-center gap-2" id="memberReportPreviewModalLabel">
                    <i class="fas fa-file-alt text-warning"></i>
                    <span id="memberReportModalTitle">معاينة التقرير</span>
                </h6>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-sm btn-success fw-bold px-3" id="memberReportModalPrintBtn">
                        <i class="fas fa-print me-1"></i> طباعة المستند (A4)
                    </button>
                    <a href="#" target="_blank" rel="noopener" class="btn btn-sm btn-outline-light fw-bold" id="memberReportModalExternalBtn">
                        <i class="fas fa-external-link-alt me-1"></i> فتح في تبويب مستقل
                    </a>
                    <button type="button" class="btn-close btn-close-white ms-2" data-bs-dismiss="modal" aria-label="إغلاق"></button>
                </div>
            </div>
            <div class="modal-body p-0 position-relative bg-light" style="height: 82vh;">
                <div id="memberReportModalSpinner" class="position-absolute top-50 start-50 translate-middle text-center">
                    <div class="spinner-border text-primary" role="status"></div>
                    <div class="small fw-bold text-muted mt-2">جاري تجهيز معاينة التقرير...</div>
                </div>
                <iframe id="memberReportPreviewIframe" src="about:blank" title="معاينة تقرير العضو"
                        style="width: 100%; height: 100%; border: 0; background: #fff;"></iframe>
            </div>
        </div>
    </div>
</div>

<script>
window.closeMemberReportModal = function () {
    const modalEl = document.getElementById('memberReportPreviewModal');
    if (modalEl && window.bootstrap) {
        const instance = bootstrap.Modal.getInstance(modalEl);
        if (instance) {
            instance.hide();
        }
    }
};

document.addEventListener('DOMContentLoaded', function () {
    const modalEl = document.getElementById('memberReportPreviewModal');
    const iframe = document.getElementById('memberReportPreviewIframe');
    const titleEl = document.getElementById('memberReportModalTitle');
    const externalBtn = document.getElementById('memberReportModalExternalBtn');
    const printBtn = document.getElementById('memberReportModalPrintBtn');
    const spinner = document.getElementById('memberReportModalSpinner');

    if (!modalEl || !iframe) return;

    iframe.addEventListener('load', function () {
        if (spinner && iframe.src !== 'about:blank') {
            spinner.classList.add('d-none');
        }
    });

    modalEl.addEventListener('hidden.bs.modal', function () {
        iframe.src = 'about:blank';
        if (spinner) spinner.classList.remove('d-none');
    });

    printBtn?.addEventListener('click', function () {
        try {
            if (iframe.contentWindow) {
                iframe.contentWindow.focus();
                iframe.contentWindow.print();
            }
        } catch (e) {
            window.open(externalBtn?.href || iframe.src, '_blank');
        }
    });

    document.querySelectorAll('.js-member-report-preview').forEach(function (link) {
        link.addEventListener('click', function (e) {
            if (e.ctrlKey || e.metaKey || e.shiftKey || e.button !== 0 || !window.bootstrap) {
                return;
            }
            e.preventDefault();
            const url = link.getAttribute('href');
            const title = link.dataset.reportTitle || 'معاينة التقرير';
            if (titleEl) titleEl.textContent = title;
            if (externalBtn) externalBtn.setAttribute('href', url);
            if (spinner) spinner.classList.remove('d-none');
            iframe.src = url;
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        });
    });
});
</script>

@can('members.manage')
<!-- نافذة تعديل بيانات العضو مباشرة من داخل بطاقة العضو -->
<div class="modal fade" id="editMemberProfileModal" tabindex="-1" aria-labelledby="editMemberProfileModalLabel" aria-hidden="true" dir="rtl">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4 text-start" dir="rtl">
            <div class="modal-header bg-primary text-white py-3">
                <h5 class="modal-title fw-bold" id="editMemberProfileModalLabel">
                    <i class="fas fa-user-edit me-2"></i> تعديل البيانات الأساسية والوظيفية للعضو: {{ $member->name }}
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="إغلاق"></button>
            </div>
            <form action="{{ route('members.update', $member->id) }}" method="POST" id="cardEditMemberForm">
                @csrf
                @method('PUT')
                <input type="hidden" name="redirect_to" value="{{ route('members.statement', array_filter(['id' => $member->id, 'year' => $selectedYear ?? null])) }}">

                <div class="modal-body p-4 bg-light text-end">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label fw-bold small">اسم العضو الرباعي <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" value="{{ old('name', $member->name) }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold small">الرقم القومي (14 رقم) <span class="text-danger">*</span></label>
                            <input type="text" name="national_id" class="form-control font-monospace" value="{{ old('national_id', $member->national_id) }}" required maxlength="14" minlength="14">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold small">رقم الموظف بالجهة</label>
                            <input type="text" name="employee_id" class="form-control font-monospace" value="{{ old('employee_id', $member->employee_id) }}">
                        </div>

                        <div class="col-md-3">
                            <label class="form-label fw-bold small">جهة العمل المعتمدة</label>
                            <select name="entity_id" id="card_edit_entity_id" class="form-select" onchange="filterCardEditDepartments(this.value)">
                                <option value="">-- اختر الجهة --</option>
                                @foreach($entities as $ent)
                                    <option value="{{ $ent->id }}" data-type="{{ $ent->type }}" {{ (string) old('entity_id', $member->entity_id) === (string) $ent->id ? 'selected' : '' }}>
                                        {{ $ent->name }} ({{ $ent->type === 'external' ? 'جهة خارجية' : 'داخلية' }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold small">القطاع / الإدارة</label>
                            <select name="department_id" id="card_edit_department_id" class="form-select">
                                <option value="">-- اختر الإدارة --</option>
                                @foreach($departments as $dept)
                                    <option value="{{ $dept->id }}" data-entity="{{ $dept->entity_id }}" {{ (string) old('department_id', $member->department_id) === (string) $dept->id ? 'selected' : '' }}>
                                        {{ $dept->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold small">القسم الفرعي</label>
                            <select name="section_id" class="form-select">
                                <option value="">-- اختر القسم (اختياري) --</option>
                                @foreach($sections ?? [] as $sec)
                                    <option value="{{ $sec->id }}" {{ (string) old('section_id', $member->section_id) === (string) $sec->id ? 'selected' : '' }}>
                                        {{ $sec->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold small">الوظيفة / المسمى الوظيفي</label>
                            <select name="job_title_id" class="form-select">
                                <option value="">-- اختر المسمى الوظيفي --</option>
                                @foreach($jobTitles ?? [] as $jt)
                                    <option value="{{ $jt->id }}" {{ (string) old('job_title_id', $member->job_title_id) === (string) $jt->id ? 'selected' : '' }}>
                                        {{ $jt->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-bold small">تاريخ التعيين بالجهة <span class="text-danger">*</span></label>
                            <input type="date" name="hiring_date" class="form-control" value="{{ old('hiring_date', $member->hiring_date ? \Carbon\Carbon::parse($member->hiring_date)->format('Y-m-d') : '') }}" max="{{ date('Y-m-d') }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold small text-success">تاريخ الاشتراك بالصندوق <span class="text-danger">*</span></label>
                            <input type="date" name="join_date" class="form-control border-success" value="{{ old('join_date', $member->join_date ? \Carbon\Carbon::parse($member->join_date)->format('Y-m-d') : '') }}" required>
                        </div>
                        <div class="col-md-4 d-flex align-items-end pb-1">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_seconded" id="card_edit_is_seconded" value="1" {{ old('is_seconded', $member->is_seconded) ? 'checked' : '' }} onchange="document.getElementById('card_edit_secondment_box').style.display = this.checked ? '' : 'none';">
                                <label class="form-check-label fw-bold text-dark" for="card_edit_is_seconded">العضو منتدب / إعارة خارجية</label>
                            </div>
                        </div>

                        <div class="col-12" id="card_edit_secondment_box" style="{{ old('is_seconded', $member->is_seconded) ? '' : 'display: none;' }}">
                            <div class="p-3 bg-warning bg-opacity-10 border border-warning rounded row g-2">
                                <div class="col-md-4">
                                    <label class="form-label small fw-bold">نوع الحركة الوظيفية</label>
                                    <select name="secondment_type" class="form-select form-select-sm">
                                        <option value="secondment">إعارة لجهة خارجية</option>
                                        <option value="deputation">ندب لجهة خارجية</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-bold">تاريخ سريان الندب / الإعارة</label>
                                    <input type="date" name="secondment_start_date" class="form-control form-control-sm" value="{{ old('secondment_start_date', now()->format('Y-m-d')) }}">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-bold">مستند / رقم قرار الندب</label>
                                    <input type="text" name="secondment_notes" class="form-control form-control-sm" placeholder="قرار رقم ..." value="{{ old('secondment_notes') }}">
                                </div>
                            </div>
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-bold small">ملاحظات إدارية</label>
                            <textarea name="notes" class="form-control" rows="2">{{ old('notes', $member->notes) }}</textarea>
                        </div>
                    </div>
                </div>

                <div class="modal-footer bg-white d-flex justify-content-between">
                    <a href="{{ route('members.edit', ['member' => $member->id, 'redirect_to' => route('members.statement', $member->id)]) }}" class="btn btn-outline-secondary btn-sm fw-bold">
                        <i class="fas fa-external-link-alt me-1"></i> فتح نموذج التعديل الكامل
                    </a>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-secondary fw-bold px-3" data-bs-dismiss="modal">إلغاء</button>
                        <button type="submit" class="btn btn-primary fw-bold px-4 shadow-sm">
                            <i class="fas fa-save me-1"></i> حفظ تعديلات العضو
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function filterCardEditDepartments(entityId) {
    const deptSelect = document.getElementById('card_edit_department_id');
    if (!deptSelect) return;

    let selectedStillVisible = false;
    deptSelect.querySelectorAll('option').forEach(opt => {
        if (!opt.value) return;
        const optEnt = opt.getAttribute('data-entity');
        const visible = !entityId || optEnt === String(entityId);
        opt.style.display = visible ? '' : 'none';
        opt.disabled = !visible;
        if (visible && opt.selected) {
            selectedStillVisible = true;
        }
    });

    if (!selectedStillVisible) {
        deptSelect.value = '';
    }
}

document.addEventListener('DOMContentLoaded', function () {
    const entitySel = document.getElementById('card_edit_entity_id');
    if (entitySel && entitySel.value) {
        filterCardEditDepartments(entitySel.value);
    }
});
</script>
@endcan

@endsection
