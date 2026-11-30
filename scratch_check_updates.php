<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$updates = App\Models\SalaryUpdate::orderBy('salary_date')->get();
foreach ($updates as $u) {
    echo "ID: {$u->id} | Title: {$u->title} | Salary Date: {$u->salary_date} | Effective From: {$u->effective_from} | Approval: {$u->approval_date} | Decision: {$u->decision_number}\n";
}
