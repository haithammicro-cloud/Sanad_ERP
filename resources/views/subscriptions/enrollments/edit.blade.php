@extends('layouts.app')

@section('content')
<h1 class="h3 mb-4">تحديث حالة الاشتراك</h1>
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<form action="{{ route('subscription-enrollments.update', $subscriptionEnrollment) }}" method="POST" class="card border-0 shadow-sm"><div class="card-body">@csrf @method('PUT')<p>{{ $subscriptionEnrollment->member?->name }}</p><label class="form-label">الحالة</label><select name="status" class="form-select mb-3"><option value="active" @selected($subscriptionEnrollment->status === 'active')>فعال</option><option value="suspended" @selected($subscriptionEnrollment->status === 'suspended')>موقوف</option><option value="exempt" @selected($subscriptionEnrollment->status === 'exempt')>معفى</option><option value="unpaid_leave" @selected($subscriptionEnrollment->status === 'unpaid_leave')>إجازة بدون مرتب</option><option value="ended" @selected($subscriptionEnrollment->status === 'ended')>منتهٍ</option></select><label class="form-label">ملاحظات</label><textarea name="notes" class="form-control mb-3">{{ $subscriptionEnrollment->notes }}</textarea><button class="btn btn-primary">حفظ</button></div></form>
@endsection