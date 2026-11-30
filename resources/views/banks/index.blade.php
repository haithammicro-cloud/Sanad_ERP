@extends('layouts.app')

@section('content')
<div class="container-fluid py-4" dir="{{ app()->getLocale() == 'ar' ? 'rtl' : 'ltr' }}">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2>إدارة الحسابات البنكية ودفاتر الشيكات</h2>
            <p class="text-muted mb-0">إضافة البنوك، فتح دفاتر الشيكات، وتوليد الأرقام المسلسلة آلياً</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <button class="btn btn-primary fw-bold" data-bs-toggle="modal" data-bs-target="#createBankModal">
                ➕ إضافة حساب بنكي جديد
            </button>
            <button class="btn btn-success fw-bold" data-bs-toggle="modal" data-bs-target="#createCheckbookModal">
                📖 فتح دفتر شيكات جديد
            </button>
            <a href="{{ route('checks.index') }}" class="btn btn-warning fw-bold text-dark">
                <i class="fas fa-money-check me-1"></i> سجل الشيكات الصادرة
            </a>
            <a href="{{ route('bank_reconciliations.index') }}" class="btn btn-info fw-bold text-white">
                <i class="fas fa-tasks me-1"></i> كشوف الحساب والتسويات
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success mb-4 fw-bold shadow-sm">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger mb-4 fw-bold shadow-sm">{{ $errors->first() }}</div>
    @endif

    <!-- بطاقات الإحصاءات السريعة للمنظومة المصرفية -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm p-3 bg-white border-start border-4 border-primary">
                <div class="small fw-bold text-muted">إجمالي الأرصدة البنكية</div>
                <div class="fs-4 fw-bold text-primary mt-1">{{ number_format($banks->sum('current_balance'), 2) }} <small class="fs-6">ج.م</small></div>
                <div class="small text-muted mt-1">{{ $banks->count() }} حسابات بنكية معتمدة</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm p-3 bg-white border-start border-4 border-success">
                <div class="small fw-bold text-muted">دفاتر الشيكات</div>
                <div class="fs-4 fw-bold text-success mt-1">{{ $allCheckbooks->count() }} <small class="fs-6">دفتر</small></div>
                <div class="small text-muted mt-1">
                    <a href="{{ route('checkbooks.index') }}" class="text-success text-decoration-none fw-bold">استعراض كافة الدفاتر <i class="fas fa-arrow-left"></i></a>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm p-3 bg-white border-start border-4 border-warning">
                <div class="small fw-bold text-muted">الشيكات المتاحة للصرف</div>
                @php
                    $availableChecksCount = $allCheckbooks->sum(fn($cb) => $cb->checks->where('status', 'available')->count());
                    $usedChecksCount = $allCheckbooks->sum(fn($cb) => $cb->checks->where('status', 'used')->count());
                @endphp
                <div class="fs-4 fw-bold text-warning mt-1">{{ $availableChecksCount }} <small class="fs-6">شيك متاح</small></div>
                <div class="small text-muted mt-1">{{ $usedChecksCount }} شيك تم تحريره</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm p-3 bg-white border-start border-4 border-info">
                <div class="small fw-bold text-muted">كشوف الحساب والتسويات</div>
                <div class="fs-4 fw-bold text-info mt-1">{{ $recentStatements->count() }} <small class="fs-6">كشف حساب</small></div>
                <div class="small text-muted mt-1">
                    <a href="{{ route('bank_reconciliations.index') }}" class="text-info text-decoration-none fw-bold">لوحة التسوية والمطابقة <i class="fas fa-arrow-left"></i></a>
                </div>
            </div>
        </div>
    </div>

    <!-- تبويبات النظام المصرفي الشامل -->
    <ul class="nav nav-pills mb-3 gap-2" id="bankTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active fw-bold px-4 shadow-sm" id="banks-tab" data-bs-toggle="pill" data-bs-target="#banks-panel" type="button" role="tab">
                <i class="fas fa-university me-1"></i> الحسابات والودائع البنكية ({{ $banks->count() }})
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link fw-bold px-4 shadow-sm" id="checkbooks-tab" data-bs-toggle="pill" data-bs-target="#checkbooks-panel" type="button" role="tab">
                <i class="fas fa-book me-1"></i> دفاتر الشيكات وحركتها ({{ $allCheckbooks->count() }})
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link fw-bold px-4 shadow-sm" id="statements-tab" data-bs-toggle="pill" data-bs-target="#statements-panel" type="button" role="tab">
                <i class="fas fa-file-invoice-dollar me-1"></i> كشوف الحسابات البنكية والتسويات
            </button>
        </li>
    </ul>

    <div class="tab-content" id="bankTabsContent">
        <!-- التبويب 1: جدول الحسابات البنكية -->
        <div class="tab-pane fade show active" id="banks-panel" role="tabpanel">
            <div class="card shadow-sm mb-4 border-0">
                <div class="card-header bg-dark text-white fw-bold py-3 d-flex justify-content-between align-items-center">
                    <span><i class="fas fa-university me-2"></i>الحسابات والودائع البنكية المسجلة للصندوق</span>
                    <span class="badge bg-light text-dark">{{ $banks->count() }} بنوك / حسابات</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-striped table-bordered mb-0 align-middle text-center">
                        <thead class="table-light">
                            <tr>
                                <th>اسم البنك</th>
                                <th>الفرع</th>
                                <th>نوع الحساب</th>
                                <th>رقم الحساب</th>
                                <th>الرصيد الحالي</th>
                                <th>نسبة العائد / الفائدة النشطة</th>
                                <th>دفاتر وشيكات الصندوق</th>
                                <th>إدارة العائد الدوري</th>
                            </tr>
                        </thead>
                        <tbody>
                        @forelse($banks as $bank)
                            <tr>
                                <td class="fw-bold text-primary">{{ $bank->name }}</td>
                                <td>{{ $bank->branch }}</td>
                                <td><span class="badge bg-secondary">{{ $bank->account_type }}</span></td>
                                <td class="font-monospace fw-bold">{{ $bank->account_number }}</td>
                                <td class="fw-bold text-success fs-6">{{ number_format($bank->current_balance, 2) }} ج.م</td>
                                <td>
                                    @if($bank->currentReturnRate)
                                        <span class="badge bg-success fs-6"><i class="fas fa-chart-line me-1"></i> {{ $bank->currentReturnRate->rate }}%</span>
                                        <div class="small text-muted mt-1">دورية: <strong>{{ $bank->currentReturnRate->return_period }}</strong> (منذ {{ $bank->currentReturnRate->effective_from->format('Y-m-d') }})</div>
                                    @else
                                        <span class="badge bg-light text-muted border">غير محدد</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="mb-1"><span class="badge bg-info text-dark">{{ $bank->checkbooks->count() }} دفتر</span></div>
                                    <small class="text-muted d-block mb-1">
                                        ({{ $bank->checks->where('status', 'available')->count() }} متاح / {{ $bank->checks->where('status', 'used')->count() }} مستخدم)
                                    </small>
                                    <a href="{{ route('checkbooks.index') }}" class="btn btn-sm btn-outline-primary py-0 px-2 fw-bold" style="font-size: 0.72rem;">
                                        <i class="fas fa-book-open me-1"></i> عرض الدفاتر
                                    </a>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-outline-primary fw-bold" data-bs-toggle="modal" data-bs-target="#bankReturnRateModal{{ $bank->id }}">
                                        <i class="fas fa-history me-1"></i> سجل العائد ({{ $bank->returnRates->count() }})
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">لا توجد حسابات بنكية مسجلة حالياً.</td>
                            </tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- التبويب 2: جدول دفاتر الشيكات المفتوحة -->
        <div class="tab-pane fade" id="checkbooks-panel" role="tabpanel">
            <div class="card shadow-sm mb-4 border-0">
                <div class="card-header bg-dark text-white fw-bold py-3 d-flex justify-content-between align-items-center">
                    <span><i class="fas fa-book me-2"></i>دفاتر الشيكات المسجلة وحركتها التفصيلية</span>
                    <div class="d-flex gap-2">
                        <a href="{{ route('checks.index') }}" class="btn btn-sm btn-warning text-dark fw-bold">
                            <i class="fas fa-money-check me-1"></i> استعراض كافة الشيكات
                        </a>
                        <button class="btn btn-sm btn-success fw-bold" data-bs-toggle="modal" data-bs-target="#createCheckbookModal">
                            <i class="fas fa-plus me-1"></i> فتح دفتر شيكات جديد
                        </button>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover table-striped table-bordered mb-0 align-middle text-center">
                        <thead class="table-light">
                            <tr>
                                <th>البنك التابع له</th>
                                <th>رقم الدفتر</th>
                                <th>نطاق أرقام الشيكات</th>
                                <th>إجمالي الأوراق</th>
                                <th>المتاح للصرف</th>
                                <th>المستخدم / المنصرف</th>
                                <th>الملغي</th>
                                <th>حالة الدفتر</th>
                                <th>الإجراء</th>
                            </tr>
                        </thead>
                        <tbody>
                        @forelse($allCheckbooks as $cb)
                            @php
                                $cbTotal = $cb->checks->count();
                                $cbAvail = $cb->checks->where('status', 'available')->count();
                                $cbUsed = $cb->checks->whereIn('status', ['used', 'issued', 'handed_over', 'cashed'])->count();
                                $cbCancel = $cb->checks->where('status', 'cancelled')->count();
                            @endphp
                            <tr>
                                <td class="fw-bold text-primary">{{ $cb->bank->name ?? $cb->bank_name }}</td>
                                <td class="font-monospace fw-bold">{{ $cb->book_number }}</td>
                                <td class="font-monospace">
                                    من <span class="badge bg-light text-dark border">{{ $cb->start_check_number }}</span>
                                    إلى <span class="badge bg-light text-dark border">{{ $cb->end_check_number }}</span>
                                </td>
                                <td><span class="badge bg-secondary">{{ $cbTotal }}</span></td>
                                <td><span class="badge bg-success">{{ $cbAvail }}</span></td>
                                <td><span class="badge bg-warning text-dark">{{ $cbUsed }}</span></td>
                                <td><span class="badge bg-danger">{{ $cbCancel }}</span></td>
                                <td>
                                    <span class="badge bg-{{ $cb->status === 'active' ? 'success' : 'secondary' }}">
                                        {{ $cb->status === 'active' ? 'نشط' : 'مغلق' }}
                                    </span>
                                </td>
                                <td>
                                    <a href="{{ route('checkbooks.show', $cb) }}" class="btn btn-sm btn-primary fw-bold px-3">
                                        <i class="fas fa-eye me-1"></i> استعراض الدفتر والشيكات
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center py-4 text-muted">لا توجد دفاتر شيكات مسجلة. انقر على "فتح دفتر شيكات جديد" للبدء.</td>
                            </tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- التبويب 3: كشوف الحسابات البنكية والتسويات (يدوي وإكسيل) -->
        <div class="tab-pane fade" id="statements-panel" role="tabpanel">
            <div class="card shadow-sm mb-4 border-0">
                <div class="card-header bg-dark text-white fw-bold py-3 d-flex justify-content-between align-items-center">
                    <span><i class="fas fa-file-invoice-dollar me-2"></i>منظومة تسجيل ومطابقة كشوف الحسابات البنكية</span>
                    <div class="d-flex gap-2">
                        <a href="{{ route('bank_reconciliations.download_template') }}" class="btn btn-sm btn-outline-success fw-bold text-white border-white">
                            <i class="fas fa-file-excel me-1"></i> تحميل نموذج إكسيل للكشف
                        </a>
                        <a href="{{ route('bank_reconciliations.create') }}" class="btn btn-sm btn-success fw-bold">
                            <i class="fas fa-plus me-1"></i> تسجيل كشف حساب بنكي جديد
                        </a>
                        <a href="{{ route('bank_reconciliations.index') }}" class="btn btn-sm btn-primary fw-bold">
                            <i class="fas fa-tasks me-1"></i> فتح مركز التسويات والمطابقات
                        </a>
                    </div>
                </div>
                <div class="card-body p-4 bg-light">
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <div class="p-3 bg-white rounded border shadow-sm h-100">
                                <h6 class="fw-bold text-primary mb-2"><i class="fas fa-keyboard me-2"></i> الإدخال اليدوي لحركات كشف الحساب</h6>
                                <p class="text-muted small mb-3">يتيح لك تسجيل كل حركة واردة بكشف الحساب البنكي الورقي (تاريخ الحركة، المبلغ المدين أو الدائن، البيان، ورقم الشيك / الإيداع) ومطابقتها فوراً مع اليومية العامة.</p>
                                <a href="{{ route('bank_reconciliations.create') }}" class="btn btn-outline-primary btn-sm fw-bold">
                                    <i class="fas fa-edit me-1"></i> تسجيل كشف حساب يدوي
                                </a>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 bg-white rounded border shadow-sm h-100">
                                <h6 class="fw-bold text-success mb-2"><i class="fas fa-file-excel me-2"></i> الاستيراد والتحميل من ملف إكسيل (Excel Import)</h6>
                                <p class="text-muted small mb-3">تحميل كشف الحساب المصرفي الصادر من البنك بصيغة Excel أو CSV بضغطة زر واحدة وتشغيل محرك المطابقة الآلي لمطابقة الشيكات والإيداعات المتطابقة تلقائياً.</p>
                                <div class="d-flex gap-2">
                                    <a href="{{ route('bank_reconciliations.download_template') }}" class="btn btn-outline-success btn-sm fw-bold">
                                        <i class="fas fa-download me-1"></i> تحميل قالب الإكسيل
                                    </a>
                                    <a href="{{ route('bank_reconciliations.index') }}" class="btn btn-success btn-sm fw-bold">
                                        <i class="fas fa-upload me-1"></i> استيراد ملف الكشف
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <h6 class="fw-bold text-dark mb-2"><i class="fas fa-history me-1"></i> آخر كشوف الحسابات المسجلة بالنظام:</h6>
                    <div class="table-responsive bg-white rounded border">
                        <table class="table table-hover mb-0 text-center align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>البنك</th>
                                    <th>فترة الكشف</th>
                                    <th>رصيد أول المدة</th>
                                    <th>رصيد آخر المدة</th>
                                    <th>عدد الحركات</th>
                                    <th>الحالة</th>
                                    <th>الإجراء</th>
                                </tr>
                            </thead>
                            <tbody>
                            @forelse($recentStatements as $st)
                                <tr>
                                    <td class="fw-bold text-primary">{{ $st->bank->name ?? '---' }}</td>
                                    <td>من {{ $st->statement_start_date?->format('Y-m-d') }} إلى {{ $st->statement_end_date?->format('Y-m-d') }}</td>
                                    <td class="font-monospace">{{ number_format($st->opening_balance, 2) }}</td>
                                    <td class="font-monospace fw-bold text-success">{{ number_format($st->closing_balance, 2) }}</td>
                                    <td><span class="badge bg-secondary">{{ $st->lines()->count() }} حركة</span></td>
                                    <td>
                                        <span class="badge bg-{{ $st->status === 'closed' ? 'success' : 'warning text-dark' }}">
                                            {{ $st->status === 'closed' ? 'مقفلة ومعتمدة' : 'مفتوحة وقيد المطابقة' }}
                                        </span>
                                    </td>
                                    <td>
                                        <a href="{{ route('bank_reconciliations.workspace', $st->id) }}" class="btn btn-sm btn-info text-white fw-bold px-2 py-1">
                                            <i class="fas fa-sliders-h me-1"></i> لوحة المطابقة (إدخال / إكسيل)
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-3 text-muted">لا توجد كشوف حسابات مسجلة مؤخراً.</td>
                                </tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- النافذة المنبثقة: إضافة بنك جديد -->
<div class="modal fade" id="createBankModal" tabindex="-1" aria-hidden="true" dir="rtl">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="{{ route('banks.store') }}" method="POST">
                @csrf
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title fw-bold">إضافة حساب بنكي جديد</h5>
                    <button type="button" class="btn-close btn-close-white m-0" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body bg-light">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">اسم البنك *</label>
                            <input type="text" name="name" class="form-control" placeholder="مثال: البنك الأهلي المصري" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">الفرع *</label>
                            <input type="text" name="branch" class="form-control" placeholder="مثال فرع: وسط البلد" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">نوع الحساب *</label>
                            <input type="text" name="account_type" class="form-control" placeholder="جاري / توفير / وديعة لأجل" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">رصيد الحساب الافتتاحي *</label>
                            <input type="number" step="0.01" min="0" name="current_balance" class="form-control fw-bold text-success" value="0" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">رقم الحساب *</label>
                            <input type="text" name="account_number" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">الـ IBAN *</label>
                            <input type="text" name="iban" class="form-control" required>
                        </div>
                        <div class="col-md-12">
                            <label class="form-label fw-bold">الـ Swift Code (اختياري)</label>
                            <input type="text" name="swift_code" class="form-control">
                        </div>

                        <!-- إعداد العائد والفائدة الأولي -->
                        <div class="col-12">
                            <div class="p-3 bg-white rounded border">
                                <h6 class="fw-bold text-primary mb-2"><i class="fas fa-coins me-1"></i> إعداد نسبة العائد / الفائدة التأسيسية (اختياري):</h6>
                                <div class="row g-2">
                                    <div class="col-md-4">
                                        <label class="form-label small fw-bold">نسبة العائد (%)</label>
                                        <input type="number" step="0.01" min="0" max="100" name="initial_return_rate" class="form-control form-control-sm fw-bold text-success" placeholder="0.00">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small fw-bold">دورية صرف العائد</label>
                                        <select name="return_period" class="form-select form-select-sm">
                                            <option value="شهري" selected>شهري</option>
                                            <option value="ربع سنوي">ربع سنوي</option>
                                            <option value="نصف سنوي">نصف سنوي</option>
                                            <option value="سنوي">سنوي</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small fw-bold">تاريخ بدء السريان</label>
                                        <input type="date" name="effective_from" class="form-control form-control-sm" value="{{ now()->format('Y-m-d') }}">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-primary fw-bold">💾 حفظ الحساب البنكي</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- النافذة المنبثقة: إنشاء دفتر شيكات وتوليد الشيكات -->
<div class="modal fade" id="createCheckbookModal" tabindex="-1" aria-hidden="true" dir="rtl">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="{{ route('banks.checkbooks.store') }}" method="POST">
                @csrf
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title fw-bold">فتح دفتر شيكات جديد وتوليد التسلسل</h5>
                    <button type="button" class="btn-close btn-close-white m-0" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body bg-light">
                    <div class="mb-3">
                        <label class="form-label fw-bold">اختر البنك</label>
                        <select name="bank_id" class="form-select" required>
                            <option value="" disabled selected>-- اختر الحساب البنكي --</option>
                            @foreach($banks as $b)
                                <option value="{{ $b->id }}">{{ $b->name }} - فرع {{ $b->branch }} (حساب: {{ $b->account_number }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label fw-bold">رقم أول شيك (بداية المسلسل)</label>
                            <input type="text" name="start_check_number" id="start_check_input" class="form-control fw-bold" placeholder="مثال: 1001" required oninput="updateChecksCount()">
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-bold">رقم آخر شيك (نهاية المسلسل)</label>
                            <input type="text" name="end_check_number" id="end_check_input" class="form-control fw-bold" placeholder="مثال: 1050" required oninput="updateChecksCount()">
                        </div>
                    </div>

                    <!-- عنصر عرض عدد الشيكات ديناميكياً -->
                    <div class="mb-3 text-center">
                        <div class="p-2 rounded bg-white border">
                            <span class="text-secondary fw-bold">إجمالي عدد الشيكات التي سيتم إضافتها: </span>
                            <span id="calculated_checks_count" class="badge bg-primary fs-6 px-3 py-1">0 شيك</span>
                        </div>
                    </div>

                    <div class="alert alert-info mb-0">
                        <small>ℹ️ سيقوم النظام آلياً بتوليد كافة أرقام الشيكات الواقعة بين البداية والنهاية، والتحقق من عدم تكرارها لتكون جاهزة للاستخدام في القروض والمزايا.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-success fw-bold">⚙️ توليد وتسجيل الدفتر</button>
                </div>
                <a href="{{ route('banks.export.all') }}" class="btn btn-outline-primary fw-bold">
    📊 تفريغ وعرض كافة البيانات
</a>
            </form>
        </div>
</div>

<!-- نوافذ سجل العائد الدوري للبنوك (تم وضعها بالمستوى الرئيسي لمنع أي تداخل) -->
@foreach($banks as $bank)
<div class="modal fade text-start" id="bankReturnRateModal{{ $bank->id }}" tabindex="-1" aria-hidden="true" dir="rtl">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold"><i class="fas fa-percentage me-2"></i>سجل العائد الدوري والفائدة: {{ $bank->name }} ({{ $bank->account_number }})</h5>
                <button type="button" class="btn-close btn-close-white m-0" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body bg-light">
                <!-- جدول السجل التاريخي -->
                <h6 class="fw-bold text-dark mb-2"><i class="fas fa-list me-1"></i> التغيرات التاريخية لنسبة الفائدة والعائد:</h6>
                <div class="table-responsive bg-white rounded border mb-4">
                    <table class="table table-sm table-bordered text-center align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>نسبة العائد %</th>
                                <th>دورية الصرف</th>
                                <th>تاريخ بدء السريان</th>
                                <th>تاريخ الانتهاء</th>
                                <th>ملاحظات والبيان</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($bank->returnRates as $rateItem)
                            <tr>
                                <td class="fw-bold text-success fs-6">{{ $rateItem->rate }}%</td>
                                <td><span class="badge bg-secondary">{{ $rateItem->return_period }}</span></td>
                                <td class="font-monospace">{{ $rateItem->effective_from->format('Y-m-d') }}</td>
                                <td class="font-monospace">{{ $rateItem->effective_to ? $rateItem->effective_to->format('Y-m-d') : 'سارٍ حتى تاريخه' }}</td>
                                <td class="small text-start ps-2">{{ $rateItem->notes ?? '---' }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="text-muted py-3">لا توجد نسب عائد مسجلة لهذا الحساب حتى الآن.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- نموذج إضافة نسبة عائد جديدة -->
                <div class="card border border-primary border-opacity-25 shadow-none">
                    <div class="card-header bg-primary bg-opacity-10 fw-bold text-primary py-2">
                        <i class="fas fa-plus-circle me-1"></i> تسجيل نسبة عائد / فائدة جديدة
                    </div>
                    <div class="card-body bg-white">
                        <form action="{{ route('banks.return_rates.store', $bank->id) }}" method="POST">
                            @csrf
                            <div class="row g-2">
                                <div class="col-md-4">
                                    <label class="form-label small fw-bold">نسبة العائد (%) *</label>
                                    <input type="number" step="0.01" min="0" max="100" name="rate" class="form-control form-control-sm fw-bold text-success" placeholder="مثال: 19.50" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-bold">دورية الصرف *</label>
                                    <select name="return_period" class="form-select form-select-sm" required>
                                        <option value="شهري" selected>شهري</option>
                                        <option value="ربع سنوي">ربع سنوي</option>
                                        <option value="نصف سنوي">نصف سنوي</option>
                                        <option value="سنوي">سنوي</option>
                                        <option value="تراكمي عند الاستحقاق">تراكمي عند الاستحقاق</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-bold">تاريخ بدء السريان *</label>
                                    <input type="date" name="effective_from" class="form-control form-control-sm" value="{{ now()->format('Y-m-d') }}" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold">تاريخ انتهاء السريان (اختياري)</label>
                                    <input type="date" name="effective_to" class="form-control form-control-sm">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold">بيان / سبب التعديل</label>
                                    <input type="text" name="notes" class="form-control form-control-sm" placeholder="مثال: قرار لجنة السياسة النقدية أو تجديد الوديعة">
                                </div>
                                <div class="col-12 text-end mt-3">
                                    <button type="submit" class="btn btn-success btn-sm fw-bold px-4">
                                        <i class="fas fa-save me-1"></i> حفظ نسبة العائد
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endforeach

<script>
    function updateChecksCount() {
        const startVal = document.getElementById('start_check_input').value.trim();
        const endVal = document.getElementById('end_check_input').value.trim();
        const badge = document.getElementById('calculated_checks_count');

        const start = parseInt(startVal);
        const end = parseInt(endVal);

        if (!isNaN(start) && !isNaN(end) && end >= start) {
            const total = (end - start) + 1;
            badge.innerText = total + ' شيك';
            badge.className = 'badge bg-success fs-6 px-3 py-1';
        } else if (!isNaN(start) && !isNaN(end) && end < start) {
            badge.innerText = 'رقم النهاية أقل من البداية!';
            badge.className = 'badge bg-danger fs-6 px-3 py-1';
        } else {
            badge.innerText = '0 شيك';
            badge.className = 'badge bg-primary fs-6 px-3 py-1';
        }
    }
</script>
@endsection