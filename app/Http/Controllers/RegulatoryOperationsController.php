<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Entity;
use App\Models\MonthlyRegulatoryTask;
use App\Services\MonthlyRegulatoryReportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RegulatoryOperationsController extends Controller
{
    public function __construct(
        protected MonthlyRegulatoryReportService $regulatoryService
    ) {}

    public function index(Request $request): View
    {
        $year = (int) $request->input('year', date('Y'));
        $month = (int) $request->input('month', date('n'));
        $entityId = $request->filled('entity_id') ? (int) $request->input('entity_id') : null;
        $pillar = $request->input('pillar', 'all');
        $activeTab = $request->input('tab', 'checklist');

        if (! in_array($pillar, ['all', 'subscriptions', 'loans', 'leaves'], true)) {
            $pillar = 'all';
        }

        $tasks = $this->regulatoryService->ensureTasksForMonth($year, $month);
        $deadlineDay = $this->regulatoryService->getDeadlineDay();
        $dueDate = $this->regulatoryService->computeDueDate($year, $month, $deadlineDay);
        $alertSummary = $this->regulatoryService->getDashboardAlertSummary();

        $arrearsData = $this->regulatoryService->getArrearsReport($year, $month, $entityId, $pillar);
        $refundsData = $this->regulatoryService->getErroneousRefundsReport($year, $month, $entityId, $pillar);

        $entities = Entity::orderBy('type')->orderBy('name')->get();

        return view('regulatory_operations.index', compact(
            'year',
            'month',
            'entityId',
            'pillar',
            'activeTab',
            'tasks',
            'deadlineDay',
            'dueDate',
            'alertSummary',
            'arrearsData',
            'refundsData',
            'entities'
        ));
    }

    public function updateTask(Request $request, MonthlyRegulatoryTask $task): RedirectResponse
    {
        $validated = $request->validate([
            'status' => 'required|in:pending,in_progress,completed,delivered',
            'target_entity' => 'nullable|string|max:255',
            'delivery_reference' => 'nullable|string|max:120',
            'notes' => 'nullable|string|max:1000',
        ]);

        $oldValues = $task->only(['status', 'target_entity', 'delivery_reference', 'notes']);

        $updateData = [
            'status' => $validated['status'],
            'target_entity' => $validated['target_entity'] ?? $task->target_entity,
            'delivery_reference' => $validated['delivery_reference'] ?? $task->delivery_reference,
            'notes' => $validated['notes'] ?? $task->notes,
            'updated_by' => auth()->id(),
        ];

        if ($validated['status'] === MonthlyRegulatoryTask::STATUS_COMPLETED && ! $task->completed_at) {
            $updateData['completed_at'] = now();
        } elseif ($validated['status'] === MonthlyRegulatoryTask::STATUS_DELIVERED) {
            $updateData['completed_at'] ??= now();
            $updateData['delivered_at'] = now();
        } elseif (in_array($validated['status'], [MonthlyRegulatoryTask::STATUS_PENDING, MonthlyRegulatoryTask::STATUS_IN_PROGRESS], true)) {
            $updateData['completed_at'] = null;
            $updateData['delivered_at'] = null;
        }

        $task->update($updateData);

        AuditLog::create([
            'user_id' => auth()->id() ?? 1,
            'action' => 'update_monthly_regulatory_task',
            'auditable_type' => MonthlyRegulatoryTask::class,
            'auditable_id' => $task->id,
            'old_values' => $oldValues,
            'new_values' => $task->only(['status', 'target_entity', 'delivery_reference', 'notes']),
            'metadata' => [
                'year' => $task->year,
                'month' => $task->month,
                'task_code' => $task->task_code,
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()
            ->route('regulatory.operations.index', [
                'year' => $task->year,
                'month' => $task->month,
                'tab' => 'checklist',
            ])
            ->with('success', "تم تحديث حالة الإجراء الرقابي «{$task->title}» بنجاح.");
    }

    public function print(Request $request): View
    {
        $year = (int) $request->input('year', date('Y'));
        $month = (int) $request->input('month', date('n'));
        $entityId = $request->filled('entity_id') ? (int) $request->input('entity_id') : null;
        $reportType = $request->input('report_type', 'arrears_all');
        $pillar = $request->input('pillar', 'all');

        if (str_ends_with($reportType, '_subscriptions')) {
            $pillar = 'subscriptions';
        } elseif (str_ends_with($reportType, '_loans')) {
            $pillar = 'loans';
        } elseif (str_ends_with($reportType, '_leaves')) {
            $pillar = 'leaves';
        }

        $tasks = $this->regulatoryService->ensureTasksForMonth($year, $month);
        $deadlineDay = $this->regulatoryService->getDeadlineDay();
        $dueDate = $this->regulatoryService->computeDueDate($year, $month, $deadlineDay);
        $arrearsData = $this->regulatoryService->getArrearsReport($year, $month, $entityId, $pillar);
        $refundsData = $this->regulatoryService->getErroneousRefundsReport($year, $month, $entityId, $pillar);
        $selectedEntity = $entityId ? Entity::find($entityId) : null;

        return view('regulatory_operations.print', compact(
            'year',
            'month',
            'entityId',
            'selectedEntity',
            'reportType',
            'pillar',
            'tasks',
            'deadlineDay',
            'dueDate',
            'arrearsData',
            'refundsData'
        ));
    }
}
