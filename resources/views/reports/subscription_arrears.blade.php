@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
    <div>
        <h2><i class="fas fa-search-dollar text-danger me-2"></i> تقرير فروق ومتأخرات الاشتراكات</h2>
        <p class="text-muted">حصر آلي للأعضاء الذين لم يتم توريد اشتراكاتهم، مع إمكانية الفلترة حسب الجهة أو الشهر.</p>
    </div>
    <button class="btn btn-success fw-bold" onclick="window.print()">
        <i class="fas fa-print me-1"></i> طباعة التقرير
    </button>
</div>

<!-- بطاقة الإحصائيات والفلاتر -->
<div class="row mb-4 d-print-none">
    <div class="col-md-9">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-body bg-light rounded">
                <form action="{{ route('reports.subscription_arrears') }}" method="GET" class="row g-2 align-items-end">
                    <div class="col-md-3">
                        <label class="fw-bold mb-1">جهة العمل / الإدارة</label>
                        <input type="text" name="organization" class="form-control" value="{{ request('organization') }}" placeholder="ابحث باسم الجهة...">
                    </div>
                    <div class="col-md-3">
                        <label class="fw-bold mb-1">السنة المالية</label>
                        <select name="year" class="form-select">
                            <option value="">الكل</option>
                            @for($i = date('Y'); $i >= 2020; $i--)
                                <option value="{{ $i }}" {{ request('year') == $i ? 'selected' : '' }}>{{ $i }}</option>
                            @endfor
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="fw-bold mb-1">شهر الاستحقاق</label>
                        <select name="month" class="form-select">
                            <option value="">الكل</option>
                            @for($m = 1; $m <= 12; $m++)
                                <option value="{{ str_pad($m, 2, '0', STR_PAD_LEFT) }}" {{ request('month') == str_pad($m, 2, '0', STR_PAD_LEFT) ? 'selected' : '' }}>{{ str_pad($m, 2, '0', STR_PAD_LEFT) }}</option>
                            @endfor
                        </select>
                    </div>
                    <div class="col-md-3 d-flex gap-2">
                        <button type="submit" class="btn btn-dark w-100 fw-bold">تطبيق الفلتر</button>
                        @if(request()->anyFilled(['organization', 'year', 'month']))
                            <a href="{{ route('reports.subscription_arrears') }}" class="btn btn-outline-secondary" title="إلغاء الفلتر"><i class="fas fa-times"></i></a>
                        @endif
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- إجمالي المديونية -->
    <div class="col-md-3">
        <div class="card shadow-sm border-0 h-100 bg-danger text-white text-center">
            <div class="card-body d-flex flex-column justify-content-center">
                <h6 class="fw-bold mb-2"><i class="fas fa-exclamation-circle me-1"></i> إجمالي الفروق المطلوبة</h6>
                <h3 class="fw-bold mb-0">{{ number_format($totalArrears, 2) }} <small class="fs-6">ج.م</small></h3>
            </div>
        </div>
    </div>
</div>

<!-- جدول الفروق -->
<div class="card shadow-sm border-0">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle mb-0 text-center">
                <thead class="table-dark">
                    <tr>
                        <th>الجهة / الإدارة</th>
                        <th>اسم العضو</th>
                        <th>رقم الموظف</th>
                        <th>الرقم القومي</th>
                        <th>شهر الاستحقاق</th>
                        <th>الفرق المطلوب (عجز)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($arrears as $row)
                        <tr>
                            <td class="fw-bold text-primary">{{ $row->organization ?: 'غير محدد' }}</td>
                            <td class="fw-bold">{{ $row->name }}</td>
                            <td>{{ $row->employee_id ?: '---' }}</td>
                            <td>{{ $row->national_id }}</td>
                            <td><span class="badge bg-secondary">{{ $row->year }} / {{ $row->month }}</span></td>
                            <td class="fw-bold text-danger">{{ number_format($row->subscription_amount, 2) }} ج.م</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-5 text-success fw-bold">
                                <i class="fas fa-check-circle fa-3x mb-3 text-success opacity-50"></i><br>
                                لا توجد أي متأخرات أو فروق للاشتراكات بناءً على الفلتر الحالي!
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($arrears->hasPages())
        <div class="card-footer bg-white pb-0 d-print-none">
            {{ $arrears->links() }}
        </div>
    @endif
</div>

<!-- التوقيعات الرسمية المعتمدة للاشتراكات -->
@include('partials.print_signatures', ['department' => 'subscriptions'])

<style>
    @media print {
        body { background-color: #fff !important; }
        .table-dark th { color: #000 !important; background-color: #eee !important; border-color: #000 !important; }
        table { border: 2px solid #000 !important; }
        td, th { border: 1px solid #000 !important; }
    }
</style>
@endsection