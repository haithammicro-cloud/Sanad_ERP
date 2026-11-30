# محددات وضوابط قاعدة البيانات المالية (Database Invariants & Constraints)
## نظام سند المالي - صندوق التأمين الخاص للعاملين بالهيئة العامة للطرق والكباري

---

## 1. الدقة الرقمية للأعمدة المالية (Financial Precision Standard)

> [!IMPORTANT]
> **قاعدة السعة المالية:** أي عمود يمثل مبالغ مالية (اشتراكات، أرصدة، قروض، مزايا، ودائع) يجب أن يُعرّف في قاعدة البيانات كـ `DECIMAL(18, 4)` أو `DECIMAL(15, 2)` على الأقل.

- **المحظور:** يُمنع تماماً استخدام `DECIMAL(10, 2)` في أي جدول يمثل إجماليات مالية أو اشتراكات، نظراً لأن حده الأقصى هو **99.99 مليون جنيه** وهو غير كافٍ لصندوق تراكمي يمتد لـ 32 عاماً.
- **التخزين في MySQL:**
  ```sql
  -- النمط المعتمد للمبالغ المالية الرئيسية
  amount DECIMAL(18, 2) NOT NULL DEFAULT 0.00
  -- النمط المعتمد لنسب الفوائد والخصومات الدقيقة
  rate DECIMAL(8, 4) NOT NULL DEFAULT 0.0000
  -- النمط المعتمد لنسب الخروج المبكر بالسن (كسر بين 0 و 1 مع قيد فحص)
  percentage DECIMAL(6, 4) NOT NULL CHECK (percentage >= 0 AND percentage <= 1)
  ```
- **معالجة الحسابات والتقريب (Rounding Policy):**
  - كافة العمليات الحسابية للمزايا والتسويات تتم بدقة `scale = 4` عبر `bcmath`.
  - التقريب المالي النهائي يتم عند مستوى المكون إلى خانتين عشريتين (قرش = 0.01 ج.م) باستخدام `ROUND_HALF_UP`.
  - المرجع الإلزامي: [`docs/ROUNDING_POLICY.md`](file:///d:/laragon/www/Sanad5/docs/ROUNDING_POLICY.md).

---

## 2. سلامة العلاقات والمفاتيح الأجنبية (Foreign Key Invariants)

1. **حظر الحذف المتتالي على الدفاتر الحسابية (NO Cascade Deletes on Ledger):**
   - في جدول `journal_entry_lines`:
     ```php
     // صحيح ومطلوب:
     $table->foreignId('account_id')->constrained('accounts')->restrictOnDelete();
     
     // محظور ومرفوض قطعياً:
     $table->foreignId('account_id')->constrained('accounts')->onDelete('cascade');
     ```
   - **العلة:** حذف حساب من شجرة الحسابات يجب أن يُرفض إذا كان يحوي حركات سابقة، ولا يجوز محو أطراف القيود تلقائياً.

2. **علاقة السندات بالأعضاء:**
   - في جدول `vouchers`:
     ```php
     $table->foreignId('member_id')->nullable()->constrained('members')->nullOnDelete();
     ```
   - السند المالي وثيقة دائمة حتى وإن تم شطب العضو لأي سبب إداري.

---

## 3. استراتيجية الأقفال التزامنية (Concurrency & Locking Policy)

عند تنفيذ أي عملية تؤثر على رصيد مالي أو رقم تسلسلي، يجب اتباع بروتوكول الأقفال التشاؤمية:

```php
use Illuminate\Support\Facades\DB;

DB::transaction(function () use ($memberId, $amount) {
    // 1. قفل رصيد الخزينة أو البنك تشاؤمياً لمنع السحب المزدوج المتزامن
    $bank = Bank::where('id', $bankId)->lockForUpdate()->firstOrFail();
    
    // 2. التحقق من كفاية الرصيد
    if ($bank->current_balance < $amount) {
        throw new \Exception('الرصيد المتاح غير كافٍ لإتمام العملية.');
    }
    
    // 3. قفل الشيك المتاح لمنع سحبه مرتين
    $check = Check::where('checkbook_id', $bookId)
        ->where('status', 'available')
        ->orderByRaw('CAST(check_number AS UNSIGNED) ASC')
        ->lockForUpdate()
        ->firstOrFail();
        
    // 4. تنفيذ الخصم وتوليد القيد المحاسبي
});
```

---

## 4. الفهارس المركبة للأداء (Performance Compound Indexes)

لضمان سرعة البحث في ملايين السجلات لـ 32 عاماً، يجب الإبقاء على الفهارس المركبة التالية:

| الجدول | اسم الفهرس | الأعمدة المكونة | الهدف والوظيفة |
| :--- | :--- | :--- | :--- |
| `monthly_subscriptions` | `idx_member_year_month` | `(member_id, year, month)` | استرجاع كامل مسيرة العضو (388 شهراً) في استعلام واحد بأقل من 2ms |
| `monthly_subscriptions` | `idx_year_month_paid` | `(year, month, is_paid)` | تسريع مطابقة كشوف المرتبات وإحصائيات السداد الشهرية |
| `member_salaries` | `idx_member_effective_date` | `(member_id, effective_date)` | استنتاج الأجر الأساسي الساري في كل سنة تاريخية |
| `journal_entries` | `idx_reference_type_id` | `(reference_type, reference_id)` | تسريع تتبع القيود المرتبطة بالسندات والقروض والمزايا |
| `vouchers` | `idx_type_voucher_date` | `(type, voucher_date)` | تسريع التقارير الدورية للمقبوضات والمدفوعات |

---

## 5. ضوابط مسار التدقيق (Audit Logging Invariants)

1. كل تعديل على جدول مالي حساس يجب أن يُسجل في `audit_logs` مع:
   - `user_id`: معرّف المستخدم المنفذ.
   - `action`: نوع الحركة (`created`, `updated`, `reversed`).
   - `old_values`: لقطة JSON للقيم السابقة قبل التعديل.
   - `new_values`: لقطة JSON للقيم الجديدة بعد التعديل.
   - `ip_address`: عنوان الـ IP لمصدر الطلب.
2. العمليات المجمعة التي تنفذ عبر `DB::table()` يجب أن يُنشأ لها سجل تدقيق يدوي يوثق معرّف الدفعة (Batch ID) وعدد السجلات المتأثرة.

---

## 6. ضوابط النسخ اللائحية وتجميد اللقطة المالية (Bylaw Versions & Settlement Freezing)

1. **جدول النسخ اللائحية `bylaw_versions`:**
   - جدول نسخ القواعد اللائحية غير قابل للحذف (Immutable).
   - لكل نسخة رقم إصدار تسلسلي `version_number`، تاريخ سريان `effective_date`، وحالة (`draft`, `active`, `archived`).
   - استرجاع القواعد يتم تاريخياً وديناميكياً حسب تاريخ الواقعة `ruleAsOf($key, $date)` بدلاً من أي قيم ثابتة في الكود.
   - كافة المفاتيح والقواعد موثقة رسمياً في [`docs/RULES_REGISTER.md`](file:///d:/laragon/www/Sanad5/docs/RULES_REGISTER.md).
2. **تجميد اللقطة التأمينية والاكتوارية (Settlement Freezing):**
   - عند اعتماد صرف أي مطالبة ميزة تأمينية في `benefit_claims`، تُخزن لقطة كاملة للقواعد المطبقة في عمود `bylaw_snapshot` (JSON) ولقطة للدراسة الاكتوارية في `actuarial_snapshot` (JSON).
   - يُحظر إعادة حساب المطالبات المصروفة أو تعديل قواعدها بأثر رجعي.
3. **الدراسات الاكتوارية:**
   - جدول `actuarial_settings` مربوط إلزامياً بـ `actuarial_study_id`، ولا يجوز إسناد إعدادات اكتوارية بدون دراسة معتمدة.
