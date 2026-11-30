<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\FinancialPeriod;
use App\Models\Member;
use App\Models\MembershipClaim;
use App\Models\MembershipFee;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MembershipClaimSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::first() ?? $this->createSuperAdmin();
        $this->actingAs($this->user);

        Account::firstOrCreate(['code' => '1101'], ['name' => 'البنك الأهلي', 'type' => 'asset', 'is_active' => true]);
        Account::firstOrCreate(['code' => '4101'], ['name' => 'إيرادات الاشتراكات', 'type' => 'revenue', 'is_active' => true]);

        FinancialPeriod::firstOrCreate(
            ['year' => 2026],
            ['starts_at' => '2026-01-01', 'ends_at' => '2026-12-31', 'status' => 'open']
        );

        Setting::updateOrCreate(
            ['key' => 'new_member_fixed_fee_months'],
            ['value' => '0.5', 'display_name' => 'رسم العضوية الثابت']
        );

        // جدول رسوم الانضمام: 30 سنة متبقية = multiplier 1.2
        MembershipFee::create([
            'age' => 30,
            'remaining_years' => 30,
            'multiplier_months' => 1.20,
        ]);
    }

    public function test_store_claim_calculates_fees_server_side_and_ignores_client_tampered_fees(): void
    {
        // رقم قومي صالح لمواليد 1996 (العمر 30 سنة، المتبقي 30 سنة للتقاعد عند 60)
        // الأجر الأساسي = 4000
        // رسم نصف الشهر الثابت = 2000
        // الرسم المتغير = 4000 * 1.20 = 4800
        // إجمالي الرسم اللائحي الحقيقي = 6800.00
        $payload = [
            'national_id' => '29601011234567',
            'name' => 'عضو فحص الرسوم',
            'basic_salary' => 4000.00,
            'join_date' => '2026-05-01',
            // العميل يحاول تزوير الرسوم لتصبح 1 جنيه فقط
            'fixed_fee_months' => 0.001,
            'multiplier' => 0.0,
            'base_fee' => 0.5,
            'variable_fee' => 0.5,
            'total_fee' => 1.00,
        ];

        $response = $this->postJson(route('members.store_claim'), $payload);
        $response->assertStatus(200);

        $claim = MembershipClaim::where('national_id', '29601011234567')->first();
        $this->assertNotNull($claim);

        // يجب أن يتجاهل تماماً 1.00 ويحسب الرسم الخادمي 6800.00
        $this->assertEquals(6800.00, (float) $claim->total_fee);
        $this->assertEquals(2000.00, (float) $claim->base_fee);
        $this->assertEquals(4800.00, (float) $claim->variable_fee);
    }

    public function test_add_payment_rejects_granting_membership_if_tampered_total_fee_is_paid(): void
    {
        // مطالبة تم حشوها مسبقاً في قاعدة البيانات برسم مزور 1.00 جنيه
        $claim = MembershipClaim::create([
            'claim_number' => 'CLM-2026-9999',
            'national_id' => '29601011234567',
            'name' => 'عضو محاولة التسلل',
            'basic_salary' => 4000.00,
            'join_date' => '2026-05-01',
            'birth_date' => '1996-01-01',
            'retirement_date' => '2056-01-01',
            'age_years' => 30,
            'remaining_years' => 30,
            'total_fee' => 1.00, // قيمة متلاعب بها
            'paid_amount' => 0.0,
            'status' => 'pending',
        ]);

        // دفع 1.00 جنيه
        $response = $this->post(route('members.pending_claims.payment', $claim->id), [
            'amount' => 1.00,
            'payment_date' => '2026-05-15',
        ]);

        $response->assertRedirect();

        // يجب ألا يتم إنشاء عضو في النظام إطلاقاً لأن الرسم الحقيقي لم يُسدد
        $this->assertDatabaseMissing('members', [
            'national_id' => '29601011234567',
        ]);

        $claim->refresh();
        $this->assertEquals('pending', $claim->status);
        // يجب أن يتم تصحيح الرسم المطلوب إلى الرسم الحقيقي
        $this->assertGreaterThanOrEqual(6800.00, (float) $claim->total_fee);
    }

    public function test_conc_05_add_payment_recalculates_paid_amount_from_payments_sum_and_prevents_duplicate_completion(): void
    {
        $claim = MembershipClaim::create([
            'claim_number' => 'CLM-2026-0005',
            'national_id' => '29601011234568',
            'name' => 'عضو اختبار السداد المتزامن',
            'basic_salary' => 4000.00,
            'join_date' => '2026-05-01',
            'birth_date' => '1996-01-01',
            'retirement_date' => '2056-01-01',
            'age_years' => 30,
            'remaining_years' => 30,
            'base_fee' => 2000.00,
            'variable_fee' => 4800.00,
            'total_fee' => 6800.00,
            'paid_amount' => 0.0,
            'status' => 'pending',
        ]);

        // 1. الدفعة الأولى: سداد 3400.00 ج.م
        $response1 = $this->post(route('members.pending_claims.payment', $claim->id), [
            'amount' => '3400.00',
            'payment_date' => '2026-05-10',
            'receipt_number' => 'RCP-01',
        ]);
        $response1->assertRedirect();

        $claim->refresh();
        $this->assertEquals('pending', $claim->status);
        $this->assertEquals(3400.00, (float) $claim->paid_amount);
        $this->assertEquals(3400.00, (float) $claim->payments()->sum('amount'));
        $this->assertDatabaseMissing('members', ['national_id' => '29601011234568']);

        // 2. الدفعة الثانية: سداد 3400.00 ج.م لاكتمال الرسوم (6800.00)
        $response2 = $this->post(route('members.pending_claims.payment', $claim->id), [
            'amount' => '3400.00',
            'payment_date' => '2026-05-15',
            'receipt_number' => 'RCP-02',
        ]);
        $response2->assertRedirect();

        $claim->refresh();
        $this->assertEquals('completed', $claim->status);
        $this->assertEquals(6800.00, (float) $claim->paid_amount);
        $this->assertEquals(6800.00, (float) $claim->payments()->sum('amount'));

        // العضو تم إنشاؤه مرة واحدة فقط
        $this->assertEquals(1, Member::where('national_id', '29601011234568')->count());
        $member = Member::where('national_id', '29601011234568')->first();

        // كافة سندات القبض ارتبطت بالعضو
        $vouchers = \App\Models\Voucher::where('notes', 'like', "%مطالبة {$claim->claim_number}%")->get();
        $this->assertCount(2, $vouchers);
        foreach ($vouchers as $v) {
            $this->assertEquals($member->id, $v->member_id);
        }

        // 3. محاولة دفع لاحقة على مطالبة مكتملة يجب أن تُرفض
        $response3 = $this->post(route('members.pending_claims.payment', $claim->id), [
            'amount' => '500.00',
            'payment_date' => '2026-05-20',
        ]);
        $response3->assertSessionHas('error', 'هذه المطالبة تم إغلاقها مسبقاً.');

        // التأكد من عدم إضافة الدفعة المرفوضة
        $this->assertEquals(2, $claim->payments()->count());
        $this->assertEquals(6800.00, (float) $claim->fresh()->paid_amount);

        // التدقيق الجنائي المالي سليم 100%
        $exitCode = \Illuminate\Support\Facades\Artisan::call('sanad:verify-integrity');
        $this->assertSame(0, $exitCode);
    }

    public function test_hrm04_claim_number_auto_generates_sequentially_via_sequence_service(): void
    {
        $payload1 = [
            'national_id' => '29601011234567',
            'name' => 'عضو أول للمطالبة',
            'basic_salary' => 4000.00,
            'join_date' => '2026-05-01',
        ];
        $payload2 = [
            'national_id' => '29601011234568',
            'name' => 'عضو ثاني للمطالبة',
            'basic_salary' => 4000.00,
            'join_date' => '2026-05-01',
        ];

        $res1 = $this->post(route('members.store_claim'), $payload1);
        $res1->assertOk()->assertJson(['success' => true]);

        $res2 = $this->post(route('members.store_claim'), $payload2);
        $res2->assertOk()->assertJson(['success' => true]);

        $claim1 = MembershipClaim::where('national_id', '29601011234567')->first();
        $claim2 = MembershipClaim::where('national_id', '29601011234568')->first();

        $this->assertNotNull($claim1);
        $this->assertNotNull($claim2);
        $this->assertNotEquals($claim1->claim_number, $claim2->claim_number);
        $this->assertMatchesRegularExpression('/^CLM-\d{4}-\d{4}$/', $claim1->claim_number);
        $this->assertMatchesRegularExpression('/^CLM-\d{4}-\d{4}$/', $claim2->claim_number);
    }

    public function test_store_claim_rejects_duplicate_claim_for_same_national_id_when_pending(): void
    {
        $payload = [
            'national_id' => '29601011234567',
            'name' => 'عضو اختبار التكرار',
            'basic_salary' => 4000.00,
            'join_date' => '2026-05-01',
        ];

        // المحاولة الأولى: تنجح وتنشئ المطالبة
        $res1 = $this->postJson(route('members.store_claim'), $payload);
        $res1->assertOk()->assertJson(['success' => true]);

        // المحاولة الثانية بنفس الرقم القومي: يجب أن تُرفض بكود 422
        $res2 = $this->postJson(route('members.store_claim'), $payload);
        $res2->assertStatus(422);
        $res2->assertJsonStructure(['error', 'claim_id', 'claim_number', 'total_fee']);
        $this->assertStringContainsString('توجد مطالبة انضمام سارية ومعلقة بالفعل', $res2->json('error'));

        // التأكد من عدم إنشاء مطالبة مكررة في قاعدة البيانات
        $this->assertEquals(1, MembershipClaim::where('national_id', '29601011234567')->count());
    }

    public function test_store_claim_rejects_claim_when_member_is_already_registered(): void
    {
        // تسجيل عضو قائم بالفعل في النظام
        Member::create([
            'national_id' => '29601011234567',
            'name' => 'عضو مسجل مسبقاً',
            'basic_salary' => 5000.00,
            'join_date' => '2020-01-01',
            'birth_date' => '1996-01-01',
            'gender' => 'male',
        ]);

        $payload = [
            'national_id' => '29601011234567',
            'name' => 'محاولة إصدار مطالبة لعضو قائم',
            'basic_salary' => 5000.00,
            'join_date' => '2026-05-01',
        ];

        $res = $this->postJson(route('members.store_claim'), $payload);
        $res->assertStatus(422);
        $this->assertStringContainsString('مسجل بالفعل كعضو دائم في الصندوق', $res->json('error'));

        $this->assertDatabaseMissing('membership_claims', [
            'national_id' => '29601011234567',
        ]);
    }

    public function test_print_claim_route_returns_ok_with_printable_view(): void
    {
        $claim = MembershipClaim::create([
            'claim_number' => 'CLM-2026-0099',
            'national_id' => '29601011234567',
            'name' => 'عضو فحص الطباعة',
            'basic_salary' => 4000.00,
            'join_date' => '2026-05-01',
            'birth_date' => '1996-01-01',
            'retirement_date' => '2056-01-01',
            'age_years' => 30,
            'remaining_years' => 30,
            'fixed_fee_months' => 0.5,
            'multiplier' => 1.20,
            'base_fee' => 2000.00,
            'variable_fee' => 4800.00,
            'total_fee' => 6800.00,
            'paid_amount' => 0.0,
            'status' => 'pending',
        ]);

        $res = $this->get(route('members.pending_claims.print', $claim->id));
        $res->assertOk();
        $res->assertSee('CLM-2026-0099');
        $res->assertSee('عضو فحص الطباعة');
        $res->assertSee('6,800.00');
        $res->assertSee('استمارة انضمام عضو جديد ومطالبة سداد مالية');
    }

    public function test_cancel_unpaid_claim_sets_status_to_cancelled(): void
    {
        $claim = MembershipClaim::create([
            'claim_number' => 'CLM-2026-0088',
            'national_id' => '29601011234567',
            'name' => 'عضو إلغاء المطالبة',
            'basic_salary' => 4000.00,
            'total_fee' => 6800.00,
            'paid_amount' => 0.0,
            'status' => 'pending',
        ]);

        $res = $this->delete(route('members.pending_claims.cancel', $claim->id));
        $res->assertRedirect();
        $res->assertSessionHas('success');

        $claim->refresh();
        $this->assertEquals('cancelled', $claim->status);
    }

    public function test_cancel_claim_fails_if_claim_has_payments(): void
    {
        $claim = MembershipClaim::create([
            'claim_number' => 'CLM-2026-0077',
            'national_id' => '29601011234567',
            'name' => 'عضو مطالبة مسددة جزئياً',
            'basic_salary' => 4000.00,
            'total_fee' => 6800.00,
            'paid_amount' => 1000.00,
            'status' => 'pending',
        ]);

        \App\Models\ClaimPayment::create([
            'claim_id' => $claim->id,
            'amount' => 1000.00,
            'payment_date' => '2026-05-10',
        ]);

        $res = $this->delete(route('members.pending_claims.cancel', $claim->id));
        $res->assertRedirect();
        $res->assertSessionHas('error');

        $claim->refresh();
        $this->assertEquals('pending', $claim->status);
    }
}

