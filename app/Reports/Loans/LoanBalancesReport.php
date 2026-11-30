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

class LoanBalancesReport extends AbstractReport
{
    public static function key(): string
    {
        return 'loans.balances';
    }

    public function module(): string
    {
        return 'loans';
    }

    public function title(): string
    {
        return 'أرصدة القروض والسلف كما في تاريخ';
    }

    public function description(): string
    {
        return 'تقرير مالي رسمي معتمد لأرصدة القروض القائمة والمتبقية كما في تاريخ محدد للمطابقة الجنائية مع حساب سلف وقروض الأعضاء (1103)';
    }

    public function permission(): string
    {
        return 'reports.loans.balances.view';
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
        $entitiesList = ['' => 'كافة الجهات'];
        try {
            $entitiesList += Entity::orderBy('name')->pluck('name', 'id')->toArray();
        } catch (\Throwable $e) {}

        return [
            FilterField::date('as_of_date', 'كما في تاريخ', date('Y-m-d'))
                ->rules('required|date'),
            FilterField::select('entity_id', 'جهة العمل', $entitiesList),
        ];
    }

    public function columns(): array
    {
        return [
            ColumnDef::text('member_code', 'كود العضو')->width('10%'),
            ColumnDef::text('member_name', 'اسم العضو')->width('25%'),
            ColumnDef::text('entity_name', 'جهة العمل')->width('15%'),
            ColumnDef::text('loan_number', 'رقم السلفة')->width('10%'),
            ColumnDef::date('loan_date', 'تاريخ المنح')->width('10%'),
            ColumnDef::money('principal_amount', 'أصل السلفة')->width('10%'),
            ColumnDef::money('paid_until_date', 'المسدد حتى التاريخ')->width('10%'),
            ColumnDef::money('balance_as_of', 'الرصيد كما في التاريخ')->width('10%'),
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

        if (! empty($filters['entity_id'])) {
            $query->whereHas('member', function ($q) use ($filters) {
                $q->where('entity_id', $filters['entity_id']);
            });
        }

        // حساب إجمالي المسدد حتى تاريخ التقرير حصراً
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

        return $query->orderBy('loan_date', 'asc')->orderBy('id', 'asc');
    }

    public function transformRow(mixed $row): array
    {
        $member = $row->member;
        $principal = (float) ($row->requested_loan_amount ?: ($row->allowed_loan_amount ?: 0));
        $paid = (float) ($row->paid_as_of ?? 0);
        $balance = max(0.0, (float) bcsub((string) $principal, (string) $paid, 2));

        return [
            'member_code' => $member?->code ?: ($member?->employee_id ?: ('M-' . ($member?->id ?? '---'))),
            'member_name' => $member?->name ?? 'غير مسجل',
            'entity_name' => $member?->entity?->name ?? ($member?->organization ?? 'غير مسجل'),
            'loan_number' => 'L-' . $row->id,
            'loan_date' => $row->loan_date ? Carbon::parse($row->loan_date)->format('Y-m-d') : '---',
            'principal_amount' => $principal,
            'paid_until_date' => $paid,
            'balance_as_of' => $balance,
        ];
    }

    public function totals(array $filters): array
    {
        $query = $this->query($filters);

        $totalPrincipal = '0.00';
        $totalPaid = '0.00';
        $totalBalance = '0.00';

        foreach ($query->cursor() as $loan) {
            $principal = (string) ($loan->requested_loan_amount ?: ($loan->allowed_loan_amount ?: 0));
            $paid = (string) ($loan->paid_as_of ?? 0);
            $balance = (float) bcsub($principal, $paid, 2) > 0 ? bcsub($principal, $paid, 2) : '0.00';

            $totalPrincipal = bcadd($totalPrincipal, $principal, 2);
            $totalPaid = bcadd($totalPaid, $paid, 2);
            $totalBalance = bcadd($totalBalance, $balance, 2);
        }

        return [
            'principal_amount' => (float) $totalPrincipal,
            'paid_until_date' => (float) $totalPaid,
            'balance_as_of' => (float) $totalBalance,
        ];
    }
}
