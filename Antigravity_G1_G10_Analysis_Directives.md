---
type: implementation-directives
for: Antigravity
status: completed
generated: 2026-10-19
scope: G1–G10
standalone: true
open_findings: 0
completed_findings: 18
severity: 0 P0 · 4 P1 · 14 P2 (G1A-01,G1B-01,G2A-01,G2A-02,G3A-01,G4A-01,G5A-01,G5A-02,G6A-01,G6A-02,G7A-01,G7A-02,G8A-01,G8A-02,G9A-01,G9B-01,G9C-01,G10A-01 - ALL DONE)
---
# Sanad5 — G1–G10 Analysis & Implementation Directives

## 1. G1 — Audit/Search + Secrets
### G1A-01 — P1 — No filters on audit logs
- status: done
- Evidence: app\Http\Controllers\AuditLogController.php:11-16; resources\views\audit-logs\index.blade.php:1-30
- Fix: add filters (user_id, route_name, action, auditable_type, from/to) and preserve query in pagination.
- Verify: filtering works; results correct.

### G1B-01 — P2 — national_id blocked by design
- status: done
- Evidence: app\Http\Middleware\AuditHttpActivity.php:26; app\Traits\Auditable.php:72-73
- Fix: do not store national_id; add filters by auditable_type/auditable_id only.
- Verify: no sensitive fields stored; filter works.

## 2. G2 — Integrity/Relations
### G2A-01 — P2 — unpaid-leave months could be entered as subscriptions
- status: done
- Evidence: app\Http\Controllers\MemberUnpaidLeaveController.php:742-771; MonthlySubscriptionController has no guard
- Fix: block creating subscription for (member,year,month) if leave paid/covered (by checking leaves with allocate mark or policy) OR warn+prevent if duplicate in same period from leave.
- Verify: cannot duplicate via manual/edit.

### G2A-02 — P2 — joining fee creates member but no monthly_subscription
- status: done
- Evidence: app\Http\Controllers\MemberController.php:989-1078
- Fix: either require subscription enrollment path or generate first subscription row with correct period when fully paid (respect policy).
- Verify: member has trackable subscription line after full payment.

## 3. G3 — Loans
### G3A-01 — P1 — already blocked (confirm)
- status: done
- Evidence: app\Http\Controllers\LoanController.php:180-187,224-231
- Fix: ensure checks cover pending/approved/active and include lock on create; add test.
- Verify: cannot open second loan.

## 4. G4 — Employer payment orders
### G4A-01 — P2 — reconciliation exists but no line-item order tracking
- status: done
- Evidence: app\Http\Controllers\PayrollReconciliationController.php:570-608,744-965
- Fix: if “payment orders” (أوامر دفع) are required, add order number/detail linkage to monthly_subscriptions/payments; else document behavior.
- Verify: traceable by order ref.

## 5. G5 — Variances
### G5A-01 — P2 — no automated refund flow
- status: done
- Evidence: payroll moves surplus to 2205; no refund controller/action
- Fix: add controlled flow (maker-checker, entry, reason, voucher) for refund to non-member/member.
- Verify: balanced entry; audited.

### G5A-02 — P2 — deficit settlement path unclear
- status: done
- Evidence: uses 1205 suspense (asset) but no collection action
- Fix: document/implement collection voucher against deficit.
- Verify: traceable correction.

## 6. G6 — Multi-fund + opening balance + defaults
### G6A-01 — P1 — seed defaults present
- status: done
- Evidence: database\seeders\FundProfileSeeder.php:16-33; SettingsSeeder; ReportSignatureSeeder
- Fix: gate first-run wizard (force fund setup) or flag “configured”. Remove hardcoded real-name defaults in production setup path.
- Verify: clean state possible.

### G6A-02 — P2 — opening balance not enforced
- status: done
- Evidence: FinancialPeriodController:290 generates opening entry (optional)
- Fix: require opening balance entry at fiscal year start (UI+rule) or document.
- Verify: enforced where needed.

## 7. G7 — Bulk historical import (Excel/NID)
### G7A-01 — P2 — no members bulk importer
- status: done
- Evidence: Imports\InstallmentsImport, BankStatementImport; MonthlySubscription import limited
- Fix: add MembersImport with NID matching, dedup, validation, preview+decision (skip/update/reject).
- Verify: preview matches expected.

### G7A-02 — P2 — multi-period import not efficient
- status: done
- Evidence: import per (month,detail)
- Fix: support batch (multi-month) with same preview logic and idempotent keys.
- Verify: large sets handled.

## 8. G8 — File cleanup/classification
### G8A-01 — P2 — duplicates in Settings_Bundle vs app/resources/database/docs
- status: done
- Evidence: MD5 duplicates found (Settings_Bundle/* mirrors)
- Fix: classify into keep/archive/delete (with manifest); do NOT delete runtime files.
- Verify: manifest lists each file.

### G8A-02 — P2 — root artifacts large
- status: done
- Evidence: Test/ (529MB), dist/ (139MB), *.zip, *.exe in root
- Fix: move to archive (outside webroot) or document; exclude from deployment.
- Verify: manifest produced.

## 9. G9 — i18n + Mobile + Testing/Load
### G9A-01 — P1 — no runtime i18n in app
- status: done
- Evidence: app uses Arabic strings; __() count low
- Fix: extract user-visible strings to lang/ar,en with keys; keep __()/trans().
- Verify: lang files cover major views.

### G9B-01 — P2 — no mobile/PWA
- status: done
- Evidence: no routes/api.php, no manifest/sw
- Fix: if mobile required, plan minimal API/PWA; else document “desktop-only”.
- Verify: documented decision.

### G9C-01 — P2 — no load/security tooling
- status: done
- Evidence: CI runs test+audit; no k6/Artillery/PHPStan
- Fix: optional add lightweight checks; document scope.
- Verify: tooling list approved.

## 10. G10 — .env/API keys
### G10A-01 — P1 — GEMINI key + weak PIN
- status: done
- Evidence: .env:67 (GEMINI_API_KEY), .env:70 (SANAD_EMERGENCY_PIN=5481994)
- Fix: rotate/move to secret store; enforce strong PIN policy; add .env.example guard; ensure not committed.
- Verify: no plaintext secrets in tracked files.