<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Bank;
use App\Models\Check;
use App\Models\Checkbook;
use App\Services\CheckDisbursementService;
use App\Services\SequenceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class CheckbookController extends Controller
{
    public function index(): View
    {
        abort_unless(auth()->user()->can('view-checks') || auth()->user()->hasRole('super_admin'), 403, 'غير مصرح لك باستعراض دفاتر الشيكات.');

        $checkbooks = Checkbook::with(['bank'])
            ->withCount([
                'checks',
                'checks as available_checks_count' => fn ($q) => $q->where('status', 'available'),
                'checks as used_checks_count' => fn ($q) => $q->whereIn('status', ['used', 'issued', 'handed_over', 'cashed']),
                'checks as cancelled_checks_count' => fn ($q) => $q->where('status', 'cancelled'),
            ])
            ->latest()
            ->get();

        return view('checkbooks.index', compact('checkbooks'));
    }

    public function create(): View
    {
        abort_unless(auth()->user()->can('manage-checkbooks') || auth()->user()->hasRole('super_admin'), 403, 'غير مصرح لك بإنشاء دفتر شيكات.');

        $banks = Bank::withCount('checkbooks')->orderBy('name')->get();

        return view('checkbooks.create', compact('banks'));
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->can('manage-checkbooks') || auth()->user()->hasRole('super_admin'), 403, 'غير مصرح لك بإنشاء دفتر شيكات.');

        // دعم الحقول الحديثة والقديمة للمرونة والتوافق التام مع الاختبارات
        $bankId = $request->input('bank_id');
        $start = trim((string) ($request->input('start_check_number') ?? $request->input('first_number') ?? $request->input('start_number') ?? ''));
        $end = trim((string) ($request->input('end_check_number') ?? $request->input('last_number') ?? $request->input('end_number') ?? ''));
        $customBookNumber = trim((string) ($request->input('book_number') ?? ''));

        // في حال تمرير اسم البنك بدلاً من المعرف (تطابق رجعي)
        if (empty($bankId) && $request->filled('bank_name')) {
            $bank = Bank::where('name', $request->input('bank_name'))->first() ?? Bank::first();
            $bankId = $bank?->id;
        }

        if (empty($bankId)) {
            return back()->withInput()->withErrors(['bank_id' => 'يرجى اختيار الحساب البنكي المراد ربط دفتر الشيكات به.']);
        }

        $bank = Bank::findOrFail($bankId);

        if (! is_numeric($start) || ! is_numeric($end) || intval($start) > intval($end)) {
            return back()->withInput()->withErrors(['error' => 'رقم البداية والنهاية للشيكات غير صحيح. يجب أن يكون رقم البداية أقل من أو يساوي النهاية.']);
        }

        $startInt = intval($start);
        $endInt = intval($end);
        $totalChecks = ($endInt - $startInt) + 1;

        if ($totalChecks > 1000) {
            return back()->withInput()->withErrors(['error' => 'لا يمكن توليد أكثر من 1000 شيك في الدفتر الواحد لسلامة الأداء.']);
        }

        // التحقق الصارم من عدم تكرار أي رقم شيك مسجل مسبقاً لهذا الحساب البنكي
        for ($i = $startInt; $i <= $endInt; $i++) {
            $checkNumStr = (string) $i;
            $paddedCheckNum = str_pad($checkNumStr, strlen($end), '0', STR_PAD_LEFT);
            $exists = Check::where('bank_id', $bankId)
                ->where(function ($q) use ($checkNumStr, $paddedCheckNum) {
                    $q->where('check_number', $checkNumStr)
                      ->orWhere('check_number', $paddedCheckNum);
                })
                ->exists();

            if ($exists) {
                return back()->withInput()->withErrors(['error' => "رقم الشيك ($checkNumStr) أو أحد أرقام النطاق مسجل مسبقاً لحساب هذا البنك ولا يمكن قبول التكرار."]);
            }
        }

        return DB::transaction(function () use ($bank, $bankId, $start, $end, $startInt, $endInt, $totalChecks, $customBookNumber, $request) {
            if (! empty($customBookNumber)) {
                if (Checkbook::where('book_number', $customBookNumber)->exists()) {
                    return back()->withInput()->withErrors(['book_number' => "رقم الدفتر ($customBookNumber) مسجل مسبقاً في النظام."]);
                }
                $bookNumber = $customBookNumber;
            } else {
                do {
                    $bookNumber = app(SequenceService::class)->nextSequence('bank_checkbooks_'.$bankId, 'BK-'.$bankId.'-', null, 3);
                } while (Checkbook::where('book_number', $bookNumber)->exists());
            }

            $checkbook = new Checkbook();
            $checkbook->bank_id = $bankId;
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

            $checkbook->save();

            $checksData = [];
            $now = now();
            for ($i = $startInt; $i <= $endInt; $i++) {
                $checksData[] = [
                    'bank_id' => $bankId,
                    'checkbook_id' => $checkbook->id,
                    'check_number' => (string) $i,
                    'status' => 'available',
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            foreach (array_chunk($checksData, 100) as $chunk) {
                Check::insert($chunk);
            }

            return redirect()->route('checkbooks.index')->with('success', "تم إنشاء دفتر الشيكات (رقم: $bookNumber) لحساب ({$bank->name}) وتوليد عدد ($totalChecks) شيك بنجاح.");
        });
    }

    public function show(Checkbook $checkbook)
    {
        abort_unless(auth()->user()->can('view-checks') || auth()->user()->hasRole('super_admin'), 403, 'غير مصرح لك باستعراض دفتر الشيكات.');

        $checkbook->load(['bank', 'checks' => function ($query) {
            $query->orderByRaw('CAST(check_number AS UNSIGNED) ASC, id ASC');
        }, 'checks.originalCheck', 'checks.replacedByCheck']);

        $activeCheckbooks = Checkbook::with(['bank', 'checks' => function ($q) {
            $q->where('status', 'available')->orderByRaw('CAST(check_number AS UNSIGNED) ASC, id ASC');
        }])
            ->withCount(['checks as available_count' => fn ($q) => $q->where('status', 'available')])
            ->where('status', 'active')
            ->where('book_number', '!=', 'HIST-DEFAULT')
            ->whereHas('checks', fn ($q) => $q->where('status', 'available'))
            ->orderBy('book_number')
            ->get();

        return view('checkbooks.show', compact('checkbook', 'activeCheckbooks'));
    }

    /**
     * P1-1c: الرقم التالي المتاح في الدفتر (قراءة فقط) — يُستخدم في شاشة صرف المزايا
     * لتثبيت الرقم الذي يراه المستخدم ثم التحقق منه خادمياً عند الإصدار.
     */
    public function nextCheckNumber(Request $request, Checkbook $checkbook, CheckDisbursementService $disbursement): JsonResponse
    {
        abort_unless(
            auth()->check() && (
                auth()->user()->can('checks.view')
                || auth()->user()->can('benefits.pay')
                || auth()->user()->can('loans.approve')
                || auth()->user()->can('settings.manage')
                || auth()->user()->hasRole('super_admin')
            ),
            403,
            'غير مصرح لك بمعرفة رقم الشيك التالي في هذا الدفتر.'
        );

        // P1-1d: دعم جلب دفعة أرقام متتالية لتوزيع شيكات الورثة (limit=عدد الورثة على الدفتر).
        $limit = (int) $request->query('limit', 1);
        $limit = max(1, min($limit, 100));

        $numbers = $disbursement->nextAvailableCheckNumbers($checkbook, $limit);
        $nextNumber = $numbers[0] ?? null;

        // جلب قائمة كافة الشيكات المتاحة بالدفتر للاختيار اليدوي الفوري
        $availableChecks = \App\Models\Check::where('checkbook_id', $checkbook->id)
            ->where('status', 'available')
            ->orderByRaw('CAST(check_number AS UNSIGNED) ASC, id ASC')
            ->limit(500)
            ->get(['id', 'check_number'])
            ->map(fn ($c) => [
                'id' => $c->id,
                'check_number' => (string) $c->check_number,
            ]);

        return response()->json([
            'checkbook_id' => $checkbook->id,
            'checkbook_number' => $checkbook->book_number,
            'check_number' => $nextNumber,
            'numbers' => $numbers,
            'is_manual_enabled' => app(\App\Services\FundConfigService::class)->isManualCheckSelectionEnabled(),
            'available_checks' => $availableChecks,
            'remaining' => $disbursement->remainingAvailableChecks($checkbook),
            'available' => $nextNumber !== null,
        ]);
    }

    public function edit(Checkbook $checkbook): View
    {
        abort_unless(auth()->user()->can('manage-checkbooks') || auth()->user()->hasRole('super_admin'), 403, 'غير مصرح لك بتعديل دفتر الشيكات.');

        return view('checkbooks.edit', compact('checkbook'));
    }

    public function update(Request $request, Checkbook $checkbook): RedirectResponse
    {
        abort_unless(auth()->user()->can('manage-checkbooks') || auth()->user()->hasRole('super_admin'), 403, 'غير مصرح لك بتحديث دفتر الشيكات.');

        $validated = $request->validate([
            'status' => 'required|in:active,closed',
            'notes' => 'nullable|string|max:500',
        ]);
        $checkbook->update($validated);

        return redirect()->route('checkbooks.show', $checkbook)->with('success', 'تم تحديث حالة دفتر الشيكات.');
    }

    public function destroy(Checkbook $checkbook): RedirectResponse
    {
        abort_unless(auth()->user()->can('manage-checkbooks') || auth()->user()->hasRole('super_admin'), 403, 'غير مصرح لك بحذف دفتر الشيكات.');

        if ($checkbook->checks()->where('status', '!=', 'available')->exists()) {
            return back()->withErrors(['error' => 'لا يمكن حذف دفتر تم استخدام أو صرف شيكات منه.']);
        }

        $checkbook->checks()->delete();
        $checkbook->delete();

        return redirect()->route('checkbooks.index')->with('success', 'تم حذف دفتر الشيكات وشيكاته المتاحة بنجاح.');
    }
}
