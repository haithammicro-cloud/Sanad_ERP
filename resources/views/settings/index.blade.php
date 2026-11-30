@extends('layouts.app')

@section('content')

<style>
    .custom-settings-tabs .nav-link {
        color: #212529 !important; 
        background-color: #f8f9fa !important; 
        border: 1px solid #dee2e6 !important;
        font-weight: 700 !important;
        margin-left: 4px;
        margin-bottom: -1px;
        border-radius: 6px 6px 0 0 !important;
        padding: 11px 18px !important;
        transition: all 0.2s ease-in-out;
    }
    .custom-settings-tabs .nav-link:hover {
        background-color: #e9ecef !important;
        color: #000000 !important;
    }
    .custom-settings-tabs .nav-link.active {
        color: #ffffff !important; 
        background-color: #0d6efd !important; 
        border-color: #0d6efd !important;
        box-shadow: 0 -2px 6px rgba(13, 110, 253, 0.25);
    }

    /* أنماط وضع العرض المحمي ووضع التعديل النشط للإعدادات */
    .settings-locked-mode input:not([type="hidden"]),
    .settings-locked-mode select,
    .settings-locked-mode textarea {
        background-color: #f8fafc !important;
        color: #1e293b !important;
        border-color: #cbd5e1 !important;
        cursor: not-allowed !important;
        box-shadow: none !important;
        user-select: none;
    }
    .settings-locked-mode .form-check-input:not(.sanad-switch) {
        cursor: not-allowed !important;
        pointer-events: none !important;
        opacity: 0.6 !important;
    }
    .settings-locked-mode button[type="submit"],
    .settings-locked-mode .settings-action-btn {
        display: none !important;
    }
    .settings-locked-notice {
        display: none;
    }
    .settings-locked-mode .settings-locked-notice {
        display: flex !important;
    }
    .settings-active-mode input:not([type="hidden"]),
    .settings-active-mode select,
    .settings-active-mode textarea {
        background-color: #ffffff !important;
        cursor: text !important;
        transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
    }
    .settings-active-mode input:not([type="hidden"]):focus,
    .settings-active-mode select:focus,
    .settings-active-mode textarea:focus {
        border-color: #0d6efd !important;
        box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.15) !important;
    }
    .settings-active-mode .form-check-input:not(.sanad-switch) {
        cursor: pointer !important;
        pointer-events: auto !important;
        opacity: 1 !important;
    }

    /* أنماط السويتشات المخصصة عالية الوضوح والتباين */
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
    .settings-active-mode .sanad-switch-wrapper {
        cursor: pointer !important;
    }
    .settings-locked-mode .sanad-switch-wrapper {
        cursor: not-allowed !important;
        opacity: 0.85;
    }
    .settings-active-mode .sanad-switch-wrapper:hover {
        border-color: #94a3b8 !important;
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
    .settings-locked-mode .sanad-switch {
        cursor: not-allowed !important;
        pointer-events: none !important;
    }
    .settings-locked-mode .sanad-switch:checked {
        background-color: #198754 !important;
        border-color: #198754 !important;
        opacity: 0.95 !important;
    }
    .settings-locked-mode .sanad-switch:not(:checked) {
        background-color: #e2e8f0 !important;
        border-color: #cbd5e1 !important;
        opacity: 0.95 !important;
    }
    .settings-active-mode .sanad-switch {
        cursor: pointer !important;
        pointer-events: auto !important;
    }
    .switch-status-badge {
        font-size: 0.85rem !important;
        min-width: 105px;
        text-align: center;
        letter-spacing: 0.2px;
        transition: all 0.2s ease-in-out;
    }
    @keyframes pulse-save-btn {
        0% { transform: scale(1); box-shadow: 0 0 0 0 rgba(25, 135, 84, 0.7); }
        50% { transform: scale(1.02); box-shadow: 0 0 0 8px rgba(25, 135, 84, 0); }
        100% { transform: scale(1); box-shadow: 0 0 0 0 rgba(25, 135, 84, 0); }
    }
    .btn-needs-save {
        animation: pulse-save-btn 1.4s infinite !important;
        border-color: #198754 !important;
        background-color: #198754 !important;
        color: #ffffff !important;
    }
</style>

<div class="container-fluid py-4 px-3 px-md-4" dir="rtl">
    
    <!-- رأس الصفحة الموحد -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3 bg-white p-3 p-md-4 rounded-4 shadow-sm border">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                @if(fund_logo())
                    <img src="{{ fund_logo() }}" alt="Logo" style="max-height: 38px;" class="rounded me-1">
                @else
                    <span class="fs-3 text-primary">🏛️</span>
                @endif
                <h3 class="fw-bold mb-0 text-dark">مركز إدارة وتكويد الصندوق والقواعد اللائحية والتنفيذية</h3>
            </div>
            <p class="text-muted small mb-0">
                منظومة موحدة وشاملة للتحكم في هوية الصندوق، لائحته التنفيذية، دراساته الاكتوارية، نسب الاشتراكات ورسوم الانضمام، محرك المزايا وسن الخروج، قواعد السلف، والتوجيه المحاسبي الآلي.
            </p>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            @php
                $canManageAnySetting = auth()->user()?->canAny([
                    'settings.rules.manage',
                    'settings.globals.manage',
                    'settings.studies.manage',
                    'settings.mappings.manage',
                    'settings.signers.manage',
                    'settings.exit_age.manage',
                    'settings.benefit_types.manage',
                    'settings.membership_fees.manage',
                    'settings.secondment.manage',
                    'settings.signatures.manage',
                ]) || (bool) auth()->user()?->hasRole('super_admin');
            @endphp

            <!-- مؤشر حالة وضع العرض / التعديل -->
            <div id="settingsModeStatusPill" class="d-flex align-items-center gap-2 px-3 py-2 rounded-pill border bg-light shadow-xs">
                <i class="fas fa-lock text-secondary" id="settingsModeStatusIcon"></i>
                <span class="small fw-bold text-secondary" id="settingsModeStatusText">
                    {{ $canManageAnySetting ? 'وضع العرض (محمي)' : 'وضع العرض فقط (للقراءة)' }}
                </span>
            </div>

            @if($canManageAnySetting)
                <!-- الزر الرئيسي لتفعيل/إلغاء وضع التعديل وتنشيط الخلايا -->
                <button type="button" id="btnMasterSettingsEdit" class="btn btn-warning px-3 fw-bold rounded-pill shadow-sm d-flex align-items-center gap-2" onclick="toggleSettingsEditMode()">
                    <i class="fas fa-edit" id="btnMasterSettingsEditIcon"></i>
                    <span id="btnMasterSettingsEditText">تعديل الإعدادات</span>
                </button>
            @else
                <span class="badge bg-secondary px-3 py-2 rounded-pill fw-bold" title="لا تملك صلاحية تعديل الإعدادات والقواعد">
                    <i class="fas fa-eye me-1"></i> صلاحية عرض فقط
                </span>
            @endif

            <!-- زر تحميل المرجع الشامل للقيم والقواعد Word -->
            <a href="{{ route('settings.reference_doc.download') }}" class="btn btn-outline-primary px-3 fw-bold rounded-pill shadow-sm d-flex align-items-center gap-1" title="تحميل السجل المرجعي الشامل لجميع القيم والنسب المسجلة بصيغة Word">
                <i class="fas fa-file-word text-primary"></i>
                <span>المرجع الشامل (Word)</span>
            </a>

            @can('settings.globals.manage')
                <!-- زر منصة الهجرة التاريخية والفحص الاستباقي -->
                <a href="{{ route('migration.index') }}" class="btn btn-outline-dark px-3 fw-bold rounded-pill shadow-sm d-flex align-items-center gap-1" title="منصة الهجرة التاريخية وتدقيق البيانات المسبق لبدء التشغيل الفعلي">
                    <i class="fas fa-file-import text-primary"></i>
                    <span>منصة الهجرة التاريخية</span>
                </a>
            @endcan

            <!-- أدوات الاختبار والاسترجاع (Sandbox Hub) -->
            <div class="dropdown">
                <button class="btn btn-outline-secondary px-3 fw-bold rounded-pill shadow-sm dropdown-toggle d-flex align-items-center gap-1" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="fas fa-shield-alt text-dark"></i>
                    <span>أدوات الحيطة والاسترجاع</span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow border-0 p-2 text-end" style="min-width: 250px;">
                    <li>
                        <h6 class="dropdown-header text-primary fw-bold">
                            <i class="fas fa-database me-1"></i> بيئة الاختبار والطوارئ
                        </h6>
                    </li>
                    <li>
                        <a class="dropdown-item py-2 rounded text-primary fw-bold" href="{{ route('settings.reference_doc.download') }}">
                            <i class="fas fa-download me-2"></i> تحميل ملف الوورد المرجعي
                        </a>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <button type="button" class="dropdown-item py-2 rounded text-danger fw-bold" data-bs-toggle="modal" data-bs-target="#emptySettingsModal">
                            <i class="fas fa-eraser me-2"></i> تفريغ الإعدادات تجريبياً
                        </button>
                    </li>
                    <li>
                        <form action="{{ route('settings.sandbox.restore') }}" method="POST" onsubmit="return confirm('هل أنت متأكد من استرجاع آخر نسخة أمان احتياطية للإعدادات؟');">
                            @csrf
                            <input type="hidden" name="mode" value="backup">
                            <button type="submit" class="dropdown-item py-2 rounded text-primary fw-bold">
                                <i class="fas fa-undo me-2"></i> استرجاع آخر نسخة احتياطية
                            </button>
                        </form>
                    </li>
                    <li>
                        <form action="{{ route('settings.sandbox.restore') }}" method="POST" onsubmit="return confirm('تحذير: هل أنت متأكد من إعادة تعيين كافة الإعدادات إلى قيم المصنع الافتراضية للائحة (قرار 548 لسنة 1994)؟');">
                            @csrf
                            <input type="hidden" name="mode" value="factory">
                            <button type="submit" class="dropdown-item py-2 rounded text-success fw-bold">
                                <i class="fas fa-sync-alt me-2"></i> استعادة قيم المصنع الافتراضية
                            </button>
                        </form>
                    </li>
                </ul>
            </div>

            <button type="button" class="btn btn-primary px-3 fw-bold rounded-pill shadow-sm" data-bs-toggle="modal" data-bs-target="#newStudyModal">
                <i class="fas fa-plus-circle me-1"></i> تسجيل دراسة / لائحة جديدة
            </button>
            <span class="badge bg-success bg-opacity-10 text-success border border-success px-3 py-2 fs-6 rounded-pill d-flex align-items-center">
                <i class="fas fa-check-shield me-1"></i> اللائحة التنفيذية المعتمدة
            </span>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm fw-bold mb-4" role="alert">
            <i class="fas fa-check-circle me-1"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if(session('warning'))
        <div class="alert alert-warning alert-dismissible fade show shadow-sm fw-bold mb-4" role="alert">
            <i class="fas fa-exclamation-triangle me-1"></i> {{ session('warning') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show shadow-sm fw-bold mb-4" role="alert">
            <i class="fas fa-exclamation-triangle me-1"></i> يرجى مراجعة وتصحيح الملاحظات التالية:
            <ul class="mb-0 mt-2">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    {{-- T-30: شريط تنبيه وجود تسويات على نسخ لائحية قديمة مجمدة --}}
    @if(isset($claimsOnOldVersionsCount) && $claimsOnOldVersionsCount > 0)
        <div class="alert alert-warning border border-warning shadow-sm mb-4" role="alert">
            <div class="d-flex align-items-center">
                <i class="fas fa-exclamation-triangle fs-3 text-warning me-3"></i>
                <div>
                    <h6 class="fw-bold mb-1 text-dark">تنبيه رقابي وتدقيقي: تسويات مرتبطة بنسخ لائحية سابقة مجمدة</h6>
                    <p class="mb-0 small text-dark">
                        يوجد في النظام <strong>{{ $claimsOnOldVersionsCount }}</strong> مطالبة / تسوية ميزة تأمينية مرتبطة بإصدارات لائحية سابقة. وفقاً لقواعد التدقيق الجنائي وتجميد اللقطة المالية (Settlement Freezing)، تظل هذه المستحقات ثابتة ومحمية بالمعادلات السارية وقت صرفها ولن تتأثر بأي تعديل حالي للقواعد.
                    </p>
                </div>
            </div>
        </div>
    @endif

    {{-- لوحة التحكم بالإصدار اللائحي وتاريخ السريان الموحد (Unified Master Bylaw Architecture) --}}
    @if(isset($activeBylawVersion) && $activeBylawVersion)
        <div class="card border-0 shadow-sm mb-4 bg-white border-top border-4 border-primary rounded-4" id="masterSettingsBylawHeader">
            <div class="card-body p-3 p-md-4">
                {{-- رأس بطاقة الإصدار --}}
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 border-bottom pb-3 mb-3">
                    <div class="d-flex align-items-center gap-3">
                        <div class="bg-primary bg-opacity-10 text-primary p-3 rounded-circle fs-4 d-flex align-items-center justify-content-center" style="width: 52px; height: 52px;">
                            <i class="fas fa-layer-group"></i>
                        </div>
                        <div>
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <h5 class="fw-bold mb-0 text-dark">شريط ضبط الإصدار اللائحي وتاريخ السريان الموحد</h5>
                                <span class="badge bg-success text-white px-3 py-1 rounded-pill fw-bold">
                                    <i class="fas fa-check-circle me-1"></i> سارية ومطبقة في محرك الحسابات
                                </span>
                                <span class="badge bg-primary bg-opacity-10 text-primary border border-primary px-3 py-1 rounded-pill fw-bold">
                                    {{ $activeBylawVersion->version_no ? 'الإصدار رقم ' . $activeBylawVersion->version_no : 'الإصدار رقم 1' }}
                                </span>
                                @if(isset($activeStudy) && $activeStudy)
                                    <span class="badge bg-light text-dark border px-2 py-1 rounded-pill small">
                                        {{ $activeStudy->study_name }}
                                    </span>
                                @endif
                            </div>
                            <div class="d-flex align-items-center gap-3 mt-1 flex-wrap small text-muted">
                                <span><i class="fas fa-balance-scale text-warning me-1"></i> المرجع الحاكم: <strong>قرار وزير الاقتصاد رقم 548 لسنة 1994 المنشئ للصندوق</strong></span>
                                <span>•</span>
                                <span><i class="fas fa-landmark text-primary me-1"></i> النسخة اللائحية النشطة: <strong>{{ $activeBylawVersion->effective_from ? $activeBylawVersion->effective_from->format('Y-m-d') : '1994-06-01' }}</strong></span>
                            </div>
                            <small class="text-muted d-block mt-1">
                                المصدر الموحد للسريان القانوني: كافة التعديلات في أقسام النظام (السلف، الاشتراكات، المزايا) ترتبط تلقائياً بتاريخ السريان والمرجع الموحد هنا.
                            </small>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill fw-bold px-3 shadow-xs" data-bs-toggle="modal" data-bs-target="#bylawVersionsHistoryModal">
                            <i class="fas fa-history me-1 text-primary"></i> سجل الإصدارات اللائحية ({{ count($allBylawVersions) }})
                        </button>
                    </div>
                </div>

                {{-- حقول الإصدار اللائحي الموحد --}}
                <div class="row g-3 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label fw-bold text-dark d-flex align-items-center justify-content-between mb-1">
                            <span><i class="fas fa-calendar-alt text-primary me-1"></i> تاريخ سريان التعديل اللائحي <span class="text-danger">*</span></span>
                            <small class="text-muted fw-normal font-monospace">ساري على كل الأقسام</small>
                        </label>
                        <input type="date" id="master_effective_from" class="form-control form-control-lg fw-bold text-primary border-primary bg-white shadow-xs" value="{{ old('effective_from', isset($activeBylawVersion) && $activeBylawVersion?->effective_from ? \Carbon\Carbon::parse($activeBylawVersion->effective_from)->format('Y-m-d') : date('Y-m-d')) }}" required>
                        <small class="text-muted d-block mt-1">تاريخ بدء تطبيق هذه النسخة وإغلاق النسخة السابقة آلياً في كامل النظام.</small>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-bold text-dark mb-1">
                            <i class="fas fa-file-contract text-primary me-1"></i> المرجع القانوني / القرار الوزاري
                        </label>
                        <input type="text" id="master_legal_reference" class="form-control form-control-lg fw-bold border-secondary border-opacity-50 bg-white shadow-xs" value="{{ old('legal_reference', $activeBylawVersion?->legal_reference ?? 'قرار تعديل واعتماد القواعد والنسب') }}" placeholder="مثال: قرار وزير الاقتصاد رقم 548 لسنة 1994">
                        <small class="text-muted d-block mt-1">رقم القرار الوزاري أو اعتماد الهيئة العامة للرقابة المالية والنشر بالوقائع.</small>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-bold text-dark mb-1">
                            <i class="fas fa-comment-alt text-primary me-1"></i> بيان وسبب التعديل اللائحي
                        </label>
                        <input type="text" id="master_reason" class="form-control form-control-lg border-secondary border-opacity-50 bg-white shadow-xs" value="{{ old('reason', $activeBylawVersion?->reason ?? 'تحديث القواعد والنسب اللائحية المعتمدة') }}" placeholder="سبب التعديل أو التحديث اللائحي">
                        <small class="text-muted d-block mt-1">موجز أسباب التعديل للتدقيق الجنائي والتاريخي.</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal: سجل الإصدارات والنسخ اللائحية وتاريخ سريانها -->
        <div class="modal fade" id="bylawVersionsHistoryModal" tabindex="-1" aria-hidden="true" dir="rtl">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content rounded-4 border-0 shadow">
                    <div class="modal-header bg-dark text-white py-3 px-4 rounded-top-4">
                        <div class="d-flex align-items-center gap-2">
                            <i class="fas fa-history text-warning fs-5"></i>
                            <h5 class="modal-title fw-bold mb-0">سجل الإصدارات اللائحية المعتمدة (Bylaw Versions Archive)</h5>
                        </div>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="إغلاق"></button>
                    </div>
                    <div class="modal-body p-4 bg-light">
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover align-middle text-center bg-white rounded shadow-sm mb-0">
                                <thead class="table-secondary">
                                    <tr>
                                        <th>رقم الإصدار</th>
                                        <th>تاريخ بدء السريان</th>
                                        <th>تاريخ الاعتماد الرقابي</th>
                                        <th>تاريخ الانتهاء</th>
                                        <th>الحالة والأثر الرجعي</th>
                                        <th>المرجع الرقابي والجريدة</th>
                                        <th>إجراء</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($allBylawVersions as $ver)
                                    <tr class="{{ $ver->version_no == $activeBylawVersion->version_no ? 'table-success fw-bold' : '' }}">
                                        <td>
                                            <span class="badge {{ $ver->version_no == $activeBylawVersion->version_no ? 'bg-success' : 'bg-secondary' }}">
                                                الإصدار {{ $ver->version_no }}
                                            </span>
                                        </td>
                                        <td>{{ $ver->effective_from->format('Y-m-d') }}</td>
                                        <td>
                                            @if($ver->approval_date)
                                                <span class="font-monospace text-primary fw-bold">{{ $ver->approval_date->format('Y-m-d') }}</span>
                                            @else
                                                <span class="text-muted">---</span>
                                            @endif
                                        </td>
                                        <td>{{ $ver->effective_to ? $ver->effective_to->format('Y-m-d') : 'مفتوحة ومستمرة' }}</td>
                                        <td>
                                            @if(!$ver->effective_to || $ver->version_no == $activeBylawVersion->version_no)
                                                <span class="badge bg-success mb-1 d-block">سارية حالياً</span>
                                            @else
                                                <span class="badge bg-secondary mb-1 d-block">مؤرشفة</span>
                                            @endif

                                            @if($ver->isRetroactive())
                                                <span class="badge bg-warning text-dark d-block small" title="صدرت بأثر رجعي">
                                                    🔄 سريان بأثر رجعي
                                                </span>
                                            @endif
                                        </td>
                                        <td class="text-start small">
                                            <strong>{{ $ver->legal_reference ?: '---' }}</strong>
                                            @if($ver->decision_number)
                                                <div class="text-muted">قرار هيئة الرقابة: {{ $ver->decision_number }}</div>
                                            @endif
                                            @if($ver->gazette_number)
                                                <div class="text-muted">وقائع مصرية: {{ $ver->gazette_number }}</div>
                                            @endif
                                        </td>
                                        <td>
                                            <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2 fw-bold" data-bs-toggle="modal" data-bs-target="#editBylawRegulatoryModal{{ $ver->id }}" title="تعديل تواريخ وبيانات الاعتماد الرقابي">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modals: تعديل بيانات الاعتماد الرقابي لكل إصدار -->
        @foreach($allBylawVersions as $ver)
        <div class="modal fade text-start" id="editBylawRegulatoryModal{{ $ver->id }}" tabindex="-1" aria-hidden="true" dir="rtl">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content rounded-4 border-0 shadow">
                    <div class="modal-header bg-primary text-white py-3 px-4 rounded-top-4">
                        <div class="d-flex align-items-center gap-2">
                            <i class="fas fa-balance-scale fs-5"></i>
                            <h5 class="modal-title fw-bold mb-0">بيانات الاعتماد الرقابي وتاريخ السريان (الإصدار {{ $ver->version_no }})</h5>
                        </div>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="إغلاق"></button>
                    </div>
                    <form action="{{ route('settings.fund.bylaw_versions.regulatory_dates', $ver->id) }}" method="POST">
                        @csrf
                        @method('PUT')
                        <div class="modal-body p-4 bg-light text-end">
                            <div class="alert alert-info py-2 small mb-3">
                                <i class="fas fa-info-circle me-1"></i>
                                <strong>تنبيه رقابي:</strong> في حال صدور القرار الرقابي بعد تاريخ بدء السريان بأثر رجعي، يُرجى إثبات تاريخ اعتماد القرار وتاريخ السريان بدقة لتمكين محرك الحسابات من تحديد المستحقين لفروق الميزة التأمينية تلقائياً.
                            </div>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-bold small text-dark">تاريخ بدء السريان والاستحقاق اللائحي <span class="text-danger">*</span></label>
                                    <input type="date" name="effective_from" class="form-control" value="{{ old('effective_from', $ver->effective_from->format('Y-m-d')) }}" required>
                                    <small class="text-muted">تاريخ سريان تطبيق الميزة (مثال: 2025-10-01)</small>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold small text-dark">تاريخ الاعتماد / النشر الرقابي (FRA)</label>
                                    <input type="date" name="approval_date" class="form-control" value="{{ old('approval_date', $ver->approval_date ? $ver->approval_date->format('Y-m-d') : '') }}">
                                    <small class="text-muted">تاريخ صدور قرار الهيئة العامة للرقابة المالية (مثال: 2026-03-15)</small>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-bold small text-dark">رقم قرار الهيئة العامة للرقابة المالية</label>
                                    <input type="text" name="decision_number" class="form-control font-monospace" value="{{ old('decision_number', $ver->decision_number) }}" placeholder="مثال: قرار 548 لسنة 2026">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold small text-dark">رقم عدد الجريدة الرسمية (الوقائع المصرية)</label>
                                    <input type="text" name="gazette_number" class="form-control font-monospace" value="{{ old('gazette_number', $ver->gazette_number) }}" placeholder="مثال: عدد 62 تابع">
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-bold small text-dark">تاريخ نشر العدد بالوقائع المصرية</label>
                                    <input type="date" name="gazette_date" class="form-control" value="{{ old('gazette_date', $ver->gazette_date ? $ver->gazette_date->format('Y-m-d') : '') }}">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold small text-dark">تاريخ انتهاء سريان النسخة (اختياري)</label>
                                    <input type="date" name="effective_to" class="form-control" value="{{ old('effective_to', $ver->effective_to ? $ver->effective_to->format('Y-m-d') : '') }}">
                                    <small class="text-muted">يترك فارغاً إذا كانت النسخة مستمرة حتى الآن.</small>
                                </div>

                                <div class="col-12">
                                    <label class="form-label fw-bold small text-dark">المرجع القانوني والسند اللائحي</label>
                                    <input type="text" name="legal_reference" class="form-control" value="{{ old('legal_reference', $ver->legal_reference) }}" placeholder="مثال: قرار رئيس الهيئة العامة للرقابة المالية رقم 548">
                                </div>
                                <div class="col-12">
                                    <label class="form-label fw-bold small text-dark">بيان التعديل / السبب الإداري</label>
                                    <input type="text" name="reason" class="form-control" value="{{ old('reason', $ver->reason) }}" placeholder="مثال: زيادة الميزة التأمينية من 120 إلى 150 شهراً بأثر رجعي">
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer bg-white border-top">
                            <button type="button" class="btn btn-secondary fw-bold" data-bs-dismiss="modal">إلغاء</button>
                            <button type="submit" class="btn btn-primary fw-bold px-4">
                                <i class="fas fa-save me-1"></i> حفظ وتحديث بيانات الاعتماد
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        @endforeach
    @endif

    @php
        $activeTab = request('tab', 'identity');
    @endphp

    <!-- شريط التبويبات الموحد والشامل -->
    <ul class="nav nav-tabs custom-settings-tabs mb-4" id="masterSettingsTabs" role="tablist">
        <li class="nav-item">
            <button class="nav-link {{ $activeTab === 'identity' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#identity" type="button">
                <i class="fas fa-id-card me-1"></i> 1. الهوية المؤسسية واللوجو
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link {{ $activeTab === 'actuarial-studies' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#actuarial-studies" type="button">
                <i class="fas fa-history me-1"></i> 2. اللائحة وسجل الدراسات الاكتوارية ({{ $totalStudiesCount ?? count($actuarialStudies ?? []) }})
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link {{ $activeTab === 'subscriptions' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#subscriptions" type="button">
                <i class="fas fa-percent me-1"></i> 3. قواعد ونسب الاشتراكات والانضمام
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link {{ $activeTab === 'benefits' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#benefits" type="button">
                <i class="fas fa-award me-1"></i> 4. معادلات المزايا وسن الخروج (مرآة اللائحة)
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link {{ $activeTab === 'loans' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#loans" type="button">
                <i class="fas fa-hand-holding-usd me-1"></i> 5. قواعد السلف والرقابة (مرآة اللائحة)
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link {{ $activeTab === 'mappings' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#mappings" type="button">
                <i class="fas fa-network-wired me-1"></i> 6. الخريطة المحاسبية الآلية
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link {{ $activeTab === 'signers' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#signers" type="button">
                <i class="fas fa-file-signature me-1"></i> 7. التوقيعات الرسمية والحوكمة
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link {{ $activeTab === 'terminologies' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#terminologies" type="button">
                <i class="fas fa-spell-check me-1"></i> 8. قاموس مصطلحات ومسميات النظام
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link {{ $activeTab === 'disbursement-letters' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#disbursement-letters" type="button">
                <i class="fas fa-envelope-open-text me-1"></i> 9. ديباجات الصرف والرقابة الشهرية
            </button>
        </li>
    </ul>

    <!-- شريط تنبيه وتذكير عند تفعيل وضع التعديل -->
    <div id="settingsEditActiveBanner" class="alert alert-warning border border-2 border-warning shadow-sm py-2 px-3 mb-4 rounded-3 d-none align-items-center justify-content-between">
        <div class="d-flex align-items-center gap-2">
            <span class="badge bg-danger rounded-pill px-2 py-1"><i class="fas fa-exclamation-triangle me-1"></i> وضع التعديل نشط</span>
            <span class="fw-bold text-dark small">كافة الخلايا والبنود مفعلة وجاهزة للتعديل الآن. بعد إجراء التعديلات، اضغط على زر "حفظ" في أسفل كل قسم لاعتمادها.</span>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-sm btn-outline-danger fw-bold rounded-pill px-3" onclick="disableSettingsEditMode(true)">
                <i class="fas fa-lock me-1"></i> إلغاء وإعادة القفل (وضع العرض)
            </button>
        </div>
    </div>

    <div class="tab-content settings-locked-mode" id="masterSettingsTabsContent">
        @include('settings.tabs.identity')
        @include('settings.tabs.actuarial-studies')
        @include('settings.tabs.subscriptions')
        @include('settings.tabs.benefits')
        @include('settings.tabs.loans')
        @include('settings.tabs.mappings')
        @include('settings.tabs.signers')
        @include('settings.tabs.terminologies')
        @include('settings.tabs.disbursement-letters')
    </div>
</div>

@include('settings.tabs.modals')

@include('settings.tabs.scripts')

@endsection
