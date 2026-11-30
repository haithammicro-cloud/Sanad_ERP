
<style>
    /* تخصيص مظهر التبويبات لتكون أزرار تفاعلية بارزة ومميزة */
    .statement-tabs-wrapper {
        background: #f8fafc;
        border: 2px solid #e2e8f0;
        border-radius: 12px;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.04);
    }
    .custom-statement-nav .nav-link {
        color: #1e293b;
        background-color: #ffffff;
        border: 1.5px solid #cbd5e1;
        border-radius: 8px;
        font-weight: 700;
        font-size: 0.92rem;
        padding: 9px 12px;
        transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
        cursor: pointer;
    }
    .custom-statement-nav .nav-link:hover {
        background-color: #f1f5f9;
        border-color: #0d6efd;
        color: #0d6efd;
        transform: translateY(-2px);
        box-shadow: 0 4px 10px rgba(13, 110, 253, 0.16);
    }
    .custom-statement-nav .nav-link:active {
        transform: translateY(0);
    }
    .custom-statement-nav .nav-link.active {
        background: linear-gradient(135deg, #0d6efd 0%, #0b5ed7 100%) !important;
        border-color: #0a58ca !important;
        color: #ffffff !important;
        box-shadow: 0 4px 12px rgba(13, 110, 253, 0.35) !important;
        position: relative;
    }
    .custom-statement-nav .nav-link.active::after {
        content: '';
        position: absolute;
        bottom: -6px;
        left: 50%;
        transform: translateX(-50%);
        width: 0;
        height: 0;
        border-left: 6px solid transparent;
        border-right: 6px solid transparent;
        border-top: 6px solid #0b5ed7;
    }
    .custom-statement-nav .nav-link.active .badge {
        background-color: #ffffff !important;
        color: #0d6efd !important;
        box-shadow: 0 1px 2px rgba(0,0,0,0.12);
    }
    .custom-statement-nav .nav-link .badge {
        transition: all 0.2s ease;
    }

    /* أنماط مصفوفة الاشتراكات الشهرية الذكية (Smart Subscriptions Matrix) */
    .smart-subscriptions-matrix {
        font-size: 0.88rem;
        table-layout: fixed;
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
    }
    .smart-subscriptions-matrix thead th {
        vertical-align: middle;
        padding: 6px 3px !important;
        border: 1px solid #dee2e6;
        text-align: center;
        font-size: 0.86rem;
        font-weight: 700;
    }
    .smart-subscriptions-matrix tbody td {
        vertical-align: middle;
        padding: 4px 3px !important;
        border: 1px solid #e9ecef;
        text-align: center;
    }
    .smart-subscriptions-matrix .col-month {
        width: 75px;
        min-width: 70px;
        max-width: 85px;
    }
    .smart-subscriptions-matrix .detail-th {
        width: 70px;
        min-width: 65px;
        max-width: 85px;
        font-size: 0.82rem;
        line-height: 1.25;
        white-space: normal;
        word-break: break-word;
    }
    .smart-subscriptions-matrix .col-total {
        width: 90px;
        min-width: 85px;
        max-width: 100px;
    }
    .smart-subscriptions-matrix .col-status {
        width: 70px;
        min-width: 65px;
        max-width: 80px;
    }
    .smart-subscriptions-matrix .col-actions {
        width: 120px;
        min-width: 110px;
        max-width: 130px;
    }
    .matrix-cell-input {
        width: 100%;
        height: 28px;
        border: 1px solid #ced4da;
        border-radius: 4px;
        padding: 2px 4px;
        font-size: 0.86rem;
        text-align: center;
        font-weight: 700;
        background-color: #ffffff;
        transition: all 0.15s ease-in-out;
    }
    .matrix-cell-input:focus {
        border-color: #0d6efd;
        background-color: #fffde7;
        box-shadow: 0 0 0 2px rgba(13, 110, 253, 0.25);
        outline: none;
    }
    .matrix-cell-input::-webkit-outer-spin-button,
    .matrix-cell-input::-webkit-inner-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }
    .matrix-cell-input[type=number] {
        -moz-appearance: textfield;
    }
    .smart-subscriptions-matrix .sticky-col {
        position: sticky;
        right: 0;
        z-index: 2;
        background-color: #f8f9fa !important;
        box-shadow: -2px 0 5px rgba(0, 0, 0, 0.05);
    }
    .smart-subscriptions-matrix thead .sticky-col {
        z-index: 3;
        background-color: #f1f5f9 !important;
    }
    .smart-subscriptions-matrix tfoot .sticky-col {
        z-index: 2;
        background-color: #e2e8f0 !important;
    }

    /* خلايا مصفوفة الـ 32 عاماً */
    .heatmap-cell-content {
        cursor: pointer;
        padding: 4px;
        border-radius: 3px;
        transition: transform 0.1s ease;
    }
    .heatmap-cell-content:hover {
        transform: scale(1.15);
        box-shadow: 0 2px 4px rgba(0,0,0,0.2);
    }
    .cell-paid { background-color: #d1e7dd; color: #0f5132; }
    .cell-unpaid { background-color: #f8d7da; color: #842029; }
    .cell-not-applicable { background-color: #f8f9fa; color: #adb5bd; }

    /* أنماط الطباعة الموفرة للحبر والواضحة */
    @media print {
        body { background-color: white !important; font-size: 11pt; color: #000 !important; }
        .navbar, .d-print-none, .custom-statement-nav, .btn, #decadeFilterButtons { display: none !important; }
        .card { border: 1px solid #000 !important; box-shadow: none !important; margin-bottom: 15px !important; }
        .card-header { background-color: #f8f9fa !important; color: #000 !important; border-bottom: 2px solid #000 !important; }
        .tab-content > .tab-pane {
            display: block !important;
            opacity: 1 !important;
            visibility: visible !important;
            margin-bottom: 25px !important;
            page-break-inside: avoid;
        }
        table { border-collapse: collapse !important; width: 100% !important; }
        th, td { border: 1px solid #333 !important; color: #000 !important; }
        thead th { background-color: #f0f0f0 !important; color: #000 !important; }
        .badge { border: 1px solid #000 !important; color: #000 !important; background: transparent !important; }
    }
</style>
