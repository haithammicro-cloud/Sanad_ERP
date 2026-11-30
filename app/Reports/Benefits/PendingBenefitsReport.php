<?php

namespace App\Reports\Benefits;

use App\Models\BenefitClaim;
use App\Models\BenefitType;
use App\Models\Entity;
use App\Reports\Support\AbstractReport;
use App\Reports\Support\ColumnDef;
use App\Reports\Support\FilterField;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

class PendingBenefitsReport extends AbstractReport
{
    public static function key(): string
    {
        return 'benefits.pending';
    }

    public function module(): string
    {
        return 'benefits';
    }

    public function title(): string
    {
        return 'مستحقات ومطالبات المزايا قيد الصرف والمراجعة';
    }

    public function description(): string
    {
        return 'حصر شامل للطلبات والمطالبات التأمينية التي لم يتم صرفها بعد مع بيان مدة الانتظار بالأيام والمرحلة الإدارية الحالية';
    }

    public function permission(): string
    {
        return 'reports.benefits.pending.view';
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
        $typesList = ['' => 'كافة أنواع المزايا'];
        try {
            $types = BenefitType::where('is_active', 1)->pluck('name', 'code')->toArray();
            if (! empty($types)) {
                $typesList += $types;
            }
        } catch (\Throwable $e) {}

        return [
            FilterField::date('as_of_date', 'كما في تاريخ', date('Y-m-d')),
            FilterField::select('status', 'مرحلة الطلب', [
                '' => 'كافة الطلبات قيد الإجراء (submitted, under_review, approved)',
                'submitted' => 'مقدم حديثاً (submitted)',
                'under_review' => 'قيد المراجعة والتدقيق (under_review)',
                'approved' => 'معتمد وبانتظار الصرف (approved)',
            ], ''),
            FilterField::select('case_type', 'نوع الميزة', $typesList),
        ];
    }

    public function columns(): array
    {
        return [
            ColumnDef::text('beneficiary_name', 'اسم المستفيد')->width('22%'),
            ColumnDef::text('member_code', 'كود العضو')->width('10%'),
            ColumnDef::text('entity_name', 'جهة العمل')->width('16%'),
            ColumnDef::text('case_type_name', 'نوع الميزة')->width('15%'),
            ColumnDef::date('request_date', 'تاريخ الطلب')->width('11%'),
            ColumnDef::badge('current_stage', 'المرحلة الحالية')->width('12%'),
            ColumnDef::money('amount', 'المبلغ التقديري')->width('14%'),
            ColumnDef::integer('waiting_days', 'الانتظار (يوم)')->width('8%'),
        ];
    }

    public function query(array $filters): Builder
    {
        $asOfDate = ! empty($filters['as_of_date']) ? $filters['as_of_date'] : date('Y-m-d');
        $status = $filters['status'] ?? '';

        $query = BenefitClaim::query()
            ->with(['member.entity'])
            ->whereDate('created_at', '<=', $asOfDate);

        if ($status !== '') {
            $query->where('status', $status);
        } else {
            $query->whereIn('status', ['submitted', 'under_review', 'approved']);
        }

        if (! empty($filters['case_type'])) {
            $query->where('case_type', $filters['case_type']);
        }

        return $query->orderBy('created_at', 'asc')->orderBy('id', 'asc');
    }

    public function transformRow(mixed $row): array
    {
        $member = $row->member;
        $requestDate = $row->created_at;
        $asOf = Carbon::parse(request('filters.as_of_date', date('Y-m-d')));
        $waitingDays = $requestDate ? max(0, Carbon::parse($requestDate)->diffInDays($asOf, false)) : 0;

        $stageText = match ($row->status) {
            'submitted' => 'طلب جديد',
            'under_review' => 'قيد المراجعة الاكتوارية',
            'approved' => 'معتمد بانتظار الشيك',
            default => $row->status_name ?? $row->status,
        };

        $stageBadge = match ($row->status) {
            'submitted' => 'info',
            'under_review' => 'warning',
            'approved' => 'primary',
            default => 'secondary',
        };

        return [
            'beneficiary_name' => $member?->name ?? 'غير مسجل',
            'member_code' => $member?->code ?: ($member?->employee_id ?: ('M-' . ($member?->id ?? '---'))),
            'entity_name' => $member?->entity?->name ?? ($member?->organization ?? 'غير مسجل'),
            'case_type_name' => $row->case_type_name ?? $row->case_type,
            'request_date' => $requestDate ? Carbon::parse($requestDate)->format('Y-m-d') : '---',
            'current_stage' => [
                'text' => $stageText,
                'class' => $stageBadge,
            ],
            'amount' => (float) ($row->calculated_amount ?: 0),
            'waiting_days' => $waitingDays,
        ];
    }

    public function totals(array $filters): array
    {
        $query = $this->query($filters);

        $totalAmount = '0.00';
        foreach ($query->cursor() as $claim) {
            $totalAmount = bcadd($totalAmount, (string) ($claim->calculated_amount ?: 0), 2);
        }

        return [
            'amount' => (float) $totalAmount,
        ];
    }
}
