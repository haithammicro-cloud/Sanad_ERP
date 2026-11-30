<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$user = \App\Models\User::first();
\Illuminate\Support\Facades\Auth::login($user);

$rawMenuItems = config('navigation.menu', []);
echo "User: " . $user->name . " (is super_admin: " . ($user->hasRole('super_admin') ? 'YES' : 'NO') . ")\n";
echo "Total raw menu items: " . count($rawMenuItems) . "\n";

foreach ($rawMenuItems as $idx => $item) {
    echo "- Item {$idx}: " . ($item['title'] ?? 'no title') . " (children: " . count($item['children'] ?? []) . ")\n";
}
