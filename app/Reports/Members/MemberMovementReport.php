<?php

namespace App\Reports\Members;

use App\Models\BenefitClaim;
use App\Models\Member;
use App\Models\MemberCareerMovement;
use App\Reports\Support\AbstractReport;
use App\Reports\Support\ColumnDef;
use App\Reports\Support\FilterField;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

class MemberMovementReport extends AbstractReport
{
    public static function key(): string
    {
        return 'members.movement';
    }

    public function module(): string
    {
        return 'members';
    }

    public function title(): string
    {
        return 'حركة العضوية وسجلات التغيير';
    }

    public function description(): string
    {
        return 'رصد حركات الانضمام والتعيين الجديد، وتغييرات الحالة، والإعارات، وإنهاء الخدمة والتقاعد خلال فترة زمنية';
    }

    public function permission(): string
    {
        return 'reports.members.movement.view';
    }

    public function isOfficial(): bool
    {
        return false;
    }

    public function filters(): array
    {
        return [
            FilterField::date('from_date', 'من تاريخ', now()->startOfYear()->toDateString()),
            FilterField::date('to_date', 'إلى تاريخ', now()->toDateString()),
            FilterField::select('movement_type', 'نوع الحركة', [
                ''            => 'كافة الحركات',
                'join'        => 'انضمام / تعيين جديد',
                'retirement'  => 'بلوغ سن التقاعد (معاش)',
                'career'      => 'ندب / إعارة / نقل جهة',
                'resignation' => 'استقالة / إنهاء خدمة',
                'death'       => 'وفاة أثناء الخدمة',
            ]),
        ];
    }

    public function columns(): array
    {
        return [
            ColumnDef::text('member_code', 'رقم العضوية')->width('12%'),
            ColumnDef::text('member_name', 'اسم العضو')->width('24%'),
            ColumnDef::status('movement_type_label', 'نوع الحركة')->width('18%'),
            ColumnDef::date('movement_date', 'تاريخ الحركة')->width('14%'),
            ColumnDef::text('details', 'البيان والتفاصيل الإدارية')->width('32%'),
        ];
    }

    public function query(array $filters): Builder
    {
        // Query base model for Eloquent compatibility
        return Member::query();
    }

    public function rows(array $filters): iterable
    {
        $fromDate = ! empty($filters['from_date']) ? Carbon::parse($filters['from_date'])->startOfDay() : null;
        $toDate = ! empty($filters['to_date']) ? Carbon::parse($filters['to_date'])->endOfDay() : null;
        $typeFilter = $filters['movement_type'] ?? '';

        $movements = collect();

        // 1. حركات الانضمام الجديد (join_date أو hiring_date)
        if (empty($typeFilter) || $typeFilter === 'join') {
            $joinQuery = Member::query()->whereNotNull('join_date');
            if ($fromDate) $joinQuery->whereDate('join_date', '>=', $fromDate);
            if ($toDate) $joinQuery->whereDate('join_date', '<=', $toDate);

            foreach ($joinQuery->cursor() as $m) {
                $movements->push([
                    'member_code'         => $m->code ?: "M-{$m->id}",
                    'member_name'         => $m->name,
                    'movement_type_label' => 'انضمام عضوية جديد',
                    'movement_date'       => $m->join_date ? $m->join_date->format('Y-m-d') : '',
                    'details'             => 'انضمام للصندوق - جهة: ' . ($m->organization ?: 'غير مسجل'),
                    'timestamp'           => $m->join_date ? $m->join_date->timestamp : 0,
                ]);
            }
        }

        // 2. حركات الندب والإعارة والنقل (member_career_movements)
        if (empty($typeFilter) || $typeFilter === 'career') {
            $careerQuery = MemberCareerMovement::with(['member', 'fromEntity', 'toEntity']);
            if ($fromDate) $careerQuery->whereDate('start_date', '>=', $fromDate);
            if ($toDate) $careerQuery->whereDate('start_date', '<=', $toDate);

            foreach ($careerQuery->cursor() as $c) {
                if (! $c->member) continue;
                $from = $c->fromEntity?->name ?: 'جهة سابقة';
                $to = $c->toEntity?->name ?: ($c->destination_entity ?: 'جهة منقول إليها');
                $movements->push([
                    'member_code'         => $c->member->code ?: "M-{$c->member->id}",
                    'member_name'         => $c->member->name,
                    'movement_type_label' => $c->movement_type ?: 'حركة وظيفية',
                    'movement_date'       => $c->start_date ? Carbon::parse($c->start_date)->format('Y-m-d') : '',
                    'details'             => "من: {$from} إلى: {$to}" . ($c->notes ? " ({$c->notes})" : ''),
                    'timestamp'           => $c->start_date ? Carbon::parse($c->start_date)->timestamp : 0,
                ]);
            }
        }

        // 3. حركات التقاعد وبلوغ السن والمزايا التأمينية (benefit_claims & retirement_date)
        if (empty($typeFilter) || in_array($typeFilter, ['retirement', 'resignation', 'death'])) {
            $claimsQuery = BenefitClaim::with('member');
            if ($fromDate) $claimsQuery->whereDate('settlement_date', '>=', $fromDate);
            if ($toDate) $claimsQuery->whereDate('settlement_date', '<=', $toDate);

            foreach ($claimsQuery->cursor() as $b) {
                if (! $b->member) continue;

                $claimType = $b->claim_type ?: $b->case_type;
                $label = 'صرف ميزة تأمينية';
                $matched = false;

                if (in_array($claimType, ['retirement', 'early_retirement', 'معاش', 'تقاعد'])) {
                    $label = 'بلوغ سن التقاعد';
                    if (empty($typeFilter) || $typeFilter === 'retirement') $matched = true;
                } elseif (in_array($claimType, ['death', 'وفاة'])) {
                    $label = 'وفاة أثناء الخدمة';
                    if (empty($typeFilter) || $typeFilter === 'death') $matched = true;
                } elseif (in_array($claimType, ['resignation', 'استقالة', 'خروج مبكر'])) {
                    $label = 'استقالة وإنهاء خدمة';
                    if (empty($typeFilter) || $typeFilter === 'resignation') $matched = true;
                } elseif (empty($typeFilter)) {
                    $matched = true;
                }

                if ($matched) {
                    $movements->push([
                        'member_code'         => $b->member->code ?: "M-{$b->member->id}",
                        'member_name'         => $b->member->name,
                        'movement_type_label' => $label,
                        'movement_date'       => $b->settlement_date ? Carbon::parse($b->settlement_date)->format('Y-m-d') : '',
                        'details'             => "تسوية ميزة تأمينية - مبلغ: " . number_format((float) $b->calculated_amount, 2) . " ج.م",
                        'timestamp'           => $b->settlement_date ? Carbon::parse($b->settlement_date)->timestamp : 0,
                    ]);
                }
            }
        }

        // الترتيب الزمني التنازلي للحركات
        $sorted = $movements->sortByDesc('timestamp');

        foreach ($sorted as $row) {
            unset($row['timestamp']);
            yield $row;
        }
    }

    public function totals(array $filters): array
    {
        $count = 0;
        foreach ($this->rows($filters) as $r) {
            $count++;
        }
        return ['count' => $count];
    }
}
