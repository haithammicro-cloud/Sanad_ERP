@extends('layouts.app')

@section('content')
<div class="container-fluid px-3 px-md-4 py-3" dir="rtl">

    <!-- Header -->
    <div class="mb-4 border-bottom pb-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h2 class="fw-bold text-dark mb-1">📒 سجل القيود المحاسبية ودفتر اليومية العامة</h2>
            <p class="text-muted mb-0">عرض تفصيلي لأطراف القيود المزدوجة (الحسابات المدينة والدائنة) والعمليات الآلية واليدوية المكونة لميزان المراجعة والأستاذ العام.</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('accounts.index') }}" class="btn btn-outline-primary fw-bold shadow-sm">
                <i class="fas fa-sitemap me-1"></i> 📊 دليل وشجرة الحسابات (مدين / دائن)
            </a>
            <a href="{{ route('reports.journal') }}" class="btn btn-outline-dark fw-bold shadow-sm" target="_blank">
                🖨️ طباعة دفتر اليومية
            </a>
            <a href="{{ route('journal_entries.create') }}" class="btn btn-success fw-bold shadow-sm px-3">
                <i class="fas fa-plus-circle me-1"></i> إنشاء قيد محاسبي جديد
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success fw-bold shadow-sm">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger fw-bold shadow-sm">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- بطاقات الإدارة والتأسيس المحاسبي -->
    <div class="row g-3 mb-4">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-3 h-100 bg-white border-start border-4 border-primary p-3">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div class="d-flex align-items-center gap-3">
                        <span class="fs-2 text-primary">📊</span>
                        <div>
                            <h5 class="fw-bold text-dark mb-1">دليل وشجرة الحسابات المالية (Chart of Accounts)</h5>
                            <p class="text-muted mb-0 small">
                                الأساس المحاسبي لإنشاء وتعريف الحسابات (مثل <strong>حـ/ البنك الأهلي</strong>، الخزينة، القروض، الاشتراكات) وتحديد طبيعتها هل هي <strong>(مدين أم دائن)</strong>.
                            </p>
                        </div>
                    </div>
                    <div>
                        <a href="{{ route('accounts.index') }}" class="btn btn-primary fw-bold px-3 py-2 shadow-sm">
                            <i class="fas fa-sitemap me-1"></i> فتح دليل الحسابات ←
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-3 h-100 bg-white border-start border-4 border-success p-3">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div class="d-flex align-items-center gap-3">
                        <span class="fs-2 text-success">✍️</span>
                        <div>
                            <h5 class="fw-bold text-dark mb-1">تسجيل القيود المحاسبية اليدوية والمركبة</h5>
                            <p class="text-muted mb-0 small">
                                تسجيل وتوثيق قيود اليومية المزدوجة المتزنة للعمليات المالية اليومية واختيار الحسابات المدينة والدائنة مع التأثير الفوري في ميزان المراجعة.
                            </p>
                        </div>
                    </div>
                    <div>
                        <a href="{{ route('journal_entries.create') }}" class="btn btn-success fw-bold px-3 py-2 shadow-sm">
                            <i class="fas fa-plus-circle me-1"></i> إنشاء قيد محاسبي ←
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- بطاقات المؤشرات السريعة -->
    <div class="row g-3 mb-4 text-center">
        <div class="col-md-3 col-sm-6">
            <div class="card shadow-sm border-0 bg-primary text-white p-3">
                <div class="small opacity-75">إجمالي القيود المسجلة</div>
                <h4 class="fw-bold mb-0 mt-1">{{ number_format($totalEntriesCount ?? count($entries)) }}</h4>
                <div class="small opacity-75">قيد محاسبي معتمد بالدفتر</div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card shadow-sm border-0 bg-success text-white p-3">
                <div class="small opacity-75">إجمالي حركة التداول (مدين = دائن)</div>
                <h4 class="fw-bold mb-0 mt-1">{{ number_format($totalDebits ?? 0, 2) }} ج.م</h4>
                <div class="small opacity-75">متزن تماماً وفق قاعدة القيد المزدوج</div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card shadow-sm border-0 bg-dark text-white p-3">
                <div class="small opacity-75">قيود العمليات الآلية (النظام)</div>
                <h4 class="fw-bold mb-0 mt-1">{{ number_format($systemCount ?? 0) }}</h4>
                <div class="small opacity-75">اشتراكات، قروض، مزايا، سندات</div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card shadow-sm border-0 bg-info text-dark p-3">
                <div class="small opacity-75">قيود التسوية اليدوية</div>
                <h4 class="fw-bold mb-0 mt-1">{{ number_format($manualCount ?? 0) }}</h4>
                <div class="small opacity-75">تسويات إدارية ودفترية معتمدة</div>
            </div>
        </div>
    </div>

    <!-- صندوق الفرز والتصفية -->
    <div class="card shadow-sm mb-4 border-0 bg-light">
        <div class="card-body">
            <form action="{{ route('journal_entries.index') }}" method="GET" class="row g-2 align-items-end">
                <div class="col-md-2">
                    <label class="form-label fw-bold small">بحث (رقم القيد، البيان)</label>
                    <input type="text" name="search" class="form-control form-control-sm" value="{{ request('search') }}" placeholder="ابحث برقم القيد أو البيان...">
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-bold small">نوع حركة القيد</label>
                    <select name="reference_type" class="form-select form-select-sm">
                        <option value="">-- كافة أنواع القيود --</option>
                        <option value="App\Models\MonthlySubscription" {{ (request('reference_type') == 'App\Models\MonthlySubscription' || request('reference_type') == 'App\Models\Subscription') ? 'selected' : '' }}>📥 تحصيل اشتراكات شهرية</option>
                        <option value="App\Models\Loan" {{ request('reference_type') == 'App\Models\Loan' ? 'selected' : '' }}>💳 صرف وسداد قروض</option>
                        <option value="App\Models\BenefitClaim" {{ request('reference_type') == 'App\Models\BenefitClaim' ? 'selected' : '' }}>🛡️ صرف مزايا تأمينية</option>
                        <option value="App\Models\Voucher" {{ request('reference_type') == 'App\Models\Voucher' ? 'selected' : '' }}>📑 سندات قبض وصرف</option>
                        <option value="manual" {{ request('reference_type') == 'manual' ? 'selected' : '' }}>✍️ قيود تسوية يدوية</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-bold small">حالة القيد</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">-- كافة الحالات --</option>
                        <option value="posted" {{ request('status') == 'posted' ? 'selected' : '' }}>معتمد (Posted)</option>
                        <option value="reversed" {{ request('status') == 'reversed' ? 'selected' : '' }}>معكوس (Reversed)</option>
                        <option value="draft" {{ request('status') == 'draft' ? 'selected' : '' }}>مسودة (Draft)</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-bold small">من تاريخ</label>
                    <input type="date" name="date_from" class="form-control form-control-sm" value="{{ request('date_from') }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-bold small">إلى تاريخ</label>
                    <input type="date" name="date_to" class="form-control form-control-sm" value="{{ request('date_to') }}">
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-primary w-50 fw-bold">🔍 تصفية</button>
                    <a href="{{ route('journal_entries.index') }}" class="btn btn-sm btn-outline-secondary w-50 fw-bold">إلغاء</a>
                </div>
            </form>
        </div>
    </div>

    <!-- جدول القيود المحاسبية مع التفاصيل الكاملة للأطراف (المدين والدائن) -->
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
            <h5 class="fw-bold mb-0 text-dark">
                <i class="fas fa-list-ol text-primary me-2"></i>بيانات القيود المحاسبية وأطرافها التفصيلية
            </h5>
            <span class="badge bg-light text-dark border px-3 py-2">
                عرض <strong>{{ $entries->count() }}</strong> من إجمالي <strong>{{ $entries->total() }}</strong> قيد
            </span>
        </div>
        <div class="card-body p-0 table-responsive">
            <table class="table table-hover table-bordered align-middle mb-0 text-center">
                <thead class="table-dark">
                    <tr>
                        <th style="width: 70px;">رقم القيد</th>
                        <th style="width: 110px;">التاريخ</th>
                        <th class="text-start">بيان القيد وأطراف الحسابات (المدين والدائن)</th>
                        <th style="width: 140px;">إجمالي القيد</th>
                        <th style="width: 120px;">نوع الحركة</th>
                        <th style="width: 140px;">الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($entries as $entry)
                        @php
                            $totalAmount = $entry->lines->sum('debit');
                            $isSystem = !is_null($entry->reference_type);
                        @endphp
                    <tr>
                        <td class="fw-bold text-secondary fs-6">#{{ $entry->id }}</td>
                        <td class="fw-bold font-monospace">{{ \Carbon\Carbon::parse($entry->date)->format('Y-m-d') }}</td>
                        <td class="text-start">
                            <div class="fw-bold text-dark mb-1 fs-6">
                                {{ $entry->description }}
                            </div>

                            <!-- بيانات أطراف القيد المحاسبي التفصيلية (من حـ / إلى حـ) -->
                            <div class="p-2 rounded bg-light border mt-2">
                                <table class="table table-sm table-borderless mb-0 align-middle" style="font-size: 0.88rem;">
                                    <tbody>
                                        @foreach($entry->lines as $line)
                                            <tr class="{{ $line->debit > 0 ? 'text-primary' : 'text-success' }}">
                                                <td style="width: 70px;" class="fw-bold">
                                                    {{ $line->debit > 0 ? 'من حـ/' : 'إلى حـ/' }}
                                                </td>
                                                <td class="fw-bold">
                                                    <span class="badge {{ $line->debit > 0 ? 'bg-primary-subtle text-primary border border-primary-subtle' : 'bg-success-subtle text-success border border-success-subtle' }} font-monospace me-1">
                                                        {{ $line->account->code ?? '---' }}
                                                    </span>
                                                    {{ $line->account->name ?? 'حساب غير محدد' }}
                                                </td>
                                                <td class="text-end fw-bold font-monospace" style="width: 160px;">
                                                    @if($line->debit > 0)
                                                        <span class="text-primary">{{ number_format($line->debit, 2) }} ج.م (مدين)</span>
                                                    @else
                                                        <span class="text-success">{{ number_format($line->credit, 2) }} ج.م (دائن)</span>
                                                    @endif
                                                </td>
                                                @if($line->memo)
                                                    <td class="text-muted small ps-2" style="font-size: 0.8rem;">
                                                        <i class="far fa-comment-dots me-1"></i>{{ $line->memo }}
                                                    </td>
                                                @endif
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </td>
                        <td class="fw-bold text-success fs-5 font-monospace">
                            {{ number_format($totalAmount, 2) }} <small class="fs-6">ج.م</small>
                        </td>
                        <td>
                            @if($isSystem)
                                <span class="badge bg-secondary px-2 py-2" title="مصدره: {{ class_basename($entry->reference_type) }}">
                                    ⚙️ آلي (نظام)
                                </span>
                                <div class="small text-muted mt-1" style="font-size: 0.72rem;">
                                    {{ class_basename($entry->reference_type) }}
                                </div>
                            @else
                                <span class="badge bg-info text-dark px-2 py-2">
                                    ✍️ تسوية يدوية
                                </span>
                            @endif
                        </td>
                        <td>
                            <div class="d-flex flex-column gap-1">
                                <a href="{{ route('accounting.voucher.print', $entry->id) }}" class="btn btn-sm btn-dark fw-bold" target="_blank">
                                    📄 سند القيد
                                </a>
                                
                                @if(!$isSystem)
                                    <form action="{{ route('journal_entries.destroy', $entry->id) }}" method="POST" class="d-inline-block">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger fw-bold w-100" onclick="return confirm('تأكيد إلغاء القيد عبر قيد عكسي رسمي؟ لن يتم حذف القيد ماديًا حفاظًا على سجلات التدقيق المالي ومحرك اليومية العامة.')" title="إنشاء قيد عكسي لتسوية وإلغاء هذا القيد دون حذفه ماديًا">
                                            🔄 قيد عكسي (إلغاء)
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="text-muted py-5 fs-5">
                            <i class="fas fa-folder-open fa-2x mb-3 text-secondary d-block"></i>
                            لا توجد قيود مالية مسجلة في الدفتر تطابق شروط الفرز الحالية.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($entries->hasPages())
        <div class="card-footer bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div class="small text-muted">
                الصفحة <strong>{{ $entries->currentPage() }}</strong> من <strong>{{ $entries->lastPage() }}</strong>
            </div>
            <div>
                {{ $entries->links('pagination::bootstrap-5') }}
            </div>
        </div>
        @endif
    </div>
</div>
@endsection