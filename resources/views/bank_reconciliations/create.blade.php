@extends('layouts.app')

@section('content')
<div class="container-fluid px-4 mt-4" dir="rtl">
    <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
        <div>
            <h4 class="fw-bold text-dark mb-1"><i class="fas fa-plus-circle text-primary me-2"></i>فتح كشف حساب بنكي جديد</h4>
            <small class="text-muted">تسجيل بيانات كشف حساب البنك الوارد لبدء التسوية الدفترية</small>
        </div>
        <div>
            <a href="{{ route('bank_reconciliations.index') }}" class="btn btn-secondary fw-bold px-4">
                ← الرجوع لقائمة الكشوف
            </a>
        </div>
    </div>

    @if($errors->any())
        <div class="alert alert-danger fw-bold shadow-sm">
            <ul class="mb-0">
                @foreach($errors->all() as $err) <li>{{ $err }}</li> @endforeach
            </ul>
        </div>
    @endif

    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-dark text-white fw-bold py-3">
                    <i class="fas fa-university me-2"></i> البيانات الأساسية لكشف الحساب
                </div>
                <div class="card-body p-4">
                    <form action="{{ route('bank_reconciliations.store') }}" method="POST">
                        @csrf

                        <!-- اختيار البنك -->
                        <div class="mb-3">
                            <label class="form-label fw-bold text-dark">البنك المستهدف <span class="text-danger">*</span></label>
                            <select name="bank_id" class="form-select form-select-lg fw-bold" required>
                                <option value="">-- اختر البنك --</option>
                                @foreach($banks as $b)
                                    <option value="{{ $b->id }}" {{ old('bank_id') == $b->id ? 'selected' : '' }}>
                                        {{ $b->name }} (رقم الحساب: {{ $b->account_number ?? 'غير مسجل' }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <!-- رقم الكشف المرجعي -->
                        <div class="mb-3">
                            <label class="form-label fw-bold text-dark">رقم كشف الحساب / المرجع البنكي (اختياري)</label>
                            <input type="text" name="statement_number" class="form-control" value="{{ old('statement_number') }}" placeholder="اتركه فارغاً ليقوم النظام بتوليد رقم تلقائي">
                        </div>

                        <!-- فترة الكشف -->
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-dark">تاريخ بداية الكشف <span class="text-danger">*</span></label>
                                <input type="date" name="start_date" class="form-control" value="{{ old('start_date', date('Y-m-01')) }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-dark">تاريخ نهاية الكشف <span class="text-danger">*</span></label>
                                <input type="date" name="end_date" class="form-control" value="{{ old('end_date', date('Y-m-t')) }}" required>
                            </div>
                        </div>

                        <!-- الأرصدة البنكية -->
                        <div class="row g-3 mb-4 p-3 bg-light rounded border">
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-primary">الرصيد الافتتاحي في الكشف (ج.م) <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" name="opening_balance" class="form-control form-control-lg fw-bold" value="{{ old('opening_balance', '0.00') }}" required>
                                <small class="text-muted">الرصيد في تاريخ بداية الكشف</small>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-success">الرصيد الختامي في الكشف (ج.م) <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" name="closing_balance" class="form-control form-control-lg fw-bold" value="{{ old('closing_balance', '0.00') }}" required>
                                <small class="text-muted">الرصيد النهائي المسجل في كشف البنك</small>
                            </div>
                        </div>

                        <!-- ملاحظات إضافية -->
                        <div class="mb-4">
                            <label class="form-label fw-bold text-muted">ملاحظات / وصف الفترة</label>
                            <textarea name="notes" class="form-control" rows="2" placeholder="اكتب أي ملاحظات تتعلق بهذا الكشف...">{{ old('notes') }}</textarea>
                        </div>

                        <button type="submit" class="btn btn-primary btn-lg w-100 fw-bold shadow-sm">
                            <i class="fas fa-check-circle me-1"></i> فتح الكشف والانتقال لمساحة المطابقة
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection