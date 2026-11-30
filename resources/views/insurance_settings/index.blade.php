@extends('layouts.app')

@section('content')
<div class="row mb-4">
    <div class="col-md-12">
        <h1 class="h3">إعدادات الميزة التأمينية والشرائح العمرية</h1>
        <p class="text-muted">إدارة نسب الاستحقاق والخصم بناءً على الفئات العمرية لأعضاء الصندوق</p>
    </div>
</div>

@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

<div class="row g-4">
    <!-- نموذج الإضافة -->
    <div class="col-md-4">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h5 class="card-title mb-3">إضافة شريحة عمرية جديدة</h5>
                <form action="{{ route('insurance.settings.store') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label for="category_name" class="form-label">اسم الفئة / الشريحة</label>
                        <input type="text" name="category_name" id="category_name" class="form-control" placeholder="مثال: أقل من 30 سنة" required value="{{ old('category_name') }}">
                    </div>
                    <div class="mb-3">
                        <label for="age_from" class="form-label">من عمر</label>
                        <input type="number" name="age_from" id="age_from" class="form-control" required min="0" value="{{ old('age_from') }}">
                    </div>
                    <div class="mb-3">
                        <label for="age_to" class="form-label">إلى عمر</label>
                        <input type="number" name="age_to" id="age_to" class="form-control" required min="0" value="{{ old('age_to') }}">
                    </div>
                    <div class="mb-3">
                        <label for="discount_rate" class="form-label">معامل الاستحقاق / النسبة (مثل 1.00 أو 0.95)</label>
                        <input type="number" step="0.01" name="discount_rate" id="discount_rate" class="form-control" required min="0" max="2" value="{{ old('discount_rate', 1.00) }}">
                    </div>
                    <button type="submit" class="btn btn-primary w-100">حفظ الشريحة</button>
                </form>
            </div>
        </div>
    </div>

    <!-- جدول عرض الشرائح -->
    <div class="col-md-8">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h5 class="card-title mb-3">الشرائح الحالية</h5>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>اسم الفئة</th>
                                <th>الفئة العمرية</th>
                                <th>معامل النسبة</th>
                                <th>الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($settings as $setting)
                                <tr>
                                    <td class="fw-bold">{{ $setting->category_name }}</td>
                                    <td>من {{ $setting->age_from }} إلى {{ $setting->age_to }} سنة</td>
                                    <td><span class="badge bg-success">{{ $setting->discount_rate }}</span></td>
                                    <td>
                                        <form action="{{ route('insurance.settings.destroy', $setting->id) }}" method="POST" onsubmit="return confirm('هل أنت متأكد من الحذف؟');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">حذف</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">لا توجد شرائح مضافة حتى الآن.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection