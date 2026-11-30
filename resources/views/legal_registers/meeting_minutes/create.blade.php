@extends('layouts.app')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4 pb-3 border-bottom">
        <div>
            <h3 class="fw-bold mb-1" style="color: #0f172a;">✍️ تسجيل محضر اجتماع جديد</h3>
            <p class="text-muted small mb-0">توثيق وقائع الجلسة، القرارات، التوصيات، والتحقق الآلي من النصاب القانوني</p>
        </div>
        <div>
            <a href="{{ route('meeting-minutes.index') }}" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-right me-1"></i> العودة لسجل المحاضر
            </a>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger shadow-sm border-0 border-start border-4 border-danger mb-4">
            <h6 class="fw-bold mb-2"><i class="fas fa-exclamation-circle me-1"></i> يرجى تصحيح الأخطاء التالية:</h6>
            <ul class="mb-0 small">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('meeting-minutes.store') }}" method="POST" id="minuteForm">
        @csrf

        <!-- 1. نوع الاجتماع والبيانات الأساسية -->
        <div class="card shadow-sm border-0 rounded-3 mb-4">
            <div class="card-header bg-primary text-white py-3">
                <h5 class="fw-bold mb-0"><i class="fas fa-info-circle me-2"></i> 1. تصنيف وبيانات الانعقاد</h5>
            </div>
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label fw-bold">نوع الاجتماع <span class="text-danger">*</span></label>
                        <select name="meeting_type" id="meetingTypeSelect" class="form-select form-select-lg fw-bold" required onchange="toggleMeetingType(this.value)">
                            <option value="board" {{ (old('meeting_type', $type) == 'board') ? 'selected' : '' }}>👔 اجتماع مجلس إدارة (المادة 40 مكرر 1)</option>
                            <option value="general_assembly" {{ (old('meeting_type', $type) == 'general_assembly') ? 'selected' : '' }}>👥 اجتماع جمعية عمومية (المادة 27)</option>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-bold">رقم وتوصيف الجلسة <span class="text-danger">*</span></label>
                        <input type="text" name="session_number" class="form-control form-control-lg" required 
                               value="{{ old('session_number', 'الجلسة رقم ( ) لسنة ' . date('Y')) }}" 
                               placeholder="مثال: الجلسة رقم (3) لسنة 2026">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-bold">تاريخ الانعقاد <span class="text-danger">*</span></label>
                        <input type="date" name="meeting_date" class="form-control form-control-lg" required 
                               value="{{ old('meeting_date', date('Y-m-d')) }}">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold">مكان ومقر الانعقاد</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="fas fa-map-marker-alt text-danger"></i></span>
                            <input type="text" name="location" class="form-control" value="{{ old('location', 'المقر الرئيسي للصندوق') }}" placeholder="مقر الصندوق / قاعة المؤتمرات...">
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold">حالة المحضر والاعتماد <span class="text-danger">*</span></label>
                        <select name="status" class="form-select" required>
                            <option value="draft" {{ old('status') == 'draft' ? 'selected' : '' }}>📝 مسودة (تحت المراجعة والتدقيق)</option>
                            <option value="approved" {{ old('status', 'approved') == 'approved' ? 'selected' : '' }}>✅ معتمد وموقع رسمياً</option>
                            <option value="published" {{ old('status') == 'published' ? 'selected' : '' }}>📢 منشور ومعمم للأعضاء</option>
                        </select>
                    </div>

                    <!-- حقول خاصة بالجمعية العمومية فقط -->
                    <div class="col-12" id="generalAssemblyOptions" style="display: {{ (old('meeting_type', $type) == 'general_assembly') ? 'block' : 'none' }};">
                        <div class="p-3 bg-light rounded-3 border">
                            <h6 class="fw-bold text-success mb-3"><i class="fas fa-users-cog me-1"></i> محددات الجمعية العمومية (المادة 27)</h6>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">طبيعة الجمعية العمومية</label>
                                    <select name="assembly_nature" class="form-select">
                                        <option value="ordinary" {{ old('assembly_nature') == 'ordinary' ? 'selected' : '' }}>جمعية عمومية عادية (سنوية)</option>
                                        <option value="extraordinary" {{ old('assembly_nature') == 'extraordinary' ? 'selected' : '' }}>جمعية عمومية غير عادية (طارئة لتعديل اللائحة)</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">موعد الدعوة</label>
                                    <select name="assembly_call" id="assemblyCall" class="form-select" onchange="calcQuorum()">
                                        <option value="first_call" {{ old('assembly_call') == 'first_call' ? 'selected' : '' }}>الدعوة الأولى (الأغلبية المطلقة للأعضاء المسددين)</option>
                                        <option value="second_call" {{ old('assembly_call') == 'second_call' ? 'selected' : '' }}>الدعوة الثانية (10% أو 50 عضواً أيهما أقل)</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. النصاب القانوني وكشف الحضور -->
        <div class="card shadow-sm border-0 rounded-3 mb-4">
            <div class="card-header bg-dark text-white py-3 d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0"><i class="fas fa-user-check me-2"></i> 2. النصاب القانوني وكشف الحضور والغياب</h5>
                <span id="quorumBadge" class="badge bg-secondary px-3 py-2 fs-6">جاري الحساب...</span>
            </div>
            <div class="card-body p-4">
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <label class="form-label fw-bold">إجمالي الأعضاء المدعوين <span class="text-danger">*</span></label>
                        <input type="number" name="total_members_count" id="totalMembersInput" class="form-control form-control-lg fw-bold" 
                               value="{{ old('total_members_count', $totalMembersCount) }}" min="1" required oninput="calcQuorum()">
                        <div class="form-text small" id="totalHelpText">
                            {{ (old('meeting_type', $type) == 'general_assembly') ? 'إجمالي الأعضاء العاملين المسددين لاشتراكاتهم' : 'إجمالي عدد أعضاء مجلس الإدارة' }}
                        </div>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-bold">عدد الحاضرين الفعلي <span class="text-danger">*</span></label>
                        <input type="number" name="attendees_count" id="attendeesCountInput" class="form-control form-control-lg fw-bold" 
                               value="{{ old('attendees_count', (old('meeting_type', $type) == 'board' ? $totalMembersCount : '')) }}" min="0" required oninput="calcQuorum()">
                        <div class="form-text small">عدد الأعضاء الذين وقعوا في كشف الحضور</div>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-bold">نسبة الحضور المحققة</label>
                        <div class="input-group input-group-lg">
                            <input type="text" id="attendanceRateDisplay" class="form-control fw-bold bg-light" readonly value="0 %">
                            <span class="input-group-text bg-light"><i class="fas fa-percentage"></i></span>
                        </div>
                        <div class="form-text small" id="quorumLegalNote">طبقاً للقواعد المنظمة</div>
                    </div>
                </div>

                @if($boardMembers->isNotEmpty())
                <div class="mb-3 p-3 bg-light rounded-3 border" id="quickBoardMembersPicker">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fw-bold small text-primary"><i class="fas fa-users me-1"></i> أعضاء مجلس الإدارة المسجلين (انقر للإضافة السريعة للحضور):</span>
                        <button type="button" class="btn btn-xs btn-outline-primary py-0" onclick="addAllBoardMembers()">إضافة الكل للحاضرين</button>
                    </div>
                    <div class="d-flex flex-wrap gap-1">
                        @foreach($boardMembers as $bm)
                            <button type="button" class="btn btn-sm btn-outline-secondary py-1 px-2" onclick="appendAttendee('{{ $bm->name }} ({{ $bm->position }})')">
                                + {{ $bm->name }} <small class="text-muted">({{ $bm->position }})</small>
                            </button>
                        @endforeach
                    </div>
                </div>
                @endif

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-bold text-success"><i class="fas fa-check-circle me-1"></i> أسماء الحاضرين</label>
                        <textarea name="attendees" id="attendeesText" class="form-control" rows="4" placeholder="اكتب أسماء الحاضرين مفصولة بأسطر أو فواصل...">{{ old('attendees') }}</textarea>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold text-danger"><i class="fas fa-times-circle me-1"></i> المعتذرون والغائبون</label>
                        <textarea name="absentees" class="form-control" rows="4" placeholder="اكتب أسماء المعتذرين وأسباب الاعتذار إن وجدت...">{{ old('absentees') }}</textarea>
                    </div>
                </div>
            </div>
        </div>

        <!-- 3. جدول الأعمال، القرارات، والتوصيات -->
        <div class="card shadow-sm border-0 rounded-3 mb-4">
            <div class="card-header bg-secondary text-white py-3">
                <h5 class="fw-bold mb-0"><i class="fas fa-file-alt me-2"></i> 3. جدول الأعمال، القرارات الصادرة، والتوصيات</h5>
            </div>
            <div class="card-body p-4">
                <div class="mb-4">
                    <label class="form-label fw-bold">بنود جدول الأعمال (Agenda)</label>
                    <textarea name="agenda" class="form-control" rows="3" placeholder="1- التصديق على المحضر السابق.&#10;2- مناقشة طلبات القروض وصرف المزايا.&#10;3- الموقف المالي وحسابات البنوك.">{{ old('agenda') }}</textarea>
                </div>

                <div class="mb-4">
                    <label class="form-label fw-bold text-primary fs-5">القرارات المتخذة الصادرة عن الجلسة <span class="text-danger">*</span></label>
                    <textarea name="decisions" class="form-control" rows="6" required placeholder="اكتب القرارات المعتمدة بدقة، مثال:&#10;1- الموافقة على اعتماد مذكرات القروض أرقام (...) بقيمة إجمالية (...).&#10;2- الموافقة على صرف الميزة التأمينية للعضو (...) بمبلغ (...).&#10;3- اعتماد التقرير المالي للشهر المنتهي.">{{ old('decisions') }}</textarea>
                </div>

                <div class="row g-3">
                    <div class="col-md-7">
                        <label class="form-label fw-bold text-dark">التوصيات والملاحظات الإدارية (Recommendations)</label>
                        <textarea name="recommendations" class="form-control" rows="4" placeholder="التوصيات الموجهة للإدارة التنفيذية أو اللجان النوعية...">{{ old('recommendations') }}</textarea>
                    </div>

                    <div class="col-md-5">
                        <label class="form-label fw-bold text-dark">نتائج التصويت والاقتراع</label>
                        <textarea name="voting_results" class="form-control" rows="4" placeholder="مثال: تمت الموافقة بالإجماع لكافة البنود / أو موافقة أغلبية 5 أصوات مع امتناع صوت واحد.">{{ old('voting_results', 'صدرت القرارات بإجماع آراء السادة الحاضرين.') }}</textarea>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-5">
            <button type="submit" class="btn btn-success btn-lg px-5 fw-bold shadow">
                <i class="fas fa-save me-2"></i> حفظ واعتماد المحضر الرسمي
            </button>
            <a href="{{ route('meeting-minutes.index') }}" class="btn btn-secondary px-4">إلغاء</a>
        </div>
    </form>
</div>

@push('scripts')
<script>
function toggleMeetingType(type) {
    const gaBox = document.getElementById('generalAssemblyOptions');
    const totalHelp = document.getElementById('totalHelpText');
    const boardQuick = document.getElementById('quickBoardMembersPicker');

    if (type === 'general_assembly') {
        gaBox.style.display = 'block';
        totalHelp.innerText = 'إجمالي الأعضاء العاملين المسددين لاشتراكاتهم';
        if (boardQuick) boardQuick.style.display = 'none';
        document.getElementById('totalMembersInput').value = {{ \App\Models\Member::count() }};
    } else {
        gaBox.style.display = 'none';
        totalHelp.innerText = 'إجمالي عدد أعضاء مجلس الإدارة';
        if (boardQuick) boardQuick.style.display = 'block';
        document.getElementById('totalMembersInput').value = {{ $boardMembers->count() > 0 ? $boardMembers->count() : 7 }};
    }
    calcQuorum();
}

function calcQuorum() {
    const type = document.getElementById('meetingTypeSelect').value;
    const total = parseInt(document.getElementById('totalMembersInput').value) || 0;
    const attendees = parseInt(document.getElementById('attendeesCountInput').value) || 0;
    const rateElem = document.getElementById('attendanceRateDisplay');
    const badge = document.getElementById('quorumBadge');
    const note = document.getElementById('quorumLegalNote');

    if (total <= 0) {
        rateElem.value = '0 %';
        badge.className = 'badge bg-secondary px-3 py-2 fs-6';
        badge.innerText = 'البيانات غير مكتملة';
        return;
    }

    const rate = ((attendees / total) * 100).toFixed(1);
    rateElem.value = rate + ' %';

    if (type === 'board') {
        // مادة 40 مكرر 1: الأغلبية المطلقة (أكثر من 50%)
        const required = Math.floor(total / 2) + 1;
        if (attendees >= required) {
            badge.className = 'badge bg-success px-3 py-2 fs-6';
            badge.innerHTML = '<i class="fas fa-check-circle me-1"></i> النصاب مكتمل قانونياً';
            note.innerHTML = `<span class="text-success fw-bold">✓ مستوفي لنص المادة 40 مكرر (1): يلزم حضور ${required} على الأقل وحضر ${attendees}</span>`;
        } else {
            badge.className = 'badge bg-danger px-3 py-2 fs-6';
            badge.innerHTML = '<i class="fas fa-times-circle me-1"></i> النصاب غير مكتمل';
            note.innerHTML = `<span class="text-danger fw-bold">✗ غير مكتمل: يلزم حضور ${required} عضواً على الأقل</span>`;
        }
    } else {
        // مادة 27: جمعية عمومية
        const call = document.getElementById('assemblyCall') ? document.getElementById('assemblyCall').value : 'first_call';
        if (call === 'second_call') {
            // الدعوة الثانية: 10% أو 50 عضواً أيهما أقل
            const tenPercent = Math.ceil(total * 0.10);
            const required = Math.min(50, tenPercent);
            if (attendees >= required) {
                badge.className = 'badge bg-success px-3 py-2 fs-6';
                badge.innerHTML = '<i class="fas fa-check-circle me-1"></i> النصاب مكتمل (دعوة ثانية)';
                note.innerHTML = `<span class="text-success fw-bold">✓ مستوفي للمادة 27 (دعوة ثانية): يلزم حضور ${required} عضواً وحضر ${attendees}</span>`;
            } else {
                badge.className = 'badge bg-danger px-3 py-2 fs-6';
                badge.innerHTML = '<i class="fas fa-times-circle me-1"></i> النصاب غير مكتمل';
                note.innerHTML = `<span class="text-danger fw-bold">✗ غير مكتمل: يلزم حضور ${required} عضواً بالدعوة الثانية</span>`;
            }
        } else {
            // الدعوة الأولى: الأغلبية المطلقة
            const required = Math.floor(total / 2) + 1;
            if (attendees >= required) {
                badge.className = 'badge bg-success px-3 py-2 fs-6';
                badge.innerHTML = '<i class="fas fa-check-circle me-1"></i> النصاب مكتمل (أغلبية مطلقة)';
                note.innerHTML = `<span class="text-success fw-bold">✓ مستوفي للمادة 27 (دعوة أولى): يلزم حضور ${required} عضواً</span>`;
            } else {
                badge.className = 'badge bg-warning text-dark px-3 py-2 fs-6';
                badge.innerHTML = '<i class="fas fa-exclamation-triangle me-1"></i> النصاب غير مكتمل (تؤجل الجلسة)';
                note.innerHTML = `<span class="text-danger fw-bold">تؤجل للدعوة الثانية لعدم اكتمال الأغلبية المطلقة (${required} عضواً)</span>`;
            }
        }
    }
}

function appendAttendee(name) {
    const txt = document.getElementById('attendeesText');
    if (txt.value.includes(name)) return;
    if (txt.value.trim() === '') {
        txt.value = name;
    } else {
        txt.value = txt.value.trim() + '\n' + name;
    }
}

function addAllBoardMembers() {
    const txt = document.getElementById('attendeesText');
    const members = [
        @foreach($boardMembers as $bm)
            "{{ $bm->name }} ({{ $bm->position }})",
        @endforeach
    ];
    txt.value = members.join('\n');
}

document.addEventListener('DOMContentLoaded', function() {
    calcQuorum();
});
</script>
@endpush
@endsection