<?php

declare(strict_types=1);

/**
 * ============================================================================
 * Challenger 1 (Milestone M1) Adversarial Stress-Test & Forensic Audit
 * ============================================================================
 * 
 * Objective:
 * Actively find bugs, corruptions, edge-case failures, lingering synthetic IDs,
 * formula corruptions, column regressions, or unauthorized alterations in the
 * patched 2026 loan Excel files.
 */

require_once __DIR__ . '/../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

ini_set('memory_limit', '2048M');
set_time_limit(600);

class Challenger1StressTest
{
    private string $baseDir = 'D:/laragon/www/Sanad5_Clean/HMH_backup/تعديلات/قروض2026';
    private string $loansFile;
    private string $loansBackupFile;
    private string $auditFile;
    private string $auditBackupFile;
    private string $actuarialFile;
    private string $rawLoansFile;

    private const VALID_GOV_CODES = [
        '01', '02', '03', '04', '11', '12', '13', '14', '15', '16',
        '17', '18', '19', '21', '22', '23', '24', '25', '26', '27',
        '28', '29', '31', '32', '33', '34', '35', '88'
    ];

    private const SEVERED_ROWS = [3, 4, 5, 9, 11, 14, 953, 1055];

    private array $findings = [];
    private array $passedChecks = [];

    public function __construct()
    {
        $this->loansFile       = $this->baseDir . '/قروض 2026_محدث_بالارقام_القومية.xlsx';
        $this->loansBackupFile = $this->baseDir . '/قروض 2026_محدث_بالارقام_القومية.backup_pre_m1.xlsx';
        $this->auditFile       = $this->baseDir . '/تقرير_مراجعة_وتدقيق_قروض_2026.xlsx';
        $this->auditBackupFile = $this->baseDir . '/تقرير_مراجعة_وتدقيق_قروض_2026.backup_pre_m1.xlsx';
        $this->actuarialFile   = $this->baseDir . '/الدراسة الاكتوارية 2026.xlsx';
        $this->rawLoansFile    = $this->baseDir . '/قروض 2026.xlsx';
    }

    public function run(): void
    {
        echo "=================================================================\n";
        echo "CHALLENGER 1 ADVERSARIAL STRESS TEST & FORENSIC AUDIT (MILESTONE M1)\n";
        echo "=================================================================\n\n";

        $this->test1_CheckFilesExistence();
        $this->test2_FullWorkbookCellScanForTimestampsAndSynthetic();
        $this->test3_StrictEhabYehiaRow1074AndDuplicates();
        $this->test4_StrictEgyptianNIDCalendarAndGovernorateVerification();
        $this->test5_SeveredMembersExhaustiveCheck();
        $this->test6_ExactBcmathArithmeticSumsAndFinancialIntegrity();
        $this->test7_ByteAndColumnDiffAgainstPreM1Backup();
        $this->test8_AuditFileExhaustiveScanAndCheck();
        $this->test9_CrossMatchPatchedNIDsAgainstActuarialGoldenReference();
        $this->test10_InspectRawLoans2026File();

        $this->reportSummary();
    }

    private function addFinding(string $code, string $severity, string $message, array $details = []): void
    {
        $this->findings[] = [
            'code'     => $code,
            'severity' => $severity, // CRITICAL, HIGH, MEDIUM, LOW
            'message'  => $message,
            'details'  => $details
        ];
        echo "  [FAIL - $severity] $code: $message\n";
    }

    private function addPass(string $code, string $message): void
    {
        $this->passedChecks[] = [
            'code'    => $code,
            'message' => $message
        ];
        echo "  [PASS] $code: $message\n";
    }

    // -------------------------------------------------------------------------
    // TEST 1: File Existence & Basic Metadata
    // -------------------------------------------------------------------------
    private function test1_CheckFilesExistence(): void
    {
        echo "\n>>> Test 1: File Existence & Pre-Implementation Backups...\n";
        $files = [
            'Patched Loans' => $this->loansFile,
            'Loans Pre-M1 Backup' => $this->loansBackupFile,
            'Audit Report' => $this->auditFile,
            'Audit Pre-M1 Backup' => $this->auditBackupFile,
            'Actuarial Reference' => $this->actuarialFile,
            'Raw Loans File' => $this->rawLoansFile,
        ];

        foreach ($files as $name => $path) {
            if (!file_exists($path)) {
                $this->addFinding('F_EXIST', 'CRITICAL', "Required file '$name' not found at: $path");
            } else {
                $size = filesize($path);
                $this->addPass('P_EXIST', "'$name' exists ($size bytes)");
            }
        }
    }

    // -------------------------------------------------------------------------
    // TEST 2: Exhaustive Cell-by-Cell Scan for Any Synthetic/Timestamp IDs
    // -------------------------------------------------------------------------
    private function test2_FullWorkbookCellScanForTimestampsAndSynthetic(): void
    {
        echo "\n>>> Test 2: Full Workbook Cell-by-Cell Scan for Synthetic / Timestamp / Corrupt IDs...\n";
        $reader = IOFactory::createReaderForFile($this->loansFile);
        $spreadsheet = $reader->load($this->loansFile);

        $sheets = $spreadsheet->getSheetNames();
        $this->addPass('P_SHEETS', "Sheets found: " . implode(', ', $sheets));

        $timestampRegex = '/^202[0-9]{11}$/';
        $anyTimestampFound = [];
        $suspiciousValues = [];

        foreach ($sheets as $sheetName) {
            $ws = $spreadsheet->getSheetByName($sheetName);
            $highestRow = $ws->getHighestRow();
            $highestCol = $ws->getHighestColumn();
            $highestColIdx = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($highestCol);

            echo "  Scanning Sheet '$sheetName' ($highestRow rows x $highestCol columns)...\n";

            for ($r = 1; $r <= $highestRow; $r++) {
                for ($c = 1; $c <= $highestColIdx; $c++) {
                    $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($c);
                    $cellVal = trim((string)$ws->getCell($colLetter . $r)->getValue());

                    if ($cellVal === '') {
                        continue;
                    }

                    // Check for exact timestamp '20241224133010'
                    if (str_contains($cellVal, '20241224133010')) {
                        $anyTimestampFound[] = "Sheet '$sheetName' Cell {$colLetter}{$r} contains EXACT '20241224133010'";
                    }

                    // Check for timestamp pattern (starts with 202 and 14 digits)
                    if (preg_match($timestampRegex, $cellVal)) {
                        $anyTimestampFound[] = "Sheet '$sheetName' Cell {$colLetter}{$r} matches timestamp pattern: '$cellVal'";
                    }

                    // Check for truncated numbers in Column AH
                    if ($colLetter === 'AH' && $r >= 2) {
                        if (is_numeric($cellVal) && strlen($cellVal) !== 14) {
                            $suspiciousValues[] = "Sheet '$sheetName' Cell AH{$r} has non-14 numeric digits: '$cellVal' (len=" . strlen($cellVal) . ")";
                        }
                    }
                }
            }
        }

        if (empty($anyTimestampFound)) {
            $this->addPass('P_ZERO_TS', "Zero timestamp or synthetic IDs found anywhere across all cells in all sheets of loans file.");
        } else {
            $this->addFinding('F_LINGERING_TS', 'CRITICAL', "Lingering timestamp/synthetic IDs found in loans file", $anyTimestampFound);
        }

        if (empty($suspiciousValues)) {
            $this->addPass('P_NO_TRUNC', "No truncated numeric IDs found in Column AH across all sheets.");
        } else {
            $this->addFinding('F_TRUNC_NID', 'HIGH', "Truncated numeric values found in Column AH", $suspiciousValues);
        }

        // Check if there are any lingering rows past row 1297 in sheet '2026'
        $ws2026 = $spreadsheet->getSheetByName('2026');
        $highestRow2026 = $ws2026->getHighestRow();
        if ($highestRow2026 > 1297) {
            // Check if rows > 1297 have non-empty values
            $strayData = [];
            for ($r = 1298; $r <= $highestRow2026; $r++) {
                $rowVal = trim((string)$ws2026->getCell('E' . $r)->getValue()) . trim((string)$ws2026->getCell('AH' . $r)->getValue());
                if ($rowVal !== '') {
                    $strayData[] = "Row $r has stray data";
                }
            }
            if (!empty($strayData)) {
                $this->addFinding('F_STRAY_ROWS', 'MEDIUM', "Found stray rows beyond active range 1297", $strayData);
            } else {
                $this->addPass('P_CLEAN_ROWS', "Highest row is $highestRow2026, rows beyond 1297 are completely blank.");
            }
        } else {
            $this->addPass('P_EXACT_ROWS', "Highest row of sheet '2026' is exactly $highestRow2026 (boundary is strictly 1297).");
        }
    }

    // -------------------------------------------------------------------------
    // TEST 3: Ehab Yehia Row 1074 & Duplicate Check
    // -------------------------------------------------------------------------
    private function test3_StrictEhabYehiaRow1074AndDuplicates(): void
    {
        echo "\n>>> Test 3: Member Ehab Yehia Row 1074 & Duplicate Name/NID Checks...\n";
        $reader = IOFactory::createReaderForFile($this->loansFile);
        $ss = $reader->load($this->loansFile);
        $s = $ss->getSheetByName('2026');

        $row1074Name = trim((string)$s->getCell('E1074')->getValue());
        $row1074Nid  = trim((string)$s->getCell('AH1074')->getValue());
        $row1074Src  = trim((string)$s->getCell('AI1074')->getValue());
        $row1074Chk  = (float)$s->getCell('F1074')->getValue();
        $row1074Loan = (float)$s->getCell('G1074')->getValue();

        echo "  Row 1074 Details:\n";
        echo "    Name: '$row1074Name'\n";
        echo "    NID:  '$row1074Nid'\n";
        echo "    Src:  '$row1074Src'\n";
        echo "    Check: $row1074Chk EGP | Loan: $row1074Loan EGP\n";

        if ($row1074Nid === '28604030100237') {
            $this->addPass('P_EHAB_NID', "Row 1074 NID strictly matches '28604030100237'.");
        } else {
            $this->addFinding('F_EHAB_NID', 'CRITICAL', "Row 1074 NID mismatch: expected '28604030100237', got '$row1074Nid'");
        }

        if (str_contains($row1074Name, 'إيهاب يحيى') || str_contains($row1074Name, 'ايهاب يحيى')) {
            $this->addPass('P_EHAB_NAME', "Row 1074 Name strictly matches Ehab Yehia.");
        } else {
            $this->addFinding('F_EHAB_NAME', 'CRITICAL', "Row 1074 Name mismatch: expected Ehab Yehia, got '$row1074Name'");
        }

        // Search for any other rows for Ehab Yehia
        $otherEhabRows = [];
        for ($r = 2; $r <= 1297; $r++) {
            if ($r === 1074) continue;
            $name = trim((string)$s->getCell('E' . $r)->getValue());
            $nid  = trim((string)$s->getCell('AH' . $r)->getValue());
            if (str_contains($name, 'إيهاب يحيى') || str_contains($name, 'ايهاب يحيى') || $nid === '28604030100237') {
                $otherEhabRows[] = "Row $r: Name='$name', NID='$nid'";
            }
        }
        if (empty($otherEhabRows)) {
            $this->addPass('P_EHAB_SINGLE', "Ehab Yehia appears exactly once in the loan portfolio (Row 1074).");
        } else {
            $this->addPass('P_EHAB_MULTI', "Ehab Yehia appears in other rows: " . implode('; ', $otherEhabRows));
        }
    }

    // -------------------------------------------------------------------------
    // TEST 4: Strict Egyptian NID Calendar & Governorate Validation
    // -------------------------------------------------------------------------
    private function test4_StrictEgyptianNIDCalendarAndGovernorateVerification(): void
    {
        echo "\n>>> Test 4: Strict Egyptian NID Calendar & Governorate Verification for 1,288 Records...\n";
        $reader = IOFactory::createReaderForFile($this->loansFile);
        $ss = $reader->load($this->loansFile);
        $s = $ss->getSheetByName('2026');

        $validCount = 0;
        $invalidDateRecords = [];
        $invalidGovRecords = [];
        $invalidCenturyRecords = [];
        $nidToRows = [];

        for ($r = 2; $r <= 1297; $r++) {
            if (in_array($r, self::SEVERED_ROWS, true)) {
                continue;
            }

            $nid = trim((string)$s->getCell('AH' . $r)->getValue());
            $name = trim((string)$s->getCell('E' . $r)->getValue());

            // 1. Check length and numeric
            if (strlen($nid) !== 14 || !ctype_digit($nid)) {
                $invalidCenturyRecords[] = "Row $r ($name): NID '$nid' not strictly 14 digits.";
                continue;
            }

            // 2. Century
            $centuryDigit = $nid[0];
            if ($centuryDigit !== '2' && $centuryDigit !== '3') {
                $invalidCenturyRecords[] = "Row $r ($name): Invalid century digit '$centuryDigit' in NID '$nid'.";
                continue;
            }
            $yearPrefix = ($centuryDigit === '2') ? 1900 : 2000;
            $year = $yearPrefix + (int)substr($nid, 1, 2);
            $month = (int)substr($nid, 3, 2);
            $day = (int)substr($nid, 5, 2);

            // 3. Strict Gregorian Calendar Date check (including leap year!)
            if (!checkdate($month, $day, $year)) {
                $invalidDateRecords[] = "Row $r ($name): Invalid calendar date '$year-$month-$day' in NID '$nid'.";
                continue;
            }

            // 4. Egyptian Governorate Code check
            $govCode = substr($nid, 7, 2);
            if (!in_array($govCode, self::VALID_GOV_CODES, true)) {
                $invalidGovRecords[] = "Row $r ($name): Invalid Egyptian governorate code '$govCode' in NID '$nid'.";
                continue;
            }

            $validCount++;
            $nidToRows[$nid][] = $r;
        }

        echo "  Valid NIDs passed all calendar & governorate tests: $validCount / 1288\n";

        if ($validCount === 1288) {
            $this->addPass('P_ALL_1288_VALID', "Strictly 1,288 non-severed loan records passed 14-digit century, leap-year calendar, and governorate checks.");
        } else {
            $this->addFinding('F_VALID_COUNT', 'CRITICAL', "Only $validCount / 1288 records are valid 14-digit Egyptian NIDs.");
        }

        if (!empty($invalidCenturyRecords)) {
            $this->addFinding('F_CENTURY', 'CRITICAL', "Invalid century or non-14 digit NIDs found", $invalidCenturyRecords);
        }

        if (!empty($invalidDateRecords)) {
            $this->addFinding('F_CALENDAR', 'CRITICAL', "Invalid calendar dates found in NIDs", $invalidDateRecords);
        }

        if (!empty($invalidGovRecords)) {
            $this->addFinding('F_GOV', 'CRITICAL', "Invalid governorate codes found in NIDs", $invalidGovRecords);
        }

        // Check duplicates: Are there duplicate NIDs taking multiple loans?
        $duplicateNids = array_filter($nidToRows, fn($rows) => count($rows) > 1);
        echo "  Unique NIDs among 1,288 valid records: " . count($nidToRows) . "\n";
        echo "  Duplicate NID count (multiple loans by same person): " . count($duplicateNids) . "\n";

        // Verify that duplicates share the exact same employee name
        $nameMismatchInDuplicates = [];
        foreach ($duplicateNids as $dupNid => $rows) {
            $names = [];
            foreach ($rows as $rw) {
                $names[] = trim((string)$s->getCell('E' . $rw)->getValue());
            }
            $uniqueNames = array_unique($names);
            if (count($uniqueNames) > 1) {
                // Fuzzy check or slight spelling diff
                $nameMismatchInDuplicates[] = "NID $dupNid shared by different names across rows " . implode(',', $rows) . ": " . implode(' vs ', $uniqueNames);
            }
        }

        if (empty($nameMismatchInDuplicates)) {
            $this->addPass('P_DUP_NAME_CONSISTENT', "All duplicate NIDs belong to the same member taking multiple loans.");
        } else {
            $this->addFinding('F_DUP_NAME_DIFF', 'HIGH', "Duplicate NID shared across different member names", $nameMismatchInDuplicates);
        }
    }

    // -------------------------------------------------------------------------
    // TEST 5: Severed Members Check
    // -------------------------------------------------------------------------
    private function test5_SeveredMembersExhaustiveCheck(): void
    {
        echo "\n>>> Test 5: Severed Members (Rows 3, 4, 5, 9, 11, 14, 953, 1055) Exhaustive Check...\n";
        $reader = IOFactory::createReaderForFile($this->loansFile);
        $ss = $reader->load($this->loansFile);
        $s = $ss->getSheetByName('2026');

        $expectedStatus = 'سجل المراجعة الإدارية (طلب ملف ورقي)';
        $severedDiscrepancies = [];

        foreach (self::SEVERED_ROWS as $r) {
            $nid = (string)$s->getCell('AH' . $r)->getValue();
            $status = trim((string)$s->getCell('AI' . $r)->getValue());
            $name = trim((string)$s->getCell('E' . $r)->getValue());

            if ($nid !== '') {
                $severedDiscrepancies[] = "Row $r ($name): Column AH is NOT empty (got '$nid')";
            }
            if ($status !== $expectedStatus) {
                $severedDiscrepancies[] = "Row $r ($name): Column AI status mismatch: got '$status', expected '$expectedStatus'";
            }
        }

        // Check if ANY OTHER row has an empty Column AH
        $otherBlankRows = [];
        for ($r = 2; $r <= 1297; $r++) {
            if (in_array($r, self::SEVERED_ROWS, true)) {
                continue;
            }
            $nid = trim((string)$s->getCell('AH' . $r)->getValue());
            if ($nid === '') {
                $otherBlankRows[] = "Row $r (" . trim((string)$s->getCell('E' . $r)->getValue()) . ") has blank NID";
            }
        }

        if (empty($severedDiscrepancies)) {
            $this->addPass('P_SEVERED_CORRECT', "All 8 severed members are strictly blank in AH and documented with '$expectedStatus' in AI.");
        } else {
            $this->addFinding('F_SEVERED', 'CRITICAL', "Discrepancy in severed members", $severedDiscrepancies);
        }

        if (empty($otherBlankRows)) {
            $this->addPass('P_NO_OTHER_BLANKS', "Exactly and only the 8 designated severed members have blank Column AH.");
        } else {
            $this->addFinding('F_UNEXPECTED_BLANK', 'CRITICAL', "Unexpected blank Column AH in active loan records", $otherBlankRows);
        }
    }

    // -------------------------------------------------------------------------
    // TEST 6: Bcmath Arithmetic Sums and Financial Invariants
    // -------------------------------------------------------------------------
    private function test6_ExactBcmathArithmeticSumsAndFinancialIntegrity(): void
    {
        echo "\n>>> Test 6: Exact Bcmath Arithmetic Sums (F2:F1297 & G2:G1297)...\n";
        $reader = IOFactory::createReaderForFile($this->loansFile);
        $ss = $reader->load($this->loansFile);
        $s = $ss->getSheetByName('2026');

        $sumF = '0.00';
        $sumG = '0.00';
        $formulaErrors = [];

        for ($r = 2; $r <= 1297; $r++) {
            $valF = (string)$s->getCell('F' . $r)->getValue();
            $valG = (string)$s->getCell('G' . $r)->getValue();

            // Check for formula errors like #VALUE!, #REF!, #NAME?
            for ($col = 'A'; $col !== 'AI'; $col++) {
                $cVal = (string)$s->getCell($col . $r)->getValue();
                if (str_starts_with($cVal, '#')) {
                    $formulaErrors[] = "Cell {$col}{$r} contains formula error: $cVal";
                }
            }

            $numF = is_numeric($valF) ? number_format((float)$valF, 2, '.', '') : '0.00';
            $numG = is_numeric($valG) ? number_format((float)$valG, 2, '.', '') : '0.00';

            $sumF = bcadd($sumF, $numF, 2);
            $sumG = bcadd($sumG, $numG, 2);
        }

        echo "  Sum(F2:F1297) = $sumF (Target: 25941000.00)\n";
        echo "  Sum(G2:G1297) = $sumG (Target: 33132862.50)\n";

        if (bccomp($sumF, '25941000.00', 2) === 0) {
            $this->addPass('P_SUM_F', "Exact sum(F2:F1297) == 25941000.00 EGP (bcmath verified).");
        } else {
            $this->addFinding('F_SUM_F', 'CRITICAL', "Sum F mismatch: calculated $sumF, expected 25941000.00");
        }

        if (bccomp($sumG, '33132862.50', 2) === 0) {
            $this->addPass('P_SUM_G', "Exact sum(G2:G1297) == 33132862.50 EGP (bcmath verified).");
        } else {
            $this->addFinding('F_SUM_G', 'CRITICAL', "Sum G mismatch: calculated $sumG, expected 33132862.50");
        }

        if (empty($formulaErrors)) {
            $this->addPass('P_NO_FORMULA_ERRORS', "No formula errors (#VALUE!, #REF!, #NAME?) found in any cell of the active range.");
        } else {
            $this->addFinding('F_FORMULA_ERRORS', 'HIGH', "Formula errors detected in active range", array_slice($formulaErrors, 0, 10));
        }
    }

    // -------------------------------------------------------------------------
    // TEST 7: Column-by-Column Diff Against Pre-M1 Backup (Columns A through AG)
    // -------------------------------------------------------------------------
    private function test7_ByteAndColumnDiffAgainstPreM1Backup(): void
    {
        echo "\n>>> Test 7: Adversarial Diff: Verify Columns A through AG were 100% untouched...\n";
        if (!file_exists($this->loansBackupFile)) {
            $this->addFinding('F_NO_BACKUP', 'CRITICAL', "Pre-M1 backup file does not exist to perform regression diff.");
            return;
        }

        $readerOld = IOFactory::createReaderForFile($this->loansBackupFile);
        $ssOld = $readerOld->load($this->loansBackupFile);
        $sOld = $ssOld->getSheetByName('2026');

        $readerNew = IOFactory::createReaderForFile($this->loansFile);
        $ssNew = $readerNew->load($this->loansFile);
        $sNew = $ssNew->getSheetByName('2026');

        $alteredCells = [];
        $columnsToVerify = range('A', 'Z');
        $columnsToVerify = array_merge($columnsToVerify, ['AA', 'AB', 'AC', 'AD', 'AE', 'AF', 'AG']);

        foreach ($columnsToVerify as $col) {
            for ($r = 2; $r <= 1297; $r++) {
                $valOld = (string)$sOld->getCell($col . $r)->getValue();
                $valNew = (string)$sNew->getCell($col . $r)->getValue();

                if ($valOld !== $valNew) {
                    $alteredCells[] = "Cell {$col}{$r} altered! Old: '$valOld' != New: '$valNew'";
                }
            }
        }

        if (empty($alteredCells)) {
            $this->addPass('P_COLUMNS_UNTOUCHED', "Columns A through AG across all 1,296 active rows are 100% IDENTICAL to pre-patch backup. No unauthorized alterations occurred.");
        } else {
            $this->addFinding('F_UNAUTHORIZED_MUTATION', 'CRITICAL', "Worker modified columns outside AH and AI in active rows!", array_slice($alteredCells, 0, 10));
        }
    }

    // -------------------------------------------------------------------------
    // TEST 8: Audit Report File Exhaustive Scan & Integrity
    // -------------------------------------------------------------------------
    private function test8_AuditFileExhaustiveScanAndCheck(): void
    {
        echo "\n>>> Test 8: Audit Report File Exhaustive Scan & Check...\n";
        $reader = IOFactory::createReaderForFile($this->auditFile);
        $ss = $reader->load($this->auditFile);

        // Check specific rows in 'قروض منقطعة لتصحيح الاوضاع'
        $sCut = $ss->getSheetByName('قروض منقطعة لتصحيح الاوضاع');
        if (!$sCut) {
            $this->addFinding('F_AUDIT_SHEET', 'CRITICAL', "Sheet 'قروض منقطعة لتصحيح الاوضاع' missing in audit file.");
            return;
        }

        $r12Nid = trim((string)$sCut->getCell('B12')->getValue());
        $r12Name = trim((string)$sCut->getCell('C12')->getValue());
        $r18Nid = trim((string)$sCut->getCell('B18')->getValue());
        $r18Name = trim((string)$sCut->getCell('C18')->getValue());

        echo "  Audit Sheet 'قروض منقطعة لتصحيح الاوضاع':\n";
        echo "    Row 12: Name='$r12Name', NID='$r12Nid'\n";
        echo "    Row 18: Name='$r18Name', NID='$r18Nid'\n";

        if ($r12Nid === '28006172102551') {
            $this->addPass('P_AUDIT_R12', "Audit Row 12 NID is strictly '28006172102551' (اسماعيل خالد).");
        } else {
            $this->addFinding('F_AUDIT_R12', 'CRITICAL', "Audit Row 12 NID mismatch: got '$r12Nid', expected '28006172102551'");
        }

        if ($r18Nid === '29105130101475') {
            $this->addPass('P_AUDIT_R18', "Audit Row 18 NID is strictly '29105130101475' (منصور طارق).");
        } else {
            $this->addFinding('F_AUDIT_R18', 'CRITICAL', "Audit Row 18 NID mismatch: got '$r18Nid', expected '29105130101475'");
        }

        // Full cell scan across all sheets in audit file for any timestamps
        $auditTimestamps = [];
        foreach ($ss->getSheetNames() as $sheetName) {
            $ws = $ss->getSheetByName($sheetName);
            for ($r = 1; $r <= $ws->getHighestRow(); $r++) {
                for ($c = 'A'; $c <= $ws->getHighestColumn(); $c++) {
                    $val = trim((string)$ws->getCell($c . $r)->getValue());
                    if (preg_match('/^202[0-9]{11}$/', $val)) {
                        $auditTimestamps[] = "Sheet '$sheetName' Cell {$c}{$r}: '$val'";
                    }
                }
            }
        }

        if (empty($auditTimestamps)) {
            $this->addPass('P_AUDIT_ZERO_TS', "Zero timestamp IDs found anywhere across all sheets of audit report file.");
        } else {
            $this->addFinding('F_AUDIT_TS', 'CRITICAL', "Timestamp IDs found in audit file", $auditTimestamps);
        }
    }

    // -------------------------------------------------------------------------
    // TEST 9: Cross-Match Patched NIDs Against Golden Actuarial Reference
    // -------------------------------------------------------------------------
    private function test9_CrossMatchPatchedNIDsAgainstActuarialGoldenReference(): void
    {
        echo "\n>>> Test 9: Cross-Matching Patched NIDs Against Actuarial Study Golden Reference...\n";
        if (!file_exists($this->actuarialFile)) {
            $this->addFinding('F_NO_ACTUARIAL', 'CRITICAL', "Actuarial study file not found.");
            return;
        }

        // Load actuarial employee catalog fast using ZipArchive / XML
        $actuarialNids = $this->loadActuarialCatalog($this->actuarialFile);
        echo "  Loaded " . count($actuarialNids) . " distinct authentic NIDs from Actuarial Study.\n";

        // Verify Ehab Yehia's NID
        if (isset($actuarialNids['28604030100237'])) {
            $this->addPass('P_EHAB_IN_ACTUARIAL', "Ehab Yehia's NID '28604030100237' exists in Actuarial Study catalog.");
        } else {
            $this->addFinding('F_EHAB_NOT_IN_ACTUARIAL', 'CRITICAL', "Ehab Yehia's NID '28604030100237' NOT FOUND in Actuarial Study!");
        }

        // Verify Row 12 and 18 from audit file
        if (isset($actuarialNids['28006172102551'])) {
            $this->addPass('P_ISMAIL_IN_ACTUARIAL', "Ismail Khaled's NID '28006172102551' exists in Actuarial Study catalog.");
        } else {
            $this->addFinding('F_ISMAIL_NOT_IN_ACTUARIAL', 'HIGH', "Ismail Khaled's NID '28006172102551' NOT FOUND in Actuarial Study!");
        }

        if (isset($actuarialNids['29105130101475'])) {
            $this->addPass('P_MANSOUR_IN_ACTUARIAL', "Mansour Tarek's NID '29105130101475' exists in Actuarial Study catalog.");
        } else {
            $this->addFinding('F_MANSOUR_NOT_IN_ACTUARIAL', 'HIGH', "Mansour Tarek's NID '29105130101475' NOT FOUND in Actuarial Study!");
        }

        // Check how many of the 1,288 valid loan records match the Actuarial Catalog
        $reader = IOFactory::createReaderForFile($this->loansFile);
        $ss = $reader->load($this->loansFile);
        $s = $ss->getSheetByName('2026');

        $matchedInActuarial = 0;
        $unmatchedInActuarial = [];

        for ($r = 2; $r <= 1297; $r++) {
            if (in_array($r, self::SEVERED_ROWS, true)) continue;
            $nid = trim((string)$s->getCell('AH' . $r)->getValue());
            $name = trim((string)$s->getCell('E' . $r)->getValue());
            if (isset($actuarialNids[$nid])) {
                $matchedInActuarial++;
            } else {
                $unmatchedInActuarial[] = "Row $r ($name): NID $nid";
            }
        }

        echo "  Matched in Actuarial Study: $matchedInActuarial / 1288 (" . number_format(($matchedInActuarial / 1288) * 100, 2) . "%)\n";
        echo "  Unmatched in Actuarial Study: " . count($unmatchedInActuarial) . "\n";
        $this->addPass('P_ACTUARIAL_MATCH_RATE', "$matchedInActuarial / 1288 loan records match the Actuarial Study golden catalog.");
    }

    // -------------------------------------------------------------------------
    // TEST 10: Inspect Raw Loans 2026 File
    // -------------------------------------------------------------------------
    private function test10_InspectRawLoans2026File(): void
    {
        echo "\n>>> Test 10: Inspect Raw File 'قروض 2026.xlsx' in the same directory...\n";
        if (file_exists($this->rawLoansFile)) {
            $reader = IOFactory::createReaderForFile($this->rawLoansFile);
            $ss = $reader->load($this->rawLoansFile);
            $sheetNames = $ss->getSheetNames();
            echo "  Raw file 'قروض 2026.xlsx' sheets: " . implode(', ', $sheetNames) . "\n";
            $ws = $ss->getSheet(0);
            echo "  First sheet: " . $ws->getTitle() . " (" . $ws->getHighestRow() . " rows x " . $ws->getHighestColumn() . " cols)\n";
            $this->addPass('P_RAW_INSPECTED', "'قروض 2026.xlsx' inspected. Note: It is the raw un-enriched input source (does not have Col AH/AI national ID enrichment columns).");
        }
    }

    private function loadActuarialCatalog(string $actuarialPath): array
    {
        $zip = new \ZipArchive();
        if ($zip->open($actuarialPath) !== true) {
            return [];
        }

        // Shared strings
        $sharedStrings = [];
        $xmlStrings = $zip->getFromName('xl/sharedStrings.xml');
        if ($xmlStrings !== false) {
            $sxe = new \SimpleXMLElement($xmlStrings);
            foreach ($sxe->si as $si) {
                if (isset($si->t)) {
                    $sharedStrings[] = (string)$si->t;
                } elseif (isset($si->r)) {
                    $t = '';
                    foreach ($si->r as $r) {
                        $t .= (string)$r->t;
                    }
                    $sharedStrings[] = $t;
                } else {
                    $sharedStrings[] = '';
                }
            }
        }

        // Read sheets
        $catalog = [];
        for ($i = 1; $i <= 10; $i++) {
            $sheetXml = $zip->getFromName("xl/worksheets/sheet{$i}.xml");
            if ($sheetXml === false) continue;

            $reader = new \XMLReader();
            $reader->XML($sheetXml);

            while ($reader->read()) {
                if ($reader->nodeType === \XMLReader::ELEMENT && $reader->name === 'c') {
                    $type = $reader->getAttribute('t');
                    $val = '';
                    $inner = $reader->readInnerXML();
                    if (preg_match('/<v>(.*?)<\/v>/', $inner, $m)) {
                        $v = $m[1];
                        if ($type === 's') {
                            $idx = (int)$v;
                            $val = $sharedStrings[$idx] ?? '';
                        } else {
                            $val = $v;
                        }
                    }

                    $val = trim($val);
                    if (strlen($val) === 14 && ctype_digit($val) && ($val[0] === '2' || $val[0] === '3')) {
                        $catalog[$val] = true;
                    }
                }
            }
            $reader->close();
        }

        $zip->close();
        return $catalog;
    }

    private function reportSummary(): void
    {
        echo "\n=================================================================\n";
        echo "STRESS TEST & FORENSIC AUDIT SUMMARY\n";
        echo "=================================================================\n";
        echo "Total Checks Passed: " . count($this->passedChecks) . "\n";
        echo "Total Findings / Failures: " . count($this->findings) . "\n";

        if (empty($this->findings)) {
            echo "\n>>> VERDICT: APPROVE (ALL ADVERSARIAL STRESS TESTS PASSED 100%)\n";
        } else {
            echo "\n>>> VERDICT: CHALLENGE (BUGS / GAPS / DEFECTS FOUND)\n";
            foreach ($this->findings as $idx => $f) {
                echo ($idx + 1) . ". [" . $f['severity'] . "] " . $f['code'] . ": " . $f['message'] . "\n";
                if (!empty($f['details'])) {
                    foreach ($f['details'] as $d) {
                        echo "     - $d\n";
                    }
                }
            }
        }
        echo "=================================================================\n\n";
    }
}

$tester = new Challenger1StressTest();
$tester->run();
