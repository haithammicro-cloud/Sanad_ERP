        <div class="tab-pane fade {{ $activeTab === 'mappings' ? 'show active' : '' }}" id="mappings">
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-dark text-white py-3 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-bold"><i class="fas fa-network-wired me-2"></i> ربط وتوجيه العمليات المالية آلياً مع شجرة الحسابات (Chart of Accounts)</h5>
                    <button type="button" class="btn btn-sm btn-warning fw-bold rounded-pill px-3 shadow-xs btn-section-edit-toggle" onclick="toggleSettingsEditMode()">
                        <i class="fas fa-edit me-1"></i> <span>تعديل</span>
                    </button>
                </div>
                <div class="card-body p-4 bg-light">
                    <div class="alert alert-info border-info mb-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <i class="fas fa-info-circle me-1"></i> يتيح هذا القسم ربط كل حركة مالية بالنظام بحساب محدد في دليل الحسابات لإنشاء قيود اليومية آلياً وفق معايير القيد المزدوج ودون أي هاردكود برمجي.
                        </div>
                        <a href="{{ route('payment-methods.index') }}" class="btn btn-sm btn-primary fw-bold shadow-sm">
                            <i class="fas fa-credit-card me-1"></i> إدارة طرق الدفع وربطها بالحسابات
                        </a>
                    </div>

                    <form action="{{ route('settings.fund.mappings.update') }}" method="POST">
                        @csrf
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-danger">حساب مصروفات المزايا التأمينية (الاستحقاق)</label>
                                <select name="mappings[benefit_settlement_expense]" class="form-select">
                                    <option value="">-- افتراضي (5101 - مصروفات المزايا) --</option>
                                    @foreach($accounts as $acc)
                                        <option value="{{ $acc->id }}" {{ ($mappings['benefit_settlement_expense'] ?? '') == $acc->id ? 'selected' : '' }}>
                                            {{ $acc->code }} - {{ $acc->name }} ({{ $acc->type_name }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-bold text-primary">حساب سلف وقروض الأعضاء (أصول متداولة)</label>
                                <select name="mappings[member_loans_asset]" class="form-select">
                                    <option value="">-- افتراضي (1103 - سلف وقروض الأعضاء) --</option>
                                    @foreach($accounts as $acc)
                                        <option value="{{ $acc->id }}" {{ ($mappings['member_loans_asset'] ?? '') == $acc->id ? 'selected' : '' }}>
                                            {{ $acc->code }} - {{ $acc->name }} ({{ $acc->type_name }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-bold text-success">حساب البنك الرئيسي للصرف والتحصيل</label>
                                <select name="mappings[default_bank]" class="form-select">
                                    <option value="">-- افتراضي (1101 - البنك) --</option>
                                    @foreach($accounts as $acc)
                                        <option value="{{ $acc->id }}" {{ ($mappings['default_bank'] ?? '') == $acc->id ? 'selected' : '' }}>
                                            {{ $acc->code }} - {{ $acc->name }} ({{ $acc->type_name }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-bold text-success">حساب الخزينة / الصندوق النقدي</label>
                                <select name="mappings[default_cash]" class="form-select">
                                    <option value="">-- افتراضي (1102 - الخزينة) --</option>
                                    @foreach($accounts as $acc)
                                        <option value="{{ $acc->id }}" {{ ($mappings['default_cash'] ?? '') == $acc->id ? 'selected' : '' }}>
                                            {{ $acc->code }} - {{ $acc->name }} ({{ $acc->type_name }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-bold">حساب إيرادات اشتراكات الأعضاء</label>
                                <select name="mappings[subscriptions_revenue]" class="form-select">
                                    <option value="">-- افتراضي (4101 - إيرادات الاشتراكات) --</option>
                                    @foreach($accounts as $acc)
                                        <option value="{{ $acc->id }}" {{ ($mappings['subscriptions_revenue'] ?? '') == $acc->id ? 'selected' : '' }}>
                                            {{ $acc->code }} - {{ $acc->name }} ({{ $acc->type_name }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-bold">حساب إيرادات رسوم الانضمام والعضوية</label>
                                <select name="mappings[membership_fees_revenue]" class="form-select">
                                    <option value="">-- افتراضي (4102 - رسوم الانضمام) --</option>
                                    @foreach($accounts as $acc)
                                        <option value="{{ $acc->id }}" {{ ($mappings['membership_fees_revenue'] ?? '') == $acc->id ? 'selected' : '' }}>
                                            {{ $acc->code }} - {{ $acc->name }} ({{ $acc->type_name }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-bold">حساب الرسوم الإدارية للسلف</label>
                                <select name="mappings[loan_admin_fees_revenue]" class="form-select">
                                    <option value="">-- افتراضي (4104 - رسوم السلف) --</option>
                                    @foreach($accounts as $acc)
                                        <option value="{{ $acc->id }}" {{ ($mappings['loan_admin_fees_revenue'] ?? '') == $acc->id ? 'selected' : '' }}>
                                            {{ $acc->code }} - {{ $acc->name }} ({{ $acc->type_name }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-bold">حساب فوائد وغرامات التأخير</label>
                                <select name="mappings[delay_interest_revenue]" class="form-select">
                                    <option value="">-- افتراضي (4105 - فوائد وغرامات التأخير) --</option>
                                    @foreach($accounts as $acc)
                                        <option value="{{ $acc->id }}" {{ ($mappings['delay_interest_revenue'] ?? '') == $acc->id ? 'selected' : '' }}>
                                            {{ $acc->code }} - {{ $acc->name }} ({{ $acc->type_name }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-bold">حساب شيكات تحت التحصيل</label>
                                <select name="mappings[checks_under_collection]" class="form-select">
                                    <option value="">-- افتراضي (1104 - شيكات تحت التحصيل) --</option>
                                    @foreach($accounts as $acc)
                                        <option value="{{ $acc->id }}" {{ ($mappings['checks_under_collection'] ?? '') == $acc->id ? 'selected' : '' }}>
                                            {{ $acc->code }} - {{ $acc->name }} ({{ $acc->type_name }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-bold text-info">حساب إيرادات أخرى (كسور صرف المزايا التأمينية)</label>
                                <select name="mappings[other_revenues]" class="form-select">
                                    <option value="">-- افتراضي (4201 - إيرادات أخرى - كسور صرف المزايا) --</option>
                                    @foreach($accounts as $acc)
                                        <option value="{{ $acc->id }}" {{ ($mappings['other_revenues'] ?? '') == $acc->id ? 'selected' : '' }}>
                                            {{ $acc->code }} - {{ $acc->name }} ({{ $acc->type_name }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="mt-4 text-end settings-submit-container">
                            <div class="settings-locked-notice align-items-center justify-content-end gap-2 text-muted small py-2">
                                <i class="fas fa-lock text-secondary"></i>
                                <span>الخلايا في وضع العرض فقط. اضغط على <strong>زر التعديل</strong> بالأعلى أو برأس القسم لتنشيط الحقول وحفظ التعديلات.</span>
                            </div>
                            <button type="submit" class="btn btn-primary px-4 fw-bold shadow-sm">
                                <i class="fas fa-save me-1"></i> حفظ وتحديث الخريطة المحاسبية
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
