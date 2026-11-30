<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Complaint;
use App\Models\Member;
use Illuminate\Http\Request;

class ComplaintController extends Controller
{
    // عرض قائمة الشكاوى
    public function index()
    {
        $complaints = Complaint::with('member')->latest()->paginate(10);

        return view('legal_registers.complaints.index', compact('complaints'));
    }

    // صفحة إضافة شكوى جديدة
    public function create()
    {
        $members = Member::all();

        return view('legal_registers.complaints.create', compact('members'));
    }

    // حفظ الشكوى في قاعدة البيانات
    public function store(Request $request)
    {
        $validated = $request->validate([
            'member_id' => 'nullable|exists:members,id',
            'complainant_name' => 'nullable|string|max:255',
            'subject' => 'required|string|max:255',
            'details' => 'required|string',
            'submission_date' => 'required|date',
            'status' => 'required|in:new,under_investigation,resolved,closed',
            'resolution_notes' => 'nullable|string',
        ]);

        $complaint = Complaint::create($validated);

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'complaint.create',
            'auditable_type' => Complaint::class,
            'auditable_id' => $complaint->id,
            'metadata' => [
                'subject' => $complaint->subject,
                'status' => $complaint->status,
            ],
        ]);

        return redirect()->route('complaints.index')->with('success', 'تم تسجيل الشكوى بنجاح');
    }

    // حذف الشكوى
    public function destroy(Request $request, Complaint $complaint)
    {
        $oldValues = $complaint->toArray();
        $complaint->delete();

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'complaint.delete',
            'auditable_type' => Complaint::class,
            'auditable_id' => $complaint->id,
            'metadata' => [
                'subject' => $complaint->subject,
                'old_values' => $oldValues,
            ],
        ]);

        return redirect()->route('complaints.index')->with('success', 'تم حذف الشكوى بنجاح');
    }
}
