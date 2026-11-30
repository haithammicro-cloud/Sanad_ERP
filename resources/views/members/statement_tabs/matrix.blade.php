                <!-- 2. تبويب مصفوفة الـ 32 عاماً -->
                <div class="tab-pane fade" id="tab-matrix" role="tabpanel" aria-labelledby="tab-matrix-btn">
                    <div class="card border shadow-none bg-white">
                        <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center flex-wrap gap-2 py-3">
                            <div>
                                <h5 class="fw-bold mb-0">
                                    <i class="fas fa-calendar-check text-warning me-2"></i> مصفوفة سجل اشتراكات العضو التاريخية (1994 - {{ $currentYear }})
                                </h5>
                                <small class="text-light opacity-75">سجل شهري متصل لـ 32 عاماً يوضح الشهور المسددة والمنقطعة ومعدل الالتزام التأميني</small>
                            </div>
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <span class="badge bg-success px-3 py-2 fs-6">
                                    <i class="fas fa-check-circle me-1"></i> مسدد: {{ $totalPaidMonths ?? 0 }} شهراً ({{ number_format($totalPaidAmountAll ?? 0, 2) }} ج.م)
                                </span>
                                @if(($totalUnpaidAmountAll ?? 0) > 0)
                                <span class="badge bg-warning text-dark px-3 py-2 fs-6">
                                    <i class="fas fa-hourglass-half me-1"></i> مقيد غير مسدد: {{ number_format($totalUnpaidAmountAll, 2) }} ج.م
                                </span>
                                @endif
                                @if(($totalMissingMonths ?? 0) > 0)
                                <span class="badge bg-danger px-3 py-2 fs-6">
                                    <i class="fas fa-exclamation-triangle me-1"></i> منقطع: {{ $totalMissingMonths }} شهراً
                                </span>
                                @endif
                            </div>
                        </div>
                        <div class="card-body p-3">
                            <!-- أزرار التصفية السريعة حسب العقود الزمنية -->
                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3 pb-2 border-bottom d-print-none">
                                <div class="d-flex align-items-center gap-1 flex-wrap" id="decadeFilterButtons">
                                    <span class="small fw-bold text-muted me-2"><i class="fas fa-filter me-1"></i> تصفية العقود:</span>
                                    <button type="button" class="btn btn-sm btn-primary active decade-filter-btn" data-decade="all" onclick="filterHeatmapDecade('all', this)">
                                        كافة السنوات ({{ $startYear }} - {{ $currentYear }})
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary decade-filter-btn" data-decade="2020" onclick="filterHeatmapDecade('2020', this)">
                                        2020 - 2026
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary decade-filter-btn" data-decade="2010" onclick="filterHeatmapDecade('2010', this)">
                                        2010 - 2019
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary decade-filter-btn" data-decade="2000" onclick="filterHeatmapDecade('2000', this)">
                                        2000 - 2009
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary decade-filter-btn" data-decade="1990" onclick="filterHeatmapDecade('1990', this)">
                                        1994 - 1999
                                    </button>
                                </div>
                                <div class="d-flex align-items-center gap-2 small">
                                    <span class="d-inline-flex align-items-center"><span class="badge bg-success me-1">&nbsp;</span> مسدد</span>
                                    <span class="d-inline-flex align-items-center"><span class="badge bg-danger me-1">&nbsp;</span> منقطع</span>
                                    <span class="d-inline-flex align-items-center"><span class="badge bg-secondary opacity-50 me-1">&nbsp;</span> غير مستحق</span>
                                </div>
                            </div>

                            <!-- جدول المصفوفة التقويمية -->
                            <div class="table-responsive">
                                <table class="table table-sm table-bordered text-center align-middle mb-0 heatmap-table" style="font-size: 0.82rem;">
                                    <thead class="table-light">
                                        <tr>
                                            <th style="width: 70px;">السنة</th>
                                            @for($m = 1; $m <= 12; $m++)
                                                <th style="width: 5%;">{{ $m }}</th>
                                            @endfor
                                            <th style="width: 150px;">المسدد / المقيد</th>
                                            <th style="width: 140px;">نسبة الاكتمال</th>
                                            <th class="d-print-none" style="width: 80px;">إجراء</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach(($yearlySummaries ?? []) as $y => $ySummary)
                                        @php
                                            $decadeClass = match(true) {
                                                $y >= 2020 => 'decade-2020',
                                                $y >= 2010 => 'decade-2010',
                                                $y >= 2000 => 'decade-2000',
                                                default    => 'decade-1990',
                                            };
                                            $monthsData = $heatmapMatrix[$y] ?? [];
                                        @endphp
                                        <tr class="heatmap-year-row {{ $decadeClass }}" data-year="{{ $y }}">
                                            <td class="fw-bold font-monospace bg-light">{{ $y }}</td>
                                            @for($m = 1; $m <= 12; $m++)
                                                @php
                                                    $mInfo = $monthsData[$m] ?? ['status' => 'missing', 'label' => 'مفقود', 'badge' => 'bg-danger text-white', 'icon' => 'fas fa-times', 'amount' => 0];
                                                @endphp
                                                <td class="p-1">
                                                    <div class="rounded py-1 px-0 text-center {{ $mInfo['badge'] ?? 'bg-light' }}" 
                                                         style="cursor: pointer; font-size: 0.78rem;"
                                                         data-bs-toggle="tooltip" 
                                                         data-bs-placement="top" 
                                                         title="{{ $mInfo['label'] ?? '' }}"
                                                         onclick="showMonthDetails({{ $y }}, {{ $m }}, '{{ addslashes($mInfo['label'] ?? '') }}', {{ (float)($mInfo['amount'] ?? 0) }}, '{{ !empty($mInfo['is_paid']) ? 'مسدد' : 'غير مسدد' }}')">
                                                        <i class="{{ $mInfo['icon'] ?? 'fas fa-minus' }}"></i>
                                                    </div>
                                                </td>
                                            @endfor
                                            <td class="fw-bold font-monospace">
                                                <div class="text-success">{{ number_format($ySummary['paid_amount'] ?? 0, 2) }} ج.م</div>
                                                @if(($ySummary['unpaid_amount'] ?? 0) > 0)
                                                    <div class="text-danger small fw-semibold" style="font-size: 0.72rem;">
                                                        غير مسدد: {{ number_format($ySummary['unpaid_amount'], 2) }} ج.م
                                                    </div>
                                                @endif
                                            </td>
                                            <td class="p-2">
                                                <div class="d-flex align-items-center justify-content-between small mb-1 font-monospace">
                                                    <span>{{ $ySummary['paid_months'] ?? 0 }}/{{ $ySummary['active_months'] ?? 12 }} ش</span>
                                                    <span class="fw-bold">{{ $ySummary['completion_rate'] ?? 0 }}%</span>
                                                </div>
                                                <div class="progress" style="height: 6px;">
                                                    <div class="progress-bar {{ ($ySummary['completion_rate'] ?? 0) >= 100 ? 'bg-success' : (($ySummary['completion_rate'] ?? 0) > 50 ? 'bg-warning' : 'bg-danger') }}" 
                                                         role="progressbar" 
                                                         style="width: {{ $ySummary['completion_rate'] ?? 0 }}%;"></div>
                                                </div>
                                            </td>
                                            <td class="d-print-none">
                                                <a href="{{ route('members.statement', ['id' => $member->id, 'year' => $y]) }}#tab-subscriptions" class="btn btn-sm btn-outline-primary py-0 px-2 fw-bold" style="font-size: 0.75rem;" title="تصفية السجل التفصيلي على هذه السنة">
                                                    <i class="fas fa-list me-1"></i> تفاصيل
                                                </a>
                                            </td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
