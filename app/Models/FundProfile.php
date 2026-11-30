<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FundProfile extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'signers' => 'array',
        'account_mappings' => 'array',
        'bylaw_rules' => 'array',
        'is_active' => 'boolean',
        'is_configured' => 'boolean',
        'fiscal_year_start_month' => 'integer',
        'fiscal_year_start_day' => 'integer',
    ];

    /**
     * استرجاع الصندوق الفعال النشط حالياً
     */
    public static function current(): ?self
    {
        return static::where('is_active', true)->first();
    }

    /**
     * التحقق هل تم اعتماد وضبط بيانات الصندوق رسمياً
     */
    public function isConfigured(): bool
    {
        return (bool) $this->is_configured;
    }

    /**
     * نص القرار الرسمي المعتمد
     */
    public function getDecreeDisplayAttribute(): string
    {
        if (! empty($this->decree_text)) {
            return $this->decree_text;
        }

        if (! empty($this->decree_number) && ! empty($this->decree_year)) {
            return "قرار رقم {$this->decree_number} لسنة {$this->decree_year}";
        }

        return $this->decree_number ? "قرار رقم {$this->decree_number}" : '';
    }

    /**
     * رابط الشعار الرسمي
     */
    public function getLogoUrlAttribute(): ?string
    {
        if (! empty($this->logo_path)) {
            return str_starts_with($this->logo_path, 'http') ? $this->logo_path : asset('storage/'.$this->logo_path);
        }

        return null;
    }

    /**
     * رابط الختم الرسمي
     */
    public function getStampUrlAttribute(): ?string
    {
        if (! empty($this->stamp_path)) {
            return str_starts_with($this->stamp_path, 'http') ? $this->stamp_path : asset('storage/'.$this->stamp_path);
        }

        return null;
    }

    /**
     * قراءة قاعدة لائحية من مصفوفة القواعد الخاصة بالصندوق
     */
    public function getRule(string $key, mixed $default = null): mixed
    {
        $rules = $this->bylaw_rules ?? [];

        return $rules[$key] ?? $default;
    }

    /**
     * تعيين قاعدة لائحية
     */
    public function setRule(string $key, mixed $value): self
    {
        $rules = $this->bylaw_rules ?? [];
        $rules[$key] = $value;
        $this->bylaw_rules = $rules;

        return $this;
    }

    /**
     * قراءة كود أو معرف الحساب المربوط لعملية معينة
     */
    public function getAccountMapping(string $operation, mixed $default = null): mixed
    {
        $mappings = $this->account_mappings ?? [];

        return $mappings[$operation] ?? $default;
    }

    /**
     * تعيين ربط محاسبي لعملية معينة
     */
    public function setAccountMapping(string $operation, mixed $accountId): self
    {
        $mappings = $this->account_mappings ?? [];
        $mappings[$operation] = $accountId;
        $this->account_mappings = $mappings;

        return $this;
    }
}
