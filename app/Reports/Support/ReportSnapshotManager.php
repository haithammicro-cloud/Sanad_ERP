<?php

namespace App\Reports\Support;

use App\Models\ReportSnapshot;
use Illuminate\Support\Facades\Auth;

class ReportSnapshotManager
{
    /**
     * استرجاع لقطة معتمدة ومجمدة لتقرير ما
     */
    public static function findLocked(string $reportKey, string $periodKey, array $filters = []): ?ReportSnapshot
    {
        $hash = md5(json_encode(self::normalizeFilters($filters)));

        return ReportSnapshot::where('report_key', $reportKey)
            ->where('period_key', $periodKey)
            ->where('filters_hash', $hash)
            ->where('locked', true)
            ->first();
    }

    /**
     * حفظ وتجميد لقطة مالية رسمية
     */
    public static function freeze(string $reportKey, string $periodKey, array $filters, array $payload, ?int $userId = null): ReportSnapshot
    {
        $hash = md5(json_encode(self::normalizeFilters($filters)));
        $user = $userId ?? Auth::id();

        return ReportSnapshot::updateOrCreate(
            [
                'report_key' => $reportKey,
                'period_key' => $periodKey,
                'filters_hash' => $hash,
            ],
            [
                'payload' => $payload,
                'generated_by' => $user,
                'generated_at' => now(),
                'locked' => true,
                'locked_by' => $user,
                'locked_at' => now(),
            ]
        );
    }

    /**
     * إلغاء التجميد (يتطلب صلاحية خاصة)
     */
    public static function unfreeze(string $reportKey, string $periodKey, array $filters = []): bool
    {
        $hash = md5(json_encode(self::normalizeFilters($filters)));

        $snapshot = ReportSnapshot::where('report_key', $reportKey)
            ->where('period_key', $periodKey)
            ->where('filters_hash', $hash)
            ->first();

        if ($snapshot) {
            $snapshot->update([
                'locked' => false,
                'locked_by' => null,
                'locked_at' => null,
            ]);
            return true;
        }

        return false;
    }

    protected static function normalizeFilters(array $filters): array
    {
        ksort($filters);
        return $filters;
    }
}
