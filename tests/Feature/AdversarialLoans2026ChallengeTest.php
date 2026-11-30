<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use ZipArchive;

/**
 * AdversarialLoans2026ChallengeTest
 * 
 * Adversarial challenge test suite for Milestone M2:
 * 1. Checks every member in `members`: zero non-14-digit NIDs, zero timestamp NIDs (202...).
 * 2. Checks member 1343: NID strictly '28604030100237', birth date 1986-04-03, zero duplicates.
 * 3. Checks 2026 loans: zero orphan loans (all member_ids exist in members), valid amounts.
 * 4. Checks 2026 loan journal entries: zero unbalanced entries (debit == credit), zero negative debits/credits.
 * 5. Checks audit logs: reconciliation event properly logged with authentic details, zero illegal deletions.
 * 6. Checks concordance between DB members and Actuarial Study Golden Catalog (Sheet 1).
 */
class AdversarialLoans2026ChallengeTest extends TestCase
{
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

    private function getMysqlConnection(): \Illuminate\Database\ConnectionInterface
    {
        if (config('database.connections.mysql.database') === ':memory:') {
            config(['database.connections.mysql.database' => 'sanad4']);
            DB::purge('mysql');
        }

        return DB::connection('mysql');
    }

    /**
     * Challenge 1: Check every member in `members` table for 14 digits, no timestamps, valid Egyptian format.
     */
    public function test_adversarial_every_member_in_members_has_valid_14_digit_egyptian_nid_and_zero_timestamps(): void
    {
        $db = $this->getMysqlConnection();
        $members = $db->table('members')->get(['id', 'national_id', 'name', 'birth_date']);

        $totalCount = $members->count();
        $this->assertGreaterThan(3500, $totalCount, 'Expected at least 3,500 members in sanad4.');

        $non14Count = 0;
        $timestampCount = 0;
        $invalidCenturyCount = 0;
        $invalidCalendarDateCount = 0;
        $invalidGovCount = 0;
        $errors = [];

        foreach ($members as $m) {
            $nid = trim((string)$m->national_id);

            // 14 digits check
            if (strlen($nid) !== 14 || !ctype_digit($nid)) {
                $non14Count++;
                $errors[] = "Member #{$m->id} ({$m->name}): non-14 digits ('{$nid}')";
                continue;
            }

            // Timestamp check (starts with 202)
            if (str_starts_with($nid, '202')) {
                $timestampCount++;
                $errors[] = "Member #{$m->id} ({$m->name}): timestamp NID ('{$nid}')";
            }

            // Century digit
            $centuryDigit = $nid[0];
            if ($centuryDigit !== '2' && $centuryDigit !== '3') {
                $invalidCenturyCount++;
                $errors[] = "Member #{$m->id} ({$m->name}): invalid century '{$centuryDigit}'";
            }

            // Calendar date check
            $centuryBase = ($centuryDigit === '2') ? 1900 : 2000;
            $year = $centuryBase + (int)substr($nid, 1, 2);
            $month = (int)substr($nid, 3, 2);
            $day = (int)substr($nid, 5, 2);

            if (!checkdate($month, $day, $year)) {
                $invalidCalendarDateCount++;
                $errors[] = "Member #{$m->id} ({$m->name}): invalid birthdate {$year}-{$month}-{$day}";
            }

            // Governorate code
            $gov = substr($nid, 7, 2);
            if (!in_array($gov, self::VALID_GOVERNORATE_CODES, true)) {
                $invalidGovCount++;
                $errors[] = "Member #{$m->id} ({$m->name}): invalid governorate code '{$gov}'";
            }
        }

        $this->assertSame(0, $non14Count, 'Found members with non-14-digit NIDs: ' . implode('; ', array_slice($errors, 0, 5)));
        $this->assertSame(0, $timestampCount, 'Found members with synthetic timestamp NIDs: ' . implode('; ', array_slice($errors, 0, 5)));
        $this->assertSame(0, $invalidCenturyCount, 'Found members with invalid century digits.');
        $this->assertSame(0, $invalidCalendarDateCount, 'Found members with non-existent calendar dates.');
        $this->assertSame(0, $invalidGovCount, 'Found members with invalid governorate codes.');
    }

    /**
     * Challenge 2: Check member 1343 strictly has authentic NID '28604030100237' and no collisions.
     */
    public function test_adversarial_member_1343_ehab_yehia_has_authentic_nid_and_zero_collisions(): void
    {
        $db = $this->getMysqlConnection();
        $member1343 = $db->table('members')->where('id', 1343)->first();

        $this->assertNotNull($member1343, 'Member 1343 must exist in sanad4.');
        $this->assertStringContainsString('ايهاب يحيى', $member1343->name, 'Member 1343 name must be Ehab Yehia.');
        $this->assertSame(
            '28604030100237',
            $member1343->national_id,
            "Member 1343 National ID must be strictly '28604030100237'."
        );

        // Check birth_date consistency: 28604030100237 -> 1986-04-03
        $this->assertSame('1986-04-03', $member1343->birth_date, 'Member 1343 birth_date must be 1986-04-03.');

        // Assert no duplicate member possesses this NID
        $duplicateCount = $db->table('members')->where('national_id', '28604030100237')->count();
        $this->assertSame(1, $duplicateCount, "Exactly one member must possess NID '28604030100237'.");

        // Assert no member in DB has the old corrupted timestamp NID '20241224133010'
        $oldTimestampCount = $db->table('members')->where('national_id', '20241224133010')->count();
        $this->assertSame(0, $oldTimestampCount, "No member in DB must have timestamp '20241224133010'.");
    }

    /**
     * Challenge 3: Check 2026 loans: zero orphan loans (all member_id exist in members), valid amounts.
     */
    public function test_adversarial_zero_orphan_loans_in_2026_and_valid_attributes(): void
    {
        $db = $this->getMysqlConnection();
        $loans2026 = $db->table('loans')->whereYear('loan_date', 2026)->get();

        $this->assertGreaterThanOrEqual(202, $loans2026->count(), 'Expected at least 202 loans for 2026 in sanad4.');

        $memberIds = $db->table('members')->pluck('id')->flip()->all();
        $orphanLoans = [];
        $invalidAmounts = [];

        foreach ($loans2026 as $loan) {
            if (!isset($memberIds[$loan->member_id])) {
                $orphanLoans[] = "Loan ID {$loan->id} has invalid member_id {$loan->member_id}";
            }

            $amount = (float)($loan->requested_loan_amount ?? $loan->allowed_loan_amount ?? $loan->total_amount_with_interest ?? 0);
            if ($amount <= 0) {
                $invalidAmounts[] = "Loan ID {$loan->id} has non-positive amount: {$amount}";
            }
        }

        $this->assertEmpty($orphanLoans, 'Orphan loans detected in 2026: ' . implode('; ', $orphanLoans));
        $this->assertEmpty($invalidAmounts, 'Loans with invalid amounts detected in 2026: ' . implode('; ', $invalidAmounts));
    }

    /**
     * Challenge 4: Check 2026 loan journal entries maintain strict double-entry balance.
     */
    public function test_adversarial_2026_loan_journal_entries_strict_double_entry_balance(): void
    {
        $db = $this->getMysqlConnection();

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

        $this->assertEmpty(
            $unbalanced,
            'Detected unbalanced journal entries for 2026 loans: ' . json_encode($unbalanced)
        );

        // Check for any negative debit or credit in 2026 loan lines
        $negativeLines = $db->select("
            SELECT jel.id, jel.journal_entry_id, jel.debit, jel.credit
            FROM journal_entry_lines jel
            JOIN journal_entries je ON je.id = jel.journal_entry_id
            JOIN loans l ON l.id = je.reference_id AND je.reference_type = 'App\\\\Models\\\\Loan'
            WHERE YEAR(l.loan_date) = 2026 AND (jel.debit < 0 OR jel.credit < 0)
        ");

        $this->assertEmpty($negativeLines, 'Detected negative debit or credit in 2026 loan journal entry lines.');

        // Global check: Zero unbalanced journal entries in the entire ledger
        $allUnbalanced = $db->select("
            SELECT je.id, SUM(jel.debit) AS total_debit, SUM(jel.credit) AS total_credit,
                   ABS(SUM(jel.debit) - SUM(jel.credit)) AS diff
            FROM journal_entries je
            JOIN journal_entry_lines jel ON jel.journal_entry_id = je.id
            GROUP BY je.id
            HAVING ABS(SUM(jel.debit) - SUM(jel.credit)) > 0.0001
        ");

        $this->assertEmpty($allUnbalanced, 'Detected globally unbalanced journal entries in the general ledger.');
    }

    /**
     * Challenge 5: Check audit logs for recorded verification event and immutability.
     */
    public function test_adversarial_audit_trail_recorded_verification_event_and_immutability(): void
    {
        $db = $this->getMysqlConnection();

        $latestAudit = $db->table('audit_logs')
            ->where('action', 'loans_2026.reconciliation_verified')
            ->orderBy('id', 'desc')
            ->first();

        $this->assertNotNull($latestAudit, "Audit log must contain 'loans_2026.reconciliation_verified' entry.");
        $this->assertNotNull($latestAudit->user_id, 'Audit log user_id must not be null.');
        $this->assertSame('App\\Models\\Loan', $latestAudit->auditable_type, "Auditable type must be App\\Models\\Loan.");

        $input = json_decode($latestAudit->input, true);
        $this->assertIsArray($input, 'Audit input must be valid JSON.');
        $this->assertSame('28604030100237', $input['member_1343_nid'] ?? null, 'Audit log must record member 1343 NID.');
        $this->assertSame(0, $input['timestamp_nids'] ?? null, 'Audit log must record 0 timestamp NIDs.');

        $metadata = json_decode($latestAudit->metadata, true);
        $this->assertIsArray($metadata, 'Audit metadata must be valid JSON.');
        $this->assertSame('ALL_VERIFIED_100_PERCENT', $metadata['status'] ?? null, 'Metadata status must be ALL_VERIFIED_100_PERCENT.');

        // Immutability check: No DELETE recorded on journal_entries for loans
        $deleteJournalAudit = $db->table('audit_logs')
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

        $this->assertSame(0, $deleteJournalAudit, 'Forensic immutability rule: No DELETE operations on JournalEntry permitted in audit_logs.');
    }

    /**
     * Challenge 6: Check concordance between sanad4.members and Actuarial Study Golden Catalog (Sheet 1).
     */
    public function test_adversarial_concordance_with_golden_actuarial_sheet1(): void
    {
        $candidates = [
            'D:/laragon/www/Sanad5_Clean/HMH_backup/تعديلات/قروض2026/الدراسة الاكتوارية 2026.xlsx',
            'D:/laragon/www/Sanad5/Test/Backup/الدراسة الاكتوارية 2026.xlsx',
            base_path('Test/Backup/الدراسة الاكتوارية 2026.xlsx'),
        ];
        $actuarialPath = null;
        foreach ($candidates as $p) {
            if (file_exists($p)) {
                $actuarialPath = $p;
                break;
            }
        }
        $this->assertNotNull($actuarialPath, 'Actuarial study file must exist.');

        $zip = new ZipArchive();
        $this->assertTrue($zip->open($actuarialPath) === true, 'Failed to open actuarial XLSX archive.');

        // Load shared strings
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

        // Locate sheet 1
        $wbContent = $zip->getFromName('xl/workbook.xml');
        $relsContent = $zip->getFromName('xl/_rels/workbook.xml.rels');
        $sheet1XmlPath = 'xl/worksheets/sheet1.xml';
        if ($wbContent !== false && $relsContent !== false) {
            $wbXml = simplexml_load_string($wbContent);
            $relsXml = simplexml_load_string($relsContent);
            $relMap = [];
            foreach ($relsXml->Relationship as $rel) {
                $relMap[(string)$rel['Id']] = (string)$rel['Target'];
            }
            foreach ($wbXml->sheets->sheet as $s) {
                if ((string)$s['name'] === 'الدراسة الاكتوارية 2026') {
                    $rId = (string)$s->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
                    if (isset($relMap[$rId])) {
                        $target = $relMap[$rId];
                        $sheet1XmlPath = str_starts_with($target, 'worksheets/') ? 'xl/' . $target : 'xl/worksheets/' . basename($target);
                    }
                    break;
                }
            }
        }

        $sheetContent = $zip->getFromName($sheet1XmlPath);
        $this->assertNotFalse($sheetContent, "Sheet 1 XML ({$sheet1XmlPath}) must exist in archive.");
        $sheetXml = simplexml_load_string($sheetContent);

        $catalog = [];
        foreach ($sheetXml->sheetData->row as $row) {
            $rNum = (int)$row['r'];
            if ($rNum < 2) continue;

            $cols = [];
            foreach ($row->c as $c) {
                $ref = (string)$c['r'];
                $col = preg_replace('/[0-9]/', '', $ref);
                $type = (string)$c['t'];
                $v = (string)$c->v;
                $val = ($type === 's') ? ($strings[(int)$v] ?? '') : $v;
                $cols[$col] = trim($val);
            }

            $nid = $cols['B'] ?? '';
            $name = $cols['C'] ?? '';
            if (strlen($nid) === 14 && ctype_digit($nid) && $name !== '') {
                $normName = $this->normalizeArabicName($name);
                if (!isset($catalog[$normName])) {
                    $catalog[$normName] = $nid;
                }
            }
        }
        $zip->close();

        $this->assertGreaterThan(3500, count($catalog), 'Expected at least 3,500 catalog entries from Sheet 1.');

        $db = $this->getMysqlConnection();
        $dbMembers = $db->table('members')->get(['id', 'name', 'national_id']);

        $discrepancies = [];
        $matchedCount = 0;

        foreach ($dbMembers as $m) {
            $norm = $this->normalizeArabicName($m->name);
            if (isset($catalog[$norm])) {
                $matchedCount++;
                $expectedNid = $catalog[$norm];
                $actualNid = trim((string)$m->national_id);
                if ($actualNid !== $expectedNid) {
                    $discrepancies[] = "Member #{$m->id} ({$m->name}): DB NID '{$actualNid}' != Catalog NID '{$expectedNid}'";
                }
            }
        }

        $this->assertGreaterThan(3000, $matchedCount, 'Expected at least 3,000 members cross-matched by name.');
        $this->assertSame(
            0,
            count($discrepancies),
            'Found discrepancies between DB members and Golden Actuarial Catalog Sheet 1: ' . implode('; ', array_slice($discrepancies, 0, 5))
        );
    }

    /**
     * Challenge 7: Check cumulative general ledger balance across entire system (sum(Debit) == sum(Credit)).
     */
    public function test_adversarial_cumulative_general_ledger_balance(): void
    {
        $db = $this->getMysqlConnection();

        $totals = $db->table('journal_entry_lines')
            ->selectRaw('SUM(debit) as total_debit, SUM(credit) as total_credit')
            ->first();

        $this->assertNotNull($totals, 'Totals cannot be null.');
        $debit = (float)$totals->total_debit;
        $credit = (float)$totals->total_credit;

        $this->assertGreaterThan(0, $debit, 'General ledger debit total must be positive.');
        $this->assertEqualsWithDelta(
            $debit,
            $credit,
            0.0001,
            sprintf('General ledger cumulative mismatch: Debit=%.4f, Credit=%.4f, Diff=%.4f', $debit, $credit, abs($debit - $credit))
        );
    }

    /**
     * Challenge 8: Check that every national_id in members table is completely unique.
     */
    public function test_adversarial_member_nid_uniqueness(): void
    {
        $db = $this->getMysqlConnection();

        $duplicates = $db->table('members')
            ->select('national_id', DB::raw('COUNT(*) as cnt'))
            ->groupBy('national_id')
            ->having('cnt', '>', 1)
            ->get();

        $this->assertEmpty(
            $duplicates,
            'Found duplicate National IDs in members: ' . json_encode($duplicates)
        );
    }

    /**
     * Challenge 9: Verify both CLI reconciliation scripts exit with code 0 and 100% compliance.
     */
    public function test_adversarial_cli_scripts_execution_and_exit_codes(): void
    {
        // 1. reconcile_db_2026_loans.php --verify
        $output1 = [];
        $returnCode1 = -1;
        $cmd1 = 'set DB_CONNECTION=mysql&& set DB_DATABASE=sanad4&& php scripts/reconcile_db_2026_loans.php --verify';
        exec($cmd1, $output1, $returnCode1);
        $fullOutput1 = preg_replace('/\x1b\[[0-9;]*m/', '', implode("\n", $output1));

        $this->assertSame(0, $returnCode1, "reconcile_db_2026_loans.php --verify must exit with code 0. Output: {$fullOutput1}");
        $this->assertStringContainsString('[VERIFY MODE COMPLETE] Database state 100% compliant with AGENTS.md.', $fullOutput1);

        // 2. verify_2026_loans_reconciliation.php
        $output2 = [];
        $returnCode2 = -1;
        exec('php scripts/verify_2026_loans_reconciliation.php', $output2, $returnCode2);
        $fullOutput2 = preg_replace('/\x1b\[[0-9;]*m/', '', implode("\n", $output2));

        $this->assertSame(0, $returnCode2, "verify_2026_loans_reconciliation.php must exit with code 0. Output: {$fullOutput2}");
        $this->assertStringContainsString('OVERALL VERDICT: ALL VERIFICATION CHECKS PASSED (100% COMPLIANT)', $fullOutput2);
    }

    private function normalizeArabicName(string $name): string
    {
        $name = trim($name);
        $name = str_replace(['أ', 'إ', 'آ'], 'ا', $name);
        $name = str_replace('ة', 'ه', $name);
        $name = str_replace('ى', 'ي', $name);
        $name = preg_replace('/\s+/', ' ', $name);
        return trim($name);
    }
}
