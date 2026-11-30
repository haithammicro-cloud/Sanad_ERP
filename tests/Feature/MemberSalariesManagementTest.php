<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MemberSalariesManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Member $member;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::first() ?? $this->createSuperAdmin();
        $this->actingAs($this->user);

        $this->member = Member::create([
            'membership_number' => 'MEM-SAL-01',
            'national_id' => '29001017778899',
            'name' => 'عضو فحص سجل الأجور الوظيفية',
            'birth_date' => '1980-01-01',
            'join_date' => '2005-01-01',
            'basic_salary' => 4500.00,
            'status' => 'active',
        ]);
    }

    public function test_member_salaries_index_page_renders_successfully(): void
    {
        $salary = $this->member->salaries()->create([
            'basic_salary' => 4500.00,
            'effective_from' => '2024-07-01',
            'effective_date' => '2024-07-01',
            'salary_date' => '2024-07-01',
            'reason' => 'علاوة دورية يوليو 2024',
        ]);

        $response = $this->get(route('members.salaries.index', $this->member));
        $response->assertStatus(200);
        $response->assertSee('علاوة دورية يوليو 2024');
        $response->assertSee('4,500.00');
    }

    public function test_member_salary_can_be_updated_via_canonical_route(): void
    {
        $salary = $this->member->salaries()->create([
            'basic_salary' => 4500.00,
            'effective_from' => '2024-07-01',
            'effective_date' => '2024-07-01',
        ]);

        // تحديث عبر members.salaries.update
        $this->put(route('members.salaries.update', $salary->id), [
            'basic_salary' => 5200.00,
            'effective_from' => '2024-07-01',
            'reason' => 'تعديل الأجر الوظيفي',
        ])->assertRedirect();

        $this->assertDatabaseHas('member_salaries', [
            'id' => $salary->id,
            'basic_salary' => 5200.00,
            'reason' => 'تعديل الأجر الوظيفي',
        ]);
    }

    public function test_member_salary_can_be_deleted_via_canonical_route(): void
    {
        $salary1 = $this->member->salaries()->create([
            'basic_salary' => 4000.00,
            'effective_from' => '2023-01-01',
        ]);

        // حذف عبر members.salaries.destroy
        $this->delete(route('members.salaries.destroy', $salary1->id))
            ->assertRedirect(route('members.salaries.index', $this->member->id));

        $this->assertDatabaseMissing('member_salaries', ['id' => $salary1->id]);
    }

    public function test_member_salary_can_be_stored_with_redirect_to_member_statement(): void
    {
        $redirectTarget = route('members.statement', $this->member->id).'#tab-salaries';

        $response = $this->post(route('members.salaries.store', $this->member->id), [
            'basic_salary' => 6200.00,
            'effective_from' => '2025-01-01',
            'reason' => 'علاوة استثنائية من شاشة العضو',
            'redirect_to' => $redirectTarget,
        ]);

        $response->assertRedirect($redirectTarget);

        $this->assertDatabaseHas('member_salaries', [
            'member_id' => $this->member->id,
            'basic_salary' => 6200.00,
            'reason' => 'علاوة استثنائية من شاشة العضو',
        ]);

        // التحقق من تحديث أجر العضو التلقائي
        $this->assertEquals(6200.00, (float) $this->member->fresh()->basic_salary);
    }

    public function test_member_salary_can_be_updated_with_redirect_to_member_statement(): void
    {
        $salary = $this->member->salaries()->create([
            'basic_salary' => 4500.00,
            'effective_from' => '2024-01-01',
        ]);

        $redirectTarget = route('members.statement', $this->member->id).'#tab-salaries';

        $response = $this->put(route('members.salaries.update', $salary->id), [
            'basic_salary' => 5800.00,
            'effective_from' => '2024-01-01',
            'reason' => 'تعديل الأجر مباشرة من بيان العضو',
            'redirect_to' => $redirectTarget,
        ]);

        $response->assertRedirect($redirectTarget);

        $this->assertDatabaseHas('member_salaries', [
            'id' => $salary->id,
            'basic_salary' => 5800.00,
            'reason' => 'تعديل الأجر مباشرة من بيان العضو',
        ]);

        $this->assertEquals(5800.00, (float) $this->member->fresh()->basic_salary);
    }

    public function test_member_salary_can_be_deleted_with_redirect_to_member_statement(): void
    {
        $salary1 = $this->member->salaries()->create([
            'basic_salary' => 4000.00,
            'effective_from' => '2023-01-01',
        ]);

        $salary2 = $this->member->salaries()->create([
            'basic_salary' => 5000.00,
            'effective_from' => '2024-01-01',
        ]);

        $redirectTarget = route('members.statement', $this->member->id).'#tab-salaries';

        $response = $this->delete(route('members.salaries.destroy', $salary2->id), [
            'redirect_to' => $redirectTarget,
        ]);

        $response->assertRedirect($redirectTarget);
        $this->assertDatabaseMissing('member_salaries', ['id' => $salary2->id]);

        // يجب أن يعود أجر العضو لأحدث أجر متبقي (4000.00)
        $this->assertEquals(4000.00, (float) $this->member->fresh()->basic_salary);
    }

    public function test_member_statement_renders_tabs_and_direct_salary_actions(): void
    {
        $salary = $this->member->salaries()->create([
            'basic_salary' => 4800.00,
            'effective_from' => '2024-07-01',
            'reason' => 'علاوة تجريبية للبيان',
        ]);

        $response = $this->get(route('members.statement', $this->member->id));

        $response->assertStatus(200);
        // التحقق من وجود شريط التبويبات المحسن والمميز
        $response->assertSee('statement-tabs-wrapper', false);
        $response->assertSee('custom-statement-nav', false);
        $response->assertSee('أقسام وملفات بيان العضو', false);
        $response->assertSee('id="tab-salaries"', false);
        $response->assertSee('id="addSalaryModal"', false);
        // التحقق من وجود أزرار التعديل والحذف المباشرة في جدول الأجور
        $response->assertSee('editSalaryModal_'.$salary->id, false);
        $response->assertSee('تعديل الأجر الوظيفي المسجل', false);
        $response->assertSee(route('members.salaries.destroy', $salary->id), false);
    }
}
