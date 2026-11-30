<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use ZipArchive;
use SimpleXMLElement;

/**
 * Loans2026ReconciliationTest
 * 
 * Comprehensive E2E forensic audit test suite covering Tiers 1-4:
 * - Tier 1: Feature Coverage & Category-Partition (Authentic NIDs, Zero Timestamps, Ehab Yehia verification)
 * - Tier 2: Boundary Value Analysis (8 Severed Members, Strict Egyptian NID Validator)
 * - Tier 3: Cross-Feature Relational Matching (Excel <-> Actuarial Study Table2026 <-> sanad4 members)
 * - Tier 4: Accounting Invariants & Forensic Integrity (Double-Entry Balance, Immutability, Audit Trail)
 * 
 * Standards Compliance:
 * - AGENTS.md (Decision 548/1994, FRA & Central Audit Agency forensic rules)
 * - PROJECT.md (Milestones M1-M4)
 */
class Loans2026ReconciliationTest extends TestCase
{
    private const SEVERED_ROWS = [3, 4, 5, 9, 11, 14, 953, 1055];

    private const VALID_GOVERNORATE_CODES = [
        '01', '02', '03', '04', '11', '12', '13', '14', '15', '16',
        '17', '18', '19', '21', '22', '23', '24', '25', '26', '27',
        '28', '29', '31', '32', '33', '34', '35', '88'
    ];

    protected bool $seedFundProfile = false;

    protected function shouldAuthenticate(): bool
    {
        return false;
    }

    private ?string $loansFilePath = null;
    private ?string $auditFilePath = null;
    private ?string $actuarialFilePath = null;
    private static array $cachedLoansRows = [];
    private static array $cachedAuditStrings = [];
    private static array $cachedActuarialNids = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->resolvePaths();
    }

    private function resolvePaths(): void
    {
        $loansCandidates = [
            'D:/laragon/www/Sanad5_Clean/HMH_backup/تعديلات/قروض2026/قروض 2026_محدث_بالارقام_القومية.xlsx',
            'D:/laragon/www/Sanad5/Test/Backup/قروض 2026_محدث_بالارقام_القومية.xlsx',
            base_path('Test/Backup/قروض 2026_محدث_بالارقام_القومية.xlsx'),
        ];
        foreach ($loansCandidates as $p) {
            if (file_exists($p)) {
                $this->loansFilePath = $p;
                break;
            }
        }

        $auditCandidates = [
            'D:/laragon/www/Sanad5_Clean/HMH_backup/تعديلات/قروض2026/تقرير_مراجعة_وتدقيق_قروض_2026.xlsx',
            'D:/laragon/www/Sanad5/Test/Backup/تقرير_مراجعة_وتدقيق_قروض_2026.xlsx',
            base_path('Test/Backup/تقرير_مراجعة_وتدقيق_قروض_2026.xlsx'),
        ];
        foreach ($auditCandidates as $p) {
            if (file_exists($p)) {
                $this->auditFilePath = $p;
                break;
            }
        }

        $actuarialCandidates = [
            'D:/laragon/www/Sanad5_Clean/HMH_backup/تعديلات/قروض2026/الدراسة الاكتوارية 2026.xlsx',
            'D:/laragon/www/Sanad5/Test/Backup/الدراسة الاكتوارية 2026.xlsx',
            base_path('Test/Backup/الدراسة الاكتوارية 2026.xlsx'),
        ];
        foreach ($actuarialCandidates as $p) {
            if (file_exists($p)) {
                $this->actuarialFilePath = $p;
                break;
            }
        }
    }

    // =========================================================================
    // TIER 1: Feature Coverage (Category-Partition Equivalence Classes)
    // =========================================================================

    /**
     * Tier 1.1: 100% of non-severed 2026 loan records possess authentic 14-digit National IDs.
     */
    public function test_tier1_non_severed_2026_loan_records_possess_14_digit_national_ids(): void
    {
        $this->assertNotNull($this->loansFilePath, 'Loans file (قروض 2026_محدث_بالارقام_القومية.xlsx) must exist.');
        $rows = $this->getLoansRows();

        $nonSeveredCount = 0;
        $valid14Count = 0;
        $missingNids = [];

        foreach ($rows as $rowNum => $cols) {
            if (in_array($rowNum, self::SEVERED_ROWS, true)) {
                continue; // Severed members tested in Tier 2
            }
            $nonSeveredCount++;
            $nid = trim((string)($cols['AH'] ?? ''));
            if ($nid !== '' && preg_match('/^[0-9]{14}$/', $nid) === 1) {
                $valid14Count++;
            } else {
                $missingNids[] = "Row {$rowNum}: " . ($cols['E'] ?? 'Unknown') . " (NID: '{$nid}')";
            }
        }

        $this->assertSame(
            1288,
            $nonSeveredCount,
            'Expected exactly 1,288 non-severed loan records across active range (rows 2..1297 minus 8 severed).'
        );

        $this->assertSame(
            $nonSeveredCount,
            $valid14Count,
            sprintf(
                '100%% of non-severed loan records must possess authentic 14-digit National IDs. Current: %d / %d. Missing samples: %s',
                $valid14Count,
                $nonSeveredCount,
                implode(', ', array_slice($missingNids, 0, 5))
            )
        );
    }

    /**
     * Tier 1.2: Check that exactly 0 timestamp/synthetic IDs exist in the loans file.
     */
    public function test_tier1_zero_timestamp_or_synthetic_ids_in_loans_file(): void
    {
        $this->assertNotNull($this->loansFilePath, 'Loans file must exist.');
        $rows = $this->getLoansRows();

        $timestampIds = [];
        foreach ($rows as $rowNum => $cols) {
            $nid = trim((string)($cols['AH'] ?? ''));
            if ($this->isSyntheticTimestamp($nid)) {
                $timestampIds[] = [
                    'row'  => $rowNum,
                    'name' => $cols['E'] ?? 'Unknown',
                    'nid'  => $nid,
                ];
            }
        }

        $this->assertCount(
            0,
            $timestampIds,
            sprintf(
                'Expected exactly 0 timestamp/synthetic National IDs in loans file, but found %d. Examples: %s',
                count($timestampIds),
                json_encode(array_slice($timestampIds, 0, 5), JSON_UNESCAPED_UNICODE)
            )
        );
    }

    /**
     * Tier 1.3: Member "إيهاب يحيى عبدالعظيم حمودة" has authentic National ID 28604030100237.
     */
    public function test_tier1_member_ehab_yehia_has_authentic_national_id(): void
    {
        $this->assertNotNull($this->loansFilePath, 'Loans file must exist.');
        $rows = $this->getLoansRows();

        $this->assertArrayHasKey(1074, $rows, 'Row 1074 must exist in loans file.');
        $row1074 = $rows[1074];

        $name = trim((string)($row1074['E'] ?? ''));
        $nid  = trim((string)($row1074['AH'] ?? ''));

        $this->assertStringContainsString('إيهاب يحيى عبدالعظيم', $name, 'Row 1074 must belong to Ehab Yehia Abdel-Azim.');
        $this->assertNotEquals('20241224133010', $nid, 'Synthetic timestamp 20241224133010 must not be present.');
        $this->assertSame(
            '28604030100237',
            $nid,
            "Member Ehab Yehia must possess authentic National ID 28604030100237 (found '{$nid}')."
        );
    }

    /**
     * Tier 1.4: Check that report file تقرير_مراجعة_وتدقيق_قروض_2026.xlsx has 0 timestamp IDs.
     */
    public function test_tier1_audit_report_has_zero_timestamp_ids(): void
    {
        $this->assertNotNull($this->auditFilePath, 'Audit report file (تقرير_مراجعة_وتدقيق_قروض_2026.xlsx) must exist.');
        $strings = $this->getAuditStrings();

        $timestampMatches = [];
        foreach ($strings as $str) {
            $trimmed = trim($str);
            if ($this->isSyntheticTimestamp($trimmed)) {
                $timestampMatches[] = $trimmed;
            }
        }

        $uniqueTimestamps = array_unique($timestampMatches);
        $this->assertCount(
            0,
            $uniqueTimestamps,
            sprintf(
                'Expected 0 synthetic timestamp IDs in audit report file, but found %d (%s).',
                count($uniqueTimestamps),
                implode(', ', $uniqueTimestamps)
            )
        );
    }

    // =========================================================================
    // TIER 2: Boundary & Corner Cases (Boundary Value Analysis)
    // =========================================================================

    /**
     * Tier 2.1: The 8 severed members are accounted for in administrative review with blank NID.
     */
    public function test_tier2_severed_members_accounted_for_in_administrative_review_with_blank_nid(): void
    {
        $this->assertNotNull($this->loansFilePath, 'Loans file must exist.');
        $rows = $this->getLoansRows();

        foreach (self::SEVERED_ROWS as $rowNum) {
            $this->assertArrayHasKey($rowNum, $rows, "Severed member row {$rowNum} must exist in loans file.");
            $row = $rows[$rowNum];

            $nid    = trim((string)($row['AH'] ?? ''));
            $status = trim((string)($row['AI'] ?? ''));
            $name   = trim((string)($row['E'] ?? ''));

            $this->assertSame(
                '',
                $nid,
                "Severed member at row {$rowNum} ({$name}) must have blank NID (not synthetic). Found: '{$nid}'."
            );

            $this->assertTrue(
                str_contains($status, 'غير مطابق') || str_contains($status, 'مراجعة') || str_contains($status, 'طلب ملف'),
                "Severed member at row {$rowNum} ({$name}) must be marked for administrative review. Found status: '{$status}'."
            );
        }
    }

    /**
     * Tier 2.2: Egyptian NID format validity across all populated NIDs (century, calendar date, governorate).
     */
    public function test_tier2_populated_national_ids_follow_strict_egyptian_format(): void
    {
        $this->assertNotNull($this->loansFilePath, 'Loans file must exist.');
        $rows = $this->getLoansRows();

        $invalidNids = [];
        $checkedCount = 0;

        foreach ($rows as $rowNum => $cols) {
            $nid = trim((string)($cols['AH'] ?? ''));
            if ($nid === '') {
                continue;
            }
            $checkedCount++;
            $errors = $this->validateEgyptianNid($nid);
            if (!empty($errors)) {
                $invalidNids[] = [
                    'row'    => $rowNum,
                    'name'   => $cols['E'] ?? 'Unknown',
                    'nid'    => $nid,
                    'errors' => $errors,
                ];
            }
        }

        $this->assertGreaterThan(1200, $checkedCount, 'Expected at least 1,200 populated NIDs to validate.');
        $this->assertCount(
            0,
            $invalidNids,
            sprintf(
                'All populated NIDs must satisfy strict Egyptian forensic format. Found %d invalid IDs. Samples: %s',
                count($invalidNids),
                json_encode(array_slice($invalidNids, 0, 5), JSON_UNESCAPED_UNICODE)
            )
        );
    }

    // =========================================================================
    // TIER 3: Cross-Feature Relational Matching
    // =========================================================================

    /**
     * Tier 3.1: Cross-match loan file NIDs against 'الدراسة الاكتوارية 2026.xlsx' Table2026.
     */
    public function test_tier3_cross_match_loan_nids_against_actuarial_study_table2026(): void
    {
        $this->assertNotNull($this->loansFilePath, 'Loans file must exist.');
        $this->assertNotNull($this->actuarialFilePath, 'Actuarial study file must exist.');

        $loansRows = $this->getLoansRows();
        $actuarialNids = $this->getActuarialNids();

        $this->assertGreaterThan(3500, count($actuarialNids), 'Actuarial study Table2026 must contain > 3,500 members.');

        $matchedCount = 0;
        $totalEligible = 0;
        foreach ($loansRows as $rowNum => $cols) {
            if (in_array($rowNum, self::SEVERED_ROWS, true)) {
                continue;
            }
            $nid = trim((string)($cols['AH'] ?? ''));
            if ($nid === '' || $this->isSyntheticTimestamp($nid)) {
                continue;
            }
            $totalEligible++;
            if (isset($actuarialNids[$nid])) {
                $matchedCount++;
            }
        }

        $this->assertGreaterThan(0, $totalEligible, 'Must have eligible loan NIDs to cross-match.');
        $matchRatio = ($matchedCount / $totalEligible) * 100;

        // At least 90% of loan recipients are expected to directly match Table2026
        $this->assertGreaterThanOrEqual(
            90.0,
            $matchRatio,
            sprintf('Cross-match with Actuarial Table2026 yielded %.2f%% (%d / %d), expected >= 90%%.', $matchRatio, $matchedCount, $totalEligible)
        );
    }

    /**
     * Tier 3.2: Cross-match loan file NIDs against sanad4 database members.national_id.
     */
    public function test_tier3_cross_match_loan_nids_against_sanad4_members_table(): void
    {
        $this->assertNotNull($this->loansFilePath, 'Loans file must exist.');
        $rows = $this->getLoansRows();

        $db = $this->getDatabaseConnection();
        $dbNids = array_flip($db->table('members')->whereNotNull('national_id')->pluck('national_id')->all());

        $this->assertGreaterThan(3500, count($dbNids), 'Database members table must contain > 3,500 active records.');

        $dbMatches = 0;
        $totalEligible = 0;
        foreach ($rows as $rowNum => $cols) {
            if (in_array($rowNum, self::SEVERED_ROWS, true)) {
                continue;
            }
            $nid = trim((string)($cols['AH'] ?? ''));
            if ($nid === '' || $this->isSyntheticTimestamp($nid)) {
                continue;
            }
            $totalEligible++;
            if (isset($dbNids[$nid])) {
                $dbMatches++;
            }
        }

        $this->assertGreaterThan(0, $totalEligible);
        $matchRatio = ($dbMatches / $totalEligible) * 100;
        $this->assertGreaterThanOrEqual(
            90.0,
            $matchRatio,
            sprintf('Cross-match with sanad4 members yielded %.2f%% (%d / %d), expected >= 90%%.', $matchRatio, $dbMatches, $totalEligible)
        );
    }

    // =========================================================================
    // TIER 4: Real-World Invariants & Accounting Balance
    // =========================================================================

    /**
     * Tier 4.1: Verify that all 2026 loans in database maintain double-entry accounting balance.
     */
    public function test_tier4_database_2026_loans_maintain_double_entry_balance(): void
    {
        $db = $this->getDatabaseConnection();

        $loans2026Count = $db->table('loans')->whereYear('loan_date', 2026)->count();
        $this->assertGreaterThan(0, $loans2026Count, 'Expected active 2026 loans in database sanad4.');

        $unbalanced = $db->select("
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

        $this->assertCount(
            0,
            $unbalanced,
            'All journal entries for 2026 loans must maintain strict double-entry balance (sum(Debit) == sum(Credit)).'
        );
    }

    /**
     * Tier 4.2: Verify cumulative general ledger balance across all journal entry lines.
     */
    public function test_tier4_general_ledger_cumulative_double_entry_balance(): void
    {
        $db = $this->getDatabaseConnection();

        $totals = $db->table('journal_entry_lines')
            ->selectRaw('SUM(debit) AS total_debit, SUM(credit) AS total_credit')
            ->first();

        $this->assertNotNull($totals);
        $totalDebit = (float)($totals->total_debit ?? 0);
        $totalCredit = (float)($totals->total_credit ?? 0);
        $diff = abs($totalDebit - $totalCredit);

        $this->assertGreaterThan(0, $totalDebit, 'Ledger total debit must be positive.');
        $this->assertEqualsWithDelta(
            $totalDebit,
            $totalCredit,
            0.0001,
            sprintf('General Ledger must balance exactly. Debit: %.4f, Credit: %.4f, Diff: %.4f', $totalDebit, $totalCredit, $diff)
        );
    }

    /**
     * Tier 4.3: Verify that zero physical deletions occurred on journal entries and no orphaned lines exist.
     */
    public function test_tier4_zero_physical_deletions_on_journal_entries_and_immutability(): void
    {
        $db = $this->getDatabaseConnection();

        $orphanedLines = $db->select('
            SELECT COUNT(*) AS cnt 
            FROM journal_entry_lines 
            WHERE journal_entry_id NOT IN (SELECT id FROM journal_entries)
        ')[0]->cnt ?? 0;

        $this->assertSame(0, (int)$orphanedLines, 'Journal entry lines must never reference non-existent journal entries.');

        $auditDeletes = $db->table('audit_logs')
            ->where(function ($q) {
                $q->where('action', 'like', '%delete%')->orWhere('method', 'DELETE');
            })
            ->where(function ($q) {
                $q->where('auditable_type', 'like', '%JournalEntry%')->orWhere('route_name', 'like', '%journal%');
            })
            ->where(function ($q) {
                $q->where('metadata', 'like', '%loan%')
                    ->orWhere('metadata', 'like', '%Loan%')
                    ->orWhere('metadata', 'like', '%قرض%')
                    ->orWhere('metadata', 'like', '%سلف%')
                    ->orWhere('route_name', 'like', '%loan%');
            })
            ->count();

        $this->assertSame(0, $auditDeletes, 'Forensic immutability rule: No DELETE operations on JournalEntry permitted in audit_logs.');
    }

    /**
     * Tier 4.4: Verify audit trail logging integrity.
     */
    public function test_tier4_audit_trail_logging_integrity(): void
    {
        $db = $this->getDatabaseConnection();

        $auditCount = $db->table('audit_logs')->whereNotNull('action')->count();
        $this->assertGreaterThan(1000, $auditCount, 'Audit trail must contain extensive recorded operational logs.');
    }

    // =========================================================================
    // Helper Methods & Fast OpenXML Parsers
    // =========================================================================

    private function getDatabaseConnection(): \Illuminate\Database\ConnectionInterface
    {
        // When running under phpunit, DB_DATABASE env is overridden with ':memory:'.
        // Ensure mysql connection targets 'sanad4' for forensic verification.
        if (config('database.connections.mysql.database') === ':memory:') {
            config(['database.connections.mysql.database' => 'sanad4']);
            DB::purge('mysql');
        }

        try {
            $mysql = DB::connection('mysql');
            $mysql->getPdo();
            return $mysql;
        } catch (\Throwable $e) {
            return DB::connection();
        }
    }

    private function getLoansRows(): array
    {
        if (!empty(self::$cachedLoansRows)) {
            return self::$cachedLoansRows;
        }
        self::$cachedLoansRows = $this->readSheetRowsFast($this->loansFilePath, '2026', 2, 1297);
        return self::$cachedLoansRows;
    }

    private function getAuditStrings(): array
    {
        if (!empty(self::$cachedAuditStrings)) {
            return self::$cachedAuditStrings;
        }
        self::$cachedAuditStrings = $this->readSharedStringsFast($this->auditFilePath);
        return self::$cachedAuditStrings;
    }

    private function getActuarialNids(): array
    {
        if (!empty(self::$cachedActuarialNids)) {
            return self::$cachedActuarialNids;
        }
        $rows = $this->readSheetRowsFast($this->actuarialFilePath, 'الدراسة الاكتوارية 2026', 3, 3595);
        $nids = [];
        foreach ($rows as $cols) {
            $nid = trim((string)($cols['B'] ?? ''));
            $name = trim((string)($cols['C'] ?? ''));
            if ($nid !== '') {
                $nids[$nid] = $name;
            }
        }
        self::$cachedActuarialNids = $nids;
        return self::$cachedActuarialNids;
    }

    private function isSyntheticTimestamp(string $nid): bool
    {
        $clean = trim($nid);
        if (preg_match('/^202[0-9]{11}$/', $clean) === 1) {
            return true;
        }
        if (strlen($clean) === 14 && in_array(substr($clean, 0, 4), ['2022', '2023', '2024', '2025', '2026'], true)) {
            $month = (int)substr($clean, 4, 2);
            $day = (int)substr($clean, 6, 2);
            return ($month > 12 || $day > 31);
        }
        return false;
    }

    private function validateEgyptianNid(string $nid): array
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
            $errors[] = 'Detected as synthetic timestamp.';
        }

        return $errors;
    }

    private function readSheetRowsFast(string $filePath, string $sheetName, int $startRow, int $endRow): array
    {
        $zip = new ZipArchive();
        if ($zip->open($filePath) !== true) {
            throw new \RuntimeException("Unable to open XLSX archive: {$filePath}");
        }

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

        $sheetXmlPath = 'xl/worksheets/sheet1.xml';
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
            throw new \RuntimeException("Sheet XML not found: {$sheetXmlPath}");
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

    private function readSharedStringsFast(string $filePath): array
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
}
