<?php

namespace App\Themes;

use App\Models\Theme;
use Illuminate\Support\Facades\Cache;

class CssGenerator
{
    /**
     * توليد CSS مع Cache دائم.
     * المفتاح يحتوي على updated_at حتى يُبطَل تلقائيًا عند أي تعديل.
     */
    public function for(Theme $theme): string
    {
        $key = "theme.css.{$theme->id}.".($theme->updated_at?->timestamp ?? 0);

        return Cache::rememberForever($key, fn () => $this->generate($theme));
    }

    /**
     * التوليد الفعلي.
     */
    public function generate(Theme $theme): string
    {
        $ctx = new ThemeContext($theme);
        $vars = $ctx->cssVars();

        // ─── 1. :root { --var: value; ... } ───
        $root = ":root {\n";
        foreach ($vars as $name => $value) {
            $root .= "  {$name}: {$value};\n";
        }
        $root .= "}\n";

        // ─── 2. المكوّنات الأساسية ومطابقة Bootstrap ───
        $base = $this->baseRules();

        // ─── 3. لمسات خاصة بكل طابع بصري ───
        $specific = $this->themeSpecificRules($theme);

        return $root.$base.$specific;
    }

    /**
     * قواعد CSS مشتركة وتكييف مكتبة Bootstrap مع Tokens الهوية.
     */
    protected function baseRules(): string
    {
        return <<<'CSS'

/* ═══════════════════════════════════════
   إعادة ضبط والخطوط العامة (تنسيق مريح ومكثف لكافة الهويات)
   ═══════════════════════════════════════ */
*, *::before, *::after { box-sizing: border-box; }

body {
  background-color: var(--c-bg, #fff) !important;
  color: var(--c-text, #000) !important;
  font-family: var(--font-body, sans-serif) !important;
  font-size: 0.865rem !important;
  line-height: var(--leading-body, 1.5) !important;
  margin: 0;
  padding: 0;
  min-height: 100vh;
  transition: background-color var(--dur, 150ms) var(--ease, ease),
              color var(--dur, 150ms) var(--ease, ease);
}

h1, h2, h3, h4, h5, h6, .card-title, .modal-title, .navbar-brand {
  font-family: var(--font-display, serif) !important;
  font-weight: var(--fw-display, 700) !important;
  letter-spacing: var(--tracking-display, 0);
  color: var(--c-text, #000);
  line-height: 1.25;
}

h1 { font-size: 1.35rem !important; margin-bottom: 0.45rem !important; }
h2 { font-size: 1.2rem !important; margin-bottom: 0.4rem !important; }
h3 { font-size: 1.05rem !important; margin-bottom: 0.35rem !important; }
h4 { font-size: 0.94rem !important; margin-bottom: 0.3rem !important; }
h5 { font-size: 0.88rem !important; margin-bottom: 0.25rem !important; }
h6 { font-size: 0.82rem !important; margin-bottom: 0.2rem !important; }

p, span, label, input, select, textarea, button, .form-control, .form-select, .table, .nav-link, .dropdown-item {
  font-family: var(--font-body, sans-serif);
}

a {
  color: var(--c-accent);
  text-decoration: none;
  transition: opacity var(--dur-fast, 80ms) var(--ease, ease);
}
a:hover { opacity: 0.85; }

code, pre, .ui-mono, .badge {
  font-family: var(--font-mono, monospace);
}

/* ═══════════════════════════════════════
   البطاقات ومكونات Bootstrap
   ═══════════════════════════════════════ */
.card, .ui-card {
  background-color: var(--c-surface, #fff) !important;
  color: var(--c-text, #000) !important;
  border: var(--border-w, 1px) var(--border-style, solid) var(--c-border, #ccc) !important;
  border-radius: var(--radius, 12px) !important;
  box-shadow: var(--shadow, none) !important;
  margin-bottom: 0.75rem !important;
  transition: box-shadow var(--dur, 150ms) var(--ease, ease),
              transform var(--dur, 150ms) var(--ease, ease);
}
.card:hover, .ui-card:hover {
  box-shadow: var(--shadow-hover, var(--shadow)) !important;
}

.card-header {
  background-color: var(--c-surface-alt, var(--c-surface)) !important;
  color: var(--c-text, #000) !important;
  border-bottom: var(--border-w, 1px) var(--border-style, solid) var(--c-border, #ccc) !important;
  border-top-left-radius: calc(var(--radius, 12px) - 1px) !important;
  border-top-right-radius: calc(var(--radius, 12px) - 1px) !important;
  font-weight: 700;
  padding: 0.5rem 0.9rem !important;
  font-size: 0.9rem !important;
}

.card-body {
  padding: 0.8rem 1rem !important;
}

.card-footer {
  background-color: var(--c-surface-alt, var(--c-surface)) !important;
  color: var(--c-muted, #666) !important;
  border-top: var(--border-w, 1px) var(--border-style, solid) var(--c-border, #ccc) !important;
  border-bottom-left-radius: calc(var(--radius, 12px) - 1px) !important;
  border-bottom-right-radius: calc(var(--radius, 12px) - 1px) !important;
  padding: 0.45rem 0.9rem !important;
  font-size: 0.82rem !important;
}

/* ═══════════════════════════════════════
   الأزرار الرشيقة
   ═══════════════════════════════════════ */
.btn, .ui-btn {
  font-family: var(--font-body, sans-serif) !important;
  border-radius: var(--radius-sm, var(--radius, 6px)) !important;
  border-width: var(--border-w, 1px) !important;
  border-style: var(--border-style, solid) !important;
  font-weight: 600;
  font-size: 0.82rem !important;
  padding: 0.3rem 0.7rem !important;
  transition: all var(--dur, 150ms) var(--ease, ease);
}

.btn-sm {
  font-size: 0.76rem !important;
  padding: 0.18rem 0.48rem !important;
  border-radius: calc(var(--radius-sm, 6px) - 2px) !important;
}

.btn-primary, .ui-btn--primary {
  background-color: var(--c-accent, #000) !important;
  color: var(--c-accent-fg, #fff) !important;
  border-color: var(--c-accent, #000) !important;
}
.btn-primary:hover, .ui-btn--primary:hover {
  filter: brightness(1.1);
  box-shadow: var(--shadow-hover, var(--shadow));
}

.btn-outline-primary {
  color: var(--c-accent) !important;
  border-color: var(--c-accent) !important;
  background-color: transparent !important;
}
.btn-outline-primary:hover {
  background-color: var(--c-accent) !important;
  color: var(--c-accent-fg, #fff) !important;
}

.btn-secondary {
  background-color: var(--c-surface-alt, #6c757d) !important;
  border-color: var(--c-border, #6c757d) !important;
  color: var(--c-text, #fff) !important;
}

.btn-success {
  background-color: var(--c-success, #198754) !important;
  border-color: var(--c-success, #198754) !important;
  color: #fff !important;
}

.btn-danger, .ui-btn--danger {
  background-color: var(--c-danger, #dc3545) !important;
  border-color: var(--c-danger, #dc3545) !important;
  color: #fff !important;
}

.btn-warning {
  background-color: var(--c-warning, #ffc107) !important;
  border-color: var(--c-warning, #ffc107) !important;
  color: #000 !important;
}

.btn-info {
  background-color: var(--c-info, #0dcaf0) !important;
  border-color: var(--c-info, #0dcaf0) !important;
  color: #fff !important;
}

/* ═══════════════════════════════════════
   حقول الإدخال والنماذج
   ═══════════════════════════════════════ */
.form-control, .form-select, .ui-input {
  background-color: var(--c-surface, #fff) !important;
  color: var(--c-text, #000) !important;
  border: var(--border-w, 1px) var(--border-style, solid) var(--c-border, #ccc) !important;
  border-radius: var(--radius-sm, var(--radius, 6px)) !important;
  padding: 0.28rem 0.6rem !important;
  font-family: var(--font-body, sans-serif);
  font-size: 0.84rem !important;
  height: 34px !important;
  min-height: 34px !important;
  transition: border-color var(--dur, 150ms) var(--ease, ease),
              box-shadow var(--dur, 150ms) var(--ease, ease);
}

.form-control:focus, .form-select:focus, .ui-input:focus {
  outline: none;
  border-color: var(--c-accent) !important;
  box-shadow: 0 0 0 3px color-mix(in srgb, var(--c-accent) 25%, transparent) !important;
}

.form-label {
  color: var(--c-text, #000);
  font-weight: 600;
  font-size: 0.81rem !important;
  margin-bottom: 0.2rem !important;
}

.input-group-text {
  background-color: var(--c-surface-alt, #eee) !important;
  border: var(--border-w, 1px) var(--border-style, solid) var(--c-border, #ccc) !important;
  color: var(--c-muted, #666) !important;
  border-radius: var(--radius-sm, var(--radius, 6px)) !important;
  font-size: 0.82rem !important;
  padding: 0.28rem 0.6rem !important;
}

/* ═══════════════════════════════════════
   الجداول المكثفة وسهلة العرض
   ═══════════════════════════════════════ */
.table, table {
  color: var(--c-text, #000) !important;
  border-color: var(--c-border, #dee2e6) !important;
  font-family: var(--font-body, sans-serif);
  font-size: 0.825rem !important;
  margin-bottom: 0.5rem !important;
}

.table th, .table td,
table th, table td {
  border-color: var(--c-border, #dee2e6) !important;
  padding: 0.36rem 0.52rem !important;
  font-size: 0.825rem !important;
  vertical-align: middle !important;
}

.table thead th,
table thead th {
  background-color: var(--c-surface-alt, #f8f9fa) !important;
  color: var(--c-text, #000) !important;
  font-weight: 700;
  font-size: 0.81rem !important;
  padding: 0.45rem 0.52rem !important;
  border-bottom: calc(var(--border-w, 1px) * 2) var(--border-style, solid) var(--c-border, #dee2e6) !important;
}

.table-striped > tbody > tr:nth-of-type(odd) > * {
  background-color: color-mix(in srgb, var(--c-surface-alt) 45%, transparent) !important;
  color: var(--c-text) !important;
}

.table-hover > tbody > tr:hover > * {
  background-color: color-mix(in srgb, var(--c-accent) 12%, var(--c-surface)) !important;
}

/* أزرار العمليات الرشيقة داخل الجداول */
.table .btn, .table .btn-sm {
  min-height: 26px !important;
  height: 26px !important;
  padding: 0.15rem 0.45rem !important;
  font-size: 0.75rem !important;
}

/* ═══════════════════════════════════════
   الشارات والتنبيهات
   ═══════════════════════════════════════ */
.badge, .ui-badge {
  display: inline-flex;
  align-items: center;
  padding: 0.22rem 0.55rem !important;
  border-radius: var(--radius-sm, var(--radius, 4px)) !important;
  font-size: 0.74rem !important;
  font-weight: 600;
  border: var(--border-w, 1px) var(--border-style, solid) var(--c-border, #ccc);
}

.alert {
  padding: 0.5rem 0.85rem !important;
  font-size: 0.83rem !important;
  border-radius: var(--radius-sm, var(--radius, 8px)) !important;
  border-width: var(--border-w, 1px) !important;
  border-style: var(--border-style, solid) !important;
  margin-bottom: 0.75rem !important;
}

/* ═══════════════════════════════════════
   النوافذ المنبثقة والقوائم المنسدلة
   ═══════════════════════════════════════ */
html {
  overflow-y: scroll;
}

body.modal-open {
  overflow: hidden !important;
  padding-right: 0 !important;
  padding-left: 0 !important;
}

body.modal-open[style] {
  padding-right: 0 !important;
  padding-left: 0 !important;
}

.modal-open .fixed-top,
.modal-open .fixed-bottom,
.modal-open .is-fixed,
.modal-open header,
.modal-open .snow-topbar,
.modal-open .brutalist-nav {
  padding-right: 0 !important;
  padding-left: 0 !important;
}

.modal {
  z-index: 1060 !important;
  overflow-x: hidden !important;
  overflow-y: auto !important;
}

.modal-backdrop {
  z-index: 1050 !important;
}

body.modal-open .card,
body.modal-open .ui-card,
body.modal-open .btn,
body.modal-open .table {
  transform: none !important;
  transition: none !important;
}

.modal-content {
  background-color: var(--c-surface, #fff) !important;
  color: var(--c-text, #000) !important;
  border: var(--border-w, 1px) var(--border-style, solid) var(--c-border, #ccc) !important;
  border-radius: var(--radius, 12px) !important;
  box-shadow: var(--shadow-hover, var(--shadow)) !important;
}

.modal-header {
  border-bottom: var(--border-w, 1px) var(--border-style, solid) var(--c-border, #ccc) !important;
  background-color: var(--c-surface-alt, transparent) !important;
  padding: 0.65rem 1rem !important;
}

.modal-body {
  padding: 1rem 1.15rem !important;
}

.modal-footer {
  border-top: var(--border-w, 1px) var(--border-style, solid) var(--c-border, #ccc) !important;
  padding: 0.55rem 1rem !important;
}

.dropdown-menu {
  background-color: var(--c-surface, #fff) !important;
  border: var(--border-w, 1px) var(--border-style, solid) var(--c-border, #ccc) !important;
  border-radius: var(--radius-sm, var(--radius, 10px)) !important;
  box-shadow: var(--shadow, 0 10px 25px rgba(0,0,0,0.15)) !important;
  padding: 0.4rem 0 !important;
}

.dropdown-item {
  color: var(--c-text, #000) !important;
  font-family: var(--font-body, sans-serif);
  font-size: 0.84rem !important;
  padding: 0.38rem 0.85rem !important;
  transition: all var(--dur-fast, 80ms) var(--ease, ease);
}

.dropdown-item:hover, .dropdown-item:focus {
  background-color: var(--c-accent) !important;
  color: var(--c-accent-fg, #fff) !important;
}

.dropdown-divider {
  border-color: var(--c-border, #eee) !important;
  margin: 0.3rem 0 !important;
}

/* ═══════════════════════════════════════
   Select2 توافق مع الهوية
   ═══════════════════════════════════════ */
.select2-container--bootstrap-5 .select2-selection {
  background-color: var(--c-surface, #fff) !important;
  border-color: var(--c-border, #ccc) !important;
  border-radius: var(--radius-sm, var(--radius, 8px)) !important;
  color: var(--c-text, #000) !important;
  min-height: 34px !important;
  font-size: 0.84rem !important;
}

.select2-container--bootstrap-5 .select2-dropdown {
  background-color: var(--c-surface, #fff) !important;
  border-color: var(--c-border, #ccc) !important;
  border-radius: var(--radius-sm, var(--radius, 8px)) !important;
  color: var(--c-text, #000) !important;
}

.select2-container--bootstrap-5 .select2-results__option--highlighted[aria-selected] {
  background-color: var(--c-accent, #0d6efd) !important;
  color: var(--c-accent-fg, #fff) !important;
}

/* ═══════════════════════════════════════
   حاوية المحتوى والتخطيط (استغلال كامل ومرن للمساحة)
   ═══════════════════════════════════════ */
.content-wrapper {
  max-width: var(--container-max, 100%) !important;
  margin: 0 auto;
  padding: var(--content-padding, 0.85rem 1.25rem) !important;
}

.ui-container {
  max-width: var(--container-max, 100%) !important;
  margin: 0 auto;
  padding: 0 var(--content-padding, 1rem) !important;
}

.ui-grid {
  display: grid;
  gap: calc(1rem * var(--density, 1));
}
CSS;
    }

    /**
     * قواعد وتأثيرات بصرية خاصة لكل نمط/طابع بصري
     */
    protected function themeSpecificRules(Theme $theme): string
    {
        $slug = $theme->slug;

        return match ($slug) {
            'brutalist' => <<<'CSS'

/* ─── نيو بروتاليزم — حركات حادة وضغط ثلاثي الأبعاد ─── */
.btn:active, .ui-btn:active {
  transform: translate(3px, 3px) !important;
  box-shadow: none !important;
}
.card {
  border-width: 3px !important;
}
.btn {
  text-transform: uppercase;
  font-weight: 700 !important;
}
.badge {
  border-width: 2px !important;
  font-weight: 800;
}
CSS,

            'aurora' => <<<'CSS'

/* ─── أورورا الزجاجية — البلور والشفافية والتدرج الشفقي ─── */
body {
  background-image:
    radial-gradient(at 0% 0%, rgba(139, 92, 246, 0.22) 0px, transparent 55%),
    radial-gradient(at 100% 100%, rgba(236, 72, 153, 0.18) 0px, transparent 55%) !important;
  background-attachment: fixed !important;
}
.card, .dropdown-menu, .modal-content, .island-navbar {
  backdrop-filter: blur(20px) saturate(180%);
  -webkit-backdrop-filter: blur(20px) saturate(180%);
}
.table {
  --bs-table-bg: transparent !important;
}
CSS,

            'luxury' => <<<'CSS'

/* ─── الفخامة الملكية — خطوط كلاسيكية ولمسات الذهب ─── */
.card-header {
  border-bottom: 2px solid #D97706 !important;
}
.navbar-brand {
  letter-spacing: 0.04em;
}
.btn-primary {
  background: linear-gradient(135deg, #064E3B 0%, #04392b 100%) !important;
  border-color: #D97706 !important;
}
CSS,

            'cyber' => <<<'CSS'

/* ─── سايبر ماتريكس — توهج ليزري وشبكة خلفية تقنية ─── */
body {
  background-image:
    linear-gradient(rgba(0, 255, 163, 0.03) 1px, transparent 1px),
    linear-gradient(90deg, rgba(0, 255, 163, 0.03) 1px, transparent 1px) !important;
  background-size: 30px 30px !important;
  background-attachment: fixed !important;
}
.card {
  border-color: #1E293B !important;
}
.card:hover {
  border-color: #00FFA3 !important;
  box-shadow: 0 0 25px rgba(0, 255, 163, 0.35) !important;
}
.btn-primary {
  background-color: #00FFA3 !important;
  color: #060911 !important;
  font-weight: 700;
  box-shadow: 0 0 15px rgba(0, 255, 163, 0.3);
}
.btn-primary:hover {
  box-shadow: 0 0 25px rgba(0, 255, 163, 0.6);
}
CSS,

            'nordic' => <<<'CSS'

/* ─── المرجان الاسكندنافي — نظافة فائقة وألوان مبهجة ─── */
.card {
  border: 1px solid #E2E8F0 !important;
}
.btn-primary {
  background-color: #FF5757 !important;
  border-color: #FF5757 !important;
  color: #FFFFFF !important;
}
.btn-primary:hover {
  background-color: #E64545 !important;
}
CSS,

            'original_step1' => <<<'CSS'

/* ─── الأصالة الاكتوارية (Step 1 OKLCH Editorial) ─── */
:root {
  --paper: oklch(0.985 0.006 95);
  --panel: oklch(0.996 0.003 95);
  --panel-2: oklch(0.966 0.008 95);
  --ink: oklch(0.26 0.012 220);
  --ink-soft: oklch(0.45 0.012 220);
  --line: oklch(0.90 0.008 200);
  --primary: oklch(0.46 0.072 196);
  --primary-deep: oklch(0.36 0.070 200);
  --primary-tint: oklch(0.95 0.020 196);
}
.card {
  border-radius: 18px !important;
  border: 1px solid #DEE3E5 !important;
  background-color: #FEFEFC !important;
}
.table thead th {
  background-color: #F4F2EC !important;
  color: #515B61 !important;
  font-size: 0.8rem;
}
.btn-primary {
  background-color: #114952 !important;
  border-color: #114952 !important;
  color: #FFFFFF !important;
  border-radius: 10px !important;
}
.btn-primary:hover {
  background-color: #1F636C !important;
}
.badge {
  border-radius: 20px !important;
  font-variant-numeric: tabular-nums;
}
CSS,

            'joo_pastel' => <<<'CSS'

/* ─── جو تولز باستيل (Joo Bento & Squircles) ─── */
.card {
  border-radius: 24px !important;
  border: 1px solid #E4ECFA !important;
  box-shadow: 0 8px 24px -4px rgba(91, 110, 245, 0.07) !important;
}
.card-header {
  background-color: #FFFFFF !important;
  border-bottom: 1px solid #EEF3FC !important;
}
.btn-primary {
  background: linear-gradient(135deg, #5B6EF5 0%, #7C5CFA 100%) !important;
  border: none !important;
  color: #FFFFFF !important;
  border-radius: 16px !important;
  box-shadow: 0 6px 16px rgba(91, 110, 245, 0.28) !important;
}
.btn-primary:hover {
  transform: translateY(-2px);
  box-shadow: 0 10px 22px rgba(91, 110, 245, 0.38) !important;
}
.form-control, .form-select {
  background-color: #F8FAFF !important;
  border: 1px solid #DCE6F7 !important;
  border-radius: 16px !important;
}
CSS,

            'neomorphism' => <<<'CSS'

/* ─── نيومورفيزم النحت الناعم (Neomorphism Soft UI) ─── */
body {
  background-color: #E0E5EC !important;
}
.card, .modal-content {
  background-color: #E0E5EC !important;
  border: none !important;
  border-radius: 22px !important;
  box-shadow: 9px 9px 18px rgba(163, 177, 198, 0.65), -9px -9px 18px rgba(255, 255, 255, 0.88) !important;
}
.card-header, .card-footer {
  background-color: transparent !important;
  border-color: rgba(163, 177, 198, 0.25) !important;
}
.form-control, .form-select, .ui-input {
  background-color: #E0E5EC !important;
  border: none !important;
  border-radius: 14px !important;
  box-shadow: inset 5px 5px 10px rgba(163, 177, 198, 0.65), inset -5px -5px 10px rgba(255, 255, 255, 0.88) !important;
  color: #2D3748 !important;
}
.form-control:focus, .form-select:focus {
  box-shadow: inset 6px 6px 12px rgba(163, 177, 198, 0.75), inset -6px -6px 12px rgba(255, 255, 255, 0.95), 0 0 0 2px rgba(72, 187, 120, 0.35) !important;
}
.btn {
  background-color: #E0E5EC !important;
  border: none !important;
  color: #2D3748 !important;
  border-radius: 14px !important;
  box-shadow: 5px 5px 10px rgba(163, 177, 198, 0.65), -5px -5px 10px rgba(255, 255, 255, 0.88) !important;
}
.btn:hover {
  color: #2F855A !important;
}
.btn:active {
  box-shadow: inset 4px 4px 8px rgba(163, 177, 198, 0.65), inset -4px -4px 8px rgba(255, 255, 255, 0.88) !important;
}
.btn-primary {
  color: #276749 !important;
  font-weight: 800 !important;
  border-right: 4px solid #48BB78 !important;
}
.badge {
  border: none !important;
  box-shadow: inset 2px 2px 5px rgba(0, 0, 0, 0.12);
}
CSS,

            'skeuomorphism' => <<<'CSS'

/* ─── سكيومورفيزم الواقعية الفيزيائية (Skeuomorphism Tactile 3D) ─── */
body {
  background: radial-gradient(circle at 50% 20%, #E5E7EC 0%, #C8CCD4 100%) !important;
  background-attachment: fixed !important;
}
.card, .modal-content {
  background: linear-gradient(165deg, #F5F6F9 0%, #DCDEE6 100%) !important;
  border: 1px solid #B0B6C2 !important;
  border-radius: 22px !important;
  box-shadow:
    0 12px 24px rgba(0, 0, 0, 0.18),
    0 3px 6px rgba(0, 0, 0, 0.12),
    inset 0 2px 1px rgba(255, 255, 255, 0.95) !important;
}
.card-header {
  background: linear-gradient(180deg, #ECEEF3 0%, #D5D9E2 100%) !important;
  border-bottom: 1px solid #B0B6C2 !important;
  box-shadow: inset 0 1px 0 #FFFFFF;
}
.form-control, .form-select {
  background: #CFD3DC !important;
  border: 1px solid #9FA6B3 !important;
  border-radius: 12px !important;
  box-shadow: inset 0 3px 6px rgba(0, 0, 0, 0.22), 0 1px 0 rgba(255, 255, 255, 0.85) !important;
  color: #1F242D !important;
}
.btn {
  background: linear-gradient(180deg, #F9FAFC 0%, #D6DAE3 100%) !important;
  border: 1px solid #9BA2B0 !important;
  border-radius: 999px !important;
  color: #1F242D !important;
  box-shadow: 0 4px 7px rgba(0, 0, 0, 0.18), inset 0 1px 1px #FFFFFF !important;
}
.btn-primary {
  background: linear-gradient(180deg, #FF7E42 0%, #E85315 100%) !important;
  border-color: #C2410C !important;
  color: #FFFFFF !important;
  text-shadow: 0 1px 1px rgba(0, 0, 0, 0.35);
  box-shadow: 0 5px 12px rgba(255, 107, 43, 0.42), inset 0 1px 1px rgba(255, 255, 255, 0.5) !important;
}
.btn:active {
  box-shadow: inset 0 3px 6px rgba(0, 0, 0, 0.35) !important;
  transform: translateY(1px);
}
CSS,

            'snow_vivid' => <<<'CSS'

/* ═══════════════════════════════════════════════════════════════
   الهوية الافتراضية الحديثة: الأبيض الثلجي والكارتون المشرق (Snow Vivid)
   تنسيق مكثف عالي الكفاءة (Compact High-Density UI) واستغلال كامل للمساحات
   ═══════════════════════════════════════════════════════════════ */

/* 1. خلفية موحدة بيضاء ثلجية ناعمة توفر تباين ناصع مع البطاقات البيضاء */
body, .content-wrapper, main {
  background-color: #EEF2F6 !important;
  color: #18181B !important;
  font-size: 0.86rem !important;
  line-height: 1.5 !important;
}

.content-wrapper {
  padding: 0.75rem 1.25rem !important;
  max-width: 100% !important;
}

/* 2. تباين أسود فائق الوضوح وأحجام متناسقة للعناوين */
h1, h2, h3, h4, h5, h6,
.card-title, .modal-title, .navbar-brand,
.page-title, .section-title, thead th {
  color: #000000 !important;
  font-weight: 800 !important;
  letter-spacing: -0.015em;
}

h1 { font-size: 1.3rem !important; margin-bottom: 0.4rem !important; }
h2 { font-size: 1.15rem !important; margin-bottom: 0.35rem !important; }
h3 { font-size: 1.02rem !important; margin-bottom: 0.3rem !important; }
h4 { font-size: 0.92rem !important; margin-bottom: 0.25rem !important; }
h5 { font-size: 0.85rem !important; margin-bottom: 0.2rem !important; }
h6 { font-size: 0.8rem !important; margin-bottom: 0.2rem !important; }

p, span, label, td, .form-label, .dropdown-item {
  color: #18181B;
  font-weight: 500;
}

.text-muted, small.text-muted {
  color: #52525B !important;
}

/* 3. بطاقات بيضاء ناصعة بحواف كرتونية ناعمة ومساحات ذكية */
.card, .ui-card {
  background-color: #FFFFFF !important;
  border: 1px solid #E2E8F0 !important;
  border-radius: 12px !important;
  box-shadow: 0 2px 8px -1px rgba(15, 23, 42, 0.05), 0 1px 3px rgba(15, 23, 42, 0.02) !important;
  margin-bottom: 0.75rem !important;
  transition: transform 0.18s cubic-bezier(0.34, 1.56, 0.64, 1), box-shadow 0.18s ease !important;
}
.card:hover, .ui-card:hover {
  transform: translateY(-1px);
  box-shadow: 0 8px 20px -3px rgba(37, 99, 235, 0.10), 0 2px 6px -1px rgba(15, 23, 42, 0.04) !important;
}

.card-header {
  background-color: #FFFFFF !important;
  border-bottom: 1px solid #F1F5F9 !important;
  border-top-left-radius: 11px !important;
  border-top-right-radius: 11px !important;
  font-weight: 800 !important;
  color: #000000 !important;
  padding: 0.5rem 0.85rem !important;
  font-size: 0.88rem !important;
}

.card-body {
  padding: 0.75rem 0.95rem !important;
}

.card-footer {
  background-color: #FAFAFA !important;
  border-top: 1px solid #F1F5F9 !important;
  border-bottom-left-radius: 11px !important;
  border-bottom-right-radius: 11px !important;
  padding: 0.45rem 0.85rem !important;
}

/* 4. جداول عالية الكثافة وسهلة الرؤية وموفرة للمساحات */
.table, table {
  --bs-table-bg: #FFFFFF;
  border-color: #F1F5F9 !important;
  font-size: 0.82rem !important;
  margin-bottom: 0.5rem !important;
}

.table th, .table td,
table th, table td {
  padding: 0.35rem 0.5rem !important;
  font-size: 0.82rem !important;
  vertical-align: middle !important;
}

.table thead th,
table thead th {
  background-color: #F8FAFC !important;
  color: #000000 !important;
  font-weight: 800 !important;
  border-bottom: 2px solid #E2E8F0 !important;
  font-size: 0.8rem !important;
  padding: 0.45rem 0.5rem !important;
}

.table-hover tbody tr:hover td {
  background-color: #F1F5F9 !important;
}

/* 5. تمييز لوني دقيق للأرقام المحاسبية (موجب / سالب / أرباح / خسائر) */
.text-success, .num-positive, .profit-val, .amount-positive {
  color: #059669 !important;
  font-weight: 700 !important;
  font-variant-numeric: tabular-nums;
}

.text-danger, .num-negative, .loss-val, .amount-negative {
  color: #DC2626 !important;
  font-weight: 700 !important;
  font-variant-numeric: tabular-nums;
}

.badge-profit, .badge-positive {
  background-color: #ECFDF5 !important;
  color: #059669 !important;
  border: 1px solid #A7F3D0 !important;
  font-weight: 700;
  border-radius: 999px !important;
  padding: 0.18rem 0.5rem !important;
  font-size: 0.74rem !important;
}

.badge-loss, .badge-negative {
  background-color: #FEF2F2 !important;
  color: #DC2626 !important;
  border: 1px solid #FECACA !important;
  font-weight: 700;
  border-radius: 999px !important;
  padding: 0.18rem 0.5rem !important;
  font-size: 0.74rem !important;
}

/* 6. أزرار كرتونية ناعمة بحجم رشيق وعملي */
.btn, .ui-btn {
  border-radius: 8px !important;
  font-weight: 700 !important;
  font-size: 0.8rem !important;
  padding: 0.28rem 0.65rem !important;
  transition: all 0.16s cubic-bezier(0.34, 1.56, 0.64, 1) !important;
}

.btn:hover, .ui-btn:hover {
  transform: translateY(-1px) scale(1.02);
}
.btn:active, .ui-btn:active {
  transform: translateY(1px) scale(0.97) !important;
}

.btn-sm {
  padding: 0.18rem 0.45rem !important;
  font-size: 0.75rem !important;
  border-radius: 6px !important;
}

/* أزرار العمليات الدائرية داخل الجداول */
.table .btn, .table .btn-sm {
  min-height: 26px !important;
  height: 26px !important;
  padding: 0.15rem 0.45rem !important;
  font-size: 0.74rem !important;
}

.btn-primary {
  background: linear-gradient(135deg, #2563EB 0%, #1D4ED8 100%) !important;
  border: none !important;
  box-shadow: 0 3px 10px rgba(37, 99, 235, 0.28) !important;
  color: #FFFFFF !important;
}

.btn-success {
  background: linear-gradient(135deg, #10B981 0%, #059669 100%) !important;
  border: none !important;
  box-shadow: 0 3px 10px rgba(16, 185, 129, 0.28) !important;
  color: #FFFFFF !important;
}

.btn-danger {
  background: linear-gradient(135deg, #EF4444 0%, #DC2626 100%) !important;
  border: none !important;
  box-shadow: 0 3px 10px rgba(239, 68, 68, 0.28) !important;
  color: #FFFFFF !important;
}

.btn-warning {
  background: linear-gradient(135deg, #F59E0B 0%, #D97706 100%) !important;
  border: none !important;
  box-shadow: 0 3px 10px rgba(245, 158, 11, 0.28) !important;
  color: #FFFFFF !important;
}

.btn-info {
  background: linear-gradient(135deg, #06B6D4 0%, #0891B2 100%) !important;
  border: none !important;
  box-shadow: 0 3px 10px rgba(6, 182, 212, 0.28) !important;
  color: #FFFFFF !important;
}

/* 7. شارات الحالات الكرتونية الرشيقة */
.badge, .ui-badge {
  border-radius: 999px !important;
  font-weight: 700 !important;
  padding: 0.22rem 0.55rem !important;
  font-size: 0.74rem !important;
  letter-spacing: 0.01em;
}

/* 8. حقول الإدخال البيضاء الرشيقة */
.form-control, .form-select, .ui-input {
  background-color: #FFFFFF !important;
  border: 1px solid #CBD5E1 !important;
  border-radius: 8px !important;
  color: #18181B !important;
  font-weight: 500;
  font-size: 0.82rem !important;
  height: 33px !important;
  min-height: 33px !important;
  padding: 0.25rem 0.55rem !important;
}
.form-control:focus, .form-select:focus {
  border-color: #2563EB !important;
  box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15) !important;
}

.form-label {
  font-size: 0.8rem !important;
  font-weight: 700 !important;
  margin-bottom: 0.2rem !important;
  color: #000000 !important;
}

.alert {
  padding: 0.45rem 0.85rem !important;
  font-size: 0.82rem !important;
  border-radius: 9px !important;
  margin-bottom: 0.75rem !important;
}
CSS,

            'emplyee_cairo_blue' => <<<'CSS'

/* ═══════════════════════════════════════════════════════
   الهوية المؤسسية البترولية — نمط الموارد والتشغيل (Emplyee Cairo Blue)
   ═══════════════════════════════════════════════════════ */
:root {
  --sidebar-bg: #1a3a5c;
  --sidebar-hover: #2a5a8c;
  --top-nav-bg: #ffffff;
  --accent: #1a5276;
}

/* شريط التنقل العلوي النقي مع خط الفصل البترولي الداكن */
.island-navbar, .navbar, .top_nav {
  background: #ffffff !important;
  border-bottom: 2px solid #1a3a5c !important;
  box-shadow: 0 2px 10px rgba(26, 58, 92, 0.06) !important;
}

.island-navbar .nav-link:hover, .navbar .nav-link:hover {
  color: #1a5276 !important;
  background-color: #f0f4f8 !important;
  border-radius: 6px !important;
}

/* بطاقات التصميم المؤسسي الموحد */
.card, .x_panel, .ds-card {
  border-radius: 10px !important;
  border: 1px solid #eef2f5 !important;
  box-shadow: 0 2px 12px rgba(0, 0, 0, 0.05) !important;
  transition: transform 0.2s ease, box-shadow 0.2s ease !important;
}

.card:hover, .ds-card:hover {
  transform: translateY(-2px) !important;
  box-shadow: 0 6px 20px rgba(26, 82, 118, 0.10) !important;
}

.card-header, .ds-card-header {
  background: linear-gradient(135deg, #1a3a5c 0%, #2a5a8c 100%) !important;
  color: #ffffff !important;
  border-radius: 10px 10px 0 0 !important;
  font-weight: 700 !important;
  padding: 10px 16px !important;
}

.card-header h1, .card-header h2, .card-header h3, .card-header h4, .card-header h5, .card-header h6,
.card-header .card-title, .card-header span, .card-header i {
  color: #ffffff !important;
}

/* الأزرار المؤسسية */
.btn {
  border-radius: 6px !important;
  transition: all 0.2s ease !important;
}

.btn-primary, .btn-main {
  background: linear-gradient(135deg, #1a3a5c 0%, #1a5276 100%) !important;
  border-color: #1a3a5c !important;
  color: #ffffff !important;
  font-weight: 600 !important;
}

.btn-primary:hover, .btn-main:hover {
  background: linear-gradient(135deg, #2a5a8c 0%, #1a3a5c 100%) !important;
  transform: translateY(-1px) !important;
  box-shadow: 0 4px 12px rgba(26, 82, 118, 0.25) !important;
}

/* حقول الإدخال */
.form-control, .form-select, .select2-container--bootstrap-5 .select2-selection {
  border-radius: 6px !important;
  border-color: #dde2e8 !important;
}

.form-control:focus, .form-select:focus {
  border-color: #1a5276 !important;
  box-shadow: 0 0 0 3px rgba(26, 82, 118, 0.15) !important;
}

/* الجداول المؤسسية الرصينة */
table.table {
  border-radius: 8px !important;
  overflow: hidden !important;
}

table.table thead th {
  background: #f5f7fa !important;
  border-bottom: 2px solid #e2e6ea !important;
  color: #1a3a5c !important;
  font-weight: 700 !important;
}

table.table tbody tr:hover {
  background-color: #f8fafc !important;
}

/* بادجات الحالة المعتمدة */
.badge {
  border-radius: 6px !important;
  font-weight: 600 !important;
}

/* مؤشرات وأرقام الإحصائيات (Stat Cards) — مطابقة للصورة رقم 2 و 3 */
.ds-stat, .kpi-card, .stat-card {
  border-radius: 12px !important;
  padding: 1.25rem 1rem !important;
  text-align: center !important;
  position: relative !important;
  overflow: hidden !important;
  transition: transform 0.2s ease, box-shadow 0.2s ease !important;
  border: 1px solid #eef2f5 !important;
  background: #ffffff !important;
}
.ds-stat:hover, .kpi-card:hover, .stat-card:hover {
  transform: translateY(-3px) !important;
  box-shadow: 0 6px 20px rgba(0, 0, 0, 0.08) !important;
}

/* بطاقات الإحصائيات الملونة المتناغمة (Pastel Tinted KPI Cards) */
.stat-card-blue, .ds-stat.blue {
  background: #e8f4fc !important;
  color: #1565c0 !important;
  border: 1px solid #bbdefb !important;
}
.stat-card-blue .stat-number, .ds-stat.blue h3 {
  color: #1565c0 !important;
  font-weight: 800 !important;
}

.stat-card-green, .ds-stat.green {
  background: #eafaf1 !important;
  color: #2e7d32 !important;
  border: 1px solid #c8e6c9 !important;
}
.stat-card-green .stat-number, .ds-stat.green h3 {
  color: #2e7d32 !important;
  font-weight: 800 !important;
}

.stat-card-red, .ds-stat.red {
  background: #fdeef1 !important;
  color: #c62828 !important;
  border: 1px solid #f8bbd0 !important;
}
.stat-card-red .stat-number, .ds-stat.red h3 {
  color: #c62828 !important;
  font-weight: 800 !important;
}

.stat-card-orange, .ds-stat.orange, .ds-stat.amber {
  background: #fef7e9 !important;
  color: #e65100 !important;
  border: 1px solid #ffe0b2 !important;
}
.stat-card-orange .stat-number, .ds-stat.orange h3 {
  color: #e65100 !important;
  font-weight: 800 !important;
}

/* ترويسات البطاقات المتنوعة بحسب السياق */
.card-header-danger, .card-header.bg-danger {
  background: linear-gradient(135deg, #c0392b 0%, #e74c3c 100%) !important;
  color: #ffffff !important;
}

.card-header-teal, .card-header.bg-teal, .card-header.bg-success {
  background: linear-gradient(135deg, #00695c 0%, #00897b 100%) !important;
  color: #ffffff !important;
}

.card-header-warning, .card-header.bg-warning {
  background: linear-gradient(135deg, #d35400 0%, #f39c12 100%) !important;
  color: #ffffff !important;
}

/* أزرار الإجراءات السريعة (Square Action Buttons) */
.btn-action-edit, .btn-warning.btn-sm {
  background: #f39c12 !important;
  border-color: #f39c12 !important;
  color: #ffffff !important;
}
.btn-action-delete, .btn-danger.btn-sm {
  background: #e74c3c !important;
  border-color: #e74c3c !important;
  color: #ffffff !important;
}
.btn-action-view, .btn-info.btn-sm {
  background: #00bcd4 !important;
  border-color: #00bcd4 !important;
  color: #ffffff !important;
}
CSS,

            'ink_parchment' => <<<'CSS'
/* ─── مِداد وَرَق — طابع المخطوطات: حبر، ختم، حواشٍ برونزية ─── */
h1, h2, h3, .card-title, .modal-title, .navbar-brand { text-rendering: optimizeLegibility; }
.navbar-brand { font-family: 'Amiri', serif !important; font-weight: 700; letter-spacing: 0.01em; }

.card { border-color: #E5DCCB !important; }
.card-header {
  background: linear-gradient(180deg, #FFFFFF 0%, #FAF7F0 100%) !important;
  border-bottom: 2px solid #8C6A3F !important;
  font-family: 'Amiri', serif !important;
  font-size: 1rem !important;
}

table.table thead th {
  background: #F3EDE2 !important;
  color: #2B2118 !important;
  border-bottom: 3px double #8C6A3F !important; /* الخط المزدوج للمخطوط */
}

.btn-primary {
  background: #0F6B5C !important;
  border-color: #0C5A4E !important;
  box-shadow: inset 0 1px 0 rgba(255,255,255,0.12) !important;
}
.btn-primary:hover { background: #0C5A4E !important; }

.badge { border-radius: 3px !important; letter-spacing: 0.01em; }

/* أرقام محاسبية بلون الحبر — .num-negative/.amount-negative نفس مُعرَّفات القواعد القائمة في CssGenerator، و.text-danger مُستخدَم فعلياً في الجداول اليوم */
.num-negative, .amount-negative, .text-danger { color: #A93B2B !important; }
CSS,

            'stone_steel' => <<<'CSS'
/* ─── حَجَر وَفُولاذ — طابع العمارة: عوارض، مخططات، دقّة باردة ─── */
body {
  background-image:
    repeating-linear-gradient(0deg, rgba(53, 106, 125, 0.025) 0 1px, transparent 1px 28px),
    repeating-linear-gradient(90deg, rgba(53, 106, 125, 0.025) 0 1px, transparent 1px 28px) !important;
}

.card, .modal-content {
  border-radius: 4px !important;
  border-color: #D5DCD8 !important;
}
.card-header {
  background: #FFFFFF !important;
  border-bottom: 1px solid #D5DCD8 !important;
  box-shadow: inset 0 3px 0 #356A7D !important; /* العارضة الفولاذية */
  border-radius: 3px 3px 0 0 !important;
  color: #1C2321 !important;
  font-family: 'NotoKufiArabic', sans-serif !important;
  font-size: 0.86rem !important;
}

table.table thead th {
  background: #E8ECEA !important;
  color: #1C2321 !important;
  border-bottom: 2px solid #356A7D !important;
  font-size: 0.78rem !important;
}

.btn { border-radius: 3px !important; }
.btn-primary {
  background: #356A7D !important;
  border-color: #2B5666 !important;
}
.btn-primary:hover { background: #2B5666 !important; }

/* لمسة النحاس: شارات الحالة الهامة فقط */
.badge.bg-warning { background: #A6633C !important; }

.form-control:focus, .form-select:focus {
  border-color: #356A7D !important;
  box-shadow: 0 0 0 2px rgba(53, 106, 125, 0.14) !important;
}
CSS,

            'soft_dawn' => <<<'CSS'
/* ─── السَّحَر الهادئ — طابع الفجر: طين، مريمية، زوايا ناعمة ─── */
/* ملاحظة: .stat-card-* و .ds-stat.* = نفس مُعرَّفات case emplyee_cairo_blue (CssGenerator.php:1103-1141) — محفوظة لـ Convention المشروع ومستقبلاً لبطاقات KPI؛ الأثر الفوري اليوم من radius 16px + أزرار الطين + thead كريمي */
.card, .ui-card { border-radius: 16px !important; border-color: #E9DFD4 !important; }
.card-header {
  background: #FFFFFF !important;
  border-bottom: 1px solid #F5EEE7 !important;
  border-radius: 15px 15px 0 0 !important;
  color: #312A24 !important;
  font-weight: 800 !important;
}

table.table thead th {
  background: #F5EEE7 !important;
  color: #312A24 !important;
  border-bottom: 2px solid #E9DFD4 !important;
}

/* الأزرار: تدرّج طيني مخملي واحد الاتجاه */
.btn-primary {
  background: linear-gradient(135deg, #B4654E 0%, #A85D47 100%) !important;
  border: none !important;
  border-radius: 10px !important;
}
.btn-primary:hover { filter: brightness(1.06); transform: translateY(-1px); }
.btn { border-radius: 10px !important; }

/* بطاقات الإحصاء: حلويات الفجر الثلاث */
.stat-card-blue, .ds-stat.blue  { background: #EFF3F0 !important; color: #4A6355 !important; border: 1px solid #DCE5DE !important; }
.stat-card-green, .ds-stat.green { background: #F0F4EC !important; color: #55704F !important; border: 1px solid #DFE8D8 !important; }
.stat-card-red, .ds-stat.red    { background: #F8EFEB !important; color: #9B5140 !important; border: 1px solid #EEDDD6 !important; }
.stat-card-orange, .ds-stat.orange { background: #F8F2E6 !important; color: #8A6A2E !important; border: 1px solid #EDE2C9 !important; }

.badge { border-radius: 999px !important; }

.form-control, .form-select { border-radius: 10px !important; border-color: #E9DFD4 !important; }
.form-control:focus, .form-select:focus {
  border-color: #A85D47 !important;
  box-shadow: 0 0 0 3px rgba(168, 93, 71, 0.12) !important;
}
CSS,

            'ledger_waha' => <<<'CSS'
/* ─── دفتر الأستاذ (مدمجة مع الواحة) — محاسبي رصين بأخضر بترولي وعاج دافئ ─── */
.card, .ui-card {
  border-radius: 8px !important;
  border-color: #E2DED3 !important;
  background-color: #FFFFFF !important;
}
.card-header {
  background-color: #F1EEE5 !important;
  color: #1E2A30 !important;
  border-bottom: 1px solid #C9C4B6 !important;
  border-radius: 7px 7px 0 0 !important;
  font-weight: 700 !important;
}
table.table thead th {
  background-color: #F1EEE5 !important;
  color: #46545B !important;
  border-bottom: 2px solid #C9C4B6 !important;
  padding: 8px 14px !important;
}
table.table tbody td {
  padding: 8px 14px !important;
}
table.table tbody tr:nth-of-type(even) {
  background-color: #FCFBF8 !important;
}
.btn-primary {
  background-color: #17675B !important;
  border-color: #17675B !important;
  color: #FFFFFF !important;
  border-radius: 8px !important;
}
.btn-primary:hover {
  background-color: #125248 !important;
  border-color: #125248 !important;
}
.btn-secondary {
  border-color: #C9C4B6 !important;
  color: #1E2A30 !important;
  border-radius: 8px !important;
}
.form-control, .form-select {
  border-radius: 8px !important;
  border-color: #C9C4B6 !important;
  padding: 6px 12px !important;
}
.form-control:focus, .form-select:focus {
  border-color: #17675B !important;
  box-shadow: 0 0 0 3px rgba(23, 103, 91, 0.15) !important;
}
.badge-success, .badge.bg-success {
  background-color: #E3F3EA !important;
  color: #1B6B4A !important;
  border-radius: 20px !important;
}
.badge-warning, .badge.bg-warning {
  background-color: #FFF1D6 !important;
  color: #7A4E00 !important;
  border-radius: 20px !important;
}
.badge-danger, .badge.bg-danger {
  background-color: #FBE7E4 !important;
  color: #A12B22 !important;
  border-radius: 20px !important;
}
.stat-card-blue, .ds-stat.blue {
  background-color: #E2F1EC !important;
  border: 1px solid #C4E2D8 !important;
  color: #17675B !important;
}
CSS,

            'mizan' => <<<'CSS'
/* ─── الميزان (رسمية سيادية) — كحلي ملكي داكن مع ذهب عتيق وزوايا حادة ─── */
h1, h2, h3, .card-title, .modal-title {
  font-family: 'Amiri', serif !important;
  font-weight: 700 !important;
}
h1::after, .page-header-title::after {
  content: '';
  display: block;
  width: 56px;
  height: 3px;
  background-color: #B8892B;
  margin-top: 6px;
}
.card, .ui-card {
  border-radius: 3px !important;
  border-color: #D9DEE8 !important;
  border-top: 3px solid #B8892B !important;
  box-shadow: 0 1px 4px 0 rgba(20, 40, 75, 0.08) !important;
}
.card-header {
  background-color: #FFFFFF !important;
  border-bottom: 1px solid #D9DEE8 !important;
  color: #17203A !important;
  font-weight: 700 !important;
  border-radius: 0 !important;
}
table.table thead th {
  background-color: #14284B !important;
  color: #FFFFFF !important;
  border: none !important;
  padding: 13px 16px !important;
  font-weight: 600 !important;
}
table.table tbody td {
  padding: 13px 16px !important;
}
.btn {
  border-radius: 3px !important;
}
.btn-primary {
  background-color: #14284B !important;
  border-color: #14284B !important;
  color: #FFFFFF !important;
}
.btn-primary:hover {
  background-color: #1F3866 !important;
  border-color: #1F3866 !important;
}
.btn-secondary {
  border-color: #9AA6BD !important;
  color: #17203A !important;
}
.form-control, .form-select {
  border-radius: 3px !important;
  border-color: #9AA6BD !important;
}
.form-control:focus, .form-select:focus {
  border-color: #14284B !important;
  box-shadow: 0 0 0 3px rgba(20, 40, 75, 0.15) !important;
}
.badge-success, .badge.bg-success {
  background-color: #E4F2EA !important;
  color: #1E6B4A !important;
  border: 1px solid #A9D3BD !important;
  border-radius: 3px !important;
}
.badge-warning, .badge.bg-warning {
  background-color: #FBF1D8 !important;
  color: #7A5A12 !important;
  border: 1px solid #E3C987 !important;
  border-radius: 3px !important;
}
.badge-danger, .badge.bg-danger {
  background-color: #FBE9E9 !important;
  color: #9B2226 !important;
  border: 1px solid #E3A9AB !important;
  border-radius: 3px !important;
}
CSS,

            'asala' => <<<'CSS'
/* ─── الأصالة (عنابي تراثي) — فخامة عنابية مخملية مع أزرار وحواف بيضاوية ─── */
.card, .ui-card {
  border-radius: 14px !important;
  border-color: #E4DCDF !important;
  box-shadow: 0 3px 10px -2px rgba(122, 31, 54, 0.08) !important;
}
.card-header {
  background-color: #F6E8EC !important;
  color: #7A1F36 !important;
  border-bottom: 1px solid #E4DCDF !important;
  border-radius: 13px 13px 0 0 !important;
  font-weight: 700 !important;
}
table.table thead th {
  background-color: #F6E8EC !important;
  color: #7A1F36 !important;
  border-bottom: 2px solid #E4DCDF !important;
  padding: 13px 18px !important;
}
table.table tbody td {
  padding: 13px 18px !important;
}
.btn {
  border-radius: 24px !important;
  padding-inline: 18px !important;
}
.btn-primary {
  background-color: #7A1F36 !important;
  border-color: #7A1F36 !important;
  color: #FFFFFF !important;
}
.btn-primary:hover {
  background-color: #63172A !important;
  border-color: #63172A !important;
}
.btn-secondary {
  border-color: #BFAFB5 !important;
  color: #261A1F !important;
}
.form-control, .form-select {
  border-radius: 24px !important;
  border-color: #BFAFB5 !important;
  padding-inline: 16px !important;
}
.form-control:focus, .form-select:focus {
  border-color: #7A1F36 !important;
  box-shadow: 0 0 0 3px rgba(122, 31, 54, 0.15) !important;
}
.badge {
  border-radius: 20px !important;
  padding: 0.35em 0.85em !important;
}
.badge-success, .badge.bg-success {
  background-color: #E3F3EA !important;
  color: #1B6B4A !important;
}
.badge-warning, .badge.bg-warning {
  background-color: #FBF0DA !important;
  color: #7A4E00 !important;
}
.badge-danger, .badge.bg-danger {
  background-color: #FBE4E7 !important;
  color: #9B1C31 !important;
}
CSS,

            'hibr' => <<<'CSS'
/* ─── الحبر (تحريرية بسيطة) — تباين أبيض وأسود فائق مع تفاصيل برتقالية محروقة ─── */
.card, .ui-card {
  border-radius: 2px !important;
  border-color: #E3E3E1 !important;
  box-shadow: none !important;
}
.card-header {
  background-color: #FFFFFF !important;
  color: #111111 !important;
  border-bottom: 2px solid #111111 !important;
  border-radius: 0 !important;
  font-weight: 700 !important;
}
table.table thead th {
  background-color: transparent !important;
  color: #111111 !important;
  border-bottom: 2px solid #111111 !important;
  padding: 12px 12px !important;
  font-weight: 700 !important;
}
table.table tbody td {
  padding: 12px 12px !important;
  border-bottom: 1px solid #E3E3E1 !important;
}
.btn {
  border-radius: 2px !important;
}
.btn-primary {
  background-color: #111111 !important;
  border-color: #111111 !important;
  color: #FFFFFF !important;
}
.btn-primary:hover {
  background-color: #B83A0A !important;
  border-color: #B83A0A !important;
}
.btn-secondary {
  background-color: transparent !important;
  border: 1.5px solid #111111 !important;
  color: #111111 !important;
}
.btn-secondary:hover {
  background-color: #EFEFED !important;
}
.form-control, .form-select {
  border-radius: 2px !important;
  border-color: #8A8A8A !important;
}
.form-control:focus, .form-select:focus {
  border-color: #111111 !important;
  box-shadow: 0 0 0 2px rgba(17, 17, 17, 0.2) !important;
}
.badge-success, .badge.bg-success {
  background-color: transparent !important;
  color: #1E6B4A !important;
  border: 1.5px solid #1E6B4A !important;
  border-radius: 2px !important;
}
.badge-warning, .badge.bg-warning {
  background-color: transparent !important;
  color: #7A4E00 !important;
  border: 1.5px solid #7A4E00 !important;
  border-radius: 2px !important;
}
.badge-danger, .badge.bg-danger {
  background-color: transparent !important;
  color: #9F1239 !important;
  border: 1.5px solid #9F1239 !important;
  border-radius: 2px !important;
}
.sidebar .nav-link.active::before {
  content: '■ ';
  color: #B83A0A;
  font-size: 0.8rem;
  margin-inline-end: 6px;
}
CSS,

            'canva_spectrum' => <<<'CSS'
/* ─── طيف الابتكار — Canva FinSpectrum — نضارة النيلي والسيان الكهربائي ─── */
.card, .ui-card {
  border-radius: 12px !important;
  border-color: #E2E8F0 !important;
  box-shadow: 0 4px 12px -2px rgba(79, 70, 229, 0.08) !important;
  transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1) !important;
}
.card:hover, .ui-card:hover {
  transform: translateY(-2px) !important;
  box-shadow: 0 10px 25px -5px rgba(79, 70, 229, 0.16) !important;
}
.card-header {
  background-color: #F8FAFC !important;
  border-bottom: 1px solid #E2E8F0 !important;
  border-radius: 11px 11px 0 0 !important;
  font-weight: 700 !important;
}
table.table thead th {
  background-color: #EEF2FF !important;
  color: #4F46E5 !important;
  border-bottom: 2px solid #C7D2FE !important;
  padding: 10px 16px !important;
}
.btn-primary {
  background: linear-gradient(135deg, #4F46E5 0%, #06B6D4 100%) !important;
  border: none !important;
  border-radius: 10px !important;
  color: #FFFFFF !important;
  box-shadow: 0 2px 8px 0 rgba(79, 70, 229, 0.25) !important;
}
.btn-primary:hover {
  filter: brightness(1.08) !important;
  transform: translateY(-1px) !important;
  box-shadow: 0 4px 14px 0 rgba(79, 70, 229, 0.35) !important;
}
.btn { border-radius: 10px !important; }
.form-control, .form-select {
  border-radius: 10px !important;
  border-color: #CBD5E1 !important;
}
.form-control:focus, .form-select:focus {
  border-color: #4F46E5 !important;
  box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.18) !important;
}
.badge { border-radius: 30px !important; padding: 0.35em 0.8em !important; }
CSS,

            'canva_emerald' => <<<'CSS'
/* ─── النمو الأخضر — Canva Emerald Eco — فخامة الاستدامة البيئية والأخضر الملكي ─── */
.card, .ui-card {
  border-radius: 10px !important;
  border-color: #D1E0D9 !important;
  border-top: 3px solid #D97706 !important;
  box-shadow: 0 3px 10px -2px rgba(6, 78, 59, 0.08) !important;
}
.card-header {
  background-color: #E6EFEA !important;
  color: #064E3B !important;
  border-bottom: 1px solid #D1E0D9 !important;
  font-weight: 700 !important;
}
table.table thead th {
  background-color: #E6EFEA !important;
  color: #064E3B !important;
  border-bottom: 2px solid #A3BFB2 !important;
  padding: 10px 16px !important;
}
.btn-primary {
  background: linear-gradient(135deg, #047857 0%, #064E3B 100%) !important;
  border: none !important;
  border-radius: 8px !important;
  color: #FFFFFF !important;
}
.btn-primary:hover {
  background: linear-gradient(135deg, #059669 0%, #047857 100%) !important;
}
.btn { border-radius: 8px !important; }
.form-control, .form-select {
  border-radius: 8px !important;
  border-color: #A3BFB2 !important;
}
.form-control:focus, .form-select:focus {
  border-color: #047857 !important;
  box-shadow: 0 0 0 3px rgba(4, 120, 87, 0.18) !important;
}
.badge { border-radius: 20px !important; }
CSS,

            'canva_obsidian' => <<<'CSS'
/* ─── أوبسيديان الفاخر — Canva Obsidian Luxury — قمرة القيادة التنفيذية الليلة الفاخرة ─── */
body[data-theme="canva_obsidian"] {
  background-color: #0B1120 !important;
  color: #F8FAFC !important;
}
.card, .ui-card {
  background-color: #1E293B !important;
  color: #F8FAFC !important;
  border-color: #334155 !important;
  border-radius: 10px !important;
  box-shadow: 0 4px 16px -2px rgba(0, 0, 0, 0.45) !important;
}
.card-header {
  background-color: #0F172A !important;
  color: #F59E0B !important;
  border-bottom: 1px solid #334155 !important;
  border-radius: 9px 9px 0 0 !important;
  font-weight: 700 !important;
}
table.table {
  color: #F8FAFC !important;
  border-color: #334155 !important;
}
table.table thead th {
  background-color: #0F172A !important;
  color: #F59E0B !important;
  border-bottom: 2px solid #334155 !important;
}
table.table tbody tr:nth-of-type(even) {
  background-color: #172338 !important;
}
.btn-primary {
  background: linear-gradient(135deg, #F59E0B 0%, #D97706 100%) !important;
  border: none !important;
  color: #0F172A !important;
  font-weight: 700 !important;
  border-radius: 8px !important;
}
.btn-primary:hover {
  filter: brightness(1.1) !important;
}
.btn-secondary {
  background-color: #334155 !important;
  border-color: #475569 !important;
  color: #F8FAFC !important;
}
.form-control, .form-select {
  background-color: #0F172A !important;
  color: #F8FAFC !important;
  border-color: #475569 !important;
  border-radius: 8px !important;
}
.form-control:focus, .form-select:focus {
  border-color: #F59E0B !important;
  box-shadow: 0 0 0 3px rgba(245, 158, 11, 0.25) !important;
}
.badge-success, .badge.bg-success { background-color: #064E3B !important; color: #34D399 !important; }
.badge-warning, .badge.bg-warning { background-color: #78350F !important; color: #FBBF24 !important; }
.badge-danger, .badge.bg-danger   { background-color: #7F1D1D !important; color: #F87171 !important; }
CSS,

            'canva_studio' => <<<'CSS'
/* ─── استوديو الباستيل الإبداعي — Canva Warm Studio — تناغم التيراكوتا والرمال الكريمية ─── */
.card, .ui-card {
  border-radius: 16px !important;
  border-color: #F5EBE1 !important;
  box-shadow: 0 4px 12px -2px rgba(194, 65, 12, 0.07) !important;
}
.card-header {
  background-color: #FFEDD5 !important;
  color: #9A3412 !important;
  border-bottom: 1px solid #F5EBE1 !important;
  border-radius: 15px 15px 0 0 !important;
  font-weight: 700 !important;
}
table.table thead th {
  background-color: #FFEDD5 !important;
  color: #9A3412 !important;
  border-bottom: 2px solid #F5EBE1 !important;
  padding: 12px 16px !important;
}
.btn-primary {
  background: linear-gradient(135deg, #C2410C 0%, #EA580C 100%) !important;
  border: none !important;
  border-radius: 10px !important;
  color: #FFFFFF !important;
}
.btn-primary:hover {
  filter: brightness(1.08) !important;
}
.btn { border-radius: 10px !important; }
.form-control, .form-select {
  border-radius: 10px !important;
  border-color: #D7C4B7 !important;
}
.form-control:focus, .form-select:focus {
  border-color: #C2410C !important;
  box-shadow: 0 0 0 3px rgba(194, 65, 12, 0.16) !important;
}
.badge { border-radius: 24px !important; }
CSS,

            'unslop_observatory' => $this->unslopBaseCss() . <<<'CSS'

/* ─── النموذج 1: المرصد المالي (Unslop Graphite & Sovereign Navy) ─── */
.unslop-kpi-accent {
  border-right: 3px solid #1E3A8A !important;
}
.btn-primary {
  background-color: #1E3A8A !important;
  border-color: #1E3A8A !important;
}
.btn-primary:hover {
  background-color: #172554 !important;
  border-color: #172554 !important;
}
CSS,

            'unslop_treasury' => $this->unslopBaseCss() . <<<'CSS'

/* ─── النموذج 2: دفتر الخزانة (Unslop Warm Archival Paper & Actuarial Emerald) ─── */
.card-header {
  background-color: #EFE9DF !important;
  border-bottom: 1px solid #DCD2C1 !important;
}
table.table thead th {
  background-color: #EFE9DF !important;
  color: #4A4238 !important;
  border-bottom: 2px solid #CBBFA9 !important;
}
.btn-primary {
  background-color: #0F5132 !important;
  border-color: #0F5132 !important;
}
.btn-primary:hover {
  background-color: #0B3D26 !important;
  border-color: #0B3D26 !important;
}
.unslop-kpi-accent {
  border-right: 3px solid #0F5132 !important;
}
CSS,

            'unslop_josoor' => $this->unslopBaseCss() . <<<'CSS'

/* ─── النموذج 3: جسور الهندسي (Unslop Architectural Slate & Structural Cobalt) ─── */
.card, .ui-card {
  box-shadow: inset 0 2px 0 #0F4C81, 0 1px 2px rgba(17, 24, 39, 0.05) !important;
}
.card:hover, .ui-card:hover {
  box-shadow: inset 0 2px 0 #0F4C81, 0 4px 12px rgba(15, 76, 129, 0.07) !important;
}
table.table thead th {
  background-color: #ECEFF4 !important;
  color: #111827 !important;
  border-bottom: 2px solid #0F4C81 !important;
}
.btn-primary {
  background-color: #0F4C81 !important;
  border-color: #0F4C81 !important;
}
.btn-primary:hover {
  background-color: #0A375E !important;
  border-color: #0A375E !important;
}
.unslop-kpi-accent {
  border-right: 3px solid #B45309 !important;
}
CSS,

            'unslop_midnight' => $this->unslopBaseCss() . $this->darkBootstrapSurfaceCss(
                'unslop_midnight',
                '#0B0D14',
                '#11141C',
                '#1A1E28',
                '#161A24',
                '#EEF0F5',
                '#A3A9B8',
                'rgba(238, 240, 245, 0.09)'
            ) . <<<'CSS'
.btn-primary {
  background-color: #2563EB !important;
  border-color: #2563EB !important;
  box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.14) !important;
}
.unslop-kpi-accent {
  border-right: 3px solid #60A5FA !important;
}
CSS,

            'ember_graphite' => $this->unslopBaseCss() . $this->darkBootstrapSurfaceCss(
                'ember_graphite',
                '#141415',
                '#19191B',
                '#232325',
                '#1E1E21',
                '#EDEDED',
                '#85858B',
                'rgba(237, 237, 237, 0.08)'
            ) . <<<'CSS'

/* ─── إمبر جرافيت المطفي (Ember Matte Studio — مستلهم من unslop-dashboard-after) ─── */
.card, .ui-card, .modal-content {
  box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.05) !important;
}
.btn-primary {
  background-color: #EDEDED !important;
  border-color: #EDEDED !important;
  color: #141415 !important;
  font-weight: 600 !important;
}
.btn-primary:hover {
  background-color: #FFFFFF !important;
  border-color: #FFFFFF !important;
  color: #141415 !important;
}
.unslop-kpi-accent {
  border-right: 3px solid #4CC38A !important;
}
CSS,

            'ember_violet' => $this->unslopBaseCss() . $this->darkBootstrapSurfaceCss(
                'ember_violet',
                '#0D1131',
                '#1F2269',
                '#140E33',
                '#191656',
                '#F5F3FF',
                '#A79EE8',
                'rgba(167, 139, 250, 0.42)'
            ) . <<<'CSS'

/* ─── إمبر فيوليت الزجاجي (EmberAI Violet Glass — مستلهم من dashboard.html) ─── */
body[data-theme="ember_violet"],
body[data-theme="ember_violet"] .content-wrapper,
body[data-theme="ember_violet"] main {
  background-color: #0D1131 !important;
  background-image:
    radial-gradient(70% 50% at 85% 0%, rgba(139, 92, 246, 0.34), transparent 70%),
    radial-gradient(60% 40% at 10% 100%, rgba(59, 130, 246, 0.24), transparent 70%) !important;
  background-attachment: fixed !important;
}
.card, .ui-card, .modal-content {
  background:
    radial-gradient(120% 90% at 0% 0%, rgba(255, 255, 255, 0.11) 0%, rgba(255, 255, 255, 0) 60%),
    linear-gradient(115deg, #2b1f6e 0%, #1f2269 48%, #122666 100%) !important;
  border: 1px solid rgba(167, 139, 250, 0.45) !important;
  box-shadow:
    inset 0 1px 0 rgba(255, 255, 255, 0.22),
    0 14px 34px rgba(124, 58, 237, 0.32) !important;
  border-radius: 18px !important;
}
.card-header, .card-footer {
  background: rgba(20, 14, 51, 0.45) !important;
  border-color: rgba(167, 139, 250, 0.25) !important;
}
.btn-primary {
  background: linear-gradient(135deg, #A855F7 0%, #3B82F6 100%) !important;
  border: none !important;
  color: #FFFFFF !important;
  box-shadow: 0 6px 18px rgba(139, 92, 246, 0.45) !important;
}
.btn-primary:hover {
  filter: brightness(1.08);
  box-shadow: 0 8px 22px rgba(139, 92, 246, 0.6) !important;
}
.ember-gradient-figure {
  background: linear-gradient(135deg, #F0ABFC 0%, #818CF8 100%);
  -webkit-background-clip: text;
  background-clip: text;
  color: transparent !important;
}
CSS,

            default => '',
        };
    }

    /**
     * تكييف مكونات Bootstrap مع أوضاع التصميم الداكنة دون تكرار
     */
    protected function darkBootstrapSurfaceCss(
        string $slug,
        string $pageBg,
        string $surfaceBg,
        string $raisedBg,
        string $stripeBg,
        string $textColor,
        string $mutedColor,
        string $borderColor
    ): string {
        return <<<CSS

body[data-theme="{$slug}"],
body[data-theme="{$slug}"] .content-wrapper,
body[data-theme="{$slug}"] main {
  background-color: {$pageBg} !important;
  color: {$textColor} !important;
}
body[data-theme="{$slug}"] header {
  background-color: {$surfaceBg} !important;
  border-color: {$borderColor} !important;
}
.card, .ui-card, .modal-content, .dropdown-menu {
  background-color: {$surfaceBg} !important;
  color: {$textColor} !important;
  border-color: {$borderColor} !important;
}
.card-header, .card-footer {
  background-color: {$raisedBg} !important;
  border-color: {$borderColor} !important;
  color: {$textColor} !important;
}
.text-dark {
  color: {$textColor} !important;
}
.text-muted, .form-text, small.text-muted {
  color: {$mutedColor} !important;
}
.bg-white {
  background-color: {$surfaceBg} !important;
  color: {$textColor} !important;
}
.bg-light, .table-light {
  background-color: {$raisedBg} !important;
  color: {$textColor} !important;
  --bs-table-bg: {$raisedBg};
  --bs-table-color: {$textColor};
}
.table, table {
  --bs-table-bg: transparent;
  --bs-table-color: {$textColor};
  --bs-table-border-color: {$borderColor};
  --bs-table-striped-bg: {$stripeBg};
  --bs-table-striped-color: {$textColor};
  --bs-table-hover-bg: {$raisedBg};
  --bs-table-hover-color: #FFFFFF;
  color: {$textColor} !important;
}
table.table thead th {
  background-color: {$raisedBg} !important;
  color: {$mutedColor} !important;
  border-bottom: 1px solid {$borderColor} !important;
}
.form-control, .form-select {
  background-color: {$raisedBg} !important;
  border-color: {$borderColor} !important;
  color: {$textColor} !important;
}
.btn-close {
  filter: invert(1) grayscale(100%) brightness(180%);
}
CSS;
    }

    /**
     * قواعد التأسيس الموحدة لمعايير Unslop (تُطبَّق على النماذج المؤسسية الأربعة دون تكرار)
     */
    protected function unslopBaseCss(): string
    {
        return <<<'CSS'
/* ─── تأسيس الحرفية الهادئة (Unslop Design Craft System) ─── */
body {
  font-feature-settings: "tnum" 1;
}

h1, h2, h3, h4, h5, h6, .card-title, .modal-title, .navbar-brand {
  font-weight: var(--fw-display, 600) !important;
  letter-spacing: var(--tracking-display, 0) !important;
  text-shadow: none !important;
  color: var(--c-text) !important;
}

.fw-bold {
  font-weight: 600 !important;
}

.fw-bolder, .fw-black {
  font-weight: 600 !important;
}

.table td, .table th, td, th, .badge, .financial-amount, .font-monospace, .unslop-figure {
  font-variant-numeric: tabular-nums !important;
}

.card, .ui-card {
  background-color: var(--c-surface) !important;
  border: 1px solid var(--c-border) !important;
  border-radius: var(--radius, 12px) !important;
  box-shadow: var(--shadow) !important;
  transform: none !important;
  transition: border-color 150ms cubic-bezier(0.22, 1, 0.36, 1), background-color 150ms cubic-bezier(0.22, 1, 0.36, 1) !important;
}

.card:hover, .ui-card:hover {
  transform: none !important;
  box-shadow: var(--shadow) !important;
  border-color: color-mix(in srgb, var(--c-text) 16%, transparent) !important;
}

.card-header {
  background-color: var(--c-surface) !important;
  color: var(--c-text) !important;
  border-bottom: 1px solid var(--c-border) !important;
  border-top-left-radius: calc(var(--radius, 12px) - 1px) !important;
  border-top-right-radius: calc(var(--radius, 12px) - 1px) !important;
  padding: 12px 20px !important;
  font-weight: 600 !important;
}

.card-body {
  padding: 20px !important;
}

.btn, .ui-btn {
  border-radius: var(--radius-sm, 8px) !important;
  font-weight: 500 !important;
  box-shadow: none !important;
  min-height: 36px;
  padding: 6px 14px !important;
  transition: background-color 150ms cubic-bezier(0.22, 1, 0.36, 1),
              border-color 150ms cubic-bezier(0.22, 1, 0.36, 1),
              color 150ms cubic-bezier(0.22, 1, 0.36, 1),
              transform 120ms cubic-bezier(0.22, 1, 0.36, 1) !important;
}

.btn-sm {
  min-height: 30px;
  padding: 4px 10px !important;
  border-radius: calc(var(--radius-sm, 8px) - 2px) !important;
}

.btn:hover, .ui-btn:hover {
  transform: none !important;
  box-shadow: none !important;
}

.btn:active, .ui-btn:active {
  transform: scale(0.98) !important;
}

.btn-outline-secondary, .btn-light, .btn-secondary {
  background-color: var(--c-surface-alt) !important;
  border-color: var(--c-border) !important;
  color: var(--c-text) !important;
}

.badge, .ui-badge {
  border-radius: 6px !important;
  font-weight: 500 !important;
  border: 1px solid var(--c-border) !important;
  box-shadow: none !important;
}

.form-control, .form-select, .ui-input {
  height: 36px !important;
  min-height: 36px !important;
  border-radius: var(--radius-sm, 8px) !important;
  border-color: var(--c-border) !important;
}

textarea.form-control {
  height: auto !important;
  min-height: 76px !important;
}

.form-control:focus, .form-select:focus, .btn:focus-visible {
  border-color: var(--c-accent) !important;
  box-shadow: 0 0 0 2px color-mix(in srgb, var(--c-accent) 22%, transparent) !important;
  outline: none !important;
}

table.table thead th {
  font-weight: 600 !important;
  padding: 10px 12px !important;
}

table.table td {
  padding: 10px 12px !important;
}
CSS;
    }
}
