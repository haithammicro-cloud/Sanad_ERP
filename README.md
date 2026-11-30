# نظام سند المالي (Sanad5)
## صندوق التأمين الخاص للعاملين بالهيئة العامة للطرق والكباري (قرار 548 لسنة 1994)

[![Laravel 13](https://img.shields.io/badge/Laravel-13.x-red.svg)](https://laravel.com)
[![PHP 8.3](https://img.shields.io/badge/PHP-8.3-blue.svg)](https://php.net)
[![Tests Passing](https://img.shields.io/badge/Tests-312%20tests%20(311%20passed%2C%201%20skipped)-brightgreen.svg)]()
[![Forensic Audit Ready](https://img.shields.io/badge/Audit-Forensic%20Audit%20Ready-success.svg)]()

---

## 1. الهوية المؤسسية والتشريع الحاكم
- **الجهة:** صندوق التأمين الخاص للعاملين بالهيئة العامة للطرق والكباري.
- **التشريع الحاكم:** قرار وزير الاقتصاد / الهيئة المصرية للرقابة على التأمين رقم **548 لسنة 1994**.
- **الجهة الرقابية:** الهيئة العامة للرقابة المالية (FRA) والجهاز المركزي للمحاسبات.
- **نطاق البيانات:** **32 عاماً متصلة** من الاشتراكات الشهرية وتدرج الأجور الوظيفية (من يونيو 1994 وحتى تاريخه).

---

## 2. البيئة التقنية ومتطلبات التشغيل
- **إطار العمل:** Laravel 13 (`laravel/framework: ^13.17`)
- **لغة البرمجة:** PHP 8.3+ مع تفعيل مكتبة الحسابات الدقيقة `bcmath` و `pdo_mysql` و `gd`.
- **بيئة الخادم والتطوير المعتمدة:** Laragon Full (أو Apache/Nginx + MySQL 8.0).
- **قاعدة البيانات:** MySQL 8.0+ (InnoDB, `utf8mb4_unicode_ci`) / SQLite (In-Memory للاختبارات الآلية السريعة).
- **الواجهة الأمامية:** Bootstrap 5 RTL + FontAwesome 6 + Blade Components (خالية تماماً من الاعتماديات الخارجية عبر الإنترنت للعمل في بيئة معزولة Air-Gapped).

---

## 3. التثبيت والتشغيل المحلي (Setup Guide)

### الخطوة 1: استنساخ المستودع وضبط الصلاحيات
```bash
git clone <repository_url> Sanad5
cd Sanad5
```

### الخطوة 2: تثبيت الحزم عبر Composer
```bash
composer install
```

### الخطوة 3: إعداد ملف البيئة `.env`
انسخ ملف الإعدادات وقم بتوليد مفتاح التشفير:
```bash
cp .env.example .env
php artisan key:generate
```

### الخطوة 4: ضبط قاعدة البيانات (في Laragon / MySQL)
1. أنشئ قاعدة بيانات جديدة باسم `sanad5` عبر phpMyAdmin أو HeidiSQL:
   ```sql
   CREATE DATABASE sanad5 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
2. تأكد من تطابق بيانات الاتصال في ملف `.env`:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=sanad5
   DB_USERNAME=root
   DB_PASSWORD=
   ```

### الخطوة 5: تشغيل الهجرات والبيانات الأولية (Seeders)
```bash
php artisan migrate --seed
```
> **ملاحظة:** يضمن الـ Seeder إنشاء المستخدمين الأساسيين بصلاحيات Maker-Checker، والحسابات الافتراضية، وقواعد اللائحة التنفيذية.

### الخطوة 6: ربط مجلد التخزين العام
```bash
php artisan storage:link
```

### الخطوة 7: تشغيل خادم التطوير
```bash
# عبر Artisan
php artisan serve

# أو عبر سيرفر Laragon الافتراضي:
# http://sanad5.test
```

### الخطوة 8: تشغيل الجدولة التلقائية والنسخ الاحتياطي (Task Scheduler)
يعتمد النظام على عامل الجدولة في Laravel لتنفيذ النسخ الاحتياطي اليومي الساعة 02:00 صباحاً والتدقيق الجنائي الساعة 02:30 صباحاً:
- **في بيئة Windows:** تم تسجيل مهمة مجدولة باسم `Sanad5_Schedule_Runner` تعمل كل دقيقة لتشغيل `artisan schedule:run` عبر `run_scheduler.bat`.
- للتأكد من حالة المهمة:
  ```cmd
  schtasks /query /tn "Sanad5_Schedule_Runner"
  ```
- أو عبر تشغيل يدوي فوري:
  ```bash
  php artisan schedule:run
  ```

---

## 4. الثوابت المعمارية والمحاسبية الصارمة (System Invariants)
يخضع النظام لقواعد التدقيق الجنائي المالي (Financial Forensic Audit):

1. **محرك اليومية العامة والقيد المزدوج المغلق (Immutable General Ledger):**
   - حظر الحذف المادي تماماً (`NO Physical Deletes`) على سطور القيود اليومية `journal_entries` و `journal_entry_lines`.
   - التصحيح بالقيد العكسي حصراً (`Reversal-Only`).
   - توازن القيد الصارم: $\sum \text{Debit} == \sum \text{Credit} > 0$.
   - حظر الحذف المتتالي (`restrictOnDelete`) لحماية شجرة الحسابات.

2. **الدقة الرقمية العالية ومكتبة `bcmath`:**
   - كافة الأعمدة المالية مخزنة بنوع `DECIMAL(18, 4)` أو `DECIMAL(15, 2)`.
   - العمليات الحسابية تتم عبر مكتبة `bcmath` بدقة 4 أرقام ثم التقريب لمنزلتين وفق `docs/ROUNDING_POLICY.md`.
   - يُمنع استخدام `float` أو `double` لتفادي أخطاء الفاصلة العائمة في معيار IEEE 754.

3. **الفصل بين المهام والحوكمة (Maker-Checker & RBAC):**
   - منشئ المطالبة أو القيد لا يملك صلاحية اعتماده أو صرف شيكه.
   - سحب الشيكات والمصادقات المالية محمية بخدمات متخصصة (`CheckDisbursementService`, `LoanApprovalService`).

4. **تجميد اللقطة المالية (Settlement Freezing):**
   - عند صرف ميزة تأمينية أو تصفية قرض، تُجمد القواعد والبيانات داخل عمود `snapshot` لحمايتها من أي تعديل لائحى لاحق.

---

## 5. خريطة المعمارية والخدمات المركزية (Project Map)

```
app/
├── Models/                     # النماذج المحاسبية والإدارية (Member, JournalEntry, Loan, ...)
├── Services/                   # محركات الحساب والخدمات المالية المركزية:
│   ├── AccountingService.php               # محرك توليد القيود اليومية وفحص توازنها
│   ├── BenefitCalculationService.php       # الحسابات الاكتوارية ومكافأة نهاية الخدمة (قرار 548)
│   ├── CheckDisbursementService.php        # صرف الشيكات وحمايتها وصلاحيات Maker-Checker
│   ├── LoanApprovalService.php             # تدقيق واعتماد السلف والقروض وحوكمتها
│   ├── LoanInstallmentService.php          # جدولة وسداد أقساط القروض وغرامات التأخير
│   ├── MemberHistoricalMatrixService.php   # مصفوفة الـ 32 عاماً للاشتراكات والأجور
│   ├── FinancialPeriodService.php          # حارس الفترات المالية والإقفال الشهري والسنوي
│   └── FundConfigService.php               # استرجاع القواعد اللائحية التاريخية (ruleAsOf)
├── Http/Controllers/           # وحدات التحكم الإدارية والمالية
└── Providers/                  # مزودات الخدمة وحقن البيانات العامة
resources/
├── views/
│   ├── components/             # مكوّنات Blade المعيارية (stat-card, table-toolbar, print-header)
│   ├── settings/tabs/          # تبويبات شاشة الإعدادات واللوائح المفككة
│   ├── members/statement_tabs/ # تبويبات كشف حساب العضو ومصفوفة الـ 32 عاماً
│   └── ...
docs/
├── architecture/               # التوثيق المعماري والمحاسبي واللائحي
│   ├── BYLAWS_AND_SYSTEM_MODULES.md
│   ├── FINANCIAL_ARCHITECTURE.md
│   ├── DATABASE_INVARIANTS.md
│   ├── AI_EXECUTION_PLAYBOOK.md
│   └── rules/system_rules.md
├── RULES_REGISTER.md           # سجل القواعد اللائحية عبر التاريخ
└── ROUNDING_POLICY.md          # سياسة التقريب المحاسبي والتدقيق الجنائي
```

---

## 6. الاختبارات الآلية والتحقق (Automated Tests)

يحتوي النظام على **312 اختباراً آلياً (311 اختباراً ناجحاً بنسبة 100%، واختبار واحد معلق بانتظار فتوى قانونية)** تغطي كافة جوانب النظام:

```bash
# تشغيل كامل حزمة الاختبارات
php artisan test

# تشغيل اختبارات المصفوفة التاريخية للأجور والاشتراكات
php artisan test --filter=MemberHistoricalMatrixTest

# تشغيل اختبارات التقارير المالية وميزان المراجعة
php artisan test --filter=FinancialReportsAndReconciliationsTest

# تشغيل اختبارات حوكمة اللائحة والإعدادات
php artisan test --filter=SettingsGovernanceTest

# تشغيل اختبارات القروض وصرف الشيكات
php artisan test --filter=LoanTest
```

---

## 7. إرشادات ومسار التطوير (Developer Guidelines)
- راجع دستور النظام المالي في **[`AGENTS.md`](AGENTS.md)** قبل إجراء أي تعديل برمجي أو محاسبي.
- راجع خطة المعالجة وإصلاح نقاط الضعف في **[`Opencode_Agents.md`](Opencode_Agents.md)**.
- يُحظر كسر أي اختبار من الاختبارات الـ 298؛ يجب أن تظل حزمة الاختبارات خضراء بنسبة 100% دائماً.
- أي تعديل في قاعدة البيانات يجب أن يتم عبر هجرة (`migration`) جديدة تراكمية دون تعديل الملفات القديمة المنفذة.
