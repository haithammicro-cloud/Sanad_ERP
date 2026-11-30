<?php

namespace Tests\Feature;

use App\Models\Faq;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ComprehensiveHelpSystemTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    public function test_help_center_renders_with_zero_to_production_roadmap(): void
    {
        $response = $this->get(route('help.index'));

        $response->assertOk();
        $response->assertSee('الدليل التشغيلي الشامل ونظام الدعم المؤسسي');
        $response->assertSee('خارطة طريق تشغيل أي صندوق تأمين خاص من نقطة الصفر');
        $response->assertSee('بيانات وهوية الصندوق واللائحة');
        $response->assertSee('تهيئة دليل الحسابات والبنوك والشيكات');
        $response->assertSee('الهيكل الإداري والجهات التابعة');
        $response->assertSee('استيراد قاعدة بيانات الأعضاء');
        $response->assertSee('بناء مصفوفة الـ 32 عاماً للاشتراكات');
        $response->assertSee('التدقيق الجنائي الدوري والنسخ الاحتياطي');
    }

    public function test_interactive_faq_hub_displays_linked_questions_and_categories(): void
    {
        Faq::create([
            'question' => 'كيف يتم تفعيل قيد اليومية العكسي عند الخطأ؟',
            'category' => 'اليومية العامة والمحاسبة',
            'answer' => 'يتم الضغط على زر عكس القيد لإجراء قيد عكسي رسمي دون حذف مادي.',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $response = $this->get(route('help.index'));

        $response->assertOk();
        $response->assertSee('بنك الأسئلة الشائعة والحلول الفورية');
        $response->assertSee('فهرس الأسئلة السريعة');
        $response->assertSee('كيف يتم تفعيل قيد اليومية العكسي عند الخطأ؟');
        $response->assertSee('اليومية العامة والمحاسبة');
        $response->assertSee('يتم الضغط على زر عكس القيد لإجراء قيد عكسي رسمي دون حذف مادي.');
        $response->assertSee('data-faq-target="#faq-collapse-', false);
        $response->assertSee('class="faq-pill-link"', false);
    }

    public function test_help_center_includes_backup_and_forensic_integrity_instructions(): void
    {
        $response = $this->get(route('help.index'));

        $response->assertOk();
        $response->assertSee('php artisan sanad:verify-integrity');
        $response->assertSee('php artisan sanad:backup-database --keep=30');
        $response->assertSee('تجميد اللقطة المالية (Settlement Freeze)');
        $response->assertSee('سقف محفظة القروض (25%)');
    }
}
