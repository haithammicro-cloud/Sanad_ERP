<?php

namespace App\Reports\Benefits;

use App\Models\BenefitClaim;
use App\Models\Member;
use App\Reports\Support\AbstractReport;
use App\Reports\Support\ColumnDef;
use App\Reports\Support\FilterField;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

class BenefitMemberHistoryReport extends AbstractReport
{
    public static function key(): string
    {
        return 'benefits.member_history';
    }

    public function module(): string
    {
        return 'benefits';
    }

    public function title(): string
    {
        return 'سجل المزايا التأمينية للعضو';
    }

    public function description(): string
    {
        return 'بيان تاريخي شامل بكافة طلبات ومطالبات ومصروفات المزايا التأمينية الخاصة بالعضو ورقم أمر الصرف';
    }

    public function permission(): string
    {
        return 'reports.benefits.member_history.view';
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
        $defaultMember = Member::orderBy('id')->first();
        $defaultId = $defaultMember ? (string) $defaultMember->id : '1';

        return [
            FilterField::member('member_id', 'العضو المطلوب')->default($defaultId)->rules('required'),
        ];
    }

    public function columns(): array
    {
        return [
            ColumnDef::date('claim_date', 'تاريخ الطلب')->width('14%'),
            ColumnDef::badge('case_type_name', 'نوع الميزة')->width('20%'),
            ColumnDef::date('settlement_date', 'تاريخ الصرف')->width('14%'),
            ColumnDef::money('calculated_amount', 'المبلغ')->width('16%'),
            ColumnDef::badge('status_name', 'الحالة')->width('14%'),
            ColumnDef::text('claim_number', 'رقم الطلب')->width('11%'),
            ColumnDef::text('order_number', 'رقم السند / الشيك')->width('11%'),
        ];
    }

    public function query(array $filters): Builder
    {
        $memberId = (int) ($filters['member_id'] ?? 1);

        return BenefitClaim::query()
            ->with(['member.entity', 'benefitVoucher', 'voucher'])
            ->where('member_id', $memberId)
            ->orderBy('created_at', 'desc');
    }

    public function transformRow(mixed $row): array
    {
        $orderNumber = $row->benefitVoucher?->cheque_number
            ?? ($row->voucher?->voucher_number ?? '---');

        $statusBadge = match ($row->status) {
            'paid' => 'success',
            'approved' => 'primary',
            'under_review' => 'warning',
            'rejected' => 'danger',
            default => 'secondary',
        };

        return [
            'claim_date' => $row->created_at ? Carbon::parse($row->created_at)->format('Y-m-d') : '---',
            'case_type_name' => [
                'text' => $row->case_type_name ?? $row->case_type,
                'class' => 'info',
            ],
            'settlement_date' => $row->settlement_date ? Carbon::parse($row->settlement_date)->format('Y-m-d') : '---',
            'calculated_amount' => (float) ($row->calculated_amount ?: 0),
            'status_name' => [
                'text' => $row->status_name ?? $row->status,
                'class' => $statusBadge,
            ],
            'claim_number' => 'CLM-' . $row->id,
            'order_number' => $orderNumber,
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
            'calculated_amount' => \App\Support\Reports\Format::money($totalAmount),
        ];
    }
}
