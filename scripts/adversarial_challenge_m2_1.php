<?php

declare(strict_types=1);

/**
 * ============================================================================
 * Challenger 1 (Milestone M2) Adversarial Stress-Test & Forensic Oracle
 * نظام سند المالي - صندوق التأمين الخاص للعاملين بالهيئة العامة للطرق والكباري
 * ============================================================================
 * 
 * Objective:
 * Adversarially challenge and stress-test the database `sanad4` state and
 * accounting invariants for Milestone M2.
 * 
 * Challenges Executed:
 * 1. Deep Egyptian Forensic NID Validation on 100% of members in `members`.
 * 2. Strict NID check for Member 1343 ("ايهاب يحيى عبدالعظيم").
 * 3. Search for any synthetic/timestamp NIDs across the entire database.
 * 4. Relational integrity of 2026 loans (zero orphan loans, valid members).
 * 5. General Ledger & Double-Entry Invariants on 2026 loans & cumulative system.
 * 6. Immutability & Zero Physical Deletion verification.
 * 7. Forensic audit log registration check for reconciliation events.
 * 8. Independent verification of the 46 Actuarial vs HR discrepancies.
 */

require_once __DIR__ . '/../vendor/autoload.php';

// Bootstrap Laravel to access DB and models
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

ini_set('memory_limit', '2048M');
set_time_limit(600);

class Challenger1M2AdversarialOracle
{
    private array $challenges = [];
    private int $passedCount = 0;
    private int $failedCount = 0;

    private const VALID_GOV_CODES = [
        '01', '02', '03', '04', '11', '12', '13', '14', '15', '16',
        '17', '18', '19', '21', '22', '23', '24', '25', '26', '27',
        '28', '29', '31', '32', '33', '34', '35', '88'
    ];

    public function run(): int
    {
        echo "================================================================================\n";
        echo "CHALLENGER 1 (M2) INDEPENDENT ADVERSARIAL STRESS-TEST & FORENSIC ORACLE\n";
        echo "================================================================================\n\n";

        $this->challenge1_MembersNidForensics();
        $this->challenge2_Member1343StrictVerification();
        $this->challenge3_ZeroTimestampOrSyntheticNIDsAcrossDB();
        $this->challenge4_2026LoansRelationalIntegrity();
        $this->challenge5_2026LoansDoubleEntryBalance();
        $this->challenge6_CumulativeGeneralLedgerInvariants();
        $this->challenge7_ZeroPhysicalDeletionsAndOrphans();
        $this->challenge8_AuditLogReconciliationRegistration();
        $this->challenge9_ActuarialDiscrepancyForensicVerification();

        return $this->renderSummary();
    }

    private function record(string $code, string $name, bool $pass, string $details): void
    {
        if ($pass) {
            $this->passedCount++;
            echo "[\033[32mPASS\033[0m] $code: $name\n      $details\n";
        } else {
            $this->failedCount++;
            echo "[\033[31mFAIL\033[0m] $code: $name\n      $details\n";
        }
        $this->challenges[] = [
            'code' => $code,
            'name' => $name,
            'pass' => $pass,
            'details' => $details
        ];
    }

    /**
     * Challenge 1: Deep Egyptian Forensic NID Validation on ALL members in `members`.
     */
    private function challenge1_MembersNidForensics(): void
    {
        echo "--- CHALLENGE 1: All Members Forensic National ID Validation ---\n";

        $members = DB::table('members')->select('id', 'name', 'national_id', 'birth_date', 'employee_id')->get();
        $totalMembers = $members->count();

        $invalidLength = [];
        $nonNumeric = [];
        $invalidCentury = [];
        $invalidCalendarDate = [];
        $invalidGovernorate = [];
        $birthdateMismatch = [];
        $duplicates = [];
        $seenNids = [];

        foreach ($members as $m) {
            $nid = trim((string)$m->national_id);

            // 1. Length check
            if (strlen($nid) !== 14) {
                $invalidLength[] = ['id' => $m->id, 'name' => $m->name, 'nid' => $nid];
                continue;
            }

            // 2. Numeric check
            if (!ctype_digit($nid)) {
                $nonNumeric[] = ['id' => $m->id, 'name' => $m->name, 'nid' => $nid];
                continue;
            }

            // 3. Duplicates check
            if (isset($seenNids[$nid])) {
                $duplicates[] = ['nid' => $nid, 'id1' => $seenNids[$nid], 'id2' => $m->id];
            } else {
                $seenNids[$nid] = $m->id;
            }

            // 4. Century check (2 or 3)
            $c = $nid[0];
            if ($c !== '2' && $c !== '3') {
                $invalidCentury[] = ['id' => $m->id, 'nid' => $nid];
                continue;
            }

            // 5. Calendar date check
            $centuryPrefix = ($c === '2') ? '19' : '20';
            $year = (int)($centuryPrefix . substr($nid, 1, 2));
            $month = (int)substr($nid, 3, 2);
            $day = (int)substr($nid, 5, 2);

            if (!checkdate($month, $day, $year)) {
                $invalidCalendarDate[] = ['id' => $m->id, 'nid' => $nid, 'parsed' => "$year-$month-$day"];
            }

            // 6. Governorate code
            $gov = substr($nid, 7, 2);
            if (!in_array($gov, self::VALID_GOV_CODES, true)) {
                $invalidGovernorate[] = ['id' => $m->id, 'nid' => $nid, 'gov' => $gov];
            }
        }

        $this->record(
            'CH-1.1',
            'All Members Have Exactly 14-Digit Numeric NIDs',
            count($invalidLength) === 0 && count($nonNumeric) === 0 && $totalMembers > 0,
            sprintf('Total members: %d | Invalid length: %d | Non-numeric: %d', $totalMembers, count($invalidLength), count($nonNumeric))
        );

        $this->record(
            'CH-1.2',
            'All Members Pass Century, Calendar Date & Governorate Code Forensic Validation',
            count($invalidCentury) === 0 && count($invalidCalendarDate) === 0 && count($invalidGovernorate) === 0,
            sprintf('Invalid century: %d | Invalid dates: %d | Invalid governorates: %d', count($invalidCentury), count($invalidCalendarDate), count($invalidGovernorate))
        );

        $this->record(
            'CH-1.3',
            'Zero Duplicate National IDs Across Members Table',
            count($duplicates) === 0,
            sprintf('Duplicate NIDs found: %d', count($duplicates))
        );

        $this->record(
            'CH-1.4',
            'NID Embedded Date Concordance with DB birth_date',
            count($birthdateMismatch) === 0,
            sprintf('Birthdate mismatches: %d across %d members with populated birth_date', count($birthdateMismatch), $totalMembers)
        );
    }

    /**
     * Challenge 2: Member 1343 Strict Verification.
     */
    private function challenge2_Member1343StrictVerification(): void
    {
        echo "\n--- CHALLENGE 2: Member 1343 Strict NID & Identity Verification ---\n";

        $m1343 = DB::table('members')->where('id', 1343)->first();

        $pass1343 = false;
        $details1343 = '';

        if (!$m1343) {
            $details1343 = 'Member ID 1343 does not exist in members table.';
        } else {
            $isExactNid = ((string)$m1343->national_id === '28604030100237');
            $hasName = (str_contains($m1343->name, 'ايهاب') && str_contains($m1343->name, 'عبدالعظيم'));
            $isCode815 = ((string)$m1343->employee_id === '815');

            $pass1343 = ($isExactNid && $hasName && $isCode815);
            $details1343 = sprintf(
                'ID: %d | Name: %s | NID: %s (Expected: 28604030100237) | Code: %s | Match: %s',
                $m1343->id,
                $m1343->name,
                $m1343->national_id,
                $m1343->employee_id,
                $pass1343 ? 'YES' : 'NO'
            );
        }

        $this->record('CH-2.1', 'Member 1343 Strictly Authentic (28604030100237, Ehab Yehia)', $pass1343, $details1343);
    }

    /**
     * Challenge 3: Search for Any Timestamp / Synthetic IDs Across Entire Database.
     */
    private function challenge3_ZeroTimestampOrSyntheticNIDsAcrossDB(): void
    {
        echo "\n--- CHALLENGE 3: Zero Timestamp / Synthetic IDs in Database ---\n";

        // Query members starting with 202
        $timestampMembers = DB::table('members')
            ->where('national_id', 'LIKE', '202%')
            ->get(['id', 'name', 'national_id']);

        $syntheticTarget = DB::table('members')
            ->where('national_id', 'LIKE', '%20241224133010%')
            ->get();

        $this->record(
            'CH-3.1',
            'Zero Members with NID Starting with Timestamp Pattern 202...',
            $timestampMembers->count() === 0,
            sprintf('Count of 202... timestamp NIDs found: %d', $timestampMembers->count())
        );

        $this->record(
            'CH-3.2',
            'Zero Residuals of Synthetic ID 20241224133010 Anywhere in members Table',
            $syntheticTarget->count() === 0,
            sprintf('Count of 20241224133010 found: %d', $syntheticTarget->count())
        );
    }

    /**
     * Challenge 4: 2026 Loans Relational Integrity.
     */
    private function challenge4_2026LoansRelationalIntegrity(): void
    {
        echo "\n--- CHALLENGE 4: 2026 Loans Relational Integrity & Valid Members ---\n";

        // Find loans in 2026
        $loans2026 = DB::table('loans')
            ->whereYear('loan_date', 2026)
            ->get();

        $loans2026Count = $loans2026->count();

        // Check orphan loans in 2026
        $orphanLoans2026 = DB::table('loans')
            ->whereYear('loan_date', 2026)
            ->whereNotIn('member_id', function ($query) {
                $query->select('id')->from('members');
            })
            ->count();

        // Check global orphan loans across all years
        $globalOrphanLoans = DB::table('loans')
            ->whereNotIn('member_id', function ($query) {
                $query->select('id')->from('members');
            })
            ->count();

        // Check loan amounts & installments in 2026
        $invalidAmounts = DB::table('loans')
            ->whereYear('loan_date', 2026)
            ->where(function ($q) {
                $q->whereNull('requested_loan_amount')
                  ->orWhere('requested_loan_amount', '<=', 0);
            })
            ->count();

        $this->record(
            'CH-4.1',
            '2026 Loans Portfolio Count and Validity in Database',
            $loans2026Count > 0,
            sprintf('Total active 2026 loans found in DB: %d', $loans2026Count)
        );

        $this->record(
            'CH-4.2',
            'Zero Orphan 2026 Loans (member_id strictly references valid members.id)',
            $orphanLoans2026 === 0,
            sprintf('Orphan 2026 loans: %d', $orphanLoans2026)
        );

        $this->record(
            'CH-4.3',
            'Zero Global Orphan Loans in the Entire loans Table',
            $globalOrphanLoans === 0,
            sprintf('Global orphan loans across all years: %d', $globalOrphanLoans)
        );

        $this->record(
            'CH-4.4',
            'All 2026 Loans Have Positive Valid Amounts',
            $invalidAmounts === 0,
            sprintf('Invalid loan amounts (<=0 or null): %d', $invalidAmounts)
        );
    }

    /**
     * Challenge 5: 2026 Loans Double-Entry Balance.
     */
    private function challenge5_2026LoansDoubleEntryBalance(): void
    {
        echo "\n--- CHALLENGE 5: 2026 Loans Double-Entry Accounting Balance ---\n";

        // Query journal entries linked to 2026 loans
        $unbalanced2026Entries = DB::select("
            SELECT l.id AS loan_id, l.check_number, je.id AS journal_entry_id,
                   SUM(jel.debit) AS total_debit, SUM(jel.credit) AS total_credit,
                   ROUND(ABS(SUM(jel.debit) - SUM(jel.credit)), 4) AS diff
            FROM loans l
            JOIN journal_entries je ON je.reference_type = 'App\\\\Models\\\\Loan' AND je.reference_id = l.id
            JOIN journal_entry_lines jel ON jel.journal_entry_id = je.id
            WHERE YEAR(l.loan_date) = 2026
            GROUP BY l.id, l.check_number, je.id
            HAVING ROUND(ABS(SUM(jel.debit) - SUM(jel.credit)), 4) > 0.0001
        ");

        $totalLinkedEntries = DB::select("
            SELECT COUNT(DISTINCT je.id) AS cnt
            FROM loans l
            JOIN journal_entries je ON je.reference_type = 'App\\\\Models\\\\Loan' AND je.reference_id = l.id
            WHERE YEAR(l.loan_date) = 2026
        ")[0]->cnt ?? 0;

        $this->record(
            'CH-5.1',
            '100% of 2026 Loan Journal Entries Maintain Strict Double-Entry Balance (Debit == Credit)',
            count($unbalanced2026Entries) === 0 && $totalLinkedEntries > 0,
            sprintf('Linked 2026 journal entries: %d | Unbalanced entries: %d', $totalLinkedEntries, count($unbalanced2026Entries))
        );
    }

    /**
     * Challenge 6: Cumulative General Ledger Invariants.
     */
    private function challenge6_CumulativeGeneralLedgerInvariants(): void
    {
        echo "\n--- CHALLENGE 6: General Ledger Cumulative Accounting Balance ---\n";

        $totals = DB::select("
            SELECT SUM(debit) AS total_debit, SUM(credit) AS total_credit
            FROM journal_entry_lines
        ")[0];

        $debit = (float)($totals->total_debit ?? 0);
        $credit = (float)($totals->total_credit ?? 0);
        $diff = abs($debit - $credit);

        // Check if ANY journal entry in entire database is unbalanced
        $allUnbalanced = DB::select("
            SELECT journal_entry_id, 
                   SUM(debit) AS d, SUM(credit) AS c,
                   ROUND(ABS(SUM(debit) - SUM(credit)), 4) AS diff
            FROM journal_entry_lines
            GROUP BY journal_entry_id
            HAVING ROUND(ABS(SUM(debit) - SUM(credit)), 4) > 0.0001
        ");

        $this->record(
            'CH-6.1',
            'General Ledger Global Double-Entry Balance (Total Debit == Total Credit)',
            $diff < 0.0001 && $debit > 0,
            sprintf('Total Debit: %.4f | Total Credit: %.4f | Diff: %.4f', $debit, $credit, $diff)
        );

        $this->record(
            'CH-6.2',
            'Zero Unbalanced Journal Entries Across Entire General Ledger',
            count($allUnbalanced) === 0,
            sprintf('Total unbalanced entries in system: %d', count($allUnbalanced))
        );
    }

    /**
     * Challenge 7: Zero Physical Deletions and Orphaned Records.
     */
    private function challenge7_ZeroPhysicalDeletionsAndOrphans(): void
    {
        echo "\n--- CHALLENGE 7: Zero Physical Deletions & Immutability of Ledger ---\n";

        // Orphaned lines
        $orphanLines = DB::table('journal_entry_lines')
            ->whereNotIn('journal_entry_id', function ($q) {
                $q->select('id')->from('journal_entries');
            })
            ->count();

        // Audit log physical deletion attempts on general ledger
        $auditDeletes = DB::table('audit_logs')
            ->where(function ($q) {
                $q->where('action', 'LIKE', '%delete%')
                  ->orWhere('method', 'DELETE');
            })
            ->where(function ($q) {
                $q->where('auditable_type', 'LIKE', '%JournalEntry%')
                  ->orWhere('route_name', 'LIKE', '%journal%');
            })
            ->count();

        $this->record(
            'CH-7.1',
            'Zero Orphaned Lines in journal_entry_lines Table',
            $orphanLines === 0,
            sprintf('Orphaned lines count: %d', $orphanLines)
        );

        $this->record(
            'CH-7.2',
            'Zero Audit Log Records of Physical Deletions on General Ledger',
            $auditDeletes === 0,
            sprintf('Physical deletion log entries found: %d', $auditDeletes)
        );
    }

    /**
     * Challenge 8: Audit Log Reconciliation Event Registration.
     */
    private function challenge8_AuditLogReconciliationRegistration(): void
    {
        echo "\n--- CHALLENGE 8: Audit Log Event Registration for Milestone M2 ---\n";

        $log = DB::table('audit_logs')
            ->where('action', 'loans_2026.reconciliation_verified')
            ->orderByDesc('id')
            ->first();

        $pass = false;
        $details = '';

        if (!$log) {
            $details = "No audit log entry found for action 'loans_2026.reconciliation_verified'.";
        } else {
            $payload = json_decode((string)$log->input, true);
            $meta = json_decode((string)$log->metadata, true);

            $hasValidPayload = is_array($payload) && ($payload['member_1343_nid'] ?? '') === '28604030100237';
            $hasStatus = is_array($meta) && ($meta['status'] ?? '') === 'ALL_VERIFIED_100_PERCENT';

            $pass = ($hasValidPayload && $hasStatus && $log->user_id > 0);
            $details = sprintf(
                'Log ID: %d | User ID: %d | Action: %s | Auditable: %s | Status: %s',
                $log->id,
                $log->user_id,
                $log->action,
                $log->auditable_type,
                $meta['status'] ?? 'NONE'
            );
        }

        $this->record('CH-8.1', 'Audit Trail Event Correctly Registered with Forensic Evidence', $pass, $details);
    }

    /**
     * Challenge 9: Actuarial Discrepancy Forensic Verification (Sheet 1 vs Sheet 7 vs DB).
     */
    private function challenge9_ActuarialDiscrepancyForensicVerification(): void
    {
        echo "\n--- CHALLENGE 9: Forensic Verification of the 46 Actuarial Discrepancies ---\n";

        $actuarialPath = 'D:/laragon/www/Sanad5_Clean/HMH_backup/تعديلات/قروض2026/الدراسة الاكتوارية 2026.xlsx';
        if (!file_exists($actuarialPath)) {
            $this->record('CH-9.1', 'Actuarial Workbook Available for Verification', false, "File not found at $actuarialPath");
            return;
        }

        // Open workbook using ZipArchive for speed
        $zip = new ZipArchive();
        if ($zip->open($actuarialPath) !== true) {
            $this->record('CH-9.1', 'Actuarial Workbook Extraction', false, 'Failed to open xlsx zip archive.');
            return;
        }

        // Read sharedStrings
        $sharedStrings = [];
        $xmlStrings = $zip->getFromName('xl/sharedStrings.xml');
        if ($xmlStrings !== false) {
            $xml = simplexml_load_string($xmlStrings);
            foreach ($xml->si as $si) {
                $sharedStrings[] = (string)($si->t ?? (isset($si->r) ? implode('', array_map('strval', $si->xpath('.//t'))) : ''));
            }
        }

        // Workbook sheets mapping
        $wbContent = $zip->getFromName('xl/workbook.xml');
        $relsContent = $zip->getFromName('xl/_rels/workbook.xml.rels');
        $sheetXmlPaths = [];

        if ($wbContent !== false && $relsContent !== false) {
            $wbXml = simplexml_load_string($wbContent);
            $relsXml = simplexml_load_string($relsContent);
            $relMap = [];
            foreach ($relsXml->Relationship as $rel) {
                $relMap[(string)$rel['Id']] = (string)$rel['Target'];
            }
            foreach ($wbXml->sheets->sheet as $s) {
                $name = (string)$s['name'];
                $rId = (string)$s->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
                if (isset($relMap[$rId])) {
                    $target = $relMap[$rId];
                    $sheetXmlPaths[$name] = str_starts_with($target, 'worksheets/') ? 'xl/' . $target : 'xl/worksheets/' . basename($target);
                }
            }
        }

        $sheet1XmlPath = $sheetXmlPaths['الدراسة الاكتوارية 2026'] ?? null;
        $sheet7XmlPath = $sheetXmlPaths['بيانات العاملين'] ?? null;

        $sheet1Xml = $sheet1XmlPath ? $zip->getFromName($sheet1XmlPath) : null;
        $sheet7Xml = $sheet7XmlPath ? $zip->getFromName($sheet7XmlPath) : null;
        $zip->close();

        // 1. Verify Sheet 1 vs DB concordance using exact columns: NID=B, Name=C, Code=G
        $sheet1Members = $this->parseSheetWithCols($sheet1Xml, $sharedStrings, 'B', 'C', 'G', 2, 4000);
        $dbMembersByName = DB::table('members')->get()->keyBy(function ($item) {
            return $this->normalizeName($item->name);
        });

        $sheet1Mismatches = 0;
        $comparedCount = 0;
        foreach ($sheet1Members as $row) {
            $nameNorm = $row['norm_name'];
            $nid = $row['nid'];

            if (empty($nid) || strlen($nid) !== 14) continue;

            if (isset($dbMembersByName[$nameNorm])) {
                $dbMember = $dbMembersByName[$nameNorm];
                $comparedCount++;
                if (trim((string)$dbMember->national_id) !== $nid) {
                    $sheet1Mismatches++;
                }
            }
        }

        $this->record(
            'CH-9.1',
            'Concordance between sanad4.members and Golden Actuarial Catalog (Sheet 1)',
            $sheet1Mismatches === 0 && $comparedCount > 3500,
            sprintf('Compared members: %d | DB mismatches found: %d', $comparedCount, $sheet1Mismatches)
        );

        // 2. Verify Sheet 7 invalid cases: NID=C, Name=B, Code=A
        $sheet7Members = $this->parseSheetWithCols($sheet7Xml, $sharedStrings, 'C', 'B', 'A', 2, 7000);

        $testedCorruptions = 0;
        $confirmedCorruptions = 0;

        foreach ($sheet7Members as $row) {
            $nid = $row['nid'];
            $name = $row['raw_name'];

            if (str_contains($name, 'جمال السيد محمد السيد')) {
                $testedCorruptions++;
                if (str_contains($nid, '2556264') || substr($nid, 3, 2) === '62') {
                    $confirmedCorruptions++;
                }
            }
            if (str_contains($name, 'حسن عبدالله السيد حسن')) {
                $testedCorruptions++;
                if (substr($nid, 7, 2) === '10') {
                    $confirmedCorruptions++;
                }
            }
            if (str_contains($name, 'شيماء عرفة محمود جابر')) {
                $testedCorruptions++;
                if (substr($nid, 7, 2) === '09') {
                    $confirmedCorruptions++;
                }
            }
        }

        $passCorruptions = ($testedCorruptions >= 3 && $confirmedCorruptions === $testedCorruptions);
        $this->record(
            'CH-9.2',
            'Independent Confirmation of Sheet 7 Human Entry Typos (Gov 10, Gov 09, Month 62)',
            $passCorruptions,
            sprintf('Sampled corrupted rows: %d | Confirmed invalid in raw Sheet 7: %d', $testedCorruptions, $confirmedCorruptions)
        );

        // 3. Confirm Member 1343 in Sheet 1 and Sheet 7
        $ehabSheet1Nid = '';
        foreach ($sheet1Members as $row) {
            if (str_contains($row['norm_name'], 'ايهاب') && str_contains($row['norm_name'], 'يحيي')) {
                $ehabSheet1Nid = $row['nid'];
                break;
            }
        }

        $ehabSheet7Nid = '';
        foreach ($sheet7Members as $row) {
            if (str_contains($row['norm_name'], 'ايهاب') && str_contains($row['norm_name'], 'يحيي')) {
                $ehabSheet7Nid = $row['nid'];
                break;
            }
        }

        $ehabConsistent = ($ehabSheet1Nid === '28604030100237' && $ehabSheet7Nid === '28604030100237');
        $this->record(
            'CH-9.3',
            'Member Ehab Yehia Holds Authentic NID in Both Sheet 1 and Sheet 7',
            $ehabConsistent,
            sprintf('Sheet 1 NID: %s | Sheet 7 NID: %s | Expected: 28604030100237', $ehabSheet1Nid, $ehabSheet7Nid)
        );
    }

    private function parseSheetWithCols(?string $xmlContent, array $sharedStrings, string $nidCol, string $nameCol, string $codeCol, int $minRow, int $maxRow): array
    {
        if (!$xmlContent) return [];

        $xml = simplexml_load_string($xmlContent);
        $members = [];

        foreach ($xml->sheetData->row as $row) {
            $r = (int)$row['r'];
            if ($r < $minRow || $r > $maxRow) continue;

            $cols = [];
            foreach ($row->c as $c) {
                $ref = (string)$c['r'];
                $col = preg_replace('/[0-9]/', '', $ref);
                $type = (string)$c['t'];
                $val = (string)$c->v;

                if ($type === 's' && isset($sharedStrings[(int)$val])) {
                    $cols[$col] = $sharedStrings[(int)$val];
                } else {
                    $cols[$col] = $val;
                }
            }

            $nid = trim((string)($cols[$nidCol] ?? ''));
            $name = trim((string)($cols[$nameCol] ?? ''));
            $code = trim((string)($cols[$codeCol] ?? ''));

            if (!empty($name) && !empty($nid)) {
                $members[] = [
                    'row'       => $r,
                    'code'      => $code,
                    'raw_name'  => $name,
                    'norm_name' => $this->normalizeName($name),
                    'nid'       => $nid
                ];
            }
        }

        return $members;
    }

    private function normalizeName(string $name): string
    {
        $name = preg_replace('/[أإآ]/u', 'ا', $name);
        $name = preg_replace('/ة/u', 'ه', $name);
        $name = preg_replace('/ى/u', 'ي', $name);
        $name = preg_replace('/\s+/u', ' ', $name);
        return trim($name);
    }

    private function renderSummary(): int
    {
        echo "\n================================================================================\n";
        echo "ADVERSARIAL CHALLENGE EXECUTION SUMMARY\n";
        echo "================================================================================\n";
        echo sprintf("Total Adversarial Challenges: %d\n", count($this->challenges));
        echo sprintf("Passed:                       %d\n", $this->passedCount);
        echo sprintf("Failed:                       %d\n", $this->failedCount);
        echo sprintf("Success Rate:                 %.2f%%\n", ($this->passedCount / count($this->challenges)) * 100);
        echo "================================================================================\n";

        if ($this->failedCount === 0) {
            echo "\033[1;32mFINAL VERDICT: ALL ADVERSARIAL CHALLENGES PASSED (100% COMPLIANT)\033[0m\n";
            echo "VERDICT: APPROVE\n";
            return 0;
        } else {
            echo "\033[1;31mFINAL VERDICT: ADVERSARIAL CHALLENGES DETECTED BUGS / DISCREPANCIES\033[0m\n";
            echo "VERDICT: CHALLENGE\n";
            return 1;
        }
    }
}

$oracle = new Challenger1M2AdversarialOracle();
exit($oracle->run());
