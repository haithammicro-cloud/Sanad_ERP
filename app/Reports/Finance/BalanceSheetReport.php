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

class BalanceSheetReport extends AbstractReport
{
    public static function key(): string
    {
        return 'finance.balance_sheet';
    }

    public function module(): string
    {
        return 'finance';
    }

    public function title(): string
    {
        return 'الميزانية العمومية (قائمة المركز المالي)';
    }

    public function description(): string
    {
        return 'قائمة المركز المالي والميزانية العمومية للصندوق مع فحص اتزان معادلة الميزانية (الأصول = الخصوم + حقوق الملكية) ودعم التجميد';
    }

    public function permission(): string
    {
        return 'reports.finance.balance_sheet.view';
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
        return 'reports.finance.balance_sheet';
    }

    public function pdfView(): ?string
    {
        return 'reports.finance.balance_sheet_pdf';
    }

    public function filters(): array
    {
        $currentYear = date('Y');

        return [
            FilterField::date('as_of_date', 'كما في تاريخ', date('Y-m-d'))->required(),
            FilterField::date('compare_date', 'تاريخ المقارنة (اختياري)', ($currentYear - 1) . '-12-31'),
            FilterField::text('period_key', 'مفتاح الفترة للتجميد', $currentYear),
        ];
    }

    public function columns(): array
    {
        return [
            ColumnDef::text('code', 'الكود')->width('12%')->align('center'),
            ColumnDef::text('title', 'البند المحاسبي')->width('48%')->align('right'),
            ColumnDef::money('current_amount', 'الرصيد الحالي (ج.م)')->width('20%')->align('right'),
            ColumnDef::money('previous_amount', 'رصيد المقارنة (ج.م)')->width('20%')->align('right'),
        ];
    }

    public function rows(array $filters): iterable
    {
        $data = $this->calculate($filters);
        $rows = [];

        // 1. الأصول
        $rows[] = (object) ['code' => '1', 'title' => '=== أولاً: الأصـــــول ===', 'current_amount' => '', 'previous_amount' => ''];
        $rows[] = (object) ['code' => '11', 'title' => '--- أصول متداولة ---', 'current_amount' => '', 'previous_amount' => ''];
        foreach ($data['current_assets'] as $item) {
            $rows[] = (object) [
                'code' => $item['code'],
                'title' => $item['name'],
                'current_amount' => $item['current'],
                'previous_amount' => $item['previous'] ?? '0.00',
            ];
        }
        $rows[] = (object) ['code' => '12', 'title' => '--- أصول غير متداولة واستثمارات ---', 'current_amount' => '', 'previous_amount' => ''];
        foreach ($data['non_current_assets'] as $item) {
            $rows[] = (object) [
                'code' => $item['code'],
                'title' => $item['name'],
                'current_amount' => $item['current'],
                'previous_amount' => $item['previous'] ?? '0.00',
            ];
        }
        $rows[] = (object) [
            'code' => 'TOTAL_ASSETS',
            'title' => 'إجمالي الأصول',
            'current_amount' => $data['total_assets_current'],
            'previous_amount' => $data['total_assets_previous'] ?? '0.00',
        ];

        // 2. الخصوم وحقوق الملكية
        $rows[] = (object) ['code' => '2_3', 'title' => '=== ثانياً: الخصوم وحقوق الملكية ===', 'current_amount' => '', 'previous_amount' => ''];
        $rows[] = (object) ['code' => '21', 'title' => '--- خصوم متداولة ---', 'current_amount' => '', 'previous_amount' => ''];
        foreach ($data['current_liabilities'] as $item) {
            $rows[] = (object) [
                'code' => $item['code'],
                'title' => $item['name'],
                'current_amount' => $item['current'],
                'previous_amount' => $item['previous'] ?? '0.00',
            ];
        }
        $rows[] = (object) ['code' => '22', 'title' => '--- خصوم طويلة الأجل والتزامات ---', 'current_amount' => '', 'previous_amount' => ''];
        foreach ($data['long_term_liabilities'] as $item) {
            $rows[] = (object) [
                'code' => $item['code'],
                'title' => $item['name'],
                'current_amount' => $item['current'],
                'previous_amount' => $item['previous'] ?? '0.00',
            ];
        }
        $rows[] = (object) ['code' => '31', 'title' => '--- حقوق الملكية والاحتياطيات ---', 'current_amount' => '', 'previous_amount' => ''];
        foreach ($data['equity_items'] as $item) {
            $rows[] = (object) [
                'code' => $item['code'],
                'title' => $item['name'],
                'current_amount' => $item['current'],
                'previous_amount' => $item['previous'] ?? '0.00',
            ];
        }
        $rows[] = (object) [
            'code' => 'PERIOD_SURPLUS',
            'title' => 'فائض / عجز النشاط للفترة الحالية',
            'current_amount' => $data['period_surplus_current'],
            'previous_amount' => $data['period_surplus_previous'] ?? '0.00',
        ];
        $rows[] = (object) [
            'code' => 'TOTAL_LIAB_EQUITY',
            'title' => 'إجمالي الخصوم وحقوق الملكية',
            'current_amount' => $data['total_liab_equity_current'],
            'previous_amount' => $data['total_liab_equity_previous'] ?? '0.00',
        ];

        return $rows;
    }

    public function viewData(array $filters): array
    {
        return $this->calculate($filters);
    }

    /**
     * احتساب بنود الميزانية العمومية والتحقق من التوازن
     */
    public function calculate(array $filters): array
    {
        $asOfDate = $filters['as_of_date'] ?? date('Y-m-d');
        $compareDate = $filters['compare_date'] ?? null;
        $periodKey = $filters['period_key'] ?? Carbon::parse($asOfDate)->format('Y');
        $recompute = (bool) request('recompute', false);

        // 1. فحص التجميد والاعتماد المسبق
        $snapshot = ReportSnapshotManager::findLocked(static::key(), $periodKey, [
            'as_of_date' => $asOfDate,
            'compare_date' => $compareDate ?: '',
        ]);

        if ($snapshot && ! $recompute) {
            $payload = $snapshot->payload;
            $payload['is_frozen'] = true;
            $payload['snapshot'] = $snapshot;
            return $payload;
        }

        // 2. استرجاع أرصدة الحسابات الدائمة حتى تاريخ التقرير (القيود المرحلة فقط)
        $currentBalances = DB::table('journal_entry_lines')
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_entry_lines.journal_entry_id')
            ->where('journal_entries.status', 'posted')
            ->whereDate('journal_entries.date', '<=', $asOfDate)
            ->select(
                'journal_entry_lines.account_id',
                DB::raw('SUM(journal_entry_lines.debit) as total_debit'),
                DB::raw('SUM(journal_entry_lines.credit) as total_credit')
            )
            ->groupBy('journal_entry_lines.account_id')
            ->get()
            ->keyBy('account_id');

        $compareBalances = collect();
        if ($compareDate) {
            $compareBalances = DB::table('journal_entry_lines')
                ->join('journal_entries', 'journal_entries.id', '=', 'journal_entry_lines.journal_entry_id')
                ->where('journal_entries.status', 'posted')
                ->whereDate('journal_entries.date', '<=', $compareDate)
                ->select(
                    'journal_entry_lines.account_id',
                    DB::raw('SUM(journal_entry_lines.debit) as total_debit'),
                    DB::raw('SUM(journal_entry_lines.credit) as total_credit')
                )
                ->groupBy('journal_entry_lines.account_id')
                ->get()
                ->keyBy('account_id');
        }

        // جلب جدول الربط والتصنيف
        $mappings = AccountReportMapping::where('statement', 'balance_sheet')
            ->with('account')
            ->orderBy('display_order')
            ->get();

        $currentAssets = [];
        $nonCurrentAssets = [];
        $currentLiabilities = [];
        $longTermLiabilities = [];
        $equityItems = [];

        $totCurAssets = '0.00';
        $totNonCurAssets = '0.00';
        $totCurLiab = '0.00';
        $totLongLiab = '0.00';
        $totEquity = '0.00';

        $totCurAssetsPrev = '0.00';
        $totNonCurAssetsPrev = '0.00';
        $totCurLiabPrev = '0.00';
        $totLongLiabPrev = '0.00';
        $totEquityPrev = '0.00';

        foreach ($mappings as $map) {
            $acc = $map->account;
            if (! $acc || strlen($acc->code) <= 2) {
                // إظهار الحسابات التشغيلية فقط لتجنب التكرار المزدوج مع الحسابات الرئيسية
                continue;
            }

            $curBal = $currentBalances[$acc->id] ?? null;
            $cmpBal = $compareBalances[$acc->id] ?? null;

            $curDebit = (string) ($curBal?->total_debit ?? 0);
            $curCredit = (string) ($curBal?->total_credit ?? 0);
            $cmpDebit = (string) ($cmpBal?->total_debit ?? 0);
            $cmpCredit = (string) ($cmpBal?->total_credit ?? 0);

            // طبيعة الأصول مدين (Debit - Credit)
            // طبيعة الخصوم وحقوق الملكية دائن (Credit - Debit)
            if ($acc->type === 'asset') {
                $curNet = bcsub($curDebit, $curCredit, 2);
                $cmpNet = bcsub($cmpDebit, $cmpCredit, 2);
            } else {
                $curNet = bcsub($curCredit, $curDebit, 2);
                $cmpNet = bcsub($cmpCredit, $cmpDebit, 2);
            }

            $item = [
                'code' => $acc->code,
                'name' => $acc->name,
                'current' => $curNet,
                'previous' => $cmpNet,
            ];

            switch ($map->section) {
                case 'current_assets':
                    $currentAssets[] = $item;
                    $totCurAssets = bcadd($totCurAssets, $curNet, 2);
                    $totCurAssetsPrev = bcadd($totCurAssetsPrev, $cmpNet, 2);
                    break;
                case 'non_current_assets':
                    $nonCurrentAssets[] = $item;
                    $totNonCurAssets = bcadd($totNonCurAssets, $curNet, 2);
                    $totNonCurAssetsPrev = bcadd($totNonCurAssetsPrev, $cmpNet, 2);
                    break;
                case 'current_liabilities':
                    $currentLiabilities[] = $item;
                    $totCurLiab = bcadd($totCurLiab, $curNet, 2);
                    $totCurLiabPrev = bcadd($totCurLiabPrev, $cmpNet, 2);
                    break;
                case 'long_term_liabilities':
                    $longTermLiabilities[] = $item;
                    $totLongLiab = bcadd($totLongLiab, $curNet, 2);
                    $totLongLiabPrev = bcadd($totLongLiabPrev, $cmpNet, 2);
                    break;
                case 'equity':
                    $equityItems[] = $item;
                    $totEquity = bcadd($totEquity, $curNet, 2);
                    $totEquityPrev = bcadd($totEquityPrev, $cmpNet, 2);
                    break;
            }
        }

        // إجمالي الأصول
        $totalAssetsCurrent = bcadd($totCurAssets, $totNonCurAssets, 2);
        $totalAssetsPrevious = bcadd($totCurAssetsPrev, $totNonCurAssetsPrev, 2);

        // 3. حساب فائض/عجز الفترة الجاري غير المقفل من حسابات الإيرادات والمصروفات
        // فائض الفترة = إجمالي الإيرادات (4) - إجمالي المصروفات (5) حتى تاريخ الميزانية
        $nominalCurrent = DB::table('journal_entry_lines')
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_entry_lines.journal_entry_id')
            ->join('accounts', 'accounts.id', '=', 'journal_entry_lines.account_id')
            ->where('journal_entries.status', 'posted')
            ->whereDate('journal_entries.date', '<=', $asOfDate)
            ->whereIn('accounts.type', ['revenue', 'expense'])
            ->select(
                'accounts.type',
                DB::raw('SUM(journal_entry_lines.debit) as tot_deb'),
                DB::raw('SUM(journal_entry_lines.credit) as tot_crd')
            )
            ->groupBy('accounts.type')
            ->get()
            ->keyBy('type');

        $revCurrentDeb = (string) ($nominalCurrent['revenue']?->tot_deb ?? 0);
        $revCurrentCrd = (string) ($nominalCurrent['revenue']?->tot_crd ?? 0);
        $totalRevCurrent = bcsub($revCurrentCrd, $revCurrentDeb, 2);

        $expCurrentDeb = (string) ($nominalCurrent['expense']?->tot_deb ?? 0);
        $expCurrentCrd = (string) ($nominalCurrent['expense']?->tot_crd ?? 0);
        $totalExpCurrent = bcsub($expCurrentDeb, $expCurrentCrd, 2);

        $periodSurplusCurrent = bcsub($totalRevCurrent, $totalExpCurrent, 2);

        // نفس العملية لتاريخ المقارنة
        $periodSurplusPrevious = '0.00';
        if ($compareDate) {
            $nominalPrev = DB::table('journal_entry_lines')
                ->join('journal_entries', 'journal_entries.id', '=', 'journal_entry_lines.journal_entry_id')
                ->join('accounts', 'accounts.id', '=', 'journal_entry_lines.account_id')
                ->where('journal_entries.status', 'posted')
                ->whereDate('journal_entries.date', '<=', $compareDate)
                ->whereIn('accounts.type', ['revenue', 'expense'])
                ->select(
                    'accounts.type',
                    DB::raw('SUM(journal_entry_lines.debit) as tot_deb'),
                    DB::raw('SUM(journal_entry_lines.credit) as tot_crd')
                )
                ->groupBy('accounts.type')
                ->get()
                ->keyBy('type');

            $revPrevDeb = (string) ($nominalPrev['revenue']?->tot_deb ?? 0);
            $revPrevCrd = (string) ($nominalPrev['revenue']?->tot_crd ?? 0);
            $expPrevDeb = (string) ($nominalPrev['expense']?->tot_deb ?? 0);
            $expPrevCrd = (string) ($nominalPrev['expense']?->tot_crd ?? 0);

            $periodSurplusPrevious = bcsub(bcsub($revPrevCrd, $revPrevDeb, 2), bcsub($expPrevDeb, $expPrevCrd, 2), 2);
        }

        // إجمالي الخصوم وحقوق الملكية
        // Total Liabilities & Equity = Current Liab + Long Liab + Equity + Period Surplus
        $totalLiabilitiesCurrent = bcadd($totCurLiab, $totLongLiab, 2);
        $totalLiabilitiesPrevious = bcadd($totCurLiabPrev, $totLongLiabPrev, 2);

        $totalEquityWithSurplusCurrent = bcadd($totEquity, $periodSurplusCurrent, 2);
        $totalEquityWithSurplusPrevious = bcadd($totEquityPrev, $periodSurplusPrevious, 2);

        $totalLiabEquityCurrent = bcadd($totalLiabilitiesCurrent, $totalEquityWithSurplusCurrent, 2);
        $totalLiabEquityPrevious = bcadd($totalLiabilitiesPrevious, $totalEquityWithSurplusPrevious, 2);

        // 4. فحص توازن معادلة الميزانية الصارم: الأصول == الخصوم + حقوق الملكية
        $balanceDifference = bcsub($totalAssetsCurrent, $totalLiabEquityCurrent, 2);
        $isBalanced = (bccomp($balanceDifference, '0', 2) === 0);

        return [
            'as_of_date' => $asOfDate,
            'compare_date' => $compareDate,
            'period_key' => $periodKey,
            'is_frozen' => false,
            'is_balanced' => $isBalanced,
            'difference' => $balanceDifference,

            'current_assets' => $currentAssets,
            'non_current_assets' => $nonCurrentAssets,
            'total_current_assets' => $totCurAssets,
            'total_non_current_assets' => $totNonCurAssets,
            'total_assets_current' => $totalAssetsCurrent,
            'total_assets_previous' => $totalAssetsPrevious,

            'current_liabilities' => $currentLiabilities,
            'long_term_liabilities' => $longTermLiabilities,
            'total_current_liabilities' => $totCurLiab,
            'total_long_term_liabilities' => $totLongLiab,
            'total_liabilities_current' => $totalLiabilitiesCurrent,
            'total_liabilities_previous' => $totalLiabilitiesPrevious,

            'equity_items' => $equityItems,
            'total_equity_base' => $totEquity,
            'period_surplus_current' => $periodSurplusCurrent,
            'period_surplus_previous' => $periodSurplusPrevious,
            'total_equity_current' => $totalEquityWithSurplusCurrent,

            'total_liab_equity_current' => $totalLiabEquityCurrent,
            'total_liab_equity_previous' => $totalLiabEquityPrevious,
        ];
    }
}
