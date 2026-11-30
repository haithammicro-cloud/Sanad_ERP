@extends('layouts.app')

@push('styles')
<style>
    /* تحسين وضوح النصوص والألوان */
    .help-container {
        color: #1e293b;
    }
    .help-header {
        background: linear-gradient(135deg, #1e3a8a 0%, #0f766e 100%);
        color: #ffffff;
        border-radius: 12px;
        padding: 2rem;
        box-shadow: 0 4px 15px rgba(0,0,0,0.08);
    }
    .nav-tabs-custom .nav-link {
        color: #334155 !important;
        font-weight: 700;
        background-color: #f1f5f9;
        border: 1px solid #cbd5e1;
        margin-left: 6px;
        margin-bottom: 6px;
        border-radius: 8px;
        padding: 0.65rem 1.15rem;
        transition: all 0.2s ease;
    }
    .nav-tabs-custom .nav-link:hover {
        background-color: #e2e8f0;
        color: #0f172a !important;
    }
    .nav-tabs-custom .nav-link.active {
        color: #ffffff !important;
        background-color: #0f766e !important;
        border-color: #0f766e;
        box-shadow: 0 2px 8px rgba(15, 118, 110, 0.25);
    }
    .step-card {
        border-radius: 10px;
        border: 1px solid #e2e8f0;
        background-color: #ffffff;
        box-shadow: 0 2px 6px rgba(0,0,0,0.03);
        transition: transform 0.2s, box-shadow 0.2s;
    }
    .step-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(0,0,0,0.07);
    }
    .step-badge {
        width: 38px;
        height: 38px;
        font-size: 1.1rem;
        font-weight: 900;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        background-color: #0f766e;
        color: #ffffff;
    }
    .faq-pill-link {
        display: block;
        padding: 0.6rem 0.9rem;
        border-radius: 8px;
        background-color: #f8fafc;
        border: 1px solid #e2e8f0;
        color: #1e293b;
        text-decoration: none;
        font-weight: 600;
        font-size: 0.9rem;
        transition: all 0.2s ease;
        line-height: 1.4;
    }
    .faq-pill-link:hover {
        background-color: #f0fdfa;
        border-color: #0f766e;
        color: #0f766e;
        transform: translateX(-4px);
    }
    .faq-target-highlight {
        animation: pulseHighlight 2s ease;
        border-color: #0f766e !important;
        box-shadow: 0 0 0 3px rgba(15, 118, 110, 0.25) !important;
    }
    @keyframes pulseHighlight {
        0% { background-color: #ccfbf1; }
        50% { background-color: #99f6e4; }
        100% { background-color: #ffffff; }
    }
    .accordion-button:not(.collapsed) {
        background-color: #f0fdfa;
        color: #0f766e;
        font-weight: bold;
    }
    .action-link-btn {
        font-size: 0.8rem;
        padding: 0.25rem 0.65rem;
        border-radius: 6px;
        font-weight: 700;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 0.25rem;
    }
    
    /* تنسيقات الطباعة */
    @media print {
        .navbar, .btn-print, .nav-tabs, .search-box, .btn-back, .quick-faq-nav, header, footer { display: none !important; }
        .tab-content > .tab-pane { display: block !important; opacity: 1 !important; visibility: visible !important; margin-bottom: 25px; page-break-inside: avoid; }
        .accordion-collapse { display: block !important; }
        .card, .step-card { border: 1px solid #ccc !important; box-shadow: none !important; }
        body { background-color: #fff !important; }
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-4 mt-3 mb-5 help-container" dir="rtl">
    
    <!-- Hero Header & Print Button -->
    <div class="help-header mb-4 d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <h2 class="fw-bold mb-1"><i class="fas fa-book-reader me-2"></i>الدليل التشغيلي الشامل ونظام الدعم المؤسسي</h2>
            <p class="mb-0 text-white-50 fs-6">
                دليلك المنهجي المتكامل لتشغيل نظام "سند" المالي بدءاً من التأسيس على قاعدة بيانات فارغة وحتى إتمام الدورات المحاسبية والاكتوارية والنسخ الاحتياطي.
            </p>
        </div>
        <div class="d-flex gap-2">
            <button onclick="window.print()" class="btn btn-light fw-bold shadow-sm btn-print">
                <i class="fas fa-print me-1 text-primary"></i> طباعة الدليل (PDF)
            </button>
            <a href="{{ route('dashboard') }}" class="btn btn-outline-light fw-bold shadow-sm btn-back">
                ← لوحة القيادة
            </a>
        </div>
    </div>

    <!-- Live Search Box -->
    <div class="row justify-content-center mb-4 search-box">
        <div class="col-md-9">
            <div class="input-group input-group-lg shadow-sm">
                <span class="input-group-text bg-white text-primary border-end-0"><i class="fas fa-search"></i></span>
                <input type="text" id="helpSearch" class="form-control border-start-0 fw-bold" placeholder="ابحث في أي خطوة، شاشة، أو سؤال شائع (مثال: البدء من الصفر، قروض، إجازات، توازن القيد، نسخة احتياطية)...">
                <button class="btn btn-primary px-4 fw-bold" type="button" id="clearSearchBtn">مسح</button>
            </div>
            <div id="searchCounter" class="text-muted small mt-1 text-end" style="display: none;"></div>
        </div>
    </div>

    <!-- Navigation Tabs -->
    <ul class="nav nav-tabs nav-tabs-custom mb-4 fw-bold flex-wrap" id="helpTab" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" id="tab-zero-tab" data-bs-toggle="tab" data-bs-target="#tab-zero" type="button" role="tab">
                <i class="fas fa-rocket text-warning me-1"></i> 1. خارطة البدء من الصفر (التأسيس)
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="tab-members-tab" data-bs-toggle="tab" data-bs-target="#tab-members" type="button" role="tab">
                <i class="fas fa-users text-primary me-1"></i> 2. شؤون الأعضاء ومصفوفة الـ 32 عاماً
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="tab-loans-tab" data-bs-toggle="tab" data-bs-target="#tab-loans" type="button" role="tab">
                <i class="fas fa-hand-holding-usd text-success me-1"></i> 3. محرك القروض والتحصيل
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="tab-benefits-tab" data-bs-toggle="tab" data-bs-target="#tab-benefits" type="button" role="tab">
                <i class="fas fa-shield-alt text-info me-1"></i> 4. المزايا والتسوية الاكتوارية
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="tab-accounting-tab" data-bs-toggle="tab" data-bs-target="#tab-accounting" type="button" role="tab">
                <i class="fas fa-balance-scale text-danger me-1"></i> 5. المحاسبة واليومية والبنوك
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="tab-governance-tab" data-bs-toggle="tab" data-bs-target="#tab-governance" type="button" role="tab">
                <i class="fas fa-landmark text-secondary me-1"></i> 6. الحوكمة ومجلس الإدارة
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="tab-faq-tab" data-bs-toggle="tab" data-bs-target="#tab-faq" type="button" role="tab">
                <i class="fas fa-question-circle text-danger me-1"></i> 7. بنك الأسئلة الشائعة التفاعلي
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="tab-backup-tab" data-bs-toggle="tab" data-bs-target="#tab-backup" type="button" role="tab">
                <i class="fas fa-database text-dark me-1"></i> 8. الرقابة والنسخ الاحتياطي
            </button>
        </li>
    </ul>

    <!-- Tab Contents -->
    <div class="tab-content" id="helpTabContent">
        
        <!-- ========================================== -->
        <!-- TAB 1: ZERO TO FULL OPERATION ROADMAP      -->
        <!-- ========================================== -->
        <div class="tab-pane fade show active" id="tab-zero" role="tabpanel">
            <div class="card border-0 shadow-sm p-4 mb-4">
                <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2">
                    <h4 class="fw-bold text-primary mb-0">
                        <i class="fas fa-road me-2"></i>خارطة طريق تشغيل أي صندوق تأمين خاص من نقطة الصفر
                    </h4>
                    <span class="badge bg-success px-3 py-2 fs-6">7 مراحل متسلسلة</span>
                </div>
                <p class="text-muted leading-relaxed">
                    إذا كان النظام مفرغاً تماماً من البيانات، يُرجى اتباع الخطوات الإلزامية التالية بالترتيب الدقيق لضمان تأسيس سليم، حيث ترتبط كل مرحلة بالمرحلة التي تليها عضوياً ومحاسبياً:
                </p>

                <div class="row g-4 mt-1">
                    <!-- Phase 1 -->
                    <div class="col-md-6 search-item">
                        <div class="step-card p-4 h-100">
                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="step-badge">1</span>
                                    <h5 class="fw-bold text-dark mb-0">بيانات وهوية الصندوق واللائحة</h5>
                                </div>
                                <a href="{{ route('settings.index') }}" class="btn btn-outline-primary action-link-btn">
                                    <i class="fas fa-cog"></i> فتح الإعدادات
                                </a>
                            </div>
                            <p class="small text-muted mb-2"><strong>الهدف:</strong> تسجيل المحددات التشريعية والمالية الحاكمة للصندوق وفق قرار إنشائه.</p>
                            <ol class="small text-muted ps-3 mb-0 lh-lg">
                                <li>تسجيل اسم الصندوق الرسمي ورقم قرار الإنشاء (مثال: قرار وزير الاقتصاد 548 لسنة 1994).</li>
                                <li>تحديد نسب الاشتراكات اللائحية: نسبة العضو (مثال 10%) ونسبة الهيئة (مثال 10%).</li>
                                <li>ضبط سقف محفظة القروض (25%) من إجمالي أموال وأصول الصندوق طبقاً للمادة (17) وسقف المصاريف الإدارية (3% - المادة 21).</li>
                                <li>رفع الشعار الرسمي وضبط بيانات التواصل لطباعتها على كافة السندات والمستخرجات.</li>
                            </ol>
                        </div>
                    </div>

                    <!-- Phase 2 -->
                    <div class="col-md-6 search-item">
                        <div class="step-card p-4 h-100">
                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="step-badge">2</span>
                                    <h5 class="fw-bold text-dark mb-0">تهيئة دليل الحسابات والبنوك والشيكات</h5>
                                </div>
                                <a href="{{ route('accounts.index') }}" class="btn btn-outline-info action-link-btn">
                                    <i class="fas fa-sitemap"></i> شجرة الحسابات
                                </a>
                            </div>
                            <p class="small text-muted mb-2"><strong>الهدف:</strong> بناء الركيزة المحاسبية للقيد المزدوج ودفاتر الشيكات المصرفية.</p>
                            <ol class="small text-muted ps-3 mb-0 lh-lg">
                                <li>مراجعة شجرة الحسابات والتأكد من الحسابات الحاكمة: <code>1101</code> (البنك)، <code>1103</code> (سلف الأعضاء)، <code>4101</code> (الاشتراكات)، <code>5101</code> (المزايا).</li>
                                <li>التوجه إلى <strong>(البنوك والشيكات -> البنوك)</strong> وإضافة حساب البنك المعتمد مع ربطه بحساب دليل الحسابات.</li>
                                <li>إدخال دفاتر الشيكات المسلمة من البنك مع أرقامها التسلسلية (من رقم إلى رقم) لتفعيل الصرف الآمن.</li>
                            </ol>
                        </div>
                    </div>

                    <!-- Phase 3 -->
                    <div class="col-md-6 search-item">
                        <div class="step-card p-4 h-100">
                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="step-badge">3</span>
                                    <h5 class="fw-bold text-dark mb-0">الهيكل الإداري والجهات التابعة</h5>
                                </div>
                                <a href="{{ route('organization.index') }}" class="btn btn-outline-secondary action-link-btn">
                                    <i class="fas fa-building"></i> الهيكل الإداري
                                </a>
                            </div>
                            <p class="small text-muted mb-2"><strong>الهدف:</strong> حوكمة جهات العمل وتفادي تضارب تبعية الأعضاء والندب.</p>
                            <ol class="small text-muted ps-3 mb-0 lh-lg">
                                <li>تسجيل الجهات الرئيسية وتصنيفها إلى جهات داخلية (تابعة للهيئة) وجهات خارجية (لحالات الندب والإعارة).</li>
                                <li>إضافة الإدارات التابعة لكل جهة وربطها بها حصراً بحيث لا تظهر إدارة إلا داخل جهتها المعتمدة.</li>
                            </ol>
                        </div>
                    </div>

                    <!-- Phase 4 -->
                    <div class="col-md-6 search-item">
                        <div class="step-card p-4 h-100">
                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="step-badge">4</span>
                                    <h5 class="fw-bold text-dark mb-0">استيراد قاعدة بيانات الأعضاء</h5>
                                </div>
                                <a href="{{ route('members.index') }}" class="btn btn-outline-success action-link-btn">
                                    <i class="fas fa-users"></i> سجل الأعضاء
                                </a>
                            </div>
                            <p class="small text-muted mb-2"><strong>الهدف:</strong> بناء قاعدة بيانات المنتسبين وأجورهم الوظيفية وتواريخ انضمامهم.</p>
                            <ol class="small text-muted ps-3 mb-0 lh-lg">
                                <li>تحميل نموذج الإكسيل المعياري المعتمد من شاشة استيراد الأعضاء.</li>
                                <li>إدخال الأرقام القومية (14 رقماً فريداً)، الاسم، تاريخ الميلاد، تاريخ التعيين، والأجر الوظيفي الحالي.</li>
                                <li>رفع الملف ليقوم النظام فورياً بالتحقق، وإنشاء السجلات، واحتساب سن التقاعد (60 عاماً) آلياً.</li>
                            </ol>
                        </div>
                    </div>

                    <!-- Phase 5 -->
                    <div class="col-md-6 search-item">
                        <div class="step-card p-4 h-100">
                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="step-badge">5</span>
                                    <h5 class="fw-bold text-dark mb-0">بناء مصفوفة الـ 32 عاماً للاشتراكات</h5>
                                </div>
                                <a href="{{ route('subscriptions.index') }}" class="btn btn-outline-warning action-link-btn text-dark">
                                    <i class="fas fa-coins"></i> الاشتراكات
                                </a>
                            </div>
                            <p class="small text-muted mb-2"><strong>الهدف:</strong> استيراد الاشتراكات التاريخية السابقة لتغذية المحرك الاكتواري.</p>
                            <ol class="small text-muted ps-3 mb-0 lh-lg">
                                <li>رفع كشوف الاشتراكات السابقة لكل شهر وسنة لملء مصفوفة التدرج الزمني من يونيو 1994.</li>
                                <li>تسجيل فترات الإجازات بدون مرتب والإعارات وتسويتها لربطها بفوائد التأخير اللائحية (12.5%).</li>
                            </ol>
                        </div>
                    </div>

                    <!-- Phase 6 -->
                    <div class="col-md-6 search-item">
                        <div class="step-card p-4 h-100">
                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="step-badge">6</span>
                                    <h5 class="fw-bold text-dark mb-0">بدء العمليات اليومية (قروض ومزايا)</h5>
                                </div>
                                <a href="{{ route('loans.index') }}" class="btn btn-outline-primary action-link-btn">
                                    <i class="fas fa-hand-holding-usd"></i> القروض والمزايا
                                </a>
                            </div>
                            <p class="small text-muted mb-2"><strong>الهدف:</strong> تشغيل الدورات المستندية الخاضعة للرقابة اللحظية وفصل المهام.</p>
                            <ol class="small text-muted ps-3 mb-0 lh-lg">
                                <li>استقبال طلبات القروض وتجميعها في مذكرات شهرية مع ترقيم تسلسلي لا يتكرر واعتمادها (Maker-Checker).</li>
                                <li>معالجة مطالبات المزايا التأمينية، الحساب الاكتواري الفوري، وتجميد لقطة التسوية (Immutability Guard).</li>
                                <li>الصرف بالشيكات أو التحويلات بالقيد المركب المانع للمقاصة المطلقة.</li>
                            </ol>
                        </div>
                    </div>

                    <!-- Phase 7 -->
                    <div class="col-12 search-item">
                        <div class="step-card p-4 border-success bg-light">
                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="step-badge bg-dark">7</span>
                                    <h5 class="fw-bold text-dark mb-0">التدقيق الجنائي الدوري والنسخ الاحتياطي (Data Protection)</h5>
                                </div>
                                <span class="badge bg-dark text-white px-3 py-2">مجدول يومياً 02:00 & 02:30 ص</span>
                            </div>
                            <p class="small text-muted mb-2"><strong>الهدف:</strong> تحصين أموال وسجلات الصندوق ضد أي خلل أو عطل طارئ.</p>
                            <div class="row g-3 small text-muted lh-lg">
                                <div class="col-md-6">
                                    <strong>الفحص الجنائي المالي اليومي:</strong>
                                    يعمل الأمر <code>php artisan sanad:verify-integrity</code> آلياً لفحص توازن اليومية العامة، خلو الشيكات من التكرار، حوكمة Maker-Checker، ومطابقة أستاذ القروض.
                                </div>
                                <div class="col-md-6">
                                    <strong>النسخ الاحتياطي التلقائي:</strong>
                                    يعمل الأمر <code>php artisan sanad:backup-database</code> يومياً الساعة 02:00 صباحاً مع أرشفة مشفرة لمدة 30 يوماً وتطهير النسخ الأقدم.
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>

        <!-- ========================================== -->
        <!-- TAB 2: MEMBERS & HISTORICAL MATRIX         -->
        <!-- ========================================== -->
        <div class="tab-pane fade" id="tab-members" role="tabpanel">
            <div class="card border-0 shadow-sm p-4 mb-4">
                <h4 class="fw-bold text-primary mb-3"><i class="fas fa-users me-2"></i>شؤون الأعضاء والأجور ومصفوفة الـ 32 عاماً</h4>
                <div class="row g-4 mt-1">
                    <div class="col-md-6 search-item">
                        <div class="step-card p-4 h-100">
                            <h5 class="fw-bold text-dark mb-3"><i class="fas fa-user-plus text-primary me-2"></i>تسجيل وإدارة بيانات العضو:</h5>
                            <ul class="small text-muted ps-3 mb-0 lh-lg">
                                <li><strong>الرقم القومي (14 رقماً):</strong> الحقل المعياري الفريد الذي يستند إليه النظام في احتساب تاريخ الميلاد الدقيق والمحافظة والسن.</li>
                                <li><strong>تاريخ الانضمام للصندوق:</strong> يحدد بداية استحقاق الاشتراكات وتدرج مدة العضوية.</li>
                                <li><strong>سجل الأجور الوظيفية:</strong> يوثق التدرج المالي للعضو مع تاريخ سريان كل أجر لضمان الدقة الاكتوارية عند الصرف.</li>
                                <li><strong>حركات النقل والندب:</strong> توثيق نقل العضو بين الإدارات أو ندبه لجهة خارجية مع الحفاظ على استمرارية التغطية.</li>
                            </ul>
                        </div>
                    </div>
                    <div class="col-md-6 search-item">
                        <div class="step-card p-4 h-100">
                            <h5 class="fw-bold text-dark mb-3"><i class="fas fa-calendar-alt text-warning me-2"></i>إجازات بدون مرتب (المادة 10 و 12 مكرر):</h5>
                            <p class="small text-muted lh-lg mb-2">
                                يلتزم العضو خلال الإجازة الخاصة بدون مرتب أو الإعارة بسداد حصته وحصة الهيئة معاً:
                            </p>
                            <ul class="small text-muted ps-3 mb-0 lh-lg">
                                <li><strong>السداد الشهري:</strong> يسدد العضو شهرياً وتظهر الشهور باللون الأزرق بالمصفوفة.</li>
                                <li><strong>عائد التأخير القانوني (12.5%):</strong> في حال التأخر عن السداد، يطبق النظام عائد تأخير مركب بنسبة 12.5% سنوياً يُحسب باليوم.</li>
                                <li><strong>التسوية التلقائية عند الخروج:</strong> يتم خصم أي متأخرات مع عوائدها آلياً من مكافأة نهاية الخدمة.</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ========================================== -->
        <!-- TAB 3: LOANS ENGINE & COLLECTION           -->
        <!-- ========================================== -->
        <div class="tab-pane fade" id="tab-loans" role="tabpanel">
            <div class="card border-0 shadow-sm p-4 mb-4">
                <h4 class="fw-bold text-success mb-3"><i class="fas fa-hand-holding-usd me-2"></i>محرك القروض، السقوف الائتمانية، والتحصيل المجمع</h4>
                <div class="row g-4 mt-1">
                    <div class="col-md-6 search-item">
                        <div class="step-card p-4 h-100">
                            <h5 class="fw-bold text-dark mb-3"><i class="fas fa-calculator text-success me-2"></i>دورة منح القرض والترقيم الذري:</h5>
                            <ol class="small text-muted ps-3 mb-0 lh-lg">
                                <li><strong>فحص الأهلية الفوري:</strong> التأكد من مضي 3 سنوات عضوية وعدم وجود قرض سابق نشط.</li>
                                <li><strong>حساب قسط السداد:</strong> التزام القسط بالحد الأقصى المسموح به من صافي الأجر لحماية العضو.</li>
                                <li><strong>ضم القروض لمذكرة صرف شهرية:</strong> ترقيم المذكرة برقم تسلسلي سنوي مقفول تشاؤمياً لمنع تصادم الأرقام (Zero Race Condition).</li>
                                <li><strong>الاعتماد والصرف (Maker-Checker):</strong> اعتماد المذكرة وتوليد سندات الصرف وقيد اليومية وتوليد جدول الأقساط.</li>
                            </ol>
                        </div>
                    </div>
                    <div class="col-md-6 search-item">
                        <div class="step-card p-4 h-100">
                            <h5 class="fw-bold text-dark mb-3"><i class="fas fa-shield-alt text-danger me-2"></i>ضوابط سقف الإقراض وسداد الأقساط:</h5>
                            <ul class="small text-muted ps-3 mb-0 lh-lg">
                                <li><strong>سقف الـ 25% من أصول الصندوق:</strong> يمنع النظام آلياً إصدار أي قروض جديدة إذا اقتربت المحفظة من سقف 25% طبقاً للمادة (17) بند (12).</li>
                                <li><strong>التحصيل المجمع عبر الإكسيل:</strong> رفع كشف الخصم الشهري لتسوية أقساط مئات الأعضاء وتحديث أرصدتهم في ثوانٍ.</li>
                                <li><strong>التسوية المبكرة:</strong> إمكانية سداد باقي القرض دفعة واحدة نقداً أو بشيك مع تحديث الأستاذ العام (1103).</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ========================================== -->
        <!-- TAB 4: ACTUARIAL BENEFITS & CLAIMS         -->
        <!-- ========================================== -->
        <div class="tab-pane fade" id="tab-benefits" role="tabpanel">
            <div class="card border-0 shadow-sm p-4 mb-4">
                <h4 class="fw-bold text-info mb-3"><i class="fas fa-shield-alt me-2"></i>المزايا التأمينية، الحساب الاكتواري، وتجميد التسوية</h4>
                <div class="row g-4 mt-1">
                    <div class="col-md-6 search-item">
                        <div class="step-card p-4 h-100">
                            <h5 class="fw-bold text-dark mb-3"><i class="fas fa-calculator text-primary me-2"></i>المعادلة الاكتوارية (قرار 548 و 581):</h5>
                            <p class="small text-muted lh-lg mb-2">
                                يحسب النظام مكافأة نهاية الخدمة بالمعادلة اللائحية المعتمدة:
                            </p>
                            <div class="p-2 bg-light rounded text-center fw-bold text-primary mb-3">
                                المكافأة = أجر الاشتراك × عدد الأشهر المستحقة عن سنوات الخدمة
                            </div>
                            <ul class="small text-muted ps-3 mb-0 lh-lg">
                                <li><strong>التقاعد (سن 60):</strong> الصرف بنسبة الاستحقاق الكاملة لسنوات الاشتراك.</li>
                                <li><strong>الوفاة والعجز الكلي:</strong> احتساب الميزة بالحد الأقصى المقرر لائحياً لحماية أسرة العضو.</li>
                                <li><strong>الاستقالة والخروج المبكر:</strong> تطبيق جداول القيمة الاستردادية (المادة 12 مكرر 3).</li>
                            </ul>
                        </div>
                    </div>
                    <div class="col-md-6 search-item">
                        <div class="step-card p-4 h-100">
                            <h5 class="fw-bold text-dark mb-3"><i class="fas fa-lock text-danger me-2"></i>تجميد اللقطة المالية (Settlement Freeze):</h5>
                            <ul class="small text-muted ps-3 mb-0 lh-lg">
                                <li><strong>تجميد فوري للبيانات:</strong> فور اعتماد وصرف المطالبة، تُحفظ نسخة مشفرة مجمدة من الأجر وتفاصيل الحساب.</li>
                                <li><strong>حظر التعديل بأثر رجعي (422):</strong> يُمنع منعاً باتاً تعديل أي مطالبة بعد صرفها المالي لمنع أي تلاعب جنائي.</li>
                                <li><strong>تعدد الورثة والمستحقين:</strong> إصدار عدة شيكات بنكية مستقلة لكل وريث بناءً على إعلام الوراثة.</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ========================================== -->
        <!-- TAB 5: GENERAL LEDGER, REVERSAL & BANKS    -->
        <!-- ========================================== -->
        <div class="tab-pane fade" id="tab-accounting" role="tabpanel">
            <div class="card border-0 shadow-sm p-4 mb-4">
                <h4 class="fw-bold text-danger mb-3"><i class="fas fa-balance-scale me-2"></i>دفتر اليومية العامة، المطابقة وصانع التقارير والسندات، ومطابقة البنوك</h4>
                <div class="row g-4 mt-1">
                    <div class="col-md-6 search-item">
                        <div class="step-card p-4 h-100">
                            <h5 class="fw-bold text-dark mb-3"><i class="fas fa-undo text-danger me-2"></i>حظر الحذف المادي والقيد العكسي حصراً:</h5>
                            <p class="small text-muted lh-lg">
                                امتثالاً لمعايير التدقيق الجنائي ووثيقة <code>AGENTS.md</code>:
                                <strong>لا يوجد حذف مادي لأي قيد محاسبي</strong>. إلغاء أي قيد خاطئ يتم حصرياً عبر <strong>(القيد العكسي - Reversal Entry)</strong> الذي يقوم بعكس أطراف المدين والدائن وتوثيق سبب الإلغاء ورقم القيد الأصلي في سجل التدقيق للحفاظ على التسلسل المحاسبي الكامل.
                            </p>
                        </div>
                    </div>
                    <div class="col-md-6 search-item">
                        <div class="step-card p-4 h-100">
                            <h5 class="fw-bold text-dark mb-3"><i class="fas fa-money-check-alt text-primary me-2"></i>التسوية البنكية الشهرية (Bank Reconciliation):</h5>
                            <ol class="small text-muted ps-3 mb-0 lh-lg">
                                <li>مطابقة رصيد الأستاذ العام لحساب البنك <code>1101</code> مع كشف حساب البنك الفعلي.</li>
                                <li>رصد الشيكات المسحوبة التي لم تُقدم للصرف بعد والتحويلات المعلقة.</li>
                                <li>إثبات الفوائد والمصروفات البنكية بقيد يومية رسمي.</li>
                                <li>قفل التسوية الشهرية والتأكد من انعدام الفوارق (فارق = صفر).</li>
                            </ol>
                        </div>
                    </div>
                    <div class="col-md-12 search-item">
                        <div class="step-card p-4">
                            <h5 class="fw-bold text-dark mb-3"><i class="fas fa-sliders-h text-primary me-2"></i>المطابقة وصانع التقارير والسندات المخصصة:</h5>
                            <div class="row g-3 small text-muted lh-lg">
                                <div class="col-md-4">
                                    <strong>مطابقة المرتبات الشهرية:</strong> مطابقة كشف استقطاعات جهات العمل آلياً وترحيل العجز لحساب (1205) والزيادة لحساب (2205).
                                </div>
                                <div class="col-md-4">
                                    <strong>سندات القبض والصرف المتعددة:</strong> توزيع السند المجمع الواحد على اشتراكات وأقساط قروض ورسوم انضمام مع توليد القيد المركب.
                                </div>
                                <div class="col-md-4">
                                    <strong>صانع التقارير المخصصة:</strong> تحديد الأعمدة والحقول والتصفية الزمنية وتصدير الملفات إلى Excel مع دعم العربية والطباعة A4.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ========================================== -->
        <!-- TAB 6: GOVERNANCE & STATUTORY REGISTERS    -->
        <!-- ========================================== -->
        <div class="tab-pane fade" id="tab-governance" role="tabpanel">
            <div class="card border-0 shadow-sm p-4 mb-4">
                <h4 class="fw-bold text-secondary mb-3"><i class="fas fa-landmark me-2"></i>درع السلامة الرقابية والحوكمة ومجلس الإدارة والسجلات القانونية</h4>
                <div class="row g-4 mt-1">
                    <div class="col-md-6 search-item">
                        <div class="step-card p-4 h-100">
                            <h5 class="fw-bold text-dark mb-3"><i class="fas fa-users-cog text-primary me-2"></i>سجل مجلس الإدارة والإدارة التنفيذية:</h5>
                            <ul class="small text-muted ps-3 mb-0 lh-lg">
                                <li><strong>أعضاء مجلس الإدارة:</strong> توثيق السجل التاريخي لكافة دورات المجلس من تأسيس الصندوق (الاسم، الرقم القومي، المنصب، تاريخ البداية والنهاية).</li>
                                <li><strong>القائمون على إدارة الصندوق:</strong> توثيق المديرين والموظفين التنفيذيين وصلاحياتهم المالية والإدارية.</li>
                                <li><strong>محاضر الاجتماعات:</strong> توثيق محاضر جلسات المجلس والجمعيات العمومية مع فحص النصاب القانوني للانعقاد آلياً.</li>
                            </ul>
                        </div>
                    </div>
                    <div class="col-md-6 search-item">
                        <div class="step-card p-4 h-100">
                            <h5 class="fw-bold text-dark mb-3"><i class="fas fa-book text-success me-2"></i>السجلات القانونية العشرة (المادة 23 من قرار 548):</h5>
                            <p class="small text-muted lh-lg mb-2">
                                يوفر النظام السجلات القانونية العشرة الإلزامية طبقاً للائحة التنفيذية:
                            </p>
                            <div class="row g-2 small text-muted">
                                <div class="col-6">• سجل الأعضاء وقيد الاشتراكات</div>
                                <div class="col-6">• سجل محاضر مجلس الإدارة</div>
                                <div class="col-6">• دفتر اليومية العامة المساعد</div>
                                <div class="col-6">• دفتر الأستاذ العام المساعد</div>
                                <div class="col-6">• سجل القروض والسلفيات</div>
                                <div class="col-6">• سجل التعويضات والمزايا</div>
                                <div class="col-6">• سجل الشيكات وأوراق القبض</div>
                                <div class="col-6">• سجل الاستثمارات والأوراق المالية</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ========================================== -->
        <!-- TAB 7: INTERACTIVE FAQ HUB (SMART LINKS)   -->
        <!-- ========================================== -->
        <div class="tab-pane fade" id="tab-faq" role="tabpanel">
            <div class="card border-0 shadow-sm p-4 mb-4">
                <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2 flex-wrap gap-2">
                    <div>
                        <h4 class="fw-bold text-danger mb-0">
                            <i class="fas fa-question-circle me-2"></i>بنك الأسئلة الشائعة والحلول الفورية (Interactive FAQ Hub)
                        </h4>
                        <p class="text-muted small mb-0 mt-1">انقر على أي سؤال للانتقال الفوري إلى إجابته وتوسيعها تلقائياً.</p>
                    </div>
                    <span class="badge bg-danger px-3 py-2 fs-6">{{ $faqs->count() }} سؤال وجواب معتمد</span>
                </div>

                <!-- QUICK QUESTION NAVIGATOR (Smart Space Utilization) -->
                <div class="p-3 bg-light rounded border mb-4 quick-faq-nav">
                    <h6 class="fw-bold text-dark mb-3">
                        <i class="fas fa-list-ul text-primary me-2"></i>فهرس الأسئلة السريعة (اضغط على السؤال للانتقال المباشر للإجابة):
                    </h6>
                    <div class="row g-2">
                        @foreach($faqs as $index => $faq)
                        <div class="col-md-6 col-lg-4 search-item">
                            <a href="#faq-card-{{ $faq->id }}" 
                               class="faq-pill-link" 
                               data-faq-target="#faq-collapse-{{ $faq->id }}"
                               data-card-id="faq-card-{{ $faq->id }}">
                                <div class="d-flex align-items-start gap-2">
                                    <span class="badge bg-secondary-subtle text-secondary rounded-pill px-2 py-1 mt-1">{{ $index + 1 }}</span>
                                    <span>{{ $faq->question }}</span>
                                </div>
                            </a>
                        </div>
                        @endforeach
                    </div>
                </div>

                <!-- CATEGORIZED ACCORDION OF ANSWERS -->
                <div class="accordion" id="comprehensiveFaqAccordion">
                    @php $globalCount = 0; @endphp
                    @foreach($faqCategories as $categoryName => $catFaqs)
                    <div class="mb-4">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <h5 class="fw-bold text-dark mb-0"><i class="fas fa-folder-open text-primary me-1"></i> {{ $categoryName }}</h5>
                            <span class="badge bg-light text-muted border">{{ $catFaqs->count() }} أسئلة</span>
                        </div>

                        @foreach($catFaqs as $faq)
                        @php $globalCount++; @endphp
                        <div class="accordion-item mb-2 border rounded overflow-hidden search-item" id="faq-card-{{ $faq->id }}">
                            <h2 class="accordion-header" id="heading-{{ $faq->id }}">
                                <button class="accordion-button collapsed fw-bold py-3" 
                                        type="button" 
                                        data-bs-toggle="collapse" 
                                        data-bs-target="#faq-collapse-{{ $faq->id }}" 
                                        aria-expanded="false">
                                    <span class="badge bg-primary me-2 rounded-pill">{{ $globalCount }}</span>
                                    {{ $faq->question }}
                                </button>
                            </h2>
                            <div id="faq-collapse-{{ $faq->id }}" 
                                 class="accordion-collapse collapse" 
                                 data-bs-parent="#comprehensiveFaqAccordion">
                                <div class="accordion-body bg-white border-top small text-dark lh-lg">
                                    <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                                        <span class="badge bg-success-subtle text-success fw-bold">
                                            <i class="fas fa-check-circle me-1"></i> الإجابة المعتمدة
                                        </span>
                                        <button class="btn btn-sm btn-link text-decoration-none text-muted p-0 scroll-to-faq-index" type="button">
                                            <i class="fas fa-arrow-up me-1"></i> العودة لفهرس الأسئلة
                                        </button>
                                    </div>
                                    <div class="text-secondary" style="white-space: pre-line; font-size: 0.95rem;">{{ $faq->answer }}</div>
                                </div>
                            </div>
                        </div>
                        @endforeach
                    </div>
                    @endforeach
                </div>

            </div>
        </div>

        <!-- ========================================== -->
        <!-- TAB 8: FORENSIC AUDIT & BACKUPS            -->
        <!-- ========================================== -->
        <div class="tab-pane fade" id="tab-backup" role="tabpanel">
            <div class="card border-0 shadow-sm p-4 mb-4">
                <h4 class="fw-bold text-dark mb-3"><i class="fas fa-shield-virus me-2"></i>الرقابة الجنائية، الأمان، وإجراءات النسخ الاحتياطي</h4>
                
                <div class="row g-4 mt-1">
                    <div class="col-md-6 search-item">
                        <div class="step-card p-4 h-100">
                            <h5 class="fw-bold text-dark mb-3"><i class="fas fa-fingerprint text-primary me-2"></i>التدقيق الجنائي المالي (Sanad Forensic Verify):</h5>
                            <p class="small text-muted lh-lg mb-2">
                                تم تجهيز النظام بأمر تدقيق جنائي متقدم يفحص 7 محاور في ثوانٍ معدودة:
                            </p>
                            <div class="bg-dark text-light p-3 rounded font-monospace small mb-3 text-start" dir="ltr">
                                php artisan sanad:verify-integrity
                            </div>
                            <ul class="small text-muted ps-3 mb-0 lh-lg">
                                <li><strong>توازن اليومية العامة:</strong> مطابقة $\sum \text{Debit} == \sum \text{Credit}$ لكامل قيود التاريخ المالي.</li>
                                <li><strong>اتزان القيود الفردية:</strong> فحص خلو النظام من أي قيد مفرد غير متزن.</li>
                                <li><strong>حماية الفترات المقفلة:</strong> التأكد من عدم إدخال قيود بأثر رجعي في شهور مغلقة.</li>
                                <li><strong>حوكمة Maker-Checker:</strong> رصد وتوثيق أي محاولات اعتماد ذاتي للمطالبات أو القروض.</li>
                                <li><strong>مطابقة أستاذ القروض (1103):</strong> مطابقة رصيد الدفتر مع أصل الأقساط النشطة.</li>
                            </ul>
                        </div>
                    </div>

                    <div class="col-md-6 search-item">
                        <div class="step-card p-4 h-100">
                            <h5 class="fw-bold text-dark mb-3"><i class="fas fa-hdd text-success me-2"></i>إجراءات النسخ الاحتياطي واستعادة البيانات:</h5>
                            <p class="small text-muted lh-lg mb-2">
                                حماية البيانات هي الأولوية القصوى لضمان استمرارية الصندوق (Disaster Recovery):
                            </p>
                            <div class="bg-dark text-light p-3 rounded font-monospace small mb-3 text-start" dir="ltr">
                                php artisan sanad:backup-database --keep=30
                            </div>
                            <ol class="small text-muted ps-3 mb-0 lh-lg">
                                <li><strong>النسخ المجدول اليومي:</strong> يتم تشغيله آلياً كل ليلة في تمام الساعة 02:00 صباحاً مع بصمة رقمية تشفيرية SHA-256 وأرشيف المرفقات.</li>
                                <li><strong>دورة الاحتفاظ (Retention Policy):</strong> يحتفظ النظام بنسخ آخر 30 يوماً ويقوم بتطهير النسخ الأقدم لتوفير المساحة.</li>
                                <li><strong>النسخ الفوري للطوارئ:</strong> يمكن للمدير في أي وقت الضغط على زر النسخ الاحتياطي في الإعدادات أو تشغيل الأمر أعلاه.</li>
                                <li><strong>الاستعادة الآمنة:</strong> في حالة استبدال الخادم، يتم استيراد ملف SQL Dump الأخير عبر MySQL لاسترجاع الصندوق بالكامل في دقائق.</li>
                            </ol>
                        </div>
                    </div>
                </div>

            </div>
        </div>

    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener("DOMContentLoaded", function() {
        
        // 1. تفعيل تلميحات الشرح (Tooltips)
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });

        // 2. التنقل الذكي من السؤال إلى الإجابة (Smart FAQ Jump & Highlight)
        const faqPillLinks = document.querySelectorAll('.faq-pill-link');
        faqPillLinks.forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                const collapseTargetId = this.getAttribute('data-faq-target');
                const cardTargetId = this.getAttribute('data-card-id');
                
                // الانتقال لتبويب الأسئلة الشائعة أولاً إن لم يكن مفتوحاً
                const faqTabBtn = document.querySelector('#tab-faq-tab');
                const faqTab = new bootstrap.Tab(faqTabBtn);
                faqTab.show();

                setTimeout(() => {
                    // فتح الإجابة في الأكورديون
                    const collapseEl = document.querySelector(collapseTargetId);
                    if (collapseEl) {
                        const bsCollapse = bootstrap.Collapse.getOrCreateInstance(collapseEl, { toggle: false });
                        bsCollapse.show();
                    }

                    // التمرير السلس إلى بطاقة السؤال
                    const cardEl = document.getElementById(cardTargetId);
                    if (cardEl) {
                        cardEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        
                        // إضافة تأثير الإبراز الضوئي
                        cardEl.classList.remove('faq-target-highlight');
                        void cardEl.offsetWidth; // Force reflow
                        cardEl.classList.add('faq-target-highlight');
                    }
                }, 150);
            });
        });

        // 3. زر العودة لفهرس الأسئلة السريعة
        const scrollIndexBtns = document.querySelectorAll('.scroll-to-faq-index');
        scrollIndexBtns.forEach(btn => {
            btn.addEventListener('click', function() {
                const navEl = document.querySelector('.quick-faq-nav');
                if (navEl) {
                    navEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            });
        });

        // 4. محرك البحث الفوري الحي (Live Search)
        const searchInput = document.getElementById('helpSearch');
        const clearBtn = document.getElementById('clearSearchBtn');
        const searchCounter = document.getElementById('searchCounter');
        const searchItems = document.querySelectorAll('.search-item');

        function performSearch() {
            const query = searchInput.value.trim().toLowerCase();
            if (!query) {
                searchItems.forEach(item => item.style.display = '');
                searchCounter.style.display = 'none';
                return;
            }

            let matchCount = 0;
            searchItems.forEach(item => {
                const text = item.innerText.toLowerCase();
                if (text.includes(query)) {
                    item.style.display = '';
                    matchCount++;
                } else {
                    item.style.display = 'none';
                }
            });

            searchCounter.style.display = 'block';
            searchCounter.innerHTML = `تم العثور على <strong>${matchCount}</strong> نتيجة مطابقة لكلمة البحث.`;
        }

        searchInput.addEventListener('input', performSearch);
        clearBtn.addEventListener('click', function() {
            searchInput.value = '';
            performSearch();
            searchInput.focus();
        });

        // 5. المساعدة السياقية عبر رابط الـ Hash
        const hash = window.location.hash;
        if (hash) {
            if (hash.startsWith('#faq-card-')) {
                const faqTabBtn = document.querySelector('#tab-faq-tab');
                if (faqTabBtn) {
                    new bootstrap.Tab(faqTabBtn).show();
                    setTimeout(() => {
                        const targetCard = document.querySelector(hash);
                        if (targetCard) {
                            targetCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
                            targetCard.classList.add('faq-target-highlight');
                            const targetCollapse = targetCard.querySelector('.accordion-collapse');
                            if (targetCollapse) {
                                bootstrap.Collapse.getOrCreateInstance(targetCollapse).show();
                            }
                        }
                    }, 200);
                }
            } else {
                const tabTrigger = document.querySelector(`button[data-bs-target="${hash}"]`);
                if (tabTrigger) {
                    new bootstrap.Tab(tabTrigger).show();
                }
            }
        }
    });
</script>
@endpush