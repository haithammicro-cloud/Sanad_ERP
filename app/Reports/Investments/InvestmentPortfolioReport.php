<?php

namespace App\Reports\Investments;

use App\Models\Investment;
use App\Reports\Support\AbstractReport;
use App\Reports\Support\ColumnDef;
use App\Reports\Support\FilterField;
use Illuminate\Support\Facades\DB;

class InvestmentPortfolioReport extends AbstractReport
{
    public static function key(): string
    {
        return 'investments.portfolio';
    }

    public function module(): string
    {
        return 'investments';
    }

    public function title(): string
    {
        return 'محفظة الأصول الاستثمارية والودائع';
    }

    public function description(): string
    {
        return 'بيان رسمي بمحفظة استثمارات الصندوق (ودائع، أذون خزانة، شهادات) مع بيان رأس المال والقيمة الحالية ومعدلات العائد ونسبة كل وعاء';
    }

    public function permission(): string
    {
        return 'reports.investments.portfolio.view';
    }

    public function isOfficial(): bool
    {
        return true;
    }

    public function isHeavy(): bool
    {
        return false;
    }

    public function filters(): array
    {
        return [
            FilterField::date('as_of_date', 'كما في تاريخ', date('Y-m-d'))->required(),
            FilterField::select('type', 'نوع الاستثمار', [
                '' => 'كافة الأوعية الاستثمارية',
                'bank_deposit' => 'ودائع مصرفية وشهادات ادخار',
                'treasury_bills' => 'أذونات وسندات خزانة حكومية',
                'stocks' => 'أسهم متداولة في البورصة',
                'real_estate' => 'تملك عقارات',
                'funds' => 'وثائق صناديق استثمار',
                'other' => 'استثمارات أخرى',
            ]),
            FilterField::select('status', 'الحالة', [
                '' => 'كافة الحالات',
                'active' => 'ساري ونشط',
                'matured' => 'مستحق / منتهي',
                'liquidated' => 'مسترد ومسيل',
            ]),
        ];
    }

    public function columns(): array
    {
        return [
            ColumnDef::text('title', 'الوعاء الاستثماري')->width('20%')->align('right'),
            ColumnDef::text('type_name', 'النوع')->width('14%')->align('center'),
            ColumnDef::text('bank_name', 'البنك / الجهة')->width('15%')->align('right'),
            ColumnDef::date('start_date', 'تاريخ البدء')->width('10%')->align('center'),
            ColumnDef::date('maturity_date', 'تاريخ الاستحقاق')->width('10%')->align('center'),
            ColumnDef::money('capital', 'التكلفة الاسمية (ج.م)')->width('12%')->total('sum'),
            ColumnDef::money('current_value', 'القيمة الحالية (ج.م)')->width('12%')->total('sum'),
            ColumnDef::percent('portfolio_share', 'النسبة (%)')->width('8%')->align('center'),
            ColumnDef::badge('status_label', 'الحالة')->width('9%')->align('center'),
        ];
    }

    public function rows(array $filters): iterable
    {
        $asOfDate = $filters['as_of_date'] ?? date('Y-m-d');
        $type = $filters['type'] ?? null;
        $status = $filters['status'] ?? null;

        $query = Investment::with('bank')
            ->whereDate('start_date', '<=', $asOfDate);

        if ($type) {
            $query->where('type', $type);
        }

        if ($status) {
            $query->where('status', $status);
        }

        $items = $query->orderBy('start_date', 'desc')->get();
        $totalVal = (string) $items->sum('current_value');

        $rows = [];
        foreach ($items as $inv) {
            $cap = bcadd((string) $inv->capital, '0', 2);
            $curVal = bcadd((string) $inv->current_value, '0', 2);

            $share = '0.00';
            if (bccomp($totalVal, '0', 2) > 0) {
                $share = bcdiv(bcmul($curVal, '100', 4), $totalVal, 2);
            }

            $typeName = match ($inv->type) {
                'bank_deposit' => 'وديعة مصرفية',
                'treasury_bills' => 'أذون خزانة',
                'stocks' => 'أسهم متداولة',
                'real_estate' => 'عقارات',
                'funds' => 'صناديق استثمار',
                default => $inv->type ?? 'استثمار آخر',
            };

            $statusLabel = match ($inv->status) {
                'active' => 'ساري',
                'matured' => 'مستحق',
                'liquidated' => 'مسترد',
                default => 'نشط',
            };

            $rows[] = (object) [
                'id' => $inv->id,
                'title' => $inv->title,
                'type_name' => $typeName,
                'bank_name' => $inv->bank?->name ?: ($inv->manager_name ?: 'المركز الرئيسي'),
                'start_date' => $inv->start_date?->format('Y-m-d'),
                'maturity_date' => $inv->maturity_date?->format('Y-m-d') ?: 'غير محدد',
                'capital' => $cap,
                'current_value' => $curVal,
                'portfolio_share' => $share,
                'status_label' => $statusLabel,
            ];
        }

        return $rows;
    }
}
