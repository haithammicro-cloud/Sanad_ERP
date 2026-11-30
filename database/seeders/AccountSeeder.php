<?php

namespace Database\Seeders;

use App\Models\Account;
use Illuminate\Database\Seeder;

class AccountSeeder extends Seeder
{
    public function run(): void
    {
        // 1. الأصول (الممتلكات والأموال)
        $assets = Account::updateOrCreate(
            ['code' => '1'],
            ['name' => 'الأصول', 'type' => 'asset', 'parent_id' => null]
        );

        $currentAssets = Account::updateOrCreate(
            ['code' => '11'],
            ['name' => 'الأصول المتداولة', 'type' => 'asset', 'parent_id' => $assets->id]
        );

        Account::updateOrCreate(
            ['code' => '1101'],
            ['name' => 'البنوك', 'type' => 'asset', 'parent_id' => $currentAssets->id]
        );

        Account::updateOrCreate(
            ['code' => '1102'],
            ['name' => 'الصندوق والعهدة النقدية', 'type' => 'asset', 'parent_id' => $currentAssets->id]
        );

        Account::updateOrCreate(
            ['code' => '1103'],
            ['name' => 'سلف وقروض الأعضاء', 'type' => 'asset', 'parent_id' => $currentAssets->id]
        );

        Account::updateOrCreate(
            ['code' => '1104'],
            ['name' => 'شيكات تحت التحصيل', 'type' => 'asset', 'parent_id' => $currentAssets->id]
        );

        $nonCurrentAssets = Account::updateOrCreate(
            ['code' => '12'],
            ['name' => 'الأصول غير المتداولة والاستثمارات', 'type' => 'asset', 'parent_id' => $assets->id]
        );

        Account::updateOrCreate(
            ['code' => '1201'],
            ['name' => 'استثمارات في أذون وسندات خزانة', 'type' => 'asset', 'parent_id' => $nonCurrentAssets->id]
        );

        Account::updateOrCreate(
            ['code' => '1202'],
            ['name' => 'ودائع وشهادات استثمار لأجل', 'type' => 'asset', 'parent_id' => $nonCurrentAssets->id]
        );

        Account::updateOrCreate(
            ['code' => '1205'],
            ['name' => 'استثمارات مالية وأصول أخرى', 'type' => 'asset', 'parent_id' => $nonCurrentAssets->id]
        );

        // 2. الخصوم (الالتزامات)
        $liabilities = Account::updateOrCreate(
            ['code' => '2'],
            ['name' => 'الخصوم', 'type' => 'liability', 'parent_id' => null]
        );

        $currentLiabilities = Account::updateOrCreate(
            ['code' => '21'],
            ['name' => 'الخصوم المتداولة', 'type' => 'liability', 'parent_id' => $liabilities->id]
        );

        Account::updateOrCreate(
            ['code' => '2101'],
            ['name' => 'أمانات ومستحقات أعضاء', 'type' => 'liability', 'parent_id' => $currentLiabilities->id]
        );

        Account::updateOrCreate(
            ['code' => '2102'],
            ['name' => 'شيكات صادرة لم تصرف', 'type' => 'liability', 'parent_id' => $currentLiabilities->id]
        );

        $longTermLiabilities = Account::updateOrCreate(
            ['code' => '22'],
            ['name' => 'الخصوم طويلة الأجل والالتزامات', 'type' => 'liability', 'parent_id' => $liabilities->id]
        );

        Account::updateOrCreate(
            ['code' => '2205'],
            ['name' => 'مخصصات والتزامات تأمينية أخرى', 'type' => 'liability', 'parent_id' => $longTermLiabilities->id]
        );

        // 3. حقوق الملكية (المال الاحتياطي للصندوق)
        $equity = Account::updateOrCreate(
            ['code' => '3'],
            ['name' => 'حقوق الملكية', 'type' => 'equity', 'parent_id' => null]
        );

        $reserves = Account::updateOrCreate(
            ['code' => '31'],
            ['name' => 'الاحتياطيات والأموال المخصصة', 'type' => 'equity', 'parent_id' => $equity->id]
        );

        Account::updateOrCreate(
            ['code' => '3101'],
            ['name' => 'الاحتياطي العام للصندوق', 'type' => 'equity', 'parent_id' => $reserves->id]
        );

        // 4. الإيرادات (موارد الصندوق)
        $revenues = Account::updateOrCreate(
            ['code' => '4'],
            ['name' => 'الإيرادات', 'type' => 'revenue', 'parent_id' => null]
        );

        $activityRevenues = Account::updateOrCreate(
            ['code' => '41'],
            ['name' => 'إيرادات النشاط التأميني والاستثماري', 'type' => 'revenue', 'parent_id' => $revenues->id]
        );

        Account::updateOrCreate(
            ['code' => '4101'],
            ['name' => 'إيراد اشتراكات الأعضاء', 'type' => 'revenue', 'parent_id' => $activityRevenues->id]
        );

        Account::updateOrCreate(
            ['code' => '4102'],
            ['name' => 'إيراد رسوم الانضمام والعضوية', 'type' => 'revenue', 'parent_id' => $activityRevenues->id]
        );

        Account::updateOrCreate(
            ['code' => '4103'],
            ['name' => 'عوائد وأرباح الاستثمارات', 'type' => 'revenue', 'parent_id' => $activityRevenues->id]
        );

        Account::updateOrCreate(
            ['code' => '4104'],
            ['name' => 'أتعاب وعوائد السلف والقروض', 'type' => 'revenue', 'parent_id' => $activityRevenues->id]
        );

        Account::updateOrCreate(
            ['code' => '4105'],
            ['name' => 'غرامات وعوائد التأخير', 'type' => 'revenue', 'parent_id' => $activityRevenues->id]
        );

        $otherRevenuesGroup = Account::updateOrCreate(
            ['code' => '42'],
            ['name' => 'إيرادات أخرى ومتنوعة', 'type' => 'revenue', 'parent_id' => $revenues->id]
        );

        Account::updateOrCreate(
            ['code' => '4201'],
            ['name' => 'إيرادات أخرى - كسور صرف المزايا', 'type' => 'revenue', 'parent_id' => $otherRevenuesGroup->id]
        );

        // 5. المصروفات (أوجه الصرف)
        $expenses = Account::updateOrCreate(
            ['code' => '5'],
            ['name' => 'المصروفات', 'type' => 'expense', 'parent_id' => null]
        );

        $activityExpenses = Account::updateOrCreate(
            ['code' => '51'],
            ['name' => 'المصروفات التأمينية والإدارية', 'type' => 'expense', 'parent_id' => $expenses->id]
        );

        Account::updateOrCreate(
            ['code' => '5101'],
            ['name' => 'مزايا تأمينية منصرفة', 'type' => 'expense', 'parent_id' => $activityExpenses->id]
        );

        Account::updateOrCreate(
            ['code' => '5102'],
            ['name' => 'مصروفات وعمولات بنكية', 'type' => 'expense', 'parent_id' => $activityExpenses->id]
        );

        Account::updateOrCreate(
            ['code' => '5105'],
            ['name' => 'مصروفات إدارية وعمومية', 'type' => 'expense', 'parent_id' => $activityExpenses->id]
        );
    }
}
