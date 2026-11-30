<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Lawsuit;
use Illuminate\Http\Request;

class LawsuitController extends Controller
{
    // عرض قائمة الدعاوى القضائية
    public function index()
    {
        $lawsuits = Lawsuit::latest()->paginate(10);

        return view('legal_registers.lawsuits.index', compact('lawsuits'));
    }

    // صفحة إضافة دعوى جديدة
    public function create()
    {
        return view('legal_registers.lawsuits.create');
    }

    // حفظ الدعوى في قاعدة البيانات
    public function store(Request $request)
    {
        $validated = $request->validate([
            'case_number' => 'required|string|max:255',
            'court_name' => 'required|string|max:255',
            'plaintiff' => 'required|string|max:255',
            'defendant' => 'required|string|max:255',
            'subject' => 'required|string|max:255',
            'filing_date' => 'required|date',
            'next_session_date' => 'nullable|date',
            'status' => 'required|in:active,postponed,judged,appealed',
            'ruling_details' => 'nullable|string',
        ]);

        $lawsuit = Lawsuit::create($validated);

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'lawsuit.create',
            'auditable_type' => Lawsuit::class,
            'auditable_id' => $lawsuit->id,
            'metadata' => [
                'case_number' => $lawsuit->case_number,
                'court_name' => $lawsuit->court_name,
                'status' => $lawsuit->status,
            ],
        ]);

        return redirect()->route('lawsuits.index')->with('success', 'تم تسجيل الدعوى القضائية بنجاح');
    }

    // حذف الدعوى
    public function destroy(Request $request, Lawsuit $lawsuit)
    {
        $oldValues = $lawsuit->toArray();
        $lawsuit->delete();

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'lawsuit.delete',
            'auditable_type' => Lawsuit::class,
            'auditable_id' => $lawsuit->id,
            'metadata' => [
                'case_number' => $lawsuit->case_number,
                'old_values' => $oldValues,
            ],
        ]);

        return redirect()->route('lawsuits.index')->with('success', 'تم حذف الدعوى القضائية بنجاح');
    }
}
