@extends('layouts.app')

@section('content')
<div class="container-fluid py-4" dir="rtl">
    <!-- رأس الصفحة -->
    <div class="d-flex justify-content-between align-items-center mb-4 d-print-none flex-wrap gap-2">
        <div>
            <h3 class="fw-bold text-dark mb-1">
                <i class="fas fa-search-location text-danger me-2"></i>تقرير النواقص وجودة البيانات
            </h3>
            <p class="text-muted small mb-0">بيان تفصيلي وفحص جنائي بالأعضاء الذين تنقصهم بيانات أساسية أو سجل أجور أو اشتراكات شهرية</p>
        </div>
        <div class="d-flex gap-2">
            <button onclick="window.print()" class="btn btn-dark btn-sm fw-bold px-3 shadow-sm">
                <i class="fas fa-print me-1"></i> طباعة التقرير الشامل
            </button>
        </div>
    </div>

    <!-- بطاقات الإحصائيات السريعة (KPIs) -->
    <div class="row g-3 mb-4 d-print-none">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm border-start border-info border-4 h-100">
                <div class="card-body p-3 d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small fw-bold mb-1">أعضاء بدون أي اشتراكات مسجلة</div>
                        <h4 class="fw-bold text-info mb-0">{{ number_format($missingSubscriptionMembers->total()) }}</h4>
                    </div>
                    <div class="bg-info-subtle p-3 rounded-circle text-info">
                        <i class="fas fa-receipt fs-4"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card border-0 shadow-sm border-start border-danger border-4 h-100">
                <div class="card-body p-3 d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small fw-bold mb-1">أعضاء تنقصهم بيانات أساسية</div>
                        <h4 class="fw-bold text-danger mb-0">{{ number_format($missingDataMembers->total()) }}</h4>
                    </div>
                    <div class="bg-danger-subtle p-3 rounded-circle text-danger">
                        <i class="fas fa-user-times fs-4"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card border-0 shadow-sm border-start border-warning border-4 h-100">
                <div class="card-body p-3 d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small fw-bold mb-1">أعضاء بدون سجل أجور وظيفية</div>
                        <h4 class="fw-bold text-warning mb-0">{{ number_format($missingSalaryMembers->total()) }}</h4>
                    </div>
                    <div class="bg-warning-subtle p-3 rounded-circle text-warning">
                        <i class="fas fa-money-bill-wave fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- التبويبات التفاعلية (Web View) -->
    @php
        $activeGapTab = request('tab', request()->has('salary_page') ? 'salary' : (request()->has('data_page') ? 'data' : 'subscriptions'));
    @endphp
    <div class="card border-0 shadow-sm d-print-none mb-4">
        <div class="card-header bg-white border-bottom p-0">
            <ul class="nav nav-tabs card-header-tabs m-0 px-3 pt-2" id="gapsTab" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link {{ $activeGapTab === 'subscriptions' ? 'active' : '' }} fw-bold text-dark py-3 px-4 d-flex align-items-center gap-2" id="sub-tab" data-bs-toggle="tab" data-bs-target="#tab-subscriptions" type="button" role="tab">
                        <i class="fas fa-receipt text-info"></i>
                        <span>النواقص في الاشتراكات</span>
                        <span class="badge bg-info text-white rounded-pill ms-1">{{ $missingSubscriptionMembers->total() }}</span>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link {{ $activeGapTab === 'data' ? 'active' : '' }} fw-bold text-dark py-3 px-4 d-flex align-items-center gap-2" id="data-tab" data-bs-toggle="tab" data-bs-target="#tab-data" type="button" role="tab">
                        <i class="fas fa-id-card text-danger"></i>
                        <span>النواقص في البيانات الأساسية</span>
                        <span class="badge bg-danger text-white rounded-pill ms-1">{{ $missingDataMembers->total() }}</span>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link {{ $activeGapTab === 'salary' ? 'active' : '' }} fw-bold text-dark py-3 px-4 d-flex align-items-center gap-2" id="salary-tab" data-bs-toggle="tab" data-bs-target="#tab-salary" type="button" role="tab">
                        <i class="fas fa-money-bill-wave text-warning"></i>
                        <span>النواقص في الأجور الوظيفية</span>
                        <span class="badge bg-warning text-dark rounded-pill ms-1">{{ $missingSalaryMembers->total() }}</span>
                    </button>
                </li>
            </ul>
        </div>
        <div class="card-body p-0">
            <div class="tab-content" id="gapsTabContent">
                <!-- 1. الاشتراكات -->
                <div class="tab-pane fade {{ $activeGapTab === 'subscriptions' ? 'show active' : '' }} p-3" id="tab-subscriptions" role="tabpanel">
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover mb-0 text-center align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 70px;">#</th>
                                    <th style="width: 120px;">كود العضو</th>
                                    <th>اسم العضو</th>
                                    <th>الرقم القومي</th>
                                    <th>الإدارة / جهة العمل</th>
                                    <th style="width: 140px;">الإجراء</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($missingSubscriptionMembers as $idx => $member)
                                <tr>
                                    <td class="text-muted small">{{ $missingSubscriptionMembers->firstItem() + $idx }}</td>
                                    <td class="font-monospace fw-bold">{{ $member->code ?: $member->id }}</td>
                                    <td class="fw-bold text-start ps-3">{{ $member->name }}</td>
                                    <td class="font-monospace">{{ $member->national_id ?: '---' }}</td>
                                    <td class="text-muted">{{ $member->department ?: 'عام' }}</td>
                                    <td>
                                        <a href="{{ route('members.statement', $member->id) }}" class="btn btn-sm btn-outline-info fw-bold px-3">
                                            <i class="fas fa-file-invoice me-1"></i> كشف العضو
                                        </a>
                                    </td>
                                </tr>
                                @empty
                                <tr><td colspan="6" class="text-success fw-bold py-4 fs-6">جميع الأعضاء لديهم اشتراكات مسجلة بنجاح ✅</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if($missingSubscriptionMembers->hasPages())
                    <div class="d-flex justify-content-center mt-3" dir="ltr">
                        {{ $missingSubscriptionMembers->appends(array_merge(request()->except('sub_page'), ['tab' => 'subscriptions']))->links('pagination::bootstrap-5') }}
                    </div>
                    @endif
                </div>

                <!-- 2. البيانات الأساسية -->
                <div class="tab-pane fade {{ $activeGapTab === 'data' ? 'show active' : '' }} p-3" id="tab-data" role="tabpanel">
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped mb-0 text-center align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 70px;">#</th>
                                    <th style="width: 120px;">كود العضو</th>
                                    <th>اسم العضو</th>
                                    <th>الرقم القومي</th>
                                    <th class="text-danger">البيانات المفقودة</th>
                                    <th style="width: 140px;">الإجراء</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($missingDataMembers as $idx => $member)
                                    @php
                                        $gaps = [];
                                        if(empty($member->hiring_date)) $gaps[] = 'تاريخ التعيين';
                                        if(empty($member->join_date)) $gaps[] = 'تاريخ الاشتراك';
                                        if(empty($member->organization)) $gaps[] = 'الجهة';
                                        if(empty($member->department)) $gaps[] = 'القطاع / الإدارة';
                                    @endphp
                                <tr>
                                    <td class="text-muted small">{{ $missingDataMembers->firstItem() + $idx }}</td>
                                    <td class="font-monospace fw-bold">{{ $member->code ?: $member->id }}</td>
                                    <td class="fw-bold text-start ps-3">{{ $member->name }}</td>
                                    <td class="font-monospace">{{ $member->national_id ?: '---' }}</td>
                                    <td class="text-danger fw-bold">{{ implode('، ', $gaps) }}</td>
                                    <td>
                                        <a href="{{ route('members.edit', $member->id) }}" class="btn btn-sm btn-outline-primary fw-bold px-3">
                                            <i class="fas fa-edit me-1"></i> تعديل واستكمال
                                        </a>
                                    </td>
                                </tr>
                                @empty
                                <tr><td colspan="6" class="text-success fw-bold py-4 fs-6">جميع الأعضاء بياناتهم الأساسية مكتملة بنجاح ✅</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if($missingDataMembers->hasPages())
                    <div class="d-flex justify-content-center mt-3" dir="ltr">
                        {{ $missingDataMembers->appends(array_merge(request()->except('data_page'), ['tab' => 'data']))->links('pagination::bootstrap-5') }}
                    </div>
                    @endif
                </div>

                <!-- 3. الأجور الوظيفية -->
                <div class="tab-pane fade {{ $activeGapTab === 'salary' ? 'show active' : '' }} p-3" id="tab-salary" role="tabpanel">
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover mb-0 text-center align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 70px;">#</th>
                                    <th style="width: 120px;">كود العضو</th>
                                    <th>اسم العضو</th>
                                    <th>الرقم القومي</th>
                                    <th>الإدارة / جهة العمل</th>
                                    <th style="width: 140px;">الإجراء</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($missingSalaryMembers as $idx => $member)
                                <tr>
                                    <td class="text-muted small">{{ $missingSalaryMembers->firstItem() + $idx }}</td>
                                    <td class="font-monospace fw-bold">{{ $member->code ?: $member->id }}</td>
                                    <td class="fw-bold text-start ps-3">{{ $member->name }}</td>
                                    <td class="font-monospace">{{ $member->national_id ?: '---' }}</td>
                                    <td class="text-muted">{{ $member->department ?: 'عام' }}</td>
                                    <td>
                                        <a href="{{ route('members.salaries.index', $member->id) }}" class="btn btn-sm btn-outline-warning fw-bold px-3">
                                            <i class="fas fa-plus me-1"></i> إضافة أجر
                                        </a>
                                    </td>
                                </tr>
                                @empty
                                <tr><td colspan="6" class="text-success fw-bold py-4 fs-6">جميع الأعضاء لديهم أجور مسجلة بنجاح ✅</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if($missingSalaryMembers->hasPages())
                    <div class="d-flex justify-content-center mt-3" dir="ltr">
                        {{ $missingSalaryMembers->appends(array_merge(request()->except('salary_page'), ['tab' => 'salary']))->links('pagination::bootstrap-5') }}
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- واجهة الطباعة الورقية (تُطبع الأقسام الثلاثة متسلسلة بكامل العرض) -->
    <div class="d-none d-print-block">
        <!-- 1. الاشتراكات -->
        <div class="mb-4">
            <h5 class="fw-bold text-dark border-bottom pb-2">1. بيان الأعضاء بدون أي اشتراكات مسجلة ({{ $missingSubscriptionMembers->total() }} عضو)</h5>
            <table class="table table-bordered table-sm text-center align-middle">
                <thead>
                    <tr>
                        <th style="width: 40px;">م</th>
                        <th style="width: 80px;">الكود</th>
                        <th>اسم العضو</th>
                        <th>الرقم القومي</th>
                        <th>جهة العمل / الإدارة</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($missingSubscriptionMembers as $idx => $member)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td class="font-monospace">{{ $member->code ?: $member->id }}</td>
                        <td class="text-start pe-2">{{ $member->name }}</td>
                        <td class="font-monospace">{{ $member->national_id ?: '---' }}</td>
                        <td>{{ $member->department ?: 'عام' }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- 2. البيانات الأساسية -->
        <div class="mb-4">
            <h5 class="fw-bold text-dark border-bottom pb-2">2. بيان الأعضاء الذين تنقصهم بيانات أساسية ({{ $missingDataMembers->total() }} عضو)</h5>
            <table class="table table-bordered table-sm text-center align-middle">
                <thead>
                    <tr>
                        <th style="width: 40px;">م</th>
                        <th style="width: 80px;">الكود</th>
                        <th>اسم العضو</th>
                        <th>الرقم القومي</th>
                        <th>البيانات المفقودة</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($missingDataMembers as $idx => $member)
                        @php
                            $gaps = [];
                            if(empty($member->hiring_date)) $gaps[] = 'تاريخ التعيين';
                            if(empty($member->join_date)) $gaps[] = 'تاريخ الاشتراك';
                            if(empty($member->organization)) $gaps[] = 'الجهة';
                            if(empty($member->department)) $gaps[] = 'القطاع / الإدارة';
                        @endphp
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td class="font-monospace">{{ $member->code ?: $member->id }}</td>
                        <td class="text-start pe-2">{{ $member->name }}</td>
                        <td class="font-monospace">{{ $member->national_id ?: '---' }}</td>
                        <td>{{ implode('، ', $gaps) }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- 3. الأجور الوظيفية -->
        <div class="mb-4">
            <h5 class="fw-bold text-dark border-bottom pb-2">3. بيان الأعضاء بدون سجل أجور وظيفية ({{ $missingSalaryMembers->total() }} عضو)</h5>
            <table class="table table-bordered table-sm text-center align-middle">
                <thead>
                    <tr>
                        <th style="width: 40px;">م</th>
                        <th style="width: 80px;">الكود</th>
                        <th>اسم العضو</th>
                        <th>الرقم القومي</th>
                        <th>جهة العمل / الإدارة</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($missingSalaryMembers as $idx => $member)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td class="font-monospace">{{ $member->code ?: $member->id }}</td>
                        <td class="text-start pe-2">{{ $member->name }}</td>
                        <td class="font-monospace">{{ $member->national_id ?: '---' }}</td>
                        <td>{{ $member->department ?: 'عام' }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- التوقيعات الرسمية المعتمدة -->
        @include('partials.print_signatures', ['department' => \App\Models\ReportSignature::DEPARTMENT_GENERAL])
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const tabMap = {
        'sub-tab': 'subscriptions',
        'data-tab': 'data',
        'salary-tab': 'salary'
    };
    document.querySelectorAll('#gapsTab button[data-bs-toggle="tab"]').forEach(function (btn) {
        btn.addEventListener('shown.bs.tab', function () {
            const tabKey = tabMap[btn.id];
            if (tabKey && window.history && window.history.replaceState) {
                const url = new URL(window.location.href);
                url.searchParams.set('tab', tabKey);
                window.history.replaceState({}, '', url.toString());
            }
        });
    });
});
</script>

<style>
    @media print {
        body { background-color: white !important; font-size: 11px !important; }
        .navbar, .d-print-none { display: none !important; }
        .card { border: none !important; box-shadow: none !important; margin-bottom: 20px !important; }
        .table-responsive { max-height: none !important; overflow-y: visible !important; }
        table th, table td { border: 1px solid #333 !important; }
    }
</style>
@endsection
