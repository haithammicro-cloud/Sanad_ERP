<?php

namespace Tests\Feature;

use App\Services\SequenceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SequenceServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_sequence_service_generates_atomic_sequential_voucher_numbers(): void
    {
        $sequenceService = app(SequenceService::class);

        $v1 = $sequenceService->nextVoucherNumber('receipt', '2026-10-13');
        $v2 = $sequenceService->nextVoucherNumber('receipt', '2026-10-13');
        $v3 = $sequenceService->nextVoucherNumber('payment', '2026-10-13');

        $this->assertSame('REC-20261013-0001', $v1);
        $this->assertSame('REC-20261013-0002', $v2);
        $this->assertSame('PAY-20261013-0001', $v3);
    }

    public function test_sequence_service_generates_sequential_loan_memo_serials(): void
    {
        $sequenceService = app(SequenceService::class);

        $m1 = $sequenceService->nextLoanMemoSerial('2026-10-13');
        $m2 = $sequenceService->nextLoanMemoSerial('2026-10-13');

        $this->assertSame('2026-10-001', $m1);
        $this->assertSame('2026-10-002', $m2);
    }

    public function test_sequence_service_handles_yearly_reset(): void
    {
        $sequenceService = app(SequenceService::class);

        $s1 = $sequenceService->nextSequence('audit_batch', 'BAT-', 2026);
        $s2 = $sequenceService->nextSequence('audit_batch', 'BAT-', 2026);
        $s3 = $sequenceService->nextSequence('audit_batch', 'BAT-', 2027);

        $this->assertSame('BAT-2026-0001', $s1);
        $this->assertSame('BAT-2026-0002', $s2);
        $this->assertSame('BAT-2027-0001', $s3); // تصفير العداد للسنة المالية الجديدة
    }

    public function test_sequence_service_standardized_modules_sequences(): void
    {
        $sequenceService = app(SequenceService::class);

        // 1. Membership claims
        $c1 = $sequenceService->nextSequence('membership_claims', 'CLM-', 2026, 4);
        $c2 = $sequenceService->nextSequence('membership_claims', 'CLM-', 2026, 4);
        $this->assertSame('CLM-2026-0001', $c1);
        $this->assertSame('CLM-2026-0002', $c2);

        // 2. Member unpaid leaves
        $l1 = $sequenceService->nextSequence('member_unpaid_leaves', 'UL-', 2026, 4);
        $l2 = $sequenceService->nextSequence('member_unpaid_leaves', 'UL-', 2026, 4);
        $this->assertSame('UL-2026-0001', $l1);
        $this->assertSame('UL-2026-0002', $l2);

        // 3. Bank checkbooks
        $b1 = $sequenceService->nextSequence('bank_checkbooks_5', 'BK-5-', null, 3);
        $b2 = $sequenceService->nextSequence('bank_checkbooks_5', 'BK-5-', null, 3);
        $this->assertSame('BK-5-001', $b1);
        $this->assertSame('BK-5-002', $b2);

        // 4. Bank statements
        $st1 = $sequenceService->nextSequence('bank_statements_2', 'STMT-2-20261019-', null, 3);
        $st2 = $sequenceService->nextSequence('bank_statements_2', 'STMT-2-20261019-', null, 3);
        $this->assertSame('STMT-2-20261019-001', $st1);
        $this->assertSame('STMT-2-20261019-002', $st2);
    }
}
