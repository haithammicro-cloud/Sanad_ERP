<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AboutPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_about_page_requires_authentication()
    {
        auth()->logout();
        $response = $this->get(route('about'));
        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_access_about_page()
    {
        $response = $this->get(route('about'));
        $response->assertStatus(200);
        $response->assertSee('نظام سند المالي لإدارة صناديق التأمين الخاصة');
        $response->assertSee('Antigravity AI');
        $response->assertSee('هيثم محمد');
        $response->assertSee('hmh@tkafol.com');
        $response->assertSee('تعديل / إضافة بيانات التواصل');
    }

    public function test_about_link_is_present_in_dashboard_navigation()
    {
        $response = $this->get(route('dashboard'));
        $response->assertStatus(200);
        $response->assertSee(route('about'));
    }

    public function test_user_can_update_developer_and_contact_information()
    {
        $payload = [
            'developer_name' => 'المهندس هيثم محمد',
            'developer_role' => 'كبير معماريي النظم المالية والاكتوارية',
            'developer_company' => 'شركة تكافل للاستشارات',
            'developer_email' => 'haitham.lead@tkafol.com',
            'developer_phone' => '+201112223334',
            'developer_whatsapp' => '+201112223334',
            'developer_location' => 'القاهرة الجديدة، مصر',
            'developer_website' => 'https://tkafol.com',
            'developer_linkedin' => 'https://linkedin.com/in/haitham-lead',
            'developer_bio' => 'خبرة أكثر من 15 عاماً في الأنظمة الاكتوارية لصناديق التأمين.',
            'developer_notes' => 'متاح للاستشارات والدعم الفني طوال أيام العمل.',
        ];

        $response = $this->post(route('about.developer.update'), $payload);
        $response->assertRedirect(route('about'));
        $response->assertSessionHas('success');

        // التأكد من حفظ البيانات في جدول الإعدادات
        $this->assertDatabaseHas('settings', [
            'key' => 'developer_name',
            'value' => 'المهندس هيثم محمد',
        ]);
        $this->assertDatabaseHas('settings', [
            'key' => 'developer_email',
            'value' => 'haitham.lead@tkafol.com',
        ]);

        // التأكد من ظهور البيانات المحدثة في صفحة About
        $aboutResponse = $this->get(route('about'));
        $aboutResponse->assertSee('المهندس هيثم محمد');
        $aboutResponse->assertSee('haitham.lead@tkafol.com');
        $aboutResponse->assertSee('+201112223334');
        $aboutResponse->assertSee('شركة تكافل للاستشارات');
    }

    /**
     * ABT-02: تسجيل تدقيق واحد فقط دون تكرار
     */
    public function test_abt02_developer_update_creates_only_single_audit_log(): void
    {
        $initialCount = \App\Models\AuditLog::where('route_name', 'about.developer.update')->count();

        $payload = [
            'developer_name' => 'مهندس التدقيق',
            'developer_email' => 'audit@example.com',
        ];

        $this->post(route('about.developer.update'), $payload);

        $finalCount = \App\Models\AuditLog::where('route_name', 'about.developer.update')->count();
        $this->assertEquals($initialCount + 1, $finalCount);
    }

    /**
     * ABT-04: المستخدم العادي لا يرى النسخ الدقيقة ويراها المشرف فقط
     */
    public function test_abt04_environment_disclosure_is_restricted(): void
    {
        $regularUser = \App\Models\User::factory()->create();
        $superAdmin = \App\Models\User::factory()->create();
        $role = \App\Models\Role::firstOrCreate(['name' => 'super_admin'], ['display_name' => 'مدير النظام']);
        $superAdmin->roles()->attach($role->id);

        // المستخدم العادي يرى عبارات عامة ومحمية
        $resp = $this->actingAs($regularUser)->get(route('about'));
        $resp->assertOk();
        $resp->assertDontSee(PHP_VERSION);
        $resp->assertSee('Enterprise');

        // مدير النظام يرى النسخة الدقيقة
        $adminResp = $this->actingAs($superAdmin)->get(route('about'));
        $adminResp->assertOk();
        $adminResp->assertSee(PHP_VERSION);
    }
}
