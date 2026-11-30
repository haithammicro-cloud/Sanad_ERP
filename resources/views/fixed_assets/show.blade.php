@extends('layouts.app')

@section('title', 'بطاقة الأصل وجدول الإهلاك التاريخي - ' . $asset->name)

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
            <div class="fw-bold mb-1"><i class="fas fa-exclamation-triangle me-1"></i> تنبيه:</div>
            <ul class="mb-0 small">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="إغلاق"></button>
        </div>
    @endif

    <!-- شريط العنوان والرجوع -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <div class="mb-1">
                <a href="{{ route('fixed-assets.index') }}" class="text-decoration-none text-muted small">
                    <i class="fas fa-arrow-right me-1"></i> العودة لسجل الأصول الثابتة
                </a>
            </div>
            <h4 class="fw-bold mb-0 text-dark">
                <i class="fas fa-desktop text-primary me-2"></i>بطاقة الأصل: {{ $asset->name }} 
                <span class="font-monospace text-muted fs-5">({{ $asset->asset_code }})</span>
            </h4>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-primary fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#createAssetModal">
                <i class="fas fa-plus-circle me-1"></i> إضافة أصل جديد
            </button>
            <a href="{{ route('fixed-assets.print', $asset->id) }}" target="_blank" class="btn btn-outline-dark fw-bold shadow-sm">
                <i class="fas fa-print me-1"></i> طباعة بطاقة الأصل
            </a>
            <button type="button" class="btn btn-outline-secondary fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#editAssetModal">
                <i class="fas fa-edit me-1"></i> تعديل بيانات الأصل
            </button>
            <form action="{{ route('fixed-assets.destroy', $asset->id) }}" method="POST" onsubmit="return confirm('هل أنت متأكد من حذف أو استبعاد هذا الأصل؟');" class="d-inline">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-outline-danger fw-bold shadow-sm" title="حذف الأصل أو استبعاده">
                    <i class="fas fa-trash-alt me-1"></i> حذف / استبعاد
                </button>
            </form>
        </div>
    </div>

    <!-- البطاقة الرئيسية لبيانات الأصل -->
    <div class="card shadow-sm border-0 mb-4 bg-white">
        <div class="card-header bg-dark text-white fw-bold d-flex justify-content-between align-items-center">
            <span><i class="fas fa-info-circle me-2"></i>البيانات التأسيسية للأصل وقواعد إهلاكه</span>
            <span class="badge {{ $asset->status == 'in_service' ? 'bg-success' : ($asset->status == 'fully_depreciated' ? 'bg-secondary' : 'bg-danger') }} fs-6">
                {{ $asset->status_label }}
            </span>
        </div>
        <div class="card-body p-4">
            <div class="row g-3">
                <div class="col-md-3">
                    <div class="text-muted small">كود الأصل:</div>
                    <div class="font-monospace fw-bold fs-5 text-primary">{{ $asset->asset_code }}</div>
                </div>
                <div class="col-md-3">
                    <div class="text-muted small">فئة الأصل:</div>
                    <div class="fw-bold fs-6">{{ $asset->category_label }}</div>
                </div>
                <div class="col-md-3">
                    <div class="text-muted small">تاريخ الشراء التاريخي:</div>
                    <div class="fw-bold fs-6">{{ $asset->purchase_date->format('Y-m-d') }}</div>
                </div>
                <div class="col-md-3">
                    <div class="text-muted small">الرقم المسلسل (S/N):</div>
                    <div class="font-monospace fw-bold fs-6">{{ $asset->serial_number ?: 'غير مسجل' }}</div>
                </div>

                <div class="col-12"><hr class="my-1"></div>

                <div class="col-md-3">
                    <div class="text-muted small">تكلفة الشراء الأصلية:</div>
                    <div class="font-monospace fw-bold fs-5 text-dark">{{ number_format($asset->purchase_cost, 2) }} ج.م</div>
                </div>
                <div class="col-md-3">
                    <div class="text-muted small">معدل الإهلاك وطريقته:</div>
                    <div class="fw-bold fs-6 text-primary">{{ number_format($asset->depreciation_rate, 1) }}% سنوياً (قسط ثابت)</div>
                </div>
                <div class="col-md-3">
                    <div class="text-muted small">القيمة التذكارية (الخردة):</div>
                    <div class="font-monospace fw-bold fs-6 text-muted">{{ number_format($asset->salvage_value, 2) }} ج.م</div>
                </div>
                <div class="col-md-3">
                    <div class="text-muted small">صافي القيمة الدفترية الحالية:</div>
                    <div class="font-monospace fw-bold fs-5 {{ $asset->current_book_value <= 1.00 ? 'text-muted' : 'text-success' }}">
                        {{ number_format($asset->current_book_value, 2) }} ج.م
                    </div>
                </div>

                <div class="col-12"><hr class="my-1"></div>

                <div class="col-md-4">
                    <div class="text-muted small">أمين العهدة (المسؤول):</div>
                    <div class="fw-bold">{{ $asset->custodian ?: 'غير محدد' }}</div>
                </div>
                <div class="col-md-4">
                    <div class="text-muted small">مكان التواجد / الإدارة:</div>
                    <div class="fw-bold"><i class="fas fa-map-marker-alt text-danger me-1"></i>{{ $asset->location ?: 'مقر الصندوق' }}</div>
                </div>
                <div class="col-md-4">
                    <div class="text-muted small">الملاحظات:</div>
                    <div class="small">{{ $asset->notes ?: 'لا توجد ملاحظات مسجلة.' }}</div>
                </div>
            </div>
        </div>
    </div>

    <!-- جدول تتبع الإهلاك التاريخي سنة بسنة من تاريخ الشراء -->
    <div class="card shadow-sm border-0 mb-4 bg-white">
        <div class="card-header bg-primary text-white fw-bold d-flex justify-content-between align-items-center">
            <span>
                <i class="fas fa-calendar-alt me-2"></i>جدول تتبع الإهلاك التاريخي سنة بسنة (من {{ $asset->purchase_date->year }} حتى {{ date('Y') }})
            </span>
            <span class="badge bg-light text-primary">القسط الثابت: {{ number_format($asset->depreciation_rate, 1) }}% سنوياً</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-striped align-middle mb-0 text-center">
                    <thead class="table-light small">
                        <tr>
                            <th style="width: 10%;">السنة المالية</th>
                            <th style="width: 18%;">رصيد أول المدة (ج.م)</th>
                            <th style="width: 18%;">قسط إهلاك السنة (ج.م)</th>
                            <th style="width: 18%;">مجمع الإهلاك التراكمي (ج.م)</th>
                            <th style="width: 18%;">صافي القيمة الدفترية آخر السنة</th>
                            <th style="width: 18%;">حالة القيد المحاسبي باليومية</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($asset->depreciations as $dep)
                        <tr class="{{ $dep->financial_year == date('Y') ? 'table-warning fw-bold' : '' }}">
                            <td class="font-monospace fw-bold fs-6">
                                {{ $dep->financial_year }}
                                @if($dep->financial_year == $asset->purchase_date->year)
                                    <span class="badge bg-info text-dark small d-block mt-1">سنة الشراء</span>
                                @elseif($dep->financial_year == date('Y'))
                                    <span class="badge bg-primary small d-block mt-1">العام الجاري</span>
                                @endif
                            </td>
                            <td class="font-monospace text-end pe-3">{{ number_format($dep->opening_book_value, 2) }}</td>
                            <td class="font-monospace text-end pe-3 text-danger fw-bold">
                                {{ number_format($dep->depreciation_amount, 2) }}
                                @if($dep->depreciation_amount <= 0)
                                    <span class="badge bg-light text-muted small d-block">مهلك بالكامل</span>
                                @endif
                            </td>
                            <td class="font-monospace text-end pe-3 fw-bold">{{ number_format($dep->accumulated_depreciation, 2) }}</td>
                            <td class="font-monospace text-end pe-3 fw-bold {{ $dep->ending_book_value <= 1.00 ? 'text-muted' : 'text-success' }}">
                                {{ number_format($dep->ending_book_value, 2) }}
                                @if($dep->ending_book_value <= 1.00)
                                    <span class="badge bg-secondary small d-block">قيمة تذكارية (1 ج.م)</span>
                                @endif
                            </td>
                            <td>
                                @if($dep->is_posted)
                                    <span class="badge bg-success mb-1"><i class="fas fa-check-circle me-1"></i>مرحل باليومية</span>
                                    @if($dep->journalEntry)
                                        <div class="small">
                                            <a href="{{ route('journal_entries.index', ['search' => $dep->journalEntry->entry_number]) }}" target="_blank" class="text-decoration-none font-monospace">
                                                قيد #{{ $dep->journalEntry->entry_number }}
                                            </a>
                                        </div>
                                    @endif
                                @else
                                    <span class="badge bg-warning text-dark mb-1">غير مرحل</span>
                                    @if($dep->depreciation_amount > 0)
                                        <form action="{{ route('fixed-assets.post-depreciation') }}" method="POST" onsubmit="return confirm('تأكيد ترحيل قيد إهلاك هذا الأصل لعام {{ $dep->financial_year }}؟');" class="d-inline">
                                            @csrf
                                            <input type="hidden" name="year" value="{{ $dep->financial_year }}">
                                            <input type="hidden" name="fixed_asset_id" value="{{ $asset->id }}">
                                            <button type="submit" class="btn btn-sm btn-outline-primary py-0 px-1 small" title="ترحيل قيد هذه السنة الآن">
                                                <i class="fas fa-share-square me-1"></i> ترحيل القيد
                                            </button>
                                        </form>
                                    @endif
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="py-4 text-muted">لا يوجد جدول إهلاك مسجل.</td>
                        </tr>
                        @endforelse
                    </tbody>
                    <tfoot class="table-light fw-bold">
                        <tr>
                            <td class="text-start ps-3" colspan="2">إجمالي ما تم إهلاكه دفترياً حتى الآن:</td>
                            <td class="font-monospace text-end pe-3 text-danger fs-6">{{ number_format($asset->total_accumulated_depreciation, 2) }} ج.م</td>
                            <td class="text-start ps-3">صافي القيمة الدفترية الحالية:</td>
                            <td class="font-monospace text-end pe-3 text-success fs-6">{{ number_format($asset->current_book_value, 2) }} ج.م</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- نافذة تعديل بيانات الأصل -->
<div class="modal fade text-start" id="editAssetModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold">تعديل بيانات الأصل: {{ $asset->name }}</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('fixed-assets.update', $asset->id) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">اسم وتوصيف الأصل <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" value="{{ $asset->name }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">فئة الأصل <span class="text-danger">*</span></label>
                            <select name="category" class="form-select" required>
                                <option value="computers" {{ $asset->category == 'computers' ? 'selected' : '' }}>أجهزة حاسب آلي وخوادم</option>
                                <option value="printers" {{ $asset->category == 'printers' ? 'selected' : '' }}>طابعات وملحقات</option>
                                <option value="devices" {{ $asset->category == 'devices' ? 'selected' : '' }}>أجهزة ومعدات تقنية</option>
                                <option value="furniture" {{ $asset->category == 'furniture' ? 'selected' : '' }}>أثاث ومفروشات</option>
                                <option value="vehicles" {{ $asset->category == 'vehicles' ? 'selected' : '' }}>سيارات ومركبات</option>
                                <option value="other" {{ $asset->category == 'other' ? 'selected' : '' }}>أصول أخرى</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">تاريخ الشراء <span class="text-danger">*</span></label>
                            <input type="date" name="purchase_date" class="form-control" value="{{ $asset->purchase_date->format('Y-m-d') }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">تكلفة الشراء <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" name="purchase_cost" class="form-control font-monospace" value="{{ $asset->purchase_cost }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">نسبة الإهلاك السنوية (%) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" name="depreciation_rate" class="form-control font-monospace" value="{{ $asset->depreciation_rate }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">القيمة التذكارية</label>
                            <input type="number" step="0.01" name="salvage_value" class="form-control font-monospace" value="{{ $asset->salvage_value }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">حالة الأصل <span class="text-danger">*</span></label>
                            <select name="status" class="form-select" required>
                                <option value="in_service" {{ $asset->status == 'in_service' ? 'selected' : '' }}>في الخدمة (يعمل)</option>
                                <option value="fully_depreciated" {{ $asset->status == 'fully_depreciated' ? 'selected' : '' }}>مهلك دفترياً (قيمة تذكارية)</option>
                                <option value="disposed" {{ $asset->status == 'disposed' ? 'selected' : '' }}>مستبعد / تم البيع</option>
                                <option value="scrapped" {{ $asset->status == 'scrapped' ? 'selected' : '' }}>مكهن</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">الرقم المسلسل (S/N)</label>
                            <input type="text" name="serial_number" class="form-control font-monospace" value="{{ $asset->serial_number }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">أمين العهدة</label>
                            <input type="text" name="custodian" class="form-control" value="{{ $asset->custodian }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">مكان التواجد</label>
                            <input type="text" name="location" class="form-control" value="{{ $asset->location }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold">الملاحظات</label>
                            <textarea name="notes" class="form-control" rows="2">{{ $asset->notes }}</textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-primary fw-bold">حفظ التعديلات وتحديث الجدول</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- نافذة إضافة أصل ثابت جديد -->
@include('fixed_assets._create_modal')

@if($errors->any() || session('open_create_modal'))
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var myModal = new bootstrap.Modal(document.getElementById('createAssetModal'));
        myModal.show();
    });
</script>
@endif

@endsection
