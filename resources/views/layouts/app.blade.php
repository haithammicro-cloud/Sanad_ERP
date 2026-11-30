<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() == 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="theme-color" content="#1e3a8a">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="{{ fund_short_name() ?: config('app.name', 'سند') }}">
    <title>@hasSection('title')@yield('title') - {{ fund_short_name() ?: config('app.name', 'سند') }}@else{{ fund_name() ?: config('app.name', 'نظام سند المالي') }}@endif</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">

    {{-- أيقونة التبويب الرسمية (Favicon) مستمدة تلقائياً من شعار الصندوق --}}
    @if(fund_logo())
        <link rel="icon" href="{{ fund_logo() }}">
        <link rel="apple-touch-icon" href="{{ fund_logo() }}">
    @else
        <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    @endif
    
    {{-- الخطوط المحلية مع دعم العمل بدون إنترنت 100% (Offline Fonts Stack) --}}
    <link rel="stylesheet" href="{{ asset('fonts/fonts.css') }}">

    {{-- الأصول والمكتبات الأساسية محملة محلياً بالكامل لتعمل بكفاءة بدون اتصال بالإنترنت --}}
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
    @if(app()->getLocale() == 'ar')
        <link rel="stylesheet" href="{{ asset('vendor/bootstrap/css/bootstrap.rtl.min.css') }}">
    @else
        <link rel="stylesheet" href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}">
    @endif
    <link rel="stylesheet" href="{{ asset('vendor/flatpickr/flatpickr.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/select2/css/select2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/select2/css/select2-bootstrap-5-theme.min.css') }}">
    <script src="{{ asset('vendor/jquery/jquery.min.js') }}"></script>

    {{-- نظام السمات الفائق: تحميل CSS المولد ديناميكياً لكل هوية بصرية --}}
    @if(isset($activeTheme))
        <link rel="stylesheet" href="{{ route('theme.css', $activeTheme->slug) }}">
    @endif

    <style>
        /* حجز مساحة دائمة لشريط التمرير لمنع التذبذب والوميض في المتصفحات (Layout Thrashing Fix) */
        html {
            overflow-y: scroll;
        }

        body {
            min-height: 100vh;
            overflow-x: hidden;
        }

        /* استقرار تام للنوافذ المنبثقة ومنع الاهتزاز والوميض في RTL */
        body.modal-open {
            overflow: hidden !important;
            padding-right: 0 !important;
            padding-left: 0 !important;
        }

        body.modal-open[style] {
            padding-right: 0 !important;
            padding-left: 0 !important;
        }

        .modal-open .fixed-top,
        .modal-open .fixed-bottom,
        .modal-open .is-fixed,
        .modal-open header,
        .modal-open .snow-topbar,
        .modal-open .brutalist-nav {
            padding-right: 0 !important;
            padding-left: 0 !important;
        }

        /* ضمان بقاء النافذة المنبثقة وخلفيتها في قمة الترتيب البصري وتفادي تداخل العناصر */
        .modal-backdrop {
            z-index: 1050 !important;
        }

        .modal {
            z-index: 1060 !important;
            overflow-x: hidden !important;
            overflow-y: auto !important;
        }

        /* تعطيل التحويلات الحركية للبطاقات أثناء فتح النافذة لمنع كسر Stacking Context */
        body.modal-open .card,
        body.modal-open .ui-card,
        body.modal-open .btn,
        body.modal-open .table {
            transform: none !important;
            transition: none !important;
        }

        /* ضبط القوائم المنسدلة: تمرير عمودي مستقل ومستقر لمنع انقطاع القوائم الطويلة في الشاشات والصفحات القصيرة */
        .dropdown-menu {
            z-index: 1050;
            max-height: calc(100vh - 85px);
            overflow-y: auto !important;
            overflow-x: hidden !important;
            overscroll-behavior: contain;
            -webkit-overflow-scrolling: touch;
            scrollbar-width: thin;
            scrollbar-color: rgba(100, 116, 139, 0.4) transparent;
        }

        .dropdown-menu::-webkit-scrollbar {
            width: 6px;
        }

        .dropdown-menu::-webkit-scrollbar-track {
            background: rgba(0, 0, 0, 0.03);
            border-radius: 4px;
        }

        .dropdown-menu::-webkit-scrollbar-thumb {
            background-color: rgba(100, 116, 139, 0.4);
            border-radius: 6px;
        }

        .dropdown-menu::-webkit-scrollbar-thumb:hover {
            background-color: rgba(100, 116, 139, 0.7);
        }
        .content-wrapper { padding: var(--content-padding, 0.85rem 1.25rem); max-width: 100%; }

        @media print {
            .snow-topbar,
            .unslop-topbar,
            .unslop-sidebar,
            .ember-sidebar,
            .brutalist-nav,
            .cyber-topbar,
            .snow-cartoon-sidebar,
            .step1-sidebar,
            .categorized-sidebar,
            .emplyee_sidebar,
            header,
            nav,
            footer,
            .navbar,
            .d-print-none,
            .btn {
                display: none !important;
            }

            html, body {
                background: #ffffff !important;
                color: #000000 !important;
                min-height: 0 !important;
                height: auto !important;
                overflow: visible !important;
                padding: 0 !important;
                margin: 0 !important;
            }

            .content-wrapper {
                padding: 0 !important;
                margin: 0 !important;
                max-width: 100% !important;
            }

            body.is-trial-license::after {
                content: "{{ isset($sanadLicense) ? ($sanadLicense['watermark_text'] ?? 'نسخة تجريبية غير مصرح بالاعتماد المالي الرسمي') : 'نسخة تجريبية' }}";
                position: fixed;
                top: 45%;
                left: 5%;
                right: 5%;
                font-size: 3rem;
                color: rgba(220, 38, 38, 0.18) !important;
                text-align: center;
                transform: rotate(-25deg);
                z-index: 999999;
                pointer-events: none;
                font-weight: 900;
                border: 4px dashed rgba(220, 38, 38, 0.25);
                padding: 1.5rem;
                border-radius: 1rem;
            }
        }
    </style>
    @stack('styles')
</head>
<body data-theme="{{ $activeTheme?->slug ?? 'default' }}" class="{{ (isset($sanadLicense) && ($sanadLicense['watermark'] ?? false)) ? 'is-trial-license' : '' }}">
@if(isset($sanadLicense) && ($sanadLicense['type'] ?? '') === 'trial')
    <div class="py-1 px-3 text-center text-dark d-flex justify-content-between align-items-center shadow-sm" style="background: linear-gradient(90deg, #fef08a 0%, #fde047 50%, #fef08a 100%); border-bottom: 2px solid #ca8a04; font-size: 0.85rem; z-index: 1050; position: relative;">
        <span><i class="fas fa-shield-alt text-warning me-1"></i> <strong>نسخة تجريبية تقييمية:</strong> مصرح بالاستخدام حتى {{ $sanadLicense['expires_at'] ?? 'نهاية المدة' }} (متبقي {{ $sanadLicense['days_remaining'] ?? 0 }} يوم) — الحد الأقصى: {{ $sanadLicense['max_members'] ?? 50 }} عضواً</span>
        <a href="{{ route('license.activate') }}" class="btn btn-sm btn-dark py-0 px-2 fw-bold" style="font-size: 0.75rem;">تفعيل النسخة الكاملة</a>
    </div>
@endif
@php
    $navType = session('active_nav_override') ?: $activeTheme?->token('layout.nav', 'snow_cartoon_topbar');
    if ($navType === 'topbar' || empty($navType)) {
        $navType = 'snow_cartoon_topbar';
    } elseif ($navType === 'sidebar') {
        $navType = 'categorized_sidebar';
    }
    $isSidebar = in_array($navType, ['executive_sidebar', 'cyber_compact', 'categorized_sidebar', 'step1_sidebar', 'snow_cartoon_sidebar', 'emplyee_sidebar', 'unslop_sidebar', 'ember_sidebar']);
@endphp

@if($isSidebar)
    {{-- تخطيط القائمة الجانبية (Sidebar Layout) --}}
    <div class="d-flex" style="min-height: 100vh;">
        @if(view()->exists("layouts.navbars.{$navType}"))
            @include("layouts.navbars.{$navType}")
        @else
            @include("layouts.navbars.categorized_sidebar")
        @endif

        <div class="flex-grow-1 d-flex flex-column" style="min-width: 0; background-color: var(--c-bg, #f8f9fa);">
            {{-- شريط علوي خفيف للمعلومات والإعدادات --}}
            <header class="d-flex align-items-center justify-content-between px-4 py-2 border-bottom" style="background-color: var(--c-surface, #fff); border-color: var(--c-border, #e2e8f0) !important; min-height: 56px;">
                <div class="d-flex align-items-center gap-2">
                    @if(fund_logo())
                        <img src="{{ fund_logo() }}" alt="Logo" style="max-height: 28px;" class="me-1 rounded">
                    @else
                        <i class="fas fa-landmark text-muted"></i>
                    @endif
                    <span class="fw-bold" style="color: var(--c-text, #000);">{{ fund_name() ?: config('app.name', 'نظام سند المالي') }}</span>
                    <span class="badge bg-secondary bg-opacity-10 text-muted border ms-2" style="font-size: 0.72rem;">{{ $activeTheme?->name ?? 'الافتراضي' }}</span>
                </div>
                <div class="d-flex align-items-center gap-2">
                    @can('settings.branding.manage')
                    <form action="{{ route('branding.layout.switch') }}" method="POST" class="m-0 d-none d-sm-block">
                        @csrf
                        <input type="hidden" name="nav_mode" value="unslop_topbar">
                        <button type="submit" class="btn btn-sm btn-outline-secondary" title="التبديل إلى الشريط العلوي (56px)">
                            <i class="fas fa-window-maximize me-1"></i> شريط علوي
                        </button>
                    </form>
                    @endcan
                    @auth
                    <div class="text-end d-none d-md-block">
                        <div class="fw-bold small mb-0"><i class="fas fa-user-circle text-primary me-1"></i> {{ auth()->user()->name }}</div>
                        <small class="text-muted" style="font-size: 0.72rem;">{{ auth()->user()->roles->first()?->display_name ?? 'مستخدم' }}</small>
                    </div>
                    @endauth
                    <div class="dropdown">
                        <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown"><i class="fas fa-sliders-h me-1"></i> الإعدادات والنظام</button>
                        <ul class="dropdown-menu dropdown-menu-end shadow">
                            <li><a class="dropdown-item fw-bold text-primary" href="{{ route('branding.index') }}"><i class="fas fa-palette me-1"></i> 🎨 إدارة الهويات البصرية والسمات</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item fw-bold text-primary" href="{{ route('settings.index') }}"><i class="fas fa-building me-1"></i> إدارة الصندوق واللائحة التنفيذية</a></li>
                            <li><a class="dropdown-item fw-bold" href="{{ route('organization.index') }}"><i class="fas fa-sitemap me-1"></i> الهيكل التنظيمي والجهات والإدارات</a></li>
                            <li><a class="dropdown-item fw-bold" href="{{ route('actuarial_studies.index') }}"><i class="fas fa-chart-line me-1"></i> الدراسات الاكتوارية وفحص المركز</a></li>
                            <li><a class="dropdown-item fw-bold text-danger" href="{{ route('audit-logs.index') }}"><i class="fas fa-user-secret me-1"></i> سجل التدقيق والمراقبة (Audit Logs)</a></li>
                            <li><a class="dropdown-item fw-bold" href="{{ route('settings.signatures.index') }}">✍️ إدارة التوقيعات</a></li>
                            <li><a class="dropdown-item fw-bold" href="{{ url('/subscription-types') }}">📑 بنود الاشتراكات</a></li>
                            <li><a class="dropdown-item fw-bold" href="{{ route('payment-methods.index') }}">💳 طرق الدفع وربط الحسابات</a></li>
                            <li><a class="dropdown-item fw-bold text-danger" href="{{ route('monthly_closings.index') }}"><i class="fas fa-lock me-1"></i> إغلاق الشهور المحاسبية</a></li>
                            <li><a class="dropdown-item fw-bold text-success" href="{{ route('migration.index') }}"><i class="fas fa-file-import me-1"></i> منصة الهجرة التاريخية والفحص الذكي</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item fw-bold text-primary" href="{{ route('users.index') }}"><i class="fas fa-user-shield me-1"></i> المستخدمين والصلاحيات</a></li>
                            <li><a class="dropdown-item fw-bold text-success" href="{{ route('settings.backups.index') }}"><i class="fas fa-database me-1"></i> النسخ الاحتياطي</a></li>
                            <li><a class="dropdown-item fw-bold" href="{{ route('attachments.index') }}"><i class="fas fa-archive me-1"></i> الأرشيف الإلكتروني والمستندات</a></li>
                            <li><a class="dropdown-item fw-bold text-info" href="{{ route('ai.dashboard') }}"><i class="fas fa-robot me-1"></i> المساعد الذكي وتحليل البيانات (AI)</a></li>
                            <li><a class="dropdown-item fw-bold text-secondary" href="{{ route('help.index') }}"><i class="fas fa-question-circle me-1"></i> المساعدة والدليل</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item fw-bold text-dark" href="{{ route('about') }}"><i class="fas fa-info-circle text-primary me-1"></i> عن النظام (About)</a></li>
                        </ul>
                    </div>
                </div>
            </header>

            {{-- شريط تنبيه وضع المعاينة الحية إذا كان نشطاً --}}
            @if(session()->has('active_theme_slug'))
            <div class="alert alert-warning m-3 mb-0 d-flex justify-content-between align-items-center py-2 px-3 border-2 border-warning">
                <div class="small fw-bold">
                    <i class="fas fa-eye me-1"></i> وضع المعاينة الحية نشط: <strong>{{ $activeTheme?->name }}</strong>
                </div>
                <div class="d-flex gap-2">
                    <form action="{{ route('branding.theme.activate', $activeTheme->id) }}" method="POST" class="d-inline">
                        @csrf
                        <button type="submit" class="btn btn-success btn-sm py-0 px-2 fw-bold" style="font-size: 0.8rem;">اعتماد كثيم افتراضي</button>
                    </form>
                    <form action="{{ route('branding.theme.reset_preview') }}" method="POST" class="d-inline">
                        @csrf
                        <button type="submit" class="btn btn-outline-dark btn-sm py-0 px-2" style="font-size: 0.8rem;">إلغاء المعاينة</button>
                    </form>
                </div>
            </div>
            @endif

            <main class="content-wrapper flex-grow-1">
                @yield('content')
            </main>
        </div>
    </div>
@else
    {{-- تخطيط القائمة العلوية (Topbar / Floating Island) --}}
    @if(session()->has('active_theme_slug'))
    <div class="alert alert-warning m-2 mb-0 d-flex justify-content-between align-items-center py-2 px-3 border-2 border-warning">
        <div class="small fw-bold">
            <i class="fas fa-eye me-1"></i> وضع المعاينة الحية نشط: <strong>{{ $activeTheme?->name }}</strong>
        </div>
        <div class="d-flex gap-2">
            <form action="{{ route('branding.theme.activate', $activeTheme->id) }}" method="POST" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-success btn-sm py-0 px-2 fw-bold" style="font-size: 0.8rem;">اعتماد كثيم افتراضي</button>
            </form>
            <form action="{{ route('branding.theme.reset_preview') }}" method="POST" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-outline-dark btn-sm py-0 px-2" style="font-size: 0.8rem;">إلغاء المعاينة</button>
            </form>
        </div>
    </div>
    @endif

    @if(view()->exists("layouts.navbars.{$navType}"))
        @include("layouts.navbars.{$navType}")
    @else
        @include("layouts.navbars.snow_cartoon_topbar")
    @endif

    <main class="container-fluid px-3 px-md-4 py-2 content-wrapper">
        @yield('content')
    </main>
@endif
    <script src="{{ asset('vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('vendor/select2/js/select2.min.js') }}"></script>
    <script src="{{ asset('vendor/flatpickr/flatpickr.min.js') }}"></script>
    <script src="{{ asset('vendor/chartjs/chart.umd.min.js') }}"></script>
    
<script>
        // ─── رفع ونقل كافة النوافذ المنبثقة تلقائياً إلى المستوى الرئيسي في <body> ───
        // هذا الإجراء يحل جذرياً تداخل النوافذ مع الجداول أو البطاقات ذات التحويلات الحركية (Transforms)
        function relocateModalsToBody() {
            document.querySelectorAll('.modal').forEach(function(modalEl) {
                if (modalEl.parentElement !== document.body && modalEl.id !== 'globalImportProgressModal') {
                    document.body.appendChild(modalEl);
                }
            });
        }

        // نقل أي نافذة ديناميكية قبل فتحها مباشرة
        document.addEventListener('show.bs.modal', function(e) {
            if (e.target && e.target.parentElement !== document.body && e.target.id !== 'globalImportProgressModal') {
                document.body.appendChild(e.target);
            }
        });

        // تنظيف الخلفيات والحالات العالقة عند إغلاق النوافذ
        document.addEventListener('hidden.bs.modal', function() {
            if (!document.querySelector('.modal.show')) {
                document.body.classList.remove('modal-open');
                document.querySelectorAll('.modal-backdrop').forEach(function(b) { b.remove(); });
                document.body.style.paddingRight = '';
                document.body.style.paddingLeft = '';
                document.body.style.overflow = '';
            }
        });

        // ─── ضبط التمرير الرأسي المستقل لكافة القوائم المنسدلة بما يناسب المساحة المتاحة في الشاشة ───
        document.addEventListener('show.bs.dropdown', function (e) {
            const toggle = e.target;
            const menu = toggle.nextElementSibling?.classList.contains('dropdown-menu')
                ? toggle.nextElementSibling
                : (toggle.parentElement?.querySelector('.dropdown-menu') || document.querySelector(`[aria-labelledby="${toggle.id}"]`));
            
            if (menu) {
                const rect = toggle.getBoundingClientRect();
                const spaceBelow = window.innerHeight - rect.bottom - 15;
                const spaceAbove = rect.top - 15;
                const maxAvailable = Math.max(spaceBelow, spaceAbove, 240);
                const calculatedMaxHeight = Math.min(maxAvailable, window.innerHeight - 80);
                menu.style.maxHeight = `${calculatedMaxHeight}px`;
                menu.style.overflowY = 'auto';
                menu.style.overflowX = 'hidden';
            }
        });

        document.addEventListener("DOMContentLoaded", function() {
            relocateModalsToBody();
            flatpickr(".custom-date, .flatpickr-date", { dateFormat: "Y-m-d", allowInput: true });
            
            if ($.fn.select2) {
                // 1. القوائم العادية (مع استهداف عناصر select حصراً ودعم البحث بالعربية)
                $('select.select2').each(function() {
                    if (!$(this).hasClass('select2-hidden-accessible')) {
                        var modalParent = $(this).closest('.modal');
                        $(this).select2({ 
                            theme: "bootstrap-5", 
                            dir: "{{ app()->getLocale() == 'ar' ? 'rtl' : 'ltr' }}",
                            width: $(this).data('width') || (this.style.width || '100%'),
                            dropdownParent: modalParent.length ? modalParent : undefined,
                            language: {
                                noResults: function() { return 'لا توجد نتائج مطابقة للبحث'; },
                                searching: function() { return 'جارٍ البحث...'; }
                            }
                        });
                    }
                });

                // 2. محرك البحث الذكي (Ajax) للأعضاء (مع استهداف عناصر select حصراً)
                $('select.select2-ajax-members').each(function() {
                    if (!$(this).hasClass('select2-hidden-accessible')) {
                        var modalParent = $(this).closest('.modal');
                        $(this).select2({
                            theme: "bootstrap-5",
                            dir: "{{ app()->getLocale() == 'ar' ? 'rtl' : 'ltr' }}",
                            dropdownParent: modalParent.length ? modalParent : undefined,
                            placeholder: 'ابحث بالرقم القومي، الاسم، أو الكود...',
                            allowClear: true,
                            minimumInputLength: 2,
                            language: {
                                inputTooShort: function() { return 'الرجاء إدخال حرفين أو رقمين على الأقل...'; },
                                noResults: function() { return 'لم يتم العثور على عضو مطابق.'; },
                                searching: function() { return 'جاري البحث في القاعدة...'; }
                            },
                            ajax: {
                                url: "{{ route('members.search.ajax') }}",
                                dataType: 'json',
                                delay: 250,
                                data: function (params) { return { q: params.term }; },
                                processResults: function (data) { return { results: data }; },
                                cache: true
                            }
                        });
                    }
                });
            }

            var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
            var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl);
            });

            // التمييز التلقائي الذكي للأرقام المالية (الموجب والسالب والأرباح والخسائر)
            document.querySelectorAll('td, .financial-amount, .font-monospace').forEach(function(el) {
                if (el.children.length === 0) {
                    var txt = el.textContent.trim();
                    if (/^-\s*[\d,]+(\.\d+)?/.test(txt) || /^\([\d,]+(\.\d+)?\)/.test(txt)) {
                        el.classList.add('text-danger', 'fw-bold');
                    } else if (/^\+\s*[\d,]+(\.\d+)?/.test(txt)) {
                        el.classList.add('text-success', 'fw-bold');
                    }
                }
            });

            // نافذة ومؤشر التقدم والعداد الحي للعمليات الكبيرة ورفع الملفات
            window.showGlobalProgressModal = function(title, desc, statusText) {
                var progressModalEl = document.getElementById('globalImportProgressModal');
                if (!progressModalEl || typeof bootstrap === 'undefined') return;
                
                if (title) document.getElementById('globalProgressTitle').textContent = title;
                if (desc) document.getElementById('globalProgressDesc').textContent = desc;
                if (statusText) document.getElementById('globalProgressStatusText').textContent = statusText;
                
                var pBar = document.getElementById('globalProgressBar');
                var pPercent = document.getElementById('globalProgressPercent');
                var current = 8;
                if (pBar) pBar.style.width = current + '%';
                if (pPercent) pPercent.textContent = current + '%';
                
                var interval = setInterval(function() {
                    if (current < 35) {
                        current += Math.floor(Math.random() * 8) + 5;
                    } else if (current < 75) {
                        current += Math.floor(Math.random() * 5) + 3;
                    } else if (current < 94) {
                        current += Math.floor(Math.random() * 3) + 1;
                    }
                    if (current >= 95) {
                        current = 95;
                        clearInterval(interval);
                    }
                    if (pBar) pBar.style.width = current + '%';
                    if (pPercent) pPercent.textContent = current + '%';
                }, 220);

                var progressModal = bootstrap.Modal.getInstance(progressModalEl) || new bootstrap.Modal(progressModalEl);
                progressModal.show();
            };

            // تشغيل مؤشر التقدم التلقائي للنماذج المؤهلة
            document.querySelectorAll('form[enctype="multipart/form-data"], form[data-progress-modal="true"]').forEach(function(form) {
                form.addEventListener('submit', function(e) {
                    if (typeof form.checkValidity === 'function' && !form.checkValidity()) {
                        return; // إذا كانت هناك حقول إلزامية فارغة، يترك المتصفح يظهر تنبيهاته
                    }
                    var fileInput = form.querySelector('input[type="file"]');
                    var requiresFile = form.hasAttribute('enctype') && form.getAttribute('enctype') === 'multipart/form-data' && !form.hasAttribute('data-progress-modal');
                    
                    if (requiresFile && (!fileInput || fileInput.files.length === 0)) {
                        return;
                    }

                    var submitBtns = form.querySelectorAll('button[type="submit"], input[type="submit"]');
                    submitBtns.forEach(function(btn) { 
                        btn.disabled = true; 
                        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> جارٍ المعالجة...';
                    });

                    var title = form.getAttribute('data-progress-title') || 'جاري فحص ومعالجة البيانات...';
                    var desc = form.getAttribute('data-progress-desc') || 'يرجى الانتظار، يقوم النظام بمطابقة السجلات وتطبيق القواعد الحسابية واللائحية...';
                    var status = form.getAttribute('data-progress-status') || 'جارٍ التنفيذ والتسجيل...';
                    
                    window.showGlobalProgressModal(title, desc, status);
                });
            });
        });
    </script>

    <!-- النافذة المنبثقة لمؤشر تقدم الاستيراد والرفع الحي وعداد الاكتمال -->
    <div class="modal fade text-center" id="globalImportProgressModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-hidden="true" dir="rtl">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg p-4">
                <div class="modal-body p-3">
                    <div class="spinner-border text-primary mb-3" style="width: 3.5rem; height: 3.5rem;" role="status">
                        <span class="visually-hidden">جاري المعالجة...</span>
                    </div>
                    <h5 class="fw-bold text-dark mb-2" id="globalProgressTitle">جاري فحص واستيراد البيانات...</h5>
                    <p class="text-muted small mb-3" id="globalProgressDesc">يرجى الانتظار، يقوم النظام بمطابقة السجلات وتطبيق القواعد الحسابية واللائحية والتدقيق القومي للرقم القومي والأجور.</p>
                    
                    <!-- عداد اكتمال التحميل الرقمي وشريط التقدم -->
                    <div class="d-flex justify-content-between align-items-center mb-1 small px-1 font-monospace">
                        <span class="text-muted fw-bold" id="globalProgressStatusText">جارٍ المعالجة في الخادم...</span>
                        <span class="fw-bold text-primary fs-6" id="globalProgressPercent">0%</span>
                    </div>
                    <div class="progress" style="height: 12px; border-radius: 6px;">
                        <div class="progress-bar progress-bar-striped progress-bar-animated bg-primary" id="globalProgressBar" role="progressbar" style="width: 0%"></div>
                    </div>
                    <small class="text-secondary d-block mt-3 opacity-75">لا تقم بإغلاق المتصفح أو تحديث الصفحة حتى اكتمال العملية بنجاح.</small>
                </div>
            </div>
        </div>
    </div>
    <script>
        // ضبط اسم الملف الافتراضي عند الطباعة وحفظ PDF
        window.addEventListener('beforeprint', function () {
            const printMeta = document.querySelector('meta[name="print-title"]')?.getAttribute('content')
                           || document.querySelector('[data-print-title]')?.getAttribute('data-print-title');
            if (printMeta) {
                window.__origDocTitle = document.title;
                document.title = printMeta;
            }
        });
        window.addEventListener('afterprint', function () {
            if (window.__origDocTitle) {
                document.title = window.__origDocTitle;
            }
        });
    </script>
    @stack('scripts')
</body>
</html>