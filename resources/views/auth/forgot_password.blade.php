<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>استعادة كلمة المرور - نظام سند المالي</title>
    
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
                <div class="display-6 mb-2">🔐</div>
            @endif
            <h4 class="fw-bold mb-1">استعادة كلمة المرور</h4>
            <small class="text-white-50">{{ fund_profile()->name ?? 'نظام سند المالي' }}</small>
        </div>

        <div class="card-body p-4">
            @if(session('status'))
                <div class="alert alert-success py-2 small fw-bold">
                    {{ session('status') }}
                </div>
            @endif

            @if(session('reset_url'))
                <div class="alert alert-info py-2 small">
                    <div class="fw-bold mb-1">رابط إعادة التعيين المباشر:</div>
                    <a href="{{ session('reset_url') }}" class="small text-break text-primary fw-bold">
                        {{ session('reset_url') }}
                    </a>
                </div>
            @endif

            @if($errors->any())
                <div class="alert alert-danger py-2 small fw-bold">
                    {{ $errors->first() }}
                </div>
            @endif

            <form action="{{ route('password.email') }}" method="POST">
                @csrf
                
                <div class="mb-4">
                    <label class="form-label fw-bold small text-dark">
                        <i class="fas fa-envelope text-muted me-1"></i> البريد الإلكتروني المسجل
                    </label>
                    <input type="email" name="email" class="form-control text-start" required placeholder="name@domain.com" value="{{ old('email') }}" autofocus>
                </div>

                <button type="submit" class="btn btn-login w-100 mb-3">
                    <i class="fas fa-paper-plane me-1"></i> إرسال رابط الاستعادة
                </button>

                <div class="text-center">
                    <a href="{{ route('login') }}" class="small text-muted text-decoration-none">
                        <i class="fas fa-arrow-right me-1"></i> العودة لشاشة تسجيل الدخول
                    </a>
                </div>
            </form>
        </div>
    </div>

</body>
</html>
