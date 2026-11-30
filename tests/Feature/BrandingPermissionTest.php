<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\Theme;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BrandingPermissionTest extends TestCase
{
    use RefreshDatabase;

    protected function shouldAuthenticate(): bool
    {
        return false;
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_user_without_branding_permission_is_forbidden_from_activating_theme(): void
    {
        $user = User::factory()->create();

        $theme = Theme::create([
            'name' => 'Cyber Compact',
            'slug' => 'cyber-compact',
            'tokens' => [],
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->post(route('branding.theme.activate', $theme));

        $response->assertForbidden();
    }

    public function test_user_without_branding_permission_is_forbidden_from_previewing_theme(): void
    {
        $user = User::factory()->create();

        $theme = Theme::create([
            'name' => 'Cyber Compact',
            'slug' => 'cyber-compact',
            'tokens' => [],
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->post(route('branding.theme.preview', $theme));

        $response->assertForbidden();
    }

    public function test_user_with_branding_permission_can_activate_theme(): void
    {
        $user = User::factory()->create();
        $perm = Permission::where('name', 'settings.branding.manage')->firstOrFail();
        $role = Role::firstOrCreate(['name' => 'branding_admin', 'display_name' => 'مدير الهوية']);
        $role->permissions()->syncWithoutDetaching([$perm->id]);
        $user->roles()->syncWithoutDetaching([$role->id]);

        $theme = Theme::create([
            'name' => 'Cyber Compact',
            'slug' => 'cyber-compact',
            'tokens' => [],
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->post(route('branding.theme.activate', $theme));

        $response->assertRedirect();
        $this->assertTrue((bool) $theme->fresh()->is_default);
    }
}
