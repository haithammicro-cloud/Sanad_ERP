<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\VoucherType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VoucherTypeController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $types = VoucherType::with('defaultAccount')
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->type))
            ->orderBy('type')
            ->orderBy('name')
            ->get();

        if ($request->wantsJson()) {
            return response()->json($types);
        }

        $accounts = Account::where('is_active', true)->orderBy('code')->get();

        return view('voucher_types.index', compact('types', 'accounts'));
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'type' => 'required|in:receipt,payment',
            'code' => 'nullable|string|max:30|unique:voucher_types,code',
            'description' => 'nullable|string|max:500',
            'default_account_id' => 'nullable|exists:accounts,id',
            'is_active' => 'boolean',
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);

        $voucherType = VoucherType::create($validated);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'تم إنشاء نوع السند بنجاح.',
                'data' => $voucherType,
            ], 201);
        }

        return redirect()->route('voucher-types.index')->with('success', 'تمت إضافة نوع السند الجديد بنجاح.');
    }

    public function update(Request $request, VoucherType $voucherType): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'type' => 'required|in:receipt,payment',
            'code' => ['nullable', 'string', 'max:30', Rule::unique('voucher_types', 'code')->ignore($voucherType->id)],
            'description' => 'nullable|string|max:500',
            'default_account_id' => 'nullable|exists:accounts,id',
            'is_active' => 'boolean',
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);

        $voucherType->update($validated);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'تم تحديث نوع السند بنجاح.',
                'data' => $voucherType,
            ]);
        }

        return redirect()->route('voucher-types.index')->with('success', 'تم تعديل نوع السند بنجاح.');
    }

    public function destroy(VoucherType $voucherType): RedirectResponse|JsonResponse
    {
        if ($voucherType->vouchers()->exists()) {
            $msg = 'لا يمكن حذف نوع السند لوجود سندات مالية مسجلة به. يمكنك إلغاء تفعيله بدلاً من حذفه.';
            if (request()->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }

            return back()->withErrors(['error' => $msg]);
        }

        $voucherType->delete();

        if (request()->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'تم حذف نوع السند بنجاح.',
            ]);
        }

        return redirect()->route('voucher-types.index')->with('success', 'تم حذف نوع السند بنجاح.');
    }
}
