<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // استدعاء البذور بالترتيب الصحيح لضمان سلامة التثبيت والاعتماديات (T-33)
        $this->call([
            RolePermissionSeeder::class,
            AccountSeeder::class,
            ActuarialSettingSeeder::class,
            BenefitTypeSeeder::class,
            MembershipFeeSeeder::class,
            FundProfileSeeder::class,
            BylawVersionSeeder::class,
            SettingsSeeder::class,
            ActuarialStudySeeder::class,
            SystemTerminologySeeder::class,
            ReportFieldsSeeder::class,
            FaqSeeder::class,
        ]);
    }
}
