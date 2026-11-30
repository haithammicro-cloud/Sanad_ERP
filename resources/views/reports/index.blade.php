@extends('layouts.app')

@section('content')
<div class="container-fluid py-4" dir="rtl">
    <!-- عنوان الصفحة -->
    <div class="text-center mb-5 d-print-none">
        <h1 class="fw-bold text-dark"><i class="fas fa-th-large text-primary me-2"></i> مركز التقارير الشامل</h1>
        <p class="text-muted fs-5">المنفذ المركزي لجميع التقارير التشغيلية، الإدارية، والرقابية لصندوق التكافل</p>
        <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary mt-2"><i class="fas fa-arrow-right me-1"></i> العودة للرئيسية</a>
    </div>

    <!-- بانر تدقيق تواريخ التعيين والاشتراك للأعضاء (المراجعة الميدانية والاعتماد) -->
    <div class="card shadow-sm border-0 mb-4 bg-white p-3 border-end border-4 border-warning">
        <div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div>
                <span class="badge bg-warning text-dark mb-2 px-3 py-1"><i class="fas fa-exclamation-triangle me-1"></i> تدقيق جنائي ورقابي (حصر 256 عضواً)</span>
                <h5 class="fw-bold mb-1 text-dark"><i class="fas fa-file-excel text-success me-2"></i> كشف تدقيق تعارض تواريخ التعيين والاشتراك (شيت المراجعة الميدانية والاعتماد)</h5>
                <p class="mb-0 text-muted small">شيت إكسيل رسمي يتضمن تفريغاً شاملاً للـ 256 عضواً الذين عولجت تواريخهم مؤقتاً، مخصص للجنة الموارد البشرية والشئون الإدارية لمطابقة التواريخ من واقع الملفات الورقية وتوقيعها.</p>
            </div>
            <a href="{{ route('reports.member_dates_audit.export') }}" class="btn btn-success fw-bold shadow-sm">
                <i class="fas fa-download me-1"></i> تحميل شيت التدقيق المعتمد (.xlsx)
            </a>
        </div>
    </div>

    <!-- بانر مركز بناء التقارير المخصصة الشامل -->
    <div class="card shadow-sm border-0 mb-4 text-white p-3" style="background: linear-gradient(135deg, #1f4e79 0%, #0d233a 100%);">
        <div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div>
                <h4 class="fw-bold mb-1"><i class="fas fa-sliders-h text-warning me-2"></i> مركز بناء التقارير المخصصة (Custom Report Builder)</h4>
                <p class="mb-0 text-white-50">توليد تقارير ديناميكية مخصصة باختيار الأعمدة والشروط لكافة السجلات (الأعضاء، القروض، الاشتراكات، السندات، المطالبات) مع التصدير والطباعة الرسمية.</p>
            </div>
            <a href="{{ route('reports.custom_builder') }}" class="btn btn-warning btn-lg fw-bold shadow">
                <i class="fas fa-magic me-1"></i> فتح صانع التقارير المخصصة
            </a>
        </div>
    </div>

    <!-- بانر النماذج والتقارير الرقابية (الهيئة العامة للرقابة المالية FRA - قرار 548 لسنة 1994) -->
    <div class="card shadow-sm border-0 mb-4 text-white p-3" style="background: linear-gradient(135deg, #1e3a47 0%, #0f242e 100%); border-right: 5px solid #20c997 !important;">
        <div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div>
                <span class="badge bg-success mb-2 px-3 py-1"><i class="fas fa-shield-alt me-1"></i> النماذج الرقابية الإلزامية لصناديق التأمين الخاصة (FRA)</span>
                <h4 class="fw-bold mb-1"><i class="fas fa-file-contract text-warning me-2"></i> منظومة النماذج الرقابية (نموذج 2 ونموذج 6 صناديق)</h4>
                <p class="mb-0 text-white-50">إعداد واعتماد وتصدير نماذج التعديلات اللائحية (نموذج 2) وحركة العضوية والاشتراكات السنوية (نموذج 6) مع التحرير المرن والطباعة والتصدير لإكسيل.</p>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <a href="{{ route('reports.regulatory.index') }}" class="btn btn-light fw-bold shadow-sm">
                    <i class="fas fa-folder-open me-1 text-primary"></i> لوحة النماذج الرقابية
                </a>
                <a href="{{ route('reports.regulatory.form2') }}" class="btn btn-outline-warning fw-bold">
                    <i class="fas fa-file-signature me-1"></i> نموذج 2 (التعديلات)
                </a>
                <a href="{{ route('reports.regulatory.form6') }}" class="btn btn-outline-info fw-bold">
                    <i class="fas fa-users-cog me-1"></i> نموذج 6 (حركة الأعضاء)
                </a>
            </div>
        </div>
    </div>

    <!-- بانرات محرك التقارير الديناميكي المقيد ومحرك الإسقاط المستقبلي (REPX) -->
    <div class="row g-3 mb-4">
        @can('reports.query.run')
        <div class="col-md-6">
            <div class="card shadow-sm border-0 h-100 p-3 text-white" style="background: linear-gradient(135deg, #0f3d64 0%, #17548a 100%);">
                <div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div>
                        <h5 class="fw-bold mb-1"><i class="fas fa-layer-group text-info me-2"></i>منشئ التقارير والاستعلامات الحرة (REPX)</h5>
                        <p class="mb-0 text-white-50 small">استعلام آمن عبر كتالوج الحقول المعتمدة مع التدقيق الجنائي واستبعاد الحقول الحساسة آلياً.</p>
                    </div>
                    <a href="{{ route('reports.query.builder') }}" class="btn btn-info text-white fw-bold shadow-sm">
                        <i class="fas fa-search me-1"></i> فتح منشئ الاستعلامات
                    </a>
                </div>
            </div>
        </div>
        @endcan

        <div class="col-md-6">
            <div class="card shadow-sm border-0 h-100 p-3 text-white" style="background: linear-gradient(135deg, #1b4952 0%, #2a6f7c 100%);">
                <div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div>
                        <h5 class="fw-bold mb-1"><i class="fas fa-chart-line text-warning me-2"></i>محاكي وإسقاط المزايا التأمينية (Projection)</h5>
                        <p class="mb-0 text-white-50 small">حساب المستحقات المستقبلية المتوقعة (التقاعد عند 60، الاستقالة، الوفاة) بقواعد اللائحة المعتمدة.</p>
                    </div>
                    <a href="{{ route('reports.projection.create') }}" class="btn btn-warning fw-bold shadow-sm">
                        <i class="fas fa-calculator me-1"></i> فتح محاكي الإسقاط
                    </a>
                </div>
            </div>
        </div>
    </div>
    <div class="card shadow-sm border-0 mb-4" style="border-top: 5px solid #0d6efd !important;">
        <div class="card-header bg-white py-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h5 class="fw-bold mb-1 text-primary">
                    <i class="fas fa-book-bookmark me-2"></i> سجلات الصندوق العشرة الإلزامية (المادة 23 من اللائحة التنفيذية - قرار 548 لسنة 1994)
                </h5>
                <small class="text-muted">المنظومة الدفترية والرقابية الإلزامية الخاضعة للتفتيش الجنائي والرقابي من الهيئة العامة للرقابة المالية (FRA) والجهاز المركزي للمحاسبات</small>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-primary fs-6 px-3 py-2">
                    <i class="fas fa-check-double me-1"></i> 10 سجلات رسمية معتمدة ومطابقة 100%
                </span>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-striped mb-0 align-middle text-center border-0">
                    <thead class="table-light text-secondary small">
                        <tr>
                            <th style="width: 50px;">#</th>
                            <th style="width: 220px;" class="text-start pe-3">اسم السجل القانوني</th>
                            <th style="width: 190px;">السند اللائحي</th>
                            <th class="text-start">البيان والوصف المحاسبي والإداري</th>
                            <th style="width: 170px;">الجدول / الوحدة</th>
                            <th style="width: 130px;">الحركات المسجلة</th>
                            <th style="width: 120px;">الإجراء</th>
                        </tr>
                    </thead>
                    <tbody>
                        @if(isset($statutoryRecords))
                            @php $i = 1; @endphp
                            @foreach($statutoryRecords as $key => $rec)
                            <tr>
                                <td class="fw-bold text-muted">{{ $i++ }}</td>
                                <td class="text-start pe-3">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="rounded-circle bg-{{ $rec['color'] }} bg-opacity-10 text-{{ $rec['color'] }} d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; min-width: 32px;">
                                            <i class="fas {{ $rec['icon'] }} small"></i>
                                        </div>
                                        <span class="fw-bold text-dark">{{ $rec['title'] }}</span>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border px-2 py-1 small">
                                        {{ $rec['article'] }}
                                    </span>
                                </td>
                                <td class="text-start text-muted small" style="line-height: 1.4;">
                                    {{ $rec['desc'] }}
                                </td>
                                <td>
                                    <code class="text-primary small fw-bold">{{ $rec['model_label'] ?? $rec['route'] }}</code>
                                </td>
                                <td>
                                    <span class="badge bg-{{ $rec['count'] > 0 ? $rec['color'] : 'secondary' }} fs-6 px-2 py-1">
                                        {{ number_format($rec['count']) }}
                                    </span>
                                </td>
                                <td>
                                    <a href="{{ route($rec['route']) }}" class="btn btn-sm btn-outline-{{ $rec['color'] }} fw-bold px-3 py-1">
                                        <i class="fas fa-folder-open me-1"></i> فتح السجل
                                    </a>
                                </td>
                            </tr>
                            @endforeach
                        @endif
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- 0. القوائم المالية الختامية ودفاتر الأستاذ -->
    <div class="card shadow-sm border-0 mb-4" style="border-top: 5px solid var(--bs-primary, #114952) !important;">
        <div class="card-body p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                <div>
                    <h5 class="fw-bold mb-1"><i class="fas fa-scale-balanced text-primary me-2"></i> القوائم المالية الختامية ودفاتر الأستاذ</h5>
                    <small class="text-muted">تقارير القيد المزدوج المعتمدة للمراجعة المالية والهيئة العامة للرقابة المالية</small>
                </div>
                <a href="{{ route('journal_entries.index') }}" class="btn btn-sm btn-outline-primary fw-bold">
                    <i class="fas fa-book me-1"></i> سجل قيود اليومية العامة
                </a>
            </div>
            <div class="row g-3">
                <div class="col-md-3 col-sm-6">
                    <a href="{{ route('reports.trial_balance') }}" class="btn btn-outline-primary w-100 py-3 fw-bold d-flex flex-column align-items-center gap-2">
                        <i class="fas fa-balance-scale fs-4"></i>
                        <span>ميزان المراجعة (6 خانات)</span>
                    </a>
                </div>
                <div class="col-md-3 col-sm-6">
                    <a href="{{ route('reports.general_ledger') }}" class="btn btn-outline-primary w-100 py-3 fw-bold d-flex flex-column align-items-center gap-2">
                        <i class="fas fa-book-open fs-4"></i>
                        <span>دفتر الأستاذ العام</span>
                    </a>
                </div>
                <div class="col-md-3 col-sm-6">
                    <a href="{{ route('reports.income_statement') }}" class="btn btn-outline-success w-100 py-3 fw-bold d-flex flex-column align-items-center gap-2">
                        <i class="fas fa-chart-pie fs-4"></i>
                        <span>قائمة الإيرادات والمصروفات</span>
                    </a>
                </div>
                <div class="col-md-3 col-sm-6">
                    <a href="{{ route('reports.balance_sheet') }}" class="btn btn-outline-dark w-100 py-3 fw-bold d-flex flex-column align-items-center gap-2">
                        <i class="fas fa-landmark fs-4"></i>
                        <span>الميزانية العمومية (المركز المالي)</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        
        <!-- 1. وحدة الرقابة والتدقيق (القسم الجديد المجمع) -->
        <div class="col-md-6 col-lg-3">
            <div class="card shadow-sm border-0 h-100" style="border-top: 5px solid #dc3545 !important;">
                <div class="card-header border-0 pt-4 pb-2 text-center">
                    <h5 class="fw-bold text-danger"><i class="fas fa-shield-alt me-2"></i> وحدة الرقابة والتدقيق</h5>
                </div>
                <div class="card-body p-0">
                    <div class="list-group list-group-flush border-top">
                        <a href="{{ route('reports.data_gaps') }}" class="list-group-item list-group-item-action d-flex align-items-center py-3">
                            <span class="badge bg-danger rounded-pill me-3" style="width: 60px;">فحص</span> 
                            <span class="fw-bold">تقرير نواقص وجودة البيانات</span>
                        </a>
                        <a href="{{ route('reports.subscription_audit') }}" class="list-group-item list-group-item-action d-flex align-items-center py-3">
                            <span class="badge bg-warning text-dark rounded-pill me-3" style="width: 60px;">زمني</span> 
                            <span class="fw-bold">رادار الأشهر المفقودة والفجوات</span>
                        </a>
                        <a href="{{ route('reports.subscription_arrears') }}" class="list-group-item list-group-item-action d-flex align-items-center py-3">
                            <span class="badge bg-danger rounded-pill me-3" style="width: 60px;">مالي</span> 
                            <span class="fw-bold text-danger">فروق ومتأخرات الاشتراكات</span>
                        </a>
                        <a href="{{ route('audit-logs.index') }}" class="list-group-item list-group-item-action d-flex align-items-center py-3">
                            <span class="badge bg-secondary rounded-pill me-3" style="width: 60px;">أمان</span> 
                            <span class="fw-bold">سجل حركات النظام (Log)</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. النقدية والبنوك والشيكات -->
        <div class="col-md-6 col-lg-3">
            <div class="card shadow-sm border-0 h-100" style="border-top: 5px solid #0d6efd !important;">
                <div class="card-header bg-white border-0 pt-4 pb-2 text-center">
                    <h5 class="fw-bold text-primary"><i class="fas fa-university me-2"></i> النقدية والبنوك والشيكات</h5>
                </div>
                <div class="card-body p-0">
                    <div class="list-group list-group-flush border-top">
                        <a href="{{ route('vouchers.index') }}" class="list-group-item list-group-item-action d-flex align-items-center py-3">
                            <span class="badge bg-success rounded-pill me-3" style="width: 60px;">نقدية</span> 
                            <span class="fw-bold">حركة الخزينة والسندات</span>
                        </a>
                        <a href="{{ route('reports.checks') }}" class="list-group-item list-group-item-action d-flex align-items-center py-3">
                            <span class="badge bg-primary rounded-pill me-3" style="width: 60px;">شيكات</span> 
                            <span class="fw-bold">السجل التفصيلي للشيكات</span>
                        </a>
                        <a href="{{ route('reports.checkbooks') }}" class="list-group-item list-group-item-action d-flex align-items-center py-3">
                            <span class="badge bg-info text-dark rounded-pill me-3" style="width: 60px;">دفاتر</span> 
                            <span class="fw-bold">تقرير الدفاتر البنكية</span>
                        </a>
                        <a href="{{ route('bank_reconciliations.index') }}" class="list-group-item list-group-item-action d-flex align-items-center py-3">
                            <span class="badge bg-warning text-dark rounded-pill me-3" style="width: 60px;">تسوية</span> 
                            <span class="fw-bold">مطابقة كشوف الحسابات</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- 3. الأعضاء والاشتراكات والمرتبات -->
        <div class="col-md-6 col-lg-3">
            <div class="card shadow-sm border-0 h-100" style="border-top: 5px solid #198754 !important;">
                <div class="card-header bg-white border-0 pt-4 pb-2 text-center">
                    <h5 class="fw-bold text-success"><i class="fas fa-users me-2"></i> الأعضاء والاشتراكات</h5>
                </div>
                <div class="card-body p-0">
                    <div class="list-group list-group-flush border-top">
                        <a href="{{ route('subscriptions.index') }}" class="list-group-item list-group-item-action d-flex align-items-center py-3">
                            <span class="badge bg-success rounded-pill me-3" style="width: 60px;">سجل</span> 
                            <span class="fw-bold">بيان تحصيل الاشتراكات</span>
                        </a>
                        <a href="{{ route('unpaid_leaves.index') }}" class="list-group-item list-group-item-action d-flex align-items-center py-3">
                            <span class="badge bg-warning text-dark rounded-pill me-3" style="width: 60px;">إجازات</span> 
                            <span class="fw-bold">الإجازات بدون مرتب وموقف السداد</span>
                        </a>
                        <a href="{{ route('members.index') }}" class="list-group-item list-group-item-action d-flex align-items-center py-3">
                            <span class="badge bg-primary rounded-pill me-3" style="width: 60px;">أعضاء</span> 
                            <span class="fw-bold">دليل الأعضاء والوظائف</span>
                        </a>
                        <a href="{{ route('salaries.batch') }}" class="list-group-item list-group-item-action d-flex align-items-center py-3">
                            <span class="badge bg-info text-dark rounded-pill me-3" style="width: 60px;">أجور</span> 
                            <span class="fw-bold">تحديث الأجور الجماعية</span>
                        </a>
                        <a href="{{ route('payroll_reconciliation.index') }}" class="list-group-item list-group-item-action d-flex align-items-center py-3">
                            <span class="badge bg-danger rounded-pill me-3" style="width: 60px;">إقفال</span> 
                            <span class="fw-bold">تسوية وإقفال كشوف المرتبات</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- 4. القروض والمزايا -->
        <div class="col-md-6 col-lg-3">
            <div class="card shadow-sm border-0 h-100" style="border-top: 5px solid #212529 !important;">
                <div class="card-header bg-white border-0 pt-4 pb-2 text-center">
                    <h5 class="fw-bold text-dark"><i class="fas fa-hand-holding-usd text-warning me-2"></i> القروض والمزايا</h5>
                </div>
                <div class="card-body p-0">
                    <div class="list-group list-group-flush border-top">
                        <a href="{{ route('loans.index') }}" class="list-group-item list-group-item-action d-flex align-items-center py-3">
                            <span class="badge bg-primary rounded-pill me-3" style="width: 60px;">قروض</span> 
                            <span class="fw-bold">كشف القروض وسجل الأقساط</span>
                        </a>
                        <a href="{{ route('loans.approvals') }}" class="list-group-item list-group-item-action d-flex align-items-center py-3">
                            <span class="badge bg-secondary rounded-pill me-3" style="width: 60px;">مذكرات</span> 
                            <span class="fw-bold">مذكرات القروض والاعتمادات</span>
                        </a>
                        <a href="{{ route('benefits.claims.index') }}" class="list-group-item list-group-item-action d-flex align-items-center py-3">
                            <span class="badge bg-success rounded-pill me-3" style="width: 60px;">مزايا</span> 
                            <span class="fw-bold">مطالبات المزايا المنصرفة</span>
                        </a>
                        <a href="{{ route('reports.annual') }}" class="list-group-item list-group-item-action d-flex align-items-center py-3">
                            <span class="badge bg-primary rounded-pill me-3" style="width: 60px;">سنوي</span> 
                            <span class="fw-bold">التقرير المالي السنوي</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>
@endsection