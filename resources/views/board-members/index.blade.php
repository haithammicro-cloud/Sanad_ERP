@extends('layouts.app')

@section('content')
<div class="container-fluid px-0">
    <!-- Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4 pb-3 border-bottom">
        <div>
            <h3 class="fw-bold mb-1" style="color: #0f172a;">👔 السجل التاريخي لأعضاء مجلس الإدارة</h3>
            <p class="text-muted small mb-0">قيد وتوثيق أعضاء مجلس إدارة الصندوق، المناصب، الصلاحيات الممنوحة، والمدد من بداية التأسيس عام 1994 حتى تاريخه طبقاً للائحة (قرار 548)</p>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-outline-primary fw-bold shadow-sm d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#reorderBoardMembersModal">
                <i class="fas fa-sort-numeric-down"></i> ↕️ ترتيب الأسماء والمناصب
            </button>
            <a href="{{ route('board-members.print', request()->query()) }}" target="_blank" class="btn btn-outline-secondary fw-bold shadow-sm d-flex align-items-center gap-2">
                <i class="fas fa-print"></i> 🖨️ طباعة السجل
            </a>
            <a href="{{ route('board-members.create') }}" class="btn btn-primary fw-bold shadow-sm d-flex align-items-center gap-2">
                <i class="fas fa-user-plus"></i> + قيد عضو بمجلس الإدارة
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
                <div class="text-muted small fw-bold mb-1">إجمالي أعضاء المجلس المقيدين</div>
                <div class="fs-3 fw-bold text-dark">{{ number_format($counts['total']) }}</div>
                <div class="text-secondary small mt-1">سجل تراكمي منذ 1994</div>
            </div>
        </div>
        <div class="col-sm-6 col-md-3">
            <div class="card shadow-sm border-0 rounded-3 text-center p-3" style="background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%);">
                <div class="text-primary small fw-bold mb-1">الأعضاء الحاليون (نشط)</div>
                <div class="fs-3 fw-bold text-primary">{{ number_format($counts['active']) }}</div>
                <div class="text-primary-emphasis small mt-1">على رأس العمل بالمجلس</div>
            </div>
        </div>
        <div class="col-sm-6 col-md-3">
            <div class="card shadow-sm border-0 rounded-3 text-center p-3" style="background: linear-gradient(135deg, #fefce8 0%, #fef08a 100%);">
                <div class="text-warning-emphasis small fw-bold mb-1">الأعضاء السابقون</div>
                <div class="fs-3 fw-bold text-warning-emphasis">{{ number_format($counts['historic']) }}</div>
                <div class="text-muted small mt-1">فترات ودورات منتهية</div>
            </div>
        </div>
        <div class="col-sm-6 col-md-3">
            <div class="card shadow-sm border-0 rounded-3 text-center p-3" style="background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%);">
                <div class="text-success small fw-bold mb-1">المناصب المقيدة</div>
                <div class="fs-3 fw-bold text-success">{{ number_format($counts['positions']) }}</div>
                <div class="text-success-emphasis small mt-1">تنوع قيادي وإداري</div>
            </div>
        </div>
    </div>

    <!-- Filters & Search Form -->
    <div class="card shadow-sm border-0 rounded-3 mb-4">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('board-members.index') }}" class="row g-2 align-items-center">
                <!-- Status Tab Filter -->
                <div class="col-lg-3 col-md-4">
                    <div class="btn-group w-100" role="group">
                        <a href="{{ route('board-members.index', array_merge(request()->except('status'), ['status' => ''])) }}" 
                           class="btn btn-sm {{ !request('status') ? 'btn-dark fw-bold' : 'btn-outline-secondary' }}">الكل ({{ $counts['total'] }})</a>
                        <a href="{{ route('board-members.index', array_merge(request()->except('status'), ['status' => 'active'])) }}" 
                           class="btn btn-sm {{ request('status') === 'active' ? 'btn-primary fw-bold' : 'btn-outline-secondary' }}">الحاليون ({{ $counts['active'] }})</a>
                        <a href="{{ route('board-members.index', array_merge(request()->except('status'), ['status' => 'historic'])) }}" 
                           class="btn btn-sm {{ request('status') === 'historic' ? 'btn-secondary fw-bold' : 'btn-outline-secondary' }}">السابقون ({{ $counts['historic'] }})</a>
                    </div>
                </div>

                <!-- Text Search -->
                <div class="col-lg-3 col-md-4">
                    <div class="input-group input-group-sm">
                        <input type="text" name="search" class="form-control" placeholder="بحث بالاسم، الرقم القومي، المنصب..." value="{{ request('search') }}">
                        <button class="btn btn-outline-secondary" type="submit"><i class="fas fa-search"></i></button>
                    </div>
                </div>

                <!-- Position Filter -->
                <div class="col-lg-2 col-md-4">
                    <select name="position" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">كل المناصب</option>
                        @foreach($positions as $pos)
                            <option value="{{ $pos }}" {{ request('position') === $pos ? 'selected' : '' }}>{{ $pos }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Term Filter -->
                <div class="col-lg-2 col-md-6">
                    <select name="term_name" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">كل الدورات</option>
                        @foreach($terms as $term)
                            <option value="{{ $term }}" {{ request('term_name') === $term ? 'selected' : '' }}>{{ $term }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Reset Button -->
                <div class="col-lg-2 col-md-6 text-end">
                    @if(request('search') || request('status') || request('position') || request('term_name'))
                        <a href="{{ route('board-members.index') }}" class="btn btn-sm btn-outline-danger w-100" title="إلغاء الفلاتر">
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
                            <th class="text-start">اسم العضو</th>
                            <th>الرقم القومي (14 رقم)</th>
                            <th>المنصب بمجلس الإدارة</th>
                            <th class="text-start" style="min-width: 200px;">الصلاحيات والاختصاصات</th>
                            <th>الدورة / قرار التعيين</th>
                            <th>بداية المنصب</th>
                            <th>نهاية المنصب / المدة</th>
                            <th>الحالة</th>
                            <th style="width: 140px;">الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($members as $index => $item)
                        <tr>
                            <td class="text-muted small">{{ $members->firstItem() + $index }}</td>
                            <td>
                                <div class="d-flex align-items-center justify-content-center gap-1">
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1 font-monospace fw-bold" title="رقم الترتيب في العرض والتقارير">
                                        {{ $item->order_index ?? ($members->firstItem() + $index) }}
                                    </span>
                                    <div class="d-inline-flex flex-column ms-1" style="line-height: 1;">
                                        <form action="{{ route('board-members.reorder') }}" method="POST" class="d-inline m-0 p-0">
                                            @csrf
                                            <input type="hidden" name="id" value="{{ $item->id }}">
                                            <input type="hidden" name="direction" value="up">
                                            <button type="submit" class="btn btn-link p-0 text-secondary text-decoration-none" style="font-size: 0.7rem; line-height: 0.8;" title="تقديم لأعلى" {{ $loop->first && $members->onFirstPage() ? 'disabled' : '' }}>
                                                <i class="fas fa-chevron-up"></i>
                                            </button>
                                        </form>
                                        <form action="{{ route('board-members.reorder') }}" method="POST" class="d-inline m-0 p-0">
                                            @csrf
                                            <input type="hidden" name="id" value="{{ $item->id }}">
                                            <input type="hidden" name="direction" value="down">
                                            <button type="submit" class="btn btn-link p-0 text-secondary text-decoration-none" style="font-size: 0.7rem; line-height: 0.8;" title="تأخير لأسفل" {{ $loop->last && !$members->hasMorePages() ? 'disabled' : '' }}>
                                                <i class="fas fa-chevron-down"></i>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </td>
                            <td class="text-start">
                                <a href="{{ route('board-members.show', $item->id) }}" class="fw-bold text-dark text-decoration-none d-block">
                                    {{ $item->name }}
                                </a>
                                @if($item->member_id)
                                    <span class="badge bg-light text-primary border border-primary-subtle small mt-1" style="font-size: 0.72rem;">
                                        <i class="fas fa-id-card me-1"></i> عضو بالصندوق (كود: {{ $item->member?->code ?? $item->member_id }})
                                    </span>
                                @endif
                            </td>
                            <td>
                                @if($item->national_id)
                                    <span class="font-monospace fw-bold text-secondary" style="letter-spacing: 0.5px;">{{ $item->national_id }}</span>
                                @else
                                    <span class="text-muted small">غير مسجل</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1 fs-6">
                                    {{ $item->position }}
                                </span>
                            </td>
                            <td class="text-start small">
                                @if($item->authorities)
                                    <div class="text-dark mb-1">{{ Str::limit($item->authorities, 75) }}</div>
                                @endif

                                @if(!empty($item->permissions))
                                    <div class="d-flex flex-wrap gap-1">
                                        @foreach($item->permissions as $perm)
                                            <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle" style="font-size: 0.72rem;">{{ $perm }}</span>
                                        @endforeach
                                    </div>
                                @elseif(!$item->authorities)
                                    <span class="text-muted fst-italic">صلاحيات عامة بحكم المنصب</span>
                                @endif
                            </td>
                            <td>
                                @if($item->term_name)
                                    <div class="fw-bold text-dark small">{{ $item->term_name }}</div>
                                @endif
                                @if($item->appointment_decision)
                                    <small class="text-muted d-block">{{ $item->appointment_decision }}</small>
                                @endif
                                @if(!$item->term_name && !$item->appointment_decision)
                                    <span class="text-muted small">-</span>
                                @endif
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
                                    <span class="badge bg-success px-2 py-1">نشط</span>
                                @else
                                    <span class="badge bg-secondary px-2 py-1">سابق</span>
                                @endif
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('board-members.show', $item->id) }}" class="btn btn-outline-info" title="عرض التفاصيل">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="{{ route('board-members.edit', $item->id) }}" class="btn btn-outline-primary" title="تعديل">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <form action="{{ route('board-members.destroy', $item->id) }}" method="POST" class="d-inline" onsubmit="return confirm('هل أنت متأكد من حذف هذا القيد من سجل مجلس الإدارة نهائياً؟');">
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
                                <div class="text-muted mb-2"><i class="fas fa-users-slash fa-3x"></i></div>
                                <h6 class="fw-bold text-secondary">لا توجد سجلات مطابقة في سجل مجلس الإدارة</h6>
                                <p class="small text-muted mb-3">يمكنك البدء بقيد أعضاء مجلس الإدارة أو تعديل خيارات البحث والتصفية.</p>
                                <a href="{{ route('board-members.create') }}" class="btn btn-primary btn-sm fw-bold">
                                    <i class="fas fa-plus-circle me-1"></i> قيد عضو جديد بالمجلس
                                </a>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($members->hasPages())
                <div class="p-3 border-top d-flex justify-content-between align-items-center">
                    <span class="text-muted small">عرض {{ $members->firstItem() }} إلى {{ $members->lastItem() }} من إجمالي {{ $members->total() }} قيد</span>
                    {{ $members->links() }}
                </div>
            @endif
        </div>
    </div>
</div>

<!-- نافذة إدارة وترتيب أسماء ومناصب أعضاء مجلس الإدارة -->
<div class="modal fade" id="reorderBoardMembersModal" tabindex="-1" aria-labelledby="reorderBoardMembersModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold" id="reorderBoardMembersModalLabel">
                    <i class="fas fa-sort-amount-down me-2"></i>إدارة ترتيب ظهور السادة أعضاء مجلس الإدارة
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="إغلاق"></button>
            </div>
            <form action="{{ route('board-members.reorder') }}" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <div class="alert alert-info border-0 shadow-sm d-flex align-items-center mb-3">
                        <i class="fas fa-info-circle fs-4 me-2"></i>
                        <div class="small">
                            يمكنك هنا ضبط الرقم التسلسلي لترتيب ظهور كل عضو (مثلاً 1 لرئيس المجلس، 2 للنائب، وهكذا). سيتم اعتماد هذا الترتيب فورياً في <strong>كافة شاشات العرض والتقارير المطبوعة ومحاضر الاجتماعات</strong>.
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered table-hover align-middle text-center mb-0" id="sortableBoardTable">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 100px;">رقم الترتيب</th>
                                    <th class="text-start">اسم عضو مجلس الإدارة</th>
                                    <th>المنصب الرسمي</th>
                                    <th>الحالة</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($allMembersForReorder ?? $members as $bm)
                                <tr>
                                    <td>
                                        <input type="number" name="orders[{{ $bm->id }}]" class="form-control form-control-sm text-center font-monospace fw-bold" value="{{ $bm->order_index ?? $loop->iteration }}" min="1" max="999" required>
                                    </td>
                                    <td class="text-start fw-bold text-dark">
                                        {{ $bm->name }}
                                        @if($bm->member_id)
                                            <span class="text-muted small fw-normal ms-1">({{ $bm->member?->code ?? $bm->member_id }})</span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                                            {{ $bm->position }}
                                        </span>
                                    </td>
                                    <td>
                                        @if($bm->is_active)
                                            <span class="badge bg-success-subtle text-success">نشط</span>
                                        @else
                                            <span class="badge bg-secondary-subtle text-secondary">سابق</span>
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
                    <button type="submit" class="btn btn-primary fw-bold px-4 shadow-sm">
                        <i class="fas fa-save me-1"></i> حفظ الترتيب الجديد
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection