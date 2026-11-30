<?php

namespace Tests\Feature;

use App\Enums\ClaimStatus;
use App\Models\AuditLog;
use App\Models\BenefitClaim;
use App\Models\BenefitMemo;
use App\Models\DisbursementLetterTemplate;
use App\Models\Member;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BenefitMemoWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function createMember(string $code, string $nid, string $name): Member
    {
        return Member::create([
            'membership_number' => $code,
            'national_id' => $nid,
            'name' => $name,
            'birth_date' => '1965-05-01',
            'join_date' => '1995-01-01',
            'basic_salary' => 4500,
            'status' => 'active',
        ]);
    }

    private function createClaim(Member $member, User $creator, float $netAmount, float $loanDed = 0.0): BenefitClaim
    {
        return BenefitClaim::create([
            'member_id' => $member->id,
            'case_type' => 'retirement',
            'reason' => 'بلوغ سن التقاعد',
            'settlement_date' => '2026-11-15',
            'status' => ClaimStatus::SUBMITTED->value,
            'calculated_amount' => $netAmount,
            'rule_version' => 'DECISION_548_1994',
            'created_by' => $creator->id,
            'snapshot' => [
                'data' => [
                    'basic_salary' => (float) $member->basic_salary,
                    'service_years' => 31.0,
                ],
                'result' => [
                    'gross_benefit' => $netAmount + $loanDed,
                    'loan_deduction' => $loanDed,
                    'total_deductions' => $loanDed,
                    'net_benefit' => $netAmount,
                ],
            ],
        ]);
    }

    private function createUserWithBenefitPermissions(string $name, array $permNames): User
    {
        $role = Role::create(['name' => 'role_'.uniqid(), 'display_name' => $name]);
        foreach ($permNames as $permName) {
            $perm = Permission::firstOrCreate(['name' => $permName], ['display_name' => $permName]);
            $role->permissions()->attach($perm->id);
        }

        $user = User::factory()->create(['name' => $name]);
        $user->roles()->attach($role->id);

        return $user;
    }

    public function test_can_create_attach_print_detach_and_destroy_draft_benefit_memo(): void
    {
        $admin = $this->createSuperAdmin();
        $this->actingAs($admin);

        $m1 = $this->createMember('MEM-B1', '26505011234561', 'أحمد محمود حسن');
        $m2 = $this->createMember('MEM-B2', '26505011234562', 'محمود سعيد علي');
        $m3 = $this->createMember('MEM-B3', '26505011234563', 'سيد إبراهيم كامل');

        $c1 = $this->createClaim($m1, $admin, 120000.00, 5000.00);
        $c2 = $this->createClaim($m2, $admin, 85000.00, 0.00);
        $c3 = $this->createClaim($m3, $admin, 40000.00, 0.00);

        // 1. Index renders ungrouped pending claims
        $this->get(route('benefits.memos.index'))
            ->assertOk()
            ->assertSee($m1->name)
            ->assertSee($m2->name)
            ->assertSee($m3->name);

        // 2. Create a new memo combining claims #1 and #2
        $resCreate = $this->post(route('benefits.memos.store'), [
            'claim_ids' => [$c1->id, $c2->id],
            'target_memo_id' => 'new',
            'memo_date' => '2026-11-25',
            'notes' => 'مذكرة صرف دفعة نوفمبر 2026',
        ]);
        $resCreate->assertRedirect()->assertSessionHas('success');

        $memo = BenefitMemo::firstOrFail();
        $this->assertSame('draft', $memo->status);
        $this->assertStringStartsWith('BM-2026-11-', $memo->serial_number);
        $this->assertDatabaseHas('benefit_claims', ['id' => $c1->id, 'benefit_memo_id' => $memo->id]);
        $this->assertDatabaseHas('benefit_claims', ['id' => $c2->id, 'benefit_memo_id' => $memo->id]);
        $this->assertDatabaseHas('benefit_claims', ['id' => $c3->id, 'benefit_memo_id' => null]);

        // 3. Attach claim #3 into existing draft memo
        $this->post(route('benefits.memos.store'), [
            'claim_ids' => [$c3->id],
            'target_memo_id' => (string) $memo->id,
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertDatabaseHas('benefit_claims', ['id' => $c3->id, 'benefit_memo_id' => $memo->id]);

        // 4. Customize 'benefits' letter template via Settings and verify print output
        $benefitTpl = DisbursementLetterTemplate::findByKeyOrEnsure('benefits');
        $benefitTpl->update([
            'preamble_text' => 'ديباجة مزايا مخصصة لمذكرة رقم {المرجع} بعدد {العدد} حالات.',
        ]);

        $printRes = $this->get(route('benefits.memos.print', $memo->id));
        $printRes->assertOk()
            ->assertSee('مذكرة مزايا تأمينية - رقم '.$memo->serial_number)
            ->assertSee($m1->name)
            ->assertSee($m2->name)
            ->assertSee($m3->name)
            ->assertSee('245,000.00')
            ->assertSee('ديباجة مزايا مخصصة لمذكرة رقم '.$memo->serial_number.' بعدد 3 حالات.');

        // 5. Detach claim #3 from draft memo
        $this->post(route('benefits.memos.claims.remove', $c3->id))
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertDatabaseHas('benefit_claims', ['id' => $c3->id, 'benefit_memo_id' => null]);

        // 6. Destroy draft memo releases remaining claims and logs audit
        $this->delete(route('benefits.memos.destroy', $memo->id))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('benefit_memos', ['id' => $memo->id]);
        $this->assertDatabaseHas('benefit_claims', ['id' => $c1->id, 'benefit_memo_id' => null]);
        $this->assertDatabaseHas('benefit_claims', ['id' => $c2->id, 'benefit_memo_id' => null]);
        $this->assertTrue(AuditLog::where('action', 'benefit_memo.destroy')->exists());
    }

    public function test_batch_approve_benefit_memo_enforces_maker_checker_and_approves_all_claims_atomically(): void
    {
        $maker = $this->createUserWithBenefitPermissions('منشئ مطالبات', ['benefits.view', 'benefits.create', 'benefits.approve']);
        $checker = $this->createUserWithBenefitPermissions('مراجع ومعتمد', ['benefits.view', 'benefits.approve']);

        $m1 = $this->createMember('MEM-B10', '26601011234561', 'خالد مصطفى عبد الله');
        $m2 = $this->createMember('MEM-B11', '26601011234562', 'ياسر عبد الفتاح قاسم');

        $c1 = $this->createClaim($m1, $maker, 95000.00);
        $c2 = $this->createClaim($m2, $maker, 105000.00);

        $this->actingAs($maker)
            ->post(route('benefits.memos.store'), [
                'claim_ids' => [$c1->id, $c2->id],
                'target_memo_id' => 'new',
                'memo_date' => '2026-11-25',
            ])->assertRedirect();

        $memo = BenefitMemo::firstOrFail();

        // Same user (Maker) attempting to approve their own memo must be blocked (403)
        $this->actingAs($maker)
            ->post(route('benefits.memos.approve', $memo->id), ['confirm_resources_verified' => 1])
            ->assertForbidden();

        $memo->refresh();
        $this->assertSame('draft', $memo->status);
        $this->assertSame(ClaimStatus::SUBMITTED->value, $c1->fresh()->status);

        // Checker approving the memo approves memo + all contained claims atomically
        $this->actingAs($checker)
            ->post(route('benefits.memos.approve', $memo->id), ['confirm_resources_verified' => 1])
            ->assertRedirect()
            ->assertSessionHas('success');

        $memo->refresh();
        $this->assertSame('approved', $memo->status);
        $this->assertSame($checker->id, (int) $memo->approved_by);
        $this->assertNotNull($memo->approved_at);

        $this->assertSame(ClaimStatus::APPROVED->value, $c1->fresh()->status);
        $this->assertSame(ClaimStatus::APPROVED->value, $c2->fresh()->status);
        $this->assertSame($checker->id, (int) $c1->fresh()->approved_by);

        $this->assertTrue(AuditLog::where('action', 'benefit_memo.approve')->where('auditable_id', $memo->id)->exists());

        // Approved memo cannot be destroyed or modified
        $this->actingAs($maker)
            ->delete(route('benefits.memos.destroy', $memo->id))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertDatabaseHas('benefit_memos', ['id' => $memo->id, 'status' => 'approved']);
    }
}
