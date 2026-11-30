<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Lawsuit;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class LegalRegistersLawsuitTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->superAdmin = User::first() ?? $this->createSuperAdmin();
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
                ['display_name' => $permName, 'group' => 'governance']
            );
            $permissionIds[] = $permission->id;
        }

        $role->permissions()->sync($permissionIds);
        $user->roles()->sync([$role->id]);

        return $user;
    }

    public function test_law01_lawsuits_routes_are_limited_to_implemented_actions(): void
    {
        $this->actingAs($this->superAdmin);

        // Implemented routes work
        $this->get(route('lawsuits.index'))->assertOk();
        $this->get(route('lawsuits.create'))->assertOk();

        // Non-implemented routes (show/edit/update) do not exist
        $this->assertFalse(Route::has('lawsuits.show'));
        $this->assertFalse(Route::has('lawsuits.edit'));
        $this->assertFalse(Route::has('lawsuits.update'));
    }

    public function test_law02_lawsuits_gates_audit_trail_and_soft_delete(): void
    {
        $viewer = $this->createUserWithPermissions(['registers.view']);
        $manager = $this->createUserWithPermissions(['registers.manage']);
        $unauthorized = User::factory()->create();

        // 1. Authorization check
        $this->actingAs($unauthorized)->get(route('lawsuits.index'))->assertForbidden();
        $this->actingAs($viewer)->get(route('lawsuits.index'))->assertOk();
        $this->actingAs($viewer)->get(route('lawsuits.create'))->assertForbidden();

        // 2. Create lawsuit by manager
        $createResp = $this->actingAs($manager)->post(route('lawsuits.store'), [
            'case_number' => 'CASE-1234/2026',
            'court_name' => 'محكمة القضاء الإداري - الدائرة الأولى',
            'plaintiff' => 'أحمد إبراهيم',
            'defendant' => 'صندوق التأمين الخاص',
            'subject' => 'الطعن على قرار تسوية اشتراكات سابقة',
            'filing_date' => '2026-05-15',
            'next_session_date' => '2026-07-20',
            'status' => 'active',
        ]);
        $createResp->assertRedirect(route('lawsuits.index'));
        $createResp->assertSessionHas('success');

        $lawsuit = Lawsuit::where('case_number', 'CASE-1234/2026')->firstOrFail();

        // Verify AuditLog for create
        $createLog = AuditLog::where('action', 'lawsuit.create')
            ->where('auditable_id', $lawsuit->id)
            ->first();
        $this->assertNotNull($createLog);
        $this->assertEquals($manager->id, $createLog->user_id);

        // 3. Delete lawsuit (soft delete)
        $this->actingAs($viewer)->delete(route('lawsuits.destroy', $lawsuit->id))->assertForbidden();

        $deleteResp = $this->actingAs($manager)->delete(route('lawsuits.destroy', $lawsuit->id));
        $deleteResp->assertRedirect(route('lawsuits.index'));
        $deleteResp->assertSessionHas('success');

        // Soft deleted: excluded from normal query, still exists in withTrashed()
        $this->assertNull(Lawsuit::find($lawsuit->id));
        $this->assertNotNull(Lawsuit::withTrashed()->find($lawsuit->id));

        // Verify AuditLog for delete
        $deleteLog = AuditLog::where('action', 'lawsuit.delete')
            ->where('auditable_id', $lawsuit->id)
            ->first();
        $this->assertNotNull($deleteLog);
        $this->assertEquals($manager->id, $deleteLog->user_id);
    }
}
