# تقرير التصنيف الجنائي للملفات والمخلفات المؤقتة (G8A-01 / G8A-02)

## 1. ملخص تصنيف حزمة الإعدادات (Settings_Bundle - G8A-01)
- **إجمالي الملفات المفحوصة:** 57 ملفاً
- **ملفات مطابقة 100% لملفات النظام الحية (DUPLICATE_OF_RUNTIME):** 16 ملفاً
- **لقطات تاريخية سابقة (HISTORICAL_SNAPSHOT):** 36 ملفاً
- **ملفات مستقلة (STANDALONE_ARTIFACT):** 5 ملفاً
- **البيان الجنائي:** لا يوجد أي حذف مادي متلف لملفات التشغيل الحية. تم إثبات البصمات (MD5) بدقة، والملفات مطابقة لملفات `app/` و `resources/` و `database/`.

## 2. ملخص تصنيف الملفات والحزم الجذرية (Root Artifacts - G8A-02)
| المسار | النوع | التصنيف | الحجم | التأثير التشغيلي | التوصية الأمنية |
|---|---|---|---|---|---|
| `database.zip` | FILE | ARCHIVE_BACKUP | 107.29 KB | NONE (Not accessed by Laravel web runtime) | Store in offline/external deployment storage; exclude from git production webroot. |
| `Settings_Bundle.zip` | FILE | ARCHIVE_BACKUP | 122.8 KB | NONE (Not accessed by Laravel web runtime) | Store in offline/external deployment storage; exclude from git production webroot. |
| `Sanad5.exe` | FILE | STANDALONE_EXECUTABLE | 12.5 KB | NONE (Not accessed by Laravel web runtime) | Store in offline/external deployment storage; exclude from git production webroot. |
| `SanadUpdater.exe` | FILE | STANDALONE_EXECUTABLE | 9 KB | NONE (Not accessed by Laravel web runtime) | Store in offline/external deployment storage; exclude from git production webroot. |
| `dist` | DIRECTORY | DISTRIBUTION_PACKAGES | 159.71 MB | NONE (Not loaded during HTTP application bootstrap) | Preserve repository history; exclude from lightweight cloud container deployments. |
| `Test` | DIRECTORY | TESTING_SCRIPTS_AND_FIXTURES | 505.58 MB | NONE (Not loaded during HTTP application bootstrap) | Preserve repository history; exclude from lightweight cloud container deployments. |
| `packaging` | DIRECTORY | DESKTOP_PACKAGING_CONFIG | 0.06 MB | NONE (Not loaded during HTTP application bootstrap) | Preserve repository history; exclude from lightweight cloud container deployments. |
| `file restore_seting` | DIRECTORY | HISTORICAL_SETTING_BACKUPS | 0.03 MB | NONE (Not loaded during HTTP application bootstrap) | Preserve repository history; exclude from lightweight cloud container deployments. |

## 3. قواعد الحوكمة والتدقيق الجنائي (AGENTS.md Compliance)
1. **حظر الحذف الإتلافي العشوائي:** ملفات التشغيل الحية في Laravel محصنة تماماً.
2. **العزل خارج الـ Webroot:** الحزم الأرشيفية (`database.zip`, `Settings_Bundle.zip`) والبرامج التنفيذية (`Sanad5.exe`) مستقلة عن مسار الخادم `public/` ولا يمكن الوصول إليها من الخارج.
3. **التوثيق الدائم:** تم توثيق المانيفست المرجعي في `docs/manifests/SETTINGS_BUNDLE_MANIFEST.json` و `docs/manifests/ROOT_ARTIFACTS_MANIFEST.json`.
