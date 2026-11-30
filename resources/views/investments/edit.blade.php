@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4 pb-2 border-bottom">
    <h3 class="fw-bold text-dark mb-1">✏️ تعديل بيانات الاستثمار</h3>
    <a href="{{ route('investments.index') }}" class="btn btn-outline-secondary fw-bold">رجوع للقائمة</a>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-4">
        <form action="{{ route('investments.update', $investment->id) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="row mb-3">
                <div class="col-md-6">
                    <label class="form-label fw-bold">اسم الوعاء / الاستثمار <span class="text-danger">*</span></label>
                    <input type="text" name="title" class="form-control" value="{{ old('title', $investment->title) }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-bold">نوع الاستثمار <span class="text-danger">*</span></label>
                    <select name="type" class="form-select" required>
                        <option value="bank_deposit" {{ $investment->type == 'bank_deposit' ? 'selected' : '' }}>ودائع وشهادات بنكية</option>
                        <option value="treasury_bills" {{ $investment->type == 'treasury_bills' ? 'selected' : '' }}>أذونات وسندات خزانة</option>
                        <option value="stocks" {{ $investment->type == 'stocks' ? 'selected' : '' }}>أسهم بالبورصة</option>
                        <option value="real_estate" {{ $investment->type == 'real_estate' ? 'selected' : '' }}>عقارات ومباني</option>
                        <option value="funds" {{ $investment->type == 'funds' ? 'selected' : '' }}>وثائق صناديق استثمار</option>
                        <option value="other" {{ $investment->type == 'other' ? 'selected' : '' }}>أخرى</option>
                    </select>
                </div>
            </div>

            <div class="row mb-3">
                <div class="col-md-6">
                    <label class="form-label fw-bold">نسبة العائد السنوي المتوقع (%) <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" min="0" name="annual_return_rate" class="form-control" value="{{ old('annual_return_rate', $investment->annual_return_rate) }}" required>
                </div>
                <div class="col-md-6">
                    <select name="bank_id" class="form-select" required>
                        <option value="">-- اختر البنك / الجهة المرتبطة --</option>
                        @foreach(\App\Models\Bank::all() as $bank)
                            <option value="{{ $bank->id }}" {{ isset($investment) && $investment->bank_id == $bank->id ? 'selected' : '' }}>
                                {{ $bank->name }} (فرع {{ $bank->branch }})
                            </option>
                        @endforeach
                    </select>
                    <input type="text" name="manager_name" class="form-control" value="{{ old('manager_name', $investment->manager_name) }}">
                </div>
            </div>

            <div class="row mb-3">
                <div class="col-md-6">
                    <label class="form-label fw-bold text-muted">تاريخ الاستحقاق / الانتهاء</label>
                    <input type="date" name="maturity_date" class="form-control" value="{{ old('maturity_date', $investment->maturity_date ? $investment->maturity_date->format('Y-m-d') : '') }}">
                </div>
            </div>

            <hr class="my-4">
            
            <div class="alert alert-warning fw-bold">
                🔒 تنبيه محاسبي: لا يمكن تعديل (رأس المال الأصلي) أو (تاريخ البدء) من هذه الشاشة للحفاظ على سلامة القيد المحاسبي الأصلي الذي تم إصداره مسبقاً.
            </div>

            <div class="text-start mt-4">
                <button type="submit" class="btn btn-primary fw-bold px-5">حفظ التعديلات</button>
            </div>
        </form>
    </div>
</div>
@endsection