<?php

namespace App\Services;

use App\Exceptions\FundAssetsUnavailableException;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class FundAssetsProvider
{
    /**
     * استخراج إجمالي أصول الصندوق الفعلية من واقع الدفاتر المحاسبية حتى تاريخ التسوية
     * // PENDING_LEGAL_CONFIRMATION: L-09 (التعريف القانوني الدقيق لأموال الصندوق لنسبة الـ 20% للخروج الجماعي)
     *
     * @param  Carbon|string|null  $asOfDate  تاريخ التسوية أو التاريخ المرجعي
     * @param  bool  $allowZero  هل يُسمح برصيد صفر دون إلقاء استثناء؟
     * @return float إجمالي أصول الصندوق الفعلية
     *
     * @throws FundAssetsUnavailableException إذا تعذر احتساب الأصول أو كانت غير متوفرة
     */
    public function getTotalAssetsAsOf($asOfDate = null, bool $allowZero = false): float
    {
        $date = $asOfDate instanceof Carbon
            ? $asOfDate->format('Y-m-d')
            : ($asOfDate ? Carbon::parse($asOfDate)->format('Y-m-d') : date('Y-m-d'));

        // حساب صافي الأصول (المدين - الدائن) من واقع سطور قيود اليومية لجميع حسابات الأصول (الكود يبدأ بـ 1 أو النوع asset)
        // مع توحيد فلترة القيود الافتتاحية ومعالجة أزواج العكس (FA-01 & XC-01)
        $query = DB::table('journal_entry_lines')
            ->join('journal_entries', 'journal_entry_lines.journal_entry_id', '=', 'journal_entries.id')
            ->join('accounts', 'journal_entry_lines.account_id', '=', 'accounts.id')
            ->whereDate('journal_entries.date', '<=', $date)
            ->where('accounts.is_active', true)
            ->where(function ($q) {
                $q->where('accounts.type', 'asset')
                    ->orWhere(function ($sub) {
                        $sub->whereNull('accounts.type')->where('accounts.code', 'like', '1%');
                    });
            });

        if (Schema::hasColumn('journal_entries', 'reference_number')) {
            $query->where(function ($sub) {
                $sub->whereNull('journal_entries.reference_number')
                    ->orWhere('journal_entries.reference_number', 'not like', 'JV-OPN%');
            });
        }

        $result = $query->selectRaw('SUM(journal_entry_lines.debit) - SUM(journal_entry_lines.credit) as total_assets')
            ->value('total_assets');

        if ($result === null && ! $allowZero) {
            throw new FundAssetsUnavailableException("تعذر استخراج إجمالي أصول الصندوق من الدفاتر المحاسبية حتى تاريخ {$date}.");
        }

        $assets = (float) ($result ?? 0);

        if ($assets <= 0 && ! $allowZero) {
            throw new FundAssetsUnavailableException("إجمالي أصول الصندوق المسجلة بالدفاتر المحاسبية حتى تاريخ {$date} غير متوفرة أو تساوي صفراً.");
        }

        return round($assets, 2);
    }
}
