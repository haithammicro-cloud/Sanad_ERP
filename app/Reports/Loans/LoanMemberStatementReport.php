<?php

namespace App\Reports\Loans;

use App\Models\Loan;
use App\Models\LoanInstallment;
use App\Models\Member;
use App\Reports\Support\AbstractReport;
use App\Reports\Support\ColumnDef;
use App\Reports\Support\FilterField;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

class LoanMemberStatementReport extends AbstractReport
{
    public static function key(): string
    {
        return 'loans.member_statement';
    }

    public function module(): string
    {
        return 'loans';
    }

    public function title(): string
    {
        return 'كشف حساب قروض وسلف العضو';
    }

    public function description(): string
    {
        return 'كشف حساب مالي رسمي معتمد يوضح حركة منح السلف وسداد الأقساط التاريخية مع رصيد تراكمي جارٍ ورمز تحقق';
    }

    public function permission(): string
    {
        return 'reports.loans.member_statement.view';
    }

    public function isOfficial(): bool
    {
        return true; // تقرير رسمي معتمد برقم مسلسل ورمز QR وخانات توقيع
    }

    public function isHeavy(): bool
    {
        return false;
    }

    public function filters(): array
    {
        $defaultMember = Member::orderBy('id')->first();
        $defaultId = $defaultMember ? (string) $defaultMember->id : '1';

        return [
            FilterField::member('member_id', 'العضو المطلوب')->default($defaultId)->rules('required'),
            FilterField::date('date_from', 'من تاريخ'),
            FilterField::date('date_to', 'إلى تاريخ'),
        ];
    }

    public function columns(): array
    {
        return [
            ColumnDef::date('date', 'التاريخ')->width('14%'),
            ColumnDef::badge('transaction_type', 'نوع الحركة')->width('16%'),
            ColumnDef::text('reference', 'رقم المرجع / المستند')->width('18%'),
            ColumnDef::money('debit', 'منصرف (مدين)')->width('16%'),
            ColumnDef::money('credit', 'مسدد (دائن)')->width('16%'),
            ColumnDef::money('balance', 'الرصيد التراكمي')->width('20%'),
        ];
    }

    public function query(array $filters): Builder
    {
        $memberId = (int) ($filters['member_id'] ?? 1);

        return Member::query()
            ->with(['loans.installments', 'entity'])
            ->where('id', $memberId);
    }

    public function rows(array $filters): iterable
    {
        $memberId = (int) ($filters['member_id'] ?? 1);
        $dateFrom = $filters['date_from'] ?? null;
        $dateTo = $filters['date_to'] ?? null;

        $member = Member::with(['loans.installments'])->find($memberId);
        if (! $member) {
            return;
        }

        $events = [];

        foreach ($member->loans as $loan) {
            $grantDate = $loan->loan_date
                ? Carbon::parse($loan->loan_date)->format('Y-m-d')
                : Carbon::parse($loan->created_at)->format('Y-m-d');
            $loanAmount = (float) ($loan->requested_loan_amount ?: ($loan->allowed_loan_amount ?: 0));

            $events[] = [
                'date' => $grantDate,
                'type' => 'grant',
                'type_label' => 'منح سلفة جديدة',
                'reference' => 'سلفة رقم L-' . $loan->id . ($loan->check_number ? ' (شيك ' . $loan->check_number . ')' : ''),
                'debit' => $loanAmount,
                'credit' => 0.0,
            ];

            foreach ($loan->installments as $inst) {
                if ($inst->is_paid || $inst->paid_amount > 0) {
                    $paidDate = $inst->paid_date ?? $inst->paid_at;
                    $paidDateStr = $paidDate
                        ? Carbon::parse($paidDate)->format('Y-m-d')
                        : Carbon::parse($inst->updated_at)->format('Y-m-d');
                    $paidAmount = (float) ($inst->paid_amount ?: $inst->principal_amount);

                    $events[] = [
                        'date' => $paidDateStr,
                        'type' => 'payment',
                        'type_label' => 'سداد قسط سلفة',
                        'reference' => 'قسط ' . $inst->installment_number . ' من سلفة L-' . $loan->id,
                        'debit' => 0.0,
                        'credit' => $paidAmount,
                    ];
                }
            }
        }

        // ترتيب تصاعدي حسب التاريخ ثم نوع الحركة
        usort($events, function ($a, $b) {
            $cmp = strcmp($a['date'], $b['date']);
            if ($cmp !== 0) {
                return $cmp;
            }
            return $a['type'] === 'grant' ? -1 : 1;
        });

        $running = '0.00';
        foreach ($events as $item) {
            $running = bcadd($running, (string) $item['debit'], 2);
            $running = bcsub($running, (string) $item['credit'], 2);

            if ($dateFrom && $item['date'] < $dateFrom) {
                continue;
            }
            if ($dateTo && $item['date'] > $dateTo) {
                continue;
            }

            yield [
                'date' => $item['date'],
                'transaction_type' => [
                    'text' => $item['type_label'],
                    'class' => $item['type'] === 'grant' ? 'primary' : 'success',
                ],
                'reference' => $item['reference'],
                'debit' => $item['debit'],
                'credit' => $item['credit'],
                'balance' => (float) $running,
            ];
        }
    }

    public function transformRow(mixed $row): array
    {
        return (array) $row;
    }

    public function totals(array $filters): array
    {
        $totalDebit = '0.00';
        $totalCredit = '0.00';
        $finalBalance = 0.0;

        foreach ($this->rows($filters) as $row) {
            $totalDebit = bcadd($totalDebit, (string) ($row['debit'] ?? 0), 2);
            $totalCredit = bcadd($totalCredit, (string) ($row['credit'] ?? 0), 2);
            $finalBalance = (float) ($row['balance'] ?? 0);
        }

        return [
            'debit' => (float) $totalDebit,
            'credit' => (float) $totalCredit,
            'balance' => $finalBalance,
        ];
    }
}
