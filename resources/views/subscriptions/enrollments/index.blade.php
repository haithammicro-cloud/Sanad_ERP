@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4"><h1 class="h3 mb-0">تأسيس اشتراكات الأعضاء</h1><a href="{{ route('subscription-enrollments.create') }}" class="btn btn-primary">تأسيس اشتراك</a></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table table-hover mb-0"><thead><tr><th>العضو</th><th>تاريخ الاشتراك</th><th>الأجر وقت التأسيس</th><th>نسبة السن</th><th>المطالبة الأولى</th><th>الحالة</th><th></th></tr></thead><tbody>
@forelse($enrollments as $enrollment)<tr><td>{{ $enrollment->member?->name }}</td><td>{{ $enrollment->start_date->format('Y-m-d') }}</td><td>{{ number_format($enrollment->salary_at_enrollment, 2) }}</td><td>{{ number_format($enrollment->age_rate_percentage, 2) }}%</td><td>{{ number_format($enrollment->initial_claim_amount, 2) }}</td><td>{{ $enrollment->status }}</td><td><a href="{{ route('subscription-enrollments.show', $enrollment) }}" class="btn btn-sm btn-outline-primary">عرض</a></td></tr>@empty<tr><td colspan="7" class="text-center py-4">لا توجد اشتراكات مؤسسة.</td></tr>@endforelse
</tbody></table></div><div class="card-footer">{{ $enrollments->links() }}</div></div>
@endsection