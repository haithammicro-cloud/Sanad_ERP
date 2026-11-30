<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Lawsuit;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LawsuitTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;
    protected User $viewerUser;
    protected User $managerUser;
    protected User $unauthorizedUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin = User::first() ?? $this->createSuperAdmin();

        $this->viewerUser = $this->createUserWithPermissions(['registers.view']);
        $this->managerUser = $this->createUserWithPermissions(['registers.view', 'registers.manage']);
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
        $response = $this->get(route('lawsuits.index'));
        $response->assertRedirect(route('login'));
    }

    public function test_user_without_permission_cannot_view_lawsuits(): void
    {
        $response = $this->actingAs($this->unauthorizedUser)->get(route('lawsuits.index'));
        $response->assertForbidden();
    }

    public function test_authorized_user_can_view_lawsuits_index(): void
    {
        Lawsuit::create([
            'case_number' => '1234/2026',
            'court_name' => 'محكمة جنوب القاهرة الابتدائية',
            'plaintiff' => 'المدعي علي محمد',
            'defendant' => 'صندوق التأمين الخاص للعاملين',
            'subject' => 'دعوى صرف مستحقات تأمينية إضافية',
            'filing_date' => '2026-09-01',
            'next_session_date' => '2026-11-15',
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->viewerUser)->get(route('lawsuits.index'));
        $response->assertOk();
        $response->assertViewIs('legal_registers.lawsuits.index');
        $response->assertSee('1234/2026');
        $response->assertSee('محكمة جنوب القاهرة الابتدائية');
    }

    public function test_user_without_manage_permission_cannot_view_create_form_or_store(): void
    {
        $response = $this->actingAs($this->viewerUser)->get(route('lawsuits.create'));
        $response->assertForbidden();

        $postResponse = $this->actingAs($this->viewerUser)->post(route('lawsuits.store'), [
            'case_number' => '9999/2026',
            'court_name' => 'محكمة الاستئناف',
            'plaintiff' => 'مدعٍ',
            'defendant' => 'المدعى عليه',
            'subject' => 'موضوع الدعوى',
            'filing_date' => '2026-10-01',
            'status' => 'active',
        ]);
        $postResponse->assertForbidden();
    }

    public function test_authorized_user_can_view_create_form(): void
    {
        $response = $this->actingAs($this->managerUser)->get(route('lawsuits.create'));
        $response->assertOk();
        $response->assertViewIs('legal_registers.lawsuits.create');
    }

    public function test_authorized_user_can_store_lawsuit_and_creates_audit_log(): void
    {
        $payload = [
            'case_number' => '5678/2026',
            'court_name' => 'محكمة القضاء الإداري',
            'plaintiff' => 'أحمد محمود المدعي',
            'defendant' => 'الهيئة العامة للطرق والكباري وصندوق التأمين',
            'subject' => 'الطعن على قرار احتساب مكافأة نهاية الخدمة',
            'filing_date' => '2026-10-10',
            'next_session_date' => '2026-12-01',
            'status' => 'active',
            'ruling_details' => 'تم تأجيل الجلسة لتقديم المذكرات',
        ];

        $response = $this->actingAs($this->managerUser)->post(route('lawsuits.store'), $payload);

        $response->assertRedirect(route('lawsuits.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('lawsuits', [
            'case_number' => '5678/2026',
            'court_name' => 'محكمة القضاء الإداري',
            'status' => 'active',
        ]);

        $lawsuit = Lawsuit::where('case_number', '5678/2026')->first();
        $this->assertNotNull($lawsuit);

        // التحقق من إنشاء سجل تدقيق
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $this->managerUser->id,
            'action' => 'lawsuit.create',
            'auditable_type' => Lawsuit::class,
            'auditable_id' => $lawsuit->id,
        ]);
    }

    public function test_store_lawsuit_validates_required_fields_and_status(): void
    {
        $response = $this->actingAs($this->managerUser)->post(route('lawsuits.store'), [
            'case_number' => '',
            'court_name' => '',
            'plaintiff' => '',
            'defendant' => '',
            'subject' => '',
            'filing_date' => 'invalid-date',
            'status' => 'invalid-status',
        ]);

        $response->assertSessionHasErrors([
            'case_number',
            'court_name',
            'plaintiff',
            'defendant',
            'subject',
            'filing_date',
            'status',
        ]);
    }

    public function test_authorized_user_can_soft_delete_lawsuit_with_audit_trail(): void
    {
        $lawsuit = Lawsuit::create([
            'case_number' => '7777/2026',
            'court_name' => 'محكمة شمال القاهرة',
            'plaintiff' => 'مدعٍ للحذف',
            'defendant' => 'الصندوق',
            'subject' => 'دعوى منقضية بالتصالح',
            'filing_date' => '2026-08-01',
            'status' => 'judged',
        ]);

        // المستخدم العارض لا يستطيع الحذف
        $this->actingAs($this->viewerUser)
            ->delete(route('lawsuits.destroy', $lawsuit->id))
            ->assertForbidden();

        $this->assertDatabaseHas('lawsuits', ['id' => $lawsuit->id]);

        // المدير يستطيع الحذف الناعم
        $response = $this->actingAs($this->managerUser)
            ->delete(route('lawsuits.destroy', $lawsuit->id));

        $response->assertRedirect(route('lawsuits.index'));
        $response->assertSessionHas('success');

        $this->assertSoftDeleted('lawsuits', ['id' => $lawsuit->id]);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $this->managerUser->id,
            'action' => 'lawsuit.delete',
            'auditable_type' => Lawsuit::class,
            'auditable_id' => $lawsuit->id,
        ]);
    }
}
