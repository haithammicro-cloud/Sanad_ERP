<?php

namespace App\Reports\Finance;

use App\Models\Account;
use App\Models\AccountReportMapping;
use App\Reports\Support\AbstractReport;
use App\Reports\Support\ColumnDef;
use App\Reports\Support\FilterField;
use App\Reports\Support\ReportSnapshotManager;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class IncomeStatementReport extends AbstractReport
{
    public static function key(): string
    {
        return 'finance.income_statement';
    }

    public function module(): string
    {
        return 'finance';
    }

    public function title(): string
    {
        return 'قائمة الإيرادات والمصروفات (الحسابات الختامية)';
    }

    public function description(): string
    {
        return 'قائمة الإيرادات والمصروفات الدورية وحساب صافي الفائض أو العجز التأميني وفق المادة 15 و21 من اللائحة وقرار 548 لسنة 1994';
    }

    public function permission(): string
    {
        return 'reports.finance.income_statement.view';
    }

    public function isOfficial(): bool
    {
        return true;
    }

    public function isHeavy(): bool
    {
        return false;
    }

    public function view(): ?string
    {
        return 'reports.finance.income_statement';
    }

    public function pdfView(): ?string
    {
        return 'reports.finance.income_statement_pdf';
    }

    public function filters(): array
    {
        $currentYear = date('Y');

        return [
            FilterField::date('date_from', 'من تاريخ', "{$currentYear}-01-01")->required(),
            FilterField::date('date_to', 'إلى تاريخ', date('Y-m-d'))->required(),
            FilterField::select('compare_previous', 'مقارنة بالسنة السابقة', [
                '0' => 'بدون مقارنة',
                '1' => 'مقارنة بنفس الفترة من السنة السابقة',
            ], '0'),
            FilterField::text('period_key', 'مفتاح الفترة للتجميد', $currentYear),
        ];
    }

    public function columns(): array
    {
        return [
            ColumnDef::text('code', 'الكود')->width('12%')->align('center'),
            ColumnDef::text('title', 'البند المحاسبي')->width('40%')->align('right'),
            ColumnDef::money('current_amount', 'الفترة الحالية (ج.م)')->width('24%')->align('right'),
            ColumnDef::money('previous_amount', 'الفترة المقارنة (ج.م)')->width('24%')->align('right'),
        ];
    }

    public function rows(array $filters): iterable
    {
        $data = $this->calculate($filters);
        $rows = [];

        // أسطر الإيرادات
        $rows[] = (object) ['code' => '4', 'title' => '--- أولاً: الإيرادات التأمينية والاستثمارية ---', 'current_amount' => '', 'previous_amount' => ''];
        foreach ($data['revenues'] as $item) {
            $rows[] = (object) [
                'code' => $item['code'],
                'title' => $item['name'],
                'current_amount' => $item['current'],
                'previous_amount' => $item['previous'] ?? '0.00',
            ];
        }
        $rows[] = (object) [
            'code' => '',
            'title' => 'إجمالي الإيرادات',
            'current_amount' => $data['total_revenues_current'],
            'previous_amount' => $data['total_revenues_previous'] ?? '0.00',
        ];

        // أسطر المصروفات
        $rows[] = (object) ['code' => '5', 'title' => '--- ثانياً: المصروفات التأمينية والإدارية ---', 'current_amount' => '', 'previous_amount' => ''];
        foreach ($data['expenses'] as $item) {
            $rows[] = (object) [
                'code' => $item['code'],
                'title' => $item['name'],
                'current_amount' => $item['current'],
                'previous_amount' => $item['previous'] ?? '0.00',
            ];
        }
        $rows[] = (object) [
            'code' => '',
            'title' => 'إجمالي المصروفات',
            'current_amount' => $data['total_expenses_current'],
            'previous_amount' => $data['total_expenses_previous'] ?? '0.00',
        ];

        // صافي الفائض أو العجز
        $rows[] = (object) [
            'code' => 'NET',
            'title' => bccomp($data['net_surplus_current'], '0', 2) >= 0 ? 'صافي فائض الفترة' : 'صافي عجز الفترة',
            'current_amount' => $data['net_surplus_current'],
            'previous_amount' => $data['net_surplus_previous'] ?? '0.00',
        ];

        return $rows;
    }

    public function viewData(array $filters): array
    {
        return $this->calculate($filters);
    }

    /**
     * احتساب بيانات قائمة الإيرادات والمصروفات
     */
    public function calculate(array $filters): array
    {
        $dateFrom = $filters['date_from'] ?? date('Y-01-01');
        $dateTo = $filters['date_to'] ?? date('Y-m-d');
        $comparePrev = (bool) ($filters['compare_previous'] ?? false);
        $periodKey = $filters['period_key'] ?? Carbon::parse($dateFrom)->format('Y');
        $recompute = (bool) request('recompute', false);

        // 1. فحص التجميد والاعتماد المسبق
        $snapshot = ReportSnapshotManager::findLocked(static::key(), $periodKey, [
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'compare_previous' => $comparePrev ? '1' : '0',
        ]);

        if ($snapshot && ! $recompute) {
            $payload = $snapshot->payload;
            $payload['is_frozen'] = true;
            $payload['snapshot'] = $snapshot;
            return $payload;
        }

        // تواريخ المقارنة
        $prevDateFrom = Carbon::parse($dateFrom)->subYear()->format('Y-m-d');
        $prevDateTo = Carbon::parse($dateTo)->subYear()->format('Y-m-d');

        // جلب حسابات الإيرادات والمصروفات التشغيلية
        $accounts = Account::whereIn('type', ['revenue', 'expense'])
            ->whereRaw('LENGTH(code) >= 2')
            ->orderBy('code')
            ->get();

        // حركات الفترة الحالية للقيود المرحلة
        $currentMovements = DB::table('journal_entry_lines')
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_entry_lines.journal_entry_id')
            ->where('journal_entries.status', 'posted')
            ->whereDate('journal_entries.date', '>=', $dateFrom)
            ->whereDate('journal_entries.date', '<=', $dateTo)
            ->select(
                'journal_entry_lines.account_id',
                DB::raw('SUM(journal_entry_lines.debit) as total_debit'),
                DB::raw('SUM(journal_entry_lines.credit) as total_credit')
            )
            ->groupBy('journal_entry_lines.account_id')
            ->get()
            ->keyBy('account_id');

        // حركات الفترة السابقة (إن طُلبت المقارنة)
        $previousMovements = collect();
        if ($comparePrev) {
            $previousMovements = DB::table('journal_entry_lines')
                ->join('journal_entries', 'journal_entries.id', '=', 'journal_entry_lines.journal_entry_id')
                ->where('journal_entries.status', 'posted')
                ->whereDate('journal_entries.date', '>=', $prevDateFrom)
                ->whereDate('journal_entries.date', '<=', $prevDateTo)
                ->select(
                    'journal_entry_lines.account_id',
                    DB::raw('SUM(journal_entry_lines.debit) as total_debit'),
                    DB::raw('SUM(journal_entry_lines.credit) as total_credit')
                )
                ->groupBy('journal_entry_lines.account_id')
                ->get()
                ->keyBy('account_id');
        }

        $revenues = [];
        $expenses = [];
        $totRevCurrent = '0.00';
        $totRevPrev = '0.00';
        $totExpCurrent = '0.00';
        $totExpPrev = '0.00';

        foreach ($accounts as $acc) {
            $cur = $currentMovements[$acc->id] ?? null;
            $prev = $previousMovements[$acc->id] ?? null;

            if ($acc->type === 'revenue') {
                // إيرادات: الطبيعة دائن (Credit - Debit)
                $curAmt = bcsub((string) ($cur?->total_credit ?? 0), (string) ($cur?->total_debit ?? 0), 2);
                $prevAmt = bcsub((string) ($prev?->total_credit ?? 0), (string) ($prev?->total_debit ?? 0), 2);

                if (bccomp($curAmt, '0', 2) !== 0 || bccomp($prevAmt, '0', 2) !== 0) {
                    $revenues[] = [
                        'code' => $acc->code,
                        'name' => $acc->name,
                        'current' => $curAmt,
                        'previous' => $prevAmt,
                    ];
                    $totRevCurrent = bcadd($totRevCurrent, $curAmt, 2);
                    $totRevPrev = bcadd($totRevPrev, $prevAmt, 2);
                }
            } elseif ($acc->type === 'expense') {
                // مصروفات: الطبيعة مدين (Debit - Credit)
                $curAmt = bcsub((string) ($cur?->total_debit ?? 0), (string) ($cur?->total_credit ?? 0), 2);
                $prevAmt = bcsub((string) ($prev?->total_debit ?? 0), (string) ($prev?->total_credit ?? 0), 2);

                if (bccomp($curAmt, '0', 2) !== 0 || bccomp($prevAmt, '0', 2) !== 0) {
                    $expenses[] = [
                        'code' => $acc->code,
                        'name' => $acc->name,
                        'current' => $curAmt,
                        'previous' => $prevAmt,
                    ];
                    $totExpCurrent = bcadd($totExpCurrent, $curAmt, 2);
                    $totExpPrev = bcadd($totExpPrev, $prevAmt, 2);
                }
            }
        }

        $netSurplusCurrent = bcsub($totRevCurrent, $totExpCurrent, 2);
        $netSurplusPrev = bcsub($totRevPrev, $totExpPrev, 2);

        $variance = bcsub($netSurplusCurrent, $netSurplusPrev, 2);
        $variancePercent = '0.00';
        if (bccomp($netSurplusPrev, '0', 2) !== 0) {
            $variancePercent = bcdiv(bcmul($variance, '100', 4), $netSurplusPrev, 2);
        }

        return [
            'revenues' => $revenues,
            'expenses' => $expenses,
            'total_revenues_current' => $totRevCurrent,
            'total_revenues_previous' => $totRevPrev,
            'total_expenses_current' => $totExpCurrent,
            'total_expenses_previous' => $totExpPrev,
            'net_surplus_current' => $netSurplusCurrent,
            'net_surplus_previous' => $netSurplusPrev,
            'variance' => $variance,
            'variance_percent' => $variancePercent,
            'compare_previous' => $comparePrev,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'prev_date_from' => $prevDateFrom,
            'prev_date_to' => $prevDateTo,
            'period_key' => $periodKey,
            'is_frozen' => false,
        ];
    }
}
