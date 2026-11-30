<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\FundOperator;
use Illuminate\Http\Request;

class FundOperatorController extends Controller
{
    /**
     * عرض السجل التاريخي للقائمين على إدارة الصندوق
     */
    public function index(Request $request)
    {
        abort_unless(auth()->user()->can('view-fund-operators') || auth()->user()->hasRole('super_admin'), 403, 'غير مصرح لك باستعراض سجل القائمين على إدارة الصندوق.');

        $query = FundOperator::with(['member.department', 'creator']);

        // فلترة بالبحث
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('national_id', 'like', "%{$search}%")
                    ->orWhere('work_nature', 'like', "%{$search}%")
                    ->orWhere('employment_type', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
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

        // فلترة بطبيعة العمل
        if ($workNature = $request->input('work_nature')) {
            $query->where('work_nature', $workNature);
        }

        // فلترة بنوع التكليف / التعيين
        if ($employmentType = $request->input('employment_type')) {
            $query->where('employment_type', $employmentType);
        }

        // إحصائيات المؤشرات
        $counts = [
            'total' => FundOperator::count(),
            'active' => FundOperator::where('is_active', true)->count(),
            'historic' => FundOperator::where('is_active', false)->count(),
            'roles' => FundOperator::distinct('work_nature')->count('work_nature'),
        ];

        // القوائم لخيارات الفلاتر
        $workNatures = FundOperator::whereNotNull('work_nature')->distinct()->pluck('work_nature');
        $employmentTypes = FundOperator::whereNotNull('employment_type')->distinct()->pluck('employment_type');

        $operators = $query->orderBy('order_index', 'asc')
            ->orderByDesc('is_active')
            ->orderBy('id', 'asc')
            ->paginate(15)
            ->appends($request->query());

        $allOperatorsForReorder = FundOperator::orderBy('order_index', 'asc')->orderBy('id', 'asc')->get();

        return view('fund-operators.index', compact('operators', 'counts', 'workNatures', 'employmentTypes', 'allOperatorsForReorder'));
    }

    /**
     * صفحة إضافة موظف / قائم على الإدارة
     */
    public function create()
    {
        abort_unless(auth()->user()->can('manage-fund-operators') || auth()->user()->hasRole('super_admin'), 403, 'غير مصرح لك بإضافة قائم على إدارة الصندوق.');

        $defaultWorkNatures = [
            'مدير تنفيذي للصندوق',
            'مدير الشؤون المالية والحسابات',
            'مراجع حسابات داخلي',
            'محاسب أول / مسؤول القيود واليومية',
            'مسؤول شؤون الأعضاء والاشتراكات',
            'مسؤول المطالبات والمزايا التأمينية',
            'مسؤول القروض والسلف',
            'مسؤول نظم المعلومات وتكنولوجيا البيانات',
            'أمين المحفوظات والأرشيف والمستندات',
            'سكرتير تنفيذي وإداري',
        ];

        $defaultAuthorities = [
            'تسجيل وإعداد القيود اليومية وسندات الصرف والقبض',
            'مراجعة وتدقيق مستندات الصرف ومطالبات المزايا',
            'استلام وتوريد شيكات الاشتراكات الشهرية وتوريدها للبنك',
            'إدارة وتحديث بيانات الأعضاء وملفات الاشتراكات',
            'إعداد كشوف المرتبات والحسابات الختامية الشهرية',
            'إدارة النظام الإلكتروني وقواعد البيانات وحفظ النسخ الاحتياطية',
            'استخراج ومتابعة صرف شيكات القروض والمزايا التأمينية',
            'حفظ وفهرسة الأرشيف الورقي والإلكتروني للصندوق',
        ];

        $defaultEmploymentTypes = [
            'ندب كلي من الهيئة العامة للطرق والكباري',
            'ندب جزئي من الهيئة العامة للطرق والكباري',
            'تعاقد مباشر مع الصندوق',
            'إعارة رسمية',
            'تكليف إداري بأجر رمزي',
        ];

        return view('fund-operators.create', compact('defaultWorkNatures', 'defaultAuthorities', 'defaultEmploymentTypes'));
    }

    /**
     * حفظ الموظف / القائم على الإدارة
     */
    public function store(Request $request)
    {
        abort_unless(auth()->user()->can('manage-fund-operators') || auth()->user()->hasRole('super_admin'), 403, 'غير مصرح لك بإضافة قائم على إدارة الصندوق.');

        $request->validate([
            'order_index' => 'nullable|integer|min:1',
            'name' => 'required|string|max:255',
            'national_id' => 'required|string|digits:14',
            'member_id' => 'nullable|exists:members,id',
            'work_nature' => 'required|string|max:255',
            'authorities' => 'nullable|string',
            'employment_type' => 'nullable|string|max:100',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:100',
            'notes' => 'nullable|string',
        ]);

        $isActive = $request->has('is_active');
        if ($request->filled('end_date') && $request->end_date < now()->toDateString() && ! $request->has('is_active')) {
            $isActive = false;
        }

        $orderIndex = $request->filled('order_index') 
            ? (int) $request->order_index 
            : ((int) FundOperator::max('order_index')) + 1;

        FundOperator::create([
            'order_index' => $orderIndex,
            'member_id' => $request->member_id,
            'name' => trim($request->name),
            'national_id' => trim($request->national_id),
            'work_nature' => trim($request->work_nature),
            'authorities' => $request->authorities ? trim($request->authorities) : null,
            'employment_type' => $request->employment_type ? trim($request->employment_type) : 'ندب من الهيئة',
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
            'is_active' => $isActive,
            'phone' => $request->phone ? trim($request->phone) : null,
            'email' => $request->email ? trim($request->email) : null,
            'notes' => $request->notes ? trim($request->notes) : null,
            'created_by' => auth()->id(),
        ]);

        return redirect()->route('fund-operators.index')->with('success', 'تم تسجيل القائم على إدارة الصندوق بنجاح.');
    }

    /**
     * عرض تفاصيل القائم على الإدارة
     */
    public function show(FundOperator $fundOperator)
    {
        abort_unless(auth()->user()->can('view-fund-operators') || auth()->user()->hasRole('super_admin'), 403, 'غير مصرح لك باستعراض بيانات القائم على إدارة الصندوق.');

        $fundOperator->load(['member.department', 'creator']);

        return view('fund-operators.show', compact('fundOperator'));
    }

    /**
     * صفحة التعديل
     */
    public function edit(FundOperator $fundOperator)
    {
        abort_unless(auth()->user()->can('manage-fund-operators') || auth()->user()->hasRole('super_admin'), 403, 'غير مصرح لك بتعديل بيانات القائم على إدارة الصندوق.');

        $defaultWorkNatures = [
            'مدير تنفيذي للصندوق',
            'مدير الشؤون المالية والحسابات',
            'مراجع حسابات داخلي',
            'محاسب أول / مسؤول القيود واليومية',
            'مسؤول شؤون الأعضاء والاشتراكات',
            'مسؤول المطالبات والمزايا التأمينية',
            'مسؤول القروض والسلف',
            'مسؤول نظم المعلومات وتكنولوجيا البيانات',
            'أمين المحفوظات والأرشيف والمستندات',
            'سكرتير تنفيذي وإداري',
        ];

        $defaultAuthorities = [
            'تسجيل وإعداد القيود اليومية وسندات الصرف والقبض',
            'مراجعة وتدقيق مستندات الصرف ومطالبات المزايا',
            'استلام وتوريد شيكات الاشتراكات الشهرية وتوريدها للبنك',
            'إدارة وتحديث بيانات الأعضاء وملفات الاشتراكات',
            'إعداد كشوف المرتبات والحسابات الختامية الشهرية',
            'إدارة النظام الإلكتروني وقواعد البيانات وحفظ النسخ الاحتياطية',
            'استخراج ومتابعة صرف شيكات القروض والمزايا التأمينية',
            'حفظ وفهرسة الأرشيف الورقي والإلكتروني للصندوق',
        ];

        $defaultEmploymentTypes = [
            'ندب كلي من الهيئة العامة للطرق والكباري',
            'ندب جزئي من الهيئة العامة للطرق والكباري',
            'تعاقد مباشر مع الصندوق',
            'إعارة رسمية',
            'تكليف إداري بأجر رمزي',
        ];

        return view('fund-operators.edit', compact('fundOperator', 'defaultWorkNatures', 'defaultAuthorities', 'defaultEmploymentTypes'));
    }

    /**
     * تحديث بيانات القائم على الإدارة
     */
    public function update(Request $request, FundOperator $fundOperator)
    {
        abort_unless(auth()->user()->can('manage-fund-operators') || auth()->user()->hasRole('super_admin'), 403, 'غير مصرح لك بتحديث بيانات القائم على إدارة الصندوق.');

        $request->validate([
            'order_index' => 'nullable|integer|min:1',
            'name' => 'required|string|max:255',
            'national_id' => 'required|string|digits:14',
            'member_id' => 'nullable|exists:members,id',
            'work_nature' => 'required|string|max:255',
            'authorities' => 'nullable|string',
            'employment_type' => 'nullable|string|max:100',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:100',
            'notes' => 'nullable|string',
        ]);

        $isActive = $request->has('is_active');
        if ($request->filled('end_date') && $request->end_date < now()->toDateString() && ! $request->has('is_active')) {
            $isActive = false;
        }

        $updateData = [
            'member_id' => $request->member_id,
            'name' => trim($request->name),
            'national_id' => trim($request->national_id),
            'work_nature' => trim($request->work_nature),
            'authorities' => $request->authorities ? trim($request->authorities) : null,
            'employment_type' => $request->employment_type ? trim($request->employment_type) : 'ندب من الهيئة',
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
            'is_active' => $isActive,
            'phone' => $request->phone ? trim($request->phone) : null,
            'email' => $request->email ? trim($request->email) : null,
            'notes' => $request->notes ? trim($request->notes) : null,
        ];

        if ($request->filled('order_index')) {
            $updateData['order_index'] = (int) $request->order_index;
        }

        $fundOperator->update($updateData);

        return redirect()->route('fund-operators.index')->with('success', 'تم تحديث بيانات القائم على الإدارة بنجاح.');
    }

    /**
     * حذف موظف من السجل التاريخي
     */
    public function destroy(FundOperator $fundOperator)
    {
        abort_unless(auth()->user()->can('manage-fund-operators') || auth()->user()->hasRole('super_admin'), 403, 'غير مصرح لك بحذف القائمين على إدارة الصندوق.');

        $oldValues = $fundOperator->toArray();
        $fundOperator->delete();

        if (class_exists(AuditLog::class)) {
            AuditLog::create([
                'user_id' => auth()->id(),
                'action' => 'fund_operator.delete',
                'auditable_type' => FundOperator::class,
                'auditable_id' => $fundOperator->id,
                'metadata' => [
                    'name' => $fundOperator->name,
                    'work_nature' => $fundOperator->work_nature,
                    'national_id' => $fundOperator->national_id,
                    'old_values' => $oldValues,
                ],
            ]);
        }

        return redirect()->route('fund-operators.index')->with('success', 'تم حذف القيد من سجل إدارة الصندوق بنجاح.');
    }

    /**
     * طباعة السجل التاريخي للقائمين على إدارة الصندوق
     */
    public function print(Request $request)
    {
        abort_unless(auth()->user()->can('view-fund-operators') || auth()->user()->hasRole('super_admin'), 403, 'غير مصرح لك بطباعة سجل القائمين على إدارة الصندوق.');

        $query = FundOperator::with(['member.department', 'creator']);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('national_id', 'like', "%{$search}%")
                    ->orWhere('work_nature', 'like', "%{$search}%")
                    ->orWhere('employment_type', 'like', "%{$search}%");
            });
        }

        if ($status = $request->input('status')) {
            if ($status === 'active') {
                $query->where('is_active', true);
            } elseif ($status === 'historic') {
                $query->where('is_active', false);
            }
        }

        if ($workNature = $request->input('work_nature')) {
            $query->where('work_nature', $workNature);
        }

        if ($employmentType = $request->input('employment_type')) {
            $query->where('employment_type', $employmentType);
        }

        $operators = $query->orderBy('order_index', 'asc')
            ->orderByDesc('is_active')
            ->orderBy('id', 'asc')
            ->get();

        return view('fund-operators.print', compact('operators'));
    }

    /**
     * إعادة ترتيب القائمين على إدارة الصندوق
     */
    public function reorder(Request $request)
    {
        abort_unless(auth()->user()->can('manage-fund-operators') || auth()->user()->hasRole('super_admin'), 403, 'غير مصرح لك بتعديل ترتيب القائمين على إدارة الصندوق.');

        // 1. تحريك سريع للأعلى أو للأسفل (Move Up / Down)
        if ($request->filled('id') && $request->filled('direction')) {
            $current = FundOperator::findOrFail($request->id);
            $direction = $request->direction;

            if ($direction === 'up') {
                $neighbor = FundOperator::where('order_index', '<', $current->order_index)
                    ->orderBy('order_index', 'desc')
                    ->first();
            } else {
                $neighbor = FundOperator::where('order_index', '>', $current->order_index)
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

            return back()->with('success', 'تم تعديل ترتيب الموظف / المسؤول بنجاح.');
        }

        // 2. تحديث الترتيب دفعة واحدة (Batch Reorder)
        $orders = $request->input('orders', []);
        if (! empty($orders)) {
            \Illuminate\Support\Facades\DB::transaction(function () use ($orders) {
                if (array_is_list($orders)) {
                    foreach ($orders as $index => $id) {
                        FundOperator::where('id', $id)->update(['order_index' => $index + 1]);
                    }
                } else {
                    foreach ($orders as $id => $orderIndex) {
                        FundOperator::where('id', $id)->update(['order_index' => (int) $orderIndex]);
                    }
                }
            });

            if ($request->wantsJson()) {
                return response()->json(['success' => true]);
            }

            return back()->with('success', 'تم حفظ الترتيب الجديد للقائمين على إدارة الصندوق بنجاح.');
        }

        return back()->with('info', 'لم يتم إجراء أي تغيير في الترتيب.');
    }
}
