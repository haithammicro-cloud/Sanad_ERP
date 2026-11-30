<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$user = \App\Models\User::first();
\Illuminate\Support\Facades\Auth::login($user);

$html = view('layouts.navbars.tabler_topbar')->render();
echo "Rendered tabler_topbar length: " . strlen($html) . "\n";
// Find all button / a titles inside tabler-ribbon-bar
preg_match_all('/<span>([^<]+)<\/span>/u', $html, $matches);
echo "Rendered spans:\n";
foreach ($matches[1] as $title) {
    echo " - " . trim($title) . "\n";
}
