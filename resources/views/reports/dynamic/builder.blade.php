@extends('layouts.app')

@section('content')
<div class="container-fluid px-4 py-3" dir="rtl">

    <!-- Header -->
    <div class="mb-4 border-bottom pb-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h2 class="fw-bold text-dark mb-1">
                <i class="fas fa-layer-group text-primary me-2"></i>منشئ الاستعلامات والتقارير الاستكشافية (Dynamic Query Builder)
            </h2>
            <p class="text-muted mb-0">
                استعلام حر وآمن عبر كتالوج الحقول المعتمدة. كل عملية استعلام تخضع لمسار التدقيق الجنائي المالي وتستبعد الحقول الحساسة آلياً حسب الصلاحيات.
            </p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('reports.index') }}" class="btn btn-outline-secondary fw-bold shadow-sm">
                ← العودة لمركز التقارير
            </a>
        </div>
    </div>

    <!-- Security & Compliance Alert -->
    <div class="alert alert-warning border-0 shadow-sm d-flex align-items-center mb-4">
        <div class="fs-3 me-3 text-warning"><i class="fas fa-shield-alt"></i></div>
        <div>
            <strong class="d-block text-dark">حوكمة البيانات والرقابة المالية:</strong>
            <span class="small text-muted">
                هذا المحرك محكوم بسجل الحقول المعتمدة مسبقاً لمنع حقن الاستعلامات. النتائج المستخرجة هنا تعتبر **"تقارير استكشافية غير رسمية"** لأغراض التحليل ولا تعد مستنداً معتمداً مقدماً للهيئة العامة للرقابة المالية.
            </span>
        </div>
    </div>

    <div class="row g-4">
        <!-- Field Catalog Sidebar / Selector -->
        <div class="col-lg-4 col-md-5">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-dark text-white fw-bold py-3">
                    <i class="fas fa-database me-2"></i>كتالوج الحقول المعتمدة (Field Registry)
                </div>
                <div class="card-body p-3 overflow-auto" style="max-height: 650px;">
                    <div class="mb-3">
                        <input type="text" id="fieldSearchInput" class="form-control form-control-sm" placeholder="ابحث عن حقل (بالاسم أو المفتاح)...">
                    </div>

                    @foreach($fieldsByDomain as $domain => $fields)
                        <div class="mb-3 domain-group" data-domain="{{ $domain }}">
                            <div class="d-flex justify-content-between align-items-center bg-light p-2 rounded fw-bold text-dark small mb-2 border">
                                <span>
                                    @switch($domain)
                                        @case('member') 👥 بيانات الأعضاء @break
                                        @case('subscription') 📑 الاشتراكات @break
                                        @case('loan') 💰 السلف والقروض @break
                                        @case('claim') 🛡️ المزايا والمطالبات @break
                                        @default {{ $domain }}
                                    @endswitch
                                </span>
                                <span class="badge bg-secondary">{{ count($fields) }}</span>
                            </div>

                            <div class="fields-list pe-2">
                                @foreach($fields as $f)
                                    <div class="form-check mb-2 field-item" data-key="{{ $f->key }}" data-label="{{ $f->label_ar }}">
                                        <input class="form-check-input field-checkbox" type="checkbox" value="{{ $f->key }}" id="chk_{{ str_replace('.', '_', $f->key) }}">
                                        <label class="form-check-label small d-flex justify-content-between align-items-center w-100 cursor-pointer" for="chk_{{ str_replace('.', '_', $f->key) }}">
                                            <span>
                                                {{ $f->label_ar }}
                                                <code class="d-block text-muted" style="font-size: 0.75rem;">{{ $f->key }}</code>
                                            </span>
                                            @if($f->isRestricted())
                                                <span class="badge bg-danger ms-1" title="حقل حساس يتطلب صلاحية خاصة">مقيد</span>
                                            @endif
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="card-footer bg-light p-2 text-center text-muted small">
                    الحد الأقصى للاختيار: 25 حقلاً في الاستعلام الواحد
                </div>
            </div>
        </div>

        <!-- Query Design & Execution Panel -->
        <div class="col-lg-8 col-md-7">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-primary text-white fw-bold py-3 d-flex justify-content-between align-items-center">
                    <span><i class="fas fa-filter me-2"></i>محددات الاستعلام وشروط الفلترة</span>
                    <button type="button" class="btn btn-sm btn-light fw-bold" id="addFilterBtn">
                        <i class="fas fa-plus me-1"></i> إضافة شرط تصفية
                    </button>
                </div>
                <div class="card-body p-4">
                    <form id="queryForm">
                        <!-- Filters Container -->
                        <div class="mb-3">
                            <label class="form-label fw-bold small text-muted">شروط التصفية النشطة:</label>
                            <div id="filtersContainer" class="d-flex flex-column gap-2">
                                <div class="text-muted small empty-filters-msg fst-italic">لا توجد شروط تصفية مفعلة حالياً (سيتم جلب البيانات وفق الترتيب القياسي).</div>
                            </div>
                        </div>

                        <hr class="my-3 text-muted opacity-25">

                        <div class="row g-3 align-items-end">
                            <div class="col-md-4">
                                <label class="form-label fw-bold small">الترتيب حسب:</label>
                                <select class="form-select form-select-sm" id="sortField">
                                    <option value="member.id">رقم العضوية الداخلي (member.id)</option>
                                    <option value="member.name">اسم العضو (member.name)</option>
                                    <option value="member.hiring_date">تاريخ التعيين (member.hiring_date)</option>
                                    <option value="member.join_date">تاريخ الاشتراك (member.join_date)</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-bold small">اتجاه الترتيب:</label>
                                <select class="form-select form-select-sm" id="sortDir">
                                    <option value="asc">تصاعدي (ASC)</option>
                                    <option value="desc">تنازلي (DESC)</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label fw-bold small">عدد النتائج:</label>
                                <select class="form-select form-select-sm" id="perPage">
                                    <option value="25">25</option>
                                    <option value="50" selected>50</option>
                                    <option value="100">100</option>
                                    <option value="250">250</option>
                                </select>
                            </div>
                            <div class="col-md-3 text-end">
                                <button type="submit" class="btn btn-success fw-bold w-100 shadow-sm" id="runQueryBtn">
                                    <i class="fas fa-play me-1"></i> تنفيذ الاستعلام
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Query Execution Results -->
            <div class="card border-0 shadow-sm" id="resultsCard" style="display: none;">
                <div class="card-header bg-secondary text-white py-2 d-flex justify-content-between align-items-center flex-wrap">
                    <span class="fw-bold"><i class="fas fa-table me-2"></i>نتائج الاستعلام</span>
                    <div class="d-flex align-items-center gap-2 small" id="metaInfo">
                        <!-- Loaded via JS -->
                    </div>
                </div>

                <!-- Watermark Disclaimer Banner -->
                <div class="bg-light border-bottom p-2 text-center text-danger fw-bold small">
                    <i class="fas fa-info-circle me-1"></i>
                    تقرير استكشافي غير رسمي — لا يُستخدم كمستند مقدَّم للهيئة العامة للرقابة المالية
                </div>

                <div class="card-body p-0">
                    <div id="excludedAlert" class="alert alert-warning m-3 py-2 small" style="display: none;"></div>

                    <div class="table-responsive" style="max-height: 480px;">
                        <table class="table table-bordered table-striped table-hover align-middle mb-0 text-center" id="resultsTable">
                            <thead class="table-dark sticky-top small">
                                <tr id="tableHeaderRow"></tr>
                            </thead>
                            <tbody class="small" id="tableBody"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const defaultFields = ['member.id', 'member.name', 'member.employee_id'];
    defaultFields.forEach(f => {
        const chk = document.querySelector(`.field-checkbox[value="${f}"]`);
        if (chk) chk.checked = true;
    });

    // Field Search Filter
    document.getElementById('fieldSearchInput').addEventListener('input', function (e) {
        const val = e.target.value.toLowerCase().trim();
        document.querySelectorAll('.field-item').forEach(item => {
            const key = item.getAttribute('data-key').toLowerCase();
            const label = item.getAttribute('data-label').toLowerCase();
            if (key.includes(val) || label.includes(val)) {
                item.style.display = '';
            } else {
                item.style.display = 'none';
            }
        });
    });

    // Add Filter Row
    let filterIndex = 0;
    document.getElementById('addFilterBtn').addEventListener('click', function () {
        document.querySelector('.empty-filters-msg')?.remove();
        filterIndex++;
        const row = document.createElement('div');
        row.className = 'row g-2 align-items-center filter-row p-2 bg-light border rounded';
        row.id = `filter_row_${filterIndex}`;
        row.innerHTML = `
            <div class="col-md-4">
                <select class="form-select form-select-sm filter-field" name="filters[${filterIndex}][field]">
                    <option value="member.name">اسم العضو (member.name)</option>
                    <option value="member.department_id">كود الإدارة (member.department_id)</option>
                    <option value="member.hiring_date">تاريخ التعيين (member.hiring_date)</option>
                    <option value="member.join_date">تاريخ الاشتراك (member.join_date)</option>
                    <option value="subscription.amount">مبلغ الاشتراك (subscription.amount)</option>
                    <option value="loan.loan_amount">مبلغ السلفة (loan.loan_amount)</option>
                    <option value="claim.amount">مبلغ الميزة (claim.amount)</option>
                </select>
            </div>
            <div class="col-md-3">
                <select class="form-select form-select-sm filter-op" name="filters[${filterIndex}][op]">
                    <option value="eq">يساوي (=)</option>
                    <option value="ne">لا يساوي (!=)</option>
                    <option value="contains">يحتوي على (نص)</option>
                </select>
            </div>
            <div class="col-md-4">
                <input type="text" class="form-control form-control-sm filter-val" name="filters[${filterIndex}][value]" placeholder="القيمة..." required>
            </div>
            <div class="col-md-1 text-center">
                <button type="button" class="btn btn-sm btn-outline-danger" onclick="document.getElementById('filter_row_${filterIndex}').remove()">
                    <i class="fas fa-trash"></i>
                </button>
            </div>
        `;
        document.getElementById('filtersContainer').appendChild(row);
    });

    // Run Query Handler
    document.getElementById('queryForm').addEventListener('submit', function (e) {
        e.preventDefault();
        const runBtn = document.getElementById('runQueryBtn');
        runBtn.disabled = true;
        runBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> جاري الاستعلام...';

        const selectedFields = Array.from(document.querySelectorAll('.field-checkbox:checked')).map(el => el.value);

        if (selectedFields.length === 0) {
            alert('يرجى تحديد حقل واحد على الأقل من كتالوج الحقول.');
            runBtn.disabled = false;
            runBtn.innerHTML = '<i class="fas fa-play me-1"></i> تنفيذ الاستعلام';
            return;
        }

        const filters = [];
        document.querySelectorAll('.filter-row').forEach(row => {
            const field = row.querySelector('.filter-field').value;
            const op = row.querySelector('.filter-op').value;
            const value = row.querySelector('.filter-val').value;
            if (value.trim() !== '') {
                filters.push({ field, op, value });
            }
        });

        const sortField = document.getElementById('sortField').value;
        const sortDir = document.getElementById('sortDir').value;
        const perPage = parseInt(document.getElementById('perPage').value, 10);

        const payload = {
            fields: selectedFields,
            filters: filters,
            sort: [{ field: sortField, dir: sortDir }],
            per_page: perPage,
            page: 1,
            _token: '{{ csrf_token() }}'
        };

        fetch('{{ route('reports.query.run') }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify(payload)
        })
        .then(res => res.json())
        .then(data => {
            runBtn.disabled = false;
            runBtn.innerHTML = '<i class="fas fa-play me-1"></i> تنفيذ الاستعلام';

            if (!data.success) {
                alert('فشل في تنفيذ الاستعلام: ' + (data.message || 'خطأ غير معروف'));
                return;
            }

            renderResults(data.result);
        })
        .catch(err => {
            runBtn.disabled = false;
            runBtn.innerHTML = '<i class="fas fa-play me-1"></i> تنفيذ الاستعلام';
            alert('حدث خطأ في الاتصال بالخادم: ' + err.message);
        });
    });

    function renderResults(result) {
        const resultsCard = document.getElementById('resultsCard');
        const headerRow = document.getElementById('tableHeaderRow');
        const tableBody = document.getElementById('tableBody');
        const metaInfo = document.getElementById('metaInfo');
        const excludedAlert = document.getElementById('excludedAlert');

        resultsCard.style.display = 'block';
        headerRow.innerHTML = '';
        tableBody.innerHTML = '';

        // Meta info
        metaInfo.innerHTML = `
            <span>إجمالي الصفوف: <strong>${result.meta.total}</strong></span>
            <span class="mx-1">|</span>
            <span>زمن التنفيذ: <strong>${result.meta.execution_time_ms} ms</strong></span>
        `;

        // Excluded fields notification
        if (result.meta.excluded_fields && result.meta.excluded_fields.length > 0) {
            const list = result.meta.excluded_fields.map(f => `${f.label_ar} (${f.key})`).join('، ');
            excludedAlert.innerHTML = `<strong>تم حجب الحقول الحساسة التالية آلياً لعدم كفاية الصلاحية:</strong> ${list}`;
            excludedAlert.style.display = 'block';
        } else {
            excludedAlert.style.display = 'none';
        }

        // Table headers
        const activeFields = result.meta.active_fields;
        activeFields.forEach(fKey => {
            const th = document.createElement('th');
            th.textContent = fKey;
            headerRow.appendChild(th);
        });

        // Table body
        if (result.data.length === 0) {
            tableBody.innerHTML = `<tr><td colspan="${activeFields.length}" class="text-muted py-4">لا توجد بيانات مطابقة لمعايير الاستعلام المحددة.</td></tr>`;
            return;
        }

        result.data.forEach(row => {
            const tr = document.createElement('tr');
            activeFields.forEach(fKey => {
                const td = document.createElement('td');
                const val = row[fKey];
                td.textContent = (val !== null && val !== undefined) ? val : '-';
                tr.appendChild(td);
            });
            tableBody.appendChild(tr);
        });

        resultsCard.scrollIntoView({ behavior: 'smooth' });
    }
});
</script>
@endsection
