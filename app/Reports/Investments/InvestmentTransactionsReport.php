<?php

namespace App\Reports\Investments;

use App\Models\Investment;
use App\Models\JournalEntry;
use App\Reports\Support\AbstractReport;
use App\Reports\Support\ColumnDef;
use App\Reports\Support\FilterField;
use Illuminate\Support\Facades\DB;

class InvestmentTransactionsReport extends AbstractReport
{
    public static function key(): string
    {
        return 'investments.transactions';
    }

    public function module(): string
    {
        return 'investments';
    }

    public function title(): string
    {
        return 'سجل حركة المعاملات الاستثمارية';
    }

    public function description(): string
    {
        return 'بيان تاريخي تفصيلي بكافة الحركات الاستثمارية (ربط أصل، تحصيل عوائد، استرداد وتسييل، إلغاء) ومطابقتها بالقيود المحاسبية';
    }

    public function permission(): string
    {
        return 'reports.investments.transactions.view';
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
            FilterField::select('transaction_type', 'نوع الحركة', [
                '' => 'كافة الحركات',
                'purchase' => 'ربط وشراء أصل استثماري',
                'return' => 'تحصيل وإثبات عائد',
                'reversal' => 'عكس أو إلغاء حركة',
            ]),
        ];
    }

    public function columns(): array
    {
        return [
            ColumnDef::date('date', 'التاريخ')->width('12%')->align('center'),
            ColumnDef::text('investment_title', 'الوعاء الاستثماري')->width('22%')->align('right'),
            ColumnDef::badge('transaction_type_label', 'نوع الحركة')->width('14%')->align('center'),
            ColumnDef::money('amount', 'المبلغ (ج.م)')->width('14%')->total('sum'),
            ColumnDef::text('entry_number', 'رقم القيد')->width('12%')->align('center'),
            ColumnDef::text('bank_name', 'البنك / الحساب')->width('14%')->align('right'),
            ColumnDef::text('notes', 'البيان / الملاحظات')->width('12%')->align('right'),
        ];
    }

    public function rows(array $filters): iterable
    {
        $dateFrom = $filters['date_from'] ?? date('Y-01-01');
        $dateTo = $filters['date_to'] ?? date('Y-m-d');
        $txType = $filters['transaction_type'] ?? null;

        // استرجاع كافة القيود المحاسبية المرتبطة بموديل الاستثمار
        $query = DB::table('journal_entries as je')
            ->leftJoin('investments as inv', 'inv.id', '=', 'je.reference_id')
            ->leftJoin('banks as b', 'b.id', '=', 'inv.bank_id')
            ->whereIn('je.reference_type', [Investment::class, 'App\Models\Investment'])
            ->whereDate('je.date', '>=', $dateFrom)
            ->whereDate('je.date', '<=', $dateTo);

        $entries = $query->select(
            'je.id',
            'je.date',
            'je.reference_number',
            'je.description',
            'je.status',
            'je.reference_id',
            'inv.title as inv_title',
            'b.name as bank_name'
        )->orderBy('je.date', 'desc')->get();

        $rows = [];
        foreach ($entries as $je) {
            // استخراج مبلغ الحركة ونوعها من خطوط القيد
            $lines = DB::table('journal_entry_lines')->where('journal_entry_id', $je->id)->get();
            $maxDebit = (string) $lines->max('debit');

            $detectedType = 'purchase';
            $typeLabel = 'ربط وشراء أصل';

            if (str_contains($je->description, 'تحصيل عائد') || str_contains($je->description, 'إيراد')) {
                $detectedType = 'return';
                $typeLabel = 'تحصيل عائد';
            } elseif ($je->status === 'reversed' || str_contains($je->description, 'عكس') || str_contains($je->description, 'إلغاء')) {
                $detectedType = 'reversal';
                $typeLabel = 'عكس / إلغاء';
            }

            if ($txType && $txType !== $detectedType) {
                continue;
            }

            $entryNum = $je->reference_number ?: ('JV-' . str_pad($je->id, 5, '0', STR_PAD_LEFT));

            $rows[] = (object) [
                'date' => $je->date,
                'investment_title' => $je->inv_title ?: 'استثمار محذوف/مسيل',
                'transaction_type_label' => $typeLabel,
                'amount' => $maxDebit,
                'entry_number' => $entryNum,
                'bank_name' => $je->bank_name ?: 'البنك المعتمد',
                'notes' => $je->description,
            ];
        }

        return $rows;
    }
}
