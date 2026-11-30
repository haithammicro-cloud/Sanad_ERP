<?php

namespace App\Http\Middleware;

use App\Models\AuditLog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuditHttpActivity
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    /**
     * الحقول الحساسة المحظور تخزينها كنص خام في سجل تدقيق طلبات HTTP (AUDIT-01)
     */
    protected array $blacklistedFields = [
        '_token',
        '_method',
        'password',
        'password_confirmation',
        'current_password',
        'national_id',
        'basic_salary',
        'base_salary',
        'salary',
        'total_salary',
        'variable_salary',
        'total_amount',
        'emergency_pin',
        'pin',
        'serial_key',
        'license_key',
        'license',
        'api_key',
        'secret',
        'token',
        'documents',
        'file',
        'files',
        'attachment',
        'attachments',
    ];

    /**
     * تنقية متكررة لكافة الحقول والبيانات الحساسة على أي مستوى من العمق (AUD-01)
     */
    protected function sanitizeInput(mixed $data): mixed
    {
        if (! is_array($data)) {
            return $data;
        }

        $sanitized = [];
        $sensitivePatterns = [
            'password',
            'national_id',
            'salary',
            'emergency_pin',
            'serial_key',
            'license_key',
        ];

        foreach ($data as $key => $value) {
            $keyStr = strtolower((string) $key);

            if ($keyStr === '_token' || $keyStr === '_method') {
                continue;
            }

            if (in_array($keyStr, $this->blacklistedFields, true)) {
                continue;
            }

            $isSensitive = false;
            foreach ($sensitivePatterns as $pattern) {
                if (str_contains($keyStr, $pattern)) {
                    $isSensitive = true;
                    break;
                }
            }

            if ($isSensitive) {
                continue;
            }

            if (is_array($value)) {
                $sanitized[$key] = $this->sanitizeInput($value);
            } else {
                $sanitized[$key] = $value;
            }
        }

        return $sanitized;
    }

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // استبعاد مسارات أدوات التطوير والتشخيص الفني من سجل التدقيق الجنائي المالي
        $routeName = (string) $request->route()?->getName();
        $path = $request->path();
        if (
            str_starts_with($routeName, 'boost.') ||
            str_starts_with($path, '_boost') ||
            str_starts_with($path, '_ignition')
        ) {
            return $response;
        }

        if ($response->getStatusCode() === 403 || in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            $filteredInput = $this->sanitizeInput($request->all());

            $actionPrefix = $response->getStatusCode() === 403 ? 'unauthorized_attempt: ' : '';
            $routeName = $request->route()?->getName();
            $routeOrPath = $routeName ?: $request->path();

            // استنتاج النموذج ومعرفه من معلمات المسار إن وجدت
            $auditableType = null;
            $auditableId = null;
            if ($request->route()) {
                foreach ($request->route()->parameters() as $param) {
                    if ($param instanceof \Illuminate\Database\Eloquent\Model) {
                        $auditableType = get_class($param);
                        $auditableId = $param->getKey();
                        break;
                    } elseif (is_numeric($param)) {
                        $auditableId = (int) $param;
                    }
                }
            }

            // إذا كانت المدخلات فارغة (مثل طلب DELETE)، تضمين معلمات المسار
            if (empty($filteredInput) && $request->route() && ! empty($request->route()->parameters())) {
                $filteredInput = collect($request->route()->parameters())->map(function ($val) {
                    return $val instanceof \Illuminate\Database\Eloquent\Model ? $val->getKey() : $val;
                })->toArray();
            }

            AuditLog::create([
                'user_id' => $request->user()?->id,
                'action' => $actionPrefix.strtolower($request->method()).' '.$routeOrPath,
                'route_name' => $routeName,
                'method' => $request->method(),
                'response_status' => $response->getStatusCode(),
                'ip_address' => $request->ip(),
                'auditable_type' => $auditableType,
                'auditable_id' => $auditableId,
                'input' => $filteredInput,
                'metadata' => [
                    'url' => $request->fullUrl(),
                    'status' => $response->getStatusCode(),
                    'route' => $routeName,
                ],
            ]);
        }

        return $response;
    }
}
