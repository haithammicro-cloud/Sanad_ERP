<?php

namespace App\Services;

use App\FinancialPeriodService;
use App\Models\Account;
use App\Models\AuditLog;
use App\Models\FixedAsset;
use App\Models\FixedAssetDepreciation;
use App\Models\JournalEntry;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FixedAssetService
{
    public function __construct(
        protected FinancialPeriodService $periodService,
        protected AccountingService $accountingService,
        protected SequenceService $sequenceService
    ) {}

    /**
     * توليد كود تسلسلي فريد وغير مكرر للأصل الثابت الجديد بناءً على الفئة
     */
    public function generateNextCode(?string $category = 'computers'): string
    {
        $prefix = match ($category) {
            'computers' => 'AST-COMP-',
            'printers' => 'AST-PRN-',
            'devices' => 'AST-DEV-',
            'furniture' => 'AST-FRN-',
            'vehicles' => 'AST-VEH-',
            default => 'AST-GEN-',
        };

        $num = 1;
        while (FixedAsset::where('asset_code', sprintf('%s%03d', $prefix, $num))->exists()) {
            $num++;
        }

        return sprintf('%s%03d', $prefix, $num);
    }

    /**
     * احتساب جدول الإهلاك التاريخي سنة بسنة للأصل الثابت من تاريخ الشراء حتى سنة محددة
     * وفق معيار القسط الثابت المعتمد في صناديق التأمين الخاصة، مع الاحتفاظ بالقيمة التذكارية (1.00 ج.م)
     */
    public function calculateSchedule(FixedAsset $asset, ?int $untilYear = null): array
    {
        $purchaseDate = Carbon::parse($asset->purchase_date);
        $purchaseYear = (int) $purchaseDate->year;
        $purchaseMonth = (int) $purchaseDate->month;
        $currentYear = (int) date('Y');
        $targetYear = $untilYear ?? max($currentYear, $purchaseYear);

        $purchaseCost = (float) $asset->purchase_cost;
        $rate = (float) $asset->depreciation_rate;
        $salvageValue = (float) ($asset->salvage_value ?? 1.00);

        if ($rate <= 0 || $purchaseCost <= 0) {
            return [];
        }

        // القسط السنوي الكامل
        $fullAnnualDep = round($purchaseCost * ($rate / 100), 2);
        if ($fullAnnualDep <= 0) {
            return [];
        }

        $schedule = [];
        $openingValue = $purchaseCost;
        $accumulated = 0.0;

        for ($year = $purchaseYear; $year <= $targetYear; $year++) {
            if ($openingValue <= $salvageValue) {
                // الأصل مهلك دفترياً بالكامل، تظل قيمته الدفترية 1.00 ج.م كقيمة تذكارية
                $depAmount = 0.0;
                $endingValue = $salvageValue;
                $accumulated = round($purchaseCost - $salvageValue, 2);
            } else {
                // نسبة الأشهر في سنة الشراء الأولى (Proration)
                if ($year === $purchaseYear) {
                    $monthsActive = 12 - $purchaseMonth + 1;
                    $depAmount = round($fullAnnualDep * ($monthsActive / 12), 2);
                } else {
                    $depAmount = $fullAnnualDep;
                }

                // التأكد من عدم تجاوز الحد الأقصى المسموح بإهلاكه (الاحتفاظ بـ 1.00 ج.م قيمة تذكارية)
                $maxAllowableDep = round($openingValue - $salvageValue, 2);
                if ($depAmount > $maxAllowableDep) {
                    $depAmount = $maxAllowableDep;
                }

                $endingValue = round($openingValue - $depAmount, 2);
                $accumulated = round($accumulated + $depAmount, 2);
            }

            $schedule[] = [
                'financial_year' => $year,
                'opening_book_value' => $openingValue,
                'depreciation_amount' => $depAmount,
                'accumulated_depreciation' => $accumulated,
                'ending_book_value' => $endingValue,
                'is_fully_depreciated' => ($endingValue <= $salvageValue),
            ];

            $openingValue = $endingValue;
        }

        return $schedule;
    }

    /**
     * مزامنة وتحديث سجل جدول الإهلاك التاريخي للأصل في قاعدة البيانات
     */
    public function syncDepreciationSchedule(FixedAsset $asset, ?int $untilYear = null): void
    {
        $schedule = $this->calculateSchedule($asset, $untilYear);

        DB::transaction(function () use ($asset, $schedule) {
            foreach ($schedule as $row) {
                $depRecord = FixedAssetDepreciation::where('fixed_asset_id', $asset->id)
                    ->where('financial_year', $row['financial_year'])
                    ->first();

                // إذا كان مسجلاً ومرحلاً بقيد محاسبي مسبقاً، نحافظ على قيده ولا نعدله
                if ($depRecord && $depRecord->is_posted) {
                    continue;
                }

                FixedAssetDepreciation::updateOrCreate(
                    [
                        'fixed_asset_id' => $asset->id,
                        'financial_year' => $row['financial_year'],
                    ],
                    [
                        'opening_book_value' => $row['opening_book_value'],
                        'depreciation_amount' => $row['depreciation_amount'],
                        'accumulated_depreciation' => $row['accumulated_depreciation'],
                        'ending_book_value' => $row['ending_book_value'],
                    ]
                );
            }

            // تحديث حالة الأصل
            $lastRow = end($schedule);
            if ($lastRow && $lastRow['is_fully_depreciated']) {
                $asset->update(['status' => 'fully_depreciated']);
            } elseif ($asset->status === 'fully_depreciated' && $lastRow && ! $lastRow['is_fully_depreciated']) {
                $asset->update(['status' => 'in_service']);
            }
        });
    }

    /**
     * ترحيل وتوليد قيد الإهلاك السنوي لجميع الأصول (أو لأصل محدد) في اليومية العامة
     */
    public function postAnnualDepreciation(int $year, array|int|null $assetIds = null, ?int $userId = null): JournalEntry
    {
        $postingDate = "{$year}-12-31";
        // التحقق من فتح الفترة المالية للسنة المعنية
        $this->periodService->assertOpen($postingDate);

        return DB::transaction(function () use ($year, $postingDate, $assetIds, $userId) {
            $query = FixedAssetDepreciation::where('financial_year', $year)
                ->where('is_posted', false)
                ->where('depreciation_amount', '>', 0)
                ->with('fixedAsset');

            if ($assetIds) {
                $ids = is_array($assetIds) ? $assetIds : [$assetIds];
                $query->whereIn('fixed_asset_id', $ids);
            }

            $depreciations = $query->lockForUpdate()->get();

            if ($depreciations->isEmpty()) {
                throw ValidationException::withMessages([
                    'general' => "لا توجد أقساط إهلاك غير مرحلة لعام {$year}.",
                ]);
            }

            $totalDepAmount = 0.0;
            $itemsSummary = [];

            foreach ($depreciations as $dep) {
                $amt = (float) $dep->depreciation_amount;
                $totalDepAmount = round($totalDepAmount + $amt, 2);
                $itemsSummary[] = $dep->fixedAsset->name . ' (' . number_format($amt, 2) . ' ج.م)';
            }

            // تحديد حساب المصروف الإداري وحساب الأصول المقابل
            $expenseAccount = Account::where('code', '5105')->where('is_active', true)->first()
                ?? fund_account('management_expense', '5105');

            $assetAccount = Account::where('code', '1205')->where('is_active', true)->first()
                ?? Account::where('code', 'LIKE', '12%')->where('type', 'asset')->first();

            if (! $expenseAccount || ! $assetAccount) {
                throw new \Exception('لم يتم العثور على حساب مصروف الإهلاك (5105) أو حساب الأصول (1205) في دليل الحسابات.');
            }

            $description = "إثبات قيد إهلاك الأصول الثابتة السنوي عن العام المالي {$year} (إجمالي " . count($depreciations) . " أصل)";

            $entry = $this->accountingService->createJournalEntry(
                date: $postingDate,
                description: $description,
                lines: [
                    [
                        'account_id' => $expenseAccount->id,
                        'debit' => $totalDepAmount,
                        'credit' => 0,
                        'memo' => "إهلاك أجهزة ومعدات عن عام {$year}",
                    ],
                    [
                        'account_id' => $assetAccount->id,
                        'debit' => 0,
                        'credit' => $totalDepAmount,
                        'memo' => "مجمع إهلاك الأجهزة والمعدات عن عام {$year}",
                    ],
                ],
                referenceType: FixedAsset::class,
                referenceId: null,
                createdBy: $userId ?? auth()->id()
            );

            // تحديث السجلات المرحّلة برقم القيد
            foreach ($depreciations as $dep) {
                $dep->update([
                    'is_posted' => true,
                    'journal_entry_id' => $entry->id,
                    'posted_at' => now(),
                    'posted_by' => $userId ?? auth()->id(),
                ]);
            }

            AuditLog::create([
                'user_id' => $userId ?? auth()->id(),
                'action' => 'post_fixed_asset_annual_depreciation',
                'route_name' => 'fixed-assets.post-depreciation',
                'method' => 'POST',
                'ip_address' => request()->ip(),
                'auditable_type' => JournalEntry::class,
                'auditable_id' => $entry->id,
                'metadata' => [
                    'financial_year' => $year,
                    'total_amount' => $totalDepAmount,
                    'assets_count' => count($depreciations),
                ],
            ]);

            return $entry;
        });
    }
}
