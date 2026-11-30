@extends('layouts.app')

@section('content')
<div class="container-fluid px-4 py-3" dir="rtl">
    <!-- Header -->
    <div class="mb-4 border-bottom pb-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h2 class="fw-bold text-dark mb-1">📋 كشف مراجعة وتدقيق استقطاعات شهر {{ $month }}/{{ $year }}</h2>
            <p class="text-muted mb-0">المرحلة الأولى والثانية: مطابقة الخصومات الواردة بالكشف مع التزامات الدفاتر، وفحص الفروق وحالات غير المشتركين قبل الترحيل المالي.</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('payroll_reconciliation.index') }}" class="btn btn-outline-secondary fw-bold shadow-sm">
                <i class="fas fa-undo me-1"></i> إلغاء والعودة للرئيسية
            </a>
            <button onclick="window.print()" class="btn btn-dark fw-bold shadow-sm">
                🖨️ طباعة تقرير المراجعة والتدقيق (A4)
            </button>
        </div>
    </div>

    <!-- Stepper (المسار المتتابع الموحد - 4 مراحل) -->
    <div class="card shadow-sm border-0 mb-4 bg-white">
        <div class="card-body py-3">
            <div class="row text-center g-2 align-items-center">
                <div class="col-md-3">
                    <div class="p-2 rounded bg-primary text-white fw-bold shadow-sm d-flex align-items-center justify-content-center gap-2">
                        <span class="badge bg-white text-primary rounded-pill fs-6">1</span>
                        <span>1. المراجعة والتدقيق المالي</span>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="p-2 rounded bg-light text-success fw-bold border border-success d-flex align-items-center justify-content-center gap-2">
                        <span class="badge bg-success text-white rounded-pill fs-6"><i class="fas fa-check"></i></span>
                        <span>2. الاعتماد والمصادقة</span>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="p-2 rounded bg-light text-primary fw-bold border border-primary d-flex align-items-center justify-content-center gap-2">
                        <span class="badge bg-primary text-white rounded-pill fs-6">3</span>
                        <span>3. تسجيل سند التحصيل والإيداع</span>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="p-2 rounded bg-light text-muted fw-bold border d-flex align-items-center justify-content-center gap-2">
                        <span class="badge bg-secondary text-white rounded-pill fs-6">4</span>
                        <span>4. الحزمة الشاملة والقيود</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- بطاقة تفاصيل الملف المرفوع والبند المحدد -->
    <div class="card shadow-sm border-0 mb-4 bg-light">
        <div class="card-body py-2 px-3">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="d-flex gap-3 align-items-center flex-wrap">
                    <span class="badge bg-dark fs-6">شهر {{ $month }} / {{ $year }}</span>
                    <span class="badge bg-primary fs-6">
                        @if($stream == 'subscriptions')
                            📑 اشتراكات فقط: {{ $selectedType ? $selectedType->name : 'كافة الاشتراكات' }}
                            {{ $selectedDetail ? "({$selectedDetail->name})" : '' }}
                        @elseif($stream == 'loans')
                            💰 أقساط قروض وسلف الأعضاء
                        @else
                            🌟 كافة الاستحقاقات (اشتراكات + قروض)
                        @endif
                    </span>
                    @if(!empty($paymentReference))
                        <span class="badge bg-secondary fs-6"><i class="fas fa-receipt me-1"></i> أمر دفع / توريد: {{ $paymentReference }}</span>
                    @endif
                </div>
                <div class="text-muted small">
                    إجمالي السجلات المطابقة: <strong>{{ count($reconciliationData) }}</strong> عضو | غير مسجلين: <strong>{{ count($unidentifiedRows) }}</strong>
                </div>
            </div>
        </div>
    </div>

    <!-- بطاقات الإحصائيات المالية (KPIs) -->
    <div class="row mb-4 text-center g-3">
        <div class="col-md-3">
            <div class="card bg-dark text-white border-0 shadow-sm p-3">
                <h6 class="small opacity-75 mb-1">إجمالي المطلوب المستحق</h6>
                <h3 class="fw-bold mb-0">{{ number_format($summary['total_expected'], 2) }}</h3>
                <small class="opacity-50">وفقاً لسجلات دفاتر الصندوق</small>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-success text-white border-0 shadow-sm p-3">
                <h6 class="small opacity-75 mb-1">إجمالي المخصوم الفعلي بالكشف</h6>
                <h3 class="fw-bold mb-0">{{ number_format($summary['total_actual'], 2) }}</h3>
                <small class="opacity-75">{{ $summary['match_count'] }} حالة مطابقة تامة</small>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-danger text-white border-0 shadow-sm p-3">
                <h6 class="small opacity-75 mb-1">إجمالي العجز (نقص التوريد - حساب 1205)</h6>
                <h3 class="fw-bold mb-0">{{ number_format($summary['total_deficit'], 2) }}</h3>
                <small class="opacity-75">لعدد {{ $summary['deficit_count'] }} عضو به نقص</small>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-warning text-dark border-0 shadow-sm p-3">
                <h6 class="small opacity-75 mb-1">إجمالي الزيادة والأمانات (حساب 2205)</h6>
                <h3 class="fw-bold mb-0">{{ number_format($summary['total_surplus'] + $summary['unidentified_amount'], 2) }}</h3>
                <small class="opacity-75">{{ $summary['surplus_count'] }} زيادة + {{ $summary['unidentified_count'] }} غير أعضاء</small>
            </div>
        </div>
    </div>

    <!-- المرحلة 3: بطاقة استكمال بيانات الإيداع وتسجيل سند التحصيل الآن -->
    <div class="card shadow-sm border-primary border-2 mb-4 bg-white">
        <div class="card-header bg-primary text-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h5 class="fw-bold mb-0">
                    <i class="fas fa-money-check-alt me-2"></i> المرحلة 3: تسجيل سند التحصيل والإيداع البنكي
                </h5>
                <small class="text-white-50">استكمال بيانات التوريد لحساب الصندوق البنكي وإصدار سند القبض وترحيل قيد اليومية المزدوج فوراً</small>
            </div>
            <span class="badge bg-white text-primary fs-6 font-monospace">المبلغ المورد: {{ number_format(($summary['total_actual'] ?? 0) + ($summary['unidentified_amount'] ?? 0), 2) }} ج.م</span>
        </div>
        <div class="card-body p-4 bg-light">
            <form action="{{ route('payroll_reconciliation.commit') }}" method="POST" id="formCommitPayroll">
                @csrf
                <input type="hidden" name="cache_key" value="{{ $cacheKey }}">
                <input type="hidden" name="return_to_dossier" value="1">

                <div class="row g-3 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label fw-bold text-dark">
                            <i class="fas fa-university text-primary me-1"></i> الحساب البنكي المودع به التحصيل <span class="text-danger">*</span>
                        </label>
                        <select name="bank_id" class="form-select form-select-lg fw-bold" required>
                            @foreach($banks ?? [] as $b)
                                <option value="{{ $b->id }}" {{ $loop->first ? 'selected' : '' }}>
                                    {{ $b->name }} {{ $b->account_number ? "({$b->account_number})" : '' }}
                                </option>
                            @endforeach
                            @if(empty($banks) || count($banks) === 0)
                                <option value="" selected>حساب البنك الرئيسي للصندوق (1101)</option>
                            @endif
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-bold text-dark">
                            <i class="fas fa-calendar-day text-primary me-1"></i> تاريخ التوريد / الإيداع <span class="text-danger">*</span>
                        </label>
                        <input type="date" name="deposit_date" class="form-control form-control-lg font-monospace fw-bold" value="{{ date('Y-m-d') }}" required>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label fw-bold text-dark">
                            <i class="fas fa-receipt text-primary me-1"></i> أمر الدفع / الشيك
                        </label>
                        <input type="text" name="payment_reference" class="form-control form-control-lg font-monospace" value="{{ $paymentReference ?? '' }}" placeholder="أمر دفع / شيك">
                    </div>

                    <div class="col-md-3">
                        <button type="submit" class="btn btn-success btn-lg fw-bold w-100 shadow-sm py-2 fs-6" onclick="return confirm('تأكيد تسجيل سند التحصيل والإيداع؟ سيتم إصدار سند القبض وترحيل قيد اليومية المزدوج فوراً والانتقال للحزمة الشاملة.')">
                            💳 تسجيل سند التحصيل والإيداع الآن
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- تنبيه للأشخاص غير المسجلين / غير الأعضاء إن وجدوا -->
    @if(!empty($unidentifiedRows) && count($unidentifiedRows) > 0)
        <div class="card border-warning shadow-sm mb-4">
            <div class="card-header bg-warning bg-opacity-25 text-dark fw-bold d-flex justify-content-between align-items-center">
                <span>
                    <i class="fas fa-exclamation-triangle text-warning me-2"></i>
                    تنبيه رقابي: تم اكتشاف عدد ({{ count($unidentifiedRows) }}) أشخاص غير مسجلين بعضوية الصندوق واردين بالكشف
                </span>
                <span class="badge bg-warning text-dark fs-6">{{ number_format($summary['unidentified_amount'], 2) }} ج.م</span>
            </div>
            <div class="card-body">
                <p class="small text-muted mb-2">
                    المبالغ المستقطعة من هؤلاء الأشخاص واردة بالخطأ في كشف المرتبات أو تخص موظفين غير منضمين للصندوق.
                    <strong>المعالجة المحاسبية الآلية:</strong> سيتم توريد هذه المبالغ دائنة لحساب <code class="text-dark fw-bold">2205 (أمانات ومبالغ دائنة تحت التسوية)</code> لردها أو تسويتها مع جهة الصرف لاحقاً.
                </p>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered text-center align-middle mb-0 bg-white">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>الرقم القومي بالكشف</th>
                                <th>كود الموظف</th>
                                <th>الاسم الوارد</th>
                                <th>المبلغ المخصوم (ج.م)</th>
                                <th>الموقف</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($unidentifiedRows as $uIdx => $uRow)
                                <tr>
                                    <td>{{ $uIdx + 1 }}</td>
                                    <td class="font-monospace fw-bold">{{ $uRow['national_id'] ?: '---' }}</td>
                                    <td>{{ $uRow['employee_id'] ?: '---' }}</td>
                                    <td class="text-start">{{ $uRow['name'] }}</td>
                                    <td class="fw-bold text-dark">{{ number_format($uRow['amount'], 2) }}</td>
                                    <td><span class="badge bg-warning text-dark">يُرحل لحساب الأمانات (2205)</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    <!-- شريط الفلترة السريعة والبحث للأعضاء المسجلين -->
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div class="btn-group shadow-sm" role="group">
            <button type="button" class="btn btn-outline-secondary active fw-bold filter-btn" data-filter="all">الكل ({{ count($reconciliationData) }})</button>
            <button type="button" class="btn btn-outline-danger fw-bold filter-btn" data-filter="deficit">🚨 العجز فقط ({{ $summary['deficit_count'] }})</button>
            <button type="button" class="btn btn-outline-warning text-dark fw-bold filter-btn" data-filter="surplus">⚠️ الزيادة فقط ({{ $summary['surplus_count'] }})</button>
            <button type="button" class="btn btn-outline-success fw-bold filter-btn" data-filter="match">✅ المطابق فقط ({{ $summary['match_count'] }})</button>
        </div>
        <div class="col-md-4">
            <input type="text" id="previewSearch" class="form-control" placeholder="بحث سريع في الكشف (بالاسم، الرقم القومي)...">
        </div>
    </div>

    <!-- جدول التفاصيل والمطابقة -->
    <div class="card shadow-sm border-0">
        <div class="card-body p-0 table-responsive">
            <table class="table table-bordered table-hover align-middle text-center mb-0" id="previewTable">
                <thead class="table-dark">
                    <tr>
                        <th style="width: 40px;">#</th>
                        <th class="text-start">اسم العضو / الرقم القومي</th>
                        <th>جهة العمل</th>
                        <th>الحالة الوظيفية</th>
                        
                        @if($stream !== 'loans')
                            <th>مطلوب (اشتراك)</th>
                        @endif

                        @if($stream !== 'subscriptions')
                            <th>مطلوب (قرض)</th>
                        @endif

                        <th class="bg-primary text-white">إجمالي المطلوب</th>
                        <th class="bg-success text-white">المخصوم الفعلي</th>
                        <th>الفرق (التسوية)</th>
                        <th>الموقف</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($reconciliationData as $index => $row)
                    <tr data-status="{{ $row['status'] }}">
                        <td>{{ $index + 1 }}</td>
                        <td class="fw-bold text-start">
                            <a href="{{ route('members.statement', $row['member_id']) }}" target="_blank" class="text-decoration-none text-dark">
                                {{ $row['member_name'] }}
                            </a>
                            <div class="small text-muted font-monospace">
                                {{ $row['national_id'] ?? ($row['employee_id'] ?? '---') }}
                            </div>
                        </td>
                        <td><span class="badge bg-light text-dark border">{{ $row['department'] ?? 'عام' }}</span></td>
                        <td>
                            @if(!empty($row['is_seconded']))
                                <span class="badge bg-warning text-dark border">🏖️ إجازة / إعارة</span>
                            @else
                                <span class="badge bg-light text-muted">على رأس العمل</span>
                            @endif
                        </td>

                        @if($stream !== 'loans')
                            <td>{{ number_format($row['sub_amount'], 2) }}</td>
                        @endif

                        @if($stream !== 'subscriptions')
                            <td>{{ number_format($row['loan_principal'] + $row['loan_interest'] + ($row['loan_penalty'] ?? 0), 2) }}</td>
                        @endif

                        <td class="fw-bold text-primary bg-light">{{ number_format($row['expected_total'], 2) }}</td>
                        <td class="fw-bold text-success bg-light">{{ number_format($row['actual_deducted'], 2) }}</td>
                        <td class="fw-bold" dir="ltr">
                            @if($row['diff'] < -0.001)
                                <span class="text-danger">{{ number_format($row['diff'], 2) }}</span>
                            @elseif($row['diff'] > 0.001)
                                <span class="text-warning">+{{ number_format($row['diff'], 2) }}</span>
                            @else
                                <span class="text-muted">0.00</span>
                            @endif
                        </td>
                        <td>
                            @if($row['status'] == 'match')
                                <span class="badge bg-success">✅ مطابق</span>
                            @elseif($row['status'] == 'deficit')
                                <span class="badge bg-danger">🚨 عجز (نقص)</span>
                            @else
                                <span class="badge bg-warning text-dark">⚠️ زيادة مخصومة</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="10" class="py-5 text-muted">لا توجد سجلات مطابقة في هذا الملف.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    // Live Search
    document.getElementById('previewSearch')?.addEventListener('keyup', function() {
        const val = this.value.toLowerCase();
        const rows = document.querySelectorAll('#previewTable tbody tr');
        rows.forEach(r => {
            r.style.display = r.innerText.toLowerCase().includes(val) ? '' : 'none';
        });
    });

    // Quick Status Filter
    document.querySelectorAll('.filter-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            const filter = this.dataset.filter;
            const rows = document.querySelectorAll('#previewTable tbody tr');
            rows.forEach(r => {
                if (filter === 'all' || r.dataset.status === filter) {
                    r.style.display = '';
                } else {
                    r.style.display = 'none';
                }
            });
        });
    });
</script>
@endsection