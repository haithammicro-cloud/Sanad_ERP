<?php

namespace App\Http\Controllers;

use App\Imports\MembersImport;
use App\Models\AuditLog;
use App\Models\Bank;
use App\Models\ClaimPayment;
use App\Models\Department;
use App\Models\Entity;
use App\Models\FundProfile;
use App\Models\JobTitle;
use App\Models\Loan;
use App\Models\Member;
use App\Models\MemberCareerMovement;
use App\Models\MemberSalary;
use App\Models\MembershipClaim;
use App\Models\MembershipFee;
use App\Models\JournalEntry;
use App\Models\ReportSignature;
use App\Models\Section;
use App\Models\Setting;
use App\Models\SubscriptionDetail;
use App\Models\SubscriptionType;
use App\Models\Voucher;
use App\Rules\ValidNationalId;
use App\Services\AccountingService;
use App\Services\MemberHistoricalMatrixService;
use App\Services\MembershipFeeService;
use App\Services\NationalIdService;
use App\Services\SequenceService;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class MemberController extends Controller
{
    public function index(Request $request)
    {
        // دالة عرض نظيفة ومستقرة بالكامل بدون أي معالجات مؤقتة
        $query = Member::query();

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('national_id', 'like', "%{$search}%")
                    ->orWhere('employee_id', 'like', "%{$search}%")
                    ->orWhere('job_title', 'like', "%{$search}%");
            });
        }

        $members = $query->orderBy('id', 'asc')->paginate(25)->withQueryString();

        return view('members.index', compact('members'));
    }

    public function create()
    {
        $settings = Setting::pluck('value', 'key')->all();
        $signatures = ReportSignature::getSignaturesFor(ReportSignature::DEPARTMENT_SUBSCRIPTIONS);
        $entities = Entity::with('departments')->orderBy('type')->orderBy('name')->get();
        $departments = Department::with('entity')->orderBy('name')->get();
        $sections = Section::orderBy('name')->get();
        $jobTitles = JobTitle::orderBy('name')->get();

        return view('members.create', compact('settings', 'signatures', 'entities', 'departments', 'sections', 'jobTitles'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'national_id' => ['required', 'digits:14', new ValidNationalId, 'unique:members,national_id'],
            'name' => 'required|string|max:255',
            'basic_salary' => 'required|numeric|min:1',
            'employee_id' => 'nullable|string|max:50',
            'hiring_date' => 'required|date|before_or_equal:today',
            'join_date' => 'required|date|after_or_equal:hiring_date|after_or_equal:1994-06-01',
            'entity_id' => 'nullable|exists:entities,id',
            'department_id' => 'nullable|exists:departments,id',
            'section_id' => 'nullable|exists:sections,id',
            'job_title_id' => 'nullable|exists:job_titles,id',
            'organization' => 'nullable|string|max:150',
            'department' => 'nullable|string|max:150',
            'section' => 'nullable|string|max:150',
            'job_title' => 'nullable|string|max:150',
            'notes' => 'nullable|string|max:1000',
            'note_date' => 'nullable|date',
        ], [
            'hiring_date.required' => 'حقل تاريخ التعيين بالجهة إلزامي ولا يمكن تركه فارغاً.',
            'hiring_date.date' => 'تاريخ التعيين غير صالح.',
            'hiring_date.before_or_equal' => 'تاريخ التعيين بالجهة لا يمكن أن يكون تاريخاً مستقبلياً لم يأتِ بعد (يجب ألا يتجاوز تاريخ اليوم).',
            'join_date.required' => 'حقل تاريخ الاشتراك بالصندوق إلزامي ولا يمكن تركه فارغاً.',
            'join_date.date' => 'تاريخ الاشتراك غير صالح.',
            'join_date.after_or_equal' => 'تاريخ الاشتراك بالصندوق لا يمكن أن يسبق تاريخ التعيين بالجهة.',
            'entity_id.exists' => 'جهة العمل المحددة غير موجودة بسجلات الهيكل التنظيمي.',
            'department_id.exists' => 'الإدارة المحددة غير موجودة بسجلات الهيكل التنظيمي.',
            'section_id.exists' => 'القسم المحدد غير موجود بسجلات الهيكل التنظيمي.',
            'job_title_id.exists' => 'المسمى الوظيفي المحدد غير موجود بسجلات الهيكل التنظيمي.',
        ]);

        $nidValidation = NationalIdService::validate($request->national_id);
        if (! $nidValidation['is_valid']) {
            return back()->withInput()->withErrors(['national_id' => $nidValidation['error']]);
        }

        $nationalData = $nidValidation['data'];
        $birthDate = $nationalData['birth_date'];
        $gender = $nationalData['gender'];
        $retirementDate = $nationalData['retirement_date'];

        // التحقق من تبعية الإدارة لجهة العمل المحددة
        if ($request->filled('entity_id') && $request->filled('department_id')) {
            $deptBelongs = Department::where('id', $request->department_id)
                ->where('entity_id', $request->entity_id)
                ->exists();
            if (!$deptBelongs) {
                return back()->withInput()->withErrors(['department_id' => 'الإدارة المختارة لا تتبع جهة العمل المحددة.']);
            }
        }

        // تدقيق العلاقات الزمنية الصارمة (الميلاد، التعيين، الاشتراك، حظر تواريخ المستقبل)
        if ($birthDate && Carbon::parse($request->hiring_date)->lt(Carbon::parse($birthDate))) {
            return back()->withInput()->withErrors([
                'hiring_date' => "تاريخ التعيين ({$request->hiring_date}) لا يمكن أن يسبق تاريخ ميلاد العضو ({$birthDate}).",
            ]);
        }

        if (Carbon::parse($request->hiring_date)->gt(Carbon::today())) {
            return back()->withInput()->withErrors([
                'hiring_date' => 'تاريخ التعيين بالجهة لا يمكن أن يكون تاريخاً مستقبلياً لم يأتِ بعد (يجب ألا يتجاوز تاريخ اليوم).',
            ]);
        }

        if (Carbon::parse($request->join_date)->lt(Carbon::parse($request->hiring_date))) {
            return back()->withInput()->withErrors([
                'join_date' => "تاريخ الاشتراك بالصندوق ({$request->join_date}) لا يمكن أن يسبق تاريخ التعيين بالجهة ({$request->hiring_date}).",
            ]);
        }

        if ($retirementDate && Carbon::parse($request->join_date)->gte(Carbon::parse($retirementDate))) {
            return back()->withInput()->withErrors([
                'join_date' => "تاريخ الاشتراك بالصندوق ({$request->join_date}) لا يمكن أن يتجاوز تاريخ التقاعد القانوني للعضو ({$retirementDate}).",
            ]);
        }

        if (Carbon::parse($request->join_date)->lt(Carbon::parse('1994-06-01'))) {
            return back()->withInput()->withErrors([
                'join_date' => 'تاريخ الاشتراك بالصندوق لا يمكن أن يسبق تاريخ إنشاء الصندوق بقرار 548 لسنة 1994 (1994/06/01).',
            ]);
        }

        DB::beginTransaction();

        try {
            $joinDate = Carbon::parse($request->join_date);
            $isFounder = $joinDate->between(Carbon::parse('1994-06-01'), Carbon::parse('1994-09-01')) ? 1 : 0;

            $entity = $request->entity_id ? Entity::find($request->entity_id) : null;
            $dept = $request->department_id ? Department::find($request->department_id) : null;
            $section = $request->section_id ? Section::find($request->section_id) : null;
            $jobTitle = $request->job_title_id ? JobTitle::find($request->job_title_id) : null;

            if ($dept && $dept->entity_id && !$entity) {
                $entity = $dept->entity;
            }

            // التدقيق الصارم لمنع تضارب الندب والإعارة مع الجهات الداخلية
            $isSecondedRequested = $request->has('is_seconded') && $request->input('is_seconded') != '0';
            if ($isSecondedRequested) {
                if (!$entity || $entity->isInternal()) {
                    DB::rollBack();
                    return back()->withInput()->withErrors([
                        'entity_id' => 'تضارب بيانات لائحـي: لا يمكن تسجيل العضو كمنتدب / معار مع جهة عمل داخلية تابعة للهيئة. يجب اختيار جهة عمل خارجية معتمدة (أو إلغاء تحديد خانة الندب).',
                    ]);
                }
            }

            $isSeconded = ($entity && $entity->isExternal()) ? 1 : ($isSecondedRequested ? 1 : 0);

            $member = Member::create([
                'national_id' => $request->national_id,
                'name' => $request->name,
                'employee_id' => $request->employee_id ?? '',
                'hiring_date' => $request->hiring_date,
                'join_date' => $request->join_date,
                'entity_id' => $entity?->id,
                'department_id' => $dept?->id,
                'section_id' => $section?->id,
                'job_title_id' => $jobTitle?->id,
                'organization' => $entity?->name ?? ($request->organization ?: 'الهيئة العامة للطرق والكباري'),
                'department' => $dept?->name ?? ($request->department ?: 'عام'),
                'section' => $section?->name ?? $request->section,
                'job_title' => $jobTitle?->name ?? ($request->job_title ?: 'موظف'),
                'birth_date' => $birthDate,
                'retirement_date' => $retirementDate,
                'gender' => $gender,
                'is_founder' => $isFounder,
                'is_seconded' => $isSeconded,
                'basic_salary' => $request->basic_salary,
                'notes' => $request->notes,
                'note_date' => $request->note_date,
            ]);

            MemberSalary::create([
                'member_id' => $member->id,
                'basic_salary' => $request->basic_salary,
                'effective_from' => $request->join_date,
                'reason' => 'أجر الانضمام للصندوق',
            ]);

            // ربط السجل التاريخي فورياً إذا كان العضو مضافاً كمعار/منتدب لجهة خارجية
            if ($isSeconded && $entity && $entity->isExternal()) {
                $secondmentStartDate = $request->secondment_start_date ?: $request->join_date;
                $rateInfo = $member->getDeductionRateAsOf($secondmentStartDate, true);

                MemberCareerMovement::create([
                    'member_id' => $member->id,
                    'movement_type' => $request->secondment_type ?: 'secondment',
                    'start_date' => $secondmentStartDate,
                    'from_entity_id' => null,
                    'from_department_id' => null,
                    'to_entity_id' => $entity->id,
                    'to_department_id' => $dept?->id,
                    'destination_entity' => $entity->name,
                    'contribution_percentage' => $rateInfo['percentage'],
                    'financial_impact_type' => 'full_share',
                    'notes' => $request->secondment_notes ?: 'تسجيل حركة ندب/إعارة لجهة خارجية مع إضافة العضو',
                    'created_by' => auth()->id(),
                ]);
            }

            DB::commit();

            return redirect()->route('members.index')->with('success', 'تمت إضافة العضو بنجاح وتوثيق أجره الافتتاحي وربطه بالهيكل التنظيمي.');

        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withInput()->withErrors(['error' => 'حدث خطأ أثناء الحفظ: '.$e->getMessage()]);
        }
    }

    public function computeJoiningFee(string $nationalId, ?string $joinDateStr, float $basicSalary): array
    {
        $nidValidation = NationalIdService::validate($nationalId);
        $birthDate = $nidValidation['is_valid'] ? $nidValidation['data']['birth_date'] : null;
        $birthDateStr = $birthDate ?: '1990-01-01';
        $joinDateStr = $joinDateStr ?: Carbon::today()->toDateString();

        return app(MembershipFeeService::class)->calculateJoiningFee($birthDateStr, $joinDateStr, $basicSalary);
    }

    public function calculateInitialFee(Request $request)
    {
        $nationalId = trim($request->national_id);
        $joinDateStr = trim($request->join_date);
        $basicSalary = (float) $request->basic_salary;

        if (strlen($nationalId) !== 14 || empty($joinDateStr) || $basicSalary <= 0) {
            return response()->json(['error' => 'بيانات غير مكتملة'], 400);
        }

        $nidValidation = NationalIdService::validate($nationalId);
        if (! $nidValidation['is_valid']) {
            return response()->json(['error' => $nidValidation['error']], 422);
        }

        $feeData = $this->computeJoiningFee($nationalId, $joinDateStr, $basicSalary);

        $daysRem = (int) ($feeData['days_remainder'] ?? 0);
        $extraM = (int) ($feeData['extra_months'] ?? 0);
        $ageY = (int) ($feeData['age_years'] ?? 0);

        // وصف السن الفعلي واللائحي
        $exactAgeText = "{$ageY} سنة";
        if ($extraM > 0 || $daysRem > 0) {
            $rawMonths = $daysRem > 0 ? max(0, $extraM - 1) : $extraM;
            $exactAgeText .= " و {$rawMonths} شهر";
            if ($daysRem > 0) {
                $exactAgeText .= " و {$daysRem} يوم";
            }
        }

        $actuarialAgeText = "{$ageY} سنة";
        if ($extraM > 0) {
            $actuarialAgeText .= " و {$extraM} شهر";
            if ($daysRem > 0) {
                $actuarialAgeText .= " (جُبرت الأيام لشهر كامل لائحياً)";
            }
        }

        // تفاصيل معادلة المضاعف
        if ($feeData['is_founder']) {
            $calculationExplanation = 'عضو مؤسس عند إنشاء الصندوق (يوليو 1994) — يُعفى من الرسوم الإضافية وتقتصر الرسوم على رسم التأسيس الثابت (نصف شهر).';
        } elseif (! empty($feeData['interpolate_months']) && ($feeData['monthly_increment'] ?? 0) > 0) {
            $baseM = number_format($feeData['base_multiplier'], 2);
            $nextM = number_format($feeData['next_multiplier'], 2);
            $diffM = number_format($feeData['multiplier_diff'], 2);
            $incM = round((float) $feeData['monthly_increment'], 4);
            $applM = round((float) $feeData['multiplier'], 4);
            $calculationExplanation = "سن العضو ({$actuarialAgeText}) يقع بين شريحة سن {$ageY} (مضاعف {$baseM}) وشريحة سن ".($ageY + 1)." (مضاعف {$nextM}) — الفارق: {$diffM} ÷ 12 شهر × {$extraM} شهور = +{$incM} — المضاعف المطبق: {$applM}";
        } else {
            $applM = round((float) $feeData['multiplier'], 4);
            $calculationExplanation = "تم اعتماد مضاعف شريحة سن {$ageY} سنة الأساسي باللائحة ({$applM}) دون استيفاء كسور الشهور وفق إعدادات الصندوق.";
        }

        return response()->json([
            'birth_date' => $feeData['birth_date'],
            'retirement_date' => $feeData['retirement_date'],
            'calculation_date' => Carbon::today()->format('Y-m-d'),
            'current_exact_age' => $feeData['age_years'],
            'age_years' => $ageY,
            'extra_months' => $extraM,
            'days_remainder' => $daysRem,
            'exact_age_text' => $exactAgeText,
            'actuarial_age_text' => $actuarialAgeText,
            'exact_years_remaining' => $feeData['remaining_years'],
            'remaining_years' => $feeData['remaining_years'],
            'is_founder' => $feeData['is_founder'],
            'base_multiplier' => (string) round((float) ($feeData['base_multiplier'] ?? 0), 4),
            'next_multiplier' => (string) round((float) ($feeData['next_multiplier'] ?? 0), 4),
            'multiplier_diff' => (string) round((float) ($feeData['multiplier_diff'] ?? 0), 4),
            'monthly_increment' => (string) round((float) ($feeData['monthly_increment'] ?? 0), 4),
            'applied_multiplier' => (string) round((float) $feeData['multiplier'], 4),
            'interpolate_months' => (bool) ($feeData['interpolate_months'] ?? true),
            'calculation_explanation' => $calculationExplanation,
            'fixed_fee_months' => $feeData['fixed_fee_months'],
            'base_half_month_fee' => number_format($feeData['base_fee'], 2, '.', ''),
            'variable_fee' => number_format($feeData['variable_fee'], 2, '.', ''),
            'total_joining_fee' => number_format($feeData['total_fee'], 2, '.', ''),
        ]);
    }

    private function extractDataFromNationalId($nid): array
    {
        $data = NationalIdService::extract((string) $nid);
        if (! $data) {
            return ['birth_date' => null, 'gender' => null, 'age_years' => null, 'retirement_date' => null];
        }

        return [
            'birth_date' => $data['birth_date'],
            'gender' => $data['gender'],
            'age_years' => $data['age_years'],
            'retirement_date' => $data['retirement_date'],
            'governorate' => $data['governorate'],
        ];
    }

    public function show($id)
    {
        $member = Member::with(['departmentRef', 'jobTitleRef', 'attachments.uploader'])->findOrFail($id);

        return view('members.show', compact('member'));
    }

    public function downloadTemplate()
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setRightToLeft(true);

        $headers = [
            'الرقم القومي (١٤ رقم)', 'اسم العضو الرباعي', 'رقم الموظف', 'تاريخ التعيين',
            'تاريخ الاشتراك بالصندوق', 'المرتب الأساسي (الافتتاحي)', 'القطاع / الإدارة', 'الجهة', 'الوظيفة', 'منتدب - بالجهة', 'ملاحظات',
        ];

        foreach ($headers as $index => $header) {
            $col = chr(65 + $index);
            $sheet->setCellValue($col.'1', $header);
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $sheet->getStyle('A1:K1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1F4E79']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(30);

        $writer = new Xlsx($spreadsheet);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="members_template.xlsx"');
        header('Cache-Control: max-age=0');
        $writer->save('php://output');
        exit;
    }

    public function importExcel(Request $request)
    {
        // التحقق من سقف النسخة التجريبية قبل بدء الاستيراد (LIC-01)
        if (config('licensing.enabled', false)) {
            $licenseState = \App\Services\Licensing\LicenseSecurityService::validateLicense();
            if (($licenseState['type'] ?? '') === 'trial' && ! empty($licenseState['max_members'])) {
                if (\App\Models\Member::count() >= (int) $licenseState['max_members']) {
                    return back()->with('error', "عفواً، لقد وصلت إلى الحد الأقصى المسموح به في النسخة التجريبية وهو ({$licenseState['max_members']} عضواً). يرجى تفعيل النسخة الكاملة لإتمام الاستيراد.");
                }
            }
        }

        $validated = $request->validate([
            'file' => 'required|mimes:xlsx,xls|max:10240',
            'duplicate_decision' => 'nullable|in:skip,update,reject',
        ]);
        $duplicateDecision = $validated['duplicate_decision'] ?? 'skip';
        $file = $request->file('file');

        try {
            $spreadsheet = IOFactory::load($file->getRealPath());
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray();

            if (empty($rows) || count($rows) < 2) {
                return back()->with('error', 'الملف فارغ أو لا يحتوي على بيانات.');
            }

            $result = MembersImport::processRows($rows, $duplicateDecision);

            if (! empty($result['error_log'])) {
                session(['import_error_log' => $result['error_log']]);
                session(['total_skipped_count' => $result['skipped_count']]);
            } else {
                session()->forget(['import_error_log', 'total_skipped_count']);
            }

            // توثيق سجل تدقيق صريح للدفعة (Batch Audit Log) وفق قواعد AGENTS.md
            AuditLog::create([
                'user_id' => auth()->id(),
                'action' => 'batch_import_members',
                'route_name' => 'members.import',
                'method' => 'POST',
                'ip_address' => request()->ip(),
                'auditable_type' => Member::class,
                'metadata' => [
                    'imported_count' => $result['imported_count'],
                    'updated_count' => $result['updated_count'],
                    'skipped_count' => $result['skipped_count'],
                    'duplicate_decision' => $duplicateDecision,
                    'filename' => $file->getClientOriginalName(),
                ],
            ]);

            $msg = "تمت العملية بنجاح: تم إدراج ({$result['imported_count']}) عضواً جديداً";
            if ($result['updated_count'] > 0) {
                $msg .= "، وتحديث ({$result['updated_count']}) عضواً";
            }
            if ($result['skipped_count'] > 0) {
                $msg .= "، وتخطي ({$result['skipped_count']}) عضواً (موجود مسبقاً أو به أخطاء)";
            }
            $msg .= '.';

            return back()->with('success', $msg);

        } catch (\Illuminate\Validation\ValidationException $ve) {
            return back()->withErrors($ve->errors());
        } catch (\Exception $e) {
            return back()->withErrors(['error' => 'خطأ في هيكل ملف الإكسيل: '.$e->getMessage()]);
        }
    }

    public function clearImportErrors()
    {
        session()->forget(['import_error_log', 'total_skipped_count']);

        return back()->with('success', 'تم مسح تقرير الأخطاء بنجاح.');
    }

    public function statement(Request $request, $id, MemberHistoricalMatrixService $matrixService)
    {
        abort_unless(auth()->user()?->can('members.view'), 403, 'غير مصرح لك بالاطلاع على كشف حساب العضو.');

        $member = Member::findOrFail($id);

        $selectedYear = $request->input('year');
        $subsQuery = DB::table('monthly_subscriptions')
            ->where('member_id', $id)
            ->leftJoin('subscription_types', 'monthly_subscriptions.subscription_type_id', '=', 'subscription_types.id')
            ->leftJoin('subscription_details', 'monthly_subscriptions.subscription_detail_id', '=', 'subscription_details.id')
            ->select('monthly_subscriptions.*', 'subscription_types.name as type_name', 'subscription_details.name as detail_name');

        if ($selectedYear) {
            $subsQuery->where('monthly_subscriptions.year', $selectedYear);
        }

        $memberSubscriptions = $subsQuery
            ->orderBy('year', 'desc')
            ->orderBy('month', 'desc')
            ->paginate(36)->withQueryString();

        $matrixData = $matrixService->getMemberMatrix($member);

        $totalPaidContributions = (float) DB::table('monthly_subscriptions')
            ->where('member_id', $id)
            ->where('is_paid', true)
            ->sum('subscription_amount');

        $totalUnpaidContributions = (float) DB::table('monthly_subscriptions')
            ->where('member_id', $id)
            ->where('is_paid', false)
            ->sum('subscription_amount');

        // تصنيف الاشتراكات المتغيرة وفق بنية العلاقات بدقة ودون مطابقة عرضية للأرقام (HRM-05)
        $variableDetailIds = SubscriptionDetail::where(function ($q) {
            $q->where('name', 'like', '%حوافز%')
                ->orWhere('name', 'like', '%متغير%')
                ->orWhere('name', 'like', '%5\%%')
                ->orWhere('name', 'like', '%5٪%');
        })->orWhereHas('type', function ($q) {
            $q->where('name', 'like', '%حوافز%')
                ->orWhere('name', 'like', '%متغير%');
        })->pluck('id');

        $variableTypeIds = SubscriptionType::where(function ($q) {
            $q->where('name', 'like', '%حوافز%')
                ->orWhere('name', 'like', '%متغير%');
        })->pluck('id');

        $variableContributions = (float) DB::table('monthly_subscriptions')
            ->where('member_id', $id)
            ->where('is_paid', true)
            ->where(function ($q) use ($variableDetailIds, $variableTypeIds) {
                $q->whereIn('subscription_detail_id', $variableDetailIds)
                    ->orWhereIn('subscription_type_id', $variableTypeIds);
            })->sum('subscription_amount');

        $fixedContributions = max(0, round($totalPaidContributions - $variableContributions, 2));

        $memberLoans = Loan::where('member_id', $id)
            ->with(['installments'])
            ->orderBy('id', 'desc')
            ->get();

        $rawSubscriptionTypes = SubscriptionType::with(['details'])->get();

        // فرز الأنواع: الاشتراكات الثابتة أولاً ثم الاشتراكات المتغيرة
        $subscriptionTypes = $rawSubscriptionTypes->sortBy(function ($t) {
            if (str_contains($t->name, 'ثابت')) {
                return 1;
            }
            if (str_contains($t->name, 'متغير')) {
                return 2;
            }

            return 3;
        })->values();

        // فرز البنود التفصيلية داخل كل نوع وفق الترتيب المنطقي المطلوب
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

        // 1. حساب بيانات مصفوفة الاشتراكات الذكية (السنوية)
        $memberAvailableYears = DB::table('monthly_subscriptions')
            ->where('member_id', $id)
            ->distinct()
            ->orderBy('year', 'desc')
            ->pluck('year')
            ->map(fn ($y) => (int) $y)
            ->toArray();

        $currentYear = (int) date('Y');
        $allSystemYears = range($currentYear, 1994);
        $subscriptionYears = array_values(array_unique(array_merge($memberAvailableYears, $allSystemYears)));
        rsort($subscriptionYears);

        // السنة المعتمدة للعرض الذكي
        $smartGridYear = $selectedYear ? (int) $selectedYear : (! empty($memberAvailableYears) ? $memberAvailableYears[0] : $currentYear);

        // تجميع بنود الاشتراكات المسطحة للأعمدة
        $flatSubscriptionDetails = collect();
        foreach ($subscriptionTypes as $stType) {
            foreach ($stType->details as $stDetail) {
                $stDetail->parent_type_id = $stType->id;
                $stDetail->parent_type_name = $stType->name;
                $flatSubscriptionDetails->push($stDetail);
            }
        }

        // جلب اشتراكات سنة العرض الذكي
        $yearSubscriptions = DB::table('monthly_subscriptions')
            ->where('member_id', $id)
            ->where('year', $smartGridYear)
            ->leftJoin('subscription_types', 'monthly_subscriptions.subscription_type_id', '=', 'subscription_types.id')
            ->leftJoin('subscription_details', 'monthly_subscriptions.subscription_detail_id', '=', 'subscription_details.id')
            ->select(
                'monthly_subscriptions.*',
                'subscription_types.name as type_name',
                'subscription_details.name as detail_name'
            )
            ->get();

        $arabicMonths = [
            1 => 'يناير', 2 => 'فبراير', 3 => 'مارس', 4 => 'أبريل',
            5 => 'مايو', 6 => 'يونيو', 7 => 'يوليو', 8 => 'أغسطس',
            9 => 'سبتمبر', 10 => 'أكتوبر', 11 => 'نوفمبر', 12 => 'ديسمبر',
        ];

        $smartGridRows = [];
        $gridColumnTotals = [];
        foreach ($flatSubscriptionDetails as $det) {
            $gridColumnTotals[$det->id] = 0.0;
        }

        $yearTotalDeduction = 0.0;
        $yearTotalPaid = 0.0;
        $yearTotalUnpaid = 0.0;
        $yearPaidMonthsCount = 0;

        for ($m = 1; $m <= 12; $m++) {
            $monthSubs = $yearSubscriptions->where('month', $m);
            $monthItems = [];
            $monthTotal = 0.0;
            $monthPaid = 0.0;
            $monthUnpaid = 0.0;
            $hasSubs = $monthSubs->isNotEmpty();
            $allPaid = $hasSubs;

            foreach ($monthSubs as $s) {
                $detId = $s->subscription_detail_id;
                $amt = (float) $s->subscription_amount;
                $monthItems[$detId] = $s;
                $monthTotal += $amt;
                if ($detId && isset($gridColumnTotals[$detId])) {
                    $gridColumnTotals[$detId] += $amt;
                }
                if ($s->is_paid) {
                    $monthPaid += $amt;
                } else {
                    $monthUnpaid += $amt;
                    $allPaid = false;
                }
            }

            if (! $hasSubs) {
                $status = 'empty';
            } elseif ($allPaid) {
                $status = 'paid';
                $yearPaidMonthsCount++;
            } elseif ($monthPaid > 0) {
                $status = 'partial';
            } else {
                $status = 'unpaid';
            }

            $yearTotalDeduction += $monthTotal;
            $yearTotalPaid += $monthPaid;
            $yearTotalUnpaid += $monthUnpaid;

            $smartGridRows[$m] = [
                'month_num' => $m,
                'month_name' => $arabicMonths[$m],
                'items' => $monthItems,
                'total_amount' => $monthTotal,
                'paid_amount' => $monthPaid,
                'unpaid_amount' => $monthUnpaid,
                'status' => $status,
                'subs' => $monthSubs,
                'salary' => $monthSubs->first()?->basic_salary ?? $member->basic_salary,
                'deduction_date' => $monthSubs->first()?->deduction_date ?? Carbon::create($smartGridYear, $m, 1)->format('Y-m-d'),
            ];
        }

        $smartGridTotals = [
            'column_totals' => $gridColumnTotals,
            'year_total' => $yearTotalDeduction,
            'year_paid' => $yearTotalPaid,
            'year_unpaid' => $yearTotalUnpaid,
            'paid_months_count' => $yearPaidMonthsCount,
            'has_subscriptions' => $yearSubscriptions->isNotEmpty(),
        ];

        $salaries = $member->salaries()
            ->orderByRaw('COALESCE(effective_from, effective_date) desc')
            ->orderBy('id', 'desc')
            ->get();
        $careerMovements = $member->careerMovements()
            ->with(['fromDepartment', 'toDepartment', 'fromEntity', 'toEntity', 'creator'])
            ->get();
        $departments = Department::with('entity')->orderBy('name')->get();
        $entities = Entity::with('departments')->orderBy('type')->orderBy('name')->get();
        $sections = Section::orderBy('name')->get();
        $jobTitles = JobTitle::orderBy('name')->get();
        $unpaidLeaves = $member->unpaidLeaves()
            ->with(['payments.bank', 'careerMovement'])
            ->orderBy('start_date', 'desc')
            ->get();
        $banks = Bank::orderBy('name')->get();
        $contributionRates = DB::table('contribution_rates')->get();

        $joiningFeeClaim = MembershipClaim::with('payments')->where('national_id', $member->national_id)->first();
        $isJoiningFeePaid = (bool) ($member->is_founder || ($joiningFeeClaim && in_array($joiningFeeClaim->status, ['paid', 'completed'])));
        $joiningFeeCalculation = $this->computeJoiningFee(
            $member->national_id,
            $member->join_date ? $member->join_date->format('Y-m-d') : now()->toDateString(),
            (float) ($member->basic_salary ?: $member->activeSalaryAsOf(now()))
        );

        return view('members.statement', array_merge([
            'member' => $member,
            'memberSubscriptions' => $memberSubscriptions,
            'selectedYear' => $selectedYear,
            'smartGridYear' => $smartGridYear,
            'subscriptionYears' => $subscriptionYears,
            'memberAvailableYears' => $memberAvailableYears,
            'flatSubscriptionDetails' => $flatSubscriptionDetails,
            'smartGridRows' => $smartGridRows,
            'smartGridTotals' => $smartGridTotals,
            'arabicMonths' => $arabicMonths,
            'totalPaidContributions' => $totalPaidContributions,
            'totalUnpaidContributions' => $totalUnpaidContributions,
            'variableContributions' => $variableContributions,
            'fixedContributions' => $fixedContributions,
            'memberLoans' => $memberLoans,
            'subscriptionTypes' => $subscriptionTypes,
            'salaries' => $salaries,
            'careerMovements' => $careerMovements,
            'departments' => $departments,
            'entities' => $entities,
            'sections' => $sections,
            'jobTitles' => $jobTitles,
            'unpaidLeaves' => $unpaidLeaves,
            'banks' => $banks,
            'contributionRates' => $contributionRates,
            'joiningFeeClaim' => $joiningFeeClaim,
            'isJoiningFeePaid' => $isJoiningFeePaid,
            'joiningFeeCalculation' => $joiningFeeCalculation,
        ], $matrixData));
    }

    public function edit($id)
    {
        $member = Member::findOrFail($id);
        $entities = Entity::with('departments')->orderBy('type')->orderBy('name')->get();
        $departments = Department::with('entity')->orderBy('name')->get();
        $sections = Section::orderBy('name')->get();
        $jobTitles = JobTitle::orderBy('name')->get();

        // استخراج تاريخ السداد الفعلي لرسوم الانضمام إن وجد
        $actualPayment = Voucher::where('member_id', $member->id)
            ->where('type', 'receipt')
            ->where(function ($q) {
                $q->where('notes', 'like', '%رسوم%انضمام%')
                  ->orWhere('notes', 'like', '%رسم%انضمام%')
                  ->orWhere('notes', 'like', '%مطالبة%');
            })
            ->latest('voucher_date')
            ->first();

        if (! $actualPayment) {
            $claim = MembershipClaim::where('national_id', $member->national_id)->first();
            $claimPayment = $claim ? ClaimPayment::where('claim_id', $claim->id)->latest('payment_date')->first() : null;
            $actualPaymentDate = $claimPayment?->payment_date ? Carbon::parse($claimPayment->payment_date)->format('Y-m-d') : null;
        } else {
            $actualPaymentDate = $actualPayment->voucher_date ? Carbon::parse($actualPayment->voucher_date)->format('Y-m-d') : null;
        }

        return view('members.edit', compact('member', 'entities', 'departments', 'sections', 'jobTitles', 'actualPaymentDate'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'national_id' => ['required', 'digits:14', new ValidNationalId, 'unique:members,national_id,'.$id],
            'name' => 'required|string|max:255',
            'employee_id' => 'nullable|string|max:50',
            'hiring_date' => 'required|date|before_or_equal:today',
            'join_date' => 'required|date|after_or_equal:hiring_date|after_or_equal:1994-06-01',
            'entity_id' => 'nullable|exists:entities,id',
            'department_id' => 'nullable|exists:departments,id',
            'section_id' => 'nullable|exists:sections,id',
            'job_title_id' => 'nullable|exists:job_titles,id',
            'organization' => 'nullable|string|max:150',
            'department' => 'nullable|string|max:150',
            'section' => 'nullable|string|max:150',
            'job_title' => 'nullable|string|max:150',
            'notes' => 'nullable|string|max:1000',
        ], [
            'hiring_date.required' => 'حقل تاريخ التعيين بالجهة إلزامي ولا يمكن تركه فارغاً.',
            'hiring_date.date' => 'تاريخ التعيين غير صالح.',
            'hiring_date.before_or_equal' => 'تاريخ التعيين بالجهة لا يمكن أن يكون تاريخاً مستقبلياً لم يأتِ بعد (يجب ألا يتجاوز تاريخ اليوم).',
            'join_date.required' => 'حقل تاريخ الاشتراك بالصندوق إلزامي ولا يمكن تركه فارغاً.',
            'join_date.date' => 'تاريخ الاشتراك غير صالح.',
            'join_date.after_or_equal' => 'تاريخ الاشتراك بالصندوق لا يمكن أن يسبق تاريخ التعيين بالجهة.',
            'entity_id.exists' => 'جهة العمل المحددة غير موجودة بسجلات الهيكل التنظيمي.',
            'department_id.exists' => 'الإدارة المحددة غير موجودة بسجلات الهيكل التنظيمي.',
            'section_id.exists' => 'القسم المحدد غير موجود بسجلات الهيكل التنظيمي.',
            'job_title_id.exists' => 'المسمى الوظيفي المحدد غير موجود بسجلات الهيكل التنظيمي.',
        ]);

        $nidValidation = NationalIdService::validate($request->national_id);
        if (! $nidValidation['is_valid']) {
            return back()->withInput()->withErrors(['national_id' => $nidValidation['error']]);
        }

        $member = Member::findOrFail($id);
        $nationalData = $nidValidation['data'];
        $birthDate = $nationalData['birth_date'];
        $gender = $nationalData['gender'];
        $retirementDate = $nationalData['retirement_date'];

        // التحقق من تبعية الإدارة لجهة العمل المحددة
        if ($request->filled('entity_id') && $request->filled('department_id')) {
            $deptBelongs = Department::where('id', $request->department_id)
                ->where('entity_id', $request->entity_id)
                ->exists();
            if (!$deptBelongs) {
                return back()->withInput()->withErrors(['department_id' => 'الإدارة المختارة لا تتبع جهة العمل المحددة.']);
            }
        }

        // تدقيق العلاقات الزمنية الصارمة (الميلاد، التعيين، الاشتراك، حظر تواريخ المستقبل)
        if ($birthDate && Carbon::parse($request->hiring_date)->lt(Carbon::parse($birthDate))) {
            return back()->withInput()->withErrors([
                'hiring_date' => "تاريخ التعيين ({$request->hiring_date}) لا يمكن أن يسبق تاريخ ميلاد العضو ({$birthDate}).",
            ]);
        }

        if (Carbon::parse($request->hiring_date)->gt(Carbon::today())) {
            return back()->withInput()->withErrors([
                'hiring_date' => 'تاريخ التعيين بالجهة لا يمكن أن يكون تاريخاً مستقبلياً لم يأتِ بعد (يجب ألا يتجاوز تاريخ اليوم).',
            ]);
        }

        if (Carbon::parse($request->join_date)->lt(Carbon::parse($request->hiring_date))) {
            return back()->withInput()->withErrors([
                'join_date' => "تاريخ الاشتراك بالصندوق ({$request->join_date}) لا يمكن أن يسبق تاريخ التعيين بالجهة ({$request->hiring_date}).",
            ]);
        }

        if ($retirementDate && Carbon::parse($request->join_date)->gte(Carbon::parse($retirementDate))) {
            return back()->withInput()->withErrors([
                'join_date' => "تاريخ الاشتراك بالصندوق ({$request->join_date}) لا يمكن أن يتجاوز تاريخ التقاعد القانوني للعضو ({$retirementDate}).",
            ]);
        }

        if (Carbon::parse($request->join_date)->lt(Carbon::parse('1994-06-01'))) {
            return back()->withInput()->withErrors([
                'join_date' => 'تاريخ الاشتراك بالصندوق لا يمكن أن يسبق تاريخ إنشاء الصندوق بقرار 548 لسنة 1994 (1994/06/01).',
            ]);
        }

        $joinDate = Carbon::parse($request->join_date);
        $isFounder = $joinDate->between(Carbon::parse('1994-06-01'), Carbon::parse('1994-09-01')) ? 1 : 0;

        $entity = $request->entity_id ? Entity::find($request->entity_id) : null;
        $dept = $request->department_id ? Department::find($request->department_id) : null;
        $section = $request->section_id ? Section::find($request->section_id) : null;
        $jobTitle = $request->job_title_id ? JobTitle::find($request->job_title_id) : null;

        if ($dept && $dept->entity_id && !$entity) {
            $entity = $dept->entity;
        }

        // التدقيق الصارم لمنع تضارب الندب والإعارة مع الجهات الداخلية
        $isSecondedRequested = $request->has('is_seconded') && $request->input('is_seconded') != '0';
        if ($isSecondedRequested) {
            if (!$entity || $entity->isInternal()) {
                return back()->withInput()->withErrors([
                    'entity_id' => 'تضارب بيانات لائحـي: لا يمكن تعديل حالة العضو إلى (منتدب / إعارة) وهو مرتبط بجهة عمل داخلية تابعة للهيئة. يجب اختيار جهة عمل خارجية معتمدة (أو إغلاق مفتاح الندب إذا كان الانتقال داخلياً).',
                ]);
            }
        }

        $newIsSeconded = ($entity && $entity->isExternal()) ? 1 : ($isSecondedRequested ? 1 : 0);

        DB::transaction(function () use ($member, $request, $entity, $dept, $section, $jobTitle, $birthDate, $retirementDate, $gender, $isFounder, $newIsSeconded) {
            $oldIsSeconded = (bool) $member->is_seconded;
            $oldEntityId = $member->entity_id;
            $oldDeptId = $member->department_id;

            $member->update([
                'national_id' => $request->national_id,
                'name' => $request->name,
                'employee_id' => $request->employee_id ?? '',
                'hiring_date' => $request->hiring_date,
                'join_date' => $request->join_date,
                'entity_id' => $entity?->id,
                'department_id' => $dept?->id,
                'section_id' => $section?->id,
                'job_title_id' => $jobTitle?->id,
                'organization' => $entity?->name ?? ($request->organization ?: $member->organization),
                'department' => $dept?->name ?? ($request->department ?: $member->department),
                'section' => $section?->name ?? ($request->section ?: $member->section),
                'job_title' => $jobTitle?->name ?? ($request->job_title ?: $member->job_title),
                'is_seconded' => $newIsSeconded,
                'birth_date' => $birthDate,
                'retirement_date' => $retirementDate,
                'gender' => $gender,
                'is_founder' => $isFounder,
                'notes' => $request->notes,
            ]);

            // تحديث سريان أجر الانضمام والمطالبة إذا تم تعديل تاريخ الاشتراك بالصندوق
            if ($member->wasChanged('join_date')) {
                MemberSalary::where('member_id', $member->id)
                    ->where('reason', 'like', '%الانضمام للصندوق%')
                    ->update(['effective_from' => $request->join_date]);

                MembershipClaim::where('national_id', $member->national_id)
                    ->update(['join_date' => $request->join_date]);
            }

            // 1. إذا تحول العضو إلى منتدب/معار لجهة خارجية (أو تغيرت جهته الخارجية)
            if ($newIsSeconded && (!$oldIsSeconded || ($entity && $oldEntityId != $entity->id))) {
                $startDate = $request->secondment_start_date ?: now()->toDateString();
                $rateInfo = $member->getDeductionRateAsOf($startDate, true);

                MemberCareerMovement::create([
                    'member_id' => $member->id,
                    'movement_type' => $request->secondment_type ?: 'secondment',
                    'start_date' => $startDate,
                    'from_entity_id' => $oldEntityId,
                    'from_department_id' => $oldDeptId,
                    'to_entity_id' => $entity->id,
                    'to_department_id' => $dept?->id,
                    'destination_entity' => $entity->name,
                    'contribution_percentage' => $rateInfo['percentage'],
                    'financial_impact_type' => 'full_share',
                    'notes' => $request->secondment_notes ?: 'تسجيل حركة ندب/إعارة لجهة خارجية عبر شاشة تعديل العضو',
                    'created_by' => auth()->id(),
                ]);
            }
            // 2. إذا تم إنهاء الندب/الإعارة وعاد العضو لجهة داخلية
            elseif (!$newIsSeconded && $oldIsSeconded) {
                $endDate = $request->secondment_end_date ?: now()->toDateString();
                $rateInfo = $member->getDeductionRateAsOf($endDate, false);

                // إغلاق أي حركات ندب مفتوحة
                $member->careerMovements()
                    ->whereIn('movement_type', ['secondment', 'deputation'])
                    ->where(function ($q) use ($endDate) {
                        $q->whereNull('end_date')
                            ->orWhere('end_date', '>', $endDate);
                    })
                    ->update(['end_date' => $endDate]);

                MemberCareerMovement::create([
                    'member_id' => $member->id,
                    'movement_type' => 'secondment_end',
                    'start_date' => $endDate,
                    'from_entity_id' => $oldEntityId,
                    'from_department_id' => $oldDeptId,
                    'to_entity_id' => $entity?->id,
                    'to_department_id' => $dept?->id,
                    'destination_entity' => $entity?->name ?? 'الهيئة العامة للطرق والكباري',
                    'contribution_percentage' => $rateInfo['percentage'],
                    'financial_impact_type' => 'normal_member_share',
                    'notes' => 'إنهاء ندب/إعارة والعودة للعمل بالجهة الداخلية عبر شاشة تعديل العضو',
                    'created_by' => auth()->id(),
                ]);
            }
        });

        MemberHistoricalMatrixService::clearMemberCache($member);

        $redirectTo = $request->input('redirect_to');
        if (is_string($redirectTo) && str_starts_with($redirectTo, url('/'))) {
            return redirect($redirectTo)->with('success', 'تم تعديل بيانات العضو وتوثيق حركته الوظيفية بنجاح.');
        }

        return redirect()->route('members.index')->with('success', 'تم تعديل بيانات العضو وتوثيق حركته الوظيفية بنجاح.');
    }

    public function printStatement(Request $request, $id, MemberHistoricalMatrixService $matrixService)
    {
        abort_unless(auth()->user()?->can('members.view'), 403, 'غير مصرح لك بطباعة كشف حساب العضو.');

        $member = Member::findOrFail($id);
        $selectedYear = $request->input('year');
        $viewMode = $request->input('mode', 'all');
        $orientation = $request->input('orientation', 'portrait');
        if (!in_array($orientation, ['portrait', 'landscape'], true)) {
            $orientation = 'portrait';
        }

        $subsQuery = DB::table('monthly_subscriptions')
            ->where('member_id', $id)
            ->leftJoin('subscription_types', 'monthly_subscriptions.subscription_type_id', '=', 'subscription_types.id')
            ->leftJoin('subscription_details', 'monthly_subscriptions.subscription_detail_id', '=', 'subscription_details.id')
            ->select('monthly_subscriptions.*', 'subscription_types.name as type_name', 'subscription_details.name as detail_name');

        if ($selectedYear) {
            $subsQuery->where('monthly_subscriptions.year', $selectedYear);
        }

        $subscriptions = $subsQuery->orderBy('year', 'desc')->orderBy('month', 'desc')->get();
        $uniqueDetails = $subscriptions->pluck('detail_name')->filter()->unique();

        $groupedByYear = [];
        $grandTotals = ['total_amount' => 0, 'paid_amount' => 0, 'unpaid_amount' => 0];
        $itemTotals = [];
        $registeredMonthsMap = [];

        foreach ($subscriptions as $sub) {
            $year = $sub->year;
            $month = $sub->month;
            $detail = $sub->detail_name ?? 'أخرى';
            $registeredMonthsMap[$year][$month] = true;
            if (! isset($groupedByYear[$year])) {
                $groupedByYear[$year] = [];
            }
            if (! isset($groupedByYear[$year][$month])) {
                $groupedByYear[$year][$month] = ['items' => [], 'month_total' => 0, 'is_paid' => true];
            }
            $groupedByYear[$year][$month]['items'][$detail] = $sub->subscription_amount;
            $groupedByYear[$year][$month]['month_total'] += $sub->subscription_amount;
            if (! $sub->is_paid) {
                $groupedByYear[$year][$month]['is_paid'] = false;
                $grandTotals['unpaid_amount'] += $sub->subscription_amount;
            } else {
                $grandTotals['paid_amount'] += $sub->subscription_amount;
            }
            $grandTotals['total_amount'] += $sub->subscription_amount;
            if (! isset($itemTotals[$detail])) {
                $itemTotals[$detail] = 0;
            }
            $itemTotals[$detail] += $sub->subscription_amount;
        }

        $missingMonths = [];
        if (! $selectedYear && $member->join_date) {
            $startDate = Carbon::parse($member->join_date);
            $currentDate = Carbon::now();
            while ($startDate <= $currentDate) {
                $y = $startDate->year;
                $m = $startDate->month;
                if (! isset($registeredMonthsMap[$y][$m])) {
                    $missingMonths[] = ['year' => $y, 'month' => $m];
                }
                $startDate->addMonth();
            }
        }

        $fixedTypeIds = SubscriptionType::where('name', 'like', '%ثابت%')->pluck('id')->all();
        if (empty($fixedTypeIds)) {
            $fixedTypeIds = [2];
        }
        $variableTypeIds = SubscriptionType::where(function ($q) {
            $q->where('name', 'like', '%متغير%')->orWhere('name', 'like', '%حوافز%');
        })->pluck('id')->all();
        if (empty($variableTypeIds)) {
            $variableTypeIds = [1];
        }

        $fixedTotal = (float) $subscriptions->whereIn('subscription_type_id', $fixedTypeIds)->where('is_paid', 1)->sum('subscription_amount');
        $variableTotal = (float) $subscriptions->whereIn('subscription_type_id', $variableTypeIds)->where('is_paid', 1)->sum('subscription_amount');

        $showFullArchive = $request->boolean('full_archive', false);
        $joinYear = $member->join_date ? Carbon::parse($member->join_date)->year : 1994;

        $matrixData = $matrixService->getMemberMatrix($member);

        // قصر جدول الفحص السنوي على سنوات اشتراك العضو الفعلية وأي سنوات سابقة مقيدة بالاشتراكات ما لم يُطلب الأرشيف الكامل
        if (! $showFullArchive && ! empty($matrixData['yearlySummaries'])) {
            $matrixData['yearlySummaries'] = array_filter($matrixData['yearlySummaries'], function ($r) use ($joinYear) {
                return $r['year'] >= $joinYear || ($r['total_amount'] ?? 0) > 0 || ($r['paid_amount'] ?? 0) > 0;
            });
        }

        return view('members.print_statement', array_merge([
            'member' => $member,
            'groupedByYear' => $groupedByYear,
            'uniqueDetails' => $uniqueDetails,
            'grandTotals' => $grandTotals,
            'itemTotals' => $itemTotals,
            'fixedTotal' => $fixedTotal,
            'variableTotal' => $variableTotal,
            'showFullArchive' => $showFullArchive,
            'joinYear' => $joinYear,
            'missingMonths' => $missingMonths,
            'selectedYear' => $selectedYear,
            'viewMode' => $viewMode,
            'orientation' => $orientation,
        ], $matrixData));
    }

        /**
     * تقرير بيان الاشتراكات السنوي التجميعي للعضو (ثابت ومتغير وإجمالي)
     * يبدأ افتراضياً من سنة اشتراك العضو الفعلية لمنع ظهور سنوات ما قبل التعيين كسنوات غير مسددة
     */
    public function annualSubscriptionsReport(Request $request, $id)
    {
        abort_unless(auth()->user()?->can('members.view'), 403, 'غير مصرح لك باستعراض بيان الاشتراكات السنوي.');

        $member = Member::with(['entity', 'departmentRef', 'sectionRef', 'jobTitleRef'])->findOrFail($id);

        $fundProfile = FundProfile::current();
        $fundStartYear = 1994;
        $joinYear = $member->join_date ? Carbon::parse($member->join_date)->year : 1994;

        $fixedTypeIds = SubscriptionType::where('name', 'like', '%ثابت%')->pluck('id')->all();
        if (empty($fixedTypeIds)) {
            $fixedTypeIds = [2];
        }
        $variableTypeIds = SubscriptionType::where(function ($q) {
            $q->where('name', 'like', '%متغير%')->orWhere('name', 'like', '%حوافز%');
        })->pluck('id')->all();
        if (empty($variableTypeIds)) {
            $variableTypeIds = [1];
        }

        // جلب اشتراكات العضو المسددة وغير المسددة مجمعة حسب السنة ونوع الاشتراك
        $subs = DB::table('monthly_subscriptions')
            ->where('member_id', $member->id)
            ->select([
                'year',
                'subscription_type_id',
                'is_paid',
                DB::raw('COUNT(DISTINCT month) as months_count'),
                DB::raw('SUM(subscription_amount) as total_amount'),
            ])
            ->groupBy('year', 'subscription_type_id', 'is_paid')
            ->get();

        $subsByYear = [];
        $unpaidByYear = [];
        $earliestSubYear = null;

        foreach ($subs as $s) {
            $y = (int) $s->year;
            if ($earliestSubYear === null || $y < $earliestSubYear) {
                $earliestSubYear = $y;
            }
            $category = in_array((int) $s->subscription_type_id, $fixedTypeIds, true)
                ? 'fixed'
                : (in_array((int) $s->subscription_type_id, $variableTypeIds, true) ? 'variable' : 'fixed');

            if ((int) $s->is_paid === 1) {
                if (! isset($subsByYear[$y][$category])) {
                    $subsByYear[$y][$category] = ['amount' => 0.0, 'months' => 0];
                }
                $subsByYear[$y][$category]['amount'] += (float) $s->total_amount;
                $subsByYear[$y][$category]['months'] = max($subsByYear[$y][$category]['months'], (int) $s->months_count);
            } else {
                $unpaidByYear[$y] = ($unpaidByYear[$y] ?? 0.0) + (float) $s->total_amount;
            }
        }

        // جلب إجازات العضو بدون مرتب وملاحظاتها
        $leaves = DB::table('member_unpaid_leaves')
            ->where('member_id', $member->id)
            ->get();

        $leavesByYear = [];
        foreach ($leaves as $l) {
            if (! $l->start_date || ! $l->end_date) {
                continue;
            }
            $startY = Carbon::parse($l->start_date)->year;
            $endY = Carbon::parse($l->end_date)->year;
            for ($y = $startY; $y <= $endY; $y++) {
                $leavesByYear[$y][] = 'إجازة '.($l->leave_type ?? 'بدون مرتب');
            }
        }

        // جلب الحركات الوظيفية والانتدابات
        $movements = DB::table('member_career_movements')
            ->where('member_id', $member->id)
            ->get();

        $movementsByYear = [];
        foreach ($movements as $mv) {
            if (! $mv->start_date) {
                continue;
            }
            $mYear = Carbon::parse($mv->start_date)->year;
            $movementsByYear[$mYear][] = ($mv->movement_type === 'secondment' ? 'إعارة' : 'انتداب').' إلى '.($mv->destination_entity ?? 'جهة خارجية');
        }

        $showFullArchive = $request->boolean('full_archive', false);
        $currentYear = (int) date('Y');
        $loopStart = $showFullArchive
            ? min($fundStartYear, $earliestSubYear ?? $fundStartYear)
            : min($joinYear, $earliestSubYear ?? $joinYear);
        $loopStart = max(1994, min($loopStart, $currentYear));

        $yearsData = [];
        $totalFixed = 0.0;
        $totalVariable = 0.0;
        $totalGrand = 0.0;
        $totalUnpaid = 0.0;
        $activePaidYearsCount = 0;

        for ($y = $loopStart; $y <= $currentYear; $y++) {
            $hasRecordedHistory = isset($subsByYear[$y]) || isset($unpaidByYear[$y]) || isset($leavesByYear[$y]) || isset($movementsByYear[$y]);
            if (! $showFullArchive && $y < $joinYear && ! $hasRecordedHistory) {
                continue;
            }

            $fixedAmount = $subsByYear[$y]['fixed']['amount'] ?? 0.0;
            $varAmount = $subsByYear[$y]['variable']['amount'] ?? 0.0;
            $yearTotal = $fixedAmount + $varAmount;
            $yearUnpaid = (float) ($unpaidByYear[$y] ?? 0.0);
            $totalUnpaid += $yearUnpaid;

            $notes = [];
            if (isset($leavesByYear[$y])) {
                $notes[] = implode(', ', array_unique($leavesByYear[$y]));
            }
            if (isset($movementsByYear[$y])) {
                $notes[] = implode(', ', array_unique($movementsByYear[$y]));
            }

            if ($yearTotal > 0) {
                $activePaidYearsCount++;
                $totalFixed += $fixedAmount;
                $totalVariable += $varAmount;
                $totalGrand += $yearTotal;

                $fixedMonths = $subsByYear[$y]['fixed']['months'] ?? 0;
                if ($fixedMonths > 0 && $fixedMonths < 12 && empty($notes)) {
                    $notes[] = "سداد {$fixedMonths} شهور";
                }
            }

            if ($yearUnpaid > 0) {
                $notes[] = 'مقيد غير مسدد: '.number_format($yearUnpaid, 2).' ج.م';
            }

            if ($yearTotal == 0 && $yearUnpaid == 0) {
                if ($y < $joinYear) {
                    $notes[] = 'فترة سابقة لتاريخ الاشتراك';
                } else {
                    $notes[] = 'لم يرد سداد / منقطع';
                }
            }

            $yearsData[] = [
                'year' => $y,
                'fixed_amount' => $fixedAmount,
                'variable_amount' => $varAmount,
                'total_amount' => $yearTotal,
                'unpaid_amount' => $yearUnpaid,
                'notes' => implode(' | ', $notes),
            ];
        }

        $displayStartYear = ! empty($yearsData) ? $yearsData[0]['year'] : max($fundStartYear, $joinYear);

        $summary = [
            'total_years' => $activePaidYearsCount,
            'total_fixed' => $totalFixed,
            'total_variable' => $totalVariable,
            'total_grand' => $totalGrand,
            'total_unpaid' => $totalUnpaid,
        ];

        // استرجاع التوقيعات الرسمية المعتمدة
        $signatures = ReportSignature::getSignaturesFor(ReportSignature::DEPARTMENT_SUBSCRIPTIONS);

        return view('members.reports.annual_subscriptions', compact(
            'member',
            'yearsData',
            'summary',
            'signatures',
            'fundProfile',
            'showFullArchive',
            'joinYear',
            'displayStartYear'
        ));
    }

    /**
     * خطاب إنذار ومطالبة رسمية بانقطاع العضو عن سداد الاشتراكات لمدة شهرين
     * استناداً لأحكام المادة (8) والمادة (10) من لائحة النظام الأساسي للصندوق
     */
    public function defaultNoticeLetter(Request $request, $id)
    {
        abort_unless(auth()->user()?->can('members.view'), 403, 'غير مصرح لك باستعراض خطاب الإنذار.');

        $member = Member::with(['entity', 'departmentRef'])->findOrFail($id);

        // جلب الشهور غير المسددة
        $unpaidSubs = DB::table('monthly_subscriptions')
            ->where('member_id', $member->id)
            ->where('is_paid', 0)
            ->orderBy('year', 'asc')
            ->orderBy('month', 'asc')
            ->get();

        // جلب الإجازات غير المسددة
        $unpaidLeaves = DB::table('member_unpaid_leaves')
            ->where('member_id', $member->id)
            ->where('payment_status', '!=', 'paid')
            ->get();

        $unpaidPeriods = [];
        $totalDue = 0.0;

        foreach ($unpaidSubs as $sub) {
            $typeName = ($sub->subscription_type_id == 2) ? 'اشتراك ثابت' : 'اشتراك متغير';
            $unpaidPeriods[] = [
                'period' => sprintf("%02d / %d", $sub->month, $sub->year),
                'type' => $typeName,
                'basic_salary' => (float) $sub->basic_salary,
                'amount' => (float) $sub->subscription_amount,
                'notes' => $sub->notes ?: 'اشتراك شهري مستحق',
            ];
            $totalDue += (float) $sub->subscription_amount;
        }

        foreach ($unpaidLeaves as $leave) {
            $rem = (float) $leave->remaining_amount;
            if ($rem > 0) {
                $unpaidPeriods[] = [
                    'period' => Carbon::parse($leave->start_date)->format('Y/m') . ' إلى ' . Carbon::parse($leave->end_date)->format('Y/m'),
                    'type' => 'إجازة بدون مرتب (' . ($leave->leave_type ?? 'أخرى') . ')',
                    'basic_salary' => 0,
                    'amount' => $rem,
                    'notes' => 'مستحقات اشتراكات عن مدة الإجازة',
                ];
                $totalDue += $rem;
            }
        }

        $noticeData = [
            'letter_number' => 'إنذار / ' . date('Y') . ' / ' . str_pad($member->id, 5, '0', STR_PAD_LEFT),
            'letter_date' => Carbon::today()->format('Y/m/d'),
            'deadline_date' => Carbon::today()->addDays(15)->format('Y/m/d'),
            'unpaid_count' => count($unpaidPeriods),
            'has_default' => count($unpaidPeriods) >= 2,
            'unpaid_periods' => $unpaidPeriods,
            'total_due' => $totalDue,
            'bank_name' => 'البنك الأهلي المصري - فرع العاصمة',
            'bank_account' => '0093070621919400019',
        ];

        $fundProfile = FundProfile::current();
        $signatures = ReportSignature::getSignaturesFor(ReportSignature::DEPARTMENT_SUBSCRIPTIONS);

        return view('members.reports.default_notice_letter', compact('member', 'noticeData', 'fundProfile', 'signatures'));
    }

    public function searchAjax(Request $request)
    {
        abort_unless(
            auth()->user()?->can('members.view') ||
            auth()->user()?->can('benefits.view') ||
            auth()->user()?->can('benefits.create') ||
            auth()->user()?->can('loans.view') ||
            auth()->user()?->can('loans.create') ||
            auth()->user()?->hasRole('super_admin'),
            403,
            'غير مصرح لك بالبحث في سجل الأعضاء.'
        );

        $search = $request->get('q');
        $members = Member::select('id', 'name', 'national_id', 'code')
            ->when($search, function ($query, $search) {
                return $query->where('national_id', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%");
            })->limit(30)->get();
        $formattedMembers = $members->map(function ($member) {
            $nationalId = $member->national_id ? " [رقم قومي: {$member->national_id}]" : '';
            $code = $member->code ? " - كود: {$member->code}" : '';

            return [
                'id' => $member->id,
                'text' => $member->name.$code.$nationalId,
                'name' => $member->name,
                'national_id' => $member->national_id,
            ];
        });

        return response()->json($formattedMembers);
    }

    public function storeClaim(Request $request)
    {
        $request->validate([
            'national_id' => ['required', 'digits:14', new ValidNationalId],
            'basic_salary' => 'required|numeric|min:1',
            'name' => 'nullable|string|max:255',
            'employee_id' => 'nullable|string|max:50',
            'organization' => 'nullable|string|max:100',
            'department' => 'nullable|string|max:100',
            'section' => 'nullable|string|max:100',
            'job_title' => 'nullable|string|max:100',
            'hiring_date' => 'nullable|date|before_or_equal:today',
            'join_date' => 'nullable|date',
            'notes' => 'nullable|string|max:1000',
        ]);

        if ($request->filled('hiring_date') && Carbon::parse($request->hiring_date)->gt(Carbon::today())) {
            return response()->json([
                'error' => 'تاريخ التعيين بالجهة لا يمكن أن يكون تاريخاً مستقبلياً لم يأتِ بعد.'
            ], 422);
        }

        $nidData = NationalIdService::extract((string) $request->national_id);
        if ($nidData && !empty($nidData['retirement_date'])) {
            if ($request->filled('join_date') && Carbon::parse($request->join_date)->gte(Carbon::parse($nidData['retirement_date']))) {
                return response()->json([
                    'error' => "تاريخ الاشتراك بالصندوق ({$request->join_date}) لا يمكن أن يتجاوز تاريخ التقاعد القانوني للعضو ({$nidData['retirement_date']})."
                ], 422);
            }
        }

        if ($request->filled('hiring_date') && $request->filled('join_date')) {
            if (Carbon::parse($request->join_date)->lt(Carbon::parse($request->hiring_date))) {
                return response()->json([
                    'error' => 'تاريخ الاشتراك بالصندوق لا يمكن أن يسبق تاريخ التعيين بالجهة.'
                ], 422);
            }
        }

        // 1. التحقق من عدم وجود عضوية نشطة مسجلة مسبقاً بنفس الرقم القومي
        $existingMember = Member::where('national_id', $request->national_id)->first();
        if ($existingMember) {
            return response()->json([
                'error' => "هذا الرقم القومي مسجل بالفعل كعضو دائم في الصندوق (الاسم: {$existingMember->name} - رقم العضوية: {$existingMember->id})، ولا يمكن إنشاء مطالبة انضمام جديدة له."
            ], 422);
        }

        // 2. التحقق من عدم وجود مطالبة انضمام سارية ومعلقة بالفعل بنفس الرقم القومي (منع تكرار إصدار المطالبات)
        $existingClaim = MembershipClaim::where('national_id', $request->national_id)
            ->where('status', 'pending')
            ->first();
        if ($existingClaim) {
            return response()->json([
                'error' => "توجد مطالبة انضمام سارية ومعلقة بالفعل لهذا الرقم القومي برقم ({$existingClaim->claim_number}) ومبلغ (" . number_format($existingClaim->total_fee, 2) . " ج.م) بانتظار السداد، ولا يجوز تكرار إنشاء المطالبة.",
                'claim_id' => $existingClaim->id,
                'claim_number' => $existingClaim->claim_number,
                'total_fee' => $existingClaim->total_fee,
            ], 422);
        }

        $feeData = $this->computeJoiningFee(
            $request->national_id,
            $request->join_date,
            (float) $request->basic_salary
        );

        $claimNumber = app(\App\Services\SequenceService::class)->nextSequence('membership_claims', 'CLM-', (int) date('Y'), 4);

        $claim = MembershipClaim::create([
            'claim_number' => $claimNumber,
            'national_id' => $request->national_id,
            'name' => $request->name ?: 'بدون اسم',
            'employee_id' => $request->employee_id,
            'organization' => $request->organization,
            'department' => $request->department,
            'section' => $request->section,
            'job_title' => $request->job_title,
            'is_seconded' => $request->is_seconded ? 1 : 0,
            'hiring_date' => $request->hiring_date,
            'join_date' => $request->join_date,
            'note_date' => $request->note_date,
            'notes' => $request->notes,
            'basic_salary' => (float) $request->basic_salary,

            'birth_date' => $feeData['birth_date'],
            'retirement_date' => $feeData['retirement_date'],
            'age_years' => $feeData['age_years'],
            'remaining_years' => $feeData['remaining_years'],
            'is_founder' => $feeData['is_founder'] ? 1 : 0,
            'fixed_fee_months' => $feeData['fixed_fee_months'],
            'multiplier' => $feeData['multiplier'],
            'base_fee' => $feeData['base_fee'],
            'variable_fee' => $feeData['variable_fee'],
            'total_fee' => $feeData['total_fee'],

            'status' => 'pending',
            'created_by' => auth()->id(),
        ]);

        return response()->json([
            'success' => true,
            'claim_id' => $claim->id,
            'claim_number' => $claim->claim_number,
            'total_fee' => $claim->total_fee,
        ]);
    }

    public function printClaim($id)
    {
        $claim = MembershipClaim::with(['creator', 'payments'])->findOrFail($id);
        $settings = Setting::pluck('value', 'key')->all();
        $signatures = ReportSignature::getSignaturesFor(ReportSignature::DEPARTMENT_SUBSCRIPTIONS);

        $feeDetails = null;
        if ($claim->birth_date && $claim->join_date && $claim->basic_salary) {
            $feeService = app(\App\Services\MembershipFeeService::class);
            $feeDetails = $feeService->calculateJoiningFee(
                $claim->birth_date,
                $claim->join_date,
                (float) $claim->basic_salary
            );
        }

        return view('members.claim_print', compact('claim', 'settings', 'signatures', 'feeDetails'));
    }

    public function cancelClaim($id)
    {
        $claim = MembershipClaim::findOrFail($id);

        if ($claim->status !== 'pending') {
            return back()->with('error', 'لا يمكن إلغاء مطالبة غير معلقة أو تم إغلاقها مسبقاً.');
        }

        if ($claim->payments()->count() > 0 || (float) $claim->paid_amount > 0) {
            return back()->with('error', 'عفواً، لا يمكن إلغاء هذه المطالبة لوجود دفعات مسجلة عليها بالخزينة.');
        }

        $claimNumber = $claim->claim_number;
        $claim->update(['status' => 'cancelled']);

        return back()->with('success', "تم إلغاء المطالبة ({$claimNumber}) بنجاح.");
    }

    public function pendingClaims(Request $request)
    {
        $query = MembershipClaim::with('payments')->where('status', 'pending');

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('claim_number', 'like', "%{$search}%")
                    ->orWhere('national_id', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('employee_id', 'like', "%{$search}%");
            });
        }

        $claims = $query->latest()->paginate(15);

        return view('members.pending_claims', compact('claims'));
    }

    public function addPayment(Request $request, $id, AccountingService $accountingService)
    {
        $request->validate([
            'amount' => 'required|numeric|min:1|decimal:0,2',
            'payment_date' => 'required|date',
            'receipt_number' => 'nullable|string|max:100',
            'bank_name' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:500',
        ]);

        return DB::transaction(function () use ($request, $id, $accountingService) {
            $claim = MembershipClaim::lockForUpdate()->findOrFail($id);

            if ($claim->status !== 'pending') {
                return back()->with('error', 'هذه المطالبة تم إغلاقها مسبقاً.');
            }

            $isAlreadyMember = Member::where('national_id', $claim->national_id)->exists();
            if ($isAlreadyMember) {
                return back()->with('error', 'عفواً، لا يمكن تسجيل سداد رسوم انضمام، لأن هذا الرقم القومي مسجل بالفعل كعضو دائم في النظام.');
            }

            // إعادة احتساب الرسوم خادمياً لمنع التلاعب بالمطالبات أو تحويل العضوية دون سداد الرسوم الكاملة (VAL-03)
            $serverFeeData = $this->computeJoiningFee(
                $claim->national_id,
                $claim->join_date,
                (float) $claim->basic_salary
            );
            $requiredTotalFee = max((float) $claim->total_fee, (float) $serverFeeData['total_fee']);
            if ((float) $claim->total_fee < $requiredTotalFee) {
                $claim->total_fee = $requiredTotalFee;
                $claim->save();
            }

            $payment = ClaimPayment::create([
                'claim_id' => $claim->id,
                'amount' => $request->amount,
                'payment_date' => $request->payment_date,
                'receipt_number' => $request->receipt_number,
                'bank_name' => $request->bank_name,
                'notes' => $request->notes,
                'created_by' => auth()->id(),
            ]);

            $bankAccount = fund_account('default_bank', '1101');
            $subscriptionAccount = fund_account('subscriptions_revenue', '4101');

            $entry = $accountingService->createJournalEntry(
                date: $request->payment_date,
                description: 'تحصيل دفعة رسوم انضمام: '.$claim->name.' (مطالبة: '.$claim->claim_number.')',
                lines: [
                    [
                        'account_id' => $bankAccount->id,
                        'debit' => $request->amount,
                        'credit' => 0,
                        'memo' => 'تحصيل نقدي بالخزينة لرسوم الانضمام',
                    ],
                    [
                        'account_id' => $subscriptionAccount->id,
                        'debit' => 0,
                        'credit' => $request->amount,
                        'memo' => 'إثبات إيرادات رسوم الانضمام للصندوق',
                    ],
                ],
                referenceType: 'App\Models\ClaimPayment',
                referenceId: $payment->id
            );

            // CONC-05 / CONC-13: توليد رقم سند فريد ومقفل تشاؤمياً عبر SequenceService
            $voucherNumber = app(SequenceService::class)->nextVoucherNumber('receipt', $request->payment_date);

            // CONC-05: اشتقاق مدفوعات المطالبة دائماً من مجموع جدول claim_payments لمنع فقدان الزيادات المتزامنة
            $totalPaidSoFar = (float) ClaimPayment::where('claim_id', $claim->id)->sum('amount');
            $claim->paid_amount = $totalPaidSoFar;
            $claim->save();

            $isFullyPaid = $claim->paid_amount >= $requiredTotalFee;

            $voucher = Voucher::create([
                'voucher_number' => $voucherNumber,
                'type' => 'receipt',
                'amount' => $request->amount,
                'member_id' => null,
                'payment_method' => 'cash',
                'voucher_date' => $request->payment_date,
                'journal_entry_id' => $entry->id,
                'notes' => 'سداد '.($isFullyPaid ? 'كلي' : 'جزئي').' لرسوم انضمام (مطالبة '.$claim->claim_number.') - دفعة #'.$payment->id,
            ]);

            if ($isFullyPaid) {
                $syncJoinDate = $request->has('sync_join_date') ? $request->boolean('sync_join_date') : true;
                $finalJoinDate = $syncJoinDate ? $request->payment_date : ($claim->join_date ?: $request->payment_date);
                $nationalData = $this->extractDataFromNationalId($claim->national_id);

                $member = Member::create([
                    'national_id' => $claim->national_id,
                    'name' => $claim->name,
                    'employee_id' => $claim->employee_id,
                    'organization' => $claim->organization,
                    'department' => $claim->department,
                    'section' => $claim->section,
                    'job_title' => $claim->job_title,
                    'is_seconded' => $claim->is_seconded,
                    'hiring_date' => $claim->hiring_date,
                    'join_date' => $finalJoinDate,
                    'note_date' => $claim->note_date,
                    'notes' => $claim->notes,
                    'basic_salary' => $claim->basic_salary,
                    'birth_date' => $claim->birth_date,
                    'retirement_date' => $claim->retirement_date,
                    'is_founder' => $claim->is_founder,
                    'gender' => $nationalData['gender'],
                ]);

                MemberSalary::create([
                    'member_id' => $member->id,
                    'basic_salary' => $member->basic_salary,
                    'effective_from' => $finalJoinDate,
                    'reason' => 'أجر الانضمام للصندوق (تم السداد بالكامل)',
                ]);

                // ربط كافة سندات القبض الخاصة بدفعات هذه المطالبة بالعضو المعتمد
                Voucher::where('notes', 'like', "%مطالبة {$claim->claim_number}%")
                    ->orWhere('id', $voucher->id)
                    ->update(['member_id' => $member->id]);

                // G2A-02: تأسيس قيد اشتراك للشهر الأول من الانضمام وتفعيل اشتراك العضو لمنع وجود فجوات غير موثقة
                $joinCarbon = Carbon::parse($finalJoinDate);
                $joinYear = (int) $joinCarbon->format('Y');
                $joinMonth = (int) $joinCarbon->format('n');

                $defaultDetail = \App\Models\SubscriptionDetail::first();
                if ($defaultDetail) {
                    \App\Models\MonthlySubscription::firstOrCreate(
                        [
                            'member_id' => $member->id,
                            'year' => $joinYear,
                            'month' => $joinMonth,
                            'subscription_detail_id' => $defaultDetail->id,
                        ],
                        [
                            'subscription_type_id' => $defaultDetail->subscription_type_id,
                            'basic_salary' => $member->basic_salary,
                            'deduction_percentage' => $member->deduction_percentage ?? 10.0,
                            'subscription_amount' => round((float) $member->basic_salary * (($member->deduction_percentage ?? 10.0) / 100), 2),
                            'deduction_date' => $finalJoinDate,
                            'is_paid' => false,
                            'notes' => 'اشتراك تأسيسي أول بعد اكتمال سداد رسوم الانضمام (مطالبة '.$claim->claim_number.')',
                        ]
                    );
                }

                \App\Models\MemberSubscriptionEnrollment::firstOrCreate(
                    ['member_id' => $member->id],
                    [
                        'start_date' => $finalJoinDate,
                        'first_payment_date' => $finalJoinDate,
                        'salary_at_enrollment' => $member->basic_salary,
                        'salary_share_percentage' => 50,
                        'age_rate_percentage' => $member->deduction_percentage ?? 10.0,
                        'initial_claim_amount' => $claim->paid_amount,
                        'status' => 'active',
                        'notes' => 'تسجيل اشتراك آلي بعد اكتمال سداد رسوم الانضمام (مطالبة '.$claim->claim_number.')',
                    ]
                );

                $claim->update(['status' => 'completed']);

                $msg = "اكتمل السداد بنجاح! تم اعتماد العضو وتأسيس اشتراكه وإصدار سند قبض ورقم قيد يومية (#{$entry->id}).";
            } else {
                $remaining = $requiredTotalFee - $claim->paid_amount;
                $msg = "تم تسجيل الدفعة وإصدار قيد (#{$entry->id}). المتبقي لاعتماد العضو: {$remaining} ج.م";
            }

            return back()->with('success', $msg);
        });
    }

    public function payMemberJoiningFee(Request $request, $id, AccountingService $accountingService)
    {
        $request->validate([
            'amount' => 'required|numeric|min:1',
            'payment_date' => 'required|date|before_or_equal:today',
            'receipt_number' => 'nullable|string|max:100',
            'bank_name' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:500',
        ], [
            'amount.required' => 'المبلغ المسدد إلزامي.',
            'payment_date.required' => 'تاريخ السداد إلزامي.',
            'payment_date.before_or_equal' => 'تاريخ السداد لا يمكن أن يكون تاريخاً مستقبلياً.',
        ]);

        return DB::transaction(function () use ($request, $id, $accountingService) {
            $member = Member::lockForUpdate()->findOrFail($id);

            $feeData = $this->computeJoiningFee(
                $member->national_id,
                $member->join_date ? $member->join_date->format('Y-m-d') : now()->toDateString(),
                (float) ($member->basic_salary ?: $member->activeSalaryAsOf(now()))
            );

            $claim = MembershipClaim::where('national_id', $member->national_id)->first();
            if (!$claim) {
                $claimNumber = app(SequenceService::class)->nextSequence('membership_claims', 'CLM-', (int) date('Y'), 4);
                $claim = MembershipClaim::create([
                    'claim_number' => $claimNumber,
                    'national_id' => $member->national_id,
                    'name' => $member->name,
                    'employee_id' => $member->employee_id,
                    'organization' => $member->organization,
                    'department' => $member->department,
                    'section' => $member->section,
                    'job_title' => $member->job_title,
                    'is_seconded' => $member->is_seconded,
                    'hiring_date' => $member->hiring_date,
                    'join_date' => $member->join_date,
                    'basic_salary' => $member->basic_salary ?: $member->activeSalaryAsOf(now()),
                    'birth_date' => $member->birth_date,
                    'retirement_date' => $member->retirement_date,
                    'age_years' => $feeData['age_years'],
                    'remaining_years' => $feeData['remaining_years'],
                    'is_founder' => $member->is_founder,
                    'fixed_fee_months' => $feeData['fixed_fee_months'],
                    'multiplier' => $feeData['multiplier'],
                    'base_fee' => $feeData['base_fee'],
                    'variable_fee' => $feeData['variable_fee'],
                    'total_fee' => $feeData['total_fee'],
                    'paid_amount' => 0,
                    'status' => 'pending',
                    'created_by' => auth()->id(),
                ]);
            }

            $payment = ClaimPayment::create([
                'claim_id' => $claim->id,
                'amount' => $request->amount,
                'payment_date' => $request->payment_date,
                'receipt_number' => $request->receipt_number ?: 'REC-'.time(),
                'bank_name' => $request->bank_name ?: 'الخزينة الرئيسية',
                'notes' => $request->notes ?: 'سداد رسوم اشتراك لأول مرة (رسم انضمام)',
                'created_by' => auth()->id(),
            ]);

            $bankAccount = fund_account('default_bank', '1101');
            $subscriptionAccount = fund_account('subscriptions_revenue', '4101');

            $entry = $accountingService->createJournalEntry(
                date: $request->payment_date,
                description: 'تحصيل رسوم انضمام للعضو: '.$member->name.' (مطالبة: '.$claim->claim_number.')',
                lines: [
                    [
                        'account_id' => $bankAccount->id,
                        'debit' => $request->amount,
                        'credit' => 0,
                        'memo' => 'تحصيل نقدي بالخزينة لرسوم الانضمام (المادتان 6 و 8)',
                    ],
                    [
                        'account_id' => $subscriptionAccount->id,
                        'debit' => 0,
                        'credit' => $request->amount,
                        'memo' => 'إثبات إيرادات رسوم الانضمام للصندوق',
                    ],
                ],
                referenceType: 'App\Models\ClaimPayment',
                referenceId: $payment->id
            );

            $voucherNumber = app(SequenceService::class)->nextVoucherNumber('receipt', $request->payment_date);

            $totalPaidSoFar = (float) ClaimPayment::where('claim_id', $claim->id)->sum('amount');
            $claim->paid_amount = $totalPaidSoFar;
            $isFullyPaid = $claim->paid_amount >= (float) $claim->total_fee;
            if ($isFullyPaid) {
                $claim->status = 'completed';
            }
            $claim->save();

            Voucher::create([
                'voucher_number' => $voucherNumber,
                'type' => 'receipt',
                'amount' => $request->amount,
                'member_id' => $member->id,
                'payment_method' => 'cash',
                'voucher_date' => $request->payment_date,
                'journal_entry_id' => $entry->id,
                'notes' => 'سداد رسوم انضمام للعضو '.$member->name.' (مطالبة '.$claim->claim_number.') - دفعة #'.$payment->id,
            ]);

            // تعديل تاريخ الانضمام بالصندوق وسريان الراتب الافتتاحي ليطابق تاريخ السداد الفعلي عند الطلب
            $syncJoinDate = $request->has('sync_join_date') ? $request->boolean('sync_join_date') : true;
            if ($syncJoinDate) {
                $actualPaymentDate = $request->payment_date;
                $member->join_date = $actualPaymentDate;
                $member->save();

                MemberSalary::where('member_id', $member->id)
                    ->where('reason', 'like', '%الانضمام للصندوق%')
                    ->update(['effective_from' => $actualPaymentDate]);

                $claim->join_date = $actualPaymentDate;
                $claim->save();
            }

            $successMsg = 'تم تسجيل سداد رسوم الانضمام بنجاح وإصدار سند القبض ('.$voucherNumber.') والقيد المحاسبي بالدفتر الأستاذ.';
            if ($syncJoinDate) {
                $successMsg .= ' وتم تعديل تاريخ الانضمام بالصندوق ليطابق تاريخ السداد الفعلي ('.$request->payment_date.').';
            }

            return back()->with('success', $successMsg);
        });
    }

    public function getSettlement($id)
    {
        abort_unless(auth()->user()?->can('members.view'), 403, 'غير مصرح لك بالاطلاع على تسوية العضو.');

        return redirect()->route('benefits.calculate', ['member_id' => $id]);
    }

    public function destroy($id)
    {
        try {
            $member = Member::findOrFail($id);
            $member->delete();

            return redirect()->route('members.index')->with('success', 'تم حذف العضو وكل ما يتعلق به بنجاح.');

        } catch (QueryException $e) {
            return back()->with('error', 'عفواً، لا يمكن حذف هذا العضو لوجود حركات مالية أو اشتراكات مرتبطة به في النظام.');
        } catch (\Exception $e) {
            return back()->with('error', 'حدث خطأ أثناء الحذف: '.$e->getMessage());
        }
    }
}
