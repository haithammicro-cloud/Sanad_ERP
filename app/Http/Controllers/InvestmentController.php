<?php

namespace App\Http\Controllers;

use App\FinancialPeriodService;
use App\Models\Account;
use App\Models\Investment;
use App\Models\JournalEntry;
use App\Models\Voucher;
use App\Services\AccountingService;
use App\Services\SequenceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InvestmentController extends Controller
{
    public function index()
    {
        $investments = Investment::orderBy('start_date', 'desc')->get();
        $totalCapital = $investments->sum('capital');
        $totalCurrentValue = $investments->sum('current_value');

        return view('investments.index', compact('investments', 'totalCapital', 'totalCurrentValue'));
    }

    public function create()
    {
        return view('investments.create');
    }

    public function store(Request $request, AccountingService $accountingService, FinancialPeriodService $periods)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'type' => 'required|string',
            'bank_id' => 'required|exists:banks,id', // التحقق من أن البنك مسجل فعلياً
            'capital' => 'required|numeric|min:0',
            'current_value' => 'required|numeric|min:0',
            'annual_return_rate' => 'required|numeric|min:0',
            'start_date' => 'required|date',
            'maturity_date' => 'nullable|date',
        ]);

        $periods->assertOpen($validated['start_date']);

        $entry_id = DB::transaction(function () use ($validated, $accountingService) {
            $investment = Investment::create($validated);

            $bankAccount = fund_account('default_bank', '1101');
            $investmentAccount = fund_account('investments_asset', '1201');

            $voucherNumber = app(SequenceService::class)->nextVoucherNumber('payment', $investment->start_date);
            $voucher = Voucher::create([
                'voucher_number' => $voucherNumber,
                'type' => 'payment',
                'amount' => $investment->capital,
                'payment_method' => 'bank_transfer',
                'voucher_date' => $investment->start_date,
                'notes' => 'سند صرف ربط أصل استثماري/وديعة: '.$investment->title,
            ]);

            $entry = $accountingService->createJournalEntry(
                date: $investment->start_date,
                description: 'ربط أصل استثماري/وديعة: '.$investment->title,
                lines: [
                    ['account_id' => $investmentAccount->id, 'debit' => $investment->capital, 'credit' => 0, 'memo' => 'إثبات ربط أصل استثماري'],
                    ['account_id' => $bankAccount->id, 'debit' => 0, 'credit' => $investment->capital, 'memo' => 'سحب قيمة الاستثمار من البنك'],
                ],
                referenceType: 'App\Models\Investment',
                referenceId: $investment->id
            );

            $voucher->update(['journal_entry_id' => $entry->id]);

            return $entry->id;
        });

        return redirect()->route('accounting.voucher.print', [
            'id' => $entry_id,
            'law_text' => 'تم ربط الأصل الاستثماري وفقاً لقرارات لجنة الاستثمار بصندوق الزمالة.',
        ])->with('success', 'تم ربط الاستثمار وإنشاء القيد المحاسبي بنجاح.');
    }

    public function update(Request $request, Investment $investment)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'type' => 'required|string',
            'bank_id' => 'required|exists:banks,id',
            'annual_return_rate' => 'required|numeric|min:0',
            'maturity_date' => 'nullable|date',
        ]);

        // منع تغيير البنك في حال وجود قيود مرحلة لمنع انحراف دفاتر الأستاذ (INV-06)
        if ((int) $validated['bank_id'] !== (int) $investment->bank_id) {
            $hasPostedEntries = JournalEntry::where(function ($q) use ($investment) {
                $q->whereIn('reference_type', [Investment::class, 'App\Models\Investment'])
                    ->where('reference_id', $investment->id);
            })->where('status', '!=', 'reversed')->exists();

            if ($hasPostedEntries) {
                return back()->withErrors([
                    'bank_id' => 'لا يمكن تغيير البنك المرتبط باستثمار مرحل بالدفاتر؛ يجب إلغاء/عكس الاستثمار أولاً لمنع انحراف القيود المحاسبية.',
                ]);
            }
        }

        $investment->update($validated);

        return redirect()->route('investments.index')->with('success', 'تم تحديث بيانات الاستثمار بنجاح.');
    }

    // إضافة دالة التعديل (Edit)
    public function edit(Investment $investment)
    {
        return view('investments.edit', compact('investment'));
    }

    public function collectReturn(Request $request, Investment $investment, AccountingService $accountingService, FinancialPeriodService $periods)
    {
        $validated = $request->validate([
            'amount' => 'required|numeric|min:1',
            'return_date' => 'required|date',
            'notes' => 'nullable|string',
        ]);

        $periods->assertOpen($validated['return_date']);

        $entry_id = DB::transaction(function () use ($validated, $investment, $accountingService) {
            $lockedInvestment = Investment::where('id', $investment->id)->lockForUpdate()->firstOrFail();

            // حائط الصد لمنع تكرار تحصيل العائد لنفس الاستثمار في نفس التاريخ داخل المعاملة (INV-07)
            $revenueAccountId = fund_account_id('investments_revenue', '4102');
            $duplicateReturn = JournalEntry::where(function ($q) use ($lockedInvestment) {
                    $q->whereIn('reference_type', [Investment::class, 'App\Models\Investment'])
                        ->where('reference_id', $lockedInvestment->id);
                })
                ->where('status', '!=', 'reversed')
                ->whereDate('date', $validated['return_date'])
                ->where(function ($q) use ($revenueAccountId) {
                    $q->where('description', 'like', 'تحصيل عائد استثمار%')
                        ->orWhereHas('lines', function ($lineQ) use ($revenueAccountId) {
                            $lineQ->where('account_id', $revenueAccountId)->where('credit', '>', 0);
                        });
                })
                ->exists();

            if ($duplicateReturn) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'error' => 'تم تحصيل عائد لهذا الاستثمار في هذا التاريخ مسبقاً! يمنع النظام تكرار التحصيل في نفس اليوم لحماية الأرصدة.',
                ]);
            }

            $lockedInvestment->increment('current_value', $validated['amount']);

            $bankAccount = fund_account('default_bank', '1101');
            $revenueAccount = fund_account('investments_revenue', '4102');

            $voucherNumber = app(SequenceService::class)->nextVoucherNumber('receipt', $validated['return_date']);
            $voucher = Voucher::create([
                'voucher_number' => $voucherNumber,
                'type' => 'receipt',
                'amount' => $validated['amount'],
                'payment_method' => 'bank_transfer',
                'voucher_date' => $validated['return_date'],
                'notes' => 'سند قبض تحصيل عائد استثمار: '.$lockedInvestment->title,
            ]);

            $entry = $accountingService->createJournalEntry(
                date: $validated['return_date'],
                description: 'تحصيل عائد استثمار: '.$lockedInvestment->title,
                lines: [
                    ['account_id' => $bankAccount->id, 'debit' => $validated['amount'], 'credit' => 0, 'memo' => 'إيداع عائد استثمار بالبنك'],
                    ['account_id' => $revenueAccount->id, 'debit' => 0, 'credit' => $validated['amount'], 'memo' => $validated['notes'] ?? 'إثبات إيراد الاستثمار'],
                ],
                referenceType: 'App\Models\Investment',
                referenceId: $lockedInvestment->id
            );

            $voucher->update(['journal_entry_id' => $entry->id]);

            return $entry->id;
        });

        return redirect()->route('accounting.voucher.print', [
            'id' => $entry_id,
            'law_text' => 'تم تحصيل وإضافة العوائد الاستثمارية لحسابات الصندوق.',
        ])->with('success', 'تم تحصيل العائد وتوليد القيد المحاسبي بنجاح.');
    }

    public function destroy(
        Investment $investment,
        ?FinancialPeriodService $periods = null,
        ?AccountingService $accountingService = null
    ) {
        $periods = $periods ?? app(FinancialPeriodService::class);
        $accountingService = $accountingService ?? app(AccountingService::class);

        $startDate = $investment->start_date?->format('Y-m-d') ?? now()->format('Y-m-d');
        $periods->assertOpen($startDate);

        $entries = JournalEntry::where(function ($q) use ($investment) {
            $q->whereIn('reference_type', [Investment::class, 'App\Models\Investment'])
                ->where('reference_id', $investment->id);
        })
            ->where('status', '!=', 'reversed')
            ->get();

        foreach ($entries as $entry) {
            $periods->assertOpen($entry->date);
        }

        DB::transaction(function () use ($investment, $entries, $accountingService) {
            foreach ($entries as $entry) {
                $accountingService->reverseJournalEntry(
                    $entry,
                    "إلغاء أثر قيد استثمار محذوف: {$investment->title}"
                );
            }

            \App\Models\AuditLog::create([
                'user_id' => auth()->id(),
                'action' => 'investment.delete',
                'auditable_type' => Investment::class,
                'auditable_id' => $investment->id,
                'metadata' => [
                    'title' => $investment->title,
                    'reversed_entries_count' => $entries->count(),
                ],
            ]);

            $investment->delete();
        });

        return redirect()->route('investments.index')->with('success', 'تم حذف سجل الاستثمار وعكس كافة القيود المحاسبية المرتبطة به بنجاح.');
    }
}
