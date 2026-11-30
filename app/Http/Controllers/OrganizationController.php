<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Entity;
use App\Models\JobTitle;
use App\Models\Section;
use Illuminate\Http\Request;

class OrganizationController extends Controller
{
    // عرض شاشة إدارة الهيكل بجميع تبويباته
    public function index()
    {
        abort_unless(auth()->user()->can('settings.view') || auth()->user()->hasRole('super_admin'), 403, 'غير مصرح لك باستعراض الهيكل التنظيمي.');

        $entities = Entity::withCount(['members', 'departments'])->orderBy('type')->orderBy('name')->get();
        $departments = Department::with('entity')->withCount('members')->orderBy('entity_id')->orderBy('name')->get();
        $sections = Section::withCount('members')->orderBy('name')->get();
        $jobTitles = JobTitle::withCount('members')->orderBy('name')->get();

        return view('settings.organization', compact('entities', 'departments', 'sections', 'jobTitles'));
    }

    // إضافة بند جديد لأي تصنيف
    public function store(Request $request)
    {
        abort_unless(
            auth()->user()->can('settings.organization.manage') ||
            auth()->user()->can('settings.rules.manage') ||
            auth()->user()->hasRole('super_admin'),
            403,
            'غير مصرح لك بإدارة الهيكل التنظيمي.'
        );

        $request->validate([
            'type' => 'required|in:entity,department,section,job_title',
            'name' => 'required|string|max:150',
            'entity_type' => 'required_if:type,entity|nullable|in:internal,external',
            'entity_id' => 'required_if:type,department|nullable|exists:entities,id',
        ], [
            'name.required' => 'يرجى كتابة المسمى المطلوب إضافته.',
            'entity_type.required_if' => 'يرجى تحديد تصنيف الجهة (داخلية / خارجية).',
            'entity_id.required_if' => 'يرجى تحديد الجهة التابعة لها هذه الإدارة.',
            'entity_id.exists' => 'الجهة التابعة المحددة غير صالحة.',
        ]);

        $name = trim($request->name);

        switch ($request->type) {
            case 'entity':
                Entity::firstOrCreate(
                    ['name' => $name],
                    ['type' => $request->entity_type ?? 'internal']
                );
                break;
            case 'department':
                Department::firstOrCreate(
                    ['name' => $name, 'entity_id' => $request->entity_id]
                );
                break;
            case 'section':
                Section::firstOrCreate(['name' => $name]);
                break;
            case 'job_title':
                JobTitle::firstOrCreate(['name' => $name]);
                break;
        }

        return back()->with('success', 'تمت إضافة البند بنجاح إلى القائمة المعتمدة.');
    }

    /**
     * تحديث بيانات بند في الهيكل التنظيمي (الجهة، الإدارة، القسم، المسمى الوظيفي)
     */
    public function update(Request $request, $type, $id)
    {
        abort_unless(
            auth()->user()->can('settings.organization.manage') ||
            auth()->user()->can('settings.rules.manage') ||
            auth()->user()->hasRole('super_admin'),
            403,
            'غير مصرح لك بتعديل بنود الهيكل التنظيمي.'
        );

        $request->validate([
            'name' => 'required|string|max:150',
            'entity_type' => 'nullable|in:internal,external',
            'entity_id' => 'nullable|exists:entities,id',
        ], [
            'name.required' => 'يرجى إدخال المسمى المعتمد.',
            'entity_id.exists' => 'الجهة المحددة غير صالحة.',
        ]);

        $model = match ($type) {
            'entity' => Entity::findOrFail($id),
            'department' => Department::findOrFail($id),
            'section' => Section::findOrFail($id),
            'job_title' => JobTitle::findOrFail($id),
            default => abort(404),
        };

        $name = trim($request->name);
        $oldValues = $model->toArray();

        if ($type === 'entity') {
            $newType = $request->entity_type ?? $model->type;
            $model->update([
                'name' => $name,
                'type' => $newType,
            ]);
            // مزامنة الاسم النصي للجهة بسجلات الأعضاء المرتبطين
            \App\Models\Member::where('entity_id', $model->id)->update([
                'organization' => $name,
            ]);
        } elseif ($type === 'department') {
            $newEntityId = $request->filled('entity_id') ? (int) $request->entity_id : $model->entity_id;
            $model->update([
                'name' => $name,
                'entity_id' => $newEntityId,
            ]);
            // مزامنة الاسم النصي للإدارة والجهة التابعة لها بسجلات الأعضاء المرتبطين
            \App\Models\Member::where('department_id', $model->id)->update([
                'department' => $name,
                'entity_id' => $newEntityId,
            ]);
        } elseif ($type === 'section') {
            $model->update(['name' => $name]);
            // مزامنة الاسم النصي للقسم بسجلات الأعضاء المرتبطين
            \App\Models\Member::where('section_id', $model->id)->update([
                'section' => $name,
            ]);
        } elseif ($type === 'job_title') {
            $model->update(['name' => $name]);
            // مزامنة الاسم النصي للمسمى الوظيفي بسجلات الأعضاء المرتبطين
            \App\Models\Member::where('job_title_id', $model->id)->update([
                'job_title' => $name,
            ]);
        }

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'update_organization_node',
            'ip_address' => $request->ip(),
            'old_values' => json_encode($oldValues, JSON_UNESCAPED_UNICODE),
            'new_values' => json_encode($model->fresh()->toArray(), JSON_UNESCAPED_UNICODE),
        ]);

        return back()->with('success', "تم تحديث بيانات [{$model->name}] بنجاح.");
    }

    // حذف بند من القوائم
    public function destroy(Request $request, $type, $id)
    {
        abort_unless(
            auth()->user()->can('settings.organization.manage') ||
            auth()->user()->can('settings.rules.manage') ||
            auth()->user()->hasRole('super_admin'),
            403,
            'غير مصرح لك بحذف بنود الهيكل التنظيمي.'
        );

        $model = match ($type) {
            'entity' => Entity::findOrFail($id),
            'department' => Department::findOrFail($id),
            'section' => Section::findOrFail($id),
            'job_title' => JobTitle::findOrFail($id),
            default => abort(404),
        };

        if ($type === 'entity' && $model->departments()->exists()) {
            return back()->withErrors(['error' => 'لا يمكن حذف هذه الجهة لوجود إدارات مسجلة ومرتبطة بها حالياً.']);
        }

        if ($model->members()->exists()) {
            return back()->withErrors(['error' => 'لا يمكن حذف هذا البند لوجود أعضاء مسجلين ومرتبطين به حالياً.']);
        }

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'delete_organization_node',
            'ip_address' => $request->ip(),
            'old_values' => json_encode(['type' => $type, 'id' => $id, 'name' => $model->name], JSON_UNESCAPED_UNICODE),
            'new_values' => null,
        ]);

        $model->delete();

        return back()->with('success', 'تم حذف البند بنجاح من القوائم.');
    }

    /**
     * حذف جماعي للبنود غير المرتبطة بأعضاء دفعة واحدة
     */
    public function bulkDestroy(Request $request, $type)
    {
        abort_unless(
            auth()->user()->can('settings.organization.manage') ||
            auth()->user()->can('settings.rules.manage') ||
            auth()->user()->hasRole('super_admin'),
            403,
            'غير مصرح لك بحذف بنود الهيكل التنظيمي.'
        );

        $request->validate([
            'ids' => 'nullable|array',
            'ids.*' => 'integer',
            'all_unused' => 'nullable|boolean',
        ]);

        $query = match ($type) {
            'entity' => Entity::whereDoesntHave('members')->whereDoesntHave('departments'),
            'department' => Department::whereDoesntHave('members'),
            'section' => Section::whereDoesntHave('members'),
            'job_title' => JobTitle::whereDoesntHave('members'),
            default => abort(404),
        };

        if ($request->boolean('all_unused')) {
            $itemsToDelete = $query->get();
        } elseif (!empty($request->ids)) {
            $itemsToDelete = $query->whereIn('id', $request->ids)->get();
        } else {
            return back()->withErrors(['error' => 'يرجى تحديد بند واحد على الأقل للحذف.']);
        }

        $count = $itemsToDelete->count();

        if ($count === 0) {
            return back()->with('info', 'لا توجد بنود قابلة للحذف (قد تكون مرتبطة بأعضاء مسجلين أو بإدارات تابعة).');
        }

        $deletedNames = $itemsToDelete->pluck('name')->take(25)->toArray();

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'bulk_delete_organization_nodes',
            'ip_address' => $request->ip(),
            'old_values' => json_encode([
                'type' => $type,
                'count' => $count,
                'sample_names' => $deletedNames,
            ], JSON_UNESCAPED_UNICODE),
            'new_values' => null,
        ]);

        $ids = $itemsToDelete->pluck('id')->toArray();
        match ($type) {
            'entity' => Entity::whereIn('id', $ids)->delete(),
            'department' => Department::whereIn('id', $ids)->delete(),
            'section' => Section::whereIn('id', $ids)->delete(),
            'job_title' => JobTitle::whereIn('id', $ids)->delete(),
        };

        return back()->with('success', "تم حذف {$count} بند بنجاح من القوائم.");
    }

    /**
     * تنزيل قالب إكسيل مؤسسي لاستيراد وتحديث الهيكل التنظيمي
     */
    public function downloadTemplate(\App\Services\OrganizationImportService $service): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        abort_unless(
            auth()->user()->can('settings.view') || auth()->user()->hasRole('super_admin'),
            403,
            'غير مصرح لك بتنزيل قوالب الهيكل التنظيمي.'
        );

        $spreadsheet = $service->generateTemplate();
        $filename = 'sanad_template_organization_' . date('Ymd') . '.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * استيراد ملف الإكسيل وبناء الهيكل التنظيمي وربطه بالأعضاء
     */
    public function import(Request $request, \App\Services\OrganizationImportService $service)
    {
        abort_unless(
            auth()->user()->can('settings.organization.manage') ||
            auth()->user()->can('settings.rules.manage') ||
            auth()->user()->hasRole('super_admin'),
            403,
            'غير مصرح لك باستيراد الهيكل التنظيمي.'
        );

        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:20480'],
            'link_members' => ['nullable', 'boolean'],
        ]);

        try {
            $linkMembers = $request->boolean('link_members', true);
            $stats = $service->import($request->file('file'), $linkMembers, auth()->id() ?: 1);

            $msg = "تم استيراد ومعالجة الهيكل التنظيمي بنجاح (إجمالي السطور: {$stats['total_rows']}). "
                . "تمت إضافة: {$stats['entities_created']} جهة جديدة، "
                . "{$stats['departments_created']} إدارة جديدة، "
                . "{$stats['sections_created']} قسم جديد، "
                . "{$stats['job_titles_created']} مسمى وظيفي جديد. "
                . ($linkMembers ? "وتم تحديث ربط {$stats['members_linked']} عضواً بالهيكل الجديد تلقائياً." : '');

            return back()->with('success', $msg);
        } catch (\Throwable $e) {
            return back()->withErrors(['error' => 'تعذر استيراد ملف الهيكل التنظيمي: ' . $e->getMessage()]);
        }
    }
}
