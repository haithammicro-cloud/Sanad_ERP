@extends('layouts.app')

@section('content')
<div class="container-fluid py-3">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h3 class="fw-bold text-dark mb-1">
                <i class="fas fa-scroll text-primary me-2"></i>نموذج رقم (2) صناديق: حصر التعديلات اللائحية
            </h3>
            <p class="text-muted small mb-0">
                حصر المواد والتعديلات التي تمت الموافقة عليها من الهيئة العامة للرقابة المالية ومقارنتها بنصوص اللائحة الحالية
            </p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('reports.regulatory.index') }}" class="btn btn-outline-secondary btn-sm fw-bold shadow-sm">
                <i class="fas fa-arrow-right me-1"></i> العودة لقائمة النماذج
            </a>
            <a href="{{ route('reports.regulatory.form2.print', ['report_id' => $reportData['report_id'], 'year' => $year]) }}" target="_blank" class="btn btn-outline-primary btn-sm fw-bold shadow-sm">
                <i class="fas fa-print me-1"></i> معاينة وطباعة رسمية
            </a>
            <a href="{{ route('reports.regulatory.form2.export', ['report_id' => $reportData['report_id'], 'year' => $year]) }}" class="btn btn-outline-success btn-sm fw-bold shadow-sm">
                <i class="fas fa-file-excel me-1"></i> تصدير إكسيل
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success border-0 shadow-sm d-flex align-items-center gap-2 mb-4">
            <i class="fas fa-check-circle fs-5"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <form action="{{ route('reports.regulatory.form2.save') }}" method="POST" id="form2Form">
        @csrf
        @if(!empty($reportData['report_id']))
            <input type="hidden" name="report_id" value="{{ $reportData['report_id'] }}">
        @endif

        <!-- Card: Basic Meta -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4 bg-light rounded">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label fw-bold small text-dark">السنة المالية المستهدفة:</label>
                        <input type="number" name="year" class="form-control form-control-sm font-monospace fw-bold" value="{{ $year }}" min="1994" max="2050" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold small text-dark">عنوان المذكرة / التقرير الرقابي:</label>
                        <input type="text" name="title" class="form-control form-control-sm fw-bold" value="{{ $reportData['title'] }}" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold small text-dark">حالة المستند الرقابي:</label>
                        <select name="status" class="form-select form-select-sm fw-bold">
                            <option value="draft" {{ ($reportData['status'] ?? '') === 'draft' ? 'selected' : '' }}>مسودة قيد المراجعة 📝</option>
                            <option value="submitted" {{ ($reportData['status'] ?? '') === 'submitted' ? 'selected' : '' }}>تم الإرسال للرقابة 📤</option>
                            <option value="approved" {{ ($reportData['status'] ?? '') === 'approved' ? 'selected' : '' }}>معتمد رسمياً بنسخته النهائية ✅</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card: Items Table -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                <span class="fw-bold text-dark fs-5">
                    <i class="fas fa-list-check text-primary me-2"></i>جدول مقارنة التعديلات اللائحية وموافقات الرقابة
                </span>
                <button type="button" class="btn btn-primary btn-sm fw-bold shadow-sm" onclick="addNewRow()">
                    <i class="fas fa-plus me-1"></i> إضافة مادة / تعديل جديد
                </button>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle mb-0" id="itemsTable">
                        <thead class="table-light small text-center">
                            <tr>
                                <th style="width: 45px;">م</th>
                                <th style="width: 150px;">المادة / البند باللائحة</th>
                                <th>النص الحالي المطبق باللائحة</th>
                                <th>النص المعدل بموافقة الهيئة</th>
                                <th style="width: 220px;">تاريخ ورقم قرار موافقة الرقابة المالية</th>
                                <th style="width: 220px;">ملاحظات وسند التعديل الاكتواري</th>
                                <th style="width: 50px;">حذف</th>
                            </tr>
                        </thead>
                        <tbody class="small" id="itemsTbody">
                            @forelse($reportData['items'] as $index => $item)
                                <tr id="row_{{ $index }}">
                                    <td class="text-center fw-bold text-muted row-index">{{ $index + 1 }}</td>
                                    <td>
                                        <input type="text" name="items[{{ $index }}][item_no]" class="form-control form-control-sm fw-bold" value="{{ $item['item_no'] ?? '' }}" required>
                                    </td>
                                    <td>
                                        <textarea name="items[{{ $index }}][current_text]" class="form-control form-control-sm" rows="3" required>{{ $item['current_text'] ?? '' }}</textarea>
                                    </td>
                                    <td>
                                        <textarea name="items[{{ $index }}][amended_text]" class="form-control form-control-sm fw-bold text-primary" rows="3" required>{{ $item['amended_text'] ?? '' }}</textarea>
                                    </td>
                                    <td>
                                        <textarea name="items[{{ $index }}][approval_reference]" class="form-control form-control-sm" rows="3">{{ $item['approval_reference'] ?? '' }}</textarea>
                                    </td>
                                    <td>
                                        <textarea name="items[{{ $index }}][actuarial_basis]" class="form-control form-control-sm" rows="3">{{ $item['actuarial_basis'] ?? '' }}</textarea>
                                    </td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-outline-danger btn-sm p-1" onclick="deleteRow({{ $index }})" title="حذف هذا البند">
                                            <i class="fas fa-trash-can"></i>
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr id="emptyRow">
                                    <td colspan="7" class="text-muted text-center py-4">لا توجد بنود حالياً. اضغط "إضافة مادة / تعديل جديد" بالأعلى للبدء.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer bg-light p-3">
                <div class="mb-3">
                    <label class="form-label fw-bold small text-dark">ملاحظات ختامية وتوجيهات الحفظ:</label>
                    <textarea name="notes" class="form-control form-control-sm" rows="2" placeholder="أية ملاحظات إضافية ترغب في إثباتها على التقرير">{{ $reportData['notes'] ?? '' }}</textarea>
                </div>
                <div class="d-flex justify-content-between align-items-center">
                    <button type="button" class="btn btn-outline-secondary btn-sm fw-bold" onclick="addNewRow()">
                        <i class="fas fa-plus me-1"></i> سطر إضافي
                    </button>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary btn-sm px-4 fw-bold shadow-sm">
                            <i class="fas fa-save me-1"></i> حفظ وتحديث النموذج
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
let rowCount = {{ count($reportData['items'] ?? []) }};

function addNewRow() {
    const emptyRow = document.getElementById('emptyRow');
    if (emptyRow) emptyRow.remove();

    const tbody = document.getElementById('itemsTbody');
    const tr = document.createElement('tr');
    tr.id = `row_${rowCount}`;
    tr.innerHTML = `
        <td class="text-center fw-bold text-muted row-index">${rowCount + 1}</td>
        <td>
            <input type="text" name="items[${rowCount}][item_no]" class="form-control form-control-sm fw-bold" placeholder="مثال: المادة (..)" required>
        </td>
        <td>
            <textarea name="items[${rowCount}][current_text]" class="form-control form-control-sm" rows="3" placeholder="نص المادة الحالي" required></textarea>
        </td>
        <td>
            <textarea name="items[${rowCount}][amended_text]" class="form-control form-control-sm fw-bold text-primary" rows="3" placeholder="النص المقترح أو المعتمد" required></textarea>
        </td>
        <td>
            <textarea name="items[${rowCount}][approval_reference]" class="form-control form-control-sm" rows="3" placeholder="رقم وتاريخ قرار الهيئة"></textarea>
        </td>
        <td>
            <textarea name="items[${rowCount}][actuarial_basis]" class="form-control form-control-sm" rows="3" placeholder="سند الدراسة الاكتوارية"></textarea>
        </td>
        <td class="text-center">
            <button type="button" class="btn btn-outline-danger btn-sm p-1" onclick="deleteRow(${rowCount})" title="حذف هذا البند">
                <i class="fas fa-trash-can"></i>
            </button>
        </td>
    `;
    tbody.appendChild(tr);
    rowCount++;
    reindexRows();
}

function deleteRow(idx) {
    const row = document.getElementById(`row_${idx}`);
    if (row) {
        row.remove();
        reindexRows();
    }
}

function reindexRows() {
    const rows = document.querySelectorAll('#itemsTbody tr');
    rows.forEach((r, i) => {
        const indexCell = r.querySelector('.row-index');
        if (indexCell) indexCell.innerText = i + 1;
    });
}
</script>
@endsection
