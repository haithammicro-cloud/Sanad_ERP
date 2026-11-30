<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Bank;
use App\Models\BankStatement;
use App\Models\BankStatementLine;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class BankStatementExcelGridTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Bank $bank;

    protected BankStatement $statement;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::first() ?? User::factory()->create();

        Account::firstOrCreate(
            ['code' => '1101'],
            ['name' => 'حساب البنك الرئيسي', 'type' => 'asset', 'is_active' => true]
        );

        $this->bank = Bank::create([
            'name' => 'بنك مصر - الحساب الجاري',
            'account_number' => 'EG12345678901234567890',
            'account_type' => 'current',
            'iban' => 'EG123456789012345678901234567',
            'branch' => 'فرع قصر العيني',
            'current_balance' => 100000,
            'is_active' => true,
        ]);

        $this->statement = BankStatement::create([
            'bank_id' => $this->bank->id,
            'statement_number' => 'STMT-2026-TEST-01',
            'start_date' => '2026-04-01',
            'end_date' => '2026-04-30',
            'opening_balance' => 50000,
            'closing_balance' => 75000,
            'status' => 'open',
        ]);
    }

    public function test_workspace_view_displays_excel_grid_and_controls()
    {
        $response = $this->actingAs($this->user)
            ->get(route('bank_reconciliations.workspace', $this->statement->id));

        $response->assertStatus(200);
        $response->assertSee('جدول إدخال الحركات (نمط Excel)');
        $response->assertSee('excelGridTable');
        $response->assertSee('excelGridTbody');
        $response->assertSee('حفظ وتثبيت الحركات');
        $response->assertSee('استيراد من الحافظة');
    }

    public function test_add_bulk_lines_successfully_saves_multiple_transactions_from_grid()
    {
        $payload = [
            'lines' => [
                [
                    'transaction_date' => '2026-04-05',
                    'description' => 'صرف شيك مقاولات رقم 8821',
                    'reference_number' => 'CHK-8821',
                    'withdrawal' => 15000.50,
                    'deposit' => 0,
                ],
                [
                    'transaction_date' => '2026-04-10',
                    'description' => 'إيداع اشتراكات شهرية هيئة الطرق',
                    'reference_number' => 'DEP-2026-04',
                    'withdrawal' => 0,
                    'deposit' => 40000.00,
                ],
                [
                    'transaction_date' => '2026-04-20',
                    'description' => 'عمولة بنكية ودمغات',
                    'reference_number' => 'FEE-99',
                    'withdrawal' => 120.00,
                    'deposit' => 0,
                ],
                // صف فارغ يجب تجاهله تلقائياً
                [
                    'transaction_date' => '2026-04-01',
                    'description' => '',
                    'reference_number' => '',
                    'withdrawal' => 0,
                    'deposit' => 0,
                ],
            ],
        ];

        $response = $this->actingAs($this->user)
            ->post(route('bank_reconciliations.add_bulk_lines', $this->statement->id), $payload);

        $response->assertRedirect(route('bank_reconciliations.workspace', $this->statement->id));
        $response->assertSessionHas('success');

        // تم حفظ 3 حركات وتجاهل الحركة الفارغة
        $this->assertEquals(3, BankStatementLine::where('bank_statement_id', $this->statement->id)->count());

        $withdrawalLine = BankStatementLine::where('reference_number', 'CHK-8821')->first();
        $this->assertNotNull($withdrawalLine);
        $this->assertEquals(15000.50, $withdrawalLine->withdrawal);
        $this->assertEquals(0, $withdrawalLine->deposit);
        $this->assertEquals('2026-04-05', $withdrawalLine->transaction_date->format('Y-m-d'));

        $depositLine = BankStatementLine::where('reference_number', 'DEP-2026-04')->first();
        $this->assertNotNull($depositLine);
        $this->assertEquals(40000.00, $depositLine->deposit);
        $this->assertEquals(0, $depositLine->withdrawal);
    }

    public function test_add_bulk_lines_via_ajax_returns_json_response()
    {
        $payload = [
            'lines' => [
                [
                    'transaction_date' => '2026-04-12',
                    'description' => 'حركة تجريبية عبر AJAX',
                    'reference_number' => 'AJAX-01',
                    'withdrawal' => 500,
                    'deposit' => 0,
                ],
            ],
        ];

        $response = $this->actingAs($this->user)
            ->postJson(route('bank_reconciliations.add_bulk_lines', $this->statement->id), $payload);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'inserted_count' => 1,
        ]);

        $this->assertEquals(1, BankStatementLine::where('reference_number', 'AJAX-01')->count());
    }

    public function test_cannot_add_bulk_lines_to_closed_statement()
    {
        $this->statement->update(['status' => 'reconciled']);

        $payload = [
            'lines' => [
                [
                    'transaction_date' => '2026-04-12',
                    'description' => 'محاولة إضافة لكشف مقفل',
                    'reference_number' => 'FAIL-01',
                    'withdrawal' => 100,
                    'deposit' => 0,
                ],
            ],
        ];

        $response = $this->actingAs($this->user)
            ->post(route('bank_reconciliations.add_bulk_lines', $this->statement->id), $payload);

        $response->assertSessionHas('error');
        $this->assertEquals(0, BankStatementLine::where('reference_number', 'FAIL-01')->count());
    }

    public function test_update_single_line_in_bank_statement()
    {
        $line = BankStatementLine::create([
            'bank_statement_id' => $this->statement->id,
            'bank_id' => $this->bank->id,
            'transaction_date' => '2026-04-15',
            'description' => 'بيان قديم قبل التعديل',
            'reference_number' => 'REF-OLD',
            'withdrawal' => 1000,
            'deposit' => 0,
            'is_reconciled' => false,
        ]);

        $response = $this->actingAs($this->user)
            ->put(route('bank_reconciliations.update_line', [$this->statement->id, $line->id]), [
                'transaction_date' => '2026-04-16',
                'description' => 'بيان محدث بعد تصحيح الخطأ',
                'reference_number' => 'REF-NEW',
                'withdrawal' => 1500,
                'deposit' => 0,
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $line->refresh();
        $this->assertEquals('بيان محدث بعد تصحيح الخطأ', $line->description);
        $this->assertEquals('REF-NEW', $line->reference_number);
        $this->assertEquals(1500, $line->withdrawal);
        $this->assertEquals('2026-04-16', $line->transaction_date->format('Y-m-d'));
    }

    public function test_delete_single_line_from_bank_statement()
    {
        $line = BankStatementLine::create([
            'bank_statement_id' => $this->statement->id,
            'bank_id' => $this->bank->id,
            'transaction_date' => '2026-04-15',
            'description' => 'حركة خطأ سيتم حذفها',
            'reference_number' => 'DEL-01',
            'withdrawal' => 300,
            'deposit' => 0,
            'is_reconciled' => false,
        ]);

        $this->assertEquals(1, BankStatementLine::where('id', $line->id)->count());

        $response = $this->actingAs($this->user)
            ->delete(route('bank_reconciliations.delete_line', [$this->statement->id, $line->id]));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertEquals(0, BankStatementLine::where('id', $line->id)->count());
    }

    public function test_add_bulk_lines_rejects_invalid_date_format(): void
    {
        $payload = [
            'lines' => [
                [
                    'transaction_date' => 'not-a-date',
                    'description' => 'بيان بنكي',
                    'reference_number' => 'REF-001',
                    'withdrawal' => 100,
                    'deposit' => 0,
                ],
            ],
        ];

        $response = $this->actingAs($this->user)
            ->post(route('bank_reconciliations.add_bulk_lines', $this->statement->id), $payload);

        $response->assertSessionHasErrors(['lines.0.transaction_date']);
        $this->assertEquals(0, BankStatementLine::where('reference_number', 'REF-001')->count());
    }

    public function test_add_bulk_lines_rejects_negative_amounts(): void
    {
        $payload = [
            'lines' => [
                [
                    'transaction_date' => '2026-04-10',
                    'description' => 'بيان بنكي سالب',
                    'reference_number' => 'REF-NEG',
                    'withdrawal' => -50,
                    'deposit' => 0,
                ],
            ],
        ];

        $response = $this->actingAs($this->user)
            ->post(route('bank_reconciliations.add_bulk_lines', $this->statement->id), $payload);

        $response->assertSessionHasErrors(['lines.0.withdrawal']);
        $this->assertEquals(0, BankStatementLine::where('reference_number', 'REF-NEG')->count());
    }

    public function test_add_bulk_lines_rejects_excessive_lines_over_5000(): void
    {
        $lines = array_fill(0, 5001, [
            'transaction_date' => '2026-04-10',
            'description' => 'بيان متكرر',
            'reference_number' => 'REF-EXCESS',
            'withdrawal' => 10,
            'deposit' => 0,
        ]);

        $response = $this->actingAs($this->user)
            ->post(route('bank_reconciliations.add_bulk_lines', $this->statement->id), [
                'lines' => $lines,
            ]);

        $response->assertSessionHasErrors(['lines']);
        $this->assertEquals(0, BankStatementLine::where('reference_number', 'REF-EXCESS')->count());
    }

    public function test_add_bulk_lines_rejects_excessive_field_lengths(): void
    {
        $payload = [
            'lines' => [
                [
                    'transaction_date' => '2026-04-10',
                    'description' => str_repeat('أ', 256),
                    'reference_number' => str_repeat('R', 101),
                    'withdrawal' => 10,
                    'deposit' => 0,
                ],
            ],
        ];

        $response = $this->actingAs($this->user)
            ->post(route('bank_reconciliations.add_bulk_lines', $this->statement->id), $payload);

        $response->assertSessionHasErrors(['lines.0.description', 'lines.0.reference_number']);
    }

    public function test_bank_statement_store_creates_statement_successfully(): void
    {
        $response = $this->actingAs($this->user)->post(route('bank_reconciliations.store'), [
            'bank_id' => $this->bank->id,
            'start_date' => '2026-05-01',
            'end_date' => '2026-05-31',
            'opening_balance' => 75000,
            'closing_balance' => 90000,
            'statement_number' => 'STMT-MAY-2026',
        ]);

        $created = BankStatement::where('statement_number', 'STMT-MAY-2026')->first();
        $this->assertNotNull($created);
        $response->assertRedirect(route('bank_reconciliations.workspace', $created->id));
        $this->assertEquals('open', $created->status);
        $this->assertEquals(75000, $created->opening_balance);
        $this->assertEquals(90000, $created->closing_balance);
    }

    public function test_bank_statement_close_marks_statement_as_reconciled(): void
    {
        $response = $this->actingAs($this->user)->post(route('bank_reconciliations.close', $this->statement->id));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertEquals('reconciled', $this->statement->fresh()->status);
    }

    public function test_bank_statement_destroy_removes_statement_and_redirects(): void
    {
        $disposable = BankStatement::create([
            'bank_id' => $this->bank->id,
            'statement_number' => 'STMT-DISPOSABLE',
            'start_date' => '2026-06-01',
            'end_date' => '2026-06-30',
            'opening_balance' => 1000,
            'closing_balance' => 2000,
            'status' => 'open',
        ]);

        $response = $this->actingAs($this->user)->delete(route('bank_reconciliations.destroy', $disposable->id));

        $response->assertRedirect(route('bank_reconciliations.index'));
        $this->assertDatabaseMissing('bank_statements', ['id' => $disposable->id]);
    }

    public function test_bank_statement_match_action_toggles_reconciliation_status(): void
    {
        $line = BankStatementLine::create([
            'bank_statement_id' => $this->statement->id,
            'bank_id' => $this->bank->id,
            'transaction_date' => '2026-04-10',
            'description' => 'حركة للمطابقة اليدوية',
            'reference_number' => 'MATCH-01',
            'withdrawal' => 500,
            'deposit' => 0,
            'is_reconciled' => false,
        ]);

        // مطابقة
        $matchResponse = $this->actingAs($this->user)->post(route('bank_reconciliations.match_action'), [
            'line_id' => $line->id,
            'action' => 'match',
        ]);
        $matchResponse->assertRedirect();
        $this->assertTrue((bool) $line->fresh()->is_reconciled);

        // إلغاء المطابقة
        $unmatchResponse = $this->actingAs($this->user)->post(route('bank_reconciliations.match_action'), [
            'line_id' => $line->id,
            'action' => 'unmatch',
        ]);
        $unmatchResponse->assertRedirect();
        $this->assertFalse((bool) $line->fresh()->is_reconciled);
    }

    public function test_bank_statement_upload_excel_imports_lines_or_rejects_corrupted_file(): void
    {
        // 1. رفض ملف غير مدعوم
        $fakeTxt = UploadedFile::fake()->create('statement.txt', 10, 'text/plain');
        $failResponse = $this->actingAs($this->user)->post(route('bank_reconciliations.upload_excel', $this->statement->id), [
            'excel_file' => $fakeTxt,
        ]);
        $failResponse->assertSessionHasErrors('excel_file');

        // 2. استيراد ملف إكسيل صالح
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setCellValue('A1', 'تاريخ_الحركة');
        $sheet->setCellValue('B1', 'البيان');
        $sheet->setCellValue('C1', 'رقم_الشيك_المرجع');
        $sheet->setCellValue('D1', 'سحب_مدين');
        $sheet->setCellValue('E1', 'إيداع_دائن');
        $sheet->setCellValue('F1', 'الرصيد_بعد_الحركة');

        $sheet->setCellValue('A2', '2026-04-18');
        $sheet->setCellValue('B2', 'عمولة تحويل إكسيل');
        $sheet->setCellValue('C2', 'IMP-XLS-01');
        $sheet->setCellValue('D2', 150.00);
        $sheet->setCellValue('E2', 0);
        $sheet->setCellValue('F2', 74850.00);

        $tempPath = tempnam(sys_get_temp_dir(), 'bnk_xls_test').'.xlsx';
        $writer = new Xlsx($spreadsheet);
        $writer->save($tempPath);

        $validExcel = new UploadedFile(
            $tempPath,
            'valid_statement.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        $successResponse = $this->actingAs($this->user)->post(route('bank_reconciliations.upload_excel', $this->statement->id), [
            'excel_file' => $validExcel,
        ]);

        @unlink($tempPath);

        $successResponse->assertSessionHas('success');
        $this->assertDatabaseHas('bank_statement_lines', [
            'bank_statement_id' => $this->statement->id,
            'reference_number' => 'IMP-XLS-01',
            'withdrawal' => 150.00,
        ]);
    }
}
