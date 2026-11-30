@extends('layouts.app')

@section('content')
<div class="container-fluid py-3">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h3 class="fw-bold text-dark mb-1">
                <i class="fas fa-landmark text-primary me-2"></i>منظومة النماذج والتقارير الرقابية (الهيئة العامة للرقابة المالية)
            </h3>
            <p class="text-muted small mb-0">
                إعداد ومتابعة وتصدير النماذج الدورية لصناديق التأمين الخاصة وفق اشتراطات الهيئة العامة للرقابة المالية (FRA) والجهاز المركزي للمحاسبات
            </p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('reports.index') }}" class="btn btn-outline-secondary btn-sm fw-bold shadow-sm">
                <i class="fas fa-chart-line me-1"></i> العودة لمركز التقارير
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success border-0 shadow-sm d-flex align-items-center gap-2 mb-4">
            <i class="fas fa-check-circle fs-5"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <!-- Cards for Form 2 & Form 6 -->
    <div class="row g-4 mb-4">
        <!-- نموذج 2 صناديق -->
        <div class="col-lg-6">
            <div class="card h-100 border-0 shadow-sm" style="border-top: 4px solid #0d6efd !important;">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <span class="badge bg-primary px-3 py-2">اللائحة والدراسات</span>
                    <h5 class="fw-bold mb-0 text-primary">
                        <i class="fas fa-scroll me-2"></i>نموذج رقم (2) صناديق
                    </h5>
                </div>
                <div class="card-body d-flex flex-column">
                    <h6 class="fw-bold text-dark mb-2">حصر التعديلات اللائحية التي تمت الموافقة عليها</h6>
                    <p class="text-muted small mb-4">
                        نموذج رقابي رسمي ومرن لحصر كافة التعديلات التي طرأت على نصوص ومواد اللائحة الأساسية (قرار 548 لسنة 1994) مع ربطها بقرارات موافقة الرقابة المالية والدراسات الاكتوارية المعتمدة.
                    </p>
                    <div class="bg-light p-3 rounded mb-4 border small">
                        <div class="fw-bold text-dark mb-1"><i class="fas fa-check-double text-success me-1"></i>المميزات التفاعلية:</div>
                        <ul class="mb-0 ps-3 text-muted">
                            <li>جلب تلقائي لبنود التعديلات والمواد الاكتوارية من إعدادات اللائحة.</li>
                            <li>مرونة كاملة لإضافة، تعديل، أو حذف أي مادة بالنموذج.</li>
                            <li>طباعة رسمية جاهزة للاعتماد وتصدير فوري لملف إكسيل معتمد.</li>
                        </ul>
                    </div>
                    <div class="mt-auto d-flex gap-2">
                        <a href="{{ route('reports.regulatory.form2') }}" class="btn btn-primary btn-sm flex-grow-1 fw-bold shadow-sm">
                            <i class="fas fa-pen-to-square me-1"></i> فتح وتحرير نموذج (2)
                        </a>
                        <a href="{{ route('reports.regulatory.form2.print') }}" target="_blank" class="btn btn-outline-primary btn-sm fw-bold shadow-sm">
                            <i class="fas fa-print me-1"></i> طباعة
                        </a>
                        <a href="{{ route('reports.regulatory.form2.export') }}" class="btn btn-outline-success btn-sm fw-bold shadow-sm">
                            <i class="fas fa-file-excel me-1"></i> إكسيل
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- نموذج 6 صناديق -->
        <div class="col-lg-6">
            <div class="card h-100 border-0 shadow-sm" style="border-top: 4px solid #198754 !important;">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <span class="badge bg-success px-3 py-2">العضوية السنوية</span>
                    <h5 class="fw-bold mb-0 text-success">
                        <i class="fas fa-users-line me-2"></i>نموذج رقم (6) صناديق
                    </h5>
                </div>
                <div class="card-body d-flex flex-column">
                    <h6 class="fw-bold text-dark mb-2">حصر المتغيرات في عدد الأعضاء سنوياً</h6>
                    <p class="text-muted small mb-4">
                        نموذج رقابي إلزامي يرصد حركة التغيرات السنوية للأعضاء (الرصيد الافتتاحي، المنضمين الجدد، والإلغاءات مفصلة بالوفاة، المعاش، العجز، والاستقالة) ومطابقتها اكتوارياً.
                    </p>
                    <div class="bg-light p-3 rounded mb-4 border small">
                        <div class="fw-bold text-dark mb-1"><i class="fas fa-calculator text-primary me-1"></i>الحساب الآلي اللحظي:</div>
                        <ul class="mb-0 ps-3 text-muted">
                            <li>احتساب تلقائي لكافة الأرقام والمتغيرات من قاعدة البيانات الحية.</li>
                            <li>إمكانية اختيار أي سنة مالية من 1994 وحتى تاريخه.</li>
                            <li>إتاحة التعديل والتدقيق اليدوي لجميع الخانات قبل الحفظ والطباعة.</li>
                        </ul>
                    </div>
                    <div class="mt-auto d-flex gap-2">
                        <a href="{{ route('reports.regulatory.form6') }}" class="btn btn-success btn-sm flex-grow-1 fw-bold shadow-sm">
                            <i class="fas fa-pen-to-square me-1"></i> فتح وتحرير نموذج (6)
                        </a>
                        <a href="{{ route('reports.regulatory.form6.print') }}" target="_blank" class="btn btn-outline-success btn-sm fw-bold shadow-sm">
                            <i class="fas fa-print me-1"></i> طباعة
                        </a>
                        <a href="{{ route('reports.regulatory.form6.export') }}" class="btn btn-outline-success btn-sm fw-bold shadow-sm">
                            <i class="fas fa-file-excel me-1"></i> إكسيل
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Saved Regulatory Reports Archive -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
            <span class="fw-bold text-dark fs-5">
                <i class="fas fa-folder-open text-warning me-2"></i>أرشيف النماذج الرقابية المسودة والمعتمدة
            </span>
            <span class="badge bg-light text-dark border">إجمالي المحفوظ: {{ method_exists($savedReports, 'total') ? $savedReports->total() : count($savedReports) }}</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-striped table-hover align-middle mb-0 text-center">
                    <thead class="table-light small">
                        <tr>
                            <th style="width: 60px;">#</th>
                            <th>نوع النموذج</th>
                            <th>السنة المالية</th>
                            <th class="text-start">عنوان المذكرة / التقرير</th>
                            <th>الحالة</th>
                            <th>المسؤول</th>
                            <th>تاريخ الحفظ</th>
                            <th>الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody class="small">
                        @forelse($savedReports as $rep)
                            <tr>
                                <td class="fw-bold">{{ $rep->id }}</td>
                                <td class="fw-bold text-primary">{{ $rep->form_name_ar }}</td>
                                <td class="fw-bold font-monospace">{{ $rep->year }}</td>
                                <td class="text-start pe-2">{{ $rep->title }}</td>
                                <td>
                                    @switch($rep->status)
                                        @case('approved')
                                            <span class="badge bg-success">معتمد رسمياً ✅</span>
                                            @break
                                        @case('submitted')
                                            <span class="badge bg-info text-dark">مرفوع للرقابة 📤</span>
                                            @break
                                        @default
                                            <span class="badge bg-secondary">مسودة قيد المراجعة 📝</span>
                                    @endswitch
                                </td>
                                <td>{{ $rep->creator->name ?? '-' }}</td>
                                <td>{{ $rep->updated_at->format('Y-m-d H:i') }}</td>
                                <td>
                                    @if($rep->form_code === 'form_2')
                                        <a href="{{ route('reports.regulatory.form2', ['report_id' => $rep->id]) }}" class="btn btn-sm btn-outline-primary fw-bold" title="عرض وتعديل">
                                            <i class="fas fa-edit me-1"></i> تعديل
                                        </a>
                                        <a href="{{ route('reports.regulatory.form2.print', ['report_id' => $rep->id]) }}" target="_blank" class="btn btn-sm btn-outline-secondary" title="طباعة">
                                            <i class="fas fa-print"></i>
                                        </a>
                                    @else
                                        <a href="{{ route('reports.regulatory.form6', ['report_id' => $rep->id, 'year' => $rep->year]) }}" class="btn btn-sm btn-outline-success fw-bold" title="عرض وتعديل">
                                            <i class="fas fa-edit me-1"></i> تعديل
                                        </a>
                                        <a href="{{ route('reports.regulatory.form6.print', ['report_id' => $rep->id, 'year' => $rep->year]) }}" target="_blank" class="btn btn-sm btn-outline-secondary" title="طباعة">
                                            <i class="fas fa-print"></i>
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-muted py-5 text-center">
                                    <i class="fas fa-file-circle-check fs-2 text-muted d-block mb-2"></i>
                                    <div class="fw-bold fs-6">لا توجد نماذج محفوظة حتى الآن</div>
                                    <div class="small text-muted mt-1">اختر أحد النموذجين أعلاه للبدء في تحرير البيانات وحفظها واعتمادها.</div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if(method_exists($savedReports, 'hasPages') && $savedReports->hasPages())
                <div class="p-3 border-top">
                    {{ $savedReports->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
