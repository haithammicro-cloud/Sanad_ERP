@extends('layouts.app')

@section('content')
<div class="container-fluid px-0">
    <!-- Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4 pb-3 border-bottom">
        <div>
            <h3 class="fw-bold mb-1" style="color: #0f172a;">💼 السجل التاريخي للسادة القائمين على إدارة الصندوق</h3>
            <p class="text-muted small mb-0">حصر وتوثيق الجهاز التنفيذي والإداري والمالي القائم على تشغيل الصندوق منذ نشأته عام 1994 وطبيعة التكليف والصلاحيات والمدد</p>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-outline-success fw-bold shadow-sm d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#reorderFundOperatorsModal">
                <i class="fas fa-sort-numeric-down"></i> ↕️ ترتيب الأسماء والوظائف
            </button>
            <a href="{{ route('fund-operators.print', request()->query()) }}" target="_blank" class="btn btn-outline-secondary fw-bold shadow-sm d-flex align-items-center gap-2">
                <i class="fas fa-print"></i> 🖨️ طباعة السجل
            </a>
            <a href="{{ route('fund-operators.create') }}" class="btn btn-success fw-bold shadow-sm d-flex align-items-center gap-2">
                <i class="fas fa-user-plus"></i> + قيد موظف / قائم على الإدارة
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm border-0 border-start border-4 border-success mb-4" role="alert">
            <i class="fas fa-check-circle me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- Summary Metrics -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-md-3">
            <div class="card shadow-sm border-0 rounded-3 text-center p-3" style="background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);">
                <div class="text-muted small fw-bold mb-1">إجمالي القائمين على الإدارة</div>
                <div class="fs-3 fw-bold text-dark">{{ number_format($counts['total']) }}</div>
                <div class="text-secondary small mt-1">سجل الكوادر التنفيذية منذ 1994</div>
            </div>
        </div>
        <div class="col-sm-6 col-md-3">
            <div class="card shadow-sm border-0 rounded-3 text-center p-3" style="background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%);">
                <div class="text-success small fw-bold mb-1">على رأس العمل حالياً</div>
                <div class="fs-3 fw-bold text-success">{{ number_format($counts['active']) }}</div>
                <div class="text-success-emphasis small mt-1">الجهاز التنفيذي الحالي</div>
            </div>
        </div>
        <div class="col-sm-6 col-md-3">
            <div class="card shadow-sm border-0 rounded-3 text-center p-3" style="background: linear-gradient(135deg, #fefce8 0%, #fef08a 100%);">
                <div class="text-warning-emphasis small fw-bold mb-1">الكوادر السابقة</div>
                <div class="fs-3 fw-bold text-warning-emphasis">{{ number_format($counts['historic']) }}</div>
                <div class="text-muted small mt-1">فترات عمل منتهية</div>
            </div>
        </div>
        <div class="col-sm-6 col-md-3">
            <div class="card shadow-sm border-0 rounded-3 text-center p-3" style="background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%);">
                <div class="text-primary small fw-bold mb-1">المسميات والوظائف</div>
                <div class="fs-3 fw-bold text-primary">{{ number_format($counts['roles']) }}</div>
                <div class="text-primary-emphasis small mt-1">تخصصات مالية وإدارية وتقنية</div>
            </div>
        </div>
    </div>

    <!-- Filters & Search Form -->
    <div class="card shadow-sm border-0 rounded-3 mb-4">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('fund-operators.index') }}" class="row g-2 align-items-center">
                <!-- Status Tab Filter -->
                <div class="col-lg-3 col-md-4">
                    <div class="btn-group w-100" role="group">
                        <a href="{{ route('fund-operators.index', array_merge(request()->except('status'), ['status' => ''])) }}" 
                           class="btn btn-sm {{ !request('status') ? 'btn-dark fw-bold' : 'btn-outline-secondary' }}">الكل ({{ $counts['total'] }})</a>
                        <a href="{{ route('fund-operators.index', array_merge(request()->except('status'), ['status' => 'active'])) }}" 
                           class="btn btn-sm {{ request('status') === 'active' ? 'btn-success fw-bold' : 'btn-outline-secondary' }}">الحاليون ({{ $counts['active'] }})</a>
                        <a href="{{ route('fund-operators.index', array_merge(request()->except('status'), ['status' => 'historic'])) }}" 
                           class="btn btn-sm {{ request('status') === 'historic' ? 'btn-secondary fw-bold' : 'btn-outline-secondary' }}">السابقون ({{ $counts['historic'] }})</a>
                    </div>
                </div>

                <!-- Text Search -->
                <div class="col-lg-3 col-md-4">
                    <div class="input-group input-group-sm">
                        <input type="text" name="search" class="form-control" placeholder="بحث بالاسم، الرقم القومي، الوظيفة..." value="{{ request('search') }}">
                        <button class="btn btn-outline-secondary" type="submit"><i class="fas fa-search"></i></button>
                    </div>
                </div>

                <!-- Work Nature Filter -->
                <div class="col-lg-2 col-md-4">
                    <select name="work_nature" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">كل الوظائف</option>
                        @foreach($workNatures as $wn)
                            <option value="{{ $wn }}" {{ request('work_nature') === $wn ? 'selected' : '' }}>{{ $wn }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Employment Type Filter -->
                <div class="col-lg-2 col-md-6">
                    <select name="employment_type" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">كل أنواع التكليف</option>
                        @foreach($employmentTypes as $et)
                            <option value="{{ $et }}" {{ request('employment_type') === $et ? 'selected' : '' }}>{{ $et }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Reset Button -->
                <div class="col-lg-2 col-md-6 text-end">
                    @if(request('search') || request('status') || request('work_nature') || request('employment_type'))
                        <a href="{{ route('fund-operators.index') }}" class="btn btn-sm btn-outline-danger w-100" title="إلغاء الفلاتر">
                            <i class="fas fa-times me-1"></i> إعادة ضبط الفلاتر
                        </a>
                    @else
                        <button type="submit" class="btn btn-sm btn-secondary w-100"><i class="fas fa-filter me-1"></i> تصفية</button>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- Data Table -->
    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 text-center">
                    <thead class="table-light text-secondary border-bottom">
                        <tr class="text-nowrap">
                            <th style="width: 45px;">#</th>
                            <th style="width: 95px;">الترتيب</th>
                            <th class="text-start">اسم الموظف / المسؤول</th>
                            <th>الرقم القومي (14 رقم)</th>
                            <th>طبيعة العمل بالصندوق</th>
                            <th class="text-start" style="min-width: 200px;">الصلاحيات والمسؤوليات</th>
                            <th>نوع التكليف / التعيين</th>
                            <th>بداية العمل</th>
                            <th>نهاية العمل / المدة</th>
                            <th>الحالة</th>
                            <th style="width: 140px;">الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($operators as $index => $item)
                        <tr>
                            <td class="text-muted small">{{ $operators->firstItem() + $index }}</td>
                            <td>
                                <div class="d-flex align-items-center justify-content-center gap-1">
                                    <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1 font-monospace fw-bold" title="رقم الترتيب في العرض والتقارير">
                                        {{ $item->order_index ?? ($operators->firstItem() + $index) }}
                                    </span>
                                    <div class="d-inline-flex flex-column ms-1" style="line-height: 1;">
                                        <form action="{{ route('fund-operators.reorder') }}" method="POST" class="d-inline m-0 p-0">
                                            @csrf
                                            <input type="hidden" name="id" value="{{ $item->id }}">
                                            <input type="hidden" name="direction" value="up">
                                            <button type="submit" class="btn btn-link p-0 text-secondary text-decoration-none" style="font-size: 0.7rem; line-height: 0.8;" title="تقديم لأعلى" {{ $loop->first && $operators->onFirstPage() ? 'disabled' : '' }}>
                                                <i class="fas fa-chevron-up"></i>
                                            </button>
                                        </form>
                                        <form action="{{ route('fund-operators.reorder') }}" method="POST" class="d-inline m-0 p-0">
                                            @csrf
                                            <input type="hidden" name="id" value="{{ $item->id }}">
                                            <input type="hidden" name="direction" value="down">
                                            <button type="submit" class="btn btn-link p-0 text-secondary text-decoration-none" style="font-size: 0.7rem; line-height: 0.8;" title="تأخير لأسفل" {{ $loop->last && !$operators->hasMorePages() ? 'disabled' : '' }}>
                                                <i class="fas fa-chevron-down"></i>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </td>
                            <td class="text-start">
                                <a href="{{ route('fund-operators.show', $item->id) }}" class="fw-bold text-dark text-decoration-none d-block">
                                    {{ $item->name }}
                                </a>
                                @if($item->member_id)
                                    <span class="badge bg-light text-primary border border-primary-subtle small mt-1" style="font-size: 0.72rem;">
                                        <i class="fas fa-id-card me-1"></i> عضو بالصندوق (كود: {{ $item->member?->code ?? $item->member_id }})
                                    </span>
                                @endif
                            </td>
                            <td>
                                <span class="font-monospace fw-bold text-secondary" style="letter-spacing: 0.5px;">{{ $item->national_id }}</span>
                            </td>
                            <td>
                                <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1 fs-6">
                                    {{ $item->work_nature }}
                                </span>
                            </td>
                            <td class="text-start small">
                                @if($item->authorities)
                                    <div class="text-dark">{{ Str::limit($item->authorities, 85) }}</div>
                                @else
                                    <span class="text-muted fst-italic">مسؤوليات ومهام وظيفية معتادة</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-secondary-subtle text-secondary small">{{ $item->employment_type }}</span>
                            </td>
                            <td>
                                <span class="small font-monospace">{{ $item->start_date ? $item->start_date->format('Y-m-d') : '-' }}</span>
                            </td>
                            <td>
                                @if($item->end_date)
                                    <span class="small font-monospace">{{ $item->end_date->format('Y-m-d') }}</span>
                                    <div class="text-muted small" style="font-size: 0.7rem;">({{ $item->duration }})</div>
                                @else
                                    <span class="badge bg-success-subtle text-success border border-success-subtle small">مستمر حتى الآن</span>
                                    <div class="text-muted small" style="font-size: 0.7rem;">({{ $item->duration }})</div>
                                @endif
                            </td>
                            <td>
                                @if($item->is_active)
                                    <span class="badge bg-success px-2 py-1">على رأس العمل</span>
                                @else
                                    <span class="badge bg-secondary px-2 py-1">سابق</span>
                                @endif
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('fund-operators.show', $item->id) }}" class="btn btn-outline-info" title="عرض التفاصيل">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="{{ route('fund-operators.edit', $item->id) }}" class="btn btn-outline-primary" title="تعديل">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <form action="{{ route('fund-operators.destroy', $item->id) }}" method="POST" class="d-inline" onsubmit="return confirm('هل أنت متأكد من حذف هذا القيد من سجل إدارة الصندوق نهائياً؟');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger" title="حذف">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="11" class="text-center py-5">
                                <div class="text-muted mb-2"><i class="fas fa-user-tie fa-3x"></i></div>
                                <h6 class="fw-bold text-secondary">لا توجد سجلات مطابقة في سجل القائمين على إدارة الصندوق</h6>
                                <p class="small text-muted mb-3">يمكنك البدء بقيد مسؤولي وموظفي الصندوق أو تعديل خيارات البحث والتصفية.</p>
                                <a href="{{ route('fund-operators.create') }}" class="btn btn-success btn-sm fw-bold">
                                    <i class="fas fa-plus-circle me-1"></i> قيد موظف / مسؤول جديد
                                </a>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($operators->hasPages())
                <div class="p-3 border-top d-flex justify-content-between align-items-center">
                    <span class="text-muted small">عرض {{ $operators->firstItem() }} إلى {{ $operators->lastItem() }} من إجمالي {{ $operators->total() }} قيد</span>
                    {{ $operators->links() }}
                </div>
            @endif
        </div>
    </div>
</div>

<!-- نافذة إدارة وترتيب أسماء القائمين على إدارة الصندوق -->
<div class="modal fade" id="reorderFundOperatorsModal" tabindex="-1" aria-labelledby="reorderFundOperatorsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title fw-bold" id="reorderFundOperatorsModalLabel">
                    <i class="fas fa-sort-amount-down me-2"></i>إدارة ترتيب ظهور السادة القائمين على إدارة الصندوق
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="إغلاق"></button>
            </div>
            <form action="{{ route('fund-operators.reorder') }}" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <div class="alert alert-success border-0 shadow-sm d-flex align-items-center mb-3">
                        <i class="fas fa-info-circle fs-4 me-2"></i>
                        <div class="small">
                            يمكنك هنا ضبط الرقم التسلسلي لترتيب ظهور كل موظف أو مسؤول (مثلاً 1 للمدير التنفيذي، 2 للمدير المالي، وهكذا). سيتم اعتماد هذا الترتيب فورياً في <strong>كافة شاشات العرض والتقارير المطبوعة وكشوفات البدلات والمكافآت</strong>.
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered table-hover align-middle text-center mb-0" id="sortableOperatorsTable">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 100px;">رقم الترتيب</th>
                                    <th class="text-start">اسم الموظف / المسؤول</th>
                                    <th>طبيعة العمل</th>
                                    <th>الحالة</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($allOperatorsForReorder ?? $operators as $fo)
                                <tr>
                                    <td>
                                        <input type="number" name="orders[{{ $fo->id }}]" class="form-control form-control-sm text-center font-monospace fw-bold" value="{{ $fo->order_index ?? $loop->iteration }}" min="1" max="999" required>
                                    </td>
                                    <td class="text-start fw-bold text-dark">
                                        {{ $fo->name }}
                                        @if($fo->member_id)
                                            <span class="text-muted small fw-normal ms-1">({{ $fo->member?->code ?? $fo->member_id }})</span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle">
                                            {{ $fo->work_nature }}
                                        </span>
                                    </td>
                                    <td>
                                        @if($fo->is_active)
                                            <span class="badge bg-success-subtle text-success">على رأس العمل</span>
                                        @else
                                            <span class="badge bg-secondary-subtle text-secondary">فترة منتهية</span>
                                        @endif
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer bg-light d-flex justify-content-between">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-success fw-bold px-4 shadow-sm">
                        <i class="fas fa-save me-1"></i> حفظ الترتيب الجديد
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
