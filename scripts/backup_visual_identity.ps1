$backupDir = "d:\laragon\www\Sanad_Visual_Identity_Backup_2026"
if (-not (Test-Path $backupDir)) {
    New-Item -ItemType Directory -Path $backupDir -Force | Out-Null
}

# 1. Themes code
Copy-Item -Path "app\Themes" -Destination "$backupDir\Themes" -Recurse -Force
# 2. Branding Views
Copy-Item -Path "resources\views\branding" -Destination "$backupDir\branding_views" -Recurse -Force
# 3. Navbars
Copy-Item -Path "resources\views\layouts\navbars" -Destination "$backupDir\navbars" -Recurse -Force
# 4. Seeders
New-Item -ItemType Directory -Path "$backupDir\seeders" -Force | Out-Null
Copy-Item -Path "database\seeders\ThemePresetsSeeder.php" -Destination "$backupDir\seeders\ThemePresetsSeeder.php" -Force
Copy-Item -Path "database\seeders\FundProfileSeeder.php" -Destination "$backupDir\seeders\FundProfileSeeder.php" -Force
# 5. Controllers and Models
New-Item -ItemType Directory -Path "$backupDir\app_code" -Force | Out-Null
Copy-Item -Path "app\Http\Controllers\BrandingIdentityController.php" -Destination "$backupDir\app_code\BrandingIdentityController.php" -Force
Copy-Item -Path "app\Models\Theme.php" -Destination "$backupDir\app_code\Theme.php" -Force
# 6. Uploaded Fund Assets (Logos & Seals)
if (Test-Path "storage\app\public\fund_assets") {
    Copy-Item -Path "storage\app\public\fund_assets" -Destination "$backupDir\fund_assets" -Recurse -Force
}
# 7. CSS Assets
New-Item -ItemType Directory -Path "$backupDir\public_css" -Force | Out-Null
if (Test-Path "public\css\skeuomorphism-theme.css") {
    Copy-Item -Path "public\css\skeuomorphism-theme.css" -Destination "$backupDir\public_css\skeuomorphism-theme.css" -Force
}
# 8. Prototypes
Copy-Item -Path "public\preview_sanad_modern_ui.html" -Destination "$backupDir\preview_sanad_modern_ui.html" -Force
Copy-Item -Path "public\preview_sanad_bento_luxury.html" -Destination "$backupDir\preview_sanad_bento_luxury.html" -Force

Write-Host "Visual Identity files backed up successfully to $backupDir"
