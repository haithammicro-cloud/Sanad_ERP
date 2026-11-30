<?php

namespace App\Reports\Benefits;

use App\Models\BenefitClaim;
use App\Models\BenefitType;
use App\Reports\Support\AbstractReport;
use App\Reports\Support\ColumnDef;
use App\Reports\Support\FilterField;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class BenefitAnnualSummaryReport extends AbstractReport
{
    public static function key(): string
    {
        return 'benefits.annual_summary';
    }

    public function module(): string
    {
        return 'benefits';
    }

    public function title(): string
    {
        return 'الملخص السنوي للمزايا التأمينية حسب النوع';
    }

    public function description(): string
    {
        return 'تقرير تحليلي مالي سنوي لتكاليف وتعويضات المزايا التأمينية موزعة حسب أنواعها مع المقارنة بالسنة السابقة';
    }

    public function permission(): string
    {
        return 'reports.benefits.annual_summary.view';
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
        $currentYear = (int) date('Y');
        $years = [];
        for ($y = $currentYear; $y >= 1994; $y--) {
            $years[$y] = (string) $y;
        }

        return [
            FilterField::select('year', 'السنة المالية', $years, (string) $currentYear)
                ->rules('required|integer'),
            FilterField::boolean('compare_previous_year', 'المقارنة بالسنة السابقة', true),
        ];
    }

    public function columns(): array
    {
        $cols = [
            ColumnDef::text('case_type_name', 'نوع الميزة التأمينية')->width('26%'),
            ColumnDef::integer('current_count', 'العدد (السنة الحالية)')->width('12%'),
            ColumnDef::money('current_amount', 'المنصرف (السنة الحالية)')->width('18%'),
        ];

        $compare = request('filters.compare_previous_year', true);
        if ($compare) {
            $cols[] = ColumnDef::integer('previous_count', 'العدد (السابقة)')->width('12%');
            $cols[] = ColumnDef::money('previous_amount', 'المنصرف (السابقة)')->width('18%');
            $cols[] = ColumnDef::money('diff_amount', 'الفارق المالي')->width('14%');
        }

        return $cols;
    }

    public function query(array $filters): Builder
    {
        $year = (int) ($filters['year'] ?? date('Y'));
        $prevYear = $year - 1;

        // استعلام لجلب الحالات المنصرفة للسنة المحددة والسنة السابقة
        return BenefitClaim::query()
            ->whereIn('status', ['paid', 'approved'])
            ->where(function ($q) use ($year, $prevYear) {
                $q->whereYear('settlement_date', $year)
                    ->orWhereYear('settlement_date', $prevYear)
                    ->orWhere(function ($sub) use ($year, $prevYear) {
                        $sub->whereNull('settlement_date')
                            ->where(function ($dateQ) use ($year, $prevYear) {
                                $dateQ->whereYear('approved_at', $year)
                                    ->orWhereYear('approved_at', $prevYear);
                            });
                    });
            });
    }

    public function rows(array $filters): iterable
    {
        $year = (int) ($filters['year'] ?? date('Y'));
        $prevYear = $year - 1;
        $compare = ! empty($filters['compare_previous_year']);

        // خريطة أسماء أنواع المزايا
        $typeNames = [];
        try {
            $typeNames = BenefitType::pluck('name', 'code')->toArray();
        } catch (\Throwable $e) {}

        $defaultTypes = [
            'retirement' => 'بلوغ سن التقاعد القانوني',
            'death' => 'وفاة أثناء الخدمة',
            'disability' => 'عجز كلي أو جزئي مستديم',
            'resignation' => 'استقالة أو إنهاء خدمة',
        ];

        $summary = [];

        // تعبئة الأنواع الأساسية مسبقاً
        foreach (($typeNames ?: $defaultTypes) as $code => $name) {
            $summary[$code] = [
                'name' => $name,
                'curr_count' => 0,
                'curr_amount' => '0.00',
                'prev_count' => 0,
                'prev_amount' => '0.00',
            ];
        }

        foreach ($this->query($filters)->cursor() as $claim) {
            $code = $claim->case_type ?: 'other';
            $amt = (string) ($claim->calculated_amount ?: 0);
            $claimDate = $claim->settlement_date ?: $claim->approved_at;
            $claimYear = $claimDate ? (int) date('Y', strtotime($claimDate)) : 0;

            if (! isset($summary[$code])) {
                $summary[$code] = [
                    'name' => $claim->case_type_name ?: $code,
                    'curr_count' => 0,
                    'curr_amount' => '0.00',
                    'prev_count' => 0,
                    'prev_amount' => '0.00',
                ];
            }

            if ($claimYear === $year) {
                $summary[$code]['curr_count']++;
                $summary[$code]['curr_amount'] = bcadd($summary[$code]['curr_amount'], $amt, 2);
            } elseif ($claimYear === $prevYear) {
                $summary[$code]['prev_count']++;
                $summary[$code]['prev_amount'] = bcadd($summary[$code]['prev_amount'], $amt, 2);
            }
        }

        foreach ($summary as $code => $data) {
            $diff = bcsub($data['curr_amount'], $data['prev_amount'], 2);

            $row = [
                'case_type_name' => $data['name'],
                'current_count' => $data['curr_count'],
                'current_amount' => (float) $data['curr_amount'],
            ];

            if ($compare) {
                $row['previous_count'] = $data['prev_count'];
                $row['previous_amount'] = (float) $data['prev_amount'];
                $row['diff_amount'] = (float) $diff;
            }

            yield $row;
        }
    }

    public function transformRow(mixed $row): array
    {
        return (array) $row;
    }

    public function totals(array $filters): array
    {
        $compare = ! empty($filters['compare_previous_year']);

        $totalCurrCount = 0;
        $totalCurrAmount = '0.00';
        $totalPrevCount = 0;
        $totalPrevAmount = '0.00';

        foreach ($this->rows($filters) as $row) {
            $totalCurrCount += (int) ($row['current_count'] ?? 0);
            $totalCurrAmount = bcadd($totalCurrAmount, (string) ($row['current_amount'] ?? 0), 2);

            if ($compare) {
                $totalPrevCount += (int) ($row['previous_count'] ?? 0);
                $totalPrevAmount = bcadd($totalPrevAmount, (string) ($row['previous_amount'] ?? 0), 2);
            }
        }

        $res = [
            'current_count' => $totalCurrCount,
            'current_amount' => (float) $totalCurrAmount,
        ];

        if ($compare) {
            $res['previous_count'] = $totalPrevCount;
            $res['previous_amount'] = (float) $totalPrevAmount;
            $res['diff_amount'] = (float) bcsub($totalCurrAmount, $totalPrevAmount, 2);
        }

        return $res;
    }
}
