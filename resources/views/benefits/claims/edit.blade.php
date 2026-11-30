@extends('layouts.app')

@section('content')
<div class="container-fluid px-4 mt-3" dir="rtl">
    <div class="mb-4 border-bottom pb-3 d-flex justify-content-between align-items-center">
        <div>
            <h3 class="fw-bold text-dark"><i class="fas fa-edit text-primary me-2"></i>تعديل ملاحظات المطالبة #{{ $claim->id }}</h3>
            <p class="text-muted mb-0">تعديل الملاحظات الإدارية والتدقيقية للمطالبة قبل الصرف النهائي.</p>
        </div>
        <a href="{{ route('benefits.claims.show', $claim) }}" class="btn btn-secondary btn-sm fw-bold shadow-sm">
            ← العودة لتفاصيل المطالبة
        </a>
    </div>

    @if($errors->any())
        <div class="alert alert-danger shadow-sm py-2 fw-bold">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card border-0 shadow-sm bg-white">
        <div class="card-header bg-dark text-white fw-bold py-3">
            <i class="fas fa-file-alt me-1"></i> مراجعة وتحديث ملاحظات المطالبة
        </div>
        <div class="card-body p-4">
            <form action="{{ route('benefits.claims.update', $claim) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="mb-3">
                    <label class="form-label fw-bold">العضو:</label>
                    <input type="text" class="form-control bg-light" value="{{ $claim->member->name ?? 'غير محدد' }}" readonly>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold">حالة المطالبة الحالية:</label>
                    <input type="text" class="form-control bg-light" value="{{ $claim->status }}" readonly>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold">ملاحظات التدقيق والمراجعة:</label>
                    <textarea name="review_notes" class="form-control" rows="4">{{ old('review_notes', $claim->review_notes) }}</textarea>
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('benefits.claims.show', $claim) }}" class="btn btn-outline-secondary">إلغاء</a>
                    <button type="submit" class="btn btn-primary fw-bold">حفظ الملاحظات</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
