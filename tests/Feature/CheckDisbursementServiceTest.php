<?php

namespace Tests\Feature;

use App\Models\Bank;
use App\Models\Check;
use App\Models\Checkbook;
use App\Services\CheckDisbursementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

/**
 * P1-1a: الشيك التسلسلي — التحقق من الرقم المتوقع في CheckDisbursementService::issueCheck()
 */
class CheckDisbursementServiceTest extends TestCase
{
    use RefreshDatabase;

    private Bank $bank;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bank = Bank::create([
            'name' => 'بنك اختبار الشيكات',
            'branch' => 'الفرع الرئيسي',
            'account_type' => 'جاري',
            'account_number' => 'ACC-CHK-9001',
            'iban' => 'EG00CHK0000000009001',
            'current_balance' => 1000000,
        ]);
    }

    private function makeBook(string $bookNumber, string $start, string $end, int $total): Checkbook
    {
        return Checkbook::create([
            'bank_id' => $this->bank->id,
            'bank_name' => $this->bank->name,
            'book_number' => $bookNumber,
            'start_check_number' => $start,
            'end_check_number' => $end,
            'total_checks' => $total,
            'status' => 'active',
        ]);
    }

    private function service(): CheckDisbursementService
    {
        return app(CheckDisbursementService::class);
    }

    public function test_matching_expected_number_with_leading_zeros_issues_the_next_check(): void
    {
        $book = $this->makeBook('BOOK-CHK-300', '3001', '3003', 3);

        foreach (['3001', '3002', '3003'] as $number) {
            Check::create([
                'bank_id' => $this->bank->id,
                'checkbook_id' => $book->id,
                'check_number' => $number,
                'status' => 'available',
            ]);
        }

        // الرقم المتوقع يصل من الشاشة بأصفار بادئة — يجب ألا يفشل التطابق
        $issued = $this->service()->issueCheck(
            checkbook: $book,
            amount: 1500.75,
            beneficiaryName: 'مستفيد اختبار الرقم',
            expectedCheckNumber: '0003001'
        );

        $this->assertSame('3001', $issued->check_number);
        $this->assertSame('issued', $issued->status);
        $this->assertEquals(1500.75, (float) $issued->amount);
        $this->assertSame('مستفيد اختبار الرقم', $issued->beneficiary_name);

        // بقية الشيكات لم تُمسّ
        $this->assertSame(2, Check::where('checkbook_id', $book->id)->where('status', 'available')->count());
        $this->assertSame('available', Check::where('checkbook_id', $book->id)->where('check_number', '3002')->value('status'));
        $this->assertSame('active', $book->fresh()->status);
    }

    public function test_prefixed_check_number_matches_expected_without_prefix(): void
    {
        $book = $this->makeBook('BOOK-CHK-400', 'CHK-0042', 'CHK-0042', 1);

        Check::create([
            'bank_id' => $this->bank->id,
            'checkbook_id' => $book->id,
            'check_number' => 'CHK-0042',
            'status' => 'available',
        ]);

        $issued = $this->service()->issueCheck(
            checkbook: $book,
            amount: 200,
            beneficiaryName: 'مستفيد شيك مُرقّم',
            expectedCheckNumber: '42'
        );

        $this->assertSame('CHK-0042', $issued->check_number);
        $this->assertSame('issued', $issued->status);

        // الدفتر الوحيد نفدت أوراقه
        $this->assertSame('exhausted', $book->fresh()->status);
    }

    public function test_wrong_expected_number_throws_and_leaves_the_book_completely_untouched(): void
    {
        $book = $this->makeBook('BOOK-CHK-500', '5001', '5003', 3);

        foreach (['5001', '5002', '5003'] as $number) {
            Check::create([
                'bank_id' => $this->bank->id,
                'checkbook_id' => $book->id,
                'check_number' => $number,
                'status' => 'available',
            ]);
        }

        try {
            $this->service()->issueCheck(
                checkbook: $book,
                amount: 999,
                beneficiaryName: 'مستفيد رقم خاطئ',
                expectedCheckNumber: '5003'
            );
            $this->fail('كان يجب أن يرمي استثناءً عند عدم تطابق الرقم المتوقع.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('5003', $e->getMessage());
            $this->assertStringContainsString('5001', $e->getMessage());
        }

        // لا شيك استُهلك ولا بيانات كُتبت ولا حالة الدفتر تغيّرت
        $this->assertSame(3, Check::where('checkbook_id', $book->id)->where('status', 'available')->count());
        $this->assertSame(0, Check::where('checkbook_id', $book->id)->whereNotNull('amount')->count());
        $this->assertSame(0, Check::where('checkbook_id', $book->id)->whereNotNull('beneficiary_name')->count());
        $this->assertSame('active', $book->fresh()->status);
    }

    public function test_exhausted_book_throws_before_any_number_comparison(): void
    {
        $book = $this->makeBook('BOOK-CHK-600', '6001', '6001', 1);

        Check::create([
            'bank_id' => $this->bank->id,
            'checkbook_id' => $book->id,
            'check_number' => '6001',
            'status' => 'used',
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('نفدت الشيكات المتاحة');

        $this->service()->issueCheck(
            checkbook: $book,
            amount: 100,
            beneficiaryName: 'مستفيد دفتر منتهٍ',
            expectedCheckNumber: '6001'
        );
    }

    public function test_omitting_expected_number_keeps_the_previous_behavior(): void
    {
        $book = $this->makeBook('BOOK-CHK-700', '7001', '7002', 2);

        foreach (['7001', '7002'] as $number) {
            Check::create([
                'bank_id' => $this->bank->id,
                'checkbook_id' => $book->id,
                'check_number' => $number,
                'status' => 'available',
            ]);
        }

        $issued = $this->service()->issueCheck(
            checkbook: $book->id,
            amount: 50,
            beneficiaryName: 'مستفيد بدون رقم متوقع'
        );

        $this->assertSame('7001', $issued->check_number);
        $this->assertSame('issued', $issued->status);
        $this->assertSame(1, Check::where('checkbook_id', $book->id)->where('status', 'available')->count());
    }

    public function test_next_available_number_is_exactly_what_issue_check_will_issue(): void
    {
        $book = $this->makeBook('BOOK-CHK-800', '8001', '8004', 4);

        foreach (['8001', '8002', '8003', '8004'] as $index => $number) {
            Check::create([
                'bank_id' => $this->bank->id,
                'checkbook_id' => $book->id,
                'check_number' => $number,
                'status' => $index === 0 ? 'used' : 'available',
            ]);
        }

        $this->assertSame('8002', $this->service()->nextAvailableCheckNumber($book));
        $this->assertSame(3, $this->service()->remainingAvailableChecks($book));

        $issued = $this->service()->issueCheck(
            checkbook: $book,
            amount: 10,
            beneficiaryName: 'مستفيد التحقق من الرقم المعروض',
            expectedCheckNumber: $this->service()->nextAvailableCheckNumber($book)
        );

        $this->assertSame('8002', $issued->check_number);
        $this->assertSame('8003', $this->service()->nextAvailableCheckNumber($book));
        $this->assertSame(2, $this->service()->remainingAvailableChecks($book));
    }

    public function test_next_available_number_returns_null_for_an_exhausted_book(): void
    {
        $book = $this->makeBook('BOOK-CHK-900', '9001', '9002', 2);

        foreach (['9001', '9002'] as $number) {
            Check::create([
                'bank_id' => $this->bank->id,
                'checkbook_id' => $book->id,
                'check_number' => $number,
                'status' => 'used',
            ]);
        }

        $this->assertNull($this->service()->nextAvailableCheckNumber($book));
        $this->assertSame(0, $this->service()->remainingAvailableChecks($book));
    }

    public function test_manual_check_selection_disallowed_when_enable_manual_check_selection_is_false(): void
    {
        \App\Models\Setting::updateOrCreate(
            ['key' => 'enable_manual_check_selection'],
            ['value' => '0', 'display_name' => 'السماح بالاختيار اليدوي لرقم الشيك']
        );

        $book = $this->makeBook('BOOK-CHK-950', '9501', '9505', 5);
        foreach (['9501', '9502', '9503', '9504', '9505'] as $number) {
            Check::create([
                'bank_id' => $this->bank->id,
                'checkbook_id' => $book->id,
                'check_number' => $number,
                'status' => 'available',
            ]);
        }

        // إرسال رقم شيك غير متسلسل يدوياً عند تعطيل الاختيار اليدوي يطلق استثناء
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('تم تعطيل التحديد اليدوي للشيكات لائحياً');

        $this->service()->issueCheck(
            checkbook: $book,
            amount: 500,
            beneficiaryName: 'مستفيد يدوي مرفوض',
            manualCheckNumber: '9504'
        );
    }

    public function test_manual_check_selection_allowed_when_enable_manual_check_selection_is_true(): void
    {
        \App\Models\Setting::updateOrCreate(
            ['key' => 'enable_manual_check_selection'],
            ['value' => '1', 'display_name' => 'السماح بالاختيار اليدوي لرقم الشيك']
        );

        $book = $this->makeBook('BOOK-CHK-960', '9601', '9605', 5);
        foreach (['9601', '9602', '9603', '9604', '9605'] as $number) {
            Check::create([
                'bank_id' => $this->bank->id,
                'checkbook_id' => $book->id,
                'check_number' => $number,
                'status' => 'available',
            ]);
        }

        // اختيار رقم شيك محدد يدوياً ينجح عند تفعيل القاعدة
        $issued = $this->service()->issueCheck(
            checkbook: $book,
            amount: 750,
            beneficiaryName: 'مستفيد يدوي مقبول',
            manualCheckNumber: '9603'
        );

        $this->assertSame('9603', $issued->check_number);
        $this->assertSame('issued', $issued->status);
        $this->assertSame('available', Check::where('checkbook_id', $book->id)->where('check_number', '9601')->value('status'));
    }
}
