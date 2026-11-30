<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $permissions = [
            ['name' => 'settings.view', 'display_name' => 'عرض شاشات الإعدادات والقواعد', 'group' => 'settings', 'description' => 'صلاحية قراءة واستعراض إعدادات النظام'],
            ['name' => 'settings.rules.manage', 'display_name' => 'إدارة القواعد اللائحية', 'group' => 'settings', 'description' => 'تعديل وحفظ القواعد ونسب الصرف اللائحية'],
            ['name' => 'settings.mappings.manage', 'display_name' => 'إدارة خريطة الحسابات', 'group' => 'settings', 'description' => 'ربط العمليات بالحسابات في شجرة الحسابات'],
            ['name' => 'settings.signers.manage', 'display_name' => 'إدارة المفوضين بالتوقيع', 'group' => 'settings', 'description' => 'تعديل مسؤولي الاعتماد والتوقيع'],
            ['name' => 'settings.exit_age.manage', 'display_name' => 'إدارة نسب سن الخروج', 'group' => 'settings', 'description' => 'تعديل وإضافة نسب ميزة سن الخروج'],
            ['name' => 'settings.benefit_types.manage', 'display_name' => 'إدارة أنواع المزايا', 'group' => 'settings', 'description' => 'تعديل ثوابت وأنواع المزايا التأمينية'],
            ['name' => 'settings.membership_fees.manage', 'display_name' => 'إدارة رسوم الانضمام', 'group' => 'settings', 'description' => 'تعديل شرائح رسوم العضوية الجديدة'],
            ['name' => 'settings.secondment.manage', 'display_name' => 'إدارة اشتراكات الإعارة والندب', 'group' => 'settings', 'description' => 'تعديل شرائح ونسب الإعارات والإجازات'],
            ['name' => 'settings.studies.manage', 'display_name' => 'إدارة اللوائح والدراسات الاكتوارية', 'group' => 'settings', 'description' => 'إضافة وتعديل بيانات الدراسات الاكتوارية الـ 14'],
            ['name' => 'settings.signatures.manage', 'display_name' => 'إدارة التوقيعات الرسمية للأقسام', 'group' => 'settings', 'description' => 'تعديل وإضافة ومزامنة توقيعات التقارير والسندات'],
            ['name' => 'settings.globals.manage', 'display_name' => 'إدارة الثوابت العامة والأرشيف', 'group' => 'settings', 'description' => 'حفظ وتحديث إصدارات الثوابت المالية العامة'],
        ];

        $now = now();
        $permissionIds = [];

        foreach ($permissions as $perm) {
            DB::table('permissions')->updateOrInsert(
                ['name' => $perm['name']],
                [
                    'display_name' => $perm['display_name'],
                    'group' => $perm['group'],
                    'description' => $perm['description'],
                    'updated_at' => $now,
                ]
            );

            $id = DB::table('permissions')->where('name', $perm['name'])->value('id');
            if ($id) {
                $permissionIds[] = $id;
            }
        }

        // ربط الصلاحيات بدور المدير المالي (financial_manager)
        $managerRole = DB::table('roles')->where('name', 'financial_manager')->first();
        if ($managerRole) {
            foreach ($permissionIds as $pId) {
                $exists = DB::table('role_permission')
                    ->where('permission_id', $pId)
                    ->where('role_id', $managerRole->id)
                    ->exists();

                if (! $exists) {
                    DB::table('role_permission')->insert([
                        'permission_id' => $pId,
                        'role_id' => $managerRole->id,
                    ]);
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $names = [
            'settings.view',
            'settings.rules.manage',
            'settings.mappings.manage',
            'settings.signers.manage',
            'settings.exit_age.manage',
            'settings.benefit_types.manage',
            'settings.membership_fees.manage',
            'settings.secondment.manage',
            'settings.studies.manage',
            'settings.signatures.manage',
            'settings.globals.manage',
        ];

        $pIds = DB::table('permissions')->whereIn('name', $names)->pluck('id');
        DB::table('role_permission')->whereIn('permission_id', $pIds)->delete();
        DB::table('permissions')->whereIn('name', $names)->delete();
    }
};
