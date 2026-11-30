<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل الدخول - نظام سند المالي</title>
    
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
                <div class="display-6 mb-2">🛡️</div>
            @endif
            <h4 class="fw-bold mb-1">{{ fund_profile()->name ?? 'نظام سند المالي' }}</h4>
            <small class="text-white-50">{{ fund_profile()->entity_name ?? 'بوابة إدارة صناديق التأمين الخاص والتكافل' }}</small>
        </div>

        <div class="card-body p-4">
            @if(session('success'))
                <div class="alert alert-success py-2 small fw-bold">{{ session('success') }}</div>
            @endif

            @if($errors->any())
                <div class="alert alert-danger py-2 small fw-bold">
                    {{ $errors->first() }}
                </div>
            @endif

            <form action="{{ route('login') }}" method="POST">
                @csrf
                
                <div class="mb-3">
                    <label class="form-label fw-bold small text-dark">
                        <i class="fas fa-envelope text-muted me-1"></i> البريد الإلكتروني
                    </label>
                    <input type="email" name="email" class="form-control text-start" required placeholder="name@domain.com" value="{{ old('email') }}" autofocus>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold small text-dark">
                        <i class="fas fa-lock text-muted me-1"></i> كلمة المرور
                    </label>
                    <input type="password" name="password" class="form-control text-start" required placeholder="******" value="">
                </div>

                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div class="form-check">
                        <input class="form-check-input ms-2 me-0" type="checkbox" name="remember" id="remember">
                        <label class="form-check-label small text-muted me-4" for="remember">
                            تذكر بيانات الدخول
                        </label>
                    </div>
                    <div>
                        <a href="{{ route('password.request') }}" class="small text-decoration-none text-muted">
                            نسيت كلمة المرور؟
                        </a>
                    </div>
                </div>

                <button type="submit" class="btn btn-login w-100 mb-2">
                    <i class="fas fa-sign-in-alt me-1"></i> الدخول إلى النظام
                </button>
            </form>
        </div>
    </div>

</body>
</html>