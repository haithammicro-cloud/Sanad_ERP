        <div class="tab-pane fade {{ $activeTab === 'loans' ? 'show active' : '' }}" id="loans">
            
            @if(isset($activeStudy))
            <div class="alert alert-info border-0 shadow-sm d-flex flex-wrap align-items-center justify-content-between p-3 mb-4 rounded-3">
                <div class="d-flex align-items-center gap-2">
                    <i class="fas fa-info-circle fa-lg text-info"></i>
                    <div>
                        <strong>مرآة حدود وقواعد السلف والقروض (SET-07):</strong>
                        تُشتق سقوف القروض ({{ $activeStudy->max_loan_percentage_of_contributions }}%) ومدة السداد ({{ $activeStudy->max_loan_duration_months }} شهر) ونسبة العائد ({{ $activeStudy->loan_interest_rate }}%) آلياً من
                        <span class="badge bg-primary fs-6">الدراسة الاكتوارية الحالية رقم ({{ $activeStudy->study_number }}) - {{ $activeStudy->study_name }}</span>
                    </div>
                </div>
                <a href="{{ route('actuarial_studies.show', $activeStudy->id) }}#tab-loans" class="btn btn-sm btn-primary fw-bold rounded-pill px-3 mt-2 mt-md-0">
                    <i class="fas fa-external-link-alt me-1"></i> فتح ملف الدراسة لتعديل ضوابط القروض
                </a>
            </div>
            @endif
            
            <!-- أ. القواعد اللائحية للسلف -->
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-dark text-white py-3 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-bold"><i class="fas fa-hand-holding-usd me-2"></i> شروط وقواعد منح وسداد وتسوية السلف والقروض</h5>
                    <button type="button" class="btn btn-sm btn-warning fw-bold rounded-pill px-3 shadow-xs btn-section-edit-toggle" onclick="toggleSettingsEditMode()">
                        <i class="fas fa-edit me-1"></i> <span>تعديل</span>
                    </button>
                </div>
                <div class="card-body p-4 bg-light">
                    <form action="{{ route('settings.fund.rules.update') }}" method="POST" id="loansForm">
                        @csrf
                        <input type="hidden" name="redirect_tab" value="loans">
                        <input type="hidden" name="effective_from" class="tab-sync-effective-from" value="{{ old('effective_from', isset($activeBylawVersion) && $activeBylawVersion?->effective_from ? \Carbon\Carbon::parse($activeBylawVersion->effective_from)->format('Y-m-d') : date('Y-m-d')) }}">
                        <input type="hidden" name="legal_reference" class="tab-sync-legal-reference" value="{{ old('legal_reference', $activeBylawVersion?->legal_reference ?? 'قرار تعديل واعتماد قواعد السلف والرقابة') }}">
                        <input type="hidden" name="reason" class="tab-sync-reason" value="{{ old('reason', $activeBylawVersion?->reason ?? 'تحديث وتدقيق شروط السلف وضوابط السيولة') }}">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label fw-bold">الحد الأقصى للقرض من اشتراكات العضو (%)</label>
                                <div class="input-group">
                                    <input type="number" step="0.01" name="rules[max_loan_percentage_member]" class="form-control text-center fw-bold text-primary" value="{{ old('rules.max_loan_percentage_member', $rules['max_loan_percentage_member'] ?? '') }}" required placeholder="أدخل النسبة (مثال: 75)">
                                    <span class="input-group-text fw-bold">%</span>
                                </div>
                                <small class="text-muted d-block mt-1">المادة 12 من لائحة السلف: سقف القرض 75% من رصيد الاشتراكات المسددة للعضو.</small>
                                <input type="hidden" name="rules[loan_max_multiplier]" value="{{ $rules['loan_max_multiplier'] ?? 5 }}">
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-bold">الحد الأقصى لأشهر السداد</label>
                                <div class="input-group">
                                    <input type="number" name="rules[loan_max_term_months]" class="form-control text-center fw-bold" value="{{ old('rules.loan_max_term_months', $rules['loan_max_term_months'] ?? '') }}" required placeholder="أدخل المدة (مثال: 36)">
                                    <span class="input-group-text">شهر</span>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-bold">المصاريف الإدارية / عائد السلفة (%)</label>
                                <div class="input-group">
                                    <input type="number" step="0.01" name="rules[loan_interest_rate]" class="form-control text-center fw-bold" value="{{ old('rules.loan_interest_rate', $rules['loan_interest_rate'] ?? '') }}" required placeholder="أدخل النسبة (مثال: 12.5)">
                                    <span class="input-group-text">%</span>
                                </div>
                            </div>

                            {{-- قسم ضوابط غرامات التأخير ومعدل استثمار الفرصة البديلة --}}
                            <div class="col-12">
                                <div class="p-3 bg-white rounded border border-2 border-primary shadow-sm mt-1">
                                    <div class="d-flex align-items-center justify-content-between mb-3 border-bottom pb-2">
                                        <div class="d-flex align-items-center">
                                            <i class="fas fa-percentage text-primary fs-5 me-2"></i>
                                            <h6 class="fw-bold mb-0 text-dark">معدلات غرامات التأخير وعائد استثمار الفرصة البديلة (الخصم المشترك من المتأخرات)</h6>
                                        </div>
                                        <span class="badge bg-primary bg-opacity-10 text-primary border border-primary px-3 py-1">
                                            يخصمان معاً عند التأخير مع مرونة تفعيل/تعطيل كل منهما
                                        </span>
                                    </div>
                                    <div class="row g-3">
                                        {{-- المكون 1: غرامة التأخير --}}
                                        <div class="col-md-6">
                                            <div class="p-3 bg-light rounded border border-danger border-opacity-25 h-100">
                                                <div class="d-flex align-items-center justify-content-between p-2 px-3 rounded bg-white border border-2 sanad-switch-wrapper mb-2 {{ !empty($rules['enable_loan_delay_penalty']) ? 'is-checked' : '' }}" onclick="toggleSwitchViaWrapper(event, 'enableDelayPenalty')">
                                                    <div class="d-flex align-items-center gap-2">
                                                        <div class="form-check form-switch m-0 p-0 d-flex align-items-center">
                                                            <input type="hidden" name="rules[enable_loan_delay_penalty]" value="0">
                                                            <input class="form-check-input sanad-switch" type="checkbox" name="rules[enable_loan_delay_penalty]" id="enableDelayPenalty" value="1" {{ !empty($rules['enable_loan_delay_penalty']) ? 'checked' : '' }}>
                                                        </div>
                                                        <label class="form-check-label fw-bold text-danger mb-0" for="enableDelayPenalty" style="cursor: pointer;">
                                                            <i class="fas fa-exclamation-triangle me-1"></i> تفعيل تطبيق غرامة التأخير
                                                        </label>
                                                    </div>
                                                    <span class="badge {{ !empty($rules['enable_loan_delay_penalty']) ? 'bg-success text-white' : 'bg-secondary text-white' }} px-3 py-2 rounded-pill fw-bold switch-status-badge shadow-xs" data-for="enableDelayPenalty">
                                                        <i class="fas {{ !empty($rules['enable_loan_delay_penalty']) ? 'fa-check-circle' : 'fa-times-circle' }} me-1"></i>
                                                        <span class="status-label">{{ !empty($rules['enable_loan_delay_penalty']) ? 'مفعل حالياً' : 'معطل' }}</span>
                                                    </span>
                                                </div>
                                                <label class="form-label small fw-bold text-muted">نسبة غرامة التأخير (%)</label>
                                                <div class="input-group">
                                                    <input type="number" step="0.01" name="rules[loan_delay_penalty_percentage]" class="form-control text-center fw-bold text-danger" value="{{ old('rules.loan_delay_penalty_percentage', $rules['loan_delay_penalty_percentage'] ?? '') }}" required placeholder="أدخل النسبة (مثال: 5)">
                                                    <span class="input-group-text bg-danger bg-opacity-10 text-danger fw-bold">% شهرياً</span>
                                                </div>
                                                <small class="text-muted d-block mt-1">غرامة التأخير المقررة لائحياً بنص المادة 17 بند 12 (افتراضياً 5.00% شهرياً).</small>
                                            </div>
                                        </div>

                                        {{-- المكون 2: استثمار الفرصة البديلة --}}
                                        <div class="col-md-6">
                                            <div class="p-3 bg-light rounded border border-primary border-opacity-25 h-100">
                                                <div class="d-flex align-items-center justify-content-between p-2 px-3 rounded bg-white border border-2 sanad-switch-wrapper mb-2 {{ !empty($rules['enable_loan_opportunity_cost']) ? 'is-checked' : '' }}" onclick="toggleSwitchViaWrapper(event, 'enableOpportunityCost')">
                                                    <div class="d-flex align-items-center gap-2">
                                                        <div class="form-check form-switch m-0 p-0 d-flex align-items-center">
                                                            <input type="hidden" name="rules[enable_loan_opportunity_cost]" value="0">
                                                            <input class="form-check-input sanad-switch" type="checkbox" name="rules[enable_loan_opportunity_cost]" id="enableOpportunityCost" value="1" {{ !empty($rules['enable_loan_opportunity_cost']) ? 'checked' : '' }}>
                                                        </div>
                                                        <label class="form-check-label fw-bold text-primary mb-0" for="enableOpportunityCost" style="cursor: pointer;">
                                                            <i class="fas fa-chart-line me-1"></i> تفعيل تطبيق معدل استثمار الفرصة البديلة
                                                        </label>
                                                    </div>
                                                    <span class="badge {{ !empty($rules['enable_loan_opportunity_cost']) ? 'bg-success text-white' : 'bg-secondary text-white' }} px-3 py-2 rounded-pill fw-bold switch-status-badge shadow-xs" data-for="enableOpportunityCost">
                                                        <i class="fas {{ !empty($rules['enable_loan_opportunity_cost']) ? 'fa-check-circle' : 'fa-times-circle' }} me-1"></i>
                                                        <span class="status-label">{{ !empty($rules['enable_loan_opportunity_cost']) ? 'مفعل حالياً' : 'معطل' }}</span>
                                                    </span>
                                                </div>
                                                <label class="form-label small fw-bold text-muted">معدل استثمار الفرصة البديلة (%)</label>
                                                <div class="input-group">
                                                    <input type="number" step="0.01" name="rules[loan_delay_rate]" class="form-control text-center fw-bold text-primary" value="{{ old('rules.loan_delay_rate', $rules['loan_delay_rate'] ?? '') }}" required placeholder="أدخل المعدل (مثال: 5)">
                                                    <span class="input-group-text bg-primary bg-opacity-10 text-primary fw-bold">% سنوياً</span>
                                                </div>
                                                <small class="text-muted d-block mt-1">عائد استثمار أموال الصندوق / الفرصة البديلة المحاسبية (افتراضياً 12.50% سنوياً).</small>
                                            </div>
                                        </div>

                                        {{-- تنبيه وإرشاد لآلية الحفظ --}}
                                        <div class="col-12">
                                            <div class="alert alert-light border border-info border-opacity-50 py-2 px-3 my-1 d-flex align-items-center justify-content-between flex-wrap gap-2 small text-dark rounded-3 shadow-xs">
                                                <div class="d-flex align-items-center gap-2">
                                                    <i class="fas fa-info-circle text-primary fs-5"></i>
                                                    <span><strong>تنبيه لآلية الحفظ:</strong> تعديل حالة أي بند (تفعيل أو تعطيل) لا يُعتمد تلقائياً بمجرد النقر، بل يتطلب النزول لأسفل القسم والضغط على زر <strong>"حفظ وتسجيل إصدار لائحياً لشروط السلف"</strong> لتوثيق تاريخ السريان القانوني واعتماده رسمياً.</span>
                                                </div>
                                                <span class="badge bg-warning text-dark border border-warning px-2 py-1"><i class="fas fa-save me-1"></i> يتطلب ضغط زر الحفظ بالأسفل</span>
                                            </div>
                                        </div>

                                        {{-- طريقة احتساب الفرصة البديلة --}}
                                        <div class="col-md-6">
                                            <label class="form-label fw-bold text-dark">
                                                <i class="fas fa-sliders-h text-primary me-1"></i> طريقة حساب معدل استثمار الفرصة البديلة
                                            </label>
                                            <select name="rules[loan_delay_calculation_mode]" class="form-select fw-bold border-primary">
                                                <option value="annual_cumulative" {{ old('rules.loan_delay_calculation_mode', $rules['loan_delay_calculation_mode'] ?? 'monthly_cumulative') === 'annual_cumulative' ? 'selected' : '' }}>
                                                    عن كل سنة تأخير (تراكمية سنوية بالتناسب مع عدد أيام التأخير)
                                                </option>
                                                <option value="monthly_cumulative" {{ old('rules.loan_delay_calculation_mode', $rules['loan_delay_calculation_mode'] ?? 'monthly_cumulative') === 'monthly_cumulative' ? 'selected' : '' }}>
                                                    عن كل شهر تأخير (تراكمية شهرية)
                                                </option>
                                                <option value="flat_on_overdue_total" {{ old('rules.loan_delay_calculation_mode', $rules['loan_delay_calculation_mode'] ?? 'monthly_cumulative') === 'flat_on_overdue_total' ? 'selected' : '' }}>
                                                    عن إجمالي قيمة المتأخرات (مقطوعة لمرة واحدة)
                                                </option>
                                            </select>
                                            <small class="text-muted d-block mt-1">تحديد سريان معدل الفرصة البديلة زمنياً (سنوي نسبي / شهري / مقطوع لمرة واحدة).</small>
                                        </div>

                                        {{-- وعاء الاحتساب والخصم من المتأخرات --}}
                                        <div class="col-md-6">
                                            <label class="form-label fw-bold text-dark">
                                                <i class="fas fa-coins text-warning me-1"></i> وعاء الخصم من المتأخرات (أصل المبلغ أم إجمالي المتأخرات)
                                            </label>
                                            <select name="rules[loan_delay_base]" class="form-select fw-bold border-primary">
                                                <option value="principal" {{ old('rules.loan_delay_base', $rules['loan_delay_base'] ?? 'principal') === 'principal' ? 'selected' : '' }}>
                                                    على أصل المبلغ / القسط فقط (لائحي - استبعاد الفائدة الإدارية)
                                                </option>
                                                <option value="total" {{ old('rules.loan_delay_base', $rules['loan_delay_base'] ?? 'principal') === 'total' ? 'selected' : '' }}>
                                                    على إجمالي المتأخرات (شاملاً الفائدة - اعتبار كامل القسط ديناً نافذاً)
                                                </option>
                                            </select>
                                            <small class="text-muted d-block mt-1">تحديد وعاء الخصم المالي الذي تطبق عليه الغرامة والفرصة البديلة.</small>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-bold">فائدة التأخير السنوية للاشتراكات المتأخرة والإعارات (%)</label>
                                <div class="input-group">
                                    <input type="number" step="0.01" name="rules[secondment_delay_interest_rate]" class="form-control text-center" value="{{ old('rules.secondment_delay_interest_rate', $rules['secondment_delay_interest_rate'] ?? '') }}" placeholder="أدخل النسبة (مثال: 12.5)">
                                    <span class="input-group-text">%</span>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-bold">الحد الأقصى للصرف النقدي دون شيك</label>
                                <div class="input-group">
                                    <input type="number" step="0.01" name="rules[max_cash_payment_amount]" class="form-control text-center" value="{{ old('rules.max_cash_payment_amount', $rules['max_cash_payment_amount'] ?? '') }}" placeholder="أدخل الحد الأقصى (مثال: 500)">
                                    <span class="input-group-text">{{ fund_currency() }}</span>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-bold">سقف رصيد الخزينة المسموح به</label>
                                <div class="input-group">
                                    <input type="number" step="0.01" name="rules[max_cash_on_hand]" class="form-control text-center" value="{{ old('rules.max_cash_on_hand', $rules['max_cash_on_hand'] ?? '') }}" placeholder="أدخل سقف الخزينة (مثال: 10000)">
                                    <span class="input-group-text">{{ fund_currency() }}</span>
                                </div>
                            </div>

                            <div class="col-12">
                                @php
                                    $isAllocateFirstEnabled = array_key_exists('allocate_loan_fractions_to_first_installment', $rules ?? [])
                                        ? !empty($rules['allocate_loan_fractions_to_first_installment'])
                                        : true;
                                @endphp
                                <div class="d-flex align-items-center justify-content-between p-2 px-3 rounded bg-white border border-2 sanad-switch-wrapper mt-2 {{ $isAllocateFirstEnabled ? 'is-checked' : '' }}" onclick="toggleSwitchViaWrapper(event, 'allocateFirstInstallmentCheck')">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="form-check form-switch m-0 p-0 d-flex align-items-center">
                                            <input type="hidden" name="rules[allocate_loan_fractions_to_first_installment]" value="0">
                                            <input class="form-check-input sanad-switch" type="checkbox" name="rules[allocate_loan_fractions_to_first_installment]" id="allocateFirstInstallmentCheck" value="1" {{ $isAllocateFirstEnabled ? 'checked' : '' }}>
                                        </div>
                                        <div>
                                            <label class="form-check-label fw-bold text-primary mb-0" for="allocateFirstInstallmentCheck" style="cursor: pointer;">
                                                <i class="fas fa-divide me-1"></i> جمع كسور الأقساط وإضافتها للقسط الأول (لتساوي باقي الأقساط)
                                            </label>
                                            <small class="text-muted d-block" style="font-size: 0.75rem;">سياسة LN-20: تثبيت باقي الأقساط كأرقام صحيحة متساوية وتجميع الكسور في القسط الأول حسب تاريخ السريان.</small>
                                        </div>
                                    </div>
                                    <span class="badge {{ $isAllocateFirstEnabled ? 'bg-success text-white' : 'bg-secondary text-white' }} px-3 py-2 rounded-pill fw-bold switch-status-badge shadow-xs" data-for="allocateFirstInstallmentCheck">
                                        <i class="fas {{ $isAllocateFirstEnabled ? 'fa-check-circle' : 'fa-times-circle' }} me-1"></i>
                                        <span class="status-label">{{ $isAllocateFirstEnabled ? 'مفعل حالياً' : 'معطل' }}</span>
                                    </span>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="d-flex align-items-center justify-content-between p-2 px-3 rounded bg-white border border-2 sanad-switch-wrapper mt-2 {{ !empty($rules['waive_future_interest_on_early_settle']) ? 'is-checked' : '' }}" onclick="toggleSwitchViaWrapper(event, 'waiveCheck')">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="form-check form-switch m-0 p-0 d-flex align-items-center">
                                            <input type="hidden" name="rules[waive_future_interest_on_early_settle]" value="0">
                                            <input class="form-check-input sanad-switch" type="checkbox" name="rules[waive_future_interest_on_early_settle]" id="waiveCheck" value="1" {{ !empty($rules['waive_future_interest_on_early_settle']) ? 'checked' : '' }}>
                                        </div>
                                        <label class="form-check-label fw-bold text-success mb-0" for="waiveCheck" style="cursor: pointer;">
                                            إسقاط وتجنيب الفوائد المستقبلية عند التسوية المبكرة (استرداد أصل القرض)
                                        </label>
                                    </div>
                                    <span class="badge {{ !empty($rules['waive_future_interest_on_early_settle']) ? 'bg-success text-white' : 'bg-secondary text-white' }} px-3 py-2 rounded-pill fw-bold switch-status-badge shadow-xs" data-for="waiveCheck">
                                        <i class="fas {{ !empty($rules['waive_future_interest_on_early_settle']) ? 'fa-check-circle' : 'fa-times-circle' }} me-1"></i>
                                        <span class="status-label">{{ !empty($rules['waive_future_interest_on_early_settle']) ? 'مفعل حالياً' : 'معطل' }}</span>
                                    </span>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="d-flex align-items-center justify-content-between p-2 px-3 rounded bg-white border border-2 sanad-switch-wrapper mt-2 {{ !empty($rules['enable_maker_checker']) ? 'is-checked' : '' }}" onclick="toggleSwitchViaWrapper(event, 'makerCheckerCheck')">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="form-check form-switch m-0 p-0 d-flex align-items-center">
                                            @if(auth()->user()?->hasRole('super_admin'))
                                                <input type="hidden" name="rules[enable_maker_checker]" value="0">
                                                <input class="form-check-input sanad-switch" type="checkbox" name="rules[enable_maker_checker]" id="makerCheckerCheck" value="1" {{ !empty($rules['enable_maker_checker']) ? 'checked' : '' }}>
                                            @else
                                                <input class="form-check-input sanad-switch" type="checkbox" id="makerCheckerCheck" value="1" {{ !empty($rules['enable_maker_checker']) ? 'checked' : '' }} disabled data-permanent-disabled="true">
                                            @endif
                                        </div>
                                        <div>
                                            <label class="form-check-label fw-bold text-danger mb-0" for="makerCheckerCheck" style="cursor: pointer;">
                                                تفعيل مبدأ الفصل بين المهام (Maker-Checker)
                                            </label>
                                            @if(!auth()->user()?->hasRole('super_admin'))
                                                <small class="text-muted d-block" style="font-size: 0.75rem;">(مغلق ومحمي - مقتصر على مدير عام النظام)</small>
                                            @endif
                                        </div>
                                    </div>
                                    <span class="badge {{ !empty($rules['enable_maker_checker']) ? 'bg-success text-white' : 'bg-secondary text-white' }} px-3 py-2 rounded-pill fw-bold switch-status-badge shadow-xs" data-for="makerCheckerCheck">
                                        <i class="fas {{ !empty($rules['enable_maker_checker']) ? 'fa-check-circle' : 'fa-times-circle' }} me-1"></i>
                                        <span class="status-label">{{ !empty($rules['enable_maker_checker']) ? 'مفعل حالياً' : 'معطل' }}</span>
                                    </span>
                                </div>
                            </div>

                            <div class="col-12 mt-2">
                                <div class="d-flex align-items-center justify-content-between p-2 px-3 rounded bg-white border border-2 sanad-switch-wrapper {{ !isset($rules['enable_manual_check_selection']) || !empty($rules['enable_manual_check_selection']) ? 'is-checked' : '' }}" onclick="toggleSwitchViaWrapper(event, 'manualCheckSelectionCheckLoans')">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="form-check form-switch m-0 p-0 d-flex align-items-center">
                                            <input type="hidden" name="rules[enable_manual_check_selection]" value="0">
                                            <input class="form-check-input sanad-switch" type="checkbox" name="rules[enable_manual_check_selection]" id="manualCheckSelectionCheckLoans" value="1" {{ !isset($rules['enable_manual_check_selection']) || !empty($rules['enable_manual_check_selection']) ? 'checked' : '' }}>
                                        </div>
                                        <div>
                                            <label class="form-check-label fw-bold text-dark mb-0" for="manualCheckSelectionCheckLoans" style="cursor: pointer;">
                                                السماح باختيار وتحديد رقم الشيك يدوياً بدلاً من التلقائي الإلزامي
                                            </label>
                                            <small class="text-muted d-block" style="font-size: 0.75rem;">
                                                عند التفعيل، يتاح للمحاسب اختيار الشيك أو كتابته يدوياً من الدفتر النشط. وعند الإلغاء، تلزم المنظومة الجميع بالترقيم التسلسلي الآلي الإلزامي.
                                            </small>
                                        </div>
                                    </div>
                                    <span class="badge {{ !isset($rules['enable_manual_check_selection']) || !empty($rules['enable_manual_check_selection']) ? 'bg-success text-white' : 'bg-secondary text-white' }} px-3 py-2 rounded-pill fw-bold switch-status-badge shadow-xs" data-for="manualCheckSelectionCheckLoans">
                                        <i class="fas {{ !isset($rules['enable_manual_check_selection']) || !empty($rules['enable_manual_check_selection']) ? 'fa-check-circle' : 'fa-times-circle' }} me-1"></i>
                                        <span class="status-label">{{ !isset($rules['enable_manual_check_selection']) || !empty($rules['enable_manual_check_selection']) ? 'مفعل (اختيار يدوي متاح)' : 'معطل (تسلسل تلقائي إلزامي)' }}</span>
                                    </span>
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
                                        <h6 class="fw-bold mb-1 text-dark">سريان التعديل اللائحي لشروط وقواعد السلف</h6>
                                        <div class="small text-muted">
                                            سيتم حفظ واعتماد هذه الشروط ضمن الإصدار اللائحي الموحد الساري اعتباراً من:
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
                                <i class="fas fa-save me-1"></i> حفظ وتسجيل إصدار لائحياً لشروط السلف
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- ب. أرشيف فترات الثوابت التاريخية (SG-09: توثيق أرشفة غير مرتبط بمحرك الحساب النشط) -->
            <div class="alert alert-info py-2 px-3 small my-3 border-start border-4 border-info">
                <i class="fas fa-info-circle me-1"></i>
                <strong>سجل التوثيق التاريخي (SG-09):</strong> هذا القسم مخصص للأرشفة والتوثيق التاريخي للثوابت. قواعد وشروط السلف والنسب الحاكمة لمحرك الحساب تُسترجع حصرياً من <strong>الدراسة الاكتوارية السارية</strong> و<strong>السجل اللائحي</strong> في تبويب (اللائحة والدراسات الاكتوارية).
            </div>
            <div class="row">
                <div class="col-md-5">
                    <div class="card shadow-sm border-0 h-100">
                        <div class="card-header bg-secondary text-white">
                            <h6 class="mb-0 fw-bold"><i class="fas fa-archive me-1"></i> أرشيف فترات الثوابت التاريخية</h6>
                        </div>
                        <div class="card-body p-0">
                            <table class="table table-hover text-center mb-0" style="font-size: 0.9rem;">
                                <thead class="table-light">
                                    <tr>
                                        <th>مسمى الإصدار</th>
                                        <th>تاريخ السريان</th>
                                        <th>الحالة</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($globalArchives as $archive)
                                        <tr class="{{ $archive->id === $activeArchiveId ? 'table-success' : '' }}">
                                            <td class="{{ $archive->id === $activeArchiveId ? 'fw-bold' : 'text-muted' }}">
                                                {{ $archive->batch_title }}
                                            </td>
                                            <td class="{{ $archive->id === $activeArchiveId ? '' : 'text-muted' }}">
                                                {{ $archive->effective_date->format('Y-m-d') }}
                                            </td>
                                            <td>
                                                @if($archive->id === $activeArchiveId)
                                                    <span class="badge bg-info text-dark">أرشيف مرجعي</span>
                                                @elseif($archive->effective_date > now())
                                                    <span class="badge bg-warning text-dark">مستقبلي</span>
                                                @else
                                                    <span class="badge bg-secondary">منتهي</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="3" class="text-muted p-3">لا توجد ثوابت مسجلة في الأرشيف.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="col-md-7">
                    <div class="card shadow-sm border-0">
                        <div class="card-header bg-dark text-white py-3 d-flex justify-content-between align-items-center">
                            <h6 class="mb-0 fw-bold"><i class="fas fa-archive me-1"></i> تدوين إصدار في الأرشيف التاريخي للثوابت</h6>
                            <button type="button" class="btn btn-sm btn-warning fw-bold rounded-pill px-3 shadow-xs btn-section-edit-toggle" onclick="toggleSettingsEditMode()">
                                <i class="fas fa-edit me-1"></i> <span>تعديل</span>
                            </button>
                        </div>
                        <div class="card-body bg-light">
                            <form action="{{ route('settings.globals.store') }}" method="POST">
                                @csrf
                                <div class="row mb-3 border-bottom pb-3 g-2">
                                    <div class="col-md-6">
                                        <label class="form-label fw-bold">مسمى الإصدار</label>
                                        <input type="text" name="batch_title" class="form-control" placeholder="مثال: تعديلات قرار 2026" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-bold text-danger">تاريخ السريان</label>
                                        <input type="date" name="effective_date" class="form-control" required>
                                    </div>
                                </div>

                                <div class="row g-3 justify-content-center">
                                    <div class="col-md-4">
                                        <label class="form-label fw-bold text-warning small">عتبة الخروج الجماعي (%)</label>
                                        <div class="input-group input-group-sm">
                                            <input type="number" step="0.01" name="mass_exit_threshold_percentage" class="form-control text-center" value="{{ optional($activeGlobalSettings)->mass_exit_threshold_percentage ?? '20' }}" required>
                                            <span class="input-group-text">%</span>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label fw-bold text-success small">أقصى مدة للقرض (شهر)</label>
                                        <div class="input-group input-group-sm">
                                            <input type="number" name="loan_max_months" class="form-control text-center" value="{{ optional($activeGlobalSettings)->loan_max_months ?? '36' }}" required>
                                            <span class="input-group-text">شهر</span>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label fw-bold text-danger small">غرامة التأخير (%)</label>
                                        <div class="input-group input-group-sm">
                                            <input type="number" step="0.01" name="loan_delay_penalty_percentage" class="form-control text-center" value="{{ optional($activeGlobalSettings)->loan_delay_penalty_percentage ?? '5' }}" required>
                                            <span class="input-group-text">%</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="mt-4 text-center settings-submit-container">
                                    <div class="settings-locked-notice align-items-center justify-content-center gap-2 text-muted small py-1 mb-2">
                                        <i class="fas fa-lock text-secondary"></i>
                                        <span>وضع العرض</span>
                                    </div>
                                    <button type="submit" class="btn btn-primary px-4 fw-bold"><i class="fas fa-save me-1"></i> حفظ وتسجيل الإصدار في الأرشيف</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
