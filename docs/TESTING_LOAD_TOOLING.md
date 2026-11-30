# دليل أدوات الاختبار، تحليل الأداء، والحمولة الأمنية (G9C-01)
## صندوق التأمين الخاص للعاملين بالهيئة العامة للطرق والكباري (قرار 548 لسنة 1994)

---

### 1. نظرة عامة والهدف (Overview)
يوثق هذا الدليل حزمة الأدوات المعتمدة لاختبارات الأداء، فحص الحمولة (Load Testing)، التحليل الاستاتيكي للكود (Static Analysis)، والتدقيق الجنائي الدوري لنظام **سند 5 (Sanad5)** لضمان استقرار العمليات المالية تحت الضغط التشغيلي.

---

### 2. مصفوفة أدوات الجودة والتحقق (Quality & Testing Tooling Matrix)

| الأداة | الغرض | نطاق التطبيق | أمر التشغيل / التنفيذ |
|---|---|---|---|
| **PHPUnit 12** | الاختبارات الآلية للوحدة والميزات | فحص مسارات العمليات، النماذج، والخدمات | `php artisan test` |
| **Sanad Forensic CLI** | التدقيق الجنائي المالي (12 فحصاً) | ميزان المراجعة، اليومية، القروض، والسندات | `php artisan sanad:verify-integrity` |
| **PHPStan** | التحليل الاستاتيكي للأنماط والأنواع | كشف الأخطاء المحتملة قبل التشغيل (Level 5+) | `./vendor/bin/phpstan analyse app` |
| **Laravel Pint** | توحيد النمط البرمجي (PSR-12) | تنسيق الشفرة المصدرية تلقائياً | `./vendor/bin/pint --test` |
| **Composer Audit** | الفحص الأمني لحزم الاعتماديات | كشف الثغرات الأمنية في مكتبات الطرف الثالث | `composer audit` |
| **k6 / Grafana** | اختبارات الحمولة والضغط العالي | محاكاة رفع ملفات الرواتب لـ 10,000 عضو | `k6 run tests/load/payroll_batch.js` |
| **Artillery** | محاكاة سلوك المستخدمين المتزامنين | اختبار حجز الأرقام التسلسلية والشيكات | `artillery run tests/load/concurrent_loans.yml` |

---

### 3. سيناريوهات فحص الحمولة الحرجة (Critical Load Scenarios)

#### أ. سيناريو استيراد الاشتراكات الشهرية المتعددة (Multi-Month Batch Import):
- **الهدف:** قياس استجابة الخادم أثناء معالجة ملف إكسيل يحتوي على 5,000 سطر لاشتراكات 3 أشهر دفعة واحدة.
- **المؤشر المطلوب (SLA):** زمن معالجة أقل من 15 ثانية داخل معاملة ذرية `DB::transaction` مع قيد يومية مجمع.

#### ب. سيناريو التزامن على قروض الأعضاء (Concurrent Loan Creation):
- **الهدف:** التأكد من صمود الأقفال التشاؤمية (`lockForUpdate`) ضد سباق طلب القروض لنفس العضو من محطتين مختلفتين في نفس اللحظة.
- **النتيجة الحاكمة:** قبول طلب واحد فقط ورفض الآخر فوراً مع رسالة خطأ صريحة ودون كسر التوازن.

---

### 4. إرشادات التكامل المستمر (CI/CD Pipeline Guidelines)
عند تشغيل خط أنابيب التكامل المستمر (GitHub Actions / GitLab CI):
```yaml
name: Sanad5 Enterprise Assurance

on: [push, pull_request]

jobs:
  forensic-audit:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v4
      - name: Setup PHP 8.3
        uses: shivammathur/setup-php@v2
        with:
          php-version: '8.3'
          extensions: mbstring, bcmath, sqlite3, pdo_sqlite, gd
      - name: Install Dependencies
        run: composer install --prefer-dist --no-progress
      - name: Security Vulnerability Audit
        run: composer audit
      - name: Run Test Suite
        run: php artisan test
      - name: Verify Forensic Accounting Invariants
        run: php artisan sanad:verify-integrity
```

---

### 5. الحالة والاعتماد
- **المعرف:** G9C-01.
- **الحالة:** مكتمل وموثق في `docs/TESTING_LOAD_TOOLING.md`.
