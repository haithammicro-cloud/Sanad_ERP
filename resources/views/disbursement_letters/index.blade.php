@extends('layouts.app')

@section('content')
<div class="container-fluid py-4 px-3 px-md-4" dir="rtl">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h3 class="fw-bold text-primary mb-1">
                <i class="fas fa-envelope-open-text me-2"></i> منظومة خطابات ومذكرات الصرف الرسمية
            </h3>
            <p class="text-muted small mb-0">
                إصدار وطباعة خطابات الصرف لمكافآت وحوافز ومرتبات وعمولات الإدارة، ومدير الاستثمار، والمحاسب القانوني، والخبير الاكتواري، والمزايا والقروض — وفق الديباجات المعتمدة من شاشة الإعدادات.
            </p>
        </div>
        <div class="d-flex gap-2">
            @can('settings.view')
                <a href="{{ route('settings.index', ['tab' => 'disbursement-letters']) }}" class="btn btn-outline-primary fw-bold shadow-sm">
                    <i class="fas fa-sliders-h me-1"></i> التحكم في نصوص الديباجات (من الإعدادات)
                </a>
            @endcan
            <a href="{{ route('management-allowances.index') }}" class="btn btn-outline-secondary fw-bold shadow-sm">
                <i class="fas fa-hand-holding-usd me-1"></i> بدلات ومكافآت الإدارة
            </a>
        </div>
    </div>

    <div class="row g-4">
        {{-- قائمة الديباجات المعتمدة --}}
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-header bg-dark text-white py-3">
                    <h6 class="fw-bold mb-0"><i class="fas fa-list-ul text-warning me-1"></i> الديباجات المعتمدة في الإعدادات</h6>
                </div>
                <div class="list-group list-group-flush">
                    @foreach($templates as $tpl)
                        <a href="{{ route('disbursement_letters.index', ['template_id' => $tpl->id]) }}"
                           class="list-group-item list-group-item-action py-3 {{ ($selectedTemplate?->id === $tpl->id) ? 'active' : '' }}">
                            <div class="d-flex justify-content-between align-items-center">
                                <strong class="small">{{ $tpl->name }}</strong>
                                <span class="badge {{ ($selectedTemplate?->id === $tpl->id) ? 'bg-white text-primary' : 'bg-light text-dark border' }}">
                                    {{ \App\Models\DisbursementLetterTemplate::getCategories()[$tpl->category] ?? $tpl->category }}
                                </span>
                            </div>
                            <div class="small mt-1 {{ ($selectedTemplate?->id === $tpl->id) ? 'text-white-50' : 'text-muted' }}">
                                {{ \Illuminate\Support\Str::limit($tpl->preamble_text, 100) }}
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- نموذج تعبئة بيانات المستفيد والمبلغ وطباعة الخطاب --}}
        <div class="col-lg-7">
            @if($selectedTemplate)
                <div class="card border-0 shadow-sm rounded-4">
                    <div class="card-header bg-primary text-white py-3 d-flex justify-content-between align-items-center">
                        <h6 class="fw-bold mb-0"><i class="fas fa-print me-1"></i> بيانات الخطاب: {{ $selectedTemplate->name }}</h6>
                        <span class="badge bg-white text-primary">صياغة مقفولة من الإعدادات</span>
                    </div>
                    <form action="{{ route('disbursement_letters.print') }}" method="GET" target="_blank" class="card-body p-4">
                        <input type="hidden" name="template_id" value="{{ $selectedTemplate->id }}">

                        <div class="alert alert-light border mb-3 small">
                            <div class="fw-bold text-primary mb-1"><i class="fas fa-lock me-1"></i> معاينة الديباجة المعتمدة من الإعدادات (للقراءة فقط):</div>
                            <div class="text-dark fw-semibold">{{ $selectedTemplate->addressee }}</div>
                            <div class="text-muted mt-1">{{ $selectedTemplate->preamble_text }}</div>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold small">ربط بسند صرف مسجل (اختياري)</label>
                                <select name="voucher_id" class="form-select" onchange="syncVoucherFields(this)">
                                    <option value="">-- إدخال يدوي بدون ربط بسند --</option>
                                    @foreach($vouchers as $v)
                                        <option value="{{ $v->id }}"
                                                data-amount="{{ $v->amount }}"
                                                data-date="{{ $v->voucher_date?->format('Y-m-d') }}"
                                                data-ref="{{ $v->voucher_number }}"
                                                data-beneficiary="{{ $v->member?->name ?? '' }}">
                                            {{ $v->voucher_number }} — {{ number_format($v->amount, 2) }} ج.م ({{ $v->member?->name ?? \Illuminate\Support\Str::limit($v->notes, 30) }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-bold small">اسم المستفيد / الجهة المخاطبة <span class="text-danger">*</span></label>
                                <input type="text" name="beneficiary" id="dlBeneficiary" class="form-control" list="beneficiariesSuggestions" placeholder="مثال: مكتب المحاسب القانوني / مدير الاستثمار / ..." required>
                                <datalist id="beneficiariesSuggestions">
                                    @foreach($operators as $op)
                                        <option value="{{ $op->name }}">{{ $op->role ?? '' }}</option>
                                    @endforeach
                                    @foreach($boardMembers as $bm)
                                        <option value="{{ $bm->name }}">{{ $bm->position ?? '' }}</option>
                                    @endforeach
                                </datalist>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-bold small">إجمالي المبلغ المستحق (ج.م) <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0" name="amount" id="dlAmount" class="form-control font-monospace fw-bold text-primary" value="0.00" required>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-bold small">الفترة / الشهر</label>
                                <input type="text" name="period" class="form-control" value="{{ date('m / Y') }}" placeholder="مثال: 10 / 2026">
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-bold small">رقم المرجع / القرار</label>
                                <input type="text" name="reference" id="dlReference" class="form-control font-monospace" value="MEM-{{ date('Ymd') }}">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-bold small">مسمى البند / الصرف</label>
                                <input type="text" name="item_name" class="form-control" value="{{ $selectedTemplate->name }}">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-bold small">تاريخ الخطاب</label>
                                <input type="date" name="letter_date" id="dlDate" class="form-control" value="{{ date('Y-m-d') }}">
                            </div>

                            <div class="col-12">
                                <label class="form-label fw-bold small">بيانات تفصيلية أو جدول مرفق إضافي (اختياري)</label>
                                <textarea name="extra_details" class="form-control" rows="2" placeholder="أي ملاحظات حسابية أو أرقام شيكات أو بنود إضافية ترفق أسفل الديباجة..."></textarea>
                            </div>
                        </div>

                        <div class="mt-4 d-flex justify-content-end">
                            <button type="submit" class="btn btn-primary btn-lg fw-bold px-5 shadow-sm">
                                <i class="fas fa-print me-2"></i> معاينة وطباعة الخطاب الرسمي (A4)
                            </button>
                        </div>
                    </form>
                </div>
            @endif
        </div>
    </div>
</div>

<script>
function syncVoucherFields(selectEl) {
    const opt = selectEl.options[selectEl.selectedIndex];
    if (!opt || !opt.value) return;
    if (opt.dataset.amount) document.getElementById('dlAmount').value = opt.dataset.amount;
    if (opt.dataset.ref) document.getElementById('dlReference').value = opt.dataset.ref;
    if (opt.dataset.date) document.getElementById('dlDate').value = opt.dataset.date;
    if (opt.dataset.beneficiary) document.getElementById('dlBeneficiary').value = opt.dataset.beneficiary;
}
</script>
@endsection
