        <!-- 2. اللائحة وسجل الدراسات الاكتوارية (سجل الـ 14 دراسة) -->
        <div class="tab-pane fade {{ $activeTab === 'actuarial-studies' ? 'show active' : '' }}" id="actuarial-studies">
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-white border-bottom py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <h5 class="fw-bold mb-1 text-primary"><i class="fas fa-layer-group me-2"></i> سجل اللائحة التنفيذية والدراسات الاكتوارية وتعديلاتها</h5>
                        <p class="text-muted small mb-0">
                            يطبق النظام آلياً اللائحة السارية بحسب تاريخ إنهاء الخدمة الفعلي للعضو مع إمكانية مراجعة تفاصيل كل دراسة وملفها الشامل وتعديل معاملاتها.
                        </p>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <button type="button" class="btn btn-primary btn-sm px-3 fw-bold rounded-pill shadow-sm" data-bs-toggle="modal" data-bs-target="#newStudyModal">
                            <i class="fas fa-plus me-1"></i> إضافة دراسة / تعديل لائحي جديد
                        </button>
                        <a href="{{ route('actuarial_studies.index') }}" class="btn btn-outline-secondary btn-sm px-3 fw-bold rounded-pill">
                            <i class="fas fa-search me-1"></i> عرض السجل المتقدم
                        </a>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover text-center align-middle mb-0" style="font-size: 0.88rem;">
                            <thead class="table-dark text-white">
                                <tr>
                                    <th style="width: 45px;">م</th>
                                    <th style="width: 140px;">تاريخ بدء السريان</th>
                                    <th>الميزة في تاريخ سريان الدراسة</th>
                                    <th>تاريخ المرتب المحسوب عليه الميزة</th>
                                    <th>الاستقالة في تاريخ سريان الدراسة</th>
                                    <th>ملاحظات واشتراطات</th>
                                    <th style="width: 120px;">إجراءات</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($actuarialStudies as $study)
                                <tr>
                                    <td class="fw-bold fs-6">{{ $study->study_number }}</td>
                                    <td>
                                        <div class="fw-bold text-success">{{ $study->effective_from->format('Y/m/d') }}</div>
                                        <div class="text-muted small">إلى: {{ $study->effective_to ? $study->effective_to->format('Y/m/d') : 'سارية حالياً' }}</div>
                                        @if(!$study->effective_to && $study->is_active)
                                            <span class="badge bg-success mt-1">اللائحة الحالية</span>
                                        @endif
                                    </td>
                                    <td class="text-start">
                                        <div class="fw-bold text-dark">{{ $study->study_name }}</div>
                                        <div class="mt-1 d-flex flex-wrap gap-1">
                                            <span class="badge bg-info text-dark">اشتراك فعلي: {{ $study->actual_service_factor }} شهر/سنة</span>
                                            <span class="badge bg-secondary">مدة اعتبارية: {{ $study->credited_service_factor }} شهر/سنة</span>
                                        </div>
                                    </td>
                                    <td class="text-start">
                                        <div class="fw-bold text-primary">
                                            {{ $study->salary_type == 'basic' ? 'المرتب الأساسي' : 'الأجر الوظيفي' }}
                                            @if($study->reference_salary_date)
                                                في {{ $study->reference_salary_date->format('Y/m/d') }}
                                            @endif
                                        </div>
                                        @if($study->salary_description)
                                            <div class="small text-muted">{{ $study->salary_description }}</div>
                                        @endif
                                        @if($study->annual_escalation_rate > 0)
                                            <div class="mt-1">
                                                <span class="badge bg-warning text-dark">+ زيادة سنوية {{ $study->annual_escalation_rate }}% من {{ optional($study->escalation_start_date)->format('Y/m/d') }}</span>
                                            </div>
                                        @endif
                                    </td>
                                    <td>
                                        @if($study->resignation_refund_type == 'salary_percentage')
                                            <span class="badge bg-danger p-2" style="font-size: 0.85rem;">{{ $study->resignation_refund_percentage }}% من أساسي المرتب</span>
                                        @else
                                            <span class="badge bg-dark p-2" style="font-size: 0.85rem;">{{ $study->resignation_refund_percentage }}% من إجمالي الاشتراكات</span>
                                        @endif
                                    </td>
                                    <td class="text-start small text-muted" style="max-width: 220px;">
                                        {{ $study->notes ?? 'يتم خصم رصيد القرض بعد تطبيق نسبة سن الخروج' }}
                                    </td>
                                    <td>
                                        <div class="d-flex flex-column gap-1">
                                            <a href="{{ route('actuarial_studies.show', $study->id) }}" class="btn btn-sm btn-primary rounded-pill px-2 py-1 fw-bold" style="font-size: 0.78rem;">
                                                <i class="fas fa-folder-open me-1"></i> الملف الشامل
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr><td colspan="7" class="text-center py-4 text-muted">لا توجد دراسات مسجلة</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
