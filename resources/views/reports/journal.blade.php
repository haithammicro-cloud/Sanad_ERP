@extends('layouts.app')

@section('content')
<style>
    /* تنسيقات خاصة بإخفاء عناصر الواجهة عند الطباعة / تصدير PDF */
    @media print {
        body { background-color: #fff; }
        .no-print, .navbar, .btn, .card-header { display: none !important; }
        .card { border: none !important; box-shadow: none !important; }
        .table { border: 2px solid #000 !important; }
        .table th, .table td { border: 1px solid #000 !important; padding: 5px !important; }
        .print-header { display: block !important; text-align: center; margin-bottom: 20px; }
    }
    .print-header { display: none; }
</style>

<div class="d-flex justify-content-between align-items-center mb-4 pb-2 border-bottom no-print">
    <h3 class="fw-bold text-dark">📑 تقرير الحركات والقيود اليومية</h3>
    <div>
        <button onclick="window.print()" class="btn btn-dark fw-bold px-4">🖨️ طباعة / تصدير PDF</button>
        <a href="{{ route('reports.index') }}" class="btn btn-outline-secondary">عودة للمركز</a>
    </div>
</div>

<!-- لوحة الفرز والترتيب (تختفي عند الطباعة) -->
<div class="card shadow-sm mb-4 border-0 no-print">
    <div class="card-body bg-light rounded">
        <form action="{{ route('reports.journal') }}" method="GET" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label fw-bold">من تاريخ</label>
                <input type="date" name="date_from" class="form-control" value="{{ request('date_from') }}">
            </div>
            <div class="col-md-3">
                <label class="form-label fw-bold">إلى تاريخ</label>
                <input type="date" name="date_to" class="form-control" value="{{ request('date_to') }}">
            </div>
            <div class="col-md-2">
                <label class="form-label fw-bold">نوع الحركة (المصدر)</label>
                <select name="reference_type" class="form-select">
                    <option value="">-- جميع الحركات --</option>
                    <option value="App\Models\Loan" {{ request('reference_type') == 'App\Models\Loan' ? 'selected' : '' }}>صرف قروض</option>
                    <option value="App\Models\BenefitClaim" {{ request('reference_type') == 'App\Models\BenefitClaim' ? 'selected' : '' }}>صرف مزايا تأمينية</option>
                    <option value="App\Models\MemberSubscriptionEnrollment" {{ request('reference_type') == 'App\Models\MemberSubscriptionEnrollment' ? 'selected' : '' }}>تحصيل اشتراكات</option>
                    <option value="App\Models\JournalEntry" {{ request('reference_type') == 'App\Models\JournalEntry' ? 'selected' : '' }}>تسويات عكسية</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label fw-bold">حالة القيد</label>
                <select name="status" class="form-select">
                    <option value="">-- جميع الحالات --</option>
                    <option value="posted" {{ request('status') === 'posted' ? 'selected' : '' }}>معتمد فقط</option>
                    <option value="reversed" {{ request('status') === 'reversed' ? 'selected' : '' }}>معكوس فقط</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label fw-bold">ترتيب حسب</label>
                <select name="sort_order" class="form-select">
                    <option value="desc" {{ request('sort_order', 'desc') == 'desc' ? 'selected' : '' }}>الأحدث أولاً</option>
                    <option value="asc" {{ request('sort_order') == 'asc' ? 'selected' : '' }}>الأقدم أولاً</option>
                </select>
            </div>
            <div class="col-md-4">
                <div class="form-check form-switch mb-1">
                    <input class="form-check-input" type="checkbox" role="switch" id="hide_reversals" name="hide_reversals" value="1" {{ request('hide_reversals') ? 'checked' : '' }}>
                    <label class="form-check-label fw-bold text-success small" for="hide_reversals">
                        🛡️ إخفاء أزواج العكس (عرض العمليات الفعلية فقط)
                    </label>
                </div>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100 fw-bold">
                    <i class="fas fa-filter me-1"></i> تصفية
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ورقة التقرير المطبوعة -->
<div class="card shadow-sm border-0">
    <div class="card-body p-4">
        
        <!-- ترويسة تظهر فقط في الطباعة -->
        <x-print-header docTitle="تقرير القيود والحركات المحاسبية (اليومية العامة)" :date="date('Y/m/d')" class="d-none d-print-block">
            <p class="text-muted small mb-0">عن الفترة من: {{ request('date_from', 'بداية المدة') }} إلى: {{ request('date_to', 'نهاية المدة') }}</p>
        </x-print-header>

        <table class="table table-bordered table-striped text-center align-middle">
            <thead class="table-dark">
                <tr>
                    <th>رقم القيد</th>
                    <th>التاريخ</th>
                    <th>نوع الحركة</th>
                    <th>البيان والملاحظات</th>
                    <th>تفاصيل الحسابات (مدين/دائن)</th>
                </tr>
            </thead>
            <tbody>
                @forelse($entries as $entry)
                @php
                    $isReversed = $entry->status === 'reversed' || $entry->reversed_by_id !== null;
                    $isReversal = !is_null($entry->reversal_of_id) || $entry->reference_type === 'App\Models\JournalEntry';
                @endphp
                <tr class="{{ $isReversed ? 'table-warning text-muted' : ($isReversal ? 'table-info' : '') }}">
                    <td class="fw-bold">
                        #{{ $entry->id }}
                        @if($isReversed)
                            <div><span class="badge bg-danger">معكوس (ملغى)</span></div>
                        @elseif($isReversal)
                            <div><span class="badge bg-info text-dark">قيد عكسي</span></div>
                        @else
                            <div><span class="badge bg-success">معتمد</span></div>
                        @endif
                    </td>
                    <td>{{ $entry->date }}</td>
                    <td>
                        @if($entry->reference_type == 'App\Models\Loan') قرض عضو
                        @elseif($entry->reference_type == 'App\Models\BenefitClaim') ميزة تأمينية
                        @elseif($entry->reference_type == 'App\Models\MemberSubscriptionEnrollment') تحصيل اشتراك
                        @elseif($entry->reference_type == 'App\Models\JournalEntry') تسوية عكسية
                        @else قيد عام @endif
                    </td>
                    <td class="text-start">
                        <div>{{ $entry->description }}</div>
                        @if($isReversed && $entry->reversedBy)
                            <div class="small text-danger mt-1">
                                <i class="fas fa-undo-alt me-1"></i>تم إلغاؤه بالقيد العكسي رقم <strong>#{{ $entry->reversedBy->id }}</strong>
                            </div>
                        @endif
                        @if($entry->reversal_of_id)
                            <div class="small text-primary mt-1">
                                <i class="fas fa-exchange-alt me-1"></i>قيد عكسي تسوية للأصل رقم <strong>#{{ $entry->reversal_of_id }}</strong>
                            </div>
                        @endif
                    </td>
                    <td class="text-start p-0">
                        <table class="table table-sm mb-0">
                            @foreach($entry->lines as $line)
                                <tr>
                                    <td style="width: 50%;">[{{ $line->account->code ?? '' }}] {{ $line->account->name ?? '' }}</td>
                                    <td class="text-success text-end" style="width: 25%;">{{ $line->debit > 0 ? number_format($line->debit, 2) : '' }}</td>
                                    <td class="text-danger text-end" style="width: 25%;">{{ $line->credit > 0 ? number_format($line->credit, 2) : '' }}</td>
                                </tr>
                            @endforeach
                        </table>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="text-muted py-4">لا توجد بيانات مطابقة لمعايير الفرز.</td>
                </tr>
                @endforelse
            </tbody>
        </table>

        @if(method_exists($entries, 'hasPages') && $entries->hasPages())
            <div class="d-flex justify-content-between align-items-center mt-3 px-2 no-print flex-wrap gap-2">
                <div class="text-muted small">
                    عرض <span class="fw-bold">{{ $entries->firstItem() }}</span> إلى <span class="fw-bold">{{ $entries->lastItem() }}</span> من أصل <span class="fw-bold">{{ number_format($entries->total()) }}</span> قيد
                </div>
                <div>
                    {{ $entries->links('pagination::bootstrap-5') }}
                </div>
            </div>
        @endif

        <!-- التوقيعات في أسفل التقرير -->
        <div class="mt-4">
            @include('partials.print_signatures', ['department' => \App\Models\ReportSignature::DEPARTMENT_FINANCIAL_REPORTS])
        </div>

    </div>
</div>
@endsection