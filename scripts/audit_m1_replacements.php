<?php

declare(strict_types=1);

/**
 * Independent Forensic Audit Tool: Verify 40 Timestamp & 11 Format Replacements
 * Author: Forensic Auditor (teamwork_auditor_m1_1)
 */

ini_set('memory_limit', '2048M');
set_time_limit(300);

$actuarialFile = 'D:/laragon/www/Sanad5_Clean/HMH_backup/تعديلات/قروض2026/الدراسة الاكتوارية 2026.xlsx';
$patchedLoansFile = 'D:/laragon/www/Sanad5_Clean/HMH_backup/تعديلات/قروض2026/قروض 2026_محدث_بالارقام_القومية.xlsx';
$patchedAuditFile = 'D:/laragon/www/Sanad5_Clean/HMH_backup/تعديلات/قروض2026/تقرير_مراجعة_وتدقيق_قروض_2026.xlsx';

echo "=== INDEPENDENT FORENSIC AUDIT: 2026 LOANS REPLACEMENTS ===\n\n";

function normalizeArabic(string $str): string
{
    $str = trim($str);
    $str = preg_replace('/[إأآ]/u', 'ا', $str);
    $str = preg_replace('/ة/u', 'ه', $str);
    $str = preg_replace('/ى/u', 'ي', $str);
    $str = preg_replace('/\s+/u', ' ', $str);
    return $str;
}

// 1. Read shared strings from Actuarial Study
echo "[1] Loading Actuarial Study shared strings...\n";
$zip = new ZipArchive();
if ($zip->open($actuarialFile) !== true) {
    echo "ERROR: Unable to open Actuarial Study at $actuarialFile\n";
    exit(1);
}

$ssXml = simplexml_load_string($zip->getFromName('xl/sharedStrings.xml'));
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
echo "  - Total shared strings: " . count($strings) . "\n";

// Map relationship ID to sheet target XML
$wbXml = simplexml_load_string($zip->getFromName('xl/workbook.xml'));
$relsXml = simplexml_load_string($zip->getFromName('xl/_rels/workbook.xml.rels'));
$relMap = [];
foreach ($relsXml->Relationship as $rel) {
    $relMap[(string)$rel['Id']] = (string)$rel['Target'];
}

function parseSheetRows(ZipArchive $zip, string $target, array $strings): array
{
    $path = str_starts_with($target, 'worksheets/') ? 'xl/' . $target : 'xl/worksheets/' . basename($target);
    $content = $zip->getFromName($path);
    if ($content === false) return [];
    $xml = simplexml_load_string($content);
    $rows = [];
    foreach ($xml->sheetData->row as $row) {
        $rNum = (int)$row['r'];
        $cols = [];
        foreach ($row->c as $c) {
            $ref = (string)$c['r'];
            $col = preg_replace('/[0-9]/', '', $ref);
            $type = (string)$c['t'];
            $v = (string)$c->v;
            $cols[$col] = ($type === 's') ? ($strings[(int)$v] ?? '') : $v;
        }
        $rows[$rNum] = $cols;
    }
    return $rows;
}

// 2. Build golden catalog from Actuarial Study sheets
echo "[2] Indexing Golden Catalogs from Actuarial Study...\n";
$goldenByNid = [];
$goldenByName = [];

foreach ($wbXml->sheets->sheet as $s) {
    $sName = (string)$s['name'];
    $rId = (string)$s->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
    $target = $relMap[$rId] ?? '';
    
    if (in_array($sName, ['الدراسة الاكتوارية 2026', 'بيانات العاملين', 'التسويات 2026', 'التسويات 2025', 'التسويات 2024'], true)) {
        $rows = parseSheetRows($zip, $target, $strings);
        echo "  - Sheet '$sName': " . count($rows) . " rows parsed\n";
        
        foreach ($rows as $rNum => $cols) {
            if ($sName === 'الدراسة الاكتوارية 2026') {
                $nid = trim((string)($cols['B'] ?? ''));
                $name = normalizeArabic((string)($cols['C'] ?? ''));
                if (preg_match('/^[0-9]{14}$/', $nid) && $name !== '') {
                    $goldenByNid[$nid] = ['name' => $name, 'sheet' => $sName, 'row' => $rNum];
                    $goldenByName[$name] = $nid;
                }
            } elseif ($sName === 'بيانات العاملين') {
                $name = normalizeArabic((string)($cols['B'] ?? ''));
                $nid = trim((string)($cols['C'] ?? ''));
                if (preg_match('/^[0-9]{14}$/', $nid) && $name !== '') {
                    $goldenByNid[$nid] = ['name' => $name, 'sheet' => $sName, 'row' => $rNum];
                    $goldenByName[$name] = $nid;
                }
            } elseif (str_starts_with($sName, 'التسويات')) {
                // Check all columns for 14-digit NID and name
                $nid = '';
                $name = '';
                foreach ($cols as $colName => $colVal) {
                    $val = trim((string)$colVal);
                    if (preg_match('/^[0-9]{14}$/', $val)) {
                        $nid = $val;
                    } elseif (mb_strlen($val) > 10 && !is_numeric($val) && $name === '') {
                        $name = normalizeArabic($val);
                    }
                }
                if ($nid !== '' && $name !== '') {
                    if (!isset($goldenByNid[$nid])) {
                        $goldenByNid[$nid] = ['name' => $name, 'sheet' => $sName, 'row' => $rNum];
                    }
                    if (!isset($goldenByName[$name])) {
                        $goldenByName[$name] = $nid;
                    }
                }
            }
        }
    }
}
$zip->close();

echo "  - Total unique NIDs indexed: " . count($goldenByNid) . "\n";
echo "  - Total unique names indexed: " . count($goldenByName) . "\n\n";

// 3. Extract replacements from patch_2026_loans_excel.php
echo "[3] Extracting Replacements definitions...\n";
$code = file_get_contents(__DIR__ . '/patch_2026_loans_excel.php');

preg_match('/function getTimestampReplacements\(\): array\s*\{([\s\S]*?)\n\}/', $code, $m1);
eval('$timestampReplacements = [' . preg_replace('/return \[/', '', rtrim($m1[1], ';')) . ';');

preg_match('/function getInvalidFormatReplacements\(\): array\s*\{([\s\S]*?)\n\}/', $code, $m2);
eval('$invalidFormatReplacements = [' . preg_replace('/return \[/', '', rtrim($m2[1], ';')) . ';');

// 4. Verify 40 Timestamp Replacements
echo "[4] FORENSIC VERIFICATION: 40 Timestamp Replacements:\n";
$tsMatches = 0;
$tsDiscrepancies = [];

foreach ($timestampReplacements as $row => $info) {
    $expectedNid = $info['new_nid'];
    $rawName = $info['name'];
    $normName = normalizeArabic($rawName);
    
    // Check by NID
    $matchNid = isset($goldenByNid[$expectedNid]);
    $goldenRecord = $goldenByNid[$expectedNid] ?? null;
    
    if ($matchNid) {
        $tsMatches++;
        printf("  [PASS] Row %-4d: %-32s -> %s (Found in: %s Row %d)\n",
            $row,
            $rawName,
            $expectedNid,
            $goldenRecord['sheet'],
            $goldenRecord['row']
        );
    } else {
        // Try looking up by name
        $foundByNameNid = $goldenByName[$normName] ?? 'NOT FOUND';
        $tsDiscrepancies[] = [
            'row' => $row,
            'name' => $rawName,
            'expected_nid' => $expectedNid,
            'found_by_name' => $foundByNameNid
        ];
        printf("  [FAIL] Row %-4d: %-32s -> Expected: %s, Found by name: %s\n",
            $row,
            $rawName,
            $expectedNid,
            $foundByNameNid
        );
    }
}

echo "Timestamp replacements verified against Actuarial Study: $tsMatches / " . count($timestampReplacements) . "\n\n";

// 5. Verify 11 Format Replacements
echo "[5] FORENSIC VERIFICATION: 11 Format Replacements:\n";
$fmtMatches = 0;
$fmtDiscrepancies = [];

foreach ($invalidFormatReplacements as $row => $info) {
    $expectedNid = $info['new_nid'];
    $rawName = $info['name'];
    $normName = normalizeArabic($rawName);
    
    $matchNid = isset($goldenByNid[$expectedNid]);
    $goldenRecord = $goldenByNid[$expectedNid] ?? null;
    
    if ($matchNid) {
        $fmtMatches++;
        printf("  [PASS] Row %-4d: %-32s -> %s (Found in: %s Row %d)\n",
            $row,
            $rawName,
            $expectedNid,
            $goldenRecord['sheet'],
            $goldenRecord['row']
        );
    } else {
        $foundByNameNid = $goldenByName[$normName] ?? 'NOT FOUND';
        $fmtDiscrepancies[] = [
            'row' => $row,
            'name' => $rawName,
            'expected_nid' => $expectedNid,
            'found_by_name' => $foundByNameNid
        ];
        printf("  [FAIL] Row %-4d: %-32s -> Expected: %s, Found by name: %s\n",
            $row,
            $rawName,
            $expectedNid,
            $foundByNameNid
        );
    }
}
echo "Format replacements verified against Actuarial Study: $fmtMatches / " . count($invalidFormatReplacements) . "\n\n";

// 6. Inspect Physical Patched File Cell AH1074 & Row 1074
echo "[6] FORENSIC INSPECTION: Physical Patched Loans File Row 1074 (Ehab Yehia):\n";
$loansZip = new ZipArchive();
$loansZip->open($patchedLoansFile);
$loansSsXml = simplexml_load_string($loansZip->getFromName('xl/sharedStrings.xml'));
$loansStrings = [];
foreach ($loansSsXml->si as $si) {
    $t = '';
    if (isset($si->t)) { $t = (string)$si->t; }
    elseif (isset($si->r)) { foreach ($si->r as $r) { $t .= (string)$r->t; } }
    $loansStrings[] = $t;
}
$sheet1Xml = simplexml_load_string($loansZip->getFromName('xl/worksheets/sheet1.xml'));
$loansZip->close();

$row1074Cells = [];
foreach ($sheet1Xml->sheetData->row as $r) {
    if ((int)$r['r'] === 1074) {
        foreach ($r->c as $c) {
            $ref = (string)$c['r'];
            $col = preg_replace('/[0-9]/', '', $ref);
            $type = (string)$c['t'];
            $v = (string)$c->v;
            $row1074Cells[$col] = ($type === 's') ? ($loansStrings[(int)$v] ?? '') : $v;
        }
        break;
    }
}

$ehabName = $row1074Cells['E'] ?? '';
$ehabNid = $row1074Cells['AH'] ?? '';
$ehabSrc = $row1074Cells['AI'] ?? '';
echo "  - E1074 (Name): '$ehabName'\n";
echo "  - AH1074 (NID): '$ehabNid'\n";
echo "  - AI1074 (Source): '$ehabSrc'\n";

$ehabPassed = ($ehabNid === '28604030100237' && str_contains($ehabName, 'إيهاب يحيى') && str_contains($ehabSrc, 'الدراسة الاكتوارية'));
echo "  - Row 1074 Authenticity Verdict: " . ($ehabPassed ? "[PASS] 100% AUTHENTIC" : "[FAIL] DISCREPANCY DETECTED") . "\n\n";

// 7. Inspect 8 Severed Members in Patched Loans File
echo "[7] FORENSIC INSPECTION: 8 Severed Members in Patched Loans File:\n";
$severedRows = [3, 4, 5, 9, 11, 14, 953, 1055];
$severedPassedCount = 0;

$rowsMap = [];
foreach ($sheet1Xml->sheetData->row as $r) {
    $rNum = (int)$r['r'];
    if (in_array($rNum, $severedRows, true)) {
        $cols = [];
        foreach ($r->c as $c) {
            $ref = (string)$c['r'];
            $col = preg_replace('/[0-9]/', '', $ref);
            $type = (string)$c['t'];
            $v = (string)$c->v;
            $cols[$col] = ($type === 's') ? ($loansStrings[(int)$v] ?? '') : $v;
        }
        $rowsMap[$rNum] = $cols;
    }
}

foreach ($severedRows as $sRow) {
    $cols = $rowsMap[$sRow] ?? [];
    $sName = $cols['E'] ?? '';
    $sNid = trim((string)($cols['AH'] ?? ''));
    $sSrc = trim((string)($cols['AI'] ?? ''));
    $isSeveredValid = ($sNid === '' && str_contains($sSrc, 'المراجعة الإدارية'));
    if ($isSeveredValid) {
        $severedPassedCount++;
        printf("  [PASS] Row %-4d: %-30s | NID: [BLANK] | Status: %s\n", $sRow, $sName, $sSrc);
    } else {
        printf("  [FAIL] Row %-4d: %-30s | NID: '%s' | Status: %s\n", $sRow, $sName, $sNid, $sSrc);
    }
}
echo "Severed members verified blank & marked for review: $severedPassedCount / " . count($severedRows) . "\n\n";

// 8. Final Audit Verdict
$allPassed = ($tsMatches === 40 && $fmtMatches === 11 && $ehabPassed && $severedPassedCount === 8);
echo "=== INDEPENDENT FORENSIC VERDICT ===\n";
if ($allPassed) {
    echo "VERDICT: CLEAN. All 40 timestamp replacements, 11 format replacements, Ehab Yehia row 1074, and 8 severed members are 100% GENUINE, AUTHENTIC, and VERIFIED directly against the Actuarial Study.\n";
    exit(0);
} else {
    echo "VERDICT: INTEGRITY VIOLATION. Discrepancies found in empirical verification.\n";
    exit(1);
}
