<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AuditLog;
use App\Models\Bank;
use App\Models\BenefitClaim;
use App\Models\BenefitVoucher;
use App\Models\Check;
use App\Models\Checkbook;
use App\Models\FinancialPeriod;
use App\Models\JournalEntry;
use App\Models\Member;
use App\Models\MemberSalary;
use App\Models\SalaryUpdate;
use App\Models\User;
use App\Models\Voucher;
use App\Services\BenefitCalculationService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class Member581BenefitReconciliationTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Account $bank1Account;

    protected Account $bank2Account;

    protected Bank $bank1;

    protected Bank $bank2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->createSuperAdmin(['name' => 'محاسب المزايا']);
        $this->actingAs($this->admin);

        Account::firstOrCreate(['code' => '5101'], ['name' => 'مصروفات المزايا التأمينية', 'type' => 'expense', 'is_active' => true]);
        Account::firstOrCreate(['code' => '4104'], ['name' => 'إيرادات استقطاعات ومصاريف إدارية', 'type' => 'revenue', 'is_active' => true]);
        Account::firstOrCreate(['code' => '4101'], ['name' => 'إيرادات الاشتراكات', 'type' => 'revenue', 'is_active' => true]);

        $this->bank1Account = Account::firstOrCreate(['code' => '1101'], ['name' => 'البنك الأهلي المصري', 'type' => 'asset', 'is_active' => true]);
        $this->bank2Account = Account::firstOrCreate(['code' => '110102'], ['name' => 'بنك مصر - حساب فرعي', 'type' => 'asset', 'is_active' => true]);

        $this->bank1 = Bank::create([
            'name' => 'البنك الأهلي المصري',
            'account_number' => '10000001',
            'branch' => 'الرئيسي',
            'account_type' => 'جاري',
            'iban' => 'EG9900010001',
            'current_balance' => 5000000,
            'account_id' => $this->bank1Account->id,
            'is_active' => true,
        ]);

        $this->bank2 = Bank::create([
            'name' => 'بنك مصر',
            'account_number' => '20000002',
            'branch' => 'القاهرة',
            'account_type' => 'جاري',
            'iban' => 'EG9900020002',
            'current_balance' => 5000000,
            'account_id' => $this->bank2Account->id,
            'is_active' => true,
        ]);

        FinancialPeriod::create([
            'year' => 2026,
            'starts_at' => '2026-01-01',
            'ends_at' => '2026-12-31',
            'status' => 'open',
        ]);
    }

    /**
     * إنشاء سجل العضو 581 (بدر أحمد محمود إبراهيم) بالدفعات الـ 4 المرجعية
     */
    private function seedMember581(): Member
    {
        $member = Member::create([
            'name' => 'بدر أحمد محمود إبراهيم',
            'employee_id' => '581',
            'code' => '581',
            'national_id' => '26601022401493',
            'birth_date' => '1966-01-02',
            'hiring_date' => '1995-12-02',
            'join_date' => '1996-08-01',
            'retirement_date' => '2026-01-02',
            'is_founder' => false,
            'status' => 'retired',
            'basic_salary' => 3575.27,
        ]);

        $batches = [
            [
                'title' => 'الأجر الوظيفي في 01-07-2023',
                'decision_number' => '2278 لسنة 2024',
                'approval_date' => '2024-09-19',
                'effective_date' => '2024-06-05',
                'effective_to' => '2024-12-31',
                'salary' => 3140.34,
            ],
            [
                'title' => 'الأجر الوظيفي في 01-07-2023 + 3%',
                'decision_number' => '15 لسنة 2026',
                'approval_date' => '2026-01-06',
                'effective_date' => '2025-01-01',
                'effective_to' => '2025-07-29',
                'salary' => 3234.55,
            ],
            [
                'title' => 'الأجر الوظيفي في 01-07-2024',
                'decision_number' => '691 لسنة 2026',
                'approval_date' => '2026-03-09',
                'effective_date' => '2025-07-30',
                'effective_to' => '2025-12-31',
                'salary' => 3454.37,
            ],
            [
                'title' => 'الأجر الوظيفي في 01-07-2024 + 3.5%',
                'decision_number' => '691 لسنة 2026',
                'approval_date' => '2026-03-09',
                'effective_date' => '2026-01-01',
                'effective_to' => '2026-12-31',
                'salary' => 3575.27,
            ],
        ];

        foreach ($batches as $batch) {
            $update = SalaryUpdate::create([
                'title' => $batch['title'],
                'effective_date' => $batch['effective_date'],
                'approval_date' => $batch['approval_date'],
                'decision_number' => $batch['decision_number'],
                'status' => 'active',
            ]);

            MemberSalary::create([
                'member_id' => $member->id,
                'salary_update_id' => $update->id,
                'basic_salary' => $batch['salary'],
                'salary_date' => $batch['effective_date'],
                'effective_from' => $batch['effective_date'],
                'effective_to' => $batch['effective_to'],
            ]);
        }

        return $member;
    }

    public function test_member_581_exact_calculations_and_rounding_policy(): void
    {
        $member = $this->seedMember581();
        $service = app(BenefitCalculationService::class);
        $settlementDate = Carbon::parse('2026-01-02');

        $baseOptions = [
            'unpaid_secondment_contributions' => 1931.36,
            'secondment_deduction_type' => 'unpaid_leave',
            'secondment_delay_interest_rate' => 0.0,
            'custom_deductions' => [
                ['name' => 'فرق الاشتراكات الشهرية (7 أشهر)', 'amount' => 107.72, 'notes' => 'من 07-2025 حتى 01-2026'],
            ],
        ];

        // 1. الحساب وقت الصرف الفعلي الأول (2026-02-15 -> قرار 15 لسنة 2026 بأجر 3,234.55)
        $preCalc = $service->calculateForMember($member, $settlementDate, 'retirement', array_merge($baseOptions, [
            'historical_entry_mode' => true,
            'historical_first_disbursed_at' => '2026-02-15',
            'historical_disbursed_amount' => 141512.00,
            'historical_first_check_number' => '00991700361562',
            'apply_retroactive_amendments' => false,
        ]));

        $this->assertEquals(354, $preCalc['data']['actual_months']);
        $this->assertEquals(29.5, $preCalc['data']['actual_years']);
        $this->assertEquals(3234.55, $preCalc['data']['basic_salary']);
        // 3234.55 * 44.25 = 143128.8375 -> ROUND_HALF_UP = 143128.84
        $this->assertEquals(143128.84, $preCalc['result']['base_benefit']);
        $this->assertEquals(143128.84, $preCalc['result']['final_benefit']);
        $this->assertEquals(1931.36, $preCalc['result']['secondment_deductions']);
        $this->assertEquals(107.72, $preCalc['result']['manual_deductions_total']);
        $this->assertEquals(2039.08, $preCalc['result']['total_deductions']);
        $this->assertEquals(141089.76, $preCalc['result']['net_benefit']);

        // التحقق من لقطة الاستحقاق الرجعي المقارنة
        $retro = $preCalc['result']['retroactive_entitlement'];
        $this->assertTrue($retro['is_eligible']);
        $this->assertEquals(3575.27, $retro['post_amendment_salary']);
        // 3575.27 * 44.25 = 158205.6975 -> ROUND_HALF_UP per docs/ROUNDING_POLICY.md = 158205.70
        $this->assertEquals(158205.70, $retro['post_amendment_gross']);
        $this->assertEquals(156166.62, $retro['post_amendment_net']);
        $this->assertEquals(141512.00, $retro['historical_disbursed_amount']);
        $this->assertEquals(14654.62, $retro['difference_due']);

        // 2. الحساب المباشر بعد قرار الرقابة 691 لسنة 2026 (اعتماد 2026-03-09)
        $postCalc = $service->calculateForMember($member, $settlementDate, 'retirement', array_merge($baseOptions, [
            'apply_retroactive_amendments' => true,
            'approval_date' => '2026-03-09',
        ]));

        $this->assertEquals(3575.27, $postCalc['data']['basic_salary']);
        $this->assertEquals(158205.70, $postCalc['result']['base_benefit']);
        $this->assertEquals(156166.62, $postCalc['result']['net_benefit']);
    }

    public function test_result_view_preview_and_store_retain_historical_dates_banks_vouchers_and_checks(): void
    {
        $member = $this->seedMember581();

        // 1. شاشة نتيجة الاحتساب (result.blade.php) تمرر الأسماء القياسية وتواريخ الصرف والبنك
        $calcResponse = $this->post(route('benefits.calculate'), [
            'member_id' => $member->id,
            'settlement_date' => '2026-01-02',
            'reason' => 'retirement',
            'unpaid_secondment_contributions' => 1931.36,
            'secondment_deduction_type' => 'unpaid_leave',
            'secondment_delay_interest_rate' => 0,
            'custom_deductions' => [
                ['name' => 'فرق الاشتراكات الشهرية', 'amount' => 107.72],
            ],
            'historical_entry_mode' => 1,
            'historical_disbursed_amount' => 141512.00,
            'historical_first_check_number' => '00991700361562',
            'historical_first_disbursed_at' => '2026-02-15',
            'historical_first_bank_id' => $this->bank2->id,
            'difference_status' => 'pending',
        ]);

        $calcResponse->assertOk();
        $calcResponse->assertViewHas('reconciliation', function ($rec) {
            return is_array($rec)
                && ($rec['status'] ?? null) === 'underpaid'
                && (float) ($rec['variance'] ?? 0) === 14654.62
                && (float) ($rec['net_entitlement'] ?? 0) === 156166.62;
        });
        $calcResponse->assertDontSee('صرف بالزيادة');
        $calcResponse->assertDontSee('-422.24');
        $calcResponse->assertSee('14,654.62');
        $calcResponse->assertSee('name="historical_check_date" value="2026-02-15"', false);
        $calcResponse->assertSee('name="retroactive_difference_amount"', false);
        $calcResponse->assertSee('name="historical_bank_id" value="' . $this->bank2->id . '"', false);

        // 2. نقطة معاينة المطالبة (preview) تقبل الأسماء البديلة وتعيد أجر وقت الصرف والفروق الدقيقة
        $previewResponse = $this->postJson(route('benefits.claims.preview'), [
            'member_id' => $member->id,
            'settlement_date' => '2026-01-02',
            'reason' => 'retirement',
            'unpaid_secondment_contributions' => 1931.36,
            'secondment_deduction_type' => 'unpaid_leave',
            'secondment_delay_interest_rate' => 0,
            'custom_deductions' => [
                ['name' => 'فرق الاشتراكات الشهرية', 'amount' => 107.72],
            ],
            'historical_entry_mode' => 1,
            'historical_disbursed_amount' => 141512.00,
            'historical_first_disbursed_at' => '2026-02-15',
            'historical_first_check_number' => '00991700361562',
            'difference_status' => 'pending',
        ]);

        $previewResponse->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('calculation.basic_salary', 3234.55)
            ->assertJsonPath('calculation.diff_due', 14654.62);

        // 3. إنشاء وجود دفتر تاريخي HIST-DEFAULT لبنك آخر مسبقاً للتحقق من عدم تصادم UNIQUE على book_number
        Checkbook::create([
            'bank_id' => $this->bank1->id,
            'bank_name' => $this->bank1->name,
            'book_number' => 'HIST-DEFAULT',
            'start_check_number' => '1',
            'end_check_number' => '999999',
            'total_checks' => 999999,
            'status' => 'active',
        ]);

        // 4. حفظ المطالبة عبر الأسماء البديلة (historical_disbursed_at + difference_amount + historical_bank_id)
        $storeResponse = $this->post(route('benefits.claims.store'), [
            'member_id' => $member->id,
            'settlement_date' => '2026-01-02',
            'reason' => 'retirement',
            'unpaid_secondment_contributions' => 1931.36,
            'secondment_deduction_type' => 'unpaid_leave',
            'secondment_delay_interest_rate' => 0,
            'custom_deductions' => [
                ['name' => 'فرق الاشتراكات الشهرية', 'amount' => 107.72],
            ],
            'historical_entry_mode' => 1,
            'historical_disbursed_amount' => 141512.00,
            'historical_check_number' => '00991700361562',
            'historical_disbursed_at' => '2026-02-15',
            'historical_bank_id' => $this->bank2->id,
            'difference_status' => 'pending',
            'difference_amount' => 14654.62,
        ]);

        $originalClaim = BenefitClaim::where('member_id', $member->id)->where('claim_type', 'original')->firstOrFail();
        $storeResponse->assertRedirect(route('benefits.claims.show', $originalClaim));

        // التحقق من اللقطة التاريخية والتاريخ الفعلي
        $this->assertEquals(3234.55, (float) $originalClaim->snapshot['data']['basic_salary']);
        $this->assertEquals('2026-02-15', $originalClaim->snapshot['data']['historical_first_disbursed_at']);
        $this->assertEquals('2026-02-15', $originalClaim->snapshot['data']['historical_check_date']);
        $this->assertEquals(141089.76, (float) $originalClaim->snapshot['reconciliation']['baseline_net']);
        $this->assertEquals(141512.00, (float) $originalClaim->snapshot['result']['retroactive_entitlement']['historical_disbursed_amount']);

        // التحقق من Voucher + BenefitVoucher + Check + JournalEntry على البنك المختار
        $voucher = Voucher::where('benefit_claim_id', $originalClaim->id)->first();
        $this->assertNotNull($voucher);
        $this->assertEquals('2026-02-15', $voucher->voucher_date->format('Y-m-d'));

        $benefitVoucher = BenefitVoucher::where('benefit_claim_id', $originalClaim->id)->first();
        $this->assertNotNull($benefitVoucher);
        $this->assertEquals($voucher->id, $benefitVoucher->voucher_id);
        $this->assertEquals('00991700361562', $benefitVoucher->cheque_number);
        $this->assertEquals('paid', $benefitVoucher->status);

        $check = Check::where('payable_type', BenefitClaim::class)->where('payable_id', $originalClaim->id)->first();
        $this->assertNotNull($check);
        $this->assertEquals($this->bank2->id, $check->bank_id);
        $this->assertEquals('2026-02-15', $check->writing_date->format('Y-m-d'));
        $this->assertEquals('issued', $check->status);
        $this->assertEquals($this->admin->id, $check->created_by);

        $entry = JournalEntry::findOrFail($voucher->journal_entry_id);
        $this->assertDatabaseHas('journal_entry_lines', [
            'journal_entry_id' => $entry->id,
            'account_id' => $this->bank2Account->id,
            'credit' => 141512.00,
        ]);

        // التحقق من مطالبة الفروق الابنة (BEN-ADJ-01)
        $adjustmentClaim = BenefitClaim::where('parent_claim_id', $originalClaim->id)->firstOrFail();
        $this->assertFalse((bool) $adjustmentClaim->historical_entry_mode);
        $this->assertEquals('submitted', $adjustmentClaim->status);
        $this->assertEquals(14654.62, (float) $adjustmentClaim->calculated_amount);
        $this->assertEquals(3575.27, (float) $adjustmentClaim->snapshot['data']['basic_salary']);
        $this->assertEquals(143551.08, (float) $adjustmentClaim->snapshot['difference_summary']['original_paid']);
        $this->assertEquals(158205.70, (float) $adjustmentClaim->snapshot['difference_summary']['new_calculated']);
        $this->assertEquals(141512.00, (float) ($adjustmentClaim->snapshot['parent_settlement_breakdown']['net_disbursed'] ?? 0));
        $this->assertEquals(14654.62, (float) $adjustmentClaim->snapshot['difference_summary']['difference_due']);
    }

    public function test_ben_adj_01_cards_show_dossier_pdf_and_paths_b_c_preserve_post_amendment_salary(): void
    {
        $member = $this->seedMember581();

        $this->post(route('benefits.claims.store'), [
            'member_id' => $member->id,
            'settlement_date' => '2026-01-02',
            'reason' => 'retirement',
            'unpaid_secondment_contributions' => 1931.36,
            'secondment_deduction_type' => 'unpaid_leave',
            'secondment_delay_interest_rate' => 0,
            'custom_deductions' => [
                ['name' => 'فرق الاشتراكات الشهرية', 'amount' => 107.72],
            ],
            'historical_entry_mode' => 1,
            'historical_disbursed_amount' => 141512.00,
            'historical_check_number' => '00991700361562',
            'historical_check_date' => '2026-02-15',
            'historical_bank_id' => $this->bank2->id,
            'difference_status' => 'pending',
            'retroactive_difference_amount' => 14654.62,
        ])->assertRedirect();

        $originalClaim = BenefitClaim::where('member_id', $member->id)->where('claim_type', 'original')->firstOrFail();
        $adjustmentClaim = BenefitClaim::where('parent_claim_id', $originalClaim->id)->firstOrFail();

        // 1. شاشة المطالبة الأصلية (رغم أن مطالبة الفروق submitted): البطاقة العلوية تعرض فرق 14,654.62 وليس مطابق تماماً
        $parentShow = $this->get(route('benefits.claims.show', $originalClaim));
        $parentShow->assertOk();
        $parentShow->assertSee('141,512.00');
        $parentShow->assertSee('141,089.76');
        $parentShow->assertSee('158,205.70');
        $parentShow->assertSee('يستحق صرف فرق: 14,654.62');
        $parentShow->assertDontSee('مطابق تماماً (100%)');
        $parentShow->assertSee('مطالبة الفرق مُنشأة');

        // 2. شاشة مطالبة تسوية الفروق (BEN-ADJ-01): لا تنعكس القيم ولا يظهر أجر 3,140.34 ولا بطاقة الإدخال التاريخي
        $adjShow = $this->get(route('benefits.claims.show', $adjustmentClaim));
        $adjShow->assertOk();
        $adjShow->assertSee('3,575.27');
        $adjShow->assertSee('691 لسنة 2026');
        $adjShow->assertSee('158,205.70');
        $adjShow->assertSee('143,551.08');
        $adjShow->assertSee('141,512.00');
        $adjShow->assertSee('14,654.62');
        $adjShow->assertDontSee('3,140.34');
        $adjShow->assertDontSee('بيانات الإدخال التاريخي المركب والمطابقة المالية للصرف');
        $adjShow->assertDontSee('يستحق صرف فرق: 141,512.00');

        // 3. الحزمة المالية الشاملة (dossier) ومذكرة PDF تعرض صافي الفروق 14,654.62 (والشيك 14,654.00 مع كسر 0.62 عند تفعيل خصم القروش) مع خصم 141,512.00
        $dossier = $this->get(route('benefits.claims.dossier', $adjustmentClaim));
        $dossier->assertOk();
        $dossier->assertSee('14,654.62');
        $dossier->assertSee('14,654.00 ج.م');
        $dossier->assertSee('- 143,551.08');
        $dossier->assertSee('141,512.00');
        $dossier->assertSee('BEN-ADJ-01');

        $pdfResponse = $this->get(route('benefits.claims.pdf', $adjustmentClaim));
        $pdfResponse->assertOk();
        $pdfResponse->assertHeader('Content-Type', 'application/pdf');

        $pdfHtml = view('benefits.claims.pdf', [
            'claim' => $adjustmentClaim->fresh(['member', 'creator', 'approver', 'bylawVersion', 'actuarialStudy', 'parentClaim']),
            'data' => $adjustmentClaim->snapshot['data'],
            'result' => $adjustmentClaim->snapshot['result'],
        ])->render();
        $this->assertStringContainsString('14,654.62', $pdfHtml);
        $this->assertStringContainsString('143,551.08', $pdfHtml);
        $this->assertStringContainsString('141,512.00', $pdfHtml);
        $this->assertStringContainsString('يخصم ما سبق صرفه', $pdfHtml);

        // 4. التحقق من الحفاظ على أجر ما بعد التعديل (3,575.27) في Path B و Path C عند عرض show()
        $memberB = Member::create([
            'name' => 'عضو مسار B',
            'national_id' => '26601022401555',
            'birth_date' => '1966-01-02',
            'hiring_date' => '1995-12-02',
            'join_date' => '1996-08-01',
            'is_founder' => false,
            'status' => 'active',
        ]);
        $uOld = SalaryUpdate::create(['title' => 'أجر قديم B', 'effective_date' => '2025-01-01', 'approval_date' => '2026-01-06', 'decision_number' => '15 لسنة 2026', 'status' => 'active']);
        MemberSalary::create(['member_id' => $memberB->id, 'salary_update_id' => $uOld->id, 'basic_salary' => 3234.55, 'salary_date' => '2025-01-01', 'effective_from' => '2025-01-01', 'effective_to' => '2025-12-31']);
        $uNew = SalaryUpdate::create(['title' => 'أجر جديد B', 'effective_date' => '2026-01-01', 'approval_date' => '2026-03-09', 'decision_number' => '691 لسنة 2026', 'status' => 'active']);
        MemberSalary::create(['member_id' => $memberB->id, 'salary_update_id' => $uNew->id, 'basic_salary' => 3575.27, 'salary_date' => '2026-01-01', 'effective_from' => '2026-01-01', 'effective_to' => '2026-12-31']);

        $this->post(route('benefits.claims.store'), [
            'member_id' => $memberB->id,
            'settlement_date' => '2026-01-02',
            'reason' => 'retirement',
            'create_retroactive_adjustment_claim' => 1,
        ])->assertRedirect();

        $pathBOrig = BenefitClaim::where('member_id', $memberB->id)->where('claim_type', 'original')->firstOrFail();
        $pathBAdj = BenefitClaim::where('parent_claim_id', $pathBOrig->id)->firstOrFail();
        $pathBShow = $this->get(route('benefits.claims.show', $pathBAdj));
        $pathBShow->assertOk();
        $pathBShow->assertSee('3,575.27');
        $pathBShow->assertSee('691 لسنة 2026');

        // Path C: storeAdjustment() لمطالبة مسددة مسبقاً بأجر قديم
        $memberC = Member::create([
            'name' => 'عضو مسار C',
            'national_id' => '26601022401666',
            'birth_date' => '1966-01-02',
            'hiring_date' => '1995-12-02',
            'join_date' => '1996-08-01',
            'is_founder' => false,
            'status' => 'active',
        ]);
        MemberSalary::create(['member_id' => $memberC->id, 'salary_update_id' => $uOld->id, 'basic_salary' => 3234.55, 'salary_date' => '2025-01-01', 'effective_from' => '2025-01-01', 'effective_to' => '2025-12-31']);
        $pathCOrig = BenefitClaim::create([
            'member_id' => $memberC->id,
            'claim_type' => 'original',
            'case_type' => 'retirement',
            'reason' => 'بلوغ سن التقاعد',
            'settlement_date' => '2026-01-02',
            'status' => 'paid',
            'calculated_amount' => 143128.84,
            'rule_version' => 'benefit_rules_2026_v1',
            'snapshot' => [
                'data' => ['basic_salary' => 3234.55],
                'result' => ['final_benefit' => 143128.84, 'net_benefit' => 143128.84, 'total_deductions' => 0],
            ],
        ]);
        MemberSalary::create(['member_id' => $memberC->id, 'salary_update_id' => $uNew->id, 'basic_salary' => 3575.27, 'salary_date' => '2026-01-01', 'effective_from' => '2026-01-01', 'effective_to' => '2026-12-31']);

        $this->post(route('benefits.claims.adjustments.store', $pathCOrig->id), [
            'settlement_date' => '2026-03-10',
            'reason' => 'فروق قرار 691 لسنة 2026',
        ])->assertRedirect();

        $pathCAdj = BenefitClaim::where('parent_claim_id', $pathCOrig->id)->firstOrFail();
        $pathCShow = $this->get(route('benefits.claims.show', $pathCAdj));
        $pathCShow->assertOk();
        $pathCShow->assertSee('3,575.27');
        $pathCShow->assertSee('691 لسنة 2026');
    }

    public function test_destroy_paid_claim_reverses_ledger_cancels_checks_marks_vouchers_and_blocks_cashed_checks(): void
    {
        $member = $this->seedMember581();

        $checkbook = Checkbook::create([
            'bank_id' => $this->bank1->id,
            'bank_name' => $this->bank1->name,
            'book_number' => 'BK-REV-581',
            'start_check_number' => '8001',
            'end_check_number' => '8010',
            'total_checks' => 10,
            'status' => 'active',
        ]);
        $availableCheck = Check::create([
            'bank_id' => $this->bank1->id,
            'checkbook_id' => $checkbook->id,
            'check_number' => '8001',
            'status' => 'available',
        ]);

        $creator = $this->createSuperAdmin(['name' => 'منشئ المطالبة']);
        $this->actingAs($creator);

        $this->post(route('benefits.claims.store'), [
            'member_id' => $member->id,
            'settlement_date' => '2026-01-02',
            'reason' => 'retirement',
        ])->assertRedirect();

        $claim = BenefitClaim::where('member_id', $member->id)->firstOrFail();

        // مستخدم آخر للاعتماد والصرف والإلغاء (Maker-Checker)
        $officer = $this->createSuperAdmin(['name' => 'معتمد وصارف']);
        $this->actingAs($officer);

        $this->post(route('benefits.claims.approve', $claim->id), ['confirm_resources_verified' => 1])->assertRedirect();
        $this->post(route('benefits.claims.pay', $claim->id), [
            'payment_method' => 'cheque',
            'checkbook_id' => $checkbook->id,
            'payment_date' => now()->toDateString(),
        ])->assertRedirect();

        $claim->refresh();
        $this->assertSame('paid', $claim->status);
        $voucher = Voucher::where('benefit_claim_id', $claim->id)->firstOrFail();
        $origJe = JournalEntry::findOrFail($voucher->journal_entry_id);
        $check = $availableCheck->fresh();
        $this->assertSame('issued', $check->status);

        // التحقق من تجميد سجلات الأجور قبل الحذف
        $this->assertTrue(
            MemberSalary::where('member_id', $member->id)->where('is_locked_by_settlement', true)->exists()
        );

        // 1. إذا كان الشيك مصروفاً من البنك (cashed)، يمنع الحذف القسري
        $check->update(['status' => 'cashed', 'cashing_date' => now()->toDateString()]);
        $jeCountBeforeCashedBlock = JournalEntry::count();

        $blockedRes = $this->delete(route('benefits.claims.destroy', $claim->id), ['force' => 1]);
        $blockedRes->assertSessionHasErrors(['error']);
        $this->assertSame('paid', $claim->fresh()->status);
        $this->assertSame($jeCountBeforeCashedBlock, JournalEntry::count());

        // 2. إرجاع الشيك لحالة issued ثم الحذف القسري (force=1): عكس القيد دون حذف مادي
        $check->update(['status' => 'issued', 'cashing_date' => null]);

        $deleteRes = $this->delete(route('benefits.claims.destroy', $claim->id), ['force' => 1]);
        $deleteRes->assertRedirect(route('benefits.claims.index'));
        $deleteRes->assertSessionHas('success');

        // القيد الأصلي لم يُحذف بل أصبح reversed وتم إنشاء قيد عكسي متوازن
        $origJe->refresh();
        $this->assertSame('reversed', $origJe->status);
        $this->assertNotNull($origJe->reversed_by_id);
        $reversalJe = JournalEntry::with('lines')->findOrFail($origJe->reversed_by_id);
        $this->assertSame(
            round((float) $reversalJe->lines->sum('debit'), 2),
            round((float) $reversalJe->lines->sum('credit'), 2)
        );
        $this->assertSame($jeCountBeforeCashedBlock + 1, JournalEntry::count());

        // خلو سجل التدقيق من أي حذف مادي على JournalEntry
        $this->assertSame(
            0,
            AuditLog::where('auditable_type', JournalEntry::class)->where('action', 'deleted')->count()
        );

        // إلغاء الشيك دون حذفه مادياً
        $check->refresh();
        $this->assertSame('cancelled', $check->status);
        $this->assertNotNull($check->cancelled_at);
        $this->assertSame($officer->id, $check->cancelled_by);
        $this->assertNull($check->payable_type);
        $this->assertNull($check->payable_id);

        // وسم السند بـ [ملغى] دون حذفه مادياً
        $voucher->refresh();
        $this->assertStringContainsString('[ملغى]', (string) $voucher->notes);
        $this->assertTrue($voucher->isOffsetOrCancelled());
        $this->assertNull($voucher->benefit_claim_id);

        // فك تجميد سجلات الأجور
        $this->assertFalse(
            MemberSalary::where('member_id', $member->id)->where('is_locked_by_settlement', true)->exists()
        );

        // التحقق من نجاح فحص النزاهة الشامل
        $exitCode = Artisan::call('sanad:verify-integrity');
        $this->assertSame(0, $exitCode);
    }

    public function test_path_c_store_adjustment_propagates_parent_deductions_into_snapshot_result_show_and_dossier(): void
    {
        $member = $this->seedMember581();

        $parentClaim = BenefitClaim::create([
            'member_id' => $member->id,
            'claim_type' => 'original',
            'case_type' => 'retirement',
            'reason' => 'بلوغ سن التقاعد',
            'settlement_date' => '2026-01-02',
            'exit_date' => '2026-01-02',
            'status' => 'paid',
            'calculated_amount' => 141512.00,
            'original_disbursed_amount' => 141512.00,
            'salary_used' => 3234.55,
            'rule_version' => 'benefit_rules_2026_v1',
            'snapshot' => [
                'data' => [
                    'basic_salary' => 3234.55,
                    'actual_months' => 354,
                    'actual_years' => 29.5,
                    'salary_details' => [
                        'salary' => 3234.55,
                        'decision_number' => '15 لسنة 2026',
                        'approval_date' => '2026-01-06',
                    ],
                ],
                'result' => [
                    'base_benefit' => 143128.84,
                    'final_benefit' => 143128.84,
                    'loan_deductions' => 0.0,
                    'secondment_deductions' => 1931.36,
                    'secondment_deduction_type' => 'unpaid_leave',
                    'secondment_deduction_label' => 'صافي متأخرات إجازة خاصة بدون مرتب',
                    'secondment_settlement' => [
                        'deduction_type' => 'unpaid_leave',
                        'deduction_label' => 'صافي متأخرات إجازة خاصة بدون مرتب',
                        'total_secondment_deduction' => 1931.36,
                    ],
                    'manual_deductions' => [
                        ['name' => 'فرق الاشتراكات الشهرية (7 أشهر)', 'amount' => 107.72, 'notes' => 'من 07-2025 حتى 01-2026'],
                    ],
                    'manual_deductions_total' => 107.72,
                    'total_deductions' => 2039.08,
                    'net_benefit' => 141089.76,
                ],
            ],
        ]);

        $this->post(route('benefits.claims.adjustments.store', $parentClaim->id), [
            'settlement_date' => '2026-03-10',
            'reason' => 'فروق قرار 691 لسنة 2026',
        ])->assertRedirect();

        $child = BenefitClaim::where('parent_claim_id', $parentClaim->id)->firstOrFail();

        $parentBd = $child->snapshot['parent_settlement_breakdown'] ?? ($child->calculation_snapshot['parent_settlement_breakdown'] ?? []);
        $this->assertEquals(2039.08, (float) ($parentBd['total_deductions'] ?? 0));
        $this->assertEquals(1931.36, (float) ($parentBd['secondment_deductions'] ?? 0));
        $this->assertEquals(107.72, (float) ($parentBd['manual_deductions_total'] ?? 0));
        $this->assertEquals(0.0, (float) ($child->snapshot['result']['total_deductions'] ?? 0));
        $this->assertEquals(14654.62, (float) ($child->snapshot['result']['final_benefit'] ?? 0));
        $this->assertEquals(14654.62, (float) $child->calculated_amount);

        $showRes = $this->get(route('benefits.claims.show', $child));
        $showRes->assertOk();
        $showRes->assertSee('2,039.08');
        $showRes->assertSee('1,931.36');
        $showRes->assertSee('107.72');
        $showRes->assertSee('158,205.70');
        $showRes->assertSee('14,654.62');

        $dossierRes = $this->get(route('benefits.claims.dossier', $child));
        $dossierRes->assertOk();
        $dossierRes->assertSee('14,654.62');
    }

    public function test_minimal_legacy_adjustment_stub_does_not_leak_parent_salary_across_show_dossier_and_pdf(): void
    {
        $member = $this->seedMember581();

        $parentClaim = BenefitClaim::create([
            'member_id' => $member->id,
            'claim_type' => 'original',
            'case_type' => 'retirement',
            'reason' => 'بلوغ سن التقاعد',
            'settlement_date' => '2026-01-02',
            'exit_date' => '2026-01-02',
            'status' => 'paid',
            'calculated_amount' => 141512.00,
            'original_disbursed_amount' => 141512.00,
            'salary_used' => 3140.34,
            'rule_version' => 'benefit_rules_2026_v1',
            'snapshot' => [
                'data' => [
                    'basic_salary' => 3140.34,
                    'actual_months' => 354,
                    'actual_years' => 29.5,
                    'salary_details' => [
                        'salary' => 3140.34,
                        'title' => 'الأجر الوظيفي في 01-07-2023',
                        'decision_number' => '2278 لسنة 2024',
                        'approval_date' => '2024-09-19',
                    ],
                ],
                'result' => [
                    'base_benefit' => 136920.97,
                    'final_benefit' => 136920.97,
                    'total_deductions' => 2039.08,
                    'secondment_deductions' => 1931.36,
                    'manual_deductions' => [
                        ['name' => 'فرق الاشتراكات', 'amount' => 107.72],
                    ],
                    'manual_deductions_total' => 107.72,
                    'net_benefit' => 134881.89,
                ],
            ],
        ]);

        // لقطة تسوية قديمة مصغرة تحتوي فقط على القيم القياسية في retroactive_entitlement + difference_summary دون snapshot['data'] أو post_calculation/new_calculation
        $stubChild = BenefitClaim::create([
            'member_id' => $member->id,
            'claim_type' => 'adjustment',
            'parent_claim_id' => $parentClaim->id,
            'case_type' => 'retirement',
            'reason' => 'فروق قرار 691 لسنة 2026',
            'settlement_date' => '2026-03-10',
            'status' => 'submitted',
            'calculated_amount' => 14654.62,
            'rule_version' => 'benefit_rules_2026_v1',
            'historical_entry_mode' => false,
            'snapshot' => [
                'retroactive_entitlement' => [
                    'is_eligible' => true,
                    'post_amendment_salary' => 3575.27,
                    'post_amendment_decision' => '691 لسنة 2026',
                    'post_amendment_approval_date' => '2026-03-09',
                    'post_amendment_net' => 156166.62,
                ],
                'difference_summary' => [
                    'original_paid' => 141512.00,
                    'new_calculated' => 156166.62,
                    'difference_due' => 14654.62,
                ],
            ],
        ]);

        $showRes = $this->get(route('benefits.claims.show', $stubChild));
        $showRes->assertOk();
        $showRes->assertSee('3,575.27');
        $showRes->assertSee('691 لسنة 2026');
        $showRes->assertDontSee('3,140.34');
        $showRes->assertDontSee('2278 لسنة 2024');
        $showRes->assertDontSee('136,920.97');

        $dossierRes = $this->get(route('benefits.claims.dossier', $stubChild));
        $dossierRes->assertOk();
        $dossierRes->assertSee('3,575.27');
        $dossierRes->assertSee('691 لسنة 2026');
        $dossierRes->assertDontSee('3,140.34');
        $dossierRes->assertDontSee('2278 لسنة 2024');

        $pdfRes = $this->get(route('benefits.claims.pdf', $stubChild));
        $pdfRes->assertOk();
        $pdfRes->assertHeader('Content-Type', 'application/pdf');

        $controller = app(\App\Http\Controllers\BenefitClaimController::class);
        $resolver = new \ReflectionMethod($controller, 'resolveClaimSnapshotDataAndResult');
        $resolver->setAccessible(true);
        $resolved = $resolver->invoke($controller, $stubChild->fresh(['member', 'parentClaim']));

        $pdfHtml = view('benefits.claims.pdf', [
            'claim' => $stubChild->fresh(['member', 'creator', 'approver', 'bylawVersion', 'actuarialStudy', 'parentClaim']),
            'data' => $resolved['data'],
            'result' => $resolved['result'],
        ])->render();

        $this->assertStringContainsString('3,575.27', $pdfHtml);
        $this->assertStringContainsString('691 لسنة 2026', $pdfHtml);
        $this->assertStringNotContainsString('3,140.34', $pdfHtml);
        $this->assertStringNotContainsString('2278 لسنة 2024', $pdfHtml);
    }
}
