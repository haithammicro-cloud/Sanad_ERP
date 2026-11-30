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

// Mock authenticated user
$user = \App\Models\User::first();
\Illuminate\Support\Facades\Auth::login($user);

$response = app()->handle($request);
$content = $response->getContent();

// Extract the form
if (preg_match('/<form action="[^"]*" method="GET"[^>]*>(.*?)<\/form>/s', $content, $matches)) {
    echo "FORM HTML:\n" . substr($matches[0], 0, 1500) . "\n...\n";
} else {
    echo "Form not found, content length: " . strlen($content) . "\n";
    echo substr($content, 0, 500);
}
