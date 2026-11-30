@extends('layouts.app')

@section('title', 'تحصيل اشتراكات الجهات والإدارات')

@push('styles')
<style>
    .sub-input[readonly]:not([data-is-locked-by-system="1"]) {
        background-color: #f8f9fa;
        color: #212529;
        cursor: not-allowed;
        border-color: #e2e8f0;
    }
    .sub-input.is-editing {
        background-color: #ffffff !important;
        border-color: #0d6efd !important;
        box-shadow: 0 0 0 0.15rem rgba(13, 110, 253, 0.18) !important;
        cursor: text !important;
        font-weight: bold;
    }
    .sub-input[data-is-locked-by-system="1"] {
        background-color: #e9ecef !important;
        color: #6c757d !important;
        cursor: not-allowed;
    }
</style>
@endpush

@section('content')
<div class="container-fluid py-4" dir="{{ app()->getLocale() == 'ar' ? 'rtl' : 'ltr' }}">
    <!-- ترويسة الصفحة -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h2 class="fw-bold mb-1">
                <i class="fas fa-building-user text-primary me-2"></i>
                حافظة الاستقطاعات الشهرية للجهات والإدارات
            </h2>
            <p class="text-muted mb-0">
                إدخال، مراجعة، وتوريد الاشتراكات الشهرية على مستوى كل جهة وإدارة دفعة واحدة مع الترحيل المحاسبي المزدوج المعتمد
            </p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('subscriptions.annual_entity_report', array_merge(['year' => $year], !empty($entityIds) ? ['entity_ids' => $entityIds, 'submitted' => 1] : [])) }}" class="btn btn-outline-primary fw-bold shadow-sm">
                <i class="fas fa-calendar-alt me-1"></i> كشف الاستقطاعات السنوي للجهات
            </a>
            <a href="{{ route('subscriptions.index') }}" class="btn btn-outline-secondary fw-bold shadow-sm">
                <i class="fas fa-list me-1"></i> السجل العام للاشتراكات
            </a>
            @if(($departmentId || !empty($entityIds) || !empty($departmentIds)) && $members->isNotEmpty())
                <a href="{{ route('subscriptions.department_batch.export_template', array_merge(['year' => $year, 'month' => $month], $departmentId ? ['department_id' => $departmentId] : [], !empty($departmentIds) ? ['department_ids' => $departmentIds] : [], !empty($entityIds) ? ['entity_ids' => $entityIds] : [])) }}" class="btn btn-outline-success fw-bold shadow-sm">
                    <i class="fas fa-file-excel me-1"></i> تصدير الكشف (Excel)
                </a>
                <button type="button" class="btn btn-success fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#importExcelModal">
                    <i class="fas fa-file-import me-1"></i> استيراد من Excel
                </button>
            @endif
        </div>
    </div>

    <!-- رسائل التنبيه والنجاح -->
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
            <div class="fw-bold mb-1"><i class="fas fa-times-circle me-1"></i> يرجى معالجة الملاحظات التالية:</div>
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- بطاقة محددات الجهة والإدارة والشهر -->
    <div class="card shadow-sm border-0 mb-4 bg-white">
        <div class="card-header bg-dark text-white py-3 px-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <span class="fw-bold">
                <i class="fas fa-sliders-h text-warning me-2"></i> محددات البحث وتحميل كشف الاستقطاعات
            </span>
            <span class="badge bg-primary">نظام سند - الإدارة المالية</span>
        </div>
        <div class="card-body p-3 bg-light">
            <form action="{{ route('subscriptions.department_batch') }}" method="GET" id="filterForm">
                <div class="row g-3 align-items-end">
                    <!-- الجهة / المناطق (متعدد) -->
                    <div class="col-md-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label fw-bold small text-muted mb-0">
                                <i class="fas fa-landmark me-1 text-primary"></i> الجهة / المناطق (متعدد):
                            </label>
                            <div class="small">
                                <a href="javascript:void(0)" onclick="selectAllEntities()" class="text-primary text-decoration-none me-1" style="font-size: 0.72rem;">الكل</a>
                                <span class="text-muted">|</span>
                                <a href="javascript:void(0)" onclick="clearAllEntities()" class="text-secondary text-decoration-none ms-1" style="font-size: 0.72rem;">إلغاء</a>
                            </div>
                        </div>
                        <select name="entity_ids[]" id="entity_select" class="form-select form-select-sm select2 shadow-none" multiple data-placeholder="اختر جهة أو عدة جهات..." onchange="handleEntityChange()">
                            @foreach($entities as $entity)
                                <option value="{{ $entity->id }}" {{ in_array((int)$entity->id, $entityIds, true) ? 'selected' : '' }}>
                                    {{ $entity->name }} ({{ $entity->departments->count() }} إدارة)
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- الإدارة المعتمدة (اختياري - متعدد) -->
                    <div class="col-md-3">
                        <label class="form-label fw-bold small text-muted mb-1">
                            <i class="fas fa-sitemap me-1 text-primary"></i> الإدارة المعتمدة (اختياري):
                        </label>
                        <select name="department_ids[]" id="department_select" class="form-select form-select-sm select2 shadow-none" multiple data-placeholder="كافة الإدارات للجهات المحددة...">
                            @foreach($departments as $dept)
                                <option value="{{ $dept->id }}" data-entity-id="{{ $dept->entity_id }}" {{ in_array((int)$dept->id, $departmentIds, true) ? 'selected' : '' }}>
                                    {{ $dept->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- بحث سريع بالاسم أو الرقم القومي أو الكود -->
                    <div class="col-md-2">
                        <label class="form-label fw-bold small text-muted mb-1">
                            <i class="fas fa-search me-1 text-primary"></i> بحث بالعضو:
                        </label>
                        <input type="text" name="search" class="form-control form-control-sm shadow-none" placeholder="الاسم / القومي / الكود..." value="{{ $search ?? '' }}">
                    </div>

                    <!-- السنة -->
                    <div class="col-md-1">
                        <label class="form-label fw-bold small text-muted mb-1">
                            <i class="fas fa-calendar me-1 text-primary"></i> السنة:
                        </label>
                        <select name="year" class="form-select form-select-sm shadow-none">
                            @foreach($years as $y)
                                <option value="{{ $y }}" {{ (int)$year === (int)$y ? 'selected' : '' }}>{{ $y }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- الشهر -->
                    <div class="col-md-2">
                        <label class="form-label fw-bold small text-muted mb-1">
                            <i class="fas fa-calendar-alt me-1 text-primary"></i> شهر الاستقطاع:
                        </label>
                        <select name="month" class="form-select form-select-sm shadow-none">
                            @for($m = 1; $m <= 12; $m++)
                                <option value="{{ $m }}" {{ (int)$month === (int)$m ? 'selected' : '' }}>
                                    شهر {{ sprintf('%02d', $m) }} ({{ ['يناير','فبراير','مارس','أبريل','مايو','يونيو','يوليو','أغسطس','سبتمبر','أكتوبر','نوفمبر','ديسمبر'][$m-1] }})
                                </option>
                            @endfor
                        </select>
                    </div>

                    <!-- زر التحميل -->
                    <div class="col-md-1 d-grid">
                        <button type="submit" class="btn btn-primary btn-sm fw-bold shadow-sm" title="تحميل وعرض كشف الاستقطاعات">
                            <i class="fas fa-sync-alt me-1"></i> عرض
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    @php
        $displayTitle = 'كشف مجمع للاستقطاعات';
        if ($selectedDepartment) {
            $displayTitle = 'إدارة ' . $selectedDepartment->name;
        } elseif ($selectedEntity) {
            $displayTitle = 'جهة ' . $selectedEntity->name . ' (كافة الإدارات)';
        } elseif ($selectedEntities->isNotEmpty()) {
            $displayTitle = $selectedEntities->count() . ' جهات (' . $selectedEntities->pluck('name')->implode(' + ') . ')';
        } elseif ($selectedDepartments->isNotEmpty()) {
            $displayTitle = $selectedDepartments->count() . ' إدارات مختارة';
        }
    @endphp

    @if(($departmentId && $selectedDepartment) || !empty($entityIds) || !empty($departmentIds) || $members->isNotEmpty())
        <!-- كروت الإحصائيات الذكية للإدارة -->
        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="card border-0 shadow-sm bg-white border-start border-primary border-4">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <div class="text-muted small fw-bold">أعضاء الإدارة النشطين</div>
                                <div class="fs-4 fw-bold text-dark">{{ number_format($stats['total_members']) }} <span class="fs-6 text-muted">عضواً</span></div>
                            </div>
                            <div class="badge bg-primary-subtle text-primary p-3 rounded-circle">
                                <i class="fas fa-users fs-4"></i>
                            </div>
                        </div>
                        <div class="small text-muted mt-2">
                            <i class="fas fa-building text-secondary me-1"></i> {{ $displayTitle }}
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card border-0 shadow-sm bg-white border-start border-info border-4">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <div class="text-muted small fw-bold">إجمالي الأجور الوظيفية</div>
                                <div class="fs-4 fw-bold text-dark">{{ number_format($stats['total_salaries'], 2) }} <span class="fs-6 text-muted">ج.م</span></div>
                            </div>
                            <div class="badge bg-info-subtle text-info p-3 rounded-circle">
                                <i class="fas fa-money-bill-wave fs-4"></i>
                            </div>
                        </div>
                        <div class="small text-muted mt-2">
                            الاشتراك الأساسي المقدر: <strong>{{ number_format($stats['expected_base_subs'], 2) }} ج.م</strong>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card border-0 shadow-sm bg-white border-start border-success border-4">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <div class="text-muted small fw-bold">إجمالي المسدد دفترياً</div>
                                <div class="fs-4 fw-bold text-success">{{ number_format($stats['paid_total_subs'], 2) }} <span class="fs-6 text-muted">ج.م</span></div>
                            </div>
                            <div class="badge bg-success-subtle text-success p-3 rounded-circle">
                                <i class="fas fa-check-double fs-4"></i>
                            </div>
                        </div>
                        <div class="small text-muted mt-2">
                            عدد المسددين: <strong>{{ $stats['paid_members_count'] }}</strong> من {{ $stats['total_members'] }}
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card border-0 shadow-sm bg-white border-start border-warning border-4">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <div class="text-muted small fw-bold">المتبقي غير المسدد (الحافظة)</div>
                                <div class="fs-4 fw-bold text-warning">{{ number_format($stats['unpaid_total_subs'], 2) }} <span class="fs-6 text-muted">ج.م</span></div>
                            </div>
                            <div class="badge bg-warning-subtle text-warning p-3 rounded-circle">
                                <i class="fas fa-clock fs-4"></i>
                            </div>
                        </div>
                        <div class="small text-muted mt-2">
                            بانتظار الاعتماد والتوريد البنكي
                        </div>
                    </div>
                </div>
            </div>
        </div>

        @if($members->isEmpty())
            <div class="card border-0 shadow-sm text-center p-5 bg-white">
                <div class="mb-3">
                    <i class="fas fa-users-slash text-muted fa-4x"></i>
                </div>
                <h5 class="fw-bold text-dark">لا يوجد أعضاء مسجلين بهذه الإدارة / الجهات حالياً</h5>
                <p class="text-muted">لم يتم العثور على أعضاء نشطين في "{{ $displayTitle }}". يرجى التأكد من تسكين الأعضاء على الإدارات من شاشة شؤون الأعضاء.</p>
            </div>
        @else
            <!-- نموذج إدخال وحفظ المصفوفة -->
            <form action="{{ route('subscriptions.department_batch.save') }}" method="POST" id="batchMatrixForm">
                @csrf
                @if($departmentId)
                    <input type="hidden" name="department_id" value="{{ $departmentId }}">
                @endif
                @foreach($entityIds as $eid)
                    <input type="hidden" name="entity_ids[]" value="{{ $eid }}">
                @endforeach
                @foreach($departmentIds as $did)
                    <input type="hidden" name="department_ids[]" value="{{ $did }}">
                @endforeach
                <input type="hidden" name="year" value="{{ $year }}">
                <input type="hidden" name="month" value="{{ $month }}">
                @if($search)
                    <input type="hidden" name="search" value="{{ $search }}">
                @endif

                <!-- شريط أدوات الجدول السريعة ووضع التعديل المحمي -->
                <div class="card shadow-sm border-0 mb-3 bg-white">
                    <div class="card-body p-2 d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <span class="badge bg-dark py-2 px-3 font-monospace">
                                شهر {{ sprintf('%02d', $month) }} / {{ $year }} - {{ $displayTitle }}
                            </span>

                            <!-- شارة وضع العرض الآمن المحمي -->
                            <span id="batchModeBadge" class="badge bg-secondary-subtle text-secondary border py-2 px-3 fw-bold" title="الجدول في وضع القراءة فقط، لا يمكن تعديل الأرقام إلا بعد تفعيل التعديل">
                                <i class="fas fa-lock text-muted me-1"></i> وضع العرض الآمن (محمي)
                            </span>

                            <button type="button" class="btn btn-sm btn-outline-primary fw-bold" id="btnAutoCalcBase" onclick="autoCalculateAllBaseSubscriptions()">
                                <i class="fas fa-magic me-1"></i> احتساب تلقائي للاشتراك الأساسي (10%)
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-danger fw-bold" id="btnClearVariables" onclick="clearAllVariableInputs()">
                                <i class="fas fa-eraser me-1"></i> تصفير المتغيرات
                            </button>
                        </div>

                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <!-- زر تفعيل وضع التعديل (محمي بنمط كشف الحساب) -->
                            <button type="button" class="btn btn-primary fw-bold shadow-sm" id="btnEnableBatchEdit" onclick="enableBatchEditMode()" title="تفعيل وضع التعديل وإتاحة كتابة المبالغ لكافة أعضاء الإدارة">
                                <i class="fas fa-edit me-1"></i> ✏️ تفعيل التعديلات
                            </button>

                            <!-- أزرار الحفظ والإلغاء (مخفية افتراضياً في وضع العرض المحمي) -->
                            <button type="submit" class="btn btn-success fw-bold shadow-sm d-none" id="btnSaveBatch" title="تأكيد وحفظ كافة التعديلات المدخلة">
                                <i class="fas fa-save me-1"></i> 💾 حفظ التعديلات
                            </button>
                            <button type="button" class="btn btn-outline-danger fw-bold shadow-sm d-none" id="btnCancelBatch" onclick="cancelBatchEditMode()" title="إلغاء التعديلات والتراجع عن أي تغييرات">
                                <i class="fas fa-times me-1"></i> ❌ إلغاء التراجع
                            </button>

                            @if($stats['unpaid_total_subs'] > 0 || $stats['entered_total_subs'] > 0)
                                <button type="button" class="btn btn-outline-success fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#postPaymentModal">
                                    <i class="fas fa-check-circle me-1"></i> اعتماد التوريد وترحيل القيد المحاسبي
                                </button>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- شريط تنبيه وضع التعديل النشط -->
                <div id="batchEditModeBanner" class="alert alert-warning py-2 px-3 fw-bold shadow-sm d-none mb-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div>
                        <i class="fas fa-exclamation-triangle text-dark me-2"></i>
                        <span>وضع التعديل نشط الآن — يمكنك تعديل مبالغ الاستقطاعات لكافة الأعضاء أو استخدام الاحتساب التلقائي.</span>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-sm btn-success fw-bold">
                            <i class="fas fa-save me-1"></i> حفظ كافة التعديلات الآن
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-dark fw-bold" onclick="cancelBatchEditMode()">
                            <i class="fas fa-times me-1"></i> إلغاء التراجع
                        </button>
                    </div>
                </div>

                <!-- جدول مصفوفة الإدخال الشبكي السريع -->
                <div class="card shadow-sm border-0 mb-4 bg-white">
                    <div class="table-responsive" style="max-height: 650px;">
                        <table class="table table-bordered table-hover align-middle mb-0 text-center small" id="departmentMatrixTable">
                            <thead class="table-dark sticky-top" style="z-index: 10;">
                                <tr>
                                    <th rowspan="2" class="align-middle" style="min-width: 50px;">#</th>
                                    <th rowspan="2" class="align-middle" style="min-width: 80px;">كود العضو</th>
                                    <th rowspan="2" class="align-middle text-start" style="min-width: 180px;">اسم العضو</th>
                                    <th rowspan="2" class="align-middle" style="min-width: 140px;">الجهة / الإدارة</th>
                                    <th rowspan="2" class="align-middle" style="min-width: 130px;">الرقم القومي</th>
                                    <th rowspan="2" class="align-middle" style="min-width: 100px;">الأجر الوظيفي</th>
                                    <th rowspan="2" class="align-middle" style="min-width: 70px;">النسبة</th>
                                    <th colspan="2" class="bg-primary text-white border-bottom-0">الاشتراكات الثابتة</th>
                                    <th colspan="11" class="bg-secondary text-white border-bottom-0">الاشتراكات المتغيرة (المكملة)</th>
                                    <th rowspan="2" class="align-middle bg-dark text-white fw-bold" style="min-width: 130px;">إجمالي الاستقطاع</th>
                                    <th rowspan="2" class="align-middle" style="min-width: 100px;">الحالة</th>
                                </tr>
                                <tr>
                                    <!-- الثابتة -->
                                    <th class="bg-primary-subtle text-dark" style="min-width: 110px;">المرتب الأساسي</th>
                                    <th class="bg-primary-subtle text-dark" style="min-width: 100px;">اشتراك جديد</th>
                                    <!-- المتغيرة -->
                                    <th class="bg-light text-dark" style="min-width: 100px;">المرتب المتغير</th>
                                    <th class="bg-light text-dark" style="min-width: 90px;">الحوافز</th>
                                    <th class="bg-light text-dark" style="min-width: 90px;">الدفعة</th>
                                    <th class="bg-light text-dark" style="min-width: 90px;">السهر</th>
                                    <th class="bg-light text-dark" style="min-width: 95px;">حافز الوزير</th>
                                    <th class="bg-light text-dark" style="min-width: 105px;">حافز المهندسين</th>
                                    <th class="bg-light text-dark" style="min-width: 90px;">مكافآت</th>
                                    <th class="bg-light text-dark" style="min-width: 85px;">متغير 1</th>
                                    <th class="bg-light text-dark" style="min-width: 85px;">متغير 2</th>
                                    <th class="bg-light text-dark" style="min-width: 85px;">متغير 3</th>
                                    <th class="bg-light text-dark" style="min-width: 85px;">متغير 4</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($members as $index => $member)
                                    @php
                                        $isOnLeave = in_array($member->id, $unpaidLeaveMemberIds, true);
                                        $memberSubs = $existingSubscriptions->get($member->id, collect());
                                        $salary = (float) ($member->activeSalaryAsOf(Carbon\Carbon::create($year, $month, 1)) ?? $member->basic_salary ?? 0);
                                        $rate = (float) ($member->subscriptionEnrollment?->age_rate_percentage ?? $member->deduction_percentage ?? 10.0);
                                        $isAnyPaid = $memberSubs->where('is_paid', true)->isNotEmpty();
                                    @endphp
                                    <tr id="member_row_{{ $member->id }}" class="{{ $isOnLeave ? 'table-secondary opacity-75' : '' }}">
                                        <td>{{ $index + 1 }}</td>
                                        <td class="font-monospace fw-bold">{{ $member->code ?: $member->id }}</td>
                                        <td class="text-start">
                                            <a href="{{ route('members.statement', $member->id) }}#tab_subscriptions" target="_blank" class="fw-bold text-decoration-none text-dark">
                                                {{ $member->name }}
                                            </a>
                                            @if($isOnLeave)
                                                <span class="badge bg-danger ms-1" title="العضو في إجازة بدون مرتب - تحظر الاستقطاعات الدورية">إجازة بدون مرتب</span>
                                            @endif
                                        </td>
                                        <td class="small">
                                            <span class="badge bg-light text-dark border">{{ $member->entity?->name ?? '---' }}</span>
                                            @if($member->departmentModel)
                                                <div class="text-muted" style="font-size: 0.72rem;">{{ $member->departmentModel->name }}</div>
                                            @endif
                                        </td>
                                        <td class="font-monospace small text-muted">{{ $member->national_id }}</td>
                                        <td class="font-monospace" data-salary="{{ $salary }}">{{ number_format($salary, 2) }}</td>
                                        <td class="font-monospace" data-rate="{{ $rate }}">{{ $rate }}%</td>

                                        <!-- المرتب الأساسي (detail_id: 1) -->
                                        @php
                                            $baseSub = $memberSubs->get(1);
                                            $baseAmount = $baseSub ? (float)$baseSub->subscription_amount : null;
                                            $baseLocked = $isOnLeave || ($baseSub && $baseSub->is_paid);
                                        @endphp
                                        <td class="bg-primary-subtle p-1">
                                            <input type="number" step="0.01" min="0" 
                                                   name="members[{{ $member->id }}][items][1]" 
                                                   class="form-control form-control-sm text-center font-monospace sub-input base-sub-input" 
                                                   data-member-id="{{ $member->id }}"
                                                   data-detail-id="1"
                                                   data-original="{{ $baseAmount !== null ? number_format($baseAmount, 2, '.', '') : '' }}"
                                                   data-is-locked-by-system="{{ $baseLocked ? '1' : '0' }}"
                                                   value="{{ $baseAmount !== null ? number_format($baseAmount, 2, '.', '') : '' }}" 
                                                   placeholder="0.00"
                                                   readonly>
                                        </td>

                                        <!-- اشتراك جديد (detail_id: 2) -->
                                        @php
                                            $newSub = $memberSubs->get(2);
                                            $newAmount = $newSub ? (float)$newSub->subscription_amount : null;
                                            $newLocked = $isOnLeave || ($newSub && $newSub->is_paid);
                                        @endphp
                                        <td class="p-1">
                                            <input type="number" step="0.01" min="0" 
                                                   name="members[{{ $member->id }}][items][2]" 
                                                   class="form-control form-control-sm text-center font-monospace sub-input" 
                                                   data-member-id="{{ $member->id }}"
                                                   data-detail-id="2"
                                                   data-original="{{ $newAmount !== null ? number_format($newAmount, 2, '.', '') : '' }}"
                                                   data-is-locked-by-system="{{ $newLocked ? '1' : '0' }}"
                                                   value="{{ $newAmount !== null ? number_format($newAmount, 2, '.', '') : '' }}" 
                                                   placeholder="0.00"
                                                   readonly>
                                        </td>

                                        <!-- المتغيرات (5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15) -->
                                        @foreach([5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15] as $varDetailId)
                                            @php
                                                $varSub = $memberSubs->get($varDetailId);
                                                $varAmount = $varSub ? (float)$varSub->subscription_amount : null;
                                                $varLocked = $isOnLeave || ($varSub && $varSub->is_paid);
                                            @endphp
                                            <td class="p-1">
                                                <input type="number" step="0.01" min="0" 
                                                       name="members[{{ $member->id }}][items][{{ $varDetailId }}]" 
                                                       class="form-control form-control-sm text-center font-monospace sub-input" 
                                                       data-member-id="{{ $member->id }}"
                                                       data-detail-id="{{ $varDetailId }}"
                                                       data-original="{{ $varAmount !== null ? number_format($varAmount, 2, '.', '') : '' }}"
                                                       data-is-locked-by-system="{{ $varLocked ? '1' : '0' }}"
                                                       value="{{ $varAmount !== null ? number_format($varAmount, 2, '.', '') : '' }}" 
                                                       placeholder="-"
                                                       readonly>
                                            </td>
                                        @endforeach

                                        <!-- إجمالي العضو -->
                                        <td class="bg-light fw-bold font-monospace text-primary member-row-total" id="row_total_{{ $member->id }}">
                                            0.00
                                        </td>

                                        <!-- حالة السداد -->
                                        <td>
                                            @if($isOnLeave)
                                                <span class="badge bg-secondary">موقوف (إجازة)</span>
                                            @elseif($isAnyPaid)
                                                <span class="badge bg-success"><i class="fas fa-check me-1"></i> مسدد</span>
                                            @else
                                                <span class="badge bg-warning text-dark">غير مسدد</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="table-dark sticky-bottom" style="z-index: 10;">
                                <tr class="fw-bold">
                                    <td colspan="7" class="text-end">الإجمالي العام للحافظة:</td>
                                    <td id="col_total_1" class="font-monospace text-warning">0.00</td>
                                    <td id="col_total_2" class="font-monospace text-warning">0.00</td>
                                    <td id="col_total_5" class="font-monospace text-warning">0.00</td>
                                    <td id="col_total_6" class="font-monospace text-warning">0.00</td>
                                    <td id="col_total_7" class="font-monospace text-warning">0.00</td>
                                    <td id="col_total_8" class="font-monospace text-warning">0.00</td>
                                    <td id="col_total_9" class="font-monospace text-warning">0.00</td>
                                    <td id="col_total_10" class="font-monospace text-warning">0.00</td>
                                    <td id="col_total_11" class="font-monospace text-warning">0.00</td>
                                    <td id="col_total_12" class="font-monospace text-warning">0.00</td>
                                    <td id="col_total_13" class="font-monospace text-warning">0.00</td>
                                    <td id="col_total_14" class="font-monospace text-warning">0.00</td>
                                    <td id="col_total_15" class="font-monospace text-warning">0.00</td>
                                    <td id="grand_total_cell" class="font-monospace fs-6 text-warning bg-black">0.00</td>
                                    <td>ج.م</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </form>

            <!-- نافذة اعتماد السداد وترحيل القيد المحاسبي وسند القبض -->
            <div class="modal fade" id="postPaymentModal" tabindex="-1" aria-labelledby="postPaymentModalLabel" aria-hidden="true">
                <div class="modal-dialog modal-lg">
                    <form action="{{ route('subscriptions.department_batch.post_payment') }}" method="POST">
                        @csrf
                        @if($departmentId)
                            <input type="hidden" name="department_id" value="{{ $departmentId }}">
                        @endif
                        @foreach($entityIds as $eid)
                            <input type="hidden" name="entity_ids[]" value="{{ $eid }}">
                        @endforeach
                        @foreach($departmentIds as $did)
                            <input type="hidden" name="department_ids[]" value="{{ $did }}">
                        @endforeach
                        <input type="hidden" name="year" value="{{ $year }}">
                        <input type="hidden" name="month" value="{{ $month }}">

                        <div class="modal-content border-0 shadow">
                            <div class="modal-header bg-success text-white">
                                <h5 class="modal-title fw-bold" id="postPaymentModalLabel">
                                    <i class="fas fa-file-invoice-dollar me-2"></i>
                                    اعتماد توريد اشتراكات شهر {{ $month }} / {{ $year }} - {{ $displayTitle }}
                                </h5>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body p-4">
                                <div class="alert alert-info border-0 shadow-sm mb-4">
                                    <i class="fas fa-info-circle me-1"></i>
                                    سيتم إصدار <strong>سند قبض رسمي</strong> وترحيل <strong>قيد يومية عامة مزدوج ومتوازن</strong> وتحديث كافة البنود غير المسددة لتصبح مسددة ومقيدة دفترياً.
                                </div>

                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label fw-bold small">طريقة التوريد / السداد:</label>
                                        <select name="payment_method" class="form-select shadow-none" required>
                                            <option value="cheque">شيك مصرفي وارد من الجهة</option>
                                            <option value="bank_transfer">تحويل بنكي / أمر دفع إلكتروني</option>
                                            <option value="cash">نقداً بخزينة الصندوق</option>
                                            <option value="payroll_deduction">استقطاع كشف مرتبات حكومي</option>
                                        </select>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label fw-bold small">تاريخ التوريد والسداد:</label>
                                        <input type="date" name="pay_date" class="form-control shadow-none" value="{{ date('Y-m-d') }}" required>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label fw-bold small">رقم الحافظة / رقم الشيك / أمر الدفع:</label>
                                        <input type="text" name="remittance_reference" class="form-control shadow-none" placeholder="مثال: شيك 99482 / حافظة 104" required>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label fw-bold small">المبلغ المورد فعلياً (ج.م):</label>
                                        <input type="number" step="0.01" name="remitted_amount" id="remitted_amount_input" class="form-control shadow-none font-monospace fw-bold" placeholder="0.00">
                                        <div class="small text-muted mt-1">
                                            المبلغ الإجمالي غير المسدد بالكشف: <strong id="modal_unpaid_total">{{ number_format($stats['unpaid_total_subs'], 2) }}</strong> ج.م
                                        </div>
                                    </div>

                                    <div class="col-12">
                                        <label class="form-label fw-bold small">ملاحظات وبيان التوريد:</label>
                                        <textarea name="notes" rows="2" class="form-control shadow-none" placeholder="بيان استقطاعات شهر {{ $month }} / {{ $year }}"></textarea>
                                    </div>
                                </div>
                            </div>
                            <div class="modal-footer bg-light">
                                <button type="button" class="btn btn-secondary fw-bold" data-bs-dismiss="modal">إلغاء</button>
                                <button type="submit" class="btn btn-success fw-bold px-4">
                                    <i class="fas fa-check-double me-1"></i> اعتماد التوريد وترحيل القيد فورياً
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- نافذة استيراد من إكسيل -->
            <div class="modal fade" id="importExcelModal" tabindex="-1" aria-labelledby="importExcelModalLabel" aria-hidden="true">
                <div class="modal-dialog">
                    <form action="{{ route('subscriptions.department_batch.import_excel') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        @if($departmentId)
                            <input type="hidden" name="department_id" value="{{ $departmentId }}">
                        @endif
                        @foreach($entityIds as $eid)
                            <input type="hidden" name="entity_ids[]" value="{{ $eid }}">
                        @endforeach
                        @foreach($departmentIds as $did)
                            <input type="hidden" name="department_ids[]" value="{{ $did }}">
                        @endforeach
                        <input type="hidden" name="year" value="{{ $year }}">
                        <input type="hidden" name="month" value="{{ $month }}">

                        <div class="modal-content border-0 shadow">
                            <div class="modal-header bg-dark text-white">
                                <h5 class="modal-title fw-bold" id="importExcelModalLabel">
                                    <i class="fas fa-file-excel text-success me-2"></i>
                                    استيراد كشف إكسيل - {{ $displayTitle }}
                                </h5>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body p-4">
                                <p class="text-muted small">
                                    يرجى اختيار ملف الإكسيل المعبأ استناداً للقالب الرسمي الصادر من النظام لشهر <strong>{{ $month }} / {{ $year }}</strong>.
                                </p>
                                <div class="mb-3">
                                    <label class="form-label fw-bold small">اختر ملف Excel (.xlsx, .xls, .csv):</label>
                                    <input type="file" name="excel_file" class="form-control" accept=".xlsx,.xls,.csv" required>
                                </div>
                            </div>
                            <div class="modal-footer bg-light">
                                <button type="button" class="btn btn-secondary fw-bold" data-bs-dismiss="modal">إلغاء</button>
                                <button type="submit" class="btn btn-primary fw-bold">
                                    <i class="fas fa-upload me-1"></i> بدء الاستيراد والدمج
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    @endif
</div>

@push('scripts')
<script>
    const allDepartments = {!! json_encode($departments->map(fn($d) => ['id' => (string)$d->id, 'name' => $d->name, 'entity_id' => (string)$d->entity_id])->values(), JSON_UNESCAPED_UNICODE) !!};

    function handleEntityChange() {
        const entitySelect = document.getElementById('entity_select');
        const deptSelect = document.getElementById('department_select');
        if (!entitySelect || !deptSelect) return;

        const selectedEntityIds = Array.from(entitySelect.selectedOptions).map(opt => String(opt.value)).filter(v => v !== '');
        const currentSelectedDeptIds = Array.from(deptSelect.selectedOptions).map(opt => String(opt.value));

        deptSelect.innerHTML = '';

        let filtered = allDepartments;
        if (selectedEntityIds.length > 0) {
            filtered = allDepartments.filter(d => selectedEntityIds.includes(String(d.entity_id)));
        }

        filtered.forEach(d => {
            const isSelected = currentSelectedDeptIds.includes(String(d.id));
            const opt = new Option(d.name, d.id, false, isSelected);
            deptSelect.appendChild(opt);
        });

        if (typeof $ !== 'undefined' && $(deptSelect).hasClass('select2-hidden-accessible')) {
            $(deptSelect).trigger('change.select2');
        }
    }

    function selectAllEntities() {
        const entitySelect = document.getElementById('entity_select');
        if (!entitySelect) return;
        Array.from(entitySelect.options).forEach(opt => opt.selected = true);
        handleEntityChange();
        if (typeof $ !== 'undefined' && $(entitySelect).hasClass('select2-hidden-accessible')) {
            $(entitySelect).trigger('change.select2');
        }
    }

    function clearAllEntities() {
        const entitySelect = document.getElementById('entity_select');
        if (!entitySelect) return;
        Array.from(entitySelect.options).forEach(opt => opt.selected = false);
        handleEntityChange();
        if (typeof $ !== 'undefined' && $(entitySelect).hasClass('select2-hidden-accessible')) {
            $(entitySelect).trigger('change.select2');
        }
    }

    // حساب إجمالي كل صف وإجمالي كل عمود لحظياً
    function recalculateMatrixTotals() {
        const rows = document.querySelectorAll('#departmentMatrixTable tbody tr');
        let colTotals = {
            1: 0, 2: 0, 5: 0, 6: 0, 7: 0, 8: 0, 9: 0, 10: 0, 11: 0, 12: 0, 13: 0, 14: 0, 15: 0
        };
        let grandTotal = 0;

        rows.forEach(row => {
            const memberId = row.id.replace('member_row_', '');
            const inputs = row.querySelectorAll('.sub-input');
            let rowTotal = 0;

            inputs.forEach(input => {
                const val = parseFloat(input.value) || 0;
                const detailId = parseInt(input.dataset.detailId);
                rowTotal += val;

                if (colTotals.hasOwnProperty(detailId)) {
                    colTotals[detailId] += val;
                }
            });

            const rowTotalCell = document.getElementById(`row_total_${memberId}`);
            if (rowTotalCell) {
                rowTotalCell.textContent = rowTotal.toFixed(2);
            }
            grandTotal += rowTotal;
        });

        // تحديث خلايا التذييل
        for (const detailId in colTotals) {
            const cell = document.getElementById(`col_total_${detailId}`);
            if (cell) {
                cell.textContent = colTotals[detailId].toFixed(2);
            }
        }

        const grandCell = document.getElementById('grand_total_cell');
        if (grandCell) {
            grandCell.textContent = grandTotal.toFixed(2);
        }

        const modalUnpaid = document.getElementById('modal_unpaid_total');
        if (modalUnpaid) {
            modalUnpaid.textContent = grandTotal.toFixed(2);
        }
        const remittedInput = document.getElementById('remitted_amount_input');
        if (remittedInput && !remittedInput.value) {
            remittedInput.value = grandTotal.toFixed(2);
        }
    }

    let isBatchEditMode = false;

    // تفعيل وضع التعديل للجدول بالكامل (نمط كشف الحساب)
    function enableBatchEditMode() {
        isBatchEditMode = true;

        const inputs = document.querySelectorAll('.sub-input');
        inputs.forEach(input => {
            if (input.getAttribute('data-is-locked-by-system') === '0') {
                input.readOnly = false;
                input.classList.add('is-editing');
            }
        });

        // تبديل الأزرار والشارات
        document.getElementById('btnEnableBatchEdit')?.classList.add('d-none');
        document.getElementById('btnSaveBatch')?.classList.remove('d-none');
        document.getElementById('btnCancelBatch')?.classList.remove('d-none');
        document.getElementById('batchEditModeBanner')?.classList.remove('d-none');

        const badge = document.getElementById('batchModeBadge');
        if (badge) {
            badge.className = 'badge bg-warning text-dark border py-2 px-3 fw-bold shadow-sm';
            badge.innerHTML = '<i class="fas fa-unlock me-1"></i> وضع التعديل نشط';
        }
    }

    // إلغاء وضع التعديل والتراجع عن كافة التغييرات
    function cancelBatchEditMode() {
        const inputs = document.querySelectorAll('.sub-input');
        let hasChanges = false;

        inputs.forEach(input => {
            const original = input.getAttribute('data-original') ?? '';
            if (input.value !== original) {
                hasChanges = true;
            }
        });

        if (hasChanges) {
            if (!confirm('هل أنت متأكد من إلغاء التعديلات والتراجع عن كافة التغييرات واستعادة القيم السابقة؟')) {
                return;
            }
        }

        // استعادة القيم الأصلية وقفل الحقول
        inputs.forEach(input => {
            input.value = input.getAttribute('data-original') ?? '';
            input.readOnly = true;
            input.classList.remove('is-editing');
        });

        isBatchEditMode = false;

        // إعادة ضبط الأزرار والشارات
        document.getElementById('btnEnableBatchEdit')?.classList.remove('d-none');
        document.getElementById('btnSaveBatch')?.classList.add('d-none');
        document.getElementById('btnCancelBatch')?.classList.add('d-none');
        document.getElementById('batchEditModeBanner')?.classList.add('d-none');

        const badge = document.getElementById('batchModeBadge');
        if (badge) {
            badge.className = 'badge bg-secondary-subtle text-secondary border py-2 px-3 fw-bold';
            badge.innerHTML = '<i class="fas fa-lock text-muted me-1"></i> وضع العرض الآمن (محمي)';
        }

        recalculateMatrixTotals();
    }

    // احتساب تلقائي للاشتراك الأساسي (الراتب × النسبة / 100)
    function autoCalculateAllBaseSubscriptions() {
        if (!isBatchEditMode) {
            if (confirm('لتنفيذ الاحتساب التلقائي، يجب تفعيل وضع التعديل أولاً.\nهل ترغب في تفعيل وضع التعديل الآن؟')) {
                enableBatchEditMode();
            } else {
                return;
            }
        }

        const rows = document.querySelectorAll('#departmentMatrixTable tbody tr');
        rows.forEach(row => {
            if (row.classList.contains('table-secondary')) return; // تجاوز الإجازات بدون مرتب

            const salaryCell = row.querySelector('[data-salary]');
            const rateCell = row.querySelector('[data-rate]');
            const baseInput = row.querySelector('.base-sub-input');

            if (salaryCell && rateCell && baseInput && !baseInput.readOnly) {
                const salary = parseFloat(salaryCell.dataset.salary) || 0;
                const rate = parseFloat(rateCell.dataset.rate) || 10;
                const calculated = (salary * rate) / 100;
                baseInput.value = calculated.toFixed(2);
            }
        });

        recalculateMatrixTotals();
    }

    // تصفير مدخلات المتغيرات
    function clearAllVariableInputs() {
        if (!isBatchEditMode) {
            if (confirm('لتصفير بنود المتغيرات، يجب تفعيل وضع التعديل أولاً.\nهل ترغب في تفعيل وضع التعديل الآن؟')) {
                enableBatchEditMode();
            } else {
                return;
            }
        }

        if (!confirm('هل أنت متأكد من رغبتك في تصفير حقول المتغيرات لكافة الأعضاء؟')) return;

        const inputs = document.querySelectorAll('.sub-input:not(.base-sub-input)');
        inputs.forEach(input => {
            if (!input.readOnly) {
                input.value = '';
            }
        });

        recalculateMatrixTotals();
    }

    document.addEventListener('DOMContentLoaded', function() {
        // الاستماع لتغييرات المدخلات
        const table = document.getElementById('departmentMatrixTable');
        if (table) {
            table.addEventListener('input', function(e) {
                if (e.target.classList.contains('sub-input')) {
                    recalculateMatrixTotals();
                }
            });

            // حساب أولي
            recalculateMatrixTotals();
        }

        // تهيئة select2 وتحديث القوائم المنسدلة عند التحميل
        if (typeof $ !== 'undefined' && $('.select2').length) {
            $('.select2').select2({
                dir: 'rtl',
                width: '100%',
                allowClear: true
            });
        }
    });
</script>
@endpush
@endsection
