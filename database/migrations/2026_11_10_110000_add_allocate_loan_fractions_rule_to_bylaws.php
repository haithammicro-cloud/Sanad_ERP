<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('bylaw_versions')) {
            $versions = DB::table('bylaw_versions')->get();
            foreach ($versions as $version) {
                $values = is_string($version->values) ? json_decode($version->values, true) : (array) $version->values;
                if (! is_array($values)) {
                    $values = [];
                }
                if (! array_key_exists('allocate_loan_fractions_to_first_installment', $values)) {
                    $values['allocate_loan_fractions_to_first_installment'] = true;
                    DB::table('bylaw_versions')
                        ->where('id', $version->id)
                        ->update([
                            'values' => json_encode($values, JSON_UNESCAPED_UNICODE),
                            'updated_at' => now(),
                        ]);
                }
            }
        }

        if (Schema::hasTable('fund_profiles')) {
            $profiles = DB::table('fund_profiles')->get();
            foreach ($profiles as $profile) {
                $rules = is_string($profile->bylaw_rules) ? json_decode($profile->bylaw_rules, true) : (array) $profile->bylaw_rules;
                if (! is_array($rules)) {
                    $rules = [];
                }
                if (! empty($rules) && ! array_key_exists('allocate_loan_fractions_to_first_installment', $rules)) {
                    $rules['allocate_loan_fractions_to_first_installment'] = true;
                    DB::table('fund_profiles')
                        ->where('id', $profile->id)
                        ->update([
                            'bylaw_rules' => json_encode($rules, JSON_UNESCAPED_UNICODE),
                            'updated_at' => now(),
                        ]);
                }
            }
        }

        if (Schema::hasTable('settings') && Schema::hasTable('bylaw_versions') && DB::table('bylaw_versions')->exists()) {
            $exists = DB::table('settings')->where('key', 'allocate_loan_fractions_to_first_installment')->exists();
            if (! $exists) {
                $activeDate = DB::table('bylaw_versions')
                    ->whereNull('effective_to')
                    ->orderByDesc('version_no')
                    ->value('effective_from') ?? '1994-06-01';

                DB::table('settings')->insert([
                    'key' => 'allocate_loan_fractions_to_first_installment',
                    'value' => '1',
                    'display_name' => 'جمع كسور أقساط القرض وإضافتها للقسط الأول (لتساوي باقي الأقساط)',
                    'type' => 'boolean',
                    'effective_from' => $activeDate,
                    'effective_to' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('settings')) {
            DB::table('settings')->where('key', 'allocate_loan_fractions_to_first_installment')->delete();
        }
    }
};
