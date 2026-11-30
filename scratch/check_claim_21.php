<?php

require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

try {
    $c = \App\Models\BenefitClaim::find(21);
    if ($c) {
        $svc = app(\App\Services\FundConfigService::class);
        $enabled = $svc->isBenefitFractionDeductionEnabled($c->settlement_date);
        echo "Settlement date: " . $c->settlement_date . "\n";
        echo "isBenefitFractionDeductionEnabled: " . var_export($enabled, true) . "\n";
        
        $settingRow = \App\Models\Setting::where('key', 'enable_benefit_fraction_deduction')->first();
        echo "Setting in DB: " . var_export($settingRow ? $settingRow->value : 'NULL', true) . "\n";
        
        $rule = fund_rule('enable_benefit_fraction_deduction', null);
        echo "fund_rule: " . var_export($rule, true) . "\n";
    }
} catch (\Throwable $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
