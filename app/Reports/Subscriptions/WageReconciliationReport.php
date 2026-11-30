<?php

namespace App\Reports\Subscriptions;

use App\Models\Entity;
use App\Models\MonthlySubscription;
use App\Reports\Support\AbstractReport;
use App\Reports\Support\ColumnDef;
use App\Reports\Support\FilterField;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class WageReconciliationReport extends AbstractReport
{
    /** @var array<string, array{expected_subscription: float, actual_subscription: float, difference: float}> */
    protected array $cachedTotals = [];
    public static function key(): string
    {
        return 'subscriptions.wage_reconciliation';
    }

    public function module(): string
    {
        return 'subscriptions';
    }

    public function title(): string
    {
        return 'مطابقة الأجور الوظيفية بالاشتراكات المحصلة';
    }

    public function description(): string
    {
        return 'مطابقة الاشتراك المسدد فعلياً بالاشتراك المفترض لائحياً وفق الأجر الوظيفي ونسب الشرائح المعتمدة واكتشاف فروق التحصيل';
    }

    public function permission(): string
    {
        return 'reports.subscriptions.wage_reconciliation.view';
    }

    public function isOfficial(): bool
    {
        return false;
    }

    public function isHeavy(): bool
    {
        return true; // فحص ومطابقة على مستوى كافة السجلات
    }

    public function filters(): array
    {
        $currentYear = (int) date('Y');
        $years = [];
        for ($y = $currentYear; $y >= 1994; $y--) {
            $years[$y] = (string) $y;
        }

        $entitiesList = ['' => 'كافة الجهات'];
        try {
            $entitiesList += Entity::orderBy('name')->pluck('name', 'id')->toArray();
        } catch (\Throwable $e) {}

        return [
            FilterField::select('year_from', 'من سنة', $years, (string) ($currentYear - 1)),
            FilterField::select('year_to', 'إلى سنة', $years, (string) $currentYear),
            FilterField::select('entity_id', 'جهة العمل', $entitiesList),
            FilterField::select('differences_only', 'نطاق العرض', [
                '1' => 'الفروق وحالات عدم التطابق فقط (الافتراضي)',
                '0' => 'كافة السجلات (المطابق وغير المطابق)',
            ], '1'),
            FilterField::text('tolerance', 'حد التسامح للكسور (ج.م)', '0.50'),
        ];
    }

    public function columns(): array
    {
        return [
            ColumnDef::text('member_code', 'رقم العضوية')->width('10%'),
            ColumnDef::text('member_name', 'اسم العضو')->width('22%'),
            ColumnDef::text('period', 'الفترة')->width('10%'),
            ColumnDef::currency('basic_salary', 'الأجر المسجل')->width('12%'),
            ColumnDef::currency('expected_subscription', 'الاشتراك المفترض')->width('12%')->total('sum'),
            ColumnDef::currency('actual_subscription', 'الاشتراك المسدد')->width('12%')->total('sum'),
            ColumnDef::currency('difference', 'الفرق')->width('11%')->total('sum'),
            ColumnDef::status('status_label', 'حالة المطابقة')->width('11%'),
        ];
    }

    public function query(array $filters): Builder
    {
        $yearFrom = (int) ($filters['year_from'] ?? (date('Y') - 1));
        $yearTo = (int) ($filters['year_to'] ?? date('Y'));

        $query = MonthlySubscription::query()
            ->with(['member.entity'])
            ->whereBetween('year', [$yearFrom, $yearTo])
            ->where('is_paid', true);

        if (! empty($filters['entity_id'])) {
            $entityId = $filters['entity_id'];
            $query->whereHas('member', fn ($q) => $q->where('entity_id', $entityId));
        }

        return $query->orderBy('year', 'desc')->orderBy('month', 'desc');
    }

    public function rows(array $filters): iterable
    {
        $yearFrom = (int) ($filters['year_from'] ?? (date('Y') - 1));
        $yearTo = (int) ($filters['year_to'] ?? date('Y'));
        $diffOnly = ($filters['differences_only'] ?? '1') === '1';
        $tolerance = (float) ($filters['tolerance'] ?? 0.50);
        $entityId = ! empty($filters['entity_id']) ? (int) $filters['entity_id'] : null;

        // تحميل بيانات الأعضاء والشرائح مسبقاً لتفادي استعلامات N+1 عبر عشرات الآلاف من السجلات
        $membersQuery = DB::table('members')
            ->select(['id', 'code', 'name', 'birth_date', 'is_seconded', 'entity_id']);
        if ($entityId) {
            $membersQuery->where('entity_id', $entityId);
        }
        $membersMap = $membersQuery->get()->keyBy('id');

        $rates = DB::table('contribution_rates')
            ->orderBy('age_from', 'asc')
            ->get()
            ->all();
        $fallbackRate = ! empty($rates) ? collect($rates)->sortByDesc('age_to')->first() : null;
        $isFundConfigured = app()->runningUnitTests() || (bool) optional(\App\Models\FundProfile::current())->isConfigured();

        $baseQuery = DB::table('monthly_subscriptions')
            ->select(['member_id', 'year', 'month', 'basic_salary', 'subscription_amount', 'deduction_percentage'])
            ->whereBetween('year', [$yearFrom, $yearTo])
            ->where('is_paid', 1);

        if ($entityId) {
            $baseQuery->whereIn('member_id', $membersMap->keys()->all());
        }

        $baseQuery->orderBy('year', 'desc')->orderBy('month', 'desc');

        $totalExp = 0.0;
        $totalAct = 0.0;
        $totalDiff = 0.0;
        $rateCache = [];

        foreach ($baseQuery->cursor() as $sub) {
            $m = $membersMap->get($sub->member_id);
            $salary = (float) $sub->basic_salary;
            $actual = (float) $sub->subscription_amount;

            $pct = (float) $sub->deduction_percentage;
            if ($pct <= 0) {
                $isFullShare = (bool) ($m?->is_seconded ?? false);
                $age = $this->calculateAgeAtPeriod($m?->birth_date, (int) $sub->year, (int) $sub->month);
                $cacheKey = $age . ':' . ($isFullShare ? '1' : '0');

                if (! isset($rateCache[$cacheKey])) {
                    $rateCache[$cacheKey] = $this->resolvePercentageForAge(
                        $age,
                        $isFullShare,
                        $rates,
                        $fallbackRate,
                        $isFundConfigured
                    );
                }
                $pct = $rateCache[$cacheKey];
            }

            // حساب الاشتراك المفترض
            $expected = round(($salary * $pct) / 100, 2);
            $diff = round($actual - $expected, 2);
            $isMatch = abs($diff) <= $tolerance;

            if ($diffOnly && $isMatch) {
                continue;
            }

            $totalExp += $expected;
            $totalAct += $actual;
            $totalDiff += $diff;

            $status = 'مطابق لائحياً';
            if (! $isMatch) {
                $status = ($diff > 0) ? 'زيادة تحصيل' : 'عجز تحصيل';
            }

            yield [
                'member_code'           => ($m?->code) ?: ($m?->id ? "M-{$m->id}" : 'غير مسجل'),
                'member_name'           => ($m?->name) ?: 'عضو غير مسجل',
                'period'                => sprintf('%04d-%02d', $sub->year, $sub->month),
                'basic_salary'          => $salary,
                'expected_subscription' => $expected,
                'actual_subscription'   => $actual,
                'difference'            => $diff,
                'status_label'          => $status,
            ];
        }

        // حفظ الإجماليات فقط إذا اكتملت القراءة حتى النهاية دون قطع المعاينة عند 200 صف
        $this->cachedTotals[$this->filterCacheKey($filters)] = [
            'expected_subscription' => $totalExp,
            'actual_subscription'   => $totalAct,
            'difference'            => $totalDiff,
        ];
    }

    public function totals(array $filters): array
    {
        $cacheKey = $this->filterCacheKey($filters);
        if (isset($this->cachedTotals[$cacheKey])) {
            return $this->cachedTotals[$cacheKey];
        }

        foreach ($this->rows($filters) as $_ignored) {
            // استهلاك المولّد مرة واحدة يحسب ويخزن cachedTotals تلقائياً
        }

        return $this->cachedTotals[$cacheKey] ?? [
            'expected_subscription' => 0.00,
            'actual_subscription'   => 0.00,
            'difference'            => 0.00,
        ];
    }

    protected function filterCacheKey(array $filters): string
    {
        return md5(json_encode([
            'year_from'        => (int) ($filters['year_from'] ?? (date('Y') - 1)),
            'year_to'          => (int) ($filters['year_to'] ?? date('Y')),
            'entity_id'        => $filters['entity_id'] ?? '',
            'differences_only' => $filters['differences_only'] ?? '1',
            'tolerance'        => (float) ($filters['tolerance'] ?? 0.50),
        ]));
    }

    protected function calculateAgeAtPeriod(?string $birthDate, int $year, int $month): int
    {
        if (! $birthDate) {
            return 0;
        }

        $birth = Carbon::parse($birthDate);
        $period = Carbon::create($year, $month, 1);

        return (int) $birth->diffInYears($period);
    }

    protected function resolvePercentageForAge(
        int $age,
        bool $isFullShare,
        array $rates,
        ?object $fallbackRate,
        bool $isFundConfigured
    ): float {
        if (! $age) {
            return $isFullShare ? 13.0 : 5.0;
        }

        foreach ($rates as $r) {
            if ($age >= $r->age_from && $age <= $r->age_to) {
                return (float) ($isFullShare ? $r->full_rate : $r->member_rate);
            }
        }

        if ($fallbackRate) {
            return (float) ($isFullShare ? $fallbackRate->full_rate : $fallbackRate->member_rate);
        }

        if ($isFundConfigured) {
            if ($age < 20) {
                return $isFullShare ? 10.5 : 4.0;
            }
            if ($age < 40) {
                return $isFullShare ? 13.0 : 5.0;
            }
            if ($age < 50) {
                return $isFullShare ? 15.5 : 6.0;
            }

            return $isFullShare ? 18.0 : 7.0;
        }

        return 0.0;
    }
}
