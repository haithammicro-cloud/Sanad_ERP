<?php

namespace Database\Seeders;

use App\Models\Theme;
use App\Themes\Presets\BentoLuxuryPreset;
use App\Themes\Presets\SnowVividPreset;
use App\Themes\Presets\TablerModernPreset;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ThemePresetsSeeder extends Seeder
{
    public function run(): void
    {
        // الهويات البصرية المعتمدة الحصرية لنظام سند:
        // 1. سند تابلوه (العمليات المالية الحديثة) - Tabler Modern
        // 2. سند بينتو بريميوم (المنظومة الفاخرة) - Bento Luxury
        // 3. الأبيض الثلجي والكارتون المشرق - Snow Vivid Cartoon
        $presets = [
            TablerModernPreset::class,
            BentoLuxuryPreset::class,
            SnowVividPreset::class,
        ];

        $slugs = [];
        foreach ($presets as $index => $presetClass) {
            $slugs[] = $presetClass::slug();

            Theme::updateOrCreate(
                ['slug' => $presetClass::slug()],
                [
                    'name' => $presetClass::name(),
                    'family' => $presetClass::family(),
                    'description' => $presetClass::description(),
                    'tokens' => $presetClass::tokens(),
                    'meta' => $presetClass::meta(),
                    'is_system' => true,
                    'is_active' => true,
                    'is_default' => ($presetClass::slug() === 'snow_vivid'),
                    'sort_order' => $index,
                ]
            );

            if ($this->command) {
                $this->command->info("  ✓ {$presetClass::name()} ({$presetClass::slug()})");
            }
        }

        // حذف كافة الهويات القديمة الأخرى نهائياً
        $toDelete = Theme::whereNotIn('slug', $slugs)->pluck('id');
        if ($toDelete->isNotEmpty()) {
            DB::table('theme_versions')->whereIn('theme_id', $toDelete)->delete();
            DB::table('theme_assignments')->whereIn('theme_id', $toDelete)->delete();
            Theme::whereIn('id', $toDelete)->delete();
        }

        $count = Theme::whereIn('slug', $slugs)->count();
        if ($this->command) {
            $this->command->info("تم تثبيت الهويات البصرية المعتمدة ({$count} هويات حصرية) بنجاح.");
        }
    }
}
