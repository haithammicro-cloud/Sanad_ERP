<?php

namespace App\Services;

use App\Enums\ClaimStatus;
use App\Models\AuditLog;
use App\Models\BenefitClaim;
use App\Models\BenefitType;
use App\Models\JournalEntryLine;
use App\Models\MonthlySubscription;
use App\Models\User;
use Carbon\Carbon;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * محرك اعتماد مطالبات المزايا التأمينية (الفردية والجماعية عبر المذكرات).
 * يضمن تطبيق شروط اللائحة (قرار 548 لسنة 1994)، وموافقة اللجنة، ومبدأ Maker-Checker،
 * وفحص الحد الأدنى للموارد السنوية (المادة 5) داخل قفل تشاؤمي.
 */
class BenefitClaimApprovalService
{
    /**
     * اعتماد مطالبة ميزة تأمينية واحدة داخل معاملة ذرية.
     *
     * @throws DomainException
     */
    public function approveClaim(
        BenefitClaim $claim,
        Request $request,
        User $approver,
        bool $allowCommitteeInRequest = true
    ): BenefitClaim {
        return DB::transaction(function () use ($claim, $request, $approver, $allowCommitteeInRequest): BenefitClaim {
            $lockedClaim = BenefitClaim::query()->lockForUpdate()->findOrFail($claim->id);
            if (! in_array($lockedClaim->status, [ClaimStatus::SUBMITTED->value, 'under_review'], true)) {
                throw new DomainException('لا يمكن اعتماد المطالبة في حالتها الحالية.');
            }

            $benefitType = BenefitType::where('code', $lockedClaim->case_type)->first();
            if ($benefitType && $benefitType->requires_committee_approval) {
                $existingCommittee = $lockedClaim->snapshot['committee'] ?? null;
                $alreadyApprovedByCommittee = is_array($existingCommittee)
                    && ($existingCommittee['decision'] ?? null) === 'approved'
                    && ! empty($existingCommittee['reference'])
                    && ! empty($existingCommittee['date']);

                if (! $alreadyApprovedByCommittee) {
                    if (! $allowCommitteeInRequest) {
                        throw new DomainException("المطالبة #{$lockedClaim->id} تتطلب تسجيل قرار وموافقة اللجنة/المجلس أولاً من صفحة المطالبة قبل الاعتماد الجماعي.");
                    }

                    $committeeValidated = $request->validate([
                        'committee_decision' => 'required|in:approved,rejected',
                        'committee_reference' => 'required|string|max:100',
                        'committee_date' => 'required|date',
                        'committee_notes' => 'nullable|string|max:1000',
                    ]);

                    if ($committeeValidated['committee_decision'] === 'rejected') {
                        throw new DomainException('قرار اللجنة بالرفض لا يسمح باعتماد الصرف. استخدم زر «رفض المطالبة» لتسجيل الرفض رسمياً مع سببه.');
                    }

                    $snap = $lockedClaim->snapshot ?? [];
                    $snap['committee'] = [
                        'decision' => $committeeValidated['committee_decision'],
                        'reference' => $committeeValidated['committee_reference'],
                        'date' => $committeeValidated['committee_date'],
                        'notes' => $committeeValidated['committee_notes'] ?? null,
                        'recorded_by' => $approver->id,
                    ];
                    $lockedClaim->snapshot = $snap;

                    AuditLog::create([
                        'user_id' => $approver->id,
                        'action' => 'benefits.claims.committee_decision',
                        'auditable_type' => BenefitClaim::class,
                        'auditable_id' => $lockedClaim->id,
                        'metadata' => $snap['committee'],
                    ]);
                }
            }

            // فرض مبدأ الفصل بين المهام (Maker-Checker)
            $isStrict = config('sanad.enforce_maker_checker') === true;
            if (app(FundConfigService::class)->isMakerCheckerEnforced()
                && ($isStrict || ! $approver->hasRole('super_admin'))
                && $lockedClaim->created_by
                && (int) $lockedClaim->created_by === (int) $approver->id) {
                abort(403, 'مبدأ الفصل بين المهام (Maker-Checker): لا يجوز لمنشئ المطالبة اعتمادها بنفسه.');
            }

            $this->enforceMinimumAnnualResourcesRule($lockedClaim, $request, $approver->id);

            $lockedClaim->update([
                'status' => ClaimStatus::APPROVED->value,
                'approved_by' => $approver->id,
                'approved_at' => now(),
                'snapshot' => $lockedClaim->snapshot,
            ]);

            return $lockedClaim;
        });
    }

    private function enforceMinimumAnnualResourcesRule(BenefitClaim $lockedClaim, Request $request, int $approverId): void
    {
        $minAnnualResources = (float) fund_rule('min_annual_resources', 5500000.0);
        if ($minAnnualResources <= 0) {
            return;
        }

        $enforceMinResources = (bool) fund_rule('enforce_min_annual_resources', true);
        $waiverUntil = fund_rule('min_resources_enforcement_until');
        $isWaiverActive = (! $enforceMinResources) && $waiverUntil && Carbon::parse($waiverUntil)->endOfDay()->isFuture();

        if ($isWaiverActive) {
            $snap = $lockedClaim->snapshot ?? [];
            $snap['resources_check'] = [
                'skipped' => true,
                'reason' => 'min_annual_resources_enforcement_disabled',
                'enforcement_until' => $waiverUntil,
                'min_annual_resources' => $minAnnualResources,
                'waived_by' => $approverId,
            ];
            $lockedClaim->snapshot = $snap;

            AuditLog::create([
                'user_id' => $approverId,
                'action' => 'benefits.claims.resources_check_waived',
                'auditable_type' => BenefitClaim::class,
                'auditable_id' => $lockedClaim->id,
                'metadata' => [
                    'enforcement_until' => $waiverUntil,
                ],
            ]);

            return;
        }

        $claimYear = (int) ($lockedClaim->settlement_date ? $lockedClaim->settlement_date->format('Y') : date('Y'));
        $previousYear = $claimYear - 1;

        $subAccount = null;
        $feeAccount = null;
        try {
            $subAccount = fund_account('subscriptions_revenue', '4101');
        } catch (\Throwable) {
        }
        try {
            $feeAccount = fund_account('membership_fees_revenue', '4102');
        } catch (\Throwable) {
        }

        $fixedSubscriptionsCollected = 0.0;
        $targetAccountIds = array_filter([$subAccount?->id, $feeAccount?->id]);

        $hasLedgerData = false;
        if (! empty($targetAccountIds)) {
            $hasLedgerData = JournalEntryLine::whereIn('account_id', $targetAccountIds)
                ->whereHas('journalEntry', function ($q) use ($previousYear) {
                    $q->whereYear('date', $previousYear);
                })->exists();

            if ($hasLedgerData) {
                $fixedSubscriptionsCollected = (float) JournalEntryLine::whereIn('account_id', $targetAccountIds)
                    ->whereHas('journalEntry', function ($q) use ($previousYear) {
                        $q->whereYear('date', $previousYear);
                    })
                    ->selectRaw('COALESCE(SUM(credit) - SUM(debit), 0) as total')
                    ->value('total');
            }
        }

        $hasSubData = MonthlySubscription::where('year', $previousYear)->exists();
        if (! $hasLedgerData && $hasSubData) {
            $fixedSubscriptionsCollected = (float) MonthlySubscription::where('year', $previousYear)
                ->where('is_paid', true)
                ->sum('subscription_amount');
        }

        $hasSourceData = $hasLedgerData || $hasSubData;

        if (! $hasSourceData) {
            $hasAlternative = MonthlySubscription::where('year', $claimYear)->exists();

            if (! $hasAlternative && empty($lockedClaim->review_notes) && ! $request->filled('resources_verification_note') && ! $request->boolean('confirm_resources_verified')) {
                throw new DomainException("تعذر التحقق من شرط الحد الأدنى للموارد السنوية (المادة 5): لا توجد بيانات اشتراكات مسجلة للسنة السابقة ({$previousYear}) أو سنة التسوية لإثبات تغطية الحد الأدنى اللائحي ({$minAnnualResources} ج.م). يلزم توثيق التحقق من الموارد في ملاحظات المراجعة أو تأكيد التحقق قبل الاعتماد.");
            }
        } elseif ($fixedSubscriptionsCollected < $minAnnualResources) {
            throw new DomainException("تنبيه لائحي واكتواري إلزامي (المادة 5): الاشتراكات الثابتة المحصلة للسنة السابقة ({$previousYear}) بلغت ".number_format($fixedSubscriptionsCollected, 2).' ج.م، وهي أقل من الحد الأدنى اللائحي المقرر ('.number_format($minAnnualResources, 2).' ج.م). يلزم إعداد دراسة اكتوارية معتمدة قبل صرف المزايا الكاملة.');
        }
    }
}
