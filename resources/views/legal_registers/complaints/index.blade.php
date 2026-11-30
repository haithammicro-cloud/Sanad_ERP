@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4 pb-2 border-bottom">
    <h3 class="fw-bold">📋 سجل الشكاوى والتحقيقات</h3>
    <a href="{{ route('complaints.create') }}" class="btn btn-primary fw-bold">+ تسجيل شكوى جديدة</a>
</div>

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif

<div class="card shadow-sm border-0">
    <div class="card-header fw-bold">قائمة الشكاوى المسجلة</div>
    <div class="card-body p-0">
        <table class="table table-hover mb-0 align-middle">
            <thead>
                <tr>
                    <th>#</th>
                    <th>موضوع الشكوى</th>
                    <th>المشتكي (عضو/آخر)</th>
                    <th>تاريخ التقديم</th>
                    <th>الحالة</th>
                    <th>الإجراءات</th>
                </tr>
            </thead>
            <tbody>
                @forelse($complaints as $complaint)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td class="fw-bold">{{ $complaint->subject }}</td>
                    <td>{{ $complaint->member ? $complaint->member->name : ($complaint->complainant_name ?? 'خارجي') }}</td>
                    <td>{{ $complaint->submission_date }}</td>
                    <td>
                        @if($complaint->status == 'new') <span class="badge bg-info">جديدة</span>
                        @elseif($complaint->status == 'under_investigation') <span class="badge bg-warning text-dark">قيد التحقيق</span>
                        @elseif($complaint->status == 'resolved') <span class="badge bg-success">تم الحل</span>
                        @else <span class="badge bg-secondary">مغلقة</span>
                        @endif
                    </td>
                    <td>
                        <form action="{{ route('complaints.destroy', $complaint->id) }}" method="POST" class="d-inline">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('حذف الشكوى؟')">حذف</button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="text-center py-4 text-muted">لا توجد شكاوى مسجلة حتى الآن.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $complaints->links() }}</div>
@endsection