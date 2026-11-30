<?php

namespace App\Reports\Subscriptions;

use App\Models\Entity;
use App\Models\Member;
use App\Models\MonthlySubscription;
use App\Reports\Support\AbstractReport;
use App\Reports\Support\ColumnDef;
use App\Reports\Support\FilterField;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class SubscriptionArrearsReport extends AbstractReport
{
    public static function key(): string
    {
        return 'subscriptions.arrears';
    }

    public function module(): string
    {
        return 'subscriptions';
    }

    public function title(): string
    {
        return 'متأخرات اشتراكات الأعضاء';
    }

    public function description(): string
    {
        return 'رصد ومتابعة متأخرات سداد الاشتراكات الشهرية وحصر عدد الشهور المنقطعة والمبالغ التقديرية المتأخرة';
    }

    public function permission(): string
    {
        return 'reports.subscriptions.arrears.view';
    }

    public function isOfficial(): bool
    {
        return false;
    }

    public function isHeavy(): bool
    {
        return true; // تقرير كثيف الحسابات على مستوى كافة الأعضاء
    }

    public function filters(): array
    {
        $entitiesList = ['' => 'كافة الجهات'];
        try {
            $entitiesList += Entity::orderBy('name')->pluck('name', 'id')->toArray();
        } catch (\Throwable $e) {}

        return [
            FilterField::date('as_of_date', 'كما في تاريخ', now()->toDateString()),
            FilterField::select('entity_id', 'جهة العمل', $entitiesList),
            FilterField::select('min_months', 'الحد الأدنى لشهور التأخير', [
                '1'  => 'شهر واحد فأكثر',
                '3'  => '3 أشهر فأكثر (ربع سنوي)',
                '6'  => '6 أشهر فأكثر (نصف سنوي)',
                '12' => '12 شهراً فأكثر (سنة فأكثر)',
            ], '3'),
        ];
    }

    public function columns(): array
    {
        return [
            ColumnDef::text('member_code', 'رقم العضوية')->width('11%'),
            ColumnDef::text('member_name', 'اسم العضو')->width('23%'),
            ColumnDef::text('entity_name', 'جهة العمل')->width('16%'),
            ColumnDef::int('unpaid_months', 'أشهر التأخير')->width('12%')->total('sum'),
            ColumnDef::text('first_unpaid_period', 'أول شهر متأخر')->width('12%'),
            ColumnDef::text('last_paid_period', 'آخر شهر مسدد')->width('12%'),
            ColumnDef::currency('estimated_amount', 'المبلغ التقديري المتأخر')->width('14%')->total('sum'),
        ];
    }

    public function query(array $filters): Builder
    {
        $query = Member::query()->with(['entity', 'salaries']);

        if (! empty($filters['entity_id'])) {
            $query->where('entity_id', $filters['entity_id']);
        }

        return $query;
    }

    public function rows(array $filters): iterable
    {
        $asOfDate = ! empty($filters['as_of_date']) ? Carbon::parse($filters['as_of_date']) : now();
        $minMonths = (int) ($filters['min_months'] ?? 3);
        $entityId = $filters['entity_id'] ?? null;
        $thresholdDate = $asOfDate->copy()->subMonths($minMonths - 1)->startOfMonth();

        // 1. استخراج معرفات الأعضاء الذين سددوا أي اشتراك في الفترة القريبة (فائقة السرعة عبر الفهرس المركب)
        $paidMemberIds = DB::table('monthly_subscriptions')
            ->where(function ($q) use ($thresholdDate, $asOfDate) {
                $q->where('year', '>', $thresholdDate->year)
                    ->orWhere(function ($sub) use ($thresholdDate) {
                        $sub->where('year', '=', $thresholdDate->year)
                            ->where('month', '>=', $thresholdDate->month);
                    });
            })
            ->where(function ($q) use ($asOfDate) {
                $q->where('year', '<', $asOfDate->year)
                    ->orWhere(function ($sub) use ($asOfDate) {
                        $sub->where('year', '=', $asOfDate->year)
                            ->where('month', '<=', $asOfDate->month);
                    });
            })
            ->where('is_paid', true)
            ->distinct()
            ->pluck('member_id')
            ->toArray();

        // 2. حصر الأعضاء غير المسددين ومطابقتهم
        $membersQuery = Member::with(['entity'])
            ->whereNotIn('id', $paidMemberIds)
            ->whereDate('join_date', '<=', $thresholdDate)
            ->where(function ($q) {
                $q->whereNull('retirement_date')->orWhere('retirement_date', '>', now());
            });

        if (! empty($entityId)) {
            $membersQuery->where('entity_id', $entityId);
        }

        $delinquentMembers = $membersQuery->get();
        if ($delinquentMembers->isEmpty()) {
            return;
        }

        $dIds = $delinquentMembers->pluck('id')->toArray();

        // 3. استخراج آخر شهر مسدد فقط لهؤلاء الأعضاء المتأخرين
        $lastPaidStats = DB::table('monthly_subscriptions')
            ->whereIn('member_id', $dIds)
            ->where('is_paid', true)
            ->select('member_id', DB::raw('MAX(year * 100 + month) as last_ym'))
            ->groupBy('member_id')
            ->pluck('last_ym', 'member_id');

        foreach ($delinquentMembers as $m) {
            $lastNum = $lastPaidStats->get($m->id);

            if (! $lastNum) {
                $joinCarbon = Carbon::parse($m->join_date);
                $startDiff = $joinCarbon->copy()->startOfMonth();
                $unpaidCount = $startDiff->diffInMonths($asOfDate->copy()->startOfMonth()) + 1;
                $firstUnpaidStr = sprintf('%04d-%02d', $joinCarbon->year, $joinCarbon->month);
                $lastPaidStr = 'لم يسدد مطلقاً';
            } else {
                $lastNumInt = (int) $lastNum;
                $lastY = intdiv($lastNumInt, 100);
                $lastM = $lastNumInt % 100;
                $nextMonth = Carbon::create($lastY, $lastM, 1)->addMonth();
                $unpaidCount = $nextMonth->diffInMonths($asOfDate->copy()->startOfMonth()) + 1;
                $firstUnpaidStr = sprintf('%04d-%02d', $nextMonth->year, $nextMonth->month);
                $lastPaidStr = sprintf('%04d-%02d', $lastY, $lastM);
            }

            if ($unpaidCount < $minMonths) {
                continue;
            }

            $salary = (float) ($m->basic_salary ?: 2000.0);
            $rate = (float) ($m->deduction_percentage ?: 6.0);
            $monthlyDeduction = round($salary * ($rate / 100), 2);
            $estimatedAmt = round($monthlyDeduction * $unpaidCount, 2);

            yield [
                'member_code'         => $m->code ?: "M-{$m->id}",
                'member_name'         => $m->name,
                'entity_name'         => $m->entity?->name ?: ($m->organization ?: 'الهيئة العامة للطرق والكباري'),
                'unpaid_months'       => $unpaidCount,
                'first_unpaid_period' => $firstUnpaidStr,
                'last_paid_period'    => $lastPaidStr,
                'estimated_amount'    => $estimatedAmt,
            ];
        }
    }

    public function totals(array $filters): array
    {
        $totalMonths = 0;
        $totalAmount = 0.00;

        foreach ($this->rows($filters) as $r) {
            $totalMonths += $r['unpaid_months'];
            $totalAmount += $r['estimated_amount'];
        }

        return [
            'unpaid_months'    => $totalMonths,
            'estimated_amount' => $totalAmount,
        ];
    }
}
