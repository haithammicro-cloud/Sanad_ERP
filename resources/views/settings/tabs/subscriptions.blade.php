        <!-- 3. قواعد ونسب الاشتراكات ورسوم الانضمام والإعارات -->
        <div class="tab-pane fade {{ $activeTab === 'subscriptions' ? 'show active' : '' }}" id="subscriptions">
            
            <!-- أ. القواعد العامة للاشتراكات وتاريخ البدء -->
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-dark text-white py-3 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-bold"><i class="fas fa-percent me-2"></i> القواعد العامة للاشتراكات الشهرية وتاريخ تأسيس الصندوق</h5>
                    <button type="button" class="btn btn-sm btn-warning fw-bold rounded-pill px-3 shadow-xs btn-section-edit-toggle" onclick="toggleSettingsEditMode()">
                        <i class="fas fa-edit me-1"></i> <span>تعديل</span>
                    </button>
                </div>
                <div class="card-body p-4 bg-light">
                    <form action="{{ route('settings.fund.rules.update') }}" method="POST" id="subscriptionsForm">
                        @csrf
                        <input type="hidden" name="redirect_tab" value="subscriptions">
                        <input type="hidden" name="effective_from" class="tab-sync-effective-from" value="{{ old('effective_from', isset($activeBylawVersion) && $activeBylawVersion?->effective_from ? \Carbon\Carbon::parse($activeBylawVersion->effective_from)->format('Y-m-d') : date('Y-m-d')) }}">
                        <input type="hidden" name="legal_reference" class="tab-sync-legal-reference" value="{{ old('legal_reference', $activeBylawVersion?->legal_reference ?? 'قرار تعديل واعتماد قواعد الاشتراكات') }}">
                        <input type="hidden" name="reason" class="tab-sync-reason" value="{{ old('reason', $activeBylawVersion?->reason ?? 'تحديث وتدقيق قواعد ونسب الاشتراكات') }}">
                        <div class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label fw-bold">نسبة الاشتراك من الأساسي (%) <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="number" step="0.01" name="rules[subscription_rate_basic]" class="form-control text-center fw-bold" value="{{ old('rules.subscription_rate_basic', $rules['subscription_rate_basic'] ?? '') }}" required placeholder="أدخل النسبة">
                                    <span class="input-group-text">%</span>
                                </div>
                                <small class="text-muted">النسبة الشهرية المحصلة من أساسي المرتب.</small>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label fw-bold">نسبة الاشتراك من المتغير (%)</label>
                                <div class="input-group">
                                    <input type="number" step="0.01" name="rules[subscription_rate_variable]" class="form-control text-center fw-bold" value="{{ old('rules.subscription_rate_variable', $rules['subscription_rate_variable'] ?? '') }}" placeholder="إن وجد">
                                    <span class="input-group-text">%</span>
                                </div>
                                <small class="text-muted">إن وجد اشتراك على الأجور المتغيرة.</small>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label fw-bold">تاريخ بدء وتأسيس الصندوق <span class="text-danger">*</span></label>
                                <input type="date" name="rules[fund_start_date]" class="form-control text-center" value="{{ old('rules.fund_start_date', $rules['fund_start_date'] ?? '') }}" required>
                                <small class="text-muted">تاريخ بداية مسيرة الاشتراكات ومصفوفة السنوات.</small>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label fw-bold">الحد الأقصى لسنوات الخدمة السابقة</label>
                                <div class="input-group">
                                    <input type="number" name="rules[past_service_max_years]" class="form-control text-center fw-bold" value="{{ old('rules.past_service_max_years', $rules['past_service_max_years'] ?? '') }}" placeholder="أقصى عدد سنوات">
                                    <span class="input-group-text">سنة</span>
                                </div>
                                <small class="text-muted">أقصى مدة خدمة سابقة تحسب للمؤسسين.</small>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label fw-bold">أقصى تاريخ رجعي للخدمة السابقة (1974)</label>
                                <input type="date" name="rules[past_service_cutoff_date]" class="form-control text-center" value="{{ old('rules.past_service_cutoff_date', $rules['past_service_cutoff_date'] ?? '1974-06-01') }}">
                                <small class="text-muted">مادة 8: بداية احتساب المدد السابقة (1974-06-01).</small>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label fw-bold">تاريخ انتهاء مهلة المؤسسين (Cut-off Date)</label>
                                <input type="date" name="rules[founder_cutoff_date]" class="form-control text-center" value="{{ old('rules.founder_cutoff_date', $rules['founder_cutoff_date'] ?? '1994-09-01') }}">
                                <small class="text-muted">مادة 10: مهلة الـ 3 أشهر لقيد الأعضاء كمؤسسين.</small>
                            </div>

                            <div class="col-md-6">
                                <div class="d-flex align-items-center justify-content-between p-2 px-3 rounded bg-white border border-2 sanad-switch-wrapper mt-4 {{ !empty($rules['has_founder_privilege']) ? 'is-checked' : '' }}" onclick="toggleSwitchViaWrapper(event, 'founderCheck')">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="form-check form-switch m-0 p-0 d-flex align-items-center">
                                            <input type="hidden" name="rules[has_founder_privilege]" value="0">
                                            <input class="form-check-input sanad-switch" type="checkbox" name="rules[has_founder_privilege]" id="founderCheck" value="1" {{ !empty($rules['has_founder_privilege']) ? 'checked' : '' }}>
                                        </div>
                                        <label class="form-check-label fw-bold text-primary mb-0" for="founderCheck" style="cursor: pointer;">
                                            تفعيل ميزة الأعضاء المؤسسين واحتساب مدد الخدمة السابقة
                                        </label>
                                    </div>
                                    <span class="badge {{ !empty($rules['has_founder_privilege']) ? 'bg-success text-white' : 'bg-secondary text-white' }} px-3 py-2 rounded-pill fw-bold switch-status-badge shadow-xs" data-for="founderCheck">
                                        <i class="fas {{ !empty($rules['has_founder_privilege']) ? 'fa-check-circle' : 'fa-times-circle' }} me-1"></i>
                                        <span class="status-label">{{ !empty($rules['has_founder_privilege']) ? 'مفعل حالياً' : 'معطل' }}</span>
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
                                        <h6 class="fw-bold mb-1 text-dark">سريان التعديل اللائحي لقواعد ونسب الاشتراكات</h6>
                                        <div class="small text-muted">
                                            سيتم حفظ واعتماد هذه النسب ضمن الإصدار اللائحي الموحد الساري اعتباراً من:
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
                                <i class="fas fa-save me-1"></i> حفظ وتسجيل إصدار لائحياً لقواعد الاشتراكات
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- ب. الشق الثابت لرسوم الانضمام والمرجعية الزمنية للأجر -->
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-primary text-white py-3 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-bold"><i class="fas fa-user-plus me-2"></i> الشق الثابت لرسوم الانضمام والأجر المرجعي المعتمد بالدراسة الاكتوارية</h5>
                    <button type="button" class="btn btn-sm btn-warning fw-bold rounded-pill px-3 shadow-xs btn-section-edit-toggle" onclick="toggleSettingsEditMode()">
                        <i class="fas fa-edit me-1"></i> <span>تعديل</span>
                    </button>
                </div>
                <div class="card-body bg-light">
                    <form action="{{ route('settings.update') }}" method="POST">
                        @csrf
                        <input type="hidden" name="has_membership_fee_settings" value="1">
                        <div class="row justify-content-center align-items-start g-3">
                            <div class="col-md-4">
                                <label class="form-label fw-bold text-dark">الرسم الثابت للانضمام (المادة 4)</label>
                                <div class="input-group">
                                    <input type="number" step="0.01" name="settings[new_member_fixed_fee_months]" class="form-control text-center fw-bold" value="{{ $settings['new_member_fixed_fee_months'] ?? '' }}" required placeholder="أدخل الرسم (مثال: 0.5)">
                                    <span class="input-group-text">شهر من الأجر</span>
                                </div>
                            </div>
                            <div class="col-md-5">
                                <label class="form-label fw-bold text-danger">الأجر المرجعي (المعتمد بالدراسة الاكتوارية)</label>
                                <select name="settings[base_salary_date]" class="form-select text-center fw-bold" required>
                                    <option value="">-- اختر الأجر المرجعي من الأرشيف --</option>
                                    @isset($salaryArchives)
                                        @foreach($salaryArchives as $archive)
                                            <option value="{{ $archive->salary_date }}" {{ ($settings['base_salary_date'] ?? '') == $archive->salary_date ? 'selected' : '' }}>
                                                {{ $archive->title }} (تاريخ الاعتماد: {{ $archive->salary_date }})
                                            </option>
                                        @endforeach
                                    @endisset
                                </select>
                                <small class="text-muted d-block mt-1"><i class="fas fa-info-circle"></i> يتم سحب هذه القائمة من سجل الأجور المعتمدة بالنظام.</small>
                            </div>
                            <div class="col-md-3 mt-4 settings-submit-container">
                                <div class="settings-locked-notice align-items-center justify-content-end gap-2 text-muted small py-1">
                                    <i class="fas fa-lock text-secondary"></i>
                                    <span>وضع العرض</span>
                                </div>
                                <button type="submit" class="btn btn-primary w-100 fw-bold"><i class="fas fa-save me-1"></i> حفظ ثوابت الانضمام</button>
                            </div>

                            <!-- خيار احتساب أثر كسور الشهور بنسبة وتناسب (الاستيفاء الخطي) -->
                            <div class="col-12 mt-3 pt-3 border-top">
                                <div class="card bg-white border p-3">
                                    <div class="form-check form-switch d-flex align-items-start gap-3">
                                        <input class="form-check-input ms-0 mt-1" style="width: 2.5em; height: 1.3em;" type="checkbox" role="switch" name="settings[membership_fee_interpolate_months]" id="membership_fee_interpolate_months" value="1" {{ filter_var($settings['membership_fee_interpolate_months'] ?? fund_rule('membership_fee_interpolate_months', true), FILTER_VALIDATE_BOOLEAN) ? 'checked' : '' }}>
                                        <div>
                                            <label class="form-check-label fw-bold text-dark fs-6 cursor-pointer" for="membership_fee_interpolate_months">
                                                <i class="fas fa-calculator text-primary me-1"></i> احتساب أثر كسور الشهور بنسبة وتناسب (الاستيفاء الخطي لرسوم الانضمام)
                                            </label>
                                            <div class="text-muted small mt-1">
                                                <span class="badge bg-success bg-opacity-10 text-success me-1">عند التفعيل:</span> يتم توزيع الفارق بين مضاعف سن العضو ومضاعف السن التالي بنسبة وتناسب مع عدد شهور الكسر (استيفاء خطي نسبي).<br>
                                                <span class="badge bg-secondary bg-opacity-10 text-secondary me-1">عند التعطيل:</span> يُحتسب مضاعف السن الأساسي بالسنوات الكاملة فقط دون احتساب أي أثر لشهور الكسر (يناسب الصناديق التي تعتمد شرائح السن السنوية المقفلة).
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- ج. جدول رسوم العضوية الإضافية (المضاعف حسب السن - المادة 4 د) -->
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-dark text-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <h5 class="mb-0 fw-bold"><i class="fas fa-table me-2"></i> رسوم العضوية الإضافية (المضاعف) حسب السن - المادة 4 (د)</h5>
                        <span class="badge bg-primary px-3 py-1 rounded-pill fw-bold">{{ count($membershipFees ?? []) }} شريحة سنوية</span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <button type="submit" form="batchMembershipFeesForm" class="btn btn-sm btn-success fw-bold rounded-pill px-3 shadow-xs">
                            <i class="fas fa-save me-1"></i> حفظ كافة الشرائح دفعة واحدة
                        </button>
                        <button type="button" class="btn btn-sm btn-warning fw-bold rounded-pill px-3 shadow-xs btn-section-edit-toggle" onclick="toggleSettingsEditMode()">
                            <i class="fas fa-edit me-1"></i> <span>تعديل</span>
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <!-- نموذج إضافة شريحة سن جديدة مفقودة -->
                    <form action="{{ route('settings.membershipFees.store') }}" method="POST" class="mb-4 p-3 bg-light rounded border">
                        @csrf
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <h6 class="fw-bold text-secondary mb-0 small"><i class="fas fa-plus-circle me-1"></i> إضافة شريحة سن جديدة إلى الجدول:</h6>
                        </div>
                        <div class="row align-items-end g-2">
                            <div class="col-md-3">
                                <label class="fw-bold small">سن الاشتراك</label>
                                <input type="number" name="age" class="form-control text-center" required placeholder="مثال: 30">
                            </div>
                            <div class="col-md-3">
                                <label class="fw-bold small">المدة المتبقية للتقاعد (سنوات)</label>
                                <input type="number" name="remaining_years" class="form-control text-center" required placeholder="مثال: 30">
                            </div>
                            <div class="col-md-3">
                                <label class="fw-bold small">رسوم العضوية كمضاعف (شهور)</label>
                                <input type="number" step="0.01" name="multiplier_months" class="form-control text-center" required placeholder="مثال: 1.50">
                            </div>
                            <div class="col-md-3">
                                <button type="submit" class="btn btn-primary w-100 fw-bold">
                                    <i class="fas fa-plus me-1"></i> إضافة الشريحة للجدول
                                </button>
                            </div>
                        </div>
                    </form>

                    <!-- شريط أدوات الحفظ الشامل والبحث السريع -->
                    <form action="{{ route('settings.membershipFees.batchUpdate') }}" method="POST" id="batchMembershipFeesForm">
                        @csrf
                        @method('PUT')

                        <div class="p-3 bg-light rounded border mb-3 d-flex justify-content-between align-items-center flex-wrap gap-3">
                            <div class="d-flex align-items-center gap-2 flex-grow-1">
                                <span class="fw-bold small text-dark"><i class="fas fa-calendar-alt text-primary me-1"></i> تاريخ سريان التعديلات للدفعة (اختياري):</span>
                                <input type="date" name="effective_from" class="form-control form-control-sm text-center" style="max-width: 170px;" value="{{ old('effective_from', date('Y-m-d')) }}">
                                <small class="text-muted d-none d-md-inline">(إذا تم تحديده، سيتم توثيقه كتاريخ سريان لجميع الشرائح المعدلة)</small>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <div class="input-group input-group-sm" style="width: 200px;">
                                    <span class="input-group-text bg-white"><i class="fas fa-search text-muted"></i></span>
                                    <input type="text" class="form-control" placeholder="بحث بالسن..." onkeyup="filterMembershipFeesTable(this.value)">
                                </div>
                                <button type="submit" class="btn btn-sm btn-success fw-bold px-3 shadow-xs">
                                    <i class="fas fa-save me-1"></i> حفظ كافة التعديلات
                                </button>
                            </div>
                        </div>

                        <div class="table-responsive border rounded" style="max-height: 480px; overflow-y: auto;">
                            <table class="table table-bordered table-hover text-center align-middle mb-0">
                                <thead class="table-dark" style="position: sticky; top: 0; z-index: 5;">
                                    <tr>
                                        <th style="width: 15%;">سن الاشتراك</th>
                                        <th style="width: 25%;">المدة المتبقية للتقاعد (سنوات)</th>
                                        <th style="width: 30%;">رسوم العضوية كمضاعف (شهور من الراتب)</th>
                                        <th style="width: 18%;">تاريخ السريان المسجل</th>
                                        <th style="width: 12%;">إجراء</th>
                                    </tr>
                                </thead>
                                <tbody id="membershipFeesTableBody">
                                    @isset($membershipFees)
                                        @foreach($membershipFees as $fee)
                                        <tr>
                                            <input type="hidden" name="fees[{{ $fee->id }}][id]" value="{{ $fee->id }}">
                                            <td>
                                                <input type="number" name="fees[{{ $fee->id }}][age]" class="form-control text-center fw-bold bg-white" value="{{ $fee->age }}" required>
                                            </td>
                                            <td>
                                                <input type="number" name="fees[{{ $fee->id }}][remaining_years]" class="form-control text-center bg-white" value="{{ $fee->remaining_years }}" required>
                                            </td>
                                            <td>
                                                <div class="input-group">
                                                    <input type="number" step="0.01" name="fees[{{ $fee->id }}][multiplier_months]" class="form-control text-center fw-bold text-primary font-monospace fs-6 bg-white" value="{{ number_format($fee->multiplier_months, 2, '.', '') }}" required>
                                                    <span class="input-group-text text-muted small">شهر</span>
                                                </div>
                                            </td>
                                            <td class="small text-muted font-monospace">
                                                {{ $fee->effective_from ? \Carbon\Carbon::parse($fee->effective_from)->format('Y-m-d') : 'سارٍ منذ التأسيس' }}
                                            </td>
                                            <td>
                                                <button type="button" class="btn btn-sm btn-outline-danger" onclick="deleteFeeRecord({{ $fee->id }}, {{ $fee->age }})" title="حذف شريحة سن {{ $fee->age }}">
                                                    <i class="fas fa-trash-alt"></i>
                                                </button>
                                            </td>
                                        </tr>
                                        @endforeach
                                    @endisset
                                </tbody>
                            </table>
                        </div>

                        <!-- شريط التثبيت السفلي للحفظ الجماعي -->
                        <div class="p-3 bg-light rounded border mt-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <small class="text-muted">
                                <i class="fas fa-info-circle text-info me-1"></i>
                                يمكنك تعديل أي عدد من الشرائح في الجدول أعلاه ثم الضغط على زر الحفظ لتحديثها بالكامل دفعة واحدة مع توثيق سجل التدقيق الجنائي.
                            </small>
                            <button type="submit" class="btn btn-success fw-bold px-4 shadow-sm">
                                <i class="fas fa-save me-1"></i> حفظ كافة التعديلات دفعة واحدة ({{ count($membershipFees ?? []) }} شريحة)
                            </button>
                        </div>
                    </form>

                    <!-- نموذج حذف شريحة مفردة مخفي -->
                    <form id="singleDeleteFeeForm" method="POST" class="d-none">
                        @csrf
                        @method('DELETE')
                    </form>
                </div>
            </div>

            <script>
            function deleteFeeRecord(id, age) {
                if (confirm('هل أنت متأكد من رغبتك في حذف شريحة سن (' + age + ' سنة) نهائياً من جدول رسوم العضوية؟')) {
                    const form = document.getElementById('singleDeleteFeeForm');
                    form.action = "{{ url('settings/membership-fees') }}/" + id;
                    form.submit();
                }
            }

            function filterMembershipFeesTable(val) {
                const query = val.trim().toLowerCase();
                const rows = document.querySelectorAll('#membershipFeesTableBody tr');
                rows.forEach(tr => {
                    const text = tr.innerText.toLowerCase();
                    tr.style.display = (!query || text.includes(query)) ? '' : 'none';
                });
            }
            </script>

            <!-- د. شرائح اشتراكات الأعضاء الفعلية حسب السن (المادتين 5 و 10 - جدول contribution_rates) -->
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-dark text-white py-3 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-bold"><i class="fas fa-users-cog me-2"></i> شرائح اشتراكات الأعضاء الفعلية حسب السن (المادتين 5 و 10 - جدول الحسابات الحي)</h5>
                    <button type="button" class="btn btn-sm btn-warning fw-bold rounded-pill px-3 shadow-xs btn-section-edit-toggle" onclick="toggleSettingsEditMode()">
                        <i class="fas fa-edit me-1"></i> <span>تعديل</span>
                    </button>
                </div>
                <div class="card-body">
                    <div class="alert alert-info border-0 shadow-xs rounded-3 p-3 mb-3">
                        <i class="fas fa-info-circle me-1"></i>
                        <strong>توجيه لائحى موحد (SG-03):</strong> هذا الجدول (<code>contribution_rates</code>) هو المصدر الحصري والفعلي لحساب نسب استقطاع اشتراكات الأعضاء العاملين والمعارين في كافة مصفوفات وسجلات النظام.
                    </div>

                    <form action="{{ route('settings.contributionRates.store') }}" method="POST" class="mb-4">
                        @csrf
                        <div class="row align-items-end g-2">
                            <div class="col-md-3"><label class="fw-bold small">الفئة العمرية</label><input type="text" name="age_category" class="form-control" required placeholder="مثال: من 20 إلى 39 سنة"></div>
                            <div class="col-md-2"><label class="fw-bold small">من سن</label><input type="number" name="age_from" class="form-control text-center" required placeholder="20"></div>
                            <div class="col-md-2"><label class="fw-bold small">إلى سن</label><input type="number" name="age_to" class="form-control text-center" placeholder="39"></div>
                            <div class="col-md-2"><label class="fw-bold small">نسبة العضو (%)</label><input type="number" step="0.01" name="member_rate" class="form-control text-center" required placeholder="5.00"></div>
                            <div class="col-md-2"><label class="fw-bold small">النسبة الكاملة (%)</label><input type="number" step="0.01" name="full_rate" class="form-control text-center" required placeholder="13.00"></div>
                            <div class="col-md-1"><button type="submit" class="btn btn-success w-100 fw-bold"><i class="fas fa-plus"></i></button></div>
                        </div>
                    </form>

                    <div class="table-responsive">
                        <table class="table table-bordered table-hover text-center align-middle">
                            <thead class="table-dark">
                                <tr>
                                    <th>الفئة العمرية</th>
                                    <th>من سن</th>
                                    <th>إلى سن</th>
                                    <th>نسبة العضو العامل (%)</th>
                                    <th>نسبة المنتدب / المعار الكاملة (%)</th>
                                    <th>إجراءات</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($contributionRates as $crate)
                                <tr>
                                    <form action="{{ route('settings.contributionRates.update', $crate->id) }}" method="POST">
                                        @csrf @method('PUT')
                                        <td><input type="text" name="age_category" class="form-control text-center" value="{{ $crate->age_category }}" required></td>
                                        <td><input type="number" name="age_from" class="form-control text-center" value="{{ $crate->age_from }}" required></td>
                                        <td><input type="number" name="age_to" class="form-control text-center" value="{{ $crate->age_to }}"></td>
                                        <td><input type="number" step="0.01" name="member_rate" class="form-control text-center fw-bold text-primary" value="{{ $crate->member_rate }}" required></td>
                                        <td><input type="number" step="0.01" name="full_rate" class="form-control text-center fw-bold text-danger" value="{{ $crate->full_rate }}" required></td>
                                        <td>
                                            <button type="submit" class="btn btn-sm btn-primary">حفظ</button>
                                    </form>
                                            <form action="{{ route('settings.contributionRates.destroy', $crate->id) }}" method="POST" class="d-inline">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('تأكيد الحذف؟')">حذف</button>
                                            </form>
                                        </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- هـ. السجل المرجعي لقواعد الإعارات (secondment_rates) -->
            <div class="card shadow-sm border-0">
                <div class="card-header bg-secondary text-white py-3 d-flex justify-content-between align-items-center">
                    <h6 class="mb-0 fw-bold"><i class="fas fa-archive me-2"></i> السجل المرجعي الإضافي لقواعد الإعارات (secondment_rates)</h6>
                    <span class="badge bg-light text-dark">مرجع استرشادي إضافي</span>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm text-center align-middle">
                            <thead class="table-light"><tr><th>الفئة العمرية</th><th>حصة العضو (%)</th><th>المعدل الكامل للإعارة (%)</th></tr></thead>
                            <tbody>
                                @foreach($secondmentRates as $rate)
                                <tr>
                                    <td>{{ $rate->age_category }}</td>
                                    <td>{{ $rate->member_share }}%</td>
                                    <td>{{ $rate->total_rate }}%</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
