<?php

namespace App\Http\Controllers;

use App\FinancialPeriodService;
use App\Models\Member;
use App\Models\MemberSubscriptionEnrollment;
use App\Models\PaymentMethod;
use App\Models\Voucher;
use App\Services\AccountingService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SubscriptionEnrollmentController extends Controller
{
    public function index(): View
    {
        $enrollments = MemberSubscriptionEnrollment::with('member')->latest('start_date')->paginate(20);

        return view('subscriptions.enrollments.index', compact('enrollments'));
    }

    public function create(): View
    {
        $members = Member::query()
            ->whereDoesntHave('subscriptionEnrollment')
            ->orderBy('name')
            ->get(['id', 'name', 'employee_id', 'national_id', 'birth_date', 'is_seconded']);

        return view('subscriptions.enrollments.create', compact('members'));
    }

    public function store(Request $request, FinancialPeriodService $periods, AccountingService $accountingService)
    {
        $validated = $request->validate([
            'member_id' => 'required|exists:members,id|unique:member_subscription_enrollments,member_id',
            'first_payment_date' => 'required|date',
            'payment_method' => PaymentMethod::validationRule(),
            'notes' => 'nullable|string|max:500',
        ]);
        $periods->assertOpen($validated['first_payment_date']);

        $member = Member::findOrFail($validated['member_id']);
        $paymentDate = Carbon::parse($validated['first_payment_date']);
        $salary = $member->activeSalaryAsOf($paymentDate);
        $age = $member->birth_date?->diffInYears($paymentDate) ?? 0;
        $rate = DB::table('contribution_rates')
            ->where('age_from', '<=', $age)
            ->where('age_to', '>=', $age)
            ->first();
        $ageRate = $rate
            ? (float) ($member->is_seconded ? $rate->full_rate : $rate->member_rate)
            : (float) $member->deduction_percentage;
        $initialAmount = round($salary * (0.50 + ($ageRate / 100)), 2);

        $entry_id = DB::transaction(function () use ($member, $validated, $paymentDate, $salary, $ageRate, $initialAmount, $accountingService) {
            $enrollment = MemberSubscriptionEnrollment::create([
                'member_id' => $member->id,
                'start_date' => $paymentDate,
                'first_payment_date' => $paymentDate,
                'salary_at_enrollment' => $salary,
                'salary_share_percentage' => 50,
                'age_rate_percentage' => $ageRate,
                'initial_claim_amount' => $initialAmount,
                'status' => 'active',
                'notes' => $validated['notes'] ?? null,
            ]);

            $voucher = Voucher::create([
                'voucher_number' => app(\App\Services\SequenceService::class)->nextVoucherNumber('receipt', $paymentDate),
                'type' => 'receipt',
                'amount' => $initialAmount,
                'member_id' => $member->id,
                'payment_method' => $validated['payment_method'],
                'voucher_date' => $paymentDate,
                'notes' => 'سداد أول اشتراك للعضو وتأسيس الاشتراك رقم '.$enrollment->id,
            ]);

            // ==========================================
            // التوجيه المحاسبي الآلي (سند القبض)
            // ==========================================

            $bankAccount = PaymentMethod::resolveAccount($validated['payment_method'], 'default_bank', '1101');
            $subscriptionAccount = fund_account('subscriptions_revenue', '4101');

            // 2. إنشاء القيد
            $entry = $accountingService->createJournalEntry(
                date: $paymentDate->format('Y-m-d'),
                description: 'تأسيس وتحصيل اشتراك للعضو: '.$member->name,
                lines: [
                    // الطرف المدين (البنك زاد)
                    [
                        'account_id' => $bankAccount->id,
                        'debit' => $initialAmount,
                        'credit' => 0,
                        'memo' => 'تحصيل أول دفعة اشتراك '.($validated['payment_method'] === 'cash' ? 'نقداً' : 'تحويل/شيك'),
                    ],
                    // الطرف الدائن (الإيرادات زادت)
                    [
                        'account_id' => $subscriptionAccount->id,
                        'debit' => 0,
                        'credit' => $initialAmount,
                        'memo' => 'إثبات إيرادات الاشتراكات للعضو',
                    ],
                ],
                referenceType: 'App\Models\MemberSubscriptionEnrollment',
                referenceId: $enrollment->id
            );

            $voucher->update(['journal_entry_id' => $entry->id]);

            return $entry->id;
        });

        // 3. التوجيه لصفحة طباعة السند (سند قبض محاسبي)
        return redirect()->route('accounting.voucher.print', [
            'id' => $entry_id,
            'law_text' => 'تم تحصيل الدفعة التأسيسية لاشتراك العضو المذكور وفقاً للنسب المقررة بلائحة الصندوق.',
        ])->with('success', 'تم تأسيس الاشتراك وإنشاء سند القبض المحاسبي بنجاح.');
    }

    public function show(MemberSubscriptionEnrollment $subscriptionEnrollment): View
    {
        $subscriptionEnrollment->load('member');

        return view('subscriptions.enrollments.show', compact('subscriptionEnrollment'));
    }

    public function edit(MemberSubscriptionEnrollment $subscriptionEnrollment): View
    {
        return view('subscriptions.enrollments.edit', compact('subscriptionEnrollment'));
    }

    public function update(Request $request, MemberSubscriptionEnrollment $subscriptionEnrollment): RedirectResponse
    {
        $validated = $request->validate([
            'status' => 'required|in:active,suspended,exempt,unpaid_leave,ended',
            'notes' => 'nullable|string|max:500',
        ]);
        $subscriptionEnrollment->update($validated);

        return redirect()->route('subscription-enrollments.index')->with('success', 'تم تحديث حالة الاشتراك.');
    }

    public function destroy(MemberSubscriptionEnrollment $subscriptionEnrollment): RedirectResponse
    {
        return back()->withErrors(['error' => 'لا يُحذف تأسيس الاشتراك؛ غيّر حالته إلى منتهٍ لحفظ السجل.']);
    }
}
