<!-- ============================================== -->
<!-- النوافذ المنبثقة (Modals) المنظمة والخالية من التعارض -->
<!-- ============================================== -->

<!-- 1. نافذة تسجيل حركة وظيفية / إعارة / ندب مع الفلترة الهرمية والربط المؤسسي الصارم -->
<div class="modal fade text-start" id="addCareerMovementModal" tabindex="-1" aria-hidden="true" dir="rtl">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold"><i class="fas fa-exchange-alt me-1"></i> تسجيل حركة وظيفية / إعارة / ندب للعضو</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('members.career_movements.store', $member->id) }}" method="POST">
                @csrf
                <div class="modal-body bg-light p-4">
                    <!-- تنبيه نوع الحركة والقواعد الحاكمة -->
                    <div class="mb-3">
                        <label class="form-label fw-bold">نوع الحركة الوظيفية *</label>
                        <select name="movement_type" id="career_movement_type" class="form-select fw-bold" required onchange="handleMovementTypeChange(this.value)">
                            <optgroup label="جهات ووزارات خارجية (انتداب وإعارة - الحصة الكاملة)">
                                <option value="secondment">إعارة لجهة خارجية (يتحمل العضو حصة الهيئة بالكامل)</option>
                                <option value="deputation">ندب للعمل بجهة خارجية (يتحمل الحصة الكاملة)</option>
                                <option value="secondment_end">إنهاء إعارة والعودة للعمل بالهيئة</option>
                                <option value="deputation_end">إنهاء ندب والعودة للعمل بالهيئة</option>
                            </optgroup>
                            <optgroup label="الهيكل الداخلي لهيئة الطرق والكباري (حصة العضو فقط)">
                                <option value="transfer">نقل داخلي بين القطاعات / الإدارات التابعة للهيئة</option>
                                <option value="promotion">ترقية وظيفية داخلية</option>
                            </optgroup>
                            <optgroup label="إجازات خاصة (تحمل كامل الاشتراكات)">
                                <option value="unpaid_leave">إجازة بدون مرتب (تحمل كامل الاشتراكات)</option>
                                <option value="unpaid_leave_end">إنهاء إجازة بدون مرتب والعودة للعمل</option>
                            </optgroup>
                        </select>
                    </div>

                    <!-- إشعار القيود اللائحية التفاعلي -->
                    <div class="alert alert-info py-2 small mb-3" id="to_entity_hint">
                        <i class="fas fa-info-circle me-1"></i> يحدد نوع الحركة ما إذا كان مسموحاً باختيار جهة خارجية أو قطاع داخلي لحفظ سلامة الحسابات والتأمين.
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">الأثر المالي على نسبة الخصم</label>
                            <select name="financial_impact_type" id="financial_impact_type" class="form-select" onchange="handleImpactTypeChange(this.value)">
                                <option value="full_share">الحصة الكاملة (العضو + جهة العمل)</option>
                                <option value="standard">حسب الشريحة العمرية واللائحة (افتراضي)</option>
                                <option value="custom_percentage">تحديد نسبة استقطاع مخصصة (%)</option>
                                <option value="exempt">إعفاء من الاشتراكات خلال الفترة</option>
                            </select>
                        </div>
                        <div class="col-md-6" id="custom_rate_div">
                            <label class="form-label fw-bold">نسبة الاستقطاع المطبقة (%)</label>
                            <input type="number" step="0.01" name="contribution_percentage" id="career_rate_input" class="form-control font-monospace" placeholder="مثال: 18.00" oninput="handleImpactTypeChange('custom_percentage')">
                            <small class="text-muted x-small">تحسب تلقائياً وفق الفئة العمرية ونوع الحركة</small>
                        </div>
                    </div>

                    <!-- بيان الأثر المالي واللائحي التفاعلي -->
                    <div class="card bg-white border p-3 mb-3 shadow-sm">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="small fw-bold text-dark"><i class="fas fa-calculator text-primary me-1"></i> الأثر المالي على نسبة الاشتراكات الشهرية:</span>
                            <span class="badge bg-warning text-dark fs-6 font-monospace" id="career_rate_display">--%</span>
                        </div>
                        <div class="small text-muted" id="career_rate_info">
                            جاري احتساب الشريحة العمرية ونسبة الاستقطاع المعتمدة بلائحة الصندوق...
                        </div>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">تاريخ البدء *</label>
                            <input type="date" name="start_date" id="career_start_date" class="form-control" value="{{ now()->format('Y-m-d') }}" required onchange="handleMovementTypeChange(document.getElementById('career_movement_type').value)">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">تاريخ الانتهاء (اختياري)</label>
                            <input type="date" name="end_date" id="career_end_date" class="form-control">
                        </div>
                    </div>

                    <!-- ربط الجهات والإدارات التابعة لها بشكل هرمي (Cascading) -->
                    <div class="row g-3 mb-3 p-3 bg-white border rounded">
                        <div class="col-12 border-bottom pb-2">
                            <strong class="text-primary small"><i class="fas fa-sitemap me-1"></i> ربط الجهات بالإدارات التابعة لها حصراً</strong>
                        </div>

                        <!-- من جهة ومن إدارة -->
                        <div class="col-md-6">
                            <label class="form-label fw-bold small">من جهة:</label>
                            <select name="from_entity_id" id="career_from_entity" class="form-select" onchange="handleFromEntityChange(this)">
                                <option value="">-- اختر الجهة الحالية --</option>
                                @foreach($entities as $ent)
                                    <option value="{{ $ent->id }}" data-type="{{ $ent->type }}" {{ $member->entity_id == $ent->id ? 'selected' : '' }}>
                                        {{ $ent->name }} ({{ $ent->type === 'external' ? 'خارجية' : 'داخلية' }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small">من إدارة (التابعة للجهة المحددة):</label>
                            <select name="from_department_id" id="career_from_dept" class="form-select">
                                <option value="">-- اختر الإدارة التابعة للجهة --</option>
                            </select>
                        </div>

                        <!-- إلى جهة وإلى إدارة -->
                        <div class="col-md-6">
                            <label class="form-label fw-bold small">إلى جهة المنقول / المنتدب إليها: *</label>
                            <select name="to_entity_id" id="career_to_entity" class="form-select fw-bold" required onchange="handleToEntityChange(this)">
                                <option value="">-- اختر الجهة --</option>
                                @foreach($entities as $ent)
                                    <option value="{{ $ent->id }}" data-type="{{ $ent->type }}" data-name="{{ $ent->name }}">
                                        {{ $ent->name }} ({{ $ent->type === 'external' ? 'خارجية' : 'داخلية' }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small">إلى إدارة (التابعة للجهة حصراً):</label>
                            <select name="to_department_id" id="career_to_dept" class="form-select">
                                <option value="">-- اختر الإدارة التابعة للجهة --</option>
                            </select>
                        </div>

                        <div class="col-12 mt-2">
                            <label class="form-label fw-bold small">مسمى الجهة بالقرار الإداري (اختياري في حال التوثيق الخارجي):</label>
                            <input type="text" name="destination_entity" id="career_dest_entity" class="form-control" placeholder="يملأ آلياً باختيار الجهة أو يدخل يدوياً...">
                        </div>
                    </div>

                    <div class="mb-2">
                        <label class="form-label fw-bold">بيان وملاحظات القرار الإداري</label>
                        <textarea name="notes" class="form-control" rows="2" placeholder="رقم وتاريخ القرار الإداري الصادر..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-primary fw-bold">💾 حفظ الحركة وتطبيق الأثر الوظيفي</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- 2. نافذة إضافة اشتراك شهري فردي -->
<div class="modal fade" id="addSingleSubModal" tabindex="-1" aria-hidden="true" dir="rtl">
    <div class="modal-dialog">
        <div class="modal-content text-start" dir="rtl">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold">➕ إضافة اشتراك شهري فردي للعضو</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="إغلاق"></button>
            </div>
            <form action="{{ route('subscriptions.store_single') }}" method="POST">
                @csrf
                <input type="hidden" name="member_id" value="{{ $member->id }}">
                <input type="hidden" name="redirect_to" value="{{ route('members.statement', ['id' => $member->id, 'year' => $smartGridYear]) }}#tab-subscriptions">
                <div class="modal-body text-end">
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">السنة <span class="text-danger">*</span></label>
                            <input type="number" name="year" class="form-control fw-bold" value="{{ $smartGridYear }}" required min="1990" max="2050">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">الشهر <span class="text-danger">*</span></label>
                            <select name="month" class="form-select fw-bold" required>
                                @for($m = 1; $m <= 12; $m++)
                                    <option value="{{ $m }}" {{ $m == date('n') ? 'selected' : '' }}>{{ $m }} - {{ \Carbon\Carbon::create(null, $m, 1)->locale('ar')->translatedFormat('F') }}</option>
                                @endfor
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">تاريخ الاستقطاع <span class="text-danger">*</span></label>
                        <input type="date" name="deduction_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">نوع الاشتراك <span class="text-danger">*</span></label>
                        <select name="subscription_type_id" id="add_sub_type" class="form-select" required>
                            <option value="">-- اختر نوع الاشتراك --</option>
                            @foreach($subscriptionTypes as $type)
                                <option value="{{ $type->id }}">{{ $type->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">بند الاشتراك <span class="text-danger">*</span></label>
                        <select name="subscription_detail_id" id="add_sub_detail" class="form-select" required>
                            <option value="">-- اختر النوع أولاً --</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">قيمة الاشتراك (ج.م) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="0" name="subscription_amount" class="form-control fw-bold text-primary fs-5" required placeholder="0.00">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">حالة السداد المحاسبي <span class="text-danger">*</span></label>
                        <select name="is_paid" class="form-select fw-bold">
                            <option value="1">مسدد (توليد سند قبض وقيد يومية آلي)</option>
                            <option value="0" selected>غير مسدد (مستحق ولم يتم تحصيله)</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-success fw-bold">💾 حفظ وتسجيل الاشتراك</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- 3. نافذة إضافة أجر وظيفي جديد -->
<div class="modal fade" id="addSalaryModal" tabindex="-1" aria-hidden="true" dir="rtl">
    <div class="modal-dialog">
        <div class="modal-content text-start border-0 shadow" dir="rtl">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title fw-bold">
                    <i class="fas fa-plus-circle me-1"></i> إضافة أجر وظيفي جديد للعضو: {{ $member->name }}
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="إغلاق"></button>
            </div>
            <form action="{{ route('members.salaries.store', $member->id) }}" method="POST">
                @csrf
                <input type="hidden" name="redirect_to" value="{{ route('members.statement', $member->id) }}#tab-salaries">
                <div class="modal-body text-end p-4">
                    <div class="alert alert-info py-2 small mb-3">
                        <i class="fas fa-info-circle me-1"></i>
                        سيتم إضافة الأجر الجديد وتحديث فترات السريان وتحديث الأجر الأساسي للعضو تلقائياً مع البقاء في بيان العضو.
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">الأجر الوظيفي الأساسي الجديد (ج.م) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="0" name="basic_salary" class="form-control fw-bold text-primary fs-5" required value="{{ $member->basic_salary }}">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">تاريخ السريان <span class="text-danger">*</span></label>
                        <input type="date" name="effective_from" class="form-control fw-bold" required value="{{ date('Y-m-d') }}">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">مسمى الأجر أو سبب التعديل</label>
                        <input type="text" name="reason" class="form-control" placeholder="مثل: علاوة ترقية / تسوية أجر دورية">
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-success fw-bold">
                        <i class="fas fa-save me-1"></i> حفظ وتحديث أجر العضو
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- 4. نافذة تفاصيل الشهر الفورية من مصفوفة الـ 32 عاماً -->
<div class="modal fade" id="monthDetailModal" tabindex="-1" aria-hidden="true" dir="rtl">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content text-start border-0 shadow-lg" dir="rtl">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold" id="monthModalTitle">📅 تفاصيل استحقاق واشتراك الشهر</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="إغلاق"></button>
            </div>
            <div class="modal-body text-end p-4">
                <div class="alert alert-info py-2 px-3 fw-bold mb-3" id="monthModalDesc"></div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <div class="p-2 border rounded bg-light">
                            <small class="text-muted d-block">السنة المالية</small>
                            <span class="fw-bold fs-6 font-monospace" id="monthModalYear"></span>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-2 border rounded bg-light">
                            <small class="text-muted d-block">الشهر</small>
                            <span class="fw-bold fs-6 font-monospace" id="monthModalMonth"></span>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-2 border rounded bg-light">
                            <small class="text-muted d-block">قيمة الاشتراك</small>
                            <span class="fw-bold fs-6 text-primary font-monospace" id="monthModalAmount"></span>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-2 border rounded bg-light">
                            <small class="text-muted d-block">حالة السداد</small>
                            <span class="fw-bold fs-6" id="monthModalStatus"></span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary fw-bold" data-bs-dismiss="modal">إغلاق</button>
                <a href="#" id="monthModalFilterBtn" class="btn btn-primary fw-bold">
                    <i class="fas fa-list me-1"></i> استعراض في السجل التفصيلي
                </a>
            </div>
        </div>
    </div>
</div>

<!-- 5. نافذة تسجيل إجازة بدون مرتب للعضو -->
<div class="modal fade text-start" id="addMemberUnpaidLeaveModal" tabindex="-1" aria-hidden="true" dir="rtl">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold">
                    <i class="fas fa-calendar-minus me-1"></i> تسجيل طلب إجازة بدون مرتب للعضو: {{ $member->name }}
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('unpaid_leaves.store') }}" method="POST">
                @csrf
                <input type="hidden" name="member_id" value="{{ $member->id }}">
                <div class="modal-body bg-light">
                    <div class="alert alert-info py-2 small mb-3">
                        <i class="fas fa-info-circle me-1"></i>
                        طبقاً للمادتين (7) و (8) من لائحة الصندوق، يلتزم العضو بسداد كامل الاشتراكات (حصة العضو + حصة الهيئة) للحفاظ على تسلسل مدته التأمينية.
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">تاريخ بدء الإجازة *</label>
                            <input type="date" name="start_date" id="m_leave_start" class="form-control" value="{{ now()->format('Y-m-d') }}" min="1994-01-01" max="2040-12-31" required onchange="recalcMemberLeave()">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">تاريخ انتهاء الإجازة *</label>
                            <input type="date" name="end_date" id="m_leave_end" class="form-control" min="1994-01-01" max="2040-12-31" required onchange="recalcMemberLeave()">
                        </div>
                    </div>

                    <input type="hidden" name="periods_breakdown" id="m_periods_breakdown_input">

                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">الأجر الأساسي الخاضع للاشتراك *</label>
                            <input type="number" step="0.01" name="basic_salary" id="m_leave_salary" class="form-control font-monospace" value="{{ $member->activeSalaryAsOf(now()) }}" required oninput="recalcMemberLeaveLocally()">
                            <small class="text-primary x-small d-block mt-1" id="m_salary_hint">
                                <i class="fas fa-check-circle me-1"></i> يتم تحديد الأجر الوظيفي آلياً بحسب تاريخ سريان الإجازة
                            </small>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">نسبة الاستقطاع الشهري (%) *</label>
                            <div class="input-group">
                                <input type="number" step="0.01" name="contribution_percentage" id="m_leave_pct" class="form-control font-monospace" value="13.00" required oninput="recalcMemberLeaveLocally()">
                                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="recalcMemberLeave(false)" title="تطبيق النسبة الكاملة">حصة كاملة</button>
                            </div>
                            <small class="text-primary x-small d-block mt-1" id="m_rate_hint">
                                <i class="fas fa-check-circle me-1"></i> الحصة الكاملة المحددة بلائحة الصندوق وفق الشريحة العمرية
                            </small>
                        </div>
                    </div>

                    <!-- تفصيل فترات الإجازة وتدرج الأجور القانونية في حال تعدد الفترات أو السنوات -->
                    <div id="m_multi_periods_section" class="mb-3" style="display: none;">
                        <div class="card border-primary shadow-sm">
                            <div class="card-header bg-primary text-white py-1 px-2 d-flex justify-content-between align-items-center">
                                <span class="small fw-bold"><i class="fas fa-layer-group me-1"></i> تفصيل فترات الإجازة وتدرج الأجور القانونية</span>
                                <span class="badge bg-light text-primary font-monospace" id="m_multi_periods_badge">0 فترات</span>
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-sm table-bordered text-center align-middle mb-0 font-monospace" style="font-size: 11px;">
                                        <thead class="table-light">
                                            <tr>
                                                <th>#</th>
                                                <th>من تاريخ</th>
                                                <th>إلى تاريخ</th>
                                                <th>الشهور</th>
                                                <th>الأجر الوظيفي</th>
                                                <th>النسبة</th>
                                                <th>الاشتراك الشهري</th>
                                                <th>إجمالي الفترة</th>
                                            </tr>
                                        </thead>
                                        <tbody id="m_multi_periods_tbody">
                                        </tbody>
                                        <tfoot class="table-light fw-bold">
                                            <tr>
                                                <td colspan="3" class="text-start pe-2">المجموع الكلي لأصل الاشتراكات</td>
                                                <td id="m_multi_periods_total_months" class="text-dark">0 شهر</td>
                                                <td colspan="3">-</td>
                                                <td id="m_multi_periods_total_base" class="text-primary">0.00 ج.م</td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- خيارات غرامة التأخير ومعدل عائد الاستثمار اللائحي -->
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <div class="card h-100 border p-2 bg-white shadow-sm">
                                <div class="form-check form-switch mb-2">
                                    <input class="form-check-input" type="checkbox" name="has_delay_penalty" id="m_has_delay_penalty_check" value="1" onchange="mToggleDelayPenalty()">
                                    <label class="form-check-label fw-bold text-danger" for="m_has_delay_penalty_check">
                                        <i class="fas fa-exclamation-triangle me-1"></i> تطبيق غرامة تأخير
                                    </label>
                                </div>
                                <div id="m_delay_penalty_fields" style="display: none;">
                                    <div class="row g-1">
                                        <div class="col-6">
                                            <label class="form-label x-small text-muted mb-0">نسبة الغرامة (%)</label>
                                            <div class="input-group input-group-sm">
                                                <input type="number" step="0.01" name="delay_penalty_rate" id="m_delay_penalty_rate_input" class="form-control font-monospace text-center bg-light" value="{{ number_format((float)(\App\Models\Setting::where('key', 'loan_delay_penalty_percentage')->value('value') ?? fund_rule('loan_delay_penalty_percentage', 5.00)), 2, '.', '') }}" readonly tabindex="-1" style="background-color: #f1f3f5 !important; cursor: not-allowed;">
                                                <span class="input-group-text">%</span>
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label x-small text-muted mb-0">مبلغ الغرامة (ج.م)</label>
                                            <input type="number" step="0.01" name="delay_penalty_amount" id="m_delay_penalty_amount_input" class="form-control form-control-sm font-monospace text-center bg-light" value="0.00" readonly tabindex="-1" style="background-color: #f1f3f5 !important; cursor: not-allowed;">
                                        </div>
                                    </div>
                                    <small class="x-small text-muted d-block mt-1">تُحدد النسبة والمبلغ تلقائياً وفق إعدادات ولائحة الصندوق وغير قابلة للتعديل الشخصي.</small>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="card h-100 border p-2 bg-white shadow-sm">
                                <div class="form-check form-switch mb-2">
                                    <input class="form-check-input" type="checkbox" name="has_investment_return" id="m_has_investment_return_check" value="1" onchange="mToggleInvestmentReturn()">
                                    <label class="form-check-label fw-bold text-primary" for="m_has_investment_return_check">
                                        <i class="fas fa-chart-line me-1"></i> إضافة عائد استثمار (مادة 7)
                                    </label>
                                </div>
                                <div id="m_investment_return_fields" style="display: none;">
                                    <div class="row g-1">
                                        <div class="col-6">
                                            <label class="form-label x-small text-muted mb-0">معدل الاستثمار السنوي</label>
                                            <div class="input-group input-group-sm">
                                                <input type="number" step="0.01" name="investment_return_rate" id="m_investment_return_rate_input" class="form-control font-monospace text-center bg-light" value="{{ number_format((float)(\App\Models\Setting::where('key', 'loan_delay_rate')->value('value') ?? fund_rule('loan_delay_rate', 12.50)), 2, '.', '') }}" readonly tabindex="-1" style="background-color: #f1f3f5 !important; cursor: not-allowed;">
                                                <span class="input-group-text">%</span>
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label x-small text-muted mb-0">قيمة العائد (ج.م)</label>
                                            <input type="number" step="0.01" name="investment_return_amount" id="m_investment_return_amount_input" class="form-control form-control-sm font-monospace text-center bg-light" value="0.00" readonly tabindex="-1" style="background-color: #f1f3f5 !important; cursor: not-allowed;">
                                        </div>
                                    </div>
                                    <small class="x-small text-muted d-block mt-1">تُحدد النسبة والمبلغ تلقائياً وفق المادة (7) وإعدادات الصندوق وغير قابلة للتعديل الشخصي.</small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- صندوق النتائج الحسابية الفورية والتفصيلية -->
                    <div class="card bg-white border p-3 mb-3">
                        <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-2">
                            <h6 class="fw-bold text-dark mb-0"><i class="fas fa-calculator me-1"></i> البيان الحسابي التقديري</h6>
                            <span class="badge bg-primary px-2" id="m_calc_status_badge">حساب لائحى فوري</span>
                        </div>
                        <div class="row text-center g-2 font-monospace mb-2">
                            <div class="col-3">
                                <div class="p-2 border rounded bg-light">
                                    <small class="text-muted d-block" style="font-size: 11px;">عدد الشهور</small>
                                    <span class="fw-bold text-dark" id="m_calc_months">0 شهر</span>
                                </div>
                            </div>
                            <div class="col-3">
                                <div class="p-2 border rounded bg-light">
                                    <small class="text-muted d-block" style="font-size: 11px;">الاشتراك الشهري</small>
                                    <span class="fw-bold text-primary" id="m_calc_monthly">0.00 ج.م</span>
                                </div>
                            </div>
                            <div class="col-3">
                                <div class="p-2 border rounded bg-light">
                                    <small class="text-muted d-block" style="font-size: 11px;">أصل الاشتراكات</small>
                                    <span class="fw-bold text-secondary" id="m_calc_base" data-raw="0">0.00 ج.م</span>
                                </div>
                            </div>
                            <div class="col-3">
                                <div class="p-2 border rounded bg-light border-success">
                                    <small class="text-muted d-block" style="font-size: 11px;">الإجمالي المطلوب</small>
                                    <span class="h6 fw-bold text-success mb-0" id="m_calc_total">0.00 ج.م</span>
                                </div>
                            </div>
                        </div>

                        <!-- تفصيل عناصر ومراحل الحساب -->
                        <div class="p-2 bg-light border rounded small">
                            <div class="fw-bold text-dark mb-1"><i class="fas fa-list-ol me-1 text-primary"></i> خطوات الحساب وتوزيع المطالبة:</div>
                            <ul class="list-unstyled mb-0 font-monospace" style="font-size: 12px;" id="m_calculation_steps_list">
                                <li class="text-muted">• حدد تاريخ بدء وانتهاء الإجازة لعرض خطوات الاحتساب التفصيلية...</li>
                            </ul>
                        </div>
                    </div>

                    <div class="row g-2 mb-2">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">رقم قرار الإجازة</label>
                            <input type="text" name="decision_number" class="form-control" placeholder="رقم وتاريخ القرار...">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">ملاحظات</label>
                            <input type="text" name="notes" class="form-control" placeholder="سبب الإجازة...">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-primary fw-bold">💾 حفظ واعتماد المطالبة</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- 6. نافذة تحصيل دفعة سداد لاشتراكات إجازة بدون مرتب -->
<div class="modal fade text-start" id="statementPaymentModal" tabindex="-1" aria-hidden="true" dir="rtl">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title fw-bold">
                    <i class="fas fa-hand-holding-usd me-1"></i> تحصيل دفعة سداد اشتراكات
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="" method="POST" id="stmtPaymentForm">
                @csrf
                <div class="modal-body bg-light">
                    <div class="card bg-white border p-2 mb-3">
                        <div class="small fw-bold text-dark">العضو: {{ $member->name }}</div>
                        <div class="small text-muted font-monospace" id="stmt_modal_req">طلب رقم: ---</div>
                        <div class="d-flex justify-content-between align-items-center mt-1 border-top pt-1">
                            <span class="small fw-bold text-danger">المتبقي المطلوب:</span>
                            <span class="h6 fw-bold text-danger mb-0 font-monospace" id="stmt_modal_remaining">0.00 ج.م</span>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">المبلغ المسدد الآن (ج.م) *</label>
                        <div class="input-group">
                            <input type="number" step="0.01" name="amount" id="stmt_amount_input" class="form-control font-monospace fw-bold" required min="1">
                            <button type="button" class="btn btn-outline-success btn-sm fw-bold" onclick="payFullStatementRemaining()">كامل المتبقي</button>
                        </div>
                        <small class="text-muted x-small">يمكن سداد المبلغ على أجزاء أو دفعة واحدة</small>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">تاريخ السداد *</label>
                            <input type="date" name="payment_date" class="form-control font-monospace" value="{{ date('Y-m-d') }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">طريقة السداد *</label>
                            <select name="payment_method" class="form-select fw-bold" required onchange="toggleStmtBankFields(this.value)">
                                @include('partials.payment_method_options', ['selectedCode' => 'cash', 'showAccount' => true])


                            </select>
                        </div>
                    </div>

                    <div id="stmt_bank_fields" style="display: none;">
                        <div class="row g-2 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold">البنك</label>
                                <select name="bank_id" class="form-select">
                                    <option value="">-- اختر البنك --</option>
                                    @foreach($banks as $b)
                                        <option value="{{ $b->id }}">{{ $b->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">رقم الشيك / الحوالة</label>
                                <input type="text" name="check_number" class="form-control font-monospace">
                            </div>
                        </div>
                    </div>

                    <div class="mb-2">
                        <label class="form-label fw-bold">ملاحظات</label>
                        <input type="text" name="notes" class="form-control" placeholder="ملاحظات تظهر بسند القبض...">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-success fw-bold px-3">
                        <i class="fas fa-check-circle me-1"></i> اعتماد التحصيل وتوليد القيد المحاسبي
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- نافذة سداد رسوم الانضمام لأول مرة للعضو -->
<div class="modal fade text-start" id="payJoiningFeeModal" tabindex="-1" aria-hidden="true" dir="rtl">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="{{ route('members.pay_joining_fee', $member->id) }}" method="POST">
                @csrf
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title fw-bold">
                        <i class="fas fa-cash-register me-2"></i> سداد رسوم الاشتراك لأول مرة (رسم الانضمام) - {{ $member->name }}
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body bg-light">
                    <!-- البيان الاكتواري المحسوب -->
                    <div class="card border mb-3">
                        <div class="card-header bg-white fw-bold py-2 small">
                            <i class="fas fa-calculator text-primary me-1"></i> البيان الاكتواري للرسوم المستحقة (المادتان 6 و 8 من اللائحة):
                        </div>
                        <div class="card-body p-2 bg-white">
                            <div class="row text-center g-2 small">
                                <div class="col-4 border-end">
                                    <span class="text-muted d-block">الشق الثابت (نصف شهر):</span>
                                    <strong class="text-primary font-monospace">{{ number_format($joiningFeeCalculation['base_fee'] ?? 0, 2) }} ج.م</strong>
                                </div>
                                <div class="col-4 border-end">
                                    <span class="text-muted d-block">الشق المتغير (معامل السن):</span>
                                    <strong class="text-primary font-monospace">{{ number_format($joiningFeeCalculation['variable_fee'] ?? 0, 2) }} ج.م</strong>
                                </div>
                                <div class="col-4">
                                    <span class="text-muted d-block">الإجمالي اللائحي:</span>
                                    <strong class="text-danger font-monospace fs-6">{{ number_format($joiningFeeCalculation['total_fee'] ?? 0, 2) }} ج.م</strong>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">المبلغ المسدد (ج.م) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" name="amount" class="form-control font-monospace fw-bold fs-5 text-success" value="{{ $joiningFeeCalculation['total_fee'] ?? 0 }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">تاريخ السداد / التوريد <span class="text-danger">*</span></label>
                            <input type="date" name="payment_date" class="form-control" value="{{ now()->format('Y-m-d') }}" max="{{ now()->format('Y-m-d') }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">رقم إيصال التوريد / الحافظة</label>
                            <input type="text" name="receipt_number" class="form-control" placeholder="مثال: إيصال رقم 1234">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">قناة / وسيلة التوريد المعتمدة</label>
                            <select name="bank_name" class="form-select fw-bold">
                                <option value="البنك الأهلي المصري - حساب الصندوق" selected>إيداع / تحويل بنكي (البنك الأهلي المصري)</option>
                                <option value="استقطاع جهة العمل (شيك توريد)">استقطاع جهة العمل (شيك توريد المرتبات)</option>
                                <option value="شيك مصرفي مقبول الدفع">شيك مصرفي مقبول الدفع</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <x-payment-instructions 
                                :member="$member" 
                                :amount="$joiningFeeCalculation['total_fee'] ?? 0" 
                                purpose="رسوم الانضمام والاشتراك لأول مرة (المادتان 6 و 8 من اللائحة)" 
                                :showWorkplaceOption="true" 
                            />
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold">ملاحظات وبيان التوريد</label>
                            <textarea name="notes" class="form-control" rows="2" placeholder="ملاحظات محاسبية إضافية...">سداد رسوم الانضمام لأول مرة للعضو طبقاً لقرار 548 لسنة 1994 بحساب البنك الأهلي المصري</textarea>
                        </div>
                        <div class="col-12">
                            <div class="form-check form-switch bg-white p-2 rounded border border-success-subtle shadow-xs">
                                <input class="form-check-input ms-2" type="checkbox" name="sync_join_date" id="sync_join_date" value="1" checked>
                                <label class="form-check-label fw-bold text-success small" for="sync_join_date">
                                    <i class="fas fa-calendar-check me-1"></i> تعديل تاريخ الانضمام بالصندوق ليطابق تاريخ السداد الفعلي (الموصى به لائحياً)
                                </label>
                                <div class="text-muted x-small mt-1 pe-4">
                                    تاريخ الاشتراك المسجل حالياً: <span class="fw-bold font-monospace">{{ $member->join_date ? \Carbon\Carbon::parse($member->join_date)->format('Y-m-d') : '---' }}</span>. بتفعيل هذا الخيار، سيتم تحديث تاريخ الاشتراك وسريان الأجر الافتتاحي تلقائياً ليطابق تاريخ إيصال السداد الفعلي.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary px-3" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-success fw-bold px-4">
                        <i class="fas fa-check-circle me-1"></i> تأكيد السداد وإصدار سند القبض والقيد
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
