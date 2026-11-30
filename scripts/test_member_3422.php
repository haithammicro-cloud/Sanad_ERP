<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$user = \App\Models\User::first();
\Illuminate\Support\Facades\Auth::login($user);

$member = \App\Models\Member::find(3422);
echo "Member 3422: " . $member->name . " (National ID: " . $member->national_id . ")\n";
echo "Hiring: " . $member->hiring_date?->format('Y-m-d') . ", Join: " . $member->join_date?->format('Y-m-d') . ", Birth: " . $member->birth_date?->format('Y-m-d') . "\n";

$req = Illuminate\Http\Request::create('/benefits/claims/preview', 'POST', [
    'member_id' => 3422,
    'reason' => 'بلوغ سن التقاعد القانوني',
    'settlement_date' => '2025-11-03', // or current
]);

$ctrl = app(\App\Http\Controllers\BenefitClaimController::class);
$res = $ctrl->preview($req, app(\App\Services\BenefitCalculationService::class));
$data = $res->getData(true);

echo "--- PREVIEW DATA ---\n";
echo "Bylaw Version Name: " . ($data['calculation']['bylaw_version_name'] ?? 'null') . "\n";
echo "Study Name: " . ($data['calculation']['actuarial_study']['name'] ?? 'null') . "\n";
echo "Study Effective: " . ($data['calculation']['actuarial_study']['effective_from'] ?? 'null') . "\n";
echo "Study Approved At: " . ($data['calculation']['actuarial_study']['approved_at'] ?? 'null') . "\n";
echo "Legal Reference: " . ($data['calculation']['actuarial_study']['legal_reference'] ?? 'null') . "\n";
echo "Basic Salary: " . ($data['calculation']['basic_salary'] ?? 'null') . "\n";
echo "Actual Service Benefit: " . ($data['calculation']['actual_service_benefit'] ?? 'null') . "\n";
echo "Past Service Benefit: " . ($data['calculation']['past_service_benefit'] ?? 'null') . "\n";
echo "Base Benefit: " . ($data['calculation']['base_benefit'] ?? 'null') . "\n";
echo "Gross Benefit: " . ($data['calculation']['gross_benefit'] ?? 'null') . "\n";
echo "Exit Age: " . ($data['calculation']['exit_age'] ?? 'null') . "\n";
echo "Exit Age %: " . ($data['calculation']['exit_age_percentage'] ?? 'null') . "\n";
echo "Has Reduction: " . ($data['calculation']['has_exit_age_reduction'] ? 'YES' : 'NO') . "\n";
echo "Reduction %: " . ($data['calculation']['reduction_percentage'] ?? 'null') . "\n";
echo "Net Benefit: " . ($data['calculation']['net_benefit'] ?? 'null') . "\n";

echo "\n--- CALCULATION DETAILS ---\n";
print_r($data['calculation']['calculation_details'] ?? []);
