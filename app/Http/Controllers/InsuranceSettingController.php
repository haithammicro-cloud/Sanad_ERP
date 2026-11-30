<?php

namespace App\Http\Controllers;

use App\Models\InsuranceSetting;
use Illuminate\Http\Request;

class InsuranceSettingController extends Controller
{
    public function index()
    {
        $settings = InsuranceSetting::orderBy('age_from')->get();

        return view('insurance_settings.index', compact('settings'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'category_name' => 'required|string|max:255',
            'age_from' => 'required|integer|min:0',
            'age_to' => 'required|integer|gte:age_from',
            'discount_rate' => 'required|numeric|min:0|max:2',
        ]);

        // منع تقاطع الشرائح العمرية لضمان حتمية التسوية (INS-02)
        $overlap = InsuranceSetting::where('is_active', true)
            ->where(function ($q) use ($validated) {
                $q->where('age_from', '<=', $validated['age_to'])
                    ->where('age_to', '>=', $validated['age_from']);
            })
            ->exists();

        if ($overlap) {
            return back()->withInput()->withErrors(['age_from' => 'المدى العمري للشريحة يتداخل مع شريحة عمرية أخرى مسجلة مسبقاً.']);
        }

        InsuranceSetting::create($validated);

        return redirect()->route('insurance.settings.index')->with('success', 'تم إضافة شريحة الميزة التأمينية بنجاح.');
    }

    public function destroy(InsuranceSetting $setting)
    {
        $setting->delete();

        return redirect()->route('insurance.settings.index')->with('success', 'تم حذف الشريحة بنجاح.');
    }
}
