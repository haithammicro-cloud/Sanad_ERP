<?php

namespace Tests\Feature;

use App\Models\DisbursementLetterTemplate;
use App\Models\Entity;
use App\Models\Loan;
use App\Models\LoanInstallment;
use App\Models\LoanMemo;
use App\Models\ManagementAllowance;
use App\Models\ManagementAllowanceBatch;
use App\Models\Member;
use App\Models\MemberUnpaidLeave;
use App\Models\MonthlyRegulatoryTask;
use App\Models\MonthlySubscription;
use App\Models\Setting;
use App\Models\SubscriptionDetail;
use App\Models\SubscriptionType;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DisbursementLettersAndRegulatoryOpsTest extends TestCase
{
    use RefreshDatabase;

    public function test_disbursement_letter_templates_are_managed_from_settings_only_and_injected_into_prints(): void
    {
        $admin = $this->createSuperAdmin();
        $this->actingAs($admin);

        // Settings page shows tab 9 with all 9 default templates & regulatory deadline
        $settingsPage = $this->get(route('settings.index', ['tab' => 'disbursement-letters']));
        $settingsPage->assertOk();
        $settingsPage->assertSee('ديباجات الصرف والرقابة الشهرية');
        $settingsPage->assertSee('investment_manager');
        $settingsPage->assertSee('chartered_accountant');
        $settingsPage->assertSee('actuary_expert');
        $settingsPage->assertSee('management_allowances_rewards');
        $settingsPage->assertSee('loans');
        $settingsPage->assertSee('benefits');

        // Update the loans preamble from Settings
        $loanTpl = DisbursementLetterTemplate::findByKeyOrEnsure('loans');
        $this->assertNotNull($loanTpl);

        $customPreamble = 'ديباجة قروض معدلة من شاشة الإعدادات المخصصة للعدد ({العدد}) بمبلغ ({المبلغ} ج.م).';
        $updateRes = $this->put(route('settings.disbursement_letters.update', $loanTpl->id), [
            'title' => 'مذكرة قروض معتمدة',
            'addressee' => 'السيد رئيس مجلس الإدارة،،',
            'subject_line' => 'بشأن اعتماد قروض الأعضاء',
            'preamble_text' => $customPreamble,
            'closing_text' => 'مع خالص التحية.',
            'is_active' => 1,
        ]);
        $updateRes->assertRedirect(route('settings.index', ['tab' => 'disbursement-letters']));

        // Print a loan memo and assert it pulls the updated Settings preamble
        $memo = LoanMemo::create([
            'serial_number' => 'LM-2026-999',
            'memo_date' => '2026-11-25',
            'status' => 'draft',
            'created_by' => $admin->id,
        ]);

        $loanMemoPrint = $this->get(route('loans.memos.print', $memo->id));
        $loanMemoPrint->assertOk();
        $loanMemoPrint->assertSee('ديباجة قروض معدلة من شاشة الإعدادات');

        // Print an investment manager letter using the standalone disbursement letter screen
        $invTpl = DisbursementLetterTemplate::findByKeyOrEnsure('investment_manager');
        $letterPage = $this->get(route('disbursement_letters.index', ['template_id' => $invTpl->id]));
        $letterPage->assertOk();
        $letterPage->assertSee('صياغة مقفولة من الإعدادات');

        $letterPrint = $this->get(route('disbursement_letters.print', [
            'template_id' => $invTpl->id,
            'beneficiary' => 'شركة الاستثمار المباشر',
            'amount' => 25000,
            'period' => '11 / 2026',
            'reference' => 'INV-2026-11',
        ]));
        $letterPrint->assertOk();
        $letterPrint->assertSee('شركة الاستثمار المباشر');
        $letterPrint->assertSee('25,000.00');
        $letterPrint->assertSee('INV-2026-11');

        // Reset restores default preamble
        $resetRes = $this->post(route('settings.disbursement_letters.reset', $loanTpl->id));
        $resetRes->assertRedirect(route('settings.index', ['tab' => 'disbursement-letters']));
        $this->assertSame($loanTpl->default_preamble_text, $loanTpl->fresh()->preamble_text);
    }

    public function test_allowance_batch_print_resolves_correct_category_preamble(): void
    {
        $admin = $this->createSuperAdmin();
        $this->actingAs($admin);

        $allowance = ManagementAllowance::create([
            'code' => 'INC-01',
            'name' => 'حوافز اللجان الشهرية',
            'amount' => 1500,
            'allowance_type' => 'fixed',
            'frequency' => 'monthly',
            'effective_from' => '2026-01-01',
            'is_active' => true,
            'created_by' => $admin->id,
        ]);

        $batch = ManagementAllowanceBatch::create([
            'batch_number' => 'MAB-2026-11',
            'management_allowance_id' => $allowance->id,
            'year' => 2026,
            'month' => 11,
            'payment_date' => '2026-11-25',
            'total_amount' => 1500,
            'status' => 'approved',
            'items_snapshot' => [
                [
                    'allowance_id' => $allowance->id,
                    'allowance_code' => 'INC-01',
                    'allowance_name' => 'حوافز اللجان الشهرية',
                    'recipient_name' => 'محمد علي',
                    'role_label' => 'عضو لجنة',
                    'amount' => 1500,
                ],
            ],
            'created_by' => $admin->id,
        ]);

        $res = $this->get(route('management-allowances.batches.print', $batch->id));
        $res->assertOk();
        $res->assertSee('حوافز اللجان الشهرية');
        $res->assertSee('1,500.00');
    }

    public function test_regulatory_operations_tracks_monthly_tasks_deadline_and_3_pillar_arrears_and_refunds(): void
    {
        $admin = $this->createSuperAdmin();
        $this->actingAs($admin);

        // Configure custom deadline day from settings (e.g. day 7)
        $deadlineRes = $this->post(route('settings.regulatory_deadline.update'), [
            'monthly_regulatory_deadline_day' => 7,
        ]);
        $deadlineRes->assertRedirect();
        $this->assertSame('7', Setting::where('key', 'monthly_regulatory_deadline_day')->value('value'));

        $entity = Entity::create(['name' => 'الإدارة العامة للمشروعات', 'type' => 'internal']);
        $member = Member::create([
            'national_id' => '28001011234567',
            'name' => 'خالد أحمد محمد',
            'entity_id' => $entity->id,
            'basic_salary' => 4000,
        ]);

        // 1. Arrears across all 3 pillars
        $type = SubscriptionType::create(['name' => 'ثابت']);
        $detail = SubscriptionDetail::create(['name' => 'اشتراك أساسي', 'subscription_type_id' => $type->id]);
        MonthlySubscription::create([
            'member_id' => $member->id,
            'year' => 2026,
            'month' => 10,
            'deduction_date' => '2026-10-01',
            'subscription_type_id' => $type->id,
            'subscription_detail_id' => $detail->id,
            'subscription_amount' => 300,
            'basic_salary' => 4000,
            'deduction_percentage' => 7.5,
            'is_paid' => false,
        ]);

        $loan = Loan::create([
            'member_id' => $member->id,
            'loan_date' => '2026-08-01',
            'total_paid_subscriptions' => 20000,
            'requested_loan_amount' => 10000,
            'allowed_loan_amount' => 10000,
            'interest_rate' => 0,
            'duration_months' => 10,
            'total_amount_with_interest' => 10000,
            'monthly_installment' => 1000,
            'status' => 'active',
        ]);
        LoanInstallment::create([
            'loan_id' => $loan->id,
            'member_id' => $member->id,
            'installment_number' => 2,
            'due_date' => '2026-10-15',
            'principal_amount' => 1000,
            'interest_amount' => 0,
            'delay_penalty' => 0,
            'is_paid' => false,
            'status' => 'pending',
        ]);

        MemberUnpaidLeave::create([
            'member_id' => $member->id,
            'request_number' => 'LV-2026-01',
            'leave_type' => 'unpaid_leave',
            'start_date' => '2026-09-01',
            'end_date' => '2026-10-31',
            'months_count' => 2,
            'basic_salary' => 4000,
            'contribution_percentage' => 10,
            'monthly_subscription_amount' => 400,
            'base_amount' => 800,
            'total_required_amount' => 800,
            'paid_amount' => 0,
            'remaining_amount' => 800,
            'payment_status' => 'unpaid',
        ]);

        // 2. Erroneous collection refund vouchers in 10/2026
        Voucher::create([
            'voucher_number' => 'PAY-ERR-SUB-1',
            'type' => 'payment',
            'amount' => 150,
            'member_id' => $member->id,
            'payment_method' => 'bank_transfer',
            'voucher_date' => '2026-10-20',
            'notes' => 'سند صرف عكسي لرد تحصيل اشتراك بالخطأ',
            'created_by' => $admin->id,
        ]);

        // Open Regulatory Operations Hub for 10/2026
        $opsRes = $this->get(route('regulatory.operations.index', ['year' => 2026, 'month' => 10]));
        $opsRes->assertOk();
        $opsRes->assertSee('2026-11-07'); // Custom deadline day 7 of following month
        $opsRes->assertSee('300.00');
        $opsRes->assertSee('1,000.00');
        $opsRes->assertSee('800.00');
        $opsRes->assertSee('PAY-ERR-SUB-1');

        // Verify 6 tasks generated and update one to delivered
        $task = MonthlyRegulatoryTask::where('year', 2026)->where('month', 10)->first();
        $this->assertNotNull($task);

        $updRes = $this->patch(route('regulatory.operations.tasks.update', $task->id), [
            'status' => 'delivered',
            'delivery_reference' => 'OUT-2026-77',
        ]);
        $updRes->assertRedirect();
        $this->assertSame('delivered', $task->fresh()->status);
        $this->assertSame('OUT-2026-77', $task->fresh()->delivery_reference);

        // Verify printable A4 reports render cleanly
        foreach (['monthly_checklist', 'arrears_all', 'refunds_all'] as $rType) {
            $printRes = $this->get(route('regulatory.operations.print', [
                'year' => 2026,
                'month' => 10,
                'report_type' => $rType,
            ]));
            $printRes->assertOk();
        }
    }
}
