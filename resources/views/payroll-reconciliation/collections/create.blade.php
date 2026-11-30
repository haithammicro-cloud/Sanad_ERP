@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4 pb-2 border-bottom flex-wrap gap-2">
    <div>
        <h3 class="fw-bold text-dark mb-1">📝 تسجيل سند قبض تحصيل عجز رواتب (حساب 1205)</h3>
        <p class="text-muted mb-0">توثيق توريد وسداد مبالغ العجز في استقطاعات الرواتب مع إصدار سند قبض وقيد مزدوج متزن (G5A-02)</p>
    </div>
    <div>
        <a href="{{ route('payroll_reconciliation.collections.index') }}" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-right me-1"></i> العودة لسجل التحصيلات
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
                    <i class="fas fa-hand-holding-usd text-success me-1"></i> بيانات تحصيل وسداد العجز
                </span>
            </div>
            <div class="card-body p-4">
                <form action="{{ route('payroll_reconciliation.collections.store') }}" method="POST">
                    @csrf

                    <div class="alert alert-warning py-2 small mb-3">
                        <i class="fas fa-exclamation-triangle me-1"></i> إجمالي رصيد العجز المستحق حالياً: <strong>{{ number_format($balance, 2) }} ج.م</strong> (حساب وسيط 1205).
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold small">جهة أو صفة السداد <span class="text-danger">*</span></label>
                            <select name="payer_type" id="payer_type" class="form-select form-select-sm" required onchange="togglePayer(this.value)">
                                <option value="member" {{ old('payer_type') === 'member' ? 'selected' : '' }}>عضو بالصندوق (سداد فردي)</option>
                                <option value="employer" {{ old('payer_type') === 'employer' ? 'selected' : '' }}>جهة العمل / الشؤون المالية (توريد جماعي)</option>
                                <option value="other" {{ old('payer_type') === 'other' ? 'selected' : '' }}>أخرى</option>
                            </select>
                        </div>

                        <div class="col-md-6" id="member_select_container">
                            <label class="form-label fw-bold small">اختر العضو المسدد</label>
                            <select name="member_id" id="member_id" class="form-select form-select-sm select2" onchange="syncPayerName(this)">
                                <option value="">-- اختر العضو --</option>
                                @foreach($members as $m)
                                    <option value="{{ $m->id }}" data-name="{{ $m->name }}" {{ old('member_id') == $m->id ? 'selected' : '' }}>
                                        {{ $m->name }} ({{ $m->national_id }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold small">اسم المسدد / المورد <span class="text-danger">*</span></label>
                            <input type="text" name="payer_name" id="payer_name" class="form-control form-control-sm" value="{{ old('payer_name') }}" required placeholder="اسم الشخص أو الإدارة المسددة">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold small">المبلغ المحصل (ج.م) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" name="amount" class="form-control form-control-sm font-monospace" value="{{ old('amount') }}" required min="0.01" placeholder="0.00">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold small">طريقة التحصيل <span class="text-danger">*</span></label>
                            <select name="payment_method" class="form-select form-select-sm" required>
                                @include('partials.payment_method_options', ['selectedCode' => old('payment_method', 'cash'), 'showAccount' => true])
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold small">تاريخ التحصيل والتوريد <span class="text-danger">*</span></label>
                            <input type="date" name="collection_date" class="form-control form-control-sm" value="{{ old('collection_date', date('Y-m-d')) }}" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold small">رقم إيصال السداد الورقي / البنكي (إن وجد)</label>
                            <input type="text" name="receipt_number" class="form-control form-control-sm" value="{{ old('receipt_number') }}" placeholder="رقم الإيصال أو التحويل...">
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-bold small">البيان والملاحظات التفصيلية <span class="text-danger">*</span></label>
                            <textarea name="notes" class="form-control form-control-sm" rows="3" required placeholder="بيان شهر وسنة العجز المسدد ورقم كشف الاستقطاعات أو الدفعة...">{{ old('notes') }}</textarea>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                        <a href="{{ route('payroll_reconciliation.collections.index') }}" class="btn btn-light btn-sm">إلغاء</a>
                        <button type="submit" class="btn btn-success btn-sm fw-bold px-4" onclick="return confirm('هل أنت متأكد من صحة بيانات سند القبض وتوليد القيد المالي؟');">
                            <i class="fas fa-check-circle me-1"></i> حفظ وتوليد سند القبض
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function togglePayer(type) {
    var container = document.getElementById('member_select_container');
    if (type !== 'member') {
        container.style.display = 'none';
        document.getElementById('member_id').value = '';
    } else {
        container.style.display = 'block';
    }
}

function syncPayerName(select) {
    var selectedOption = select.options[select.selectedIndex];
    var name = selectedOption.getAttribute('data-name');
    if (name) {
        document.getElementById('payer_name').value = name;
    }
}
</script>
@endsection
