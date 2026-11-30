<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\PaymentMethod;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PaymentMethodController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $methods = PaymentMethod::with('account')
            ->withCount('vouchers')
            ->ordered()
            ->get();

        if ($request->wantsJson()) {
            return response()->json($methods);
        }

        $accounts = Account::where('is_active', true)
            ->orderByRaw("CASE WHEN code LIKE '11%' THEN 0 ELSE 1 END")
            ->orderBy('code')
            ->get();

        return view('payment_methods.index', compact('methods', 'accounts'));
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'code' => 'required|string|max:50|alpha_dash|unique:payment_methods,code',
            'account_id' => 'required|exists:accounts,id',
            'sort_order' => 'nullable|integer|min:0|max:9999',
            'description' => 'nullable|string|max:500',
            'is_active' => 'boolean',
        ], [
            'code.alpha_dash' => 'يجب أن يحتوي الكود على حروف إنجليزية وأرقام أو شرطة سفلية فقط (بدون مسافات).',
            'code.unique' => 'هذا الكود مسجل بالفعل لطريقة دفع أخرى.',
            'account_id.required' => 'يجب ربط طريقة الدفع بحساب دفتري في شجرة الحسابات.',
        ]);

        $account = Account::findOrFail($validated['account_id']);
        $validated['code'] = strtolower(trim($validated['code']));
        $validated['operation_key'] = $account->code === '1102' ? 'default_cash' : 'default_bank';
        $validated['sort_order'] = (int) ($validated['sort_order'] ?? ((int) PaymentMethod::max('sort_order') + 1));
        $validated['is_system'] = false;
        $validated['is_active'] = $request->boolean('is_active', true);

        $method = PaymentMethod::create($validated);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'تمت إضافة طريقة الدفع وربطها بالحساب المالي بنجاح.',
                'data' => $method->load('account'),
            ], 201);
        }

        return redirect()->route('payment-methods.index')
            ->with('success', "تمت إضافة طريقة الدفع ({$method->name}) وربطها بحساب ({$account->code} - {$account->name}) بنجاح.");
    }

    public function update(Request $request, PaymentMethod $paymentMethod): RedirectResponse|JsonResponse
    {
        $rules = [
            'name' => 'required|string|max:150',
            'account_id' => 'required|exists:accounts,id',
            'sort_order' => 'nullable|integer|min:0|max:9999',
            'description' => 'nullable|string|max:500',
            'is_active' => 'boolean',
        ];

        if (! $paymentMethod->is_system) {
            $rules['code'] = [
                'required',
                'string',
                'max:50',
                'alpha_dash',
                Rule::unique('payment_methods', 'code')->ignore($paymentMethod->id),
            ];
        }

        $validated = $request->validate($rules, [
            'account_id.required' => 'يجب تحديد الحساب الدفتري المرتبط بطريقة الدفع.',
        ]);

        $wantActive = $request->boolean('is_active', false);
        if (! $wantActive) {
            $otherActiveCount = PaymentMethod::where('is_active', true)
                ->where('id', '!=', $paymentMethod->id)
                ->count();
            if ($otherActiveCount === 0) {
                $msg = 'لا يمكن تعطيل جميع طرق الدفع؛ يجب الإبقاء على طريقة دفع واحدة مفعلة على الأقل بالنظام.';
                if ($request->wantsJson()) {
                    return response()->json(['success' => false, 'message' => $msg], 422);
                }

                return back()->withErrors(['error' => $msg]);
            }
        }

        $account = Account::findOrFail($validated['account_id']);
        $oldCode = $paymentMethod->code;
        $newCode = $paymentMethod->is_system
            ? $oldCode
            : strtolower(trim($validated['code']));

        DB::transaction(function () use ($paymentMethod, $validated, $account, $oldCode, $newCode, $wantActive) {
            $paymentMethod->update([
                'name' => $validated['name'],
                'code' => $newCode,
                'account_id' => $account->id,
                'operation_key' => $account->code === '1102' ? 'default_cash' : 'default_bank',
                'sort_order' => (int) ($validated['sort_order'] ?? $paymentMethod->sort_order),
                'description' => $validated['description'] ?? null,
                'is_active' => $wantActive,
            ]);

            if (! $paymentMethod->is_system && $oldCode !== $newCode) {
                DB::table('vouchers')->where('payment_method', $oldCode)->update(['payment_method' => $newCode]);
                DB::table('benefit_vouchers')->where('payment_method', $oldCode)->update(['payment_method' => $newCode]);
                DB::table('member_unpaid_leave_payments')->where('payment_method', $oldCode)->update(['payment_method' => $newCode]);
                DB::table('voucher_items')->where('payment_method', $oldCode)->update(['payment_method' => $newCode]);
            }
        });

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'تم تحديث بيانات طريقة الدفع والربط المحاسبي بنجاح.',
                'data' => $paymentMethod->fresh('account'),
            ]);
        }

        return redirect()->route('payment-methods.index')
            ->with('success', "تم تحديث طريقة الدفع ({$paymentMethod->name}) وربطها بحساب ({$account->code} - {$account->name}) بنجاح.");
    }

    public function destroy(PaymentMethod $paymentMethod): RedirectResponse|JsonResponse
    {
        if ($paymentMethod->is_system) {
            $msg = 'لا يمكن حذف طرق الدفع الأساسية المعتمدة بالنظام؛ يمكنك تعديل مسماها أو حسابها أو تعطيلها بدلاً من الحذف.';
            if (request()->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }

            return back()->withErrors(['error' => $msg]);
        }

        if ($paymentMethod->isInUse()) {
            $msg = 'لا يمكن حذف طريقة الدفع لوجود سندات أو حركات مالية مسجلة بها مسبقاً. يمكنك إلغاء تفعيلها للحفاظ على سجل التدقيق التاريخي.';
            if (request()->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }

            return back()->withErrors(['error' => $msg]);
        }

        $paymentMethod->delete();

        if (request()->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'تم حذف طريقة الدفع بنجاح.',
            ]);
        }

        return redirect()->route('payment-methods.index')
            ->with('success', 'تم حذف طريقة الدفع المخصصة بنجاح.');
    }
}
