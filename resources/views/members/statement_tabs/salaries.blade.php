                <!-- 7. تبويب تدرج الأجر الوظيفي والمحطات المالية -->
                <div class="tab-pane fade" id="tab-salaries" role="tabpanel" aria-labelledby="tab-salaries-btn">
                    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                        <div>
                            <h5 class="fw-bold text-dark mb-0">
                                <i class="fas fa-chart-line text-info me-2"></i> سجل تدرج الأجر الوظيفي والمحطات المالية
                            </h5>
                            <small class="text-muted">الأساس الحسابي لاشتراكات ومزايا العضو عبر مساره الوظيفي</small>
                        </div>
                        <div class="d-flex gap-2 d-print-none">
                            <button type="button" class="btn btn-sm btn-success fw-bold text-white shadow-sm px-3" data-bs-toggle="modal" data-bs-target="#addSalaryModal">
                                <i class="fas fa-plus-circle me-1"></i> إضافة أجر وظيفي جديد
                            </button>
                            <a href="{{ route('members.salaries.index', $member->id) }}" class="btn btn-sm btn-outline-primary fw-bold shadow-sm">
                                <i class="fas fa-list me-1"></i> سجل الأجور الكامل
                            </a>
                        </div>
                    </div>

                    <!-- محطات النمو المالي الأفقية -->
                    @if(!empty($careerTimeline))
                    <div class="card border shadow-none mb-4 bg-light d-print-none">
                        <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center py-2">
                            <h6 class="fw-bold text-dark mb-0">
                                <i class="fas fa-history text-success me-2"></i> محطات النمو المالي لتدرج الأجر الوظيفي
                            </h6>
                            <span class="badge bg-primary">{{ count($careerTimeline) }} محطة مسجلة</span>
                        </div>
                        <div class="card-body p-3">
                            <div class="d-flex gap-3 overflow-auto pb-2" style="scrollbar-width: thin;">
                                @foreach($careerTimeline as $idx => $mStone)
                                <div class="card border border-primary border-opacity-25 shadow-none flex-shrink-0" style="width: 220px; background-color: #fdfefe;">
                                    <div class="card-body p-2 text-center">
                                        <span class="badge bg-primary-subtle text-primary fw-bold font-monospace mb-1">{{ $mStone['date'] }}</span>
                                        <h5 class="fw-bold text-dark font-monospace mb-1">{{ number_format($mStone['basic_salary'], 2) }} ج.م</h5>
                                        <div class="small fw-semibold text-truncate mb-1" title="{{ $mStone['title'] }}">{{ $mStone['title'] }}</div>
                                        @if($mStone['growth_diff'] > 0)
                                        <div class="small text-success fw-bold font-monospace">
                                            <i class="fas fa-arrow-up"></i> +{{ number_format($mStone['growth_diff'], 2) }} ج.م (+{{ $mStone['growth_pct'] }}%)
                                        </div>
                                        @else
                                        <div class="small text-muted font-monospace">بداية التعيين بالهيئة</div>
                                        @endif
                                        <small class="text-muted d-block text-truncate mt-1" style="font-size: 0.75rem;" title="{{ $mStone['reason'] }}">{{ $mStone['reason'] }}</small>
                                    </div>
                                </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                    @endif

                    <!-- جدول سجل الأجور -->
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped text-center align-middle mb-0 shadow-sm">
                            <thead class="table-light">
                                <tr>
                                    <th>#</th>
                                    <th>الأجر الوظيفي الأساسي</th>
                                    <th>تاريخ السريان</th>
                                    <th>المسمى أو سبب التعديل</th>
                                    <th>تاريخ التسجيل</th>
                                    <th class="d-print-none" style="width: 170px;">الإجراءات</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($salaries ?? [] as $sal)
                                @php
                                    $effDate = $sal->effective_from ?? $sal->effective_date;
                                    $salaryLabel = $sal->reason ?? ($sal->notes ?? ($sal->title ?: 'تعديل أجر دوري'));
                                @endphp
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td class="fw-bold text-primary font-monospace fs-6">
                                        {{ number_format($sal->basic_salary, 2) }} ج.م
                                        @if(!empty($sal->is_locked_by_settlement))
                                            <span class="badge bg-danger ms-1 px-2 py-1 small" title="{{ $sal->lock_reason ?? 'مجمد بصرف مطالبة' }}">
                                                <i class="fas fa-lock me-1"></i>مجمد
                                            </span>
                                        @endif
                                    </td>
                                    <td class="font-monospace fw-bold">{{ $effDate ? \Carbon\Carbon::parse($effDate)->format('Y-m-d') : '---' }}</td>
                                    <td class="fw-semibold text-dark">
                                        {{ $salaryLabel }}
                                        @if(method_exists($sal, 'isDerived') && $sal->isDerived())
                                            <div class="mt-1">
                                                <span class="badge bg-info-subtle text-info border border-info px-2 py-1 small">
                                                    <i class="fas fa-link me-1"></i>{{ $sal->derivation_label }}
                                                </span>
                                            </div>
                                        @endif
                                        @if(method_exists($sal, 'derivedSalaries') && $sal->derivedSalaries->isNotEmpty())
                                            <div class="mt-1">
                                                <span class="badge bg-light text-secondary border px-2 py-1 small" title="تعديل هذا الأجر يعيد حساب الأجور المشتقة منه تلقائياً">
                                                    <i class="fas fa-sitemap me-1"></i>يرتبط به {{ $sal->derivedSalaries->count() }} أجور تابعة
                                                </span>
                                            </div>
                                        @endif
                                    </td>
                                    <td class="font-monospace small text-muted">{{ $sal->created_at ? $sal->created_at->format('Y-m-d H:i') : '---' }}</td>
                                    <td class="d-print-none">
                                        <div class="d-inline-flex gap-1">
                                            @if(!empty($sal->is_locked_by_settlement))
                                                <button type="button" class="btn btn-sm btn-outline-secondary disabled px-2 py-1" title="{{ $sal->lock_reason ?? 'مجمد جنائياً لصرف مطالبة' }}">
                                                    <i class="fas fa-lock"></i> مجمد
                                                </button>
                                            @else
                                                <!-- زر تعديل الأجر مباشرة -->
                                                <button type="button" class="btn btn-sm btn-outline-primary fw-bold px-2 py-1" data-bs-toggle="modal" data-bs-target="#editSalaryModal_{{ $sal->id }}" title="تعديل بيانات هذا الأجر">
                                                    <i class="fas fa-edit me-1"></i> تعديل
                                                </button>
                                                <!-- زر حذف الأجر -->
                                                <form action="{{ route('members.salaries.destroy', $sal->id) }}" method="POST" onsubmit="return confirm('هل أنت متأكد من حذف هذا السجل للأجر الوظيفي؟ سيتم إعادة حساب أجر العضو تلقائياً.');" class="d-inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    <input type="hidden" name="redirect_to" value="{{ route('members.statement', $member->id) }}#tab-salaries">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger px-2 py-1" title="حذف السجل">
                                                        <i class="fas fa-trash-alt"></i>
                                                    </button>
                                                </form>
                                            @endif
                                        </div>

                                        @if(empty($sal->is_locked_by_settlement))
                                        <!-- نافذة تعديل الأجر المنبثقة مباشرة في بيان العضو -->
                                        <div class="modal fade" id="editSalaryModal_{{ $sal->id }}" tabindex="-1" aria-hidden="true" dir="rtl">
                                            <div class="modal-dialog">
                                                <div class="modal-content text-start border-0 shadow" dir="rtl">
                                                    <div class="modal-header bg-primary text-white">
                                                        <h5 class="modal-title fw-bold">
                                                            <i class="fas fa-edit me-1"></i> تعديل الأجر الوظيفي المسجل
                                                        </h5>
                                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="إغلاق"></button>
                                                    </div>
                                                    <form action="{{ route('members.salaries.update', $sal->id) }}" method="POST">
                                                        @csrf
                                                        @method('PUT')
                                                        <input type="hidden" name="redirect_to" value="{{ route('members.statement', $member->id) }}#tab-salaries">
                                                        <div class="modal-body text-end p-4">
                                                            <div class="alert alert-info py-2 small mb-3">
                                                                <i class="fas fa-info-circle me-1"></i>
                                                                تعديل الأجر الوظيفي للعضو: <strong>{{ $member->name }}</strong>
                                                            </div>
                                                            @if(method_exists($sal, 'derivedSalaries') && $sal->derivedSalaries->isNotEmpty())
                                                                <div class="alert alert-warning py-2 small mb-3">
                                                                    <i class="fas fa-exclamation-triangle me-1"></i>
                                                                    <strong>تنبيه المعايرة الآلية:</strong> يرتبط بهذا الأجر ({{ $sal->derivedSalaries->count() }}) أجور لاحقة مشتقة منه، أي تعديل على القيمة سيعيد احتساب الأجور التابعة تلقائياً وتحديث مصفوفة العضو.
                                                                </div>
                                                            @endif
                                                            <div class="mb-3">
                                                                <label class="form-label fw-bold">الأجر الوظيفي الأساسي (ج.م) <span class="text-danger">*</span></label>
                                                                <input type="number" step="0.01" min="0" name="basic_salary" class="form-control fw-bold text-primary fs-5" required value="{{ $sal->basic_salary }}">
                                                            </div>
                                                            <div class="row g-2 mb-3">
                                                                <div class="col-6">
                                                                    <label class="form-label fw-bold">تاريخ السريان <span class="text-danger">*</span></label>
                                                                    <input type="date" name="effective_from" class="form-control fw-bold border-primary" required value="{{ $effDate ? \Carbon\Carbon::parse($effDate)->format('Y-m-d') : date('Y-m-d') }}">
                                                                </div>
                                                                <div class="col-6">
                                                                    <label class="form-label fw-bold">إلى تاريخ (انتهاء السريان)</label>
                                                                    <input type="date" name="effective_to" class="form-control" value="{{ $sal->effective_to ? \Carbon\Carbon::parse($sal->effective_to)->format('Y-m-d') : '' }}" placeholder="تلقائي">
                                                                    <small class="text-muted d-block" style="font-size: 0.7rem;">يُحسب تلقائياً إذا تُرك فارغاً</small>
                                                                </div>
                                                            </div>
                                                            <div class="mb-3">
                                                                <label class="form-label fw-bold">المسمى أو سبب التعديل</label>
                                                                <input type="text" name="reason" class="form-control" value="{{ $sal->reason ?? ($sal->notes ?? $sal->title) }}" placeholder="مثال: ترقية مالية / علاوة دورية / تسوية أجر">
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer bg-light">
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                                                            <button type="submit" class="btn btn-primary fw-bold">
                                                                <i class="fas fa-save me-1"></i> حفظ التعديلات وتحديث البيان
                                                            </button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                        @endif
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="6" class="text-muted py-4">
                                        <i class="fas fa-info-circle me-1"></i> لا توجد سجلات أجور وظيفية مسجلة لهذا العضو حتى الآن.
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </div>
