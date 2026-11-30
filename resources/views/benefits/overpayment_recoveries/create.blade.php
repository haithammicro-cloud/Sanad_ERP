@extends('layouts.app')

@section('content')
<div class="container-fluid px-4 py-3" dir="rtl" style="max-width: 1050px;">
    <!-- الترويسة -->
    <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2">
        <div>
            <h4 class="fw-bold text-dark mb-1">
                <i class="fas fa-file-medical text-danger me-2"></i>فتح ملف استرداد مديونية ميزة تأمينية منصرفة بالزيادة
            </h4>
            <p class="text-muted small mb-0">
                توثيق حالة صرف بالزيادة ناتجة عن خطأ حسابي تاريخي أو تعديل وظيفي لاحق، وإعداد ملف المطالبة والجدولة
            </p>
        </div>
        <div>
            <a href="{{ route('benefits.overpayment_recoveries.index') }}" class="btn btn-sm btn-secondary fw-bold">
                <i class="fas fa-arrow-right me-1"></i> العودة لسجل الاستردادات
            </a>
        </div>
    </div>

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show fw-bold shadow-sm py-2 mb-3">
            <i class="fas fa-exclamation-triangle me-2"></i>{{ $errors->first() }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <form action="{{ route('benefits.overpayment_recoveries.store') }}" method="POST" id="recoveryForm">
        @csrf

        <!-- 1. اختيار المطالبة أو العضو -->
        <div class="card border-0 shadow-sm mb-3 bg-white">
            <div class="card-header bg-light py-2 fw-bold text-dark border-bottom">
                <i class="fas fa-user-check text-primary me-2"></i>1. تحديد العضو والمطالبة التأمينية ذات الانحراف المالي
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-7">
                        <label class="form-label small fw-bold">اختيار مطالبة ميزة منصرفة سابقة (تعبئة تلقائية):</label>
                        <select id="claimSelector" class="form-select form-select-sm" onchange="loadClaimData(this.value)">
                            <option value="">-- اختر مطالبة تم صرفها لتعبئة البيانات تلقائياً --</option>
                            @foreach($recentPaidClaims as $claim)
                                <option value="{{ $claim->id }}" 
                                    data-member-id="{{ $claim->member_id }}"
                                    data-member-name="{{ $claim->member->name }}"
                                    data-national-id="{{ $claim->member->national_id }}"
                                    data-emp-id="{{ $claim->member->employee_id ?? $claim->member->code }}"
                                    data-theoretical="{{ $claim->calculated_amount }}"
                                    data-actual="{{ $claim->original_disbursed_amount ?: $claim->calculated_amount }}"
                                    data-settlement-date="{{ $claim->settlement_date ? $claim->settlement_date->format('Y-m-d') : ($claim->claim_date ? $claim->claim_date->format('Y-m-d') : date('Y-m-d')) }}"
                                    data-check-number="{{ $claim->check_number }}"
                                    data-check-date="{{ $claim->check_date ? $claim->check_date->format('Y-m-d') : '' }}"
                                    data-salary="{{ $claim->functional_salary ?: $claim->member->last_salary }}"
                                    data-months="{{ $claim->service_months }}"
                                    {{ (isset($selectedClaim) && $selectedClaim->id == $claim->id) ? 'selected' : '' }}>
                                    #{{ $claim->id }} - {{ $claim->member->name }} (منصرف: {{ number_format($claim->original_disbursed_amount ?: $claim->calculated_amount, 2) }} ج.م)
                                </option>
                            @endforeach
                        </select>
                        <input type="hidden" name="benefit_claim_id" id="benefitClaimId" value="{{ $prefilledData['benefit_claim_id'] ?? '' }}">
                    </div>

                    <div class="col-md-5">
                        <label class="form-label small fw-bold">كود العضو في النظام (Member ID) *:</label>
                        <div class="input-group input-group-sm">
                            <input type="number" name="member_id" id="memberIdInput" class="form-control font-monospace fw-bold" placeholder="رقم العضو..." value="{{ old('member_id', $prefilledData['member_id'] ?? '') }}" required>
                            <span class="input-group-text bg-light text-muted"><i class="fas fa-id-badge"></i></span>
                        </div>
                    </div>

                    <!-- بطاقة ملخص العضو المختار -->
                    <div class="col-12" id="memberDetailsBox" style="{{ isset($selectedMember) ? '' : 'display: none;' }}">
                        <div class="alert alert-light border d-flex justify-content-between align-items-center py-2 mb-0">
                            <div>
                                <span class="fw-bold text-primary fs-6" id="dispMemberName">{{ $selectedMember->name ?? '' }}</span>
                                <span class="text-muted small ms-2">(الرقم القومي: <span class="font-monospace text-dark fw-bold" id="dispNationalId">{{ $selectedMember->national_id ?? '' }}</span>)</span>
                            </div>
                            <span class="badge bg-secondary font-monospace" id="dispEmpId">كود: {{ $selectedMember->employee_id ?? $selectedMember->code ?? '---' }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. بيانات الفحص والتحقق الجنائي المالي والمبالغ -->
        <div class="card border-0 shadow-sm mb-3 bg-white">
            <div class="card-header bg-light py-2 fw-bold text-dark border-bottom">
                <i class="fas fa-calculator text-danger me-2"></i>2. المطابقة المحاسبية وتحديد مبلغ الزيادة المنصرف دون وجه حق
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">المستحق اللائحي النظري الصحيح (ج.م) *:</label>
                        <div class="input-group input-group-sm">
                            <input type="number" step="0.01" min="0" name="theoretical_entitlement" id="theoreticalEntitlement" class="form-control font-monospace fw-bold text-primary" value="{{ old('theoretical_entitlement', $prefilledData['theoretical_entitlement'] ?? '0.00') }}" oninput="calculateVariance()" required>
                            <span class="input-group-text bg-light">ج.م</span>
                        </div>
                        <small class="text-muted">قيمة الاستحقاق الحقيقي وفق لائحة الصندوق وقرار 548</small>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label small fw-bold">المبلغ المنصرف فعلياً بالشيك (ج.م) *:</label>
                        <div class="input-group input-group-sm">
                            <input type="number" step="0.01" min="0.01" name="actual_disbursed_amount" id="actualDisbursedAmount" class="form-control font-monospace fw-bold text-dark" value="{{ old('actual_disbursed_amount', $prefilledData['actual_disbursed_amount'] ?? '0.00') }}" oninput="calculateVariance()" required>
                            <span class="input-group-text bg-light">ج.م</span>
                        </div>
                        <small class="text-muted">المبلغ الذي استلمه العضو بالشيك وقت الخروج</small>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label small fw-bold text-danger">مبلغ الزيادة الواجب استرداده (المديونية):</label>
                        <div class="input-group input-group-sm">
                            <input type="text" id="overpaymentDisplay" class="form-control font-monospace fw-bold text-danger fs-6 bg-light" readonly value="0.00">
                            <span class="input-group-text bg-danger text-white fw-bold">ج.م</span>
                        </div>
                        <small class="text-danger fw-bold" id="varianceNotice">الفرق الحسابي الواجب استرداده</small>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small fw-bold">الأجر الوظيفي المعتمد وقت الخروج:</label>
                        <input type="number" step="0.01" min="0" name="functional_salary" id="functionalSalary" class="form-control form-control-sm font-monospace" value="{{ old('functional_salary', $prefilledData['functional_salary'] ?? '') }}">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small fw-bold">مدة الخدمة المحسوبة بالشهور:</label>
                        <input type="number" min="1" name="service_months" id="serviceMonths" class="form-control form-control-sm font-monospace" value="{{ old('service_months', $prefilledData['service_months'] ?? '') }}">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small fw-bold">رقم الشيك الأصلي المنصرف:</label>
                        <input type="text" name="original_check_number" id="originalCheckNumber" class="form-control form-control-sm font-monospace" placeholder="رقم الشيك البنكي..." value="{{ old('original_check_number', $prefilledData['original_check_number'] ?? '') }}">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small fw-bold">تاريخ الشيك الأصلي:</label>
                        <input type="date" name="original_check_date" id="originalCheckDate" class="form-control form-control-sm" value="{{ old('original_check_date', $prefilledData['original_check_date'] ?? '') }}">
                    </div>
                </div>
            </div>
        </div>

        <!-- 3. التواريخ الحاكمة وأسباب الانحراف المالي -->
        <div class="card border-0 shadow-sm mb-3 bg-white">
            <div class="card-header bg-light py-2 fw-bold text-dark border-bottom">
                <i class="fas fa-calendar-alt text-primary me-2"></i>3. التواريخ الحاكمة ومسببات الانحراف المالي
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">تاريخ الصرف الفعلي الأصلي *:</label>
                        <input type="date" name="settlement_date" id="settlementDate" class="form-control form-control-sm" value="{{ old('settlement_date', $prefilledData['settlement_date'] ?? date('Y-m-d')) }}" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label small fw-bold">تاريخ الفحص الجنائي والاكتشاف *:</label>
                        <input type="date" name="discovery_date" class="form-control form-control-sm" value="{{ old('discovery_date', date('Y-m-d')) }}" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label small fw-bold">تاريخ انتهاء مهلة السداد المحددة للعضو:</label>
                        <input type="date" name="due_date" class="form-control form-control-sm" value="{{ old('due_date', \Carbon\Carbon::now()->addDays(30)->format('Y-m-d')) }}">
                    </div>

                    <div class="col-12">
                        <label class="form-label small fw-bold">سبب الخطأ الحسابي والانحراف المالي المستوجب للاسترداد *:</label>
                        <textarea name="reason" rows="2" class="form-control form-control-sm" placeholder="وضح تفصيلاً سبب الصرف بالزيادة (مثال: احتساب أجر وظيفي خاطئ قبل تعديله، أو احتساب مدة خدمة زائدة، أو صرف ميزة باللائحة القديمة دون خصم المديونيات)..." required>{{ old('reason') }}</textarea>
                    </div>

                    <div class="col-12">
                        <label class="form-label small fw-bold">ملاحظات المتابعة والشؤون القانونية (اختياري):</label>
                        <textarea name="legal_notes" rows="2" class="form-control form-control-sm" placeholder="أي إجراءات قانونية أو إنذارات أو تواصل تم مع العضو أو ورثته...">{{ old('legal_notes') }}</textarea>
                    </div>
                </div>
            </div>
        </div>

        <!-- 4. خيار الجدولة على أقساط -->
        <div class="card border-0 shadow-sm mb-4 bg-white">
            <div class="card-header bg-light py-2 fw-bold text-dark border-bottom d-flex justify-content-between align-items-center">
                <span><i class="fas fa-layer-group text-success me-2"></i>4. الاتفاق على جدولة سداد المديونية على أقساط (اختياري)</span>
                <div class="form-check form-switch mb-0">
                    <input class="form-check-input" type="checkbox" name="is_installment" id="isInstallmentSwitch" value="1" onchange="toggleInstallmentsBox(this.checked)" {{ old('is_installment') ? 'checked' : '' }}>
                    <label class="form-check-label small fw-bold" for="isInstallmentSwitch">تفعيل الجدولة على أقساط</label>
                </div>
            </div>
            <div class="card-body" id="installmentsConfigBox" style="{{ old('is_installment') ? '' : 'display: none;' }}">
                <div class="row g-3 align-items-center">
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">عدد الأقساط الشهرية المطلوبة:</label>
                        <input type="number" min="1" max="60" name="installment_count" id="installmentCount" class="form-control form-control-sm font-monospace" placeholder="مثال: 6 أو 12 شهر" value="{{ old('installment_count', 6) }}" oninput="previewInstallmentValue()">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label small fw-bold">تاريخ استحقاق أول قسط:</label>
                        <input type="date" name="first_installment_date" class="form-control form-control-sm" value="{{ old('first_installment_date', \Carbon\Carbon::now()->addMonth()->format('Y-m-d')) }}">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label small fw-bold text-success">القيمة التقريبية للقسط الشهري:</label>
                        <div class="input-group input-group-sm">
                            <input type="text" id="approxInstallmentVal" class="form-control font-monospace fw-bold text-success bg-light" readonly value="0.00">
                            <span class="input-group-text bg-light">ج.م / شهر</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- زر الحفظ والإصدار -->
        <div class="d-flex justify-content-between align-items-center border-top pt-3">
            <a href="{{ route('benefits.overpayment_recoveries.index') }}" class="btn btn-secondary fw-bold px-4">
                إلغاء
            </a>
            <button type="submit" id="saveRecoveryBtn" class="btn btn-danger fw-bold px-5 shadow-sm">
                <i class="fas fa-save me-1"></i> فتح وتوثيق ملف الاسترداد
            </button>
        </div>
    </form>
</div>

<script>
    function calculateVariance() {
        const theoretical = parseFloat(document.getElementById('theoreticalEntitlement').value) || 0;
        const actual = parseFloat(document.getElementById('actualDisbursedAmount').value) || 0;
        const diff = Math.round((actual - theoretical) * 100) / 100;

        const overpaymentDisplay = document.getElementById('overpaymentDisplay');
        const varianceNotice = document.getElementById('varianceNotice');
        const submitBtn = document.getElementById('saveRecoveryBtn');

        if (diff > 0) {
            overpaymentDisplay.value = diff.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            varianceNotice.className = 'text-danger fw-bold';
            varianceNotice.textContent = '✅ مبلغ زيادة صحيح قابل للاسترداد: ' + diff.toFixed(2) + ' ج.م';
            submitBtn.disabled = false;
        } else if (diff === 0) {
            overpaymentDisplay.value = '0.00';
            varianceNotice.className = 'text-muted';
            varianceNotice.textContent = 'المبلغ المنصرف مطابق تماماً للمستحق النظري (لا توجد زيادة)';
            submitBtn.disabled = true;
        } else {
            overpaymentDisplay.value = '0.00';
            varianceNotice.className = 'text-warning text-dark fw-bold';
            varianceNotice.textContent = '⚠️ تنبيه: المنصرف أقل من المستحق النظري بمقدار (' + Math.abs(diff).toFixed(2) + ' ج.م) - هذه حالة صرف فروق وليست استرداد زيادة!';
            submitBtn.disabled = true;
        }

        previewInstallmentValue();
    }

    function toggleInstallmentsBox(enabled) {
        document.getElementById('installmentsConfigBox').style.display = enabled ? 'block' : 'none';
        previewInstallmentValue();
    }

    function previewInstallmentValue() {
        const count = parseInt(document.getElementById('installmentCount').value) || 1;
        const theoretical = parseFloat(document.getElementById('theoreticalEntitlement').value) || 0;
        const actual = parseFloat(document.getElementById('actualDisbursedAmount').value) || 0;
        const diff = Math.max(0, actual - theoretical);

        if (count > 0 && diff > 0) {
            const monthly = (diff / count).toFixed(2);
            document.getElementById('approxInstallmentVal').value = monthly;
        } else {
            document.getElementById('approxInstallmentVal').value = '0.00';
        }
    }

    function loadClaimData(claimId) {
        if (!claimId) return;

        const select = document.getElementById('claimSelector');
        const option = select.options[select.selectedIndex];

        document.getElementById('benefitClaimId').value = claimId;
        document.getElementById('memberIdInput').value = option.getAttribute('data-member-id');
        document.getElementById('theoreticalEntitlement').value = option.getAttribute('data-theoretical');
        document.getElementById('actualDisbursedAmount').value = option.getAttribute('data-actual');
        document.getElementById('settlementDate').value = option.getAttribute('data-settlement-date');
        document.getElementById('originalCheckNumber').value = option.getAttribute('data-check-number') || '';
        document.getElementById('originalCheckDate').value = option.getAttribute('data-check-date') || '';
        document.getElementById('functionalSalary').value = option.getAttribute('data-salary') || '';
        document.getElementById('serviceMonths').value = option.getAttribute('data-months') || '';

        // تفاصيل العضو
        document.getElementById('dispMemberName').textContent = option.getAttribute('data-member-name');
        document.getElementById('dispNationalId').textContent = option.getAttribute('data-national-id');
        document.getElementById('dispEmpId').textContent = 'كود: ' + (option.getAttribute('data-emp-id') || '---');
        document.getElementById('memberDetailsBox').style.display = 'block';

        calculateVariance();
    }

    document.addEventListener('DOMContentLoaded', function() {
        calculateVariance();
    });
</script>
@endsection
