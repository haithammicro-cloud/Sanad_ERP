@php
    $calcDetails = $calculationDetails ?? ($res['calculation_details'] ?? null);

    // بناء تفصيلي تراجعي (Fallback) للمطالبات القديمة المسجلة قبل التحديث
    if (!$calcDetails && !empty($res)) {
        $caseType = $res['case_type'] ?? ($data['case_type'] ?? null);
        $baseBenefit = (float) ($res['base_benefit'] ?? 0);
        $basicSalary = (float) ($data['basic_salary'] ?? 0);
        $exitAge = (int) ($data['exit_age'] ?? 0);
        $actualYears = (float) ($data['actual_years'] ?? 0);
        $totalContributions = (float) ($data['total_contributions'] ?? 0);

        if ($caseType === 'partial_disability') {
            $minLimit = $basicSalary * 10;
            $totalDisability = max($baseBenefit, $minLimit);
            $halfDeath = round($totalDisability * 0.5, 2);
            $refundLimit = round($totalContributions * 0.8, 2);
            $isOver5 = $actualYears >= 5;
            $agePct = 0;
            try {
                $agePct = app(\App\Services\BenefitCalculationService::class)->getAgeExitPercentage($exitAge);
            } catch (\Throwable $e) {}
            $benefitByAge = round($baseBenefit * $agePct, 2);
            $exitBenefit = $isOver5 ? max($benefitByAge, $refundLimit) : $refundLimit;
            $finalBen = max($halfDeath, $exitBenefit);
            $winner = ($halfDeath >= $exitBenefit) ? 'method_1' : 'method_2';

            $calcDetails = [
                'type' => 'partial_disability',
                'title' => 'مقارنة الحسبتين اللائحيتين لحالة العجز الجزئي المستديم (المادتان 8 بند 3 و 9)',
                'method_1' => [
                    'title' => 'الحسبة الأولى: 50% من ميزة العجز الكلي المستديم',
                    'law_ref' => 'المادة (8) بند (3) من القرار 548 لسنة 1994',
                    'amount' => $halfDeath,
                    'steps' => [
                        'ميزة العجز الكلي = الأكبر بين الميزة الأساسية (' . number_format($baseBenefit, 2) . ' ج.م) والحد الأدنى القانوني (10 أشهر × ' . number_format($basicSalary, 2) . ' = ' . number_format($minLimit, 2) . ' ج.م) = ' . number_format($totalDisability, 2) . ' ج.م.',
                        'حصة العجز الجزئي (50%) = 50% × ' . number_format($totalDisability, 2) . ' ج.م = ' . number_format($halfDeath, 2) . ' ج.م.',
                    ],
                ],
                'method_2' => [
                    'title' => 'الحسبة الثانية: ميزة إنهاء الخدمة وفق المادة (9) وجدول سن الخروج',
                    'law_ref' => 'المادة (9) - إنهاء الخدمة لغير التقاعد - قرار 548 لسنة 1994',
                    'amount' => $exitBenefit,
                    'steps' => $isOver5 ? [
                        'مدة الاشتراك الفعلي (' . number_format($actualYears, 2) . ' سنة) بلغت 5 سنوات فأكثر ← تخضع للبند (2) من المادة (9).',
                        'تطبيق نسبة سن الخروج عند عمر ' . $exitAge . ' سنة (' . number_format($agePct * 100, 1) . '%): ' . number_format($baseBenefit, 2) . ' ج.م × ' . number_format($agePct * 100, 1) . '% = ' . number_format($benefitByAge, 2) . ' ج.م.',
                        'فحص حد الضمان الأدنى (رد 80% من الاشتراكات المسددة = ' . number_format($refundLimit, 2) . ' ج.م) ← المستحق بعد فحص الضمان = ' . number_format($exitBenefit, 2) . ' ج.م.',
                    ] : [
                        'مدة الاشتراك الفعلي (' . number_format($actualYears, 2) . ' سنة) أقل من 5 سنوات ← تخضع للبند (1) من المادة (9) (رد اشتراكات فقط دون تطبيق جدول السن).',
                        'المستحق = رد 80% من إجمالي الاشتراكات المسددة (' . number_format($totalContributions, 2) . ' ج.م) = ' . number_format($exitBenefit, 2) . ' ج.م.',
                    ],
                ],
                'winner' => $winner,
                'winner_amount' => $finalBen,
                'winner_title' => ($winner === 'method_1') ? 'الحسبة الأولى (50% من ميزة العجز الكلي)' : 'الحسبة الثانية (ميزة المادة 9 وجدول سن الخروج)',
                'winner_reason' => ($winner === 'method_1')
                    ? 'تم اعتماد الحسبة الأولى (50% من العجز الكلي بمبلغ ' . number_format($halfDeath, 2) . ' ج.م) لأنها الأفضل مالياً للعضو مقارنة بميزة المادة 9 (' . number_format($exitBenefit, 2) . ' ج.م) تطبيقاً لصريح نص المادة 8 بند 3.'
                    : 'تم اعتماد الحسبة الثانية (المعاملة طبقاً للمادة 9 وجدول سن الخروج بمبلغ ' . number_format($exitBenefit, 2) . ' ج.م) لأنها الأفضل مالياً للعضو مقارنة بـ 50% من ميزة العجز الكلي (' . number_format($halfDeath, 2) . ' ج.م) تطبيقاً للمادة 8 بند 3.',
            ];
        } elseif ($caseType === 'exit_above_5') {
            $agePct = 0;
            try {
                $agePct = app(\App\Services\BenefitCalculationService::class)->getAgeExitPercentage($exitAge);
            } catch (\Throwable $e) {}
            $benefitByAge = round($baseBenefit * $agePct, 2);
            $refundLimit = round($totalContributions * 0.8, 2);
            $winner = ($benefitByAge >= $refundLimit) ? 'method_1' : 'method_2';
            $finalBen = max($benefitByAge, $refundLimit);

            $calcDetails = [
                'type' => 'exit_above_5',
                'title' => 'تفصيل احتساب ميزة إنهاء الخدمة بالسن وحد رد الاشتراكات (المادة 9 بند 2)',
                'method_1' => [
                    'title' => 'الحسبة الأولى: المكافأة بنسبة سن الخروج من الجدول',
                    'law_ref' => 'المادة (9) بند (2) وجدول نسب سن الخروج',
                    'amount' => $benefitByAge,
                    'steps' => [
                        'الميزة الأساسية المحسوبة بمعدلات الخدمة والأجر (المادة 8 بند 1) = ' . number_format($baseBenefit, 2) . ' ج.م.',
                        'نسبة سن الخروج لعمر ' . $exitAge . ' سنة من جدول نسب سن الخروج = ' . number_format($agePct * 100, 1) . '%.',
                        'المستحق بالحسبة بالسن = ' . number_format($baseBenefit, 2) . ' ج.م × ' . number_format($agePct * 100, 1) . '% = ' . number_format($benefitByAge, 2) . ' ج.م.',
                    ],
                ],
                'method_2' => [
                    'title' => 'الحسبة الثانية: حد الضمان الأدنى لرد الاشتراكات (80%)',
                    'law_ref' => 'المادة (9) بند (1) (كحد حماية لعدم غبن العضو)',
                    'amount' => $refundLimit,
                    'steps' => [
                        'إجمالي اشتراكات العضو المسددة بالصندوق = ' . number_format($totalContributions, 2) . ' ج.م.',
                        'حد الرد الأدنى لعدم الغبن = 80% × ' . number_format($totalContributions, 2) . ' ج.م = ' . number_format($refundLimit, 2) . ' ج.م.',
                    ],
                ],
                'winner' => $winner,
                'winner_amount' => $finalBen,
                'winner_title' => ($winner === 'method_1') ? 'الحسبة الأولى (المكافأة بنسبة سن الخروج)' : 'الحسبة الثانية (حد الضمان لرد الاشتراكات)',
                'winner_reason' => ($winner === 'method_1')
                    ? 'تم اعتماد المكافأة بنسبة سن الخروج (' . number_format($benefitByAge, 2) . ' ج.م) لأنها أكبر من حد رد الاشتراكات (' . number_format($refundLimit, 2) . ' ج.م) تطبيقاً للمادة 9 بند 2.'
                    : 'تم تفعيل حد الضمان الأدنى لرد الاشتراكات (' . number_format($refundLimit, 2) . ' ج.م) لصالح العضو لكونه أكبر من الحسبة بالسن (' . number_format($benefitByAge, 2) . ' ج.م) حمايةً لحقوقه.',
            ];
        }
    }
@endphp

@if(!empty($calcDetails) && !empty($calcDetails['method_1']))
    @php
        $m1 = $calcDetails['method_1'];
        $m2 = $calcDetails['method_2'] ?? null;
        $winner = $calcDetails['winner'] ?? 'method_1';
    @endphp

    <div class="card border-primary border-opacity-50 shadow-xs mb-3 print-break-inside-avoid">
        <div class="card-header bg-dark text-white fw-bold py-2 px-3 d-flex justify-content-between align-items-center flex-wrap gap-1">
            <span>
                <i class="fas fa-balance-scale-right text-warning me-2"></i>
                {{ $calcDetails['title'] ?? 'تفصيل واشتقاق الحساب والمقارنة اللائحية' }}
            </span>
            <span class="badge bg-warning text-dark font-monospace">
                قرار 548 لسنة 1994 (المادتان 8 و 9)
            </span>
        </div>

        <div class="card-body p-3 bg-light">
            @if(!empty($m2))
                <!-- مقارنة ثنائية بين حسبتين (كما في العجز الجزئي أو الخروج بالسن) -->
                <div class="row g-3">
                    <!-- الحسبة الأولى -->
                    <div class="col-md-6">
                        <div class="card print-calc-card h-100 {{ $winner === 'method_1' ? 'border-success border-2 shadow-sm bg-white' : 'border-secondary-subtle bg-white opacity-75' }}">
                            <div class="card-header py-2 {{ $winner === 'method_1' ? 'bg-success text-white fw-bold' : 'bg-light text-dark' }} d-flex justify-content-between align-items-center flex-wrap gap-1">
                                <span class="small"><i class="fas fa-calculator me-1"></i> {{ $m1['title'] }}</span>
                                @if($winner === 'method_1')
                                    <span class="badge bg-white text-success fw-bold">✓ المعتمد (الأفضل للعضو)</span>
                                @endif
                            </div>
                            <div class="card-body p-3 small">
                                <div class="text-muted mb-2 border-bottom pb-1">
                                    <strong>السند اللائحي:</strong> {{ $m1['law_ref'] }}
                                </div>
                                <ul class="list-unstyled mb-3">
                                    @foreach($m1['steps'] as $step)
                                        <li class="mb-1 text-dark">
                                            <i class="fas fa-arrow-left text-primary me-1"></i> {{ $step }}
                                        </li>
                                    @endforeach
                                </ul>
                                <div class="p-2 rounded bg-light border text-center">
                                    <span class="text-muted d-block small">قيمة ناتج الحسبة الأولى:</span>
                                    <span class="fs-5 fw-bold font-monospace {{ $winner === 'method_1' ? 'text-success' : 'text-dark' }}">
                                        {{ number_format($m1['amount'], 2) }} ج.م
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- الحسبة الثانية -->
                    <div class="col-md-6">
                        <div class="card print-calc-card h-100 {{ $winner === 'method_2' ? 'border-success border-2 shadow-sm bg-white' : 'border-secondary-subtle bg-white opacity-75' }}">
                            <div class="card-header py-2 {{ $winner === 'method_2' ? 'bg-success text-white fw-bold' : 'bg-light text-dark' }} d-flex justify-content-between align-items-center flex-wrap gap-1">
                                <span class="small"><i class="fas fa-table me-1"></i> {{ $m2['title'] }}</span>
                                @if($winner === 'method_2')
                                    <span class="badge bg-white text-success fw-bold">✓ المعتمد (الأفضل للعضو)</span>
                                @endif
                            </div>
                            <div class="card-body p-3 small">
                                <div class="text-muted mb-2 border-bottom pb-1">
                                    <strong>السند اللائحي:</strong> {{ $m2['law_ref'] }}
                                </div>
                                <ul class="list-unstyled mb-3">
                                    @foreach($m2['steps'] as $step)
                                        <li class="mb-1 text-dark">
                                            <i class="fas fa-arrow-left text-primary me-1"></i> {{ $step }}
                                        </li>
                                    @endforeach
                                </ul>
                                <div class="p-2 rounded bg-light border text-center">
                                    <span class="text-muted d-block small">قيمة ناتج الحسبة الثانية:</span>
                                    <span class="fs-5 fw-bold font-monospace {{ $winner === 'method_2' ? 'text-success' : 'text-dark' }}">
                                        {{ number_format($m2['amount'], 2) }} ج.م
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- شريط القرار اللائحي النهائي -->
                <div class="alert alert-success mt-3 mb-0 py-2 px-3 border-success shadow-xs d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <div>
                        <i class="fas fa-check-circle text-success fs-5 me-2"></i>
                        <strong>القرار اللائحي المعتمد للصرف:</strong>
                        <span>{{ $calcDetails['winner_reason'] }}</span>
                    </div>
                    <div class="ms-2">
                        <span class="badge bg-success fs-6 font-monospace">{{ number_format($calcDetails['winner_amount'], 2) }} ج.م</span>
                    </div>
                </div>
            @else
                <!-- تفصيل حسبة أحادية (مثل التقاعد أو رد الاشتراكات بمدة أقل من 5 سنوات) -->
                <div class="p-3 bg-white rounded border border-success border-opacity-50">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-1 mb-2 pb-1 border-bottom">
                        <span class="fw-bold text-dark"><i class="fas fa-check text-success me-1"></i> {{ $m1['title'] }}</span>
                        <span class="text-muted small"><strong>السند:</strong> {{ $m1['law_ref'] }}</span>
                    </div>
                    <ul class="list-unstyled mb-2 small">
                        @foreach($m1['steps'] as $step)
                            <li class="mb-1 text-dark"><i class="fas fa-arrow-left text-success me-1"></i> {{ $step }}</li>
                        @endforeach
                    </ul>
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 pt-2 border-top">
                        <span class="small fw-bold text-success">{{ $calcDetails['winner_reason'] }}</span>
                        <span class="fs-5 fw-bold font-monospace text-success">{{ number_format($m1['amount'], 2) }} ج.م</span>
                    </div>
                </div>
            @endif
        </div>
    </div>

    <style>
        @media print {
            .print-calc-card .card-body {
                padding: 4px 6px !important;
            }
            .print-calc-card .card-header {
                padding: 2px 6px !important;
                font-size: 10px !important;
            }
            .print-calc-card ul {
                margin-bottom: 2px !important;
            }
            .print-calc-card li {
                margin-bottom: 1px !important;
                font-size: 9.5px !important;
                line-height: 1.25 !important;
            }
            .print-calc-card .p-2 {
                padding: 2px 4px !important;
            }
        }
    </style>
@endif
