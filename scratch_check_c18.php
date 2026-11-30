<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$c18 = App\Models\BenefitClaim::find(18);
if (!$c18) {
    echo "Claim 18 not found\n";
    exit;
}
echo "Claim 18:\n";
echo "ID: " . $c18->id . "\n";
echo "member_id: " . $c18->member_id . "\n";
echo "case_type: " . $c18->case_type . "\n";
echo "reason: " . $c18->reason . "\n";
echo "settlement_date: " . $c18->settlement_date . "\n";
echo "status: " . $c18->status . "\n";
echo "calculated_amount: " . $c18->calculated_amount . "\n";
echo "original_disbursed_amount: " . $c18->original_disbursed_amount . "\n";
echo "historical_entry_mode: " . $c18->historical_entry_mode . "\n";
echo "parent_claim_id: " . $c18->parent_claim_id . "\n";
echo "claim_type: " . $c18->claim_type . "\n";
echo "created_at: " . $c18->created_at . "\n";
echo "\nsnapshot data:\n";
print_r($c18->snapshot['data'] ?? []);
echo "\nsnapshot result:\n";
print_r($c18->snapshot['result'] ?? []);
