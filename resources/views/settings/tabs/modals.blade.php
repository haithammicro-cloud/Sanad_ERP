<!-- Modal: إضافة نوع ميزة وحالة صرف لائحية جديدة -->
<div class="modal fade" id="addBenefitTypeModal" tabindex="-1" aria-hidden="true" dir="rtl">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <form action="{{ route('benefitTypes.store') }}" method="POST">
                @csrf
                <div class="modal-header bg-success text-white py-3">
                    <div class="d-flex align-items-center gap-2">
                        <i class="fas fa-plus-circle fs-5"></i>
                        <h5 class="modal-title fw-bold mb-0">إضافة نوع ميزة وحالة صرف لائحية جديدة</h5>
                    </div>
                    <button type="button" class="btn-close btn-close-white m-0" data-bs-dismiss="modal" aria-label="إغلاق"></button>
                </div>
                <div class="modal-body text-start p-4">
                    <div class="alert alert-info border-0 bg-info bg-opacity-10 py-2 px-3 small rounded-3 mb-3 text-dark d-flex align-items-center gap-2">
                        <i class="fas fa-info-circle text-info fs-5"></i>
                        <div>
                            <strong>توجيه لائحي:</strong> سيظهر مسمى هذه الحالة مباشرة في قائمة اختيار (سبب الاستحقاق) عند إنشاء مطالبات المزايا التأمينية، وتخضع حساباتها للطريقة اللائحية المحددة.
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label fw-bold">اسم الميزة اللائحي (الظاهر في القوائم والمطالبات) <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control fw-bold" placeholder="مثال: انتهاء الخدمة لظروف خاصة / معاش مبكر" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">الكود اللائحي المختصر <span class="text-danger">*</span></label>
                            <input type="text" name="code" class="form-control text-uppercase font-monospace" placeholder="مثال: EARLY_EXIT_60" required>
                            <div class="form-text small text-muted">رمز فريد بالأحرف الإنجليزية.</div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold">طريقة الحساب اللائحية <span class="text-danger">*</span></label>
                            <select name="calculation_method" class="form-select fw-bold" required>
                                <option value="BASIC_EQUATION">معادلة الميزة الأساسية (أجر × سنوات الخدمة الفعلية والسابقة)</option>
                                <option value="MIN_10_MONTHS">الحد الأدنى اللائحي المعتمد للوفاة والعجز (مادة 8/2)</option>
                                <option value="HALF_OR_EXIT_AGE">العجز الجزئي (نسبة من الميزة أو سن الخروج أيهما أفضل)</option>
                                <option value="REFUND_PERCENTAGE">رد نسبة من الاشتراكات المسددة (مادة 9)</option>
                                <option value="AGE_PERCENTAGE_OR_REFUND">نسبة سن الخروج أو رد الاشتراكات أيهما أفضل (مادة 10)</option>
                                <option value="MEMBER_CHOICE">خيار العضو (الاستمرار كعضو عامل أو تصفية المعاملة)</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold">الوصف والسند اللائحي المختصر</label>
                            <input type="text" name="description" class="form-control" placeholder="مثال: مادة 8 من القرار 548 لسنة 1994">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold">تاريخ بدء السريان <span class="text-danger">*</span></label>
                            <input type="date" name="effective_from" class="form-control" value="{{ date('Y-m-d') }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">تاريخ انتهاء السريان</label>
                            <input type="date" name="effective_to" class="form-control">
                            <div class="form-text small text-muted">اتركه فارغاً إذا كانت الحالة سارية ومستمرة.</div>
                        </div>

                        <div class="col-12"><hr class="my-1"></div>

                        <!-- المعاملات المالية المخصصة -->
                        <div class="col-12">
                            <label class="form-label fw-bold text-secondary small mb-2">
                                <i class="fas fa-sliders-h me-1"></i> المعاملات والحدود المالية المقترنة بهذه الحالة (اختيارية - تُشتق تلقائياً إن تُرِكت فارغة):
                            </label>
                            <div class="row g-2 p-3 bg-light rounded-3 border">
                                <div class="col-md-4">
                                    <label class="form-label small fw-bold">معامل الخدمة الفعلية</label>
                                    <div class="input-group input-group-sm">
                                        <input type="number" step="0.01" name="actual_service_factor" class="form-control" placeholder="1.50">
                                        <span class="input-group-text">شهر/سنة</span>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-bold">معامل الخدمة السابقة</label>
                                    <div class="input-group input-group-sm">
                                        <input type="number" step="0.01" name="previous_service_factor" class="form-control" placeholder="0.20">
                                        <span class="input-group-text">شهر/سنة</span>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-bold">الحد الأدنى لشهور الصرف</label>
                                    <div class="input-group input-group-sm">
                                        <input type="number" name="min_months_limit" class="form-control" placeholder="10">
                                        <span class="input-group-text">شهر</span>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-bold">نسبة من ميزة أخرى (%)</label>
                                    <div class="input-group input-group-sm">
                                        <input type="number" step="0.01" name="percentage_of_other_benefit" class="form-control" placeholder="50.00">
                                        <span class="input-group-text">%</span>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-bold">نسبة رد الاشتراكات (%)</label>
                                    <div class="input-group input-group-sm">
                                        <input type="number" step="0.01" name="refund_percentage" class="form-control" placeholder="80.00">
                                        <span class="input-group-text">%</span>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-bold">الحد الأدنى لسنوات الخدمة</label>
                                    <div class="input-group input-group-sm">
                                        <input type="number" name="min_years_threshold" class="form-control" placeholder="5">
                                        <span class="input-group-text">سنة</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-12"><hr class="my-1"></div>

                        <div class="col-md-6">
                            <div class="form-check form-switch pt-2">
                                <input class="form-check-input" type="checkbox" name="requires_committee_approval" id="addReqComm">
                                <label class="form-check-label fw-bold text-dark" for="addReqComm">
                                    اشتراط اعتماد لجنة الصندوق قبل الصرف
                                </label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-check form-switch pt-2">
                                <input class="form-check-input" type="checkbox" name="is_active" id="addIsActive" checked>
                                <label class="form-check-label fw-bold text-success" for="addIsActive">
                                    تفعيل حالة الصرف (متاحة في شاشة المطالبات)
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light border-top">
                    <button type="button" class="btn btn-secondary fw-bold rounded-pill px-4" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-success fw-bold rounded-pill px-4 shadow-sm">
                        <i class="fas fa-save me-1"></i> حفظ وإضافة الحالة
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal تعديل ضوابط وحالات المزايا (المصدر الموحد للحقيقة) -->
@isset($benefitTypes)
    @foreach($benefitTypes as $benefit)
    <div class="modal fade" id="editBenefitModal{{ $benefit->id }}" tabindex="-1" aria-hidden="true" dir="rtl">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content rounded-4 border-0 shadow">
                <form action="{{ route('benefitTypes.update', $benefit->id) }}" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="modal-header bg-primary text-white py-3">
                        <div class="d-flex align-items-center gap-2">
                            <i class="fas fa-sliders-h fs-5"></i>
                            <h5 class="modal-title fw-bold mb-0">إدارة ضوابط حالة الميزة: {{ $benefit->name }}</h5>
                        </div>
                        <button type="button" class="btn-close btn-close-white m-0" data-bs-dismiss="modal" aria-label="إغلاق"></button>
                    </div>
                    <div class="modal-body text-start p-4">
                        <div class="alert alert-info border-0 bg-info bg-opacity-10 py-2 px-3 small rounded-3 mb-3 text-dark d-flex align-items-center gap-2">
                            <i class="fas fa-info-circle text-info fs-5"></i>
                            <div>
                                <strong>المصدر الموحد للحقيقة (Single Source of Truth):</strong>
                                المعاملات والحدود المالية مستمدة تلقائياً من <strong>القواعد اللائحية العامة (القسم أ) والدراسة الاكتوارية السارية</strong> منعاً لتضارب الأرقام. لتعديل القيم المالية، يرجى تعديلها من القسم (أ) بالأعلى.
                            </div>
                        </div>

                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label fw-bold">اسم المسمى اللائحي الظاهر في القوائم والمطالبات <span class="text-danger">*</span></label>
                                <input type="text" name="name" class="form-control fw-bold" value="{{ $benefit->name }}" required>
                                <div class="form-text small text-muted">يمكنك تعديل هذا المسمى؛ وسينعكس فوراً على حاسبة المزايا، وشاشات المطالبات، والتقارير.</div>
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-bold">الوصف والسند اللائحي المختصر</label>
                                <input type="text" name="description" class="form-control" value="{{ $benefit->description }}" placeholder="وصف الحالة وسندها">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-bold">تاريخ بدء سريان الحالة <span class="text-danger">*</span></label>
                                <input type="date" name="effective_from" class="form-control" value="{{ optional($benefit->effective_from)->format('Y-m-d') }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">تاريخ انتهاء السريان</label>
                                <input type="date" name="effective_to" class="form-control" value="{{ optional($benefit->effective_to)->format('Y-m-d') }}">
                                <div class="form-text small text-muted">اتركه فارغاً إذا كانت الحالة مستمرة.</div>
                            </div>

                            <div class="col-12"><hr class="my-1"></div>

                            <!-- عرض الثوابت المالية المستمدة لائحياً (للعرض والإرشاد فقط) -->
                            <div class="col-12">
                                <label class="form-label fw-bold text-secondary small mb-2">
                                    <i class="fas fa-lock me-1"></i> الثوابت المالية المطبقة لائحياً (مستمدة آلياً من اللائحة السارية):
                                </label>
                                <div class="row g-2 p-3 bg-light rounded-3 border">
                                    <div class="col-md-4">
                                        <label class="form-label small fw-bold text-muted">معامل الخدمة الفعلية</label>
                                        <input type="text" class="form-control bg-white text-dark fw-bold" value="{{ $benefit->actual_service_factor ? $benefit->actual_service_factor . ' شهر/سنة' : 'غير محدد' }}" readonly>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small fw-bold text-muted">معامل الخدمة السابقة</label>
                                        <input type="text" class="form-control bg-white text-dark fw-bold" value="{{ $benefit->previous_service_factor ? $benefit->previous_service_factor . ' شهر/سنة' : 'غير محدد' }}" readonly>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small fw-bold text-muted">الحد الأدنى لشهور الصرف</label>
                                        <input type="text" class="form-control bg-white text-dark fw-bold" value="{{ $benefit->min_months_limit ? $benefit->min_months_limit . ' شهر' : 'غير محدد' }}" readonly>
                                    </div>
                                    @if($benefit->percentage_of_other_benefit)
                                    <div class="col-md-4">
                                        <label class="form-label small fw-bold text-muted">نسبة من ميزة أخرى</label>
                                        <input type="text" class="form-control bg-white text-dark fw-bold" value="{{ $benefit->percentage_of_other_benefit }}%" readonly>
                                    </div>
                                    @endif
                                    @if($benefit->refund_percentage)
                                    <div class="col-md-4">
                                        <label class="form-label small fw-bold text-muted">نسبة رد الاشتراكات</label>
                                        <input type="text" class="form-control bg-white text-dark fw-bold" value="{{ $benefit->refund_percentage }}%" readonly>
                                    </div>
                                    @endif
                                    <div class="col-12 mt-2">
                                        <small class="text-primary fw-bold">
                                            <i class="fas fa-arrow-up me-1"></i> لتعديل أي من هذه المعاملات المالية، عدّل في <strong>القسم (أ) القواعد والمعادلات العامة</strong> بالأعلى.
                                        </small>
                                    </div>
                                </div>
                            </div>

                            <div class="col-12"><hr class="my-1"></div>

                            <div class="col-md-6">
                                <label class="form-label fw-bold">الحد الأدنى لسنوات الاشتراك المطلوب للاستحقاق</label>
                                <div class="input-group">
                                    <input type="number" name="min_years_threshold" class="form-control" value="{{ $benefit->min_years_threshold }}">
                                    <span class="input-group-text">سنة</span>
                                </div>
                                <div class="form-text small text-muted">اتركه فارغاً إذا لم يشترط حد أدنى لسنوات الخدمة.</div>
                            </div>

                            <div class="col-md-6 d-flex flex-column justify-content-center gap-2 pt-2">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="requires_committee_approval" id="reqComm{{ $benefit->id }}" {{ $benefit->requires_committee_approval ? 'checked' : '' }}>
                                    <label class="form-check-label fw-bold text-dark" for="reqComm{{ $benefit->id }}">
                                        اشتراط اعتماد لجنة الصندوق قبل الصرف
                                    </label>
                                </div>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="is_active" id="isActive{{ $benefit->id }}" {{ $benefit->is_active ? 'checked' : '' }}>
                                    <label class="form-check-label fw-bold text-success" for="isActive{{ $benefit->id }}">
                                        تفعيل حالة الصرف (متاحة في مطالبات الصرف)
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer bg-light border-top">
                        <button type="button" class="btn btn-secondary fw-bold rounded-pill px-4" data-bs-dismiss="modal">إلغاء</button>
                        <button type="submit" class="btn btn-primary fw-bold rounded-pill px-4 shadow-sm"><i class="fas fa-save me-1"></i> حفظ الضوابط الإدارية</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endforeach
@endisset

<!-- Modal: تسجيل دراسة / لائحة اكتوارية جديدة -->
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
                            <button class="nav-link active fw-bold" id="newtab1-btn" data-bs-toggle="tab" data-bs-target="#newtab1" type="button">
                                1. الهوية والسريان
                            </button>
                        </li>
                        <li class="nav-item">
                            <button class="nav-link fw-bold" id="newtab2-btn" data-bs-toggle="tab" data-bs-target="#newtab2" type="button">
                                2. الأجر والتصعيد
                            </button>
                        </li>
                        <li class="nav-item">
                            <button class="nav-link fw-bold" id="newtab3-btn" data-bs-toggle="tab" data-bs-target="#newtab3" type="button">
                                3. المزايا والاستقالة
                            </button>
                        </li>
                        <li class="nav-item">
                            <button class="nav-link fw-bold" id="newtab4-btn" data-bs-toggle="tab" data-bs-target="#newtab4" type="button">
                                4. القروض والتسوية
                            </button>
                        </li>
                        <li class="nav-item">
                            <button class="nav-link fw-bold" id="newtab5-btn" data-bs-toggle="tab" data-bs-target="#newtab5" type="button">
                                5. الاشتراكات والإعارات
                            </button>
                        </li>
                    </ul>

                    <div class="tab-content bg-white p-4 rounded-4 border shadow-sm" id="newStudyTabsContent">
                        <!-- تبويب 1: الهوية والسريان -->
                        <div class="tab-pane fade show active" id="newtab1">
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
                        <div class="tab-pane fade" id="newtab2">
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
                        <div class="tab-pane fade" id="newtab3">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">معامل سنة الاشتراك الفعلي (شهور) <span class="text-danger">*</span></label>
                                    <input type="number" step="0.01" name="actual_service_factor" class="form-control" value="1.50" required>
                                    <small class="text-muted">أجر شهر ونصف عن كل سنة اشتراك فعلي.</small>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">معامل سنة الخدمة السابقة للمؤسسين (شهور) <span class="text-danger">*</span></label>
                                    <input type="number" step="0.01" name="credited_service_factor" class="form-control" value="0.20" required>
                                    <small class="text-muted">0.2 شهر عن كل سنة خدمة سابقة.</small>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-bold">حد أدنى للوفاة والعجز (شهور)</label>
                                    <input type="number" name="min_death_disability_months" class="form-control" value="10">
                                    <small class="text-muted">الحد الأدنى للميزة بواقع 10 أشهر.</small>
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
                                    <small class="text-muted">80% من الاشتراكات.</small>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">عتبة الخروج الجماعي الرقابية (%)</label>
                                    <input type="number" step="0.01" name="mass_exit_threshold_percentage" class="form-control" value="20.00">
                                </div>
                            </div>
                        </div>

                        <!-- تبويب 4: القروض والتسوية -->
                        <div class="tab-pane fade" id="newtab4">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">أقصى قرض كنسبة من اشتراكاته (%)</label>
                                    <input type="number" step="0.01" name="max_loan_percentage_of_contributions" class="form-control" value="75.00">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">الحد الأقصى لشهور سداد القرض</label>
                                    <input type="number" name="max_loan_duration_months" class="form-control" value="36">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">معدل الفائدة والتكاليف السنوية للقرض (%)</label>
                                    <input type="number" step="0.01" name="loan_interest_rate" class="form-control" value="12.50">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">مصاريف التأخير وغرامات الأقساط (%)</label>
                                    <input type="number" step="0.01" name="loan_delay_penalty_rate" class="form-control" value="12.50">
                                </div>
                                <div class="col-12">
                                    <div class="form-check form-switch mt-2">
                                        <input class="form-check-input" type="checkbox" name="loan_settlement_waive_interest" id="newWaiveInterest" checked value="1">
                                        <label class="form-check-label fw-bold text-success" for="newWaiveInterest">
                                            إسقاط وتجنيب الفوائد المستقبلية غير المستحقة عند السداد المعجل أو تسوية الميزة التأمينية.
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- تبويب 5: الاشتراكات والإعارات -->
                        <div class="tab-pane fade" id="newtab5">
                            <h6 class="fw-bold text-primary mb-2">أولاً: نسب اشتراكات الأعضاء الأساسية (مادة 5 بند أ):</h6>
                            <div class="row g-2 mb-3">
                                <div class="col-md-3">
                                    <label class="small fw-bold">أقل من 20 سنة (%)</label>
                                    <input type="number" step="0.01" name="member_rate_under_20" class="form-control form-control-sm" value="4.00">
                                </div>
                                <div class="col-md-3">
                                    <label class="small fw-bold">من 20 إلى أقل من 40 (%)</label>
                                    <input type="number" step="0.01" name="member_rate_20_40" class="form-control form-control-sm" value="5.00">
                                </div>
                                <div class="col-md-3">
                                    <label class="small fw-bold">من 40 إلى أقل من 50 (%)</label>
                                    <input type="number" step="0.01" name="member_rate_40_50" class="form-control form-control-sm" value="6.00">
                                </div>
                                <div class="col-md-3">
                                    <label class="small fw-bold">من 50 سنة فأكثر (%)</label>
                                    <input type="number" step="0.01" name="member_rate_50_plus" class="form-control form-control-sm" value="7.00">
                                </div>
                            </div>

                            <h6 class="fw-bold text-danger mb-2">ثانياً: نسب الإعارات والإجازات بدون مرتب والندب (مادة 10 و 12):</h6>
                            <div class="row g-2 mb-2">
                                <div class="col-md-3">
                                    <label class="small fw-bold">أقل من 20 سنة (%)</label>
                                    <input type="number" step="0.01" name="secondment_rate_under_20" class="form-control form-control-sm" value="10.50">
                                </div>
                                <div class="col-md-3">
                                    <label class="small fw-bold">من 20 إلى أقل من 40 (%)</label>
                                    <input type="number" step="0.01" name="secondment_rate_20_40" class="form-control form-control-sm" value="12.50">
                                </div>
                                <div class="col-md-3">
                                    <label class="small fw-bold">من 40 إلى أقل من 50 (%)</label>
                                    <input type="number" step="0.01" name="secondment_rate_40_50" class="form-control form-control-sm" value="14.50">
                                </div>
                                <div class="col-md-3">
                                    <label class="small fw-bold">من 50 سنة فأكثر (%)</label>
                                    <input type="number" step="0.01" name="secondment_rate_50_plus" class="form-control form-control-sm" value="16.50">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer bg-white border-top py-3 px-4 rounded-bottom-4 d-flex justify-content-between">
                    <button type="button" class="btn btn-secondary px-4 fw-bold" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-primary px-5 fw-bold shadow">
                        <i class="fas fa-save me-1"></i> اعتماد وحفظ الدراسة في اللائحة
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal تفريغ الإعدادات التجريبي لاختبار المرونة -->
<div class="modal fade" id="emptySettingsModal" tabindex="-1" aria-hidden="true" dir="rtl">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content text-start border-0 shadow-lg" dir="rtl">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title fw-bold">
                    <i class="fas fa-exclamation-triangle me-2"></i> تأكيد التفريغ التجريبي للإعدادات
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4 text-end">
                <div class="alert alert-warning border-warning">
                    <h6 class="fw-bold mb-1"><i class="fas fa-info-circle me-1"></i> الغرض من هذه العملية:</h6>
                    <p class="small mb-0">
                        تفريغ جداول الإعدادات والنسب لاختبار مرونة النظام والتأكد من فاعلية وتأثير كل حقل عند ملئه يدوياً.
                    </p>
                </div>
                <p class="text-muted small">
                    • لن يتم المساس ببيانات الأعضاء أو القيود اليومية أو السلف أو الحسابات؛ فالتفريغ يقتصر فقط على جداول الإعدادات واللوائح.<br>
                    • سيقوم النظام تلقائياً بأخذ نسخة أمان احتياطية كاملة (Snapshot) من كافة الإعدادات الحالية قبل التفريغ، لضمان إمكانية الرجوع إليها.<br>
                    • يمكنك استرجاع النسخة المحفوظة أو استعادة قيم المصنع في أي لحظة عبر قائمة «أدوات الحيطة والاسترجاع».
                </p>
                <div class="p-3 bg-light rounded border text-center">
                    <span class="text-danger fw-bold">هل تريد الاستمرار وتفريغ الإعدادات الآن؟</span>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary px-3" data-bs-dismiss="modal">إلغاء</button>
                <form action="{{ route('settings.sandbox.empty') }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-danger fw-bold px-4">
                        <i class="fas fa-eraser me-1"></i> نعم، تفريغ الإعدادات للتجربة
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
