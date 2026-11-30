<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'تقرير رسمي — صندوق التأمين الخاص للعاملين بالهيئة العامة للطرق والكباري')</title>

    {{-- أيقونة التبويب الرسمية (Favicon) --}}
    @if(fund_logo())
        <link rel="icon" href="{{ fund_logo() }}">
    @else
        <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    @endif

    <!-- الأصول المحلية المستقلة 100% دون أي اتصال خارجي -->
    <link rel="stylesheet" href="{{ asset('fonts/fonts.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/css/bootstrap.rtl.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">

    <style>
        /* ========================================================
           قالب الطباعة الموحد — صندوق التأمين الخاص (قرار 548 لسنة 1994)
           معايير الطباعة: A4 رسمي، تباين عالي، اقتصادي الحبر، محلي 100%
           ======================================================== */
        :root {
            --bs-body-font-family: 'Cairo', 'Tajawal', 'Segoe UI', Tahoma, sans-serif;
        }

        body {
            font-family: var(--bs-body-font-family);
            direction: rtl;
            text-align: right;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        @php
            $currentOrientation = $orientation ?? trim($__env->yieldContent('page-orientation', 'landscape'));
            $isLandscapeLayout = ($currentOrientation === 'landscape');
        @endphp

        @page {
            size: A4 {{ $isLandscapeLayout ? 'landscape' : 'portrait' }};
            margin: 6mm 8mm 6mm 8mm;
        }

        @media print {
            *, *::before, *::after {
                box-sizing: border-box !important;
            }

            html, body {
                background-color: #ffffff !important;
                color: #000000 !important;
                font-size: 9pt;
                margin: 0 !important;
                padding: 0 !important;
                width: 100% !important;
                overflow: visible !important;
            }

            .d-print-none,
            .no-print,
            .print-toolbar {
                display: none !important;
            }

            .table-responsive {
                overflow: visible !important;
            }

            .badge {
                white-space: normal !important;
                max-width: 100% !important;
            }

            .print-container {
                width: 100% !important;
                max-width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
                box-shadow: none !important;
                border: none !important;
                background: transparent !important;
                overflow: visible !important;
            }

            .print-page-sheet {
                page-break-after: always !important;
                break-after: page !important;
                page-break-inside: auto !important;
                break-inside: auto !important;
                margin: 0 !important;
                padding: 3mm 4mm !important;
                border: none !important;
                box-shadow: none !important;
                width: 100% !important;
                min-height: auto !important;
                display: block !important;
                box-sizing: border-box !important;
            }

            .print-page-sheet:last-child {
                page-break-after: auto !important;
                break-after: auto !important;
            }

            .table {
                width: 100% !important;
                border-collapse: collapse !important;
                color: #000000 !important;
            }

            .table-bordered th,
            .table-bordered td {
                border: 1px solid #cbd5e1 !important;
            }

            .table thead th {
                background-color: #f1f5f9 !important;
                color: #000000 !important;
                border-bottom: 2px solid #94a3b8 !important;
                font-weight: 700 !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            .page-break {
                page-break-after: always !important;
                break-after: page !important;
            }

            .avoid-break {
                page-break-inside: avoid !important;
            }
        }

        @media screen {
            body {
                background-color: #f1f5f9;
                color: #1e293b;
                padding: 16px 0 40px;
            }

            .print-toolbar {
                max-width: {{ $isLandscapeLayout ? '297mm' : '210mm' }};
                margin: 0 auto 16px auto;
                padding: 0 4px;
            }

            .print-container {
                max-width: {{ $isLandscapeLayout ? '297mm' : '210mm' }};
                margin: 0 auto;
                background: #ffffff;
                padding: {{ $isLandscapeLayout ? '10mm 12mm' : '16mm 14mm' }};
                box-shadow: 0 4px 15px rgba(0, 0, 0, 0.06);
                border-radius: 6px;
                border: 1px solid #e2e8f0;
                position: relative;
            }

            /* عندما يحتوي الحاوي على أوراق صفحات منفصلة A4 Sheets */
            .print-container:has(.print-page-sheet),
            .print-container.has-sheets {
                background: transparent !important;
                border: none !important;
                box-shadow: none !important;
                padding: 0 !important;
                max-width: 100% !important;
            }

            .print-page-sheet {
                background: #ffffff;
                width: {{ $isLandscapeLayout ? '297mm' : '210mm' }};
                max-width: {{ $isLandscapeLayout ? '297mm' : '210mm' }};
                min-height: {{ $isLandscapeLayout ? '200mm' : '287mm' }};
                margin: 0 auto 28px auto;
                padding: {{ $isLandscapeLayout ? '7mm 10mm 7mm 10mm' : '10mm 12mm 8mm 12mm' }};
                box-shadow: 0 4px 20px rgba(0, 0, 0, 0.10);
                border: 1px solid #cbd5e1;
                border-radius: 4px;
                position: relative;
                display: flex;
                flex-direction: column;
                justify-content: space-between;
                box-sizing: border-box;
            }

            .print-page-sheet:last-child {
                margin-bottom: 40px;
            }

            .sheet-badge {
                position: absolute;
                top: -12px;
                right: 14px;
                background: #1e293b;
                color: #ffffff;
                font-size: 7.5pt;
                font-weight: 700;
                padding: 2px 10px;
                border-radius: 12px;
                box-shadow: 0 2px 5px rgba(0,0,0,0.15);
                letter-spacing: 0.2px;
                z-index: 10;
            }
        }

        .sheet-footer {
            margin-top: auto;
            border-top: 1px solid #cbd5e1;
            padding-top: 4px;
            font-size: 7.5pt;
            color: #64748b;
        }

        @yield('custom-styles')
    </style>
</head>
<body>

    @if(!trim($__env->yieldContent('hide-default-toolbar')))
    <!-- شريط أدوات الشاشة (يختفي في الطباعة) -->
    <div class="print-toolbar d-print-none d-flex justify-content-between align-items-center">
        <div>
            <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('reports.index') }}" class="btn btn-sm btn-outline-secondary fw-bold">
                <i class="fas fa-arrow-right me-1"></i> عودة
            </a>
        </div>
        <div class="d-flex align-items-center gap-2">
            @yield('toolbar-actions')
            <button onclick="window.print()" class="btn btn-sm btn-primary fw-bold px-3 shadow-sm">
                <i class="fas fa-print me-1"></i> طباعة المستند (A4)
            </button>
        </div>
    </div>
    @endif

    <!-- الحاوية الورقية للتقرير -->
    <main class="print-container @yield('container-class')">
        @yield('header')
        @yield('content')
        @yield('footer')
    </main>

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
    @yield('scripts')
</body>
</html>
