<?php

namespace App\Imports;

use App\Http\Controllers\LoanController;
use App\Models\Member;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class InstallmentsImport implements ToModel, WithHeadingRow
{
    protected $targetYear;

    protected $targetMonth;

    protected bool $carryVarianceToNext;

    protected int $rowCounter = 0;

    protected array $report = [
        'target_year' => null,
        'target_month' => null,
        'total_rows' => 0,
        'processed_count' => 0,
        'skipped_count' => 0,
        'total_amount' => 0.0,
        'total_principal' => 0.0,
        'total_interest' => 0.0,
        'processed_records' => [],
        'unmatched_records' => [],
    ];

    public function __construct($targetYear, $targetMonth, bool $carryVarianceToNext = false)
    {
        $this->targetYear = (int) $targetYear;
        $this->targetMonth = (int) $targetMonth;
        $this->carryVarianceToNext = $carryVarianceToNext;

        $this->report['target_year'] = $this->targetYear;
        $this->report['target_month'] = $this->targetMonth;
    }

    public function getReport(): array
    {
        return $this->report;
    }

    /**
     * استخراج قيمة الحقل بمرونة من مصفوفة السطر بدلالة المفاتيح المباشرة أو الكلمات المفتاحية
     */
    protected function extractField(array $row, array $directKeys, array $keywords): ?string
    {
        // 1. فحص المفاتيح المباشرة بدقة
        foreach ($directKeys as $key) {
            if (array_key_exists($key, $row) && $row[$key] !== null && trim((string) $row[$key]) !== '') {
                return trim((string) $row[$key]);
            }
        }

        // 2. فحص المفاتيح بعد التطبيع (إزالة الفواصل والرموز وتوحيد الأحرف العربية)
        foreach ($row as $k => $v) {
            if ($v === null || trim((string) $v) === '') {
                continue;
            }
            $cleanKey = strtolower(preg_replace('/[^a-zA-Z0-9\x{0621}-\x{064A}]/u', '', (string) $k));

            foreach ($directKeys as $dk) {
                $cleanDk = strtolower(preg_replace('/[^a-zA-Z0-9\x{0621}-\x{064A}]/u', '', (string) $dk));
                if ($cleanKey === $cleanDk) {
                    return trim((string) $v);
                }
            }

            foreach ($keywords as $kw) {
                if (str_contains($cleanKey, $kw)) {
                    return trim((string) $v);
                }
            }
        }

        return null;
    }

    public function model(array $row): Model|array|null
    {
        $this->rowCounter++;
        $this->report['total_rows']++;

        // 1. استخراج الرقم القومي من كافة الصيغ المحتملة (عربي وإنجليزي وسلاجز)
        $rawNationalId = $this->extractField(
            $row,
            [
                'alrkm_alkomy', 'alrkm_alkwmy', 'alrkm_alqwmy', 'rkm_alkomy', 'rkm_alkwmy',
                'national_id', 'nid', 'nationalid', 'الرقم_القومي', 'الرقم_القومى', 'رقم_قومي',
                'بطاقة_الرقم_القومي', 'رقم_البطاقة',
            ],
            ['komy', 'kwmy', 'qomy', 'qwmy', 'national', 'قومي', 'قومى', 'بطاق']
        );

        $nationalId = null;
        if ($rawNationalId !== null) {
            if (is_numeric($rawNationalId) && (str_contains((string) $rawNationalId, 'E') || str_contains((string) $rawNationalId, 'e') || str_contains((string) $rawNationalId, '.'))) {
                $rawNationalId = sprintf('%.0f', (float) $rawNationalId);
            }
            $nationalId = preg_replace('/[^0-9]/', '', (string) $rawNationalId);
            if (empty($nationalId)) {
                $nationalId = null;
            }
        }

        // 2. استخراج كود الموظف / كود العضو
        $rawEmployeeId = $this->extractField(
            $row,
            [
                'kod_almothf', 'kwd_almothf', 'kod_almwzf', 'kwd_almwzf', 'rkm_almothf', 'rkm_almwzf',
                'employee_id', 'member_code', 'code', 'كود_الموظف', 'كود_العضو', 'رقم_الموظف',
                'رقم_العضو', 'كود_العامل', 'رقم_الملف', 'كود',
            ],
            ['mothf', 'mwzf', 'mowazaf', 'employee', 'موظف', 'عامل', 'عضو', 'membercode']
        );

        $employeeId = null;
        if ($rawEmployeeId !== null) {
            if (is_numeric($rawEmployeeId) && (str_contains((string) $rawEmployeeId, 'E') || str_contains((string) $rawEmployeeId, 'e'))) {
                $rawEmployeeId = sprintf('%.0f', (float) $rawEmployeeId);
            }
            $employeeId = trim((string) $rawEmployeeId);
            if (empty($employeeId)) {
                $employeeId = null;
            }
        }

        // 3. استخراج اسم العضو (إن وجد لتوثيق التقرير)
        $memberName = $this->extractField(
            $row,
            [
                'asm_alaado', 'esm_aladw', 'asm_aladw', 'esm_almothf', 'asm_almothf',
                'name', 'member_name', 'full_name', 'اسم_العضو', 'اسم_الموظف', 'الاسم',
            ],
            ['asm', 'esm', 'name', 'اسم']
        );

        // 4. استخراج قيمة القسط
        $rawAmount = $this->extractField(
            $row,
            [
                'kym_alkst', 'kym_alqst', 'qym_alqst', 'kymt_alkst', 'qymt_alqst', 'alkst', 'alqst',
                'paid_amount', 'amount', 'installment', 'installment_amount', 'قيمة_القسط', 'القسط',
                'الاستقطاع', 'المسدد', 'المبلغ', 'قسط_القرض', 'المستقطع',
            ],
            ['alkst', 'alqst', 'kym', 'qym', 'paid', 'amount', 'قسط', 'استقطاع', 'مسدد', 'مستقطع']
        ) ?? ($row['amount'] ?? 0);

        $cleanedAmount = str_replace([',', ' '], '', trim((string) $rawAmount));
        $paidAmount = is_numeric($cleanedAmount) ? (float) round((float) $cleanedAmount, 2) : 0.0;

        // التحقق من صحة المدخلات الأساسية
        if (! $nationalId && ! $employeeId) {
            $this->report['skipped_count']++;
            $this->report['unmatched_records'][] = [
                'row' => $this->rowCounter,
                'name' => $memberName ?: 'غير محدد',
                'national_id' => null,
                'employee_id' => null,
                'amount' => $rawAmount,
                'reason' => 'لم يتم العثور على الرقم القومي أو كود الموظف في هذا السطر.',
            ];

            return null;
        }

        if ($paidAmount <= 0 || $paidAmount > 10000000) {
            $this->report['skipped_count']++;
            $this->report['unmatched_records'][] = [
                'row' => $this->rowCounter,
                'name' => $memberName ?: 'غير محدد',
                'national_id' => $nationalId,
                'employee_id' => $employeeId,
                'amount' => $rawAmount,
                'reason' => 'مبلغ القسط المسجل غير صالح أو مساوٍ للصفر.',
            ];

            return null;
        }

        // البحث عن العضو
        $member = Member::where(function ($query) use ($nationalId, $employeeId) {
            if ($nationalId) {
                $query->where('national_id', $nationalId);
            }
            if ($employeeId) {
                $query->orWhere('employee_id', $employeeId);
                $query->orWhere('code', $employeeId);
            }
        })->first();

        if (! $member) {
            $this->report['skipped_count']++;
            $this->report['unmatched_records'][] = [
                'row' => $this->rowCounter,
                'name' => $memberName ?: 'غير مسجل',
                'national_id' => $nationalId,
                'employee_id' => $employeeId,
                'amount' => $paidAmount,
                'reason' => 'العضو غير مسجل في قاعدة البيانات بالنظام.',
            ];

            return null;
        }

        // جلب القروض النشطة والمعتمدة التي تم صرف شيكاتها
        $loans = $member->loans()->whereIn('status', ['active', 'approved'])->get();

        if ($loans->isEmpty()) {
            $this->report['skipped_count']++;
            $this->report['unmatched_records'][] = [
                'row' => $this->rowCounter,
                'name' => $member->name,
                'national_id' => $member->national_id,
                'employee_id' => $member->employee_id ?: $member->code,
                'amount' => $paidAmount,
                'reason' => 'لا يوجد قرض نشط أو معتمد ومصروف الشيك لهذا العضو.',
            ];

            return null;
        }

        $matchedAnyInstallment = false;

        foreach ($loans as $loan) {
            // جلب قسط هذا الشهر
            $installment = $loan->installments()
                ->whereYear('due_date', $this->targetYear)
                ->whereMonth('due_date', $this->targetMonth)
                ->first();

            if (! $installment) {
                continue;
            }

            if ($installment->is_paid) {
                $this->report['skipped_count']++;
                $this->report['unmatched_records'][] = [
                    'row' => $this->rowCounter,
                    'name' => $member->name,
                    'national_id' => $member->national_id,
                    'employee_id' => $member->employee_id ?: $member->code,
                    'amount' => $paidAmount,
                    'reason' => "القسط رقم ({$installment->installment_number}) لشهر {$this->targetMonth}-{$this->targetYear} مسدد مسبقاً بمبلغ ({$installment->paid_amount}).",
                ];
                $matchedAnyInstallment = true;

                continue;
            }

            // فرض مبدأ الفصل بين المهام (Maker-Checker): لا يجوز لمنشئ القرض تحصيل أقساطه بنفسه
            \App\Traits\HasApproval::checkNotSelf(
                $loan->created_by,
                auth()->id(),
                "تحصيل قسط القرض رقم {$loan->id}"
            );

            $matchedAnyInstallment = true;

            if ($this->carryVarianceToNext) {
                app(\App\Services\LoanInstallmentService::class)->settleInstallmentWithCarryForward(
                    installment: $installment,
                    paidAmount: $paidAmount,
                    paidDate: now()->format('Y-m-d'),
                    penalty: 0.0,
                    notes: 'تحصيل مجمع عبر ملف الإكسيل'
                );

                $this->recordProcessedRow($member, $loan, $installment, $paidAmount, 'سداد مع ترحيل الفارق عبر الإكسيل');

                continue;
            }

            DB::transaction(function () use ($loan, $installment, $paidAmount, $member) {
                $expectedAmount = (float) round((float) ($installment->total_installment ?? ($installment->amount ?? ($installment->principal_amount + $installment->interest_amount))), 2);
                $previousPaid = (float) round((float) ($installment->paid_amount ?? 0), 2);
                $newAccumulatedPaid = (float) round((float) bcadd((string) $previousPaid, (string) $paidAmount, 4), 2);
                $isFullyPaid = bccomp((string) $newAccumulatedPaid, (string) $expectedAmount, 2) >= 0;

                // مطابقة المبالغ وتسجيل الملاحظات آلياً
                $notes = 'سداد مطابق عبر ملف الإكسيل';
                if ($newAccumulatedPaid < $expectedAmount) {
                    $notes = "سداد جزئي: المطلوب ({$expectedAmount}) والمسدد ({$newAccumulatedPaid})";
                } elseif ($newAccumulatedPaid > $expectedAmount) {
                    $notes = "سداد بالزيادة: المطلوب ({$expectedAmount}) والمسدد ({$newAccumulatedPaid})";
                }

                $updateData = [
                    'paid_amount' => $newAccumulatedPaid,
                    'paid_at' => now()->format('Y-m-d'),
                    'paid_date' => now()->format('Y-m-d'),
                    'notes' => $notes,
                    'is_paid' => $isFullyPaid ? 1 : 0,
                    'status' => $isFullyPaid ? 'paid' : 'pending',
                ];

                $installment->update($updateData);

                // توليد قيد اليومية العام آلياً لهذا القسط المحصل
                LoanController::createInstallmentJournalEntry(
                    $installment,
                    $installment->paid_at,
                    $paidAmount,
                    0
                );

                // تنشيط القرض إن كان في حالة معتمد
                if ($loan->status === 'approved') {
                    $loan->update(['status' => 'active']);
                }

                // إكمال القرض إذا كانت كافة الأقساط مسددة بالكامل
                if ($isFullyPaid) {
                    $remainingUnpaid = $loan->installments()
                        ->where('id', '!=', $installment->id)
                        ->where('is_paid', false)
                        ->count();

                    if ($remainingUnpaid === 0) {
                        $loan->update(['status' => 'completed']);
                    }
                }

                $this->recordProcessedRow($member, $loan, $installment, $paidAmount, $notes);
            });
        }

        if (! $matchedAnyInstallment) {
            $this->report['skipped_count']++;
            $this->report['unmatched_records'][] = [
                'row' => $this->rowCounter,
                'name' => $member->name,
                'national_id' => $member->national_id,
                'employee_id' => $member->employee_id ?: $member->code,
                'amount' => $paidAmount,
                'reason' => "لا يوجد قسط مستحق لشهر {$this->targetMonth}-{$this->targetYear} في قروض هذا العضو.",
            ];
        }

        return null;
    }

    protected function recordProcessedRow(Member $member, $loan, $installment, float $paidAmount, string $notes): void
    {
        $this->report['processed_count']++;
        $this->report['total_amount'] = (float) bcadd((string) $this->report['total_amount'], (string) $paidAmount, 2);
        $this->report['total_principal'] = (float) bcadd((string) $this->report['total_principal'], (string) ($installment->principal_amount ?? 0), 2);
        $this->report['total_interest'] = (float) bcadd((string) $this->report['total_interest'], (string) ($installment->interest_amount ?? 0), 2);

        $this->report['processed_records'][] = [
            'row' => $this->rowCounter,
            'member_id' => $member->id,
            'member_name' => $member->name,
            'national_id' => $member->national_id,
            'employee_id' => $member->employee_id ?: $member->code,
            'loan_id' => $loan->id,
            'installment_number' => $installment->installment_number,
            'expected_amount' => (float) ($installment->total_installment ?? 0),
            'paid_amount' => $paidAmount,
            'status' => $installment->status,
            'notes' => $notes,
        ];
    }
}
