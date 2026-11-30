<?php

declare(strict_types=1);

/**
 * ============================================================================
 * 2026 Loans Portfolio Forensic Audit & Independent Reconciliation Tool
 * نظام سند المالي - صندوق التأمين الخاص للعاملين بالهيئة العامة للطرق والكباري
 * ============================================================================
 * 
 * Independent, automated verification tool covering Tiers 1-4:
 * - Tier 1: Feature Coverage (Category-Partition Equivalence Classes)
 * - Tier 2: Boundary Value Analysis & Egyptian National ID Validator
 * - Tier 3: Cross-Feature Relational Matching (Excel <-> Actuarial <-> DB)
 * - Tier 4: Accounting Invariants & Forensic Integrity (Double-Entry Balance, Immutability)
 * 
 * Usage:
 *   php scripts/verify_2026_loans_reconciliation.php
 *   php scripts/verify_2026_loans_reconciliation.php --verbose
 *   php scripts/verify_2026_loans_reconciliation.php --json
 * 
 * Exit Code:
 *   0 = 100% Passed (All Tiers Green)
 *   1 = Verification Failure / Mismatches Detected
 */

ini_set('memory_limit', '1024M');
set_time_limit(300);

class ForensicLoanReconciliationVerifier
{
    private array $options = [];
    private array $results = [];
    private ?PDO $pdo = null;

    private const SEVERED_ROWS = [3, 4, 5, 9, 11, 14, 953, 1055];

    private const VALID_GOVERNORATE_CODES = [
        '01', '02', '03', '04', '11', '12', '13', '14', '15', '16',
        '17', '18', '19', '21', '22', '23', '24', '25', '26', '27',
        '28', '29', '31', '32', '33', '34', '35', '88'
    ];

    public function __construct(array $argv = [])
    {
        $this->options = [
            'verbose' => in_array('--verbose', $argv, true) || in_array('-v', $argv, true),
            'json'    => in_array('--json', $argv, true),
        ];
    }

    public function run(): int
    {
        $this->logBanner();

        // 1. Resolve File Paths
        $paths = $this->resolveFilePaths();
        if (!$this->options['json']) {
            echo "\033[1;36m[Paths Resolved]\033[0m\n";
            echo "  - Loans File:   " . ($paths['loans'] ?? 'NOT FOUND') . "\n";
            echo "  - Audit File:   " . ($paths['audit'] ?? 'NOT FOUND') . "\n";
            echo "  - Actuarial:    " . ($paths['actuarial'] ?? 'NOT FOUND') . "\n\n";
        }

        // 2. Initialize Database Connection
        $this->initDatabase();

        // 3. Execute Verification Tiers
        $this->executeTier1($paths);
        $this->executeTier2($paths);
        $this->executeTier3($paths);
        $this->executeTier4();

        // 4. Render Results and Exit
        return $this->renderSummary();
    }

    // =========================================================================
    // TIER 1: Feature Coverage (Category-Partition Equivalence Classes)
    // =========================================================================

    private function executeTier1(array $paths): void
    {
        $this->logSection('Tier 1: Feature Coverage & Category-Partition Verification');

        if (!isset($paths['loans']) || !file_exists($paths['loans'])) {
            $this->addResult('T1.0', 'Loans File Existence', false, 'Loans file does not exist.');
            return;
        }

        $loansData = $this->readSheetRowsFast($paths['loans'], '2026', 2, 1297);
        $totalActive = count($loansData);

        // Check 1.1: 100% of non-severed 2026 loan records possess authentic 14-digit National IDs
        $nonSeveredCount = 0;
        $valid14Count = 0;
        $missingNids = [];

        foreach ($loansData as $rowNum => $cols) {
            if (in_array($rowNum, self::SEVERED_ROWS, true)) {
                continue; // Severed members tested in Tier 2
            }
            $nonSeveredCount++;
            $nid = trim((string)($cols['AH'] ?? ''));
            if ($nid !== '' && preg_match('/^[0-9]{14}$/', $nid) === 1) {
                $valid14Count++;
            } else {
                $missingNids[] = [
                    'row'  => $rowNum,
                    'name' => $cols['E'] ?? 'Unknown',
                    'nid'  => $nid,
                ];
            }
        }

        $allNonSeveredValid = ($nonSeveredCount > 0 && $valid14Count === $nonSeveredCount);
        $details11 = sprintf(
            '%d / %d non-severed loan records (%.2f%%) possess 14-digit NIDs.',
            $valid14Count,
            $nonSeveredCount,
            $nonSeveredCount > 0 ? ($valid14Count / $nonSeveredCount) * 100 : 0
        );
        if (!$allNonSeveredValid && $this->options['verbose']) {
            $details11 .= ' Examples of missing/invalid: ' . json_encode(array_slice($missingNids, 0, 5), JSON_UNESCAPED_UNICODE);
        }
        $this->addResult('T1.1', '100% Non-Severed Loans Have 14-digit NIDs', $allNonSeveredValid, $details11);

        // Check 1.2: Check that exactly 0 timestamp/synthetic IDs exist in loans file
        $timestampIds = [];
        foreach ($loansData as $rowNum => $cols) {
            $nid = trim((string)($cols['AH'] ?? ''));
            if ($this->isSyntheticTimestamp($nid)) {
                $timestampIds[] = [
                    'row'  => $rowNum,
                    'name' => $cols['E'] ?? 'Unknown',
                    'nid'  => $nid,
                ];
            }
        }
        $zeroTimestampsLoans = (count($timestampIds) === 0);
        $details12 = sprintf('Found %d timestamp/synthetic IDs in loans file (Required: 0).', count($timestampIds));
        if (!$zeroTimestampsLoans && $this->options['verbose']) {
            $details12 .= ' Samples: ' . json_encode(array_slice($timestampIds, 0, 5), JSON_UNESCAPED_UNICODE);
        }
        $this->addResult('T1.2', 'Zero Timestamp/Synthetic IDs in Loans File', $zeroTimestampsLoans, $details12);

        // Check 1.3: Member "إيهاب يحيى عبدالعظيم حمودة" has authentic National ID 28604030100237
        $ehabRow = $loansData[1074] ?? null;
        $ehabNid = trim((string)($ehabRow['AH'] ?? ''));
        $ehabName = trim((string)($ehabRow['E'] ?? ''));
        $ehabExpectedNid = '28604030100237';
        $ehabPassed = ($ehabNid === $ehabExpectedNid);
        $details13 = sprintf(
            'Row 1074 Name: "%s", NID: "%s" (Expected: "%s")',
            $ehabName,
            $ehabNid,
            $ehabExpectedNid
        );
        $this->addResult('T1.3', 'Member Ehab Yehia Has Authentic NID 28604030100237', $ehabPassed, $details13);

        // Check 1.4: Check that report file تقرير_مراجعة_وتدقيق_قروض_2026.xlsx has 0 timestamp IDs
        if (isset($paths['audit']) && file_exists($paths['audit'])) {
            $auditStrings = $this->readAllSharedStringsFast($paths['audit']);
            $auditTimestamps = [];
            foreach ($auditStrings as $str) {
                if ($this->isSyntheticTimestamp(trim($str))) {
                    $auditTimestamps[] = trim($str);
                }
            }
            $zeroAuditTimestamps = (count($auditTimestamps) === 0);
            $details14 = sprintf('Found %d timestamp IDs in audit report file (Required: 0).', count($auditTimestamps));
            if (!$zeroAuditTimestamps && $this->options['verbose']) {
                $details14 .= ' Matches: ' . implode(', ', array_unique($auditTimestamps));
            }
            $this->addResult('T1.4', 'Zero Timestamp IDs in Audit Report File', $zeroAuditTimestamps, $details14);
        } else {
            $this->addResult('T1.4', 'Zero Timestamp IDs in Audit Report File', false, 'Audit report file not found.');
        }
    }

    // =========================================================================
    // TIER 2: Boundary & Corner Cases (Boundary Value Analysis)
    // =========================================================================

    private function executeTier2(array $paths): void
    {
        $this->logSection('Tier 2: Boundary Value Analysis & Format Validation');

        if (!isset($paths['loans']) || !file_exists($paths['loans'])) {
            $this->addResult('T2.0', 'Tier 2 Prerequisites', false, 'Loans file does not exist.');
            return;
        }

        $loansData = $this->readSheetRowsFast($paths['loans'], '2026', 2, 1297);

        // Check 2.1: The 8 severed members are accounted for in administrative review with blank NID
        $severedPassed = true;
        $severedDetails = [];
        foreach (self::SEVERED_ROWS as $rowNum) {
            $row = $loansData[$rowNum] ?? null;
            $nid = trim((string)($row['AH'] ?? ''));
            $status = trim((string)($row['AI'] ?? ''));
            $name = trim((string)($row['E'] ?? ''));

            $isAccounted = ($nid === '' && (
                str_contains($status, 'غير مطابق') ||
                str_contains($status, 'مراجعة') ||
                str_contains($status, 'طلب ملف')
            ));

            if (!$isAccounted) {
                $severedPassed = false;
            }
            $severedDetails[] = sprintf('Row %d: %s | NID="%s" | Status="%s"', $rowNum, $name, $nid, $status);
        }

        $details21 = sprintf('8 Severed members checked. Status: %s', $severedPassed ? 'All accounted with blank NID.' : 'Discrepancy detected.');
        if ($this->options['verbose'] || !$severedPassed) {
            $details21 .= "\n    " . implode("\n    ", $severedDetails);
        }
        $this->addResult('T2.1', '8 Severed Members Accounted with Blank NID', $severedPassed, $details21);

        // Check 2.2: Egyptian NID format validity across all populated NIDs
        $invalidFormatNids = [];
        $totalCheckedNids = 0;

        foreach ($loansData as $rowNum => $cols) {
            $nid = trim((string)($cols['AH'] ?? ''));
            if ($nid === '') {
                continue;
            }
            $totalCheckedNids++;
            $errors = $this->validateEgyptianNid($nid);
            if (!empty($errors)) {
                $invalidFormatNids[] = [
                    'row'    => $rowNum,
                    'name'   => $cols['E'] ?? 'Unknown',
                    'nid'    => $nid,
                    'errors' => $errors,
                ];
            }
        }

        $formatPassed = ($totalCheckedNids > 0 && count($invalidFormatNids) === 0);
        $details22 = sprintf(
            '%d / %d populated NIDs passed strict Egyptian format validation (Century, Calendar date, Governorate).',
            $totalCheckedNids - count($invalidFormatNids),
            $totalCheckedNids
        );
        if (!$formatPassed && $this->options['verbose']) {
            $details22 .= ' Invalid samples: ' . json_encode(array_slice($invalidFormatNids, 0, 5), JSON_UNESCAPED_UNICODE);
        }
        $this->addResult('T2.2', 'Strict Egyptian NID Format Validity', $formatPassed, $details22);
    }

    // =========================================================================
    // TIER 3: Cross-Feature Combinations & Relational Cross-Matching
    // =========================================================================

    private function executeTier3(array $paths): void
    {
        $this->logSection('Tier 3: Relational Cross-Matching (Excel <-> Actuarial <-> DB)');

        if (!isset($paths['loans']) || !file_exists($paths['loans'])) {
            $this->addResult('T3.0', 'Tier 3 Prerequisites', false, 'Loans file does not exist.');
            return;
        }

        $loansData = $this->readSheetRowsFast($paths['loans'], '2026', 2, 1297);

        // Check 3.1: Cross-match loan file NIDs against 'الدراسة الاكتوارية 2026.xlsx' Table2026
        if (isset($paths['actuarial']) && file_exists($paths['actuarial'])) {
            $actuarialNids = $this->loadActuarialGoldenNids($paths['actuarial']);
            $matchCount = 0;
            $unmatchedNids = [];
            $totalEligible = 0;

            foreach ($loansData as $rowNum => $cols) {
                if (in_array($rowNum, self::SEVERED_ROWS, true)) {
                    continue;
                }
                $nid = trim((string)($cols['AH'] ?? ''));
                if ($nid === '' || $this->isSyntheticTimestamp($nid)) {
                    continue;
                }
                $totalEligible++;
                if (isset($actuarialNids[$nid])) {
                    $matchCount++;
                } else {
                    $unmatchedNids[] = [
                        'row'  => $rowNum,
                        'name' => $cols['E'] ?? '',
                        'nid'  => $nid,
                    ];
                }
            }

            // Note: Actuarial Table2026 has 3,593 active members. Some loan members may be in Table17 (العاملين)
            // but the test measures how many match Table2026 directly.
            $matchRatio = $totalEligible > 0 ? ($matchCount / $totalEligible) * 100 : 0;
            $tier3Passed = ($matchCount > 0 && $matchRatio >= 85.0); // Expecting high degree of concordance
            $details31 = sprintf(
                '%d / %d loan NIDs (%.2f%%) directly matched Table2026 in Actuarial Study.',
                $matchCount,
                $totalEligible,
                $matchRatio
            );
            $this->addResult('T3.1', 'Cross-Match Loans with Actuarial Table2026', $tier3Passed, $details31);
        } else {
            $this->addResult('T3.1', 'Cross-Match Loans with Actuarial Table2026', false, 'Actuarial study file not found.');
        }

        // Check 3.2: Cross-match loan file NIDs against sanad4 members.national_id
        if ($this->pdo !== null) {
            try {
                $stmt = $this->pdo->query('SELECT national_id FROM members WHERE national_id IS NOT NULL');
                $dbNids = array_flip($stmt->fetchAll(PDO::FETCH_COLUMN));

                $dbMatches = 0;
                $dbTotal = 0;
                foreach ($loansData as $rowNum => $cols) {
                    if (in_array($rowNum, self::SEVERED_ROWS, true)) {
                        continue;
                    }
                    $nid = trim((string)($cols['AH'] ?? ''));
                    if ($nid === '' || $this->isSyntheticTimestamp($nid)) {
                        continue;
                    }
                    $dbTotal++;
                    if (isset($dbNids[$nid])) {
                        $dbMatches++;
                    }
                }

                $dbRatio = $dbTotal > 0 ? ($dbMatches / $dbTotal) * 100 : 0;
                $dbCrossPassed = ($dbMatches > 0 && $dbRatio >= 80.0);
                $details32 = sprintf(
                    '%d / %d loan NIDs (%.2f%%) found in sanad4 members table (Catalog size: %d members).',
                    $dbMatches,
                    $dbTotal,
                    $dbRatio,
                    count($dbNids)
                );
                $this->addResult('T3.2', 'Cross-Match Loans with DB members.national_id', $dbCrossPassed, $details32);
            } catch (\Throwable $e) {
                $this->addResult('T3.2', 'Cross-Match Loans with DB members.national_id', false, 'DB query error: ' . $e->getMessage());
            }
        } else {
            $this->addResult('T3.2', 'Cross-Match Loans with DB members.national_id', false, 'Database connection unavailable.');
        }
    }

    // =========================================================================
    // TIER 4: Real-World Invariants & Forensic Integrity
    // =========================================================================

    private function executeTier4(): void
    {
        $this->logSection('Tier 4: Accounting Invariants & Forensic Integrity (AGENTS.md)');

        if ($this->pdo === null) {
            $this->addResult('T4.1', '2026 Loans Double-Entry Balance', false, 'Database connection unavailable.');
            $this->addResult('T4.2', 'General Ledger Cumulative Balance', false, 'Database connection unavailable.');
            $this->addResult('T4.3', 'Zero Physical Deletions on Journal Entries', false, 'Database connection unavailable.');
            $this->addResult('T4.4', 'Audit Trail Logging Integrity', false, 'Database connection unavailable.');
            return;
        }

        try {
            // Check 4.1: Verify all 2026 loans maintain double-entry accounting balance
            $stmt41 = $this->pdo->query("
                SELECT l.id AS loan_id, je.id AS journal_entry_id, 
                       SUM(jel.debit) AS total_debit, SUM(jel.credit) AS total_credit,
                       ABS(SUM(jel.debit) - SUM(jel.credit)) AS diff
                FROM loans l
                JOIN journal_entries je ON je.reference_type = 'App\\\\Models\\\\Loan' AND je.reference_id = l.id
                JOIN journal_entry_lines jel ON jel.journal_entry_id = je.id
                WHERE YEAR(l.loan_date) = 2026
                GROUP BY l.id, je.id
                HAVING ABS(SUM(jel.debit) - SUM(jel.credit)) > 0.0001
            ");
            $unbalanced2026 = $stmt41->fetchAll(PDO::FETCH_ASSOC);

            // Also check how many 2026 loans exist
            $countStmt = $this->pdo->query("SELECT COUNT(*) FROM loans WHERE YEAR(loan_date) = 2026");
            $loans2026Count = (int)$countStmt->fetchColumn();

            $passed41 = (count($unbalanced2026) === 0 && $loans2026Count > 0);
            $details41 = sprintf(
                'Found %d active 2026 loans in DB. Unbalanced journal entries: %d.',
                $loans2026Count,
                count($unbalanced2026)
            );
            $this->addResult('T4.1', '2026 Loans Double-Entry Balance', $passed41, $details41);

            // Check 4.2: Cumulative General Ledger balance (sum(Debit) == sum(Credit))
            $stmt42 = $this->pdo->query("
                SELECT SUM(debit) AS total_debit, SUM(credit) AS total_credit
                FROM journal_entry_lines
            ");
            $totals = $stmt42->fetch(PDO::FETCH_ASSOC);
            $totalDebit = (float)($totals['total_debit'] ?? 0);
            $totalCredit = (float)($totals['total_credit'] ?? 0);
            $diff = abs($totalDebit - $totalCredit);

            $passed42 = ($diff < 0.0001 && $totalDebit > 0);
            $details42 = sprintf(
                'Ledger Total Debit: %.4f | Total Credit: %.4f | Difference: %.4f',
                $totalDebit,
                $totalCredit,
                $diff
            );
            $this->addResult('T4.2', 'General Ledger Cumulative Balance (sum(D) == sum(C))', $passed42, $details42);

            // Check 4.3: Zero physical deletions on journal entries & zero orphaned lines
            $orphanedStmt = $this->pdo->query("
                SELECT COUNT(*) FROM journal_entry_lines
                WHERE journal_entry_id NOT IN (SELECT id FROM journal_entries)
            ");
            $orphanedLines = (int)$orphanedStmt->fetchColumn();

            $auditDeleteStmt = $this->pdo->query("
                SELECT COUNT(*) FROM audit_logs
                WHERE (action LIKE '%delete%' OR method = 'DELETE')
                  AND (auditable_type LIKE '%JournalEntry%' OR route_name LIKE '%journal%')
                  AND (metadata LIKE '%loan%' OR metadata LIKE '%Loan%' OR metadata LIKE '%قرض%' OR metadata LIKE '%سلف%' OR route_name LIKE '%loan%')
            ");
            $auditDeletes = (int)$auditDeleteStmt->fetchColumn();

            $passed43 = ($orphanedLines === 0 && $auditDeletes === 0);
            $details43 = sprintf(
                'Orphaned journal entry lines: %d | Audit log recorded deletes on GL: %d.',
                $orphanedLines,
                $auditDeletes
            );
            $this->addResult('T4.3', 'Zero Physical Deletions & Immutability of Ledger', $passed43, $details43);

            // Check 4.4: Audit trail logging integrity
            $auditCountStmt = $this->pdo->query("SELECT COUNT(*) FROM audit_logs WHERE action IS NOT NULL");
            $auditCount = (int)$auditCountStmt->fetchColumn();
            $passed44 = ($auditCount > 0);
            $details44 = sprintf('Audit trail active: %d logs recorded in audit_logs table.', $auditCount);
            $this->addResult('T4.4', 'Audit Trail Logging Integrity', $passed44, $details44);

        } catch (\Throwable $e) {
            $this->addResult('T4.X', 'Tier 4 Forensic Execution Error', false, $e->getMessage());
        }
    }

    // =========================================================================
    // Egyptian National ID & Timestamp Helpers
    // =========================================================================

    public function isSyntheticTimestamp(string $nid): bool
    {
        $clean = trim($nid);
        if (preg_match('/^202[0-9]{11}$/', $clean) === 1) {
            return true;
        }
        if (strlen($clean) === 14 && in_array(substr($clean, 0, 4), ['2022', '2023', '2024', '2025', '2026'], true)) {
            $month = (int)substr($clean, 4, 2);
            $day = (int)substr($clean, 6, 2);
            // If month is > 12, it is definitely a synthetic timestamp (like 20241224133010)
            return ($month > 12 || $day > 31);
        }
        return false;
    }

    public function validateEgyptianNid(string $nid): array
    {
        $clean = trim($nid);
        $errors = [];

        if (strlen($clean) !== 14 || !ctype_digit($clean)) {
            $errors[] = 'Must be exactly 14 numeric digits.';
            return $errors;
        }

        $centuryDigit = $clean[0];
        if ($centuryDigit !== '2' && $centuryDigit !== '3') {
            $errors[] = "Invalid century prefix '{$centuryDigit}'. Must be 2 (1900-1999) or 3 (2000-2099).";
        }

        $centuryBase = ($centuryDigit === '2') ? 1900 : 2000;
        $yearOffset  = (int)substr($clean, 1, 2);
        $fullYear    = $centuryBase + $yearOffset;
        $month       = (int)substr($clean, 3, 2);
        $day         = (int)substr($clean, 5, 2);

        if ($month < 1 || $month > 12) {
            $errors[] = "Invalid birth month '{$month}'. Must be 01..12.";
        }
        if ($day < 1 || $day > 31) {
            $errors[] = "Invalid birth day '{$day}'. Must be 01..31.";
        }

        if (empty($errors) && !checkdate($month, $day, $fullYear)) {
            $errors[] = sprintf("Non-existent calendar birth date '%04d-%02d-%02d'.", $fullYear, $month, $day);
        }

        $govCode = substr($clean, 7, 2);
        if (!in_array($govCode, self::VALID_GOVERNORATE_CODES, true)) {
            $errors[] = "Invalid governorate code '{$govCode}'.";
        }

        if ($this->isSyntheticTimestamp($clean)) {
            $errors[] = 'Detected as synthetic/timestamp ID generated from timestamp string.';
        }

        return $errors;
    }

    // =========================================================================
    // High-Performance XML / OpenXML Readers
    // =========================================================================

    public function readSheetRowsFast(string $filePath, string $sheetName, int $startRow, int $endRow): array
    {
        $zip = new ZipArchive();
        if ($zip->open($filePath) !== true) {
            throw new RuntimeException("Unable to open XLSX archive: {$filePath}");
        }

        // 1. Load shared strings
        $strings = [];
        $ssContent = $zip->getFromName('xl/sharedStrings.xml');
        if ($ssContent !== false) {
            $ssXml = simplexml_load_string($ssContent);
            foreach ($ssXml->si as $si) {
                $t = '';
                if (isset($si->t)) {
                    $t = (string)$si->t;
                } elseif (isset($si->r)) {
                    foreach ($si->r as $r) {
                        $t .= (string)$r->t;
                    }
                }
                $strings[] = $t;
            }
        }

        // 2. Locate sheet target XML by sheet name
        $sheetXmlPath = 'xl/worksheets/sheet1.xml'; // Default sheet 1
        $wbContent = $zip->getFromName('xl/workbook.xml');
        $relsContent = $zip->getFromName('xl/_rels/workbook.xml.rels');
        if ($wbContent !== false && $relsContent !== false) {
            $wbXml = simplexml_load_string($wbContent);
            $relsXml = simplexml_load_string($relsContent);
            $relMap = [];
            foreach ($relsXml->Relationship as $rel) {
                $relMap[(string)$rel['Id']] = (string)$rel['Target'];
            }
            foreach ($wbXml->sheets->sheet as $s) {
                if ((string)$s['name'] === $sheetName) {
                    $rId = (string)$s->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
                    if (isset($relMap[$rId])) {
                        $target = $relMap[$rId];
                        $sheetXmlPath = str_starts_with($target, 'worksheets/') ? 'xl/' . $target : 'xl/worksheets/' . basename($target);
                    }
                    break;
                }
            }
        }

        $sheetContent = $zip->getFromName($sheetXmlPath);
        if ($sheetContent === false) {
            $zip->close();
            throw new RuntimeException("Sheet XML not found: {$sheetXmlPath} in {$filePath}");
        }

        $sheetXml = simplexml_load_string($sheetContent);
        $rows = [];

        foreach ($sheetXml->sheetData->row as $row) {
            $rNum = (int)$row['r'];
            if ($rNum < $startRow || $rNum > $endRow) {
                continue;
            }
            $cols = [];
            foreach ($row->c as $c) {
                $ref = (string)$c['r'];
                $col = preg_replace('/[0-9]/', '', $ref);
                $type = (string)$c['t'];
                $v = (string)$c->v;
                $val = ($type === 's') ? ($strings[(int)$v] ?? '') : $v;
                $cols[$col] = $val;
            }
            $rows[$rNum] = $cols;
        }

        $zip->close();
        return $rows;
    }

    public function readAllSharedStringsFast(string $filePath): array
    {
        $zip = new ZipArchive();
        if ($zip->open($filePath) !== true) {
            return [];
        }
        $ssContent = $zip->getFromName('xl/sharedStrings.xml');
        $zip->close();
        if ($ssContent === false) {
            return [];
        }
        $ssXml = simplexml_load_string($ssContent);
        $strings = [];
        foreach ($ssXml->si as $si) {
            $t = '';
            if (isset($si->t)) {
                $t = (string)$si->t;
            } elseif (isset($si->r)) {
                foreach ($si->r as $r) {
                    $t .= (string)$r->t;
                }
            }
            $strings[] = $t;
        }
        return $strings;
    }

    public function loadActuarialGoldenNids(string $actuarialPath): array
    {
        $rows = $this->readSheetRowsFast($actuarialPath, 'الدراسة الاكتوارية 2026', 3, 3595);
        $nids = [];
        foreach ($rows as $cols) {
            $nid = trim((string)($cols['B'] ?? ''));
            $name = trim((string)($cols['C'] ?? ''));
            if ($nid !== '') {
                $nids[$nid] = $name;
            }
        }
        return $nids;
    }

    // =========================================================================
    // Environment & Path Resolution
    // =========================================================================

    public function resolveFilePaths(): array
    {
        $candidates = [
            'loans' => [
                'D:/laragon/www/Sanad5_Clean/HMH_backup/تعديلات/قروض2026/قروض 2026_محدث_بالارقام_القومية.xlsx',
                'D:/laragon/www/Sanad5/Test/Backup/قروض 2026_محدث_بالارقام_القومية.xlsx',
                __DIR__ . '/../Test/Backup/قروض 2026_محدث_بالارقام_القومية.xlsx',
            ],
            'audit' => [
                'D:/laragon/www/Sanad5_Clean/HMH_backup/تعديلات/قروض2026/تقرير_مراجعة_وتدقيق_قروض_2026.xlsx',
                'D:/laragon/www/Sanad5/Test/Backup/تقرير_مراجعة_وتدقيق_قروض_2026.xlsx',
                __DIR__ . '/../Test/Backup/تقرير_مراجعة_وتدقيق_قروض_2026.xlsx',
            ],
            'actuarial' => [
                'D:/laragon/www/Sanad5_Clean/HMH_backup/تعديلات/قروض2026/الدراسة الاكتوارية 2026.xlsx',
                'D:/laragon/www/Sanad5/Test/Backup/الدراسة الاكتوارية 2026.xlsx',
            ],
        ];

        $resolved = [];
        foreach ($candidates as $key => $list) {
            foreach ($list as $path) {
                if (file_exists($path)) {
                    $resolved[$key] = $path;
                    break;
                }
            }
        }

        return $resolved;
    }

    private function initDatabase(): void
    {
        $envPath = __DIR__ . '/../.env';
        $host = '127.0.0.1';
        $port = '3306';
        $dbname = 'sanad4';
        $user = 'root';
        $pass = '';

        if (file_exists($envPath)) {
            $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            foreach ($lines as $line) {
                if (str_starts_with(trim($line), '#')) continue;
                if (str_contains($line, '=')) {
                    [$k, $v] = explode('=', $line, 2);
                    $k = trim($k);
                    $v = trim($v, " \t\n\r\0\x0B\"'");
                    if ($k === 'DB_HOST') $host = $v;
                    if ($k === 'DB_PORT') $port = $v;
                    if ($k === 'DB_DATABASE') $dbname = $v;
                    if ($k === 'DB_USERNAME') $user = $v;
                    if ($k === 'DB_PASSWORD') $pass = $v;
                }
            }
        }

        try {
            $dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4";
            $this->pdo = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        } catch (\Throwable $e) {
            $this->pdo = null;
            if (!$this->options['json']) {
                echo "\033[1;33m[Warning] MySQL connection to {$dbname} failed: " . $e->getMessage() . "\033[0m\n\n";
            }
        }
    }

    // =========================================================================
    // Reporting & Presentation Helpers
    // =========================================================================

    private function addResult(string $code, string $name, bool $passed, string $details): void
    {
        $this->results[] = [
            'code'    => $code,
            'name'    => $name,
            'passed'  => $passed,
            'details' => $details,
        ];

        if (!$this->options['json']) {
            $badge = $passed ? "\033[1;32m[PASS]\033[0m" : "\033[1;31m[FAIL]\033[0m";
            printf("  %s %-6s %-48s\n", $badge, $code, $name);
            if ($this->options['verbose'] || !$passed) {
                echo "         \033[0;37m" . $details . "\033[0m\n";
            }
        }
    }

    private function renderSummary(): int
    {
        if ($this->options['json']) {
            echo json_encode($this->results, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";
            $allPassed = !in_array(false, array_column($this->results, 'passed'), true);
            return $allPassed ? 0 : 1;
        }

        $total = count($this->results);
        $passed = count(array_filter($this->results, fn($r) => $r['passed']));
        $failed = $total - $passed;

        echo "\n" . str_repeat('=', 80) . "\n";
        echo "VERIFICATION SUMMARY\n";
        echo str_repeat('=', 80) . "\n";
        printf("Total Checks:  %d\n", $total);
        printf("Passed:        \033[1;32m%d\033[0m\n", $passed);
        printf("Failed:        \033[1;%sm%d\033[0m\n", $failed > 0 ? '31' : '32', $failed);
        printf("Success Rate:  %.2f%%\n", $total > 0 ? ($passed / $total) * 100 : 0);
        echo str_repeat('=', 80) . "\n";

        if ($failed === 0) {
            echo "\033[1;32mOVERALL VERDICT: ALL VERIFICATION CHECKS PASSED (100% COMPLIANT)\033[0m\n";
            return 0;
        }

        echo "\033[1;31mOVERALL VERDICT: VERIFICATION FAILED ({$failed} CHECKS FAILED)\033[0m\n";
        return 1;
    }

    private function logBanner(): void
    {
        if ($this->options['json']) return;
        echo "\033[1;34m" . str_repeat('=', 80) . "\033[0m\n";
        echo "\033[1;37m2026 LOANS RECONCILIATION & NATIONAL ID INDEPENDENT FORENSIC AUDITOR\033[0m\n";
        echo "\033[0;36mSanad5 Financial System - Decisions 548/1994 (FRA / Central Audit Compliance)\033[0m\n";
        echo "\033[1;34m" . str_repeat('=', 80) . "\033[0m\n\n";
    }

    private function logSection(string $title): void
    {
        if ($this->options['json']) return;
        echo "\n\033[1;35m>>> " . $title . "\033[0m\n";
    }
}

// CLI Entrypoint
if (php_sapi_name() === 'cli' && basename(__FILE__) === basename($_SERVER['PHP_SELF'] ?? '')) {
    $verifier = new ForensicLoanReconciliationVerifier($argv ?? []);
    exit($verifier->run());
}
