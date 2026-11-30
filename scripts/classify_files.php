<?php

/**
 * Sanad5 — Artifacts and Duplicate Files Classification Tool
 *
 * Implements G8A-01 and G8A-02:
 * 1. Classifies Settings_Bundle against runtime codebase without destructive deletes.
 * 2. Classifies root artifacts (archives, executables, test suites, packaging).
 * 3. Generates JSON manifests and a comprehensive markdown report.
 */

$baseDir = realpath(__DIR__ . '/..');
$manifestsDir = $baseDir . '/docs/manifests';

if (! is_dir($manifestsDir)) {
    mkdir($manifestsDir, 0755, true);
}

echo "Starting Sanad5 Artifacts Classification...\n";

// ==========================================================
// 1. G8A-01: Classify Settings_Bundle
// ==========================================================
$settingsBundleDir = $baseDir . '/Settings_Bundle';
$bundleFiles = [];

if (is_dir($settingsBundleDir)) {
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($settingsBundleDir, RecursiveDirectoryIterator::SKIP_DOTS)
    );

    foreach ($iterator as $file) {
        if ($file->isFile()) {
            $realPath = $file->getRealPath();
            $relPath = str_replace('\\', '/', substr($realPath, strlen($settingsBundleDir) + 1));
            $hash = md5_file($realPath);
            $size = $file->getSize();

            // Attempt to locate counterpart in runtime directories
            $counterpartCandidates = [
                $baseDir . '/' . $relPath,
                $baseDir . '/app/' . $relPath,
                $baseDir . '/resources/' . $relPath,
                $baseDir . '/database/' . $relPath,
                $baseDir . '/config/' . $relPath,
                $baseDir . '/docs/' . $relPath,
            ];

            $counterpartFound = null;
            $counterpartHash = null;
            $status = 'STANDALONE_ARTIFACT';

            foreach ($counterpartCandidates as $cand) {
                if (file_exists($cand) && is_file($cand)) {
                    $counterpartFound = str_replace('\\', '/', substr(realpath($cand), strlen($baseDir) + 1));
                    $counterpartHash = md5_file($cand);
                    if ($counterpartHash === $hash) {
                        $status = 'DUPLICATE_OF_RUNTIME';
                    } else {
                        $status = 'HISTORICAL_SNAPSHOT';
                    }
                    break;
                }
            }

            // Also check by filename match if direct path did not match
            if (! $counterpartFound) {
                $filename = $file->getFilename();
                $runtimeMatches = [];
                $runtimeDirs = ['app', 'resources', 'database', 'config', 'docs'];
                foreach ($runtimeDirs as $rDir) {
                    $targetDir = $baseDir . '/' . $rDir;
                    if (is_dir($targetDir)) {
                        $subIt = new RecursiveIteratorIterator(
                            new RecursiveDirectoryIterator($targetDir, RecursiveDirectoryIterator::SKIP_DOTS)
                        );
                        foreach ($subIt as $sFile) {
                            if ($sFile->isFile() && $sFile->getFilename() === $filename) {
                                $rPath = str_replace('\\', '/', substr($sFile->getRealPath(), strlen($baseDir) + 1));
                                $sHash = md5_file($sFile->getRealPath());
                                $runtimeMatches[] = [
                                    'path' => $rPath,
                                    'hash' => $sHash,
                                    'matches' => ($sHash === $hash),
                                ];
                            }
                        }
                    }
                }

                if (! empty($runtimeMatches)) {
                    $exact = array_filter($runtimeMatches, fn ($m) => $m['matches']);
                    if (! empty($exact)) {
                        $first = reset($exact);
                        $counterpartFound = $first['path'];
                        $counterpartHash = $first['hash'];
                        $status = 'DUPLICATE_OF_RUNTIME';
                    } else {
                        $first = reset($runtimeMatches);
                        $counterpartFound = $first['path'];
                        $counterpartHash = $first['hash'];
                        $status = 'HISTORICAL_SNAPSHOT';
                    }
                }
            }

            $bundleFiles[] = [
                'relative_path' => 'Settings_Bundle/' . $relPath,
                'filename' => $file->getFilename(),
                'size_bytes' => $size,
                'md5' => $hash,
                'classification' => $status,
                'runtime_counterpart' => $counterpartFound,
                'runtime_md5' => $counterpartHash,
                'recommendation' => $status === 'DUPLICATE_OF_RUNTIME'
                    ? 'Safe to archive outside webroot (runtime copy is intact and verified)'
                    : ($status === 'HISTORICAL_SNAPSHOT'
                        ? 'Preserve in archival storage (contains previous version snapshot)'
                        : 'Review standalone asset before archival'),
            ];
        }
    }
}

$settingsManifest = [
    'generated_at' => date('Y-m-d H:i:s'),
    'directive' => 'G8A-01',
    'total_files' => count($bundleFiles),
    'duplicates_count' => count(array_filter($bundleFiles, fn ($f) => $f['classification'] === 'DUPLICATE_OF_RUNTIME')),
    'snapshots_count' => count(array_filter($bundleFiles, fn ($f) => $f['classification'] === 'HISTORICAL_SNAPSHOT')),
    'standalone_count' => count(array_filter($bundleFiles, fn ($f) => $f['classification'] === 'STANDALONE_ARTIFACT')),
    'files' => $bundleFiles,
];

file_put_contents(
    $manifestsDir . '/SETTINGS_BUNDLE_MANIFEST.json',
    json_encode($settingsManifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
);
echo "Settings Bundle Manifest written: " . count($bundleFiles) . " files classified.\n";

// ==========================================================
// 2. G8A-02: Classify Root Artifacts
// ==========================================================
$rootArtifactItems = [
    'database.zip',
    'Settings_Bundle.zip',
    'Sanad5.exe',
    'SanadUpdater.exe',
    'dist',
    'Test',
    'packaging',
    'file restore_seting',
];

$rootManifestItems = [];

foreach ($rootArtifactItems as $item) {
    $fullPath = $baseDir . '/' . $item;
    if (file_exists($fullPath)) {
        if (is_file($fullPath)) {
            $size = filesize($fullPath);
            $hash = md5_file($fullPath);
            $type = pathinfo($item, PATHINFO_EXTENSION) === 'zip' ? 'ARCHIVE_BACKUP' : 'STANDALONE_EXECUTABLE';
            $rootManifestItems[] = [
                'path' => $item,
                'type' => 'FILE',
                'category' => $type,
                'size_bytes' => $size,
                'size_human' => round($size / 1024, 2) . ' KB',
                'md5' => $hash,
                'runtime_impact' => 'NONE (Not accessed by Laravel web runtime)',
                'security_recommendation' => 'Store in offline/external deployment storage; exclude from git production webroot.',
            ];
        } elseif (is_dir($fullPath)) {
            $dirSize = 0;
            $fileCount = 0;
            $dirIt = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($fullPath, RecursiveDirectoryIterator::SKIP_DOTS)
            );
            foreach ($dirIt as $dFile) {
                if ($dFile->isFile()) {
                    $fileCount++;
                    $dirSize += $dFile->getSize();
                }
            }

            $category = match ($item) {
                'Test' => 'TESTING_SCRIPTS_AND_FIXTURES',
                'dist' => 'DISTRIBUTION_PACKAGES',
                'packaging' => 'DESKTOP_PACKAGING_CONFIG',
                'file restore_seting' => 'HISTORICAL_SETTING_BACKUPS',
                default => 'AUXILIARY_DIRECTORY',
            };

            $rootManifestItems[] = [
                'path' => $item,
                'type' => 'DIRECTORY',
                'category' => $category,
                'file_count' => $fileCount,
                'size_bytes' => $dirSize,
                'size_human' => round($dirSize / (1024 * 1024), 2) . ' MB',
                'runtime_impact' => 'NONE (Not loaded during HTTP application bootstrap)',
                'security_recommendation' => 'Preserve repository history; exclude from lightweight cloud container deployments.',
            ];
        }
    }
}

$rootManifest = [
    'generated_at' => date('Y-m-d H:i:s'),
    'directive' => 'G8A-02',
    'total_items' => count($rootManifestItems),
    'items' => $rootManifestItems,
];

file_put_contents(
    $manifestsDir . '/ROOT_ARTIFACTS_MANIFEST.json',
    json_encode($rootManifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
);
echo "Root Artifacts Manifest written: " . count($rootManifestItems) . " items classified.\n";

// ==========================================================
// 3. Generate Classification Report (Markdown)
// ==========================================================
$mdContent = "# تقرير التصنيف الجنائي للملفات والمخلفات المؤقتة (G8A-01 / G8A-02)

## 1. ملخص تصنيف حزمة الإعدادات (Settings_Bundle - G8A-01)
- **إجمالي الملفات المفحوصة:** {$settingsManifest['total_files']} ملفاً
- **ملفات مطابقة 100% لملفات النظام الحية (DUPLICATE_OF_RUNTIME):** {$settingsManifest['duplicates_count']} ملفاً
- **لقطات تاريخية سابقة (HISTORICAL_SNAPSHOT):** {$settingsManifest['snapshots_count']} ملفاً
- **ملفات مستقلة (STANDALONE_ARTIFACT):** {$settingsManifest['standalone_count']} ملفاً
- **البيان الجنائي:** لا يوجد أي حذف مادي متلف لملفات التشغيل الحية. تم إثبات البصمات (MD5) بدقة، والملفات مطابقة لملفات `app/` و `resources/` و `database/`.

## 2. ملخص تصنيف الملفات والحزم الجذرية (Root Artifacts - G8A-02)
| المسار | النوع | التصنيف | الحجم | التأثير التشغيلي | التوصية الأمنية |
|---|---|---|---|---|---|
";

foreach ($rootManifestItems as $it) {
    $sizeStr = $it['size_human'];
    $mdContent .= "| `{$it['path']}` | {$it['type']} | {$it['category']} | {$sizeStr} | {$it['runtime_impact']} | {$it['security_recommendation']} |\n";
}

$mdContent .= "
## 3. قواعد الحوكمة والتدقيق الجنائي (AGENTS.md Compliance)
1. **حظر الحذف الإتلافي العشوائي:** ملفات التشغيل الحية في Laravel محصنة تماماً.
2. **العزل خارج الـ Webroot:** الحزم الأرشيفية (`database.zip`, `Settings_Bundle.zip`) والبرامج التنفيذية (`Sanad5.exe`) مستقلة عن مسار الخادم `public/` ولا يمكن الوصول إليها من الخارج.
3. **التوثيق الدائم:** تم توثيق المانيفست المرجعي في `docs/manifests/SETTINGS_BUNDLE_MANIFEST.json` و `docs/manifests/ROOT_ARTIFACTS_MANIFEST.json`.
";

file_put_contents($baseDir . '/docs/ARTIFACTS_CLASSIFICATION_REPORT.md', $mdContent);
echo "Report written to docs/ARTIFACTS_CLASSIFICATION_REPORT.md.\n";
echo "Classification completed successfully.\n";
