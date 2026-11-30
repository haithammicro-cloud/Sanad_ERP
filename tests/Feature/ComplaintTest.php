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

class ComplaintTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;
    protected User $viewerUser;
    protected User $managerUser;
    protected User $unauthorizedUser;
    protected Member $member;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin = User::first() ?? $this->createSuperAdmin();

        $this->viewerUser = $this->createUserWithPermissions(['registers.view']);
        $this->managerUser = $this->createUserWithPermissions(['registers.view', 'registers.manage']);
        $this->unauthorizedUser = User::factory()->create();

        $this->member = Member::create([
            'name' => 'عضو صاحب الشكوى',
            'national_id' => '29001019998877',
            'membership_number' => 'MEM-CMP-01',
            'birth_date' => '1980-01-01',
            'join_date' => '2010-01-01',
            'basic_salary' => 5000,
        ]);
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
        $response = $this->get(route('complaints.index'));
        $response->assertRedirect(route('login'));
    }

    public function test_user_without_permission_cannot_view_complaints(): void
    {
        $response = $this->actingAs($this->unauthorizedUser)->get(route('complaints.index'));
        $response->assertForbidden();
    }

    public function test_authorized_user_can_view_complaints_index(): void
    {
        Complaint::create([
            'member_id' => $this->member->id,
            'complainant_name' => 'شاكٍ تجريبي',
            'subject' => 'شكوى تأخير صرف مستحقات',
            'details' => 'تفاصيل الشكوى المقدمة للصندوق',
            'submission_date' => '2026-10-01',
            'status' => 'new',
        ]);

        $response = $this->actingAs($this->viewerUser)->get(route('complaints.index'));
        $response->assertOk();
        $response->assertViewIs('legal_registers.complaints.index');
        $response->assertSee('شكوى تأخير صرف مستحقات');
    }

    public function test_user_without_manage_permission_cannot_view_create_form_or_store(): void
    {
        $response = $this->actingAs($this->viewerUser)->get(route('complaints.create'));
        $response->assertForbidden();

        $postResponse = $this->actingAs($this->viewerUser)->post(route('complaints.store'), [
            'subject' => 'محاولة غير مصرح بها',
            'details' => 'تفاصيل',
            'submission_date' => '2026-10-01',
            'status' => 'new',
        ]);
        $postResponse->assertForbidden();
    }

    public function test_authorized_user_can_view_create_form(): void
    {
        $response = $this->actingAs($this->managerUser)->get(route('complaints.create'));
        $response->assertOk();
        $response->assertViewIs('legal_registers.complaints.create');
    }

    public function test_authorized_user_can_store_complaint_and_creates_audit_log(): void
    {
        $payload = [
            'member_id' => $this->member->id,
            'complainant_name' => 'أحمد حسن شاكي',
            'subject' => 'شكوى خصم اشتراك غير مطابق',
            'details' => 'تم استقطاع مبلغ زائد في شهر سبتمبر 2026',
            'submission_date' => '2026-10-15',
            'status' => 'under_investigation',
            'resolution_notes' => 'قيد المراجعة مع الحسابات',
        ];

        $response = $this->actingAs($this->managerUser)->post(route('complaints.store'), $payload);

        $response->assertRedirect(route('complaints.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('complaints', [
            'subject' => 'شكوى خصم اشتراك غير مطابق',
            'status' => 'under_investigation',
            'member_id' => $this->member->id,
        ]);

        $complaint = Complaint::where('subject', 'شكوى خصم اشتراك غير مطابق')->first();
        $this->assertNotNull($complaint);

        // التحقق من إنشاء سجل تدقيق
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $this->managerUser->id,
            'action' => 'complaint.create',
            'auditable_type' => Complaint::class,
            'auditable_id' => $complaint->id,
        ]);
    }

    public function test_store_complaint_validates_required_fields_and_status(): void
    {
        $response = $this->actingAs($this->managerUser)->post(route('complaints.store'), [
            'subject' => '',
            'details' => '',
            'submission_date' => 'invalid-date',
            'status' => 'invalid-status',
        ]);

        $response->assertSessionHasErrors(['subject', 'details', 'submission_date', 'status']);
    }

    public function test_authorized_user_can_soft_delete_complaint_with_audit_trail(): void
    {
        $complaint = Complaint::create([
            'member_id' => $this->member->id,
            'complainant_name' => 'شاكٍ للحذف',
            'subject' => 'شكوى كيدية للحذف',
            'details' => 'تفاصيل شكوى مستبعدة',
            'submission_date' => '2026-10-05',
            'status' => 'closed',
        ]);

        // المستخدم العارض لا يستطيع الحذف
        $this->actingAs($this->viewerUser)
            ->delete(route('complaints.destroy', $complaint->id))
            ->assertForbidden();

        $this->assertDatabaseHas('complaints', ['id' => $complaint->id]);

        // المدير يستطيع الحذف الناعم
        $response = $this->actingAs($this->managerUser)
            ->delete(route('complaints.destroy', $complaint->id));

        $response->assertRedirect(route('complaints.index'));
        $response->assertSessionHas('success');

        $this->assertSoftDeleted('complaints', ['id' => $complaint->id]);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $this->managerUser->id,
            'action' => 'complaint.delete',
            'auditable_type' => Complaint::class,
            'auditable_id' => $complaint->id,
        ]);
    }
}
