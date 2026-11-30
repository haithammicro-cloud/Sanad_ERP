@extends('layouts.app')

@section('content')
<h1 class="h3 mb-4">تحديث حالة دفتر الشيكات</h1>
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<form action="{{ route('checkbooks.update', $checkbook) }}" method="POST" class="card border-0 shadow-sm"><div class="card-body">@csrf @method('PUT')<p>دفتر {{ $checkbook->book_number }} - {{ $checkbook->bank_name }}</p><label class="form-label">الحالة</label><select name="status" class="form-select mb-3"><option value="active" @selected($checkbook->status === 'active')>نشط</option><option value="closed" @selected($checkbook->status === 'closed')>مغلق</option></select><label class="form-label">ملاحظات</label><textarea name="notes" class="form-control mb-3">{{ $checkbook->notes }}</textarea><button class="btn btn-primary">حفظ</button></div></form>
@endsection