<?php

namespace App\Reports\Investments;

use App\Models\Investment;
use App\Reports\Support\AbstractReport;
use App\Reports\Support\ColumnDef;
use App\Reports\Support\FilterField;
use Carbon\Carbon;

class InvestmentMaturitiesReport extends AbstractReport
{
    public static function key(): string
    {
        return 'investments.maturities';
    }

    public function module(): string
    {
        return 'investments';
    }

    public function title(): string
    {
        return 'استحقاقات الاستثمارات والودائع القادمة';
    }

    public function description(): string
    {
        return 'جدول مواعيد استحقاق الودائع وأذون الخزانة والأوراق المالية خلال الفترة القادمة مرتبة بالأقرب تاريخاً لاتخاذ قرار التجديد أو التسييل';
    }

    public function permission(): string
    {
        return 'reports.investments.maturities.view';
    }

    public function isOfficial(): bool
    {
        return false;
    }

    public function isHeavy(): bool
    {
        return false;
    }

    public function filters(): array
    {
        return [
            FilterField::number('days_ahead', 'عدد الأيام القادمة', 90)->required(),
            FilterField::select('type', 'نوع الاستثمار', [
                '' => 'كافة الأوعية الاستثمارية',
                'bank_deposit' => 'ودائع مصرفية وشهادات ادخار',
                'treasury_bills' => 'أذونات وسندات خزانة حكومية',
                'stocks' => 'أسهم متداولة في البورصة',
                'real_estate' => 'تملك عقارات',
                'funds' => 'وثائق صناديق استثمار',
                'other' => 'استثمارات أخرى',
            ]),
        ];
    }

    public function columns(): array
    {
        return [
            ColumnDef::text('title', 'الوعاء الاستثماري')->width('22%')->align('right'),
            ColumnDef::text('type_name', 'النوع')->width('14%')->align('center'),
            ColumnDef::text('bank_name', 'البنك / الجهة')->width('16%')->align('right'),
            ColumnDef::date('maturity_date', 'تاريخ الاستحقاق')->width('12%')->align('center'),
            ColumnDef::int('days_remaining', 'الأيام المتبقية')->width('10%')->align('center'),
            ColumnDef::money('capital', 'رأس المال (ج.م)')->width('13%')->total('sum'),
            ColumnDef::money('current_value', 'القيمة الاستردادية (ج.م)')->width('13%')->total('sum'),
        ];
    }

    public function rows(array $filters): iterable
    {
        $daysAhead = (int) ($filters['days_ahead'] ?? 90);
        $type = $filters['type'] ?? null;
        $today = Carbon::today();
        $targetDate = $today->copy()->addDays($daysAhead);

        $query = Investment::with('bank')
            ->whereNotNull('maturity_date')
            ->whereDate('maturity_date', '>=', $today->format('Y-m-d'))
            ->whereDate('maturity_date', '<=', $targetDate->format('Y-m-d'));

        if ($type) {
            $query->where('type', $type);
        }

        $items = $query->orderBy('maturity_date', 'asc')->get();

        $rows = [];
        foreach ($items as $inv) {
            $matDate = Carbon::parse($inv->maturity_date);
            $diffDays = $today->diffInDays($matDate, false);

            $typeName = match ($inv->type) {
                'bank_deposit' => 'وديعة مصرفية',
                'treasury_bills' => 'أذون خزانة',
                'stocks' => 'أسهم متداولة',
                'real_estate' => 'عقارات',
                'funds' => 'صناديق استثمار',
                default => $inv->type ?? 'أخرى',
            };

            $rows[] = (object) [
                'id' => $inv->id,
                'title' => $inv->title,
                'type_name' => $typeName,
                'bank_name' => $inv->bank?->name ?: ($inv->manager_name ?: 'المركز الرئيسي'),
                'maturity_date' => $matDate->format('Y-m-d'),
                'days_remaining' => max(0, $diffDays),
                'capital' => bcadd((string) $inv->capital, '0', 2),
                'current_value' => bcadd((string) $inv->current_value, '0', 2),
            ];
        }

        return $rows;
    }
}
