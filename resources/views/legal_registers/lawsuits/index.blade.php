@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4 pb-2 border-bottom">
    <h3 class="fw-bold">⚖️ سجل الدعاوى القضائية</h3>
    <a href="{{ route('lawsuits.create') }}" class="btn btn-primary fw-bold">+ تسجيل دعوى قضائية جديدة</a>
</div>

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif

<div class="card shadow-sm border-0">
    <div class="card-header fw-bold">قائمة القضايا والدعاوى</div>
    <div class="card-body p-0">
        <table class="table table-hover mb-0 align-middle">
            <thead>
                <tr>
                    <th>رقم الدعوى</th>
                    <th>المحكمة</th>
                    <th>الطرفين (مدعي / مدعى عليه)</th>
                    <th>الموضوع</th>
                    <th>الجلسة القادمة</th>
                    <th>الحالة</th>
                    <th>الإجراءات</th>
                </tr>
            </thead>
            <tbody>
                @forelse($lawsuits as $lawsuit)
                <tr>
                    <td class="fw-bold">{{ $lawsuit->case_number }}</td>
                    <td>{{ $lawsuit->court_name }}</td>
                    <td><small class="d-block text-muted">مدعي: {{ $lawsuit->plaintiff }}</small><small class="d-block text-dark">ضد: {{ $lawsuit->defendant }}</small></td>
                    <td>{{ $lawsuit->subject }}</td>
                    <td>{{ $lawsuit->next_session_date ?? 'غير محدد' }}</td>
                    <td>
                        @if($lawsuit->status == 'active') <span class="badge bg-primary">متداولة</span>
                        @elseif($lawsuit->status == 'postponed') <span class="badge bg-warning text-dark">مؤجلة</span>
                        @elseif($lawsuit->status == 'judged') <span class="badge bg-success">مصدر بها حكم</span>
                        @else <span class="badge bg-dark">مطعون فيها</span>
                        @endif
                    </td>
                    <td>
                        <form action="{{ route('lawsuits.destroy', $lawsuit->id) }}" method="POST" class="d-inline">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('حذف الدعوى؟')">حذف</button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="text-center py-4 text-muted">لا توجد دعاوى قضائية مسجلة حتى الآن.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $lawsuits->links() }}</div>
@endsection