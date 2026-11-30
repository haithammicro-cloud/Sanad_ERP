<?php

namespace App\Http\Controllers;

use App\Models\SubscriptionDetail;
use App\Models\SubscriptionType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SubscriptionTypeController extends Controller
{
    // عرض صفحة أنواع الاشتراكات مع بنودها
    public function index()
    {
        $types = SubscriptionType::with('details')->orderBy('id', 'desc')->get();

        return view('subscription-types.index', compact('types'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:subscription_types,name',
            'name_en' => 'nullable|string|max:255',
            'discount_percentage' => 'nullable|numeric|min:0|max:100',
        ]);
        SubscriptionType::create($validated);

        return redirect()->route('subscription.types.index')->with('success', 'تم إضافة نوع الاشتراك بنجاح.');
    }

    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:subscription_types,name,'.$id,
            'name_en' => 'nullable|string|max:255',
            'discount_percentage' => 'nullable|numeric|min:0|max:100',
        ]);
        SubscriptionType::findOrFail($id)->update($validated);

        return redirect()->route('subscription.types.index')->with('success', 'تم تعديل نوع الاشتراك بنجاح.');
    }

    public function destroy($id)
    {
        $type = SubscriptionType::with('details')->findOrFail($id);

        $detailIds = $type->details->pluck('id')->toArray();
        $hasSubscriptions = \App\Models\MonthlySubscription::where('subscription_type_id', $type->id)
            ->orWhereIn('subscription_detail_id', $detailIds)
            ->exists();

        if ($hasSubscriptions) {
            return redirect()->route('subscription.types.index')
                ->with('error', 'لا يمكن حذف نوع الاشتراك لوجود اشتراكات شهرية مرتبطة به لضمان سلامة السجلات التاريخية.');
        }

        $type->delete();

        return redirect()->route('subscription.types.index')->with('success', 'تم حذف نوع الاشتراك بنجاح.');
    }

    // ==========================================
    // دوال إدارة بنود الاشتراكات (Subscription Details)
    // ==========================================

    public function storeDetail(Request $request, $typeId)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'name_en' => 'nullable|string|max:255',
        ]);

        $type = SubscriptionType::findOrFail($typeId);
        $type->details()->create($validated);

        return back()->with('success', 'تم إضافة البند بنجاح.');
    }

    public function updateDetail(Request $request, $detailId)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'name_en' => 'nullable|string|max:255',
        ]);

        $detail = SubscriptionDetail::findOrFail($detailId);
        $detail->update($validated);

        return back()->with('success', 'تم تعديل البند بنجاح.');
    }

    public function destroyDetail($detailId)
    {
        $detail = SubscriptionDetail::findOrFail($detailId);

        $hasSubscriptions = \App\Models\MonthlySubscription::where('subscription_detail_id', $detail->id)->exists();
        if ($hasSubscriptions) {
            return back()->with('error', 'لا يمكن حذف بند الاشتراك لوجود اشتراكات شهرية مسجلة عليه.');
        }

        $detail->delete();

        return back()->with('success', 'تم حذف البند بنجاح.');
    }
}
