<?php

namespace App\Reports\Members;

use App\Models\Entity;
use App\Models\Member;
use App\Reports\Support\AbstractReport;
use App\Reports\Support\ColumnDef;
use App\Reports\Support\FilterField;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class MemberDemographicsReport extends AbstractReport
{
    public static function key(): string
    {
        return 'members.demographics';
    }

    public function module(): string
    {
        return 'members';
    }

    public function title(): string
    {
        return 'توزيع الأعضاء الديموغرافي والإحصائي';
    }

    public function description(): string
    {
        return 'تحليل إحصائي شامل لتوزيع أعضاء الصندوق حسب الفئات العمرية والجهات والحالات الوظيفية والنوع';
    }

    public function permission(): string
    {
        return 'reports.members.demographics.view';
    }

    public function isOfficial(): bool
    {
        return false;
    }

    public function view(): ?string
    {
        return 'reports.members.demographics';
    }

    public function filters(): array
    {
        return [
            FilterField::date('as_of_date', 'كما في تاريخ', now()->toDateString()),
        ];
    }

    public function columns(): array
    {
        return [
            ColumnDef::text('category', 'البيان / الفئة')->width('40%'),
            ColumnDef::int('count', 'العدد')->width('30%')->total('sum'),
            ColumnDef::percent('percentage', 'النسبة المئوية')->width('30%'),
        ];
    }

    public function query(array $filters): Builder
    {
        return Member::query()->with('entity');
    }

    /**
     * إعداد مجموعات البيانات للجداول الأربعة
     */
    public function getDemographicsData(array $filters): array
    {
        $asOfDate = ! empty($filters['as_of_date']) ? Carbon::parse($filters['as_of_date']) : now();
        $totalMembers = Member::count();

        // 1. التوزيع حسب الفئة العمرية
        $ageCategories = [
            '< 30'   => ['label' => 'أقل من 30 سنة', 'count' => 0],
            '30-39'  => ['label' => 'من 30 إلى 39 سنة', 'count' => 0],
            '40-49'  => ['label' => 'من 40 إلى 49 سنة', 'count' => 0],
            '50-59'  => ['label' => 'من 50 إلى 59 سنة', 'count' => 0],
            '60+'    => ['label' => '60 سنة فأكثر', 'count' => 0],
            'unk'    => ['label' => 'تاريخ الميلاد غير مسجل', 'count' => 0],
        ];

        // 2. التوزيع حسب الحالة
        $statusCategories = [
            'active'   => ['label' => 'عضو عامل نشط', 'count' => 0],
            'retired'  => ['label' => 'متقاعد (خرج للمعاش)', 'count' => 0],
            'seconded' => ['label' => 'معار أو بإجازة بدون مرتب', 'count' => 0],
            'deceased' => ['label' => 'متوفى أثناء الخدمة', 'count' => 0],
            'resigned' => ['label' => 'مستقيل أو منتهية خدمته', 'count' => 0],
        ];

        // 3. التوزيع حسب النوع
        $genderCategories = [
            'male'    => ['label' => 'ذكور', 'count' => 0],
            'female'  => ['label' => 'إناث', 'count' => 0],
            'unknown' => ['label' => 'غير محدد', 'count' => 0],
        ];

        // 4. التوزيع حسب الجهات
        $entitiesCounts = [];

        foreach (Member::with('entity')->cursor() as $m) {
            // سن العضو
            if ($m->birth_date) {
                $age = $m->birth_date->diffInYears($asOfDate);
                if ($age < 30) {
                    $ageCategories['< 30']['count']++;
                } elseif ($age < 40) {
                    $ageCategories['30-39']['count']++;
                } elseif ($age < 50) {
                    $ageCategories['40-49']['count']++;
                } elseif ($age < 60) {
                    $ageCategories['50-59']['count']++;
                } else {
                    $ageCategories['60+']['count']++;
                }
            } else {
                $ageCategories['unk']['count']++;
            }

            // الحالة
            $status = $m->status;
            if (isset($statusCategories[$status])) {
                $statusCategories[$status]['count']++;
            } else {
                $statusCategories['active']['count']++;
            }

            // النوع
            $g = strtolower((string) $m->gender);
            if (in_array($g, ['male', 'ذكر', 'm', '1'])) {
                $genderCategories['male']['count']++;
            } elseif (in_array($g, ['female', 'أنثى', 'انثى', 'f', '2'])) {
                $genderCategories['female']['count']++;
            } else {
                $genderCategories['unknown']['count']++;
            }

            // الجهة
            $entityName = $m->entity?->name ?: ($m->organization ?: 'جهة غير مسجلة');
            if (! isset($entitiesCounts[$entityName])) {
                $entitiesCounts[$entityName] = 0;
            }
            $entitiesCounts[$entityName]++;
        }

        // حساب النسب المئوية بدقة bcmath
        $calcPct = function ($count) use ($totalMembers) {
            if ($totalMembers <= 0) return 0.0;
            return round(($count / $totalMembers) * 100, 2);
        };

        foreach ($ageCategories as $k => $item) {
            $ageCategories[$k]['percentage'] = $calcPct($item['count']);
        }
        foreach ($statusCategories as $k => $item) {
            $statusCategories[$k]['percentage'] = $calcPct($item['count']);
        }
        foreach ($genderCategories as $k => $item) {
            $genderCategories[$k]['percentage'] = $calcPct($item['count']);
        }

        arsort($entitiesCounts);
        $entitiesList = [];
        foreach ($entitiesCounts as $name => $count) {
            $entitiesList[] = [
                'name'       => $name,
                'count'      => $count,
                'percentage' => $calcPct($count),
            ];
        }

        return [
            'total'      => $totalMembers,
            'asOfDate'   => $asOfDate->format('Y-m-d'),
            'ages'       => $ageCategories,
            'statuses'   => $statusCategories,
            'genders'    => $genderCategories,
            'entities'   => $entitiesList,
        ];
    }

    public function rows(array $filters): iterable
    {
        $data = $this->getDemographicsData($filters);

        // تمثيل جدولي موحد لـ Excel و CSV
        yield ['category' => '=== التوزيع حسب الفئة العمرية ===', 'count' => '', 'percentage' => ''];
        foreach ($data['ages'] as $a) {
            yield ['category' => $a['label'], 'count' => $a['count'], 'percentage' => $a['percentage']];
        }

        yield ['category' => '=== التوزيع حسب الحالة الوظيفية ===', 'count' => '', 'percentage' => ''];
        foreach ($data['statuses'] as $s) {
            yield ['category' => $s['label'], 'count' => $s['count'], 'percentage' => $s['percentage']];
        }

        yield ['category' => '=== التوزيع حسب النوع ===', 'count' => '', 'percentage' => ''];
        foreach ($data['genders'] as $g) {
            yield ['category' => $g['label'], 'count' => $g['count'], 'percentage' => $g['percentage']];
        }

        yield ['category' => '=== التوزيع حسب جهة العمل ===', 'count' => '', 'percentage' => ''];
        foreach ($data['entities'] as $e) {
            yield ['category' => $e['name'], 'count' => $e['count'], 'percentage' => $e['percentage']];
        }
    }

    public function totals(array $filters): array
    {
        return [
            'count' => Member::count(),
        ];
    }
}
