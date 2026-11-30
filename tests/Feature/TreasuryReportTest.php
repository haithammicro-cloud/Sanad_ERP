<?php

namespace Tests\Feature;

use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TreasuryReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_treasury_report_calculates_receipts_payments_and_net_movement(): void
    {
        Voucher::create([
            'voucher_number' => 'REC-20260904-0001',
            'type' => 'receipt',
            'amount' => 1000,
            'payment_method' => 'cash',
            'voucher_date' => '2026-09-04',
        ]);
        Voucher::create([
            'voucher_number' => 'PAY-20260904-0002',
            'type' => 'payment',
            'amount' => 250,
            'payment_method' => 'bank_transfer',
            'voucher_date' => '2026-09-04',
        ]);

        $response = $this->get(route('reports.treasury', [
            'from' => '2026-09-01',
            'to' => '2026-09-30',
        ]));

        $response->assertOk()
            ->assertViewHas('totalReceipts', 1000.0)
            ->assertViewHas('totalPayments', 250.0);
    }

    public function test_trs01_treasury_report_sort_direction_is_whitelisted_and_prevents_sql_injection(): void
    {
        $user = \App\Models\User::first() ?? \App\Models\User::factory()->create();

        $v1 = Voucher::create([
            'voucher_number' => 'REC-20260901-0001',
            'type' => 'receipt',
            'amount' => 100,
            'payment_method' => 'cash',
            'voucher_date' => '2026-09-01',
        ]);

        $v2 = Voucher::create([
            'voucher_number' => 'REC-20260905-0002',
            'type' => 'receipt',
            'amount' => 200,
            'payment_method' => 'cash',
            'voucher_date' => '2026-09-05',
        ]);

        // 1. sort=asc
        $respAsc = $this->actingAs($user)->get(route('reports.treasury', [
            'from' => '2026-09-01',
            'to' => '2026-09-30',
            'sort' => 'asc',
        ]));
        $respAsc->assertOk();
        $vouchersAsc = $respAsc->viewData('vouchers');
        $this->assertEquals($v1->id, $vouchersAsc->first()->id);
        $this->assertEquals($v2->id, $vouchersAsc->last()->id);

        // 2. sort=desc
        $respDesc = $this->actingAs($user)->get(route('reports.treasury', [
            'from' => '2026-09-01',
            'to' => '2026-09-30',
            'sort' => 'desc',
        ]));
        $respDesc->assertOk();
        $vouchersDesc = $respDesc->viewData('vouchers');
        $this->assertEquals($v2->id, $vouchersDesc->first()->id);
        $this->assertEquals($v1->id, $vouchersDesc->last()->id);

        // 3. sort with SQL injection attempt falls back safely to desc
        $respInjected = $this->actingAs($user)->get(route('reports.treasury', [
            'from' => '2026-09-01',
            'to' => '2026-09-30',
            'sort' => "desc; select * from users --",
        ]));
        $respInjected->assertOk();
        $vouchersInjected = $respInjected->viewData('vouchers');
        $this->assertEquals($v2->id, $vouchersInjected->first()->id);
    }

    public function test_trs03_treasury_report_distinguishes_gross_and_net_and_highlights_offset_vouchers(): void
    {
        $user = \App\Models\User::first() ?? \App\Models\User::factory()->create();

        // 1. سند قبض أصلي
        $origVoucher = Voucher::create([
            'voucher_number' => 'REC-20261001-0001',
            'type' => 'receipt',
            'amount' => 500.00,
            'payment_method' => 'cash',
            'voucher_date' => '2026-10-05',
            'notes' => 'سند تحصيل اشتراك أصلي',
        ]);

        // 2. سند صرف عكسي مقاصّ لتسوية الإلغاء
        $cancelVoucher = Voucher::create([
            'voucher_number' => 'PAY-20261001-0002',
            'type' => 'payment',
            'amount' => 500.00,
            'payment_method' => 'cash',
            'voucher_date' => '2026-10-06',
            'notes' => 'سند صرف عكسي لتسوية إلغاء سداد اشتراك (سند التحصيل الأصلي رقم: REC-20261001-0001)',
        ]);

        // وسم السند الأصلي
        $origVoucher->update([
            'notes' => 'سند ملغى - تم إلغاء سداد الاشتراك بالسند العكسي رقم PAY-20261001-0002',
        ]);

        // 3. طلب تقرير الخزينة
        $response = $this->actingAs($user)->get(route('reports.treasury', [
            'from' => '2026-10-01',
            'to' => '2026-10-31',
        ]));

        $response->assertOk();
        // الحفاظ على الأرقام الإجمالية
        $response->assertViewHas('totalReceipts', 500.00);
        $response->assertViewHas('totalPayments', 500.00);
        // تصفير الصافي بعد حركة المقاصة
        $response->assertViewHas('netCashMovement', 0.00);
        $response->assertViewHas('cancelledVouchersCount', 2);
        $response->assertViewHas('cancelledAmount', 1000.00);

        // التحقق من تمييز السندات بصرياً في الواجهة
        $response->assertSee('عكسي / مقاصة');
        $response->assertSee('صافي حركة السيولة (بعد الإلغاء)');

        // 4. طلب التقرير بدون تواريخ يؤكد وسم الفترة الافتراضية
        $defaultResp = $this->actingAs($user)->get(route('reports.treasury'));
        $defaultResp->assertOk();
        $this->assertTrue($defaultResp->viewData('isDefaultPeriod'));
        $defaultResp->assertSee('نافذة افتراضية');
    }
}
