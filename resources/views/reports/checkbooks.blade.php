@extends('layouts.app')

@section('content')
<div class="container-fluid px-4 mt-4" dir="rtl">
    <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
        <div>
            <h3 class="fw-bold text-dark"><i class="fas fa-book text-primary"></i> تقرير الدفاتر البنكية</h3>
            <p class="text-muted">إحصائية شاملة بأرصدة أوراق الشيكات في الدفاتر</p>
        </div>
        <button onclick="window.print()" class="btn btn-primary fw-bold d-print-none"><i class="fas fa-print"></i> طباعة التقرير</button>
    </div>

    <!-- الفلاتر -->
    <div class="card shadow-sm mb-4 border-0 d-print-none">
        <div class="card-body bg-light rounded">
            <form action="{{ route('reports.checkbooks') }}" method="GET" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label fw-bold small">فلترة بالبنك</label>
                    <select name="bank_id" class="form-select form-select-sm select2">
                        <option value="">-- جميع البنوك --</option>
                        @foreach($banks as $bank)
                            <option value="{{ $bank->id }}" {{ request('bank_id') == $bank->id ? 'selected' : '' }}>{{ $bank->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-dark w-50 fw-bold">فرز</button>
                    <a href="{{ route('reports.checkbooks') }}" class="btn btn-sm btn-outline-danger w-50 fw-bold">إلغاء</a>
                </div>
            </form>
        </div>
    </div>

    <!-- دوال الترتيب -->
    @php
        $currentSort = request('sort_by', 'checkbooks.id');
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
            <table class="table table-bordered table-striped text-center align-middle mb-0 report-sortable-table">
                <thead class="table-light">
                    <tr>
                        <th class="p-0">
                            <a href="{{ sortLink('checkbooks.book_number', $currentSort, $currentDir) }}" class="sortable-header">
                                رقم الدفتر <i class="fas {{ sortIcon('checkbooks.book_number', $currentSort, $currentDir) }}"></i>
                            </a>
                        </th>
                        <th class="p-0">
                            <a href="{{ sortLink('bank_name', $currentSort, $currentDir) }}" class="sortable-header">
                                البنك المسحوب عليه <i class="fas {{ sortIcon('bank_name', $currentSort, $currentDir) }}"></i>
                            </a>
                        </th>
                        <th class="fw-bold">رقم الحساب البنكي</th>
                        <th class="p-0">
                            <a href="{{ sortLink('checkbooks.start_check_number', $currentSort, $currentDir) }}" class="sortable-header">
                                أول شيك <i class="fas {{ sortIcon('checkbooks.start_check_number', $currentSort, $currentDir) }}"></i>
                            </a>
                        </th>
                        <th class="p-0">
                            <a href="{{ sortLink('checkbooks.end_check_number', $currentSort, $currentDir) }}" class="sortable-header">
                                آخر شيك <i class="fas {{ sortIcon('checkbooks.end_check_number', $currentSort, $currentDir) }}"></i>
                            </a>
                        </th>
                        <th class="p-0">
                            <a href="{{ sortLink('total_checks', $currentSort, $currentDir) }}" class="sortable-header">
                                إجمالي الأوراق <i class="fas {{ sortIcon('total_checks', $currentSort, $currentDir) }}"></i>
                            </a>
                        </th>
                        <th class="p-0">
                            <a href="{{ sortLink('used_checks', $currentSort, $currentDir) }}" class="sortable-header text-danger">
                                مستخدم / مصروف <i class="fas {{ sortIcon('used_checks', $currentSort, $currentDir) }}"></i>
                            </a>
                        </th>
                        <th class="p-0">
                            <a href="{{ sortLink('cancelled_checks', $currentSort, $currentDir) }}" class="sortable-header text-warning">
                                ملغي / تالف <i class="fas {{ sortIcon('cancelled_checks', $currentSort, $currentDir) }}"></i>
                            </a>
                        </th>
                        <th class="p-0">
                            <a href="{{ sortLink('available_checks', $currentSort, $currentDir) }}" class="sortable-header text-success">
                                متاح بالخزنة <i class="fas {{ sortIcon('available_checks', $currentSort, $currentDir) }}"></i>
                            </a>
                        </th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($checkbooks as $book)
                    <tr>
                        <td class="fw-bold">
                            <a href="{{ route('checkbooks.show', $book->id) }}" class="text-decoration-none text-dark">
                                {{ $book->book_number ?: ('#' . $book->id) }}
                            </a>
                            @if($book->book_number)
                                <small class="text-muted d-block font-monospace">#{{ $book->id }}</small>
                            @endif
                        </td>
                        <td class="text-primary fw-bold">{{ $book->bank->name ?? '---' }}</td>
                        <td class="font-monospace">{{ $book->bank->account_number ?? '---' }}</td>
                        <td class="font-monospace">{{ $book->start_check_number }}</td>
                        <td class="font-monospace">{{ $book->end_check_number }}</td>
                        <td class="fs-5 fw-bold">{{ $book->total_checks }}</td>
                        <td class="text-danger fw-bold fs-5">{{ $book->used_checks }}</td>
                        <td class="{{ ($book->cancelled_checks ?? 0) > 0 ? 'text-warning fw-bold fs-5' : 'text-muted' }}">{{ $book->cancelled_checks ?? 0 }}</td>
                        <td class="text-success fw-bold fs-5">{{ $book->available_checks }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="9" class="py-4 text-muted">لا توجد دفاتر مطابقة للفرز.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white d-flex justify-content-center pt-3 d-print-none">
            {{ $checkbooks->links('pagination::bootstrap-5') }}
        </div>
    </div>

    <!-- التوقيعات الرسمية -->
    <div class="mt-4">
        @include('partials.print_signatures', ['department' => \App\Models\ReportSignature::DEPARTMENT_VOUCHERS])
    </div>
</div>

@include('reports.partials.sortable_header_styles')
@endsection