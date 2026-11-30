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

preg_match_all('/<script\b[^>]*>(.*?)<\/script>/is', $content, $matches);
echo "Total script tags: " . count($matches[0]) . "\n";
foreach ($matches[0] as $i => $s) {
    if (strlen($s) > 200) {
        echo "Script {$i}: " . substr($s, 0, 150) . " ... (len: " . strlen($s) . ")\n";
    } else {
        echo "Script {$i}: " . $s . "\n";
    }
}
