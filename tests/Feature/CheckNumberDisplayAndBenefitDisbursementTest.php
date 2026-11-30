<?php

namespace Tests\Feature;

use App\Models\Bank;
use App\Models\BenefitClaim;
use App\Models\Check;
use App\Models\Checkbook;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckNumberDisplayAndBenefitDisbursementTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;
    protected Bank $bank;
    protected Checkbook $checkbook;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin = $this->createSuperAdmin();

        $this->bank = Bank::create([
            'name' => 'البنك الأهلي المصري',
            'branch' => 'الفرع الرئيسي',
            'account_type' => 'جاري',
            'account_number' => '123456789',
            'iban' => 'EG1234567890123456789012345',
            'current_balance' => 1000000,
            'is_active' => true,
        ]);

        $this->checkbook = Checkbook::create([
            'bank_id' => $this->bank->id,
            'bank_name' => $this->bank->name,
            'book_number' => 'BK-TEST-01',
            'start_check_number' => '100001',
            'end_check_number' => '100010',
            'total_checks' => 10,
            'status' => 'active',
        ]);

        for ($i = 100001; $i <= 100010; $i++) {
            Check::create([
                'bank_id' => $this->bank->id,
                'checkbook_id' => $this->checkbook->id,
                'check_number' => (string) $i,
                'status' => 'available',
            ]);
        }
    }

    public function test_checkbook_provides_next_check_number_attribute(): void
    {
        $this->assertEquals('100001', $this->checkbook->next_check_number);
        $this->assertEquals(10, $this->checkbook->available_checks_count);

        $range = $this->checkbook->getNextCheckNumbers(3);
        $this->assertEquals(['100001', '100002', '100003'], $range);
    }

    public function test_benefit_claim_screen_renders_next_check_number_and_disburses_smoothly(): void
    {
        \App\Models\Account::firstOrCreate(['code' => '1101'], ['name' => 'البنك الجاري', 'type' => 'asset', 'is_active' => true]);
        \App\Models\Account::firstOrCreate(['code' => '5101'], ['name' => 'المزايا التأمينية', 'type' => 'expense', 'is_active' => true]);

        $member = Member::create([
            'national_id' => '28001011234567',
            'name' => 'أحمد علي حسن',
            'join_date' => '2020-01-01',
            'hiring_date' => '2020-01-01',
            'birth_date' => '1960-01-01',
            'basic_salary' => 10000,
        ]);

        $claim = BenefitClaim::create([
            'member_id' => $member->id,
            'benefit_type' => 'end_of_service',
            'case_type' => 'retirement',
            'reason' => 'بلوغ سن التقاعد القانوني',
            'settlement_date' => now()->toDateString(),
            'rule_version' => 'benefit_rules_2026_v1',
            'snapshot' => ['result' => ['final_benefit' => 50000.00]],
            'status' => 'approved',
            'calculated_amount' => 50000.00,
            'created_by' => $this->superAdmin->id,
            'approved_by' => $this->superAdmin->id,
            'approved_at' => now(),
        ]);

        // 1. استعراض صفحة المطالبة والتأكد من ظهور رقم الشيك الصادر والتحذير الرقابي
        $response = $this->actingAs($this->superAdmin)->get(route('benefits.claims.show', $claim->id));
        $response->assertStatus(200);
        $response->assertSee('رقم الشيك التالي المسلسل الصادر من النظام');
        $response->assertSee('100001');
        $response->assertSee('تنبيه رقابي صارم للمتابعة والمراقبة');
        $response->assertSee('heir-input'); // فئات حقول الورثة المعطلة افتراضياً

        // 2. صرف الشيك والتأكد من استجابة الصرف وتوليد السند والقيد والشيك
        $payResponse = $this->actingAs($this->superAdmin)->post(route('benefits.claims.pay', $claim->id), [
            'payment_method' => 'cheque',
            'checkbook_id' => $this->checkbook->id,
            'check_mode' => 'single',
            'single_beneficiary_name' => $member->name,
            'single_national_id' => $member->national_id,
            'payment_date' => now()->toDateString(),
            'notes' => 'صرف ميزة للمستفيد',
        ]);

        $payResponse->assertRedirect();

        $claim->refresh();
        $this->assertEquals('paid', $claim->status);
        $this->assertCount(1, $claim->checks);
        $this->assertEquals('100001', $claim->checks->first()->check_number);

        // تم تحديث رقم الشيك التالي ليصبح 100002
        $this->checkbook->refresh();
        $this->assertEquals('100002', $this->checkbook->next_check_number);
    }
}
