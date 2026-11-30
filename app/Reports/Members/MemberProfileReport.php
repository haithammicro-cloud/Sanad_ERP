<?php

namespace App\Reports\Members;

use App\Models\Member;
use App\Reports\Support\AbstractReport;
use App\Reports\Support\ColumnDef;
use App\Reports\Support\FilterField;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

class MemberProfileReport extends AbstractReport
{
    public static function key(): string
    {
        return 'members.profile';
    }

    public function module(): string
    {
        return 'members';
    }

    public function title(): string
    {
        return 'ملف العضو الشامل والموقف المالي';
    }

    public function description(): string
    {
        return 'بيان رسمي شامل ومعتمد لكافة بيانات العضو الشخصية والوظيفية، وتدرج الأجور، وملخص الاشتراكات والقروض والمزايا';
    }

    public function permission(): string
    {
        return 'reports.members.profile.view';
    }

    public function isOfficial(): bool
    {
        return true; // تقرير رسمي معتمد برقم مسلسل ورمز QR
    }

    public function view(): ?string
    {
        return 'reports.members.profile';
    }

    public function filters(): array
    {
        $defaultMember = Member::orderBy('id')->first();
        $defaultId = $defaultMember ? (string) $defaultMember->id : '1';

        return [
            FilterField::member('member_id', 'العضو المطلوب استخراج ملفه')->default($defaultId)->rules('required'),
        ];
    }

    public function columns(): array
    {
        return [
            ColumnDef::text('section', 'القسم / البيان')->width('35%'),
            ColumnDef::text('details', 'التفاصيل والمعلومات')->width('65%'),
        ];
    }

    public function query(array $filters): Builder
    {
        $memberId = $filters['member_id'] ?? null;
        return Member::query()->where('id', $memberId);
    }

    /**
     * استخراج الملف الشامل للعضو
     */
    public function getProfileData(array $filters): ?array
    {
        $memberId = $filters['member_id'] ?? null;
        if (! $memberId) {
            $first = Member::first();
            $memberId = $first?->id;
        }

        /** @var Member|null $member */
        $member = Member::with([
            'entity',
            'jobTitle',
            'departmentRef',
            'sectionRef',
            'salaries' => fn ($q) => $q->orderBy('effective_from', 'desc')->orderBy('id', 'desc'),
            'loans' => fn ($q) => $q->latest('loan_date'),
            'benefitClaims' => fn ($q) => $q->latest('settlement_date'),
            'unpaidLeaves' => fn ($q) => $q->latest('start_date'),
            'careerMovements' => fn ($q) => $q->latest('start_date'),
        ])->find($memberId);

        if (! $member) {
            return null;
        }

        // إحصائيات الاشتراكات
        $totalPaidSubs = (float) $member->subscriptions()->where('is_paid', true)->sum('subscription_amount');
        $paidMonthsCount = (int) $member->subscriptions()->where('is_paid', true)->count();
        $unpaidMonthsCount = (int) $member->subscriptions()->where('is_paid', false)->count();

        $firstSub = $member->subscriptions()->where('is_paid', true)->orderBy('year')->orderBy('month')->first();
        $lastSub = $member->subscriptions()->where('is_paid', true)->orderByDesc('year')->orderByDesc('month')->first();

        // إحصائيات القروض
        $totalLoansRequested = (float) $member->loans()->sum('requested_loan_amount');
        $totalLoansCount = (int) $member->loans()->count();

        // إحصائيات المزايا
        $claimsCount = (int) $member->benefitClaims()->count();
        $totalClaimsAmount = (float) $member->benefitClaims()->sum('calculated_amount');

        return [
            'member'            => $member,
            'totalPaidSubs'     => $totalPaidSubs,
            'paidMonthsCount'   => $paidMonthsCount,
            'unpaidMonthsCount' => $unpaidMonthsCount,
            'firstSubPeriod'    => $firstSub ? "{$firstSub->year} / {$firstSub->month}" : 'لا يوجد',
            'lastSubPeriod'     => $lastSub ? "{$lastSub->year} / {$lastSub->month}" : 'لا يوجد',
            'totalLoansCount'   => $totalLoansCount,
            'totalLoansAmount'  => $totalLoansRequested,
            'claimsCount'       => $claimsCount,
            'totalClaimsAmount' => $totalClaimsAmount,
            'currentSalary'     => $member->active_salary ?: ($member->basic_salary ?: 0.0),
            'currentRate'       => $member->deduction_percentage ?: 0.0,
        ];
    }

    public function rows(array $filters): iterable
    {
        $data = $this->getProfileData($filters);
        if (! $data) {
            return;
        }
        $m = $data['member'];

        yield ['section' => '1. الاسم الكامل', 'details' => $m->name];
        yield ['section' => '2. رقم العضوية', 'details' => $m->code ?: "M-{$m->id}"];
        yield ['section' => '3. الرقم القومي', 'details' => $m->national_id ?: 'غير مسجل'];
        yield ['section' => '4. تاريخ الميلاد والسن', 'details' => ($m->birth_date ? $m->birth_date->format('Y-m-d') : 'غير مسجل') . ($m->age ? " ({$m->age} سنة)" : '')];
        yield ['section' => '5. جهة العمل الحالية', 'details' => $m->entity?->name ?: ($m->organization ?: 'غير مسجل')];
        yield ['section' => '6. الوظيفة', 'details' => $m->jobTitle?->name ?: ($m->job_title ?: 'غير مسجل')];
        yield ['section' => '7. تاريخ التعيين', 'details' => $m->hiring_date ? $m->hiring_date->format('Y-m-d') : 'غير مسجل'];
        yield ['section' => '8. تاريخ الانضمام للصندوق', 'details' => $m->join_date ? $m->join_date->format('Y-m-d') : 'غير مسجل'];
        yield ['section' => '9. الأجر الوظيفي الحالي', 'details' => number_format($data['currentSalary'], 2) . ' ج.م'];
        yield ['section' => '10. نسبة الاستقطاع المعتمدة', 'details' => $data['currentRate'] . '%'];
        yield ['section' => '11. إجمالي الاشتراكات المسددة', 'details' => number_format($data['totalPaidSubs'], 2) . ' ج.م'];
        yield ['section' => '12. عدد شهور الاشتراك المسددة', 'details' => $data['paidMonthsCount'] . ' شهراً'];
        yield ['section' => '13. أول وآخر فترة مسددة', 'details' => "من ({$data['firstSubPeriod']}) إلى ({$data['lastSubPeriod']})"];
        yield ['section' => '14. عدد القروض المسجلة', 'details' => $data['totalLoansCount'] . ' قرض (بإجمالي ' . number_format($data['totalLoansAmount'], 2) . ' ج.م)'];
        yield ['section' => '15. المطالبات والمزايا التأمينية', 'details' => $data['claimsCount'] . ' مطالبة (بإجمالي ' . number_format($data['totalClaimsAmount'], 2) . ' ج.م)'];
    }

    public function totals(array $filters): array
    {
        $data = $this->getProfileData($filters);
        return [
            'total_paid' => $data['totalPaidSubs'] ?? 0,
        ];
    }
}
