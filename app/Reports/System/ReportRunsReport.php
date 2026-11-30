<?php

namespace App\Reports\System;

use App\Models\ReportRun;
use App\Reports\Support\AbstractReport;
use App\Reports\Support\ColumnDef;
use App\Reports\Support\FilterField;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

/**
 * تقرير سجل تشغيل وتصدير التقارير (Audit Trail للتقارير)
 */
class ReportRunsReport extends AbstractReport
{
    public static function key(): string
    {
        return 'system.report_runs';
    }

    public function module(): string
    {
        return 'system';
    }

    public function title(): string
    {
        return 'سجل تشغيل وتصدير التقارير';
    }

    public function description(): string
    {
        return 'سجل التدقيق الشامل لعمليات استخراج وتصدير وطباعة التقارير الإدارية والمالية بالصندوق';
    }

    public function permission(): string
    {
        return 'reports.system.report_runs.view';
    }

    public function isOfficial(): bool
    {
        return true; // تقرير رسمي برقم مسلسل معتمد ورمز QR
    }

    public function filters(): array
    {
        return [
            FilterField::date('from_date', 'من تاريخ'),
            FilterField::date('to_date', 'إلى تاريخ'),
            FilterField::select('run_format', 'صيغة التصدير', [
                ''     => 'كافة الصيغ',
                'pdf'  => 'وثيقة PDF',
                'xlsx' => 'جداول Excel',
                'csv'  => 'ملف CSV',
                'html' => 'معاينة شاشة',
            ]),
            FilterField::select('status', 'حالة العملية', [
                ''       => 'كافة الحالات',
                'done'   => 'مكتمل بنجاح',
                'failed' => 'فشل الاستخراج',
            ]),
        ];
    }

    public function columns(): array
    {
        return [
            ColumnDef::int('id', 'م')->width('5%'),
            ColumnDef::text('serial_no', 'الرقم المسلسل الرسمي')->width('16%'),
            ColumnDef::text('report_key', 'معرف التقرير')->width('16%'),
            ColumnDef::text('user_name', 'المستخدم المسؤول')->width('16%'),
            ColumnDef::status('format', 'الصيغة')->width('8%'),
            ColumnDef::int('rows_count', 'عدد الصفوف')->width('10%')->total('sum'),
            ColumnDef::int('duration_ms', 'المدة (ms)')->width('10%'),
            ColumnDef::status('status_label', 'الحالة')->width('9%'),
            ColumnDef::date('created_at', 'تاريخ التشغيل')->width('12%'),
        ];
    }

    public function query(array $filters): Builder
    {
        $query = ReportRun::query()->with('user')->latest('id');

        if (! empty($filters['from_date'])) {
            $query->whereDate('created_at', '>=', $filters['from_date']);
        }

        if (! empty($filters['to_date'])) {
            $query->whereDate('created_at', '<=', $filters['to_date']);
        }

        if (! empty($filters['run_format'])) {
            $query->where('format', $filters['run_format']);
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return $query;
    }

    public function rows(array $filters): iterable
    {
        $statusLabels = [
            'done'    => 'مكتمل بنجاح',
            'failed'  => 'فشل',
            'running' => 'قيد التشغيل',
            'queued'  => 'في الانتظار',
        ];

        return $this->query($filters)->cursor()->map(function (ReportRun $run) use ($statusLabels) {
            return [
                'id'           => $run->id,
                'serial_no'    => $run->serial_no ?? 'غير رسمي',
                'report_key'   => $run->report_key,
                'user_name'    => $run->user?->name ?? 'مدير النظام',
                'format'       => strtoupper($run->format),
                'rows_count'   => $run->rows_count ?? 0,
                'duration_ms'  => $run->duration_ms ?? 0,
                'status_label' => $statusLabels[$run->status] ?? $run->status,
                'created_at'   => $run->created_at?->format('Y-m-d H:i') ?? '-',
            ];
        });
    }
}
