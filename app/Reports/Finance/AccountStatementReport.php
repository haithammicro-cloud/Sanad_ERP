<?php

namespace App\Reports\Finance;

use App\Models\Account;
use App\Reports\Support\AbstractReport;
use App\Reports\Support\ColumnDef;
use App\Reports\Support\FilterField;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class AccountStatementReport extends AbstractReport
{
    public static function key(): string
    {
        return 'finance.account_statement';
    }

    public function module(): string
    {
        return 'finance';
    }

    public function title(): string
    {
        return 'كشف حساب مالي رسمي';
    }

    public function description(): string
    {
        return 'كشف حساب محاسبي رسمي ومعتمد لحساب مالي متضمناً الرصيد الافتتاحي والحركات والرصيد المرحل وخانات التوقيع ورمز التحقق (QR)';
    }

    public function permission(): string
    {
        return 'reports.finance.account_statement.view';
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
        $accounts = ['' => '-- اختر الحساب --'];
        try {
            $accounts += Account::whereRaw('LENGTH(code) >= 2')->orderBy('code')->pluck('name', 'id')->map(function ($name, $id) {
                $acc = Account::find($id);
                return "{$acc->code} - {$name}";
            })->toArray();
        } catch (\Throwable $e) {}

        return [
            FilterField::select('account_id', 'الحساب المالي', $accounts)->required(),
            FilterField::date('date_from', 'من تاريخ', date('Y-01-01'))->required(),
            FilterField::date('date_to', 'إلى تاريخ', date('Y-m-d'))->required(),
        ];
    }

    public function columns(): array
    {
        return [
            ColumnDef::date('date', 'التاريخ')->width('12%')->align('center'),
            ColumnDef::text('entry_number', 'رقم الحركة / القيد')->width('14%')->align('center'),
            ColumnDef::text('narration', 'بيان المعاملة المالية')->width('32%')->align('right'),
            ColumnDef::money('debit', 'مدين (منه)')->width('14%')->total('sum'),
            ColumnDef::money('credit', 'دائن (له)')->width('14%')->total('sum'),
            ColumnDef::money('running_balance', 'الرصيد الصافي')->width('14%'),
        ];
    }

    public function rows(array $filters): iterable
    {
        $accountId = $filters['account_id'] ?? null;
        if (! $accountId) {
            return [];
        }

        $account = Account::find($accountId);
        if (! $account) {
            return [];
        }

        $dateFrom = $filters['date_from'] ?? date('Y-01-01');
        $dateTo = $filters['date_to'] ?? date('Y-m-d');
        $isPermanent = in_array($account->type, ['asset', 'liability', 'equity']);
        $isDebitNature = in_array($account->type, ['asset', 'expense']);

        // حساب رصيد أول المدة
        $openingQuery = DB::table('journal_entry_lines')
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_entry_lines.journal_entry_id')
            ->where('journal_entry_lines.account_id', $accountId)
            ->where('journal_entries.status', 'posted');

        if ($isPermanent) {
            $openingQuery->whereDate('journal_entries.date', '<', $dateFrom);
        } else {
            $yearStart = Carbon::parse($dateFrom)->startOfYear()->format('Y-m-d');
            if ($dateFrom > $yearStart) {
                $openingQuery->whereDate('journal_entries.date', '>=', $yearStart)
                    ->whereDate('journal_entries.date', '<', $dateFrom);
            } else {
                $openingQuery->whereRaw('1 = 0');
            }
        }

        $opening = $openingQuery->selectRaw('SUM(debit) as total_debit, SUM(credit) as total_credit')->first();
        $openDebit = (string) ($opening?->total_debit ?? '0.00');
        $openCredit = (string) ($opening?->total_credit ?? '0.00');

        $runningBalance = $isDebitNature
            ? bcsub($openDebit, $openCredit, 2)
            : bcsub($openCredit, $openDebit, 2);

        $rows = [];

        // السطر الافتتاحي
        $rows[] = (object) [
            'date' => $dateFrom,
            'entry_number' => 'افتتاحي',
            'narration' => 'الرصيد المنقول من الفترة السابقة (رصيد أول المدة)',
            'debit' => bccomp($openDebit, $openCredit, 2) > 0 ? bcsub($openDebit, $openCredit, 2) : '0.00',
            'credit' => bccomp($openCredit, $openDebit, 2) > 0 ? bcsub($openCredit, $openDebit, 2) : '0.00',
            'running_balance' => $runningBalance,
        ];

        // حركات الفترة
        $lines = DB::table('journal_entry_lines')
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_entry_lines.journal_entry_id')
            ->where('journal_entry_lines.account_id', $accountId)
            ->where('journal_entries.status', 'posted')
            ->whereDate('journal_entries.date', '>=', $dateFrom)
            ->whereDate('journal_entries.date', '<=', $dateTo)
            ->select(
                'journal_entries.date',
                'journal_entries.id as entry_id',
                'journal_entries.reference_number',
                'journal_entries.description as entry_description',
                'journal_entry_lines.memo',
                'journal_entry_lines.debit',
                'journal_entry_lines.credit'
            )
            ->orderBy('journal_entries.date')
            ->orderBy('journal_entries.id')
            ->get();

        foreach ($lines as $line) {
            $debit = (string) $line->debit;
            $credit = (string) $line->credit;

            if ($isDebitNature) {
                $runningBalance = bcadd($runningBalance, bcsub($debit, $credit, 2), 2);
            } else {
                $runningBalance = bcadd($runningBalance, bcsub($credit, $debit, 2), 2);
            }

            $entryNum = $line->reference_number ?: ('JV-' . str_pad($line->entry_id, 5, '0', STR_PAD_LEFT));
            $narration = $line->memo ?: $line->entry_description;

            $rows[] = (object) [
                'date' => $line->date,
                'entry_number' => $entryNum,
                'narration' => $narration,
                'debit' => $debit,
                'credit' => $credit,
                'running_balance' => $runningBalance,
            ];
        }

        return $rows;
    }
}
