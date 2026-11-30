<?php

namespace App\Reports\Support;

use Closure;

/**
 * تعريف حقول الفلاتر للتقارير مع توليد قواعد التحقق وعناصر الإدخال تلقائياً
 */
class FilterField
{
    protected bool $required = false;
    protected mixed $default = null;
    protected mixed $options = [];
    protected ?string $placeholder = null;
    protected array $customRules = [];

    public function __construct(
        public readonly string $name,
        public string $label,
        public readonly string $type = 'text'
    ) {}

    public static function dateRange(string $name, string $label): self
    {
        return new self($name, $label, 'dateRange');
    }

    public static function asOfDate(string $name, string $label): self
    {
        return new self($name, $label, 'asOfDate');
    }

    public static function date(string $name, string $label, mixed $default = null): self
    {
        $field = new self($name, $label, 'date');
        if ($default !== null) {
            $field->default($default);
        }
        return $field;
    }

    public static function number(string $name, string $label, mixed $default = null): self
    {
        $field = new self($name, $label, 'number');
        if ($default !== null) {
            $field->default($default);
        }
        return $field;
    }

    public static function year(string $name, string $label): self
    {
        return new self($name, $label, 'year');
    }

    public static function month(string $name, string $label): self
    {
        return new self($name, $label, 'month');
    }

    public static function select(string $name, string $label, array|callable $options = [], mixed $default = null): self
    {
        $field = new self($name, $label, 'select');
        $field->options($options);
        if ($default !== null) {
            $field->default($default);
        }
        return $field;
    }

    public static function member(string $name, string $label): self
    {
        $field = new self($name, $label, 'member');
        $field->options(function () {
            return \App\Models\Member::query()
                ->orderBy('id')
                ->get()
                ->mapWithKeys(function ($m) {
                    $code = $m->code ?: ($m->employee_id ?: "M-{$m->id}");
                    return [$m->id => "{$code} - {$m->name}"];
                })
                ->toArray();
        });
        return $field;
    }

    public static function text(string $name, string $label, mixed $default = null): self
    {
        $field = new self($name, $label, 'text');
        if ($default !== null) {
            $field->default($default);
        }
        return $field;
    }

    public static function boolean(string $name, string $label, mixed $default = null): self
    {
        $field = new self($name, $label, 'boolean');
        if ($default !== null) {
            $field->default($default);
        }
        return $field;
    }

    public function required(bool $required = true): self
    {
        $this->required = $required;
        return $this;
    }

    public function default(mixed $default): self
    {
        $this->default = $default;
        return $this;
    }

    public function options(array|callable $options): self
    {
        $this->options = $options;
        return $this;
    }

    public function placeholder(string $placeholder): self
    {
        $this->placeholder = $placeholder;
        return $this;
    }

    public function rules(array|string $rules): self
    {
        $this->customRules = is_array($rules) ? $rules : explode('|', $rules);
        return $this;
    }

    public function isRequired(): bool
    {
        return $this->required;
    }

    public function getDefault(): mixed
    {
        return $this->default;
    }

    public function getPlaceholder(): ?string
    {
        return $this->placeholder;
    }

    public function getOptions(): array
    {
        if (is_callable($this->options)) {
            return ($this->options)();
        }

        return (array) $this->options;
    }

    /**
     * استخراج قواعد التحقق للـ Validator
     *
     * @return array<int, mixed>
     */
    public function getValidationRules(): array
    {
        $rules = $this->required ? ['required'] : ['nullable'];

        switch ($this->type) {
            case 'date':
            case 'asOfDate':
                $rules[] = 'date';
                break;
            case 'number':
                $rules[] = 'numeric';
                break;
            case 'year':
                $rules[] = 'integer';
                $rules[] = 'min:1990';
                $rules[] = 'max:2050';
                break;
            case 'month':
                $rules[] = 'integer';
                $rules[] = 'min:1';
                $rules[] = 'max:12';
                break;
            case 'member':
                $rules[] = 'integer';
                $rules[] = 'exists:members,id';
                break;
            case 'boolean':
                $rules[] = 'boolean';
                break;
            case 'select':
                $options = array_keys($this->getOptions());
                if (!empty($options)) {
                    $rules[] = 'in:' . implode(',', $options);
                }
                break;
        }

        return array_merge($rules, $this->customRules);
    }
}
