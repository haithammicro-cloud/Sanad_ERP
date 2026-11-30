                <!-- 3. تبويب سجل ومصفوفة الاشتراكات الشهرية الذكية -->
                <div class="tab-pane fade" id="tab-subscriptions" role="tabpanel" aria-labelledby="tab-subscriptions-btn">
                    
                    <!-- بطاقة التحكم والفلترة الذكية بالسنة -->
                    <div class="card border shadow-sm mb-4 bg-light">
                        <div class="card-body p-3">
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                                <div>
                                    <h5 class="fw-bold text-dark mb-1">
                                        <i class="fas fa-th text-primary me-2"></i> منظومة الاشتراكات الشهرية الذكية
                                    </h5>
                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                        <small class="text-muted">مصفوفة السنة: الأعمدة (أنواع وبنود الاشتراكات) والصفوف (أشهر السنة الـ 12)</small>
                                        @if(!empty($selectedYear))
                                        <span class="badge bg-warning text-dark">
                                            <i class="fas fa-filter me-1"></i> تصفية معروضة: سنة {{ $selectedYear }} فقط
                                        </span>
                                        <a href="{{ route('members.statement', $member->id) }}#tab-subscriptions" class="btn btn-sm btn-link text-decoration-none py-0">
                                            (إلغاء التصفية وعرض كافة السنوات)
                                        </a>
                                        @endif
                                    </div>
                                </div>

                                <!-- محدد السنة الذكي وأزرار الإجراءات -->
                                <div class="d-flex align-items-center gap-2 flex-wrap d-print-none">
                                    <!-- زر السنة السابقة -->
                                    <a href="{{ route('members.statement', ['id' => $member->id, 'year' => $smartGridYear - 1]) }}#tab-subscriptions" class="btn btn-sm btn-outline-secondary fw-bold" title="السنة السابقة ({{ $smartGridYear - 1 }})">
                                        <i class="fas fa-chevron-right me-1"></i> {{ $smartGridYear - 1 }}
                                    </a>

                                    <!-- منسدلة اختيار السنة الذكية -->
                                    <div class="input-group input-group-sm" style="width: 220px;">
                                        <span class="input-group-text bg-white fw-bold text-primary"><i class="fas fa-calendar-alt me-1"></i> السنة:</span>
                                        <select class="form-select fw-bold text-dark border-primary" onchange="window.location.href=this.value;">
                                            @foreach($subscriptionYears as $sYear)
                                                @php
                                                    $hasSubsInYear = in_array($sYear, $memberAvailableYears);
                                                @endphp
                                                <option value="{{ route('members.statement', ['id' => $member->id, 'year' => $sYear]) }}#tab-subscriptions" {{ $sYear == $smartGridYear ? 'selected' : '' }}>
                                                    سنة {{ $sYear }} {{ $hasSubsInYear ? '★' : '' }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <!-- زر السنة التالية -->
                                    <a href="{{ route('members.statement', ['id' => $member->id, 'year' => $smartGridYear + 1]) }}#tab-subscriptions" class="btn btn-sm btn-outline-secondary fw-bold" title="السنة التالية ({{ $smartGridYear + 1 }})">
                                        {{ $smartGridYear + 1 }} <i class="fas fa-chevron-left ms-1"></i>
                                    </a>

                                    <!-- مجموعة أزرار وضع التعديل والعرض الآمن -->
                                    <div class="d-inline-flex gap-1 align-items-center">
                                        <!-- زر تفعيل وضع التعديل لكامل السنة -->
                                        <button type="button" class="btn btn-sm btn-primary fw-bold shadow-sm" onclick="enableFullYearEditMode()" id="btnEnableEditFullYear" title="تفعيل وضع التعديل وإتاحة كتابة المبالغ لكافة شهور السنة">
                                            <i class="fas fa-edit me-1"></i> ✏️ تفعيل تعديل السنة
                                        </button>

                                        <!-- أزرار الحفظ والإلغاء (مخفية افتراضياً في وضع العرض الآمن) -->
                                        <button type="button" class="btn btn-sm btn-success fw-bold shadow-sm d-none" onclick="saveFullYearMatrix()" id="btnSaveFullYear" title="تأكيد وحفظ كافة التعديلات لكامل شهور السنة">
                                            <i class="fas fa-save me-1"></i> 💾 حفظ تعديلات السنة
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-danger fw-bold shadow-sm d-none" onclick="cancelFullYearEditMode()" id="btnCancelFullYear" title="إلغاء التعديلات والتراجع عن أي تغييرات">
                                            <i class="fas fa-times me-1"></i> ❌ إلغاء التراجع
                                        </button>

                                        <!-- شارة وضع العرض الآمن المحمي -->
                                        <span class="badge bg-secondary-subtle text-secondary border px-2 py-1 align-self-center d-none d-md-inline-block" id="badgeViewOnlyMode" title="الجدول في وضع القراءة فقط، لا يمكن تعديل الأرقام إلا بعد الضغط على تفعيل التعديل">
                                            <i class="fas fa-lock text-muted me-1"></i> وضع العرض الآمن
                                        </span>
                                    </div>

                                    <!-- زر إضافة اشتراك فردي -->
                                    <button type="button" class="btn btn-sm btn-outline-success fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#addSingleSubModal">
                                        <i class="fas fa-plus-circle me-1"></i> + بند فردي
                                    </button>

                                    @can('subscriptions.post')
                                    <!-- زر إلغاء السداد بالقيد العكسي للعضو (لبند أو شهر كامل) -->
                                    <button type="button" class="btn btn-sm btn-outline-danger fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#memberBatchReversalModal">
                                        <i class="fas fa-undo me-1"></i> إلغاء السداد بالقيد العكسي (لبند أو شهر كامل)
                                    </button>
                                    @endcan

                                    <!-- زر تبديل العرض التفصيلي -->
                                    <button id="btnFlatSubscriptionsCollapse"
                                            class="btn btn-sm {{ request()->has('page') ? 'btn-secondary text-white' : 'btn-outline-secondary' }} fw-bold shadow-sm"
                                            type="button"
                                            data-bs-toggle="collapse"
                                            data-bs-target="#flatSubscriptionsCollapse"
                                            aria-expanded="{{ request()->has('page') ? 'true' : 'false' }}"
                                            aria-controls="flatSubscriptionsCollapse">
                                        <i class="fas fa-list-ul me-1"></i> السجل الزمني المسطح
                                    </button>
                                </div>
                            </div>

                            <!-- بطاقات المؤشرات الإحصائية لسنة العرض -->
                            <div class="row g-2 mt-2 pt-2 border-top">
                                <div class="col-6 col-md-3">
                                    <div class="p-2 bg-white rounded border text-center shadow-xs">
                                        <small class="text-muted d-block fw-semibold" style="font-size: 0.85rem;">إجمالي استقطاعات {{ $smartGridYear }}</small>
                                        <strong class="fs-6 text-primary font-monospace" id="statYearTotalAmount">{{ number_format($smartGridTotals['year_total'], 2) }} ج.م</strong>
                                    </div>
                                </div>
                                <div class="col-6 col-md-3">
                                    <div class="p-2 bg-white rounded border text-center shadow-xs">
                                        <small class="text-muted d-block fw-semibold" style="font-size: 0.85rem;">إجمالي المسدد</small>
                                        <strong class="fs-6 text-success font-monospace">{{ number_format($smartGridTotals['year_paid'], 2) }} ج.م</strong>
                                    </div>
                                </div>
                                <div class="col-6 col-md-3">
                                    <div class="p-2 bg-white rounded border text-center shadow-xs">
                                        <small class="text-muted d-block fw-semibold" style="font-size: 0.85rem;">المتبقي غير المسدد</small>
                                        <strong class="fs-6 {{ $smartGridTotals['year_unpaid'] > 0 ? 'text-danger' : 'text-muted' }} font-monospace">{{ number_format($smartGridTotals['year_unpaid'], 2) }} ج.م</strong>
                                    </div>
                                </div>
                                <div class="col-6 col-md-3">
                                    <div class="p-2 bg-white rounded border text-center shadow-xs">
                                        <small class="text-muted d-block fw-semibold" style="font-size: 0.85rem;">الأشهر المسددة بالكامل</small>
                                        <strong class="fs-6 text-dark font-monospace">{{ $smartGridTotals['paid_months_count'] }} من 12 شهراً</strong>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- إشعار توست سريع لنجاح/خطأ الحفظ المباشر (ثابت بأعلى الشاشة ليكون مرئياً مهما كان موضع التمرير) -->
                    <div id="matrixToastAlert" class="alert alert-success alert-dismissible fade d-none py-2 px-4 fw-bold shadow-lg position-fixed top-0 start-50 translate-middle-x mt-3" style="z-index: 1090; min-width: 360px; max-width: 92vw;" role="alert">
                        <i class="fas fa-check-circle me-1"></i> <span id="matrixToastMsg">تم الحفظ بنجاح</span>
                        <button type="button" class="btn-close py-2" onclick="document.getElementById('matrixToastAlert').classList.add('d-none');"></button>
                    </div>

                    <!-- شريط تنبيهي لوضع التعديل المباشر (يظهر فقط عند التفعيل) -->
                    <div id="matrixEditModeBanner" class="alert alert-warning border-warning d-none py-2 px-3 mb-2 shadow-sm d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div>
                            <i class="fas fa-exclamation-triangle text-dark me-2"></i>
                            <strong class="text-dark">وضع التحرير والتعديل مفعل لسنة {{ $smartGridYear }}:</strong>
                            <span class="text-dark small">يمكنك الآن تعديل الأرقام في الخلايا النشطة أدناه. اضغط "حفظ" لتأكيد التعديلات، أو "إلغاء التراجع" للعودة لوضع العرض دون تعديل.</span>
                        </div>
                        <div class="d-flex gap-1">
                            <button type="button" class="btn btn-sm btn-success fw-bold px-3 shadow-xs" onclick="saveFullYearMatrix()">
                                <i class="fas fa-save me-1"></i> حفظ الآن
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-dark fw-bold shadow-xs" onclick="cancelFullYearEditMode()">
                                إلغاء والتراجع
                            </button>
                        </div>
                    </div>

                    <!-- السجل الزمني المسطح والبحث في الاشتراكات (يظهر هنا فور الضغط ليكون مرئياً مباشرةً) -->
                    <div class="collapse {{ request()->has('page') ? 'show' : '' }} mb-3" id="flatSubscriptionsCollapse">
                        <div class="card border border-primary border-opacity-25 shadow-sm p-3 bg-light">
                            <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                                <h6 class="fw-bold text-dark mb-0">
                                    <i class="fas fa-list-ol text-primary me-1"></i> السجل الزمني التفصيلي لكافة اشتراكات العضو التاريخية ({{ $smartGridYear ?: 'كل السنوات' }})
                                </h6>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="badge bg-secondary">إجمالي السجلات: {{ $memberSubscriptions->total() }}</span>
                                    <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" data-bs-toggle="collapse" data-bs-target="#flatSubscriptionsCollapse">
                                        <i class="fas fa-times me-1"></i> إغلاق
                                    </button>
                                </div>
                            </div>
                            <div class="table-responsive bg-white rounded border">
                                <table class="table table-bordered table-striped text-center align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>الشهر / السنة</th>
                                            <th>تاريخ الاستقطاع</th>
                                            <th>نوع الاشتراك</th>
                                            <th>بند الاشتراك</th>
                                            <th>الأجر الوظيفي</th>
                                            <th>نسبة الخصم</th>
                                            <th>قيمة الاشتراك</th>
                                            <th>حالة السداد</th>
                                            <th class="d-print-none">الإجراءات</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($memberSubscriptions as $sub)
                                            <tr>
                                                <td class="fw-bold font-monospace">{{ $sub->month }} / {{ $sub->year }}</td>
                                                <td class="font-monospace">{{ $sub->deduction_date }}</td>
                                                <td>{{ $sub->type_name ?? '-' }}</td>
                                                <td>{{ $sub->detail_name ?? '-' }}</td>
                                                <td class="font-monospace">{{ number_format($sub->basic_salary, 2) }}</td>
                                                <td class="font-monospace">{{ $sub->deduction_percentage ? $sub->deduction_percentage . '%' : '-' }}</td>
                                                <td class="fw-bold text-primary font-monospace">{{ number_format($sub->subscription_amount, 2) }}</td>
                                                <td>
                                                    @if($sub->is_paid)
                                                        <span class="badge bg-success">مسدد</span>
                                                    @else
                                                        <span class="badge bg-danger">غير مسدد</span>
                                                    @endif
                                                </td>
                                                <td class="d-print-none">
                                                    <div class="d-flex justify-content-center align-items-center gap-1">
                                                        <!-- تعديل الاشتراك -->
                                                        <button type="button" class="btn btn-sm btn-outline-primary py-1 px-2" data-bs-toggle="modal" data-bs-target="#editSubModal{{ $sub->id }}" title="تعديل">
                                                            <i class="fas fa-edit"></i>
                                                        </button>

                                                        <!-- تبديل حالة السداد مع القيد المحاسبي -->
                                                        <form action="{{ route('subscriptions.toggle', $sub->id) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ $sub->is_paid ? 'هل أنت متأكد من إلغاء سداد هذا الاشتراك وعكس القيد المحاسبي؟' : 'هل أنت متأكد من تسجيل سداد هذا الاشتراك وإصدار سند قبض وقيد يومية؟' }}');">
                                                            @csrf
                                                            <input type="hidden" name="redirect_to" value="{{ route('members.statement', ['id' => $member->id, 'year' => $smartGridYear]) }}#tab-subscriptions">
                                                            <button type="submit" class="btn btn-sm {{ $sub->is_paid ? 'btn-outline-warning text-dark' : 'btn-success fw-bold' }} py-1 px-2" title="{{ $sub->is_paid ? 'إلغاء السداد وعكس القيد' : 'تسجيل السداد وإثبات القيد' }}">
                                                                <i class="fas {{ $sub->is_paid ? 'fa-undo' : 'fa-check' }}"></i>
                                                                @if(!$sub->is_paid)
                                                                    <span class="ms-1 small">سداد</span>
                                                                @endif
                                                            </button>
                                                        </form>

                                                        <!-- حذف الاشتراك (إذا لم يكن مسدداً) -->
                                                        @if(!$sub->is_paid)
                                                        <form action="{{ route('subscriptions.destroy', $sub->id) }}" method="POST" class="d-inline" onsubmit="return confirm('هل أنت متأكد من حذف هذا الاشتراك نهائياً؟');">
                                                            @csrf
                                                            @method('DELETE')
                                                            <input type="hidden" name="redirect_to" value="{{ route('members.statement', ['id' => $member->id, 'year' => $smartGridYear]) }}#tab-subscriptions">
                                                            <button type="submit" class="btn btn-sm btn-outline-danger py-1 px-2" title="حذف">
                                                                <i class="fas fa-trash"></i>
                                                            </button>
                                                        </form>
                                                        @endif
                                                    </div>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="9" class="text-muted py-4">لا توجد اشتراكات مسجلة لهذا العضو حتى الآن.</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>

                            <!-- أزرار التنقل بين صفحات كشف العضو -->
                            <div class="d-flex justify-content-center mt-3 d-print-none" dir="ltr">
                                {{ $memberSubscriptions->fragment('tab-subscriptions')->links('pagination::bootstrap-5') }}
                            </div>
                        </div>
                    </div>

                    <!-- نوافذ تعديل الاشتراكات الفردية للسجل المسطح (خارج الجدول لضمان سلامة Bootstrap Modal) -->
                    @foreach($memberSubscriptions as $sub)
                    <div class="modal fade" id="editSubModal{{ $sub->id }}" tabindex="-1" aria-hidden="true" dir="rtl">
                        <div class="modal-dialog">
                            <div class="modal-content text-start" dir="rtl">
                                <div class="modal-header bg-primary text-white">
                                    <h5 class="modal-title fw-bold">✏️ تعديل اشتراك شهر {{ $sub->month }} / {{ $sub->year }}</h5>
                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="إغلاق"></button>
                                </div>
                                <form action="{{ route('subscriptions.update_single', $sub->id) }}" method="POST">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="redirect_to" value="{{ route('members.statement', ['id' => $member->id, 'year' => $smartGridYear]) }}#tab-subscriptions">
                                    <div class="modal-body text-end">
                                        <div class="mb-3">
                                            <label class="form-label fw-bold">تاريخ الاستقطاع <span class="text-danger">*</span></label>
                                            <input type="date" name="deduction_date" class="form-control" required value="{{ $sub->deduction_date }}">
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label fw-bold">نوع الاشتراك <span class="text-danger">*</span></label>
                                            <select name="subscription_type_id" class="form-select edit-type-select" data-sub-id="{{ $sub->id }}" required>
                                                @foreach($subscriptionTypes as $type)
                                                    <option value="{{ $type->id }}" {{ $sub->subscription_type_id == $type->id ? 'selected' : '' }}>{{ $type->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label fw-bold">بند الاشتراك <span class="text-danger">*</span></label>
                                            <select name="subscription_detail_id" id="edit_detail_{{ $sub->id }}" class="form-select" required>
                                                @php
                                                    $currentTypeObj = $subscriptionTypes->firstWhere('id', $sub->subscription_type_id);
                                                @endphp
                                                @if($currentTypeObj && $currentTypeObj->details)
                                                    @foreach($currentTypeObj->details as $det)
                                                        <option value="{{ $det->id }}" {{ $sub->subscription_detail_id == $det->id ? 'selected' : '' }}>{{ $det->name }}</option>
                                                    @endforeach
                                                @endif
                                            </select>
                                        </div>
                                        <div class="row g-2 mb-3">
                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">الأجر الوظيفي الأساسي</label>
                                                <input type="number" step="0.01" min="0" name="basic_salary" class="form-control" value="{{ $sub->basic_salary }}">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">نسبة الخصم (%)</label>
                                                <input type="number" step="0.01" min="0" max="100" name="deduction_percentage" class="form-control" value="{{ $sub->deduction_percentage }}">
                                            </div>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label fw-bold">قيمة الاشتراك (ج.م) <span class="text-danger">*</span></label>
                                            <input type="number" step="0.01" min="0" name="subscription_amount" class="form-control fw-bold text-primary" required value="{{ $sub->subscription_amount }}">
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label fw-bold">ملاحظات</label>
                                            <input type="text" name="notes" class="form-control" value="{{ $sub->notes }}">
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                                        <button type="submit" class="btn btn-success fw-bold">💾 حفظ التعديل</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    @endforeach

                    <!-- نموذج حفظ السنة كاملة دفعة واحدة -->
                    <form id="fullYearMatrixForm" action="{{ route('subscriptions.save_member_year', $member->id) }}" method="POST">
                        @csrf
                        <input type="hidden" name="year" value="{{ $smartGridYear }}">
                        <input type="hidden" name="redirect_to" value="{{ route('members.statement', ['id' => $member->id, 'year' => $smartGridYear]) }}#tab-subscriptions">

                        <!-- جدول المصفوفة الذكية المدمج (الثابتة أولاً ثم المتغيرة، إدخال مباشر ومصغر) -->
                        <div class="table-responsive shadow-sm rounded-3 border bg-white mb-4" style="max-height: 750px;">
                            <table class="table table-bordered table-hover text-center align-middle mb-0 smart-subscriptions-matrix">
                                <thead class="table-light sticky-top" style="z-index: 10;">
                                    <!-- المستوى 1: أنواع الاشتراكات والمؤشرات -->
                                    <tr class="align-middle">
                                        <th rowspan="2" class="bg-light fw-bold text-dark sticky-col col-month">
                                            <i class="fas fa-calendar-alt text-primary me-1"></i> الشهر
                                        </th>
                                        @foreach($subscriptionTypes as $type)
                                            @php
                                                $detailCount = $type->details->count();
                                            @endphp
                                            @if($detailCount > 0)
                                            <th colspan="{{ $detailCount }}" class="fw-bold {{ str_contains($type->name, 'ثابت') ? 'bg-primary-subtle text-primary border-primary' : 'bg-info-subtle text-dark border-info' }} border-start border-end py-1">
                                                {{ $type->name }}
                                            </th>
                                            @endif
                                        @endforeach
                                        <th rowspan="2" class="bg-warning-subtle text-dark fw-bold border-start col-total">
                                            إجمالي الشهر
                                        </th>
                                        <th rowspan="2" class="bg-light fw-bold text-dark col-status">
                                            السداد
                                        </th>
                                        <th rowspan="2" class="bg-light fw-bold text-dark d-print-none col-actions">
                                            تفاصيل / سداد
                                        </th>
                                    </tr>
                                    <!-- المستوى 2: بنود الاشتراكات التفصيلية (عناوين مدمجة) -->
                                    <tr class="align-middle small">
                                        @foreach($subscriptionTypes as $type)
                                            @foreach($type->details as $det)
                                            <th class="fw-semibold text-dark detail-th bg-light" title="{{ $det->name }}">
                                                {{ $det->name }}
                                            </th>
                                            @endforeach
                                        @endforeach
                                    </tr>
                                </thead>
                            <tbody>
                                @foreach($smartGridRows as $m => $row)
                                <tr id="matrixRow_{{ $m }}" data-month="{{ $m }}" class="matrix-row">
                                    <!-- عمود الشهر المثبت -->
                                    <td class="fw-bold text-dark bg-light sticky-col col-month text-center">
                                        <span class="badge bg-secondary-subtle text-dark border font-monospace px-1 py-0" style="font-size: 0.82rem;">{{ sprintf('%02d', $m) }}</span>
                                        <div style="font-size: 0.85rem; line-height: 1.2;">{{ $row['month_name'] }}</div>
                                    </td>

                                    <!-- خلايا بنود الاشتراكات (وضع العرض الآمن افتراضياً، وتفعيل الإدخال بالضغط على زر التعديل) -->
                                    @foreach($subscriptionTypes as $type)
                                        @foreach($type->details as $det)
                                        @php
                                             $itemSub = $row['items'][$det->id] ?? null;
                                             $amtVal = ($itemSub && $itemSub->subscription_amount > 0) ? (float)$itemSub->subscription_amount : '';
                                             $isPaidItem = $itemSub ? (bool)$itemSub->is_paid : false;
                                        @endphp
                                        <td class="p-1 text-center matrix-cell-container {{ $itemSub ? ($isPaidItem ? 'bg-success-subtle bg-opacity-10' : 'bg-warning-subtle bg-opacity-10') : '' }}" id="cell_{{ $m }}_{{ $det->id }}">
                                            <!-- 1. وضع العرض الآمن: نص ثابت محمي ضد النقرات أو التعديل بالخطأ -->
                                            <span class="matrix-cell-view font-monospace fw-bold {{ $amtVal !== '' ? ($isPaidItem ? 'text-success' : 'text-primary') : 'text-muted' }}" 
                                                   id="view_{{ $m }}_{{ $det->id }}" 
                                                   style="font-size: 0.88rem; display: block; line-height: 28px;">
                                                {{ $amtVal !== '' ? number_format($amtVal, 2) : '-' }}
                                            </span>

                                            <!-- 2. وضع التعديل النشط: حقل إدخال يظهر فقط عند الضغط على زر التعديل ومحمي من عجلة الفأرة والرموز السالبة -->
                                            <input type="number" 
                                                    step="0.01" 
                                                    min="0" 
                                                    name="months[{{ $m }}][items][{{ $det->id }}]" 
                                                    id="input_{{ $m }}_{{ $det->id }}" 
                                                    value="{{ $amtVal !== '' ? number_format($amtVal, 2, '.', '') : '' }}" 
                                                    placeholder="-" 
                                                    class="matrix-cell-input font-monospace d-none {{ $itemSub ? ($isPaidItem ? 'is-paid' : 'is-unpaid') : '' }}"
                                                    disabled
                                                    data-month="{{ $m }}"
                                                    data-detail="{{ $det->id }}"
                                                    data-original="{{ $amtVal !== '' ? number_format($amtVal, 2, '.', '') : '' }}"
                                                    onwheel="this.blur()"
                                                    onkeydown="preventInvalidNumberKeys(event)"
                                                    oninput="onMatrixCellChange(this, {{ $m }}, {{ $det->id }})"
                                                    title="{{ $det->name }} - {{ $row['month_name'] }}">
                                        </td>
                                        @endforeach
                                    @endforeach

                                    <!-- إجمالي الشهر المحسوب حياً -->
                                    <td class="fw-bold font-monospace col-total text-center" id="rowTotal_{{ $m }}">
                                        <span class="fs-6 {{ $row['total_amount'] > 0 ? 'text-primary' : 'text-muted' }}" id="rowTotalVal_{{ $m }}">
                                            {{ number_format($row['total_amount'], 2) }}
                                        </span>
                                    </td>

                                    <!-- حالة سداد الشهر -->
                                    <td class="col-status text-center" id="rowStatus_{{ $m }}">
                                        <span class="badge {{ $row['status'] === 'paid' ? 'bg-success' : ($row['status'] === 'partial' ? 'bg-warning text-dark' : ($row['status'] === 'unpaid' ? 'bg-danger' : 'bg-light text-muted border')) }} px-2 py-1" style="font-size: 0.80rem;" id="badgeStatus_{{ $m }}">
                                            {{ $row['status'] === 'paid' ? 'مسدد' : ($row['status'] === 'partial' ? 'جزئي' : ($row['status'] === 'unpaid' ? 'مستحق' : 'فارغ')) }}
                                        </span>
                                    </td>

                                    <!-- تفاصيل وسداد الشهر (بدون أزرار حفظ منفصلة لكل شهر؛ الحفظ موحد للسنة كاملة) -->
                                    <td class="col-actions d-print-none text-center">
                                        <div class="d-flex flex-wrap gap-1 align-items-center justify-content-center" id="actionsRow_{{ $m }}">
                                            <!-- زر تفاصيل وملاحظات وتاريخ استقطاع الشهر -->
                                            <button type="button" class="btn btn-sm btn-light border px-1 py-0 shadow-xs" data-bs-toggle="modal" data-bs-target="#editMonthModal_{{ $m }}" title="تعديل الشهر وتفاصيله: {{ $row['month_name'] }}">
                                                <i class="fas fa-sliders-h text-muted"></i>
                                            </button>

                                            <!-- زر السداد المباشر لبنود الشهر منفرداً أو عكس السداد -->
                                            @php
                                                $unpaidSubsInRow = !empty($row['subs'])
                                                    ? $row['subs']->where('is_paid', false)->filter(fn ($s) => (float) $s->subscription_amount > 0)
                                                    : collect();
                                                $paidSubsInRow = !empty($row['subs'])
                                                    ? $row['subs']->where('is_paid', true)
                                                    : collect();
                                            @endphp
                                            <span id="payActionSlot_{{ $m }}" class="d-inline-flex align-items-center gap-1 flex-wrap justify-content-center">
                                                @if($unpaidSubsInRow->isNotEmpty())
                                                    <button type="button"
                                                            class="btn btn-sm btn-outline-success fw-bold px-2 py-0 shadow-xs"
                                                            style="font-size: 0.80rem;"
                                                            title="سداد شهر {{ $row['month_name'] }} منفرداً ({{ number_format($row['unpaid_amount'], 2) }} ج.م)"
                                                            onclick="payMatrixMonthPending('{{ route('subscriptions.pay_member_month', $member->id) }}', {{ $m }}, {{ $smartGridYear }}, '{{ number_format($row['unpaid_amount'], 2) }}', '{{ $row['month_name'] }}', '{{ route('members.statement', ['id' => $member->id, 'year' => $smartGridYear]) }}#tab-subscriptions')">
                                                        <i class="fas fa-check me-1"></i> سداد ({{ number_format($row['unpaid_amount'], 2) }})
                                                    </button>
                                                @endif
                                                @if($paidSubsInRow->isNotEmpty())
                                                    <button type="button"
                                                            class="btn btn-sm btn-outline-warning text-dark px-2 py-0 shadow-xs fw-bold"
                                                            style="font-size: 0.80rem;"
                                                            title="عكس قيد بنود اشتراكات شهر {{ $row['month_name'] }} (بند محدد أو إجمالي بنود الشهر)"
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#reverseMonthSubsModal_{{ $m }}">
                                                        <i class="fas fa-undo me-1"></i> عكس قيد ({{ $paidSubsInRow->count() }})
                                                    </button>
                                                @endif
                                            </span>
                                        </div>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                            <!-- صف الإجمالي السنوي -->
                            <tfoot class="table-light fw-bold border-top border-dark">
                                <tr class="align-middle fs-6">
                                    <td class="bg-light fw-bold sticky-col text-primary py-2">
                                        إجمالي سنة {{ $smartGridYear }}
                                    </td>
                                    @foreach($subscriptionTypes as $type)
                                        @foreach($type->details as $det)
                                        <td class="font-monospace text-dark px-1 detail-th py-2" id="colTotal_{{ $det->id }}">
                                            {{ number_format($smartGridTotals['column_totals'][$det->id] ?? 0, 2) }}
                                        </td>
                                        @endforeach
                                    @endforeach
                                    <td class="bg-warning-subtle text-dark font-monospace fw-bold col-total py-2" id="yearTotalCell">
                                        {{ number_format($smartGridTotals['year_total'], 2) }} ج.م
                                    </td>
                                    <td class="col-status py-2" id="yearPaidCell">
                                        <span class="badge bg-success font-monospace px-1 py-1" id="yearPaidBadge">{{ number_format($smartGridTotals['year_paid'], 2) }} مسدد</span>
                                    </td>
                                    <td class="col-actions d-print-none text-muted small py-2">
                                        12 شهراً
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    <!-- شريط الحفظ الموحد لكامل السنة أسفل الجدول مباشرة (زر حفظ واحد لكامل الشهور) -->
                    <div id="matrixBottomSaveBar" class="d-none d-print-none card border-success bg-success-subtle bg-opacity-25 shadow-sm mb-3">
                        <div class="card-body py-2 px-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <div class="small fw-bold text-dark">
                                <i class="fas fa-info-circle text-success me-1"></i>
                                أدخل مبالغ الشهور المطلوبة لسنة <span class="font-monospace text-primary">{{ $smartGridYear }}</span> ثم اضغط زر الحفظ الموحد أدناه:
                            </div>
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-success fw-bold px-4 shadow-sm" onclick="saveFullYearMatrix()" id="btnSaveFullYearBottom">
                                    <i class="fas fa-save me-1"></i> 💾 حفظ اشتراكات سنة {{ $smartGridYear }} دفعة واحدة
                                </button>
                                <button type="button" class="btn btn-outline-danger fw-bold" onclick="cancelFullYearEditMode()">
                                    <i class="fas fa-times me-1"></i> إلغاء التراجع
                                </button>
                            </div>
                        </div>
                    </div>
                    </form>

                    @if(($smartGridTotals['year_unpaid'] ?? 0) > 0)
                    <!-- شريط السداد والترحيل المحاسبي الموحد لكامل السنة دفعة واحدة (مستقل عن #fullYearMatrixForm) -->
                    <div id="fullYearPayCard" class="card border-success shadow-sm mb-4 d-print-none">
                        <div class="card-body p-3 bg-light">
                            <form id="fullYearPayForm" action="{{ route('subscriptions.pay_member_year', $member->id) }}" method="POST"
                                  onsubmit="return confirm('تأكيد سداد وترحيل كافة مستحقات سنة {{ $smartGridYear }} دفعة واحدة بإجمالي ({{ number_format($smartGridTotals['year_unpaid'], 2) }} ج.م)؟\nسيقوم النظام بإصدار سندات القبض والقيود المحاسبية المزدوجة وإدراجها فوراً في مصفوفة الـ 32 عاماً وكافة التقارير.');">
                                @csrf
                                <input type="hidden" name="year" value="{{ $smartGridYear }}">
                                <input type="hidden" name="redirect_to" value="{{ route('members.statement', ['id' => $member->id, 'year' => $smartGridYear]) }}#tab-subscriptions">
                                <div class="row g-2 align-items-end">
                                    <div class="col-md-5">
                                        <div class="fw-bold text-success mb-1">
                                            <i class="fas fa-check-double me-1"></i> سداد وترحيل كامل مستحقات سنة {{ $smartGridYear }} دفعة واحدة
                                        </div>
                                        <small class="text-muted d-block">
                                            يوجد بنود مقيدة غير مسددة بإجمالي <strong class="text-danger font-monospace">{{ number_format($smartGridTotals['year_unpaid'], 2) }} ج.م</strong> — اضغط هنا لترحيل سدادها دفعة واحدة وإظهارها كمبالغ مسددة في مصفوفة الـ 32 عاماً والتقارير.
                                        </small>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small fw-bold mb-1">طريقة التحصيل</label>
                                        <select name="payment_method" class="form-select form-select-sm fw-bold" required>
                                            @include('partials.payment_method_options', ['selected' => 'bank_transfer'])
                                        </select>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label small fw-bold mb-1">تاريخ التحصيل</label>
                                        <input type="date" name="payment_date" class="form-control form-control-sm fw-bold" value="{{ date('Y-m-d') }}" required>
                                    </div>
                                    <div class="col-md-2 d-grid">
                                        <button type="submit" class="btn btn-success btn-sm fw-bold shadow-sm py-2">
                                            <i class="fas fa-check-circle me-1"></i> سداد السنة ({{ number_format($smartGridTotals['year_unpaid'], 2) }})
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                    @endif

                    <!-- نموذج مخفي مستقل لتبديل حالة السداد دون تداخل مع نموذج السنة -->
                    <form id="matrixRowToggleForm" method="POST" class="d-none">
                        @csrf
                        <input type="hidden" name="redirect_to" id="matrixRowToggleRedirect" value="">
                    </form>

                    <!-- نموذج مخفي مستقل لسداد كافة البنود المستحقة للشهر وترحيل القيود -->
                    <form id="matrixRowPayMonthForm" method="POST" class="d-none">
                        @csrf
                        <input type="hidden" name="month" id="matrixRowPayMonth" value="">
                        <input type="hidden" name="year" id="matrixRowPayYear" value="">
                        <input type="hidden" name="redirect_to" id="matrixRowPayRedirect" value="">
                    </form>

                    <!-- نوافذ تعديل اشتراكات الشهور المنبثقة (خارج #fullYearMatrixForm لضمان سلامة DOM ونجاح الحفظ السنوي) -->
                    @foreach($smartGridRows as $m => $row)
                    <div class="modal fade" id="editMonthModal_{{ $m }}" tabindex="-1" aria-hidden="true" dir="rtl">
                        <div class="modal-dialog modal-lg">
                            <div class="modal-content text-start border-0 shadow" dir="rtl">
                                <div class="modal-header bg-primary text-white">
                                    <h5 class="modal-title fw-bold">
                                        <i class="fas fa-calendar-check me-1"></i> تعديل اشتراكات شهر ({{ $row['month_name'] }} / {{ $smartGridYear }})
                                    </h5>
                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                </div>
                                <form action="{{ route('subscriptions.save_member_month', $member->id) }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="month" value="{{ $m }}">
                                    <input type="hidden" name="year" value="{{ $smartGridYear }}">
                                    <input type="hidden" name="redirect_to" value="{{ route('members.statement', ['id' => $member->id, 'year' => $smartGridYear]) }}#tab-subscriptions">

                                    <div class="modal-body text-end p-4">
                                        <div class="alert alert-info py-2 small mb-3">
                                            <i class="fas fa-info-circle me-1"></i>
                                            تعديل الاستقطاعات الشهرية للعضو: <strong>{{ $member->name }}</strong> عن شهر <strong>{{ $row['month_name'] }} {{ $smartGridYear }}</strong>. أدخل المبالغ المستحقة لكل بند أو اتركها فارغة إذا لم تكن مطبقة.
                                        </div>

                                        <div class="row g-2 mb-3 bg-light p-2 rounded border">
                                            <div class="col-md-6">
                                                <label class="form-label fw-bold small">تاريخ الاستقطاع المعتمد</label>
                                                <input type="date" name="deduction_date" class="form-control form-control-sm fw-bold" value="{{ $row['deduction_date'] }}">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-bold small">الأجر الوظيفي المطبق للشهر (ج.م)</label>
                                                <input type="number" step="0.01" class="form-control form-control-sm font-monospace" value="{{ $row['salary'] }}" readonly disabled>
                                            </div>
                                        </div>

                                        <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">
                                            <i class="fas fa-layer-group text-primary me-1"></i> بنود واستقطاعات الاشتراك للشهر:
                                        </h6>

                                        <div class="row g-3">
                                            @foreach($subscriptionTypes as $type)
                                            <div class="col-12">
                                                <div class="fw-bold small text-primary mb-2 bg-light px-2 py-1 rounded">
                                                    {{ $type->name }}
                                                </div>
                                                <div class="row g-2">
                                                    @foreach($type->details as $det)
                                                    @php
                                                        $currentSub = $row['items'][$det->id] ?? null;
                                                        $currentAmt = $currentSub ? $currentSub->subscription_amount : null;
                                                        $currentNotes = $currentSub ? $currentSub->notes : '';
                                                    @endphp
                                                    <div class="col-md-6">
                                                        <div class="border rounded p-2 bg-white h-100">
                                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                                <label class="form-label fw-bold mb-0 small text-dark">{{ $det->name }}</label>
                                                                @if($currentSub && $currentSub->is_paid)
                                                                    <span class="badge bg-success" style="font-size: 0.80rem;">مسدد</span>
                                                                @endif
                                                            </div>
                                                            <div class="input-group input-group-sm mb-1">
                                                                <input type="number" step="0.01" min="0" name="items[{{ $det->id }}][amount]" class="form-control fw-bold font-monospace text-primary" placeholder="0.00" value="{{ $currentAmt }}">
                                                                <span class="input-group-text bg-light">ج.م</span>
                                                            </div>
                                                            <input type="text" name="items[{{ $det->id }}][notes]" class="form-control form-control-sm text-muted" placeholder="ملاحظات (اختياري)" value="{{ $currentNotes }}" style="font-size: 0.85rem;">
                                                        </div>
                                                    </div>
                                                    @endforeach
                                                </div>
                                            </div>
                                            @endforeach
                                        </div>
                                    </div>
                                    <div class="modal-footer bg-light">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                                        <button type="submit" class="btn btn-success fw-bold">
                                            <i class="fas fa-save me-1"></i> حفظ وتحديث اشتراكات شهر {{ $row['month_name'] }}
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- نافذة عكس قيد وإلغاء سداد اشتراكات الشهر (الملاحظة 8: إجمالي بنود الشهر أو بنود محددة) -->
                    @php
                        $paidSubsModal = !empty($row['subs'])
                            ? $row['subs']->where('is_paid', true)
                            : collect();
                    @endphp
                    @if($paidSubsModal->isNotEmpty())
                    <div class="modal fade" id="reverseMonthSubsModal_{{ $m }}" tabindex="-1" aria-hidden="true" dir="rtl">
                        <div class="modal-dialog modal-lg">
                            <div class="modal-content text-start border-0 shadow" dir="rtl">
                                <div class="modal-header bg-warning text-dark">
                                    <h5 class="modal-title fw-bold">
                                        <i class="fas fa-undo-alt me-1"></i> عكس قيد وإلغاء سداد اشتراكات شهر ({{ $row['month_name'] }} / {{ $smartGridYear }})
                                    </h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <form action="{{ route('subscriptions.reverse_member_month', $member->id) }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="month" value="{{ $m }}">
                                    <input type="hidden" name="year" value="{{ $smartGridYear }}">
                                    <input type="hidden" name="redirect_to" value="{{ route('members.statement', ['id' => $member->id, 'year' => $smartGridYear]) }}#tab-subscriptions">

                                    <div class="modal-body text-end p-4">
                                        <div class="alert alert-warning py-2 small mb-3">
                                            <i class="fas fa-exclamation-triangle me-1"></i>
                                            <strong>تنبيه محاسبي وقانوني:</strong> سيؤدي عكس القيد إلى إلغاء سداد البنود المحددة وإصدار سند صرف عكسي وقيد يومية عامة عكسي متزن، وتحويل البنود إلى حالة (غير مسدد).
                                        </div>

                                        <div class="d-flex justify-content-between align-items-center mb-3 p-2 bg-light rounded border">
                                            <div>
                                                <span class="text-muted small">العضو:</span>
                                                <strong class="text-dark">{{ $member->name }}</strong>
                                            </div>
                                            <div>
                                                <span class="text-muted small">إجمالي المسدد للشهر:</span>
                                                <strong class="text-success font-monospace fs-6">{{ number_format($row['paid_amount'], 2) }} ج.م</strong>
                                            </div>
                                        </div>

                                        <div class="card border mb-3">
                                            <div class="card-header bg-white py-2 d-flex justify-content-between align-items-center">
                                                <span class="fw-bold small text-dark">
                                                    <i class="fas fa-list-check text-primary me-1"></i> حدد البنود المراد عكس قيدها (أو اترك الكل محدداً لعكس كامل الشهر):
                                                </span>
                                                <div class="form-check m-0">
                                                    <input class="form-check-input" type="checkbox" id="checkAllReverse_{{ $m }}" checked onchange="document.querySelectorAll('.reverse-sub-check-{{ $m }}').forEach(c => c.checked = this.checked);">
                                                    <label class="form-check-label small fw-bold" for="checkAllReverse_{{ $m }}">تحديد كافة البنود</label>
                                                </div>
                                            </div>
                                            <div class="table-responsive">
                                                <table class="table table-sm table-bordered align-middle mb-0 text-center small">
                                                    <thead class="table-light">
                                                        <tr>
                                                            <th style="width: 50px;">اختيار</th>
                                                            <th class="text-start">بند الاشتراك</th>
                                                            <th>النوع</th>
                                                            <th>المبلغ</th>
                                                            <th>سند القبض</th>
                                                            <th>قيد اليومية</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @foreach($paidSubsModal as $pSub)
                                                        <tr>
                                                            <td>
                                                                <input type="checkbox" name="subscription_ids[]" value="{{ $pSub->id }}" class="form-check-input reverse-sub-check-{{ $m }}" checked>
                                                            </td>
                                                            <td class="text-start fw-bold">
                                                                {{ $pSub->detail_name ?? ($pSub->subscriptionDetail?->name ?? 'بند اشتراك') }}
                                                            </td>
                                                            <td><span class="badge bg-light text-dark border">{{ $pSub->type_name ?? ($pSub->subscriptionType?->name ?? '-') }}</span></td>
                                                            <td class="font-monospace text-primary fw-bold">{{ number_format($pSub->subscription_amount, 2) }} ج.م</td>
                                                            <td class="font-monospace small text-muted">{{ $pSub->voucher_id ? '#' . $pSub->voucher_id : '-' }}</td>
                                                            <td class="font-monospace small text-muted">{{ $pSub->journal_entry_id ? '#' . $pSub->journal_entry_id : '-' }}</td>
                                                        </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="modal-footer bg-light d-flex justify-content-between align-items-center">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                                        <button type="submit" class="btn btn-danger fw-bold shadow-sm" onclick="return confirm('تأكيد عكس قيد وإلغاء سداد البنود المحددة وإصدار القيود العكسية؟');">
                                            <i class="fas fa-undo me-1"></i> تأكيد عكس القيد للبنود المختارة
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    @endif
                    @endforeach

                    @can('subscriptions.post')
                    <!-- النافذة المنبثقة لإلغاء السداد بالقيد العكسي المجمع للعضو (بند كامل / شهر كامل / سنة كاملة) -->
                    <div class="modal fade" id="memberBatchReversalModal" tabindex="-1" aria-hidden="true" dir="rtl">
                        <div class="modal-dialog modal-dialog-centered modal-lg">
                            <div class="modal-content border-0 shadow-lg rounded-4 text-start" dir="rtl">
                                <div class="modal-header bg-danger text-white py-3">
                                    <h5 class="modal-title fw-bold">
                                        <i class="fas fa-undo-alt me-2"></i> إلغاء السداد بالقيد العكسي للعضو: {{ $member->name }}
                                    </h5>
                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="إغلاق"></button>
                                </div>
                                <form action="{{ route('subscriptions.reverse_batch') }}" method="POST" id="memberBatchReversalForm" onsubmit="return confirmMemberBatchReversal();">
                                    @csrf
                                    <input type="hidden" name="member_id" value="{{ $member->id }}">
                                    <input type="hidden" name="redirect_to" value="{{ route('members.statement', ['id' => $member->id, 'year' => $smartGridYear]) }}#tab-subscriptions">

                                    <div class="modal-body p-4 bg-light text-end">
                                        <div class="alert alert-warning border-0 shadow-xs mb-3 small">
                                            <div class="d-flex align-items-center gap-2 mb-1">
                                                <i class="fas fa-balance-scale fs-5 text-danger"></i>
                                                <strong class="text-danger">ضوابط المحاسبة المؤسسية (قرار 548 لسنة 1994):</strong>
                                            </div>
                                            <p class="mb-0 text-dark">
                                                سيتم تلقائياً إنشاء <strong>قيد عكسي متزن في اليومية العامة</strong> وسند صرف عكسي لاشتراكات العضو المحددة (دون المساس باشتراكات باقي الأعضاء في القيود المجمعة)، وتحويل البنود المعكوسة إلى حالة <strong>غير مسدد</strong>.
                                            </p>
                                        </div>

                                        <div class="card border-0 shadow-xs mb-3">
                                            <div class="card-body p-3">
                                                <label class="form-label fw-bold text-dark mb-2">اختر نطاق القيد العكسي للعضو: <span class="text-danger">*</span></label>
                                                <div class="row g-2">
                                                    <div class="col-md-4">
                                                        <div class="form-check p-3 border rounded bg-white h-100">
                                                            <input class="form-check-input" type="radio" name="scope" id="memberScopeMonth" value="month" checked onchange="toggleMemberReversalScope()">
                                                            <label class="form-check-label fw-bold text-dark d-block" for="memberScopeMonth">
                                                                <i class="fas fa-calendar-day text-primary me-1"></i> شهر كامل
                                                                <small class="d-block text-muted fw-normal mt-1">كافة بنود شهر محدد للعضو</small>
                                                            </label>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-4">
                                                        <div class="form-check p-3 border rounded bg-white h-100">
                                                            <input class="form-check-input" type="radio" name="scope" id="memberScopeItem" value="item" onchange="toggleMemberReversalScope()">
                                                            <label class="form-check-label fw-bold text-dark d-block" for="memberScopeItem">
                                                                <i class="fas fa-tag text-success me-1"></i> بند اشتراك كامل
                                                                <small class="d-block text-muted fw-normal mt-1">بند محدد (لشهر أو لكامل السنة)</small>
                                                            </label>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-4">
                                                        <div class="form-check p-3 border rounded bg-white h-100">
                                                            <input class="form-check-input" type="radio" name="scope" id="memberScopeYear" value="year" onchange="toggleMemberReversalScope()">
                                                            <label class="form-check-label fw-bold text-dark d-block" for="memberScopeYear">
                                                                <i class="fas fa-calendar-alt text-danger me-1"></i> سنة كاملة
                                                                <small class="d-block text-muted fw-normal mt-1">كافة شهور وبنود السنة المختارة</small>
                                                            </label>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="row g-3 mb-3">
                                            <div class="col-md-6" id="memberReversalMonthCol">
                                                <label class="form-label fw-bold">الشهر: <span class="text-danger">*</span></label>
                                                <select name="month" id="memberReversalMonth" class="form-select fw-bold font-monospace">
                                                    <option value="all" id="memberReversalAllMonthsOpt" style="display: none;">كافة شهور السنة المسددة (1 - 12)</option>
                                                    @foreach($smartGridRows as $mIdx => $mRow)
                                                        <option value="{{ $mIdx }}" {{ $mIdx == 1 ? 'selected' : '' }}>{{ str_pad($mIdx, 2, '0', STR_PAD_LEFT) }} - {{ $mRow['month_name'] }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-md-6" id="memberReversalYearCol">
                                                <label class="form-label fw-bold">السنة المالية: <span class="text-danger">*</span></label>
                                                <select name="year" id="memberReversalYear" class="form-select fw-bold font-monospace" required>
                                                    @foreach($subscriptionYears as $sYear)
                                                        <option value="{{ $sYear }}" {{ $sYear == $smartGridYear ? 'selected' : '' }}>{{ $sYear }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>

                                        <div id="memberReversalItemFields" class="p-3 bg-white rounded border mb-3" style="display: none;">
                                            <h6 class="fw-bold text-success mb-2"><i class="fas fa-tags me-1"></i> تحديد بند الاشتراك المراد إلغاؤه للعضو:</h6>
                                            <div class="row g-2">
                                                <div class="col-md-6">
                                                    <label class="form-label fw-bold small">نوع الاشتراك:</label>
                                                    <select id="memberReversalTypeId" class="form-select form-select-sm" onchange="updateMemberReversalDetailsDropdown()">
                                                        <option value="" selected>-- كافة الأنواع --</option>
                                                        @foreach($subscriptionTypes as $type)
                                                            <option value="{{ $type->id }}">{{ $type->name }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label fw-bold small">بند الاشتراك المطلوب عكسه: <span class="text-danger">*</span></label>
                                                    <select name="subscription_detail_id" id="memberReversalDetailId" class="form-select form-select-sm">
                                                        <option value="" selected>-- اختر بند الاشتراك --</option>
                                                        @foreach($subscriptionTypes as $type)
                                                            @foreach($type->details as $det)
                                                                <option value="{{ $det->id }}" data-type="{{ $type->id }}">{{ $type->name }} - {{ $det->name }}</option>
                                                            @endforeach
                                                        @endforeach
                                                    </select>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="mb-2">
                                            <label class="form-label fw-bold">سبب الإلغاء والعكس (يوثق في سجل التدقيق الجنائي): <span class="text-danger">*</span></label>
                                            <textarea name="reason" id="memberReversalReason" class="form-control" rows="2" required minlength="3" placeholder="اكتب سبب إلغاء السداد وعكس القيد المحاسبي للعضو..."></textarea>
                                        </div>
                                    </div>

                                    <div class="modal-footer bg-white d-flex justify-content-between">
                                        <button type="button" class="btn btn-secondary fw-bold px-3" data-bs-dismiss="modal">تراجع</button>
                                        <button type="submit" class="btn btn-danger fw-bold px-4 shadow-sm">
                                            <i class="fas fa-check-circle me-1"></i> تأكيد القيد العكسي وإلغاء السداد
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <script>
                    function toggleMemberReversalScope() {
                        const isItem = document.getElementById('memberScopeItem')?.checked;
                        const isYear = document.getElementById('memberScopeYear')?.checked;
                        const itemBox = document.getElementById('memberReversalItemFields');
                        const monthCol = document.getElementById('memberReversalMonthCol');
                        const monthSelect = document.getElementById('memberReversalMonth');
                        const allOpt = document.getElementById('memberReversalAllMonthsOpt');
                        const detailSelect = document.getElementById('memberReversalDetailId');

                        if (itemBox) itemBox.style.display = isItem ? 'block' : 'none';
                        if (detailSelect) detailSelect.required = !!isItem;

                        if (monthCol && monthSelect && allOpt) {
                            if (isYear) {
                                monthCol.style.display = 'none';
                                allOpt.style.display = '';
                                monthSelect.value = 'all';
                            } else if (isItem) {
                                monthCol.style.display = 'block';
                                allOpt.style.display = '';
                            } else {
                                monthCol.style.display = 'block';
                                allOpt.style.display = 'none';
                                if (monthSelect.value === 'all') {
                                    monthSelect.value = '1';
                                }
                            }
                        }
                    }

                    function updateMemberReversalDetailsDropdown() {
                        const typeId = document.getElementById('memberReversalTypeId')?.value;
                        const detailSelect = document.getElementById('memberReversalDetailId');
                        if (!detailSelect) return;

                        detailSelect.querySelectorAll('option').forEach(opt => {
                            if (!opt.value) return;
                            const optType = opt.getAttribute('data-type');
                            opt.style.display = (!typeId || optType === typeId) ? '' : 'none';
                        });
                    }

                    function confirmMemberBatchReversal() {
                        const scope = document.querySelector('#memberBatchReversalForm input[name="scope"]:checked')?.value || 'month';
                        const year = document.getElementById('memberReversalYear')?.value;
                        const monthSelect = document.getElementById('memberReversalMonth');
                        const monthText = monthSelect?.options[monthSelect.selectedIndex]?.text || '';
                        let label = 'شهر كامل (' + monthText + ')';

                        if (scope === 'item') {
                            const detSelect = document.getElementById('memberReversalDetailId');
                            const detName = detSelect?.options[detSelect.selectedIndex]?.text || '';
                            if (!detSelect?.value) {
                                alert('يرجى اختيار بند الاشتراك المراد عكس سداده.');
                                return false;
                            }
                            label = 'بند (' + detName + ') - ' + monthText;
                        } else if (scope === 'year') {
                            label = 'كامل اشتراكات سنة ' + year;
                        }

                        return confirm('تحذير مالي هام:\n\nهل أنت متأكد من إلغاء سداد وعكس قيود (' + label + ') لسنة ' + year + ' للعضو: {{ $member->name }}؟\n\nسيتم إثبات القيود العكسية وسند الصرف العكسي في اليومية العامة آلياً.');
                    }
                    </script>
                    @endcan

                </div>
