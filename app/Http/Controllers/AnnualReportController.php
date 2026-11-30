<?php

namespace App\Http\Controllers;

use App\Models\BenefitClaim;
use App\Models\JournalEntryLine;
use App\Models\Loan;
use App\Models\MonthlySubscription;
use App\Models\Voucher;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AnnualReportController extends Controller
{
    public function index(Request $request): View
    {
        $year = (int) $request->input('year', now()->year);
        $vouchers = Voucher::query()->whereYear('voucher_date', $year)->get();
        $claims = BenefitClaim::query()->whereYear('settlement_date', $year)->get();
        $loans = Loan::query()->whereYear('loan_date', $year)->get();
        $subscriptions = MonthlySubscription::query()->where('year', $year)->where('is_paid', true)->sum('subscription_amount');

        // مطابقة الاشتراكات مع حساب الإيرادات بالدفتر 4101 (T-49)
        $subscriptionAccount = null;
        try {
            $subscriptionAccount = fund_account('subscriptions_revenue', '4101');
        } catch (\Throwable) {
        }

        $glSubscriptionRevenue = 0.0;
        if ($subscriptionAccount) {
            $glSubscriptionRevenue = (float) JournalEntryLine::where('account_id', $subscriptionAccount->id)
                ->whereHas('journalEntry', function ($q) use ($year) {
                    $q->whereYear('date', $year);
                })
                ->selectRaw('COALESCE(SUM(credit) - SUM(debit), 0) as net')
                ->value('net');
        }

        $subscriptionReconciliationDifference = round((float) $subscriptions - (float) $glSubscriptionRevenue, 2);

        $monthly = collect(range(1, 12))->mapWithKeys(function (int $month) use ($vouchers): array {
            $items = $vouchers->filter(fn ($voucher): bool => (int) $voucher->voucher_date->format('n') === $month);

            return [$month => [
                'receipts' => (float) $items->where('type', 'receipt')->sum('amount'),
                'payments' => (float) $items->where('type', 'payment')->sum('amount'),
            ]];
        });

        return view('reports.annual', [
            'year' => $year,
            'totalReceipts' => (float) $vouchers->where('type', 'receipt')->sum('amount'),
            'totalPayments' => (float) $vouchers->where('type', 'payment')->sum('amount'),
            'paidClaims' => $claims->where('status', 'paid')->count(),
            'approvedLoans' => $loans->whereIn('status', ['approved', 'active', 'completed'])->count(),
            'paidSubscriptions' => (float) $subscriptions,
            'glSubscriptionRevenue' => (float) $glSubscriptionRevenue,
            'subscriptionReconciliationDifference' => $subscriptionReconciliationDifference,
            'monthly' => $monthly,
        ]);
    }
}
