<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إعادة تعيين كلمة المرور - نظام سند المالي</title>
    
    @if(fund_logo())
        <link rel="icon" type="image/png" href="{{ fund_logo() }}">
        <link rel="apple-touch-icon" href="{{ fund_logo() }}">
    @else
        <link rel="icon" href="{{ asset('favicon.ico') }}">
    @endif

    <link rel="stylesheet" href="{{ asset('fonts/fonts.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/css/bootstrap.rtl.min.css') }}">

    <style>
        body {
            font-family: 'Cairo', 'Tajawal', 'Segoe UI', Tahoma, sans-serif !important;
            background: linear-gradient(135deg, #1a4331 0%, #0d2118 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
            padding: 15px;
        }
        .login-card {
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.3);
            width: 100%;
            max-width: 440px;
            overflow: hidden;
            border: none;
        }
        .login-header {
            background-color: #1a4331;
            padding: 30px 20px;
            text-align: center;
            color: #ffffff;
            border-bottom: 4px solid #f39c12;
        }
        .form-control:focus {
            border-color: #1a4331;
            box-shadow: 0 0 0 0.2rem rgba(26, 67, 49, 0.2);
        }
        .btn-login {
            background-color: #1a4331;
            border: none;
            color: #ffffff;
            font-weight: 700;
            padding: 10px;
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        .btn-login:hover {
            background-color: #235841;
            color: #ffffff;
        }
    </style>
</head>
<body>

    <div class="login-card">
        <div class="login-header">
            @if(fund_logo())
                <div class="mb-3">
                    <img src="{{ fund_logo() }}" alt="شعار الصندوق" style="max-height: 70px; max-width: 220px; object-fit: contain; background: rgba(255,255,255,0.95); padding: 6px 12px; border-radius: 10px; box-shadow: 0 4px 10px rgba(0,0,0,0.15);">
                </div>
            @else
                <div class="display-6 mb-2">🔑</div>
            @endif
            <h4 class="fw-bold mb-1">تعيين كلمة المرور الجديدة</h4>
            <small class="text-white-50">{{ fund_profile()->name ?? 'نظام سند المالي' }}</small>
        </div>

        <div class="card-body p-4">
            @if($errors->any())
                <div class="alert alert-danger py-2 small fw-bold">
                    {{ $errors->first() }}
                </div>
            @endif

            <form action="{{ route('password.update') }}" method="POST">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">

                <div class="mb-3">
                    <label class="form-label fw-bold small text-dark">
                        <i class="fas fa-envelope text-muted me-1"></i> البريد الإلكتروني
                    </label>
                    <input type="email" name="email" class="form-control text-start" required value="{{ old('email', $email) }}" readonly>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold small text-dark">
                        <i class="fas fa-lock text-muted me-1"></i> كلمة المرور الجديدة
                    </label>
                    <input type="password" name="password" class="form-control text-start" required placeholder="******" autofocus>
                </div>

                <div class="mb-4">
                    <label class="form-label fw-bold small text-dark">
                        <i class="fas fa-check-double text-muted me-1"></i> تأكيد كلمة المرور الجديدة
                    </label>
                    <input type="password" name="password_confirmation" class="form-control text-start" required placeholder="******">
                </div>

                <button type="submit" class="btn btn-login w-100 mb-3">
                    <i class="fas fa-save me-1"></i> حفظ كلمة المرور وتسجيل الدخول
                </button>

                <div class="text-center">
                    <a href="{{ route('login') }}" class="small text-muted text-decoration-none">
                        <i class="fas fa-arrow-right me-1"></i> إلغاء والعودة لشاشة الدخول
                    </a>
                </div>
            </form>
        </div>
    </div>

</body>
</html>
