<div class="container-fluid px-4 mt-3" dir="rtl">
    
    <!-- الترويسة الرئيسية -->
    <div class="mb-4 border-bottom pb-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            @if(!empty($isReviewOnly))
                <h3 class="fw-bold text-dark mb-1">
                    <i class="fas fa-calculator text-primary me-2"></i>حاسبة ومراجعة المزايا التأمينية الاكتوارية
                </h3>
                <p class="text-muted mb-0">
                    نظام سير العمل المتسلسل لحساب الميزة ومراجعة المراحل الاكتوارية وتسوية الفروق وفق قرارات الرقابة المالية (للعرض والمراجعة قبل مرحلة التنفيذ).
                </p>
            @else
                <h3 class="fw-bold text-dark mb-1">
                    <i class="fas fa-file-invoice-dollar text-primary me-2"></i>تسوية وصرف ميزة تأمينية
                </h3>
                <p class="text-muted mb-0">
                    نظام سير العمل المتسلسل لحساب الميزة ومراجعة المراحل الاكتوارية وتسوية الفروق وفق قرارات الرقابة المالية (قرار 548 لسنة 1994).
                </p>
            @endif
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            @if(!empty($isReviewOnly))
                <span class="badge bg-info-subtle text-info border border-info px-3 py-2 fs-6">
                    <i class="fas fa-eye me-1"></i> شاشة العرض والمراجعة الاكتوارية
                </span>
                <a href="{{ route('benefits.claims.create') }}" class="btn btn-outline-success btn-sm fw-bold shadow-sm">
                    <i class="fas fa-arrow-left me-1"></i> الذهاب لشاشة التنفيذ وصرف الشيك
                </a>
                <a href="{{ route('benefits.claims.index') }}" class="btn btn-secondary btn-sm fw-bold shadow-sm">
                    ← سجل المطالبات
                </a>
            @else
                <span class="badge bg-success-subtle text-success border border-success px-3 py-2 fs-6">
                    <i class="fas fa-check-double me-1"></i> شاشة التنفيذ المالي المعتمد
                </span>
                <a href="{{ route('benefits.calculate') }}" class="btn btn-outline-primary btn-sm fw-bold shadow-sm">
                    <i class="fas fa-calculator me-1"></i> فتح شاشة العرض والمحاكاة
                </a>
                <a href="{{ route('benefits.claims.index') }}" class="btn btn-secondary btn-sm fw-bold shadow-sm">
                    ← العودة لقائمة المطالبات
                </a>
            @endif
        </div>
    </div>

    @if(isset($errors) && $errors->any())
        <div class="alert alert-danger shadow-sm py-2 fw-bold mb-3">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form id="benefitClaimForm" action="{{ !empty($isReviewOnly) ? route('benefits.process') : route('benefits.claims.store') }}" method="POST" enctype="multipart/form-data" {{ !empty($isReviewOnly) ? 'target="_blank"' : '' }} onsubmit="const btn = this.querySelector('#btn_submit_final_claim'); if (btn) { btn.disabled = true; btn.innerHTML = '<i class=\'fas fa-spinner fa-spin me-1\'></i> جاري الاعتماد والحفظ...'; }">
        @csrf
        <input type="hidden" name="historical_entry_mode" id="historical_entry_mode" value="0">
        <input type="hidden" name="difference_status" id="difference_status" value="paid">

        <!-- ======================================================== -->
        <!-- المرحلة 1: بيانات الاستحقاق الأساسية للواقعة -->
        <!-- ======================================================== -->
        <div class="card border-0 shadow-sm bg-white mb-4">
            <div class="card-header bg-dark text-white fw-bold py-3 d-flex justify-content-between align-items-center">
                <span>
                    <span class="badge bg-primary px-2 py-1 me-2 fs-6">المرحلة 1</span>
                    <i class="fas fa-id-card me-1"></i> البيانات الأساسية لتحديد مركز الاستحقاق
                </span>
                <span class="small text-white-50">تحديد العضو وسبب انتهاء الخدمة وتاريخ الواقعة</span>
            </div>
            <div class="card-body p-4">
                <div class="row g-4">
                    
                    <!-- 1. اختيار العضو عبر البحث الذكي -->
                    <div class="col-md-4">
                        <label class="form-label fw-bold text-dark">العضو المستهدف بالحساب <span class="text-danger">*</span></label>
                        <select name="member_id" id="member_id" class="form-select select2-ajax-members" style="width: 100%;" required>
                            <option value="">-- ابحث بالرقم القومي، الاسم، أو الكود --</option>
                            @if(isset($selectedMember) && $selectedMember)
                                <option value="{{ $selectedMember->id }}" selected>
                                    {{ $selectedMember->code ?: ($selectedMember->employee_id ?: "M-{$selectedMember->id}") }} - {{ $selectedMember->name }} (القومي: {{ $selectedMember->national_id }})
                                </option>
                            @elseif(isset($members) && $members->isNotEmpty())
                                @foreach($members as $m)
                                    <option value="{{ $m->id }}" {{ (string)old('member_id', request('member_id')) === (string)$m->id ? 'selected' : '' }}>
                                        {{ $m->code ?: ($m->employee_id ?: "M-{$m->id}") }} - {{ $m->name }} (القومي: {{ $m->national_id }})
                                    </option>
                                @endforeach
                            @endif
                        </select>
                        <small class="text-muted d-block mt-1">ابحث باسم العضو أو رقمه القومي أو كوده.</small>
                    </div>

                    <!-- 2. سبب صرف الميزة -->
                    <div class="col-md-3">
                        <label class="form-label fw-bold text-dark d-flex justify-content-between align-items-center">
                            <span>سبب الاستحقاق <span class="text-danger">*</span></span>
                            @can('settings.view')
                            <a href="{{ route('settings.fund.index', ['tab' => 'benefits']) }}" target="_blank" class="small text-decoration-none text-primary fw-normal">
                                <i class="fas fa-cog me-1"></i> إدارة الحالات
                            </a>
                            @endcan
                        </label>
                        <select name="reason" id="claim_reason" class="form-select fw-bold" required>
                            @if(isset($benefitTypes) && $benefitTypes->isNotEmpty())
                                @foreach($benefitTypes as $bt)
                                    <option value="{{ $bt->name }}" data-code="{{ $bt->code }}" {{ old('reason', request('reason')) == $bt->name ? 'selected' : '' }}>
                                        {{ $bt->name }}
                                    </option>
                                @endforeach
                            @else
                                <optgroup label="حالات التقاعد والعجز والوفاة">
                                    <option value="بلوغ سن التقاعد القانوني" {{ old('reason', request('reason')) == 'بلوغ سن التقاعد القانوني' ? 'selected' : '' }}>انتهاء الخدمة ببلوغ سن التقاعد القانونية (المعاش)</option>
                                    <option value="الوفاة أثناء الخدمة" {{ old('reason', request('reason')) == 'الوفاة أثناء الخدمة' ? 'selected' : '' }}>الوفاة أثناء الخدمة</option>
                                    <option value="العجز الكلي" {{ old('reason', request('reason')) == 'العجز الكلي' ? 'selected' : '' }}>العجز الكلي المستديم المنهي للخدمة</option>
                                    <option value="العجز الجزئي" {{ old('reason', request('reason')) == 'العجز الجزئي' ? 'selected' : '' }}>العجز الجزئي المستديم</option>
                                </optgroup>
                                <optgroup label="حالات الخروج والاستقالة">
                                    <option value="الاستقالة من الصندوق مع استمرار الخدمة" {{ old('reason', request('reason')) == 'الاستقالة من الصندوق مع استمرار الخدمة' ? 'selected' : '' }}>الفصل أو الاستقالة من الصندوق مع استمرار الخدمة</option>
                                    <option value="الاستقالة المبكرة" {{ old('reason', request('reason')) == 'الاستقالة المبكرة' ? 'selected' : '' }}>الاستقالة المبكرة / الخروج الاختياري لغير التقاعد</option>
                                    <option value="النقل بقرار سيادي أو انتهاء الخدمة لشاغلي الوظائف القيادية" {{ old('reason', request('reason')) == 'النقل بقرار سيادي أو انتهاء الخدمة لشاغلي الوظائف القيادية' ? 'selected' : '' }}>النقل بقرار سيادي أو شاغلي الوظائف القيادية</option>
                                </optgroup>
                            @endif
                        </select>
                    </div>

                    <!-- 3. تاريخ نهاية الخدمة (تاريخ الواقعة) -->
                    <div class="col-md-2">
                        <label class="form-label fw-bold text-dark">تاريخ نهاية الخدمة <span class="text-danger">*</span></label>
                        <input type="date" name="settlement_date" id="settlement_date" class="form-control custom-date fw-bold" value="{{ old('settlement_date', request('settlement_date', now()->toDateString())) }}" required>
                        <small id="settlement_autofill_hint" class="text-muted d-block mt-1">
                            <i class="fas fa-info-circle text-primary me-1"></i> يُملأ التاريخ تلقائياً بتاريخ التقاعد القانوني عند اختيار سبب الاستحقاق المرتبط بالتقاعد.
                        </small>
                    </div>

                    <!-- 4. تاريخ تنفيذ صرف الميزة الفعلي (حاكم الأجر والرقابة) -->
                    <div class="col-md-3">
                        <label class="form-label fw-bold text-dark d-flex align-items-center justify-content-between">
                            <span>تاريخ تنفيذ الصرف <span class="text-danger">*</span></span>
                            <span class="badge bg-warning text-dark px-2 py-0" style="font-size: 0.72rem;">حاكم القرارات الرقابية</span>
                        </label>
                        <input type="date" name="disbursement_date" id="disbursement_date" class="form-control custom-date fw-bold border-warning" value="{{ old('disbursement_date', request('disbursement_date', now()->toDateString())) }}" required>
                        <small class="text-muted d-block mt-1">
                            <i class="fas fa-balance-scale text-warning me-1"></i> يحدد قرارات الرقابة السارية وقت الصرف وتوليد الفروق.
                        </small>
                    </div>

                    <!-- تفاصيل عضوية العضو التلقائية بعد الاختيار -->
                    <div class="col-12" id="member_quick_info_box" style="display: none;">
                        <div class="p-3 bg-light rounded border border-primary-subtle d-flex flex-wrap gap-4 align-items-center">
                            <div><small class="text-muted d-block">جهة العمل / الإدارة:</small><strong id="m_info_dept" class="text-dark">---</strong></div>
                            <div><small class="text-muted d-block">تاريخ التعيين بالهيئة:</small><strong id="m_info_hire" class="font-monospace text-dark">---</strong></div>
                            <div><small class="text-muted d-block">تاريخ الاشتراك بالصندوق:</small><strong id="m_info_join" class="font-monospace text-dark">---</strong></div>
                            <div><small class="text-muted d-block">تاريخ بلوغ سن التقاعد:</small><strong id="m_info_retire" class="font-monospace text-primary">---</strong></div>
                            <div><small class="text-muted d-block">المرتب الأساسي الحالي:</small><strong id="m_info_salary" class="font-monospace text-success">---</strong></div>
                        </div>
                    </div>

                    <!-- قسم الاستقطاعات والمديونيات وإسقاط المدد (قابل للطي) -->
                    <div class="col-12">
                        <div class="accordion" id="accordionAdjustments">
                            
                            <!-- 1. استقطاعات القروض والديون والإجازات -->
                            <div class="accordion-item border-danger-subtle">
                                <h2 class="accordion-header" id="headingDeductions">
                                    <button class="accordion-button collapsed bg-danger bg-opacity-10 text-danger fw-bold py-2" type="button" data-bs-toggle="collapse" data-bs-target="#collapseDeductions" aria-expanded="false" aria-controls="collapseDeductions">
                                        <i class="fas fa-hand-holding-usd me-2"></i> استقطاعات وتسوية المديونيات (سلفة/قرض، إجازات بدون مرتب، مصاريف إدارية، دمغات)
                                        <span class="badge bg-danger text-white ms-auto me-2" id="deductions_accordion_badge">0.00 ج.م</span>
                                    </button>
                                </h2>
                                <div id="collapseDeductions" class="accordion-collapse collapse" aria-labelledby="headingDeductions" data-bs-parent="#accordionAdjustments">
                                    <div class="accordion-body p-3">
                                        
                                        <!-- تنبيه تفاصيل القرض التلقائي -->
                                        <div id="loan_detected_alert" class="alert alert-warning py-2 mb-3" style="display: none;">
                                            <div class="fw-bold"><i class="fas fa-exclamation-triangle me-1"></i> رصد مديونية سلفة / قرض نشط مسجل على العضو:</div>
                                            <div class="small mt-1 d-flex flex-wrap gap-3">
                                                <span>أصل القرض المتبقي: <strong id="loan_info_principal" class="text-danger font-monospace">0.00</strong> ج.م</span>
                                                <span>الأقساط المتبقية: <strong id="loan_info_months" class="text-dark">0</strong> شهراً</span>
                                                <span>الفوائد المستقبلية: <strong id="loan_info_interest" class="text-primary font-monospace">0.00</strong> ج.م</span>
                                                <span>إجمالي الرصيد التعاقدي: <strong id="loan_info_total" class="text-dark font-monospace">0.00</strong> ج.م</span>
                                            </div>
                                        </div>

                                        <div class="row g-3">
                                            <div class="col-md-5">
                                                <label class="form-label fw-bold small text-dark">طريقة تسوية القرض لائحياً</label>
                                                <select name="loan_settlement_type" id="loan_settlement_type" class="form-select form-select-sm fw-bold" onchange="handleLoanSettlementChange(this.value)">
                                                    <option value="without_interest" {{ old('loan_settlement_type', 'without_interest') == 'without_interest' ? 'selected' : '' }}>
                                                        سداد بدون فائدة (إسقاط الفوائد المستقبلية - الوضع الافتراضي للائحة)
                                                    </option>
                                                    <option value="with_interest" {{ old('loan_settlement_type') == 'with_interest' ? 'selected' : '' }}>
                                                        سداد بفائدة كاملة (خصم كامل الرصيد التعاقدي)
                                                    </option>
                                                    <option value="custom_exemption" {{ old('loan_settlement_type') == 'custom_exemption' ? 'selected' : '' }}>
                                                        إعفاء جزئي (تحديد عدد أشهر الإعفاء من الفائدة)
                                                    </option>
                                                    <option value="manual" {{ old('loan_settlement_type') == 'manual' ? 'selected' : '' }}>
                                                        تحديد مبلغ خصم القرض يدوياً (مباشر / افتراضي)
                                                    </option>
                                                    <option value="none" {{ old('loan_settlement_type') == 'none' ? 'selected' : '' }}>
                                                        عدم الخصم من الميزة التأمينية
                                                    </option>
                                                </select>
                                            </div>

                                            <div class="col-md-3" id="loan_exempt_months_wrapper" style="display: none;">
                                                <label class="form-label fw-bold small text-dark">عدد أشهر الإعفاء من الفائدة</label>
                                                <input type="number" name="loan_exempt_months" id="loan_exempt_months" class="form-control form-control-sm" min="0" max="600" value="{{ old('loan_exempt_months') }}" placeholder="عدد الأشهر">
                                            </div>

                                            <div class="col-md-4" id="manual_loan_deduction_wrapper">
                                                <label class="form-label fw-bold small text-dark">مبلغ خصم القرض/السلفة (يدوي / افتراضي)</label>
                                                <div class="input-group input-group-sm">
                                                    <input type="number" step="0.01" min="0" name="manual_loan_deduction" id="manual_loan_deduction" class="form-control font-monospace text-danger fw-bold" value="{{ old('manual_loan_deduction') }}" placeholder="مثال: 5000">
                                                    <span class="input-group-text bg-white">ج.م</span>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- متأخرات الإجازة بدون مرتب -->
                                        <div id="unpaid_leaves_alert" class="alert alert-info py-2 my-3" style="display: none;">
                                            <input type="hidden" name="secondment_delay_interest_rate" value="0">
                                            <div class="row g-2 align-items-center">
                                                <div class="col-md-5">
                                                    <i class="fas fa-calendar-minus me-1"></i> توجد متأخرات إجازة بدون مرتب مسجلة:
                                                    <strong id="unpaid_leaves_amount_display" class="font-monospace text-danger">0.00</strong> ج.م
                                                </div>
                                                <div class="col-md-4">
                                                    <select name="secondment_deduction_type" id="secondment_deduction_type" class="form-select form-select-sm fw-bold">
                                                        <option value="unpaid_leave" {{ old('secondment_deduction_type', 'unpaid_leave') == 'unpaid_leave' ? 'selected' : '' }}>إجازة خاصة بدون مرتب</option>
                                                        <option value="secondment" {{ old('secondment_deduction_type') == 'secondment' ? 'selected' : '' }}>إعارة</option>
                                                        <option value="subscription_arrears" {{ old('secondment_deduction_type') == 'subscription_arrears' ? 'selected' : '' }}>متأخرات اشتراكات شهرية</option>
                                                        <option value="custom" {{ old('secondment_deduction_type') == 'custom' ? 'selected' : '' }}>مسمى مخصص آخر</option>
                                                    </select>
                                                </div>
                                                <div class="col-md-3">
                                                    <div class="input-group input-group-sm">
                                                        <span class="input-group-text bg-white">المبلغ:</span>
                                                        <input type="number" step="0.01" min="0" name="unpaid_secondment_contributions" id="unpaid_secondment_contributions" class="form-control font-monospace text-danger fw-bold" value="{{ old('unpaid_secondment_contributions') }}">
                                                        <span class="input-group-text bg-white">ج.م</span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- بنود استقطاعات إضافية ومخصصة -->
                                        <div class="mt-3 pt-3 border-top">
                                            <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                                                <span class="fw-bold small text-dark"><i class="fas fa-plus-circle text-danger me-1"></i> استقطاعات إضافية (مصاريف إدارية، دمغات، مديونيات أخرى):</span>
                                                <div class="btn-group btn-group-sm">
                                                    <button type="button" class="btn btn-outline-primary py-0" onclick="addManualDeductionRow('مصاريف إدارية', '', 'مصاريف إدارية مقررة')">+ مصاريف إدارية</button>
                                                    <button type="button" class="btn btn-outline-secondary py-0" onclick="addManualDeductionRow('دمغات ورسوم', '', 'دمغات قانونية')">+ دمغات</button>
                                                    <button type="button" class="btn btn-outline-danger py-0" onclick="addManualDeductionRow('', '', '')">+ بند مخصص</button>
                                                </div>
                                            </div>
                                            <table class="table table-sm table-bordered align-middle text-center mb-0" id="custom_deductions_table">
                                                <thead class="table-light small">
                                                    <tr>
                                                        <th>اسم بند الخصم</th>
                                                        <th>المبلغ (ج.م)</th>
                                                        <th>الملاحظات / السند</th>
                                                        <th style="width: 50px;">حذف</th>
                                                    </tr>
                                                </thead>
                                                <tbody id="custom_deductions_tbody">
                                                    @if(old('custom_deductions'))
                                                        @foreach(old('custom_deductions') as $idx => $dedItem)
                                                            @if(!empty($dedItem['name']) || !empty($dedItem['amount']))
                                                                <tr>
                                                                    <td><input type="text" name="custom_deductions[{{ $idx }}][name]" class="form-control form-control-sm fw-bold" value="{{ $dedItem['name'] ?? '' }}" required></td>
                                                                    <td><input type="number" step="0.01" min="0.01" name="custom_deductions[{{ $idx }}][amount]" class="form-control form-control-sm font-monospace text-danger fw-bold" value="{{ $dedItem['amount'] ?? '' }}" required></td>
                                                                    <td><input type="text" name="custom_deductions[{{ $idx }}][notes]" class="form-control form-control-sm" value="{{ $dedItem['notes'] ?? '' }}"></td>
                                                                    <td><button type="button" class="btn btn-outline-danger btn-sm py-0 px-2" onclick="removeManualDeductionRow(this)"><i class="fas fa-trash-alt"></i></button></td>
                                                                </tr>
                                                            @endif
                                                        @endforeach
                                                    @endif
                                                </tbody>
                                            </table>
                                        </div>

                                    </div>
                                </div>
                            </div>

                            <!-- 2. إسقاط واستبعاد مدد بقرارات رسمية -->
                            <div class="accordion-item border-secondary-subtle">
                                <h2 class="accordion-header" id="headingExcluded">
                                    <button class="accordion-button collapsed bg-light text-dark fw-bold py-2" type="button" data-bs-toggle="collapse" data-bs-target="#collapseExcluded" aria-expanded="false" aria-controls="collapseExcluded">
                                        <i class="fas fa-user-clock text-secondary me-2"></i> إسقاط / استبعاد مدد من مدة الخدمة بقرارات رسمية (حبس / أحكام / عقوبات)
                                    </button>
                                </h2>
                                <div id="collapseExcluded" class="accordion-collapse collapse" aria-labelledby="headingExcluded" data-bs-parent="#accordionAdjustments">
                                    <div class="accordion-body p-3">
                                        <div class="row g-2">
                                            <div class="col-md-4">
                                                <label class="form-label fw-bold small text-dark">عدد الأشهر المسقطة من الخدمة:</label>
                                                <div class="input-group input-group-sm">
                                                    <input type="number" name="excluded_service_months" id="excluded_service_months" class="form-control font-monospace" min="0" max="600" value="{{ old('excluded_service_months', request('excluded_service_months', 0)) }}">
                                                    <span class="input-group-text bg-white">شهر</span>
                                                </div>
                                            </div>
                                            <div class="col-md-8">
                                                <label class="form-label fw-bold small text-dark">سبب ومستند قرار الإسقاط / الاستبعاد:</label>
                                                <input type="text" name="service_exclusion_reason" id="service_exclusion_reason" class="form-control form-control-sm" value="{{ old('service_exclusion_reason', request('service_exclusion_reason')) }}" placeholder="مثال: قرار جهة العمل بإسقاط مدة حبس 3 أشهر">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>

                    <!-- ملاحظات ومستندات -->
                    <div class="col-md-8">
                        <label class="form-label fw-bold text-dark small">المستندات المؤيدة (اختياري)</label>
                        <input type="file" name="documents[]" class="form-control form-control-sm" multiple accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold text-dark small">ملاحظات الفحص والتدقيق الاكتواري</label>
                        <input type="text" name="review_notes" class="form-control form-control-sm" placeholder="ملاحظات المراجع أو المحاسب..." value="{{ old('review_notes') }}">
                    </div>

                </div>

                <!-- زر تشغيل الحساب والانتقال للمرحلة 2 -->
                <div class="mt-4 pt-3 border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <span class="text-muted small">
                        <i class="fas fa-info-circle text-primary me-1"></i> عند الضغط، سيقوم النظام بالبحث الاكتواري وتحديد وعاء الأجر واللائحة وعرض الحسبة الكاملة.
                    </span>
                    <button type="button" class="btn btn-primary btn-lg fw-bold shadow px-4" id="btn_run_stages_calc" onclick="calculateBenefitStages()">
                        <i class="fas fa-calculator me-2"></i> احتساب الميزة ومراجعة مراحل الحساب الاكتواري ↓
                    </button>
                </div>

            </div>
        </div>

        <!-- ======================================================== -->
        <!-- المرحلة 2: مراجعة مراحل وتفاصيل الاحتساب الاكتواري الشامل -->
        <!-- ======================================================== -->
        <div class="card border-0 shadow mb-4" id="stage_2_calculation_card" style="display: none;">
            <div class="card-header bg-primary text-white fw-bold py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <span>
                    <span class="badge bg-white text-primary px-2 py-1 me-2 fs-6">المرحلة 2</span>
                    <i class="fas fa-search-dollar me-1"></i> مراجعة وتدقيق مراحل سير الحساب الاكتواري للميزة
                </span>
                <span class="badge bg-warning text-dark font-monospace fs-6" id="s2_bylaw_badge">قرار 548 لسنة 1994</span>
            </div>
            <div class="card-body p-4 bg-light">
                
                <!-- 1. شريط التحليل اللائحي وقرار الرقابة المالية -->
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <div class="p-3 bg-white border rounded shadow-sm h-100">
                            <h6 class="fw-bold text-dark mb-2 border-bottom pb-1">
                                <i class="fas fa-balance-scale text-primary me-1"></i> دراسة اللائحة وقرار الرقابة المالية الساري
                            </h6>
                            <ul class="list-unstyled mb-0 small">
                                <li class="mb-1 d-flex justify-content-between">
                                    <span class="text-muted">الدراسة الاكتوارية المطبقة:</span>
                                    <strong class="text-dark" id="s2_study_name">---</strong>
                                </li>
                                <li class="mb-1 d-flex justify-content-between">
                                    <span class="text-muted">تاريخ سريان اللائحة / الدراسة:</span>
                                    <strong class="font-monospace text-dark" id="s2_study_effective">---</strong>
                                </li>
                                <li class="mb-1 d-flex justify-content-between">
                                    <span class="text-muted">تاريخ اعتماد قرار الرقابة المالية:</span>
                                    <strong class="font-monospace text-primary" id="s2_study_approved">---</strong>
                                </li>
                                <li class="d-flex justify-content-between">
                                    <span class="text-muted">السند والقرار الحاكم:</span>
                                    <span class="badge bg-secondary" id="s2_legal_ref">قرار 548 لسنة 1994</span>
                                </li>
                            </ul>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="p-3 bg-white border rounded shadow-sm h-100">
                            <h6 class="fw-bold text-dark mb-2 border-bottom pb-1">
                                <i class="fas fa-money-bill-wave text-success me-1"></i> وعاء الأجر الوظيفي المعتمد في الحساب
                            </h6>
                            <div class="d-flex align-items-baseline gap-2 mb-2">
                                <span class="fs-4 fw-bold font-monospace text-success" id="s2_basic_salary">0.00</span>
                                <span class="text-muted small fw-bold">جنيهاً مصرياً</span>
                            </div>
                            <div class="small text-muted mb-1">
                                <i class="fas fa-info-circle text-info me-1"></i> سند ومصدر الأجر: <strong class="text-dark" id="s2_salary_source">الأجر الساري في تاريخ التسوية</strong>
                            </div>
                            <div class="small text-muted">
                                <i class="fas fa-calendar-check text-secondary me-1"></i> تاريخ إسناد الأجر المعتمد: <strong class="font-monospace text-dark" id="s2_salary_date">---</strong>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 2. تفصيل المدد والمعاملات والاستقطاعات -->
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <div class="p-3 bg-white border rounded shadow-sm h-100">
                            <h6 class="fw-bold text-dark mb-2 border-bottom pb-1">
                                <i class="fas fa-business-time text-primary me-1"></i> تفصيل مدد الخدمة والمعاملات والنسب اللائحية
                            </h6>
                            <ul class="list-unstyled mb-0 small">
                                <li class="mb-2 d-flex justify-content-between align-items-center">
                                    <span>الاشتراك الفعلي للصندوق: <span id="s2_actual_duration" class="fw-bold text-dark">---</span></span>
                                    <span class="badge bg-secondary font-monospace" id="s2_actual_benefit">0.00 ج.م</span>
                                </li>
                                <li class="mb-2 d-flex justify-content-between align-items-center" id="s2_prev_duration_li" style="display: none;">
                                    <span>الخدمة السابقة (مؤسسين): <span id="s2_prev_duration" class="fw-bold text-dark">---</span></span>
                                    <span class="badge bg-secondary font-monospace" id="s2_prev_benefit">0.00 ج.م</span>
                                </li>
                                <!-- إجمالي استحقاق المدد الأساسية قبل أي تخفيض لسن الخروج -->
                                <li class="pt-2 border-top d-flex justify-content-between align-items-center fw-bold">
                                    <span class="text-secondary"><i class="fas fa-calculator text-muted me-1"></i> إجمالي استحقاق المدد الأساسية (100%):</span>
                                    <span class="text-dark font-monospace fs-6" id="s2_base_benefit">0.00 ج.م</span>
                                </li>
                                <!-- معامل ونسبة سن الخروج اللائحية -->
                                <li class="pt-1 d-flex justify-content-between align-items-center p-1 rounded bg-light my-1" id="s2_exit_age_row">
                                    <span class="text-dark"><i class="fas fa-percentage text-warning me-1"></i> معامل ونسبة سن الخروج (<span id="s2_exit_age_label">سن --</span>):</span>
                                    <span class="badge bg-info text-dark font-monospace" id="s2_exit_age_percentage">100%</span>
                                </li>
                                <!-- معادلة الضرب الحسابية الرياضية -->
                                <li class="d-flex justify-content-between align-items-center small text-muted px-2 py-1 mb-1 rounded bg-light border" id="s2_formula_row" style="display: none;">
                                    <span><i class="fas fa-times text-primary me-1"></i> معادلة الاحتساب:</span>
                                    <span class="font-monospace text-primary fw-bold" id="s2_formula_text">0.00 × 100% = 0.00 ج.م</span>
                                </li>
                                <li class="pt-2 border-top d-flex justify-content-between align-items-center fw-bold fs-6">
                                    <span class="text-dark">إجمالي استحقاق الميزة (قبل الاستقطاعات):</span>
                                    <span class="text-primary font-monospace fs-5" id="s2_gross_benefit">0.00 ج.م</span>
                                </li>
                            </ul>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="p-3 bg-white border rounded shadow-sm h-100">
                            <h6 class="fw-bold text-danger mb-2 border-bottom pb-1 d-flex justify-content-between align-items-center">
                                <span><i class="fas fa-minus-circle me-1"></i> إجمالي الاستقطاعات والمديونيات</span>
                                <span class="badge bg-danger font-monospace" id="s2_total_deductions_badge">0.00 ج.م</span>
                            </h6>
                            <table class="table table-sm table-borderless small mb-0">
                                <tbody id="s2_deductions_tbody">
                                    <!-- تعبأ ديناميكياً -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- 3. الشرح التفصيلي للعملية الحسابية الاكتوارية والسند اللائحي والقانوني خطوة بخطوة -->
                <div class="card border border-primary-subtle bg-light shadow-sm mb-3">
                    <div class="card-header bg-primary bg-opacity-10 py-2 d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <h6 class="mb-0 fw-bold text-primary">
                            <i class="fas fa-calculator me-2"></i> سند ومراحل الحساب الاكتواري والشرح التفصيلي للعملية الحسابية
                        </h6>
                        <span class="badge bg-primary" id="s2_case_badge">مراجعة معتمدة</span>
                    </div>
                    <div class="card-body p-3">
                        <div class="p-3 bg-white border rounded shadow-sm mb-3">
                            <h6 class="fw-bold text-dark mb-1" id="s2_case_title">---</h6>
                            <div class="font-monospace text-primary fw-bold fs-6 mt-2 mb-2 p-2 bg-light rounded border border-primary-subtle" id="s2_breakdown_text">
                                ---
                            </div>
                            <div class="text-muted small" id="s2_rule_applied">
                                ---
                            </div>
                        </div>

                        <div class="row g-2 small">
                            <div class="col-md-6">
                                <div class="p-2 bg-white rounded border h-100">
                                    <strong class="text-secondary d-block mb-1"><i class="fas fa-balance-scale text-primary me-1"></i> السند القانوني واللائحي الحاكم:</strong>
                                    <span class="text-dark" id="s2_legal_text">---</span>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="p-2 bg-white rounded border h-100">
                                    <strong class="text-secondary d-block mb-1"><i class="fas fa-shield-alt text-success me-1"></i> نتيجة المطابقة والضمان اللائحي:</strong>
                                    <span class="text-dark" id="s2_winner_reason">تم احتساب الميزة طبقاً لأحكام القرار 548 لسنة 1994 ودراسة الرقابة المالية السارية.</span>
                                </div>
                            </div>
                        </div>

                        <!-- خطوات ومراحل الاحتساب الاكتواري خطوة بخطوة -->
                        <div id="s2_steps_container" class="mt-3 pt-2 border-top" style="display: none;">
                            <strong class="small text-secondary d-block mb-2"><i class="fas fa-list-ol text-info me-1"></i> خطوات ومراحل الاحتساب الاكتواري خطوة بخطوة:</strong>
                            <ul class="list-group list-group-flush small" id="s2_steps_list">
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- 4. الصندوق الختامي للمرحلة 2: صافي الاستحقاق الفعلي الكامل للميزة -->
                <div class="card border-2 border-success bg-white shadow-sm p-4 text-center">
                    <span class="text-muted small fw-bold d-block mb-1">
                        <i class="fas fa-check-circle text-success me-1"></i> صافي استحقاق الميزة التأمينية الفعلي الكامل بموجب اللائحة (Full Entitlement)
                    </span>
                    <h2 class="display-6 fw-bold font-monospace text-success mb-2" id="s2_net_benefit">0.00 ج.م</h2>
                    <div class="p-2 bg-light rounded border border-success-subtle d-inline-block px-4 shadow-sm">
                        <i class="fas fa-pen-fancy text-success me-2"></i>
                        <span class="fw-bold text-dark fs-6" id="s2_tafqeet">---</span>
                    </div>
                </div>

            </div>
        </div>

        <!-- زر اختياري استثنائي: يظهر فقط إذا كان العضو لم يسبق له الصرف ولكن المحاسب يريد تسجيل تسوية ورقية قديمة يدوياً -->
        <div class="text-center my-3" id="opt_show_stage_3_container" style="display: none;">
            <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3 shadow-sm" onclick="openDifferentialStage()">
                <i class="fas fa-history text-warning me-1"></i> تسجيل تسوية تاريخية استثنائية لصرف ورقي قديم لهذا العضو (اختياري)
            </button>
        </div>

        <!-- ======================================================== -->
        <!-- المرحلة 3: مراجعة الصرف السابق وتسوية الفروق (إن وجد) -->
        <!-- ======================================================== -->
        <div class="card border-0 shadow mb-4" id="stage_3_differential_card" style="display: none;">
            <div class="card-header bg-warning text-dark fw-bold py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <span>
                    <span class="badge bg-dark text-white px-2 py-1 me-2 fs-6">المرحلة 3</span>
                    <i class="fas fa-history me-1"></i> مراجعة سابقة الصرف وتسوية الفروق المالية (إن وجدت)
                </span>
                <span class="small text-dark fw-bold">تحديد هل صُرف للعضو مبالغ سابقاً باللائحة القديمة لحساب الفرق</span>
            </div>
            <div class="card-body p-4 bg-white">
                
                <!-- تنبيه وجود مطالبة سابقة مدفوعة في النظام -->
                <div id="s3_prior_claim_alert" class="alert alert-info py-2 mb-3" style="display: none;">
                    <i class="fas fa-info-circle me-1"></i> مسجل للعضو مطالبة ميزة سابقة مدفوعة في المنظومة برقم (<span id="s3_prior_claim_no" class="fw-bold font-monospace"></span>) بمبلغ (<span id="s3_prior_claim_amt" class="fw-bold font-monospace"></span> ج.م). تم فتح مرحلة تسوية الفروق تلقائياً.
                </div>
                
                <!-- عرض الاستحقاق الصافي المعاد حسابه للمطابقة -->
                <div class="alert alert-warning py-2 mb-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div>
                        <i class="fas fa-calculator text-dark me-2"></i>
                        <strong>إجمالي استحقاق الميزة المعاد احتسابه بموجب التعديل / اللائحة:</strong>
                    </div>
                    <strong class="font-monospace fs-5 text-dark" id="s3_reference_target_net">0.00 ج.م</strong>
                </div>

                <!-- السؤال المحوري: هل سبق الصرف للعضو؟ -->
                <div class="p-3 bg-light rounded border mb-3">
                    <label class="form-label fw-bold text-dark fs-6 mb-2">
                        <i class="fas fa-question-circle text-primary me-1"></i> هل سبق صرف ميزة تأمينية لهذا العضو عن هذه الواقعة ويستحق فروقاً مالية؟
                    </label>
                    <div class="d-flex flex-wrap gap-4 mt-1">
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="claim_disbursement_mode" id="mode_first_time" value="first_time" checked onchange="toggleDisbursementMode('first_time')">
                            <label class="form-check-label fw-bold text-dark" for="mode_first_time">
                                <i class="fas fa-check text-success me-1"></i> لا، لم يسبق الصرف (صرف ميزة لأول مرة بكامل الاستحقاق).
                            </label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="claim_disbursement_mode" id="mode_differential" value="differential" onchange="toggleDisbursementMode('differential')">
                            <label class="form-check-label fw-bold text-primary" for="mode_differential">
                                <i class="fas fa-balance-scale text-warning me-1"></i> نعم، سبق الصرف باللائحة القديمة ويستحق فروقاً ناتجة عن تعديل اللائحة / قرار الرقابة المالية.
                            </label>
                        </div>
                    </div>
                </div>

                <!-- حقول إدخال المنصرف سابقاً ورقم شيك الصرف السابق والاحتساب الفوري للفارق -->
                <div id="s3_differential_fields" style="display: none;">
                    <div class="row g-3 p-3 bg-light rounded border border-warning mb-3">
                        <div class="col-12 border-bottom pb-2">
                            <h6 class="fw-bold text-primary mb-0">
                                <i class="fas fa-receipt me-1"></i> بيانات المبلغ وشيك الصرف الفعلي السابق المنصرف للعضو وقت الخروج
                            </h6>
                        </div>

                        <!-- 1. المبلغ المنصرف سابقاً -->
                        <div class="col-md-4">
                            <label class="form-label fw-bold small text-dark">
                                المبلغ المنصرف فعلياً للعضو سابقاً <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <input type="number" step="0.01" min="0.01" class="form-control font-monospace text-danger fw-bold fs-6" name="historical_disbursed_amount" id="historical_disbursed_amount" value="{{ old('historical_disbursed_amount', request('historical_disbursed_amount')) }}" placeholder="مثال: 141512.00" oninput="calculateLiveDifferential()">
                                <span class="input-group-text bg-white">ج.م</span>
                            </div>
                            <small class="text-muted d-block mt-1">المبلغ الفعلي الصافي الذي صرف للعضو بالشيك السابق.</small>
                        </div>

                        <!-- 2. رقم شيك الصرف السابق -->
                        <div class="col-md-3">
                            <label class="form-label fw-bold small text-dark">رقم شيك الصرف السابق (اختياري)</label>
                            <input type="text" class="form-control font-monospace" name="historical_check_number" id="historical_check_number" value="{{ old('historical_check_number', request('historical_check_number')) }}" placeholder="مثال: 10452">
                            <small class="text-muted d-block mt-1">رقم الشيك أو الحوالة المسجلة سابقاً.</small>
                        </div>

                        <!-- 3. تاريخ صرف الشيك السابق -->
                        <div class="col-md-3">
                            <label class="form-label fw-bold small text-dark">تاريخ صرف الشيك السابق (اختياري)</label>
                            <input type="date" class="form-control" name="historical_check_date" id="historical_check_date" value="{{ old('historical_check_date', request('historical_check_date')) }}">
                            <small class="text-muted d-block mt-1">تاريخ تحرير أو صرف الشيك السابق.</small>
                        </div>

                        <!-- 4. بنك الشيك السابق -->
                        <div class="col-md-2">
                            <label class="form-label fw-bold small text-dark">بنك الشيك السابق</label>
                            <select class="form-select form-select-sm" name="historical_bank_id" id="historical_bank_id">
                                <option value="">-- افتراضي --</option>
                                @foreach(($banks ?? []) as $bank)
                                    <option value="{{ $bank->id }}" {{ (string)old('historical_bank_id', request('historical_bank_id')) === (string)$bank->id ? 'selected' : '' }}>{{ $bank->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <!-- بطاقة ملخص احتساب وتدقيق فروق الاستحقاق -->
                    <div class="card border border-warning shadow-sm mb-3">
                        <div class="card-header bg-warning bg-opacity-25 py-2 fw-bold text-dark d-flex justify-content-between align-items-center">
                            <span><i class="fas fa-file-invoice me-1"></i> ملخص احتساب وتدقيق فروق الاستحقاق (تسوية فروق الأثر الرجعي)</span>
                            <span class="badge bg-warning text-dark">تسوية فروق</span>
                        </div>
                        <div class="card-body p-3">
                            <div class="row g-2 align-items-center">
                                <div class="col-md-7">
                                    <ul class="list-unstyled mb-0 small">
                                        <li class="mb-2 d-flex justify-content-between">
                                            <span>إجمالي استحقاق الميزة المعاد احتسابه بموجب التعديل/اللائحة:</span>
                                            <strong class="font-monospace text-dark fs-6" id="s3_table_new_entitlement">0.00 ج.م</strong>
                                        </li>
                                        <li class="mb-2 d-flex justify-content-between text-danger">
                                            <span>(يُطرح) ما تم صرفه فعلياً للعضو سابقاً بموجب الشيك السابق:</span>
                                            <strong class="font-monospace text-danger fs-6" id="s3_table_previously_paid">- 0.00 ج.م</strong>
                                        </li>
                                        <li class="pt-2 border-top d-flex justify-content-between fw-bold fs-6 text-success">
                                            <span>الفرق الصافي المستحق للصرف الآن:</span>
                                            <strong class="font-monospace fs-5 text-success" id="s3_table_diff_due">0.00 ج.م</strong>
                                        </li>
                                    </ul>
                                </div>
                                <div class="col-md-5 border-start ps-3 text-center">
                                    <span class="badge bg-warning text-dark fs-6 mb-1 px-3 py-2" id="s3_diff_badge_amount">0.00 ج.م</span>
                                    <div class="small fw-bold text-muted" id="s3_diff_status_text">في انتظار إدخال المنصرف سابقاً</div>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>

            </div>
        </div>

        <!-- ======================================================== -->
        <!-- المرحلة 4: الصافي النهائي والخيارات المعتمدة -->
        <!-- ======================================================== -->
        <div class="card border-0 shadow mb-4" id="stage_4_submit_container" style="display: none;">
            @if(!empty($isReviewOnly))
                <!-- وضع العرض والمراجعة الاكتوارية الاسترشادية -->
                <div class="card-header bg-dark text-white fw-bold py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <span>
                        <span class="badge bg-primary px-2 py-1 me-2 fs-6">المرحلة 4</span>
                        <i class="fas fa-clipboard-check me-1"></i> ملخص الاستحقاق النهائي والمراجعة قبل مرحلة التنفيذ
                    </span>
                    <span class="small text-white-50">مراجعة صافي الاستحقاق الاكتواري قبل الانتقال لإصدار الشيك</span>
                </div>
                <div class="card-body p-4 bg-light text-center">
                    
                    <span class="text-muted small fw-bold d-block mb-1">صافي الاستحقاق الاكتواري النهائي المحسوب للعضو:</span>
                    <h1 class="display-5 fw-bold font-monospace text-primary mb-2" id="s4_final_check_amount">0.00 ج.م</h1>
                    
                    <div class="p-3 bg-white rounded border border-primary d-inline-block px-5 shadow-sm mb-3">
                        <i class="fas fa-pen-fancy text-primary me-2"></i>
                        <strong class="text-dark fs-5" id="s4_final_tafqeet">---</strong>
                    </div>

                    <div id="s4_fraction_deducted_notice" class="small text-muted mb-4" style="display: none;">
                        <i class="fas fa-info-circle text-info me-1"></i> تم فحص كسور القروش (<strong id="s4_fraction_val" class="text-danger font-monospace">0.00</strong> ج.م) وفق سياسة التقريب اللائحية المعتمدة في الإعدادات.
                    </div>

                    <div class="d-flex justify-content-center gap-3 flex-wrap">
                        <!-- زر طباعة المذكرة الاكتوارية الرسمية -->
                        <button type="submit" class="btn btn-primary btn-lg fw-bold px-4 py-3 shadow" id="btn_submit_calc_memo">
                            <i class="fas fa-file-invoice me-2"></i> عرض وطباعة مذكرة الحساب الاكتواري الرسمية (A4)
                        </button>
                        
                        <!-- زر الانتقال الفوري لشاشة التنفيذ وصرف الشيك المالي -->
                        <button type="button" class="btn btn-success btn-lg fw-bold px-4 py-3 shadow" onclick="proceedToClaimExecution()">
                            <i class="fas fa-arrow-left me-2"></i> الانتقال لمرحلة التنفيذ وصرف الشيك المالي
                        </button>
                    </div>

                </div>
            @else
                <!-- وضع التنفيذ والترحيل المالي وصرف الشيك -->
                <div class="card-header bg-success text-white fw-bold py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <span>
                        <span class="badge bg-white text-success px-2 py-1 me-2 fs-6">المرحلة 4</span>
                        <i class="fas fa-money-check-alt me-1"></i> الصافي النهائي المعتمد للصرف وإصدار الشيك
                    </span>
                    <span class="small text-white-50">تجميد اللقطة وإصدار سند الصرف والقيد المحاسبي المتوازن</span>
                </div>
                <div class="card-body p-4 bg-light text-center">
                    
                    <span class="text-muted small fw-bold d-block mb-1">صافي المبلغ المعتمد بالشيك البنكي المنصرف للعضو:</span>
                    <h1 class="display-5 fw-bold font-monospace text-success mb-2" id="s4_final_check_amount">0.00 ج.م</h1>
                    
                    <div class="p-3 bg-white rounded border border-success d-inline-block px-5 shadow-sm mb-3">
                        <i class="fas fa-pen-fancy text-success me-2"></i>
                        <strong class="text-dark fs-5" id="s4_final_tafqeet">---</strong>
                    </div>

                    <div id="s4_fraction_deducted_notice" class="small text-muted mb-4" style="display: none;">
                        <i class="fas fa-info-circle text-info me-1"></i> تم خصم مبلغ (<strong id="s4_fraction_val" class="text-danger font-monospace">0.00</strong> ج.م) ككسور قروش وتم ترحيلها لحساب إيرادات أخرى (4201).
                    </div>

                    <div class="d-flex justify-content-center gap-3">
                        <button type="submit" class="btn btn-success btn-lg fw-bold px-5 py-3 shadow" id="btn_submit_final_claim">
                            <i class="fas fa-check-double me-2"></i> اعتماد المطالبة واستكمال إجراءات الصرف وإصدار الشيك
                        </button>
                    </div>

                </div>
            @endif
        </div>

    </form>
</div>

@push('scripts')
<script>
    let currentCalculationData = null;
    let isFractionDeductionGloballyEnabled = {{ !empty($isFractionDeductionEnabled) ? 'true' : 'false' }};

    function openDifferentialStage() {
        $('#opt_show_stage_3_container').slideUp();
        $('#stage_3_differential_card').slideDown();
        if (document.getElementById('mode_differential')) {
            document.getElementById('mode_differential').checked = true;
            toggleDisbursementMode('differential');
        }
        $('html, body').animate({
            scrollTop: $('#stage_3_differential_card').offset().top - 80
        }, 500);
    }

    function toggleDisbursementMode(mode) {
        const diffFields = document.getElementById('s3_differential_fields');
        const histModeInput = document.getElementById('historical_entry_mode');
        const histAmountInput = document.getElementById('historical_disbursed_amount');

        if (mode === 'differential') {
            diffFields.style.display = '';
            histModeInput.value = '1';
            if (histAmountInput) histAmountInput.required = true;
            calculateLiveDifferential();
        } else {
            diffFields.style.display = 'none';
            histModeInput.value = '0';
            if (histAmountInput) {
                histAmountInput.required = false;
                histAmountInput.value = '';
            }
            updateStage4Display(currentCalculationData ? currentCalculationData.net_benefit : 0);
        }
    }

    function calculateLiveDifferential() {
        if (!currentCalculationData) return;
        const targetNet = Number(currentCalculationData.net_benefit || 0);
        const histAmount = Number(document.getElementById('historical_disbursed_amount')?.value || 0);

        document.getElementById('s3_table_new_entitlement').innerText = targetNet.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + ' ج.م';
        document.getElementById('s3_table_previously_paid').innerText = '- ' + histAmount.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + ' ج.م';

        const diffDue = Math.max(0, targetNet - histAmount);
        document.getElementById('s3_table_diff_due').innerText = diffDue.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + ' ج.م';
        document.getElementById('s3_diff_badge_amount').innerText = diffDue.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + ' ج.م';

        if (histAmount > 0) {
            document.getElementById('s3_diff_status_text').innerText = 'تم حساب الفرق المستحق بنجاح';
            updateStage4Display(diffDue);
        } else {
            document.getElementById('s3_diff_status_text').innerText = 'يرجى إدخال المبلغ المنصرف سابقاً';
            updateStage4Display(targetNet);
        }
    }

    function updateStage4Display(rawAmount) {
        let finalAmount = Number(rawAmount || 0);
        let fractionDeducted = 0.0;

        if (isFractionDeductionGloballyEnabled && finalAmount > 0) {
            fractionDeducted = Math.round((finalAmount - Math.floor(finalAmount)) * 100) / 100;
            finalAmount = Math.floor(finalAmount);
        }

        document.getElementById('s4_final_check_amount').innerText = finalAmount.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + ' ج.م';

        const fractionNotice = document.getElementById('s4_fraction_deducted_notice');
        if (fractionDeducted > 0) {
            fractionNotice.style.display = 'block';
            document.getElementById('s4_fraction_val').innerText = fractionDeducted.toFixed(2);
        } else {
            fractionNotice.style.display = 'none';
        }

        // التفقيط الآلي
        if (currentCalculationData) {
            if (finalAmount === Math.floor(currentCalculationData.final_check_amount || 0) && currentCalculationData.final_check_tafqeet) {
                document.getElementById('s4_final_tafqeet').innerText = currentCalculationData.final_check_tafqeet;
            } else {
                fetch(`{{ route('benefits.tafqeet') }}?amount=${finalAmount}`)
                    .then(r => r.json())
                    .then(data => {
                        if (data && data.tafqeet) {
                            document.getElementById('s4_final_tafqeet').innerText = data.tafqeet;
                        }
                    })
                    .catch(() => {
                        document.getElementById('s4_final_tafqeet').innerText = currentCalculationData.tafqeet || '---';
                    });
            }
        }
    }

    let customDeductionIndex = {{ count(old('custom_deductions', [])) }};
    function addManualDeductionRow(defaultName = '', defaultAmount = '', defaultNotes = '') {
        const tbody = document.getElementById('custom_deductions_tbody');
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td><input type="text" name="custom_deductions[${customDeductionIndex}][name]" class="form-control form-control-sm fw-bold" value="${defaultName}" placeholder="اسم بند الخصم" required></td>
            <td><input type="number" step="0.01" min="0.01" name="custom_deductions[${customDeductionIndex}][amount]" class="form-control form-control-sm font-monospace text-danger fw-bold" value="${defaultAmount}" placeholder="0.00" required></td>
            <td><input type="text" name="custom_deductions[${customDeductionIndex}][notes]" class="form-control form-control-sm" value="${defaultNotes}" placeholder="ملاحظات"></td>
            <td><button type="button" class="btn btn-outline-danger btn-sm py-0 px-2" onclick="removeManualDeductionRow(this)"><i class="fas fa-trash-alt"></i></button></td>
        `;
        tbody.appendChild(tr);
        customDeductionIndex++;
    }

    function removeManualDeductionRow(btn) {
        const tr = btn.closest('tr');
        if (tr) tr.remove();
    }

    function handleLoanSettlementChange(val) {
        const exemptWrapper = document.getElementById('loan_exempt_months_wrapper');
        const manualWrapper = document.getElementById('manual_loan_deduction_wrapper');
        if (exemptWrapper) exemptWrapper.style.display = (val === 'custom_exemption') ? '' : 'none';
        if (manualWrapper) {
            if (val === 'manual') {
                manualWrapper.classList.add('bg-warning', 'bg-opacity-10', 'p-2', 'rounded');
            } else {
                manualWrapper.classList.remove('bg-warning', 'bg-opacity-10', 'p-2', 'rounded');
            }
        }
    }

    function proceedToClaimExecution() {
        const memberId = document.getElementById('member_id')?.value;
        const reason = document.getElementById('claim_reason')?.value;
        const settlementDate = document.getElementById('settlement_date')?.value;
        if (!memberId) {
            alert('يرجى اختيار العضو أولاً.');
            return;
        }

        const targetUrl = "{{ route('benefits.claims.create') }}";
        const params = new URLSearchParams();
        params.set('member_id', memberId);
        if (reason) params.set('reason', reason);
        if (settlementDate) params.set('settlement_date', settlementDate);
        const disbursementDate = document.getElementById('disbursement_date')?.value;
        if (disbursementDate) params.set('disbursement_date', disbursementDate);

        const excludedMonths = document.getElementById('excluded_service_months')?.value;
        if (excludedMonths > 0) params.set('excluded_service_months', excludedMonths);

        const isDiff = document.getElementById('mode_differential')?.checked;
        if (isDiff) {
            const histAmount = document.getElementById('historical_disbursed_amount')?.value;
            if (histAmount > 0) {
                params.set('historical_entry_mode', '1');
                params.set('historical_disbursed_amount', histAmount);
                const histCheck = document.querySelector('input[name="historical_check_number"]')?.value;
                if (histCheck) params.set('historical_check_number', histCheck);
                const histDate = document.querySelector('input[name="historical_check_date"]')?.value;
                if (histDate) params.set('historical_check_date', histDate);
                const histBank = document.querySelector('select[name="historical_bank_id"]')?.value;
                if (histBank) params.set('historical_bank_id', histBank);
            }
        }

        window.location.href = `${targetUrl}?${params.toString()}`;
    }

    $(document).ready(function() {
        const memberInfoUrl = "{{ url('benefits/member-info') }}";

        $('#member_id').on('change select2:select', function() {
            const memberId = $(this).val();
            if (!memberId) {
                $('#member_quick_info_box').slideUp();
                $('#loan_detected_alert').slideUp();
                $('#unpaid_leaves_alert').slideUp();
                return;
            }
            fetch(`${memberInfoUrl}/${memberId}`)
                .then(res => res.json())
                .then(data => {
                    $('#member_quick_info_box').slideDown();
                    $('#m_info_dept').text(`${data.entity || '---'} / ${data.department || '---'}`);
                    $('#m_info_hire').text(data.hiring_date || '---');
                    $('#m_info_join').text(data.join_date || '---');
                    $('#m_info_retire').text(data.retirement_date || '---');
                    $('#m_info_salary').text(Number(data.basic_salary || 0).toLocaleString('en-US', {minimumFractionDigits: 2}) + ' ج.م');

                    if (data && data.retirement_date) {
                        const reason = $('#claim_reason').val() || '';
                        if (reason.includes('تقاعد')) {
                            $('#settlement_date').val(data.retirement_date);
                        }
                    }

                    if (data && data.has_active_loan) {
                        $('#loan_detected_alert').slideDown();
                        const s = data.loan_summary || {};
                        $('#loan_info_principal').text((s.unpaid_principal || 0).toLocaleString('en-US', {minimumFractionDigits: 2}));
                        $('#loan_info_months').text(s.total_remaining_months || 0);
                        $('#loan_info_interest').text((s.total_future_interest || 0).toLocaleString('en-US', {minimumFractionDigits: 2}));
                        $('#loan_info_total').text((s.contractual_balance || 0).toLocaleString('en-US', {minimumFractionDigits: 2}));
                    } else {
                        $('#loan_detected_alert').slideUp();
                    }

                    if (data && data.has_unpaid_leaves) {
                        $('#unpaid_secondment_contributions').val(data.unpaid_leaves_amount);
                        $('#unpaid_leaves_amount_display').text((data.unpaid_leaves_amount || 0).toLocaleString('en-US', {minimumFractionDigits: 2}));
                        $('#unpaid_leaves_alert').slideDown();
                    } else {
                        $('#unpaid_leaves_alert').slideUp();
                    }
                })
                .catch(console.error);
        });

        $('#claim_reason').on('change select2:select', function() {
            const memberId = $('#member_id').val();
            const reason = $(this).val() || '';
            if (memberId && reason.includes('تقاعد')) {
                fetch(`${memberInfoUrl}/${memberId}`)
                    .then(res => res.json())
                    .then(data => {
                        if (data && data.retirement_date) {
                            $('#settlement_date').val(data.retirement_date);
                        }
                    })
                    .catch(console.error);
            }
        });

        // إذا كان العضو محدداً مسبقاً عبر الرابط
        if ($('#member_id').val()) {
            $('#member_id').trigger('change');
            if ($('#settlement_date').val()) {
                setTimeout(calculateBenefitStages, 300);
            }
        }
    });

    function calculateBenefitStages() {
        const memberId = document.getElementById('member_id')?.value;
        const reason = document.getElementById('claim_reason')?.value;
        const settlementDate = document.getElementById('settlement_date')?.value;

        if (!memberId) {
            alert('يرجى اختيار العضو أولاً.');
            if (window.$ && $('#member_id').data('select2')) $('#member_id').select2('open');
            return;
        }
        if (!reason) {
            alert('يرجى تحديد سبب الاستحقاق.');
            document.getElementById('claim_reason')?.focus();
            return;
        }
        if (!settlementDate) {
            alert('يرجى إدخال تاريخ انتهاء الخدمة (تاريخ الواقعة).');
            document.getElementById('settlement_date')?.focus();
            return;
        }

        const calcBtn = document.getElementById('btn_run_stages_calc');
        const origBtnText = calcBtn.innerHTML;
        calcBtn.disabled = true;
        calcBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> جاري الاحتساب والبحث الاكتواري...';

        const form = document.getElementById('benefitClaimForm');
        const formData = new FormData(form);

        fetch("{{ route('benefits.claims.preview') }}", {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json',
            },
            body: formData
        })
        .then(async res => {
            const data = await res.json();
            if (!res.ok) {
                throw new Error(data.error || data.message || 'حدث خطأ أثناء احتساب الميزة الاكتوارية');
            }
            return data;
        })
        .then(res => {
            currentCalculationData = res;
            const c = res;
            const calc = res.calculation || {};
            const memb = res.member || {};

            // تحديث المرحلة 2: اللائحة والمعايير الاكتوارية
            document.getElementById('s2_bylaw_badge').innerText = calc.bylaw_version_name || c.bylaw_version || 'قرار 548 لسنة 1994';
            document.getElementById('s2_study_name').innerText = calc.actuarial_study?.name || c.study_name || 'لائحة ودراسة 2026 (السارية حالياً)';
            document.getElementById('s2_study_effective').innerText = (calc.actuarial_study?.effective_from && calc.actuarial_study.effective_from !== '---') ? calc.actuarial_study.effective_from : (c.study_effective_from || '2025/07/30');

            const rawApproved = calc.actuarial_study?.approved_at || c.fra_approval_date;
            document.getElementById('s2_study_approved').innerText = (rawApproved && rawApproved !== '---') ? rawApproved : '2026/03/09';

            const rawLegalRef = calc.actuarial_study?.legal_reference || c.legal_reference;
            document.getElementById('s2_legal_ref').innerText = (rawLegalRef && rawLegalRef !== '---') ? rawLegalRef : 'قرار الهيئة العامة للرقابة المالية رقم 691 لسنة 2026';

            const basicSal = calc.basic_salary ?? c.basic_salary ?? 0;
            document.getElementById('s2_basic_salary').innerText = Number(basicSal).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
            document.getElementById('s2_salary_source').innerText = calc.salary_source || c.salary_rule_label || 'الأجر الوظيفي الساري';
            document.getElementById('s2_salary_date').innerText = calc.salary_date || c.salary_rule_as_of || '---';

            document.getElementById('s2_actual_duration').innerText = calc.actual_duration_text || c.actual_service_duration_text || ((calc.actual_months || c.service_months || 0) + ' شهراً');
            const actualBenefit = calc.actual_service_benefit ?? c.actual_benefit_amount ?? 0;
            document.getElementById('s2_actual_benefit').innerText = Number(actualBenefit).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + ' ج.م';

            const prevBenefit = calc.past_service_benefit ?? c.previous_benefit_amount ?? 0;
            const prevLi = document.getElementById('s2_prev_duration_li');
            if (Number(prevBenefit) > 0) {
                prevLi.style.display = 'flex';
                document.getElementById('s2_prev_duration').innerText = calc.previous_duration_text || c.previous_service_duration_text || ((calc.previous_months || 0) + ' شهراً');
                document.getElementById('s2_prev_benefit').innerText = Number(prevBenefit).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + ' ج.م';
            } else {
                prevLi.style.display = 'none';
            }

            const grossBenefit = calc.gross_benefit ?? c.gross_benefit ?? 0;
            const baseBenefit = calc.base_benefit ?? c.base_benefit ?? (Number(actualBenefit) + Number(prevBenefit));
            document.getElementById('s2_base_benefit').innerText = Number(baseBenefit).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + ' ج.م';

            // نسبة سن الخروج
            const exitAge = calc.exit_age ?? c.exit_age ?? 0;
            const exitAgePct = Number(calc.exit_age_percentage ?? c.exit_age_percentage ?? 100);
            const hasReduction = calc.has_exit_age_reduction ?? c.has_exit_age_reduction ?? (baseBenefit > grossBenefit + 0.05);
            const reductionPct = Number(calc.reduction_percentage ?? c.reduction_percentage ?? (hasReduction ? (100 - exitAgePct).toFixed(1) : 0));

            const exitAgeRow = document.getElementById('s2_exit_age_row');
            const formulaRow = document.getElementById('s2_formula_row');
            const formulaText = document.getElementById('s2_formula_text');

            if (hasReduction && exitAgePct < 100) {
                if (exitAgeRow) exitAgeRow.className = 'pt-1 d-flex justify-content-between align-items-center p-2 rounded bg-warning-subtle border border-warning my-1';
                document.getElementById('s2_exit_age_label').innerText = `سن ${exitAge} سنة (خروج مبكر / استقالة)`;
                document.getElementById('s2_exit_age_percentage').className = 'badge bg-warning text-dark font-monospace';
                document.getElementById('s2_exit_age_percentage').innerText = `${exitAgePct}% (تخفيض ${reductionPct}% لعدم بلوغ سن 60)`;
                if (formulaRow && formulaText) {
                    formulaRow.style.display = 'flex';
                    formulaText.innerText = `${Number(baseBenefit).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})} × ${exitAgePct}% = ${Number(grossBenefit).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})} ج.م`;
                }
            } else {
                if (exitAgeRow) exitAgeRow.className = 'pt-1 d-flex justify-content-between align-items-center p-1 rounded bg-light my-1';
                document.getElementById('s2_exit_age_label').innerText = exitAge >= 60 ? `سن التقاعد القانوني (${exitAge} سنة)` : `سن ${exitAge} سنة`;
                document.getElementById('s2_exit_age_percentage').className = 'badge bg-success text-white font-monospace';
                document.getElementById('s2_exit_age_percentage').innerText = '100% (استحقاق كامل بدون تخفيض)';
                if (formulaRow) formulaRow.style.display = 'none';
            }

            document.getElementById('s2_gross_benefit').innerText = Number(grossBenefit).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + ' ج.م';

            // تحديث الشرح الاكتواري والحسابي المفصل
            document.getElementById('s2_case_title').innerText = calc.case_title || c.case_title || 'انتهاء الخدمة واستحقاق الميزة التأمينية';
            document.getElementById('s2_breakdown_text').innerText = calc.breakdown_text || c.breakdown_text || 'الميزة الأساسية = أجر الاشتراك المعتمد × معاملات مدد الخدمة.';
            document.getElementById('s2_rule_applied').innerText = calc.rule_applied || c.rule_applied || 'تطبيق معادلات اللائحة التنفيذية رقم 548.';
            document.getElementById('s2_legal_text').innerText = calc.legal_text || c.legal_text || 'قرار الهيئة العامة للرقابة المالية والقرار 548 لسنة 1994.';
            document.getElementById('s2_case_badge').innerText = (hasReduction && exitAgePct < 100) ? 'خروج مبكر / بنسبة سن' : 'تقاعد واستحقاق كامل';

            // تفاصيل الخطوات إن وجدت
            const stepsList = document.getElementById('s2_steps_list');
            const stepsContainer = document.getElementById('s2_steps_container');
            const details = calc.calculation_details || c.calculation_details || {};
            
            if (details.winner_reason) {
                document.getElementById('s2_winner_reason').innerText = details.winner_reason;
            } else if (hasReduction && exitAgePct < 100) {
                document.getElementById('s2_winner_reason').innerText = `تم تطبيق نسبة استحقاق سن الخروج (${exitAgePct}%) لسن ${exitAge} سنة طبقاً لجدول المادة 10 ومقارنتها بحد رد الاشتراكات وصرف القيمة الأفضل للعضو.`;
            } else {
                document.getElementById('s2_winner_reason').innerText = 'تم احتساب الميزة الأساسية كاملة بنسبة 100% بموجب أحكام القرار 548 لسنة 1994 ودراسة الرقابة المالية السارية.';
            }

            // بناء قائمة خطوات ومراحل الاحتساب الاكتواري خطوة بخطوة بالكامل
            const comprehensiveSteps = [];
            const actualText = calc.actual_duration_text || c.actual_service_duration_text || ((calc.actual_months || c.service_months || 0) + ' شهراً');
            const prevText = calc.previous_duration_text || c.previous_service_duration_text || ((calc.previous_months || 0) + ' شهراً');
            const actualFmt = Number(actualBenefit).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
            const prevFmt = Number(prevBenefit).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
            const baseFmt = Number(baseBenefit).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
            const grossFmt = Number(grossBenefit).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});

            comprehensiveSteps.push(`1. مدة الاشتراك الفعلي للصندوق: (${actualText}) بمعدل 1.5 شهر/سنة عن كل سنة اشتراك = ${actualFmt} ج.م.`);
            if (Number(prevBenefit) > 0) {
                comprehensiveSteps.push(`2. مدة الخدمة السابقة (مؤسسين): (${prevText}) بمعدل 0.2 شهر/سنة عن كل سنة خدمة سابقة = ${prevFmt} ج.م.`);
                comprehensiveSteps.push(`3. جمع استحقاق المدد الأساسية بالكامل (100%): ${actualFmt} + ${prevFmt} = ${baseFmt} ج.م.`);
            } else {
                comprehensiveSteps.push(`2. إجمالي استحقاق المدة الأساسية بالكامل (100%) = ${baseFmt} ج.م.`);
            }

            if (hasReduction && exitAgePct < 100) {
                comprehensiveSteps.push(`4. تطبيق معامل سن الخروج اللائحي (المادة 9 بند 2): سن العضو (${exitAge} سنة) يستحق نسبة ${exitAgePct}% (تخفيض ${reductionPct}% لعدم بلوغ سن التقاعد 60 سنة).`);
                comprehensiveSteps.push(`5. المعادلة الرياضية للتخفيض بالسن: ${baseFmt} ج.م × ${exitAgePct}% = ${grossFmt} ج.م.`);
                if (details.method_2 && details.method_2.amount) {
                    const contFmt = Number(details.method_2.total_contributions || 0).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
                    const refFmt = Number(details.method_2.amount || 0).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
                    comprehensiveSteps.push(`6. حد الأمان والضمان لرد الاشتراكات (المادة 9 بند 1): 80% × ${contFmt} ج.م = ${refFmt} ج.م.`);
                    comprehensiveSteps.push(`7. قرار الاعتماد النهائي: يُصرف الاستحقاق بموجب نسبة السن (${grossFmt} ج.م) لأنه أكبر من حد رد الاشتراكات (${refFmt} ج.م) وهو الخيار الأفضل والأعلى للعضو قانوناً.`);
                }
            } else {
                comprehensiveSteps.push(`4. الاستحقاق القانوني بنسبة 100% كاملة دون أي تخفيض لبلوغ سن التقاعد القانوني أو الوفاة أو العجز.`);
            }

            comprehensiveSteps.push(`8. إجمالي استحقاق الميزة التأمينية المعتمد قبل الاستقطاعات والمديونيات = ${grossFmt} ج.م.`);

            stepsList.innerHTML = '';
            comprehensiveSteps.forEach(step => {
                const li = document.createElement('li');
                li.className = 'list-group-item bg-transparent px-0 py-1 text-dark fw-semibold';
                li.innerHTML = `<i class="fas fa-check-circle text-primary me-2"></i> ${step}`;
                stepsList.appendChild(li);
            });
            stepsContainer.style.display = 'block';

            const totalDeductions = calc.total_deductions ?? c.total_deductions ?? 0;
            document.getElementById('s2_total_deductions_badge').innerText = Number(totalDeductions).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + ' ج.م';

            const dedTbody = document.getElementById('s2_deductions_tbody');
            dedTbody.innerHTML = '';

            const deductionsList = [];
            if (Number(calc.loan_deduction || 0) > 0) {
                deductionsList.push({ label: 'تسوية سلفة / قرض الأعضاء', amount: calc.loan_deduction });
            }
            if (Number(calc.secondment_deduction || 0) > 0) {
                deductionsList.push({ label: calc.secondment_deduction_label || 'متأخرات إجازة / إعارة', amount: calc.secondment_deduction });
            }
            if (calc.custom_deductions && Array.isArray(calc.custom_deductions)) {
                calc.custom_deductions.forEach(d => deductionsList.push(d));
            } else if (c.deductions_breakdown && Array.isArray(c.deductions_breakdown)) {
                c.deductions_breakdown.forEach(d => deductionsList.push(d));
            }

            if (deductionsList.length > 0) {
                deductionsList.forEach(item => {
                    const row = document.createElement('tr');
                    row.innerHTML = `
                        <td class="text-muted py-1">${item.label || item.name}:</td>
                        <td class="text-end font-monospace text-danger py-1 fw-bold">- ${Number(item.amount || 0).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})} ج.م</td>
                    `;
                    dedTbody.appendChild(row);
                });
            } else {
                dedTbody.innerHTML = `<tr><td colspan="2" class="text-muted text-center py-2">لا توجد استقطاعات أو ديون مخصومة.</td></tr>`;
            }

            const netBenefit = calc.net_benefit ?? c.net_benefit ?? 0;
            document.getElementById('s2_net_benefit').innerText = Number(netBenefit).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + ' ج.م';
            document.getElementById('s2_tafqeet').innerText = calc.tafqeet || c.tafqeet || '---';

            // تحديث المرحلة 3 والمرحلة 4
            document.getElementById('s3_reference_target_net').innerText = Number(netBenefit).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + ' ج.م';

            // إظهار المرحلة 2 للاعتماد
            $('#stage_2_calculation_card').slideDown();

            const hasPriorDisbursement = (res.has_paid_claim === true) || (res.existing_claim_status === 'paid');
            const isDiffMode = document.getElementById('mode_differential')?.checked;

            if (hasPriorDisbursement) {
                // مسجل للعضو مطالبة ميزة سابقة مدفوعة في المنظومة -> فتح مرحلة الفروق تلقائياً وتفعيل النمط
                if (document.getElementById('s3_prior_claim_alert')) {
                    document.getElementById('s3_prior_claim_alert').style.display = 'block';
                    document.getElementById('s3_prior_claim_no').innerText = res.paid_claim_number || '---';
                    document.getElementById('s3_prior_claim_amt').innerText = Number(res.paid_claim_amount || 0).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
                }
                if (document.getElementById('historical_disbursed_amount') && !document.getElementById('historical_disbursed_amount').value && res.paid_claim_amount) {
                    document.getElementById('historical_disbursed_amount').value = res.paid_claim_amount;
                }
                if (document.getElementById('mode_differential')) {
                    document.getElementById('mode_differential').checked = true;
                    toggleDisbursementMode('differential');
                }
                $('#stage_3_differential_card').slideDown();
                $('#opt_show_stage_3_container').hide();
                calculateLiveDifferential();
            } else if (isDiffMode) {
                // العضو مفعل نمط الفروق يدوياً مسبقاً
                $('#stage_3_differential_card').slideDown();
                $('#opt_show_stage_3_container').hide();
                calculateLiveDifferential();
            } else {
                // عضو لم يسبق له الصرف: إخفاء مرحلة الفروق وخياراتها تماماً والانتقال مباشرة للمرحلة 4
                $('#stage_3_differential_card').hide();
                if (document.getElementById('mode_first_time')) {
                    document.getElementById('mode_first_time').checked = true;
                }
                toggleDisbursementMode('first_time');
                $('#opt_show_stage_3_container').slideDown();
                updateStage4Display(netBenefit);
            }

            $('#stage_4_submit_container').slideDown();

            // تمرير الشاشة بسلاسة للمرحلة 2
            $('html, body').animate({
                scrollTop: $('#stage_2_calculation_card').offset().top - 80
            }, 600);
        })
        .catch(err => {
            alert(err.message || 'تعذر حساب الميزة.');
        })
        .finally(() => {
            calcBtn.disabled = false;
            calcBtn.innerHTML = origBtnText;
        });
    }
</script>
@endpush
