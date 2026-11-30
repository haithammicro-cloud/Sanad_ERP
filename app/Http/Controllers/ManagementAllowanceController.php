<?php

namespace App\Http\Controllers;

use App\Models\BoardMember;
use App\Models\Checkbook;
use App\Models\FundOperator;
use App\Models\JobTitle;
use App\Models\ManagementAllowance;
use App\Models\ManagementAllowanceAssignment;
use App\Models\ManagementAllowanceBatch;
use App\Models\Member;
use App\Models\PaymentMethod;
use App\Services\ManagementAllowanceService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ManagementAllowanceController extends Controller
{
    public function __construct(
        protected ManagementAllowanceService $allowanceService
    ) {}

    public function index(): View
    {
        $allowances = ManagementAllowance::with(['account', 'assignments.assignable'])->orderBy('sort_order')->get();
        $batches = ManagementAllowanceBatch::with(['managementAllowance', 'creator', 'approver', 'voucher'])->latest()->paginate(10);
        $jobTitles = JobTitle::orderBy('name')->get();
        $boardMembers = BoardMember::orderBy('order_index', 'asc')->orderBy('id', 'asc')->get();
        $fundOperators = FundOperator::orderBy('order_index', 'asc')->orderBy('id', 'asc')->get();
        $checkbooks = Checkbook::where('status', 'active')->with(['bank', 'checks' => fn ($q) => $q->where('status', 'available')])->get();

        return view('settings.management_allowances.index', compact('allowances', 'batches', 'jobTitles', 'boardMembers', 'fundOperators', 'checkbooks'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => 'required|string|max:50|unique:management_allowances,code',
            'name' => 'required|string|max:150',
            'amount' => 'required|numeric|min:0.01',
            'allowance_type' => 'required|in:fixed,percentage,formula',
            'frequency' => 'required|in:monthly,quarterly,annual',
            'effective_from' => 'required|date',
            'effective_to' => 'nullable|date|after_or_equal:effective_from',
            'description' => 'nullable|string|max:500',
        ]);

        $validated['created_by'] = auth()->id();
        $validated['is_active'] = $request->has('is_active') ? (bool) $request->is_active : true;

        ManagementAllowance::create($validated);

        return redirect()->route('management-allowances.index')->with('success', 'تم إضافة بند بدل الإدارة بنجاح.');
    }

    public function update(Request $request, ManagementAllowance $allowance): RedirectResponse
    {
        $validated = $request->validate([
            'code' => 'sometimes|required|string|max:50|unique:management_allowances,code,' . $allowance->id,
            'name' => 'required|string|max:150',
            'amount' => 'required|numeric|min:0.01',
            'allowance_type' => 'required|in:fixed,percentage,formula',
            'frequency' => 'required|in:monthly,quarterly,annual',
            'sort_order' => 'nullable|integer|min:0|max:9999',
            'effective_from' => 'required|date',
            'effective_to' => 'nullable|date|after_or_equal:effective_from',
            'description' => 'nullable|string|max:500',
            'is_active' => 'required|boolean',
        ]);

        if (array_key_exists('sort_order', $validated) && $validated['sort_order'] === null) {
            $validated['sort_order'] = 0;
        }

        $allowance->update($validated);

        return redirect()->route('management-allowances.index')->with('success', 'تم تحديث بيانات بند البدل بنجاح.');
    }

    public function destroy(ManagementAllowance $allowance): RedirectResponse
    {
        $hasProtectedBatches = ManagementAllowanceBatch::where('management_allowance_id', $allowance->id)
            ->whereIn('status', ['approved', 'paid'])
            ->exists();

        if ($hasProtectedBatches) {
            return back()->withErrors([
                'error' => "لا يمكن حذف بند [{$allowance->name}] لوجود دفعات معتمدة أو مصروفة مرتبطة به؛ يُرجى تعطيل البند بدلاً من حذفه.",
            ]);
        }

        $allowance->delete();

        return redirect()->route('management-allowances.index')->with('success', 'تم حذف بند البدل بنجاح.');
    }

    public function storeAssignment(Request $request, ManagementAllowance $allowance): RedirectResponse
    {
        $validated = $request->validate([
            'assignable_type' => 'required|string',
            'assignable_id' => 'required|integer',
            'sort_order' => 'nullable|integer|min:1|max:9999',
            'amount_override' => 'nullable|numeric|min:0',
            'effective_from' => 'required|date',
            'effective_to' => 'nullable|date|after_or_equal:effective_from',
            'notes' => 'nullable|string|max:255',
        ]);

        if (empty($validated['sort_order'])) {
            $validated['sort_order'] = (int) ($allowance->assignments()->max('sort_order') ?? 0) + 1;
        }

        $allowance->assignments()->create($validated);

        return redirect()->route('management-allowances.index')->with('success', 'تم تعيين وتكليف المستحق بالبدل بنجاح.');
    }

    public function reorderAssignments(Request $request, ManagementAllowance $allowance): RedirectResponse
    {
        $validated = $request->validate([
            'sort_orders' => 'required|array|min:1',
            'sort_orders.*' => 'required|integer|min:1|max:9999',
            'sync_batches' => 'nullable|boolean',
        ]);

        $syncBatches = $request->boolean('sync_batches', true);

        $this->allowanceService->reorderAssignments(
            $allowance,
            $validated['sort_orders'],
            $syncBatches,
            auth()->id()
        );

        return redirect()->route('management-allowances.index')
            ->with('success', "تم حفظ ترتيب المستحقين لبند [{$allowance->name}] بنجاح.");
    }

    public function destroyAssignment(ManagementAllowanceAssignment $assignment): RedirectResponse
    {
        $assignment->delete();

        return redirect()->route('management-allowances.index')->with('success', 'تم إلغاء التكليف بالبدل بنجاح.');
    }

    public function generateBatch(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'year' => 'required|integer|min:1994|max:2100',
            'month' => 'required|integer|min:1|max:12',
            'payment_date' => 'required|date',
            'management_allowance_id' => 'nullable',
        ]);

        try {
            $allowanceId = $validated['management_allowance_id'] ?? null;
            $splitAll = ($allowanceId === 'all_separate');
            $targetAllowanceId = (! $splitAll && $allowanceId) ? (int) $allowanceId : null;

            $result = $this->allowanceService->generateMonthlyBatch(
                (int) $validated['year'],
                (int) $validated['month'],
                $validated['payment_date'],
                $targetAllowanceId,
                auth()->id(),
                $splitAll
            );

            if (is_array($result)) {
                $count = count($result);

                return redirect()->route('management-allowances.index')
                    ->with('success', "تم توليد ({$count}) كشوفات بدلات ومكافآت مستقلة لشهر ({$validated['month']}/{$validated['year']})؛ لكل بند كشفه المعتمد وقيده المحاسبي وشيكه المستقل.");
            }

            return redirect()->route('management-allowances.index')
                ->with('success', "تم إنشاء وتوليد [{$result->notes}] برقم [{$result->batch_number}] بنجاح.");
        } catch (\Illuminate\Validation\ValidationException $ve) {
            return back()->withErrors($ve->errors());
        } catch (\Exception $e) {
            return back()->withErrors(['error' => 'تعذر توليد الدفعة: ' . $e->getMessage()]);
        }
    }

    public function destroyBatch(ManagementAllowanceBatch $batch): RedirectResponse
    {
        if ($batch->status !== 'submitted') {
            return back()->withErrors(['error' => 'لا يمكن إلغاء أو حذف الدفعة إلا إذا كانت في حالة مسودة قيد الاعتماد (لم يتم صرفها).']);
        }

        $batchNumber = $batch->batch_number;
        $batch->delete();

        return redirect()->route('management-allowances.index')->with('success', "تم إلغاء وحذف مسودة دفعة البدلات رقم [{$batchNumber}] بنجاح.");
    }

    public function approveBatch(ManagementAllowanceBatch $batch): RedirectResponse
    {
        try {
            $this->allowanceService->approveBatch($batch, auth()->id());

            return redirect()->route('management-allowances.index')->with('success', "تم اعتماد دفعة البدلات رقم [{$batch->batch_number}] رسمياً وإحالتها للصرف.");
        } catch (\Exception $e) {
            return back()->withErrors(['error' => 'تعذر اعتماد الدفعة: ' . $e->getMessage()]);
        }
    }

    public function payBatch(Request $request, ManagementAllowanceBatch $batch): RedirectResponse
    {
        $validated = $request->validate([
            'payment_method' => PaymentMethod::validationRule(),
            'checkbook_id' => 'nullable|exists:checkbooks,id',
            'payment_date' => 'required|date',
            'check_number' => 'nullable|string|max:50',
            'manual_check_number' => 'nullable|string|max:50',
        ]);

        try {
            $this->allowanceService->disburseBatch($batch, $validated, auth()->id());

            return redirect()->route('management-allowances.index')->with('success', "تم صرف دفعة البدلات رقم [{$batch->batch_number}] وإصدار سند الصرف والقيد المحاسبي بنجاح.");
        } catch (\Exception $e) {
            return back()->withErrors(['error' => 'تعذر صرف الدفعة: ' . $e->getMessage()]);
        }
    }

    public function reorderBatchItems(Request $request, ManagementAllowanceBatch $batch): RedirectResponse
    {
        $validated = $request->validate([
            'sort_orders' => 'required|array|min:1',
            'sort_orders.*' => 'required|integer|min:1|max:9999',
            'sync_assignments' => 'nullable|boolean',
        ]);

        $syncAssignments = $request->boolean('sync_assignments', true);

        $this->allowanceService->reorderBatchItems(
            $batch,
            $validated['sort_orders'],
            $syncAssignments,
            auth()->id()
        );

        return redirect()->route('management-allowances.index')
            ->with('success', "تم حفظ ترتيب الأسماء في كشف الدفعة رقم [{$batch->batch_number}] بنجاح.");
    }

    public function printBatch(Request $request, ManagementAllowanceBatch $batch): View
    {
        $batch->load(['managementAllowance.account', 'creator', 'approver', 'voucher.journalEntry']);

        $sortBy = (string) $request->query('sort_by', 'custom');
        if (! in_array($sortBy, ['custom', 'name_asc', 'amount_desc', 'amount_asc'], true)) {
            $sortBy = 'custom';
        }

        $sortedItems = $this->allowanceService->sortBatchItems($batch, $sortBy);

        return view('settings.management_allowances.print', compact('batch', 'sortBy', 'sortedItems'));
    }
}
