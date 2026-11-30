<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$request = Illuminate\Http\Request::create('/reports/subscriptions.member_statement', 'GET', [
    'member_id' => 1,
    'year_from' => 1994,
    'year_to' => 2026
]);

$user = \App\Models\User::first();
\Illuminate\Support\Facades\Auth::login($user);

$response = app()->handle($request);
$content = $response->getContent();

if (preg_match('/<select name="year_from".*?<\/select>/s', $content, $m)) {
    echo "YEAR FROM SELECT:\n" . substr($m[0], 0, 500) . "\n";
}
if (preg_match('/<select name="year_to".*?<\/select>/s', $content, $m)) {
    echo "YEAR TO SELECT:\n" . substr($m[0], 0, 500) . "\n";
}
