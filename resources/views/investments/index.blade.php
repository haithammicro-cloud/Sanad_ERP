@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4 pb-2 border-bottom">
    <div>
        <h3 class="fw-bold text-dark mb-1">📈 إدارة الاستثمارات وعوائد الصندوق</h3>
        <p class="text-muted mb-0">متابعة الأصول الاستثمارية وقنوات توظيف الأموال</p>
    </div>
    <a href="{{ route('investments.create') }}" class="btn btn-primary fw-bold px-4">+ إضافة استثمار جديد</a>
</div>

<!-- عرض رسائل النجاح أو الأخطاء (مثل خطأ تكرار التحصيل) -->
@if(session('success'))
    <div class="alert alert-success fw-bold">{{ session('success') }}</div>
@endif

@if($errors->any())
    <div class="alert alert-danger fw-bold">
        <ul class="mb-0">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<!-- بطاقات ملخص إحصائي -->
<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="card border-0 shadow-sm p-3 bg-white">
            <span class="text-muted">إجمالي رأس المال المستثمر</span>
            <h3 class="fw-bold text-primary mt-1">{{ number_format($totalCapital, 2) }} ج.م</h3>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card border-0 shadow-sm p-3 bg-white">
            <span class="text-muted">إجمالي القيمة الحالية للأصول</span>
            <h3 class="fw-bold text-success mt-1">{{ number_format($totalCurrentValue, 2) }} ج.م</h3>
        </div>
    </div>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover table-striped align-middle mb-0 text-center">
                <thead class="table-dark">
                    <tr>
                        <th>اسم الاستثمار / الوعاء</th>
                        <th>نوع الوعاء</th>
                        <th>رأس المال (ج.م)</th>
                        <th>القيمة الحالية (ج.م)</th>
                        <th>العائد %</th>
                        <th>الجهة / البنك</th>
                        <th>تاريخ البدء</th>
                        <th>الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($investments as $inv)
                    <tr>
                        <td class="fw-bold text-start pe-3">{{ $inv->title }}</td>
                        <td>
                            <span class="badge bg-secondary">
                                @switch($inv->type)
                                    @case('bank_deposit') ودائع وشهادات @break
                                    @case('treasury_bills') أذونات خزانة @break
                                    @case('stocks') أسهم بورصة @break
                                    @case('real_estate') عقارات مشهرة @break
                                    @case('funds') وثائق صناديق @break
                                    @default استثمار أخرى
                                @endswitch
                            </span>
                        </td>
                        <td class="fw-bold">{{ number_format($inv->capital, 2) }}</td>
                        <td class="fw-bold text-success">{{ number_format($inv->current_value, 2) }}</td>
                        <td><span class="badge bg-info text-dark fw-bold">{{ $inv->annual_return_rate }}%</span></td>
                        <td class="fw-bold text-primary">{{ $inv->bank?->name ?? '---' }}</td>
                        <td>{{ $inv->start_date->format('Y-m-d') }}</td>
                        <td>
                            <div class="d-flex justify-content-center gap-1">
                                <!-- زر تحصيل العائد -->
                                <button type="button" class="btn btn-sm btn-success fw-bold" data-bs-toggle="modal" data-bs-target="#collectModal{{ $inv->id }}">💰 تحصيل</button>
                                
                                <!-- زر التعديل الجديد -->
                                <a href="{{ route('investments.edit', $inv->id) }}" class="btn btn-sm btn-primary fw-bold">✏️ تعديل</a>
                                
                                <!-- زر الحذف -->
                                <form action="{{ route('investments.destroy', $inv->id) }}" method="POST" class="d-inline-block">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-danger fw-bold" onclick="return confirm('هل أنت متأكد من حذف الاستثمار؟')">حذف</button>
                                </form>
                            </div>
                        </td>
                    </tr>

                    <!-- النافذة المنبثقة (Modal) لتحصيل العائد -->
                    <div class="modal fade" id="collectModal{{ $inv->id }}" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <form action="{{ route('investments.collect_return', $inv->id) }}" method="POST">
                                    @csrf
                                    <div class="modal-header bg-success text-white">
                                        <h5 class="modal-title fw-bold">تحصيل أرباح وعوائد استثمار</h5>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <div class="modal-body text-start">
                                        <div class="alert alert-light border shadow-sm text-center mb-3"><strong>{{ $inv->title }}</strong></div>
                                        <div class="mb-3">
                                            <label class="form-label fw-bold">مبلغ العائد المحصل (ج.م) <span class="text-danger">*</span></label>
                                            <input type="number" step="0.01" min="1" name="amount" class="form-control" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label fw-bold">تاريخ إضافة العائد للبنك <span class="text-danger">*</span></label>
                                            <input type="date" name="return_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label fw-bold">ملاحظات التحصيل (اختياري)</label>
                                            <textarea name="notes" class="form-control" rows="2"></textarea>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                                        <button type="submit" class="btn btn-success fw-bold">تأكيد التحصيل</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    <!-- نهاية النافذة -->

                    @empty
                    <tr>
                        <td colspan="7" class="text-muted py-4 fs-5">لا توجد استثمارات مسجلة حالياً.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection