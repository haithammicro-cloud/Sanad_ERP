<?php

namespace App\Http\Controllers;

use App\Models\Bank;
use App\Models\BenefitClaim;
use App\Models\Check;
use App\Models\Checkbook;
use App\Models\Complaint;
use App\Models\Investment;
use App\Models\JournalEntry;
use App\Models\JournalEntryLine;
use App\Models\Lawsuit;
use App\Models\Loan;
use App\Models\MeetingMinute;
use App\Models\Member;
use App\Models\MemberCareerMovement;
use App\Models\MemberSalary;
use App\Models\MemberUnpaidLeave;
use App\Models\MonthlySubscription;
use App\Models\SubscriptionDetail;
use App\Models\SubscriptionType;
use App\Models\Voucher;
use App\Services\MemberHistoricalMatrixService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ReportController extends Controller
{
    public function index()
    {
        $statutoryRecords = [
            'rec_01' => ['title' => 'سجل العضوية', 'article' => 'المادة 23 بند 1', 'model_label' => 'members', 'route' => 'members.index', 'count' => Member::count(), 'icon' => 'fa-users', 'color' => 'primary', 'desc' => 'بيانات الأعضاء المؤسسين والمنضمين، وتاريخ الانضمام والإنهاء وتدرج الأجور'],
            'rec_02' => ['title' => 'سجل محاضر المجلس والجمعية', 'article' => 'المادة 23 بند 2 ومادة 40 مكرر 3', 'model_label' => 'meeting_minutes', 'route' => 'meeting-minutes.index', 'count' => MeetingMinute::count(), 'icon' => 'fa-file-signature', 'color' => 'dark', 'desc' => 'توثيق الحضور والقرارات وتوقيعات رئيس المجلس وأمين السر'],
            'rec_03' => ['title' => 'سجل الأموال المملوكة والاستثمارات', 'article' => 'المادة 23 بند 3 ومادة 17', 'model_label' => 'investments', 'route' => 'investments.index', 'count' => Investment::count(), 'icon' => 'fa-coins', 'color' => 'warning', 'desc' => 'تفاصيل الودائع وأذون الخزانة والأسهم وتغيرات قيمتها السوقية والاسمية'],
            'rec_04' => ['title' => 'سجل الإيرادات التفصيلي', 'article' => 'المادة 23 بند 4 ومادة 15', 'model_label' => 'journal_entry_lines (4xxx)', 'route' => 'reports.income_statement', 'count' => JournalEntryLine::whereHas('account', fn ($q) => $q->where('code', 'like', '4%'))->count(), 'icon' => 'fa-arrow-trend-up', 'color' => 'success', 'desc' => 'إيراد الاشتراكات والرسوم والعوائد الاستثمارية وغرامات التأخير'],
            'rec_05' => ['title' => 'سجل اشتراكات الأعضاء', 'article' => 'المادة 23 بند 5 ومادة 5', 'model_label' => 'monthly_subscriptions', 'route' => 'subscriptions.index', 'count' => MonthlySubscription::count(), 'icon' => 'fa-receipt', 'color' => 'info', 'desc' => 'بيان الاستقطاعات الشهرية المسددة والمتأخرة ومعدلات الاشتراك حسب السن'],
            'rec_06' => ['title' => 'سجل مطالبات الأعضاء والمزايا', 'article' => 'المادة 23 بند 6 ومادة 22 بند 5', 'model_label' => 'benefit_claims', 'route' => 'benefits.claims.index', 'count' => BenefitClaim::count(), 'icon' => 'fa-hand-holding-heart', 'color' => 'danger', 'desc' => 'المطالبات المستحقة والمنصرفة واللقطات المالية المجمدة والشيكات الصادرة'],
            'rec_07' => ['title' => 'سجل المصروفات التفصيلي', 'article' => 'المادة 23 بند 7 ومادة 21', 'model_label' => 'journal_entry_lines (5xxx)', 'route' => 'reports.income_statement', 'count' => JournalEntryLine::whereHas('account', fn ($q) => $q->where('code', 'like', '5%'))->count(), 'icon' => 'fa-arrow-trend-down', 'color' => 'secondary', 'desc' => 'تفصيل المصروفات الإدارية (حد 3%) ومصروفات المزايا والعمولات البنكية'],
            'rec_08' => ['title' => 'سجل قروض الأعضاء', 'article' => 'المادة 23 بند 8 ومادة 17 بند 12', 'model_label' => 'loans', 'route' => 'loans.index', 'count' => Loan::count(), 'icon' => 'fa-landmark-dollar', 'color' => 'primary', 'desc' => 'أرصدة القروض، الأقساط المسددة والمتأخرة، وعوائد التكلفة 12.5%'],
            'rec_09' => ['title' => 'سجل شكاوى الأعضاء', 'article' => 'المادة 23 بند 9', 'model_label' => 'complaints', 'route' => 'complaints.index', 'count' => Complaint::count(), 'icon' => 'fa-envelope-open-text', 'color' => 'warning', 'desc' => 'متابعة الشكاوى الواردة والإجراءات المتخذة وفترات الاستجابة'],
            'rec_10' => ['title' => 'سجل الدعاوى القضائية', 'article' => 'المادة 23 بند 10', 'model_label' => 'lawsuits', 'route' => 'lawsuits.index', 'count' => Lawsuit::count(), 'icon' => 'fa-gavel', 'color' => 'danger', 'desc' => 'متابعة القضايا المتداولة والأحكام الصادرة والمبالغ المتنازع عليها'],
        ];

        return view('reports.index', compact('statutoryRecords'));
    }

    public function journalReport(Request $request)
    {
        $query = JournalEntry::with(['lines.account', 'reversedBy', 'reversalOf']);

        if ($request->filled('date_from')) {
            $query->whereDate('date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('date', '<=', $request->date_to);
        }
        if ($request->filled('reference_type')) {
            $query->where('reference_type', $request->reference_type);
        }
        if ($request->boolean('hide_reversals')) {
            $query->withoutReversals();
        } elseif ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $allowedSorts = ['date', 'entry_number', 'reference_type', 'created_at', 'id'];
        $sortBy = in_array($request->input('sort_by'), $allowedSorts, true) ? $request->input('sort_by') : 'date';
        $sortOrder = strtolower($request->input('sort_order', 'desc')) === 'asc' ? 'asc' : 'desc';
        $query->orderBy($sortBy, $sortOrder);

        $entries = $query->paginate(50)->withQueryString();

        return view('reports.journal', compact('entries'));
    }


    public function balanceSheetReport(Request $request)
    {
        $asOfDate = $request->input('as_of', $request->input('end_date', Carbon::now()->format('Y-m-d')));

        $aggregatedBalances = DB::table('journal_entry_lines')
            ->join('journal_entries', 'journal_entry_lines.journal_entry_id', '=', 'journal_entries.id')
            ->join('accounts', 'journal_entry_lines.account_id', '=', 'accounts.id')
            ->select(
                'accounts.id', 'accounts.code', 'accounts.name', 'accounts.type',
                DB::raw('SUM(journal_entry_lines.debit) as total_debit'),
                DB::raw('SUM(journal_entry_lines.credit) as total_credit')
            )
            ->whereDate('journal_entries.date', '<=', $asOfDate)
            ->where('accounts.is_active', true)
            ->where(function ($q) {
                $cols = Schema::getColumnListing('journal_entries');
                if (in_array('reference_number', $cols)) {
                    $q->where(function ($sub) {
                        $sub->whereNull('journal_entries.reference_number')
                            ->orWhere('journal_entries.reference_number', 'not like', 'JV-OPN%');
                    });
                }
            })
            ->groupBy('accounts.id', 'accounts.code', 'accounts.name', 'accounts.type')
            ->orderBy('accounts.code', 'asc')
            ->get();

        $assetDetails = collect();
        $liabilityDetails = collect();
        $equityDetails = collect();

        $totalAssets = 0;
        $totalLiabilities = 0;
        $totalEquities = 0;
        $totalRevenuesToDate = 0;
        $totalExpensesToDate = 0;

        foreach ($aggregatedBalances as $account) {
            $type = $account->type;
            $code = (string) $account->code;

            if (empty($type)) {
                throw new \InvalidArgumentException("نوع الحساب للحساب رقم ({$account->code} - {$account->name}) غير محدد في دليل الحسابات. يرجى ضبط نوع الحساب أولاً لضمان سلامة الميزانية العمومية.");
            }

            if ($type === 'asset') {
                $balance = round($account->total_debit - $account->total_credit, 2);
                if ($balance != 0) {
                    $assetDetails->push(['id' => $account->id, 'code' => $account->code, 'name' => $account->name, 'balance' => $balance]);
                    $totalAssets += $balance;
                }
            } elseif ($type === 'liability') {
                $balance = round($account->total_credit - $account->total_debit, 2);
                if ($balance != 0) {
                    $liabilityDetails->push(['id' => $account->id, 'code' => $account->code, 'name' => $account->name, 'balance' => $balance]);
                    $totalLiabilities += $balance;
                }
            } elseif ($type === 'equity') {
                $balance = round($account->total_credit - $account->total_debit, 2);
                if ($balance != 0) {
                    $equityDetails->push(['id' => $account->id, 'code' => $account->code, 'name' => $account->name, 'balance' => $balance]);
                    $totalEquities += $balance;
                }
            } elseif ($type === 'revenue') {
                $totalRevenuesToDate += round($account->total_credit - $account->total_debit, 2);
            } elseif ($type === 'expense') {
                $totalExpensesToDate += round($account->total_debit - $account->total_credit, 2);
            }
        }

        $retainedEarnings = round($totalRevenuesToDate - $totalExpensesToDate, 2);
        $totalEquitiesWithEarnings = round($totalEquities + $retainedEarnings, 2);
        $totalLiabilitiesAndEquity = round($totalLiabilities + $totalEquitiesWithEarnings, 2);

        $isBalanced = abs($totalAssets - $totalLiabilitiesAndEquity) < 0.01;
        $imbalanceDifference = round($totalAssets - $totalLiabilitiesAndEquity, 2);

        return view('reports.balance-sheet', compact(
            'assetDetails', 'totalAssets',
            'liabilityDetails', 'totalLiabilities',
            'equityDetails', 'totalEquitiesWithEarnings',
            'retainedEarnings', 'totalLiabilitiesAndEquity', 'asOfDate',
            'isBalanced', 'imbalanceDifference'
        ));
    }

    public function dataGaps()
    {
        // 1. النواقص الأساسية (تم تفعيل الـ Pagination)
        $missingDataMembers = Member::where(function ($q) {
            $q->whereNull('hiring_date')
                ->orWhereNull('join_date')
                ->orWhereNull('organization')
                ->orWhere('organization', '=', '')
                ->orWhereNull('department')
                ->orWhere('department', '=', '');
        })
            ->paginate(50, ['*'], 'data_page')
            ->withQueryString();

        // 2. النواقص في الأجور (تم ضبط الاستعلام ليقرأ من الجدول الفعلي)
        $missingSalaryMembers = Member::whereNotIn('id', function ($q) {
            $q->select('member_id')->from('member_salaries');
        })
            ->paginate(50, ['*'], 'salary_page')
            ->withQueryString();

        // 3. النواقص في الاشتراكات (تم ضبط الاستعلام ليقرأ من الجدول الفعلي)
        $missingSubscriptionMembers = Member::whereNotIn('id', function ($q) {
            $q->select('member_id')->from('monthly_subscriptions');
        })
            ->paginate(50, ['*'], 'sub_page')
            ->withQueryString();

        return view('reports.data_gaps', compact('missingDataMembers', 'missingSalaryMembers', 'missingSubscriptionMembers'));
    }

    // رادار التدقيق المحسّن للأشهر والفجوات المفقودة (الثابتة والمتغيرة)
    public function subscriptionAudit(Request $request)
    {
        $currentYear = (int) date('Y');
        $currentMonth = (int) date('n');
        $currentYm = ($currentYear * 100) + $currentMonth;

        $yearFilter = $request->filled('year') ? (int) $request->input('year') : null;
        if ($yearFilter !== null && ($yearFilter < 1994 || $yearFilter > $currentYear)) {
            $yearFilter = null;
        }
        $gapType = (string) $request->input('gap_type', 'all');
        $sortBy = (string) $request->input('sort', 'missing_desc');
        $search = trim((string) $request->input('search', ''));
        $department = trim((string) $request->input('department', ''));

        $isTesting = app()->environment('testing');
        $departments = $isTesting
            ? DB::table('members')->whereNotNull('department')->where('department', '!=', '')->distinct()->orderBy('department')->pluck('department')->all()
            : \Illuminate\Support\Facades\Cache::remember('sub_audit_departments_v1', now()->addHours(6), fn () => DB::table('members')->whereNotNull('department')->where('department', '!=', '')->distinct()->orderBy('department')->pluck('department')->all());

        $fixedTypeIds = SubscriptionType::where('name', 'like', '%ثابت%')
            ->pluck('id')->map(fn ($id) => (int) $id)->all();
        if (empty($fixedTypeIds)) {
            $fixedTypeIds = [2];
        }
        $variableTypeIds = SubscriptionType::where(function ($q) {
            $q->where('name', 'like', '%متغير%')->orWhere('name', 'like', '%حوافز%');
        })->pluck('id')->map(fn ($id) => (int) $id)->all();
        if (empty($variableTypeIds)) {
            $variableTypeIds = [1];
        }

        // جلب معرفات البنود المرتبطة بالثابت والمتغير لاستخدام الفهرس المركب (Covering Index) وتسريع التجميع الجنائي
        $fixedDetailIds = DB::table('subscription_details')
            ->whereIn('subscription_type_id', $fixedTypeIds)
            ->pluck('id')->map(fn ($id) => (int) $id)->all();
        $variableDetailIds = DB::table('subscription_details')
            ->whereIn('subscription_type_id', $variableTypeIds)
            ->pluck('id')->map(fn ($id) => (int) $id)->all();

        // جلب الأعضاء المطابقين لفلاتر البحث والإدارة عبر Query Builder لتفادي ثقل ترطيب نماذج Eloquent
        $query = DB::table('members');
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%'.$search.'%')
                    ->orWhere('national_id', 'like', '%'.$search.'%')
                    ->orWhere('employee_id', 'like', '%'.$search.'%')
                    ->orWhere('code', 'like', '%'.$search.'%');
            });
        }
        if ($department !== '') {
            $query->where('department', $department);
        }

        $allMembers = $query->select([
            'id', 'code', 'employee_id', 'national_id', 'name',
            'department', 'organization', 'join_date', 'retirement_date',
        ])->get();

        $isNarrowSubset = ($search !== '' || $department !== '') && $allMembers->count() < 500;
        $subsetMemberIds = $isNarrowSubset
            ? $allMembers->pluck('id')->map(fn ($id) => (int) $id)->all()
            : null;

        // ربط مفتاح الكاش بأعلى معرّف حركة (14ms) بدلاً من COUNT(*) لتسريع الاستجابة الدافئة لأقل من 150ms
        $maxSubId = (int) (DB::selectOne('SELECT COALESCE(MAX(id), 0) as max_id FROM monthly_subscriptions')->max_id ?? 0);
        $cacheKey = 'sub_audit_agg_v4_'.($yearFilter ?? 'all').'_'.$maxSubId;

        $hasNullDetail = $isTesting
            ? DB::table('monthly_subscriptions')->whereNull('subscription_detail_id')->exists()
            : \Illuminate\Support\Facades\Cache::remember('sub_audit_null_detail_'.$maxSubId, now()->addHours(6), fn () => DB::table('monthly_subscriptions')->whereNull('subscription_detail_id')->exists());
        $useDetailIndex = ! empty($fixedDetailIds) && ! empty($variableDetailIds) && ! $hasNullDetail;

        $computeAgg = function (?array $filterIds = null) use (
            $yearFilter,
            $fixedTypeIds,
            $variableTypeIds,
            $fixedDetailIds,
            $variableDetailIds,
            $useDetailIndex,
            $currentYear
        ) {
            if ($filterIds !== null && empty($filterIds)) {
                return [];
            }

            $whereParts = [
                $yearFilter !== null
                    ? 'year = '.(int) $yearFilter
                    : "year BETWEEN 1994 AND {$currentYear}",
            ];
            if (! empty($filterIds)) {
                $whereParts[] = 'member_id IN ('.implode(',', array_map('intval', $filterIds)).')';
            }
            $whereSql = 'WHERE '.implode(' AND ', $whereParts);

            $typeExprFixed = $useDetailIndex
                ? 'subscription_detail_id IN ('.implode(',', $fixedDetailIds).')'
                : 'subscription_type_id IN ('.implode(',', $fixedTypeIds).')';
            $typeExprVar = $useDetailIndex
                ? 'subscription_detail_id IN ('.implode(',', $variableDetailIds).')'
                : 'subscription_type_id IN ('.implode(',', $variableTypeIds).')';

            $rows = DB::select("
                SELECT member_id,
                       MIN(year * 100 + month) as min_ym,
                       MAX(year * 100 + month) as max_ym,
                       COUNT(DISTINCT year * 100 + month) as reg_months,
                       COUNT(DISTINCT CASE WHEN {$typeExprFixed} THEN year * 100 + month END) as fixed_months,
                       COUNT(DISTINCT CASE WHEN {$typeExprVar} THEN year * 100 + month END) as var_months
                FROM monthly_subscriptions
                {$whereSql}
                GROUP BY member_id
            ");

            $unpaidRows = DB::select("
                SELECT member_id, COUNT(*) as unpaid_items
                FROM monthly_subscriptions
                {$whereSql} AND is_paid = 0
                GROUP BY member_id
            ");
            $unpaidMap = [];
            foreach ($unpaidRows as $ur) {
                $unpaidMap[(int) $ur->member_id] = (int) $ur->unpaid_items;
            }

            $map = [];
            foreach ($rows as $row) {
                $mid = (int) $row->member_id;
                $reg = (int) $row->reg_months;
                $fix = (int) $row->fixed_months;
                $var = (int) $row->var_months;
                $map[$mid] = [
                    'min_ym' => (int) $row->min_ym,
                    'max_ym' => (int) $row->max_ym,
                    'reg_months' => $reg,
                    'fixed_months' => $fix,
                    'var_months' => $var,
                    'complete_months' => max(0, $fix + $var - $reg),
                    'only_fixed_months' => max(0, $reg - $var),
                    'only_var_months' => max(0, $reg - $fix),
                    'unpaid_items' => $unpaidMap[$mid] ?? 0,
                ];
            }

            return $map;
        };

        if ($allMembers->isEmpty()) {
            $aggByMember = [];
        } elseif ($isNarrowSubset) {
            $aggByMember = $computeAgg($subsetMemberIds);
        } else {
            $aggByMember = $isTesting
                ? $computeAgg()
                : \Illuminate\Support\Facades\Cache::remember($cacheKey, now()->addHours(6), fn () => $computeAgg());
        }

        $dateToYm = static function (mixed $dateVal): ?int {
            if (! $dateVal) {
                return null;
            }
            $s = (string) $dateVal;
            if (strlen($s) >= 7 && $s[4] === '-' && ctype_digit(substr($s, 0, 4)) && ctype_digit(substr($s, 5, 2))) {
                return ((int) substr($s, 0, 4) * 100) + (int) substr($s, 5, 2);
            }

            return (int) Carbon::parse($s)->format('Ym');
        };

        // جلب أقدم تاريخ اشتراك مسجل فعلياً على الإطلاق (عند التصفية بسنة محددة نحتاج معرفة أول ظهور للعضو)
        $earliestOverallByMember = [];
        if ($yearFilter !== null && $allMembers->isNotEmpty()) {
            $earliestQuery = DB::table('monthly_subscriptions')
                ->selectRaw('member_id, MIN(year * 100 + month) as min_ym');
            if ($isNarrowSubset && ! empty($subsetMemberIds)) {
                $earliestQuery->whereIn('member_id', $subsetMemberIds);
            }
            $earliestRows = $earliestQuery->groupBy('member_id')->get();
            foreach ($earliestRows as $er) {
                $earliestOverallByMember[(int) $er->member_id] = (int) $er->min_ym;
            }
        }

        // جلب تواريخ التسوية/الخروج المعتمدة والإجازات المدفوعة وتخزينها مؤقتاً لتسريع التصفح
        $loadAuditMeta = static function () use ($dateToYm) {
            $claims = [];
            if (Schema::hasTable('benefit_claims') && Schema::hasColumn('benefit_claims', 'settlement_date')) {
                $claimRows = DB::table('benefit_claims')
                    ->whereIn('status', ['approved', 'paid'])
                    ->whereNotNull('settlement_date')
                    ->selectRaw('member_id, MIN(settlement_date) as exit_date')
                    ->groupBy('member_id')
                    ->get();
                foreach ($claimRows as $cr) {
                    $claims[(int) $cr->member_id] = (string) $cr->exit_date;
                }
            }

            $leaves = [];
            if (Schema::hasTable('member_unpaid_leaves')) {
                $leaveRows = DB::table('member_unpaid_leaves')
                    ->where('payment_status', 'paid')
                    ->whereNotNull('start_date')
                    ->whereNotNull('end_date')
                    ->select('member_id', 'start_date', 'end_date')
                    ->get();
                foreach ($leaveRows as $lr) {
                    $leaves[(int) $lr->member_id][] = [
                        'start_ym' => $dateToYm($lr->start_date),
                        'end_ym' => $dateToYm($lr->end_date),
                    ];
                }
            }

            return ['claims' => $claims, 'leaves' => $leaves];
        };

        $auditMeta = $isTesting
            ? $loadAuditMeta()
            : \Illuminate\Support\Facades\Cache::remember('sub_audit_meta_v4_'.$maxSubId, now()->addHours(6), $loadAuditMeta);
        $claimExitByMember = $auditMeta['claims'];
        $paidLeavesByMember = $auditMeta['leaves'];

        $calcMonthSpan = static function (int $startYm, int $endYm): int {
            if ($startYm > $endYm) {
                return 0;
            }
            $sy = intdiv($startYm, 100);
            $sm = $startYm % 100;
            $ey = intdiv($endYm, 100);
            $em = $endYm % 100;

            return max(0, (($ey - $sy) * 12) + ($em - $sm) + 1);
        };

        // تصحيح الأعضاء الذين لديهم حركات مسجلة بعد تاريخ التقاعد / التسوية (خارج نافذة الاستحقاق)
        $computeOutOfWindow = function () use (
            $allMembers,
            $aggByMember,
            $claimExitByMember,
            $dateToYm,
            $currentYm,
            $yearFilter,
            $currentYear,
            $useDetailIndex,
            $fixedDetailIds,
            $variableDetailIds,
            $fixedTypeIds,
            $variableTypeIds
        ) {
            $edgeIds = [];
            foreach ($allMembers as $m) {
                $agg = $aggByMember[$m->id] ?? null;
                if (! $agg) {
                    continue;
                }
                $exitDateStr = $claimExitByMember[$m->id] ?? $m->retirement_date;
                $exitYm = $dateToYm($exitDateStr);
                $endYm = $exitYm !== null ? min($currentYm, $exitYm) : $currentYm;
                $winEndYm = $yearFilter !== null ? min($endYm, ($yearFilter * 100) + 12) : $endYm;
                if ((int) $agg['max_ym'] > $winEndYm) {
                    $edgeIds[] = (int) $m->id;
                }
            }

            $outMap = [];
            if (! empty($edgeIds)) {
                $typeExprFixed = $useDetailIndex
                    ? 'subscription_detail_id IN ('.implode(',', $fixedDetailIds).')'
                    : 'subscription_type_id IN ('.implode(',', $fixedTypeIds).')';
                $typeExprVar = $useDetailIndex
                    ? 'subscription_detail_id IN ('.implode(',', $variableDetailIds).')'
                    : 'subscription_type_id IN ('.implode(',', $variableTypeIds).')';
                $yrWhere = $yearFilter !== null
                    ? 'year = '.(int) $yearFilter
                    : "year BETWEEN 1994 AND {$currentYear}";

                foreach (array_chunk($edgeIds, 500) as $chunk) {
                    $edgeCsv = implode(',', $chunk);
                    $edgeRows = DB::select("
                        SELECT member_id,
                               (year * 100 + month) as ym,
                               MAX(CASE WHEN {$typeExprFixed} THEN 1 ELSE 0 END) as has_fixed,
                               MAX(CASE WHEN {$typeExprVar} THEN 1 ELSE 0 END) as has_var
                        FROM monthly_subscriptions
                        WHERE member_id IN ({$edgeCsv}) AND {$yrWhere}
                        GROUP BY member_id, year, month
                    ");
                    foreach ($edgeRows as $er) {
                        $outMap[(int) $er->member_id][(int) $er->ym] = [
                            'has_fixed' => ((int) $er->has_fixed) === 1,
                            'has_var' => ((int) $er->has_var) === 1,
                        ];
                    }
                }
            }

            return $outMap;
        };

        $outOfWindowFixMap = ($isTesting || $isNarrowSubset)
            ? $computeOutOfWindow()
            : \Illuminate\Support\Facades\Cache::remember('sub_audit_out_win_v4_'.($yearFilter ?? 'all').'_'.$maxSubId, now()->addHours(6), $computeOutOfWindow);

        $radarSummary = [
            'total_members_audited' => 0,
            'members_with_full_gaps' => 0,
            'members_missing_fixed_only' => 0,
            'members_missing_var_only' => 0,
            'members_with_pre_join_subs' => 0,
        ];

        $evaluated = [];
        foreach ($allMembers as $member) {
            $agg = $aggByMember[$member->id] ?? null;
            $joinYm = $dateToYm($member->join_date) ?? 199406;
            $earliestOverall = $yearFilter !== null
                ? ($earliestOverallByMember[$member->id] ?? null)
                : ($agg ? (int) $agg['min_ym'] : null);

            $effectiveStartYm = $earliestOverall !== null ? max(199401, min($joinYm, $earliestOverall)) : $joinYm;

            $exitDateStr = $claimExitByMember[$member->id] ?? $member->retirement_date;
            $exitYm = $dateToYm($exitDateStr);
            $effectiveEndYm = $exitYm !== null ? min($currentYm, $exitYm) : $currentYm;

            $winStartYm = $yearFilter !== null ? max($effectiveStartYm, ($yearFilter * 100) + 1) : $effectiveStartYm;
            $winEndYm = $yearFilter !== null ? min($effectiveEndYm, ($yearFilter * 100) + 12) : $effectiveEndYm;

            // في حال عدم وجود أي أشهر متوقعة في سنة الفلتر وبدون اشتراكات مسجلة نتجاوز العضو عند الفلترة بسنة
            $expectedMonths = $calcMonthSpan($winStartYm, $winEndYm);

            $regMonths = $agg ? (int) $agg['reg_months'] : 0;
            $fixedMonths = $agg ? (int) $agg['fixed_months'] : 0;
            $varMonths = $agg ? (int) $agg['var_months'] : 0;
            $completeMonths = $agg ? (int) $agg['complete_months'] : 0;
            $onlyFixedMonths = $agg ? (int) $agg['only_fixed_months'] : 0;
            $onlyVarMonths = $agg ? (int) $agg['only_var_months'] : 0;
            $unpaidItems = $agg ? (int) $agg['unpaid_items'] : 0;

            // إعادة احتساب الأشهر داخل [winStartYm..winEndYm] للأعضاء ذوي الحركات بعد التقاعد/التسوية
            if (isset($outOfWindowFixMap[$member->id])) {
                $regMonths = 0;
                $fixedMonths = 0;
                $varMonths = 0;
                $completeMonths = 0;
                $onlyFixedMonths = 0;
                $onlyVarMonths = 0;
                foreach ($outOfWindowFixMap[$member->id] as $ym => $ymInfo) {
                    if ($ym < $winStartYm || $ym > $winEndYm) {
                        continue;
                    }
                    $regMonths++;
                    $hasF = (bool) ($ymInfo['has_fixed'] ?? false);
                    $hasV = (bool) ($ymInfo['has_var'] ?? false);
                    if ($hasF) {
                        $fixedMonths++;
                    }
                    if ($hasV) {
                        $varMonths++;
                    }
                    if ($hasF && $hasV) {
                        $completeMonths++;
                    } elseif ($hasF) {
                        $onlyFixedMonths++;
                    } elseif ($hasV) {
                        $onlyVarMonths++;
                    }
                }
            }

            // تغطية أشهر الإجازة بدون مرتب المسددة
            $leaveCoveredCount = 0;
            if (isset($paidLeavesByMember[$member->id]) && $expectedMonths > 0) {
                foreach ($paidLeavesByMember[$member->id] as $lv) {
                    $ls = max($winStartYm, $lv['start_ym']);
                    $le = min($winEndYm, $lv['end_ym']);
                    $leaveCoveredCount += $calcMonthSpan($ls, $le);
                }
            }

            $completelyMissing = max(0, $expectedMonths - $regMonths - $leaveCoveredCount);

            $member->join_ym_raw = $joinYm;
            $member->effective_start_ym = $winStartYm;
            $member->effective_end_ym = $winEndYm;
            $member->effective_start_label = $winStartYm > 0 ? sprintf('%04d-%02d', intdiv($winStartYm, 100), $winStartYm % 100) : '---';
            $member->effective_end_label = $winEndYm > 0 ? sprintf('%04d-%02d', intdiv($winEndYm, 100), $winEndYm % 100) : '---';
            $member->is_retired_capped = ($exitYm !== null && $exitYm < $currentYm);
            $member->has_pre_join_subs = ($earliestOverall !== null && $earliestOverall < $joinYm);
            $member->pre_join_subs_count = 0;
            $member->expected_months = $expectedMonths;
            $member->registered_months = $regMonths;
            $member->complete_months = $completeMonths;
            $member->only_fixed_months = $onlyFixedMonths;
            $member->only_var_months = $onlyVarMonths;
            $member->missing_months_count = $completelyMissing;
            $member->missing_fixed_months_count = $completelyMissing + $onlyVarMonths;
            $member->missing_var_months_count = $completelyMissing + $onlyFixedMonths;
            $member->unpaid_items_count = $unpaidItems;
            $member->total_gap_score = $completelyMissing + $onlyVarMonths + $onlyFixedMonths + $unpaidItems;

            $radarSummary['total_members_audited']++;
            if ($completelyMissing > 0) {
                $radarSummary['members_with_full_gaps']++;
            }
            if ($onlyVarMonths > 0) {
                $radarSummary['members_missing_fixed_only']++;
            }
            if ($onlyFixedMonths > 0) {
                $radarSummary['members_missing_var_only']++;
            }
            if ($member->has_pre_join_subs) {
                $radarSummary['members_with_pre_join_subs']++;
            }

            // تطبيق فلتر نوع الفجوة
            $passesFilter = match ($gapType) {
                'full_missing' => $completelyMissing > 0,
                'missing_fixed' => ($completelyMissing + $onlyVarMonths) > 0,
                'missing_variable' => ($completelyMissing + $onlyFixedMonths) > 0,
                'partial_only' => ($onlyVarMonths > 0 || $onlyFixedMonths > 0),
                'unpaid' => $unpaidItems > 0,
                'any_gap' => $member->total_gap_score > 0,
                default => true,
            };

            if ($passesFilter) {
                $evaluated[] = $member;
            }
        }

        // الترتيب
        usort($evaluated, function ($a, $b) use ($sortBy) {
            return match ($sortBy) {
                'join_date_asc' => strcmp((string) ($a->join_date ?? '9999'), (string) ($b->join_date ?? '9999')),
                'name_asc' => strcmp((string) $a->name, (string) $b->name),
                default => ($b->missing_months_count <=> $a->missing_months_count)
                    ?: ($b->only_var_months <=> $a->only_var_months)
                    ?: ($b->only_fixed_months <=> $a->only_fixed_months)
                    ?: ($a->id <=> $b->id),
            };
        });

        $allowedPerPage = [25, 50, 100, 250, 500, 1000, 5000];
        $perPageInput = (int) $request->input('per_page', 25);
        $totalFiltered = count($evaluated);
        $isPrintAll = $request->boolean('print_all');

        if ($isPrintAll) {
            $perPage = max(1, min(5000, $totalFiltered));
            $currentPage = 1;
        } else {
            $perPage = in_array($perPageInput, $allowedPerPage, true) ? $perPageInput : 25;
            $currentPage = max(1, (int) $request->input('page', 1));
        }

        $pageItems = array_slice($evaluated, ($currentPage - 1) * $perPage, $perPage);
        $includeDetailsInView = ! empty($pageItems)
            && (count($pageItems) <= 100 || ($request->boolean('with_details') && count($pageItems) <= 250));
        $detailsOmittedForSize = ! empty($pageItems) && ! $includeDetailsInView;

        foreach ($pageItems as $m) {
            $m->missing_full_list = [];
            $m->missing_fixed_only_list = [];
            $m->missing_var_only_list = [];
        }

        // المرحلة الثانية: جلب مصفوفة الشهور الدقيقة للأعضاء المعروضين (بحد أقصى آمن 100 أو 250 عند طلب التفاصيل)
        if ($includeDetailsInView) {
            $pageMemberIds = array_map(fn ($m) => (int) $m->id, $pageItems);
            $pageCsv = implode(',', $pageMemberIds);
            $yrWhere = $yearFilter !== null
                ? 'year = '.(int) $yearFilter
                : "year BETWEEN 1994 AND {$currentYear}";
            $typeExprFixed = $useDetailIndex
                ? 'subscription_detail_id IN ('.implode(',', $fixedDetailIds).')'
                : 'subscription_type_id IN ('.implode(',', $fixedTypeIds).')';
            $typeExprVar = $useDetailIndex
                ? 'subscription_detail_id IN ('.implode(',', $variableDetailIds).')'
                : 'subscription_type_id IN ('.implode(',', $variableTypeIds).')';

            $pageRows = DB::select("
                SELECT member_id,
                       (year * 100 + month) as ym,
                       MAX(CASE WHEN {$typeExprFixed} THEN 1 ELSE 0 END) as has_fixed,
                       MAX(CASE WHEN {$typeExprVar} THEN 1 ELSE 0 END) as has_var
                FROM monthly_subscriptions
                WHERE member_id IN ({$pageCsv}) AND {$yrWhere}
                GROUP BY member_id, year, month
            ");

            $byMemYm = [];
            foreach ($pageRows as $pr) {
                $byMemYm[(int) $pr->member_id][(int) $pr->ym] = [
                    'has_fixed' => ((int) $pr->has_fixed) === 1,
                    'has_var' => ((int) $pr->has_var) === 1,
                ];
            }

            foreach ($pageItems as $m) {
                $fullMissingByYear = [];
                $missingFixedOnlyByYear = [];
                $missingVarOnlyByYear = [];

                $preJoinCount = 0;
                $joinRawYm = (int) ($m->join_ym_raw ?? 199406);
                foreach ($byMemYm[$m->id] ?? [] as $ymKey => $_info) {
                    if ($ymKey < $joinRawYm) {
                        $preJoinCount++;
                    }
                }
                $m->pre_join_subs_count = $preJoinCount;

                $ws = (int) $m->effective_start_ym;
                $we = (int) $m->effective_end_ym;
                if ($ws > 0 && $ws <= $we) {
                    $curY = intdiv($ws, 100);
                    $curM = $ws % 100;
                    $endY = intdiv($we, 100);
                    $endM = $we % 100;
                    $leavesForMem = $paidLeavesByMember[$m->id] ?? [];

                    while ($curY < $endY || ($curY === $endY && $curM <= $endM)) {
                        $ym = ($curY * 100) + $curM;
                        $ymInfo = $byMemYm[$m->id][$ym] ?? null;

                        if ($ymInfo === null) {
                            $isCoveredLeave = false;
                            foreach ($leavesForMem as $lv) {
                                if ($ym >= $lv['start_ym'] && $ym <= $lv['end_ym']) {
                                    $isCoveredLeave = true;
                                    break;
                                }
                            }
                            if (! $isCoveredLeave) {
                                $fullMissingByYear[$curY][] = $curM;
                            }
                        } else {
                            if (! $ymInfo['has_fixed']) {
                                $missingFixedOnlyByYear[$curY][] = $curM;
                            }
                            if (! $ymInfo['has_var']) {
                                $missingVarOnlyByYear[$curY][] = $curM;
                            }
                        }

                        $curM++;
                        if ($curM > 12) {
                            $curM = 1;
                            $curY++;
                        }
                    }
                }

                $m->missing_full_list = $fullMissingByYear;
                $m->missing_fixed_only_list = $missingFixedOnlyByYear;
                $m->missing_var_only_list = $missingVarOnlyByYear;
            }
        }

        $members = new LengthAwarePaginator(
            $pageItems,
            $totalFiltered,
            $perPage,
            $currentPage,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $availableYears = range($currentYear, 1994);

        return view('reports.subscription_audit', compact(
            'members',
            'radarSummary',
            'departments',
            'availableYears',
            'yearFilter',
            'gapType',
            'sortBy',
            'perPage',
            'isPrintAll',
            'detailsOmittedForSize'
        ));
    }

    public function checksReport(Request $request)
    {
        $query = Check::select(
            'checks.*',
            DB::raw('COALESCE(NULLIF(checks.amount, 0), loans.requested_loan_amount, 0) as resolved_amount'),
            DB::raw("COALESCE(NULLIF(checks.beneficiary_name, ''), members.name) as resolved_beneficiary_name"),
            DB::raw('COALESCE(checks.writing_date, loans.check_issue_date) as resolved_issue_date'),
            DB::raw('COALESCE(checks.delivery_date, loans.check_delivery_date) as resolved_delivery_date'),
            DB::raw('COALESCE(checks.cashing_date, loans.check_cashing_date) as resolved_cashing_date')
        )
            ->with(['checkbook.bank'])
            ->leftJoin('loans', function ($join) {
                $join->on('checks.payable_id', '=', 'loans.id')
                    ->where('checks.payable_type', '=', Loan::class);
            })
            ->leftJoin('members', 'loans.member_id', '=', 'members.id')
            ->whereHas('checkbook', fn ($q) => $q->whereNull('book_number')->orWhere('book_number', '!=', 'HIST-DEFAULT'));

        if ($request->filled('status')) {
            if ($request->status === 'used') {
                $query->whereIn('checks.status', ['used', 'issued', 'handed_over', 'cashed']);
            } else {
                $query->where('checks.status', $request->status);
            }
        }
        if ($request->filled('check_number')) {
            $query->where('checks.check_number', 'like', '%'.trim((string) $request->check_number).'%');
        }
        if ($request->filled('checkbook_id')) {
            $query->where('checks.checkbook_id', $request->checkbook_id);
        }
        if ($request->filled('bank_id')) {
            $query->whereHas('checkbook', function ($q) use ($request) {
                $q->where('bank_id', $request->bank_id);
            });
        }

        $sortField = $request->input('sort_by', 'checks.check_number');
        $sortDirection = strtolower((string) $request->input('sort_dir', 'asc')) === 'desc' ? 'desc' : 'asc';

        $allowedSorts = [
            'checks.check_number',
            'checks.checkbook_id',
            'checks.status',
            'resolved_beneficiary_name',
            'resolved_amount',
            'resolved_issue_date',
            'resolved_delivery_date',
            'resolved_cashing_date',
        ];

        if ($sortField === 'checks.check_number') {
            $query->orderByRaw("CAST(checks.check_number AS UNSIGNED) {$sortDirection}, checks.id {$sortDirection}");
        } elseif (in_array($sortField, $allowedSorts, true)) {
            $query->orderBy($sortField, $sortDirection);
        }

        $checks = $query->paginate(20)->appends($request->all());

        $checkbooks = Checkbook::with('bank')
            ->where(fn ($q) => $q->whereNull('book_number')->orWhere('book_number', '!=', 'HIST-DEFAULT'))
            ->orderBy('book_number')
            ->get();
        $banks = Bank::orderBy('name')->get();

        return view('reports.checks', compact('checks', 'checkbooks', 'banks', 'sortField', 'sortDirection'));
    }

    public function checkbooksReport(Request $request)
    {
        $query = Checkbook::select('checkbooks.*', 'banks.name as bank_name')
            ->leftJoin('banks', 'checkbooks.bank_id', '=', 'banks.id')
            ->where(function ($q) {
                $q->whereNull('checkbooks.book_number')
                    ->orWhere('checkbooks.book_number', '!=', 'HIST-DEFAULT');
            })
            ->with('bank')
            ->withCount([
                'checks as total_checks',
                'checks as available_checks' => function ($query) {
                    $query->where('status', 'available');
                },
                'checks as used_checks' => function ($query) {
                    $query->whereIn('status', ['used', 'issued', 'handed_over', 'cashed']);
                },
                'checks as cancelled_checks' => function ($query) {
                    $query->where('status', 'cancelled');
                },
            ]);

        if ($request->filled('bank_id')) {
            $query->where('checkbooks.bank_id', $request->bank_id);
        }

        $sortField = $request->input('sort_by', 'checkbooks.id');
        $sortDirection = strtolower((string) $request->input('sort_dir', 'asc')) === 'desc' ? 'desc' : 'asc';

        $allowedSorts = [
            'checkbooks.id',
            'checkbooks.book_number',
            'bank_name',
            'checkbooks.start_check_number',
            'checkbooks.end_check_number',
            'total_checks',
            'available_checks',
            'used_checks',
            'cancelled_checks',
        ];

        if (in_array($sortField, $allowedSorts, true)) {
            $query->orderBy($sortField, $sortDirection);
        }

        $checkbooks = $query->paginate(15)->appends($request->all());
        $banks = Bank::orderBy('name')->get();

        return view('reports.checkbooks', compact('checkbooks', 'banks', 'sortField', 'sortDirection'));
    }

    // ==========================================
    // الدالة الجديدة: تقرير الفروق والمتأخرات
    // ==========================================
    public function subscriptionArrears(Request $request)
    {
        $targetYear = $request->filled('year') ? (int) $request->year : (int) date('Y');
        $targetMonth = $request->filled('month') ? (int) $request->month : (int) date('n');

        // جلب معرفات الأعضاء المسددين في هذا الشهر وتلك السنة
        $paidIds = DB::table('monthly_subscriptions')
            ->where('year', $targetYear)
            ->where('month', $targetMonth)
            ->where('is_paid', 1)
            ->distinct()
            ->pluck('member_id')
            ->toArray();

        // حصر الأعضاء النشطين غير المسددين
        $query = Member::whereNotIn('id', $paidIds)
            ->where(function ($q) {
                $q->whereNull('retirement_date')->orWhere('retirement_date', '>', now());
            });

        if ($request->filled('organization')) {
            $org = trim($request->organization);
            $query->where(function ($q) use ($org) {
                $q->where('organization', 'like', "%{$org}%")
                  ->orWhere('department', 'like', "%{$org}%");
            });
        }

        $totalArrears = (clone $query)->sum(DB::raw('basic_salary * (COALESCE(deduction_percentage, 6.0) / 100)'));

        $arrears = $query->orderBy('name')->paginate(50)->withQueryString();

        $arrears->getCollection()->transform(function ($m) use ($targetYear, $targetMonth) {
            $salary = (float) ($m->basic_salary ?: 2000.0);
            $rate = (float) ($m->deduction_percentage ?: 6.0);
            $amount = round($salary * ($rate / 100), 2);

            return (object) [
                'name' => $m->name,
                'national_id' => $m->national_id,
                'employee_id' => $m->employee_id,
                'organization' => $m->organization ?: ($m->department ?: 'الهيئة العامة للطرق والكباري'),
                'year' => $targetYear,
                'month' => sprintf('%02d', $targetMonth),
                'subscription_amount' => $amount,
                'is_paid' => 0,
            ];
        });

        return view('reports.subscription_arrears', compact('arrears', 'totalArrears'));
    }

    // ==========================================
    // مركز بناء التقارير المخصصة الشامل
    // ==========================================
    public static function getCustomReportModules(): array
    {
        return [
            'members' => [
                'name' => 'سجل الأعضاء وشؤون العضوية',
                'description' => 'بيانات المنتسبين، الأجور، تواريخ التعيين والاشتراك، والسن القانوني للإحالة للتقاعد.',
                'columns' => [
                    'code' => ['label' => 'كود العضو', 'default' => true],
                    'name' => ['label' => 'اسم العضو', 'default' => true],
                    'national_id' => ['label' => 'الرقم القومي', 'default' => true],
                    'department' => ['label' => 'جهة العمل / الإدارة', 'default' => true],
                    'basic_salary' => ['label' => 'الأجر الأساسي', 'default' => true, 'numeric' => true],
                    'birth_date' => ['label' => 'تاريخ الميلاد', 'default' => false],
                    'age' => ['label' => 'السن الحالي', 'default' => true],
                    'join_date' => ['label' => 'تاريخ الاشتراك بالصندوق', 'default' => true],
                    'retirement_date' => ['label' => 'تاريخ التقاعد (60 عاماً)', 'default' => true],
                    'is_seconded' => ['label' => 'الإجازة / الإعارة', 'default' => true],
                ],
            ],
            'loans' => [
                'name' => 'سجل القروض والتمويلات',
                'description' => 'القروض المصروفة، الأقساط الشهرية، المبالغ المسددة، والمتبقي من المحفظة.',
                'columns' => [
                    'id' => ['label' => 'رقم القرض', 'default' => true],
                    'member_name' => ['label' => 'اسم المستفيد', 'default' => true],
                    'member_national_id' => ['label' => 'الرقم القومي', 'default' => false],
                    'loan_amount' => ['label' => 'أصل القرض', 'default' => true, 'numeric' => true],
                    'profit_rate' => ['label' => 'الفائدة %', 'default' => false],
                    'total_amount' => ['label' => 'إجمالي القرض', 'default' => true, 'numeric' => true],
                    'installment_count' => ['label' => 'عدد الأقساط', 'default' => true],
                    'disbursement_date' => ['label' => 'تاريخ الصرف', 'default' => true],
                    'paid_amount' => ['label' => 'المسدد فعلياً', 'default' => true, 'numeric' => true],
                    'remaining_amount' => ['label' => 'الرصيد المتبقي', 'default' => true, 'numeric' => true],
                    'status' => ['label' => 'حالة القرض', 'default' => true],
                ],
            ],
            'subscriptions' => [
                'name' => 'سجل الاشتراكات الشهرية',
                'description' => 'تحصيلات واستقطاعات اشتراكات الأعضاء الدورية وسجل السداد.',
                'columns' => [
                    'member_name' => ['label' => 'اسم العضو', 'default' => true],
                    'national_id' => ['label' => 'الرقم القومي', 'default' => true],
                    'department' => ['label' => 'جهة العمل', 'default' => true],
                    'subscription_detail' => ['label' => 'بند الاستقطاع', 'default' => true],
                    'month_year' => ['label' => 'شهر / سنة', 'default' => true],
                    'basic_salary' => ['label' => 'الأجر الأساسي', 'default' => false, 'numeric' => true],
                    'deduction_percentage' => ['label' => 'النسبة %', 'default' => false],
                    'subscription_amount' => ['label' => 'قيمة الاشتراك', 'default' => true, 'numeric' => true],
                    'is_paid' => ['label' => 'حالة السداد', 'default' => true],
                    'paid_at' => ['label' => 'تاريخ السداد', 'default' => false],
                    'voucher_number' => ['label' => 'رقم السند', 'default' => false],
                    'notes' => ['label' => 'ملاحظات', 'default' => false],
                ],
            ],
            'vouchers' => [
                'name' => 'سجل السندات المالية (قبض وصرف)',
                'description' => 'حركات المقبوضات والمدفوعات ووسائل الدفع وتوزيع البنود.',
                'columns' => [
                    'voucher_number' => ['label' => 'رقم السند', 'default' => true],
                    'type' => ['label' => 'نوع السند', 'default' => true],
                    'voucher_date' => ['label' => 'تاريخ السند', 'default' => true],
                    'amount' => ['label' => 'المبلغ الإجمالي', 'default' => true, 'numeric' => true],
                    'payment_method' => ['label' => 'طريقة الدفع', 'default' => true],
                    'member_name' => ['label' => 'العضو / الجهة', 'default' => true],
                    'notes' => ['label' => 'البيان', 'default' => true],
                ],
            ],
            'claims' => [
                'name' => 'سجل الميزات التأمينية والمطالبات',
                'description' => 'مذكرات الصرف المعتمدة، حالات نهاية الخدمة والوفاة، المبالغ المصروفة.',
                'columns' => [
                    'claim_number' => ['label' => 'رقم المطالبة', 'default' => true],
                    'member_name' => ['label' => 'اسم العضو', 'default' => true],
                    'benefit_type' => ['label' => 'نوع الميزة', 'default' => true],
                    'exit_date' => ['label' => 'تاريخ الاستحقاق', 'default' => true],
                    'gross_amount' => ['label' => 'المبلغ الإجمالي', 'default' => true, 'numeric' => true],
                    'net_amount' => ['label' => 'الصافي المصروف', 'default' => true, 'numeric' => true],
                    'status' => ['label' => 'حالة الاعتماد', 'default' => true],
                ],
            ],
            'career_movements' => [
                'name' => 'سجل التتبع الوظيفي (إعارات وندب ونقل)',
                'description' => 'بيانات الحركات والتنقلات الوظيفية للأعضاء والإعارات الخارجية والانتدابات وتواريخ السريان.',
                'columns' => [
                    'member_name' => ['label' => 'اسم العضو', 'default' => true],
                    'national_id' => ['label' => 'الرقم القومي', 'default' => true],
                    'movement_type' => ['label' => 'نوع الحركة الوظيفية', 'default' => true],
                    'start_date' => ['label' => 'تاريخ البدء', 'default' => true],
                    'end_date' => ['label' => 'تاريخ الانتهاء', 'default' => true],
                    'destination_entity' => ['label' => 'جهة الإعارة / العمل', 'default' => true],
                    'from_dept' => ['label' => 'من إدارة', 'default' => false],
                    'to_dept' => ['label' => 'إلى إدارة', 'default' => true],
                    'notes' => ['label' => 'ملاحظات الحركة', 'default' => false],
                ],
            ],
            'salary_history' => [
                'name' => 'سجل الأجور الوظيفية والتاريخية للأعضاء',
                'description' => 'تاريخ وتدرج الأجور الأساسية والوظيفية المسجلة لكل عضو عبر الفترات المختلفة ومسببات التعديل.',
                'columns' => [
                    'member_name' => ['label' => 'اسم العضو', 'default' => true],
                    'national_id' => ['label' => 'الرقم القومي', 'default' => true],
                    'department' => ['label' => 'جهة العمل', 'default' => true],
                    'title' => ['label' => 'المسمى / البيان', 'default' => true],
                    'basic_salary' => ['label' => 'الأجر الأساسي', 'default' => true, 'numeric' => true],
                    'effective_date' => ['label' => 'تاريخ السريان', 'default' => true],
                    'reason' => ['label' => 'سبب التعديل / القرار', 'default' => false],
                    'notes' => ['label' => 'ملاحظات الأجر', 'default' => false],
                ],
            ],
        ];
    }

    public function customBuilder(Request $request)
    {
        $data = $this->buildCustomReportData($request);

        return view('reports.custom_builder', $data);
    }

    public function generateCustomReport(Request $request)
    {
        $data = $this->buildCustomReportData($request);

        return view('reports.custom_builder', $data);
    }

    public function printCustomReport(Request $request)
    {
        $data = $this->buildCustomReportData($request);

        return view('reports.custom_print', $data);
    }

    public function exportMemberDatesAuditExcel()
    {
        $filePath = storage_path('app/reports/تقرير_تدقيق_تواريخ_التعيين_والاشتراك_256_عضوا.xlsx');
        if (!file_exists($filePath)) {
            \Illuminate\Support\Facades\Artisan::call('sanad:audit-and-fix-member-dates', ['--dry-run' => true]);
        }

        if (!file_exists($filePath)) {
            abort(404, 'ملف تقرير التدقيق غير موجود حالياً.');
        }

        return response()->download($filePath, 'تقرير_تدقيق_تواريخ_التعيين_والاشتراك_256_عضوا.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function exportCustomReport(Request $request)
    {
        $data = $this->buildCustomReportData($request);
        $selectedColumns = $data['selectedColumns'];
        $rows = $data['rows'];
        $moduleInfo = $data['moduleInfo'];

        $filename = 'تقرير_'.str_replace(' ', '_', $moduleInfo['name']).'_'.date('Ymd_His').'.csv';

        $callback = function () use ($selectedColumns, $rows) {
            $file = fopen('php://output', 'w');
            // Write UTF-8 BOM so Excel opens Arabic correctly
            fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));

            // Header row
            $header = [];
            foreach ($selectedColumns as $colKey => $colDef) {
                $header[] = $colDef['label'];
            }
            fputcsv($file, $header);

            // Data rows with Formula Injection neutralization (RPT-05)
            foreach ($rows as $row) {
                $line = [];
                foreach ($selectedColumns as $colKey => $colDef) {
                    $val = (string) ($row[$colKey] ?? '');
                    $trimmed = trim($val);
                    if ($trimmed !== '' && in_array(substr($trimmed, 0, 1), ['=', '+', '-', '@', "\t", "\r"], true) && ! is_numeric($trimmed)) {
                        $val = "'".$val;
                    }
                    $line[] = $val;
                }
                fputcsv($file, $line);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    protected function buildCustomReportData(Request $request): array
    {
        $modules = self::getCustomReportModules();
        $selectedModuleKey = $request->input('module', 'members');
        if (! isset($modules[$selectedModuleKey])) {
            $selectedModuleKey = 'members';
        }
        $moduleInfo = $modules[$selectedModuleKey];

        // Selected columns
        $requestedCols = $request->input('columns', []);
        $selectedColumns = [];
        if (! empty($requestedCols) && is_array($requestedCols)) {
            foreach ($requestedCols as $key) {
                if (isset($moduleInfo['columns'][$key])) {
                    $selectedColumns[$key] = $moduleInfo['columns'][$key];
                }
            }
        }
        if (empty($selectedColumns)) {
            foreach ($moduleInfo['columns'] as $k => $c) {
                if ($c['default'] ?? false) {
                    $selectedColumns[$k] = $c;
                }
            }
        }

        $departmentFilter = $request->input('department');
        $statusFilter = $request->input('status');
        $search = $request->input('search');
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');
        $yearFilter = $request->filled('year') ? (int) $request->input('year') : null;
        $availableSummaryYears = [];
        $breakdownEffectiveYear = null;

        $orientation = $request->input('orientation', 'landscape');
        if (! in_array($orientation, ['landscape', 'portrait'], true)) {
            $orientation = 'landscape';
        }

        $defaultPerPage = ($orientation === 'landscape') ? 20 : 28;
        $perPage = (int) $request->input('per_page', $defaultPerPage);
        if ($perPage < 5 || $perPage > 100) {
            $perPage = $defaultPerPage;
        }

        $rows = [];
        $totals = [];
        foreach ($selectedColumns as $k => $col) {
            if ($col['numeric'] ?? false) {
                $totals[$k] = 0.0;
            }
        }

        $isExecution = $request->isMethod('post')
            || $request->filled('generate')
            || $request->routeIs('reports.custom_builder.generate')
            || $request->routeIs('reports.custom_builder.export')
            || $request->routeIs('reports.custom_builder.print')
            || $request->filled('search')
            || $request->filled('department')
            || $request->filled('status')
            || $request->filled('date_from')
            || $request->filled('date_to')
            || $request->filled('year')
            || $request->filled('member_id')
            || $request->filled('page');

        $isSubSummaryOnly = $selectedModuleKey === 'subscriptions'
            && (
                $request->input('report_type') === 'summary'
                || (! $request->filled('report_type') && ! $search && ! $request->filled('member_id') && ! $request->has('columns'))
            )
            && ! $request->routeIs('reports.custom_builder.export');

        $hasGenerated = $isExecution;

        if ($isExecution) {
            switch ($selectedModuleKey) {
            case 'members':
                $q = Member::query();
                if ($departmentFilter) {
                    $q->where('department', $departmentFilter);
                }
                if ($statusFilter === 'seconded') {
                    $q->where('is_seconded', true);
                }
                if ($statusFilter === 'active') {
                    $q->where('is_seconded', false);
                }
                if ($search) {
                    $q->where(function ($sq) use ($search) {
                        $sq->where('name', 'like', "%{$search}%")
                            ->orWhere('national_id', 'like', "%{$search}%")
                            ->orWhere('employee_id', 'like', "%{$search}%");
                    });
                }
                if ($dateFrom) {
                    $q->whereDate('join_date', '>=', $dateFrom);
                }
                if ($dateTo) {
                    $q->whereDate('join_date', '<=', $dateTo);
                }

                $items = $q->orderBy('name')->get();
                foreach ($items as $m) {
                    $birth = $m->birth_date ? Carbon::parse($m->birth_date) : null;
                    $row = [
                        'code' => $m->code ?: (string) $m->id,
                        'name' => $m->name,
                        'national_id' => $m->national_id ?: '---',
                        'department' => $m->department ?: 'عام',
                        'basic_salary' => (float) $m->basic_salary,
                        'birth_date' => $birth ? $birth->format('Y-m-d') : '---',
                        'age' => $birth ? (int) $birth->age : '---',
                        'join_date' => $m->join_date ? Carbon::parse($m->join_date)->format('Y-m-d') : '---',
                        'retirement_date' => $birth ? $birth->copy()->addYears(60)->format('Y-m-d') : '---',
                        'is_seconded' => $m->is_seconded ? 'إجازة / إعارة' : 'على رأس العمل',
                    ];
                    foreach ($totals as $k => $val) {
                        $totals[$k] += (float) ($row[$k] ?? 0);
                    }
                    $rows[] = $row;
                }
                break;

            case 'loans':
                $q = Loan::with(['member:id,name,national_id'])
                    ->withCount('installments')
                    ->withSum(['installments as paid_sum' => fn ($sq) => $sq->where('status', 'paid')], 'paid_amount');
                if ($statusFilter) {
                    $q->where('status', $statusFilter);
                }
                if ($search) {
                    $q->whereHas('member', function ($sq) use ($search) {
                        $sq->where('name', 'like', "%{$search}%")
                            ->orWhere('national_id', 'like', "%{$search}%");
                    });
                }
                if ($dateFrom) {
                    $q->whereDate('disbursement_date', '>=', $dateFrom);
                }
                if ($dateTo) {
                    $q->whereDate('disbursement_date', '<=', $dateTo);
                }

                $items = $q->latest('id')->get();
                foreach ($items as $l) {
                    $paid = (float) ($l->paid_sum ?? 0);
                    $total = (float) ($l->total_amount ?? $l->loan_amount);
                    $rem = max(0, $total - $paid);
                    $row = [
                        'id' => '#'.$l->id,
                        'member_name' => $l->member?->name ?? '---',
                        'member_national_id' => $l->member?->national_id ?? '---',
                        'loan_amount' => (float) $l->loan_amount,
                        'profit_rate' => ($l->profit_rate ?? 0).'%',
                        'total_amount' => $total,
                        'installment_count' => (int) ($l->installment_count ?? $l->installments_count),
                        'disbursement_date' => $l->disbursement_date ? Carbon::parse($l->disbursement_date)->format('Y-m-d') : '---',
                        'paid_amount' => $paid,
                        'remaining_amount' => $rem,
                        'status' => $l->status,
                    ];
                    foreach ($totals as $k => $val) {
                        $totals[$k] += (float) ($row[$k] ?? 0);
                    }
                    $rows[] = $row;
                }
                break;

            case 'subscriptions':
                $q = MonthlySubscription::with(['member', 'subscriptionType', 'subscriptionDetail', 'voucher']);
                if ($request->filled('member_id')) {
                    $q->where('member_id', (int) $request->input('member_id'));
                }
                if ($statusFilter === 'paid') {
                    $q->where('is_paid', 1);
                }
                if ($statusFilter === 'unpaid') {
                    $targetYear = $yearFilter ?: (int) date('Y');
                    $paidMemberIds = DB::table('monthly_subscriptions')
                        ->where('year', $targetYear)
                        ->where('is_paid', 1)
                        ->distinct()
                        ->pluck('member_id')
                        ->toArray();

                    $delinquentQ = Member::whereNotIn('id', $paidMemberIds)
                        ->where(function ($sq) {
                            $sq->whereNull('retirement_date')->orWhere('retirement_date', '>', now());
                        });

                    if ($departmentFilter) {
                        $delinquentQ->where('department', $departmentFilter);
                    }
                    if ($search) {
                        $delinquentQ->where(function ($sq) use ($search) {
                            $sq->where('name', 'like', "%{$search}%")
                                ->orWhere('national_id', 'like', "%{$search}%")
                                ->orWhere('employee_id', 'like', "%{$search}%")
                                ->orWhere('code', 'like', "%{$search}%");
                        });
                    }

                    $unpaidList = $delinquentQ->orderBy('name')->limit(500)->get();
                    foreach ($unpaidList as $um) {
                        $salary = (float) ($um->basic_salary ?: 2000.0);
                        $rate = (float) ($um->deduction_percentage ?: 6.0);
                        $subAmt = round($salary * ($rate / 100), 2);
                        $row = [
                            'member_name' => $um->name,
                            'national_id' => $um->national_id ?: '---',
                            'department' => $um->department ?: ($um->organization ?: 'الهيئة'),
                            'subscription_detail' => 'اشتراك غير مسدد',
                            'month_year' => $targetYear . ' (متأخرات)',
                            'basic_salary' => $salary,
                            'deduction_percentage' => $rate . '%',
                            'subscription_amount' => $subAmt,
                            'is_paid' => 'غير مسدد',
                            'paid_at' => '---',
                            'voucher_number' => '---',
                            'notes' => 'متأخرات اشتراكات لعام ' . $targetYear,
                        ];
                        foreach ($totals as $k => $val) {
                            $totals[$k] += (float) ($row[$k] ?? 0);
                        }
                        $rows[] = $row;
                    }
                    break;
                }
                if ($departmentFilter) {
                    $q->whereHas('member', function ($sq) use ($departmentFilter) {
                        $sq->where('department', $departmentFilter);
                    });
                }
                if ($search) {
                    $q->whereHas('member', function ($sq) use ($search) {
                        $sq->where('name', 'like', "%{$search}%")
                            ->orWhere('national_id', 'like', "%{$search}%")
                            ->orWhere('employee_id', 'like', "%{$search}%")
                            ->orWhere('code', 'like', "%{$search}%");
                    });
                }
                $applySubDates = function ($query) use ($dateFrom, $dateTo, $yearFilter) {
                    if ($yearFilter) {
                        $query->where('year', $yearFilter);
                    }
                    if ($dateFrom) {
                        $fromCarbon = Carbon::parse($dateFrom);
                        $fromYm = (int) $fromCarbon->format('Y') * 100 + (int) $fromCarbon->format('m');
                        $query->where(function ($dq) use ($dateFrom, $fromYm) {
                            $dq->whereDate('deduction_date', '>=', $dateFrom)
                                ->orWhere(function ($sq) use ($fromYm) {
                                    $sq->whereNull('deduction_date')
                                        ->whereRaw('(year * 100 + month) >= ?', [$fromYm]);
                                });
                        });
                    }
                    if ($dateTo) {
                        $toCarbon = Carbon::parse($dateTo);
                        $toYm = (int) $toCarbon->format('Y') * 100 + (int) $toCarbon->format('m');
                        $query->where(function ($dq) use ($dateTo, $toYm) {
                            $dq->whereDate('deduction_date', '<=', $dateTo)
                                ->orWhere(function ($sq) use ($toYm) {
                                    $sq->whereNull('deduction_date')
                                        ->whereRaw('(year * 100 + month) <= ?', [$toYm]);
                                });
                        });
                    }
                };

                $applySubDates($q);

                $isMemberTargeted = (bool) ($search || $request->filled('member_id'));
                if ($isSubSummaryOnly) {
                    $items = collect();
                } elseif ($isMemberTargeted) {
                    $items = $q->orderBy('year', 'desc')->orderBy('month', 'desc')->orderBy('id', 'asc')->get();
                } else {
                    $items = $q->orderBy('year', 'desc')->orderBy('month', 'desc')->orderBy('id', 'asc')->limit(1000)->get();
                }

                foreach ($items as $s) {
                    $row = [
                        'member_name' => $s->member?->name ?? '---',
                        'national_id' => $s->member?->national_id ?? '---',
                        'department' => $s->member?->department ?? 'عام',
                        'subscription_detail' => $s->subscriptionDetail?->name ?? ($s->subscriptionType?->name ?? 'اشتراك شهري'),
                        'month_year' => $s->month.'/'.$s->year,
                        'basic_salary' => (float) ($s->basic_salary ?? ($s->member?->basic_salary ?? 0)),
                        'deduction_percentage' => $s->deduction_percentage ? $s->deduction_percentage.'%' : '---',
                        'subscription_amount' => (float) $s->subscription_amount,
                        'is_paid' => $s->is_paid ? 'مسدد' : 'غير مسدد',
                        'paid_at' => $s->paid_at ? Carbon::parse($s->paid_at)->format('Y-m-d') : '---',
                        'voucher_number' => $s->voucher?->voucher_number ?? '---',
                        'notes' => $s->notes ?? '---',
                        'member_id' => $s->member_id,
                        'year' => (int) $s->year,
                        'month' => (int) $s->month,
                    ];
                    foreach ($totals as $k => $val) {
                        $totals[$k] += (float) ($row[$k] ?? 0);
                    }
                    $rows[] = $row;
                }
                break;

            case 'vouchers':
                $q = Voucher::with(['member', 'items']);
                if ($statusFilter) {
                    $q->where('type', $statusFilter);
                }
                if ($dateFrom) {
                    $q->whereDate('voucher_date', '>=', $dateFrom);
                }
                if ($dateTo) {
                    $q->whereDate('voucher_date', '<=', $dateTo);
                }
                if ($search) {
                    $q->where(function ($sq) use ($search) {
                        $sq->where('voucher_number', 'like', "%{$search}%")
                            ->orWhere('notes', 'like', "%{$search}%");
                    });
                }

                $items = $q->latest('voucher_date')->get();
                foreach ($items as $v) {
                    $row = [
                        'voucher_number' => $v->voucher_number,
                        'type' => $v->type === 'receipt' ? 'قبض' : 'صرف',
                        'voucher_date' => $v->voucher_date ? Carbon::parse($v->voucher_date)->format('Y-m-d') : '---',
                        'amount' => (float) $v->amount,
                        'payment_method' => payment_method_label($v->payment_method),
                        'member_name' => $v->member?->name ?? 'عام',
                        'notes' => $v->notes ?? '---',
                    ];
                    foreach ($totals as $k => $val) {
                        $totals[$k] += (float) ($row[$k] ?? 0);
                    }
                    $rows[] = $row;
                }
                break;

            case 'claims':
                $q = BenefitClaim::with('member');
                if ($statusFilter) {
                    $q->where('status', $statusFilter);
                }
                if ($dateFrom) {
                    $q->whereDate('settlement_date', '>=', $dateFrom);
                }
                if ($dateTo) {
                    $q->whereDate('settlement_date', '<=', $dateTo);
                }
                if ($search) {
                    $q->whereHas('member', function ($sq) use ($search) {
                        $sq->where('name', 'like', "%{$search}%")
                            ->orWhere('national_id', 'like', "%{$search}%");
                    });
                }

                $items = $q->latest('id')->get();
                foreach ($items as $c) {
                    $gross = (float) ($c->calculated_amount ?? $c->gross_amount ?? 0);
                    $net = (float) ($c->final_amount ?? $c->calculated_amount ?? 0);
                    $row = [
                        'claim_number' => $c->claim_number ?? ('#'.$c->id),
                        'member_name' => $c->member?->name ?? '---',
                        'benefit_type' => $c->case_type_name ?? $c->reason ?? 'ميزة تأمينية',
                        'exit_date' => $c->settlement_date ? Carbon::parse($c->settlement_date)->format('Y-m-d') : '---',
                        'gross_amount' => $gross,
                        'net_amount' => $net,
                        'status' => $c->status,
                    ];
                    foreach ($totals as $k => $val) {
                        $totals[$k] += (float) ($row[$k] ?? 0);
                    }
                    $rows[] = $row;
                }
                break;

            case 'career_movements':
                $q = MemberCareerMovement::with(['member', 'fromDepartment', 'toDepartment']);
                if ($statusFilter) {
                    $q->where('movement_type', $statusFilter);
                }
                if ($dateFrom) {
                    $q->whereDate('start_date', '>=', $dateFrom);
                }
                if ($dateTo) {
                    $q->whereDate('start_date', '<=', $dateTo);
                }
                if ($search) {
                    $q->where(function ($sq) use ($search) {
                        $sq->where('destination_entity', 'like', "%{$search}%")
                            ->orWhere('notes', 'like', "%{$search}%")
                            ->orWhereHas('member', function ($mq) use ($search) {
                                $mq->where('name', 'like', "%{$search}%")
                                    ->orWhere('national_id', 'like', "%{$search}%");
                            });
                    });
                }

                $items = $q->latest('start_date')->get();
                foreach ($items as $cm) {
                    $row = [
                        'member_name' => $cm->member?->name ?? '---',
                        'national_id' => $cm->member?->national_id ?? '---',
                        'movement_type' => $cm->movement_type_name,
                        'start_date' => $cm->start_date ? Carbon::parse($cm->start_date)->format('Y-m-d') : '---',
                        'end_date' => $cm->end_date ? Carbon::parse($cm->end_date)->format('Y-m-d') : 'مستمر / غير محدد',
                        'destination_entity' => $cm->destination_entity ?? '---',
                        'from_dept' => $cm->fromDepartment?->name ?? '---',
                        'to_dept' => $cm->toDepartment?->name ?? '---',
                        'notes' => $cm->notes ?? '---',
                    ];
                    $rows[] = $row;
                }
                break;

            case 'salary_history':
                $q = DB::table('member_salaries')
                    ->leftJoin('members', 'member_salaries.member_id', '=', 'members.id')
                    ->select([
                        'member_salaries.title',
                        'member_salaries.basic_salary',
                        'member_salaries.effective_date',
                        'member_salaries.salary_date',
                        'member_salaries.reason',
                        'member_salaries.notes',
                        'members.name as member_name',
                        'members.national_id as national_id',
                        'members.department as department',
                    ]);
                if ($dateFrom) {
                    $q->whereDate('member_salaries.effective_date', '>=', $dateFrom);
                }
                if ($dateTo) {
                    $q->whereDate('member_salaries.effective_date', '<=', $dateTo);
                }
                if ($search) {
                    $q->where(function ($sq) use ($search) {
                        $sq->where('member_salaries.title', 'like', "%{$search}%")
                            ->orWhere('member_salaries.reason', 'like', "%{$search}%")
                            ->orWhere('members.name', 'like', "%{$search}%")
                            ->orWhere('members.national_id', 'like', "%{$search}%");
                    });
                }

                $items = $q->orderByDesc('member_salaries.effective_date')->cursor();
                foreach ($items as $ms) {
                    $rawDate = $ms->effective_date ?: $ms->salary_date;
                    $row = [
                        'member_name' => $ms->member_name ?? '---',
                        'national_id' => $ms->national_id ?? '---',
                        'department' => $ms->department ?? 'عام',
                        'title' => $ms->title ?? 'أجر أساسي',
                        'basic_salary' => (float) $ms->basic_salary,
                        'effective_date' => $rawDate ? substr((string) $rawDate, 0, 10) : '---',
                        'reason' => $ms->reason ?? '---',
                        'notes' => $ms->notes ?? '---',
                    ];
                    foreach ($totals as $k => $val) {
                        $totals[$k] += (float) ($row[$k] ?? 0);
                    }
                    $rows[] = $row;
                }
                break;
            }
        }

        $departments = Member::whereNotNull('department')->where('department', '!=', '')->distinct()->orderBy('department')->pluck('department');

        $targetMember = null;
        $memberSummary = null;
        $matrixByMonth = [];
        $matrixGroupedByYear = [];
        $uniqueDetailNames = [];
        $matrixYearTotals = [];
        $yearlySummaries = [];
        $missingMonths = [];
        $groupedByYear = [];
        $groupedRowsByMember = [];

        $reportType = $request->input('report_type');
        $activeLayout = $request->input('layout');

        // Summary containers
        $summaryMonthlyByYear = [];
        $summaryPivotByYear = [];
        $summaryBreakdownByYear = [];
        $summaryEntities = [];
        $standardItemHeaders = [
            'ثابت الوظيفي',
            'متغير الوظيفي',
            'الدفعة',
            'السهر',
            'متغير1',
            'متغير2',
            'متغير3',
            'متغير4',
            'خصم سنوات سابقة',
            'اشتراك جديد',
            'إجازة بدون مرتب',
        ];

        if ($isExecution && $selectedModuleKey === 'subscriptions') {
            // Helper detail mapping closures
            $allDetails = SubscriptionDetail::all()->keyBy('id');
            $getDetailLabel = function ($detailId, $fallbackName = null) use ($allDetails) {
                if ($fallbackName) {
                    if ($fallbackName === 'المرتب الاساسي') return 'ثابت الوظيفي';
                    if ($fallbackName === 'المرتب المتغير') return 'متغير الوظيفي';
                    if ($fallbackName === 'سداد سنوات سابقة') return 'خصم سنوات سابقة';
                    return $fallbackName;
                }
                $dName = $allDetails[$detailId]->name ?? null;
                if ($dName) {
                    if ($dName === 'المرتب الاساسي') return 'ثابت الوظيفي';
                    if ($dName === 'المرتب المتغير') return 'متغير الوظيفي';
                    if ($dName === 'سداد سنوات سابقة') return 'خصم سنوات سابقة';
                    return $dName;
                }
                return match ((int) $detailId) {
                    1 => 'ثابت الوظيفي',
                    5 => 'متغير الوظيفي',
                    7 => 'الدفعة',
                    8 => 'السهر',
                    12 => 'متغير1',
                    13 => 'متغير2',
                    14 => 'متغير3',
                    15 => 'متغير4',
                    4 => 'خصم سنوات سابقة',
                    2 => 'اشتراك جديد',
                    3 => 'إجازة بدون مرتب',
                    default => "بند {$detailId}"
                };
            };
            $isDetailFixed = function ($detailId, $typeId = null) use ($allDetails) {
                if (in_array((int) $detailId, [1, 2, 3, 4], true)) {
                    return true;
                }
                if (in_array((int) $detailId, [5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15], true)) {
                    return false;
                }
                if ($typeId == 2) {
                    return true;
                }
                if ($typeId == 1) {
                    return false;
                }

                return ($allDetails[$detailId]->subscription_type_id ?? 1) == 2;
            };

            // Detect target member if any
            if ($request->filled('member_id')) {
                $targetMember = Member::find($request->input('member_id'));
            } elseif ($search) {
                $matchedMembers = Member::where('name', 'like', "%{$search}%")
                    ->orWhere('national_id', 'like', "%{$search}%")
                    ->orWhere('employee_id', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->take(2)
                    ->get();
                if ($matchedMembers->count() === 1) {
                    $targetMember = $matchedMembers->first();
                } else {
                    // Try exact starts with name or code
                    $startsWith = Member::where('name', 'like', "{$search}%")
                        ->orWhere('national_id', $search)
                        ->orWhere('employee_id', $search)
                        ->get();
                    if ($startsWith->count() === 1) {
                        $targetMember = $startsWith->first();
                    }
                }
            }

            if (! $targetMember && ! empty($rows)) {
                $uniqueMemberIds = collect($rows)->pluck('member_id')->filter()->unique();
                if ($uniqueMemberIds->count() === 1) {
                    $targetMember = Member::find($uniqueMemberIds->first());
                } elseif ($uniqueMemberIds->count() > 1 && $search) {
                    $startsWith = Member::whereIn('id', $uniqueMemberIds)
                        ->where('name', 'like', "{$search}%")
                        ->first();
                    if ($startsWith) {
                        $targetMember = $startsWith;
                    }
                }
            }

            // Determine reportType
            if (! $reportType) {
                if ($targetMember || $search || $request->filled('member_id') || $request->has('columns')) {
                    $reportType = 'detailed';
                } else {
                    $reportType = 'summary';
                }
            }

            // Determine activeLayout
            if ($reportType === 'summary') {
                if (! in_array($activeLayout, ['summary_monthly', 'summary_pivot', 'summary_breakdown'], true)) {
                    $activeLayout = 'summary_monthly';
                }
            } else {
                if (! in_array($activeLayout, ['matrix', 'detailed_items', 'condensed', 'annual', 'chronological', 'table'], true)) {
                    $activeLayout = 'matrix';
                }
            }

            // Compute Summary Aggregations (فقط عند طلب التقرير الإجمالي وحسب النمط النشط منعاً لتضخم الذاكرة والـ HTML)
            if ($reportType === 'summary') {
                $availableSummaryYears = MonthlySubscription::query()
                    ->select('year')
                    ->distinct()
                    ->orderBy('year', 'desc')
                    ->pluck('year')
                    ->map(fn ($y) => (int) $y)
                    ->values()
                    ->all();

                $sumBaseQuery = MonthlySubscription::query()
                    ->when($statusFilter === 'paid', fn ($sq) => $sq->where('is_paid', 1))
                    ->when($statusFilter === 'unpaid', fn ($sq) => $sq->where('is_paid', 0));

                if ($departmentFilter) {
                    $sumBaseQuery->whereHas('member', fn ($mq) => $mq->where('department', $departmentFilter)->orWhere('organization', $departmentFilter));
                }
                if (isset($applySubDates)) {
                    $applySubDates($sumBaseQuery);
                }

                // 1. Monthly Fund Summary by Components (Screenshot 2)
                if ($activeLayout === 'summary_monthly') {
                    $rawMonthlyRows = (clone $sumBaseQuery)
                        ->selectRaw('year, month, subscription_detail_id, subscription_type_id, SUM(subscription_amount) as total_amt')
                        ->groupBy('year', 'month', 'subscription_detail_id', 'subscription_type_id')
                        ->get();

                    foreach ($rawMonthlyRows as $r) {
                        $y = (int) $r->year;
                        $m = (int) $r->month;
                        $dId = (int) $r->subscription_detail_id;
                        $tId = (int) $r->subscription_type_id;
                        $amt = (float) $r->total_amt;
                        $label = $getDetailLabel($dId);
                        $isFixed = $isDetailFixed($dId, $tId);

                        if (! in_array($label, $standardItemHeaders, true)) {
                            $standardItemHeaders[] = $label;
                        }

                        if (! isset($summaryMonthlyByYear[$y])) {
                            $summaryMonthlyByYear[$y] = [
                                'year' => $y,
                                'months' => [],
                                'year_items' => [],
                                'year_fixed_total' => 0.0,
                                'year_variable_total' => 0.0,
                                'year_grand_total' => 0.0,
                            ];
                            for ($i = 1; $i <= 12; $i++) {
                                $summaryMonthlyByYear[$y]['months'][$i] = [
                                    'month' => $i,
                                    'items' => [],
                                    'fixed_total' => 0.0,
                                    'variable_total' => 0.0,
                                    'month_total' => 0.0,
                                    'has_data' => false,
                                ];
                            }
                        }

                        $summaryMonthlyByYear[$y]['months'][$m]['items'][$label] = ($summaryMonthlyByYear[$y]['months'][$m]['items'][$label] ?? 0.0) + $amt;
                        $summaryMonthlyByYear[$y]['months'][$m]['month_total'] += $amt;
                        $summaryMonthlyByYear[$y]['months'][$m]['has_data'] = true;
                        if ($isFixed) {
                            $summaryMonthlyByYear[$y]['months'][$m]['fixed_total'] += $amt;
                            $summaryMonthlyByYear[$y]['year_fixed_total'] += $amt;
                        } else {
                            $summaryMonthlyByYear[$y]['months'][$m]['variable_total'] += $amt;
                            $summaryMonthlyByYear[$y]['year_variable_total'] += $amt;
                        }
                        $summaryMonthlyByYear[$y]['year_items'][$label] = ($summaryMonthlyByYear[$y]['year_items'][$label] ?? 0.0) + $amt;
                        $summaryMonthlyByYear[$y]['year_grand_total'] += $amt;
                    }
                    krsort($summaryMonthlyByYear);
                }

                // 2. Department Monthly Pivot & Breakdown (Screenshots 3 & 4)
                if (in_array($activeLayout, ['summary_pivot', 'summary_breakdown'], true)) {
                    $entityQuery = (clone $sumBaseQuery);
                    if ($activeLayout === 'summary_breakdown' && ! $yearFilter && ! $dateFrom && ! $dateTo && ! $request->boolean('all_years') && ! empty($availableSummaryYears)) {
                        $breakdownEffectiveYear = (int) $availableSummaryYears[0];
                        $entityQuery->where('monthly_subscriptions.year', $breakdownEffectiveYear);
                    }

                    $rawEntityRows = $entityQuery
                        ->join('members', 'monthly_subscriptions.member_id', '=', 'members.id')
                        ->selectRaw('
                            monthly_subscriptions.year,
                            monthly_subscriptions.month,
                            CASE 
                                WHEN members.department LIKE \'%مديرية%\' OR members.department LIKE \'%معهد%\' THEN members.department 
                                WHEN members.organization IS NOT NULL AND members.organization != \'\' THEN members.organization 
                                ELSE COALESCE(NULLIF(members.department, \'\'), \'الادارة العامة\')
                            END as entity_name,
                            monthly_subscriptions.subscription_detail_id,
                            monthly_subscriptions.subscription_type_id,
                            SUM(monthly_subscriptions.subscription_amount) as total_amt
                        ')
                        ->groupBy('monthly_subscriptions.year', 'monthly_subscriptions.month', 'entity_name', 'monthly_subscriptions.subscription_detail_id', 'monthly_subscriptions.subscription_type_id')
                        ->get();

                    $allEntitiesSet = [];
                    foreach ($rawEntityRows as $r) {
                        $y = (int) $r->year;
                        $m = (int) $r->month;
                        $entity = trim($r->entity_name) ?: 'الادارة العامة';
                        $allEntitiesSet[$entity] = true;
                        $amt = (float) $r->total_amt;
                        $dId = (int) $r->subscription_detail_id;
                        $tId = (int) $r->subscription_type_id;
                        $label = $getDetailLabel($dId);
                        $isFixed = $isDetailFixed($dId, $tId);

                        if (! in_array($label, $standardItemHeaders, true)) {
                            $standardItemHeaders[] = $label;
                        }

                        // Pivot setup (Screenshot 4)
                        if ($activeLayout === 'summary_pivot') {
                            if (! isset($summaryPivotByYear[$y])) {
                                $summaryPivotByYear[$y] = [
                                    'year' => $y,
                                    'matrix' => [],
                                    'month_totals' => array_fill(1, 12, 0.0),
                                    'entity_totals' => [],
                                    'grand_total' => 0.0,
                                ];
                                for ($i = 1; $i <= 12; $i++) {
                                    $summaryPivotByYear[$y]['matrix'][$i] = [];
                                }
                            }
                            $summaryPivotByYear[$y]['matrix'][$m][$entity] = ($summaryPivotByYear[$y]['matrix'][$m][$entity] ?? 0.0) + $amt;
                            $summaryPivotByYear[$y]['month_totals'][$m] += $amt;
                            $summaryPivotByYear[$y]['entity_totals'][$entity] = ($summaryPivotByYear[$y]['entity_totals'][$entity] ?? 0.0) + $amt;
                            $summaryPivotByYear[$y]['grand_total'] += $amt;
                        }

                        // Breakdown setup (Screenshot 3)
                        if ($activeLayout === 'summary_breakdown') {
                            if (! isset($summaryBreakdownByYear[$y])) {
                                $summaryBreakdownByYear[$y] = [
                                    'year' => $y,
                                    'months' => [],
                                    'year_grand_total' => 0.0,
                                ];
                            }
                            if (! isset($summaryBreakdownByYear[$y]['months'][$m])) {
                                $summaryBreakdownByYear[$y]['months'][$m] = [
                                    'month' => $m,
                                    'entities' => [],
                                    'month_subtotal' => 0.0,
                                    'month_fixed_subtotal' => 0.0,
                                    'month_variable_subtotal' => 0.0,
                                    'item_subtotals' => [],
                                ];
                            }
                            if (! isset($summaryBreakdownByYear[$y]['months'][$m]['entities'][$entity])) {
                                $summaryBreakdownByYear[$y]['months'][$m]['entities'][$entity] = [
                                    'entity_name' => $entity,
                                    'items' => [],
                                    'fixed_total' => 0.0,
                                    'variable_total' => 0.0,
                                    'total' => 0.0,
                                ];
                            }
                            $summaryBreakdownByYear[$y]['months'][$m]['entities'][$entity]['items'][$label] =
                                ($summaryBreakdownByYear[$y]['months'][$m]['entities'][$entity]['items'][$label] ?? 0.0) + $amt;
                            $summaryBreakdownByYear[$y]['months'][$m]['entities'][$entity]['total'] += $amt;
                            $summaryBreakdownByYear[$y]['months'][$m]['month_subtotal'] += $amt;
                            $summaryBreakdownByYear[$y]['months'][$m]['item_subtotals'][$label] =
                                ($summaryBreakdownByYear[$y]['months'][$m]['item_subtotals'][$label] ?? 0.0) + $amt;
                            $summaryBreakdownByYear[$y]['year_grand_total'] += $amt;

                            if ($isFixed) {
                                $summaryBreakdownByYear[$y]['months'][$m]['entities'][$entity]['fixed_total'] += $amt;
                                $summaryBreakdownByYear[$y]['months'][$m]['month_fixed_subtotal'] += $amt;
                            } else {
                                $summaryBreakdownByYear[$y]['months'][$m]['entities'][$entity]['variable_total'] += $amt;
                                $summaryBreakdownByYear[$y]['months'][$m]['month_variable_subtotal'] += $amt;
                            }
                        }
                    }
                    krsort($summaryPivotByYear);
                    krsort($summaryBreakdownByYear);
                    $summaryEntities = array_keys($allEntitiesSet);
                    sort($summaryEntities);
                }
            }

            // 3. Process Target Member (Detailed Reports - Screenshots 1 & 5)
            if ($targetMember) {
                $unpaidLeaves = MemberUnpaidLeave::where('member_id', $targetMember->id)->get();

                $memberSubsQuery = MonthlySubscription::with(['member', 'subscriptionType', 'subscriptionDetail', 'voucher'])
                    ->where('member_id', $targetMember->id)
                    ->when($statusFilter === 'paid', fn ($sq) => $sq->where('is_paid', 1))
                    ->when($statusFilter === 'unpaid', fn ($sq) => $sq->where('is_paid', 0));

                if (isset($applySubDates)) {
                    $applySubDates($memberSubsQuery);
                }

                $memberSubs = $memberSubsQuery->orderBy('year', 'desc')
                    ->orderBy('month', 'desc')
                    ->orderBy('id', 'asc')
                    ->get();

                $totalDue = 0.0;
                $totalPaid = 0.0;
                $totalUnpaid = 0.0;
                $paidMonthsSet = [];
                $allMonthsSet = [];

                foreach ($memberSubs as $s) {
                    $amt = (float) $s->subscription_amount;
                    $totalDue += $amt;
                    $ym = $s->year.'-'.$s->month;
                    $allMonthsSet[$ym] = true;
                    if ($s->is_paid) {
                        $totalPaid += $amt;
                        $paidMonthsSet[$ym] = true;
                    } else {
                        $totalUnpaid += $amt;
                    }
                }

                $paidMonthsCount = count($paidMonthsSet);
                $totalMonthsCount = count($allMonthsSet);
                $completionRate = $totalDue > 0 ? round(($totalPaid / $totalDue) * 100, 1) : 0;

                $joinDate = $targetMember->join_date ? Carbon::parse($targetMember->join_date) : null;
                $hiringDate = $targetMember->hiring_date ? Carbon::parse($targetMember->hiring_date) : null;
                $birthDate = $targetMember->birth_date ? Carbon::parse($targetMember->birth_date) : null;
                $retirementDate = $targetMember->retirement_date
                    ? Carbon::parse($targetMember->retirement_date)->format('Y-m-d')
                    : ($birthDate ? $birthDate->copy()->addYears(60)->format('Y-m-d') : '---');

                $tenureText = 'غير محدد';
                if ($joinDate) {
                    $diff = $joinDate->diff(Carbon::now());
                    $tenureText = ($diff->y > 0 ? "{$diff->y} سنة " : '').($diff->m > 0 ? "و {$diff->m} شهر" : '');
                    if (empty(trim($tenureText))) {
                        $tenureText = 'أقل من شهر';
                    }
                }

                $memberSummary = [
                    'total_due' => $totalDue,
                    'total_paid' => $totalPaid,
                    'total_unpaid' => $totalUnpaid,
                    'paid_months_count' => $paidMonthsCount,
                    'total_months_count' => $totalMonthsCount,
                    'completion_rate' => $completionRate,
                    'tenure_text' => $tenureText,
                    'hiring_date' => $hiringDate ? $hiringDate->format('Y-m-d') : '---',
                    'join_date' => $joinDate ? $joinDate->format('Y-m-d') : '---',
                    'birth_date' => $birthDate ? $birthDate->format('Y-m-d') : '---',
                    'retirement_date' => $retirementDate,
                    'basic_salary' => (float) $targetMember->basic_salary,
                    'code' => $targetMember->code ?: (string) $targetMember->id,
                    'employee_id' => $targetMember->employee_id ?: '---',
                    'job_title' => $targetMember->job_title ?: 'موظف بالهيئة',
                    'department' => $targetMember->department ?: 'العام',
                    'section' => $targetMember->section ?: '---',
                    'organization' => $targetMember->organization ?: 'الهيئة العامة للطرق والكباري',
                    'is_founder' => (bool) $targetMember->is_founder,
                    'is_seconded' => (bool) $targetMember->is_seconded,
                ];

                // Detailed items matrix
                $detailsSet = [];
                foreach ($memberSubs as $s) {
                    $detailLabel = $getDetailLabel($s->subscription_detail_id ?? $s->subscription_type_id, $s->subscriptionDetail?->name ?? $s->subscriptionType?->name);
                    $detailsSet[$detailLabel] = true;
                    $ymKey = sprintf('%04d-%02d', $s->year, $s->month);
                    if (! isset($matrixByMonth[$ymKey])) {
                        // Check unpaid leave dates
                        $leaveStart = null;
                        $leaveEnd = null;
                        $monthDate = Carbon::create($s->year, $s->month, 1);
                        foreach ($unpaidLeaves as $ul) {
                            $st = Carbon::parse($ul->start_date)->startOfMonth();
                            $en = $ul->end_date ? Carbon::parse($ul->end_date)->endOfMonth() : Carbon::now()->endOfMonth();
                            if ($monthDate->between($st, $en)) {
                                $leaveStart = Carbon::parse($ul->start_date)->format('Y/m/d');
                                $leaveEnd = $ul->end_date ? Carbon::parse($ul->end_date)->format('Y/m/d') : 'مستمر';
                                break;
                            }
                        }

                        $matrixByMonth[$ymKey] = [
                            'year' => (int) $s->year,
                            'month' => (int) $s->month,
                            'basic_salary' => (float) ($s->basic_salary ?: $targetMember->basic_salary),
                            'items' => [],
                            'fixed_total' => 0.0,
                            'variable_total' => 0.0,
                            'month_total' => 0.0,
                            'paid_total' => 0.0,
                            'is_paid' => true,
                            'paid_at' => $s->paid_at ? Carbon::parse($s->paid_at)->format('Y-m-d') : null,
                            'voucher_ref' => $s->voucher?->voucher_number ?? null,
                            'notes' => $s->notes,
                            'leave_start' => $leaveStart,
                            'leave_end' => $leaveEnd,
                        ];
                    }
                    $amt = (float) $s->subscription_amount;
                    $isFixed = $isDetailFixed($s->subscription_detail_id, $s->subscription_type_id);

                    $matrixByMonth[$ymKey]['items'][$detailLabel] = ($matrixByMonth[$ymKey]['items'][$detailLabel] ?? 0.0) + $amt;
                    $matrixByMonth[$ymKey]['month_total'] += $amt;
                    if ($isFixed) {
                        $matrixByMonth[$ymKey]['fixed_total'] += $amt;
                    } else {
                        $matrixByMonth[$ymKey]['variable_total'] += $amt;
                    }

                    if ($s->is_paid) {
                        $matrixByMonth[$ymKey]['paid_total'] += $amt;
                    } else {
                        $matrixByMonth[$ymKey]['is_paid'] = false;
                    }
                }
                krsort($matrixByMonth);
                $uniqueDetailNames = array_keys($detailsSet);
                usort($uniqueDetailNames, function ($a, $b) use ($standardItemHeaders) {
                    $aBasic = str_contains($a, 'اساسي') || str_contains($a, 'أساسي') || str_contains($a, 'ثابت');
                    $bBasic = str_contains($b, 'اساسي') || str_contains($b, 'أساسي') || str_contains($b, 'ثابت');
                    if ($aBasic && ! $bBasic) {
                        return -1;
                    }
                    if (! $aBasic && $bBasic) {
                        return 1;
                    }
                    $posA = array_search($a, $standardItemHeaders, true);
                    $posB = array_search($b, $standardItemHeaders, true);
                    if ($posA !== false && $posB !== false) {
                        return $posA <=> $posB;
                    }
                    if ($posA !== false) return -1;
                    if ($posB !== false) return 1;
                    return strcmp($a, $b);
                });

                // Yearly Subtotals for Matrix
                foreach ($matrixByMonth as $ym => $mData) {
                    $y = $mData['year'];
                    if (! isset($matrixYearTotals[$y])) {
                        $matrixYearTotals[$y] = [
                            'year' => $y,
                            'total' => 0.0,
                            'fixed_total' => 0.0,
                            'variable_total' => 0.0,
                            'paid' => 0.0,
                            'unpaid' => 0.0,
                            'months_count' => 0,
                            'item_totals' => [],
                        ];
                    }
                    $matrixYearTotals[$y]['total'] += $mData['month_total'];
                    $matrixYearTotals[$y]['fixed_total'] += $mData['fixed_total'];
                    $matrixYearTotals[$y]['variable_total'] += $mData['variable_total'];
                    $matrixYearTotals[$y]['paid'] += $mData['paid_total'];
                    $matrixYearTotals[$y]['unpaid'] += ($mData['month_total'] - $mData['paid_total']);
                    $matrixYearTotals[$y]['months_count']++;
                    foreach ($mData['items'] as $dName => $dAmt) {
                        $matrixYearTotals[$y]['item_totals'][$dName] = ($matrixYearTotals[$y]['item_totals'][$dName] ?? 0.0) + $dAmt;
                    }
                }

                $matrixGroupedByYear = [];
                foreach ($matrixByMonth as $ym => $mData) {
                    $y = $mData['year'];
                    $matrixGroupedByYear[$y][$mData['month']] = $mData;
                }
                krsort($matrixGroupedByYear);
                foreach ($matrixGroupedByYear as $y => &$monthsInY) {
                    ksort($monthsInY);
                }
                unset($monthsInY);

                // Annual Actuarial Matrix
                try {
                    $matrixService = app(MemberHistoricalMatrixService::class);
                    $actuarialData = $matrixService->getMemberMatrix($targetMember, true);
                    $yearlySummaries = $actuarialData['yearlySummaries'] ?? [];
                    $missingMonths = [];
                    if (! empty($actuarialData['heatmapMatrix'])) {
                        foreach ($actuarialData['heatmapMatrix'] as $y => $months) {
                            foreach ($months as $m => $mData) {
                                if (($mData['status'] ?? '') === 'missing') {
                                    $missingMonths[] = ['year' => $y, 'month' => $m];
                                }
                            }
                        }
                    }
                } catch (\Throwable $e) {
                    $yearlySummaries = [];
                    $missingMonths = [];
                }

                // Chronological Itemized Ledger
                foreach ($memberSubs as $s) {
                    $y = (int) $s->year;
                    if (! isset($groupedByYear[$y])) {
                        $groupedByYear[$y] = [
                            'year' => $y,
                            'items' => [],
                            'year_total' => 0.0,
                            'year_paid' => 0.0,
                            'year_unpaid' => 0.0,
                            'months_set' => [],
                        ];
                    }
                    $amt = (float) $s->subscription_amount;
                    $groupedByYear[$y]['items'][] = [
                        'id' => $s->id,
                        'month' => $s->month,
                        'year' => $s->year,
                        'type_name' => $s->subscriptionType?->name ?? '---',
                        'detail_name' => $getDetailLabel($s->subscription_detail_id ?? $s->subscription_type_id),
                        'basic_salary' => (float) ($s->basic_salary ?: $targetMember->basic_salary),
                        'deduction_percentage' => $s->deduction_percentage ? $s->deduction_percentage.'%' : '---',
                        'amount' => $amt,
                        'is_paid' => (bool) $s->is_paid,
                        'paid_at' => $s->paid_at ? Carbon::parse($s->paid_at)->format('Y-m-d') : '---',
                        'voucher_number' => $s->voucher?->voucher_number ?? '---',
                        'notes' => $s->notes ?? '---',
                    ];
                    $groupedByYear[$y]['year_total'] += $amt;
                    if ($s->is_paid) {
                        $groupedByYear[$y]['year_paid'] += $amt;
                    } else {
                        $groupedByYear[$y]['year_unpaid'] += $amt;
                    }
                    $groupedByYear[$y]['months_set'][$s->month] = true;
                }
                foreach ($groupedByYear as $y => &$gy) {
                    $gy['months_count'] = count($gy['months_set']);
                }
                unset($gy);
                krsort($groupedByYear);
            }

            // Grouped Flat Table fallback
            if ($reportType !== 'summary') {
                foreach ($rows as $r) {
                    $mKey = $r['national_id'] ?: 'مجهول';
                    if (! isset($groupedRowsByMember[$mKey])) {
                        $groupedRowsByMember[$mKey] = [
                            'member_name' => $r['member_name'],
                            'national_id' => $r['national_id'],
                            'department' => $r['department'],
                            'total_amount' => 0.0,
                            'paid_amount' => 0.0,
                            'unpaid_amount' => 0.0,
                            'rows' => [],
                        ];
                    }
                    $amt = (float) ($r['subscription_amount'] ?? 0);
                    $isPaid = ($r['is_paid'] ?? '') === 'مسدد';
                    $groupedRowsByMember[$mKey]['rows'][] = $r;
                    $groupedRowsByMember[$mKey]['total_amount'] += $amt;
                    if ($isPaid) {
                        $groupedRowsByMember[$mKey]['paid_amount'] += $amt;
                    } else {
                        $groupedRowsByMember[$mKey]['unpaid_amount'] += $amt;
                    }
                }
            }
        }

        $totalCount = count($rows);
        $currentPage = max(1, (int) $request->input('page', 1));
        $displayPerPage = (int) $request->input('display_per_page', 50);
        if ($displayPerPage < 10 || $displayPerPage > 200) {
            $displayPerPage = 50;
        }

        $paginatedRows = new LengthAwarePaginator(
            array_slice($rows, max(0, ($currentPage - 1) * $displayPerPage), $displayPerPage),
            $totalCount,
            $displayPerPage,
            $currentPage,
            ['path' => $request->url(), 'query' => $request->except(['_token', 'page'])]
        );

        return compact(
            'hasGenerated',
            'totalCount',
            'paginatedRows',
            'modules',
            'selectedModuleKey',
            'moduleInfo',
            'selectedColumns',
            'rows',
            'totals',
            'departments',
            'departmentFilter',
            'statusFilter',
            'search',
            'dateFrom',
            'dateTo',
            'yearFilter',
            'availableSummaryYears',
            'breakdownEffectiveYear',
            'reportType',
            'activeLayout',
            'targetMember',
            'memberSummary',
            'matrixByMonth',
            'matrixGroupedByYear',
            'uniqueDetailNames',
            'matrixYearTotals',
            'yearlySummaries',
            'missingMonths',
            'groupedByYear',
            'groupedRowsByMember',
            'summaryMonthlyByYear',
            'summaryPivotByYear',
            'summaryBreakdownByYear',
            'summaryEntities',
            'standardItemHeaders',
            'orientation',
            'perPage'
        );
    }
}
