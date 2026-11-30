@php
    $pickerKey = ($prefix ?? 'chk') . '_' . $check->id;
    $availableBooks = collect($activeCheckbooks ?? []);
    $defaultSelectedBook = $availableBooks->firstWhere('id', $check->checkbook_id) ?? $availableBooks->first();
@endphp

<div class="mb-3">
    <label class="form-label fw-bold">دفتر الشيكات لإصدار الشيك البديل منه: *</label>
    <select name="checkbook_id"
            class="form-select fw-bold check-replace-book-select"
            data-picker-key="{{ $pickerKey }}"
            required
            onchange="sanadUpdateReplaceCheckPicker(this)">
        <option value="">-- اختر دفتر شيكات نشط --</option>
        @foreach($availableBooks as $book)
            @php
                $nextChk = $book->next_check_number ?? 'غير متاح';
                $availCount = $book->relationLoaded('checks')
                    ? $book->checks->where('status', 'available')->count()
                    : ($book->available_count ?? $book->available_checks_count);
            @endphp
            <option value="{{ $book->id }}"
                data-next-check="{{ $nextChk }}"
                data-bank="{{ $book->bank?->name ?? $book->bank_name ?? '---' }}"
                data-book="{{ $book->book_number }}"
                data-range="{{ $book->start_check_number }} - {{ $book->end_check_number }}"
                data-avail="{{ $availCount }}"
                {{ $defaultSelectedBook && (int) $defaultSelectedBook->id === (int) $book->id ? 'selected' : '' }}>
                دفتر {{ $book->book_number }} - {{ $book->bank?->name ?? $book->bank_name ?? '---' }} (التالي: {{ $nextChk }} | متاح: {{ $availCount }})
            </option>
        @endforeach
    </select>

    <div class="card border-warning border-2 bg-warning bg-opacity-10 p-3 mt-2 shadow-sm rounded-3"
         id="checkReplaceCard_{{ $pickerKey }}"
         style="{{ $defaultSelectedBook ? '' : 'display:none;' }}">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div>
                <span class="badge bg-warning text-dark fs-6 px-2 py-1 mb-1 shadow-sm">
                    <i class="fas fa-barcode me-1"></i> رقم الشيك البديل المحدد
                </span>
                <h4 class="fw-bold font-monospace text-dark mb-0" id="checkReplaceNum_{{ $pickerKey }}">
                    {{ $defaultSelectedBook?->next_check_number ?? '---' }}
                </h4>
            </div>
            <div class="text-end small">
                <div class="text-dark fw-bold" id="checkReplaceBank_{{ $pickerKey }}">
                    البنك: {{ $defaultSelectedBook?->bank?->name ?? $defaultSelectedBook?->bank_name ?? '---' }}
                </div>
                <div class="text-muted" id="checkReplaceBook_{{ $pickerKey }}">
                    الدفتر: {{ $defaultSelectedBook?->book_number ?? '---' }}
                </div>
                <div class="text-success fw-bold" id="checkReplaceAvail_{{ $pickerKey }}">
                    @php
                        $initAvail = $defaultSelectedBook
                            ? ($defaultSelectedBook->relationLoaded('checks')
                                ? $defaultSelectedBook->checks->where('status', 'available')->count()
                                : ($defaultSelectedBook->available_count ?? $defaultSelectedBook->available_checks_count))
                            : 0;
                    @endphp
                    المتاح: {{ $initAvail }} شيك
                </div>
            </div>
        </div>
        <div class="text-danger fw-bold small mt-2 pt-1 border-top border-warning border-opacity-50">
            <i class="fas fa-exclamation-triangle me-1"></i> تنبيه رقابي: يرجى كتابة هذا الرقم الفعلي على الشيك الورقي البديل لضمان التطابق التام.
        </div>

        @if(fund_rule('enable_manual_check_selection', true))
            <div class="mt-2 pt-2 border-top border-warning border-opacity-25" id="checkReplaceManualRow_{{ $pickerKey }}">
                <label class="form-label small fw-bold text-dark mb-1">
                    <i class="fas fa-list-ol me-1 text-warning"></i> اختيار الشيك البديل يدوياً من الدفتر:
                </label>
                <select name="replacement_check_id"
                        id="checkReplaceSelect_{{ $pickerKey }}"
                        class="form-select form-select-sm fw-bold font-monospace text-primary border-warning"
                        onchange="sanadSyncManualReplaceCheck(this, '{{ $pickerKey }}')">
                    <option value="">(تلقائي: أول شيك متاح بالدفتر)</option>
                    @if($defaultSelectedBook && $defaultSelectedBook->relationLoaded('checks'))
                        @foreach($defaultSelectedBook->checks->where('status', 'available')->take(200) as $availIdx => $availChk)
                            <option value="{{ $availChk->id }}" data-check-number="{{ $availChk->check_number }}">
                                شيك رقم ({{ $availChk->check_number }}){{ $availIdx === 0 ? ' [التالي تلقائياً]' : '' }}
                            </option>
                        @endforeach
                    @endif
                </select>
            </div>
        @else
            <div class="mt-2 pt-2 border-top border-warning border-opacity-25 text-muted small">
                <i class="fas fa-lock me-1"></i> <span class="badge bg-secondary">تسلسل آلي إلزامي وفق سياسة الصندوق</span>
            </div>
        @endif
    </div>
</div>

@once
<script>
function sanadUpdateReplaceCheckPicker(selectEl) {
    if (!selectEl) return;
    const key = selectEl.getAttribute('data-picker-key');
    const card = document.getElementById('checkReplaceCard_' + key);
    if (!card) return;

    const opt = selectEl.options[selectEl.selectedIndex];
    if (!opt || !opt.value) {
        card.style.display = 'none';
        return;
    }

    const nextCheck = opt.getAttribute('data-next-check') || '---';
    const bank = opt.getAttribute('data-bank') || '---';
    const book = opt.getAttribute('data-book') || '---';
    const avail = opt.getAttribute('data-avail') || '0';

    const numEl = document.getElementById('checkReplaceNum_' + key);
    const bankEl = document.getElementById('checkReplaceBank_' + key);
    const bookEl = document.getElementById('checkReplaceBook_' + key);
    const availEl = document.getElementById('checkReplaceAvail_' + key);

    if (numEl) numEl.textContent = nextCheck;
    if (bankEl) bankEl.textContent = 'البنك: ' + bank;
    if (bookEl) bookEl.textContent = 'الدفتر: ' + book;
    if (availEl) availEl.textContent = 'المتاح: ' + avail + ' شيك';

    card.style.display = 'block';

    const bookId = selectEl.value;
    if (bookId) {
        fetch(`/checkbooks/${bookId}/next-check-number?limit=200`)
            .then(r => r.json())
            .then(data => {
                if (numEl && data.check_number) {
                    numEl.textContent = data.check_number;
                }
                if (availEl && typeof data.remaining !== 'undefined') {
                    availEl.textContent = 'المتاح: ' + data.remaining + ' شيك';
                }
                const repSelect = document.getElementById('checkReplaceSelect_' + key);
                const manualRow = document.getElementById('checkReplaceManualRow_' + key);
                if (manualRow) {
                    manualRow.style.display = (data.is_manual_enabled === false) ? 'none' : '';
                }
                if (repSelect && Array.isArray(data.available_checks)) {
                    const prevVal = repSelect.value;
                    repSelect.innerHTML = '<option value="">-- اختر رقم الشيك البديل من القائمة المتاحة --</option>';
                    data.available_checks.forEach((chk) => {
                        const option = document.createElement('option');
                        option.value = chk.id;
                        option.setAttribute('data-check-number', chk.check_number);
                        option.textContent = `شيك رقم (${chk.check_number})`;
                        if (String(chk.id) === String(prevVal)) {
                            option.selected = true;
                        }
                        repSelect.appendChild(option);
                    });
                    if (repSelect.value) {
                        sanadSyncManualReplaceCheck(repSelect, key);
                    }
                }
            })
            .catch(() => {});
    }
}

function sanadSyncManualReplaceCheck(selectEl, key) {
    const numEl = document.getElementById('checkReplaceNum_' + key);
    if (!selectEl || !numEl) return;
    const opt = selectEl.options[selectEl.selectedIndex];
    if (opt && opt.value) {
        const checkNum = opt.getAttribute('data-check-number');
        if (checkNum) numEl.textContent = checkNum;
    } else {
        const bookSelect = document.querySelector(`.check-replace-book-select[data-picker-key="${key}"]`);
        const bookOpt = bookSelect ? bookSelect.options[bookSelect.selectedIndex] : null;
        if (bookOpt) {
            numEl.textContent = bookOpt.getAttribute('data-next-check') || '---';
        }
    }
}

document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.modal').forEach(modal => {
        modal.addEventListener('shown.bs.modal', function() {
            modal.querySelectorAll('.check-replace-book-select').forEach(selectEl => {
                sanadUpdateReplaceCheckPicker(selectEl);
            });
        });
    });
});
</script>
@endonce
