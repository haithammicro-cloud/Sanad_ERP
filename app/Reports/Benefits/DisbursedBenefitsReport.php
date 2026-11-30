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
use Illuminate\Support\Facades\DB;

class DisbursedBenefitsReport extends AbstractReport
{
    public static function key(): string
    {
        return 'benefits.disbursed';
    }

    public function module(): string
    {
        return 'benefits';
    }

    public function title(): string
    {
        return 'المزايا التأمينية المنصرفة حسب النوع والفترة';
    }

    public function description(): string
    {
        return 'بيان إجمالي وتفصيلي بالمزايا والمستحقات التأمينية المصروفة للمستفيدين خلال فترة زمنية مع تجميع وإحصاء حسب نوع الميزة';
    }

    public function permission(): string
    {
        return 'reports.benefits.disbursed.view';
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
        return 'reports.benefits.disbursed';
    }

    public function filters(): array
    {
        $typesList = ['' => 'كافة أنواع المزايا'];
        try {
            $types = BenefitType::where('is_active', 1)->pluck('name', 'code')->toArray();
            if (! empty($types)) {
                $typesList += $types;
            } else {
                $typesList += [
                    'retirement' => 'بلوغ سن التقاعد القانوني',
                    'death' => 'وفاة أثناء الخدمة',
                    'disability' => 'عجز كلي أو جزئي',
                    'resignation' => 'استقالة أو إنهاء خدمة',
                ];
            }
        } catch (\Throwable $e) {}

        $startOfYear = Carbon::now()->startOfYear()->format('Y-m-d');
        $today = date('Y-m-d');

        return [
            FilterField::date('date_from', 'تاريخ الصرف من', $startOfYear)
                ->rules('required|date'),
            FilterField::date('date_to', 'تاريخ الصرف إلى', $today)
                ->rules('required|date|after_or_equal:date_from'),
            FilterField::select('case_type', 'نوع الميزة', $typesList),
            FilterField::select('status', 'حالة الصرف', [
                'paid' => 'منصرفة ومسواة بالكامل (paid)',
                'approved' => 'معتمدة وجاهزة للصرف (approved)',
                'all' => 'كافة الحالات المسواة والمعتمدة',
            ], 'paid'),
        ];
    }

    public function columns(): array
    {
        return [
            ColumnDef::date('settlement_date', 'تاريخ الصرف')->width('12%'),
            ColumnDef::text('member_code', 'كود العضو')->width('10%'),
            ColumnDef::text('beneficiary_name', 'اسم المستفيد')->width('22%'),
            ColumnDef::text('entity_name', 'جهة العمل')->width('16%'),
            ColumnDef::badge('case_type_name', 'نوع الميزة')->width('16%'),
            ColumnDef::text('claim_number', 'رقم الطلب')->width('10%'),
            ColumnDef::money('calculated_amount', 'المبلغ المنصرف')->width('14%'),
        ];
    }

    public function query(array $filters): Builder
    {
        $dateFrom = $filters['date_from'] ?? Carbon::now()->startOfYear()->format('Y-m-d');
        $dateTo = $filters['date_to'] ?? date('Y-m-d');
        $status = $filters['status'] ?? 'paid';

        $query = BenefitClaim::query()
            ->with(['member.entity'])
            ->where(function ($q) use ($dateFrom, $dateTo) {
                $q->where(function ($sq) use ($dateFrom, $dateTo) {
                    $sq->whereDate('settlement_date', '>=', $dateFrom)
                        ->whereDate('settlement_date', '<=', $dateTo);
                })->orWhere(function ($sub) use ($dateFrom, $dateTo) {
                    $sub->whereNull('settlement_date')
                        ->whereDate('approved_at', '>=', $dateFrom)
                        ->whereDate('approved_at', '<=', $dateTo);
                });
            });

        if ($status === 'paid') {
            $query->where('status', 'paid');
        } elseif ($status === 'approved') {
            $query->where('status', 'approved');
        } else {
            $query->whereIn('status', ['paid', 'approved']);
        }

        if (! empty($filters['case_type'])) {
            $query->where('case_type', $filters['case_type']);
        }

        return $query->orderBy('settlement_date', 'desc')->orderBy('id', 'desc');
    }

    public function transformRow(mixed $row): array
    {
        $member = $row->member;
        $amount = (float) ($row->calculated_amount ?: 0);
        $settlement = $row->settlement_date ?: $row->approved_at;

        return [
            'settlement_date' => $settlement ? Carbon::parse($settlement)->format('Y-m-d') : '---',
            'member_code' => $member?->code ?: ($member?->employee_id ?: ('M-' . ($member?->id ?? '---'))),
            'beneficiary_name' => $member?->name ?? 'غير مسجل',
            'entity_name' => $member?->entity?->name ?? ($member?->organization ?? 'غير مسجل'),
            'case_type_name' => [
                'text' => $row->case_type_name ?? $row->case_type,
                'class' => match ($row->case_type) {
                    'retirement' => 'primary',
                    'death' => 'dark',
                    'disability' => 'warning',
                    'resignation' => 'danger',
                    default => 'info',
                },
            ],
            'claim_number' => 'CLM-' . $row->id,
            'calculated_amount' => $amount,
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
            'calculated_amount' => (float) $totalAmount,
        ];
    }

    /**
     * إحصائيات التجميع حسب نوع الميزة التأمينية
     */
    public function getTypeBreakdown(array $filters): array
    {
        $query = $this->query($filters);
        $types = [];
        $grandTotal = '0.00';
        $grandCount = 0;

        foreach ($query->cursor() as $claim) {
            $typeKey = $claim->case_type ?: 'أخرى';
            $typeName = $claim->case_type_name ?: $typeKey;
            $amt = (string) ($claim->calculated_amount ?: 0);

            if (! isset($types[$typeKey])) {
                $types[$typeKey] = [
                    'key' => $typeKey,
                    'name' => $typeName,
                    'count' => 0,
                    'total_amount' => '0.00',
                ];
            }

            $types[$typeKey]['count']++;
            $types[$typeKey]['total_amount'] = bcadd($types[$typeKey]['total_amount'], $amt, 2);
            $grandTotal = bcadd($grandTotal, $amt, 2);
            $grandCount++;
        }

        return [
            'types' => $types,
            'grand_total' => (float) $grandTotal,
            'grand_count' => $grandCount,
        ];
    }
}
