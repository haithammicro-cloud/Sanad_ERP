@extends('layouts.app')

@section('content')
<div class="container-fluid px-3 mt-3" dir="rtl">
    
    <!-- الترويسة الرئيسية -->
    <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
        <div>
            <h4 class="fw-bold text-dark mb-1">
                <i class="fas fa-key text-warning me-2"></i>تغيير كلمة المرور الذاتي
            </h4>
            <small class="text-muted">تحديث كلمة مرور الحساب الشخصي وتأمين الجلسات النشطة (AUTH-12)</small>
        </div>
        <div>
            <a href="{{ route('dashboard') }}" class="btn btn-sm btn-outline-secondary fw-bold px-3">
                ← العودة للرئيسية
            </a>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-header bg-light py-3 border-bottom">
                    <h6 class="mb-0 fw-bold text-dark">
                        <i class="fas fa-shield-alt text-primary me-2"></i>تعديل كلمة مرور الحساب ({{ auth()->user()->name }})
                    </h6>
                </div>
                <div class="card-body p-4">
                    @if(session('success'))
                        <div class="alert alert-success py-2 fw-bold shadow-sm mb-3">
                            <i class="fas fa-check-circle me-1"></i> {{ session('success') }}
                        </div>
                    @endif

                    @if($errors->any())
                        <div class="alert alert-danger py-2 fw-bold shadow-sm mb-3">
                            <ul class="mb-0 ps-3">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form action="{{ route('profile.update_password') }}" method="POST">
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label class="form-label fw-bold small text-dark">
                                كلمة المرور الحالية <span class="text-danger">*</span>
                            </label>
                            <input type="password" name="current_password" class="form-control text-start" required placeholder="أدخل كلمة المرور الحالية">
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold small text-dark">
                                كلمة المرور الجديدة <span class="text-danger">*</span>
                            </label>
                            <input type="password" name="password" class="form-control text-start" required placeholder="6 أحرف على الأقل">
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold small text-dark">
                                تأكيد كلمة المرور الجديدة <span class="text-danger">*</span>
                            </label>
                            <input type="password" name="password_confirmation" class="form-control text-start" required placeholder="أعد إدخال كلمة المرور الجديدة">
                        </div>

                        <div class="alert alert-warning py-2 small mb-4">
                            <i class="fas fa-info-circle me-1"></i>
                            <strong>ملاحظة أمنية:</strong> تغيير كلمة المرور سيؤدي تلقائياً إلى إنهاء كافة الجلسات النشطة على الأجهزة الأخرى.
                        </div>

                        <button type="submit" class="btn btn-primary w-100 fw-bold py-2">
                            <i class="fas fa-save me-1"></i> تحديث كلمة المرور
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
