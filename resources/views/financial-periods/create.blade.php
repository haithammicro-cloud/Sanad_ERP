@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4 pb-2 border-bottom flex-wrap gap-2">
    <div>
        <h3 class="fw-bold text-dark mb-1">📅 إضافة فترة مالية سنوية جديدة</h3>
        <p class="text-muted mb-0">إنشاء سنة مالية جديدة مع توثيق قرار القيد الافتتاحي وفق الحوكمة المحاسبية (G6A-02)</p>
    </div>
    <div>
        <a href="{{ route('financial-periods.index') }}" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-right me-1"></i> العودة لقائمة الفترات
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

<form action="{{ route('financial-periods.store') }}" method="POST" class="card border-0 shadow-sm">
    <div class="card-body p-4">
        @csrf
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label fw-bold">السنة المالية <span class="text-danger">*</span></label>
                <input type="number" name="year" class="form-control" value="{{ old('year', now()->year + 1) }}" min="1994" max="2100" required>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-bold">تاريخ البداية <span class="text-danger">*</span></label>
                <input type="date" name="starts_at" class="form-control" value="{{ old('starts_at', (now()->year + 1) . '-01-01') }}" required>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-bold">تاريخ النهاية <span class="text-danger">*</span></label>
                <input type="date" name="ends_at" class="form-control" value="{{ old('ends_at', (now()->year + 1) . '-12-31') }}" required>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-bold">قرار القيد الافتتاحي (G6A-02) <span class="text-danger">*</span></label>
                <select name="opening_balance_decision" class="form-select" required>
                    <option value="">-- اختر قرار القيد الافتتاحي --</option>
                    <option value="carried_forward" {{ old('opening_balance_decision') === 'carried_forward' ? 'selected' : '' }}>ترحيل الأرصدة الافتتاحية تراكمياً من السنة السابقة</option>
                    <option value="zero_balance_initial" {{ old('opening_balance_decision') === 'zero_balance_initial' ? 'selected' : '' }}>بدء السنة برصيد افتتاحي صفري معتمد (صندوق جديد)</option>
                    <option value="opening_entry_pending" {{ old('opening_balance_decision') === 'opening_entry_pending' ? 'selected' : '' }}>تسجيل قيد افتتاحي يدوي لاحقاً قبل بدء العمليات</option>
                </select>
                <small class="text-muted">محدد إلزامي يمنع فتح سنة مالية جديدة بدون إثبات مرجعية القيد الافتتاحي.</small>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-bold">ملاحظات وبيان التأسيس</label>
                <textarea name="notes" class="form-control" rows="2" placeholder="أي ملاحظات إدارية أو قرارات لمجلس الإدارة بشأن السنة المالية...">{{ old('notes') }}</textarea>
            </div>
        </div>
        <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
            <a href="{{ route('financial-periods.index') }}" class="btn btn-light">إلغاء</a>
            <button type="submit" class="btn btn-primary fw-bold px-4">
                <i class="fas fa-save me-1"></i> حفظ وتأسيس الفترة المالية
            </button>
        </div>
    </div>
</form>
@endsection
