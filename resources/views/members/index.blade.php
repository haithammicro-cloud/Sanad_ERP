@extends('layouts.app')

@section('content')
<div class="mb-4 border-bottom pb-3 d-flex justify-content-between align-items-center flex-wrap gap-3">
    <div>
        <h2 class="fw-bold text-dark">{{ __('members.members_registry') }}</h2>
        <p class="text-muted mb-0">{{ __('members.members_desc') }}</p>
    </div>

    <div class="d-flex gap-2 flex-wrap">
        <a href="{{ route('members.create') }}" class="btn btn-primary">➕ {{ __('members.add_new_member') }}</a>
        <a href="{{ route('salaries.batch') }}" class="btn btn-dark">⚙️ {{ __('members.manage_salaries') }}</a>
        <a href="{{ route('loans.approvals') }}" class="btn btn-warning fw-bold text-dark shadow-sm">📝 {{ __('members.loans_memo') }}</a>
    </div>
</div>

<!-- شريط البحث المباشر السريع -->
<div class="card shadow-sm mb-4 border-0">
    <div class="card-body p-3">
        <form method="GET" action="{{ route('members.index') }}">
            <div class="input-group">
                <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="ابحث باسم العضو، الرقم القومي، أو رقم الموظف...">
                <button class="btn btn-primary px-4" type="submit">🔍 بحث</button>
                @if(request('search'))
                    <a href="{{ route('members.index') }}" class="btn btn-outline-secondary">إلغاء تصفية البحث</a>
                @endif
            </div>
        </form>
    </div>
</div>

<!-- بطاقة إدارة واستيراد ملفات الإكسيل -->
<div class="card shadow-sm mb-4 border-0">
    <div class="card-header bg-light d-flex justify-content-between align-items-center py-3">
        <span class="fw-bold text-secondary">{{ __('members.excel_management') }}</span>
        <div>
            <a href="{{ route('reports.member_dates_audit.export') }}" class="btn btn-sm btn-outline-warning me-1 fw-bold" title="تحميل كشف تدقيق تعارض تواريخ التعيين والاشتراك للجنة">📋 كشف تدقيق التواريخ (256 عضواً)</a>
            <a href="{{ route('members.template') }}" class="btn btn-sm btn-outline-success">📥 {{ __('members.download_template') }}</a>
        </div>
    </div>
    <div class="card-body">
        @if(session('success'))
            <div class="alert alert-success mb-3">{{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div class="alert alert-danger mb-3">{{ $errors->first() }}</div>
        @endif
        <form action="{{ route('members.import') }}" method="POST" enctype="multipart/form-data" class="row g-2 align-items-end">
            @csrf
            <div class="col-md-5">
                <label for="members-excel-file" class="form-label fw-bold">{{ __('members.import_excel') }}</label>
                <input id="members-excel-file" type="file" name="file" accept=".xlsx,.xls" class="form-control" required>
            </div>
            <div class="col-md-4">
                <label for="duplicate_decision" class="form-label fw-bold">معالجة السجلات المكررة (G7A-01)</label>
                <select id="duplicate_decision" name="duplicate_decision" class="form-select">
                    <option value="skip" selected>تخطي المكرر (حماية السجل التاريخي)</option>
                    <option value="update">تحديث البيانات الوظيفية للمكرر</option>
                    <option value="reject">رفض الملف بالكامل عند وجود مكرر</option>
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-outline-primary w-100">📤 {{ __('members.import_excel') }}</button>
            </div>
        </form>
    </div>
</div>
<!-- قسم عرض تقرير الأخطاء التشخيصية لملف الإكسيل مع زر الطباعة والتنزيل -->
@if(session('import_error_log'))
<div class="card shadow-sm border-danger my-4 d-print-block">
    <div class="card-header bg-danger text-white d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h5 class="mb-0 fw-bold"><i class="fas fa-exclamation-triangle me-2"></i> تقرير الأخطاء التشخيصية لملف الإكسيل</h5>
            <small>إجمالي الصفوف المرفوضة أو المتخطية: <strong>{{ session('total_skipped_count', count(session('import_error_log'))) }}</strong> صف</small>
        </div>
        <div class="d-flex gap-2 d-print-none align-items-center">
            <input type="text" id="errorSearchInput" class="form-control form-control-sm bg-white" placeholder="🔍 فلترة الأخطاء بالاسم أو الحقل..." style="width: 220px;" onkeyup="filterErrorRows(this.value)">
            <button class="btn btn-light btn-sm fw-bold text-danger" onclick="downloadRejectedErrorsCsv()">
                <i class="fas fa-file-csv me-1"></i> تحميل الأخطاء (CSV)
            </button>
            <button class="btn btn-light btn-sm fw-bold text-dark" onclick="window.print()">
                <i class="fas fa-print me-1"></i> طباعة كاملة
            </button>
            <form action="{{ route('members.clear_errors') }}" method="POST" class="d-inline m-0">
                @csrf
                <button type="submit" class="btn btn-dark btn-sm fw-bold" title="إغلاق ومسح التقرير من الواجهة">
                    <i class="fas fa-times me-1"></i> إغلاق التقرير
                </button>
            </form>
        </div>
    </div>
    <div class="card-body p-0 print-full-table" style="max-height: 450px; overflow-y: auto;">
        <div class="table-responsive">
            <table class="table table-bordered table-striped mb-0 text-center align-middle" id="errorsReportTable">
                <thead class="table-dark sticky-top">
                    <tr>
                        <th style="width: 10%;">رقم الصف</th>
                        <th style="width: 25%;" class="text-start ps-3">اسم العضو بالملف</th>
                        <th style="width: 15%;">الحقل المخالف</th>
                        <th style="width: 20%;">القيمة المدخلة</th>
                        <th style="width: 30%;" class="text-start ps-3">السبب التشخيصي والمخالفة</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach(session('import_error_log') as $error)
                    <tr class="error-row">
                        <td class="fw-bold text-danger font-monospace">{{ $error['row'] }}</td>
                        <td class="fw-bold text-start ps-3">{{ $error['name'] }}</td>
                        <td><span class="badge bg-secondary">{{ $error['field'] }}</span></td>
                        <td><code class="text-danger fw-bold">{{ $error['value'] }}</code></td>
                        <td class="text-start ps-3 text-dark fw-bold small">{{ $error['reason'] }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
@media print {
    .print-full-table {
        max-height: none !important;
        overflow: visible !important;
    }
    .d-print-none {
        display: none !important;
    }
}
</style>

<script>
function filterErrorRows(query) {
    query = (query || '').toLowerCase().trim();
    const rows = document.querySelectorAll('#errorsReportTable tbody tr.error-row');
    rows.forEach(row => {
        const text = row.innerText.toLowerCase();
        row.style.display = text.includes(query) ? '' : 'none';
    });
}

function downloadRejectedErrorsCsv() {
    const rows = document.querySelectorAll('#errorsReportTable tr');
    let csv = [];
    rows.forEach(row => {
        if (row.style.display !== 'none') {
            const cols = row.querySelectorAll('th, td');
            let rowData = [];
            cols.forEach(col => {
                let text = col.innerText.replace(/"/g, '""').trim();
                rowData.push('"' + text + '"');
            });
            csv.push(rowData.join(','));
        }
    });

    const csvContent = "\uFEFF" + csv.join("\r\n");
    const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement("a");
    const url = URL.createObjectURL(blob);
    link.setAttribute("href", url);
    link.setAttribute("download", "rejected_members_import_errors_" + new Date().toISOString().slice(0, 10) + ".csv");
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}
</script>
@endif


<!-- جدول عرض بيانات الأعضاء -->
<div class="card shadow-sm border-0">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle text-center mb-0">
                <thead class="table-dark">
                    <tr>
                        <th>{{ __('members.employee_id') }}</th>
                        <th>{{ __('members.full_name') }}</th>
                        <th>{{ __('members.national_id') }}</th>
                        <th>{{ __('members.department') }} / {{ __('members.section') }}</th>
                        <th>{{ __('members.hiring_date') }}</th>
                        <th>{{ __('members.join_date') }}</th>
                        <th>{{ __('members.age') }}</th>
                        <th>{{ __('members.retirement_date') }}</th>
                        <th>{{ __('members.discount_rate') }}</th>
                        <th>{{ __('members.notes') }}</th>
                        <th>{{ __('members.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($members as $member)
                    <tr>
                        <td class="fw-bold">{{ $member->employee_id }}</td>
                        <td>
                            <a href="{{ route('members.statement', $member->id) }}" class="text-decoration-none fw-bold">{{ $member->name }}</a>
                            @if($member->is_seconded)
                                <span class="badge bg-warning text-dark d-block mt-1">منتدب</span>
                            @endif
                        </td>
                        <td>{{ $member->national_id }}</td>
                        <td>{{ $member->department }} / {{ $member->section }}</td>
                        <td>{{ $member->hiring_date?->format('Y/m/d') }}</td>
                        <td>{{ $member->join_date?->format('Y/m/d') }}</td>
                        
                        <td><span class="badge bg-secondary">{{ $member->age }} {{ __('members.years_old') }}</span></td>
                        
                        <td><span class="text-danger fw-bold">{{ $member->retirement_date?->format('Y/m/d') ?? '-' }}</span></td>
                        
                        <td><span class="badge bg-info text-dark">{{ number_format($member->deduction_percentage, 2) }}%</span></td>
                        <td>-</td>
                        <td>
                            <div class="d-flex justify-content-center gap-1">
                                <a href="{{ route('members.statement', $member->id) }}" class="btn btn-sm btn-dark" title="{{ __('members.account_statement') }}">👁️</a>
                                <a href="{{ route('loans.create', $member->id) }}" class="btn btn-sm btn-success" title="{{ __('loans.new_request') }}">💰</a>
                                <a href="{{ route('members.edit', $member->id) }}" class="btn btn-sm btn-primary" title="تعديل">✏️</a>
                                <form action="{{ route('members.destroy', $member->id) }}" method="POST" onsubmit="return confirm('تأكيد الحذف؟');" class="d-inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-danger" title="حذف">🗑️</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="11" class="py-4 text-muted">لا توجد بيانات مطابقة للبحث أو لم يتم تسجيل أعضاء بعد.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- شريط الترقيم والانتقال بين الصفحات -->
<div class="d-flex justify-content-center mt-4">
{{ $members->links('pagination::bootstrap-5') }}
</div>
@endsection