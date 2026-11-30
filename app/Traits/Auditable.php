<?php

namespace App\Traits;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;

trait Auditable
{
    protected $auditOldValues = [];

    protected $auditNewValues = [];

    public static function bootAuditable()
    {
        static::created(function ($model) {
            $model->auditNewValues = $model->getAttributes();
            $model->logAudit('created');
        });

        // 1. الفخ الأول: التقاط القيم القديمة "قبل" أن يتم حفظها في قاعدة البيانات
        static::updating(function ($model) {
            $model->auditOldValues = [];
            foreach ($model->getDirty() as $key => $value) {
                if ($key !== 'updated_at') {
                    $model->auditOldValues[$key] = $model->getOriginal($key);
                }
            }
        });

        // 2. الفخ الثاني: التقاط القيم الجديدة "بعد" نجاح عملية الحفظ
        static::updated(function ($model) {
            $model->auditNewValues = [];
            foreach ($model->getDirty() as $key => $value) {
                if ($key !== 'updated_at') {
                    $model->auditNewValues[$key] = $value;
                }
            }

            // معالجة احتياطية لضمان عدم ضياع التعديلات
            if (empty($model->auditNewValues)) {
                foreach ($model->getChanges() as $key => $value) {
                    if ($key !== 'updated_at') {
                        $model->auditNewValues[$key] = $value;
                        if (! isset($model->auditOldValues[$key])) {
                            $model->auditOldValues[$key] = $model->getOriginal($key);
                        }
                    }
                }
            }

            if (! empty($model->auditNewValues)) {
                $model->logAudit('updated');
            }
        });

        static::deleted(function ($model) {
            $model->auditOldValues = $model->getAttributes();
            $model->logAudit('deleted');
        });
    }

    protected function logAudit($action)
    {
        $sensitiveFields = [
            'password',
            'password_confirmation',
            'current_password',
            '_token',
            '_method',
            'national_id',
            'emergency_pin',
            'pin',
        ];

        $oldValues = $this->auditOldValues ?? [];
        $newValues = $this->auditNewValues ?? [];

        foreach ($sensitiveFields as $field) {
            if (is_array($oldValues) && array_key_exists($field, $oldValues)) {
                $oldValues[$field] = '***REDACTED***';
            }
            if (is_array($newValues) && array_key_exists($field, $newValues)) {
                $newValues[$field] = '***REDACTED***';
            }
        }

        AuditLog::create([
            'user_id' => Auth::id(), // سيسجل null إذا كان آلياً
            'action' => $action,
            'route_name' => null,
            'method' => request()->method(),
            'response_status' => 200,
            'ip_address' => request()->ip(),
            'auditable_type' => get_class($this),
            'auditable_id' => $this->id ?? 0,
            'input' => request()->except($sensitiveFields),
            'metadata' => [
                'old_values' => $oldValues,
                'new_values' => $newValues,
            ],
        ]);
    }
}
