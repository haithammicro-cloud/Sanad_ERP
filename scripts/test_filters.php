<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$report = app(\App\Reports\Support\ReportRegistry::class)->find('subscriptions.member_statement');
echo "Filters for " . $report->title() . ":\n";
foreach ($report->filters() as $f) {
    echo "Field: {$f->name}, Type: {$f->type}, Options: " . count($f->getOptions()) . "\n";
    if ($f->name === 'member_id') {
        echo "Sample members: " . json_encode(array_slice($f->getOptions(), 0, 5, true), JSON_UNESCAPED_UNICODE) . "\n";
    }
    if ($f->name === 'year_from') {
        echo "Sample years: " . json_encode(array_slice($f->getOptions(), 0, 5, true)) . "\n";
    }
}
