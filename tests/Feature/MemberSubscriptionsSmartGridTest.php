<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\FinancialPeriod;
use App\Models\Member;
use App\Models\MonthlySubscription;
use App\Models\SubscriptionDetail;
use App\Models\SubscriptionType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MemberSubscriptionsSmartGridTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Member $member;

    protected SubscriptionType $fixedType;

    protected SubscriptionDetail $basicSalaryDetail;

    protected SubscriptionDetail $unpaidLeaveDetail;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::first() ?? $this->createSuperAdmin();
        $this->actingAs($this->user);

        // إنشاء شجرة الحسابات الأساسية لضمان عمل القيود المالية إذا تم استدعاؤها
        Account::create(['code' => '1101', 'name' => 'البنك الأهلي', 'type' => 'asset', 'is_active' => true]);
        Account::create(['code' => '4101', 'name' => 'إيرادات اشتراكات الأعضاء', 'type' => 'revenue', 'is_active' => true]);

        // إنشاء الفترة المالية المفتوحة لسنة 2024
        FinancialPeriod::create([
            'year' => 2024,
            'starts_at' => '2024-01-01',
            'ends_at' => '2024-12-31',
            'status' => 'open',
        ]);

        // إنشاء العضو
        $this->member = Member::create([
            'membership_number' => 'MEM-SMART-01',
            'national_id' => '29505051234567',
            'name' => 'عضو فحص مصفوفة الاشتراكات الذكية',
            'birth_date' => '1985-05-05',
            'join_date' => '2015-01-01',
            'basic_salary' => 6000.00,
            'deduction_percentage' => 6.00,
            'status' => 'active',
        ]);

        // إنشاء أنواع وبنود الاشتراكات
        $this->fixedType = SubscriptionType::create([
            'name' => 'الاشتراكات الثابتة',
        ]);

        $this->basicSalaryDetail = SubscriptionDetail::create([
            'subscription_type_id' => $this->fixedType->id,
            'name' => 'المرتب الأساسي',
        ]);

        $this->unpaidLeaveDetail = SubscriptionDetail::create([
            'subscription_type_id' => $this->fixedType->id,
            'name' => 'إجازة بدون مرتب',
        ]);
    }

    public function test_smart_subscriptions_matrix_renders_correctly_on_member_statement(): void
    {
        // تسجيل اشتراك لشهر 4 سنة 2024
        MonthlySubscription::create([
            'member_id' => $this->member->id,
            'subscription_detail_id' => $this->basicSalaryDetail->id,
            'subscription_type_id' => $this->fixedType->id,
            'year' => 2024,
            'month' => 4,
            'subscription_amount' => 150.00,
            'basic_salary' => 6000.00,
            'deduction_percentage' => 6.00,
            'is_paid' => true,
            'payment_date' => '2024-04-28',
            'deduction_date' => '2024-04-30',
        ]);

        $response = $this->get(route('members.statement', ['id' => $this->member->id, 'year' => 2024]));

        $response->assertStatus(200);
        $response->assertSee('الاشتراكات الثابتة');
        $response->assertSee('المرتب الأساسي');
        $response->assertSee('إجازة بدون مرتب');
        $response->assertSee('150.00');
        $response->assertSee('أبريل');
        $response->assertSee('تعديل الشهر');
        $response->assertSee('smart-subscriptions-matrix');
        $response->assertSee('السجل الزمني المسطح');
    }

    public function test_save_member_month_subscriptions_creates_and_updates_records(): void
    {
        $postData = [
            'year' => 2024,
            'month' => 6,
            'basic_salary' => 6500.00,
            'deduction_date' => '2024-06-30',
            'notes' => 'تسجيل تجريبي للشهر',
            'items' => [
                $this->basicSalaryDetail->id => [
                    'amount' => 200.00,
                    'is_paid' => 1,
                    'notes' => 'بند المرتب الأساسي',
                ],
                $this->unpaidLeaveDetail->id => [
                    'amount' => 50.00,
                    'is_paid' => 0,
                    'notes' => 'بند الإجازة',
                ],
            ],
        ];

        $response = $this->post(route('subscriptions.save_member_month', $this->member->id), $postData);

        $response->assertRedirect(route('members.statement', ['id' => $this->member->id, 'year' => 2024]).'#tab-subscriptions');
        $response->assertSessionHas('success');

        // التحقق من إنشاء السجلات في قاعدة البيانات لكلا البندين في نفس الشهر والسنة بنجاح
        $this->assertDatabaseHas('monthly_subscriptions', [
            'member_id' => $this->member->id,
            'subscription_detail_id' => $this->basicSalaryDetail->id,
            'year' => 2024,
            'month' => 6,
            'subscription_amount' => 200.00,
            'basic_salary' => 6000.00,
            'is_paid' => 0,
        ]);

        $this->assertDatabaseHas('monthly_subscriptions', [
            'member_id' => $this->member->id,
            'subscription_detail_id' => $this->unpaidLeaveDetail->id,
            'year' => 2024,
            'month' => 6,
            'subscription_amount' => 50.00,
            'is_paid' => 0,
        ]);
    }

    public function test_save_member_month_subscriptions_clears_zero_or_null_amounts(): void
    {
        // إنشاء اشتراك موجود مسبقاً
        $sub = MonthlySubscription::create([
            'member_id' => $this->member->id,
            'subscription_detail_id' => $this->unpaidLeaveDetail->id,
            'subscription_type_id' => $this->fixedType->id,
            'year' => 2024,
            'month' => 7,
            'subscription_amount' => 75.00,
            'basic_salary' => 6000.00,
            'deduction_percentage' => 6.00,
            'is_paid' => false,
        ]);

        // حفظ الشهر مع تصفير البند
        $postData = [
            'year' => 2024,
            'month' => 7,
            'items' => [
                $this->unpaidLeaveDetail->id => [
                    'amount' => 0,
                    'is_paid' => 0,
                ],
            ],
        ];

        $response = $this->post(route('subscriptions.save_member_month', $this->member->id), $postData);
        $response->assertRedirect();

        // التأكد من حذف البند الذي أصبحت قيمته صفرية
        $this->assertDatabaseMissing('monthly_subscriptions', [
            'id' => $sub->id,
        ]);
    }

    public function test_single_subscription_update_redirects_to_custom_tab(): void
    {
        $sub = MonthlySubscription::create([
            'member_id' => $this->member->id,
            'subscription_detail_id' => $this->basicSalaryDetail->id,
            'subscription_type_id' => $this->fixedType->id,
            'year' => 2024,
            'month' => 8,
            'subscription_amount' => 100.00,
            'basic_salary' => 6000.00,
            'deduction_percentage' => 6.00,
            'is_paid' => false,
        ]);

        $targetUrl = route('members.statement', ['id' => $this->member->id, 'year' => 2024]).'#tab-subscriptions';

        $response = $this->put(route('subscriptions.update_single', $sub->id), [
            'deduction_date' => '2024-08-31',
            'subscription_type_id' => $this->fixedType->id,
            'subscription_detail_id' => $this->basicSalaryDetail->id,
            'subscription_amount' => 180.00,
            'redirect_to' => $targetUrl,
        ]);

        $response->assertRedirect($targetUrl);

        $this->assertDatabaseHas('monthly_subscriptions', [
            'id' => $sub->id,
            'subscription_amount' => 180.00,
        ]);
    }

    public function test_toggle_subscription_payment_redirects_to_custom_url(): void
    {
        $sub = MonthlySubscription::create([
            'member_id' => $this->member->id,
            'subscription_detail_id' => $this->basicSalaryDetail->id,
            'subscription_type_id' => $this->fixedType->id,
            'year' => 2024,
            'month' => 9,
            'subscription_amount' => 120.00,
            'basic_salary' => 6000.00,
            'deduction_percentage' => 6.00,
            'is_paid' => false,
        ]);

        $targetUrl = route('members.statement', ['id' => $this->member->id, 'year' => 2024]).'#tab-subscriptions';

        $response = $this->post(route('subscriptions.toggle', $sub->id), [
            'redirect_to' => $targetUrl,
        ]);

        $response->assertRedirect($targetUrl);

        $this->assertDatabaseHas('monthly_subscriptions', [
            'id' => $sub->id,
            'is_paid' => true,
        ]);
    }

    public function test_save_member_year_subscriptions_saves_multiple_months_in_one_atomic_transaction(): void
    {
        $payload = [
            'year' => 2024,
            'months' => [
                1 => [
                    'deduction_date' => '2024-01-31',
                    'is_paid' => 1,
                    'items' => [
                        $this->basicSalaryDetail->id => ['amount' => 100.00],
                        $this->unpaidLeaveDetail->id => ['amount' => 25.00],
                    ],
                ],
                2 => [
                    'deduction_date' => '2024-02-28',
                    'is_paid' => 0,
                    'items' => [
                        $this->basicSalaryDetail->id => ['amount' => 110.00],
                    ],
                ],
            ],
        ];

        $response = $this->post(route('subscriptions.save_member_year', $this->member->id), $payload);

        $response->assertRedirect(route('members.statement', ['id' => $this->member->id, 'year' => 2024]).'#tab-subscriptions');
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('monthly_subscriptions', [
            'member_id' => $this->member->id,
            'subscription_detail_id' => $this->basicSalaryDetail->id,
            'year' => 2024,
            'month' => 1,
            'subscription_amount' => 100.00,
            'is_paid' => 0,
        ]);

        $this->assertDatabaseHas('monthly_subscriptions', [
            'member_id' => $this->member->id,
            'subscription_detail_id' => $this->basicSalaryDetail->id,
            'year' => 2024,
            'month' => 2,
            'subscription_amount' => 110.00,
            'is_paid' => 0,
        ]);
    }

    public function test_save_member_month_subscriptions_returns_json_on_ajax_request(): void
    {
        $payload = [
            'year' => 2024,
            'month' => 5,
            'items' => [
                $this->basicSalaryDetail->id => ['amount' => 220.00],
            ],
            'is_paid' => 1,
        ];

        $response = $this->postJson(route('subscriptions.save_member_month', $this->member->id), $payload);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
        ]);

        $this->assertDatabaseHas('monthly_subscriptions', [
            'member_id' => $this->member->id,
            'subscription_detail_id' => $this->basicSalaryDetail->id,
            'year' => 2024,
            'month' => 5,
            'subscription_amount' => 220.00,
            'is_paid' => 0,
        ]);
    }

    public function test_save_member_month_subscriptions_rejects_notes_exceeding_255_chars(): void
    {
        $postData = [
            'year' => 2024,
            'month' => 6,
            'items' => [
                $this->basicSalaryDetail->id => [
                    'amount' => 200.00,
                    'notes' => str_repeat('A', 300),
                ],
            ],
        ];

        $response = $this->post(route('subscriptions.save_member_month', $this->member->id), $postData);
        $response->assertSessionHasErrors('items.'.$this->basicSalaryDetail->id.'.notes');
    }

    public function test_save_member_month_subscriptions_does_not_alter_existing_paid_status(): void
    {
        // إذا كان هناك اشتراك مسدد بالفعل
        $paidSub = MonthlySubscription::create([
            'member_id' => $this->member->id,
            'subscription_detail_id' => $this->basicSalaryDetail->id,
            'subscription_type_id' => $this->fixedType->id,
            'year' => 2024,
            'month' => 10,
            'subscription_amount' => 150.00,
            'basic_salary' => 6000.00,
            'deduction_percentage' => 6.00,
            'is_paid' => true,
            'paid_at' => '2024-10-15',
        ]);

        // العميل يحاول تعديل المبلغ وإرسال is_paid => 0
        $postData = [
            'year' => 2024,
            'month' => 10,
            'items' => [
                $this->basicSalaryDetail->id => [
                    'amount' => 180.00,
                    'is_paid' => 0,
                ],
            ],
        ];

        $this->post(route('subscriptions.save_member_month', $this->member->id), $postData);

        // يظل مسدداً ولا يتأثر بـ is_paid من العميل
        $paidSub->refresh();
        $this->assertTrue((bool) $paidSub->is_paid);
        $this->assertEquals(180.00, (float) $paidSub->subscription_amount);
        $this->assertEquals('2024-10-15', $paidSub->paid_at->format('Y-m-d'));
    }

    public function test_save_member_month_allows_adding_new_item_alongside_journaled_paid_item_and_rejects_altering_paid_item(): void
    {
        $journal = \App\Models\JournalEntry::create([
            'date' => '2024-12-31',
            'reference_number' => 'JE-SMART-2024-12',
            'description' => 'تحصيل شهر 12',
            'status' => 'posted',
        ]);

        $paidSub = MonthlySubscription::create([
            'member_id' => $this->member->id,
            'subscription_detail_id' => $this->basicSalaryDetail->id,
            'subscription_type_id' => $this->fixedType->id,
            'year' => 2024,
            'month' => 12,
            'subscription_amount' => 59.72,
            'basic_salary' => 6000.00,
            'deduction_percentage' => 6.00,
            'is_paid' => true,
            'paid_at' => '2024-12-31',
            'journal_entry_id' => $journal->id,
        ]);

        // 1. إضافة بند جديد (98.00) مع الإبقاء على البند المسدد المقيد (59.72) دون تغيير
        $okResp = $this->postJson(route('subscriptions.save_member_month', $this->member->id), [
            'year' => 2024,
            'month' => 12,
            'items' => [
                $this->basicSalaryDetail->id => ['amount' => '59.72'],
                $this->unpaidLeaveDetail->id => ['amount' => '98.00'],
            ],
        ]);

        $okResp->assertStatus(200)
            ->assertJson([
                'success' => true,
                'month_status' => 'partial',
            ]);

        $this->assertDatabaseHas('monthly_subscriptions', [
            'member_id' => $this->member->id,
            'subscription_detail_id' => $this->unpaidLeaveDetail->id,
            'year' => 2024,
            'month' => 12,
            'subscription_amount' => 98.00,
            'is_paid' => 0,
        ]);

        // 2. محاولة تعديل قيمة البند المسدد المقيد دفترياً ترفض بـ HTTP 422 ورسالة واضحة
        $errResp = $this->postJson(route('subscriptions.save_member_month', $this->member->id), [
            'year' => 2024,
            'month' => 12,
            'items' => [
                $this->basicSalaryDetail->id => ['amount' => '75.00'],
                $this->unpaidLeaveDetail->id => ['amount' => '98.00'],
            ],
        ]);

        $errResp->assertStatus(422)
            ->assertJson(['success' => false])
            ->assertJsonStructure(['success', 'error']);

        $paidSub->refresh();
        $this->assertEquals(59.72, (float) $paidSub->subscription_amount);

        // 3. التحقق من أن HTML المصفوفة خالٍ من تداخل النماذج ويرسل items[detId][amount] بشكل صحيح
        $pageResp = $this->get(route('members.statement', ['id' => $this->member->id, 'year' => 2024]));
        $pageResp->assertOk();
        $pageResp->assertSee('formData.append(`items[${detId}][amount]`, inp.value);', false);
        $pageResp->assertSee('id="matrixRowToggleForm"', false);
        $pageResp->assertSee('id="matrixRowPayMonthForm"', false);
        $pageResp->assertSee('payMatrixMonthPending(', false);

        $html = $pageResp->getContent();
        $fullFormStart = strpos($html, 'id="fullYearMatrixForm"');
        $fullFormEnd = strpos($html, '</form>', $fullFormStart);
        $innerSegment = substr($html, $fullFormStart + 23, $fullFormEnd - ($fullFormStart + 23));
        $this->assertStringNotContainsString('<form', $innerSegment);

        // 4. التحقق من وجود زر السجل الزمني المسطح فوق نموذج المصفوفة ليظهر مباشرةً دون النزول لأسفل الصفحة
        $flatPos = strpos($html, 'id="flatSubscriptionsCollapse"');
        $this->assertNotFalse($flatPos);
        $this->assertLessThan($fullFormStart, $flatPos);
    }

    public function test_pay_member_month_subscriptions_collects_unpaid_items_with_voucher_and_journal_entry_and_updates_index_actions(): void
    {
        $journal = \App\Models\JournalEntry::create([
            'date' => '2024-12-01',
            'reference_number' => 'JE-EXIST-12',
            'description' => 'سداد سابق جزئي',
            'status' => 'posted',
        ]);

        $paidSub = MonthlySubscription::create([
            'member_id' => $this->member->id,
            'subscription_detail_id' => $this->basicSalaryDetail->id,
            'subscription_type_id' => $this->fixedType->id,
            'year' => 2024,
            'month' => 12,
            'subscription_amount' => 59.72,
            'basic_salary' => 6000.00,
            'deduction_percentage' => 6.00,
            'is_paid' => true,
            'paid_at' => '2024-12-01',
            'journal_entry_id' => $journal->id,
        ]);

        $unpaidSub = MonthlySubscription::create([
            'member_id' => $this->member->id,
            'subscription_detail_id' => $this->unpaidLeaveDetail->id,
            'subscription_type_id' => $this->fixedType->id,
            'year' => 2024,
            'month' => 12,
            'subscription_amount' => 98.00,
            'basic_salary' => 6000.00,
            'deduction_percentage' => 6.00,
            'is_paid' => false,
        ]);

        // التحقق من وجود زر السداد في شاشة الاشتراكات الشهرية /subscriptions
        $indexResp = $this->get(route('subscriptions.index', ['month' => 12, 'year' => 2024, 'tab' => 'all']));
        $indexResp->assertOk();
        $indexResp->assertSee(route('subscriptions.toggle', $unpaidSub->id), false);
        $indexResp->assertSee('تسجيل السداد وإصدار سند القبض والقيد المحاسبي');

        // سداد البنود المستحقة غير المسددة لشهر 12 دفعة واحدة عبر الزر المباشر بالمصفوفة
        $payResp = $this->post(route('subscriptions.pay_member_month', $this->member->id), [
            'year' => 2024,
            'month' => 12,
        ]);

        $payResp->assertRedirect(route('members.statement', ['id' => $this->member->id, 'year' => 2024]).'#tab-subscriptions');
        $payResp->assertSessionHas('success');

        $unpaidSub->refresh();
        $paidSub->refresh();

        $this->assertTrue((bool) $unpaidSub->is_paid);
        $this->assertNotNull($unpaidSub->voucher_id);
        $this->assertNotNull($unpaidSub->journal_entry_id);
        $this->assertEquals($this->user->id, $unpaidSub->approved_by);
        // السجل المسدد السابق لم يتكرر قيده أو يتغير
        $this->assertEquals($journal->id, $paidSub->journal_entry_id);

        $newEntry = \App\Models\JournalEntry::with('lines.account')->findOrFail($unpaidSub->journal_entry_id);
        $this->assertEquals('posted', $newEntry->status);
        $this->assertEquals(98.00, (float) $newEntry->lines->sum('debit'));
        $this->assertEquals(98.00, (float) $newEntry->lines->sum('credit'));
    }

    /**
     * P0-5a: القفل الافتراضي — سنة فارغة لا تُفعّل وضع التعديل تلقائياً عند تحميل الصفحة.
     */
    public function test_empty_year_matrix_is_read_only_by_default_and_does_not_auto_enable_edit_mode(): void
    {
        // سنة 2025 بلا أي اشتراكات مسجلة للعضو
        $response = $this->get(route('members.statement', ['id' => $this->member->id, 'year' => 2025]));

        $response->assertOk()
            ->assertSee('let isFullYearEditActive = false;', false)
            ->assertDontSee('enableFullYearEditMode(true)', false)
            ->assertDontSee('isSmartGridEmptyYear', false)
            // وضع التعديل لا يُفتح إلا بضغط المستخدم الصريح: الزر موجود والشريط مخفي افتراضياً
            ->assertSee('id="btnEnableEditFullYear"', false)
            ->assertSee('alert alert-warning border-warning d-none', false);
    }
}
