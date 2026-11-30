@extends('layouts.app')

@section('content')
<div class="container-fluid px-3 px-md-4 py-3" dir="rtl">

    <!-- Header & Breadcrumbs -->
    <div class="mb-4 border-bottom pb-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">الرئيسية</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('journal_entries.index') }}" class="text-decoration-none">القيود المحاسبية</a></li>
                    <li class="breadcrumb-item active" aria-current="page">إنشاء قيد محاسبي جديد</li>
                </ol>
            </nav>
            <h2 class="fw-bold text-dark mb-1">✍️ إنشاء قيد محاسبي جديد (دفتر اليومية العامة)</h2>
            <p class="text-muted mb-0">تسجيل قيد محاسبي مزدوج ومتزن (من مذكورين إلى مذكورين) مع توجيه الحسابات المدينة والدائنة مباشرة للدليل المحاسبي.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('accounts.index') }}" class="btn btn-outline-info fw-bold shadow-sm" target="_blank">
                <i class="fas fa-sitemap me-1"></i> دليل الحسابات
            </a>
            <a href="{{ route('journal_entries.index') }}" class="btn btn-secondary fw-bold shadow-sm px-3">
                <i class="fas fa-arrow-right me-1"></i> العودة لدفتر اليومية
            </a>
        </div>
    </div>

    @if(session('error'))
        <div class="alert alert-danger fw-bold shadow-sm">{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger fw-bold shadow-sm">
            <h6 class="fw-bold mb-1"><i class="fas fa-exclamation-triangle me-1"></i> تنبيهات الحفظ المحاسبي:</h6>
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- بطاقة القوالب السريعة للقيود الشائعة -->
    <div class="card shadow-sm border-0 mb-4 bg-light">
        <div class="card-body py-2 px-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div class="small fw-bold text-secondary">
                <i class="fas fa-magic text-warning me-1"></i> قوالب سريعة للقيود الشائعة:
            </div>
            <div class="d-flex gap-2 flex-wrap">
                <button type="button" class="btn btn-sm btn-warning text-dark fw-bold" onclick="applyTemplate('opening_balance')">
                    <i class="fas fa-balance-scale me-1"></i> القيد الافتتاحي / رصيد أول المدة
                </button>
                <button type="button" class="btn btn-sm btn-outline-dark" onclick="applyTemplate('petty_cash')">
                    تسوية عهدة ومصروفات نقدية
                </button>
                <button type="button" class="btn btn-sm btn-outline-dark" onclick="applyTemplate('bank_deposit')">
                    إيداع نقدي بالبنك
                </button>
                <button type="button" class="btn btn-sm btn-outline-dark" onclick="applyTemplate('admin_expense')">
                    إثبات مصروفات إدارية وعمومية
                </button>
            </div>
        </div>
    </div>

    <form action="{{ route('journal_entries.store') }}" method="POST" id="journalForm">
        @csrf

        <!-- 1. البيانات الأساسية للقيد -->
        <div class="card shadow-sm border-0 mb-4 bg-white">
            <div class="card-header bg-dark text-white fw-bold py-3 d-flex justify-content-between align-items-center">
                <span><i class="fas fa-info-circle me-1"></i> البيانات العامة لرأس القيد</span>
                <span class="badge bg-light text-dark font-monospace">سنة مالية {{ request('year', date('Y')) }}</span>
            </div>
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label fw-bold text-dark">تاريخ القيد <span class="text-danger">*</span></label>
                        <input type="date" name="date" id="entryDate" class="form-control" value="{{ old('date', request('date', date('Y-m-d'))) }}" required>
                        <small class="text-muted">يجب أن يقع في فترة محاسبية مفتوحة</small>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark">البيان / الوصف العام للقيد <span class="text-danger">*</span></label>
                        <input type="text" name="description" id="entryDescription" class="form-control" value="{{ old('description', request('type') == 'opening' ? 'القيد الافتتاحي وإثبات أرصدة أول المدة للسنة المالية ' . request('year', date('Y')) : '') }}" placeholder="مثال: تسوية عهدة مصروفات نقدية وإدارية عن شهر سبتمبر..." required>
                        <small class="text-muted">شرح وافٍ لمعاملة القيد لظهوره في كشوف اليومية والأستاذ</small>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold text-dark">رقم المستند / المرجع (اختياري)</label>
                        <input type="text" name="reference_no" id="entryReference" class="form-control" value="{{ old('reference_no', request('type') == 'opening' ? 'JV-OPN-' . request('year', date('Y')) : '') }}" placeholder="مثال: إيصال 1205 / فاتورة 88">
                        <small class="text-muted">رقم الشيك أو الفاتورة أو المستند المؤيد</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. أطراف القيد المحاسبي المزدوج (المدين والدائن) -->
        <div class="card shadow-sm border-0 mb-4 bg-white">
            <div class="card-header bg-primary text-white fw-bold py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <span>
                    <i class="fas fa-balance-scale me-1"></i> أطراف القيد المحاسبي المزدوج (من مذكورين إلى مذكورين)
                </span>
                <button type="button" class="btn btn-sm btn-light text-primary fw-bold px-3 shadow-sm" onclick="addNewRow()">
                    <i class="fas fa-plus-circle me-1"></i> إضافة طرف جديد للقيد
                </button>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-bordered mb-0 text-center align-middle" id="entriesTable">
                        <thead class="table-dark">
                            <tr>
                                <th style="width: 45px;">#</th>
                                <th style="width: 35%;">الحساب المالي من الدليل <span class="text-danger">*</span></th>
                                <th style="width: 15%;" class="bg-primary text-white">مدين (Debit)</th>
                                <th style="width: 15%;" class="bg-success text-white">دائن (Credit)</th>
                                <th style="width: 25%;">البيان التفصيلي للطرف (Memo)</th>
                                <th style="width: 50px;">إجراء</th>
                            </tr>
                        </thead>
                        <tbody id="tableBody">
                            <!-- الطرف المدين الافتراضي (السطر 1) -->
                            <tr class="entry-row">
                                <td class="fw-bold row-index">1</td>
                                <td>
                                    <select name="account_id[]" class="form-select select2-account" required>
                                        <option value="">-- اختر الحساب المدين (من حـ/) --</option>
                                        @foreach($accounts as $account)
                                            <option value="{{ $account->id }}" data-code="{{ $account->code }}" data-type="{{ $account->type }}">
                                                [{{ $account->code }}] {{ $account->name }} ({{ $account->type_name ?? $account->type }})
                                            </option>
                                        @endforeach
                                    </select>
                                </td>
                                <td>
                                    <div class="input-group">
                                        <input type="number" step="0.01" name="debit[]" class="form-control debit-input text-end fw-bold font-monospace" value="0.00" min="0" oninput="calculateTotals()">
                                        <span class="input-group-text small">ج</span>
                                    </div>
                                </td>
                                <td>
                                    <div class="input-group">
                                        <input type="number" step="0.01" name="credit[]" class="form-control credit-input text-end fw-bold font-monospace" value="0.00" min="0" oninput="calculateTotals()">
                                        <span class="input-group-text small">ج</span>
                                    </div>
                                </td>
                                <td>
                                    <input type="text" name="memo[]" class="form-control form-control-sm" placeholder="بيان تفصيلي خاص بهذا الحساب">
                                </td>
                                <td>
                                    <button type="button" class="btn btn-sm btn-outline-danger delete-btn" onclick="removeRow(this)" disabled title="الحد الأدنى سطرين للقيد المزدوج">
                                        🗑️
                                    </button>
                                </td>
                            </tr>

                            <!-- الطرف الدائن الافتراضي (السطر 2) -->
                            <tr class="entry-row">
                                <td class="fw-bold row-index">2</td>
                                <td>
                                    <select name="account_id[]" class="form-select select2-account" required>
                                        <option value="">-- اختر الحساب الدائن (إلى حـ/) --</option>
                                        @foreach($accounts as $account)
                                            <option value="{{ $account->id }}" data-code="{{ $account->code }}" data-type="{{ $account->type }}">
                                                [{{ $account->code }}] {{ $account->name }} ({{ $account->type_name ?? $account->type }})
                                            </option>
                                        @endforeach
                                    </select>
                                </td>
                                <td>
                                    <div class="input-group">
                                        <input type="number" step="0.01" name="debit[]" class="form-control debit-input text-end fw-bold font-monospace" value="0.00" min="0" oninput="calculateTotals()">
                                        <span class="input-group-text small">ج</span>
                                    </div>
                                </td>
                                <td>
                                    <div class="input-group">
                                        <input type="number" step="0.01" name="credit[]" class="form-control credit-input text-end fw-bold font-monospace" value="0.00" min="0" oninput="calculateTotals()">
                                        <span class="input-group-text small">ج</span>
                                    </div>
                                </td>
                                <td>
                                    <input type="text" name="memo[]" class="form-control form-control-sm" placeholder="بيان تفصيلي خاص بهذا الحساب">
                                </td>
                                <td>
                                    <button type="button" class="btn btn-sm btn-outline-danger delete-btn" onclick="removeRow(this)" disabled title="الحد الأدنى سطرين للقيد المزدوج">
                                        🗑️
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                        <tfoot class="table-dark">
                            <tr>
                                <td colspan="2" class="fw-bold text-end fs-6">إجمالي أطراف القيد :</td>
                                <td class="fw-bold fs-5 text-primary bg-white text-center font-monospace" id="totalDebitDisplay">0.00</td>
                                <td class="fw-bold fs-5 text-success bg-white text-center font-monospace" id="totalCreditDisplay">0.00</td>
                                <td colspan="2" class="p-2 align-middle">
                                    <div id="balanceBadge" class="badge bg-warning text-dark fs-6 px-3 py-2 w-100">
                                        ⏳ يرجى إدخال مبالغ القيد
                                    </div>
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
            <div class="card-footer bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="small text-muted" id="balanceStatusText">
                    قاعدة القيد المزدوج: يجب أن يتساوى إجمالي المدين مع إجمالي الدائن تماماً لتفعيل الحفظ.
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('journal_entries.index') }}" class="btn btn-outline-secondary fw-bold px-4">
                        إلغاء وتراجع
                    </a>
                    <button type="submit" class="btn btn-success fw-bold fs-6 px-5 shadow" id="saveBtn" disabled>
                        <i class="fas fa-check-circle me-1"></i> حفظ القيد وترحيله لدفتر اليومية
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>

<!-- قوالب الحسابات والتعامل البرمجي الآمن مع السطور -->
<script>
    // الحسابات المتاحة لتوليد السطور بدون مشاكل Select2 DOM
    const accountsData = [
        @foreach($accounts as $acc)
            { id: "{{ $acc->id }}", code: "{{ $acc->code }}", name: "{{ addslashes($acc->name) }}", type: "{{ $acc->type }}" },
        @endforeach
    ];

    document.addEventListener("DOMContentLoaded", function() {
        initSelect2();
        calculateTotals();
    });

    function initSelect2() {
        if (window.jQuery && jQuery.fn.select2) {
            jQuery('.select2-account').select2({
                theme: 'bootstrap-5',
                dir: 'rtl',
                placeholder: '-- اختر الحساب المالي --',
                width: '100%'
            });
        }
    }

    function calculateTotals() {
        let totalDebit = 0;
        let totalCredit = 0;
        
        document.querySelectorAll('.debit-input').forEach(input => {
            totalDebit += parseFloat(input.value) || 0;
        });
        
        document.querySelectorAll('.credit-input').forEach(input => {
            totalCredit += parseFloat(input.value) || 0;
        });
        
        document.getElementById('totalDebitDisplay').innerText = totalDebit.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' ج';
        document.getElementById('totalCreditDisplay').innerText = totalCredit.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' ج';
        
        const badge = document.getElementById('balanceBadge');
        const statusText = document.getElementById('balanceStatusText');
        const saveBtn = document.getElementById('saveBtn');
        
        const diff = Math.abs(totalDebit - totalCredit);
        
        if (totalDebit === 0 && totalCredit === 0) {
            badge.className = 'badge bg-warning text-dark fs-6 px-3 py-2 w-100';
            badge.innerText = '⏳ يرجى إدخال مبالغ القيد';
            statusText.innerText = 'يجب إدخال مبالغ في الطرف المدين والدائن.';
            saveBtn.disabled = true;
        } else if (diff < 0.005 && totalDebit > 0) {
            badge.className = 'badge bg-success fs-6 px-3 py-2 w-100';
            badge.innerHTML = '✅ القيد متزن تماماً وجاهز للترحيل';
            statusText.innerHTML = '<span class="text-success fw-bold">✓ القيد متزن: إجمالي المدين (' + totalDebit.toFixed(2) + ' ج) = إجمالي الدائن (' + totalCredit.toFixed(2) + ' ج)</span>';
            saveBtn.disabled = false;
        } else {
            badge.className = 'badge bg-danger fs-6 px-3 py-2 w-100';
            badge.innerHTML = '❌ القيد غير متزن (الفرق: ' + diff.toFixed(2) + ' ج.م)';
            statusText.innerHTML = '<span class="text-danger fw-bold">✕ تنبيه: يوجد فرق قدره ' + diff.toFixed(2) + ' ج.م بين المدين والدائن. لا يمكن ترحيل قيد غير متزن.</span>';
            saveBtn.disabled = true;
        }
    }

    function addNewRow() {
        const tbody = document.getElementById('tableBody');
        const rowCount = tbody.querySelectorAll('tr').length + 1;
        
        let optionsHtml = '<option value="">-- اختر الحساب المالي --</option>';
        accountsData.forEach(acc => {
            optionsHtml += `<option value="${acc.id}">[${acc.code}] ${acc.name}</option>`;
        });
        
        const tr = document.createElement('tr');
        tr.className = 'entry-row';
        tr.innerHTML = `
            <td class="fw-bold row-index">${rowCount}</td>
            <td>
                <select name="account_id[]" class="form-select select2-account" required>
                    ${optionsHtml}
                </select>
            </td>
            <td>
                <div class="input-group">
                    <input type="number" step="0.01" name="debit[]" class="form-control debit-input text-end fw-bold font-monospace" value="0.00" min="0" oninput="calculateTotals()">
                    <span class="input-group-text small">ج</span>
                </div>
            </td>
            <td>
                <div class="input-group">
                    <input type="number" step="0.01" name="credit[]" class="form-control credit-input text-end fw-bold font-monospace" value="0.00" min="0" oninput="calculateTotals()">
                    <span class="input-group-text small">ج</span>
                </div>
            </td>
            <td>
                <input type="text" name="memo[]" class="form-control form-control-sm" placeholder="بيان تفصيلي خاص بهذا الحساب">
            </td>
            <td>
                <button type="button" class="btn btn-sm btn-outline-danger delete-btn" onclick="removeRow(this)">
                    🗑️
                </button>
            </td>
        `;
        
        tbody.appendChild(tr);
        updateRowIndices();
        initSelect2();
        calculateTotals();
    }

    function removeRow(btn) {
        const tbody = document.getElementById('tableBody');
        if (tbody.querySelectorAll('tr').length <= 2) {
            alert('لا يمكن حذف هذا السطر. الحد الأدنى للقيد المحاسبي المزدوج هو سطرين.');
            return;
        }
        btn.closest('tr').remove();
        updateRowIndices();
        calculateTotals();
    }

    function updateRowIndices() {
        const rows = document.querySelectorAll('#tableBody tr');
        rows.forEach((row, idx) => {
            row.querySelector('.row-index').innerText = idx + 1;
            const deleteBtn = row.querySelector('.delete-btn');
            if (rows.length <= 2) {
                deleteBtn.disabled = true;
            } else {
                deleteBtn.disabled = false;
            }
        });
    }

    function applyTemplate(type) {
        const descInput = document.getElementById('entryDescription');
        if (type === 'opening_balance') {
            const dateVal = document.getElementById('entryDate').value;
            const yearVal = dateVal ? new Date(dateVal).getFullYear() : (new Date()).getFullYear();
            descInput.value = 'القيد الافتتاحي وإثبات أرصدة أول المدة للسنة المالية ' + yearVal;
            const refInput = document.getElementById('entryReference');
            if (refInput && !refInput.value) {
                refInput.value = 'JV-OPN-' + yearVal;
            }
            while (document.querySelectorAll('#tableBody tr').length < 3) {
                addNewRow();
            }
            setAccountByCode(0, '1101'); // البنك الأهلي
            setAccountByCode(1, '1102'); // الخزينة الرئيسية
            setAccountByCode(2, '3101'); // المال الاحتياطي أو رأس المال
        } else if (type === 'petty_cash') {
            descInput.value = 'تسوية عهدة المصروفات النثرية والإدارية للصندوق';
            // البحث عن حساب المصروفات وحساب الخزينة/العهدة
            setAccountByCode(0, '5101'); // مصروفات إدارية وعمومية
            setAccountByCode(1, '1102'); // الخزينة الرئيسية / العهدة
        } else if (type === 'bank_deposit') {
            descInput.value = 'إيداع نقدي بالبنك من الخزينة الرئيسية';
            setAccountByCode(0, '1101'); // البنك الأهلي
            setAccountByCode(1, '1102'); // الخزينة
        } else if (type === 'admin_expense') {
            descInput.value = 'إثبات سداد مصروفات إدارية وعمومية بشيك بنكي';
            setAccountByCode(0, '5101'); // مصروفات إدارية
            setAccountByCode(1, '1101'); // البنك
        }
    }

    @if(request('type') == 'opening')
    document.addEventListener('DOMContentLoaded', function() {
        applyTemplate('opening_balance');
    });
    @endif

    function setAccountByCode(rowIndex, codePrefix) {
        const selects = document.querySelectorAll('#tableBody select');
        if (selects[rowIndex]) {
            const acc = accountsData.find(a => a.code.startsWith(codePrefix));
            if (acc) {
                if (window.jQuery) {
                    jQuery(selects[rowIndex]).val(acc.id).trigger('change');
                } else {
                    selects[rowIndex].value = acc.id;
                }
            }
        }
    }
</script>
@endsection