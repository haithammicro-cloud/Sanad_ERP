@extends('layouts.app')

@section('content')
<div class="container-fluid px-0">
    <!-- Top Action Bar -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4 pb-3 border-bottom">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                @if($meetingMinute->meeting_type == 'board')
                    <span class="badge bg-primary px-3 py-1 fs-6">👔 محضر اجتماع مجلس إدارة</span>
                @else
                    <span class="badge bg-success px-3 py-1 fs-6">
                        👥 محضر اجتماع جمعية عمومية ({{ $meetingMinute->assembly_nature == 'extraordinary' ? 'غير عادية' : 'عادية' }})
                    </span>
                @endif
                @php $badge = $meetingMinute->status_badge; @endphp
                <span class="badge {{ $badge['class'] }} px-3 py-1 fs-6">{{ $badge['label'] }}</span>
            </div>
            <h3 class="fw-bold mb-0 text-dark">{{ $meetingMinute->session_number }}</h3>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('meeting-minutes.print', $meetingMinute->id) }}" target="_blank" class="btn btn-dark fw-bold shadow-sm d-flex align-items-center gap-2">
                <i class="fas fa-print"></i> 🖨️ طباعة المحضر الرسمي المعتمد
            </a>
            <a href="{{ route('meeting-minutes.edit', $meetingMinute->id) }}" class="btn btn-outline-primary fw-bold">
                <i class="fas fa-edit me-1"></i> تعديل
            </a>
            <a href="{{ route('meeting-minutes.index') }}" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-right me-1"></i> العودة للسجل
            </a>
            <form action="{{ route('meeting-minutes.destroy', $meetingMinute->id) }}" method="POST" class="d-inline" onsubmit="return confirm('هل أنت متأكد من حذف هذا المحضر نهائياً؟');">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-outline-danger" title="حذف">
                    <i class="fas fa-trash"></i>
                </button>
            </form>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm border-0 border-start border-4 border-success mb-4" role="alert">
            <i class="fas fa-check-circle me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="row g-4 mb-4">
        <!-- Main Content (Agenda, Decisions, Recommendations) -->
        <div class="col-lg-8">
            <!-- 1. القرارات الصادرة المعتمدة -->
            <div class="card shadow-sm border-0 rounded-3 mb-4">
                <div class="card-header bg-primary text-white py-3 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0"><i class="fas fa-gavel me-2"></i> القرارات الصادرة عن الجلسة</h5>
                    <span class="badge bg-white text-primary fw-bold">ملزمة ومعتمدة</span>
                </div>
                <div class="card-body p-4">
                    <div class="bg-light p-4 rounded-3 border-start border-4 border-primary" style="white-space: pre-line; line-height: 1.8; font-size: 1.05rem;">
                        {{ $meetingMinute->decisions }}
                    </div>
                </div>
            </div>

            <!-- 2. التوصيات والمناقشات -->
            @if($meetingMinute->recommendations)
            <div class="card shadow-sm border-0 rounded-3 mb-4">
                <div class="card-header bg-secondary text-white py-3">
                    <h5 class="fw-bold mb-0"><i class="fas fa-lightbulb me-2"></i> التوصيات والملاحظات الإدارية</h5>
                </div>
                <div class="card-body p-4">
                    <div class="p-3 bg-light rounded-3 border-start border-4 border-secondary" style="white-space: pre-line; line-height: 1.8;">
                        {{ $meetingMinute->recommendations }}
                    </div>
                </div>
            </div>
            @endif

            <!-- 3. جدول الأعمال (Agenda) -->
            @if($meetingMinute->agenda)
            <div class="card shadow-sm border-0 rounded-3 mb-4">
                <div class="card-header bg-white py-3 border-bottom">
                    <h5 class="fw-bold mb-0 text-dark"><i class="fas fa-list-ol me-2 text-primary"></i> بنود جدول الأعمال المعتمدة</h5>
                </div>
                <div class="card-body p-4">
                    <div style="white-space: pre-line; line-height: 1.8;">
                        {{ $meetingMinute->agenda }}
                    </div>
                </div>
            </div>
            @endif

            <!-- 4. نتائج التصويت -->
            @if($meetingMinute->voting_results)
            <div class="card shadow-sm border-0 rounded-3 mb-4">
                <div class="card-header bg-white py-3 border-bottom">
                    <h5 class="fw-bold mb-0 text-dark"><i class="fas fa-vote-yea me-2 text-success"></i> نتائج التصويت والاقتراع</h5>
                </div>
                <div class="card-body p-4">
                    <div class="alert alert-info border-0 mb-0 d-flex align-items-center gap-2">
                        <i class="fas fa-info-circle fs-5"></i>
                        <span>{{ $meetingMinute->voting_results }}</span>
                    </div>
                </div>
            </div>
            @endif
        </div>

        <!-- Sidebar / Meta Details (Quorum, Attendees, Signatures) -->
        <div class="col-lg-4">
            <!-- بطاقة صحة الانعقاد والنصاب القانوني -->
            <div class="card shadow-sm border-0 rounded-3 mb-4">
                <div class="card-header bg-dark text-white py-3">
                    <h5 class="fw-bold mb-0"><i class="fas fa-balance-scale me-2"></i> بيان النصاب القانوني للانعقاد</h5>
                </div>
                <div class="card-body p-4">
                    <div class="text-center mb-3">
                        @if($meetingMinute->quorum_met)
                            <div class="display-6 text-success mb-2"><i class="fas fa-check-circle"></i></div>
                            <h5 class="fw-bold text-success mb-1">النصاب مكتمل قانونياً</h5>
                            <span class="badge bg-success-subtle text-success border border-success px-3 py-1">انعقاد صحيح ونافذ قانوناً</span>
                        @else
                            <div class="display-6 text-danger mb-2"><i class="fas fa-times-circle"></i></div>
                            <h5 class="fw-bold text-danger mb-1">النصاب غير مكتمل</h5>
                            <span class="badge bg-danger-subtle text-danger border border-danger px-3 py-1">غير مستوفي للنصاب المطلوب</span>
                        @endif
                    </div>

                    <div class="p-3 bg-light rounded-3 mb-3 border">
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted small">تاريخ الانعقاد:</span>
                            <span class="fw-bold text-dark">{{ $meetingMinute->meeting_date?->format('Y-m-d') }}</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted small">مقر الانعقاد:</span>
                            <span class="fw-bold text-dark">{{ $meetingMinute->location ?? 'المقر الرئيسي للصندوق' }}</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted small">إجمالي الأعضاء المدعوين:</span>
                            <span class="fw-bold text-dark">{{ number_format($meetingMinute->total_members_count ?? 0) }}</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted small">عدد الحاضرين الفعلي:</span>
                            <span class="fw-bold text-success">{{ number_format($meetingMinute->attendees_count ?? 0) }}</span>
                        </div>
                        <div class="d-flex justify-content-between pt-2 border-top">
                            <span class="text-muted small">نسبة الحضور:</span>
                            <span class="fw-bold text-primary">{{ $meetingMinute->attendance_rate }} %</span>
                        </div>
                    </div>

                    <div class="small text-muted p-2 bg-white rounded border">
                        <i class="fas fa-book me-1 text-primary"></i>
                        @if($meetingMinute->meeting_type == 'board')
                            <strong>المادة 40 مكرر (1):</strong> يشترط لصحة انعقاد مجلس الإدارة حضور الأغلبية المطلقة لأعضائه.
                        @else
                            <strong>المادة 27:</strong> يشترط لصحة انعقاد الجمعية العمومية اكتمال النصاب القانوني للأعضاء المسددين لاشتراكاتهم.
                        @endif
                    </div>
                </div>
            </div>

            <!-- كشف الحضور والغياب -->
            <div class="card shadow-sm border-0 rounded-3 mb-4">
                <div class="card-header bg-white py-3 border-bottom">
                    <h5 class="fw-bold mb-0 text-dark"><i class="fas fa-users me-2 text-primary"></i> كشف الحضور والاعتذارات</h5>
                </div>
                <div class="card-body p-4">
                    <h6 class="fw-bold text-success small mb-2"><i class="fas fa-user-check me-1"></i> الحاضرون بالجلسة:</h6>
                    <div class="p-3 bg-light rounded-3 mb-3 border small" style="white-space: pre-line; max-height: 200px; overflow-y: auto;">
                        {{ $meetingMinute->attendees ?: 'لم يتم تدوين قائمة مفصلة بالأسماء (اكتفي بالعدد في كشف الحضور).' }}
                    </div>

                    @if($meetingMinute->absentees)
                    <h6 class="fw-bold text-danger small mb-2"><i class="fas fa-user-times me-1"></i> المعتذرون والغائبون:</h6>
                    <div class="p-3 bg-light rounded-3 border small text-muted" style="white-space: pre-line;">
                        {{ $meetingMinute->absentees }}
                    </div>
                    @endif
                </div>
            </div>

            <!-- التوقيعات الرسمية -->
            <div class="card shadow-sm border-0 rounded-3 mb-4">
                <div class="card-header bg-white py-3 border-bottom">
                    <h5 class="fw-bold mb-0 text-dark"><i class="fas fa-signature me-2 text-dark"></i> التوقيعات والاعتماد الرسمي</h5>
                </div>
                <div class="card-body p-4 text-center">
                    <div class="row g-3">
                        <div class="col-6">
                            <div class="border p-3 rounded-3 bg-light">
                                <div class="fw-bold small text-muted mb-4">أمين السر / سكرتير المجلس</div>
                                <div class="border-top pt-2 small text-dark fw-bold">.........................</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="border p-3 rounded-3 bg-light">
                                <div class="fw-bold small text-muted mb-4">رئيس مجلس الإدارة</div>
                                <div class="border-top pt-2 small text-dark fw-bold">.........................</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
