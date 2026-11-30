<?php

namespace App\Http\Controllers;

use App\Models\Bank;
use App\Models\BankStatement;
use App\Models\Check;
use App\Models\Checkbook;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class BankController extends Controller
{
    // عرض صفحة البنوك ودفاتر الشيكات
    public function index()
    {
        $banks = Bank::with(['checkbooks.checks', 'checks', 'returnRates', 'currentReturnRate'])->get();
        $allCheckbooks = Checkbook::with(['bank', 'checks'])->latest()->get();
        $recentStatements = BankStatement::with('bank')->latest()->take(5)->get();

        return view('banks.index', compact('banks', 'allCheckbooks', 'recentStatements'));
    }

    // تخزين بنك جديد
    public function storeBank(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'branch' => 'required|string|max:255',
            'account_type' => 'required|string|max:100',
            'account_number' => 'required|string|unique:banks,account_number',
            'swift_code' => 'nullable|string|max:100',
            'iban' => 'required|string|unique:banks,iban',
            'current_balance' => 'required|numeric|min:0',
            'initial_return_rate' => 'nullable|numeric|min:0|max:100',
            'effective_from' => 'nullable|date',
            'return_period' => 'nullable|string|max:50',
        ]);

        $openingBalance = (float) ($request->input('current_balance') ?? 0);

        $bank = Bank::create(array_merge(
            $request->only(['name', 'branch', 'account_type', 'account_number', 'swift_code', 'iban']),
            ['current_balance' => $openingBalance]
        ));

        $bankAccount = $bank->ensureAccount();

        if ($openingBalance > 0) {
            $capitalAccount = \App\Models\Account::where('code', '3101')->first()
                ?? \App\Models\Account::where('type', 'equity')->first()
                ?? \App\Models\Account::create(['code' => '3101', 'name' => 'رأس المال / الفائض المتراكم', 'type' => 'equity', 'is_active' => true]);

            app(\App\Services\AccountingService::class)->createJournalEntry(
                date: $request->effective_from ?? now()->toDateString(),
                description: "إثبات الرصيد الافتتاحي لحساب بنك {$bank->name} - {$bank->branch}",
                lines: [
                    ['account_id' => $bankAccount->id, 'debit' => $openingBalance, 'credit' => 0, 'memo' => 'رصيد افتتاحي للبنك'],
                    ['account_id' => $capitalAccount->id, 'debit' => 0, 'credit' => $openingBalance, 'memo' => 'رصيد افتتاحي حقوق الملكية'],
                ],
                referenceType: Bank::class,
                referenceId: $bank->id
            );
        }

        if ($request->filled('initial_return_rate')) {
            $bank->returnRates()->create([
                'rate' => $request->initial_return_rate,
                'effective_from' => $request->effective_from ?? now()->toDateString(),
                'return_period' => $request->return_period ?? 'شهري',
                'notes' => 'نسبة العائد التأسيسية عند فتح الحساب',
                'created_by' => auth()->id(),
            ]);
        }

        return back()->with('success', 'تم إضافة الحساب البنكي بنجاح.');
    }

    // إضافة نسبة عائد / فائدة جديدة للحساب البنكي
    public function storeReturnRate(Request $request, Bank $bank)
    {
        $request->validate([
            'rate' => 'required|numeric|min:0|max:100',
            'effective_from' => 'required|date',
            'effective_to' => 'nullable|date|after_or_equal:effective_from',
            'return_period' => 'required|string|max:50',
            'notes' => 'nullable|string|max:500',
        ]);

        $bank->returnRates()->create([
            'rate' => $request->rate,
            'effective_from' => $request->effective_from,
            'effective_to' => $request->effective_to,
            'return_period' => $request->return_period,
            'notes' => $request->notes,
            'created_by' => auth()->id(),
        ]);

        return back()->with('success', "تم تسجيل نسبة العائد الجديدة ({$request->rate}%) للحساب البنكي بنجاح.");
    }

    // إنشاء دفتر شيكات وتوليد الشيكات الخاصة به آلياً
    public function storeCheckbook(Request $request)
    {
        $request->validate([
            'bank_id' => 'required|exists:banks,id',
            'start_check_number' => 'required|string',
            'end_check_number' => 'required|string',
        ]);

        $start = trim($request->start_check_number);
        $end = trim($request->end_check_number);

        if (! is_numeric($start) || ! is_numeric($end) || intval($start) > intval($end)) {
            return back()->withErrors(['error' => 'رقم البداية والنهاية للشيكات غير صحيح. يجب أن يكون رقم البداية أقل من أو يساوي النهاية.']);
        }

        $startInt = intval($start);
        $endInt = intval($end);
        $totalChecks = ($endInt - $startInt) + 1;

        if ($totalChecks > 1000) {
            return back()->withErrors(['error' => 'لا يمكن توليد دفتر شيكات يحتوي على أكثر من 1000 شيك في العملية الواحدة لمنع استنزاف الموارد.']);
        }

        // **التحقق الصارم جداً لمنع أي تكرار مسبق في النطاق**
        for ($i = $startInt; $i <= $endInt; $i++) {
            $checkNumStr = (string) $i;
            // فحص المطابقة المباشرة أو المطابقة مع الأصفار البادئة المحتملة
            $exists = Check::where('check_number', $checkNumStr)
                ->orWhere('check_number', str_pad($checkNumStr, strlen($end), '0', STR_PAD_LEFT))
                ->exists();

            if ($exists) {
                return back()->withErrors(['error' => "رقم الشيك ($checkNumStr) أو أحد أرقام النطاق مسجل مسبقاً في النظام ولا يمكن قبول التكرار."]);
            }
        }

        DB::beginTransaction();
        try {
            $bank = Bank::findOrFail($request->bank_id);

            do {
                $bookNumber = app(\App\Services\SequenceService::class)->nextSequence('bank_checkbooks_'.$request->bank_id, 'BK-'.$request->bank_id.'-', null, 3);
            } while (Checkbook::where('book_number', $bookNumber)->exists());

            $checkbook = new Checkbook;
            $checkbook->bank_id = $request->bank_id;
            $checkbook->start_check_number = $start;
            $checkbook->end_check_number = $end;
            $checkbook->total_checks = $totalChecks;
            $checkbook->status = 'active';

            if (Schema::hasColumn('checkbooks', 'bank_name')) {
                $checkbook->bank_name = $bank->name;
            }
            if (Schema::hasColumn('checkbooks', 'book_number')) {
                $checkbook->book_number = $bookNumber;
            }
            if (Schema::hasColumn('checkbooks', 'first_number')) {
                $checkbook->first_number = $start;
            }
            if (Schema::hasColumn('checkbooks', 'last_number')) {
                $checkbook->last_number = $end;
            }

            $checkbook->save();

            for ($i = $startInt; $i <= $endInt; $i++) {
                Check::create([
                    'bank_id' => $request->bank_id,
                    'checkbook_id' => $checkbook->id,
                    'check_number' => (string) $i,
                    'status' => 'available',
                ]);
            }

            DB::commit();

            return back()->with('success', "تم إنشاء دفتر الشيكات (رقم: $bookNumber) وتوليد عدد ($totalChecks) شيك بنجاح.");

        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withErrors(['error' => 'حدث خطأ أثناء توليد الشيكات: '.$e->getMessage()]);
        }

    }

    public function exportAllData()
    {
        $banks = Bank::with(['checkbooks.checks', 'checks'])->get();
        $checks = Check::with(['bank', 'checkbook'])->get();

        return view('banks.export', compact('banks', 'checks'));
    }
}
