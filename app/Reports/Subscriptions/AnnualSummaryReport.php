<?php

namespace App\Reports\Subscriptions;

use App\Models\Entity;
use App\Models\MonthlySubscription;
use App\Reports\Support\AbstractReport;
use App\Reports\Support\ColumnDef;
use App\Reports\Support\FilterField;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class AnnualSummaryReport extends AbstractReport
{
    public static function key(): string
    {
        return 'subscriptions.annual_summary';
    }

    public function module(): string
    {
        return 'subscriptions';
    }

    public function title(): string
    {
        return 'الملخص السنوي لتحصيل الاشتراكات';
    }

    public function description(): string
    {
        return 'بيان شهري إجمالي لكافة متحصلات اشتراكات الأعضاء وإجمالي الأجور وعدد المشتركين على مدار 12 شهراً';
    }

    public function permission(): string
    {
        return 'reports.subscriptions.annual_summary.view';
    }

    public function isOfficial(): bool
    {
        return false;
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
            FilterField::select('year', 'السنة المالية', $years, (string) $currentYear)->rules('required|integer'),
            FilterField::select('entity_id', 'جهة العمل', $entitiesList),
        ];
    }

    public function columns(): array
    {
        return [
            ColumnDef::text('month_name', 'الشهر')->width('16%'),
            ColumnDef::int('members_count', 'عدد الأعضاء المسددين')->width('15%'),
            ColumnDef::currency('total_salaries', 'إجمالي الأجور')->width('18%')->total('sum'),
            ColumnDef::currency('total_subscriptions', 'إجمالي الاشتراكات')->width('18%')->total('sum'),
            ColumnDef::currency('other_deductions', 'استقطاعات أخرى')->width('15%')->total('sum'),
            ColumnDef::currency('grand_total', 'الإجمالي العام')->width('18%')->total('sum'),
        ];
    }

    public function query(array $filters): Builder
    {
        $year = (int) ($filters['year'] ?? date('Y'));
        return MonthlySubscription::query()->where('year', $year);
    }

    public function rows(array $filters): iterable
    {
        $year = (int) ($filters['year'] ?? date('Y'));
        $entityId = $filters['entity_id'] ?? null;

        $monthNames = [
            1 => 'يناير (01)', 2 => 'فبراير (02)', 3 => 'مارس (03)', 4 => 'أبريل (04)',
            5 => 'مايو (05)', 6 => 'يونيو (06)', 7 => 'يوليو (07)', 8 => 'أغسطس (08)',
            9 => 'سبتمبر (09)', 10 => 'أكتوبر (10)', 11 => 'نوفمبر (11)', 12 => 'ديسمبر (12)'
        ];

        $aggQuery = MonthlySubscription::query()
            ->selectRaw('month, COUNT(DISTINCT member_id) as members_count, SUM(basic_salary) as total_salaries, SUM(subscription_amount) as total_subscriptions')
            ->where('year', $year)
            ->where('is_paid', true);

        if (! empty($entityId)) {
            $aggQuery->whereHas('member', fn ($q) => $q->where('entity_id', $entityId));
        }

        $monthlyData = $aggQuery->groupBy('month')->get()->keyBy('month');

        for ($m = 1; $m <= 12; $m++) {
            $rec = $monthlyData->get($m);
            $membersCount = $rec ? (int) $rec->members_count : 0;
            $salaries = $rec ? (float) $rec->total_salaries : 0.00;
            $subscriptions = $rec ? (float) $rec->total_subscriptions : 0.00;
            $other = 0.00;
            $grand = $subscriptions + $other;

            yield [
                'month_name'          => $monthNames[$m],
                'members_count'       => $membersCount,
                'total_salaries'      => $salaries,
                'total_subscriptions' => $subscriptions,
                'other_deductions'    => $other,
                'grand_total'         => $grand,
            ];
        }
    }

    public function totals(array $filters): array
    {
        $year = (int) ($filters['year'] ?? date('Y'));
        $entityId = $filters['entity_id'] ?? null;

        $q = MonthlySubscription::query()
            ->where('year', $year)
            ->where('is_paid', true);

        if (! empty($entityId)) {
            $q->whereHas('member', fn ($q) => $q->where('entity_id', $entityId));
        }

        $salaries = (float) (clone $q)->sum('basic_salary');
        $subs = (float) (clone $q)->sum('subscription_amount');

        return [
            'total_salaries'      => $salaries,
            'total_subscriptions' => $subs,
            'other_deductions'    => 0.00,
            'grand_total'         => $subs,
        ];
    }
}
