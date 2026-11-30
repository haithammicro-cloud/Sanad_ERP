<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class UserController extends Controller
{
    /**
     * عرض قائمة المستخدمين ومصفوفة الصلاحيات
     */
    public function index()
    {
        $users = User::with('roles')->get();
        $roles = Role::with('permissions')->get();
        $permissionsByGroup = Permission::all()->groupBy('group');

        return view('users.index', compact('users', 'roles', 'permissionsByGroup'));
    }

    /**
     * حفظ مستخدم جديد
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
            'roles' => 'nullable|array',
            'roles.*' => 'exists:roles,id',
        ], [
            'name.required' => 'حقل اسم المستخدم مطلوب.',
            'email.required' => 'حقل البريد الإلكتروني مطلوب.',
            'email.unique' => 'هذا البريد الإلكتروني مسجل مسبقاً لمستخدم آخر.',
            'password.required' => 'حقل كلمة المرور مطلوب.',
            'password.min' => 'يجب ألا تقل كلمة المرور عن 8 أحرف.',
            'password.confirmed' => 'تأكيد كلمة المرور غير متطابق.',
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        if ($request->filled('roles')) {
            $roles = $request->roles;
            $superRole = Role::where('name', 'super_admin')->first();
            if ($superRole && in_array($superRole->id, (array) $roles) && ! (auth()->check() && auth()->user()->hasRole('super_admin'))) {
                abort(403, 'غير مصرح لك بإسناد دور مدير النظام الأعلى.');
            }
            $user->roles()->sync($roles);

            AuditLog::create([
                'user_id' => auth()->id(),
                'action' => 'user_created',
                'auditable_type' => User::class,
                'auditable_id' => $user->id,
                'ip_address' => request()->ip(),
                'old_values' => null,
                'new_values' => ['name' => $user->name, 'email' => $user->email, 'roles' => $user->roles()->pluck('name')->toArray()],
            ]);
        }

        return back()->with('success', "تم إنشاء حساب المستخدم ({$user->name}) وتعيين الصلاحيات بنجاح.");
    }

    /**
     * تحديث وتعيين أدوار المستخدم
     */
    public function updateRoles(Request $request, $id)
    {
        $request->validate([
            'roles' => 'nullable|array',
            'roles.*' => 'exists:roles,id',
        ], [
            'roles.*.exists' => 'أحد الأدوار المحددة غير موجود في النظام.',
        ]);

        $user = User::findOrFail($id);
        $roles = $request->input('roles', []);

        $superRole = Role::where('name', 'super_admin')->first();
        $superRoleId = $superRole?->id;

        $currentHasSuper = $user->hasRole('super_admin');
        $newHasSuper = $superRoleId && in_array($superRoleId, (array) $roles);
        $actorIsSuper = auth()->check() && auth()->user()->hasRole('super_admin');

        // لا يمكن لغير مدير النظام الأعلى منح أو سحب دور مدير النظام الأعلى
        if (($newHasSuper && ! $actorIsSuper) || ($currentHasSuper && ! $newHasSuper && ! $actorIsSuper)) {
            abort(403, 'غير مصرح لك بمنح أو سحب دور مدير النظام الأعلى.');
        }

        // حماية آخر مدير نظام أعلى في النظام من سحب دوره
        if ($currentHasSuper && ! $newHasSuper) {
            $otherSuperAdminsCount = User::whereHas('roles', fn ($q) => $q->where('name', 'super_admin'))
                ->where('id', '!=', $user->id)
                ->count();

            if ($otherSuperAdminsCount === 0) {
                return back()->withErrors(['roles' => 'لا يمكن سحب دور مدير النظام الأعلى عن آخر مدير نظام نشط في النظام.'])->setStatusCode(422);
            }
        }

        $oldRoles = $user->roles()->pluck('name')->toArray();
        $user->roles()->sync($roles);
        $newRoles = $user->fresh()->roles()->pluck('name')->toArray();

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'user_roles_updated',
            'auditable_type' => User::class,
            'auditable_id' => $user->id,
            'ip_address' => request()->ip(),
            'old_values' => ['roles' => $oldRoles],
            'new_values' => ['roles' => $newRoles],
        ]);

        return back()->with('success', "تم تحديث أدوار وصلاحيات المستخدم ({$user->name}) بنجاح.");
    }

    /**
     * حذف مستخدم
     */
    public function destroy($id)
    {
        $user = User::findOrFail($id);

        if (auth()->check() && auth()->id() === $user->id) {
            return back()->with('error', 'لا يمكنك حذف حسابك الحالي المسجل به الدخول.');
        }

        // حماية حسابات مديري النظام الأعلى من الحذف (GOV-03)
        if ($user->hasRole('super_admin')) {
            $otherSuperAdminsCount = User::whereHas('roles', fn ($q) => $q->where('name', 'super_admin'))
                ->where('id', '!=', $user->id)
                ->count();

            if ($otherSuperAdminsCount === 0) {
                return back()->withErrors(['error' => 'لا يمكن حذف آخر مدير نظام أعلى في النظام.'])->setStatusCode(422);
            }

            if (! (auth()->check() && auth()->user()->hasRole('super_admin'))) {
                abort(403, 'غير مصرح لك بحذف حساب مدير النظام الأعلى.');
            }
        }

        $oldRoles = $user->roles()->pluck('name')->toArray();
        $user->roles()->detach();
        $user->delete();

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'user_deleted',
            'auditable_type' => User::class,
            'auditable_id' => $id,
            'ip_address' => request()->ip(),
            'old_values' => ['name' => $user->name, 'email' => $user->email, 'roles' => $oldRoles],
            'new_values' => null,
        ]);

        return back()->with('success', 'تم حذف حساب المستخدم بنجاح.');
    }

    /**
     * إعادة تعيين كلمة مرور المستخدم مع الحفاظ على أدواره وصلاحياته وإبطال جلساته النشطة
     */
    public function resetPassword(Request $request, $id)
    {
        $user = User::findOrFail($id);

        // حماية حسابات مديري النظام الأعلى من إعادة التعيين بواسطة غيرهم لمنع تصعيد الصلاحيات (GOV-02)
        if ($user->hasRole('super_admin') && (! auth()->check() || ! auth()->user()->hasRole('super_admin'))) {
            abort(403, 'غير مصرح لك بإعادة تعيين كلمة مرور مدير النظام الأعلى.');
        }

        $request->validate([
            'password' => 'required|string|min:8|confirmed',
        ], [
            'password.required' => 'حقل كلمة المرور مطلوب.',
            'password.min' => 'يجب ألا تقل كلمة المرور عن 8 أحرف.',
            'password.confirmed' => 'تأكيد كلمة المرور غير متطابق.',
        ]);
        $user->password = Hash::make($request->password);
        $user->setRememberToken(Str::random(60));
        $user->save();

        // إبطال كافة الجلسات النشطة للمستخدم في قاعدة البيانات (AUTH-12)
        if (Schema::hasTable('sessions')) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'admin_reset_password',
            'route_name' => 'users.reset_password',
            'method' => request()->method() ?: 'PUT',
            'auditable_type' => User::class,
            'auditable_id' => $user->id,
            'ip_address' => request()->ip(),
            'metadata' => [
                'user' => $user->email,
                'action' => 'password_reset_and_sessions_invalidated',
            ],
        ]);

        return back()->with('success', "تمت إعادة تعيين كلمة المرور للمستخدم ({$user->name}) بنجاح وإلغاء كافة جلساته النشطة القديمة.");
    }

    /**
     * عرض شاشة التغيير الذاتي لكلمة المرور للمستخدم الحالي
     */
    public function showChangePasswordForm()
    {
        return view('auth.change_password');
    }

    /**
     * معالجة التغيير الذاتي لكلمة المرور وإبطال الجلسات الأخرى
     */
    public function changePassword(Request $request)
    {
        $user = auth()->user();

        $request->validate([
            'current_password' => 'required|current_password',
            'password' => 'required|string|min:8|confirmed|different:current_password',
        ], [
            'current_password.required' => 'يرجى إدخال كلمة المرور الحالية.',
            'current_password.current_password' => 'كلمة المرور الحالية غير صحيحة.',
            'password.required' => 'حقل كلمة المرور الجديدة مطلوب.',
            'password.min' => 'يجب ألا تقل كلمة المرور عن 8 أحرف.',
            'password.confirmed' => 'تأكيد كلمة المرور غير متطابق.',
            'password.different' => 'يجب أن تكون كلمة المرور الجديدة مختلفة عن كلمة المرور الحالية.',
        ]);

        $user->password = Hash::make($request->password);
        $user->setRememberToken(Str::random(60));
        $user->save();

        // إبطال كافة الجلسات الأخرى للمستخدم والإبقاء على الجلسة الحالية
        if (Schema::hasTable('sessions')) {
            DB::table('sessions')
                ->where('user_id', $user->id)
                ->where('id', '!=', session()->getId())
                ->delete();
        }

        AuditLog::create([
            'user_id' => $user->id,
            'action' => 'self_change_password',
            'route_name' => 'profile.update_password',
            'method' => request()->method() ?: 'PUT',
            'auditable_type' => User::class,
            'auditable_id' => $user->id,
            'ip_address' => request()->ip(),
            'metadata' => [
                'user' => $user->email,
                'action' => 'self_password_changed',
            ],
        ]);

        return back()->with('success', 'تم تغيير كلمة المرور بنجاح وإلغاء كافة الجلسات النشطة الأخرى.');
    }
}
