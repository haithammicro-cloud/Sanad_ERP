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

class ActiveLoansReport extends AbstractReport
{
    public static function key(): string
    {
        return 'loans.active';
    }

    public function module(): string
    {
        return 'loans';
    }

    public function title(): string
    {
        return 'تقرير القروض والسلف السارية والنشطة';
    }

    public function description(): string
    {
        return 'حصر شامل للقروض والسلف السارية والمنتظمة والمتعثرة مع بيان أصل القرض والمسدد والرصيد المتبقي كما في تاريخ';
    }

    public function permission(): string
    {
        return 'reports.loans.active.view';
    }

    public function isOfficial(): bool
    {
        return false;
    }

    public function isHeavy(): bool
    {
        return false;
    }

    public function filters(): array
    {
        $entitiesList = ['' => 'كافة الجهات'];
        try {
            $entitiesList += Entity::orderBy('name')->pluck('name', 'id')->toArray();
        } catch (\Throwable $e) {}

        return [
            FilterField::date('as_of_date', 'كما في تاريخ', date('Y-m-d')),
            FilterField::select('status', 'حالة السلفة', [
                '' => 'السارية والمتعثرة (active & overdue)',
                'active' => 'سارية ومنتظمة فقط',
                'overdue' => 'متعثرة ومتأخرة فقط',
                'all' => 'كافة الحالات (بما فيها المسددة)',
            ], ''),
            FilterField::select('entity_id', 'جهة العمل', $entitiesList),
            FilterField::date('date_from', 'تاريخ المنح من'),
            FilterField::date('date_to', 'تاريخ المنح إلى'),
        ];
    }

    public function columns(): array
    {
        return [
            ColumnDef::text('member_code', 'كود العضو')->width('10%'),
            ColumnDef::text('member_name', 'اسم العضو')->width('22%'),
            ColumnDef::text('entity_name', 'جهة العمل')->width('14%'),
            ColumnDef::text('loan_number', 'رقم السلفة')->width('9%'),
            ColumnDef::date('loan_date', 'تاريخ المنح')->width('10%'),
            ColumnDef::money('principal_amount', 'أصل السلفة')->width('11%'),
            ColumnDef::integer('duration_months', 'الأقساط')->width('6%'),
            ColumnDef::money('monthly_installment', 'القسط')->width('8%'),
            ColumnDef::money('paid_amount', 'المسدد')->width('10%'),
            ColumnDef::money('remaining_balance', 'المتبقي')->width('10%'),
            ColumnDef::badge('status_name', 'الحالة')->width('10%'),
        ];
    }

    public function query(array $filters): Builder
    {
        $asOfDate = ! empty($filters['as_of_date']) ? $filters['as_of_date'] : date('Y-m-d');

        $query = Loan::query()
            ->with(['member.entity'])
            ->where(function ($q) use ($asOfDate) {
                $q->whereNull('loan_date')->orWhere('loan_date', '<=', $asOfDate);
            });

        $status = $filters['status'] ?? '';
        if ($status === 'active') {
            $query->where('status', 'active');
        } elseif ($status === 'overdue') {
            $query->where('status', 'overdue');
        } elseif ($status !== 'all') {
            $query->whereIn('status', ['active', 'overdue']);
        }

        if (! empty($filters['entity_id'])) {
            $query->whereHas('member', function ($q) use ($filters) {
                $q->where('entity_id', $filters['entity_id']);
            });
        }

        if (! empty($filters['date_from'])) {
            $query->where('loan_date', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->where('loan_date', '<=', $filters['date_to']);
        }

        // حساب المسدد حتى تاريخ التقرير كحقل فرعي فائق السرعة
        $query->addSelect([
            'loans.*',
            'paid_as_of' => DB::table('loan_installments')
                ->selectRaw('COALESCE(SUM(paid_amount), 0)')
                ->whereColumn('loan_installments.loan_id', 'loans.id')
                ->where(function ($q) use ($asOfDate) {
                    $q->where('paid_date', '<=', $asOfDate)
                        ->orWhere(function ($sub) use ($asOfDate) {
                            $sub->whereNull('paid_date')->where('paid_at', '<=', $asOfDate);
                        });
                })
                ->where(function ($q) {
                    $q->where('is_paid', 1)->orWhere('paid_amount', '>', 0);
                }),
        ]);

        return $query->orderBy('loan_date', 'desc')->orderBy('id', 'desc');
    }

    public function transformRow(mixed $row): array
    {
        $member = $row->member;
        $principal = (float) ($row->requested_loan_amount ?: ($row->allowed_loan_amount ?: 0));
        $paid = (float) ($row->paid_as_of ?? 0);
        $remaining = max(0.0, (float) bcsub((string) $principal, (string) $paid, 2));

        $statusBadge = match ($row->status) {
            'active' => 'primary',
            'overdue' => 'danger',
            'paid' => 'success',
            'approved' => 'info',
            default => 'secondary',
        };

        return [
            'member_code' => $member?->code ?: ($member?->employee_id ?: ('M-' . ($member?->id ?? '---'))),
            'member_name' => $member?->name ?? 'غير مسجل',
            'entity_name' => $member?->entity?->name ?? ($member?->organization ?? 'غير مسجل'),
            'loan_number' => 'L-' . $row->id,
            'loan_date' => $row->loan_date ? Carbon::parse($row->loan_date)->format('Y-m-d') : '---',
            'principal_amount' => $principal,
            'duration_months' => (int) ($row->duration_months ?: 0),
            'monthly_installment' => (float) ($row->monthly_installment ?: 0),
            'paid_amount' => $paid,
            'remaining_balance' => $remaining,
            'status_name' => [
                'text' => $row->status_name ?? $row->status,
                'class' => $statusBadge,
            ],
        ];
    }

    public function totals(array $filters): array
    {
        $asOfDate = ! empty($filters['as_of_date']) ? $filters['as_of_date'] : date('Y-m-d');
        $query = $this->query($filters);

        $totalPrincipal = '0.00';
        $totalPaid = '0.00';
        $totalRemaining = '0.00';

        foreach ($query->cursor() as $loan) {
            $principal = (string) ($loan->requested_loan_amount ?: ($loan->allowed_loan_amount ?: 0));
            $paid = (string) ($loan->paid_as_of ?? 0);
            $remaining = (float) bcsub($principal, $paid, 2) > 0 ? bcsub($principal, $paid, 2) : '0.00';

            $totalPrincipal = bcadd($totalPrincipal, $principal, 2);
            $totalPaid = bcadd($totalPaid, $paid, 2);
            $totalRemaining = bcadd($totalRemaining, $remaining, 2);
        }

        return [
            'principal_amount' => (float) $totalPrincipal,
            'paid_amount' => (float) $totalPaid,
            'remaining_balance' => (float) $totalRemaining,
        ];
    }
}
