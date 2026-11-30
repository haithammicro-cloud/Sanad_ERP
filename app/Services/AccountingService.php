<?php

namespace App\Services;

use App\FinancialPeriodService;
use App\Models\Account;
use App\Models\JournalEntry;
use Exception;
use Illuminate\Support\Facades\DB;

class AccountingService
{
    /**
     * إنشاء قيد محاسبي جديد محصن وفق معايير التدقيق الجنائي والقيد المزدوج (T-41, T-42)
     *
     * @param  string  $date  تاريخ القيد
     * @param  string  $description  بيان القيد
     * @param  array  $lines  أطراف القيد (مصفوفة تحتوي على حساب، مدين، دائن، وملاحظة)
     * @param  string|null  $referenceType  نوع الحركة المرتبطة (مثال: App\Models\Loan)
     * @param  int|null  $referenceId  رقم الحركة المرتبطة (مثال: ID القرض)
     * @param  int|null  $createdBy  المستخدم منشئ القيد
     * @param  string|null  $referenceNumber  رقم السند أو المرجع الفريد
     *
     * @throws Exception
     */
    public function createJournalEntry(
        string $date,
        string $description,
        array $lines,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?int $createdBy = null,
        ?string $referenceNumber = null
    ): JournalEntry {
        // 0. التحقق من أن الفترة المالية مفتوحة
        app(FinancialPeriodService::class)->assertOpen($date);

        if (count($lines) < 2) {
            throw new Exception('خطأ محاسبي: القيد المحاسبي يجب أن يحتوي على طرفين على الأقل (مدين ودائن).');
        }

        // 1. حساب إجمالي المدين والدائن بدقة 4 أرقام عشرية باستخدام bcmath والتحقق من صحة البنود والحسابات (T-41, T-42)
        $totalDebit = '0.0000';
        $totalCredit = '0.0000';
        $validatedLines = [];

        foreach ($lines as $index => $line) {
            $accountId = $line['account_id'] ?? null;
            if (! $accountId) {
                throw new Exception('خطأ محاسبي: البند رقم '.($index + 1).' لا يحتوي على حساب محاسبي محدد.');
            }

            // أ. التحقق من وجود الحساب ونشاطه وأنه ليس حساباً رئيسياً (T-42)
            $account = Account::find($accountId);
            if (! $account) {
                throw new Exception("خطأ محاسبي: الحساب المحاسبي رقم {$accountId} غير موجود في شجرة الحسابات.");
            }

            if (isset($account->is_active) && ! $account->is_active) {
                throw new Exception("خطأ محاسبي: الحساب المحاسبي '{$account->name}' ({$account->code}) معطل ولا يجوز الترحيل عليه.");
            }

            if (strlen($account->code) <= 2 || (isset($account->is_header) && $account->is_header)) {
                throw new Exception("خطأ محاسبي: الحساب '{$account->name}' ({$account->code}) هو حساب رئيسي مجمل، ولا يجوز الترحيل المباشر إلا على الحسابات التشغيلية.");
            }

            // ب. فحص المبالغ ومنع السالب والطرفين معاً (T-40, T-42)
            $debitRaw = isset($line['debit']) ? strval($line['debit']) : '0';
            $creditRaw = isset($line['credit']) ? strval($line['credit']) : '0';

            $debit = bcadd('0', $debitRaw, 4);
            $credit = bcadd('0', $creditRaw, 4);

            if (bccomp($debit, '0', 4) < 0 || bccomp($credit, '0', 4) < 0) {
                throw new Exception('خطأ محاسبي: لا يجوز إدخال مبالغ سالبة في أسطر القيد المحاسبي.');
            }

            if (bccomp($debit, '0', 4) > 0 && bccomp($credit, '0', 4) > 0) {
                throw new Exception('خطأ محاسبي: لا يجوز أن يحتوي السطر الواحد على مبلغ مدين ودائن في نفس الوقت.');
            }

            if (bccomp($debit, '0', 4) === 0 && bccomp($credit, '0', 4) === 0) {
                throw new Exception('خطأ محاسبي: لا يجوز إدخال سطر قيد بقيمة صفر في كلا الطرفين.');
            }

            $totalDebit = bcadd($totalDebit, $debit, 4);
            $totalCredit = bcadd($totalCredit, $credit, 4);

            $validatedLines[] = [
                'account_id' => $account->id,
                'debit' => $debit,
                'credit' => $credit,
                'memo' => $line['memo'] ?? null,
            ];
        }

        // 2. التحقق من اتزان القيد المزدوج باستخدام bcmath (T-41)
        if (bccomp($totalDebit, $totalCredit, 4) !== 0) {
            throw new Exception("خطأ محاسبي: القيد غير متزن. إجمالي المدين ({$totalDebit}) لا يساوي إجمالي الدائن ({$totalCredit}).");
        }

        if (bccomp($totalDebit, '0', 4) <= 0) {
            throw new Exception('خطأ محاسبي: لا يمكن إنشاء قيد محاسبي بقيمة إجمالية صفر أو سالبة.');
        }

        // 3. المعاملة الذرية لحفظ القيد وأسطره
        return DB::transaction(function () use ($date, $description, $validatedLines, $referenceType, $referenceId, $createdBy, $referenceNumber) {
            $journalEntry = JournalEntry::create([
                'date' => $date,
                'description' => $description,
                'status' => 'posted',
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'reference_number' => $referenceNumber,
                'created_by' => $createdBy ?? auth()->id(),
            ]);

            foreach ($validatedLines as $line) {
                $journalEntry->lines()->create($line);
            }

            // تحديث عمود current_balance للبنوك المتأثرة
            $affectedAccountIds = collect($validatedLines)->pluck('account_id')->unique();
            $affectedBanks = \App\Models\Bank::whereIn('account_id', $affectedAccountIds)->get();
            foreach ($affectedBanks as $bank) {
                $bank->updateQuietly(['current_balance' => $bank->balanceAsOf()]);
            }

            return $journalEntry;
        });
    }

    /**
     * مدخل عام موحد لإنشاء كافة أنواع القيود المنظمة (الإقفال، الافتتاح، التسويات) لضمان الفحص المحاسبي التام (T-44)
     */
    public function postEntry(
        string $date,
        string $description,
        array $lines,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?string $referenceNumber = null,
        ?int $createdBy = null
    ): JournalEntry {
        return $this->createJournalEntry(
            date: $date,
            description: $description,
            lines: $lines,
            referenceType: $referenceType,
            referenceId: $referenceId,
            createdBy: $createdBy,
            referenceNumber: $referenceNumber
        );
    }

    /**
     * إنشاء قيد عكسي رسمي لتصحيح أو إلغاء قيد يومية عامة مع القفل التشاؤمي وتحديث الحالات (T-39, T-42, T-43)
     *
     * @param  JournalEntry|int  $entry  القيد المراد عكسه أو معرفه
     * @param  string  $reason  سبب القيد العكسي
     * @param  string|null  $reversalDate  تاريخ القيد العكسي
     * @param  int|null  $userId  معرف المستخدم المنفذ للعكس
     *
     * @throws Exception
     */
    public function reverseJournalEntry(
        JournalEntry|int $entry,
        string $reason,
        ?string $reversalDate = null,
        ?int $userId = null
    ): JournalEntry {
        $entryId = $entry instanceof JournalEntry ? $entry->id : $entry;

        return DB::transaction(function () use ($entryId, $reason, $reversalDate, $userId) {
            // 1. القفل التشاؤمي لمنع العكس المزدوج المتزامن (T-42)
            $lockedEntry = JournalEntry::where('id', $entryId)->lockForUpdate()->first();

            if (! $lockedEntry) {
                throw new Exception("القيد المحاسبي رقم #{$entryId} غير موجود.");
            }

            // 2. التحقق من أن القيد لم يتم عكسه مسبقاً (T-39, T-42)
            if ($lockedEntry->status === 'reversed' || $lockedEntry->reversed_by_id !== null) {
                throw new Exception("القيد رقم #{$lockedEntry->id} تم عكسه وإلغاؤه مسبقاً ولا يجوز تكرار القيد العكسي.");
            }

            $alreadyReferenced = JournalEntry::where('reference_type', JournalEntry::class)
                ->where('reference_id', $lockedEntry->id)
                ->exists();
            if ($alreadyReferenced) {
                throw new Exception("القيد رقم #{$lockedEntry->id} تم عكسه مسبقاً عبر حركة مرجعية ولا يجوز تكرار العكس.");
            }

            // 3. التحقق من أن القيد نفسه ليس قيداً عكسياً
            if ($lockedEntry->reversal_of_id !== null || $lockedEntry->reference_type === JournalEntry::class) {
                throw new Exception("لا يجوز عكس قيد عكسي رقم #{$lockedEntry->id}.");
            }

            $lockedEntry->loadMissing('lines');
            if ($lockedEntry->lines->isEmpty()) {
                throw new Exception("القيد رقم #{$lockedEntry->id} لا يحتوي على أي بنود محاسبية لعكسها.");
            }

            $date = $reversalDate ?: now()->format('Y-m-d');
            app(FinancialPeriodService::class)->assertOpen($date);

            // 4. بناء خطوط القيد العكسي بقلب المدين والدائن مع الحفاظ على الدقة العالية
            $reverseLines = [];
            foreach ($lockedEntry->lines as $line) {
                $reverseLines[] = [
                    'account_id' => $line->account_id,
                    'debit' => $line->credit,
                    'credit' => $line->debit,
                    'memo' => "عكس بند القيد #{$lockedEntry->id}".($line->memo ? " ({$line->memo})" : ''),
                ];
            }

            $reversalDescription = "قيد عكسي رسمي لتسوية/إلغاء القيد رقم #{$lockedEntry->id}: {$reason}";

            // 5. إنشاء القيد العكسي
            $reversalEntry = JournalEntry::create([
                'date' => $date,
                'description' => $reversalDescription,
                'status' => 'posted',
                'reference_type' => JournalEntry::class,
                'reference_id' => $lockedEntry->id,
                'reversal_of_id' => $lockedEntry->id,
                'reversal_reason' => $reason,
                'created_by' => $userId ?? auth()->id(),
            ]);

            foreach ($reverseLines as $line) {
                $reversalEntry->lines()->create($line);
            }

            // 6. تحديث حالة القيد الأصلي ليصبح reversed مع توثيق القيد العكسي وسببه (T-39)
            $lockedEntry->update([
                'status' => 'reversed',
                'reversed_by_id' => $reversalEntry->id,
                'reversal_reason' => $reason,
            ]);

            // تحديث عمود current_balance للبنوك المتأثرة بعد العكس
            $affectedAccountIds = collect($reverseLines)->pluck('account_id')->unique();
            $affectedBanks = \App\Models\Bank::whereIn('account_id', $affectedAccountIds)->get();
            foreach ($affectedBanks as $bank) {
                $bank->updateQuietly(['current_balance' => $bank->balanceAsOf()]);
            }

            return $reversalEntry;
        });
    }
}
