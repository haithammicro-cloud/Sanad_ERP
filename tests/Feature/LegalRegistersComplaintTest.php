<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Complaint;
use App\Models\Member;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LegalRegistersComplaintTest extends TestCase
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

    public function test_cmp01_complaints_routes_are_limited_to_implemented_actions(): void
    {
        $this->actingAs($this->superAdmin);

        // Implemented routes work
        $this->get(route('complaints.index'))->assertOk();
        $this->get(route('complaints.create'))->assertOk();

        // Non-implemented routes (show/edit/update) do not exist (404 or 405 method not allowed)
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('complaints.show'));
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('complaints.edit'));
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('complaints.update'));
    }

    public function test_cmp02_complaints_gates_audit_trail_and_soft_delete(): void
    {
        $viewer = $this->createUserWithPermissions(['registers.view']);
        $manager = $this->createUserWithPermissions(['registers.manage']);
        $unauthorized = User::factory()->create();

        // 1. Authorization check
        $this->actingAs($unauthorized)->get(route('complaints.index'))->assertForbidden();
        $this->actingAs($viewer)->get(route('complaints.index'))->assertOk();
        $this->actingAs($viewer)->get(route('complaints.create'))->assertForbidden();

        // 2. Create complaint by manager
        $member = Member::create([
            'name' => 'عضو صاحب شكوى',
            'national_id' => '28001011234567',
            'membership_number' => 'MEM-CMP-01',
            'birth_date' => '1980-01-01',
            'join_date' => '2010-01-01',
            'basic_salary' => 5000,
            'status' => 'active',
        ]);

        $createResp = $this->actingAs($manager)->post(route('complaints.store'), [
            'member_id' => $member->id,
            'subject' => 'شكوى بشأن احتساب مكافأة نهاية الخدمة',
            'details' => 'تفاصيل فحص مدد الخدمة السابقة',
            'submission_date' => '2026-06-10',
            'status' => 'new',
        ]);
        $createResp->assertRedirect(route('complaints.index'));
        $createResp->assertSessionHas('success');

        $complaint = Complaint::where('subject', 'شكوى بشأن احتساب مكافأة نهاية الخدمة')->firstOrFail();
        $this->assertEquals($member->id, $complaint->member_id);

        // Verify AuditLog for create
        $createLog = AuditLog::where('action', 'complaint.create')
            ->where('auditable_id', $complaint->id)
            ->first();
        $this->assertNotNull($createLog);
        $this->assertEquals($manager->id, $createLog->user_id);

        // 3. Delete complaint (soft delete)
        $this->actingAs($viewer)->delete(route('complaints.destroy', $complaint->id))->assertForbidden();

        $deleteResp = $this->actingAs($manager)->delete(route('complaints.destroy', $complaint->id));
        $deleteResp->assertRedirect(route('complaints.index'));
        $deleteResp->assertSessionHas('success');

        // Soft deleted: excluded from normal query, still exists in withTrashed()
        $this->assertNull(Complaint::find($complaint->id));
        $this->assertNotNull(Complaint::withTrashed()->find($complaint->id));

        // Verify AuditLog for delete
        $deleteLog = AuditLog::where('action', 'complaint.delete')
            ->where('auditable_id', $complaint->id)
            ->first();
        $this->assertNotNull($deleteLog);
        $this->assertEquals($manager->id, $deleteLog->user_id);
    }
}
