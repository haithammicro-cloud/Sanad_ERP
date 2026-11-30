<?php

namespace Database\Seeders;

use App\Models\BylawVersion;
use App\Models\FundProfile;
use App\Services\FundConfigService;
use Illuminate\Database\Seeder;

class BylawVersionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $profile = FundProfile::current();
        $defaultRules = FundConfigService::defaultBylawRules();

        $rules = array_merge($defaultRules, $profile?->bylaw_rules ?? []);

        $version = BylawVersion::where('version_no', 1)->first();
        if ($version) {
            $version->update([
                'effective_from' => '1994-06-01',
                'effective_to' => null,
                'values' => array_merge($defaultRules, $version->values ?? []),
                'legal_reference' => 'قرار وزير الاقتصاد رقم 548 لسنة 1994 المنشئ للصندوق',
                'reason' => 'النسخة التأسيسية الأولى للقواعد والنسب اللائحية للصندوق (منذ التأسيس في 1 يونيو 1994)',
            ]);
        } else {
            BylawVersion::create([
                'version_no' => 1,
                'effective_from' => '1994-06-01',
                'effective_to' => null,
                'values' => $rules,
                'legal_reference' => 'قرار وزير الاقتصاد رقم 548 لسنة 1994 المنشئ للصندوق',
                'reason' => 'النسخة التأسيسية الأولى للقواعد والنسب اللائحية للصندوق (منذ التأسيس في 1 يونيو 1994)',
            ]);
        }

        BylawVersion::where('version_no', '>', 1)->delete();
    }
}
