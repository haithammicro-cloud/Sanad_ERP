@extends('layouts.app')

@section('content')
<div class="container py-5 text-center" dir="rtl">
    <div class="card shadow border-danger mx-auto" style="max-width: 600px;">
        <div class="card-header bg-danger text-white fw-bold fs-5">لوحة التحكم - تفريغ بيانات التشغيل</div>
        <div class="card-body py-4">
            <p class="text-muted mb-4">الضغط على الزر أدناه سيقوم بمسح كافة بيانات التشغيل (البنوك، الشيكات، الأعضاء، الأجور، الحركات المالية) نهائياً مع الاحتفاظ بنسب وفئات النظام الأساسية.</p>
            
            <form action="{{ route('system.execute.reset') }}" method="POST" onsubmit="return confirm('هل أنت متأكد تماماً من رغبتك في تفريغ كافة البيانات وحذفها؟');">
                @csrf
                <button type="submit" class="btn btn-danger btn-lg px-5 fw-bold shadow">
                    ⚠️ تفريغ كافة بيانات النظام والبدء من جديد
                </button>
            </form>
        </div>
    </div>
</div>
@endsection