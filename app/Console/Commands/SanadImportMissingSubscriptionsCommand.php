<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\Member;
use App\Models\MonthlySubscription;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;

class SanadImportMissingSubscriptionsCommand extends Command
{
    protected $signature = 'sanad:import-missing-subscriptions
                            {--source=1994-2009 : Source workbook to process: 1994-2009, 2010-2025, or all}
                            {--from-year= : Start year}
                            {--to-year= : End year}
                            {--dry-run : Simulate and report without modifying the database}
                            {--chunk=500 : Batch size for database inserts}
                            {--post-ledger : Automatically post balanced ledger vouchers for new entries}';

    protected $description = 'Import unregistered historical monthly subscriptions strictly for existing members without overwriting existing records';

    public function handle(): int
    {
        $this->info('====================================================================');
        $this->info('  تحديث واستيراد الاشتراكات الشهرية الناقصة (1994 - 2025)  ');
        $this->info('  صندوق التأمين الخاص للعاملين بالهيئة العامة للطرق والكباري (قرار 548) ');
        $this->info('====================================================================');
        $this->newLine();

        $dryRun = (bool) $this->option('dry-run');
        if ($dryRun) {
            $this->warn('⚠️ وضع المحاكاة (Dry Run): لن يتم إجراء أي تعديل فعلي على قاعدة البيانات.');
        }

        $source = $this->option('source');
        $baseDir = 'D:\\laragon\\www\\Sanad5_Clean\\HMH_backup\\تعديلات\\تحديث الاشتراكات الشهري';

        // تحميل خريطة الأعضاء المسجلين حصراً في قاعدة البيانات
        $this->line('⏳ تحميل خريطة الأعضاء المعتمدين في النظام...');
        $dbMembers = Member::pluck('id', 'national_id')->toArray();
        $this->info("✅ تم تحميل " . number_format(count($dbMembers)) . " عضواً معتمداً بقاعدة البيانات.");
        $this->newLine();

        $totalInserted = 0;
        $totalSkippedExisting = 0;
        $totalSkippedUnregistered = 0;

        if ($source === '1994-2009' || $source === 'all') {
            $file1 = $baseDir . DIRECTORY_SEPARATOR . 'اشتراكات طاحون' . DIRECTORY_SEPARATOR . 'تكافل 1994-2009 ادارة و مناطق.xlsx';
            if (!file_exists($file1)) {
                $this->error("❌ الملف غير موجود: $file1");
                return self::FAILURE;
            }
            $fromYear = $this->option('from-year') ? (int) $this->option('from-year') : 1994;
            $toYear = $this->option('to-year') ? (int) $this->option('to-year') : 2009;

            $this->processWorkbook1994_2009($file1, $dbMembers, $fromYear, $toYear, $dryRun, $totalInserted, $totalSkippedExisting, $totalSkippedUnregistered);
        }

        if ($source === '2010-2025' || $source === 'all') {
            $file2 = $baseDir . DIRECTORY_SEPARATOR . 'Nora' . DIRECTORY_SEPARATOR . 'دفاتر المناطق 2010-2025.xlsx';
            if (!file_exists($file2)) {
                $this->error("❌ الملف غير موجود: $file2");
                return self::FAILURE;
            }
            $fromYear = $this->option('from-year') ? (int) $this->option('from-year') : 2010;
            $toYear = $this->option('to-year') ? (int) $this->option('to-year') : 2025;

            $this->processWorkbook2010_2025($file2, $dbMembers, $fromYear, $toYear, $dryRun, $totalInserted, $totalSkippedExisting, $totalSkippedUnregistered);
        }

        $this->newLine();
        $this->info('====================================================================');
        $this->info('  ملخص عملية التحديث والاستيراد:');
        $this->info('  - إجمالي الاشتراكات الجديدة الناقصة التي تم إدراجها: ' . number_format($totalInserted));
        $this->info('  - إجمالي الاشتراكات المسجلة مسبقاً (تم حمايتها وتخطيها): ' . number_format($totalSkippedExisting));
        $this->info('  - إجمالي الأسطر لأشخاص غير مسجلين (تم استبعادهم): ' . number_format($totalSkippedUnregistered));
        $this->info('====================================================================');

        if (!$dryRun && $totalInserted > 0 && $this->option('post-ledger')) {
            $this->newLine();
            $this->info('⏳ جاري ترحيل القيود اليومية وسندات القبض للاشتراكات الجديدة إلى الدفتر العام...');
            $this->call('sanad:post-historical-ledger', ['--force' => true]);
        }

        return self::SUCCESS;
    }

    protected function processWorkbook1994_2009(string $filePath, array $dbMembers, int $fromYear, int $toYear, bool $dryRun, int &$totalInserted, int &$totalSkippedExisting, int &$totalSkippedUnregistered): void
    {
        $this->info("📂 معالجة دفتر التكافل (1994 - 2009)...");
        $reader = IOFactory::createReaderForFile($filePath);
        $reader->setReadDataOnly(true);

        $monthCols = [
            1 => ['fixed' => 'E', 'var' => 'F'],
            2 => ['fixed' => 'G', 'var' => 'H'],
            3 => ['fixed' => 'I', 'var' => 'J'],
            4 => ['fixed' => 'K', 'var' => 'L'],
            5 => ['fixed' => 'M', 'var' => 'N'],
            6 => ['fixed' => 'O', 'var' => 'P'],
            7 => ['fixed' => 'Q', 'var' => 'R'],
            8 => ['fixed' => 'S', 'var' => 'T'],
            9 => ['fixed' => 'U', 'var' => 'V'],
            10 => ['fixed' => 'W', 'var' => 'X'],
            11 => ['fixed' => 'Y', 'var' => 'Z'],
            12 => ['fixed' => 'AA', 'var' => 'AB'],
        ];

        $chunkSize = (int) $this->option('chunk');

        for ($year = $fromYear; $year <= $toYear; $year++) {
            $sheetName = (string) $year;
            $this->line("⏳ فحص واستيراد سنة: {$year}...");

            // خريطة الاشتراكات القائمة بالفعل في قاعدة البيانات لمنع أي تكرار
            $existing = DB::table('monthly_subscriptions')
                ->where('year', $year)
                ->select('member_id', 'month', 'subscription_detail_id')
                ->get();

            $existingMap = [];
            foreach ($existing as $ex) {
                $existingMap[$ex->member_id . '_' . $ex->month . '_' . $ex->subscription_detail_id] = true;
            }

            try {
                $reader->setLoadSheetsOnly([$sheetName]);
                $spreadsheet = $reader->load($filePath);
                $sheet = $spreadsheet->getActiveSheet();
                $highestRow = $sheet->getHighestRow();
            } catch (\Throwable $e) {
                $this->warn("⚠️ تعذر تحميل شيت {$sheetName}: " . $e->getMessage());
                continue;
            }

            $rowsToInsert = [];
            $yearInserted = 0;
            $yearSkippedExisting = 0;
            $yearSkippedUnregistered = 0;

            for ($r = 3; $r <= $highestRow; $r++) {
                $nid = trim((string) $sheet->getCell('C' . $r)->getValue());
                if (is_numeric($nid) && strpos($nid, '.') !== false) {
                    $nid = sprintf('%.0f', (float) $nid);
                }

                if (empty($nid) || !isset($dbMembers[$nid])) {
                    $yearSkippedUnregistered++;
                    continue;
                }

                $memberId = $dbMembers[$nid];

                foreach ($monthCols as $m => $cols) {
                    $fVal = (float) $sheet->getCell($cols['fixed'] . $r)->getValue();
                    if ($fVal > 0) {
                        $key = $memberId . '_' . $m . '_1';
                        if (isset($existingMap[$key])) {
                            $yearSkippedExisting++;
                        } else {
                            $existingMap[$key] = true; // علامة لمنع التكرار داخل نفس الدفعة
                            $rowsToInsert[] = $this->buildSubscriptionRow($memberId, $year, $m, 2, 1, $fVal, 'تحديث اشتراكات ناقصة - تكافل 1994-2009');
                            $yearInserted++;
                        }
                    }

                    $vVal = (float) $sheet->getCell($cols['var'] . $r)->getValue();
                    if ($vVal > 0) {
                        $key = $memberId . '_' . $m . '_12';
                        if (isset($existingMap[$key])) {
                            $yearSkippedExisting++;
                        } else {
                            $existingMap[$key] = true;
                            $rowsToInsert[] = $this->buildSubscriptionRow($memberId, $year, $m, 1, 12, $vVal, 'تحديث اشتراكات ناقصة - تكافل 1994-2009');
                            $yearInserted++;
                        }
                    }

                    if (count($rowsToInsert) >= $chunkSize) {
                        if (!$dryRun) {
                            $this->insertBatch($rowsToInsert);
                        }
                        $rowsToInsert = [];
                    }
                }
            }

            if (!empty($rowsToInsert) && !$dryRun) {
                $this->insertBatch($rowsToInsert);
                $rowsToInsert = [];
            }

            $spreadsheet->disconnectWorksheets();
            unset($spreadsheet);

            $totalInserted += $yearInserted;
            $totalSkippedExisting += $yearSkippedExisting;
            $totalSkippedUnregistered += $yearSkippedUnregistered;

            $this->info("   ✅ سنة {$year}: أُدرج {$yearInserted} اشتراك جديد | تُخطي {$yearSkippedExisting} مسجل مسبقاً | استُبعد {$yearSkippedUnregistered} سطر غير معتمد.");

            if (!$dryRun && $yearInserted > 0) {
                AuditLog::create([
                    'user_id' => 1,
                    'action' => 'batch_import_missing_subscriptions',
                    'model_type' => MonthlySubscription::class,
                    'model_id' => null,
                    'old_values' => ['year' => $year],
                    'new_values' => ['inserted_count' => $yearInserted, 'source' => 'تكافل 1994-2009'],
                    'ip_address' => '127.0.0.1',
                    'user_agent' => 'Sanad-CLI-Importer',
                ]);
            }
        }
    }

    protected function processWorkbook2010_2025(string $filePath, array $dbMembers, int $fromYear, int $toYear, bool $dryRun, int &$totalInserted, int &$totalSkippedExisting, int &$totalSkippedUnregistered): void
    {
        $this->info("📂 معالجة دفتر دفاتر المناطق (2010 - 2025)...");
        $reader = IOFactory::createReaderForFile($filePath);
        $reader->setReadDataOnly(true);

        $monthCols = [
            1 => ['fixed' => 'F', 'var' => 'G'],
            2 => ['fixed' => 'H', 'var' => 'I'],
            3 => ['fixed' => 'J', 'var' => 'K'],
            4 => ['fixed' => 'L', 'var' => 'M'],
            5 => ['fixed' => 'N', 'var' => 'O'],
            6 => ['fixed' => 'P', 'var' => 'Q'],
            7 => ['fixed' => 'R', 'var' => 'S'],
            8 => ['fixed' => 'T', 'var' => 'U'],
            9 => ['fixed' => 'V', 'var' => 'W'],
            10 => ['fixed' => 'X', 'var' => 'Y'],
            11 => ['fixed' => 'Z', 'var' => 'AA'],
            12 => ['fixed' => 'AB', 'var' => 'AC'],
        ];

        $chunkSize = (int) $this->option('chunk');

        for ($year = $fromYear; $year <= $toYear; $year++) {
            $sheetName = (string) $year;
            $this->line("⏳ فحص واستيراد سنة: {$year}...");

            $existing = DB::table('monthly_subscriptions')
                ->where('year', $year)
                ->select('member_id', 'month', 'subscription_detail_id')
                ->get();

            $existingMap = [];
            foreach ($existing as $ex) {
                $existingMap[$ex->member_id . '_' . $ex->month . '_' . $ex->subscription_detail_id] = true;
            }

            try {
                $reader->setLoadSheetsOnly([$sheetName]);
                $spreadsheet = $reader->load($filePath);
                $sheet = $spreadsheet->getActiveSheet();
                $highestRow = $sheet->getHighestRow();
            } catch (\Throwable $e) {
                $this->warn("⚠️ تعذر تحميل شيت {$sheetName}: " . $e->getMessage());
                continue;
            }

            $rowsToInsert = [];
            $yearInserted = 0;
            $yearSkippedExisting = 0;
            $yearSkippedUnregistered = 0;

            for ($r = 3; $r <= $highestRow; $r++) {
                $nid = trim((string) $sheet->getCell('C' . $r)->getValue());
                if (is_numeric($nid) && strpos($nid, '.') !== false) {
                    $nid = sprintf('%.0f', (float) $nid);
                }

                if (empty($nid) || !isset($dbMembers[$nid])) {
                    $yearSkippedUnregistered++;
                    continue;
                }

                $memberId = $dbMembers[$nid];

                foreach ($monthCols as $m => $cols) {
                    $fVal = (float) $sheet->getCell($cols['fixed'] . $r)->getValue();
                    if ($fVal > 0) {
                        $key = $memberId . '_' . $m . '_1';
                        if (isset($existingMap[$key])) {
                            $yearSkippedExisting++;
                        } else {
                            $existingMap[$key] = true;
                            $rowsToInsert[] = $this->buildSubscriptionRow($memberId, $year, $m, 2, 1, $fVal, 'تحديث اشتراكات ناقصة - دفاتر المناطق 2010-2025');
                            $yearInserted++;
                        }
                    }

                    $vVal = (float) $sheet->getCell($cols['var'] . $r)->getValue();
                    if ($vVal > 0) {
                        $key = $memberId . '_' . $m . '_12';
                        if (isset($existingMap[$key])) {
                            $yearSkippedExisting++;
                        } else {
                            $existingMap[$key] = true;
                            $rowsToInsert[] = $this->buildSubscriptionRow($memberId, $year, $m, 1, 12, $vVal, 'تحديث اشتراكات ناقصة - دفاتر المناطق 2010-2025');
                            $yearInserted++;
                        }
                    }

                    if (count($rowsToInsert) >= $chunkSize) {
                        if (!$dryRun) {
                            $this->insertBatch($rowsToInsert);
                        }
                        $rowsToInsert = [];
                    }
                }
            }

            if (!empty($rowsToInsert) && !$dryRun) {
                $this->insertBatch($rowsToInsert);
                $rowsToInsert = [];
            }

            $spreadsheet->disconnectWorksheets();
            unset($spreadsheet);

            $totalInserted += $yearInserted;
            $totalSkippedExisting += $yearSkippedExisting;
            $totalSkippedUnregistered += $yearSkippedUnregistered;

            $this->info("   ✅ سنة {$year}: أُدرج {$yearInserted} اشتراك جديد | تُخطي {$yearSkippedExisting} مسجل مسبقاً | استُبعد {$yearSkippedUnregistered} سطر غير معتمد.");

            if (!$dryRun && $yearInserted > 0) {
                AuditLog::create([
                    'user_id' => 1,
                    'action' => 'batch_import_missing_subscriptions',
                    'model_type' => MonthlySubscription::class,
                    'model_id' => null,
                    'old_values' => ['year' => $year],
                    'new_values' => ['inserted_count' => $yearInserted, 'source' => 'دفاتر المناطق 2010-2025'],
                    'ip_address' => '127.0.0.1',
                    'user_agent' => 'Sanad-CLI-Importer',
                ]);
            }
        }
    }

    protected function buildSubscriptionRow(int $memberId, int $year, int $month, int $typeId, int $detailId, float $amount, string $notes): array
    {
        $deductionDate = Carbon::create($year, $month, 1)->toDateString();
        $now = now()->toDateTimeString();

        return [
            'member_id' => $memberId,
            'month' => $month,
            'year' => $year,
            'deduction_date' => $deductionDate,
            'basic_salary' => 0.00,
            'deduction_percentage' => 0.00,
            'subscription_amount' => round($amount, 2),
            'is_paid' => 1,
            'notes' => $notes,
            'voucher_id' => null,
            'journal_entry_id' => null,
            'paid_at' => $deductionDate,
            'subscription_type_id' => $typeId,
            'subscription_detail_id' => $detailId,
            'created_by' => 1,
            'approved_by' => 1,
            'approved_at' => $deductionDate,
            'created_at' => $now,
            'updated_at' => $now,
        ];
    }

    protected function insertBatch(array $rows): void
    {
        DB::transaction(function () use ($rows) {
            DB::table('monthly_subscriptions')->insert($rows);
        });
    }
}
