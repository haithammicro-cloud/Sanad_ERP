<?php

namespace App\Reports\Loans;

use App\Models\Loan;
use App\Models\LoanInstallment;
use App\Reports\Support\AbstractReport;
use App\Reports\Support\ColumnDef;
use App\Reports\Support\FilterField;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

class LoanScheduleReport extends AbstractReport
{
    public static function key(): string
    {
        return 'loans.schedule';
    }

    public function module(): string
    {
        return 'loans';
    }

    public function title(): string
    {
        return 'جدول سداد أقساط قرض / سلفة';
    }

    public function description(): string
    {
        return 'بيان رسمي معتمد لجدول استحقاقات وسداد أقساط السلفة أو القرض متضمناً تفاصيل الدفعات والرصيد المتبقي';
    }

    public function permission(): string
    {
        return 'reports.loans.schedule.view';
    }

    public function isOfficial(): bool
    {
        return true; // رسمي معتمد برقم مسلسل ورمز QR وخانات توقيع
    }

    public function isHeavy(): bool
    {
        return false;
    }

    public function filters(): array
    {
        return [
            FilterField::number('loan_id', 'رقم السلفة / القرض (ID)', '1')
                ->rules('required|integer|min:1'),
        ];
    }

    public function columns(): array
    {
        return [
            ColumnDef::integer('installment_number', 'رقم القسط')->width('8%'),
            ColumnDef::date('due_date', 'تاريخ الاستحقاق')->width('15%'),
            ColumnDef::money('installment_amount', 'قيمة القسط')->width('15%'),
            ColumnDef::money('paid_amount', 'المبلغ المسدد')->width('15%'),
            ColumnDef::date('paid_date', 'تاريخ السداد الفعلي')->width('15%'),
            ColumnDef::money('remaining_amount', 'المتبقي من القسط')->width('15%'),
            ColumnDef::badge('status_name', 'حالة القسط')->width('17%'),
        ];
    }

    public function query(array $filters): Builder
    {
        $loanId = (int) ($filters['loan_id'] ?? 1);

        return LoanInstallment::query()
            ->with(['loan.member.entity'])
            ->where('loan_id', $loanId)
            ->orderBy('installment_number', 'asc');
    }

    public function transformRow(mixed $row): array
    {
        $installmentAmount = (float) ($row->principal_amount ?: ($row->loan?->monthly_installment ?: 0));
        $paidAmount = (float) ($row->paid_amount ?: ($row->is_paid ? $installmentAmount : 0));
        $remainingAmount = max(0.0, (float) bcsub((string) $installmentAmount, (string) $paidAmount, 2));

        $statusBadge = match ($row->status) {
            'paid' => 'success',
            'delayed' => 'danger',
            'pending' => 'warning',
            default => $row->is_paid ? 'success' : 'secondary',
        };

        $statusText = match ($row->status) {
            'paid' => 'مسدد بالكامل',
            'delayed' => 'متأخر',
            'pending' => 'مستحق قادم',
            default => $row->is_paid ? 'مسدد' : 'قيد السداد',
        };

        $actualPaidDate = $row->paid_date ?? $row->paid_at;

        return [
            'installment_number' => (int) $row->installment_number,
            'due_date' => $row->due_date ? Carbon::parse($row->due_date)->format('Y-m-d') : '---',
            'installment_amount' => $installmentAmount,
            'paid_amount' => $paidAmount,
            'paid_date' => $actualPaidDate ? Carbon::parse($actualPaidDate)->format('Y-m-d') : '---',
            'remaining_amount' => $remainingAmount,
            'status_name' => [
                'text' => $statusText,
                'class' => $statusBadge,
            ],
        ];
    }

    public function totals(array $filters): array
    {
        $query = $this->query($filters);

        $totalInstallment = '0.00';
        $totalPaid = '0.00';
        $totalRemaining = '0.00';

        foreach ($query->cursor() as $inst) {
            $installmentAmount = (string) ($inst->principal_amount ?: ($inst->loan?->monthly_installment ?: 0));
            $paidAmount = (string) ($inst->paid_amount ?: ($inst->is_paid ? $installmentAmount : 0));
            $remaining = (float) bcsub($installmentAmount, $paidAmount, 2) > 0
                ? bcsub($installmentAmount, $paidAmount, 2)
                : '0.00';

            $totalInstallment = bcadd($totalInstallment, $installmentAmount, 2);
            $totalPaid = bcadd($totalPaid, $paidAmount, 2);
            $totalRemaining = bcadd($totalRemaining, $remaining, 2);
        }

        return [
            'installment_amount' => (float) $totalInstallment,
            'paid_amount' => (float) $totalPaid,
            'remaining_amount' => (float) $totalRemaining,
        ];
    }
}
