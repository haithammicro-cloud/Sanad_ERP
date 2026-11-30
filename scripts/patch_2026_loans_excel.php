<?php

/**
 * Patch & Audit 2026 Loans Excel Files
 * Milestone: M1 - 2026 Loans Excel Files Correction
 *
 * Target Files:
 * 1. D:\laragon\www\Sanad5_Clean\HMH_backup\تعديلات\قروض2026\قروض 2026_محدث_بالارقام_القومية.xlsx
 * 2. D:\laragon\www\Sanad5_Clean\HMH_backup\تعديلات\قروض2026\تقرير_مراجعة_وتدقيق_قروض_2026.xlsx
 *
 * Reference:
 * D:\laragon\www\Sanad5_Clean\HMH_backup\تعديلات\قروض2026\الدراسة الاكتوارية 2026.xlsx
 */

require_once __DIR__ . '/../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Cell\DataType;

ini_set('memory_limit', '2048M');
set_time_limit(300);

$baseDir = 'D:/laragon/www/Sanad5_Clean/HMH_backup/تعديلات/قروض2026';
$fileLoans = $baseDir . '/قروض 2026_محدث_بالارقام_القومية.xlsx';
$fileAudit = $baseDir . '/تقرير_مراجعة_وتدقيق_قروض_2026.xlsx';
$fileRef   = $baseDir . '/الدراسة الاكتوارية 2026.xlsx';
$agentBackupDir = 'D:/laragon/www/Sanad5/.agents/teamwork/worker_m1/backups';

$action = $argv[1] ?? '--all';

echo "=== 2026 Loans Excel Patch & Audit Tool ===\n";
echo "Action: $action\n";
echo "Time: " . date('Y-m-d H:i:s') . "\n\n";

if ($action === '--backup') {
    createBackups($baseDir, $fileLoans, $fileAudit, $agentBackupDir);
} elseif ($action === '--patch') {
    patchLoansFile($fileLoans);
    patchAuditFile($fileAudit);
} elseif ($action === '--verify') {
    verifyFiles($fileLoans, $fileAudit);
} elseif ($action === '--all') {
    createBackups($baseDir, $fileLoans, $fileAudit, $agentBackupDir);
    patchLoansFile($fileLoans);
    patchAuditFile($fileAudit);
    verifyFiles($fileLoans, $fileAudit);
} else {
    echo "Unknown action: $action\n";
    echo "Usage: php scripts/patch_2026_loans_excel.php [--backup|--patch|--verify|--all]\n";
    exit(1);
}

/**
 * Objective 1: Create backup copies of target files
 */
function createBackups(string $baseDir, string $fileLoans, string $fileAudit, string $agentBackupDir): void
{
    echo "--- [1] Creating Backups ---\n";
    if (!is_dir($agentBackupDir)) {
        mkdir($agentBackupDir, 0777, true);
    }

    $timestamp = date('Ymd_His');

    // 1. In original directory
    $backupLoans1 = $baseDir . "/قروض 2026_محدث_بالارقام_القومية.backup_{$timestamp}.xlsx";
    $backupAudit1 = $baseDir . "/تقرير_مراجعة_وتدقيق_قروض_2026.backup_{$timestamp}.xlsx";
    $backupLoansPreM1 = $baseDir . "/قروض 2026_محدث_بالارقام_القومية.backup_pre_m1.xlsx";
    $backupAuditPreM1 = $baseDir . "/تقرير_مراجعة_وتدقيق_قروض_2026.backup_pre_m1.xlsx";

    copy($fileLoans, $backupLoans1);
    copy($fileAudit, $backupAudit1);
    if (!file_exists($backupLoansPreM1)) {
        copy($fileLoans, $backupLoansPreM1);
    }
    if (!file_exists($backupAuditPreM1)) {
        copy($fileAudit, $backupAuditPreM1);
    }

    // 2. In agent workspace
    $backupLoansAgent = $agentBackupDir . "/قروض 2026_محدث_بالارقام_القومية.pre_patch.xlsx";
    $backupAuditAgent = $agentBackupDir . "/تقرير_مراجعة_وتدقيق_قروض_2026.pre_patch.xlsx";
    copy($fileLoans, $backupLoansAgent);
    copy($fileAudit, $backupAuditAgent);

    echo "Backups created successfully:\n";
    echo " - $backupLoansPreM1 (" . filesize($fileLoans) . " bytes)\n";
    echo " - $backupAuditPreM1 (" . filesize($fileAudit) . " bytes)\n";
    echo " - $backupLoansAgent\n";
    echo " - $backupAuditAgent\n\n";
}

/**
 * 40 Authentic National ID Replacements from Actuarial Study 2026
 */
function getTimestampReplacements(): array
{
    return [
        12 => ['name' => 'اسماعيل خالد اسماعيل خالد', 'old_nid' => '20241211111450', 'new_nid' => '28006172102551', 'source' => 'بيانات العاملين (صف 830)'],
        27 => ['name' => 'منصور طارق منصور يوسف', 'old_nid' => '20241103140910', 'new_nid' => '29105130101475', 'source' => 'بيانات العاملين (صف 5487)'],
        29 => ['name' => 'محسوب ربعى عبدالراضى محمد', 'old_nid' => '20241229115308', 'new_nid' => '26612172703058', 'source' => 'بيانات العاملين (صف 3979)'],
        61 => ['name' => 'ابراهيم محمد عبده احمد على', 'old_nid' => '20250120133800', 'new_nid' => '28310061303191', 'source' => 'بيانات العاملين (صف 86)'],
        94 => ['name' => 'احمد عبدالوهاب محمد احمد', 'old_nid' => '20240901113131', 'new_nid' => '26811011900379', 'source' => 'بيانات العاملين (صف 428)'],
        128 => ['name' => 'ابراهيم عبد العال على عبد العال', 'old_nid' => '20240828101845', 'new_nid' => '27609212500239', 'source' => 'بيانات العاملين (صف 55)'],
        172 => ['name' => 'حسن ابو الحسن حسن احمد', 'old_nid' => '20240902115410', 'new_nid' => '29311220100132', 'source' => 'بيانات العاملين (صف 1630)'],
        268 => ['name' => 'محمود صدقى محمود حسين', 'old_nid' => '20241029125400', 'new_nid' => '26805070100939', 'source' => 'بيانات العاملين (صف 5044)'],
        284 => ['name' => 'هشام محمود احمد مسلم حسن', 'old_nid' => '20250203113825', 'new_nid' => '27810200106974', 'source' => 'بيانات العاملين (صف 5863)'],
        334 => ['name' => 'رمضان كامل حسن احمد', 'old_nid' => '20240904142311', 'new_nid' => '26612182702416', 'source' => 'بيانات العاملين (صف 2216)'],
        343 => ['name' => 'حسين صلاح منصور صالح', 'old_nid' => '20250128110252', 'new_nid' => '27809141300852', 'source' => 'بيانات العاملين (صف 1727)'],
        375 => ['name' => 'رائد عطيه عبدالستار عطيه', 'old_nid' => '20240904111704', 'new_nid' => '27206142101571', 'source' => 'بيانات العاملين (صف 2056)'],
        377 => ['name' => 'ندى محمد محروس عبدالسلام', 'old_nid' => '20241105111856', 'new_nid' => '26910311600243', 'source' => 'بيانات العاملين (صف 5684)'],
        412 => ['name' => 'محمد لطفى عبدالعزيز عبدالعال', 'old_nid' => '20241027121209', 'new_nid' => '27510250105053', 'source' => 'بيانات العاملين (صف 4741)'],
        446 => ['name' => 'على قرنى على جاد عمران', 'old_nid' => '20241216122031', 'new_nid' => '26701252100951', 'source' => 'بيانات العاملين (صف 3490)'],
        447 => ['name' => 'سامح سلامه ابوالعنين مليجى', 'old_nid' => '20240908114008', 'new_nid' => '27506061401655', 'source' => 'بيانات العاملين (صف 2301)'],
        463 => ['name' => 'ياسر عمرو عبدالحميد عمرو', 'old_nid' => '20241111105952', 'new_nid' => '26906160200615', 'source' => 'بيانات العاملين (صف 6033)'],
        480 => ['name' => 'حماد سهيل خيرالله سرور', 'old_nid' => '20250121142340', 'new_nid' => '28001292100576', 'source' => 'بيانات العاملين (صف 1769)'],
        508 => ['name' => 'ابوبكر السيد احمد حسن', 'old_nid' => '20240828104408', 'new_nid' => '27208062100879', 'source' => 'بيانات العاملين (صف 116)'],
        570 => ['name' => 'عبدالقادر عبدالمعطى عبدالقادر محمد', 'old_nid' => '20240924100640', 'new_nid' => '27902271400832', 'source' => 'بيانات العاملين (صف 3189)'],
        584 => ['name' => 'محمد فوزى عبدالغنى نصر', 'old_nid' => '20241027115910', 'new_nid' => '26911102502079', 'source' => 'بيانات العاملين (صف 4726)'],
        626 => ['name' => 'ولاء علام محمد يوسف علام', 'old_nid' => '20241110141711', 'new_nid' => '27907091401921', 'source' => 'بيانات العاملين (صف 5977)'],
        647 => ['name' => 'صلاح جوده صلاح جوده', 'old_nid' => '20240911135256', 'new_nid' => '29403281400114', 'source' => 'بيانات العاملين (صف 2783)'],
        692 => ['name' => 'مفرح عاطف عواد محمد العسال', 'old_nid' => '20241229135344', 'new_nid' => '26809221400757', 'source' => 'بيانات العاملين (صف 5443)'],
        699 => ['name' => 'يونس مرسى يونس مرسى', 'old_nid' => '20241120101120', 'new_nid' => '27311102500293', 'source' => 'بيانات العاملين (صف 6103)'],
        715 => ['name' => 'محمد اسماعيل ابراهيم سليمان', 'old_nid' => '20241127141325', 'new_nid' => '27504040102558', 'source' => 'بيانات العاملين (صف 4076)'],
        743 => ['name' => 'محمد السيد بركات سعيد', 'old_nid' => '20241013135137', 'new_nid' => '27305271401334', 'source' => 'بيانات العاملين (صف 4097)'],
        793 => ['name' => 'محمد على عبدالرحمن على سليم', 'old_nid' => '20250112132532', 'new_nid' => '28505011901018', 'source' => 'بيانات العاملين (صف 4649)'],
        809 => ['name' => 'امير سعيد عبدالمنصف جمال الدين', 'old_nid' => '20240828130520', 'new_nid' => '29009081701713', 'source' => 'بيانات العاملين (صف 1125)'],
        840 => ['name' => 'محى الدين محمد الغريب ابراهيم', 'old_nid' => '20241030132742', 'new_nid' => '26804141200933', 'source' => 'بيانات العاملين (صف 5183)'],
        895 => ['name' => 'احمد أنور إبراهيم محمد', 'old_nid' => '20250204095621', 'new_nid' => '26710270104334', 'source' => 'بيانات العاملين (صف 186)'],
        934 => ['name' => 'محمد السيد محمود محمد شحاتة', 'old_nid' => '20241229125450', 'new_nid' => '27002270102314', 'source' => 'بيانات العاملين (صف 4117)'],
        982 => ['name' => 'محمد احمد حسين على السيد', 'old_nid' => '20241013121631', 'new_nid' => '27408262101216', 'source' => 'بيانات العاملين (صف 4029)'],
        1024 => ['name' => 'يحى مصطفى إبراهيم عبدالنبى', 'old_nid' => '20221204110040', 'new_nid' => '28210010108331', 'source' => 'بيانات العاملين (صف 6060)'],
        1043 => ['name' => 'سامح علم الدين محمد حسن', 'old_nid' => '20266118619121', 'new_nid' => '26901252501059', 'source' => 'بيانات العاملين (صف 2309)'],
        1045 => ['name' => 'مصطفى مجدى سيد محمد', 'old_nid' => '20241103113401', 'new_nid' => '27603262501211', 'source' => 'بيانات العاملين (صف 5369)'],
        1074 => ['name' => 'إيهاب يحيى عبدالعظيم حمودة', 'old_nid' => '20241224133010', 'new_nid' => '28604030100237', 'source' => 'الدراسة الاكتوارية 2026'],
        1108 => ['name' => 'رائد عطيه عبدالستار عطيه', 'old_nid' => '20240904111704', 'new_nid' => '27206142101571', 'source' => 'بيانات العاملين (صف 2056)'],
        1113 => ['name' => 'محمد عبدالفتاح سيد عبدالفتاح', 'old_nid' => '20241203121451', 'new_nid' => '28311172100032', 'source' => 'بيانات العاملين (صف 4550)'],
        1278 => ['name' => 'صلاح جوده صلاح جوده', 'old_nid' => '20240911135256', 'new_nid' => '29403281400114', 'source' => 'بيانات العاملين (صف 2783)'],
    ];
}

/**
 * 11 Invalid Format National ID Replacements
 */
function getInvalidFormatReplacements(): array
{
    return [
        45 => ['name' => 'باكينام علي جمال الدين طه', 'old_nid' => '25253608340121', 'new_nid' => '26804200100221', 'source' => 'التسويات 2026 (صف 1284)'],
        48 => ['name' => 'محمود حسنى الدمرداش السايح', 'old_nid' => '20043797744464', 'new_nid' => '27809140105011', 'source' => 'بيانات العاملين (صف 4999)'],
        53 => ['name' => 'سيد مبارك عثمان حميد', 'old_nid' => '21515277793706', 'new_nid' => '26806272700837', 'source' => 'بيانات العاملين (صف 2548)'],
        170 => ['name' => 'ابراهيم محمد احمد عبد النعيم', 'old_nid' => '27604210010939', 'new_nid' => '27604210101939', 'source' => 'بيانات العاملين (صف 79)'],
        237 => ['name' => 'رجب محمد رجب محمد', 'old_nid' => '23926414304379', 'new_nid' => '29009300106974', 'source' => 'التسويات 2026 (صف 2235)'],
        319 => ['name' => 'هدى محمد عبدالصمد يونس', 'old_nid' => '20423541670732', 'new_nid' => '27412143100063', 'source' => 'بيانات العاملين (صف 5786)'],
        499 => ['name' => 'ايمن صلاح محمد على رزق', 'old_nid' => '25869138913877', 'new_nid' => '27909220101754', 'source' => 'بيانات العاملين (صف 1208)'],
        757 => ['name' => 'احمد على محمد على', 'old_nid' => '20316124973592', 'new_nid' => '28610260200958', 'source' => 'التسويات 2026 (صف 243)'],
        931 => ['name' => 'احمد يوسف إبراهيم الشيخ', 'old_nid' => '20973543214785', 'new_nid' => '27005162101319', 'source' => 'بيانات العاملين (صف 647)'],
        1221 => ['name' => 'ايمن صلاح محمد على رزق', 'old_nid' => '25869138913877', 'new_nid' => '27909220101754', 'source' => 'بيانات العاملين (صف 1208)'],
        1268 => ['name' => 'احمد على محمد على', 'old_nid' => '20316124973592', 'new_nid' => '28610260200958', 'source' => 'التسويات 2026 (صف 243)'],
    ];
}

/**
 * 8 Severed Members
 */
function getSeveredMembers(): array
{
    return [
        3 => 'احمد جمال الدين غريب',
        4 => 'جمال محمد حسين مسعود',
        5 => 'محمود احمد يسن محمد',
        9 => 'محمد احمد امام احمد',
        11 => 'رافت محمود احمد',
        14 => 'امنيه بلال حسين بلال',
        953 => 'محمود محمد حامى مصطفى',
        1055 => 'سيد إبراهيم الدسوقى سيد',
    ];
}

/**
 * Objective 2: Patch `قروض 2026_محدث_بالارقام_القومية.xlsx`
 */
function patchLoansFile(string $fileLoans): void
{
    echo "--- [2] Patching: $fileLoans ---\n";
    $reader = IOFactory::createReaderForFile($fileLoans);
    $spreadsheet = $reader->load($fileLoans);
    $sheet = $spreadsheet->getSheetByName('2026');

    // 1. Patch 40 Synthetic Timestamps
    echo "Patching 40 synthetic timestamp NIDs...\n";
    $t2 = getTimestampReplacements();
    foreach ($t2 as $r => $info) {
        $sheet->getCell("AH$r")->setValueExplicit($info['new_nid'], DataType::TYPE_STRING);
        $sheet->getCell("AI$r")->setValueExplicit($info['source'], DataType::TYPE_STRING);
    }
    echo "  - Patched 40 rows.\n";

    // 2. Patch 11 Invalid Format NIDs
    echo "Patching 11 invalid format NIDs...\n";
    $t3 = getInvalidFormatReplacements();
    foreach ($t3 as $r => $info) {
        $sheet->getCell("AH$r")->setValueExplicit($info['new_nid'], DataType::TYPE_STRING);
        $sheet->getCell("AI$r")->setValueExplicit($info['source'], DataType::TYPE_STRING);
    }
    echo "  - Patched 11 rows.\n";

    // 3. Document 8 Severed Members
    echo "Configuring 8 severed members (Col AH blank, Col AI administrative review)...\n";
    $t4 = getSeveredMembers();
    foreach ($t4 as $r => $name) {
        $sheet->getCell("AH$r")->setValueExplicit('', DataType::TYPE_STRING);
        $sheet->getCell("AI$r")->setValueExplicit('سجل المراجعة الإدارية (طلب ملف ورقي)', DataType::TYPE_STRING);
    }
    echo "  - Configured 8 rows.\n";

    // 4. Verify Ehab Yehia row 1074 specifically
    $ehabName = (string)$sheet->getCell('E1074')->getValue();
    $ehabNid  = (string)$sheet->getCell('AH1074')->getValue();
    $ehabSrc  = (string)$sheet->getCell('AI1074')->getValue();
    echo "Specific Row 1074 Check: Name='$ehabName', NID='$ehabNid', Source='$ehabSrc'\n";
    if ($ehabNid !== '28604030100237' || $ehabSrc !== 'الدراسة الاكتوارية 2026') {
        throw new RuntimeException("Validation failed for Row 1074 (Ehab Yehia).");
    }

    // 5. Clean trailing empty rows 1298..1802
    $origHighest = $sheet->getHighestRow();
    if ($origHighest > 1297) {
        $countToRemove = $origHighest - 1298 + 1;
        echo "Cleaning trailing rows: removing $countToRemove rows (1298..$origHighest)...\n";
        $sheet->removeRow(1298, $countToRemove);
    }
    echo "New Highest Row: " . $sheet->getHighestRow() . "\n";

    // Adjust Table Range
    $tables = $sheet->getTableCollection();
    foreach ($tables as $tbl) {
        echo "Table: " . $tbl->getName() . " old range: " . $tbl->getRange() . "\n";
        $tbl->setRange('A1:AG1297');
        echo "Table: " . $tbl->getName() . " new range: " . $tbl->getRange() . "\n";
    }

    // Save patched file
    echo "Saving patched file...\n";
    $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
    $writer->save($fileLoans);
    echo "Patched $fileLoans successfully! (" . filesize($fileLoans) . " bytes)\n\n";
}

/**
 * Objective 3: Patch `تقرير_مراجعة_وتدقيق_قروض_2026.xlsx`
 */
function patchAuditFile(string $fileAudit): void
{
    echo "--- [3] Patching: $fileAudit ---\n";
    $reader = IOFactory::createReaderForFile($fileAudit);
    $spreadsheet = $reader->load($fileAudit);
    $sheet = $spreadsheet->getSheetByName('قروض منقطعة لتصحيح الاوضاع');

    if (!$sheet) {
        throw new RuntimeException("Worksheet 'قروض منقطعة لتصحيح الاوضاع' not found in $fileAudit");
    }

    echo "Sheet 'قروض منقطعة لتصحيح الاوضاع':\n";
    echo "  Row 12 Before: B12 = '" . $sheet->getCell('B12')->getValue() . "' (Name: '" . $sheet->getCell('C12')->getValue() . "')\n";
    echo "  Row 18 Before: B18 = '" . $sheet->getCell('B18')->getValue() . "' (Name: '" . $sheet->getCell('C18')->getValue() . "')\n";

    // Row 12: اسماعيل خالد -> 28006172102551
    $sheet->getCell('B12')->setValueExplicit('28006172102551', DataType::TYPE_STRING);

    // Row 18: منصور طارق -> 29105130101475
    $sheet->getCell('B18')->setValueExplicit('29105130101475', DataType::TYPE_STRING);

    echo "  Row 12 After: B12 = '" . $sheet->getCell('B12')->getValue() . "'\n";
    echo "  Row 18 After: B18 = '" . $sheet->getCell('B18')->getValue() . "'\n";

    $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
    $writer->save($fileAudit);
    echo "Patched $fileAudit successfully! (" . filesize($fileAudit) . " bytes)\n\n";
}

/**
 * Objective 4: Verification Suite
 */
function verifyFiles(string $fileLoans, string $fileAudit): void
{
    echo "--- [4] Running Verification Suite ---\n";
    $errors = [];

    // 1. Verify `قروض 2026_محدث_بالارقام_القومية.xlsx`
    echo "1. Inspecting $fileLoans ...\n";
    $reader = IOFactory::createReaderForFile($fileLoans);
    $ss = $reader->load($fileLoans);
    $s = $ss->getSheetByName('2026');

    $highestRow = $s->getHighestRow();
    echo "  - Highest Row: $highestRow (Expected: 1297)\n";
    if ($highestRow !== 1297) {
        $errors[] = "Highest row in sheet '2026' is $highestRow, expected 1297";
    }

    $validCount = 0;
    $severedCount = 0;
    $timestampCount = 0;
    $invalidCount = 0;

    $totalCheckAmount = 0.0;
    $totalLoanAmount = 0.0;

    for ($r = 2; $r <= $highestRow; $r++) {
        $nid = trim((string)$s->getCell("AH$r")->getValue());
        $status = trim((string)$s->getCell("AI$r")->getValue());
        $name = trim((string)$s->getCell("E$r")->getValue());
        $checkVal = (float)$s->getCell("F$r")->getValue();
        $loanVal  = (float)$s->getCell("G$r")->getValue();

        $totalCheckAmount += $checkVal;
        $totalLoanAmount += $loanVal;

        // Check if timestamp
        if (preg_match('/^202[0-9]{11}$/', $nid)) {
            $timestampCount++;
            $errors[] = "Timestamp NID '$nid' still found in Row $r ($name)";
        }

        if ($nid === '') {
            if ($status === 'سجل المراجعة الإدارية (طلب ملف ورقي)') {
                $severedCount++;
            } else {
                $errors[] = "Empty NID without proper administrative status in Row $r ($name)";
            }
        } elseif (preg_match('/^(2|3)[0-9]{13}$/', $nid)) {
            // Validate century, month, day
            $century = ($nid[0] === '2') ? '19' : '20';
            $year = $century . substr($nid, 1, 2);
            $month = (int)substr($nid, 3, 2);
            $day = (int)substr($nid, 5, 2);
            if ($month >= 1 && $month <= 12 && $day >= 1 && $day <= 31) {
                $validCount++;
            } else {
                $invalidCount++;
                $errors[] = "Invalid date in NID '$nid' at Row $r ($name)";
            }
        } else {
            $invalidCount++;
            $errors[] = "Invalid format NID '$nid' at Row $r ($name)";
        }
    }

    echo "  - Total Loan Rows Scanned: " . ($highestRow - 1) . "\n";
    echo "  - Valid 14-digit Egyptian NIDs: $validCount (Expected: 1288)\n";
    echo "  - Administrative Review Records: $severedCount (Expected: 8)\n";
    echo "  - Timestamp-like NIDs remaining: $timestampCount (Expected: 0)\n";
    echo "  - Invalid format NIDs remaining: $invalidCount (Expected: 0)\n";
    echo "  - Total Check Amount (Col F): " . number_format($totalCheckAmount, 2) . " EGP (Expected: 25,941,000.00)\n";
    echo "  - Total Loan Amount (Col G): " . number_format($totalLoanAmount, 2) . " EGP (Expected: 33,132,862.50)\n";

    if ($validCount !== 1288) {
        $errors[] = "Valid NID count is $validCount, expected 1288";
    }
    if ($severedCount !== 8) {
        $errors[] = "Severed member count is $severedCount, expected 8";
    }
    if ($timestampCount !== 0) {
        $errors[] = "$timestampCount timestamp NIDs remain in loans file";
    }
    if (abs($totalCheckAmount - 25941000.0) > 0.01) {
        $errors[] = "Total check amount mismatch: got $totalCheckAmount";
    }
    if (abs($totalLoanAmount - 33132862.5) > 0.01) {
        $errors[] = "Total loan amount mismatch: got $totalLoanAmount";
    }

    // Verify Ehab Yehia Row 1074
    $ehabName = (string)$s->getCell('E1074')->getValue();
    $ehabNid  = (string)$s->getCell('AH1074')->getValue();
    $ehabSrc  = (string)$s->getCell('AI1074')->getValue();
    echo "  - Ehab Yehia Check (Row 1074): Name='$ehabName', NID='$ehabNid', Source='$ehabSrc'\n";
    if ($ehabNid !== '28604030100237') {
        $errors[] = "Ehab Yehia NID is '$ehabNid', expected '28604030100237'";
    }
    if ($ehabSrc !== 'الدراسة الاكتوارية 2026') {
        $errors[] = "Ehab Yehia Source is '$ehabSrc', expected 'الدراسة الاكتوارية 2026'";
    }

    // 2. Verify `تقرير_مراجعة_وتدقيق_قروض_2026.xlsx`
    echo "\n2. Inspecting $fileAudit ...\n";
    $readerAudit = IOFactory::createReaderForFile($fileAudit);
    $ssAudit = $readerAudit->load($fileAudit);
    $sCut = $ssAudit->getSheetByName('قروض منقطعة لتصحيح الاوضاع');

    $r12Nid = (string)$sCut->getCell('B12')->getValue();
    $r12Name = (string)$sCut->getCell('C12')->getValue();
    $r18Nid = (string)$sCut->getCell('B18')->getValue();
    $r18Name = (string)$sCut->getCell('C18')->getValue();

    echo "  - Audit Row 12: Name='$r12Name', NID='$r12Nid' (Expected: 28006172102551)\n";
    echo "  - Audit Row 18: Name='$r18Name', NID='$r18Nid' (Expected: 29105130101475)\n";

    if ($r12Nid !== '28006172102551') {
        $errors[] = "Audit Row 12 NID is '$r12Nid', expected '28006172102551'";
    }
    if ($r18Nid !== '29105130101475') {
        $errors[] = "Audit Row 18 NID is '$r18Nid', expected '29105130101475'";
    }

    // Scan all sheets in audit file for any timestamps
    $auditTimestamps = 0;
    foreach ($ssAudit->getSheetNames() as $sheetName) {
        $ws = $ssAudit->getSheetByName($sheetName);
        for ($r = 1; $r <= $ws->getHighestRow(); $r++) {
            for ($c = 'A'; $c <= $ws->getHighestColumn(); $c++) {
                $val = (string)$ws->getCell($c . $r)->getValue();
                if (preg_match('/^202[0-9]{11}$/', $val)) {
                    $auditTimestamps++;
                    $errors[] = "Timestamp '$val' in audit sheet '$sheetName' cell {$c}{$r}";
                }
            }
        }
    }
    echo "  - Audit File Timestamps remaining: $auditTimestamps (Expected: 0)\n";
    if ($auditTimestamps !== 0) {
        $errors[] = "$auditTimestamps timestamp NIDs remain in audit file";
    }

    echo "\n=== Verification Summary ===\n";
    if (empty($errors)) {
        echo "VERIFICATION PASSED 100%! All assertions confirmed without any errors.\n\n";
    } else {
        echo "VERIFICATION FAILED with " . count($errors) . " errors:\n";
        foreach ($errors as $err) {
            echo " [ERROR] $err\n";
        }
        echo "\n";
        exit(1);
    }
}
