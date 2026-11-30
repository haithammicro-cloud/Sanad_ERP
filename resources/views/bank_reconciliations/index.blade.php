@extends('layouts.app')

@section('content')
<div class="container-fluid px-3 mt-3" dir="rtl">
    <!-- الترويسة الرئيسية -->
    <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2">
        <div>
            <h4 class="fw-bold text-dark mb-1">
                <i class="fas fa-balance-scale text-primary me-2"></i>مطابقة كشوف الحسابات البنكية
            </h4>
            <small class="text-muted">إدارة كشوف الحسابات البنكية ومطابقة المعلقات مع الدفاتر المحاسبية</small>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('bank_reconciliations.download_template') }}" class="btn btn-sm btn-outline-success fw-bold px-3">
                <i class="fas fa-file-excel me-1"></i> تحميل نموذج الكشف (.xlsx)
            </a>
            <a href="{{ route('bank_reconciliations.create') }}" class="btn btn-sm btn-primary fw-bold px-3">
                <i class="fas fa-plus me-1"></i> فتح كشف حساب جديد
            </a>
        </div>
    </div>

    @if(session('success')) <div class="alert alert-success py-2 fw-bold">{{ session('success') }}</div> @endif
    @if(session('error')) <div class="alert alert-danger py-2 fw-bold">{{ session('error') }}</div> @endif

    <!-- فلتر البحث حسب البنك والحالة -->
    <div class="card shadow-sm mb-3 border-0 bg-light">
        <div class="card-body p-2">
            <form action="{{ route('bank_reconciliations.index') }}" method="GET" class="row g-2 align-items-end">
                <div class="col-md-5">
                    <label class="form-label fw-bold small text-dark mb-1">البنك المالي</label>
                    <select name="bank_id" class="form-select form-select-sm">
                        <option value="">-- جميع البنوك --</option>
                        @foreach($banks as $b)
                            <option value="{{ $b->id }}" {{ request('bank_id') == $b->id ? 'selected' : '' }}>
                                {{ $b->name }} (حساب: {{ $b->account_number ?? '---' }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-bold small text-dark mb-1">حالة المطابقة</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">-- جميع الحالات --</option>
                        <option value="open" {{ request('status') == 'open' ? 'selected' : '' }}>قيد التسوية والمطابقة (مفتوح)</option>
                        <option value="reconciled" {{ request('status') == 'reconciled' ? 'selected' : '' }}>مطابق ومعتمد (مقفل)</option>
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-dark w-50 fw-bold"><i class="fas fa-filter me-1"></i> فرز</button>
                    <a href="{{ route('bank_reconciliations.index') }}" class="btn btn-sm btn-outline-danger w-50 fw-bold">إلغاء</a>
                </div>
            </form>
        </div>
    </div>

    <!-- جدول كشوف الحسابات -->
    <div class="card shadow-sm border-0">
        <div class="card-header bg-dark text-white fw-bold py-2 px-3 small">
            <i class="fas fa-list me-1"></i> قائمة كشوف وجلسات التسوية البنكية
        </div>
        <div class="card-body p-0">
            <table class="table table-bordered table-striped table-hover table-sm mb-0 text-center align-middle w-100" style="font-size: 0.88rem;">
                <thead class="table-light align-middle text-nowrap">
                    <tr>
                        <th style="width: 5%;">#</th>
                        <th style="width: 18%; text-align: right; padding-right: 12px;">البنك</th>
                        <th style="width: 14%;">رقم الكشف</th>
                        <th style="width: 15%;">الفترة</th>
                        <th style="width: 11%;">الرصيد الافتتاحي</th>
                        <th style="width: 11%;">الرصيد الختامي</th>
                        <th style="width: 10%;">الحالة</th>
                        <th style="width: 16%;">الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($statements as $stmt)
                    <tr>
                        <td class="fw-bold">{{ $stmt->id }}</td>
                        <td class="fw-bold text-primary text-end pe-2">{{ $stmt->bank->name }}</td>
                        <td class="fw-bold text-dark font-monospace">{{ $stmt->statement_number }}</td>
                        <td class="small">
                            {{ $stmt->start_date ? \Carbon\Carbon::parse($stmt->start_date)->format('Y-m-d') : '---' }}
                            <i class="fas fa-arrow-left text-muted mx-1"></i>
                            {{ $stmt->end_date ? \Carbon\Carbon::parse($stmt->end_date)->format('Y-m-d') : '---' }}
                        </td>
                        <td class="text-dark fw-bold">{{ number_format($stmt->opening_balance, 2) }}</td>
                        <td class="text-success fw-bold">{{ number_format($stmt->closing_balance, 2) }}</td>
                        <td>
                            @if($stmt->status === 'open')
                                <span class="badge bg-warning text-dark px-2 py-1"><i class="fas fa-clock me-1"></i> قيد التسوية</span>
                            @else
                                <span class="badge bg-success px-2 py-1"><i class="fas fa-check-circle me-1"></i> مطابق ومعتمد</span>
                            @endif
                        </td>
                        <td class="p-1">
                            <div class="d-flex justify-content-center gap-1">
                                <a href="{{ route('bank_reconciliations.workspace', $stmt->id) }}" class="btn btn-sm btn-info text-white fw-bold px-2 py-1" style="font-size: 0.8rem;" title="فتح لوحة المطابقة">
                                    <i class="fas fa-tasks me-1"></i> لوحة المطابقة
                                </a>
                                <!-- تم حذف target="_blank" للانتقال السلس داخل نفس الصفحة -->
                                <a href="{{ route('bank_reconciliations.print_report', $stmt->id) }}" class="btn btn-sm btn-outline-primary fw-bold py-1 px-2" style="font-size: 0.8rem;" title="طباعة مذكرة التسوية">
                                    <i class="fas fa-print"></i>
                                </a>

                                @if($stmt->status === 'open')
                                    <form action="{{ route('bank_reconciliations.destroy', $stmt->id) }}" method="POST" class="d-inline" onsubmit="return confirm('تأكيد حذف كشف الحساب وكافة حركاته؟');">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger fw-bold py-1 px-2" style="font-size: 0.8rem;" title="حذف الكشف">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="py-4 text-muted fw-bold">لا توجد كشوف حسابات بنكية مسجلة حتى الآن.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white d-flex justify-content-center py-2 border-0">
            {{ $statements->links('pagination::bootstrap-5') }}
        </div>
    </div>
</div>
@endsection