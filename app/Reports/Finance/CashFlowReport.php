<?php

namespace App\Reports\Finance;

use App\Models\Account;
use App\Reports\Support\AbstractReport;
use App\Reports\Support\ColumnDef;
use App\Reports\Support\FilterField;
use Illuminate\Support\Facades\DB;

class CashFlowReport extends AbstractReport
{
    public static function key(): string
    {
        return 'finance.cash_flow';
    }

    public function module(): string
    {
        return 'finance';
    }

    public function title(): string
    {
        return 'قائمة التدفقات النقدية (الطريقة المباشرة)';
    }

    public function description(): string
    {
        return 'بيان التدفقات النقدية الداخلة والخارجة من الأنشطة التشغيلية والاستثمارية والتمويلية ورصيد النقدية وما في حكمها';
    }

    public function permission(): string
    {
        return 'reports.finance.cash_flow.view';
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
            FilterField::date('date_from', 'من تاريخ', date('Y-01-01'))->required(),
            FilterField::date('date_to', 'إلى تاريخ', date('Y-m-d'))->required(),
        ];
    }

    public function columns(): array
    {
        return [
            ColumnDef::text('section', 'النشاط / التصنيف')->width('25%')->align('right'),
            ColumnDef::text('title', 'بيان التدفق النقدي')->width('35%')->align('right'),
            ColumnDef::money('inflow', 'المقبوضات (تدفق داخل)')->width('14%')->total('sum'),
            ColumnDef::money('outflow', 'المدفوعات (تدفق خارج)')->width('14%')->total('sum'),
            ColumnDef::money('net_flow', 'صافي التدفق (ج.م)')->width('12%')->total('sum'),
        ];
    }

    public function rows(array $filters): iterable
    {
        $dateFrom = $filters['date_from'] ?? date('Y-01-01');
        $dateTo = $filters['date_to'] ?? date('Y-m-d');

        // الحسابات النقدية وحسابات البنوك
        $cashAccountIds = Account::where(function ($q) {
            $q->where('code', 'like', '1101%')->orWhere('code', 'like', '1102%');
        })->pluck('id')->toArray();

        if (empty($cashAccountIds)) {
            return [];
        }

        // رصيد النقدية وما في حكمها أول المدة
        $openQuery = DB::table('journal_entry_lines')
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_entry_lines.journal_entry_id')
            ->whereIn('journal_entry_lines.account_id', $cashAccountIds)
            ->where('journal_entries.status', 'posted')
            ->whereDate('journal_entries.date', '<', $dateFrom)
            ->selectRaw('SUM(debit) as deb, SUM(credit) as crd')
            ->first();

        $openCash = bcsub((string) ($openQuery?->deb ?? 0), (string) ($openQuery?->crd ?? 0), 2);

        // جلب قيود الفترة التي أثرت على حسابات النقدية والبنوك
        $cashLines = DB::table('journal_entry_lines as cl')
            ->join('journal_entries as je', 'je.id', '=', 'cl.journal_entry_id')
            ->whereIn('cl.account_id', $cashAccountIds)
            ->where('je.status', 'posted')
            ->whereDate('je.date', '>=', $dateFrom)
            ->whereDate('je.date', '<=', $dateTo)
            ->select('cl.journal_entry_id', 'cl.debit as cash_deb', 'cl.credit as cash_crd')
            ->get();

        $entryIds = $cashLines->pluck('journal_entry_id')->unique();

        // جلب أطراف القيود المقابلة لمعرفة طبيعة التدفق
        $contraLines = DB::table('journal_entry_lines as contra')
            ->join('accounts as a', 'a.id', '=', 'contra.account_id')
            ->whereIn('contra.journal_entry_id', $entryIds)
            ->whereNotIn('contra.account_id', $cashAccountIds)
            ->select(
                'contra.journal_entry_id',
                'a.code',
                'a.type',
                'contra.debit',
                'contra.credit'
            )
            ->get()
            ->groupBy('journal_entry_id');

        $operatingInflow = '0.00';
        $operatingOutflow = '0.00';
        $investingInflow = '0.00';
        $investingOutflow = '0.00';
        $financingInflow = '0.00';
        $financingOutflow = '0.00';

        foreach ($cashLines as $cl) {
            $contras = $contraLines[$cl->journal_entry_id] ?? collect();
            $cashDeb = (string) $cl->cash_deb;
            $cashCrd = (string) $cl->cash_crd;

            // تحديد النشاط من الطرف المقابل
            $isInvesting = $contras->contains(fn ($c) => str_starts_with($c->code, '12'));
            $isFinancing = $contras->contains(fn ($c) => str_starts_with($c->code, '3'));

            if (bccomp($cashDeb, '0', 2) > 0) {
                // تدفق نقدي داخل
                if ($isInvesting) {
                    $investingInflow = bcadd($investingInflow, $cashDeb, 2);
                } elseif ($isFinancing) {
                    $financingInflow = bcadd($financingInflow, $cashDeb, 2);
                } else {
                    $operatingInflow = bcadd($operatingInflow, $cashDeb, 2);
                }
            }

            if (bccomp($cashCrd, '0', 2) > 0) {
                // تدفق نقدي خارج
                if ($isInvesting) {
                    $investingOutflow = bcadd($investingOutflow, $cashCrd, 2);
                } elseif ($isFinancing) {
                    $financingOutflow = bcadd($financingOutflow, $cashCrd, 2);
                } else {
                    $operatingOutflow = bcadd($operatingOutflow, $cashCrd, 2);
                }
            }
        }

        $netOperating = bcsub($operatingInflow, $operatingOutflow, 2);
        $netInvesting = bcsub($investingInflow, $investingOutflow, 2);
        $netFinancing = bcsub($financingInflow, $financingOutflow, 2);
        $netTotalCashFlow = bcadd(bcadd($netOperating, $netInvesting, 2), $netFinancing, 2);
        $closingCash = bcadd($openCash, $netTotalCashFlow, 2);

        $rows = [];

        // رصيد أول المدة
        $rows[] = (object) [
            'section' => 'رصيد النقدية',
            'title' => 'رصيد النقدية وما في حكمها في بداية الفترة',
            'inflow' => bccomp($openCash, '0', 2) > 0 ? $openCash : '0.00',
            'outflow' => bccomp($openCash, '0', 2) < 0 ? abs($openCash) : '0.00',
            'net_flow' => $openCash,
        ];

        // 1. الأنشطة التشغيلية
        $rows[] = (object) [
            'section' => 'أنشطة تشغيلية',
            'title' => 'التدفقات النقدية من الأنشطة التشغيلية (اشتراكات، مزايا، قروض، مصاريف)',
            'inflow' => $operatingInflow,
            'outflow' => $operatingOutflow,
            'net_flow' => $netOperating,
        ];

        // 2. الأنشطة الاستثمارية
        $rows[] = (object) [
            'section' => 'أنشطة استثمارية',
            'title' => 'التدفقات النقدية من الأنشطة الاستثمارية (شراء/استرداد ودائع وسندات وعوائد)',
            'inflow' => $investingInflow,
            'outflow' => $investingOutflow,
            'net_flow' => $netInvesting,
        ];

        // 3. الأنشطة التمويلية
        $rows[] = (object) [
            'section' => 'أنشطة تمويلية',
            'title' => 'التدفقات النقدية من الأنشطة التمويلية والاحتياطيات',
            'inflow' => $financingInflow,
            'outflow' => $financingOutflow,
            'net_flow' => $netFinancing,
        ];

        // صافي التغير في النقدية
        $rows[] = (object) [
            'section' => 'صافي التغير',
            'title' => 'صافي الزيادة / (النقص) في النقدية وما في حكمها خلال الفترة',
            'inflow' => bcadd(bcadd($operatingInflow, $investingInflow, 2), $financingInflow, 2),
            'outflow' => bcadd(bcadd($operatingOutflow, $investingOutflow, 2), $financingOutflow, 2),
            'net_flow' => $netTotalCashFlow,
        ];

        // رصيد آخر المدة
        $rows[] = (object) [
            'section' => 'رصيد النقدية',
            'title' => 'رصيد النقدية وما في حكمها في نهاية الفترة',
            'inflow' => bccomp($closingCash, '0', 2) > 0 ? $closingCash : '0.00',
            'outflow' => bccomp($closingCash, '0', 2) < 0 ? abs($closingCash) : '0.00',
            'net_flow' => $closingCash,
        ];

        return $rows;
    }
}
