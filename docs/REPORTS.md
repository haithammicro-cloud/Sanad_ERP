# دليل منظومة التقارير والمستخرجات المالية والإدارية (SANAD Reports Engine)
## صندوق التأمين الخاص للعاملين بالهيئة العامة للطرق والكباري (قرار 548 لسنة 1994)

---

## 1. المعمارية العامة ودورة حياة التقرير (Architecture & Lifecycle)

تم تصميم منظومة التقارير كمنظومة مؤسسية موحدة، معزولة تماماً (Air-gapped)، وتعتمد على مبدأ **"فئة تقرير واحدة تكفي" (Single Class Architecture)** مع اكتشاف آلي كامل لكافة التقارير دون الحاجة لتعديل يدوي في موجه التوجيه (Routes) أو شاشات الواجهة الأمامية.

```mermaid
flowchart TD
    Req["طلب استخراج التقرير<br/>Web / PDF / XLSX / CSV"] --> Gate["بوابة الصلاحيات التدقيقية<br/>RBAC & Gates"]
    Gate --> FreezeCheck{"هل التقرير رسمي ومجمد؟<br/>Is Frozen Snapshot?"}
    FreezeCheck -- نعم --> LoadSnap["تحميل لقطة البيانات المحاسبية المحفوظة<br/>JSON Snapshot"]
    FreezeCheck -- لا --> Query["تنفيذ استعلام التقرير<br/>Eloquent / bcmath Aggregation"]
    Query --> CapRows{"فحص الحجم والعتبة<br/>Heavy / > 2000 صف؟"}
    CapRows -- نعم (خلفية) --> Job["إدراج في طابور المعالجة<br/>GenerateReportExportJob"]
    Job --> StoreDisk["حفظ خاص مشفر<br/>storage/app/reports/{YYYY}/"]
    CapRows -- لا (فوري) --> Exporter["محرك التصدير المعتمد<br/>PdfExporter / Excel / Csv"]
    LoadSnap --> Exporter
    Exporter --> Watermark["الترقيم المسلسل الموحد & رمز QR المعتمد<br/>ReportSerial & Verification Code"]
    Watermark --> Response["تسليم الوثيقة للمستخدم / التنزيل"]
    Response --> AuditLog["تسجيل العملية في سجل التشغيل والتدقيق<br/>report_runs & audit_logs"]
```

---

## 2. بنية المجلدات ونقاط الارتكاز (Directory Structure)

```text
app/
├── Reports/
│   ├── Contracts/
│   │   └── ReportDefinition.php           # العقد الأساسي الإلزامي لأي تقرير
│   ├── Support/
│   │   ├── AbstractReport.php             # الفئة المجردة التي ترث منها التقارير
│   │   ├── ColumnDef.php                  # فئات تعريف الأعمدة وأنماط تنسيقها
│   │   ├── FilterField.php                # فئات بناء الفلاتر والمدخلات التفاعلية
│   │   ├── ReportRegistry.php             # السجل المركزي للاكتشاف والفرز
│   │   ├── ReportBrand.php                # الهوية البصرية الرسمية والألوان المعتمدة
│   │   └── ReportSnapshotManager.php      # محرك التجميد المحاسبي والتدقيق الجنائي
│   ├── Export/
│   │   ├── PdfExporter.php                # مصدّر PDF المعزول مع قواطع الحماية
│   │   ├── ExcelExporter.php              # مصدّر Excel المؤسسي فائق التنسيق
│   │   ├── CsvExporter.php                # مصدّر CSV بدقة UTF-8 BOM
│   │   └── ReportExcelExport.php          # فئة التصدير المباشر مع Maatwebsite
│   ├── Finance/                           # تقارير الإدارة المالية والقوائم الختامية
│   ├── Investments/                       # تقارير الاستثمار والأوراق المالية
│   ├── Loans/                             # تقارير القروض والسلف والأقساط
│   ├── Benefits/                          # تقارير المزايا والتعويضات ومكافأة نهاية الخدمة
│   ├── Members/                           # تقارير الأعضاء والحركة والديموغرافيا
│   ├── Subscriptions/                     # تقارير الاشتراكات وفجوات السداد والمطابقة
│   └── System/                            # تقارير النظام وسجلات التشغيل والتدقيق
├── Services/
│   └── Reports/
│       ├── PdfRenderer.php                # محرك mPDF المعزول وإدارة الخطوط والـ QR
│       └── ReportDashboardService.php     # محرك مؤشرات لوحة القيادة التنفيذية والكاش
├── Jobs/
│   └── GenerateReportExportJob.php        # وظيفة المعالجة غير المتزامنة للملفات الثقيلة
└── Console/
    └── Commands/
        ├── ReportsSmokeCommand.php        # أمر الفحص الشامل لكافة التقارير (Smoke Test)
        └── ReportsPruneCommand.php        # أمر التنظيف الدوري للملفات المؤقتة القديمة
```

---

## 3. وصفة إضافة تقرير جديد في 5 خطوات (5-Step Recipe)

لإضافة أي تقرير جديد إلى المنظومة، **يكفي فقط إنشاء ملف PHP واحد** داخل المجلد المناسب في `app/Reports/{Module}/` يمتد من `AbstractReport`. المنظومة ستكتشفه، وتسجل صلاحياته، وتضيفه لفهرس التقارير تلقائياً:

### الخطوة 1: إنشاء فئة التقرير
أنشئ ملفاً جديداً، مثل `app/Reports/Members/MemberBirthdaysReport.php`:

```php
<?php

namespace App\Reports\Members;

use App\Models\Member;
use App\Reports\Support\AbstractReport;
use App\Reports\Support\ColumnDef;
use App\Reports\Support\FilterField;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

class MemberBirthdaysReport extends AbstractReport
{
    // الخطوة 2: المفتاح والهوية والصلاحية
    public static function key(): string
    {
        return 'members.birthdays';
    }

    public function module(): string
    {
        return 'members'; // members, subscriptions, loans, benefits, investments, finance, system
    }

    public function title(): string
    {
        return 'تقرير أعياد ميلاد ومواليد الأعضاء';
    }

    public function description(): string
    {
        return 'حصر للأعضاء حسب شهر الميلاد لمتابعة بلوغ السن القانونية للمزايا التأمينية';
    }

    public function permission(): string
    {
        return 'reports.members.birthdays.view';
    }

    // الخطوة 3: تحديد الفلاتر المطلوبة
    public function filters(): array
    {
        return [
            FilterField::select('month', 'شهر الميلاد', [
                '1' => 'يناير', '2' => 'فبراير', '3' => 'مارس', '4' => 'أبريل',
                '5' => 'مايو', '6' => 'يونيو', '7' => 'يوليو', '8' => 'أغسطس',
                '9' => 'سبتمبر', '10' => 'أكتوبر', '11' => 'نوفمبر', '12' => 'ديسمبر'
            ], (string) date('n'))->rules('required'),
        ];
    }

    // الخطوة 4: تعريف الأعمدة وتنسيقاتها
    public function columns(): array
    {
        return [
            ColumnDef::text('code', 'كود العضو')->width('15%'),
            ColumnDef::text('name', 'اسم العضو')->width('35%'),
            ColumnDef::date('birth_date', 'تاريخ الميلاد')->width('25%'),
            ColumnDef::integer('age', 'العمر الحالي')->width('25%'),
        ];
    }

    // الخطوة 5: كتابة الاستعلام وتحويل البيانات
    public function query(array $filters): Builder
    {
        $month = $filters['month'] ?? date('n');

        return Member::query()
            ->whereRaw("strftime('%m', birth_date) = ?", [sprintf('%02d', $month)])
            ->orderBy('birth_date');
    }

    public function transformRow(mixed $row): array
    {
        return [
            'code'       => $row->code ?: ('M-' . $row->id),
            'name'       => $row->name,
            'birth_date' => $row->birth_date ? $row->birth_date->format('Y-m-d') : '---',
            'age'        => $row->birth_date ? $row->birth_date->diffInYears(now()) : 0,
        ];
    }
}
```

بمجرد حفظ هذا الملف:
1. يظهر التقرير تلقائياً في `/reports` تحت قسم الأعضاء.
2. يدعم الفلترة المباشرة، التصدير إلى PDF و Excel و CSV.
3. يحمل الترويسة والترقيم المسلسل الموحد وخاتم الصندوق ورمز التحقق.

---

## 4. مرجع الإعدادات والتهيئات (`config/reports.php`)

| المفتاح | القيمة الافتراضية | الشرح |
| :--- | :--- | :--- |
| `organization_name` | الهيئة العامة للطرق والكباري | اسم الجهة المالكة للصندوق |
| `fund_name` | صندوق التأمين الخاص للعاملين... | الاسم الرسمي القانوني للصندوق |
| `decree_number` | قرار 548 لسنة 1994 | التشريع والقرار الحاكم لتأسيس الصندوق |
| `sync_row_limit` | `2000` | الحد الأقصى للصفوف للتصدير المتزامن الفوري؛ ما زاد يُحال للطابور |
| `queue_name` | `reports` | اسم طابور المعالجة (Queue Worker) لتصدير الملفات الثقيلة |
| `prune_retention_days`| `30` | مدة الاحتفاظ بالملفات المؤقتة المُجهزة قبل حذفها عبر `reports:prune` |
| `paper.format` | `A4` | مقاس ورق الطباعة الافتراضي لوثائق PDF |
| `paper.margin_top` | `38` | الهامش العلوي (مم) لاستيعاب الترويسة الرسمية ثلاثية الأعمدة |
| `paper.margin_bottom` | `22` | الهامش السفلي (مم) لاستيعاب الترقيم والباركود والاعتمادات |
| `air_gapped_strict` | `true` | حظر قاطع لأي محاولة جلب موارد عبر الشبكة في البيئة المعزولة |

---

## 5. إعداد مشغل الطوابير بالخلفية (Queue Workers Setup)

### على خوادم Linux (عبر Supervisor):
أنشئ ملف الإعداد `/etc/supervisor/conf.d/sanad-reports-worker.conf`:

```ini
[program:sanad-reports-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/sanad/artisan queue:work --queue=reports,default --sleep=3 --tries=1 --timeout=600
autostart=true
autorestart=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=/var/www/sanad/storage/logs/reports-worker.log
stopwaitsecs=600
```

ثم قم بتشغيله:
```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start sanad-reports-worker:*
```

### على خوادم Windows (عبر NSSM كخدمة ويندوز):
باستخدام أداة NSSM:
```cmd
nssm install SanadReportsQueue "C:\laragon\bin\php\php-8.3.16-Win32-vs16-x64\php.exe" "d:\laragon\www\Sanad5\artisan queue:work --queue=reports,default --sleep=3 --tries=1 --timeout=600"
nssm set SanadReportsQueue AppDirectory "d:\laragon\www\Sanad5"
nssm start SanadReportsQueue
```

---

## 6. الجدولة الدورية والتنظيف الآلي (Cron & Scheduling)

تم دمج أمر التنظيف التلقائي في `routes/console.php`:
```php
use Illuminate\Support\Facades\Schedule;

// تنظيف ملفات التقارير المؤقتة الأقدم من 30 يوماً فجر كل يوم
Schedule::command('reports:prune --days=30')->dailyAt('03:30');
```

لتشغيل أمر التنظيف يدوياً:
```bash
php artisan reports:prune --days=30
```

---

## 7. فحص الجودة الشامل (Smoke Test)

للتحقق من سلامة كافة التقارير بصيغها الثلاث (PDF, XLSX, CSV):
```bash
# فحص كافة الـ 33 تقريراً بالصيغ الثلاث (99 فحصاً متكاملاً):
php artisan reports:smoke

# فحص وحدة محددة فقط (مثل المالية أو الاستثمارات):
php artisan reports:smoke --only=finance
php artisan reports:smoke --only=investments
php artisan reports:smoke --only=benefits
php artisan reports:smoke --only=loans
php artisan reports:smoke --only=members
php artisan reports:smoke --only=subscriptions
php artisan reports:smoke --only=system

# فحص صيغة محددة فقط:
php artisan reports:smoke --format=pdf
php artisan reports:smoke --format=xlsx
php artisan reports:smoke --format=csv
```

---

## 8. قيود النظام ومحددات المعمارية المعزولة (Known Constraints)

1. **البيئة المعزولة (Strict Air-Gap):**
   - يُمنع منعاً باتاً استدعاء أي خط أو سكربت أو صورة عبر `http://` أو `https://`.
   - كود الاستجابة السريعة (QR Code) يتم توليده محلياً بنمط SVG / Data URI.
   - الخطوط العربية المعتمدة (`Amiri`, `Cairo`, `Amiri Quran`) محملة محلياً في `storage/fonts/reports/` و `public/vendor/`.
2. **حدود PCRE والمعالجة الكثيفة (PCRE Backtrack Limit):**
   - محرك mPDF مقيد بحدود `pcre.backtrack_limit`. يقوم النظام تلقائياً برفع الحد إلى `5,000,000` وتقليم الجداول التي تتجاوز `2,000` صف عند التصدير الفوري وتوجيه التقرير الكامل لطابور الخلفية أو صيغتي Excel و CSV.
3. **الدقة المالية والحسابات الاكتوارية:**
   - الحسابات الإجمالية والتجميعية تخضع حصرياً لمكتبة `bcmath` وسياسة التقريب الرسمية لمنع أخطاء الفاصلة العائمة في معيار IEEE 754.
