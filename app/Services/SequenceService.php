<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class SequenceService
{
    /**
     * توليد رقم تسلسلي تالي مؤمن بقفل تشاؤمي لمنع حالات السباق (Race Conditions)
     *
     * @param  string  $name  اسم العداد (مثال: vouchers_receipt)
     * @param  string  $prefix  بادئة الكود (مثال: REC-)
     * @param  int|null  $year  سنة التسلسل لتصفير العداد سنوياً (اختياري)
     * @param  int  $padLength  عدد خانات الرقم (افتراضياً 4 خانات: 0001)
     */
    public function nextSequence(string $name, string $prefix = '', ?int $year = null, int $padLength = 4): string
    {
        return DB::transaction(function () use ($name, $prefix, $year, $padLength) {
            $record = DB::table('system_sequences')
                ->where('name', $name)
                ->lockForUpdate()
                ->first();

            if (! $record) {
                // إنشاء العداد في حال عدم وجوده مسبقاً
                DB::table('system_sequences')->insert([
                    'name' => $name,
                    'prefix' => $prefix,
                    'year' => $year,
                    'current_value' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $record = DB::table('system_sequences')
                    ->where('name', $name)
                    ->lockForUpdate()
                    ->first();
            }

            $currentVal = (int) $record->current_value;

            // في حال وجود سنة محددة واختلفت السنة الحالية، يتم تصفير العداد للسنة الجديدة
            if ($year !== null && (int) $record->year !== (int) $year) {
                $currentVal = 0;
            }

            $nextVal = $currentVal + 1;

            DB::table('system_sequences')
                ->where('id', $record->id)
                ->update([
                    'current_value' => $nextVal,
                    'year' => $year,
                    'prefix' => $prefix,
                    'updated_at' => now(),
                ]);

            $padded = str_pad((string) $nextVal, $padLength, '0', STR_PAD_LEFT);

            return $prefix.($year ? $year.'-' : '').$padded;
        });
    }

    /**
     * توليد رقم سند قبض أو صرف مؤمن تشاؤمياً
     * مثال: REC-20261013-0001 أو PAY-20261013-0001
     */
    public function nextVoucherNumber(string $type = 'receipt', ?string $date = null): string
    {
        $dt = $date ? Carbon::parse($date) : now();
        $dateStr = $dt->format('Ymd');
        $prefix = ($type === 'receipt' ? 'REC-' : 'PAY-').$dateStr.'-';
        $seqName = 'vouchers_'.$type.'_'.$dateStr;

        return DB::transaction(function () use ($seqName, $prefix) {
            $record = DB::table('system_sequences')
                ->where('name', $seqName)
                ->lockForUpdate()
                ->first();

            if (! $record) {
                // إذا لم يوجد عداد لهذا اليوم، نبدأ من 0
                DB::table('system_sequences')->insert([
                    'name' => $seqName,
                    'prefix' => $prefix,
                    'current_value' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $record = DB::table('system_sequences')
                    ->where('name', $seqName)
                    ->lockForUpdate()
                    ->first();
            }

            $nextVal = ((int) $record->current_value) + 1;

            DB::table('system_sequences')
                ->where('id', $record->id)
                ->update([
                    'current_value' => $nextVal,
                    'updated_at' => now(),
                ]);

            return $prefix.str_pad((string) $nextVal, 4, '0', STR_PAD_LEFT);
        });
    }

    /**
     * توليد رقم مذكرة قروض مؤمن تشاؤمياً للسنة والشهر
     * مثال: 2026-10-001
     */
    public function nextLoanMemoSerial(?string $date = null): string
    {
        return $this->nextMonthlyPrefixedSerial('loan_memos', '', $date);
    }

    /**
     * توليد رقم مذكرة مزايا تأمينية مؤمن تشاؤمياً للسنة والشهر
     * مثال: BM-2026-11-001
     */
    public function nextBenefitMemoSerial(?string $date = null): string
    {
        return $this->nextMonthlyPrefixedSerial('benefit_memos', 'BM-', $date);
    }

    private function nextMonthlyPrefixedSerial(string $seriesKey, string $codePrefix = '', ?string $date = null): string
    {
        $dt = $date ? Carbon::parse($date) : now();
        $year = $dt->format('Y');
        $month = $dt->format('m');
        $seqName = "{$seriesKey}_{$year}_{$month}";
        $prefix = "{$codePrefix}{$year}-{$month}-";

        return DB::transaction(function () use ($seqName, $prefix) {
            $record = DB::table('system_sequences')
                ->where('name', $seqName)
                ->lockForUpdate()
                ->first();

            if (! $record) {
                DB::table('system_sequences')->insert([
                    'name' => $seqName,
                    'prefix' => $prefix,
                    'current_value' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $record = DB::table('system_sequences')
                    ->where('name', $seqName)
                    ->lockForUpdate()
                    ->first();
            }

            $nextVal = ((int) $record->current_value) + 1;

            DB::table('system_sequences')
                ->where('id', $record->id)
                ->update([
                    'current_value' => $nextVal,
                    'updated_at' => now(),
                ]);

            return $prefix.str_pad((string) $nextVal, 3, '0', STR_PAD_LEFT);
        });
    }

    /**
     * توليد رقم تسلسلي تالي للدراسات الاكتوارية مؤمن تشاؤمياً لمنع الفجوات وحالات السباق (SET-10)
     */
    public function nextActuarialStudyNumber(): int
    {
        return DB::transaction(function () {
            $maxFromTable = (int) DB::table('actuarial_studies')->max('study_number');
            $record = DB::table('system_sequences')
                ->where('name', 'actuarial_studies')
                ->lockForUpdate()
                ->first();

            if (! $record) {
                DB::table('system_sequences')->insert([
                    'name' => 'actuarial_studies',
                    'prefix' => '',
                    'year' => null,
                    'current_value' => $maxFromTable,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $record = DB::table('system_sequences')
                    ->where('name', 'actuarial_studies')
                    ->lockForUpdate()
                    ->first();
            }

            $currentVal = max((int) $record->current_value, $maxFromTable);
            $nextVal = $currentVal + 1;

            DB::table('system_sequences')
                ->where('id', $record->id)
                ->update([
                    'current_value' => $nextVal,
                    'updated_at' => now(),
                ]);

            return $nextVal;
        });
    }
}
