<?php

namespace App\Http\Controllers;

use App\Models\Theme;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class BrandingIdentityController extends Controller
{
    public const ALLOWED_NAV_MODES = [
        'tabler_topbar',
        'bento_luxury_dock',
        'ember_sidebar',
        'unslop_sidebar',
        'unslop_topbar',
        'categorized_sidebar',
        'snow_cartoon_topbar',
    ];

    /**
     * عرض مركز الهويات البصرية والسمات المعمارية
     */
    public function index(): View
    {
        $themes = Theme::active()->ordered()->get();
        $unslopThemes = $themes->filter(fn (Theme $t) => ($t->meta['tier'] ?? null) === 'unslop_institutional')->values();
        $legacyThemes = $themes->reject(fn (Theme $t) => ($t->meta['tier'] ?? null) === 'unslop_institutional')->values();

        return view('branding.index', compact('themes', 'unslopThemes', 'legacyThemes'));
    }

    /**
     * شاشة المعاينة المعيارية المقارنة للهويات البصرية المعتمدة والنماذج الجديدة
     */
    public function comparisonPreview(): View
    {
        $identities = Theme::whereIn('slug', [
            'tabler_modern',
            'bento_luxury',
            'snow_vivid',
        ])->ordered()->get();

        return view('branding.preview', compact('identities'));
    }

    /**
     * تفعيل ثيم معتمد وجعله الافتراضي لكامل المنظومة
     */
    public function activateTheme(Request $request, Theme $theme): RedirectResponse
    {
        Cache::forget('sanad_default_theme');
        Cache::forget('sanad_default_theme_slug');

        Theme::query()->update(['is_default' => false]);

        $navMode = $request->input('nav_mode');
        if ($navMode && in_array($navMode, self::ALLOWED_NAV_MODES, true)) {
            $tokens = $theme->tokens ?? [];
            $tokens['layout']['nav'] = $navMode;
            $theme->tokens = $tokens;
        }

        $theme->is_default = true;
        $theme->is_active = true;
        $theme->save();

        Cache::forget('sanad_default_theme');
        Cache::forget('sanad_default_theme_slug');
        session()->forget(['active_theme_slug', 'active_nav_override']);

        return back()->with('success', "تم تفعيل هوية «{$theme->name}» واعتمادها رسمياً لكافة شاشات النظام.");
    }

    /**
     * تجربة/معاينة حية للسمة في الجلسة الحالية للمستخدم فقط
     */
    public function previewTheme(Request $request, Theme $theme): RedirectResponse
    {
        session(['active_theme_slug' => $theme->slug]);

        $navMode = $request->input('nav_mode');
        if ($navMode && in_array($navMode, self::ALLOWED_NAV_MODES, true)) {
            session(['active_nav_override' => $navMode]);
        } else {
            session()->forget('active_nav_override');
        }

        return back()->with('success', "أنت الآن في وضع المعاينة الحية لهوية «{$theme->name}». تصفح شاشات النظام لمشاهدة تأثيرها الفوري!");
    }

    /**
     * التبديل الفوري لوضع التنقل (شريط جانبي 260px أو شريط علوي 56px)
     */
    public function switchLayout(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nav_mode' => 'required|in:' . implode(',', self::ALLOWED_NAV_MODES),
            'update_theme_id' => 'nullable|integer|exists:themes,id',
        ]);

        $navMode = $validated['nav_mode'];
        session(['active_nav_override' => $navMode]);

        if (! empty($validated['update_theme_id'])) {
            $theme = Theme::find($validated['update_theme_id']);
            if ($theme) {
                $tokens = $theme->tokens ?? [];
                $tokens['layout']['nav'] = $navMode;
                $theme->update(['tokens' => $tokens]);
            }
        }

        $label = $navMode === 'unslop_topbar' ? 'الشريط العلوي الهادئ (56px)' : 'الشريط الجانبي المؤسسي (260px)';

        return back()->with('success', "تم تبديل تخطيط التنقل إلى «{$label}» بنجاح.");
    }

    /**
     * إلغاء وضع المعاينة والعودة للهوية الافتراضية للنظام
     */
    public function resetPreview(): RedirectResponse
    {
        session()->forget(['active_theme_slug', 'active_nav_override']);

        return back()->with('success', 'تم إنهاء وضع المعاينة والعودة للهوية الافتراضية المعتمدة.');
    }
}
