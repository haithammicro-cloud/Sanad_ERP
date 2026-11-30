<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\Member;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class SanadImportRegionalArchiveCommand extends Command
{
    protected $signature = 'sanad:import-regional-archive
                            {--path=D:\\laragon\\www\\Sanad5_Clean\\HMH_backup\\تعديلات\\استيرلد الاشتراكات الشهرية\\مجمع اشتركات المناطق : Root folder containing regional Excel files}
                            {--dry-run : Simulate scanning and matching without modifying database or Excel files}
                            {--enrich-excel : Write 14-digit National IDs into Excel files for matched registered members}
                            {--post-ledger : Run sanad:post-historical-ledger --force after importing}
                            {--region= : Process only one top-level region folder (optional)}';

    protected $description = 'Enrich regional Excel archives with 14-digit National IDs for registered members only and import missing monthly subscriptions by exact type, detail, year, and month.';

    private string $baseRoot = 'D:\\laragon\\www\\Sanad5_Clean\\HMH_backup\\تعديلات\\استيرلد الاشتراكات الشهرية';

    /** @var array<string, int> Normalized Arabic month names (handles common typos) */
    private const MONTH_MAP = [
        'يناير' => 1, 'بناير' => 1, 'ينابر' => 1, 'كانون ثاني' => 1,
        'فبراير' => 2, 'فبرابر' => 2, 'شباط' => 2,
        'مارس' => 3, 'آذار' => 3, 'اذار' => 3,
        'ابريل' => 4, 'أبريل' => 4, 'إبريل' => 4, 'ابريلس' => 4, 'نيسان' => 4,
        'مايو' => 5, 'مايه' => 5, 'أيار' => 5, 'ايار' => 5,
        'يونيو' => 6, 'يونية' => 6, 'يونيه' => 6, 'حزيران' => 6,
        'يوليو' => 7, 'يولية' => 7, 'يوليه' => 7, 'ايوليو' => 7, 'تموز' => 7,
        'اغسطس' => 8, 'أغسطس' => 8, 'أغسطيس' => 8, 'شهر آب' => 8, 'شهر اب' => 8,
        'سبتمبر' => 9, 'أسبتمبر' => 9, 'اسبتمبر' => 9, 'أيلول' => 9, 'ايلول' => 9,
        'اكتوبر' => 10, 'أكتوبر' => 10, 'اأكتوبر' => 10, 'تشرين أول' => 10,
        'نوفمبر' => 11, 'أنوفمبر' => 11, 'انوفمبر' => 11, 'تشرين ثاني' => 11,
        'ديسمبر' => 12, 'كانون أول' => 12,
    ];

    /** @var array<int, object> */
    private array $membersById = [];

    /** @var array<string, int> */
    private array $membersByNid = [];

    /** @var array<string, int[]> */
    private array $normExactIndex = [];

    /** @var array<string, int[]> */
    private array $spacelessExactIndex = [];

    /** @var array<string, int[]> */
    private array $prefix3Index = [];

    /** @var array<string, int[]> */
    private array $spacelessPrefix3Index = [];

    /** @var array<string, int[]> */
    private array $wa2elIndex = [];

    /** @var array<int, array<int, array<int, array<int, bool>>>> [year][month][member_id][detail_id] */
    private array $existingDetailSet = [];

    /** @var array<int, array<int, array<int, bool>>> [year][month][member_id] => true if any type=1 exists */
    private array $existingVarTypeSet = [];

    /** @var array<string, array{type_id:int, detail_id:int, name:string}> */
    private array $detailMeta = [];

    /** @var array<int, array> Aggregated subscriptions keyed by "member|year|month|detail" */
    private array $pendingInserts = [];

    /** @var array<string, array> File-level audit log */
    private array $fileAudit = [];

    /** @var array<string, array> Enriched/matched members summary */
    private array $matchedMembersStats = [];

    /** @var array<string, array> Excluded names (unregistered / ambiguous / birthdate mismatch) */
    private array $excludedNames = [];

    /** @var array<string, array> Skipped/combined/anomalous files */
    private array $skippedFilesLog = [];

    /** @var array<string, array> Value anomalies > 5000 or parsing errors */
    private array $valueAnomalies = [];

    private array $counters = [
        'files_total' => 0,
        'files_processed' => 0,
        'files_skipped' => 0,
        'files_excel_enriched' => 0,
        'files_excel_fallback_xlsx' => 0,
        'files_excel_save_failed' => 0,
        'nid_cells_written' => 0,
        'nid_cells_already_valid' => 0,
        'nid_conflicts' => 0,
        'rows_matched' => 0,
        'rows_excluded_unregistered' => 0,
        'rows_excluded_ambiguous' => 0,
        'rows_excluded_birthdate_mismatch' => 0,
        'subs_candidate_records' => 0,
        'subs_skipped_existing' => 0,
        'subs_skipped_var_covered' => 0,
        'subs_inserted' => 0,
        'subs_total_amount' => '0.00',
    ];

    public function handle(): int
    {
        @ini_set('memory_limit', '2048M');
        @set_time_limit(0);

        $rootPath = rtrim((string) $this->option('path'), "\\/");
        $dryRun = (bool) $this->option('dry-run');
        $enrichExcel = (bool) $this->option('enrich-excel');
        $postLedger = (bool) $this->option('post-ledger');
        $regionFilter = trim((string) ($this->option('region') ?? ''));

        if (! is_dir($rootPath)) {
            $this->error("المجلد غير موجود: {$rootPath}");

            return self::FAILURE;
        }

        $this->info('========================================================================');
        $this->info('  استيراد مجمع اشتراكات المناطق + إثراء الأرقام القومية للأعضاء المسجلين');
        $this->info('========================================================================');
        $this->line('  المسار المستهدف: ' . $rootPath);
        $this->line('  الوضع: ' . ($dryRun ? 'معاينة آمنة (DRY-RUN)' : 'تنفيذ فعلي على قاعدة البيانات'));
        $this->line('  كتابة الرقم القومي بالملفات: ' . ($enrichExcel ? 'نعم' : 'لا'));
        if ($regionFilter !== '') {
            $this->line('  فلترة المنطقة: ' . $regionFilter);
        }
        $this->newLine();

        // 1. Load reference metadata & registered members ONLY
        $this->loadSubscriptionDetails();
        $this->loadRegisteredMembers();
        $this->loadWa2elReferenceAliases();
        $this->loadExistingSubscriptions();

        // 2. Collect and prioritize Excel files (Monthly Detailed FIRST, Annual Matrices SECOND)
        $files = $this->collectAndSortFiles($rootPath, $regionFilter);
        $this->counters['files_total'] = count($files);
        $this->info("إجمالي ملفات الإكسل المرشحة للفحص: " . count($files));

        $progress = $this->output->createProgressBar(count($files));
        $progress->setFormat(' %current%/%max% [%bar%] %percent:3s%% | %message%');
        $progress->setMessage('بدء المعالجة...');
        $progress->start();

        foreach ($files as $fileInfo) {
            $rel = $fileInfo['rel'];
            $progress->setMessage(mb_substr($rel, 0, 55));
            $this->processFile($fileInfo, $dryRun, $enrichExcel);
            $progress->advance();

            if ($this->counters['files_total'] > 0 && ($this->counters['files_processed'] % 40) === 0) {
                gc_collect_cycles();
            }
        }
        $progress->finish();
        $this->newLine(2);

        // 3. Insert missing subscriptions in DB transaction batches
        $this->commitPendingInserts($dryRun);

        // 4. Generate comprehensive Excel reconciliation report
        $reportPath = $this->generateExcelReport($dryRun);

        // 5. Post balanced historical ledger vouchers if requested
        if (! $dryRun && $postLedger && $this->counters['subs_inserted'] > 0) {
            $this->newLine();
            $this->info('جاري تشغيل الترحيل المحاسبي الآلي (sanad:post-historical-ledger --force)...');
            $this->call('sanad:post-historical-ledger', ['--force' => true]);
        }

        // 6. Summary
        $this->printConsoleSummary($reportPath);

        return self::SUCCESS;
    }

    private function loadSubscriptionDetails(): void
    {
        $rows = DB::table('subscription_details')
            ->join('subscription_types', 'subscription_types.id', '=', 'subscription_details.subscription_type_id')
            ->select(
                'subscription_details.id',
                'subscription_details.name',
                'subscription_details.subscription_type_id',
                'subscription_types.name as type_name'
            )
            ->get();

        foreach ($rows as $r) {
            $this->detailMeta[(int) $r->id] = [
                'type_id' => (int) $r->subscription_type_id,
                'detail_id' => (int) $r->id,
                'name' => (string) $r->name,
                'type_name' => (string) $r->type_name,
            ];
        }
    }

    private function loadRegisteredMembers(): void
    {
        $members = DB::table('members')
            ->select('id', 'code', 'national_id', 'name', 'birth_date', 'department', 'basic_salary')
            ->get();

        foreach ($members as $m) {
            $id = (int) $m->id;
            $nid = preg_replace('/\D/', '', (string) ($m->national_id ?? ''));
            $birth = $this->normalizeBirthDate((string) ($m->birth_date ?? ''), $nid);
            $m->clean_nid = $nid;
            $m->clean_birth = $birth;

            $this->membersById[$id] = $m;
            if (strlen($nid) === 14) {
                $this->membersByNid[$nid] = $id;
            }

            $norm = $this->normalizeArabicName((string) $m->name);
            if ($norm !== '') {
                $this->normExactIndex[$norm][] = $id;
                $spaceless = str_replace(' ', '', $norm);
                $this->spacelessExactIndex[$spaceless][] = $id;

                $tokens = array_values(array_filter(explode(' ', $norm), fn ($t) => $t !== ''));
                if (count($tokens) >= 3) {
                    $p3 = $tokens[0] . ' ' . $tokens[1] . ' ' . $tokens[2];
                    $this->prefix3Index[$p3][] = $id;
                    $this->spacelessPrefix3Index[str_replace(' ', '', $p3)][] = $id;

                    // Handle compound merged tokens in 3-word names (e.g. "محمد عبد الفتاح" = 3 tokens vs 2 tokens)
                    $compactNorm = $this->collapseCompoundTokens($norm);
                    $cTokens = array_values(array_filter(explode(' ', $compactNorm), fn ($t) => $t !== ''));
                    if (count($cTokens) >= 3) {
                        $cp3 = $cTokens[0] . ' ' . $cTokens[1] . ' ' . $cTokens[2];
                        $this->prefix3Index[$cp3][] = $id;
                        $this->spacelessPrefix3Index[str_replace(' ', '', $cp3)][] = $id;
                    }
                }
            }
        }

        // Deduplicate member ID arrays
        foreach ([&$this->normExactIndex, &$this->spacelessExactIndex, &$this->prefix3Index, &$this->spacelessPrefix3Index] as &$idx) {
            foreach ($idx as $k => $arr) {
                $idx[$k] = array_values(array_unique($arr));
            }
        }

        $this->info('تم تحميل الأعضاء المسجلين بالقاعدة فقط: ' . count($this->membersById) . ' عضواً.');
    }

    private function loadWa2elReferenceAliases(): void
    {
        $refSpecs = [
            ['path' => $this->baseRoot . '\\تحديث الاشتراكات\\دفاتر المناطق 2010-2025_Wa2el.xlsx', 'sheets' => ['xl/worksheets/sheet1.xml']],
            ['path' => $this->baseRoot . '\\تحديث الاشتراكات\\تكافل 1994-2009 ادارة و مناطق_وائل حمدي.xlsx', 'sheets' => ['xl/worksheets/sheet1.xml', 'xl/worksheets/sheet4.xml']],
        ];

        $loaded = 0;
        foreach ($refSpecs as $spec) {
            $path = $spec['path'];
            if (! is_file($path)) {
                continue;
            }
            try {
                $zip = new \ZipArchive();
                if ($zip->open($path) !== true) {
                    continue;
                }

                // Stream sharedStrings.xml cleanly
                $ss = [];
                if (($ssIdx = $zip->locateName('xl/sharedStrings.xml')) !== false) {
                    $xrSs = new \XMLReader();
                    $xrSs->open("zip://{$path}#xl/sharedStrings.xml");
                    $cur = '';
                    $inSi = false;
                    while ($xrSs->read()) {
                        if ($xrSs->nodeType === \XMLReader::ELEMENT && $xrSs->name === 'si') {
                            $inSi = true;
                            $cur = '';
                        } elseif ($inSi && ($xrSs->nodeType === \XMLReader::TEXT || $xrSs->nodeType === \XMLReader::CDATA)) {
                            $cur .= $xrSs->value;
                        } elseif ($xrSs->nodeType === \XMLReader::END_ELEMENT && $xrSs->name === 'si') {
                            $ss[] = $cur;
                            $inSi = false;
                        }
                    }
                    $xrSs->close();
                    unset($xrSs);
                }

                foreach ($spec['sheets'] as $sheetXml) {
                    if ($zip->locateName($sheetXml) === false) {
                        continue;
                    }
                    $xr = new \XMLReader();
                    $xr->open("zip://{$path}#{$sheetXml}");
                    $curRow = 0;
                    $rowCells = [];
                    $curCol = '';
                    $curType = '';
                    $nameCol = null;
                    $nidCol = null;
                    $headerRow = null;

                    while ($xr->read()) {
                        if ($xr->nodeType === \XMLReader::ELEMENT && $xr->name === 'row') {
                            $curRow = (int) $xr->getAttribute('r');
                            $rowCells = [];
                        } elseif ($xr->nodeType === \XMLReader::ELEMENT && $xr->name === 'c') {
                            $ref = $xr->getAttribute('r') ?? '';
                            $curCol = preg_replace('/\d+/', '', $ref);
                            $curType = $xr->getAttribute('t') ?? '';
                        } elseif ($xr->nodeType === \XMLReader::ELEMENT && ($xr->name === 'v' || $xr->name === 't')) {
                            if (in_array($curCol, ['A', 'B', 'C', 'D', 'E', 'F'], true)) {
                                $val = $xr->readString();
                                if ($curType === 's') {
                                    $val = $ss[(int) $val] ?? $val;
                                }
                                $rowCells[$curCol] = trim((string) $val);
                            }
                        } elseif ($xr->nodeType === \XMLReader::END_ELEMENT && $xr->name === 'row') {
                            if ($curRow <= 10 && ($nameCol === null || $nidCol === null)) {
                                foreach ($rowCells as $colLtr => $v) {
                                    if ($v === '') {
                                        continue;
                                    }
                                    if (mb_strpos($v, 'الاسم') !== false || mb_strpos($v, 'الاسـ') !== false || $v === 'اسم العضو') {
                                        $nameCol = $colLtr;
                                        $headerRow = $curRow;
                                    }
                                    if (mb_strpos($v, 'القوم') !== false) {
                                        $nidCol = $colLtr;
                                    }
                                }
                            } elseif ($nameCol !== null && $nidCol !== null && $curRow > ($headerRow ?? 1)) {
                                $rawName = $rowCells[$nameCol] ?? '';
                                $rawNid = preg_replace('/\D/', '', (string) ($rowCells[$nidCol] ?? ''));
                                if ($rawName !== '' && strlen($rawNid) === 14 && isset($this->membersByNid[$rawNid])) {
                                    $memberId = $this->membersByNid[$rawNid];
                                    $norm = $this->normalizeArabicName($rawName);
                                    if ($norm !== '') {
                                        $this->wa2elIndex[$norm][] = $memberId;
                                        $this->wa2elIndex[str_replace(' ', '', $norm)][] = $memberId;
                                        $loaded++;
                                    }
                                }
                            }
                        }
                    }
                    $xr->close();
                    unset($xr);
                }

                $zip->close();
                unset($ss, $zip);
            } catch (\Throwable $e) {
                $this->warn('تعذر قراءة ملف مرجعي للأسماء: ' . basename($path) . ' -> ' . $e->getMessage());
            }
        }

        foreach ($this->wa2elIndex as $k => $arr) {
            $this->wa2elIndex[$k] = array_values(array_unique($arr));
        }

        $this->info('تم تحميل قاموس المطابقة المرجعي للأعضاء الموجودين بالنظام: ' . count($this->wa2elIndex) . ' مفتاح اسم (' . $loaded . ' سجل مرجعي).');
    }

    private function loadExistingSubscriptions(): void
    {
        $rows = DB::table('monthly_subscriptions')
            ->select('member_id', 'year', 'month', 'subscription_detail_id', 'subscription_type_id')
            ->get();

        foreach ($rows as $r) {
            $y = (int) $r->year;
            $mo = (int) $r->month;
            $m = (int) $r->member_id;
            $d = (int) ($r->subscription_detail_id ?? 1);
            $t = (int) ($r->subscription_type_id ?? 2);

            $this->existingDetailSet[$y][$mo][$m][$d] = true;
            if ($t === 1) {
                $this->existingVarTypeSet[$y][$mo][$m] = true;
            }
        }

        $this->info('تم فهرسة الاشتراكات المسجلة حالياً في قاعدة البيانات لمنع أي تكرار: ' . count($rows) . ' سجل.');
    }

    private function collectAndSortFiles(string $rootPath, string $regionFilter): array
    {
        $items = [];
        $it = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($rootPath, \RecursiveDirectoryIterator::SKIP_DOTS)
        );

        foreach ($it as $file) {
            /** @var \SplFileInfo $file */
            if (! $file->isFile()) {
                continue;
            }

            $fullPath = $file->getPathname();
            $rel = ltrim(str_replace($rootPath, '', $fullPath), "\\/");
            $parts = explode(DIRECTORY_SEPARATOR, $rel);
            $region = $parts[0] ?? 'غير محدد';

            if ($regionFilter !== '' && mb_stripos($region, $regionFilter) === false) {
                continue;
            }

            $base = $file->getFilename();
            $ext = strtolower($file->getExtension());

            // Skip Windows/Office lock files
            if (str_starts_with($base, '~$')) {
                continue;
            }

            // Skip non-Excel files
            if (! in_array($ext, ['xls', 'xlsx'], true)) {
                $this->skippedFilesLog[] = [
                    'region' => $region,
                    'rel' => $rel,
                    'reason' => 'ملف غير إكسل (' . ($ext ?: 'بدون امتداد') . ')',
                    'enriched_nids' => 0,
                ];
                $this->counters['files_skipped']++;
                continue;
            }

            // Priority tier:
            // 1 = Monthly itemized workbooks (Aswan 2025, 1st Central شهر*, Qanal تعديل/monthly 2012-2023)
            // 2 = Paired / Fixed-vs-Variable annual workbooks & Separate Annual Fixed/Variable workbooks
            // 3 = Combined/Copy/Ambiguous annual files
            $tier = $this->determinePriorityTier($rel, $base);

            $items[] = [
                'path' => $fullPath,
                'rel' => $rel,
                'region' => $region,
                'base' => $base,
                'ext' => $ext,
                'tier' => $tier,
                'is_copy' => (stripos($base, 'Copy') !== false || stripos($rel, 'New folder') !== false) ? 1 : 0,
                'mtime' => $file->getMTime(),
            ];
        }

        usort($items, function ($a, $b) {
            if ($a['tier'] !== $b['tier']) {
                return $a['tier'] <=> $b['tier'];
            }
            if ($a['is_copy'] !== $b['is_copy']) {
                return $a['is_copy'] <=> $b['is_copy'];
            }
            return strcmp($a['rel'], $b['rel']);
        });

        return $items;
    }

    private function determinePriorityTier(string $rel, string $base): int
    {
        $lowRel = mb_strtolower($rel);

        // Tier 1: Monthly itemized deduction workbooks (highest detail resolution)
        if (
            mb_strpos($lowRel, 'تكافل شهرى 2025') !== false ||
            mb_strpos($lowRel, 'اجمالي تكافل2025') !== false ||
            mb_strpos($lowRel, 'تعديل تكافل') !== false ||
            preg_match('/(?:شهر|يناير|فبراير|مارس|ابريل|أبريل|مايو|يونيه|يونيو|يوليه|يوليو|اغسطس|أغسطس|سبتمبر|اكتوبر|أكتوبر|نوفمبر|ديسمبر)/u', $base)
        ) {
            // Make sure it's not annual ("اجمالى التكافل السنوى" / "تكافل مجمع")
            if (
                mb_strpos($lowRel, 'السنوى') === false &&
                mb_strpos($lowRel, 'اجمالى') === false &&
                mb_strpos($lowRel, 'اجمالي') === false &&
                mb_strpos($lowRel, 'مجمع') === false
            ) {
                return 1;
            }
        }

        // Tier 2: Clear Fixed or Variable annual matrices or paired monthly columns (Wadi 2011-2021)
        if (
            mb_strpos($lowRel, 'ثابت') !== false ||
            mb_strpos($lowRel, 'اساس') !== false ||
            mb_strpos($lowRel, 'أساس') !== false ||
            mb_strpos($lowRel, 'السنوى') !== false ||
            mb_strpos($lowRel, 'الوادي الجديد') !== false
        ) {
            return 2;
        }

        // Tier 3: Generic Variable annual matrices or specialized supplements (processed after detailed months so no double counting!)
        return 3;
    }

    private function processFile(array $fileInfo, bool $dryRun, bool $enrichExcel): void
    {
        $path = $fileInfo['path'];
        $rel = $fileInfo['rel'];
        $region = $fileInfo['region'];
        $base = $fileInfo['base'];

        // Explicit non-member system report skips
        if (in_array($base, ['222222.xls', '242.xls'], true)) {
            $this->counters['files_skipped']++;
            $this->skippedFilesLog[] = [
                'region' => $region,
                'rel' => $rel,
                'reason' => 'تقرير وضع نقدي حسابي (FNDWRR) غير خاص باشتراكات الأعضاء',
                'enriched_nids' => 0,
            ];
            return;
        }

        try {
            $loadedWithStyles = false;
            set_error_handler(static function (int $severity): bool {
                // Ignore non-fatal legacy BIFF Windows-1256 / iconv notices and warnings inside PhpSpreadsheet
                return (bool) ($severity & (E_NOTICE | E_USER_NOTICE | E_WARNING | E_USER_WARNING | E_DEPRECATED));
            });
            try {
                $reader = IOFactory::createReaderForFile($path);
                if ($dryRun || ! $enrichExcel) {
                    $reader->setReadDataOnly(true);
                }
                $spreadsheet = $reader->load($path);
                $loadedWithStyles = ! ($dryRun || ! $enrichExcel);
            } catch (\Throwable $e) {
                if (! $dryRun && $enrichExcel) {
                    // Fallback to data-only load when PhpSpreadsheet Reader\Xls crashes on freeze-pane/style bugs (e.g. $frozen)
                    $reader2 = IOFactory::createReaderForFile($path);
                    $reader2->setReadDataOnly(true);
                    $spreadsheet = $reader2->load($path);
                } else {
                    throw $e;
                }
            } finally {
                restore_error_handler();
            }
        } catch (\Throwable $e) {
            $this->counters['files_skipped']++;
            $this->skippedFilesLog[] = [
                'region' => $region,
                'rel' => $rel,
                'reason' => 'تعذر فتح الملف: ' . $e->getMessage(),
                'enriched_nids' => 0,
            ];
            return;
        }

        $fileModified = false;
        $fileStats = [
            'region' => $region,
            'rel' => $rel,
            'sheets_total' => $spreadsheet->getSheetCount(),
            'sheets_parsed' => 0,
            'mode' => '',
            'matched_rows' => 0,
            'unregistered_rows' => 0,
            'ambiguous_rows' => 0,
            'nids_written' => 0,
            'nids_existing' => 0,
            'new_subs_queued' => 0,
            'new_subs_amount' => '0.00',
            'notes' => '',
        ];

        $isCombinedUnsplitFile = (
            mb_strpos($rel, 'مجمع 2023') !== false ||
            mb_strpos($rel, 'تكافل مجمع الادارة 2024') !== false ||
            $base === '2008.xlsx' ||
            $base === '2010تكافل.xlsx'
        );

        foreach ($spreadsheet->getAllSheets() as $sheet) {
            $sheetName = trim((string) $sheet->getTitle());
            $maxRow = min((int) $sheet->getHighestDataRow(), 5000);
            $maxColStr = $sheet->getHighestDataColumn();
            $maxCol = min(Coordinate::columnIndexFromString($maxColStr), 120);

            if ($maxRow < 3 || $maxCol < 2) {
                continue;
            }

            if ($this->shouldSkipSheet($sheet, $sheetName, $maxRow, $maxCol)) {
                continue;
            }

            // Resolve merged cells once for fast header inspection
            $mergeMap = $this->buildMergeMap($sheet);

            // Find the primary header row containing "الاسم" / "الإسم" (in cols A..F)
            $headerInfo = $this->detectHeaderRow($sheet, $maxRow, $maxCol, $mergeMap);
            if ($headerInfo === null) {
                continue;
            }

            // Detect sheet context: year/month & file type from title + filename + folder
            $context = $this->detectFileAndSheetContext($sheet, $sheetName, $rel, $base, $headerInfo['headerBottom']);

            // Build right-side cutoff (in case of secondary roster table at col Y like القنال 2015-2018)
            $effectiveMaxCol = $this->detectActiveTableEndCol($sheet, $headerInfo, $maxCol, $mergeMap);

            // Detect existing National ID & BirthDate columns
            $nidCol = $this->findColumnByKeywords($sheet, $headerInfo, $effectiveMaxCol, $mergeMap, ['الرقم القوم']);
            $birthCol = $this->findColumnByKeywords($sheet, $headerInfo, $effectiveMaxCol, $mergeMap, ['الميلاد', 'ميلاد']);

            // Match all data rows FIRST (so NID enrichment works even on combined/annual files!)
            $matchedRows = [];
            $emptyStreak = 0;
            for ($r = $headerInfo['dataStartRow']; $r <= $maxRow; $r++) {
                $rawName = trim((string) $this->getCellVal($sheet, $headerInfo['nameCol'], $r, true));
                if ($rawName === '') {
                    $emptyStreak++;
                    if ($emptyStreak >= 40) {
                        break;
                    }
                    continue;
                }
                $emptyStreak = 0;
                if ($this->isFooterOrTotalRow($rawName, $sheet, $r)) {
                    continue;
                }

                $rawNid = $nidCol !== null ? preg_replace('/\D/', '', (string) $this->getCellVal($sheet, $nidCol, $r, true)) : '';
                if (strlen($rawNid) !== 14) {
                    $rawNid = '';
                }
                $rawBirth = $birthCol !== null ? $this->parseExcelBirthDate($this->getCellVal($sheet, $birthCol, $r, true)) : '';

                $match = $this->matchRegisteredMember($rawName, $rawNid, $rawBirth);
                if ($match['member_id'] === null) {
                    if ($match['reason'] === 'AMBIGUOUS_HOMONYM') {
                        $this->counters['rows_excluded_ambiguous']++;
                        $fileStats['ambiguous_rows']++;
                    } elseif ($match['reason'] === 'BIRTHDATE_MISMATCH') {
                        $this->counters['rows_excluded_birthdate_mismatch']++;
                    } else {
                        $this->counters['rows_excluded_unregistered']++;
                        $fileStats['unregistered_rows']++;
                    }

                    $exKey = $region . '|' . $match['norm'];
                    if (! isset($this->excludedNames[$exKey])) {
                        $this->excludedNames[$exKey] = [
                            'region' => $region,
                            'raw_name' => $rawName,
                            'norm_name' => $match['norm'],
                            'reason' => $match['reason'],
                            'details' => $match['details'],
                            'sample_file' => $rel,
                            'occurrences' => 0,
                        ];
                    }
                    $this->excludedNames[$exKey]['occurrences']++;
                    continue;
                }

                $memberId = $match['member_id'];
                $member = $this->membersById[$memberId];
                $this->counters['rows_matched']++;
                $fileStats['matched_rows']++;

                if (! isset($this->matchedMembersStats[$memberId])) {
                    $this->matchedMembersStats[$memberId] = [
                        'member_id' => $memberId,
                        'code' => $member->code,
                        'name' => $member->name,
                        'national_id' => $member->clean_nid,
                        'department' => $member->department,
                        'match_methods' => [],
                        'files_seen' => [],
                        'nids_written_in_files' => 0,
                        'new_subs_count' => 0,
                        'new_subs_amount' => '0.00',
                    ];
                }
                $this->matchedMembersStats[$memberId]['match_methods'][$match['method']] = true;
                $this->matchedMembersStats[$memberId]['files_seen'][$rel] = true;

                $matchedRows[$r] = $member;
            }

            if (empty($matchedRows)) {
                continue;
            }

            $fileStats['sheets_parsed']++;

            // Skip obsolete 2011 template "المنطقة" tab left inside 2012-2024 "الاولى المركزية" annual workbooks
            if ($sheetName === 'المنطقة' && ($context['year'] ?? 0) >= 2012) {
                $staleHeader = '';
                for ($c = 14; $c <= min($effectiveMaxCol, 28); $c++) {
                    $staleHeader .= ' ' . $this->rawCellText($sheet, $c, $headerInfo['headerTop']);
                }
                if (mb_strpos($staleHeader, '2010') !== false || mb_strpos($staleHeader, '2011') !== false) {
                    $fileStats['notes'] = trim($fileStats['notes'] . ' | تم تجاهل ورقة [المنطقة] المرحلة من 2011', ' |');
                    continue;
                }
            }

            // Handle Excel National ID Enrichment if requested
            if ($enrichExcel && ! $dryRun) {
                $targetNidCol = $nidCol;
                if ($targetNidCol === null) {
                    $lastHeaderCol = $headerInfo['nameCol'];
                    $scanLimit = min($maxCol, 60);
                    for ($hc = 1; $hc <= $scanLimit; $hc++) {
                        for ($hr = $headerInfo['headerTop']; $hr <= $headerInfo['headerBottom']; $hr++) {
                            if ($this->headerCellText($sheet, $hc, $hr, $mergeMap) !== '') {
                                $lastHeaderCol = $hc;
                                break;
                            }
                        }
                    }
                    $candidateCol = $lastHeaderCol + 1;
                    $canPlaceAdjacent = true;
                    for ($chkR = $headerInfo['headerTop']; $chkR <= min($headerInfo['dataStartRow'] + 3, $maxRow); $chkR++) {
                        if ($this->rawCellText($sheet, $candidateCol, $chkR) !== '') {
                            $canPlaceAdjacent = false;
                            break;
                        }
                    }
                    $targetNidCol = $canPlaceAdjacent ? $candidateCol : ($maxCol + 1);
                    $this->prepareNewNidHeaderCell($sheet, $headerInfo['headerBottom'], $headerInfo['headerTop'], $targetNidCol);
                    $fileModified = true;
                }

                foreach ($matchedRows as $r => $member) {
                    if (strlen($member->clean_nid) !== 14) {
                        continue;
                    }
                    $existingCellVal = trim((string) $this->getCellVal($sheet, $targetNidCol, $r, true));
                    $existingDigits = preg_replace('/\D/', '', $existingCellVal);

                    if ($existingDigits === $member->clean_nid) {
                        // Rewrite ONLY if it was stored as float/scientific or lacks explicit string format
                        $dataType = $sheet->cellExists([$targetNidCol, $r]) ? $sheet->getCell([$targetNidCol, $r])->getDataType() : DataType::TYPE_NULL;
                        if ($dataType !== DataType::TYPE_STRING) {
                            $sheet->setCellValueExplicit([$targetNidCol, $r], $member->clean_nid, DataType::TYPE_STRING);
                            $sheet->getStyle([$targetNidCol, $r])->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
                            $fileModified = true;
                        }
                        $this->counters['nid_cells_already_valid']++;
                        $fileStats['nids_existing']++;
                        continue;
                    }

                    // If another DIFFERENT valid 14-digit NID is already stored there, log conflict and do NOT clobber
                    if (strlen($existingDigits) === 14 && isset($this->membersByNid[$existingDigits]) && $existingDigits !== $member->clean_nid) {
                        $this->counters['nid_conflicts']++;
                        continue;
                    }

                    $sheet->setCellValueExplicit([$targetNidCol, $r], $member->clean_nid, DataType::TYPE_STRING);
                    $sheet->getStyle([$targetNidCol, $r])->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
                    $sheet->getStyle([$targetNidCol, $r])->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $fileModified = true;
                    $this->counters['nid_cells_written']++;
                    $fileStats['nids_written']++;
                    $this->matchedMembersStats[$member->id]['nids_written_in_files']++;
                }
            }

            // Skip subscription import for combined unsplit workbooks or 2008/2010 annual totals (still enriched with NIDs above!)
            if ($isCombinedUnsplitFile) {
                $fileStats['mode'] = 'إثراء الرقم القومي فقط (كشف مجمع سنوي/غير مصنف)';
                $fileStats['notes'] = 'تم استثناء استيراد الأرقام لأنها إجماليات مجمعة لا تفرق بين الثابت والمتغير أو بدون شهور.';
                continue;
            }

            // Parse monthly or matrix subscription columns for matched rows
            $parsedInfo = $this->parseSheetSubscriptions(
                $sheet,
                $mergeMap,
                $headerInfo,
                $effectiveMaxCol,
                $matchedRows,
                $context,
                $rel,
                $dryRun
            );

            if ($parsedInfo['queued'] > 0 || $fileStats['mode'] === '' || str_contains($fileStats['mode'], 'لم تُكتشف')) {
                $fileStats['mode'] = $parsedInfo['mode'];
            }
            $fileStats['new_subs_queued'] += $parsedInfo['queued'];
            $fileStats['new_subs_amount'] = bcadd($fileStats['new_subs_amount'], $parsedInfo['amount'], 2);
            if ($parsedInfo['note'] !== '' && $parsedInfo['queued'] === 0 && $fileStats['new_subs_queued'] === 0) {
                $fileStats['notes'] = trim($fileStats['notes'] . ' | ' . $parsedInfo['note'], ' |');
            }
        }

        // Save enriched Excel file if modified
        if ($enrichExcel && ! $dryRun && $fileModified) {
            $this->saveSpreadsheetSafely($spreadsheet, $path, $fileInfo['ext'], $rel);
        }

        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);

        $this->counters['files_processed']++;
        $this->fileAudit[] = $fileStats;
    }

    private function shouldSkipSheet(Worksheet $sheet, string $sheetName, int $maxRow, int $maxCol): bool
    {
        $lowTitle = mb_strtolower($sheetName);
        if (str_contains($lowTitle, 'fndwrr')) {
            return true;
        }

        // Sample first 5 rows to catch pure roster tabs ("ورقة2" double Name list), region summaries, or non-member sheets (electricity meters)
        $hasAmountKeywords = false;
        $hasElectricity = false;
        $isDoubleNameSheet = false;
        $firstRegionRowText = '';

        for ($r = 1; $r <= min(6, $maxRow); $r++) {
            $rowVals = [];
            for ($c = 1; $c <= min(18, $maxCol); $c++) {
                $v = $this->rawCellText($sheet, $c, $r);
                if ($v !== '') {
                    $rowVals[$c] = $v;
                }
            }
            $joined = implode(' | ', $rowVals);
            if (mb_strpos($joined, 'العداد') !== false || mb_strpos($joined, 'شركه الكهرباء') !== false) {
                $hasElectricity = true;
            }
            if (substr_count($joined, 'الاس') >= 2 && ($rowVals[3] ?? '') === '' && ($rowVals[4] ?? '') === '' && mb_strpos($sheetName, 'ورقة2') !== false) {
                $isDoubleNameSheet = true;
            }
            if ($r >= 3 && $r <= 6 && isset($rowVals[2]) && in_array(trim($rowVals[2]), ['المنطقة', 'الدائري', 'القليوبية', 'البدرشين', 'ابو زعبل', 'أبو زعبل'], true)) {
                $firstRegionRowText = $rowVals[2];
            }
        }

        if ($hasElectricity || $isDoubleNameSheet || $firstRegionRowText !== '') {
            return true;
        }

        // Skip summary sheet "الاجمالى" / "الاجمالي" if it has no month columns and is a consolidated sum tab in monthly files
        if (in_array(str_replace('أ', 'ا', $lowTitle), ['الاجمالي', 'الاجمالى', 'إجمالي', 'اجمالي'], true)) {
            $r1 = $this->rawCellText($sheet, 2, 1);
            $r2 = $this->rawCellText($sheet, 2, 2);
            if ($r1 === '' && mb_strpos($r2, 'الاسم') === false) {
                return true;
            }
        }

        return false;
    }

    private function buildMergeMap(Worksheet $sheet): array
    {
        $map = [];
        foreach ($sheet->getMergeCells() as $range) {
            foreach (Coordinate::splitRange($range) as $pair) {
                $start = $pair[0] ?? null;
                $end = $pair[1] ?? $start;
                if (! $start || ! $end) {
                    continue;
                }
                [$sc, $sr] = Coordinate::coordinateFromString($start);
                [$ec, $er] = Coordinate::coordinateFromString($end);
                $sCol = Coordinate::columnIndexFromString($sc);
                $eCol = min(Coordinate::columnIndexFromString($ec), 120);
                // Never expand wide title/section banner merges across individual column headers
                if ($sCol > 120 || (int) $sr > 50 || ($eCol - $sCol + 1) >= 5) {
                    continue;
                }
                $val = $this->rawCellText($sheet, $sCol, (int) $sr);
                if ($val === '') {
                    continue;
                }
                for ($r = (int) $sr; $r <= min((int) $er, 50); $r++) {
                    for ($c = $sCol; $c <= $eCol; $c++) {
                        $map[$r][$c] = $val;
                    }
                }
            }
        }
        return $map;
    }

    private function detectHeaderRow(Worksheet $sheet, int $maxRow, int $maxCol, array $mergeMap): ?array
    {
        for ($r = 1; $r <= min(25, $maxRow); $r++) {
            for ($c = 1; $c <= min(6, $maxCol); $c++) {
                $v = $this->headerCellText($sheet, $c, $r, $mergeMap);
                $norm = str_replace(['ـ', 'أ', 'إ', 'آ', ' '], ['', 'ا', 'ا', 'ا', ''], $v);
                if ($norm === 'الاسم' || $norm === 'اسمالموظف' || $norm === 'اسمالعضو') {
                    // Check if there's a subheader row immediately below (r+1 or r+2 like الوادي الجديد or اسوان 2025)
                    $headerBottom = $r;
                    $subKeywords = ['ثابت', 'متغير', 'تكافل', 'المبلغ', 'اساسي', 'أساسي', 'اساسى', 'وظيفى', 'مكمل', 'الميلاد', 'ملـج', 'ملج'];
                    $rowHasMonths = false;
                    for ($mc = 1; $mc <= min(16, $maxCol); $mc++) {
                        if ($this->extractMonthFromText($this->headerCellText($sheet, $mc, $r, $mergeMap)) !== null) {
                            $rowHasMonths = true;
                            break;
                        }
                    }
                    for ($sr = $r + 1; $sr <= min($r + 2, $maxRow); $sr++) {
                        $serialFirst = $this->rawCellText($sheet, 1, $sr);
                        if ($serialFirst === '1' || $serialFirst === '=ROW()-1') {
                            break;
                        }
                        $hits = 0;
                        for ($sc = 1; $sc <= min(16, $maxCol); $sc++) {
                            $sv = $this->headerCellText($sheet, $sc, $sr, $mergeMap);
                            if ($sv === '') {
                                continue;
                            }
                            if ($rowHasMonths && $sr === $r + 1 && $serialFirst === '' && $this->extractMonthFromText($sv) !== null) {
                                $hits++;
                                continue;
                            }
                            foreach ($subKeywords as $kw) {
                                if (mb_strpos($sv, $kw) !== false) {
                                    $hits++;
                                    break;
                                }
                            }
                        }
                        if ($hits >= 2) {
                            $headerBottom = $sr;
                        }
                    }

                    // Determine top header row (up to 2 rows above r if merged/parent headers exist)
                    $headerTop = $r;
                    for ($tr = $r - 1; $tr >= max(1, $r - 2); $tr--) {
                        $parentHits = 0;
                        for ($tc = 3; $tc <= min(16, $maxCol); $tc++) {
                            $pv = $this->headerCellText($sheet, $tc, $tr, $mergeMap);
                            if ($pv !== '' && (
                                mb_strpos($pv, 'تكافل') !== false ||
                                mb_strpos($pv, 'اجر') !== false ||
                                mb_strpos($pv, 'أجر') !== false ||
                                mb_strpos($pv, 'حافز') !== false ||
                                $this->extractMonthFromText($pv) !== null
                            )) {
                                $parentHits++;
                            }
                        }
                        if ($parentHits >= 2) {
                            $headerTop = $tr;
                        }
                    }

                    return [
                        'nameCol' => $c,
                        'nameRow' => $r,
                        'headerTop' => $headerTop,
                        'headerBottom' => $headerBottom,
                        'dataStartRow' => $headerBottom + 1,
                    ];
                }
            }
        }

        return null;
    }

    private function detectActiveTableEndCol(Worksheet $sheet, array $headerInfo, int $maxCol, array $mergeMap): int
    {
        for ($c = $headerInfo['nameCol'] + 1; $c <= $maxCol; $c++) {
            for ($r = $headerInfo['headerTop']; $r <= $headerInfo['headerBottom']; $r++) {
                $v = str_replace(['ـ', 'أ', 'إ', 'آ', ' '], ['', 'ا', 'ا', 'ا', ''], $this->headerCellText($sheet, $c, $r, $mergeMap));
                if ($v === 'الاسم' || $v === 'اسمالعضو') {
                    // Stop BEFORE auxiliary right-side roster table (like Y:الاسم | Z:الاساسى in Qanal)
                    return $c - 1;
                }
            }
        }
        return $maxCol;
    }

    private function detectFileAndSheetContext(Worksheet $sheet, string $sheetName, string $rel, string $base, int $headerBottom): array
    {
        $titleText = '';
        for ($r = 1; $r <= min(10, $headerBottom); $r++) {
            for ($c = 1; $c <= 16; $c++) {
                $v = $this->rawCellText($sheet, $c, $r);
                if ($v !== '') {
                    $titleText .= ' ' . $v;
                }
            }
        }

        // Strip FRA Law 548/1994 boilerplate before extracting the actual payroll year
        $cleanTitleForYear = preg_replace('/(?:المسجل\s*(?:برقم\s*\d+\s*)?|قرار\s*(?:رقم\s*\d+\s*)?|548\s*)لسن[ةه]\s*1994/u', ' ', $titleText);
        $cleanTitleForYear = preg_replace('/\b548\s*\/\s*1994\b/u', ' ', (string) $cleanTitleForYear);

        // Priority for Year detection: explicit 2000-2029 in clean title -> sheetName -> filename -> path -> 1994-1999 in clean title
        $year = null;
        if (preg_match('/(?:عام|سنه|سنة|عن|من|تكافل|شهر)\s*(20[0-2][0-9]|199[4-9])/u', $cleanTitleForYear, $m)) {
            $year = (int) $m[1];
        } elseif (preg_match('/\b(20[0-2][0-9])\b/', $cleanTitleForYear, $m)) {
            $year = (int) $m[1];
        } elseif (preg_match('/(20[0-2][0-9]|199[4-9])/', $sheetName, $m)) {
            $year = (int) $m[1];
        } elseif (preg_match('/(199[4-9]|20[0-2][0-9])/', $base, $m)) {
            $year = (int) $m[1];
        } elseif (preg_match('/(199[4-9]|20[0-2][0-9])/', $rel)) {
            preg_match_all('/(199[4-9]|20[0-2][0-9])/', $rel, $allY);
            $year = (int) end($allY[1]);
        } elseif (preg_match('/\b(199[4-9])\b/', $cleanTitleForYear, $m)) {
            $year = (int) $m[1];
        }

        // Priority for Month detection (for monthly single-month sheets):
        $sheetMonth = $this->extractMonthFromText($sheetName);
        $month = $sheetMonth;
        if ($month === null && preg_match('/عن\s*شهر\s*([^\d]+)/u', $titleText, $mm)) {
            $month = $this->extractMonthFromText($mm[1]);
        }
        if ($month === null) {
            $month = $this->extractMonthFromText($titleText);
        }
        if ($month === null) {
            $month = $this->extractMonthFromText($base);
        }
        if ($month === null && preg_match('/شهر\s*(\d{1,2})\b/u', $base . ' ' . $rel, $mm)) {
            $cand = (int) $mm[1];
            if ($cand >= 1 && $cand <= 12) {
                $month = $cand;
            }
        }

        // Detect default Fixed vs Variable intent from title/filename for generic headers
        $combinedHint = $titleText . ' ' . $sheetName . ' ' . $base;
        $isFixedFile = (
            mb_strpos($combinedHint, 'الاساسى') !== false ||
            mb_strpos($combinedHint, 'الأساسي') !== false ||
            mb_strpos($combinedHint, 'الاساسي') !== false ||
            mb_strpos($combinedHint, 'الاساس') !== false ||
            mb_strpos($combinedHint, 'اساسى') !== false ||
            mb_strpos($combinedHint, 'ثابت') !== false
        ) && mb_strpos($combinedHint, 'متغير') === false;

        $isVariableFile = (
            mb_strpos($combinedHint, 'متغير') !== false ||
            mb_strpos($combinedHint, 'موارد') !== false ||
            mb_strpos($combinedHint, 'تميز') !== false
        ) && mb_strpos($combinedHint, 'الاساسى') === false && mb_strpos($combinedHint, 'ثابت') === false;

        $specializedVarDetail = null;
        if (mb_strpos($base, 'تميز') !== false && mb_strpos($base, 'متغير') !== false) {
            $specializedVarDetail = 7; // الدفعة / التميز
        } elseif (mb_strpos($base, 'موازنه') !== false || mb_strpos($base, 'موازنة') !== false) {
            if (mb_strpos($base, 'موارد') === false && mb_strpos($base, '2014') !== false) {
                $specializedVarDetail = 5; // المرتب المتغير 5% موازنة 2014
            }
        }

        return [
            'year' => $year,
            'month' => $month,
            'sheet_is_month_tab' => $sheetMonth !== null,
            'is_fixed_file' => $isFixedFile,
            'is_variable_file' => $isVariableFile,
            'specialized_var_detail' => $specializedVarDetail,
            'title_text' => $titleText,
        ];
    }

    private function parseSheetSubscriptions(
        Worksheet $sheet,
        array $mergeMap,
        array $headerInfo,
        int $effectiveMaxCol,
        array $matchedRows,
        array $context,
        string $rel,
        bool $dryRun
    ): array {
        $monthMatrixCols = [];
        $itemCols = [];

        $prevHeaderSig = '';
        $dateCol = $this->findColumnByKeywords($sheet, $headerInfo, $effectiveMaxCol, $mergeMap, ['عن شهر']);
        $isExplicitMonthlyTab = ($context['sheet_is_month_tab'] ?? false) || ($dateCol !== null);

        // Track forward-propagated month ONLY in multi-row annual matrices (like متغير تميز.xlsx / متغير موازنةوموارد 2019)
        $activeMatrixMonth = null;
        $activeMatrixYear = null;
        $isWadiPairedLayout = str_contains($rel, 'الوادي الجديد') && ! str_contains($rel, 'مجمع');

        for ($c = 1; $c <= $effectiveMaxCol; $c++) {
            if ($c === $headerInfo['nameCol'] || $c === $dateCol) {
                continue;
            }

            $parts = [];
            for ($r = $headerInfo['headerTop']; $r <= $headerInfo['headerBottom']; $r++) {
                $txt = $this->headerCellText($sheet, $c, $r, $mergeMap);
                if ($txt !== '' && (! $parts || end($parts) !== $txt)) {
                    $parts[] = $txt;
                }
            }
            if (empty($parts)) {
                $activeMatrixMonth = null;
                continue;
            }

            $fullHeader = implode(' | ', $parts);
            $lastHeader = end($parts);
            $normFull = $this->normalizeArabicText($fullHeader);
            $normNoSpace = str_replace(' ', '', $normFull);

            // CRITICAL GUARD 1: Skip duplicate consecutive identical column header (e.g. "تكافل (ميزان+تميز)" G vs H in 2018/2022)
            // Note: DO NOT skip consecutive pairs when headers explicitly hold paired months like "يناير | ملـجـ" vs "يناير | يناير" (lastHeader differs!)
            if ($fullHeader === $prevHeaderSig && $c > 1) {
                continue;
            }
            $prevHeaderSig = $fullHeader;

            // CRITICAL GUARD 2: Skip placeholder/metadata/helper columns
            if (
                $normFull === 'م' ||
                str_contains($normFull, 'الرقم القوم') ||
                str_contains($normNoSpace, 'الرقمالقوم') ||
                str_contains($normFull, 'ميلاد') ||
                str_contains($normFull, 'تعيين') ||
                str_contains($normFull, 'معاش') ||
                str_contains($normFull, 'ملاحظ') ||
                str_contains($normFull, 'ادار') ||
                str_contains($normFull, 'جهه') ||
                preg_match('/^عمود\s*\d*$/u', $normFull) ||
                $normFull === 'ر' ||
                $normNoSpace === 'النوع'
            ) {
                continue;
            }

            // CRITICAL GUARD 3: Skip Totals, Subtotals, and "الحصيلة" (spaceless catches typos like "اجمال يالثابت" -> "اجماليالثابت"!)
            if (
                str_contains($normFull, 'اجمالي') ||
                str_contains($normNoSpace, 'اجمالي') ||
                str_contains($normFull, 'اجمال ') ||
                str_contains($normFull, 'جمله') ||
                str_contains($normNoSpace, 'جمله') ||
                str_contains($normFull, 'المجموع') ||
                str_contains($normFull, 'الحصيله') ||
                $normFull === 'المبلغ'
            ) {
                $activeMatrixMonth = null;
                continue;
            }

            // CRITICAL GUARD 4: Base Salary ("المبلغ" / "الاجر الوظيفي" without "تكافل" when paired, etc.)
            if ($this->isBaseSalaryColumn($parts, $normFull)) {
                continue;
            }

            // Check if this column belongs to an Annual 12-Month Matrix
            $topRowText = $this->headerCellText($sheet, $c, $headerInfo['headerTop'], $mergeMap);
            $bottomMonth = $this->extractMonthFromText($lastHeader);
            $topMonth = $this->extractMonthFromText($topRowText);
            $anyMonth = $this->extractMonthFromText($fullHeader);

            if (! $isExplicitMonthlyTab && ($bottomMonth !== null || $topMonth !== null || $anyMonth !== null) && ! str_contains($normFull, 'تكافل متغييرات') && ! str_contains($normFull, 'حافز الدفعه')) {
                $colMonth = $bottomMonth ?? $topMonth ?? $anyMonth;
                $colYear = $this->extractYearFromText($fullHeader) ?? $context['year'];
                if ($colYear !== null) {
                    $activeMatrixMonth = $colMonth;
                    $activeMatrixYear = $colYear;

                    // Wadi El-Gadid 2011..2021 paired-month layout: 1st col ("ملـجـ" or "ثابت") = Fixed (1), 2nd col ("<month>" or "متغير") = Generic Var (12)
                    if ($isWadiPairedLayout) {
                        $isSecondOfPair = isset($monthMatrixCols[$c - 1]) && $monthMatrixCols[$c - 1]['month'] === $colMonth;
                        if (! $isSecondOfPair && str_contains($normFull, 'مل')) {
                            $monthMatrixCols[$c] = [
                                'year' => $colYear,
                                'month' => $colMonth,
                                'detail_id' => 1,
                                'is_generic_var' => false,
                                'label' => $fullHeader . ' [ثابت]',
                            ];
                            continue;
                        }
                        if ($isSecondOfPair && ! str_contains($normFull, 'ثابت') && ! str_contains($normFull, 'مل')) {
                            $monthMatrixCols[$c] = [
                                'year' => $colYear,
                                'month' => $colMonth,
                                'detail_id' => 12,
                                'is_generic_var' => true,
                                'label' => $fullHeader . ' [متغير]',
                            ];
                            continue;
                        }
                    }

                    // In "حصيله اساسى 2014", if one month spans 2 "اساسى" cols, keep ONLY the 1st col
                    if (isset($monthMatrixCols[$c - 1]) && $monthMatrixCols[$c - 1]['month'] === $colMonth && str_contains($normFull, 'اساسي')) {
                        continue;
                    }

                    $mapped = $this->mapColumnToDetail($normFull, $lastHeader, $context, true);
                    if ($mapped !== null) {
                        $monthMatrixCols[$c] = [
                            'year' => $colYear,
                            'month' => $colMonth,
                            'detail_id' => $mapped['detail_id'],
                            'is_generic_var' => $mapped['is_generic_var'],
                            'label' => $fullHeader,
                        ];
                    }
                    continue;
                }
            } elseif (! $isExplicitMonthlyTab && $headerInfo['headerBottom'] > $headerInfo['headerTop'] && $topRowText === '' && $activeMatrixMonth !== null && $activeMatrixYear !== null) {
                // Unmerged 2nd subcolumn directly under previous month (e.g. متغير تميز.xlsx / متغير موازنةوموارد 2019 / حصيله اساسى 2014)
                $subNorm = $this->normalizeArabicText($lastHeader);
                if ($context['is_fixed_file'] && str_contains($subNorm, 'اساسي')) {
                    continue;
                }
                if (
                    str_contains($subNorm, 'متغير') ||
                    str_contains($subNorm, 'تميز') ||
                    str_contains($subNorm, 'موارد') ||
                    str_contains($subNorm, 'موازنه') ||
                    str_contains($subNorm, 'ثابت')
                ) {
                    $mapped = $this->mapColumnToDetail($subNorm, $lastHeader, $context, true);
                    if ($mapped !== null) {
                        $monthMatrixCols[$c] = [
                            'year' => $activeMatrixYear,
                            'month' => $activeMatrixMonth,
                            'detail_id' => $mapped['detail_id'],
                            'is_generic_var' => $mapped['is_generic_var'],
                            'label' => $fullHeader . " [شهر {$activeMatrixMonth}]",
                        ];
                        continue;
                    }
                }
            }

            // Otherwise candidate item column for Monthly Detailed Sheet
            $mapped = $this->mapColumnToDetail($normFull, $lastHeader, $context, false);
            if ($mapped !== null) {
                $itemCols[$c] = [
                    'detail_id' => $mapped['detail_id'],
                    'is_generic_var' => $mapped['is_generic_var'],
                    'label' => $fullHeader,
                ];
            }
        }

        // Count distinct months to prevent misfiring on monthly tabs with columns like "تميز مايو"
        $distinctMonths = count(array_unique(array_column($monthMatrixCols, 'month')));
        if (! $isExplicitMonthlyTab && $distinctMonths >= 4 && count($monthMatrixCols) >= 5) {
            return $this->extractFromAnnualMatrix(
                $sheet,
                $matchedRows,
                $monthMatrixCols,
                $rel
            );
        }

        // Not an Annual Matrix -> re-fold any column captured into $monthMatrixCols as a monthly itemized column if it maps
        foreach ($monthMatrixCols as $mc => $mInfo) {
            $mNorm = $this->normalizeArabicText($mInfo['label']);
            $reMapped = $this->mapColumnToDetail($mNorm, $mInfo['label'], $context, false);
            if ($reMapped !== null) {
                $itemCols[$mc] = [
                    'detail_id' => $reMapped['detail_id'],
                    'is_generic_var' => $reMapped['is_generic_var'],
                    'label' => $mInfo['label'],
                ];
            }
        }

        if (! empty($itemCols) && $context['year'] !== null && ($context['month'] !== null || $dateCol !== null)) {
            return $this->extractFromMonthlyItemized(
                $sheet,
                $matchedRows,
                $itemCols,
                $dateCol,
                $context['year'],
                $context['month'],
                $rel
            );
        }

        return [
            'mode' => 'لم تُكتشف أعمدة شهرية واضحة',
            'queued' => 0,
            'amount' => '0.00',
            'note' => 'عدد أعمدة الشهر=' . count($monthMatrixCols) . '، أعمدة البنود=' . count($itemCols) . '، السنة=' . ($context['year'] ?? '؟') . '، الشهر=' . ($context['month'] ?? '؟'),
        ];
    }

    private function extractFromAnnualMatrix(Worksheet $sheet, array $matchedRows, array $monthMatrixCols, string $rel): array
    {
        $queued = 0;
        $totalAmount = '0.00';

        foreach ($matchedRows as $r => $member) {
            // Accumulate multiple columns mapping to same (year, month, detail) in the same row
            $rowBuckets = [];
            foreach ($monthMatrixCols as $c => $colInfo) {
                $val = $this->readNumericAmount($sheet, $c, $r, $rel, $colInfo['label']);
                if ($val === null || bccomp($val, '0', 2) <= 0) {
                    continue;
                }
                $key = $colInfo['year'] . '|' . $colInfo['month'] . '|' . $colInfo['detail_id'];
                if (! isset($rowBuckets[$key])) {
                    $rowBuckets[$key] = [
                        'year' => $colInfo['year'],
                        'month' => $colInfo['month'],
                        'detail_id' => $colInfo['detail_id'],
                        'is_generic_var' => $colInfo['is_generic_var'],
                        'amount' => '0.00',
                        'col_label' => $colInfo['label'],
                    ];
                }
                $rowBuckets[$key]['amount'] = bcadd($rowBuckets[$key]['amount'], $val, 2);
            }

            foreach ($rowBuckets as $bucket) {
                $res = $this->queueSubscription(
                    $member,
                    $bucket['year'],
                    $bucket['month'],
                    $bucket['detail_id'],
                    $bucket['amount'],
                    $bucket['is_generic_var'],
                    $rel,
                    $bucket['col_label']
                );
                if ($res) {
                    $queued++;
                    $totalAmount = bcadd($totalAmount, $bucket['amount'], 2);
                }
            }
        }

        return [
            'mode' => 'مصفوفة سنوية (' . count($monthMatrixCols) . ' عمود شهري)',
            'queued' => $queued,
            'amount' => $totalAmount,
            'note' => '',
        ];
    }

    private function extractFromMonthlyItemized(
        Worksheet $sheet,
        array $matchedRows,
        array $itemCols,
        ?int $dateCol,
        int $defaultYear,
        ?int $defaultMonth,
        string $rel
    ): array {
        $queued = 0;
        $totalAmount = '0.00';

        foreach ($matchedRows as $r => $member) {
            $year = $defaultYear;
            $month = $defaultMonth;

            if ($dateCol !== null) {
                $parsedYm = $this->parseMonthYearCell($this->getCellVal($sheet, $dateCol, $r, true));
                if ($parsedYm !== null) {
                    $year = $parsedYm['year'];
                    $month = $parsedYm['month'];
                }
            }

            if ($month === null || $year < 1994 || $year > 2026) {
                continue;
            }

            // Accumulate columns per detail_id on this row (e.g. الاجر الوظيفي + الاجر المكمل => detail 1; جذب + د.الكتروني => detail 6)
            $detailSums = [];
            $detailLabels = [];
            $detailGenericVar = [];
            foreach ($itemCols as $c => $colInfo) {
                $val = $this->readNumericAmount($sheet, $c, $r, $rel, $colInfo['label']);
                if ($val === null || bccomp($val, '0', 2) <= 0) {
                    continue;
                }
                $d = $colInfo['detail_id'];
                $detailSums[$d] = bcadd($detailSums[$d] ?? '0.00', $val, 2);
                $detailLabels[$d] = ($detailLabels[$d] ?? '') . ($colInfo['label'] . '; ');
                $detailGenericVar[$d] = $detailGenericVar[$d] ?? $colInfo['is_generic_var'];
            }

            foreach ($detailSums as $detailId => $amount) {
                $res = $this->queueSubscription(
                    $member,
                    $year,
                    $month,
                    (int) $detailId,
                    $amount,
                    (bool) $detailGenericVar[$detailId],
                    $rel,
                    trim($detailLabels[$detailId], '; ')
                );
                if ($res) {
                    $queued++;
                    $totalAmount = bcadd($totalAmount, $amount, 2);
                }
            }
        }

        return [
            'mode' => 'كشف شهري مفصل (' . ($defaultYear . '/' . ($defaultMonth ?? '?')) . ' | ' . count($itemCols) . ' بند)',
            'queued' => $queued,
            'amount' => $totalAmount,
            'note' => '',
        ];
    }

    private function queueSubscription(
        object $member,
        int $year,
        int $month,
        int $detailId,
        string $amount,
        bool $isGenericVar,
        string $rel,
        string $colLabel
    ): bool {
        if ($year < 1994 || $year > 2026 || $month < 1 || $month > 12) {
            return false;
        }
        if (bccomp($amount, '0', 2) <= 0 || bccomp($amount, '5000', 2) > 0) {
            if (bccomp($amount, '5000', 2) > 0) {
                $this->valueAnomalies[] = [
                    'file' => $rel,
                    'member' => $member->name,
                    'ym' => "{$year}-{$month}",
                    'detail' => $detailId,
                    'amount' => $amount,
                    'col' => $colLabel,
                ];
            }
            return false;
        }

        $memberId = (int) $member->id;
        $meta = $this->detailMeta[$detailId] ?? null;
        if (! $meta) {
            return false;
        }
        $typeId = $meta['type_id'];

        // Exact (member_id, year, month, detail_id) deduplication
        if (isset($this->existingDetailSet[$year][$month][$memberId][$detailId])) {
            $this->counters['subs_skipped_existing']++;
            return false;
        }

        // CRITICAL GUARD: Never double-count generic annual Variable summary if detailed variable rows already exist!
        if ($isGenericVar && $typeId === 1 && isset($this->existingVarTypeSet[$year][$month][$memberId])) {
            $this->counters['subs_skipped_var_covered']++;
            return false;
        }

        // Also if inserting a specific variable detail (e.g. detail=5 or 7) when generic summary detail=12 already exists in DB,
        // check if we only skip generic over specific (detail=12 already checks existingVarTypeSet).
        // Lock it in memory sets immediately so subsequent files/copies don't duplicate
        $this->existingDetailSet[$year][$month][$memberId][$detailId] = true;
        if ($typeId === 1) {
            $this->existingVarTypeSet[$year][$month][$memberId] = true;
        }

        $this->pendingInserts[] = [
            'member_id' => $memberId,
            'year' => $year,
            'month' => $month,
            'subscription_type_id' => $typeId,
            'subscription_detail_id' => $detailId,
            'basic_salary' => number_format((float) ($member->basic_salary ?? 0), 2, '.', ''),
            'amount' => $amount,
            'source_rel' => $rel,
        ];

        $this->counters['subs_candidate_records']++;
        $this->counters['subs_total_amount'] = bcadd($this->counters['subs_total_amount'], $amount, 2);

        $this->matchedMembersStats[$memberId]['new_subs_count']++;
        $this->matchedMembersStats[$memberId]['new_subs_amount'] = bcadd(
            $this->matchedMembersStats[$memberId]['new_subs_amount'],
            $amount,
            2
        );

        return true;
    }

    private function isBaseSalaryColumn(array $parts, string $normFull): bool
    {
        $last = $this->normalizeArabicText((string) end($parts));

        // Explicit base salary headers
        if ($last === 'المبلغ' || $last === 'مبلغ المديونيه') {
            return true;
        }
        if (str_contains($last, 'جمله متغير المرتب') || str_contains($last, 'ج/اجر متغير') || str_contains($last, 'ج/متغير')) {
            return true;
        }
        if (str_contains($last, 'م/اساسي') || str_contains($last, 'المرتب الاساسي') || str_contains($last, 'الاجر الوظيفي') || str_contains($last, 'وظيفي')) {
            // Note: in 2012-2023, "تكافل أساسي" / "تكافل الاجر الوظيفي" HAS "تكافل", whereas base salary is "المرتب الاساسى" / "م/اساسى" / "الجر الوظيفى 2020" / "وظيفى 1 / 7 / 2023"!
            if (! str_contains($last, 'تكافل')) {
                return true;
            }
        }
        // In 2021 Qanal: C=الاجر الوظيفي | D=الاجر المكمل | E=تكافل اساسي
        if (str_contains($last, 'الاجر المكمل') && ! str_contains($last, 'تكافل')) {
            return true;
        }
        // In 2012-2016 Qanal monthly ("اساسى" vs "م/اساسى"):
        if (str_contains($normFull, 'm/') || str_starts_with($last, 'م/')) {
            return true;
        }

        return false;
    }

    private function mapColumnToDetail(string $normFull, string $lastHeader, array $context, bool $isMatrix): ?array
    {
        $lastNorm = $this->normalizeArabicText($lastHeader);

        // First: Arrears / indebtedness ("مديونية" / "سداد سنوات سابقة")
        if (str_contains($normFull, 'مديون') || str_contains($normFull, 'سنوات سابقه')) {
            return ['detail_id' => 4, 'is_generic_var' => false];
        }

        // Fixed Salary Deduction -> detail 1 ("المرتب الاساسي")
        if (
            str_contains($normFull, 'ثابت') ||
            str_contains($normFull, 'المرتب الثابت') ||
            str_contains($normFull, 'اساسي') ||
            str_contains($normFull, 'اساس') ||
            str_contains($normFull, 'اجر وظيفي') ||
            str_contains($normFull, 'الاجر الوظيفي') ||
            str_contains($normFull, 'وظيفي') ||
            str_contains($normFull, 'اجر مكمل')
        ) {
            if (! str_contains($normFull, 'متغير غير ثابت') && ! str_contains($normFull, 'غير ثابت')) {
                return ['detail_id' => 1, 'is_generic_var' => false];
            }
        }

        // Specific Variable components
        if (str_contains($normFull, 'وزير')) {
            return ['detail_id' => 9, 'is_generic_var' => false];
        }
        if (str_contains($normFull, 'مهندسين')) {
            return ['detail_id' => 10, 'is_generic_var' => false];
        }
        if (str_contains($normFull, 'سهر') || str_contains($normFull, 'جهود')) {
            return ['detail_id' => 8, 'is_generic_var' => false];
        }
        if (
            str_contains($normFull, 'مكافا') ||
            str_contains($normFull, 'مشروعات') ||
            str_contains($normFull, 'صيان')
        ) {
            return ['detail_id' => 11, 'is_generic_var' => false];
        }
        if (
            str_contains($normFull, 'دفعه') ||
            str_contains($normFull, 'الدفعه') ||
            str_contains($normFull, 'تميز')
        ) {
            return ['detail_id' => 7, 'is_generic_var' => false];
        }
        if (
            str_contains($normFull, 'متغير المرتب') ||
            str_contains($normFull, 'المرتب المتغير') ||
            str_contains($normFull, '0.05') ||
            str_contains($normFull, '5%')
        ) {
            return ['detail_id' => 5, 'is_generic_var' => false];
        }
        if (
            str_contains($normFull, 'حافز') ||
            str_contains($normFull, 'حوافز') ||
            str_contains($normFull, 'جذب') ||
            str_contains($normFull, 'جزب') ||
            str_contains($normFull, 'اثاب') ||
            str_contains($normFull, 'اجاد') ||
            str_contains($normFull, 'تحصيل') ||
            str_contains($normFull, 'تدريب') ||
            str_contains($normFull, 'دفع الكترون') ||
            str_contains($normFull, 'دفع الاكترون') ||
            str_contains($normFull, 'ماكين') ||
            str_contains($normFull, 'مينا') ||
            str_contains($normFull, 'معمل') ||
            str_contains($normFull, 'رمال')
        ) {
            return ['detail_id' => 6, 'is_generic_var' => false];
        }

        // Generic "متغير" / "تكافل متغير" column
        if (str_contains($normFull, 'متغير')) {
            if ($context['specialized_var_detail'] !== null) {
                return ['detail_id' => $context['specialized_var_detail'], 'is_generic_var' => false];
            }
            // In 2021 Qanal monthly ("F:تكافل متغير | H:ماكينه | I:مينا"), "تكافل متغير" is actually detail 5 (5% salary variable)
            if (! $isMatrix && $lastNorm === 'تكافل متغير') {
                return ['detail_id' => 5, 'is_generic_var' => false];
            }
            return ['detail_id' => 12, 'is_generic_var' => true];
        }

        // In 12-month matrix workbooks (e.g. Aswan/Sharq/Qanal), column header is ONLY month name "يناير2019", "فبراير", etc.
        if ($isMatrix) {
            if ($context['is_fixed_file']) {
                return ['detail_id' => 1, 'is_generic_var' => false];
            }
            if ($context['specialized_var_detail'] !== null) {
                return ['detail_id' => $context['specialized_var_detail'], 'is_generic_var' => false];
            }
            if ($context['is_variable_file']) {
                return ['detail_id' => 12, 'is_generic_var' => true];
            }
        }

        return null;
    }

    private function commitPendingInserts(bool $dryRun): void
    {
        if (empty($this->pendingInserts)) {
            $this->info('لا توجد اشتراكات جديدة مفقودة للإضافة.');
            return;
        }

        $count = count($this->pendingInserts);
        $totalAmt = $this->counters['subs_total_amount'];

        if ($dryRun) {
            $this->warn("معاينة فقط (Dry Run): كان سيتم إدراج {$count} قسط اشتراك شهري بإجمالي {$totalAmt} ج.م.");
            return;
        }

        $now = now();
        $nowStr = $now->toDateTimeString();
        $todayStr = $now->toDateString();

        // Determine approver id cleanly (Maker-Checker / System User ID 1 or 2)
        $adminId = DB::table('users')->orderBy('id')->value('id') ?? 1;

        DB::transaction(function () use ($nowStr, $todayStr, $adminId) {
            $chunks = array_chunk($this->pendingInserts, 500);
            foreach ($chunks as $chunk) {
                $rowsToInsert = [];
                foreach ($chunk as $item) {
                    $y = $item['year'];
                    $m = $item['month'];
                    $deductionDate = sprintf('%04d-%02d-01', $y, $m);
                    $rowsToInsert[] = [
                        'member_id' => $item['member_id'],
                        'month' => $m,
                        'year' => $y,
                        'deduction_date' => $deductionDate,
                        'basic_salary' => $item['basic_salary'],
                        'deduction_percentage' => '0.00',
                        'subscription_amount' => $item['amount'],
                        'is_paid' => 1,
                        'notes' => 'استيراد مجمعات المناطق: ' . mb_substr($item['source_rel'], -90),
                        'voucher_id' => null,
                        'journal_entry_id' => null,
                        'paid_at' => $todayStr,
                        'subscription_type_id' => $item['subscription_type_id'],
                        'subscription_detail_id' => $item['subscription_detail_id'],
                        'created_by' => null,
                        'approved_by' => $adminId,
                        'approved_at' => $nowStr,
                        'created_at' => $nowStr,
                        'updated_at' => $nowStr,
                    ];
                }

                // Use insertOrIgnore strictly protected by idx_member_year_month_detail_unique
                $inserted = DB::table('monthly_subscriptions')->insertOrIgnore($rowsToInsert);
                $this->counters['subs_inserted'] += $inserted;
            }

            if (Schema::hasTable('audit_logs')) {
                AuditLog::create([
                    'user_id' => $adminId,
                    'action' => 'regional_archive_subscriptions_import',
                    'route_name' => 'sanad:import-regional-archive',
                    'method' => 'CLI',
                    'response_status' => 200,
                    'ip_address' => '127.0.0.1',
                    'auditable_type' => 'MonthlySubscriptionBatch',
                    'auditable_id' => 0,
                    'metadata' => [
                        'source_path' => (string) $this->option('path'),
                        'files_processed' => $this->counters['files_processed'],
                        'nid_cells_written' => $this->counters['nid_cells_written'],
                        'subs_inserted' => $this->counters['subs_inserted'],
                        'subs_total_amount' => $this->counters['subs_total_amount'],
                        'unregistered_excluded' => $this->counters['rows_excluded_unregistered'],
                        'ambiguous_excluded' => $this->counters['rows_excluded_ambiguous'],
                    ],
                ]);
            }
        });

        $this->info("تم إدراج {$this->counters['subs_inserted']} قسط اشتراك مفقود في قاعدة البيانات بنجاح (إجمالي: {$totalAmt} ج.م).");
    }

    private function saveSpreadsheetSafely(Spreadsheet $spreadsheet, string $origPath, string $ext, string $rel): void
    {
        foreach ($spreadsheet->getAllSheets() as $sh) {
            $pa = (string) $sh->getPageSetup()->getPrintArea();
            if ($pa !== '' && ! preg_match('/^[$]?[A-Z]{1,3}[$]?\d+(:[$]?[A-Z]{1,3}[$]?\d+)?$/i', trim($pa))) {
                $sh->getPageSetup()->clearPrintArea();
            }
        }

        $tmpPath = $origPath . '.sanad_tmp_' . uniqid('', true) . '.' . $ext;
        try {
            $writerType = ($ext === 'xls') ? 'Xls' : 'Xlsx';
            $writer = IOFactory::createWriter($spreadsheet, $writerType);
            $writer->setPreCalculateFormulas(false);
            $writer->save($tmpPath);

            if (! is_file($tmpPath) || filesize($tmpPath) < 512) {
                throw new \RuntimeException('حجم الملف الناتج غير صالح');
            }

            @unlink($origPath);
            if (! @rename($tmpPath, $origPath)) {
                @copy($tmpPath, $origPath);
                @unlink($tmpPath);
            }
            $this->counters['files_excel_enriched']++;
        } catch (\Throwable $e) {
            @unlink($tmpPath);
            // If legacy BIFF Xls failed (e.g. modern tables/formulas inside Xls), fallback safely to sibling .xlsx
            if ($ext === 'xls') {
                $xlsxPath = preg_replace('/\.xls$/i', '_NID.xlsx', $origPath);
                try {
                    $writer2 = IOFactory::createWriter($spreadsheet, 'Xlsx');
                    $writer2->setPreCalculateFormulas(false);
                    $writer2->save($xlsxPath);
                    $this->counters['files_excel_fallback_xlsx']++;
                    $this->counters['files_excel_enriched']++;
                    return;
                } catch (\Throwable $e2) {
                    @unlink($xlsxPath);
                }
            }
            $this->counters['files_excel_save_failed']++;
            $this->skippedFilesLog[] = [
                'region' => explode(DIRECTORY_SEPARATOR, $rel)[0] ?? '',
                'rel' => $rel,
                'reason' => 'فشل حفظ الرقم القومي في ملف الإكسل: ' . $e->getMessage(),
                'enriched_nids' => 0,
            ];
        }
    }

    private function prepareNewNidHeaderCell(Worksheet $sheet, int $headerBottom, int $headerTop, int $col): void
    {
        // Place header on headerBottom (or headerTop if merged/single row)
        $targetRow = $headerBottom;
        $sheet->setCellValue([$col, $targetRow], 'الرقم القومي');
        $sheet->getStyle([$col, $targetRow])->applyFromArray([
            'font' => ['bold' => true, 'name' => 'Arial', 'size' => 11, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E3A5F']],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CCCCCC']],
            ],
        ]);
        $colLetter = Coordinate::stringFromColumnIndex($col);
        $sheet->getColumnDimension($colLetter)->setWidth(19);
    }

    private function matchRegisteredMember(string $rawName, string $rawNid, string $rawBirth): array
    {
        $norm = $this->normalizeArabicName($rawName);

        // 1. Exact 14-digit NID already in sheet
        if ($rawNid !== '' && isset($this->membersByNid[$rawNid])) {
            return [
                'member_id' => $this->membersByNid[$rawNid],
                'method' => 'NID_EXACT',
                'norm' => $norm,
                'reason' => '',
                'details' => '',
            ];
        }

        if ($norm === '' || mb_strlen($norm) < 5 || preg_match('/^\d+$/', $norm)) {
            return [
                'member_id' => null,
                'method' => null,
                'norm' => $norm,
                'reason' => 'UNREGISTERED_NAME',
                'details' => 'نص غير صالح كاسم عضو',
            ];
        }

        $spaceless = str_replace(' ', '', $norm);

        // 2. Exact full normalized name match directly against registered members
        $exactCands = $this->normExactIndex[$norm] ?? ($this->spacelessExactIndex[$spaceless] ?? []);
        if (count($exactCands) === 1) {
            $cid = $exactCands[0];
            if ($rawBirth !== '' && $this->membersById[$cid]->clean_birth !== '' && $this->membersById[$cid]->clean_birth !== $rawBirth) {
                return [
                    'member_id' => null,
                    'method' => null,
                    'norm' => $norm,
                    'reason' => 'BIRTHDATE_MISMATCH',
                    'details' => "تاريخ ميلاد الورقة ({$rawBirth}) يختلف عن القاعدة ({$this->membersById[$cid]->clean_birth})",
                ];
            }
            return ['member_id' => $cid, 'method' => 'NAME_EXACT', 'norm' => $norm, 'reason' => '', 'details' => ''];
        }
        if (count($exactCands) > 1 && $rawBirth !== '') {
            $disamb = $this->disambiguateByBirthDate($exactCands, $rawBirth);
            if ($disamb !== null) {
                return ['member_id' => $disamb, 'method' => 'BIRTHDATE_DISAMBIGUATED', 'norm' => $norm, 'reason' => '', 'details' => ''];
            }
        }
        if (count($exactCands) > 1) {
            return [
                'member_id' => null,
                'method' => null,
                'norm' => $norm,
                'reason' => 'AMBIGUOUS_HOMONYM',
                'details' => 'تشابه اسمي كامل بين (' . count($exactCands) . ') أعضاء مسجلين بالقاعدة',
            ];
        }

        // 3. Unambiguous 3-token prefix match directly in registered members
        $tokens = array_values(array_filter(explode(' ', $norm), fn ($t) => $t !== ''));
        $cTokens = array_values(array_filter(explode(' ', $this->collapseCompoundTokens($norm)), fn ($t) => $t !== ''));

        if (count($tokens) >= 3 || count($cTokens) >= 3) {
            $prefixCands = [];
            if (count($tokens) >= 3) {
                $p3 = $tokens[0] . ' ' . $tokens[1] . ' ' . $tokens[2];
                $prefixCands = array_merge($prefixCands, $this->prefix3Index[$p3] ?? []);
            }
            if (empty($prefixCands)) {
                $prefixCands = $this->spacelessPrefix3Index[$spaceless] ?? [];
            }
            if (empty($prefixCands) && count($cTokens) >= 3) {
                $cp3 = $cTokens[0] . ' ' . $cTokens[1] . ' ' . $cTokens[2];
                $prefixCands = $this->prefix3Index[$cp3] ?? [];
            }
            $prefixCands = array_values(array_unique($prefixCands));

            if (count($prefixCands) === 1) {
                $cid = $prefixCands[0];
                if ($rawBirth !== '' && $this->membersById[$cid]->clean_birth !== '' && $this->membersById[$cid]->clean_birth !== $rawBirth) {
                    return [
                        'member_id' => null,
                        'method' => null,
                        'norm' => $norm,
                        'reason' => 'BIRTHDATE_MISMATCH',
                        'details' => "تاريخ ميلاد الورقة ({$rawBirth}) يختلف عن القاعدة ({$this->membersById[$cid]->clean_birth})",
                    ];
                }
                return ['member_id' => $cid, 'method' => 'PREFIX3_UNIQUE', 'norm' => $norm, 'reason' => '', 'details' => ''];
            }
            if (count($prefixCands) > 1 && $rawBirth !== '') {
                $disamb = $this->disambiguateByBirthDate($prefixCands, $rawBirth);
                if ($disamb !== null) {
                    return ['member_id' => $disamb, 'method' => 'BIRTHDATE_DISAMBIGUATED', 'norm' => $norm, 'reason' => '', 'details' => ''];
                }
            }
            if (count($prefixCands) > 1) {
                return [
                    'member_id' => null,
                    'method' => null,
                    'norm' => $norm,
                    'reason' => 'AMBIGUOUS_HOMONYM',
                    'details' => 'تشابه اسمي ثلاثي بين (' . count($prefixCands) . ') أعضاء بالقاعدة',
                ];
            }
        }

        // 4. Verified Wa2el Reference Dictionary (STRICTLY existing members via verified NID)
        $wCands = $this->wa2elIndex[$norm] ?? ($this->wa2elIndex[$spaceless] ?? []);
        if (count($wCands) === 1) {
            $cid = $wCands[0];
            if ($rawBirth !== '' && $this->membersById[$cid]->clean_birth !== '' && $this->membersById[$cid]->clean_birth !== $rawBirth) {
                return [
                    'member_id' => null,
                    'method' => null,
                    'norm' => $norm,
                    'reason' => 'BIRTHDATE_MISMATCH',
                    'details' => "تاريخ ميلاد الورقة ({$rawBirth}) يختلف عن القاعدة عبر المرجع",
                ];
            }
            return ['member_id' => $cid, 'method' => 'WA2EL_VERIFIED', 'norm' => $norm, 'reason' => '', 'details' => ''];
        }
        if (count($wCands) > 1 && $rawBirth !== '') {
            $disamb = $this->disambiguateByBirthDate($wCands, $rawBirth);
            if ($disamb !== null) {
                return ['member_id' => $disamb, 'method' => 'BIRTHDATE_DISAMBIGUATED', 'norm' => $norm, 'reason' => '', 'details' => ''];
            }
        }
        if (count($wCands) > 1) {
            return [
                'member_id' => null,
                'method' => null,
                'norm' => $norm,
                'reason' => 'AMBIGUOUS_HOMONYM',
                'details' => 'اسم متشابه بالمرجع لـ (' . count($wCands) . ') أعضاء',
            ];
        }

        return [
            'member_id' => null,
            'method' => null,
            'norm' => $norm,
            'reason' => 'UNREGISTERED_NAME',
            'details' => 'غير مسجل في قاعدة بيانات الأعضاء (3,588 عضواً)',
        ];
    }

    private function disambiguateByBirthDate(array $candidateIds, string $targetBirth): ?int
    {
        $hits = [];
        foreach ($candidateIds as $cid) {
            if (($this->membersById[$cid]->clean_birth ?? '') === $targetBirth) {
                $hits[] = $cid;
            }
        }
        return count($hits) === 1 ? $hits[0] : null;
    }

    private function normalizeArabicName(string $name): string
    {
        // Remove LTR/RTL control characters & tatweel
        $s = str_replace(["\u{200E}", "\u{200F}", "\u{202A}", "\u{202B}", "\u{202C}", "\u{202D}", "\u{202E}", "\xC2\xA0", 'ـ'], ['', '', '', '', '', '', '', ' ', ''], $name);
        // Strip Arabic diacritics
        $s = preg_replace('/[\x{064B}-\x{065F}\x{0670}]/u', '', $s);
        // Remove parenthetical annotations like (معاش), (متوفى), etc.
        $s = preg_replace('/\([^)]*\)/u', ' ', $s);
        // Remove trailing slashes / asterisks
        $s = str_replace(['*', '؟', '?', '-', '_'], ' ', $s);
        $s = trim(preg_replace('/\s+/u', ' ', $s));

        // Strip common occupational/honorific prefixes repeatedly
        for ($i = 0; $i < 3; $i++) {
            $s = preg_replace('/^(?:المهندسة?|مهندسة?|محاسبة?|الاستاذة?|استاذة?|دكتورة?|كيميائية?|فني|سائق|مراقب|أخصائية?|اخصائية?|م|ا|أ|د)\s*[\/\.]\s*/u', '', $s);
            $s = preg_replace('/^(?:المهندسة?|مهندسة?|محاسبة?|الاستاذة?|استاذة?|دكتورة?)\s+/u', '', $s);
            $s = preg_replace('/^(?:م|أ|ا)\s+(?=[\x{0600}-\x{06FF}]{2,})/u', '', $s);
            $s = trim($s);
        }

        // Unify Arabic letters
        $s = str_replace(['أ', 'إ', 'آ', 'ٱ'], 'ا', $s);
        $s = str_replace(['ى', 'ي'], 'ي', $s);
        $s = str_replace('ة', 'ه', $s);
        $s = str_replace('ؤ', 'و', $s);
        $s = str_replace('ئ', 'ي', $s);
        $s = preg_replace('/\s+/u', ' ', trim($s));

        return $s;
    }

    private function collapseCompoundTokens(string $norm): string
    {
        $s = preg_replace('/\bعبد\s+/u', 'عبد', $norm);
        $s = preg_replace('/\bابو\s+/u', 'ابو', $s);
        $s = preg_replace('/\bابي\s+/u', 'ابي', $s);
        $s = preg_replace('/\s+الدين\b/u', 'الدين', $s);
        $s = preg_replace('/\s+الله\b/u', 'الله', $s);
        return $s;
    }

    private function normalizeArabicText(string $text): string
    {
        $s = str_replace(['ـ', "\xC2\xA0", "\n", "\r"], ['', ' ', ' ', ' '], $text);
        $s = preg_replace('/[\x{064B}-\x{065F}\x{0670}]/u', '', $s);
        $s = str_replace(['أ', 'إ', 'آ', 'ٱ'], 'ا', $s);
        $s = str_replace('ى', 'ي', $s);
        $s = str_replace('ة', 'ه', $s);
        return mb_strtolower(trim(preg_replace('/\s+/u', ' ', $s)));
    }

    private function extractMonthFromText(string $text): ?int
    {
        $norm = $this->normalizeArabicText($text);
        foreach (self::MONTH_MAP as $word => $num) {
            $wNorm = $this->normalizeArabicText($word);
            if (mb_strpos($norm, $wNorm) !== false) {
                return $num;
            }
        }
        return null;
    }

    private function extractYearFromText(string $text): ?int
    {
        if (preg_match('/(199[4-9]|20[0-2][0-9])/', $text, $m)) {
            return (int) $m[1];
        }
        return null;
    }

    private function parseMonthYearCell($val): ?array
    {
        if ($val === null || $val === '') {
            return null;
        }
        if (is_numeric($val) && (float) $val > 34000 && (float) $val < 55000) {
            try {
                $dt = ExcelDate::excelToDateTimeObject((float) $val);
                return ['year' => (int) $dt->format('Y'), 'month' => (int) $dt->format('n')];
            } catch (\Throwable) {
                return null;
            }
        }
        $str = trim((string) $val);
        $m = $this->extractMonthFromText($str);
        $y = $this->extractYearFromText($str);
        if ($m !== null && $y !== null) {
            return ['year' => $y, 'month' => $m];
        }
        return null;
    }

    private function parseExcelBirthDate($val): string
    {
        if ($val === null || $val === '') {
            return '';
        }
        if (is_numeric($val) && (float) $val > 5000 && (float) $val < 42000) {
            try {
                return ExcelDate::excelToDateTimeObject((float) $val)->format('Y-m-d');
            } catch (\Throwable) {
                return '';
            }
        }
        if (preg_match('/^(\d{4})[-\/](\d{1,2})[-\/](\d{1,2})$/', trim((string) $val), $m)) {
            return sprintf('%04d-%02d-%02d', (int) $m[1], (int) $m[2], (int) $m[3]);
        }
        if (preg_match('/^(\d{1,2})[-\/](\d{1,2})[-\/](\d{4})$/', trim((string) $val), $m)) {
            return sprintf('%04d-%02d-%02d', (int) $m[3], (int) $m[2], (int) $m[1]);
        }
        return '';
    }

    private function normalizeBirthDate(string $birth, string $nid): string
    {
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $birth, $m)) {
            return $m[1] . '-' . $m[2] . '-' . $m[3];
        }
        if (strlen($nid) === 14) {
            $c = (int) $nid[0];
            $century = $c === 2 ? 1900 : ($c === 3 ? 2000 : 1900);
            $y = $century + (int) substr($nid, 1, 2);
            $mo = substr($nid, 3, 2);
            $d = substr($nid, 5, 2);
            return "{$y}-{$mo}-{$d}";
        }
        return '';
    }

    private function rawCellText(Worksheet $sheet, int $c, int $r): string
    {
        if (! $sheet->cellExists([$c, $r])) {
            return '';
        }
        return trim((string) $sheet->getCell([$c, $r])->getValue());
    }

    private function headerCellText(Worksheet $sheet, int $c, int $r, array $mergeMap): string
    {
        if (isset($mergeMap[$r][$c])) {
            return $mergeMap[$r][$c];
        }
        return $this->rawCellText($sheet, $c, $r);
    }

    private function findColumnByKeywords(Worksheet $sheet, array $headerInfo, int $maxCol, array $mergeMap, array $keywords): ?int
    {
        for ($c = 1; $c <= $maxCol; $c++) {
            $combined = '';
            for ($r = $headerInfo['headerTop']; $r <= $headerInfo['headerBottom']; $r++) {
                $combined .= ' ' . $this->headerCellText($sheet, $c, $r, $mergeMap);
            }
            $norm = $this->normalizeArabicText($combined);
            foreach ($keywords as $kw) {
                if (mb_strpos($norm, $this->normalizeArabicText($kw)) !== false) {
                    return $c;
                }
            }
        }
        return null;
    }

    private function getCellVal(Worksheet $sheet, int $c, int $r, bool $calculate = true)
    {
        if (! $sheet->cellExists([$c, $r])) {
            return null;
        }
        $cell = $sheet->getCell([$c, $r]);
        $raw = $cell->getValue();
        if (! $calculate || ! is_string($raw) || ! str_starts_with($raw, '=')) {
            return $raw;
        }
        try {
            $calc = $cell->getCalculatedValue();
            if (is_string($calc) && str_starts_with($calc, '#')) {
                return $cell->getOldCalculatedValue();
            }
            return $calc;
        } catch (\Throwable) {
            return $cell->getOldCalculatedValue();
        }
    }

    private function readNumericAmount(Worksheet $sheet, int $c, int $r, string $rel, string $label): ?string
    {
        $val = $this->getCellVal($sheet, $c, $r, true);
        if ($val === null || $val === '') {
            return null;
        }
        if (is_string($val)) {
            $clean = str_replace([',', ' '], '', trim($val));
            if ($clean === '' || str_starts_with($clean, '#') || ! is_numeric($clean)) {
                return null;
            }
            $val = $clean;
        }
        if (! is_numeric($val)) {
            return null;
        }
        $f = (float) $val;
        if ($f <= 0.004 || $f >= 10000000000.0) {
            return null;
        }
        return number_format($f, 2, '.', '');
    }

    private function isFooterOrTotalRow(string $rawName, Worksheet $sheet, int $r): bool
    {
        $norm = $this->normalizeArabicText($rawName);
        $noSpace = str_replace(' ', '', $norm);
        if (in_array($noSpace, ['الاسم', 'اسمالموظف', 'اسمالعضو', 'ماقبله', 'مابعده', 'البقيه', 'تابع', 'م'], true)) {
            return true;
        }
        foreach (['اجمالي', 'الاجمالي', 'الجمله', 'المجموع', 'رئيس الوحده', 'مدير المنطقه', 'يعتمد', 'المراجع', 'توقيع', 'صفحه', 'المستحق', 'ما قبله', 'ماقبله', 'منقول من', 'كشف تكافل', 'بيان خصم'] as $stop) {
            if (str_contains($norm, $stop)) {
                return true;
            }
        }
        return false;
    }

    private function generateExcelReport(bool $dryRun): string
    {
        $outDir = $this->baseRoot . '\\تقارير_المطابقة';
        if (! is_dir($outDir)) {
            @mkdir($outDir, 0775, true);
        }

        $fileName = $dryRun
            ? 'معاينة_تقرير_استيراد_مجمع_اشتراكات_المناطق_الشامل.xlsx'
            : 'تقرير_استيراد_مجمع_اشتراكات_المناطق_الشامل.xlsx';
        $outPath = $outDir . DIRECTORY_SEPARATOR . $fileName;

        $wb = new Spreadsheet();
        $wb->getProperties()
            ->setCreator('Sanad Financial System - FRA 548/1994')
            ->setTitle('تقرير استيراد مجمع اشتراكات المناطق وإثراء الأرقام القومية');

        // Sheet 1: الملخص التنفيذي والملفات
        $s1 = $wb->getActiveSheet();
        $s1->setTitle('ملخص الملفات والمناطق');
        $s1->setRightToLeft(true);

        $s1->fromArray([
            ['التقرير الشامل لاستيراد مجمعات اشتراكات المناطق وإثراء الأرقام القومية (نظام سند - قرار 548 لسنة 1994)'],
            ['الوضع: ' . ($dryRun ? 'معاينة (Dry-Run)' : 'تنفيذ فعلي') . ' | التاريخ: ' . now()->toDateTimeString()],
            ['إجمالي ملفات الإكسل المعالجة', $this->counters['files_processed'], 'ملفات مستبعدة/ملغاة', $this->counters['files_skipped'], 'ملفات حُدث فيها الرقم القومي', $this->counters['files_excel_enriched']],
            ['إجمالي خلايا الرقم القومي المضافة', $this->counters['nid_cells_written'], 'خلايا كانت صحيحة مسبقاً', $this->counters['nid_cells_already_valid'], 'تضارب أرقام قومية متروك', $this->counters['nid_conflicts']],
            ['أسطر الأعضاء المسجلين المطابقة', $this->counters['rows_matched'], 'غير مسجلين بالقاعدة (مستبعدون)', $this->counters['rows_excluded_unregistered'], 'تشابه أسماء غامض (مستبعد)', $this->counters['rows_excluded_ambiguous']],
            ['اشتراكات جديدة مرشحة/مضافة', $this->counters['subs_candidate_records'], 'تم إدراجها فعلياً بالقاعدة', $this->counters['subs_inserted'], 'إجمالي قيمة الإضافات (ج.م)', $this->counters['subs_total_amount']],
            ['مكرر/موجود مسبقاً تم تجاوزه', $this->counters['subs_skipped_existing'], 'متغير مجمّع تجاوزناه لتوفر التفصيل', $this->counters['subs_skipped_var_covered'], 'قيم شاذة (> 5000 ج.م)', count($this->valueAnomalies)],
            [],
            ['المنطقة', 'المسار النسبي للملف', 'عدد الأوراق', 'أوراق محللة', 'نوع الكشف', 'أسطر مطابقة', 'مستبعد (غير مسجل)', 'مستبعد (تشابه)', 'أرقام قومية كُتبت', 'أقساط مضافة', 'إجمالي المبلغ (ج.م)', 'ملاحظات'],
        ], null, 'A1');

        $r = 10;
        foreach ($this->fileAudit as $fa) {
            $s1->fromArray([[
                $fa['region'],
                $fa['rel'],
                $fa['sheets_total'],
                $fa['sheets_parsed'],
                $fa['mode'],
                $fa['matched_rows'],
                $fa['unregistered_rows'],
                $fa['ambiguous_rows'],
                $fa['nids_written'],
                $fa['new_subs_queued'],
                (float) $fa['new_subs_amount'],
                $fa['notes'],
            ]], null, 'A' . $r);
            $r++;
        }

        // Sheet 2: تفاصيل الأقساط المضافة حسب السنة والنوع والبند
        $s2 = $wb->createSheet();
        $s2->setTitle('تحليل السنوات والبنود');
        $s2->setRightToLeft(true);
        $s2->fromArray([['السنة', 'الشهر', 'نوع الاشتراك', 'البند التفصيلي', 'عدد الأقساط الجديدة', 'إجمالي المبلغ (ج.م)']], null, 'A1');

        $grouped = [];
        foreach ($this->pendingInserts as $ins) {
            $k = $ins['year'] . '|' . $ins['month'] . '|' . $ins['subscription_detail_id'];
            if (! isset($grouped[$k])) {
                $m = $this->detailMeta[$ins['subscription_detail_id']] ?? ['type_name' => '', 'name' => ''];
                $grouped[$k] = [
                    'year' => $ins['year'],
                    'month' => $ins['month'],
                    'type' => $m['type_name'] ?? '',
                    'detail' => $m['name'] ?? '',
                    'count' => 0,
                    'sum' => '0.00',
                ];
            }
            $grouped[$k]['count']++;
            $grouped[$k]['sum'] = bcadd($grouped[$k]['sum'], $ins['amount'], 2);
        }
        ksort($grouped);
        $r = 2;
        foreach ($grouped as $g) {
            $s2->fromArray([[$g['year'], $g['month'], $g['type'], $g['detail'], $g['count'], (float) $g['sum']]], null, 'A' . $r++);
        }

        // Sheet 3: الأعضاء المسجلون المطابقون وإثراءهم
        $s3 = $wb->createSheet();
        $s3->setTitle('الأعضاء المسجلون المطابقون');
        $s3->setRightToLeft(true);
        $s3->fromArray([['كود العضو', 'اسم العضو المسجل بالقاعدة', 'الرقم القومي (14 رقم)', 'الإدارة/المنطقة', 'طرق المطابقة', 'عدد الملفات', 'خانات رقم قومي أُضيفت', 'أقساط مضافة', 'إجمالي المضاف (ج.م)']], null, 'A1');
        $r = 2;
        foreach ($this->matchedMembersStats as $ms) {
            $s3->fromArray([[
                $ms['code'],
                $ms['name'],
                $ms['national_id'],
                $ms['department'],
                implode(', ', array_keys($ms['match_methods'])),
                count($ms['files_seen']),
                $ms['nids_written_in_files'],
                $ms['new_subs_count'],
                (float) $ms['new_subs_amount'],
            ]], null, 'A' . $r);
            $s3->setCellValueExplicit([3, $r], (string) $ms['national_id'], DataType::TYPE_STRING);
            $r++;
        }

        // Sheet 4: الأسماء المستبعدة (غير مسجلة / متشابهة)
        $s4 = $wb->createSheet();
        $s4->setTitle('الأسماء المستبعدة (غير مسجلة)');
        $s4->setRightToLeft(true);
        $s4->fromArray([['المنطقة', 'الاسم كما ورد بالكشف', 'الاسم المُطبّع', 'سبب الاستبعاد', 'تفاصيل التدقيق', 'عينة ملف', 'عدد التكرارات']], null, 'A1');
        $r = 2;
        foreach ($this->excludedNames as $ex) {
            $s4->fromArray([[
                $ex['region'],
                $ex['raw_name'],
                $ex['norm_name'],
                $ex['reason'],
                $ex['details'],
                $ex['sample_file'],
                $ex['occurrences'],
            ]], null, 'A' . $r++);
        }

        // Sheet 5: ملفات مستثناة وقيم شاذة
        $s5 = $wb->createSheet();
        $s5->setTitle('استثناءات وقيم مراجعة');
        $s5->setRightToLeft(true);
        $s5->fromArray([['النوع', 'المنطقة/الملف', 'العضو/التفصيل', 'الشهر/السبب', 'القيمة/العمود']], null, 'A1');
        $r = 2;
        foreach ($this->skippedFilesLog as $sf) {
            $s5->fromArray([['ملف مستبعد', $sf['region'] . ' | ' . $sf['rel'], '', $sf['reason'], '']], null, 'A' . $r++);
        }
        foreach ($this->valueAnomalies as $va) {
            $s5->fromArray([['قيمة شاذة (>5000)', $va['file'], $va['member'], $va['ym'] . ' | بند ' . $va['detail'], $va['amount'] . ' (' . $va['col'] . ')']], null, 'A' . $r++);
        }

        foreach ([$s1, $s2, $s3, $s4, $s5] as $sh) {
            for ($c = 1; $c <= 12; $c++) {
                $sh->getColumnDimension(Coordinate::stringFromColumnIndex($c))->setAutoSize(true);
            }
        }

        $writer = IOFactory::createWriter($wb, 'Xlsx');
        $writer->save($outPath);
        $wb->disconnectWorksheets();
        unset($wb);

        return $outPath;
    }

    private function printConsoleSummary(string $reportPath): void
    {
        $this->newLine();
        $this->info('====================== ملخص النتائج النهائي ======================');
        $this->table(
            ['البند الإحصائي', 'القيمة'],
            [
                ['إجمالي ملفات الإكسل المرشحة', number_format($this->counters['files_total'])],
                ['ملفات تمت معالجتها', number_format($this->counters['files_processed'])],
                ['ملفات مستبعدة (غير إكسل / FNDWRR / تالفة)', number_format($this->counters['files_skipped'])],
                ['ملفات تم تحديثها بالرقم القومي', number_format($this->counters['files_excel_enriched']) . ' (احتياطي xlsx: ' . $this->counters['files_excel_fallback_xlsx'] . ', فشل: ' . $this->counters['files_excel_save_failed'] . ')'],
                ['خلايا رقم قومي أُضيفت (14 رقم نصي)', number_format($this->counters['nid_cells_written'])],
                ['خلايا رقم قومي مطابقة مسبقاً', number_format($this->counters['nid_cells_already_valid'])],
                ['تضارب رقم قومي (تم الحفاظ على الموجود)', number_format($this->counters['nid_conflicts'])],
                ['أسطر أعضاء مسجلين مطابقة', number_format($this->counters['rows_matched'])],
                ['عدد الأعضاء المسجلين المطابقين الفريدين', number_format(count($this->matchedMembersStats))],
                ['أسماء مستبعدة - غير مسجلة (أسماء فريدة)', number_format(count(array_filter($this->excludedNames, fn ($e) => $e['reason'] === 'UNREGISTERED_NAME')))],
                ['أسماء مستبعدة - تشابه غامض (أسماء فريدة)', number_format(count(array_filter($this->excludedNames, fn ($e) => $e['reason'] === 'AMBIGUOUS_HOMONYM')))],
                ['أقساط جديدة مرشحة للاستيراد', number_format($this->counters['subs_candidate_records'])],
                ['أقساط أُدرجت فعلياً في قاعدة البيانات', number_format($this->counters['subs_inserted'])],
                ['إجمالي مبلغ الأقساط الجديدة (ج.م)', $this->counters['subs_total_amount']],
                ['أقساط تم تجاوزها لوجودها مسبقاً', number_format($this->counters['subs_skipped_existing'])],
                ['أقساط متغير مجمعة تم تجاوزها لتوفر التفصيل', number_format($this->counters['subs_skipped_var_covered'])],
                ['قيم شاذة (> 5000 ج.م) مستبعدة للمراجعة', number_format(count($this->valueAnomalies))],
                ['مسار التقرير الشامل (Excel)', $reportPath],
            ]
        );
    }
}
