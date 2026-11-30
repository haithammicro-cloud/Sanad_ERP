@extends('layouts.app')

@section('content')
<div class="container-fluid px-3 py-2">
    <!-- رأس الصفحة وأزرار التحكم -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 pb-3 border-bottom gap-2">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <a href="{{ route('settings.index') }}" class="text-decoration-none text-muted small">
                    <i class="fas fa-arrow-right me-1"></i> إعدادات النظام
                </a>
                <span class="text-muted small">/</span>
                <span class="text-primary fw-bold small">مركز التوقيعات المعتمدة</span>
            </div>
            <h3 class="fw-bold text-dark mb-1">✍️ مركز إدارة التوقيعات الرسمية والمفوضين بالاعتماد</h3>
            <p class="text-muted mb-0 small">
                إدارة واعتماد وتوزيع التوقيعات الرسمية على كافة أقسام الصندوق (المزايا، القروض، الاشتراكات، الميزانية، وسندات الخزينة).
            </p>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <!-- زر إضافة توقيع جديد -->
            <button class="btn btn-success fw-bold px-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#addSignatureModal">
                <i class="fas fa-plus-circle me-1"></i> إضافة توقيع جديد
            </button>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm" role="alert">
            <i class="fas fa-check-circle me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm" role="alert">
            <i class="fas fa-exclamation-triangle me-2"></i> يُرجى مراجعة وتصحيح الأخطاء التالية:
            <ul class="mb-0 mt-1 small">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- تبويبات التصفية حسب الأقسام -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body p-2 bg-light rounded">
            <ul class="nav nav-pills nav-fill gap-1" id="deptTabs">
                <li class="nav-item">
                    <a class="nav-link {{ $activeDept === 'all' ? 'active fw-bold' : 'text-dark' }}" href="{{ route('settings.signatures.index', ['dept' => 'all']) }}">
                        <i class="fas fa-layer-group me-1"></i> كافة الأقسام
                        <span class="badge {{ $activeDept === 'all' ? 'bg-white text-primary' : 'bg-secondary' }} ms-1">{{ $counts['all'] ?? 0 }}</span>
                    </a>
                </li>
                @foreach($departments as $deptKey => $deptInfo)
                    <li class="nav-item">
                        <a class="nav-link {{ $activeDept === 'deptKey' || $activeDept === $deptKey ? 'active fw-bold' : 'text-dark' }}" href="{{ route('settings.signatures.index', ['dept' => $deptKey]) }}">
                            <i class="{{ $deptInfo['icon'] }} me-1"></i> {{ $deptInfo['label'] }}
                            <span class="badge {{ $activeDept === $deptKey ? 'bg-white text-dark' : 'bg-secondary' }} ms-1">{{ $counts[$deptKey] ?? 0 }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>

    <!-- بطاقة التوضيح والإرشاد اللائحي للقسم المحدد -->
    <div class="alert alert-info border-0 shadow-sm py-2 px-3 mb-4 d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div class="d-flex align-items-center">
            <i class="fas fa-info-circle fa-lg text-info me-2"></i>
            <span class="small">
                @if($activeDept === 'benefits')
                    <strong>قسم المزايا التأمينية:</strong> تظهر هذه التوقيعات آلياً في مذكرات حساب وصرف الميزة التأمينية، مكافأة نهاية الخدمة، ومذكرات لجان الصرف.
                @elseif($activeDept === 'loans')
                    <strong>قسم القروض والسلف:</strong> تظهر هذه التوقيعات آلياً في مذكرات اعتماد وصرف القروض والسلف، وسندات تحصيل الأقساط.
                @elseif($activeDept === 'subscriptions')
                    <strong>قسم الاشتراكات الشهرية:</strong> تظهر هذه التوقيعات آلياً في كشوف حصر ومطابقة الاشتراكات وتوريدات جهات العمل والرواتب.
                @elseif($activeDept === 'financial_reports')
                    <strong>قسم القوائم المالية والميزانية:</strong> تظهر هذه التوقيعات في ميزان المراجعة، قائمة الدخل، الميزانية العمومية، ودفتر الأستاذ العام.
                @elseif($activeDept === 'vouchers')
                    <strong>قسم سندات الخزينة والبنك:</strong> تظهر هذه التوقيعات في سندات القبض والصرف الرسمية وأذون الصرف اليومية.
                @elseif($activeDept === 'general')
                    <strong>القسم العام الافتراضي:</strong> تظهر في كافة كشوف الحسابات والتقارير العامة، وتعمل كبديل احتياطي تلقائي لأي قسم لم تُحدد له توقيعات خاصة.
                @else
                    <strong>نظام الربط التلقائي:</strong> عند طباعة أي مذكرة أو تقرير، يقوم النظام بجلب توقيعات القسم المختص تلقائياً دون الحاجة لكتابتها يدوياً.
                @endif
            </span>
        </div>
        <div class="text-muted small">
            إجمالي التوقيعات المعروضة: <strong>{{ $signatures->count() }}</strong>
        </div>
    </div>

    <!-- جدول عرض التوقيعات -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-striped text-center align-middle mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th style="width: 80px;">الترتيب</th>
                            <th style="width: 220px;">القسم المختص</th>
                            <th>المسمى الوظيفي (الدور في الاعتماد)</th>
                            <th>اللقب / الصفة</th>
                            <th>الاسم الكامل للمفوض</th>
                            <th style="width: 150px;">الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($signatures as $sig)
                        <tr>
                            <td>
                                <span class="badge bg-secondary fs-6 px-2 py-1">{{ $sig->sort_order }}</span>
                            </td>
                            <td>
                                <span class="badge {{ $sig->department_badge }} fs-7 py-1 px-2">
                                    <i class="{{ $sig->department_icon }} me-1"></i> {{ $sig->department_name }}
                                </span>
                            </td>
                            <td class="fw-bold text-primary">{{ $sig->role }}</td>
                            <td class="text-muted">{{ $sig->title ?: '-' }}</td>
                            <td class="fw-bold fs-6 text-dark">{{ $sig->name }}</td>
                            <td>
                                <div class="btn-group btn-group-sm shadow-sm" role="group">
                                    <!-- زر التعديل -->
                                    <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editSignatureModal{{ $sig->id }}" title="تعديل">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    
                                    <!-- زر الحذف -->
                                    <form action="{{ route('settings.signatures.destroy', $sig->id) }}" method="POST" class="d-inline" onsubmit="return confirm('هل أنت متأكد من حذف توقيع ({{ $sig->name }}) من قسم {{ $sig->department_name }}؟');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger" title="حذف">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>

                        <!-- نافذة تعديل التوقيع (Modal) -->
                        <div class="modal fade" id="editSignatureModal{{ $sig->id }}" tabindex="-1" aria-hidden="true" dir="rtl">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content rounded-4 border-0 shadow">
                                    <form action="{{ route('settings.signatures.update', $sig->id) }}" method="POST">
                                        @csrf
                                        @method('PUT')
                                        <div class="modal-header bg-primary text-white">
                                            <h5 class="modal-title fw-bold"><i class="fas fa-edit me-1"></i> تعديل بيانات التوقيع المعتمد</h5>
                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body p-4 text-start">
                                            <div class="mb-3">
                                                <label class="form-label fw-bold">القسم المخصص لهذا التوقيع <span class="text-danger">*</span></label>
                                                <select name="department" class="form-select" required>
                                                    @foreach($departments as $deptKey => $deptInfo)
                                                        <option value="{{ $deptKey }}" {{ $sig->department === $deptKey ? 'selected' : '' }}>
                                                            {{ $deptInfo['label'] }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                                <div class="form-text small">يحدد القسم الذي ستظهر فيه هذه التوقيعات تلقائياً عند الطباعة.</div>
                                            </div>

                                            <div class="mb-3">
                                                <label class="form-label fw-bold">المسمى الوظيفي / الدور في الاعتماد <span class="text-danger">*</span></label>
                                                <input type="text" name="role" class="form-control" value="{{ $sig->role }}" placeholder="مثال: مراجعة المزايا التأمينية أو أمين الصندوق" required>
                                            </div>

                                            <div class="row g-2 mb-3">
                                                <div class="col-md-5">
                                                    <label class="form-label fw-bold">اللقب / الصفة</label>
                                                    <input type="text" name="title" class="form-control" value="{{ $sig->title }}" placeholder="مثال: أستاذة / أو محاسب /">
                                                </div>
                                                <div class="col-md-7">
                                                    <label class="form-label fw-bold">الاسم الكامل للمفوض <span class="text-danger">*</span></label>
                                                    <input type="text" name="name" class="form-control" value="{{ $sig->name }}" required>
                                                </div>
                                            </div>

                                            <div class="mb-3">
                                                <label class="form-label fw-bold">ترتيب الظهور في السطر (من اليمين لليسار) <span class="text-danger">*</span></label>
                                                <input type="number" name="sort_order" class="form-control" value="{{ $sig->sort_order }}" min="1" max="10" required>
                                                <div class="form-text small">1 = أقصى اليمين (المُعِد)، 2 = المراجع، 3 = المدير، 4 = الاعتماد النهائي.</div>
                                            </div>
                                        </div>
                                        <div class="modal-footer bg-light">
                                            <button type="submit" class="btn btn-primary px-4 fw-bold">
                                                <i class="fas fa-save me-1"></i> حفظ التعديلات
                                            </button>
                                            <button type="button" class="btn btn-secondary px-3" data-bs-dismiss="modal">إلغاء</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        @empty
                        <tr>
                            <td colspan="6" class="text-muted py-5 text-center">
                                <i class="fas fa-signature fa-3x text-muted mb-3 d-block opacity-50"></i>
                                <h6 class="fw-bold text-dark">لا توجد توقيعات مسجلة في هذا القسم حالياً</h6>
                                <p class="small text-muted mb-3">لن تظهر أي توقيعات في التقارير أو السندات إلا بعد إضافتها واعتمادها رسمياً من هذه الشاشة.</p>
                                <button class="btn btn-primary btn-sm fw-bold px-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#addSignatureModal">
                                    <i class="fas fa-plus-circle me-1"></i> إضافة توقيع جديد
                                </button>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- نافذة إضافة توقيع جديد (Modal) -->
<div class="modal fade" id="addSignatureModal" tabindex="-1" aria-hidden="true" dir="rtl">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <form action="{{ route('settings.signatures.store') }}" method="POST">
                @csrf
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title fw-bold"><i class="fas fa-plus-circle me-1"></i> إضافة توقيع معتمد جديد</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4 text-start">
                    <div class="mb-3">
                        <label class="form-label fw-bold">القسم المعني بالتوقيع <span class="text-danger">*</span></label>
                        <select name="department" class="form-select" required>
                            @foreach($departments as $deptKey => $deptInfo)
                                <option value="{{ $deptKey }}" {{ ($activeDept !== 'all' && $activeDept === $deptKey) || ($activeDept === 'all' && $deptKey === 'general') ? 'selected' : '' }}>
                                    {{ $deptInfo['label'] }}
                                </option>
                            @endforeach
                        </select>
                        <div class="form-text small">اختر القسم الذي ستظهر فيه هذه التوقيعات تلقائياً في التقارير والمذكرات.</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">المسمى الوظيفي والدور بالاعتماد <span class="text-danger">*</span></label>
                        <input type="text" name="role" class="form-control" placeholder="مثال: إعداد (المحاسب المختص) أو يعتمد، رئيس مجلس الإدارة" required>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-md-5">
                            <label class="form-label fw-bold">اللقب / الصفة</label>
                            <input type="text" name="title" class="form-control" placeholder="مثال: مهندس / أو أستاذة /">
                        </div>
                        <div class="col-md-7">
                            <label class="form-label fw-bold">الاسم الكامل للمفوض <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" placeholder="أدخل الاسم الكامل للمفوض" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">ترتيب الظهور في السطر (من اليمين لليسار) <span class="text-danger">*</span></label>
                        <input type="number" name="sort_order" class="form-control" value="1" min="1" max="10" required>
                        <div class="form-text small">1 = أقصى اليمين (المُعِد)، 2 = المراجع، 3 = المدير، 4 = الاعتماد النهائي.</div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="submit" class="btn btn-success px-4 fw-bold">
                        <i class="fas fa-check-circle me-1"></i> حفظ وإضافة التوقيع
                    </button>
                    <button type="button" class="btn btn-secondary px-3" data-bs-dismiss="modal">إلغاء</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection