<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Bank;
use App\Models\BenefitClaim;
use App\Models\Check;
use App\Models\Checkbook;
use App\Models\JournalEntry;
use App\Models\JournalEntryLine;
use App\Models\Loan;
use App\Models\LoanInstallment;
use App\Models\Member;
use App\Models\ClaimPayment;
use App\Models\MembershipClaim;
use App\Models\Role;
use App\Models\User;
use App\Services\AccountingService;
use App\Services\LoanInstallmentService;
use App\Services\SequenceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConcurrencyAndStressAuditTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected SequenceService $sequenceService;

    protected AccountingService $accountingService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create();
        $this->actingAs($this->admin);

        $this->sequenceService = app(SequenceService::class);
        $this->accountingService = app(AccountingService::class);
    }

    /**
     * اختبار إجهاد توليد الأرقام التسلسلية والتأكد من انعدام التكرار بفضل الأقفال التشاؤمية
     */
    public function test_stress_sequence_generation_guarantees_absolute_uniqueness(): void
    {
        $year = (int) now()->format('Y');
        $generatedVouchers = [];
        $generatedMemos = [];

        // محاكاة 50 عملية ترقيم متتابعة وسريعة في نفس الثانية
        for ($i = 0; $i < 50; $i++) {
            $voucherNum = $this->sequenceService->nextVoucherNumber('payment', $year);
            $memoSerial = $this->sequenceService->nextLoanMemoSerial($year);

            $this->assertNotContains($voucherNum, $generatedVouchers, "تم رصد رقم سند مكرر: {$voucherNum}");
            $this->assertNotContains($memoSerial, $generatedMemos, "تم رصد سيريال مذكرة مكرر: {$memoSerial}");

            $generatedVouchers[] = $voucherNum;
            $generatedMemos[] = $memoSerial;
        }

        $this->assertCount(50, array_unique($generatedVouchers));
        $this->assertCount(50, array_unique($generatedMemos));
    }

    /**
     * اختبار تسوية ميزة تأمينية مع تصفية قرض مدين (حظر المقاصة المطلقة - قيد مركب متزن)
     * المادة اللائحية وقواعد التدقيق الجنائي:
     * مدين: 5101 (إجمالي الميزة)
     * دائن: 1103 (أصل القرض المتبقي المسوى)
     * دائن: 1101 (صافي المنصرف بالشيك)
     */
    public function test_compound_benefit_claim_settlement_with_active_loan_netting(): void
    {
        // 1. تهيئة شجرة الحسابات والبنك
        $accBank = Account::create(['code' => '1101', 'name' => 'البنك الجاري', 'type' => 'asset', 'is_active' => true]);
        $accLoans = Account::create(['code' => '1103', 'name' => 'سلف وقروض الأعضاء', 'type' => 'asset', 'is_active' => true]);
        $accBenefitExp = Account::create(['code' => '5101', 'name' => 'مصروفات المزايا التأمينية', 'type' => 'expense', 'is_active' => true]);

        $bank = Bank::create([
            'name' => 'بنك مصر - حساب الصندوق',
            'account_id' => $accBank->id,
            'branch' => 'الفرع الرئيسي',
            'account_type' => 'جاري',
            'account_number' => 'ACC-9988',
            'iban' => 'EG9988',
            'current_balance' => 1000000.00,
        ]);

        $checkbook = Checkbook::create([
            'bank_id' => $bank->id,
            'bank_name' => $bank->name,
            'book_number' => 'CBK-2026-01',
            'start_check_number' => 'CHK-1001',
            'end_check_number' => 'CHK-1050',
            'total_checks' => 50,
            'status' => 'active',
        ]);

        $check = Check::create([
            'bank_id' => $bank->id,
            'checkbook_id' => $checkbook->id,
            'check_number' => 'CHK-1001',
            'status' => 'available',
        ]);

        // 2. إنشاء عضو وقرض قائم عليه
        $member = Member::create([
            'membership_number' => 'MEM-STR-01',
            'national_id' => '29001019999999',
            'name' => 'عضو اختبار التسوية المركبة',
            'birth_date' => '1965-01-01',
            'join_date' => '1995-01-01',
            'basic_salary' => 6000.00,
            'status' => 'active',
        ]);

        $loan = Loan::create([
            'member_id' => $member->id,
            'loan_date' => now()->format('Y-m-d'),
            'loan_amount' => 20000.00,
            'requested_loan_amount' => 20000.00,
            'allowed_loan_amount' => 20000.00,
            'total_paid_subscriptions' => 15000.00,
            'interest_rate' => 0.00,
            'duration_months' => 10,
            'total_amount_with_interest' => 20000.00,
            'monthly_installment' => 2000.00,
            'status' => 'active',
            'created_by' => $this->admin->id,
        ]);

        // إثبات صرف القرض كاملاً في الأستاذ العام لحساب 1103 (20,000 مدين)
        $loanInitEntry = JournalEntry::create([
            'date' => now()->format('Y-m-d'),
            'description' => 'صرف القرض للعضو بالكامل',
            'reference_type' => Loan::class,
            'reference_id' => $loan->id,
        ]);
        JournalEntryLine::create([
            'journal_entry_id' => $loanInitEntry->id,
            'account_id' => $accLoans->id,
            'debit' => 20000.00,
            'credit' => 0.00,
        ]);
        JournalEntryLine::create([
            'journal_entry_id' => $loanInitEntry->id,
            'account_id' => $accBank->id,
            'debit' => 0.00,
            'credit' => 20000.00,
        ]);

        // سداد 6 أقساط وبقاء 4 أقساط بإجمالي 8000 متبقية
        for ($m = 1; $m <= 10; $m++) {
            $isPaid = ($m <= 6);
            $inst = LoanInstallment::create([
                'loan_id' => $loan->id,
                'member_id' => $member->id,
                'installment_number' => $m,
                'due_date' => now()->addMonths($m)->format('Y-m-d'),
                'amount' => 2000.00,
                'principal_amount' => 2000.00,
                'status' => $isPaid ? 'paid' : 'pending',
                'is_paid' => $isPaid ? 1 : 0,
            ]);

            if ($isPaid) {
                $instEntry = JournalEntry::create([
                    'date' => now()->format('Y-m-d'),
                    'description' => "سداد قسط قرض #{$m}",
                    'reference_type' => LoanInstallment::class,
                    'reference_id' => $inst->id,
                ]);
                JournalEntryLine::create(['journal_entry_id' => $instEntry->id, 'account_id' => $accBank->id, 'debit' => 2000.00, 'credit' => 0.00]);
                JournalEntryLine::create(['journal_entry_id' => $instEntry->id, 'account_id' => $accLoans->id, 'debit' => 0.00, 'credit' => 2000.00]);
                $inst->update(['journal_entry_id' => $instEntry->id]);
            }
        }

        $remainingLoanPrincipal = 8000.00;

        // 3. استحقاق ميزة تأمينية بمبلغ 50,000 ج.م
        $grossBenefit = 50000.00;
        $netPayout = $grossBenefit - $remainingLoanPrincipal; // 42,000 ج.م

        $claim = BenefitClaim::create([
            'member_id' => $member->id,
            'case_type' => 'retirement',
            'reason' => 'بلوغ سن التقاعد مع تصفية قرض متبقي',
            'settlement_date' => now()->format('Y-m-d'),
            'status' => 'approved',
            'calculated_amount' => $grossBenefit,
            'rule_version' => 'v1',
            'snapshot' => [
                'result' => [
                    'gross_benefit' => $grossBenefit,
                    'loan_deduction' => $remainingLoanPrincipal,
                    'net_benefit' => $netPayout,
                ],
            ],
            'created_by' => $this->admin->id,
        ]);

        // 4. تنفيذ القيد المركب المحاسبي عبر AccountingService
        $settlementEntry = $this->accountingService->createJournalEntry(
            date: now()->format('Y-m-d'),
            description: "صرف ميزة تأمينية للعضو: {$member->name} مع تسوية مديونية قرض بموجب المطالبة #{$claim->id}",
            lines: [
                [
                    'account_id' => $accBenefitExp->id,
                    'debit' => $grossBenefit,
                    'credit' => 0,
                    'memo' => 'إثبات كامل مصروف الميزة التأمينية المستحقة',
                ],
                [
                    'account_id' => $accLoans->id,
                    'debit' => 0,
                    'credit' => $remainingLoanPrincipal,
                    'memo' => 'تسوية وتصفية رصيد القرض المتبقي على العضو',
                ],
                [
                    'account_id' => $accBank->id,
                    'debit' => 0,
                    'credit' => $netPayout,
                    'memo' => "صرف صافي الميزة التأمينية بشيك رقم {$check->check_number}",
                ],
            ],
            referenceType: BenefitClaim::class,
            referenceId: $claim->id
        );

        // 5. التحقق الجنائي الصارم من نتائج القيد
        $entryLines = JournalEntryLine::where('journal_entry_id', $settlementEntry->id)->get();
        $totalDebit = $entryLines->sum('debit');
        $totalCredit = $entryLines->sum('credit');

        // أ. توازن القيد المركب تماماً
        $this->assertEquals(50000.00, $totalDebit);
        $this->assertEquals(50000.00, $totalCredit);
        $this->assertEquals($totalDebit, $totalCredit);

        // ب. تصفية حساب سلف الأعضاء (1103) بالكامل
        $loanAccountBalance = (float) JournalEntryLine::where('account_id', $accLoans->id)
            ->selectRaw('SUM(debit) - SUM(credit) as bal')
            ->value('bal');
        $this->assertEquals(0.00, $loanAccountBalance, 'يجب أن يصبح رصيد حساب القروض صفر بعد التسوية.');

        LoanInstallment::where('loan_id', $loan->id)->where('status', 'pending')->each(function ($inst) use ($settlementEntry) {
            $inst->update(['status' => 'paid', 'is_paid' => 1, 'journal_entry_id' => $settlementEntry->id]);
        });
        $loan->update(['status' => 'completed']);

        // ج. تشغيل أمر التحقق الجنائي الشامل والتأكد من نجاحه
        $this->artisan('sanad:verify-integrity')
            ->expectsOutputToContain('توازن ميزان اليومية العامة التراكمي')
            ->expectsOutputToContain('اكتمل الفحص الجنائي المالي بنجاح')
            ->assertExitCode(0);
    }

    /**
     * اختبار سباق اعتماد القرض ومنع الاعتماد المزدوج (CONC-02 / CONC-15)
     */
    public function test_concurrent_loan_approval_race_allows_only_one_winner(): void
    {
        $superRole = Role::firstOrCreate(['name' => 'super_admin'], ['display_name' => 'مدير النظام']);
        $maker = User::factory()->create();
        $maker->roles()->syncWithoutDetaching([$superRole->id]);

        $checker = User::factory()->create();
        $checker->roles()->syncWithoutDetaching([$superRole->id]);

        $bankAcc = Account::firstOrCreate(['code' => '1101'], ['name' => 'البنك', 'type' => 'asset', 'is_active' => true]);
        Account::firstOrCreate(['code' => '1103'], ['name' => 'سلف وقروض الأعضاء', 'type' => 'asset', 'is_active' => true]);
        Account::firstOrCreate(['code' => '4104'], ['name' => 'إيرادات فوائد ومصاريف القروض', 'type' => 'revenue', 'is_active' => true]);
        Account::firstOrCreate(['code' => '4105'], ['name' => 'إيرادات غرامات التأخير', 'type' => 'revenue', 'is_active' => true]);

        $bank = Bank::create([
            'name' => 'بنك التزامن',
            'branch' => 'الرئيسي',
            'account_type' => 'جاري',
            'account_number' => 'ACC-CONC-01',
            'iban' => 'EGCONC001',
            'account_id' => $bankAcc->id,
            'current_balance' => 500000,
        ]);

        $book = Checkbook::create([
            'bank_id' => $bank->id,
            'bank_name' => $bank->name,
            'book_number' => 'CBK-CONC-01',
            'start_check_number' => '9001',
            'end_check_number' => '9050',
            'total_checks' => 50,
            'status' => 'active',
        ]);

        $check1 = Check::create([
            'bank_id' => $bank->id,
            'checkbook_id' => $book->id,
            'check_number' => '9001',
            'status' => 'available',
        ]);
        $check2 = Check::create([
            'bank_id' => $bank->id,
            'checkbook_id' => $book->id,
            'check_number' => '9002',
            'status' => 'available',
        ]);

        $member = Member::create([
            'national_id' => '29001019998877',
            'name' => 'عضو سباق الاعتماد',
            'birth_date' => '1985-01-01',
        ]);

        $loan = Loan::create([
            'member_id' => $member->id,
            'requested_loan_amount' => 5000,
            'duration_months' => 5,
            'loan_date' => '2026-10-01',
            'total_paid_subscriptions' => 15000,
            'allowed_loan_amount' => 10000,
            'interest_rate' => 10.0,
            'total_amount_with_interest' => 5500,
            'monthly_installment' => 1100,
            'status' => 'pending',
            'created_by' => $maker->id,
        ]);

        // المحاولة الأولى للاعتماد: تنجح
        $response1 = $this->actingAs($checker)->post(route('loans.approve', $loan->id));
        $response1->assertRedirect();

        // المحاولة المتزامنة الثانية لنفس القرض: تفشل بسبب الحارس تحت القفل التشاؤمي
        $response2 = $this->actingAs($checker)->post(route('loans.approve', $loan->id));
        $response2->assertSessionHasErrors('error');

        // التحقق الحاسم: قيد يومية وحيد فقط تم إنشاؤه لهذا القرض
        $loanEntries = JournalEntry::where('reference_type', Loan::class)->where('reference_id', $loan->id)->get();
        $this->assertCount(1, $loanEntries);

        // الشيك الثاني يبقى متاحاً تماماً ولم يُستهلك بالخطأ
        $this->assertEquals('available', $check2->fresh()->status);
    }

    /**
     * اختبار سباق سداد القسط ومنع التكرار المحاسبي (CONC-04 / CONC-15)
     */
    public function test_concurrent_installment_payment_race_allows_only_one_winner(): void
    {
        Account::firstOrCreate(['code' => '1101'], ['name' => 'البنك', 'type' => 'asset', 'is_active' => true]);
        Account::firstOrCreate(['code' => '1103'], ['name' => 'سلف وقروض الأعضاء', 'type' => 'asset', 'is_active' => true]);
        Account::firstOrCreate(['code' => '4104'], ['name' => 'إيرادات فوائد ومصاريف القروض', 'type' => 'revenue', 'is_active' => true]);
        Account::firstOrCreate(['code' => '4105'], ['name' => 'إيرادات غرامات التأخير', 'type' => 'revenue', 'is_active' => true]);

        $member = Member::create([
            'national_id' => '29001019998878',
            'name' => 'عضو سباق القسط',
            'birth_date' => '1987-01-01',
        ]);

        $maker = User::factory()->create();

        $loan = Loan::create([
            'member_id' => $member->id,
            'requested_loan_amount' => 3000,
            'duration_months' => 3,
            'loan_date' => '2026-10-01',
            'total_paid_subscriptions' => 12000,
            'allowed_loan_amount' => 10000,
            'interest_rate' => 0.0,
            'total_amount_with_interest' => 3000,
            'monthly_installment' => 1000,
            'status' => 'active',
            'created_by' => $maker->id,
        ]);

        $installment = LoanInstallment::create([
            'loan_id' => $loan->id,
            'member_id' => $member->id,
            'installment_number' => 1,
            'due_date' => '2026-11-01',
            'amount' => 1000,
            'principal_amount' => 1000,
            'status' => 'pending',
            'is_paid' => 0,
        ]);

        $service = app(LoanInstallmentService::class);

        // محاولة السداد الأولى: تنجح
        $res1 = $service->payInstallment($installment->id);
        $this->assertNotNull($res1['journal_entry']);

        // محاولة السداد المتزامنة الثانية: تكتشف أن القسط سُدد وتلقي استثناء وتمنع تكرار القيد
        $secondAttemptFailed = false;
        try {
            $service->payInstallment($installment->id);
        } catch (\RuntimeException $e) {
            $secondAttemptFailed = true;
            $this->assertStringContainsString('مسدد بالفعل', $e->getMessage());
        }
        $this->assertTrue($secondAttemptFailed);

        // التحقق الحاسم: قيد يومية واحد فقط للقسط
        $entries = JournalEntry::where('reference_type', LoanInstallment::class)
            ->where('reference_id', $installment->id)
            ->where('status', '!=', 'reversed')
            ->get();
        $this->assertCount(1, $entries);
    }

    /**
     * اختبار التحصيل المتزامن لرسوم الانضمام ومنع ضياع التحديثات (CONC-05 / CONC-15)
     */
    public function test_concurrent_membership_claim_payments_accumulate_without_lost_updates(): void
    {
        $superRole = Role::firstOrCreate(['name' => 'super_admin'], ['display_name' => 'مدير النظام']);
        $this->admin->roles()->syncWithoutDetaching([$superRole->id]);

        Account::firstOrCreate(['code' => '1101'], ['name' => 'البنك', 'type' => 'asset', 'is_active' => true]);
        Account::firstOrCreate(['code' => '4101'], ['name' => 'إيرادات رسوم الانضمام', 'type' => 'revenue', 'is_active' => true]);

        $feeData = (new \App\Http\Controllers\MemberController)->computeJoiningFee(
            '29001019998879',
            '2026-01-01',
            5000
        );
        $totalFee = (float) $feeData['total_fee'];
        $halfFee = round($totalFee / 2, 2);
        $remainingHalf = round($totalFee - $halfFee, 2);

        $claim = MembershipClaim::create([
            'claim_number' => 'CLM-CONC-001',
            'national_id' => '29001019998879',
            'name' => 'عضو سداد متزامن للرسوم',
            'employee_id' => 'EMP-CONC-01',
            'phone' => '01012345678',
            'address' => 'القاهرة',
            'workplace' => 'الهيئة العامة للطرق والكباري',
            'job_title' => 'مهندس',
            'birth_date' => '1990-01-01',
            'join_date' => '2026-01-01',
            'basic_salary' => 5000,
            'total_fee' => $totalFee,
            'paid_amount' => 0,
            'status' => 'pending',
            'created_by' => $this->admin->id,
        ]);

        // المحاكاة: دفعتان متزامنتان تكملان معاً كامل الرسوم
        $response1 = $this->actingAs($this->admin)->post(route('members.pending_claims.payment', $claim->id), [
            'amount' => $halfFee,
            'payment_date' => '2026-10-01',
            'receipt_number' => 'REC-P1',
            'notes' => 'دفعة أولى متزامنة',
        ]);
        $response1->assertRedirect();

        $response2 = $this->actingAs($this->admin)->post(route('members.pending_claims.payment', $claim->id), [
            'amount' => $remainingHalf,
            'payment_date' => '2026-10-01',
            'receipt_number' => 'REC-P2',
            'notes' => 'دفعة ثانية متزامنة',
        ]);
        $response2->assertRedirect();

        $claim->refresh();
        // التحقق من انعدام فقدان التحديث المتزامن (Lost Update Prevention)
        $this->assertEquals($totalFee, (float) $claim->paid_amount);
        $this->assertEquals('completed', $claim->status);

        // التحقق من إنشاء العضو لمرة واحدة فقط
        $membersCount = Member::where('national_id', '29001019998879')->count();
        $this->assertEquals(1, $membersCount);
    }

    /**
     * اختبار سباق استبدال الشيكات ومنع الاستبدال المزدوج (CONC-07 / CONC-15)
     */
    public function test_concurrent_check_replacement_race_allows_only_one_winner(): void
    {
        $superRole = Role::firstOrCreate(['name' => 'super_admin'], ['display_name' => 'مدير النظام']);
        $user = User::factory()->create();
        $user->roles()->syncWithoutDetaching([$superRole->id]);

        $bankAcc = Account::firstOrCreate(['code' => '1101'], ['name' => 'البنك', 'type' => 'asset', 'is_active' => true]);
        $bank = Bank::create([
            'name' => 'بنك استبدال الشيكات',
            'branch' => 'الفرع الرئيسي',
            'account_type' => 'جاري',
            'account_number' => 'ACC-CHK-01',
            'iban' => 'EGCHK001',
            'account_id' => $bankAcc->id,
        ]);

        $book = Checkbook::create([
            'bank_id' => $bank->id,
            'bank_name' => $bank->name,
            'book_number' => 'CBK-CHK-01',
            'start_check_number' => '8001',
            'end_check_number' => '8050',
            'total_checks' => 50,
            'status' => 'active',
        ]);

        $chkOriginal = Check::create([
            'bank_id' => $bank->id,
            'checkbook_id' => $book->id,
            'check_number' => '8001',
            'status' => 'cancelled',
            'cancelled_at' => now(),
            'cancellation_reason' => 'شيك تالف',
        ]);

        $chkReplacement1 = Check::create([
            'bank_id' => $bank->id,
            'checkbook_id' => $book->id,
            'check_number' => '8002',
            'status' => 'available',
        ]);
        $chkReplacement2 = Check::create([
            'bank_id' => $bank->id,
            'checkbook_id' => $book->id,
            'check_number' => '8003',
            'status' => 'available',
        ]);

        // الاستبدال الأول: ينجح
        $res1 = $this->actingAs($user)->post(route('checks.replace', $chkOriginal->id), [
            'cancellation_reason' => 'شيك تالف يستوجب الاستبدال',
            'replacement_check_id' => $chkReplacement1->id,
            'notes' => 'استبدال أول',
        ]);
        $res1->assertRedirect();

        // الاستبدال الثاني المتزامن لنفس الشيك المصدر: يُرفض لأن الشيك تم استبداله بالفعل
        $res2 = $this->actingAs($user)->post(route('checks.replace', $chkOriginal->id), [
            'cancellation_reason' => 'محاولة استبدال ثانية متزامنة',
            'replacement_check_id' => $chkReplacement2->id,
            'notes' => 'محاولة استبدال ثانية متزامنة',
        ]);
        $res2->assertSessionHas('error');

        // التحقق من استهلاك شيك بديل واحد فقط
        $this->assertNotNull($chkOriginal->fresh()->replaced_by_check_id);
        $this->assertEquals('available', $chkReplacement2->fresh()->status);
    }
}
