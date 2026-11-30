                <!-- 4. تبويب الحركات الوظيفية والانتداب والنقل -->
                <div class="tab-pane fade" id="tab-career" role="tabpanel" aria-labelledby="tab-career-btn">
                    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                        <div>
                            <h5 class="fw-bold text-dark mb-0">
                                <i class="fas fa-briefcase text-primary me-2"></i> سجل الحركات الوظيفية والإعارات والانتداب
                            </h5>
                            <small class="text-muted">حوكمة مسار العضو: يقتصر الانتداب والإعارة على الجهات الخارجية، والنقل على الإدارات الداخلية</small>
                        </div>
                        <button type="button" class="btn btn-sm btn-primary fw-bold d-print-none shadow-sm" data-bs-toggle="modal" data-bs-target="#addCareerMovementModal">
                            <i class="fas fa-plus-circle me-1"></i> + تسجيل حركة وظيفية / ندب / نقل
                        </button>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered table-hover text-center align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>نوع الحركة</th>
                                    <th>تاريخ البدء</th>
                                    <th>تاريخ الانتهاء</th>
                                    <th>الجهة (من ← إلى)</th>
                                    <th>الإدارة التابعة (من ← إلى)</th>
                                    <th>الأثر المالي واللائحي</th>
                                    <th>البيان والملاحظات</th>
                                    <th class="d-print-none">إجراء</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($careerMovements ?? [] as $mvt)
                                <tr>
                                    <td class="fw-bold text-primary">{{ $mvt->movement_type_name }}</td>
                                    <td class="font-monospace">{{ $mvt->start_date ? $mvt->start_date->format('Y-m-d') : '---' }}</td>
                                    <td class="font-monospace">{{ $mvt->end_date ? $mvt->end_date->format('Y-m-d') : 'سارٍ حتى تاريخه' }}</td>
                                    <td>
                                        <div class="fw-bold">
                                            {{ $mvt->toEntity ? $mvt->toEntity->name : ($mvt->destination_entity ?: '-') }}
                                            @if($mvt->toEntity)
                                                <span class="badge {{ $mvt->toEntity->isExternal() ? 'bg-warning text-dark' : 'bg-light text-dark border' }} ms-1" style="font-size: 0.7rem;">
                                                    {{ $mvt->toEntity->isExternal() ? 'خارجية' : 'داخلية' }}
                                                </span>
                                            @endif
                                        </div>
                                        @if($mvt->fromEntity)
                                            <div class="x-small text-muted">من: {{ $mvt->fromEntity->name }}</div>
                                        @endif
                                    </td>
                                    <td class="small">
                                        {{ $mvt->fromDepartment->name ?? '-' }} ← {{ $mvt->toDepartment->name ?? '-' }}
                                    </td>
                                    <td>
                                        @if($mvt->contribution_percentage)
                                            <div class="fw-bold font-monospace text-primary">{{ number_format($mvt->contribution_percentage, 2) }}%</div>
                                        @endif
                                        @if($mvt->financial_impact_type === 'exempt')
                                            <span class="badge bg-secondary">إعفاء من الاشتراكات</span>
                                        @elseif($mvt->financial_impact_type === 'custom_percentage')
                                            <span class="badge bg-warning text-dark">{{ $mvt->financial_impact_label }}</span>
                                        @elseif(in_array($mvt->movement_type, ['secondment', 'unpaid_leave', 'deputation']))
                                            <span class="badge bg-warning text-dark"><i class="fas fa-arrow-up me-1"></i> الحصة الكاملة (العضو + جهة العمل)</span>
                                        @elseif(in_array($mvt->movement_type, ['secondment_end', 'unpaid_leave_end', 'deputation_end']))
                                            <span class="badge bg-success"><i class="fas fa-arrow-down me-1"></i> عودة للاستقطاع الاعتيادي</span>
                                        @else
                                            <span class="badge bg-light text-muted border">استقطاع اعتيادي (حصة عضو)</span>
                                        @endif
                                    </td>
                                    <td class="small text-start ps-2">{{ $mvt->notes ?? '---' }}</td>
                                    <td class="d-print-none">
                                        <form action="{{ route('members.career_movements.destroy', $mvt->id) }}" method="POST" onsubmit="return confirm('تأكيد حذف هذا السجل الوظيفي؟');" class="d-inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" title="حذف السجل">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="8" class="text-muted py-3">لا توجد حركات وظيفية أو إعارات مسجلة لهذا العضو حتى الآن.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
