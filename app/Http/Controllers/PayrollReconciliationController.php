<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Bank;
use App\Models\Member;
use App\Models\PayrollReconciliationBatch;
use App\Models\SubscriptionDetail;
use App\Models\SubscriptionType;
use App\Models\Voucher;
use App\Services\AccountingService;
use App\Services\SequenceService;
use App\Traits\HasApproval;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class PayrollReconciliationController extends Controller
{
    // 1. عرض شاشة رفع ملف الإكسيل (المرحلة الأولى: تحديد البند ورفع الملف)
    public function index()
    {
        $currentMonth = (int) date('n');
        $currentYear = (int) date('Y');
        $subscriptionTypes = SubscriptionType::with('details')->get();
        $recentBatches = PayrollReconciliationBatch::with(['voucher', 'journalEntry', 'creator', 'approver', 'subscriptionType', 'subscriptionDetail'])
            ->orderBy('id', 'desc')
            ->take(15)
            ->get();

        return view('salaries.reconciliation.index', compact('currentMonth', 'currentYear', 'subscriptionTypes', 'recentBatches'));
    }

    // 2. مصفوفة الاستحقاقات والمطابقة الشهرية اللحظية (Matrix) مع التحكم في العرض عند الطلب وفصل البنود
    public function matrix(Request $request)
    {
        $month = (int) $request->input('month', date('n'));
        $year = (int) $request->input('year', date('Y'));
        $departmentFilter = $request->input('department');
        $statusFilter = $request->input('status'); // all, match, deficit, surplus, unpaid, leave
        $search = $request->input('search');
        $stream = $request->input('stream', 'all'); // all, subscriptions, loans
        $subscriptionTypeId = $request->filled('subscription_type_id') ? (int) $request->input('subscription_type_id') : null;
        $subscriptionDetailId = $request->filled('subscription_detail_id') ? (int) $request->input('subscription_detail_id') : null;
        $perPage = (int) $request->input('per_page', 50);
        if ($perPage <= 0) {
            $perPage = 50;
        }
        if ($perPage > 200) {
            $perPage = 200;
        }

        $departments = Member::whereNotNull('department')
            ->where('department', '!=', '')
            ->distinct()
            ->orderBy('department')
            ->pluck('department')
            ->all();
        $subscriptionTypes = SubscriptionType::with('details')->get();

        // لا يتم عرض البيانات إلا عند الطلب (عند إرسال معايير تصفية أو الضغط على زر عرض المصفوفة)
        // لتسريع الأداء وتفادي الحمل على الخادم عند الدخول المباشر للشاشة
        $hasRequested = ! empty($request->query());

        if (! $hasRequested) {
            $rows = new LengthAwarePaginator([], 0, $perPage, 1, [
                'path' => $request->url(),
                'query' => $request->query(),
            ]);
            $summary = [
                'total_expected' => 0.0,
                'total_paid' => 0.0,
                'total_deficit' => 0.0,
                'total_surplus' => 0.0,
                'match_count' => 0,
                'deficit_count' => 0,
                'surplus_count' => 0,
                'unpaid_count' => 0,
                'leave_count' => 0,
                'total_members' => Member::count(),
            ];

            return view('salaries.reconciliation.matrix', compact(
                'hasRequested', 'rows', 'summary', 'month', 'year', 'departments',
                'departmentFilter', 'statusFilter', 'search', 'stream',
                'subscriptionTypeId', 'subscriptionDetailId', 'subscriptionTypes', 'perPage'
            ));
        }

        $data = $this->buildReconciliationMatrixData(
            $month, $year, $departmentFilter, $statusFilter, $search,
            $stream, $subscriptionTypeId, $subscriptionDetailId
        );
        $data['hasRequested'] = true;
        $data['stream'] = $stream;
        $data['subscriptionTypeId'] = $subscriptionTypeId;
        $data['subscriptionDetailId'] = $subscriptionDetailId;
        $data['subscriptionTypes'] = $subscriptionTypes;

        // تقسيم البيانات إلى صفحات (Pagination) لتسريع التصفح
        $page = (int) $request->input('page', 1);
        $totalRows = count($data['all_rows']);
        $items = array_slice($data['all_rows'], ($page - 1) * $perPage, $perPage);

        $data['rows'] = new LengthAwarePaginator(
            $items,
            $totalRows,
            $perPage,
            $page,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );
        $data['perPage'] = $perPage;
        $data['search'] = $search;

        return view('salaries.reconciliation.matrix', $data);
    }

    // 3. طباعة تقرير مصفوفة الاستحقاقات والمطابقة الرسمية A4 مع دعم تصفية البنود
    public function printMatrix(Request $request)
    {
        $month = (int) $request->input('month', date('n'));
        $year = (int) $request->input('year', date('Y'));
        $departmentFilter = $request->input('department');
        $statusFilter = $request->input('status');
        $search = $request->input('search');
        $stream = $request->input('stream', 'all');
        $subscriptionTypeId = $request->filled('subscription_type_id') ? (int) $request->input('subscription_type_id') : null;
        $subscriptionDetailId = $request->filled('subscription_detail_id') ? (int) $request->input('subscription_detail_id') : null;

        $data = $this->buildReconciliationMatrixData(
            $month, $year, $departmentFilter, $statusFilter, $search,
            $stream, $subscriptionTypeId, $subscriptionDetailId
        );
        $data['rows'] = $data['all_rows'];
        $data['search'] = $search;
        $data['stream'] = $stream;
        $data['subscriptionTypeId'] = $subscriptionTypeId;
        $data['subscriptionDetailId'] = $subscriptionDetailId;
        $data['selectedType'] = $subscriptionTypeId ? SubscriptionType::find($subscriptionTypeId) : null;
        $data['selectedDetail'] = $subscriptionDetailId ? SubscriptionDetail::find($subscriptionDetailId) : null;

        return view('salaries.reconciliation.print', $data);
    }

    // 4. دالة مساعدة مركزية فائقة السرعة لبناء بيانات المطابقة مع دعم تصفية البنود وأنواع الاشتراكات
    protected function buildReconciliationMatrixData(
        int $month,
        int $year,
        ?string $departmentFilter = null,
        ?string $statusFilter = null,
        ?string $search = null,
        string $stream = 'all',
        ?int $subscriptionTypeId = null,
        ?int $subscriptionDetailId = null
    ): array {
        $departments = Member::whereNotNull('department')
            ->where('department', '!=', '')
            ->distinct()
            ->orderBy('department')
            ->pluck('department')
            ->all();

        // 1. استعلام تجميعي فائق السرعة للاشتراكات الشهرية على مستوى قاعدة البيانات
        $subsAgg = collect();
        if ($stream !== 'loans') {
            $subQuery = DB::table('monthly_subscriptions')
                ->where('year', $year)
                ->where('month', $month);

            if ($subscriptionTypeId) {
                $subQuery->where('subscription_type_id', $subscriptionTypeId);
            }
            if ($subscriptionDetailId) {
                $subQuery->where('subscription_detail_id', $subscriptionDetailId);
            }

            $subsAgg = $subQuery->select(
                'member_id',
                DB::raw('ROUND(SUM(subscription_amount), 2) as exp_sub'),
                DB::raw('ROUND(SUM(CASE WHEN is_paid = 1 THEN subscription_amount ELSE 0 END), 2) as paid_sub')
            )
            ->groupBy('member_id')
            ->get()
            ->keyBy('member_id');
        }

        // 2. استعلام تجميعي فائق السرعة لأقساط القروض باستخدام نطاق التواريخ والفهرس المباشر
        $loanAgg = collect();
        if ($stream !== 'subscriptions') {
            $startDate = Carbon::create($year, $month, 1)->startOfMonth()->toDateString();
            $endDate = Carbon::create($year, $month, 1)->endOfMonth()->toDateString();

            $loanAgg = DB::table('loan_installments')
                ->whereBetween('due_date', [$startDate, $endDate])
                ->select(
                    'member_id',
                    DB::raw('ROUND(SUM(principal_amount + interest_amount + COALESCE(delay_penalty, 0)), 2) as exp_loan'),
                    DB::raw('ROUND(SUM(CASE WHEN status = "paid" OR is_paid = 1 THEN (CASE WHEN paid_amount > 0 THEN paid_amount ELSE (principal_amount + interest_amount + COALESCE(delay_penalty, 0)) END) ELSE 0 END), 2) as paid_loan')
                )
                ->groupBy('member_id')
                ->get()
                ->keyBy('member_id');
        }

        // 3. جلب الأعضاء بالأعمدة الضرورية فقط لخفض استهلاك الذاكرة وتسريع المعالجة
        $query = Member::query()->select('id', 'name', 'code', 'national_id', 'employee_id', 'department', 'is_seconded');
        if ($departmentFilter) {
            $query->where('department', $departmentFilter);
        }
        if (! empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('national_id', 'like', "%{$search}%")
                    ->orWhere('employee_id', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            });
        }
        $members = $query->orderBy('name')->get();

        $all_rows = [];
        $summary = [
            'total_expected' => 0.0,
            'total_paid' => 0.0,
            'total_deficit' => 0.0,
            'total_surplus' => 0.0,
            'match_count' => 0,
            'deficit_count' => 0,
            'surplus_count' => 0,
            'unpaid_count' => 0,
            'leave_count' => 0,
            'total_members' => $members->count(),
        ];

        foreach ($members as $member) {
            $expectedSub = 0.0;
            $paidSub = 0.0;
            if ($stream !== 'loans') {
                $subRec = $subsAgg->get($member->id);
                if ($subRec) {
                    $expectedSub = (float) $subRec->exp_sub;
                    $paidSub = (float) $subRec->paid_sub;
                }
            }

            $expectedLoan = 0.0;
            $paidLoan = 0.0;
            if ($stream !== 'subscriptions') {
                $loanRec = $loanAgg->get($member->id);
                if ($loanRec) {
                    $expectedLoan = (float) $loanRec->exp_loan;
                    $paidLoan = (float) $loanRec->paid_loan;
                }
            }

            $totalExpected = round($expectedSub + $expectedLoan, 2);
            $totalPaid = round($paidSub + $paidLoan, 2);
            $diff = round($totalPaid - $totalExpected, 2);

            $status = 'match';
            if ($totalExpected > 0 && $totalPaid == 0) {
                $status = 'unpaid';
                $summary['unpaid_count']++;
                $summary['total_deficit'] += $totalExpected;
            } elseif ($diff < -0.01) {
                $status = 'deficit';
                $summary['deficit_count']++;
                $summary['total_deficit'] += abs($diff);
            } elseif ($diff > 0.01) {
                $status = 'surplus';
                $summary['surplus_count']++;
                $summary['total_surplus'] += $diff;
            } else {
                $summary['match_count']++;
            }

            if ($member->is_seconded) {
                $summary['leave_count']++;
            }

            $summary['total_expected'] += $totalExpected;
            $summary['total_paid'] += $totalPaid;

            // تطبيق فلتر الحالة إن وجد
            if ($statusFilter === 'deficit' && $status !== 'deficit') {
                continue;
            }
            if ($statusFilter === 'surplus' && $status !== 'surplus') {
                continue;
            }
            if ($statusFilter === 'match' && $status !== 'match') {
                continue;
            }
            if ($statusFilter === 'unpaid' && $status !== 'unpaid') {
                continue;
            }
            if ($statusFilter === 'leave' && ! $member->is_seconded) {
                continue;
            }

            $all_rows[] = [
                'member' => $member,
                'expected_sub' => $expectedSub,
                'paid_sub' => $paidSub,
                'expected_loan' => $expectedLoan,
                'paid_loan' => $paidLoan,
                'total_expected' => $totalExpected,
                'total_paid' => $totalPaid,
                'diff' => $diff,
                'status' => $status,
                'is_seconded' => (bool) $member->is_seconded,
            ];
        }

        return compact('all_rows', 'summary', 'month', 'year', 'departments', 'departmentFilter', 'statusFilter', 'search');
    }

    // 5. تحميل القالب المعياري الموحد (4 أعمدة فقط: الرقم القومي، الاسم، كود الموظف، المبلغ)
    public function downloadTemplate(Request $request)
    {
        $month = (int) $request->input('month', date('n'));
        $year = (int) $request->input('year', date('Y'));
        $stream = $request->input('stream', 'all');
        $subscriptionTypeId = $request->filled('subscription_type_id') ? (int) $request->input('subscription_type_id') : null;
        $subscriptionDetailId = $request->filled('subscription_detail_id') ? (int) $request->input('subscription_detail_id') : null;

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setRightToLeft(true);

        // القالب المعياري الموحد: 4 أعمدة بالضبط
        $headers = [
            'الرقم القومي (١٤ رقم)',
            'اسم العضو الرباعي',
            'كود العضو / رقم الموظف',
            'المبلغ المخصوم (ج.م)',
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

        // جلب الاشتراكات المسبقة للشهر والسنة إن وجدت
        $subscriptions = collect();
        if ($stream !== 'loans') {
            $subQ = DB::table('monthly_subscriptions')
                ->where('month', $month)
                ->where('year', $year);
            if ($subscriptionTypeId) {
                $subQ->where('subscription_type_id', $subscriptionTypeId);
            }
            if ($subscriptionDetailId) {
                $subQ->where('subscription_detail_id', $subscriptionDetailId);
            }
            $subscriptions = $subQ->select('member_id', 'subscription_amount')->get()->groupBy('member_id');
        }

        // جلب الأقساط المستحقة إن وجدت
        $installments = collect();
        if ($stream !== 'subscriptions') {
            $installments = DB::table('loan_installments')
                ->join('loans', 'loan_installments.loan_id', '=', 'loans.id')
                ->whereMonth('loan_installments.due_date', $month)
                ->whereYear('loan_installments.due_date', $year)
                ->select('loans.member_id', 'loan_installments.principal_amount', 'loan_installments.interest_amount', 'loan_installments.delay_penalty')
                ->get()
                ->groupBy('member_id');
        }

        $members = Member::with(['subscriptionEnrollment', 'careerMovements', 'salaries'])->orderBy('name')->get();
        $rowIndex = 2;
        foreach ($members as $member) {
            $expectedSub = 0.0;
            if ($stream !== 'loans') {
                $mSubs = $subscriptions->get($member->id);
                if ($mSubs) {
                    foreach ($mSubs as $s) {
                        $expectedSub += (float) $s->subscription_amount;
                    }
                } else {
                    $asOf = Carbon::create($year, $month, 1);
                    $salary = round((float) ($member->activeSalaryAsOf($asOf) ?? $member->basic_salary ?? 0), 2);
                    $percentage = (float) ($member->deduction_percentage ?? $member->subscriptionEnrollment?->age_rate_percentage ?? 0);
                    $expectedSub = round((float) bcdiv(bcmul((string) $salary, (string) $percentage, 4), '100', 4), 2);
                }
            }

            $expectedLoan = 0.0;
            if ($stream !== 'subscriptions') {
                $mInsts = $installments->get($member->id);
                if ($mInsts) {
                    foreach ($mInsts as $inst) {
                        $expectedLoan += (float) ($inst->principal_amount + $inst->interest_amount + ($inst->delay_penalty ?? 0));
                    }
                }
            }

            $totalExpected = round($expectedSub + $expectedLoan, 2);

            $sheet->setCellValueExplicit('A'.$rowIndex, (string) ($member->national_id ?? ''), DataType::TYPE_STRING);
            $sheet->setCellValue('B'.$rowIndex, $member->name);
            $sheet->setCellValueExplicit('C'.$rowIndex, (string) ($member->employee_id ?: ($member->code ?: $member->id)), DataType::TYPE_STRING);
            $sheet->setCellValue('D'.$rowIndex, $totalExpected);

            $rowIndex++;
        }

        $writer = new Xlsx($spreadsheet);
        $fileName = "Payroll_Deductions_Template_{$year}_{$month}.xlsx";

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    // 6. المرحلة الثانية: محرك فحص الكشف والمطابقة الذكية وكشف غير المشتركين (Preview)
    public function preview(Request $request)
    {
        $request->validate([
            'month' => 'required|integer|min:1|max:12',
            'year' => 'required|integer|min:1994',
            'file' => 'required|mimes:xlsx,xls,csv,txt|max:20480',
            'stream' => 'nullable|string|in:all,subscriptions,loans',
            'subscription_type_id' => 'nullable|integer',
            'subscription_detail_id' => 'nullable|integer',
            'payment_reference' => 'nullable|string|max:100',
        ]);

        $month = (int) $request->month;
        $year = (int) $request->year;
        $stream = $request->input('stream', 'all');
        $subscriptionTypeId = $request->filled('subscription_type_id') ? (int) $request->subscription_type_id : null;
        $subscriptionDetailId = $request->filled('subscription_detail_id') ? (int) $request->subscription_detail_id : null;
        $paymentReference = $request->input('payment_reference');
        $file = $request->file('file');

        try {
            $spreadsheet = IOFactory::load($file->getRealPath());
            $rows = $spreadsheet->getActiveSheet()->toArray();
            unset($rows[0]); // استبعاد صف العناوين

            $reconciliationData = [];
            $unidentifiedRows = [];
            $summary = [
                'total_expected' => 0.0,
                'total_actual' => 0.0,
                'total_deficit' => 0.0,
                'total_surplus' => 0.0,
                'match_count' => 0,
                'deficit_count' => 0,
                'surplus_count' => 0,
                'unidentified_count' => 0,
                'unidentified_amount' => 0.0,
            ];

            foreach ($rows as $row) {
                // قراءة القالب المعياري (العمود A: الرقم القومي، B: الاسم، C: كود الموظف، D: المبلغ المخصوم)
                // مع التوافق العكسي مع نموذج العمودين (A: الرقم، B: المبلغ)
                $colA = trim((string) ($row[0] ?? ''));
                $colB = trim((string) ($row[1] ?? ''));
                $colC = trim((string) ($row[2] ?? ''));
                $colD = isset($row[3]) ? trim((string) $row[3]) : null;

                if ($colA === '' && $colB === '' && $colC === '') {
                    continue;
                }

                $nationalId = '';
                $name = '';
                $employeeId = '';
                $actualDeducted = 0.0;

                if ($colD !== null && is_numeric(str_replace(',', '', $colD))) {
                    // القالب المعياري ذو 4 أعمدة
                    $nationalId = $colA;
                    $name = $colB;
                    $employeeId = $colC;
                    $actualDeducted = round(floatval(str_replace(',', '', $colD)), 2);
                } elseif (is_numeric(str_replace(',', '', $colB))) {
                    // قالب العمودين القديم (الرقم القومي / الكود ثم المبلغ)
                    $nationalId = $colA;
                    $employeeId = $colA;
                    $name = '';
                    $actualDeducted = round(floatval(str_replace(',', '', $colB)), 2);
                } else {
                    $nationalId = $colA;
                    $name = $colB;
                    $employeeId = $colC;
                    $actualDeducted = round(floatval(str_replace(',', '', $colD ?? $colB)), 2);
                }

                // البحث عن العضو بالرقم القومي أولاً ثم بكود الموظف
                $member = null;
                if (! empty($nationalId)) {
                    $member = Member::where('national_id', $nationalId)->first();
                }
                if (! $member && ! empty($employeeId)) {
                    $member = Member::where('employee_id', $employeeId)->first();
                }
                if (! $member && ! empty($nationalId)) {
                    $member = Member::where('employee_id', $nationalId)->first();
                }

                // إذا لم يتم العثور على العضو: يتم تسجيله كشخص غير مسجل (استقطاع بالخطأ أو غير عضو)
                if (! $member) {
                    $unidentifiedRows[] = [
                        'national_id' => $nationalId,
                        'name' => $name ?: 'غير مسجل بالصندوق',
                        'employee_id' => $employeeId,
                        'amount' => $actualDeducted,
                        'reason' => 'الرقم القومي / كود الموظف غير مسجل بسجلات الصندوق (استقطاع وارد بالخطأ)',
                    ];
                    $summary['unidentified_count']++;
                    $summary['unidentified_amount'] += $actualDeducted;

                    continue;
                }

                // أ. جلب الاشتراك المطلوب حسب المسار المختار
                $subAmount = 0.0;
                $subscription = null;
                if ($stream !== 'loans') {
                    $subQ = DB::table('monthly_subscriptions')
                        ->where('member_id', $member->id)
                        ->where('month', $month)
                        ->where('year', $year)
                        ->where('is_paid', 0);
                    if ($subscriptionTypeId) {
                        $subQ->where('subscription_type_id', $subscriptionTypeId);
                    }
                    if ($subscriptionDetailId) {
                        $subQ->where('subscription_detail_id', $subscriptionDetailId);
                    }
                    $subscription = $subQ->first();
                    $subAmount = $subscription ? round(floatval($subscription->subscription_amount), 2) : 0.0;
                }

                // ب. جلب قسط القرض المستحق حسب المسار المختار
                $loanPrincipal = 0.0;
                $loanInterest = 0.0;
                $loanPenalty = 0.0;
                $loanAmount = 0.0;
                $installment = null;
                if ($stream !== 'subscriptions') {
                    $installment = DB::table('loan_installments')
                        ->join('loans', 'loan_installments.loan_id', '=', 'loans.id')
                        ->where('loans.member_id', $member->id)
                        ->where('loan_installments.status', 'pending')
                        ->whereMonth('loan_installments.due_date', $month)
                        ->whereYear('loan_installments.due_date', $year)
                        ->select('loan_installments.*')
                        ->first();

                    if ($installment) {
                        $loanPrincipal = round(floatval($installment->principal_amount ?? 0), 2);
                        $loanInterest = round(floatval($installment->interest_amount ?? 0), 2);
                        $loanPenalty = round(floatval($installment->delay_penalty ?? 0), 2);
                        $loanAmount = round($loanPrincipal + $loanInterest + $loanPenalty, 2);
                    }
                }

                // ج. حساب الإجمالي والفروق
                $expectedTotal = round($subAmount + $loanAmount, 2);
                $diff = round($actualDeducted - $expectedTotal, 2);
                $status = 'match';

                if ($diff < -0.001) {
                    $status = 'deficit'; // عجز
                    $summary['total_deficit'] += abs($diff);
                    $summary['deficit_count']++;
                } elseif ($diff > 0.001) {
                    $status = 'surplus'; // زيادة
                    $summary['total_surplus'] += $diff;
                    $summary['surplus_count']++;
                } else {
                    $summary['match_count']++;
                }

                $summary['total_expected'] += $expectedTotal;
                $summary['total_actual'] += $actualDeducted;

                $reconciliationData[] = [
                    'member_id' => $member->id,
                    'member_name' => $member->name,
                    'national_id' => $member->national_id,
                    'employee_id' => $member->employee_id,
                    'department' => $member->department,
                    'is_seconded' => (bool) $member->is_seconded,
                    'subscription_id' => $subscription->id ?? null,
                    'sub_amount' => $subAmount,
                    'installment_id' => $installment->id ?? null,
                    'loan_principal' => $loanPrincipal,
                    'loan_interest' => $loanInterest,
                    'loan_penalty' => $loanPenalty,
                    'expected_total' => $expectedTotal,
                    'actual_deducted' => $actualDeducted,
                    'diff' => $diff,
                    'status' => $status,
                ];
            }

            $cacheKey = 'reconciliation_'.auth()->id().'_'.time();

            PayrollReconciliationBatch::create([
                'batch_uuid' => $cacheKey,
                'year' => $year,
                'month' => $month,
                'stream' => $stream ?? 'all',
                'subscription_type_id' => $subscriptionTypeId,
                'subscription_detail_id' => $subscriptionDetailId,
                'payment_reference' => $paymentReference,
                'summary' => $summary,
                'reconciliation_data' => $reconciliationData,
                'unidentified_rows' => $unidentifiedRows,
                'status' => 'previewed',
                'created_by' => auth()->id(),
            ]);

            Cache::put($cacheKey, [
                'data' => $reconciliationData,
                'unidentified' => $unidentifiedRows,
                'summary' => $summary,
                'month' => $month,
                'year' => $year,
                'stream' => $stream,
                'subscription_type_id' => $subscriptionTypeId,
                'subscription_detail_id' => $subscriptionDetailId,
                'payment_reference' => $paymentReference,
                'created_by' => auth()->id(),
            ], 3600);

            $selectedType = $subscriptionTypeId ? SubscriptionType::find($subscriptionTypeId) : null;
            $selectedDetail = $subscriptionDetailId ? SubscriptionDetail::find($subscriptionDetailId) : null;
            $banks = Bank::where('is_active', true)->orderBy('name')->get();

            return view('salaries.reconciliation.preview', compact(
                'reconciliationData', 'unidentifiedRows', 'summary', 'month', 'year',
                'stream', 'selectedType', 'selectedDetail', 'paymentReference', 'cacheKey', 'banks'
            ));

        } catch (\Exception $e) {
            return back()->withErrors(['error' => 'حدث خطأ في قراءة ملف الإكسيل: '.$e->getMessage()]);
        }
    }

    // 7. المرحلة الثالثة: الاعتماد النهائي وتوليد سند القبض والقيد المحاسبي المجمع المتوازن
    public function commit(Request $request, AccountingService $accountingService, SequenceService $sequenceService)
    {
        $request->validate([
            'cache_key' => 'required|string|max:100',
        ]);

        $cacheKey = $request->cache_key;
        $batch = PayrollReconciliationBatch::where('batch_uuid', $cacheKey)->first();

        // 1. فحص عدم تكرار الاعتماد (Idempotency check)
        if ($batch && $batch->status === 'committed') {
            return redirect()->route('payroll_reconciliation.index')->withErrors(['error' => 'تم اعتماد هذه الدفعة مسبقاً ولا يجوز إعادة اعتمادها.']);
        }

        $cached = Cache::get($cacheKey);

        if (! $cached && ! $batch) {
            return redirect()->route('payroll_reconciliation.index')->withErrors(['error' => 'انتهت صلاحية الجلسة، يرجى رفع الملف مرة أخرى.']);
        }

        // 2. فرض مبدأ الفصل بين المهام (Maker-Checker): لا يجوز لمن قام برفع كشف التسوية اعتماده وترحيله مالياً بنفسه
        $creatorId = $batch ? $batch->created_by : ($cached['created_by'] ?? null);
        HasApproval::checkNotSelf($creatorId, auth()->id(), 'اعتماد وترحيل تسوية الرواتب مجمعة');

        // 3. قفل ذري على مستوى الكاش لمنع التزامن المزدوج
        $lock = Cache::lock('payroll_commit_'.$cacheKey, 15);
        if (! $lock->get()) {
            return redirect()->route('payroll_reconciliation.index')->withErrors(['error' => 'جاري معالجة اعتماد هذه الدفعة بالفعل.']);
        }

        try {

            $data = $batch ? ($batch->reconciliation_data ?? []) : ($cached['data'] ?? []);
            $unidentified = $batch ? ($batch->unidentified_rows ?? []) : ($cached['unidentified'] ?? []);
            $summary = $batch ? ($batch->summary ?? []) : ($cached['summary'] ?? []);
            $month = $batch ? $batch->month : $cached['month'];
            $year = $batch ? $batch->year : $cached['year'];
            $stream = $batch ? ($batch->stream ?? 'all') : ($cached['stream'] ?? 'all');
            $paymentReference = $batch ? $batch->payment_reference : ($cached['payment_reference'] ?? null);

            if (empty($data) && empty($unidentified)) {
                return redirect()->route('payroll_reconciliation.index')->withErrors(['error' => 'لا توجد بيانات مطابقة لاعتمادها في هذا الكشف.']);
            }

            // جلب الحسابات المحاسبية الأساسية عبر fund_account الموحد مع معالجة آمنة لبيئات الاختبار (HRM-08)
            $resolveAccount = function (string $key, string $code, string $name, string $type) {
                try {
                    return fund_account($key, $code);
                } catch (\Throwable $e) {
                    return Account::firstOrCreate(
                        ['code' => $code],
                        ['name' => $name, 'type' => $type, 'is_active' => true]
                    );
                }
            };

            $bankAccount = $resolveAccount('default_bank', '1101', 'حساب البنك الرئيسي', 'asset');
            $selectedBank = null;
            if ($request->filled('bank_id')) {
                $selectedBank = Bank::find($request->bank_id);
                if ($selectedBank && $selectedBank->account_id) {
                    $bAcc = Account::find($selectedBank->account_id);
                    if ($bAcc) {
                        $bankAccount = $bAcc;
                    }
                }
            }
            $subAccount = $resolveAccount('subscriptions_revenue', '4101', 'إيرادات الاشتراكات الشهرية', 'revenue');
            $loanPrincipalAccount = $resolveAccount('loans_asset', '1103', 'قروض الأعضاء', 'asset');
            $loanInterestAccount = $resolveAccount('loan_interest_revenue', '4103', 'إيرادات فوائد وعوائد القروض', 'revenue');
            $suspenseDeficit = $resolveAccount('payroll_deficit_suspense', '1205', 'عجز تسويات المرتبات', 'asset');
            $suspenseSurplus = $resolveAccount('payroll_surplus_suspense', '2205', 'زيادة تسويات المرتبات وأمانات غير الأعضاء', 'liability');

            DB::beginTransaction();

            // 3. قفل تشاؤمي لسجل الدفعة وإعادة التحقق تحت القفل
            if ($batch) {
                $batch = PayrollReconciliationBatch::where('id', $batch->id)->lockForUpdate()->first();
                if (! $batch || $batch->status === 'committed') {
                    DB::rollBack();
                    return redirect()->route('payroll_reconciliation.index')->withErrors(['error' => 'تم اعتماد هذه الدفعة مسبقاً ولا يجوز إعادة اعتمادها.']);
                }
            }

            $totalActual = 0.0;
            $totalSub = 0.0;
            $totalPrincipal = 0.0;
            $totalInterest = 0.0;
            $totalPenalty = 0.0;
            $totalDeficit = 0.0;
            $totalSurplus = 0.0;
            $unidentifiedAmt = (float) ($summary['unidentified_amount'] ?? 0.0);

            $subCols = Schema::getColumnListing('monthly_subscriptions');
            $instCols = Schema::getColumnListing('loan_installments');

            // إنشاء سند قبض جماعي رسمي (Voucher) لتوثيق التحصيل برقم مؤمن عبر SequenceService
            $voucherNumber = $paymentReference ?: $sequenceService->nextVoucherNumber('receipt', now()->format('Y-m-d'));
            $bankMemo = $selectedBank ? " عبر {$selectedBank->name}" : "";
            $depositDate = $request->input('deposit_date') ?: now()->format('Y-m-d');

            $voucher = Voucher::create([
                'voucher_number' => $voucherNumber,
                'type' => 'receipt',
                'amount' => 0.0,
                'member_id' => null,
                'payment_method' => 'bank_transfer',
                'voucher_date' => $depositDate,
                'notes' => "سند قبض توريد استقطاعات رواتب شهر $month / $year{$bankMemo}".($paymentReference ? " (أمر دفع: $paymentReference)" : ''),
                'created_by' => auth()->id(),
            ]);

            $transitionedSubIds = [];
            $transitionedInstIds = [];

            foreach ($data as $row) {
                $subTransitioned = false;
                $instTransitioned = false;

                // 1. تسديد الاشتراكات مع القفل التشاؤمي وفحص عدم السداد المسبق
                if (! empty($row['subscription_id'])) {
                    $subRecord = DB::table('monthly_subscriptions')
                        ->where('id', $row['subscription_id'])
                        ->lockForUpdate()
                        ->first();

                    if ($subRecord && (int) ($subRecord->is_paid ?? 0) === 0) {
                        $subUpdate = [
                            'is_paid' => 1,
                            'voucher_id' => $voucher->id,
                            'updated_at' => now(),
                        ];
                        if (in_array('paid_at', $subCols)) {
                            $subUpdate['paid_at'] = now()->format('Y-m-d');
                        }
                        // G4A-01: ربط السطر بأمر الدفع لتوثيق التسوية دفترياً
                        if ($paymentReference) {
                            $existingSubNotes = (string) ($subRecord->notes ?? '');
                            $subUpdate['notes'] = $existingSubNotes ? $existingSubNotes . " | أمر دفع: $paymentReference" : "أمر دفع: $paymentReference";
                        }
                        DB::table('monthly_subscriptions')
                            ->where('id', $row['subscription_id'])
                            ->update($subUpdate);

                        $totalSub += (float) $row['sub_amount'];
                        $subTransitioned = true;
                        $transitionedSubIds[] = $row['subscription_id'];
                    }
                }

                // 2. تسديد أقساط القروض مع القفل وفحص عدم السداد المسبق
                if (! empty($row['installment_id'])) {
                    $instRecord = DB::table('loan_installments')
                        ->where('id', $row['installment_id'])
                        ->lockForUpdate()
                        ->first();

                    $alreadyPaid = false;
                    if ($instRecord) {
                        if (isset($instRecord->status) && $instRecord->status === 'paid') {
                            $alreadyPaid = true;
                        } elseif (isset($instRecord->is_paid) && (int) $instRecord->is_paid === 1) {
                            $alreadyPaid = true;
                        }
                    }

                    if ($instRecord && ! $alreadyPaid) {
                        $instUpdate = ['updated_at' => now()];
                        if (in_array('status', $instCols)) {
                            $instUpdate['status'] = 'paid';
                        }
                        if (in_array('is_paid', $instCols)) {
                            $instUpdate['is_paid'] = 1;
                        }
                        if (in_array('paid_at', $instCols)) {
                            $instUpdate['paid_at'] = now()->format('Y-m-d');
                        }
                        if (in_array('paid_date', $instCols)) {
                            $instUpdate['paid_date'] = now()->format('Y-m-d');
                        }
                        // G4A-01: ربط القسط بأمر الدفع لتوثيق التسوية دفترياً
                        if ($paymentReference) {
                            $existingInstNotes = (string) ($instRecord->notes ?? '');
                            $instUpdate['notes'] = $existingInstNotes ? $existingInstNotes . " | أمر دفع: $paymentReference" : "أمر دفع: $paymentReference";
                        }

                        DB::table('loan_installments')
                            ->where('id', $row['installment_id'])
                            ->update($instUpdate);

                        $totalPrincipal += (float) ($row['loan_principal'] ?? 0);
                        $totalInterest += (float) ($row['loan_interest'] ?? 0);
                        $totalPenalty += (float) ($row['loan_penalty'] ?? 0);
                        $instTransitioned = true;
                        $transitionedInstIds[] = $row['installment_id'];

                        // إغلاق القرض إذا كان هذا آخر قسط
                        $unpaidCount = DB::table('loan_installments')
                            ->where('loan_id', $instRecord->loan_id)
                            ->where('status', '!=', 'paid')
                            ->count();
                        if ($unpaidCount === 0) {
                            DB::table('loans')->where('id', $instRecord->loan_id)->update(['status' => 'completed']);
                        }
                    }
                }

                // فحص إذا كان الصف يحتوي على اشتراك أو قسط وسُدّد مسبقاً بالكامل
                $hadSub = ! empty($row['subscription_id']);
                $hadInst = ! empty($row['installment_id']);

                if (($hadSub || $hadInst) && ! $subTransitioned && ! $instTransitioned) {
                    // لم ينتقل أي اشتراك أو قسط جديد في هذا الصف (مسدد مسبقاً) ← استبعاد من القيد المجمع
                    continue;
                }

                $rowActual = (float) ($row['actual_deducted'] ?? 0);
                $rowDiff = (float) ($row['diff'] ?? 0);

                if ($hadSub && ! $subTransitioned && $instTransitioned) {
                    // الاشتراك مسدد سابقاً، القسط فقط هو الذي انتقل
                    $instExpected = (float) ($row['loan_principal'] ?? 0) + (float) ($row['loan_interest'] ?? 0) + (float) ($row['loan_penalty'] ?? 0);
                    $rowActual = min($rowActual, $instExpected);
                    $rowDiff = $rowActual - $instExpected;
                } elseif ($hadInst && ! $instTransitioned && $subTransitioned) {
                    // القسط مسدد سابقاً، الاشتراك فقط هو الذي انتقل
                    $subExpected = (float) ($row['sub_amount'] ?? 0);
                    $rowActual = min($rowActual, $subExpected);
                    $rowDiff = $rowActual - $subExpected;
                }

                // 3. تجميع الإجماليات للقيد مما انتقل فعلاً
                $totalActual += $rowActual;
                if ($rowDiff < 0) {
                    $totalDeficit += abs($rowDiff);
                }
                if ($rowDiff > 0) {
                    $totalSurplus += $rowDiff;
                }
            }

            // تحديث مبلغ سند القبض بما انتقل فعلاً
            $grandActualBank = round($totalActual + $unidentifiedAmt, 2);
            $voucher->update(['amount' => $grandActualBank]);

            // 4. بناء أطراف القيد المحاسبي المتوازن الصارم
            $lines = [];

            // إجمالي المبلغ المورد للبنك (الأعضاء + غير الأعضاء)
            if ($grandActualBank > 0) {
                $lines[] = [
                    'account_id' => $bankAccount->id,
                    'debit' => $grandActualBank,
                    'credit' => 0,
                    'memo' => "توريد استقطاعات رواتب شهر $month/$year إلى حساب البنك",
                ];
            }

            // عجز التوريد (حساب 1205)
            if (round($totalDeficit, 2) > 0) {
                $lines[] = [
                    'account_id' => $suspenseDeficit->id,
                    'debit' => round($totalDeficit, 2),
                    'credit' => 0,
                    'memo' => "عجز استقطاعات رواتب شهر $month/$year (مبالغ مستحقة لم تورد)",
                ];
            }

            // إيراد الاشتراكات
            if (round($totalSub, 2) > 0) {
                $lines[] = [
                    'account_id' => $subAccount->id,
                    'debit' => 0,
                    'credit' => round($totalSub, 2),
                    'memo' => "إيراد اشتراكات الأعضاء لشهر $month/$year",
                ];
            }

            // سداد أصل القروض
            if (round($totalPrincipal, 2) > 0) {
                $lines[] = [
                    'account_id' => $loanPrincipalAccount->id,
                    'debit' => 0,
                    'credit' => round($totalPrincipal, 2),
                    'memo' => "سداد أصل أقساط قروض شهر $month/$year",
                ];
            }

            // فوائد وغرامات القروض
            $totalInterestAndPenalties = round($totalInterest + $totalPenalty, 2);
            if ($totalInterestAndPenalties > 0) {
                $lines[] = [
                    'account_id' => $loanInterestAccount->id,
                    'debit' => 0,
                    'credit' => $totalInterestAndPenalties,
                    'memo' => "إيراد عوائد وغرامات تأخير قروض شهر $month/$year",
                ];
            }

            // الزيادات في الخصم + مبالغ غير الأعضاء (حساب 2205)
            $totalCreditSurplus = round($totalSurplus + $unidentifiedAmt, 2);
            if ($totalCreditSurplus > 0) {
                $lines[] = [
                    'account_id' => $suspenseSurplus->id,
                    'debit' => 0,
                    'credit' => $totalCreditSurplus,
                    'memo' => "زيادات استقطاعات وأمانات غير أعضاء رواتب شهر $month/$year",
                ];
            }

            if (empty($lines)) {
                DB::rollBack();
                return redirect()->route('payroll_reconciliation.index')->withErrors(['error' => 'لا توجد حركات مالية جديدة قابلة للاعتماد في هذا الكشف (قد تكون سُدّدت مسبقاً).']);
            }

            $entry = $accountingService->createJournalEntry(
                date: now()->format('Y-m-d'),
                description: "تسوية وإقفال استقطاعات المرتبات المجمعة لشهر $month / $year".($paymentReference ? " (أمر دفع: $paymentReference)" : ''),
                lines: $lines,
                referenceType: Voucher::class,
                referenceId: $voucher->id
            );

            // ربط القيد بسند القبض والاشتراكات والأقساط التي انتقلت فعلاً
            $voucher->update(['journal_entry_id' => $entry->id]);
            if (! empty($transitionedSubIds)) {
                DB::table('monthly_subscriptions')->whereIn('id', $transitionedSubIds)->update(['journal_entry_id' => $entry->id]);
            }
            if (! empty($transitionedInstIds) && in_array('journal_entry_id', $instCols)) {
                DB::table('loan_installments')->whereIn('id', $transitionedInstIds)->update(['journal_entry_id' => $entry->id]);
            }

            if ($batch) {
                $batch->update([
                    'status' => 'committed',
                    'approved_by' => auth()->id(),
                    'approved_at' => now(),
                    'voucher_id' => $voucher->id,
                    'journal_entry_id' => $entry->id,
                ]);
            }

            Cache::forget($cacheKey);
            DB::commit();

            if ($request->boolean('return_to_dossier')) {
                return redirect()->route('payroll_reconciliation.dossier', $batch ? $batch->id : $entry->id)
                    ->with('success', 'تم اعتماد التسوية، وإغلاق الأقساط والاشتراكات، وتوليد سند القبض وقيد اليومية بنجاح.');
            }

            return redirect()->route('accounting.voucher.print', $entry->id)
                ->with('success', 'تم اعتماد التسوية، وإغلاق الأقساط والاشتراكات، وتوليد سند القبض وقيد اليومية بنجاح.');

        } catch (\Throwable $e) {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }

            if ($e instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface) {
                throw $e;
            }

            return back()->withErrors(['error' => 'حدث خطأ أثناء الاعتماد المالي: '.$e->getMessage()]);
        } finally {
            $lock->release();
        }
    }

    /**
     * الحزمة المالية الشاملة لتسوية استقطاعات المرتبات والاشتراكات وقيد اليومية (All-in-One Dossier)
     */
    public function dossier($batchId)
    {
        $batch = PayrollReconciliationBatch::with([
            'voucher',
            'journalEntry.lines.account',
            'creator',
            'approver',
            'subscriptionType',
            'subscriptionDetail',
        ])->find($batchId);

        if (! $batch) {
            // التحقق في حال تم التمرير برقم قيد اليومية
            $batch = PayrollReconciliationBatch::with([
                'voucher',
                'journalEntry.lines.account',
                'creator',
                'approver',
                'subscriptionType',
                'subscriptionDetail',
            ])->where('journal_entry_id', $batchId)->first();
        }

        if (! $batch) {
            abort(404, 'دفعة التسوية المطلوبة غير موجودة.');
        }

        $voucher = $batch->voucher;
        $journalEntry = $batch->journalEntry;

        $totalDebit = 0.0;
        $totalCredit = 0.0;
        if ($journalEntry && $journalEntry->lines) {
            foreach ($journalEntry->lines as $line) {
                $totalDebit += (float) $line->debit;
                $totalCredit += (float) $line->credit;
            }
        }
        $totalDebit = round($totalDebit, 2);
        $totalCredit = round($totalCredit, 2);
        $isBalanced = ($totalDebit > 0 && abs($totalDebit - $totalCredit) < 0.001);

        $summary = $batch->summary ?? [];
        $reconciliationData = $batch->reconciliation_data ?? [];
        $unidentifiedRows = $batch->unidentified_rows ?? [];

        return view('salaries.reconciliation.dossier', compact(
            'batch',
            'voucher',
            'journalEntry',
            'totalDebit',
            'totalCredit',
            'isBalanced',
            'summary',
            'reconciliationData',
            'unidentifiedRows'
        ));
    }
}
