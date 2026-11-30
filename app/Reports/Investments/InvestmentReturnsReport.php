<?php

namespace App\Reports\Investments;

use App\Models\Investment;
use App\Models\JournalEntry;
use App\Reports\Support\AbstractReport;
use App\Reports\Support\ColumnDef;
use App\Reports\Support\FilterField;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class InvestmentReturnsReport extends AbstractReport
{
    public static function key(): string
    {
        return 'investments.returns';
    }

    public function module(): string
    {
        return 'investments';
    }

    public function title(): string
    {
        return 'عوائد الاستثمارات المحققة والمستحقة';
    }

    public function description(): string
    {
        return 'تحليل عوائد الأصول الاستثمارية المحققة والمستحقة خلال الفترة ومتوسط الأرصدة ومعدل العائد الاسترشادي';
    }

    public function permission(): string
    {
        return 'reports.investments.returns.view';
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
            FilterField::date('date_from', 'من تاريخ', date('Y-01-01'))->required(),
            FilterField::date('date_to', 'إلى تاريخ', date('Y-m-d'))->required(),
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
            ColumnDef::text('title', 'الوعاء الاستثماري')->width('24%')->align('right'),
            ColumnDef::text('type_name', 'النوع')->width('14%')->align('center'),
            ColumnDef::money('average_balance', 'متوسط الرصيد الدفتري (ج.م)')->width('16%')->total('sum'),
            ColumnDef::money('realized_return', 'العائد المحقق (ج.م)')->width('16%')->total('sum'),
            ColumnDef::money('accrued_return', 'العائد المستحق (ج.م)')->width('16%')->total('sum'),
            ColumnDef::percent('return_rate', 'معدل العائد (%)')->width('14%')->align('center'),
        ];
    }

    public function rows(array $filters): iterable
    {
        $dateFrom = $filters['date_from'] ?? date('Y-01-01');
        $dateTo = $filters['date_to'] ?? date('Y-m-d');
        $type = $filters['type'] ?? null;

        $query = Investment::query();
        if ($type) {
            $query->where('type', $type);
        }

        $investments = $query->orderBy('start_date', 'desc')->get();

        // استرجاع العوائد المحققة عبر القيود المحاسبية المرتبطة بحساب عوائد الاستثمار 4103
        $revenueAccountId = DB::table('accounts')->where('code', '4103')->value('id');

        $realizedReturns = collect();
        if ($revenueAccountId) {
            $realizedReturns = DB::table('journal_entries as je')
                ->join('journal_entry_lines as jel', 'jel.journal_entry_id', '=', 'je.id')
                ->where('je.status', 'posted')
                ->whereIn('je.reference_type', [Investment::class, 'App\Models\Investment'])
                ->where('jel.account_id', $revenueAccountId)
                ->whereDate('je.date', '>=', $dateFrom)
                ->whereDate('je.date', '<=', $dateTo)
                ->select('je.reference_id as investment_id', DB::raw('SUM(jel.credit - jel.debit) as total_return'))
                ->groupBy('je.reference_id')
                ->get()
                ->keyBy('investment_id');
        }

        $daysInPeriod = max(1, Carbon::parse($dateFrom)->diffInDays(Carbon::parse($dateTo)) + 1);

        $rows = [];
        foreach ($investments as $inv) {
            $cap = (string) $inv->capital;
            $curVal = (string) $inv->current_value;

            // متوسط الرصيد = (رأس المال + القيمة الحالية) / 2
            $avgBal = bcdiv(bcadd($cap, $curVal, 2), '2', 2);
            if (bccomp($avgBal, '0', 2) <= 0) {
                $avgBal = $cap;
            }

            // العائد المحقق
            $realized = (string) ($realizedReturns[$inv->id]?->total_return ?? '0.00');

            // العائد المستحق التقديري = الرصيد * (معدل العائد السنوي / 100) * (الأيام / 365)
            $rate = (string) ($inv->annual_return_rate ?? '0.00');
            $annualYield = bcdiv(bcmul($avgBal, $rate, 4), '100', 4);
            $accrued = bcdiv(bcmul($annualYield, (string) $daysInPeriod, 4), '365', 2);

            // معدل العائد الفعلي = (العائد المحقق ÷ متوسط الرصيد) * 100
            $effectiveRate = '0.00';
            if (bccomp($avgBal, '0', 2) > 0 && bccomp($realized, '0', 2) > 0) {
                $effectiveRate = bcdiv(bcmul($realized, '100', 4), $avgBal, 2);
            } else {
                $effectiveRate = $rate;
            }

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
                'average_balance' => $avgBal,
                'realized_return' => $realized,
                'accrued_return' => $accrued,
                'return_rate' => $effectiveRate,
            ];
        }

        return $rows;
    }
}
