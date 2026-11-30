<?php

namespace App\Reports\Support;

use App\Support\Reports\Format;
use Closure;

/**
 * تعريف أعمدة التقارير مع ضبط المحاذاة والتنسيق وحساب الإجماليات
 */
class ColumnDef
{
    protected ?string $width = null;
    protected string $align = 'right';
    protected ?string $totalType = null;
    protected ?Closure $formatCallback = null;

    public function __construct(
        public readonly string $key,
        public string $label,
        public readonly string $type = 'text'
    ) {
        $this->align = match ($this->type) {
            'int', 'date', 'status', 'percent' => 'center',
            'money' => 'right',
            default => 'right',
        };
    }

    public static function text(string $key, string $label): self
    {
        return new self($key, $label, 'text');
    }

    public static function int(string $key, string $label): self
    {
        return new self($key, $label, 'int');
    }

    public static function integer(string $key, string $label): self
    {
        return static::int($key, $label);
    }

    public static function money(string $key, string $label): self
    {
        return new self($key, $label, 'money');
    }

    public static function currency(string $key, string $label): self
    {
        return static::money($key, $label);
    }

    public static function date(string $key, string $label): self
    {
        return new self($key, $label, 'date');
    }

    public static function percent(string $key, string $label): self
    {
        return new self($key, $label, 'percent');
    }

    public static function status(string $key, string $label): self
    {
        return new self($key, $label, 'status');
    }

    public static function badge(string $key, string $label): self
    {
        return new self($key, $label, 'status');
    }

    public function label(string $label): self
    {
        $this->label = $label;
        return $this;
    }

    public function width(string $width): self
    {
        $this->width = $width;
        return $this;
    }

    public function align(string $align): self
    {
        $this->align = $align;
        return $this;
    }

    public function total(string $type = 'sum'): self
    {
        $this->totalType = $type;
        return $this;
    }

    public function format(callable $callback): self
    {
        $this->formatCallback = $callback instanceof Closure ? $callback : Closure::fromCallable($callback);
        return $this;
    }

    public function getWidth(): ?string
    {
        return $this->width;
    }

    public function getAlign(): string
    {
        return $this->align;
    }

    public function getTotalType(): ?string
    {
        return $this->totalType;
    }

    /**
     * استخراج القيمة الخام من كائن السجل أو المصفوفة
     */
    public function getValue(mixed $row): mixed
    {
        if (is_array($row)) {
            return data_get($row, $this->key);
        }

        if (is_object($row)) {
            return data_get($row, $this->key);
        }

        return null;
    }

    /**
     * تنسيق القيمة للعرض النهائي بالجدول
     */
    public function formatValue(mixed $value, mixed $row = null): string
    {
        if ($this->formatCallback !== null) {
            return (string) ($this->formatCallback)($value, $row);
        }

        if ($value === null || $value === '') {
            return '-';
        }

        if (is_array($value) && isset($value['text'])) {
            return (string) $value['text'];
        }

        return match ($this->type) {
            'money'   => Format::money($value, true),
            'int'     => Format::number($value, 0),
            'percent' => Format::percent($value),
            'date'    => Format::date($value),
            default   => (string) $value,
        };
    }
}
