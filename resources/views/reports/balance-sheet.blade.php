@extends('layouts.app')

@section('content')
<style>
    @media print {
        body { background-color: #fff !important; color: #000 !important; font-size: 13px; }
        .no-print, .navbar, .btn, form { display: none !important; }
        .card { border: none !important; box-shadow: none !important; }
        .table { width: 100% !important; border: 1px solid #000 !important; }
        .table th, .table td { border: 1px solid #000 !important; padding: 5px !important; }
        .print-header { display: block !important; text-align: center; margin-bottom: 20px; }
    }
    .print-header { display: none; }
</style>

<div class="container-fluid px-3 mt-3" dir="rtl">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 pb-2 border-bottom no-print gap-2">
        <div>
            <h4 class="fw-bold mb-1"><i class="fas fa-landmark text-primary me-2"></i>الميزانية العمومية (قائمة المركز المالي)</h4>
            <small class="text-muted">عرض الأصول والالتزامات وحقوق الصندوق وفائض النشاط المتراكم حتى تاريخ {{ $asOfDate }}</small>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('reports.trial_balance', ['end_date' => $asOfDate]) }}" class="btn btn-sm btn-outline-secondary fw-bold">
                <i class="fas fa-balance-scale me-1"></i> ميزان المراجعة
            </a>
            <a href="{{ route('reports.income_statement', ['end_date' => $asOfDate]) }}" class="btn btn-sm btn-outline-secondary fw-bold">
                <i class="fas fa-chart-pie me-1"></i> الإيرادات والمصروفات
            </a>
            <a href="{{ route('financial-periods.index') }}" class="btn btn-sm btn-outline-info fw-bold">
                <i class="fas fa-calendar-alt me-1"></i> دورة الإقفال السنوي
            </a>
            <button onclick="window.print()" class="btn btn-sm btn-primary fw-bold px-3">
                <i class="fas fa-print me-1"></i> طباعة / PDF
            </button>
            <a href="{{ route('reports.index') }}" class="btn btn-sm btn-secondary fw-bold">مركز التقارير</a>
        </div>
    </div>

    <!-- شريط التاريخ -->
    <div class="card border-0 shadow-sm mb-3 no-print">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('reports.balance_sheet') }}" class="row g-2 align-items-end">
                <div class="col-md-5">
                    <label class="form-label fw-bold small mb-1">المركز المالي كما في تاريخ:</label>
                    <input type="date" name="as_of" value="{{ $asOfDate }}" class="form-control form-control-sm" required>
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-sm btn-primary w-100 fw-bold"><i class="fas fa-filter me-1"></i> عرض الميزانية</button>
                </div>
            </form>
        </div>
    </div>

    <x-print-header docTitle="قائمة المركز المالي (الميزانية العمومية)" :date="$asOfDate" class="d-none d-print-block">
        <p class="text-muted small mb-0">كما في تاريخ: {{ $asOfDate }}</p>
    </x-print-header>

    <div class="row g-3">
        <!-- الأصول (Assets) -->
        <div class="col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-primary text-white fw-bold py-2 px-3">
                    <i class="fas fa-building me-1"></i> أولاً: الأصول والممتلكات (Assets)
                </div>
                <div class="card-body p-0">
                    <table class="table table-bordered table-striped table-sm mb-0 text-center align-middle">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 20%;">الكود</th>
                                <th style="width: 55%;" class="text-start">اسم الحساب</th>
                                <th style="width: 25%;">الرصيد (ج.م)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($assetDetails as $ast)
                            <tr>
                                <td class="font-monospace fw-bold">{{ $ast['code'] }}</td>
                                <td class="text-start fw-bold">
                                    @if(!empty($ast['id']))
                                        <a href="{{ route('reports.general_ledger', ['account_id' => $ast['id'], 'end_date' => $asOfDate]) }}" class="text-decoration-none">
                                            {{ $ast['name'] }}
                                        </a>
                                    @else
                                        {{ $ast['name'] }}
                                    @endif
                                </td>
                                <td class="text-primary fw-bold font-monospace">{{ number_format($ast['balance'], 2) }}</td>
                            </tr>
                            @empty
                            <tr><td colspan="3" class="text-muted py-3">لا توجد أصول مسجلة.</td></tr>
                            @endforelse
                        </tbody>
                        <tfoot class="table-primary fw-bold">
                            <tr>
                                <td colspan="2" class="text-end">إجمالي الأصول:</td>
                                <td class="font-monospace fs-6">{{ number_format($totalAssets, 2) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        <!-- الخصوم وحقوق الملكية -->
        <div class="col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-danger text-white fw-bold py-2 px-3">
                    <i class="fas fa-scale-balanced me-1"></i> ثانياً: الالتزامات وحقوق الصندوق (Liabilities & Equity)
                </div>
                <div class="card-body p-0">
                    <table class="table table-bordered table-striped table-sm mb-0 text-center align-middle">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 20%;">الكود</th>
                                <th style="width: 55%;" class="text-start">البند / الحساب</th>
                                <th style="width: 25%;">الرصيد (ج.م)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($liabilityDetails as $lib)
                            <tr>
                                <td class="font-monospace fw-bold">{{ $lib['code'] }}</td>
                                <td class="text-start fw-bold">
                                    @if(!empty($lib['id']))
                                        <a href="{{ route('reports.general_ledger', ['account_id' => $lib['id'], 'end_date' => $asOfDate]) }}" class="text-decoration-none">
                                            {{ $lib['name'] }}
                                        </a>
                                    @else
                                        {{ $lib['name'] }}
                                    @endif
                                    <span class="badge bg-secondary ms-1">التزامات</span>
                                </td>
                                <td class="text-danger fw-bold font-monospace">{{ number_format($lib['balance'], 2) }}</td>
                            </tr>
                            @endforeach
                            @foreach($equityDetails as $eq)
                            <tr>
                                <td class="font-monospace fw-bold">{{ $eq['code'] }}</td>
                                <td class="text-start fw-bold">
                                    @if(!empty($eq['id']))
                                        <a href="{{ route('reports.general_ledger', ['account_id' => $eq['id'], 'end_date' => $asOfDate]) }}" class="text-decoration-none">
                                            {{ $eq['name'] }}
                                        </a>
                                    @else
                                        {{ $eq['name'] }}
                                    @endif
                                    <span class="badge bg-info text-dark ms-1">احتياطيات/حقوق</span>
                                </td>
                                <td class="text-danger fw-bold font-monospace">{{ number_format($eq['balance'], 2) }}</td>
                            </tr>
                            @endforeach
                            <tr>
                                <td class="font-monospace">--</td>
                                <td class="text-start fw-bold">صافي فائض / (عجز) النشاط المتراكم</td>
                                <td class="text-{{ $retainedEarnings >= 0 ? 'success' : 'danger' }} fw-bold font-monospace">{{ number_format($retainedEarnings, 2) }}</td>
                            </tr>
                        </tbody>
                        <tfoot class="table-danger fw-bold">
                            <tr>
                                <td colspan="2" class="text-end">إجمالي الالتزامات وحقوق الصندوق:</td>
                                <td class="font-monospace fs-6">{{ number_format($totalLiabilitiesAndEquity, 2) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- حالة التوازن -->
    @if(round($totalAssets, 2) === round($totalLiabilitiesAndEquity, 2))
        <div class="alert alert-success text-center fw-bold fs-6 shadow-sm mt-3 mb-0">
            <i class="fas fa-check-circle me-1"></i> الميزانية العمومية متزنة تماماً (الأصول = الالتزامات وحقوق الملكية = {{ number_format($totalAssets, 2) }} ج.م).
        </div>
    @else
        <div class="alert alert-danger text-center fw-bold fs-6 shadow-sm mt-3 mb-0">
            <i class="fas fa-exclamation-triangle me-1"></i> تنبيه: الميزانية غير متزنة، الفرق هو ({{ number_format(abs($totalAssets - $totalLiabilitiesAndEquity), 2) }} ج.م).
        </div>
    @endif

    <!-- التوقيعات الرسمية المعتمدة للقوائم المالية والميزانية العمومية -->
    @include('partials.print_signatures', ['department' => 'financial_reports'])
</div>
@endsection