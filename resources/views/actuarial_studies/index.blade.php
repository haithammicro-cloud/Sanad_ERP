@extends('layouts.app')

@section('content')
<div class="container-fluid px-3 px-md-4 py-3" dir="rtl">

    <!-- شريط العنوان والمسار والتنقل -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3 bg-white p-3 rounded-4 shadow-sm border">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="fs-3">📜</span>
                <h4 class="fw-bold mb-0 text-dark">سجل اللوائح والدراسات الاكتوارية (1994 - 2026)</h4>
            </div>
            <p class="text-muted small mb-0">
                الحزم اللائحية والتنظيمية المستقلة لـ {{ fund_name() }} ({{ fund_decree() }}) • تتيح الصرف العادل لأي عضو وفق تاريخ إنهاء خدمته الفعلي.
            </p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('settings.index') }}" class="btn btn-outline-secondary px-3 fw-bold rounded-pill">
                <i class="fas fa-cog me-1"></i> الإعدادات العامة
            </a>
            <button type="button" class="btn btn-primary px-3 fw-bold rounded-pill shadow-sm" data-bs-toggle="modal" data-bs-target="#newStudyModal">
                <i class="fas fa-plus-circle me-1"></i> تسجيل دراسة / لائحة جديدة
            </button>
        </div>
    </div>

    <!-- بطاقات الإحصائيات والمؤشرات التنظيمية -->
    <div class="row g-3 mb-4">
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm rounded-4 h-100 bg-white">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="p-3 rounded-circle bg-primary bg-opacity-10 text-primary fs-3">
                        📚
                    </div>
                    <div>
                        <div class="text-muted small fw-bold">إجمالي الدراسات المعتمدة</div>
                        <h3 class="fw-bolder mb-0 text-dark">{{ $totalStudiesCount }} <small class="fs-6 text-muted">دراسة</small></h3>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm rounded-4 h-100 bg-white border-start border-4 border-success">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="p-3 rounded-circle bg-success bg-opacity-10 text-success fs-3">
                        ⚖️
                    </div>
                    <div>
                        <div class="text-muted small fw-bold">اللائحة السارية حالياً</div>
                        <h6 class="fw-bolder mb-0 text-success">{{ $activeStudy?->study_name ?? 'لائحة 2026' }}</h6>
                        <small class="text-muted" style="font-size: 0.75rem;">من {{ optional($activeStudy?->effective_from)->format('Y/m/d') }} حتى الآن</small>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm rounded-4 h-100 bg-white">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="p-3 rounded-circle bg-warning bg-opacity-10 text-warning fs-3">
                        ⏳
                    </div>
                    <div>
                        <div class="text-muted small fw-bold">التغطية التاريخية للأعضاء</div>
                        <h5 class="fw-bolder mb-0 text-dark">1994 ◄ 2026</h5>
                        <small class="text-muted" style="font-size: 0.75rem;">32 عاماً من الحوكمة التأمينية</small>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm rounded-4 h-100 bg-white">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="p-3 rounded-circle bg-info bg-opacity-10 text-info fs-3">
                        🎯
                    </div>
                    <div>
                        <div class="text-muted small fw-bold">محرك الاحتساب الذكي</div>
                        <h6 class="fw-bolder mb-0 text-info">سفر تلقائي عبر الزمن</h6>
                        <small class="text-muted" style="font-size: 0.75rem;">مطابقة الحزمة حسب تاريخ الخروج</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show rounded-4 shadow-sm border-0 d-flex align-items-center gap-2 mb-4" role="alert">
            <i class="fas fa-check-circle fs-5"></i>
            <div>{{ session('success') }}</div>
            <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show rounded-4 shadow-sm border-0 d-flex align-items-center gap-2 mb-4" role="alert">
            <i class="fas fa-exclamation-triangle fs-5"></i>
            <div>{{ session('error') }}</div>
            <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- بطاقة البحث والفلترة والجدول الرئيسي -->
    <div class="card border-0 shadow-sm rounded-4 mb-4 bg-white overflow-hidden">
        <div class="card-header bg-white border-bottom py-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div class="d-flex align-items-center gap-2">
                <span class="fs-5">📋</span>
                <h5 class="fw-bold mb-0 text-dark">قائمة اللوائح والدراسات الاكتوارية الـ 14</h5>
                <span class="badge bg-secondary rounded-pill px-2 py-1 ms-2">{{ $studies->count() }} مسجلة</span>
            </div>

            <!-- محرك بحث بالدراسة -->
            <form action="{{ route('actuarial_studies.index') }}" method="GET" class="d-flex align-items-center gap-2">
                <div class="input-group input-group-sm" style="max-width: 280px;">
                    <span class="input-group-text bg-light border-end-0"><i class="fas fa-search text-muted"></i></span>
                    <input type="text" name="search" class="form-control border-start-0" placeholder="بحث باسم الدراسة أو الأجر..." value="{{ request('search') }}">
                </div>
                <div class="input-group input-group-sm" style="width: 120px;">
                    <input type="number" name="year" class="form-control" placeholder="السنة..." value="{{ request('year') }}">
                </div>
                <button type="submit" class="btn btn-sm btn-dark px-3 fw-bold rounded-pill">تصفية</button>
                @if(request()->hasAny(['search', 'year']))
                    <a href="{{ route('actuarial_studies.index') }}" class="btn btn-sm btn-outline-secondary rounded-pill">إلغاء</a>
                @endif
            </form>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-striped align-middle mb-0 text-center" style="font-size: 0.88rem;">
                    <thead class="table-dark text-white text-nowrap">
                        <tr>
                            <th style="width: 50px;">رقم</th>
                            <th style="width: 160px;">فترة السريان</th>
                            <th class="text-start">مسمى الدراسة / اللائحة</th>
                            <th class="text-start">الأجر المعتمد وقواعد تصعيده</th>
                            <th>معاملات الميزة</th>
                            <th>نظام القروض</th>
                            <th>الإعارات والإجازات</th>
                            <th>الاستقالة</th>
                            <th style="width: 140px;">الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($studies as $study)
                        <tr class="{{ (!$study->effective_to && $study->is_active) ? 'table-success bg-opacity-25' : '' }}">
                            <td class="fw-bold fs-6">{{ $study->study_number }}</td>
                            <td>
                                <div class="fw-bold text-success">{{ $study->effective_from->format('Y/m/d') }}</div>
                                <div class="text-muted small">
                                    {{ $study->effective_to ? 'إلى: ' . $study->effective_to->format('Y/m/d') : 'سارية ومفتوحة' }}
                                </div>
                                @if(!$study->effective_to && $study->is_active)
                                    <span class="badge bg-success rounded-pill px-2 py-1 mt-1">● اللائحة الحالية</span>
                                @endif
                            </td>
                            <td class="text-start">
                                <a href="{{ route('actuarial_studies.show', $study->id) }}" class="fw-bold text-primary text-decoration-none fs-6">
                                    {{ $study->study_name }}
                                </a>
                                @if($study->notes)
                                    <div class="small text-muted text-truncate" style="max-width: 250px;" title="{{ $study->notes }}">
                                        {{ $study->notes }}
                                    </div>
                                @endif
                            </td>
                            <td class="text-start">
                                <div class="fw-bold text-dark">
                                    {{ $study->salary_type == 'basic' ? '📌 المرتب الأساسي' : '💼 الأجر الوظيفي' }}
                                    @if($study->reference_salary_date)
                                        <span class="text-muted small">({{ $study->reference_salary_date->format('Y/m/d') }})</span>
                                    @endif
                                </div>
                                @if($study->annual_escalation_rate > 0)
                                    <div class="small text-danger fw-bold mt-1">
                                        <i class="fas fa-chart-line me-1"></i> +{{ $study->annual_escalation_rate }}% سنوياً من {{ optional($study->escalation_start_date)->format('Y/m/d') }}
                                    </div>
                                @else
                                    <div class="small text-muted">بدون تصعيد سنوي</div>
                                @endif
                            </td>
                            <td>
                                <div class="d-flex flex-column gap-1 align-items-center">
                                    <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 px-2 py-1">
                                        فعلي: {{ $study->actual_service_factor }} شهر
                                    </span>
                                    <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25 px-2 py-1">
                                        سابق: {{ $study->credited_service_factor }} شهر
                                    </span>
                                </div>
                            </td>
                            <td>
                                <div class="d-flex flex-column gap-1 align-items-center">
                                    <span class="badge bg-info bg-opacity-10 text-dark border px-2 py-1">
                                        سقف: {{ $study->max_loan_percentage_of_contributions ?? 75 }}%
                                    </span>
                                    <span class="badge bg-warning bg-opacity-10 text-dark border px-2 py-1">
                                        فائدة: {{ $study->loan_interest_rate ?? 12.5 }}%
                                    </span>
                                </div>
                            </td>
                            <td>
                                <div class="small text-dark fw-bold">
                                    {{ $study->secondment_rate_under_20 ?? 10.5 }}% ◄ {{ $study->secondment_rate_50_plus ?? 18 }}%
                                </div>
                                <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25" style="font-size: 0.72rem;">
                                    سنوي مقدم
                                </span>
                            </td>
                            <td>
                                @if($study->resignation_refund_type == 'salary_percentage')
                                    <span class="badge bg-danger rounded-pill px-2 py-1">{{ $study->resignation_refund_percentage }}% من الراتب</span>
                                @else
                                    <span class="badge bg-dark rounded-pill px-2 py-1">{{ $study->resignation_refund_percentage }}% اشتراكات</span>
                                @endif
                            </td>
                            <td>
                                <div class="d-flex justify-content-center align-items-center gap-1">
                                    <a href="{{ route('actuarial_studies.show', $study->id) }}" class="btn btn-sm btn-primary rounded-pill px-2 py-1 fw-bold" title="عرض الملف اللائحي الشامل">
                                        <i class="fas fa-folder-open me-1"></i> الملف الشامل
                                    </a>
                                    <form action="{{ route('actuarial_studies.destroy', $study->id) }}" method="POST" class="d-inline" onsubmit="return confirm('هل أنت متأكد من حذف دراسة ({{ $study->study_name }})؟');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-circle p-0 d-inline-flex align-items-center justify-content-center" style="width: 28px; height: 28px;" title="حذف السجل">
                                            <i class="fas fa-trash-alt" style="font-size: 0.75rem;"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="9" class="py-5 text-center text-muted">
                                <i class="fas fa-folder-open fs-2 mb-2"></i>
                                <div>لا توجد دراسات اكتوارية مطابقة لبحثك.</div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal: تسجيل دراسة اكتوارية جديدة -->
<div class="modal fade" id="newStudyModal" tabindex="-1" aria-hidden="true" dir="rtl">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <form action="{{ route('actuarial_studies.store') }}" method="POST">
                @csrf
                <div class="modal-header bg-dark text-white py-3 px-4 rounded-top-4">
                    <div class="d-flex align-items-center gap-2">
                        <span class="fs-4">📜</span>
                        <h5 class="modal-title fw-bold mb-0">تسجيل وإضافة دراسة / لائحة اكتوارية جديدة</h5>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="إغلاق"></button>
                </div>
                
                <div class="modal-body p-4 bg-light">
                    <!-- التبويبات داخل المودال لتنظيم الحقول الكثيرة -->
                    <ul class="nav nav-pills nav-fill mb-3 bg-white p-2 rounded-3 border" id="newStudyTabs" role="tablist">
                        <li class="nav-item">
                            <button class="nav-link active fw-bold" id="tab1-btn" data-bs-toggle="tab" data-bs-target="#tab1" type="button">
                                1. الهوية والسريان
                            </button>
                        </li>
                        <li class="nav-item">
                            <button class="nav-link fw-bold" id="tab2-btn" data-bs-toggle="tab" data-bs-target="#tab2" type="button">
                                2. الأجر والتصعيد
                            </button>
                        </li>
                        <li class="nav-item">
                            <button class="nav-link fw-bold" id="tab3-btn" data-bs-toggle="tab" data-bs-target="#tab3" type="button">
                                3. المزايا والاستقالة
                            </button>
                        </li>
                        <li class="nav-item">
                            <button class="nav-link fw-bold" id="tab4-btn" data-bs-toggle="tab" data-bs-target="#tab4" type="button">
                                4. القروض والتسوية
                            </button>
                        </li>
                        <li class="nav-item">
                            <button class="nav-link fw-bold" id="tab5-btn" data-bs-toggle="tab" data-bs-target="#tab5" type="button">
                                5. الاشتراكات والإعارات
                            </button>
                        </li>
                    </ul>

                    <div class="tab-content bg-white p-4 rounded-4 border shadow-sm" id="newStudyTabsContent">
                        <!-- تبويب 1: الهوية والسريان -->
                        <div class="tab-pane fade show active" id="tab1">
                            <div class="row g-3">
                                <div class="col-md-3">
                                    <label class="form-label fw-bold">رقم الدراسة التسلسلي <span class="text-danger">*</span></label>
                                    <input type="number" name="study_number" class="form-control" value="{{ ($totalStudiesCount ?? 14) + 1 }}" required>
                                </div>
                                <div class="col-md-9">
                                    <label class="form-label fw-bold">مسمى الدراسة / اللائحة <span class="text-danger">*</span></label>
                                    <input type="text" name="study_name" class="form-control" placeholder="مثال: دراسة عام 2027 المعدلة" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">تاريخ بدء السريان <span class="text-danger">*</span></label>
                                    <input type="date" name="effective_from" class="form-control" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">تاريخ انتهاء السريان</label>
                                    <input type="date" name="effective_to" class="form-control">
                                    <small class="text-muted">اتركه فارغاً إذا كانت اللائحة مفتوحة وسارية حتى تاريخه.</small>
                                </div>
                                <div class="col-12">
                                    <label class="form-label fw-bold">ملاحظات وسند الاعتماد (قرار الهيئة / الوقائع المصرية)</label>
                                    <textarea name="notes" class="form-control" rows="2" placeholder="أدخل أرقام القرارات والاعتمادات اللائحية..."></textarea>
                                </div>
                            </div>
                        </div>

                        <!-- تبويب 2: الأجر والتصعيد -->
                        <div class="tab-pane fade" id="tab2">
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label fw-bold">نوع المرتب المحسوب عليه <span class="text-danger">*</span></label>
                                    <select name="salary_type" class="form-select" required>
                                        <option value="functional" selected>أجر وظيفي (قانون الخدمة المدنية)</option>
                                        <option value="basic">مرتب أساسي (النظام القديم)</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-bold">تاريخ أجر الاشتراك المعتمد</label>
                                    <input type="date" name="reference_salary_date" class="form-control" value="2023-07-01">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-bold">وصف الأجر المعتمد</label>
                                    <input type="text" name="salary_description" class="form-control" placeholder="مثال: الأجر الوظيفي في 2023/7/1">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">نسبة الزيادة والتصعيد السنوي (%)</label>
                                    <input type="number" step="0.01" name="annual_escalation_rate" class="form-control" value="3.00">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">تاريخ بدء سريان الزيادة السنوية</label>
                                    <input type="date" name="escalation_start_date" class="form-control" value="2025-01-01">
                                </div>
                            </div>
                        </div>

                        <!-- تبويب 3: المزايا والاستقالة -->
                        <div class="tab-pane fade" id="tab3">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">معامل سنة الاشتراك الفعلي (شهور) <span class="text-danger">*</span></label>
                                    <input type="number" step="0.01" name="actual_service_factor" class="form-control" value="1.50" required>
                                    <small class="text-muted">مادة (8): أجر شهر ونصف عن كل سنة اشتراك فعلي.</small>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">معامل سنة الخدمة السابقة للمؤسسين (شهور) <span class="text-danger">*</span></label>
                                    <input type="number" step="0.01" name="credited_service_factor" class="form-control" value="0.20" required>
                                    <small class="text-muted">مادة (8): 0.2 شهر عن كل سنة خدمة سابقة 1974 - 1994.</small>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-bold">حد أدنى للوفاة والعجز (شهور)</label>
                                    <input type="number" name="min_death_disability_months" class="form-control" value="10">
                                    <small class="text-muted">مادة (8/2): الحد الأدنى للميزة بواقع 10 أشهر.</small>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-bold">قاعدة رد الاشتراكات للاستقالة <span class="text-danger">*</span></label>
                                    <select name="resignation_refund_type" class="form-select" required>
                                        <option value="contributions_percentage" selected>نسبة من إجمالي الاشتراكات المسددة</option>
                                        <option value="salary_percentage">نسبة من أساسي المرتب</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-bold">نسبة رد الاستقالة (%) <span class="text-danger">*</span></label>
                                    <input type="number" step="0.01" name="resignation_refund_percentage" class="form-control" value="80.00" required>
                                    <small class="text-muted">مادة (9 و 11): 80% من الاشتراكات.</small>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">عتبة الخروج الجماعي الرقابية (%)</label>
                                    <input type="number" step="0.01" name="mass_exit_threshold_percentage" class="form-control" value="20.00">
                                    <small class="text-muted">مادة (12 مكرر 3): إيقاف الصرف إذا تجاوز 20% إلا بموافقة الهيئة.</small>
                                </div>
                            </div>
                        </div>

                        <!-- تبويب 4: القروض والتسوية -->
                        <div class="tab-pane fade" id="tab4">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">أقصى قرض للعضو كنسبة من اشتراكاته (%)</label>
                                    <input type="number" step="0.01" name="max_loan_percentage_of_contributions" class="form-control" value="75.00">
                                    <small class="text-muted">مادة (17 بند 12): بما لا يزيد للعضو الواحد عن 75% من مجموع اشتراكاته المسددة.</small>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">الحد الأقصى لشهور سداد القرض</label>
                                    <input type="number" name="max_loan_duration_months" class="form-control" value="36">
                                    <small class="text-muted">مادة (17 بند 12): بحد أقصى 36 شهراً.</small>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">معدل الفائدة والتكاليف السنوية للقرض (%)</label>
                                    <input type="number" step="0.01" name="loan_interest_rate" class="form-control" value="12.50">
                                    <small class="text-muted">مادة (17 بند 12): بمعدل 12.50% عن كل سنة من سنوات السداد.</small>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">مصاريف التأخير وغرامات الأقساط (%)</label>
                                    <input type="number" step="0.01" name="loan_delay_penalty_rate" class="form-control" value="12.50">
                                    <small class="text-muted">مادة (17 بند 12): مصاريف تأخير بواقع 12.50%.</small>
                                </div>
                                <div class="col-12">
                                    <div class="form-check form-switch mt-2">
                                        <input class="form-check-input" type="checkbox" name="loan_settlement_waive_interest" id="newWaiveInterest" checked value="1">
                                        <label class="form-check-label fw-bold text-success" for="newWaiveInterest">
                                            إسقاط وتجنيب الفوائد المستقبلية غير المستحقة عند السداد المعجل أو تسوية الميزة التأمينية (خصم أصل القرض والغرامات فقط).
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- تبويب 5: الاشتراكات والإعارات -->
                        <div class="tab-pane fade" id="tab5">
                            <div class="alert alert-info border-0 shadow-sm rounded-3 p-3 mb-3">
                                <h6 class="fw-bold mb-2">
                                    <i class="fas fa-info-circle me-1"></i> توجيه لائحى موحد (SET-01):
                                </h6>
                                <p class="small mb-0">
                                    تُدار نسب اشتراكات الأعضاء الأساسية والإعارات والإجازات بدون مرتب مركزياً عبر جداول <code>contribution_rates</code> و <code>secondment_rates</code> في شاشة إعدادات الاشتراكات، ضماناً لثبات الحسابات الاكتوارية ومطابقتها للمصفوفة التاريخية.
                                </p>
                            </div>

                            <div class="row g-2 mt-2">
                                <div class="col-md-6">
                                    <label class="small fw-bold">فائدة التأخير على الاشتراكات المستحقة عند الوفاة/العجز (%)</label>
                                    <input type="number" step="0.01" name="secondment_delay_interest_rate" class="form-control form-control-sm" value="12.50">
                                    <small class="text-muted">مادة (12): معدل فائدة لا يقل عن الوارد بالدراسة الاكتوارية (12.5%).</small>
                                </div>
                                <div class="col-md-6 d-flex align-items-center">
                                    <div class="form-check form-switch mt-3">
                                        <input class="form-check-input" type="checkbox" name="secondment_advance_annual_payment" id="newAdvance" checked value="1">
                                        <label class="form-check-label fw-bold" for="newAdvance">سداد اشتراكات الإعارة والإجازة بدون مرتب سنوياً مقدماً (مادة 12)</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer bg-white py-3 px-4 rounded-bottom-4 border-top">
                    <button type="button" class="btn btn-secondary px-4 fw-bold rounded-pill" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-primary px-4 fw-bold rounded-pill shadow-sm">
                        <i class="fas fa-save me-1"></i> حفظ واعتماد الدراسة
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
