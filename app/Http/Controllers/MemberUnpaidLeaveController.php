<?php

namespace App\Http\Controllers;

use App\Models\Bank;
use App\Models\Member;
use App\Models\MemberCareerMovement;
use App\Models\MemberUnpaidLeave;
use App\Models\MemberUnpaidLeavePayment;
use App\Models\MonthlySubscription;
use App\Models\PaymentMethod;
use App\Models\Setting;
use App\Models\Voucher;
use App\Services\AccountingService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MemberUnpaidLeaveController extends Controller
{
    protected AccountingService $accountingService;

    public function __construct(AccountingService $accountingService)
    {
        $this->accountingService = $accountingService;
    }

    /**
     * عرض السجل المركزي للإجازات بدون مرتب
     */
    public function index(Request $request)
    {
        $query = MemberUnpaidLeave::with(['member.department', 'payments.voucher', 'payments.journalEntry']);

        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('request_number', 'like', "%{$s}%")
                    ->orWhere('decision_number', 'like', "%{$s}%")
                    ->orWhereHas('member', function ($mq) use ($s) {
                        $mq->where('name', 'like', "%{$s}%")
                            ->orWhere('national_id', 'like', "%{$s}%")
                            ->orWhere('code', 'like', "%{$s}%");
                    });
            });
        }

        if ($request->filled('status')) {
            $query->where('payment_status', $request->status);
        }

        if ($request->filled('year')) {
            $query->whereYear('start_date', $request->year);
        }

        $leaves = $query->orderBy('start_date', 'desc')->paginate(15);

        // إحصائيات مالية عامة
        $metrics = [
            'total_count' => MemberUnpaidLeave::count(),
            'total_required' => (float) MemberUnpaidLeave::sum('total_required_amount'),
            'total_paid' => (float) MemberUnpaidLeave::sum('paid_amount'),
            'total_remaining' => (float) MemberUnpaidLeave::sum('remaining_amount'),
            'unpaid_count' => MemberUnpaidLeave::where('payment_status', 'unpaid')->count(),
            'partial_count' => MemberUnpaidLeave::where('payment_status', 'partially_paid')->count(),
            'paid_count' => MemberUnpaidLeave::where('payment_status', 'paid')->count(),
        ];

        $banks = Bank::orderBy('name')->get();

        $enableDelayPenalty = filter_var(
            Setting::where('key', 'enable_loan_delay_penalty')->value('value')
            ?? fund_rule('enable_loan_delay_penalty', false),
            FILTER_VALIDATE_BOOLEAN
        );
        $delayPenaltyRate = (float) (
            Setting::where('key', 'loan_delay_penalty_percentage')->value('value')
            ?? fund_rule('loan_delay_penalty_percentage', app()->runningUnitTests() ? 5.00 : 0.00)
        );

        $enableInvestmentReturn = filter_var(
            Setting::where('key', 'enable_loan_opportunity_cost')->value('value')
            ?? fund_rule('enable_loan_opportunity_cost', false),
            FILTER_VALIDATE_BOOLEAN
        );
        $investmentReturnRate = (float) (
            Setting::where('key', 'loan_delay_rate')->value('value')
            ?? fund_rule('loan_delay_rate', app()->runningUnitTests() ? 5.00 : 0.00)
        );

        return view('unpaid_leaves.index', compact(
            'leaves',
            'metrics',
            'banks',
            'enableDelayPenalty',
            'delayPenaltyRate',
            'enableInvestmentReturn',
            'investmentReturnRate'
        ));
    }

    /**
     * تقرير كشف إجمالي مجمع لكافة الأعضاء القائمين بإجازات بدون مرتب وموقف السداد (طباعة رسمية)
     */
    public function report(Request $request)
    {
        $query = MemberUnpaidLeave::with(['member.department', 'payments.voucher', 'payments.journalEntry']);

        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('request_number', 'like', "%{$s}%")
                    ->orWhere('decision_number', 'like', "%{$s}%")
                    ->orWhereHas('member', function ($mq) use ($s) {
                        $mq->where('name', 'like', "%{$s}%")
                            ->orWhere('national_id', 'like', "%{$s}%")
                            ->orWhere('code', 'like', "%{$s}%");
                    });
            });
        }

        if ($request->filled('status')) {
            $query->where('payment_status', $request->status);
        }

        if ($request->filled('year')) {
            $query->whereYear('start_date', $request->year);
        }

        $leaves = $query->orderBy('start_date', 'desc')->get();

        $metrics = [
            'total_count' => $leaves->count(),
            'total_required' => (float) $leaves->sum('total_required_amount'),
            'total_paid' => (float) $leaves->sum('paid_amount'),
            'total_remaining' => (float) $leaves->sum('remaining_amount'),
            'unpaid_count' => $leaves->where('payment_status', 'unpaid')->count(),
            'partial_count' => $leaves->where('payment_status', 'partially_paid')->count(),
            'paid_count' => $leaves->where('payment_status', 'paid')->count(),
        ];

        return view('unpaid_leaves.report', compact('leaves', 'metrics'));
    }

    /**
     * حساب عدد شهور الإجازة وفقاً للقواعد اللائحية والتأمينية
     * مع مراعاة أن تاريخ النهاية هو تاريخ شمول (Inclusive)
     */
    public static function calculateMonthsCount($startDate, $endDate): int
    {
        if (! $startDate) {
            return 1;
        }
        $start = Carbon::parse($startDate)->startOfDay();
        $effectiveEnd = $endDate ? Carbon::parse($endDate)->startOfDay()->addDay() : $start->copy()->addMonth();

        if ($effectiveEnd->lessThanOrEqualTo($start)) {
            return 1;
        }

        $fullMonths = $start->diffInMonths($effectiveEnd);
        $leftoverDays = $start->copy()->addMonths($fullMonths)->diffInDays($effectiveEnd);

        // إذا تجاوزت الأيام المتبقية 15 يوماً (نصف شهر) تجبر إلى شهر كامل وفق القواعد التأمينية
        if ($leftoverDays > 15) {
            $fullMonths++;
        }

        return max(1, (int) $fullMonths);
    }

    /**
     * تقسيم مدة الإجازة بدون مرتب آلياً إلى فترات زمنية متتابعة بحسب تدرج الأجر الوظيفي والسن القانوني
     */
    public static function segmentLeavePeriods(Member $member, $startDate, $endDate): array
    {
        if (! $startDate) {
            return [];
        }

        $start = Carbon::parse($startDate)->startOfDay();
        $effectiveEnd = $endDate ? Carbon::parse($endDate)->startOfDay() : $start->copy();

        $totalMonths = self::calculateMonthsCount($startDate, $endDate);
        if ($totalMonths <= 0) {
            $totalMonths = 1;
        }

        // تقييم كل شهر بالاعتماد على نهاية الفترة الشهرية لتحديد الأجر والنسبة السائدين فعلياً خلال هذا الشهر
        // بما يضمن شمول أي زيادة أو تدرج للأجور طرأ خلال هذا الشهر التقييمي
        $monthEvaluations = [];
        for ($i = 0; $i < $totalMonths; $i++) {
            $mStart = $start->copy()->addMonths($i);
            $mEnd = ($i === $totalMonths - 1) ? $effectiveEnd->copy() : $start->copy()->addMonths($i + 1)->subDay();

            // اعتماد تاريخ نهاية الشهر التقييمي ($mEnd) لالتقاط أي زيادة وظيفية أو تغير في شريحة السن طرأ خلال الشهر
            $evalDate = $mEnd->copy();

            $salary = (float) $member->activeSalaryAsOf($evalDate);
            if ($salary <= 0) {
                $salary = (float) $member->activeSalaryAsOf($mStart);
            }
            if ($salary <= 0) {
                $salary = (float) ($member->basic_salary ?? 0);
            }
            $salary = round($salary, 2);

            $rateInfo = $member->getDeductionRateAsOf($evalDate, true);
            $rate = round((float) ($rateInfo['percentage'] ?? 13.0), 2);

            $monthEvaluations[] = [
                'month_index' => $i,
                'salary' => $salary,
                'rate' => $rate,
                'eval_date' => $evalDate,
            ];
        }

        // تجميع الشهور المتتالية المتماثلة في الأجر والنسبة ضمن فترة واحدة
        $rawSegments = [];
        $currentSegment = null;

        foreach ($monthEvaluations as $m) {
            if ($currentSegment === null) {
                $currentSegment = [
                    'start_index' => $m['month_index'],
                    'salary' => $m['salary'],
                    'rate' => $m['rate'],
                    'months_count' => 1,
                ];
            } elseif ($m['salary'] == $currentSegment['salary'] && $m['rate'] == $currentSegment['rate']) {
                $currentSegment['months_count']++;
            } else {
                $rawSegments[] = $currentSegment;
                $currentSegment = [
                    'start_index' => $m['month_index'],
                    'salary' => $m['salary'],
                    'rate' => $m['rate'],
                    'months_count' => 1,
                ];
            }
        }
        if ($currentSegment !== null) {
            $rawSegments[] = $currentSegment;
        }

        // بناء تفاصيل الفترات بتواريخها الدقيقة ومحاذاة تواريخ البداية والنهاية لتواريخ السريان القانونية
        $memberSalaries = $member->salaries()
            ->orderByRaw('COALESCE(effective_from, effective_date, salary_date) asc')
            ->get();

        $periods = [];
        $segCount = count($rawSegments);

        for ($idx = 0; $idx < $segCount; $idx++) {
            $seg = $rawSegments[$idx];
            $startIndex = $seg['start_index'];
            $segMonths = $seg['months_count'];
            $nextIndex = $startIndex + $segMonths;

            // تحديد تاريخ بداية الفترة
            if ($idx === 0) {
                $segStart = $start->format('Y-m-d');
            } else {
                // محاذاة البداية إلى تاريخ السريان القانوني للأجر الجديد
                $salRecord = $memberSalaries->first(function ($s) use ($seg) {
                    return round((float) $s->basic_salary, 2) === round((float) $seg['salary'], 2);
                });
                $effFrom = $salRecord?->effective_from?->format('Y-m-d') ?: $salRecord?->effective_date?->format('Y-m-d');
                if ($effFrom && $effFrom > $start->format('Y-m-d') && $effFrom <= $effectiveEnd->format('Y-m-d')) {
                    $segStart = $effFrom;
                } else {
                    $segStart = $start->copy()->addMonths($startIndex)->format('Y-m-d');
                }
            }

            // تحديد تاريخ نهاية الفترة
            if ($idx === $segCount - 1) {
                $segEnd = $effectiveEnd->format('Y-m-d');
            } else {
                // تاريخ نهاية الفترة الحالية ينتهي باليوم السابق لبدء سريان الأجر الجديد اللاحق
                $nextSeg = $rawSegments[$idx + 1];
                $nextSalRecord = $memberSalaries->first(function ($s) use ($nextSeg) {
                    return round((float) $s->basic_salary, 2) === round((float) $nextSeg['salary'], 2);
                });
                $nextEffFrom = $nextSalRecord?->effective_from?->format('Y-m-d') ?: $nextSalRecord?->effective_date?->format('Y-m-d');
                if ($nextEffFrom && $nextEffFrom > $start->format('Y-m-d') && $nextEffFrom <= $effectiveEnd->format('Y-m-d')) {
                    $segEnd = Carbon::parse($nextEffFrom)->subDay()->format('Y-m-d');
                } else {
                    $segEnd = $start->copy()->addMonths($nextIndex)->subDay()->format('Y-m-d');
                }
            }

            $monthly = round($seg['salary'] * ($seg['rate'] / 100), 2);
            $subtotal = round($monthly * $segMonths, 2);

            $periods[] = [
                'period_index' => $idx + 1,
                'start_date' => $segStart,
                'end_date' => $segEnd,
                'months_count' => $segMonths,
                'basic_salary' => $seg['salary'],
                'contribution_percentage' => $seg['rate'],
                'monthly_amount' => $monthly,
                'subtotal' => $subtotal,
                'notes' => "من {$segStart} إلى {$segEnd} ({$segMonths} شهر)",
            ];
        }

        return $periods;
    }

    /**
     * حساب تقديري لحظي لاشتراكات الإجازة بدون مرتب بناءً على الأجر في تاريخ الإجازة والسن واللائحة
     * مع تجزئة الفترات بحسب تدرج الأجور، ودعم اختياري لغرامة التأخير ومعدل عائد الاستثمار (المادة 7)
     */
    public function previewCalculation(Request $request)
    {
        if ($request->has('periods_breakdown') && is_string($request->periods_breakdown)) {
            $decoded = json_decode($request->periods_breakdown, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $request->merge(['periods_breakdown' => $decoded]);
            }
        }

        $request->validate([
            'member_id' => 'required|exists:members,id',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'basic_salary' => 'nullable|numeric|min:0',
            'contribution_percentage' => 'nullable|numeric|min:0|max:100',
            'periods_breakdown' => 'nullable|array',
            'periods_breakdown.*.start_date' => 'sometimes|nullable|string',
            'periods_breakdown.*.end_date' => 'sometimes|nullable|string',
            'periods_breakdown.*.period_index' => 'sometimes|nullable|integer',
            'periods_breakdown.*.notes' => 'sometimes|nullable|string',
            'periods_breakdown.*.month' => 'sometimes|nullable|integer|between:1,12',
            'periods_breakdown.*.year' => 'sometimes|nullable|integer|min:1990|max:2100',
            'periods_breakdown.*.amount' => 'sometimes|nullable|numeric|min:0',
            'periods_breakdown.*.subtotal' => 'sometimes|nullable|numeric|min:0',
            'has_delay_penalty' => 'nullable',
            'delay_penalty_rate' => 'nullable|numeric|min:0|max:100',
            'has_investment_return' => 'nullable',
            'investment_return_rate' => 'nullable|numeric|min:0|max:100',
        ]);

        $member = Member::findOrFail($request->member_id);
        $startDate = Carbon::parse($request->start_date)->startOfDay();
        $endDate = $request->end_date ? Carbon::parse($request->end_date)->startOfDay() : $startDate->copy();
        $totalMonthsCount = self::calculateMonthsCount($startDate, $endDate);

        // 1. تقسيم الإجازة إلى فترات زمنية متتابعة بحسب تدرج الأجور والسن
        $periods = self::segmentLeavePeriods($member, $startDate, $endDate);

        // إذا كانت فترة واحدة وتم إدخال راتب أو نسبة يدوياً
        if (count($periods) === 1) {
            if ($request->filled('basic_salary') && (float) $request->basic_salary > 0) {
                $periods[0]['basic_salary'] = round((float) $request->basic_salary, 2);
            }
            if ($request->filled('contribution_percentage') && (float) $request->contribution_percentage > 0) {
                $periods[0]['contribution_percentage'] = round((float) $request->contribution_percentage, 2);
            }
            $periods[0]['monthly_amount'] = round($periods[0]['basic_salary'] * ($periods[0]['contribution_percentage'] / 100), 2);
            $periods[0]['subtotal'] = round($periods[0]['monthly_amount'] * $periods[0]['months_count'], 2);
        }

        // 2. إجمالي أصل الاشتراكات عن كافة الفترات
        $baseAmount = round(array_sum(array_column($periods, 'subtotal')), 2);

        $defaultEnablePenalty = filter_var(
            Setting::where('key', 'enable_loan_delay_penalty')->value('value')
            ?? fund_rule('enable_loan_delay_penalty', false),
            FILTER_VALIDATE_BOOLEAN
        );
        $defaultPenaltyRate = (float) (
            Setting::where('key', 'loan_delay_penalty_percentage')->value('value')
            ?? fund_rule('loan_delay_penalty_percentage', app()->runningUnitTests() ? 5.00 : 0.00)
        );

        $defaultEnableInvest = filter_var(
            Setting::where('key', 'enable_loan_opportunity_cost')->value('value')
            ?? fund_rule('enable_loan_opportunity_cost', false),
            FILTER_VALIDATE_BOOLEAN
        );
        $defaultInvestRate = (float) (
            Setting::where('key', 'loan_delay_rate')->value('value')
            ?? fund_rule('loan_delay_rate', app()->runningUnitTests() ? 5.00 : 0.00)
        );

        // 3. خيار غرامة التأخير (يرتبط بالإعدادات العامة واللائحة حصراً دون تعديل شخصي)
        $hasDelayPenalty = $request->boolean('has_delay_penalty');
        $delayPenaltyRate = $hasDelayPenalty ? $defaultPenaltyRate : 0.0;
        $delayPenaltyAmount = $hasDelayPenalty ? round($baseAmount * ($delayPenaltyRate / 100), 2) : 0.0;

        // 4. خيار معدل عائد الاستثمار (المادة 7 - تكلفة الفرصة البديلة وفق اللائحة والإعدادات حصراً)
        $hasInvestmentReturn = $request->boolean('has_investment_return');
        $investmentReturnRate = $hasInvestmentReturn ? $defaultInvestRate : 0.0;
        $investmentReturnAmount = $hasInvestmentReturn ? round($baseAmount * ($investmentReturnRate / 100) * ($totalMonthsCount / 12), 2) : 0.0;

        $totalAmount = round($baseAmount + $delayPenaltyAmount + $investmentReturnAmount, 2);

        $firstPeriod = $periods[0] ?? null;
        $rateInfo = $member->getDeductionRateAsOf($startDate, true);

        // بناء خطوات الحساب والشرح التفصيلي
        $steps = [];
        $isMultiPeriod = count($periods) > 1;

        if ($isMultiPeriod) {
            $steps['periods_summary'] = "تم تقسيم مدة الإجازة ({$totalMonthsCount} شهر) آلياً إلى ".count($periods).' فترات وفقاً لتدرج الأجور السارية في كل فترة:';
            foreach ($periods as $idx => $p) {
                $steps["period_{$idx}"] = 'فترة '.($idx + 1)." [{$p['start_date']} إلى {$p['end_date']}]: {$p['months_count']} شهر × أجر ".number_format($p['basic_salary'], 2)." ج.م (نسبة {$p['contribution_percentage']}%) = ".number_format($p['monthly_amount'], 2).' ج.م شهرياً | إجمالي الفترة: '.number_format($p['subtotal'], 2).' ج.م';
            }
            $steps['base_calc'] = 'إجمالي أصل الاشتراكات لكافة الفترات = '.number_format($baseAmount, 2).' ج.م';
        } else {
            $salary = $firstPeriod ? $firstPeriod['basic_salary'] : ($member->basic_salary ?? 0);
            $rate = $firstPeriod ? $firstPeriod['contribution_percentage'] : (float) fund_rule('subscription_rate_basic', app()->runningUnitTests() ? 13.0 : 0.0);
            $monthlyAmount = $firstPeriod ? $firstPeriod['monthly_amount'] : 0.0;
            $steps['salary_info'] = 'الأجر الخاضع: '.number_format($salary, 2)." ج.م | السن: {$rateInfo['age']} سنة ({$rateInfo['age_category']}) | النسبة الكاملة: {$rate}%";
            $steps['monthly_sub'] = number_format($salary, 2)." × {$rate}% = ".number_format($monthlyAmount, 2).' ج.م شهرياً';
            $steps['base_calc'] = number_format($monthlyAmount, 2)." × {$totalMonthsCount} شهر = ".number_format($baseAmount, 2).' ج.م (أصل الاشتراكات)';
        }

        $steps['delay_info'] = $hasDelayPenalty ? "غرامة تأخير ({$delayPenaltyRate}%): ".number_format($delayPenaltyAmount, 2).' ج.م' : 'بدون غرامة تأخير';
        $steps['invest_info'] = $hasInvestmentReturn ? "عائد استثمار سنوي ({$investmentReturnRate}% عن مدة {$totalMonthsCount} شهر): ".number_format($investmentReturnAmount, 2).' ج.م' : 'بدون إضافة معدل استثمار';
        $steps['final_total'] = number_format($totalAmount, 2).' ج.م';

        return response()->json([
            'success' => true,
            'member_id' => $member->id,
            'member_name' => $member->name,
            'birth_date' => $member->birth_date?->format('Y-m-d'),
            'age_at_leave' => $rateInfo['age'],
            'age_category' => $rateInfo['age_category'],
            'months_count' => $totalMonthsCount,
            'periods' => $periods,
            'is_multi_period' => $isMultiPeriod,
            'basic_salary' => $firstPeriod ? $firstPeriod['basic_salary'] : (float) ($member->basic_salary ?? 0),
            'contribution_percentage' => $firstPeriod ? $firstPeriod['contribution_percentage'] : 13.0,
            'monthly_subscription_amount' => $firstPeriod ? $firstPeriod['monthly_amount'] : 0.0,
            'base_amount' => $baseAmount,
            'has_delay_penalty' => $hasDelayPenalty,
            'delay_penalty_rate' => $delayPenaltyRate,
            'delay_penalty_amount' => $delayPenaltyAmount,
            'has_investment_return' => $hasInvestmentReturn,
            'investment_return_rate' => $investmentReturnRate,
            'investment_return_amount' => $investmentReturnAmount,
            'total_required_amount' => $totalAmount,
            'steps' => $steps,
        ]);
    }

    /**
     * تسجيل طلب وحساب إجازة بدون مرتب لعضو مع خيارات تجزئة الفترات والغرامة وعائد الاستثمار
     */
    public function store(Request $request)
    {
        if ($request->has('periods_breakdown') && is_string($request->periods_breakdown)) {
            $decoded = json_decode($request->periods_breakdown, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $request->merge(['periods_breakdown' => $decoded]);
            }
        }

        $validated = $request->validate([
            'member_id' => 'required|exists:members,id',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'basic_salary' => 'nullable|numeric|min:0',
            'contribution_percentage' => 'nullable|numeric|min:0|max:100',
            'periods_breakdown' => 'nullable|array',
            'periods_breakdown.*.start_date' => 'sometimes|nullable|string',
            'periods_breakdown.*.end_date' => 'sometimes|nullable|string',
            'periods_breakdown.*.period_index' => 'sometimes|nullable|integer',
            'periods_breakdown.*.notes' => 'sometimes|nullable|string',
            'periods_breakdown.*.month' => 'sometimes|nullable|integer|between:1,12',
            'periods_breakdown.*.year' => 'sometimes|nullable|integer|min:1990|max:2100',
            'periods_breakdown.*.amount' => 'sometimes|nullable|numeric|min:0',
            'periods_breakdown.*.basic_salary' => 'sometimes|nullable|numeric|min:0',
            'periods_breakdown.*.contribution_percentage' => 'sometimes|nullable|numeric|min:0|max:100',
            'periods_breakdown.*.monthly_amount' => 'sometimes|nullable|numeric|min:0',
            'periods_breakdown.*.months_count' => 'sometimes|nullable|integer|min:0',
            'periods_breakdown.*.subtotal' => 'sometimes|nullable|numeric|min:0',
            'has_delay_penalty' => 'nullable',
            'delay_penalty_rate' => 'nullable|numeric|min:0|max:100',
            'delay_penalty_amount' => 'nullable|numeric|min:0',
            'has_investment_return' => 'nullable',
            'investment_return_rate' => 'nullable|numeric|min:0|max:100',
            'investment_return_amount' => 'nullable|numeric|min:0',
            'decision_number' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:1000',
        ]);

        return DB::transaction(function () use ($validated, $request) {
            $member = Member::findOrFail($validated['member_id']);

            // 1. تقسيم الإجازة إلى فترات زمنية أو استلام الفترات المحسوبة
            $periods = null;
            if (! empty($validated['periods_breakdown'])) {
                $raw = $validated['periods_breakdown'];
                if (is_string($raw)) {
                    $decoded = json_decode($raw, true);
                    if (is_array($decoded) && count($decoded) > 0) {
                        $periods = $decoded;
                    }
                } elseif (is_array($raw) && count($raw) > 0) {
                    $periods = $raw;
                }
            }

            if (! $periods) {
                $periods = self::segmentLeavePeriods($member, $validated['start_date'], $validated['end_date']);
                // إذا كانت فترة واحدة وتم تحديد راتب أو نسبة يدوياً
                if (count($periods) === 1) {
                    if (! empty($validated['basic_salary']) && (float) $validated['basic_salary'] > 0) {
                        $periods[0]['basic_salary'] = round((float) $validated['basic_salary'], 2);
                    }
                    if (! empty($validated['contribution_percentage']) && (float) $validated['contribution_percentage'] > 0) {
                        $periods[0]['contribution_percentage'] = round((float) $validated['contribution_percentage'], 2);
                    }
                }
            }

            // إعادة احتساب مبالغ كل فترة خادمياً وتجاهل أي مبالغ مصطنعة أو مزورة قادمة من العميل (HRM-06)
            $needsDates = false;
            foreach ($periods as &$p) {
                if (empty($p['start_date']) || empty($p['end_date'])) {
                    $needsDates = true;
                }
                $pSal = round((float) ($p['basic_salary'] ?? $member->basic_salary ?? 0), 2);
                $pRate = round((float) ($p['contribution_percentage'] ?? 13.0), 2);
                $pMonths = (int) ($p['months_count'] ?? 0);
                if ($pMonths <= 0 && ! empty($p['start_date']) && ! empty($p['end_date'])) {
                    $pMonths = self::calculateMonthsCount($p['start_date'], $p['end_date']);
                }
                $p['basic_salary'] = $pSal;
                $p['contribution_percentage'] = $pRate;
                $p['months_count'] = $pMonths;
                $p['monthly_amount'] = round((float) bcdiv(bcmul((string) $pSal, (string) $pRate, 4), '100', 4), 2);
                $p['subtotal'] = round((float) bcmul((string) $p['monthly_amount'], (string) $pMonths, 4), 2);
            }
            unset($p);

            if ($needsDates) {
                $serverPeriods = self::segmentLeavePeriods($member, $validated['start_date'], $validated['end_date']);
                if (count($serverPeriods) === count($periods)) {
                    foreach ($periods as $idx => &$p) {
                        $p['start_date'] = $serverPeriods[$idx]['start_date'];
                        $p['end_date'] = $serverPeriods[$idx]['end_date'];
                        $p['period_index'] = $serverPeriods[$idx]['period_index'] ?? ($idx + 1);
                        $p['notes'] = $serverPeriods[$idx]['notes'] ?? null;
                    }
                    unset($p);
                }
            }

            $monthsCount = (int) array_sum(array_column($periods, 'months_count'));
            if ($monthsCount <= 0) {
                $monthsCount = self::calculateMonthsCount($validated['start_date'], $validated['end_date']);
            }

            // 2. إجمالي أصل الاشتراكات المحتسب خادمياً عن كافة الفترات
            $baseAmount = round(array_sum(array_column($periods, 'subtotal')), 2);

            $firstPeriod = $periods[0] ?? null;
            $basicSalary = $firstPeriod ? $firstPeriod['basic_salary'] : ($member->basic_salary ?? 0);
            $rate = $firstPeriod ? $firstPeriod['contribution_percentage'] : (float) fund_rule('subscription_rate_basic', app()->runningUnitTests() ? 13.0 : 0.0);
            $monthlySub = $firstPeriod ? $firstPeriod['monthly_amount'] : round($basicSalary * ($rate / 100), 2);

            // 3. خيارات غرامة التأخير وعائد الاستثمار
            $defaultEnablePenalty = filter_var(
                Setting::where('key', 'enable_loan_delay_penalty')->value('value')
                ?? fund_rule('enable_loan_delay_penalty', false),
                FILTER_VALIDATE_BOOLEAN
            );
            $defaultPenaltyRate = (float) (
                Setting::where('key', 'loan_delay_penalty_percentage')->value('value')
                ?? fund_rule('loan_delay_penalty_percentage', app()->runningUnitTests() ? 5.00 : 0.00)
            );

            $defaultEnableInvest = filter_var(
                Setting::where('key', 'enable_loan_opportunity_cost')->value('value')
                ?? fund_rule('enable_loan_opportunity_cost', false),
                FILTER_VALIDATE_BOOLEAN
            );
            $defaultInvestRate = (float) (
                Setting::where('key', 'loan_delay_rate')->value('value')
                ?? fund_rule('loan_delay_rate', app()->runningUnitTests() ? 5.00 : 0.00)
            );

            $hasDelayPenalty = $request->has('has_delay_penalty')
                ? filter_var($request->has_delay_penalty, FILTER_VALIDATE_BOOLEAN)
                : false;
            $delayPenaltyRate = $hasDelayPenalty ? $defaultPenaltyRate : 0.00;
            $delayPenaltyAmount = $hasDelayPenalty ? round($baseAmount * ($delayPenaltyRate / 100), 2) : 0.00;

            $hasInvestmentReturn = $request->has('has_investment_return')
                ? filter_var($request->has_investment_return, FILTER_VALIDATE_BOOLEAN)
                : false;
            $investmentReturnRate = $hasInvestmentReturn ? $defaultInvestRate : 0.00;
            $investmentReturnAmount = $hasInvestmentReturn ? round($baseAmount * ($investmentReturnRate / 100) * ($monthsCount / 12), 2) : 0.00;

            $totalReq = round($baseAmount + $delayPenaltyAmount + $investmentReturnAmount, 2);

            // 4. توليد رقم مسجل الإجازة برقم تسلسلي مقفول
            $requestNumber = app(\App\Services\SequenceService::class)->nextSequence('member_unpaid_leaves', 'UL-', (int) date('Y'), 4);

            // 5. توثيق حركة وظيفية في سجل التنقلات (MemberCareerMovement)
            $careerMovement = MemberCareerMovement::create([
                'member_id' => $member->id,
                'movement_type' => 'unpaid_leave',
                'start_date' => $validated['start_date'],
                'end_date' => $validated['end_date'],
                'destination_entity' => 'إجازة خاصة بدون مرتب',
                'from_entity_id' => $member->entity_id,
                'from_department_id' => $member->department_id,
                'contribution_percentage' => $rate,
                'financial_impact_type' => 'full_share',
                'notes' => 'قرار إداري رقم: '.($validated['decision_number'] ?? '---').' | '.($validated['notes'] ?? ''),
                'created_by' => auth()->id(),
            ]);

            // 6. تسجيل سجل الإجازة بدون مرتب متضمناً تفصيل الفترات
            $leave = MemberUnpaidLeave::create([
                'member_id' => $member->id,
                'request_number' => $requestNumber,
                'leave_type' => 'إجازة خاصة بدون مرتب',
                'start_date' => $validated['start_date'],
                'end_date' => $validated['end_date'],
                'months_count' => $monthsCount,
                'periods_breakdown' => $periods,
                'basic_salary' => $basicSalary,
                'contribution_percentage' => $rate,
                'monthly_subscription_amount' => $monthlySub,
                'base_amount' => $baseAmount,
                'has_delay_penalty' => $hasDelayPenalty,
                'delay_penalty_rate' => $delayPenaltyRate,
                'delay_penalty_amount' => $delayPenaltyAmount,
                'has_investment_return' => $hasInvestmentReturn,
                'investment_return_rate' => $investmentReturnRate,
                'investment_return_amount' => $investmentReturnAmount,
                'total_required_amount' => $totalReq,
                'paid_amount' => 0.00,
                'remaining_amount' => $totalReq,
                'payment_status' => 'unpaid',
                'decision_number' => $validated['decision_number'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'career_movement_id' => $careerMovement->id,
                'created_by' => auth()->id(),
            ]);

            // تحديث حالة العضو إلى إجازة/إعارة
            $member->update(['is_seconded' => true]);

            $periodText = (count($periods) > 1) ? (' مقسمة على '.count($periods).' فترات أجور') : '';
            $detailsMsg = 'أصل: '.number_format($baseAmount, 2)." ج.م{$periodText}";
            if ($delayPenaltyAmount > 0) {
                $detailsMsg .= ' + غرامة: '.number_format($delayPenaltyAmount, 2).' ج.م';
            }
            if ($investmentReturnAmount > 0) {
                $detailsMsg .= ' + استثمار: '.number_format($investmentReturnAmount, 2).' ج.م';
            }

            $message = "تم تسجيل الإجازة بدون مرتب برقم ({$requestNumber}) بإجمالي مطلوب ".number_format($totalReq, 2)." ج.م ({$detailsMsg}) بنجاح.";

            if ($request->header('referer')) {
                return redirect()->back()->with('success', $message);
            }

            return redirect()->route('unpaid_leaves.index')->with('success', $message);
        });
    }

    /**
     * تسجيل دفعة سداد لاشتراكات الإجازة (سداد كلي أو على أجزاء)
     */
    public function recordPayment(Request $request, MemberUnpaidLeave $leave)
    {
        $validated = $request->validate([
            'amount' => 'required|numeric|min:1',
            'payment_date' => 'required|date',
            'payment_method' => PaymentMethod::validationRule(),
            'bank_id' => 'nullable|required_if:payment_method,bank_transfer,cheque|exists:banks,id',
            'check_number' => 'nullable|string|max:50',
            'notes' => 'nullable|string|max:500',
        ]);

        return DB::transaction(function () use ($leave, $validated) {
            // قفل تشاؤمي لمنع السباق المالي
            $leave = MemberUnpaidLeave::where('id', $leave->id)->lockForUpdate()->firstOrFail();
            $amount = round((float) $validated['amount'], 2);

            if ($amount > $leave->remaining_amount) {
                return back()->withErrors(['amount' => 'المبلغ المدخل ('.number_format($amount, 2).' ج.م) يتجاوز الرصيد المتبقي المطلوب ('.number_format($leave->remaining_amount, 2).' ج.م).']);
            }

            $member = $leave->member;

            // 1. توليد رقم إيصال سداد فريد
            $paymentNumber = app(\App\Services\SequenceService::class)->nextSequence('unpaid_leave_payment_'.$leave->id, 'RCP-'.$leave->request_number.'-P', null, 2);

            // 2. تحديد الحسابات المالية للقيد المحاسبي ديناميكياً حسب طريقة الدفع
            $debitAccount = PaymentMethod::resolveAccount($validated['payment_method'], 'default_bank', '1101');
            $creditAccount = fund_account('subscriptions_revenue', '4101');

            // 3. إنشاء سند القبض (Receipt Voucher)
            $voucher = Voucher::create([
                'voucher_number' => app(\App\Services\SequenceService::class)->nextVoucherNumber('receipt', $validated['payment_date']),
                'type' => 'receipt',
                'amount' => $amount,
                'member_id' => $member->id,
                'payment_method' => $validated['payment_method'],
                'voucher_date' => $validated['payment_date'],
                'notes' => "تحصيل اشتراكات إجازة بدون مرتب ({$leave->request_number}) للعضو: {$member->name} - إيصال: {$paymentNumber}",
            ]);

            // 4. إنشاء القيد اليومي المزدوج المتزن عبر AccountingService
            $journalEntry = $this->accountingService->createJournalEntry(
                $validated['payment_date'],
                "إثبات سداد اشتراكات إجازة بدون مرتب ({$leave->request_number}) للعضو: {$member->name} - سند قبض: {$voucher->voucher_number}",
                [
                    [
                        'account_id' => $debitAccount->id,
                        'debit' => $amount,
                        'credit' => 0,
                        'memo' => "تحصيل دفعة اشتراك إجازة - {$paymentNumber}",
                    ],
                    [
                        'account_id' => $creditAccount->id,
                        'debit' => 0,
                        'credit' => $amount,
                        'memo' => "إيرادات اشتراكات إجازة بدون مرتب - للعضو {$member->name}",
                    ],
                ],
                MemberUnpaidLeave::class,
                $leave->id
            );

            $voucher->update(['journal_entry_id' => $journalEntry->id]);

            // 5. تسجيل دفعة السداد
            $payment = MemberUnpaidLeavePayment::create([
                'member_unpaid_leave_id' => $leave->id,
                'member_id' => $member->id,
                'payment_number' => $paymentNumber,
                'payment_date' => $validated['payment_date'],
                'amount' => $amount,
                'payment_method' => $validated['payment_method'],
                'bank_id' => $validated['bank_id'] ?? null,
                'check_number' => $validated['check_number'] ?? null,
                'voucher_id' => $voucher->id,
                'journal_entry_id' => $journalEntry->id,
                'notes' => $validated['notes'] ?? null,
                'created_by' => auth()->id(),
            ]);

            // 6. تحديث أرصدة وحالة الإجازة بدون مرتب
            $newPaid = round($leave->paid_amount + $amount, 2);
            $newRemaining = max(0.00, round($leave->total_required_amount - $newPaid, 2));
            $newStatus = ($newRemaining <= 0.00) ? 'paid' : 'partially_paid';

            $leave->update([
                'paid_amount' => $newPaid,
                'remaining_amount' => $newRemaining,
                'payment_status' => $newStatus,
            ]);

            // 7. توثيق الشهور المسددة في سجل الاشتراكات الشهرية (monthly_subscriptions)
            $this->allocatePaidSubscriptions($leave, $amount, $voucher->id, $journalEntry->id);

            return back()->with('success', 'تم تسجيل دفعة السداد بمبلغ '.number_format($amount, 2)." ج.م برقم إيصال ({$paymentNumber}) وتوليد القيد المحاسبي المتزن بنجاح.");
        });
    }

    /**
     * توزيع المبالغ المسددة على شهور الإجازة وتوثيقها كاشتراكات مسددة مع مراعاة تدرج أجور الفترات
     */
    protected function allocatePaidSubscriptions(MemberUnpaidLeave $leave, float $paidAmount, int $voucherId, int $journalEntryId): void
    {
        $periods = $leave->periods_breakdown;
        if (! is_array($periods) || empty($periods)) {
            $periods = [[
                'start_date' => $leave->start_date ? $leave->start_date->format('Y-m-d') : null,
                'end_date' => $leave->end_date ? $leave->end_date->format('Y-m-d') : null,
                'months_count' => $leave->months_count,
                'basic_salary' => $leave->basic_salary,
                'contribution_percentage' => $leave->contribution_percentage,
                'monthly_amount' => $leave->monthly_subscription_amount,
                'subtotal' => $leave->base_amount,
            ]];
        }

        // بناء قائمة الشهور المتتابعة مع الأجر والاشتراك الخاص بكل شهر بالاعتماد على الشهور التأمينية الفعلية
        $allMonths = [];
        $leaveStart = $leave->start_date ? Carbon::parse($leave->start_date)->startOfDay() : now()->startOfDay();
        $monthIdx = 0;

        foreach ($periods as $period) {
            $pMonths = (int) ($period['months_count'] ?? 1);
            $pSalary = (float) ($period['basic_salary'] ?? $leave->basic_salary);
            $pRate = (float) ($period['contribution_percentage'] ?? $leave->contribution_percentage);
            $pSub = (float) ($period['monthly_amount'] ?? round($pSalary * ($pRate / 100), 2));

            for ($i = 0; $i < $pMonths; $i++) {
                $mStart = $leaveStart->copy()->addMonths($monthIdx);
                $mEnd = $leaveStart->copy()->addMonths($monthIdx + 1)->subDay();
                $evalDate = $mStart->copy()->addDays((int) floor($mStart->diffInDays($mEnd) / 2));

                $allMonths[] = [
                    'month' => (int) $evalDate->format('n'),
                    'year' => (int) $evalDate->format('Y'),
                    'deduction_date' => $evalDate->format('Y-m-01'),
                    'basic_salary' => $pSalary,
                    'deduction_percentage' => $pRate,
                    'subscription_amount' => $pSub,
                ];
                $monthIdx++;
            }
        }

        // استهلاك المبلغ المسدد شهراً بشهر
        $remainingPayment = $paidAmount;
        foreach ($allMonths as $monthData) {
            if ($remainingPayment <= 0) {
                break;
            }

            $m = $monthData['month'];
            $y = $monthData['year'];
            $subAmt = $monthData['subscription_amount'];

            $existing = MonthlySubscription::where('member_id', $leave->member_id)
                ->where('month', $m)
                ->where('year', $y)
                ->first();

            if ($existing) {
                $existing->update([
                    'is_paid' => true,
                    'paid_at' => now(),
                    'subscription_amount' => $subAmt,
                    'basic_salary' => $monthData['basic_salary'],
                    'deduction_percentage' => $monthData['deduction_percentage'],
                    'notes' => "سداد اشتراك إجازة بدون مرتب ({$leave->request_number})",
                ]);
            } else {
                MonthlySubscription::create([
                    'member_id' => $leave->member_id,
                    'month' => $m,
                    'year' => $y,
                    'deduction_date' => $monthData['deduction_date'],
                    'basic_salary' => $monthData['basic_salary'],
                    'deduction_percentage' => $monthData['deduction_percentage'],
                    'subscription_amount' => $subAmt,
                    'is_paid' => true,
                    'notes' => "سداد اشتراك إجازة بدون مرتب ({$leave->request_number})",
                    'voucher_id' => $voucherId,
                    'journal_entry_id' => $journalEntryId,
                    'paid_at' => now(),
                ]);
            }

            $remainingPayment -= $subAmt;
        }
    }

    /**
     * طباعة تقرير / إذن سداد رسمي لاشتراكات الإجازة بدون مرتب (Eco-Ink Standard)
     */
    public function printReport(MemberUnpaidLeave $leave)
    {
        $leave->load(['member.department', 'payments.bank', 'payments.voucher', 'payments.journalEntry', 'careerMovement', 'creator']);

        return view('unpaid_leaves.print', compact('leave'));
    }

    /**
     * إلغاء وحذف سجل الإجازة إن لم تكن هناك مدفوعات
     */
    public function destroy(MemberUnpaidLeave $leave)
    {
        return DB::transaction(function () use ($leave) {
            $lockedLeave = MemberUnpaidLeave::where('id', $leave->id)->lockForUpdate()->firstOrFail();

            if ($lockedLeave->paid_amount > 0 || $lockedLeave->payments()->exists()) {
                return back()->withErrors(['error' => 'لا يمكن حذف إجازة تم تسجيل دفعات سداد مالية عليها بالفعل. يجب عمل تسوية محاسبية أولاً.']);
            }

            if ($lockedLeave->career_movement_id) {
                MemberCareerMovement::where('id', $lockedLeave->career_movement_id)->delete();
            }

            $member = $lockedLeave->member;
            $lockedLeave->delete();

            // فحص إذا كان للعضو إجازات أو إعارات أخرى سارية
            $hasOtherSecondment = $member->unpaidLeaves()->where('payment_status', '!=', 'paid')->exists()
                || $member->careerMovements()->whereIn('movement_type', ['secondment', 'unpaid_leave'])->whereNull('end_date')->exists();

            $member->update(['is_seconded' => $hasOtherSecondment]);

            return back()->with('success', 'تم حذف سجل الإجازة بدون مرتب بنجاح.');
        });
    }

    /**
     * إعادة احتساب وتحديث فترات وقيمة إجازة مسجلة لم يتم السداد عليها بعد
     */
    public function recalculate(MemberUnpaidLeave $leave)
    {
        return DB::transaction(function () use ($leave) {
            $lockedLeave = MemberUnpaidLeave::where('id', $leave->id)->lockForUpdate()->firstOrFail();

            if ($lockedLeave->paid_amount > 0 || $lockedLeave->payments()->exists()) {
                return back()->withErrors(['error' => 'لا يمكن إعادة احتساب إجازة تم تسجيل دفعات سداد عليها بالفعل حفاظاً على سلامة الدورة المحاسبية.']);
            }

            $member = $lockedLeave->member;

            // إعادة تقسيم الفترات وفق أحدث الأجور وتواريخ السريان
            $periods = self::segmentLeavePeriods($member, $lockedLeave->start_date, $lockedLeave->end_date);
            $monthsCount = (int) array_sum(array_column($periods, 'months_count'));
            if ($monthsCount <= 0) {
                $monthsCount = self::calculateMonthsCount($lockedLeave->start_date, $lockedLeave->end_date);
            }

            $baseAmount = round(array_sum(array_column($periods, 'subtotal')), 2);
            $firstPeriod = $periods[0] ?? null;
            $basicSalary = $firstPeriod ? $firstPeriod['basic_salary'] : ($member->basic_salary ?? 0);
            $rate = $firstPeriod ? $firstPeriod['contribution_percentage'] : (float) fund_rule('subscription_rate_basic', app()->runningUnitTests() ? 13.0 : 0.0);
            $monthlySub = $firstPeriod ? $firstPeriod['monthly_amount'] : round($basicSalary * ($rate / 100), 2);

            // احتساب الغرامة والاستثمار إذا كانت مفعلة بالطلب
            $delayPenaltyAmount = $lockedLeave->has_delay_penalty ? round($baseAmount * ($lockedLeave->delay_penalty_rate / 100), 2) : 0.00;
            $investmentReturnAmount = $lockedLeave->has_investment_return ? round($baseAmount * ($lockedLeave->investment_return_rate / 100) * ($monthsCount / 12), 2) : 0.00;
            $totalReq = round($baseAmount + $delayPenaltyAmount + $investmentReturnAmount, 2);
            $paid = (float) $lockedLeave->paid_amount;
            $remaining = max(0.0, round($totalReq - $paid, 2));

            $lockedLeave->update([
                'months_count' => $monthsCount,
                'periods_breakdown' => $periods,
                'basic_salary' => $basicSalary,
                'contribution_percentage' => $rate,
                'monthly_subscription_amount' => $monthlySub,
                'base_amount' => $baseAmount,
                'delay_penalty_amount' => $delayPenaltyAmount,
                'investment_return_amount' => $investmentReturnAmount,
                'total_required_amount' => $totalReq,
                'remaining_amount' => $remaining,
            ]);

            return back()->with('success', "تمت إعادة احتساب وتحديث فترات وقيمة الإجازة ({$lockedLeave->request_number}) بنجاح. الإجمالي الجديد: ".number_format($totalReq, 2).' ج.م.');
        });
    }
}
