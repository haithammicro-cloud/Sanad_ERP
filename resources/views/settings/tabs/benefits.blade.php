        <!-- 4. محرك المزايا التأمينية وسن التقاعد ونسب الخروج -->
        <div class="tab-pane fade {{ $activeTab === 'benefits' ? 'show active' : '' }}" id="benefits">
            
            @if(isset($activeStudy))
            <div class="alert alert-info border-0 shadow-sm d-flex flex-wrap align-items-center justify-content-between p-3 mb-4 rounded-3">
                <div class="d-flex align-items-center gap-2">
                    <i class="fas fa-info-circle fa-lg text-info"></i>
                    <div>
                        <strong>مرآة حساب المزايا التأمينية (SET-07):</strong>
                        تُشتق قيم ومعاملات المزايا ومكافأة نهاية الخدمة وتصعيد الأجور آلياً من
                        <span class="badge bg-primary fs-6">الدراسة الاكتوارية الحالية رقم ({{ $activeStudy->study_number }}) - {{ $activeStudy->study_name }}</span>
                    </div>
                </div>
                <a href="{{ route('actuarial_studies.show', $activeStudy->id) }}#tab-benefits" class="btn btn-sm btn-primary fw-bold rounded-pill px-3 mt-2 mt-md-0">
                    <i class="fas fa-external-link-alt me-1"></i> فتح ملف الدراسة لتعديل معاملات المزايا
                </a>
            </div>
            @endif
            
            <!-- بطاقة الانتقال المباشر لقواعد ومصادر وعاء الأجر التأميني -->
            <div class="card shadow-sm border-0 mb-4" style="background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%); border-right: 4px solid #16a34a !important;">
                <div class="card-body p-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <div class="d-flex align-items-center gap-3">
                        <div class="bg-success text-white rounded-circle d-flex align-items-center justify-content-center shadow-sm" style="width: 48px; height: 48px; font-size: 1.4rem;">
                            <i class="fas fa-balance-scale"></i>
                        </div>
                        <div>
                            <h5 class="fw-bold mb-1 text-dark">وعاء ومصدر احتساب الميزة التأمينية (الأجر الأساسي / الأجر الوظيفي)</h5>
                            <p class="text-muted small mb-0">إدارة القواعد المنظمة لمصدر وطريقة حساب الأجر المعتمد لصرف مكافأة نهاية الخدمة عبر الحقب التاريخية والمستقبلية.</p>
                        </div>
                    </div>
                    <a href="{{ route('settings.pensionable_wage_rules.index') }}" class="btn btn-success fw-bold px-4 py-2 shadow-sm rounded-pill">
                        <i class="fas fa-sliders-h me-1"></i> فتح سجل قواعد ومصادر وعاء الميزة
                    </a>
                </div>
            </div>

            <!-- أ. القواعد اللائحية العامة لحساب مكافأة نهاية الخدمة -->
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-dark text-white py-3 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-bold"><i class="fas fa-award me-2"></i> القواعد والمعادلات العامة لحساب الميزة التأمينية ومكافأة نهاية الخدمة</h5>
                    <button type="button" class="btn btn-sm btn-warning fw-bold rounded-pill px-3 shadow-xs btn-section-edit-toggle" onclick="toggleSettingsEditMode()">
                        <i class="fas fa-edit me-1"></i> <span>تعديل</span>
                    </button>
                </div>
                <div class="card-body p-4 bg-light">
                    <form action="{{ route('settings.fund.rules.update') }}" method="POST" id="benefitsForm">
                        @csrf
                        <input type="hidden" name="redirect_tab" value="benefits">
                        <input type="hidden" name="effective_from" class="tab-sync-effective-from" value="{{ old('effective_from', isset($activeBylawVersion) && $activeBylawVersion?->effective_from ? \Carbon\Carbon::parse($activeBylawVersion->effective_from)->format('Y-m-d') : date('Y-m-d')) }}">
                        <input type="hidden" name="legal_reference" class="tab-sync-legal-reference" value="{{ old('legal_reference', $activeBylawVersion?->legal_reference ?? 'قرار تعديل واعتماد معادلات المزايا') }}">
                        <input type="hidden" name="reason" class="tab-sync-reason" value="{{ old('reason', $activeBylawVersion?->reason ?? 'تحديث وتدقيق ثوابت ومكافآت نهاية الخدمة') }}">
                        <div class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label fw-bold">سن التقاعد القانوني <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="number" name="rules[retirement_age]" class="form-control text-center fw-bold" value="{{ old('rules.retirement_age', $rules['retirement_age'] ?? '') }}" required placeholder="مثال: 60">
                                    <span class="input-group-text">سنة</span>
                                </div>
                                <small class="text-muted">السن القانوني لانتهاء الخدمة الإلزامية.</small>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label fw-bold">معامل سنة الخدمة الفعلية <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="number" step="0.01" name="rules[actual_service_factor]" class="form-control text-center fw-bold" value="{{ old('rules.actual_service_factor', $rules['actual_service_factor'] ?? '') }}" required placeholder="أدخل المعامل">
                                    <span class="input-group-text">شهر/سنة</span>
                                </div>
                                <small class="text-muted">مادة 8: شهر ونصف عن كل سنة اشتراك فعلي.</small>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label fw-bold">معامل سنة الخدمة السابقة للمؤسسين <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="number" step="0.01" name="rules[previous_service_factor]" class="form-control text-center fw-bold" value="{{ old('rules.previous_service_factor', $rules['previous_service_factor'] ?? '') }}" required placeholder="أدخل المعامل">
                                    <span class="input-group-text">شهر/سنة</span>
                                </div>
                                <small class="text-muted">مادة 8: 0.2 شهر عن كل سنة سابقة.</small>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label fw-bold">الحد الأدنى لشهور الوفاة والعجز <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="number" name="rules[min_death_disability_months]" class="form-control text-center fw-bold" value="{{ old('rules.min_death_disability_months', $rules['min_death_disability_months'] ?? '') }}" required placeholder="أدخل الحد الأدنى">
                                    <span class="input-group-text">شهر</span>
                                </div>
                                <small class="text-muted">مادة 8/2: لا تقل الميزة عن هذا الحد.</small>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-bold">نسبة العجز الجزئي المستديم (%)</label>
                                <div class="input-group">
                                    <input type="number" step="0.01" name="rules[partial_disability_percentage]" class="form-control text-center" value="{{ old('rules.partial_disability_percentage', $rules['partial_disability_percentage'] ?? '') }}" placeholder="أدخل النسبة">
                                    <span class="input-group-text">% من الميزة</span>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-bold">نسبة رد الاشتراكات عند الاستقالة (%)</label>
                                <div class="input-group">
                                    <input type="number" step="0.01" name="rules[resignation_refund_percentage]" class="form-control text-center" value="{{ old('rules.resignation_refund_percentage', $rules['resignation_refund_percentage'] ?? '') }}" placeholder="أدخل النسبة">
                                    <span class="input-group-text">%</span>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-bold">عتبة الخروج الجماعي الرقابية (%)</label>
                                <div class="input-group">
                                    <input type="number" step="0.01" name="rules[mass_exit_threshold_percentage]" class="form-control text-center" value="{{ old('rules.mass_exit_threshold_percentage', $rules['mass_exit_threshold_percentage'] ?? '') }}" placeholder="أدخل النسبة">
                                    <span class="input-group-text">%</span>
                                </div>
                            </div>

                            {{-- مفتاح تفعيل مبدأ الفصل بين المهام (Maker-Checker) الشامل --}}
                            <div class="col-12 mt-2">
                                <div class="d-flex align-items-center justify-content-between p-3 rounded-3 bg-white border border-2 sanad-switch-wrapper {{ !empty($rules['enable_maker_checker']) ? 'is-checked' : '' }}" onclick="toggleSwitchViaWrapper(event, 'makerCheckerCheckBenefits')">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="form-check form-switch m-0 p-0 d-flex align-items-center">
                                            @if(auth()->user()?->hasRole('super_admin'))
                                                <input type="hidden" name="rules[enable_maker_checker]" value="0">
                                                <input class="form-check-input sanad-switch" type="checkbox" name="rules[enable_maker_checker]" id="makerCheckerCheckBenefits" value="1" {{ !empty($rules['enable_maker_checker']) ? 'checked' : '' }}>
                                            @else
                                                <input class="form-check-input sanad-switch" type="checkbox" id="makerCheckerCheckBenefits" value="1" {{ !empty($rules['enable_maker_checker']) ? 'checked' : '' }} disabled data-permanent-disabled="true">
                                            @endif
                                        </div>
                                        <div>
                                            <label class="form-check-label fw-bold text-danger mb-0" for="makerCheckerCheckBenefits" style="cursor: pointer;">
                                                تفعيل مبدأ الفصل بين المهام والرقابة الثنائية (Maker-Checker)
                                            </label>
                                            <small class="text-muted d-block" style="font-size: 0.8rem;">
                                                عند التفعيل، يُحظر لائحياً على منشئ مطالبة الميزة التأمينية أو مذكرة القروض اعتمادها وصرفها بنفسه لضمان التدقيق الداخلي المزدوج ومنع تضارب المصالح.
                                                @if(!auth()->user()?->hasRole('super_admin'))
                                                    <span class="text-danger fw-bold">(مقتصر على مدير عام النظام)</span>
                                                @endif
                                            </small>
                                        </div>
                                    </div>
                                    <span class="badge {{ !empty($rules['enable_maker_checker']) ? 'bg-success text-white' : 'bg-secondary text-white' }} px-3 py-2 rounded-pill fw-bold switch-status-badge shadow-xs" data-for="makerCheckerCheckBenefits">
                                        <i class="fas {{ !empty($rules['enable_maker_checker']) ? 'fa-check-circle' : 'fa-times-circle' }} me-1"></i>
                                        <span class="status-label">{{ !empty($rules['enable_maker_checker']) ? 'مفعل حالياً' : 'معطل' }}</span>
                                    </span>
                                </div>
                            </div>

                            {{-- مفتاح تفعيل/تعطيل خيار التحديد اليدوي لرقم الشيك --}}
                            <div class="col-12 mt-2">
                                <div class="d-flex align-items-center justify-content-between p-3 rounded-3 bg-white border border-2 sanad-switch-wrapper {{ !isset($rules['enable_manual_check_selection']) || !empty($rules['enable_manual_check_selection']) ? 'is-checked' : '' }}" onclick="toggleSwitchViaWrapper(event, 'manualCheckSelectionCheckBenefits')">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="form-check form-switch m-0 p-0 d-flex align-items-center">
                                            <input type="hidden" name="rules[enable_manual_check_selection]" value="0">
                                            <input class="form-check-input sanad-switch" type="checkbox" name="rules[enable_manual_check_selection]" id="manualCheckSelectionCheckBenefits" value="1" {{ !isset($rules['enable_manual_check_selection']) || !empty($rules['enable_manual_check_selection']) ? 'checked' : '' }}>
                                        </div>
                                        <div>
                                            <label class="form-check-label fw-bold text-dark mb-0" for="manualCheckSelectionCheckBenefits" style="cursor: pointer;">
                                                السماح باختيار وتحديد رقم الشيك يدوياً بدلاً من التلقائي الإلزامي
                                            </label>
                                            <small class="text-muted d-block" style="font-size: 0.8rem;">
                                                عند التفعيل، يتاح للمحاسب اختيار الشيك أو كتابته يدوياً من الدفتر النشط. وعند الإلغاء، تلزم المنظومة الجميع بالترقيم التسلسلي الآلي الإلزامي دون تعديل يدوي.
                                            </small>
                                        </div>
                                    </div>
                                    <span class="badge {{ !isset($rules['enable_manual_check_selection']) || !empty($rules['enable_manual_check_selection']) ? 'bg-success text-white' : 'bg-secondary text-white' }} px-3 py-2 rounded-pill fw-bold switch-status-badge shadow-xs" data-for="manualCheckSelectionCheckBenefits">
                                        <i class="fas {{ !isset($rules['enable_manual_check_selection']) || !empty($rules['enable_manual_check_selection']) ? 'fa-check-circle' : 'fa-times-circle' }} me-1"></i>
                                        <span class="status-label">{{ !isset($rules['enable_manual_check_selection']) || !empty($rules['enable_manual_check_selection']) ? 'مفعل (اختيار يدوي متاح)' : 'معطل (تسلسل تلقائي إلزامي)' }}</span>
                                    </span>
                                </div>
                            </div>

                            {{-- مفتاح تفعيل/تعطيل خصم الكسور العشرية (القروش) من صافي الميزة المنصرفة --}}
                            <div class="col-12 mt-2">
                                <div class="d-flex align-items-center justify-content-between p-3 rounded-3 bg-white border border-2 sanad-switch-wrapper {{ !isset($rules['enable_benefit_fraction_deduction']) || !empty($rules['enable_benefit_fraction_deduction']) ? 'is-checked' : '' }}" onclick="toggleSwitchViaWrapper(event, 'benefitFractionDeductionCheck')">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="form-check form-switch m-0 p-0 d-flex align-items-center">
                                            <input type="hidden" name="rules[enable_benefit_fraction_deduction]" value="0">
                                            <input class="form-check-input sanad-switch" type="checkbox" name="rules[enable_benefit_fraction_deduction]" id="benefitFractionDeductionCheck" value="1" {{ !isset($rules['enable_benefit_fraction_deduction']) || !empty($rules['enable_benefit_fraction_deduction']) ? 'checked' : '' }}>
                                        </div>
                                        <div>
                                            <label class="form-check-label fw-bold text-dark mb-0" for="benefitFractionDeductionCheck" style="cursor: pointer;">
                                                خصم الكسور العشرية (القروش) من صافي الميزة التأمينية المنصرفة وتوجيهها لإيرادات أخرى (4201)
                                            </label>
                                            <small class="text-muted d-block" style="font-size: 0.8rem;">
                                                عند التفعيل، يُصرف المبلغ بالشيك/البنك مقرباً لأقرب جنيه صحيح أدنى (بدون قروش)، وتُقيد القروش المخصومة آلياً في الجانب الدائن تحت بند «إيرادات أخرى - كسور صرف المزايا (4201)» مع إثبات كامل الاستحقاق في حساب 5101.
                                            </small>
                                        </div>
                                    </div>
                                    <span class="badge {{ !isset($rules['enable_benefit_fraction_deduction']) || !empty($rules['enable_benefit_fraction_deduction']) ? 'bg-success text-white' : 'bg-secondary text-white' }} px-3 py-2 rounded-pill fw-bold switch-status-badge shadow-xs" data-for="benefitFractionDeductionCheck">
                                        <i class="fas {{ !isset($rules['enable_benefit_fraction_deduction']) || !empty($rules['enable_benefit_fraction_deduction']) ? 'fa-check-circle' : 'fa-times-circle' }} me-1"></i>
                                        <span class="status-label">{{ !isset($rules['enable_benefit_fraction_deduction']) || !empty($rules['enable_benefit_fraction_deduction']) ? 'مفعل (جبر الكسور لإيرادات أخرى)' : 'معطل (صرف كامل بالقروش)' }}</span>
                                    </span>
                                </div>
                            </div>

                            {{-- مفتاح تفعيل شرط الحد الأدنى للموارد السنوية (المادة 5) --}}
                            <div class="col-12 mt-2">
                                <div class="p-3 rounded-3 bg-white border border-2">
                                    <div class="d-flex align-items-center justify-content-between">
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="form-check form-switch m-0 p-0 d-flex align-items-center">
                                                <input type="hidden" name="rules[enforce_min_annual_resources]" value="0">
                                                <input class="form-check-input sanad-switch" type="checkbox" name="rules[enforce_min_annual_resources]" id="enforceMinResourcesCheck" value="1" {{ !isset($rules['enforce_min_annual_resources']) || !empty($rules['enforce_min_annual_resources']) ? 'checked' : '' }} onchange="toggleMinResourcesExpiry(this)">
                                            </div>
                                            <div>
                                                <label class="form-check-label fw-bold text-dark mb-0" for="enforceMinResourcesCheck" style="cursor: pointer;">
                                                    تفعيل شرط الحد الأدنى للموارد السنوية (المادة 5)
                                                </label>
                                                <small class="text-muted d-block" style="font-size: 0.8rem;">
                                                    اشتراط تحقيق الحد الأدنى من الموارد السنوية للصندوق لصرف المزايا وفقاً للمادة 5 من اللائحة.
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                    <div id="minResourcesExpirySection" class="mt-3 pt-2 border-top {{ (!isset($rules['enforce_min_annual_resources']) || !empty($rules['enforce_min_annual_resources'])) ? 'd-none' : '' }}">
                                        <label class="form-label fw-bold text-danger mb-1">
                                            تاريخ انتهاء التعطيل <span class="text-danger">*</span>
                                        </label>
                                        <input type="date" name="rules[min_resources_enforcement_until]" class="form-control" style="max-width: 250px;" value="{{ old('rules.min_resources_enforcement_until', $rules['min_resources_enforcement_until'] ?? '') }}" placeholder="YYYY-MM-DD">
                                        <small class="text-muted d-block mt-1">لا يوجد تاريخ افتراضي (إلزامي عند التعطيل المؤقت ويعود الفحص تلقائياً بعد انقضائه).</small>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- شريط توضيح تاريخ السريان اللائحي الموحد --}}
                        <div class="col-12 mt-3">
                            <div class="alert alert-light border border-primary border-opacity-50 rounded-4 p-3 d-flex align-items-center justify-content-between flex-wrap gap-3 shadow-xs">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="bg-primary bg-opacity-10 text-primary p-2 rounded-circle fs-4">
                                        <i class="fas fa-calendar-check"></i>
                                    </div>
                                    <div>
                                        <h6 class="fw-bold mb-1 text-dark">سريان التعديل اللائحي لمعادلات وثوابت المزايا</h6>
                                        <div class="small text-muted">
                                            سيتم حفظ واعتماد هذه المعادلات ضمن الإصدار اللائحي الموحد الساري اعتباراً من:
                                            <span class="badge bg-primary px-2 py-1 fs-6 sync-display-date">{{ old('effective_from', isset($activeBylawVersion) && $activeBylawVersion?->effective_from ? \Carbon\Carbon::parse($activeBylawVersion->effective_from)->format('Y-m-d') : date('Y-m-d')) }}</span>
                                            <span class="ms-1 text-primary fw-bold">(المحدد في شريط الإصدار برأس الصفحة)</span>
                                        </div>
                                    </div>
                                </div>
                                <button type="button" class="btn btn-outline-primary btn-sm rounded-pill fw-bold" onclick="document.getElementById('masterSettingsBylawHeader').scrollIntoView({behavior: 'smooth'})">
                                    <i class="fas fa-edit me-1"></i> مراجعة أو تغيير تاريخ السريان
                                </button>
                            </div>
                        </div>

                        <div class="mt-4 text-end settings-submit-container">
                            <div class="settings-locked-notice align-items-center justify-content-end gap-2 text-muted small py-2">
                                <i class="fas fa-lock text-secondary"></i>
                                <span>الخلايا في وضع العرض فقط. اضغط على <strong>زر التعديل</strong> بالأعلى أو برأس القسم لتنشيط الحقول وحفظ التعديلات.</span>
                            </div>
                            <button type="submit" class="btn btn-primary px-4 fw-bold shadow-sm">
                                <i class="fas fa-save me-1"></i> حفظ وتسجيل إصدار لائحياً لمحرك المزايا
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- ب. أنواع المزايا التأمينية التفصيلية -->
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-white border-bottom py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <h5 class="mb-0 fw-bold text-primary"><i class="fas fa-list-check me-2"></i> جدول أنواع المزايا وحالات الصرف اللائحية</h5>
                        <small class="text-muted">هذا الجدول هو المصدر الحصري للحالات التي تظهر في قائمة اختيار سبب الاستحقاق عند إنشاء مطالبات المزايا</small>
                    </div>
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <span class="badge bg-primary bg-opacity-10 text-primary border border-primary px-3 py-2 rounded-pill small">
                            <i class="fas fa-link me-1"></i> الثوابت المالية مستمدة آلياً من القسم (أ) والدراسة الاكتوارية السارية
                        </span>
                        @can('settings.benefit_types.manage')
                        <button type="button" class="btn btn-sm btn-success fw-bold px-3 shadow-xs" data-bs-toggle="modal" data-bs-target="#addBenefitTypeModal">
                            <i class="fas fa-plus me-1"></i> إضافة حالة / ميزة جديدة
                        </button>
                        <form action="{{ route('benefitTypes.restoreDefaults') }}" method="POST" class="d-inline" onsubmit="return confirm('تأكيد استعادة حالات المزايا اللائحية الافتراضية المعتمدة وفق القرار 548 لسنة 1994؟');">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-secondary fw-bold px-2 shadow-xs" title="استعادة أو تحديث الحالات الـ 7 القياسية للائحة">
                                <i class="fas fa-sync-alt me-1"></i> استعادة حالات اللائحة (قرار 548)
                            </button>
                        </form>
                        @endcan
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover text-center align-middle mb-0" style="font-size: 0.9rem;">
                            <thead class="table-dark">
                                <tr>
                                    <th>اسم الميزة</th>
                                    <th>طريقة الحساب</th>
                                    <th>تاريخ السريان</th>
                                    <th>الثوابت المالية المطبقة (مرآة اللائحة)</th>
                                    <th>موافقة لجنة؟</th>
                                    <th>الحالة</th>
                                    <th>إجراءات</th>
                                </tr>
                            </thead>
                            <tbody>
                                @isset($benefitTypes)
                                    @forelse($benefitTypes as $benefit)
                                    <tr>
                                        <td class="fw-bold text-start">{{ $benefit->name }}<br><small class="text-muted"><code>{{ $benefit->code }}</code></small></td>
                                        <td><span class="badge bg-secondary">{{ $benefit->calculation_method }}</span></td>
                                        <td style="min-width: 120px;">
                                            <div class="mb-1"><span class="text-success">من:</span> {{ optional($benefit->effective_from)->format('Y-m-d') }}</div>
                                            <div><span class="text-danger">إلى:</span> {{ $benefit->effective_to ? $benefit->effective_to->format('Y-m-d') : 'مستمر' }}</div>
                                        </td>
                                        <td class="text-start" style="font-size: 0.85rem; min-width: 180px;">
                                            @if($benefit->actual_service_factor) <span class="badge bg-info text-dark mb-1">معامل فعلي: {{ $benefit->actual_service_factor }}</span> @endif
                                            @if($benefit->previous_service_factor) <span class="badge bg-info text-dark mb-1">معامل سابقة: {{ $benefit->previous_service_factor }}</span> @endif
                                            @if($benefit->min_months_limit) <span class="badge bg-danger mb-1">حد أدنى: {{ $benefit->min_months_limit }} أشهر</span> @endif
                                            @if($benefit->percentage_of_other_benefit) <span class="badge bg-warning text-dark mb-1">نسبة ميزة: {{ $benefit->percentage_of_other_benefit }}%</span> @endif
                                            @if($benefit->refund_percentage) <span class="badge bg-dark text-white mb-1">استرداد: {{ $benefit->refund_percentage }}%</span> @endif
                                            @if($benefit->min_years_threshold) <span class="badge bg-primary mb-1">حد سنوات: {{ $benefit->min_years_threshold }}</span> @endif
                                        </td>
                                        <td>{!! $benefit->requires_committee_approval ? '<span class="badge bg-warning text-dark">نعم</span>' : '<span class="badge bg-light text-dark">لا</span>' !!}</td>
                                        <td>{!! $benefit->is_active ? '<span class="badge bg-success">ساري</span>' : '<span class="badge bg-danger">متوقف</span>' !!}</td>
                                        <td>
                                            <div class="d-flex align-items-center justify-content-center gap-1">
                                                <button type="button" class="btn btn-sm btn-outline-primary settings-action-btn" data-bs-toggle="modal" data-bs-target="#editBenefitModal{{ $benefit->id }}" title="تعديل الضوابط والمسمى">
                                                    <i class="fas fa-sliders-h me-1"></i> إدارة الضوابط
                                                </button>
                                                @can('settings.benefit_types.manage')
                                                <form action="{{ route('benefitTypes.destroy', $benefit->id) }}" method="POST" class="d-inline" onsubmit="return confirm('تأكيد حذف حالة الميزة [{{ $benefit->name }}]؟ لا يمكن التراجع إذا كانت غير مرتبطة بمطالبات.');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-outline-danger settings-action-btn" title="حذف">
                                                        <i class="fas fa-trash-alt"></i>
                                                    </button>
                                                </form>
                                                @endcan
                                            </div>
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="7" class="py-5 text-center text-muted">
                                            <i class="fas fa-folder-open fa-3x text-secondary opacity-50 mb-3 d-block"></i>
                                            <h6 class="fw-bold text-dark">لا توجد حالات أو أنواع مزايا مسجلة حالياً</h6>
                                            <p class="small text-muted mb-3">يمكنك إضافة حالة ميزة جديدة أو استعادة الحالات القياسية المعتمدة في اللائحة التأسيسية للصندوق (قرار 548 لسنة 1994).</p>
                                            <div class="d-flex justify-content-center gap-2">
                                                <button type="button" class="btn btn-sm btn-success fw-bold px-3" data-bs-toggle="modal" data-bs-target="#addBenefitTypeModal">
                                                    <i class="fas fa-plus me-1"></i> إضافة حالة / ميزة جديدة
                                                </button>
                                                <form action="{{ route('benefitTypes.restoreDefaults') }}" method="POST" class="d-inline">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-primary fw-bold px-3">
                                                        <i class="fas fa-sync-alt me-1"></i> استعادة حالات اللائحة المعتمدة (قرار 548)
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                    @endforelse
                                @endisset
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- ج. نسب سن الخروج (جدول المعاش المبكر) -->
            <div class="card shadow-sm border-0">
                <div class="card-header bg-dark text-white py-3 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-bold"><i class="fas fa-chart-line me-2"></i> نسب سن الخروج (المعاش المبكر وانتهاء الخدمة لغير التقاعد القانوني)</h5>
                    <button type="button" class="btn btn-sm btn-warning fw-bold rounded-pill px-3 shadow-xs btn-section-edit-toggle" onclick="toggleSettingsEditMode()">
                        <i class="fas fa-edit me-1"></i> <span>تعديل</span>
                    </button>
                </div>
                <div class="card-body">
                    <form action="{{ route('settings.exitAge.store') }}" method="POST" class="mb-4">
                        @csrf
                        <div class="row align-items-end g-2">
                            <div class="col-md-5"><label class="fw-bold">سن الخروج</label><input type="number" name="exit_age" class="form-control text-center" required placeholder="مثال: 50"></div>
                            <div class="col-md-5"><label class="fw-bold">النسبة العشرية (من 0.00 إلى 1.00)</label><input type="number" step="0.0001" min="0" max="1" name="percentage" class="form-control text-center" required placeholder="مثال: 0.7500"></div>
                            <div class="col-md-2"><button type="submit" class="btn btn-success w-100 fw-bold settings-action-btn"><i class="fas fa-plus"></i> إضافة نسبة</button></div>
                        </div>
                    </form>
                    <div class="table-responsive" style="max-height: 350px; overflow-y: auto;">
                        <table class="table table-bordered table-hover text-center align-middle">
                            <thead class="table-dark" style="position: sticky; top: 0;">
                                <tr><th>سن الخروج</th><th>النسبة العشرية (0.00 إلى 1.00)</th><th>إجراءات</th></tr>
                            </thead>
                            <tbody>
                                @foreach($exitAgePercentages as $percent)
                                <tr>
                                    <form action="{{ route('settings.exitAge.update', $percent->id) }}" method="POST">
                                        @csrf @method('PUT')
                                        <td><input type="number" name="exit_age" class="form-control text-center" value="{{ $percent->exit_age }}" required></td>
                                        <td><input type="number" step="0.0001" min="0" max="1" name="percentage" class="form-control text-center" value="{{ $percent->percentage }}" required></td>
                                        <td>
                                            <button type="submit" class="btn btn-sm btn-primary settings-action-btn">حفظ</button>
                                    </form>
                                            <form action="{{ route('settings.exitAge.destroy', $percent->id) }}" method="POST" class="d-inline">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-danger settings-action-btn" onclick="return confirm('تأكيد الحذف؟')">حذف</button>
                                            </form>
                                        </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
