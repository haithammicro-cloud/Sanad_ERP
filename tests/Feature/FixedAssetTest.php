<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\FinancialPeriod;
use App\Models\FixedAsset;
use App\Models\FixedAssetDepreciation;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FixedAssetTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
        $role = Role::firstOrCreate(['name' => 'super_admin'], [
            'display_name' => 'مدير النظام',
        ]);
        $this->admin->roles()->attach($role->id);
        $this->actingAs($this->admin);

        FinancialPeriod::create([
            'year' => 2022,
            'starts_at' => '2022-01-01',
            'ends_at' => '2022-12-31',
            'status' => 'open',
        ]);

        FinancialPeriod::create([
            'year' => 2026,
            'starts_at' => '2026-01-01',
            'ends_at' => '2026-12-31',
            'status' => 'open',
        ]);

        Account::firstOrCreate(['code' => '1205'], ['name' => 'استثمارات مالية وأصول أخرى', 'type' => 'asset', 'is_active' => true]);
        Account::firstOrCreate(['code' => '5105'], ['name' => 'مصروفات إدارية وعمومية', 'type' => 'expense', 'is_active' => true]);
    }

    public function test_fixed_asset_creation_and_straight_line_historical_schedule(): void
    {
        $response = $this->post(route('fixed-assets.store'), [
            'asset_code' => 'AST-PC-2022',
            'name' => 'أجهزة حاسب آلي الصندوق (Dell Core i7)',
            'category' => 'computers',
            'purchase_date' => '2022-01-01',
            'purchase_cost' => 40000.00,
            'depreciation_rate' => 25.00,
            'salvage_value' => 1.00,
            'location' => 'مقر الصندوق - الحسابات',
            'custodian' => 'أحمد بدوي',
            'serial_number' => 'SN-DELL-9988',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('fixed_assets', [
            'asset_code' => 'AST-PC-2022',
            'purchase_cost' => 40000.00,
            'depreciation_rate' => 25.00,
        ]);

        $asset = FixedAsset::where('asset_code', 'AST-PC-2022')->firstOrFail();

        // فحص سجلات الإهلاك التاريخية سنة بسنة
        $dep2022 = FixedAssetDepreciation::where('fixed_asset_id', $asset->id)->where('financial_year', 2022)->first();
        $this->assertNotNull($dep2022);
        $this->assertEquals(40000.00, (float) $dep2022->opening_book_value);
        $this->assertEquals(10000.00, (float) $dep2022->depreciation_amount);
        $this->assertEquals(10000.00, (float) $dep2022->accumulated_depreciation);
        $this->assertEquals(30000.00, (float) $dep2022->ending_book_value);

        $dep2023 = FixedAssetDepreciation::where('fixed_asset_id', $asset->id)->where('financial_year', 2023)->first();
        $this->assertNotNull($dep2023);
        $this->assertEquals(30000.00, (float) $dep2023->opening_book_value);
        $this->assertEquals(10000.00, (float) $dep2023->depreciation_amount);
        $this->assertEquals(20000.00, (float) $dep2023->ending_book_value);

        $dep2024 = FixedAssetDepreciation::where('fixed_asset_id', $asset->id)->where('financial_year', 2024)->first();
        $this->assertNotNull($dep2024);
        $this->assertEquals(20000.00, (float) $dep2024->opening_book_value);
        $this->assertEquals(10000.00, (float) $dep2024->depreciation_amount);
        $this->assertEquals(10000.00, (float) $dep2024->ending_book_value);

        // سنة 2025: السنة الرابعة، يجب أن يحتفظ بـ 1.00 ج.م كقيمة تذكارية
        $dep2025 = FixedAssetDepreciation::where('fixed_asset_id', $asset->id)->where('financial_year', 2025)->first();
        $this->assertNotNull($dep2025);
        $this->assertEquals(10000.00, (float) $dep2025->opening_book_value);
        $this->assertEquals(9999.00, (float) $dep2025->depreciation_amount);
        $this->assertEquals(1.00, (float) $dep2025->ending_book_value);

        // سنة 2026: الأصل مهلك بالكامل وقيمته الدفترية 1.00 ج.م
        $dep2026 = FixedAssetDepreciation::where('fixed_asset_id', $asset->id)->where('financial_year', 2026)->first();
        $this->assertNotNull($dep2026);
        $this->assertEquals(0.00, (float) $dep2026->depreciation_amount);
        $this->assertEquals(1.00, (float) $dep2026->ending_book_value);
        $this->assertEquals(39999.00, (float) $dep2026->accumulated_depreciation);

        // فحص وصول حالة الأصل إلى مهلك دفترياً
        $asset->refresh();
        $this->assertEquals('fully_depreciated', $asset->status);
    }

    public function test_post_annual_depreciation_creates_balanced_journal_entry(): void
    {
        $asset = FixedAsset::create([
            'asset_code' => 'AST-SRV-2022',
            'name' => 'خادم شبكة الصندوق الرئيسي',
            'category' => 'computers',
            'purchase_date' => '2022-01-01',
            'purchase_cost' => 50000.00,
            'depreciation_rate' => 20.00,
            'salvage_value' => 1.00,
            'status' => 'in_service',
        ]);

        app(\App\Services\FixedAssetService::class)->syncDepreciationSchedule($asset);

        // ترحيل قيد إهلاك سنة 2022
        $responsePost = $this->post(route('fixed-assets.post-depreciation'), [
            'year' => 2022,
            'fixed_asset_id' => $asset->id,
        ]);

        $responsePost->assertRedirect();
        $responsePost->assertSessionHas('success');

        $dep2022 = FixedAssetDepreciation::where('fixed_asset_id', $asset->id)->where('financial_year', 2022)->first();
        $this->assertTrue($dep2022->is_posted);
        $this->assertNotNull($dep2022->journal_entry_id);

        $entry = \App\Models\JournalEntry::with('lines')->find($dep2022->journal_entry_id);
        $this->assertNotNull($entry);
        $this->assertEquals(10000.00, (float) $entry->lines->sum('debit'));
        $this->assertEquals(10000.00, (float) $entry->lines->sum('credit'));
    }

    public function test_print_views_render_successfully(): void
    {
        $asset = FixedAsset::create([
            'asset_code' => 'AST-PRN-01',
            'name' => 'طابعة HP ليزر شبكية',
            'category' => 'printers',
            'purchase_date' => '2023-06-01',
            'purchase_cost' => 15000.00,
            'depreciation_rate' => 20.00,
            'salvage_value' => 1.00,
            'status' => 'in_service',
        ]);

        $resShow = $this->get(route('fixed-assets.show', $asset->id));
        $resShow->assertOk();
        $resShow->assertSee('طابعة HP ليزر شبكية');

        $resPrint = $this->get(route('fixed-assets.print', $asset->id));
        $resPrint->assertOk();
        $resPrint->assertSee('بطاقة أصل ثابت وسجل الإهلاك التاريخي');

        $resRegister = $this->get(route('fixed-assets.print-register'));
        $resRegister->assertOk();
        $resRegister->assertSee('السجل الشامل لحصر الأصول الثابتة ومجمع إهلاكها');
    }

    public function test_multiple_assets_creation_with_auto_code_and_save_and_add_another(): void
    {
        // 1. إضافة الأصل الأول بدون كتابة كود (توليد تلقائي)
        $res1 = $this->post(route('fixed-assets.store'), [
            'name' => 'جهاز حاسب آلي 1',
            'category' => 'computers',
            'purchase_date' => '2023-01-01',
            'purchase_cost' => 20000.00,
            'depreciation_rate' => 25.00,
            'salvage_value' => 1.00,
            'save_and_add_another' => '1',
        ]);

        $res1->assertRedirect(route('fixed-assets.index'));
        $res1->assertSessionHas('open_create_modal', true);
        $this->assertDatabaseHas('fixed_assets', [
            'asset_code' => 'AST-COMP-001',
            'name' => 'جهاز حاسب آلي 1',
        ]);

        // 2. إضافة أصل ثانٍ مباشرة مع وجود الأصل الأول (بدون حذفه)
        $res2 = $this->post(route('fixed-assets.store'), [
            'name' => 'طابعة ليزر HP',
            'category' => 'printers',
            'purchase_date' => '2024-01-01',
            'purchase_cost' => 12000.00,
            'depreciation_rate' => 20.00,
            'salvage_value' => 1.00,
            'save_and_add_another' => '1',
        ]);

        $res2->assertRedirect(route('fixed-assets.index'));
        $this->assertDatabaseHas('fixed_assets', [
            'asset_code' => 'AST-PRN-001',
            'name' => 'طابعة ليزر HP',
        ]);

        // 3. إضافة أصل ثالث بحاسب آلي آخر والتأكد من التسلسل AST-COMP-002
        $res3 = $this->post(route('fixed-assets.store'), [
            'name' => 'جهاز حاسب آلي 2',
            'category' => 'computers',
            'purchase_date' => '2024-05-01',
            'purchase_cost' => 30000.00,
            'depreciation_rate' => 25.00,
            'salvage_value' => 1.00,
        ]);

        $res3->assertRedirect();
        $this->assertDatabaseHas('fixed_assets', [
            'asset_code' => 'AST-COMP-002',
            'name' => 'جهاز حاسب آلي 2',
        ]);

        // التأكد من وجود 3 أصول مسجلة معاً في قاعدة البيانات
        $this->assertEquals(3, FixedAsset::count());
    }
}
