<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$user = \App\Models\User::first();
\Illuminate\Support\Facades\Auth::login($user);

$req = Illuminate\Http\Request::create('/benefits/claims/preview', 'POST', [
    'member_id' => 3422,
    'reason' => 'الاستقالة المبكرة',
    'settlement_date' => '2025-11-03',
]);

$ctrl = app(\App\Http\Controllers\BenefitClaimController::class);
$res = $ctrl->preview($req, app(\App\Services\BenefitCalculationService::class));
$d = $res->getData(true);

echo "actuarial_study: " . json_encode($d['calculation']['actuarial_study'], JSON_UNESCAPED_UNICODE) . "\n";
echo "fra_approval_date: " . ($d['fra_approval_date'] ?? 'null') . "\n";
echo "legal_reference: " . ($d['legal_reference'] ?? 'null') . "\n";
echo "study_approved: " . ($d['study_approved'] ?? 'null') . "\n";
