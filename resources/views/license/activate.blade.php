<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تنشيط ترخيص النظام | سند المالي والاكتواري</title>
    <!-- Local Offline Fonts & Assets -->
    <link rel="stylesheet" href="{{ asset('fonts/fonts.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/css/bootstrap.rtl.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
    <style>
        :root {
            --sanad-navy: #0f172a;
            --sanad-blue: #1e3a8a;
            --sanad-accent: #2563eb;
            --sanad-gold: #d97706;
            --sanad-emerald: #059669;
        }
        body {
            font-family: 'Cairo', sans-serif;
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #0f172a 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem 1rem;
            color: #f8fafc;
        }
        .license-card {
            background: rgba(30, 41, 59, 0.85);
            backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 1.5rem;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
            overflow: hidden;
            max-width: 760px;
            width: 100%;
        }
        .license-header {
            background: linear-gradient(135deg, rgba(37, 99, 235, 0.2) 0%, rgba(15, 23, 42, 0.6) 100%);
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            padding: 2.2rem 2rem 1.8rem;
            text-align: center;
        }
        .hwid-box {
            background: #090d16;
            border: 1px dashed #3b82f6;
            border-radius: 0.75rem;
            padding: 1rem 1.25rem;
            font-family: monospace;
            font-size: 1.25rem;
            letter-spacing: 2px;
            color: #60a5fa;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .btn-copy {
            background: rgba(59, 130, 246, 0.2);
            color: #93c5fd;
            border: 1px solid #3b82f6;
            transition: all 0.2s;
        }
        .btn-copy:hover {
            background: #2563eb;
            color: #fff;
        }
        .status-badge {
            font-size: 0.95rem;
            padding: 0.6rem 1.2rem;
            border-radius: 9999px;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            font-weight: 700;
        }
        .ownership-footer {
            background: #090d16;
            border-top: 1px solid rgba(255, 255, 255, 0.08);
            padding: 1.5rem 2rem;
            font-size: 0.88rem;
            color: #94a3b8;
        }
    </style>
</head>
<body>

<div class="license-card">
    <div class="license-header">
        <div class="d-inline-flex p-3 rounded-circle bg-primary bg-opacity-10 text-primary mb-3">
            <i class="fa-solid fa-shield-halved fa-3x text-info"></i>
        </div>
        <h3 class="fw-bold text-white mb-2">نظام سند المالي والمحاسبي والاكتواري</h3>
        <p class="text-secondary mb-0 small">صناديق التأمين الخاصة (قرار وزير الاقتصاد رقم 548 لسنة 1994) — إدارة التراخيص والتنشيط</p>
    </div>

    <div class="p-4 p-md-5">
        {{-- تنبيهات الأخطاء أو انتهاء الصلاحية --}}
        @if(session('license_error'))
            <div class="alert alert-danger d-flex align-items-center mb-4 border-0 shadow-sm" role="alert">
                <i class="fa-solid fa-triangle-exclamation fs-4 me-3 flex-shrink-0"></i>
                <div>
                    <h6 class="mb-1 fw-bold">حالة الترخيص:</h6>
                    <div class="small">{{ session('license_error') }}</div>
                </div>
            </div>
        @elseif($errors->any())
            <div class="alert alert-danger border-0 shadow-sm mb-4">
                <ul class="mb-0 small">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- بطاقة كود الجهاز (Hardware ID) --}}
        <div class="mb-4">
            <label class="form-label text-light fw-bold small d-flex justify-content-between align-items-center">
                <span><i class="fa-solid fa-microchip me-1 text-primary"></i> كود تعريف هذا الجهاز (Hardware ID):</span>
                <span class="text-secondary small">مطلوب لتوليد كود التفعيل</span>
            </label>
            <div class="hwid-box">
                <span id="hwidText" class="fw-bold">{{ $hwid }}</span>
                <button type="button" class="btn btn-sm btn-copy px-3" onclick="copyHwid()">
                    <i class="fa-regular fa-copy me-1"></i> <span id="copyBtnText">نسخ الكود</span>
                </button>
            </div>
            <div class="form-text text-secondary mt-1 small">
                قم بنسخ هذا الكود وإرساله للمطور المعتمد لاستخراج كود التفعيل المخصص لهذا الجهاز.
            </div>
        </div>

        {{-- الحالة الحالية للترخيص --}}
        <div class="mb-4 p-3 rounded-3 bg-dark bg-opacity-50 border border-secondary border-opacity-25">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <span class="text-secondary small d-block">الحالة المسجلة حالياً:</span>
                    <strong class="text-white">{{ $licenseState['message'] ?? 'غير معروف' }}</strong>
                </div>
                <div>
                    @if(($licenseState['status'] ?? '') === 'active_trial')
                        <span class="status-badge bg-warning text-dark">
                            <i class="fa-solid fa-clock-rotate-left"></i> نسخة تجريبية (متبقي {{ $licenseState['days_remaining'] ?? 0 }} يوم)
                        </span>
                    @elseif(($licenseState['status'] ?? '') === 'active_commercial')
                        <span class="status-badge bg-success text-white">
                            <i class="fa-solid fa-circle-check"></i> نسخة كاملة ومفعلة رسمياً
                        </span>
                    @else
                        <span class="status-badge bg-danger text-white">
                            <i class="fa-solid fa-lock"></i> بانتظار التفعيل
                        </span>
                    @endif
                </div>
            </div>

            @if(($licenseState['type'] ?? '') === 'trial')
                <div class="mt-3 pt-3 border-top border-secondary border-opacity-25 small text-secondary">
                    <i class="fa-solid fa-circle-info text-info me-1"></i>
                    النسخة التجريبية مخصصة للتقييم الفني الداخلي بحد أقصى <strong>{{ $licenseState['max_members'] ?? 50 }} عضواً</strong>، وتنتهي في: 
                    <span class="text-light fw-bold">{{ $licenseState['expires_at'] ?? 'نهاية المدة' }}</span>.
                </div>
            @endif
        </div>

        {{-- نموذج إدخال السيريال والتفعيل --}}
        <form action="{{ route('license.store') }}" method="POST">
            @csrf
            <div class="mb-4">
                <label for="serial_key" class="form-label text-light fw-bold small">
                    <i class="fa-solid fa-key me-1 text-warning"></i> أدخل كود التفعيل (Activation Serial Key):
                </label>
                <textarea 
                    name="serial_key" 
                    id="serial_key" 
                    rows="3" 
                    class="form-control bg-dark text-white border-secondary border-opacity-50 font-monospace" 
                    placeholder="قم بلصق كود السيريال المشفر المستلم من المطور هنا..." 
                    required></textarea>
            </div>

            <div class="d-grid gap-2">
                <button type="submit" class="btn btn-primary btn-lg py-3 fw-bold shadow">
                    <i class="fa-solid fa-unlock-keyhole me-2"></i> تفعيل وتنشيط البرنامج
                </button>
                @if($licenseState['valid'] ?? false)
                    <a href="{{ route('dashboard') }}" class="btn btn-outline-light py-2 small">
                        <i class="fa-solid fa-arrow-right me-1"></i> المتابعة إلى لوحة التحكم الرئيسية
                    </a>
                @endif
            </div>
        </form>
    </div>

    {{-- بصمة حقوق الملكية وهوية المطور الموثقة --}}
    <div class="ownership-footer">
        <div class="row align-items-center g-3">
            <div class="col-md-7">
                <div class="d-flex align-items-center gap-2 mb-1">
                    <i class="fa-solid fa-certificate text-warning"></i>
                    <strong class="text-white">بصمة الملكية الفكرية المعتمدة رقمياً</strong>
                    @if($ownership['verified'] ?? false)
                        <span class="badge bg-success bg-opacity-25 text-success border border-success border-opacity-25 small">
                            <i class="fa-solid fa-check-double me-1"></i> موثقة ومحمية
                        </span>
                    @endif
                </div>
                <div class="small">
                    <strong>صاحب المشروع والمطور:</strong> {{ $ownership['certificate']['developer'] ?? 'هيثم محمد (Haitham Mohamed)' }}
                    <span class="d-block text-secondary small">{{ $ownership['certificate']['role'] ?? '' }}</span>
                </div>
            </div>
            <div class="col-md-5 text-md-end">
                <span class="text-secondary small d-block mb-1">لطلب التراخيص والدعم الفني:</span>
                <span class="text-light fw-bold d-inline-block dir-ltr"><i class="fa-solid fa-phone text-primary me-1"></i> +20 100 000 0000</span>
                <span class="text-secondary small d-block">hmh@tkafol.com</span>
            </div>
        </div>
    </div>
</div>

<script>
function copyHwid() {
    const hwid = document.getElementById('hwidText').innerText;
    navigator.clipboard.writeText(hwid).then(() => {
        const btnText = document.getElementById('copyBtnText');
        btnText.innerText = 'تم النسخ بنجاح!';
        setTimeout(() => {
            btnText.innerText = 'نسخ الكود';
        }, 2500);
    }).catch(err => {
        alert('كود الجهاز: ' + hwid);
    });
}
</script>

</body>
</html>
