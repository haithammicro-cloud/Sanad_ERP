<?php

namespace App\Reports\Members;

use App\Models\Entity;
use App\Models\Member;
use App\Reports\Support\AbstractReport;
use App\Reports\Support\ColumnDef;
use App\Reports\Support\FilterField;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

class MemberRosterReport extends AbstractReport
{
    public static function key(): string
    {
        return 'members.roster';
    }

    public function module(): string
    {
        return 'members';
    }

    public function title(): string
    {
        return 'كشف الأعضاء وسجلات الخدمة';
    }

    public function description(): string
    {
        return 'بيان تفصيلي بأعضاء الصندوق وسجلات التعيين وتدرج الخدمة والجهات التابعين لها';
    }

    public function permission(): string
    {
        return 'reports.members.roster.view';
    }

    public function isOfficial(): bool
    {
        return false;
    }

    public function isHeavy(): bool
    {
        return true;
    }

    public function filters(): array
    {
        $entitiesList = ['' => 'كافة الجهات'];
        try {
            $entities = Entity::orderBy('name')->pluck('name', 'id')->toArray();
            $entitiesList = $entitiesList + $entities;
        } catch (\Throwable $e) {
            // في حال عدم جاهزية قاعدة البيانات أثناء التهيئة
        }

        return [
            FilterField::select('status', 'حالة العضوية', [
                ''         => 'كافة الحالات',
                'active'   => 'عضو عامل نشط',
                'retired'  => 'متقاعد (خرج للمعاش)',
                'seconded' => 'معار أو بإجازة بدون مرتب',
                'deceased' => 'متوفى أثناء الخدمة',
                'resigned' => 'مستقيل أو منتهية خدمته',
            ]),
            FilterField::select('entity_id', 'جهة العمل', $entitiesList),
            FilterField::date('hiring_from', 'تاريخ التعيين من'),
            FilterField::date('hiring_to', 'تاريخ التعيين إلى'),
            FilterField::select('gender', 'النوع / الجنس', [
                ''       => 'الكل',
                'male'   => 'ذكور',
                'female' => 'إناث',
            ]),
        ];
    }

    public function columns(): array
    {
        return [
            ColumnDef::text('code', 'رقم العضوية')->width('10%'),
            ColumnDef::text('name', 'اسم العضو')->width('22%'),
            ColumnDef::text('national_id', 'الرقم القومي')->width('14%'),
            ColumnDef::text('birth_and_age', 'الميلاد / السن')->width('12%'),
            ColumnDef::text('entity_name', 'جهة العمل')->width('15%'),
            ColumnDef::text('job_title', 'الوظيفة')->width('13%'),
            ColumnDef::date('hiring_date', 'تاريخ التعيين')->width('10%'),
            ColumnDef::status('status_label', 'الحالة')->width('10%'),
        ];
    }

    public function query(array $filters): Builder
    {
        $query = Member::query()->with(['entity', 'jobTitle', 'subscriptionEnrollment']);

        if (! empty($filters['entity_id'])) {
            $query->where('entity_id', $filters['entity_id']);
        }

        if (! empty($filters['gender'])) {
            $query->where('gender', $filters['gender']);
        }

        if (! empty($filters['hiring_from'])) {
            $query->whereDate('hiring_date', '>=', $filters['hiring_from']);
        }

        if (! empty($filters['hiring_to'])) {
            $query->whereDate('hiring_date', '<=', $filters['hiring_to']);
        }

        if (! empty($filters['status'])) {
            $status = $filters['status'];
            if ($status === 'seconded') {
                $query->where('is_seconded', true);
            } elseif ($status === 'retired') {
                $query->where(function ($q) {
                    $q->whereNotNull('retirement_date')->whereDate('retirement_date', '<=', now());
                });
            } elseif ($status === 'active') {
                $query->where('is_seconded', false)
                    ->where(function ($q) {
                        $q->whereNull('retirement_date')->orWhereDate('retirement_date', '>', now());
                    });
            }
        }

        return $query->orderBy('code')->orderBy('id');
    }

    public function rows(array $filters): iterable
    {
        foreach ($this->query($filters)->cursor() as $member) {
            $birth = $member->birth_date ? $member->birth_date->format('Y-m-d') : 'غير مسجل';
            $age = $member->age > 0 ? " ({$member->age} سنة)" : '';

            yield [
                'code'          => $member->code ?: ($member->id ? "M-{$member->id}" : 'غير مسجل'),
                'name'          => $member->name,
                'national_id'   => $member->national_id ?: 'غير مسجل',
                'birth_and_age' => $birth . $age,
                'entity_name'   => $member->entity?->name ?: ($member->organization ?: 'غير مسجل'),
                'job_title'     => $member->jobTitle?->name ?: ($member->job_title ?: 'غير مسجل'),
                'hiring_date'   => $member->hiring_date ? $member->hiring_date->format('Y-m-d') : 'غير مسجل',
                'status_label'  => $member->status_name,
            ];
        }
    }

    public function totals(array $filters): array
    {
        return [
            'total_count' => $this->query($filters)->count(),
        ];
    }
}
