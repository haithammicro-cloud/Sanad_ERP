<?php

namespace App\Reports\Loans;

use App\Models\Entity;
use App\Models\Loan;
use App\Reports\Support\AbstractReport;
use App\Reports\Support\ColumnDef;
use App\Reports\Support\FilterField;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class LoansGrantedReport extends AbstractReport
{
    public static function key(): string
    {
        return 'loans.granted';
    }

    public function module(): string
    {
        return 'loans';
    }

    public function title(): string
    {
        return 'تقرير القروض والسلف الممنوحة خلال فترة';
    }

    public function description(): string
    {
        return 'بيان بالقروض والسلف الممنوحة والمنصرفة خلال فترة زمنية محددة مع تجميع شهري وإحصائي';
    }

    public function permission(): string
    {
        return 'reports.loans.granted.view';
    }

    public function isOfficial(): bool
    {
        return false;
    }

    public function isHeavy(): bool
    {
        return false;
    }

    public function view(): ?string
    {
        return 'reports.loans.granted';
    }

    public function filters(): array
    {
        $entitiesList = ['' => 'كافة الجهات'];
        try {
            $entitiesList += Entity::orderBy('name')->pluck('name', 'id')->toArray();
        } catch (\Throwable $e) {}

        $startOfYear = Carbon::now()->startOfYear()->format('Y-m-d');
        $today = date('Y-m-d');

        return [
            FilterField::date('date_from', 'تاريخ المنح من', $startOfYear)
                ->rules('required|date'),
            FilterField::date('date_to', 'تاريخ المنح إلى', $today)
                ->rules('required|date|after_or_equal:date_from'),
            FilterField::select('entity_id', 'جهة العمل', $entitiesList),
        ];
    }

    public function columns(): array
    {
        return [
            ColumnDef::date('loan_date', 'تاريخ المنح')->width('12%'),
            ColumnDef::text('member_code', 'كود العضو')->width('10%'),
            ColumnDef::text('member_name', 'اسم العضو')->width('24%'),
            ColumnDef::text('entity_name', 'جهة العمل')->width('16%'),
            ColumnDef::text('loan_number', 'رقم السلفة')->width('10%'),
            ColumnDef::text('check_number', 'رقم الشيك')->width('10%'),
            ColumnDef::integer('duration_months', 'الأقساط')->width('6%'),
            ColumnDef::money('amount', 'المبلغ الممنوح')->width('12%'),
        ];
    }

    public function query(array $filters): Builder
    {
        $dateFrom = $filters['date_from'] ?? Carbon::now()->startOfYear()->format('Y-m-d');
        $dateTo = $filters['date_to'] ?? date('Y-m-d');

        $query = Loan::query()
            ->with(['member.entity'])
            ->whereDate('loan_date', '>=', $dateFrom)
            ->whereDate('loan_date', '<=', $dateTo);

        if (! empty($filters['entity_id'])) {
            $query->whereHas('member', function ($q) use ($filters) {
                $q->where('entity_id', $filters['entity_id']);
            });
        }

        return $query->orderBy('loan_date', 'asc')->orderBy('id', 'asc');
    }

    public function transformRow(mixed $row): array
    {
        $member = $row->member;
        $amount = (float) ($row->requested_loan_amount ?: ($row->allowed_loan_amount ?: 0));

        return [
            'loan_date' => $row->loan_date ? Carbon::parse($row->loan_date)->format('Y-m-d') : '---',
            'member_code' => $member?->code ?: ($member?->employee_id ?: ('M-' . ($member?->id ?? '---'))),
            'member_name' => $member?->name ?? 'غير مسجل',
            'entity_name' => $member?->entity?->name ?? ($member?->organization ?? 'غير مسجل'),
            'loan_number' => 'L-' . $row->id,
            'check_number' => $row->check_number ?: '---',
            'duration_months' => (int) ($row->duration_months ?: 0),
            'amount' => $amount,
        ];
    }

    public function totals(array $filters): array
    {
        $query = $this->query($filters);

        $totalAmount = '0.00';
        foreach ($query->cursor() as $loan) {
            $amount = (string) ($loan->requested_loan_amount ?: ($loan->allowed_loan_amount ?: 0));
            $totalAmount = bcadd($totalAmount, $amount, 2);
        }

        return [
            'amount' => (float) $totalAmount,
        ];
    }

    /**
     * إحصائيات التجميع الشهري للقروض الممنوحة
     */
    public function getMonthlyBreakdown(array $filters): array
    {
        $query = $this->query($filters);
        $months = [];
        $grandTotal = '0.00';
        $grandCount = 0;

        foreach ($query->cursor() as $loan) {
            $monthKey = $loan->loan_date ? Carbon::parse($loan->loan_date)->format('Y-m') : 'غير محدد';
            $amount = (string) ($loan->requested_loan_amount ?: ($loan->allowed_loan_amount ?: 0));

            if (! isset($months[$monthKey])) {
                $months[$monthKey] = [
                    'period' => $monthKey,
                    'count' => 0,
                    'total_amount' => '0.00',
                ];
            }

            $months[$monthKey]['count']++;
            $months[$monthKey]['total_amount'] = bcadd($months[$monthKey]['total_amount'], $amount, 2);
            $grandTotal = bcadd($grandTotal, $amount, 2);
            $grandCount++;
        }

        ksort($months);

        return [
            'months' => $months,
            'grand_total' => (float) $grandTotal,
            'grand_count' => $grandCount,
            'average_loan' => $grandCount > 0 ? (float) bcdiv($grandTotal, (string) $grandCount, 2) : 0.0,
        ];
    }
}
