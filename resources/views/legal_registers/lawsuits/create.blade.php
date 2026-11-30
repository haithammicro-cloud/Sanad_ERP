@extends('layouts.app')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card shadow-sm border-0">
            <div class="card-header fw-bold">تسجيل دعوى قضائية جديدة</div>
            <div class="card-body">
                <form action="{{ route('lawsuits.store') }}" method="POST">
                    @csrf
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">رقم الدعوى / القضية</label>
                            <input type="text" name="case_number" class="form-control" required placeholder="مثال: 1234 لسنة 2026">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">اسم المحكمة</label>
                            <input type="text" name="court_name" class="form-control" required placeholder="مثال: محكمة القضاء الإداري">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">المدعي</label>
                            <input type="text" name="plaintiff" class="form-control" required placeholder="اسم المدعي">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">المدعى عليه</label>
                            <input type="text" name="defendant" class="form-control" required placeholder="اسم المدعى عليه">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">موضوع الدعوى</label>
                        <input type="text" name="subject" class="form-control" required placeholder="اختصار موضوع النزاع القضائي">
                    </div>

                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-bold">تاريخ رفع الدعوى</label>
                            <input type="date" name="filing_date" class="form-control" required value="{{ date('Y-m-d') }}">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-bold">تاريخ الجلسة القادمة</label>
                            <input type="date" name="next_session_date" class="form-control">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-bold">حالة الدعوى</label>
                            <select name="status" class="form-control" required>
                                <option value="active">متداولة</option>
                                <option value="postponed">مؤجلة</option>
                                <option value="judged">صدر بها حكم</option>
                                <option value="appealed">مطعون فيها</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">منطوق الحكم أو القرارات الصادرة</label>
                        <textarea name="ruling_details" class="form-control" rows="3" placeholder="تفاصيل الأحكام أو القرارات إن وجدت..."></textarea>
                    </div>

                    <div class="d-flex justify-content-between">
                        <button type="submit" class="btn btn-success px-4 fw-bold">حفظ الدعوى</button>
                        <a href="{{ route('lawsuits.index') }}" class="btn btn-secondary">إلغاء</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection