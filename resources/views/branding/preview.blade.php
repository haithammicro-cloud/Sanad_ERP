@extends('layouts.app')

@section('content')
<div class="container-fluid px-0">
    <!-- Header banner -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 pb-3 border-bottom gap-3">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <i class="fas fa-columns" style="color: var(--c-accent);"></i>
                <h2 class="mb-0" style="font-weight: 600;">المعاينة المعيارية المقارنة للهويات البصرية</h2>
                <span class="badge bg-light text-dark px-3 py-1" style="font-variant-numeric: tabular-nums;">{{ $identities->count() }} هويات مقارنة</span>
            </div>
            <p class="text-muted mb-0 small">
                شاشة معيارية موحدة تعرض عناصر الواجهة المالية (المؤشرات، الفلاتر، الجداول بالأرقام الجدولية) تحت كل نموذج بصري قبل اعتماده للنظام.
            </p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('branding.index') }}" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-right me-1"></i> العودة لمركز الهويات
            </a>
        </div>
    </div>

    <!-- Identity Selection Tabs -->
    <ul class="nav nav-pills mb-4 gap-2 border p-2 rounded-3 bg-white shadow-sm flex-wrap" id="identityTab" role="tablist">
        @foreach($identities as $index => $identity)
            <li class="nav-item" role="presentation">
                <button class="nav-link {{ $index === 0 ? 'active' : '' }} fw-bold px-3 py-2 rounded-pill d-flex align-items-center gap-2" 
                        id="tab-{{ $identity->slug }}" 
                        data-bs-toggle="pill" 
                        data-bs-target="#content-{{ $identity->slug }}" 
                        type="button" 
                        role="tab" 
                        style="transition: all 0.2s ease;">
                    <span class="d-inline-block rounded-circle" style="width: 12px; height: 12px; background-color: {{ $identity->token('colors.accent') }};"></span>
                    {{ $identity->name }}
                </button>
            </li>
        @endforeach
    </ul>

    <!-- Tab Contents -->
    <div class="tab-content" id="identityTabContent">
        @foreach($identities as $index => $identity)
            @php
                $accent = $identity->token('colors.accent', '#17675B');
                $bg = $identity->token('colors.bg', '#FAF8F3');
                $surface = $identity->token('colors.surface', '#FFFFFF');
                $surfaceAlt = $identity->token('colors.surfaceAlt', '#E2F1EC');
                $text = $identity->token('colors.text', '#1E2A30');
                $muted = $identity->token('colors.muted', '#46545B');
                $border = $identity->token('colors.border', '#E2DED3');
                $radius = $identity->token('shape.radius', '8px');
                $displayFont = $identity->token('typography.display.family', 'Cairo');
                $bodyFont = $identity->token('typography.body.family', 'Cairo');
            @endphp
            <div class="tab-pane fade {{ $index === 0 ? 'show active' : '' }}" id="content-{{ $identity->slug }}" role="tabpanel">
                <div class="p-4 rounded-4 shadow-sm mb-4 border" style="background-color: {{ $bg }}; color: {{ $text }}; font-family: {{ $bodyFont }};">
                    
                    <!-- Identity Meta Card -->
                    <div class="d-flex justify-content-between align-items-center mb-4 p-3 rounded-3" style="background-color: {{ $surface }}; border: 1px solid {{ $border }}; border-radius: {{ $radius }};">
                        <div>
                            <h4 class="fw-bold mb-1" style="font-family: {{ $displayFont }}; color: {{ $accent }};">{{ $identity->name }}</h4>
                            <p class="mb-0 small" style="color: {{ $muted }};">{{ $identity->description }}</p>
                        </div>
                        <div class="d-flex gap-2 align-items-center flex-wrap">
                            @if(str_starts_with($identity->slug, 'ember_'))
                            <form action="{{ route('branding.theme.preview', $identity->id) }}" method="POST">
                                @csrf
                                <input type="hidden" name="nav_mode" value="ember_sidebar">
                                <button type="submit" class="btn btn-sm btn-outline-dark fw-bold">
                                    <i class="fas fa-columns me-1"></i> معاينة بشريط Ember (Ctrl+K)
                                </button>
                            </form>
                            @endif
                            <form action="{{ route('branding.theme.preview', $identity->id) }}" method="POST">
                                @csrf
                                <input type="hidden" name="nav_mode" value="unslop_sidebar">
                                <button type="submit" class="btn btn-sm btn-outline-dark fw-bold">
                                    <i class="fas fa-columns me-1"></i> معاينة (شريط جانبي)
                                </button>
                            </form>
                            <form action="{{ route('branding.theme.preview', $identity->id) }}" method="POST">
                                @csrf
                                <input type="hidden" name="nav_mode" value="unslop_topbar">
                                <button type="submit" class="btn btn-sm btn-outline-dark fw-bold">
                                    <i class="fas fa-window-maximize me-1"></i> معاينة (شريط علوي)
                                </button>
                            </form>
                            <form action="{{ route('branding.theme.activate', $identity->id) }}" method="POST">
                                @csrf
                                <button type="submit" class="btn btn-sm text-white fw-bold" style="background-color: {{ $accent }};">
                                    <i class="fas fa-check-circle me-1"></i> اعتماد رسمي
                                </button>
                            </form>
                        </div>
                    </div>

                    <!-- 1. KPI Cards -->
                    <div class="row g-3 mb-4">
                        <div class="col-md-3 col-sm-6">
                            <div class="p-3 shadow-sm h-100" style="background-color: {{ $surface }}; border: 1px solid {{ $border }}; border-radius: {{ $radius }};">
                                <span class="d-block small fw-bold mb-1" style="color: {{ $muted }};">إجمالي الاشتراكات المحصلة</span>
                                <h3 class="fw-bold mb-0" style="font-family: {{ $displayFont }}; color: {{ $accent }};">2,395,447.55 ج.م</h3>
                                <span class="badge mt-2" style="background-color: {{ $surfaceAlt }}; color: {{ $accent }}; font-size: 0.72rem;">
                                    +56,429 حركة جديدة
                                </span>
                            </div>
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <div class="p-3 shadow-sm h-100" style="background-color: {{ $surface }}; border: 1px solid {{ $border }}; border-radius: {{ $radius }};">
                                <span class="d-block small fw-bold mb-1" style="color: {{ $muted }};">عدد الأعضاء النشطين</span>
                                <h3 class="fw-bold mb-0" style="font-family: {{ $displayFont }}; color: {{ $text }};">3,589 عضو</h3>
                                <span class="badge mt-2 bg-success bg-opacity-10 text-success" style="font-size: 0.72rem;">
                                    مطابق 100% للسجلات
                                </span>
                            </div>
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <div class="p-3 shadow-sm h-100" style="background-color: {{ $surface }}; border: 1px solid {{ $border }}; border-radius: {{ $radius }};">
                                <span class="d-block small fw-bold mb-1" style="color: {{ $muted }};">إجمالي القروض المسواة</span>
                                <h3 class="fw-bold mb-0" style="font-family: {{ $displayFont }}; color: {{ $accent }};">11,641,503.68 ج.م</h3>
                                <span class="badge mt-2 bg-info bg-opacity-10 text-info" style="font-size: 0.72rem;">
                                    45 قيد شهري مرحل
                                </span>
                            </div>
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <div class="p-3 shadow-sm h-100" style="background-color: {{ $surface }}; border: 1px solid {{ $border }}; border-radius: {{ $radius }};">
                                <span class="d-block small fw-bold mb-1" style="color: {{ $muted }};">توازن ميزان المراجعة</span>
                                <h3 class="fw-bold mb-0 text-success" style="font-family: {{ $displayFont }};">متزن تماماً (0.00)</h3>
                                <span class="badge mt-2 bg-success text-white" style="font-size: 0.72rem;">
                                    95,036,310.64 ج.م
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- 2. Filter Bar Mockup -->
                    <div class="p-3 shadow-sm mb-4" style="background-color: {{ $surface }}; border: 1px solid {{ $border }}; border-radius: {{ $radius }};">
                        <div class="row g-2 align-items-center">
                            <div class="col-md-4">
                                <input type="text" class="form-control" placeholder="بحث باسم العضو أو الرقم المالي..." style="border-radius: {{ $radius }}; border-color: {{ $border }};" value="سعد الدين محمد إبراهيم" readonly>
                            </div>
                            <div class="col-md-3">
                                <select class="form-select" style="border-radius: {{ $radius }}; border-color: {{ $border }};" disabled>
                                    <option>كافة الإدارات والمناطق</option>
                                    <option selected>منطقة القليوبية</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <select class="form-select" style="border-radius: {{ $radius }}; border-color: {{ $border }};" disabled>
                                    <option selected>الحالة: سارية ومنتظمة</option>
                                </select>
                            </div>
                            <div class="col-md-2 d-flex gap-2">
                                <button class="btn w-100 text-white fw-bold" style="background-color: {{ $accent }}; border-radius: {{ $radius }};">
                                    <i class="fas fa-filter me-1"></i> تصفية
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- 3. Members Table Mockup -->
                    <div class="shadow-sm overflow-hidden" style="background-color: {{ $surface }}; border: 1px solid {{ $border }}; border-radius: {{ $radius }};">
                        <table class="table mb-0 align-middle">
                            <thead style="background-color: {{ $surfaceAlt }}; color: {{ $accent }}; font-family: {{ $displayFont }};">
                                <tr>
                                    <th class="py-3 px-3">رقم العضو</th>
                                    <th class="py-3">اسم العضو بالكامل</th>
                                    <th class="py-3">الجهة / المنطقة</th>
                                    <th class="py-3">تاريخ الاشتراك</th>
                                    <th class="py-3">الأجر الأساسي</th>
                                    <th class="py-3">الاشتراك الشهري</th>
                                    <th class="py-3 text-center">حالة السداد</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td class="px-3 fw-bold">1042</td>
                                    <td class="fw-bold">أحمد محمود عبد الرحمن</td>
                                    <td>إدارة الكباري المركزية</td>
                                    <td>01/07/1994</td>
                                    <td class="fw-bold">4,850.00 ج.م</td>
                                    <td class="fw-bold" style="color: {{ $accent }};">339.50 ج.م</td>
                                    <td class="text-center">
                                        <span class="badge bg-success bg-opacity-10 text-success px-3 py-1 rounded-pill">سارٍ ومنتظم</span>
                                    </td>
                                </tr>
                                <tr style="background-color: {{ $bg }};">
                                    <td class="px-3 fw-bold">1189</td>
                                    <td class="fw-bold">سمير إبراهيم خليل</td>
                                    <td>منطقة غرب الدلتا (الإسكندرية)</td>
                                    <td>15/09/1996</td>
                                    <td class="fw-bold">5,200.00 ج.م</td>
                                    <td class="fw-bold" style="color: {{ $accent }};">364.00 ج.م</td>
                                    <td class="text-center">
                                        <span class="badge bg-success bg-opacity-10 text-success px-3 py-1 rounded-pill">سارٍ ومنتظم</span>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="px-3 fw-bold">2054</td>
                                    <td class="fw-bold">عمر فاروق حسنين</td>
                                    <td>منطقة بني سويف</td>
                                    <td>01/01/2005</td>
                                    <td class="fw-bold">3,900.00 ج.م</td>
                                    <td class="fw-bold" style="color: {{ $accent }};">273.00 ج.م</td>
                                    <td class="text-center">
                                        <span class="badge bg-warning bg-opacity-10 text-warning px-3 py-1 rounded-pill">سلفة جارية</span>
                                    </td>
                                </tr>
                                <tr style="background-color: {{ $bg }};">
                                    <td class="px-3 fw-bold">3120</td>
                                    <td class="fw-bold">محسن طه الشربيني</td>
                                    <td>الإدارة الهندسية بالمركز الرئيسي</td>
                                    <td>10/04/2012</td>
                                    <td class="fw-bold">6,100.00 ج.م</td>
                                    <td class="fw-bold" style="color: {{ $accent }};">427.00 ج.م</td>
                                    <td class="text-center">
                                        <span class="badge bg-success bg-opacity-10 text-success px-3 py-1 rounded-pill">سارٍ ومنتظم</span>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="px-3 fw-bold">3580</td>
                                    <td class="fw-bold">نبيل عبد الفتاح جاد</td>
                                    <td>منطقة البحر الأحمر</td>
                                    <td>01/03/2021</td>
                                    <td class="fw-bold">4,400.00 ج.م</td>
                                    <td class="fw-bold" style="color: {{ $accent }};">308.00 ج.م</td>
                                    <td class="text-center">
                                        <span class="badge bg-info bg-opacity-10 text-info px-3 py-1 rounded-pill">عضوية حديثة</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection
