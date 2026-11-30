<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$backupDir = 'd:/laragon/www/Sanad_Visual_Identity_Backup_2026';
$themes = \App\Models\Theme::all();
file_put_contents($backupDir . '/themes_table.json', json_encode($themes, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
$fundProfile = \Illuminate\Support\Facades\DB::table('settings')->where('key', 'like', 'fund_%')->orWhere('key', 'like', 'theme_%')->get();
file_put_contents($backupDir . '/fund_profile_settings.json', json_encode($fundProfile, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

// Write README Manifest
$readme = "# أرشيف النسخة الاحتياطية لكافة ملفات وقواعد الهوية البصرية لنظام سند (2026)
تاريخ النسخ: " . date('Y-m-d H:i:s') . "

## محتويات الأرشيف:
1. `Themes/`: كافة الكلاسات والمولدات (CssGenerator, ThemeContext) وقوالب Presets (30+ ثيم).
2. `branding_views/`: شاشات عرض واختيار الهوية البصرية والمعاينة المقارنة.
3. `navbars/`: كافة القوائم العلوية والجانبية (Sidebar, Topbar, Floating Dock, Bento Dock).
4. `seeders/`: ملفات البذر للثيمات والهوية التأسيسية.
5. `app_code/`: المتحكم `BrandingIdentityController.php` والموديل `Theme.php`.
6. `fund_assets/`: صور وشعارات وأختام الصندوق المرفوعة رسمياً.
7. `public_css/`: ملفات التنسيق CSS الخارجية.
8. `themes_table.json`: النسخة الكاملة لبيانات جدول `themes` من قاعدة البيانات.
9. `fund_profile_settings.json`: إعدادات الهوية وبيانات الصندوق من جدول الإعدادات.
10. `preview_sanad_modern_ui.html`: النموذج الأول المعتمد (Tabler Financial Dashboard).
11. `preview_sanad_bento_luxury.html`: النموذج الثاني المعتمد (Bento Grid Luxury Edition).
";
file_put_contents($backupDir . '/README_MANIFEST.md', $readme);

echo "Themes & Settings exported to JSON and Manifest written.\n";
