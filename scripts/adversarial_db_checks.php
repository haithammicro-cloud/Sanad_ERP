<?php

declare(strict_types=1);

$db = new PDO('mysql:host=127.0.0.1;dbname=sanad4;charset=utf8mb4', 'root', '');

// Orphaned loans
$orphaned = $db->query('SELECT COUNT(*) FROM loans WHERE member_id NOT IN (SELECT id FROM members)')->fetchColumn();
echo "Orphaned loans (missing member): " . $orphaned . "\n";

// 2026 Loans count and stats using proper columns
$stats = $db->query("
    SELECT COUNT(*) as cnt, 
           SUM(requested_loan_amount) as sum_req, 
           SUM(total_amount_with_interest) as sum_tot
    FROM loans 
    WHERE YEAR(loan_date) = 2026
")->fetch(PDO::FETCH_ASSOC);

echo "2026 Loans in DB:\n";
echo "  - Count: " . $stats['cnt'] . "\n";
echo "  - Sum Requested Loan Amount: " . number_format((float)($stats['sum_req'] ?? 0), 2) . " EGP\n";
echo "  - Sum Total with Interest:   " . number_format((float)($stats['sum_tot'] ?? 0), 2) . " EGP\n";

// Status breakdown of 2026 loans
$statuses = $db->query("
    SELECT status, COUNT(*) as cnt 
    FROM loans 
    WHERE YEAR(loan_date) = 2026 
    GROUP BY status
")->fetchAll(PDO::FETCH_ASSOC);
echo "2026 Loans by Status:\n";
foreach ($statuses as $st) {
    echo "  - {$st['status']}: {$st['cnt']}\n";
}

// Audit logs count
$auditLogs = $db->query('SELECT COUNT(*) FROM audit_logs')->fetchColumn();
echo "Total audit_logs: " . $auditLogs . "\n";

// 2026 Loans missing journal entry
$missingGL = $db->query("
    SELECT COUNT(*) 
    FROM loans l 
    WHERE YEAR(l.loan_date) = 2026 
      AND l.id NOT IN (
          SELECT reference_id 
          FROM journal_entries 
          WHERE reference_type = 'App\\\\Models\\\\Loan'
      )
")->fetchColumn();
echo "2026 Loans missing journal entry: " . $missingGL . "\n";
