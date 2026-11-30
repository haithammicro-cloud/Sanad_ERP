<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$rules = App\Models\PensionableWageRule::all();
foreach ($rules as $r) {
    echo "ID: {$r->id} | Code: {$r->rule_code} | Name: {$r->rule_name} | Method: {$r->calculation_method} | Effective From: {$r->effective_from} | Active: {$r->is_active}\n";
}
