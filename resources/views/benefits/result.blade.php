@extends('layouts.app')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-10">
        <div class="card border-0 shadow-sm print-area">
            <div class="card-body p-4 p-md-5">
                <!-- ترويسة المذكرة الرسمية -->
                <div class="text-center mb-3 memo-header">
                    <h4 class="fw-bold mb-1">مذكرة اعتماد صرف الميزة التأمينية</h4>
                    <p class="text-muted small mb-2">صندوق التأمين الخاص للعاملين بالهيئة العامة للطرق والكباري (قرار 548 لسنة 1994)</p>
                    <div class="d-inline-flex align-items-center gap-2 bg-light border px-3 py-1 rounded-pill shadow-xs">
                        <i class="fas fa-balance-scale text-primary"></i>
                        <span class="fw-bold text-dark small">السند اللائحي المنطبق:</span>
                        <span class="badge bg-primary fs-6">{{ $result['study_name'] ?? 'لائحة 2026' }}</span>
                        @if(!empty($result['study_period']))
                            <span class="text-muted small">({{ $result['study_period'] }})</span>
                        @endif
                    </div>
                </div>

                <!-- جدول بيانات العضو والتواريخ الخدمية والاستحقاق (يشمل تاريخ التعيين وتاريخ الاشتراك) -->
                <div class="table-responsive mb-3">
                    <table class="table table-bordered table-sm mb-0 align-middle member-info-table">
                        <tbody>
                            <tr>
                                <td class="bg-light fw-bold text-dark" style="width: 17%;">اسم العضو:</td>
                                <td style="width: 33%;">
                                    <span class="text-primary fw-bold fs-6">{{ $member->name }}</span>
                                    <span class="text-muted small">(كود: {{ $member->employee_id }} | القومي: {{ $member->national_id }})</span>
                                </td>
                                <td class="bg-light fw-bold text-dark" style="width: 17%;">تاريخ نهاية الخدمة (الواقعة):</td>
                                <td style="width: 33%;" class="font-monospace fw-bold text-dark">
                                    {{ \Carbon\Carbon::parse($settlementDate)->format('Y/m/d') }}
                                    @if(!empty($data['disbursement_date']) && $data['disbursement_date'] !== \Carbon\Carbon::parse($settlementDate)->format('Y-m-d'))
                                        <div class="small mt-1 text-warning-emphasis fw-bold">
                                            <i class="fas fa-hand-holding-usd text-warning me-1"></i> تاريخ تنفيذ الصرف: <strong>{{ \Carbon\Carbon::parse($data['disbursement_date'])->format('Y/m/d') }}</strong>
                                        </div>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td class="bg-light fw-bold text-dark">تاريخ الميلاد:</td>
                                <td class="font-monospace fw-bold text-dark">
                                    <i class="fas fa-birthday-cake text-danger me-1"></i>
                                    {{ $member->birth_date ? $member->birth_date->format('Y/m/d') : 'غير مسجل' }}
                                </td>
                                <td class="bg-light fw-bold text-dark">تاريخ التقاعد (السن القانوني):</td>
                                <td class="font-monospace fw-bold text-danger">
                                    <i class="fas fa-calendar-alt text-danger me-1"></i>
                                    {{ ($member->legal_retirement_date ?? $member->retirement_date) ? ($member->legal_retirement_date ?? $member->retirement_date)->format('Y/m/d') : 'غير محدد' }}
                                </td>
                            </tr>
                            <tr>
                                <td class="bg-light fw-bold text-dark">تاريخ التعيين بالجهة:</td>
                                <td class="font-monospace fw-bold text-dark">
                                    <i class="fas fa-briefcase text-secondary me-1"></i>
                                    {{ $member->hiring_date ? $member->hiring_date->format('Y/m/d') : 'غير مسجل' }}
                                </td>
                                <td class="bg-light fw-bold text-dark">تاريخ الاشتراك بالصندوق:</td>
                                <td class="font-monospace fw-bold text-primary">
                                    <i class="fas fa-id-card-alt text-primary me-1"></i>
                                    {{ $member->join_date ? $member->join_date->format('Y/m/d') : 'غير مسجل' }}
                                </td>
                            </tr>
                            <tr>
                                <td class="bg-light fw-bold text-dark">سن الخروج / الاحتساب:</td>
                                <td class="font-monospace fw-bold text-dark">{{ $data['exit_age'] }} سنة</td>
                                <td class="bg-light fw-bold text-dark">سبب الاستحقاق:</td>
                                <td>
                                    <span class="badge bg-secondary fw-bold fs-6">{{ $reason }}</span>
                                </td>
                            </tr>
                            <tr>
                                <td class="bg-light fw-bold text-dark">مدة الخدمة السابقة (قبل 1994):</td>
                                <td>
                                    @if(!empty($result['detailed_breakdown']['previous_duration_text']))
                                        <strong class="font-monospace text-dark">{{ $result['detailed_breakdown']['previous_duration_text'] }}</strong>
                                    @elseif(!empty($result['previous_years']) && $result['previous_years'] > 0)
                                        <strong class="font-monospace text-dark">{{ number_format($result['previous_years'], 2) }} سنة</strong>
                                    @elseif($member->is_founder)
                                        <span class="text-muted small">لا توجد مدة سابقة قبل 1994 (تاريخ التعيين لا يسبق التأسيس)</span>
                                    @else
                                        <span class="text-muted small">لا تنطبق (غير مؤسس - المادة 10)</span>
                                    @endif
                                </td>
                                <td class="bg-light fw-bold text-dark">سنوات الاشتراك الفعلي:</td>
                                <td>
                                    <strong class="text-primary font-monospace">{{ number_format($data['actual_years'], 2) }} سنة</strong>
                                    <span class="text-muted small">({{ $data['actual_months'] ?? 0 }} شهر معتمد)</span>
                                    @if(!empty($data['excluded_service_months']) && $data['excluded_service_months'] > 0)
                                        <div class="small text-danger mt-1">
                                            <i class="fas fa-minus-circle me-1"></i> مسقط {{ $data['excluded_service_months'] }} شهر من إجمالي المدة ({{ $data['total_subscription_months'] ?? ($data['actual_months'] + $data['excluded_service_months']) }} شهر)
                                            @if(!empty($data['service_exclusion_reason']))
                                                <span class="d-block text-muted">[{{ $data['service_exclusion_reason'] }}]</span>
                                            @endif
                                        </div>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td class="bg-light fw-bold text-dark">أجر الاحتساب المعتمد:</td>
                                <td>
                                    <strong class="text-dark font-monospace fs-6">{{ number_format($data['basic_salary'], 2) }} ج.م</strong>
                                    @php
                                        $salTitle = $data['salary_details']['title'] ?? ($result['salary_details']['title'] ?? null);
                                        $decNo = $data['salary_details']['decision_number'] ?? ($result['salary_details']['decision_number'] ?? null);
                                        $apDate = $data['salary_details']['approval_date'] ?? ($result['salary_details']['approval_date'] ?? null);
                                    @endphp
                                    @if(!empty($salTitle))
                                        <small class="text-primary fw-bold d-block">
                                            <i class="fas fa-tag me-1"></i> {{ $salTitle }}
                                            @if(!empty($decNo)) - قرار {{ $decNo }} @endif
                                            @if(!empty($apDate)) (اعتماد: {{ $apDate }}) @endif
                                        </small>
                                    @elseif(!empty($result['salary_source']))
                                        <small class="text-muted d-block"><i class="fas fa-info-circle text-info"></i> {{ $result['salary_source'] }}</small>
                                    @endif
                                </td>
                                <td class="bg-light fw-bold text-dark">السند اللائحي المنطبق:</td>
                                <td>
                                    <span class="badge bg-primary fs-6">{{ $result['study_name'] ?? 'لائحة 2026' }}</span>
                                    @if(!empty($result['study_period']))
                                        <span class="text-muted small">({{ $result['study_period'] }})</span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td class="bg-light fw-bold text-dark">الميزة الأساسية المحسوبة:</td>
                                <td colspan="3" class="font-monospace fw-bold text-danger fs-6">{{ number_format($result['base_benefit'], 2) }} ج.م</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- تنبيه الخروج الجماعي وعتبة الـ 20% إن وجد -->
                @if(!empty($result['mass_exit_evaluation']['requires_authority_approval']))
                    <div class="alert alert-danger shadow-xs border-2 fw-bold py-2 px-3 mb-2 small">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-exclamation-triangle fs-4 me-2 text-danger"></i>
                            <div>
                                <strong>توقف الصرف لحين موافقة الهيئة العامة للرقابة المالية:</strong>
                                <span>{{ $result['mass_exit_evaluation']['warning_message'] }}</span>
                            </div>
                        </div>
                    </div>
                @endif

                <!-- جدول تفكيك معادلة الميزة التأمينية (مطابقة للتدقيق اللائحي) -->
                <div class="card border-primary-subtle shadow-xs mb-3">
                    <div class="card-header bg-primary text-white fw-bold py-2 px-3 d-flex justify-content-between align-items-center">
                        <span><i class="fas fa-calculator me-1"></i> تفصيل وتفكيك معادلة الميزة التأمينية (المادة 10 من اللائحة)</span>
                        <span class="badge bg-light text-primary">{{ $result['study_name'] ?? 'لائحة 2026' }}</span>
                    </div>
                    <div class="card-body p-0">
                        <table class="table table-bordered table-sm text-center align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 30%;">بند الخدمة والاشتراك</th>
                                    <th style="width: 25%;">المدة المحتسبة</th>
                                    <th style="width: 15%;">معامل اللائحة</th>
                                    <th style="width: 15%;">أجر الحساب</th>
                                    <th style="width: 15%;">القيمة الناتجة (ج.م)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <!-- 1. مدة الخدمة السابقة للمؤسسين قبل 1994/6/1 -->
                                <tr class="{{ !empty($result['past_service_benefit']) && $result['past_service_benefit'] > 0 ? '' : 'table-light text-muted' }}">
                                    <td class="text-start ps-3 fw-bold">
                                        مدة الخدمة السابقة (قبل 1994/06/01)
                                        <small class="text-muted d-block fw-normal">خاصة بالأعضاء المؤسسين (المادة 10)</small>
                                    </td>
                                    <td>
                                        @if(!empty($result['detailed_breakdown']['previous_duration_text']))
                                            <strong class="font-monospace">{{ $result['detailed_breakdown']['previous_duration_text'] }}</strong>
                                        @elseif(!empty($result['previous_years']) && $result['previous_years'] > 0)
                                            <strong class="font-monospace">{{ number_format($result['previous_years'], 2) }} سنة</strong>
                                        @else
                                            <span class="text-muted small">لا تنطبق</span>
                                        @endif
                                    </td>
                                    <td><span class="badge bg-secondary">{{ $result['previous_service_factor'] ?? 0.20 }} شهر/سنة</span></td>
                                    <td class="font-monospace">{{ number_format($data['basic_salary'], 2) }}</td>
                                    <td class="fw-bold font-monospace text-dark">
                                        {{ number_format($result['past_service_benefit'] ?? 0, 2) }} ج.م
                                    </td>
                                </tr>

                                <!-- 2. مدة الاشتراك الفعلي بالصندوق -->
                                <tr class="table-primary bg-opacity-10">
                                    <td class="text-start ps-3 fw-bold text-primary">
                                        مدة الاشتراك الفعلي بالصندوق
                                        <small class="text-muted d-block fw-normal">من تاريخ الاشتراك حتى تاريخ التسوية مع جبر كسر الشهر</small>
                                    </td>
                                    <td>
                                        @if(!empty($result['detailed_breakdown']['actual_duration_text']))
                                            <strong class="text-primary font-monospace">{{ $result['detailed_breakdown']['actual_duration_text'] }}</strong>
                                        @else
                                            <strong class="text-primary font-monospace">{{ number_format($data['actual_years'], 2) }} سنة ({{ $data['actual_months'] ?? 0 }} شهر)</strong>
                                        @endif
                                    </td>
                                    <td><span class="badge bg-primary">{{ $result['actual_service_factor'] ?? 1.50 }} شهر/سنة</span></td>
                                    <td class="font-monospace">{{ number_format($data['basic_salary'], 2) }}</td>
                                    <td class="fw-bold font-monospace text-primary">
                                        {{ number_format($result['actual_service_benefit'] ?? $result['base_benefit'], 2) }} ج.م
                                    </td>
                                </tr>
                            </tbody>
                            <tfoot class="table-light fw-bold border-top border-2">
                                <tr>
                                    <td colspan="4" class="text-end pe-3 small">
                                        إجمالي الميزة الأساسية = الخدمة السابقة ({{ number_format($result['past_service_benefit'] ?? 0, 2) }}) + الاشتراك الفعلي ({{ number_format($result['actual_service_benefit'] ?? $result['base_benefit'], 2) }}):
                                    </td>
                                    <td class="text-danger font-monospace fs-6">
                                        {{ number_format($result['base_benefit'], 2) }} ج.م
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

                <!-- تفصيل واشتقاق الحساب والمقارنة اللائحية الصريحة -->
                @include('benefits.partials.calculation_comparison', [
                    'calculationDetails' => $result['calculation_details'] ?? null,
                    'res' => $result,
                    'data' => $data
                ])

                <!-- القاعدة المطبقة والمستحقات والاستقطاعات -->
                <div class="card border-info-subtle bg-light mb-3">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-center mb-1 pb-1 border-bottom border-secondary-subtle">
                            <span class="fw-bold text-dark">
                                <i class="fas fa-balance-scale text-primary me-1"></i> {{ $result['case_title'] ?? 'القاعدة المطبقة والنتيجة:' }}
                            </span>
                            <span class="text-muted small"><strong>سند الاحتساب:</strong> {{ $result['rule_applied'] }}</span>
                        </div>
                        @if(!empty($result['breakdown_text']))
                            <div class="p-2 bg-white rounded border small text-dark mb-2">
                                <strong>تفصيل الحساب:</strong> {{ $result['breakdown_text'] }}
                            </div>
                        @endif

                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="fw-bold text-dark">إجمالي الميزة التأمينية المستحقة (قبل الاستقطاعات):</span>
                            <span class="fw-bold fs-6 text-primary font-monospace">{{ number_format($result['final_benefit'], 2) }} جنيه</span>
                        </div>

                        <!-- تفاصيل تسوية القرض إن وجدت -->
                        @if(!empty($result['loan_settlement']) && $result['loan_settlement']['has_active_loan'])
                            <div class="p-2 my-2 bg-white border border-danger-subtle rounded text-danger shadow-xs">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="fw-bold">
                                        <i class="fas fa-hand-holding-usd me-1"></i> يخصم: مديونية قرض نشط 
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle ms-1">
                                            {{ $result['loan_settlement']['settlement_type'] == 'without_interest' ? 'سداد بدون فائدة (إعفاء كامل)' : ($result['loan_settlement']['settlement_type'] == 'with_interest' ? 'سداد بفائدة كاملة' : ($result['loan_settlement']['settlement_type'] == 'custom_exemption' ? 'إعفاء جزئي بعدد أشهر محددة' : 'عدم الخصم')) }}
                                        </span>
                                    </span>
                                    <span class="fw-bold font-monospace fs-6">- {{ number_format($result['loan_deductions'], 2) }} جنيه</span>
                                </div>
                                <div class="small text-muted d-flex flex-wrap gap-2">
                                    <span>أصل القرض المتبقي: <strong class="text-dark">{{ number_format($result['loan_settlement']['unpaid_principal'], 2) }} ج.م</strong></span>
                                    @if(!empty($result['loan_settlement']['total_remaining_months']))
                                        <span>الأقساط المتبقية: <strong class="text-dark">{{ $result['loan_settlement']['total_remaining_months'] }} شهراً</strong></span>
                                    @endif
                                    <span class="text-success"><i class="fas fa-gift me-1"></i> أشهر الإعفاء: <strong>{{ $result['loan_settlement']['exempt_months'] ?? 0 }} شهراً</strong> (فوائد معفاة: {{ number_format($result['loan_settlement']['waived_interest'] ?? 0, 2) }} ج.م)</span>
                                    <span class="text-primary"><i class="fas fa-coins me-1"></i> الأشهر المسدد عنها الفائدة: <strong>{{ $result['loan_settlement']['interest_paid_months'] ?? 0 }} شهراً</strong> (فوائد محتسبة: {{ number_format($result['loan_settlement']['future_interest'] ?? 0, 2) }} ج.م)</span>
                                    @if($result['loan_settlement']['delay_penalties'] > 0)
                                        <span class="text-danger">غرامات تأخير: <strong>{{ number_format($result['loan_settlement']['delay_penalties'], 2) }} ج.م</strong></span>
                                    @endif
                                </div>
                            </div>
                        @elseif(!empty($result['loan_deductions']) && $result['loan_deductions'] > 0)
                            <div class="p-2 my-2 bg-white border border-danger-subtle rounded text-danger shadow-xs">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="fw-bold">
                                        <i class="fas fa-hand-holding-usd me-1"></i> يخصم: مديونية قرض / سلفة (خصم يدوي / افتراضي للاختبار)
                                    </span>
                                    <span class="fw-bold font-monospace fs-6">- {{ number_format($result['loan_deductions'], 2) }} جنيه</span>
                                </div>
                            </div>
                        @endif

                        <!-- خصم صافي متأخرات الإجازة / الإعارة / الاشتراكات إن وجدت -->
                        @if(!empty($result['secondment_settlement']['total_secondment_deduction']) && $result['secondment_settlement']['total_secondment_deduction'] > 0)
                            <div class="d-flex justify-content-between my-2 text-danger">
                                <span>
                                    <i class="fas fa-briefcase me-1"></i> يخصم:
                                    {{ $result['secondment_deduction_label'] ?? ($result['secondment_settlement']['deduction_label'] ?? 'صافي متأخرات الإجازة بدون مرتب / الإعارة / الاشتراكات') }}:
                                </span>
                                <span class="fw-bold font-monospace">- {{ number_format($result['secondment_settlement']['total_secondment_deduction'], 2) }} جنيه</span>
                            </div>
                        @endif

                        <!-- استقطاعات إضافية مخصصة ومصاريف إدارية إن وجدت -->
                        @if(!empty($result['manual_deductions']) && is_array($result['manual_deductions']))
                            @foreach($result['manual_deductions'] as $custDed)
                                <div class="d-flex justify-content-between my-2 text-danger">
                                    <span>
                                        <i class="fas fa-minus-circle me-1"></i> يخصم: {{ $custDed['name'] }}
                                        @if(!empty($custDed['notes']))
                                            <span class="text-muted small">({{ $custDed['notes'] }})</span>
                                        @endif:
                                    </span>
                                    <span class="fw-bold font-monospace fs-6">- {{ number_format($custDed['amount'], 2) }} جنيه</span>
                                </div>
                            @endforeach
                        @endif

                        <!-- إجمالي الاستقطاعات والخصومات إن وجدت -->
                        @if(!empty($result['total_deductions']) && $result['total_deductions'] > 0)
                            <div class="d-flex justify-content-between my-2 pt-2 border-top border-danger-subtle text-danger fw-bold">
                                <span><i class="fas fa-calculator me-1"></i> إجمالي الاستقطاعات والخصومات المقتطعة:</span>
                                <span class="font-monospace fs-6">- {{ number_format($result['total_deductions'], 2) }} جنيه</span>
                            </div>
                        @endif

                        <!-- الصافي النهائي والتفقيط -->
                        <div class="net-benefit-box text-center mt-3 p-3 bg-white rounded border border-success">
                            <div class="d-flex justify-content-between align-items-center px-2">
                                <span class="fs-5 fw-bold text-dark">صافي الميزة التأمينية المستحقة للصرف:</span>
                                <span class="fs-3 fw-bold text-success font-monospace">{{ number_format($result['net_benefit'], 2) }} جنيه مصري</span>
                            </div>
                            <div class="text-primary fw-bold mt-2 pt-2 border-top border-success-subtle">
                                <i class="fas fa-file-invoice text-success me-1"></i> فقط وقدره:
                                <span class="fs-6">{{ \App\Services\TafqeetService::inWords($result['net_benefit']) }}</span>
                            </div>
                        </div>

                        <!-- بطاقة فحص ومطابقة الصرف التاريخي والتدقيق المالي -->
                        @if(!empty($reconciliation))
                            <div class="card {{ $reconciliation['alert_class'] }} shadow-sm mt-3">
                                <div class="card-header bg-transparent fw-bold d-flex justify-content-between align-items-center py-2">
                                    <span><i class="{{ $reconciliation['icon'] }} me-1"></i> فحص التدقيق والمطابقة المالية للصرف التاريخي (Reconciliation Audit)</span>
                                    <span class="badge {{ $reconciliation['badge_class'] }} fs-6">{{ $reconciliation['badge'] }}</span>
                                </div>
                                <div class="card-body p-3">
                                    <div class="row g-2 mb-2 text-center">
                                        <div class="col-md-4">
                                            <div class="p-2 bg-white rounded border">
                                                <span class="text-muted d-block small">إجمالي ما صُرف للعضو سابقاً:</span>
                                                <strong class="font-monospace fs-6 text-dark">{{ number_format($reconciliation['total_paid'], 2) }} ج.م</strong>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="p-2 bg-white rounded border">
                                                <span class="text-muted d-block small">الاستحقاق اللائحي الصافي:</span>
                                                <strong class="font-monospace fs-6 text-primary">{{ number_format($reconciliation['net_entitlement'], 2) }} ج.م</strong>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="p-2 bg-white rounded border">
                                                <span class="text-muted d-block small">الفارق المالي (المطابقة):</span>
                                                <strong class="font-monospace fs-6 {{ $reconciliation['status'] === 'matched' ? 'text-success' : ($reconciliation['status'] === 'underpaid' ? 'text-warning' : 'text-danger') }}">
                                                    {{ $reconciliation['variance'] > 0 ? '+' : '' }}{{ number_format($reconciliation['variance'], 2) }} ج.م
                                                </strong>
                                            </div>
                                        </div>
                                    </div>
                                    <p class="mb-1 text-dark fw-bold">{{ $reconciliation['message'] }}</p>
                                    <div class="small text-muted">{{ $reconciliation['action_text'] }}</div>
                                    @if(!empty($reconciliation['tafqeet']))
                                        <div class="mt-2 text-primary small fw-bold">
                                            <i class="fas fa-file-invoice me-1"></i> فقط وقدره: {{ $reconciliation['tafqeet'] }}
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                @php
                    $retroEnt = $result['retroactive_entitlement'] ?? [];
                    $hasRetroEligible = ! empty($retroEnt['is_eligible']) && (float) ($retroEnt['difference_due'] ?? 0) > 0;
                    $hasHistDisbursed = ! empty($retroEnt['historical_disbursed_amount']) && (float) $retroEnt['historical_disbursed_amount'] > 0;
                    $actualCreditedMonths = $data['actual_months'] ?? 0;
                    $totalSubMonths = $data['total_subscription_months'] ?? $actualCreditedMonths;
                    $droppedMonths = $data['excluded_service_months'] ?? ($totalSubMonths - $actualCreditedMonths);
                    $exclusionDocReason = $data['service_exclusion_reason'] ?? null;
                @endphp

                @if($hasRetroEligible || $hasHistDisbursed)
                    <div class="card border-warning shadow-sm mb-3">
                        <div class="card-header bg-warning bg-opacity-25 text-dark fw-bold d-flex justify-content-between align-items-center py-2">
                            <span>
                                <i class="fas fa-balance-scale text-warning me-2"></i>⚖️ تقرير الفحص والتدقيق الجنائي لتسوية الميزة التأمينية وفروق الأثر الرجعي
                            </span>
                            <span class="badge {{ $hasRetroEligible ? 'bg-danger' : 'bg-success' }} fs-6">
                                {{ $hasRetroEligible ? 'يستحق صرف فرق أثر رجعي' : 'مسواة بالكامل' }}
                            </span>
                        </div>
                        <div class="card-body p-3">
                            <p class="small text-dark mb-3">
                                <strong>سند التسوية الجنائية:</strong> توثيق كامل ومفصل لكافة مراحل احتساب الميزة وصرفها، لبيان مصدر المبالغ وقرارات الرقابة المالية المتعاقبة دون الحاجة للرجوع لأي مستندات خارجية:
                            </p>

                            <!-- المرحلة 1: بيان مدد الخدمة والاشتراك والقرارات الرسمية بالاستبعاد -->
                            <div class="border rounded p-2 bg-light mb-3">
                                <h6 class="fw-bold text-primary mb-2 border-bottom pb-1 small">
                                    <i class="fas fa-calendar-alt me-1"></i> المرحلة (1): بيان مدة الاشتراك الفعلي والقرارات الرسمية بإسقاط / استبعاد المدد
                                </h6>
                                <div class="row g-2 text-center small">
                                    <div class="col-md-3">
                                        <div class="p-2 bg-white rounded border">
                                            <span class="text-muted d-block">إجمالي مدة الاشتراك الكلية:</span>
                                            <strong class="font-monospace text-dark fs-6">{{ $totalSubMonths }} شهر</strong>
                                            <span class="text-muted d-block small">(من تاريخ الاشتراك حتى الخروج)</span>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="p-2 bg-white rounded border">
                                            <span class="text-muted d-block">المدد المسقطة / المستبعدة:</span>
                                            <strong class="font-monospace text-danger fs-6">- {{ $droppedMonths }} شهر</strong>
                                            @if($exclusionDocReason)
                                                <span class="text-danger d-block small" title="{{ $exclusionDocReason }}">[{{ Str::limit($exclusionDocReason, 35) }}]</span>
                                            @else
                                                <span class="text-muted d-block small">(لا توجد مدد مستبعدة)</span>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="p-2 bg-white rounded border">
                                            <span class="text-muted d-block">صافي مدة الخدمة المعتمدة:</span>
                                            <strong class="font-monospace text-primary fs-6">{{ $actualCreditedMonths }} شهر</strong>
                                            <span class="text-muted d-block small">({{ number_format($actualCreditedMonths / 12, 2) }} سنة)</span>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="p-2 bg-white rounded border">
                                            <span class="text-muted d-block">معامل الاستحقاق اللائحي:</span>
                                            <strong class="font-monospace text-success fs-6">{{ number_format(($actualCreditedMonths / 12) * ($result['actual_service_factor'] ?? 1.5), 3) }} شهر</strong>
                                            <span class="text-muted d-block small">({{ $result['actual_service_factor'] ?? 1.5 }} شهر / سنة خدمة)</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- المرحلة 2 و 3: جدول مقارنة الأجور وقرارات الرقابة والمنصرف الفعلي -->
                            <div class="table-responsive mb-3">
                                <table class="table table-bordered table-sm text-center align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>مرحلة الحساب والاعتماد</th>
                                            <th>الأجر المعتمد</th>
                                            <th>قرار الرقابة المالية وتاريخ السريان والاعتماد</th>
                                            <th>إجمالي الاستحقاق</th>
                                            <th>المنصرف / المستحق الصافي</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td class="fw-bold text-primary text-start ps-2">
                                                1. الصرف الأول (قبل صدور قرار الأثر الرجعي)
                                            </td>
                                            <td class="font-monospace fw-bold">{{ number_format($retroEnt['pre_amendment_salary'] ?? $data['basic_salary'], 2) }} ج.م</td>
                                            <td class="small">
                                                {{ $retroEnt['pre_amendment_decision'] ?: ($retroEnt['pre_amendment_salary_title'] ?: 'الأجر الساري عند تاريخ الخروج') }}
                                                @if(!empty($retroEnt['pre_amendment_approval_date']))
                                                    <span class="text-muted d-block">(اعتماد رقابي: {{ $retroEnt['pre_amendment_approval_date'] }})</span>
                                                @endif
                                            </td>
                                            <td class="font-monospace">{{ number_format($retroEnt['pre_amendment_gross'] ?? $result['final_benefit'], 2) }} ج.م</td>
                                            <td class="font-monospace fw-bold text-primary">
                                                @if($hasHistDisbursed)
                                                    {{ number_format($retroEnt['historical_disbursed_amount'], 2) }} ج.م
                                                    <span class="badge bg-secondary d-block mt-1">منصرف بشيك فعلي</span>
                                                @else
                                                    {{ number_format($retroEnt['pre_amendment_net'] ?? $result['net_benefit'], 2) }} ج.م
                                                @endif
                                            </td>
                                        </tr>
                                        <tr class="table-success bg-opacity-10">
                                            <td class="fw-bold text-success text-start ps-2">
                                                2. الاستحقاق بعد قرار الرقابة المالية المعدل
                                            </td>
                                            <td class="font-monospace fw-bold">{{ number_format($retroEnt['post_amendment_salary'] ?? $data['basic_salary'], 2) }} ج.م</td>
                                            <td class="small">
                                                <strong>{{ $retroEnt['post_amendment_decision'] ?: ($retroEnt['post_amendment_salary_title'] ?: 'قرار معدل بأثر رجعي') }}</strong>
                                                @if(!empty($retroEnt['post_amendment_effective_from']))
                                                    <span class="d-block text-muted">سريان بأثر رجعي: {{ $retroEnt['post_amendment_effective_from'] }} | اعتماد رقابي: {{ $retroEnt['post_amendment_approval_date'] ?? '---' }}</span>
                                                @endif
                                            </td>
                                            <td class="font-monospace">{{ number_format($retroEnt['post_amendment_gross'] ?? $result['final_benefit'], 2) }} ج.م</td>
                                            <td class="font-monospace fw-bold text-success">{{ number_format($retroEnt['post_amendment_net'] ?? $result['net_benefit'], 2) }} ج.م</td>
                                        </tr>
                                    </tbody>
                                    <tfoot>
                                        <tr class="table-warning fw-bold">
                                            <td colspan="4" class="text-end pe-3">
                                                @if($hasHistDisbursed)
                                                    صافي فرق الميزة التأمينية المستحق صرفه للعضو (المستحق بالجديد - المنصرف فعلياً بالشيك الأول):
                                                @else
                                                    صافي فرق الميزة التأمينية المستحق للصرف للعضو:
                                                @endif
                                                @if(!empty($retroEnt['difference_tafqeet']))
                                                    <span class="small text-primary d-block fw-normal">فقط وقدره: {{ $retroEnt['difference_tafqeet'] }}</span>
                                                @endif
                                            </td>
                                            <td class="font-monospace text-danger fs-5">+ {{ number_format($retroEnt['difference_due'] ?? 0, 2) }} ج.م</td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>

                            @if($hasHistDisbursed)
                                <div class="p-2 bg-white rounded border small text-muted">
                                    <i class="fas fa-info-circle text-primary me-1"></i>
                                    <strong>بيان الصرف الفعلي السابق:</strong>
                                    تم صرف مبلغ ({{ number_format($retroEnt['historical_disbursed_amount'], 2) }} ج.م)
                                    @if(!empty($retroEnt['historical_first_check_number']))
                                        بموجب شيك بنكي رقم [{{ $retroEnt['historical_first_check_number'] }}]
                                    @endif
                                    @if(!empty($retroEnt['historical_disbursed_at']))
                                        بتاريخ [{{ $retroEnt['historical_disbursed_at'] }}]
                                    @endif
                                    . وبإعادة الحساب على الاعتمادات الرقابية اللاحقة، ثبت استحقاق العضو للفرق الصافي الموضح أعلاه.
                                </div>
                            @endif
                        </div>
                    </div>
                @endif

                @if(isset($actuarialDiff) && $actuarialDiff)
                    <div class="alert alert-warning py-2 px-3 mb-2 small">
                        <strong>تسوية الفروق الاكتوارية:</strong> الميزة الجديدة: {{ number_format($actuarialDiff['new_benefit'], 2) }} ج.م | المصروف سابقاً: {{ number_format($actuarialDiff['already_paid'], 2) }} ج.م | المطلوب صرفه: {{ number_format($actuarialDiff['difference_due'], 2) }} ج.م
                    </div>
                @endif

                <!-- توقيعات الاعتماد الرسمية المعتمدة لقسم المزايا التأمينية -->
                @include('partials.print_signatures', ['department' => \App\Models\ReportSignature::DEPARTMENT_BENEFITS])

                <!-- أزرار الإجراءات (مخفية تماماً عند الطباعة) -->
                <div class="d-flex justify-content-between mt-4 d-print-none border-top pt-3">
                    <a href="{{ route('benefits.create') }}" class="btn btn-outline-secondary">
                        <i class="fas fa-undo me-1"></i> حساب حالة أخرى
                    </a>
                    <button onclick="window.print();" class="btn btn-primary px-4 fw-bold shadow-sm">
                        <i class="fas fa-print me-1"></i> 🖨️ طباعة المذكرة (A4)
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- إنشاء مطالبة قبل الصرف (مخفي عند الطباعة) -->
    <div class="col-lg-10 mt-3 d-print-none">
        <div class="card border-success shadow-sm">
            <div class="card-body bg-light text-center py-3">
                <h6 class="fw-bold text-success mb-1">إنشاء مطالبة مالية للمراجعة والاعتماد</h6>
                <p class="text-muted small mb-2">سيتم حفظ نتيجة الحساب وإغلاق القروض المسددة آلياً بعد الاعتماد فقط.</p>
                <form action="{{ route('benefits.claims.store') }}" method="POST">
                    @csrf
                    <input type="hidden" name="member_id" value="{{ $member->id }}">
                    <input type="hidden" name="reason" value="{{ $reason }}">
                    <input type="hidden" name="settlement_date" value="{{ \Carbon\Carbon::parse($settlementDate)->format('Y-m-d') }}">
                    <input type="hidden" name="gross_benefit" value="{{ $result['final_benefit'] }}">
                    <input type="hidden" name="loan_deductions" value="{{ $result['loan_deductions'] }}">
                    <input type="hidden" name="net_benefit" value="{{ $result['net_benefit'] }}">
                    <input type="hidden" name="loan_settlement_type" value="{{ $options['loan_settlement_type'] ?? ($result['loan_settlement']['settlement_type'] ?? 'without_interest') }}">
                    <input type="hidden" name="loan_exempt_months" value="{{ $options['loan_exempt_months'] ?? ($result['loan_settlement']['exempt_months'] ?? '') }}">
                    @if(!empty($options['manual_loan_deduction']))
                        <input type="hidden" name="manual_loan_deduction" value="{{ $options['manual_loan_deduction'] }}">
                    @endif

                    <input type="hidden" name="unpaid_secondment_contributions" value="{{ $result['unpaid_secondment_principal'] ?? ($options['unpaid_secondment_contributions'] ?? 0) }}">
                    <input type="hidden" name="secondment_deduction_type" value="{{ $result['secondment_deduction_type'] ?? ($options['secondment_deduction_type'] ?? '') }}">
                    <input type="hidden" name="secondment_deduction_label" value="{{ $result['secondment_deduction_label'] ?? ($options['secondment_deduction_label'] ?? '') }}">
                    <input type="hidden" name="secondment_delay_interest_rate" value="{{ $result['secondment_settlement']['delay_interest_rate'] ?? ($options['secondment_delay_interest_rate'] ?? 0) }}">
                    @if(!empty($options['is_mass_exit']))
                        <input type="hidden" name="is_mass_exit" value="1">
                    @endif
                    @if(!empty($data['excluded_service_months']))
                        <input type="hidden" name="excluded_service_months" value="{{ (int) $data['excluded_service_months'] }}">
                        <input type="hidden" name="service_exclusion_reason" value="{{ $data['service_exclusion_reason'] ?? '' }}">
                    @endif

                    @if(!empty($result['manual_deductions']))
                        @foreach($result['manual_deductions'] as $idx => $d)
                            <input type="hidden" name="custom_deductions[{{ $idx }}][name]" value="{{ $d['name'] }}">
                            <input type="hidden" name="custom_deductions[{{ $idx }}][amount]" value="{{ $d['amount'] }}">
                            <input type="hidden" name="custom_deductions[{{ $idx }}][notes]" value="{{ $d['notes'] ?? '' }}">
                        @endforeach
                    @endif

                    @if(!empty($validated['historical_entry_mode']))
                        <input type="hidden" name="historical_entry_mode" value="1">
                        <input type="hidden" name="historical_disbursed_amount" value="{{ $validated['historical_disbursed_amount'] ?? '' }}">
                        <input type="hidden" name="historical_check_number" value="{{ $validated['historical_first_check_number'] ?? '' }}">
                        <input type="hidden" name="historical_check_date" value="{{ $validated['historical_first_disbursed_at'] ?? '' }}">
                        <input type="hidden" name="historical_bank_id" value="{{ $validated['historical_first_bank_id'] ?? '' }}">
                        <input type="hidden" name="difference_status" value="{{ $validated['difference_status'] ?? 'paid' }}">
                        <input type="hidden" name="retroactive_difference_amount" value="{{ $validated['retroactive_difference_amount'] ?? '' }}">
                        <input type="hidden" name="difference_check_number" value="{{ $validated['difference_check_number'] ?? '' }}">
                        <input type="hidden" name="difference_check_date" value="{{ $validated['difference_disbursed_at'] ?? '' }}">
                        <input type="hidden" name="difference_bank_id" value="{{ $validated['difference_bank_id'] ?? '' }}">
                    @elseif(!empty($retroEnt['is_eligible']) && (float) ($retroEnt['difference_due'] ?? 0) > 0)
                        <div class="alert alert-warning border-warning text-start mx-auto mb-3 py-2 px-3" style="max-width: 720px;">
                            <div class="form-check form-switch mb-0">
                                <input class="form-check-input" type="checkbox" role="switch" id="create_retroactive_adjustment_claim" name="create_retroactive_adjustment_claim" value="1" checked>
                                <label class="form-check-label fw-bold text-dark" for="create_retroactive_adjustment_claim">
                                    إنشاء مطالبة صرف فرق الأثر الرجعي المستحق ({{ number_format($retroEnt['difference_due'], 2) }} ج.م) بالتوازي لاستكمال مراحل الاعتماد والشيكات والصرف
                                </label>
                            </div>
                        </div>
                    @endif
                    
                    <button type="submit" class="btn btn-success px-5 fw-bold shadow-xs">
                        <i class="fas fa-save me-1"></i> 💾 حفظ وإنشاء المطالبة المالية
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<style>
    @page { size: A4 portrait; margin: 8mm 10mm 8mm 10mm; }
</style>
@include('benefits.partials.print_memo_styles')
@endsection