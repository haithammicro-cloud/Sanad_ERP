@extends('layouts.app')

@section('content')
<div class="container-fluid px-4 py-3" dir="rtl">
    <!-- الترويسة وأزرار الإجراءات -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 border-bottom pb-2 gap-2">
        <div>
            <h4 class="fw-bold text-dark mb-1">
                <i class="fas fa-hand-holding-usd text-danger me-2"></i>إدارة استرداد مديونيات المزايا التأمينية المنصرفة بالزيادة
            </h4>
            <p class="text-muted small mb-0">
                متابعة تحصيل المبالغ المنصرفة بالزيادة دون وجه حق للأعضاء السابقين وفق معايير التدقيق الجنائي المالي وقرار 548 لسنة 1994
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @can('benefits.create')
                <a href="{{ route('benefits.overpayment_recoveries.create') }}" class="btn btn-sm btn-danger fw-bold shadow-sm">
                    <i class="fas fa-plus-circle me-1"></i> فتح ملف استرداد مديونية جديد
                </a>
            @endcan
            <a href="{{ route('benefits.claims.retroactive') }}" class="btn btn-sm btn-outline-primary fw-bold">
                <i class="fas fa-history me-1"></i> فحص مستحقي الفروق بالأثر الرجعي
            </a>
            <a href="{{ route('benefits.claims.index') }}" class="btn btn-sm btn-outline-secondary fw-bold">
                <i class="fas fa-file-invoice-dollar me-1"></i> جدول مطالبات المزايا
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show fw-bold shadow-sm py-2 mb-3" role="alert">
            <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show fw-bold shadow-sm py-2 mb-3" role="alert">
            <i class="fas fa-exclamation-triangle me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- بطاقات المؤشرات المالية والرقابية المجمعة -->
    <div class="row g-3 mb-4">
        <div class="col-xl-3 col-md-6">
            <div class="card border-0 shadow-sm border-start border-danger border-4 bg-white h-100">
                <div class="card-body py-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <span class="text-muted small fw-bold">إجمالي الزيادات الواجب استردادها</span>
                            <h4 class="fw-bold text-danger mb-0 font-monospace mt-1">
                                {{ number_format($stats['total_overpayment'], 2) }} <small class="fs-6">ج.م</small>
                            </h4>
                            <small class="text-muted">من واقع {{ $stats['total_cases'] }} ملف استرداد</small>
                        </div>
                        <div class="bg-danger-subtle p-3 rounded-circle text-danger fs-4">
                            <i class="fas fa-exclamation-circle"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card border-0 shadow-sm border-start border-success border-4 bg-white h-100">
                <div class="card-body py-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <span class="text-muted small fw-bold">إجمالي المبالغ المحصلة فعلياً</span>
                            <h4 class="fw-bold text-success mb-0 font-monospace mt-1">
                                {{ number_format($stats['total_recovered'], 2) }} <small class="fs-6">ج.م</small>
                            </h4>
                            <small class="text-success fw-bold">
                                <i class="fas fa-check-double me-1"></i>{{ $stats['fully_recovered_count'] }} ملف مسدد بالكامل
                            </small>
                        </div>
                        <div class="bg-success-subtle p-3 rounded-circle text-success fs-4">
                            <i class="fas fa-hand-holding-usd"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card border-0 shadow-sm border-start border-warning border-4 bg-white h-100">
                <div class="card-body py-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <span class="text-muted small fw-bold">المتبقي قيد التحصيل (مديونيات 1105)</span>
                            <h4 class="fw-bold text-warning-emphasis mb-0 font-monospace mt-1">
                                {{ number_format($stats['total_balance'], 2) }} <small class="fs-6">ج.م</small>
                            </h4>
                            <small class="text-muted">{{ $stats['active_claims_count'] }} ملف قيد التحصيل النشط</small>
                        </div>
                        <div class="bg-warning-subtle p-3 rounded-circle text-warning-emphasis fs-4">
                            <i class="fas fa-balance-scale-right"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card border-0 shadow-sm border-start border-primary border-4 bg-white h-100">
                <div class="card-body py-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <span class="text-muted small fw-bold">نسبة التحصيل / الإحالة للشؤون القانونية</span>
                            <h4 class="fw-bold text-primary mb-0 font-monospace mt-1">
                                {{ $stats['recovery_rate'] }}%
                            </h4>
                            <small class="text-danger fw-bold">
                                <i class="fas fa-gavel me-1"></i>{{ $stats['legal_referred_count'] }} ملف محال للشؤون القانونية
                            </small>
                        </div>
                        <div class="bg-primary-subtle p-3 rounded-circle text-primary fs-4">
                            <i class="fas fa-chart-pie"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- بطاقة البحث والفلترة -->
    <div class="card border-0 shadow-sm mb-4 bg-white">
        <div class="card-body py-2">
            <form action="{{ route('benefits.overpayment_recoveries.index') }}" method="GET" class="row g-2 align-items-center">
                <div class="col-md-4">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light"><i class="fas fa-search text-muted"></i></span>
                        <input type="text" name="search" class="form-control" placeholder="ابحث باسم العضو، الرقم القومي، كود الموظف، رقم الملف..." value="{{ request('search') }}">
                    </div>
                </div>
                <div class="col-md-2">
                    <select name="status" class="form-select form-select-sm">
                        <option value="">-- كل الحالات --</option>
                        <option value="draft" {{ request('status') == 'draft' ? 'selected' : '' }}>مسودة قيد المراجعة</option>
                        <option value="approved" {{ request('status') == 'approved' ? 'selected' : '' }}>معتمدة ومطالبة سارية</option>
                        <option value="partially_recovered" {{ request('status') == 'partially_recovered' ? 'selected' : '' }}>مسترد جزئياً</option>
                        <option value="recovered" {{ request('status') == 'recovered' ? 'selected' : '' }}>تم الاسترداد بالكامل</option>
                        <option value="legal_referred" {{ request('status') == 'legal_referred' ? 'selected' : '' }}>محال للشؤون القانونية</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <input type="date" name="date_from" class="form-control form-control-sm" title="من تاريخ اكتشاف" value="{{ request('date_from') }}">
                </div>
                <div class="col-md-2">
                    <input type="date" name="date_to" class="form-control form-control-sm" title="إلى تاريخ اكتشاف" value="{{ request('date_to') }}">
                </div>
                <div class="col-md-2 d-flex gap-1">
                    <button type="submit" class="btn btn-sm btn-primary w-100 fw-bold">
                        <i class="fas fa-filter me-1"></i> تصفية
                    </button>
                    <a href="{{ route('benefits.overpayment_recoveries.index') }}" class="btn btn-sm btn-outline-secondary" title="إلغاء الفلاتر">
                        <i class="fas fa-undo"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- جدول سجل ملفات الاسترداد -->
    <div class="card border-0 shadow-sm bg-white">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <span class="fw-bold text-dark">
                <i class="fas fa-list-alt text-primary me-2"></i>سجل ملفات استرداد المزايا المنصرفة بالزيادة ({{ $recoveries->total() }} ملف)
            </span>
            <span class="text-muted small">مرتبة تنازلياً حسب تاريخ الإنشاء</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover table-bordered align-middle text-center mb-0" style="font-size: 12.5px;">
                <thead class="table-light text-nowrap">
                    <tr>
                        <th style="width: 11%;">كود الملف</th>
                        <th style="width: 19%;">العضو وبياناته</th>
                        <th style="width: 10%;">المستحق النظري</th>
                        <th style="width: 10%;">المنصرف الفعلي</th>
                        <th style="width: 10%;" class="table-danger">مبلغ الزيادة</th>
                        <th style="width: 10%;" class="table-success">المحصل الفعلي</th>
                        <th style="width: 10%;" class="table-warning">المتبقي</th>
                        <th style="width: 10%;">الحالة</th>
                        <th style="width: 10%;">الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recoveries as $recovery)
                        <tr>
                            <td>
                                <a href="{{ route('benefits.overpayment_recoveries.show', $recovery->id) }}" class="fw-bold font-monospace text-primary text-decoration-none">
                                    {{ $recovery->recovery_number }}
                                </a>
                                @if($recovery->is_installment)
                                    <div class="mt-1"><span class="badge bg-light text-dark border">مجدول على أقساط</span></div>
                                @endif
                            </td>
                            <td class="text-end">
                                <div class="fw-bold text-dark">{{ $recovery->member->name }}</div>
                                <div class="text-muted small font-monospace">
                                    القومي: {{ $recovery->member->national_id }} 
                                    @if($recovery->member->employee_id || $recovery->member->code)
                                        | كود: {{ $recovery->member->employee_id ?? $recovery->member->code }}
                                    @endif
                                </div>
                                <div class="text-muted small">
                                    تاريخ الصرف: {{ $recovery->settlement_date ? $recovery->settlement_date->format('Y/m/d') : '---' }}
                                </div>
                            </td>
                            <td class="font-monospace fw-bold text-muted">
                                {{ number_format($recovery->theoretical_entitlement, 2) }}
                            </td>
                            <td class="font-monospace fw-bold text-primary">
                                {{ number_format($recovery->actual_disbursed_amount, 2) }}
                            </td>
                            <td class="font-monospace fw-bold text-danger table-danger">
                                {{ number_format($recovery->overpayment_amount, 2) }}
                            </td>
                            <td class="font-monospace fw-bold text-success table-success">
                                {{ number_format($recovery->recovered_amount, 2) }}
                                @if($recovery->recovery_percentage > 0)
                                    <div class="small text-muted">({{ $recovery->recovery_percentage }}%)</div>
                                @endif
                            </td>
                            <td class="font-monospace fw-bold text-warning-emphasis table-warning">
                                {{ number_format($recovery->balance_due, 2) }}
                            </td>
                            <td>
                                <span class="badge {{ $recovery->status_badge_class }} py-1 px-2">
                                    {{ $recovery->status_name }}
                                </span>
                                @if($recovery->journal_entry_id)
                                    <div class="small mt-1 text-muted">قيد #{{ $recovery->journal_entry_id }}</div>
                                @endif
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('benefits.overpayment_recoveries.show', $recovery->id) }}" class="btn btn-outline-primary" title="عرض وتفاصيل الملف">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <button type="button" class="btn btn-outline-secondary dropdown-toggle dropdown-toggle-split" data-bs-toggle="dropdown" aria-expanded="false" title="طباعة المستندات">
                                        <span class="visually-hidden">خيارات</span>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                        <li><h6 class="dropdown-header">المستندات الرسمية للطباعة (A4)</h6></li>
                                        <li>
                                            <a class="dropdown-item" href="{{ route('benefits.overpayment_recoveries.print_memo', $recovery->id) }}" target="_blank">
                                                <i class="fas fa-file-invoice text-primary me-2"></i>مذكرة الفحص الجنائي المالي
                                            </a>
                                        </li>
                                        <li>
                                            <a class="dropdown-item" href="{{ route('benefits.overpayment_recoveries.print_demand_notice', $recovery->id) }}" target="_blank">
                                                <i class="fas fa-envelope-open-text text-danger me-2"></i>خطاب الإنذار والمطالبة الرسمية (IBAN)
                                            </a>
                                        </li>
                                        @if($recovery->is_installment)
                                            <li>
                                                <a class="dropdown-item" href="{{ route('benefits.overpayment_recoveries.print_installments', $recovery->id) }}" target="_blank">
                                                    <i class="fas fa-calendar-alt text-success me-2"></i>محضر اتفاق وجدولة الأقساط
                                                </a>
                                            </li>
                                        @endif
                                        <li>
                                            <a class="dropdown-item" href="{{ route('benefits.overpayment_recoveries.print_legal_referral', $recovery->id) }}" target="_blank">
                                                <i class="fas fa-gavel text-danger me-2"></i>مذكرة الإحالة للشؤون القانونية
                                            </a>
                                        </li>
                                    </ul>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center py-5 text-muted">
                                <i class="fas fa-shield-alt fa-3x text-secondary mb-3 d-block opacity-50"></i>
                                <strong>لا توجد ملفات استرداد مديونيات مسجلة حالياً تطابق الفلاتر المحددة.</strong>
                                <p class="small mb-0">يمكنك فتح ملف استرداد جديد من خلال الضغط على زر "فتح ملف استرداد مديونية جديد" بالأعلى.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($recoveries->hasPages())
            <div class="card-footer bg-white d-flex justify-content-center py-2">
                {{ $recoveries->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
