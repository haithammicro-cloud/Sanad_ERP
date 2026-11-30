@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4 pb-2 border-bottom flex-wrap gap-2">
    <div>
        <h3 class="fw-bold text-dark mb-1">📝 إصدار سند صرف استرداد أمانات وزيادات (حساب 2205)</h3>
        <p class="text-muted mb-0">توثيق رد المبالغ الزائدة أو المحصلة بالخطأ مع إنشاء سند صرف وقيد مزدوج متزن (G5A-01)</p>
    </div>
    <div>
        <a href="{{ route('payroll_reconciliation.refunds.index') }}" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-right me-1"></i> العودة لسجل الاستردادات
        </a>
    </div>
</div>

@if($errors->any())
    <div class="alert alert-danger shadow-sm mb-3">
        <ul class="mb-0">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-light py-3 border-bottom">
                <span class="fw-bold text-dark">
                    <i class="fas fa-file-invoice-dollar text-primary me-1"></i> بيانات استرداد وصرف الأمانات
                </span>
            </div>
            <div class="card-body p-4">
                <form action="{{ route('payroll_reconciliation.refunds.store') }}" method="POST">
                    @csrf

                    <div class="alert alert-info py-2 small mb-3">
                        <i class="fas fa-info-circle me-1"></i> رصيد الأمانات المتاح للصرف حالياً: <strong>{{ number_format($balance, 2) }} ج.م</strong> (حساب وسيط 2205).
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold small">صفة المستفيد <span class="text-danger">*</span></label>
                            <select name="beneficiary_type" id="beneficiary_type" class="form-select form-select-sm" required onchange="toggleBeneficiary(this.value)">
                                <option value="member" {{ old('beneficiary_type') === 'member' ? 'selected' : '' }}>عضو بالصندوق</option>
                                <option value="non_member" {{ old('beneficiary_type') === 'non_member' ? 'selected' : '' }}>جهة خارجية / غير عضو</option>
                            </select>
                        </div>

                        <div class="col-md-6" id="member_select_container">
                            <label class="form-label fw-bold small">اختر العضو المستفيد</label>
                            <select name="member_id" id="member_id" class="form-select form-select-sm select2" onchange="syncMemberName(this)">
                                <option value="">-- اختر العضو --</option>
                                @foreach($members as $m)
                                    <option value="{{ $m->id }}" data-name="{{ $m->name }}" {{ old('member_id') == $m->id ? 'selected' : '' }}>
                                        {{ $m->name }} ({{ $m->national_id }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold small">اسم المستفيد للصرف <span class="text-danger">*</span></label>
                            <input type="text" name="beneficiary_name" id="beneficiary_name" class="form-control form-control-sm" value="{{ old('beneficiary_name') }}" required placeholder="اسم الشخص أو الجهة المستحقة">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold small">المبلغ المطلوب صرفه (ج.م) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" name="amount" class="form-control form-control-sm font-monospace" value="{{ old('amount') }}" required min="0.01" placeholder="0.00">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold small">طريقة الصرف <span class="text-danger">*</span></label>
                            <select name="payment_method" id="refund_payment_method" class="form-select form-select-sm fw-bold" required onchange="toggleRefundPaymentMethod(this.value)">
                                @include('partials.payment_method_options', ['selectedCode' => old('payment_method', 'cheque'), 'showAccount' => true])
                            </select>
                        </div>

                        <div class="col-md-6" id="refund_checkbook_container">
                            <label class="form-label fw-bold small">دفتر الشيكات النشط <span class="text-danger">*</span></label>
                            <select name="checkbook_id" id="refund_checkbook_id" class="form-select form-select-sm fw-bold" onchange="updateRefundCheckDisplay(this)">
                                @foreach($checkbooks as $cb)
                                    @php
                                        $nextChk = $cb->next_check_number ?? 'غير متاح';
                                        $availCount = $cb->available_checks_count;
                                    @endphp
                                    <option value="{{ $cb->id }}"
                                        data-next-check="{{ $nextChk }}"
                                        data-bank="{{ $cb->bank->name ?? '---' }}"
                                        data-book="{{ $cb->book_number }}"
                                        data-avail="{{ $availCount }}">
                                        دفتر {{ $cb->book_number }} - {{ $cb->bank->name ?? '---' }} (الشيك التالي: {{ $nextChk }} | المتاح: {{ $availCount }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <!-- كارت تنبيهي بارز لإظهار رقم الشيك الصادر لرد الأمانات -->
                        <div class="col-12" id="refund_check_card_wrapper">
                            <div class="card border-primary border-2 bg-primary bg-opacity-10 p-3 shadow-sm rounded-3">
                                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                                    <div>
                                        <span class="badge bg-primary fs-6 px-2 py-1 mb-1 shadow-sm">
                                            <i class="fas fa-barcode me-1"></i> رقم الشيك التالي المسلسل الصادر لاسترداد الأمانات
                                        </span>
                                        <h3 class="fw-bold font-monospace text-primary mb-0" id="refundCheckNumber">---</h3>
                                    </div>
                                    <div class="text-end small">
                                        <div class="text-dark fw-bold" id="refundCheckBank">البنك: ---</div>
                                        <div class="text-muted" id="refundCheckBook">الدفتر: ---</div>
                                        <div class="text-success fw-bold" id="refundCheckAvail">المتاح: ---</div>
                                    </div>
                                </div>

                                <!-- اختيار رقم الشيك يدوياً أو من القائمة -->
                                @if(fund_rule('enable_manual_check_selection', true))
                                <div class="row g-2 mt-2 pt-2 border-top border-primary border-opacity-25 align-items-center" id="refundManualCheckRow">
                                    <div class="col-md-6">
                                        <label class="form-label small fw-bold text-dark mb-1">
                                            <i class="fas fa-list-ol me-1 text-primary"></i> اختيار الشيك من الدفتر:
                                        </label>
                                        <select name="check_number" id="refundCheckSelect" class="form-select form-select-sm fw-bold font-monospace text-primary" onchange="syncManualRefundCheck(this.value)">
                                            <option value="">-- جاري التحميل... --</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-bold text-dark mb-1">
                                            <i class="fas fa-keyboard me-1 text-success"></i> أو كتابة الرقم يدوياً:
                                        </label>
                                        <input type="text" name="manual_check_number" id="refundManualCheck" class="form-control form-control-sm font-monospace fw-bold" placeholder="مثال: 12345" oninput="syncRefundSelectFromManual(this.value)">
                                    </div>
                                </div>
                                @else
                                <div class="mt-2 pt-2 border-top border-primary border-opacity-25 text-muted small">
                                    <i class="fas fa-lock me-1"></i> <span class="badge bg-secondary">تسلسل آلي إلزامي وفق سياسة الصندوق</span>
                                </div>
                                @endif

                                <div class="text-danger fw-bold small mt-2 pt-1 border-top border-primary border-opacity-25">
                                    <i class="fas fa-exclamation-triangle me-1"></i> تنبيه رقابي للمتابعة والمراقبة: يرجى كتابة هذا الرقم الفعلي على أصل الشيك الورقي قبل الصرف لضمان التطابق التام.
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold small">تاريخ الصرف <span class="text-danger">*</span></label>
                            <input type="date" name="refund_date" class="form-control form-control-sm" value="{{ old('refund_date', date('Y-m-d')) }}" required>
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-bold small">أسباب الصرف والبيان التفصيلي <span class="text-danger">*</span></label>
                            <textarea name="notes" class="form-control form-control-sm" rows="3" required placeholder="بيان سبب رد المبالغ ورقم كشف الاستقطاعات أو الدفعة المسترد منها...">{{ old('notes') }}</textarea>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                        <a href="{{ route('payroll_reconciliation.refunds.index') }}" class="btn btn-light btn-sm">إلغاء</a>
                        <button type="submit" class="btn btn-primary btn-sm fw-bold px-4" onclick="return confirm('هل أنت متأكد من صحة بيانات سند الصرف وتوليد القيد المالي؟');">
                            <i class="fas fa-check-circle me-1"></i> حفظ وإصدار سند الصرف
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function toggleBeneficiary(type) {
    var container = document.getElementById('member_select_container');
    if (type === 'non_member') {
        container.style.display = 'none';
        document.getElementById('member_id').value = '';
    } else {
        container.style.display = 'block';
    }
}

function syncMemberName(select) {
    var selectedOption = select.options[select.selectedIndex];
    var name = selectedOption.getAttribute('data-name');
    if (name) {
        document.getElementById('beneficiary_name').value = name;
    }
}

function toggleRefundPaymentMethod(method) {
    const cbContainer = document.getElementById('refund_checkbook_container');
    const cardWrapper = document.getElementById('refund_check_card_wrapper');
    const select = document.getElementById('refund_checkbook_id');
    if (method === 'cheque') {
        if (cbContainer) cbContainer.style.display = 'block';
        if (cardWrapper) cardWrapper.style.display = 'block';
        if (select) {
            select.required = true;
            updateRefundCheckDisplay(select);
        }
    } else {
        if (cbContainer) cbContainer.style.display = 'none';
        if (cardWrapper) cardWrapper.style.display = 'none';
        if (select) select.required = false;
    }
}

function updateRefundCheckDisplay(select) {
    const opt = select.options[select.selectedIndex];
    if (!opt || !opt.value) return;

    const nextCheck = opt.getAttribute('data-next-check') || '---';
    const bank = opt.getAttribute('data-bank') || '---';
    const book = opt.getAttribute('data-book') || '---';
    const avail = opt.getAttribute('data-avail') || '0';

    const numEl = document.getElementById('refundCheckNumber');
    const bankEl = document.getElementById('refundCheckBank');
    const bookEl = document.getElementById('refundCheckBook');
    const availEl = document.getElementById('refundCheckAvail');

    if (numEl) numEl.textContent = nextCheck;
    if (bankEl) bankEl.textContent = 'البنك: ' + bank;
    if (bookEl) bookEl.textContent = 'الدفتر: ' + book;
    if (availEl) availEl.textContent = 'المتاح: ' + avail + ' شيك';

    const bookId = select.value;
    if (bookId) {
        fetch(`/checkbooks/${bookId}/next-check-number?limit=100`)
            .then(r => r.json())
            .then(data => {
                const checkSelect = document.getElementById('refundCheckSelect');
                const manualRow = document.getElementById('refundManualCheckRow');
                if (data.is_manual_enabled === false) {
                    if (manualRow) manualRow.style.display = 'none';
                } else {
                    if (manualRow) manualRow.style.display = '';
                }
                if (checkSelect && data.available_checks) {
                    checkSelect.innerHTML = '';
                    data.available_checks.forEach((chk, idx) => {
                        const option = document.createElement('option');
                        option.value = chk.check_number;
                        option.textContent = `شيك رقم (${chk.check_number})${idx === 0 ? ' [التالي تلقائياً]' : ''}`;
                        checkSelect.appendChild(option);
                    });
                    if (checkSelect.options.length > 0) {
                        checkSelect.selectedIndex = 0;
                        syncManualRefundCheck(checkSelect.value);
                    }
                }
            })
            .catch(() => {});
    }
}

function syncManualRefundCheck(val) {
    const manualInput = document.getElementById('refundManualCheck');
    const numEl = document.getElementById('refundCheckNumber');
    if (manualInput) manualInput.value = val;
    if (numEl && val) numEl.textContent = val;
}

function syncRefundSelectFromManual(val) {
    const checkSelect = document.getElementById('refundCheckSelect');
    const numEl = document.getElementById('refundCheckNumber');
    if (checkSelect && val) {
        for (let i = 0; i < checkSelect.options.length; i++) {
            if (checkSelect.options[i].value === val.trim()) {
                checkSelect.selectedIndex = i;
                break;
            }
        }
    }
    if (numEl && val) numEl.textContent = val;
}

document.addEventListener('DOMContentLoaded', function() {
    const payMethod = document.getElementById('refund_payment_method');
    if (payMethod) toggleRefundPaymentMethod(payMethod.value);
});
</script>
@endsection
