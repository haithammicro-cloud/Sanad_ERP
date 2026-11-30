<style>
    /* تنسيق موحد وواضح التباين لرؤوس الجداول القابلة للفرز في كافة السمات */
    .report-sortable-table thead th {
        background-color: #f1f5f9 !important;
        color: #0f172a !important;
        border-color: #cbd5e1 !important;
        border-bottom: 2px solid #334155 !important;
        vertical-align: middle !important;
    }
    .report-sortable-table thead th .sortable-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 8px;
        width: 100%;
        padding: 11px 14px;
        color: #0f172a !important;
        font-weight: 700;
        text-decoration: none;
        transition: background-color 0.18s ease-in-out, color 0.18s ease-in-out;
    }
    .report-sortable-table thead th .sortable-header.text-danger {
        color: #b91c1c !important;
    }
    .report-sortable-table thead th .sortable-header.text-success {
        color: #15803d !important;
    }
    .report-sortable-table thead th .sortable-header:hover {
        background-color: #e2e8f0 !important;
        color: #1d4ed8 !important;
    }
    .report-sortable-table thead th .sortable-header.text-danger:hover {
        color: #991b1b !important;
    }
    .report-sortable-table thead th .sortable-header.text-success:hover {
        color: #166534 !important;
    }

    @media print {
        body { background-color: #ffffff !important; }
        .card { box-shadow: none !important; border: 1px solid #cbd5e1 !important; }
        .report-sortable-table thead th {
            background-color: #e2e8f0 !important;
            color: #000000 !important;
            border-bottom: 2px solid #000000 !important;
        }
        .report-sortable-table thead th .sortable-header {
            color: #000000 !important;
            padding: 6px;
            justify-content: center;
        }
        .report-sortable-table thead th .sortable-header i {
            display: none !important;
        }
        .badge {
            border: 1px solid #000000;
            color: #000000 !important;
            background: transparent !important;
        }
    }
</style>
