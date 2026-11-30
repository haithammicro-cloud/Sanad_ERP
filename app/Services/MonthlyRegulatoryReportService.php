<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Entity;
use App\Models\LoanInstallment;
use App\Models\MemberUnpaidLeave;
use App\Models\MonthlyRegulatoryTask;
use App\Models\MonthlySubscription;
use App\Models\Setting;
use App\Models\Voucher;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class MonthlyRegulatoryReportService
{
    public const DEADLINE_SETTING_KEY = 'monthly_regulatory_deadline_day';
    public const DEFAULT_DEADLINE_DAY = 5;

    public function getDeadlineDay(): int
    {
        $val = Setting::where('key', self::DEADLINE_SETTING_KEY)->value('value');
        $day = $val !== null ? (int) $val : self::DEFAULT_DEADLINE_DAY;

        return max(1, min(28, $day));
    }

    public function computeDueDate(int $year, int $month, ?int $deadlineDay = null): Carbon
    {
        $day = $deadlineDay ?? $this->getDeadlineDay();

        return Carbon::create($year, $month, 1)->addMonth()->day($day)->startOfDay();
    }

    public static function getDefaultTaskDefinitions(): array
    {
        return [
            [
                'task_code' => 'payroll_reconciliation',
                'title' => 'مطابقة وتسوية حافظة المرتبات والاستقطاعات الشهرية',
                'category' => 'subscriptions',
                'target_entity' => 'الجهات والإدارات المحصلة',
            ],
            [
                'task_code' => 'subscriptions_arrears_review',
                'title' => 'حصر ومتابعة تحصيل متأخرات الاشتراكات الشهرية',
                'category' => 'subscriptions',
                'target_entity' => 'إدارة الاستحقاقات والهيئة',
            ],
            [
                'task_code' => 'loans_installments_followup',
                'title' => 'مراجعة ومتابعة تحصيل متأخرات أقساط القروض',
                'category' => 'loans',
                'target_entity' => 'لجنة القروض والمرتبات',
            ],
            [
                'task_code' => 'unpaid_leaves_followup',
                'title' => 'متابعة وتحصيل مستحقات الإجازات بدون مرتب (المادتين 7 و 8)',
                'category' => 'leaves',
                'target_entity' => 'شؤون الأعضاء والجهات',
            ],
            [
                'task_code' => 'erroneous_collections_refund',
                'title' => 'فحص وحصر ورد المبالغ المحصلة بالخطأ (اشتراكات / قروض / إجازات)',
                'category' => 'refunds',
                'target_entity' => 'الإدارة المالية والمراجعة الداخلية',
            ],
            [
                'task_code' => 'entity_delivery_reports',
                'title' => 'إصدار واعتماد وتسليم الكشوف والتقارير الرقابية للجهات المختصة',
                'category' => 'delivery',
                'target_entity' => 'الهيئة العامة للرقابة المالية / جهات العمل',
            ],
        ];
    }

    public function ensureTasksForMonth(int $year, int $month): Collection
    {
        $dueDate = $this->computeDueDate($year, $month);

        foreach (self::getDefaultTaskDefinitions() as $def) {
            $task = MonthlyRegulatoryTask::firstOrCreate(
                [
                    'year' => $year,
                    'month' => $month,
                    'task_code' => $def['task_code'],
                ],
                [
                    'title' => $def['title'],
                    'category' => $def['category'],
                    'target_entity' => $def['target_entity'],
                    'due_date' => $dueDate->toDateString(),
                    'status' => MonthlyRegulatoryTask::STATUS_PENDING,
                ]
            );

            // مزامنة موعد الاستحقاق للمهام غير المنتهية عند تعديل اليوم المعتمد من الإعدادات
            if (! $task->isDone() && $task->due_date?->toDateString() !== $dueDate->toDateString()) {
                $task->update(['due_date' => $dueDate->toDateString()]);
            }
        }

        return MonthlyRegulatoryTask::with(['assignee', 'updater'])
            ->where('year', $year)
            ->where('month', $month)
            ->orderBy('id')
            ->get();
    }

    /**
     * تقرير تحصيل المتأخرات عبر المحاور الثلاثة (اشتراكات - قروض - إجازات)
     */
    public function getArrearsReport(int $year, int $month, ?int $entityId = null, string $pillar = 'all'): array
    {
        $periodEnd = Carbon::create($year, $month, 1)->endOfMonth()->toDateString();

        $subscriptions = collect();
        $loans = collect();
        $leaves = collect();

        if (in_array($pillar, ['all', 'subscriptions'], true)) {
            $subQuery = MonthlySubscription::with(['member.entity', 'member.departmentRef', 'subscriptionDetail', 'subscriptionType'])
                ->where('is_paid', false)
                ->where('subscription_amount', '>', 0)
                ->where(function ($q) use ($year, $month) {
                    $q->where('year', '<', $year)
                        ->orWhere(function ($sub) use ($year, $month) {
                            $sub->where('year', $year)->where('month', '<=', $month);
                        });
                });

            if ($entityId) {
                $subQuery->whereHas('member', fn ($mq) => $mq->where('entity_id', $entityId));
            }

            $subscriptions = $subQuery->orderByDesc('year')->orderByDesc('month')->limit(300)->get();
        }

        if (in_array($pillar, ['all', 'loans'], true)) {
            $loanQuery = LoanInstallment::with(['member.entity', 'member.departmentRef', 'loan'])
                ->where('is_paid', false)
                ->whereDate('due_date', '<=', $periodEnd)
                ->whereHas('loan', fn ($lq) => $lq->whereIn('status', ['active', 'approved']));

            if ($entityId) {
                $loanQuery->whereHas('member', fn ($mq) => $mq->where('entity_id', $entityId));
            }

            $loans = $loanQuery->orderBy('due_date')->limit(300)->get();
        }

        if (in_array($pillar, ['all', 'leaves'], true)) {
            $leaveQuery = MemberUnpaidLeave::with(['member.entity', 'member.departmentRef'])
                ->where('remaining_amount', '>', 0)
                ->whereDate('start_date', '<=', $periodEnd);

            if ($entityId) {
                $leaveQuery->whereHas('member', fn ($mq) => $mq->where('entity_id', $entityId));
            }

            $leaves = $leaveQuery->orderBy('start_date')->limit(300)->get();
        }

        $subscriptionsTotal = round((float) $subscriptions->sum('subscription_amount'), 2);
        $loansTotal = round((float) $loans->sum(function ($inst) {
            return (float) $inst->principal_amount + (float) $inst->interest_amount + (float) $inst->delay_penalty;
        }), 2);
        $leavesTotal = round((float) $leaves->sum('remaining_amount'), 2);

        $entityBreakdown = $this->buildEntityBreakdown($subscriptions, $loans, $leaves);

        return [
            'subscriptions' => $subscriptions,
            'loans' => $loans,
            'leaves' => $leaves,
            'totals' => [
                'subscriptions_count' => $subscriptions->count(),
                'subscriptions_amount' => $subscriptionsTotal,
                'loans_count' => $loans->count(),
                'loans_amount' => $loansTotal,
                'leaves_count' => $leaves->count(),
                'leaves_amount' => $leavesTotal,
                'grand_total' => round($subscriptionsTotal + $loansTotal + $leavesTotal, 2),
            ],
            'entity_breakdown' => $entityBreakdown,
        ];
    }

    /**
     * تقرير رد التحصيل عن طريق الخطأ (اشتراكات - قروض - إجازات)
     */
    public function getErroneousRefundsReport(int $year, int $month, ?int $entityId = null, string $pillar = 'all'): array
    {
        $periodStart = Carbon::create($year, $month, 1)->startOfMonth()->toDateString();
        $periodEnd = Carbon::create($year, $month, 1)->endOfMonth()->toDateString();

        $voucherQuery = Voucher::with(['member.entity', 'member.departmentRef'])
            ->where('type', 'payment')
            ->whereBetween('voucher_date', [$periodStart, $periodEnd])
            ->where(function ($q) {
                $q->where('notes', 'like', '%عكسي%')
                    ->orWhere('notes', 'like', '%بالخطأ%')
                    ->orWhere('notes', 'like', '%رد أمانات%')
                    ->orWhere('notes', 'like', '%2205%')
                    ->orWhere('notes', 'like', '%إلغاء سداد%');
            });

        if ($entityId) {
            $voucherQuery->whereHas('member', fn ($mq) => $mq->where('entity_id', $entityId));
        }

        $vouchers = $voucherQuery->orderByDesc('voucher_date')->orderByDesc('id')->get();

        $subscriptions = collect();
        $loans = collect();
        $leaves = collect();

        foreach ($vouchers as $v) {
            $notes = (string) ($v->notes ?? '');
            $row = [
                'id' => $v->id,
                'voucher_number' => $v->voucher_number,
                'date' => $v->voucher_date?->format('Y-m-d') ?? '-',
                'member_name' => $v->member?->name ?? 'صرف / رد عام',
                'member_code' => $v->member?->employee_id ?: ($v->member?->code ?? '-'),
                'entity_name' => $v->member?->entity?->name ?? ($v->member?->organization ?? 'غير محدد'),
                'amount' => round((float) $v->amount, 2),
                'journal_entry_id' => $v->journal_entry_id,
                'notes' => $notes,
            ];

            if (str_contains($notes, 'قسط') || str_contains($notes, 'قرض') || str_contains($notes, 'سلفة')) {
                if (in_array($pillar, ['all', 'loans'], true)) {
                    $loans->push($row);
                }
            } elseif (str_contains($notes, 'إجازة') || str_contains($notes, 'اجازة')) {
                if (in_array($pillar, ['all', 'leaves'], true)) {
                    $leaves->push($row);
                }
            } else {
                if (in_array($pillar, ['all', 'subscriptions'], true)) {
                    $subscriptions->push($row);
                }
            }
        }

        // تضمين سجلات التدقيق لعمليات العكس الجماعي غير المربوطة بسندات في الفترة (إن وجدت)
        $auditReversals = AuditLog::with('user')
            ->whereIn('action', ['batch_reverse_subscriptions', 'payroll_surplus_refund', 'loan_installment_reversed'])
            ->whereBetween('created_at', [$periodStart . ' 00:00:00', $periodEnd . ' 23:59:59'])
            ->latest()
            ->take(50)
            ->get();

        $subscriptionsTotal = round((float) $subscriptions->sum('amount'), 2);
        $loansTotal = round((float) $loans->sum('amount'), 2);
        $leavesTotal = round((float) $leaves->sum('amount'), 2);

        return [
            'subscriptions' => $subscriptions,
            'loans' => $loans,
            'leaves' => $leaves,
            'audit_reversals' => $auditReversals,
            'totals' => [
                'subscriptions_count' => $subscriptions->count(),
                'subscriptions_amount' => $subscriptionsTotal,
                'loans_count' => $loans->count(),
                'loans_amount' => $loansTotal,
                'leaves_count' => $leaves->count(),
                'leaves_amount' => $leavesTotal,
                'grand_total' => round($subscriptionsTotal + $loansTotal + $leavesTotal, 2),
            ],
        ];
    }

    /**
     * ملخص تنبيهات المهام الرقابية الشهرية للوحة التحكم والشريط العلوي
     */
    public function getDashboardAlertSummary(?Carbon $today = null): array
    {
        $now = ($today ?? Carbon::today())->copy();
        // نتابع الشهر السابق مباشرة إذا كنا في بداية الشهر (فترة التسليم)، أو الشهر الحالي
        $targetDate = $now->day <= max(10, $this->getDeadlineDay() + 3)
            ? $now->copy()->subMonthNoOverflow()
            : $now->copy();

        $targetYear = (int) $targetDate->year;
        $targetMonth = (int) $targetDate->month;

        $tasks = $this->ensureTasksForMonth($targetYear, $targetMonth);
        $dueDate = $this->computeDueDate($targetYear, $targetMonth);

        $pendingCount = $tasks->filter(fn ($t) => ! $t->isDone())->count();
        $completedCount = $tasks->filter(fn ($t) => $t->isDone())->count();
        $deliveredCount = $tasks->where('status', MonthlyRegulatoryTask::STATUS_DELIVERED)->count();
        $overdueCount = $tasks->filter(fn ($t) => $t->isOverdue($now))->count();
        $daysRemaining = (int) $now->copy()->startOfDay()->diffInDays($dueDate, false);

        $urgency = 'success';
        if ($overdueCount > 0) {
            $urgency = 'danger';
        } elseif ($pendingCount > 0 && $daysRemaining <= 3) {
            $urgency = 'warning';
        } elseif ($pendingCount > 0) {
            $urgency = 'info';
        }

        return [
            'year' => $targetYear,
            'month' => $targetMonth,
            'deadline_day' => $this->getDeadlineDay(),
            'due_date' => $dueDate->format('Y-m-d'),
            'days_remaining' => $daysRemaining,
            'total_tasks' => $tasks->count(),
            'pending_count' => $pendingCount,
            'completed_count' => $completedCount,
            'delivered_count' => $deliveredCount,
            'overdue_count' => $overdueCount,
            'urgency' => $urgency,
            'tasks' => $tasks,
        ];
    }

    protected function buildEntityBreakdown(Collection $subscriptions, Collection $loans, Collection $leaves): array
    {
        $map = [];

        $add = function (?Entity $entity, ?string $fallbackName, string $bucket, float $amount) use (&$map) {
            $key = $entity ? 'ent_' . $entity->id : 'name_' . md5((string) $fallbackName);
            if (! isset($map[$key])) {
                $map[$key] = [
                    'entity_id' => $entity?->id,
                    'entity_name' => $entity?->name ?? ($fallbackName ?: 'غير مصنف / عام'),
                    'subscriptions' => 0.0,
                    'loans' => 0.0,
                    'leaves' => 0.0,
                    'total' => 0.0,
                ];
            }
            $map[$key][$bucket] = round($map[$key][$bucket] + $amount, 2);
            $map[$key]['total'] = round($map[$key]['total'] + $amount, 2);
        };

        foreach ($subscriptions as $s) {
            $add($s->member?->entity, $s->member?->organization, 'subscriptions', (float) $s->subscription_amount);
        }
        foreach ($loans as $l) {
            $amt = (float) $l->principal_amount + (float) $l->interest_amount + (float) $l->delay_penalty;
            $add($l->member?->entity, $l->member?->organization, 'loans', $amt);
        }
        foreach ($leaves as $lv) {
            $add($lv->member?->entity, $lv->member?->organization, 'leaves', (float) $lv->remaining_amount);
        }

        uasort($map, fn ($a, $b) => $b['total'] <=> $a['total']);

        return array_values($map);
    }
}
