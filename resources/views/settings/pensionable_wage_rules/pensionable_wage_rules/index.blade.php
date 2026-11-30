@extends('layouts.app')

@section('content')
<div class="container-fluid py-3" dir="rtl">
    <!-- رأس الصفحة والتنقل -->
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 pb-2 border-bottom">
        <div>
            <div class="d-flex align-items-center gap-2">
                <h4 class="fw-bold mb-0 text-dark">
                    <i class="fas fa-balance-scale text-primary me-2"></i>قواعد ومصادر وعاء احتساب الميزة التأمينية
                </h4>
                <span class="badge bg-primary-subtle text-primary border border-primary px-3 py-1">المحرك اللائحي (قرار 548)</span>
            </div>
            <p class="text-muted small mb-0 mt-1">
                إدارة القواعد الحاكمة لمصدر وطريقة استنتاج الأجر المعتمد لحساب مستحقات نهاية الخدمة والمزايا التأمينية، وفصلها معمارياً عن الأجور الشهرية الفردية.
            </p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('salaries.batch') }}" class="btn btn-outline-secondary">
                <i class="fas fa-money-bill-wave me-1"></i> دفعات الأجور الوظيفية
            </a>
            <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#simulationModal">
                <i class="fas fa-calculator me-1"></i> محاكاة واختبار الأثر الاكتواري
            </button>
            @can('settings.rules.manage')
            <button type="button" class="btn btn-primary fw-bold" data-bs-toggle="modal" data-bs-target="#createRuleModal">
                <i class="fas fa-plus-circle me-1"></i> إضافة قاعدة لائحية جديدة
            </button>
            @endcan
        </div>
    </div>

    <!-- بطاقات المؤشرات الإحصائية -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card shadow-sm border-0 border-start border-4 border-success h-100 bg-light">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <small class="text-muted fw-bold d-block">القاعدة السارية حالياً في النظام</small>
                            <h6 class="fw-bold text-success mb-1 mt-1">{{ $activeRule->name }}</h6>
                            <span class="badge bg-success-subtle text-success border border-success small">
                                <i class="fas fa-check-circle me-1"></i>{{ $activeRule->method_label }}
                            </span>
                        </div>
                        <div class="bg-success text-white rounded-circle p-3 d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                            <i class="fas fa-gavel fs-5"></i>
                        </div>
                    </div>
                    <div class="mt-2 text-muted small border-top pt-2">
                        سارية من تاريخ: <strong>{{ $activeRule->effective_from ? $activeRule->effective_from->format('Y-m-d') : '1994-06-01' }}</strong>
                        @if($activeRule->decision_number)
                            | <span>{{ $activeRule->decision_number }}</span>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card shadow-sm border-0 border-start border-4 border-primary h-100 bg-light">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <small class="text-muted fw-bold d-block">إجمالي القواعد اللائحية المسجلة</small>
                            <h3 class="fw-bold text-primary mb-0 mt-1">{{ $stats['total_rules'] }}</h3>
                            <small class="text-muted">منها ({{ $stats['active_rules_count'] }}) قواعد نشطة في الخط الزمني</small>
                        </div>
                        <div class="bg-primary text-white rounded-circle p-3 d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                            <i class="fas fa-history fs-5"></i>
                        </div>
                    </div>
                    <div class="mt-2 text-muted small border-top pt-2">
                        تغطية زمنية كاملة من <strong>1994</strong> وحتى تاريخه دون فجوات
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card shadow-sm border-0 border-start border-4 border-info h-100 bg-light">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <small class="text-muted fw-bold d-block">الحماية الاكتوارية والجنائية</small>
                            <h6 class="fw-bold text-dark mb-1 mt-1">تجميد الوعاء في اللقطة المالية</h6>
                            <small class="text-muted">حظر التعديل بأثر رجعي فور صرف المطالبة</small>
                        </div>
                        <div class="bg-info text-white rounded-circle p-3 d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                            <i class="fas fa-shield-alt fs-5"></i>
                        </div>
                    </div>
                    <div class="mt-2 text-muted small border-top pt-2">
                        معايرة تتابعية آلية وفق المادة 12 والمادة 14 من القرار 548
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- جدول القواعد المنظمة لوعاء الأجر -->
    <div class="card shadow-sm border-0">
        <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center py-3">
            <h6 class="mb-0 fw-bold">
                <i class="fas fa-list-ol me-2"></i>السجل التاريخي لقواعد وعاء احتساب الميزة التأمينية
            </h6>
            <span class="badge bg-light text-dark font-monospace">مرتبة حسب تاريخ السريان تنازلياً</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle text-center mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>كود ومسمى القاعدة</th>
                            <th>طريقة احتساب الوعاء</th>
                            <th>السقف / الحد الأدنى</th>
                            <th>تاريخ السريان</th>
                            <th>إلى تاريخ</th>
                            <th>قرار السند القانوني</th>
                            <th>حالة السريان</th>
                            <th class="d-print-none">الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($rules as $rule)
                        @php
                            $isCurrent = ($rule->id === $activeRule->id);
                        @endphp
                        <tr class="{{ $isCurrent ? 'table-success bg-opacity-25' : '' }}">
                            <td>{{ $loop->iteration }}</td>
                            <td class="text-start">
                                <div class="fw-bold text-primary">{{ $rule->name }}</div>
                                <code class="small text-muted">{{ $rule->code }}</code>
                                @if(!empty($rule->description))
                                    <div class="text-muted small text-truncate" style="max-width: 250px;" title="{{ $rule->description }}">
                                        {{ $rule->description }}
                                    </div>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-info-subtle text-info-emphasis border border-info px-2 py-1">
                                    {{ $rule->method_label }}
                                </span>
                                @if($rule->calculation_method === 'average_months')
                                    <div class="small text-muted mt-1">عدد الأشهر: <strong>{{ $rule->months_count }}</strong></div>
                                @elseif($rule->calculation_method === 'average_years')
                                    <div class="small text-muted mt-1">عدد السنوات: <strong>{{ $rule->years_count }}</strong></div>
                                @endif
                            </td>
                            <td>
                                @if($rule->cap_amount > 0)
                                    <div><small class="text-muted">سقف:</small> <strong class="text-danger">{{ number_format($rule->cap_amount, 2) }}</strong></div>
                                @endif
                                @if($rule->min_amount > 0)
                                    <div><small class="text-muted">أدنى:</small> <strong class="text-success">{{ number_format($rule->min_amount, 2) }}</strong></div>
                                @endif
                                @if(!$rule->cap_amount && !$rule->min_amount)
                                    <span class="text-muted small">بدون قيود سقف</span>
                                @endif
                            </td>
                            <td class="fw-bold font-monospace">{{ $rule->effective_from?->format('Y-m-d') }}</td>
                            <td class="fw-bold font-monospace">
                                @if($rule->effective_to)
                                    <span class="text-secondary">{{ $rule->effective_to->format('Y-m-d') }}</span>
                                @else
                                    <span class="badge bg-success px-2 py-1"><i class="fas fa-infinity me-1"></i>ساري حتى تاريخه</span>
                                @endif
                            </td>
                            <td>
                                @if($rule->decision_number || $rule->legal_reference)
                                    <div class="small">
                                        @if($rule->decision_number)
                                            <strong class="text-dark d-block">{{ $rule->decision_number }}</strong>
                                        @endif
                                        @if($rule->legal_reference)
                                            <span class="text-muted">{{ $rule->legal_reference }}</span>
                                        @endif
                                    </div>
                                @else
                                    <span class="text-muted small">---</span>
                                @endif
                            </td>
                            <td>
                                @if(!$rule->is_active)
                                    <span class="badge bg-danger">معطلة</span>
                                @elseif($isCurrent)
                                    <span class="badge bg-success"><i class="fas fa-check-circle me-1"></i>السارية حالياً</span>
                                @elseif($rule->status_label === 'مجدولة مستقبلاً')
                                    <span class="badge bg-warning text-dark">مجدولة مستقبلاً</span>
                                @else
                                    <span class="badge bg-secondary">تاريخية</span>
                                @endif
                            </td>
                            <td class="d-print-none">
                                <div class="d-flex justify-content-center gap-1">
                                    @can('settings.rules.manage')
                                    <button type="button" class="btn btn-sm btn-outline-primary px-2" data-bs-toggle="modal" data-bs-target="#editRuleModal{{ $rule->id }}" title="تعديل بيانات وسريان القاعدة">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <form action="{{ route('settings.pensionable_wage_rules.toggle', $rule->id) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm {{ $rule->is_active ? 'btn-outline-warning' : 'btn-outline-success' }} px-2" title="{{ $rule->is_active ? 'تعطيل القاعدة' : 'تفعيل القاعدة' }}">
                                            <i class="fas {{ $rule->is_active ? 'fa-pause' : 'fa-play' }}"></i>
                                        </button>
                                    </form>
                                    @endcan
                                </div>

                                @can('settings.rules.manage')
                                <!-- نافذة تعديل القاعدة -->
                                <div class="modal fade" id="editRuleModal{{ $rule->id }}" tabindex="-1" aria-hidden="true" dir="rtl">
                                    <div class="modal-dialog modal-lg text-start" dir="rtl">
                                        <div class="modal-content border-0 shadow-lg">
                                            <div class="modal-header bg-primary text-white">
                                                <h5 class="modal-title fw-bold">
                                                    <i class="fas fa-edit me-1"></i> تعديل القاعدة اللائحية: {{ $rule->name }}
                                                </h5>
                                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="إغلاق"></button>
                                            </div>
                                            <form action="{{ route('settings.pensionable_wage_rules.update', $rule->id) }}" method="POST">
                                                @csrf
                                                @method('PUT')
                                                <div class="modal-body text-end p-4">
                                                    <div class="row g-3">
                                                        <div class="col-md-8">
                                                            <label class="form-label fw-bold">اسم ومسمى القاعدة <span class="text-danger">*</span></label>
                                                            <input type="text" name="name" class="form-control fw-bold" required value="{{ $rule->name }}">
                                                        </div>
                                                        <div class="col-md-4">
                                                            <label class="form-label fw-bold">الكود اللائحي</label>
                                                            <input type="text" class="form-control font-monospace" disabled value="{{ $rule->code }}">
                                                        </div>

                                                        <div class="col-md-6">
                                                            <label class="form-label fw-bold">طريقة احتساب الوعاء <span class="text-danger">*</span></label>
                                                            <select name="calculation_method" class="form-select fw-bold edit-calc-method" required>
                                                                <option value="latest_effective" {{ $rule->calculation_method === 'latest_effective' ? 'selected' : '' }}>آخر أجر سارٍ عند تاريخ التسوية / الخروج</option>
                                                                <option value="average_months" {{ $rule->calculation_method === 'average_months' ? 'selected' : '' }}>متوسط الأجور لآخر (N) شهراً</option>
                                                                <option value="average_years" {{ $rule->calculation_method === 'average_years' ? 'selected' : '' }}>متوسط الأجور لآخر (N) سنوات</option>
                                                                <option value="actuarial_study_escalated" {{ $rule->calculation_method === 'actuarial_study_escalated' ? 'selected' : '' }}>أجر مرجع الدراسة الاكتوارية بالتصعيد المركب</option>
                                                                <option value="highest_historical" {{ $rule->calculation_method === 'highest_historical' ? 'selected' : '' }}>أعلى أجر تاريخي مسجل للعضو</option>
                                                            </select>
                                                        </div>

                                                        <div class="col-md-3">
                                                            <label class="form-label fw-bold">عدد الأشهر (للمتوسط)</label>
                                                            <input type="number" name="months_count" class="form-control" min="1" max="120" value="{{ $rule->months_count }}">
                                                        </div>

                                                        <div class="col-md-3">
                                                            <label class="form-label fw-bold">عدد السنوات (للمتوسط)</label>
                                                            <input type="number" name="years_count" class="form-control" min="1" max="20" value="{{ $rule->years_count }}">
                                                        </div>

                                                        <div class="col-md-4">
                                                            <label class="form-label fw-bold">سقف الحد الأقصى للأجر (ج.م)</label>
                                                            <input type="number" step="0.01" min="0" name="cap_amount" class="form-control" value="{{ $rule->cap_amount }}" placeholder="بدون سقف">
                                                        </div>

                                                        <div class="col-md-4">
                                                            <label class="form-label fw-bold">الحد الأدنى للأجر (ج.م)</label>
                                                            <input type="number" step="0.01" min="0" name="min_amount" class="form-control" value="{{ $rule->min_amount }}" placeholder="بدون حد أدنى">
                                                        </div>

                                                        <div class="col-md-4">
                                                            <label class="form-label fw-bold">سقف النمو السنوي الأقصى (%)</label>
                                                            <input type="number" step="0.01" min="0" max="100" name="max_annual_growth_cap_pct" class="form-control" value="{{ $rule->max_annual_growth_cap_pct }}">
                                                        </div>

                                                        <div class="col-md-4">
                                                            <label class="form-label fw-bold">تاريخ بدء السريان <span class="text-danger">*</span></label>
                                                            <input type="date" name="effective_from" class="form-control fw-bold border-primary" required value="{{ $rule->effective_from?->format('Y-m-d') }}">
                                                        </div>

                                                        <div class="col-md-4">
                                                            <label class="form-label fw-bold">إلى تاريخ (انتهاء السريان)</label>
                                                            <input type="date" name="effective_to" class="form-control" value="{{ $rule->effective_to?->format('Y-m-d') }}" placeholder="تلقائي">
                                                            <small class="text-muted" style="font-size: 0.7rem;">يُضبط تلقائياً عند وجود قاعدة لاحقة</small>
                                                        </div>

                                                        <div class="col-md-4">
                                                            <label class="form-label fw-bold">تاريخ الاعتماد الرسمي</label>
                                                            <input type="date" name="approval_date" class="form-control" value="{{ $rule->approval_date?->format('Y-m-d') }}">
                                                        </div>

                                                        <div class="col-md-6">
                                                            <label class="form-label fw-bold">رقم القرار / اللائحة</label>
                                                            <input type="text" name="decision_number" class="form-control" value="{{ $rule->decision_number }}" placeholder="مثال: قرار مجلس الإدارة رقم 14 لسنة 2024">
                                                        </div>

                                                        <div class="col-md-6">
                                                            <label class="form-label fw-bold">السند القانوني / اللائحي</label>
                                                            <input type="text" name="legal_reference" class="form-control" value="{{ $rule->legal_reference }}" placeholder="مثال: المادة 12 من القرار 548 لسنة 1994">
                                                        </div>

                                                        <div class="col-12">
                                                            <label class="form-label fw-bold">الشرح والملاحظات اللائحية</label>
                                                            <textarea name="description" class="form-control" rows="2">{{ $rule->description }}</textarea>
                                                        </div>

                                                        <div class="col-12">
                                                            <div class="form-check form-switch mt-2">
                                                                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="activeSwitch{{ $rule->id }}" {{ $rule->is_active ? 'checked' : '' }}>
                                                                <label class="form-check-label fw-bold" for="activeSwitch{{ $rule->id }}">تفعيل القاعدة في محرك الحسابات</label>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="modal-footer bg-light">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                                                    <button type="submit" class="btn btn-primary fw-bold">
                                                        <i class="fas fa-save me-1"></i> حفظ التعديلات ومعايرة التتابع
                                                    </button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                                @endcan
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="9" class="text-center py-5 text-muted">
                                <i class="fas fa-info-circle fs-3 d-block mb-2 text-primary"></i>
                                لا توجد قواعد مسجلة حالياً؛ يعتمد النظام تلقائياً على قاعدة الأجر الوظيفي الساري عند الخروج وفقاً للمادة 12 من القرار 548 لسنة 1994.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@can('settings.rules.manage')
<!-- نافذة إضافة قاعدة لائحية جديدة -->
<div class="modal fade" id="createRuleModal" tabindex="-1" aria-hidden="true" dir="rtl">
    <div class="modal-dialog modal-lg text-start" dir="rtl">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold">
                    <i class="fas fa-plus-circle me-1"></i> إضافة قاعدة جديدة لوعاء احتساب الميزة التأمينية
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="إغلاق"></button>
            </div>
            <form action="{{ route('settings.pensionable_wage_rules.store') }}" method="POST">
                @csrf
                <div class="modal-body text-end p-4">
                    <div class="alert alert-info py-2 small mb-3">
                        <i class="fas fa-info-circle me-1"></i>
                        تحدد هذه الشاشة كيفية احتساب "وعاء الأجر" الذي تُضرب فيه عدد الشهور أو الميزة التأمينية عند تسوية المطالبة. يتم تطبيق القاعدة تلقائياً بناءً على تاريخ التسوية.
                    </div>
                    <div class="row g-3">
                        <div class="col-md-7">
                            <label class="form-label fw-bold">اسم ومسمى القاعدة اللائحية <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control fw-bold" required placeholder="مثال: قاعدة متوسط الأجر الوظيفي لآخر 24 شهراً">
                        </div>
                        <div class="col-md-5">
                            <label class="form-label fw-bold">الكود اللائحي الفريد <span class="text-danger">*</span></label>
                            <input type="text" name="code" class="form-control font-monospace" required placeholder="مثال: WAGE_RULE_AVG_24M">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold">طريقة احتساب الوعاء <span class="text-danger">*</span></label>
                            <select name="calculation_method" id="create_calculation_method" class="form-select fw-bold" required>
                                <option value="latest_effective">آخر أجر سارٍ عند تاريخ التسوية / الخروج (الافتراضي)</option>
                                <option value="average_months">متوسط الأجور لآخر (N) شهراً</option>
                                <option value="average_years">متوسط الأجور لآخر (N) سنوات</option>
                                <option value="actuarial_study_escalated">أجر مرجع الدراسة الاكتوارية بالتصعيد السنوي المركب</option>
                                <option value="highest_historical">أعلى أجر وظيفي تاريخي مسجل للعضو</option>
                            </select>
                        </div>

                        <div class="col-md-3" id="create_months_container">
                            <label class="form-label fw-bold">عدد الأشهر (للمتوسط)</label>
                            <input type="number" name="months_count" class="form-control" min="1" max="120" value="24" placeholder="مثال: 24">
                        </div>

                        <div class="col-md-3" id="create_years_container">
                            <label class="form-label fw-bold">عدد السنوات (للمتوسط)</label>
                            <input type="number" name="years_count" class="form-control" min="1" max="20" value="2" placeholder="مثال: 2">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-bold">سقف الحد الأقصى للأجر (ج.م)</label>
                            <input type="number" step="0.01" min="0" name="cap_amount" class="form-control" placeholder="اختياري - بدون سقف">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-bold">الحد الأدنى للأجر (ج.م)</label>
                            <input type="number" step="0.01" min="0" name="min_amount" class="form-control" placeholder="اختياري - بدون حد أدنى">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-bold">سقف النمو السنوي الأقصى (%)</label>
                            <input type="number" step="0.01" min="0" max="100" name="max_annual_growth_cap_pct" class="form-control" placeholder="اختياري">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-bold">تاريخ بدء السريان <span class="text-danger">*</span></label>
                            <input type="date" name="effective_from" class="form-control fw-bold border-primary" required value="{{ date('Y-m-d') }}">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-bold">إلى تاريخ (انتهاء السريان)</label>
                            <input type="date" name="effective_to" class="form-control" placeholder="تلقائي إذا ترك فارغاً">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-bold">تاريخ الاعتماد الرسمي</label>
                            <input type="date" name="approval_date" class="form-control" value="{{ date('Y-m-d') }}">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold">رقم القرار / اللائحة</label>
                            <input type="text" name="decision_number" class="form-control" placeholder="مثال: قرار الجمعية العمومية رقم 5 لسنة 2026">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold">السند القانوني / اللائحي</label>
                            <input type="text" name="legal_reference" class="form-control" placeholder="مثال: تعديل لائحى معتمد من الهيئة العامة للرقابة المالية">
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-bold">الشرح والملاحظات اللائحية</label>
                            <textarea name="description" class="form-control" rows="2" placeholder="توضيح مبررات تطبيق القاعدة والمعادلة المتبعة..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-primary fw-bold">
                        <i class="fas fa-save me-1"></i> حفظ وتفعيل القاعدة ومعايرة التتابع
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endcan

<!-- نافذة محاكاة واختبار الأثر الاكتواري -->
<div class="modal fade" id="simulationModal" tabindex="-1" aria-hidden="true" dir="rtl">
    <div class="modal-dialog modal-lg text-start" dir="rtl">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold">
                    <i class="fas fa-calculator me-1"></i> محاكاة واختبار احتساب وعاء الأجر التأميني لعضو
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="إغلاق"></button>
            </div>
            <div class="modal-body text-end p-4">
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-bold">رقم العضوية أو الرقم القومي أو الاسم <span class="text-danger">*</span></label>
                        <input type="text" id="sim_member_id" class="form-control fw-bold" placeholder="مثال: رقم العضوية، الرقم القومي، كود العضو، أو اسم العضو">
                        <small class="text-muted" style="font-size: 0.75rem;">يمكنك إدخال رقم العضوية أو الرقم القومي أو الاسم للبحث</small>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">تاريخ التسوية المفترض <span class="text-danger">*</span></label>
                        <input type="date" id="sim_settlement_date" class="form-control fw-bold" value="{{ date('Y-m-d') }}">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold">طريقة الحساب المراد اختبارها</label>
                        <select id="sim_calculation_method" class="form-select fw-bold">
                            <option value="latest_effective">آخر أجر سارٍ عند تاريخ التسوية</option>
                            <option value="average_months" selected>متوسط أجور آخر (N) شهراً</option>
                            <option value="average_years">متوسط أجور آخر (N) سنوات</option>
                            <option value="actuarial_study_escalated">أجر الدراسة الاكتوارية بالتصعيد المركب</option>
                            <option value="highest_historical">أعلى أجر تاريخي مسجل للعضو</option>
                        </select>
                    </div>

                    <div class="col-md-3" id="sim_months_wrapper">
                        <label class="form-label fw-bold">عدد الأشهر</label>
                        <input type="number" id="sim_months_count" class="form-control" value="24" min="1" max="120">
                    </div>

                    <div class="col-md-3 d-none" id="sim_years_wrapper">
                        <label class="form-label fw-bold">عدد السنوات</label>
                        <input type="number" id="sim_years_count" class="form-control" value="2" min="1" max="20">
                    </div>

                    <div class="col-md-3" id="sim_cap_wrapper">
                        <label class="form-label fw-bold">سقف الأجر (ج.م)</label>
                        <input type="number" id="sim_cap_amount" class="form-control" placeholder="اختياري">
                    </div>
                </div>

                <div class="d-grid mb-4">
                    <button type="button" id="btn_run_simulation" class="btn btn-primary fw-bold py-2">
                        <i class="fas fa-play me-1"></i> تشغيل محاكاة الحساب اللائحي
                    </button>
                </div>

                <!-- نتيجة المحاكاة -->
                <div id="sim_result_container" class="d-none">
                    <div class="card border-primary">
                        <div class="card-header bg-primary text-white fw-bold d-flex justify-content-between align-items-center">
                            <span><i class="fas fa-chart-line me-1"></i> نتيجة محاكاة وعاء الأجر</span>
                            <span id="sim_member_name_badge" class="badge bg-white text-primary"></span>
                        </div>
                        <div class="card-body">
                            <div class="row text-center mb-3 g-2">
                                <div class="col-md-4">
                                    <div class="p-2 border rounded bg-light">
                                        <small class="text-muted d-block">الأجر المحسوب قبل الضوابط</small>
                                        <h5 class="fw-bold text-dark mb-0 font-monospace" id="sim_raw_wage">0.00 ج.م</h5>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="p-2 border rounded bg-light">
                                        <small class="text-muted d-block">حالة تطبيق السقف الاكتواري</small>
                                        <h6 class="fw-bold mb-0 mt-1" id="sim_cap_status">---</h6>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="p-2 border rounded bg-success bg-opacity-10 border-success">
                                        <small class="text-success fw-bold d-block">وعاء الأجر النهائي المعتمد</small>
                                        <h4 class="fw-bold text-success mb-0 font-monospace" id="sim_final_wage">0.00 ج.م</h4>
                                    </div>
                                </div>
                            </div>

                            <div class="alert alert-secondary py-2 small mb-3">
                                <strong>المعادلة والشرح:</strong> <span id="sim_explanation"></span>
                            </div>

                            <div id="sim_breakdown_section" class="d-none">
                                <h6 class="fw-bold text-dark mb-2"><i class="fas fa-calendar-alt me-1"></i> تفاصيل الأشهر المكونة للمتوسط:</h6>
                                <div class="table-responsive" style="max-height: 200px; overflow-y: auto;">
                                    <table class="table table-sm table-bordered text-center align-middle mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th>الشهر</th>
                                                <th>الأجر المعتمد</th>
                                                <th>المصدر</th>
                                            </tr>
                                        </thead>
                                        <tbody id="sim_breakdown_tbody"></tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إغلاق</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // التبديل التفاعلي لحقول عدد الأشهر أو السنوات حسب طريقة الحساب
    const calcMethodSelect = document.getElementById('sim_calculation_method');
    const monthsWrapper = document.getElementById('sim_months_wrapper');
    const yearsWrapper = document.getElementById('sim_years_wrapper');

    function updateSimulationFields() {
        if (!calcMethodSelect) return;
        const val = calcMethodSelect.value;
        if (val === 'average_months') {
            monthsWrapper?.classList.remove('d-none');
            yearsWrapper?.classList.add('d-none');
        } else if (val === 'average_years') {
            monthsWrapper?.classList.add('d-none');
            yearsWrapper?.classList.remove('d-none');
        } else {
            monthsWrapper?.classList.add('d-none');
            yearsWrapper?.classList.add('d-none');
        }
    }

    if (calcMethodSelect) {
        calcMethodSelect.addEventListener('change', updateSimulationFields);
        updateSimulationFields();
    }

    const btnSimulate = document.getElementById('btn_run_simulation');
    if (btnSimulate) {
        btnSimulate.addEventListener('click', function () {
            const memberId = document.getElementById('sim_member_id').value.trim();
            const settlementDate = document.getElementById('sim_settlement_date').value;
            const calcMethod = document.getElementById('sim_calculation_method').value;
            const monthsCount = document.getElementById('sim_months_count').value;
            const yearsCount = document.getElementById('sim_years_count')?.value || 2;
            const capAmount = document.getElementById('sim_cap_amount').value;

            if (!memberId) {
                alert('يرجى إدخال رقم العضوية أو الرقم القومي أو الاسم للبحث واختبار المحاكاة.');
                document.getElementById('sim_member_id').focus();
                return;
            }

            btnSimulate.disabled = true;
            btnSimulate.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> جاري الحساب...';

            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';

            fetch('{{ route("settings.pensionable_wage_rules.simulate") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({
                    member_id: memberId,
                    settlement_date: settlementDate,
                    calculation_method: calcMethod,
                    months_count: monthsCount,
                    years_count: yearsCount,
                    cap_amount: capAmount
                })
            })
            .then(async res => {
                let data = null;
                const contentType = res.headers.get('content-type') || '';
                if (contentType.includes('application/json')) {
                    try {
                        data = await res.json();
                    } catch (e) {
                        data = null;
                    }
                }

                if (!res.ok) {
                    if (res.status === 419) {
                        throw new Error('انتهت صلاحية جلسة الأمان (Session Expired / 419). يرجى تحديث الصفحة (F5) والمحاولة مرة أخرى.');
                    }
                    if (res.status === 401) {
                        throw new Error('انتهت جلسة تسجيل الدخول. يرجى تسجيل الدخول مرة أخرى.');
                    }
                    if (res.status === 403) {
                        throw new Error('غير مصرح لك بإجراء محاكاة الحساب اللائحي.');
                    }
                    const errorMsg = data?.message || (data?.errors ? Object.values(data.errors).flat().join('\n') : `خطأ من الخادم (كود: ${res.status})`);
                    throw new Error(errorMsg);
                }

                if (!data) {
                    throw new Error('استجاب الخادم ببيانات غير متوقعة. يرجى تحديث الصفحة وإعادة المحاولة.');
                }

                return data;
            })
            .then(data => {
                btnSimulate.disabled = false;
                btnSimulate.innerHTML = '<i class="fas fa-play me-1"></i> تشغيل محاكاة الحساب اللائحي';

                if (data.status === 'success') {
                    const sim = data.simulation;
                    const mem = data.member;

                    document.getElementById('sim_result_container').classList.remove('d-none');
                    document.getElementById('sim_member_name_badge').textContent = mem.name + ' (' + (mem.membership_number || mem.national_id || '#' + mem.id) + ')';
                    document.getElementById('sim_raw_wage').textContent = Number(sim.raw_calculated_wage).toLocaleString('en-US', {minimumFractionDigits: 2}) + ' ج.م';
                    document.getElementById('sim_final_wage').textContent = Number(sim.wage).toLocaleString('en-US', {minimumFractionDigits: 2}) + ' ج.م';
                    document.getElementById('sim_explanation').textContent = sim.formula_explanation;

                    const capStatus = document.getElementById('sim_cap_status');
                    if (sim.cap_applied) {
                        capStatus.className = 'fw-bold mb-0 mt-1 text-danger';
                        capStatus.textContent = 'تم تطبيق السقف (' + Number(sim.cap_amount).toLocaleString('en-US', {minimumFractionDigits: 2}) + ' ج.م)';
                    } else {
                        capStatus.className = 'fw-bold mb-0 mt-1 text-muted';
                        capStatus.textContent = 'لم يتجاوز السقف';
                    }

                    // Breakdown table
                    const breakdownSec = document.getElementById('sim_breakdown_section');
                    const tbody = document.getElementById('sim_breakdown_tbody');
                    tbody.innerHTML = '';

                    if (Array.isArray(sim.breakdown) && sim.breakdown.length > 0) {
                        breakdownSec.classList.remove('d-none');
                        sim.breakdown.forEach(row => {
                            const tr = document.createElement('tr');
                            tr.innerHTML = `
                                <td class="font-monospace">${row.month || row.year || '---'}</td>
                                <td class="fw-bold text-primary font-monospace">${Number(row.wage).toLocaleString('en-US', {minimumFractionDigits: 2})} ج.م</td>
                                <td class="small text-muted">${row.source || '---'}</td>
                            `;
                            tbody.appendChild(tr);
                        });
                    } else {
                        breakdownSec.classList.add('d-none');
                    }
                } else {
                    alert('خطأ في المحاكاة: ' + (data.message || 'بيانات غير صالحة'));
                }
            })
            .catch(err => {
                btnSimulate.disabled = false;
                btnSimulate.innerHTML = '<i class="fas fa-play me-1"></i> تشغيل محاكاة الحساب اللائحي';
                alert(err.message);
            });
        });
    }
});
</script>
@endsection
