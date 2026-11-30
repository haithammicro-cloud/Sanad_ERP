<?php

namespace App\Http\Controllers;

use App\FinancialPeriodService;
use App\Models\Account;
use App\Models\AuditLog;
use App\Models\Checkbook;
use App\Models\Member;
use App\Models\PaymentMethod;
use App\Models\Voucher;
use App\Services\AccountingService;
use App\Services\CheckDisbursementService;
use App\Services\SequenceService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RefundController extends Controller
{
    public function index(Request $request): View
    {
        $suspenseSurplus = Account::where('code', '2205')->first();

        $balance = 0.0;
        if ($suspenseSurplus) {
            $totalCredit = (float) DB::table('journal_entry_lines')->where('account_id', $suspenseSurplus->id)->sum('credit');
            $totalDebit = (float) DB::table('journal_entry_lines')->where('account_id', $suspenseSurplus->id)->sum('debit');
            $balance = round($totalCredit - $totalDebit, 2);
        }

        $refunds = Voucher::where('notes', 'like', '%2205%')
            ->orWhere('notes', 'like', '%أمانات وزيادات%')
            ->latest('voucher_date')
            ->paginate(20);

        return view('payroll-reconciliation.refunds.index', compact('refunds', 'balance', 'suspenseSurplus'));
    }

    public function create(): View
    {
        $suspenseSurplus = Account::where('code', '2205')->first();
        $balance = 0.0;
        if ($suspenseSurplus) {
            $totalCredit = (float) DB::table('journal_entry_lines')->where('account_id', $suspenseSurplus->id)->sum('credit');
            $totalDebit = (float) DB::table('journal_entry_lines')->where('account_id', $suspenseSurplus->id)->sum('debit');
            $balance = round($totalCredit - $totalDebit, 2);
        }

        $members = Member::select('id', 'name', 'national_id', 'employee_id')->orderBy('name')->get();
        $checkbooks = Checkbook::where('status', 'active')->with(['bank', 'checks' => fn ($q) => $q->where('status', 'available')])->get();

        return view('payroll-reconciliation.refunds.create', compact('balance', 'members', 'checkbooks'));
    }

    public function store(Request $request, AccountingService $accountingService, FinancialPeriodService $financialPeriodService, SequenceService $sequenceService)
    {
        $request->validate([
            'beneficiary_type' => 'required|in:member,non_member',
            'beneficiary_name' => 'required|string|max:255',
            'member_id' => 'nullable|required_if:beneficiary_type,member|exists:members,id',
            'amount' => 'required|numeric|min:0.01',
            'payment_method' => PaymentMethod::validationRule(),
            'checkbook_id' => 'nullable|exists:checkbooks,id',
            'refund_date' => 'required|date',
            'notes' => 'required|string|max:500',
            'check_number' => 'nullable|string|max:50',
            'manual_check_number' => 'nullable|string|max:50',
        ]);

        $financialPeriodService->assertOpen(Carbon::parse($request->refund_date));

        $amount = round((float) $request->amount, 2);

        return DB::transaction(function () use ($request, $amount, $accountingService, $sequenceService) {
            $suspenseSurplus = Account::firstOrCreate(
                ['code' => '2205'],
                ['name' => 'أمانات وزيادات استقطاعات رواتب (حساب وسيط)', 'type' => 'liability', 'is_active' => true]
            );

            try {
                $bankAccount = PaymentMethod::resolveAccount($request->payment_method, 'default_bank', '1101');
            } catch (\Throwable) {
                $bankAccount = Account::firstOrCreate(
                    ['code' => '1101'],
                    ['name' => 'البنك الجاري', 'type' => 'asset', 'is_active' => true]
                );
            }

            $voucherNumber = $sequenceService->nextVoucherNumber('payment', $request->refund_date);
            $issuedCheck = null;
            $checkNote = '';

            if ($request->payment_method === 'cheque') {
                $checkbookId = $request->input('checkbook_id');
                $manualCheckNumber = $request->input('check_number') ?: ($request->input('manual_check_number') ?: null);
                $book = $checkbookId ? Checkbook::find($checkbookId) : Checkbook::where('status', 'active')->first();
                if ($book) {
                    $issuedCheck = app(CheckDisbursementService::class)->issueCheck(
                        checkbook: $book,
                        amount: $amount,
                        beneficiaryName: $request->beneficiary_name,
                        nationalId: null,
                        relationship: 'رد أمانات وزيادات رواتب',
                        writingDate: $request->refund_date,
                        manualCheckNumber: $manualCheckNumber
                    );
                    $checkNote = " (شيك رقم: {$issuedCheck->check_number})";
                }
            }

            $voucher = Voucher::create([
                'voucher_number' => $voucherNumber,
                'type' => 'payment',
                'amount' => $amount,
                'member_id' => $request->beneficiary_type === 'member' ? $request->member_id : null,
                'check_id' => $issuedCheck?->id,
                'payment_method' => $request->payment_method,
                'voucher_date' => $request->refund_date,
                'notes' => "صرف واسترداد مبالغ أمانات وزيادات رواتب (حساب 2205) إلى المستفيد: {$request->beneficiary_name} - {$request->notes}{$checkNote}",
                'created_by' => auth()->id(),
            ]);

            $entry = $accountingService->createJournalEntry(
                date: $request->refund_date,
                description: "صرف واسترداد أمانات وزيادات استقطاعات رواتب للمستفيد: {$request->beneficiary_name} (سند صرف: {$voucherNumber})",
                lines: [
                    [
                        'account_id' => $suspenseSurplus->id,
                        'debit' => $amount,
                        'credit' => 0,
                        'memo' => "تخفيض حساب وسيط الأمانات والزيادات (2205) لصالح {$request->beneficiary_name}",
                    ],
                    [
                        'account_id' => $bankAccount->id,
                        'debit' => 0,
                        'credit' => $amount,
                        'memo' => 'صرف نقدي / تحويل بنكي للمستفيد',
                    ],
                ],
                referenceType: 'App\Models\Voucher',
                referenceId: $voucher->id
            );

            $voucher->update(['journal_entry_id' => $entry->id]);

            AuditLog::create([
                'user_id' => auth()->id(),
                'action' => 'payroll_surplus_refund_created',
                'route_name' => 'payroll_reconciliation.refunds.store',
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
                    'beneficiary' => $request->beneficiary_name,
                ],
            ]);

            return redirect()->route('payroll_reconciliation.refunds.index')
                ->with('success', "تم تسجيل واستخراج سند صرف استرداد الأمانات (#{$voucherNumber}) وتوليد قيد يومية متزن (#{$entry->id}) بنجاح.");
        });
    }
}
