<?php

namespace Tests\Feature;

use App\Models\MeetingMinute;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MeetingMinuteQuorumGovernanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_hrm02_minute_without_counts_is_not_marked_as_quorum_met(): void
    {
        $response = $this->post(route('meeting-minutes.store'), [
            'meeting_type' => 'board',
            'session_number' => 'الجلسة رقم 123 بدون أعداد',
            'meeting_date' => '2026-10-25',
            'decisions' => 'قرارات بدون أعداد حضور',
            'status' => 'draft',
            // total_members_count and attendees_count are omitted
        ]);

        $minute = MeetingMinute::first();
        $this->assertNotNull($minute);
        $this->assertFalse((bool) $minute->quorum_met, 'Meeting minute without attendance counts must not be marked as quorum met.');
    }

    public function test_hrm02_minute_with_counts_correctly_evaluates_quorum(): void
    {
        $response = $this->post(route('meeting-minutes.store'), [
            'meeting_type' => 'board',
            'session_number' => 'جلسة مجلس إدارة مكتملة',
            'meeting_date' => '2026-10-25',
            'total_members_count' => 7,
            'attendees_count' => 5, // 5 > 3.5 -> quorum met
            'decisions' => 'قرارات نظامية',
            'status' => 'approved',
        ]);

        $minute = MeetingMinute::where('session_number', 'جلسة مجلس إدارة مكتملة')->first();
        $this->assertNotNull($minute);
        $this->assertTrue((bool) $minute->quorum_met);
    }
}
