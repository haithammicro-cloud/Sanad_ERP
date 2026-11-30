<style>
    /* مساحة التوقيعات على الشاشة */
    .sig-space {
        height: 35px;
    }

    /* تنسيقات الطباعة الرسمية القياسية (A4 Portrait / High-Contrast Eco-Ink) — @page تُعرَّف في القالب المستدعي */

    @media print {
        *, *::before, *::after {
            box-sizing: border-box !important;
        }

        html, body {
            background: #ffffff !important;
            color: #000000 !important;
            font-size: 10.5px !important;
            line-height: 1.32 !important;
            margin: 0 !important;
            padding: 0 !important;
            height: auto !important;
            min-height: 0 !important;
            width: 100% !important;
            overflow: visible !important;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        .container, .container-fluid, .col-lg-10, .col-md-9, .content-wrapper {
            width: 100% !important;
            max-width: 100% !important;
            margin: 0 !important;
            padding: 0 !important;
            display: block !important;
            overflow: visible !important;
        }

        body > .container-fluid > .row,
        .container > .row {
            display: block !important;
            margin: 0 !important;
            width: 100% !important;
        }

        .print-area {
            position: static !important;
            width: 100% !important;
            max-width: 100% !important;
            box-shadow: none !important;
            border: none !important;
            margin: 0 !important;
            padding: 0 !important;
            background: #ffffff !important;
            display: block !important;
            overflow: visible !important;
            page-break-inside: auto !important;
            break-inside: auto !important;
        }

        .print-area > .card-body {
            padding: 0 !important;
            margin: 0 !important;
        }

        .print-area .table-responsive {
            overflow: visible !important;
            width: 100% !important;
        }

        /* الحفاظ على توزيع الشبكة الأفقية داخل المذكرة أثناء الطباعة */
        .print-area .row {
            display: flex !important;
            flex-wrap: wrap !important;
            width: 100% !important;
            margin-left: 0 !important;
            margin-right: 0 !important;
            --bs-gutter-x: 0.4rem !important;
            --bs-gutter-y: 0.35rem !important;
        }

        .print-area .col-md-3 {
            flex: 0 0 25% !important;
            width: 25% !important;
            max-width: 25% !important;
            padding: 2px 3px !important;
        }

        .print-area .col-md-4 {
            flex: 0 0 33.3333% !important;
            width: 33.3333% !important;
            max-width: 33.3333% !important;
            padding: 2px 3px !important;
        }

        .print-area .col-md-6 {
            flex: 0 0 50% !important;
            width: 50% !important;
            max-width: 50% !important;
            padding: 2px 3px !important;
        }

        .print-area .col-12 {
            flex: 0 0 100% !important;
            width: 100% !important;
            max-width: 100% !important;
        }

        .print-area .d-flex:not(.signatures-flex-row),
        .print-area .d-inline-flex {
            flex-wrap: wrap !important;
            gap: 4px !important;
        }

        .print-area .badge {
            white-space: normal !important;
            max-width: 100% !important;
            line-height: 1.3 !important;
            text-align: center !important;
        }

        .d-print-none,
        nav,
        header,
        footer,
        .navbar,
        .snow-topbar,
        .brutalist-nav,
        .cyber-topbar,
        .btn {
            display: none !important;
        }

        /* ترويسة المذكرة الرسمية */
        .memo-header {
            margin-top: 0 !important;
            margin-bottom: 6px !important;
            padding-bottom: 4px !important;
            border-bottom: 2px solid #2b4c7e !important;
            break-inside: avoid !important;
            page-break-inside: avoid !important;
        }

        .memo-header h4 {
            font-size: 15px !important;
            font-weight: bold !important;
            color: #2b4c7e !important;
            margin: 0 0 2px 0 !important;
        }

        .memo-header p {
            font-size: 10px !important;
            margin-bottom: 2px !important;
            color: #444 !important;
        }

        .memo-header .badge {
            font-size: 9.5px !important;
            padding: 2px 6px !important;
            border: 1px solid #2b4c7e !important;
            color: #2b4c7e !important;
            background-color: transparent !important;
        }

        /* الجداول العامة وجدول بيانات العضو */
        .print-area .table {
            width: 100% !important;
            margin-bottom: 5px !important;
            font-size: 10px !important;
            border: 1px solid #444 !important;
        }

        .print-area .table td,
        .print-area .table th {
            padding: 2.5px 5px !important;
            border: 1px solid #555 !important;
            vertical-align: middle !important;
            word-wrap: break-word !important;
            overflow-wrap: break-word !important;
        }

        .member-info-table .bg-light {
            background-color: #f2f4f7 !important;
            font-weight: bold !important;
            color: #111 !important;
        }

        /* البطاقات المحاسبية الداخلية */
        .print-area .card {
            margin-bottom: 5px !important;
            border: 1px solid #444 !important;
            box-shadow: none !important;
            background: #ffffff !important;
            break-inside: avoid !important;
            page-break-inside: avoid !important;
        }

        .print-area .card .card-body {
            padding: 5px 8px !important;
        }

        .print-area .p-3,
        .print-area .p-4 {
            padding: 5px 8px !important;
        }

        .print-break-inside-avoid,
        .print-area .alert,
        .net-benefit-box,
        .print-signatures,
        .print-signatures-block {
            break-inside: avoid !important;
            page-break-inside: avoid !important;
        }

        .print-area .table tr {
            break-inside: avoid !important;
            page-break-inside: avoid !important;
        }

        .print-area .card-header {
            padding: 3px 7px !important;
            font-size: 10.5px !important;
            font-weight: bold !important;
            background-color: #2b4c7e !important;
            color: #fff !important;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        .print-area .alert {
            margin-bottom: 5px !important;
            padding: 4px 6px !important;
            font-size: 10px !important;
        }

        /* صندوق صافي الميزة والتفقيط */
        .net-benefit-box {
            margin-top: 5px !important;
            padding: 5px 8px !important;
            border: 2px solid #198754 !important;
            background-color: #f8fcf9 !important;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        .net-benefit-box .fs-5 {
            font-size: 12px !important;
            font-weight: bold !important;
        }

        .net-benefit-box .fs-3 {
            font-size: 15px !important;
            font-weight: bold !important;
            color: #198754 !important;
        }

        .net-benefit-box .fs-6 {
            font-size: 10.5px !important;
        }

        /* التوقيعات الرسمية */
        .print-signatures {
            display: flex !important;
            margin-top: 8px !important;
            padding-top: 6px !important;
            border-top: 1px solid #444 !important;
        }
    }
</style>
