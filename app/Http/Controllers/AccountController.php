<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\JournalEntryLine;
use Illuminate\Http\Request;

class AccountController extends Controller
{
    // عرض شجرة الحسابات
    public function index()
    {
        // جلب الحسابات الرئيسية (التي ليس لها أب) مع أبنائها
        $mainAccounts = Account::whereNull('parent_id')->with('children')->get();
        // جلب كل الحسابات لاستخدامها في قائمة منسدلة عند إضافة حساب جديد
        $allAccounts = Account::all();

        return view('accounting.accounts', compact('mainAccounts', 'allAccounts'));
    }

    // إضافة حساب جديد
    public function store(Request $request)
    {
        $validated = $request->validate([
            'code' => 'required|string|max:50|unique:accounts,code',
            'name' => 'required|string|max:255',
            'type' => 'required|in:asset,liability,equity,revenue,expense',
            'parent_id' => 'nullable|exists:accounts,id',
            'is_active' => 'nullable|boolean',
        ]);

        $validated['is_active'] = $request->has('is_active') ? $request->boolean('is_active') : true;

        Account::create($validated);

        return back()->with('success', 'تم إضافة الحساب بنجاح.');
    }

    // تعديل حساب موجود
    public function update(Request $request, $id)
    {
        $account = Account::findOrFail($id);

        $validated = $request->validate([
            'code' => 'required|string|max:50|unique:accounts,code,'.$id,
            'name' => 'required|string|max:255',
            'is_active' => 'nullable|boolean',
        ]);

        $updateData = [
            'code' => $validated['code'],
            'name' => $validated['name'],
        ];

        // لا نغير حالة التفعيل إلا إذا أُرسل الحقل صراحة (ACC-01)
        if ($request->has('is_active')) {
            $updateData['is_active'] = $request->boolean('is_active');
        }

        $account->update($updateData);

        return back()->with('success', 'تم تعديل بيانات الحساب بنجاح.');
    }

    // حذف حساب مالي (مع الحماية المحاسبية)
    public function destroy(Account $account)
    {
        // 1. التحقق من وجود حركات محاسبية مسجلة على الحساب
        $hasEntries = JournalEntryLine::where('account_id', $account->id)->exists();
        if ($hasEntries) {
            return back()->withErrors(['error' => 'لا يمكن حذف الحساب لوجود قيود محاسبية مسجلة عليه بالفعل. يمكنك إيقاف تفعيله للحفاظ على سلامة الدفاتر.']);
        }

        // 2. التحقق من وجود حسابات فرعية مندرجة تحته
        if ($account->children()->exists()) {
            return back()->withErrors(['error' => 'لا يمكن حذف الحساب لوجود حسابات فرعية مندرجة تحته. يرجى نقلها أو حذفها أولاً.']);
        }

        // 3. التحقق من عدم إسناد الحساب في خريطة العمليات أو الإعدادات التشغيلية الحاكمة (ACC-04)
        if ($this->isOperationallyMapped($account)) {
            return back()->withErrors(['error' => 'لا يمكن حذف هذا الحساب لكونه حساباً تشغيلياً مُسنَداً في خريطة العمليات وإعدادات الصندوق. يمكنك إيقاف تفعيله بدلاً من حذفه للحفاظ على استقرار العمليات.']);
        }

        $account->delete();

        return back()->with('success', 'تم حذف الحساب من شجرة الحسابات بنجاح.');
    }

    /**
     * فحص ما إذا كان الحساب مُسنَداً في خريطة العمليات بملف الصندوق أو ضمن الأكواد التشغيلية السيادية
     */
    protected function isOperationallyMapped(Account $account): bool
    {
        $profile = \App\Models\FundProfile::current();
        if ($profile && is_array($profile->account_mappings)) {
            foreach ($profile->account_mappings as $opKey => $val) {
                if ((is_numeric($val) && (int) $val === (int) $account->id) || ((string) $val === (string) $account->code)) {
                    return true;
                }
            }
        }

        $criticalOperationalCodes = [
            '1101', // البنك الرئيسي
            '1102', // الخزينة النقدية
            '1103', // سلف وقروض الأعضاء
            '4101', // إيرادات الاشتراكات
            '4102', // رسوم الانضمام / عوائد الاستثمار
            '4104', // أعباء ومصروفات القروض الإدارية
            '4105', // غرامات وعوائد تأخير الأقساط
            '4201', // إيرادات أخرى (كسور صرف المزايا)
            '5101', // مصروفات المزايا التأمينية
            '5201', // مصروفات الإدارة والتشغيل
        ];

        return in_array((string) $account->code, $criticalOperationalCodes, true);
    }
}
