<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$m = App\Models\Member::find(581);
$study = App\Models\ActuarialStudy::find(14);
$settlementDate = \Carbon\Carbon::parse('2026-01-02');

echo "=== Testing with approvalDate = 2026-01-02 ===\n";
$details1 = $m->activeSalaryDetailsAsOf($settlementDate, $settlementDate);
echo "activeSalaryDetailsAsOf: " . json_encode($details1, JSON_UNESCAPED_UNICODE) . "\n\n";

$wageService = app(App\Services\PensionableWageRuleService::class);
$wage1 = $wageService->resolvePensionableWage($m, $settlementDate, $study, null, $settlementDate);
echo "resolvePensionableWage: " . json_encode($wage1, JSON_UNESCAPED_UNICODE) . "\n\n";

$calcService = app(App\Services\BenefitCalculationService::class);
$res1 = $calcService->resolveSalaryForStudy($m, $study, $settlementDate, $settlementDate);
echo "resolveSalaryForStudy: " . json_encode($res1, JSON_UNESCAPED_UNICODE) . "\n\n";

echo "=== Testing with approvalDate = null (as of today / no limit) ===\n";
$details2 = $m->activeSalaryDetailsAsOf($settlementDate, null);
echo "activeSalaryDetailsAsOf: " . json_encode($details2, JSON_UNESCAPED_UNICODE) . "\n\n";

$wage2 = $wageService->resolvePensionableWage($m, $settlementDate, $study, null, null);
echo "resolvePensionableWage: " . json_encode($wage2, JSON_UNESCAPED_UNICODE) . "\n\n";

$res2 = $calcService->resolveSalaryForStudy($m, $study, $settlementDate, null);
echo "resolveSalaryForStudy: " . json_encode($res2, JSON_UNESCAPED_UNICODE) . "\n\n";
