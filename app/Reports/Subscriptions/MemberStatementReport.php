<?php

namespace App\Reports\Subscriptions;

use App\Models\Member;
use App\Models\MonthlySubscription;
use App\Reports\Support\AbstractReport;
use App\Reports\Support\ColumnDef;
use App\Reports\Support\FilterField;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

class MemberStatementReport extends AbstractReport
{
    public static function key(): string
    {
        return 'subscriptions.member_statement';
    }

    public function module(): string
    {
        return 'subscriptions';
    }

    public function title(): string
    {
        return 'كشف حساب اشتراكات عضو (بيان السداد التاريخي)';
    }

    public function description(): string
    {
        return 'كشف حساب رسمي معتمد بكافة الاشتراكات الشهرية المحصلة والرصيد التراكمي المسدد لعضو محدد منذ انضمامه للصندوق';
    }

    public function permission(): string
    {
        return 'reports.subscriptions.member_statement.view';
    }

    public function isOfficial(): bool
    {
        return true; // تقرير رسمي معتمد برقم مسلسل ورمز QR
    }

    public function filters(): array
    {
        $currentYear = (int) date('Y');
        $years = [];
        for ($y = $currentYear; $y >= 1994; $y--) {
            $years[$y] = (string) $y;
        }

        $defaultMember = Member::orderBy('id')->first();
        $defaultId = $defaultMember ? (string) $defaultMember->id : '1';

        return [
            FilterField::member('member_id', 'العضو المطلوب')->default($defaultId)->rules('required'),
            FilterField::select('year_from', 'من سنة', $years, '1994'),
            FilterField::select('year_to', 'إلى سنة', $years, (string) $currentYear),
        ];
    }

    public function columns(): array
    {
        return [
            ColumnDef::text('period', 'الفترة')->width('12%'),
            ColumnDef::currency('basic_salary', 'الأجر الوظيفي')->width('15%'),
            ColumnDef::percent('deduction_percentage', 'النسبة %')->width('10%'),
            ColumnDef::currency('subscription_amount', 'قيمة الاشتراك')->width('15%')->total('sum'),
            ColumnDef::currency('other_deductions', 'استقطاعات أخرى')->width('14%')->total('sum'),
            ColumnDef::currency('cumulative_balance', 'الرصيد التراكمي')->width('18%'),
            ColumnDef::status('status_label', 'حالة السداد')->width('16%'),
        ];
    }

    public function query(array $filters): Builder
    {
        $memberId = $filters['member_id'] ?? null;
        if (! $memberId) {
            $first = Member::first();
            $memberId = $first?->id;
        }

        $yearFrom = (int) ($filters['year_from'] ?? 1994);
        $yearTo = (int) ($filters['year_to'] ?? date('Y'));

        return MonthlySubscription::query()
            ->with('member')
            ->where('member_id', $memberId)
            ->whereBetween('year', [$yearFrom, $yearTo])
            ->orderBy('year', 'asc')
            ->orderBy('month', 'asc');
    }

    public function rows(array $filters): iterable
    {
        $cumulativeBalance = 0.00;

        foreach ($this->query($filters)->cursor() as $sub) {
            $amt = (float) $sub->subscription_amount;
            $other = 0.00;

            if ($sub->is_paid) {
                $cumulativeBalance += $amt;
            }

            $paidDate = $sub->paid_at ? Carbon::parse($sub->paid_at)->format('Y-m-d') : '';
            $status = $sub->is_paid
                ? ($paidDate ? "مسدد ({$paidDate})" : 'مسدد')
                : 'غير مسدد / متأخر';

            yield [
                'period'               => sprintf('%04d-%02d', $sub->year, $sub->month),
                'basic_salary'         => (float) $sub->basic_salary,
                'deduction_percentage' => (float) $sub->deduction_percentage,
                'subscription_amount'  => $amt,
                'other_deductions'     => $other,
                'cumulative_balance'   => $cumulativeBalance,
                'status_label'         => $status,
            ];
        }
    }

    public function totals(array $filters): array
    {
        $q = $this->query($filters);
        $totalPaid = (float) (clone $q)->where('is_paid', true)->sum('subscription_amount');

        return [
            'subscription_amount' => $totalPaid,
            'other_deductions'    => 0.00,
        ];
    }
}
