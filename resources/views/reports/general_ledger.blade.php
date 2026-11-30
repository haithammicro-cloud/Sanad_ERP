@extends('layouts.app')

@section('content')
<div class="container-fluid px-3 mt-3" dir="rtl">
    <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2">
        <div>
            <h4 class="fw-bold text-dark mb-1"><i class="fas fa-book-open text-primary me-2"></i>دفتر الأستاذ العام</h4>
            <small class="text-muted">كشف حركة تفصيلي لحسابات الأستاذ مع متابعة الأرصدة اللحظية</small>
        </div>
        <div class="d-flex gap-2">
            @if($selectedAccount)
                <!-- زر تصدير كشف الحساب المحدد إلى إكسيل -->
                <a href="{{ route('reports.general_ledger.export', ['account_id' => $selectedAccount->id, 'start_date' => $startDate, 'end_date' => $endDate]) }}" class="btn btn-sm btn-success fw-bold px-3">
                    <i class="fas fa-file-excel me-1"></i> تصدير إكسيل
                </a>
            @endif
            <a href="{{ route('reports.trial_balance') }}" class="btn btn-sm btn-secondary fw-bold px-3">
                ← ميزان المراجعة
            </a>
            <button onclick="window.print()" class="btn btn-sm btn-primary fw-bold px-3">
                <i class="fas fa-print me-1"></i> طباعة كشف الحساب
            </button>
        </div>
    </div>

    <!-- فلتر اختيار الحساب والفترة -->
    <div class="card shadow-sm mb-3 border-0 bg-light no-print">
        <div class="card-body p-2">
            <form action="{{ route('reports.general_ledger') }}" method="GET" class="row g-2 align-items-end">
                <div class="col-md-5">
                    <label class="form-label fw-bold small text-dark mb-1">اختر الحساب الدفتري</label>
                    <select name="account_id" class="form-select form-select-sm select2 fw-bold" style="width: 100%;" required>
                        @foreach($accounts as $acc)
                            <option value="{{ $acc->id }}" {{ $selectedAccount && $selectedAccount->id == $acc->id ? 'selected' : '' }}>
                                {{ $acc->code }} - {{ $acc->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-bold small text-dark mb-1">من تاريخ</label>
                    <input type="date" name="start_date" class="form-control form-control-sm" value="{{ $startDate }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-bold small text-dark mb-1">إلى تاريخ</label>
                    <input type="date" name="end_date" class="form-control form-control-sm" value="{{ $endDate }}">
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-sm btn-dark w-100 fw-bold"><i class="fas fa-search me-1"></i> استعراض الحركات</button>
                </div>
            </form>
        </div>
    </div>

    @if($selectedAccount)
    <!-- كارت ملخص الحساب -->
    <div class="card shadow-sm border-0 mb-3 bg-white">
        <div class="card-header bg-dark text-white fw-bold py-2 px-3 small d-flex justify-content-between align-items-center">
            <span><i class="fas fa-info-circle me-1"></i> كشف حساب: {{ $selectedAccount->name }} (كود: {{ $selectedAccount->code }})</span>
            <span>الفترة من: {{ $startDate }} إلى: {{ $endDate }}</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-striped table-hover table-sm mb-0 text-center align-middle" style="font-size: 0.88rem;">
                    <thead class="table-light align-middle text-nowrap">
                        <tr>
                            <th style="width: 8%;">رقم القيد</th>
                            <th style="width: 10%;">التاريخ</th>
                            <th style="width: 40%; text-align: right; padding-right: 12px;">بيان الحركة المحاسبية</th>
                            <th style="width: 12%;">مدين (+)</th>
                            <th style="width: 12%;">دائن (-)</th>
                            <th style="width: 12%;">الرصيد التراكمي</th>
                            <th style="width: 6%;" class="no-print">سند</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- سطر الرصيد الافتتاحي المنقول -->
                        <tr class="table-warning fw-bold">
                            <td>---</td>
                            <td>{{ $startDate }}</td>
                            <td class="text-end pe-2">رصيد افتتاحي منقول من فترات سابقة</td>
                            <td>{{ $openingBalance > 0 ? number_format($openingBalance, 2) : '-' }}</td>
                            <td>{{ $openingBalance < 0 ? number_format(abs($openingBalance), 2) : '-' }}</td>
                            <td class="font-monospace fs-6">{{ number_format($openingBalance, 2) }}</td>
                            <td class="no-print">---</td>
                        </tr>

                        @php 
                            $runningBalance = $openingBalance;
                            $sumDebit = 0;
                            $sumCredit = 0;
                        @endphp

                        @forelse($entries as $line)
                            @php 
                                $runningBalance += ($line->debit - $line->credit);
                                $sumDebit += $line->debit;
                                $sumCredit += $line->credit;
                            @endphp
                            <tr>
                                <td class="fw-bold font-monospace text-primary">#{{ $line->journal_entry_id }}</td>
                                <td>{{ $line->journalEntry->date }}</td>
                                <td class="text-end pe-2">{{ $line->description ?? ($line->memo ?? $line->journalEntry->description) }}</td>
                                <td class="text-success fw-bold">{{ $line->debit > 0 ? number_format($line->debit, 2) : '-' }}</td>
                                <td class="text-danger fw-bold">{{ $line->credit > 0 ? number_format($line->credit, 2) : '-' }}</td>
                                <td class="font-monospace fw-bold {{ $runningBalance >= 0 ? 'text-primary' : 'text-danger' }}">
                                    {{ number_format($runningBalance, 2) }}
                                </td>
                                <td class="p-1 no-print">
                                    <a href="{{ route('accounting.voucher.print', $line->journal_entry_id) }}" class="btn btn-sm btn-outline-info fw-bold py-0 px-1" title="عرض السند">
                                        <i class="fas fa-print"></i>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-3 text-muted">لا توجد حركات مسجلة لهذا الحساب خلال هذه الفترة.</td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot class="table-light fw-bold" style="border-top: 2px solid #000;">
                        <tr>
                            <td colspan="3" class="text-end pe-3">إجمالي حركات الفترة / الرصيد الختامي:</td>
                            <td class="text-success">{{ number_format($sumDebit, 2) }}</td>
                            <td class="text-danger">{{ number_format($sumCredit, 2) }}</td>
                            <td class="font-monospace fs-6 text-dark">{{ number_format($runningBalance, 2) }}</td>
                            <td class="no-print"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
    @endif

    <!-- التوقيعات الرسمية المعتمدة لدفتر الأستاذ العام -->
    @include('partials.print_signatures', ['department' => 'financial_reports'])
</div>
@endsection