@php
    // P1-1c/P1-1d: قالب رابط جلب أرقام الشيكات المتاحة من الدفتر (يُستبدل __CHECKBOOK__ بمعرّف الدفتر).
    $expectedCheckNumberUrlTemplate = route('checkbooks.next_check_number', ['checkbook' => '__CHECKBOOK__']);
@endphp

<div class="col-md-4" id="expectedCheckNumberCol">
    <label class="form-label fw-bold" for="expectedCheckNumberInput">
        رقم الشيك التالي (للقراءة فقط):
    </label>
    <input type="text"
           id="expectedCheckNumberInput"
           name="expected_check_number"
           class="form-control font-monospace fw-bold bg-light"
           value="{{ old('expected_check_number') }}"
           placeholder="يُحدَّد تلقائياً من الدفتر"
           autocomplete="off"
           readonly
           data-url-template="{{ $expectedCheckNumberUrlTemplate }}">
    <small id="expectedCheckNumberHint" class="d-block mt-1 text-muted">
        يُحدَّد تلقائياً من الدفتر المختار، ويُتحقق منه خادمياً قبل الإصدار.
    </small>
</div>

<script>
(function () {
    const input = document.getElementById('expectedCheckNumberInput');
    if (!input) return;

    const hint = document.getElementById('expectedCheckNumberHint');
    const column = document.getElementById('expectedCheckNumberCol');
    const bookSelect = document.getElementById('mainCheckbookId');
    const methodSelect = document.getElementById('paymentMethodSelect');
    const singleRadio = document.getElementById('modeSingle');
    const multiRadio = document.getElementById('modeMultiple');
    const heirsTable = document.getElementById('heirsTable');
    const heirsTbody = document.getElementById('heirsTbody');
    const urlTemplate = input.getAttribute('data-url-template') || '';

    let requestSeq = 0;
    let heirRequestSeq = 0;

    function isChequeMethod() {
        return !methodSelect || methodSelect.value === 'cheque';
    }

    function isSingleChequeMode() {
        const modeOk = !multiRadio || !multiRadio.checked || (singleRadio && singleRadio.checked);
        return isChequeMethod() && modeOk;
    }

    function isMultipleChequeMode() {
        return isChequeMethod() && !!multiRadio && multiRadio.checked;
    }

    function setHint(text, classes) {
        if (!hint) return;
        hint.textContent = text;
        hint.className = 'd-block mt-1 ' + classes;
    }

    function syncVisibility() {
        const enabled = isSingleChequeMode();
        // الحقل معطّل في غير وضع الشيك الفردي حتى لا تُرسل قيمة قديمة مع شيكات الورثة أو التحويل.
        input.disabled = !enabled;
        if (column) {
            column.classList.toggle('d-none', !enabled);
        }
    }

    async function fetchNumbers(bookId, limit) {
        const url = urlTemplate.replace('__CHECKBOOK__', encodeURIComponent(bookId)) + '?limit=' + limit;
        const response = await fetch(url, {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'same-origin'
        });

        if (!response.ok) {
            throw new Error('HTTP ' + response.status);
        }

        return response.json();
    }

    async function refreshNextNumber() {
        const seq = ++requestSeq;

        if (!isSingleChequeMode()) {
            input.value = '';
            return;
        }

        const bookId = bookSelect ? bookSelect.value : '';
        if (!bookId) {
            input.value = '';
            setHint('اختر دفتر الشيكات أولاً لتحديد الرقم التالي.', 'text-muted');
            return;
        }

        input.value = '';
        setHint('جارٍ تحديد الرقم التالي المتاح من الدفتر...', 'text-muted');

        try {
            const data = await fetchNumbers(bookId, 1);
            if (seq !== requestSeq) return;

            if (data.available && data.check_number) {
                input.value = data.check_number;
                setHint('الرقم التالي المتاح فعلياً — للقراءة فقط (المتبقي: ' + data.remaining + ').', 'text-success fw-bold');
            } else {
                input.value = '';
                setHint('لا توجد شيكات متاحة في هذا الدفتر؛ اختر دفتراً آخر أو افتح دفتراً جديداً.', 'text-danger fw-bold');
            }
        } catch (error) {
            if (seq !== requestSeq) return;
            input.value = '';
            setHint('تعذر جلب الرقم التالي من الدفتر؛ أعد تحميل الصفحة قبل الإصدار.', 'text-danger fw-bold');
        }
    }

    /* ------------------------------------------------------------------
     * P1-1d: رقم متوقع لكل وريث داخل جدول التوزيع.
     * نضيف عموداً للقراءة فقط ثم نوزّع أرقام الدفتر تصاعدياً حسب ترتيب الصفوف
     * (نفس ترتيب إرسال النموذج)، مع تقسيم الأرقام لكل دفتر على حدة.
     * ------------------------------------------------------------------ */

    function heirRows() {
        return heirsTbody ? Array.from(heirsTbody.querySelectorAll('.heir-row')) : [];
    }

    function heirIndex(row) {
        const nameInput = row.querySelector('input[name$="[name]"]');
        if (!nameInput) return null;

        const match = /^beneficiaries\[(\d+)\]/.exec(nameInput.getAttribute('name') || '');
        return match ? match[1] : null;
    }

    function heirBookId(row) {
        const select = row.querySelector('select[name$="[checkbook_id]"]');
        const own = select ? select.value : '';
        return own || (bookSelect ? bookSelect.value : '');
    }

    function ensureHeirLayout() {
        if (!heirsTable) return;

        const headRow = heirsTable.querySelector('thead tr');
        if (headRow && !headRow.querySelector('th[data-expected-check-header]')) {
            const th = document.createElement('th');
            th.setAttribute('data-expected-check-header', '1');
            th.style.width = '15%';
            th.textContent = 'رقم الشيك (تلقائي)';
            headRow.insertBefore(th, headRow.lastElementChild);
        }

        // توسيع خلية التذييل بمقدار عمود واحد للحفاظ على محاذاة الإجمالي.
        heirsTable.querySelectorAll('tfoot td[colspan]').forEach(function (td) {
            if (td.getAttribute('data-base-colspan') === null) {
                td.setAttribute('data-base-colspan', td.getAttribute('colspan'));
            }
            const base = parseInt(td.getAttribute('data-base-colspan'), 10) || 1;
            td.setAttribute('colspan', String(base + 1));
        });

        heirRows().forEach(ensureHeirCell);
    }

    function ensureHeirCell(row) {
        const index = heirIndex(row);
        if (index === null) return null;

        let cell = row.querySelector('td[data-expected-check-cell]');
        if (!cell) {
            cell = document.createElement('td');
            cell.setAttribute('data-expected-check-cell', '1');
            row.insertBefore(cell, row.lastElementChild);
        }

        let field = cell.querySelector('input[name$="[expected_check_number]"]');
        if (!field) {
            field = document.createElement('input');
            field.type = 'text';
            field.name = 'beneficiaries[' + index + '][expected_check_number]';
            field.className = 'form-control form-control-sm font-monospace heir-expected-check bg-light';
            field.readOnly = true;
            field.autocomplete = 'off';
            field.placeholder = 'تلقائي';
            cell.appendChild(field);
        }

        return field;
    }

    function clearHeirNumbers() {
        heirRows().forEach(function (row) {
            const field = ensureHeirCell(row);
            if (!field) return;
            field.value = '';
            field.disabled = true;
            field.placeholder = 'تلقائي';
            field.classList.remove('text-danger');
        });
    }

    async function refreshHeirNumbers() {
        const seq = ++heirRequestSeq;

        if (!isMultipleChequeMode()) {
            clearHeirNumbers();
            return;
        }

        const rows = heirRows()
            .map(function (row) {
                return { row: row, field: ensureHeirCell(row), bookId: heirBookId(row) };
            })
            .filter(function (item) { return item.field !== null; });

        if (rows.length === 0) return;

        rows.forEach(function (item) {
            item.field.disabled = false;
            item.field.value = '';
            item.field.placeholder = 'جارٍ التحديد...';
            item.field.classList.remove('text-danger');
        });

        const groups = new Map();
        rows.forEach(function (item) {
            if (!item.bookId) return;
            if (!groups.has(item.bookId)) groups.set(item.bookId, []);
            groups.get(item.bookId).push(item);
        });

        // صفوف بلا دفتر محدد (ولا دفتر رئيسي) لا يمكن تحديد رقمها.
        rows.forEach(function (item) {
            if (!item.bookId) {
                item.field.placeholder = 'اختر الدفتر أولاً';
            }
        });

        const fetches = Array.from(groups.entries()).map(function (entry) {
            const bookId = entry[0];
            const items = entry[1];
            return fetchNumbers(bookId, items.length).then(function (data) {
                return { items: items, data: data };
            }).catch(function () {
                return { items: items, data: null };
            });
        });

        const results = await Promise.all(fetches);
        if (seq !== heirRequestSeq) return;

        results.forEach(function (result) {
            const items = result.items;
            const numbers = result.data && Array.isArray(result.data.numbers)
                ? result.data.numbers
                : (result.data && result.data.check_number ? [result.data.check_number] : []);

            items.forEach(function (item, position) {
                const value = numbers[position] || '';
                item.field.value = value;
                item.field.placeholder = value ? '' : 'لا توجد شيكات كافية';
                item.field.classList.toggle('text-danger', value === '');
            });
        });
    }

    function refreshAll() {
        syncVisibility();
        refreshNextNumber();
        ensureHeirLayout();
        refreshHeirNumbers();
    }

    document.addEventListener('DOMContentLoaded', refreshAll);

    // صفوف الورثة تُضاف/تُحذف ديناميكياً في الشاشة؛ نراقب الجدول لتحديث الأرقام فوراً.
    if (heirsTbody && typeof MutationObserver !== 'undefined') {
        new MutationObserver(function () {
            ensureHeirLayout();
            refreshHeirNumbers();
        }).observe(heirsTbody, { childList: true });
    }

    // مستمع مفوّض: يبقى فعّالاً حتى لو نُقل النموذج أو أُعيد ترتيب عناصره.
    document.addEventListener('change', function (event) {
        const target = event.target;
        if (!target) return;

        if (target.id === 'mainCheckbookId') {
            refreshNextNumber();
            ensureHeirLayout();
            refreshHeirNumbers();
        } else if (target.id === 'paymentMethodSelect' || target.id === 'modeSingle' || target.id === 'modeMultiple') {
            refreshAll();
        } else if (target.name && /^beneficiaries\[\d+\]\[checkbook_id\]$/.test(target.name)) {
            refreshHeirNumbers();
        }
    });

    // إعادة الضبط قبل الإرسال: لا تُرسل أرقام قديمة إن تغيّر الوضع في اللحظة الأخيرة.
    document.addEventListener('submit', function (event) {
        if (!(event.target instanceof HTMLFormElement)) return;
        if (!isMultipleChequeMode()) {
            heirRows().forEach(function (row) {
                const field = row.querySelector('input[name$="[expected_check_number]"]');
                if (field) field.disabled = true;
            });
        }
    });
})();
</script>
