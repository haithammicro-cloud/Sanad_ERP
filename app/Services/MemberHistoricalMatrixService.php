<?php

namespace App\Services;

use App\Models\Member;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MemberHistoricalMatrixService
{
    /**
     * بناء واسترجاع المصفوفة التاريخية الشاملة مع التخزين المؤقت الذكي (Smart Caching)
     */
    public function getMemberMatrix(Member $member, bool $forceRefresh = false): array
    {
        $cacheKey = "member_matrix_{$member->id}_".($member->updated_at?->timestamp ?? 0);

        if ($forceRefresh) {
            Cache::forget($cacheKey);
        } else {
            $cached = Cache::get($cacheKey);
            if (is_array($cached) && ($cached['_schema_version'] ?? 1) === 2) {
                return $cached;
            }
        }

        $matrix = $this->buildMemberMatrix($member);
        $matrix['_schema_version'] = 2;
        Cache::put($cacheKey, $matrix, now()->addHours(6));

        return $matrix;
    }

    /**
     * مسح التخزين المؤقت لمصفوفة العضو فور حدوث أي تعديل
     */
    public static function clearMemberCache(int|Member $member): void
    {
        $memberId = $member instanceof Member ? $member->id : $member;
        $updatedAt = $member instanceof Member ? ($member->updated_at?->timestamp ?? 0) : 0;

        Cache::forget("member_matrix_v2_{$memberId}_{$updatedAt}");
        Cache::forget("member_matrix_v2_{$memberId}_0");
        Cache::forget("member_matrix_{$memberId}_{$updatedAt}");
        Cache::forget("member_matrix_{$memberId}_0");

        if (! ($member instanceof Member)) {
            $dbUpdatedAt = Member::whereKey($memberId)->value('updated_at');
            if ($dbUpdatedAt) {
                $ts = Carbon::parse($dbUpdatedAt)->timestamp;
                Cache::forget("member_matrix_v2_{$memberId}_{$ts}");
                Cache::forget("member_matrix_{$memberId}_{$ts}");
            }
        }
    }

    /**
     * الحساب الفعلي للمصفوفة التاريخية الشاملة لـ 32 عاماً (1994 - 2026)
     */
    protected function buildMemberMatrix(Member $member): array
    {
        $fundStartDate = fund_rule('fund_start_date');
        $fundStartCarbon = Carbon::parse($fundStartDate);
        $fundStartYear = $fundStartCarbon->year;
        $fundStartMonth = $fundStartCarbon->month;

        $joinDate = $member->join_date ? Carbon::parse($member->join_date) : null;
        $hiringDate = $member->hiring_date ? Carbon::parse($member->hiring_date) : null;

        $memberStartYear = $joinDate ? $joinDate->year : $fundStartYear;
        $memberStartMonth = $joinDate ? $joinDate->month : $fundStartMonth;

        // جلب جميع اشتراكات العضو دفعة واحدة بأخف استعلام ممكن
        $subscriptions = DB::table('monthly_subscriptions')
            ->where('member_id', $member->id)
            ->select([
                'id',
                'year',
                'month',
                'basic_salary',
                'subscription_amount',
                'is_paid',
                'paid_at',
                'notes',
                'subscription_type_id',
                'subscription_detail_id',
            ])
            ->orderBy('year', 'asc')
            ->orderBy('month', 'asc')
            ->get();

        // تجميع الاشتراكات حسب السنة والشهر
        $subsByYearMonth = [];
        foreach ($subscriptions as $sub) {
            $y = (int) $sub->year;
            $m = (int) $sub->month;
            if (! isset($subsByYearMonth[$y][$m])) {
                $subsByYearMonth[$y][$m] = [];
            }
            $subsByYearMonth[$y][$m][] = $sub;
        }

        $earliestSubYear = ! empty($subsByYearMonth) ? min(array_keys($subsByYearMonth)) : $fundStartYear;
        $earliestSubYm = null;
        if ($subscriptions->isNotEmpty()) {
            $earliestSubYm = ((int) $subscriptions[0]->year * 100) + (int) $subscriptions[0]->month;
        }

        $fixedTypeIds = DB::table('subscription_types')->where('name', 'like', '%ثابت%')->pluck('id')->map(fn ($id) => (int) $id)->all();
        $variableTypeIds = DB::table('subscription_types')->where('name', 'like', '%متغير%')->orWhere('name', 'like', '%حوافز%')->pluck('id')->map(fn ($id) => (int) $id)->all();
        $hasTypedBreakdown = ! empty($fixedTypeIds) && ! empty($variableTypeIds);

        $retirementDate = $member->retirement_date ? Carbon::parse($member->retirement_date) : null;
        $retirementYm = $retirementDate ? (($retirementDate->year * 100) + $retirementDate->month) : null;
        $joinYm = $joinDate ? (($joinDate->year * 100) + $joinDate->month) : null;

        // نبدأ المصفوفة إما من تاريخ تأسيس الصندوق أو تاريخ اشتراك العضو أو أول اشتراك مسجل فعلياً
        $startYear = min($fundStartYear, $memberStartYear, $earliestSubYear);
        $currentYear = (int) date('Y');
        $currentMonth = (int) date('n');

        // جلب إجازات العضو بدون مرتب المعتمدة وربطها بالسنة والشهر
        $leavesByYearMonth = [];
        if (Schema::hasTable('member_unpaid_leaves')) {
            $unpaidLeaves = DB::table('member_unpaid_leaves')
                ->where('member_id', $member->id)
                ->select([
                    'id',
                    'leave_type',
                    'start_date',
                    'end_date',
                    'payment_status',
                    'paid_amount',
                    'remaining_amount',
                    'monthly_subscription_amount',
                ])
                ->get();

            foreach ($unpaidLeaves as $leave) {
                if (! $leave->start_date || ! $leave->end_date) {
                    continue;
                }
                $start = Carbon::parse($leave->start_date)->startOfMonth();
                $end = Carbon::parse($leave->end_date)->endOfMonth();
                $cursor = $start->copy();
                while ($cursor->lessThanOrEqualTo($end)) {
                    $ly = (int) $cursor->year;
                    $lm = (int) $cursor->month;
                    $leavesByYearMonth[$ly][$lm] = $leave;
                    $cursor->addMonth();
                }
            }
        }

        // جلب التدرج التاريخي للأجور
        $salaries = $member->salaries()
            ->orderByRaw('COALESCE(effective_from, effective_date) asc')
            ->orderBy('id', 'asc')
            ->get();

        // بناء الخط الزمني المالي (Career Milestones Timeline)
        $careerTimeline = [];
        $prevSalary = null;
        foreach ($salaries as $sal) {
            $effDate = $sal->effective_from ?? $sal->effective_date ?? $sal->created_at;
            $effCarbon = Carbon::parse($effDate);
            $currAmount = (float) $sal->basic_salary;
            $growthDiff = $prevSalary !== null ? ($currAmount - $prevSalary) : 0;
            $growthPct = ($prevSalary !== null && $prevSalary > 0) ? round(($growthDiff / $prevSalary) * 100, 1) : 0;

            $careerTimeline[] = [
                'id' => $sal->id,
                'date' => $effCarbon->format('Y-m-d'),
                'year' => $effCarbon->year,
                'title' => $sal->title ?: ($sal->notes ?: 'تعديل أجر وظيفي'),
                'basic_salary' => $currAmount,
                'growth_diff' => $growthDiff,
                'growth_pct' => $growthPct,
                'reason' => $sal->reason ?: ($sal->notes ?: 'قرار ترقية / علاوة دورية'),
                'notes' => $sal->notes,
            ];
            $prevSalary = $currAmount;
        }

        // بناء المصفوفة السنوية (Heatmap Matrix) وإحصائيات كل سنة
        $heatmapMatrix = [];
        $yearlySummaries = [];
        $decades = [];

        $totalPaidMonthsAll = 0;
        $totalMissingMonthsAll = 0;
        $totalContributionsAll = 0.0;
        $totalPaidAmountAll = 0.0;

        for ($y = $currentYear; $y >= $startYear; $y--) {
            // تصنيف العقود
            $decadeKey = match (true) {
                $y >= 2020 => '2020 - 2026 (العقد الحالي)',
                $y >= 2010 => '2010 - 2019 (عقد الثورة واللوائح الحديثة)',
                $y >= 2000 => '2000 - 2009 (عقد الألفينات)',
                default => '1994 - 1999 (عقد التأسيس)',
            };
            if (! in_array($decadeKey, $decades)) {
                $decades[] = $decadeKey;
            }

            // استنتاج الأجر الأساسي الساري في تلك السنة
            $activeSalaryForYear = 0.0;
            foreach ($careerTimeline as $mStone) {
                if ($mStone['year'] <= $y) {
                    $activeSalaryForYear = (float) $mStone['basic_salary'];
                }
            }
            if ($activeSalaryForYear <= 0 && ! empty($subsByYearMonth[$y])) {
                foreach ($subsByYearMonth[$y] as $mSubsList) {
                    foreach ($mSubsList as $sRow) {
                        if ((float) ($sRow->basic_salary ?? 0) > 0) {
                            $activeSalaryForYear = (float) $sRow->basic_salary;
                        }
                    }
                }
            }
            if ($activeSalaryForYear <= 0 && (! $joinDate || $y >= $memberStartYear)) {
                $activeSalaryForYear = (float) $member->basic_salary;
            }

            $yearTotal = 0.0;
            $yearPaid = 0.0;
            $yearUnpaid = 0.0;
            $paidCount = 0;
            $missingCount = 0;
            $unpaidCount = 0;
            $activeMonthsCount = 0;

            $monthsData = [];

            for ($m = 1; $m <= 12; $m++) {
                $ym = ($y * 100) + $m;
                $isFuture = ($y > $currentYear) || ($y === $currentYear && $m > $currentMonth);
                $isPostRetirement = ($retirementYm !== null && $ym > $retirementYm && ! $isFuture);
                $hasEarlierRecordedSub = ($earliestSubYm !== null && $ym >= $earliestSubYm);
                $isPreService = ($joinYm !== null && $ym < $joinYm && ! $hasEarlierRecordedSub);
                $monthSubs = $subsByYearMonth[$y][$m] ?? [];
                $leaveRecord = $leavesByYearMonth[$y][$m] ?? null;

                if ($isFuture && empty($monthSubs)) {
                    $monthsData[$m] = [
                        'status' => 'future',
                        'label' => 'شهر قادم لم يحل استحقاقه بعد',
                        'badge' => 'bg-light text-muted border',
                        'icon' => 'far fa-clock',
                        'amount' => 0,
                        'is_paid' => false,
                        'subs' => [],
                    ];
                } elseif ($isPostRetirement && empty($monthSubs) && ! $leaveRecord) {
                    $monthsData[$m] = [
                        'status' => 'post_retirement',
                        'label' => 'فترة تالية لتاريخ التقاعد ('.($retirementDate ? $retirementDate->format('Y-m-d') : '').')',
                        'badge' => 'bg-secondary bg-opacity-10 text-muted border',
                        'icon' => 'fas fa-user-clock',
                        'amount' => 0,
                        'is_paid' => false,
                        'subs' => [],
                    ];
                } elseif ($isPreService && empty($monthSubs) && ! $leaveRecord) {
                    $monthsData[$m] = [
                        'status' => 'pre_service',
                        'label' => 'فترة سابقة لتاريخ اشتراك العضو بالصندوق',
                        'badge' => 'bg-secondary bg-opacity-10 text-muted border border-dashed',
                        'icon' => 'fas fa-minus',
                        'amount' => 0,
                        'is_paid' => false,
                        'subs' => [],
                    ];
                } else {
                    $activeMonthsCount++;

                    if (empty($monthSubs)) {
                        if ($leaveRecord) {
                            $leaveSubAmount = (float) ($leaveRecord->monthly_subscription_amount ?? 0);
                            $yearTotal += $leaveSubAmount;
                            $totalContributionsAll += $leaveSubAmount;

                            if ($leaveRecord->payment_status === 'paid') {
                                $paidCount++;
                                $totalPaidMonthsAll++;
                                $yearPaid += $leaveSubAmount;
                                $totalPaidAmountAll += $leaveSubAmount;

                                $monthsData[$m] = [
                                    'status' => 'unpaid_leave_paid',
                                    'label' => "شهر {$m}/{$y}: إجازة بدون مرتب ({$leaveRecord->leave_type}) - مسددة بالكامل",
                                    'badge' => 'bg-info text-white shadow-sm',
                                    'icon' => 'fas fa-plane-departure',
                                    'amount' => $leaveSubAmount,
                                    'is_paid' => true,
                                    'subs' => [],
                                ];
                            } else {
                                $unpaidCount++;
                                $yearUnpaid += $leaveSubAmount;

                                $monthsData[$m] = [
                                    'status' => 'unpaid_leave_pending',
                                    'label' => "شهر {$m}/{$y}: إجازة بدون مرتب ({$leaveRecord->leave_type}) - اشتراك مستحق السداد (".number_format($leaveSubAmount, 2).' ج.م)',
                                    'badge' => 'bg-warning text-dark shadow-sm border border-warning',
                                    'icon' => 'fas fa-clock',
                                    'amount' => $leaveSubAmount,
                                    'is_paid' => false,
                                    'subs' => [],
                                ];
                            }
                        } else {
                            $missingCount++;
                            $totalMissingMonthsAll++;
                            $monthsData[$m] = [
                                'status' => 'missing',
                                'label' => "شهر {$m}/{$y}: اشتراك مفقود / لم يتم إدراجه",
                                'badge' => 'bg-danger text-white shadow-sm',
                                'icon' => 'fas fa-times',
                                'amount' => 0,
                                'is_paid' => false,
                                'subs' => [],
                            ];
                        }
                    } else {
                        $mAmount = array_sum(array_column($monthSubs, 'subscription_amount'));
                        $allPaid = collect($monthSubs)->every(fn ($s) => (bool) $s->is_paid);
                        $hasPaid = collect($monthSubs)->contains(fn ($s) => (bool) $s->is_paid);

                        $hasFixed = $hasTypedBreakdown && collect($monthSubs)->contains(fn ($s) => in_array((int) ($s->subscription_type_id ?? 0), $fixedTypeIds, true));
                        $hasVariable = $hasTypedBreakdown && collect($monthSubs)->contains(fn ($s) => in_array((int) ($s->subscription_type_id ?? 0), $variableTypeIds, true));
                        $typeSuffix = '';
                        if ($hasTypedBreakdown) {
                            if ($hasFixed && $hasVariable) {
                                $typeSuffix = ' [شامل الثابت والمتغير]';
                            } elseif ($hasFixed) {
                                $typeSuffix = ' [ثابت فقط - ينقصه المتغير]';
                            } elseif ($hasVariable) {
                                $typeSuffix = ' [متغير فقط - ينقصه الثابت]';
                            }
                        }

                        $yearTotal += $mAmount;
                        $totalContributionsAll += $mAmount;

                        if ($allPaid) {
                            $paidCount++;
                            $totalPaidMonthsAll++;
                            $yearPaid += $mAmount;
                            $totalPaidAmountAll += $mAmount;

                            $monthsData[$m] = [
                                'status' => 'paid',
                                'label' => "شهر {$m}/{$y}: مسدد بالكامل (".number_format($mAmount, 2).' ج.م)'.$typeSuffix,
                                'badge' => 'bg-success text-white shadow-sm',
                                'icon' => 'fas fa-check',
                                'amount' => $mAmount,
                                'is_paid' => true,
                                'has_fixed' => $hasFixed,
                                'has_variable' => $hasVariable,
                                'paid_at' => $monthSubs[0]->paid_at ?? null,
                                'notes' => $monthSubs[0]->notes ?? null,
                                'subs' => $monthSubs,
                            ];
                        } elseif ($hasPaid) {
                            $unpaidCount++;
                            $partialPaid = (float) collect($monthSubs)->where('is_paid', 1)->sum('subscription_amount');
                            $partialUnpaid = (float) collect($monthSubs)->where('is_paid', 0)->sum('subscription_amount');
                            $yearPaid += $partialPaid;
                            $yearUnpaid += $partialUnpaid;
                            $totalPaidAmountAll += $partialPaid;

                            $monthsData[$m] = [
                                'status' => 'partial',
                                'label' => "شهر {$m}/{$y}: سداد جزئي (مسدد ".number_format($partialPaid, 2).' من '.number_format($mAmount, 2).' ج.م)'.$typeSuffix,
                                'badge' => 'bg-warning text-dark shadow-sm',
                                'icon' => 'fas fa-exclamation-triangle',
                                'amount' => $mAmount,
                                'is_paid' => false,
                                'has_fixed' => $hasFixed,
                                'has_variable' => $hasVariable,
                                'subs' => $monthSubs,
                            ];
                        } else {
                            $unpaidCount++;
                            $yearUnpaid += $mAmount;

                            $monthsData[$m] = [
                                'status' => 'unpaid',
                                'label' => "شهر {$m}/{$y}: غير مسدد ومستحق (".number_format($mAmount, 2).' ج.م)'.$typeSuffix,
                                'badge' => 'bg-danger bg-opacity-75 text-white shadow-sm',
                                'icon' => 'fas fa-hourglass-half',
                                'amount' => $mAmount,
                                'is_paid' => false,
                                'has_fixed' => $hasFixed,
                                'has_variable' => $hasVariable,
                                'subs' => $monthSubs,
                            ];
                        }
                    }
                }
            }

            $heatmapMatrix[$y] = $monthsData;

            $completionRate = $activeMonthsCount > 0 ? round(($paidCount / $activeMonthsCount) * 100, 1) : 0;

            $yearlySummaries[$y] = [
                'year' => $y,
                'decade' => $decadeKey,
                'active_basic_salary' => $activeSalaryForYear,
                'total_amount' => $yearTotal,
                'paid_amount' => $yearPaid,
                'unpaid_amount' => $yearUnpaid,
                'paid_months' => $paidCount,
                'missing_months' => $missingCount,
                'unpaid_months' => $unpaidCount,
                'active_months' => $activeMonthsCount,
                'completion_rate' => $completionRate,
            ];
        }

        return [
            'heatmapMatrix' => $heatmapMatrix,
            'yearlySummaries' => $yearlySummaries,
            'careerTimeline' => $careerTimeline,
            'decades' => $decades,
            'startYear' => $startYear,
            'currentYear' => $currentYear,
            'totalPaidMonths' => $totalPaidMonthsAll,
            'totalMissingMonths' => $totalMissingMonthsAll,
            'totalContributionsAll' => $totalContributionsAll,
            'totalPaidAmountAll' => $totalPaidAmountAll,
            'totalUnpaidAmountAll' => max(0, round($totalContributionsAll - $totalPaidAmountAll, 2)),
        ];
    }
}
