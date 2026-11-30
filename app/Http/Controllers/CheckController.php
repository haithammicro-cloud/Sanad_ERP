<?php

namespace App\Http\Controllers;

use App\Models\Bank;
use App\Models\BankStatementLine;
use App\Models\BenefitClaim;
use App\Models\Check;
use App\Models\Checkbook;
use App\Models\Loan;
use App\Models\Voucher;
use App\Services\CheckLifecycleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CheckController extends Controller
{
    /**
     * استعراض والبحث في كافة الشيكات المصرفية ومتابعتها
     */
    public function index(Request $request): View
    {
        abort_unless(
            auth()->user()->can('view-checks') ||
            auth()->user()->can('checks.view') ||
            auth()->user()->can('checks.issue') ||
            auth()->user()->can('bank_reconciliation.view') ||
            auth()->user()->hasRole('super_admin'),
            403,
            'غير مصرح لك باستعراض محفظة الشيكات.'
        );

        $query = Check::with(['bank', 'checkbook', 'payable', 'originalCheck', 'replacedByCheck']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('bank_id')) {
            $query->where('bank_id', $request->bank_id);
        }

        if ($request->filled('checkbook_id')) {
            $query->where('checkbook_id', $request->checkbook_id);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('check_number', 'like', "%{$search}%")
                    ->orWhere('beneficiary_name', 'like', "%{$search}%")
                    ->orWhere('national_id', 'like', "%{$search}%");
            });
        }

        if ($request->filled('date_from')) {
            $query->whereDate('writing_date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('writing_date', '<=', $request->date_to);
        }

        // إحصائيات عامة سريعة
        $stats = [
            'total' => Check::count(),
            'available' => Check::where('status', 'available')->count(),
            'used' => Check::whereIn('status', ['used', 'issued', 'handed_over', 'cashed'])->count(),
            'cashed' => Check::where('status', 'cashed')->count(),
            'cancelled' => Check::where('status', 'cancelled')->count(),
            'total_amount' => Check::whereIn('status', ['used', 'issued', 'handed_over', 'cashed'])->sum('amount'),
        ];

        $checks = $query->orderByRaw('CAST(check_number AS UNSIGNED) DESC')->paginate(30)->withQueryString();
        $banks = Bank::orderBy('name')->get();
        $checkbooks = Checkbook::with(['bank', 'checks' => fn ($q) => $q->where('status', 'available')->orderByRaw('CAST(check_number AS UNSIGNED) ASC, id ASC')])
            ->where('status', 'active')
            ->where('book_number', '!=', 'HIST-DEFAULT')
            ->whereHas('checks', fn ($q) => $q->where('status', 'available'))
            ->orderBy('book_number')
            ->get();

        return view('checks.index', compact('checks', 'stats', 'banks', 'checkbooks'));
    }

    /**
     * Stage 2: اعتماد الشيك إدارياً
     */
    public function approve(Request $request, Check $check, CheckLifecycleService $service): RedirectResponse
    {
        abort_unless(
            auth()->user()->can('checks.approve') || auth()->user()->hasRole('super_admin'),
            403,
            'غير مصرح لك باعتماد الشيكات المصرفية.'
        );

        $validated = $request->validate([
            'notes' => 'nullable|string|max:1000',
        ]);

        $service->approve($check, $validated['notes'] ?? null);

        return back()->with('success', "تم اعتماد الشيك رقم ({$check->check_number}) للصرف بنجاح.");
    }

    /**
     * Stage 3: تسليم الشيك للمستفيد / الوارث
     */
    public function deliver(Request $request, Check $check, CheckLifecycleService $service): RedirectResponse
    {
        abort_unless(
            auth()->user()->can('checks.deliver') || auth()->user()->hasRole('super_admin'),
            403,
            'غير مصرح لك بتسليم الشيكات المصرفية.'
        );

        $validated = $request->validate([
            'delivery_date' => 'required|date',
            'delivery_reference' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:1000',
        ]);

        $service->deliver(
            $check,
            $validated['delivery_date'],
            $validated['delivery_reference'] ?? null,
            $validated['notes'] ?? null
        );

        return back()->with('success', "تم تسجيل تسليم الشيك رقم ({$check->check_number}) للمستفيد بنجاح.");
    }

    /**
     * Stage 4: مراجعة ومطابقة الشيك بكشف الحساب البنكي
     */
    public function reviewBank(Request $request, Check $check, CheckLifecycleService $service): RedirectResponse
    {
        abort_unless(
            auth()->user()->can('checks.review_bank') || auth()->user()->hasRole('super_admin'),
            403,
            'غير مصرح لك بمراجعة ومطابقة الشيكات مع كشف الحساب البنكي.'
        );

        $validated = $request->validate([
            'bank_statement_line_id' => 'required|exists:bank_statement_lines,id',
            'review_date' => 'required|date',
            'bank_review_notes' => 'nullable|string|max:1000',
        ]);

        $line = BankStatementLine::findOrFail($validated['bank_statement_line_id']);

        $service->reviewBank(
            $check,
            $line,
            $validated['review_date'],
            $validated['bank_review_notes'] ?? null
        );

        return back()->with('success', "تمت مراجعة ومطابقة الشيك رقم ({$check->check_number}) بكشف الحساب البنكي بنجاح.");
    }

    /**
     * Stage 5: تأكيد صرف وخصم الشيك من البنك نهائياً
     */
    public function clear(Request $request, Check $check, CheckLifecycleService $service): RedirectResponse
    {
        abort_unless(
            auth()->user()->can('checks.clear') || auth()->user()->hasRole('super_admin'),
            403,
            'غير مصرح لك بتأكيد صرف وخصم الشيكات من البنك.'
        );

        $validated = $request->validate([
            'cashing_date' => 'required|date',
            'bank_statement_line_id' => 'nullable|exists:bank_statement_lines,id',
        ]);

        $line = ! empty($validated['bank_statement_line_id'])
            ? BankStatementLine::find($validated['bank_statement_line_id'])
            : null;

        $service->clear($check, $validated['cashing_date'], $line);

        return back()->with('success', "تم تأكيد صرف وخصم الشيك رقم ({$check->check_number}) من البنك بنجاح.");
    }

    /**
     * رد الشيك قبل الصرف البنكي
     */
    public function returnCheck(Request $request, Check $check, CheckLifecycleService $service): RedirectResponse
    {
        abort_unless(
            auth()->user()->can('checks.return') || auth()->user()->hasRole('super_admin'),
            403,
            'غير مصرح لك برد الشيكات المصرفية.'
        );

        $validated = $request->validate([
            'return_reason' => 'required|string|max:1000',
        ]);

        try {
            $service->returnCheck($check, $validated['return_reason']);
            return back()->with('success', "تم رد الشيك رقم ({$check->check_number}) وإثبات القيد العكسي بنجاح.");
        } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e) {
            throw $e;
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors())->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * إلغاء شيك مع توثيق سبب الإلغاء
     */
    public function cancel(Request $request, Check $check, CheckLifecycleService $service): RedirectResponse
    {
        abort_unless(
            auth()->user()->can('checks.cancel') || auth()->user()->hasRole('super_admin'),
            403,
            'غير مصرح لك بإلغاء الشيكات المصرفية.'
        );

        $validated = $request->validate([
            'cancellation_reason' => 'required|string|max:1000',
        ]);

        try {
            $service->cancelCheck($check, $validated['cancellation_reason']);
            return back()->with('success', "تم إلغاء الشيك رقم ({$check->check_number}) بنجاح.");
        } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e) {
            throw $e;
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors())->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * إلغاء شيك وإصدار شيك بديل عنه فوراً مع تحديث البيانات
     */
    public function replace(Request $request, Check $check, CheckLifecycleService $service): RedirectResponse
    {
        abort_unless(
            auth()->user()->can('checks.replace') ||
            auth()->user()->can('checks.issue') ||
            auth()->user()->hasRole('super_admin'),
            403,
            'غير مصرح لك باستبدال الشيكات المصرفية.'
        );

        $validated = $request->validate([
            'cancellation_reason' => 'required|string|max:1000',
            'checkbook_id' => 'nullable|exists:checkbooks,id',
            'replacement_check_id' => 'nullable|exists:checks,id',
            'beneficiary_name' => 'nullable|string|max:255',
            'national_id' => 'nullable|string|max:14',
            'writing_date' => 'nullable|date',
        ]);

        try {
            $result = $service->replaceCheck($check, $validated);
            $newCheck = $result['new_check'] ?? null;
            $newCheckNumber = $newCheck?->check_number ?? '';

            return back()->with('success', "تم إلغاء الشيك ({$check->check_number}) وإصدار الشيك البديل رقم ({$newCheckNumber}) بنجاح.");
        } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e) {
            throw $e;
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors())->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * تتبع استلام وصرف الشيك بنكياً (CHK-01)
     */
    public function updateTracking(Request $request, Check $check): RedirectResponse
    {
        if ($check->status === 'cancelled') {
            return back()->with('error', 'لا يمكن تعديل بيانات تتبع شيك ملغي.');
        }

        if ($check->status === 'available') {
            return back()->with('error', 'لا يمكن تتبع تسليم أو صرف شيك متاح لم يتم إصداره بعد.');
        }

        if ($check->status === 'cashed') {
            if ($request->has('status')) {
                return back()->with('error', 'لا يمكن تغيير حالة شيك تم تحصيله وصرفه بنكياً.');
            }
            return back()->with('error', 'لا يمكن تعديل أو تغيير حالة شيك تم تحصيله وصرفه بنكياً.');
        }

        // Submitting cashing_date before Stage 4 must be rejected
        if ($request->filled('cashing_date') && $check->status !== 'bank_reviewed') {
            return back()->with('error', 'لا يمكن تسجيل تاريخ الصرف البنكي للشيك قبل إتمام مراجعته ومطابقته مع كشف الحساب البنكي (المرحلة 4).');
        }

        $validated = $request->validate([
            'delivery_date' => 'nullable|date',
            'cashing_date' => 'nullable|date',
            'status' => 'nullable|string|in:issued,used,handed_over,bank_reviewed,cashed',
        ], [
            'status.in' => 'حالة التتبع يجب أن تقتصر على مراحل دورة حياة الصرف.',
        ]);

        return DB::transaction(function () use ($check, $validated) {
            $lockedCheck = Check::lockForUpdate()->findOrFail($check->id);

            if ($lockedCheck->status === 'cancelled') {
                return back()->with('error', 'لا يمكن تعديل بيانات تتبع شيك ملغي.');
            }

            if ($lockedCheck->status === 'available') {
                return back()->with('error', 'لا يمكن تتبع تسليم أو صرف شيك متاح لم يتم إصداره بعد.');
            }

            if ($lockedCheck->status === 'cashed') {
                return back()->with('error', 'لا يمكن تغيير حالة شيك تم تحصيله وصرفه بنكياً.');
            }

            if ($lockedCheck->status === 'handed_over' && isset($validated['status']) && in_array($validated['status'], ['issued', 'used', 'available'])) {
                return back()->with('error', 'لا يمكن إعادة الشيك المسلم لمرحلة سابقة عبر التتبع.');
            }

            if (! empty($validated['cashing_date'])) {
                if ($lockedCheck->status !== 'bank_reviewed') {
                    return back()->with('error', 'لا يمكن تحويل الشيك لمنصرف قبل مطابقته مع كشف الحساب البنكي (المرحلة 4).');
                }
                $validated['status'] = 'cashed';
            } elseif (! empty($validated['delivery_date']) && in_array($lockedCheck->status, ['issued', 'used', 'approved'])) {
                $validated['status'] = 'handed_over';
            }

            $lockedCheck->update(array_filter($validated, fn ($val) => $val !== null));

            // مزامنة تواريخ التسليم والصرف على سجل القرض إذا كان الشيك خاصاً بقرض
            if ($lockedCheck->payable_type === Loan::class && $lockedCheck->payable_id) {
                $linkedLoan = Loan::lockForUpdate()->find($lockedCheck->payable_id);
                if ($linkedLoan) {
                    $loanSync = [];
                    if (! empty($validated['delivery_date'])) {
                        $loanSync['check_delivery_date'] = $validated['delivery_date'];
                    }
                    if (! empty($validated['cashing_date']) && $lockedCheck->status === 'cashed') {
                        $loanSync['check_cashing_date'] = $validated['cashing_date'];
                        if ($linkedLoan->status === 'approved') {
                            $loanSync['status'] = 'active';
                        }
                    }
                    if (! empty($loanSync)) {
                        $linkedLoan->update($loanSync);
                    }
                }
            }

            return back()->with('success', "تم تحديث بيانات تتبع الشيك رقم ({$lockedCheck->check_number}) بنجاح.");
        });
    }
}
