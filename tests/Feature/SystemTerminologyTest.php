<?php

namespace Tests\Feature;

use App\Models\SystemTerminology;
use App\Models\User;
use App\Services\SystemTerminologyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SystemTerminologyTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();

        $this->admin = User::factory()->create();
        $role = \App\Models\Role::firstOrCreate(['name' => 'super_admin'], ['display_name' => 'مدير النظام']);
        $this->admin->roles()->attach($role->id);
    }

    public function test_can_view_terminologies_tab_in_settings(): void
    {
        $response = $this->actingAs($this->admin)->get(route('settings.index', ['tab' => 'terminologies']));

        $response->assertOk();
        $response->assertSee('قاموس مصطلحات ومسميات وحالات النظام');
        $response->assertSee('benefits.status.approved');
    }

    public function test_can_update_terminology_custom_label(): void
    {
        $term = SystemTerminology::where('term_key', 'benefits.status.approved')->firstOrFail();

        $response = $this->actingAs($this->admin)->post(route('settings.terminologies.update'), [
            'terms' => [
                $term->id => 'معتمدة رسمياً للصرف من مجلس الإدارة',
            ],
        ]);

        $response->assertRedirect(route('settings.index', ['tab' => 'terminologies']));
        $response->assertSessionHas('success');

        $term->refresh();
        $this->assertSame('معتمدة رسمياً للصرف من مجلس الإدارة', $term->custom_label);

        // فحص عمل دالة system_term ومحرك الترجمة القياسي
        $this->assertSame('معتمدة رسمياً للصرف من مجلس الإدارة', system_term('benefits.status.approved'));
        $this->assertSame('معتمدة رسمياً للصرف من مجلس الإدارة', __('benefits.status.approved'));
    }

    public function test_can_reset_terminology_to_default(): void
    {
        $term = SystemTerminology::where('term_key', 'benefits.status.approved')->firstOrFail();
        $term->update(['custom_label' => 'مسمى معدل تجريبياً']);

        $service = app(SystemTerminologyService::class);
        $service->clearCache();

        $this->assertSame('مسمى معدل تجريبياً', system_term('benefits.status.approved'));

        $response = $this->actingAs($this->admin)->post(route('settings.terminologies.reset', $term->id));

        $response->assertRedirect(route('settings.index', ['tab' => 'terminologies']));
        $response->assertSessionHas('success');

        $term->refresh();
        $this->assertNull($term->custom_label);
        $this->assertSame($term->default_label, system_term('benefits.status.approved'));
    }

    public function test_can_customise_management_allowances_terminology(): void
    {
        $term = SystemTerminology::where('term_key', 'accounting.management_allowances')->firstOrFail();

        $response = $this->actingAs($this->admin)->post(route('settings.terminologies.update'), [
            'terms' => [
                $term->id => 'بدلات و مكافأت',
            ],
        ]);

        $response->assertRedirect(route('settings.index', ['tab' => 'terminologies']));
        $this->assertSame('بدلات و مكافأت', system_term('accounting.management_allowances'));
    }

    public function test_all_navigation_items_are_in_dictionary_and_can_be_customized(): void
    {
        $navTermsCount = SystemTerminology::where('category', 'navigation')->count();
        $this->assertGreaterThan(50, $navTermsCount);

        // تعديل مسمى قسم رئيسي (مثل قسم السلف والقروض)
        $sectionTerm = SystemTerminology::where('term_key', 'nav.section.loans')->firstOrFail();
        $voucherTerm = SystemTerminology::where('term_key', 'nav.item.vouchers_index')->firstOrFail();

        $response = $this->actingAs($this->admin)->post(route('settings.terminologies.update'), [
            'terms' => [
                $sectionTerm->id => 'القروض الاجتماعية والسلف',
                $voucherTerm->id => 'سندات وأذون الصرف والتوريد',
            ],
        ]);

        $response->assertRedirect(route('settings.index', ['tab' => 'terminologies']));
        $this->assertSame('القروض الاجتماعية والسلف', system_term('nav.section.loans'));
        $this->assertSame('سندات وأذون الصرف والتوريد', system_term('nav.item.vouchers_index'));
    }
}
