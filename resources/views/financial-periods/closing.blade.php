@extends('layouts.app')

@section('content')
<div class="container-fluid px-3 mt-3" dir="rtl">
    
    <!-- الترويسة الرئيسية -->
    <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2">
        <div>
            <h4 class="fw-bold text-dark mb-1">
                <i class="fas fa-lock text-danger me-2"></i>معالج إقفال السنة المالية: {{ $period->year }}
            </h4>
            <small class="text-muted">
                الفترة من: <strong>{{ $startDate }}</strong> إلى: <strong>{{ $endDate }}</strong> | 
                الحالة: <span class="badge {{ $period->status == 'closed' ? 'bg-danger' : 'bg-success' }}">{{ $period->status == 'closed' ? 'مقفل ومعتمد' : 'مفتوح للعمليات' }}</span>
            </small>
        </div>
        <div class="d-flex gap-2">
            @if($period->status === 'closed')
                <a href="{{ route('financial-periods.dossier', $period->id) }}" class="btn btn-sm btn-primary fw-bold px-3 shadow-sm">
                    <i class="fas fa-file-invoice-dollar me-1"></i> 📑 عرض وطباعة الحزمة المالية الشاملة (Dossier)
                </a>
            @endif
            <a href="{{ route('financial-periods.index') }}" class="btn btn-sm btn-secondary fw-bold px-3">
                ← قائمة الفترات المالية
            </a>
        </div>
    </div>

    @if(session('success')) <div class="alert alert-success py-2 fw-bold shadow-sm">{{ session('success') }}</div> @endif
    @if(session('error')) <div class="alert alert-danger py-2 fw-bold shadow-sm">{{ session('error') }}</div> @endif

    <!-- ========================================================================= -->
    <!-- شريط المراحل الأربع المتتالية لدورة الإقفال المالي والميزانية العمومية -->
    <!-- ========================================================================= -->
    <div class="card border-0 shadow-sm mb-4 bg-light">
        <div class="card-body p-3">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="fw-bold text-dark small">
                    <i class="fas fa-stream text-primary me-1"></i> مسار الإقفال المالي السنوي المتتابع (الميزانية العمومية والحسابات الختامية):
                </span>
                <span class="badge {{ $period->status === 'closed' ? 'bg-success' : 'bg-primary' }} px-3 py-1">
                    {{ $period->status === 'closed' ? '✓ تم إكمال دورة الإقفال السنوية بنجاح' : '⏳ جاري تنفيذ مراحل الإقفال السنوي' }}
                </span>
            </div>
            <div class="row g-2 text-center">
                <!-- المرحلة 1: المراجعة والتدقيق -->
                <div class="col-md-3">
                    <div class="p-2 rounded border bg-white shadow-sm border-2 border-success h-100 d-flex flex-column justify-content-between">
                        <div>
                            <span class="badge bg-success mb-1">المرحلة 1</span>
                            <div class="fw-bold text-dark small">المراجعة والتدقيق المالي</div>
                            <small class="text-muted d-block mt-1">فحص الحسابات وتوازن ميزان المراجعة</small>
                        </div>
                        <div class="mt-2 d-flex gap-1 justify-content-center">
                            <a href="{{ route('reports.trial_balance', ['start_date' => $startDate, 'end_date' => $endDate]) }}" target="_blank" class="btn btn-xs btn-outline-primary py-1 px-2 fw-bold" style="font-size: 0.76rem;" title="استعراض ميزان المراجعة">
                                <i class="fas fa-balance-scale me-1"></i> ميزان المراجعة
                            </a>
                            <a href="{{ route('reports.balance_sheet', ['as_of' => $endDate]) }}" target="_blank" class="btn btn-xs btn-outline-info py-1 px-2 fw-bold" style="font-size: 0.76rem;" title="استعراض الميزانية العمومية">
                                <i class="fas fa-landmark me-1"></i> الميزانية
                            </a>
                        </div>
                    </div>
                </div>

                <!-- المرحلة 2: الاعتماد المالي -->
                <div class="col-md-3">
                    <div class="p-2 rounded border bg-white shadow-sm border-2 {{ $period->status === 'closed' ? 'border-success' : 'border-primary' }} h-100 d-flex flex-column justify-content-between">
                        <div>
                            <span class="badge {{ $period->status === 'closed' ? 'bg-success' : 'bg-primary' }} mb-1">المرحلة 2</span>
                            <div class="fw-bold text-dark small">الاعتماد المالي والرقابي</div>
                            <small class="text-muted d-block mt-1">مصادقة اللجنة ومجلس الإدارة</small>
                        </div>
                        <div class="mt-2">
                            <span class="badge bg-success bg-opacity-10 text-success border border-success w-100 py-1" style="font-size: 0.78rem;">
                                <i class="fas fa-shield-alt me-1"></i> تم التحقق من توازن الأرصدة
                            </span>
                        </div>
                    </div>
                </div>

                <!-- المرحلة 3: تنفيذ الإقفال وترحيل الحسابات الختامية -->
                <div class="col-md-3">
                    <div class="p-2 rounded border bg-white shadow-sm border-2 {{ $period->status === 'closed' ? 'border-success' : 'border-danger' }} h-100 d-flex flex-column justify-content-between">
                        <div>
                            <span class="badge {{ $period->status === 'closed' ? 'bg-success' : 'bg-danger' }} mb-1">المرحلة 3</span>
                            <div class="fw-bold text-dark small">تنفيذ الإقفال السنوي</div>
                            <small class="text-muted d-block mt-1">توليد قيد الإقفال وقيد الافتتاح</small>
                        </div>
                        <div class="mt-2">
                            @if($period->status === 'closed')
                                <span class="badge bg-success w-100 py-1" style="font-size: 0.78rem;">
                                    <i class="fas fa-check-circle me-1"></i> تم إقفال الدفاتر رسمياً
                                </span>
                            @else
                                <a href="#closing_form_card" class="btn btn-xs btn-danger w-100 fw-bold py-1" style="font-size: 0.78rem;">
                                    <i class="fas fa-arrow-down me-1"></i> تنفيذ الإقفال الآن
                                </a>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- المرحلة 4: الحزمة المالية الشاملة والقيود المحاسبية -->
                <div class="col-md-3">
                    <div class="p-2 rounded border bg-white shadow-sm border-2 {{ $period->status === 'closed' ? 'border-primary' : 'border-secondary' }} h-100 d-flex flex-column justify-content-between">
                        <div>
                            <span class="badge {{ $period->status === 'closed' ? 'bg-primary' : 'bg-secondary' }} mb-1">المرحلة 4</span>
                            <div class="fw-bold text-dark small">الحزمة المالية الشاملة والقيود</div>
                            <small class="text-muted d-block mt-1">الميزانية + ميزان المراجعة + القيد المزدوج</small>
                        </div>
                        <div class="mt-2">
                            @if($period->status === 'closed')
                                <a href="{{ route('financial-periods.dossier', $period->id) }}" class="btn btn-xs btn-primary w-100 fw-bold py-1" style="font-size: 0.78rem;">
                                    <i class="fas fa-print me-1"></i> 📑 طباعة الحزمة كاملة (A4)
                                </a>
                            @else
                                <span class="badge bg-secondary opacity-75 w-100 py-1" style="font-size: 0.78rem;">
                                    متاحة فور تنفيذ الإقفال
                                </span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- بطاقات التدقيق قبل الإقفال -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm p-3 bg-white border-start border-success border-4">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <small class="text-muted fw-bold d-block">إجمالي إيرادات وعوائد الفترة</small>
                        <h4 class="fw-bold text-success mb-0 mt-1">{{ number_format($totalRevenues, 2) }} ج.م</h4>
                    </div>
                    <div class="fs-1 text-success opacity-25"><i class="fas fa-hand-holding-usd"></i></div>
                </div>
                <small class="text-muted mt-2 d-block">إجمالي الحسابات الدائنة بالدفاتر (كود 4) المقفلة في الفائض</small>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm p-3 bg-white border-start border-danger border-4">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <small class="text-muted fw-bold d-block">إجمالي مصروفات وأعباء الفترة</small>
                        <h4 class="fw-bold text-danger mb-0 mt-1">{{ number_format($totalExpenses, 2) }} ج.م</h4>
                    </div>
                    <div class="fs-1 text-danger opacity-25"><i class="fas fa-receipt"></i></div>
                </div>
                <small class="text-muted mt-2 d-block">إجمالي الحسابات المدينة بالدفاتر (كود 5) المقفلة في الفائض</small>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm p-3 bg-white border-start {{ $netResult >= 0 ? 'border-primary' : 'border-warning' }} border-4">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <small class="text-muted fw-bold d-block">صافي نتيجة النشاط السنوي</small>
                        <h4 class="fw-bold {{ $netResult >= 0 ? 'text-primary' : 'text-danger' }} mb-0 mt-1">
                            {{ number_format(abs($netResult), 2) }} ج.م 
                            <span class="fs-6 fw-normal">({{ $netResult >= 0 ? 'صافي فائض' : 'صافي عجز' }})</span>
                        </h4>
                    </div>
                    <div class="fs-1 {{ $netResult >= 0 ? 'text-primary' : 'text-warning' }} opacity-25"><i class="fas fa-chart-line"></i></div>
                </div>
                <small class="text-muted mt-2 d-block">المبلغ المرحل إلى حساب الاحتياطي العام / الفائض المتراكم</small>
            </div>
        </div>
    </div>

    <!-- جدول بيان الحسابات التي ستُقفل -->
    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header bg-success text-white fw-bold py-2 small d-flex justify-content-between align-items-center">
                    <span><i class="fas fa-arrow-down me-1"></i> الإيرادات التي سيتم تصفيرها في قيد الإقفال ({{ count($revenuesData) }})</span>
                    <span class="badge bg-light text-dark font-monospace">{{ number_format($totalRevenues, 2) }} ج.م</span>
                </div>
                <div class="card-body p-0">
                    <table class="table table-bordered table-striped table-sm mb-0 align-middle" style="font-size: 0.86rem;">
                        <thead class="table-light">
                            <tr>
                                <th>كود الحساب</th>
                                <th>اسم الحساب</th>
                                <th class="text-end">الرصيد الدفتري</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($revenuesData as $r)
                            <tr>
                                <td class="font-monospace fw-bold">{{ $r['account']->code }}</td>
                                <td>{{ $r['account']->name }}</td>
                                <td class="text-end text-success fw-bold font-monospace">{{ number_format($r['balance'], 2) }}</td>
                            </tr>
                            @empty
                            <tr><td colspan="3" class="text-center py-3 text-muted">لا توجد إيرادات مسجلة للإقفال.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header bg-danger text-white fw-bold py-2 small d-flex justify-content-between align-items-center">
                    <span><i class="fas fa-arrow-up me-1"></i> المصروفات التي سيتم تصفيرها في قيد الإقفال ({{ count($expensesData) }})</span>
                    <span class="badge bg-light text-dark font-monospace">{{ number_format($totalExpenses, 2) }} ج.م</span>
                </div>
                <div class="card-body p-0">
                    <table class="table table-bordered table-striped table-sm mb-0 align-middle" style="font-size: 0.86rem;">
                        <thead class="table-light">
                            <tr>
                                <th>كود الحساب</th>
                                <th>اسم الحساب</th>
                                <th class="text-end">الرصيد الدفتري</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($expensesData as $e)
                            <tr>
                                <td class="font-monospace fw-bold">{{ $e['account']->code }}</td>
                                <td>{{ $e['account']->name }}</td>
                                <td class="text-end text-danger fw-bold font-monospace">{{ number_format($e['balance'], 2) }}</td>
                            </tr>
                            @empty
                            <tr><td colspan="3" class="text-center py-3 text-muted">لا توجد مصروفات مسجلة للإقفال.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- بطاقة اتخاذ قرار الإقفال السنوي (المرحلة 3) -->
    @if($period->status !== 'closed')
        <div class="card shadow-sm border-0 bg-white mb-4 border-start border-danger border-4" id="closing_form_card">
            <div class="card-header bg-dark text-white fw-bold py-3 d-flex justify-content-between align-items-center">
                <span><i class="fas fa-cog me-2"></i>المرحلة 3: إعدادات وتنفيذ الإقفال السنوي وترحيل الأرصدة بالدفاتر</span>
                <span class="badge bg-danger px-3 py-1">إجراء محاسبي نهائي ملزم</span>
            </div>
            <div class="card-body p-4">
                <form action="{{ route('financial-periods.execute-closing', $period->id) }}" method="POST" onsubmit="return confirm('تأكيد تنفيذ الإقفال المالي النهائي وترحيل الأرصدة وتوليد قيود الحسابات الختامية للسنة المالية؟');">
                    @csrf
                    <input type="hidden" name="return_to_dossier" value="1">

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold small text-dark">حساب ترحيل فائض / عجز النشاط (حقوق الملكية)</label>
                            <select name="retained_earnings_account_id" class="form-select fw-bold" required>
                                @foreach($equityAccounts as $eq)
                                    <option value="{{ $eq->id }}" {{ str_contains($eq->name, 'فائض') || str_contains($eq->name, 'أرباح') ? 'selected' : '' }}>
                                        {{ $eq->code }} - {{ $eq->name }}
                                    </option>
                                @endforeach
                            </select>
                            <small class="text-muted">الحساب الذي سيتلقى الفائض الصافي لزيادة الاحتياطي العام أو استيعاب العجز.</small>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold small text-dark">تاريخ تسجيل قيد الإقفال</label>
                            <input type="date" name="closing_date" class="form-control fw-bold" value="{{ $endDate }}" required>
                            <small class="text-muted">عادة ما يكون اليوم الأخير من السنة المالية المنتهية ({{ $endDate }}).</small>
                        </div>
                    </div>

                    @if($nextPeriod)
                        <div class="form-check form-switch mb-4 p-3 bg-light border rounded">
                            <input class="form-check-input ms-2 me-0" type="checkbox" name="generate_opening_entry" value="1" id="genOpen" checked>
                            <label class="form-check-label fw-bold text-dark me-4" for="genOpen">
                                توليد قيد افتتاحي آلياً في أول يوم من السنة المالية التالية ({{ $nextPeriod->year }}) بتاريخ {{ $nextPeriod->starts_at ?? $nextPeriod->start_date }}
                            </label>
                            <div class="small text-muted me-4 mt-1">سيقوم النظام بنقل كافة أرصدة الأصول والخصوم وحقوق الملكية للعام الجديد بقيد متوازن تلقائياً (JV-OPN-{{ $nextPeriod->year }}).</div>
                        </div>
                    @else
                        <div class="alert alert-warning py-2 small mb-3 border-0">
                            <i class="fas fa-exclamation-triangle me-1"></i> تنبيه: لم يتم العثور على سنة مالية تالية مسجلة. سيتم إقفال السنة الحالية فقط وترحيل الفائض، ويمكن توليد القيد الافتتاحي لاحقاً بعد فتح السنة الجديدة.
                        </div>
                    @endif

                    <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                        <div class="small text-muted">
                            <i class="fas fa-info-circle me-1"></i>
                            الضغط على هذا الزر سيقوم فوراً بإقفال السنة المالية، وتوليد القيود المزدوجة المتوازنة، والانتقال تلقائياً إلى <strong>الحزمة المالية الشاملة (Dossier)</strong>.
                        </div>

                        <!-- لا يظهر هذا الزر إلا لمن يملك صلاحية إقفال الفترات المالية أو مدير النظام -->
                        @can('financial_period.close')
                            <button type="submit" class="btn btn-danger btn-lg fw-bold px-4 shadow">
                                <i class="fas fa-lock me-2"></i>💳 تنفيذ الإقفال وترحيل قيود الحسابات الختامية الآن
                            </button>
                        @else
                            <button type="button" class="btn btn-secondary btn-lg fw-bold px-4 disabled" title="يتطلب صلاحية المدير المالي">
                                <i class="fas fa-lock me-2"></i> الإقفال السنوي مقتصر على المدير المالي
                            </button>
                        @endcan
                    </div>
                </form>
            </div>
        </div>
    @else
        <!-- بطاقة السنة المقفلة بنجاح -->
        <div class="card shadow-sm border-0 bg-white mb-4 border-start border-success border-4">
            <div class="card-header bg-success text-white fw-bold py-3 d-flex justify-content-between align-items-center">
                <span><i class="fas fa-check-circle me-2"></i>تم إقفال واعتماد السنة المالية {{ $period->year }} رسمياً</span>
                <span class="badge bg-light text-dark">مقفلة بالدفاتر</span>
            </div>
            <div class="card-body p-4 text-center">
                <h5 class="fw-bold text-success mb-2">
                    <i class="fas fa-certificate me-2"></i>الحسابات الختامية وقيود الإقفال معتمدة ومرحلة
                </h5>
                <p class="text-muted mb-4">
                    تم تصفير الحسابات الاسمية (الإيرادات والمصروفات) وترحيل صافي نتيجة النشاط بحساب الفائض المتراكم. الدفاتر الآن في وضع القراءة فقط.
                </p>

                <div class="d-flex justify-content-center gap-3 flex-wrap">
                    <a href="{{ route('financial-periods.dossier', $period->id) }}" class="btn btn-primary btn-lg fw-bold px-4 shadow">
                        <i class="fas fa-print me-2"></i>📑 عرض وطباعة الحزمة المالية الشاملة للميزانية والقيود الختامية (Dossier)
                    </a>

                    @if($closingEntry)
                        <a href="{{ route('journal_entries.show', $closingEntry->id) }}" class="btn btn-outline-dark fw-bold px-3">
                            <i class="fas fa-book me-1"></i> قيد الإقفال السنوي ({{ $closingEntry->entry_number }})
                        </a>
                    @endif

                    @if($openingEntry)
                        <a href="{{ route('journal_entries.show', $openingEntry->id) }}" class="btn btn-outline-info fw-bold px-3">
                            <i class="fas fa-book-open me-1"></i> قيد افتتاح السنة الجديدة ({{ $openingEntry->entry_number }})
                        </a>
                    @endif
                </div>

                @can('financial_period.reopen')
                    <div class="mt-4 pt-3 border-top">
                        <form action="{{ route('financial-periods.reopen', $period->id) }}" method="POST" onsubmit="return confirm('تحذير شديد: هل أنت متأكد من إلغاء قفل السنة المالية وعكس قيود الإقفال المحاسبية؟');" class="d-inline-block">
                            @csrf
                            <button type="submit" class="btn btn-outline-warning text-dark btn-sm fw-bold px-3">
                                <i class="fas fa-unlock me-1"></i> إلغاء قفل السنة المالية وإعادة الفتح للطوارئ (عكس القيود)
                            </button>
                        </form>
                    </div>
                @endcan
            </div>
        </div>
    @endif

</div>
@endsection
