<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\MonthlySubscription;
use App\Models\SubscriptionDetail;
use App\Models\SubscriptionType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MemberStatementClassificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_hrm05_item_name_with_digit_5_is_not_falsely_classified_as_variable_subscription(): void
    {
        $member = Member::create([
            'employee_id' => 'EMP-TEST-55',
            'name' => 'عضو فحص تصنيف الاشتراكات',
            'national_id' => '28505051234567',
            'birth_date' => '1985-05-05',
            'join_date' => '2010-01-01',
            'basic_salary' => 5000,
        ]);

        $fixedType = SubscriptionType::create(['name' => 'الاشتراكات الثابتة']);
        $variableType = SubscriptionType::create(['name' => 'الاشتراكات المتغيرة']);

        // بند اشتراك ثابت يحوي الرقم 5 في اسمه (مثل سنة 2015 أو دفعة 5)
        $fixedDetailWith5 = SubscriptionDetail::create([
            'subscription_type_id' => $fixedType->id,
            'name' => 'اشتراك أساسي دفعة 5 لعام 2015',
        ]);

        // بند متغير صريح
        $varDetail = SubscriptionDetail::create([
            'subscription_type_id' => $variableType->id,
            'name' => 'اشتراك حوافز 5%',
        ]);

        // اشتراك ثابت 1000 ج.م
        MonthlySubscription::create([
            'member_id' => $member->id,
            'subscription_type_id' => $fixedType->id,
            'subscription_detail_id' => $fixedDetailWith5->id,
            'year' => 2026,
            'month' => 1,
            'basic_salary' => 5000.00,
            'deduction_percentage' => 10.00,
            'subscription_amount' => 1000.00,
            'is_paid' => true,
        ]);

        // اشتراك متغير 250 ج.م
        MonthlySubscription::create([
            'member_id' => $member->id,
            'subscription_type_id' => $variableType->id,
            'subscription_detail_id' => $varDetail->id,
            'year' => 2026,
            'month' => 1,
            'basic_salary' => 5000.00,
            'deduction_percentage' => 5.00,
            'subscription_amount' => 250.00,
            'is_paid' => true,
        ]);

        $response = $this->get(route('members.statement', $member->id));
        $response->assertOk();

        // فحص المتغيرات الممررة إلى الواجهة
        $response->assertViewHas('fixedContributions', 1000.00);
        $response->assertViewHas('variableContributions', 250.00);
        $response->assertViewHas('totalPaidContributions', 1250.00);
    }
}
