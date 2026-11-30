@extends('layouts.app')

@section('content')
<div class="container-fluid px-4 mt-4" dir="rtl">
    <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
        <div>
            <h3 class="fw-bold text-dark"><i class="fas fa-money-check text-primary"></i> السجل التفصيلي للشيكات</h3>
            <p class="text-muted">متابعة دقيقة لكل شيك (المستفيد، المبلغ، وتواريخ الإصدار والصرف)</p>
        </div>
        <button onclick="window.print()" class="btn btn-primary fw-bold d-print-none"><i class="fas fa-print"></i> طباعة التقرير</button>
    </div>

    <!-- الفلاتر -->
    <div class="card shadow-sm mb-4 border-0 d-print-none">
        <div class="card-body bg-light rounded">
            <form action="{{ route('reports.checks') }}" method="GET" class="row g-2 align-items-end">
                <div class="col-md-2">
                    <label class="form-label fw-bold small">رقم الشيك</label>
                    <input type="text" name="check_number" class="form-control form-control-sm" value="{{ request('check_number') }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-bold small">البنك</label>
                    <select name="bank_id" class="form-select form-select-sm select2">
                        <option value="">-- جميع البنوك --</option>
                        @foreach($banks as $bank)
                            <option value="{{ $bank->id }}" {{ request('bank_id') == $bank->id ? 'selected' : '' }}>{{ $bank->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-bold small">الدفتر التابع له</label>
                    <select name="checkbook_id" class="form-select form-select-sm select2">
                        <option value="">-- جميع الدفاتر --</option>
                        @foreach($checkbooks as $book)
                            <option value="{{ $book->id }}" {{ request('checkbook_id') == $book->id ? 'selected' : '' }}>دفتر ({{ $book->book_number ?: $book->id }}) - {{ $book->bank->name ?? '' }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-bold small">الحالة</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">-- الكل --</option>
                        <option value="available" {{ request('status') == 'available' ? 'selected' : '' }}>متاح بالخزنة</option>
                        <option value="issued" {{ request('status') == 'issued' ? 'selected' : '' }}>محرر ومصدر</option>
                        <option value="handed_over" {{ request('status') == 'handed_over' ? 'selected' : '' }}>مسلّم للمستفيد</option>
                        <option value="cashed" {{ request('status') == 'cashed' ? 'selected' : '' }}>مصروف من البنك</option>
                        <option value="used" {{ request('status') == 'used' ? 'selected' : '' }}>كل المستخدم/المصدر</option>
                        <option value="cancelled" {{ request('status') == 'cancelled' ? 'selected' : '' }}>ملغي / تالف</option>
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-dark w-50 fw-bold">فرز</button>
                    <a href="{{ route('reports.checks') }}" class="btn btn-sm btn-outline-danger w-50 fw-bold">إلغاء</a>
                </div>
            </form>
        </div>
    </div>

    <!-- دوال مساعدة لترتيب العناوين بشكل مرئي واضح -->
    @php
        $currentSort = request('sort_by', 'checks.check_number');
        $currentDir = request('sort_dir', 'asc');

        if (! function_exists('sortLink')) {
            function sortLink($column, $currentSort, $currentDir) {
                $dir = ($currentSort == $column && $currentDir == 'asc') ? 'desc' : 'asc';
                return request()->fullUrlWithQuery(['sort_by' => $column, 'sort_dir' => $dir]);
            }
        }

        if (! function_exists('sortIcon')) {
            function sortIcon($column, $currentSort, $currentDir) {
                if ($currentSort == $column) {
                    return $currentDir == 'asc' ? 'fa-sort-up text-warning fw-bold fs-5' : 'fa-sort-down text-warning fw-bold fs-5';
                }
                return 'fa-sort text-secondary opacity-50';
            }
        }
    @endphp

    <!-- الجدول -->
    <div class="card shadow-sm border-0">
        <div class="card-body p-0 table-responsive">
            <table class="table table-bordered table-striped table-hover mb-0 text-center align-middle text-nowrap report-sortable-table">
                <thead class="table-light">
                    <tr>
                        <th class="p-0">
                            <a href="{{ sortLink('checks.check_number', $currentSort, $currentDir) }}" class="sortable-header">
                                رقم الشيك <i class="fas {{ sortIcon('checks.check_number', $currentSort, $currentDir) }}"></i>
                            </a>
                        </th>
                        <th class="p-0">
                            <a href="{{ sortLink('checks.checkbook_id', $currentSort, $currentDir) }}" class="sortable-header">
                                البنك / الدفتر <i class="fas {{ sortIcon('checks.checkbook_id', $currentSort, $currentDir) }}"></i>
                            </a>
                        </th>
                        <th class="p-0">
                            <a href="{{ sortLink('checks.status', $currentSort, $currentDir) }}" class="sortable-header">
                                الحالة <i class="fas {{ sortIcon('checks.status', $currentSort, $currentDir) }}"></i>
                            </a>
                        </th>
                        <th class="p-0">
                            <a href="{{ sortLink('resolved_beneficiary_name', $currentSort, $currentDir) }}" class="sortable-header">
                                المستفيد <i class="fas {{ sortIcon('resolved_beneficiary_name', $currentSort, $currentDir) }}"></i>
                            </a>
                        </th>
                        <th class="p-0">
                            <a href="{{ sortLink('resolved_amount', $currentSort, $currentDir) }}" class="sortable-header">
                                قيمة الشيك <i class="fas {{ sortIcon('resolved_amount', $currentSort, $currentDir) }}"></i>
                            </a>
                        </th>
                        <th class="p-0">
                            <a href="{{ sortLink('resolved_issue_date', $currentSort, $currentDir) }}" class="sortable-header">
                                تاريخ التحرير <i class="fas {{ sortIcon('resolved_issue_date', $currentSort, $currentDir) }}"></i>
                            </a>
                        </th>
                        <th class="p-0">
                            <a href="{{ sortLink('resolved_delivery_date', $currentSort, $currentDir) }}" class="sortable-header">
                                تاريخ التسليم <i class="fas {{ sortIcon('resolved_delivery_date', $currentSort, $currentDir) }}"></i>
                            </a>
                        </th>
                        <th class="p-0">
                            <a href="{{ sortLink('resolved_cashing_date', $currentSort, $currentDir) }}" class="sortable-header">
                                تاريخ الصرف <i class="fas {{ sortIcon('resolved_cashing_date', $currentSort, $currentDir) }}"></i>
                            </a>
                        </th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($checks as $check)
                    <tr>
                        <td class="fw-bold text-primary fs-5 font-monospace">{{ $check->check_number }}</td>
                        <td>
                            {{ $check->checkbook->bank->name ?? '-' }}
                            <br><small class="text-muted">دفتر {{ $check->checkbook?->book_number ?: $check->checkbook_id }}</small>
                        </td>
                        <td>
                            @if($check->status == 'available')
                                <span class="badge bg-success">متاح بالخزنة</span>
                            @elseif($check->status == 'issued')
                                <span class="badge bg-warning text-dark">محرر ومصدر</span>
                            @elseif($check->status == 'handed_over')
                                <span class="badge bg-info text-dark">تم تسليمه للمستفيد</span>
                            @elseif($check->status == 'cashed')
                                <span class="badge bg-dark">تم صرفه من البنك</span>
                            @elseif($check->status == 'used')
                                <span class="badge bg-primary">مستخدم / منصرف</span>
                            @elseif($check->status == 'cancelled')
                                <span class="badge bg-danger">ملغي</span>
                            @else
                                <span class="badge bg-secondary">{{ $check->status }}</span>
                            @endif
                        </td>
                        <td class="fw-bold">{{ $check->resolved_beneficiary_name ?: '---' }}</td>
                        <td class="text-danger fw-bold font-monospace">{{ ((float) ($check->resolved_amount ?? 0)) > 0 ? number_format((float) $check->resolved_amount, 2) . ' ج.م' : '---' }}</td>
                        <td class="font-monospace">{{ $check->resolved_issue_date ? \Carbon\Carbon::parse($check->resolved_issue_date)->format('Y-m-d') : '---' }}</td>
                        <td class="font-monospace">{{ $check->resolved_delivery_date ? \Carbon\Carbon::parse($check->resolved_delivery_date)->format('Y-m-d') : '---' }}</td>
                        <td class="text-success fw-bold font-monospace">{{ $check->resolved_cashing_date ? \Carbon\Carbon::parse($check->resolved_cashing_date)->format('Y-m-d') : '---' }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="8" class="py-4 text-muted">لا توجد بيانات مطابقة للفرز.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white d-flex justify-content-center pt-3 d-print-none">
            {{ $checks->links('pagination::bootstrap-5') }}
        </div>
    </div>

    <!-- التوقيعات الرسمية -->
    <div class="mt-4">
        @include('partials.print_signatures', ['department' => \App\Models\ReportSignature::DEPARTMENT_VOUCHERS])
    </div>
</div>

@include('reports.partials.sortable_header_styles')
@endsection