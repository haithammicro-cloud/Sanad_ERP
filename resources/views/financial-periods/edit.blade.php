@extends('layouts.app')

@section('content')
<h1 class="h3 mb-4">تحديث الفترة {{ $period->year }}</h1>
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<form action="{{ route('financial-periods.update', $period) }}" method="POST" class="card border-0 shadow-sm"><div class="card-body">@csrf @method('PUT')<p>{{ $period->starts_at->format('Y-m-d') }} إلى {{ $period->ends_at->format('Y-m-d') }}</p><label class="form-label">الحالة</label><select name="status" class="form-select mb-3"><option value="open" @selected($period->status === 'open')>مفتوحة</option><option value="closed" @selected($period->status === 'closed')>مغلقة</option></select><label class="form-label">ملاحظات</label><textarea name="notes" class="form-control mb-3">{{ $period->notes }}</textarea><button class="btn btn-primary">حفظ</button></div></form>
@endsection