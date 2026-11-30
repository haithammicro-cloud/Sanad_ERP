<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\MemberUnpaidLeave;
use App\Services\MemberHistoricalMatrixService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class MemberMatrixLeaveIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected Member $member;

    protected function setUp(): void
    {
        parent::setUp();

        $this->member = Member::create([
            'membership_number' => 'MEM-8801',
            'national_id' => '28001011234567',
            'name' => 'عضو اختبار الإجازات والمصفوفة',
            'birth_date' => '1980-01-01',
            'join_date' => '2010-01-01',
            'basic_salary' => 6000,
            'status' => 'active',
        ]);
    }

    public function test_unpaid_leave_is_integrated_in_32_year_matrix_heatmap(): void
    {
        $matrixService = app(MemberHistoricalMatrixService::class);

        // 1. تسجيل إجازة بدون مرتب غير مسددة لشهور (يناير، فبراير، مارس 2025)
        $leave = MemberUnpaidLeave::create([
            'member_id' => $this->member->id,
            'request_number' => 'LV-2025-001',
            'leave_type' => 'إجازة خاصة لرعاية طفل',
            'start_date' => '2025-01-01',
            'end_date' => '2025-03-31',
            'months_count' => 3,
            'basic_salary' => 6000,
            'contribution_percentage' => 10.0,
            'monthly_subscription_amount' => 600,
            'total_required_amount' => 1800,
            'paid_amount' => 0,
            'remaining_amount' => 1800,
            'payment_status' => 'unpaid',
        ]);

        $matrix = $matrixService->getMemberMatrix($this->member, true);

        // التحقق من أن شهور الإجازة تظهر كإجازة مستحقة السداد بدلاً من اشتراك مفقود عشوائي
        $jan2025 = $matrix['heatmapMatrix'][2025][1];
        $this->assertSame('unpaid_leave_pending', $jan2025['status']);
        $this->assertFalse($jan2025['is_paid']);
        $this->assertStringContainsString('إجازة بدون مرتب', $jan2025['label']);

        // 2. تحديث حالة الإجازة إلى مسددة بالكامل
        $leave->update([
            'payment_status' => 'paid',
            'paid_amount' => 1800,
            'remaining_amount' => 0,
        ]);

        $matrixPaid = $matrixService->getMemberMatrix($this->member, true);

        $jan2025Paid = $matrixPaid['heatmapMatrix'][2025][1];
        $this->assertSame('unpaid_leave_paid', $jan2025Paid['status']);
        $this->assertTrue($jan2025Paid['is_paid']);
        $this->assertStringContainsString('مسددة بالكامل', $jan2025Paid['label']);
    }

    public function test_matrix_caching_and_invalidation(): void
    {
        $matrixService = app(MemberHistoricalMatrixService::class);

        $m1 = $matrixService->getMemberMatrix($this->member);
        $this->assertNotEmpty($m1);

        $cacheKey = "member_matrix_{$this->member->id}_".($this->member->updated_at?->timestamp ?? 0);
        $this->assertTrue(Cache::has($cacheKey));

        // مسح الكاش
        MemberHistoricalMatrixService::clearMemberCache($this->member);
        $this->assertFalse(Cache::has($cacheKey));
    }
}
