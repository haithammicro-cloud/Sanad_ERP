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

class LoanArrearsReport extends AbstractReport
{
    public static function key(): string
    {
        return 'loans.arrears';
    }

    public function module(): string
    {
        return 'loans';
    }

    public function title(): string
    {
        return 'تقرير متأخرات سداد القروض والسلف';
    }

    public function description(): string
    {
        return 'حصر الأقساط والقروض المتأخرة عن موعد استحقاقها وحساب أيام التأخير والمبالغ المتأخرة المطلوبة';
    }

    public function permission(): string
    {
        return 'reports.loans.arrears.view';
    }

    public function isOfficial(): bool
    {
        return false;
    }

    public function isHeavy(): bool
    {
        return true; // تقرير ثقيل يفحص آلاف الأقساط المستحقة
    }

    public function filters(): array
    {
        $entitiesList = ['' => 'كافة الجهات'];
        try {
            $entitiesList += Entity::orderBy('name')->pluck('name', 'id')->toArray();
        } catch (\Throwable $e) {}

        return [
            FilterField::date('as_of_date', 'كما في تاريخ', date('Y-m-d')),
            FilterField::number('min_delay_days', 'الحد الأدنى لأيام التأخير', '1')
                ->rules('nullable|integer|min:0'),
            FilterField::select('entity_id', 'جهة العمل', $entitiesList),
        ];
    }

    public function columns(): array
    {
        return [
            ColumnDef::text('member_code', 'كود العضو')->width('10%'),
            ColumnDef::text('member_name', 'اسم العضو')->width('24%'),
            ColumnDef::text('entity_name', 'جهة العمل')->width('16%'),
            ColumnDef::text('loan_number', 'رقم السلفة')->width('10%'),
            ColumnDef::integer('overdue_count', 'الأقساط المتأخرة')->width('10%'),
            ColumnDef::date('oldest_due_date', 'أقدم استحقاق')->width('10%'),
            ColumnDef::integer('delay_days', 'أيام التأخير')->width('8%'),
            ColumnDef::money('overdue_amount', 'المبلغ المتأخر')->width('12%'),
        ];
    }

    public function query(array $filters): Builder
    {
        $asOfDate = ! empty($filters['as_of_date']) ? $filters['as_of_date'] : date('Y-m-d');
        $minDelayDays = isset($filters['min_delay_days']) && $filters['min_delay_days'] !== ''
            ? (int) $filters['min_delay_days']
            : 0;

        // استعلام تجميعي للأقساط المتأخرة لكل قرض
        $overdueSub = DB::table('loan_installments')
            ->select('loan_id')
            ->selectRaw('COUNT(*) as overdue_count')
            ->selectRaw('MIN(due_date) as oldest_due_date')
            ->selectRaw('SUM(principal_amount - COALESCE(paid_amount, 0)) as total_overdue_amount')
            ->where('due_date', '<', $asOfDate)
            ->where(function ($q) {
                $q->whereNull('is_paid')
                    ->orWhere('is_paid', 0)
                    ->orWhere('status', 'delayed');
            })
            ->where(function ($q) {
                $q->whereNull('paid_amount')
                    ->orWhereColumn('paid_amount', '<', 'principal_amount');
            })
            ->groupBy('loan_id');

        $query = Loan::query()
            ->joinSub($overdueSub, 'overdue_summary', function ($join) {
                $join->on('loans.id', '=', 'overdue_summary.loan_id');
            })
            ->with(['member.entity'])
            ->select('loans.*', 'overdue_summary.overdue_count', 'overdue_summary.oldest_due_date', 'overdue_summary.total_overdue_amount');

        if (! empty($filters['entity_id'])) {
            $query->whereHas('member', function ($q) use ($filters) {
                $q->where('entity_id', $filters['entity_id']);
            });
        }

        if ($minDelayDays > 0) {
            $cutoffDate = Carbon::parse($asOfDate)->subDays($minDelayDays)->format('Y-m-d');
            $query->where('overdue_summary.oldest_due_date', '<=', $cutoffDate);
        }

        return $query->orderBy('overdue_summary.oldest_due_date', 'asc');
    }

    public function transformRow(mixed $row): array
    {
        $member = $row->member;
        $asOf = Carbon::parse(request('filters.as_of_date', date('Y-m-d')));
        $oldestDue = $row->oldest_due_date ? Carbon::parse($row->oldest_due_date) : null;
        $delayDays = $oldestDue ? max(0, $oldestDue->diffInDays($asOf, false)) : 0;

        return [
            'member_code' => $member?->code ?: ($member?->employee_id ?: ('M-' . ($member?->id ?? '---'))),
            'member_name' => $member?->name ?? 'غير مسجل',
            'entity_name' => $member?->entity?->name ?? ($member?->organization ?? 'غير مسجل'),
            'loan_number' => 'L-' . $row->id,
            'overdue_count' => (int) $row->overdue_count,
            'oldest_due_date' => $oldestDue ? $oldestDue->format('Y-m-d') : '---',
            'delay_days' => $delayDays,
            'overdue_amount' => (float) ($row->total_overdue_amount ?? 0),
        ];
    }

    public function totals(array $filters): array
    {
        $query = $this->query($filters);

        $totalOverdueCount = 0;
        $totalOverdueAmount = '0.00';

        foreach ($query->cursor() as $row) {
            $totalOverdueCount += (int) $row->overdue_count;
            $totalOverdueAmount = bcadd($totalOverdueAmount, (string) ($row->total_overdue_amount ?? 0), 2);
        }

        return [
            'overdue_count' => $totalOverdueCount,
            'overdue_amount' => (float) $totalOverdueAmount,
        ];
    }
}
