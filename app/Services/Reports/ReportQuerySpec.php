<?php

namespace App\Services\Reports;

use InvalidArgumentException;

class ReportQuerySpec
{
    public const MAX_FIELDS = 25;
    public const DEFAULT_PER_PAGE = 50;
    public const MAX_PER_PAGE = 500;

    public function __construct(
        public array $fields = [],
        public array $filters = [],
        public array $groupBy = [],
        public array $aggregates = [],
        public array $sort = [],
        public int $page = 1,
        public int $perPage = self::DEFAULT_PER_PAGE,
        public bool $bypassMonthlySummary = false
    ) {
        if (count($this->fields) > self::MAX_FIELDS) {
            throw new InvalidArgumentException(
                sprintf('تجاوز عدد الحقول المطلوبة الحد الأقصى المسموح به (%d حقلاً).', self::MAX_FIELDS)
            );
        }

        if ($this->perPage > self::MAX_PER_PAGE) {
            $this->perPage = self::MAX_PER_PAGE;
        }

        if ($this->perPage < 1) {
            $this->perPage = self::DEFAULT_PER_PAGE;
        }

        if ($this->page < 1) {
            $this->page = 1;
        }
    }

    /**
     * إنشاء كائن المواصفة من مصفوفة الطلب
     */
    public static function fromArray(array $data): self
    {
        return new self(
            fields: $data['fields'] ?? [],
            filters: $data['filters'] ?? [],
            groupBy: $data['group_by'] ?? [],
            aggregates: $data['aggregates'] ?? [],
            sort: $data['sort'] ?? [],
            page: isset($data['page']) ? (int) $data['page'] : 1,
            perPage: isset($data['per_page']) ? (int) $data['per_page'] : self::DEFAULT_PER_PAGE,
            bypassMonthlySummary: (bool) ($data['bypass_monthly_summary'] ?? false)
        );
    }

    /**
     * استخراج كافة مفاتيح الحقول المرجعية الواردة في الطلب
     */
    public function getAllReferencedFieldKeys(): array
    {
        $keys = [];

        foreach ($this->fields as $f) {
            if (is_string($f) && trim($f) !== '') {
                $keys[] = trim($f);
            }
        }

        foreach ($this->filters as $filter) {
            if (isset($filter['field']) && is_string($filter['field'])) {
                $keys[] = trim($filter['field']);
            }
        }

        foreach ($this->groupBy as $gb) {
            if (is_string($gb) && trim($gb) !== '') {
                $keys[] = trim($gb);
            }
        }

        foreach ($this->aggregates as $agg) {
            if (isset($agg['field']) && is_string($agg['field'])) {
                $keys[] = trim($agg['field']);
            }
        }

        foreach ($this->sort as $s) {
            if (isset($s['field']) && is_string($s['field'])) {
                $keys[] = trim($s['field']);
            }
        }

        return array_values(array_unique($keys));
    }

    /**
     * تحويل المواصفة إلى مصفوفة لأغراض التوثيق والتدقيق
     */
    public function toArray(): array
    {
        return [
            'fields' => $this->fields,
            'filters' => $this->filters,
            'group_by' => $this->groupBy,
            'aggregates' => $this->aggregates,
            'sort' => $this->sort,
            'page' => $this->page,
            'per_page' => $this->perPage,
            'bypass_monthly_summary' => $this->bypassMonthlySummary,
        ];
    }
}
