<?php

namespace App\Reports\Subscriptions;

use App\Models\Entity;
use App\Models\MonthlySubscription;
use App\Reports\Support\AbstractReport;
use App\Reports\Support\ColumnDef;
use App\Reports\Support\FilterField;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

class MonthlyCollectionReport extends AbstractReport
{
    public static function key(): string
    {
        return 'subscriptions.monthly_collection';
    }

    public function module(): string
    {
        return 'subscriptions';
    }

    public function title(): string
    {
        return 'كشف التحصيل الشهري للاشتراكات';
    }

    public function description(): string
    {
        return 'كشف رسمي معتمد بالاستقطاعات والاشتراكات الشهرية المحصلة من رواتب الأعضاء موزعة بالجهات';
    }

    public function permission(): string
    {
        return 'reports.subscriptions.monthly_collection.view';
    }

    public function isOfficial(): bool
    {
        return true; // تقرير رسمي معتمد برقم مسلسل ورمز QR
    }

    public function filters(): array
    {
        $currentYear = (int) date('Y');
        $currentMonth = (int) date('n');

        $years = [];
        for ($y = $currentYear; $y >= 1994; $y--) {
            $years[$y] = (string) $y;
        }

        $months = [
            1 => 'يناير (01)', 2 => 'فبراير (02)', 3 => 'مارس (03)', 4 => 'أبريل (04)',
            5 => 'مايو (05)', 6 => 'يونيو (06)', 7 => 'يوليو (07)', 8 => 'أغسطس (08)',
            9 => 'سبتمبر (09)', 10 => 'أكتوبر (10)', 11 => 'نوفمبر (11)', 12 => 'ديسمبر (12)'
        ];

        $entitiesList = ['' => 'كافة الجهات'];
        try {
            $entitiesList += Entity::orderBy('name')->pluck('name', 'id')->toArray();
        } catch (\Throwable $e) {}

        return [
            FilterField::select('year', 'السنة', $years, (string) $currentYear)->rules('required|integer'),
            FilterField::select('month', 'الشهر', $months, (string) $currentMonth)->rules('required|integer'),
            FilterField::select('entity_id', 'جهة العمل', $entitiesList),
            FilterField::select('is_paid', 'حالة السداد', [
                ''  => 'كافة السجلات',
                '1' => 'مسدد فقط',
                '0' => 'غير مسدد / متأخر',
            ]),
        ];
    }

    public function columns(): array
    {
        return [
            ColumnDef::text('member_code', 'رقم العضوية')->width('10%'),
            ColumnDef::text('member_name', 'اسم العضو')->width('22%'),
            ColumnDef::text('entity_name', 'جهة العمل')->width('14%'),
            ColumnDef::currency('basic_salary', 'الأجر الوظيفي')->width('11%')->total('sum'),
            ColumnDef::percent('deduction_percentage', 'النسبة %')->width('8%'),
            ColumnDef::currency('subscription_amount', 'الاشتراك')->width('11%')->total('sum'),
            ColumnDef::currency('other_deductions', 'استقطاعات أخرى')->width('10%')->total('sum'),
            ColumnDef::currency('total_amount', 'الإجمالي المستقطع')->width('12%')->total('sum'),
            ColumnDef::date('paid_at', 'تاريخ السداد')->width('10%'),
            ColumnDef::status('status_label', 'الحالة')->width('10%'),
        ];
    }

    public function query(array $filters): Builder
    {
        $year = (int) ($filters['year'] ?? date('Y'));
        $month = (int) ($filters['month'] ?? date('n'));

        $query = MonthlySubscription::query()
            ->with(['member.entity'])
            ->where('year', $year)
            ->where('month', $month);

        if (! empty($filters['entity_id'])) {
            $entityId = $filters['entity_id'];
            $query->whereHas('member', function ($q) use ($entityId) {
                $q->where('entity_id', $entityId);
            });
        }

        if (isset($filters['is_paid']) && $filters['is_paid'] !== '') {
            $query->where('is_paid', (bool) $filters['is_paid']);
        }

        return $query->orderBy('member_id');
    }

    public function rows(array $filters): iterable
    {
        foreach ($this->query($filters)->cursor() as $sub) {
            $member = $sub->member;
            $subAmt = (float) $sub->subscription_amount;
            $other = 0.00; // مخصص لأي استقطاعات قروض إن وجدت
            $total = $subAmt + $other;

            yield [
                'member_code'          => $member?->code ?: ($member?->id ? "M-{$member->id}" : 'غير مسجل'),
                'member_name'          => $member?->name ?: 'عضو غير مسجل',
                'entity_name'          => $member?->entity?->name ?: ($member?->organization ?: 'غير مسجل'),
                'basic_salary'         => (float) $sub->basic_salary,
                'deduction_percentage' => (float) $sub->deduction_percentage,
                'subscription_amount'  => $subAmt,
                'other_deductions'     => $other,
                'total_amount'         => $total,
                'paid_at'              => $sub->paid_at ? Carbon::parse($sub->paid_at)->format('Y-m-d') : ($sub->is_paid ? 'مسدد' : 'غير مسدد'),
                'status_label'         => $sub->is_paid ? 'مسدد بالكامل' : 'غير مسدد / متأخر',
            ];
        }
    }

    public function totals(array $filters): array
    {
        $q = $this->query($filters);

        return [
            'basic_salary'        => (float) (clone $q)->sum('basic_salary'),
            'subscription_amount' => (float) (clone $q)->sum('subscription_amount'),
            'other_deductions'    => 0.00,
            'total_amount'        => (float) (clone $q)->sum('subscription_amount'),
        ];
    }
}
