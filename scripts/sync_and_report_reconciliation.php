<?php

declare(strict_types=1);

/**
 * ============================================================================
 * 2026 Loans Portfolio Synchronization & Forensic Report Generator Helper
 * نظام سند المالي - صندوق التأمين الخاص للعاملين بالهيئة العامة للطرق والكباري
 * ============================================================================
 * 
 * Objectives:
 * 1. Synchronize corrected 2026 loan workbooks from Sanad5_Clean to Sanad5/Test/Backup.
 * 2. Generate SHA-256 checksums and verify cryptographic byte equality.
 * 3. Extract exact records for all 40 timestamps, 11 invalid NIDs, and 8 severed members.
 * 4. Verify database sanad4 invariants, double-entry ledger balance, and zero timestamps.
 * 5. Generate comprehensive markdown tables and data for forensic reporting.
 * 
 * Usage:
 *   php scripts/sync_and_report_reconciliation.php --sync
 *   php scripts/sync_and_report_reconciliation.php --extract
 *   php scripts/sync_and_report_reconciliation.php --generate-report
 *   php scripts/sync_and_report_reconciliation.php --all
 */

require_once __DIR__ . '/../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

ini_set('memory_limit', '2048M');
set_time_limit(300);

class SyncAndReportReconciliation
{
    private string $sourceDir = 'D:/laragon/www/Sanad5_Clean/HMH_backup/تعديلات/قروض2026';
    private string $destDir   = 'D:/laragon/www/Sanad5/Test/Backup';
    private string $reportPath = 'D:/laragon/www/Sanad5/docs/reports/FORENSIC_RECONCILIATION_REPORT_2026_LOANS.md';

    private ?PDO $pdo = null;

    private const TIMESTAMP_MAP = [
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

    private const INVALID_FORMAT_MAP = [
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

    private const SEVERED_ROWS = [3, 4, 5, 9, 11, 14, 953, 1055];

    public function __construct()
    {
        $this->initDatabase();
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
        } catch (Throwable $e) {
            echo "Warning: Database connection failed: " . $e->getMessage() . "\n";
        }
    }

    public function syncDirectories(): array
    {
        echo "=== [1] Synchronizing Workbooks from Sanad5_Clean to Sanad5/Test/Backup ===\n";
        if (!is_dir($this->destDir)) {
            mkdir($this->destDir, 0777, true);
        }

        $filesToSync = [
            'قروض 2026_محدث_بالارقام_القومية.xlsx',
            'تقرير_مراجعة_وتدقيق_قروض_2026.xlsx',
            'الدراسة الاكتوارية 2026.xlsx',
            'قروض 2026.xlsx',
        ];

        $syncResults = [];

        foreach ($filesToSync as $filename) {
            $srcPath  = $this->sourceDir . '/' . $filename;
            $destPath = $this->destDir . '/' . $filename;

            if (!file_exists($srcPath)) {
                echo " [SKIP] Source file not found: $srcPath\n";
                continue;
            }

            // Copy file
            copy($srcPath, $destPath);

            $srcHash  = hash_file('sha256', $srcPath);
            $destHash = hash_file('sha256', $destPath);
            $srcSize  = filesize($srcPath);
            $destSize = filesize($destPath);

            $matched = ($srcHash === $destHash && $srcSize === $destSize);

            // Write .sha256 companion file
            $shaFile = $destPath . '.sha256';
            file_put_contents($shaFile, "$destHash  $filename\n");

            $syncResults[$filename] = [
                'src_path'  => $srcPath,
                'dest_path' => $destPath,
                'src_size'  => $srcSize,
                'dest_size' => $destSize,
                'sha256'    => $destHash,
                'matched'   => $matched,
            ];

            echo sprintf(
                " - %s: %s (%s bytes) [SHA-256: %s] -> %s\n",
                $filename,
                $matched ? "SYNCED & VERIFIED" : "MISMATCH",
                number_format($destSize),
                $destHash,
                $matched ? "OK" : "FAIL"
            );
        }

        return $syncResults;
    }

    public function extractDetailedRecords(): array
    {
        echo "\n=== [2] Extracting Detailed Records from Patched Loans Workbook ===\n";
        $loansFile = $this->destDir . '/قروض 2026_محدث_بالارقام_القومية.xlsx';
        if (!file_exists($loansFile)) {
            $loansFile = $this->sourceDir . '/قروض 2026_محدث_بالارقام_القومية.xlsx';
        }

        $reader = IOFactory::createReaderForFile($loansFile);
        $spreadsheet = $reader->load($loansFile);
        $sheet = $spreadsheet->getSheetByName('2026');

        $extracted40 = [];
        foreach (self::TIMESTAMP_MAP as $row => $info) {
            $code       = (string)$sheet->getCell("B$row")->getValue();
            $branchCode = (string)$sheet->getCell("C$row")->getValue();
            $branchName = (string)$sheet->getCell("D$row")->getValue();
            $name       = (string)$sheet->getCell("E$row")->getValue();
            $checkAmt   = (float)$sheet->getCell("F$row")->getValue();
            $loanAmt    = (float)$sheet->getCell("G$row")->getValue();
            $nid        = (string)$sheet->getCell("AH$row")->getValue();
            $source     = (string)$sheet->getCell("AI$row")->getValue();

            $extracted40[] = [
                'row'        => $row,
                'code'       => $code,
                'branch'     => $branchName,
                'name'       => $name,
                'check_amt'  => $checkAmt,
                'loan_amt'   => $loanAmt,
                'old_nid'    => $info['old_nid'],
                'new_nid'    => $nid,
                'source'     => $source,
            ];
        }

        $extracted11 = [];
        foreach (self::INVALID_FORMAT_MAP as $row => $info) {
            $code       = (string)$sheet->getCell("B$row")->getValue();
            $branchCode = (string)$sheet->getCell("C$row")->getValue();
            $branchName = (string)$sheet->getCell("D$row")->getValue();
            $name       = (string)$sheet->getCell("E$row")->getValue();
            $checkAmt   = (float)$sheet->getCell("F$row")->getValue();
            $loanAmt    = (float)$sheet->getCell("G$row")->getValue();
            $nid        = (string)$sheet->getCell("AH$row")->getValue();
            $source     = (string)$sheet->getCell("AI$row")->getValue();

            $extracted11[] = [
                'row'        => $row,
                'code'       => $code,
                'branch'     => $branchName,
                'name'       => $name,
                'check_amt'  => $checkAmt,
                'loan_amt'   => $loanAmt,
                'old_nid'    => $info['old_nid'],
                'new_nid'    => $nid,
                'source'     => $source,
            ];
        }

        $extracted8 = [];
        foreach (self::SEVERED_ROWS as $row) {
            $code       = (string)$sheet->getCell("B$row")->getValue();
            $branchCode = (string)$sheet->getCell("C$row")->getValue();
            $branchName = (string)$sheet->getCell("D$row")->getValue();
            $name       = (string)$sheet->getCell("E$row")->getValue();
            $checkAmt   = (float)$sheet->getCell("F$row")->getValue();
            $loanAmt    = (float)$sheet->getCell("G$row")->getValue();
            $nid        = (string)$sheet->getCell("AH$row")->getValue();
            $source     = (string)$sheet->getCell("AI$row")->getValue();

            $extracted8[] = [
                'row'        => $row,
                'code'       => $code,
                'branch'     => $branchName,
                'name'       => $name,
                'check_amt'  => $checkAmt,
                'loan_amt'   => $loanAmt,
                'nid'        => $nid,
                'status'     => $source,
            ];
        }

        // Dedicated Ehab Yehia info (Row 1074)
        $ehabRow = 1074;
        $ehabData = [
            'row'        => $ehabRow,
            'code'       => (string)$sheet->getCell("B$ehabRow")->getValue(),
            'branch'     => (string)$sheet->getCell("D$ehabRow")->getValue(),
            'name'       => (string)$sheet->getCell("E$ehabRow")->getValue(),
            'check_amt'  => (float)$sheet->getCell("F$ehabRow")->getValue(),
            'loan_amt'   => (float)$sheet->getCell("G$ehabRow")->getValue(),
            'old_nid'    => '20241224133010',
            'new_nid'    => (string)$sheet->getCell("AH$ehabRow")->getValue(),
            'source'     => (string)$sheet->getCell("AI$ehabRow")->getValue(),
        ];

        // Overall financial sums across rows 2..1297
        $highestRow = $sheet->getHighestRow();
        $totalCheck = 0.0;
        $totalLoan  = 0.0;
        for ($r = 2; $r <= $highestRow; $r++) {
            $totalCheck += (float)$sheet->getCell("F$r")->getValue();
            $totalLoan  += (float)$sheet->getCell("G$r")->getValue();
        }

        return [
            'extracted40' => $extracted40,
            'extracted11' => $extracted11,
            'extracted8'  => $extracted8,
            'ehabData'    => $ehabData,
            'highestRow'  => $highestRow,
            'totalCheck'  => $totalCheck,
            'totalLoan'   => $totalLoan,
        ];
    }

    public function queryDatabaseAudit(): array
    {
        echo "\n=== [3] Querying Database sanad4 Forensic Invariants ===\n";
        if (!$this->pdo) {
            return ['status' => 'DB_UNAVAILABLE'];
        }

        // 1. Ehab Yehia member record
        $stmt = $this->pdo->prepare("SELECT * FROM members WHERE id = 1343 OR national_id = '28604030100237' LIMIT 1");
        $stmt->execute();
        $ehabMember = $stmt->fetch();

        // 2. Count timestamps in members table
        $stmt = $this->pdo->query("SELECT COUNT(*) as cnt FROM members WHERE national_id LIKE '202%'");
        $timestampMembersCount = (int)$stmt->fetch()['cnt'];

        // 3. Count total members
        $stmt = $this->pdo->query("SELECT COUNT(*) as cnt FROM members");
        $totalMembers = (int)$stmt->fetch()['cnt'];

        // 4. 2026 Loans count
        $stmt = $this->pdo->query("SELECT COUNT(*) as cnt FROM loans WHERE YEAR(loan_date) = 2026");
        $loans2026Count = (int)$stmt->fetch()['cnt'];

        // 5. Unbalanced journal entries for 2026 loans
        $stmt = $this->pdo->query("
            SELECT COUNT(*) as cnt FROM (
                SELECT l.id AS loan_id, je.id AS journal_entry_id, 
                       ROUND(SUM(jel.debit), 2) AS deb, ROUND(SUM(jel.credit), 2) AS cred
                FROM loans l
                JOIN journal_entries je ON je.reference_type = 'App\\\\Models\\\\Loan' AND je.reference_id = l.id
                JOIN journal_entry_lines jel ON jel.journal_entry_id = je.id
                WHERE YEAR(l.loan_date) = 2026
                GROUP BY l.id, je.id
                HAVING ABS(SUM(jel.debit) - SUM(jel.credit)) > 0.0001
            ) as t
        ");
        $unbalancedLoansCount = (int)$stmt->fetch()['cnt'];

        // 6. General Ledger Total Debit and Credit
        $stmt = $this->pdo->query("
            SELECT 
                ROUND(SUM(debit), 4) as total_debit,
                ROUND(SUM(credit), 4) as total_credit,
                ROUND(ABS(SUM(debit) - SUM(credit)), 4) as diff
            FROM journal_entry_lines
        ");
        $glBalance = $stmt->fetch();

        // 7. Audit log entries count
        $stmt = $this->pdo->query("SELECT COUNT(*) as cnt FROM audit_logs");
        $auditLogsCount = (int)$stmt->fetch()['cnt'];

        return [
            'ehabMember'            => $ehabMember,
            'timestampMembersCount' => $timestampMembersCount,
            'totalMembers'          => $totalMembers,
            'loans2026Count'        => $loans2026Count,
            'unbalancedLoansCount'  => $unbalancedLoansCount,
            'glBalance'             => $glBalance,
            'auditLogsCount'        => $auditLogsCount,
        ];
    }
}

$app = new SyncAndReportReconciliation();
$action = $argv[1] ?? '--all';

if ($action === '--sync' || $action === '--all') {
    $syncResults = $app->syncDirectories();
}

if ($action === '--extract' || $action === '--all') {
    $records = $app->extractDetailedRecords();
    $dbAudit = $app->queryDatabaseAudit();
    file_put_contents(__DIR__ . '/reconciliation_extracted_data.json', json_encode([
        'records' => $records,
        'dbAudit' => $dbAudit,
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    echo "Extracted data saved to scripts/reconciliation_extracted_data.json\n";
}
