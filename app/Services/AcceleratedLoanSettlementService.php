<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Loan;
use App\Models\LoanSettlement;
use App\Models\PaymentMethod;
use App\Models\Voucher;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class AcceleratedLoanSettlementService
{
    protected AccountingService $accountingService;

    public function __construct(?AccountingService $accountingService = null)
    {
        $this->accountingService = $accountingService ?? app(AccountingService::class);
    }
    public function settle(
        Loan $loan,
        Carbon $settlementDate,
        bool $includeFutureInterest,
        string $delayPenaltyResponsibility,
        string $paymentMethod,
        ?int $exemptMonths = null
    ): LoanSettlement {
        return DB::transaction(function () use (
            $loan,
            $settlementDate,
            $includeFutureInterest,
            $delayPenaltyResponsibility,
            $paymentMethod,
            $exemptMonths
        ): LoanSettlement {
            $lockedLoan = Loan::query()->lockForUpdate()->findOrFail($loan->id);

            if ($lockedLoan->status === 'completed' || $lockedLoan->settlement()->exists()) {
                throw new InvalidArgumentException('لا يمكن تنفيذ سداد معجل لقرض تمت تسويته مسبقاً.');
            }

            $installments = $lockedLoan->installments()
                ->where('status', '!=', 'paid')
                ->lockForUpdate()
                ->get();

            if ($installments->isEmpty()) {
                throw new InvalidArgumentException('لا توجد أقساط غير مسددة لهذا القرض.');
            }

            $totalRemainingMonths = $installments->count();

            if ($exemptMonths !== null) {
                $exemptMonths = max(0, min($totalRemainingMonths, (int) $exemptMonths));
                $interestPaidMonths = $totalRemainingMonths - $exemptMonths;
                $effectiveIncludeFutureInterest = ($interestPaidMonths > 0);
            } else {
                if ($includeFutureInterest) {
                    $exemptMonths = 0;
                    $interestPaidMonths = $totalRemainingMonths;
                    $effectiveIncludeFutureInterest = true;
                } else {
                    $exemptMonths = $totalRemainingMonths;
                    $interestPaidMonths = 0;
                    $effectiveIncludeFutureInterest = false;
                }
            }

            // ترتيب الأقساط لحساب الفوائد المسددة والمعفاة
            $sortedInstallments = $installments->sortBy(function ($inst) {
                return $inst->installment_number ?? $inst->due_date;
            })->values();

            $unpaidPrincipal = round((float) $installments->sum('principal_amount'), 2);
            $futureInterest = round((float) $sortedInstallments->take($interestPaidMonths)->sum('interest_amount'), 2);
            $waivedInterest = round((float) $sortedInstallments->slice($interestPaidMonths)->sum('interest_amount'), 2);
            $delayPenalty = $delayPenaltyResponsibility === 'member'
                ? round((float) $installments->sum('delay_penalty'), 2)
                : 0.0;
            $totalAmount = round($unpaidPrincipal + $futureInterest + $delayPenalty, 2);
            $ruleVersion = 'accelerated_settlement_v1';

            $snapshot = [
                'rule_version' => $ruleVersion,
                'loan' => [
                    'id' => $lockedLoan->id,
                    'requested_loan_amount' => (float) $lockedLoan->requested_loan_amount,
                    'interest_rate' => (float) $lockedLoan->interest_rate,
                    'duration_months' => $lockedLoan->duration_months,
                ],
                'settlement_date' => $settlementDate->toDateString(),
                'include_future_interest' => $effectiveIncludeFutureInterest,
                'delay_penalty_responsibility' => $delayPenaltyResponsibility,
                'installments' => $installments->map(fn ($installment): array => [
                    'id' => $installment->id,
                    'installment_number' => $installment->installment_number,
                    'principal_amount' => (float) $installment->principal_amount,
                    'interest_amount' => (float) $installment->interest_amount,
                    'delay_penalty' => (float) $installment->delay_penalty,
                    'status' => $installment->status,
                ])->values()->all(),
                'amounts' => [
                    'total_remaining_months' => $totalRemainingMonths,
                    'exempt_months' => $exemptMonths,
                    'interest_paid_months' => $interestPaidMonths,
                    'unpaid_principal' => $unpaidPrincipal,
                    'future_interest' => $futureInterest,
                    'waived_interest' => $waivedInterest,
                    'delay_penalty' => $delayPenalty,
                    'total' => $totalAmount,
                ],
            ];

            $settlement = LoanSettlement::create([
                'loan_id' => $lockedLoan->id,
                'member_id' => $lockedLoan->member_id,
                'settlement_date' => $settlementDate,
                'include_future_interest' => $effectiveIncludeFutureInterest,
                'delay_penalty_responsibility' => $delayPenaltyResponsibility,
                'total_remaining_months' => $totalRemainingMonths,
                'exempt_months' => $exemptMonths,
                'interest_paid_months' => $interestPaidMonths,
                'unpaid_principal_amount' => $unpaidPrincipal,
                'future_interest_amount' => $futureInterest,
                'waived_interest_amount' => $waivedInterest,
                'delay_penalty_amount' => $delayPenalty,
                'total_amount' => $totalAmount,
                'clearance_number' => 'CLR-PENDING-'.uniqid(),
                'rule_version' => $ruleVersion,
                'snapshot' => $snapshot,
            ]);

            $settlement->update([
                'clearance_number' => 'CLR-'.now()->format('Ymd').'-'.str_pad((string) $settlement->id, 6, '0', STR_PAD_LEFT),
            ]);

            $voucherDesc = 'سداد معجل كامل للقرض رقم '.$lockedLoan->id.' - '.$settlement->clearance_number;
            if ($totalRemainingMonths > 0) {
                $voucherDesc .= " (أقساط: {$totalRemainingMonths} شهر، إعفاء: {$exemptMonths} شهر، مسدد عنها الفائدة: {$interestPaidMonths} شهر)";
            }

            $voucher = Voucher::create([
                'voucher_number' => app(\App\Services\SequenceService::class)->nextVoucherNumber('receipt', $settlementDate),
                'type' => 'receipt',
                'amount' => $totalAmount,
                'member_id' => $lockedLoan->member_id,
                'payment_method' => $paymentMethod,
                'notes' => $voucherDesc,
                'voucher_date' => $settlementDate,
            ]);

            // إنشاء القيد المحاسبي المزدوج المتوازن للسداد المعجل (CALC-01)
            $resolveAccount = function (string $code, string $name, string $type, string $opKey): Account {
                $acc = Account::where('code', $code)->first();
                if ($acc) {
                    return $acc;
                }
                if (function_exists('fund_account_id')) {
                    $id = fund_account_id($opKey, $code);
                    if ($id && ($found = Account::find($id))) {
                        return $found;
                    }
                }
                return Account::firstOrCreate(
                    ['code' => $code],
                    ['name' => $name, 'type' => $type, 'is_active' => true]
                );
            };

            try {
                $debitAccount = PaymentMethod::resolveAccount($paymentMethod, 'default_bank', '1101');
            } catch (\Throwable) {
                $isCash = ($paymentMethod === 'cash');
                $debitAccount = $resolveAccount(
                    $isCash ? '1102' : '1101',
                    $isCash ? 'الخزينة' : 'البنك',
                    'asset',
                    $isCash ? 'default_cash' : 'default_bank'
                );
            }
            $loanPrincipalAccount = $resolveAccount('1103', 'قروض وسلف الأعضاء', 'asset', 'loans_asset');
            $interestIncomeAccount = $resolveAccount('4104', 'عوائد سلف وقروض الأعضاء', 'revenue', 'loan_admin_fees_revenue');
            $penaltyAccount = $resolveAccount('4105', 'غرامات وفوائد التأخير', 'revenue', 'delay_interest_revenue');

            $memberName = $lockedLoan->member ? $lockedLoan->member->name : 'عضو رقم '.$lockedLoan->member_id;

            $lines = [];
            $lines[] = [
                'account_id' => $debitAccount->id,
                'debit' => $totalAmount,
                'credit' => 0,
                'memo' => "إيداع سداد معجل كامل للقرض رقم ({$lockedLoan->id}) - العضو: {$memberName}",
            ];

            if ($unpaidPrincipal > 0) {
                $lines[] = [
                    'account_id' => $loanPrincipalAccount->id,
                    'debit' => 0,
                    'credit' => $unpaidPrincipal,
                    'memo' => "سداد أصل القرض رقم ({$lockedLoan->id}) - العضو: {$memberName}",
                ];
            }

            if ($futureInterest > 0) {
                $lines[] = [
                    'account_id' => $interestIncomeAccount->id,
                    'debit' => 0,
                    'credit' => $futureInterest,
                    'memo' => "فوائد/عوائد محصلة عن السداد المعجل للقرض رقم ({$lockedLoan->id}) - العضو: {$memberName}",
                ];
            }

            if ($delayPenalty > 0) {
                $lines[] = [
                    'account_id' => $penaltyAccount->id,
                    'debit' => 0,
                    'credit' => $delayPenalty,
                    'memo' => "غرامات تأخير مسددة للقرض رقم ({$lockedLoan->id}) - العضو: {$memberName}",
                ];
            }

            $journalEntry = $this->accountingService->createJournalEntry(
                date: $settlementDate->toDateString(),
                description: $voucherDesc,
                lines: $lines,
                referenceType: LoanSettlement::class,
                referenceId: $settlement->id
            );

            $voucher->update(['journal_entry_id' => $journalEntry->id]);

            $settlement->update([
                'voucher_id' => $voucher->id,
                'journal_entry_id' => $journalEntry->id,
            ]);

            $lockedLoan->installments()
                ->whereIn('id', $installments->pluck('id'))
                ->update(['status' => 'paid', 'is_paid' => 1, 'paid_date' => $settlementDate, 'paid_at' => $settlementDate]);
            $lockedLoan->update(['status' => 'completed']);

            return $settlement->fresh(['loan', 'member', 'voucher', 'journalEntry']);
        });
    }
}
