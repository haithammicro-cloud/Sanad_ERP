<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\JournalEntryLine;
use Illuminate\Http\Request;

class FinancialReportController extends Controller
{
    /**
     * 1. تقرير ميزان المراجعة (Trial Balance) بالمجاميع والأرصدة — استعلام مجمع عالي الأداء
     */
    public function trialBalance(Request $request)
    {
        $request->validate([
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
        ]);

        $startDate = $request->get('start_date', date('Y-01-01'));
        $endDate = $request->get('end_date', date('Y-m-d'));

        $data = $this->calculateTrialBalanceData($startDate, $endDate);
        $reportData = $data['reportData'];
        $grandTotal = $data['grandTotal'];

        return view('reports.trial_balance', compact('reportData', 'grandTotal', 'startDate', 'endDate'));
    }

    public function calculateTrialBalanceData(string $startDate, string $endDate): array
    {
        $accounts = Account::orderBy('code', 'asc')->get();

        // تجميع الأرصدة الافتتاحية باستعلام واحد (منع مشكلة N+1 وشمول القيود وأزواج العكس المتصفّرة XC-02)
        $preTotals = JournalEntryLine::whereHas('journalEntry', function ($q) use ($startDate) {
            $q->whereDate('date', '<', $startDate)
                ->where(function ($sub) {
                    $sub->whereNull('reference_number')
                        ->orWhere('reference_number', 'not like', 'JV-OPN%');
                });
        })
            ->selectRaw('account_id, SUM(debit) as total_debit, SUM(credit) as total_credit')
            ->groupBy('account_id')
            ->get()
            ->keyBy('account_id');

        // تجميع حركات الفترة باستعلام واحد
        $periodTotals = JournalEntryLine::whereHas('journalEntry', function ($q) use ($startDate, $endDate) {
            $q->whereDate('date', '>=', $startDate)
                ->whereDate('date', '<=', $endDate)
                ->where(function ($sub) {
                    $sub->whereNull('reference_number')
                        ->orWhere('reference_number', 'not like', 'JV-OPN%');
                });
        })
            ->selectRaw('account_id, SUM(debit) as total_debit, SUM(credit) as total_credit')
            ->groupBy('account_id')
            ->get()
            ->keyBy('account_id');

        $reportData = [];
        $grandTotal = [
            'open_debit' => 0,
            'open_credit' => 0,
            'period_debit' => 0,
            'period_credit' => 0,
            'close_debit' => 0,
            'close_credit' => 0,
        ];

        foreach ($accounts as $acc) {
            $pre = $preTotals->get($acc->id);
            $preDebit = (float) ($pre->total_debit ?? 0);
            $preCredit = (float) ($pre->total_credit ?? 0);
            $netPre = round($preDebit - $preCredit, 2);

            $openDebit = $netPre > 0 ? $netPre : 0;
            $openCredit = $netPre < 0 ? abs($netPre) : 0;

            $period = $periodTotals->get($acc->id);
            $periodDebit = round((float) ($period->total_debit ?? 0), 2);
            $periodCredit = round((float) ($period->total_credit ?? 0), 2);

            $netClose = round(($openDebit - $openCredit) + ($periodDebit - $periodCredit), 2);
            $closeDebit = $netClose > 0 ? $netClose : 0;
            $closeCredit = $netClose < 0 ? abs($netClose) : 0;

            if ($openDebit == 0 && $openCredit == 0 && $periodDebit == 0 && $periodCredit == 0 && $closeDebit == 0 && $closeCredit == 0) {
                continue;
            }

            $reportData[] = [
                'id' => $acc->id,
                'code' => $acc->code,
                'name' => $acc->name,
                'type' => $acc->type,
                'open_debit' => $openDebit,
                'open_credit' => $openCredit,
                'period_debit' => $periodDebit,
                'period_credit' => $periodCredit,
                'close_debit' => $closeDebit,
                'close_credit' => $closeCredit,
            ];

            $grandTotal['open_debit'] += $openDebit;
            $grandTotal['open_credit'] += $openCredit;
            $grandTotal['period_debit'] += $periodDebit;
            $grandTotal['period_credit'] += $periodCredit;
            $grandTotal['close_debit'] += $closeDebit;
            $grandTotal['close_credit'] += $closeCredit;
        }

        return [
            'reportData' => $reportData,
            'grandTotal' => $grandTotal,
        ];
    }

    /**
     * 2. تقرير دفتر الأستاذ العام (General Ledger)
     */
    public function generalLedger(Request $request)
    {
        $request->validate([
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'account_id' => 'nullable|exists:accounts,id',
        ]);

        $accountId = $request->get('account_id');
        $startDate = $request->get('start_date', date('Y-01-01'));
        $endDate = $request->get('end_date', date('Y-m-d'));

        $accounts = Account::orderBy('code')->get();
        $selectedAccount = $accountId ? Account::find($accountId) : $accounts->first();

        $openingBalance = 0;
        $entries = collect();

        if ($selectedAccount) {
            $preLines = JournalEntryLine::where('account_id', $selectedAccount->id)
                ->whereHas('journalEntry', fn ($q) => $q->whereDate('date', '<', $startDate))
                ->selectRaw('SUM(debit) as total_debit, SUM(credit) as total_credit')
                ->first();

            $openingBalance = round(((float) ($preLines->total_debit ?? 0)) - ((float) ($preLines->total_credit ?? 0)), 2);

            $entries = JournalEntryLine::where('account_id', $selectedAccount->id)
                ->whereHas('journalEntry', fn ($q) => $q->whereDate('date', '>=', $startDate)->whereDate('date', '<=', $endDate))
                ->with('journalEntry')
                ->join('journal_entries', 'journal_entry_lines.journal_entry_id', '=', 'journal_entries.id')
                ->orderBy('journal_entries.date', 'asc')
                ->orderBy('journal_entries.id', 'asc')
                ->select('journal_entry_lines.*')
                ->get();
        }

        return view('reports.general_ledger', compact('accounts', 'selectedAccount', 'entries', 'openingBalance', 'startDate', 'endDate'));
    }

    /**
     * 3. تقرير قائمة الإيرادات والمصروفات للصندوق (Income Statement)
     */
    public function incomeStatement(Request $request)
    {
        $request->validate([
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
        ]);

        $startDate = $request->get('start_date', date('Y-01-01'));
        $endDate = $request->get('end_date', date('Y-m-d'));

        $accounts = Account::orderBy('code', 'asc')->get();

        $periodTotals = JournalEntryLine::whereHas('journalEntry', fn ($q) => $q->whereDate('date', '>=', $startDate)->whereDate('date', '<=', $endDate))
            ->selectRaw('account_id, SUM(debit) as total_debit, SUM(credit) as total_credit')
            ->groupBy('account_id')
            ->get()
            ->keyBy('account_id');

        $revenues = [];
        $totalRevenues = 0;
        $expenses = [];
        $totalExpenses = 0;

        foreach ($accounts as $acc) {
            $period = $periodTotals->get($acc->id);
            if (! $period) {
                continue;
            }

            $debit = (float) ($period->total_debit ?? 0);
            $credit = (float) ($period->total_credit ?? 0);

            $isRevenue = ($acc->type === 'revenue') || (empty($acc->type) && str_starts_with((string) $acc->code, '4'));
            $isExpense = ($acc->type === 'expense') || (empty($acc->type) && str_starts_with((string) $acc->code, '5'));

            if ($isRevenue) {
                $amount = round($credit - $debit, 2);
                if ($amount != 0) {
                    $revenues[] = ['id' => $acc->id, 'code' => $acc->code, 'name' => $acc->name, 'amount' => $amount];
                    $totalRevenues += $amount;
                }
            } elseif ($isExpense) {
                $amount = round($debit - $credit, 2);
                if ($amount != 0) {
                    $expenses[] = ['id' => $acc->id, 'code' => $acc->code, 'name' => $acc->name, 'amount' => $amount];
                    $totalExpenses += $amount;
                }
            }
        }

        $netSurplus = round($totalRevenues - $totalExpenses, 2);

        return view('reports.income_statement', compact('revenues', 'expenses', 'totalRevenues', 'totalExpenses', 'netSurplus', 'startDate', 'endDate'));
    }

    /**
     * 4. تصدير ميزان المراجعة إلى ملف Excel (.xls) منسق
     */
    public function exportTrialBalanceExcel(Request $request)
    {
        $startDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->get('start_date')) ? $request->get('start_date') : date('Y-01-01');
        $endDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->get('end_date')) ? $request->get('end_date') : date('Y-m-d');

        $fileName = "Trial_Balance_{$startDate}_to_{$endDate}.xls";

        $data = $this->calculateTrialBalanceData($startDate, $endDate);
        $reportData = $data['reportData'];
        $grandTotal = $data['grandTotal'];

        $html = '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">';
        $html .= '<head><meta http-equiv="Content-Type" content="text/html; charset=utf-8">';
        $html .= '<!--[if gte mso 9]><xml><x:ExcelWorkbook><x:ExcelWorksheets><x:ExcelWorksheet><x:Name>ميزان المراجعة</x:Name><x:WorksheetOptions><x:DisplayRightToLeft/></x:WorksheetOptions></x:ExcelWorksheet></x:ExcelWorksheets></x:ExcelWorkbook></xml><![endif]-->';
        $html .= '<style>
            body { font-family: Tahoma, Arial, sans-serif; direction: rtl; }
            table { border-collapse: collapse; width: 100%; direction: rtl; }
            th { border: 1px solid #000; padding: 6px; text-align: center; font-weight: bold; }
            td { border: 1px solid #777; padding: 5px; text-align: center; }
            .num { mso-number-format:"\#\,\#\#0\.00"; }
            .bg-dark { background-color: #212529; color: #ffffff; }
            .bg-gray { background-color: #e9ecef; }
            .bg-open { background-color: #cfe2ff; }
            .bg-period { background-color: #d1e7dd; }
            .bg-close { background-color: #fff3cd; }
        </style></head><body>';

        $html .= '<table>';
        $html .= '<tr><th colspan="8" style="font-size:16pt; background-color:#1a4331; color:#fff; height:40px;">ميزان المراجعة بالأرصدة والمجاميع - نظام سند المالي</th></tr>';
        $html .= '<tr><th colspan="8" style="background-color:#f8f9fa;">الفترة من: '.e($startDate).' إلى تاريخ: '.e($endDate).'</th></tr>';
        $html .= '<tr>';
        $html .= '<th rowspan="2" class="bg-dark">كود الحساب</th>';
        $html .= '<th rowspan="2" class="bg-dark" style="width:250px;">اسم الحساب</th>';
        $html .= '<th colspan="2" class="bg-open">الرصيد الافتتاحي</th>';
        $html .= '<th colspan="2" class="bg-period">حركات الفترة</th>';
        $html .= '<th colspan="2" class="bg-close">الرصيد الختامي</th>';
        $html .= '</tr><tr>';
        $html .= '<th class="bg-gray">مدين</th><th class="bg-gray">دائن</th>';
        $html .= '<th class="bg-gray">مدين</th><th class="bg-gray">دائن</th>';
        $html .= '<th class="bg-gray">مدين</th><th class="bg-gray">دائن</th>';
        $html .= '</tr>';

        foreach ($reportData as $row) {
            $html .= '<tr>';
            $html .= '<td>'.e($this->sanitizeCellFormula($row['code'])).'</td>';
            $html .= '<td style="text-align:right;">'.e($this->sanitizeCellFormula($row['name'])).'</td>';
            $html .= '<td class="num">'.($row['open_debit'] > 0 ? number_format($row['open_debit'], 2, '.', '') : '-').'</td>';
            $html .= '<td class="num">'.($row['open_credit'] > 0 ? number_format($row['open_credit'], 2, '.', '') : '-').'</td>';
            $html .= '<td class="num">'.($row['period_debit'] > 0 ? number_format($row['period_debit'], 2, '.', '') : '-').'</td>';
            $html .= '<td class="num">'.($row['period_credit'] > 0 ? number_format($row['period_credit'], 2, '.', '') : '-').'</td>';
            $html .= '<td class="num">'.($row['close_debit'] > 0 ? number_format($row['close_debit'], 2, '.', '') : '-').'</td>';
            $html .= '<td class="num">'.($row['close_credit'] > 0 ? number_format($row['close_credit'], 2, '.', '') : '-').'</td>';
            $html .= '</tr>';
        }

        $html .= '<tr style="font-weight:bold; background-color:#f1f3f5; border-top:2px solid #000;">';
        $html .= '<td colspan="2" style="text-align:right;">الإجمالــــــــــي العام:</td>';
        $html .= '<td class="num">'.number_format($grandTotal['open_debit'], 2, '.', '').'</td>';
        $html .= '<td class="num">'.number_format($grandTotal['open_credit'], 2, '.', '').'</td>';
        $html .= '<td class="num">'.number_format($grandTotal['period_debit'], 2, '.', '').'</td>';
        $html .= '<td class="num">'.number_format($grandTotal['period_credit'], 2, '.', '').'</td>';
        $html .= '<td class="num">'.number_format($grandTotal['close_debit'], 2, '.', '').'</td>';
        $html .= '<td class="num">'.number_format($grandTotal['close_credit'], 2, '.', '').'</td>';
        $html .= '</tr>';
        $html .= '</table></body></html>';

        return response($html, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ]);
    }

    /**
     * 5. تصدير دفتر الأستاذ العام للحساب المحدد إلى ملف Excel (.xls)
     */
    public function exportGeneralLedgerExcel(Request $request)
    {
        $accountId = $request->get('account_id');
        $startDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->get('start_date')) ? $request->get('start_date') : date('Y-01-01');
        $endDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->get('end_date')) ? $request->get('end_date') : date('Y-m-d');

        $account = Account::findOrFail($accountId);
        $cleanCode = preg_replace('/[^a-zA-Z0-9_\-]/', '', (string) $account->code);
        $fileName = "General_Ledger_{$cleanCode}_{$startDate}_to_{$endDate}.xls";

        $pre = JournalEntryLine::where('account_id', $account->id)
            ->whereHas('journalEntry', fn ($q) => $q->whereDate('date', '<', $startDate))
            ->selectRaw('SUM(debit) as deb, SUM(credit) as crd')
            ->first();
        $opening = round((float) ($pre->deb ?? 0) - (float) ($pre->crd ?? 0), 2);

        $entries = JournalEntryLine::where('account_id', $account->id)
            ->whereHas('journalEntry', fn ($q) => $q->whereDate('date', '>=', $startDate)->whereDate('date', '<=', $endDate))
            ->with('journalEntry')
            ->join('journal_entries', 'journal_entry_lines.journal_entry_id', '=', 'journal_entries.id')
            ->orderBy('journal_entries.date', 'asc')
            ->orderBy('journal_entries.id', 'asc')
            ->select('journal_entry_lines.*')
            ->get();

        $html = '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">';
        $html .= '<head><meta http-equiv="Content-Type" content="text/html; charset=utf-8">';
        $html .= '<!--[if gte mso 9]><xml><x:ExcelWorkbook><x:ExcelWorksheets><x:ExcelWorksheet><x:Name>كشف الحساب</x:Name><x:WorksheetOptions><x:DisplayRightToLeft/></x:WorksheetOptions></x:ExcelWorksheet></x:ExcelWorksheets></x:ExcelWorkbook></xml><![endif]-->';
        $html .= '<style>
            body { font-family: Tahoma, Arial, sans-serif; direction: rtl; }
            table { border-collapse: collapse; width: 100%; direction: rtl; }
            th { border: 1px solid #000; padding: 6px; text-align: center; font-weight: bold; background-color: #212529; color: #fff; }
            td { border: 1px solid #777; padding: 5px; text-align: center; }
            .num { mso-number-format:"\#\,\#\#0\.00"; }
            .bg-light { background-color: #fff3cd; font-weight: bold; }
        </style></head><body>';

        $html .= '<table>';
        $html .= '<tr><th colspan="6" style="font-size:16pt; background-color:#1a4331; color:#fff; height:40px;">دفتر الأستاذ العام: '.e($this->sanitizeCellFormula($account->code)).' - '.e($this->sanitizeCellFormula($account->name)).'</th></tr>';
        $html .= '<tr><td colspan="6" style="background-color:#f8f9fa; font-weight:bold;">الفترة من: '.e($startDate).' إلى تاريخ: '.e($endDate).'</td></tr>';
        $html .= '<tr>';
        $html .= '<th style="width:100px;">رقم القيد</th>';
        $html .= '<th style="width:110px;">التاريخ</th>';
        $html .= '<th style="width:350px;">بيان القيد المحاسبي</th>';
        $html .= '<th style="width:120px;">مدين (+)</th>';
        $html .= '<th style="width:120px;">دائن (-)</th>';
        $html .= '<th style="width:130px;">الرصيد التراكمي</th>';
        $html .= '</tr>';

        $html .= '<tr class="bg-light">';
        $html .= '<td>---</td><td>'.e($startDate).'</td>';
        $html .= '<td style="text-align:right;">رصيد افتتاحي منقول من فترات سابقة</td>';
        $html .= '<td class="num">'.($opening > 0 ? number_format($opening, 2, '.', '') : '-').'</td>';
        $html .= '<td class="num">'.($opening < 0 ? number_format(abs($opening), 2, '.', '') : '-').'</td>';
        $html .= '<td class="num">'.number_format($opening, 2, '.', '').'</td>';
        $html .= '</tr>';

        $running = $opening;
        $sumDeb = 0;
        $sumCrd = 0;

        foreach ($entries as $line) {
            $running += ($line->debit - $line->credit);
            $sumDeb += $line->debit;
            $sumCrd += $line->credit;

            $desc = (string) ($line->description ?? ($line->memo ?? $line->journalEntry->description));

            $html .= '<tr>';
            $html .= '<td>#'.$line->journal_entry_id.'</td>';
            $html .= '<td>'.e($line->journalEntry->date).'</td>';
            $html .= '<td style="text-align:right;">'.e($this->sanitizeCellFormula($desc)).'</td>';
            $html .= '<td class="num">'.($line->debit > 0 ? number_format($line->debit, 2, '.', '') : '-').'</td>';
            $html .= '<td class="num">'.($line->credit > 0 ? number_format($line->credit, 2, '.', '') : '-').'</td>';
            $html .= '<td class="num">'.number_format($running, 2, '.', '').'</td>';
            $html .= '</tr>';
        }

        $html .= '<tr style="font-weight:bold; background-color:#e9ecef; border-top:2px solid #000;">';
        $html .= '<td colspan="3" style="text-align:right;">إجمالي حركات الفترة / الرصيد الختامي:</td>';
        $html .= '<td class="num">'.number_format($sumDeb, 2, '.', '').'</td>';
        $html .= '<td class="num">'.number_format($sumCrd, 2, '.', '').'</td>';
        $html .= '<td class="num">'.number_format($running, 2, '.', '').'</td>';
        $html .= '</tr>';
        $html .= '</table></body></html>';

        return response($html, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ]);
    }

    /**
     * 6. تصدير قائمة الإيرادات والمصروفات إلى ملف Excel (.xls)
     */
    public function exportIncomeStatementExcel(Request $request)
    {
        $startDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->get('start_date')) ? $request->get('start_date') : date('Y-01-01');
        $endDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->get('end_date')) ? $request->get('end_date') : date('Y-m-d');
        $fileName = "Income_Statement_{$startDate}_to_{$endDate}.xls";

        $accounts = Account::orderBy('code', 'asc')->get();
        $periodTotals = JournalEntryLine::whereHas('journalEntry', fn ($q) => $q->whereDate('date', '>=', $startDate)->whereDate('date', '<=', $endDate))
            ->selectRaw('account_id, SUM(debit) as deb, SUM(credit) as crd')
            ->groupBy('account_id')
            ->get()
            ->keyBy('account_id');

        $html = '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">';
        $html .= '<head><meta http-equiv="Content-Type" content="text/html; charset=utf-8">';
        $html .= '<!--[if gte mso 9]><xml><x:ExcelWorkbook><x:ExcelWorksheets><x:ExcelWorksheet><x:Name>قائمة الدخل</x:Name><x:WorksheetOptions><x:DisplayRightToLeft/></x:WorksheetOptions></x:ExcelWorksheet></x:ExcelWorksheets></x:ExcelWorkbook></xml><![endif]-->';
        $html .= '<style>
            body { font-family: Tahoma, Arial, sans-serif; direction: rtl; }
            table { border-collapse: collapse; width: 100%; direction: rtl; }
            th { border: 1px solid #000; padding: 6px; text-align: center; font-weight: bold; }
            td { border: 1px solid #777; padding: 5px; text-align: center; }
            .num { mso-number-format:"\#\,\#\#0\.00"; }
            .header-rev { background-color: #198754; color: #fff; }
            .header-exp { background-color: #dc3545; color: #fff; }
            .subtotal { background-color: #f8f9fa; font-weight: bold; }
        </style></head><body>';

        $html .= '<table>';
        $html .= '<tr><th colspan="3" style="font-size:16pt; background-color:#1a4331; color:#fff; height:40px;">قائمة الإيرادات والمصروفات - صندوق التكافل</th></tr>';
        $html .= '<tr><td colspan="3" style="background-color:#f8f9fa; font-weight:bold; text-align:center;">عن الفترة من: '.e($startDate).' إلى تاريخ: '.e($endDate).'</td></tr>';

        // الإيرادات
        $html .= '<tr><th colspan="3" class="header-rev">أولاً: إيرادات وعوائد الصندوق</th></tr>';
        $html .= '<tr style="background-color:#e8f5e9;"><th>الكود</th><th style="width:400px;">بند الإيراد</th><th style="width:150px;">المبلغ (ج.م)</th></tr>';

        $totalRev = 0;
        foreach ($accounts as $acc) {
            $isRev = ($acc->type === 'revenue') || (empty($acc->type) && str_starts_with((string) $acc->code, '4'));
            if (! $isRev) {
                continue;
            }

            $cur = $periodTotals->get($acc->id);
            $amt = round((float) ($cur->crd ?? 0) - (float) ($cur->deb ?? 0), 2);
            if ($amt != 0) {
                $html .= '<tr><td>'.e($this->sanitizeCellFormula($acc->code)).'</td><td style="text-align:right;">'.e($this->sanitizeCellFormula($acc->name)).'</td><td class="num">'.number_format($amt, 2, '.', '').'</td></tr>';
                $totalRev += $amt;
            }
        }
        $html .= '<tr class="subtotal"><td colspan="2" style="text-align:right;">إجمالي الإيرادات:</td><td class="num" style="color:#198754;">'.number_format($totalRev, 2, '.', '').'</td></tr>';
        $html .= '<tr><td colspan="3" style="border:none; height:15px;"></td></tr>';

        // المصروفات
        $html .= '<tr><th colspan="3" class="header-exp">ثانياً: المصروفات والأعباء المالية</th></tr>';
        $html .= '<tr style="background-color:#ffebee;"><th>الكود</th><th>بند المصروف</th><th>المبلغ (ج.م)</th></tr>';

        $totalExp = 0;
        foreach ($accounts as $acc) {
            $isExp = ($acc->type === 'expense') || (empty($acc->type) && str_starts_with((string) $acc->code, '5'));
            if (! $isExp) {
                continue;
            }

            $cur = $periodTotals->get($acc->id);
            $amt = round((float) ($cur->deb ?? 0) - (float) ($cur->crd ?? 0), 2);
            if ($amt != 0) {
                $html .= '<tr><td>'.e($this->sanitizeCellFormula($acc->code)).'</td><td style="text-align:right;">'.e($this->sanitizeCellFormula($acc->name)).'</td><td class="num">'.number_format($amt, 2, '.', '').'</td></tr>';
                $totalExp += $amt;
            }
        }
        $html .= '<tr class="subtotal"><td colspan="2" style="text-align:right;">إجمالي المصروفات:</td><td class="num" style="color:#dc3545;">'.number_format($totalExp, 2, '.', '').'</td></tr>';
        $html .= '<tr><td colspan="3" style="border:none; height:15px;"></td></tr>';

        // النتيجة
        $net = round($totalRev - $totalExp, 2);
        $resultText = $net >= 0 ? 'صافي فائض النشاط للفترة (أرباح مرحلة)' : 'صافي عجز النشاط للفترة (خسائر مرحلة)';
        $bgColor = $net >= 0 ? '#d1e7dd' : '#f8d7da';
        $textColor = $net >= 0 ? '#0f5132' : '#842029';

        $html .= '<tr style="font-size:13pt; font-weight:bold; background-color:'.$bgColor.'; color:'.$textColor.';">';
        $html .= '<td colspan="2" style="text-align:right;">'.$resultText.':</td>';
        $html .= '<td class="num">'.number_format(abs($net), 2, '.', '').'</td>';
        $html .= '</tr>';
        $html .= '</table></body></html>';

        return response($html, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ]);
    }

    /**
     * تحييد الحقول النصية لمنع حقن الصيغ (CSV/Formula Injection) وتهريب الرموز الخاصة (FR-04)
     */
    protected function sanitizeCellFormula(?string $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        // تحييد بادئات الصيغ في إكسيل (=, +, -, @, \t, \r) إذا كان الحقل نصياً وغير رقمي
        $trimmed = trim($value);
        if (in_array(substr($trimmed, 0, 1), ['=', '+', '-', '@'], true) && ! is_numeric($trimmed)) {
            return "'".$value;
        }

        return $value;
    }
}
