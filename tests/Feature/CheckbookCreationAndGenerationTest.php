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

class CheckbookCreationAndGenerationTest extends TestCase
{
    use RefreshDatabase;

    protected User $managerUser;
    protected Bank $bank;

    protected function setUp(): void
    {
        parent::setUp();

        $issuePerm = Permission::firstOrCreate(['name' => 'checks.issue'], ['display_name' => 'Issue Checks']);
        $managerRole = Role::firstOrCreate(['name' => 'check_manager'], ['display_name' => 'Check Manager']);
        $managerRole->permissions()->sync([$issuePerm->id]);

        $this->managerUser = User::factory()->create();
        $this->managerUser->roles()->attach($managerRole->id);

        $this->bank = Bank::create([
            'name' => 'بنك التنمية والائتمان',
            'branch' => 'الفرع الرئيسي',
            'account_number' => 'ACC-998877',
            'account_type' => 'جاري',
            'iban' => 'EG99DEV00000000000099',
            'current_balance' => 500000,
        ]);
    }

    public function test_create_screen_displays_registered_banks(): void
    {
        $this->actingAs($this->managerUser);

        $response = $this->get(route('checkbooks.create'));

        $response->assertOk();
        $response->assertSee('فتح دفتر شيكات جديد وتوليد التسلسل');
        $response->assertSee('بنك التنمية والائتمان');
        $response->assertSee('ACC-998877');
    }

    public function test_store_generates_checkbook_and_checks_automatically(): void
    {
        $this->actingAs($this->managerUser);

        $response = $this->post(route('checkbooks.store'), [
            'bank_id' => $this->bank->id,
            'start_check_number' => '2001',
            'end_check_number' => '2010',
        ]);

        $response->assertRedirect(route('checkbooks.index'));
        $response->assertSessionHas('success');

        $checkbook = Checkbook::where('bank_id', $this->bank->id)->first();
        $this->assertNotNull($checkbook);
        $this->assertEquals('2001', $checkbook->start_check_number);
        $this->assertEquals('2010', $checkbook->end_check_number);
        $this->assertEquals(10, $checkbook->total_checks);
        $this->assertEquals('active', $checkbook->status);
        $this->assertStringStartsWith("BK-{$this->bank->id}-", $checkbook->book_number);

        // Verify individual Check records
        $this->assertEquals(10, $checkbook->checks()->count());
        $this->assertEquals(10, Check::where('bank_id', $this->bank->id)->where('status', 'available')->count());

        $firstCheck = Check::where('bank_id', $this->bank->id)->where('check_number', '2001')->first();
        $lastCheck = Check::where('bank_id', $this->bank->id)->where('check_number', '2010')->first();
        $this->assertNotNull($firstCheck);
        $this->assertNotNull($lastCheck);
        $this->assertEquals('available', $firstCheck->status);
    }

    public function test_store_supports_custom_book_number(): void
    {
        $this->actingAs($this->managerUser);

        $response = $this->post(route('checkbooks.store'), [
            'bank_id' => $this->bank->id,
            'book_number' => 'CUSTOM-BK-001',
            'start_check_number' => '3001',
            'end_check_number' => '3005',
        ]);

        $response->assertRedirect(route('checkbooks.index'));

        $checkbook = Checkbook::where('book_number', 'CUSTOM-BK-001')->first();
        $this->assertNotNull($checkbook);
        $this->assertEquals(5, $checkbook->total_checks);
        $this->assertEquals(5, $checkbook->checks()->count());
    }

    public function test_store_rejects_duplicate_check_numbers_for_same_bank(): void
    {
        $this->actingAs($this->managerUser);

        // First generation 1001-1005
        $this->post(route('checkbooks.store'), [
            'bank_id' => $this->bank->id,
            'start_check_number' => '1001',
            'end_check_number' => '1005',
        ]);

        // Attempt overlapping generation 1005-1010
        $response = $this->post(route('checkbooks.store'), [
            'bank_id' => $this->bank->id,
            'start_check_number' => '1005',
            'end_check_number' => '1010',
        ]);

        $response->assertSessionHasErrors(['error']);
        $this->assertEquals(1, Checkbook::where('bank_id', $this->bank->id)->count());
        $this->assertEquals(5, Check::where('bank_id', $this->bank->id)->count());
    }

    public function test_store_rejects_invalid_range_when_end_is_smaller_than_start(): void
    {
        $this->actingAs($this->managerUser);

        $response = $this->post(route('checkbooks.store'), [
            'bank_id' => $this->bank->id,
            'start_check_number' => '5000',
            'end_check_number' => '4000',
        ]);

        $response->assertSessionHasErrors(['error']);
        $this->assertEquals(0, Checkbook::where('bank_id', $this->bank->id)->count());
    }

    public function test_checkbook_index_and_show_accurately_reflect_issued_handed_over_and_cashed_checks_and_replace_controls(): void
    {
        $admin = $this->createSuperAdmin();
        $this->actingAs($admin);

        $this->post(route('checkbooks.store'), [
            'bank_id' => $this->bank->id,
            'book_number' => 'BK-STAT-01',
            'start_check_number' => '2001',
            'end_check_number' => '2005',
        ])->assertRedirect(route('checkbooks.index'));

        $book = Checkbook::where('book_number', 'BK-STAT-01')->firstOrFail();
        $checks = $book->checks()->orderByRaw('CAST(check_number AS UNSIGNED) ASC')->get();

        $checks[0]->update(['status' => 'issued', 'amount' => 5000, 'beneficiary_name' => 'مستفيد محرر']);
        $checks[1]->update(['status' => 'handed_over', 'amount' => 3000, 'beneficiary_name' => 'مستفيد مسلم']);
        $checks[2]->update(['status' => 'cashed', 'amount' => 2000, 'beneficiary_name' => 'مستفيد مصروف']);

        $indexResp = $this->get(route('checkbooks.index'))->assertOk();
        $loadedBooks = $indexResp->viewData('checkbooks');
        $row = $loadedBooks->firstWhere('id', $book->id);
        $this->assertSame(5, (int) $row->checks_count);
        $this->assertSame(2, (int) $row->available_checks_count);
        $this->assertSame(3, (int) $row->used_checks_count);
        $indexResp->assertSee('2004');

        $showResp = $this->get(route('checkbooks.show', $book))
            ->assertOk()
            ->assertSee('2 شيك')
            ->assertSee('3 شيك')
            ->assertSee('10,000.00')
            ->assertSee('محرر ومصدر (بالخزينة)')
            ->assertSee('تم تسليمه للمستفيد')
            ->assertSee('تم صرفه من البنك')
            ->assertSee('إلغاء / استبدال')
            ->assertSee('name="replacement_check_id"', false)
            ->assertSee('مصروف نهائياً');

        // استبدال الشيك المحرر (2001) يدوياً بالشيك (2005)
        $this->post(route('checks.replace', $checks[0]->id), [
            'checkbook_id' => $book->id,
            'replacement_check_id' => $checks[4]->id,
            'cancellation_reason' => 'تلف الورقة بعد التحرير',
            'beneficiary_name' => 'مستفيد محرر',
        ])->assertSessionHas('success');

        $book->refresh();
        $checks[0]->refresh();
        $checks[4]->refresh();

        $this->assertSame('cancelled', $checks[0]->status);
        $this->assertSame($checks[4]->id, $checks[0]->replaced_by_check_id);
        $this->assertSame('issued', $checks[4]->status);
        $this->assertSame(1, $book->checks()->where('status', 'available')->count());
        $this->assertSame(3, $book->checks()->whereIn('status', ['used', 'issued', 'handed_over', 'cashed'])->count());
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'checks.replace',
            'auditable_id' => $checks[0]->id,
        ]);

        // فحص تطابق تقرير الدفاتر البنكية وتقرير حركة الشيكات (/reports/checkbooks و /reports/checks)
        $repCheckbooks = $this->get(route('reports.checkbooks'))
            ->assertOk()
            ->assertSee('BK-STAT-01')
            ->assertSee('report-sortable-table')
            ->assertSee('#0f172a');
        $repBooksData = $repCheckbooks->viewData('checkbooks');
        $repBook = $repBooksData->firstWhere('id', $book->id);
        $this->assertSame(5, (int) $repBook->total_checks);
        $this->assertSame(1, (int) $repBook->available_checks);
        $this->assertSame(3, (int) $repBook->used_checks);
        $this->assertSame(1, (int) $repBook->cancelled_checks);

        $this->get(route('reports.checks', ['checkbook_id' => $book->id]))
            ->assertOk()
            ->assertSee('BK-STAT-01')
            ->assertSee('مستفيد محرر')
            ->assertSee('5,000.00 ج.م')
            ->assertSee('محرر ومصدر')
            ->assertSee('ملغي')
            ->assertSee('report-sortable-table');
    }
}
