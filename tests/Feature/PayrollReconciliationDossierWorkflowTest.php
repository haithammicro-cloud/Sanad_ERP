<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Bank;
use App\Models\JournalEntry;
use App\Models\Member;
use App\Models\MonthlySubscription;
use App\Models\PayrollReconciliationBatch;
use App\Models\SubscriptionDetail;
use App\Models\SubscriptionType;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class PayrollReconciliationDossierWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Member $member;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = $this->createSuperAdmin();
        $this->actingAs($this->user);

        // إنشاء الحسابات الأساسية
        Account::firstOrCreate(['code' => '1101'], ['name' => 'حساب البنك الرئيسي', 'type' => 'asset', 'is_active' => true]);
        Account::firstOrCreate(['code' => '4101'], ['name' => 'إيرادات الاشتراكات الشهرية', 'type' => 'revenue', 'is_active' => true]);
        Account::firstOrCreate(['code' => '1103'], ['name' => 'قروض الأعضاء', 'type' => 'asset', 'is_active' => true]);
        Account::firstOrCreate(['code' => '4103'], ['name' => 'إيرادات فوائد القروض', 'type' => 'revenue', 'is_active' => true]);
        Account::firstOrCreate(['code' => '1205'], ['name' => 'عجز تسويات المرتبات', 'type' => 'asset', 'is_active' => true]);
        Account::firstOrCreate(['code' => '2205'], ['name' => 'زيادة تسويات المرتبات وأمانات', 'type' => 'liability', 'is_active' => true]);

        $this->member = Member::create([
            'membership_number' => 'MEM-RECON-01',
            'national_id' => '28001011234567',
            'name' => 'عضو فحص التسوية الشاملة',
            'birth_date' => '1980-01-01',
            'join_date' => '2005-01-01',
            'basic_salary' => 5000.00,
            'status' => 'active',
        ]);
    }

    /**
     * فحص عرض شاشة التسوية والمراحل الأربعة الموحدة
     */
    public function test_payroll_reconciliation_index_displays_four_stages_and_dossier_links(): void
    {
        $response = $this->get(route('payroll_reconciliation.index'));

        $response->assertStatus(200);
        $response->assertSee('المرحلة الأولى: تحديد البند ورفع الملف');
        $response->assertSee('المرحلة الثانية: الفحص والمطابقة الذكية');
        $response->assertSee('المرحلة الثالثة: الاعتماد المالي وسند القبض');
        $response->assertSee('المرحلة الرابعة: الحزمة المالية الشاملة والقيود');
    }

    /**
     * فحص دورة العمل المتتابعة الكاملة: من الاعتماد إلى سند التحصيل والإيداع إلى الحزمة الشاملة
     */
    public function test_full_pipeline_from_commit_to_dossier_and_gl_verification(): void
    {
        $type = SubscriptionType::create(['name' => 'اشتراك أساسي']);
        $detail = SubscriptionDetail::create(['subscription_type_id' => $type->id, 'name' => 'أساسي شهري']);

        $sub = MonthlySubscription::create([
            'member_id' => $this->member->id,
            'subscription_type_id' => $type->id,
            'subscription_detail_id' => $detail->id,
            'month' => 10,
            'year' => 2026,
            'basic_salary' => 5000.00,
            'deduction_percentage' => 7.00,
            'subscription_amount' => 350.00,
            'is_paid' => 0,
        ]);

        $creator = User::factory()->create();

        $cacheKey = 'test_recon_cache_' . time();
        $batch = PayrollReconciliationBatch::create([
            'batch_uuid' => $cacheKey,
            'year' => 2026,
            'month' => 10,
            'stream' => 'subscriptions',
            'subscription_type_id' => $type->id,
            'subscription_detail_id' => $detail->id,
            'payment_reference' => 'PAY-ORDER-2026-10',
            'summary' => [
                'total_expected' => 350.00,
                'total_actual' => 350.00,
                'total_deficit' => 0.0,
                'total_surplus' => 0.0,
                'match_count' => 1,
                'deficit_count' => 0,
                'surplus_count' => 0,
                'unidentified_count' => 0,
                'unidentified_amount' => 0.0,
            ],
            'reconciliation_data' => [
                [
                    'member_id' => $this->member->id,
                    'member_name' => $this->member->name,
                    'national_id' => $this->member->national_id,
                    'subscription_id' => $sub->id,
                    'sub_amount' => 350.00,
                    'expected_total' => 350.00,
                    'actual_deducted' => 350.00,
                    'diff' => 0.0,
                    'status' => 'match',
                ]
            ],
            'unidentified_rows' => [],
            'status' => 'previewed',
            'created_by' => $creator->id,
        ]);

        // تنفيذ المرحلة 3 بالزر الصريح مع طلب التحويل المباشر للحزمة الشاملة
        $response = $this->post(route('payroll_reconciliation.commit'), [
            'cache_key' => $cacheKey,
            'return_to_dossier' => 1,
            'payment_reference' => 'PAY-ORDER-2026-10',
        ]);

        $batch->refresh();
        $this->assertEquals('committed', $batch->status);
        $this->assertNotNull($batch->voucher_id);
        $this->assertNotNull($batch->journal_entry_id);

        $response->assertRedirect(route('payroll_reconciliation.dossier', $batch->id));

        // فتح الحزمة المالية الشاملة وفحص المستندات الثلاثة
        $dossierResponse = $this->get(route('payroll_reconciliation.dossier', $batch->id));
        $dossierResponse->assertStatus(200);

        // المستند 1: مذكرة تفريغ وتحصيل استقطاعات المرتبات والاشتراكات
        $dossierResponse->assertSee('المستند (1 من 3)');
        $dossierResponse->assertSee('مذكرة تفريغ ومطابقة استقطاعات المرتبات والاشتراكات الشهرية');
        $dossierResponse->assertSee('PAY-ORDER-2026-10');
        $dossierResponse->assertSee('350.00');

        // المستند 2: سند القبض والتوريد البنكي المعتمد
        $dossierResponse->assertSee('المستند (2 من 3)');
        $dossierResponse->assertSee('سند قبض وتوريد بنكي معتمد');
        $dossierResponse->assertSee('فقط وقدره:');

        // المستند 3: إشعار قيد اليومية العامة المزدوج المعتمد
        $dossierResponse->assertSee('المستند (3 من 3)');
        $dossierResponse->assertSee('إشعار قيد اليومية العامة المزدوج');
        $dossierResponse->assertSee('متوازن بالقرش');
        $dossierResponse->assertSee('التدقيق الجنائي المالي');
    }

    /**
     * فحص فتح الحزمة الشاملة المباشرة للاشتراكات الشهرية (subscriptions.dossier)
     */
    public function test_subscriptions_monthly_dossier_route_renders(): void
    {
        $response = $this->get(route('subscriptions.dossier', ['year' => 2026, 'month' => 9]));

        $response->assertStatus(200);
        $response->assertSee('الحزمة المالية الشاملة');
        $response->assertSee('شهر 9');
        $response->assertSee('2026');
    }
}
