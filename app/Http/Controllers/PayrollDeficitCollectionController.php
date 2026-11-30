<?php

namespace App\Http\Controllers;

use App\FinancialPeriodService;
use App\Models\Account;
use App\Models\AuditLog;
use App\Models\Member;
use App\Models\PaymentMethod;
use App\Models\Voucher;
use App\Services\AccountingService;
use App\Services\SequenceService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PayrollDeficitCollectionController extends Controller
{
    public function index(Request $request): View
    {
        $suspenseDeficit = Account::where('code', '1205')->first();

        $balance = 0.0;
        if ($suspenseDeficit) {
            $totalDebit = (float) DB::table('journal_entry_lines')->where('account_id', $suspenseDeficit->id)->sum('debit');
            $totalCredit = (float) DB::table('journal_entry_lines')->where('account_id', $suspenseDeficit->id)->sum('credit');
            $balance = round($totalDebit - $totalCredit, 2);
        }

        $collections = Voucher::where('type', 'receipt')
            ->where(function ($q) {
                $q->where('notes', 'like', '%1205%')
                    ->orWhere('notes', 'like', '%عجز استقطاعات%');
            })
            ->latest('voucher_date')
            ->paginate(20);

        return view('payroll-reconciliation.collections.index', compact('collections', 'balance', 'suspenseDeficit'));
    }

    public function create(): View
    {
        $suspenseDeficit = Account::where('code', '1205')->first();
        $balance = 0.0;
        if ($suspenseDeficit) {
            $totalDebit = (float) DB::table('journal_entry_lines')->where('account_id', $suspenseDeficit->id)->sum('debit');
            $totalCredit = (float) DB::table('journal_entry_lines')->where('account_id', $suspenseDeficit->id)->sum('credit');
            $balance = round($totalDebit - $totalCredit, 2);
        }

        $members = Member::select('id', 'name', 'national_id', 'employee_id')->orderBy('name')->get();

        return view('payroll-reconciliation.collections.create', compact('balance', 'members'));
    }

    public function store(Request $request, AccountingService $accountingService, FinancialPeriodService $financialPeriodService, SequenceService $sequenceService)
    {
        $request->validate([
            'payer_type' => 'required|in:member,employer,other',
            'payer_name' => 'required|string|max:255',
            'member_id' => 'nullable|required_if:payer_type,member|exists:members,id',
            'amount' => 'required|numeric|min:0.01',
            'payment_method' => PaymentMethod::validationRule(),
            'collection_date' => 'required|date',
            'receipt_number' => 'nullable|string|max:100',
            'notes' => 'required|string|max:500',
        ]);

        $financialPeriodService->assertOpen(Carbon::parse($request->collection_date));

        $amount = round((float) $request->amount, 2);

        return DB::transaction(function () use ($request, $amount, $accountingService, $sequenceService) {
            $suspenseDeficit = Account::firstOrCreate(
                ['code' => '1205'],
                ['name' => 'عجز استقطاعات رواتب (حساب وسيط)', 'type' => 'asset', 'is_active' => true]
            );

            try {
                $bankAccount = PaymentMethod::resolveAccount($request->payment_method, 'default_bank', '1101');
            } catch (\Throwable) {
                $bankAccount = Account::firstOrCreate(
                    ['code' => '1101'],
                    ['name' => 'البنك الجاري', 'type' => 'asset', 'is_active' => true]
                );
            }

            $voucherNumber = $sequenceService->nextVoucherNumber('receipt', $request->collection_date);

            $voucher = Voucher::create([
                'voucher_number' => $voucherNumber,
                'type' => 'receipt',
                'amount' => $amount,
                'member_id' => $request->payer_type === 'member' ? $request->member_id : null,
                'payment_method' => $request->payment_method,
                'voucher_date' => $request->collection_date,
                'notes' => "تحصيل وتوريد سداد عجز استقطاعات رواتب (حساب 1205) من: {$request->payer_name} - {$request->notes}".($request->receipt_number ? " [إيصال: {$request->receipt_number}]" : ''),
                'created_by' => auth()->id(),
            ]);

            $entry = $accountingService->createJournalEntry(
                date: $request->collection_date,
                description: "تحصيل وسداد عجز استقطاعات رواتب من: {$request->payer_name} (سند قبض: {$voucherNumber})",
                lines: [
                    [
                        'account_id' => $bankAccount->id,
                        'debit' => $amount,
                        'credit' => 0,
                        'memo' => 'إيداع بنكي / توريد بالخزينة لسداد العجز',
                    ],
                    [
                        'account_id' => $suspenseDeficit->id,
                        'debit' => 0,
                        'credit' => $amount,
                        'memo' => "تخفيض وإقفال رصيد عجز الاستقطاعات (1205) المسدد من {$request->payer_name}",
                    ],
                ],
                referenceType: 'App\Models\Voucher',
                referenceId: $voucher->id
            );

            $voucher->update(['journal_entry_id' => $entry->id]);

            AuditLog::create([
                'user_id' => auth()->id(),
                'action' => 'payroll_deficit_collection_created',
                'route_name' => 'payroll_reconciliation.collections.store',
                'method' => 'POST',
                'response_status' => 200,
                'ip_address' => request()->ip(),
                'auditable_type' => Voucher::class,
                'auditable_id' => $voucher->id,
                'input' => request()->except(['_token']),
                'metadata' => [
                    'voucher_id' => $voucher->id,
                    'journal_entry_id' => $entry->id,
                    'amount' => $amount,
                    'payer' => $request->payer_name,
                ],
            ]);

            return redirect()->route('payroll_reconciliation.collections.index')
                ->with('success', "تم تسجيل واستخراج سند قبض تحصيل العجز (#{$voucherNumber}) وتوليد قيد يومية متزن (#{$entry->id}) بنجاح.");
        });
    }
}
