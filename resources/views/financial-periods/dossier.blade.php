<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الحزمة المالية الشاملة للميزانية العمومية والحسابات الختامية - سنة {{ $period->year }}</title>
    <link href="{{ asset('vendor/bootstrap/css/bootstrap.rtl.min.css') }}" rel="stylesheet">
    <link href="{{ asset('fonts/fonts.css') }}" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f1f5f9;
            color: #1e293b;
            font-size: 13px;
        }
        .dossier-wrapper {
            max-width: 1020px;
            margin: 20px auto;
        }
        .page-sheet {
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 35px 40px;
            margin-bottom: 25px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            position: relative;
        }
        .official-header {
            border-bottom: 2px solid #0f172a;
            padding-bottom: 12px;
            margin-bottom: 18px;
        }
        .header-title {
            font-size: 17px;
            font-weight: 800;
            color: #0f172a;
            margin-bottom: 3px;
        }
        .header-subtitle {
            font-size: 13px;
            color: #475569;
            margin-bottom: 0;
        }
        .section-bar {
            background-color: #0f172a;
            color: #ffffff;
            padding: 6px 12px;
            font-weight: bold;
            font-size: 13px;
            border-radius: 4px;
            margin-bottom: 12px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .table-dossier {
            width: 100%;
            margin-bottom: 14px;
            border-collapse: collapse;
        }
        .table-dossier th, .table-dossier td {
            border: 1px solid #cbd5e1;
            padding: 6px 10px;
            vertical-align: middle;
        }
        .table-dossier th {
            background-color: #f8fafc;
            color: #334155;
            font-weight: 700;
        }
        .money-cell {
            font-family: 'Consolas', monospace;
            font-weight: 700;
        }
        .signatures-grid {
            margin-top: 25px;
            border-top: 1px dashed #94a3b8;
            padding-top: 15px;
        }
        .sig-box {
            text-align: center;
            padding: 6px;
        }
        .sig-title {
            font-weight: 700;
            font-size: 12px;
            color: #334155;
            margin-bottom: 35px;
        }
        .sig-name {
            font-weight: 600;
            color: #0f172a;
            border-top: 1px dotted #94a3b8;
            display: inline-block;
            min-width: 140px;
            padding-top: 4px;
        }
        .doc-badge {
            font-size: 11px;
            padding: 3px 8px;
            border-radius: 4px;
            font-weight: 700;
            border: 1px solid #0f172a;
        }
        .forensic-box {
            border: 1px solid #94a3b8;
            background-color: #f8fafc;
            padding: 10px;
            font-size: 11px;
            border-radius: 4px;
            margin-top: 15px;
        }
        @page {
            size: A4 portrait;
            margin: 10mm;
        }
        @media print {
            *, *::before, *::after {
                box-sizing: border-box !important;
            }
            html, body {
                background: #ffffff !important;
                color: #000000 !important;
                font-size: 10.5px !important;
                margin: 0 !important;
                padding: 0 !important;
                width: 100% !important;
                overflow: visible !important;
            }
            .dossier-wrapper {
                width: 100% !important;
                max-width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
                overflow: visible !important;
            }
            .page-sheet {
                border: none !important;
                box-shadow: none !important;
                padding: 4px 2px !important;
                width: 100% !important;
                max-width: 100% !important;
                page-break-after: always !important;
                break-after: page !important;
                page-break-inside: auto !important;
                break-inside: auto !important;
                margin-bottom: 0 !important;
                overflow: visible !important;
            }
            .page-sheet:last-child {
                page-break-after: auto !important;
                break-after: auto !important;
            }
            .table-responsive {
                overflow: visible !important;
            }
            .table-dossier {
                width: 100% !important;
            }
            .table-dossier th,
            .table-dossier td {
                word-wrap: break-word !important;
                overflow-wrap: break-word !important;
                padding: 3px 5px !important;
                font-size: 10px !important;
            }
            .table-dossier tr,
            .official-header,
            .section-bar,
            .forensic-box,
            .signatures-grid,
            .print-signatures-block {
                page-break-inside: avoid !important;
                break-inside: avoid !important;
            }
            .badge {
                white-space: normal !important;
                max-width: 100% !important;
            }
            .no-print, .d-print-none {
                display: none !important;
            }
        }
    </style>
</head>
<body>

<!-- شريط التحكم العلوي (لا يظهر في الطباعة) -->
<div class="no-print bg-dark text-white py-3 px-4 shadow-sm mb-3">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div class="d-flex align-items-center gap-3">
            <a href="{{ route('financial-periods.closing', $period->id) }}" class="btn btn-outline-light btn-sm fw-bold">
                <i class="fas fa-arrow-right me-1"></i> معالج الإقفال السنوي
            </a>
            <a href="{{ route('financial-periods.index') }}" class="btn btn-outline-info btn-sm fw-bold">
                <i class="fas fa-calendar-alt me-1"></i> قائمة الفترات المالية
            </a>
            <span class="fs-6 fw-bold">
                📑 الحزمة المالية الشاملة للميزانية والحسابات الختامية - سنة {{ $period->year }}
            </span>
            <span class="badge {{ $period->status === 'closed' ? 'bg-success' : 'bg-warning text-dark' }} px-3 py-2">
                {{ $period->status === 'closed' ? '✓ سنة مالية مقفلة ومعتمدة رسمياً' : '⏳ مسودة ومعاينة قبل الإقفال' }}
            </span>
        </div>
        <div class="d-flex gap-2">
            <button onclick="window.print()" class="btn btn-success fw-bold px-4 shadow">
                <i class="fas fa-print me-1"></i> 🖨️ طباعة الحزمة المالية الرسمية كاملة (A4)
            </button>
        </div>
    </div>
</div>

<div class="dossier-wrapper">

    <!-- ========================================================================= -->
    <!-- المستند الأول: القوائم المالية الرسمية المعتمدة (الميزانية وقائمة الدخل) -->
    <!-- ========================================================================= -->
    <div class="page-sheet">
        <div class="official-header d-flex justify-content-between align-items-center">
            <div>
                <div class="header-title">الهيئة العامة للطرق والكباري</div>
                <div class="header-subtitle">صندوق التأمين الخاص للعاملين (قرار رقم 548 لسنة 1994)</div>
                <div class="small text-muted">الإدارة العامة للشئون المالية والحسابات - قسم الحسابات الختامية والميزانية</div>
            </div>
            <div class="text-start">
                <div class="doc-badge mb-1">المستند (1 من 3)</div>
                <div class="fw-bold font-monospace fs-6">القوائم المالية الختامية #{{ $period->year }}</div>
                <div class="small text-muted">تاريخ الإصدار: {{ $period->closed_at ? \Carbon\Carbon::parse($period->closed_at)->format('Y-m-d') : date('Y-m-d') }}</div>
            </div>
        </div>

        <div class="section-bar">
            <span>🏛️ قائمة المركز المالي (الميزانية العمومية الرسمية)</span>
            <span class="badge bg-light text-dark font-monospace">كما في تاريخ: {{ $endDate }}</span>
        </div>

        <!-- جدول المركز المالي (الميزانية العمومية) -->
        <div class="row g-2 mb-3">
            <!-- الأصول -->
            <div class="col-6">
                <table class="table-dossier">
                    <thead>
                        <tr class="table-primary text-center">
                            <th colspan="3">أولاً: الأصول والممتلكات (Assets)</th>
                        </tr>
                        <tr class="text-center" style="font-size: 0.82rem;">
                            <th style="width: 25%;">كود الحساب</th>
                            <th style="width: 50%;">اسم الحساب</th>
                            <th style="width: 25%;">الرصيد (ج.م)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($balanceSheetData['assetDetails'] as $ast)
                        <tr>
                            <td class="text-center font-monospace">{{ $ast['code'] }}</td>
                            <td>{{ $ast['name'] }}</td>
                            <td class="text-end money-cell text-primary">{{ number_format($ast['balance'], 2) }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="3" class="text-center text-muted py-2">لا توجد أصول مسجلة.</td></tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr class="table-primary fw-bold">
                            <td colspan="2" class="text-end">إجمالي الأصول:</td>
                            <td class="text-end money-cell fs-6">{{ number_format($balanceSheetData['totalAssets'], 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <!-- الالتزامات وحقوق الصندوق -->
            <div class="col-6">
                <table class="table-dossier">
                    <thead>
                        <tr class="table-danger text-center">
                            <th colspan="3">ثانياً: الالتزامات وحقوق الصندوق (Liabilities & Equity)</th>
                        </tr>
                        <tr class="text-center" style="font-size: 0.82rem;">
                            <th style="width: 25%;">كود الحساب</th>
                            <th style="width: 50%;">البند / الحساب</th>
                            <th style="width: 25%;">الرصيد (ج.م)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($balanceSheetData['liabilityDetails'] as $lib)
                        <tr>
                            <td class="text-center font-monospace">{{ $lib['code'] }}</td>
                            <td>{{ $lib['name'] }} <span class="badge bg-secondary py-0" style="font-size:0.7rem;">التزامات</span></td>
                            <td class="text-end money-cell text-danger">{{ number_format($lib['balance'], 2) }}</td>
                        </tr>
                        @endforeach
                        @foreach($balanceSheetData['equityDetails'] as $eq)
                        <tr>
                            <td class="text-center font-monospace">{{ $eq['code'] }}</td>
                            <td>{{ $eq['name'] }} <span class="badge bg-info text-dark py-0" style="font-size:0.7rem;">احتياطيات</span></td>
                            <td class="text-end money-cell text-dark">{{ number_format($eq['balance'], 2) }}</td>
                        </tr>
                        @endforeach
                        <tr>
                            <td class="text-center font-monospace">--</td>
                            <td class="fw-bold">صافي فائض / (عجز) النشاط المرحل</td>
                            <td class="text-end money-cell {{ $balanceSheetData['retainedEarnings'] >= 0 ? 'text-success' : 'text-danger' }}">
                                {{ number_format($balanceSheetData['retainedEarnings'], 2) }}
                            </td>
                        </tr>
                    </tbody>
                    <tfoot>
                        <tr class="table-danger fw-bold">
                            <td colspan="2" class="text-end">إجمالي الالتزامات وحقوق الصندوق:</td>
                            <td class="text-end money-cell fs-6">{{ number_format($balanceSheetData['totalLiabilitiesAndEquity'], 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <!-- تدقيق التوازن الصارم للميزانية -->
        <div class="p-2 rounded border {{ $balanceSheetData['isBalanced'] ? 'bg-success bg-opacity-10 border-success text-success' : 'bg-danger bg-opacity-10 border-danger text-danger' }} text-center fw-bold mb-3">
            @if($balanceSheetData['isBalanced'])
                <i class="fas fa-check-double me-1"></i> ميزان المركز المالي متزن تماماً بنسبة 100% (إجمالي الأصول = إجمالي الالتزامات وحقوق الملكية = {{ number_format($balanceSheetData['totalAssets'], 2) }} ج.م).
            @else
                <i class="fas fa-exclamation-triangle me-1"></i> تنبيه: الميزانية غير متزنة! الفرق الدفتري = {{ number_format(abs($balanceSheetData['imbalanceDifference']), 2) }} ج.م.
            @endif
        </div>

        <div class="section-bar mt-3">
            <span>📊 قائمة الإيرادات والمصروفات وصافي فائض النشاط</span>
            <span class="badge bg-light text-dark font-monospace">عن الفترة من {{ $startDate }} إلى {{ $endDate }}</span>
        </div>

        <div class="row g-2 mb-2">
            <div class="col-6">
                <table class="table-dossier">
                    <thead>
                        <tr class="table-success text-center">
                            <th colspan="2">إيرادات وعوائد الصندوق (Revenues)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($incomeStatementData['revenues'] as $rev)
                        <tr>
                            <td>{{ $rev['code'] }} - {{ $rev['name'] }}</td>
                            <td class="text-end money-cell text-success">{{ number_format($rev['amount'], 2) }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="2" class="text-center text-muted">لا توجد إيرادات مسجلة.</td></tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr class="table-success fw-bold">
                            <td class="text-end">إجمالي الإيرادات والعوائد:</td>
                            <td class="text-end money-cell">{{ number_format($incomeStatementData['totalRevenues'], 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <div class="col-6">
                <table class="table-dossier">
                    <thead>
                        <tr class="table-warning text-center">
                            <th colspan="2">مصروفات ومزايا وأعباء الصندوق (Expenses)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($incomeStatementData['expenses'] as $exp)
                        <tr>
                            <td>{{ $exp['code'] }} - {{ $exp['name'] }}</td>
                            <td class="text-end money-cell text-danger">{{ number_format($exp['amount'], 2) }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="2" class="text-center text-muted">لا توجد مصروفات مسجلة.</td></tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr class="table-warning fw-bold">
                            <td class="text-end">إجمالي المصروفات والمزايا:</td>
                            <td class="text-end money-cell">{{ number_format($incomeStatementData['totalExpenses'], 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <div class="p-2 rounded bg-light border text-center fw-bold">
            صافي نتيجة النشاط السنوي: 
            <span class="{{ $incomeStatementData['netSurplus'] >= 0 ? 'text-success' : 'text-danger' }} fs-6 money-cell">
                {{ number_format(abs($incomeStatementData['netSurplus']), 2) }} ج.م 
                ({{ $incomeStatementData['netSurplus'] >= 0 ? 'فائض نشاط مرحل للاحتياطي' : 'عجز نشاط مرحل للاحتياطي' }})
            </span>
        </div>

        <!-- شبكة التوقيعات الرسمية المعتمدة (مرتبطة بقسم القوائم والتقارير المالية) -->
        @php
            $fpOfficialSigs = \App\Models\ReportSignature::getSignaturesFor(\App\Models\ReportSignature::DEPARTMENT_FINANCIAL_REPORTS);
        @endphp
        @if($fpOfficialSigs->isNotEmpty())
            @include('partials.print_signatures', ['department' => \App\Models\ReportSignature::DEPARTMENT_FINANCIAL_REPORTS])
        @else
            <div class="signatures-grid">
                <div class="row">
                    <div class="col-3 sig-box">
                        <div class="sig-title">المحاسب المختص</div>
                        <div class="sig-name">{{ auth()->user()->name ?? 'المحاسب المختص' }}</div>
                    </div>
                    <div class="col-3 sig-box">
                        <div class="sig-title">المراجع المالي</div>
                        <div class="sig-name">إدارة المراجعة والتفتيش</div>
                    </div>
                    <div class="col-3 sig-box">
                        <div class="sig-title">المدير المالي للصندوق</div>
                        <div class="sig-name">اعتماد الإدارة المالية</div>
                    </div>
                    <div class="col-3 sig-box">
                        <div class="sig-title">رئيس مجلس الإدارة</div>
                        <div class="sig-name">المصادقة النهائية والاعتماد</div>
                    </div>
                </div>
            </div>
        @endif
    </div>

    <!-- ========================================================================= -->
    <!-- المستند الثاني: ميزان المراجعة الختامي المعتمد بالمجاميع والأرصدة -->
    <!-- ========================================================================= -->
    <div class="page-sheet">
        <div class="official-header d-flex justify-content-between align-items-center">
            <div>
                <div class="header-title">الهيئة العامة للطرق والكباري</div>
                <div class="header-subtitle">صندوق التأمين الخاص للعاملين (قرار رقم 548 لسنة 1994)</div>
                <div class="small text-muted">إدارة الحسابات العامة - ميزان المراجعة الختامي المعتمد</div>
            </div>
            <div class="text-start">
                <div class="doc-badge mb-1">المستند (2 من 3)</div>
                <div class="fw-bold font-monospace fs-6">ميزان المراجعة السنوي #{{ $period->year }}</div>
                <div class="small text-muted">الفترة: {{ $startDate }} إلى {{ $endDate }}</div>
            </div>
        </div>

        <div class="section-bar">
            <span>⚖️ ميزان المراجعة بالأرصدة والمجاميع للسنة المالية {{ $period->year }}</span>
            <span class="badge bg-light text-dark font-monospace">تاريخ التدقيق: {{ date('Y-m-d') }}</span>
        </div>

        <div class="table-responsive">
            <table class="table-dossier" style="font-size: 0.8rem;">
                <thead>
                    <tr class="text-center">
                        <th rowspan="2" style="width: 10%;">كود الحساب</th>
                        <th rowspan="2" style="width: 30%;">اسم الحساب</th>
                        <th colspan="2" class="table-primary" style="width: 20%;">الأرصدة الافتتاحية</th>
                        <th colspan="2" class="table-success" style="width: 20%;">حركات الفترة</th>
                        <th colspan="2" class="table-warning" style="width: 20%;">الأرصدة الختامية</th>
                    </tr>
                    <tr class="text-center">
                        <th class="table-primary">مدين</th>
                        <th class="table-primary">دائن</th>
                        <th class="table-success">مدين</th>
                        <th class="table-success">دائن</th>
                        <th class="table-warning">مدين</th>
                        <th class="table-warning">دائن</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($trialBalanceData['reportData'] as $row)
                    <tr>
                        <td class="text-center font-monospace fw-bold">{{ $row['code'] }}</td>
                        <td>{{ $row['name'] }}</td>
                        <td class="text-end money-cell">{{ $row['open_debit'] > 0 ? number_format($row['open_debit'], 2) : '-' }}</td>
                        <td class="text-end money-cell">{{ $row['open_credit'] > 0 ? number_format($row['open_credit'], 2) : '-' }}</td>
                        <td class="text-end money-cell">{{ $row['period_debit'] > 0 ? number_format($row['period_debit'], 2) : '-' }}</td>
                        <td class="text-end money-cell">{{ $row['period_credit'] > 0 ? number_format($row['period_credit'], 2) : '-' }}</td>
                        <td class="text-end money-cell fw-bold">{{ $row['close_debit'] > 0 ? number_format($row['close_debit'], 2) : '-' }}</td>
                        <td class="text-end money-cell fw-bold">{{ $row['close_credit'] > 0 ? number_format($row['close_credit'], 2) : '-' }}</td>
                    </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="table-dark text-white fw-bold">
                        <td colspan="2" class="text-center">الإجمالــــــــــي العــــــــام:</td>
                        <td class="text-end money-cell">{{ number_format($trialBalanceData['grandTotal']['open_debit'], 2) }}</td>
                        <td class="text-end money-cell">{{ number_format($trialBalanceData['grandTotal']['open_credit'], 2) }}</td>
                        <td class="text-end money-cell">{{ number_format($trialBalanceData['grandTotal']['period_debit'], 2) }}</td>
                        <td class="text-end money-cell">{{ number_format($trialBalanceData['grandTotal']['period_credit'], 2) }}</td>
                        <td class="text-end money-cell">{{ number_format($trialBalanceData['grandTotal']['close_debit'], 2) }}</td>
                        <td class="text-end money-cell">{{ number_format($trialBalanceData['grandTotal']['close_credit'], 2) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="p-2 rounded bg-light border text-center fw-bold mt-2 small">
            <i class="fas fa-certificate text-success me-1"></i>
            نقر نحن الموقعين أدناه بصحة مطابقة أرصدة ميزان المراجعة أعلاه مع دفاتر الأستاذ العام واليومية العامة وقيد الإقفال السنوي دون أي اختلاف أو قيود معلقة.
        </div>

        <!-- شبكة التوقيعات الرسمية (مرتبطة بقسم القوائم والتقارير المالية) -->
        @if($fpOfficialSigs->isNotEmpty())
            @include('partials.print_signatures', ['department' => \App\Models\ReportSignature::DEPARTMENT_FINANCIAL_REPORTS])
        @else
            <div class="signatures-grid">
                <div class="row">
                    <div class="col-3 sig-box">
                        <div class="sig-title">المحاسب المختص</div>
                        <div class="sig-name">{{ auth()->user()->name ?? 'المحاسب المختص' }}</div>
                    </div>
                    <div class="col-3 sig-box">
                        <div class="sig-title">رئيس قسم الحسابات</div>
                        <div class="sig-name">المطابقة الدفترية</div>
                    </div>
                    <div class="col-3 sig-box">
                        <div class="sig-title">المراجع المالي الخارجي/الداخلي</div>
                        <div class="sig-name">المراجعة والتدقيق</div>
                    </div>
                    <div class="col-3 sig-box">
                        <div class="sig-title">المدير المالي للصندوق</div>
                        <div class="sig-name">الاعتماد المالي النهائي</div>
                    </div>
                </div>
            </div>
        @endif
    </div>

    <!-- ========================================================================= -->
    <!-- المستند الثالث: إشعار قيد اليومية العامة المزدوج لإقفال السنة المالية وقيد الافتتاح -->
    <!-- ========================================================================= -->
    <div class="page-sheet">
        <div class="official-header d-flex justify-content-between align-items-center">
            <div>
                <div class="header-title">الهيئة العامة للطرق والكباري</div>
                <div class="header-subtitle">صندوق التأمين الخاص للعاملين (قرار رقم 548 لسنة 1994)</div>
                <div class="small text-muted">إدارة الحسابات العامة - سجل اليومية العامة المزدوجة (Immutable General Ledger)</div>
            </div>
            <div class="text-start">
                <div class="doc-badge mb-1">المستند (3 من 3)</div>
                <div class="fw-bold font-monospace fs-6">إشعار قيد الإقفال السنوي</div>
                <div class="small text-muted">رقم المرجع: JV-CLS-{{ $period->year }}</div>
            </div>
        </div>

        <div class="section-bar">
            <span>📝 إشعار قيد اليومية العامة المعتمد لإقفال الحسابات الاسمية السنوية</span>
            <span class="badge bg-light text-dark font-monospace">سنة مالية: {{ $period->year }}</span>
        </div>

        @if($closingEntry)
            <!-- تفاصيل قيد الإقفال المولد -->
            <table class="table-dossier mb-3">
                <tr>
                    <td class="bg-label" style="width: 18%;">رقم القيد الدفتري</td>
                    <td class="val-cell fw-bold font-monospace text-primary" style="width: 32%;">{{ $closingEntry->entry_number }}</td>
                    <td class="bg-label" style="width: 18%;">تاريخ قيد الإقفال</td>
                    <td class="val-cell font-monospace" style="width: 32%;">{{ $closingEntry->date }}</td>
                </tr>
                <tr>
                    <td class="bg-label">البيان الرسمي للقيد</td>
                    <td colspan="3" class="fw-bold text-dark">{{ $closingEntry->description }}</td>
                </tr>
                <tr>
                    <td class="bg-label">المستخدم المنفذ</td>
                    <td>{{ $closingEntry->creator?->name ?? 'مدير النظام' }}</td>
                    <td class="bg-label">حالة القيد بالدفاتر</td>
                    <td><span class="badge bg-success">مرحل ومقفل نهائياً (Posted)</span></td>
                </tr>
            </table>

            <!-- جدول أطراف القيد المزدوج -->
            <table class="table-dossier mb-3">
                <thead>
                    <tr class="table-light text-center">
                        <th style="width: 14%;">كود الحساب</th>
                        <th style="width: 30%;">اسم الحساب الدفتري</th>
                        <th style="width: 18%;">مدين (Debit)</th>
                        <th style="width: 18%;">دائن (Credit)</th>
                        <th style="width: 20%;">شرح السطر المحاسبي</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $totDeb = 0;
                        $totCrd = 0;
                    @endphp
                    @foreach($closingEntry->lines as $line)
                    @php
                        $totDeb += (float)$line->debit;
                        $totCrd += (float)$line->credit;
                    @endphp
                    <tr>
                        <td class="text-center font-monospace fw-bold">{{ $line->account?->code ?? '---' }}</td>
                        <td class="fw-bold">{{ $line->account?->name ?? '---' }}</td>
                        <td class="text-end money-cell text-primary">{{ $line->debit > 0 ? number_format($line->debit, 2) : '-' }}</td>
                        <td class="text-end money-cell text-danger">{{ $line->credit > 0 ? number_format($line->credit, 2) : '-' }}</td>
                        <td class="small text-muted">{{ $line->memo }}</td>
                    </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="table-dark text-white fw-bold">
                        <td colspan="2" class="text-center">إجمالي طرفي القيد المحاسبي:</td>
                        <td class="text-end money-cell text-white">{{ number_format($totDeb, 2) }}</td>
                        <td class="text-end money-cell text-white">{{ number_format($totCrd, 2) }}</td>
                        <td class="text-center small text-success fw-bold">
                            @if(abs($totDeb - $totCrd) < 0.01)
                                ✓ قيد متزن بالقرش
                            @else
                                ✗ غير متزن
                            @endif
                        </td>
                    </tr>
                </tfoot>
            </table>
        @else
            <div class="alert alert-warning py-3 text-center fw-bold mb-3">
                <i class="fas fa-exclamation-circle me-1"></i>
                لم يتم تسجيل قيد إقفال مرحل بعد لهذه الفترة. يمكنك تنفيذ الإقفال عبر معالج الإقفال السنوي لتوليد القيد الدفتري آلياً.
            </div>
        @endif

        @if($openingEntry)
            <!-- القيد الافتتاحي للعام الجديد -->
            <div class="section-bar mt-3" style="background-color: #1e3a8a;">
                <span>📖 إشعار القيد الافتتاحي المنقول للعام المالي الجديد ({{ $nextPeriod->year }})</span>
                <span class="badge bg-light text-dark font-monospace">مرجع: {{ $openingEntry->reference_number ?? 'JV-OPN-'.$nextPeriod->year }}</span>
            </div>
            <table class="table-dossier mb-3">
                <tr>
                    <td class="bg-label" style="width: 18%;">رقم القيد الافتتاحي</td>
                    <td class="val-cell font-monospace fw-bold text-primary">{{ $openingEntry->entry_number }}</td>
                    <td class="bg-label" style="width: 18%;">تاريخ القيد الافتتاحي</td>
                    <td class="val-cell font-monospace">{{ $openingEntry->date }}</td>
                </tr>
                <tr>
                    <td class="bg-label">البيان</td>
                    <td colspan="3">{{ $openingEntry->description }}</td>
                </tr>
                <tr>
                    <td class="bg-label">إجمالي الأصول المنقولة</td>
                    <td class="money-cell text-primary">{{ number_format($openingEntry->lines->sum('debit'), 2) }} ج.م</td>
                    <td class="bg-label">إجمالي الخصوم وحقوق الملكية</td>
                    <td class="money-cell text-danger">{{ number_format($openingEntry->lines->sum('credit'), 2) }} ج.م</td>
                </tr>
            </table>
        @endif

        <!-- شريط التدقيق الجنائي المالي الرقمي -->
        <div class="forensic-box">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="fw-bold text-dark"><i class="fas fa-fingerprint text-danger me-1"></i> البصمة الرقمية للتدقيق الجنائي المالي (Financial Forensic Audit Hash):</span>
                <span class="badge bg-dark font-monospace">SHA-256</span>
            </div>
            <div class="font-monospace text-muted text-break" style="font-size: 10px;">
                {{ $forensicHash }}
            </div>
            <div class="text-muted mt-1" style="font-size: 10px;">
                * هذه البصمة الإلكترونية المشفرة توثق سلامة وتطابق بيانات القيد المزدوج وميزان المراجعة والقوائم المالية الختامية وفق القرار 548 لسنة 1994، وتؤكد عدم تعرض الدفاتر لأي حذف مادي أو تعديل لاحق.
            </div>
        </div>

        <!-- شبكة التوقيعات الرباعية الرسمية (مرتبطة بقسم القوائم والتقارير المالية) -->
        @if($fpOfficialSigs->isNotEmpty())
            @include('partials.print_signatures', [
                'department' => \App\Models\ReportSignature::DEPARTMENT_FINANCIAL_REPORTS,
                'extraSigners' => [
                    ['role' => 'المحاسب المنفذ للقيد', 'name' => $closingEntry?->creator?->name ?? (auth()->user()->name ?? ''), 'line' => 'التوقيع'],
                ],
            ])
        @else
            <div class="signatures-grid">
                <div class="row">
                    <div class="col-3 sig-box">
                        <div class="sig-title">المحاسب المنفذ للقيد</div>
                        <div class="sig-name">{{ $closingEntry?->creator?->name ?? (auth()->user()->name ?? 'المحاسب المختص') }}</div>
                    </div>
                    <div class="col-3 sig-box">
                        <div class="sig-title">المراجع المالي الداخلي</div>
                        <div class="sig-name">المطابقة الجنائية</div>
                    </div>
                    <div class="col-3 sig-box">
                        <div class="sig-title">المدير المالي للصندوق</div>
                        <div class="sig-name">اعتماد قيد الإقفال</div>
                    </div>
                    <div class="col-3 sig-box">
                        <div class="sig-title">رئيس مجلس الإدارة</div>
                        <div class="sig-name">المصادقة والتصديق النهائي</div>
                    </div>
                </div>
            </div>
        @endif
    </div>

</div>

</body>
</html>
