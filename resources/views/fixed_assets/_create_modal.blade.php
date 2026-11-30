<!-- نافذة إضافة أصل ثابت جديد -->
<div class="modal fade text-start" id="createAssetModal" tabindex="-1" aria-labelledby="createAssetModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content shadow-lg border-0">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold" id="createAssetModalLabel">
                    <i class="fas fa-plus-circle me-2"></i>تسجيل أصل ثابت جديد واحتساب جدول الإهلاك
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="إغلاق"></button>
            </div>
            <form action="{{ route('fixed-assets.store') }}" method="POST">
                @csrf
                <div class="modal-body p-4">

                    @if($errors->any())
                        <div class="alert alert-danger alert-dismissible fade show mb-3" role="alert">
                            <div class="fw-bold"><i class="fas fa-exclamation-triangle me-1"></i> تعذر حفظ الأصل:</div>
                            <ul class="mb-0 small mt-1">
                                @foreach($errors->all() as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    <div class="alert alert-light border small text-muted mb-3">
                        <i class="fas fa-info-circle text-primary me-1"></i>
                        يمكنك إضافة أجهزة الحاسب، الطابعات، الخوادم أو أي أصول أخرى تباعاً وبدون حد أقصى. سيقوم النظام فور الحفظ ببناء جدول الإهلاك التاريخي سنة بسنة حتى العام المالي الجاري.
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">كود الأصل (تسلسلي فريد)</label>
                            <input type="text" name="asset_code" id="modal_asset_code" class="form-control font-monospace @error('asset_code') is-invalid @enderror" placeholder="مثال: AST-COMP-001" value="{{ old('asset_code', $nextCode ?? '') }}">
                            <div class="form-text small text-muted">اتركه كما هو أو فارغاً ليقوم النظام بتوليده تلقائياً بالتسلسل بدون تعارض.</div>
                            @error('asset_code')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">اسم وتوصيف الأصل <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" placeholder="مثال: أجهزة كمبيوتر إدارة الصندوق (Core i7)" value="{{ old('name') }}" required>
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">فئة الأصل <span class="text-danger">*</span></label>
                            <select name="category" id="modal_asset_category" class="form-select @error('category') is-invalid @enderror" required onchange="updateDefaultDepRate(this.value)">
                                <option value="computers" {{ old('category') == 'computers' ? 'selected' : '' }}>أجهزة حاسب آلي وخوادم (25% سنوياً)</option>
                                <option value="printers" {{ old('category') == 'printers' ? 'selected' : '' }}>طابعات وماكينات تصوير ومسح ضوئي (20%)</option>
                                <option value="devices" {{ old('category') == 'devices' ? 'selected' : '' }}>أجهزة شبكات ومعدات إلكترونية (20%)</option>
                                <option value="furniture" {{ old('category') == 'furniture' ? 'selected' : '' }}>أثاث ومفروشات مكتبية (10%)</option>
                                <option value="vehicles" {{ old('category') == 'vehicles' ? 'selected' : '' }}>سيارات ومركبات (20%)</option>
                                <option value="other" {{ old('category') == 'other' ? 'selected' : '' }}>أصول أخرى</option>
                            </select>
                            @error('category')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">تاريخ الشراء التاريخي <span class="text-danger">*</span></label>
                            <input type="date" name="purchase_date" class="form-control @error('purchase_date') is-invalid @enderror" value="{{ old('purchase_date', date('Y-01-01')) }}" required>
                            <div class="form-text small text-muted">يبدأ احتساب الإهلاك من تاريخ الشراء سنة بسنة حتى العام الجاري.</div>
                            @error('purchase_date')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">تكلفة الشراء الأصلية <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="number" step="0.01" min="0.01" name="purchase_cost" class="form-control font-monospace @error('purchase_cost') is-invalid @enderror" placeholder="0.00" value="{{ old('purchase_cost') }}" required>
                                <span class="input-group-text">ج.م</span>
                            </div>
                            @error('purchase_cost')
                                <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">نسبة الإهلاك السنوية (%) <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="number" step="0.01" min="0.01" max="100" name="depreciation_rate" id="modal_dep_rate" class="form-control font-monospace @error('depreciation_rate') is-invalid @enderror" value="{{ old('depreciation_rate', '25.00') }}" required>
                                <span class="input-group-text">%</span>
                            </div>
                            <div class="form-text small text-muted">حاسب آلي: 25% (4 سنوات) - طابعات: 20%.</div>
                            @error('depreciation_rate')
                                <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">القيمة التذكارية (الخردة) <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="number" step="0.01" min="0" name="salvage_value" class="form-control font-monospace @error('salvage_value') is-invalid @enderror" value="{{ old('salvage_value', '1.00') }}" required>
                                <span class="input-group-text">ج.م</span>
                            </div>
                            <div class="form-text small text-muted">1 جنيه مصري لإثبات بقاء الأصل بالخدمة.</div>
                            @error('salvage_value')
                                <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">أمين العهدة (المسؤول)</label>
                            <input type="text" name="custodian" class="form-control" placeholder="اسم الموظف المستلم للعهدة" value="{{ old('custodian') }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">مكان التواجد / الإدارة</label>
                            <input type="text" name="location" class="form-control" placeholder="مثال: مقر الصندوق - إدارة الحسابات" value="{{ old('location') }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">الرقم المسلسل (Serial No)</label>
                            <input type="text" name="serial_number" class="form-control font-monospace" placeholder="Serial / Service Tag" value="{{ old('serial_number') }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold">ملاحظات وبيانات إضافية</label>
                            <textarea name="notes" class="form-control" rows="2" placeholder="أي مواصفات فنية أو تفاصيل عقد الشراء والضمان...">{{ old('notes') }}</textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light d-flex justify-content-between">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <div class="d-flex gap-2">
                        <button type="submit" name="save_and_add_another" value="1" class="btn btn-success fw-bold px-3 shadow-sm">
                            <i class="fas fa-plus-circle me-1"></i> حفظ وإضافة أصل آخر
                        </button>
                        <button type="submit" name="save_and_view" class="btn btn-primary fw-bold px-3 shadow-sm">
                            <i class="fas fa-save me-1"></i> حفظ الأصل وبناء جدول الإهلاك
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function updateDefaultDepRate(category) {
    var rateInput = document.getElementById('modal_dep_rate');
    if (!rateInput) return;
    if (category === 'computers') {
        rateInput.value = '25.00';
    } else if (category === 'printers' || category === 'devices' || category === 'vehicles') {
        rateInput.value = '20.00';
    } else if (category === 'furniture') {
        rateInput.value = '10.00';
    }
}
</script>
