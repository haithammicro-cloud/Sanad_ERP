@extends('layouts.app')

@section('content')
<div class="container-fluid px-4 py-3" dir="rtl">

    <!-- Header -->
    <div class="mb-4 border-bottom pb-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h2 class="fw-bold text-dark mb-1">
                <i class="fas fa-boxes-packing text-primary me-2"></i>منصة الهجرة التاريخية والفحص الاستباقي الذكي (Migration & Pre-flight Toolkit)
            </h2>
            <p class="text-muted mb-0">
                بيئة مستقلة وآمنة لاستيراد بيانات الـ 4000 عضو وأرشيف الـ 32 سنة. تعتمد الرقم القومي كمعيار هوية أساسي، وتوفر فحصاً استباقياً شاملاً قبل التأثير على قاعدة البيانات الحية.
            </p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('settings.index') }}" class="btn btn-outline-secondary fw-bold shadow-sm">
                ← العودة للإعدادات العامة
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success border-0 shadow-sm d-flex align-items-center gap-2 mb-4">
            <i class="fas fa-check-circle fs-5"></i>
            <div>{{ session('success') }}</div>
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger border-0 shadow-sm d-flex align-items-center gap-2 mb-4">
            <i class="fas fa-exclamation-triangle fs-5"></i>
            <div>{{ $errors->first() }}</div>
        </div>
    @endif

    <!-- 4 Specialized Migration Modules -->
    <div class="row g-4 mb-5">
        <!-- 1. Master Members -->
        <div class="col-lg-3 col-md-6">
            <div class="card h-100 border-0 shadow-sm" style="border-top: 4px solid #0d6efd !important;">
                <div class="card-header bg-white py-3">
                    <span class="badge bg-primary float-start">المرحلة الأولى</span>
                    <h5 class="fw-bold mb-0 text-primary"><i class="fas fa-users me-2"></i>1. سجل الأعضاء الأساسي</h5>
                </div>
                <div class="card-body d-flex flex-column">
                    <p class="text-muted small mb-3">
                        استيراد البيانات الشخصية والوظيفية. يستخرج النظام تاريخ الميلاد والنوع والمحافظة <strong>تلقائياً من الرقم القومي</strong> لتقليل أعمدة الإكسيل.
                    </p>
                    <div class="bg-light p-2 rounded small text-muted mb-3 border">
                        <strong>الأعمدة المطلوبة بالإكسيل:</strong><br>
                        <code>الرقم القومي، الاسم الرباعي، كود الموظف، تاريخ التعيين، تاريخ الاشتراك، الأجر الحالي</code>
                    </div>

                    <form action="{{ route('migration.upload', 'members') }}" method="POST" enctype="multipart/form-data" class="mt-auto">
                        @csrf
                        <div class="mb-2">
                            <label class="form-label small fw-bold">الإدارة التابع لها (اختياري كقيمة افتراضية):</label>
                            <select name="department_id" class="form-select form-select-sm">
                                <option value="">-- محددة داخل الملف أو عامة --</option>
                                @foreach($departments as $dept)
                                    <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <input type="file" name="file" class="form-control form-control-sm" accept=".xlsx,.xls,.csv" required>
                        </div>
                        <div class="d-flex gap-2">
                            <a href="{{ route('migration.template', 'members') }}" class="btn btn-outline-primary btn-sm flex-grow-1 fw-bold">
                                <i class="fas fa-download me-1"></i> تحميل النموذج
                            </a>
                            <button type="submit" class="btn btn-primary btn-sm flex-grow-1 fw-bold">
                                <i class="fas fa-upload me-1"></i> فحص الملف
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- 2. Salaries Increments -->
        <div class="col-lg-3 col-md-6">
            <div class="card h-100 border-0 shadow-sm" style="border-top: 4px solid #198754 !important;">
                <div class="card-header bg-white py-3">
                    <span class="badge bg-success float-start">المرحلة الثانية</span>
                    <h5 class="fw-bold mb-0 text-success"><i class="fas fa-money-bill-wave me-2"></i>2. تدرج الأجور</h5>
                </div>
                <div class="card-body d-flex flex-column">
                    <p class="text-muted small mb-3">
                        تحديث الأجور التاريخية بدقة. <strong>عمودان فقط بالإكسيل</strong>، ويتم تحديد تاريخ السريان وبيان الزيادة مباشرة من الواجهة منعاً للأخطاء.
                    </p>
                    <div class="bg-light p-2 rounded small text-muted mb-3 border">
                        <strong>الأعمدة المطلوبة بالإكسيل:</strong><br>
                        <code>الرقم القومي للعضو، اسم العضو (استرشادي)، الأجر الأساسي الجديد</code>
                    </div>

                    <form action="{{ route('migration.upload', 'salaries') }}" method="POST" enctype="multipart/form-data" class="mt-auto">
                        @csrf
                        <div class="mb-2">
                            <label class="form-label small fw-bold">تاريخ سريان دفعة الأجور:</label>
                            <input type="date" name="effective_date" class="form-control form-control-sm" value="{{ date('Y-07-01') }}" required>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-bold">بيان / رقم قرار الزيادة:</label>
                            <input type="text" name="notes" class="form-control form-control-sm" placeholder="علاوة سنوية / تسوية أجور" value="تسوية أجر سنوي">
                        </div>
                        <div class="mb-3">
                            <input type="file" name="file" class="form-control form-control-sm" accept=".xlsx,.xls,.csv" required>
                        </div>
                        <div class="d-flex gap-2">
                            <a href="{{ route('migration.template', 'salaries') }}" class="btn btn-outline-success btn-sm flex-grow-1 fw-bold">
                                <i class="fas fa-download me-1"></i> تحميل النموذج
                            </a>
                            <button type="submit" class="btn btn-success btn-sm flex-grow-1 fw-bold">
                                <i class="fas fa-upload me-1"></i> فحص الملف
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- 3. Subscriptions Matrix -->
        <div class="col-lg-3 col-md-6">
            <div class="card h-100 border-0 shadow-sm" style="border-top: 4px solid #fd7e14 !important;">
                <div class="card-header bg-white py-3">
                    <span class="badge bg-warning text-dark float-start">المرحلة الثالثة</span>
                    <h5 class="fw-bold mb-0 text-dark"><i class="fas fa-table-cells me-2"></i>3. مصفوفة الاشتراكات</h5>
                </div>
                <div class="card-body d-flex flex-column">
                    <p class="text-muted small mb-3">
                        رفع مصفوفة الـ 12 شهراً سنوياً مصنفة حسب نوع وبند الاشتراك، لحفظ وتصنيف الأرصدة التاريخية بدقة في سجلات العضو دون دمجها.
                    </p>
                    <div class="bg-light p-2 rounded small text-muted mb-3 border">
                        <strong>الأعمدة المطلوبة بالإكسيل:</strong><br>
                        <code>الرقم القومي، اسم العضو (استرشادي)، يناير، فبراير ... ديسمبر</code>
                    </div>

                    <form action="{{ route('migration.upload', 'subscriptions') }}" method="POST" enctype="multipart/form-data" class="mt-auto">
                        @csrf
                        <div class="mb-2">
                            <label class="form-label small fw-bold">السنة المستهدفة:</label>
                            <input type="number" name="year" class="form-control form-control-sm" value="{{ date('Y') - 1 }}" min="1994" max="2050" required>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-bold text-primary"><i class="fas fa-layer-group me-1"></i>نوع الاشتراك:</label>
                            <select name="subscription_type_id" id="migration_subscription_type_id" class="form-select form-select-sm" onchange="updateMigrationSubscriptionDetails()">
                                @foreach($subscriptionTypes ?? [] as $st)
                                    <option value="{{ $st->id }}" {{ $loop->first ? 'selected' : '' }}>{{ $st->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-bold text-primary"><i class="fas fa-tag me-1"></i>بند الاشتراك:</label>
                            <select name="subscription_detail_id" id="migration_subscription_detail_id" class="form-select form-select-sm">
                                <!-- يتم التعبئة تلقائياً عبر الجافاسكريبت -->
                            </select>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-bold">حالة السداد للمبالغ الواردة:</label>
                            <select name="is_paid" class="form-select form-select-sm">
                                <option value="1" selected>مسددة بالكامل (أرصدة تاريخية)</option>
                                <option value="0">غير مسددة (مستحقات معلقة)</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <input type="file" name="file" class="form-control form-control-sm" accept=".xlsx,.xls,.csv" required>
                        </div>
                        <div class="d-flex gap-2">
                            <a href="{{ route('migration.template', 'subscriptions') }}" class="btn btn-outline-warning text-dark btn-sm flex-grow-1 fw-bold">
                                <i class="fas fa-download me-1"></i> تحميل النموذج
                            </a>
                            <button type="submit" class="btn btn-warning text-dark btn-sm flex-grow-1 fw-bold">
                                <i class="fas fa-upload me-1"></i> فحص الملف
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- 4. Active Loans -->
        <div class="col-lg-3 col-md-6">
            <div class="card h-100 border-0 shadow-sm" style="border-top: 4px solid #6f42c1 !important;">
                <div class="card-header bg-white py-3">
                    <span class="badge bg-purple text-white float-start" style="background-color: #6f42c1;">المرحلة الرابعة</span>
                    <h5 class="fw-bold mb-0 text-purple" style="color: #6f42c1;"><i class="fas fa-hand-holding-dollar me-2"></i>4. القروض السارية</h5>
                </div>
                <div class="card-body d-flex flex-column">
                    <p class="text-muted small mb-3">
                        تسجيل القروض المفتوحة القائمة لحظة بدء التشغيل فقط. يتولى النظام توليد جدول الأقساط المتبقية آلياً وربطها بسجلات السداد.
                    </p>
                    <div class="bg-light p-2 rounded small text-muted mb-3 border">
                        <strong>الأعمدة المطلوبة بالإكسيل:</strong><br>
                        <code>الرقم القومي، اسم العضو (استرشادي)، أصل القرض، المتبقي، القسط، الأقساط، تاريخ القرض، الشيك</code>
                    </div>

                    <form action="{{ route('migration.upload', 'loans') }}" method="POST" enctype="multipart/form-data" class="mt-auto">
                        @csrf
                        <div class="mb-2">
                            <label class="form-label small fw-bold">نسبة المصاريف الإدارية (%):</label>
                            <input type="number" step="0.1" name="interest_rate" class="form-control form-control-sm" value="0.0">
                        </div>
                        <div class="mb-3">
                            <input type="file" name="file" class="form-control form-control-sm" accept=".xlsx,.xls,.csv" required>
                        </div>
                        <div class="d-flex gap-2">
                            <a href="{{ route('migration.template', 'loans') }}" class="btn btn-outline-secondary btn-sm flex-grow-1 fw-bold">
                                <i class="fas fa-download me-1"></i> تحميل النموذج
                            </a>
                            <button type="submit" class="btn btn-dark btn-sm flex-grow-1 fw-bold">
                                <i class="fas fa-upload me-1"></i> فحص الملف
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Batches History Table & Smart Tabs -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <span class="fw-bold fs-5 text-dark"><i class="fas fa-history text-primary me-2"></i>سجل دفعات الهجرة والفحص المسبق</span>
                <span class="text-muted small ms-2 d-none d-md-inline">| تنظيم وفهرسة ذكية تمنع تراكم الدفعات</span>
            </div>
            
            <!-- 4 Smart Filter Tabs -->
            <ul class="nav nav-pills card-header-pills gap-1">
                <li class="nav-item">
                    <a href="{{ route('migration.index', ['status' => 'pending']) }}" class="nav-link py-1 px-3 fw-bold {{ $status === 'pending' ? 'active bg-warning text-dark' : 'text-muted' }}">
                        <i class="fas fa-hourglass-half me-1"></i> بانتظار الاعتماد
                        <span class="badge {{ $status === 'pending' ? 'bg-dark text-white' : 'bg-light text-dark border' }} ms-1">{{ $counts['pending'] }}</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('migration.index', ['status' => 'committed']) }}" class="nav-link py-1 px-3 fw-bold {{ $status === 'committed' ? 'active bg-success text-white' : 'text-muted' }}">
                        <i class="fas fa-check-double me-1"></i> المعتمدة والمرحلة
                        <span class="badge {{ $status === 'committed' ? 'bg-white text-success' : 'bg-light text-dark border' }} ms-1">{{ $counts['committed'] }}</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('migration.index', ['status' => 'cancelled']) }}" class="nav-link py-1 px-3 fw-bold {{ $status === 'cancelled' ? 'active bg-secondary text-white' : 'text-muted' }}">
                        <i class="fas fa-ban me-1"></i> الملغاة
                        <span class="badge {{ $status === 'cancelled' ? 'bg-white text-dark' : 'bg-light text-dark border' }} ms-1">{{ $counts['cancelled'] }}</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('migration.index', ['status' => 'all']) }}" class="nav-link py-1 px-3 fw-bold {{ $status === 'all' ? 'active bg-dark text-white' : 'text-muted' }}">
                        <i class="fas fa-layer-group me-1"></i> الكل والأرشيف
                        <span class="badge {{ $status === 'all' ? 'bg-primary text-white' : 'bg-light text-dark border' }} ms-1">{{ $counts['all'] }}</span>
                    </a>
                </li>
            </ul>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-striped table-hover align-middle mb-0 text-center">
                    <thead class="table-light small">
                        <tr>
                            <th>كود الدفعة</th>
                            <th>نوع الاستيراد</th>
                            <th>اسم الملف المرفوع</th>
                            <th>إجمالي السطور</th>
                            <th>السليمة ✅</th>
                            <th>الأخطاء ❌</th>
                            <th>التحذيرات ⚠️</th>
                            <th>الحالة</th>
                            <th>المستخدم</th>
                            <th>تاريخ الفحص</th>
                            <th>الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody class="small">
                        @forelse($batches as $b)
                            <tr>
                                <td class="fw-bold text-primary font-monospace">{{ $b->batch_code }}</td>
                                <td>{{ $b->type_name_ar }}</td>
                                <td class="text-truncate" style="max-width: 160px;" title="{{ $b->original_filename }}">{{ $b->original_filename }}</td>
                                <td class="fw-bold">{{ number_format($b->total_rows) }}</td>
                                <td class="text-success fw-bold">{{ number_format($b->valid_rows) }}</td>
                                <td class="text-danger fw-bold">{{ number_format($b->invalid_rows) }}</td>
                                <td class="text-warning fw-bold">{{ number_format($b->warning_rows) }}</td>
                                <td>
                                    @switch($b->status)
                                        @case('validated')
                                            <span class="badge bg-info text-dark">جاهزة للمراجعة والاعتماد</span>
                                            @break
                                        @case('committed')
                                            <span class="badge bg-success">تم الترحيل للإنتاج بنجاح</span>
                                            @break
                                        @case('partially_committed')
                                            <span class="badge bg-warning text-dark">تم ترحيل السليم مع تخطي الأخطاء</span>
                                            @break
                                        @case('cancelled')
                                            <span class="badge bg-secondary">ملغاة</span>
                                            @break
                                    @endswitch
                                </td>
                                <td>{{ $b->user->name ?? '-' }}</td>
                                <td>{{ $b->created_at->format('Y-m-d H:i') }}</td>
                                <td>
                                    <a href="{{ route('migration.show', $b->id) }}" class="btn btn-sm btn-outline-primary fw-bold">
                                        <i class="fas fa-eye me-1"></i> مراجعة واعتماد
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="11" class="text-muted py-5 text-center">
                                    <div class="mb-2">
                                        @if($status === 'pending')
                                            <i class="fas fa-circle-check fs-2 text-success d-block mb-2"></i>
                                            <div class="fw-bold text-dark fs-6">لا توجد دفعات استيراد معلقة بانتظار الاعتماد حالياً</div>
                                            <div class="small text-muted mt-1">جميع الملفات المرفوعة تمت معالجتها بالكامل، أو يمكنك استعراض الدفعات السابقة عبر تبويب "المعتمدة والمرحلة".</div>
                                        @elseif($status === 'committed')
                                            <i class="fas fa-folder-open fs-2 text-muted d-block mb-2"></i>
                                            <div class="fw-bold text-dark fs-6">لا توجد دفعات مرحلة حتى الآن</div>
                                            <div class="small text-muted mt-1">عند اعتماد أي دفعة سليمة ستظهر هنا كأرشيف تاريخي دائم.</div>
                                        @elseif($status === 'cancelled')
                                            <i class="fas fa-trash-can fs-2 text-muted d-block mb-2"></i>
                                            <div class="fw-bold text-dark fs-6">لا توجد دفعات ملغاة</div>
                                        @else
                                            <i class="fas fa-boxes-packing fs-2 text-muted d-block mb-2"></i>
                                            <div class="fw-bold text-dark fs-6">لا توجد أي دفعات استيراد مسجلة حتى الآن</div>
                                            <div class="small text-muted mt-1">اختر أحد الأنظمة الأربعة أعلاه لبدء الفحص الاستباقي.</div>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($batches->hasPages())
                <div class="p-3 border-top">
                    {{ $batches->links() }}
                </div>
            @endif
        </div>
    </div>
</div>

<!-- Migration Processing Loading Overlay -->
<div id="migrationLoadingOverlay" class="d-none position-fixed top-0 start-0 w-100 h-100 flex-column justify-content-center align-items-center" style="background: rgba(15, 23, 42, 0.85); backdrop-filter: blur(6px); z-index: 99999;">
    <div class="card border-0 shadow-lg text-center p-4 bg-white rounded-4" style="max-width: 480px; width: 90%;">
        <div class="mb-3">
            <div class="spinner-border text-primary" style="width: 3.5rem; height: 3.5rem; border-width: 0.35em;" role="status">
                <span class="visually-hidden">جاري المعالجة...</span>
            </div>
        </div>
        <h5 class="fw-bold text-dark mb-1">جاري فحص وتدقيق ملف البيانات</h5>
        <p class="text-muted small mb-3">
            يقوم محرك الفحص الاستباقي الآن بمطابقة وتدقيق الأرقام القومية للأسطر، وفحص شروط اللائحة وكشف التكرارات...
        </p>

        <!-- Progress Steps -->
        <div class="list-group list-group-flush small text-start border rounded-3 mb-3 p-2 bg-light font-sans" dir="rtl">
            <div class="d-flex align-items-center gap-2 py-1 text-success">
                <i class="fas fa-check-circle"></i> <span>1. استلام ملف الإكسيل ومطابقة الأعمدة الذكية</span>
            </div>
            <div class="d-flex align-items-center gap-2 py-1 text-primary fw-bold">
                <i class="fas fa-spinner fa-spin"></i> <span>2. التدقيق الجنائي للأرقام القومية الـ 14</span>
            </div>
            <div class="d-flex align-items-center gap-2 py-1 text-muted">
                <i class="fas fa-circle-notch"></i> <span>3. تجهيز تقرير الفحص لمنطقة الانتظار (Staging)</span>
            </div>
        </div>

        <div class="d-flex justify-content-between align-items-center bg-light p-2 rounded-3 text-muted small">
            <span><i class="fas fa-clock me-1 text-warning"></i> الوقت المنقضي:</span>
            <span id="migrationTimer" class="fw-bold font-monospace text-primary">00:00</span>
        </div>

        <div class="x-small text-danger mt-3">
            <i class="fas fa-triangle-exclamation me-1"></i> يرجى عدم إغلاق أو تحديث الصفحة حتى تكتمل المعالجة بالكامل.
        </div>
    </div>
</div>

@push('scripts')
<script>
// تحديث بنود الاشتراك ديناميكياً في المرحلة الثالثة (مصفوفة الاشتراكات)
const migrationSubscriptionTypes = @json($subscriptionTypes ?? []);

function updateMigrationSubscriptionDetails() {
    const typeSelect = document.getElementById('migration_subscription_type_id');
    const detailSelect = document.getElementById('migration_subscription_detail_id');
    if (!typeSelect || !detailSelect) return;

    const selectedTypeId = typeSelect.value;
    detailSelect.innerHTML = '';

    const selectedType = migrationSubscriptionTypes.find(t => t.id == selectedTypeId);
    if (selectedType && selectedType.details && selectedType.details.length > 0) {
        selectedType.details.forEach((detail, idx) => {
            const opt = document.createElement('option');
            opt.value = detail.id;
            opt.textContent = detail.name;
            if (idx === 0) opt.selected = true;
            detailSelect.appendChild(opt);
        });
    } else {
        const opt = document.createElement('option');
        opt.value = '';
        opt.textContent = '-- لا توجد بنود متاحة --';
        detailSelect.appendChild(opt);
    }
}

document.addEventListener('DOMContentLoaded', function () {
    updateMigrationSubscriptionDetails();

    const overlay = document.getElementById('migrationLoadingOverlay');
    const timerElem = document.getElementById('migrationTimer');
    let timerInterval = null;
    let secondsElapsed = 0;

    const forms = document.querySelectorAll('form[action*="system-migration/upload"]');
    forms.forEach(form => {
        form.addEventListener('submit', function (e) {
            const fileInput = form.querySelector('input[type="file"]');
            if (!fileInput || !fileInput.files.length) {
                return;
            }

            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> جاري الفحص...';
            }

            if (overlay) {
                overlay.classList.remove('d-none');
                overlay.classList.add('d-flex');

                secondsElapsed = 0;
                if (timerInterval) clearInterval(timerInterval);
                timerInterval = setInterval(function () {
                    secondsElapsed++;
                    const mins = String(Math.floor(secondsElapsed / 60)).padStart(2, '0');
                    const secs = String(secondsElapsed % 60).padStart(2, '0');
                    if (timerElem) {
                        timerElem.textContent = `${mins}:${secs}`;
                    }
                }, 1000);
            }
        });
    });
});
</script>
@endpush
@endsection
