<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\FixedAsset;
use App\Models\FixedAssetDepreciation;
use App\Services\FixedAssetService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FixedAssetController extends Controller
{
    public function __construct(
        protected FixedAssetService $assetService
    ) {}

    public function index(Request $request): View
    {
        $query = FixedAsset::with(['account', 'depreciations']);

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $kw = $request->search;
            $query->where(function ($q) use ($kw) {
                $q->where('name', 'LIKE', "%{$kw}%")
                    ->orWhere('asset_code', 'LIKE', "%{$kw}%")
                    ->orWhere('serial_number', 'LIKE', "%{$kw}%")
                    ->orWhere('custodian', 'LIKE', "%{$kw}%");
            });
        }

        $assets = $query->orderBy('purchase_date', 'desc')->paginate(15);

        // إحصائيات مالية مجمعة
        $allAssets = FixedAsset::with('depreciations')->get();
        $totalCost = (float) $allAssets->sum('purchase_cost');
        $totalAccumulatedDep = 0.0;
        $totalCurrentBookValue = 0.0;

        foreach ($allAssets as $ast) {
            $lastDep = $ast->depreciations->last();
            if ($lastDep) {
                $totalAccumulatedDep += (float) $lastDep->accumulated_depreciation;
                $totalCurrentBookValue += (float) $lastDep->ending_book_value;
            } else {
                $totalCurrentBookValue += (float) $ast->purchase_cost;
            }
        }

        $inServiceCount = $allAssets->where('status', 'in_service')->count();
        $fullyDepreciatedCount = $allAssets->where('status', 'fully_depreciated')->count();

        // الحسابات المالية المتاحة
        $assetAccounts = Account::where('type', 'asset')->where('is_active', true)->orderBy('code')->get();
        $expenseAccounts = Account::where('type', 'expense')->where('is_active', true)->orderBy('code')->get();
        $nextCode = $this->assetService->generateNextCode('computers');

        return view('fixed_assets.index', compact(
            'assets',
            'totalCost',
            'totalAccumulatedDep',
            'totalCurrentBookValue',
            'inServiceCount',
            'fullyDepreciatedCount',
            'assetAccounts',
            'expenseAccounts',
            'nextCode'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'asset_code' => 'nullable|string|max:50|unique:fixed_assets,asset_code',
            'name' => 'required|string|max:150',
            'category' => 'required|string|in:computers,printers,furniture,vehicles,devices,other',
            'purchase_date' => 'required|date',
            'purchase_cost' => 'required|numeric|min:0.01',
            'depreciation_rate' => 'required|numeric|min:0.01|max:100',
            'salvage_value' => 'nullable|numeric|min:0',
            'location' => 'nullable|string|max:100',
            'custodian' => 'nullable|string|max:100',
            'serial_number' => 'nullable|string|max:100',
            'account_id' => 'nullable|exists:accounts,id',
            'depreciation_expense_account_id' => 'nullable|exists:accounts,id',
            'notes' => 'nullable|string|max:500',
        ], [
            'asset_code.unique' => 'كود الأصل مسجل مسبقاً لأصل آخر. يرجى اختيار كود مختلف أو تركه فارغاً للتوليد التلقائي.',
            'name.required' => 'اسم وتوصيف الأصل مطلوب.',
            'purchase_date.required' => 'تاريخ الشراء التاريخي مطلوب لاحتساب الإهلاك.',
            'purchase_cost.required' => 'تكلفة الشراء التاريخية مطلوبة.',
            'depreciation_rate.required' => 'نسبة الإهلاك السنوية مطلوبة.',
        ]);

        if (empty($validated['asset_code'])) {
            $validated['asset_code'] = $this->assetService->generateNextCode($validated['category']);
        }

        $validated['salvage_value'] = $validated['salvage_value'] ?? 1.00;
        $validated['created_by'] = auth()->id();
        $validated['status'] = 'in_service';

        $asset = FixedAsset::create($validated);

        // احتساب ومزامنة جدول الإهلاك التاريخي فورياً من سنة الشراء حتى العام الجاري
        $this->assetService->syncDepreciationSchedule($asset);

        if ($request->filled('save_and_add_another')) {
            return redirect()->route('fixed-assets.index')
                ->with('success', "تم تسجيل الأصل [{$asset->name}] برقم كودي [{$asset->asset_code}] بنجاح، يمكنك الآن تسجيل الأصل التالي مباشرة.")
                ->with('open_create_modal', true);
        }

        return redirect()->route('fixed-assets.show', $asset->id)
            ->with('success', "تم تسجيل الأصل [{$asset->name}] برقم كودي [{$asset->asset_code}] وبناء جدول إهلاكه التاريخي بنجاح.");
    }

    public function show(FixedAsset $asset): View
    {
        // مزامنة الجدول حتى العام الجاري للتأكد من حداثة الأرقام
        $this->assetService->syncDepreciationSchedule($asset);

        $asset->load(['account', 'depreciationExpenseAccount', 'creator', 'depreciations.journalEntry']);

        $assetAccounts = Account::where('type', 'asset')->where('is_active', true)->orderBy('code')->get();
        $expenseAccounts = Account::where('type', 'expense')->where('is_active', true)->orderBy('code')->get();
        $nextCode = $this->assetService->generateNextCode('computers');

        return view('fixed_assets.show', compact('asset', 'assetAccounts', 'expenseAccounts', 'nextCode'));
    }

    public function update(Request $request, FixedAsset $asset): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'category' => 'required|string|in:computers,printers,furniture,vehicles,devices,other',
            'purchase_date' => 'required|date',
            'purchase_cost' => 'required|numeric|min:0.01',
            'depreciation_rate' => 'required|numeric|min:0.01|max:100',
            'salvage_value' => 'nullable|numeric|min:0',
            'location' => 'nullable|string|max:100',
            'custodian' => 'nullable|string|max:100',
            'serial_number' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:500',
            'status' => 'required|string|in:in_service,fully_depreciated,disposed,scrapped',
        ]);

        $asset->update($validated);

        // إعادة مزامنة جدول الإهلاك
        $this->assetService->syncDepreciationSchedule($asset);

        return redirect()->route('fixed-assets.show', $asset->id)
            ->with('success', 'تم تحديث بيانات الأصل وإعادة ضبط جدول الإهلاك بنجاح.');
    }

    public function destroy(FixedAsset $asset): RedirectResponse
    {
        // التحقق من عدم وجود قيود محاسبية مرحلة مرتبطة بإهلاك هذا الأصل
        $hasPosted = $asset->depreciations()->where('is_posted', true)->exists();

        if ($hasPosted) {
            // وفق معايير التدقيق الجنائي AGENTS.md: يمنع الحذف للأصول ذات القيود المحاسبية، بل يتم تحويلها إلى مستبعد/مكهن
            $asset->update(['status' => 'disposed']);

            return redirect()->route('fixed-assets.index')
                ->with('warning', "نظراً لوجود قيود يومية مرحلة دفترياً لهذا الأصل، تم تغيير حالته إلى [مستبعد / تم البيع] حفاظاً على مسار التدقيق.");
        }

        $name = $asset->name;
        $asset->delete();

        return redirect()->route('fixed-assets.index')
            ->with('success', "تم حذف الأصل [{$name}] نهائياً لعدم وجود قيود مرحلة مرتبطة به.");
    }

    public function postDepreciation(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'year' => 'required|integer|min:1994|max:2100',
            'fixed_asset_id' => 'nullable|exists:fixed_assets,id',
        ]);

        try {
            $year = (int) $validated['year'];
            $assetId = $validated['fixed_asset_id'] ?? null;

            $entry = $this->assetService->postAnnualDepreciation($year, $assetId, auth()->id());

            return back()->with('success', "تم ترحيل قيد إهلاك الأصول السنوي لعام {$year} بنجاح برقم قيد [#{$entry->entry_number}] بمبلغ إجمالي (" . number_format($entry->total_debit, 2) . " ج.م).");
        } catch (\Illuminate\Validation\ValidationException $ve) {
            return back()->withErrors($ve->errors());
        } catch (\Exception $e) {
            return back()->withErrors(['error' => 'تعذر ترحيل قيد الإهلاك: ' . $e->getMessage()]);
        }
    }

    public function printAsset(FixedAsset $asset): View
    {
        $this->assetService->syncDepreciationSchedule($asset);
        $asset->load(['account', 'depreciationExpenseAccount', 'creator', 'depreciations.journalEntry']);

        return view('fixed_assets.print_asset', compact('asset'));
    }

    public function printRegister(Request $request): View
    {
        $assets = FixedAsset::with(['account', 'depreciations'])->orderBy('category')->orderBy('purchase_date')->get();

        $totalCost = (float) $assets->sum('purchase_cost');
        $totalAccumulated = 0.0;
        $totalBookValue = 0.0;

        foreach ($assets as $ast) {
            $lastDep = $ast->depreciations->last();
            if ($lastDep) {
                $totalAccumulated += (float) $lastDep->accumulated_depreciation;
                $totalBookValue += (float) $lastDep->ending_book_value;
            } else {
                $totalBookValue += (float) $ast->purchase_cost;
            }
        }

        return view('fixed_assets.print_register', compact('assets', 'totalCost', 'totalAccumulated', 'totalBookValue'));
    }
}
