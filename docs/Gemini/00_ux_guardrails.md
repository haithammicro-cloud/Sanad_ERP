# Global UI/UX Refactoring Rules & Guardrails

## 1. Strict Backend Protection (DO NOT VIOLATE)
- **Zero Business Logic Changes:** Do NOT alter actuarial formulas, age-tiered subscription percentages, database schemas, migrations, or financial validation rules.
- **Inspect First:** Before writing any code, inspect the existing tech stack (Laravel, Livewire, Blade, CSS framework) and reuse existing components, routes, and controllers/Livewire methods.
- **Data Integrity:** Preserve all existing form bindings (`wire:model`, `name` attributes) and authorization checks.

## 2. Arabic RTL & Visual Standards
- Full **RTL (`dir="rtl"`)** layout compliance.
- **Space Utilization:** Use responsive CSS Grid / Card layouts. Eliminate dead whitespace and overly wide single-column forms.
- **Progressive Disclosure:** Hide rarely used or advanced fields inside collapsible accordions ("خيارات متقدمة").
- **Visual Hierarchy:** Every section card must have a clear title, a 1-line helper description explaining the impact of the setting, and clean spacing.

## 3. Interaction Patterns
- **No Page-Reload Scatter:** Prefer Livewire state transitions, Vertical Tabs, and Slide-over Drawers over navigating to separate pages for minor actions.
- **Dirty-State Action Bar:** Never place static "Save" buttons at the bottom of long pages. Use a sticky bottom bar that appears ONLY when form state is modified.