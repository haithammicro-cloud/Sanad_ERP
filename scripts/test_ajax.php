<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$user = \App\Models\User::first();
\Illuminate\Support\Facades\Auth::login($user);

$req = Illuminate\Http\Request::create('/members/search-ajax', 'GET', ['q' => 'هيثم']);
$ctrl = app(\App\Http\Controllers\MemberController::class);
$res = $ctrl->searchAjax($req);
echo "Count for 'هيثم': " . count($res->getData()) . "\n";
foreach (array_slice($res->getData(), 0, 5) as $m) {
    echo "- ID: {$m->id}, Text: {$m->text}\n";
}

$req2 = Illuminate\Http\Request::create('/members/search-ajax', 'GET', ['q' => 'هيثم محمد']);
$res2 = $ctrl->searchAjax($req2);
echo "Count for 'هيثم محمد': " . count($res2->getData()) . "\n";
foreach ($res2->getData() as $m) {
    echo "- ID: {$m->id}, Text: {$m->text}\n";
}
