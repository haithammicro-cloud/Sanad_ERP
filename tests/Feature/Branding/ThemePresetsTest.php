<?php

namespace Tests\Feature\Branding;

use App\Models\Permission;
use App\Models\Role;
use App\Models\Theme;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\ThemePresetsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ThemePresetsTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $regularUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->seed(ThemePresetsSeeder::class);

        $this->admin = User::factory()->create();
        $perm = Permission::where('name', 'settings.branding.manage')->firstOrFail();
        $role = Role::firstOrCreate(['name' => 'branding_admin', 'display_name' => 'مدير الهوية']);
        $role->permissions()->syncWithoutDetaching([$perm->id]);
        $this->admin->roles()->syncWithoutDetaching([$role->id]);

        $this->regularUser = User::factory()->create();
    }

    public function test_three_new_refined_presets_are_seeded_and_active(): void
    {
        $this->assertDatabaseHas('themes', ['slug' => 'chancery', 'is_active' => true]);
        $this->assertDatabaseHas('themes', ['slug' => 'observatory', 'is_active' => true]);
        $this->assertDatabaseHas('themes', ['slug' => 'tiraz', 'is_active' => true]);

        $chancery = Theme::where('slug', 'chancery')->first();
        $this->assertEquals('institutional-formal', $chancery->family);
        $this->assertEquals('#6B4A2B', $chancery->token('colors.accent'));

        $observatory = Theme::where('slug', 'observatory')->first();
        $this->assertEquals('quiet-minimal', $observatory->family);
        $this->assertEquals('#35425E', $observatory->token('colors.accent'));

        $tiraz = Theme::where('slug', 'tiraz')->first();
        $this->assertEquals('refined-dark', $tiraz->family);
        $this->assertTrue((bool) $tiraz->meta['dark_mode']);
        $this->assertEquals('#B8914A', $tiraz->token('colors.accent'));
    }

    public function test_eight_new_visual_identities_are_seeded_and_active(): void
    {
        $newIdentities = [
            'ledger_waha' => ['family' => 'editorial-accounting', 'accent' => '#17675B'],
            'mizan' => ['family' => 'institutional-formal', 'accent' => '#14284B'],
            'asala' => ['family' => 'editorial-heritage', 'accent' => '#7A1F36'],
            'hibr' => ['family' => 'quiet-minimal', 'accent' => '#111111'],
            'canva_spectrum' => ['family' => 'tech-modern', 'accent' => '#4F46E5'],
            'canva_emerald' => ['family' => 'sustainability-growth', 'accent' => '#047857'],
            'canva_obsidian' => ['family' => 'executive-dark', 'accent' => '#F59E0B'],
            'canva_studio' => ['family' => 'creative-studio', 'accent' => '#C2410C'],
        ];

        foreach ($newIdentities as $slug => $expected) {
            $this->assertDatabaseHas('themes', ['slug' => $slug, 'is_active' => true]);
            $theme = Theme::where('slug', $slug)->firstOrFail();
            $this->assertEquals($expected['family'], $theme->family);
            $this->assertEquals($expected['accent'], $theme->token('colors.accent'));
        }
    }

    public function test_admin_can_preview_and_activate_chancery_preset(): void
    {
        $theme = Theme::where('slug', 'chancery')->firstOrFail();

        // 1. معاينة حية
        $previewRes = $this->actingAs($this->admin)->post(route('branding.theme.preview', $theme));
        $previewRes->assertRedirect();
        $this->assertEquals('chancery', session('active_theme_slug'));

        // 2. إلغاء المعاينة
        $resetRes = $this->actingAs($this->admin)->post(route('branding.theme.reset_preview'));
        $resetRes->assertRedirect();
        $this->assertNull(session('active_theme_slug'));

        // 3. اعتماد وتفعيل رسمي
        $activateRes = $this->actingAs($this->admin)->post(route('branding.theme.activate', $theme));
        $activateRes->assertRedirect();
        $this->assertTrue((bool) $theme->fresh()->is_default);
    }

    public function test_regular_user_cannot_activate_theme(): void
    {
        $theme = Theme::where('slug', 'tiraz')->firstOrFail();

        $response = $this->actingAs($this->regularUser)->post(route('branding.theme.activate', $theme));
        $response->assertForbidden();
    }

    public function test_branding_index_page_displays_all_themes_including_new_presets(): void
    {
        $response = $this->actingAs($this->admin)->get(route('branding.index'));

        $response->assertOk();
        $response->assertSee('المحفل — وقار الوثيقة الرسمية');
        $response->assertSee('المرصد — صفاء بصري وهدوء إدراكي');
        $response->assertSee('الطراز — عتمة مخملية بلمسة ذهب عتيق');
        $response->assertSee('دفتر الأستاذ (مدمجة مع الواحة)');
        $response->assertSee('الميزان (رسمية سيادية)');
        $response->assertSee('الأصالة (عنابي تراثي)');
        $response->assertSee('الحبر (تحريرية بسيطة)');
        $response->assertSee('طيف الابتكار');
        $response->assertSee('النمو الأخضر');
        $response->assertSee('أوبسيديان الفاخر');
        $response->assertSee('استوديو الباستيل الإبداعي');
    }

    public function test_admin_can_access_comparison_preview_page(): void
    {
        $response = $this->actingAs($this->admin)->get(route('branding.preview'));

        $response->assertOk();
        $response->assertSee('المعاينة المعيارية المقارنة للهويات البصرية');
        $response->assertSee('دفتر الأستاذ (مدمجة مع الواحة)');
        $response->assertSee('الميزان (رسمية سيادية)');
        $response->assertSee('الأصالة (عنابي تراثي)');
        $response->assertSee('الحبر (تحريرية بسيطة)');
        $response->assertSee('طيف الابتكار — Canva FinSpectrum');
        $response->assertSee('النمو الأخضر — Canva Emerald Eco');
        $response->assertSee('أوبسيديان الفاخر — Canva Obsidian Luxury');
        $response->assertSee('استوديو الباستيل الإبداعي — Canva Warm Studio');
    }

    public function test_stray_deepseek_text_file_is_removed(): void
    {
        $this->assertFileDoesNotExist(base_path('app/Themes/deepseek_text_20261005_780b4f.txt'));
    }
}
