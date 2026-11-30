@extends('layouts.print')

@php
    $isSummary = ($reportType ?? 'summary') === 'summary' && $selectedModuleKey === 'subscriptions';
    $orientation = $orientation ?? 'landscape';
    $isLandscape = ($orientation === 'landscape');
    $effectivePerPage = $perPage ?? ($isLandscape ? 20 : 28);
@endphp

@section('title', 'تقرير رسمي: ' . $moduleInfo['name'] . ($targetMember ? ' - ' . $targetMember->name : '') . ' - ' . date('Y/m/d'))
@section('page-orientation', $orientation)
@section('container-class', 'has-sheets')
@section('hide-default-toolbar', '1')

@section('custom-styles')
<style>
    @page {
        size: A4 {{ $orientation }} !important;
        margin: 6mm 8mm 6mm 8mm !important;
    }
    @media screen {
        .print-container, .print-toolbar {
            max-width: {{ $isLandscape ? '297mm' : '210mm' }};
        }
    }
    .bismillah {
        font-size: 9.5pt;
        font-weight: bold;
        text-align: center;
        margin-bottom: 2px;
        color: #334155;
    }
    .official-header {
        border-bottom: 1.5px solid #94a3b8;
        padding-bottom: 4px;
        margin-bottom: 5px;
    }
    /* بطاقة بيانات وهوية العضو متناسقة وأنيقة وموفرة للحبر */
    .member-identity-card {
        border: 1px solid #cbd5e1;
        background-color: #f8fafc;
        padding: 4px 8px;
        margin-bottom: 5px;
        border-radius: 4px;
    }
    .member-name-large {
        font-size: 11pt !important;
        font-weight: 700 !important;
        color: #0f172a !important;
        letter-spacing: -0.2px;
    }
    .member-nid-large {
        font-size: 9.5pt !important;
        font-weight: 700 !important;
        font-family: 'Courier New', Courier, monospace !important;
        border: 1px solid #94a3b8;
        padding: 1px 5px;
        border-radius: 3px;
        background-color: #ffffff;
        display: inline-block;
        color: #0f172a;
    }
    .member-dept-large {
        font-size: 9.5pt !important;
        font-weight: 700 !important;
        color: #0f766e !important;
    }
    /* ترويسات وجداول موفرة للحبر (رمادي فاتح بدون أي تظليل أسود مصمت) */
    .ink-header th, .table-ink th {
        background-color: #f1f5f9 !important;
        color: #0f172a !important;
        font-weight: 700 !important;
        border: 1px solid #94a3b8 !important;
        font-size: 8.5pt !important;
        vertical-align: middle;
        padding: 2.5px 3.5px !important;
    }
    .ink-subtotal td, .subtotal-row td, .table-ink tfoot th, .table-ink tfoot td {
        background-color: #f8fafc !important;
        font-weight: 700 !important;
        border-top: 1.5px solid #94a3b8 !important;
        border-bottom: 1.5px solid #94a3b8 !important;
        color: #0f172a !important;
        font-size: 8.5pt !important;
        padding: 2.5px 3.5px !important;
    }
    .table-ink tbody td {
        font-size: 8.5pt !important;
        padding: 2px 3.5px !important;
        border: 1px solid #cbd5e1 !important;
    }
    .year-header-banner {
        background-color: #f1f5f9 !important;
        color: #1e293b !important;
        font-weight: 700 !important;
        font-size: 9pt !important;
        border: 1px solid #cbd5e1 !important;
        padding: 3px 8px;
        border-radius: 3px;
    }
    .badge-ink {
        border: 1px solid #94a3b8;
        background-color: #ffffff;
        color: #0f172a;
        padding: 1px 4px;
        border-radius: 3px;
        font-size: 7.5pt;
        font-weight: 600;
        display: inline-block;
    }
    .table-bordered th, .table-bordered td {
        border: 1px solid #cbd5e1 !important;
        padding: 2.5px 3.5px !important;
    }
    .avoid-break {
        page-break-inside: avoid;
    }
    .page-break {
        page-break-after: always !important;
        break-after: page !important;
    }
    .sheet-table-wrapper {
        min-height: 0;
    }
    @media print {
        body {
            background-color: #ffffff !important;
            color: #000000 !important;
            font-size: 8.5pt !important;
        }
    }
</style>
@endsection

@section('content')

    <!-- شريط أدوات الطباعة وتبديل أنماط التصميم (لا يظهر في الطباعة) -->
    <div class="print-toolbar d-print-none mb-3">
        <div class="card shadow-sm border bg-white p-2">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                <div class="d-flex align-items-center gap-2">
                    <button onclick="window.print()" class="btn btn-dark fw-bold px-3">
                        <i class="fas fa-print me-1"></i> طباعة فورية (A4 {{ $isLandscape ? 'بالعرض' : 'بالطول' }})
                    </button>
                    <a href="{{ route('reports.custom_builder', array_merge(request()->all(), ['module' => $selectedModuleKey])) }}" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-right me-1"></i> العودة للمركز
                    </a>
                </div>

                <!-- التحكم في اتجاه الورقة وكثافة السطور -->
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <div class="btn-group btn-group-sm" role="group" title="اتجاه الصفحة">
                        <a href="{{ request()->fullUrlWithQuery(['orientation' => 'landscape', 'per_page' => $perPage ?? 20]) }}" 
                           class="btn {{ $isLandscape ? 'btn-secondary fw-bold' : 'btn-outline-secondary' }}">
                            <i class="fas fa-arrows-alt-h me-1"></i> A4 بالعرض
                        </a>
                        <a href="{{ request()->fullUrlWithQuery(['orientation' => 'portrait', 'per_page' => $perPage ?? 28]) }}" 
                           class="btn {{ !$isLandscape ? 'btn-secondary fw-bold' : 'btn-outline-secondary' }}">
                            <i class="fas fa-arrows-alt-v me-1"></i> A4 بالطول
                        </a>
                    </div>

                    <div class="d-flex align-items-center gap-1 border rounded px-2 py-1 bg-light">
                        <span class="small text-muted fw-bold">السطور بالصفحة:</span>
                        <div class="btn-group btn-group-sm" role="group">
                            @foreach([15, 20, 25, 30] as $cnt)
                                <a href="{{ request()->fullUrlWithQuery(['per_page' => $cnt]) }}" 
                                   class="btn btn-sm {{ ($perPage ?? ($isLandscape ? 20 : 28)) == $cnt ? 'btn-dark fw-bold' : 'btn-outline-dark' }}">
                                    {{ $cnt }}
                                </a>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            @if($selectedModuleKey === 'subscriptions')
            <div class="d-flex align-items-center gap-2 flex-wrap pt-2 border-top">
                <!-- التبديل بين تقارير إجمالية أو تفصيلية -->
                <div class="btn-group btn-group-sm" role="group">
                    <a href="{{ request()->fullUrlWithQuery(['report_type' => 'summary', 'layout' => 'summary_monthly', 'search' => null]) }}" 
                       class="btn {{ $isSummary ? 'btn-primary fw-bold' : 'btn-outline-primary' }}">
                        📊 تقارير إجمالية للصندوق
                    </a>
                    <a href="{{ request()->fullUrlWithQuery(['report_type' => 'detailed', 'layout' => 'matrix', 'search' => $targetMember ? $targetMember->name : request('search')]) }}" 
                       class="btn {{ !$isSummary ? 'btn-success fw-bold' : 'btn-outline-success' }}">
                        👤 كشف حساب تفصيلي للعضو
                    </a>
                </div>

                @if($isSummary)
                <!-- أنماط التقارير الإجمالية الثلاثة (صور 2، 4، 3) -->
                <div class="d-flex align-items-center gap-1">
                    <a href="{{ request()->fullUrlWithQuery(['report_type' => 'summary', 'layout' => 'summary_monthly']) }}" 
                       class="btn btn-sm {{ ($activeLayout ?? 'summary_monthly') === 'summary_monthly' ? 'btn-dark fw-bold' : 'btn-outline-secondary' }}" title="كشف إجمالي شهري لبنود الاشتراكات">
                        📊 1. إجمالي الصندوق الشهري بالبنود (صورة 2)
                    </a>
                    <a href="{{ request()->fullUrlWithQuery(['report_type' => 'summary', 'layout' => 'summary_pivot']) }}" 
                       class="btn btn-sm {{ ($activeLayout ?? 'summary_monthly') === 'summary_pivot' ? 'btn-dark fw-bold' : 'btn-outline-secondary' }}" title="مصفوفة الشهور والجهات">
                        🏢 2. مصفوفة إجمالي الجهات والشهور (صورة 4)
                    </a>
                    <a href="{{ request()->fullUrlWithQuery(['report_type' => 'summary', 'layout' => 'summary_breakdown']) }}" 
                       class="btn btn-sm {{ ($activeLayout ?? 'summary_monthly') === 'summary_breakdown' ? 'btn-dark fw-bold' : 'btn-outline-secondary' }}" title="بيان إجمالي الشهور والجهات مفصل بالبنود">
                        📑 3. إجمالي الشهور والجهات مفصل بالبنود (صورة 3)
                    </a>
                </div>
                @else
                <!-- أنماط التقارير التفصيلية للعضو (صور 5، 1، وغيرها) -->
                <div class="d-flex align-items-center gap-1">
                    <a href="{{ request()->fullUrlWithQuery(['report_type' => 'detailed', 'layout' => 'matrix']) }}" 
                       class="btn btn-sm {{ in_array(($activeLayout ?? 'matrix'), ['matrix', 'detailed_items']) ? 'btn-dark fw-bold' : 'btn-outline-secondary' }}" title="جدول تفصيلي مصفوفي أفقي بالبنود">
                        🌟 1. تفصيلي بالبنود (صورة 5)
                    </a>
                    <a href="{{ request()->fullUrlWithQuery(['report_type' => 'detailed', 'layout' => 'condensed']) }}" 
                       class="btn btn-sm {{ ($activeLayout ?? 'matrix') === 'condensed' ? 'btn-dark fw-bold' : 'btn-outline-secondary' }}" title="ملخص مالي شهري للعضو">
                        📄 2. ملخص مالي (صورة 1)
                    </a>
                    <a href="{{ request()->fullUrlWithQuery(['report_type' => 'detailed', 'layout' => 'annual']) }}" 
                       class="btn btn-sm {{ ($activeLayout ?? 'matrix') === 'annual' ? 'btn-dark fw-bold' : 'btn-outline-secondary' }}" title="فحص سنوي اكتواري لـ 32 عاماً">
                        📊 3. فحص سنوي اكتواري
                    </a>
                    <a href="{{ request()->fullUrlWithQuery(['report_type' => 'detailed', 'layout' => 'chronological']) }}" 
                       class="btn btn-sm {{ ($activeLayout ?? 'matrix') === 'chronological' ? 'btn-dark fw-bold' : 'btn-outline-secondary' }}" title="سجل زمني مبوب">
                        📑 4. سجل زمني
                    </a>
                </div>
                @endif
            </div>
            @endif
        </div>
    </div>

@php
    $arabicMonths = [
        1 => 'يناير (01)', 2 => 'فبراير (02)', 3 => 'مارس (03)', 4 => 'أبريل (04)',
        5 => 'مايو (05)', 6 => 'يونيو (06)', 7 => 'يوليو (07)', 8 => 'أغسطس (08)',
        9 => 'سبتمبر (09)', 10 => 'أكتوبر (10)', 11 => 'نوفمبر (11)', 12 => 'ديسمبر (12)'
    ];

    $standardItemCols = [
        'ثابت الوظيفي',
        'متغير الوظيفي',
        'الدفعة',
        'السهر',
        'متغير1',
        'متغير2',
        'متغير3',
        'متغير4',
        'خصم سنوات سابقة',
        'اشتراك جديد',
        'إجازة بدون مرتب',
    ];
@endphp

{{-- =========================================================================
     القسم الأول: تقارير إجمالية (SUMMARY REPORTS)
     ========================================================================= --}}
@if($isSummary)

    {{-- النمط أ: إجمالي الصندوق الشهري حسب البنود (صورة 2) --}}
    @if(($activeLayout ?? 'summary_monthly') === 'summary_monthly')
        @php
            $yearsCount = count($summaryMonthlyByYear);
            $yIdx = 0;
        @endphp
        @forelse($summaryMonthlyByYear as $yKey => $yData)
            @php $yIdx++; @endphp
            <div class="print-page-sheet mb-4" id="page_sheet_{{ $yIdx }}">
                <!-- شارة الورقة في المعاينة على الشاشة -->
                <div class="sheet-badge d-print-none">ورقة A4 — صفحة {{ $yIdx }} من {{ $yearsCount }}</div>

                <div>
                    <div class="bismillah">بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ</div>
                    <div class="official-header">
                        <div class="row align-items-center">
                            @if(fund_logo())
                            <div class="col-auto">
                                <img src="{{ fund_logo() }}" alt="شعار الصندوق" style="max-height: 48px; max-width: 120px; object-fit: contain;">
                            </div>
                            @endif
                            <div class="col">
                                <div class="fw-bold" style="font-size: 10.5pt;">جمهورية مصر العربية — الهيئة العامة للرقابة المالية</div>
                                <div class="fw-bold text-dark" style="font-size: 11.5pt;">{{ fund_name() ?: 'صندوق التأمين الخاص للعاملين بالهيئة العامة للطرق والكباري' }}</div>
                                <div class="small text-muted" style="font-size: 8.5pt;">{{ fund_decree() ?: 'مسجل بالهيئة تحت رقم (548) لسنة 1994' }} | تقارير الاشتراكات الإجمالية</div>
                            </div>
                            <div class="col-4 text-start">
                                <div class="border p-2 text-center bg-light" style="border-color: #cbd5e1 !important; border-radius: 4px;">
                                    <div class="fw-bold text-primary" style="font-size: 10pt;">صفحة ( {{ $yIdx }} ) من ( {{ $yearsCount }} )</div>
                                    <div class="small fw-semibold text-dark" style="font-size: 8.5pt;">السنة المالية: {{ $yKey }}</div>
                                    <div class="small text-muted" style="font-size: 7.5pt;">تاريخ الطباعة: {{ date('Y/m/d H:i') }}</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="year-header-banner mb-2 d-flex justify-content-between align-items-center">
                        <div>
                            📊 كشف إجمالي استقطاعات الصندوق الشهرية حسب البنود لسنة ( <strong>{{ $yKey }}</strong> )
                        </div>
                        <div class="small">
                            الإجمالي العام: <strong class="font-monospace fs-6">{{ number_format($yData['year_grand_total'], 2) }} ج.م</strong> | 
                            الثابت: <strong class="font-monospace">{{ number_format($yData['year_fixed_total'], 2) }}</strong> | 
                            المتغير: <strong class="font-monospace">{{ number_format($yData['year_variable_total'], 2) }}</strong>
                        </div>
                    </div>

                    <div class="sheet-table-wrapper">
                        <table class="table table-bordered table-sm text-center align-middle mb-2 table-ink" style="font-size: 9pt;">
                            <thead class="ink-header">
                                <tr>
                                    <th style="width: 25px;">#</th>
                                    <th style="width: 80px;">التاريخ</th>
                                    @foreach($standardItemCols as $colName)
                                        <th class="text-end">{{ $colName }}</th>
                                    @endforeach
                                    <th style="width: 85px;" class="text-end">اجمالي الثابت</th>
                                    <th style="width: 85px;" class="text-end">اجمالي المتغير</th>
                                    <th style="width: 95px;" class="text-end">اجمالي الاشتراكات</th>
                                </tr>
                            </thead>
                            <tbody>
                                @for($m = 1; $m <= 12; $m++)
                                    @php
                                        $mData = $yData['months'][$m] ?? null;
                                        $hasData = $mData && ($mData['month_total'] > 0);
                                    @endphp
                                    <tr>
                                        <td>{{ $m }}</td>
                                        <td class="fw-bold">{{ $arabicMonths[$m] ?? sprintf('%02d', $m) }}</td>
                                        @foreach($standardItemCols as $colName)
                                            @php $val = $mData['items'][$colName] ?? 0; @endphp
                                            <td class="text-end font-monospace {{ $val > 0 ? 'fw-bold' : 'text-muted' }}">
                                                {{ $val > 0 ? number_format($val, 2) : '-' }}
                                            </td>
                                        @endforeach
                                        <td class="text-end font-monospace fw-bold">{{ $hasData && $mData['fixed_total'] > 0 ? number_format($mData['fixed_total'], 2) : '-' }}</td>
                                        <td class="text-end font-monospace fw-bold">{{ $hasData && $mData['variable_total'] > 0 ? number_format($mData['variable_total'], 2) : '-' }}</td>
                                        <td class="text-end font-monospace fw-bold bg-light fs-6">{{ $hasData ? number_format($mData['month_total'], 2) : '-' }}</td>
                                    </tr>
                                @endfor
                            </tbody>
                            <tfoot class="ink-subtotal">
                                <tr class="fw-bold fs-6">
                                    <td colspan="2" class="text-center">Grand Total (الإجمالي العام):</td>
                                    @foreach($standardItemCols as $colName)
                                        @php $val = $yData['year_items'][$colName] ?? 0; @endphp
                                        <td class="text-end font-monospace">{{ $val > 0 ? number_format($val, 2) : '-' }}</td>
                                    @endforeach
                                    <td class="text-end font-monospace">{{ number_format($yData['year_fixed_total'], 2) }}</td>
                                    <td class="text-end font-monospace">{{ number_format($yData['year_variable_total'], 2) }}</td>
                                    <td class="text-end font-monospace text-primary fs-6">{{ number_format($yData['year_grand_total'], 2) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

                <div>
                    <div class="mt-2 pt-1 avoid-break">
                        @include('partials.print_signatures', ['department' => \App\Models\ReportSignature::DEPARTMENT_GENERAL])
                    </div>

                    <div class="sheet-footer pt-1 mt-2 d-flex justify-content-between align-items-center text-muted" style="font-size: 7.5pt;">
                        <div>صندوق التأمين الخاص للعاملين بالهيئة العامة للطرق والكباري — منظومة سند الرقمية</div>
                        <div class="fw-bold text-dark">صفحة ( {{ $yIdx }} ) من ( {{ $yearsCount }} )</div>
                        <div>تاريخ الطباعة: {{ date('Y-m-d H:i') }} | كود: #{{ strtoupper(substr(md5(request()->fullUrl().$yKey), 0, 8)) }}</div>
                    </div>
                </div>
            </div>
        @empty
            <div class="alert alert-light text-center border p-4 my-4">
                لا توجد اشتراكات مسجلة للفترة المحددة.
            </div>
        @endforelse

    {{-- النمط ب: مصفوفة إجمالي الجهات والشهور Pivot (صورة 4) --}}
    @elseif(($activeLayout ?? 'summary_monthly') === 'summary_pivot')
        @php
            $yearsCount = count($summaryPivotByYear);
            $yIdx = 0;
        @endphp
        @forelse($summaryPivotByYear as $yKey => $pData)
            @php $yIdx++; @endphp
            <div class="print-page-sheet mb-4" id="page_sheet_{{ $yIdx }}">
                <!-- شارة الورقة في المعاينة على الشاشة -->
                <div class="sheet-badge d-print-none">ورقة A4 — صفحة {{ $yIdx }} من {{ $yearsCount }}</div>

                <div>
                    <div class="bismillah">بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ</div>
                    <div class="official-header">
                        <div class="row align-items-center">
                            @if(fund_logo())
                            <div class="col-auto">
                                <img src="{{ fund_logo() }}" alt="شعار الصندوق" style="max-height: 48px; max-width: 120px; object-fit: contain;">
                            </div>
                            @endif
                            <div class="col">
                                <div class="fw-bold" style="font-size: 10.5pt;">جمهورية مصر العربية — الهيئة العامة للرقابة المالية</div>
                                <div class="fw-bold text-dark" style="font-size: 11.5pt;">{{ fund_name() ?: 'صندوق التأمين الخاص للعاملين بالهيئة العامة للطرق والكباري' }}</div>
                                <div class="small text-muted" style="font-size: 8.5pt;">{{ fund_decree() ?: 'مسجل بالهيئة تحت رقم (548) لسنة 1994' }} | مصفوفة الجهات والإدارات الشهرية (Pivot)</div>
                            </div>
                            <div class="col-4 text-start">
                                <div class="border p-2 text-center bg-light" style="border-color: #cbd5e1 !important; border-radius: 4px;">
                                    <div class="fw-bold text-primary" style="font-size: 10pt;">صفحة ( {{ $yIdx }} ) من ( {{ $yearsCount }} )</div>
                                    <div class="small fw-semibold text-dark" style="font-size: 8.5pt;">السنة المالية: {{ $yKey }}</div>
                                    <div class="small text-muted" style="font-size: 7.5pt;">تاريخ الطباعة: {{ date('Y/m/d H:i') }}</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="year-header-banner mb-2 d-flex justify-content-between align-items-center">
                        <div>
                            🏢 مصفوفة إجمالي الاشتراكات حسب الجهات والشهور لسنة ( <strong>{{ $yKey }}</strong> )
                        </div>
                        <div class="small">
                            إجمالي اشتراكات كافة الجهات: <strong class="font-monospace fs-6">{{ number_format($pData['grand_total'], 2) }} ج.م</strong>
                        </div>
                    </div>

                    <div class="sheet-table-wrapper">
                        <table class="table table-bordered table-sm text-center align-middle mb-2 table-ink" style="font-size: 9pt;">
                            <thead class="ink-header">
                                <tr>
                                    <th style="width: 85px;">Row Labels (التاريخ)</th>
                                    @foreach($summaryEntities as $ent)
                                        <th class="text-end">{{ $ent }}</th>
                                    @endforeach
                                    <th style="width: 100px;" class="text-end bg-light">Grand Total (الإجمالي)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @for($m = 1; $m <= 12; $m++)
                                    @php
                                        $mTot = $pData['month_totals'][$m] ?? 0;
                                    @endphp
                                    <tr>
                                        <td class="fw-bold font-monospace">01/{{ sprintf('%02d', $m) }}/{{ $yKey }}</td>
                                        @foreach($summaryEntities as $ent)
                                            @php $val = $pData['matrix'][$m][$ent] ?? 0; @endphp
                                            <td class="text-end font-monospace {{ $val > 0 ? 'fw-bold' : 'text-muted' }}">
                                                {{ $val > 0 ? number_format($val, 2) : '-' }}
                                            </td>
                                        @endforeach
                                        <td class="text-end font-monospace fw-bold bg-light fs-6">
                                            {{ $mTot > 0 ? number_format($mTot, 2) : '-' }}
                                        </td>
                                    </tr>
                                @endfor
                            </tbody>
                            <tfoot class="ink-subtotal">
                                <tr class="fw-bold fs-6">
                                    <td class="text-center">Grand Total:</td>
                                    @foreach($summaryEntities as $ent)
                                        @php $entTot = $pData['entity_totals'][$ent] ?? 0; @endphp
                                        <td class="text-end font-monospace">{{ $entTot > 0 ? number_format($entTot, 2) : '-' }}</td>
                                    @endforeach
                                    <td class="text-end font-monospace text-primary fs-6">{{ number_format($pData['grand_total'], 2) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

                <div>
                    <div class="mt-2 pt-1 avoid-break">
                        @include('partials.print_signatures', ['department' => \App\Models\ReportSignature::DEPARTMENT_GENERAL])
                    </div>

                    <div class="sheet-footer pt-1 mt-2 d-flex justify-content-between align-items-center text-muted" style="font-size: 7.5pt;">
                        <div>صندوق التأمين الخاص للعاملين بالهيئة العامة للطرق والكباري — منظومة سند الرقمية</div>
                        <div class="fw-bold text-dark">صفحة ( {{ $yIdx }} ) من ( {{ $yearsCount }} )</div>
                        <div>تاريخ الطباعة: {{ date('Y-m-d H:i') }} | كود: #{{ strtoupper(substr(md5(request()->fullUrl().$yKey), 0, 8)) }}</div>
                    </div>
                </div>
            </div>
        @empty
            <div class="alert alert-light text-center border p-4 my-4">
                لا توجد اشتراكات مسجلة للفترة المحددة.
            </div>
        @endforelse

    {{-- النمط ج: إجمالي الشهور والجهات مفصل بالبنود (صورة 3) --}}
    @elseif(($activeLayout ?? 'summary_monthly') === 'summary_breakdown')
        @php
            $yearsCount = count($summaryBreakdownByYear);
            $yIdx = 0;
        @endphp
        @forelse($summaryBreakdownByYear as $yKey => $bData)
            @php $yIdx++; @endphp
            <div class="print-page-sheet mb-4" id="page_sheet_{{ $yIdx }}">
                <!-- شارة الورقة في المعاينة على الشاشة -->
                <div class="sheet-badge d-print-none">ورقة A4 — صفحة {{ $yIdx }} من {{ $yearsCount }}</div>

                <div>
                    <div class="bismillah">بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ</div>
                    <div class="official-header">
                        <div class="row align-items-center">
                            @if(fund_logo())
                            <div class="col-auto">
                                <img src="{{ fund_logo() }}" alt="شعار الصندوق" style="max-height: 48px; max-width: 120px; object-fit: contain;">
                            </div>
                            @endif
                            <div class="col">
                                <div class="fw-bold" style="font-size: 10.5pt;">جمهورية مصر العربية — الهيئة العامة للرقابة المالية</div>
                                <div class="fw-bold text-dark" style="font-size: 11.5pt;">{{ fund_name() ?: 'صندوق التأمين الخاص للعاملين بالهيئة العامة للطرق والكباري' }}</div>
                                <div class="small text-muted" style="font-size: 8.5pt;">{{ fund_decree() ?: 'مسجل بالهيئة تحت رقم (548) لسنة 1994' }} | بيان اشتراكات الجهات الشهري المفصل بالبنود</div>
                            </div>
                            <div class="col-4 text-start">
                                <div class="border p-2 text-center bg-light" style="border-color: #cbd5e1 !important; border-radius: 4px;">
                                    <div class="fw-bold text-primary" style="font-size: 10pt;">صفحة ( {{ $yIdx }} ) من ( {{ $yearsCount }} )</div>
                                    <div class="small fw-semibold text-dark" style="font-size: 8.5pt;">السنة المالية: {{ $yKey }}</div>
                                    <div class="small text-muted" style="font-size: 7.5pt;">تاريخ الطباعة: {{ date('Y/m/d H:i') }}</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="year-header-banner mb-3 d-flex justify-content-between align-items-center">
                        <div>
                            📑 كشف إجمالي اشتراكات الشهور والجهات مفصل بالبنود لسنة ( <strong>{{ $yKey }}</strong> )
                        </div>
                        <div class="small">
                            الإجمالي العام للسنة: <strong class="font-monospace fs-6">{{ number_format($bData['year_grand_total'], 2) }} ج.م</strong>
                        </div>
                    </div>

                    <div class="sheet-table-wrapper">
                        @foreach($bData['months'] as $mNum => $mGroup)
                            <div class="avoid-break mb-3">
                                <div class="p-1 px-2 bg-light border fw-bold mb-1 d-flex justify-content-between align-items-center" style="font-size: 10px;">
                                    <span>📅 شهر: 01/{{ sprintf('%02d', $mNum) }}/{{ $yKey }} ({{ $arabicMonths[$mNum] ?? '' }})</span>
                                    <span>إجمالي استقطاعات الشهر: <strong class="font-monospace">{{ number_format($mGroup['month_subtotal'], 2) }} ج.م</strong></span>
                                </div>

                                <table class="table table-bordered table-sm text-center align-middle mb-1 table-ink" style="font-size: 9pt;">
                                    <thead class="ink-header">
                                        <tr>
                                            <th style="width: 25px;">#</th>
                                            <th style="width: 130px;" class="text-start">الجهة</th>
                                            @foreach($standardItemCols as $colName)
                                                <th class="text-end">{{ $colName }}</th>
                                            @endforeach
                                            <th style="width: 80px;" class="text-end">اجمالي الثابت</th>
                                            <th style="width: 80px;" class="text-end">اجمالي المتغير</th>
                                            <th style="width: 90px;" class="text-end">اجمالي الاشتراكات</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @php $entIdx = 0; @endphp
                                        @foreach($mGroup['entities'] as $eName => $eData)
                                            @php $entIdx++; @endphp
                                            <tr>
                                                <td>{{ $entIdx }}</td>
                                                <td class="text-start fw-bold">{{ $eName }}</td>
                                                @foreach($standardItemCols as $colName)
                                                    @php $val = $eData['items'][$colName] ?? 0; @endphp
                                                    <td class="text-end font-monospace {{ $val > 0 ? 'fw-bold' : 'text-muted' }}">
                                                        {{ $val > 0 ? number_format($val, 2) : '-' }}
                                                    </td>
                                                @endforeach
                                                <td class="text-end font-monospace fw-bold">{{ $eData['fixed_total'] > 0 ? number_format($eData['fixed_total'], 2) : '-' }}</td>
                                                <td class="text-end font-monospace fw-bold">{{ $eData['variable_total'] > 0 ? number_format($eData['variable_total'], 2) : '-' }}</td>
                                                <td class="text-end font-monospace fw-bold bg-light">{{ number_format($eData['total'], 2) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                    <tfoot class="ink-subtotal">
                                        <tr class="fw-bold">
                                            <td colspan="2" class="text-center font-monospace">01/{{ sprintf('%02d', $mNum) }}/{{ $yKey }} Total:</td>
                                            @foreach($standardItemCols as $colName)
                                                @php $val = $mGroup['item_subtotals'][$colName] ?? 0; @endphp
                                                <td class="text-end font-monospace">{{ $val > 0 ? number_format($val, 2) : '-' }}</td>
                                            @endforeach
                                            <td class="text-end font-monospace">{{ number_format($mGroup['month_fixed_subtotal'], 2) }}</td>
                                            <td class="text-end font-monospace">{{ number_format($mGroup['month_variable_subtotal'], 2) }}</td>
                                            <td class="text-end font-monospace text-primary fs-6">{{ number_format($mGroup['month_subtotal'], 2) }}</td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div>
                    <div class="mt-2 pt-1 avoid-break">
                        @include('partials.print_signatures', ['department' => \App\Models\ReportSignature::DEPARTMENT_GENERAL])
                    </div>

                    <div class="sheet-footer pt-1 mt-2 d-flex justify-content-between align-items-center text-muted" style="font-size: 7.5pt;">
                        <div>صندوق التأمين الخاص للعاملين بالهيئة العامة للطرق والكباري — منظومة سند الرقمية</div>
                        <div class="fw-bold text-dark">صفحة ( {{ $yIdx }} ) من ( {{ $yearsCount }} )</div>
                        <div>تاريخ الطباعة: {{ date('Y-m-d H:i') }} | كود: #{{ strtoupper(substr(md5(request()->fullUrl().$yKey), 0, 8)) }}</div>
                    </div>
                </div>
            </div>
        @empty
            <div class="alert alert-light text-center border p-4 my-4">
                لا توجد اشتراكات مسجلة للفترة المحددة.
            </div>
        @endforelse
    @endif

{{-- =========================================================================
     القسم الثاني: تقارير تفصيلية (DETAILED REPORTS)
     ========================================================================= --}}
@else

    @php
        $yearsList = !empty($matrixGroupedByYear) ? $matrixGroupedByYear : [];
        if (empty($yearsList) && !empty($matrixByMonth)) {
            foreach($matrixByMonth as $ym => $mData) {
                $yearsList[$mData['year']][$mData['month']] = $mData;
            }
            krsort($yearsList);
            foreach($yearsList as $y => &$mGroup) {
                ksort($mGroup);
            }
            unset($mGroup);
        }
        $totalYearsCount = count($yearsList);
        $currentYearIdx = 0;
    @endphp

    {{-- النمط 1: كشف تحليلي تفصيلي بالبنود (صورة 5 - Page 2) ومصفوفي --}}
    @if(in_array(($activeLayout ?? 'matrix'), ['matrix', 'detailed_items']) && $selectedModuleKey === 'subscriptions' && $targetMember && !empty($yearsList))

        @foreach($yearsList as $yearKey => $months)
            @php $currentYearIdx++; @endphp
            <div class="print-page-sheet mb-4" id="page_sheet_{{ $currentYearIdx }}">
                <!-- شارة الورقة في المعاينة على الشاشة -->
                <div class="sheet-badge d-print-none">ورقة A4 — سنة {{ $yearKey }} (صفحة {{ $currentYearIdx }} من {{ $totalYearsCount }})</div>

                <div>
                    <!-- 1. ترويسة البسملة -->
                    <div class="bismillah">بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ</div>

                    <!-- 2. الترويسة المؤسسية الرسمية -->
                    <div class="official-header">
                        <div class="row align-items-center">
                            @if(fund_logo())
                            <div class="col-auto">
                                <img src="{{ fund_logo() }}" alt="شعار الصندوق" style="max-height: 48px; max-width: 120px; object-fit: contain;">
                            </div>
                            @endif
                            <div class="col">
                                <div class="fw-bold" style="font-size: 10.5pt;">جمهورية مصر العربية — الهيئة العامة للرقابة المالية</div>
                                <div class="fw-bold text-dark" style="font-size: 11.5pt;">{{ fund_name() ?: 'صندوق التأمين الخاص للعاملين بالهيئة العامة للطرق والكباري' }}</div>
                                <div class="small text-muted" style="font-size: 8.5pt;">{{ fund_decree() ?: 'مسجل بالهيئة تحت رقم (548) لسنة 1994' }} | كشف حساب تفصيلي بالبنود (قرار 548)</div>
                            </div>
                            <div class="col-4 text-start">
                                <div class="border p-2 text-center bg-light" style="border-color: #cbd5e1 !important; border-radius: 4px;">
                                    <div class="fw-bold text-primary" style="font-size: 10pt;">صفحة ( {{ $currentYearIdx }} ) من ( {{ $totalYearsCount }} )</div>
                                    <div class="small fw-semibold text-dark" style="font-size: 8.5pt;">سنة الكشف: {{ $yearKey }}</div>
                                    <div class="small text-muted" style="font-size: 7.5pt;">تاريخ الطباعة: {{ date('Y/m/d H:i') }}</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 3. بطاقة بيانات وهوية العضو البارزة المتناسقة الموفرة للحبر -->
                    <div class="member-identity-card avoid-break">
                        <div class="row align-items-center pb-1 mb-1 border-bottom" style="border-color: #cbd5e1 !important;">
                            <div class="col-5">
                                <small class="text-muted d-block" style="font-size: 8pt;">اسم العضو بالكامل:</small>
                                <div class="member-name-large">{{ $targetMember->name }}</div>
                            </div>
                            <div class="col-4 text-center">
                                <small class="text-muted d-block" style="font-size: 8pt;">الرقم القومي (14 رقم):</small>
                                <div class="member-nid-large">{{ $targetMember->national_id }}</div>
                            </div>
                            <div class="col-3 text-start">
                                <small class="text-muted d-block" style="font-size: 8pt;">جهة العمل / الإدارة:</small>
                                <div class="member-dept-large">{{ $targetMember->department ?: 'العام' }}</div>
                            </div>
                        </div>

                        <div class="row g-1 pt-1 text-dark" style="font-size: 8.5pt;">
                            <div class="col-3">
                                <span class="text-muted">رقم العضوية:</span>
                                <strong>{{ $memberSummary['code'] }}</strong>
                                @if($memberSummary['is_founder'])
                                    <span class="badge-ink ms-1">مؤسس 1994</span>
                                @endif
                                @if(!empty($memberSummary['is_seconded']))
                                    <span class="badge-ink ms-1">معار / إجازة</span>
                                @endif
                            </div>
                            <div class="col-3">
                                <span class="text-muted">رقم الموظف:</span>
                                <strong>{{ $memberSummary['employee_id'] }}</strong>
                            </div>
                            <div class="col-3">
                                <span class="text-muted">المسمى الوظيفي:</span>
                                <strong>{{ $memberSummary['job_title'] }}</strong>
                            </div>
                            <div class="col-3">
                                <span class="text-muted">الأجر الأساسي الساري:</span>
                                <strong class="font-monospace">{{ number_format($memberSummary['basic_salary'], 2) }} ج.م</strong>
                            </div>
                            <div class="col-3">
                                <span class="text-muted">تاريخ التعيين:</span>
                                <strong>{{ $memberSummary['hiring_date'] }}</strong>
                            </div>
                            <div class="col-3">
                                <span class="text-muted">تاريخ الاشتراك:</span>
                                <strong>{{ $memberSummary['join_date'] }}</strong>
                            </div>
                            <div class="col-3">
                                <span class="text-muted">مدة الاشتراك:</span>
                                <strong class="text-primary">{{ $memberSummary['tenure_text'] }}</strong>
                            </div>
                            <div class="col-3">
                                <span class="text-muted">تاريخ بلوغ المعاش المقدر:</span>
                                <strong>{{ $memberSummary['retirement_date'] }}</strong>
                            </div>
                        </div>
                    </div>

                    <!-- 4. شريط عنوان السنة -->
                    <div class="year-header-banner mb-2 d-flex justify-content-between align-items-center">
                        <div>
                            🌟 جدول الاستقطاعات الشهرية التحليلي والمصفوفي — لسنة ( <strong>{{ $yearKey }}</strong> )
                        </div>
                        <div class="small">
                            عدد شهور السداد المسجلة بالسنة: <strong>{{ count($months) }} شهراً</strong>
                        </div>
                    </div>

                    <!-- 5. جدول استقطاعات السنة (أعمدة البنود، ترويسة رمادية فاتحة موفرة للحبر) -->
                    <div class="sheet-table-wrapper">
                        <table class="table table-bordered table-sm text-center align-middle mb-2 table-ink table-fixed" style="font-size: 8pt; width: 100%;">
                            <thead class="ink-header">
                                <tr>
                                    <th style="width: 25px;">#</th>
                                    <th style="width: 75px;">الشهر</th>
                                    <th style="width: 55px;">الحالة</th>
                                    @foreach($uniqueDetailNames as $dName)
                                        <th class="text-end">{{ $dName }}</th>
                                    @endforeach
                                    <th style="width: 75px;" class="text-end">اجمالي الثابت</th>
                                    <th style="width: 75px;" class="text-end">اجمالي المتغير</th>
                                    <th style="width: 85px;" class="text-end">اجمالي الاشتراكات</th>
                                    <th style="width: 70px;">رقم السند</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($months as $mNum => $mData)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td class="fw-bold">{{ $arabicMonths[$mNum] ?? sprintf('%02d', $mNum) }}</td>
                                        <td>
                                            <span class="badge-ink">{{ $mData['is_paid'] ? 'مسدد' : 'غير مسدد' }}</span>
                                        </td>
                                        @foreach($uniqueDetailNames as $dName)
                                            @php $val = $mData['items'][$dName] ?? 0; @endphp
                                            <td class="text-end font-monospace {{ $val > 0 ? 'fw-bold' : 'text-muted' }}">
                                                {{ $val > 0 ? number_format($val, 2) : '-' }}
                                            </td>
                                        @endforeach
                                        <td class="text-end font-monospace fw-bold">{{ $mData['fixed_total'] > 0 ? number_format($mData['fixed_total'], 2) : '-' }}</td>
                                        <td class="text-end font-monospace fw-bold">{{ $mData['variable_total'] > 0 ? number_format($mData['variable_total'], 2) : '-' }}</td>
                                        <td class="text-end font-monospace fw-bold fs-6 bg-light">{{ number_format($mData['month_total'], 2) }}</td>
                                        <td class="small">{{ $mData['voucher_ref'] ?: '---' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="ink-subtotal">
                                <tr class="fw-bold">
                                    <td colspan="3" class="text-center">إجمالي استقطاعات سنة ( {{ $yearKey }} ):</td>
                                    @foreach($uniqueDetailNames as $dName)
                                        @php $val = $matrixYearTotals[$yearKey]['item_totals'][$dName] ?? 0; @endphp
                                        <td class="text-end font-monospace">{{ $val > 0 ? number_format($val, 2) : '-' }}</td>
                                    @endforeach
                                    <td class="text-end font-monospace">{{ number_format($matrixYearTotals[$yearKey]['fixed_total'] ?? 0, 2) }}</td>
                                    <td class="text-end font-monospace">{{ number_format($matrixYearTotals[$yearKey]['variable_total'] ?? 0, 2) }}</td>
                                    <td class="text-end font-monospace text-primary fs-6">{{ number_format($matrixYearTotals[$yearKey]['total'] ?? 0, 2) }}</td>
                                    <td class="small">{{ ($matrixYearTotals[$yearKey]['unpaid'] ?? 0) == 0 ? 'مكتمل' : 'متأخرات' }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    @if($loop->last && $totalYearsCount > 1)
                    <!-- بطاقة الإجمالي التراكمي العام لكافة سنوات الخدمة على آخر صفحة -->
                    <div class="p-2 mb-2 bg-light border rounded d-flex justify-content-between align-items-center" style="border-color: #94a3b8 !important; font-size: 9.5pt;">
                        <div>
                            <strong>الإجمالي العام التراكمي لكافة سنوات الاشتراك ({{ $totalYearsCount }} سنة):</strong>
                        </div>
                        <div class="font-monospace fw-bold fs-6 text-dark">
                            {{ number_format($memberSummary['total_due'] ?? $totals['subscription_amount'] ?? 0, 2) }} ج.م
                        </div>
                        <div>
                            المسدد: <strong class="text-success">{{ number_format($memberSummary['total_paid'] ?? 0, 2) }} ج.م</strong> | 
                            المتبقي: <strong class="{{ ($memberSummary['total_unpaid'] ?? 0) > 0 ? 'text-danger' : 'text-dark' }}">{{ number_format($memberSummary['total_unpaid'] ?? 0, 2) }} ج.م</strong> | 
                            نسبة الانتظام: <strong>{{ $memberSummary['completion_rate'] }}%</strong>
                        </div>
                    </div>
                    @endif
                </div>

                <div>
                    <!-- 6. تذييل الصفحة وتوقيعات الاعتماد الرسمية المتكررة في كل صفحة -->
                    <div class="mt-2 pt-1 avoid-break">
                        @include('partials.print_signatures', ['department' => \App\Models\ReportSignature::DEPARTMENT_GENERAL])
                    </div>

                    <div class="sheet-footer pt-1 mt-2 d-flex justify-content-between align-items-center text-muted" style="font-size: 7.5pt;">
                        <div>صندوق التأمين الخاص للعاملين بالهيئة العامة للطرق والكباري — منظومة سند الرقمية</div>
                        <div class="fw-bold text-dark">صفحة ( {{ $currentYearIdx }} ) من ( {{ $totalYearsCount }} )</div>
                        <div>تاريخ الطباعة: {{ date('Y-m-d H:i') }} | كود: #{{ strtoupper(substr(md5(request()->fullUrl().$yearKey), 0, 8)) }}</div>
                    </div>
                </div>
            </div>
        @endforeach

    {{-- النمط 2: ملخص مالي (صورة 1 - Page 1) --}}
    @elseif(($activeLayout ?? 'matrix') === 'condensed' && $selectedModuleKey === 'subscriptions' && $targetMember)
        
        @php
            $condensedYearsCount = count($yearsList);
            $condensedYearIdx = 0;
            $allYearsFixedSum = 0;
            $allYearsVarSum = 0;
            $allYearsGrandSum = 0;
        @endphp

        @forelse($yearsList as $yearKey => $months)
            @php
                $condensedYearIdx++;
                $yearFixed = 0;
                $yearVar = 0;
                $yearTotal = 0;
            @endphp
            <div class="print-page-sheet mb-4" id="page_sheet_{{ $condensedYearIdx }}">
                <!-- شارة الورقة في المعاينة على الشاشة -->
                <div class="sheet-badge d-print-none">ورقة A4 — سنة {{ $yearKey }} (صفحة {{ $condensedYearIdx }} من {{ $condensedYearsCount }})</div>

                <div>
                    <!-- 1. ترويسة البسملة -->
                    <div class="bismillah">بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ</div>

                    <!-- 2. الترويسة المؤسسية الرسمية -->
                    <div class="official-header">
                        <div class="row align-items-center">
                            @if(fund_logo())
                            <div class="col-auto">
                                <img src="{{ fund_logo() }}" alt="شعار الصندوق" style="max-height: 48px; max-width: 120px; object-fit: contain;">
                            </div>
                            @endif
                            <div class="col">
                                <div class="fw-bold" style="font-size: 10.5pt;">جمهورية مصر العربية — الهيئة العامة للرقابة المالية</div>
                                <div class="fw-bold text-dark" style="font-size: 11.5pt;">{{ fund_name() ?: 'صندوق التأمين الخاص للعاملين بالهيئة العامة للطرق والكباري' }}</div>
                                <div class="small text-muted" style="font-size: 8.5pt;">{{ fund_decree() ?: 'مسجل بالهيئة تحت رقم (548) لسنة 1994' }} | كشف حساب مالي مختصر (صورة 1)</div>
                            </div>
                            <div class="col-4 text-start">
                                <div class="border p-2 text-center bg-light" style="border-color: #cbd5e1 !important; border-radius: 4px;">
                                    <div class="fw-bold text-primary" style="font-size: 10pt;">صفحة ( {{ $condensedYearIdx }} ) من ( {{ $condensedYearsCount }} )</div>
                                    <div class="small fw-semibold text-dark" style="font-size: 8.5pt;">السنة المالية: {{ $yearKey }}</div>
                                    <div class="small text-muted" style="font-size: 7.5pt;">تاريخ الطباعة: {{ date('Y/m/d H:i') }}</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 3. بطاقة بيانات وهوية العضو البارزة المتناسقة الموفرة للحبر -->
                    <div class="member-identity-card avoid-break">
                        <div class="row align-items-center pb-1 mb-1 border-bottom" style="border-color: #cbd5e1 !important;">
                            <div class="col-5">
                                <small class="text-muted d-block" style="font-size: 7.5pt;">اسم الموظف:</small>
                                <div class="member-name-large">{{ $targetMember->name }}</div>
                            </div>
                            <div class="col-4 text-center">
                                <small class="text-muted d-block" style="font-size: 7.5pt;">الرقم القومي (14 رقم):</small>
                                <div class="member-nid-large">{{ $targetMember->national_id }}</div>
                            </div>
                            <div class="col-3 text-start">
                                <small class="text-muted d-block" style="font-size: 7.5pt;">الإدارة / جهة العمل:</small>
                                <div class="member-dept-large">{{ $targetMember->department ?: 'العام' }}</div>
                            </div>
                        </div>

                        <div class="row g-1 pt-1 text-dark" style="font-size: 8pt;">
                            <div class="col-3">
                                <span class="text-muted">تاريخ التعيين:</span>
                                <strong>{{ $memberSummary['hiring_date'] ?? '---' }}</strong>
                            </div>
                            <div class="col-3">
                                <span class="text-muted">تاريخ الاشتراك:</span>
                                <strong>{{ $memberSummary['join_date'] ?? '---' }}</strong>
                            </div>
                            <div class="col-3">
                                <span class="text-muted">تاريخ الميلاد:</span>
                                <strong>{{ $memberSummary['birth_date'] ?? '---' }}</strong>
                            </div>
                            <div class="col-3">
                                <span class="text-muted">تاريخ المعاش:</span>
                                <strong>{{ $memberSummary['retirement_date'] ?? '---' }}</strong>
                            </div>
                        </div>
                    </div>

                    <!-- 4. شريط عنوان السنة -->
                    <div class="year-header-banner mb-2 d-flex justify-content-between align-items-center">
                        <div>
                            📄 ملخص استقطاعات العضو الشهرية — لسنة ( <strong>{{ $yearKey }}</strong> )
                        </div>
                        <div class="small">
                            عدد شهور السداد المسجلة: <strong>{{ count($months) }} شهراً</strong>
                        </div>
                    </div>

                    <!-- 5. جدول الاستقطاعات المختصر -->
                    <div class="sheet-table-wrapper">
                        <table class="table table-bordered table-sm text-center align-middle mb-2 table-ink table-fixed" style="font-size: 8pt; width: 100%;">
                            <thead class="ink-header">
                                <tr>
                                    <th style="width: 5%;">#</th>
                                    <th style="width: 25%;">التاريخ</th>
                                    <th style="width: 23%;" class="text-end">اجمالي الثابت</th>
                                    <th style="width: 23%;" class="text-end">اجمالي المتغير</th>
                                    <th style="width: 24%;" class="text-end">اجمالي الاشتراكات</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($months as $mNum => $mData)
                                    @php
                                        $yearFixed += $mData['fixed_total'];
                                        $yearVar += $mData['variable_total'];
                                        $yearTotal += $mData['month_total'];
                                    @endphp
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td class="fw-bold">{{ $arabicMonths[$mNum] ?? sprintf('%02d', $mNum) }}</td>
                                        <td class="text-end font-monospace">{{ $mData['fixed_total'] > 0 ? number_format($mData['fixed_total'], 2) : '-' }}</td>
                                        <td class="text-end font-monospace">{{ $mData['variable_total'] > 0 ? number_format($mData['variable_total'], 2) : '-' }}</td>
                                        <td class="text-end font-monospace fw-bold fs-6 bg-light">{{ number_format($mData['month_total'], 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="ink-subtotal">
                                <tr class="fw-bold fs-6">
                                    <td colspan="2" class="text-center">Grand Total (إجمالي سنة {{ $yearKey }}):</td>
                                    <td class="text-end font-monospace">{{ number_format($yearFixed, 2) }}</td>
                                    <td class="text-end font-monospace">{{ number_format($yearVar, 2) }}</td>
                                    <td class="text-end font-monospace text-primary fs-6">{{ number_format($yearTotal, 2) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    @php
                        $allYearsFixedSum += $yearFixed;
                        $allYearsVarSum += $yearVar;
                        $allYearsGrandSum += $yearTotal;
                    @endphp

                    @if($loop->last && $condensedYearsCount > 1)
                    <!-- بطاقة الإجمالي التراكمي العام لكافة سنوات الاشتراك -->
                    <div class="p-2 mb-2 bg-light border rounded d-flex justify-content-between align-items-center" style="border-color: #94a3b8 !important; font-size: 9.5pt;">
                        <div>
                            <strong>الإجمالي التراكمي العام لكافة السنوات ({{ $condensedYearsCount }} سنة):</strong>
                        </div>
                        <div class="font-monospace fw-bold fs-6 text-dark">
                            الثابت: {{ number_format($allYearsFixedSum, 2) }} | 
                            المتغير: {{ number_format($allYearsVarSum, 2) }} | 
                            الإجمالي: <span class="text-primary">{{ number_format($allYearsGrandSum, 2) }} ج.م</span>
                        </div>
                    </div>
                    @endif
                </div>

                <div>
                    <!-- 6. تذييل الصفحة وتوقيعات الاعتماد الرسمية المتكررة في كل صفحة -->
                    <div class="mt-2 pt-1 avoid-break">
                        @include('partials.print_signatures', ['department' => \App\Models\ReportSignature::DEPARTMENT_GENERAL])
                    </div>

                    <div class="sheet-footer pt-1 mt-2 d-flex justify-content-between align-items-center text-muted" style="font-size: 7.5pt;">
                        <div>صندوق التأمين الخاص للعاملين بالهيئة العامة للطرق والكباري — منظومة سند الرقمية</div>
                        <div class="fw-bold text-dark">صفحة ( {{ $condensedYearIdx }} ) من ( {{ $condensedYearsCount }} )</div>
                        <div>تاريخ الطباعة: {{ date('Y-m-d H:i') }} | كود: #{{ strtoupper(substr(md5(request()->fullUrl().$yearKey), 0, 8)) }}</div>
                    </div>
                </div>
            </div>
        @empty
            <div class="alert alert-light text-center border p-4 my-4">
                لا توجد اشتراكات مسجلة للعضو.
            </div>
        @endforelse

    {{-- النمط 3: الفحص السنوي الاكتواري --}}
    @elseif(($activeLayout ?? 'matrix') === 'annual' && $selectedModuleKey === 'subscriptions' && !empty($yearlySummaries))
        <div class="print-page-sheet mb-4" id="page_sheet_1">
            <div class="sheet-badge d-print-none">ورقة A4 — صفحة 1 من 1</div>

            <div>
                <div class="bismillah">بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ</div>
                <div class="official-header">
                    <div class="row align-items-center">
                        @if(fund_logo())
                        <div class="col-auto">
                            <img src="{{ fund_logo() }}" alt="شعار الصندوق" style="max-height: 48px; max-width: 120px; object-fit: contain;">
                        </div>
                        @endif
                        <div class="col">
                            <div class="fw-bold" style="font-size: 10.5pt;">جمهورية مصر العربية — الهيئة العامة للرقابة المالية</div>
                            <div class="fw-bold text-dark" style="font-size: 11.5pt;">{{ fund_name() ?: 'صندوق التأمين الخاص للعاملين بالهيئة العامة للطرق والكباري' }}</div>
                            <div class="small text-muted" style="font-size: 8.5pt;">{{ fund_decree() ?: 'مسجل بالهيئة تحت رقم (548) لسنة 1994' }} | جدول الفحص والمطابقة السنوي الشامل للاشتراكات (32 عاماً)</div>
                        </div>
                        <div class="col-4 text-start">
                            <div class="border p-2 text-center bg-light" style="border-color: #cbd5e1 !important; border-radius: 4px;">
                                <div class="fw-bold text-primary" style="font-size: 10pt;">صفحة ( 1 ) من ( 1 )</div>
                                <div class="small fw-semibold text-dark" style="font-size: 8.5pt;">فحص شامل: 32 عاماً</div>
                                <div class="small text-muted" style="font-size: 7.5pt;">تاريخ الطباعة: {{ date('Y/m/d H:i') }}</div>
                            </div>
                        </div>
                    </div>
                </div>

                @if($targetMember)
                <div class="member-identity-card avoid-break">
                    <div class="row align-items-center">
                        <div class="col-5"><strong>العضو:</strong> {{ $targetMember->name }}</div>
                        <div class="col-4 text-center"><strong>الرقم القومي:</strong> {{ $targetMember->national_id }}</div>
                        <div class="col-3 text-start"><strong>جهة العمل:</strong> {{ $targetMember->department ?: 'العام' }}</div>
                    </div>
                </div>
                @endif

                <div class="sheet-table-wrapper">
                    <table class="table table-bordered table-sm text-center align-middle mb-0 table-ink table-fixed" style="font-size: 8pt; width: 100%;">
                        <thead class="ink-header">
                            <tr>
                                <th style="width: 4%;">م</th>
                                <th style="width: 8%;">السنة</th>
                                <th style="width: 14%;" class="text-end">إجمالي المستحق</th>
                                <th style="width: 14%;" class="text-end">المسدد فعلياً</th>
                                <th style="width: 14%;" class="text-end">المتأخرات</th>
                                <th style="width: 13%;">شهور السداد</th>
                                <th style="width: 9%;">النسبة %</th>
                                <th style="width: 24%;">موقف السداد والتدقيق</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($yearlySummaries as $i => $ys)
                                <tr>
                                    <td>{{ $i + 1 }}</td>
                                    <td class="fw-bold font-monospace">{{ $ys['year'] }}</td>
                                    <td class="text-end font-monospace">{{ number_format($ys['total_amount'] ?? $ys['total_due'] ?? 0, 2) }}</td>
                                    <td class="text-end font-monospace">{{ number_format($ys['paid_amount'] ?? $ys['total_paid'] ?? 0, 2) }}</td>
                                    <td class="text-end font-monospace">{{ number_format($ys['unpaid_amount'] ?? $ys['total_unpaid'] ?? 0, 2) }}</td>
                                    <td>{{ $ys['paid_months'] ?? $ys['paid_months_count'] ?? 0 }} / {{ $ys['active_months'] ?? $ys['total_months_count'] ?? 0 }}</td>
                                    <td class="fw-bold">{{ $ys['completion_rate'] }}%</td>
                                    <td>
                                        @if(($ys['unpaid_amount'] ?? $ys['total_unpaid'] ?? 0) == 0 && ($ys['paid_months'] ?? $ys['paid_months_count'] ?? 0) >= 12)
                                            <span class="badge-ink text-success">سداد كامل منتظم</span>
                                        @elseif(($ys['paid_months'] ?? $ys['paid_months_count'] ?? 0) > 0)
                                            <span class="badge-ink text-warning">سداد جزئي</span>
                                        @else
                                            <span class="badge-ink text-danger">غير مسدد / انقطاع</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div>
                <div class="mt-4 pt-2 avoid-break">
                    @include('partials.print_signatures', ['department' => \App\Models\ReportSignature::DEPARTMENT_GENERAL])
                </div>

                <div class="sheet-footer pt-1 mt-2 d-flex justify-content-between align-items-center text-muted" style="font-size: 7.5pt;">
                    <div>صندوق التأمين الخاص للعاملين بالهيئة العامة للطرق والكباري — منظومة سند الرقمية</div>
                    <div class="fw-bold text-dark">صفحة ( 1 ) من ( 1 )</div>
                    <div>تاريخ الطباعة: {{ date('Y-m-d H:i') }} | كود: #{{ strtoupper(substr(md5(request()->fullUrl()), 0, 8)) }}</div>
                </div>
            </div>
        </div>

    {{-- النمط 4: السجل الزمني المبوب --}}
    @elseif(($activeLayout ?? 'matrix') === 'chronological' && $selectedModuleKey === 'subscriptions' && !empty($groupedByYear))
        <div class="print-page-sheet mb-4" id="page_sheet_1">
            <div class="sheet-badge d-print-none">ورقة A4 — صفحة 1 من 1</div>

            <div>
                <div class="bismillah">بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ</div>
                <div class="official-header">
                    <div class="row align-items-center">
                        @if(fund_logo())
                        <div class="col-auto">
                            <img src="{{ fund_logo() }}" alt="شعار الصندوق" style="max-height: 48px; max-width: 120px; object-fit: contain;">
                        </div>
                        @endif
                        <div class="col">
                            <div class="fw-bold" style="font-size: 10.5pt;">جمهورية مصر العربية — الهيئة العامة للرقابة المالية</div>
                            <div class="fw-bold text-dark" style="font-size: 11.5pt;">{{ fund_name() ?: 'صندوق التأمين الخاص للعاملين بالهيئة العامة للطرق والكباري' }}</div>
                            <div class="small text-muted" style="font-size: 8.5pt;">{{ fund_decree() ?: 'مسجل بالهيئة تحت رقم (548) لسنة 1994' }} | السجل الزمني التراكمي المبوب لسندات واستقطاعات العضو</div>
                        </div>
                        <div class="col-4 text-start">
                            <div class="border p-2 text-center bg-light" style="border-color: #cbd5e1 !important; border-radius: 4px;">
                                <div class="fw-bold text-primary" style="font-size: 10pt;">صفحة ( 1 ) من ( 1 )</div>
                                <div class="small fw-semibold text-dark" style="font-size: 8.5pt;">سجل زمني</div>
                                <div class="small text-muted" style="font-size: 7.5pt;">تاريخ الطباعة: {{ date('Y/m/d H:i') }}</div>
                            </div>
                        </div>
                    </div>
                </div>

                @if($targetMember)
                <div class="member-identity-card avoid-break">
                    <div class="row align-items-center">
                        <div class="col-5"><strong>العضو:</strong> {{ $targetMember->name }}</div>
                        <div class="col-4 text-center"><strong>الرقم القومي:</strong> {{ $targetMember->national_id }}</div>
                        <div class="col-3 text-start"><strong>جهة العمل:</strong> {{ $targetMember->department ?: 'العام' }}</div>
                    </div>
                </div>
                @endif

                <div class="sheet-table-wrapper">
                    @foreach($groupedByYear as $y => $yData)
                        <div class="mb-3 avoid-break">
                            <div class="p-1 px-2 bg-light border fw-bold mb-1 d-flex justify-content-between align-items-center" style="font-size: 10px;">
                                <span>سنة ( {{ $y }} )</span>
                                <span>إجمالي استقطاعات السنة: {{ number_format($yData['year_total'], 2) }} ج.م</span>
                            </div>

                            <table class="table table-bordered table-sm text-center align-middle mb-0 table-ink" style="font-size: 9pt;">
                                <thead class="ink-header">
                                    <tr>
                                        <th style="width: 35px;">#</th>
                                        <th style="width: 70px;">الشهر</th>
                                        <th>نوع وبند الاشتراك</th>
                                        <th style="width: 90px;" class="text-end">المبلغ</th>
                                        <th style="width: 85px;">تاريخ السداد</th>
                                        <th style="width: 75px;">رقم السند</th>
                                        <th style="width: 70px;">الحالة</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($yData['items'] as $idx => $it)
                                        <tr>
                                            <td>{{ $idx + 1 }}</td>
                                            <td class="font-monospace fw-bold">{{ $arabicMonths[$it['month']] ?? sprintf('%02d', $it['month']) }}</td>
                                            <td class="text-start">{{ $it['detail_name'] }}</td>
                                            <td class="text-end font-monospace fw-bold">{{ number_format($it['amount'], 2) }}</td>
                                            <td>{{ $it['paid_at'] ?: '---' }}</td>
                                            <td>{{ $it['voucher_number'] ?? $it['voucher_ref'] ?? '---' }}</td>
                                            <td><span class="badge-ink">{{ $it['is_paid'] ? 'مسدد' : 'غير مسدد' }}</span></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endforeach
                </div>
            </div>

            <div>
                <div class="mt-4 pt-2 avoid-break">
                    @include('partials.print_signatures', ['department' => \App\Models\ReportSignature::DEPARTMENT_GENERAL])
                </div>

                <div class="sheet-footer pt-1 mt-2 d-flex justify-content-between align-items-center text-muted" style="font-size: 7.5pt;">
                    <div>صندوق التأمين الخاص للعاملين بالهيئة العامة للطرق والكباري — منظومة سند الرقمية</div>
                    <div class="fw-bold text-dark">صفحة ( 1 ) من ( 1 )</div>
                    <div>تاريخ الطباعة: {{ date('Y-m-d H:i') }} | كود: #{{ strtoupper(substr(md5(request()->fullUrl()), 0, 8)) }}</div>
                </div>
            </div>
        </div>

    {{-- النمط العام المورق: سجلات الجداول لكافة الموديولات (أعضاء، قروض، سندات، مطالبات، حركات، أجور) --}}
    @else
        @php
            $rowChunks = !empty($rows) ? array_chunk($rows, $effectivePerPage) : [[]];
            $totalRowPages = count($rowChunks);
        @endphp

        <!-- شريط إحصائي والانتقال السريع للصفحات -->
        <div class="d-print-none mb-3 d-flex justify-content-between align-items-center flex-wrap gap-2 p-2 bg-light border rounded">
            <div>
                <span class="badge bg-primary fs-6">
                    <i class="fas fa-layer-group me-1"></i> إجمالي السجلات: {{ count($rows) }} سجل
                </span>
                <span class="badge bg-dark fs-6 ms-1">
                    <i class="fas fa-file-alt me-1"></i> مقسمة على: {{ $totalRowPages }} صفحة A4 رسمية
                </span>
                <span class="text-muted small ms-2">
                    (كثافة الورقة: {{ $effectivePerPage }} سطراً | اتجاه: {{ $isLandscape ? 'A4 بالعرض' : 'A4 بالطول' }})
                </span>
            </div>

            @if($totalRowPages > 1)
            <div class="d-flex align-items-center gap-1 flex-wrap">
                <span class="small fw-bold text-muted">انتقال سريع:</span>
                @for($p = 1; $p <= $totalRowPages; $p++)
                    <a href="#page_sheet_{{ $p }}" class="btn btn-outline-secondary btn-sm py-0 px-2 font-monospace">
                        {{ $p }}
                    </a>
                @endfor
            </div>
            @endif
        </div>

        @foreach($rowChunks as $chunkIdx => $chunkRows)
            @php
                $currentPage = $chunkIdx + 1;
                $startRow = ($chunkIdx * $effectivePerPage) + 1;
                $endRow = min(count($rows), ($chunkIdx + 1) * $effectivePerPage);
                $isLastPage = ($currentPage === $totalRowPages);
            @endphp
            <div class="print-page-sheet mb-4" id="page_sheet_{{ $currentPage }}">
                <!-- شارة الورقة في المعاينة على الشاشة -->
                <div class="sheet-badge d-print-none">ورقة A4 — صفحة {{ $currentPage }} من {{ $totalRowPages }}</div>

                <div>
                    <!-- البسملة -->
                    <div class="bismillah">بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ</div>

                    <!-- الترويسة الرسمية الموحدة المكررة بكل صفحة -->
                    <div class="official-header">
                        <div class="row align-items-center">
                            @if(fund_logo())
                            <div class="col-auto">
                                <img src="{{ fund_logo() }}" alt="شعار الصندوق" style="max-height: 48px; max-width: 120px; object-fit: contain;">
                            </div>
                            @endif
                            <div class="col">
                                <div class="fw-bold" style="font-size: 10.5pt;">جمهورية مصر العربية — الهيئة العامة للرقابة المالية</div>
                                <div class="fw-bold text-dark" style="font-size: 11.5pt;">{{ fund_name() ?: 'صندوق التأمين الخاص للعاملين بالهيئة العامة للطرق والكباري' }}</div>
                                <div class="small text-muted" style="font-size: 8.5pt;">{{ fund_decree() ?: 'مسجل بالهيئة برقم (548) لسنة 1994' }} | <strong>{{ $moduleInfo['name'] }}</strong></div>
                                
                                @if($departmentFilter || $statusFilter || $search || $dateFrom || $dateTo)
                                <div class="mt-1 small text-dark d-flex flex-wrap gap-2" style="font-size: 8pt;">
                                    <span class="badge bg-light text-dark border">المعايير المطبقة:</span>
                                    @if($departmentFilter) <span>الجهة: <strong>{{ $departmentFilter }}</strong></span> @endif
                                    @if($statusFilter) <span>الحالة: <strong>{{ $statusFilter }}</strong></span> @endif
                                    @if($search) <span>البحث: <strong>{{ $search }}</strong></span> @endif
                                    @if($dateFrom) <span>من: <strong>{{ $dateFrom }}</strong></span> @endif
                                    @if($dateTo) <span>إلى: <strong>{{ $dateTo }}</strong></span> @endif
                                </div>
                                @endif
                            </div>
                            <div class="col-4 text-start">
                                <div class="border p-2 text-center bg-light" style="border-color: #cbd5e1 !important; border-radius: 4px;">
                                    <div class="small fw-bold text-secondary mb-1">تقرير إحصائي مخصص</div>
                                    <div class="fw-bold text-primary" style="font-size: 10pt;">صفحة ( {{ $currentPage }} ) من ( {{ $totalRowPages }} )</div>
                                    <div class="small fw-semibold text-dark" style="font-size: 8.5pt;">السجلات: ( {{ count($rows) > 0 ? $startRow : 0 }} - {{ $endRow }} ) من {{ count($rows) }}</div>
                                    <div class="small text-muted" style="font-size: 7.5pt;">تاريخ الطباعة: {{ date('Y/m/d H:i') }}</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- جدول بيانات الصفحة الحالية فقط (Chunk) -->
                    <div class="sheet-table-wrapper">
                        <table class="table table-bordered table-sm text-center align-middle table-ink mb-1" style="font-size: {{ $isLandscape ? '9pt' : '8.5pt' }};">
                            <thead class="ink-header">
                                <tr>
                                    <th style="width: 38px;">#</th>
                                    @foreach($selectedColumns as $colKey => $colDef)
                                        <th class="{{ ($colDef['numeric'] ?? false) ? 'text-end' : '' }}">{{ $colDef['label'] }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($chunkRows as $rIdx => $row)
                                    @php $actualRowNumber = $startRow + $rIdx; @endphp
                                    <tr>
                                        <td class="font-monospace">{{ $actualRowNumber }}</td>
                                        @foreach($selectedColumns as $colKey => $colDef)
                                            @php
                                                $val = $row[$colKey] ?? '';
                                                $isNum = $colDef['numeric'] ?? false;
                                                $isProminent = in_array($colKey, ['name', 'member_name', 'national_id', 'department']);
                                            @endphp
                                            <td class="{{ $isNum ? 'text-end font-monospace fw-bold' : '' }} {{ $isProminent ? 'fw-bold' : '' }}">
                                                {{ $isNum && is_numeric($val) ? number_format((float)$val, 2) : $val }}
                                            </td>
                                        @endforeach
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ count($selectedColumns) + 1 }}" class="py-4 text-muted">لا توجد بيانات مسجلة.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                            @if($isLastPage && !empty($totals) && count($rows) > 0)
                            <tfoot class="ink-subtotal">
                                <tr>
                                    <th class="text-center">Grand Total (الإجمالي العام)</th>
                                    @foreach($selectedColumns as $colKey => $colDef)
                                        @if($colDef['numeric'] ?? false)
                                            <th class="text-end font-monospace">{{ number_format($totals[$colKey] ?? 0, 2) }}</th>
                                        @else
                                            <th></th>
                                        @endif
                                    @endforeach
                                </tr>
                            </tfoot>
                            @endif
                        </table>

                        @if(!$isLastPage)
                        <div class="text-center py-1 small text-muted fst-italic avoid-break" style="font-size: 8pt;">
                            (تابع بقية سجلات التقرير في الصفحة التالية رقم {{ $currentPage + 1 }} ...)
                        </div>
                        @endif
                    </div>
                </div>

                <div>
                    <!-- توقيعات الاعتماد الرباعية الرسمية في نهاية الصفحة الأخيرة فقط -->
                    @if($isLastPage)
                    <div class="mt-2 pt-1 avoid-break">
                        @include('partials.print_signatures', ['department' => \App\Models\ReportSignature::DEPARTMENT_GENERAL])
                    </div>
                    @endif

                    <!-- تذييل الصفحة الموحد أسفل كل ورقة A4 -->
                    <div class="sheet-footer pt-1 mt-2 d-flex justify-content-between align-items-center text-muted" style="font-size: 7.5pt;">
                        <div>صندوق التأمين الخاص للعاملين بالهيئة العامة للطرق والكباري — منظومة سند الرقمية</div>
                        <div class="fw-bold text-dark">صفحة ( {{ $currentPage }} ) من ( {{ $totalRowPages }} )</div>
                        <div>تاريخ الطباعة: {{ date('Y-m-d H:i') }} | كود التقرير: #{{ strtoupper(substr(md5(request()->fullUrl()), 0, 8)) }}</div>
                    </div>
                </div>
            </div>
        @endforeach
    @endif

@endif

@endsection
