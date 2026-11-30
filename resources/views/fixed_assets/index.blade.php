@extends('layouts.app')

@section('title', 'سجل الأصول الثابتة والإهلاك السنوي التاريخي')

@section('content')
<div class="container-fluid py-3">

    <!-- رسائل النجاح والأخطاء -->
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm d-flex align-items-center mb-3" role="alert">
            <i class="fas fa-check-circle fs-4 me-2"></i>
            <div class="fw-bold">{{ session('success') }}</div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="إغلاق"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show shadow-sm mb-3" role="alert">
            <div class="fw-bold mb-1"><i class="fas fa-exclamation-triangle me-1"></i> تعذر حفظ الأصل:</div>
            <ul class="mb-0 small">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="إغلاق"></button>
        </div>
    @endif

    <!-- الترويسة وأزرار التحكم -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h4 class="fw-bold mb-1 text-dark">
                <i class="fas fa-laptop-code text-primary me-2"></i>سجل الأصول الثابتة والإهلاك السنوي التاريخي (AST-DEP-01)
            </h4>
            <div class="text-muted small">
                إدارة الأصول الرأسمالية وأجهزة الحاسب الآلي وتتبع أقساط الإهلاك سنة بسنة من تاريخ الشراء وفق معايير المحاسبة والرقابة المالية.
            </div>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('fixed-assets.print-register') }}" target="_blank" class="btn btn-outline-dark fw-bold shadow-sm">
                <i class="fas fa-print me-1"></i> طباعة السجل الشامل للأصول
            </a>
            @can('financial.post')
            <button type="button" class="btn btn-outline-success fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#postAnnualDepModal">
                <i class="fas fa-book me-1"></i> ترحيل قيد إهلاك سنوي لليومية
            </button>
            <button type="button" class="btn btn-primary fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#createAssetModal">
                <i class="fas fa-plus-circle me-1"></i> إضافة أصل جديد
            </button>
            @endcan
        </div>
    </div>

    <!-- بطاقات المؤشرات المالية للأصول -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card shadow-sm border-0 border-start border-primary border-4 h-100 bg-white">
                <div class="card-body p-3">
                    <div class="text-muted small fw-bold">إجمالي التكلفة التاريخية</div>
                    <div class="fs-4 fw-bold font-monospace text-primary mt-1">{{ number_format($totalCost, 2) }} <small class="fs-6">ج.م</small></div>
                    <div class="text-muted small mt-1">تكلفة الشراء الأصلية لجميع الأصول</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card shadow-sm border-0 border-start border-danger border-4 h-100 bg-white">
                <div class="card-body p-3">
                    <div class="text-muted small fw-bold">مجمع الإهلاك التراكمي</div>
                    <div class="fs-4 fw-bold font-monospace text-danger mt-1">{{ number_format($totalAccumulatedDep, 2) }} <small class="fs-6">ج.م</small></div>
                    <div class="text-muted small mt-1">إجمالي ما تم إهلاكه دفترياً حتى الآن</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card shadow-sm border-0 border-start border-success border-4 h-100 bg-white">
                <div class="card-body p-3">
                    <div class="text-muted small fw-bold">صافي القيمة الدفترية الحالية</div>
                    <div class="fs-4 fw-bold font-monospace text-success mt-1">{{ number_format($totalCurrentBookValue, 2) }} <small class="fs-6">ج.م</small></div>
                    <div class="text-muted small mt-1">القيمة المتبقية المدرجة بالميزانية</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card shadow-sm border-0 border-start border-info border-4 h-100 bg-white">
                <div class="card-body p-3">
                    <div class="text-muted small fw-bold">حالة أسطول الأصول</div>
                    <div class="fs-4 fw-bold text-dark mt-1">
                        <span class="text-success">{{ $inServiceCount }} في الخدمة</span>
                        <span class="text-muted fs-6">/ {{ $fullyDepreciatedCount }} مهلك</span>
                    </div>
                    <div class="text-muted small mt-1">القيمة التذكارية: 1.00 ج.م للأصل المهلك</div>
                </div>
            </div>
        </div>
    </div>

    <!-- شريط البحث والفلترة -->
    <div class="card shadow-sm border-0 mb-3 bg-white">
        <div class="card-body p-3">
            <form action="{{ route('fixed-assets.index') }}" method="GET" class="row g-2 align-items-center">
                <div class="col-md-4">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light"><i class="fas fa-search"></i></span>
                        <input type="text" name="search" class="form-control" placeholder="ابحث باسم الأصل، الكود، السيريال، أو أمين العهدة..." value="{{ request('search') }}">
                    </div>
                </div>
                <div class="col-md-3">
                    <select name="category" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">-- جميع فئات الأصول --</option>
                        <option value="computers" {{ request('category') == 'computers' ? 'selected' : '' }}>أجهزة حاسب آلي وخوادم</option>
                        <option value="printers" {{ request('category') == 'printers' ? 'selected' : '' }}>طابعات وملحقات</option>
                        <option value="furniture" {{ request('category') == 'furniture' ? 'selected' : '' }}>أثاث ومفروشات</option>
                        <option value="vehicles" {{ request('category') == 'vehicles' ? 'selected' : '' }}>سيارات ومركبات</option>
                        <option value="devices" {{ request('category') == 'devices' ? 'selected' : '' }}>أجهزة ومعدات تقنية</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">-- جميع الحالات --</option>
                        <option value="in_service" {{ request('status') == 'in_service' ? 'selected' : '' }}>في الخدمة (يعمل)</option>
                        <option value="fully_depreciated" {{ request('status') == 'fully_depreciated' ? 'selected' : '' }}>مهلك دفترياً (قيمة تذكارية)</option>
                        <option value="disposed" {{ request('status') == 'disposed' ? 'selected' : '' }}>مستبعد / تم البيع</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-1">
                    <button type="submit" class="btn btn-sm btn-primary w-100 fw-bold">تصفية</button>
                    @if(request()->anyFilled(['search', 'category', 'status']))
                        <a href="{{ route('fixed-assets.index') }}" class="btn btn-sm btn-light border"><i class="fas fa-times"></i></a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- جدول الأصول الثابتة -->
    <div class="card shadow-sm border-0 mb-4 bg-white">
        <div class="card-header bg-dark text-white fw-bold d-flex justify-content-between align-items-center">
            <span><i class="fas fa-list me-2"></i>قائمة الأصول الثابتة المسجلة بالصندوق</span>
            <span class="badge bg-light text-dark">{{ $assets->total() }} أصل</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0 text-center">
                    <thead class="table-light small">
                        <tr>
                            <th>كود الأصل</th>
                            <th>اسم وتوصيف الأصل</th>
                            <th>الفئة</th>
                            <th>تاريخ الشراء</th>
                            <th>تكلفة الشراء</th>
                            <th>معدل الإهلاك</th>
                            <th>مجمع الإهلاك</th>
                            <th>صافي القيمة الدفترية</th>
                            <th>الحالة</th>
                            <th>أمين العهدة والمكان</th>
                            <th>إجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($assets as $ast)
                        <tr>
                            <td class="font-monospace fw-bold">
                                <a href="{{ route('fixed-assets.show', $ast->id) }}" class="text-decoration-none">
                                    <code>{{ $ast->asset_code }}</code>
                                </a>
                            </td>
                            <td class="fw-bold text-start ps-3">
                                <a href="{{ route('fixed-assets.show', $ast->id) }}" class="text-dark text-decoration-none">
                                    {{ $ast->name }}
                                </a>
                                @if($ast->serial_number)
                                    <div class="small text-muted font-monospace">S/N: {{ $ast->serial_number }}</div>
                                @endif
                            </td>
                            <td><span class="badge bg-secondary">{{ $ast->category_label }}</span></td>
                            <td class="small">{{ $ast->purchase_date->format('Y-m-d') }}</td>
                            <td class="font-monospace fw-bold text-dark">{{ number_format($ast->purchase_cost, 2) }} ج.م</td>
                            <td class="font-monospace fw-bold text-primary">{{ number_format($ast->depreciation_rate, 1) }}% قسط ثابت</td>
                            <td class="font-monospace fw-bold text-danger">{{ number_format($ast->total_accumulated_depreciation, 2) }} ج.م</td>
                            <td class="font-monospace fw-bold {{ $ast->current_book_value <= 1.00 ? 'text-muted' : 'text-success' }}">
                                {{ number_format($ast->current_book_value, 2) }} ج.م
                            </td>
                            <td>
                                <span class="badge {{ $ast->status == 'in_service' ? 'bg-success' : ($ast->status == 'fully_depreciated' ? 'bg-secondary' : 'bg-danger') }}">
                                    {{ $ast->status_label }}
                                </span>
                            </td>
                            <td class="small">
                                {{ $ast->custodian ?: 'غير محدد' }}
                                @if($ast->location)
                                    <br><span class="text-muted"><i class="fas fa-map-marker-alt me-1"></i>{{ $ast->location }}</span>
                                @endif
                            </td>
                            <td>
                                <div class="d-flex justify-content-center gap-1">
                                    <a href="{{ route('fixed-assets.show', $ast->id) }}" class="btn btn-sm btn-outline-primary py-0 px-2 fw-bold" title="عرض بطاقة الأصل وجدول الإهلاك التاريخي">
                                        <i class="fas fa-calendar-alt me-1"></i> جدول الإهلاك
                                    </a>
                                    <a href="{{ route('fixed-assets.print', $ast->id) }}" target="_blank" class="btn btn-sm btn-outline-secondary py-0 px-2" title="طباعة بطاقة الأصل">
                                        <i class="fas fa-print"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="11" class="py-5 text-muted">
                                <i class="fas fa-laptop fs-1 mb-3 d-block text-secondary"></i>
                                لا توجد أصول ثابتة مسجلة حتى الآن. انقر على "إضافة أصل جديد" لتسجيل أجهزة الحاسب الآلي وبناء جدول إهلاكها التاريخي.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($assets->hasPages())
                <div class="p-3 border-top d-flex justify-content-center">
                    {{ $assets->links() }}
                </div>
            @endif
        </div>
    </div>
</div>

<!-- نافذة إضافة أصل ثابت جديد -->
@include('fixed_assets._create_modal')

<!-- نافذة ترحيل قيد الإهلاك السنوي لليومية العامة -->
<div class="modal fade text-start" id="postAnnualDepModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title fw-bold"><i class="fas fa-book me-2"></i>ترحيل قيد إهلاك الأصول السنوي إلى اليومية العامة</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('fixed-assets.post-depreciation') }}" method="POST">
                @csrf
                <div class="modal-body p-3">
                    <div class="alert alert-light border small mb-3">
                        <i class="fas fa-info-circle text-primary me-1"></i>
                        يقوم هذا الإجراء باحتساب إجمالي أقساط إهلاك جميع الأصول الثابتة المستحقة عن السنة المحددة وتوليد <strong>قيد محاسبي مزدوج ومتزن في اليومية العامة</strong>:
                        <ul class="mb-0 mt-1">
                            <li><strong>مدين:</strong> حساب 5105 (مصروفات إدارية وعمومية - إهلاك أجهزة ومعدات)</li>
                            <li><strong>دائن:</strong> حساب 1205 (مجمع إهلاك الأجهزة والمعدات)</li>
                        </ul>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">السنة المالية المراد ترحيل إهلاكها <span class="text-danger">*</span></label>
                        <select name="year" class="form-select" required>
                            @for($y = (int)date('Y'); $y >= 2020; $y--)
                                <option value="{{ $y }}" {{ $y == date('Y') ? 'selected' : '' }}>العام المالي {{ $y }}</option>
                            @endfor
                        </select>
                        <div class="form-text small">يجب أن تقع في فترة محاسبية سنوية مفتوحة.</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-success fw-bold">
                        <i class="fas fa-check-circle me-1"></i> تأكيد الترحيل وتوليد القيد في اليومية
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@if($errors->any() || session('open_create_modal'))
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var myModal = new bootstrap.Modal(document.getElementById('createAssetModal'));
        myModal.show();
    });
</script>
@endif
@endsection
