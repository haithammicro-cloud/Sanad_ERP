<?php

namespace App\Reports\Support;

use App\Reports\Contracts\ReportDefinition;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder as QueryBuilder;

/**
 * الأساس النموذجي للتقارير: يقدم كافة السلوكيات والقيم الافتراضية
 */
abstract class AbstractReport implements ReportDefinition
{
    public function description(): string
    {
        return '';
    }

    public function permission(): string
    {
        return 'reports.' . static::key() . '.view';
    }

    public function filters(): array
    {
        return [];
    }

    public function columns(): array
    {
        return [];
    }

    public function query(array $filters)
    {
        return null;
    }

    public function rows(array $filters): iterable
    {
        $q = $this->query($filters);

        $iterable = [];
        if ($q instanceof EloquentBuilder || $q instanceof QueryBuilder) {
            $iterable = $q->cursor();
        } elseif (is_iterable($q)) {
            $iterable = $q;
        }

        $hasTransform = method_exists($this, 'transformRow');

        foreach ($iterable as $key => $row) {
            yield $key => $hasTransform ? $this->transformRow($row) : $row;
        }
    }

    public function totals(array $filters): array
    {
        $columns = $this->columns();
        $totalableColumns = array_filter($columns, fn (ColumnDef $col) => $col->getTotalType() !== null);

        if (empty($totalableColumns)) {
            return [];
        }

        $sums = [];
        foreach ($totalableColumns as $col) {
            $sums[$col->key] = '0.00';
        }

        // تجميع القيم بدقة bcmath للأعمدة ذات الإجماليات
        foreach ($this->rows($filters) as $row) {
            foreach ($totalableColumns as $col) {
                $val = $col->getValue($row);
                if (is_numeric($val)) {
                    $type = $col->getTotalType();
                    if ($type === 'sum') {
                        $sums[$col->key] = bcadd((string) $sums[$col->key], (string) $val, 2);
                    } elseif ($type === 'count') {
                        $sums[$col->key] = bcadd((string) $sums[$col->key], '1', 0);
                    }
                }
            }
        }

        // تنسيق الإجماليات وفق نوع كل عمود
        $formatted = [];
        foreach ($totalableColumns as $col) {
            $rawSum = $sums[$col->key];
            $formatted[$col->key] = $col->formatValue($rawSum);
        }

        return $formatted;
    }

    public function view(): ?string
    {
        return null;
    }

    public function pdfView(): ?string
    {
        return null;
    }

    public function viewData(array $filters): array
    {
        return [];
    }

    public function orientation(): string
    {
        return 'P'; // Portrait (عمودي) افتراضياً
    }

    public function isOfficial(): bool
    {
        return false;
    }

    public function isHeavy(): bool
    {
        return false;
    }
}
