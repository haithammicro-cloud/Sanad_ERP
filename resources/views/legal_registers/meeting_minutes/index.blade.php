@extends('layouts.app')

@section('content')
<div class="container-fluid px-0">
    <!-- Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4 pb-3 border-bottom">
        <div>
            <h3 class="fw-bold mb-1" style="color: #0f172a;">🏛️ سجل محاضر اجتماعات مجلس الإدارة والجمعية العمومية</h3>
            <p class="text-muted small mb-0">التوثيق القانوني والرسمي للجلسات والقرارات والتوصيات والنصاب طبقاً للائحة الصندوق المعتمدة</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('meeting-minutes.create', ['type' => 'board']) }}" class="btn btn-primary fw-bold shadow-sm d-flex align-items-center gap-2">
                <i class="fas fa-plus-circle"></i> + تسجيل محضر مجلس إدارة
            </a>
            <a href="{{ route('meeting-minutes.create', ['type' => 'general_assembly']) }}" class="btn btn-success fw-bold shadow-sm d-flex align-items-center gap-2">
                <i class="fas fa-users"></i> + تسجيل محضر جمعية عمومية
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
                <div class="text-muted small fw-bold mb-1">إجمالي المحاضر المقيدة</div>
                <div class="fs-3 fw-bold text-dark">{{ number_format($counts['total']) }}</div>
                <div class="text-secondary small mt-1">سجل قانوني رسمي</div>
            </div>
        </div>
        <div class="col-sm-6 col-md-3">
            <div class="card shadow-sm border-0 rounded-3 text-center p-3" style="background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%);">
                <div class="text-primary small fw-bold mb-1">اجتماعات مجلس الإدارة</div>
                <div class="fs-3 fw-bold text-primary">{{ number_format($counts['board']) }}</div>
                <div class="text-primary-emphasis small mt-1">المادة 40 مكرر (1)</div>
            </div>
        </div>
        <div class="col-sm-6 col-md-3">
            <div class="card shadow-sm border-0 rounded-3 text-center p-3" style="background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%);">
                <div class="text-success small fw-bold mb-1">جلسات الجمعية العمومية</div>
                <div class="fs-3 fw-bold text-success">{{ number_format($counts['general_assembly']) }}</div>
                <div class="text-success-emphasis small mt-1">المادة 27 من اللائحة</div>
            </div>
        </div>
        <div class="col-sm-6 col-md-3">
            <div class="card shadow-sm border-0 rounded-3 text-center p-3" style="background: linear-gradient(135deg, #fefce8 0%, #fef08a 100%);">
                <div class="text-warning-emphasis small fw-bold mb-1">المحاضر المعتمدة</div>
                <div class="fs-3 fw-bold text-warning-emphasis">{{ number_format($counts['approved']) }}</div>
                <div class="text-muted small mt-1">مسودة: {{ $counts['draft'] }}</div>
            </div>
        </div>
    </div>

    <!-- Filters & Tabs -->
    <div class="card shadow-sm border-0 rounded-3 mb-4">
        <div class="card-body p-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                <!-- Navigation Tabs -->
                <ul class="nav nav-pills gap-1">
                    <li class="nav-item">
                        <a class="nav-link {{ !request('type') ? 'active bg-dark' : 'text-dark' }} fw-bold py-1 px-3" href="{{ route('meeting-minutes.index') }}">
                            الكل ({{ $counts['total'] }})
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request('type') == 'board' ? 'active bg-primary' : 'text-dark' }} fw-bold py-1 px-3" href="{{ route('meeting-minutes.index', ['type' => 'board']) }}">
                            مجلس الإدارة ({{ $counts['board'] }})
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request('type') == 'general_assembly' ? 'active bg-success' : 'text-dark' }} fw-bold py-1 px-3" href="{{ route('meeting-minutes.index', ['type' => 'general_assembly']) }}">
                            الجمعية العمومية ({{ $counts['general_assembly'] }})
                        </a>
                    </li>
                </ul>

                <!-- Search and Filters Form -->
                <form method="GET" action="{{ route('meeting-minutes.index') }}" class="d-flex flex-wrap align-items-center gap-2">
                    @if(request('type'))
                        <input type="hidden" name="type" value="{{ request('type') }}">
                    @endif
                    <div class="input-group input-group-sm" style="width: 250px;">
                        <input type="text" name="search" class="form-control" placeholder="بحث بالرقم أو القرار..." value="{{ request('search') }}">
                        <button class="btn btn-outline-secondary" type="submit"><i class="fas fa-search"></i></button>
                    </div>
                    <select name="status" class="form-select form-select-sm" style="width: 140px;" onchange="this.form.submit()">
                        <option value="">كل الحالات</option>
                        <option value="draft" {{ request('status') == 'draft' ? 'selected' : '' }}>مسودة</option>
                        <option value="approved" {{ request('status') == 'approved' ? 'selected' : '' }}>معتمد</option>
                        <option value="published" {{ request('status') == 'published' ? 'selected' : '' }}>منشور</option>
                    </select>
                    @if(request('search') || request('status') || request('type'))
                        <a href="{{ route('meeting-minutes.index') }}" class="btn btn-sm btn-outline-danger" title="إعادة تعيين"><i class="fas fa-times"></i></a>
                    @endif
                </form>
            </div>
        </div>
    </div>

    <!-- Minutes Table -->
    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h5 class="fw-bold mb-0 text-dark">📋 سجل الجلسات والقرارات الصادرة</h5>
            <span class="badge bg-light text-dark border">{{ $minutes->total() }} محضر</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="text-center" style="width: 60px;">#</th>
                            <th>رقم الجلسة / المحضر</th>
                            <th>نوع الاجتماع</th>
                            <th>تاريخ ومكان الانعقاد</th>
                            <th>النصاب القانوني</th>
                            <th>موجز القرارات والتوصيات</th>
                            <th>الحالة</th>
                            <th class="text-center" style="width: 160px;">الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($minutes as $minute)
                        <tr>
                            <td class="text-center text-muted fw-bold">{{ $loop->iteration }}</td>
                            <td>
                                <a href="{{ route('meeting-minutes.show', $minute->id) }}" class="fw-bold text-dark text-decoration-none">
                                    {{ $minute->session_number }}
                                </a>
                                @if($minute->meeting_type == 'general_assembly')
                                    <div class="small text-muted">
                                        {{ $minute->assembly_nature == 'extraordinary' ? 'جمعية غير عادية' : 'جمعية عادية' }}
                                    </div>
                                @endif
                            </td>
                            <td>
                                @if($minute->meeting_type == 'board')
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1">👔 مجلس إدارة</span>
                                @else
                                    <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">👥 جمعية عمومية</span>
                                @endif
                            </td>
                            <td>
                                <div class="fw-bold text-dark">{{ $minute->meeting_date?->format('Y-m-d') }}</div>
                                <div class="small text-muted"><i class="fas fa-map-marker-alt me-1 text-danger"></i> {{ $minute->location ?? 'مقر الصندوق' }}</div>
                            </td>
                            <td>
                                @if($minute->quorum_met)
                                    <span class="badge bg-success-subtle text-success border border-success px-2 py-1 mb-1">
                                        <i class="fas fa-check-circle me-1"></i> نصاب مكتمل
                                    </span>
                                @else
                                    <span class="badge bg-danger-subtle text-danger border border-danger px-2 py-1 mb-1">
                                        <i class="fas fa-exclamation-triangle me-1"></i> غير مكتمل
                                    </span>
                                @endif
                                @if($minute->attendees_count && $minute->total_members_count)
                                    <div class="small text-muted">
                                        حضور {{ $minute->attendees_count }} من أصل {{ $minute->total_members_count }} ({{ $minute->attendance_rate }}%)
                                    </div>
                                @endif
                            </td>
                            <td style="max-width: 280px;">
                                <div class="text-truncate fw-semibold text-dark small" title="{{ $minute->decisions }}">
                                    <strong>القرارات:</strong> {{ Str::limit($minute->decisions, 70) }}
                                </div>
                                @if($minute->recommendations)
                                    <div class="text-truncate text-muted small mt-1" title="{{ $minute->recommendations }}">
                                        <strong>التوصيات:</strong> {{ Str::limit($minute->recommendations, 60) }}
                                    </div>
                                @endif
                            </td>
                            <td>
                                @php $badge = $minute->status_badge; @endphp
                                <span class="badge {{ $badge['class'] }} px-2 py-1">{{ $badge['label'] }}</span>
                            </td>
                            <td class="text-center">
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('meeting-minutes.show', $minute->id) }}" class="btn btn-outline-primary" title="عرض التفاصيل">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="{{ route('meeting-minutes.print', $minute->id) }}" target="_blank" class="btn btn-outline-secondary" title="طباعة رسمية">
                                        <i class="fas fa-print"></i>
                                    </a>
                                    <a href="{{ route('meeting-minutes.edit', $minute->id) }}" class="btn btn-outline-dark" title="تعديل">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <form action="{{ route('meeting-minutes.destroy', $minute->id) }}" method="POST" class="d-inline" onsubmit="return confirm('هل أنت متأكد من حذف هذا المحضر الرسمي نهائياً؟');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger" title="حذف">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <div class="fs-1 mb-2">🏛️</div>
                                <h6>لا توجد محاضر جلسات مسجلة تطابق خيارات البحث</h6>
                                <p class="small text-secondary mb-3">يمكنك تسجيل أول محضر جلسة لمجلس الإدارة أو الجمعية العمومية الآن</p>
                                <a href="{{ route('meeting-minutes.create') }}" class="btn btn-primary btn-sm fw-bold">
                                    + تسجيل محضر جديد
                                </a>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($minutes->hasPages())
        <div class="card-footer bg-white py-2">
            {{ $minutes->links() }}
        </div>
        @endif
    </div>
</div>
@endsection