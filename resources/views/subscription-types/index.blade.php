@extends('layouts.app')

@section('content')
<div class="container-fluid px-4">
    <div class="mb-4 border-bottom pb-3 d-flex justify-content-between align-items-center">
        <div>
            <h2 class="fw-bold text-dark">أنواع وبنود الاشتراكات الشهرية</h2>
            <p class="text-muted">إدارة أنواع الاشتراكات وبنودها الفرعية</p>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="row">
        <!-- نموذج الإضافة -->
        <div class="col-md-4 mb-4">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white fw-bold">➕ إضافة نوع اشتراك رئيسي</div>
                <div class="card-body">
                    <form action="{{ route('subscription.types.store') }}" method="POST">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label fw-bold">اسم نوع الاشتراك (عربي)</label>
                            <input type="text" name="name" class="form-control" placeholder="مثال: اشتراك شهري أساسي" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">الاسم بالإنجليزية (اختياري)</label>
                            <input type="text" name="name_en" class="form-control" placeholder="مثال: Basic Monthly Subscription">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">نسبة الخصم % (اختياري)</label>
                            <input type="number" step="0.01" min="0" max="100" name="discount_percentage" class="form-control" placeholder="0.00">
                        </div>
                        <button type="submit" class="btn btn-primary w-100">إضافة النوع</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- جدول الاستعراض والتعديل -->
        <div class="col-md-8">
            <div class="card shadow-sm">
                <div class="card-header bg-dark text-white fw-bold">سجل أنواع الاشتراكات</div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped mb-0 text-center align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>#</th>
                                    <th>نوع الاشتراك (عربي)</th>
                                    <th>الاسم بالإنجليزية</th>
                                    <th>الخصم %</th>
                                    <th>البنود الفرعية</th>
                                    <th>الإجراءات</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($types as $type)
                                <tr>
                                    <td class="fw-bold">{{ $loop->iteration }}</td>
                                    
                                    <!-- تعديل اسم وبيانات النوع -->
                                    <td>
                                        <form id="edit-type-{{ $type->id }}" action="{{ route('subscription.types.update', $type->id) }}" method="POST">
                                            @csrf
                                            @method('PUT')
                                        </form>
                                        <input form="edit-type-{{ $type->id }}" type="text" name="name" value="{{ $type->name }}" class="form-control form-control-sm text-center fw-bold text-primary" required>
                                    </td>
                                    <td>
                                        <input form="edit-type-{{ $type->id }}" type="text" name="name_en" value="{{ $type->name_en }}" class="form-control form-control-sm text-center" placeholder="-">
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center justify-content-center gap-1">
                                            <input form="edit-type-{{ $type->id }}" type="number" step="0.01" min="0" max="100" name="discount_percentage" value="{{ $type->discount_percentage }}" class="form-control form-control-sm text-center" style="max-width: 75px;" placeholder="%">
                                            <button form="edit-type-{{ $type->id }}" type="submit" class="btn btn-sm btn-success px-2" title="حفظ التعديل">💾</button>
                                        </div>
                                    </td>

                                    <!-- زر فتح شاشة البنود -->
                                    <td>
                                        <button class="btn btn-sm btn-info fw-bold text-dark" data-bs-toggle="modal" data-bs-target="#detailsModal{{ $type->id }}">
                                            📋 إدارة البنود ({{ $type->details->count() }})
                                        </button>
                                    </td>

                                    <!-- زر حذف النوع -->
                                    <td>
                                        <form action="{{ route('subscription.types.destroy', $type->id) }}" method="POST" onsubmit="return confirm('تأكيد الحذف؟');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-danger px-3">🗑️ حذف</button>
                                        </form>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="6" class="text-muted py-4">لا توجد أنواع اشتراكات مسجلة حالياً.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- النوافذ المنبثقة لإدارة البنود (تم فصلها خارج الجدول للحفاظ على التنسيق) -->
@foreach($types as $type)
<div class="modal fade" id="detailsModal{{ $type->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-secondary text-white">
                <h5 class="modal-title fw-bold">بنود الاشتراك: {{ $type->name }}</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <!-- إضافة بند جديد -->
                <form action="{{ route('subscription.details.store', $type->id) }}" method="POST" class="mb-4">
                    @csrf
                    <div class="row g-2">
                        <div class="col-md-6">
                            <input type="text" name="name" class="form-control" placeholder="اسم البند (عربي)" required>
                        </div>
                        <div class="col-md-4">
                            <input type="text" name="name_en" class="form-control" placeholder="English name (optional)">
                        </div>
                        <div class="col-md-2">
                            <button class="btn btn-primary w-100" type="submit">➕ إضافة</button>
                        </div>
                    </div>
                </form>

                <!-- جدول البنود المسجلة -->
                <table class="table table-bordered text-center align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>اسم البند (عربي)</th>
                            <th>الاسم بالإنجليزية</th>
                            <th style="width: 140px;">الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($type->details as $detail)
                        <tr>
                            <td>
                                <form id="edit-detail-{{ $detail->id }}" action="{{ route('subscription.details.update', $detail->id) }}" method="POST">
                                    @csrf
                                    @method('PUT')
                                </form>
                                <input form="edit-detail-{{ $detail->id }}" type="text" name="name" value="{{ $detail->name }}" class="form-control form-control-sm text-center fw-bold" required>
                            </td>
                            <td>
                                <input form="edit-detail-{{ $detail->id }}" type="text" name="name_en" value="{{ $detail->name_en }}" class="form-control form-control-sm text-center" placeholder="-">
                            </td>
                            <td>
                                <div class="d-flex gap-1 justify-content-center">
                                    <button form="edit-detail-{{ $detail->id }}" type="submit" class="btn btn-sm btn-success px-2" title="حفظ التعديل">💾</button>
                                    <form action="{{ route('subscription.details.destroy', $detail->id) }}" method="POST" onsubmit="return confirm('هل أنت متأكد من حذف هذا البند؟');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger px-2" title="حذف البند">🗑️</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="3" class="text-muted">لا توجد بنود مسجلة لهذا الاشتراك.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إغلاق</button>
            </div>
        </div>
    </div>
</div>
@endforeach

@endsection