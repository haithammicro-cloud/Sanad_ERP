<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Bank;
use App\Models\BenefitClaim;
use App\Models\BenefitVoucher;
use App\Models\Check;
use App\Models\Checkbook;
use App\Models\Member;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * P1-1d: تسلسل شيكات الورثة المتعددين ورقم متوقع لكل وريث.
 */
class MultipleHeirsCheckSequenceTest extends TestCase
{
    use RefreshDatabase;

    private Bank $bank;

    protected function setUp(): void
    {
        parent::setUp();

        Account::create(['code' => '1101', 'name' => 'البنك', 'type' => 'asset', 'is_active' => true]);
        Account::create(['code' => '5101', 'name' => 'المزايا التأمينية', 'type' => 'expense', 'is_active' => true]);

        $this->bank = Bank::create([
            'name' => 'بنك اختبار تسلسل الورثة',
            'branch' => 'الفرع الرئيسي',
            'account_type' => 'جاري',
            'account_number' => 'ACC-HEIRS-0001',
            'iban' => 'EG00HEIRS000000000001',
            'current_balance' => 5000000,
        ]);
    }

    private function makeMember(): Member
    {
        return Member::create([
            'national_id' => (string) random_int(29002010000000, 29002019999999),
            'name' => 'عضو اختبار تسلسل الورثة',
            'join_date' => '2020-01-01',
            'hiring_date' => '2020-01-01',
            'birth_date' => '1960-01-01',
            'basic_salary' => 10000,
        ]);
    }

    private function makeApprovedClaim(float $amount): BenefitClaim
    {
        return BenefitClaim::create([
            'member_id' => $this->makeMember()->id,
            'case_type' => 'retirement',
            'reason' => 'بلوغ سن التقاعد القانوني',
            'settlement_date' => '2026-09-05',
            'status' => 'approved',
            'calculated_amount' => $amount,
            'rule_version' => 'benefit_rules_2026_v1',
            'snapshot' => ['result' => ['final_benefit' => $amount]],
        ]);
    }

    /**
     * @param  array<int, string>  $numbers
     */
    private function makeBook(string $bookNumber, array $numbers): Checkbook
    {
        $book = Checkbook::create([
            'bank_id' => $this->bank->id,
            'bank_name' => $this->bank->name,
            'book_number' => $bookNumber,
            'start_check_number' => (string) reset($numbers),
            'end_check_number' => (string) end($numbers),
            'total_checks' => count($numbers),
            'status' => 'active',
        ]);

        foreach ($numbers as $number) {
            Check::create([
                'bank_id' => $this->bank->id,
                'checkbook_id' => $book->id,
                'check_number' => (string) $number,
                'status' => 'available',
            ]);
        }

        return $book;
    }

    public function test_three_heirs_receive_consecutive_checks_in_display_order(): void
    {
        $claim = $this->makeApprovedClaim(3000);
        $book = $this->makeBook('BOOK-HEIRS-001', ['CHK-7001', 'CHK-7002', 'CHK-7003', 'CHK-7004']);

        $this->post(route('benefits.claims.pay', $claim), [
            'payment_method' => 'cheque',
            'check_mode' => 'multiple',
            'checkbook_id' => $book->id,
            'payment_date' => '2026-09-05',
            'beneficiaries' => [
                ['name' => 'الوريث الأول', 'relationship' => 'ابن', 'amount' => 1000, 'expected_check_number' => '7001'],
                ['name' => 'الوريث الثاني', 'relationship' => 'ابنة', 'amount' => 1500, 'expected_check_number' => 'CHK-7002'],
                ['name' => 'الوريث الثالث', 'relationship' => 'زوجة', 'amount' => 500, 'expected_check_number' => '7003'],
            ],
        ])->assertRedirect();

        $this->assertDatabaseHas('benefit_claims', ['id' => $claim->id, 'status' => 'paid']);

        $issued = Check::where('checkbook_id', $book->id)
            ->where('status', 'issued')
            ->orderByRaw('CAST(check_number AS UNSIGNED) ASC')
            ->get();

        $this->assertCount(3, $issued);
        $this->assertSame(['CHK-7001', 'CHK-7002', 'CHK-7003'], $issued->pluck('check_number')->all());
        $this->assertSame(['الوريث الأول', 'الوريث الثاني', 'الوريث الثالث'], $issued->pluck('beneficiary_name')->all());
        $this->assertSame([1000.0, 1500.0, 500.0], $issued->pluck('amount')->map(fn ($a) => (float) $a)->all());
        $this->assertSame('available', Check::where('checkbook_id', $book->id)->where('check_number', 'CHK-7004')->value('status'));

        // سند واحد بإجمالي الميزة + سند ميزة يشير إلى أول شيك
        $this->assertSame(1, Voucher::where('benefit_claim_id', $claim->id)->count());
        $this->assertSame(3000.0, (float) Voucher::where('benefit_claim_id', $claim->id)->value('amount'));
        $this->assertDatabaseHas('benefit_vouchers', [
            'benefit_claim_id' => $claim->id,
            'cheque_number' => 'CHK-7001',
            'status' => 'paid',
        ]);

        // لقطة المطالبة تجمّد كل الشيكات الصادرة بترتيبها
        $snapshot = $claim->fresh()->snapshot;
        $this->assertCount(3, $snapshot['issued_checks']);
        $this->assertSame(['CHK-7001', 'CHK-7002', 'CHK-7003'], array_column($snapshot['issued_checks'], 'check_number'));
    }

    public function test_a_wrong_number_for_the_middle_heir_rolls_back_all_checks(): void
    {
        $claim = $this->makeApprovedClaim(3000);
        $book = $this->makeBook('BOOK-HEIRS-002', ['CHK-7001', 'CHK-7002', 'CHK-7003']);

        $response = $this->post(route('benefits.claims.pay', $claim), [
            'payment_method' => 'cheque',
            'check_mode' => 'multiple',
            'checkbook_id' => $book->id,
            'payment_date' => '2026-09-05',
            'beneficiaries' => [
                ['name' => 'الوريث الأول', 'amount' => 1000, 'expected_check_number' => '7001'],
                // الشيك التالي فعلياً 7002 وليس 7009
                ['name' => 'الوريث الثاني', 'amount' => 1500, 'expected_check_number' => '7009'],
                ['name' => 'الوريث الثالث', 'amount' => 500, 'expected_check_number' => '7003'],
            ],
        ]);

        $response->assertSessionHasErrors('error');
        $error = session('errors')->first('error');
        $this->assertStringContainsString('الوريث الثاني', $error);
        $this->assertStringContainsString('لا يطابق', $error);

        // تراجع كامل: لا صرف ولا سندات ولا شيكات مستهلكة
        $this->assertDatabaseHas('benefit_claims', ['id' => $claim->id, 'status' => 'approved']);
        $this->assertSame(0, Voucher::where('benefit_claim_id', $claim->id)->count());
        $this->assertSame(0, BenefitVoucher::where('benefit_claim_id', $claim->id)->count());
        $this->assertSame(3, Check::where('checkbook_id', $book->id)->where('status', 'available')->count());
        $this->assertSame(0, Check::where('checkbook_id', $book->id)->where('status', 'issued')->count());
    }

    public function test_duplicate_expected_numbers_between_heirs_are_rejected_before_any_check_is_issued(): void
    {
        $claim = $this->makeApprovedClaim(2000);
        $book = $this->makeBook('BOOK-HEIRS-003', ['CHK-7101', 'CHK-7102']);

        $response = $this->post(route('benefits.claims.pay', $claim), [
            'payment_method' => 'cheque',
            'check_mode' => 'multiple',
            'checkbook_id' => $book->id,
            'payment_date' => '2026-09-05',
            'beneficiaries' => [
                ['name' => 'الوريث الأول', 'amount' => 1000, 'expected_check_number' => '7101'],
                // نفس الرقم مطبَّعاً (البادئة والأصفار لا تُغيّر الرقم الفعلي)
                ['name' => 'الوريث الثاني', 'amount' => 1000, 'expected_check_number' => 'CHK-07101'],
            ],
        ]);

        $response->assertSessionHasErrors('error');
        $this->assertStringContainsString('مكرر', session('errors')->first('error'));

        $this->assertDatabaseHas('benefit_claims', ['id' => $claim->id, 'status' => 'approved']);
        $this->assertSame(0, Voucher::where('benefit_claim_id', $claim->id)->count());
        $this->assertSame(2, Check::where('checkbook_id', $book->id)->where('status', 'available')->count());
    }

    public function test_heirs_on_different_checkbooks_each_get_that_books_next_number(): void
    {
        $claim = $this->makeApprovedClaim(2000);
        $bookA = $this->makeBook('BOOK-HEIRS-A', ['CHK-8001', 'CHK-8002']);
        $bookB = $this->makeBook('BOOK-HEIRS-B', ['CHK-9001', 'CHK-9002']);

        // الوريث الأول على الدفتر B ثم الثاني على الدفتر A (عكس ترتيب الإنشاء)
        $this->post(route('benefits.claims.pay', $claim), [
            'payment_method' => 'cheque',
            'check_mode' => 'multiple',
            'checkbook_id' => $bookA->id,
            'payment_date' => '2026-09-05',
            'beneficiaries' => [
                ['name' => 'وريث الدفتر ب', 'amount' => 1200, 'checkbook_id' => $bookB->id, 'expected_check_number' => '9001'],
                ['name' => 'وريث الدفتر أ', 'amount' => 800, 'checkbook_id' => $bookA->id, 'expected_check_number' => '8001'],
            ],
        ])->assertRedirect();

        $this->assertDatabaseHas('checks', [
            'checkbook_id' => $bookB->id,
            'check_number' => 'CHK-9001',
            'status' => 'issued',
            'beneficiary_name' => 'وريث الدفتر ب',
        ]);
        $this->assertDatabaseHas('checks', [
            'checkbook_id' => $bookA->id,
            'check_number' => 'CHK-8001',
            'status' => 'issued',
            'beneficiary_name' => 'وريث الدفتر أ',
        ]);
        $this->assertSame('available', Check::where('checkbook_id', $bookB->id)->where('check_number', 'CHK-9002')->value('status'));
        $this->assertSame('available', Check::where('checkbook_id', $bookA->id)->where('check_number', 'CHK-8002')->value('status'));
    }
}
