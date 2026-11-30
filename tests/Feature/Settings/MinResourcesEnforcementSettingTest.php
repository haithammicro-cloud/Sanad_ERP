<?php

namespace Tests\Feature\Settings;

use App\Models\Role;
use App\Models\User;
use App\Services\FundConfigService;
use Database\Seeders\BylawVersionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * P0-4d: مفتاح تعطيل شرط الحد الأدنى للموارد السنوية (المادة 5) + تاريخ الانتهاء.
 */
class MinResourcesEnforcementSettingTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
        $superRole = Role::firstOrCreate(['name' => 'super_admin'], ['display_name' => 'مدير النظام']);
        $this->admin->roles()->attach($superRole->id);

        $this->seed(BylawVersionSeeder::class);
        FundConfigService::clearCache();
    }

    public function test_min_annual_resources_enforcement_is_enabled_by_default(): void
    {
        $service = app(FundConfigService::class);

        $this->assertTrue($service->isMinAnnualResourcesEnforced('2026-06-01'));
        $this->assertNull($service->minAnnualResourcesEnforcementUntil('2026-06-01'));
    }

    public function test_disabling_min_resources_enforcement_with_expiry_is_persisted_and_auto_reverts_after_expiry(): void
    {
        $response = $this->actingAs($this->admin)->post(route('settings.fund.rules.update'), [
            'redirect_tab' => 'benefits',
            'effective_from' => '2026-01-01',
            'legal_reference' => 'قرار مجلس الإدارة رقم 7 لسنة 2026',
            'reason' => 'تعطيل مؤقت لشرط الحد الأدنى للموارد السنوية (المادة 5)',
            'rules' => [
                'enforce_min_annual_resources' => '0',
                'min_resources_enforcement_until' => '2026-12-31',
            ],
        ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();

        $service = app(FundConfigService::class);

        // مخزّنة في النسخة اللائحية
        $this->assertFalse((bool) $service->ruleAsOf('enforce_min_annual_resources', '2026-06-01'));
        $this->assertSame('2026-12-31', $service->ruleAsOf('min_resources_enforcement_until', '2026-06-01'));

        // التعطيل نافذ حتى تاريخ الانتهاء، ثم يعود الفحص تلقائياً
        $this->assertFalse($service->isMinAnnualResourcesEnforced('2026-06-01'));
        $this->assertFalse($service->isMinAnnualResourcesEnforced('2026-12-31'));
        $this->assertTrue($service->isMinAnnualResourcesEnforced('2027-01-01'));

        // أثر رقابي على تغيير الضابط
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'settings.min_annual_resources_enforcement',
            'user_id' => $this->admin->id,
        ]);
    }

    public function test_disabling_min_resources_enforcement_without_expiry_is_rejected(): void
    {
        $response = $this->actingAs($this->admin)->post(route('settings.fund.rules.update'), [
            'redirect_tab' => 'benefits',
            'effective_from' => '2026-02-01',
            'legal_reference' => 'قرار مجلس الإدارة رقم 8 لسنة 2026',
            'reason' => 'محاولة تعطيل بلا تاريخ انتهاء',
            'rules' => [
                'enforce_min_annual_resources' => '0',
                'min_resources_enforcement_until' => '',
            ],
        ]);

        // لا تاريخ افتراضي للتعطيل: يُرفض الحفظ ويبقى الفحص مُفعَّلاً
        $response->assertSessionHasErrors('rules.min_resources_enforcement_until');
        $this->assertDatabaseCount('bylaw_versions', 1);
        $this->assertTrue(app(FundConfigService::class)->isMinAnnualResourcesEnforced('2026-06-01'));
    }

    public function test_benefits_settings_screen_shows_min_resources_enforcement_control(): void
    {
        $this->actingAs($this->admin)
            ->get(route('settings.index', ['tab' => 'benefits']))
            ->assertOk()
            ->assertSee('تفعيل شرط الحد الأدنى للموارد السنوية (المادة 5)')
            ->assertSee('تاريخ انتهاء التعطيل')
            ->assertSee('لا يوجد تاريخ افتراضي');
    }
}
