<?php

namespace Tests\Feature;

use App\Models\Theme;
use App\Models\User;
use App\Themes\CssGenerator;
use App\Themes\Presets\EmplyeeCairoBluePreset;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmplyeeCairoBlueThemeTest extends TestCase
{
    use RefreshDatabase;

    public function test_emplyee_cairo_blue_preset_has_valid_design_tokens(): void
    {
        $this->assertEquals('emplyee_cairo_blue', EmplyeeCairoBluePreset::slug());
        $this->assertNotEmpty(EmplyeeCairoBluePreset::name());

        $tokens = EmplyeeCairoBluePreset::tokens();
        $this->assertEquals('#1A5276', $tokens['colors']['accent']);
        $this->assertStringContainsString('Cairo', $tokens['typography']['body']['family']);

        $meta = EmplyeeCairoBluePreset::meta();
        $this->assertStringContainsString('Cairo', $meta['fonts_url']);
    }

    public function test_emplyee_cairo_blue_css_generator_renders_custom_styles(): void
    {
        $theme = Theme::create([
            'slug' => EmplyeeCairoBluePreset::slug(),
            'name' => EmplyeeCairoBluePreset::name(),
            'family' => EmplyeeCairoBluePreset::family(),
            'description' => EmplyeeCairoBluePreset::description(),
            'tokens' => EmplyeeCairoBluePreset::tokens(),
            'meta' => EmplyeeCairoBluePreset::meta(),
            'is_system' => true,
            'is_active' => true,
            'is_default' => true,
        ]);

        $generator = new CssGenerator;
        $css = $generator->generate($theme);

        $this->assertStringContainsString('--c-accent: #1A5276', $css);
        $this->assertStringContainsString('--sidebar-bg: #1a3a5c', $css);
        $this->assertStringContainsString('--accent: #1a5276', $css);
        $this->assertStringContainsString('linear-gradient(135deg, #1a3a5c', $css);
    }

    public function test_theme_route_returns_generated_css_successfully(): void
    {
        $theme = Theme::create([
            'slug' => EmplyeeCairoBluePreset::slug(),
            'name' => EmplyeeCairoBluePreset::name(),
            'family' => EmplyeeCairoBluePreset::family(),
            'description' => EmplyeeCairoBluePreset::description(),
            'tokens' => EmplyeeCairoBluePreset::tokens(),
            'meta' => EmplyeeCairoBluePreset::meta(),
            'is_system' => true,
            'is_active' => true,
            'is_default' => true,
        ]);

        $response = $this->get(route('theme.css', $theme->slug));
        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'text/css; charset=UTF-8');
        $this->assertStringContainsString('--sidebar-bg: #1a3a5c', $response->getContent());
    }

    public function test_dashboard_renders_with_emplyee_sidebar_and_contains_navigation_links(): void
    {
        $user = User::factory()->create();

        $theme = Theme::create([
            'slug' => EmplyeeCairoBluePreset::slug(),
            'name' => EmplyeeCairoBluePreset::name(),
            'family' => EmplyeeCairoBluePreset::family(),
            'description' => EmplyeeCairoBluePreset::description(),
            'tokens' => EmplyeeCairoBluePreset::tokens(),
            'meta' => EmplyeeCairoBluePreset::meta(),
            'is_system' => true,
            'is_active' => true,
            'is_default' => true,
        ]);

        $response = $this->actingAs($user)->get(route('dashboard'));
        $response->assertStatus(200);
        $response->assertSee('emplyee-sidebar', false);
        $response->assertSee('id="menuMembers"', false);
        $response->assertSee(route('members.index'), false);
        $response->assertSee(route('subscriptions.index'), false);
        $response->assertSee(route('loans.index'), false);
        $response->assertSee(route('journal_entries.index'), false);
    }
}
