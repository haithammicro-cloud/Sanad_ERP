<?php

namespace App\Reports\Investments;

use App\Models\Investment;
use App\Reports\Support\AbstractReport;
use App\Reports\Support\ColumnDef;
use App\Reports\Support\FilterField;
use Illuminate\Support\Facades\DB;

class AssetAllocationReport extends AbstractReport
{
    public static function key(): string
    {
        return 'investments.asset_allocation';
    }

    public function module(): string
    {
        return 'investments';
    }

    public function title(): string
    {
        return 'توزيع الأصول الاستثمارية والحدود اللائحية';
    }

    public function description(): string
    {
        return 'التحليل الهيكلي وتوزيع أصول المحفظة الاستثمارية حسب فئات الأصول والحدود القصوى المنصوص عليها بضوابط الرقابة المالية';
    }

    public function permission(): string
    {
        return 'reports.investments.asset_allocation.view';
    }

    public function isOfficial(): bool
    {
        return false;
    }

    public function isHeavy(): bool
    {
        return false;
    }

    public function view(): ?string
    {
        return 'reports.investments.asset_allocation';
    }

    public function pdfView(): ?string
    {
        return 'reports.investments.asset_allocation_pdf';
    }

    public function filters(): array
    {
        return [
            FilterField::date('as_of_date', 'كما في تاريخ', date('Y-m-d'))->required(),
        ];
    }

    public function columns(): array
    {
        return [
            ColumnDef::text('type_name', 'فئة الأصل الاستثماري')->width('28%')->align('right'),
            ColumnDef::int('count', 'عدد الأوعية')->width('14%')->align('center')->total('sum'),
            ColumnDef::money('total_capital', 'إجمالي التكلفة الاسمية (ج.م)')->width('20%')->total('sum'),
            ColumnDef::money('total_value', 'القيمة الحالية الدفترية (ج.م)')->width('22%')->total('sum'),
            ColumnDef::percent('percentage', 'الوزن النسبي (%)')->width('16%')->align('center')->total('sum'),
        ];
    }

    public function rows(array $filters): iterable
    {
        $data = $this->calculate($filters);
        return $data['rows'];
    }

    public function viewData(array $filters): array
    {
        return $this->calculate($filters);
    }

    public function calculate(array $filters): array
    {
        $asOfDate = $filters['as_of_date'] ?? date('Y-m-d');

        $groups = Investment::whereDate('start_date', '<=', $asOfDate)
            ->select(
                'type',
                DB::raw('COUNT(*) as inv_count'),
                DB::raw('SUM(capital) as sum_capital'),
                DB::raw('SUM(current_value) as sum_value')
            )
            ->groupBy('type')
            ->get();

        $totalPortfolioValue = (string) $groups->sum('sum_value');
        $totalPortfolioCapital = (string) $groups->sum('sum_capital');

        $rows = [];
        $chartLabels = [];
        $chartValues = [];

        foreach ($groups as $grp) {
            $val = (string) $grp->sum_value;
            $cap = (string) $grp->sum_capital;

            $pct = '0.00';
            if (bccomp($totalPortfolioValue, '0', 2) > 0) {
                $pct = bcdiv(bcmul($val, '100', 4), $totalPortfolioValue, 2);
            }

            $typeName = match ($grp->type) {
                'bank_deposit' => 'ودائع مصرفية وشهادات ادخار',
                'treasury_bills' => 'أذونات وسندات خزانة حكومية',
                'stocks' => 'أسهم متداولة في البورصة',
                'real_estate' => 'أصول وعقارات',
                'funds' => 'وثائق صناديق استثمار',
                default => $grp->type ?: 'أصول أخرى',
            };

            $chartLabels[] = $typeName;
            $chartValues[] = (float) $val;

            $rows[] = (object) [
                'type' => $grp->type,
                'type_name' => $typeName,
                'count' => $grp->inv_count,
                'total_capital' => $cap,
                'total_value' => $val,
                'percentage' => $pct,
            ];
        }

        return [
            'as_of_date' => $asOfDate,
            'rows' => $rows,
            'total_portfolio_value' => $totalPortfolioValue,
            'total_portfolio_capital' => $totalPortfolioCapital,
            'total_count' => $groups->sum('inv_count'),
            'chart_labels' => $chartLabels,
            'chart_values' => $chartValues,
        ];
    }
}
