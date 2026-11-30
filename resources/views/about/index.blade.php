@extends('layouts.app')

@section('content')
<div class="container-fluid py-4" dir="rtl" style="font-family: inherit;">

    {{-- رسالة نجاح الحفظ إن وُجدت --}}
    @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show shadow-sm rounded-3 border-2 border-success d-flex align-items-center justify-content-between mb-4 p-3" role="alert">
        <div class="d-flex align-items-center gap-2">
            <i class="fas fa-check-circle fs-4 text-success"></i>
            <div>
                <strong class="d-block" style="color: #065f46 !important;">تم التحديث بنجاح!</strong>
                <span class="small" style="color: #047857 !important;">{{ session('success') }}</span>
            </div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    @endif

    {{-- 1. الترويسة الرئيسية والبانر التعريفي بنظام سند المالي (تصميم فائق الوضوح وعالي التباين) --}}
    <div class="card border-0 shadow-sm rounded-4 mb-4 overflow-hidden" style="background: #ffffff; border: 2px solid #e2e8f0 !important; border-top: 6px solid #2563eb !important;">
        <div class="card-body p-4 p-md-5">
            <div class="row align-items-center g-4">
                <div class="col-lg-8">
                    <div class="d-inline-flex align-items-center gap-2 px-3 py-1 rounded-pill mb-3" style="background-color: #eff6ff; border: 1px solid #bfdbfe;">
                        <i class="fas fa-shield-alt text-primary"></i>
                        <span class="small fw-bold" style="color: #1e40af !important;">نظام سند المالي والمحاسبي والاكتواري (الإصدار المؤسسي 5.0)</span>
                    </div>

                    <h1 class="fw-bold mb-2" style="color: #0f172a !important; font-size: 1.85rem; line-height: 1.3;">
                        نظام سند المالي لإدارة صناديق التأمين الخاصة
                    </h1>
                    <h5 class="fw-bold mb-3" style="color: #2563eb !important;">
                        SANAD Financial, Accounting & Actuarial Core ERP System
                    </h5>

                    <p class="lead mb-4" style="color: #334155 !important; font-size: 1.05rem; line-height: 1.8;">
                        منظومة برمجية مالية ومحاسبية واكتوارية مؤسسية مغلقة، صُممت خصيصاً لتشغيل وتدقيق 
                        <strong>صناديق التأمين الخاصة</strong> والهيئات النقابية والمهنية. توفر المنظومة إدارة رقمية كاملة لسجلات الأعضاء، مصفوفات الاشتراكات التاريخية الممتدة لعقود، حساب المزايا التقاعدية، وإدارة السلف والقروض، واليومية العامة وفق قواعد <strong>التدقيق الجنائي المالي (Financial Forensic Audit)</strong> واشتراطات الهيئة العامة للرقابة المالية (FRA) والجهاز المركزي للمحاسبات.
                    </p>

                    <div class="d-flex flex-wrap gap-2 pt-1">
                        <span class="badge d-inline-flex align-items-center gap-1 px-3 py-2" style="background-color: #059669 !important; color: #ffffff !important; font-size: 0.85rem; border-radius: 8px;">
                            <i class="fas fa-check-double"></i> {{ $systemStats['test_suite_count'] }} اختباراً آلياً ناجحاً (100% Green)
                        </span>
                        <span class="badge d-inline-flex align-items-center gap-1 px-3 py-2" style="background-color: #d97706 !important; color: #ffffff !important; font-size: 0.85rem; border-radius: 8px;">
                            <i class="fas fa-balance-scale"></i> مطابقة الرقابة المالية (FRA) والجهاز المركزي
                        </span>
                        <span class="badge d-inline-flex align-items-center gap-1 px-3 py-2" style="background-color: #0284c7 !important; color: #ffffff !important; font-size: 0.85rem; border-radius: 8px;">
                            <i class="fas fa-robot"></i> إشراف هندسي: Antigravity AI
                        </span>
                    </div>
                </div>

                <div class="col-lg-4 text-center">
                    <div class="p-4 rounded-4 shadow-sm text-center d-inline-block w-100" style="background: linear-gradient(145deg, #f8fafc, #edf2f7); border: 2px dashed #cbd5e1;">
                        <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3 shadow-xs" style="width: 72px; height: 72px; background-color: #2563eb; color: #ffffff; font-size: 32px;">
                            <i class="fas fa-cubes"></i>
                        </div>
                        <h4 class="fw-bold mb-1" style="color: #0f172a !important;">SANAD CORE 5.0</h4>
                        <span class="badge mb-2" style="background-color: #1e293b !important; color: #ffffff !important;">Enterprise ERP Edition</span>
                        <p class="small mb-0 text-muted" style="color: #64748b !important;">
                            نظام مستقل متعدد الصناديق يطبق أعلى معايير الحوكمة المالية
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- بطاقة بيانات الصندوق المثبت والمشغل حالياً (ديناميكية 100% لأي صندوق) --}}
    <div class="card border-0 shadow-sm rounded-4 mb-4 p-3 p-md-4" style="background: #f8fafc; border: 2px solid #e2e8f0 !important;">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 pb-3 mb-3 border-bottom border-secondary border-opacity-25">
            <div class="d-flex align-items-center gap-3">
                <div class="rounded-circle d-flex align-items-center justify-content-center shadow-xs flex-shrink-0" style="width: 48px; height: 48px; background-color: #0284c7; color: #ffffff; font-size: 22px;">
                    <i class="fas fa-landmark"></i>
                </div>
                <div>
                    <h5 class="fw-bold mb-0" style="color: #0f172a !important;">بيانات الصندوق المشغل حالياً على المنظومة</h5>
                    <small style="color: #64748b !important;">بيانات الجهة والصندوق الحالية مسترجعة ديناميكياً من قواعد بيانات النظام</small>
                </div>
            </div>
            <div>
                <a href="{{ route('settings.index') }}" class="btn btn-outline-primary btn-sm fw-bold px-3 py-2 rounded-3">
                    <i class="fas fa-sliders-h me-1"></i> تعديل بيانات وهوية الصندوق
                </a>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-md-4">
                <div class="p-3 bg-white rounded-3 border h-100 shadow-xs">
                    <span class="small d-block fw-bold mb-1" style="color: #64748b !important;">اسم الصندوق المعتمد:</span>
                    <strong class="fs-6" style="color: #0f172a !important;">{{ $activeFund['name'] }}</strong>
                </div>
            </div>
            <div class="col-md-4">
                <div class="p-3 bg-white rounded-3 border h-100 shadow-xs">
                    <span class="small d-block fw-bold mb-1" style="color: #64748b !important;">قرار التأسيس / الإشهار:</span>
                    <strong class="fs-6" style="color: #0f172a !important;">{{ $activeFund['decree'] }}</strong>
                </div>
            </div>
            <div class="col-md-4">
                <div class="p-3 bg-white rounded-3 border h-100 shadow-xs">
                    <span class="small d-block fw-bold mb-1" style="color: #64748b !important;">الجهة التابع لها الصندوق:</span>
                    <strong class="fs-6" style="color: #0f172a !important;">{{ $activeFund['entity'] }}</strong>
                </div>
            </div>
        </div>
    </div>

    {{-- شبكة الإحصائيات الحية السريعة --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-3 p-3 bg-white border-start border-4 border-primary h-100" style="border: 1px solid #e2e8f0; border-right: 4px solid #2563eb !important;">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <span class="small fw-bold d-block" style="color: #64748b !important;">إجمالي الأعضاء</span>
                        <h4 class="fw-bold mb-0 font-monospace" style="color: #0f172a !important;">{{ number_format($systemStats['members_count']) }}</h4>
                        <small style="color: #64748b !important;">عضو مسجل بالمنظومة</small>
                    </div>
                    <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 46px; height: 46px; background-color: #eff6ff; color: #2563eb; font-size: 20px;">
                        <i class="fas fa-users"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-3 p-3 bg-white border-start border-4 border-success h-100" style="border: 1px solid #e2e8f0; border-right: 4px solid #059669 !important;">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <span class="small fw-bold d-block" style="color: #64748b !important;">الاشتراكات الشهرية</span>
                        <h4 class="fw-bold mb-0 font-monospace" style="color: #059669 !important;">{{ number_format($systemStats['subscriptions_count']) }}</h4>
                        <small style="color: #64748b !important;">حركة اشتراك تاريخية</small>
                    </div>
                    <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 46px; height: 46px; background-color: #ecfdf5; color: #059669; font-size: 20px;">
                        <i class="fas fa-coins"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-3 p-3 bg-white border-start border-4 border-warning h-100" style="border: 1px solid #e2e8f0; border-right: 4px solid #d97706 !important;">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <span class="small fw-bold d-block" style="color: #64748b !important;">القروض والسلف القائمة</span>
                        <h4 class="fw-bold mb-0 font-monospace" style="color: #d97706 !important;">{{ number_format($systemStats['active_loans_count']) }}</h4>
                        <small style="color: #64748b !important;">قرض نشط قيد السداد</small>
                    </div>
                    <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 46px; height: 46px; background-color: #fffbeb; color: #d97706; font-size: 20px;">
                        <i class="fas fa-hand-holding-usd"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-3 p-3 bg-white border-start border-4 border-info h-100" style="border: 1px solid #e2e8f0; border-right: 4px solid #0284c7 !important;">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <span class="small fw-bold d-block" style="color: #64748b !important;">القيود المحاسبية اليومية</span>
                        <h4 class="fw-bold mb-0 font-monospace" style="color: #0284c7 !important;">{{ number_format($systemStats['journal_entries_count']) }}</h4>
                        <small style="color: #64748b !important;">قيد مزدوج متوازن</small>
                    </div>
                    <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 46px; height: 46px; background-color: #f0f9ff; color: #0284c7; font-size: 20px;">
                        <i class="fas fa-book"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- الأقسام الأربعة الرئيسية للتعريف بالنظام --}}
    <div class="row g-4">
        
        {{-- 1. التعريف بالبرنامج وأهدافه التشريعية والمؤسسية لصناديق التأمين --}}
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 h-100 bg-white" style="border: 1px solid #e2e8f0 !important;">
                <div class="card-header border-0 py-3 px-4 d-flex align-items-center justify-content-between" style="background-color: #f8fafc; border-bottom: 1px solid #e2e8f0 !important;">
                    <h5 class="fw-bold mb-0" style="color: #0f172a !important;">
                        <i class="fas fa-info-circle text-primary me-2"></i> 1. التعريف بالبرنامج ومجال التطبيق
                    </h5>
                    <span class="badge px-3 py-1" style="background-color: #2563eb !important; color: #ffffff !important;">صناديق التأمين الخاصة</span>
                </div>
                <div class="card-body p-4">
                    <p class="mb-3" style="color: #334155 !important; line-height: 1.8;">
                        <strong>نظام سند المالي (Sanad Core ERP)</strong> هو منصة رقمية مؤسسية مصممة خصيصاً لإدارة وتدقيق <strong>صناديق التأمين الخاصة</strong> (الخاضعة للقانون 54 لسنة 1975 وقانون التأمين الموحد الجديد) وكافة الصناديق التكافلية والمهنية والنقابية.
                    </p>
                    
                    <h6 class="fw-bold mb-3 mt-4" style="color: #0f172a !important;"><i class="fas fa-cogs text-primary me-1"></i> الركائز والوظائف المعمارية للنظام:</h6>
                    <ul class="list-unstyled mb-0">
                        <li class="d-flex align-items-start gap-2 mb-3 pb-2 border-bottom border-light">
                            <i class="fas fa-check-circle text-success mt-1"></i>
                            <div>
                                <strong style="color: #0f172a !important;">مصفوفة الاشتراكات التاريخية الممتدة:</strong>
                                <span class="d-block small" style="color: #475569 !important;">محرك ذكي لاستيعاب عقود متصلة من الاشتراكات الشهرية الثابتة والمتغيرة، مع رصد دقيق لسنوات الخدمة والانقطاعات والإجازات بدون مرتب.</span>
                            </div>
                        </li>
                        <li class="d-flex align-items-start gap-2 mb-3 pb-2 border-bottom border-light">
                            <i class="fas fa-check-circle text-success mt-1"></i>
                            <div>
                                <strong style="color: #0f172a !important;">محرك الحسابات الاكتوارية ومكافأة نهاية الخدمة:</strong>
                                <span class="d-block small" style="color: #475569 !important;">احتساب الاستحقاقات وفق الشرائح واللوائح المعتمدة وتفكيك سنوات الخدمة السابقة والاشتراك الفعلي وفحص عتبة الـ 20% للخروج الجماعي طبقاً لاشتراطات الهيئة العامة للرقابة المالية (FRA).</span>
                            </div>
                        </li>
                        <li class="d-flex align-items-start gap-2 mb-3 pb-2 border-bottom border-light">
                            <i class="fas fa-check-circle text-success mt-1"></i>
                            <div>
                                <strong style="color: #0f172a !important;">تسوية القروض والسداد المعجل بأشهر الإعفاء:</strong>
                                <span class="d-block small" style="color: #475569 !important;">جدولة الأقساط الشهرية، السداد المعجل بإسقاط الفوائد المستقبلية، واحتساب الفوائد وغرامات التأخير بشفافية رقمية مطلقة.</span>
                            </div>
                        </li>
                        <li class="d-flex align-items-start gap-2">
                            <i class="fas fa-check-circle text-success mt-1"></i>
                            <div>
                                <strong style="color: #0f172a !important;">محرك اليومية العامة والقيد المزدوج غير القابل للحذف:</strong>
                                <span class="d-block small" style="color: #475569 !important;">حظر الحذف المادي للقيود المحاسبية واعتماد القيد العكسي الحصري (Reversals Only) لتأمين مسار تدقيق جنائي متكامل وميزان مراجعة متوازن دائماً.</span>
                            </div>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        {{-- 2. حزمة الأدوات والتقنيات المستخدمة في إنشائه --}}
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 h-100 bg-white" style="border: 1px solid #e2e8f0 !important;">
                <div class="card-header border-0 py-3 px-4 d-flex align-items-center justify-content-between" style="background-color: #f8fafc; border-bottom: 1px solid #e2e8f0 !important;">
                    <h5 class="fw-bold mb-0" style="color: #0f172a !important;">
                        <i class="fas fa-laptop-code text-success me-2"></i> 2. الأدوات والتقنيات المستخدمة في التطوير
                    </h5>
                    <span class="badge px-3 py-1" style="background-color: #059669 !important; color: #ffffff !important;">Modern Architecture</span>
                </div>
                <div class="card-body p-4">
                    <p class="mb-3" style="color: #334155 !important; line-height: 1.8;">
                        تم بناء النظام وفق أرقى المعايير الهندسية والبرمجية المعاصرة لضمان أعلى مستويات الأمان التزامني والسرعة والدقة المحاسبية:
                    </p>

                    <div class="row g-2 mb-3">
                        <div class="col-sm-6">
                            <div class="p-3 rounded-3 border h-100" style="background-color: #f8fafc;">
                                <div class="d-flex align-items-center gap-2 mb-1">
                                    <i class="fab fa-laravel fs-4" style="color: #dc2626;"></i>
                                    <strong style="color: #0f172a !important;">Laravel {{ $systemStats['laravel_version'] }}</strong>
                                </div>
                                <small class="d-block" style="color: #64748b !important;">إطار العمل الرئيسي مع PHP {{ $systemStats['php_version'] }}</small>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="p-3 rounded-3 border h-100" style="background-color: #f8fafc;">
                                <div class="d-flex align-items-center gap-2 mb-1">
                                    <i class="fas fa-database fs-4" style="color: #2563eb;"></i>
                                    <strong style="color: #0f172a !important;">MySQL & MariaDB</strong>
                                </div>
                                <small class="d-block" style="color: #64748b !important;">محرك المعاملات الذرية والأقفال التشاؤمية (Lock For Update)</small>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="p-3 rounded-3 border h-100" style="background-color: #f8fafc;">
                                <div class="d-flex align-items-center gap-2 mb-1">
                                    <i class="fab fa-bootstrap fs-4" style="color: #7c3aed;"></i>
                                    <strong style="color: #0f172a !important;">Bootstrap 5 RTL</strong>
                                </div>
                                <small class="d-block" style="color: #64748b !important;">واجهات عربية متكاملة تدعم 11 هوية وثيماً بصرياً مختلفاً</small>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="p-3 rounded-3 border h-100" style="background-color: #f8fafc;">
                                <div class="d-flex align-items-center gap-2 mb-1">
                                    <i class="fas fa-calculator fs-4" style="color: #059669;"></i>
                                    <strong style="color: #0f172a !important;">BCMath & Decimal 18,4</strong>
                                </div>
                                <small class="d-block" style="color: #64748b !important;">دقة رقمية مطلقة لحساب الكسور ومنع أخطاء IEEE 754</small>
                            </div>
                        </div>
                    </div>

                    <div class="p-3 rounded-3 border bg-white shadow-xs">
                        <strong class="d-block mb-1" style="color: #0f172a !important;"><i class="fas fa-shield-alt text-danger me-1"></i> منظومة التدقيق والأمان المدمجة:</strong>
                        <ul class="list-unstyled small mb-0" style="color: #475569 !important;">
                            <li>• مسار تدقيق شامل (Audit Trail) يوثق كل إضافة وتعديل وإلغاء لحظياً.</li>
                            <li>• الفصل بين المهام (Maker-Checker) لمنع تعارض المصالح في الاعتمادات المالية.</li>
                            <li>• حزمة اختبارات جنائية آلية ({{ $systemStats['test_suite_count'] }} Feature Tests) خضراء بنسبة 100%.</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        {{-- 3. أداة الذكاء الاصطناعي المشرفة على تنفيذه --}}
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 h-100 bg-white" style="border: 1px solid #e2e8f0 !important;">
                <div class="card-header border-0 py-3 px-4 d-flex align-items-center justify-content-between" style="background-color: #f8fafc; border-bottom: 1px solid #e2e8f0 !important;">
                    <h5 class="fw-bold mb-0" style="color: #0f172a !important;">
                        <i class="fas fa-brain text-warning me-2"></i> 3. أداة الذكاء الاصطناعي المشرفة على التنفيذ
                    </h5>
                    <span class="badge px-3 py-1" style="background-color: #1e293b !important; color: #ffffff !important;">Google DeepMind</span>
                </div>
                <div class="card-body p-4">
                    <div class="d-flex align-items-center gap-3 mb-3 p-3 rounded-3 border" style="background-color: #f8fafc;">
                        <div class="rounded-circle d-flex align-items-center justify-content-center shadow-xs flex-shrink-0" style="width: 52px; height: 52px; background-color: #0f172a; color: #fbbf24; font-size: 24px;">
                            <i class="fas fa-atom"></i>
                        </div>
                        <div>
                            <h5 class="fw-bold mb-0" style="color: #0f172a !important;">{{ $aiAgent['name'] }}</h5>
                            <span class="badge mt-1" style="background-color: #e2e8f0 !important; color: #0f172a !important; border: 1px solid #cbd5e1;">{{ $aiAgent['provider'] }}</span>
                            <small class="d-block mt-1" style="color: #64748b !important;">المساعد البرمجي الوكيل المتخصص في البرمجة المتقدمة (Advanced Agentic Coding)</small>
                        </div>
                    </div>

                    <h6 class="fw-bold mb-2" style="color: #0f172a !important;"><i class="fas fa-scroll text-warning me-1"></i> الدستور البرمجي الحاكم (<code class="text-danger">AGENTS.md</code>):</h6>
                    <p class="small mb-3" style="color: #475569 !important; line-height: 1.7;">
                        يخضع الذكاء الاصطناعي المشرف لدستور برمجي صارم ملزم يُحظر بموجبه التخمين المالي أو كسر ميزان المراجعة أو إجراء أي تعديل دون معاملات ذرية:
                    </p>

                    <div class="list-group list-group-flush border rounded-3 overflow-hidden">
                        @foreach($aiAgent['core_invariants'] as $rule)
                            <div class="list-group-item d-flex align-items-start gap-2 py-2 px-3 small" style="background-color: #ffffff;">
                                <i class="fas fa-lock text-primary mt-1"></i>
                                <span style="color: #1e293b !important;">{{ $rule }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        {{-- 4. بيانات المطور ومعلومات التواصل (قابلة للتعديل والإضافة المباشرة) --}}
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 h-100 bg-white" style="border: 1px solid #e2e8f0 !important;">
                <div class="card-header border-0 py-3 px-4 d-flex align-items-center justify-content-between" style="background-color: #f8fafc; border-bottom: 1px solid #e2e8f0 !important;">
                    <h5 class="fw-bold mb-0" style="color: #0f172a !important;">
                        <i class="fas fa-address-card text-danger me-2"></i> 4. بيانات المطور ومعلومات التواصل
                    </h5>
                    <button type="button" class="btn btn-sm btn-primary fw-bold px-3 py-1 shadow-sm" data-bs-toggle="modal" data-bs-target="#editDeveloperModal">
                        <i class="fas fa-edit me-1"></i> تعديل / إضافة بيانات التواصل
                    </button>
                </div>
                <div class="card-body p-4">
                    
                    {{-- بطاقة المطور الشخصية --}}
                    <div class="d-flex align-items-center gap-3 mb-4 p-3 rounded-3 border" style="background-color: #f8fafc;">
                        <div class="rounded-circle d-flex align-items-center justify-content-center shadow-xs flex-shrink-0" style="width: 58px; height: 58px; background-color: #2563eb; color: #ffffff; font-size: 24px;">
                            <i class="fas fa-user-check"></i>
                        </div>
                        <div class="flex-grow-1">
                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                                <h5 class="fw-bold mb-0" style="color: #0f172a !important;">{{ $developer['name'] }}</h5>
                                <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" data-bs-toggle="modal" data-bs-target="#editDeveloperModal" title="تعديل">
                                    <i class="fas fa-pen small"></i>
                                </button>
                            </div>
                            <span class="badge my-1" style="background-color: #eff6ff !important; color: #1e40af !important; border: 1px solid #bfdbfe;">
                                {{ $developer['role'] }}
                            </span>
                            @if(!empty($developer['company']))
                            <div class="small fw-bold" style="color: #475569 !important;"><i class="fas fa-building text-secondary me-1"></i> {{ $developer['company'] }}</div>
                            @endif
                            <small class="d-block" style="color: #64748b !important;"><i class="fas fa-map-marker-alt text-danger me-1"></i> {{ $developer['location'] }}</small>
                        </div>
                    </div>

                    {{-- قنوات التواصل المباشر --}}
                    <h6 class="fw-bold mb-3" style="color: #0f172a !important;"><i class="fas fa-paper-plane text-primary me-1"></i> قنوات التواصل المباشر:</h6>
                    
                    <div class="row g-2 mb-3">
                        {{-- البريد الإلكتروني --}}
                        <div class="col-12">
                            <div class="p-3 bg-white border rounded-3 shadow-xs d-flex align-items-center justify-content-between flex-wrap gap-2">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 40px; height: 40px; background-color: #fef2f2; color: #dc2626; font-size: 18px;">
                                        <i class="fas fa-envelope"></i>
                                    </div>
                                    <div>
                                        <span class="small d-block" style="color: #64748b !important;">البريد الإلكتروني المعتمد:</span>
                                        <strong class="font-monospace fs-6" style="color: #0f172a !important;">{{ $developer['email'] }}</strong>
                                    </div>
                                </div>
                                <a href="mailto:{{ $developer['email'] }}?subject=استفسار بخصوص نظام سند المالي" class="btn btn-sm btn-outline-danger fw-bold px-3">
                                    <i class="fas fa-envelope-open-text me-1"></i> إرسال بريد
                                </a>
                            </div>
                        </div>

                        {{-- الواتساب / الهاتف --}}
                        <div class="col-12">
                            <div class="p-3 bg-white border rounded-3 shadow-xs d-flex align-items-center justify-content-between flex-wrap gap-2">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 40px; height: 40px; background-color: #f0fdf4; color: #16a34a; font-size: 18px;">
                                        <i class="fab fa-whatsapp"></i>
                                    </div>
                                    <div>
                                        <span class="small d-block" style="color: #64748b !important;">رقم الواتساب / الهاتف:</span>
                                        <strong class="font-monospace" style="color: #0f172a !important;">{{ $developer['whatsapp'] ?: ($developer['phone'] ?: 'غير مسجل') }}</strong>
                                    </div>
                                </div>
                                @if(!empty($developer['whatsapp']) && $developer['whatsapp'] !== '+20 100 000 0000')
                                <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $developer['whatsapp']) }}" target="_blank" class="btn btn-sm btn-outline-success fw-bold px-3">
                                    <i class="fab fa-whatsapp me-1"></i> محادثة واتساب
                                </a>
                                @else
                                <button type="button" class="btn btn-sm btn-outline-secondary px-3" data-bs-toggle="modal" data-bs-target="#editDeveloperModal">
                                    <i class="fas fa-plus me-1"></i> إضافة الرقم
                                </button>
                                @endif
                            </div>
                        </div>

                        {{-- الموقع الإلكتروني إن وُجد --}}
                        @if(!empty($developer['website']))
                        <div class="col-12">
                            <div class="p-2 px-3 bg-white border rounded-3 d-flex align-items-center justify-content-between">
                                <span class="small" style="color: #475569 !important;"><i class="fas fa-globe text-primary me-1"></i> الموقع: <strong>{{ $developer['website'] }}</strong></span>
                                <a href="{{ $developer['website'] }}" target="_blank" class="btn btn-sm btn-link text-primary py-0">زيارة</a>
                            </div>
                        </div>
                        @endif

                        {{-- حساب LinkedIn إن وُجد --}}
                        @if(!empty($developer['linkedin']))
                        <div class="col-12">
                            <div class="p-2 px-3 bg-white border rounded-3 d-flex align-items-center justify-content-between">
                                <span class="small" style="color: #475569 !important;"><i class="fab fa-linkedin text-info me-1"></i> لينكد إن: <strong>{{ $developer['linkedin'] }}</strong></span>
                                <a href="{{ $developer['linkedin'] }}" target="_blank" class="btn btn-sm btn-link text-info py-0">عرض الملف</a>
                            </div>
                        </div>
                        @endif

                        {{-- نبذة المطور وملاحظات إضافية --}}
                        @if(!empty($developer['bio']) || !empty($developer['notes']))
                        <div class="col-12">
                            <div class="p-3 rounded-3 border" style="background-color: #f8fafc;">
                                @if(!empty($developer['bio']))
                                <div class="small mb-2" style="color: #334155 !important; line-height: 1.6;">
                                    <strong>نبذة:</strong> {{ $developer['bio'] }}
                                </div>
                                @endif
                                @if(!empty($developer['notes']))
                                <div class="small text-muted" style="color: #64748b !important;">
                                    <strong>ملاحظات تواصل إضافية:</strong> {{ $developer['notes'] }}
                                </div>
                                @endif
                            </div>
                        </div>
                        @endif
                    </div>

                    {{-- زر تعديل سريع في أسفل البطاقة --}}
                    <div class="text-center pt-2">
                        <button type="button" class="btn btn-outline-primary btn-sm fw-bold px-4 rounded-pill" data-bs-toggle="modal" data-bs-target="#editDeveloperModal">
                            <i class="fas fa-user-edit me-1"></i> تحديث أو إضافة قنوات تواصل جديدة
                        </button>
                    </div>

                </div>
            </div>
        </div>

    </div>

</div>

{{-- نافذة منبثقة (Modal) لتعديل وإضافة بيانات المطور وقنوات التواصل --}}
<div class="modal fade" id="editDeveloperModal" tabindex="-1" aria-labelledby="editDeveloperModalLabel" aria-hidden="true" dir="rtl">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header border-0 py-3 px-4" style="background-color: #2563eb; color: #ffffff;">
                <div class="d-flex align-items-center gap-2">
                    <i class="fas fa-user-edit fs-5"></i>
                    <h5 class="modal-title fw-bold mb-0" id="editDeveloperModalLabel" style="color: #ffffff !important;">تعديل وإضافة بيانات المطور ومعلومات التواصل</h5>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <form action="{{ route('about.developer.update') }}" method="POST">
                @csrf
                <div class="modal-body p-4" style="background-color: #ffffff;">
                    <p class="small mb-3" style="color: #64748b !important;">
                        يمكنك هنا تعديل أو إضافة كافة بياناتك الشخصية والمهنية وقنوات التواصل لتظهر في صفحة التعريف بالمنظومة ويتم حفظها مباشرة في قاعدة البيانات.
                    </p>

                    <div class="row g-3">
                        {{-- الاسم الكامل --}}
                        <div class="col-md-6">
                            <label class="form-label fw-bold small" style="color: #0f172a !important;">الاسم الكامل للمطور / الاستشاري <span class="text-danger">*</span></label>
                            <input type="text" name="developer_name" class="form-control" value="{{ old('developer_name', $developer['name']) }}" required>
                        </div>

                        {{-- المسمى المهني والوظيفي --}}
                        <div class="col-md-6">
                            <label class="form-label fw-bold small" style="color: #0f172a !important;">المسمى المهني / الوظيفي</label>
                            <input type="text" name="developer_role" class="form-control" value="{{ old('developer_role', $developer['role']) }}">
                        </div>

                        {{-- الشركة أو الجهة الاستشارية --}}
                        <div class="col-md-6">
                            <label class="form-label fw-bold small" style="color: #0f172a !important;">الشركة / الجهة الاستشارية</label>
                            <input type="text" name="developer_company" class="form-control" value="{{ old('developer_company', $developer['company']) }}">
                        </div>

                        {{-- البريد الإلكتروني --}}
                        <div class="col-md-6">
                            <label class="form-label fw-bold small" style="color: #0f172a !important;">البريد الإلكتروني المعتمد <span class="text-danger">*</span></label>
                            <input type="email" name="developer_email" class="form-control" value="{{ old('developer_email', $developer['email']) }}" required>
                        </div>

                        {{-- رقم الهاتف --}}
                        <div class="col-md-6">
                            <label class="form-label fw-bold small" style="color: #0f172a !important;">رقم الهاتف</label>
                            <input type="text" name="developer_phone" class="form-control" value="{{ old('developer_phone', $developer['phone']) }}" placeholder="+20 100 000 0000">
                        </div>

                        {{-- رقم الواتساب --}}
                        <div class="col-md-6">
                            <label class="form-label fw-bold small" style="color: #0f172a !important;">رقم الواتساب (WhatsApp)</label>
                            <input type="text" name="developer_whatsapp" class="form-control" value="{{ old('developer_whatsapp', $developer['whatsapp']) }}" placeholder="+20 100 000 0000">
                        </div>

                        {{-- العنوان والموقع الجغرافي --}}
                        <div class="col-md-6">
                            <label class="form-label fw-bold small" style="color: #0f172a !important;">العنوان / المدينة / الدولة</label>
                            <input type="text" name="developer_location" class="form-control" value="{{ old('developer_location', $developer['location']) }}">
                        </div>

                        {{-- الموقع الإلكتروني --}}
                        <div class="col-md-6">
                            <label class="form-label fw-bold small" style="color: #0f172a !important;">رابط الموقع الإلكتروني (Website)</label>
                            <input type="url" name="developer_website" class="form-control" value="{{ old('developer_website', $developer['website']) }}" placeholder="https://...">
                        </div>

                        {{-- رابط LinkedIn --}}
                        <div class="col-12">
                            <label class="form-label fw-bold small" style="color: #0f172a !important;">رابط حساب لينكد إن (LinkedIn Profile)</label>
                            <input type="url" name="developer_linkedin" class="form-control" value="{{ old('developer_linkedin', $developer['linkedin']) }}" placeholder="https://linkedin.com/in/...">
                        </div>

                        {{-- نبذة تعريفية --}}
                        <div class="col-12">
                            <label class="form-label fw-bold small" style="color: #0f172a !important;">نبذة تعريفية ومجالات الخبرة</label>
                            <textarea name="developer_bio" rows="3" class="form-control" placeholder="اكتب نبذة مختصرة عن الخبرات المهنية في صناديق التأمين والنظم المالية...">{{ old('developer_bio', $developer['bio']) }}</textarea>
                        </div>

                        {{-- قنوات أو ملاحظات تواصل إضافية --}}
                        <div class="col-12">
                            <label class="form-label fw-bold small" style="color: #0f172a !important;">بيانات أو قنوات تواصل إضافية (أرقام أخرى، ساعات العمل، إلخ)</label>
                            <textarea name="developer_notes" rows="2" class="form-control" placeholder="أي بيانات أو ملاحظات إضافية ترغب بظهورها...">{{ old('developer_notes', $developer['notes']) }}</textarea>
                        </div>
                    </div>
                </div>

                <div class="modal-footer border-0 p-3 px-4 d-flex justify-content-between" style="background-color: #f8fafc;">
                    <button type="button" class="btn btn-secondary px-3" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-success fw-bold px-4 shadow-sm">
                        <i class="fas fa-save me-1"></i> حفظ وتحديث البيانات
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
