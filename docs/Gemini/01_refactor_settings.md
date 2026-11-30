# Task: Refactor Settings Module into a Unified Control Room

## Context
Refer to `00_ux_guardrails.md`. The current Settings module is cluttered and hard to navigate. Your goal is to redesign the UI/UX into a clean, 2-column Vertical Tabs architecture without breaking any existing backend bindings.

## Step 1: Audit (Required Before Coding)
1. Locate all existing settings routes, views, controllers, and Livewire components.
2. List every existing setting field and map it to one of the 5 logical groups below.
3. Present the mapping plan for approval before modifying files.

## Step 2: Layout Architecture
Build a unified Settings workspace with:
- **Right Sidebar (20%-25% width, sticky):**
  - Quick Search input at the top (`البحث في الإعدادات...`) to filter settings/cards live by Arabic keyword.
  - 5 Vertical Navigation Tabs:
    1. `بيانات وهوية الصندوق` (Fund Identity & Print Headers)
    2. `اللائحة وقواعد الاشتراكات` (Bylaws, Age-Tiered Rates & Salary Basis)
    3. `قواعد المزايا والصرف` (Benefits, Payout Formulas & Loans)
    4. `السنة المالية والمحاسبة` (Fiscal Year, Period Locking & Accounting)
    5. `النظام والصلاحيات` (Users, Roles, Audit Log, Backups & Excel Templates)
- **Left Content Area (75%-80% width):**
  - Render ONLY the active tab's settings grouped into clean **Cards**.
  - Each card: Header + 1-line description + 2-column grid for inputs where appropriate.

## Step 3: Critical UX Components
1. **Sticky Action Bar:** Appears fixed at the bottom ONLY when any field is modified (`dirty` state). Contains two buttons: `حفظ التغييرات` (Primary) and `إلغاء التعديلات` (Secondary).
2. **Effective Dates UI:** For subscription rates or bylaw rules that support historical values, display them in a compact inline table (`القيمة` | `تاريخ السريان` | `إجراء`) inside the card rather than overwriting old values blindly.
3. **Danger Zone Card:** Place destructive or system-wide actions (e.g., closing fiscal year, resetting balances) in a dedicated red-bordered card (`منطقة الإجراءات الحساسة`) requiring a confirmation modal with password/explicit confirmation.

## Execution Rule
Work tab by tab. After completing the shell and Tab 1, stop and verify everything compiles and binds correctly before proceeding to Tabs 2–5.