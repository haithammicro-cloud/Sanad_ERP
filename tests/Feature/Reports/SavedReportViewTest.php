<?php

namespace Tests\Feature\Reports;

use App\Models\Permission;
use App\Models\Role;
use App\Models\SavedReportView;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SavedReportViewTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;
    protected User $regularUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();

        $this->superAdmin = User::factory()->create();
        $superRole = Role::where('name', 'super_admin')->first();
        $this->superAdmin->roles()->attach($superRole->id);

        $this->regularUser = User::factory()->create();
    }

    public function test_user_can_save_query_view(): void
    {
        $response = $this->actingAs($this->superAdmin)
            ->postJson(route('reports.query.saved_views.store'), [
                'name' => 'قالب اشتراكات الإدارة العامة',
                'query_spec' => [
                    'fields' => ['member.id', 'member.name', 'subscription.amount'],
                    'filters' => [
                        ['field' => 'member.department_id', 'op' => 'eq', 'value' => 10],
                    ],
                ],
                'domain' => 'subscription',
                'is_shared' => false,
            ]);

        $response->assertCreated();
        $response->assertJsonPath('success', true);

        $this->assertDatabaseHas('saved_report_views', [
            'name' => 'قالب اشتراكات الإدارة العامة',
            'user_id' => $this->superAdmin->id,
            'is_shared' => false,
        ]);
    }

    public function test_unauthorized_user_cannot_save_view(): void
    {
        $response = $this->actingAs($this->regularUser)
            ->postJson(route('reports.query.saved_views.store'), [
                'name' => 'قالب غير مصرح',
                'query_spec' => ['fields' => ['member.name']],
            ]);

        $response->assertForbidden();
    }

    public function test_user_can_access_own_views_and_shared_views(): void
    {
        // قالب للمستخدم العادي
        $userView = SavedReportView::create([
            'user_id' => $this->regularUser->id,
            'name' => 'قالبي الخاص',
            'query_spec' => ['fields' => ['member.id']],
            'is_shared' => false,
        ]);

        // قالب مشارك أنشأه الأدمن
        $sharedView = SavedReportView::create([
            'user_id' => $this->superAdmin->id,
            'name' => 'قالب عام مشترك',
            'query_spec' => ['fields' => ['member.name']],
            'is_shared' => true,
        ]);

        // منح المستخدم صلاحية reports.view لعرض القوالب المشتركة
        $perm = Permission::firstOrCreate(['name' => 'reports.view'], ['display_name' => 'عرض التقارير', 'group' => 'reports']);
        $role = Role::create(['name' => 'viewer', 'display_name' => 'مشاهد']);
        $role->permissions()->attach($perm->id);
        $this->regularUser->roles()->attach($role->id);

        $response = $this->actingAs($this->regularUser)
            ->getJson(route('reports.query.saved_views.index'));

        $response->assertOk();
        $names = array_column($response->json('views'), 'name');

        $this->assertContains('قالبي الخاص', $names);
        $this->assertContains('قالب عام مشترك', $names);
    }

    public function test_user_can_delete_own_saved_view(): void
    {
        $view = SavedReportView::create([
            'user_id' => $this->superAdmin->id,
            'name' => 'قالب للحذف',
            'query_spec' => ['fields' => ['member.id']],
            'is_shared' => false,
        ]);

        $response = $this->actingAs($this->superAdmin)
            ->deleteJson(route('reports.query.saved_views.destroy', $view->id));

        $response->assertOk();
        $this->assertDatabaseMissing('saved_report_views', ['id' => $view->id]);
    }
}
