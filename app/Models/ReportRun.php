<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * سجل تشغيل وتصدير التقارير (Audit Log للتقارير)
 */
class ReportRun extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'filters'     => 'array',
        'rows_count'  => 'integer',
        'duration_ms' => 'integer',
        'finished_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * توليد كود التحقق الأمني الرقمي (HMAC-SHA256)
     */
    public function generateVerificationCode(): string
    {
        if (empty($this->serial_no)) {
            return '';
        }

        $issuedAt = $this->created_at ? $this->created_at->format('Y-m-d H:i:s') : date('Y-m-d H:i:s');
        $payload = "{$this->serial_no}|{$this->report_key}|{$issuedAt}";
        $hash = hash_hmac('sha256', $payload, config('app.key'));

        return substr($hash, 0, 16);
    }

    /**
     * رابط التحقق من صحة التقرير
     */
    public function getVerificationUrlAttribute(): string
    {
        if (empty($this->serial_no)) {
            return '';
        }

        $baseUrl = rtrim(config('reports.verification.base_url', config('app.url', url('/'))), '/');
        $code = $this->generateVerificationCode();

        return "{$baseUrl}/reports/verify/{$this->serial_no}?c={$code}";
    }

    /**
     * مطابقة كود التحقق المدخل يدوياً أو عبر QR
     */
    public function isValidVerificationCode(string $code): bool
    {
        $expected = $this->generateVerificationCode();

        return ! empty($expected) && hash_equals($expected, trim($code));
    }
}
