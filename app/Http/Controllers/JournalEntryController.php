<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\JournalEntry;
use App\Models\JournalEntryLine;
use App\Services\AccountingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class JournalEntryController extends Controller
{
    public function index(Request $request)
    {
        $query = JournalEntry::with('lines.account');

        // 1. بحث برقم القيد أو الوصف أو رقم المرجع
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('id', $request->search)
                    ->orWhere('description', 'like', '%'.$request->search.'%')
                    ->orWhere('reference_id', $request->search);
            });
        }

        // 2. تصفية بنوع الحركة (قرض، ميزة، يدوي، اشتراكات، سندات)
        if ($request->filled('reference_type')) {
            if ($request->reference_type == 'manual') {
                $query->whereNull('reference_type'); // القيود اليدوية ليس لها مرجع
            } elseif ($request->reference_type == 'App\Models\MonthlySubscription' || $request->reference_type == 'App\Models\Subscription') {
                $query->whereIn('reference_type', ['App\Models\MonthlySubscription', 'App\Models\Subscription']);
            } elseif ($request->reference_type == 'App\Models\Loan') {
                $query->where('reference_type', 'App\Models\Loan');
            } elseif ($request->reference_type == 'App\Models\BenefitClaim') {
                $query->where('reference_type', 'App\Models\BenefitClaim');
            } elseif ($request->reference_type == 'App\Models\Voucher') {
                $query->where('reference_type', 'App\Models\Voucher');
            } else {
                $query->where('reference_type', $request->reference_type);
            }
        }

        // 3. تصفية بالتاريخ
        if ($request->filled('date_from')) {
            $query->whereDate('date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('date', '<=', $request->date_to);
        }

        // 4. تصفية بحالة القيد (JE-01)
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // إحصائيات القيود محسوبة على نفس الاستعلام المصفى (JE-01)
        $statsQuery = (clone $query);
        $totalEntriesCount = (clone $statsQuery)->count();
        $manualCount = (clone $statsQuery)->whereNull('reference_type')->count();
        $systemCount = (clone $statsQuery)->whereNotNull('reference_type')->count();

        // إجمالي المبالغ المدينة للقيود المصفاة
        $totalDebits = (float) JournalEntryLine::whereIn('journal_entry_id', (clone $statsQuery)->select('id'))
            ->sum('debit');

        // الترتيب والتقسيم
        $entries = $query->orderBy('date', 'desc')->orderBy('id', 'desc')->paginate(20)->appends($request->all());

        return view('accounting.journal_entries.index', compact('entries', 'totalEntriesCount', 'totalDebits', 'manualCount', 'systemCount'));
    }

    public function create()
    {
        // جلب الحسابات النشطة فقط مرتبة حسب كود الحساب
        $accounts = Account::where('is_active', true)->orderBy('code', 'asc')->get();

        return view('accounting.journal_entries.create', compact('accounts'));
    }

    public function store(Request $request, AccountingService $accountingService)
    {
        $request->validate([
            'date' => 'required|date',
            'description' => 'required|string|max:255',
            'account_id' => 'required|array|min:2',
            'debit' => 'required|array|min:2',
            'credit' => 'required|array|min:2',
            'memo' => 'nullable|array',
        ]);

        $debits = $request->debit;
        $credits = $request->credit;
        $accountIds = $request->account_id;
        $memos = $request->memo;

        $lines = [];
        $totalDebitStr = '0.0000';
        $totalCreditStr = '0.0000';

        for ($i = 0; $i < count($accountIds); $i++) {
            $debitVal = (float) ($debits[$i] ?? 0);
            $creditVal = (float) ($credits[$i] ?? 0);

            if ($debitVal == 0 && $creditVal == 0) {
                continue;
            }

            $totalDebitStr = bcadd($totalDebitStr, (string) $debitVal, 4);
            $totalCreditStr = bcadd($totalCreditStr, (string) $creditVal, 4);

            $lines[] = [
                'account_id' => $accountIds[$i],
                'debit' => $debitVal,
                'credit' => $creditVal,
                'memo' => $memos[$i] ?? null,
            ];
        }

        // توحيد التحقق الصارم بدقة bcmath ومنع التسامح العائم 0.01 (JE-02)
        if (empty($lines) || bccomp($totalDebitStr, '0', 4) <= 0) {
            return back()->withInput()->withErrors(['error' => 'خطأ محاسبي: لا يمكن إنشاء قيد محاسبي بقيمة إجمالية صفر أو سالبة.']);
        }

        if (bccomp($totalDebitStr, $totalCreditStr, 4) !== 0) {
            return back()->withInput()->withErrors(['error' => "خطأ محاسبي: القيد غير متزن. إجمالي المدين ({$totalDebitStr}) لا يساوي إجمالي الدائن ({$totalCreditStr})."]);
        }

        try {
            $entry = $accountingService->createJournalEntry(
                date: $request->date,
                description: $request->description,
                lines: $lines,
                referenceType: null,
                referenceId: null
            );

            return redirect()->route('journal_entries.index')->with('success', 'تم حفظ قيد التسوية اليدوي بنجاح برقم #'.$entry->id);

        } catch (\Throwable $e) {
            return back()->withInput()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function destroy(Request $request, $id, AccountingService $accountingService)
    {
        $entry = JournalEntry::findOrFail($id);

        if (! is_null($entry->reference_type)) {
            return back()->withErrors(['error' => 'عفواً! هذا القيد تم إنشاؤه آلياً بواسطة النظام (قيد نظامي). لتعديله أو حذفه، يجب عليك إلغاء الحركة الأصلية من مصدرها للحفاظ على ميزان المراجعة.']);
        }

        \App\Traits\HasApproval::checkNotSelf($entry->created_by, auth()->id(), 'عكس أو إلغاء قيد اليومية');

        try {
            $reason = $request->input('reason', 'إلغاء القيد اليدوي عبر قيد عكسي رسمي وفق قواعد التدقيق المالي ومحرك القيد المزدوج');
            $reverseEntry = $accountingService->reverseJournalEntry($entry, $reason);

            return back()->with('success', 'تم إنشاء القيد العكسي رقم #'.$reverseEntry->id.' لتسوية وإلغاء أثر القيد رقم #'.$entry->id.' بنجاح ودون حذف أي سجلات من اليومية العامة.');
        } catch (\Throwable $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }
}
