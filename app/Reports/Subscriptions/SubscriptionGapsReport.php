<?php

namespace App\Reports\Subscriptions;

use App\Models\Member;
use App\Models\MemberUnpaidLeave;
use App\Models\MonthlySubscription;
use App\Reports\Support\AbstractReport;
use App\Reports\Support\ColumnDef;
use App\Reports\Support\FilterField;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

class SubscriptionGapsReport extends AbstractReport
{
    public static function key(): string
    {
        return 'subscriptions.gaps';
    }

    public function module(): string
    {
        return 'subscriptions';
    }

    public function title(): string
    {
        return 'فترات بلا اشتراك مسجل (الفجوات التأمينية)';
    }

    public function description(): string
    {
        return 'حصر الفترات التاريخية المنقطعة وتصنيفها بحيادية وفق السجلات المعتمدة (مغطاة بإجازة بدون مرتب مسجلة / غير مغطاة)';
    }

    public function permission(): string
    {
        return 'reports.subscriptions.gaps.view';
    }

    public function isOfficial(): bool
    {
        return false;
    }

    public function isHeavy(): bool
    {
        return true; // فحص تسلسلي زمني لفترات الاشتراكات
    }

    public function filters(): array
    {
        $currentYear = (int) date('Y');
        $years = [];
        for ($y = $currentYear; $y >= 1994; $y--) {
            $years[$y] = (string) $y;
        }

        return [
            FilterField::text('member_code', 'رقم أو كود العضو (اختياري)'),
            FilterField::select('year_from', 'من سنة', $years, '2015'),
            FilterField::select('year_to', 'إلى سنة', $years, (string) $currentYear),
            FilterField::select('gap_classification', 'تصنيف الفجوة', [
                ''          => 'كافة الفترات',
                'covered'   => 'مغطاة بإجازة بدون مرتب مسجلة',
                'uncovered' => 'غير مغطاة بإجازة مسجلة',
            ]),
        ];
    }

    public function columns(): array
    {
        return [
            ColumnDef::text('member_code', 'رقم العضوية')->width('11%'),
            ColumnDef::text('member_name', 'اسم العضو')->width('23%'),
            ColumnDef::text('from_period', 'من شهر/سنة')->width('11%'),
            ColumnDef::text('to_period', 'إلى شهر/سنة')->width('11%'),
            ColumnDef::int('months_count', 'عدد الشهور')->width('10%')->total('sum'),
            ColumnDef::status('classification', 'التصنيف التأميني')->width('16%'),
            ColumnDef::text('details', 'البيان وقرار الإجازة')->width('18%'),
        ];
    }

    public function query(array $filters): Builder
    {
        $query = Member::query()->with(['unpaidLeaves']);

        if (! empty($filters['member_code'])) {
            $code = $filters['member_code'];
            $query->where(function ($q) use ($code) {
                $q->where('code', $code)
                    ->orWhere('national_id', $code)
                    ->orWhere('id', str_replace('M-', '', $code));
            });
        }

        return $query;
    }

    public function rows(array $filters): iterable
    {
        $yearFrom = (int) ($filters['year_from'] ?? 2015);
        $yearTo = (int) ($filters['year_to'] ?? date('Y'));
        $targetClassification = $filters['gap_classification'] ?? '';

        $membersQuery = $this->query($filters);

        // إذا لم يكن هناك عضو محدد، نحدد أول 50 عضواً لتفادي تجاوز الوقت في المعاينة الفورية
        if (empty($filters['member_code'])) {
            $membersQuery->limit(50);
        }

        foreach ($membersQuery->cursor() as $m) {
            // جلب شهور وسنوات الاشتراكات المسددة للعضو
            $paidPeriods = MonthlySubscription::where('member_id', $m->id)
                ->where('is_paid', true)
                ->whereBetween('year', [$yearFrom, $yearTo])
                ->pluck('month', 'year')
                ->map(fn ($month, $year) => sprintf('%04d-%02d', $year, $month))
                ->flip()
                ->toArray();

            // فحص جدول الإجازات بدون مرتب للعضو
            $leaves = $m->unpaidLeaves;

            // بناء المتتالية الشهرية
            $startYear = max($yearFrom, $m->join_date ? (int) $m->join_date->year : $yearFrom);
            $currentGapStart = null;
            $currentGapEnd = null;
            $gapMonths = 0;

            for ($y = $startYear; $y <= $yearTo; $y++) {
                $endM = ($y === (int) date('Y')) ? (int) date('n') : 12;
                for ($mon = 1; $mon <= $endM; $mon++) {
                    $key = sprintf('%04d-%02d', $y, $mon);

                    if (! isset($paidPeriods[$key])) {
                        // الشهر غير مسدد (بداية فجوة أو استمرارها)
                        if ($currentGapStart === null) {
                            $currentGapStart = $key;
                        }
                        $currentGapEnd = $key;
                        $gapMonths++;
                    } else {
                        // انتهت الفجوة إن وجدت
                        if ($currentGapStart !== null) {
                            $gapRow = $this->formatGapRow($m, $currentGapStart, $currentGapEnd, $gapMonths, $leaves);
                            if ($this->matchesClassification($gapRow['classification'], $targetClassification)) {
                                yield $gapRow;
                            }
                            $currentGapStart = null;
                            $currentGapEnd = null;
                            $gapMonths = 0;
                        }
                    }
                }
            }

            if ($currentGapStart !== null) {
                $gapRow = $this->formatGapRow($m, $currentGapStart, $currentGapEnd, $gapMonths, $leaves);
                if ($this->matchesClassification($gapRow['classification'], $targetClassification)) {
                    yield $gapRow;
                }
            }
        }
    }

    protected function formatGapRow(Member $m, string $start, string $end, int $months, $leaves): array
    {
        $startDate = Carbon::createFromFormat('Y-m', $start)->startOfMonth();
        $endDate = Carbon::createFromFormat('Y-m', $end)->endOfMonth();

        // فحص هل تغطي إجازة بدون مرتب هذه الفترة
        $coveringLeave = $leaves->first(function (MemberUnpaidLeave $leave) use ($startDate, $endDate) {
            $lStart = Carbon::parse($leave->start_date);
            $lEnd = Carbon::parse($leave->end_date);
            return $lStart->lte($endDate) && $lEnd->gte($startDate);
        });

        $isCovered = (bool) $coveringLeave;
        $classText = $isCovered ? 'مغطاة بإجازة مسجلة' : 'غير مغطاة بإجازة';
        $details = $isCovered
            ? ($coveringLeave->decision_number ? "قرار رقم: {$coveringLeave->decision_number}" : 'إجازة خاصة بدون مرتب')
            : 'فترة انقطاع بلا مستند إجازة مسجل';

        return [
            'member_code'    => $m->code ?: "M-{$m->id}",
            'member_name'    => $m->name,
            'from_period'    => $start,
            'to_period'      => $end,
            'months_count'   => $months,
            'classification' => $classText,
            'details'        => $details,
        ];
    }

    protected function matchesClassification(string $classification, string $filter): bool
    {
        if (empty($filter)) return true;
        if ($filter === 'covered' && str_contains($classification, 'مغطاة')) return true;
        if ($filter === 'uncovered' && str_contains($classification, 'غير مغطاة')) return true;
        return false;
    }

    public function totals(array $filters): array
    {
        $totalMonths = 0;
        foreach ($this->rows($filters) as $r) {
            $totalMonths += $r['months_count'];
        }
        return ['months_count' => $totalMonths];
    }
}
