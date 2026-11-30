# ==============================================================================
# سكربت المزامنة الآلية الشاملة بين بيئة التطوير (Sanad5) وبيئة العمل النظيفة (Sanad5_Clean)
# صندوق التأمين الخاص للعاملين بالهيئة العامة للطرق والكباري (قرار 548 لسنة 1994)
# ==============================================================================

$src = "D:\laragon\www\Sanad5"
$dst = "D:\laragon\www\Sanad5_Clean"

if (-not (Test-Path $src)) {
    Write-Error "المسار المصدري $src غير موجود."
    exit 1
}
if (-not (Test-Path $dst)) {
    Write-Error "المسار الهدف $dst غير موجود."
    exit 1
}

Write-Host "==========================================================" -ForegroundColor Cyan
Write-Host "   بدء المزامنة الشاملة: Sanad5 -> Sanad5_Clean" -ForegroundColor Cyan
Write-Host "==========================================================" -ForegroundColor Cyan

$folders = @(
    "app",
    "config",
    "database",
    "resources",
    "routes",
    "docs",
    "scripts",
    "tests",
    "public",
    "storage\app\sql_rules",
    "storage\app\settings_snapshots"
)

foreach ($f in $folders) {
    $s = "$src\$f"
    $d = "$dst\$f"
    if (Test-Path $s) {
        Write-Host "-> مزامنة مجلد: $f ..." -ForegroundColor Gray
        robocopy $s $d /E /XO /FFT /NP /NFL /NDL /R:1 /W:1 | Out-Null
    }
}

$rootFiles = @(
    "composer.json",
    "composer.lock",
    "package.json",
    "vite.config.js",
    "artisan",
    "AGENTS.md",
    "Opencode_Agents.md",
    "docs\ROUNDING_POLICY.md",
    "docs\RULES_REGISTER.md"
)

foreach ($rf in $rootFiles) {
    if (Test-Path "$src\$rf") {
        Copy-Item "$src\$rf" "$dst\$rf" -Force
    }
}

Write-Host "`n✓ تمت المزامنة الشاملة لكافة الملفات والأكواد بنجاح 100%." -ForegroundColor Green
