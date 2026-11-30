@extends('layouts.app')

@section('content')
<div class="row">
    <div class="col-12 mb-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h4 class="fw-bold mb-0 text-dark"><i class="fas fa-sitemap text-primary me-2"></i>إدارة الهيكل التنظيمي والبيانات الأساسية</h4>
            <p class="text-muted mb-0 small">التحكم المركزي في الجهات، الإدارات، الأقسام، والمسميات الوظيفية واستيرادها وربطها بالأعضاء</p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('organization.template') }}" class="btn btn-outline-primary btn-sm fw-bold shadow-sm">
                <i class="fas fa-file-excel me-1"></i> تحميل قالب الإكسيل
            </a>
            @can('settings.organization.manage')
            <button type="button" class="btn btn-success btn-sm fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#importOrgModal">
                <i class="fas fa-file-import me-1"></i> استيراد الهيكل التنظيمي بالإكسيل
            </button>
            @endcan
            <a href="{{ route('members.index') }}" class="btn btn-outline-secondary btn-sm fw-bold shadow-sm">
                <i class="fas fa-users me-1"></i> العودة لسجل الأعضاء
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="col-12"><div class="alert alert-success">{{ session('success') }}</div></div>
    @endif
    @if($errors->any())
        <div class="col-12"><div class="alert alert-danger">{{ $errors->first() }}</div></div>
    @endif

    <!-- التبويبات -->
    <div class="col-12">
        <ul class="nav nav-pills mb-4 gap-2" id="orgTabs" role="tablist">
            <li class="nav-item">
                <button class="nav-link active fw-bold" id="entities-tab" data-bs-toggle="tab" data-bs-target="#entities" type="button">🏢 الجهات ({{ $entities->count() }})</button>
            </li>
            <li class="nav-item">
                <button class="nav-link fw-bold" id="departments-tab" data-bs-toggle="tab" data-bs-target="#departments" type="button">📂 القطاعات / الإدارات ({{ $departments->count() }})</button>
            </li>
            <li class="nav-item">
                <button class="nav-link fw-bold" id="sections-tab" data-bs-toggle="tab" data-bs-target="#sections" type="button">🏷️ الأقسام ({{ $sections->count() }})</button>
            </li>
            <li class="nav-item">
                <button class="nav-link fw-bold" id="jobs-tab" data-bs-toggle="tab" data-bs-target="#jobs" type="button">💼 المسميات الوظيفية ({{ $jobTitles->count() }})</button>
            </li>
        </ul>

        <div class="tab-content" id="orgTabsContent">
            <!-- 1. الجهات -->
            <div class="tab-pane fade show active" id="entities">
                @include('settings.partials.org_table', ['items' => $entities, 'type' => 'entity', 'title' => 'الجهة', 'entities' => $entities])
            </div>

            <!-- 2. الإدارات -->
            <div class="tab-pane fade" id="departments">
                @include('settings.partials.org_table', ['items' => $departments, 'type' => 'department', 'title' => 'القطاع / الإدارة', 'entities' => $entities])
            </div>

            <!-- 3. الأقسام -->
            <div class="tab-pane fade" id="sections">
                @include('settings.partials.org_table', ['items' => $sections, 'type' => 'section', 'title' => 'القسم', 'entities' => $entities])
            </div>

            <!-- 4. الوظائف -->
            <div class="tab-pane fade" id="jobs">
                @include('settings.partials.org_table', ['items' => $jobTitles, 'type' => 'job_title', 'title' => 'المسمى الوظيفي', 'entities' => $entities])
            </div>
        </div>
    </div>
</div>

<!-- Modal: استيراد الهيكل التنظيمي بالإكسيل -->
<div class="modal fade" id="importOrgModal" tabindex="-1" aria-labelledby="importOrgModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-success text-white py-3">
                <h5 class="modal-title fw-bold" id="importOrgModalLabel">
                    <i class="fas fa-file-import me-2"></i>استيراد الهيكل التنظيمي بالإكسيل
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('organization.import') }}" method="POST" enctype="multipart/form-data" id="importOrgForm">
                @csrf
                <div class="modal-body p-4">
                    <p class="text-muted small mb-3">
                        يمكنك استيراد وتحديث شجرة الهيكل التنظيمي دفعة واحدة (الجهات، الإدارات، الأقسام، والوظائف) مع إمكانية ربطها بملفات الأعضاء تلقائياً.
                    </p>

                    <div class="alert alert-light border small mb-3">
                        <strong class="d-block mb-1 text-primary"><i class="fas fa-info-circle me-1"></i>الأعمدة المتوقعة بملف الإكسيل:</strong>
                        <ol class="mb-0 ps-3">
                            <li><strong>الجهة:</strong> اسم الهيئة / الوزارة / الشركة التابع لها.</li>
                            <li><strong>نوع الجهة:</strong> داخلية أو خارجية.</li>
                            <li><strong>القطاع / الإدارة:</strong> اسم الإدارة العامة أو القطاع.</li>
                            <li><strong>القسم:</strong> القسم الفرعي (اختياري).</li>
                            <li><strong>المسمى الوظيفي:</strong> الوظيفة (اختياري).</li>
                            <li><strong>الرقم القومي للعضو:</strong> (14 رقماً - اختياري لربط العضو بالهيكل آلياً).</li>
                        </ol>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">اختر ملف الإكسيل (.xlsx, .xls, .csv): <span class="text-danger">*</span></label>
                        <input type="file" name="file" class="form-control" accept=".xlsx,.xls,.csv" required>
                    </div>

                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" name="link_members" value="1" id="linkMembersCheck" checked>
                        <label class="form-check-label fw-bold small text-dark" for="linkMembersCheck">
                            تحديث وربط ملفات الأعضاء المسجلين بالهيكل تلقائياً عند ورود الرقم القومي بالسطر
                        </label>
                    </div>

                    <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                        <a href="{{ route('organization.template') }}" class="btn btn-link text-decoration-none p-0 small fw-bold">
                            <i class="fas fa-download me-1"></i> تحميل نموذج فارغ للاسترشاد
                        </a>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-success btn-sm fw-bold px-3" id="importOrgSubmitBtn">
                        <i class="fas fa-upload me-1"></i> بدء الاستيراد والربط
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const orgForm = document.getElementById('importOrgForm');
    const orgBtn = document.getElementById('importOrgSubmitBtn');
    if (orgForm && orgBtn) {
        orgForm.addEventListener('submit', function () {
            orgBtn.disabled = true;
            orgBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> جاري المعالجة والربط...';
        });
    }
});
</script>
@endsection