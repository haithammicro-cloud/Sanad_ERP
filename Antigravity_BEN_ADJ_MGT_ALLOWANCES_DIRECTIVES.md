# Antigravity Implementation Directives: Benefit Differences + Management Allowances

Project: Sanad5 (Laravel/PHP)
Agent: Antigravity
Status: COMPLETED (BEN-ADJ-01 DONE, MGT-ALL-01 DONE)
Priority: P1
Language: EN identifiers/code, AR explanation
Strict: No code modification unless specified. Create directives only as requested.

## 1. Overview

This directive covers two items discussed:

1. **BEN-ADJ-01**: Handle benefit differences (adjustments) when salary/bylaw changes with effective date 2026-09-20 and benefits already paid up to 2026-09-30 (respect Settlement Freezing)
2. **MGT-ALL-01**: Implement Management/Executive Allowances (monthly allowances + executive compensation) not currently modeled

## 2. General Constraints

- DO NOT modify existing migrations. Create NEW migrations only if schema changes required.
- Respect Settlement Freezing: paid BenefitClaim records remain immutable (no retroactive recalculation of closed claims).
- Preserve financial integrity (no change to final numbers of closed vouchers/claims).
- Follow existing code style, Gate/Policy patterns, Arabic UI, English identifiers.
- Zero CJK. All blocks use required format.
- After each step run tests if applicable (php artisan test) per Implementation Order.

## 3. BEN-ADJ-01: Benefit Adjustments (Differences)

### Problem statement recap
- Benefits paid up to 2026-09-30
- New salary/bylaw effective 2026-09-20 (affects calculation)
- Need to handle differences for members whose benefit was paid from/on/after effective date without re-opening closed claims

### Design principle (must follow)
- **Immutable closed claims**: Do NOT edit enefit_claims with status in (approved/paid/closed/rejected) values that affect paid amounts. 
- Use **separate Adjustment Claims** (type = adjustment/correction) linked to original claim/reference.
- Apply new rates only to **unpaid/pending** or create **supplemental claim** for difference amount.
- Honor FinancialPeriodService::assertOpen and period closure rules.
- Respect existing T-30 (Settlement Freezing).

### Required Analysis
File references to verify:
- app/Http/Controllers/BenefitClaimController.php (workflow: create/store/approve/pay)
- app/Services/BenefitCalculationService.php (calculation by effective date/study)
- app/Models/BenefitClaim.php (fields, statuses, relationships)
- database/migrations/*benefit_claims* (schema for adjustments)

### Proposed Solution (safe)
1. **Extend BenefitClaim model/enum**: add claim_type (enum: 'original','adjustment','supplement') nullable/default 'original'. Add parent_claim_id, djustment_reason, djustment_ref.
2. **Business rule**: For claims with payment_date <= cutoff and status=paid → differences handled via new djustment claim (separate workflow). Never mutate paid claim amounts.
3. **Service method**: BenefitClaimService::createAdjustmentClaim(originalClaimId, reason) computes difference = (new_calc - paid_amount) only if > 0 (or signed per policy). Create adjustment with status pending → approval → pay (separate journal entries).
4. **UI**: Add action "Create Adjustment" (policy-gated) on show page for paid claims within policy window (visible only when difference exists).
5. **Reporting**: Mark adjustments clearly, exclude from "recalculation" of original.

### Implementation Steps (BEN-ADJ-01)
- STEP 1: Migration to add fields to benefit_claims: claim_type (string/default original), parent_claim_id (fk), adjustment_reason (text nullable), adjustment_ref (string nullable)
- STEP 2: Update BenefitClaim model (casts, fillable, relations parent/children)
- STEP 3: Extend BenefitCalculationService to compute difference vs paid amount (read effective study at original calc vs current)
- STEP 4: Add BenefitClaimService method createAdjustmentClaim (transactional, with approvals)
- STEP 5: Controller action + route + policy for adjustments (separate from edit of paid)
- STEP 6: Blade UI: show Adjustments panel on claims.show + button with policy check
- STEP 7: Tests: ensure paid claim not modified; adjustment created with correct sign/amount; audit logged

### Acceptance Criteria
- [x] Paid claims remain unchanged after creating adjustments (Settlement Freezing)
- [x] Adjustments create separate journal entries and payment vouchers
- [x] Workflow respects approvals (Maker-Checker, no auto-pay)
- [x] AuditLog recorded for adjustment creation/approve/pay
- [x] No regression to existing tests (100% green)
Status: DONE (fix(ben-adj-01))

## 4. MGT-ALL-01: Management/Executive Allowances

### Current state
- No dedicated models/routes/settings for monthly management allowances/executive compensation
- Can do manual JournalEntry/Voucher (exists) but no automation/configuration

### Requirements
- Configurable: define allowances (name, type, frequency monthly, amount/fixed or formula, account mapping)
- Assignable: by role/position (link to job_titles or specific employees? or positions)
- Automatable: generate monthly accruals/claims or vouchers
- Accounting: map to expense accounts via Mappings

### Proposed Schema (new tables)
1. management_allowances (id, code, name, description, allowance_type enum[fixed,percentage,formula], amount decimal, currency, frequency enum[monthly,quarterly], active boolean, effective_from, effective_to, sort_order)
2. management_allowance_assignments (id, allowance_id, assignable_type, assignable_id, amount_override decimal nullable, active boolean, effective_from,effective_to)
3. Optionally management_allowance_accruals (monthly batch) or generate Vouchers/JE on demand

### Settings/UI
- Add subsection under Settings > Subscriptions/Accounting or new tab "Allowances" (non-breaking). Or under Organization/HR if preferred. Recommend Settings > Benefits/HR with new card group "Management Allowances".
- CRUD for allowances, assignments (job_titles/entities/positions or members flagged)
- Mapping: link allowance to expense account (use existing account mappings or new mapping keys)

### Implementation Steps (MGT-ALL-01)
- STEP 1: Migration create management_allowances + management_allowance_assignments
- STEP 2: Models + relations (polymorphic assignment)
- STEP 3: Service ManagementAllowanceService (generateMonthlyBatch(month,year))
- STEP 4: Controller + routes (admin only) + policies
- STEP 5: Settings UI (Blade) with cards, preserve lock/edit mode
- STEP 6: Accounting integration: create Vouchers/JournalEntries via existing services (respect FinancialPeriod)
- STEP 7: Reports: include in expense reports (optional)
- STEP 8: Tests basic CRUD + generation

### Acceptance Criteria
- [x] CRUD works with existing UI patterns (lock/edit mode)
- [x] Monthly generation respects closed periods (blocked)
- [x] JE created with correct debit/credit and mappings
- [x] Permissions via Gates/Policies
- [x] Arabic UI preserved
Status: DONE (fix(mgt-all-01))

## 5. Execution Order (Recommended)

Execute in order: BEN-ADJ-01 steps 1-7, then MGT-ALL-01 1-8. After each group run php artisan test.

## 6. Verification Commands
- php artisan migrate --pretend (verify migrations)
- php artisan test
- php artisan route:list | grep adjustment/allowances

## 7. Notes
- BEN-ADJ-01 must NOT break existing claim workflow (backward compatible, default claim_type=original)
- MGT-ALL-01 isolated, no changes to core benefit calculation except references
- Both follow modular Service layer pattern existing in project