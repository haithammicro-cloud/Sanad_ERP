                <!-- 5. تبويب الإجازات بدون مرتب وسداد الاشتراكات (المادتان 7 و 8) -->
                <div class="tab-pane fade" id="tab-leaves" role="tabpanel" aria-labelledby="tab-leaves-btn">
                    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                        <div>
                            <h5 class="fw-bold text-dark mb-0">
                                <i class="fas fa-calendar-minus text-danger me-2"></i> سجل الإجازات بدون مرتب وسداد الاشتراكات (المادتان 7 و 8)
                            </h5>
                            <small class="text-muted">يلتزم العضو بسداد الحصة الكاملة (العضو + الهيئة) للحفاظ على تسلسل مدته التأمينية</small>
                        </div>
                        <button type="button" class="btn btn-sm btn-danger fw-bold d-print-none shadow-sm" data-bs-toggle="modal" data-bs-target="#addMemberUnpaidLeaveModal">
                            <i class="fas fa-plus-circle me-1"></i> + تسجيل طلب إجازة بدون مرتب
                        </button>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered table-hover text-center align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>رقم الطلب</th>
                                    <th>تاريخ البدء</th>
                                    <th>تاريخ الانتهاء</th>
                                    <th>المدة</th>
                                    <th>الأجر الأساسي</th>
                                    <th>نسبة الاستقطاع</th>
                                    <th>الشهري المستحق</th>
                                    <th>الإجمالي المطلوب</th>
                                    <th>المسدد</th>
                                    <th>المتبقي</th>
                                    <th>حالة السداد</th>
                                    <th class="d-print-none">إجراء</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($unpaidLeaves ?? [] as $leave)
                                <tr>
                                    <td class="fw-bold font-monospace text-primary">{{ $leave->request_number }}</td>
                                    <td class="font-monospace">{{ $leave->start_date ? \Carbon\Carbon::parse($leave->start_date)->format('Y-m-d') : '---' }}</td>
                                    <td class="font-monospace">{{ $leave->end_date ? \Carbon\Carbon::parse($leave->end_date)->format('Y-m-d') : '---' }}</td>
                                    <td class="fw-bold">{{ $leave->total_months }} شهر</td>
                                    <td class="font-monospace">{{ number_format($leave->basic_salary, 2) }} ج.م</td>
                                    <td class="font-monospace fw-bold">{{ number_format($leave->contribution_percentage, 2) }}%</td>
                                    <td class="font-monospace">{{ number_format($leave->monthly_subscription_amount, 2) }} ج.م</td>
                                    <td class="font-monospace fw-bold bg-light">{{ number_format($leave->total_required_amount, 2) }} ج.م</td>
                                    <td class="font-monospace fw-bold text-success">{{ number_format($leave->paid_amount, 2) }} ج.م</td>
                                    <td class="font-monospace fw-bold text-danger">{{ number_format($leave->remaining_amount, 2) }} ج.م</td>
                                    <td>
                                        @if($leave->payment_status === 'paid')
                                            <span class="badge bg-success">مسدد بالكامل</span>
                                        @elseif($leave->payment_status === 'partially_paid')
                                            <span class="badge bg-warning text-dark">مسدد جزئياً ({{ $leave->payment_percentage }}%)</span>
                                        @else
                                            <span class="badge bg-danger">غير مسدد</span>
                                        @endif
                                    </td>
                                    <td class="d-print-none text-nowrap">
                                        @if($leave->remaining_amount > 0)
                                            <button type="button" class="btn btn-sm btn-success py-0 px-2 me-1 fw-bold" 
                                                    onclick="openStatementPaymentModal({{ $leave->id }}, '{{ $leave->request_number }}', {{ $leave->remaining_amount }})" 
                                                    title="تسجيل دفعة سداد">
                                                سداد
                                            </button>
                                        @endif
                                        <a href="{{ route('unpaid_leaves.print', $leave->id) }}" target="_blank" class="btn btn-sm btn-dark py-0 px-2" title="طباعة إذن السداد">
                                            <i class="fas fa-print"></i>
                                        </a>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="12" class="text-muted py-3">لا توجد إجازات بدون مرتب مسجلة لهذا العضو حتى الآن.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
