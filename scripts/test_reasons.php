<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$user = \App\Models\User::first();
\Illuminate\Support\Facades\Auth::login($user);

$reasons = [
    'بلوغ سن التقاعد القانوني',
    'الاستقالة المبكرة',
    'الاستقالة من الصندوق مع استمرار الخدمة',
    'النقل بقرار سيادي أو انتهاء الخدمة لشاغلي الوظائف القيادية',
    'العجز الجزئي',
];

$ctrl = app(\App\Http\Controllers\BenefitClaimController::class);
$calcService = app(\App\Services\BenefitCalculationService::class);

foreach ($reasons as $reason) {
    $req = Illuminate\Http\Request::create('/benefits/claims/preview', 'POST', [
        'member_id' => 3422,
        'reason' => $reason,
        'settlement_date' => '2025-11-03',
    ]);
    $res = $ctrl->preview($req, $calcService);
    $d = $res->getData(true);
    echo "Reason: '{$reason}'\n";
    echo "  Gross: " . ($d['calculation']['gross_benefit'] ?? 0) . "\n";
    echo "  Exit Age: " . ($d['calculation']['exit_age'] ?? 0) . "\n";
    echo "  Exit Age %: " . ($d['calculation']['exit_age_percentage'] ?? 0) . "\n";
    echo "  Has Reduction: " . ($d['calculation']['has_exit_age_reduction'] ? 'YES' : 'NO') . "\n";
    echo "  Winner Reason: " . ($d['calculation']['calculation_details']['winner_reason'] ?? '') . "\n";
}
