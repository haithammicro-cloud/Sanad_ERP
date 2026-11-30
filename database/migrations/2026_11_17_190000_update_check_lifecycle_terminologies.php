<?php

use App\Services\SystemTerminologyService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * تحديث قاموس حالات المطالبات والشيكات ليعكس دورة الحياة الواقعية ذات المراحل الخمس
     * (إنشاء المطالبة -> الاعتماد -> إصدار الشيك -> تسليم الشيك -> صرف الشيك من البنك).
     */
    public function up(): void
    {
        if (! Schema::hasTable('system_terminologies')) {
            return;
        }

        $now = now();

        DB::table('system_terminologies')
            ->where('term_key', 'benefits.status.paid')
            ->update([
                'default_label' => 'تم إصدار الشيك / الصرف',
                'context' => 'الحالة الأساسية للمطالبة بعد تحرير وإصدار الشيك وسند الصرف (وتعرض ديناميكياً حسب حالة الشيك)',
                'updated_at' => $now,
            ]);

        $newTerms = [
            [
                'category' => 'benefits',
                'term_key' => 'benefits.status.paid_issued',
                'default_label' => 'تم إصدار الشيك (بالخزينة)',
                'context' => 'شيك المطالبة أو القرض مُحرَّر ومُصدر بالخزينة ولم يُسلَّم للمستفيد بعد',
            ],
            [
                'category' => 'benefits',
                'term_key' => 'benefits.status.paid_handed_over',
                'default_label' => 'تم تسليم الشيك للمستفيد',
                'context' => 'تم تسليم الشيك للمستفيد أو الورثة ولم يُصرَف من البنك بعد',
            ],
            [
                'category' => 'benefits',
                'term_key' => 'benefits.status.paid_cashed',
                'default_label' => 'تم صرف الشيك من البنك',
                'context' => 'تم تحصيل وصرف الشيك فعلياً من البنك وإتمام الدورة بالكامل',
            ],
            [
                'category' => 'benefits',
                'term_key' => 'benefits.status.paid_direct',
                'default_label' => 'مصروفة بتحويل بنكي',
                'context' => 'مطالبة أو قرض منصرف بالتحويل البنكي المباشر أو بدون شيكات ورقية',
            ],
        ];

        foreach ($newTerms as $term) {
            DB::table('system_terminologies')->updateOrInsert(
                ['term_key' => $term['term_key']],
                array_merge($term, ['created_at' => $now, 'updated_at' => $now])
            );
        }

        app(SystemTerminologyService::class)->clearCache();
    }

    public function down(): void
    {
        if (! Schema::hasTable('system_terminologies')) {
            return;
        }

        DB::table('system_terminologies')
            ->whereIn('term_key', [
                'benefits.status.paid_issued',
                'benefits.status.paid_handed_over',
                'benefits.status.paid_cashed',
                'benefits.status.paid_direct',
            ])
            ->delete();

        app(SystemTerminologyService::class)->clearCache();
    }
};
