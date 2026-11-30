# Project: تدقيق جنائي ومطابقة وتصحيح ملفات وقاعدة بيانات قروض 2026

## Architecture
- **نظام سند المالي (Sanad5)**: نظام مالي واكتواري ومحاسبي مؤسسي مغلق لصندوق التأمين الخاص للعاملين بالهيئة العامة للطرق والكباري (قرار 548 لسنة 1994).
- **البيئة التقنية**: Laravel 13, PHP 8.3, MySQL (`sanad4`), SQLite in-memory testing, PhpSpreadsheet / ZipArchive.
- **المرجع المعتمد الوحيد**: `D:\laragon\www\Sanad5_Clean\HMH_backup\تعديلات\قروض2026\الدراسة الاكتوارية 2026.xlsx`.
- **ملفات قروض 2026 المستهدفة**:
  - `D:\laragon\www\Sanad5_Clean\HMH_backup\تعديلات\قروض2026\قروض 2026_محدث_بالارقام_القومية.xlsx`
  - `D:\laragon\www\Sanad5_Clean\HMH_backup\تعديلات\قروض2026\تقرير_مراجعة_وتدقيق_قروض_2026.xlsx`
  - `D:\laragon\www\Sanad5_Clean\HMH_backup\تعديلات\قروض2026\قروض 2026.xlsx`
- **قاعدة البيانات**: `sanad4` (جداول `members`, `loans`, `journal_entries`, `journal_entry_lines`, `vouchers`, `audit_logs`).

## Feature Inventory
| # | Feature | Description | Milestone | Source |
|---|---------|-------------|-----------|--------|
| 1 | تصحيح الأرقام القومية المولدة زمنياً في ملفات القروض | استبدال كافة الأرقام المولدة زمنياً (40 رقماً بما فيها 20241224133010 لعضو ايهاب يحيى) بالأرقام القومية المعتمدة 14 رقماً | M1 | ORIGINAL_REQUEST R1 & Survey |
| 2 | تصحيح الأرقام القومية المشوهة في ملفات القروض | استبدال كافة الأرقام ذات التنسيق الخاطئ (11 رقماً) بالأرقام القومية المعتمدة | M1 | Survey |
| 3 | توثيق الحالات الـ 8 للمراجعة الإدارية | توثيق الحالات الـ 8 التي لا تملك أرقاماً قومية لطلب ملفاتها الورقية دون توليد أي رقم وهمي | M1 | Survey |
| 4 | تنظيف وتنسيق صفوف ملفات قروض 2026 | ضبط النطاق النشط عند 1,296 سجلاً وتنظيف الصفوف الفارغة الذيلية | M1 | Survey |
| 5 | تدقيق وتصحيح الأرقام القومية للأعضاء في قاعدة البيانات | فحص وتصحيح الأرقام القومية للأعضاء في `sanad4` (الـ 37 حالة المتفاوتة) استناداً للدراسة الاكتوارية مع أقفال تشاؤمية وسجلات تدقيق | M2 | ORIGINAL_REQUEST R2 & Survey |
| 6 | مطابقة وربط قروض 2026 في قاعدة البيانات | التأكد من صحة ربط قروض 2026 وبيانات الأعضاء المستفيدين والحفاظ على توازن القيود المحاسبية وسندات الصرف | M2 | ORIGINAL_REQUEST R2 & Survey |
| 7 | سكريبت فحص وتحقق آلي مستقل بنسبة 100% | بناء وتشغيل أداة تحقق مستقلة تقارن سجلاً بسجل بين الملفات وقاعدة البيانات والدراسة الاكتوارية | M3 | ORIGINAL_REQUEST R3 |
| 8 | استخراج تقرير المطابقة والتدقيق الجنائي الموثق | إصدار تقرير تدقيق جنائي تفصيلي بالسجلات القديمة والجديدة ونسب التطابق | M3 | ORIGINAL_REQUEST R3 |
| 9 | مزامنة التحديثات بين المسارات المعنية | مزامنة الملفات المصححة والتقارير بين `Sanad5` و `Sanad5_Clean` | M3 | ORIGINAL_REQUEST R3 |
| 10 | التحقق من سلامة حزمة اختبارات النظام 100% | تشغيل حزمة الاختبارات الكاملة (`php artisan test`) وضمان بقاء 898 اختباراً ناجحاً بنسبة 100% دون كسر | M4 | ORIGINAL_REQUEST R3 & AGENTS.md |
| 11 | التدقيق الجنائي للنزاهة (Forensic Integrity Audit) | فحص جنائي مستقل عبر `teamwork_auditor` لمنع أي احتيال أو بيانات وهمية كشرط إلزامي للقبول | M4 | AGENTS.md |

## Milestones
| # | Name | Scope | Dependencies | Status |
|---|------|-------|-------------|--------|
| M1 | تصحيح وتدقيق ملفات قروض 2026 | تصحيح الأرقام القومية الـ 40 الزمنية والـ 11 المشوهة في ملفات الإكسل وضبط التنسيق والمطابقة | Survey completed | DONE |
| M2 | تدقيق وتصحيح قاعدة البيانات sanad4 | تحديث الأرقام القومية للأعضاء وتدقيق قيود وقروض 2026 مع الالتزام الصارم بثوابت AGENTS.md | M1 | DONE |
| M3 | التحقق الآلي المستقل ومزامنة المسارات والتقارير | بناء سكريبت التحقق المستقل وإصدار تقرير التدقيق الجنائي ومزامنة المسارات | M1, M2 | DONE |
| M4 | حزمة الاختبارات والتدقيق الجنائي النهائي | تشغيل كامل اختبارات النظام 100% وتنفيذ التدقيق الجنائي للنزاهة والاعتماد النهائي | M1, M2, M3 | DONE |

## Interface Contracts
### Excel Files ↔ Actuarial Reference
- **Source of Truth**: `الدراسة الاكتوارية 2026.xlsx` (ورقة `الدراسة الاكتوارية 2026` وورقة `بيانات العاملين`).
- **Match Key**: Normalized Arabic Full Name + Employee Code -> 14-digit National ID.
- **Output Columns**: AH (`الرقم القومي` - 14 digits string), AI (`حالة ومصدر المطابقة`).

### Database `sanad4` ↔ Actuarial Reference
- **Member Update**:
  ```php
  DB::transaction(function() {
      $member = Member::where('id', $id)->lockForUpdate()->first();
      // Update national_id if discrepancy verified against Actuarial Study
      // Log to audit_logs
  });
  ```
- **Invariants**:
  - No physical delete on `journal_entries` or `journal_entry_lines`.
  - Double entry balance: sum(Debit) == sum(Credit).
  - All foreign keys on `loans.member_id` point to valid `members.id`.

### Verification Script Contract
- **CLI Command / Script**: `php scripts/verify_2026_loans_reconciliation.php` or artisan command.
- **Exit Code**: 0 on 100% match, non-zero on any mismatch.
- **Assertions**:
  - Exactly 0 timestamp NIDs in loan files and DB.
  - Member Ehab Yehia Abdel-Azim NID equals `28604030100237` everywhere.
  - 100% of non-severed loan records mapped to valid 14-digit NIDs.

## Code Layout
- `scripts/`: أدوات التحقق المستقل والتدقيق والمطابقة.
- `app/Models/`: `Member`, `Loan`, `JournalEntry`, `Voucher`, `AuditLog`.
- `app/Services/`: `AccountingService`, `FundConfigService`, `LoanService`.
- `tests/Feature/`: اختبارات النظام (يجب أن تظل 898 ناجحة 100%).
- `D:\laragon\www\Sanad5_Clean\HMH_backup\تعديلات\قروض2026\`: المسار المرجعي للملفات المصححة.
- `.agents/teamwork/`: ملفات تنسيق الوكلاء وتقارير الإنجاز فقط.
