<?php

namespace App\Services;

use App\Models\SystemTerminology;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class SystemTerminologyService
{
    public const CACHE_KEY = 'sanad_system_terminologies_map';

    /**
     * ذاكرة تخزين مؤقت داخلية خلال دورة حياة الطلب لمنع الاستعلامات المتكررة
     */
    protected ?array $memoryMap = null;

    /**
     * استرجاع خريطة كافة المصطلحات المعتمدة مع التخزين المؤقت السريع
     */
    public function allMap(): array
    {
        if ($this->memoryMap !== null) {
            return $this->memoryMap;
        }

        return $this->memoryMap = Cache::rememberForever(self::CACHE_KEY, function () {
            try {
                if (! Schema::hasTable('system_terminologies')) {
                    return [];
                }

                return SystemTerminology::all()
                    ->mapWithKeys(fn ($item) => [$item->term_key => $item->active_label])
                    ->toArray();
            } catch (\Throwable $e) {
                return [];
            }
        });
    }

    /**
     * جلب المسمى للمصطلح المحدد
     */
    public function get(string $key, ?string $fallback = null): string
    {
        $map = $this->allMap();

        return $map[$key] ?? ($fallback ?? $key);
    }

    /**
     * التحقق مما إذا كان هناك مسمى مخصص مسجل للمفتاح
     */
    public function getCustom(string $key): ?string
    {
        $map = $this->allMap();

        return $map[$key] ?? null;
    }

    /**
     * تحديث دفعة من المصطلحات المخصصة ومسح الكاش
     */
    public function updateBatch(array $termsData): void
    {
        foreach ($termsData as $id => $customLabel) {
            $term = SystemTerminology::find($id);
            if ($term) {
                $trimmed = trim((string) $customLabel);
                // إذا كان المسمى المخصص يطابق الافتراضي أو فارغاً، نحفظه كـ null
                $term->custom_label = ($trimmed === '' || $trimmed === $term->default_label) ? null : $trimmed;
                $term->save();
            }
        }

        $this->clearCache();
    }

    /**
     * استعادة القيمة الافتراضية لمصطلح معين
     */
    public function resetTerm(int $id): void
    {
        $term = SystemTerminology::findOrFail($id);
        $term->custom_label = null;
        $term->save();

        $this->clearCache();
    }

    /**
     * مسح الذاكرة المؤقتة للمصطلحات
     */
    public function clearCache(): void
    {
        $this->memoryMap = null;
        Cache::forget(self::CACHE_KEY);
    }
}
