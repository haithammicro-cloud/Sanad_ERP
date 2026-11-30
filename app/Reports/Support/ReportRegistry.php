<?php

namespace App\Reports\Support;

use App\Exceptions\Reports\DuplicateReportKeyException;
use App\Reports\Contracts\ReportDefinition;
use Illuminate\Support\Collection;
use InvalidArgumentException;

/**
 * السجل المركزي الموحد لكافة تقارير النظام
 */
class ReportRegistry
{
    /**
     * مصفوفة الفئات المسجلة [key => class-string]
     *
     * @var array<string, class-string<ReportDefinition>>
     */
    protected array $registered = [];

    /**
     * كاش الكائنات المنشأة [key => ReportDefinition]
     *
     * @var array<string, ReportDefinition>
     */
    protected array $instances = [];

    /**
     * تسجيل فئة تقرير في السجل
     *
     * @param class-string<ReportDefinition> $reportClass
     * @throws DuplicateReportKeyException|InvalidArgumentException
     */
    public function register(string $reportClass): void
    {
        if (! is_subclass_of($reportClass, ReportDefinition::class)) {
            throw new InvalidArgumentException("الفئة [{$reportClass}] لا تطبق العقد [ReportDefinition].");
        }

        $key = $reportClass::key();

        if (isset($this->registered[$key]) && $this->registered[$key] !== $reportClass) {
            throw new DuplicateReportKeyException($key, $this->registered[$key], $reportClass);
        }

        $this->registered[$key] = $reportClass;
    }

    /**
     * استرجاع كافة التقارير المسجلة
     *
     * @return Collection<string, ReportDefinition>
     */
    public function all(): Collection
    {
        $collection = collect();

        foreach ($this->registered as $key => $class) {
            $collection->put($key, $this->find($key));
        }

        return $collection->sortBy(fn (ReportDefinition $report) => $report->module() . '_' . $report->title());
    }

    /**
     * استرجاع التقارير مجمعة حسب الوحدة
     *
     * @return Collection<string, Collection<string, ReportDefinition>>
     */
    public function byModule(): Collection
    {
        return $this->all()->groupBy(fn (ReportDefinition $report) => $report->module());
    }

    /**
     * البحث عن تقرير بواسطة مفتاحه
     */
    public function find(string $key): ?ReportDefinition
    {
        if (! isset($this->registered[$key])) {
            return null;
        }

        if (! isset($this->instances[$key])) {
            $class = $this->registered[$key];
            $this->instances[$key] = app($class);
        }

        return $this->instances[$key];
    }

    /**
     * التحقق من وجود مفتاح
     */
    public function has(string $key): bool
    {
        return isset($this->registered[$key]);
    }

    /**
     * مسح السجل (لأغراض الاختبارات)
     */
    public function clear(): void
    {
        $this->registered = [];
        $this->instances = [];
    }

    /**
     * عدد التقارير المسجلة
     */
    public function count(): int
    {
        return count($this->registered);
    }
}
