<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$m = App\Models\Member::find(581);
echo "Member: {$m->name} (ID: {$m->id})\n";
echo "member->basic_salary: {$m->basic_salary}\n\n";

$salaries = $m->salaries()->with('salaryUpdate')->orderBy('salary_date')->get();
foreach ($salaries as $s) {
    $title = $s->salaryUpdate?->title ?? 'لا يوجد مسمى دفعة';
    $appr = $s->salaryUpdate?->approval_date ? $s->salaryUpdate->approval_date->toDateString() : '---';
    $dec = $s->salaryUpdate?->decision_number ?? '---';
    $eff = $s->salaryUpdate?->effective_from ? $s->salaryUpdate->effective_from->toDateString() : '---';
    echo "ID: {$s->id} | Date: {$s->salary_date} | Basic: {$s->basic_salary} | Title: {$title} | Decision: {$dec} | Appr: {$appr} | Eff: {$eff}\n";
}
