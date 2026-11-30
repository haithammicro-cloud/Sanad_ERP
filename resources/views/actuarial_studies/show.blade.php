@extends('layouts.app')

@section('content')

<style>
    /* أنماط وضع العرض المحمي ووضع التعديل النشط لملف الدراسة الاكتوارية */
    .study-locked-mode input:not([type="hidden"]),
    .study-locked-mode select,
    .study-locked-mode textarea {
        background-color: #f8fafc !important;
        color: #1e293b !important;
        border-color: #cbd5e1 !important;
        cursor: not-allowed !important;
        box-shadow: none !important;
        user-select: none;
    }
    .study-locked-mode .form-check-input {
        cursor: not-allowed !important;
        pointer-events: none !important;
        opacity: 0.6 !important;
    }
    .study-locked-mode .sanad-switch-wrapper {
        cursor: not-allowed !important;
        opacity: 0.8 !important;
    }
    .study-active-mode .sanad-switch-wrapper {
        cursor: pointer !important;
    }
    /* أنماط السويتشات المخصصة فائقة الوضوح والتباين */
    .sanad-switch-wrapper {
        border-color: #cbd5e1 !important;
        background-color: #ffffff !important;
        transition: border-color 0.2s ease, box-shadow 0.2s ease, background-color 0.2s ease;
    }
    .sanad-switch-wrapper.is-checked {
        border-color: #198754 !important;
        background-color: #f0fdf4 !important;
    }
    .sanad-switch-wrapper:not(.is-checked) {
        border-color: #e2e8f0 !important;
        background-color: #f8fafc !important;
    }
    .study-active-mode .sanad-switch-wrapper:hover {
        box-shadow: 0 4px 12px rgba(0,0,0,0.06);
    }
    .form-switch .form-check-input.sanad-switch {
        width: 3.4rem !important;
        height: 1.8rem !important;
        margin-left: 0.5rem !important;
        margin-right: 0 !important;
        cursor: pointer;
        background-color: #cbd5e1;
        border-color: #94a3b8;
        background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='-4 -4 8 8'%3e%3ccircle r='3' fill='%2364748b'/%3e%3c/svg%3e");
        transition: background-color 0.2s ease, border-color 0.2s ease, background-position 0.2s ease;
    }
    .form-switch .form-check-input.sanad-switch:checked {
        background-color: #198754 !important;
        border-color: #198754 !important;
        background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='-4 -4 8 8'%3e%3ccircle r='3' fill='%23ffffff'/%3e%3c/svg%3e") !important;
    }
    .switch-status-badge {
        font-size: 0.85rem !important;
        min-width: 125px;
        text-align: center;
        letter-spacing: 0.2px;
        transition: all 0.2s ease-in-out;
    }
    .study-locked-mode #btnStudySubmit {
        display: none !important;
    }
    .study-locked-notice {
        display: none;
    }
    .study-locked-mode .study-locked-notice {
        display: flex !important;
    }
    .study-active-mode input:not([type="hidden"]),
    .study-active-mode select,
    .study-active-mode textarea {
        background-color: #ffffff !important;
        cursor: text !important;
        transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
    }
    .study-active-mode input:not([type="hidden"]):focus,
    .study-active-mode select:focus,
    .study-active-mode textarea:focus {
        border-color: #0d6efd !important;
        box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.15) !important;
    }
    .study-active-mode .form-check-input {
        cursor: pointer !important;
        pointer-events: auto !important;
        opacity: 1 !important;
    }
    @keyframes pulse-save-btn {
        0% { transform: scale(1); box-shadow: 0 0 0 0 rgba(13, 110, 253, 0.7); }
        50% { transform: scale(1.02); box-shadow: 0 0 0 8px rgba(13, 110, 253, 0); }
        100% { transform: scale(1); box-shadow: 0 0 0 0 rgba(13, 110, 253, 0); }
    }
    .btn-needs-save {
        animation: pulse-save-btn 1.4s infinite !important;
    }
</style>

<div class="container-fluid px-3 px-md-4 py-3" dir="rtl">

    <!-- شريط الرأس والتنقل السريع بين الدراسات -->
    <div class="card border-0 shadow-sm rounded-4 mb-4 bg-white p-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div class="d-flex align-items-center gap-3">
                <a href="{{ route('settings.index', ['tab' => 'actuarial-studies']) }}" class="btn btn-outline-secondary rounded-circle p-2 d-flex align-items-center justify-content-center" style="width: 42px; height: 42px;" title="الرجوع لقائمة الدراسات واللائحة">
                    <i class="fas fa-arrow-right"></i>
                </a>
                <div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-primary rounded-pill px-3 py-1 fs-6">الدراسة رقم {{ $study->study_number }}</span>
                        @if($study->status === 'draft')
                            <span class="badge bg-warning text-dark rounded-pill px-3 py-1"><i class="fas fa-file-alt me-1"></i> مسودة (Draft)</span>
                        @elseif($study->status === 'reviewed')
                            <span class="badge bg-info text-dark rounded-pill px-3 py-1"><i class="fas fa-glasses me-1"></i> قيد المراجعة</span>
                        @elseif(!$study->effective_to && $study->is_active)
                            <span class="badge bg-success rounded-pill px-3 py-1">● اللائحة الحالية المعتمدة</span>
                        @else
                            <span class="badge bg-secondary rounded-pill px-2 py-1">سارية تاريخياً (معتمدة)</span>
                        @endif
                        <h4 class="fw-bolder mb-0 text-dark">{{ $study->study_name }}</h4>
                    </div>
                    <div class="small text-muted d-flex flex-wrap gap-3 mt-1">
                        <span>فترة السريان: من <strong>{{ $study->effective_from->format('Y/m/d') }}</strong> {{ $study->effective_to ? 'إلى ' . $study->effective_to->format('Y/m/d') : 'وحتى تاريخه (مفتوحة)' }}</span>
                        @if($study->creator)
                            <span><i class="fas fa-user-edit me-1"></i> المنشئ: <strong>{{ $study->creator->name }}</strong></span>
                        @endif
                        @if($study->approver)
                            <span><i class="fas fa-user-check text-success me-1"></i> المعتمد: <strong>{{ $study->approver->name }}</strong> ({{ optional($study->approved_at)->format('Y/m/d H:i') }})</span>
                        @endif
                    </div>
                </div>
            </div>

            <!-- التنقل السريع بين الدراسات الـ 14 وزر الحفظ وأدوات القفل -->
            <div class="d-flex flex-wrap align-items-center gap-2">
                <!-- مؤشر حالة وضع العرض / التعديل -->
                <div id="studyModeStatusPill" class="d-flex align-items-center gap-2 px-3 py-2 rounded-pill border bg-light shadow-xs">
                    <i class="fas fa-lock text-secondary" id="studyModeStatusIcon"></i>
                    <span class="small fw-bold text-secondary" id="studyModeStatusText">وضع العرض (محمي)</span>
                </div>

                @php
                    $canManageStudies = auth()->user()?->can('settings.studies.manage') || (bool) auth()->user()?->hasRole('super_admin');
                @endphp

                @if($canManageStudies)
                    <!-- زر إلغاء القفل والتعديل -->
                    <button type="button" id="btnStudyLockToggle" class="btn btn-warning px-3 fw-bold rounded-pill shadow-sm d-flex align-items-center gap-2" onclick="toggleStudyEditMode()">
                        <i class="fas fa-edit" id="btnStudyLockIcon"></i>
                        <span id="btnStudyLockText">إلغاء القفل (تعديل الدراسة)</span>
                    </button>
                @endif

                <div class="dropdown">
                    <button class="btn btn-outline-dark dropdown-toggle rounded-pill px-3 fw-bold" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="fas fa-list-ol me-1"></i> الانتقال لدراسة أخرى ({{ $allStudies->count() }})
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow border-0 rounded-3" style="max-height: 350px; overflow-y: auto;">
                        @foreach($allStudies as $s)
                            <li>
                                <a class="dropdown-item d-flex justify-content-between align-items-center py-2 {{ $s->id == $study->id ? 'active bg-primary' : '' }}" href="{{ route('actuarial_studies.show', $s->id) }}">
                                    <span>#{{ $s->study_number }}: {{ $s->study_name }}</span>
                                    <small class="ms-2 opacity-75">({{ $s->effective_from->format('Y') }})</small>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>

                @if($study->status === 'draft' || $study->status === 'reviewed')
                    <form action="{{ route('actuarial_studies.approve', $study->id) }}" method="POST" class="d-inline" onsubmit="return confirm('هل أنت متأكد من اعتماد ونشر هذه الدراسة الاكتوارية وتفعيلها؟');">
                        @csrf
                        <button type="submit" class="btn btn-success px-4 fw-bold rounded-pill shadow-sm">
                            <i class="fas fa-check-circle me-1"></i> اعتماد ونشر الدراسة
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </div>

    <!-- شريط تنبيه وتذكير عند تفعيل وضع التعديل -->
    <div id="studyEditActiveBanner" class="alert alert-warning border border-2 border-warning shadow-sm py-2 px-3 mb-4 rounded-3 d-none align-items-center justify-content-between">
        <div class="d-flex align-items-center gap-2">
            <span class="badge bg-danger rounded-pill px-2 py-1"><i class="fas fa-exclamation-triangle me-1"></i> وضع التعديل نشط</span>
            <span class="fw-bold text-dark small">
                كافة خلايا وبنود الدراسة رقم ({{ $study->study_number }}) - {{ $study->study_name }} مفعلة ومتاحة للتعديل الآن. بعد الانتهاء، اضغط على زر "حفظ كافة تنظيمات اللائحة" بالأسفل لاعتماد التعديلات.
            </span>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-sm btn-outline-danger fw-bold rounded-pill px-3" onclick="toggleStudyEditMode(false)">
                <i class="fas fa-lock me-1"></i> إلغاء وإعادة القفل (وضع العرض)
            </button>
        </div>
    </div>

    @if(!$study->effective_to && $study->is_active)
        <div class="alert alert-success border-0 shadow-sm d-flex align-items-center gap-3 mb-4 rounded-4 p-3 bg-success bg-opacity-10 border-start border-4 border-success">
            <div class="fs-3 text-success">🏛️</div>
            <div>
                <strong class="text-success d-block fs-6">اللائحة والدراسة الاكتوارية السارية حالياً (المصدر الموحد للحقيقة)</strong>
                <span class="text-dark small">
                    أي تعديل على بنود ومعاملات هذه الدراسة يتم مزامنته تلقائياً وفورياً مع القواعد اللائحية النشطة وجداول المزايا، ويسري على كافة المطالبات والمزايا المستحقة حالياً.
                </span>
            </div>
        </div>
    @else
        <div class="alert alert-primary border-0 shadow-sm d-flex align-items-center gap-3 mb-4 rounded-4 p-3 bg-primary bg-opacity-10 border-start border-4 border-primary">
            <div class="fs-3 text-primary">📜</div>
            <div>
                <strong class="text-primary d-block fs-6">دراسة اكتوارية تاريخية سابقة (#{{ $study->study_number }})</strong>
                <span class="text-dark small">
                    التعديل على هذه الدراسة متاح بالكامل ويُطبق بأثر رجعي على استحقاقات الأعضاء الذين انتهت خدمتهم خلال فترة سريانها (من {{ $study->effective_from->format('Y/m/d') }} {{ $study->effective_to ? 'إلى ' . $study->effective_to->format('Y/m/d') : '' }}). التعديل لا يمس اللائحة السارية حالياً لضمان سلامة التدقيق الجنائي المحاسبي.
                </span>
            </div>
        </div>
    @endif

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show rounded-4 shadow-sm border-0 d-flex align-items-center gap-2 mb-4" role="alert">
            <i class="fas fa-check-circle fs-5"></i>
            <div>{{ session('success') }}</div>
            <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- بطاقة التبويبات الشاملة للملف التنظيمي -->
    <div class="card border-0 shadow-sm rounded-4 bg-white overflow-hidden mb-4">
        <div class="card-header bg-white border-bottom p-0">
            <ul class="nav nav-tabs nav-fill card-header-tabs m-0 border-0 fs-6 fw-bold" id="dossierTabs" role="tablist">
                <li class="nav-item">
                    <button class="nav-link active py-3 border-0 text-dark" id="tab-id-btn" data-bs-toggle="tab" data-bs-target="#tab-id" type="button">
                        <i class="fas fa-certificate text-primary me-2"></i> 1. الهوية والسريان
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link py-3 border-0 text-dark" id="tab-salary-btn" data-bs-toggle="tab" data-bs-target="#tab-salary" type="button">
                        <i class="fas fa-money-bill-wave text-success me-2"></i> 2. الأجر المعتمد والتصعيد
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link py-3 border-0 text-dark" id="tab-benefits-btn" data-bs-toggle="tab" data-bs-target="#tab-benefits" type="button">
                        <i class="fas fa-shield-alt text-info me-2"></i> 3. المزايا التأمينية والخروج
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link py-3 border-0 text-dark" id="tab-loans-btn" data-bs-toggle="tab" data-bs-target="#tab-loans" type="button">
                        <i class="fas fa-hand-holding-usd text-warning me-2"></i> 4. نظام القروض والتسوية
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link py-3 border-0 text-dark" id="tab-secondment-btn" data-bs-toggle="tab" data-bs-target="#tab-secondment" type="button">
                        <i class="fas fa-plane-departure text-danger me-2"></i> 5. الإعارات والإجازات
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link py-3 border-0 text-dark" id="tab-governance-btn" data-bs-toggle="tab" data-bs-target="#tab-governance" type="button">
                        <i class="fas fa-balance-scale text-secondary me-2"></i> 6. الحوكمة والضوابط
                    </button>
                </li>
            </ul>
        </div>

        <form id="studyForm" action="{{ route('actuarial_studies.update', $study->id) }}" method="POST" class="study-locked-mode">
            @csrf
            @method('PUT')
            <input type="hidden" name="status" value="{{ $study->status }}">

            <div class="card-body p-4 bg-light">
                <div class="tab-content" id="dossierTabsContent">

                    <!-- ============================================== -->
                    <!-- 1. الهوية والسريان -->
                    <!-- ============================================== -->
                    <div class="tab-pane fade show active" id="tab-id">
                        <div class="bg-white p-4 rounded-4 border shadow-sm">
                            <h5 class="fw-bold text-dark border-bottom pb-2 mb-3">
                                <i class="fas fa-id-card text-primary me-2"></i> بيانات تسجيل اللائحة وفترة السريان
                            </h5>
                            <div class="row g-3">
                                <div class="col-md-3">
                                    <label class="form-label fw-bold">رقم الدراسة / اللائحة</label>
                                    <input type="text" class="form-control bg-light fw-bold" value="{{ $study->study_number }}" readonly>
                                    <div class="form-text small">رقم الترتيب التاريخي المعتمد.</div>
                                </div>
                                <div class="col-md-9">
                                    <label class="form-label fw-bold">مسمى اللائحة والدراسة الاكتوارية <span class="text-danger">*</span></label>
                                    <input type="text" name="study_name" class="form-control fw-bold" value="{{ $study->study_name }}" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">تاريخ بدء سريان أحكام اللائحة <span class="text-danger">*</span></label>
                                    <input type="date" name="effective_from" class="form-control" value="{{ optional($study->effective_from)->format('Y-m-d') }}" required>
                                    <div class="form-text small">تطبق تلقائياً على كل عضو ينتهي اشتراكه بدءاً من هذا التاريخ.</div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">تاريخ نهاية السريان</label>
                                    <input type="date" name="effective_to" class="form-control" value="{{ optional($study->effective_to)->format('Y-m-d') }}">
                                    <div class="form-text small">اتركه فارغاً إذا كانت اللائحة هي السارية حالياً دون أجل مسمى.</div>
                                </div>
                                <div class="col-12">
                                    <label class="form-label fw-bold">سند الاعتماد وملاحظات اللائحة التنفيذية</label>
                                    <textarea name="notes" class="form-control" rows="3">{{ $study->notes }}</textarea>
                                    <div class="form-text small">بيان أرقام قرارات مجلس الإدارة واعتماد الهيئة العامة للرقابة المالية والنشر بجريدة الوقائع المصرية.</div>
                                </div>
                                <div class="col-12 mt-3">
                                    <div class="d-flex align-items-center justify-content-between p-3 rounded-4 bg-white border border-2 sanad-switch-wrapper {{ $study->is_active ? 'is-checked' : '' }} shadow-xs" onclick="toggleSwitchViaWrapper(event, 'isActiveCheck')">
                                        <div class="d-flex align-items-center gap-3">
                                            <div class="form-check form-switch m-0 p-0 d-flex align-items-center">
                                                <input type="hidden" name="is_active" value="0">
                                                <input class="form-check-input sanad-switch" type="checkbox" name="is_active" id="isActiveCheck" value="1" {{ $study->is_active ? 'checked' : '' }}>
                                            </div>
                                            <div>
                                                <label class="form-check-label fw-bold text-dark mb-0 fs-6" for="isActiveCheck" style="cursor: pointer;">
                                                    <i class="fas fa-power-off text-success me-1"></i> تفعيل الدراسة للاستخدام في محرك الحسابات الآلية
                                                </label>
                                                <small class="text-muted d-block mt-1">عند تفعيل هذا الخيار، تعتمد هذه الدراسة كمصدر وحيد لحساب المزايا والاشتراكات والقروض في كامل النظام.</small>
                                            </div>
                                        </div>
                                        <span class="badge {{ $study->is_active ? 'bg-success text-white' : 'bg-secondary text-white' }} px-3 py-2 rounded-pill fw-bold switch-status-badge shadow-xs" data-for="isActiveCheck">
                                            <i class="fas {{ $study->is_active ? 'fa-check-circle' : 'fa-times-circle' }} me-1"></i>
                                            <span class="status-label">{{ $study->is_active ? 'مفعلة حالياً ومطبقة' : 'معطلة (غير مفعلة)' }}</span>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ============================================== -->
                    <!-- 2. الأجر المعتمد وقواعد تصعيده (مادة 3/و) -->
                    <!-- ============================================== -->
                    <div class="tab-pane fade" id="tab-salary">
                        <div class="bg-white p-4 rounded-4 border shadow-sm">
                            <h5 class="fw-bold text-dark border-bottom pb-2 mb-3">
                                <i class="fas fa-coins text-success me-2"></i> تنظيمات أجر الاشتراك المعتمد والتصعيد السنوي (مادة 3 بند و)
                            </h5>

                            <div class="alert alert-info border-0 rounded-3 mb-4">
                                <i class="fas fa-info-circle me-1"></i>
                                <strong>نص اللائحة:</strong> أجر الاشتراك هو الأجر الوظيفي وفقاً للقواعد السارية بالجهة في 1/7/2023 بالإضافة إلى 3% سنوياً ابتداءً من 1/1/2025 ولا يعتد بأية إضافات أخرى أياً كان سند إقرارها إلا بعد إعداد دراسة اكتوارية واعتمادها من الهيئة.
                            </div>

                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label fw-bold">نوع الأجر المحسوب عليه الميزة <span class="text-danger">*</span></label>
                                    <select name="salary_type" class="form-select fw-bold" required>
                                        <option value="functional" {{ $study->salary_type == 'functional' ? 'selected' : '' }}>أجر وظيفي (قانون الخدمة المدنية)</option>
                                        <option value="basic" {{ $study->salary_type == 'basic' ? 'selected' : '' }}>مرتب أساسي (النظام القديم)</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-bold">تاريخ أجر الاشتراك المعتمد</label>
                                    <input type="date" name="reference_salary_date" class="form-control" value="{{ optional($study->reference_salary_date)->format('Y-m-d') }}">
                                    <div class="form-text small">مثال: 2023/07/01 أو 2015/06/30</div>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-bold">وصف الأجر وحالة ضم العلاوات</label>
                                    <input type="text" name="salary_description" class="form-control" value="{{ $study->salary_description }}">
                                    <div class="form-text small">وصف مرجعية الأجر المسجل بسجل الرواتب</div>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-bold">معدل الزيادة والتصعيد السنوي للأجر (%)</label>
                                    <div class="input-group">
                                        <input type="number" step="0.01" name="annual_escalation_rate" class="form-control fw-bold text-danger" value="{{ $study->annual_escalation_rate }}">
                                        <span class="input-group-text">% سنوياً</span>
                                    </div>
                                    <div class="form-text small">مادة (3/و): إضافة 3% سنوياً للأجر الوظيفي.</div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">تاريخ بدء سريان الزيادة السنوية</label>
                                    <input type="date" name="escalation_start_date" class="form-control fw-bold text-danger" value="{{ optional($study->escalation_start_date)->format('Y-m-d') }}">
                                    <div class="form-text small">مادة (3/و): ابتداءً من 2025/01/01.</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ============================================== -->
                    <!-- 3. المزايا التأمينية والخروج (مادة 8 و 9 و 11 و 12) -->
                    <!-- ============================================== -->
                    <div class="tab-pane fade" id="tab-benefits">
                        <div class="bg-white p-4 rounded-4 border shadow-sm">
                            <h5 class="fw-bold text-dark border-bottom pb-2 mb-3">
                                <i class="fas fa-umbrella text-info me-2"></i> معاملات الصرف وحالات انتهاء الخدمة (المواد 8، 9، 11، 12 مكرر)
                            </h5>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">معامل سنة الاشتراك الفعلي بالصندوق <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <input type="number" step="0.01" name="actual_service_factor" class="form-control fw-bold text-primary fs-5" value="{{ $study->actual_service_factor }}" required>
                                        <span class="input-group-text">شهر / سنة</span>
                                    </div>
                                    <div class="form-text small">مادة (8): أجر شهر ونصف (1.5) من أجر الاشتراك عن كل سنة اشتراك فعلي.</div>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-bold">معامل سنة الخدمة السابقة للمؤسسين (1974 - 1994) <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <input type="number" step="0.01" name="credited_service_factor" class="form-control fw-bold text-secondary fs-5" value="{{ $study->credited_service_factor }}" required>
                                        <span class="input-group-text">شهر / سنة</span>
                                    </div>
                                    <div class="form-text small">مادة (8): 0.2 شهر من أجر الاشتراك عن كل سنة خدمة سابقة للمؤسسين فقط.</div>
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label fw-bold">الحد الأدنى للوفاة والعجز الكلي المستديم</label>
                                    <div class="input-group">
                                        <input type="number" name="min_death_disability_months" class="form-control fw-bold text-danger" value="{{ $study->min_death_disability_months ?? 10 }}">
                                        <span class="input-group-text">أشهر من الأجر</span>
                                    </div>
                                    <div class="form-text small">مادة (8 بند 2): الحد الأدنى بواقع 10 أشهر من أجر الاشتراك الأخير.</div>
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label fw-bold">قاعدة رد الاشتراكات للاستقالة / الفصل <span class="text-danger">*</span></label>
                                    <select name="resignation_refund_type" class="form-select fw-bold" required>
                                        <option value="contributions_percentage" {{ $study->resignation_refund_type == 'contributions_percentage' ? 'selected' : '' }}>نسبة من إجمالي الاشتراكات المسددة</option>
                                        <option value="salary_percentage" {{ $study->resignation_refund_type == 'salary_percentage' ? 'selected' : '' }}>نسبة من أساسي المرتب</option>
                                    </select>
                                    <div class="form-text small">المادة (9) والمادة (11) من اللائحة.</div>
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label fw-bold">نسبة رد الاستقالة المقررة (%) <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <input type="number" step="0.01" name="resignation_refund_percentage" class="form-control fw-bold text-dark" value="{{ $study->resignation_refund_percentage }}" required>
                                        <span class="input-group-text">%</span>
                                    </div>
                                    <div class="form-text small">مادة (9 و 11): 80% من الاشتراكات المسددة (حد أدنى لكافة حالات الخروج).</div>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-bold">عتبة الخروج الجماعي الرقابية (%)</label>
                                    <div class="input-group">
                                        <input type="number" step="0.01" name="mass_exit_threshold_percentage" class="form-control fw-bold text-danger" value="{{ $study->mass_exit_threshold_percentage ?? 20.0 }}">
                                        <span class="input-group-text">% من أموال الصندوق</span>
                                    </div>
                                    <div class="form-text small">مادة (12 مكرر 3): إيقاف الصرف إذا تجاوزت المطالبات 20% إلا باعتماد الهيئة.</div>
                                </div>

                                <div class="col-md-6">
                                    <div class="p-3 bg-light rounded-3 border">
                                        <div class="fw-bold text-dark mb-1">📌 قاعدة جبر الكسور المقررة (مادة 3 بند ط):</div>
                                        <small class="text-muted">
                                            "عند حساب مدة الاشتراك يُجبر كسر الشهر إلى شهر كامل ويعامل كسر السنة بالطريقة النسبية."
                                            (مفعلة تلقائياً في كافة معادلات الصرف).
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ============================================== -->
                    <!-- 4. نظام القروض وعوائدها والتسوية (مادة 17 بند 12) -->
                    <!-- ============================================== -->
                    <div class="tab-pane fade" id="tab-loans">
                        <div class="bg-white p-4 rounded-4 border shadow-sm">
                            <h5 class="fw-bold text-dark border-bottom pb-2 mb-3">
                                <i class="fas fa-hand-holding-usd text-warning me-2"></i> تنظيمات منح القروض وعوائدها والتسوية المعجلة (مادة 17 بند 12)
                            </h5>

                            <div class="alert alert-warning border-0 rounded-3 mb-4">
                                <i class="fas fa-file-contract me-1"></i>
                                <strong>مادة (17 بند 12):</strong> منح قروض نقدية للأعضاء بحد أقصى 25% من جملة أموال الصندوق وبما لا يزيد للعضو الواحد عن 75% من مجموع اشتراكاته المسددة فقط للصندوق، وتسدد على أقساط شهرية متساوية بحد أقصى 36 شهراً بعائد سنوي 12.50% ومصاريف تأخير 12.50%.
                            </div>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">أقصى حد لقرض العضو كنسبة من اشتراكاته المسددة (%)</label>
                                    <div class="input-group">
                                        <input type="number" step="0.01" name="max_loan_percentage_of_contributions" class="form-control fw-bold" value="{{ $study->max_loan_percentage_of_contributions ?? 75.00 }}">
                                        <span class="input-group-text">% من الاشتراكات</span>
                                    </div>
                                    <div class="form-text small">مادة (17/12): بحد أقصى 75% من مجموع اشتراكاته المسددة منه فقط.</div>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-bold">الحد الأقصى لشهور سداد القرض</label>
                                    <div class="input-group">
                                        <input type="number" name="max_loan_duration_months" class="form-control fw-bold" value="{{ $study->max_loan_duration_months ?? 36 }}">
                                        <span class="input-group-text">شهراً</span>
                                    </div>
                                    <div class="form-text small">مادة (17/12): بحد أقصى 36 شهراً على أقساط شهرية متساوية.</div>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-bold">عائد وتكاليف القرض السنوية (%)</label>
                                    <div class="input-group">
                                        <input type="number" step="0.01" name="loan_interest_rate" class="form-control fw-bold text-primary" value="{{ $study->loan_interest_rate ?? 12.50 }}">
                                        <span class="input-group-text">% سنوياً</span>
                                    </div>
                                    <div class="form-text small">مادة (17/12): بمعدل 12.50% عن كل سنة من سنوات السداد تضاف للأصل.</div>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-bold">غرامات ومصاريف الأقساط المتأخرة (%)</label>
                                    <div class="input-group">
                                        <input type="number" step="0.01" name="loan_delay_penalty_rate" class="form-control fw-bold text-danger" value="{{ $study->loan_delay_penalty_rate ?? 12.50 }}">
                                        <span class="input-group-text">% سنوياً</span>
                                    </div>
                                    <div class="form-text small">مادة (17/12): مصاريف تأخير بواقع 12.50% بالإضافة إلى عائد الاستثمار.</div>
                                </div>

                                <div class="col-12 mt-3">
                                    <div class="d-flex align-items-center justify-content-between p-3 rounded-4 bg-white border border-2 sanad-switch-wrapper {{ ($study->loan_settlement_waive_interest ?? true) ? 'is-checked' : '' }} shadow-xs" onclick="toggleSwitchViaWrapper(event, 'waiveInterestSwitch')">
                                        <div class="d-flex align-items-center gap-3">
                                            <div class="form-check form-switch m-0 p-0 d-flex align-items-center">
                                                <input type="hidden" name="loan_settlement_waive_interest" value="0">
                                                <input class="form-check-input sanad-switch" type="checkbox" name="loan_settlement_waive_interest" id="waiveInterestSwitch" value="1" {{ ($study->loan_settlement_waive_interest ?? true) ? 'checked' : '' }}>
                                            </div>
                                            <div>
                                                <label class="form-check-label fw-bold text-dark mb-0 fs-6" for="waiveInterestSwitch" style="cursor: pointer;">
                                                    <i class="fas fa-hand-holding-usd text-primary me-1"></i> قاعدة السداد المعجل والتسوية مع الميزة: إسقاط الفوائد المستقبلية غير المستحقة
                                                </label>
                                                <small class="text-muted d-block mt-1">عند تفعيل هذا الخيار واختيار "سداد بدون فائدة"، يتم خصم أصل القرض وغرامات التأخير فقط من الميزة التأمينية، ويُعفى العضو من كافة الفوائد التعاقدية عن الشهور المستقبلية المتبقية.</small>
                                            </div>
                                        </div>
                                        <span class="badge {{ ($study->loan_settlement_waive_interest ?? true) ? 'bg-success text-white' : 'bg-secondary text-white' }} px-3 py-2 rounded-pill fw-bold switch-status-badge shadow-xs" data-for="waiveInterestSwitch">
                                            <i class="fas {{ ($study->loan_settlement_waive_interest ?? true) ? 'fa-check-circle' : 'fa-times-circle' }} me-1"></i>
                                            <span class="status-label">{{ ($study->loan_settlement_waive_interest ?? true) ? 'مفعل حالياً' : 'معطل' }}</span>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ============================================== -->
                    <!-- 5. الاشتراكات والإعارات والإجازات (مادة 5 و 10 و 12) -->
                    <!-- ============================================== -->
                    <div class="tab-pane fade" id="tab-secondment">
                        <div class="bg-white p-4 rounded-4 border shadow-sm">
                            <h5 class="fw-bold text-dark border-bottom pb-2 mb-3">
                                <i class="fas fa-plane-departure text-danger me-2"></i> نسب اشتراكات الأعضاء والإعارات والإجازات بدون مرتب والندب
                            </h5>

                            <div class="alert alert-info border-0 shadow-sm rounded-3 p-3 mb-4">
                                <h6 class="fw-bold mb-2">
                                    <i class="fas fa-info-circle me-1"></i> توجيه لائحى موحد (SET-01):
                                </h6>
                                <p class="small mb-0">
                                    تُدار نسب اشتراكات الأعضاء الأساسية والإعارات والإجازات بدون مرتب مركزياً عبر جداول <code>contribution_rates</code> و <code>secondment_rates</code> في شاشة إعدادات الاشتراكات، ضماناً لثبات الحسابات الاكتوارية ومطابقتها للمصفوفة التاريخية.
                                </p>
                            </div>

                            <div class="card border-0 bg-light rounded-3 p-3 mb-3 border-start border-4 border-danger">
                                <h6 class="fw-bold text-danger mb-2">
                                    <i class="fas fa-briefcase me-1"></i> ضوابط الإعارات والإجازات بدون مرتب (المواد 10، 12، 12 مكرر 1):
                                </h6>
                                <p class="small text-muted mb-3">
                                    يلتزم العضو بسداد كامل حصة الاشتراك (حصة العضو + حصة الهيئة) وفقاً للأجر الوظيفي لقرينه وتسدد مقدماً سنوياً:
                                </p>

                                <div class="row g-3 align-items-center">
                                    <div class="col-md-6">
                                        <label class="form-label fw-bold">فائدة التأخير عند الوفاة أو العجز أثناء الإعارة/الإجازة (%)</label>
                                        <div class="input-group">
                                            <input type="number" step="0.01" name="secondment_delay_interest_rate" class="form-control fw-bold" value="{{ $study->secondment_delay_interest_rate ?? 12.50 }}">
                                            <span class="input-group-text">% مركب سنوياً</span>
                                        </div>
                                        <div class="form-text small">مادة (12): خصم الاشتراكات مضافاً إليها عائد استثماري لا يقل عن 12.5%.</div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="d-flex align-items-center justify-content-between p-3 rounded-4 bg-white border border-2 sanad-switch-wrapper {{ ($study->secondment_advance_annual_payment ?? true) ? 'is-checked' : '' }} mt-3 shadow-xs" onclick="toggleSwitchViaWrapper(event, 'advanceCheck')">
                                            <div class="d-flex align-items-center gap-3">
                                                <div class="form-check form-switch m-0 p-0 d-flex align-items-center">
                                                    <input type="hidden" name="secondment_advance_annual_payment" value="0">
                                                    <input class="form-check-input sanad-switch" type="checkbox" name="secondment_advance_annual_payment" id="advanceCheck" value="1" {{ ($study->secondment_advance_annual_payment ?? true) ? 'checked' : '' }}>
                                                </div>
                                                <label class="form-check-label fw-bold text-dark mb-0" for="advanceCheck" style="cursor: pointer;">
                                                    <i class="fas fa-calendar-check text-info me-1"></i> سداد اشتراكات الإعارة والإجازة بدون مرتب سنوياً مقدماً (مادة 12)
                                                </label>
                                            </div>
                                            <span class="badge {{ ($study->secondment_advance_annual_payment ?? true) ? 'bg-success text-white' : 'bg-secondary text-white' }} px-3 py-2 rounded-pill fw-bold switch-status-badge shadow-xs" data-for="advanceCheck">
                                                <i class="fas {{ ($study->secondment_advance_annual_payment ?? true) ? 'fa-check-circle' : 'fa-times-circle' }} me-1"></i>
                                                <span class="status-label">{{ ($study->secondment_advance_annual_payment ?? true) ? 'مفعل حالياً' : 'معطل' }}</span>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ============================================== -->
                    <!-- 6. الحوكمة والضوابط (مادة 4 و 18 و 21) -->
                    <!-- ============================================== -->
                    <div class="tab-pane fade" id="tab-governance">
                        <div class="bg-white p-4 rounded-4 border shadow-sm">
                            <h5 class="fw-bold text-dark border-bottom pb-2 mb-3">
                                <i class="fas fa-balance-scale text-secondary me-2"></i> الضوابط المالية والإدارية والمصروفات (المواد 4، 5، 18، 21)
                            </h5>

                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label fw-bold">الحد الأقصى للمصروفات الإدارية (%)</label>
                                    <div class="input-group">
                                        <input type="number" step="0.01" name="max_admin_expenses_percentage" class="form-control fw-bold" value="{{ $study->max_admin_expenses_percentage ?? 3.00 }}">
                                        <span class="input-group-text">% من الاشتراكات</span>
                                    </div>
                                    <div class="form-text small">مادة (21): الحد الأقصى لنسبة المصروفات الإدارية 3% من الاشتراكات الشهرية.</div>
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label fw-bold">سقف العهدة النقدية لأمين الصندوق (ج.م)</label>
                                    <div class="input-group">
                                        <input type="number" step="0.01" name="petty_cash_limit" class="form-control fw-bold" value="{{ $study->petty_cash_limit ?? 500.00 }}">
                                        <span class="input-group-text">جنيه</span>
                                    </div>
                                    <div class="form-text small">مادة (18): لا يجوز الاحتفاظ بأكثر من 500 جنيه نقدية في العهدة.</div>
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label fw-bold">سقف الصرف النقدي بدون شيك (ج.م)</label>
                                    <div class="input-group">
                                        <input type="number" step="0.01" name="cash_disbursement_limit" class="form-control fw-bold" value="{{ $study->cash_disbursement_limit ?? 100.00 }}">
                                        <span class="input-group-text">جنيه</span>
                                    </div>
                                    <div class="form-text small">مادة (18): لا يجوز صرف أكثر من 100 جنيه نقداً وما زاد يصرف بشيك.</div>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-bold">رسم العضوية الأساسي للانضمام (بالشهور)</label>
                                    <div class="input-group">
                                        <input type="number" step="0.01" name="membership_fee_base_months" class="form-control fw-bold" value="{{ $study->membership_fee_base_months ?? 0.50 }}">
                                        <span class="input-group-text">شهر من الراتب</span>
                                    </div>
                                    <div class="form-text small">مادة (5 بند ج): رسم عضوية بواقع نصف شهر (0.50) مضافاً إليه مضاعف السن (مادة 4/د).</div>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>

            <div class="card-footer bg-white border-top p-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
                <a href="{{ route('actuarial_studies.index') }}" class="btn btn-outline-secondary px-4 fw-bold rounded-pill">
                    <i class="fas fa-times me-1"></i> رجوع للقائمة
                </a>

                <div class="study-locked-notice d-flex align-items-center gap-2 text-muted small">
                    <i class="fas fa-lock text-secondary"></i>
                    <span>البيانات مقفولة في وضع العرض لحمايتها من التعديل العرضي. اضغط على <strong>"إلغاء القفل (تعديل الدراسة)"</strong> بالأعلى لتنشيط الحقول والحفظ.</span>
                </div>

                <button type="submit" id="btnStudySubmit" class="btn btn-primary px-5 fw-bold rounded-pill shadow-sm" style="display: none;">
                    <i class="fas fa-save me-1"></i> حفظ كافة تنظيمات اللائحة
                </button>
            </div>
        </form>
    </div>

</div>
@endsection

@push('scripts')
<script>
    const canManageStudy = @json((bool) ($canManageStudies ?? false));
    let isStudyEditMode = false;

    function toggleStudyEditMode(forceState = null) {
        if (!canManageStudy) return;

        const newState = forceState !== null ? forceState : !isStudyEditMode;
        isStudyEditMode = newState;

        const form = document.getElementById('studyForm');
        const statusPill = document.getElementById('studyModeStatusPill');
        const statusIcon = document.getElementById('studyModeStatusIcon');
        const statusText = document.getElementById('studyModeStatusText');
        const lockBtn = document.getElementById('btnStudyLockToggle');
        const lockBtnIcon = document.getElementById('btnStudyLockIcon');
        const lockBtnText = document.getElementById('btnStudyLockText');
        const editBanner = document.getElementById('studyEditActiveBanner');
        const submitBtn = document.getElementById('btnStudySubmit');
        const lockedNotice = document.querySelector('.study-locked-notice');

        if (!form) return;

        if (newState) {
            // تفعيل وضع التعديل
            form.classList.remove('study-locked-mode');
            form.classList.add('study-active-mode');

            form.querySelectorAll('input:not([type="hidden"]), select, textarea').forEach(el => {
                el.disabled = false;
                el.readOnly = false;
            });

            if (statusPill) statusPill.className = 'd-flex align-items-center gap-2 px-3 py-2 rounded-pill border bg-warning bg-opacity-25 border-warning shadow-xs';
            if (statusIcon) statusIcon.className = 'fas fa-unlock-alt text-warning';
            if (statusText) { statusText.className = 'small fw-bold text-dark'; statusText.textContent = 'وضع التعديل (نشط)'; }

            if (lockBtn) lockBtn.className = 'btn btn-secondary px-3 fw-bold rounded-pill shadow-sm d-flex align-items-center gap-2';
            if (lockBtnIcon) lockBtnIcon.className = 'fas fa-lock';
            if (lockBtnText) lockBtnText.textContent = 'قفل البيانات (وضع العرض)';

            if (editBanner) { editBanner.classList.remove('d-none'); editBanner.classList.add('d-flex'); }
            if (submitBtn) { submitBtn.style.display = 'inline-flex'; submitBtn.classList.add('btn-needs-save'); }
            if (lockedNotice) lockedNotice.style.display = 'none';
        } else {
            // وضع العرض المحمي
            form.classList.remove('study-active-mode');
            form.classList.add('study-locked-mode');

            form.querySelectorAll('input:not([type="hidden"]), select, textarea').forEach(el => {
                el.disabled = true;
            });

            if (statusPill) statusPill.className = 'd-flex align-items-center gap-2 px-3 py-2 rounded-pill border bg-light shadow-xs';
            if (statusIcon) statusIcon.className = 'fas fa-lock text-secondary';
            if (statusText) { statusText.className = 'small fw-bold text-secondary'; statusText.textContent = 'وضع العرض (محمي)'; }

            if (lockBtn) lockBtn.className = 'btn btn-warning px-3 fw-bold rounded-pill shadow-sm d-flex align-items-center gap-2';
            if (lockBtnIcon) lockBtnIcon.className = 'fas fa-edit';
            if (lockBtnText) lockBtnText.textContent = 'إلغاء القفل (تعديل الدراسة)';

            if (editBanner) { editBanner.classList.remove('d-flex'); editBanner.classList.add('d-none'); }
            if (submitBtn) { submitBtn.style.display = 'none'; submitBtn.classList.remove('btn-needs-save'); }
            if (lockedNotice) lockedNotice.style.display = 'flex';
        }
    }

    function refreshStudySwitchBadges() {
        document.querySelectorAll('.sanad-switch').forEach(sw => {
            const badge = document.querySelector(`.switch-status-badge[data-for="${sw.id}"]`);
            const wrapper = sw.closest('.sanad-switch-wrapper');
            if (badge) {
                const label = badge.querySelector('.status-label');
                const icon = badge.querySelector('i');
                if (sw.checked) {
                    badge.className = 'badge bg-success text-white px-3 py-2 rounded-pill fw-bold switch-status-badge shadow-xs';
                    if (icon) icon.className = 'fas fa-check-circle me-1';
                    if (label) label.textContent = sw.id === 'isActiveCheck' ? 'مفعلة حالياً ومطبقة' : 'مفعل حالياً';
                    if (wrapper) wrapper.classList.add('is-checked');
                } else {
                    badge.className = 'badge bg-secondary text-white px-3 py-2 rounded-pill fw-bold switch-status-badge shadow-xs';
                    if (icon) icon.className = 'fas fa-times-circle me-1';
                    if (label) label.textContent = sw.id === 'isActiveCheck' ? 'معطلة (غير مفعلة)' : 'معطل';
                    if (wrapper) wrapper.classList.remove('is-checked');
                }
            }
        });
    }

    function toggleSwitchViaWrapper(event, switchId) {
        if (!isStudyEditMode) return;
        if (event.target.tagName.toLowerCase() === 'input' || event.target.tagName.toLowerCase() === 'label') return;
        const sw = document.getElementById(switchId);
        if (sw && !sw.disabled) {
            sw.checked = !sw.checked;
            sw.dispatchEvent(new Event('change'));
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        if (window.location.hash) {
            const targetButton = document.querySelector(`button[data-bs-target="${window.location.hash}"]`);
            if (targetButton) {
                const tab = new bootstrap.Tab(targetButton);
                tab.show();
            }
        }

        // مراقبة سويتشات التبديل وتحديث الشارات بصرياً
        document.querySelectorAll('.sanad-switch').forEach(sw => {
            sw.addEventListener('change', function () {
                refreshStudySwitchBadges();
            });
        });
        refreshStudySwitchBadges();

        // تمكين كافة الحقول فور إرسال النموذج لتضمين قيمها في طلب POST
        const studyForm = document.getElementById('studyForm');
        if (studyForm) {
            studyForm.addEventListener('submit', function () {
                studyForm.querySelectorAll('input, select, textarea').forEach(el => {
                    el.disabled = false;
                });
            });
        }

        // الحالة الابتدائية: مقفول افتراضياً (إلا في حال وجود أخطاء تحقق)
        const hasValidationErrors = @json(isset($errors) && $errors ? $errors->any() : false);
        if (hasValidationErrors) {
            toggleStudyEditMode(true);
        } else {
            toggleStudyEditMode(false);
        }
    });
</script>
@endpush
