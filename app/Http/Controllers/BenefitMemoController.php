<?php

namespace App\Http\Controllers;

use App\Enums\ClaimStatus;
use App\Models\AuditLog;
use App\Models\BenefitClaim;
use App\Models\BenefitMemo;
use App\Services\BenefitClaimApprovalService;
use App\Services\FundConfigService;
use App\Services\SequenceService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BenefitMemoController extends Controller
{
    public function index(): View
    {
        abort_unless(auth()->user()->can('benefits.view') || auth()->user()->hasRole('super_admin'), 403, 'غير مصرح لك باستعراض مذكرات المزايا التأمينية.');

        $pendingClaims = BenefitClaim::query()
            ->whereIn('status', [ClaimStatus::SUBMITTED->value, 'under_review'])
            ->whereNull('benefit_memo_id')
            ->with(['member', 'benefitType'])
            ->orderByDesc('id')
            ->get();

        $memos = BenefitMemo::query()
            ->with(['claims.member', 'claims.checks', 'creator', 'approver'])
            ->orderByDesc('id')
            ->get();

        return view('benefits.memos.index', compact('pendingClaims', 'memos'));
    }

    public function store(Request $request, SequenceService $sequenceService): RedirectResponse
    {
        abort_unless(auth()->user()->can('benefits.create') || auth()->user()->hasRole('super_admin'), 403, 'غير مصرح لك بإنشاء أو تعديل مذكرات المزايا.');

        $validated = $request->validate([
            'claim_ids' => 'required|array|min:1',
            'claim_ids.*' => 'integer|exists:benefit_claims,id',
            'target_memo_id' => 'required|string',
            'memo_date' => 'nullable|date',
            'notes' => 'nullable|string|max:1000',
        ]);

        try {
            $message = DB::transaction(function () use ($validated, $sequenceService, $request): string {
                $targetMemoId = $validated['target_memo_id'];

                $claims = BenefitClaim::query()
                    ->whereIn('id', $validated['claim_ids'])
                    ->lockForUpdate()
                    ->get();

                if ($claims->count() !== count(array_unique($validated['claim_ids']))) {
                    throw new DomainException('تعذر العثور على بعض المطالبات المحددة.');
                }

                $invalid = $claims->filter(function (BenefitClaim $claim) use ($targetMemoId): bool {
                    if (! in_array($claim->status, [ClaimStatus::SUBMITTED->value, 'under_review'], true)) {
                        return true;
                    }
                    if ($targetMemoId === 'new') {
                        return $claim->benefit_memo_id !== null;
                    }

                    return $claim->benefit_memo_id !== null && (int) $claim->benefit_memo_id !== (int) $targetMemoId;
                });

                if ($invalid->isNotEmpty()) {
                    throw new DomainException('تعذر ضم المطالبات: بعض المطالبات المحددة ليست قيد المراجعة أو مدرجة بالفعل في مذكرة أخرى.');
                }

                if ($targetMemoId !== 'new') {
                    $memo = BenefitMemo::query()->lockForUpdate()->findOrFail((int) $targetMemoId);
                    if ($memo->status !== 'draft') {
                        throw new DomainException('لا يمكن الإضافة لمذكرة تم اعتمادها بالفعل.');
                    }

                    BenefitClaim::whereIn('id', $claims->pluck('id'))->update([
                        'benefit_memo_id' => $memo->id,
                    ]);

                    AuditLog::create([
                        'user_id' => auth()->id(),
                        'action' => 'benefit_memo.attach_claims',
                        'route_name' => 'benefits.memos.store',
                        'method' => $request->method(),
                        'ip_address' => $request->ip(),
                        'auditable_type' => BenefitMemo::class,
                        'auditable_id' => $memo->id,
                        'metadata' => [
                            'serial_number' => $memo->serial_number,
                            'claim_ids' => $claims->pluck('id')->values()->all(),
                        ],
                    ]);

                    return "تمت إضافة المطالبات المحددة إلى مذكرة المزايا ({$memo->serial_number}) بنجاح.";
                }

                $memoDate = $validated['memo_date'] ?? now()->toDateString();
                $serialNumber = $sequenceService->nextBenefitMemoSerial($memoDate);

                $memo = BenefitMemo::create([
                    'serial_number' => $serialNumber,
                    'memo_date' => $memoDate,
                    'status' => 'draft',
                    'notes' => $validated['notes'] ?? null,
                    'created_by' => auth()->id(),
                ]);

                BenefitClaim::whereIn('id', $claims->pluck('id'))->update([
                    'benefit_memo_id' => $memo->id,
                ]);

                AuditLog::create([
                    'user_id' => auth()->id(),
                    'action' => 'benefit_memo.create',
                    'route_name' => 'benefits.memos.store',
                    'method' => $request->method(),
                    'ip_address' => $request->ip(),
                    'auditable_type' => BenefitMemo::class,
                    'auditable_id' => $memo->id,
                    'metadata' => [
                        'serial_number' => $serialNumber,
                        'claim_ids' => $claims->pluck('id')->values()->all(),
                    ],
                ]);

                return "تم إنشاء مذكرة صرف المزايا برقم {$serialNumber} بنجاح.";
            });

            return back()->with('success', $message);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function print(int $id): View
    {
        abort_unless(auth()->user()->can('benefits.view') || auth()->user()->hasRole('super_admin'), 403, 'غير مصرح لك بطباعة مذكرات المزايا.');

        $memo = BenefitMemo::with([
            'claims' => fn ($q) => $q->orderBy('id'),
            'claims.member.departmentRef',
            'claims.member.jobTitleRef',
            'claims.checks',
            'creator',
            'approver',
        ])->findOrFail($id);

        $totals = [
            'gross_amount' => 0.0,
            'loan_deduction' => 0.0,
            'other_deductions' => 0.0,
            'net_amount' => 0.0,
        ];

        foreach ($memo->claims as $claim) {
            $metrics = $this->extractClaimMemoMetrics($claim);
            $claim->setAttribute('memo_gross_amount', $metrics['gross']);
            $claim->setAttribute('memo_loan_deduction', $metrics['loan_deduction']);
            $claim->setAttribute('memo_other_deductions', $metrics['other_deductions']);
            $claim->setAttribute('memo_net_amount', $metrics['net']);
            $claim->setAttribute('memo_service_years_label', $metrics['service_years_label']);

            $totals['gross_amount'] += $metrics['gross'];
            $totals['loan_deduction'] += $metrics['loan_deduction'];
            $totals['other_deductions'] += $metrics['other_deductions'];
            $totals['net_amount'] += $metrics['net'];
        }

        return view('benefits.memos.print', compact('memo', 'totals'));
    }

    public function approve(Request $request, int $id, BenefitClaimApprovalService $approvalService): RedirectResponse
    {
        abort_unless(auth()->user()->can('benefits.approve') || auth()->user()->hasRole('super_admin'), 403, 'غير مصرح لك باعتماد مذكرات المزايا.');

        try {
            $memoSerial = DB::transaction(function () use ($request, $id, $approvalService): string {
                $memo = BenefitMemo::with('claims')->lockForUpdate()->findOrFail($id);

                if ($memo->status !== 'draft') {
                    throw new DomainException('المذكرة معتمدة أو معالجة بالفعل.');
                }

                if ($memo->claims->isEmpty()) {
                    throw new DomainException('لا يمكن اعتماد مذكرة خالية من المطالبات.');
                }

                $approver = auth()->user();
                $isStrict = config('sanad.enforce_maker_checker') === true;
                if (app(FundConfigService::class)->isMakerCheckerEnforced()
                    && ($isStrict || ! $approver->hasRole('super_admin'))
                    && $memo->created_by
                    && (int) $memo->created_by === (int) $approver->id) {
                    abort(403, 'مبدأ الفصل بين المهام (Maker-Checker): لا يجوز لمنشئ المذكرة اعتمادها بنفسه.');
                }

                $approvedClaimIds = [];
                foreach ($memo->claims as $claim) {
                    $approvalService->approveClaim($claim, $request, $approver, allowCommitteeInRequest: false);
                    $approvedClaimIds[] = $claim->id;
                }

                $memo->update([
                    'status' => 'approved',
                    'approved_by' => $approver->id,
                    'approved_at' => now(),
                ]);

                AuditLog::create([
                    'user_id' => $approver->id,
                    'action' => 'benefit_memo.approve',
                    'route_name' => 'benefits.memos.approve',
                    'method' => $request->method(),
                    'ip_address' => $request->ip(),
                    'auditable_type' => BenefitMemo::class,
                    'auditable_id' => $memo->id,
                    'metadata' => [
                        'serial_number' => $memo->serial_number,
                        'approved_claim_ids' => $approvedClaimIds,
                    ],
                ]);

                return $memo->serial_number;
            });

            return back()->with('success', "تم اعتماد مذكرة المزايا ({$memoSerial}) وكافة المطالبات المدرجة بها بنجاح وأصبحت جاهزة لإصدار الشيكات.");
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function removeClaim(Request $request, int $claimId): RedirectResponse
    {
        abort_unless(auth()->user()->can('benefits.create') || auth()->user()->hasRole('super_admin'), 403, 'غير مصرح لك بتعديل مذكرات المزايا.');

        try {
            DB::transaction(function () use ($request, $claimId): void {
                $claim = BenefitClaim::with('benefitMemo')->lockForUpdate()->findOrFail($claimId);

                if (! in_array($claim->status, [ClaimStatus::SUBMITTED->value, 'under_review'], true)) {
                    throw new DomainException('لا يمكن استبعاد مطالبة تم اعتمادها أو صرفها بالفعل.');
                }

                $memo = $claim->benefitMemo;
                if ($memo && $memo->status !== 'draft') {
                    throw new DomainException('لا يمكن تعديل أو استبعاد مطالبة من مذكرة تم اعتمادها بالفعل.');
                }

                $oldMemoId = $claim->benefit_memo_id;
                $claim->update(['benefit_memo_id' => null]);

                AuditLog::create([
                    'user_id' => auth()->id(),
                    'action' => 'benefit_memo.detach_claim',
                    'route_name' => 'benefits.memos.claims.remove',
                    'method' => $request->method(),
                    'ip_address' => $request->ip(),
                    'auditable_type' => BenefitClaim::class,
                    'auditable_id' => $claim->id,
                    'metadata' => [
                        'benefit_memo_id' => $oldMemoId,
                    ],
                ]);
            });

            return back()->with('success', 'تم استبعاد المطالبة وإعادتها لقائمة الانتظار بنجاح.');
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        abort_unless(
            auth()->user()->can('benefits.create') || auth()->user()->can('benefits.approve') || auth()->user()->hasRole('super_admin'),
            403,
            'غير مصرح لك بإلغاء مذكرات المزايا.'
        );

        try {
            DB::transaction(function () use ($request, $id): void {
                $memo = BenefitMemo::with('claims')->lockForUpdate()->findOrFail($id);

                if ($memo->status !== 'draft') {
                    throw new DomainException('لا يمكن حذف مذكرة تم اعتمادها أو معالجتها.');
                }

                $hasNonPending = $memo->claims()
                    ->whereNotIn('status', [ClaimStatus::SUBMITTED->value, 'under_review'])
                    ->exists();
                if ($hasNonPending) {
                    throw new DomainException('لا يمكن حذف المذكرة لاحتوائها على مطالبات معتمدة أو منصرفة.');
                }

                $detachedCount = $memo->claims()->count();
                $serialNumber = $memo->serial_number;

                BenefitClaim::where('benefit_memo_id', $memo->id)->update(['benefit_memo_id' => null]);
                $memo->delete();

                AuditLog::create([
                    'user_id' => auth()->id(),
                    'action' => 'benefit_memo.destroy',
                    'route_name' => 'benefits.memos.destroy',
                    'method' => $request->method(),
                    'ip_address' => $request->ip(),
                    'auditable_type' => BenefitMemo::class,
                    'auditable_id' => $id,
                    'metadata' => [
                        'serial_number' => $serialNumber,
                        'detached_claims_count' => $detachedCount,
                    ],
                ]);
            });

            return back()->with('success', 'تم حذف مذكرة المزايا بنجاح وإعادة المطالبات لقائمة الانتظار.');
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * استخراج الملخص المالي للمطالبة لعرضه وطباعته ضمن جدول المذكرة الجماعية.
     *
     * @return array{gross: float, loan_deduction: float, other_deductions: float, net: float, service_years_label: string}
     */
    private function extractClaimMemoMetrics(BenefitClaim $claim): array
    {
        $snapshot = $claim->snapshot ?? [];
        $calcSnapshot = $claim->calculation_snapshot ?? [];
        $result = $snapshot['result'] ?? ($calcSnapshot['result'] ?? ($calcSnapshot['new_calculation']['result'] ?? []));
        $data = $snapshot['data'] ?? ($calcSnapshot['data'] ?? ($calcSnapshot['new_calculation']['data'] ?? []));

        $net = (float) $claim->calculated_amount;
        $loanDeduction = (float) ($result['loan_deduction'] ?? ($result['deductions']['loan_settlement'] ?? 0));
        $totalDeductions = (float) ($result['total_deductions'] ?? ($result['deductions']['total'] ?? 0));
        $otherDeductions = max(0.0, round($totalDeductions - $loanDeduction, 2));
        $gross = (float) ($result['gross_benefit'] ?? ($result['total_benefit'] ?? ($net + $totalDeductions)));

        if ($gross < $net) {
            $gross = $net;
        }

        $serviceYears = $result['service_years']
            ?? ($result['effective_service_years']
            ?? ($data['service_years'] ?? null));

        $serviceYearsLabel = is_numeric($serviceYears)
            ? rtrim(rtrim(number_format((float) $serviceYears, 2), '0'), '.').' سنة'
            : '---';

        return [
            'gross' => round($gross, 2),
            'loan_deduction' => round($loanDeduction, 2),
            'other_deductions' => round($otherDeductions, 2),
            'net' => round($net, 2),
            'service_years_label' => $serviceYearsLabel,
        ];
    }
}
