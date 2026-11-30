<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\BoardMember;
use Illuminate\Http\Request;

class BoardMemberController extends Controller
{
    /**
     * عرض السجل التاريخي لأعضاء مجلس الإدارة
     */
    public function index(Request $request)
    {
        $query = BoardMember::with(['member.department', 'creator']);

        // فلترة بالبحث
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('national_id', 'like', "%{$search}%")
                    ->orWhere('position', 'like', "%{$search}%")
                    ->orWhere('term_name', 'like', "%{$search}%")
                    ->orWhere('appointment_decision', 'like', "%{$search}%");
            });
        }

        // فلترة بالحالة
        if ($status = $request->input('status')) {
            if ($status === 'active') {
                $query->where('is_active', true);
            } elseif ($status === 'historic') {
                $query->where('is_active', false);
            }
        }

        // فلترة بالمنصب
        if ($position = $request->input('position')) {
            $query->where('position', $position);
        }

        // فلترة بالدورة
        if ($term = $request->input('term_name')) {
            $query->where('term_name', $term);
        }

        // إحصائيات المؤشرات
        $counts = [
            'total' => BoardMember::count(),
            'active' => BoardMember::where('is_active', true)->count(),
            'historic' => BoardMember::where('is_active', false)->count(),
            'positions' => BoardMember::distinct('position')->count('position'),
        ];

        // القوائم لخيارات الفلاتر
        $positions = BoardMember::whereNotNull('position')->distinct()->pluck('position');
        $terms = BoardMember::whereNotNull('term_name')->distinct()->pluck('term_name');

        $members = $query->orderBy('order_index', 'asc')
            ->orderByDesc('is_active')
            ->orderBy('id', 'asc')
            ->paginate(15)
            ->appends($request->query());

        $allMembersForReorder = BoardMember::orderBy('order_index', 'asc')->orderBy('id', 'asc')->get();

        return view('board-members.index', compact('members', 'counts', 'positions', 'terms', 'allMembersForReorder'));
    }

    /**
     * صفحة إضافة عضو جديد
     */
    public function create()
    {
        $defaultPositions = [
            'رئيس مجلس الإدارة',
            'نائب رئيس مجلس الإدارة',
            'أمين الصندوق',
            'سكرتير عام المجلس',
            'عضو مجلس إدارة',
            'عضو مجلس إدارة ممثل الهيئة',
            'عضو خبير مالي / اكتواري',
        ];

        $defaultAuthorities = [
            'التوقيع المالي (توقيع أول على الشيكات والحسابات)',
            'التوقيع المالي (توقيع ثانٍ على الشيكات والحسابات)',
            'اعتماد محاضر الجلسات والقرارات الرسمية',
            'دعوة مجلس الإدارة والجمعية العمومية للانعقاد',
            'تمثيل الصندوق أمام القضاء والجهات الرقابية (FRA)',
            'اعتماد القوائم المالية والميزانيات التقديرية',
            'البت في طلبات القروض والمزايا التأمينية',
            'التصديق على أوامر الدفع والصرف البنكي',
        ];

        return view('board-members.create', compact('defaultPositions', 'defaultAuthorities'));
    }

    /**
     * حفظ عضو جديد في السجل
     */
    public function store(Request $request)
    {
        $request->validate([
            'order_index' => 'nullable|integer|min:1',
            'name' => 'required|string|max:255',
            'national_id' => 'nullable|string|digits:14',
            'member_id' => 'nullable|exists:members,id',
            'position' => 'required|string|max:255',
            'authorities' => 'nullable|string',
            'permissions' => 'nullable|array',
            'term_name' => 'nullable|string|max:100',
            'appointment_decision' => 'nullable|string|max:150',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'phone' => 'nullable|string|max:50',
            'notes' => 'nullable|string',
        ]);

        $isActive = $request->has('is_active');
        if ($request->filled('end_date') && $request->end_date < now()->toDateString() && ! $request->has('is_active')) {
            $isActive = false;
        }

        $orderIndex = $request->filled('order_index') 
            ? (int) $request->order_index 
            : ((int) BoardMember::max('order_index')) + 1;

        BoardMember::create([
            'order_index' => $orderIndex,
            'member_id' => $request->member_id,
            'name' => trim($request->name),
            'national_id' => $request->national_id ? trim($request->national_id) : null,
            'position' => trim($request->position),
            'authorities' => $request->authorities ? trim($request->authorities) : null,
            'permissions' => $request->permissions ?? [],
            'term_name' => $request->term_name ? trim($request->term_name) : null,
            'appointment_decision' => $request->appointment_decision ? trim($request->appointment_decision) : null,
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
            'is_active' => $isActive,
            'phone' => $request->phone ? trim($request->phone) : null,
            'notes' => $request->notes ? trim($request->notes) : null,
            'created_by' => auth()->id(),
        ]);

        return redirect()->route('board-members.index')->with('success', 'تم قيد عضو مجلس الإدارة في السجل التاريخي بنجاح.');
    }

    /**
     * عرض تفاصيل عضو مجلس الإدارة
     */
    public function show(BoardMember $boardMember)
    {
        $boardMember->load(['member.department', 'creator']);

        return view('board-members.show', compact('boardMember'));
    }

    /**
     * صفحة تعديل بيانات العضو
     */
    public function edit(BoardMember $boardMember)
    {
        $defaultPositions = [
            'رئيس مجلس الإدارة',
            'نائب رئيس مجلس الإدارة',
            'أمين الصندوق',
            'سكرتير عام المجلس',
            'عضو مجلس إدارة',
            'عضو مجلس إدارة ممثل الهيئة',
            'عضو خبير مالي / اكتواري',
        ];

        $defaultAuthorities = [
            'التوقيع المالي (توقيع أول على الشيكات والحسابات)',
            'التوقيع المالي (توقيع ثانٍ على الشيكات والحسابات)',
            'اعتماد محاضر الجلسات والقرارات الرسمية',
            'دعوة مجلس الإدارة والجمعية العمومية للانعقاد',
            'تمثيل الصندوق أمام القضاء والجهات الرقابية (FRA)',
            'اعتماد القوائم المالية والميزانيات التقديرية',
            'البت في طلبات القروض والمزايا التأمينية',
            'التصديق على أوامر الدفع والصرف البنكي',
        ];

        return view('board-members.edit', compact('boardMember', 'defaultPositions', 'defaultAuthorities'));
    }

    /**
     * تحديث بيانات عضو مجلس الإدارة
     */
    public function update(Request $request, BoardMember $boardMember)
    {
        $request->validate([
            'order_index' => 'nullable|integer|min:1',
            'name' => 'required|string|max:255',
            'national_id' => 'nullable|string|digits:14',
            'member_id' => 'nullable|exists:members,id',
            'position' => 'required|string|max:255',
            'authorities' => 'nullable|string',
            'permissions' => 'nullable|array',
            'term_name' => 'nullable|string|max:100',
            'appointment_decision' => 'nullable|string|max:150',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'phone' => 'nullable|string|max:50',
            'notes' => 'nullable|string',
        ]);

        $isActive = $request->has('is_active');
        if ($request->filled('end_date') && $request->end_date < now()->toDateString() && ! $request->has('is_active')) {
            $isActive = false;
        }

        $updateData = [
            'member_id' => $request->member_id,
            'name' => trim($request->name),
            'national_id' => $request->national_id ? trim($request->national_id) : null,
            'position' => trim($request->position),
            'authorities' => $request->authorities ? trim($request->authorities) : null,
            'permissions' => $request->permissions ?? [],
            'term_name' => $request->term_name ? trim($request->term_name) : null,
            'appointment_decision' => $request->appointment_decision ? trim($request->appointment_decision) : null,
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
            'is_active' => $isActive,
            'phone' => $request->phone ? trim($request->phone) : null,
            'notes' => $request->notes ? trim($request->notes) : null,
        ];

        if ($request->filled('order_index')) {
            $updateData['order_index'] = (int) $request->order_index;
        }

        $boardMember->update($updateData);

        return redirect()->route('board-members.index')->with('success', 'تم تحديث بيانات عضو مجلس الإدارة بنجاح.');
    }

    /**
     * حذف عضو من السجل التاريخي
     */
    public function destroy(BoardMember $boardMember)
    {
        $oldValues = $boardMember->toArray();
        $boardMember->delete();

        if (class_exists(AuditLog::class)) {
            AuditLog::create([
                'user_id' => auth()->id(),
                'action' => 'board_member.delete',
                'auditable_type' => BoardMember::class,
                'auditable_id' => $boardMember->id,
                'metadata' => [
                    'name' => $boardMember->name,
                    'position' => $boardMember->position,
                    'national_id' => $boardMember->national_id,
                    'old_values' => $oldValues,
                ],
            ]);
        }

        return redirect()->route('board-members.index')->with('success', 'تم حذف القيد من سجل مجلس الإدارة بنجاح.');
    }

    /**
     * طباعة السجل التاريخي لمجلس الإدارة
     */
    public function print(Request $request)
    {
        $query = BoardMember::with(['member.department', 'creator']);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('national_id', 'like', "%{$search}%")
                    ->orWhere('position', 'like', "%{$search}%")
                    ->orWhere('term_name', 'like', "%{$search}%");
            });
        }

        if ($status = $request->input('status')) {
            if ($status === 'active') {
                $query->where('is_active', true);
            } elseif ($status === 'historic') {
                $query->where('is_active', false);
            }
        }

        if ($position = $request->input('position')) {
            $query->where('position', $position);
        }

        if ($term = $request->input('term_name')) {
            $query->where('term_name', $term);
        }

        $members = $query->orderBy('order_index', 'asc')
            ->orderByDesc('is_active')
            ->orderBy('id', 'asc')
            ->get();

        return view('board-members.print', compact('members'));
    }

    /**
     * إعادة ترتيب أعضاء مجلس الإدارة
     */
    public function reorder(Request $request)
    {
        // 1. تحريك سريع للأعلى أو للأسفل (Move Up / Down)
        if ($request->filled('id') && $request->filled('direction')) {
            $current = BoardMember::findOrFail($request->id);
            $direction = $request->direction;

            if ($direction === 'up') {
                $neighbor = BoardMember::where('order_index', '<', $current->order_index)
                    ->orderBy('order_index', 'desc')
                    ->first();
            } else {
                $neighbor = BoardMember::where('order_index', '>', $current->order_index)
                    ->orderBy('order_index', 'asc')
                    ->first();
            }

            if ($neighbor) {
                $tempOrder = $current->order_index;
                $current->update(['order_index' => $neighbor->order_index]);
                $neighbor->update(['order_index' => $tempOrder]);
            }

            if ($request->wantsJson()) {
                return response()->json(['success' => true]);
            }

            return back()->with('success', 'تم تعديل ترتيب عضو مجلس الإدارة بنجاح.');
        }

        // 2. تحديث الترتيب دفعة واحدة (Batch Reorder)
        $orders = $request->input('orders', []);
        if (! empty($orders)) {
            \Illuminate\Support\Facades\DB::transaction(function () use ($orders) {
                if (array_is_list($orders)) {
                    foreach ($orders as $index => $id) {
                        BoardMember::where('id', $id)->update(['order_index' => $index + 1]);
                    }
                } else {
                    foreach ($orders as $id => $orderIndex) {
                        BoardMember::where('id', $id)->update(['order_index' => (int) $orderIndex]);
                    }
                }
            });

            if ($request->wantsJson()) {
                return response()->json(['success' => true]);
            }

            return back()->with('success', 'تم حفظ الترتيب الجديد لأعضاء مجلس الإدارة بنجاح.');
        }

        return back()->with('info', 'لم يتم إجراء أي تغيير في الترتيب.');
    }
}
