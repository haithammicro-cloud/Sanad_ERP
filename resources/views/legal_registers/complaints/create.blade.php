@extends('layouts.app')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card shadow-sm border-0">
            <div class="card-header fw-bold">تسجيل شكوى جديدة</div>
            <div class="card-body">
                <form action="{{ route('complaints.store') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label fw-bold">العضو مقدم الشكوى (إن كان عضواً بالنظام)</label>
                        <select name="member_id" class="form-control select2">
                            <option value="">-- اختر العضو (اختياري) --</option>
                            @foreach($members as $member)
                                <option value="{{ $member->id }}">{{ $member->name }} ({{ $member->member_number ?? $member->id }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">أو اسم المشتكي الخارجي</label>
                        <input type="text" name="complainant_name" class="form-control" placeholder="اسم الشخص إذا لم يكن مسجلاً بالأعضاء">
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">موضوع الشكوى</label>
                        <input type="text" name="subject" class="form-control" required placeholder="عنوان مختصر للشكوى">
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">تفاصيل الشكوى</label>
                        <textarea name="details" class="form-control" rows="4" required placeholder="اكتب تفاصيل الشكوى بوضوح..."></textarea>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">تاريخ التقديم</label>
                            <input type="date" name="submission_date" class="form-control" required value="{{ date('Y-m-d') }}">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">حالة الشكوى</label>
                            <select name="status" class="form-control" required>
                                <option value="new">جديدة</option>
                                <option value="under_investigation">قيد التحقيق</option>
                                <option value="resolved">تم الحل</option>
                                <option value="closed">مغلقة</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">نتائج التحقيق / ملاحظات الحل</label>
                        <textarea name="resolution_notes" class="form-control" rows="2" placeholder="ما تم التوصل إليه..."></textarea>
                    </div>

                    <div class="d-flex justify-content-between">
                        <button type="submit" class="btn btn-success px-4 fw-bold">حفظ الشكوى</button>
                        <a href="{{ route('complaints.index') }}" class="btn btn-secondary">إلغاء</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection