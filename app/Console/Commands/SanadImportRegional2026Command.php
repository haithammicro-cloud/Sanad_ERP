<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\Member;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;

class SanadImportRegional2026Command extends Command
{
    protected $signature = 'sanad:import-regional-2026
                            {--region=all : Specific region or all}
                            {--dry-run : Simulate and report without modifying the database}
                            {--chunk=500 : Batch size for database inserts}
                            {--post-ledger : Automatically post balanced ledger vouchers for new entries}';

    protected $description = 'Import unregistered 2026 regional monthly subscriptions strictly for existing members without overwriting existing records';

    protected array $arabicMonthMap = [
        'يناير' => 1,
        'فبراير' => 2,
        'مارس' => 3,
        'ابريل' => 4,
        'إبريل' => 4,
        'مايو' => 5,
        'يونيو' => 6,
        'يونية' => 6,
        'يوليو' => 7,
        'اغسطس' => 8,
        'أغسطس' => 8,
        'سبتمبر' => 9,
        'اكتوبر' => 10,
        'أكتوبر' => 10,
        'نوفمبر' => 11,
        'ديسمبر' => 12,
    ];

    public function handle(): int
    {
        ini_set('memory_limit', '2048M');

        $this->info('====================================================================');
        $this->info('  تحديث واستيراد اشتراكات المناطق لعام 2026 (دفاتر طاحون)  ');
        $this->info('  صندوق التأمين الخاص للعاملين بالهيئة العامة للطرق والكباري (قرار 548) ');
        $this->info('====================================================================');
        $this->newLine();

        $dryRun = (bool) $this->option('dry-run');
        if ($dryRun) {
            $this->warn('⚠️ وضع المحاكاة (Dry Run): لن يتم إجراء أي تعديل فعلي على قاعدة البيانات.');
        }

        $baseDir = 'D:\\laragon\\www\\Sanad5_Clean\\HMH_backup\\تعديلات\\تحديث الاشتراكات الشهري\\اشتراكات طاحون\\اشتركات المناطق 2026';
        if (!is_dir($baseDir)) {
            $this->error("❌ المجلد غير موجود: $baseDir");
            return self::FAILURE;
        }

        // 1. تحميل خريطة الأعضاء المسجلين حصراً في قاعدة البيانات
        $this->line('⏳ تحميل خريطة الأعضاء المعتمدين في النظام...');
        $members = Member::select('id', 'national_id', 'name', 'basic_salary')->get();
        $dbByNatId = [];
        $dbByName = [];
        $dbMemberSalary = [];

        foreach ($members as $m) {
            $dbMemberSalary[$m->id] = (float) ($m->basic_salary ?: 0.0);
            if ($m->national_id) {
                $cleanNat = trim((string) $m->national_id);
                if (strlen($cleanNat) >= 14) {
                    $dbByNatId[$cleanNat] = $m->id;
                }
            }
            $norm = $this->normalizeName($m->name);
            if (!empty($norm)) {
                $dbByName[$norm] = $m->id;
            }
        }
        $this->info("✅ تم تحميل " . number_format($members->count()) . " عضواً معتمداً بقاعدة البيانات.");

        // 2. تحميل الاشتراكات القائمة لعام 2026 لمنع أي تكرار أو تعديل
        $this->line('⏳ فحص الاشتراكات القائمة لعام 2026 لمنع التكرار وحماية السجلات...');
        $existingSubscriptions = [];
        $existingRecords = DB::table('monthly_subscriptions')
            ->where('year', 2026)
            ->select('member_id', 'month', 'subscription_detail_id')
            ->get();

        foreach ($existingRecords as $rec) {
            $existingSubscriptions["{$rec->member_id}_{$rec->month}_{$rec->subscription_detail_id}"] = true;
        }
        $this->info("✅ تم تحميل " . number_format(count($existingSubscriptions)) . " اشتراكاً مسجلاً مسبقاً لعام 2026 (محمية 100%).");
        $this->newLine();

        // 3. خريطة دفاتر المناطق المعتمدة لعام 2026
        $regionalWorkbooks = [
            'اسوان' => 'اسوان\\1غسطس.xlsx',
            'اسيوط' => 'اسيوط\\استقطاعات التكافل سبتمبر اسيوط2026.xlsx',
            'الاولى المركزية' => 'الاولى المركزية\\الاولى اكتوبر.xlsx',
            'البحر الاحمر' => 'البحر الاحمر\\البحر الاحمر يناير.xlsx',
            'الطور' => 'الطور\\تكافل 9.xlsx',
            'القنال وسيناء' => 'القنال وسيناء\\استقطاعات القنال التكافل مناطق 2026 - Copy - Copy.xlsx',
            'الوادى الجديد' => 'الوادى الجديد\\االوادى الجديد اكتوبر مناطق 2026.xlsx',
            'شرق الدلتا' => 'شرق الدلتا\\استقطاعات ا8-9.xlsx',
            'غرب الدلتا والبحيرة' => 'غرب الدلتا والبحيرة\\استقطاعات التكافل مناطق -2026 غرب الدلتا + دمنهور يونيه 2026.xlsx',
            'قنا' => 'قنا\\تكافل 2026.xlsx',
            'وسط الدلتا' => 'وسط الدلتا\\سبتمبر وسط الدلتا 2026-7.xlsx',
        ];

        $targetRegion = $this->option('region');
        if ($targetRegion !== 'all' && isset($regionalWorkbooks[$targetRegion])) {
            $regionalWorkbooks = [$targetRegion => $regionalWorkbooks[$targetRegion]];
        }

        $totalInserted = 0;
        $totalSkippedExisting = 0;
        $totalSkippedUnregistered = 0;
        $totalEmptyRows = 0;
        $now = now()->toDateTimeString();
        $adminUserId = DB::table('users')->where('email', 'admin@sanad.com')->value('id') ?: 1;

        foreach ($regionalWorkbooks as $regionName => $relFile) {
            $fullFilePath = $baseDir . DIRECTORY_SEPARATOR . $relFile;
            if (!file_exists($fullFilePath)) {
                $this->warn("⚠️ ملف المنطقة غير موجود: {$relFile} (تم تخطيها)");
                continue;
            }

            $this->info("📂 معالجة دفتر منطقة: [{$regionName}]..");
            $spreadsheet = null;

            try {
                $reader = IOFactory::createReaderForFile($fullFilePath);
                $reader->setReadDataOnly(true);
                $spreadsheet = $reader->load($fullFilePath);

                $regionInserted = 0;
                $regionSkippedExisting = 0;
                $regionSkippedUnregistered = 0;

                foreach ($spreadsheet->getSheetNames() as $sheetName) {
                    $monthNum = $this->parseMonthFromSheetName($sheetName);
                    if ($monthNum === null) {
                        continue; // تخطي أوراق الإجماليات أو الأوراق الإضافية
                    }

                    $sheet = $spreadsheet->getSheetByName($sheetName);
                    $highestRow = $sheet->getHighestRow();
                    $highestCol = $sheet->getHighestColumn();

                    $maxColIndex = Coordinate::columnIndexFromString($highestCol);
                    $colList = [];
                    for ($i = 1; $i <= min($maxColIndex, 30); $i++) {
                        $colList[] = Coordinate::stringFromColumnIndex($i);
                    }

                    // 1. الكشف الديناميكي الذكي للترويسة في أول 5 أسطر
                    $headerRow = null;
                    $nameCol = null;
                    $natCol = null;
                    $fixedCol = null;
                    $varCols = [];

                    for ($r = 1; $r <= 5; $r++) {
                        $colsInRow = [];
                        foreach ($colList as $col) {
                            $val = trim((string) $sheet->getCell("$col$r")->getValue());
                            if (!empty($val)) {
                                $colsInRow[$col] = $this->cleanHeader($val);
                            }
                        }

                        foreach ($colsInRow as $col => $cVal) {
                            if (str_contains($cVal, 'اجمالي') || str_contains($cVal, 'مجموع')) {
                                continue; // استبعاد أعمدة الإجماليات منعاً للتكرار
                            }
                            if (str_contains($cVal, 'اسم') && !str_contains($cVal, 'منطقه') && !str_contains($cVal, 'جهه')) {
                                $nameCol = $col;
                            }
                            if (str_contains($cVal, 'قومي')) {
                                $natCol = $col;
                            }
                            if (!$fixedCol && (str_contains($cVal, 'ثابت') || str_contains($cVal, 'اساسي'))) {
                                $fixedCol = $col;
                            }
                            if (str_contains($cVal, 'متغير') || str_contains($cVal, 'حافز') || str_contains($cVal, 'تميز') || str_contains($cVal, 'فرق') || str_contains($cVal, 'بدل')) {
                                $varCols[] = $col;
                            }
                        }

                        if ($nameCol || $natCol) {
                            $headerRow = $r;
                            break;
                        }
                    }

                    if (!$headerRow) {
                        $headerRow = 1;
                        $natCol = 'C';
                        $nameCol = 'D';
                        $fixedCol = 'F';
                        $varCols = ['G', 'H', 'I', 'J', 'K', 'L', 'M'];
                    }

                    $batchRows = [];

                    for ($r = $headerRow + 1; $r <= $highestRow; $r++) {
                        $nat = $natCol ? trim((string) $sheet->getCell("$natCol$r")->getValue()) : '';
                        $name = $nameCol ? trim((string) $sheet->getCell("$nameCol$r")->getValue()) : '';

                        // فحص ذكي: إذا لم يكن الرقم القومي مكتملاً في العمود المحدد، نبحث في الأعمدة B..E
                        if (strlen($nat) < 14) {
                            foreach (['B', 'C', 'D', 'E'] as $tryCol) {
                                $tryVal = trim((string) $sheet->getCell("$tryCol$r")->getValue());
                                if (preg_match('/^[23]\d{13}$/', $tryVal)) {
                                    $nat = $tryVal;
                                    break;
                                }
                            }
                        }

                        if (empty($name) && empty($nat)) {
                            $totalEmptyRows++;
                            continue;
                        }
                        if (str_contains($name, 'SUBTOTAL') || str_contains($name, 'الاجمال') || str_contains($name, 'الإجمال')) {
                            continue;
                        }

                        // استخراج المبالغ المستقطعة
                        $fixedAmount = $fixedCol ? (float) $sheet->getCell("$fixedCol$r")->getValue() : 0.0;
                        $varAmount = 0.0;
                        foreach ($varCols as $vCol) {
                            $vVal = (float) $sheet->getCell("$vCol$r")->getValue();
                            if ($vVal > 0) {
                                $varAmount += $vVal;
                            }
                        }

                        if ($fixedAmount <= 0 && $varAmount <= 0) {
                            $totalEmptyRows++;
                            continue; // سطر فارغ أو قالب بدون استقطاعات
                        }

                        // مطابقة العضو المعتمد بالرقم القومي ثم بالاسم
                        $memberId = null;
                        if (!empty($nat) && strlen($nat) >= 14 && isset($dbByNatId[$nat])) {
                            $memberId = $dbByNatId[$nat];
                        } elseif (!empty($name)) {
                            $normName = $this->normalizeName($name);
                            if (isset($dbByName[$normName])) {
                                $memberId = $dbByName[$normName];
                            }
                        }

                        if (!$memberId) {
                            $regionSkippedUnregistered++;
                            continue;
                        }

                        $deductionDate = Carbon::create(2026, $monthNum, 1)->endOfMonth()->toDateString();
                        $memberSalary = $dbMemberSalary[$memberId] ?? 0.00;

                        // 1. استقطاع المرتب الثابت (detail_id = 1, type_id = 2)
                        if ($fixedAmount > 0) {
                            $key = "{$memberId}_{$monthNum}_1";
                            if (isset($existingSubscriptions[$key])) {
                                $regionSkippedExisting++;
                            } else {
                                $batchRows[] = [
                                    'member_id' => $memberId,
                                    'subscription_detail_id' => 1,
                                    'subscription_type_id' => 2,
                                    'year' => 2026,
                                    'month' => $monthNum,
                                    'deduction_date' => $deductionDate,
                                    'basic_salary' => $memberSalary,
                                    'deduction_percentage' => 0.00,
                                    'subscription_amount' => round($fixedAmount, 2),
                                    'is_paid' => true,
                                    'paid_at' => $deductionDate,
                                    'notes' => "استقطاع اشتراك 2026 (دفتر منطقة {$regionName})",
                                    'created_at' => $now,
                                    'updated_at' => $now,
                                ];
                                $existingSubscriptions[$key] = true;
                                $regionInserted++;
                            }
                        }

                        // 2. استقطاع المرتب المتغير (detail_id = 12, type_id = 1)
                        if ($varAmount > 0) {
                            $key = "{$memberId}_{$monthNum}_12";
                            if (isset($existingSubscriptions[$key])) {
                                $regionSkippedExisting++;
                            } else {
                                $batchRows[] = [
                                    'member_id' => $memberId,
                                    'subscription_detail_id' => 12,
                                    'subscription_type_id' => 1,
                                    'year' => 2026,
                                    'month' => $monthNum,
                                    'deduction_date' => $deductionDate,
                                    'basic_salary' => $memberSalary,
                                    'deduction_percentage' => 0.00,
                                    'subscription_amount' => round($varAmount, 2),
                                    'is_paid' => true,
                                    'paid_at' => $deductionDate,
                                    'notes' => "استقطاع متغير 2026 (دفتر منطقة {$regionName})",
                                    'created_at' => $now,
                                    'updated_at' => $now,
                                ];
                                $existingSubscriptions[$key] = true;
                                $regionInserted++;
                            }
                        }

                        // حفظ الدفعات بقاعدة البيانات
                        if (!$dryRun && count($batchRows) >= 500) {
                            DB::table('monthly_subscriptions')->insert($batchRows);
                            $batchRows = [];
                        }
                    }

                    if (!$dryRun && !empty($batchRows)) {
                        DB::table('monthly_subscriptions')->insert($batchRows);
                        $batchRows = [];
                    }
                }

                $this->line(" ✅ منطقة [{$regionName}]: أُدرج " . number_format($regionInserted) . " اشتراك جديد | تُخطي " . number_format($regionSkippedExisting) . " مسجل مسبقاً | استُبعد " . number_format($regionSkippedUnregistered) . " سطر غير معتمد.");
                $totalInserted += $regionInserted;
                $totalSkippedExisting += $regionSkippedExisting;
                $totalSkippedUnregistered += $regionSkippedUnregistered;
            } catch (\Throwable $e) {
                $this->error("❌ خطأ أثناء معالجة منطقة {$regionName}: " . $e->getMessage());
            } finally {
                if ($spreadsheet) {
                    $spreadsheet->disconnectWorksheets();
                    unset($spreadsheet);
                }
                gc_collect_cycles();
            }
        }

        $this->newLine();
        $this->info('====================================================================');
        $this->info('  ملخص عملية تحديث واكتمال اشتراكات مناطق 2026:');
        $this->info('  - إجمالي الاشتراكات الإقليمية الجديدة المدرجة: ' . number_format($totalInserted));
        $this->info('  - إجمالي الاشتراكات المسجلة مسبقاً (تم حمايتها وتخطيها): ' . number_format($totalSkippedExisting));
        $this->info('  - إجمالي الأسطر لأشخاص غير مسجلين (تم استبعادهم): ' . number_format($totalSkippedUnregistered));
        $this->info('====================================================================');

        if (!$dryRun && $totalInserted > 0) {
            AuditLog::create([
                'user_id' => $adminUserId,
                'action' => 'import.regional_subscriptions_2026',
                'description' => "استيراد وتحديث اشتراكات مناطق 2026 بإجمالي {$totalInserted} اشتراك جديد مع حماية السجلات القائمة",
                'ip_address' => '127.0.0.1',
                'old_values' => null,
                'new_values' => ['inserted_count' => $totalInserted],
            ]);

            if ($this->option('post-ledger')) {
                $this->newLine();
                $this->info('⏳ جاري ترحيل القيود وسندات القبض للاشتراكات الجديدة إلى الدفتر العام...');
                $this->call('sanad:post-historical-ledger', ['--force' => true]);
            }
        }

        return self::SUCCESS;
    }

    protected function cleanHeader(string $val): string
    {
        $val = preg_replace('/[\x{0640}\s]+/u', '', $val);
        $val = str_replace(['أ', 'إ', 'آ'], 'ا', $val);
        $val = str_replace('ة', 'ه', $val);
        $val = str_replace('ى', 'ي', $val);
        return $val;
    }

    protected function parseMonthFromSheetName(string $name): ?int
    {
        $name = trim($name);
        foreach ($this->arabicMonthMap as $arMonth => $num) {
            if (str_contains($name, $arMonth)) {
                return $num;
            }
        }
        return null;
    }

    protected function normalizeName(string $name): string
    {
        $name = trim($name);
        $name = preg_replace('/^(السيد|المهندس|المحاسب|الاستاذ|أستاذة|دكتور|دكتورة)\s*[\/\\-]?\s*/u', '', $name);
        $name = preg_replace('/[\x{0640}]+/u', '', $name);
        $name = str_replace(['أ', 'إ', 'آ'], 'ا', $name);
        $name = str_replace('ة', 'ه', $name);
        $name = str_replace('ى', 'ي', $name);
        $name = preg_replace('/عبد\s+/u', 'عبد', $name);
        $name = preg_replace('/ابو\s+/u', 'ابو', $name);
        $name = preg_replace('/\s+/', ' ', $name);
        return trim($name);
    }
}
