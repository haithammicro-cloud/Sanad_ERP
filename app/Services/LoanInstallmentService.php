<?php

namespace App\Services;

use App\Enums\InstallmentStatus;
use App\Models\ActuarialStudy;
use App\Models\AuditLog;
use App\Models\JournalEntryLine;
use App\Models\LoanInstallment;
use App\Models\Setting;
use App\Models\Voucher;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class LoanInstallmentService
{
    public function __construct(
        protected AccountingService $accountingService
    ) {}

    /**
     * تحصيل قسط قرض فردي وإصدار سنده وقيده المحاسبي
     *
     * @deprecated LN-13: يُفضل استخدام مسار updateInstallment وcreateInstallmentJournalEntry لتوحيد قنوات التحصيل الدفترية.
     */
    public function payInstallment(int $installmentId): array
    {
        return DB::transaction(function () use ($installmentId) {
            $installment = LoanInstallment::with('loan.member')->lockForUpdate()->findOrFail($installmentId);

            if ($installment->status === 'paid') {
                throw new RuntimeException('هذا القسط مسدد بالفعل وتمت محاسبته.');
            }

            $loan = $installment->loan;
            $member = $loan->member;

            // 1. فحص إغلاق الفترة المالية لتاريخ السداد
            app(\App\FinancialPeriodService::class)->assertOpen(now()->format('Y-m-d'));

            // 2. فحص مبدأ الفصل بين المهام (Maker-Checker)
            if ($loan) {
                \App\Traits\HasApproval::checkNotSelf(
                    $loan->created_by,
                    auth()->id(),
                    "تحصيل قسط القرض رقم {$loan->id}"
                );
            }

            $bankAccount = fund_account('default_bank', '1101');
            $loanAccount = fund_account('loans_asset', '1103');
            $interestAccount = fund_account('loan_admin_fees_revenue', '4104');
            $penaltyAccount = fund_account('delay_interest_revenue', '4105');

            $totalAmount = (float) bcadd(bcadd((string) $installment->principal_amount, (string) $installment->interest_amount, 4), (string) ($installment->delay_penalty ?? 0), 2);
            $lines = [];

            $lines[] = [
                'account_id' => $bankAccount->id,
                'debit' => $totalAmount,
                'credit' => 0,
                'memo' => 'تحصيل قسط قرض رقم ('.$installment->installment_number.') للعضو: '.$member->name,
            ];

            $lines[] = [
                'account_id' => $loanAccount->id,
                'debit' => 0,
                'credit' => $installment->principal_amount,
                'memo' => 'سداد جزء من أصل القرض',
            ];

            if ($installment->interest_amount > 0) {
                $lines[] = [
                    'account_id' => $interestAccount->id,
                    'debit' => 0,
                    'credit' => $installment->interest_amount,
                    'memo' => 'إيراد فوائد القسط رقم '.$installment->installment_number,
                ];
            }

            if ($installment->delay_penalty > 0) {
                $lines[] = [
                    'account_id' => $penaltyAccount->id,
                    'debit' => 0,
                    'credit' => $installment->delay_penalty,
                    'memo' => 'إيراد غرامات تأخير',
                ];
            }

            $voucher = Voucher::create([
                'voucher_number' => app(\App\Services\SequenceService::class)->nextVoucherNumber('receipt', now()->format('Y-m-d')),
                'type' => 'receipt',
                'amount' => $totalAmount,
                'member_id' => $member->id,
                'payment_method' => 'bank_transfer',
                'voucher_date' => now()->format('Y-m-d'),
                'notes' => 'تحصيل قسط قرض رقم ('.$installment->installment_number.') للعضو: '.$member->name,
            ]);

            $entry = $this->accountingService->createJournalEntry(
                date: now()->format('Y-m-d'),
                description: 'تحصيل قسط القرض رقم ('.$installment->installment_number.') للعضو: '.$member->name,
                lines: $lines,
                referenceType: LoanInstallment::class,
                referenceId: $installment->id
            );

            $voucher->update(['journal_entry_id' => $entry->id]);

            $installment->update([
                'status' => 'paid',
                'is_paid' => 1,
                'paid_date' => now()->format('Y-m-d'),
                'paid_at' => now()->format('Y-m-d'),
                'journal_entry_id' => $entry->id,
            ]);

            $unpaidCount = $loan->installments()->where('status', '!=', 'paid')->count();
            if ($unpaidCount === 0) {
                $loan->update(['status' => 'completed']);
            }

            return [
                'installment' => $installment,
                'voucher' => $voucher,
                'journal_entry' => $entry,
            ];
        });
    }

    /**
     * احتساب وتطبيق غرامات التأخير اللائحية على الأقساط المتأخرة وفق اللائحة والدراسة الاكتوارية
     */
    public function applyDelayPenalties(): array
    {
        $today = Carbon::today();
        $overdueInstallments = LoanInstallment::whereIn('status', ['pending', 'delayed'])
            ->where('due_date', '<', $today)
            ->get();

        $enablePenalty = (bool) $this->settingValue('enable_loan_delay_penalty', false, $today);
        $enableOpportunityCost = (bool) $this->settingValue('enable_loan_opportunity_cost', ! $enablePenalty, $today);

        // حوكمة التفعيل المزدوج وتسجيل تنبيه رقابي صريح (LN-10)
        if ($enablePenalty && $enableOpportunityCost) {
            Log::warning('تنبيه رقابي: تفعيل مزدوج لغرامة التأخير وعائد الفرصة البديلة معاً على الأقساط المتأخرة.');
        }

        $penaltyRate = (float) $this->settingValue('loan_delay_penalty_percentage', 5.00, $today);
        $opportunityRate = (float) $this->settingValue('loan_delay_rate', 12.5, $today);

        $calcMode = (string) $this->settingValue('loan_delay_calculation_mode', 'monthly_cumulative', $today);
        $calcBase = (string) $this->settingValue('loan_delay_base', 'principal', $today);

        $updatedCount = 0;
        $totalPenalties = 0.0;

        foreach ($overdueInstallments as $installment) {
            $baseAmount = $calcBase === 'total'
                ? bcadd((string) $installment->principal_amount, (string) $installment->interest_amount, 4)
                : (string) $installment->principal_amount;

            $totalPenalty = '0.0000';
            $dueDate = Carbon::parse($installment->due_date);
            $monthsDelayed = max(1, (int) $dueDate->diffInMonths($today));

            // 1. حساب غرامة التأخير اللائحية (إذا كانت مفعلة)
            if ($enablePenalty) {
                if ($calcMode === 'flat_on_overdue_total') {
                    $rateFraction = bcdiv((string) $penaltyRate, '100', 4);
                    $penaltyPart = bcmul($baseAmount, $rateFraction, 4);
                    $totalPenalty = bcadd($totalPenalty, $penaltyPart, 4);
                } else {
                    $rateMonths = bcmul((string) $penaltyRate, (string) $monthsDelayed, 4);
                    $rateFraction = bcdiv($rateMonths, '100', 4);
                    $penaltyPart = bcmul($baseAmount, $rateFraction, 4);
                    $totalPenalty = bcadd($totalPenalty, $penaltyPart, 4);
                }
            }

            // 2. حساب عائد استثمار الفرصة البديلة (إذا كان مفعلاً)
            if ($enableOpportunityCost) {
                // تحديد معدل استثمار الفرصة البديلة الساري في تاريخ استحقاق القسط تاريخياً (SET-04 / LN-09)
                $installmentOpportunityRate = (float) $this->settingValue('loan_delay_rate', $opportunityRate, $dueDate);

                if ($calcMode === 'flat_on_overdue_total') {
                    $rateFraction = bcdiv((string) $installmentOpportunityRate, '100', 4);
                    $oppPart = bcmul($baseAmount, $rateFraction, 4);
                    $totalPenalty = bcadd($totalPenalty, $oppPart, 4);
                } elseif ($calcMode === 'annual_cumulative') {
                    $daysDelayed = (string) $dueDate->diffInDays($today);
                    $yearsDelayed = bcdiv($daysDelayed, '365.25', 4);
                    if (bccomp($yearsDelayed, '1', 4) < 0) {
                        $yearsDelayed = '1.0000';
                    }
                    $rateYears = bcmul((string) $installmentOpportunityRate, $yearsDelayed, 4);
                    $rateFraction = bcdiv($rateYears, '100', 4);
                    $oppPart = bcmul($baseAmount, $rateFraction, 4);
                    $totalPenalty = bcadd($totalPenalty, $oppPart, 4);
                } else {
                    $rateMonths = bcmul((string) $installmentOpportunityRate, (string) $monthsDelayed, 4);
                    $rateFraction = bcdiv($rateMonths, '100', 4);
                    $oppPart = bcmul($baseAmount, $rateFraction, 4);
                    $totalPenalty = bcadd($totalPenalty, $oppPart, 4);
                }
            }

            $roundedPenalty = round((float) $totalPenalty, 2);
            $installment->update([
                'delay_penalty' => $roundedPenalty,
                'status' => 'delayed',
            ]);

            $updatedCount++;
            $totalPenalties = (float) bcadd((string) $totalPenalties, (string) $roundedPenalty, 2);
        }

        return [
            'updated_count' => $updatedCount,
            'total_penalties' => $totalPenalties,
        ];
    }

    public function settingValue(string $key, mixed $fallback, Carbon|\DateTimeInterface|string|null $date = null): mixed
    {
        $d = $date ? Carbon::parse($date) : Carbon::today();

        // 1. الأسبقية الأولى: الدراسة الاكتوارية السارية تاريخياً في تاريخ العملية (SET-04 / LN-09 / P0-2)
        $studyRes = app(FundConfigService::class)->actuarialStudyResolutionAsOf($d);
        $study = $studyRes['study'] ?? null;
        if ($study) {
            if ($key === 'loan_delay_rate' && $study->loan_delay_penalty_rate !== null) {
                return (float) $study->loan_delay_penalty_rate;
            }
            if ($key === 'loan_interest_rate' && $study->loan_interest_rate !== null) {
                return (float) $study->loan_interest_rate;
            }
            if (($key === 'loan_max_duration_months' || $key === 'loan_max_term_months') && $study->max_loan_duration_months !== null) {
                return (int) $study->max_loan_duration_months;
            }
            if ($key === 'max_loan_percentage_member' && $study->max_loan_percentage_of_contributions !== null) {
                return (float) $study->max_loan_percentage_of_contributions;
            }
        }

        $bylawKey = match ($key) {
            'loan_max_duration_months' => 'loan_max_term_months',
            'loan_max_term_months' => 'loan_max_duration_months',
            default => $key,
        };

        // 2. الأسبقية الثانية: جدول الإعدادات التشغيلية النشطة في النظام (Settings)
        $settingVal = Setting::where('key', $key)->value('value');
        if ($settingVal === null && $bylawKey !== $key) {
            $settingVal = Setting::where('key', $bylawKey)->value('value');
        }
        if ($settingVal !== null) {
            return is_numeric($settingVal) ? (float) $settingVal : $settingVal;
        }

        // 3. الأسبقية الثالثة: النسخة اللائحية السارية وقواعد اللائحة التأسيسية 1994 (FundConfigService::ruleAsOf)
        try {
            $ruleVal = app(FundConfigService::class)->ruleAsOf($key, $d, null);
        } catch (\App\Exceptions\BylawRuleMissingException $e) {
            $ruleVal = null;
        }

        if ($ruleVal === null && $bylawKey !== $key) {
            try {
                $ruleVal = app(FundConfigService::class)->ruleAsOf($bylawKey, $d, null);
            } catch (\App\Exceptions\BylawRuleMissingException $e) {
                $ruleVal = null;
            }
        }

        if ($ruleVal !== null) {
            return is_numeric($ruleVal) ? (float) $ruleVal : $ruleVal;
        }

        // 4. القيمة الاحتياطية
        return $fallback;
    }

    /**
     * إنشاء قيد تحصيل القسط وسند القبض
     */
    public function createInstallmentJournalEntry($installment, $paidDate = null, $paidAmount = null, $penalty = 0): ?int
    {
        $paidDate = $paidDate ?? now()->format('Y-m-d');

        // فحص إغلاق الفترة المالية لتاريخ التحصيل
        app(\App\FinancialPeriodService::class)->assertOpen($paidDate);

        // إذا كان القسط مسدداً بالكامل ولم يُمرر مبلغ محدد، لا نكرر القيد
        if ($paidAmount === null && ! empty($installment->journal_entry_id) && (bool) $installment->is_paid) {
            return $installment->journal_entry_id;
        }
        $member = $installment->loan->member;

        $principal = (string) ($installment->principal_amount ?? '0');
        $interest = (string) ($installment->interest_amount ?? '0');
        $penalty = (string) ($penalty ?? '0');

        if ($paidAmount !== null && bccomp((string) $paidAmount, '0', 4) > 0) {
            $totalCollected = bcadd((string) $paidAmount, $penalty, 2);
        } else {
            $totalCollected = bcadd(bcadd($principal, $interest, 4), $penalty, 2);
        }

        if (bccomp($totalCollected, '0', 2) <= 0) {
            return null;
        }

        $debitAccount = fund_account('default_bank', '1101');
        $loanPrincipalAccount = fund_account('loans_asset', '1103');
        $interestIncomeAccount = fund_account('loan_admin_fees_revenue', '4104');
        $penaltyAccount = fund_account('delay_interest_revenue', '4105');

        // حساب المبالغ الدائنة المحققة مسبقاً لهذا القسط لتجنب تكرار احتساب الفوائد أو الغرامات
        $alreadyCreditedInterest = 0.0;
        $alreadyCreditedPenalty = 0.0;
        if (! empty($installment->id)) {
            $alreadyCreditedInterest = (float) (JournalEntryLine::whereHas('journalEntry', function ($q) use ($installment) {
                $q->where('reference_type', LoanInstallment::class)
                    ->where('reference_id', $installment->id)
                    ->where('status', '!=', 'reversed');
            })->where('account_id', $interestIncomeAccount?->id)->sum('credit') ?? 0);

            $alreadyCreditedPenalty = (float) (JournalEntryLine::whereHas('journalEntry', function ($q) use ($installment) {
                $q->where('reference_type', LoanInstallment::class)
                    ->where('reference_id', $installment->id)
                    ->where('status', '!=', 'reversed');
            })->where('account_id', $penaltyAccount?->id)->sum('credit') ?? 0);
        }

        $remainingPenalty = max(0.0, (float) bcsub($penalty, (string) $alreadyCreditedPenalty, 4));
        $creditPenalty = bccomp((string) $remainingPenalty, (string) $totalCollected, 2) > 0 ? (string) $totalCollected : (string) $remainingPenalty;
        $remaining = bcsub((string) $totalCollected, (string) $creditPenalty, 2);

        $remainingInterest = max(0.0, (float) bcsub($interest, (string) $alreadyCreditedInterest, 4));
        $creditInterest = bccomp((string) $remainingInterest, (string) $remaining, 2) > 0 ? (string) $remaining : (string) $remainingInterest;
        $creditPrincipal = bcsub((string) $remaining, (string) $creditInterest, 2);

        $totalCollected = (float) $totalCollected;
        $creditPrincipal = (float) $creditPrincipal;
        $creditInterest = (float) $creditInterest;
        $creditPenalty = (float) $creditPenalty;

        return DB::transaction(function () use ($installment, $member, $paidDate, $totalCollected, $creditPrincipal, $creditInterest, $creditPenalty, $debitAccount, $loanPrincipalAccount, $interestIncomeAccount, $penaltyAccount) {
            $memberName = $member ? $member->name : 'غير محدد';
            $desc = "تحصيل القسط رقم ({$installment->installment_number}) للقرض رقم ({$installment->loan_id}) - العضو: {$memberName}";

            $voucherNumber = app(\App\Services\SequenceService::class)->nextVoucherNumber('receipt', $paidDate);

            $voucher = Voucher::create([
                'voucher_number' => $voucherNumber,
                'type' => 'receipt',
                'amount' => $totalCollected,
                'member_id' => $member?->id,
                'payment_method' => 'bank_transfer',
                'voucher_date' => $paidDate,
                'notes' => $desc,
            ]);

            $lines = [];
            $lines[] = [
                'account_id' => $debitAccount->id,
                'debit' => $totalCollected,
                'credit' => 0,
                'memo' => "إيداع تحصيل قسط قرض العضو: {$memberName}",
            ];

            if ($creditPrincipal > 0) {
                $lines[] = [
                    'account_id' => $loanPrincipalAccount->id,
                    'debit' => 0,
                    'credit' => $creditPrincipal,
                    'memo' => "سداد أصل قسط القرض - {$memberName}",
                ];
            }
            if ($creditInterest > 0) {
                $lines[] = [
                    'account_id' => $interestIncomeAccount->id,
                    'debit' => 0,
                    'credit' => $creditInterest,
                    'memo' => "فوائد محققة عن قسط القرض - {$memberName}",
                ];
            }
            if ($creditPenalty > 0) {
                $lines[] = [
                    'account_id' => $penaltyAccount->id,
                    'debit' => 0,
                    'credit' => $creditPenalty,
                    'memo' => "غرامة تأخير سداد قسط قرض - {$memberName}",
                ];
            }

            $journalEntry = $this->accountingService->createJournalEntry(
                date: $paidDate,
                description: $desc,
                lines: $lines,
                referenceType: LoanInstallment::class,
                referenceId: $installment->id
            );

            $voucher->update(['journal_entry_id' => $journalEntry->id]);

            if (Schema::hasColumn('loan_installments', 'journal_entry_id')) {
                $installment->update(['journal_entry_id' => $journalEntry->id]);
            }

            return $journalEntry->id;
        });
    }

    /**
     * سداد وإغلاق القسط الحالي فوراً مع ترحيل الفارق (عجزاً أو فائضاً) تلقائياً للأقساط التالية
     * لضمان عدم بقاء قيود شهرية معلقة عند إقفال الشهر المالي وتطابق أستاذ القروض 1103 بالكامل.
     *
     * @return array{mode: string, closed_count: int, voucher: Voucher, journal_entry_id: int, carried_amount: float, summary_message: string}
     */
    public function settleInstallmentWithCarryForward(
        LoanInstallment $installment,
        float $paidAmount,
        string $paidDate,
        float $penalty = 0.0,
        ?string $notes = null
    ): array {
        $paidAmt = round($paidAmount, 2);
        $penaltyAmt = max(0.0, round($penalty, 2));

        if ($paidAmt <= 0) {
            throw new RuntimeException('يجب إدخال مبلغ تحصيل أكبر من صفر لإغلاق القسط وترحيل الفارق.');
        }

        return DB::transaction(function () use ($installment, $paidAmt, $paidDate, $penaltyAmt, $notes) {
            app(\App\FinancialPeriodService::class)->assertOpen($paidDate);

            $locked = LoanInstallment::with('loan.member')->lockForUpdate()->findOrFail($installment->id);
            $loan = $locked->loan;
            if (! $loan) {
                throw new RuntimeException('تعذر العثور على سجل القرض المرتبط بالقسط.');
            }

            if ((bool) $locked->is_paid || $locked->status === InstallmentStatus::PAID->value) {
                throw new RuntimeException('هذا القسط مغلق ومسدد مسبقاً؛ لإجراء ترحيل فروق جديدة يرجى استخدام قسط غير مسدد.');
            }

            if (empty($locked->journal_entry_id) && (float) ($locked->paid_amount ?? 0) > 0.005) {
                throw new RuntimeException('هذا القسط مقيد عليه رصيد سداد جزئي تاريخي مسبق بدون قيد منفصل؛ يُرجى استكمال المتبقي وإغلاقه مباشرة بدون الترحيل التلقائي.');
            }

            \App\Traits\HasApproval::checkNotSelf(
                $loan->created_by,
                auth()->id(),
                "تحصيل وترحيل فارق قسط القرض رقم {$loan->id}"
            );

            $origPrin = round((float) $locked->principal_amount, 2);
            $origInt = round((float) $locked->interest_amount, 2);
            $origTot = round((float) bcadd((string) $origPrin, (string) $origInt, 4), 2);
            $variance = round((float) bcsub((string) $paidAmt, (string) $origTot, 4), 2);

            $closedInstallments = collect();
            $totalCreditPrin = 0.0;
            $totalCreditInt = 0.0;
            $carriedAmount = 0.0;
            $mode = 'exact';
            $summaryMessage = 'تم سداد القسط وإغلاقه وإثبات القيد المحاسبي بنجاح.';

            if (abs($variance) <= 0.005) {
                // الحالة 1: سداد مطابق تماماً لقيمة القسط
                $locked->update([
                    'is_paid' => 1,
                    'status' => InstallmentStatus::PAID->value,
                    'paid_at' => $paidDate,
                    'paid_date' => $paidDate,
                    'paid_amount' => $origTot,
                    'penalty_amount' => $penaltyAmt,
                    'notes' => $notes ?: $locked->notes,
                ]);
                $closedInstallments->push($locked);
                $totalCreditPrin = $origPrin;
                $totalCreditInt = $origInt;
                $desc = "تحصيل القسط رقم ({$locked->installment_number}) للقرض رقم ({$loan->id}) - العضو: ".($loan->member?->name ?? '');
            } elseif ($variance < -0.005) {
                // الحالة 2: سداد جزئي (بالنقصان) -> إغلاق القسط الحالي وترحيل العجز للشهر/القسط التالي
                $mode = 'underpayment_carry_forward';
                $collectedInt = min($paidAmt, $origInt);
                $collectedPrin = round((float) bcsub((string) $paidAmt, (string) $collectedInt, 4), 2);

                $carryPrin = round((float) bcsub((string) $origPrin, (string) $collectedPrin, 4), 2);
                $carryInt = round((float) bcsub((string) $origInt, (string) $collectedInt, 4), 2);
                $carriedAmount = round((float) bcadd((string) $carryPrin, (string) $carryInt, 4), 2);

                $nextInst = LoanInstallment::where('loan_id', $loan->id)
                    ->where('installment_number', '>', $locked->installment_number)
                    ->where('is_paid', false)
                    ->where('status', '!=', InstallmentStatus::PAID->value)
                    ->orderBy('installment_number')
                    ->lockForUpdate()
                    ->first();

                if ($nextInst) {
                    $newNextTotal = round((float) bcadd(bcadd((string) $nextInst->principal_amount, (string) $nextInst->interest_amount, 4), (string) $carriedAmount, 4), 2);
                    $nextInst->update([
                        'principal_amount' => round((float) bcadd((string) $nextInst->principal_amount, (string) $carryPrin, 4), 2),
                        'interest_amount' => round((float) bcadd((string) $nextInst->interest_amount, (string) $carryInt, 4), 2),
                        'notes' => trim(($nextInst->notes ? $nextInst->notes.' | ' : '')."مرحّل إليه متبقي (".number_format($carriedAmount, 2)." ج.م) من القسط #{$locked->installment_number}"),
                    ]);
                    $targetNo = $nextInst->installment_number;
                } else {
                    $maxNo = (int) LoanInstallment::where('loan_id', $loan->id)->max('installment_number');
                    $targetNo = $maxNo + 1;
                    $nextDue = Carbon::parse($locked->due_date ?: $paidDate)->addMonth()->toDateString();

                    $newNextTotal = $carriedAmount;
                    LoanInstallment::create([
                        'loan_id' => $loan->id,
                        'member_id' => $locked->member_id,
                        'installment_number' => $targetNo,
                        'principal_amount' => $carryPrin,
                        'interest_amount' => $carryInt,
                        'delay_penalty' => 0.00,
                        'penalty_amount' => 0.00,
                        'due_date' => $nextDue,
                        'status' => InstallmentStatus::PENDING->value,
                        'is_paid' => 0,
                        'paid_amount' => 0.00,
                        'notes' => "قسط ترحيل متبقي (".number_format($carriedAmount, 2)." ج.م) من القسط الأخير #{$locked->installment_number}",
                    ]);
                }

                $closedNote = 'سداد جزئي مُغلق بمبلغ '.number_format($paidAmt, 2)." ج.م وترحيل المتبقي (".number_format($carriedAmount, 2)." ج.م) إلى القسط #{$targetNo}".($notes ? " - {$notes}" : '');
                $locked->update([
                    'principal_amount' => $collectedPrin,
                    'interest_amount' => $collectedInt,
                    'paid_amount' => $paidAmt,
                    'penalty_amount' => $penaltyAmt,
                    'is_paid' => 1,
                    'status' => InstallmentStatus::PAID->value,
                    'paid_at' => $paidDate,
                    'paid_date' => $paidDate,
                    'notes' => $closedNote,
                ]);
                $closedInstallments->push($locked);
                $totalCreditPrin = $collectedPrin;
                $totalCreditInt = $collectedInt;
                $desc = "تحصيل وإغلاق القسط رقم ({$locked->installment_number}) بسداد جزئي (".number_format($paidAmt, 2)." ج.م) وترحيل (".number_format($carriedAmount, 2)." ج.م) للقسط #{$targetNo} - ".($loan->member?->name ?? '');
                $summaryMessage = "تم إغلاق القسط رقم #{$locked->installment_number} بمبلغ ".number_format($paidAmt, 2).' ج.م، وترحيل المتبقي ('.number_format($carriedAmount, 2)." ج.م) تلقائياً إلى القسط رقم #{$targetNo} (ليصبح ".number_format($newNextTotal, 2).' ج.م).';
            } else {
                // الحالة 3: سداد بالزيادة -> إغلاق القسط الحالي وتوزيع الفائض على الأقساط التالية
                $mode = 'overpayment_carry_forward';
                $futureUnpaid = LoanInstallment::where('loan_id', $loan->id)
                    ->where('installment_number', '>', $locked->installment_number)
                    ->where('is_paid', false)
                    ->where('status', '!=', InstallmentStatus::PAID->value)
                    ->orderBy('installment_number')
                    ->lockForUpdate()
                    ->get();

                $excess = $variance;
                $carriedAmount = $excess;

                $locked->update([
                    'is_paid' => 1,
                    'status' => InstallmentStatus::PAID->value,
                    'paid_at' => $paidDate,
                    'paid_date' => $paidDate,
                    'paid_amount' => $origTot,
                    'penalty_amount' => $penaltyAmt,
                    'notes' => 'سداد بالزيادة بمبلغ إجمالي '.number_format($paidAmt, 2)." ج.م (شاملاً القسط الحالي {$origTot} والباقي مرحّل للأقساط التالية)".($notes ? " - {$notes}" : ''),
                ]);
                $closedInstallments->push($locked);
                $totalCreditPrin = $origPrin;
                $totalCreditInt = $origInt;

                $lastClosed = $locked;
                $closedNextNumbers = [];

                foreach ($futureUnpaid as $next) {
                    if ($excess <= 0.005) {
                        break;
                    }
                    $nextPrin = round((float) $next->principal_amount, 2);
                    $nextInt = round((float) $next->interest_amount, 2);
                    $nextReq = round((float) bcadd((string) $nextPrin, (string) $nextInt, 4), 2);

                    if ($excess >= ($nextReq - 0.005)) {
                        $next->update([
                            'is_paid' => 1,
                            'status' => InstallmentStatus::PAID->value,
                            'paid_at' => $paidDate,
                            'paid_date' => $paidDate,
                            'paid_amount' => $nextReq,
                            'notes' => "مسدد تلقائياً من فائض التحصيل المجمّع على القسط #{$locked->installment_number}".($notes ? " ({$notes})" : ''),
                        ]);
                        $closedInstallments->push($next);
                        $lastClosed = $next;
                        $closedNextNumbers[] = '#'.$next->installment_number;
                        $totalCreditPrin = round((float) bcadd((string) $totalCreditPrin, (string) $nextPrin, 4), 2);
                        $totalCreditInt = round((float) bcadd((string) $totalCreditInt, (string) $nextInt, 4), 2);
                        $excess = max(0.0, round((float) bcsub((string) $excess, (string) $nextReq, 4), 2));
                    } else {
                        // خصم الفائض الجزئي من القسط القادم وإضافته لآخر قسط مُغلق اليوم ليتطابق الجدول وأستاذ 1103
                        $intTake = min($excess, $nextInt);
                        $prinTake = round((float) bcsub((string) $excess, (string) $intTake, 4), 2);

                        $remNextTotal = round((float) bcsub((string) $nextReq, (string) $excess, 4), 2);
                        $next->update([
                            'principal_amount' => round((float) bcsub((string) $nextPrin, (string) $prinTake, 4), 2),
                            'interest_amount' => round((float) bcsub((string) $nextInt, (string) $intTake, 4), 2),
                            'notes' => trim(($next->notes ? $next->notes.' | ' : '')."مخصوم منه فائض (".number_format($excess, 2)." ج.م) مسدد مسبقاً مع القسط #{$locked->installment_number} — المتبقي ".number_format($remNextTotal, 2).' ج.م'),
                        ]);

                        $lastClosed->update([
                            'principal_amount' => round((float) bcadd((string) $lastClosed->principal_amount, (string) $prinTake, 4), 2),
                            'interest_amount' => round((float) bcadd((string) $lastClosed->interest_amount, (string) $intTake, 4), 2),
                            'paid_amount' => round((float) bcadd((string) $lastClosed->paid_amount, (string) $excess, 4), 2),
                        ]);

                        $totalCreditPrin = round((float) bcadd((string) $totalCreditPrin, (string) $prinTake, 4), 2);
                        $totalCreditInt = round((float) bcadd((string) $totalCreditInt, (string) $intTake, 4), 2);
                        $excess = 0.0;
                        break;
                    }
                }

                if ($excess > 0.005) {
                    throw new RuntimeException('المبلغ المدخل يتجاوز إجمالي الأقساط المتبقية على القرض بمقدار '.number_format($excess, 2).' ج.م. يرجى مراجعة المبلغ أو استخدام شاشة السداد المعجل لإغلاق القرض.');
                }

                $closedListLabel = ! empty($closedNextNumbers) ? (' وإغلاق '.implode('، ', $closedNextNumbers)) : '';
                $desc = "تحصيل بالزيادة بمبلغ (".number_format($paidAmt, 2)." ج.م) بدءاً من القسط #{$locked->installment_number}{$closedListLabel} - ".($loan->member?->name ?? '');
                $summaryMessage = 'تم إثبات التحصيل بمبلغ '.number_format($paidAmt, 2)." ج.م وإغلاق القسط #{$locked->installment_number}{$closedListLabel} وترحيل باقي الفائض للأقساط التالية بنجاح.";
            }

            $totalCollectedCash = round((float) bcadd((string) $paidAmt, (string) $penaltyAmt, 4), 2);
            $debitAccount = fund_account('default_bank', '1101');
            $loanPrincipalAccount = fund_account('loans_asset', '1103');
            $interestIncomeAccount = fund_account('loan_admin_fees_revenue', '4104');
            $penaltyAccount = fund_account('delay_interest_revenue', '4105');

            $voucherNumber = app(\App\Services\SequenceService::class)->nextVoucherNumber('receipt', $paidDate);
            $member = $loan->member;

            $voucher = Voucher::create([
                'voucher_number' => $voucherNumber,
                'type' => 'receipt',
                'amount' => $totalCollectedCash,
                'member_id' => $member?->id,
                'payment_method' => 'bank_transfer',
                'voucher_date' => $paidDate,
                'notes' => $desc,
            ]);

            $lines = [[
                'account_id' => $debitAccount->id,
                'debit' => $totalCollectedCash,
                'credit' => 0,
                'memo' => 'تحصيل نقدي/بنكي لأقساط قرض العضو: '.($member?->name ?? ''),
            ]];

            if ($totalCreditPrin > 0) {
                $lines[] = [
                    'account_id' => $loanPrincipalAccount->id,
                    'debit' => 0,
                    'credit' => $totalCreditPrin,
                    'memo' => 'سداد أصل القرض - '.($member?->name ?? ''),
                ];
            }
            if ($totalCreditInt > 0) {
                $lines[] = [
                    'account_id' => $interestIncomeAccount->id,
                    'debit' => 0,
                    'credit' => $totalCreditInt,
                    'memo' => 'إيراد فوائد القرض - '.($member?->name ?? ''),
                ];
            }
            if ($penaltyAmt > 0) {
                $lines[] = [
                    'account_id' => $penaltyAccount->id,
                    'debit' => 0,
                    'credit' => $penaltyAmt,
                    'memo' => 'غرامة تأخير سداد قسط قرض - '.($member?->name ?? ''),
                ];
            }

            $journalEntry = $this->accountingService->createJournalEntry(
                date: $paidDate,
                description: $desc,
                lines: $lines,
                referenceType: Voucher::class,
                referenceId: $voucher->id
            );

            $voucher->update(['journal_entry_id' => $journalEntry->id]);

            foreach ($closedInstallments as $closedInst) {
                $closedInst->update(['journal_entry_id' => $journalEntry->id]);
            }

            $remainingUnpaid = $loan->installments()
                ->where('status', '!=', InstallmentStatus::PAID->value)
                ->where('is_paid', false)
                ->count();
            if ($remainingUnpaid === 0) {
                $loan->update(['status' => 'completed']);
            } elseif ($loan->status === 'approved') {
                $loan->update(['status' => 'active']);
            }

            AuditLog::create([
                'user_id' => auth()->id(),
                'action' => 'settle_installment_with_carry_forward',
                'auditable_type' => LoanInstallment::class,
                'auditable_id' => $locked->id,
                'input' => [
                    'mode' => $mode,
                    'paid_amount' => $paidAmt,
                    'penalty' => $penaltyAmt,
                    'carried_amount' => $carriedAmount,
                    'closed_count' => $closedInstallments->count(),
                ],
                'metadata' => [
                    'voucher_id' => $voucher->id,
                    'journal_entry_id' => $journalEntry->id,
                ],
            ]);

            return [
                'mode' => $mode,
                'closed_count' => $closedInstallments->count(),
                'voucher' => $voucher,
                'journal_entry_id' => $journalEntry->id,
                'carried_amount' => $carriedAmount,
                'summary_message' => $summaryMessage,
            ];
        });
    }
}
