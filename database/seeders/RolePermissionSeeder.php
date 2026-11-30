<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class RolePermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. الأدوار الأساسية
        $roles = [
            ['name' => 'super_admin', 'display_name' => 'مدير النظام الأعلى', 'description' => 'صلاحيات مطلقة لكافة وظائف وإعدادات النظام'],
            ['name' => 'financial_manager', 'display_name' => 'المدير المالي', 'description' => 'إدارة واعتماد العمليات والقواعد المالية'],
            ['name' => 'accountant', 'display_name' => 'محاسب مالي', 'description' => 'إدخال القيود وسندات القبض والصرف والتسويات'],
            ['name' => 'auditor', 'display_name' => 'مراجع داخلي', 'description' => 'مراجعة وتدقيق العمليات المالية والتقارير'],
        ];

        foreach ($roles as $r) {
            Role::firstOrCreate(['name' => $r['name']], $r);
        }

        // 2. زراعة الصلاحيات من الكتالوج المركزي الموحد (config/permissions.php)
        $groups = config('permissions.groups', []);
        $allPermissionIds = [];

        foreach ($groups as $groupKey => $groupData) {
            foreach ($groupData['permissions'] ?? [] as $permName => $permDesc) {
                $permission = Permission::updateOrCreate(
                    ['name' => $permName],
                    [
                        'display_name' => $permDesc,
                        'group' => $groupKey,
                        'description' => $permDesc,
                    ]
                );
                $allPermissionIds[$permName] = $permission->id;
            }
        }

        $superAdmin = Role::where('name', 'super_admin')->first();
        $financialManager = Role::where('name', 'financial_manager')->first();
        $accountant = Role::where('name', 'accountant')->first();
        $auditor = Role::where('name', 'auditor')->first();

        // 3. ربط الصلاحيات بالأدوار
        // المدير المالي: كافة الصلاحيات المالية والإدارية والإعدادات
        if ($financialManager) {
            $financialManager->permissions()->sync(array_values($allPermissionIds));
        }

        // المحاسب: الصلاحيات التشغيلية (إنشاء القيود والسندات والاشتراكات والقروض والمزايا)
        if ($accountant) {
            $accountantPerms = [
                'financial_period.view',
                'bank_reconciliation.view',
                'bank_reconciliation.manage',
                'checks.issue',
                'journal_entry.view',
                'journal_entry.create',
                'vouchers.view',
                'vouchers.manage',
                'benefits.view',
                'benefits.create',
                'loans.view',
                'loans.create',
                'loans.settle',
                'loans.manage',
                'members.view',
                'members.manage',
                'subscriptions.post',
                'unpaid_leaves.manage',
                'investments.view',
                'investments.manage',
                'registers.view',
                'registers.manage',
                'reports.view',
                'reports.export',
            ];
            $accountantIds = Permission::whereIn('name', $accountantPerms)->pluck('id');
            $accountant->permissions()->sync($accountantIds);
        }

        // المراجع الداخلي: صلاحيات العرض والرقابة والتدقيق فقط (Read-only + Audit)
        if ($auditor) {
            $auditorPerms = [
                'financial_period.view',
                'bank_reconciliation.view',
                'journal_entry.view',
                'vouchers.view',
                'benefits.view',
                'loans.view',
                'members.view',
                'governance.view',
                'investments.view',
                'registers.view',
                'audit_logs.view',
                'forensic_audit.run',
                'settings.view',
                'reports.view',
            ];
            $auditorIds = Permission::whereIn('name', $auditorPerms)->pluck('id');
            $auditor->permissions()->sync($auditorIds);
        }

        // 4. إنشاء حساب مدير النظام الأولي إن لم يكن موجوداً بكلمة مرور عشوائية أو عبر البيئة (AUTH-10)
        $initialPassword = env('ADMIN_INITIAL_PASSWORD') ?: Str::random(16);
        $admin = User::firstOrCreate(
            ['email' => 'admin@sandoq.local'],
            [
                'name' => 'مدير النظام',
                'password' => Hash::make($initialPassword),
            ]
        );

        if ($superAdmin && ! $admin->roles->contains('id', $superAdmin->id)) {
            $admin->roles()->syncWithoutDetaching([$superAdmin->id]);
        }
    }
}
