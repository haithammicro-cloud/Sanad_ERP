<?php

namespace App\Reports\Benefits;

use App\Models\BenefitClaim;
use App\Models\BenefitType;
use App\Models\Entity;
use App\Reports\Support\AbstractReport;
use App\Reports\Support\ColumnDef;
use App\Reports\Support\FilterField;
use App\Services\TafqeetService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

class BenefitDisbursementSheetReport extends AbstractReport
{
    public static function key(): string
    {
        return 'benefits.disbursement_sheet';
    }

    public function module(): string
    {
        return 'benefits';
    }

    public function title(): string
    {
        return 'كشف صرف المزايا التأمينية';
    }

    public function description(): string
    {
        return 'كشف صرف رسمي معتمد لمستحقات المزايا التأمينية ممهوراً بالأرقام المسلسلة والتفقيط باللغة العربية وخانات التوقيع الرسمية';
    }

    public function permission(): string
    {
        return 'reports.benefits.disbursement_sheet.view';
    }

    public function isOfficial(): bool
    {
        return true; // رسمي معتمد برقم مسلسل ورمز QR وخانات توقيع
    }

    public function isHeavy(): bool
    {
        return false;
    }

    public function view(): ?string
    {
        return 'reports.benefits.disbursement_sheet';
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

        $startOfMonth = Carbon::now()->startOfMonth()->format('Y-m-d');
        $today = date('Y-m-d');

        return [
            FilterField::date('date_from', 'تاريخ الصرف من', $startOfMonth)
                ->rules('required|date'),
            FilterField::date('date_to', 'تاريخ الصرف إلى', $today)
                ->rules('required|date|after_or_equal:date_from'),
            FilterField::select('case_type', 'نوع الميزة', $typesList),
        ];
    }

    public function columns(): array
    {
        return [
            ColumnDef::integer('index', 'م')->width('5%'),
            ColumnDef::text('beneficiary_name', 'اسم المستفيد')->width('23%'),
            ColumnDef::text('national_id', 'الرقم القومي')->width('14%'),
            ColumnDef::text('member_code', 'رقم العضوية')->width('10%'),
            ColumnDef::text('case_type_name', 'نوع الميزة')->width('16%'),
            ColumnDef::money('calculated_amount', 'المبلغ المستحق')->width('14%'),
            ColumnDef::text('payment_method', 'طريقة الصرف')->width('10%'),
            ColumnDef::text('check_number', 'رقم الشيك / الحوالة')->width('8%'),
        ];
    }

    public function query(array $filters): Builder
    {
        $dateFrom = $filters['date_from'] ?? Carbon::now()->startOfMonth()->format('Y-m-d');
        $dateTo = $filters['date_to'] ?? date('Y-m-d');

        $query = BenefitClaim::query()
            ->with(['member.entity', 'benefitVoucher', 'voucher'])
            ->where(function ($q) use ($dateFrom, $dateTo) {
                $q->where(function ($sq) use ($dateFrom, $dateTo) {
                    $sq->whereDate('settlement_date', '>=', $dateFrom)
                        ->whereDate('settlement_date', '<=', $dateTo);
                })->orWhere(function ($sub) use ($dateFrom, $dateTo) {
                    $sub->whereNull('settlement_date')
                        ->whereDate('approved_at', '>=', $dateFrom)
                        ->whereDate('approved_at', '<=', $dateTo);
                });
            })
            ->whereIn('status', ['paid', 'approved']);

        if (! empty($filters['case_type'])) {
            $query->where('case_type', $filters['case_type']);
        }

        return $query->orderBy('settlement_date', 'asc')->orderBy('id', 'asc');
    }

    public function rows(array $filters): iterable
    {
        $index = 1;
        foreach ($this->query($filters)->cursor() as $claim) {
            $member = $claim->member;
            $bv = $claim->benefitVoucher;
            $v = $claim->voucher;

            $method = $bv?->payment_method ?? ($v?->payment_method ?? 'شيك بنكي');
            $methodText = match ($method) {
                'cheque', 'check' => 'شيك بنكي',
                'bank_transfer', 'transfer' => 'تحويل بنكي',
                'cash' => 'نقداً من الصندوق',
                default => $method ?: 'شيك بنكي',
            };

            $checkNum = $bv?->cheque_number ?? ($claim->snapshot['check_number'] ?? '---');

            yield [
                'index' => $index++,
                'beneficiary_name' => $member?->name ?? 'غير مسجل',
                'national_id' => $member?->national_id ?? 'غير مسجل',
                'member_code' => $member?->code ?? ('M-' . ($member?->id ?? '---')),
                'case_type_name' => $claim->case_type_name ?? $claim->case_type,
                'calculated_amount' => (float) ($claim->calculated_amount ?: 0),
                'payment_method' => $methodText,
                'check_number' => $checkNum ?: '---',
            ];
        }
    }

    public function transformRow(mixed $row): array
    {
        return (array) $row;
    }

    public function totals(array $filters): array
    {
        $totalAmount = '0.00';
        foreach ($this->rows($filters) as $row) {
            $totalAmount = bcadd($totalAmount, (string) ($row['calculated_amount'] ?? 0), 2);
        }

        $totalFloat = (float) $totalAmount;
        $tafqeet = class_exists(TafqeetService::class)
            ? TafqeetService::inWords($totalFloat)
            : '';

        return [
            'calculated_amount' => $totalFloat,
            'tafqeet' => $tafqeet,
        ];
    }
}
