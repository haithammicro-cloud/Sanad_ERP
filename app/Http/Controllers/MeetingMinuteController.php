<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\BoardMember;
use App\Models\MeetingMinute;
use App\Models\Member;
use Illuminate\Http\Request;

class MeetingMinuteController extends Controller
{
    /**
     * عرض قائمة محاضر الجلسات (مجلس الإدارة والجمعية العمومية)
     */
    public function index(Request $request)
    {
        $query = MeetingMinute::query();

        // فلترة بحسب نوع الاجتماع (مجلس إدارة / جمعية عمومية)
        if ($request->filled('type') && in_array($request->type, ['board', 'general_assembly'])) {
            $query->where('meeting_type', $request->type);
        }

        // فلترة بالسنة
        if ($request->filled('year')) {
            $query->whereYear('meeting_date', $request->year);
        }

        // فلترة بالحالة
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // بحث بنص في رقم الجلسة، القرارات، التوصيات، مكان الانعقاد
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('session_number', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%")
                    ->orWhere('decisions', 'like', "%{$search}%")
                    ->orWhere('recommendations', 'like', "%{$search}%")
                    ->orWhere('agenda', 'like', "%{$search}%");
            });
        }

        $minutes = $query->latest('meeting_date')->paginate(12)->withQueryString();

        // إحصائيات سريعة للبطاقات الإرشادية
        $counts = [
            'total' => MeetingMinute::count(),
            'board' => MeetingMinute::where('meeting_type', 'board')->count(),
            'general_assembly' => MeetingMinute::where('meeting_type', 'general_assembly')->count(),
            'approved' => MeetingMinute::where('status', 'approved')->count(),
            'draft' => MeetingMinute::where('status', 'draft')->count(),
        ];

        return view('legal_registers.meeting_minutes.index', compact('minutes', 'counts'));
    }

    /**
     * صفحة تسجيل محضر جديد
     */
    public function create(Request $request)
    {
        $type = $request->get('type', 'board');
        if (! in_array($type, ['board', 'general_assembly'])) {
            $type = 'board';
        }

        $boardMembers = BoardMember::where('is_active', true)->orderBy('order_index', 'asc')->orderBy('id', 'asc')->get();
        $totalMembersCount = ($type === 'general_assembly')
            ? Member::count()
            : ($boardMembers->count() > 0 ? $boardMembers->count() : 7);

        return view('legal_registers.meeting_minutes.create', compact('type', 'boardMembers', 'totalMembersCount'));
    }

    /**
     * حفظ المحضر في قاعدة البيانات مع تدقيق النصاب القانوني
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'meeting_type' => 'required|in:board,general_assembly',
            'session_number' => 'required|string|max:255',
            'meeting_date' => 'required|date',
            'location' => 'nullable|string|max:255',
            'agenda' => 'nullable|string',
            'decisions' => 'required|string',
            'recommendations' => 'nullable|string',
            'attendees' => 'nullable|string',
            'absentees' => 'nullable|string',
            'total_members_count' => 'nullable|integer|min:1',
            'attendees_count' => 'nullable|integer|min:0',
            'quorum_met' => 'nullable|boolean',
            'assembly_nature' => 'nullable|string|in:ordinary,extraordinary',
            'assembly_call' => 'nullable|string|in:first_call,second_call',
            'voting_results' => 'nullable|string',
            'status' => 'required|in:draft,approved,published',
        ]);

        // التحقق الآلي من النصاب القانوني
        $total = $validated['total_members_count'] ?? null;
        $attendees = $validated['attendees_count'] ?? null;

        if ($total && $attendees !== null) {
            if ($validated['meeting_type'] === 'board') {
                // نصاب مجلس الإدارة: الأغلبية المطلقة للأعضاء (أكثر من 50%)
                $validated['quorum_met'] = ($attendees > ($total / 2));
            } else {
                // نصاب الجمعية العمومية:
                $call = $request->input('assembly_call', 'first_call');
                if ($call === 'second_call') {
                    // الدعوة الثانية: 10% أو 50 عضواً أيهما أقل (أو حسب اللائحة)
                    $required = min(50, ceil($total * 0.10));
                    $validated['quorum_met'] = ($attendees >= $required);
                } else {
                    // الدعوة الأولى: الأغلبية المطلقة للأعضاء
                    $validated['quorum_met'] = ($attendees > ($total / 2));
                }
            }
        } elseif (! isset($validated['quorum_met'])) {
            // في حال عدم إدخال أعداد الأعضاء والحضور، لا يُفترض تحقق النصاب تلقائياً حرصاً على سلامة السجل القانوني (HRM-02)
            $validated['quorum_met'] = false;
        }

        // إزالة الحقل المساعد assembly_call قبل الحفظ
        unset($validated['assembly_call']);

        $minute = MeetingMinute::create($validated);

        return redirect()->route('meeting-minutes.show', $minute->id)
            ->with('success', 'تم تسجيل محضر الجلسة بنجاح والتحقق من سلامة النصاب القانوني.');
    }

    /**
     * عرض تفاصيل المحضر كاملاً
     */
    public function show(MeetingMinute $meetingMinute)
    {
        return view('legal_registers.meeting_minutes.show', compact('meetingMinute'));
    }

    /**
     * تعديل المحضر
     */
    public function edit(MeetingMinute $meetingMinute)
    {
        $boardMembers = BoardMember::where('is_active', true)->orderBy('order_index', 'asc')->orderBy('id', 'asc')->get();

        return view('legal_registers.meeting_minutes.edit', compact('meetingMinute', 'boardMembers'));
    }

    /**
     * تحديث المحضر
     */
    public function update(Request $request, MeetingMinute $meetingMinute)
    {
        $validated = $request->validate([
            'meeting_type' => 'required|in:board,general_assembly',
            'session_number' => 'required|string|max:255',
            'meeting_date' => 'required|date',
            'location' => 'nullable|string|max:255',
            'agenda' => 'nullable|string',
            'decisions' => 'required|string',
            'recommendations' => 'nullable|string',
            'attendees' => 'nullable|string',
            'absentees' => 'nullable|string',
            'total_members_count' => 'nullable|integer|min:1',
            'attendees_count' => 'nullable|integer|min:0',
            'quorum_met' => 'nullable|boolean',
            'assembly_nature' => 'nullable|string|in:ordinary,extraordinary',
            'assembly_call' => 'nullable|string|in:first_call,second_call',
            'voting_results' => 'nullable|string',
            'status' => 'required|in:draft,approved,published',
        ]);

        $total = $validated['total_members_count'] ?? null;
        $attendees = $validated['attendees_count'] ?? null;

        if ($total && $attendees !== null) {
            if ($validated['meeting_type'] === 'board') {
                $validated['quorum_met'] = ($attendees > ($total / 2));
            } else {
                $call = $request->input('assembly_call', 'first_call');
                if ($call === 'second_call') {
                    $required = min(50, ceil($total * 0.10));
                    $validated['quorum_met'] = ($attendees >= $required);
                } else {
                    $validated['quorum_met'] = ($attendees > ($total / 2));
                }
            }
        } elseif (! isset($validated['quorum_met'])) {
            $validated['quorum_met'] = false;
        }

        unset($validated['assembly_call']);

        $meetingMinute->update($validated);

        return redirect()->route('meeting-minutes.show', $meetingMinute->id)
            ->with('success', 'تم تحديث بيانات المحضر بنجاح.');
    }

    /**
     * طباعة المحضر الرسمي للتوثيق والاعتماد
     */
    public function printMinute(MeetingMinute $meetingMinute)
    {
        return view('legal_registers.meeting_minutes.print', compact('meetingMinute'));
    }

    /**
     * حذف المحضر
     */
    public function destroy(MeetingMinute $meetingMinute)
    {
        $oldValues = $meetingMinute->toArray();
        $meetingMinute->delete();

        if (class_exists(AuditLog::class)) {
            AuditLog::create([
                'user_id' => auth()->id(),
                'action' => 'meeting_minute.delete',
                'auditable_type' => MeetingMinute::class,
                'auditable_id' => $meetingMinute->id,
                'metadata' => [
                    'session_number' => $meetingMinute->session_number,
                    'meeting_type' => $meetingMinute->meeting_type,
                    'meeting_date' => $meetingMinute->meeting_date,
                    'old_values' => $oldValues,
                ],
            ]);
        }

        return redirect()->route('meeting-minutes.index')->with('success', 'تم حذف المحضر بنجاح');
    }
}
