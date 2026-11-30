<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class SanadResetPasswordCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sanad:reset-password 
                            {email? : البريد الإلكتروني أو اسم المستخدم أو رقم المعرف ID} 
                            {password? : كلمة المرور الجديدة}
                            {--name= : اسم المستخدم في حال إنشاء حساب جديد}
                            {--pin= : رمز الأمان الرئيسي للصندوق Master Security PIN}
                            {--make-admin : منح المستخدم صلاحيات مدير النظام العام Super Admin}
                            {--create : إنشاء حساب جديد إذا لم يكن موجوداً}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'أداة الطوارئ لإعادة تعيين كلمة مرور أي مستخدم أو إنشاء حساب جديد مع إدارة الصلاحيات والأدوار';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->line('');
        $this->info('====================================================================');
        $this->info('   نظام سند المالي - أداة الطوارئ لإعادة تعيين كلمة المرور والمستخدمين');
        $this->info('   Sanad Financial System - User Recovery & Management Tool');
        $this->info('====================================================================');
        $this->line('');

        // 1. التحقق الصارم من رمز الأمان الرئيسي (Master Emergency Security PIN)
        $expectedPin = (string) config('sanad.emergency_pin');

        if (empty($expectedPin)) {
            $this->error('====================================================================');
            $this->error('   [خطأ أمني فادح] رمز الأمان الرئيسي SANAD_EMERGENCY_PIN غير محدد في ملف .env!');
            $this->error('   يجب تحديد رمز أمان سري قوي في ملف .env قبل تشغيل أداة الطوارئ.');
            $this->error('====================================================================');
            return 1;
        }

        if (app()->isProduction() && ($expectedPin === '5481994' || strlen($expectedPin) < 8)) {
            $this->error('====================================================================');
            $this->error('   [رفض أمني] يُحظر استخدام الرمز الافتراضي (5481994) أو رمز أقل من 8 خانات في بيئة الإنتاج.');
            $this->error('====================================================================');
            return 1;
        }

        $providedPin = (string) $this->option('pin');

        if (empty($providedPin)) {
            $this->comment('هذه العملية محمية برمز الأمان السيادي الخاص بإدارة الصندوق.');
            $providedPin = (string) $this->secret('أدخل رمز الأمان الرئيسي للصندوق (Master Security PIN)');

            // احتياط في حال العمل في بيئة طرفية لا تدعم الإدخال الخفي
            if (empty($providedPin)) {
                $providedPin = (string) $this->ask('أدخل رمز الأمان الرئيسي للصندوق (Master Security PIN)');
            }
        }

        if (trim($providedPin) !== trim($expectedPin)) {
            // تسجيل محاولة اختراق / دخول غير مصرح به في سجل التدقيق الجنائي
            try {
                AuditLog::create([
                    'user_id' => null,
                    'action' => 'security_alert_unauthorized_cli_recovery',
                    'route_name' => 'cli.sanad:reset-password',
                    'method' => 'CLI',
                    'response_status' => 403,
                    'ip_address' => '127.0.0.1 (Server Console)',
                    'metadata' => [
                        'status' => 'FAILED_INVALID_PIN',
                        'target_email' => $this->argument('email'),
                        'attempted_at' => now()->toIso8601String(),
                    ],
                ]);
            } catch (\Throwable $e) {
                // تجاهل أخطاء التسجيل في حال كانت قاعدة البيانات في وضع استثنائي
            }

            $this->line('');
            $this->error('====================================================================');
            $this->error('   [رفض أمني] رمز الأمان الرئيسي غير صحيح!');
            $this->error('   تم إلغاء العملية فوراً وتوثيق المحاولة في سجل التدقيق الجنائي.');
            $this->error('====================================================================');
            $this->line('');

            return 1;
        }

        $this->info('✓ [مصادقة أمنية معتمدة]: تم التحقق من رمز الأمان الرئيسي بنجاح.');
        $this->line('');

        $identifier = $this->argument('email');

        // إذا لم يُحدد المعرف، اعرض قائمة المستخدمين للاختيار
        if (! $identifier) {
            $users = User::with('roles')->get();

            if ($users->isNotEmpty()) {
                $this->comment('قائمة المستخدمين المسجلين في النظام:');
                $rows = [];
                foreach ($users as $u) {
                    $rolesList = $u->roles->pluck('display_name')->implode(', ') ?: 'بدون أدوار';
                    $rows[] = [
                        'ID' => $u->id,
                        'Name' => $u->name,
                        'Email' => $u->email,
                        'Roles' => $rolesList,
                    ];
                }
                $this->table(['ID', 'الاسم', 'البريد الإلكتروني / الحساب', 'الأدوار الحالية'], $rows);
            }

            $identifier = $this->ask('أدخل البريد الإلكتروني أو رقم المعرف (ID) أو اسم المستخدم المراد معالجته');
        }

        $user = User::where('email', $identifier)
            ->when(is_numeric($identifier), fn($q) => $q->orWhere('id', $identifier))
            ->orWhere('name', $identifier)
            ->first();

        $isNewUser = false;
        if (! $user) {
            $shouldCreate = $this->option('create') || $this->confirm("المستخدم [{$identifier}] غير موجود. هل ترغب في إنشاء حساب مستخدم جديد الآن؟", true);
            if (! $shouldCreate) {
                $this->error('تم إلغاء العملية.');
                return 1;
            }

            $userName = $this->option('name');
            if (! $userName) {
                $userName = $this->ask('أدخل الاسم الكامل للمستخدم الجديد', is_numeric($identifier) ? 'مستخدم جديد' : $identifier);
            }

            $userEmail = filter_var($identifier, FILTER_VALIDATE_EMAIL) ? $identifier : null;
            if (! $userEmail) {
                $userEmail = $this->ask('أدخل البريد الإلكتروني للمستخدم الجديد');
            }

            $user = new User();
            $user->name = $userName;
            $user->email = $userEmail;
            $isNewUser = true;
        }

        $password = $this->argument('password');

        if (! $password) {
            $password = $this->secret('أدخل كلمة المرور الجديدة');
            if (! $password) {
                $password = $this->ask('يرجى كتابة كلمة المرور بوضوح');
            }
        }

        if (strlen($password) < 6) {
            $this->error('كلمة المرور يجب ألا تقل عن 6 أحرف!');
            return 1;
        }

        // حفظ بيانات المستخدم وكلمة المرور
        $user->password = Hash::make($password);
        $user->save();

        // في حالة المستخدم الجديد أو طلب make-admin، إسناد دور مدير النظام
        if ($isNewUser || $this->option('make-admin')) {
            $superRole = Role::firstOrCreate(
                ['name' => 'super_admin'],
                ['display_name' => 'مدير عام النظام', 'description' => 'كامل الصلاحيات الفنية والمحاسبية والإدارية']
            );

            if (! $user->roles->contains('id', $superRole->id)) {
                $user->roles()->syncWithoutDetaching([$superRole->id]);
                $this->info('✓ تم إسناد دور [مدير النظام العام (Super Admin)] للمستخدم بنجاح.');
            }
        }

        $user->load('roles');
        $rolesNames = $user->roles->pluck('display_name')->implode(' - ') ?: 'بدون دور محدد';

        // توثيق عملية إعادة التعيين في سجل التدقيق الجنائي
        try {
            AuditLog::create([
                'user_id' => $user->id,
                'action' => $isNewUser ? 'emergency_user_created_cli' : 'emergency_password_reset_success',
                'route_name' => 'cli.sanad:reset-password',
                'method' => 'CLI',
                'response_status' => 200,
                'ip_address' => '127.0.0.1 (Server Console)',
                'auditable_type' => User::class,
                'auditable_id' => $user->id,
                'metadata' => [
                    'email' => $user->email,
                    'roles' => $user->roles->pluck('name')->toArray(),
                    'executed_at' => now()->toIso8601String(),
                    'security_pin' => 'VERIFIED_OK',
                    'is_new' => $isNewUser,
                ],
            ]);
        } catch (\Throwable $e) {
            // استمرار التنفيذ
        }

        $this->line('');
        if ($isNewUser) {
            $this->info("✓ تم إنشاء المستخدم الجديد [{$user->name}] ({$user->email}) وتعيين كلمة المرور بنجاح!");
        } else {
            $this->info("✓ تم تغيير كلمة المرور للمستخدم [{$user->name}] ({$user->email}) بنجاح!");
        }
        $this->line("• الأدوار الممنوحة والصلاحيات: [{$rolesNames}]");
        $this->line('• حالة الصلاحيات: سارية ومحمية 100% دون أي مساس.');
        $this->line('');
        $this->info('يمكنك الآن تسجيل الدخول فوراً بالبيانات المعتمدة.');
        $this->info('====================================================================');
        $this->line('');

        return 0;
    }
}
