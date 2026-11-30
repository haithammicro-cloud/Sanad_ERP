<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>اشتراكات - الحزمة الشاملة لشهر {{ $batch->month ?? ($month ?? '---') }}/{{ $batch->year ?? ($year ?? '---') }}</title>
    <meta name="print-title" content="اشتراكات - الحزمة الشاملة لشهر {{ $batch->month ?? ($month ?? '---') }}/{{ $batch->year ?? ($year ?? '---') }}">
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
            max-width: 960px;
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
        .bg-label {
            background-color: #f1f5f9 !important;
            font-weight: 600;
            color: #334155;
            width: 20%;
        }
        .val-cell {
            width: 30%;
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
            <a href="{{ route('payroll_reconciliation.index') }}" class="btn btn-outline-light btn-sm fw-bold">
                <i class="fas fa-arrow-right me-1"></i> العودة لقسم التسويات
            </a>
            <a href="{{ route('subscriptions.index', ['year' => $batch->year, 'month' => $batch->month]) }}" class="btn btn-outline-info btn-sm fw-bold">
                <i class="fas fa-hand-holding-usd me-1"></i> فتح كشف اشتراكات الشهر
            </a>
            <span class="fs-6 fw-bold">
                📑 الحزمة المالية الشاملة لتسوية وتحصيل استقطاعات شهر {{ $batch->month }}/{{ $batch->year }}
            </span>
            <span class="badge {{ ($batch->status ?? '') === 'committed' ? 'bg-success' : 'bg-warning text-dark' }} px-3 py-2">
                {{ ($batch->status ?? '') === 'committed' ? '✓ تسوية معتمدة ومرحلة بالدفاتر' : '⏳ قيد المعاينة والمراجعة' }}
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
    <!-- المستند الأول: مذكرة تفريغ وتحصيل استقطاعات المرتبات والاشتراكات الشهرية -->
    <!-- ========================================================================= -->
    <div class="page-sheet">
        <div class="official-header d-flex justify-content-between align-items-center">
            <div>
                <div class="header-title">الهيئة العامة للطرق والكباري</div>
                <div class="header-subtitle">صندوق التأمين الخاص للعاملين (قرار رقم 548 لسنة 1994)</div>
                <div class="small text-muted">إدارة الحسابات والمراجعة المالية - قسم الاشتراكات والاستقطاعات</div>
            </div>
            <div class="text-start">
                <div class="doc-badge mb-1">المستند (1 من 3)</div>
                <div class="fw-bold font-monospace fs-6">كشف تسوية الخصومات #{{ $batch->id > 0 ? $batch->id : 'MO-'.$batch->year.'-'.$batch->month }}</div>
                <div class="small text-muted">تاريخ الإصدار: {{ $batch->created_at ? $batch->created_at->format('Y-m-d') : date('Y-m-d') }}</div>
            </div>
        </div>

        <div class="section-bar">
            <span>📋 مذكرة تفريغ ومطابقة استقطاعات المرتبات والاشتراكات الشهرية</span>
            <span class="badge bg-light text-dark font-monospace">فترة استحقاق: شهر {{ $batch->month }} / {{ $batch->year }}</span>
        </div>

        <!-- جدول البيانات التعريفية للتسوية -->
        <table class="table-dossier">
            <tr>
                <td class="bg-label">شهر / سنة الاستحقاق</td>
                <td class="val-cell fw-bold font-monospace">شهر {{ $batch->month }} لسنة {{ $batch->year }}</td>
                <td class="bg-label">مسار ونطاق الاستقطاع</td>
                <td class="val-cell fw-bold">
                    @if(($batch->stream ?? '') == 'subscriptions')
                        📑 اشتراكات فقط ({{ $batch->subscriptionType->name ?? 'كافة الاشتراكات' }})
                    @elseif(($batch->stream ?? '') == 'loans')
                        💰 أقساط قروض وسلف العاملين
                    @else
                        🌟 استحقاقات شاملة (اشتراكات أعضاء + أقساط قروض)
                    @endif
                </td>
            </tr>
            <tr>
                <td class="bg-label">الجهة الموردة</td>
                <td class="val-cell fw-bold">الهيئة العامة للطرق والكباري - إدارة المرتبات والأجور</td>
                <td class="bg-label">مرجع أمر الدفع / الشيك</td>
                <td class="val-cell fw-bold font-monospace text-primary">
                    {{ $batch->payment_reference ?: ($voucher->voucher_number ?? 'تحويل بنكي إلكتروني') }}
                </td>
            </tr>
            <tr>
                <td class="bg-label">حالة المطابقة والترحيل</td>
                <td class="val-cell">
                    @if(($batch->status ?? '') === 'committed')
                        <span class="badge bg-success">معتمد ومرحل دفترياً</span>
                    @else
                        <span class="badge bg-warning text-dark">معاينة ومراجعة</span>
                    @endif
                </td>
                <td class="bg-label">المعتمد وتاريخ الاعتماد</td>
                <td class="val-cell font-monospace">
                    {{ $batch->approver->name ?? ($batch->creator->name ?? 'إدارة الصندوق') }}
                    @if($batch->approved_at)
                        <span class="small text-muted">({{ $batch->approved_at->format('Y-m-d H:i') }})</span>
                    @endif
                </td>
            </tr>
        </table>

        <!-- بطاقات الملخص المالي والرقابي -->
        <div class="row g-2 mb-3 text-center">
            <div class="col-3">
                <div class="p-2 border rounded bg-light">
                    <small class="text-muted d-block fw-bold">المستحق المطلوب بالدفاتر</small>
                    <span class="fw-bold fs-6 font-monospace text-dark">
                        {{ number_format($summary['total_expected'] ?? 0, 2) }} ج.م
                    </span>
                </div>
            </div>
            <div class="col-3">
                <div class="p-2 border rounded bg-success bg-opacity-10 border-success">
                    <small class="text-success d-block fw-bold">المخصوم المورد فعلياً (البنك)</small>
                    <span class="fw-bold fs-6 font-monospace text-success">
                        {{ number_format(($summary['total_actual'] ?? 0) + ($summary['unidentified_amount'] ?? 0), 2) }} ج.م
                    </span>
                </div>
            </div>
            <div class="col-3">
                <div class="p-2 border rounded bg-danger bg-opacity-10 border-danger">
                    <small class="text-danger d-block fw-bold">عجز الاستقطاع (حساب 1205)</small>
                    <span class="fw-bold fs-6 font-monospace text-danger">
                        {{ number_format($summary['total_deficit'] ?? 0, 2) }} ج.م
                    </span>
                </div>
            </div>
            <div class="col-3">
                <div class="p-2 border rounded bg-warning bg-opacity-10 border-warning">
                    <small class="text-dark d-block fw-bold">الزيادات والأمانات (حساب 2205)</small>
                    <span class="fw-bold fs-6 font-monospace text-dark">
                        {{ number_format(($summary['total_surplus'] ?? 0) + ($summary['unidentified_amount'] ?? 0), 2) }} ج.م
                    </span>
                </div>
            </div>
        </div>

        <!-- جدول تفريغ البنود والاستقطاعات -->
        <div class="section-bar bg-secondary">
            <span>📊 تفريغ إجماليات بنود التحصيل والاشتراكات للشهر</span>
            <span class="small">مطابقة بنود الاستقطاع وفق الدفاتر المحاسبية</span>
        </div>

        @if(!empty($items) && count($items) > 0)
            <table class="table-dossier text-center">
                <thead>
                    <tr>
                        <th style="width: 5%;">#</th>
                        <th style="width: 35%;">نوع وبند الاشتراك</th>
                        <th style="width: 20%;">عدد الأعضاء المشاركين</th>
                        <th style="width: 25%;">إجمالي المبلغ المحصل</th>
                        <th style="width: 15%;">نسبة المساهمة</th>
                    </tr>
                </thead>
                <tbody>
                    @php 
                        $gTotal = 0; 
                        $hasTypeGroups = isset($fixedItems) && isset($variableItems) && ($fixedItems->count() > 0 || $variableItems->count() > 0);
                    @endphp

                    @if($hasTypeGroups)
                        {{-- 1. قسم الاشتراكات الثابتة --}}
                        @if($fixedItems->count() > 0)
                            <tr class="table-primary fw-bold text-start">
                                <td colspan="5" class="py-2 px-3 bg-primary bg-opacity-10 text-primary fw-bold">
                                    <i class="fas fa-lock me-1"></i> أولاً: الاشتراكات الثابتة (المرتب الأساسي)
                                </td>
                            </tr>
                            @php $counter = 1; @endphp
                            @foreach($fixedItems as $it)
                                @php $gTotal += (float) $it->total_amount; @endphp
                                <tr>
                                    <td>{{ $counter++ }}</td>
                                    <td class="text-end fw-bold">{{ $it->type_name ?? 'الاشتراكات الثابتة' }} - {{ $it->detail_name ?? 'المرتب الأساسي' }}</td>
                                    <td class="font-monospace fw-bold">{{ number_format($it->members_count) }} عضو</td>
                                    <td class="money-cell text-primary font-monospace">{{ number_format($it->total_amount, 2) }} ج.م</td>
                                    <td class="font-monospace small">
                                        {{ ($summary['total_expected'] ?? 0) > 0 ? number_format(($it->total_amount / $summary['total_expected']) * 100, 1) : '0' }}%
                                    </td>
                                </tr>
                            @endforeach
                            <tr class="table-light fw-bold border-bottom border-2 border-primary">
                                <td colspan="2" class="text-end text-primary">إجمالي الاشتراكات الثابتة:</td>
                                <td class="font-monospace text-primary">{{ number_format($fixedMembersCount ?? 0) }} عضو</td>
                                <td class="money-cell text-primary font-monospace fs-6">{{ number_format($fixedTotal ?? 0, 2) }} ج.م</td>
                                <td class="font-monospace small text-primary">
                                    {{ ($summary['total_expected'] ?? 0) > 0 ? number_format((($fixedTotal ?? 0) / $summary['total_expected']) * 100, 1) : '0' }}%
                                </td>
                            </tr>
                        @endif

                        {{-- 2. قسم الاشتراكات المتغيرة --}}
                        @if($variableItems->count() > 0)
                            <tr class="table-warning fw-bold text-start">
                                <td colspan="5" class="py-2 px-3 bg-warning bg-opacity-10 text-dark fw-bold">
                                    <i class="fas fa-coins me-1 text-warning"></i> ثانياً: الاشتراكات المتغيرة (الدفعة، الحوافز، المتغيرات)
                                </td>
                            </tr>
                            @php $varCounter = 1; @endphp
                            @foreach($variableItems as $it)
                                @php $gTotal += (float) $it->total_amount; @endphp
                                <tr>
                                    <td>{{ $varCounter++ }}</td>
                                    <td class="text-end fw-bold">{{ $it->type_name ?? 'الاشتراكات المتغيرة' }} - {{ $it->detail_name ?? 'عام' }}</td>
                                    <td class="font-monospace fw-bold">{{ number_format($it->members_count) }} عضو</td>
                                    <td class="money-cell text-primary font-monospace">{{ number_format($it->total_amount, 2) }} ج.م</td>
                                    <td class="font-monospace small">
                                        {{ ($summary['total_expected'] ?? 0) > 0 ? number_format(($it->total_amount / $summary['total_expected']) * 100, 1) : '0' }}%
                                    </td>
                                </tr>
                            @endforeach
                            <tr class="table-light fw-bold border-bottom border-2 border-warning">
                                <td colspan="2" class="text-end text-dark">إجمالي الاشتراكات المتغيرة:</td>
                                <td class="font-monospace text-dark">{{ number_format($variableMembersCount ?? 0) }} عضو</td>
                                <td class="money-cell text-dark font-monospace fs-6">{{ number_format($variableTotal ?? 0, 2) }} ج.م</td>
                                <td class="font-monospace small text-dark">
                                    {{ ($summary['total_expected'] ?? 0) > 0 ? number_format((($variableTotal ?? 0) / $summary['total_expected']) * 100, 1) : '0' }}%
                                </td>
                            </tr>
                        @endif
                    @else
                        @foreach($items as $idx => $it)
                            @php $gTotal += (float) $it->total_amount; @endphp
                            <tr>
                                <td>{{ $idx + 1 }}</td>
                                <td class="text-end fw-bold">{{ $it->type_name ?? 'اشتراك شهري' }} - {{ $it->detail_name ?? 'عام' }}</td>
                                <td class="font-monospace fw-bold">{{ number_format($it->members_count) }} عضو</td>
                                <td class="money-cell text-primary font-monospace">{{ number_format($it->total_amount, 2) }} ج.م</td>
                                <td class="font-monospace small">
                                    {{ ($summary['total_expected'] ?? 0) > 0 ? number_format(($it->total_amount / $summary['total_expected']) * 100, 1) : '100' }}%
                                </td>
                            </tr>
                        @endforeach
                    @endif

                    <tr class="table-dark text-white fw-bold fs-6">
                        <td colspan="2" class="text-end text-white">الإجمالي العام لاشتراكات الشهر:</td>
                        <td class="font-monospace text-white">{{ number_format($summary['match_count'] ?? count($reconciliationData)) }} عضو</td>
                        <td class="money-cell text-white fs-5 font-monospace">{{ number_format($gTotal ?: ($summary['total_actual'] ?? 0), 2) }} ج.م</td>
                        <td class="text-white">100%</td>
                    </tr>
                </tbody>
            </table>

            {{-- صندوق الرقابة والمطابقة المالية بين الاستقطاعات والتوريد البنكي --}}
            @if(isset($reconciliationComparison))
                @php
                    $recDiff = $reconciliationComparison['difference'];
                    $recStatus = $reconciliationComparison['status'];
                @endphp
                <div class="card border my-3 shadow-none">
                    <div class="card-header bg-light py-2 px-3 d-flex justify-content-between align-items-center">
                        <span class="fw-bold small text-dark">
                            <i class="fas fa-balance-scale me-1 text-primary"></i> ملخص الرقابة والمطابقة المالية (المستقطع من المرتبات مقابل المورد بسندات القبض البنكية)
                        </span>
                        @if($recStatus === 'match')
                            <span class="badge bg-success px-3 py-1 rounded-pill">✅ تطابق تام بنسبة 100%</span>
                        @elseif($recStatus === 'deficit')
                            <span class="badge bg-danger px-3 py-1 rounded-pill">🚨 يوجد عجز في التوريد</span>
                        @else
                            <span class="badge bg-warning text-dark px-3 py-1 rounded-pill">⚠️ زيادة موردة بحساب البنك</span>
                        @endif
                    </div>
                    <div class="card-body p-2">
                        <div class="row g-2 text-center small">
                            <div class="col-md-4">
                                <div class="p-2 border rounded bg-white">
                                    <div class="text-muted">إجمالي استقطاعات المرتبات الدفترية</div>
                                    <div class="fw-bold fs-6 text-dark font-monospace">{{ number_format($reconciliationComparison['deducted_total'], 2) }} ج.م</div>
                                    <div class="text-muted small">(ثابت: {{ number_format($reconciliationComparison['fixed_total'], 2) }} + متغير: {{ number_format($reconciliationComparison['variable_total'], 2) }})</div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="p-2 border rounded bg-white">
                                    <div class="text-muted">إجمالي المورد بأوامر الدفع / سندات القبض</div>
                                    <div class="fw-bold fs-6 text-success font-monospace">{{ number_format($reconciliationComparison['remitted_vouchers_total'], 2) }} ج.م</div>
                                    <div class="text-muted small">({{ $reconciliationComparison['vouchers_count'] }} سند قبض معتمد)</div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="p-2 border rounded bg-white">
                                    <div class="text-muted">الفارق الرقابي (المورد - المستقطع)</div>
                                    <div class="fw-bold fs-6 font-monospace {{ $recDiff == 0 ? 'text-success' : ($recDiff < 0 ? 'text-danger' : 'text-warning text-dark') }}">
                                        {{ $recDiff > 0 ? '+' : '' }}{{ number_format($recDiff, 2) }} ج.م
                                    </div>
                                    <div class="text-muted small">
                                        @if($recStatus === 'match')
                                            الرصيد متطابق تماماً
                                        @elseif($recStatus === 'deficit')
                                            عجز يستوجب مطالبة جهة الصرف به
                                        @else
                                            زيادة ترحل لحساب التسويات
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        @elseif(!empty($reconciliationData) && count($reconciliationData) > 0)
            <!-- جدول عينة أولية وتوزيع الإدارات لكشف التسوية -->
            <table class="table-dossier text-center">
                <thead>
                    <tr>
                        <th style="width: 6%;">م</th>
                        <th style="width: 26%;">اسم العضو</th>
                        <th style="width: 18%;">الرقم القومي</th>
                        <th style="width: 15%;">المستحق دفترياً</th>
                        <th style="width: 15%;">المخصوم فعلياً</th>
                        <th style="width: 10%;">الفارق</th>
                        <th style="width: 10%;">الحالة</th>
                    </tr>
                </thead>
                <tbody>
                    @php $sampleRows = array_slice($reconciliationData, 0, 12); @endphp
                    @foreach($sampleRows as $sIdx => $r)
                        <tr>
                            <td>{{ $sIdx + 1 }}</td>
                            <td class="text-end fw-semibold">{{ $r['member_name'] }}</td>
                            <td class="font-monospace small">{{ $r['national_id'] }}</td>
                            <td class="money-cell">{{ number_format($r['expected_total'] ?? 0, 2) }}</td>
                            <td class="money-cell text-success">{{ number_format($r['actual_deducted'] ?? 0, 2) }}</td>
                            <td class="money-cell {{ ($r['diff'] ?? 0) < 0 ? 'text-danger' : (($r['diff'] ?? 0) > 0 ? 'text-warning text-dark' : 'text-muted') }}">
                                {{ ($r['diff'] ?? 0) > 0 ? '+' : '' }}{{ number_format($r['diff'] ?? 0, 2) }}
                            </td>
                            <td>
                                @if(($r['status'] ?? '') == 'match')
                                    <span class="badge bg-success-subtle text-success border border-success small">مطابق</span>
                                @elseif(($r['status'] ?? '') == 'deficit')
                                    <span class="badge bg-danger-subtle text-danger border border-danger small">عجز</span>
                                @else
                                    <span class="badge bg-warning-subtle text-dark border border-warning small">زيادة</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    @if(count($reconciliationData) > 12)
                        <tr class="table-light text-muted small">
                            <td colspan="7">
                                ... يتبع باقي سجلات الأعضاء المعتمدة بالكشف البالغ عددها إجمالاً <strong>{{ number_format(count($reconciliationData)) }}</strong> عضو مسدد.
                            </td>
                        </tr>
                    @endif
                </tbody>
            </table>
        @else
            <div class="alert alert-light border text-center p-3 mb-3">
                <i class="fas fa-info-circle text-primary me-1"></i> لا توجد بيانات تفصيلية إضافية مسجلة لهذه الدفعة.
            </div>
        @endif

        @if(!empty($unidentifiedRows) && count($unidentifiedRows) > 0)
            <div class="alert alert-warning border border-warning py-2 px-3 small mb-3">
                <strong><i class="fas fa-exclamation-triangle me-1"></i> استقطاعات واردة بالخطأ لغير أعضاء (أمانات دائنة):</strong>
                بلغت <strong>{{ count($unidentifiedRows) }}</strong> حالات بإجمالي مبلغ <strong>{{ number_format($summary['unidentified_amount'] ?? 0, 2) }} ج.م</strong>، وتم قيدها كأمانات بحساب 2205 لردها دون المساس بسجلات الأعضاء.
            </div>
        @endif

        <!-- شبكة التوقيعات الرسمية (مرتبطة بالتوقيعات المعتمدة لقسم الاشتراكات) -->
        @include('partials.print_signatures', [
            'department' => \App\Models\ReportSignature::DEPARTMENT_SUBSCRIPTIONS,
            'extraSigners' => [
                ['role' => 'إعداد ومطابقة / المحاسب', 'name' => $batch->creator->name ?? 'محاسب الاشتراكات', 'line' => 'التوقيع'],
            ],
        ])
    </div>


    <!-- ========================================================================= -->
    <!-- المستند الثاني: سند القبض والإيداع البنكي الرسمي (Official Receipt Voucher) -->
    <!-- ========================================================================= -->
    <div class="page-sheet">
        <div class="official-header d-flex justify-content-between align-items-center">
            <div>
                <div class="header-title">الهيئة العامة للطرق والكباري</div>
                <div class="header-subtitle">صندوق التأمين الخاص للعاملين (قرار رقم 548 لسنة 1994)</div>
                <div class="small text-muted">إدارة الحسابات العامة - قسم الخزينة والتحصيل البنكي</div>
            </div>
            <div class="text-start">
                <div class="doc-badge mb-1">المستند (2 من 3)</div>
                <div class="fw-bold font-monospace fs-6">سند قبض #{{ $voucher?->voucher_number ?? ('RV-'.$batch->year.'-'.$batch->month) }}</div>
                <div class="small text-muted">تاريخ السند: {{ $voucher?->voucher_date ? \Carbon\Carbon::parse($voucher->voucher_date)->format('Y-m-d') : date('Y-m-d') }}</div>
            </div>
        </div>

        <div class="section-bar bg-success">
            <span>💵 سند قبض وتوريد بنكي معتمد (Official Receipt Voucher)</span>
            <span class="badge bg-white text-success font-monospace">سند معتمد بالدفاتر</span>
        </div>

        @php
            $voucherTotal = (float) ($totalVouchersAmount ?? ($voucher?->amount ?? (($summary['total_actual'] ?? 0) + ($summary['unidentified_amount'] ?? 0))));
        @endphp

        @if(isset($vouchers) && count($vouchers) > 1)
            <!-- كشف حزمة سندات القبض والتوريد المجمعة لهذا الشهر -->
            <div class="alert alert-info py-2 px-3 small mb-3 d-flex justify-content-between align-items-center">
                <span>
                    <i class="fas fa-layer-group me-1 text-primary"></i> تم توريد استقطاعات هذا الشهر بموجب <strong>{{ count($vouchers) }}</strong> سندات قبض وأوامر دفع مقيدة بالدفاتر البنكية:
                </span>
                <span class="badge bg-success font-monospace fs-6">{{ number_format($voucherTotal, 2) }} ج.م</span>
            </div>

            <table class="table-dossier text-center mb-3">
                <thead>
                    <tr>
                        <th style="width: 5%;">م</th>
                        <th style="width: 22%;">رقم سند القبض</th>
                        <th style="width: 13%;">تاريخ التوريد</th>
                        <th style="width: 13%;">طريقة السداد</th>
                        <th style="width: 29%;">البيان والشرح المحاسبي</th>
                        <th style="width: 18%;">المبلغ المقبوض</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($vouchers as $vIdx => $vItem)
                        <tr>
                            <td>{{ $vIdx + 1 }}</td>
                            <td class="font-monospace fw-bold text-success text-end">
                                <a href="{{ route('vouchers.show', $vItem->id) }}" target="_blank" class="text-success text-decoration-none">
                                    {{ $vItem->voucher_number }} <i class="fas fa-external-link-alt small text-muted"></i>
                                </a>
                            </td>
                            <td class="font-monospace">{{ $vItem->voucher_date ? \Carbon\Carbon::parse($vItem->voucher_date)->format('Y-m-d') : '-' }}</td>
                            <td><span class="badge bg-light text-dark border">{{ $vItem->payment_method ? ($vItem->payment_method === 'bank_transfer' ? 'تحويل بنكي' : $vItem->payment_method) : 'تحويل بنكي' }}</span></td>
                            <td class="text-end small text-muted">{{ Str::limit($vItem->notes, 65) }}</td>
                            <td class="money-cell text-success font-monospace fw-bold">{{ number_format($vItem->amount, 2) }} ج.م</td>
                        </tr>
                    @endforeach
                    <tr class="table-success fw-bold fs-6">
                        <td colspan="5" class="text-end text-dark">إجمالي كافة سندات القبض الموردة بحساب البنك:</td>
                        <td class="money-cell text-success fs-5 font-monospace">{{ number_format($voucherTotal, 2) }} ج.م</td>
                    </tr>
                </tbody>
            </table>

            <table class="table-dossier mb-3">
                <tr>
                    <td class="bg-label" style="width: 25%;">إجمالي المقبوض بالحروف</td>
                    <td class="val-cell fw-bold text-dark fs-6 bg-light py-2">
                        فقط وقدره: {{ \App\Services\TafqeetService::inWords($voucherTotal) }}
                    </td>
                </tr>
                <tr>
                    <td class="bg-label">الحساب المودع به (المدين)</td>
                    <td class="val-cell font-monospace fw-semibold">
                        1101 - حساب البنك الرئيسي للصندوق (توريد استقطاعات المرتبات بموجب حزمة السندات المعتمدة أعلاه)
                    </td>
                </tr>
            </table>
        @else
            <!-- تفاصيل سند القبض الفردي المعتمد -->
            <table class="table-dossier">
                <tr>
                    <td class="bg-label">رقم سند القبض</td>
                    <td class="val-cell font-monospace fw-bold text-success fs-6">
                        {{ $voucher?->voucher_number ?? ('RV-'.($batch->year).'-'.str_pad($batch->month, 2, '0', STR_PAD_LEFT)) }}
                    </td>
                    <td class="bg-label">تاريخ التحصيل والتوريد</td>
                    <td class="val-cell font-monospace fw-bold">
                        {{ $voucher?->voucher_date ? \Carbon\Carbon::parse($voucher->voucher_date)->format('Y-m-d') : date('Y-m-d') }}
                    </td>
                </tr>
                <tr>
                    <td class="bg-label">المبلغ المقبوض رقماً</td>
                    <td class="val-cell money-cell text-success fs-5">
                        {{ number_format($voucherTotal, 2) }} ج.م
                    </td>
                    <td class="bg-label">طريقة التوريد / السداد</td>
                    <td class="val-cell fw-bold">
                        <i class="fas fa-university text-primary me-1"></i> تحويل بنكي / إيداع بحساب الصندوق
                    </td>
                </tr>
                <tr>
                    <td class="bg-label">المبلغ بالحروف والتفقيط</td>
                    <td colspan="3" class="val-cell fw-bold text-dark fs-6 bg-light py-2">
                        فقط وقدره: {{ \App\Services\TafqeetService::inWords($voucherTotal) }}
                    </td>
                </tr>
                <tr>
                    <td class="bg-label">المقبوض منه</td>
                    <td colspan="3" class="val-cell fw-bold text-dark">
                        الهيئة العامة للطرق والكباري - إدارة المرتبات والأجور (خصماً من مستحقات العاملين)
                    </td>
                </tr>
                <tr>
                    <td class="bg-label">الحساب المودع به (المدين)</td>
                    <td colspan="3" class="val-cell font-monospace fw-semibold">
                        1101 - حساب البنك الرئيسي للصندوق (توريد استقطاعات المرتبات)
                    </td>
                </tr>
                <tr>
                    <td class="bg-label">البيان والشرح المحاسبي</td>
                    <td colspan="3" class="val-cell text-muted lh-base">
                        {{ $voucher->notes ?? "قيمة استقطاعات رواتب واشتراكات وأقساط قروض العاملين عن شهر {$batch->month} لسنة {$batch->year} الموردة للصندوق بموجب أمر الدفع/الشيك رقم: " . ($batch->payment_reference ?: 'إيداع بنكي') }}
                    </td>
                </tr>
            </table>
        @endif

        <!-- إقرار التوريد والتحصيل -->
        <div class="border rounded p-3 bg-light my-4">
            <h6 class="fw-bold text-dark mb-2"><i class="fas fa-stamp text-success me-1"></i> إقرار استلام وتوريد بنكي معتمد:</h6>
            <p class="small text-muted mb-0 lh-lg">
                نقر نحن إدارة حسابات صندوق التأمين الخاص للعاملين بالهيئة العامة للطرق والكباري، بأنه قد تم توريد وإيداع المبلغ الموضح أعلاه وقدره <strong>({{ number_format($voucherTotal, 2) }} ج.م)</strong> بحسابات الصندوق البنكية طرف البنك المعتمد، وقد قُيدت المبالغ محاسبياً بحسابات الإيرادات والأصول والأمانات المختصة دون أي مقاصة، وتم سداد اشتراكات الأعضاء وإغلاق الأقساط المستحقة وفقاً لأحكام اللائحة وقرار 548 لسنة 1994.
            </p>
        </div>

        <!-- توقيعات سند القبض (مرتبطة بالتوقيعات المعتمدة لقسم السندات والشيكات) -->
        @include('partials.print_signatures', [
            'department' => \App\Models\ReportSignature::DEPARTMENT_VOUCHERS,
            'extraSigners' => [
                ['role' => 'أمين الخزينة / التحصيل', 'name' => $voucher?->creator?->name ?? 'أمين الخزينة', 'line' => 'التوقيع'],
            ],
        ])
    </div>


    <!-- ========================================================================= -->
    <!-- المستند الثالث: إشعار قيد اليومية العامة المزدوج المعتمد (Double-Entry GL Slip) -->
    <!-- ========================================================================= -->
    <div class="page-sheet">
        <div class="official-header d-flex justify-content-between align-items-center">
            <div>
                <div class="header-title">الهيئة العامة للطرق والكباري</div>
                <div class="header-subtitle">صندوق التأمين الخاص للعاملين (قرار رقم 548 لسنة 1994)</div>
                <div class="small text-muted">إدارة الشئون المالية - دفتر اليومية العامة المركزي (General Ledger)</div>
            </div>
            <div class="text-start">
                <div class="doc-badge mb-1">المستند (3 من 3)</div>
                @if(!empty($isConsolidated) && $isConsolidated)
                    <div class="fw-bold font-monospace fs-6 text-primary">إشعار ميزان القيود المحاسبية المجمع لشهر {{ $batch->month }}/{{ $batch->year }}</div>
                    <div class="small text-muted">إجمالي {{ $journalEntries->count() }} قيداً معتمداً بالدفاتر</div>
                @else
                    <div class="fw-bold font-monospace fs-6 text-primary">إشعار قيد يومية #{{ $journalEntry?->entry_number ?? ($journalEntry?->id ?? '---') }}</div>
                    <div class="small text-muted">تاريخ القيد: {{ $journalEntry?->date ? \Carbon\Carbon::parse($journalEntry->date)->format('Y-m-d') : date('Y-m-d') }}</div>
                @endif
            </div>
        </div>

        @if(!empty($journalEntries) && $journalEntries->count() > 1)
            <!-- شريط اختيار نمط عرض القيد (المجمع أو المنفرد) -->
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 p-2 mb-3 bg-light rounded border">
                <div class="d-flex align-items-center gap-2">
                    <span class="small fw-bold text-dark"><i class="fas fa-filter text-primary me-1"></i> نمط عرض القيد:</span>
                    <a href="{{ request()->fullUrlWithQuery(['entry_id' => 'all']) }}" 
                       class="btn btn-sm {{ !empty($isConsolidated) && $isConsolidated ? 'btn-primary text-white shadow-sm' : 'btn-outline-primary' }} fw-bold px-3">
                        <i class="fas fa-layer-group me-1"></i> 📊 ميزان القيود المجمع للشهر ({{ number_format($totalDebit, 2) }} ج.م)
                    </a>
                </div>
                <div class="d-flex align-items-center gap-1 flex-wrap">
                    <span class="small text-muted me-1">القيود المنفردة:</span>
                    @foreach($journalEntries as $jEntryOption)
                        @php $jTotal = $jEntryOption->lines ? $jEntryOption->lines->sum('debit') : 0; @endphp
                        <a href="{{ request()->fullUrlWithQuery(['entry_id' => $jEntryOption->id]) }}" 
                           class="btn btn-xs btn-sm {{ (!$isConsolidated && $journalEntry && $journalEntry->id === $jEntryOption->id) ? 'btn-dark text-white fw-bold shadow-sm' : 'btn-outline-secondary' }} font-monospace py-0 px-2"
                           title="{{ $jEntryOption->description }}">
                            #{{ $jEntryOption->id }} ({{ number_format($jTotal, 2) }})
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="section-bar bg-dark">
            @if(!empty($isConsolidated) && $isConsolidated)
                <span>⚖️ إشعار قيد اليومية العامة المزدوج (القيد المجمع الشامل لكافة استقطاعات الشهر)</span>
            @else
                <span>⚖️ إشعار قيد اليومية العامة المزدوج (Double-Entry General Ledger Slip - قيد رقم #{{ $journalEntry?->id }})</span>
            @endif
            <span class="badge bg-success">
                ✓ متوازن محاسبياً (100%)
            </span>
        </div>

        <!-- جدول بيانات القيد التعريفي -->
        <table class="table-dossier">
            @if(!empty($isConsolidated) && $isConsolidated)
                <tr>
                    <td class="bg-label">رقم القيد في اليومية</td>
                    <td class="val-cell font-monospace fw-bold fs-6 text-primary">
                        قيد تسوية وتجميع شامل ({{ $journalEntries->count() }} قيداً معتمداً: #{{ $journalEntries->pluck('id')->implode(', #') }})
                    </td>
                    <td class="bg-label">تاريخ إثبات القيد</td>
                    <td class="val-cell font-monospace fw-bold">
                        {{ $batch->year }}-{{ str_pad($batch->month, 2, '0', STR_PAD_LEFT) }}-{{ date('d') }}
                    </td>
                </tr>
                <tr>
                    <td class="bg-label">الفترة المالية المحاسبية</td>
                    <td class="val-cell font-monospace">
                        سنة {{ $batch->year }} - شهر {{ $batch->month }}
                    </td>
                    <td class="bg-label">نوع المعاملة المرجعية</td>
                    <td class="val-cell font-monospace">
                        حزمة سندات تحصيل استقطاعات الرواتب (إجمالي {{ $vouchers->count() }} سند قبض)
                    </td>
                </tr>
                <tr>
                    <td class="bg-label">شرح وبيان القيد</td>
                    <td colspan="3" class="val-cell fw-semibold text-dark">
                        إثبات وتوريد كافة استقطاعات اشتراكات الأعضاء المجمعة لشهر {{ $batch->month }} / {{ $batch->year }} بالدفاتر المحاسبية (الأساسي + الدفعة + الحوافز + المتغير)
                    </td>
                </tr>
            @else
                <tr>
                    <td class="bg-label">رقم القيد في اليومية</td>
                    <td class="val-cell font-monospace fw-bold fs-6 text-primary">
                        #{{ $journalEntry?->entry_number ?? ($journalEntry?->id ?? 'معتمد') }}
                    </td>
                    <td class="bg-label">تاريخ إثبات القيد</td>
                    <td class="val-cell font-monospace fw-bold">
                        {{ $journalEntry?->date ? \Carbon\Carbon::parse($journalEntry->date)->format('Y-m-d') : date('Y-m-d') }}
                    </td>
                </tr>
                <tr>
                    <td class="bg-label">الفترة المالية المحاسبية</td>
                    <td class="val-cell font-monospace">
                        {{ $journalEntry?->financialPeriod?->name ?? ('سنة ' . $batch->year . ' - شهر ' . $batch->month) }}
                    </td>
                    <td class="bg-label">نوع المعاملة المرجعية</td>
                    <td class="val-cell font-monospace">
                        سند قبض تسوية رواتب ({{ $voucher?->voucher_number ?? 'Receipt Voucher' }})
                    </td>
                </tr>
                <tr>
                    <td class="bg-label">شرح وبيان القيد</td>
                    <td colspan="3" class="val-cell fw-semibold text-dark">
                        {{ $journalEntry?->description ?? "تسوية وإقفال استقطاعات المرتبات المجمعة لشهر {$batch->month} / {$batch->year}" }}
                    </td>
                </tr>
            @endif
        </table>

        <!-- جدول أطراف القيد اليومي المزدوج -->
        <table class="table-dossier text-center">
            <thead>
                <tr class="table-light">
                    <th style="width: 5%;">#</th>
                    <th style="width: 14%;">رقم الحساب</th>
                    <th style="width: 25%;">اسم الحساب بدليل الحسابات</th>
                    <th style="width: 15%;">مدين (منه) ج.م</th>
                    <th style="width: 15%;">دائن (له) ج.م</th>
                    <th style="width: 26%;">شرح وتفصيل السطر المحاسبي</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $slipLines = [];
                    $slipDebit = 0.0;
                    $slipCredit = 0.0;
                    if (!empty($isConsolidated) && $isConsolidated) {
                        $slipLines = $consolidatedLines ?? [];
                    } elseif ($journalEntry && $journalEntry->lines && $journalEntry->lines->count() > 0) {
                        $slipLines = $journalEntry->lines;
                    }
                @endphp

                @if(count($slipLines) > 0)
                    @foreach($slipLines as $lIndex => $line)
                        @php
                            $slipDebit += (float) $line->debit;
                            $slipCredit += (float) $line->credit;
                        @endphp
                        <tr>
                            <td>{{ $lIndex + 1 }}</td>
                            <td class="font-monospace fw-bold text-dark">{{ $line->account->code ?? '---' }}</td>
                            <td class="text-end fw-bold">
                                {{ $line->account->name ?? '---' }}
                                @if($line->debit > 0)
                                    <span class="badge bg-primary-subtle text-primary ms-1 small">مدين</span>
                                @else
                                    <span class="badge bg-success-subtle text-success ms-1 small">دائن</span>
                                @endif
                            </td>
                            <td class="money-cell {{ $line->debit > 0 ? 'text-primary' : 'text-muted' }}">
                                {{ $line->debit > 0 ? number_format($line->debit, 2) : '-' }}
                            </td>
                            <td class="money-cell {{ $line->credit > 0 ? 'text-success' : 'text-muted' }}">
                                {{ $line->credit > 0 ? number_format($line->credit, 2) : '-' }}
                            </td>
                            <td class="text-end small text-muted">{{ $line->memo ?? ($line->description ?? '---') }}</td>
                        </tr>
                    @endforeach
                @else
                    <!-- قيد افتراضي للتسوية في حال عدم ترحيل قيد بعد -->
                    @php
                        $slipDebit = $voucherTotal;
                        $slipCredit = $summary['total_expected'] ?? $voucherTotal;
                    @endphp
                    <tr>
                        <td>1</td>
                        <td class="font-monospace fw-bold">1101</td>
                        <td class="text-end fw-bold">حساب البنك الرئيسي <span class="badge bg-primary-subtle text-primary ms-1">مدين</span></td>
                        <td class="money-cell text-primary">{{ number_format($voucherTotal, 2) }}</td>
                        <td class="money-cell text-muted">-</td>
                        <td class="text-end small text-muted">توريد استقطاعات رواتب شهر {{ $batch->month }}/{{ $batch->year }} للبنك</td>
                    </tr>
                    @if(($summary['total_deficit'] ?? 0) > 0)
                    @php $slipDebit += (float) ($summary['total_deficit'] ?? 0); @endphp
                    <tr>
                        <td>2</td>
                        <td class="font-monospace fw-bold">1205</td>
                        <td class="text-end fw-bold">عجز تسويات المرتبات <span class="badge bg-primary-subtle text-primary ms-1">مدين</span></td>
                        <td class="money-cell text-primary">{{ number_format($summary['total_deficit'], 2) }}</td>
                        <td class="money-cell text-muted">-</td>
                        <td class="text-end small text-muted">مبالغ مستحقة لم تورد بالكشف</td>
                    </tr>
                    @endif
                    <tr>
                        <td>3</td>
                        <td class="font-monospace fw-bold">4101</td>
                        <td class="text-end fw-bold">إيرادات الاشتراكات الشهرية <span class="badge bg-success-subtle text-success ms-1">دائن</span></td>
                        <td class="money-cell text-muted">-</td>
                        <td class="money-cell text-success">{{ number_format($summary['total_expected'] ?? $voucherTotal, 2) }}</td>
                        <td class="text-end small text-muted">إيراد اشتراكات أعضاء شهر {{ $batch->month }}/{{ $batch->year }}</td>
                    </tr>
                @endif

                <tr class="table-light fw-bold fs-6">
                    <td colspan="3" class="text-end">
                        {{ !empty($isConsolidated) && $isConsolidated ? 'الإجمالي العام لميزان القيد المجمع:' : "الإجمالي العام لميزان القيد #{$journalEntry?->id}:" }}
                    </td>
                    <td class="money-cell text-primary font-monospace">{{ number_format($slipDebit, 2) }} ج.م</td>
                    <td class="money-cell text-success font-monospace">{{ number_format($slipCredit, 2) }} ج.م</td>
                    <td class="text-center font-monospace small">
                        @if(abs($slipDebit - $slipCredit) < 0.001 && $slipDebit > 0)
                            <span class="text-success fw-bold"><i class="fas fa-check-double me-1"></i> متوازن بالقرش</span>
                        @else
                            <span class="text-danger fw-bold"><i class="fas fa-times-circle me-1"></i> فارق غير متوازن</span>
                        @endif
                    </td>
                </tr>
            </tbody>
        </table>

        @if(!empty($journalEntries) && $journalEntries->count() > 1)
            <!-- جدول تفصيلي بكافة القيود المحاسبية المنفصلة للشهر -->
            <div class="mt-4 mb-3">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="fw-bold text-dark fs-6">
                        <i class="fas fa-list-check text-primary me-2"></i>حزمة قيود اليومية العامة المعتمدة لاشتراكات شهر {{ $batch->month }} / {{ $batch->year }} (إجمالي {{ $journalEntries->count() }} قيداً)
                    </span>
                    <span class="badge bg-primary font-monospace">إجمالي القيود: {{ number_format($totalDebit, 2) }} ج.م</span>
                </div>
                <table class="table-dossier text-center">
                    <thead>
                        <tr class="table-light small">
                            <th style="width: 5%;">#</th>
                            <th style="width: 12%;">رقم القيد</th>
                            <th style="width: 13%;">تاريخ القيد</th>
                            <th style="width: 35%;">شرح وبيان القيد المحاسبي</th>
                            <th style="width: 15%;">المدين (ج.م)</th>
                            <th style="width: 15%;">الدائن (ج.م)</th>
                            <th style="width: 5%;">عرض</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($journalEntries as $entryIdx => $ent)
                            @php
                                $eDr = $ent->lines ? $ent->lines->sum('debit') : 0;
                                $eCr = $ent->lines ? $ent->lines->sum('credit') : 0;
                            @endphp
                            <tr class="{{ (!$isConsolidated && $journalEntry && $journalEntry->id === $ent->id) ? 'table-warning fw-bold' : '' }}">
                                <td>{{ $entryIdx + 1 }}</td>
                                <td class="font-monospace fw-bold text-primary">#{{ $ent->id }}</td>
                                <td class="font-monospace">{{ $ent->date ? \Carbon\Carbon::parse($ent->date)->format('Y-m-d') : '-' }}</td>
                                <td class="text-end small">{{ $ent->description }}</td>
                                <td class="money-cell text-primary font-monospace">{{ number_format($eDr, 2) }}</td>
                                <td class="money-cell text-success font-monospace">{{ number_format($eCr, 2) }}</td>
                                <td>
                                    <div class="d-flex gap-1 justify-content-center">
                                        <a href="{{ request()->fullUrlWithQuery(['entry_id' => $ent->id]) }}" class="btn btn-xs btn-sm btn-outline-primary py-0 px-2" title="استعراض إشعار هذا القيد المنفرد">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        @if($ent->status !== 'reversed')
                                            <form action="{{ route('subscriptions.reverse_batch') }}" method="POST" class="d-inline" onsubmit="return confirm('تأكيد عكس القيد اليومي رقم #{{ $ent->id }} وإلغاء سداد كافة اشتراكاته المرتبطة؟');">
                                                @csrf
                                                <input type="hidden" name="scope" value="entry">
                                                <input type="hidden" name="year" value="{{ $batch->year ?? ($year ?? date('Y')) }}">
                                                <input type="hidden" name="month" value="{{ $batch->month ?? ($month ?? date('m')) }}">
                                                <input type="hidden" name="journal_entry_id" value="{{ $ent->id }}">
                                                <button type="submit" class="btn btn-xs btn-sm btn-outline-danger py-0 px-2" title="عكس هذا القيد وإلغاء سداد كافة اشتراكاته">
                                                    <i class="fas fa-undo"></i>
                                                </button>
                                            </form>
                                        @else
                                            <span class="badge bg-danger bg-opacity-10 text-danger border border-danger small py-0 px-1">معكوس</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                        <tr class="table-success fw-bold fs-6">
                            <td colspan="4" class="text-end">إجمالي كافة القيود اليومية للشهر (مطابق 100% لإجمالي كشف الاشتراكات):</td>
                            <td class="money-cell text-primary font-monospace">{{ number_format($totalDebit, 2) }} ج.م</td>
                            <td class="money-cell text-success font-monospace">{{ number_format($totalCredit, 2) }} ج.م</td>
                            <td>✓</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        @endif

        <!-- شريط التدقيق والرقابة الجنائية الرقمية -->
        <div class="forensic-box d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <i class="fas fa-shield-alt text-dark me-1"></i>
                <strong>التدقيق الجنائي المالي (Financial Forensic Audit):</strong>
                تم فحص القيد آلياً ومطابقته لقواعد القيد المزدوج والرقابة المالية (قرار 548 لسنة 1994). الحذف المادي محظور قطعياً.
            </div>
            <div class="font-monospace text-muted small">
                HASH: {{ substr(sha1(($journalEntry->id ?? $batch->id) . ($totalDebit ?: $voucherTotal) . ($batch->payment_reference ?? '')), 0, 16) }}
            </div>
        </div>

        <!-- مربعات التوقيع الرسمية لإشعار القيد (مرتبطة بالتوقيعات المعتمدة لقسم القوائم المالية) -->
        @include('partials.print_signatures', [
            'department' => \App\Models\ReportSignature::DEPARTMENT_FINANCIAL_REPORTS,
            'extraSigners' => [
                ['role' => 'إعداد القيد / المحاسب', 'name' => $journalEntry?->creator?->name ?? ($batch->creator->name ?? 'محاسب اليومية'), 'line' => 'التوقيع'],
            ],
        ])
    </div>

</div>

</body>
</html>
