        <!-- 1. الهوية المؤسسية والشعار وإشهار الصندوق -->
        <div class="tab-pane fade {{ $activeTab === 'identity' ? 'show active' : '' }}" id="identity">
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-primary text-white py-3 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-bold"><i class="fas fa-id-card me-2"></i> البيانات الرسمية، إشهار الصندوق، واللوجو والختم</h5>
                    <button type="button" class="btn btn-sm btn-warning fw-bold rounded-pill px-3 shadow-xs btn-section-edit-toggle" onclick="toggleSettingsEditMode()">
                        <i class="fas fa-edit me-1"></i> <span>تعديل</span>
                    </button>
                </div>
                <div class="card-body p-4 bg-light">
                    <form action="{{ route('settings.fund.profile.update') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold">اسم الصندوق الكامل <span class="text-danger">*</span></label>
                                <input type="text" name="name" class="form-control" value="{{ old('name', $profile->name ?? '') }}" required placeholder="مثال: صندوق التأمين الخاص للعاملين بـ...">
                                <small class="text-muted">يظهر هذا الاسم في كافة الترويسات والتقارير وسندات القبض والصرف.</small>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-bold">الاسم المختصر</label>
                                <input type="text" name="short_name" class="form-control" value="{{ old('short_name', $profile->short_name ?? '') }}" placeholder="مثال: صندوق الطرق والكباري">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-bold">الجهة التابع لها الصندوق</label>
                                <input type="text" name="entity_name" class="form-control" value="{{ old('entity_name', $profile->entity_name ?? '') }}" placeholder="مثال: الهيئة العامة للطرق والكباري">
                            </div>

                            <div class="col-md-3">
                                <label class="form-label fw-bold">رقم قرار الإنشاء / الإشهار</label>
                                <input type="text" name="decree_number" class="form-control" value="{{ old('decree_number', $profile->decree_number ?? '') }}" placeholder="مثال: 548">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-bold">سنة القرار</label>
                                <input type="text" name="decree_year" class="form-control" value="{{ old('decree_year', $profile->decree_year ?? '') }}" placeholder="مثال: 1994">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">نص القرار الرسمي كاملاً</label>
                                <input type="text" name="decree_text" class="form-control" value="{{ old('decree_text', $profile->decree_text ?? '') }}" placeholder="مثال: قرار وزير الاقتصاد رقم 548 لسنة 1994">
                            </div>

                            <div class="col-md-3">
                                <label class="form-label fw-bold">رقم القيد بالرقابة المالية (FRA)</label>
                                <input type="text" name="registration_number" class="form-control" value="{{ old('registration_number', $profile->registration_number ?? '') }}" placeholder="مثال: 548/1994">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-bold">رقم البطاقة الضريبية</label>
                                <input type="text" name="tax_number" class="form-control" value="{{ old('tax_number', $profile->tax_number ?? '') }}" placeholder="مثال: 100-245-890">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-bold">اسم العملة <span class="text-danger">*</span></label>
                                <input type="text" name="currency_name" class="form-control" value="{{ old('currency_name', $profile->currency_name ?? 'جنيه مصري') }}" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-bold">رمز العملة المختصر <span class="text-danger">*</span></label>
                                <input type="text" name="currency_symbol" class="form-control" value="{{ old('currency_symbol', $profile->currency_symbol ?? 'ج.م') }}" required>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-bold">عنوان المقر الرئيسي للصندوق</label>
                                <input type="text" name="address" class="form-control" value="{{ old('address', $profile->address ?? '') }}">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-bold">رقم الهاتف</label>
                                <input type="text" name="phone" class="form-control" value="{{ old('phone', $profile->phone ?? '') }}">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-bold">البريد الإلكتروني</label>
                                <input type="email" name="email" class="form-control" value="{{ old('email', $profile->email ?? '') }}">
                            </div>

                            <div class="col-md-3">
                                <label class="form-label fw-bold">بداية السنة المالية (الشهر)</label>
                                <input type="number" name="fiscal_year_start_month" min="1" max="12" class="form-control text-center" value="{{ old('fiscal_year_start_month', $profile->fiscal_year_start_month ?? 7) }}" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-bold">بداية السنة المالية (اليوم)</label>
                                <input type="number" name="fiscal_year_start_day" min="1" max="31" class="form-control text-center" value="{{ old('fiscal_year_start_day', $profile->fiscal_year_start_day ?? 1) }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">الجهة الإشرافية والرقابية</label>
                                <input type="text" name="supervisory_authority" class="form-control" value="{{ old('supervisory_authority', $profile->supervisory_authority ?? 'الهيئة العامة للرقابة المالية (FRA)') }}">
                            </div>

                            <div class="col-md-12">
                                <label class="form-label fw-bold">القانون الحاكم والسند التشريعي</label>
                                <input type="text" name="governing_law" class="form-control" value="{{ old('governing_law', $profile->governing_law ?? '') }}">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-bold">شعار الصندوق (Logo)</label>
                                <input type="file" name="logo" class="form-control" accept="image/*">
                                @if(!empty($profile->logo_path))
                                    <div class="mt-2 d-flex align-items-center gap-2">
                                        <img src="{{ fund_logo() }}" alt="الشعار" style="max-height: 50px;" class="border p-1 bg-white rounded">
                                        <span class="small text-muted">الشعار الحالي</span>
                                    </div>
                                @endif
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-bold">الختم الرسمي للصندوق (Stamp)</label>
                                <input type="file" name="stamp" class="form-control" accept="image/*">
                                @if(!empty($profile->stamp_path))
                                    <div class="mt-2 d-flex align-items-center gap-2">
                                        <img src="{{ fund_stamp() }}" alt="الختم" style="max-height: 50px;" class="border p-1 bg-white rounded">
                                        <span class="small text-muted">الختم الحالي</span>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <div class="mt-4 text-end settings-submit-container">
                            <div class="settings-locked-notice align-items-center justify-content-end gap-2 text-muted small py-2">
                                <i class="fas fa-lock text-secondary"></i>
                                <span>الخلايا في وضع العرض فقط. اضغط على <strong>زر التعديل</strong> بالأعلى أو برأس القسم لتنشيط الحقول وحفظ التعديلات.</span>
                            </div>
                            <button type="submit" class="btn btn-primary px-4 fw-bold shadow-sm">
                                <i class="fas fa-save me-1"></i> حفظ وتحديث هوية الصندوق
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
