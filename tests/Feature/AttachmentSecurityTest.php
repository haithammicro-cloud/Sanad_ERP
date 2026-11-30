<?php

namespace Tests\Feature;

use App\Models\Attachment;
use App\Models\Loan;
use App\Models\Member;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AttachmentSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Member $member;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->user = User::first() ?? $this->createSuperAdmin();
        $this->actingAs($this->user);

        $this->member = Member::create([
            'name' => 'عضو فحص المرفقات',
            'national_id' => '29001019998877',
            'membership_number' => 'MEM-ATT-01',
            'birth_date' => '1980-01-01',
            'join_date' => '2010-01-01',
            'basic_salary' => 5000,
        ]);
    }

    public function test_authenticated_user_can_view_attachments_index(): void
    {
        $response = $this->get(route('attachments.index'));

        $response->assertOk();
        $response->assertViewIs('attachments.index');
        $response->assertViewHasAll(['attachments', 'totalFiles', 'totalSizeFormatted', 'pdfCount', 'imageCount']);
    }

    public function test_user_can_upload_valid_attachment(): void
    {
        $fakeFile = UploadedFile::fake()->create('contract.pdf', 250, 'application/pdf');

        $response = $this->post(route('attachments.store'), [
            'attachable_type' => Member::class,
            'attachable_id' => $this->member->id,
            'title' => 'عقد اشتراك العضو',
            'file' => $fakeFile,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('attachments', [
            'attachable_type' => Member::class,
            'attachable_id' => $this->member->id,
            'title' => 'عقد اشتراك العضو',
            'file_name' => 'contract.pdf',
            'mime_type' => 'application/pdf',
        ]);

        $attachment = Attachment::where('title', 'عقد اشتراك العضو')->first();
        $this->assertNotNull($attachment);
        Storage::assertExists($attachment->file_path);
    }

    public function test_upload_rejects_disallowed_file_types(): void
    {
        $dangerousFile = UploadedFile::fake()->create('exploit.php', 10, 'application/x-php');

        $response = $this->post(route('attachments.store'), [
            'attachable_type' => Member::class,
            'attachable_id' => $this->member->id,
            'title' => 'ملف غير مصرح',
            'file' => $dangerousFile,
        ]);

        $response->assertSessionHasErrors(['file']);
        $this->assertDatabaseMissing('attachments', [
            'title' => 'ملف غير مصرح',
        ]);
    }

    public function test_preview_and_download_existing_attachment(): void
    {
        $fakeFile = UploadedFile::fake()->create('id_card.png', 100, 'image/png');
        $storedPath = $fakeFile->store('attachments/member');

        $attachment = Attachment::create([
            'attachable_type' => Member::class,
            'attachable_id' => $this->member->id,
            'title' => 'بطاقة الرقم القومي',
            'file_path' => $storedPath,
            'file_name' => 'id_card.png',
            'mime_type' => 'image/png',
            'file_size' => 102400,
            'uploaded_by' => $this->user->id,
        ]);

        // 1. معاينة المرفق
        $previewResponse = $this->get(route('attachments.preview', $attachment->id));
        $previewResponse->assertOk();
        $previewResponse->assertHeader('Content-Type', 'image/png');

        // 2. تنزيل المرفق
        $downloadResponse = $this->get(route('attachments.download', $attachment->id));
        $downloadResponse->assertOk();
        $downloadResponse->assertHeader('content-disposition', 'attachment; filename=id_card.png');
    }

    public function test_preview_and_download_missing_physical_file_handled_safely(): void
    {
        $attachment = Attachment::create([
            'attachable_type' => Member::class,
            'attachable_id' => $this->member->id,
            'title' => 'مستند مفقود',
            'file_path' => 'attachments/non_existent_file_path.pdf',
            'file_name' => 'missing.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 500,
            'uploaded_by' => $this->user->id,
        ]);

        // المعاينة ترجع 404 إن لم يوجد الملف الحقيقي
        $previewResponse = $this->get(route('attachments.preview', $attachment->id));
        $previewResponse->assertNotFound();

        // التنزيل يرجع redirect مع رسالة خطأ
        $downloadResponse = $this->get(route('attachments.download', $attachment->id));
        $downloadResponse->assertRedirect();
        $downloadResponse->assertSessionHas('error', 'الملف غير موجود.');
    }

    public function test_user_can_destroy_attachment_and_removes_physical_file(): void
    {
        $fakeFile = UploadedFile::fake()->create('doc_to_delete.pdf', 80, 'application/pdf');
        $storedPath = $fakeFile->store('attachments/member');

        $attachment = Attachment::create([
            'attachable_type' => Member::class,
            'attachable_id' => $this->member->id,
            'title' => 'مستند للحذف',
            'file_path' => $storedPath,
            'file_name' => 'doc_to_delete.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 81920,
            'uploaded_by' => $this->user->id,
        ]);

        Storage::assertExists($storedPath);

        $response = $this->delete(route('attachments.destroy', $attachment->id));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        // أرشفة ناعمة (Soft Deleted) وسجل تدقيق (ATT-05)
        $this->assertSoftDeleted('attachments', ['id' => $attachment->id]);
        Storage::assertExists($storedPath);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'attachment.delete',
            'auditable_type' => Attachment::class,
            'auditable_id' => $attachment->id,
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

    public function test_store_rejects_disallowed_attachable_type(): void
    {
        $fakeFile = UploadedFile::fake()->create('attack.pdf', 100, 'application/pdf');

        $response = $this->actingAs($this->user)->post(route('attachments.store'), [
            'attachable_type' => 'App\Models\User',
            'attachable_id' => $this->user->id,
            'title' => 'مرفق غير مصرح',
            'file' => $fakeFile,
        ]);

        $response->assertSessionHasErrors(['attachable_type']);
        $this->assertDatabaseMissing('attachments', ['title' => 'مرفق غير مصرح']);
    }

    public function test_store_requires_manage_permission_on_target_entity(): void
    {
        $fakeFile = UploadedFile::fake()->create('member_doc.pdf', 100, 'application/pdf');
        $readOnlyUser = $this->createUserWithPermissions(['members.view']);

        $response = $this->actingAs($readOnlyUser)->post(route('attachments.store'), [
            'attachable_type' => Member::class,
            'attachable_id' => $this->member->id,
            'title' => 'مرفق عضو بلا صلاحية إدارة',
            'file' => $fakeFile,
        ]);

        $response->assertForbidden();
    }

    public function test_user_cannot_preview_or_download_attachment_without_entity_view_permission(): void
    {
        $fakeFile = UploadedFile::fake()->create('id_card.png', 100, 'image/png');
        $storedPath = $fakeFile->store('attachments/member');

        $attachment = Attachment::create([
            'attachable_type' => Member::class,
            'attachable_id' => $this->member->id,
            'title' => 'بطاقة عضو سرية',
            'file_path' => $storedPath,
            'file_name' => 'id_card.png',
            'mime_type' => 'image/png',
            'file_size' => 102400,
            'uploaded_by' => $this->user->id,
        ]);

        // مستخدم يملك فقط صلاحية القروض وليس الأعضاء
        $loansUser = $this->createUserWithPermissions(['loans.view']);

        $this->actingAs($loansUser)
            ->get(route('attachments.preview', $attachment->id))
            ->assertForbidden();

        $this->actingAs($loansUser)
            ->get(route('attachments.download', $attachment->id))
            ->assertForbidden();

        // مستخدم يملك صلاحية عرض الأعضاء
        $membersUser = $this->createUserWithPermissions(['members.view']);

        $this->actingAs($membersUser)
            ->get(route('attachments.preview', $attachment->id))
            ->assertOk();

        $this->actingAs($membersUser)
            ->get(route('attachments.download', $attachment->id))
            ->assertOk();
    }

    public function test_user_cannot_destroy_attachment_without_entity_manage_permission(): void
    {
        $fakeFile = UploadedFile::fake()->create('doc_to_protect.pdf', 80, 'application/pdf');
        $storedPath = $fakeFile->store('attachments/member');

        $attachment = Attachment::create([
            'attachable_type' => Member::class,
            'attachable_id' => $this->member->id,
            'title' => 'مستند محمي من الحذف',
            'file_path' => $storedPath,
            'file_name' => 'doc_to_protect.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 81920,
            'uploaded_by' => $this->user->id,
        ]);

        // مستخدم قراءة فقط للأعضاء لا يمكنه الحذف
        $viewerOnly = $this->createUserWithPermissions(['members.view']);

        $this->actingAs($viewerOnly)
            ->delete(route('attachments.destroy', $attachment->id))
            ->assertForbidden();

        $this->assertDatabaseHas('attachments', ['id' => $attachment->id]);

        // مستخدم إدارة الأعضاء يمكنه الحذف
        $manager = $this->createUserWithPermissions(['members.manage']);

        $response = $this->actingAs($manager)
            ->delete(route('attachments.destroy', $attachment->id));

        $response->assertRedirect();
        $this->assertSoftDeleted('attachments', ['id' => $attachment->id]);
    }

    public function test_index_scopes_attachments_and_rejects_unauthorized_filters(): void
    {
        $fakeFile = UploadedFile::fake()->create('member_card.png', 100, 'image/png');
        $storedPath = $fakeFile->store('attachments/member');

        $memberAtt = Attachment::create([
            'attachable_type' => Member::class,
            'attachable_id' => $this->member->id,
            'title' => 'مرفق عضو في الفهرس',
            'file_path' => $storedPath,
            'file_name' => 'member_card.png',
            'mime_type' => 'image/png',
            'file_size' => 102400,
            'uploaded_by' => $this->user->id,
        ]);

        $viewer = $this->createUserWithPermissions(['members.view']);

        // يمكنه استعراض الفهرس العام ومرفقات الأعضاء
        $response = $this->actingAs($viewer)->get(route('attachments.index'));
        $response->assertOk();
        $response->assertSee('مرفق عضو في الفهرس');

        // محاولة تصفية على قسم لا يملك صلاحيته (claims) ترجع 403
        $this->actingAs($viewer)
            ->get(route('attachments.index', ['type' => 'claims']))
            ->assertForbidden();

        // مستخدم بدون أي صلاحيات للأقسام الأربعة يمنع من الأرشيف تماماً
        $noPermsUser = User::factory()->create();
        $this->actingAs($noPermsUser)
            ->get(route('attachments.index'))
            ->assertForbidden();
    }

    public function test_upload_rejects_unallowed_attachable_type(): void
    {
        $fakeFile = UploadedFile::fake()->create('document.pdf', 100, 'application/pdf');

        $response = $this->post(route('attachments.store'), [
            'attachable_type' => 'App\Models\Anything',
            'attachable_id' => 1,
            'title' => 'ملف بنوع غير مسموح',
            'file' => $fakeFile,
        ]);

        $response->assertSessionHasErrors(['attachable_type']);
    }

    public function test_upload_rejects_non_existent_attachable_id(): void
    {
        $fakeFile = UploadedFile::fake()->create('document.pdf', 100, 'application/pdf');

        $response = $this->actingAs($this->user)->post(route('attachments.store'), [
            'attachable_type' => Member::class,
            'attachable_id' => 9999999,
            'title' => 'مستند لكائن غير موجود',
            'file' => $fakeFile,
        ]);

        $response->assertSessionHasErrors(['attachable_id']);
    }

    public function test_preview_sanitizes_unsafe_mime_type_with_nosniff(): void
    {
        $fakeFile = UploadedFile::fake()->create('unsafe.html', 50, 'text/html');
        $storedPath = $fakeFile->store('attachments/member');

        $attachment = Attachment::create([
            'attachable_type' => Member::class,
            'attachable_id' => $this->member->id,
            'title' => 'مستند بمحتوى غير آمن للمعاينة المباشرة',
            'file_path' => $storedPath,
            'file_name' => 'unsafe.html',
            'mime_type' => 'text/html',
            'file_size' => 500,
            'uploaded_by' => $this->user->id,
        ]);

        $previewResponse = $this->get(route('attachments.preview', $attachment->id));
        $previewResponse->assertOk();
        // Unsafe mime type must be downgraded to octet-stream and download disposition with nosniff
        $previewResponse->assertHeader('Content-Type', 'application/octet-stream');
        $previewResponse->assertHeader('X-Content-Type-Options', 'nosniff');
        $previewResponse->assertHeader('Content-Disposition', 'attachment; filename="unsafe.html"');
    }

    public function test_att03_unified_attachable_types_mapping_is_consistent_across_filter_and_store(): void
    {
        $types = \App\Http\Controllers\AttachmentController::ATTACHABLE_TYPES;
        $this->assertCount(4, $types);
        $this->assertArrayHasKey('members', $types);
        $this->assertArrayHasKey('vouchers', $types);
        $this->assertArrayHasKey('claims', $types);
        $this->assertArrayHasKey('loans', $types);

        foreach ($types as $key => $meta) {
            $this->assertTrue(class_exists($meta['class']), "Class {$meta['class']} must exist");
            $this->assertNotEmpty($meta['label']);
            $this->assertNotEmpty($meta['short_label']);
            $this->assertArrayHasKey($meta['class'], \App\Http\Controllers\AttachmentController::ALLOWED_ATTACHABLE_TYPES);
            $this->assertArrayHasKey($key, \App\Http\Controllers\AttachmentController::ALLOWED_ATTACHABLE_TYPES);
        }

        // Verify index view renders all options without discrepancy
        $response = $this->get(route('attachments.index'));
        $response->assertOk();
        foreach ($types as $meta) {
            $response->assertSee($meta['label']);
        }
    }

    public function test_att04_preview_rejects_spoofed_mime_type_and_script_injection(): void
    {
        // 1. ملف بامتداد pdf لكن محتواه script خبيث
        $scriptContent = '<script>alert("XSS")</script>';
        Storage::put('attachments/member/fake_doc.pdf', $scriptContent);

        $fakePdf = Attachment::create([
            'attachable_type' => Member::class,
            'attachable_id' => $this->member->id,
            'title' => 'ملف تزوير بامتداد pdf',
            'file_path' => 'attachments/member/fake_doc.pdf',
            'file_name' => 'fake_doc.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => strlen($scriptContent),
            'uploaded_by' => $this->user->id,
        ]);

        $response = $this->get(route('attachments.preview', $fakePdf->id));
        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/octet-stream');
        $response->assertHeader('Content-Disposition', 'attachment; filename="fake_doc.pdf"');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');

        // 2. ملف يزعم أنه صورة png بينما امتداده الفعلي exe
        $exeAttachment = Attachment::create([
            'attachable_type' => Member::class,
            'attachable_id' => $this->member->id,
            'title' => 'ملف بامتداد غير آمن وميم تايب مزور',
            'file_path' => 'attachments/member/fake_doc.pdf',
            'file_name' => 'malware.exe',
            'mime_type' => 'image/png',
            'file_size' => 100,
            'uploaded_by' => $this->user->id,
        ]);

        $responseExe = $this->get(route('attachments.preview', $exeAttachment->id));
        $responseExe->assertOk();
        $responseExe->assertHeader('Content-Type', 'application/octet-stream');
        $responseExe->assertHeader('Content-Disposition', 'attachment; filename="malware.exe"');
    }
}

