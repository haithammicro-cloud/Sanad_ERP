---
type: implementation-directives
for: Antigravity
status: ready-for-execution
generated: 2026-10-19
standalone: true
mode: executive (ordered)
canonical_test_baseline: 315 test methods / 68 files (PHPUnit 12, SQLite :memory:)
language: English IDs/structure · Arabic explanations
---

# Sanad5 — G1–G10 Implementation Order for Antigravity
# ترتيب تنفيذ النقاط العشرة مع أوامر التحقق

> ملف مستقل موجه مباشرة لـ Antigravity. نفذ بنداً تلو الآخر، غيّر status لdone بعد النجاح، نفذ اختبارات بعد كل بند.

## EXECUTION SEQUENCE (P0→P1→P2)

### STEP 1 — G1A-01 (P1) Audit filters [DONE]
ID: G1A-01
Status: done
Goal: Add filters to audit logs.
Files: app\Http\Controllers\AuditLogController.php, resources\views\audit-logs\index.blade.php
Do: add user_id/route_name/action/auditable_type/from/to + pagination with query
Verify: php artisan test
Commit: fix(g1a-01): add audit log filters

### STEP 2 — G3A-01 (P1) Prevent second loan [DONE]
ID: G3A-01
Status: done
Goal: confirm dual guard (create+store) uses pending/approved/active + lock
Files: app\Http\Controllers\LoanController.php
Do: enforce with lockForUpdate on check/create
Verify: php artisan test --filter=Loan
Commit: fix(g3a-01): enforce no-second-loan guard

### STEP 3 — G6A-01 (P1) First-run defaults [DONE]
ID: G6A-01
Status: done
Goal: flag fund configured OR require wizard (avoid hardcoded real defaults in prod setup)
Files: database\seeders\FundProfileSeeder.php, app\Console\Commands\InitFundProfileCommand.php
Do: add is_configured flag, block using hardcoded values unless explicit
Verify: php artisan test
Commit: fix(g6a-01): require fund configuration

### STEP 4 — G10A-01 (P1) Secrets hygiene [DONE]
ID: G10A-01
Status: done
Goal: rotate/remove real GEMINI key, enforce strong PIN, .env guard
Files: .env (local), .env.example, .env.production.example, docs + CLI
Do: replace with placeholder; add validation; ensure gitignored
Verify: composer audit + php artisan test
Commit: fix(g10a-01): secrets hygiene

### STEP 5 — G1B-01 (P2) Safe audit search [DONE]
ID: G1B-01
Status: done
Files: AuditLogController/index.blade.php
Do: filter by auditable_type/id only (never log national_id)
Verify: php artisan test
Commit: fix(g1b-01): safe audit search

### STEP 6 — G2A-01 (P2) Block subscription during/after unpaid-leave [DONE]
ID: G2A-01
Status: done
Files: MonthlySubscriptionController (create/update/save), MemberUnpaidLeaveController
Do: guard overlapping (member,year,month) with unpaid-leave coverage
Verify: php artisan test
Commit: fix(g2a-01): block subscription during unpaid-leave

### STEP 7 — G2A-02 (P2) Joining fee → subscription trace [DONE]
ID: G2A-02
Status: done
Files: MemberController (payJoiningFee)
Do: create first subscription line or document policy; prevent silent gap
Verify: php artisan test
Commit: fix(g2a-02): joining fee subscription trace

### STEP 8 — G4A-01 (P2) Payment order linkage [DONE]
ID: G4A-01
Status: done
Files: PayrollReconciliationController + model/migration if needed
Do: store payment_reference/order_id on subscriptions/installments/vouchers where applicable
Verify: php artisan test
Commit: fix(g4a-01): payment order linkage

### STEP 9 — G5A-01 (P2) Surplus refund flow [DONE]
ID: G5A-01
Status: done
Files: new RefundController + routes + views + tests
Do: add controlled flow (maker-checker, entry, reason, voucher) for refund to non-member/member.
Verify: php artisan test
Commit: fix(g5a-01): surplus refund flow
Do: maker-checker, balanced JE, voucher, audit
Verify: php artisan test

### STEP 10 — G5A-02 (P2) Deficit collection flow [DONE]
ID: G5A-02
Status: done
Files: new CollectionController + routes + views
Do: record collection against suspense 1205, balanced
Verify: php artisan test
Commit: fix(g5a-02): deficit collection flow

### STEP 11 — G6A-02 (P2) Opening balance enforcement [DONE]
ID: G6A-02
Status: done
Files: FinancialPeriodController, resources/views/financial-periods/create.blade.php
Do: require opening entry decision when starting fiscal year (carried_forward, zero_balance_initial, opening_entry_pending) + audit log
Verify: php artisan test --filter=FiscalPeriodsAndReportingTest
Commit: fix(g6a-02): enforce opening balance decision on new financial periods

### STEP 12 — G7A-01 (P2) Members bulk import [DONE]
ID: G7A-01
Status: done
Files: app\Imports\MembersImport.php, app\Http\Controllers\MemberController.php, resources\views\members\index.blade.php
Do: preview/decision (skip/update/reject), NID match, dedup, validation
Verify: php artisan test --filter=MembersBulkImportTest
Commit: fix(g7a-01): add MembersImport with deduplication and decision governance

### STEP 13 — G7A-02 (P2) Multi-month import [DONE]
ID: G7A-02
Status: done
Files: app/Http/Controllers/MonthlySubscriptionController.php, resources/views/subscriptions/index.blade.php
Do: allow multi-month selection with idempotent keys (member_id, year, month, type, detail) and unpaid-leave guard
Verify: php artisan test --filter=MonthlySubscriptionPaymentTest
Commit: fix(g7a-02): support multi-month subscription import with idempotent keys

### STEP 14 — G8A-01 (P2) Duplicates manifest [DONE]
ID: G8A-01
Status: done
Files: scripts/classify_files.php, docs/manifests/SETTINGS_BUNDLE_MANIFEST.json
Do: classify Settings_Bundle vs runtime without deleting runtime files
Verify: manifest exists
Commit: fix(g8a-01): classify Settings_Bundle duplicates and generate manifest

### STEP 15 — G8A-02 (P2) Root artifacts classification [DONE]
ID: G8A-02
Status: done
Files: docs/manifests/ROOT_ARTIFACTS_MANIFEST.json, docs/ARTIFACTS_CLASSIFICATION_REPORT.md
Do: classify Test/dist/*.zip/*.exe; recommend archive outside webroot
Verify: manifest exists
Commit: fix(g8a-02): classify root artifacts and document archive governance

### STEP 16 — G9A-01 (P1) i18n extraction [DONE]
ID: G9A-01
Status: done
Files: lang/ar (benefits, accounting, governance), lang/en (benefits, accounting, governance)
Do: extract user-visible domain strings to lang/ar,en catalogs, maintaining Arabic defaults
Verify: php artisan test --filter=LocalizationTest
Commit: fix(g9a-01): extract domain i18n catalogs for benefits, accounting, and governance

### STEP 17 — G9B-01 (P2) Mobile/PWA decision [DONE]
ID: G9B-01
Status: done
Files: docs/MOBILE_PWA_DECISION.md
Do: document desktop-only and member self-service portal architectural decision
Verify: doc exists
Commit: fix(g9b-01): document desktop-only and mobile pwa architecture decision

### STEP 18 — G9C-01 (P2) Test/load tooling list [DONE]
ID: G9C-01
Status: done
Files: docs/TESTING_LOAD_TOOLING.md
Do: list k6/Artillery/PHPStan + CI pipeline guidelines and forensic CLI
Verify: doc exists
Commit: fix(g9c-01): document performance load and security testing tooling suite

## VERIFICATION GLOBAL
After each step: php artisan test (full). On final: 315 methods / 68 files green.
