<?php

declare(strict_types=1);

ini_set('memory_limit', '1024M');

echo "=== INDEPENDENT ADVERSARIAL CHALLENGE HARNESS ===\n\n";

$dbHost = '127.0.0.1';
$dbName = 'sanad4';
$dbUser = 'root';
$dbPass = '';

try {
    $pdo = new PDO("mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4", $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    echo "[OK] Connected to MySQL database `sanad4`.\n";
} catch (Exception $e) {
    echo "[FAIL] Could not connect to DB: " . $e->getMessage() . "\n";
    exit(1);
}

// 1. ADVERSARIAL DB SCAN: Leftover Timestamps in members
echo "\n--- 1. ADVERSARIAL DB SCAN: members.national_id ---\n";
$stmt = $pdo->query("SELECT id, name, national_id, employee_id FROM members WHERE national_id LIKE '202%'");
$suspects = $stmt->fetchAll();
echo "Members with national_id LIKE '202%': " . count($suspects) . "\n";
foreach ($suspects as $s) {
    echo "  - ID {$s['id']}: {$s['name']} | NID: {$s['national_id']} | Emp: {$s['employee_id']}\n";
}

$stmt2 = $pdo->query("SELECT id, name, national_id FROM members WHERE national_id REGEXP '^202[0-9]{11}$'");
$regexSuspects = $stmt2->fetchAll();
echo "Members matching regex '^202[0-9]{11}$': " . count($regexSuspects) . "\n";

// 2. CHECK MEMBER 1343 IN DB
echo "\n--- 2. VERIFY MEMBER 1343 IN DB ---\n";
$stmt1343 = $pdo->prepare("SELECT * FROM members WHERE id = 1343");
$stmt1343->execute();
$m1343 = $stmt1343->fetch();
if ($m1343) {
    echo "Member 1343 Found:\n";
    echo "  - Name:        " . $m1343['name'] . "\n";
    echo "  - National ID: " . $m1343['national_id'] . "\n";
    echo "  - Employee ID: " . ($m1343['employee_id'] ?? 'NULL') . "\n";
    echo "  - Status:      " . ($m1343['status'] ?? 'NULL') . "\n";
    $nidExpected = '28604030100237';
    if ($m1343['national_id'] === $nidExpected) {
        echo "  [PASS] Authentic NID matches exactly: {$nidExpected}\n";
    } else {
        echo "  [FAIL] NID MISMATCH! Expected {$nidExpected}, got {$m1343['national_id']}\n";
    }
} else {
    echo "  [FAIL] Member 1343 NOT FOUND in DB!\n";
}

// Check loans for member 1343
$stmtLoans1343 = $pdo->prepare("SELECT * FROM loans WHERE member_id = 1343");
$stmtLoans1343->execute();
$loans1343 = $stmtLoans1343->fetchAll();
echo "Loans for Member 1343: " . count($loans1343) . "\n";
foreach ($loans1343 as $l) {
    echo "  - Loan ID {$l['id']}: Date={$l['loan_date']} | Amount={$l['amount']} | Total={$l['total_with_interest']}\n";
}

// 3. EXCEL INSPECTION: قروض 2026_محدث_بالارقام_القومية.xlsx
echo "\n--- 3. EXCEL INSPECTION: قروض 2026_محدث_بالارقام_القومية.xlsx ---\n";
$excelPath = 'D:/laragon/www/Sanad5/Test/Backup/قروض 2026_محدث_بالارقام_القومية.xlsx';
if (!file_exists($excelPath)) {
    echo "[FAIL] File not found: {$excelPath}\n";
    exit(1);
}

$zip = new ZipArchive();
if ($zip->open($excelPath) !== true) {
    echo "[FAIL] Could not open zip {$excelPath}\n";
    exit(1);
}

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
echo "Shared strings loaded: " . count($strings) . "\n";

// Scan all shared strings for timestamps
$timestampSharedStrings = [];
foreach ($strings as $idx => $str) {
    $clean = trim($str);
    if (preg_match('/^202\d{11}$/', $clean)) {
        $timestampSharedStrings[] = ['idx' => $idx, 'val' => $clean];
    }
}
echo "Timestamp patterns in sharedStrings: " . count($timestampSharedStrings) . "\n";
if (count($timestampSharedStrings) > 0) {
    print_r($timestampSharedStrings);
}

// Read sheet 2026
$sheetXmlContent = $zip->getFromName('xl/worksheets/sheet1.xml');
$sheetXml = simplexml_load_string($sheetXmlContent);

$sumChecks = 0.0;
$sumLoans = 0.0;
$rowCount = 0;
$row1074Data = [];
$timestampNidsInSheet = [];

foreach ($sheetXml->sheetData->row as $row) {
    $rNum = (int)$row['r'];
    if ($rNum < 2 || $rNum > 1297) {
        continue;
    }
    $rowCount++;

    $cols = [];
    foreach ($row->c as $c) {
        $ref = (string)$c['r'];
        $col = preg_replace('/[0-9]/', '', $ref);
        $type = (string)$c['t'];
        $v = (string)$c->v;
        $val = ($type === 's') ? ($strings[(int)$v] ?? '') : $v;
        $cols[$col] = $val;
    }

    $fVal = isset($cols['F']) ? (float)$cols['F'] : 0.0;
    $gVal = isset($cols['G']) ? (float)$cols['G'] : 0.0;
    $sumChecks += $fVal;
    $sumLoans += $gVal;

    $nid = trim((string)($cols['AH'] ?? ''));
    if (preg_match('/^202\d{11}$/', $nid)) {
        $timestampNidsInSheet[] = ['row' => $rNum, 'name' => $cols['E'] ?? '', 'nid' => $nid];
    }

    if ($rNum === 1074) {
        $row1074Data = $cols;
    }
}

$zip->close();

echo "Rows scanned in active range (2..1297): {$rowCount}\n";
echo "Sum Checks (Col F): " . number_format($sumChecks, 2, '.', ',') . " EGP\n";
echo "Expected Checks:    25,941,000.00 EGP\n";
$checksMatch = (abs($sumChecks - 25941000.0) < 0.01);
echo "  [Checks Status]:  " . ($checksMatch ? "PASS" : "FAIL") . "\n";

echo "Sum Loans (Col G):  " . number_format($sumLoans, 2, '.', ',') . " EGP\n";
echo "Expected Loans:     33,132,862.50 EGP\n";
$loansMatch = (abs($sumLoans - 33132862.50) < 0.01);
echo "  [Loans Status]:   " . ($loansMatch ? "PASS" : "FAIL") . "\n";

echo "Timestamp NIDs in sheet: " . count($timestampNidsInSheet) . "\n";
if (count($timestampNidsInSheet) > 0) {
    print_r($timestampNidsInSheet);
}

echo "\n--- ROW 1074 (EHAB YEHIA ABDEL-AZIM) DETAILS ---\n";
echo "Row 1074 Cols:\n";
echo "  Col A (Serial):    " . ($row1074Data['A'] ?? '') . "\n";
echo "  Col B (Code):      " . ($row1074Data['B'] ?? '') . "\n";
echo "  Col C (Admin):     " . ($row1074Data['C'] ?? '') . "\n";
echo "  Col D (CheckDate): " . ($row1074Data['D'] ?? '') . "\n";
echo "  Col E (Name):      " . ($row1074Data['E'] ?? '') . "\n";
echo "  Col F (CheckAmt):  " . ($row1074Data['F'] ?? '') . "\n";
echo "  Col G (LoanTotal): " . ($row1074Data['G'] ?? '') . "\n";
echo "  Col AH (NID):      " . ($row1074Data['AH'] ?? '') . "\n";
echo "  Col AI (Status):   " . ($row1074Data['AI'] ?? '') . "\n";

$ehabExcelPassed = (($row1074Data['AH'] ?? '') === '28604030100237');
echo "  [Row 1074 NID Match]: " . ($ehabExcelPassed ? "PASS" : "FAIL") . "\n";

// 4. SCAN تقرير_مراجعة_وتدقيق_قروض_2026.xlsx FOR TIMESTAMPS
echo "\n--- 4. AUDIT REPORT SCAN: تقرير_مراجعة_وتدقيق_قروض_2026.xlsx ---\n";
$auditPath = 'D:/laragon/www/Sanad5/Test/Backup/تقرير_مراجعة_وتدقيق_قروض_2026.xlsx';
$zipAudit = new ZipArchive();
if ($zipAudit->open($auditPath) === true) {
    $ssAuditContent = $zipAudit->getFromName('xl/sharedStrings.xml');
    $auditTimestamps = [];
    if ($ssAuditContent !== false) {
        $xmlAudit = simplexml_load_string($ssAuditContent);
        foreach ($xmlAudit->si as $si) {
            $t = '';
            if (isset($si->t)) $t = (string)$si->t;
            elseif (isset($si->r)) { foreach ($si->r as $r) $t .= (string)$r->t; }
            if (preg_match('/^202\d{11}$/', trim($t))) {
                $auditTimestamps[] = trim($t);
            }
        }
    }
    $zipAudit->close();
    echo "Timestamp IDs in audit report: " . count($auditTimestamps) . "\n";
    if (count($auditTimestamps) > 0) {
        print_r($auditTimestamps);
    }
} else {
    echo "[FAIL] Could not open audit report.\n";
}

echo "\n=== END OF ADVERSARIAL CHALLENGE HARNESS ===\n";
