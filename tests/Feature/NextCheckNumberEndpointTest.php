<?php

namespace Tests\Feature;

use App\Models\Bank;
use App\Models\Check;
use App\Models\Checkbook;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * P1-1c: عرض الرقم التالي للشيك للقراءة فقط + تحديثه عند تغيير الدفتر.
 */
class NextCheckNumberEndpointTest extends TestCase
{
    use RefreshDatabase;

    private Bank $bank;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bank = Bank::create([
            'name' => 'بنك اختبار الرقم التالي',
            'branch' => 'الفرع الرئيسي',
            'account_type' => 'جاري',
            'account_number' => 'ACC-NEXT-0001',
            'iban' => 'EG00NEXT000000000001',
            'current_balance' => 500000,
        ]);
    }

    private function makeBook(string $bookNumber, array $numbers, array $statuses = []): Checkbook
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

        foreach ($numbers as $index => $number) {
            Check::create([
                'bank_id' => $this->bank->id,
                'checkbook_id' => $book->id,
                'check_number' => (string) $number,
                'status' => $statuses[$index] ?? 'available',
            ]);
        }

        return $book;
    }

    public function test_endpoint_returns_the_actual_next_available_check_number_and_remaining_count(): void
    {
        $book = $this->makeBook('BOOK-NEXT-001', [1001, 1002, 1003, 1004], [
            'used', 'available', 'available', 'cancelled',
        ]);

        $response = $this->getJson(route('checkbooks.next_check_number', $book));

        $response->assertOk()->assertJson([
            'checkbook_id' => $book->id,
            'checkbook_number' => 'BOOK-NEXT-001',
            'check_number' => '1002',
            'remaining' => 2,
            'available' => true,
        ]);
    }

    public function test_endpoint_returns_unavailable_payload_when_the_book_is_exhausted(): void
    {
        $book = $this->makeBook('BOOK-NEXT-002', [2001, 2002], ['used', 'cancelled']);

        $this->getJson(route('checkbooks.next_check_number', $book))
            ->assertOk()
            ->assertJson([
                'check_number' => null,
                'remaining' => 0,
                'available' => false,
            ]);
    }

    public function test_endpoint_never_returns_a_check_from_another_book(): void
    {
        $targetBook = $this->makeBook('BOOK-NEXT-003', [3001], ['used']);
        $this->makeBook('BOOK-NEXT-004', [3002], ['available']);

        $this->getJson(route('checkbooks.next_check_number', $targetBook))
            ->assertOk()
            ->assertJson([
                'check_number' => null,
                'available' => false,
            ]);
    }

    public function test_endpoint_requires_check_view_or_benefit_pay_permission(): void
    {
        $book = $this->makeBook('BOOK-NEXT-005', [4001], ['available']);

        // مستخدم بلا أي صلاحية
        $blocked = User::factory()->create();
        $this->actingAs($blocked);
        $this->getJson(route('checkbooks.next_check_number', $book))->assertForbidden();

        // صلاحية صرف المزايا وحدها تكفي (شاشة الصرف لا تشترط صلاحية إدارة الشيكات)
        $role = Role::firstOrCreate(['name' => 'benefit_payer'], ['display_name' => 'Benefit Payer']);
        $payPerm = Permission::firstOrCreate(['name' => 'benefits.pay'], ['display_name' => 'benefits.pay']);
        $role->permissions()->sync([$payPerm->id]);

        $payer = User::factory()->create();
        $payer->roles()->attach($role->id);
        $this->actingAs($payer);

        $this->getJson(route('checkbooks.next_check_number', $book))
            ->assertOk()
            ->assertJson(['check_number' => '4001']);
    }

    public function test_endpoint_returns_a_batch_of_consecutive_numbers_for_heir_distribution(): void
    {
        $book = $this->makeBook('BOOK-NEXT-007', [6001, 6002, 6003, 6004, 6005], [
            'used', 'available', 'cancelled', 'available', 'available',
        ]);

        $this->getJson(route('checkbooks.next_check_number', ['checkbook' => $book->id, 'limit' => 3]))
            ->assertOk()
            ->assertJson([
                'check_number' => '6002',
                'numbers' => ['6002', '6004', '6005'],
                'remaining' => 3,
                'available' => true,
            ]);
    }

    public function test_endpoint_caps_the_requested_batch_size(): void
    {
        $book = $this->makeBook('BOOK-NEXT-008', [6101, 6102], ['available', 'available']);

        // أي قيمة خارج النطاق تُقصّ إلى حد آمن بدل إرجاع عدد ضخم من الأرقام
        $this->getJson(route('checkbooks.next_check_number', ['checkbook' => $book->id, 'limit' => 99999]))
            ->assertOk()
            ->assertJson(['numbers' => ['6101', '6102']]);

        $this->getJson(route('checkbooks.next_check_number', ['checkbook' => $book->id, 'limit' => 0]))
            ->assertOk()
            ->assertJson(['numbers' => ['6101']]);
    }

    public function test_partial_renders_a_read_only_field_wired_to_the_endpoint(): void
    {
        $book = $this->makeBook('BOOK-NEXT-006', [5001], ['available']);

        $view = $this->view('benefits.partials.expected_check_number');

        $view->assertSee('name="expected_check_number"', false);
        $view->assertSee('readonly', false);
        $view->assertSee('id="expectedCheckNumberInput"', false);
        $view->assertSee("document.getElementById('mainCheckbookId')", false);
        $view->assertSee(route('checkbooks.next_check_number', ['checkbook' => '__CHECKBOOK__']), false);
        $view->assertSee("urlTemplate.replace('__CHECKBOOK__'", false);
    }

    public function test_partial_injects_a_read_only_expected_number_for_each_heir_row(): void
    {
        $view = $this->view('benefits.partials.expected_check_number');

        // P1-1d: عمود الورثة يُبنى ديناميكياً فوق صفوف #heirsTbody دون تعديل شاشة المطالبة
        $view->assertSee('heirsTbody', false);
        $view->assertSee('heirRows', false);
        $view->assertSee('heir-expected-check', false);
        $view->assertSee("field.name = 'beneficiaries[' + index + '][expected_check_number]';", false);
        $view->assertSee("+ '?limit=' + limit", false);
        $view->assertSee('MutationObserver', false);
    }
}
