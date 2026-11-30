<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\Voucher;
use App\Models\VoucherType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VoucherTest extends TestCase
{
    use RefreshDatabase;

    public function test_voucher_can_be_created_viewed_and_updated(): void
    {
        $response = $this->post(route('vouchers.store'), [
            'type' => 'receipt',
            'amount' => 1250.50,
            'payment_method' => 'cash',
            'voucher_date' => '2026-09-04',
            'notes' => 'اختبار سند قبض',
        ]);

        $response->assertRedirectToRoute('vouchers.index');
        $this->assertDatabaseHas('vouchers', [
            'type' => 'receipt',
            'amount' => 1250.50,
            'notes' => 'اختبار سند قبض',
        ]);

        $voucher = Voucher::firstOrFail();
        $this->get(route('vouchers.show', $voucher))->assertOk();

        $this->put(route('vouchers.update', $voucher), [
            'type' => 'payment',
            'amount' => 800,
            'payment_method' => 'bank_transfer',
            'voucher_date' => '2026-09-05',
            'notes' => 'تم التعديل',
        ])->assertRedirectToRoute('vouchers.show', $voucher);

        $this->assertDatabaseHas('vouchers', [
            'id' => $voucher->id,
            'type' => 'payment',
            'amount' => 800,
            'payment_method' => 'bank_transfer',
        ]);
    }

    public function test_voucher_types_can_be_created_updated_and_linked_to_vouchers(): void
    {
        // 1. إنشاء نوع سند مالي جديد من نوع قبض
        $response = $this->post(route('voucher-types.store'), [
            'name' => 'إيصال توريد اشتراكات مميزة',
            'type' => 'receipt',
            'code' => 'REC-PRM',
            'description' => 'سند تحصيل الاشتراكات',
            'is_active' => true,
        ]);

        $response->assertRedirectToRoute('voucher-types.index');
        $this->assertDatabaseHas('voucher_types', [
            'name' => 'إيصال توريد اشتراكات مميزة',
            'type' => 'receipt',
            'code' => 'REC-PRM',
        ]);

        $type = VoucherType::where('code', 'REC-PRM')->firstOrFail();

        // 2. تعديل مسمى نوع السند ونوعه إلى صرف
        $updateResponse = $this->put(route('voucher-types.update', $type), [
            'name' => 'سند صرف إعانات عاجلة',
            'type' => 'payment',
            'code' => 'PAY-EMG',
            'description' => 'صرف إعانات طارئة',
            'is_active' => true,
        ]);

        $updateResponse->assertRedirectToRoute('voucher-types.index');
        $this->assertDatabaseHas('voucher_types', [
            'id' => $type->id,
            'name' => 'سند صرف إعانات عاجلة',
            'type' => 'payment',
            'code' => 'PAY-EMG',
        ]);

        // 3. إنشاء سند مالي مرتبط بهذا النوع
        $this->post(route('vouchers.store'), [
            'voucher_type_id' => $type->id,
            'type' => 'payment',
            'amount' => 3000,
            'payment_method' => 'cheque',
            'voucher_date' => '2026-09-06',
            'notes' => 'سند مرتبط بنوع مخصص',
        ])->assertRedirectToRoute('vouchers.index');

        $this->assertDatabaseHas('vouchers', [
            'voucher_type_id' => $type->id,
            'amount' => 3000,
            'type' => 'payment',
        ]);

        // 4. محاولة حذف نوع السند المرتبط بسند مالي يجب أن يتم منعها
        $this->delete(route('voucher-types.destroy', $type))
            ->assertSessionHasErrors('error');
    }

    public function test_manual_voucher_number_can_be_entered_and_edited(): void
    {
        // 1. إنشاء سند برقم يدوي مخصص (دفتري)
        $customNumber = 'REC-MANUAL-7788';

        $this->post(route('vouchers.store'), [
            'voucher_number' => $customNumber,
            'type' => 'receipt',
            'amount' => 1500,
            'payment_method' => 'cash',
            'voucher_date' => '2026-09-07',
            'notes' => 'سند برقم دفتري يدوي',
        ])->assertRedirectToRoute('vouchers.index');

        $this->assertDatabaseHas('vouchers', [
            'voucher_number' => $customNumber,
            'amount' => 1500,
        ]);

        $voucher = Voucher::where('voucher_number', $customNumber)->firstOrFail();

        // 2. تعديل رقم السند إلى رقم آخر
        $updatedNumber = 'REC-EDITED-9900';

        $this->put(route('vouchers.update', $voucher), [
            'voucher_number' => $updatedNumber,
            'type' => 'receipt',
            'amount' => 1500,
            'payment_method' => 'cash',
            'voucher_date' => '2026-09-07',
            'notes' => 'تعديل رقم السند',
        ])->assertRedirectToRoute('vouchers.show', $voucher);

        $this->assertDatabaseHas('vouchers', [
            'id' => $voucher->id,
            'voucher_number' => $updatedNumber,
        ]);

        // 3. منع تكرار رقم السند
        $this->post(route('vouchers.store'), [
            'voucher_number' => $updatedNumber, // نفس الرقم المكرر
            'type' => 'receipt',
            'amount' => 500,
            'payment_method' => 'cash',
            'voucher_date' => '2026-09-07',
        ])->assertSessionHasErrors('voucher_number');
    }

    public function test_voucher_supports_multiple_payment_items_and_can_be_edited(): void
    {
        $account1 = Account::create(['code' => '4101', 'name' => 'اشتراكات شهرية', 'type' => 'revenue', 'is_active' => true]);
        $account2 = Account::create(['code' => '1103', 'name' => 'سلف وقروض أعضاء', 'type' => 'asset', 'is_active' => true]);
        $accountCash = Account::create(['code' => '1102', 'name' => 'الخزينة الرئيسية', 'type' => 'asset', 'is_active' => true]);

        // 1. إنشاء سند قبض بأكثر من نوع سداد (اشتراك شهري + قسط سلفة)
        $response = $this->post(route('vouchers.store'), [
            'type' => 'receipt',
            'amount' => 1300,
            'payment_method' => 'cash',
            'voucher_date' => '2026-09-08',
            'notes' => 'سند قبض مجمع متعدد البنود',
            'items' => [
                [
                    'category' => 'subscription',
                    'description' => 'سداد اشتراك شهري شهر سبتمبر',
                    'amount' => 500,
                    'account_id' => $account1->id,
                    'payment_method' => 'cash',
                ],
                [
                    'category' => 'loan_installment',
                    'description' => 'سداد قسط سلفة حسن شهر سبتمبر',
                    'amount' => 800,
                    'account_id' => $account2->id,
                    'payment_method' => 'cash',
                ],
            ],
        ]);

        $response->assertRedirectToRoute('vouchers.index');

        $voucher = Voucher::with(['items', 'journalEntry.lines'])->latest('id')->firstOrFail();

        $this->assertEquals(1300, $voucher->amount);
        $this->assertCount(2, $voucher->items);
        $this->assertNotNull($voucher->journal_entry_id);
        $this->assertEquals(1300, $voucher->journalEntry->lines->where('debit', '>', 0)->sum('debit'));
        $this->assertEquals(1300, $voucher->journalEntry->lines->where('credit', '>', 0)->sum('credit'));

        // 2. تعديل السند المالي وتغيير أنواع ومبالغ السداد وإضافة بند ثالث
        $this->put(route('vouchers.update', $voucher), [
            'voucher_number' => $voucher->voucher_number,
            'type' => 'receipt',
            'amount' => 2000,
            'payment_method' => 'cash',
            'voucher_date' => '2026-09-08',
            'notes' => 'تعديل بنود السند',
            'items' => [
                [
                    'category' => 'subscription',
                    'description' => 'سداد اشتراك شهري محدث',
                    'amount' => 700,
                    'account_id' => $account1->id,
                    'payment_method' => 'cash',
                ],
                [
                    'category' => 'loan_installment',
                    'description' => 'سداد قسط سلفة محدث',
                    'amount' => 1000,
                    'account_id' => $account2->id,
                    'payment_method' => 'cash',
                ],
                [
                    'category' => 'membership_fee',
                    'description' => 'رسوم إدارية جديدة',
                    'amount' => 300,
                    'account_id' => $account1->id,
                    'payment_method' => 'cash',
                ],
            ],
        ])->assertRedirectToRoute('vouchers.show', $voucher);

        $voucher->refresh()->load(['items', 'journalEntry.lines']);

        $this->assertEquals(2000, $voucher->amount);
        $this->assertCount(3, $voucher->items);
        $this->assertEquals(2000, $voucher->journalEntry->lines->where('debit', '>', 0)->sum('debit'));
        $this->assertEquals(2000, $voucher->journalEntry->lines->where('credit', '>', 0)->sum('credit'));
    }

    public function test_conc_10_voucher_destroy_atomically_reverses_journal_entry_and_deletes_voucher(): void
    {
        $account1 = Account::create(['code' => '4101', 'name' => 'اشتراكات', 'type' => 'revenue', 'is_active' => true]);
        $account2 = Account::create(['code' => '1101', 'name' => 'البنك', 'type' => 'asset', 'is_active' => true]);
        Account::create(['code' => '1102', 'name' => 'الخزينة الرئيسية', 'type' => 'asset', 'is_active' => true]);

        $this->post(route('vouchers.store'), [
            'type' => 'receipt',
            'amount' => 500,
            'payment_method' => 'cash',
            'voucher_date' => '2026-09-04',
            'notes' => 'سند للاختبار الذري',
            'items' => [
                [
                    'category' => 'subscription',
                    'description' => 'سداد اشتراك شهري',
                    'amount' => 500,
                    'account_id' => $account1->id,
                    'payment_method' => 'cash',
                ],
            ],
        ]);

        $voucher = Voucher::where('notes', 'سند للاختبار الذري')->firstOrFail();
        $entry = $voucher->journalEntry;
        $this->assertNotNull($entry);
        $this->assertEquals('posted', $entry->status);

        $checker = $this->createSuperAdmin();
        $this->actingAs($checker);

        $response = $this->delete(route('vouchers.destroy', $voucher));
        $response->assertRedirectToRoute('vouchers.index');

        $this->assertDatabaseMissing('vouchers', ['id' => $voucher->id]);
        $this->assertEquals('reversed', $entry->fresh()->status);
        $this->assertNotNull($entry->fresh()->reversed_by_id);
        // تأكيد خلو القيود المحاسبية من أي مرجع يتيم يشير للسند المحذوف (VCH-06)
        $this->assertDatabaseMissing('journal_entries', [
            'reference_type' => Voucher::class,
            'reference_id' => $voucher->id,
        ]);
    }

    public function test_calc_06_voucher_store_rejects_amount_with_more_than_two_decimals(): void
    {
        $account = Account::create(['code' => '4101', 'name' => 'اشتراكات', 'type' => 'revenue', 'is_active' => true]);

        // اختبار إرسال مبلغ > 2 منازل عشرية في مبلغ السند الرئيسي
        $response1 = $this->post(route('vouchers.store'), [
            'type' => 'receipt',
            'amount' => 100.005,
            'payment_method' => 'cash',
            'voucher_date' => '2026-09-04',
        ]);
        $response1->assertSessionHasErrors(['amount']);

        // اختبار إرسال مبلغ > 2 منازل عشرية في بند من بنود السند
        $response2 = $this->post(route('vouchers.store'), [
            'type' => 'receipt',
            'amount' => 300.01,
            'payment_method' => 'cash',
            'voucher_date' => '2026-09-04',
            'items' => [
                [
                    'description' => 'بند غير قياسي',
                    'amount' => 100.005,
                    'account_id' => $account->id,
                ],
                [
                    'description' => 'بند ثان',
                    'amount' => 200.005,
                    'account_id' => $account->id,
                ],
            ],
        ]);
        $response2->assertSessionHasErrors(['items.0.amount', 'items.1.amount']);
    }

    public function test_calc_06_voucher_unifies_rounding_of_items_and_balances_journal_entry(): void
    {
        $account = Account::create(['code' => '4101', 'name' => 'اشتراكات', 'type' => 'revenue', 'is_active' => true]);
        Account::create(['code' => '1101', 'name' => 'حساب البنك الرئيسي', 'type' => 'asset', 'is_active' => true]);

        $response = $this->post(route('vouchers.store'), [
            'type' => 'receipt',
            'amount' => 300.75,
            'payment_method' => 'bank_transfer',
            'voucher_date' => '2026-09-04',
            'items' => [
                [
                    'description' => 'بند أول',
                    'amount' => 100.25,
                    'account_id' => $account->id,
                ],
                [
                    'description' => 'بند ثان',
                    'amount' => 200.50,
                    'account_id' => $account->id,
                ],
            ],
        ]);

        $response->assertRedirectToRoute('vouchers.index');

        $voucher = Voucher::with(['items', 'journalEntry.lines'])->latest('id')->firstOrFail();
        $this->assertEquals(300.75, $voucher->amount);
        $this->assertEquals(300.75, $voucher->journalEntry->lines->where('debit', '>', 0)->sum('debit'));
        $this->assertEquals(300.75, $voucher->journalEntry->lines->where('credit', '>', 0)->sum('credit'));
    }

    public function test_vch01_cash_payment_ceiling_evaluated_on_final_items_total_in_store_and_update(): void
    {
        $account = Account::create(['code' => '5105', 'name' => 'مصروفات عمومية', 'type' => 'expense', 'is_active' => true]);
        Account::create(['code' => '1102', 'name' => 'الخزينة الرئيسية', 'type' => 'asset', 'is_active' => true]);

        // محاولة إنشاء سند صرف نقدي بمبلغ مدخل 50 ج.م وبنود تتجاوز السقف (150 ج.م)
        $respStoreFail = $this->post(route('vouchers.store'), [
            'type' => 'payment',
            'amount' => 50.00,
            'payment_method' => 'cash',
            'voucher_date' => '2026-09-04',
            'items' => [
                ['description' => 'بند 1', 'amount' => 75.00, 'account_id' => $account->id],
                ['description' => 'بند 2', 'amount' => 75.00, 'account_id' => $account->id],
            ],
        ]);
        $respStoreFail->assertSessionHasErrors('amount');

        // إنشاء سند صرف نقدي ضمن السقف (80 ج.م)
        $respStoreOk = $this->post(route('vouchers.store'), [
            'type' => 'payment',
            'amount' => 50.00,
            'payment_method' => 'cash',
            'voucher_date' => '2026-09-04',
            'items' => [
                ['description' => 'بند 1', 'amount' => 40.00, 'account_id' => $account->id],
                ['description' => 'بند 2', 'amount' => 40.00, 'account_id' => $account->id],
            ],
        ]);
        $respStoreOk->assertRedirectToRoute('vouchers.index');
        $voucher = Voucher::latest('id')->firstOrFail();
        $this->assertEquals(80.00, (float) $voucher->amount);

        // محاولة تعديل السند ببنود تتجاوز السقف (200 ج.م)
        $respUpdateFail = $this->put(route('vouchers.update', $voucher), [
            'voucher_number' => $voucher->voucher_number,
            'type' => 'payment',
            'amount' => 80.00,
            'payment_method' => 'cash',
            'voucher_date' => '2026-09-04',
            'items' => [
                ['description' => 'بند محدث 1', 'amount' => 100.00, 'account_id' => $account->id],
                ['description' => 'بند محدث 2', 'amount' => 100.00, 'account_id' => $account->id],
            ],
        ]);
        $respUpdateFail->assertSessionHasErrors('amount');
    }

    public function test_vch02_updating_voucher_without_items_reverses_and_updates_journal_entry_and_rejects_stripping_items(): void
    {
        $accounting = app(\App\Services\AccountingService::class);
        $revenue = Account::firstOrCreate(['code' => '4101'], ['name' => 'اشتراكات', 'type' => 'revenue', 'is_active' => true]);
        $cash = Account::firstOrCreate(['code' => '1102'], ['name' => 'الخزينة الرئيسية', 'type' => 'asset', 'is_active' => true]);

        // 1. إنشاء قيد أولي وسند مالي فردي بلا بنود
        $origEntry = $accounting->createJournalEntry(
            date: '2026-09-04',
            description: 'قيد سند قبض فردي',
            lines: [
                ['account_id' => $cash->id, 'debit' => 100.00, 'credit' => 0],
                ['account_id' => $revenue->id, 'debit' => 0, 'credit' => 100.00],
            ]
        );

        $voucher = Voucher::create([
            'voucher_number' => 'VCH-NO-ITEMS-01',
            'type' => 'receipt',
            'amount' => 100.00,
            'payment_method' => 'cash',
            'voucher_date' => '2026-09-04',
            'journal_entry_id' => $origEntry->id,
            'account_id' => $revenue->id,
        ]);

        // تعديل السند المالي وتغيير المبلغ إلى 250 ج.م بلا بنود
        $response = $this->put(route('vouchers.update', $voucher), [
            'voucher_number' => $voucher->voucher_number,
            'type' => 'receipt',
            'amount' => 250.00,
            'payment_method' => 'cash',
            'voucher_date' => '2026-09-04',
        ]);
        $response->assertRedirectToRoute('vouchers.show', $voucher);

        $voucher->refresh();
        $this->assertEquals(250.00, (float) $voucher->amount);
        $this->assertEquals('reversed', $origEntry->fresh()->status);

        $newEntry = $voucher->journalEntry;
        $this->assertNotNull($newEntry);
        $this->assertNotEquals($origEntry->id, $newEntry->id);
        $this->assertEquals(250.00, (float) $newEntry->lines->where('debit', '>', 0)->sum('debit'));
        $this->assertEquals(250.00, (float) $newEntry->lines->where('credit', '>', 0)->sum('credit'));

        // 2. فحص سند متعدد البنود: محاولة إرسال تحديث بلا بنود يجب أن تُرفض
        $voucher->items()->create([
            'account_id' => $revenue->id,
            'description' => 'بند مضاف',
            'amount' => 250.00,
        ]);

        $respStripItems = $this->put(route('vouchers.update', $voucher), [
            'voucher_number' => $voucher->voucher_number,
            'type' => 'receipt',
            'amount' => 300.00,
            'payment_method' => 'cash',
            'voucher_date' => '2026-09-04',
        ]);
        $respStripItems->assertSessionHasErrors('error');
    }

    public function test_vch04_vouchers_routes_are_gated_by_view_and_manage_permissions(): void
    {
        $unauthorized = User::factory()->create();

        $voucher = Voucher::create([
            'voucher_number' => 'VCH-GATE-TEST',
            'type' => 'receipt',
            'amount' => 100.00,
            'payment_method' => 'cash',
            'voucher_date' => '2026-09-04',
        ]);

        // مستخدم بلا أي صلاحية
        $this->actingAs($unauthorized)->get(route('vouchers.index'))->assertForbidden();
        $this->actingAs($unauthorized)->get(route('vouchers.create'))->assertForbidden();
        $this->actingAs($unauthorized)->get(route('vouchers.show', $voucher))->assertForbidden();
        $this->actingAs($unauthorized)->get(route('vouchers.print', $voucher))->assertForbidden();
        $this->actingAs($unauthorized)->post(route('vouchers.store'), [])->assertForbidden();

        // مستخدم بصلاحية العرض فقط
        $viewerRole = Role::create(['name' => 'role_viewer_' . uniqid(), 'display_name' => 'Viewer']);
        $viewPerm = Permission::firstOrCreate(['name' => 'vouchers.view'], ['display_name' => 'عرض السندات', 'group' => 'ledger']);
        $viewerRole->permissions()->sync([$viewPerm->id]);

        $viewer = User::factory()->create();
        $viewer->roles()->sync([$viewerRole->id]);

        $this->actingAs($viewer)->get(route('vouchers.index'))->assertOk();
        $this->actingAs($viewer)->get(route('vouchers.show', $voucher))->assertOk();
        $this->actingAs($viewer)->get(route('vouchers.print', $voucher))->assertOk();
        $this->actingAs($viewer)->get(route('vouchers.create'))->assertForbidden();

        // مستخدم بصلاحية الإدارة
        $managerRole = Role::create(['name' => 'role_mgr_' . uniqid(), 'display_name' => 'Manager']);
        $managePerm = Permission::firstOrCreate(['name' => 'vouchers.manage'], ['display_name' => 'إدارة السندات', 'group' => 'ledger']);
        $managerRole->permissions()->sync([$managePerm->id]);

        $manager = User::factory()->create();
        $manager->roles()->sync([$managerRole->id]);

        $this->actingAs($manager)->get(route('vouchers.create'))->assertOk();
    }

    public function test_vt01_voucher_types_resource_routes_only_expose_implemented_actions(): void
    {
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('voucher-types.create'));
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('voucher-types.show'));
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('voucher-types.edit'));
        $this->assertTrue(\Illuminate\Support\Facades\Route::has('voucher-types.index'));
        $this->assertTrue(\Illuminate\Support\Facades\Route::has('voucher-types.store'));
        $this->assertTrue(\Illuminate\Support\Facades\Route::has('voucher-types.update'));
        $this->assertTrue(\Illuminate\Support\Facades\Route::has('voucher-types.destroy'));
    }

    public function test_vt02_voucher_types_mutations_require_settings_rules_manage_permission(): void
    {
        $unauthorized = User::factory()->create();

        $vType = VoucherType::create([
            'name' => 'نوع سند تجريبي',
            'type' => 'receipt',
            'is_active' => true,
        ]);

        // غير المصرح
        $this->actingAs($unauthorized)->post(route('voucher-types.store'), ['name' => 'جديد', 'type' => 'receipt'])->assertForbidden();
        $this->actingAs($unauthorized)->put(route('voucher-types.update', $vType), ['name' => 'محدث', 'type' => 'receipt'])->assertForbidden();
        $this->actingAs($unauthorized)->delete(route('voucher-types.destroy', $vType))->assertForbidden();

        // مصرح بصلاحية settings.rules.manage
        $adminRole = Role::create(['name' => 'role_rules_' . uniqid(), 'display_name' => 'Rules Manager']);
        $rulesPerm = Permission::firstOrCreate(['name' => 'settings.rules.manage'], ['display_name' => 'إدارة القواعد', 'group' => 'settings']);
        $adminRole->permissions()->sync([$rulesPerm->id]);

        $admin = User::factory()->create();
        $admin->roles()->sync([$adminRole->id]);

        $respStore = $this->actingAs($admin)->post(route('voucher-types.store'), [
            'name' => 'نوع سند جديد معتمد',
            'type' => 'receipt',
        ]);
        $respStore->assertRedirectToRoute('voucher-types.index');
        $this->assertDatabaseHas('voucher_types', ['name' => 'نوع سند جديد معتمد']);
    }

    public function test_vch03_voucher_store_derives_type_from_voucher_type_and_blocks_inconsistency(): void
    {
        $role = Role::create(['name' => 'vouchers_manager_' . uniqid(), 'display_name' => 'مدير السندات']);
        $perm = Permission::firstOrCreate(['name' => 'vouchers.manage'], ['display_name' => 'إدارة السندات', 'group' => 'ledger']);
        $role->permissions()->sync([$perm->id]);

        $user = User::factory()->create();
        $user->roles()->sync([$role->id]);

        $receiptType = VoucherType::create([
            'name' => 'إيصال توريد اشتراكات نقدي',
            'type' => 'receipt',
            'is_active' => true,
        ]);

        // 1. اشتقاق النوع تلقائياً من voucher_type_id عند غياب حقل type
        $deriveResp = $this->actingAs($user)->post(route('vouchers.store'), [
            'voucher_type_id' => $receiptType->id,
            'amount' => 500.00,
            'payment_method' => 'cash',
            'voucher_date' => '2026-10-01',
            'notes' => 'سند قبض مشتق من النوع',
        ]);
        $deriveResp->assertRedirectToRoute('vouchers.index');

        $this->assertDatabaseHas('vouchers', [
            'voucher_type_id' => $receiptType->id,
            'type' => 'receipt',
            'amount' => 500.00,
        ]);

        // 2. إرسال نوع متعارض (payment مع نوع سند receipt) يُرفض بخطأ تحقق
        $conflictResp = $this->actingAs($user)->post(route('vouchers.store'), [
            'voucher_type_id' => $receiptType->id,
            'type' => 'payment',
            'amount' => 50.00,
            'payment_method' => 'cash',
            'voucher_date' => '2026-10-01',
            'notes' => 'سند متعارض',
        ]);
        $conflictResp->assertSessionHasErrors('type');
    }

    public function test_vch05_voucher_fails_without_silent_account_creation_when_treasury_account_missing(): void
    {
        $role = Role::create(['name' => 'vouchers_manager_' . uniqid(), 'display_name' => 'مدير السندات']);
        $perm = Permission::firstOrCreate(['name' => 'vouchers.manage'], ['display_name' => 'إدارة السندات', 'group' => 'ledger']);
        $role->permissions()->sync([$perm->id]);

        $user = User::factory()->create();
        $user->roles()->sync([$role->id]);

        // تأكد من عدم وجود حساب الخزينة 1102 أو أي حساب مرتبط بـ default_cash
        Account::where('code', '1102')->delete();
        $targetRevenue = Account::firstOrCreate(
            ['code' => '4101'],
            ['name' => 'إيرادات اشتراكات', 'type' => 'revenue', 'is_active' => true]
        );

        $initialAccountsCount = Account::count();

        // محاولة إنشاء سند قبض متعدد البنود نقدي بينما حساب الخزينة غير موجود في شجرة الحسابات
        $response = $this->actingAs($user)->post(route('vouchers.store'), [
            'type' => 'receipt',
            'amount' => 500,
            'payment_method' => 'cash',
            'voucher_date' => '2026-10-01',
            'notes' => 'اختبار منع الإنشاء الصامت',
            'items' => [
                [
                    'category' => 'subscription',
                    'description' => 'بند تجريبي',
                    'amount' => 500,
                    'account_id' => $targetRevenue->id,
                    'payment_method' => 'cash',
                ],
            ],
        ]);

        $response->assertSessionHasErrors('error');
        // التأكد من عدم إنشاء أي حساب جديد صامتاً في جدول accounts
        $this->assertEquals($initialAccountsCount, Account::count());
        $this->assertDatabaseMissing('accounts', ['code' => '1102']);
    }

    public function test_vt03_voucher_type_code_must_be_unique_on_store_and_update(): void
    {
        $role = Role::create(['name' => 'rules_admin_' . uniqid(), 'display_name' => 'مسؤول القواعد']);
        $perm = Permission::firstOrCreate(['name' => 'settings.rules.manage'], ['display_name' => 'إدارة القواعد', 'group' => 'settings']);
        $role->permissions()->sync([$perm->id]);

        $user = User::factory()->create();
        $user->roles()->sync([$role->id]);

        // 1. إنشاء نوع سند بكود فريد
        $respStore = $this->actingAs($user)->post(route('voucher-types.store'), [
            'name' => 'سند تحصيل خاص',
            'type' => 'receipt',
            'code' => 'VT-UNIQUE-01',
            'is_active' => true,
        ]);
        $respStore->assertRedirectToRoute('voucher-types.index');

        // 2. محاولة إنشاء نوع سند آخر بنفس الكود تُرفض بخطأ تحقق 422
        $respDuplicate = $this->actingAs($user)->post(route('voucher-types.store'), [
            'name' => 'سند مكرر الكود',
            'type' => 'receipt',
            'code' => 'VT-UNIQUE-01',
            'is_active' => true,
        ]);
        $respDuplicate->assertSessionHasErrors('code');

        // 3. إنشاء نوع ثان بكود مختلف
        $this->actingAs($user)->post(route('voucher-types.store'), [
            'name' => 'سند صرف مستقل',
            'type' => 'payment',
            'code' => 'VT-SECOND-02',
            'is_active' => true,
        ]);
        $secondType = VoucherType::where('code', 'VT-SECOND-02')->firstOrFail();

        // 4. محاولة تحديث النوع الثاني بكود النوع الأول تُرفض
        $respUpdateConflict = $this->actingAs($user)->put(route('voucher-types.update', $secondType), [
            'name' => 'سند صرف معدل',
            'type' => 'payment',
            'code' => 'VT-UNIQUE-01',
            'is_active' => true,
        ]);
        $respUpdateConflict->assertSessionHasErrors('code');

        // 5. تحديث النوع الثاني مع الاحتفاظ بنفس الكود ينجح
        $respUpdateSelf = $this->actingAs($user)->put(route('voucher-types.update', $secondType), [
            'name' => 'سند صرف محدث بنجاح',
            'type' => 'payment',
            'code' => 'VT-SECOND-02',
            'is_active' => true,
        ]);
        $respUpdateSelf->assertRedirectToRoute('voucher-types.index');
        $this->assertEquals('سند صرف محدث بنجاح', $secondType->fresh()->name);
    }
}
