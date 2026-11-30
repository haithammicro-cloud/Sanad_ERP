<div class="tab-pane fade {{ $activeTab === 'disbursement-letters' ? 'show active' : '' }}" id="disbursement-letters" role="tabpanel">
    {{-- 1. ضبط موعد التسليم الشهري للتقارير الرقابية --}}
    <div class="card border-0 shadow-sm rounded-4 mb-4 border-top border-4 border-danger">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h5 class="fw-bold text-dark mb-0">
                    <i class="fas fa-bell text-danger me-2"></i> إعداد الموعد النهائي الشهري للتقارير الرقابية والتسليم للجهات
                </h5>
                <small class="text-muted">يتم احتساب موعد استحقاق المهام الرقابية لكل شهر وتفعيل التنبيهات استناداً إلى هذا اليوم من الشهر التالي (الافتراضي: يوم 5).</small>
            </div>
            <a href="{{ route('regulatory.operations.index') }}" class="btn btn-sm btn-outline-danger fw-bold">
                <i class="fas fa-tasks me-1"></i> فتح مركز التقارير الرقابية الشهرية
            </a>
        </div>
        <div class="card-body p-4 bg-light">
            <form action="{{ route('settings.regulatory_deadline.update') }}" method="POST" class="row g-3 align-items-end">
                @csrf
                <div class="col-md-5">
                    <label class="form-label fw-bold text-dark">يوم التسليم المستهدف من الشهر التالي (1 - 28): <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text bg-white fw-bold text-danger">اليوم</span>
                        <input type="number" name="monthly_regulatory_deadline_day" class="form-control fw-bold font-monospace text-center" min="1" max="28" value="{{ old('monthly_regulatory_deadline_day', $regulatoryDeadlineDay ?? 5) }}" required>
                        <span class="input-group-text bg-white text-muted">من الشهر التالي</span>
                    </div>
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-danger fw-bold px-4 shadow-sm">
                        <i class="fas fa-save me-1"></i> اعتماد موعد التسليم الرقابي
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- 2. محرر ديباجات ومقدمات خطابات ومذكرات الصرف (التحكم حصرياً من الإعدادات) --}}
    <div class="card border-0 shadow-sm rounded-4 border-top border-4 border-primary">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h5 class="fw-bold text-dark mb-0">
                    <i class="fas fa-envelope-open-text text-primary me-2"></i> إدارة ديباجات ومقدمات خطابات ومذكرات الصرف
                </h5>
                <small class="text-muted">يتم التحكم في صياغة ومحتوى كافة الديباجات من هذه الشاشة فقط، وتُحقن آلياً في كشوف الصرف ومذكرات القروض والمزايا وخطابات المستشارين.</small>
            </div>
            <a href="{{ route('disbursement_letters.index') }}" class="btn btn-sm btn-outline-primary fw-bold">
                <i class="fas fa-print me-1"></i> شاشة إصدار وطباعة خطابات الصرف
            </a>
        </div>

        <div class="card-body p-4 bg-light">
            <div class="alert alert-info border-0 shadow-xs mb-4">
                <div class="fw-bold mb-1"><i class="fas fa-code text-primary me-1"></i> المتغيرات التلقائية المتاحة داخل النصوص (تُستبدل آلياً بالبيانات الفعلية عند الطباعة):</div>
                <div class="d-flex flex-wrap gap-2 small font-monospace">
                    <span class="badge bg-white text-dark border">{اسم_الصندوق}</span>
                    <span class="badge bg-white text-dark border">{القرار}</span>
                    <span class="badge bg-white text-dark border">{الفترة}</span>
                    <span class="badge bg-white text-dark border">{المبلغ}</span>
                    <span class="badge bg-white text-dark border">{التفقيط}</span>
                    <span class="badge bg-white text-dark border">{المستفيد}</span>
                    <span class="badge bg-white text-dark border">{العدد}</span>
                    <span class="badge bg-white text-dark border">{المرجع}</span>
                    <span class="badge bg-white text-dark border">{التاريخ}</span>
                    <span class="badge bg-white text-dark border">{البند}</span>
                </div>
            </div>

            @php
                $categoryLabels = \App\Models\DisbursementLetterTemplate::getCategories();
                $groupedTemplates = ($disbursementLetterTemplates ?? collect())->groupBy('category');
            @endphp

            @foreach($categoryLabels as $catKey => $catLabel)
                @if($groupedTemplates->has($catKey))
                    <div class="mb-4">
                        <h6 class="fw-bold text-primary border-bottom border-primary pb-2 mb-3">
                            <i class="fas fa-folder-open me-1"></i> {{ $catLabel }}
                        </h6>

                        <div class="row g-3">
                            @foreach($groupedTemplates[$catKey] as $tpl)
                                <div class="col-12">
                                    <div class="card border shadow-xs rounded-3">
                                        <div class="card-header bg-white py-2 px-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                                            <div>
                                                <strong class="text-dark">{{ $tpl->name }}</strong>
                                                <span class="badge bg-light text-muted border font-monospace ms-2">{{ $tpl->key }}</span>
                                                <span class="badge {{ $tpl->is_active ? 'bg-success' : 'bg-secondary' }} ms-1">
                                                    {{ $tpl->is_active ? 'مفعلة بالطباعة' : 'معطلة' }}
                                                </span>
                                            </div>
                                            <form action="{{ route('settings.disbursement_letters.reset', $tpl->id) }}" method="POST" class="d-inline" onsubmit="return confirm('استعادة النص الافتراضي المعتمد لهذه الديباجة؟');">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-outline-secondary fw-bold settings-action-btn">
                                                    <i class="fas fa-undo me-1"></i> استعادة الافتراضي
                                                </button>
                                            </form>
                                        </div>

                                        <form action="{{ route('settings.disbursement_letters.update', $tpl->id) }}" method="POST" class="card-body p-3">
                                            @csrf
                                            @method('PUT')
                                            <div class="row g-2">
                                                <div class="col-md-4">
                                                    <label class="form-label small fw-bold">عنوان الخطاب / المذكرة <span class="text-danger">*</span></label>
                                                    <input type="text" name="title" class="form-control form-control-sm fw-bold" value="{{ $tpl->title }}" required>
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label small fw-bold">المخاطَب (التوجيه)</label>
                                                    <input type="text" name="addressee" class="form-control form-control-sm" value="{{ $tpl->addressee }}">
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label small fw-bold">سطر الموضوع (بشأن)</label>
                                                    <input type="text" name="subject_line" class="form-control form-control-sm" value="{{ $tpl->subject_line }}">
                                                </div>
                                                <div class="col-md-8">
                                                    <label class="form-label small fw-bold">نص الديباجة والمقدمة <span class="text-danger">*</span></label>
                                                    <textarea name="preamble_text" class="form-control form-control-sm" rows="3" required>{{ $tpl->preamble_text }}</textarea>
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label small fw-bold">نص الختام والتوجيه</label>
                                                    <textarea name="closing_text" class="form-control form-control-sm" rows="3">{{ $tpl->closing_text }}</textarea>
                                                </div>
                                                <div class="col-12 d-flex justify-content-between align-items-center pt-2 border-top mt-2">
                                                    <div class="form-check form-switch">
                                                        <input type="hidden" name="is_active" value="0">
                                                        <input class="form-check-input sanad-switch" type="checkbox" name="is_active" value="1" id="tplActive_{{ $tpl->id }}" {{ $tpl->is_active ? 'checked' : '' }}>
                                                        <label class="form-check-label small fw-bold" for="tplActive_{{ $tpl->id }}">تضمين هذه الديباجة تلقائياً عند الطباعة</label>
                                                    </div>
                                                    <button type="submit" class="btn btn-sm btn-primary fw-bold px-3 shadow-xs">
                                                        <i class="fas fa-save me-1"></i> حفظ تعديل الديباجة
                                                    </button>
                                                </div>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            @endforeach
        </div>
    </div>
</div>
