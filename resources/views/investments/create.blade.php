@extends('layouts.app')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-primary text-white fw-bold">إضافة أصل استثماري جديد</div>
            <div class="card-body">
                <form action="{{ route('investments.store') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label fw-bold">اسم الاستثمار / الوعاء</label>
                        <input type="text" name="title" class="form-control" placeholder="مثال: شهادة ادخار ذات عائد سنوي 20%" required>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">نوع الوعاء الاستثماري</label>
                            <select name="type" class="form-select" required>
                                <option value="bank_deposit">ودائع مصرفية وشهادات ادخار</option>
                                <option value="treasury_bills">أذونات وسندات خزانة حكومية</option>
                                <option value="stocks">أسهم متداولة في البورصة</option>
                                <option value="real_estate">تملك عقارات</option>
                                <option value="funds">وثائق صناديق استثمار</option>
                                <option value="other">استثمارات أخرى</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">نسبة العائد السنوي المتوقع (%)</label>
                            <input type="number" step="0.01" name="annual_return_rate" class="form-control" placeholder="15.00" required>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">رأس المال المستثمر (ج.م)</label>
                            <input type="number" step="0.01" name="capital" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">القيمة الحالية للأصل (ج.م)</label>
                            <input type="number" step="0.01" name="current_value" class="form-control" required>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">تاريخ البدء</label>
                            <input type="date" name="start_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">تاريخ الاستحقاق (اختياري)</label>
                            <input type="date" name="maturity_date" class="form-control">
                        </div>
                    </div>

                    <div class="mb-3">
                        <select name="bank_id" class="form-select" required>
                            <option value="">-- اختر البنك / الجهة المرتبطة --</option>
                            @foreach(\App\Models\Bank::all() as $bank)
                                <option value="{{ $bank->id }}" {{ isset($investment) && $investment->bank_id == $bank->id ? 'selected' : '' }}>
                                    {{ $bank->name }} (فرع {{ $bank->branch }})
                                </option>
                            @endforeach
                        </select>
                        <input type="text" name="manager_name" class="form-control" placeholder="اسم البنك أو شركة إدارة المحافظ المرخصة">
                    </div>

                    <div class="d-flex justify-content-between mt-4">
                        <button type="submit" class="btn btn-success px-4 fw-bold">حفظ الاستثمار</button>
                        <a href="{{ route('investments.index') }}" class="btn btn-secondary">إلغاء</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection