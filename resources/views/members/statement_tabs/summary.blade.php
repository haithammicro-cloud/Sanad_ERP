                <!-- 1. تبويب الملخص والبيانات العامة -->
                <div class="tab-pane fade show active" id="tab-summary" role="tabpanel" aria-labelledby="tab-summary-btn">
                    <div class="row g-4">
                        <div class="col-md-6">
                            <div class="card border shadow-none h-100">
                                <div class="card-header bg-light fw-bold text-dark">
                                    <i class="fas fa-id-badge text-primary me-2"></i> المؤشرات الشخصية والاكتوارية
                                </div>
                                <div class="card-body p-3">
                                    <table class="table table-sm table-bordered mb-0">
                                        <tbody>
                                            <tr>
                                                <th class="bg-light" style="width: 40%;">تاريخ الميلاد</th>
                                                <td class="font-monospace">{{ $member->birth_date ? \Carbon\Carbon::parse($member->birth_date)->format('Y-m-d') : '---' }}</td>
                                            </tr>
                                            <tr>
                                                <th class="bg-light">تاريخ الإحالة للمعاش</th>
                                                <td class="font-monospace">{{ $member->retirement_date ? \Carbon\Carbon::parse($member->retirement_date)->format('Y-m-d') : '---' }}</td>
                                            </tr>
                                            <tr>
                                                <th class="bg-light">السن الحالي</th>
                                                <td>{{ $member->age }} سنة</td>
                                            </tr>
                                            <tr>
                                                <th class="bg-light">المدة المتبقية للتقاعد</th>
                                                <td>
                                                    @if($member->remaining_years_to_retirement !== null)
                                                        {{ $member->remaining_years_to_retirement > 0 ? $member->remaining_years_to_retirement . ' سنة' : 'بلغ سن التقاعد القانوني' }}
                                                    @else
                                                        <span class="text-muted">---</span>
                                                    @endif
                                                </td>
                                            </tr>
                                            <tr>
                                                <th class="bg-light">صفة العضوية</th>
                                                <td>
                                                    @if($member->is_founder)
                                                        <span class="badge bg-success">عضو مؤسس (1994)</span>
                                                    @else
                                                        <span class="badge bg-secondary">عضو منضم لاحقاً</span>
                                                    @endif
                                                </td>
                                            </tr>
                                            <tr>
                                                <th class="bg-light">نسبة الاستقطاع المعتمدة</th>
                                                <td class="fw-bold text-primary font-monospace">{{ $member->deduction_percentage }}%</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="card border shadow-none h-100">
                                <div class="card-header bg-light fw-bold text-dark">
                                    <i class="fas fa-chart-pie text-success me-2"></i> الموقف المالي والتأميني الشامل
                                </div>
                                <div class="card-body p-3">
                                    <table class="table table-sm table-bordered mb-0">
                                        <tbody>
                                            <tr>
                                                <th class="bg-light" style="width: 45%;">شهور الاشتراكات المسددة</th>
                                                <td class="fw-bold text-success font-monospace">{{ $totalPaidMonths ?? 0 }} شهراً ({{ $completionRate ?? 0 }}%)</td>
                                            </tr>
                                            <tr>
                                                <th class="bg-light">الشهور المنقطعة / المفقودة</th>
                                                <td class="fw-bold {{ ($totalMissingMonths ?? 0) > 0 ? 'text-danger' : 'text-muted' }} font-monospace">{{ $totalMissingMonths ?? 0 }} شهراً</td>
                                            </tr>
                                            <tr>
                                                <th class="bg-light">عدد القروض المسجلة</th>
                                                <td>{{ count($memberLoans ?? []) }} قرض</td>
                                            </tr>
                                            <tr>
                                                <th class="bg-light">طلبات الإجازات بدون مرتب</th>
                                                <td>{{ count($unpaidLeaves ?? []) }} طلب</td>
                                            </tr>
                                            <tr>
                                                <th class="bg-light">الحركات الوظيفية والندب</th>
                                                <td>{{ count($careerMovements ?? []) }} حركة</td>
                                            </tr>
                                            <tr>
                                                <th class="bg-light">آخر تعديل أجر وظيفي</th>
                                                <td class="font-monospace">{{ $salaries->first()?->effective_from ? \Carbon\Carbon::parse($salaries->first()->effective_from)->format('Y-m-d') : '---' }}</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <!-- الملاحظات الإدارية -->
                        @if($member->notes)
                        <div class="col-12">
                            <div class="alert alert-warning mb-0">
                                <i class="fas fa-sticky-note me-2"></i> <strong>ملاحظات إدارية:</strong> {{ $member->notes }}
                            </div>
                        </div>
                        @endif

                        <!-- بطاقات الاختصارات السريعة للإجراءات -->
                        <div class="col-12 d-print-none">
                            <div class="card bg-light border-0 p-3">
                                <h6 class="fw-bold text-secondary mb-3"><i class="fas fa-bolt me-1"></i> إجراءات سريعة للعضو:</h6>
                                <div class="d-flex gap-2 flex-wrap">
                                    @can('members.manage')
                                    <button type="button" class="btn btn-sm btn-primary fw-bold" data-bs-toggle="modal" data-bs-target="#editMemberProfileModal">
                                        <i class="fas fa-user-edit me-1"></i> تعديل بيانات العضو الأساسية
                                    </button>
                                    @endcan
                                    <button type="button" class="btn btn-sm btn-outline-primary fw-bold" data-bs-toggle="modal" data-bs-target="#addCareerMovementModal">
                                        <i class="fas fa-exchange-alt me-1"></i> تسجيل حركة وظيفية / ندب
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-danger fw-bold" data-bs-toggle="modal" data-bs-target="#addMemberUnpaidLeaveModal">
                                        <i class="fas fa-calendar-minus me-1"></i> طلب إجازة بدون مرتب
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-success fw-bold" data-bs-toggle="modal" data-bs-target="#addSingleSubModal">
                                        <i class="fas fa-plus-circle me-1"></i> إضافة اشتراك شهري فردي
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-warning fw-bold text-dark" data-bs-toggle="modal" data-bs-target="#addSalaryModal">
                                        <i class="fas fa-money-bill-wave me-1"></i> تسجيل أجر وظيفي جديد
                                    </button>
                                    <a href="{{ route('loans.create_for_member', $member->id) }}" class="btn btn-sm btn-outline-secondary fw-bold">
                                        <i class="fas fa-hand-holding-usd me-1"></i> تقديم طلب قرض جديد
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
