<?php

namespace Tests\Feature;

use App\Models\Complaint;
use App\Models\Lawsuit;
use App\Models\Member;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LegalRegisterTest extends TestCase
{
    use RefreshDatabase;

    protected User $viewerUser;
    protected User $unauthorizedUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->viewerUser = $this->createUserWithPermissions(['registers.view']);
        $this->unauthorizedUser = User::factory()->create();
    }

    private function createUserWithPermissions(array $permissions): User
    {
        $user = User::factory()->create();
        $role = Role::create([
            'name' => 'role_' . uniqid(),
            'display_name' => 'Custom Role',
        ]);

        $permissionIds = [];
        foreach ($permissions as $permName) {
            $permission = Permission::firstOrCreate(
                ['name' => $permName],
                ['display_name' => $permName, 'group' => 'custom']
            );
            $permissionIds[] = $permission->id;
        }

        $role->permissions()->sync($permissionIds);
        $user->roles()->sync([$role->id]);

        return $user;
    }

    public function test_unauthenticated_user_redirected_to_login(): void
    {
        auth()->logout();
        $response = $this->get(route('legal_registers.index'));
        $response->assertRedirect(route('login'));
    }

    public function test_user_without_permission_cannot_view_legal_registers(): void
    {
        $response = $this->actingAs($this->unauthorizedUser)->get(route('legal_registers.index'));
        $response->assertForbidden();
    }

    public function test_authorized_user_can_view_legal_registers_with_live_stats(): void
    {
        // إعداد بيانات عينة
        Member::create([
            'name' => 'عضو مسجل للسجلات',
            'national_id' => '29001019998877',
            'membership_number' => 'MEM-LEG-01',
            'birth_date' => '1980-01-01',
            'join_date' => '2010-01-01',
            'basic_salary' => 5000,
        ]);

        Complaint::create([
            'subject' => 'شكوى للسجل',
            'details' => 'تفاصيل',
            'submission_date' => '2026-10-01',
            'status' => 'new',
        ]);

        Lawsuit::create([
            'case_number' => '999/2026',
            'court_name' => 'محكمة جنوب القاهرة',
            'plaintiff' => 'مدعٍ',
            'defendant' => 'الصندوق',
            'subject' => 'موضوع',
            'filing_date' => '2026-10-01',
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->viewerUser)->get(route('legal_registers.index'));
        $response->assertOk();
        $response->assertViewIs('legal_registers.index');
        $response->assertViewHas('stats');

        $stats = $response->viewData('stats');
        $this->assertEquals(1, $stats['members_count']);
        $this->assertEquals(1, $stats['complaints_count']);
        $this->assertEquals(1, $stats['lawsuits_count']);
        $this->assertEquals(1, $stats['active_lawsuits_count']);

        $response->assertSee('1 عضو مسجل');
        $response->assertSee('1 شكوى مسجلة');
        $response->assertSee('1 دعوى (1 متداولة)');
    }
}
