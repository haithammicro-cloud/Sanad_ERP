<?php

namespace App\Services\Reports;

use App\Exceptions\Reports\UnknownReportFieldException;
use App\Exceptions\Reports\UnsupportedOperationException;
use App\Models\AuditLog;
use App\Models\Member;
use App\Models\ReportField;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class ReportQueryEngine
{
    public function __construct(
        protected ReportFieldResolver $resolver
    ) {}

    /**
     * تنفيذ استعلام التقارير المقيد مع تطبيق الحوكمة والتدقيق الجنائي
     *
     * @throws UnknownReportFieldException
     * @throws UnsupportedOperationException
     */
    public function run(ReportQuerySpec $spec, User $user, bool $forceSync = false): array
    {
        $startTime = microtime(true);

        // 1. استخراج وفحص كافة الحقول المشار إليها في الطلب
        $referencedKeys = $spec->getAllReferencedFieldKeys();

        /** @var Collection<string, ReportField> $fieldsMap */
        $fieldsMap = ReportField::active()
            ->whereIn('key', $referencedKeys)
            ->get()
            ->keyBy('key');

        // التحقق من أن كل حقل مسجل في الكتالوج ونشط
        foreach ($referencedKeys as $key) {
            if (!$fieldsMap->has($key)) {
                throw new UnknownReportFieldException($key);
            }
        }

        // 2. فحص صلاحيات الحقول الحساسة (Field-Level Permissions)
        $hasSensitivePermission = $user->can('reports.sensitive.view');
        $activeFields = [];
        $excludedFields = [];

        foreach ($spec->fields as $fieldKey) {
            $field = $fieldsMap->get($fieldKey);
            if ($field && $field->isRestricted() && !$hasSensitivePermission) {
                $excludedFields[] = [
                    'key' => $field->key,
                    'label_ar' => $field->label_ar,
                    'reason' => 'حقل مقيد الحساسية يتطلب صلاحية [reports.sensitive.view]',
                ];
            } else {
                $activeFields[] = $fieldKey;
            }
        }

        // 3. فحص العمليات المسموحة للفلاتر والتجميع
        $this->validateOperations($spec, $fieldsMap);

        // 4. بناء استعلام Eloquent الآمن مع الاعتماد الحصري على المتغيرات المربوطة
        $query = Member::query();

        // REPX-04: تحديد ما إذا كان الاستعلام يوجّه لجدول الملخص الشهري (نطاق زمني > سنة)
        $routedToSummary = $this->shouldRouteToMonthlySummary($spec);

        $this->applyFilters($query, $spec->filters, $fieldsMap);
        $this->applySorting($query, $spec->sort, $fieldsMap);

        // REPX-04b: التقدير المسبق لعدد الصفوف والتحويل التلقائي للطابور إذا تجاوزت 5,000 صف
        $estimatedCount = (clone $query)->count();
        if ($estimatedCount > 5000 && !$forceSync) {
            \App\Jobs\Reports\RunHeavyReportJob::dispatch($spec->toArray(), $user);
            $executionTimeMs = round((microtime(true) - $startTime) * 1000, 2);
            $this->logQueryExecution($user, $spec, 0, $excludedFields, $executionTimeMs);

            return [
                'data' => [],
                'is_queued' => true,
                'message' => 'نظراً لكبر حجم البيانات المتوقعة (' . number_format($estimatedCount) . ' سجل)، تم تحويل الاستعلام تلقائياً للمعالجة في الخلفية عبر الطابور.',
                'meta' => [
                    'total' => $estimatedCount,
                    'page' => $spec->page,
                    'per_page' => $spec->perPage,
                    'last_page' => (int) ceil($estimatedCount / $spec->perPage),
                    'active_fields' => $activeFields,
                    'excluded_fields' => $excludedFields,
                    'routed_to_summary' => $routedToSummary,
                    'is_queued' => true,
                    'execution_time_ms' => $executionTimeMs,
                    'is_official' => false,
                    'disclaimer' => 'تقرير استكشافي غير رسمي — لا يُستخدم كمستند مقدَّم للهيئة',
                ],
            ];
        }

        $this->eagerLoadRelations($query, $activeFields, $fieldsMap, $routedToSummary);

        // 5. تنفيذ الاستعلام مع التصفح الآمن
        $paginated = $query->paginate(
            perPage: $spec->perPage,
            page: $spec->page
        );

        // 6. تشكيل وتنسيق البيانات المُعادة
        $formattedRows = [];
        foreach ($paginated->items() as $member) {
            $row = [];
            foreach ($activeFields as $fieldKey) {
                $field = $fieldsMap->get($fieldKey);
                $row[$fieldKey] = $this->extractFieldValue($member, $field, $routedToSummary);
            }
            $formattedRows[] = $row;
        }

        // 7. حساب زمن التنفيذ
        $executionTimeMs = round((microtime(true) - $startTime) * 1000, 2);

        // 8. REPX-06: التوثيق الإلزامي لكل عملية استعلام في سجل التدقيق
        $this->logQueryExecution($user, $spec, count($formattedRows), $excludedFields, $executionTimeMs);

        // 9. حزمة النتيجة النهائية مع البيانات الوصفية والتحذير الإلزامي
        return [
            'data' => $formattedRows,
            'meta' => [
                'total' => $paginated->total(),
                'page' => $paginated->currentPage(),
                'per_page' => $paginated->perPage(),
                'last_page' => $paginated->lastPage(),
                'active_fields' => $activeFields,
                'excluded_fields' => $excludedFields,
                'routed_to_summary' => $routedToSummary,
                'execution_time_ms' => $executionTimeMs,
                'is_official' => false,
                'disclaimer' => 'تقرير استكشافي غير رسمي — لا يُستخدم كمستند مقدَّم للهيئة',
            ],
        ];
    }

    /**
     * التحقق من مشروعية عمليات الفلاتر والتجميع
     */
    protected function validateOperations(ReportQuerySpec $spec, Collection $fieldsMap): void
    {
        foreach ($spec->filters as $filter) {
            $fieldKey = $filter['field'] ?? '';
            $op = strtolower($filter['op'] ?? '');
            $field = $fieldsMap->get($fieldKey);

            if ($field && !$field->allowsFilterOp($op)) {
                throw new UnsupportedOperationException($fieldKey, $op, 'filter');
            }
        }

        foreach ($spec->aggregates as $aggregate) {
            $fieldKey = $aggregate['field'] ?? '';
            $fn = strtolower($aggregate['fn'] ?? '');
            $field = $fieldsMap->get($fieldKey);

            if ($field && !$field->allowsAggregate($fn)) {
                throw new UnsupportedOperationException($fieldKey, $fn, 'aggregate');
            }
        }
    }

    /**
     * تطبيق الفلاتر بأمان تام عبر Eloquent Parameter Bindings
     */
    protected function applyFilters(Builder $query, array $filters, Collection $fieldsMap): void
    {
        foreach ($filters as $filter) {
            $fieldKey = $filter['field'] ?? null;
            $op = strtolower($filter['op'] ?? 'eq');
            $value = $filter['value'] ?? null;

            if (!$fieldKey || !$fieldsMap->has($fieldKey)) {
                continue;
            }

            $field = $fieldsMap->get($fieldKey);
            $domain = $field->domain;
            $sourceRef = $field->source_ref;

            if ($domain === 'member') {
                if ($field->source_type === 'column') {
                    $this->applyColumnFilter($query, $sourceRef, $op, $value);
                }
            } elseif ($domain === 'subscription') {
                $query->whereHas('subscriptions', function (Builder $subQuery) use ($sourceRef, $op, $value, $field) {
                    if ($field->source_type === 'column') {
                        $this->applyColumnFilter($subQuery, $sourceRef, $op, $value);
                    }
                });
            } elseif ($domain === 'loan') {
                $query->whereHas('loans', function (Builder $subQuery) use ($sourceRef, $op, $value, $field) {
                    if ($field->source_type === 'column') {
                        $this->applyColumnFilter($subQuery, $sourceRef, $op, $value);
                    }
                });
            } elseif ($domain === 'claim') {
                $query->whereHas('benefitClaims', function (Builder $subQuery) use ($sourceRef, $op, $value, $field) {
                    if ($field->source_type === 'column') {
                        $this->applyColumnFilter($subQuery, $sourceRef, $op, $value);
                    }
                });
            }
        }
    }

    /**
     * تطبيق شرط فلترة على عمود جدول محدد باستخدام الربط الآمن
     */
    protected function applyColumnFilter(Builder $query, string $column, string $op, mixed $value): void
    {
        match ($op) {
            'eq' => $query->where($column, '=', $value),
            'ne' => $query->where($column, '!=', $value),
            'in' => $query->whereIn($column, (array) $value),
            'range' => is_array($value) && count($value) >= 2
                ? $query->whereBetween($column, [$value[0], $value[1]])
                : null,
            'contains' => $query->where($column, 'like', '%' . $value . '%'),
            default => null,
        };
    }

    /**
     * تطبيق الترتيب الآمن
     */
    protected function applySorting(Builder $query, array $sorts, Collection $fieldsMap): void
    {
        if (empty($sorts)) {
            $query->orderBy('members.id', 'asc');
            return;
        }

        foreach ($sorts as $sort) {
            $fieldKey = $sort['field'] ?? null;
            $dir = strtolower($sort['dir'] ?? 'asc') === 'desc' ? 'desc' : 'asc';

            if (!$fieldKey || !$fieldsMap->has($fieldKey)) {
                continue;
            }

            $field = $fieldsMap->get($fieldKey);
            if ($field->domain === 'member' && $field->source_type === 'column') {
                $query->orderBy($field->source_ref, $dir);
            }
        }
    }

    /**
     * فحص ما إذا كان الاستعلام يستهدف نطاقاً تاريخياً يتجاوز سنة واحدة للتوجيه لجدول الملخص
     */
    protected function shouldRouteToMonthlySummary(ReportQuerySpec $spec): bool
    {
        if ($spec->bypassMonthlySummary) {
            return false;
        }

        foreach ($spec->filters as $filter) {
            $op = strtolower($filter['op'] ?? '');
            $value = $filter['value'] ?? null;

            if ($op === 'range' && is_array($value) && count($value) >= 2) {
                try {
                    $start = \Carbon\Carbon::parse($value[0]);
                    $end = \Carbon\Carbon::parse($value[1]);
                    if ($start->diffInDays($end) > 365) {
                        return true;
                    }
                } catch (\Throwable) {
                    // التجاوز عند تعذر تحليل التاريخ
                }
            }
        }

        return false;
    }

    /**
     * تحميل العلاقات مسبقاً لمنع مشكلة N+1
     */
    protected function eagerLoadRelations(Builder $query, array $activeFields, Collection $fieldsMap, bool $routedToSummary = false): void
    {
        $relations = [];

        foreach ($activeFields as $fieldKey) {
            $field = $fieldsMap->get($fieldKey);
            if (!$field) {
                continue;
            }

            if ($field->domain === 'subscription') {
                if ($routedToSummary) {
                    $relations['monthlySummaries'] = fn($q) => $q->orderBy('period', 'desc');
                } else {
                    $relations['subscriptions'] = fn($q) => $q->orderBy('year', 'desc')->orderBy('month', 'desc');
                }
            } elseif ($field->domain === 'loan') {
                $relations['loans'] = fn($q) => $q->orderBy('id', 'desc');
            } elseif ($field->domain === 'claim') {
                $relations['benefitClaims'] = fn($q) => $q->orderBy('id', 'desc');
            }
        }

        if (!empty($relations)) {
            $query->with($relations);
        }
    }

    /**
     * استخراج وتنسيق قيمة الحقل للسطر المعروض
     */
    protected function extractFieldValue(Member $member, ReportField $field, bool $routedToSummary = false): mixed
    {
        $sourceType = $field->source_type;
        $sourceRef = $field->source_ref;
        $domain = $field->domain;

        if ($domain === 'member') {
            if ($sourceType === 'column') {
                return $member->{$sourceRef} ?? null;
            }
            if ($sourceType === 'computed') {
                return $this->resolver->resolve($sourceRef, $member);
            }
        }

        if ($domain === 'subscription') {
            if ($routedToSummary && $member->relationLoaded('monthlySummaries')) {
                $summary = $member->monthlySummaries->first();
                if (!$summary) {
                    return null;
                }
                if ($field->key === 'subscription.amount') {
                    return $summary->subscriptions_paid;
                }
                if ($field->key === 'subscription.period') {
                    return $summary->period;
                }
            }

            $latestSub = $member->subscriptions->first();
            if (!$latestSub) {
                return null;
            }
            if ($sourceType === 'column') {
                return $latestSub->{$sourceRef} ?? null;
            }
            if ($sourceType === 'computed') {
                return $this->resolver->resolve($sourceRef, $latestSub);
            }
        }

        if ($domain === 'loan') {
            $latestLoan = $member->loans->first();
            if (!$latestLoan) {
                return null;
            }
            if ($sourceType === 'column') {
                return $latestLoan->{$sourceRef} ?? null;
            }
            if ($sourceType === 'computed') {
                return $this->resolver->resolve($sourceRef, $latestLoan);
            }
        }

        if ($domain === 'claim') {
            $latestClaim = $member->benefitClaims->first();
            if (!$latestClaim) {
                return null;
            }
            if ($sourceType === 'column') {
                return $latestClaim->{$sourceRef} ?? null;
            }
            if ($sourceType === 'computed') {
                return $this->resolver->resolve($sourceRef, $latestClaim);
            }
        }

        return null;
    }

    /**
     * تسجيل عملية الاستعلام في سجل التدقيق الأمني الجنائي
     */
    protected function logQueryExecution(
        User $user,
        ReportQuerySpec $spec,
        int $rowCount,
        array $excludedFields,
        float $executionTimeMs
    ): void {
        try {
            AuditLog::create([
                'user_id' => $user->id,
                'action' => 'reports.query.run',
                'route_name' => request()?->route()?->getName() ?: 'reports.query.run',
                'method' => request()?->method() ?: 'POST',
                'response_status' => 200,
                'ip_address' => request()?->ip() ?: '127.0.0.1',
                'metadata' => [
                    'spec' => $spec->toArray(),
                    'row_count' => $rowCount,
                    'excluded_fields' => $excludedFields,
                    'execution_time_ms' => $executionTimeMs,
                ],
            ]);
        } catch (\Throwable $e) {
            // التدقيق لا يجب أن يوقف الاستعلام إن حدث خلل في السجل ولكن يوثق في اللوج
            logger()->error('فشل في توثيق تدقيق استعلام التقارير: ' . $e->getMessage());
        }
    }
}
