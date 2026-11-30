# Task: Simplify Multi-Step Workflow & Eliminate Window Scatter

## Context
Refer to `00_ux_guardrails.md`. The target workflow currently requires too many page transitions and separate windows.

## Target Workflow
- **Workflow Name:** [اكتب هنا اسم المهمة، مثلاً: تسجيل عضو جديد / صرف ميزة / استيراد الاشتراكات الشهرية]
- **Current Entry Route/View:** [اكتب المسار الحالي إن وجد]

## Step 1: Friction Analysis
1. Trace the current user journey from start to finish.
2. Count the exact number of clicks, page reloads, and separate views/modals currently required.
3. Propose a refactored flow that cuts clicks and page transitions by at least 50%.

## Step 2: Refactoring Patterns to Apply
Choose the best fit for this workflow:
- **Master-Detail Split View:** Keep the searchable list/table visible on the right, and load the selected record's details/actions on the left without leaving the page.
- **Slide-Over Drawer:** Move quick-create and quick-edit forms into a right/left slide-over panel so the user never loses their table filters or scroll position.
- **Inline Stepper / Tabs:** Consolidate multi-page sequential forms into a single container with a clear top progress bar (`Stepper`) and instant client/Livewire validation per step.

## Step 3: Implementation Constraints
- Preserve all existing server-side validations and database transactions.
- Ensure keyboard navigation (Enter/Esc) works smoothly inside modals and drawers.
- Provide a brief before/after summary of clicks and views reduced once done.