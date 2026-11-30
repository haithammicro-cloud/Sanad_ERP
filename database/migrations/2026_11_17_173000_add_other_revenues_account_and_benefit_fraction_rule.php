<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * إضافة حساب إيرادات أخرى (4201) وتفعيل قاعدة خصم الكسور العشرية لصالح الصندوق على القواعد القائمة.
     */
    public function up(): void
    {
        if (Schema::hasTable('accounts')) {
            $revRoot = DB::table('accounts')->where('code', '4')->first();
            if ($revRoot) {
                $now = now();
                $otherGroup = DB::table('accounts')->where('code', '42')->first();
                if (! $otherGroup) {
                    $otherGroupId = DB::table('accounts')->insertGetId([
                        'code' => '42',
                        'name' => 'إيرادات أخرى ومتنوعة',
                        'type' => 'revenue',
                        'parent_id' => $revRoot->id,
                        'is_active' => 1,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                } else {
                    $otherGroupId = $otherGroup->id;
                }

                $otherLeaf = DB::table('accounts')->where('code', '4201')->first();
                if (! $otherLeaf) {
                    $otherLeafId = DB::table('accounts')->insertGetId([
                        'code' => '4201',
                        'name' => 'إيرادات أخرى - كسور صرف المزايا',
                        'type' => 'revenue',
                        'parent_id' => $otherGroupId,
                        'is_active' => 1,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                } else {
                    $otherLeafId = $otherLeaf->id;
                }

                if (Schema::hasTable('account_report_mappings')) {
                    foreach ([
                        ['id' => $otherGroupId, 'order' => 16],
                        ['id' => $otherLeafId, 'order' => 17],
                    ] as $item) {
                        $exists = DB::table('account_report_mappings')
                            ->where('account_id', $item['id'])
                            ->where('statement', 'income_statement')
                            ->exists();
                        if (! $exists) {
                            DB::table('account_report_mappings')->insert([
                                'account_id' => $item['id'],
                                'statement' => 'income_statement',
                                'section' => 'revenues',
                                'display_order' => $item['order'],
                                'sign' => 1,
                                'notes' => 'تصنيف آلي لإيرادات كسور صرف المزايا التأمينية',
                                'created_at' => $now,
                                'updated_at' => $now,
                            ]);
                        }
                    }
                }
            }
        }

        if (Schema::hasTable('fund_profiles')) {
            $profiles = DB::table('fund_profiles')->get();
            foreach ($profiles as $p) {
                $mappings = json_decode($p->account_mappings ?? '[]', true) ?: [];
                $rules = json_decode($p->bylaw_rules ?? '[]', true) ?: [];

                $changed = false;
                if (! array_key_exists('other_revenues', $mappings)) {
                    $mappings['other_revenues'] = '4201';
                    $changed = true;
                }
                if (! array_key_exists('enable_benefit_fraction_deduction', $rules)) {
                    $rules['enable_benefit_fraction_deduction'] = true;
                    $changed = true;
                }
                if ($changed) {
                    DB::table('fund_profiles')->where('id', $p->id)->update([
                        'account_mappings' => json_encode($mappings, JSON_UNESCAPED_UNICODE),
                        'bylaw_rules' => json_encode($rules, JSON_UNESCAPED_UNICODE),
                        'updated_at' => now(),
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        // لا يُحذف الحساب حفاظاً على عدم المساس بسلامة دفتر الأستاذ والقيود المسجلة عليه (AGENTS.md)
    }
};
