<?php

namespace App\Services;

use App\FinancialPeriodService;
use App\Models\AuditLog;
use App\Models\Check;
use App\Models\Checkbook;
use App\Models\ManagementAllowance;
use App\Models\ManagementAllowanceAssignment;
use App\Models\ManagementAllowanceBatch;
use App\Models\PaymentMethod;
use App\Models\Voucher;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ManagementAllowanceService
{
    public function __construct(
        protected FinancialPeriodService $periodService,
        protected AccountingService $accountingService,
        protected SequenceService $sequenceService,
        protected FundConfigService $fundConfig
    ) {}

    /**
     * فرز تكليفات البدل وفق الترتيب المخصص ثم ترتيب الكيان ثم رقم السجل
     */
    public function sortAssignments(iterable $assignments): Collection
    {
        return collect($assignments)->sort(function ($a, $b) {
            $aPrimary = $a instanceof ManagementAllowanceAssignment
                ? $a->effectiveSortOrder()
                : (((int) ($a->sort_order ?? 0)) > 0 ? (int) $a->sort_order : (((int) ($a->assignable?->order_index ?? 0)) ?: 9999));
            $bPrimary = $b instanceof ManagementAllowanceAssignment
                ? $b->effectiveSortOrder()
                : (((int) ($b->sort_order ?? 0)) > 0 ? (int) $b->sort_order : (((int) ($b->assignable?->order_index ?? 0)) ?: 9999));

            $aSecondary = ((int) ($a->assignable?->order_index ?? 0)) ?: 9999;
            $bSecondary = ((int) ($b->assignable?->order_index ?? 0)) ?: 9999;

            return [$aPrimary, $aSecondary, (int) $a->id] <=> [$bPrimary, $bSecondary, (int) $b->id];
        })->values();
    }

    /**
     * بناء مصفوفة عناصر اللقطة المرتبة لبند بدل معين
     */
    protected function buildAllowanceSnapshotItems(ManagementAllowance $allowance, float &$totalAmount): array
    {
        $items = [];
        $sortedAssignments = $this->sortAssignments($allowance->assignments);

        foreach ($sortedAssignments as $index => $assignment) {
            $recipient = $assignment->assignable;
            $recipientName = $recipient ? ($recipient->name ?? $recipient->title ?? 'مستحق بدلات') : 'مستحق غير محدد';
            $amount = (float) ($assignment->amount_override ?? $allowance->amount);
            if ($amount <= 0) {
                continue;
            }

            $effOrder = $assignment instanceof ManagementAllowanceAssignment
                ? $assignment->effectiveSortOrder()
                : 9999;

            $items[] = [
                'allowance_id' => $allowance->id,
                'allowance_code' => $allowance->code,
                'allowance_name' => $allowance->name,
                'assignment_id' => $assignment->id,
                'assignable_type' => $assignment->assignable_type,
                'assignable_id' => $assignment->assignable_id,
                'recipient_name' => $recipientName,
                'sort_order' => $effOrder !== 9999 ? $effOrder : ($index + 1),
                'amount' => $amount,
            ];
            $totalAmount = round($totalAmount + $amount, 2);
        }

        return $items;
    }

    /**
     * فرز عناصر كشف الدفعة للعرض أو الطباعة وفق الوضع المختار
     */
    public function sortBatchItems(ManagementAllowanceBatch $batch, string $sortBy = 'custom'): array
    {
        $items = $batch->items_snapshot ?? [];
        if (empty($items) || ! is_array($items)) {
            return [];
        }

        $missingAssignmentIds = [];
        foreach ($items as $it) {
            if (! isset($it['sort_order']) && ! empty($it['assignment_id'])) {
                $missingAssignmentIds[] = (int) $it['assignment_id'];
            }
        }

        $assignmentOrders = [];
        if (! empty($missingAssignmentIds)) {
            $assignments = ManagementAllowanceAssignment::with('assignable')
                ->whereIn('id', array_unique($missingAssignmentIds))
                ->get();
            foreach ($assignments as $asgn) {
                $assignmentOrders[$asgn->id] = $asgn->effectiveSortOrder();
            }
        }

        $enriched = [];
        foreach ($items as $origIdx => $it) {
            $asgnId = (int) ($it['assignment_id'] ?? 0);
            $fallbackOrder = $assignmentOrders[$asgnId] ?? 9999;
            if ($fallbackOrder === 9999) {
                $fallbackOrder = $origIdx + 1;
            }

            $it['sort_order'] = (int) ($it['sort_order'] ?? $fallbackOrder);
            $enriched[] = [
                'orig_index' => $origIdx,
                'item' => $it,
            ];
        }

        $collator = class_exists(\Collator::class) ? new \Collator('ar_EG') : null;

        usort($enriched, function (array $a, array $b) use ($sortBy, $collator) {
            $itemA = $a['item'];
            $itemB = $b['item'];

            if ($sortBy === 'name_asc') {
                $nameA = (string) ($itemA['recipient_name'] ?? $itemA['beneficiary_name'] ?? '');
                $nameB = (string) ($itemB['recipient_name'] ?? $itemB['beneficiary_name'] ?? '');
                $cmp = $collator
                    ? $collator->compare($nameA, $nameB)
                    : strcmp(mb_strtolower($nameA), mb_strtolower($nameB));
                if ($cmp !== 0) {
                    return $cmp;
                }
            } elseif ($sortBy === 'amount_desc') {
                $cmp = (float) ($itemB['amount'] ?? 0) <=> (float) ($itemA['amount'] ?? 0);
                if ($cmp !== 0) {
                    return $cmp;
                }
            } elseif ($sortBy === 'amount_asc') {
                $cmp = (float) ($itemA['amount'] ?? 0) <=> (float) ($itemB['amount'] ?? 0);
                if ($cmp !== 0) {
                    return $cmp;
                }
            }

            return [(int) $itemA['sort_order'], $a['orig_index']] <=> [(int) $itemB['sort_order'], $b['orig_index']];
        });

        return array_values(array_map(fn (array $entry) => $entry['item'], $enriched));
    }

    /**
     * تحديث ترتيب المكلفين لبند بدل معين مع مزامنة الكشوفات غير المصروفة
     */
    public function reorderAssignments(ManagementAllowance $allowance, array $sortOrders, bool $syncBatches = true, ?int $userId = null): void
    {
        DB::transaction(function () use ($allowance, $sortOrders, $syncBatches, $userId) {
            $assignments = $allowance->assignments()->lockForUpdate()->get();
            if ($assignments->isEmpty()) {
                return;
            }

            $oldOrders = $assignments->pluck('sort_order', 'id')->all();

            foreach ($assignments as $index => $asgn) {
                if (array_key_exists($asgn->id, $sortOrders) && is_numeric($sortOrders[$asgn->id])) {
                    $asgn->sort_order = max(1, (int) $sortOrders[$asgn->id]);
                } elseif ((int) $asgn->sort_order <= 0) {
                    $asgn->sort_order = $index + 1;
                }
            }

            $sorted = $assignments->sortBy(fn ($a) => [(int) $a->sort_order, (int) $a->id])->values();
            $newOrderMap = [];
            foreach ($sorted as $idx => $asgn) {
                $seq = $idx + 1;
                if ((int) $asgn->sort_order !== $seq) {
                    $asgn->update(['sort_order' => $seq]);
                } else {
                    $asgn->save();
                }
                $newOrderMap[(int) $asgn->id] = $seq;
            }

            if ($syncBatches && ! empty($newOrderMap)) {
                $pendingBatches = ManagementAllowanceBatch::whereIn('status', ['submitted', 'approved'])
                    ->lockForUpdate()
                    ->get();

                foreach ($pendingBatches as $batch) {
                    $items = $batch->items_snapshot ?? [];
                    if (empty($items) || ! is_array($items)) {
                        continue;
                    }

                    $touched = false;
                    $indexed = [];
                    foreach ($items as $origIdx => $it) {
                        $asgnId = (int) ($it['assignment_id'] ?? 0);
                        if (isset($newOrderMap[$asgnId])) {
                            $it['sort_order'] = $newOrderMap[$asgnId];
                            $touched = true;
                        }
                        $indexed[] = [
                            'sort' => (int) ($it['sort_order'] ?? ($origIdx + 1)),
                            'orig' => $origIdx,
                            'item' => $it,
                        ];
                    }

                    if (! $touched) {
                        continue;
                    }

                    usort($indexed, fn ($a, $b) => [$a['sort'], $a['orig']] <=> [$b['sort'], $b['orig']]);
                    $normalized = [];
                    foreach ($indexed as $idx => $entry) {
                        $item = $entry['item'];
                        $item['sort_order'] = $idx + 1;
                        $normalized[] = $item;
                    }

                    $batch->update(['items_snapshot' => $normalized]);
                }
            }

            AuditLog::create([
                'user_id' => $userId ?? auth()->id(),
                'action' => 'reordered_allowance_assignments',
                'route_name' => 'management-allowances.assignments.reorder',
                'method' => 'PUT',
                'ip_address' => request()?->ip(),
                'auditable_type' => ManagementAllowance::class,
                'auditable_id' => $allowance->id,
                'metadata' => [
                    'allowance_id' => $allowance->id,
                    'allowance_name' => $allowance->name,
                    'old_orders' => $oldOrders,
                    'new_orders' => $newOrderMap,
                    'sync_batches' => $syncBatches,
                ],
            ]);
        });
    }

    /**
     * إعادة ترتيب أسماء المستحقين داخل دفعة بدلات محددة دون المساس بالمبالغ أو القيود
     */
    public function reorderBatchItems(ManagementAllowanceBatch $batch, array $itemSortOrders, bool $syncAssignments = true, ?int $userId = null): void
    {
        DB::transaction(function () use ($batch, $itemSortOrders, $syncAssignments, $userId) {
            $locked = ManagementAllowanceBatch::query()->lockForUpdate()->findOrFail($batch->id);
            $items = $locked->items_snapshot ?? [];

            if (empty($items) || ! is_array($items)) {
                return;
            }

            $allIndicesPresent = count($items) > 0 && collect(array_keys($items))
                ->every(fn ($idx) => array_key_exists($idx, $itemSortOrders) || array_key_exists((string) $idx, $itemSortOrders));

            $indexed = [];
            foreach ($items as $origIdx => $it) {
                $asgnId = (int) ($it['assignment_id'] ?? 0);
                $newOrder = null;

                if ($allIndicesPresent && (array_key_exists($origIdx, $itemSortOrders) || array_key_exists((string) $origIdx, $itemSortOrders))) {
                    $newOrder = (int) ($itemSortOrders[$origIdx] ?? $itemSortOrders[(string) $origIdx]);
                } elseif ($asgnId > 0 && (array_key_exists($asgnId, $itemSortOrders) || array_key_exists((string) $asgnId, $itemSortOrders))) {
                    $newOrder = (int) ($itemSortOrders[$asgnId] ?? $itemSortOrders[(string) $asgnId]);
                }

                $it['sort_order'] = ($newOrder !== null && $newOrder > 0)
                    ? $newOrder
                    : (int) ($it['sort_order'] ?? ($origIdx + 1));

                $indexed[] = [
                    'sort' => $it['sort_order'],
                    'orig' => $origIdx,
                    'item' => $it,
                ];
            }

            usort($indexed, fn ($a, $b) => [$a['sort'], $a['orig']] <=> [$b['sort'], $b['orig']]);

            $normalized = [];
            $assignmentOrdersByAllowance = [];
            foreach ($indexed as $idx => $entry) {
                $item = $entry['item'];
                $seq = $idx + 1;
                $item['sort_order'] = $seq;
                $normalized[] = $item;

                if ($syncAssignments && ! empty($item['assignment_id'])) {
                    $asgnId = (int) $item['assignment_id'];
                    ManagementAllowanceAssignment::where('id', $asgnId)->update(['sort_order' => $seq]);
                    $assignmentOrdersByAllowance[$asgnId] = $seq;
                }
            }

            $locked->update(['items_snapshot' => $normalized]);

            AuditLog::create([
                'user_id' => $userId ?? auth()->id(),
                'action' => 'reordered_batch_items',
                'route_name' => 'management-allowances.batches.reorder',
                'method' => 'PUT',
                'ip_address' => request()?->ip(),
                'auditable_type' => ManagementAllowanceBatch::class,
                'auditable_id' => $locked->id,
                'metadata' => [
                    'batch_number' => $locked->batch_number,
                    'sync_assignments' => $syncAssignments,
                    'assignment_orders' => $assignmentOrdersByAllowance,
                    'ordered_recipients' => array_map(fn ($it) => [
                        'sort_order' => $it['sort_order'],
                        'assignment_id' => $it['assignment_id'] ?? null,
                        'recipient_name' => $it['recipient_name'] ?? '',
                    ], $normalized),
                ],
            ]);
        });
    }

    /**
     * توليد كشف ومطالبة البدلات الشهرية للقائمين على إدارة الصندوق (MGT-ALL-01)
     * يدعم التوليد لبند محدد، أو توليد كشوفات منفصلة لكل بند على حدة (لكل بند كشف وقيد وشيك مستقل)
     */
    public function generateMonthlyBatch(
        int $year,
        int $month,
        Carbon|string $paymentDate,
        ?int $allowanceId = null,
        ?int $userId = null,
        bool $splitAll = false
    ): array|ManagementAllowanceBatch {
        $dateObj = Carbon::parse($paymentDate);
        $this->periodService->assertOpen($dateObj->toDateString());

        // الحالة الأولى: توليد كشوفات منفصلة لكل بند على حدة
        if ($splitAll) {
            $allowances = ManagementAllowance::where('is_active', true)
                ->where('effective_from', '<=', $dateObj->toDateString())
                ->where(function ($q) use ($dateObj) {
                    $q->whereNull('effective_to')
                        ->orWhere('effective_to', '>=', $dateObj->toDateString());
                })
                ->orderBy('sort_order')
                ->orderBy('id')
                ->with(['assignments' => function ($q) use ($dateObj) {
                    $q->where('is_active', true)
                        ->where('effective_from', '<=', $dateObj->toDateString())
                        ->where(function ($sub) use ($dateObj) {
                            $sub->whereNull('effective_to')
                                ->orWhere('effective_to', '>=', $dateObj->toDateString());
                        })
                        ->orderBy('sort_order', 'asc')
                        ->orderBy('id', 'asc')
                        ->with('assignable');
                }])
                ->get();

            $batches = [];
            foreach ($allowances as $allowance) {
                if ($allowance->assignments->isEmpty()) {
                    continue;
                }

                $existing = ManagementAllowanceBatch::where('year', $year)
                    ->where('month', $month)
                    ->where('management_allowance_id', $allowance->id)
                    ->whereIn('status', ['submitted', 'approved', 'paid'])
                    ->first();

                if ($existing) {
                    continue;
                }

                $totalAmount = 0.0;
                $items = $this->buildAllowanceSnapshotItems($allowance, $totalAmount);

                if (empty($items) || $totalAmount <= 0) continue;

                $batchNumber = 'MGT-BAT-' . $allowance->code . '-' . $year . str_pad((string) $month, 2, '0', STR_PAD_LEFT) . '-' . time() . rand(10, 99);
                $batch = ManagementAllowanceBatch::create([
                    'batch_number' => $batchNumber,
                    'management_allowance_id' => $allowance->id,
                    'year' => $year,
                    'month' => $month,
                    'payment_date' => $dateObj->toDateString(),
                    'total_amount' => $totalAmount,
                    'recipients_count' => count($items),
                    'items_snapshot' => $items,
                    'status' => 'submitted',
                    'created_by' => $userId ?? auth()->id(),
                    'notes' => "كشف {$allowance->name} لشهر {$month}/{$year}",
                ]);

                AuditLog::create([
                    'user_id' => $userId ?? auth()->id(),
                    'action' => 'generate_management_allowance_batch',
                    'route_name' => 'management-allowances.batches.generate',
                    'method' => 'POST',
                    'ip_address' => request()->ip(),
                    'auditable_type' => ManagementAllowanceBatch::class,
                    'auditable_id' => $batch->id,
                    'metadata' => [
                        'batch_number' => $batchNumber,
                        'allowance_id' => $allowance->id,
                        'allowance_name' => $allowance->name,
                        'total_amount' => $totalAmount,
                        'recipients_count' => count($items),
                    ],
                ]);

                $batches[] = $batch;
            }

            if (empty($batches)) {
                throw ValidationException::withMessages([
                    'general' => "لا توجد بنود بدلات أو تكليفات غير منشأة لشهر ({$month}/{$year})، أو تم إنشاء كشوفات لجميع البنود مسبقاً.",
                ]);
            }

            return $batches;
        }

        // الحالة الثانية: توليد كشف لبند محدد بالاسم والكود
        if ($allowanceId) {
            $existing = ManagementAllowanceBatch::where('year', $year)
                ->where('month', $month)
                ->where('management_allowance_id', $allowanceId)
                ->whereIn('status', ['submitted', 'approved', 'paid'])
                ->first();

            if ($existing) {
                throw ValidationException::withMessages([
                    'month' => "توجد دفعة سابقة منشأة بالفعل لبند [{$existing->notes}] لشهر ({$month}/{$year}) برقم [{$existing->batch_number}].",
                ]);
            }

            $allowance = ManagementAllowance::where('id', $allowanceId)
                ->with(['assignments' => function ($q) use ($dateObj) {
                    $q->where('is_active', true)
                        ->where('effective_from', '<=', $dateObj->toDateString())
                        ->where(function ($sub) use ($dateObj) {
                            $sub->whereNull('effective_to')
                                ->orWhere('effective_to', '>=', $dateObj->toDateString());
                        })
                        ->orderBy('sort_order', 'asc')
                        ->orderBy('id', 'asc')
                        ->with('assignable');
                }])
                ->firstOrFail();

            $totalAmount = 0.0;
            $items = $this->buildAllowanceSnapshotItems($allowance, $totalAmount);

            if (empty($items) || $totalAmount <= 0) {
                throw ValidationException::withMessages([
                    'general' => "لا توجد تكليفات نشطة مستحقة للصرف لبند [{$allowance->name}] في تاريخ الدفعة المحدد.",
                ]);
            }

            $batchNumber = 'MGT-BAT-' . $allowance->code . '-' . $year . str_pad((string) $month, 2, '0', STR_PAD_LEFT) . '-' . time();
            $batch = ManagementAllowanceBatch::create([
                'batch_number' => $batchNumber,
                'management_allowance_id' => $allowance->id,
                'year' => $year,
                'month' => $month,
                'payment_date' => $dateObj->toDateString(),
                'total_amount' => $totalAmount,
                'recipients_count' => count($items),
                'items_snapshot' => $items,
                'status' => 'submitted',
                'created_by' => $userId ?? auth()->id(),
                'notes' => "كشف {$allowance->name} لشهر {$month}/{$year}",
            ]);

            AuditLog::create([
                'user_id' => $userId ?? auth()->id(),
                'action' => 'generate_management_allowance_batch',
                'route_name' => 'management-allowances.batches.generate',
                'method' => 'POST',
                'ip_address' => request()->ip(),
                'auditable_type' => ManagementAllowanceBatch::class,
                'auditable_id' => $batch->id,
                'metadata' => [
                    'batch_number' => $batchNumber,
                    'allowance_id' => $allowance->id,
                    'allowance_name' => $allowance->name,
                    'total_amount' => $totalAmount,
                    'recipients_count' => count($items),
                ],
            ]);

            return $batch;
        }

        // الحالة الثالثة (افتراضي): فحص إن كان هناك بند واحد متاح، أو التوليد العام
        $existing = ManagementAllowanceBatch::where('year', $year)
            ->where('month', $month)
            ->whereIn('status', ['submitted', 'approved', 'paid'])
            ->first();

        if ($existing) {
            throw ValidationException::withMessages([
                'month' => "توجد دفعة بدلات إدارة سابقة منشأة بالفعل لشهر ({$month}/{$year}) برقم [{$existing->batch_number}].",
            ]);
        }

        $allowances = ManagementAllowance::where('is_active', true)
            ->where('effective_from', '<=', $dateObj->toDateString())
            ->where(function ($q) use ($dateObj) {
                $q->whereNull('effective_to')
                    ->orWhere('effective_to', '>=', $dateObj->toDateString());
            })
            ->orderBy('sort_order')
            ->orderBy('id')
            ->with(['assignments' => function ($q) use ($dateObj) {
                $q->where('is_active', true)
                    ->where('effective_from', '<=', $dateObj->toDateString())
                    ->where(function ($sub) use ($dateObj) {
                        $sub->whereNull('effective_to')
                            ->orWhere('effective_to', '>=', $dateObj->toDateString());
                    })
                    ->orderBy('sort_order', 'asc')
                    ->orderBy('id', 'asc')
                    ->with('assignable');
            }])
            ->get();

        $items = [];
        $totalAmount = 0.0;
        $singleAllowance = $allowances->count() === 1 ? $allowances->first() : null;

        foreach ($allowances as $allowance) {
            $items = array_merge($items, $this->buildAllowanceSnapshotItems($allowance, $totalAmount));
        }

        if (empty($items) || $totalAmount <= 0) {
            throw ValidationException::withMessages([
                'general' => 'لا توجد بدلات أو تكليفات مستحقة نشطة للصرف في تاريخ الدفعة المحدد.',
            ]);
        }

        $batchNumber = 'MGT-BAT-' . ($singleAllowance ? $singleAllowance->code . '-' : '') . $year . str_pad((string) $month, 2, '0', STR_PAD_LEFT) . '-' . time();

        $batch = ManagementAllowanceBatch::create([
            'batch_number' => $batchNumber,
            'management_allowance_id' => $singleAllowance?->id,
            'year' => $year,
            'month' => $month,
            'payment_date' => $dateObj->toDateString(),
            'total_amount' => $totalAmount,
            'recipients_count' => count($items),
            'items_snapshot' => $items,
            'status' => 'submitted',
            'created_by' => $userId ?? auth()->id(),
            'notes' => $singleAllowance ? "كشف {$singleAllowance->name} لشهر {$month}/{$year}" : "كشف بدلات ومكافآت إدارة الصندوق لشهر {$month}/{$year}",
        ]);

        AuditLog::create([
            'user_id' => $userId ?? auth()->id(),
            'action' => 'generate_management_allowance_batch',
            'route_name' => 'management-allowances.batches.generate',
            'method' => 'POST',
            'ip_address' => request()->ip(),
            'auditable_type' => ManagementAllowanceBatch::class,
            'auditable_id' => $batch->id,
            'metadata' => [
                'batch_number' => $batchNumber,
                'total_amount' => $totalAmount,
                'recipients_count' => count($items),
            ],
        ]);

        return $batch;
    }

    /**
     * اعتماد دفعة البدلات الإدارية وفق ضوابط الفصل بين المهام (Maker-Checker)
     */
    public function approveBatch(ManagementAllowanceBatch $batch, int $userId): ManagementAllowanceBatch
    {
        return DB::transaction(function () use ($batch, $userId) {
            $locked = ManagementAllowanceBatch::query()->lockForUpdate()->findOrFail($batch->id);

            if ($locked->status !== 'submitted') {
                throw ValidationException::withMessages([
                    'general' => 'لا يمكن اعتماد الدفعة إلا إذا كانت في حالة قيد المراجعة.',
                ]);
            }

            if ($this->fundConfig->isMakerCheckerEnforced() && (int) $locked->created_by === $userId) {
                abort(403, 'مبدأ الفصل بين المهام (Maker-Checker): لا يجوز لمنشئ دفعة البدلات اعتمادها بنفسه.');
            }

            $locked->update([
                'status' => 'approved',
                'approved_by' => $userId,
            ]);

            AuditLog::create([
                'user_id' => $userId,
                'action' => 'approve_management_allowance_batch',
                'route_name' => 'management-allowances.batches.approve',
                'method' => 'POST',
                'ip_address' => request()->ip(),
                'auditable_type' => ManagementAllowanceBatch::class,
                'auditable_id' => $locked->id,
            ]);

            return $locked;
        });
    }

    /**
     * صرف دفعة البدلات الإدارية وإصدار سند الصرف والقيد المحاسبي المتزن (MGT-ALL-01)
     */
    public function disburseBatch(ManagementAllowanceBatch $batch, array $paymentData, int $userId): ManagementAllowanceBatch
    {
        $paymentDate = $paymentData['payment_date'] ?? $batch->payment_date->toDateString();
        $this->periodService->assertOpen($paymentDate);

        return DB::transaction(function () use ($batch, $paymentData, $paymentDate, $userId) {
            $locked = ManagementAllowanceBatch::query()->lockForUpdate()->findOrFail($batch->id);

            if ($locked->status !== 'approved') {
                throw ValidationException::withMessages([
                    'general' => 'لا يمكن صرف الدفعة إلا بعد اعتمادها رسمياً.',
                ]);
            }

            if ($this->fundConfig->isMakerCheckerEnforced() && ! (auth()->user()?->hasRole('super_admin')) && (int) $locked->created_by === $userId) {
                abort(403, 'مبدأ الفصل بين المهام (Maker-Checker): لا يجوز لمنشئ الدفعة صرفها بنفسه.');
            }

            $paymentMethodCode = $paymentData['payment_method'] ?? 'bank_transfer';
            $bankAccount = PaymentMethod::resolveAccount($paymentMethodCode, 'default_bank', '1101');

            $allowance = $locked->managementAllowance;
            $allowanceName = $allowance ? $allowance->name : ($locked->notes ?: 'بدلات ومكافآت إدارة الصندوق');

            // الحساب المدين: إن كان للبند حساب مخصص في دليل الحسابات يتم استخدامه، أو الحساب الافتراضي
            $adminExpenseAccount = null;
            if ($allowance && $allowance->account_id) {
                $adminExpenseAccount = $allowance->account;
            }
            if (! $adminExpenseAccount) {
                $expenseCode = \App\Models\Account::where('code', '5105')->where('is_active', true)->exists() ? '5105' : '5201';
                $adminExpenseAccount = fund_account('management_expense', $expenseCode);
            }

            if (! $bankAccount || ! $adminExpenseAccount) {
                throw new \Exception("لم يتم العثور على حساب البنك (1101) أو المصروفات الإدارية في دليل الحسابات.");
            }

            $totalAmount = (float) $locked->total_amount;
            $voucherNumber = $this->sequenceService->nextVoucherNumber('payment', $paymentDate);
            $issuedCheck = null;
            $checkNote = '';

            if ($paymentMethodCode === 'cheque') {
                $checkbookId = $paymentData['checkbook_id'] ?? null;
                $manualCheckNumber = $paymentData['check_number'] ?? ($paymentData['manual_check_number'] ?? null);
                $book = $checkbookId ? Checkbook::find($checkbookId) : Checkbook::where('status', 'active')->first();
                if ($book) {
                    $issuedCheck = app(CheckDisbursementService::class)->issueCheck(
                        checkbook: $book,
                        amount: $totalAmount,
                        beneficiaryName: "مستحقي {$allowanceName}",
                        nationalId: null,
                        relationship: 'بدلات ومكافآت إدارة الصندوق',
                        writingDate: $paymentDate,
                        payable: $locked,
                        manualCheckNumber: $manualCheckNumber
                    );
                    $checkNote = " (شيك بنكي رقم: {$issuedCheck->check_number})";
                }
            }

            $voucher = Voucher::create([
                'voucher_number' => $voucherNumber,
                'type' => 'payment',
                'amount' => $totalAmount,
                'member_id' => null,
                'check_id' => $issuedCheck?->id,
                'payment_method' => $paymentData['payment_method'] ?? 'bank_transfer',
                'voucher_date' => $paymentDate,
                'notes' => "صرف {$allowanceName} لشهر ({$locked->month}/{$locked->year}) - إجمالي {$locked->recipients_count} مستحق{$checkNote}",
            ]);

            $entry = $this->accountingService->createJournalEntry(
                date: $paymentDate,
                description: "إثبات صرف {$allowanceName} عن شهر {$locked->month}/{$locked->year} برقم سند {$voucherNumber}",
                lines: [
                    [
                        'account_id' => $adminExpenseAccount->id,
                        'debit' => $totalAmount,
                        'credit' => 0,
                        'memo' => "مصروفات {$allowanceName} شهر {$locked->month}/{$locked->year}",
                    ],
                    [
                        'account_id' => $bankAccount->id,
                        'debit' => 0,
                        'credit' => $totalAmount,
                        'memo' => "صرف بالبنك لسند رقم {$voucherNumber} ({$allowanceName})",
                    ],
                ],
                referenceType: ManagementAllowanceBatch::class,
                referenceId: $locked->id
            );

            $voucher->update(['journal_entry_id' => $entry->id]);

            $locked->update([
                'status' => 'paid',
                'voucher_id' => $voucher->id,
                'journal_entry_id' => $entry->id,
            ]);

            AuditLog::create([
                'user_id' => $userId,
                'action' => 'pay_management_allowance_batch',
                'route_name' => 'management-allowances.batches.pay',
                'method' => 'POST',
                'ip_address' => request()->ip(),
                'auditable_type' => ManagementAllowanceBatch::class,
                'auditable_id' => $locked->id,
                'metadata' => [
                    'voucher_id' => $voucher->id,
                    'journal_entry_id' => $entry->id,
                    'amount' => $totalAmount,
                ],
            ]);

            return $locked;
        });
    }
}
