@extends('layouts.app')

@section('content')
<div class="container-fluid py-4" dir="rtl">
@include('reports.engine._chrome_top')

@php
    $data = $report->getDemographicsData($filters);
@endphp

<div class="row g-4 mb-4">
    <!-- 1. التوزيع حسب الفئة العمرية -->
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3 border-bottom d-flex align-items-center justify-content-between">
                <span class="fw-bold text-dark"><i class="fas fa-birthday-cake text-primary me-2"></i> التوزيع حسب الفئة العمرية</span>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1">إجمالي: {{ number_format($data['total']) }}</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light small text-secondary">
                            <tr>
                                <th>الفئة العمرية</th>
                                <th class="text-center" style="width: 100px;">العدد</th>
                                <th style="width: 150px;">النسبة</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($data['ages'] as $age)
                                <tr>
                                    <td class="fw-bold text-dark">{{ $age['label'] }}</td>
                                    <td class="text-center font-monospace fw-bold">{{ number_format($age['count']) }}</td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="progress flex-grow-1" style="height: 6px;">
                                                <div class="progress-bar bg-primary" role="progressbar" style="width: {{ $age['percentage'] }}%"></div>
                                            </div>
                                            <span class="small font-monospace text-muted" style="width: 45px;">{{ $age['percentage'] }}%</span>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- 2. التوزيع حسب الحالة الوظيفية -->
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3 border-bottom d-flex align-items-center justify-content-between">
                <span class="fw-bold text-dark"><i class="fas fa-user-check text-success me-2"></i> التوزيع حسب الحالة الوظيفية</span>
                <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">كما في: {{ $data['asOfDate'] }}</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light small text-secondary">
                            <tr>
                                <th>الحالة</th>
                                <th class="text-center" style="width: 100px;">العدد</th>
                                <th style="width: 150px;">النسبة</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($data['statuses'] as $status)
                                <tr>
                                    <td class="fw-bold text-dark">{{ $status['label'] }}</td>
                                    <td class="text-center font-monospace fw-bold">{{ number_format($status['count']) }}</td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="progress flex-grow-1" style="height: 6px;">
                                                <div class="progress-bar bg-success" role="progressbar" style="width: {{ $status['percentage'] }}%"></div>
                                            </div>
                                            <span class="small font-monospace text-muted" style="width: 45px;">{{ $status['percentage'] }}%</span>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- 3. التوزيع حسب النوع -->
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3 border-bottom d-flex align-items-center justify-content-between">
                <span class="fw-bold text-dark"><i class="fas fa-venus-mars text-warning me-2"></i> التوزيع حسب النوع / الجنس</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light small text-secondary">
                            <tr>
                                <th>النوع</th>
                                <th class="text-center" style="width: 100px;">العدد</th>
                                <th style="width: 150px;">النسبة</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($data['genders'] as $gender)
                                <tr>
                                    <td class="fw-bold text-dark">{{ $gender['label'] }}</td>
                                    <td class="text-center font-monospace fw-bold">{{ number_format($gender['count']) }}</td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="progress flex-grow-1" style="height: 6px;">
                                                <div class="progress-bar bg-warning" role="progressbar" style="width: {{ $gender['percentage'] }}%"></div>
                                            </div>
                                            <span class="small font-monospace text-muted" style="width: 45px;">{{ $gender['percentage'] }}%</span>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- 4. التوزيع حسب جهات العمل -->
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3 border-bottom d-flex align-items-center justify-content-between">
                <span class="fw-bold text-dark"><i class="fas fa-building text-info me-2"></i> التوزيع حسب جهات العمل</span>
                <span class="badge bg-info-subtle text-info border border-info-subtle px-2 py-1">{{ count($data['entities']) }} جهة</span>
            </div>
            <div class="card-body p-0" style="max-height: 280px; overflow-y: auto;">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light small text-secondary sticky-top">
                            <tr>
                                <th>جهة العمل</th>
                                <th class="text-center" style="width: 100px;">العدد</th>
                                <th style="width: 150px;">النسبة</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($data['entities'] as $entity)
                                <tr>
                                    <td class="fw-bold text-dark">{{ $entity['name'] }}</td>
                                    <td class="text-center font-monospace fw-bold">{{ number_format($entity['count']) }}</td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="progress flex-grow-1" style="height: 6px;">
                                                <div class="progress-bar bg-info" role="progressbar" style="width: {{ $entity['percentage'] }}%"></div>
                                            </div>
                                            <span class="small font-monospace text-muted" style="width: 45px;">{{ $entity['percentage'] }}%</span>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="text-center py-3 text-muted">لا توجد جهات مسجلة</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

</div>
@endsection
