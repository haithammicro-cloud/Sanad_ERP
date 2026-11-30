<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\FinancialPeriod;
use App\Models\JournalEntry;
use App\Models\JournalEntryLine;
use App\Services\AccountingService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class FinancialPeriodController extends Controller
{
    /**
     * عرض قائمة الفترات المالية
     */
    public function index(): View
    {
        abort_unless(auth()->user()->can('financial_period.view') || auth()->user()->hasRole('super_admin'), 403, 'غير مصرح لك باستعراض الفترات المالية.');

        $periods = FinancialPeriod::withCount([
            'monthlyClosings',
            'monthlyClosings as closed_months_count' => function ($q) {
                $q->where('status', 'closed');
            },
        ])->latest('year')->get();

        return view('financial-periods.index', compact('periods'));
    }

    /**
     * نموذج إنشاء فترة مالية جديدة
     */
    public function create(): View
    {
        abort_unless(auth()->user()->can('financial_period.close') || auth()->user()->hasRole('super_admin'), 403, 'غير مصرح لك بإنشاء فترة مالية.');

        return view('financial-periods.create');
    }

    /**
     * حفظ فترة مالية جديدة
     */
    public function store(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->can('financial_period.close') || auth()->user()->hasRole('super_admin'), 403, 'غير مصرح لك بحفظ فترة مالية.');

        $validated = $request->validate([
            'year' => 'required|integer|min:1994|max:2100|unique:financial_periods,year',
            'starts_at' => 'required|date',
            'ends_at' => 'required|date|after_or_equal:starts_at',
            'opening_balance_decision' => 'required|in:carried_forward,zero_balance_initial,opening_entry_pending',
            'notes' => 'nullable|string|max:500',
        ], [
            'opening_balance_decision.required' => 'يجب تحديد حالة وقرار القيد الافتتاحي لبدء السنة المالية الجديدة (G6A-02).',
        ]);

        $startsAt = $validated['starts_at'];
        $endsAt = $validated['ends_at'];

        // منع التداخل الزمني بين الفترات المالية (FP-03)
        $hasOverlap = FinancialPeriod::where(function ($q) use ($startsAt, $endsAt) {
            $q->where(function ($sub) use ($startsAt, $endsAt) {
                $sub->where('starts_at', '<=', $endsAt)
                    ->where('ends_at', '>=', $startsAt);
            });
        })->exists();

        if ($hasOverlap) {
            return back()->withInput()->withErrors([
                'starts_at' => 'تاريخ الفترة المالية يتداخل مع فترة مالية مسجلة مسبقاً بالنظام. يُحظر التداخل الزمني بين الفترات المالية.',
            ]);
        }

        $decision = $validated['opening_balance_decision'];
        $decisionText = match ($decision) {
            'carried_forward' => 'ترحيل الأرصدة الافتتاحية تراكمياً من السنة السابقة',
            'zero_balance_initial' => 'بدء السنة برصيد افتتاحي صفري معتمد (صندوق جديد)',
            'opening_entry_pending' => 'تسجيل قيد افتتاحي يدوي لاحقاً قبل إثبات الحركات',
        };

        $notes = trim(($validated['notes'] ?? '')." [قرار القيد الافتتاحي: {$decisionText}]");

        $period = FinancialPeriod::create([
            'year' => $validated['year'],
            'starts_at' => $validated['starts_at'],
            'ends_at' => $validated['ends_at'],
            'notes' => $notes,
        ]);

        // تهيئة الشهور الـ 12 تلقائياً للسنة المالية الجديدة لربط الدورة المستندية الشهرية
        for ($m = 1; $m <= 12; $m++) {
            $start = Carbon::createFromDate($period->year, $m, 1)->startOfMonth();
            $end = Carbon::createFromDate($period->year, $m, 1)->endOfMonth();
            \App\Models\MonthlyClosing::firstOrCreate(
                ['year' => $period->year, 'month' => $m],
                [
                    'starts_at' => $start,
                    'ends_at' => $end,
                    'status' => 'open',
                    'created_by' => auth()->id(),
                ]
            );
        }

        \App\Models\AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'financial_period_created',
            'route_name' => 'financial-periods.store',
            'method' => 'POST',
            'response_status' => 200,
            'ip_address' => request()->ip(),
            'auditable_type' => FinancialPeriod::class,
            'auditable_id' => $period->id,
            'input' => request()->except(['_token']),
            'metadata' => [
                'year' => $period->year,
                'opening_balance_decision' => $decision,
                'decision_label' => $decisionText,
            ],
        ]);

        return redirect()->route('financial-periods.index')->with('success', 'تم إنشاء الفترة المالية وتوثيق قرار القيد الافتتاحي بنجاح.');
    }

    /**
     * عرض تفاصيل الفترة المالية
     */
    public function show(FinancialPeriod $financialPeriod): View
    {
        abort_unless(auth()->user()->can('financial_period.view') || auth()->user()->hasRole('super_admin'), 403, 'غير مصرح لك باستعراض الفترة المالية.');

        return view('financial-periods.show', ['period' => $financialPeriod]);
    }

    /**
     * تعديل بيانات الفترة المالية
     */
    public function edit(FinancialPeriod $financialPeriod): View
    {
        abort_unless(auth()->user()->can('financial_period.close') || auth()->user()->hasRole('super_admin'), 403, 'غير مصرح لك بتعديل الفترة المالية.');

        return view('financial-periods.edit', ['period' => $financialPeriod]);
    }

    /**
     * تحديث بيانات الفترة المالية يدوياً (GOV-01 / FP-01)
     */
    public function update(Request $request, FinancialPeriod $financialPeriod): RedirectResponse
    {
        abort_unless(auth()->user()->can('financial_period.close') || auth()->user()->hasRole('super_admin'), 403, 'غير مصرح لك بتحديث الفترة المالية.');

        // حظر تغيير حالة الإقفال أو الفتح يدوياً خارج المعالجات المحاسبية الرسمية (GOV-01 / FP-01)
        if ($request->filled('status') && $request->status !== $financialPeriod->status) {
            if ($financialPeriod->status === 'closed' && $request->status === 'open') {
                return back()->withErrors([
                    'status' => 'لا يمكن فتح فترة مالية مغلقة عبر شاشة التعديل اليدوي؛ يجب استخدام المسار الرسمي لإعادة الفتح المالي المحكوم بالضوابط المحاسبية (Reopen Wizard).',
                ])->setStatusCode(422);
            }

            if ($financialPeriod->status === 'open' && $request->status === 'closed') {
                return back()->withErrors([
                    'status' => 'لا يمكن إقفال الفترة المالية يدوياً دون المرور بمعالج الإقفال الرسمي وتوليد قيود الإقفال (Closing Wizard).',
                ])->setStatusCode(422);
            }
        }

        $validated = $request->validate([
            'status' => 'nullable|in:open,closed',
            'notes' => 'nullable|string|max:500',
        ]);

        DB::transaction(function () use ($financialPeriod, $validated) {
            $locked = FinancialPeriod::where('id', $financialPeriod->id)->lockForUpdate()->firstOrFail();
            if (isset($validated['notes'])) {
                $locked->notes = $validated['notes'];
            }
            $locked->save();
        });

        return redirect()->route('financial-periods.index')->with('success', 'تم تحديث بيانات الفترة المالية بنجاح.');
    }

    /**
     * حذف فترة مالية (GOV-01)
     */
    public function destroy(FinancialPeriod $financialPeriod): RedirectResponse
    {
        abort_unless(auth()->user()->can('financial_period.close') || auth()->user()->hasRole('super_admin'), 403, 'غير مصرح لك بحذف الفترة المالية.');

        try {
            DB::transaction(function () use ($financialPeriod) {
                $lockedPeriod = FinancialPeriod::where('id', $financialPeriod->id)->lockForUpdate()->firstOrFail();
                if ($lockedPeriod->status === 'closed') {
                    throw new \DomainException('لا يمكن حذف فترة مالية مغلقة ومعتمدة.');
                }

                $hasEntries = JournalEntry::where(function ($q) use ($lockedPeriod) {
                    $q->whereBetween('date', [$lockedPeriod->starts_at, $lockedPeriod->ends_at])
                        ->orWhereYear('date', $lockedPeriod->year)
                        ->orWhere(function ($sub) use ($lockedPeriod) {
                            $sub->where('reference_type', FinancialPeriod::class)
                                ->where('reference_id', $lockedPeriod->id);
                        });
                })->exists();
                if ($hasEntries) {
                    throw new \DomainException('لا يمكن حذف فترة مالية مسجل بها قيود يومية وحركات محاسبية أو قيود مرجعية مرتبطة.');
                }

                $lockedPeriod->delete();
            });
        } catch (\DomainException $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }

        return redirect()->route('financial-periods.index')->with('success', 'تم حذف الفترة المالية.');
    }

    /**
     * 1. عرض معالج فحص وجاهزية إقفال السنة المالية
     */
    public function closingWizard($id)
    {
        abort_unless(auth()->user()->can('financial_period.close') || auth()->user()->hasRole('super_admin'), 403, 'غير مصرح لك بعرض معالج إقفال الفترة المالية.');

        $period = FinancialPeriod::findOrFail($id);

        $startDate = Carbon::parse($period->starts_at ?? $period->start_date)->format('Y-m-d');
        $endDate = Carbon::parse($period->ends_at ?? $period->end_date)->format('Y-m-d');

        // أ. فحص القيود المسودة (محرك اليومية العامة مغلق ومرحل دائماً)
        $draftEntriesCount = 0;

        // ب. حساب أرصدة الإيرادات (الحسابات التي تبدأ بـ 4)
        $revenueAccounts = Account::where('code', 'like', '4%')->get();
        $revenuesData = [];
        $totalRevenues = 0;

        foreach ($revenueAccounts as $acc) {
            $net = JournalEntryLine::where('account_id', $acc->id)
                ->whereHas('journalEntry', fn ($q) => $q->whereBetween('date', [$startDate, $endDate])->where('status', 'posted'))
                ->selectRaw('SUM(credit) - SUM(debit) as balance')
                ->value('balance') ?? 0;

            if ($net != 0) {
                $revenuesData[] = ['account' => $acc, 'balance' => (float) $net];
                $totalRevenues += (float) $net;
            }
        }

        // ج. حساب أرصدة المصروفات (الحسابات التي تبدأ بـ 5)
        $expenseAccounts = Account::where('code', 'like', '5%')->get();
        $expensesData = [];
        $totalExpenses = 0;

        foreach ($expenseAccounts as $acc) {
            $net = JournalEntryLine::where('account_id', $acc->id)
                ->whereHas('journalEntry', fn ($q) => $q->whereBetween('date', [$startDate, $endDate])->where('status', 'posted'))
                ->selectRaw('SUM(debit) - SUM(credit) as balance')
                ->value('balance') ?? 0;

            if ($net != 0) {
                $expensesData[] = ['account' => $acc, 'balance' => (float) $net];
                $totalExpenses += (float) $net;
            }
        }

        $netResult = $totalRevenues - $totalExpenses;

        // حسابات ترحيل الفائض المقترحة
        $equityAccounts = Account::where('code', 'like', '2%')
            ->orWhere('code', 'like', '3%')
            ->orWhere('name', 'like', '%فائض%')
            ->orWhere('name', 'like', '%أرباح%')
            ->orWhere('name', 'like', '%حقوق%')
            ->get();

        // فحص ميزان المراجعة والميزانية للمراجعة والتدقيق (المرحلة 1)
        $balanceSheetData = $this->calculateBalanceSheetData($endDate);

        // السنة المالية التالية
        $startCol = Schema::hasColumn('financial_periods', 'starts_at') ? 'starts_at' : 'start_date';
        $nextPeriod = FinancialPeriod::where($startCol, '>', $endDate)
            ->orderBy($startCol, 'asc')
            ->first();

        // قيد الإقفال وقيد الافتتاح إذا كانت مقفلة
        $closingEntry = null;
        $openingEntry = null;
        if ($period->status === 'closed') {
            $closingEntry = JournalEntry::with(['lines.account', 'creator'])
                ->where(function ($q) use ($period) {
                    $q->where(function ($sub) use ($period) {
                        $sub->where('reference_type', FinancialPeriod::class)
                            ->where('reference_id', $period->id);
                    });
                    if (Schema::hasColumn('journal_entries', 'reference_number')) {
                        $q->orWhere('reference_number', "JV-CLS-{$period->year}");
                    }
                })
                ->where('status', 'posted')
                ->first();

            if ($nextPeriod) {
                $openingEntry = JournalEntry::with(['lines.account', 'creator'])
                    ->where(function ($q) use ($nextPeriod) {
                        $q->where(function ($sub) use ($nextPeriod) {
                            $sub->where('reference_type', FinancialPeriod::class)
                                ->where('reference_id', $nextPeriod->id);
                        });
                        if (Schema::hasColumn('journal_entries', 'reference_number')) {
                            $q->orWhere('reference_number', "JV-OPN-{$nextPeriod->year}");
                        }
                    })
                    ->where('status', 'posted')
                    ->first();
            }
        }

        return view('financial-periods.closing', compact(
            'period',
            'startDate',
            'endDate',
            'draftEntriesCount',
            'revenuesData',
            'expensesData',
            'totalRevenues',
            'totalExpenses',
            'netResult',
            'equityAccounts',
            'nextPeriod',
            'balanceSheetData',
            'closingEntry',
            'openingEntry'
        ));
    }

    /**
     * 2. تنفيذ الإقفال المالي وتوليد قيد الإقفال وقيد الافتتاح (محمي بالصلاحيات)
     */
    public function executeClosing(Request $request, $id, ?AccountingService $accountingService = null)
    {
        // فحص الصلاحية الرقابية
        abort_unless(auth()->user()?->hasPermission('financial_period.close'), 403, 'غير مصرح لك بتنفيذ الإقفال المالي السنوي.');

        $request->validate([
            'retained_earnings_account_id' => 'required|exists:accounts,id',
            'closing_date' => 'required|date',
        ]);

        $accountingService = $accountingService ?? app(AccountingService::class);

        try {
            $period = DB::transaction(function () use ($request, $id, $accountingService) {
                $period = FinancialPeriod::where('id', $id)->lockForUpdate()->firstOrFail();

                if ($period->status === 'closed') {
                    throw new \DomainException('هذه السنة المالية مقفلة بالفعل مسبقاً.');
                }

                $startDate = Carbon::parse($period->starts_at ?? $period->start_date)->format('Y-m-d');
                $endDate = Carbon::parse($period->ends_at ?? $period->end_date)->format('Y-m-d');

                $closingDate = $request->closing_date;
                $retainedAccountId = $request->retained_earnings_account_id;

                // 1. توليد قيد إقفال الحسابات الاسمية (الأرباح والخسائر) عبر محرك المحاسبة المركزي (T-44 / FP-02)
                $closingLines = [];

                // إقفال الإيرادات (الحسابات التي تبدأ بـ 4) مع استبعاد القيود المعكوسة (FP-02 / XC-02)
                $revenueAccounts = Account::where('code', 'like', '4%')->get();
                foreach ($revenueAccounts as $acc) {
                    $revRow = JournalEntryLine::where('account_id', $acc->id)
                        ->whereHas('journalEntry', fn ($q) => $q->whereBetween('date', [$startDate, $endDate])->where('status', 'posted'))
                        ->selectRaw('SUM(credit) - SUM(debit) as balance')
                        ->first();
                    $bal = round((float) ($revRow?->balance ?? 0), 2);

                    if ($bal > 0) {
                        // رصيد دائن عادي: يُقفل بجعله مديناً
                        $closingLines[] = [
                            'account_id' => $acc->id,
                            'debit' => $bal,
                            'credit' => 0,
                            'memo' => "إقفال إيراد {$acc->name} في فائض النشاط",
                        ];
                    } elseif ($bal < 0) {
                        // رصيد مدين شاذ: يُقفل بجعله دائناً لتصفيره تماماً (FP-02)
                        $closingLines[] = [
                            'account_id' => $acc->id,
                            'debit' => 0,
                            'credit' => abs($bal),
                            'memo' => "إقفال رصيد مدين شاذ لإيراد {$acc->name} في فائض النشاط",
                        ];
                    }
                }

                // إقفال المصروفات (الحسابات التي تبدأ بـ 5) مع استبعاد القيود المعكوسة (FP-02 / XC-02)
                $expenseAccounts = Account::where('code', 'like', '5%')->get();
                foreach ($expenseAccounts as $acc) {
                    $expRow = JournalEntryLine::where('account_id', $acc->id)
                        ->whereHas('journalEntry', fn ($q) => $q->whereBetween('date', [$startDate, $endDate])->where('status', 'posted'))
                        ->selectRaw('SUM(debit) - SUM(credit) as balance')
                        ->first();
                    $bal = round((float) ($expRow?->balance ?? 0), 2);

                    if ($bal > 0) {
                        // رصيد مدين عادي: يُقفل بجعله دائناً
                        $closingLines[] = [
                            'account_id' => $acc->id,
                            'debit' => 0,
                            'credit' => $bal,
                            'memo' => "إقفال مصروف {$acc->name} في فائض النشاط",
                        ];
                    } elseif ($bal < 0) {
                        // رصيد دائن شاذ: يُقفل بجعله مديناً لتصفيره تماماً (FP-02)
                        $closingLines[] = [
                            'account_id' => $acc->id,
                            'debit' => abs($bal),
                            'credit' => 0,
                            'memo' => "إقفال رصيد دائن شاذ لمصروف {$acc->name} في فائض النشاط",
                        ];
                    }
                }

                // ترحيل صافي الفائض أو العجز لضمان توازن القيد الصارم (FP-02)
                $nominalDebits = collect($closingLines)->sum('debit');
                $nominalCredits = collect($closingLines)->sum('credit');
                $netDiff = round($nominalDebits - $nominalCredits, 2);

                if ($netDiff > 0) {
                    $closingLines[] = [
                        'account_id' => $retainedAccountId,
                        'debit' => 0,
                        'credit' => $netDiff,
                        'memo' => "ترحيل صافي فائض النشاط لعام {$period->year}",
                    ];
                } elseif ($netDiff < 0) {
                    $closingLines[] = [
                        'account_id' => $retainedAccountId,
                        'debit' => abs($netDiff),
                        'credit' => 0,
                        'memo' => "ترحيل صافي عجز النشاط لعام {$period->year}",
                    ];
                }

                if (! empty($closingLines)) {
                    $accountingService->createJournalEntry(
                        date: $closingDate,
                        description: "قيد إقفال الحسابات الاسمية (الإيرادات والمصروفات) للسنة المالية المنتهية في {$closingDate}",
                        lines: $closingLines,
                        referenceType: FinancialPeriod::class,
                        referenceId: $period->id,
                        referenceNumber: "JV-CLS-{$period->year}"
                    );
                }

                // 2. توليد القيد الافتتاحي للعام الجديد إن طُلب ذلك (T-44, T-45)
                $nextStartCol = Schema::hasColumn('financial_periods', 'starts_at') ? 'starts_at' : 'start_date';
                $nextPeriod = FinancialPeriod::where($nextStartCol, '>', $endDate)
                    ->orderBy($nextStartCol, 'asc')
                    ->first();

                if ($nextPeriod && $request->boolean('generate_opening_entry')) {
                    $openingDate = Carbon::parse($nextPeriod->starts_at ?? $nextPeriod->start_date)->format('Y-m-d');
                    $openingLines = [];

                    // حسابات الميزانية فقط (الأصول 1، والخصوم وحقوق الملكية 2 أو 3)
                    $bsAccounts = Account::where('code', 'not like', '4%')
                        ->where('code', 'not like', '5%')
                        ->get();

                    foreach ($bsAccounts as $acc) {
                        $lines = JournalEntryLine::where('account_id', $acc->id)
                            ->whereHas('journalEntry', fn ($q) => $q->whereDate('date', '<=', $closingDate)->where('status', 'posted'))
                            ->selectRaw('SUM(debit) as deb, SUM(credit) as crd')
                            ->first();

                        $netBal = ((float) ($lines->deb ?? 0)) - ((float) ($lines->crd ?? 0));

                        if ($netBal > 0) {
                            $openingLines[] = [
                                'account_id' => $acc->id,
                                'debit' => $netBal,
                                'credit' => 0,
                                'memo' => "رصيد افتتاحي مرحل لحساب {$acc->name}",
                            ];
                        } elseif ($netBal < 0) {
                            $openingLines[] = [
                                'account_id' => $acc->id,
                                'debit' => 0,
                                'credit' => abs($netBal),
                                'memo' => "رصيد افتتاحي مرحل لحساب {$acc->name}",
                            ];
                        }
                    }

                    if (! empty($openingLines)) {
                        $accountingService->createJournalEntry(
                            date: $openingDate,
                            description: "القيد الافتتاحي وترحيل أرصدة الميزانية العمومية للعام المالي الجديد {$nextPeriod->year}",
                            lines: $openingLines,
                            referenceType: FinancialPeriod::class,
                            referenceId: $nextPeriod->id,
                            referenceNumber: "JV-OPN-{$nextPeriod->year}"
                        );
                    }
                }

                // تحديث حالة الفترة
                $period->update([
                    'status' => 'closed',
                    'closed_at' => now(),
                    'closed_by' => auth()->id(),
                ]);

                return $period;
            });
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        if ($request->has('return_to_dossier') && ! $request->boolean('return_to_dossier')) {
            return redirect()->route('financial-periods.index')->with('success', "تم إقفال السنة المالية {$period->year} بنجاح، وترحيل الأرصدة وتوليد القيود المحاسبية.");
        }

        return redirect()->route('financial-periods.dossier', $period->id)->with('success', "تم إقفال السنة المالية {$period->year} بنجاح، وترحيل الأرصدة وتوليد قيود الحسابات الختامية وقيد الافتتاح.");
    }

    /**
     * 3. إلغاء قفل السنة المالية وإعادة فتحها (محمي بالصلاحيات للطوارئ)
     */
    public function reopenPeriod($id, ?AccountingService $accountingService = null)
    {
        // فحص الصلاحية الرقابية
        abort_unless(auth()->user()?->hasPermission('financial_period.reopen'), 403, 'صلاحية إعادة فتح السنوات المالية تقتصر على المدير المالي أو مدير النظام.');

        $accountingService = $accountingService ?? app(AccountingService::class);

        try {
            $period = DB::transaction(function () use ($id, $accountingService) {
                $period = FinancialPeriod::where('id', $id)->lockForUpdate()->firstOrFail();

                if ($period->status !== 'closed') {
                    throw new \DomainException('السنة المالية غير مقفلة بالفعل.');
                }

                // FP-04: الاعتماد حصرياً على الربط البنيوي ورقم المرجع (JV-CLS / JV-OPN) واستبعاد البحث النصي description LIKE
                $closingEntries = JournalEntry::where(function ($q) use ($period) {
                    $q->where(function ($sub) use ($period) {
                        $sub->where('reference_type', FinancialPeriod::class)
                            ->where('reference_id', $period->id);
                    });

                    if (Schema::hasColumn('journal_entries', 'reference_number')) {
                        $q->orWhere('reference_number', "JV-CLS-{$period->year}")
                            ->orWhere('reference_number', "JV-OPN-{$period->year}");
                    }
                })
                ->where('status', 'posted')
                ->get();

                foreach ($closingEntries as $entry) {
                    $accountingService->reverseJournalEntry($entry, "إلغاء قفل السنة المالية {$period->year} وعكس قيود الإقفال السنوية");
                }

                $period->update([
                    'status' => 'open',
                    'closed_at' => null,
                    'closed_by' => null,
                ]);

                \App\Models\AuditLog::create([
                    'user_id' => auth()->id(),
                    'action' => 'financial_period_reopened',
                    'route_name' => 'financial-periods.reopen',
                    'method' => 'POST',
                    'response_status' => 200,
                    'ip_address' => request()->ip(),
                    'auditable_type' => FinancialPeriod::class,
                    'auditable_id' => $period->id,
                    'metadata' => [
                        'year' => $period->year,
                        'reversed_entries_count' => $closingEntries->count(),
                    ],
                ]);

                return $period;
            });
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "تم إلغاء قفل السنة المالية {$period->year} وعكس قيود الإقفال بنجاح وفق معايير التدقيق المالي وقيد اليومية المحكم.");
    }

    /**
     * 4. عرض الحزمة المالية الشاملة للميزانية العمومية والحسابات الختامية (Dossier)
     */
    public function dossier($id): View
    {
        abort_unless(auth()->user()->can('financial_period.view') || auth()->user()->hasRole('super_admin'), 403, 'غير مصرح لك باستعراض الحزمة المالية للميزانية.');

        $period = FinancialPeriod::findOrFail($id);

        $startDate = Carbon::parse($period->starts_at ?? $period->start_date)->format('Y-m-d');
        $endDate = Carbon::parse($period->ends_at ?? $period->end_date)->format('Y-m-d');

        // 1. حساب بيانات الميزانية العمومية كما في تاريخ نهاية الفترة
        $balanceSheetData = $this->calculateBalanceSheetData($endDate);

        // 2. حساب بيانات قائمة الإيرادات والمصروفات للفترة
        $incomeStatementData = $this->calculateIncomeStatementData($startDate, $endDate);

        // 3. حساب بيانات ميزان المراجعة الختامي
        $trialBalanceController = app(\App\Http\Controllers\FinancialReportController::class);
        $trialBalanceData = $trialBalanceController->calculateTrialBalanceData($startDate, $endDate);

        // 4. استرجاع قيود الإقفال والقيد الافتتاحي المرتبط
        $closingEntry = JournalEntry::with(['lines.account', 'creator'])
            ->where(function ($q) use ($period) {
                $q->where(function ($sub) use ($period) {
                    $sub->where('reference_type', FinancialPeriod::class)
                        ->where('reference_id', $period->id);
                });
                if (Schema::hasColumn('journal_entries', 'reference_number')) {
                    $q->orWhere('reference_number', "JV-CLS-{$period->year}");
                }
            })
            ->where('status', 'posted')
            ->first();

        $nextPeriodCol = Schema::hasColumn('financial_periods', 'starts_at') ? 'starts_at' : 'start_date';
        $nextPeriod = FinancialPeriod::where($nextPeriodCol, '>', $endDate)
            ->orderBy($nextPeriodCol, 'asc')
            ->first();

        $openingEntry = null;
        if ($nextPeriod) {
            $openingEntry = JournalEntry::with(['lines.account', 'creator'])
                ->where(function ($q) use ($nextPeriod) {
                    $q->where(function ($sub) use ($nextPeriod) {
                        $sub->where('reference_type', FinancialPeriod::class)
                            ->where('reference_id', $nextPeriod->id);
                    });
                    if (Schema::hasColumn('journal_entries', 'reference_number')) {
                        $q->orWhere('reference_number', "JV-OPN-{$nextPeriod->year}");
                    }
                })
                ->where('status', 'posted')
                ->first();
        }

        // بصمة التدقيق الجنائي المالي المشفرة (SHA-256)
        $forensicPayload = "SANAD-CLOSING-DOSSIER-{$period->id}-{$period->year}-{$startDate}-{$endDate}-" .
            ($closingEntry ? "ENTRY-{$closingEntry->id}-DEBIT-{$closingEntry->lines->sum('debit')}" : 'NO-ENTRY');
        $forensicHash = strtoupper(hash('sha256', $forensicPayload));

        return view('financial-periods.dossier', compact(
            'period',
            'startDate',
            'endDate',
            'balanceSheetData',
            'incomeStatementData',
            'trialBalanceData',
            'closingEntry',
            'openingEntry',
            'nextPeriod',
            'forensicHash'
        ));
    }

    /**
     * حساب بيانات الميزانية العمومية كما في تاريخ محدد
     */
    public function calculateBalanceSheetData(string $asOfDate): array
    {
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
            if (empty($type)) {
                $code = (string) $account->code;
                if (str_starts_with($code, '1')) $type = 'asset';
                elseif (str_starts_with($code, '2')) $type = 'liability';
                elseif (str_starts_with($code, '3')) $type = 'equity';
                elseif (str_starts_with($code, '4')) $type = 'revenue';
                elseif (str_starts_with($code, '5')) $type = 'expense';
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

        return compact(
            'assetDetails', 'totalAssets',
            'liabilityDetails', 'totalLiabilities',
            'equityDetails', 'totalEquities', 'totalEquitiesWithEarnings',
            'retainedEarnings', 'totalLiabilitiesAndEquity', 'asOfDate',
            'isBalanced', 'imbalanceDifference'
        );
    }

    /**
     * حساب بيانات قائمة الإيرادات والمصروفات لفترة محددة
     */
    public function calculateIncomeStatementData(string $startDate, string $endDate): array
    {
        $accounts = Account::orderBy('code', 'asc')->get();

        $periodTotals = JournalEntryLine::whereHas('journalEntry', fn ($q) => $q->whereDate('date', '>=', $startDate)->whereDate('date', '<=', $endDate)->where('status', 'posted'))
            ->selectRaw('account_id, SUM(debit) as total_debit, SUM(credit) as total_credit')
            ->groupBy('account_id')
            ->get()
            ->keyBy('account_id');

        $revenues = [];
        $totalRevenues = 0;
        $expenses = [];
        $totalExpenses = 0;

        foreach ($accounts as $acc) {
            $period = $periodTotals->get($acc->id);
            if (! $period) {
                continue;
            }

            $debit = (float) ($period->total_debit ?? 0);
            $credit = (float) ($period->total_credit ?? 0);

            $isRevenue = ($acc->type === 'revenue') || (empty($acc->type) && str_starts_with((string) $acc->code, '4'));
            $isExpense = ($acc->type === 'expense') || (empty($acc->type) && str_starts_with((string) $acc->code, '5'));

            if ($isRevenue) {
                $amount = round($credit - $debit, 2);
                if ($amount != 0) {
                    $revenues[] = ['id' => $acc->id, 'code' => $acc->code, 'name' => $acc->name, 'amount' => $amount];
                    $totalRevenues += $amount;
                }
            } elseif ($isExpense) {
                $amount = round($debit - $credit, 2);
                if ($amount != 0) {
                    $expenses[] = ['id' => $acc->id, 'code' => $acc->code, 'name' => $acc->name, 'amount' => $amount];
                    $totalExpenses += $amount;
                }
            }
        }

        $netSurplus = round($totalRevenues - $totalExpenses, 2);

        return compact('revenues', 'expenses', 'totalRevenues', 'totalExpenses', 'netSurplus', 'startDate', 'endDate');
    }
}
