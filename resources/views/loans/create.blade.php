@extends('layouts.app')

@section('content')
<div class="container-fluid px-4 mt-3" dir="rtl">
    
    <div class="mb-4 border-bottom pb-3 d-flex justify-content-between align-items-center">
        <div>
            <h3 class="fw-bold text-dark"><i class="fas fa-hand-holding-usd text-primary me-2"></i>تقديم طلب قرض / سلفة جديد</h3>
            <small class="text-muted">الرجاء تحديد العضو لاستعراض البيانات المالية الكاملة والحد الأقصى وجدول مقارنة مدد التقسيط</small>
        </div>
        <a href="{{ route('loans.index') }}" class="btn btn-secondary btn-sm fw-bold">
            ← العودة لسجل القروض
        </a>
    </div>

    <!-- مربع اختيار العضو الذكي (التعميم) -->
    <div class="card shadow-sm mb-4 border-0 bg-white">
        <div class="card-body">
            <label class="form-label fw-bold text-dark">ابحث عن العضو المقترض <span class="text-danger">*</span></label>
            <select id="memberSelection" class="form-select select2-ajax-members" style="width: 100%;">
                @if(isset($member) && $member)
                    <option value="{{ $member->id }}" selected>
                        {{ $member->name }} @if($member->code || $member->membership_number)- كود: {{ $member->membership_number ?? $member->code }}@endif @if($member->national_id)[رقم قومي: {{ $member->national_id }}]@endif
                    </option>
                @else
                    <option value="">-- ابحث بالرقم القومي، الاسم، أو الكود --</option>
                @endif
            </select>
            <small class="text-muted mt-2 d-block">
                <i class="fas fa-info-circle text-primary"></i> بمجرد اختيار العضو، سيتم تحميل استحقاقه المالي، بياناته الوظيفية، والحد الأقصى المسموح تلقائياً.
            </small>
        </div>
    </div>

    @if(isset($member) && $member)
    <div class="row g-4">
        <!-- العمود الأيمن: بطاقة بيانات العضو الشاملة والاستحقاق المالي -->
        <div class="col-lg-4">
            <!-- 1. بطاقة الملف الوظيفي والشخصي -->
            <div class="card shadow-sm border-0 border-top border-primary border-4 mb-3 bg-white">
                <div class="card-header bg-light text-dark fw-bold border-bottom-0 d-flex justify-content-between align-items-center">
                    <span><i class="fas fa-id-card text-primary me-1"></i> بيانات العضو المقترض</span>
                    <span class="badge bg-primary font-monospace">{{ $member->membership_number ?? $member->code ?? '#' . $member->id }}</span>
                </div>
                <div class="card-body py-3">
                    <h5 class="fw-bold text-dark mb-1">{{ $member->name }}</h5>
                    <div class="text-muted small mb-3">
                        <i class="fas fa-fingerprint me-1"></i> الرقم القومي: <strong class="font-monospace text-dark">{{ $member->national_id }}</strong>
                    </div>

                    <div class="list-group list-group-flush small">
                        <div class="list-group-item px-0 py-2 d-flex justify-content-between align-items-center">
                            <span class="text-muted fw-bold">جهة العمل / الإدارة:</span>
                            <span class="fw-bold text-dark text-end">{{ $member->departmentRef?->name ?? $member->department ?? 'غير محدد' }}</span>
                        </div>
                        <div class="list-group-item px-0 py-2 d-flex justify-content-between align-items-center">
                            <span class="text-muted fw-bold">المسمى الوظيفي:</span>
                            <span class="fw-bold text-dark">{{ $member->job_title ?: ($member->jobTitleRef?->name ?? '---') }}</span>
                        </div>
                        <div class="list-group-item px-0 py-2 d-flex justify-content-between align-items-center">
                            <span class="text-muted fw-bold">تاريخ التعيين:</span>
                            <span class="font-monospace fw-bold text-dark">{{ $member->hiring_date ? \Carbon\Carbon::parse($member->hiring_date)->format('Y/m/d') : '---' }}</span>
                        </div>
                        <div class="list-group-item px-0 py-2 d-flex justify-content-between align-items-center">
                            <span class="text-muted fw-bold">تاريخ الاشتراك بالصندوق:</span>
                            <span class="font-monospace fw-bold text-dark">{{ $member->join_date ? \Carbon\Carbon::parse($member->join_date)->format('Y/m/d') : '---' }}</span>
                        </div>
                        <div class="list-group-item px-0 py-2 d-flex justify-content-between align-items-center">
                            <span class="text-muted fw-bold">الأجر الوظيفي / الأساسي:</span>
                            <span class="font-monospace fw-bold text-dark">{{ number_format((float) $member->basic_salary, 2) }} ج.م</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 2. بطاقة الاستحقاق المالي والحدود اللائحية -->
            <div class="card shadow-sm border-0 border-start border-success border-4 mb-3 bg-white">
                <div class="card-header bg-light text-dark fw-bold border-bottom-0">
                    <i class="fas fa-calculator text-success me-1"></i> الاستحقاق المالي للقرض
                </div>
                <div class="card-body">
                    <small class="text-muted d-block fw-bold mb-1">إجمالي الاشتراكات المسددة فعلياً</small>
                    <h5 class="fw-bold text-success font-monospace mb-3">{{ number_format($totalPaidSubscriptions ?? 0, 2) }} ج.م</h5>

                    <small class="text-muted d-block fw-bold mb-1">الحد الأقصى المسموح للاقتراض (75%)</small>
                    <h4 class="fw-bold text-primary font-monospace mb-3">{{ number_format($allowedLoanAmount ?? 0, 2) }} ج.م</h4>

                    <div class="p-2 bg-light rounded small border mb-2">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted fw-bold">نسبة الفائدة التكافلية:</span>
                            <strong class="text-dark">{{ $interestRate ?? 12.5 }}% سنوياً</strong>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted fw-bold">أقصى مدة للتقسيط:</span>
                            <strong class="text-dark">{{ $maxDuration ?? 36 }} شهراً (3 سنوات)</strong>
                        </div>
                    </div>
                    
                    <button type="button" class="btn btn-sm btn-outline-primary w-100 fw-bold mt-1" onclick="fillMaxAllowed()">
                        <i class="fas fa-bolt me-1"></i> استخدام الحد الأقصى ({{ number_format($allowedLoanAmount ?? 0, 2) }} ج.م)
                    </button>
                </div>
            </div>
        </div>

        <!-- العمود الأيسر: نموذج الطلب + جدول مقارنة المدد والطباعة -->
        <div class="col-lg-8">
            
            <!-- نموذج تقديم الطلب -->
            <div class="card shadow-sm border-0 bg-white mb-4">
                <div class="card-header bg-dark text-white fw-bold d-flex justify-content-between align-items-center">
                    <span><i class="fas fa-edit me-1"></i> تفاصيل طلب القرض</span>
                    <span class="small text-light opacity-75">المادة 12 من اللائحة التنفيذية (قرار 548 لسنة 1994)</span>
                </div>
                <div class="card-body p-4">
                    
                    <!-- عرض أخطاء السيرفر إن وجدت -->
                    @if ($errors->any())
                        <div class="alert alert-danger py-2 fw-bold">
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form action="{{ route('loans.store') }}" method="POST" id="loanForm">
                        @csrf
                        
                        <!-- الحقول المخفية الهامة لدورة العمل -->
                        <input type="hidden" name="member_id" value="{{ $member->id }}">
                        <input type="hidden" name="total_paid_subscriptions" value="{{ $totalPaidSubscriptions ?? 0 }}">
                        <input type="hidden" id="max_allowed_hidden" name="allowed_loan_amount" value="{{ $allowedLoanAmount ?? 0 }}">
                        <input type="hidden" name="interest_rate" value="{{ $interestRate ?? 12.5 }}">

                        @if(isset($activeLoan) && $activeLoan)
                        <!-- بطاقة إعادة التمويل والمقاصة اللحظية للسداد المعجل -->
                        <div class="card border-warning mb-4 shadow-sm">
                            <div class="card-header bg-warning bg-opacity-25 text-dark fw-bold d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <span><i class="fas fa-sync-alt text-warning me-1"></i> إعادة تمويل وسداد معجل بمقاصة (قرض نشط قائم #{{ $activeLoan->id }})</span>
                                <div class="d-flex align-items-center gap-2">
                                    <a href="{{ route('loans.installments_report', $activeLoan->id) }}" class="btn btn-sm btn-outline-dark fw-bold shadow-sm" target="_blank" title="استعراض جدول الأقساط المسددة والمتبقية">
                                        <i class="fas fa-receipt me-1 text-primary"></i> بيانات السداد الفعلية للقرض القائم (#{{ $activeLoan->id }})
                                    </a>
                                    <span class="badge bg-warning text-dark fs-6">سداد معجل لحظي</span>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="form-check form-switch mb-3">
                                    <input class="form-check-input" type="checkbox" role="switch" id="is_refinance" name="is_refinance" value="1" checked onchange="toggleRefinanceMode(this.checked)">
                                    <label class="form-check-label fw-bold text-dark" for="is_refinance">
                                        تفعيل إعادة التمويل والمقاصة اللحظية (خصم تسوية القرض القائم تلقائياً وصرف صافي التمويل للعضو)
                                    </label>
                                </div>
                                <input type="hidden" name="settled_loan_id" value="{{ $activeLoan->id }}">

                                <!-- اختيار طريقة التسوية: بفائدة أو بدون فائدة (الافتراضي بدون فائدة) -->
                                <div class="p-3 bg-white rounded border mb-3">
                                    <label class="form-label fw-bold text-dark d-block mb-2">
                                        <i class="fas fa-sliders-h text-primary me-1"></i> طريقة تسوية القرض القائم:
                                    </label>
                                    <div class="row g-2">
                                        <div class="col-md-6">
                                            <div class="form-check p-2 border rounded h-100 bg-light" id="box_without_interest">
                                                <input class="form-check-input ms-2" type="radio" name="settlement_mode" id="settle_without_interest" value="without_interest" checked onchange="updateSettlementMode('without_interest')">
                                                <label class="form-check-label fw-bold text-success cursor-pointer" for="settle_without_interest">
                                                    <i class="fas fa-check-circle me-1"></i> سداد بدون فائدة (إسقاط الفوائد المتبقية) [الوضع الافتراضي]
                                                </label>
                                                <small class="text-muted d-block mt-1">يُخصم فقط أصل الدين المتبقي ({{ number_format($unpaidPrincipal ?? 0, 2) }} ج.م) مع إعفاء المشترك من فوائد الأقساط المستقبلية.</small>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-check p-2 border rounded h-100 bg-light" id="box_with_interest">
                                                <input class="form-check-input ms-2" type="radio" name="settlement_mode" id="settle_with_interest" value="with_interest" onchange="updateSettlementMode('with_interest')">
                                                <label class="form-check-label fw-bold text-dark cursor-pointer" for="settle_with_interest">
                                                    <i class="fas fa-coins me-1 text-warning"></i> سداد متضمناً الفائدة (كامل رصيد الأقساط المتبقية)
                                                </label>
                                                <small class="text-muted d-block mt-1">يُخصم كامل رصيد الأقساط متضمناً الفائدة التكافلية ({{ number_format(($unpaidPrincipal ?? 0) + ($waivedInterest ?? 0) + ($delayPenalty ?? 0), 2) }} ج.م).</small>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="row g-3 bg-light p-3 rounded border" id="refinance_details_panel">
                                    <div class="col-md-3">
                                        <span class="text-muted d-block small fw-bold">أصل الدين المتبقي:</span>
                                        <span class="fw-bold text-dark font-monospace fs-6">{{ number_format($unpaidPrincipal ?? 0, 2) }} ج.م</span>
                                    </div>
                                    <div class="col-md-3">
                                        <span class="text-muted d-block small fw-bold" id="interest_status_label">الفوائد المعفاة (مسقطة):</span>
                                        <span class="fw-bold text-success font-monospace fs-6" id="interest_status_display">{{ number_format($waivedInterest ?? 0, 2) }} ج.م</span>
                                    </div>
                                    @if(($delayPenalty ?? 0) > 0)
                                    <div class="col-md-3">
                                        <span class="text-muted d-block small fw-bold">غرامات التأخير:</span>
                                        <span class="fw-bold text-danger font-monospace fs-6">{{ number_format($delayPenalty, 2) }} ج.م</span>
                                    </div>
                                    @endif
                                    <div class="col-md-3">
                                        <span class="text-muted d-block small fw-bold">إجمالي التسوية الواجب خصمه:</span>
                                        <span class="fw-bold text-primary font-monospace fs-6" id="settlement_payoff_display">{{ number_format($settlementPayoff ?? 0, 2) }} ج.م</span>
                                        <input type="hidden" id="settlement_payoff_val" value="{{ $settlementPayoff ?? 0 }}">
                                    </div>
                                </div>

                                <div class="alert alert-info mt-3 mb-0 py-2 d-flex justify-content-between align-items-center" id="net_check_calculation_box">
                                    <div>
                                        <i class="fas fa-money-check-alt text-info me-1"></i>
                                        <strong>صافي الشيك المنصرف المتوقع للعضو:</strong>
                                        <span class="text-muted small ms-1">(مبلغ القرض المطلوب - إجمالي خصم التسوية)</span>
                                    </div>
                                    <div class="fs-5 fw-bold text-primary font-monospace" id="net_check_amount_display">
                                        0.00 ج.م
                                    </div>
                                </div>
                                <div id="net_check_warning" class="text-danger small fw-bold mt-1" style="display: none;">
                                    <i class="fas fa-exclamation-circle me-1"></i> تنبيه: يجب أن يكون المبلغ المطلوب أكبر من إجمالي مبلغ التسوية (<span id="warning_payoff_amount">{{ number_format($settlementPayoff ?? 0, 2) }}</span> ج.م) لصرف صافي تمويل للعضو.
                                </div>
                            </div>
                        </div>
                        @else
                        <input type="hidden" id="settlement_payoff_val" value="0">
                        @endif

                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label for="requested_loan_amount" class="form-label fw-bold text-dark">المبلغ المطلوب صرفه <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="number" step="0.01" class="form-control font-monospace fs-5 fw-bold" id="requested_loan_amount" name="requested_loan_amount" value="{{ old('requested_loan_amount', $allowedLoanAmount ?? 0) }}" required placeholder="أقصى مبلغ: {{ $allowedLoanAmount ?? 0 }}">
                                    <span class="input-group-text bg-light fw-bold">ج.م</span>
                                </div>
                                <small class="text-muted d-block mt-1">تتغير حسابات جدول المقارنة والطباعة فوراً بتغيير هذا المبلغ.</small>
                            </div>
                            <div class="col-md-6">
                                <label for="duration_months" class="form-label fw-bold text-dark">مدة التقسيط المختارة <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="number" class="form-control font-monospace fs-5 fw-bold" id="duration_months" name="duration_months" value="{{ old('duration_months', 36) }}" max="{{ $maxDuration ?? 36 }}" min="1" required placeholder="مثال: 36">
                                    <span class="input-group-text bg-light fw-bold">أشهر</span>
                                </div>
                                <small class="text-muted d-block mt-1">يمكنك إدخال المدة أو النقر على «اختيار هذه المدة» من جدول المقارنة أدناه.</small>
                            </div>
                        </div>

                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label for="loan_date" class="form-label fw-bold text-dark">تاريخ تقديم الطلب <span class="text-danger">*</span></label>
                                <input type="date" class="form-control custom-date" id="loan_date" name="loan_date" value="{{ date('Y-m-d') }}" required>
                            </div>
                            <div class="col-md-6">
                                <!-- استخدام البحث الذكي لاختيار العضو الضامن -->
                                <label for="guarantor_id" class="form-label fw-bold text-dark">العضو الضامن (اختياري)</label>
                                <select name="guarantor_id" id="guarantor_id" class="form-select select2-ajax-members" style="width: 100%;">
                                    <option value="">-- ابحث عن الضامن (رقم قومي، اسم، كود) --</option>
                                </select>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mt-3 pt-3 border-top">
                            <span class="text-muted small">
                                <i class="fas fa-shield-alt text-success me-1"></i> يخضع طلب القرض لمعاملة ذرية آمنة (Atomic Transaction) وتدقيق مالي جنائي.
                            </span>
                            <button type="submit" class="btn btn-primary fw-bold px-4 py-2">
                                <i class="fas fa-save me-1"></i> حساب الأقساط وحفظ طلب القرض
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- جدول عروض وبدائل مدد التقسيط والمقارنة الحية والطباعة -->
            <div class="card shadow-sm border-0 bg-white">
                <div class="card-header bg-light text-dark py-3 d-flex flex-wrap justify-content-between align-items-center border-bottom">
                    <div>
                        <h5 class="fw-bold mb-0 text-dark">
                            <i class="fas fa-balance-scale text-primary me-2"></i>عروض ومقارنة مدد التقسيط (من 12 إلى 36 شهراً)
                        </h5>
                        <small class="text-muted">مقارنة فورية حية للأقساط والفوائد التكافلية بنسبة {{ $interestRate ?? 12.5 }}% سنوياً تسهيلاً على العضو لاختيار الأنسب له</small>
                    </div>
                    <div>
                        <a id="print_quotation_link" href="{{ route('loans.quotation.print', ['memberId' => $member->id]) }}?amount={{ $allowedLoanAmount ?? 0 }}" target="_blank" class="btn btn-outline-dark fw-bold btn-sm shadow-sm">
                            <i class="fas fa-print me-1"></i> طباعة بيان مقارنة مدد القرض للعضو
                        </a>
                    </div>
                </div>
                <div class="card-body p-0">
                    <!-- شريط التحكم وتصفية مدد التقسيط -->
                    <div class="p-3 bg-light border-bottom">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <div class="d-flex align-items-center flex-wrap gap-2">
                                <span class="fw-bold small text-dark"><i class="fas fa-filter text-primary me-1"></i> تصفية واختيار مدد التقسيط:</span>
                                <button type="button" class="btn btn-sm btn-primary duration-filter-btn" id="filter_all" onclick="filterTiers('all')">
                                    <i class="fas fa-list me-1"></i> كافة المدد
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-secondary duration-filter-btn" id="filter_12" onclick="filterTiers(12)">12 شهراً</button>
                                <button type="button" class="btn btn-sm btn-outline-secondary duration-filter-btn" id="filter_18" onclick="filterTiers(18)">18 شهراً</button>
                                <button type="button" class="btn btn-sm btn-outline-secondary duration-filter-btn" id="filter_24" onclick="filterTiers(24)">24 شهراً</button>
                                <button type="button" class="btn btn-sm btn-outline-secondary duration-filter-btn" id="filter_30" onclick="filterTiers(30)">30 شهراً</button>
                                <button type="button" class="btn btn-sm btn-outline-secondary duration-filter-btn" id="filter_36" onclick="filterTiers(36)">36 شهراً</button>
                            </div>
                            <div class="d-flex align-items-center gap-1">
                                <input type="number" id="custom_duration_input" class="form-control form-control-sm text-center font-monospace" style="width: 85px;" min="1" max="60" placeholder="مدة أخرى">
                                <button type="button" class="btn btn-sm btn-outline-primary fw-bold" onclick="addCustomTier()">
                                    <i class="fas fa-plus me-1"></i> إضافة مدة
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover table-bordered align-middle text-center mb-0" id="tiers_comparison_table">
                            <thead class="table-dark small">
                                <tr>
                                    <th style="width: 14%;">مدة التقسيط</th>
                                    <th style="width: 15%;">أصل القرض</th>
                                    <th style="width: 15%;">الفائدة التكافلية ({{ $interestRate ?? 12.5 }}%)</th>
                                    <th style="width: 16%;">إجمالي المستحق</th>
                                    <th style="width: 15%;">القسط الشهري</th>
                                    @if(isset($activeLoan) && $activeLoan)
                                    <th style="width: 13%;">صافي الشيك</th>
                                    @endif
                                    <th style="width: 12%;">الإجراء</th>
                                </tr>
                            </thead>
                            <tbody class="font-monospace">
                                @php
                                    $tiersList = [12, 18, 24, 30, 36];
                                @endphp
                                @foreach($tiersList as $tMonths)
                                <tr id="tier_row_{{ $tMonths }}">
                                    <td class="fw-bold font-sans">
                                        <span class="fs-6">{{ $tMonths }}</span> شهراً
                                        <div class="small text-muted font-sans">
                                            @if($tMonths == 12) (سنة واحدة)
                                            @elseif($tMonths == 18) (سنة ونصف)
                                            @elseif($tMonths == 24) (سنتان)
                                            @elseif($tMonths == 30) (سنتان ونصف)
                                            @elseif($tMonths == 36) (3 سنوات - الأقصى)
                                            @endif
                                        </div>
                                    </td>
                                    <td class="fw-bold text-dark" id="tier_principal_{{ $tMonths }}">0.00 ج.م</td>
                                    <td class="fw-bold text-danger" id="tier_interest_{{ $tMonths }}">0.00 ج.م</td>
                                    <td class="fw-bold text-dark" id="tier_total_{{ $tMonths }}">0.00 ج.م</td>
                                    <td class="fw-bold text-primary fs-6" id="tier_monthly_{{ $tMonths }}">0.00 ج.م</td>
                                    @if(isset($activeLoan) && $activeLoan)
                                    <td class="fw-bold text-success fs-6" id="tier_net_{{ $tMonths }}">0.00 ج.م</td>
                                    @endif
                                    <td class="font-sans">
                                        <button type="button" class="btn btn-outline-primary btn-sm fw-bold px-2 py-1" id="tier_btn_{{ $tMonths }}" onclick="selectDuration({{ $tMonths }})">
                                            <i class="fas fa-hand-pointer me-1"></i> اختيار
                                        </button>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="p-3 bg-light border-top text-muted small d-flex justify-content-between align-items-center">
                        <div>
                            <i class="fas fa-info-circle text-primary me-1"></i>
                            النقر على زر <strong>«اختيار»</strong> يقوم تلقائياً بوضع المدة في حقل مدة التقسيط بالنموذج.
                        </div>
                        <div>
                            <span class="badge bg-secondary">فائدة تكافلية بسيطة غير مركبة</span>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
    @else
    <!-- رسالة تظهر عند عدم اختيار مقترض بعد -->
    <div class="alert alert-warning shadow-sm border-0 py-4 fw-bold text-center">
        <i class="fas fa-exclamation-triangle fs-3 mb-2 d-block text-warning"></i>
        يرجى البحث واختيار العضو المقترض من القائمة أعلاه أولاً لبدء إجراءات القرض واستعراض الحد الأقصى المسموح له.
    </div>
    @endif
</div>

@push('scripts')
<script>
    document.addEventListener("DOMContentLoaded", function() {
        
        // 1. التقاط حدث اختيار العضو الذكي وتحديث الصفحة فوراً
        $('#memberSelection').on('select2:select', function (e) {
            var memberId = e.params.data.id;
            if (memberId) {
                window.location.href = "{{ url('loans/create') }}/" + memberId;
            }
        });

        const interestRate = {{ (float) ($interestRate ?? 12.5) }};
        const maxAllowedAmount = {{ (float) ($allowedLoanAmount ?? 0) }};
        const memberId = {{ isset($member) && $member ? (int) $member->id : 0 }};

        // 2. تحديث حساب صافي الشيك ديناميكياً لحالات إعادة التمويل والمقاصة
        function updateNetCheckDisplay() {
            const isRefinanceCheckbox = document.getElementById('is_refinance');
            const requestedInput = document.getElementById('requested_loan_amount');
            const payoffInput = document.getElementById('settlement_payoff_val');
            const netDisplay = document.getElementById('net_check_amount_display');
            const warningBox = document.getElementById('net_check_warning');

            if (!isRefinanceCheckbox || !isRefinanceCheckbox.checked || !payoffInput || !requestedInput || !netDisplay) {
                return;
            }

            const requested = parseFloat(requestedInput.value) || 0;
            const payoff = parseFloat(payoffInput.value) || 0;
            const net = requested - payoff;

            if (net > 0) {
                netDisplay.textContent = net.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' ج.م';
                netDisplay.classList.remove('text-danger');
                netDisplay.classList.add('text-primary');
                if (warningBox) warningBox.style.display = 'none';
            } else {
                netDisplay.textContent = net.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' ج.م';
                netDisplay.classList.remove('text-primary');
                netDisplay.classList.add('text-danger');
                if (warningBox && requested > 0) warningBox.style.display = 'block';
                else if (warningBox) warningBox.style.display = 'none';
            }
        }

        window.toggleRefinanceMode = function(isChecked) {
            const detailsPanel = document.getElementById('refinance_details_panel');
            const calcBox = document.getElementById('net_check_calculation_box');
            const warningBox = document.getElementById('net_check_warning');
            if (detailsPanel) detailsPanel.style.display = isChecked ? '' : 'none';
            if (calcBox) calcBox.style.display = isChecked ? '' : 'none';
            if (warningBox && !isChecked) warningBox.style.display = 'none';
            if (isChecked) updateNetCheckDisplay();
            recalculateTiers();
        };

        // 3. دالة الحساب الفوري لشرائح المقارنة (من 12 إلى 36 شهراً)
        function formatMoney(num) {
            return Number(num).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' ج.م';
        }

        let activeFilter = 'all';
        let customTiers = [];

        window.updateSettlementMode = function(mode) {
            const unpaidPrincipal = {{ (float) ($unpaidPrincipal ?? 0) }};
            const remainingInterest = {{ (float) ($waivedInterest ?? 0) }};
            const delayPenalty = {{ (float) ($delayPenalty ?? 0) }};

            let payoff = unpaidPrincipal + delayPenalty;
            const labelEl = document.getElementById('interest_status_label');
            const displayEl = document.getElementById('interest_status_display');
            const payoffValInput = document.getElementById('settlement_payoff_val');
            const payoffDisplay = document.getElementById('settlement_payoff_display');
            const warningPayoff = document.getElementById('warning_payoff_amount');

            if (mode === 'with_interest') {
                payoff += remainingInterest;
                if (labelEl) labelEl.textContent = 'الفوائد المحتسبة للتسوية:';
                if (displayEl) {
                    displayEl.textContent = remainingInterest.toLocaleString('en-US', {minimumFractionDigits: 2}) + ' ج.م';
                    displayEl.className = 'fw-bold text-danger font-monospace fs-6';
                }
            } else {
                if (labelEl) labelEl.textContent = 'الفوائد المعفاة (مسقطة):';
                if (displayEl) {
                    displayEl.textContent = remainingInterest.toLocaleString('en-US', {minimumFractionDigits: 2}) + ' ج.م';
                    displayEl.className = 'fw-bold text-success font-monospace fs-6';
                }
            }

            if (payoffValInput) payoffValInput.value = payoff.toFixed(2);
            if (payoffDisplay) payoffDisplay.textContent = payoff.toLocaleString('en-US', {minimumFractionDigits: 2}) + ' ج.م';
            if (warningPayoff) warningPayoff.textContent = payoff.toLocaleString('en-US', {minimumFractionDigits: 2});

            updateNetCheckDisplay();
            recalculateTiers();
            updatePrintLink();
        };

        window.filterTiers = function(duration) {
            activeFilter = duration;
            document.querySelectorAll('.duration-filter-btn').forEach(btn => {
                btn.className = 'btn btn-sm btn-outline-secondary duration-filter-btn';
            });
            const activeBtn = document.getElementById('filter_' + duration);
            if (activeBtn) activeBtn.className = 'btn btn-sm btn-primary duration-filter-btn';

            const allRows = document.querySelectorAll('#tiers_comparison_table tbody tr');
            allRows.forEach(row => {
                if (duration === 'all') {
                    row.style.display = '';
                } else {
                    if (row.id === 'tier_row_' + duration) {
                        row.style.display = '';
                    } else {
                        row.style.display = 'none';
                    }
                }
            });

            updatePrintLink();
        };

        window.addCustomTier = function() {
            const input = document.getElementById('custom_duration_input');
            const m = parseInt(input.value);
            if (!m || m <= 0 || m > 120) {
                alert('يرجى إدخال عدد أشهر صالح بين 1 و 120.');
                return;
            }
            if (document.getElementById('tier_row_' + m)) {
                filterTiers(m);
                input.value = '';
                return;
            }

            const tbody = document.querySelector('#tiers_comparison_table tbody');
            const newRow = document.createElement('tr');
            newRow.id = 'tier_row_' + m;
            newRow.className = 'font-monospace table-info';
            newRow.innerHTML = `
                <td class="fw-bold font-sans">
                    <span class="fs-6">${m}</span> شهراً
                    <div class="small text-muted font-sans">(مدة مخصصة)</div>
                </td>
                <td class="fw-bold text-dark" id="tier_principal_${m}">0.00 ج.م</td>
                <td class="fw-bold text-danger" id="tier_interest_${m}">0.00 ج.م</td>
                <td class="fw-bold text-dark" id="tier_total_${m}">0.00 ج.م</td>
                <td class="fw-bold text-primary fs-6" id="tier_monthly_${m}">0.00 ج.م</td>
                @if(isset($activeLoan) && $activeLoan)
                <td class="fw-bold text-success fs-6" id="tier_net_${m}">0.00 ج.م</td>
                @endif
                <td class="font-sans">
                    <button type="button" class="btn btn-outline-primary btn-sm fw-bold px-2 py-1" id="tier_btn_${m}" onclick="selectDuration(${m})">
                        <i class="fas fa-hand-pointer me-1"></i> اختيار
                    </button>
                </td>
            `;
            tbody.appendChild(newRow);
            if (!customTiers.includes(m)) customTiers.push(m);

            recalculateTiers();
            selectDuration(m);
            filterTiers(m);
            input.value = '';
        };

        function updatePrintLink() {
            const printLink = document.getElementById('print_quotation_link');
            const requestedInput = document.getElementById('requested_loan_amount');
            if (printLink && memberId) {
                const actualAmt = parseFloat(requestedInput?.value) || maxAllowedAmount;
                const settleMode = document.querySelector('input[name="settlement_mode"]:checked')?.value || 'without_interest';
                let url = "{{ url('loans/quotation/print') }}/" + memberId + "?amount=" + actualAmt + "&settlement_mode=" + settleMode;
                if (activeFilter !== 'all') {
                    url += "&durations=" + activeFilter;
                }
                printLink.href = url;
            }
        }

        window.recalculateTiers = function() {
            const requestedInput = document.getElementById('requested_loan_amount');
            if (!requestedInput) return;

            let amount = parseFloat(requestedInput.value);
            if (isNaN(amount) || amount <= 0) {
                amount = maxAllowedAmount > 0 ? maxAllowedAmount : 10000;
            }

            const isRefinanceCheckbox = document.getElementById('is_refinance');
            const payoffInput = document.getElementById('settlement_payoff_val');
            let payoff = 0;
            if (isRefinanceCheckbox && isRefinanceCheckbox.checked && payoffInput) {
                payoff = parseFloat(payoffInput.value) || 0;
            }

            const standardTiers = [12, 18, 24, 30, 36];
            const allTiersToCalc = Array.from(new Set([...standardTiers, ...customTiers]));

            allTiersToCalc.forEach(function(m) {
                const annualRate = interestRate / 100;
                const years = m / 12;
                const interest = amount * annualRate * years;
                const total = amount + interest;
                const monthly = total / m;
                const netCheck = Math.max(0, amount - payoff);

                const elPrincipal = document.getElementById('tier_principal_' + m);
                const elInterest = document.getElementById('tier_interest_' + m);
                const elTotal = document.getElementById('tier_total_' + m);
                const elMonthly = document.getElementById('tier_monthly_' + m);
                const elNet = document.getElementById('tier_net_' + m);

                if (elPrincipal) elPrincipal.textContent = formatMoney(amount);
                if (elInterest) elInterest.textContent = formatMoney(interest);
                if (elTotal) elTotal.textContent = formatMoney(total);
                if (elMonthly) elMonthly.textContent = formatMoney(monthly);
                if (elNet) elNet.textContent = formatMoney(netCheck);
            });

            updatePrintLink();
        };

        window.selectDuration = function(months) {
            const durationInput = document.getElementById('duration_months');
            if (durationInput) {
                durationInput.value = months;
            }

            // تمييز الصف المختار بصرياً
            const tiers = [12, 18, 24, 30, 36];
            tiers.forEach(function(tier) {
                const row = document.getElementById('tier_row_' + tier);
                const btn = document.getElementById('tier_btn_' + tier);
                if (row && btn) {
                    if (tier === months) {
                        row.classList.add('table-primary');
                        btn.className = 'btn btn-primary btn-sm fw-bold px-2 py-1';
                        btn.innerHTML = '<i class="fas fa-check-circle me-1"></i> تم اختيارها';
                    } else {
                        row.classList.remove('table-primary');
                        btn.className = 'btn btn-outline-primary btn-sm fw-bold px-2 py-1';
                        btn.innerHTML = '<i class="fas fa-hand-pointer me-1"></i> اختيار';
                    }
                }
            });
        };

        window.fillMaxAllowed = function() {
            const requestedInput = document.getElementById('requested_loan_amount');
            if (requestedInput) {
                requestedInput.value = maxAllowedAmount;
                updateNetCheckDisplay();
                recalculateTiers();
            }
        };

        const requestedAmountEl = document.getElementById('requested_loan_amount');
        if (requestedAmountEl) {
            requestedAmountEl.addEventListener('input', function() {
                updateNetCheckDisplay();
                recalculateTiers();
            });
        }

        // تشغيل الحساب المبدئي فور تحميل الصفحة
        updateNetCheckDisplay();
        recalculateTiers();

        // تمييز المدة الافتراضية
        const initialDuration = parseInt(document.getElementById('duration_months')?.value || 36);
        selectDuration(initialDuration);

        // 4. فحص الأمان عند إرسال النموذج
        const loanForm = document.getElementById('loanForm');
        if(loanForm) {
            loanForm.addEventListener('submit', function(e) {
                let requested = parseFloat(document.getElementById('requested_loan_amount').value);
                let maxAllowed = parseFloat(document.getElementById('max_allowed_hidden').value);
                let isRefinanceCheckbox = document.getElementById('is_refinance');
                let payoffInput = document.getElementById('settlement_payoff_val');

                if(requested > maxAllowed) {
                    e.preventDefault(); // منع الإرسال
                    alert('تنبيه: المبلغ المطلوب (' + requested.toLocaleString() + ' ج.م) أكبر من الحد الأقصى المسموح للعضو (' + maxAllowed.toLocaleString() + ' ج.م) بناءً على اشتراكاته المسددة!');
                    return;
                }

                if (isRefinanceCheckbox && isRefinanceCheckbox.checked && payoffInput) {
                    let payoff = parseFloat(payoffInput.value) || 0;
                    if (requested <= payoff) {
                        e.preventDefault();
                        alert('تنبيه هام: مبلغ القرض المطلوب (' + requested.toLocaleString() + ' ج.م) يجب أن يكون أكبر من إجمالي مبلغ تسوية القرض القائم (' + payoff.toLocaleString() + ' ج.م) ليتبقى صافي مبلغ يُصرف بشيك للعضو.');
                        return;
                    }
                }
            });
        }
    });
</script>
@endpush
@endsection
