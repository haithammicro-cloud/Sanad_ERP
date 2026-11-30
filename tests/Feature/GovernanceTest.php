<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\FinancialPeriod;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GovernanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_closed_financial_period_rejects_new_voucher(): void
    {
        FinancialPeriod::create([
            'year' => 2026,
            'starts_at' => '2026-01-01',
            'ends_at' => '2026-12-31',
            'status' => 'closed',
        ]);

        $this->post(route('vouchers.store'), [
            'type' => 'receipt',
            'amount' => 100,
            'payment_method' => 'cash',
            'voucher_date' => '2026-09-05',
        ])->assertSessionHasErrors('date');

        $this->assertDatabaseMissing('vouchers', ['amount' => 100]);
        $this->assertDatabaseHas('audit_logs', ['route_name' => 'vouchers.store']);
    }

    public function test_successful_write_is_recorded_and_annual_report_renders(): void
    {
        $this->post(route('vouchers.store'), [
            'type' => 'receipt',
            'amount' => 100,
            'payment_method' => 'cash',
            'voucher_date' => '2026-09-05',
        ])->assertRedirectToRoute('vouchers.index');

        $this->assertSame(1, AuditLog::where('route_name', 'vouchers.store')->count());
        $this->get(route('reports.annual', ['year' => 2026]))->assertOk();
    }
}
