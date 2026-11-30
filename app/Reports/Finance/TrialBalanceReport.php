<?php

namespace App\Reports\Finance;

use App\Models\Account;
use App\Models\FinancialPeriod;
use App\Models\JournalEntry;
use App\Models\ReportSnapshot;
use App\Reports\Support\AbstractReport;
use App\Reports\Support\ColumnDef;
use App\Reports\Support\FilterField;
use App\Reports\Support\ReportSnapshotManager;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class TrialBalanceReport extends AbstractReport
{
    public static function key(): string
    {
        return 'finance.trial_balance';
    }

    public function module(): string
    {
        return 'finance';
    }

    public function title(): string
    {
        return 'ميزان المراجعة بالأرصدة وحركات الفترة';
    }

    public function description(): string
    {
        return 'ميزان المراجعة المحاسبي العام بالأرصدة الافتتاحية وحركات الفترة والأرصدة الختامية مع فحص التوازن الصارم ودعم التجميد';
    }

    public function permission(): string
    {
        return 'reports.finance.trial_balance.view';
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
        $currentYear = date('Y');

        return [
            FilterField::date('date_from', 'من تاريخ', "{$currentYear}-01-01")->required(),
            FilterField::date('date_to', 'إلى تاريخ', date('Y-m-d'))->required(),
            FilterField::select('level', 'مستوى الحساب', [
                'all' => 'كافة المستويات',
                '1' => 'المستوى 1 (رئيسي)',
                '2' => 'المستوى 2 (عام)',
                '3' => 'المستوى 3 (أستاذ مساعد)',
                '4' => 'المستوى 4 (فرعي تفصيلي)',
            ], 'all'),
            FilterField::select('show_zero', 'الأرصدة الصفرية', [
                '0' => 'إخفاء الأرصدة الصفرية',
                '1' => 'إظهار كافة الحسابات (بما فيها الصفرية)',
            ], '0'),
            FilterField::text('period_key', 'مفتاح الفترة للتجميد', $currentYear),
        ];
    }

    public function columns(): array
    {
        return [
            ColumnDef::text('code', 'كود الحساب')->width('10%')->align('center'),
            ColumnDef::text('name', 'اسم الحساب')->width('26%')->align('right'),
            ColumnDef::money('opening_debit', 'أول المدة (مدين)')->width('11%')->total('sum'),
            ColumnDef::money('opening_credit', 'أول المدة (دائن)')->width('11%')->total('sum'),
            ColumnDef::money('period_debit', 'حركة الفترة (مدين)')->width('11%')->total('sum'),
            ColumnDef::money('period_credit', 'حركة الفترة (دائن)')->width('11%')->total('sum'),
            ColumnDef::money('closing_debit', 'آخر المدة (مدين)')->width('11%')->total('sum'),
            ColumnDef::money('closing_credit', 'آخر المدة (دائن)')->width('11%')->total('sum'),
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

    /**
     * الحسابات المحاسبية لميزان المراجعة بالأرصدة
     */
    public function calculate(array $filters): array
    {
        $dateFrom = $filters['date_from'] ?? date('Y-01-01');
        $dateTo = $filters['date_to'] ?? date('Y-m-d');
        $level = $filters['level'] ?? 'all';
        $showZero = (bool) ($filters['show_zero'] ?? false);
        $periodKey = $filters['period_key'] ?? Carbon::parse($dateFrom)->format('Y');
        $recompute = (bool) request('recompute', false);

        // 1. فحص التجميد والاعتماد المسبق
        $snapshot = ReportSnapshotManager::findLocked(static::key(), $periodKey, [
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'level' => $level,
            'show_zero' => $showZero ? '1' : '0',
        ]);

        if ($snapshot && ! $recompute) {
            $payload = $snapshot->payload;
            $payload['is_frozen'] = true;
            $payload['snapshot'] = $snapshot;
            return $payload;
        }

        // تحديد بداية السنة المالية لحساب الأرصدة الافتتاحية للحسابات الاسمية
        $yearStart = Carbon::parse($dateFrom)->startOfYear()->format('Y-m-d');

        // استرجاع الحسابات حسب المستوى المطلوب
        $accountsQuery = Account::orderBy('code');
        if ($level !== 'all') {
            $accountsQuery->whereRaw('LENGTH(code) = ?', match ($level) {
                '1' => 1,
                '2' => 2,
                '3' => 4,
                '4' => 6,
                default => 4,
            });
        }
        $accounts = $accountsQuery->get();

        // 2. تجميع حركات ما قبل الفترة (الأرصدة الافتتاحية) للقيود المرحلة فقط
        // أ. الحسابات الدائمة (الأصول، الخصوم، حقوق الملكية) = تراكمي حتى تاريخ البداية
        $openingPermanent = DB::table('journal_entry_lines')
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_entry_lines.journal_entry_id')
            ->where('journal_entries.status', 'posted')
            ->whereDate('journal_entries.date', '<', $dateFrom)
            ->select(
                'journal_entry_lines.account_id',
                DB::raw('SUM(journal_entry_lines.debit) as total_debit'),
                DB::raw('SUM(journal_entry_lines.credit) as total_credit')
            )
            ->groupBy('journal_entry_lines.account_id')
            ->get()
            ->keyBy('account_id');

        // ب. الحسابات الاسمية (الإيرادات والمصروفات) = من بداية السنة المالية فقط حتى تاريخ البداية
        $openingNominal = collect();
        if ($dateFrom > $yearStart) {
            $openingNominal = DB::table('journal_entry_lines')
                ->join('journal_entries', 'journal_entries.id', '=', 'journal_entry_lines.journal_entry_id')
                ->where('journal_entries.status', 'posted')
                ->whereDate('journal_entries.date', '>=', $yearStart)
                ->whereDate('journal_entries.date', '<', $dateFrom)
                ->select(
                    'journal_entry_lines.account_id',
                    DB::raw('SUM(journal_entry_lines.debit) as total_debit'),
                    DB::raw('SUM(journal_entry_lines.credit) as total_credit')
                )
                ->groupBy('journal_entry_lines.account_id')
                ->get()
                ->keyBy('account_id');
        }

        // 3. تجميع حركات الفترة (المدين والدائن) للقيود المرحلة فقط
        $periodMovements = DB::table('journal_entry_lines')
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

        // 4. بناء الأسطر وحساب الأرصدة
        $rows = [];
        $totOpenDebit = '0.00';
        $totOpenCredit = '0.00';
        $totPeriodDebit = '0.00';
        $totPeriodCredit = '0.00';
        $totCloseDebit = '0.00';
        $totCloseCredit = '0.00';

        foreach ($accounts as $acc) {
            $isPermanent = in_array($acc->type, ['asset', 'liability', 'equity']);
            $openData = $isPermanent ? ($openingPermanent[$acc->id] ?? null) : ($openingNominal[$acc->id] ?? null);
            $periodData = $periodMovements[$acc->id] ?? null;

            $openDebitRaw = $openData?->total_debit ?? 0;
            $openCreditRaw = $openData?->total_credit ?? 0;
            $openNet = bcsub((string) $openDebitRaw, (string) $openCreditRaw, 4);

            $openingDebit = '0.00';
            $openingCredit = '0.00';
            if (bccomp($openNet, '0', 4) > 0) {
                $openingDebit = bcadd($openNet, '0', 2);
            } elseif (bccomp($openNet, '0', 4) < 0) {
                $openingCredit = bcadd(bcmul($openNet, '-1', 4), '0', 2);
            }

            $pDebitRaw = $periodData?->total_debit ?? 0;
            $pCreditRaw = $periodData?->total_credit ?? 0;
            $periodDebit = bcadd((string) $pDebitRaw, '0', 2);
            $periodCredit = bcadd((string) $pCreditRaw, '0', 2);

            // رصيد آخر المدة = صافي أول المدة + (حركة مدين الفترة - حركة دائن الفترة)
            $periodNet = bcsub($periodDebit, $periodCredit, 4);
            $closeNet = bcadd($openNet, $periodNet, 4);

            $closingDebit = '0.00';
            $closingCredit = '0.00';
            if (bccomp($closeNet, '0', 4) > 0) {
                $closingDebit = bcadd($closeNet, '0', 2);
            } elseif (bccomp($closeNet, '0', 4) < 0) {
                $closingCredit = bcadd(bcmul($closeNet, '-1', 4), '0', 2);
            }

            // فحص الرصيد الصفري
            $isZero = (
                bccomp($openingDebit, '0', 2) === 0 &&
                bccomp($openingCredit, '0', 2) === 0 &&
                bccomp($periodDebit, '0', 2) === 0 &&
                bccomp($periodCredit, '0', 2) === 0 &&
                bccomp($closingDebit, '0', 2) === 0 &&
                bccomp($closingCredit, '0', 2) === 0
            );

            if ($isZero && ! $showZero) {
                continue;
            }

            $rows[] = (object) [
                'id' => $acc->id,
                'code' => $acc->code,
                'name' => $acc->name,
                'type' => $acc->type,
                'opening_debit' => $openingDebit,
                'opening_credit' => $openingCredit,
                'period_debit' => $periodDebit,
                'period_credit' => $periodCredit,
                'closing_debit' => $closingDebit,
                'closing_credit' => $closingCredit,
            ];

            $totOpenDebit = bcadd($totOpenDebit, $openingDebit, 2);
            $totOpenCredit = bcadd($totOpenCredit, $openingCredit, 2);
            $totPeriodDebit = bcadd($totPeriodDebit, $periodDebit, 2);
            $totPeriodCredit = bcadd($totPeriodCredit, $periodCredit, 2);
            $totCloseDebit = bcadd($totCloseDebit, $closingDebit, 2);
            $totCloseCredit = bcadd($totCloseCredit, $closingCredit, 2);
        }

        // 5. فحص التوازن الصارم
        $closingDifference = bcsub($totCloseDebit, $totCloseCredit, 2);
        $periodDifference = bcsub($totPeriodDebit, $totPeriodCredit, 2);
        $openingDifference = bcsub($totOpenDebit, $totOpenCredit, 2);

        $isBalanced = (
            bccomp($closingDifference, '0', 2) === 0 &&
            bccomp($periodDifference, '0', 2) === 0
        );

        $result = [
            'rows' => $rows,
            'is_frozen' => false,
            'is_balanced' => $isBalanced,
            'difference' => $closingDifference,
            'period_difference' => $periodDifference,
            'opening_difference' => $openingDifference,
            'totals' => [
                'opening_debit' => $totOpenDebit,
                'opening_credit' => $totOpenCredit,
                'period_debit' => $totPeriodDebit,
                'period_credit' => $totPeriodCredit,
                'closing_debit' => $totCloseDebit,
                'closing_credit' => $totCloseCredit,
            ],
            'filters' => [
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'level' => $level,
                'show_zero' => $showZero ? '1' : '0',
                'period_key' => $periodKey,
            ],
        ];

        return $result;
    }
}
