<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Entity;
use App\Models\JobTitle;
use App\Models\Member;
use App\Models\ReportSignature;
use App\Models\Section;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MemberCardAndAnnualReportPrintTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_card_statement_and_show_have_edit_capabilities_and_redirect_back(): void
    {
        $admin = $this->createSuperAdmin();
        $this->actingAs($admin);

        $entity = Entity::create(['name' => 'الهيئة العامة للطرق والكباري', 'type' => 'internal']);
        $department = Department::create(['name' => 'الإدارة المركزية للشئون المالية', 'entity_id' => $entity->id]);
        $section = Section::create(['name' => 'قسم الاشتراكات', 'department_id' => $department->id]);
        $jobTitle = JobTitle::create(['name' => 'محاسب أول']);

        $member = Member::create([
            'national_id' => '26611052300115',
            'name' => 'عبدالناصر محمود نصار',
            'employee_id' => '7011501',
            'entity_id' => $entity->id,
            'department_id' => $department->id,
            'hiring_date' => '1998-01-25',
            'join_date' => '1998-03-01',
            'birth_date' => '1966-11-05',
            'basic_salary' => 3283.57,
        ]);

        $statementRes = $this->get(route('members.statement', $member->id));
        $statementRes->assertOk();
        $statementRes->assertSee('editMemberProfileModal');
        $statementRes->assertSee('تعديل البيانات');

        $showRes = $this->get(route('members.show', $member->id));
        $showRes->assertOk();
        $showRes->assertSee('تعديل بيانات العضو');

        $redirectUrl = route('members.statement', $member->id);

        $updateRes = $this->put(route('members.update', $member->id), [
            'national_id' => '26611052300115',
            'name' => 'عبدالناصر محمود عبدالحميد نصار',
            'employee_id' => '7011509',
            'entity_id' => $entity->id,
            'department_id' => $department->id,
            'section_id' => $section->id,
            'job_title_id' => $jobTitle->id,
            'hiring_date' => '1998-01-25',
            'join_date' => '1998-03-01',
            'notes' => 'تم التحديث من داخل بطاقة العضو',
            'redirect_to' => $redirectUrl,
        ]);

        $updateRes->assertRedirect($redirectUrl);
        $updateRes->assertSessionHas('success');

        $member->refresh();
        $this->assertSame('عبدالناصر محمود عبدالحميد نصار', $member->name);
        $this->assertSame('7011509', $member->employee_id);
        $this->assertSame($section->id, $member->section_id);
        $this->assertSame($jobTitle->id, $member->job_title_id);
        $this->assertSame('تم التحديث من داخل بطاقة العضو', $member->notes);
    }

    public function test_annual_subscriptions_report_renders_compact_single_page_with_contained_signatures(): void
    {
        $admin = $this->createSuperAdmin();
        $this->actingAs($admin);

        $member = Member::create([
            'national_id' => '26611052300115',
            'name' => 'عضو مؤسس 1994',
            'employee_id' => '1994001',
            'hiring_date' => '1994-01-01',
            'join_date' => '1994-06-01',
            'birth_date' => '1966-11-05',
            'basic_salary' => 3000,
            'is_founder' => true,
        ]);

        ReportSignature::create([
            'department' => ReportSignature::DEPARTMENT_SUBSCRIPTIONS,
            'role' => 'مدير عام الشئون المالية والاشتراكات',
            'title' => 'المحاسب',
            'name' => 'أحمد محمد عبد الرحمن',
            'sort_order' => 1,
        ]);

        ReportSignature::create([
            'department' => ReportSignature::DEPARTMENT_SUBSCRIPTIONS,
            'role' => 'رئيس مجلس إدارة الصندوق',
            'title' => 'المهندس',
            'name' => 'خالد محمود إبراهيم',
            'sort_order' => 2,
        ]);

        $response = $this->get(route('members.reports.annual_subscriptions', ['id' => $member->id, 'full_archive' => 1]));
        $response->assertOk();
        $response->assertSee('print-signatures-table');
        $response->assertSee('word-break: break-word');
        $response->assertSee('مدير عام الشئون المالية والاشتراكات');
        $response->assertSee('1994');
        $response->assertDontSee('التوقيع: .....................');
    }
}
