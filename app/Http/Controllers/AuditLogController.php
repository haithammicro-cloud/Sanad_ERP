<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $query = AuditLog::with('user');

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->filled('action')) {
            $query->where('action', $request->action);
        }

        if ($request->filled('route_name')) {
            $query->where('route_name', 'like', '%' . $request->route_name . '%');
        }

        if ($request->filled('auditable_type')) {
            $query->where('auditable_type', 'like', '%' . $request->auditable_type . '%');
        }

        if ($request->filled('auditable_id')) {
            $query->where('auditable_id', $request->auditable_id);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('ip_address', 'like', "%{$search}%")
                    ->orWhere('action', 'like', "%{$search}%")
                    ->orWhere('route_name', 'like', "%{$search}%")
                    ->orWhere('auditable_id', $search)
                    ->orWhere('input', 'like', "%{$search}%")
                    ->orWhere('metadata', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($uq) use ($search) {
                        $uq->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    })
                    ->orWhere(function ($mq) use ($search) {
                        $mq->where('auditable_type', 'App\\Models\\Member')
                            ->whereIn('auditable_id', function ($sub) use ($search) {
                                $sub->select('id')->from('members')
                                    ->where('national_id', 'like', "%{$search}%")
                                    ->orWhere('name', 'like', "%{$search}%")
                                    ->orWhere('employee_id', 'like', "%{$search}%");
                            });
                    });
            });
        }

        if ($request->filled('national_id')) {
            $nid = trim($request->national_id);
            $query->where(function ($q) use ($nid) {
                $q->where('input', 'like', "%{$nid}%")
                    ->orWhere('metadata', 'like', "%{$nid}%")
                    ->orWhere(function ($mq) use ($nid) {
                        $mq->where('auditable_type', 'App\\Models\\Member')
                            ->whereIn('auditable_id', function ($sub) use ($nid) {
                                $sub->select('id')->from('members')
                                    ->where('national_id', 'like', "%{$nid}%");
                            });
                    });
            });
        }

        $logs = $query->latest()->paginate(50)->appends($request->query());

        $users = \App\Models\User::select('id', 'name', 'email')->orderBy('name')->get();
        $actions = AuditLog::select('action')->distinct()->orderBy('action')->pluck('action');
        $auditableTypes = AuditLog::whereNotNull('auditable_type')->select('auditable_type')->distinct()->orderBy('auditable_type')->pluck('auditable_type');

        return view('audit-logs.index', compact('logs', 'users', 'actions', 'auditableTypes'));
    }

    /**
     * تشغيل الفحص الجنائي المالي (Verify Integrity) (AUTH-13)
     */
    public function verifyIntegrity(Request $request)
    {
        $exitCode = Artisan::call('sanad:verify-integrity');
        $output = Artisan::output();

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'run_forensic_integrity_audit',
            'route_name' => 'audit-logs.verify_integrity',
            'method' => 'POST',
            'response_status' => 200,
            'ip_address' => $request->ip(),
            'metadata' => [
                'exit_code' => $exitCode,
            ],
        ]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => 'تم تنفيذ الفحص الجنائي المالي لسلامة الدفاتر والقيود بنجاح.',
                'output' => $output,
                'exit_code' => $exitCode,
            ]);
        }

        return back()
            ->with('success', 'تم تنفيذ الفحص الجنائي المالي لسلامة الدفاتر والقيود بنجاح.')
            ->with('integrity_output', $output);
    }
}
