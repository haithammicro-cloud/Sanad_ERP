<?php

namespace App\Http\Controllers;

use App\FinancialPeriodService;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Entity;
use App\Models\JournalEntry;
use App\Models\Member;
use App\Models\MemberUnpaidLeave;
use App\Models\MemberUnpaidLeavePayment;
use App\Models\MonthlySubscription;
use App\Models\PaymentMethod;
use App\Models\SubscriptionDetail;
use App\Models\SubscriptionType;
use App\Models\Voucher;
use App\Services\AccountingService;
use App\Services\MemberHistoricalMatrixService;
use App\Services\SequenceService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class MonthlySubscriptionController extends Controller
{
    // عرض صفحة الاشتراكات الشهرية لكشف شهر معين أو فترة مخصصة لعدة جهات
    public function index(Request $request)
    {
        $periodType = $request->input('period_type', 'single'); // 'single' or 'range'
        $month = (int) $request->input('month', date('n'));
        $year = (int) $request->input('year', date('Y'));
        $fromMonth = (int) $request->input('from_month', $month);
        $fromYear = (int) $request->input('from_year', $year);
        $toMonth = (int) $request->input('to_month', $month);
        $toYear = (int) $request->input('to_year', $year);

        $selectedEntityIds = array_values(array_filter((array) $request->input('entity_ids', [])));
        $selectedDepartmentIds = array_values(array_filter((array) $request->input('department_ids', [])));

        $tab = $request->input('tab', 'fixed'); // 'fixed', 'variable', 'all', 'operations'
        $search = $request->input('search');

        $baseQuery = DB::table('monthly_subscriptions')
            ->join('members', 'monthly_subscriptions.member_id', '=', 'members.id')
            ->leftJoin('subscription_types', 'monthly_subscriptions.subscription_type_id', '=', 'subscription_types.id')
            ->leftJoin('subscription_details', 'monthly_subscriptions.subscription_detail_id', '=', 'subscription_details.id')
            ->leftJoin('entities', 'members.entity_id', '=', 'entities.id')
            ->leftJoin('departments', 'members.department_id', '=', 'departments.id');

        // تطبيق فلترة الفترة الزمنية بدقة مع الاستفادة من فهارس (year, month)
        if ($periodType === 'range' && $fromYear && $fromMonth && $toYear && $toMonth) {
            if ($fromYear > $toYear || ($fromYear === $toYear && $fromMonth > $toMonth)) {
                // تبديل إذا تم إدخال البداية بعد النهاية
                [$fromYear, $toYear] = [$toYear, $fromYear];
                [$fromMonth, $toMonth] = [$toMonth, $fromMonth];
            }

            if ($fromYear === $toYear) {
                $baseQuery->where('monthly_subscriptions.year', $fromYear)
                    ->whereBetween('monthly_subscriptions.month', [$fromMonth, $toMonth]);
            } else {
                $baseQuery->where(function ($q) use ($fromYear, $fromMonth, $toYear, $toMonth) {
                    $q->where(function ($sq) use ($fromYear, $fromMonth) {
                        $sq->where('monthly_subscriptions.year', $fromYear)
                            ->where('monthly_subscriptions.month', '>=', $fromMonth);
                    })->orWhere(function ($sq) use ($toYear, $toMonth) {
                        $sq->where('monthly_subscriptions.year', $toYear)
                            ->where('monthly_subscriptions.month', '<=', $toMonth);
                    });

                    if ($toYear - $fromYear > 1) {
                        $q->orWhereBetween('monthly_subscriptions.year', [$fromYear + 1, $toYear - 1]);
                    }
                });
            }
        } else {
            $baseQuery->where('monthly_subscriptions.year', $year)
                ->where('monthly_subscriptions.month', $month);
        }

        // تطبيق فلترة الجهات المتعددة
        if (!empty($selectedEntityIds)) {
            $baseQuery->whereIn('members.entity_id', $selectedEntityIds);
        }

        // تطبيق فلترة الإدارات المتعددة
        if (!empty($selectedDepartmentIds)) {
            $baseQuery->whereIn('members.department_id', $selectedDepartmentIds);
        }

        if ($search) {
            $baseQuery->where(function ($q) use ($search) {
                $q->where('members.name', 'like', "%{$search}%")
                    ->orWhere('members.national_id', 'like', "%{$search}%")
                    ->orWhere('members.employee_id', 'like', "%{$search}%");
            });
        }

        // إحصائيات الفترة الإجمالية باستعلام تجميعي واحد فائق السرعة
        $statRow = (clone $baseQuery)->selectRaw('
            COUNT(*) as total_count,
            COALESCE(SUM(monthly_subscriptions.subscription_amount), 0) as total_amount,
            COALESCE(SUM(CASE WHEN monthly_subscriptions.is_paid = 1 THEN monthly_subscriptions.subscription_amount ELSE 0 END), 0) as paid_amount,
            COALESCE(SUM(CASE WHEN monthly_subscriptions.is_paid = 0 THEN monthly_subscriptions.subscription_amount ELSE 0 END), 0) as unpaid_amount
        ')->first();

        $stats = [
            'total_count' => (int) ($statRow->total_count ?? 0),
            'total_amount' => (float) ($statRow->total_amount ?? 0),
            'paid_amount' => (float) ($statRow->paid_amount ?? 0),
            'unpaid_amount' => (float) ($statRow->unpaid_amount ?? 0),
        ];

        // تصفية حسب التبويب المختار
        $variableKeywords = ['متغير', 'دفعة', 'حوافز', 'سهر', 'مكافآت', 'بدل', 'إضافي'];
        $query = clone $baseQuery;

        if ($tab === 'variable') {
            $query->where(function ($q) use ($variableKeywords) {
                foreach ($variableKeywords as $kw) {
                    $q->orWhere('subscription_types.name', 'like', "%{$kw}%")
                        ->orWhere('subscription_details.name', 'like', "%{$kw}%");
                }
            });
        } elseif ($tab === 'fixed') {
            $query->where(function ($q) use ($variableKeywords) {
                $q->where(function ($sq) use ($variableKeywords) {
                    foreach ($variableKeywords as $kw) {
                        $sq->where('subscription_types.name', 'not like', "%{$kw}%")
                            ->where('subscription_details.name', 'not like', "%{$kw}%");
                    }
                })->orWhereNull('subscription_types.name');
            });
        }

        $subscriptions = $query->select(
            'monthly_subscriptions.*',
            'members.name',
            'members.employee_id',
            'members.national_id',
            'members.department as member_department_text',
            'departments.name as department_name',
            'entities.name as entity_name',
            'subscription_types.name as type_name',
            'subscription_details.name as detail_name'
        )
            ->orderBy('monthly_subscriptions.year', 'desc')
            ->orderBy('monthly_subscriptions.month', 'desc')
            ->orderBy('members.name')
            ->paginate(50)->withQueryString();

        // جلب الأنواع والبنود مرتبة: الاشتراكات الثابتة أولاً ثم الاشتراكات المتغيرة
        $rawTypes = SubscriptionType::with(['details'])->get();
        $subscriptionTypes = $rawTypes->sortBy(function ($t) {
            if (str_contains($t->name, 'ثابت')) {
                return 1;
            }
            if (str_contains($t->name, 'متغير')) {
                return 2;
            }

            return 3;
        })->values();

        foreach ($subscriptionTypes as $type) {
            $sortedDetails = $type->details->sortBy(function ($det) {
                $name = $det->name;
                if (str_contains($name, 'أساس') || str_contains($name, 'اساس')) {
                    return 1;
                }
                if (str_contains($name, 'جديد')) {
                    return 2;
                }
                if (str_contains($name, 'إجاز') || str_contains($name, 'اجاز')) {
                    return 3;
                }
                if (str_contains($name, 'سنوات')) {
                    return 4;
                }
                if (str_contains($name, 'متغير')) {
                    return 5;
                }
                if (str_contains($name, 'حوافز')) {
                    return 6;
                }
                if (str_contains($name, 'دفعة') || str_contains($name, 'الدفعة')) {
                    return 7;
                }
                if (str_contains($name, 'سهر') || str_contains($name, 'السهر')) {
                    return 8;
                }
                if (str_contains($name, 'وزير')) {
                    return 9;
                }
                if (str_contains($name, 'مهندس')) {
                    return 10;
                }
                if (str_contains($name, 'مكافأ') || str_contains($name, 'مكافا')) {
                    return 11;
                }

                return 20 + $det->id;
            })->values();
            $type->setRelation('details', $sortedDetails);
        }

        // جلب قائمة الجهات والإدارات لدعم الاختيار والتصفية المتعددة
        $allEntities = Entity::with('departments')->orderBy('name')->get();
        $allDepartments = Department::orderBy('name')->get();

        // قائمة السنوات المتاحة بالصندوق من 1994 حتى العام الحالي (32 عاماً)
        $currentYear = (int) date('Y');
        $availableYears = range($currentYear, 1994);

        // جلب التلخيص السنوي الشامل للأرشيف التاريخي للـ 32 عاماً فقط عند طلب تبويب الأرشيف لتسريع التحميل
        $yearlyRollups = collect();
        if ($tab === 'archive') {
            $yearlyRollups = DB::table('monthly_subscriptions')
                ->select([
                    'year',
                    DB::raw('COUNT(*) as total_records'),
                    DB::raw('COUNT(DISTINCT member_id) as active_members_count'),
                    DB::raw('SUM(subscription_amount) as total_amount'),
                    DB::raw('SUM(CASE WHEN is_paid = 1 THEN subscription_amount ELSE 0 END) as paid_amount'),
                    DB::raw('SUM(CASE WHEN is_paid = 0 THEN subscription_amount ELSE 0 END) as unpaid_amount'),
                ])
                ->groupBy('year')
                ->orderBy('year', 'desc')
                ->get();
        }

        return view('subscriptions.index', compact(
            'subscriptions', 'month', 'year', 'subscriptionTypes', 'tab', 'stats', 'search',
            'availableYears', 'yearlyRollups', 'periodType', 'fromMonth', 'fromYear', 'toMonth', 'toYear',
            'selectedEntityIds', 'selectedDepartmentIds', 'allEntities', 'allDepartments'
        ));
    }

    // توليد واحتساب اشتراكات الشهر آلياً لكافة الأعضاء
    public function generate(Request $request, FinancialPeriodService $periods)
    {
        // إضافة الحقول الجديدة للتحقق
        $request->validate([
            'month' => 'required|integer|min:1|max:12',
            'year' => 'required|integer|min:1994',
            'deduction_date' => 'required|date',
            'subscription_type_id' => 'required|exists:subscription_types,id',
            'subscription_detail_id' => 'required|exists:subscription_details,id',
        ]);

        $month = (int) $request->month;
        $year = (int) $request->year;
        $periods->assertOpen(Carbon::create($year, $month, 1));

        $targetDeductionDate = Carbon::createFromDate($year, $month, 1)->endOfMonth()->format('Y-m-d');
        if ($request->deduction_date) {
            $parsedDeduction = Carbon::parse($request->deduction_date);
            if ((int)$parsedDeduction->year === $year && (int)$parsedDeduction->month === $month) {
                $targetDeductionDate = $parsedDeduction->format('Y-m-d');
            }
        }

        $members = Member::whereHas('subscriptionEnrollment', function ($query) {
            $query->where('status', 'active');
        })->with('subscriptionEnrollment')->get();

        DB::beginTransaction();
        try {
            foreach ($members as $member) {
                // فحص إذا كان هناك اشتراك مسدد مسبقاً لحمايته من الكتابة الفوقية
                $existing = DB::table('monthly_subscriptions')
                    ->where('member_id', $member->id)
                    ->where('month', $month)
                    ->where('year', $year)
                    ->first();

                if ($existing && $existing->is_paid) {
                    continue; // حماية السجلات المسددة من الكتابة الفوقية
                }

                // استبعاد الأعضاء المجازين بدون مرتب خلال هذا الشهر من التوليد الدوري (G2A-01)
                if (MemberUnpaidLeave::isMonthCovered($member->id, (int) $year, (int) $month)) {
                    continue;
                }

                $rawSalary = $member->activeSalaryAsOf(Carbon::create($year, $month, 1)) ?? 0;
                $salary = round((float) $rawSalary, 2);
                $percentage = $member->subscriptionEnrollment->age_rate_percentage ?? 0;
                $amount = round((float) bcdiv(bcmul((string) $salary, (string) $percentage, 4), '100', 4), 2);

                DB::table('monthly_subscriptions')->updateOrInsert(
                    [
                        'member_id' => $member->id,
                        'month' => $month,
                        'year' => $year,
                    ],
                    [
                        'deduction_date' => $targetDeductionDate,
                        'subscription_type_id' => $request->subscription_type_id,
                        'subscription_detail_id' => $request->subscription_detail_id,
                        'basic_salary' => $salary,
                        'deduction_percentage' => $percentage,
                        'subscription_amount' => $amount,
                        'created_by' => auth()->id(),
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]
                );
            }

            DB::commit();

            return back()->with('success', "تم توليد اشتراكات شهر ($month / $year) لجميع الأعضاء بنجاح.");
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withErrors(['error' => 'حدث خطأ أثناء التوليد: '.$e->getMessage()]);
        }
    }

    // تغيير حالة السداد مع الحوكمة المحاسبية الآلية (سند قبض + قيد يومية مزدوج)
    public function togglePayment($id, FinancialPeriodService $periods, AccountingService $accountingService, SequenceService $sequenceService)
    {
        return DB::transaction(function () use ($id, $periods, $accountingService, $sequenceService) {
            $subscription = MonthlySubscription::with('member')->lockForUpdate()->find($id);
            if (! $subscription) {
                return back()->withErrors(['error' => 'لم يتم العثور على سجل الاشتراك المحدد.']);
            }

            $periods->assertOpen(Carbon::create($subscription->year, $subscription->month, 1));

            $newStatus = ! $subscription->is_paid;

            if ($newStatus) {
                // فرض مبدأ الفصل بين المهام (Maker-Checker): لا يجوز لمنشئ سجل الاشتراك اعتماده وسداده بنفسه
                \App\Traits\HasApproval::checkNotSelf($subscription->created_by, auth()->id(), 'اعتماد سداد الاشتراك الشهري');
            } else {
                // فرض مبدأ الفصل بين المهام: لا يجوز لمن قام باعتماد السداد إلغاؤه بمفرده
                \App\Traits\HasApproval::checkNotSelf($subscription->approved_by ?? $subscription->created_by, auth()->id(), 'إلغاء سداد الاشتراك الشهري');
            }

            if ($newStatus) {
                // حالة 1: تسجيل السداد -> إصدار سند قبض وقيد يومية متزن
                $subPeriodDate = Carbon::createFromDate((int) $subscription->year, (int) $subscription->month, 1)->endOfMonth()->format('Y-m-d');
                $bankAccount = fund_account('default_bank', '1101');
                $subscriptionAccount = fund_account('subscriptions_revenue', '4101');

                $voucherId = null;
                $journalEntryId = null;

                if ($bankAccount && $subscriptionAccount) {
                    $voucher = Voucher::create([
                        'voucher_number' => $sequenceService->nextVoucherNumber('receipt', $subPeriodDate),
                        'type' => 'receipt',
                        'amount' => $subscription->subscription_amount,
                        'member_id' => $subscription->member_id,
                        'payment_method' => 'bank_transfer',
                        'voucher_date' => $subPeriodDate,
                        'notes' => "تحصيل اشتراك شهر {$subscription->month} / {$subscription->year} للعضو ".($subscription->member?->name ?? ''),
                        'created_by' => auth()->id(),
                    ]);
                    $voucherId = $voucher->id;

                    $entry = $accountingService->createJournalEntry(
                        date: $subPeriodDate,
                        description: "إثبات تحصيل اشتراك شهر ({$subscription->month}/{$subscription->year}) للعضو: ".($subscription->member?->name ?? ''),
                        lines: [
                            [
                                'account_id' => $bankAccount->id,
                                'debit' => $subscription->subscription_amount,
                                'credit' => 0,
                                'memo' => "تحصيل اشتراك شهر {$subscription->month}/{$subscription->year}",
                            ],
                            [
                                'account_id' => $subscriptionAccount->id,
                                'debit' => 0,
                                'credit' => $subscription->subscription_amount,
                                'memo' => "إيراد اشتراكات شهر {$subscription->month}/{$subscription->year}",
                            ],
                        ],
                        referenceType: MonthlySubscription::class,
                        referenceId: $subscription->id
                    );
                    $journalEntryId = $entry->id;
                    $voucher->update(['journal_entry_id' => $journalEntryId]);
                }

                $subscription->update([
                    'is_paid' => true,
                    'paid_at' => $subPeriodDate,
                    'voucher_id' => $voucherId,
                    'journal_entry_id' => $journalEntryId,
                    'approved_by' => auth()->id(),
                    'approved_at' => now(),
                ]);

                $message = 'تم تسجيل سداد الاشتراك بنجاح'.($voucherId ? " وإصدار سند قبض ورقم قيد يومية (#{$journalEntryId})." : '.');
            } else {
                // حالة 2: إلغاء السداد — التمييز الحتمي بين القيد الفردي والقيد الشهري المجمع لعدة أعضاء
                $originalEntry = $subscription->journal_entry_id
                    ? JournalEntry::with('lines')->lockForUpdate()->find($subscription->journal_entry_id)
                    : null;
                $originalVoucher = $subscription->voucher_id
                    ? Voucher::lockForUpdate()->find($subscription->voucher_id)
                    : null;

                $isSharedBatchJournal = $originalEntry && MonthlySubscription::where('journal_entry_id', $originalEntry->id)
                    ->where('id', '!=', $subscription->id)
                    ->exists();

                $isSharedBatchVoucher = $originalVoucher && (
                    $originalVoucher->member_id === null
                    || MonthlySubscription::where('voucher_id', $originalVoucher->id)
                        ->where('id', '!=', $subscription->id)
                        ->exists()
                );

                $reversalEntry = null;
                $cancelVoucher = null;

                if ($isSharedBatchJournal || $isSharedBatchVoucher) {
                    // قيد/سند مجمع لعدة أعضاء: يُثبت قيد عكسي جزئي بقيمة هذا العضو فقط دون عكس القيد المجمع لباقي الأعضاء
                    $subPeriodDate = Carbon::createFromDate((int) $subscription->year, (int) $subscription->month, 1)->endOfMonth()->format('Y-m-d');
                    $amount = round((float) $subscription->subscription_amount, 2);

                    if ($originalVoucher && $amount > 0) {
                        $cancelVoucher = Voucher::create([
                            'voucher_number' => $sequenceService->nextVoucherNumber('payment', $subPeriodDate),
                            'type' => 'payment',
                            'amount' => $amount,
                            'member_id' => $subscription->member_id,
                            'payment_method' => 'bank_transfer',
                            'voucher_date' => $subPeriodDate,
                            'notes' => "سند صرف عكسي جزئي لتسوية إلغاء سداد اشتراك شهر {$subscription->month} / {$subscription->year} (مستقطع من السند المجمع رقم: {$originalVoucher->voucher_number})",
                            'created_by' => auth()->id(),
                        ]);
                    }

                    if ($originalEntry && $originalEntry->status !== 'reversed' && $amount > 0) {
                        $debitLine = $originalEntry->lines->firstWhere('debit', '>', 0);
                        $creditLine = $originalEntry->lines->firstWhere('credit', '>', 0);
                        $bankAccId = $debitLine?->account_id ?? fund_account('default_bank', '1101')?->id;
                        $subAccId = $creditLine?->account_id ?? fund_account('subscriptions_revenue', '4101')?->id;

                        if ($bankAccId && $subAccId) {
                            $reversalEntry = $accountingService->createJournalEntry(
                                date: $subPeriodDate,
                                description: "قيد عكسي جزئي لتسوية إلغاء سداد اشتراك شهر ({$subscription->month}/{$subscription->year}) للعضو: ".($subscription->member?->name ?? '')." (مستقطع من القيد المجمع #{$originalEntry->id})",
                                lines: [
                                    [
                                        'account_id' => $subAccId,
                                        'debit' => $amount,
                                        'credit' => 0,
                                        'memo' => "عكس إيراد اشتراك شهر {$subscription->month}/{$subscription->year}",
                                    ],
                                    [
                                        'account_id' => $bankAccId,
                                        'debit' => 0,
                                        'credit' => $amount,
                                        'memo' => "رد/تسوية سداد اشتراك شهر {$subscription->month}/{$subscription->year}",
                                    ],
                                ],
                                referenceType: $cancelVoucher ? Voucher::class : null,
                                referenceId: $cancelVoucher?->id,
                                createdBy: auth()->id()
                            );

                            if ($cancelVoucher) {
                                $cancelVoucher->update(['journal_entry_id' => $reversalEntry->id]);
                            }
                        }
                    }
                } else {
                    // قيد فردي لاشتراك واحد: إنشاء قيد عكسي رسمي كامل عبر reverseJournalEntry
                    $subPeriodDate = Carbon::createFromDate((int) $subscription->year, (int) $subscription->month, 1)->endOfMonth()->format('Y-m-d');
                    if ($originalEntry && $originalEntry->status !== 'reversed') {
                        $reason = "إلغاء سداد اشتراك شهر ({$subscription->month}/{$subscription->year}) للعضو: ".($subscription->member?->name ?? '');
                        $reversalEntry = $accountingService->reverseJournalEntry(
                            entry: $originalEntry,
                            reason: $reason,
                            reversalDate: $subPeriodDate,
                            userId: auth()->id()
                        );
                    }

                    if ($originalVoucher) {
                        $cancelVoucher = Voucher::create([
                            'voucher_number' => $sequenceService->nextVoucherNumber('payment', $subPeriodDate),
                            'type' => 'payment',
                            'amount' => $subscription->subscription_amount,
                            'member_id' => $subscription->member_id,
                            'payment_method' => 'bank_transfer',
                            'voucher_date' => $subPeriodDate,
                            'journal_entry_id' => $reversalEntry?->id,
                            'notes' => "سند صرف عكسي لتسوية إلغاء سداد اشتراك شهر {$subscription->month} / {$subscription->year} (سند التحصيل الأصلي رقم: {$originalVoucher->voucher_number})",
                            'created_by' => auth()->id(),
                        ]);

                        $originalVoucher->update([
                            'notes' => "سند ملغى - تم إلغاء سداد الاشتراك بالسند العكسي رقم {$cancelVoucher->voucher_number} بتاريخ {$subPeriodDate}",
                        ]);
                    }
                }

                // CONC-06: تصفير المؤشرات voucher_id و journal_entry_id عند إلغاء السداد لمنع الإشارة لقيود معكوسة
                $subscription->update([
                    'is_paid' => false,
                    'paid_at' => null,
                    'voucher_id' => null,
                    'journal_entry_id' => null,
                    'approved_by' => null,
                    'approved_at' => null,
                ]);

                $message = 'تم إلغاء سداد الاشتراك وإثبات القيد العكسي بنجاح.';
            }

            MemberHistoricalMatrixService::clearMemberCache($subscription->member_id);

            $redirectTo = $this->sanitizeRedirectTo(request('redirect_to'));
            if ($redirectTo) {
                return redirect($redirectTo)->with('success', $message);
            }

            return back()->with('success', $message);
        });
    }

    // تصدير الاشتراكات إلى Excel مع دعم فلترة الفترة والجهات والإدارات
    public function exportExcel(Request $request)
    {
        $periodType = $request->input('period_type', 'single');
        $month = (int) $request->input('month', date('n'));
        $year = (int) $request->input('year', date('Y'));
        $fromMonth = (int) $request->input('from_month', $month);
        $fromYear = (int) $request->input('from_year', $year);
        $toMonth = (int) $request->input('to_month', $month);
        $toYear = (int) $request->input('to_year', $year);

        $selectedEntityIds = array_values(array_filter((array) $request->input('entity_ids', [])));
        $selectedDepartmentIds = array_values(array_filter((array) $request->input('department_ids', [])));

        $subQuery = DB::table('monthly_subscriptions')
            ->join('members', 'monthly_subscriptions.member_id', '=', 'members.id')
            ->leftJoin('subscription_types', 'monthly_subscriptions.subscription_type_id', '=', 'subscription_types.id')
            ->leftJoin('subscription_details', 'monthly_subscriptions.subscription_detail_id', '=', 'subscription_details.id')
            ->leftJoin('entities', 'members.entity_id', '=', 'entities.id')
            ->leftJoin('departments', 'members.department_id', '=', 'departments.id');

        if ($periodType === 'range' && $fromYear && $fromMonth && $toYear && $toMonth) {
            $fromVal = ($fromYear * 100) + $fromMonth;
            $toVal = ($toYear * 100) + $toMonth;
            if ($fromVal > $toVal) {
                [$fromVal, $toVal] = [$toVal, $fromVal];
            }
            $subQuery->whereRaw('(monthly_subscriptions.year * 100 + monthly_subscriptions.month) BETWEEN ? AND ?', [$fromVal, $toVal]);
        } else {
            $subQuery->where('monthly_subscriptions.year', $year)
                ->where('monthly_subscriptions.month', $month);
        }

        if (!empty($selectedEntityIds)) {
            $subQuery->whereIn('members.entity_id', $selectedEntityIds);
        }

        if (!empty($selectedDepartmentIds)) {
            $subQuery->whereIn('members.department_id', $selectedDepartmentIds);
        }

        $subscriptions = $subQuery->select(
            'members.employee_id',
            'members.name',
            'members.national_id',
            'entities.name as entity_name',
            'departments.name as department_name',
            'monthly_subscriptions.year',
            'monthly_subscriptions.month',
            'monthly_subscriptions.deduction_date',
            'subscription_types.name as type_name',
            'subscription_details.name as detail_name',
            'monthly_subscriptions.basic_salary',
            'monthly_subscriptions.deduction_percentage',
            'monthly_subscriptions.subscription_amount',
            'monthly_subscriptions.is_paid'
        )->orderBy('monthly_subscriptions.year', 'desc')
         ->orderBy('monthly_subscriptions.month', 'desc')
         ->orderBy('members.name')
         ->get();

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setRightToLeft(true);
        $headers = [
            'رقم الموظف', 'اسم الموظف', 'الرقم القومي', 'الجهة', 'الإدارة', 'السنة', 'الشهر', 'تاريخ الاستقطاع', 'نوع الاشتراك', 'بند الاشتراك',
            'الأجر الأساسي', 'نسبة الخصم', 'الاشتراك الشهري', 'حالة السداد',
        ];

        foreach ($headers as $index => $header) {
            $column = chr(65 + $index);
            $sheet->setCellValue($column.'1', $header);
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        foreach ($subscriptions as $rowIndex => $subscription) {
            $row = $rowIndex + 2;
            $values = [
                $subscription->employee_id ?? '---',
                $subscription->name,
                $subscription->national_id ? "'".$subscription->national_id : '---',
                $subscription->entity_name ?? '---',
                $subscription->department_name ?? '---',
                $subscription->year,
                $subscription->month,
                $subscription->deduction_date,
                $subscription->type_name,
                $subscription->detail_name,
                $subscription->basic_salary,
                ($subscription->deduction_percentage ? $subscription->deduction_percentage.'%' : '-'),
                $subscription->subscription_amount,
                $subscription->is_paid ? 'مسدد' : 'غير مسدد',
            ];

            foreach ($values as $index => $value) {
                $sheet->setCellValue(chr(65 + $index).$row, $value);
            }
        }

        $sheet->getStyle('A1:N1')->getFont()->setBold(true);
        $writer = new Xlsx($spreadsheet);
        if ($periodType === 'range') {
            $fileName = "subscriptions_range_{$fromYear}_{$fromMonth}_to_{$toYear}_{$toMonth}.xlsx";
        } else {
            $fileName = "subscriptions_{$year}_{$month}.xlsx";
        }

        return response()->streamDownload(
            fn () => $writer->save('php://output'),
            $fileName,
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        );
    }

    // تحميل نموذج إكسيل للاشتراكات (4 أعمدة موحدة)
    public function downloadTemplate()
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setRightToLeft(true);

        $headers = [
            'الرقم القومي (١٤ رقم)',
            'اسم العضو الرباعي',
            'رقم الموظف',
            'قيمة الاشتراك المستقطع',
        ];

        foreach ($headers as $index => $header) {
            $col = chr(65 + $index);
            $sheet->setCellValue($col.'1', $header);
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $sheet->getStyle('A1:D1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1F4E79']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);

        $sheet->getRowDimension(1)->setRowHeight(30);

        $writer = new Xlsx($spreadsheet);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="monthly_subscriptions_template.xlsx"');
        header('Cache-Control: max-age=0');
        $writer->save('php://output');
        exit;
    }

    // استيراد الاشتراكات من ملف Excel مع جلب الأجر الأساسي ونسبة الخصم تلقائياً
    public function importExcel(Request $request)
    {
        // ==========================================
        // المرحلة الأولى: استلام الملف والفحص المبدئي
        // ==========================================
        if (! $request->has('import_decision')) {
            $request->validate([
                'file' => 'required|mimes:xlsx,xls,csv|max:10240',
                'month' => 'nullable|integer|min:1|max:12',
                'months' => 'nullable|array',
                'months.*' => 'integer|min:1|max:12',
                'year' => 'required|integer|min:1994',
                'deduction_date' => 'required|date',
                'subscription_type_id' => 'required|exists:subscription_types,id',
                'subscription_detail_id' => 'required|exists:subscription_details,id',
            ]);

            $months = $request->input('months');
            if (empty($months)) {
                $monthVal = $request->input('month');
                if ($monthVal === null) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'month' => 'يرجى تحديد شهر أو أشهر الاستحقاق للاستيراد.',
                    ]);
                }
                $months = [$monthVal];
            }
            $months = array_values(array_filter(array_unique(array_map('intval', (array) $months)), fn ($m) => $m >= 1 && $m <= 12));
            if (empty($months)) {
                $months = [(int) $request->input('month', 1)];
            }

            // حفظ الملف مؤقتاً باسم فريد لعزل عمليات المستخدمين ومنع السباق (VAL-04)
            $uniqueFilename = 'import_'.(string) Str::uuid().'.xlsx';
            $path = $request->file('file')->storeAs('temp_imports', $uniqueFilename, 'local');

            $fullPath = Storage::disk('local')->path($path);

            // حفظ بيانات الفورم والمسار في الـ Session
            session([
                'import_data' => array_merge(
                    $request->only(['year', 'deduction_date', 'subscription_type_id', 'subscription_detail_id']),
                    [
                        'month' => $months[0],
                        'months' => $months,
                        'file_path' => $path,
                    ]
                ),
            ]);

            // قراءة الملف من المسار المطلق المضمون
            $spreadsheet = IOFactory::load($fullPath);
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray();

            // إزالة صف العناوين (الهيدر)
            array_shift($rows);

            $duplicateCount = 0;
            $newCount = 0;

            foreach ($rows as $row) {
                if (empty($row[0]) && empty($row[2])) {
                    continue;
                } // تخطي الصفوف الفارغة

                // البحث عن العضو بالرقم القومي (العمود A) أو رقم الموظف (العمود C)
                $member = Member::where('national_id', $row[0])->orWhere('employee_id', $row[2])->first();

                if ($member) {
                    foreach ($months as $m) {
                        $exists = DB::table('monthly_subscriptions')->where([
                            'member_id' => $member->id,
                            'year' => $request->year,
                            'month' => $m,
                            'subscription_type_id' => $request->subscription_type_id,
                            'subscription_detail_id' => $request->subscription_detail_id,
                        ])->exists();

                        if ($exists) {
                            $duplicateCount++;
                        } else {
                            $newCount++;
                        }
                    }
                }
            }

            // إذا وجد تكرار، نعرض شاشة "القرار"
            if ($duplicateCount > 0) {
                return view('subscriptions.import_decision', compact('duplicateCount', 'newCount', 'path'));
            }

            // إذا لم يوجد تكرار، نستكمل كـ "إضافة فقط"
            $request->merge(['import_decision' => 'insert_only']);
        }

        // ==========================================
        // المرحلة الثانية: تنفيذ قرار المدير
        // ==========================================
        $request->validate([
            'import_decision' => 'required|in:overwrite,skip,insert_only,cancel',
            'import_path' => 'nullable|string',
        ]);

        $decision = $request->input('import_decision');
        $importData = session('import_data');

        // تحديد مسار الملف المؤقت الفريد المحفوظ
        $filePath = $request->input('import_path') ?? ($importData['file_path'] ?? null);

        // التوافق الرجعي في حال عدم وجود مسار مخصص
        if (! $filePath && Storage::disk('local')->exists('temp_imports/pending_import.xlsx')) {
            $filePath = 'temp_imports/pending_import.xlsx';
        }

        if ($decision === 'cancel') {
            if ($filePath && Storage::disk('local')->exists($filePath)) {
                Storage::disk('local')->delete($filePath);
            }
            session()->forget('import_data');

            return redirect()->route('subscriptions.index')->with('info', 'تم إلغاء عملية الاستيراد بناءً على طلبك.');
        }

        if (! $importData || ! $filePath || ! Storage::disk('local')->exists($filePath)) {
            return redirect()->route('subscriptions.index')->with('error', 'انتهت صلاحية جلسة الاستيراد أو لم يتم العثور على الملف المعلق. يرجى إعادة رفع الملف.');
        }

        $fullPath = Storage::disk('local')->path($filePath);

        $insertedSubscriptionIds = [];
        $distinctMemberIds = [];
        $sampleInserted = [];
        $unmatchedRows = [];
        $totalFileRows = 0;
        $totalImportedAmount = 0.0;
        $voucherCreated = null;
        $journalEntryIdCreated = null;
        $months = $importData['months'] ?? [(int) ($importData['month'] ?? 1)];

        try {
            // تغليف معالجة الاستيراد في معاملة ذرية كاملة (CONC-01)
            DB::transaction(function () use (
                $fullPath, $importData, $decision, $months,
                &$insertedSubscriptionIds, &$distinctMemberIds, &$sampleInserted,
                &$unmatchedRows, &$totalFileRows, &$totalImportedAmount,
                &$voucherCreated, &$journalEntryIdCreated
            ) {
                $spreadsheet = IOFactory::load($fullPath);
                $rows = $spreadsheet->getActiveSheet()->toArray();
                array_shift($rows); // إزالة العناوين

                foreach ($rows as $rowIdx => $row) {
                    if (empty($row[0]) && empty($row[2])) {
                        continue;
                    }
                    $totalFileRows++;
                    $rowNum = $rowIdx + 2; // رقم الصف في ملف الإكسيل

                    $member = Member::with('subscriptionEnrollment')
                        ->where('national_id', $row[0])
                        ->orWhere('employee_id', $row[2])
                        ->first();

                    if (! $member) {
                        $unmatchedRows[] = [
                            'row_num' => $rowNum,
                            'national_id' => $row[0] ?? '',
                            'employee_id' => $row[2] ?? '',
                            'name' => $row[1] ?? '',
                            'amount' => (float) str_replace(',', '', (string) ($row[3] ?? 0)),
                            'reason' => 'الرقم القومي أو كود الموظف غير مسجل بقاعدة بيانات أعضاء الصندوق',
                        ];
                        continue;
                    }

                    $distinctMemberIds[] = $member->id;

                    foreach ($months as $targetMonth) {
                        // التحقق من حظر الاستقطاع خلال شهور الإجازة بدون مرتب (G2A-01)
                        if (\App\Models\MemberUnpaidLeave::isMonthCovered($member->id, (int) $importData['year'], $targetMonth)) {
                            $unmatchedRows[] = [
                                'row_num' => $rowNum,
                                'national_id' => $member->national_id,
                                'employee_id' => $member->employee_id,
                                'name' => $member->name,
                                'amount' => (float) str_replace(',', '', (string) ($row[3] ?? 0)),
                                'reason' => "العضو في إجازة بدون مرتب موثقة لشهر {$targetMonth} (محظور الاستقطاع)",
                            ];
                            continue;
                        }

                        $matchThese = [
                            'member_id' => $member->id,
                            'year' => $importData['year'],
                            'month' => $targetMonth,
                            'subscription_type_id' => $importData['subscription_type_id'],
                            'subscription_detail_id' => $importData['subscription_detail_id'],
                        ];

                        $amount = (float) str_replace(',', '', (string) ($row[3] ?? 0));
                        $salary = $member->activeSalaryAsOf(Carbon::create($importData['year'], $targetMonth, 1)) ?? 0;
                        $percentage = $member->subscriptionEnrollment?->age_rate_percentage ?? $member->deduction_percentage ?? 0;

                        $updateData = [
                            'deduction_date' => $importData['deduction_date'],
                            'basic_salary' => $salary,
                            'deduction_percentage' => $percentage,
                            'subscription_amount' => $amount,
                            'is_paid' => true,
                            'updated_at' => now(),
                        ];

                        if ($decision === 'overwrite') {
                            $existing = DB::table('monthly_subscriptions')->where($matchThese)->first();
                            $wasPaid = $existing ? (bool) $existing->is_paid : false;

                            DB::table('monthly_subscriptions')->updateOrInsert($matchThese, array_merge($updateData, ['created_at' => now()]));
                            $updated = DB::table('monthly_subscriptions')->where($matchThese)->first();
                            if ($updated) {
                                $insertedSubscriptionIds[] = $updated->id;
                                if (count($sampleInserted) < 15) {
                                    $sampleInserted[] = [
                                        'member_name' => $member->name,
                                        'national_id' => $member->national_id,
                                        'month' => $targetMonth,
                                        'year' => $importData['year'],
                                        'amount' => $amount,
                                    ];
                                }
                                // في الاستبدال: احتساب الصفوف غير المدفوعة سابقاً فقط لمنع مضاعفة الإيراد (CONC-01)
                                if (! $wasPaid) {
                                    $totalImportedAmount += (float) $amount;
                                }
                            }
                        } elseif ($decision === 'skip' || $decision === 'insert_only') {
                            $exists = DB::table('monthly_subscriptions')->where($matchThese)->exists();
                            if (! $exists) {
                                $newSubId = DB::table('monthly_subscriptions')->insertGetId(array_merge($matchThese, $updateData, ['created_at' => now()]));
                                $insertedSubscriptionIds[] = $newSubId;
                                if (count($sampleInserted) < 15) {
                                    $sampleInserted[] = [
                                        'member_name' => $member->name,
                                        'national_id' => $member->national_id,
                                        'month' => $targetMonth,
                                        'year' => $importData['year'],
                                        'amount' => $amount,
                                    ];
                                }
                                $totalImportedAmount += (float) $amount;
                            }
                        }
                    }
                }

                // الحوكمة المحاسبية: إصدار سند قبض مجمع وقيد يومية عبر SequenceService
                if ($totalImportedAmount > 0 && ! empty($insertedSubscriptionIds)) {
                    $bankAccount = fund_account('default_bank', '1101');
                    $subscriptionAccount = fund_account('subscriptions_revenue', '4101');

                    if ($bankAccount && $subscriptionAccount) {
                        $sequenceService = app(SequenceService::class);
                        $primaryMonth = $importData['month'] ?? ($months[0] ?? 1);
                        $primaryYear = $importData['year'] ?? date('Y');
                        $importPeriodDate = Carbon::createFromDate((int) $primaryYear, (int) $primaryMonth, 1)->endOfMonth()->format('Y-m-d');

                        if (!empty($importData['deduction_date'])) {
                            $parsedDeduction = Carbon::parse($importData['deduction_date']);
                            if ((int) $parsedDeduction->year === (int) $primaryYear && (int) $parsedDeduction->month === (int) $primaryMonth) {
                                $importPeriodDate = $parsedDeduction->format('Y-m-d');
                            }
                        }

                        $voucherNumber = $sequenceService->nextVoucherNumber('receipt', $importPeriodDate);

                        $monthsLabel = count($months) > 1 ? implode('، ', $months) : $months[0];
                        $voucher = Voucher::create([
                            'voucher_number' => $voucherNumber,
                            'type' => 'receipt',
                            'amount' => $totalImportedAmount,
                            'member_id' => null,
                            'payment_method' => 'bank_transfer',
                            'voucher_date' => $importPeriodDate,
                            'notes' => "إثبات تحصيل اشتراكات أشهر ({$monthsLabel}/{$importData['year']}) عبر ملف استيراد الإكسيل",
                        ]);
                        $voucherCreated = $voucher;

                        $accountingService = app(AccountingService::class);
                        $entry = $accountingService->createJournalEntry(
                            date: $importPeriodDate,
                            description: "إثبات إيرادات اشتراكات أشهر ({$monthsLabel}/{$importData['year']}) من ملف الاستيراد - إجمالي ".count($insertedSubscriptionIds).' اشتراك',
                            lines: [
                                [
                                    'account_id' => $bankAccount->id,
                                    'debit' => $totalImportedAmount,
                                    'credit' => 0,
                                    'memo' => "تحصيل اشتراكات أشهر {$monthsLabel}/{$importData['year']} بالبنك",
                                ],
                                [
                                    'account_id' => $subscriptionAccount->id,
                                    'debit' => 0,
                                    'credit' => $totalImportedAmount,
                                    'memo' => "إيرادات اشتراكات أشهر {$monthsLabel}/{$importData['year']}",
                                ],
                            ],
                            referenceType: MonthlySubscription::class,
                            referenceId: $voucher->id
                        );

                        $voucher->update(['journal_entry_id' => $entry->id]);
                        $journalEntryIdCreated = $entry->id;

                        DB::table('monthly_subscriptions')->whereIn('id', $insertedSubscriptionIds)->update([
                            'voucher_id' => $voucher->id,
                            'journal_entry_id' => $entry->id,
                            'paid_at' => $importPeriodDate,
                        ]);
                    }
                }
            });
        } finally {
            // تنظيف السيرفر من الملف المؤقت والسيشن بعد الانتهاء دائماً
            if ($filePath && Storage::disk('local')->exists($filePath)) {
                Storage::disk('local')->delete($filePath);
            }
            session()->forget('import_data');
        }

        $typeName = DB::table('subscription_types')->where('id', $importData['subscription_type_id'])->value('name') ?? 'اشتراكات';
        $detailName = DB::table('subscription_details')->where('id', $importData['subscription_detail_id'])->value('name') ?? 'بند عام';

        $decisionLabels = [
            'overwrite' => 'تحديث واستبدال السجلات المكررة',
            'skip' => 'تخطي المكرر وإضافة الجديد فقط',
            'insert_only' => 'إضافة اشتراكات جديدة',
        ];

        $importReport = [
            'month' => $importData['month'] ?? ($months[0] ?? 1),
            'months' => $months,
            'year' => $importData['year'],
            'deduction_date' => $importData['deduction_date'],
            'type_name' => $typeName,
            'detail_name' => $detailName,
            'decision' => $decision,
            'decision_label' => $decisionLabels[$decision] ?? $decision,
            'total_file_rows' => $totalFileRows,
            'inserted_count' => count($insertedSubscriptionIds),
            'distinct_members_count' => count(array_unique($distinctMemberIds)),
            'total_amount' => $totalImportedAmount,
            'voucher' => $voucherCreated,
            'journal_entry_id' => $journalEntryIdCreated,
            'unmatched_rows' => $unmatchedRows,
            'sample_inserted' => $sampleInserted,
        ];

        $primaryMonth = $importData['month'] ?? ($months[0] ?? 1);
        $primaryYear = $importData['year'] ?? date('Y');
        $successMsg = 'تم استيراد ومعالجة ملف الاشتراكات بنجاح. إجمالي المسجل: '.count($insertedSubscriptionIds).' اشتراكاً لـ '.count(array_unique($distinctMemberIds)).' عضواً بقيمة '.number_format($totalImportedAmount, 2).' ج.م.';
        if (count($unmatchedRows) > 0) {
            $successMsg .= ' (يوجد '.count($unmatchedRows).' صف لم يتم إدراجه لعدم تطابق الرقم القومي)';
        }

        session()->flash('import_report', $importReport);

        return redirect()->route('subscriptions.index', [
            'month' => $primaryMonth,
            'year' => $primaryYear,
        ])->with('success', $successMsg)->with('import_report', $importReport);
    }

    // عرض صفحة تقرير الاستيراد وفحص نتائج الاشتراكات المستقلة
    public function showImportReport(Request $request)
    {
        $importReport = session('import_report');
        if (! $importReport) {
            $month = (int) $request->input('month', 10);
            $year = (int) $request->input('year', 2026);
            $filterDate = $request->input('date');

            $query = DB::table('monthly_subscriptions')
                ->where('year', $year)
                ->where('month', $month);

            if ($filterDate) {
                $query->whereDate('created_at', $filterDate);
            }

            $subs = $query->get();
            $totalAmount = (float) $subs->sum('subscription_amount');
            $insertedCount = $subs->count();
            $distinctMembersCount = $subs->pluck('member_id')->unique()->count();

            $details = DB::table('monthly_subscriptions')
                ->join('subscription_types', 'monthly_subscriptions.subscription_type_id', '=', 'subscription_types.id')
                ->leftJoin('subscription_details', 'monthly_subscriptions.subscription_detail_id', '=', 'subscription_details.id')
                ->where('monthly_subscriptions.year', $year)
                ->where('monthly_subscriptions.month', $month);

            if ($filterDate) {
                $details->whereDate('monthly_subscriptions.created_at', $filterDate);
            }

            $breakdown = $details->select(
                'subscription_types.name as type_name',
                'subscription_details.name as detail_name',
                DB::raw('count(*) as count'),
                DB::raw('sum(monthly_subscriptions.subscription_amount) as amount')
            )->groupBy('subscription_types.name', 'subscription_details.name')->get();

            $voucherIds = $subs->pluck('voucher_id')->filter()->unique();
            $vouchers = DB::table('vouchers')->whereIn('id', $voucherIds)->get();

            $importReport = [
                'month' => $month,
                'year' => $year,
                'deduction_date' => $subs->first()?->deduction_date ?? "{$year}-{$month}-01",
                'type_name' => 'تقرير فحص واستيراد الاشتراكات',
                'detail_name' => $breakdown->pluck('detail_name')->filter()->implode(' + ') ?: 'كافة البنود المستوردة',
                'decision' => 'audit_report',
                'decision_label' => 'تقرير فحص وتدقيق السجلات المستوردة',
                'total_file_rows' => $insertedCount,
                'inserted_count' => $insertedCount,
                'distinct_members_count' => $distinctMembersCount,
                'total_amount' => $totalAmount,
                'vouchers' => $vouchers,
                'voucher' => $vouchers->first(),
                'breakdown' => $breakdown,
                'unmatched_rows' => [],
                'sample_inserted' => [],
            ];
        }

        return view('subscriptions.import_report', compact('importReport'));
    }

    // تحديث بيانات اشتراك فردي من خلال النافذة المنبثقة
    public function updateSingle(Request $request, $id)
    {
        $request->validate([
            'deduction_date' => 'required|date',
            'subscription_type_id' => 'required|exists:subscription_types,id',
            'subscription_detail_id' => 'required|exists:subscription_details,id',
            'subscription_amount' => 'required|numeric|min:0',
            'basic_salary' => 'nullable|numeric|min:0',
            'deduction_percentage' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string|max:255',
        ]);

        return DB::transaction(function () use ($request, $id) {
            $sub = MonthlySubscription::where('id', $id)->lockForUpdate()->firstOrFail();

            if ($sub->is_paid && $sub->journal_entry_id && round((float) $sub->subscription_amount, 2) !== round((float) $request->subscription_amount, 2)) {
                return back()->withErrors(['error' => 'لا يمكن تعديل قيمة اشتراك مسدد بالفعل ومقيد دفترياً. يجب إلغاء السداد وعكس القيد المحاسبي أولاً.']);
            }

            $updateData = [
                'deduction_date' => $request->deduction_date,
                'subscription_type_id' => $request->subscription_type_id,
                'subscription_detail_id' => $request->subscription_detail_id,
                'subscription_amount' => $request->subscription_amount,
                'updated_at' => now(),
            ];

            if ($request->filled('basic_salary')) {
                $updateData['basic_salary'] = $request->basic_salary;
            }
            if ($request->filled('deduction_percentage')) {
                $updateData['deduction_percentage'] = $request->deduction_percentage;
            }
            if ($request->has('notes')) {
                $updateData['notes'] = $request->notes;
            }

            $sub->update($updateData);

            // مسح كاش مصفوفة العضو فوراً لضمان تحديث الأرقام مباشرة
            MemberHistoricalMatrixService::clearMemberCache($sub->member_id);

            $redirectTo = $this->sanitizeRedirectTo($request->input('redirect_to'));
            if ($redirectTo) {
                return redirect($redirectTo)->with('success', 'تم تعديل بيانات اشتراك العضو بنجاح.');
            }

            return back()->with('success', 'تم تعديل بيانات اشتراك العضو بنجاح.');
        });
    }

    // حفظ وتحديث اشتراكات الشهر بالكامل للعضو في مصفوفة الاشتراكات الذكية
    public function saveMemberMonthSubscriptions(Request $request, Member $member)
    {
        $request->validate([
            'month' => 'required|integer|min:1|max:12',
            'year' => 'required|integer|min:1990|max:2050',
            'deduction_date' => 'nullable|date',
            'items' => 'required|array',
            'items.*.amount' => 'nullable|numeric|min:0',
            'items.*.notes' => 'nullable|string|max:255',
        ]);

        $month = (int) $request->month;
        $year = (int) $request->year;
        $targetMonthEnd = Carbon::createFromDate($year, $month, 1)->endOfMonth()->format('Y-m-d');
        if ($request->deduction_date) {
            $parsedDeduction = Carbon::parse($request->deduction_date);
            if ((int) $parsedDeduction->year === $year && (int) $parsedDeduction->month === $month) {
                $deductionDate = $parsedDeduction->format('Y-m-d');
            } else {
                $deductionDate = $targetMonthEnd;
            }
        } else {
            $deductionDate = $targetMonthEnd;
        }
        $salary = $member->activeSalaryAsOf(Carbon::create($year, $month, 1)) ?? $member->basic_salary ?? 0;
        $percentage = $member->subscriptionEnrollment?->age_rate_percentage ?? $member->deduction_percentage ?? 0;

        // حظر تسجيل أو تعديل اشتراكات دورية إذا كان العضو في إجازة بدون مرتب خلال هذا الشهر (G2A-01)
        if (MemberUnpaidLeave::isMonthCovered($member->id, $year, $month)) {
            $msg = "لا يمكن تسجيل أو تعديل اشتراك دوري للشهر {$month}/{$year} لوجود إجازة بدون مرتب مسجلة للعضو. يتم السداد والتسوية حصراً من قسم الإجازات بدون مرتب.";
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'error' => $msg], 422);
            }

            return back()->withErrors(['error' => $msg]);
        }

        DB::beginTransaction();
        try {
            foreach ($request->items as $detailId => $itemData) {
                $detail = SubscriptionDetail::find($detailId);
                if (! $detail) {
                    continue;
                }

                $rawAmount = is_array($itemData) ? ($itemData['amount'] ?? null) : $itemData;
                $amount = (is_numeric($rawAmount) && (float) $rawAmount > 0) ? (float) $rawAmount : null;
                $notes = is_array($itemData) ? ($itemData['notes'] ?? null) : null;

                $existing = MonthlySubscription::where('member_id', $member->id)
                    ->where('month', $month)
                    ->where('year', $year)
                    ->where('subscription_detail_id', $detail->id)
                    ->lockForUpdate()
                    ->first();

                if ($amount !== null && $amount > 0) {
                    if ($existing) {
                        $amountChanged = round((float) $existing->subscription_amount, 2) !== round((float) $amount, 2);
                        if ($existing->is_paid && $existing->journal_entry_id) {
                            if ($amountChanged) {
                                throw new \Exception("لا يمكن تعديل قيمة اشتراك مسدد بالفعل ومقيد دفترياً (شهر {$month}/{$year}) من {$existing->subscription_amount} إلى {$amount}. يرجى إلغاء السداد وعكس القيد المحاسبي أولاً.");
                            }
                            if ((string) ($notes ?? '') === (string) ($existing->notes ?? '') || $notes === null) {
                                continue;
                            }
                        }
                        // لا يتم تغيير حالة السداد أو التاريخ من مدخلات العميل أبداً (VAL-02)
                        $existing->update([
                            'subscription_amount' => $amount,
                            'basic_salary' => $salary,
                            'deduction_percentage' => $percentage,
                            'deduction_date' => $deductionDate,
                            'notes' => $notes ?: $existing->notes,
                        ]);
                    } else {
                        // السجلات الجديدة تبدأ دائماً غير مسددة ويتم السداد حصراً عبر togglePayment مع قيد وسند
                        MonthlySubscription::create([
                            'member_id' => $member->id,
                            'month' => $month,
                            'year' => $year,
                            'subscription_type_id' => $detail->subscription_type_id,
                            'subscription_detail_id' => $detail->id,
                            'basic_salary' => $salary,
                            'deduction_percentage' => $percentage,
                            'subscription_amount' => $amount,
                            'is_paid' => false,
                            'paid_at' => null,
                            'deduction_date' => $deductionDate,
                            'notes' => $notes,
                        ]);
                    }
                } elseif ($existing && ($amount === null || $amount == 0)) {
                    // إذا كان المبلغ صفر أو فارغ ولم يكن مسدداً
                    if (! $existing->is_paid && ! $existing->voucher_id && ! $existing->journal_entry_id) {
                        $existing->delete();
                    } else {
                        throw new \Exception("لا يمكن تصفير أو حذف اشتراك مسدد مسبقاً (شهر {$month}/{$year}). يرجى إلغاء السداد رسمياً أولاً.");
                    }
                }
            }

            MemberHistoricalMatrixService::clearMemberCache($member);

            $monthSubsAfter = MonthlySubscription::where('member_id', $member->id)
                ->where('year', $year)
                ->where('month', $month)
                ->get(['subscription_detail_id', 'is_paid', 'subscription_amount']);

            $monthTotalAfter = (float) $monthSubsAfter->sum('subscription_amount');
            $monthPaidAfter = (float) $monthSubsAfter->where('is_paid', true)->sum('subscription_amount');
            $monthUnpaidAfter = (float) $monthSubsAfter->where('is_paid', false)->sum('subscription_amount');
            $monthPaidCount = $monthSubsAfter->where('is_paid', true)->count();
            $monthAllCount = $monthSubsAfter->count();
            $monthStatus = $monthAllCount === 0
                ? 'empty'
                : ($monthPaidCount === $monthAllCount ? 'paid' : ($monthPaidCount > 0 ? 'partial' : 'unpaid'));

            $paidDetailIds = $monthSubsAfter->where('is_paid', true)->pluck('subscription_detail_id')->values()->all();

            DB::commit();

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => "تم تحديث وحفظ اشتراكات شهر ({$month} / {$year}) للعضو {$member->name} بنجاح.",
                    'month_status' => $monthStatus,
                    'month_total' => round($monthTotalAfter, 2),
                    'paid_amount' => round($monthPaidAfter, 2),
                    'unpaid_amount' => round($monthUnpaidAfter, 2),
                    'paid_detail_ids' => $paidDetailIds,
                ]);
            }

            $defaultRedirect = route('members.statement', ['id' => $member->id, 'year' => $year]).'#tab-subscriptions';
            $redirectTo = $this->sanitizeRedirectTo($request->input('redirect_to'), $defaultRedirect);

            return redirect($redirectTo)->with('success', "تم تحديث وحفظ اشتراكات شهر ({$month} / {$year}) للعضو {$member->name} بنجاح.");
        } catch (\Exception $e) {
            DB::rollBack();
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'error' => $e->getMessage()], 422);
            }

            return back()->withErrors(['error' => 'حدث خطأ أثناء حفظ اشتراكات الشهر: '.$e->getMessage()]);
        }
    }

    /**
     * أداة مشتركة لتحصيل وترحيل مجموعة من بنود الاشتراكات غير المسددة دفعة واحدة بحوكمة محاسبية متزنة.
     */
    protected function collectAndPostSubscriptionItems(
        Collection $unpaidSubs,
        Member $member,
        int $year,
        string $paymentMethod,
        string $payDate,
        FinancialPeriodService $periods,
        AccountingService $accountingService,
        SequenceService $sequenceService
    ): array {
        foreach ($unpaidSubs->pluck('month')->unique() as $m) {
            $periods->assertOpen(Carbon::create($year, (int) $m, 1));
        }

        // فرض مبدأ الفصل بين المهام (Maker-Checker) على كافة البنود المراد اعتماد سدادها
        foreach ($unpaidSubs as $sub) {
            \App\Traits\HasApproval::checkNotSelf($sub->created_by, auth()->id(), 'اعتماد سداد الاشتراك الشهري');
        }

        $debitAccount = PaymentMethod::resolveAccount($paymentMethod, 'default_bank', '1101');
        $subscriptionAccount = fund_account('subscriptions_revenue', '4101');

        if (! $debitAccount || ! $subscriptionAccount) {
            throw new \RuntimeException('تعذر إتمام الترحيل المالي: حساب الخزينة/البنك أو حساب إيرادات الاشتراكات (4101) غير معرف في شجرة الحسابات.');
        }

        $totalPaidStr = '0.00';
        $voucherNumbers = [];
        $entryIds = [];

        foreach ($unpaidSubs as $sub) {
            $amount = (float) $sub->subscription_amount;
            $subMonth = (int) $sub->month;
            $detailName = $sub->subscriptionDetail?->name ?? 'اشتراك شهري';

            $voucher = Voucher::create([
                'voucher_number' => $sequenceService->nextVoucherNumber('receipt', $payDate),
                'type' => 'receipt',
                'amount' => $amount,
                'member_id' => $member->id,
                'payment_method' => $paymentMethod,
                'voucher_date' => $payDate,
                'notes' => "تحصيل اشتراك ({$detailName}) عن شهر {$subMonth} / {$year} للعضو {$member->name}",
                'created_by' => auth()->id(),
            ]);

            $entry = $accountingService->createJournalEntry(
                date: $payDate,
                description: "إثبات تحصيل اشتراك ({$detailName}) لشهر ({$subMonth}/{$year}) للعضو: {$member->name}",
                lines: [
                    [
                        'account_id' => $debitAccount->id,
                        'debit' => $amount,
                        'credit' => 0,
                        'memo' => "تحصيل اشتراك {$detailName} شهر {$subMonth}/{$year}",
                    ],
                    [
                        'account_id' => $subscriptionAccount->id,
                        'debit' => 0,
                        'credit' => $amount,
                        'memo' => "إيراد اشتراك {$detailName} شهر {$subMonth}/{$year}",
                    ],
                ],
                referenceType: MonthlySubscription::class,
                referenceId: $sub->id
            );

            $voucher->update(['journal_entry_id' => $entry->id]);

            $sub->update([
                'is_paid' => true,
                'paid_at' => $payDate,
                'voucher_id' => $voucher->id,
                'journal_entry_id' => $entry->id,
                'approved_by' => auth()->id(),
                'approved_at' => now(),
            ]);

            $totalPaidStr = bcadd($totalPaidStr, number_format($amount, 2, '.', ''), 2);
            $voucherNumbers[] = $voucher->voucher_number;
            $entryIds[] = '#'.$entry->id;
        }

        return [
            'count' => $unpaidSubs->count(),
            'total' => number_format((float) $totalPaidStr, 2),
            'vouchers' => implode('، ', $voucherNumbers),
            'entries' => implode('، ', $entryIds),
        ];
    }

    // سداد وترحيل كافة البنود المستحقة غير المسددة لشهر محدد للعضو مع إصدار السندات وقيود اليومية المزدوجة
    public function payMemberMonthSubscriptions(
        Request $request,
        Member $member,
        FinancialPeriodService $periods,
        AccountingService $accountingService,
        SequenceService $sequenceService
    ) {
        $request->validate([
            'month' => 'required|integer|min:1|max:12',
            'year' => 'required|integer|min:1990|max:2050',
            'payment_method' => PaymentMethod::validationRule(required: false),
            'payment_date' => 'nullable|date',
        ]);

        $month = (int) $request->month;
        $year = (int) $request->year;
        $paymentMethod = $request->input('payment_method') ?: 'bank_transfer';
        $payDate = $request->input('payment_date') ?: now()->format('Y-m-d');
        $defaultRedirect = route('members.statement', ['id' => $member->id, 'year' => $year]).'#tab-subscriptions';
        $redirectTo = $this->sanitizeRedirectTo($request->input('redirect_to'), $defaultRedirect);

        try {
            $result = DB::transaction(function () use ($member, $month, $year, $paymentMethod, $payDate, $periods, $accountingService, $sequenceService) {
                $unpaidSubs = MonthlySubscription::with('subscriptionDetail')
                    ->where('member_id', $member->id)
                    ->where('year', $year)
                    ->where('month', $month)
                    ->where('is_paid', false)
                    ->where('subscription_amount', '>', 0)
                    ->lockForUpdate()
                    ->get();

                if ($unpaidSubs->isEmpty()) {
                    throw new \RuntimeException("لا توجد بنود اشتراكات مستحقة غير مسددة لشهر ({$month} / {$year}).");
                }

                return $this->collectAndPostSubscriptionItems(
                    $unpaidSubs,
                    $member,
                    $year,
                    $paymentMethod,
                    $payDate,
                    $periods,
                    $accountingService,
                    $sequenceService
                );
            });

            MemberHistoricalMatrixService::clearMemberCache($member);

            $message = "تم سداد وترحيل ({$result['count']}) بند مستحق لشهر ({$month}/{$year}) بمبلغ ({$result['total']} ج.م) — سند قبض: [{$result['vouchers']}] وقيد يومية: [{$result['entries']}].";

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => true, 'message' => $message, 'result' => $result]);
            }

            return redirect($redirectTo)->with('success', $message);
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            throw $e;
        } catch (\Throwable $e) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'error' => $e->getMessage()], 422);
            }

            return redirect($redirectTo)->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * إلغاء سداد وعكس قيد بنود اشتراكات شهر محدد لعضو (عكس كافة البنود أو بنود محددة مختارة - الملاحظة 8)
     */
    public function reverseMemberMonthSubscriptions(
        Request $request,
        Member $member,
        FinancialPeriodService $periods,
        AccountingService $accountingService,
        SequenceService $sequenceService
    ) {
        $request->validate([
            'month' => 'required|integer|min:1|max:12',
            'year' => 'required|integer|min:1990|max:2050',
            'subscription_ids' => 'nullable|array',
            'subscription_ids.*' => 'integer|exists:monthly_subscriptions,id',
        ]);

        $month = (int) $request->month;
        $year = (int) $request->year;
        $subscriptionIds = array_filter((array) $request->input('subscription_ids', []));
        $defaultRedirect = route('members.statement', ['id' => $member->id, 'year' => $year]).'#tab-subscriptions';
        $redirectTo = $this->sanitizeRedirectTo($request->input('redirect_to'), $defaultRedirect);

        try {
            $periods->assertOpen(Carbon::create($year, $month, 1));

            $result = DB::transaction(function () use ($member, $month, $year, $subscriptionIds, $accountingService, $sequenceService) {
                $query = MonthlySubscription::with(['subscriptionDetail', 'member'])
                    ->where('member_id', $member->id)
                    ->where('year', $year)
                    ->where('month', $month)
                    ->where('is_paid', true)
                    ->lockForUpdate();

                if (!empty($subscriptionIds)) {
                    $query->whereIn('id', $subscriptionIds);
                }

                $paidSubs = $query->get();

                if ($paidSubs->isEmpty()) {
                    throw new \RuntimeException("لا توجد بنود اشتراكات مسددة لإلغائها وعكس قيدها في شهر ({$month} / {$year}).");
                }

                foreach ($paidSubs as $sub) {
                    // التحقق من الفصل بين المهام: لا يجوز لمن قام باعتماد السداد إلغاؤه بمفرده
                    \App\Traits\HasApproval::checkNotSelf($sub->approved_by ?? $sub->created_by, auth()->id(), 'إلغاء سداد الاشتراك الشهري');
                }

                $paidSubIds = $paidSubs->pluck('id')->all();
                $totalReversed = round((float) $paidSubs->sum('subscription_amount'), 2);
                $reversedCount = $paidSubs->count();
                $voucherNumbers = [];
                $entryIds = [];
                $subPeriodDate = Carbon::createFromDate($year, $month, 1)->endOfMonth()->format('Y-m-d');

                // تقييم القيود والسندات المشتركة مسبقاً قبل تصفير أي صف لمنع الازدواج العكسي عند تحديد عدة بنود
                $cancelVouchersByOrigId = [];
                $distinctVoucherIds = $paidSubs->pluck('voucher_id')->filter()->unique()->all();

                foreach ($distinctVoucherIds as $vId) {
                    $originalVoucher = Voucher::lockForUpdate()->find($vId);
                    if (!$originalVoucher || $originalVoucher->type !== 'receipt') {
                        continue;
                    }

                    $isSharedVoucher = $originalVoucher->member_id === null
                        || MonthlySubscription::where('voucher_id', $originalVoucher->id)
                            ->whereNotIn('id', $paidSubIds)
                            ->exists();

                    $groupAmount = round((float) $paidSubs->where('voucher_id', $vId)->sum('subscription_amount'), 2);
                    $voucherAmount = $isSharedVoucher ? $groupAmount : (float) $originalVoucher->amount;

                    if ($voucherAmount > 0) {
                        $cancelVoucher = Voucher::create([
                            'voucher_number' => $sequenceService->nextVoucherNumber('payment', $subPeriodDate),
                            'type' => 'payment',
                            'amount' => $voucherAmount,
                            'member_id' => $member->id,
                            'payment_method' => $originalVoucher->payment_method ?? 'bank_transfer',
                            'voucher_date' => $subPeriodDate,
                            'notes' => $isSharedVoucher
                                ? "سند صرف عكسي جزئي لتسوية إلغاء سداد اشتراكات شهر {$month} / {$year} (مستقطع من السند المجمع: {$originalVoucher->voucher_number})"
                                : "سند صرف عكسي لتسوية إلغاء سند القبض رقم ({$originalVoucher->voucher_number}) لاشتراك شهر {$month} / {$year}",
                            'created_by' => auth()->id(),
                        ]);

                        if (!$isSharedVoucher) {
                            $originalVoucher->update([
                                'notes' => trim(($originalVoucher->notes ?? '') . ' [ملغي بسند صرف عكسي رقم: ' . $cancelVoucher->voucher_number . ']'),
                            ]);
                        }

                        $cancelVouchersByOrigId[$vId] = $cancelVoucher;
                        $voucherNumbers[] = $cancelVoucher->voucher_number;
                    }
                }

                $reversalEntriesByOrigId = [];
                $distinctEntryIds = $paidSubs->pluck('journal_entry_id')->filter()->unique()->all();

                foreach ($distinctEntryIds as $eId) {
                    $originalEntry = JournalEntry::with('lines')->lockForUpdate()->find($eId);
                    if (!$originalEntry || $originalEntry->status === 'reversed') {
                        continue;
                    }

                    $isSharedEntry = MonthlySubscription::where('journal_entry_id', $originalEntry->id)
                        ->whereNotIn('id', $paidSubIds)
                        ->exists();

                    $groupSubs = $paidSubs->where('journal_entry_id', $eId);
                    $groupAmount = round((float) $groupSubs->sum('subscription_amount'), 2);

                    if ($isSharedEntry) {
                        if ($groupAmount > 0) {
                            $debitLine = $originalEntry->lines->firstWhere('debit', '>', 0);
                            $creditLine = $originalEntry->lines->firstWhere('credit', '>', 0);
                            $bankAccId = $debitLine?->account_id ?? fund_account('default_bank', '1101')?->id;
                            $subAccId = $creditLine?->account_id ?? fund_account('subscriptions_revenue', '4101')?->id;

                            if ($bankAccId && $subAccId) {
                                $detailNames = $groupSubs->map(fn ($s) => $s->subscriptionDetail?->name)->filter()->unique()->implode('، ');
                                $reversalEntry = $accountingService->createJournalEntry(
                                    date: $subPeriodDate,
                                    description: "قيد عكسي جزئي لتسوية إلغاء سداد ({$detailNames}) شهر ({$month}/{$year}) للعضو: {$member->name} (مستقطع من القيد المجمع #{$originalEntry->id})",
                                    lines: [
                                        [
                                            'account_id' => $subAccId,
                                            'debit' => $groupAmount,
                                            'credit' => 0,
                                            'memo' => "عكس إيراد اشتراك جزئي - شهر {$month}/{$year} - {$member->name}",
                                        ],
                                        [
                                            'account_id' => $bankAccId,
                                            'debit' => 0,
                                            'credit' => $groupAmount,
                                            'memo' => "عكس تحصيل بنكي جزئي - شهر {$month}/{$year} - {$member->name}",
                                        ],
                                    ],
                                    referenceType: MonthlySubscription::class,
                                    referenceId: $groupSubs->first()->id,
                                    createdBy: auth()->id()
                                );
                                $reversalEntriesByOrigId[$eId] = $reversalEntry;
                                $entryIds[] = $reversalEntry->id;
                            }
                        }
                    } else {
                        $reversalEntry = $accountingService->reverseJournalEntry(
                            entry: $originalEntry,
                            reason: "إلغاء سداد اشتراك شهر {$month} / {$year} للعضو: {$member->name}",
                            reversalDate: $subPeriodDate,
                            userId: auth()->id()
                        );
                        $reversalEntriesByOrigId[$eId] = $reversalEntry;
                        $entryIds[] = $reversalEntry->id;
                    }
                }

                // ربط سندات الإلغاء بقيودها العكسية وتحديث حالة الاشتراكات
                foreach ($paidSubs as $sub) {
                    if ($sub->voucher_id && isset($cancelVouchersByOrigId[$sub->voucher_id]) && $sub->journal_entry_id && isset($reversalEntriesByOrigId[$sub->journal_entry_id])) {
                        $cVoucher = $cancelVouchersByOrigId[$sub->voucher_id];
                        if (!$cVoucher->journal_entry_id) {
                            $cVoucher->update(['journal_entry_id' => $reversalEntriesByOrigId[$sub->journal_entry_id]->id]);
                        }
                    }

                    $sub->update([
                        'is_paid' => false,
                        'paid_at' => null,
                        'voucher_id' => null,
                        'journal_entry_id' => null,
                        'approved_by' => null,
                        'approved_at' => null,
                    ]);
                }

                return [
                    'count' => $reversedCount,
                    'total' => number_format($totalReversed, 2),
                    'vouchers' => implode(', ', array_unique($voucherNumbers)),
                    'entries' => implode(', ', array_unique($entryIds)),
                ];
            });

            MemberHistoricalMatrixService::clearMemberCache($member);

            $message = "تم بنجاح عكس قيد وإلغاء سداد ({$result['count']}) بند لاشتراكات شهر ({$month}/{$year}) بإجمالي ({$result['total']} ج.م).";
            if (!empty($result['entries'])) {
                $message .= " رقم القيد العكسي: [{$result['entries']}].";
            }
            if (!empty($result['vouchers'])) {
                $message .= " سند الصرف العكسي: [{$result['vouchers']}].";
            }

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => true, 'message' => $message, 'result' => $result]);
            }

            return redirect($redirectTo)->with('success', $message);
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            throw $e;
        } catch (\Throwable $e) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'error' => $e->getMessage()], 422);
            }

            return redirect($redirectTo)->withErrors(['error' => $e->getMessage()]);
        }
    }

    // سداد وترحيل كافة البنود المستحقة غير المسددة لسنة كاملة للعضو دفعة واحدة (زر موحد)
    public function payMemberYearSubscriptions(
        Request $request,
        Member $member,
        FinancialPeriodService $periods,
        AccountingService $accountingService,
        SequenceService $sequenceService
    ) {
        $request->validate([
            'year' => 'required|integer|min:1990|max:2050',
            'payment_method' => PaymentMethod::validationRule(required: false),
            'payment_date' => 'nullable|date',
        ]);

        $year = (int) $request->year;
        $paymentMethod = $request->input('payment_method') ?: 'bank_transfer';
        $payDate = $request->input('payment_date') ?: now()->format('Y-m-d');
        $defaultRedirect = route('members.statement', ['id' => $member->id, 'year' => $year]).'#tab-subscriptions';
        $redirectTo = $this->sanitizeRedirectTo($request->input('redirect_to'), $defaultRedirect);

        try {
            $result = DB::transaction(function () use ($member, $year, $paymentMethod, $payDate, $periods, $accountingService, $sequenceService) {
                $unpaidSubs = MonthlySubscription::with('subscriptionDetail')
                    ->where('member_id', $member->id)
                    ->where('year', $year)
                    ->where('is_paid', false)
                    ->where('subscription_amount', '>', 0)
                    ->orderBy('month')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                if ($unpaidSubs->isEmpty()) {
                    throw new \RuntimeException("لا توجد اشتراكات غير مسددة لسنة ({$year}) لترحيل سدادها.");
                }

                return $this->collectAndPostSubscriptionItems(
                    $unpaidSubs,
                    $member,
                    $year,
                    $paymentMethod,
                    $payDate,
                    $periods,
                    $accountingService,
                    $sequenceService
                );
            });

            MemberHistoricalMatrixService::clearMemberCache($member);

            $message = "تم سداد وترحيل كامل مستحقات سنة ({$year}) دفعة واحدة ({$result['count']} بنداً بمبلغ {$result['total']} ج.م) — تم الترحيل بنجاح لمصفوفة الـ 32 عاماً والتقارير المعتمدة.";

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => true, 'message' => $message, 'result' => $result]);
            }

            return redirect($redirectTo)->with('success', $message);
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            throw $e;
        } catch (\Throwable $e) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'error' => $e->getMessage()], 422);
            }

            return redirect($redirectTo)->withErrors(['error' => $e->getMessage()]);
        }
    }

    // حفظ وتحديث اشتراكات السنة بالكامل للعضو في مصفوفة الاشتراكات الذكية دفعة واحدة
    public function saveMemberYearSubscriptions(Request $request, Member $member)
    {
        $request->validate([
            'year' => 'required|integer|min:1990|max:2050',
            'months' => 'required|array',
            'months.*.deduction_date' => 'nullable|date',
            'months.*.items' => 'nullable|array',
        ]);

        $year = (int) $request->year;

        DB::beginTransaction();
        try {
            foreach ($request->months as $m => $monthData) {
                $month = (int) $m;
                if ($month < 1 || $month > 12) {
                    continue;
                }

                $deductionDate = ! empty($monthData['deduction_date']) ? $monthData['deduction_date'] : Carbon::create($year, $month, 1)->format('Y-m-d');
                $salary = $member->activeSalaryAsOf(Carbon::create($year, $month, 1)) ?? $member->basic_salary ?? 0;
                $percentage = $member->subscriptionEnrollment?->age_rate_percentage ?? $member->deduction_percentage ?? 0;

                $items = $monthData['items'] ?? [];
                foreach ($items as $detailId => $itemAmount) {
                    $detail = SubscriptionDetail::find($detailId);
                    if (! $detail) {
                        continue;
                    }

                    $rawVal = is_array($itemAmount) ? ($itemAmount['amount'] ?? null) : $itemAmount;
                    $notes = is_array($itemAmount) ? ($itemAmount['notes'] ?? null) : null;
                    $amount = (is_numeric($rawVal) && (float) $rawVal > 0) ? (float) $rawVal : null;

                    $existing = MonthlySubscription::where('member_id', $member->id)
                        ->where('month', $month)
                        ->where('year', $year)
                        ->where('subscription_detail_id', $detail->id)
                        ->lockForUpdate()
                        ->first();

                    if ($amount !== null && $amount > 0) {
                        // حظر تعديل أو تسجيل اشتراكات دورية إذا كان العضو في إجازة بدون مرتب خلال هذا الشهر (G2A-01)
                        if (MemberUnpaidLeave::isMonthCovered($member->id, $year, $month)) {
                            throw new \Exception("لا يمكن تسجيل أو تعديل اشتراك دوري للشهر {$month}/{$year} لوجود إجازة بدون مرتب مسجلة للعضو. يتم السداد والتسوية حصراً من قسم الإجازات بدون مرتب.");
                        }
                        if ($existing) {
                            $amountChanged = round((float) $existing->subscription_amount, 2) !== round((float) $amount, 2);
                            if ($existing->is_paid && $existing->journal_entry_id) {
                                if ($amountChanged) {
                                    throw new \Exception("لا يمكن تعديل قيمة اشتراك مسدد بالفعل ومقيد دفترياً (شهر {$month}/{$year}) من {$existing->subscription_amount} إلى {$amount}. يرجى إلغاء السداد وعكس القيد المحاسبي أولاً.");
                                }
                                if ((string) ($notes ?? '') === (string) ($existing->notes ?? '') || $notes === null) {
                                    continue;
                                }
                            }
                            // لا يتم تعديل حالة السداد عبر الحفظ السنوي الجماعي (VAL-02)
                            $existing->update([
                                'subscription_amount' => $amount,
                                'basic_salary' => $salary,
                                'deduction_percentage' => $percentage,
                                'deduction_date' => $deductionDate,
                                'notes' => $notes ?: $existing->notes,
                            ]);
                        } else {
                            MonthlySubscription::create([
                                'member_id' => $member->id,
                                'month' => $month,
                                'year' => $year,
                                'subscription_type_id' => $detail->subscription_type_id,
                                'subscription_detail_id' => $detail->id,
                                'basic_salary' => $salary,
                                'deduction_percentage' => $percentage,
                                'subscription_amount' => $amount,
                                'is_paid' => false,
                                'paid_at' => null,
                                'deduction_date' => $deductionDate,
                                'notes' => $notes,
                            ]);
                        }
                    } elseif ($existing && ($amount === null || $amount == 0)) {
                        if (! $existing->is_paid && ! $existing->voucher_id && ! $existing->journal_entry_id) {
                            $existing->delete();
                        } else {
                            throw new \Exception("لا يمكن تصفير أو حذف اشتراك مسدد مسبقاً (شهر {$month}/{$year}). يرجى إلغاء السداد رسمياً أولاً.");
                        }
                    }
                }
            }

            DB::commit();

            MemberHistoricalMatrixService::clearMemberCache($member);

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => "تم حفظ وتحديث كافة اشتراكات سنة {$year} للعضو {$member->name} بنجاح.",
                ]);
            }

            return redirect(route('members.statement', ['id' => $member->id, 'year' => $year]).'#tab-subscriptions')
                ->with('success', "تم حفظ وتحديث كافة اشتراكات سنة {$year} للعضو {$member->name} بنجاح.");
        } catch (\Exception $e) {
            DB::rollBack();
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'error' => $e->getMessage()], 422);
            }

            return back()->withErrors(['error' => 'حدث خطأ أثناء حفظ اشتراكات السنة: '.$e->getMessage()]);
        }
    }

    // حذف اشتراك فردي
    public function destroy($id)
    {
        return DB::transaction(function () use ($id) {
            $subscription = MonthlySubscription::where('id', $id)->lockForUpdate()->firstOrFail();
            $memberId = $subscription->member_id;

            \App\Traits\HasApproval::checkNotSelf($subscription->created_by, auth()->id(), 'حذف سجل الاشتراك');

            if ($subscription->is_paid || $subscription->voucher_id || $subscription->journal_entry_id) {
                return back()->withErrors(['error' => 'لا يمكن حذف اشتراك مسدد بالفعل حفاظاً على سلامة الحسابات. يرجى إلغاء حالة السداد أولاً لعكس القيد المحاسبي قبل الحذف.']);
            }

            $subscription->delete();

            MemberHistoricalMatrixService::clearMemberCache($memberId);

            $redirectTo = $this->sanitizeRedirectTo(request('redirect_to'));
            if ($redirectTo) {
                return redirect($redirectTo)->with('success', 'تم حذف سجل الاشتراك بنجاح.');
            }

            return back()->with('success', 'تم حذف سجل الاشتراك بنجاح.');
        });
    }

    // إضافة اشتراك فردي يدوياً مع الحوكمة المحاسبية
    public function storeSingle(Request $request, AccountingService $accountingService)
    {
        $request->validate([
            'member_id' => 'required|exists:members,id',
            'month' => 'required|integer|min:1|max:12',
            'year' => 'required|integer|min:1990|max:2050',
            'deduction_date' => 'required|date',
            'subscription_type_id' => 'required|exists:subscription_types,id',
            'subscription_detail_id' => 'required|exists:subscription_details,id',
            'subscription_amount' => 'required|numeric|min:0',
            'is_paid' => 'required|boolean',
        ]);

        $exists = DB::table('monthly_subscriptions')
            ->where('member_id', $request->member_id)
            ->where('month', $request->month)
            ->where('year', $request->year)
            ->where('subscription_detail_id', $request->subscription_detail_id)
            ->exists();

        if ($exists) {
            return back()->withErrors(['error' => 'هذا العضو لديه اشتراك مسجل بالفعل في هذا البند لهذا الشهر. يرجى تعديله من الجدول بدلاً من إضافته مرة أخرى.']);
        }

        // حظر إضافة اشتراك دوري إذا كان العضو في إجازة بدون مرتب خلال هذا الشهر (G2A-01)
        if (MemberUnpaidLeave::isMonthCovered((int) $request->member_id, (int) $request->year, (int) $request->month)) {
            return back()->withErrors(['error' => 'لا يمكن تسجيل اشتراك دوري لهذا الشهر لوجود إجازة بدون مرتب مسجلة للعضو. يتم سداد اشتراكات الإجازة حصراً عبر قسم الإجازات بدون مرتب.']);
        }

        $member = Member::with('subscriptionEnrollment')->findOrFail($request->member_id);
        $salary = $member->activeSalaryAsOf(Carbon::create($request->year, $request->month, 1)) ?? $member->basic_salary ?? 0;
        $percentage = $member->subscriptionEnrollment?->age_rate_percentage ?? $member->deduction_percentage ?? 0;

        $singlePeriodDate = Carbon::createFromDate((int) $request->year, (int) $request->month, 1)->endOfMonth()->format('Y-m-d');
        if ($request->deduction_date) {
            $parsedDeduction = Carbon::parse($request->deduction_date);
            if ((int) $parsedDeduction->year === (int) $request->year && (int) $parsedDeduction->month === (int) $request->month) {
                $singlePeriodDate = $parsedDeduction->format('Y-m-d');
            }
        }

        DB::beginTransaction();
        try {
            $subscription = MonthlySubscription::create([
                'member_id' => $request->member_id,
                'month' => $request->month,
                'year' => $request->year,
                'deduction_date' => $singlePeriodDate,
                'subscription_type_id' => $request->subscription_type_id,
                'subscription_detail_id' => $request->subscription_detail_id,
                'basic_salary' => $salary,
                'deduction_percentage' => $percentage,
                'subscription_amount' => $request->subscription_amount,
                'is_paid' => $request->is_paid,
                'paid_at' => $request->is_paid ? $singlePeriodDate : null,
                'notes' => $request->notes ?: 'إضافة فردية يدوية',
            ]);

            if ($request->is_paid) {
                $bankAccount = fund_account('default_bank', '1101');
                $subscriptionAccount = fund_account('subscriptions_revenue', '4101');

                if ($bankAccount && $subscriptionAccount) {
                    $voucher = Voucher::create([
                        'voucher_number' => app(\App\Services\SequenceService::class)->nextVoucherNumber('receipt', $singlePeriodDate),
                        'type' => 'receipt',
                        'amount' => $request->subscription_amount,
                        'member_id' => $member->id,
                        'payment_method' => 'bank_transfer',
                        'voucher_date' => $singlePeriodDate,
                        'notes' => "تحصيل اشتراك شهر {$subscription->month} / {$subscription->year} للعضو ".$member->name,
                    ]);

                    $entry = $accountingService->createJournalEntry(
                        date: $singlePeriodDate,
                        description: "إثبات تحصيل اشتراك شهر ({$subscription->month}/{$subscription->year}) للعضو: ".$member->name,
                        lines: [
                            [
                                'account_id' => $bankAccount->id,
                                'debit' => $request->subscription_amount,
                                'credit' => 0,
                                'memo' => "تحصيل اشتراك شهر {$subscription->month}/{$subscription->year}",
                            ],
                            [
                                'account_id' => $subscriptionAccount->id,
                                'debit' => 0,
                                'credit' => $request->subscription_amount,
                                'memo' => "إيراد اشتراكات شهر {$subscription->month}/{$subscription->year}",
                            ],
                        ],
                        referenceType: MonthlySubscription::class,
                        referenceId: $subscription->id
                    );

                    $voucher->update(['journal_entry_id' => $entry->id]);

                    $subscription->update([
                        'voucher_id' => $voucher->id,
                        'journal_entry_id' => $entry->id,
                    ]);
                }
            }

            MemberHistoricalMatrixService::clearMemberCache($member);

            DB::commit();

            $redirectTo = $this->sanitizeRedirectTo($request->input('redirect_to'));
            if ($redirectTo) {
                return redirect($redirectTo)->with('success', 'تم تسجيل الاشتراك الفردي بنجاح'.($request->is_paid ? ' وإصدار قيد وسند التحصيل.' : '.'));
            }

            return back()->with('success', 'تم تسجيل الاشتراك الفردي بنجاح'.($request->is_paid ? ' وإصدار قيد وسند التحصيل.' : '.'));
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withErrors(['error' => 'حدث خطأ أثناء حفظ الاشتراك: '.$e->getMessage()]);
        }
    }

    // استخراج تقرير عام مجمع (إحصائي) للاشتراكات خلال شهر
    public function printReport(Request $request)
    {
        $month = $request->input('month', date('n'));
        $year = $request->input('year', date('Y'));

        // تجميع البيانات بناءً على نوع وبند الاشتراك وحساب عدد الأعضاء والمجاميع
        $summaryItems = DB::table('monthly_subscriptions')
            ->leftJoin('subscription_types', 'monthly_subscriptions.subscription_type_id', '=', 'subscription_types.id')
            ->leftJoin('subscription_details', 'monthly_subscriptions.subscription_detail_id', '=', 'subscription_details.id')
            ->where('monthly_subscriptions.month', $month)
            ->where('monthly_subscriptions.year', $year)
            ->select(
                'subscription_types.name as type_name',
                'subscription_details.name as detail_name',
                DB::raw('COUNT(monthly_subscriptions.member_id) as members_count'),
                DB::raw('SUM(monthly_subscriptions.subscription_amount) as total_amount')
            )
            ->groupBy('subscription_types.name', 'subscription_details.name')
            ->get();

        // حساب الإجماليات الكلية للشهر
        $overall = [
            'total_members' => $summaryItems->sum('members_count'),
            'total_amount' => $summaryItems->sum('total_amount'),
        ];

        return view('subscriptions.print_report', compact('summaryItems', 'month', 'year', 'overall'));
    }

    /**
     * الحماية من إعادة التوجيه المفتوح (VAL-14)
     */
    protected function sanitizeRedirectTo(?string $url, ?string $fallback = null): ?string
    {
        if (! $url || ! is_string($url)) {
            return $fallback;
        }

        $trimmed = trim($url);

        // 1. مسار نسبي محلي يبدأ بـ / ولا يبدأ بـ // أو /\
        if (str_starts_with($trimmed, '/') && ! str_starts_with($trimmed, '//') && ! str_starts_with($trimmed, '/\\')) {
            return $trimmed;
        }

        // 2. مسار مطلق ينتمي لنفس النطاق المحلي للتطبيق
        $parsedHost = parse_url($trimmed, PHP_URL_HOST);
        if ($parsedHost) {
            $allowedHosts = array_filter([
                request()->getHost(),
                parse_url(config('app.url'), PHP_URL_HOST),
                'localhost',
                '127.0.0.1',
            ]);

            if (in_array(strtolower($parsedHost), array_map('strtolower', $allowedHosts), true)) {
                return $trimmed;
            }
        }

        return $fallback;
    }

    /**
     * الحزمة المالية الشاملة لاشتراكات الشهر والقيود المحاسبية (All-in-One Dossier)
     */
    public function dossier($year, $month)
    {
        $year = (int) $year;
        $month = (int) $month;

        // فحص وجود دفعة تسوية مرتبات معتمدة لهذا الشهر
        $batch = \App\Models\PayrollReconciliationBatch::where('year', $year)
            ->where('month', $month)
            ->where('status', 'committed')
            ->first();

        if ($batch) {
            return redirect()->route('payroll_reconciliation.dossier', $batch->id);
        }

        // في حال عدم وجود دفعة تسوية بالملف، يتم تجميع بيانات الشهر مباشرة
        $subsQuery = DB::table('monthly_subscriptions')
            ->where('month', $month)
            ->where('year', $year);

        $totalCount = (clone $subsQuery)->count();
        $totalAmount = (float) ((clone $subsQuery)->sum('subscription_amount') ?: 0.0);
        $paidAmount = (float) ((clone $subsQuery)->where('is_paid', 1)->sum('subscription_amount') ?: 0.0);
        $unpaidAmount = (float) ((clone $subsQuery)->where('is_paid', 0)->sum('subscription_amount') ?: 0.0);

        // جلب كافة سندات القبض والقيود اليومية المرتبطة باشتراكات الشهر
        $voucherIds = (clone $subsQuery)->whereNotNull('voucher_id')->distinct()->pluck('voucher_id')->filter()->all();
        $vouchers = count($voucherIds) > 0 ? Voucher::whereIn('id', $voucherIds)->orderBy('voucher_date')->orderBy('id')->get() : collect();
        $totalVouchersAmount = (float) $vouchers->sum('amount');
        $voucher = $vouchers->first();

        $journalEntryIds = (clone $subsQuery)->whereNotNull('journal_entry_id')->distinct()->pluck('journal_entry_id')->filter()->all();
        $journalEntries = count($journalEntryIds) > 0 ? JournalEntry::with('lines.account')->whereIn('id', $journalEntryIds)->orderBy('date')->orderBy('id')->get() : collect();

        // تحديد القيد المعروض: فردي أو مجمع
        $entryIdParam = request('entry_id');
        $isConsolidated = false;
        if ($entryIdParam === 'all' || ($journalEntries->count() > 1 && ! $entryIdParam)) {
            $isConsolidated = true;
            $journalEntry = null; // سيتم عرض القيد المجمع
        } elseif ($entryIdParam && is_numeric($entryIdParam)) {
            $journalEntry = $journalEntries->firstWhere('id', (int) $entryIdParam) ?? $journalEntries->first();
            $isConsolidated = false;
        } else {
            $journalEntry = $journalEntries->first();
            $isConsolidated = false;
        }

        // تجميع بنود القيود المحاسبية حسب الحساب لعرض القيد المجمع المتطابق
        $consolidatedLines = collect();
        if ($journalEntries->count() > 0) {
            $linesByAccount = [];
            foreach ($journalEntries as $je) {
                if ($je->lines) {
                    foreach ($je->lines as $line) {
                        $accCode = $line->account->code ?? $line->account_id;
                        if (! isset($linesByAccount[$accCode])) {
                            $linesByAccount[$accCode] = (object) [
                                'account' => $line->account,
                                'debit' => 0.0,
                                'credit' => 0.0,
                                'memo' => "إجمالي تسويات استقطاعات رواتب شهر {$month} / {$year} (حساب " . ($line->account->name ?? '') . ')',
                            ];
                        }
                        $linesByAccount[$accCode]->debit += (float) $line->debit;
                        $linesByAccount[$accCode]->credit += (float) $line->credit;
                    }
                }
            }
            $consolidatedLines = collect($linesByAccount)->values();
        }

        $totalDebit = 0.0;
        $totalCredit = 0.0;
        if ($journalEntries->count() > 0) {
            foreach ($journalEntries as $je) {
                if ($je->lines) {
                    foreach ($je->lines as $line) {
                        $totalDebit += (float) $line->debit;
                        $totalCredit += (float) $line->credit;
                    }
                }
            }
        } elseif ($journalEntry && $journalEntry->lines) {
            foreach ($journalEntry->lines as $line) {
                $totalDebit += (float) $line->debit;
                $totalCredit += (float) $line->credit;
            }
        }
        $totalDebit = round($totalDebit, 2);
        $totalCredit = round($totalCredit, 2);
        $isBalanced = ($totalDebit > 0 && abs($totalDebit - $totalCredit) < 0.001);

        $summary = [
            'total_expected' => $totalAmount,
            'total_actual' => $paidAmount,
            'total_deficit' => $unpaidAmount,
            'total_surplus' => 0.0,
            'match_count' => (clone $subsQuery)->where('is_paid', 1)->count(),
            'deficit_count' => (clone $subsQuery)->where('is_paid', 0)->count(),
            'surplus_count' => 0,
            'unidentified_count' => 0,
        ];

        // تجميع البنود للعرض مع تصنيفها إلى ثابتة ومتغيرة
        $items = DB::table('monthly_subscriptions')
            ->leftJoin('subscription_types', 'monthly_subscriptions.subscription_type_id', '=', 'subscription_types.id')
            ->leftJoin('subscription_details', 'monthly_subscriptions.subscription_detail_id', '=', 'subscription_details.id')
            ->where('monthly_subscriptions.month', $month)
            ->where('monthly_subscriptions.year', $year)
            ->select(
                'subscription_types.id as type_id',
                'subscription_types.name as type_name',
                'subscription_details.name as detail_name',
                DB::raw('COUNT(monthly_subscriptions.member_id) as members_count'),
                DB::raw('SUM(monthly_subscriptions.subscription_amount) as total_amount')
            )
            ->groupBy('subscription_types.id', 'subscription_types.name', 'subscription_details.name')
            ->orderBy('subscription_types.id', 'desc')
            ->get();

        $fixedItems = $items->filter(fn ($it) => $it->type_id == 2 || str_contains($it->type_name ?? '', 'ثابت'));
        $fixedTotal = (float) $fixedItems->sum('total_amount');
        $fixedMembersCount = DB::table('monthly_subscriptions')
            ->where('month', $month)
            ->where('year', $year)
            ->where('subscription_type_id', 2)
            ->distinct('member_id')
            ->count('member_id');

        $variableItems = $items->filter(fn ($it) => $it->type_id != 2 && ! str_contains($it->type_name ?? '', 'ثابت'));
        $variableTotal = (float) $variableItems->sum('total_amount');
        $variableMembersCount = DB::table('monthly_subscriptions')
            ->where('month', $month)
            ->where('year', $year)
            ->where('subscription_type_id', '!=', 2)
            ->distinct('member_id')
            ->count('member_id');

        // مقارنة المطابقة والرقابة بين استقطاعات المرتبات وسندات القبض الموردة
        $reconciliationComparison = [
            'deducted_total' => $totalAmount,
            'fixed_total' => $fixedTotal,
            'variable_total' => $variableTotal,
            'remitted_vouchers_total' => $totalVouchersAmount,
            'vouchers_count' => $vouchers->count(),
            'difference' => round($totalVouchersAmount - $totalAmount, 2),
            'status' => abs($totalVouchersAmount - $totalAmount) < 0.01 ? 'match' : ($totalVouchersAmount < $totalAmount ? 'deficit' : 'surplus'),
        ];

        // إنشاء كائن دفعة وهمي لتمريره لقالب العرض الموحد
        $batch = new \App\Models\PayrollReconciliationBatch([
            'year' => $year,
            'month' => $month,
            'stream' => 'subscriptions',
            'summary' => $summary,
            'status' => $unpaidAmount == 0 && $paidAmount > 0 ? 'committed' : 'previewed',
        ]);
        $batch->id = 0;
        $batch->created_at = now();

        $reconciliationData = [];
        $unidentifiedRows = [];

        return view('salaries.reconciliation.dossier', compact(
            'batch',
            'voucher',
            'vouchers',
            'totalVouchersAmount',
            'journalEntry',
            'journalEntries',
            'isConsolidated',
            'consolidatedLines',
            'totalDebit',
            'totalCredit',
            'isBalanced',
            'summary',
            'reconciliationData',
            'unidentifiedRows',
            'items',
            'fixedItems',
            'fixedTotal',
            'fixedMembersCount',
            'variableItems',
            'variableTotal',
            'variableMembersCount',
            'reconciliationComparison'
        ));
    }

    // =========================================================================
    // منظومة إدخال وتحصيل اشتراكات الجهات والإدارات (Department Batch System)
    // =========================================================================

    /**
     * عرض مصفوفة إدخال اشتراكات جهة وإدارة محددة
     */
    public function departmentBatchView(Request $request)
    {
        $entities = Entity::with('departments')->orderBy('name')->get();
        $departments = Department::select('id', 'name', 'entity_id')->orderBy('name')->get();
        $subscriptionTypes = SubscriptionType::with(['details' => fn($q) => $q->orderBy('id')])->get();

        $fixedDetails = SubscriptionDetail::where('subscription_type_id', 2)->orderBy('id')->get();
        $variableDetails = SubscriptionDetail::where('subscription_type_id', 1)->orderBy('id')->get();

        $entityId = $request->input('entity_id');
        $departmentId = $request->input('department_id');
        $entityIds = array_values(array_filter(array_map('intval', (array) $request->input('entity_ids', []))));
        $departmentIds = array_values(array_filter(array_map('intval', (array) $request->input('department_ids', []))));

        if ($entityId && !in_array((int)$entityId, $entityIds)) {
            $entityIds[] = (int) $entityId;
        }
        if ($departmentId && !in_array((int)$departmentId, $departmentIds)) {
            $departmentIds[] = (int) $departmentId;
        }

        $year = (int) $request->input('year', date('Y'));
        $month = (int) $request->input('month', date('n'));
        $search = $request->input('search');

        $selectedDepartment = null;
        $selectedEntity = null;
        $selectedDepartments = collect();
        $selectedEntities = collect();

        if (!empty($departmentIds)) {
            $selectedDepartments = Department::with('entity')->whereIn('id', $departmentIds)->get();
            if ($selectedDepartments->count() === 1) {
                $selectedDepartment = $selectedDepartments->first();
                $departmentId = $selectedDepartment->id;
                $selectedEntity = $selectedDepartment->entity;
                $entityId = $selectedEntity?->id;
            }
        }

        if (!empty($entityIds)) {
            $selectedEntities = Entity::with('departments')->whereIn('id', $entityIds)->get();
            if ($selectedEntities->count() === 1 && !$selectedEntity) {
                $selectedEntity = $selectedEntities->first();
                $entityId = $selectedEntity->id;
            }
        }

        $members = collect();
        $existingSubscriptions = collect();
        $unpaidLeaveMemberIds = [];
        $stats = [
            'total_members' => 0,
            'total_salaries' => 0,
            'expected_base_subs' => 0,
            'entered_total_subs' => 0,
            'paid_total_subs' => 0,
            'unpaid_total_subs' => 0,
            'paid_members_count' => 0,
            'unpaid_members_count' => 0,
        ];

        // جلب الأعضاء إذا تم تحديد إدارة أو أكثر أو جهة أو أكثر
        if (!empty($departmentIds) || !empty($entityIds)) {
            $membersQuery = Member::with([
                'entity',
                'departmentModel',
                'subscriptionEnrollment',
                'salaries' => fn($q) => $q->orderBy('salary_date', 'desc')->orderBy('id', 'desc'),
            ])->orderBy('entity_id')->orderBy('department_id')->orderBy('id');

            if (!empty($departmentIds)) {
                $membersQuery->whereIn('department_id', $departmentIds);
            } elseif (!empty($entityIds)) {
                $membersQuery->where(function ($q) use ($entityIds) {
                    $q->whereIn('members.entity_id', $entityIds)
                      ->orWhereHas('departmentModel', fn($dq) => $dq->whereIn('entity_id', $entityIds));
                });
            }

            if ($search) {
                $membersQuery->where(function ($q) use ($search) {
                    $q->where('members.name', 'like', "%{$search}%")
                        ->orWhere('members.national_id', 'like', "%{$search}%")
                        ->orWhere('members.code', 'like', "%{$search}%")
                        ->orWhere('members.employee_id', 'like', "%{$search}%");
                });
            }

            $members = $membersQuery->get();

            if ($members->isNotEmpty()) {
                $memberIds = $members->pluck('id')->toArray();

                $startOfMonth = \Carbon\Carbon::create($year, $month, 1)->startOfMonth();
                $endOfMonth = \Carbon\Carbon::create($year, $month, 1)->endOfMonth();

                $unpaidLeaveMemberIds = MemberUnpaidLeave::whereIn('member_id', $memberIds)
                    ->where(function ($q) use ($startOfMonth, $endOfMonth) {
                        $q->whereBetween('start_date', [$startOfMonth, $endOfMonth])
                            ->orWhereBetween('end_date', [$startOfMonth, $endOfMonth])
                            ->orWhere(function ($sub) use ($startOfMonth, $endOfMonth) {
                                $sub->where('start_date', '<=', $startOfMonth)
                                    ->where('end_date', '>=', $endOfMonth);
                            });
                    })
                    ->pluck('member_id')
                    ->unique()
                    ->toArray();

                $rawSubs = MonthlySubscription::whereIn('member_id', $memberIds)
                    ->where('year', $year)
                    ->where('month', $month)
                    ->get();

                $existingSubscriptions = $rawSubs->groupBy('member_id')
                    ->map(fn($group) => $group->keyBy('subscription_detail_id'));

                $stats['total_members'] = $members->count();
                $stats['entered_total_subs'] = (float) $rawSubs->sum('subscription_amount');
                $stats['paid_total_subs'] = (float) $rawSubs->where('is_paid', true)->sum('subscription_amount');
                $stats['unpaid_total_subs'] = (float) $rawSubs->where('is_paid', false)->sum('subscription_amount');

                $paidMemberIds = $rawSubs->where('is_paid', true)->pluck('member_id')->unique()->count();
                $stats['paid_members_count'] = $paidMemberIds;
                $stats['unpaid_members_count'] = $members->count() - $paidMemberIds;

                foreach ($members as $m) {
                    $salary = (float) ($m->activeSalaryAsOf(Carbon::create($year, $month, 1)) ?? $m->basic_salary ?? 0);
                    $rate = (float) ($m->subscriptionEnrollment?->age_rate_percentage ?? $m->deduction_percentage ?? 10.0);
                    $stats['total_salaries'] += $salary;
                    $stats['expected_base_subs'] += round(($salary * $rate) / 100, 2);
                }
            }
        }

        $years = range(date('Y') + 1, 1994);

        return view('subscriptions.department_batch', compact(
            'entities',
            'departments',
            'subscriptionTypes',
            'fixedDetails',
            'variableDetails',
            'entityId',
            'departmentId',
            'entityIds',
            'departmentIds',
            'selectedDepartment',
            'selectedEntity',
            'selectedDepartments',
            'selectedEntities',
            'year',
            'month',
            'search',
            'members',
            'existingSubscriptions',
            'unpaidLeaveMemberIds',
            'stats',
            'years'
        ));
    }

    /**
     * حفظ مسودة مصفوفة اشتراكات الإدارة
     */
    public function saveDepartmentBatch(Request $request)
    {
        $request->validate([
            'department_id' => 'nullable|exists:departments,id',
            'department_ids' => 'nullable|array',
            'entity_ids' => 'nullable|array',
            'year' => 'required|integer|min:1990|max:2050',
            'month' => 'required|integer|min:1|max:12',
            'members' => 'required|array',
        ]);

        $departmentId = $request->input('department_id');
        $departmentIds = array_values(array_filter(array_map('intval', (array) $request->input('department_ids', []))));
        $entityIds = array_values(array_filter(array_map('intval', (array) $request->input('entity_ids', []))));
        if ($departmentId && !in_array((int) $departmentId, $departmentIds)) {
            $departmentIds[] = (int) $departmentId;
        }

        $year = (int) $request->year;
        $month = (int) $request->month;
        $deductionDate = Carbon::create($year, $month, 1)->endOfMonth()->format('Y-m-d');

        $savedCount = 0;
        $skippedLeaveCount = 0;

        DB::beginTransaction();
        try {
            foreach ($request->input('members', []) as $memberId => $data) {
                $member = Member::find($memberId);
                if (! $member) {
                    continue;
                }

                $isOnLeave = MemberUnpaidLeave::isMonthCovered($member->id, $year, $month);
                $salary = (float) ($member->activeSalaryAsOf(Carbon::create($year, $month, 1)) ?? $member->basic_salary ?? 0);
                $percentage = (float) ($member->subscriptionEnrollment?->age_rate_percentage ?? $member->deduction_percentage ?? 10.0);

                $items = $data['items'] ?? [];
                foreach ($items as $detailId => $rawAmount) {
                    $detail = SubscriptionDetail::find($detailId);
                    if (! $detail) {
                        continue;
                    }

                    $amount = (is_numeric($rawAmount) && (float) $rawAmount > 0) ? round((float) $rawAmount, 2) : null;

                    if ($isOnLeave && $amount !== null && (int) $detailId !== 3) {
                        $skippedLeaveCount++;
                        continue;
                    }

                    $existing = MonthlySubscription::where('member_id', $member->id)
                        ->where('month', $month)
                        ->where('year', $year)
                        ->where('subscription_detail_id', $detail->id)
                        ->lockForUpdate()
                        ->first();

                    if ($amount !== null && $amount > 0) {
                        if ($existing) {
                            if (! $existing->is_paid) {
                                $existing->update([
                                    'subscription_amount' => $amount,
                                    'basic_salary' => $salary,
                                    'deduction_percentage' => $percentage,
                                    'deduction_date' => $deductionDate,
                                    'notes' => $data['notes'] ?? $existing->notes,
                                ]);
                                $savedCount++;
                            }
                        } else {
                            MonthlySubscription::create([
                                'member_id' => $member->id,
                                'month' => $month,
                                'year' => $year,
                                'subscription_type_id' => $detail->subscription_type_id,
                                'subscription_detail_id' => $detail->id,
                                'basic_salary' => $salary,
                                'deduction_percentage' => $percentage,
                                'subscription_amount' => $amount,
                                'deduction_date' => $deductionDate,
                                'is_paid' => false,
                                'notes' => $data['notes'] ?? null,
                                'created_by' => auth()->id(),
                            ]);
                            $savedCount++;
                        }
                    } elseif ($existing && ! $existing->is_paid) {
                        $existing->delete();
                    }
                }
            }

            $dept = $departmentId ? Department::find($departmentId) : null;
            \App\Models\AuditLog::create([
                'user_id' => auth()->id(),
                'action' => 'subscriptions.department_batch_saved',
                'auditable_type' => Department::class,
                'auditable_id' => $departmentId ?: ($departmentIds[0] ?? 0),
                'input' => json_encode(['year' => $year, 'month' => $month, 'records_count' => $savedCount], JSON_UNESCAPED_UNICODE),
                'metadata' => json_encode([
                    'department_name' => $dept?->name ?? 'جهات متعددة',
                    'year' => $year,
                    'month' => $month,
                    'saved_records' => $savedCount,
                    'skipped_leave_records' => $skippedLeaveCount,
                ], JSON_UNESCAPED_UNICODE),
                'ip_address' => $request->ip(),
            ]);

            DB::commit();

            $msg = "تم حفظ وتحديث مسودة استقطاعات شهر ({$month}/{$year}) بنجاح (عدد السجلات المحدثة: {$savedCount}).";
            if ($skippedLeaveCount > 0) {
                $msg .= " (تم استثناء {$skippedLeaveCount} بنداً لوجود إجازات بدون مرتب رسمية).";
            }

            $redirectParams = [
                'year' => $year,
                'month' => $month,
            ];
            if ($departmentId) {
                $redirectParams['department_id'] = $departmentId;
            }
            if (!empty($departmentIds)) {
                $redirectParams['department_ids'] = $departmentIds;
            }
            if (!empty($entityIds)) {
                $redirectParams['entity_ids'] = $entityIds;
            }

            return redirect()->route('subscriptions.department_batch', $redirectParams)->with('success', $msg);

        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->withInput()->withErrors(['error' => 'حدث خطأ أثناء حفظ استقطاعات الإدارة: ' . $e->getMessage()]);
        }
    }

    /**
     * اعتماد سداد حافظة اشتراكات الإدارة وترحيل القيد المحاسبي المزدوج وسند القبض
     */
    public function postDepartmentBatchPayment(
        Request $request,
        FinancialPeriodService $periods,
        AccountingService $accountingService,
        SequenceService $sequenceService
    ) {
        $departmentId = $request->filled('department_id') ? (int) $request->department_id : null;
        $departmentIds = array_values(array_filter(array_map('intval', (array) $request->input('department_ids', []))));
        $entityIds = array_values(array_filter(array_map('intval', (array) $request->input('entity_ids', []))));
        if ($departmentId && !in_array($departmentId, $departmentIds)) {
            $departmentIds[] = $departmentId;
        }

        $request->validate([
            'department_id' => 'nullable|exists:departments,id',
            'department_ids' => 'nullable|array',
            'entity_ids' => 'nullable|array',
            'year' => 'required|integer|min:1990|max:2050',
            'month' => 'required|integer|min:1|max:12',
            'payment_method' => 'required|string|in:cash,cheque,bank_transfer,payroll_deduction',
            'pay_date' => 'required|date',
            'remittance_reference' => 'nullable|string|max:100',
            'remitted_amount' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string|max:500',
        ]);

        $year = (int) $request->year;
        $month = (int) $request->month;
        $targetBatchPayDate = Carbon::createFromDate($year, $month, 1)->endOfMonth()->format('Y-m-d');
        if ($request->pay_date) {
            $parsedDate = Carbon::parse($request->pay_date);
            if ((int) $parsedDate->year === $year && (int) $parsedDate->month === $month) {
                $targetBatchPayDate = $parsedDate->format('Y-m-d');
            }
        }
        $payDate = $targetBatchPayDate;
        $paymentMethod = $request->payment_method;
        $refSuffix = $departmentId ?: (count($departmentIds) > 0 ? implode('-', $departmentIds) : (count($entityIds) > 0 ? 'ENT-' . implode('-', $entityIds) : 'BATCH'));
        $remittanceRef = $request->remittance_reference ?: ('HAFIZA-' . $year . str_pad((string) $month, 2, '0', STR_PAD_LEFT) . '-' . $refSuffix);

        $periods->assertOpen(Carbon::create($year, $month, 1));

        $dept = $departmentId ? Department::with('entity')->find($departmentId) : null;
        if (!empty($departmentIds)) {
            $memberIds = Member::whereIn('department_id', $departmentIds)->pluck('id')->toArray();
            $batchLabel = $dept ? $dept->name : count($departmentIds) . ' إدارات مختارة';
        } elseif (!empty($entityIds)) {
            $memberIds = Member::where(function ($q) use ($entityIds) {
                $q->whereIn('members.entity_id', $entityIds)
                  ->orWhereHas('departmentModel', fn($dq) => $dq->whereIn('entity_id', $entityIds));
            })->pluck('id')->toArray();
            $entitiesNames = Entity::whereIn('id', $entityIds)->pluck('name')->implode(' + ');
            $batchLabel = $entitiesNames ?: (count($entityIds) . ' جهات مختارة');
        } else {
            $memberIds = $departmentId ? Member::where('department_id', $departmentId)->pluck('id')->toArray() : [];
            $batchLabel = $dept ? $dept->name : 'كشف مجمع';
        }

        return DB::transaction(function () use (
            $request, $departmentId, $departmentIds, $entityIds, $dept, $batchLabel, $year, $month, $payDate, $paymentMethod,
            $remittanceRef, $memberIds, $accountingService, $sequenceService
        ) {
            $unpaidSubs = MonthlySubscription::whereIn('member_id', $memberIds)
                ->where('year', $year)
                ->where('month', $month)
                ->where('is_paid', false)
                ->lockForUpdate()
                ->get();

            if ($unpaidSubs->isEmpty()) {
                throw new \RuntimeException("لا توجد بنود اشتراكات غير مسددة لشهر ({$month}/{$year}) بإدارة {$dept->name}. يرجى حفظ بنود الاشتراكات أولاً.");
            }

            $creatorIds = $unpaidSubs->pluck('created_by')->filter()->unique();
            if ($creatorIds->count() === 1 && $creatorIds->first() == auth()->id() && ! auth()->user()?->hasRole('super_admin')) {
                throw new \RuntimeException('مبدأ الفصل بين المهام (Maker-Checker): لا يجوز لمنشئ مسودة الحافظة اعتماد ترحيل سدادها بنفسه.');
            }

            $totalAmount = (float) $unpaidSubs->sum('subscription_amount');
            if ($totalAmount <= 0) {
                throw new \RuntimeException('إجمالي مبلغ الاشتراكات المراد تحصيلها يساوي صفراً.');
            }

            if ($request->filled('remitted_amount') && (float) $request->remitted_amount > 0) {
                $remittedAmount = (float) $request->remitted_amount;
                $diff = abs($remittedAmount - $totalAmount);
                if ($diff > 0.05) {
                    throw new \RuntimeException(sprintf(
                        'عدم تطابق مالي: مبلغ الحافظة الفعلي المورد (%.2f ج.م) لا يتطابق مع إجمالي بنود الاشتراكات (%.2f ج.م). فارق قدره (%.2f ج.م).',
                        $remittedAmount,
                        $totalAmount,
                        $diff
                    ));
                }
            }

            $debitAccount = PaymentMethod::resolveAccount($paymentMethod, 'default_bank', '1101');
            $subscriptionAccount = fund_account('subscriptions_revenue', '4101');

            if (! $debitAccount || ! $subscriptionAccount) {
                throw new \RuntimeException('تعذر إتمام الترحيل: حساب الخزينة/البنك أو حساب إيرادات الاشتراكات (4101) غير معرف بدليل الحسابات.');
            }

            $voucherNumber = $sequenceService->nextVoucherNumber('receipt', $payDate);
            $membersCount = $unpaidSubs->pluck('member_id')->unique()->count();

            $deptNameDisplay = $dept ? $dept->name : $batchLabel;
            $entityNameDisplay = $dept?->entity?->name ?? 'جهات متعددة';

            $voucher = Voucher::create([
                'voucher_number' => $voucherNumber,
                'type' => 'receipt',
                'amount' => $totalAmount,
                'member_id' => null,
                'payment_method' => $paymentMethod,
                'voucher_date' => $payDate,
                'notes' => "تحصيل وتوريد اشتراكات شهر {$month}/{$year} - {$deptNameDisplay} (جهة: {$entityNameDisplay}) - عدد الأعضاء: {$membersCount} - حافظة: {$remittanceRef}",
                'created_by' => auth()->id(),
            ]);

            $entry = $accountingService->createJournalEntry(
                date: $payDate,
                description: "إثبات تحصيل وتوريد اشتراكات شهر ({$month}/{$year}) - {$deptNameDisplay} (حافظة: {$remittanceRef})",
                lines: [
                    [
                        'account_id' => $debitAccount->id,
                        'debit' => $totalAmount,
                        'credit' => 0,
                        'memo' => "توريد بنك/خزينة لاشتراكات شهر {$month}/{$year} - {$deptNameDisplay}",
                    ],
                    [
                        'account_id' => $subscriptionAccount->id,
                        'debit' => 0,
                        'credit' => $totalAmount,
                        'memo' => "إيرادات اشتراكات شهر {$month}/{$year} - {$deptNameDisplay}",
                    ],
                ],
                referenceType: Voucher::class,
                referenceId: $voucher->id
            );

            $voucher->update(['journal_entry_id' => $entry->id]);

            foreach ($unpaidSubs as $sub) {
                $sub->update([
                    'is_paid' => true,
                    'paid_at' => $payDate,
                    'voucher_id' => $voucher->id,
                    'journal_entry_id' => $entry->id,
                    'approved_by' => auth()->id(),
                    'approved_at' => now(),
                ]);
            }

            \App\Models\AuditLog::create([
                'user_id' => auth()->id(),
                'action' => 'subscriptions.department_batch_posted',
                'auditable_type' => Voucher::class,
                'auditable_id' => $voucher->id,
                'input' => json_encode([
                    'department_id' => $departmentId,
                    'department_ids' => $departmentIds,
                    'entity_ids' => $entityIds,
                    'year' => $year,
                    'month' => $month,
                    'voucher_number' => $voucherNumber,
                    'journal_entry_id' => $entry->id,
                    'total_amount' => $totalAmount,
                ], JSON_UNESCAPED_UNICODE),
                'metadata' => json_encode([
                    'voucher_number' => $voucherNumber,
                    'journal_entry_id' => $entry->id,
                    'total_amount' => $totalAmount,
                    'members_count' => $membersCount,
                    'department_name' => $deptNameDisplay,
                ], JSON_UNESCAPED_UNICODE),
                'ip_address' => $request->ip(),
            ]);

            $redirectParams = [
                'year' => $year,
                'month' => $month,
            ];
            if ($departmentId) {
                $redirectParams['department_id'] = $departmentId;
            }
            if (!empty($departmentIds)) {
                $redirectParams['department_ids'] = $departmentIds;
            }
            if (!empty($entityIds)) {
                $redirectParams['entity_ids'] = $entityIds;
            }

            return redirect()->route('subscriptions.department_batch', $redirectParams)->with('success', sprintf(
                'تم اعتماد وترحيل حافظة اشتراكات شهر (%d/%d) لـ %s بنجاح! بمبلغ إجمالي (%.2f ج.م) لعدد (%d) عضواً. (سند قبض رقم: %s | قيد محاسبي رقم: #%d)',
                $month,
                $year,
                $deptNameDisplay,
                $totalAmount,
                $membersCount,
                $voucherNumber,
                $entry->id
            ));
        });
    }

    /**
     * تصدير قالب إكسيل لاشتراكات الإدارة محتوياً على بيانات الأعضاء وأجورهم
     */
    public function exportDepartmentBatchTemplate(Request $request)
    {
        $departmentId = $request->input('department_id');
        $departmentIds = array_values(array_filter(array_map('intval', (array) $request->input('department_ids', []))));
        $entityIds = array_values(array_filter(array_map('intval', (array) $request->input('entity_ids', []))));
        if ($departmentId && !in_array((int) $departmentId, $departmentIds)) {
            $departmentIds[] = (int) $departmentId;
        }

        $year = (int) $request->input('year', date('Y'));
        $month = (int) $request->input('month', date('n'));

        $membersQuery = Member::with(['subscriptionEnrollment', 'salaries', 'entity', 'departmentModel'])
            ->orderBy('entity_id')->orderBy('department_id')->orderBy('id');

        if (!empty($departmentIds)) {
            $membersQuery->whereIn('department_id', $departmentIds);
        } elseif (!empty($entityIds)) {
            $membersQuery->where(function ($q) use ($entityIds) {
                $q->whereIn('members.entity_id', $entityIds)
                  ->orWhereHas('departmentModel', fn($dq) => $dq->whereIn('entity_id', $entityIds));
            });
        } elseif ($departmentId) {
            $membersQuery->where('department_id', $departmentId);
        }

        $members = $membersQuery->get();
        $singleDept = $departmentId ? Department::with('entity')->find($departmentId) : null;

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setRightToLeft(true);
        $sheetTitle = $singleDept ? 'اشتراكات ' . Str::limit($singleDept->name, 20) : 'كشف اشتراكات مجمع';
        $sheet->setTitle($sheetTitle);

        $headers = [
            'كود العضو',
            'اسم العضو',
            'الجهة',
            'الإدارة',
            'الرقم القومي',
            'الأجر الوظيفي/الأساسي',
            'نسبة الاشتراك %',
            'الاشتراك الأساسي',
            'المرتب المتغير',
            'الحوافز',
            'الدفعة',
            'السهر',
            'حافز الوزير',
            'حافز المهندسين',
            'مكافآت',
            'متغير 1',
            'متغير 2',
            'متغير 3',
            'متغير 4',
            'اشتراك جديد',
            'سداد سنوات سابقة',
            'إجمالي الاستقطاع',
            'ملاحظات',
        ];

        $bannerText = "كشف استقطاعات اشتراكات صندوق التأمين الخاص - شهر {$month} / {$year}";
        if ($singleDept) {
            $bannerText .= " - جهة: {$singleDept->entity?->name} - إدارة: {$singleDept->name}";
        } else {
            $bannerText .= " - كشف مجمع لكافة الجهات والإدارات المحددة";
        }
        $sheet->setCellValue('A1', $bannerText);
        $sheet->mergeCells('A1:W1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $colIndex = 1;
        foreach ($headers as $header) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex);
            $sheet->setCellValue($colLetter . '3', $header);
            $colIndex++;
        }

        $headerRange = 'A3:W3';
        $sheet->getStyle($headerRange)->getFont()->setBold(true);
        $sheet->getStyle($headerRange)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFDDEBF7');
        $sheet->getStyle($headerRange)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $rowIndex = 4;
        foreach ($members as $m) {
            $salary = (float) ($m->activeSalaryAsOf(Carbon::create($year, $month, 1)) ?? $m->basic_salary ?? 0);
            $rate = (float) ($m->subscriptionEnrollment?->age_rate_percentage ?? $m->deduction_percentage ?? 10.0);
            $baseSub = round(($salary * $rate) / 100, 2);

            $sheet->setCellValue('A' . $rowIndex, $m->code ?: $m->id);
            $sheet->setCellValue('B' . $rowIndex, $m->name);
            $sheet->setCellValue('C' . $rowIndex, $m->entity?->name ?? '---');
            $sheet->setCellValue('D' . $rowIndex, $m->departmentModel?->name ?? '---');
            $sheet->setCellValueExplicit('E' . $rowIndex, $m->national_id, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValue('F' . $rowIndex, $salary);
            $sheet->setCellValue('G' . $rowIndex, $rate);
            $sheet->setCellValue('H' . $rowIndex, $baseSub);

            $sheet->setCellValue('V' . $rowIndex, "=SUM(H{$rowIndex}:U{$rowIndex})");

            $rowIndex++;
        }

        for ($c = 1; $c <= count($headers); $c++) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($c);
            $sheet->getColumnDimension($colLetter)->setAutoSize(true);
        }

        $deptName = $singleDept ? $singleDept->name : 'جهات_متعددة';
        $fileName = sprintf('كشف_اشتراكات_%s_شهر_%02d_%d.xlsx', str_replace(' ', '_', $deptName), $month, $year);

        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    /**
     * استيراد ملف إكسيل معبأ لاشتراكات الإدارة
     */
    public function importDepartmentBatchExcel(Request $request)
    {
        $request->validate([
            'department_id' => 'required|exists:departments,id',
            'year' => 'required|integer|min:1990|max:2050',
            'month' => 'required|integer|min:1|max:12',
            'excel_file' => 'required|file|mimes:xlsx,xls,csv|max:10240',
        ]);

        $departmentId = (int) $request->department_id;
        $year = (int) $request->year;
        $month = (int) $request->month;
        $file = $request->file('excel_file');

        $dept = Department::findOrFail($departmentId);
        $members = Member::where('department_id', $departmentId)->get()->keyBy(function ($m) {
            return (string) ($m->code ?: ($m->employee_id ?: $m->id));
        });
        $membersByNid = Member::where('department_id', $departmentId)->get()->keyBy(function ($m) {
            return (string) $m->national_id;
        });

        $columnDetailMap = [
            6 => 1,
            7 => 5,
            8 => 6,
            9 => 7,
            10 => 8,
            11 => 9,
            12 => 10,
            13 => 11,
            14 => 12,
            15 => 13,
            16 => 14,
            17 => 15,
            18 => 2,
            19 => 4,
        ];

        $spreadsheet = IOFactory::load($file->getRealPath());
        $sheet = $spreadsheet->getActiveSheet();
        $highestRow = $sheet->getHighestRow();

        $importedRecords = 0;
        $skippedRows = 0;
        $deductionDate = Carbon::create($year, $month, 1)->format('Y-m-d');

        DB::beginTransaction();
        try {
            for ($row = 4; $row <= $highestRow; $row++) {
                $code = trim((string) $sheet->getCell('A' . $row)->getValue());
                $nid = trim((string) $sheet->getCell('C' . $row)->getValue());

                $member = $members->get($code) ?? $membersByNid->get($nid);
                if (! $member) {
                    $skippedRows++;
                    continue;
                }

                $isOnLeave = MemberUnpaidLeave::isMonthCovered($member->id, $year, $month);
                $salary = (float) ($member->activeSalaryAsOf(Carbon::create($year, $month, 1)) ?? $member->basic_salary ?? 0);
                $percentage = (float) ($member->subscriptionEnrollment?->age_rate_percentage ?? $member->deduction_percentage ?? 10.0);

                foreach ($columnDetailMap as $colIndex => $detailId) {
                    $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex);
                    $cellVal = $sheet->getCell($colLetter . $row)->getCalculatedValue();

                    if (! is_numeric($cellVal) || (float) $cellVal <= 0) {
                        continue;
                    }

                    $amount = round((float) $cellVal, 2);

                    if ($isOnLeave && (int) $detailId !== 3) {
                        continue;
                    }

                    $detail = SubscriptionDetail::find($detailId);
                    if (! $detail) {
                        continue;
                    }

                    $existing = MonthlySubscription::where('member_id', $member->id)
                        ->where('month', $month)
                        ->where('year', $year)
                        ->where('subscription_detail_id', $detail->id)
                        ->lockForUpdate()
                        ->first();

                    if ($existing) {
                        if (! $existing->is_paid) {
                            $existing->update([
                                'subscription_amount' => $amount,
                                'basic_salary' => $salary,
                                'deduction_percentage' => $percentage,
                                'deduction_date' => $deductionDate,
                            ]);
                            $importedRecords++;
                        }
                    } else {
                        MonthlySubscription::create([
                            'member_id' => $member->id,
                            'month' => $month,
                            'year' => $year,
                            'subscription_type_id' => $detail->subscription_type_id,
                            'subscription_detail_id' => $detail->id,
                            'basic_salary' => $salary,
                            'deduction_percentage' => $percentage,
                            'subscription_amount' => $amount,
                            'deduction_date' => $deductionDate,
                            'is_paid' => false,
                            'created_by' => auth()->id(),
                        ]);
                        $importedRecords++;
                    }
                }
            }

            DB::commit();

            return redirect()->route('subscriptions.department_batch', [
                'department_id' => $departmentId,
                'year' => $year,
                'month' => $month,
            ])->with('success', "تم استيراد كشف الإدارة بنجاح! تم قيد وتحديث {$importedRecords} بند اشتراك لأعضاء إدارة {$dept->name}.");

        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'فشل استيراد ملف الإكسيل: ' . $e->getMessage()]);
        }
    }

    // =========================================================================
    // منظومة شباك توريد الخزينة المباشر (Direct Counter Collection System)
    // =========================================================================

    /**
     * عرض شاشة شباك توريد الخزينة المباشر للاشتراكات الفردية والمتأخرات
     */
    public function counterCollectionView(Request $request)
    {
        $memberId = $request->input('member_id');
        $selectedMember = null;
        $unpaidSubscriptions = collect();
        $unpaidLeaves = collect();
        $totalSubscriptionsDue = 0.00;
        $totalLeavesDue = 0.00;
        $activeYear = (int) $request->input('year', date('Y'));

        if ($memberId) {
            $selectedMember = Member::with(['department.entity', 'subscriptionEnrollment', 'salaries'])->find($memberId);

            if ($selectedMember) {
                $unpaidSubscriptions = MonthlySubscription::with(['subscriptionType', 'subscriptionDetail'])
                    ->where('member_id', $selectedMember->id)
                    ->where('is_paid', false)
                    ->where('subscription_amount', '>', 0)
                    ->orderBy('year', 'desc')
                    ->orderBy('month', 'asc')
                    ->get();

                $totalSubscriptionsDue = (float) $unpaidSubscriptions->sum('subscription_amount');

                $unpaidLeaves = MemberUnpaidLeave::where('member_id', $selectedMember->id)
                    ->whereIn('payment_status', ['unpaid', 'partially_paid'])
                    ->orderBy('start_date', 'desc')
                    ->get();

                $totalLeavesDue = (float) $unpaidLeaves->sum('remaining_amount');
            }
        }

        $paymentMethods = PaymentMethod::where('is_active', true)->get();

        return view('subscriptions.counter_collection', compact(
            'selectedMember',
            'memberId',
            'unpaidSubscriptions',
            'unpaidLeaves',
            'totalSubscriptionsDue',
            'totalLeavesDue',
            'activeYear',
            'paymentMethods'
        ));
    }

    /**
     * اعتماد سداد دفعة شباك الخزينة المباشر وتوليد سند القبض والقيد المحاسبي
     */
    public function postCounterPayment(
        Request $request,
        FinancialPeriodService $periods,
        AccountingService $accountingService,
        SequenceService $sequenceService
    ) {
        $request->validate([
            'member_id' => 'required|exists:members,id',
            'payment_method' => PaymentMethod::validationRule(),
            'pay_date' => 'required|date',
            'subscription_ids' => 'nullable|array',
            'subscription_ids.*' => 'exists:monthly_subscriptions,id',
            'unpaid_leave_id' => 'nullable|exists:member_unpaid_leaves,id',
            'leave_payment_amount' => 'nullable|numeric|min:0',
            'receipt_reference' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:500',
        ]);

        $memberId = (int) $request->member_id;
        $member = Member::findOrFail($memberId);
        $payDate = $request->pay_date;
        $paymentMethod = $request->payment_method;
        $subscriptionIds = $request->input('subscription_ids', []);
        $unpaidLeaveId = $request->input('unpaid_leave_id');
        $leavePaymentAmount = (float) $request->input('leave_payment_amount', 0);

        if (empty($subscriptionIds) && ($unpaidLeaveId === null || $leavePaymentAmount <= 0)) {
            return back()->withErrors(['error' => 'يرجى تحديد بند اشتراك واحد على الأقل أو إدخال مبلغ لسداد الإجازة بدون مرتب.']);
        }

        $periods->assertOpen(Carbon::parse($payDate));

        return DB::transaction(function () use (
            $member, $payDate, $paymentMethod, $subscriptionIds, $unpaidLeaveId,
            $leavePaymentAmount, $request, $accountingService, $sequenceService
        ) {
            $totalAmount = 0.00;
            $itemsSummary = [];

            $selectedSubs = collect();
            if (! empty($subscriptionIds)) {
                $selectedSubs = MonthlySubscription::whereIn('id', $subscriptionIds)
                    ->where('member_id', $member->id)
                    ->where('is_paid', false)
                    ->lockForUpdate()
                    ->get();

                $subsTotal = (float) $selectedSubs->sum('subscription_amount');
                $totalAmount = bcadd((string) $totalAmount, (string) $subsTotal, 2);
                $itemsSummary[] = sprintf('اشتراكات دورية (%d بنداً بمبلغ %.2f ج.م)', $selectedSubs->count(), $subsTotal);
            }

            $leave = null;
            if ($unpaidLeaveId && $leavePaymentAmount > 0) {
                $leave = MemberUnpaidLeave::where('id', $unpaidLeaveId)
                    ->where('member_id', $member->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($leavePaymentAmount > $leave->remaining_amount) {
                    throw new \RuntimeException(sprintf(
                        'المبلغ المدخل لسداد الإجازة (%.2f ج.م) يتجاوز الرصيد المتبقي المستحق (%.2f ج.م).',
                        $leavePaymentAmount,
                        $leave->remaining_amount
                    ));
                }

                $totalAmount = bcadd((string) $totalAmount, (string) $leavePaymentAmount, 2);
                $itemsSummary[] = sprintf('سداد إجازة بدون مرتب طلب %s بمبلغ %.2f ج.م', $leave->request_number, $leavePaymentAmount);
            }

            $totalAmountFloat = (float) $totalAmount;
            if ($totalAmountFloat <= 0) {
                throw new \RuntimeException('إجمالي مبلغ السداد يساوي صفراً.');
            }

            $debitAccount = PaymentMethod::resolveAccount($paymentMethod, 'default_cash', '1102');
            $creditAccount = fund_account('subscriptions_revenue', '4101');

            if (! $debitAccount || ! $creditAccount) {
                throw new \RuntimeException('تعذر إتمام الترحيل: حساب الخزينة/البنك أو حساب إيرادات الاشتراكات (4101) غير معرف بدليل الحسابات.');
            }

            $voucherNumber = $sequenceService->nextVoucherNumber('receipt', $payDate);
            $receiptRef = $request->receipt_reference ?: $voucherNumber;

            $notes = sprintf(
                'توريد مباشر بالخزينة للعضو: %s (كود %s) - %s - إيصال: %s',
                $member->name,
                $member->code ?: $member->id,
                implode(' + ', $itemsSummary),
                $receiptRef
            );
            if ($request->filled('notes')) {
                $notes .= ' | ' . $request->notes;
            }

            $voucher = Voucher::create([
                'voucher_number' => $voucherNumber,
                'type' => 'receipt',
                'amount' => $totalAmountFloat,
                'member_id' => $member->id,
                'payment_method' => $paymentMethod,
                'voucher_date' => $payDate,
                'notes' => $notes,
                'created_by' => auth()->id(),
            ]);

            $journalEntry = $accountingService->createJournalEntry(
                date: $payDate,
                description: sprintf('إثبات تحصيل نقدية/بنك مباشر للعضو: %s - سند قبض: %s', $member->name, $voucherNumber),
                lines: [
                    [
                        'account_id' => $debitAccount->id,
                        'debit' => $totalAmountFloat,
                        'credit' => 0,
                        'memo' => sprintf('توريد شباك الخزينة للعضو %s - %s', $member->name, $voucherNumber),
                    ],
                    [
                        'account_id' => $creditAccount->id,
                        'debit' => 0,
                        'credit' => $totalAmountFloat,
                        'memo' => sprintf('إيرادات اشتراكات محصلة نقداً/بنكياً للعضو %s', $member->name),
                    ],
                ],
                referenceType: Voucher::class,
                referenceId: $voucher->id
            );

            $voucher->update(['journal_entry_id' => $journalEntry->id]);

            foreach ($selectedSubs as $sub) {
                $sub->update([
                    'is_paid' => true,
                    'paid_at' => $payDate,
                    'voucher_id' => $voucher->id,
                    'journal_entry_id' => $journalEntry->id,
                    'approved_by' => auth()->id(),
                    'approved_at' => now(),
                ]);
            }

            if ($leave && $leavePaymentAmount > 0) {
                $paymentSeq = $sequenceService->nextSequence('unpaid_leave_payment_'.$leave->id, 'RCP-'.$leave->request_number.'-P', null, 2);

                MemberUnpaidLeavePayment::create([
                    'member_unpaid_leave_id' => $leave->id,
                    'member_id' => $member->id,
                    'payment_number' => $paymentSeq,
                    'payment_date' => $payDate,
                    'amount' => $leavePaymentAmount,
                    'payment_method' => $paymentMethod,
                    'voucher_id' => $voucher->id,
                    'journal_entry_id' => $journalEntry->id,
                    'notes' => "سداد شباك الخزينة بسند قبض {$voucherNumber}",
                    'created_by' => auth()->id(),
                ]);

                $newPaid = round((float) $leave->paid_amount + $leavePaymentAmount, 2);
                $newRemaining = max(0.00, round((float) $leave->total_required_amount - $newPaid, 2));
                $newStatus = ($newRemaining <= 0.00) ? 'paid' : 'partially_paid';

                $leave->update([
                    'paid_amount' => $newPaid,
                    'remaining_amount' => $newRemaining,
                    'payment_status' => $newStatus,
                ]);
            }

            MemberHistoricalMatrixService::clearMemberCache($member);

            \App\Models\AuditLog::create([
                'user_id' => auth()->id(),
                'action' => 'subscriptions.counter_payment_posted',
                'auditable_type' => Voucher::class,
                'auditable_id' => $voucher->id,
                'input' => json_encode([
                    'member_id' => $member->id,
                    'total_amount' => $totalAmountFloat,
                    'voucher_number' => $voucherNumber,
                    'journal_entry_id' => $journalEntry->id,
                ], JSON_UNESCAPED_UNICODE),
                'metadata' => json_encode([
                    'member_name' => $member->name,
                    'member_code' => $member->code ?: $member->id,
                    'voucher_number' => $voucherNumber,
                    'journal_entry_id' => $journalEntry->id,
                    'total_amount' => $totalAmountFloat,
                ], JSON_UNESCAPED_UNICODE),
                'ip_address' => $request->ip(),
            ]);

            return redirect()->route('subscriptions.counter_collection', ['member_id' => $member->id])
                ->with('success', sprintf(
                    'تم إصدار إيصال السداد وسند القبض رقم (%s) بنجاح بمبلغ (%.2f ج.م) وقيد يومية رقم #%d.',
                    $voucherNumber,
                    $totalAmountFloat,
                    $journalEntry->id
                ))
                ->with('print_voucher_id', $voucher->id);
        });
    }

    /**
     * كشف الاستقطاعات السنوي لجهة معينة أو أكثر خلال العام المالي
     * (الشهور لعام - قيمة بنود الاشتراكات الثابتة - قيمة بنود الاشتراكات المتغيرة - إجمالي الاشتراكات)
     */
    public function annualEntityReport(Request $request)
    {
        $year = (int) $request->input('year', date('Y'));
        $selectedEntityIds = array_values(array_filter(array_map('intval', (array) $request->input('entity_ids', []))));
        $singleEntityId = $request->input('entity_id');
        if ($singleEntityId && !in_array((int)$singleEntityId, $selectedEntityIds)) {
            $selectedEntityIds[] = (int) $singleEntityId;
        }

        $status = $request->input('status', 'all'); // 'all', 'paid', 'unpaid'
        $isViewAll = $request->input('view_all') == '1';
        $hasSubmitted = $request->has('submitted') || !empty($selectedEntityIds) || $isViewAll;

        $monthNames = [
            1 => 'شهر يناير',
            2 => 'شهر فبراير',
            3 => 'شهر مارس',
            4 => 'شهر أبريل',
            5 => 'شهر مايو',
            6 => 'شهر يونيو',
            7 => 'شهر يوليو',
            8 => 'شهر أغسطس',
            9 => 'شهر سبتمبر',
            10 => 'شهر أكتوبر',
            11 => 'شهر نوفمبر',
            12 => 'شهر ديسمبر',
        ];

        $entitiesData = [];
        $combinedMonths = [];
        for ($m = 1; $m <= 12; $m++) {
            $combinedMonths[$m] = [
                'month' => $m,
                'name' => $monthNames[$m],
                'fixed' => 0.0,
                'variable' => 0.0,
                'total' => 0.0,
                'members_count' => 0,
            ];
        }
        $combinedGrandTotal = [
            'fixed' => 0.0,
            'variable' => 0.0,
            'total' => 0.0,
        ];

        // لا نقوم باستخراج الجداول إلا إذا تم طلب العرض صراحة (بتحديد جهات معينة أو طلب استعراض كافة الجهات)
        if ($hasSubmitted && (!empty($selectedEntityIds) || $isViewAll)) {
            $query = DB::table('monthly_subscriptions')
                ->join('members', 'monthly_subscriptions.member_id', '=', 'members.id')
                ->leftJoin('departments', 'members.department_id', '=', 'departments.id')
                ->leftJoin('entities', DB::raw('COALESCE(members.entity_id, departments.entity_id)'), '=', 'entities.id')
                ->where('monthly_subscriptions.year', $year);

            if (!empty($selectedEntityIds)) {
                $query->whereIn(DB::raw('COALESCE(members.entity_id, departments.entity_id)'), $selectedEntityIds);
            }

            if ($status === 'paid') {
                $query->where('monthly_subscriptions.is_paid', 1);
            } elseif ($status === 'unpaid') {
                $query->where('monthly_subscriptions.is_paid', 0);
            }

            $rows = $query->selectRaw("
                COALESCE(entities.id, 0) as entity_id,
                COALESCE(entities.name, 'جهة غير محددة') as entity_name,
                monthly_subscriptions.month,
                SUM(CASE WHEN monthly_subscriptions.subscription_type_id = 2 OR monthly_subscriptions.subscription_detail_id IN (1, 2, 3, 4) THEN monthly_subscriptions.subscription_amount ELSE 0 END) as fixed_amt,
                SUM(CASE WHEN monthly_subscriptions.subscription_type_id != 2 AND monthly_subscriptions.subscription_detail_id NOT IN (1, 2, 3, 4) THEN monthly_subscriptions.subscription_amount ELSE 0 END) as var_amt,
                SUM(monthly_subscriptions.subscription_amount) as total_amt,
                COUNT(DISTINCT monthly_subscriptions.member_id) as members_count
            ")
            ->groupBy(DB::raw('COALESCE(entities.id, 0)'), DB::raw("COALESCE(entities.name, 'جهة غير محددة')"), 'monthly_subscriptions.month')
            ->orderBy('entity_name')
            ->orderBy('monthly_subscriptions.month')
            ->get();

            $grouped = $rows->groupBy('entity_id');
            foreach ($grouped as $entId => $entRows) {
                $first = $entRows->first();
                $entName = $first->entity_name;

                $months = [];
                $yearFixed = 0.0;
                $yearVar = 0.0;
                $yearTotal = 0.0;

                for ($m = 1; $m <= 12; $m++) {
                    $mRow = $entRows->firstWhere('month', $m);
                    $f = $mRow ? (float) $mRow->fixed_amt : 0.0;
                    $v = $mRow ? (float) $mRow->var_amt : 0.0;
                    $t = $mRow ? (float) $mRow->total_amt : 0.0;
                    $cnt = $mRow ? (int) $mRow->members_count : 0;

                    $months[$m] = [
                        'month' => $m,
                        'name' => $monthNames[$m],
                        'fixed' => $f,
                        'variable' => $v,
                        'total' => $t,
                        'members_count' => $cnt,
                    ];

                    $yearFixed += $f;
                    $yearVar += $v;
                    $yearTotal += $t;

                    $combinedMonths[$m]['fixed'] += $f;
                    $combinedMonths[$m]['variable'] += $v;
                    $combinedMonths[$m]['total'] += $t;
                    $combinedMonths[$m]['members_count'] = max($combinedMonths[$m]['members_count'], $cnt);
                }

                $combinedGrandTotal['fixed'] += $yearFixed;
                $combinedGrandTotal['variable'] += $yearVar;
                $combinedGrandTotal['total'] += $yearTotal;

                $entitiesData[$entId] = [
                    'id' => $entId,
                    'name' => $entName,
                    'months' => $months,
                    'totals' => [
                        'fixed' => $yearFixed,
                        'variable' => $yearVar,
                        'total' => $yearTotal,
                    ],
                ];
            }
        }

        $allEntities = Entity::withCount('departments')->orderBy('name')->get();
        $availableYears = range(date('Y') + 1, 1994);

        return view('subscriptions.annual_entity_report', compact(
            'year',
            'selectedEntityIds',
            'status',
            'entitiesData',
            'combinedMonths',
            'combinedGrandTotal',
            'allEntities',
            'availableYears',
            'monthNames',
            'hasSubmitted',
            'isViewAll'
        ));
    }

    /**
     * تصدير كشف الاستقطاعات السنوي للجهات إلى Excel
     */
    public function exportAnnualEntityReport(Request $request)
    {
        $year = (int) $request->input('year', date('Y'));
        $selectedEntityIds = array_values(array_filter(array_map('intval', (array) $request->input('entity_ids', []))));
        $status = $request->input('status', 'all');

        $monthNames = [
            1 => 'شهر يناير',
            2 => 'شهر فبراير',
            3 => 'شهر مارس',
            4 => 'شهر أبريل',
            5 => 'شهر مايو',
            6 => 'شهر يونيو',
            7 => 'شهر يوليو',
            8 => 'شهر أغسطس',
            9 => 'شهر سبتمبر',
            10 => 'شهر أكتوبر',
            11 => 'شهر نوفمبر',
            12 => 'شهر ديسمبر',
        ];

        $query = DB::table('monthly_subscriptions')
            ->join('members', 'monthly_subscriptions.member_id', '=', 'members.id')
            ->leftJoin('departments', 'members.department_id', '=', 'departments.id')
            ->leftJoin('entities', DB::raw('COALESCE(members.entity_id, departments.entity_id)'), '=', 'entities.id')
            ->where('monthly_subscriptions.year', $year);

        if (!empty($selectedEntityIds)) {
            $query->whereIn(DB::raw('COALESCE(members.entity_id, departments.entity_id)'), $selectedEntityIds);
        }

        if ($status === 'paid') {
            $query->where('monthly_subscriptions.is_paid', 1);
        } elseif ($status === 'unpaid') {
            $query->where('monthly_subscriptions.is_paid', 0);
        }

        $rows = $query->selectRaw("
            COALESCE(entities.id, 0) as entity_id,
            COALESCE(entities.name, 'جهة غير محددة') as entity_name,
            monthly_subscriptions.month,
            SUM(CASE WHEN monthly_subscriptions.subscription_type_id = 2 OR monthly_subscriptions.subscription_detail_id IN (1, 2, 3, 4) THEN monthly_subscriptions.subscription_amount ELSE 0 END) as fixed_amt,
            SUM(CASE WHEN monthly_subscriptions.subscription_type_id != 2 AND monthly_subscriptions.subscription_detail_id NOT IN (1, 2, 3, 4) THEN monthly_subscriptions.subscription_amount ELSE 0 END) as var_amt,
            SUM(monthly_subscriptions.subscription_amount) as total_amt
        ")
        ->groupBy(DB::raw('COALESCE(entities.id, 0)'), DB::raw("COALESCE(entities.name, 'جهة غير محددة')"), 'monthly_subscriptions.month')
        ->orderBy('entity_name')
        ->orderBy('monthly_subscriptions.month')
        ->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setRightToLeft(true);
        $sheet->setTitle("استقطاعات الجهات {$year}");

        $rowIndex = 1;
        $sheet->setCellValue("A{$rowIndex}", "صندوق التأمين الخاص للعاملين بالهيئة العامة للطرق والكباري");
        $sheet->getStyle("A{$rowIndex}")->getFont()->setBold(true)->setSize(14);
        $rowIndex++;

        $sheet->setCellValue("A{$rowIndex}", "كشف الاستقطاعات السنوي للجهات عن العام المالي {$year}");
        $sheet->getStyle("A{$rowIndex}")->getFont()->setBold(true)->setSize(12);
        $rowIndex += 2;

        $grouped = $rows->groupBy('entity_id');
        if ($grouped->isEmpty()) {
            $sheet->setCellValue("A{$rowIndex}", "لا توجد بيانات استقطاعات مسجلة للجهات المحددة في سنة {$year}.");
        } else {
            foreach ($grouped as $entId => $entRows) {
                $entName = $entRows->first()->entity_name;
                $sheet->setCellValue("A{$rowIndex}", "الجهة: {$entName}");
                $sheet->getStyle("A{$rowIndex}")->getFont()->setBold(true)->setSize(12);
                $sheet->getStyle("A{$rowIndex}:D{$rowIndex}")->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setARGB('FFE9ECEF');
                $rowIndex++;

                // ترويسة الجدول
                $sheet->setCellValue("A{$rowIndex}", "الشهور لعام {$year}");
                $sheet->setCellValue("B{$rowIndex}", "قيمة بنود الاشتراكات الثابتة");
                $sheet->setCellValue("C{$rowIndex}", "قيمة بنود الاشتراكات المتغيرة");
                $sheet->setCellValue("D{$rowIndex}", "إجمالي الاشتراكات");
                $sheet->getStyle("A{$rowIndex}:D{$rowIndex}")->getFont()->setBold(true);
                $sheet->getStyle("A{$rowIndex}:D{$rowIndex}")->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
                $startTable = $rowIndex + 1;
                $rowIndex++;

                for ($m = 1; $m <= 12; $m++) {
                    $mRow = $entRows->firstWhere('month', $m);
                    $f = $mRow ? (float) $mRow->fixed_amt : 0.0;
                    $v = $mRow ? (float) $mRow->var_amt : 0.0;
                    $t = $mRow ? (float) $mRow->total_amt : 0.0;

                    $sheet->setCellValue("A{$rowIndex}", $monthNames[$m]);
                    $sheet->setCellValue("B{$rowIndex}", $f);
                    $sheet->setCellValue("C{$rowIndex}", $v);
                    $sheet->setCellValue("D{$rowIndex}", $t);

                    $sheet->getStyle("B{$rowIndex}:D{$rowIndex}")->getNumberFormat()->setFormatCode('#,##0.00');
                    $rowIndex++;
                }

                $endTable = $rowIndex - 1;
                // سطر الإجمالي
                $sheet->setCellValue("A{$rowIndex}", "إجمالي العام");
                $sheet->setCellValue("B{$rowIndex}", "=SUM(B{$startTable}:B{$endTable})");
                $sheet->setCellValue("C{$rowIndex}", "=SUM(C{$startTable}:C{$endTable})");
                $sheet->setCellValue("D{$rowIndex}", "=SUM(D{$startTable}:D{$endTable})");
                $sheet->getStyle("A{$rowIndex}:D{$rowIndex}")->getFont()->setBold(true);
                $sheet->getStyle("B{$rowIndex}:D{$rowIndex}")->getNumberFormat()->setFormatCode('#,##0.00');
                $sheet->getStyle("A{$rowIndex}:D{$rowIndex}")->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setARGB('FFFFF3CD');

                $rowIndex += 3; // فاصل بين الجهات
            }
        }

        foreach (range('A', 'D') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $fileName = sprintf('كشف_استقطاعات_الجهات_السنوي_%d.xlsx', $year);
        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    /**
     * إلغاء سداد الاشتراكات بالقيد العكسي (مجمع / لبند كامل / لشهر كامل / لسنة كاملة / لقيد مجمع محدد)
     * يدعم التنفيذ على مستوى الصندوق أو على مستوى عضو محدد من شاشة كشف الحساب.
     */
    public function reverseBatchSubscriptions(
        Request $request,
        FinancialPeriodService $periods,
        AccountingService $accountingService,
        SequenceService $sequenceService
    ) {
        $validated = $request->validate([
            'scope' => 'required|in:month,item,entry,year',
            'year' => 'required|integer|min:1994|max:2099',
            'month' => 'nullable',
            'member_id' => 'nullable|exists:members,id',
            'subscription_detail_id' => 'nullable|exists:subscription_details,id',
            'journal_entry_id' => 'nullable|exists:journal_entries,id',
            'reason' => 'required|string|min:3|max:500',
            'redirect_to' => 'nullable|string',
        ]);

        $year = (int) $validated['year'];
        $rawMonth = $request->input('month');
        $isAllMonths = ($rawMonth === 'all' || $rawMonth === '0' || $rawMonth === 0 || $rawMonth === null || $rawMonth === '');
        $month = $isAllMonths ? null : (int) $rawMonth;
        $scope = $validated['scope'];
        $memberId = !empty($validated['member_id']) ? (int) $validated['member_id'] : null;
        $reason = trim($validated['reason']);
        $redirectTo = $this->sanitizeRedirectTo($request->input('redirect_to'));

        $errorRedirect = fn (string $msg) => $redirectTo
            ? redirect($redirectTo)->with('error', $msg)
            : back()->with('error', $msg);

        if (in_array($scope, ['month', 'entry'], true) && ($month === null || $month < 1 || $month > 12)) {
            return $errorRedirect('يجب تحديد شهر صحيح (من 1 إلى 12) لتنفيذ القيد العكسي.');
        }

        if ($scope === 'item' && $month !== null && ($month < 1 || $month > 12)) {
            return $errorRedirect('الشهر المحدد غير صحيح.');
        }

        if ($scope === 'year' && !$memberId) {
            return $errorRedirect('عكس سنة كاملة متاح من ملف العضو فقط منعاً للتعديل الجماعي غير المقصود.');
        }

        if ($scope === 'item' && empty($validated['subscription_detail_id'])) {
            return $errorRedirect('يجب تحديد بند الاشتراك المراد إلغاؤه بالقيد العكسي.');
        }

        if ($scope === 'entry' && empty($validated['journal_entry_id'])) {
            return $errorRedirect('يجب تحديد رقم القيد المراد عكسه.');
        }

        try {
            if ($month !== null) {
                $periods->assertOpen(sprintf('%04d-%02d-01', $year, $month));
            }
        } catch (\Illuminate\Validation\ValidationException $e) {
            $msg = $e->validator->errors()->first('date') ?: $e->getMessage();
            return $errorRedirect('لا يمكن إجراء قيد عكسي: ' . $msg);
        }

        return DB::transaction(function () use ($year, $month, $scope, $memberId, $reason, $validated, $periods, $accountingService, $sequenceService, $redirectTo, $errorRedirect) {
            $query = MonthlySubscription::where('year', $year)
                ->where('is_paid', true)
                ->lockForUpdate();

            if ($memberId) {
                $query->where('member_id', $memberId);
            }

            if ($scope === 'month') {
                $query->where('month', $month);
            } elseif ($scope === 'item') {
                $query->where('subscription_detail_id', $validated['subscription_detail_id']);
                if ($month !== null) {
                    $query->where('month', $month);
                }
            } elseif ($scope === 'entry') {
                $query->where('month', $month)
                    ->where('journal_entry_id', $validated['journal_entry_id']);
            }

            $subscriptions = $query->get();

            if ($subscriptions->isEmpty()) {
                return $errorRedirect('لم يتم العثور على أي اشتراكات مسددة مطابقة لمعايير البحث لإلغائها.');
            }

            // التحقق من فتح كافة الفترات المالية المشمولة (عند عكس بند لسنة أو سنة كاملة)
            if ($month === null) {
                try {
                    foreach ($subscriptions->pluck('month')->unique() as $mCheck) {
                        $periods->assertOpen(sprintf('%04d-%02d-01', $year, (int) $mCheck));
                    }
                } catch (\Illuminate\Validation\ValidationException $e) {
                    $msg = $e->validator->errors()->first('date') ?: $e->getMessage();
                    return $errorRedirect('لا يمكن إجراء قيد عكسي: ' . $msg);
                }
            }

            $totalAmount = round((float) $subscriptions->sum('subscription_amount'), 2);
            $affectedCount = $subscriptions->count();
            $affectedIds = $subscriptions->pluck('id')->all();
            $memberIds = $subscriptions->pluck('member_id')->unique()->all();
            $journalEntryIds = $subscriptions->pluck('journal_entry_id')->filter()->unique()->all();
            $periodLabel = $month !== null ? "{$month}/{$year}" : "كامل سنة {$year}";
            $reversalDate = now()->toDateString();

            $reversalEntriesCount = 0;
            $firstReversalEntryId = null;

            foreach ($journalEntryIds as $entryId) {
                $entry = JournalEntry::with('lines')->lockForUpdate()->find($entryId);
                if ($entry && $entry->status !== 'reversed') {
                    $otherSubsCount = MonthlySubscription::where('journal_entry_id', $entryId)
                        ->whereNotIn('id', $affectedIds)
                        ->count();

                    if ($otherSubsCount === 0) {
                        $rev = $accountingService->reverseJournalEntry($entry, $reason);
                        $firstReversalEntryId ??= $rev->id;
                        $reversalEntriesCount++;
                    } else {
                        $bankAccount = fund_account('default_bank', '1101');
                        $subAccount = fund_account('subscriptions_revenue', '4101');
                        $partialAmount = round((float) $subscriptions->where('journal_entry_id', $entryId)->sum('subscription_amount'), 2);

                        if ($partialAmount > 0 && $bankAccount && $subAccount) {
                            $rev = $accountingService->createJournalEntry(
                                date: $reversalDate,
                                description: "قيد عكسي جزئي لاشتراكات {$periodLabel} - القيد الأصلي #{$entry->entry_number}: {$reason}",
                                lines: [
                                    ['account_id' => $subAccount->id, 'debit' => $partialAmount, 'credit' => 0, 'memo' => 'عكس إيراد اشتراكات جزئي'],
                                    ['account_id' => $bankAccount->id, 'debit' => 0, 'credit' => $partialAmount, 'memo' => 'عكس بنك'],
                                ],
                                referenceType: MonthlySubscription::class,
                                referenceId: $subscriptions->first()->id,
                                createdBy: auth()->id()
                            );
                            $firstReversalEntryId ??= $rev->id;
                            $reversalEntriesCount++;
                        }
                    }
                }
            }

            $orphanedAmount = round((float) $subscriptions->whereNull('journal_entry_id')->sum('subscription_amount'), 2);
            if ($orphanedAmount > 0) {
                $bankAccount = fund_account('default_bank', '1101');
                $subAccount = fund_account('subscriptions_revenue', '4101');
                if ($bankAccount && $subAccount) {
                    $rev = $accountingService->createJournalEntry(
                        date: $reversalDate,
                        description: "قيد عكسي لاشتراكات {$periodLabel} غير مقيدة سابقاً: {$reason}",
                        lines: [
                            ['account_id' => $subAccount->id, 'debit' => $orphanedAmount, 'credit' => 0, 'memo' => 'عكس إيراد اشتراكات'],
                            ['account_id' => $bankAccount->id, 'debit' => 0, 'credit' => $orphanedAmount, 'memo' => 'عكس بنك'],
                        ],
                        referenceType: MonthlySubscription::class,
                        referenceId: $subscriptions->first()->id,
                        createdBy: auth()->id()
                    );
                    $firstReversalEntryId ??= $rev->id;
                    $reversalEntriesCount++;
                }
            }

            $voucherNumber = $sequenceService->nextVoucherNumber('payment', $reversalDate);
            Voucher::create([
                'voucher_number' => $voucherNumber,
                'type' => 'payment',
                'amount' => $totalAmount,
                'member_id' => $memberId,
                'payment_method' => 'bank_transfer',
                'voucher_date' => $reversalDate,
                'journal_entry_id' => $firstReversalEntryId,
                'notes' => "سند صرف / إلغاء سداد اشتراكات مجمع ({$periodLabel}) ({$scope}): {$reason}",
                'created_by' => auth()->id() ?? 1,
            ]);

            foreach ($subscriptions as $sub) {
                $sub->update([
                    'is_paid' => false,
                    'paid_at' => null,
                    'voucher_id' => null,
                    'journal_entry_id' => null,
                    'approved_by' => null,
                    'approved_at' => null,
                ]);
            }

            foreach ($memberIds as $mId) {
                MemberHistoricalMatrixService::clearMemberCache($mId);
            }

            AuditLog::create([
                'user_id' => auth()->id() ?? 1,
                'action' => 'batch_reverse_subscriptions',
                'auditable_type' => MonthlySubscription::class,
                'auditable_id' => $subscriptions->first()?->id ?? 0,
                'old_values' => json_encode(['count' => $affectedCount, 'total_amount' => $totalAmount]),
                'new_values' => json_encode(['is_paid' => false, 'reason' => $reason]),
                'metadata' => [
                    'scope' => $scope,
                    'year' => $year,
                    'month' => $month,
                    'member_id' => $memberId,
                    'subscription_detail_id' => $validated['subscription_detail_id'] ?? null,
                    'journal_entry_id' => $validated['journal_entry_id'] ?? null,
                    'affected_count' => $affectedCount,
                    'total_amount' => $totalAmount,
                    'reversal_entries_count' => $reversalEntriesCount,
                    'voucher_number' => $voucherNumber,
                ],
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);

            $successMessage = "تم إلغاء سداد {$affectedCount} اشتراك بإجمالي مبلغ " . number_format($totalAmount, 2) . " ج.م بنجاح عبر القيد العكسي وسند الإلغاء ({$voucherNumber}).";

            return $redirectTo
                ? redirect($redirectTo)->with('success', $successMessage)
                : back()->with('success', $successMessage);
        });
    }
}
