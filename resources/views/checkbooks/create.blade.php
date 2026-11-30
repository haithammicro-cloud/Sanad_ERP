@extends('layouts.app')

@section('content')
<div class="container-fluid px-4 py-3">
    <!-- رأس الصفحة مع أزرار التنقل -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1">
                    <li class="breadcrumb-item"><a href="{{ route('banks.index') }}" class="text-decoration-none">البنوك والشيكات</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('checkbooks.index') }}" class="text-decoration-none">دفاتر الشيكات</a></li>
                    <li class="breadcrumb-item active" aria-current="page">فتح دفتر شيكات جديد</li>
                </ol>
            </nav>
            <h1 class="h3 mb-0 fw-bold text-dark">
                <i class="fas fa-book-medical text-success me-2"></i>فتح دفتر شيكات جديد وتوليد التسلسل
            </h1>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('checkbooks.index') }}" class="btn btn-outline-secondary fw-bold px-3">
                <i class="fas fa-arrow-right me-1"></i> عودة لدفاتر الشيكات
            </a>
            <a href="{{ route('banks.export.all') }}" class="btn btn-outline-primary fw-bold px-3">
                <i class="fas fa-table me-1"></i> تفريغ وعرض كافة البيانات
            </a>
        </div>
    </div>

    <!-- رسائل التنبيه والأخطاء -->
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm" role="alert">
            <i class="fas fa-check-circle me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm" role="alert">
            <h6 class="fw-bold mb-1"><i class="fas fa-exclamation-triangle me-2"></i>تعذر إنشاء دفتر الشيكات:</h6>
            <ul class="mb-0 ps-3">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if($banks->isEmpty())
        <div class="alert alert-warning border-0 shadow-sm p-4 text-center">
            <i class="fas fa-university fa-3x text-warning mb-3"></i>
            <h4 class="fw-bold">لا يوجد أي حساب بنكي مسجل بالصندوق حالياً!</h4>
            <p class="text-muted">يلزم تسجيل حساب بنكي معتمد أولاً حتى تتمكن من ربط وإصدار دفاتر الشيكات عليه.</p>
            <a href="{{ route('banks.index') }}" class="btn btn-primary fw-bold px-4 py-2 mt-2">
                <i class="fas fa-plus me-1"></i> الانتقال لإدارة الحسابات البنكية وإضافة حساب
            </a>
        </div>
    @else
        <div class="row justify-content-center">
            <div class="col-lg-8 col-xl-7">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-success text-white py-3">
                        <h5 class="card-title mb-0 fw-bold">
                            <i class="fas fa-plus-circle me-2"></i>بيانات دفتر الشيكات ونطاق الترقيم
                        </h5>
                    </div>
                    <div class="card-body p-4 bg-light">
                        <form action="{{ route('checkbooks.store') }}" method="POST" id="checkbookForm">
                            @csrf

                            <!-- اختيار الحساب البنكي -->
                            <div class="mb-4">
                                <label class="form-label fw-bold text-dark fs-6">
                                    <i class="fas fa-university text-primary me-1"></i> اختر البنك <span class="text-danger">*</span>
                                </label>
                                <select name="bank_id" id="bank_select" class="form-select form-select-lg fw-bold" required onchange="updateBankDetails()">
                                    <option value="" disabled {{ old('bank_id', request('bank_id')) ? '' : 'selected' }}>-- اختار الحساب البنكي --</option>
                                    @foreach($banks as $b)
                                        <option value="{{ $b->id }}"
                                            data-name="{{ $b->name }}"
                                            data-branch="{{ $b->branch }}"
                                            data-account="{{ $b->account_number }}"
                                            data-iban="{{ $b->iban ?? 'غير مسجل' }}"
                                            data-balance="{{ number_format($b->current_balance ?? 0, 2) }}"
                                            data-checkbooks="{{ $b->checkbooks_count ?? 0 }}"
                                            {{ old('bank_id', request('bank_id')) == $b->id ? 'selected' : '' }}>
                                            {{ $b->name }} - فرع {{ $b->branch }} (حساب: {{ $b->account_number }})
                                        </option>
                                    @endforeach
                                </select>
                                <div class="form-text">سيتم ربط كافة الشيكات المولدة بهذا الحساب البنكي لتستخدم في الصرف.</div>
                            </div>

                            <!-- بطاقة معاينة تفاصيل الحساب البنكي المختار -->
                            <div id="bank_details_card" class="card border border-primary border-opacity-25 bg-white mb-4 d-none shadow-sm">
                                <div class="card-body p-3">
                                    <div class="row g-2 text-center align-middle">
                                        <div class="col-md-4 border-end">
                                            <small class="text-muted d-block">اسم البنك والفرع</small>
                                            <strong id="card_bank_name" class="text-primary fs-6">--</strong>
                                        </div>
                                        <div class="col-md-4 border-end">
                                            <small class="text-muted d-block">رقم الحساب</small>
                                            <strong id="card_account_number" class="font-monospace text-dark fs-6">--</strong>
                                        </div>
                                        <div class="col-md-4">
                                            <small class="text-muted d-block">الدفاتر المسجلة حالياً</small>
                                            <span id="card_checkbooks_count" class="badge bg-secondary fs-6">0 دفتر</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- رقم الدفتر المخصص (اختياري) -->
                            <div class="mb-4">
                                <label class="form-label fw-bold text-dark">
                                    <i class="fas fa-barcode text-secondary me-1"></i> رقم الدفتر (اختياري)
                                </label>
                                <input type="text" name="book_number" class="form-control" placeholder="اتركه فارغاً ليقوم النظام بتوليده تلقائياً (مثال: BK-1-001)" value="{{ old('book_number') }}">
                                <div class="form-text">في حال تركه فارغاً، سيقوم النظام تلقائياً بتعيين رقم متسلسل آمن ومقفل تشاؤمياً.</div>
                            </div>

                            <!-- أرقام بداية ونهاية المسلسل -->
                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-bold text-dark">
                                        <i class="fas fa-sort-numeric-down text-success me-1"></i> رقم أول شيك (بداية المسلسل) <span class="text-danger">*</span>
                                    </label>
                                    <input type="text" name="start_check_number" id="start_check_input"
                                           class="form-control form-control-lg fw-bold font-monospace text-center"
                                           placeholder="مثال: 1001"
                                           value="{{ old('start_check_number') }}"
                                           required
                                           oninput="updateChecksCount()">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold text-dark">
                                        <i class="fas fa-sort-numeric-up text-danger me-1"></i> رقم آخر شيك (نهاية المسلسل) <span class="text-danger">*</span>
                                    </label>
                                    <input type="text" name="end_check_number" id="end_check_input"
                                           class="form-control form-control-lg fw-bold font-monospace text-center"
                                           placeholder="مثال: 1050"
                                           value="{{ old('end_check_number') }}"
                                           required
                                           oninput="updateChecksCount()">
                                </div>
                            </div>

                            <!-- عداد الشيكات الديناميكي الحي -->
                            <div class="mb-4 text-center">
                                <div class="p-3 rounded bg-white border shadow-sm">
                                    <span class="text-secondary fw-bold fs-6">إجمالي عدد الشيكات التي سيتم إضافتها: </span>
                                    <span id="calculated_checks_count" class="badge bg-primary fs-5 px-4 py-2">0 شيك</span>
                                </div>
                            </div>

                            <!-- تنبيه السياسة والإلزامية -->
                            <div class="alert alert-info border-0 shadow-sm d-flex align-items-center mb-4">
                                <i class="fas fa-info-circle fa-2x me-3 text-info"></i>
                                <div class="small">
                                    سيقوم النظام آلياً بتوليد كافة أرقام الشيكات الواقعة بين البداية والنهاية، والتحقق من عدم تكرارها لتكون جاهزة للاستخدام في القروض والمزايا.
                                </div>
                            </div>

                            <!-- أزرار الإجراءات -->
                            <div class="d-flex justify-content-between align-items-center pt-2">
                                <div class="d-flex gap-2">
                                    <button type="submit" class="btn btn-success fw-bold px-4 py-2 fs-6 shadow-sm">
                                        <i class="fas fa-cog me-1"></i> توليد وتسجيل الدفتر
                                    </button>
                                    <a href="{{ route('checkbooks.index') }}" class="btn btn-secondary px-4 py-2">
                                        إلغاء
                                    </a>
                                </div>
                                <a href="{{ route('banks.export.all') }}" class="btn btn-outline-primary fw-bold">
                                    📊 تفريغ وعرض كافة البيانات
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>

<script>
    function updateChecksCount() {
        const startInput = document.getElementById('start_check_input');
        const endInput = document.getElementById('end_check_input');
        const badge = document.getElementById('calculated_checks_count');

        if (!startInput || !endInput || !badge) return;

        const startVal = startInput.value.trim();
        const endVal = endInput.value.trim();

        const start = parseInt(startVal, 10);
        const end = parseInt(endVal, 10);

        if (!isNaN(start) && !isNaN(end) && end >= start) {
            const total = (end - start) + 1;
            badge.innerText = total + ' شيك';
            badge.className = 'badge bg-success fs-5 px-4 py-2';
        } else if (!isNaN(start) && !isNaN(end) && end < start) {
            badge.innerText = 'رقم النهاية أقل من البداية!';
            badge.className = 'badge bg-danger fs-6 px-3 py-2';
        } else {
            badge.innerText = '0 شيك';
            badge.className = 'badge bg-primary fs-5 px-4 py-2';
        }
    }

    function updateBankDetails() {
        const select = document.getElementById('bank_select');
        const card = document.getElementById('bank_details_card');
        if (!select || !card) return;

        const selectedOption = select.options[select.selectedIndex];
        if (!selectedOption || !selectedOption.value) {
            card.classList.add('d-none');
            return;
        }

        const name = selectedOption.getAttribute('data-name') || '';
        const branch = selectedOption.getAttribute('data-branch') || '';
        const account = selectedOption.getAttribute('data-account') || '';
        const checkbooks = selectedOption.getAttribute('data-checkbooks') || '0';

        document.getElementById('card_bank_name').innerText = name + (branch ? ' - فرع ' + branch : '');
        document.getElementById('card_account_number').innerText = account;
        document.getElementById('card_checkbooks_count').innerText = checkbooks + ' دفتر';

        card.classList.remove('d-none');
    }

    // تشغيل عند تحميل الصفحة لدعم القيم السابقة (old input)
    document.addEventListener('DOMContentLoaded', function() {
        updateChecksCount();
        updateBankDetails();
    });
</script>
@endsection
