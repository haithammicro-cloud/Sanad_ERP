<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * العداد السنوي التراكمي لأرقام التقارير الرسمية
 * محمي بأقفال تشاؤمية صارمة لمنع سباق الترقيم (Race Conditions)
 */
class ReportSerial extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'year'    => 'integer',
        'last_no' => 'integer',
    ];

    /**
     * توليد الرقم المسلسل الرسمي التالي بصورة ذرية مقفولة
     */
    public static function generateNext(?int $year = null): string
    {
        $targetYear = $year ?? (int) date('Y');

        return DB::transaction(function () use ($targetYear) {
            /** @var self $record */
            $record = static::where('year', $targetYear)->lockForUpdate()->first();

            if (! $record) {
                $record = static::create([
                    'year'    => $targetYear,
                    'last_no' => 0,
                ]);
                // قفل السجل حديث الإنشاء
                $record = static::where('id', $record->id)->lockForUpdate()->first();
            }

            $record->last_no += 1;
            $record->save();

            return sprintf('RPT-%04d-%06d', $targetYear, $record->last_no);
        });
    }
}
