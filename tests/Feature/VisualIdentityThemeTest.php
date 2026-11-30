<?php

namespace Tests\Feature;

use App\Models\Theme;
use App\Models\User;
use Database\Seeders\ThemePresetsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VisualIdentityThemeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ThemePresetsSeeder::class);
    }

    public function test_all_distinct_theme_presets_including_snow_vivid_default_are_seeded()
    {
        $expectedSlugs = [
            'tabler_modern',
            'bento_luxury',
            'snow_vivid',
        ];
        $count = Theme::whereIn('slug', $expectedSlugs)->count();
        $this->assertEquals(count($expectedSlugs), $count);

        foreach ($expectedSlugs as $slug) {
            $theme = Theme::where('slug', $slug)->first();
            $this->assertNotNull($theme);
            $this->assertNotEmpty($theme->tokens);
            $this->assertArrayHasKey('fonts_url', $theme->meta);
            $this->assertNotEmpty($theme->token('typography.display.family'));
            $this->assertNotEmpty($theme->token('layout.nav'));
        }

        // Verify snow_vivid is seeded as default
        $snowTheme = Theme::where('slug', 'snow_vivid')->first();
        $this->assertTrue((bool) $snowTheme->is_default);
        $this->assertEquals('snow_vivid', Theme::findDefault()?->slug);
    }

    public function test_theme_css_endpoint_serves_valid_css_for_all_themes()
    {
        $slugs = [
            'tabler_modern',
            'bento_luxury',
            'snow_vivid',
        ];

        foreach ($slugs as $slug) {
            $response = $this->get(route('theme.css', $slug));
            $response->assertStatus(200);
            $response->assertHeader('Content-Type', 'text/css; charset=utf-8');
            $content = $response->getContent();
            $this->assertStringContainsString(':root {', $content);
            $this->assertStringContainsString('--c-bg:', $content);
            $this->assertStringContainsString('--c-accent:', $content);
            $this->assertStringContainsString('--font-body:', $content);
        }
    }

    public function test_branding_management_index_renders_all_themes_for_authenticated_user()
    {
        $user = User::first() ?? User::factory()->create();

        $response = $this->actingAs($user)->get(route('branding.index'));
        $response->assertStatus(200);
        $response->assertSee('مركز الهوية البصرية');
        $response->assertSee('سند تابلوه');
        $response->assertSee('سند بينتو بريميوم');
        $response->assertSee('الأبيض الثلجي والكارتون المشرق');
    }

    public function test_user_can_preview_and_activate_theme()
    {
        $user = User::first() ?? User::factory()->create();
        $tabler = Theme::where('slug', 'tabler_modern')->first();

        // 1. Preview theme in session
        $previewResp = $this->actingAs($user)->post(route('branding.theme.preview', $tabler->id));
        $previewResp->assertRedirect();
        $previewResp->assertSessionHas('active_theme_slug', 'tabler_modern');

        // 2. Activate theme system-wide
        $activateResp = $this->actingAs($user)->post(route('branding.theme.activate', $tabler->id));
        $activateResp->assertRedirect();
        $activateResp->assertSessionMissing('active_theme_slug');

        $tabler->refresh();
        $this->assertTrue((bool) $tabler->is_default);

        $otherDefaults = Theme::where('id', '!=', $tabler->id)->where('is_default', true)->count();
        $this->assertEquals(0, $otherDefaults);
    }

    public function test_flagship_and_snow_models_preview_and_comparison()
    {
        $user = User::first() ?? User::factory()->create();

        // 1. التحقق من شاشة /branding
        $resp = $this->actingAs($user)->get(route('branding.index'));
        $resp->assertOk()
            ->assertSee('سند تابلوه (العمليات المالية الحديثة)')
            ->assertSee('سند بينتو بريميوم (المنظومة الفاخرة)')
            ->assertSee('الأبيض الثلجي والكارتون المشرق')
            ->assertSee('قواعد وحرفية تصميم الواجهات المالية');

        // 2. معاينة نموذج بينتو الفاخر
        $bento = Theme::where('slug', 'bento_luxury')->firstOrFail();
        $this->actingAs($user)->post(route('branding.theme.preview', $bento->id))->assertRedirect();

        $this->actingAs($user)->get(route('branding.index'))
            ->assertOk()
            ->assertSee('bento_luxury', false);

        // 3. التحقق من CSS الخاص بسند تابلوه وبينتو بريميوم
        $tablerCss = $this->get(route('theme.css', 'tabler_modern'))->assertOk()->getContent();
        $this->assertStringContainsString('--c-accent: #0284C7', $tablerCss);

        $bentoCss = $this->get(route('theme.css', 'bento_luxury'))->assertOk()->getContent();
        $this->assertStringContainsString('--c-accent-sec: #C29B38', $bentoCss);

        // 4. التحقق من شاشة المقارنة /branding/preview
        $this->actingAs($user)->get(route('branding.preview'))
            ->assertOk()
            ->assertSee('سند تابلوه')
            ->assertSee('سند بينتو بريميوم')
            ->assertSee('الأبيض الثلجي');
    }
}
