@extends('layouts.app')

@section('content')
<div class="container-fluid px-3 py-2" dir="rtl">
    <div class="row g-3">
        <!-- 1. بطاقة الأجر المعمول به حالياً وفق الإعدادات واللائحة -->
        <div class="col-12">
            <div class="card shadow-sm border-0" style="background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%); border-right: 4px solid var(--bs-primary, #1A5276) !important;">
                <div class="card-body p-3">
                    @if(!empty($activeSalaryTitle) && $salaryBatches->isNotEmpty())
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                            <div>
                                <div class="d-flex align-items-center gap-2 mb-1">
                                    <span class="badge px-2.5 py-1 fs-6 fw-bold" style="background-color: #dcfce7; color: #166534; border: 1px solid #86efac;">
                                        <i class="fas fa-check-circle text-success me-1"></i> ساري ومُنفذ حالياً
                                    </span>
                                    <h5 class="fw-bold mb-0 text-slate-900">سياسة الأجر المعتمد الحالية بالنظام</h5>
                                </div>
                                <p class="text-slate-600 mb-1 small">تعتمد كافة الاستقطاعات الشهرية والمزايا التأمينية الجارية على هذا الأجر الساري حتى تاريخه.</p>
                                <div class="text-slate-500" style="font-size: 0.78rem;">
                                    <i class="fas fa-shield-alt text-success me-1"></i>
                                    <span class="fw-semibold text-slate-700">حماية معمارية وجنائية:</span> أجور الأعضاء التاريخية محصنة ومفصولة عن الدفعات؛ حذف أي دفعة لا يؤثر على أجور الأعضاء المسجلة.
                                </div>
                            </div>
                            <div class="d-flex gap-2 text-center flex-wrap align-items-stretch">
                                <div class="bg-white p-2 px-3 rounded-3 shadow-2xs border border-success border-opacity-25 d-flex flex-column justify-content-center">
                                    <small class="text-slate-500 d-block" style="font-size: 0.75rem;">مسمى الأجر الساري</small>
                                    <span class="fw-bold text-primary fs-6">{{ $activeSalaryTitle }}</span>
                                </div>
                                @if(!empty($activeSalaryDecision))
                                <div class="bg-white p-2 px-3 rounded-3 shadow-2xs border d-flex flex-column justify-content-center">
                                    <small class="text-slate-500 d-block" style="font-size: 0.75rem;">رقم القرار</small>
                                    <span class="fw-bold text-slate-900 font-monospace">{{ $activeSalaryDecision }}</span>
                                </div>
                                @endif
                                <div class="bg-white p-2 px-3 rounded-3 shadow-2xs border d-flex flex-column justify-content-center">
                                    <small class="text-slate-500 d-block" style="font-size: 0.75rem;">تاريخ الأجر المالي</small>
                                    <span class="fw-bold text-slate-900 font-monospace">{{ $activeSalaryDate }}</span>
                                </div>
                                <div class="bg-white p-2 px-3 rounded-3 shadow-2xs border border-success border-opacity-50 d-flex flex-column justify-content-center">
                                    <small class="text-slate-500 d-block" style="font-size: 0.75rem;">تاريخ السريان بالنظام</small>
                                    <span class="fw-bold text-success font-monospace">{{ $salaryEffectiveDate }}</span>
                                </div>
                                @if(!empty($activeSalaryApprovalDate))
                                <div class="bg-white p-2 px-3 rounded-3 shadow-2xs border d-flex flex-column justify-content-center">
                                    <small class="text-slate-500 d-block" style="font-size: 0.75rem;">تاريخ صدور القرار</small>
                                    <span class="fw-bold text-slate-900 font-monospace">{{ $activeSalaryApprovalDate }}</span>
                                </div>
                                @endif
                            </div>
                        </div>

                        @if(!empty($futureBatch))
                            <div class="mt-3 p-2.5 px-3 rounded-3 d-flex align-items-center justify-content-between flex-wrap gap-2" style="background-color: #fffbeb; border: 1px solid #fde68a;">
                                <div class="d-flex align-items-center gap-2 text-slate-800">
                                    <i class="fas fa-calendar-alt text-warning fs-5"></i>
                                    <span class="small">
                                        <strong class="text-slate-900">أجر مستقبلي مجدول:</strong> يوجد أجر وظيفي مسجل سيبدأ سريانه في 
                                        <strong class="text-primary font-monospace">{{ $futureBatch->effective_date }}</strong> 
                                        (<strong>{{ $futureBatch->title }}</strong>) 
                                        - مُتاح تلقائياً لحسابات الإجازات وتسويات الفترات الممتدة دون المساس بالأجر الساري حالياً.
                                    </span>
                                </div>
                                <span class="badge px-3 py-2 fw-bold" style="background-color: #fef3c7; color: #92400e; border: 1px solid #fcd34d;">
                                    <i class="fas fa-clock me-1 text-warning"></i> مجدول لمستقبل {{ \Carbon\Carbon::parse($futureBatch->effective_date)->format('Y') }}
                                </span>
                            </div>
                        @endif
                    @else
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 py-1">
                            <div>
                                <h5 class="fw-bold mb-1 text-secondary">سياسة الأجر المعتمد في النظام</h5>
                                <span class="text-muted small">لم يتم اعتماد أو رفع أي أجر وظيفي دوري حتى الآن، وقاعدة البيانات فارغة تماماً.</span>
                            </div>
                            <span class="badge bg-warning text-dark px-3 py-2 fs-6">في انتظار تسجيل أول أجر دوري</span>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- 2. شريط التنقل السريع والروابط -->
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 p-2 bg-white rounded shadow-sm border">
                <div class="d-flex align-items-center gap-2">
                    <a href="{{ route('salaries.batch') }}" class="btn btn-primary btn-sm fw-bold">
                        <i class="fas fa-layer-group me-1"></i> دفعات وأرشيف الأجور الوظيفية ({{ count($salaryBatches) }})
                    </a>
                    <a href="{{ route('salaries.wage_rules') }}" class="btn btn-outline-secondary btn-sm fw-bold">
                        <i class="fas fa-balance-scale me-1"></i> قواعد ومصادر وعاء احتساب الميزة التأمينية
                    </a>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <a href="{{ route('salaries.template') }}" class="btn btn-outline-success btn-sm fw-bold">
                        <i class="fas fa-file-excel me-1"></i> تحميل نموذج الإكسيل النظيف (.xlsx)
                    </a>
                    <button class="btn btn-outline-primary btn-sm fw-bold" type="button" data-bs-toggle="collapse" data-bs-target="#salaryOperationsPanel" aria-expanded="true" aria-controls="salaryOperationsPanel" id="btnToggleOpsPanel">
                        <i class="fas fa-sliders-h me-1"></i> <span id="toggleOpsText">طي / إظهار نموذج الإدخال</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- رسائل النجاح والأخطاء -->
        <div class="col-12">
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show mb-0 fw-bold shadow-sm" role="alert">
                    <i class="fas fa-check-circle me-1"></i> {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif
            
            @if(isset($errors) && $errors->any())
                <div class="alert alert-danger alert-dismissible fade show mb-0 fw-bold shadow-sm" role="alert">
                    <i class="fas fa-exclamation-triangle me-1"></i> {{ $errors->first() }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            <!-- تقرير الأخطاء التفصيلي القابل للطباعة -->
            @if(session('import_errors'))
                <div class="card border-danger my-3 shadow-sm" id="errorReportArea">
                    <div class="card-header bg-danger text-white d-flex justify-content-between align-items-center">
                        <span class="fw-bold">⚠️ تقرير الأخطاء: تم تخطي {{ session('skipped_count') }} صف من الملف</span>
                        <button type="button" onclick="printErrorReport()" class="btn btn-light btn-sm fw-bold text-danger d-print-none">
                            🖨️ طباعة / حفظ PDF
                        </button>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped text-center mb-0" style="font-size: 13px;">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width: 80px;">رقم الصف</th>
                                        <th>اسم الموظف بالملف</th>
                                        <th>الرقم المسجل بالملف</th>
                                        <th>سبب التخطي (الخطأ)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach(session('import_errors') as $error)
                                    <tr>
                                        <td class="fw-bold text-danger">{{ $error['row'] }}</td>
                                        <td>{{ $error['name'] }}</td>
                                        <td dir="ltr" class="font-monospace">{{ $error['national_id'] }}</td>
                                        <td class="text-start">{{ $error['reason'] }}</td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif
        </div>

        <!-- تنبيه ذكي للأجور المحفوظة للأعضاء وغير المدرجة في الأرشيف (Self-Healing / Re-link Orphan Salaries) -->
        @if(isset($unlinkedSalaries) && $unlinkedSalaries->isNotEmpty())
            <div class="col-12">
                <div class="card border-warning shadow-sm" style="background-color: #fffbeb;">
                    <div class="card-header bg-warning bg-opacity-25 border-warning py-2 d-flex justify-content-between align-items-center">
                        <span class="fw-bold text-dark">
                            <i class="fas fa-exclamation-triangle text-warning me-1"></i> تنبيه أمان وتعافي البيانات: تم رصد أجور وظيفية مسجلة للأعضاء غير مدرجة بجدول الأرشيف
                        </span>
                        <span class="badge bg-warning text-dark">{{ $unlinkedSalaries->count() }} دفعة محفوظة بانتظار الاعتماد</span>
                    </div>
                    <div class="card-body p-3">
                        <p class="small text-dark mb-2">
                            تم فحص قاعدة بيانات أجور الأعضاء بنجاح، ووجد أن جميع أجور الأعضاء محفوظة بالكامل ولم تُحذف. يمكنك بنقرة زر واحدة إعادة اعتماد الدفعة وربطها فوراً بجدول فترات الأرشيف دون الحاجة لرفع ملف Excel من جديد:
                        </p>
                        <div class="table-responsive bg-white rounded border">
                            <table class="table table-sm table-bordered align-middle text-center mb-0">
                                <thead class="table-light small">
                                    <tr>
                                        <th style="width: 130px;">تاريخ الأجر</th>
                                        <th style="width: 140px;">عدد الأعضاء المشمولين</th>
                                        <th style="width: 130px;">متوسط الأجر</th>
                                        <th>المسمى في الأرشيف</th>
                                        <th style="width: 160px;">تاريخ السريان بالنظام</th>
                                        <th style="width: 170px;">الإجراء الفوري</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($unlinkedSalaries as $unlinked)
                                    <tr>
                                        <form action="{{ route('salaries.batch.relink') }}" method="POST">
                                            @csrf
                                            <input type="hidden" name="salary_date" value="{{ $unlinked->salary_date }}">
                                            <td class="font-monospace fw-bold">{{ $unlinked->salary_date }}</td>
                                            <td><span class="badge bg-primary px-2 py-1 fs-6 font-monospace">{{ number_format($unlinked->total_members) }} عضو</span></td>
                                            <td class="font-monospace fw-bold text-success">{{ number_format($unlinked->avg_salary, 2) }} ج.م</td>
                                            <td>
                                                <input type="text" name="title" class="form-control form-control-sm text-center fw-bold" value="{{ $unlinked->suggested_title ?: 'الاجر الوظيفي في ' . \Carbon\Carbon::parse($unlinked->salary_date)->format('d-m-Y') }}" required>
                                            </td>
                                            <td>
                                                <input type="date" name="effective_date" class="form-control form-control-sm text-center font-monospace fw-bold border-success" value="{{ $unlinked->salary_date }}" required>
                                            </td>
                                            <td>
                                                <button type="submit" class="btn btn-success btn-sm fw-bold px-3 shadow-sm w-100" onclick="return confirm('هل تريد بالتأكيد إعادة اعتماد وربط أجر {{ $unlinked->salary_date }} لعدد {{ number_format($unlinked->total_members) }} عضو بالأرشيف؟');">
                                                    <i class="fas fa-link me-1"></i> إعادة الربط بالأرشيف
                                                </button>
                                            </td>
                                        </form>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <!-- 3. لوحة إدخال وتحديث الأجور الوظيفية (منسقة بنظام التبويب الأفقي لاستغلال المساحة) -->
        <div class="col-12 collapse show" id="salaryOperationsPanel">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white border-bottom p-2 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <ul class="nav nav-pills" id="salaryActionTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active fw-bold py-2 px-3" id="tab-excel-btn" data-bs-toggle="pill" data-bs-target="#tab-excel" type="button" role="tab" aria-selected="true">
                                <i class="fas fa-file-excel me-1 text-success"></i> الطريقة الأولى: استيراد أجر دوري جديد عبر ملف Excel
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link fw-bold py-2 px-3" id="tab-percent-btn" data-bs-toggle="pill" data-bs-target="#tab-percent" type="button" role="tab" aria-selected="false">
                                <i class="fas fa-chart-line me-1 text-primary"></i> الطريقة الثانية: تطبيق زيادة مئوية عامة (علاوة دورية كإصدار جديد)
                            </button>
                        </li>
                    </ul>
                    <span class="text-muted small pe-2 d-none d-md-inline">
                        <i class="fas fa-info-circle me-1 text-info"></i> اختر طريقة التحديث المناسبة
                    </span>
                </div>
                <div class="card-body p-3">
                    <div class="tab-content" id="salaryActionTabsContent">
                        <!-- تبويب 1: استيراد ملف إكسيل -->
                        <div class="tab-pane fade show active" id="tab-excel" role="tabpanel" aria-labelledby="tab-excel-btn">
                            <form action="{{ route('salaries.import') }}" method="POST" enctype="multipart/form-data" id="salaryImportForm"
                                  data-progress-modal="true"
                                  data-progress-title="جاري فحص واستيراد ملف الأجور الوظيفية..."
                                  data-progress-desc="يقوم النظام حالياً بفحص وتدقيق الأرقام القومية ومطابقة الأجور وتحديث سجلات الأعضاء في قاعدة البيانات..."
                                  data-progress-status="جاري قراءة الملف وتحديث الأجور...">
                                @csrf
                                
                                <div class="row g-3">
                                    <!-- السطر الأول: البيانات الأساسية للأجر -->
                                    <div class="col-lg-4 col-md-6">
                                        <label class="form-label small fw-bold text-dark">مسمى الأجر الوظيفي: <span class="text-danger">*</span></label>
                                        <input type="text" name="title" class="form-control form-control-sm" placeholder="مثال: أجر وظيفي يوليو 2024" value="{{ old('title') }}" required>
                                        <small class="text-muted" style="font-size: 0.72rem;">يظهر هذا المسمى في شاشات وكشوفات أجور الأعضاء</small>
                                    </div>
                                    <div class="col-lg-4 col-md-6">
                                        <label class="form-label small fw-bold text-dark">تاريخ الأجر المالي: <span class="text-danger">*</span></label>
                                        <input type="date" name="salary_date" class="form-control form-control-sm" value="{{ old('salary_date', date('Y-m-d')) }}" required>
                                        <small class="text-muted" style="font-size: 0.72rem;">تاريخ كشف الأجور الرسمي الصادر من الهيئة</small>
                                    </div>
                                    <div class="col-lg-4 col-md-12">
                                        <label class="form-label small fw-bold text-success">تاريخ سريان العمل به بالنظام: <span class="text-danger">*</span></label>
                                        <input type="date" name="effective_date" class="form-control form-control-sm border-success border-opacity-50" value="{{ old('effective_date', date('Y-m-d')) }}" required>
                                        <small class="text-muted" style="font-size: 0.72rem;">تاريخ بدء تطبيق الأجر على الحسابات بالنظام</small>
                                    </div>

                                    <!-- السطر الثاني: بيانات الاعتماد والقرار القانوني -->
                                    <div class="col-12">
                                        <div class="p-2 px-3 rounded bg-light border">
                                            <div class="row g-2 align-items-center">
                                                <div class="col-12">
                                                    <span class="small fw-bold text-secondary">
                                                        <i class="fas fa-balance-scale me-1 text-primary"></i> بيانات القرار والسند القانوني (لتوثيق الأثر الرجعي والتسويات):
                                                    </span>
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label mb-1" style="font-size: 0.75rem;">رقم القرار / السند:</label>
                                                    <input type="text" name="decision_number" class="form-control form-control-sm" placeholder="مثال: قرار 123 لسنة 2026" value="{{ old('decision_number') }}">
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label mb-1" style="font-size: 0.75rem;">تاريخ صدور القرار:</label>
                                                    <input type="date" name="approval_date" class="form-control form-control-sm" value="{{ old('approval_date') }}">
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label mb-1" style="font-size: 0.75rem;">الجهة المصدرة / السند القانوني:</label>
                                                    <input type="text" name="legal_reference" class="form-control form-control-sm" placeholder="مثال: قرار وزير النقل / مجلس إدارة الهيئة" value="{{ old('legal_reference') }}">
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- السطر الثالث: ملف الإكسيل وزر التنفيذ -->
                                    <div class="col-lg-8 col-md-7">
                                        <label class="form-label small fw-bold text-dark">ملف الإكسيل (.xlsx أو .xls): <span class="text-danger">*</span></label>
                                        <div class="input-group input-group-sm">
                                            <input type="file" name="file" accept=".xlsx,.xls" class="form-control" required>
                                            <a href="{{ route('salaries.template') }}" class="btn btn-outline-success">
                                                <i class="fas fa-download me-1"></i> تحميل النموذج
                                            </a>
                                        </div>
                                        <small class="text-muted d-block mt-1" style="font-size: 0.73rem;">
                                            يتضمن الملف الأعمدة: (الرقم القومي أو رقم الموظف أو الكود) و (قيمة الأجر الوظيفي).
                                        </small>
                                    </div>
                                    <div class="col-lg-4 col-md-5 d-flex align-items-end">
                                        <button type="submit" class="btn btn-primary btn-sm w-100 py-2 fw-bold shadow-sm">
                                            <i class="fas fa-cloud-upload-alt me-1"></i> استيراد وتسجيل الأجر في الأرشيف
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>

                        <!-- تبويب 2: تطبيق زيادة مئوية عامة -->
                        <div class="tab-pane fade" id="tab-percent" role="tabpanel" aria-labelledby="tab-percent-btn">
                            <form action="{{ route('salaries.global.increase') }}" method="POST" id="globalIncreaseForm"
                                  data-progress-modal="true"
                                  data-progress-title="جاري تطبيق الزيادة المئوية وحساب الأجور الجديدة..."
                                  data-progress-desc="يقوم النظام حالياً باحتساب وتطبيق نسبة الزيادة المئوية لجميع الموظفين وحفظ سجل فترات الأجور الجديد..."
                                  data-progress-status="جاري احتساب الزيادة وتحديث الأرشيف...">
                                @csrf
                                
                                <div class="row g-3">
                                    <!-- السطر الأول -->
                                    <div class="col-lg-6 col-md-12">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <label class="form-label small fw-bold text-dark mb-0">الأجر المرجعي للزيادة <span class="text-danger">*</span></label>
                                            <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2 text-decoration-none" id="btnToggleSalarySort" style="font-size: 0.72rem;" title="التبديل بين الترتيب الزمني (الأحدث أو الأقدم أولاً)">
                                                <i class="fas fa-sort me-1 text-primary"></i> <span id="sortDirectionText">الترتيب: الأحدث أولاً ▾</span>
                                            </button>
                                        </div>
                                        <select name="base_salary_date" id="base_salary_date_select" class="form-select form-select-sm" required>
                                            <option value="" selected disabled>-- اختر الأجر المسجل مسبقاً --</option>
                                            @if(isset($existingSalaries) && $existingSalaries->count() > 0)
                                                @foreach($existingSalaries as $salary)
                                                    @php
                                                        $isCurrentActive = ($activeSalaryDate && $salary->salary_date === $activeSalaryDate) || ($salaryEffectiveDate && $salary->effective_date === $salaryEffectiveDate);
                                                    @endphp
                                                    <option value="{{ $salary->salary_date }}" data-effective-date="{{ $salary->effective_date }}" {{ $isCurrentActive ? 'class=fw-bold' : '' }}>
                                                        {{ $salary->title }}
                                                        @if($isCurrentActive)
                                                            [الساري حالياً]
                                                        @endif
                                                        (سريان: {{ $salary->effective_date }})
                                                    </option>
                                                @endforeach
                                            @else
                                                <option value="" disabled>لا توجد أجور سابقة مسجلة في النظام</option>
                                            @endif
                                        </select>
                                        <small class="text-muted" style="font-size: 0.72rem;">سيتم احتساب الزيادة الجديدة تلقائياً بالبناء على هذا الأجر المرجعي</small>
                                    </div>
                                    <div class="col-lg-6 col-md-12">
                                        <label class="form-label small fw-bold text-dark">مسمى إصدار الأجر الجديد <span class="text-danger">*</span></label>
                                        <input type="text" name="title" class="form-control form-control-sm" placeholder="مثال: علاوة دورية 2026 (10%)" required>
                                        <small class="text-muted" style="font-size: 0.72rem;">المسمى المعتمد الذي سيوثق في الأرشيف وكشوفات الموظفين</small>
                                    </div>

                                    <!-- السطر الثاني: النسب والتواريخ -->
                                    <div class="col-lg-4 col-md-4">
                                        <label class="form-label small fw-bold text-dark">نسبة الزيادة (%) <span class="text-danger">*</span></label>
                                        <div class="input-group input-group-sm">
                                            <input type="number" step="0.01" name="percentage" class="form-control text-center fw-bold" placeholder="مثال: 10" required>
                                            <span class="input-group-text bg-light fw-bold">%</span>
                                        </div>
                                    </div>
                                    <div class="col-lg-4 col-md-4">
                                        <label class="form-label small fw-bold text-dark">تاريخ الأجر الجديد <span class="text-danger">*</span></label>
                                        <input type="date" name="salary_date" class="form-control form-control-sm" value="{{ date('Y-m-d') }}" required>
                                    </div>
                                    <div class="col-lg-4 col-md-4">
                                        <label class="form-label small fw-bold text-success">تاريخ سريانه بالنظام <span class="text-danger">*</span></label>
                                        <input type="date" name="effective_date" class="form-control form-control-sm border-success border-opacity-50" value="{{ date('Y-m-d') }}" required>
                                    </div>

                                    <!-- السطر الثالث: القرار والسند والزر -->
                                    <div class="col-12">
                                        <div class="p-2 px-3 rounded bg-light border">
                                            <div class="row g-2 align-items-center">
                                                <div class="col-12">
                                                    <span class="small fw-bold text-secondary">
                                                        <i class="fas fa-balance-scale me-1 text-primary"></i> بيانات القرار والسند (اختياري للأثر الرجعي والتسويات):
                                                    </span>
                                                </div>
                                                <div class="col-md-3">
                                                    <label class="form-label mb-1" style="font-size: 0.75rem;">رقم القرار:</label>
                                                    <input type="text" name="decision_number" class="form-control form-control-sm" placeholder="قرار رقم ...">
                                                </div>
                                                <div class="col-md-3">
                                                    <label class="form-label mb-1" style="font-size: 0.75rem;">تاريخ القرار:</label>
                                                    <input type="date" name="approval_date" class="form-control form-control-sm">
                                                </div>
                                                <div class="col-md-3">
                                                    <label class="form-label mb-1" style="font-size: 0.75rem;">السند القانوني:</label>
                                                    <input type="text" name="legal_reference" class="form-control form-control-sm" placeholder="جهة الاعتماد / السند">
                                                </div>
                                                <div class="col-md-3 d-flex align-items-end">
                                                    <button type="submit" class="btn btn-outline-dark btn-sm w-100 fw-bold py-1">
                                                        <i class="fas fa-magic me-1"></i> احتساب وتطبيق الزيادة آلياً
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 4. جدول أرشيف فترات الأجور الوظيفية (كامل العرض col-12 لاستيعاب كافة الأعمدة براحة تامة) -->
        <div class="col-12">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <span class="p-2.5 rounded-3 bg-primary bg-opacity-10 text-primary shadow-2xs">
                            <i class="fas fa-history fs-5"></i>
                        </span>
                        <div>
                            <h5 class="fw-bold mb-0 text-slate-900">أرشيف وسجل فترات الأجور الوظيفية المسجلة بالنظام</h5>
                            <small class="text-slate-500">جدول زمني متصل يوضح التدرج المالي لفترات الأجور الوظيفية لكافة الأعضاء المشمولين</small>
                        </div>
                        <span class="badge px-2.5 py-1.5 fs-6 ms-2 fw-bold" style="background-color: #f1f5f9; color: #334155; border: 1px solid #cbd5e1;">
                            {{ count($salaryBatches) }} فترات أجر مسجلة
                        </span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <form action="{{ route('salaries.batch.sync_derived') }}" method="POST" class="d-inline" onsubmit="return confirm('تأكيد مزامنة شجرة الأجور؟\nسيتم ربط كافة الأجور المشتقة بالأجور الأصلية المرجعية وإعادة احتسابها بالمعادلات اللائحية وتحديث شارات الأنساب لجميع الأعضاء.');">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-success fw-bold shadow-sm" title="مزامنة شجرة الأجور وربط كافة الأجور المشتقة بالأجور الأصلية وإعادة احتسابها لجميع الأعضاء">
                                <i class="fas fa-sitemap me-1"></i> مزامنة وربط شجرة الأجور المشتقة
                            </button>
                        </form>
                        <form action="{{ route('salaries.batch.recalibrate') }}" method="POST" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-primary fw-bold" title="إعادة معايرة فترات سريان وانتهاء الأجور تلقائياً">
                                <i class="fas fa-sync-alt me-1"></i> إعادة معايرة الفترات
                            </button>
                        </form>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table salary-table align-middle text-center mb-0 border-top">
                            <thead class="border-bottom" style="background-color: #f8fafc; font-size: 0.84rem;">
                                <tr class="text-slate-700">
                                    <th style="width: 45px;" class="py-3 text-center">#</th>
                                    <th style="min-width: 260px;" class="text-start py-3 ps-3">مسمى الأجر الوظيفي</th>
                                    <th style="min-width: 115px;" class="py-3 text-center">تاريخ الأجر المالي</th>
                                    <th style="min-width: 130px;" class="py-3 text-center">تاريخ بداية السريان</th>
                                    <th style="min-width: 170px;" class="py-3 text-center">فترة السريان (إلى تاريخ)</th>
                                    <th style="min-width: 230px;" class="text-start py-3">القرار والاعتماد القانوني</th>
                                    <th style="min-width: 110px;" class="py-3 text-center">عدد الأعضاء</th>
                                    <th style="min-width: 135px;" class="d-print-none py-3 text-center">الإجراءات</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php
                                    $today = date('Y-m-d');
                                @endphp
                                @forelse($salaryBatches as $index => $batch)
                                @php
                                    // تحديد تاريخ الانتهاء بناءً على تاريخ سريان الأجر الأحدث منه (السابق في الحلقة التنازلية)
                                    $endDate = null;
                                    if (isset($salaryBatches[$index - 1])) {
                                        $nextDate = $salaryBatches[$index - 1]->effective_date;
                                        $endDate = \Carbon\Carbon::parse($nextDate)->subDay()->format('Y-m-d');
                                    }

                                    $isFuture = ($batch->effective_date > $today);
                                    // الدفعة السارية حالياً هي التي بدأ سريانها وتاريخ انتهائها إما غير محدد أو في المستقبل
                                    $isCurrent = (! $isFuture) && ($endDate === null || $endDate >= $today);
                                @endphp
                                <tr class="{{ $isCurrent ? 'salary-row-current' : ($isFuture ? 'salary-row-future' : 'salary-row-archive') }}">
                                    <!-- المسلسل -->
                                    <td class="text-slate-500 font-monospace small fw-bold py-3 text-center">
                                        {{ $index + 1 }}
                                    </td>

                                    <!-- مسمى الأجر الوظيفي وحالته -->
                                    <td class="text-start py-3 ps-3">
                                        <div class="d-flex align-items-center flex-wrap gap-2">
                                            <span class="fw-bold text-slate-900" style="font-size: 0.95rem;">
                                                {{ $batch->title }}
                                            </span>
                                            @if($isCurrent)
                                                <span class="badge px-2 py-1 fw-bold" style="background-color: #dcfce7; color: #166534; border: 1px solid #86efac; font-size: 0.72rem;">
                                                    <i class="fas fa-check-circle me-1 text-success"></i> الساري حالياً
                                                </span>
                                            @elseif($isFuture)
                                                <span class="badge px-2 py-1 fw-bold" style="background-color: #fef3c7; color: #92400e; border: 1px solid #fcd34d; font-size: 0.72rem;">
                                                    <i class="fas fa-clock me-1 text-warning"></i> مجدول مستقبلاً
                                                </span>
                                            @endif
                                        </div>
                                        @if(isset($batch->derivation_type) && $batch->derivation_type === 'percentage')
                                            <div class="mt-1.5">
                                                <span class="d-inline-flex align-items-center gap-1.5 px-2 py-0.5 rounded text-slate-700" style="background-color: #f1f5f9; border: 1px solid #cbd5e1; font-size: 0.73rem;">
                                                    <span class="badge bg-primary text-white font-monospace px-1.5 py-0.5" style="font-size: 0.70rem;">
                                                        +{{ (float)($batch->percentage ?? $batch->derivation_rate ?? 0) }}%
                                                    </span>
                                                    <span class="fw-semibold">زيادة نسبية</span>
                                                    @if(!empty($batch->base_title))
                                                        <span class="text-slate-500">(مشتقة من: <strong class="text-slate-800">{{ $batch->base_title }}</strong>)</span>
                                                    @elseif(!empty($batch->base_salary_update_id))
                                                        <span class="text-slate-500">(مشتقة من دفعة #{{ $batch->base_salary_update_id }})</span>
                                                    @endif
                                                </span>
                                            </div>
                                        @endif
                                    </td>

                                    <!-- تاريخ الأجر المالي -->
                                    <td class="py-3 text-center">
                                        <span class="font-monospace fw-bold text-slate-800 fs-6 d-block">
                                            {{ $batch->salary_date }}
                                        </span>
                                        <span class="text-slate-400 small" style="font-size: 0.70rem;">تاريخ الاستحقاق</span>
                                    </td>

                                    <!-- تاريخ بداية السريان -->
                                    <td class="py-3 text-center">
                                        <span class="badge font-monospace px-2.5 py-1 fs-6 fw-bold shadow-2xs" style="background-color: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe;">
                                            <i class="fas fa-play-circle text-primary me-1" style="font-size: 0.70rem;"></i> {{ $batch->effective_date }}
                                        </span>
                                        <div class="text-slate-400 small mt-0.5" style="font-size: 0.70rem;">بدء النفاذ</div>
                                    </td>

                                    <!-- فترة السريان / إلى تاريخ -->
                                    <td class="py-3 text-center">
                                        @if($isFuture)
                                            <div class="font-monospace fw-bold text-amber-900 fs-6">
                                                {{ $endDate ?: 'مفتوح (أحدث أجر)' }}
                                            </div>
                                            <span class="badge px-2 py-0.5 mt-1 fw-bold" style="background-color: #fef3c7; color: #92400e; border: 1px solid #fcd34d; font-size: 0.70rem;">
                                                <i class="fas fa-clock me-1 text-warning"></i> مجدول لمستقبل {{ \Carbon\Carbon::parse($batch->effective_date)->format('Y') }}
                                            </span>
                                        @elseif($isCurrent)
                                            <div class="font-monospace fw-bold text-emerald-800 fs-6">
                                                {{ $endDate ?: 'مستمر حتى الآن' }}
                                            </div>
                                            <span class="badge px-2 py-0.5 mt-1 fw-bold" style="background-color: #dcfce7; color: #166534; border: 1px solid #86efac; font-size: 0.70rem;">
                                                <i class="fas fa-check-circle me-1 text-success"></i> ساري ومُعتمد حالياً
                                            </span>
                                        @else
                                            <div class="font-monospace fw-bold text-slate-700 fs-6">
                                                {{ $endDate ?: '---' }}
                                            </div>
                                            <span class="text-slate-400 small d-block mt-0.5" style="font-size: 0.70rem;">
                                                <i class="fas fa-archive me-1"></i> فترة منتهية بالأرشيف
                                            </span>
                                        @endif
                                    </td>

                                    <!-- القرار والاعتماد القانوني -->
                                    <td class="text-start py-3">
                                        @if(!empty($batch->decision_number) || !empty($batch->approval_date) || !empty($batch->legal_reference))
                                            <div class="p-2.5 rounded-3 text-start shadow-2xs" style="background-color: #f8fafc; border: 1px solid #e2e8f0;">
                                                <!-- رقم القرار -->
                                                @if(!empty($batch->decision_number))
                                                    <div class="fw-bold text-slate-900 d-flex align-items-center gap-1.5" style="font-size: 0.85rem;">
                                                        <i class="fas fa-file-contract text-primary" style="font-size: 0.85rem;"></i>
                                                        <span>قرار {{ str_contains($batch->decision_number, 'قرار') ? $batch->decision_number : 'رقم ' . $batch->decision_number }}</span>
                                                    </div>
                                                @endif

                                                <!-- تاريخ الاعتماد -->
                                                @if(!empty($batch->approval_date))
                                                    <div class="d-flex align-items-center gap-1.5 mt-1 text-slate-700" style="font-size: 0.78rem;">
                                                        <i class="fas fa-calendar-check text-success" style="font-size: 0.80rem;"></i>
                                                        <span class="text-slate-500">اعتماد الرقابة:</span>
                                                        <span class="font-monospace fw-bold text-slate-900">{{ $batch->approval_date }}</span>
                                                    </div>
                                                @endif

                                                <!-- السند القانوني إن كان مختلفاً عن رقم القرار -->
                                                @if(!empty($batch->legal_reference) && trim((string)$batch->legal_reference) !== trim((string)($batch->decision_number ?? '')))
                                                    <div class="text-slate-600 text-truncate mt-1" style="font-size: 0.73rem; max-width: 220px;" title="{{ $batch->legal_reference }}">
                                                        <i class="fas fa-university text-secondary me-1"></i> {{ $batch->legal_reference }}
                                                    </div>
                                                @endif

                                                <!-- شارة الأثر الرجعي -->
                                                @if(!empty($batch->approval_date) && !empty($batch->effective_date) && $batch->approval_date > $batch->effective_date)
                                                    <div class="mt-1.5">
                                                        <span class="badge px-2 py-0.5 fw-bold" style="background-color: #f3e8ff; color: #6b21a8; border: 1px solid #d8b4fe; font-size: 0.70rem;">
                                                            <i class="fas fa-history me-1"></i> سريان بأثر رجعي
                                                        </span>
                                                    </div>
                                                @endif
                                            </div>
                                        @else
                                            <div class="text-center py-2">
                                                <span class="text-slate-400 small font-monospace">---</span>
                                                <div class="text-slate-400" style="font-size: 0.68rem;">غير مسجل</div>
                                            </div>
                                        @endif
                                    </td>

                                    <!-- عدد الأعضاء المشمولين -->
                                    <td class="py-3 text-center">
                                        <div class="d-inline-flex flex-column align-items-center justify-content-center px-2.5 py-1.5 rounded-3 bg-white border shadow-2xs">
                                            <span class="font-monospace fw-bold text-slate-900 fs-6">
                                                <i class="fas fa-users text-primary opacity-50 me-1"></i>{{ number_format($batch->total_members) }}
                                            </span>
                                            <span class="text-slate-500" style="font-size: 0.68rem;">عضو مسجل</span>
                                        </div>
                                    </td>

                                    <!-- الإجراءات -->
                                    <td class="d-print-none py-3 text-center">
                                        <div class="d-flex justify-content-center align-items-center gap-1.5">
                                            <button type="button" class="btn btn-sm btn-outline-primary px-2.5 py-1 fw-bold shadow-2xs d-inline-flex align-items-center gap-1" data-bs-toggle="modal" data-bs-target="#editBatchModal{{ $batch->id }}" title="تعديل تاريخ السريان والمسمى والقرار">
                                                <i class="fas fa-edit"></i>
                                                <span>تعديل</span>
                                            </button>
                                            <form action="{{ route('salaries.batch.destroy', $batch->id) }}" method="POST" onsubmit="return confirm('تنبيه أمان جنائي: هل أنت متأكد من حذف دفعة الأجر ({{ $batch->title }})؟\nسيتم فك ارتباط الدفعة فقط مع الاحتفاظ التام بسجلات أجور الأعضاء التاريخية المحسوبة دون أي حذف.');" class="d-inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger px-2 py-1 shadow-2xs" title="فك ارتباط وحذف الدفعة التنظيمية دون حذف أجور الأعضاء">
                                                    <i class="fas fa-trash-alt"></i>
                                                </button>
                                            </form>
                                        </div>

                                        <!-- نافذة تعديل الدفعة وتاريخ السريان المنبثقة -->
                                        <div class="modal fade" id="editBatchModal{{ $batch->id }}" tabindex="-1" aria-hidden="true" dir="rtl">
                                            <div class="modal-dialog modal-dialog-centered">
                                                <div class="modal-content text-start border-0 shadow-lg rounded-3" dir="rtl">
                                                    <div class="modal-header bg-primary text-white">
                                                        <h5 class="modal-title fw-bold">
                                                            <i class="fas fa-edit me-1"></i> تعديل بيانات وتاريخ سريان الأجر الوظيفي
                                                        </h5>
                                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="إغلاق"></button>
                                                    </div>
                                                    <form action="{{ route('salaries.batch.update', $batch->id) }}" method="POST">
                                                        @csrf
                                                        @method('PUT')
                                                        <div class="modal-body text-end p-4">
                                                            <div class="alert alert-warning py-2 small mb-3">
                                                                <i class="fas fa-info-circle me-1"></i>
                                                                <strong>إصلاح فترات السريان:</strong> تعديل تاريخ السريان هنا سيقوم فورياً بتصحيح تاريخ السريان وتاريخ انتهاء السريان في أرشيف الأجور وسجلات جميع الأعضاء المرتبطين بهذا الأجر ({{ number_format($batch->total_members) }} عضو) وضبط الفترات السابقة واللاحقة تلقائياً لمنع أي تداخل.
                                                            </div>
                                                            <div class="mb-3">
                                                                <label class="form-label fw-bold">مسمى الأجر الوظيفي <span class="text-danger">*</span></label>
                                                                <input type="text" name="title" class="form-control fw-bold" required value="{{ $batch->title }}">
                                                            </div>
                                                            <div class="row g-2 mb-3">
                                                                <div class="col-6">
                                                                    <label class="form-label fw-bold">تاريخ الأجر <span class="text-danger">*</span></label>
                                                                    <input type="date" name="salary_date" class="form-control" required value="{{ $batch->salary_date }}">
                                                                </div>
                                                                <div class="col-6">
                                                                    <label class="form-label fw-bold text-primary">تاريخ السريان بالنظام <span class="text-danger">*</span></label>
                                                                    <input type="date" name="effective_date" class="form-control fw-bold border-primary" required value="{{ $batch->effective_date }}">
                                                                </div>
                                                            </div>

                                                            <div class="row g-2 mb-3 bg-light p-2 rounded border">
                                                                <div class="col-12">
                                                                    <span class="small fw-bold text-dark"><i class="fas fa-sitemap me-1 text-primary"></i>طبيعة واشتقاق الأجر الوظيفي:</span>
                                                                </div>
                                                                <div class="col-12">
                                                                    <select name="derivation_type" class="form-select form-select-sm fw-bold" onchange="document.getElementById('derivationFields_{{ $batch->id }}').style.display = (this.value === 'percentage' ? 'flex' : 'none');">
                                                                        <option value="absolute" {{ ($batch->derivation_type ?? 'absolute') === 'absolute' ? 'selected' : '' }}>أجر أصيل / قطعي (غير مشتق)</option>
                                                                        <option value="percentage" {{ ($batch->derivation_type ?? '') === 'percentage' ? 'selected' : '' }}>زيادة نسبية مشتقة من أجر آخر (%)</option>
                                                                    </select>
                                                                </div>
                                                                <div class="row g-2 mt-1 w-100 m-0" id="derivationFields_{{ $batch->id }}" style="display: {{ ($batch->derivation_type ?? '') === 'percentage' ? 'flex' : 'none' }};">
                                                                    <div class="col-7 pe-1">
                                                                        <label class="form-label small fw-bold mb-1">الدفعة المرجعية الأصلية:</label>
                                                                        <select name="base_salary_update_id" class="form-select form-select-sm">
                                                                            <option value="">-- اختر الدفعة المرجعية --</option>
                                                                            @foreach($existingSalaries as $exSal)
                                                                                @if($exSal->id != $batch->id)
                                                                                    <option value="{{ $exSal->id }}" {{ ($batch->base_salary_update_id == $exSal->id) ? 'selected' : '' }}>
                                                                                        {{ $exSal->title }} ({{ $exSal->effective_date }})
                                                                                    </option>
                                                                                @endif
                                                                            @endforeach
                                                                        </select>
                                                                    </div>
                                                                    <div class="col-5 ps-1">
                                                                        <label class="form-label small fw-bold mb-1">نسبة الزيادة (%):</label>
                                                                        <div class="input-group input-group-sm">
                                                                            <input type="number" step="0.01" min="0" name="percentage" class="form-control fw-bold font-monospace text-center" value="{{ (float)($batch->percentage ?? $batch->derivation_rate ?? 0) }}">
                                                                            <span class="input-group-text fw-bold">%</span>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </div>

                                                            <div class="row g-2 mb-3 bg-light p-2 rounded border">
                                                                <div class="col-12">
                                                                    <span class="small fw-bold text-secondary"><i class="fas fa-balance-scale me-1"></i>بيانات القرار والسند (للأثر الرجعي):</span>
                                                                </div>
                                                                <div class="col-6">
                                                                    <label class="form-label small fw-bold mb-1">رقم القرار:</label>
                                                                    <input type="text" name="decision_number" class="form-control form-control-sm" value="{{ $batch->decision_number ?? '' }}">
                                                                </div>
                                                                <div class="col-6">
                                                                    <label class="form-label small fw-bold mb-1">تاريخ صدور القرار:</label>
                                                                    <input type="date" name="approval_date" class="form-control form-control-sm" value="{{ $batch->approval_date ?? '' }}">
                                                                </div>
                                                                <div class="col-12 mt-1">
                                                                    <label class="form-label small fw-bold mb-1">السند القانوني:</label>
                                                                    <input type="text" name="legal_reference" class="form-control form-control-sm" value="{{ $batch->legal_reference ?? '' }}">
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer bg-light">
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                                                            <button type="submit" class="btn btn-primary fw-bold">
                                                                <i class="fas fa-save me-1"></i> حفظ وتصحيح فترات السريان
                                                            </button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="8" class="py-5 text-muted">
                                        <i class="fas fa-folder-open fs-2 d-block mb-2 text-secondary opacity-50"></i>
                                        لا توجد أجور دورية مسجلة بعد في الأرشيف. يمكنك استخدام نموذج الاستيراد بالأعلى لرفع أول دفعة.
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('styles')
<style>
    /* تحسين تناسق الألسنة والمظهر العام */
    #salaryActionTabs .nav-link {
        color: #475569;
        border-radius: 8px;
        transition: all 0.2s ease-in-out;
    }
    #salaryActionTabs .nav-link.active {
        background-color: var(--bs-primary, #1A5276);
        color: #ffffff;
        box-shadow: 0 2px 6px rgba(26, 82, 118, 0.25);
    }
    #salaryActionTabs .nav-link:hover:not(.active) {
        background-color: #f1f5f9;
        color: #0f172a;
    }
    .table th {
        font-weight: 700 !important;
        letter-spacing: -0.2px;
    }

    /* ألوان درجات الرمادي الكحلي (Slate System) لضمان تباين قراءة 100% */
    .text-slate-900 { color: #0f172a !important; }
    .text-slate-800 { color: #1e293b !important; }
    .text-slate-700 { color: #334155 !important; }
    .text-slate-600 { color: #475569 !important; }
    .text-slate-500 { color: #64748b !important; }
    .text-slate-400 { color: #94a3b8 !important; }
    .shadow-2xs { box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04) !important; }

    /* تنسيقات صفوف جدول الأجور الوظيفية لمنع الإجهاد البصري وتوضيح الحالات */
    .salary-table tbody tr {
        transition: background-color 0.15s ease-in-out;
        border-bottom: 1px solid #e2e8f0;
    }
    .salary-row-current {
        background-color: #f0fdf4 !important;
        border-right: 4px solid #16a34a !important;
    }
    .salary-row-current:hover {
        background-color: #dcfce7 !important;
    }
    .salary-row-future {
        background-color: #fffbeb !important;
        border-right: 4px solid #d97706 !important;
    }
    .salary-row-future:hover {
        background-color: #fef3c7 !important;
    }
    .salary-row-archive {
        background-color: #ffffff;
        border-right: 4px solid transparent;
    }
    .salary-row-archive:nth-child(even) {
        background-color: #fafbfc;
    }
    .salary-row-archive:hover {
        background-color: #f1f5f9 !important;
    }

    /* تنسيقات الطباعة: إخفاء كل شيء باستثناء تقرير الأخطاء */
    @media print {
        body * {
            visibility: hidden;
        }
        #errorReportArea, #errorReportArea * {
            visibility: visible;
        }
        #errorReportArea {
            position: absolute;
            left: 0;
            top: 0;
            width: 100%;
        }
        .d-print-none {
            display: none !important;
        }
    }
</style>
@endpush

@push('scripts')
<script>
    function printErrorReport() {
        window.print();
    }

    // زر عكس الترتيب الزمني في القائمة المنسدلة (الأحدث أولاً / الأقدم أولاً)
    document.getElementById('btnToggleSalarySort')?.addEventListener('click', function() {
        const select = document.getElementById('base_salary_date_select');
        if (!select) return;
        const placeholder = select.querySelector('option[disabled]');
        const options = Array.from(select.querySelectorAll('option:not([disabled])'));
        if (options.length <= 1) return;

        const currentVal = select.value;
        options.reverse();

        select.innerHTML = '';
        if (placeholder) select.appendChild(placeholder);
        options.forEach(opt => select.appendChild(opt));

        if (currentVal) {
            select.value = currentVal;
        }

        const textSpan = document.getElementById('sortDirectionText');
        if (textSpan) {
            if (textSpan.textContent.includes('الأحدث')) {
                textSpan.textContent = 'الترتيب: الأقدم أولاً ▴';
            } else {
                textSpan.textContent = 'الترتيب: الأحدث أولاً ▾';
            }
        }
    });

    // تبديل نص زر طي/إظهار لوحة العمليات
    const opsPanel = document.getElementById('salaryOperationsPanel');
    const toggleOpsText = document.getElementById('toggleOpsText');
    if (opsPanel && toggleOpsText) {
        opsPanel.addEventListener('hidden.bs.collapse', function () {
            toggleOpsText.textContent = 'إظهار نموذج إضافة وتحديث الأجور ▾';
        });
        opsPanel.addEventListener('shown.bs.collapse', function () {
            toggleOpsText.textContent = 'طي نموذج الإدخال ▴';
        });
    }
</script>
@endpush
@endsection
