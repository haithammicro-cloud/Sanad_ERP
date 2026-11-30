<?php

namespace App\Http\Controllers;

use App\Exports\BankStatementTemplateExport;
use App\Imports\BankStatementImport;
use App\Models\Account;
use App\Models\Bank;
use App\Models\BankStatement;
use App\Models\BankStatementLine;
use App\Models\JournalEntry;
use App\Models\JournalEntryLine;
use App\Services\AccountingService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Maatwebsite\Excel\Facades\Excel;

class BankReconciliationController extends Controller
{
    /**
     * 1. عرض قائمة كشوف وجلسات التسوية البنكية لكافة البنوك
     */
    public function index(Request $request)
    {
        $query = BankStatement::with('bank')->orderBy('id', 'desc');

        if ($request->filled('bank_id')) {
            $query->where('bank_id', $request->bank_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $statements = $query->paginate(15)->appends($request->all());
        $banks = Bank::all();

        return view('bank_reconciliations.index', compact('statements', 'banks'));
    }

    /**
     * 2. شاشة فتح جلسة تسوية / كشف حساب بنكي جديد
     */
    public function create()
    {
        $banks = Bank::all();
        if ($banks->isEmpty()) {
            return redirect()->route('banks.index')->with('error', 'يرجى تهيئة وتعريف البنوك أولاً قبل بدء التسوية البنكية.');
        }

        return view('bank_reconciliations.create', compact('banks'));
    }

    /**
     * 3. حفظ بيانات كشف الحساب البنكي الجديد
     */
    public function store(Request $request)
    {
        $request->validate([
            'bank_id' => 'required|exists:banks,id',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'opening_balance' => 'required|numeric',
            'closing_balance' => 'required|numeric',
            'statement_number' => 'nullable|string|max:100',
        ]);

        $bank = Bank::findOrFail($request->bank_id);

        $statementNumber = $request->statement_number
            ?: app(\App\Services\SequenceService::class)->nextSequence('bank_statements_'.$bank->id, 'STMT-'.$bank->id.'-'.date('Ymd').'-', null, 3);

        $statement = BankStatement::create([
            'bank_id' => $request->bank_id,
            'statement_number' => $statementNumber,
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
            'opening_balance' => $request->opening_balance,
            'closing_balance' => $request->closing_balance,
            'status' => 'open',
            'notes' => $request->notes,
        ]);

        return redirect()->route('bank_reconciliations.workspace', $statement->id)
            ->with('success', 'تم فتح كشف الحساب البنكي بنجاح. يمكنك الآن إدخال الحركات والبدء بالمطابقة.');
    }

    /**
     * 4. مساحة العمل التفاعلية لمطابقة كشف الحساب (Workspace)
     */
    public function workspace($id)
    {
        $statement = BankStatement::with(['bank', 'lines'])->findOrFail($id);
        $bank = $statement->bank;

        $bankAccountId = $bank->getResolvedAccountId();
        if (! $bankAccountId) {
            return back()->with('error', "تعذر تحديد الحساب المحاسبي المرتبط بالبنك '{$bank->name}'. يرجى ربط حساب البنك في شجرة الحسابات.");
        }

        $bookEntries = collect();
        if ($bankAccountId) {
            $bookEntries = JournalEntryLine::where('account_id', $bankAccountId)
                ->whereHas('journalEntry', function ($q) use ($statement) {
                    $q->whereBetween('date', [$statement->start_date, $statement->end_date]);
                })
                ->with('journalEntry')
                ->orderBy('id', 'desc')
                ->get();
        }

        $totalWithdrawals = $statement->lines->sum('withdrawal');
        $totalDeposits = $statement->lines->sum('deposit');
        $calculatedBankBalance = $statement->opening_balance + $totalDeposits - $totalWithdrawals;

        $reconciledLinesCount = $statement->lines->where('is_reconciled', true)->count();
        $unreconciledLinesCount = $statement->lines->where('is_reconciled', false)->count();

        $difference = round($statement->closing_balance - $calculatedBankBalance, 2);

        return view('bank_reconciliations.workspace', compact(
            'statement',
            'bank',
            'bookEntries',
            'totalWithdrawals',
            'totalDeposits',
            'calculatedBankBalance',
            'reconciledLinesCount',
            'unreconciledLinesCount',
            'difference'
        ));
    }

    /**
     * 5. إضافة حركة بنكية يدوياً إلى كشف الحساب
     */
    public function addManualLine(Request $request, $id)
    {
        $statement = BankStatement::findOrFail($id);

        if ($statement->status !== 'open') {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'لا يمكن إضافة حركات إلى كشف حساب معتمد ومقفل.'], 422);
            }

            return back()->with('error', 'لا يمكن إضافة حركات إلى كشف حساب معتمد ومقفل.');
        }

        $request->validate([
            'transaction_date' => 'required|date',
            'description' => 'required|string|max:255',
            'reference_number' => 'nullable|string|max:100',
            'type' => 'required|in:withdrawal,deposit',
            'amount' => 'required|numeric|min:0.01',
        ]);

        $withdrawal = ($request->type === 'withdrawal') ? (float) $request->amount : 0;
        $deposit = ($request->type === 'deposit') ? (float) $request->amount : 0;

        BankStatementLine::create([
            'bank_statement_id' => $statement->id,
            'bank_id' => $statement->bank_id,
            'transaction_date' => $request->transaction_date,
            'description' => $request->description,
            'reference_number' => $request->reference_number,
            'withdrawal' => $withdrawal,
            'deposit' => $deposit,
            'is_reconciled' => false,
        ]);

        return back()->with('success', 'تمت إضافة الحركة البنكية يدوياً بنجاح.');
    }

    /**
     * 5.ب. حفظ حركات كشف الحساب دفعة واحدة من جدول الإدخال السريع (نمط إكسيل / Grid)
     */
    public function addBulkLines(Request $request, $id)
    {
        $statement = BankStatement::findOrFail($id);

        if ($statement->status !== 'open') {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'لا يمكن إضافة حركات إلى كشف حساب معتمد ومقفل.'], 422);
            }

            return back()->with('error', 'لا يمكن إضافة حركات إلى كشف حساب معتمد ومقفل.');
        }

        $lines = $request->input('lines', []);
        if (is_string($lines)) {
            $decoded = json_decode($lines, true);
            $lines = is_array($decoded) ? $decoded : $lines;
        }

        if (is_array($lines)) {
            foreach ($lines as $k => $row) {
                if (is_array($row)) {
                    if (isset($row['transaction_date']) && trim((string) $row['transaction_date']) === '') {
                        $lines[$k]['transaction_date'] = null;
                    }
                    if (isset($row['withdrawal'])) {
                        $val = is_string($row['withdrawal']) ? str_replace(',', '', trim($row['withdrawal'])) : $row['withdrawal'];
                        $lines[$k]['withdrawal'] = ($val === '' || $val === null) ? null : $val;
                    }
                    if (isset($row['deposit'])) {
                        $val = is_string($row['deposit']) ? str_replace(',', '', trim($row['deposit'])) : $row['deposit'];
                        $lines[$k]['deposit'] = ($val === '' || $val === null) ? null : $val;
                    }
                }
            }
            $request->merge(['lines' => $lines]);
        }

        $request->validate([
            'lines' => 'required|array|min:1|max:5000',
            'lines.*.description' => 'nullable|string|max:255',
            'lines.*.reference_number' => 'nullable|string|max:100',
            'lines.*.transaction_date' => 'nullable|date',
            'lines.*.withdrawal' => 'nullable|numeric|min:0',
            'lines.*.deposit' => 'nullable|numeric|min:0',
        ], [
            'lines.required' => 'لم يتم إرسال أي حركات لحفظها.',
            'lines.array' => 'بيانات الحركات يجب أن تكون مصفوفة صالحة.',
            'lines.min' => 'يجب إرسال حركة واحدة على الأقل.',
            'lines.max' => 'تجاوزت الحركات المرسلة الحد الأقصى المسموح به (5000 حركة).',
            'lines.*.description.max' => 'البيان البنكي يجب ألا يتجاوز 255 حرفاً.',
            'lines.*.reference_number.max' => 'رقم المرجع/الشيك يجب ألا يتجاوز 100 حرف.',
            'lines.*.transaction_date.date' => 'تاريخ الحركة البنكية غير صالح.',
            'lines.*.withdrawal.numeric' => 'مبلغ السحب يجب أن يكون رقماً صالحاً.',
            'lines.*.withdrawal.min' => 'مبلغ السحب لا يمكن أن يكون سالباً.',
            'lines.*.deposit.numeric' => 'مبلغ الإيداع يجب أن يكون رقماً صالحاً.',
            'lines.*.deposit.min' => 'مبلغ الإيداع لا يمكن أن يكون سالباً.',
        ]);

        $linesData = $request->input('lines', []);

        $insertedCount = 0;

        DB::transaction(function () use ($statement, $linesData, &$insertedCount) {
            foreach ($linesData as $row) {
                if (! is_array($row)) {
                    continue;
                }

                $desc = isset($row['description']) ? trim((string) $row['description']) : '';
                $ref = isset($row['reference_number']) ? trim((string) $row['reference_number']) : null;
                $withdrawal = isset($row['withdrawal']) ? (float) $row['withdrawal'] : 0;
                $deposit = isset($row['deposit']) ? (float) $row['deposit'] : 0;
                $dateStr = isset($row['transaction_date']) ? trim((string) $row['transaction_date']) : '';

                // تجاهل الصفوف الفارغة بالكامل
                if (empty($desc) && empty($ref) && $withdrawal <= 0 && $deposit <= 0) {
                    continue;
                }

                // ضبط التاريخ تلقائياً في حال تركه فارغاً
                if (empty($dateStr)) {
                    $dateStr = $statement->start_date ? Carbon::parse($statement->start_date)->format('Y-m-d') : date('Y-m-d');
                } else {
                    $dateStr = Carbon::parse($dateStr)->format('Y-m-d');
                }

                if (empty($desc)) {
                    $desc = ($withdrawal > 0) ? 'سحب بنكي' : 'إيداع بنكي';
                }

                BankStatementLine::create([
                    'bank_statement_id' => $statement->id,
                    'bank_id' => $statement->bank_id,
                    'transaction_date' => $dateStr,
                    'description' => $desc,
                    'reference_number' => $ref ?: null,
                    'withdrawal' => max(0, $withdrawal),
                    'deposit' => max(0, $deposit),
                    'is_reconciled' => false,
                ]);

                $insertedCount++;
            }
        });

        if ($insertedCount === 0) {
            $msg = 'لم يتم العثور على حركات صالحة للحفظ بالجدول.';
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }

            return back()->with('warning', $msg);
        }

        $msg = "تم حفظ وتثبيت عدد ({$insertedCount}) حركة بنكية جديدة في كشف الحساب بنجاح.";

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'inserted_count' => $insertedCount,
                'redirect' => route('bank_reconciliations.workspace', $statement->id),
            ]);
        }

        return redirect()->route('bank_reconciliations.workspace', $statement->id)->with('success', $msg);
    }

    /**
     * 5.ج. حذف حركة بنكية مفردة من كشف الحساب
     */
    public function deleteLine($id, $lineId)
    {
        $statement = BankStatement::findOrFail($id);

        if ($statement->status !== 'open') {
            return back()->with('error', 'لا يمكن حذف حركات من كشف حساب معتمد ومقفل.');
        }

        $line = BankStatementLine::where('bank_statement_id', $statement->id)->findOrFail($lineId);

        if ($line->is_reconciled) {
            $line->update([
                'is_reconciled' => false,
                'reconciled_at' => null,
                'matched_journal_entry_line_id' => null,
            ]);
        }

        $line->delete();

        return back()->with('success', 'تم حذف الحركة من كشف الحساب بنجاح.');
    }

    /**
     * 5.د. تعديل حركة بنكية مفردة في كشف الحساب
     */
    public function updateLine(Request $request, $id, $lineId)
    {
        $statement = BankStatement::findOrFail($id);

        if ($statement->status !== 'open') {
            return back()->with('error', 'لا يمكن تعديل حركات كشف حساب معتمد ومقفل.');
        }

        $request->validate([
            'transaction_date' => 'required|date',
            'description' => 'required|string|max:255',
            'reference_number' => 'nullable|string|max:100',
            'withdrawal' => 'nullable|numeric|min:0',
            'deposit' => 'nullable|numeric|min:0',
        ]);

        $line = BankStatementLine::where('bank_statement_id', $statement->id)->findOrFail($lineId);

        $line->update([
            'transaction_date' => $request->transaction_date,
            'description' => $request->description,
            'reference_number' => $request->reference_number,
            'withdrawal' => max(0, (float) ($request->withdrawal ?? 0)),
            'deposit' => max(0, (float) ($request->deposit ?? 0)),
        ]);

        return back()->with('success', 'تم تحديث الحركة البنكية بنجاح.');
    }

    /**
     * 6. رفع واستيراد كشف الحساب البنكي من ملف إكسيل (.xlsx)
     */
    public function uploadExcel(Request $request, $id)
    {
        $statement = BankStatement::findOrFail($id);

        if ($statement->status !== 'open') {
            return back()->with('error', 'لا يمكن استيراد حركات إلى كشف حساب معتمد ومقفل.');
        }

        $request->validate([
            'excel_file' => 'required|mimes:xlsx,xls,csv|max:4096',
        ]);

        try {
            Excel::import(
                new BankStatementImport($statement->id, $statement->bank_id),
                $request->file('excel_file')
            );

            return back()->with('success', 'تم استيراد حركات كشف الحساب البنكي من ملف الإكسيل بنجاح.');
        } catch (\Exception $e) {
            return back()->with('error', 'حدث خطأ أثناء قراءة ملف الإكسيل. تأكد من تطابق أسماء الأعمدة مع النموذج المعتمد.');
        }
    }

    /**
     * 7. تنزيل نموذج الإكسيل الموحد لكشف الحساب البنكي (.xlsx)
     */
    public function downloadTemplate()
    {
        return Excel::download(new BankStatementTemplateExport, 'نموذج_كشف_حساب_البنك.xlsx');
    }

    /**
     * 8. مطابقة أو إلغاء مطابقة حركة مفردة
     */
    public function matchAction(Request $request)
    {
        $request->validate([
            'statement_id' => 'nullable|exists:bank_statements,id',
            'line_id' => 'required|exists:bank_statement_lines,id',
            'action' => 'required|in:match,unmatch',
            'book_entry_id' => 'nullable|exists:journal_entry_lines,id',
        ]);

        $line = BankStatementLine::with('statement')->findOrFail($request->line_id);

        if ($request->filled('statement_id') && (int) $line->bank_statement_id !== (int) $request->statement_id) {
            $msg = 'حركة كشف الحساب المحددة لا تنتمي إلى كشف الحساب المطلوب.';
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }

            return back()->with('error', $msg);
        }

        if ($line->statement && $line->statement->status !== 'open') {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'لا يمكن تعديل مطابقة حركات كشف حساب معتمد ومقفل.'], 422);
            }

            return back()->with('error', 'لا يمكن تعديل مطابقة حركات كشف حساب معتمد ومقفل.');
        }

        if ($request->action === 'match') {
            $line->update([
                'is_reconciled' => true,
                'reconciled_at' => now()->format('Y-m-d'),
                'matched_journal_entry_line_id' => $request->book_entry_id,
            ]);
            $msg = 'تمت مطابقة الحركة بنجاح.';
        } else {
            $line->update([
                'is_reconciled' => false,
                'reconciled_at' => null,
                'matched_journal_entry_line_id' => null,
            ]);
            $msg = 'تم إلغاء مطابقة الحركة وإعادتها لحالة معلق.';
        }

        return back()->with('success', $msg);
    }

    /**
     * 9. محرك المطابقة الآلي الذكي (Auto-Match Engine)
     */
    public function autoMatch($id)
    {
        $statement = BankStatement::with('bank')->findOrFail($id);

        if ($statement->status !== 'open') {
            return back()->with('error', 'لا يمكن تنفيذ المطابقة الآلية على كشف حساب معتمد ومقفل.');
        }

        $bank = $statement->bank;

        $bankAccountId = $bank->getResolvedAccountId();

        if (! $bankAccountId) {
            return back()->with('error', "تعذر تحديد الحساب المحاسبي المرتبط بالبنك '{$bank->name}' لتنفيذ المطابقة الآلية. يرجى مراجعة شجرة الحسابات.");
        }

        $unreconciledBankLines = BankStatementLine::where('bank_statement_id', $statement->id)
            ->where('is_reconciled', false)
            ->get();

        $bookEntries = JournalEntryLine::where('account_id', $bankAccountId)
            ->whereHas('journalEntry', function ($q) use ($statement) {
                $q->whereBetween('date', [$statement->start_date, $statement->end_date]);
            })
            ->with('journalEntry')
            ->get();

        $matchedCount = 0;

        DB::transaction(function () use ($unreconciledBankLines, $bookEntries, &$matchedCount, $bank) {
            foreach ($unreconciledBankLines as $bankLine) {
                $matchedBookLine = $bookEntries->first(function ($bookLine) use ($bankLine) {
                    $amountMatches = false;
                    if ($bankLine->withdrawal > 0 && abs($bookLine->credit - $bankLine->withdrawal) < 0.01) {
                        $amountMatches = true;
                    } elseif ($bankLine->deposit > 0 && abs($bookLine->debit - $bankLine->deposit) < 0.01) {
                        $amountMatches = true;
                    }

                    if (! $amountMatches) {
                        return false;
                    }

                    if (! empty($bankLine->reference_number)) {
                        $desc = $bookLine->memo ?? ($bookLine->description ?? ($bookLine->journalEntry->description ?? ''));
                        if (str_contains($desc, $bankLine->reference_number)) {
                            return true;
                        }
                    }

                    $entryDate = Carbon::parse($bookLine->journalEntry->date);
                    $bankDate = Carbon::parse($bankLine->transaction_date);

                    return $entryDate->diffInDays($bankDate) <= 4;
                });

                if ($matchedBookLine) {
                    $matchedCheck = null;
                    if (! empty($bankLine->reference_number)) {
                        $matchedCheck = \App\Models\Check::where('bank_id', $bank->id)
                            ->where('check_number', $bankLine->reference_number)
                            ->first();
                    }

                    $bankLine->update([
                        'is_reconciled' => true,
                        'reconciled_at' => now()->format('Y-m-d'),
                        'matched_journal_entry_line_id' => $matchedBookLine->id,
                        'check_id' => $matchedCheck?->id,
                    ]);

                    if ($matchedCheck && $matchedCheck->status === 'handed_over') {
                        $matchedCheck->update([
                            'status' => 'bank_reviewed',
                            'bank_statement_line_id' => $bankLine->id,
                            'bank_reviewed_by' => auth()->id(),
                            'bank_reviewed_at' => $bankLine->transaction_date ?: now()->toDateString(),
                            'bank_review_notes' => 'مطابقة تلقائية مع كشف الحساب البنكي',
                        ]);
                    }

                    $bookEntries = $bookEntries->reject(fn ($item) => $item->id === $matchedBookLine->id);
                    $matchedCount++;
                }
            }
        });

        return back()->with('success', "اكتملت عملية المطابقة التلقائية: تم التوفيق والمطابقة لعدد ({$matchedCount}) حركة بنجاح.");
    }

    /**
     * 10. توليد قيد تسوية محاسبي مجمع لكافة الحركات البنكية المعلقة (مصاريف وإيرادات)
     */
    public function generateBulkAdjustments(Request $request, $id, AccountingService $accountingService)
    {
        $statement = BankStatement::with(['bank', 'lines'])->findOrFail($id);

        if ($statement->status !== 'open') {
            return back()->with('error', 'لا يمكن توليد قيود تسوية لكشف حساب معتمد ومقفل.');
        }

        $bank = $statement->bank;

        $unreconciledLines = $statement->lines()->where('is_reconciled', false)->get();

        if ($unreconciledLines->isEmpty()) {
            return back()->with('error', 'لا توجد حركات بنكية معلقة لتسويتها.');
        }

        $totalWithdrawals = $unreconciledLines->sum('withdrawal');
        $totalDeposits = $unreconciledLines->sum('deposit');

        $bankAccountId = $bank->getResolvedAccountId();

        if (! $bankAccountId) {
            return back()->with('error', "تعذر تحديد الحساب المحاسبي المرتبط بالبنك '{$bank->name}' لتوليد قيود التسوية. يرجى مراجعة شجرة الحسابات.");
        }

        $expenseAccountId = $request->expense_account_id
            ?? fund_account_id('bank_charges', '5102')
            ?? fund_account_id('bank_charges', '5105');

        if ($totalWithdrawals > 0 && ! $expenseAccountId) {
            return back()->with('error', 'تعذر إتمام التسوية: حساب المصاريف والعمولات البنكية (5102/5105) غير معرّف بدليل الحسابات أو خريطة العمليات.');
        }

        $incomeAccountId = $request->income_account_id
            ?? fund_account_id('bank_interest_revenue', '4103')
            ?? fund_account_id('bank_interest_revenue', '4105');

        if ($totalDeposits > 0 && ! $incomeAccountId) {
            return back()->with('error', 'تعذر إتمام التسوية: حساب عوائد وفوائد البنوك الدائنة (4103/4105) غير معرّف بدليل الحسابات أو خريطة العمليات.');
        }

        $entryDate = $request->entry_date ?? Carbon::parse($statement->end_date)->format('Y-m-d');

        return DB::transaction(function () use ($statement, $bank, $unreconciledLines, $totalWithdrawals, $totalDeposits, $bankAccountId, $expenseAccountId, $incomeAccountId, $entryDate, $accountingService) {

            $baseNumber = 'JV-BNK-ADJ-'.date('Ym').'-'.str_pad($statement->id, 4, '0', STR_PAD_LEFT);
            $entryNumber = $baseNumber;
            if (JournalEntry::where('reference_number', $entryNumber)->exists()) {
                $count = JournalEntry::where('reference_number', 'like', "{$baseNumber}%")->count();
                $entryNumber = "{$baseNumber}-R".($count + 1);
                while (JournalEntry::where('reference_number', $entryNumber)->exists()) {
                    $count++;
                    $entryNumber = "{$baseNumber}-R".($count + 1);
                }
            }

            $desc = "تسوية حركات ومصاريف بنكية مجمعة - كشف ({$statement->statement_number}) - {$bank->name}";

            $lines = [];

            // أ. معالجة المصاريف والعمولات البنكية المسحوبة
            if ($totalWithdrawals > 0) {
                $lines[] = [
                    'account_id' => $expenseAccountId,
                    'debit' => $totalWithdrawals,
                    'credit' => 0,
                    'memo' => "إثبات مصاريف وعمولات بنكية مجمعة - كشف {$statement->statement_number}",
                ];
                $lines[] = [
                    'account_id' => $bankAccountId,
                    'debit' => 0,
                    'credit' => $totalWithdrawals,
                    'memo' => 'خصم مصاريف بنكية بموجب كشف الحساب',
                ];
            }

            // ب. معالجة الإيرادات والفوائد البنكية المودعة
            if ($totalDeposits > 0) {
                $lines[] = [
                    'account_id' => $bankAccountId,
                    'debit' => $totalDeposits,
                    'credit' => 0,
                    'memo' => 'إيداع عوائد وفوائد بنكية بموجب كشف الحساب',
                ];
                $lines[] = [
                    'account_id' => $incomeAccountId,
                    'debit' => 0,
                    'credit' => $totalDeposits,
                    'memo' => "إثبات عوائد وفوائد بنكية دائنة - كشف {$statement->statement_number}",
                ];
            }

            $journalEntry = $accountingService->createJournalEntry(
                date: $entryDate,
                description: $desc,
                lines: $lines,
                referenceType: BankStatement::class,
                referenceId: $statement->id,
                referenceNumber: $entryNumber
            );

            if ($totalWithdrawals > 0) {
                $bankCreditLine = $journalEntry->lines()->where('account_id', $bankAccountId)->where('credit', '>', 0)->first();
                foreach ($unreconciledLines->where('withdrawal', '>', 0) as $wLine) {
                    $wLine->update([
                        'is_reconciled' => true,
                        'reconciled_at' => $entryDate,
                        'matched_journal_entry_line_id' => $bankCreditLine?->id,
                    ]);
                }
            }

            if ($totalDeposits > 0) {
                $bankDebitLine = $journalEntry->lines()->where('account_id', $bankAccountId)->where('debit', '>', 0)->first();
                foreach ($unreconciledLines->where('deposit', '>', 0) as $dLine) {
                    $dLine->update([
                        'is_reconciled' => true,
                        'reconciled_at' => $entryDate,
                        'matched_journal_entry_line_id' => $bankDebitLine?->id,
                    ]);
                }
            }

            return back()->with('success', "تم توليد قيد التسوية المجمع رقم (#{$journalEntry->id}) ومطابقة كافة الحركات المعلقة بنجاح.");
        });
    }

    /**
     * 11. إغلاق واعتماد كشف الحساب نهائياً
     */
    public function closeStatement($id)
    {
        $statement = BankStatement::with('lines')->findOrFail($id);

        if ($statement->status === 'reconciled') {
            return back()->with('error', 'كشف الحساب البنكي مقفل ومعتمد بالفعل.');
        }

        $unreconciledCount = $statement->lines()->where('is_reconciled', false)->count();
        if ($unreconciledCount > 0) {
            return back()->with('error', "لا يمكن اعتماد وإقفال كشف الحساب: توجد ({$unreconciledCount}) حركة معلقة لم تتم تسويتها بعد.");
        }

        if ($statement->lines()->exists()) {
            $totalWithdrawals = $statement->lines()->sum('withdrawal');
            $totalDeposits = $statement->lines()->sum('deposit');
            $calculatedBankBalance = $statement->opening_balance + $totalDeposits - $totalWithdrawals;
            $difference = abs(round($statement->closing_balance - $calculatedBankBalance, 2));

            if ($difference > 0.009) {
                return back()->with('error', "لا يمكن اعتماد وإقفال كشف الحساب: يوجد فارق محاسبي غير متطابق بين رصيد الإقفال والرصيد المحسوب بمقدار ({$difference}) ج.م.");
            }
        }

        $statement->update(['status' => 'reconciled']);

        return back()->with('success', 'تم اعتماد وإقفال كشف الحساب البنكي وتسويته بنجاح.');
    }

    /**
     * 12. إلغاء قفل كشف الحساب وإعادة فتحه (محمي بالصلاحيات مع حذف قيود التسوية التلقائية)
     */
    public function reopenStatement($id, ?AccountingService $accountingService = null)
    {
        // فحص الصلاحية الرقابية
        abort_unless(auth()->user()?->hasPermission('bank_reconciliation.reopen'), 403, 'غير مصرح لك بإلغاء قفل كشوف الحسابات البنكية المعتمدة. هذه الصلاحية للمدير المالي فقط.');

        $statement = BankStatement::with('lines')->findOrFail($id);
        $accountingService = $accountingService ?? app(AccountingService::class);

        DB::transaction(function () use ($statement, $accountingService) {
            $padId = str_pad($statement->id, 4, '0', STR_PAD_LEFT);
            $entryCols = Schema::getColumnListing('journal_entries');

            // 1. استخراج معرفات القيود مباشرة من خلال الحركات البنكية المرتبطة
            $matchedLineIds = $statement->lines()
                ->whereNotNull('matched_journal_entry_line_id')
                ->pluck('matched_journal_entry_line_id')
                ->filter();

            $entryIdsFromLines = JournalEntryLine::whereIn('id', $matchedLineIds)
                ->pluck('journal_entry_id')
                ->unique();

            // 2. البحث بنص البيان أو المرجع وفق الأعمدة المتوفرة فعلياً بالجدول
            $textQuery = JournalEntry::query();
            $hasTextSearch = false;

            foreach (['entry_number', 'reference_number', 'reference', 'code', 'number'] as $col) {
                if (in_array($col, $entryCols)) {
                    $textQuery->orWhere($col, 'like', "%JV-BNK-ADJ%{$padId}%");
                    $hasTextSearch = true;
                }
            }

            foreach (['description', 'notes', 'narration', 'memo'] as $col) {
                if (in_array($col, $entryCols)) {
                    $textQuery->orWhere($col, 'like', "%كشف ({$statement->statement_number})%");
                    $hasTextSearch = true;
                }
            }

            $entryIdsFromText = $hasTextSearch ? $textQuery->pluck('id') : collect();
            $allEntryIds = $entryIdsFromLines->merge($entryIdsFromText)->unique();

            // 3. عكس القيود المرتبطة إن وجدت بدلاً من الحذف المادي للحفاظ على ميزان المراجعة (T-43)
            if ($allEntryIds->isNotEmpty()) {
                $adjustmentEntries = JournalEntry::whereIn('id', $allEntryIds)->get();

                foreach ($adjustmentEntries as $entry) {
                    $lineIds = $entry->lines()->pluck('id');

                    BankStatementLine::whereIn('matched_journal_entry_line_id', $lineIds)->update([
                        'is_reconciled' => false,
                        'reconciled_at' => null,
                        'matched_journal_entry_line_id' => null,
                    ]);

                    if ($entry->status !== 'reversed') {
                        $accountingService->reverseJournalEntry($entry, "إلغاء قيود التسوية البنكية عند إعادة فتح كشف الحساب البنكي رقم {$statement->id}");
                    }
                }
            }

            // فك ارتباط أي حركات متبقية داخل الكشف
            $statement->lines()->update([
                'is_reconciled' => false,
                'reconciled_at' => null,
                'matched_journal_entry_line_id' => null,
            ]);

            // إعادة فتح الكشف
            $statement->update(['status' => 'open']);
        });

        return back()->with('success', 'تم إلغاء قفل الكشف بنجاح، وحذف قيد التسوية المجمع التلقائي لتعود الدفاتر المحاسبية لحالتها الأصلية.');
    }

    /**
     * 13. حذف كشف حساب بنكي
     */
    public function destroy($id)
    {
        $statement = BankStatement::findOrFail($id);

        if ($statement->status === 'reconciled') {
            return back()->with('error', 'لا يمكن حذف كشف حساب بنكي معتمد ومقفل. يجب إلغاء اعتماده وإعادة فتحه أولاً لإلغاء قيود التسوية نظامياً.');
        }

        $hasLinkedJournalEntries = JournalEntry::where(function ($q) use ($statement) {
            $q->where('reference_type', 'BankStatement')
                ->orWhere('reference_type', BankStatement::class);
        })->where('reference_id', $statement->id)->exists();

        $hasMatchedLines = $statement->lines()->whereNotNull('matched_journal_entry_line_id')->exists();

        if ($hasLinkedJournalEntries || $hasMatchedLines) {
            return back()->with('error', 'لا يمكن حذف كشف الحساب البنكي لوجود قيود يومية أو حركات مطابقة مرتبطة به في الدفاتر المحاسبية.');
        }

        $statement->delete();

        return redirect()->route('bank_reconciliations.index')->with('success', 'تم حذف كشف الحساب البنكي وحركاته بنجاح.');
    }

    /**
     * 14. إعداد وعرض تقرير مذكرة تسوية البنك الرسمية للطباعة
     */
    public function printReport($id)
    {
        $statement = BankStatement::with(['bank', 'lines'])->findOrFail($id);
        $bank = $statement->bank;

        $bankAccountId = $bank->getResolvedAccountId();
        if (! $bankAccountId) {
            return back()->with('error', "تعذر تحديد الحساب المحاسبي المرتبط بالبنك '{$bank->name}' لإصدار مذكرة التسوية. يرجى مراجعة شجرة الحسابات.");
        }

        $allBookLines = collect();
        $bookBalanceAtEnd = 0;

        if ($bankAccountId) {
            $allBookLines = JournalEntryLine::where('account_id', $bankAccountId)
                ->whereHas('journalEntry', function ($q) use ($statement) {
                    $q->where('date', '<=', $statement->end_date);
                })
                ->with('journalEntry')
                ->get();

            $bookBalanceAtEnd = $allBookLines->sum('debit') - $allBookLines->sum('credit');
        }

        $periodBookLines = $allBookLines->filter(function ($line) use ($statement) {
            $d = $line->journalEntry->date;

            return $d >= $statement->start_date && $d <= $statement->end_date;
        });

        $matchedBookLineIds = $statement->lines()
            ->whereNotNull('matched_journal_entry_line_id')
            ->pluck('matched_journal_entry_line_id')
            ->toArray();

        $outstandingChecks = $periodBookLines->where('credit', '>', 0)
            ->whereNotIn('id', $matchedBookLineIds);

        $depositsInTransit = $periodBookLines->where('debit', '>', 0)
            ->whereNotIn('id', $matchedBookLineIds);

        $unreconciledBankWithdrawals = $statement->lines->where('is_reconciled', false)->where('withdrawal', '>', 0);
        $unreconciledBankDeposits = $statement->lines->where('is_reconciled', false)->where('deposit', '>', 0);

        $totalOutstandingChecks = $outstandingChecks->sum('credit');
        $totalDepositsInTransit = $depositsInTransit->sum('debit');

        $adjustedBankBalance = $statement->closing_balance + $totalDepositsInTransit - $totalOutstandingChecks;

        $totalBankDepositsNotRecorded = $unreconciledBankDeposits->sum('deposit');
        $totalBankWithdrawalsNotRecorded = $unreconciledBankWithdrawals->sum('withdrawal');
        $adjustedBookBalance = $bookBalanceAtEnd + $totalBankDepositsNotRecorded - $totalBankWithdrawalsNotRecorded;

        $reconciliationDifference = round($adjustedBankBalance - $adjustedBookBalance, 2);

        return view('bank_reconciliations.print_report', compact(
            'statement',
            'bank',
            'bookBalanceAtEnd',
            'outstandingChecks',
            'depositsInTransit',
            'unreconciledBankWithdrawals',
            'unreconciledBankDeposits',
            'totalOutstandingChecks',
            'totalDepositsInTransit',
            'totalBankDepositsNotRecorded',
            'totalBankWithdrawalsNotRecorded',
            'adjustedBankBalance',
            'adjustedBookBalance',
            'reconciliationDifference'
        ));
    }
}
