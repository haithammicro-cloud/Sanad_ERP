<?php

namespace App\Http\Controllers;

use App\Http\Requests\ActuarialStudyRequest;
use App\Models\Account;
use App\Models\ActuarialStudy;
use App\Models\AuditLog;
use App\Models\BenefitClaim;
use App\Models\BenefitType;
use App\Models\BylawVersion;
use App\Models\ContributionRate;
use App\Models\DisbursementLetterTemplate;
use App\Models\ExitAgePercentage;
use App\Models\FinancialSettingArchive;
use App\Models\MembershipFee;
use App\Models\SecondmentRate;
use App\Models\Setting;
use App\Models\SystemTerminology;
use App\Services\FundConfigService;
use App\Services\MonthlyRegulatoryReportService;
use App\Services\SystemTerminologyService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

class SettingController extends Controller
{
    public function index()
    {
        // توجيه تبويب التوقيعات القديم تلقائياً إلى القسم المستقل الموحد
        if (request('tab') === 'signers') {
            return redirect()->route('settings.signatures.index');
        }

        $settings = Setting::pluck('value', 'key')->all();
        $secondmentRates = SecondmentRate::all();
        $exitAgePercentages = ExitAgePercentage::orderBy('exit_age', 'asc')->get();
        $exitPercentages = $exitAgePercentages;
        $contributionRates = ContributionRate::orderBy('age_from', 'asc')->get();
        $benefitTypes = BenefitType::orderBy('effective_from', 'desc')->get();
        $membershipFees = MembershipFee::orderBy('age', 'asc')->get();

        // جلب قائمة الدراسات واللوائح الاكتوارية الـ 14
        $actuarialStudies = ActuarialStudy::orderBy('study_number', 'asc')->get();

        // جلب قائمة الأجور المؤرشفة لربطها كأجر مرجعي
        $salaryArchives = DB::table('salary_updates')->orderBy('effective_date', 'desc')->get();

        // جلب أرشيف الثوابت العامة مرتبة تنازلياً
        $globalArchives = FinancialSettingArchive::orderBy('effective_date', 'desc')->get();

        // تحديد الإصدار النشط (أحدث إصدار تاريخ سريانه أصغر من أو يساوي اليوم)
        $activeArchiveId = null;
        $activeGlobalSettings = null;
        $today = now()->startOfDay();

        foreach ($globalArchives as $archive) {
            if ($archive->effective_date <= $today) {
                $activeArchiveId = $archive->id;
                $activeGlobalSettings = $archive;
                break;
            }
        }

        // جلب ملف وهوية الصندوق وقواعده اللائحية والخريطة المحاسبية (SG-07: توحيد مصدر الافتراضيات القانونية)
        $fundConfigService = app(FundConfigService::class);
        $profile = $fundConfigService->profile();
        $activeBylawVersion = $fundConfigService->versionAsOf(now()) ?? BylawVersion::orderBy('version_no', 'desc')->first();
        // SG-07: إذا كان الصندوق مهيأ لائحياً نستخدم قواعده المعتمدة، وإذا كان جديداً تظل القواعد فارغة ليدخلها بنفسه دون فرض أي قيم افتراضية
        $rules = array_merge([], $profile->bylaw_rules ?? [], $activeBylawVersion?->values ?? []);
        $mappings = $profile->account_mappings ?? [];
        $signers = $profile->signers ?? [];
        $accounts = Account::where('is_active', true)->orderBy('code')->get();
        $totalStudiesCount = $actuarialStudies->count();

        $activeStudy = ActuarialStudy::current();

        // T-30: استرجاع النسخة اللائحية النشطة وسجل الإصدارات والتسويات التاريخية المرتبطة بها
        $allBylawVersions = BylawVersion::with(['creator'])->orderByDesc('version_no')->get();
        $claimsOnOldVersionsCount = BenefitClaim::whereNotNull('bylaw_version_id')
            ->when($activeBylawVersion, fn ($q) => $q->where('bylaw_version_id', '!=', $activeBylawVersion->id))
            ->count();

        // قاموس مصطلحات ومسميات النظام (SET-TERM)
        $terminologies = SystemTerminology::orderBy('category')->orderBy('id')->get();

        // قوالب ديباجات ومقدمات خطابات الصرف + يوم الموعد النهائي للتقارير الرقابية الشهرية
        $disbursementLetterTemplates = DisbursementLetterTemplate::getActiveOrdered();
        $regulatoryDeadlineDay = app(MonthlyRegulatoryReportService::class)->getDeadlineDay();

        return view('settings.index', compact(
            'settings', 'contributionRates', 'exitPercentages', 'secondmentRates',
            'exitAgePercentages', 'benefitTypes', 'membershipFees', 'salaryArchives',
            'globalArchives', 'activeArchiveId', 'activeGlobalSettings', 'actuarialStudies',
            'profile', 'rules', 'mappings', 'signers', 'accounts', 'totalStudiesCount',
            'activeStudy', 'activeBylawVersion', 'allBylawVersions', 'claimsOnOldVersionsCount',
            'terminologies', 'disbursementLetterTemplates', 'regulatoryDeadlineDay'
        ));
    }

    // دالة تحديث الإعدادات المفردة (للاشتراكات والأجر المرجعي) - T-06 تقييد المفاتيح بقائمة بيضاء
    public function update(Request $request)
    {
        $allowedKeys = [
            'new_member_fixed_fee_months',
            'base_salary_date',
            'membership_fee_interpolate_months',
        ];

        $request->validate([
            'settings' => 'required|array',
            'settings.new_member_fixed_fee_months' => 'sometimes|nullable|numeric|min:0|max:120',
            'settings.base_salary_date' => 'sometimes|nullable|date',
            'settings.membership_fee_interpolate_months' => 'sometimes|nullable',
        ]);

        $settingsData = $request->input('settings', []);
        if ($request->has('has_membership_fee_settings')) {
            $settingsData['membership_fee_interpolate_months'] = $request->has('settings.membership_fee_interpolate_months') ? '1' : '0';
        }

        $submittedKeys = array_keys($settingsData);
        $unauthorizedKeys = array_diff($submittedKeys, $allowedKeys);

        if (! empty($unauthorizedKeys)) {
            return back()->withErrors([
                'settings' => 'يحتوي الطلب على مفاتيح إعدادات غير مصرح بتعديلها: '.implode(', ', $unauthorizedKeys),
            ]);
        }

        $displayNames = [
            'new_member_fixed_fee_months' => 'الرسم الثابت للانضمام (بالشهور)',
            'base_salary_date' => 'تاريخ الأجر المرجعي (الدراسة الاكتوارية)',
            'membership_fee_interpolate_months' => 'احتساب أثر كسور الشهور بنسبة وتناسب في رسوم الانضمام (الاستيفاء الخطي)',
        ];

        $types = [
            'new_member_fixed_fee_months' => 'decimal',
            'base_salary_date' => 'date',
            'membership_fee_interpolate_months' => 'boolean',
        ];

        foreach ($settingsData as $key => $value) {
            if (! in_array($key, $allowedKeys, true)) {
                continue;
            }
            if (is_array($value)) {
                $value = json_encode($value);
            }
            Setting::updateOrCreate(
                ['key' => $key],
                [
                    'value' => (string) $value,
                    'display_name' => $displayNames[$key] ?? ucwords(str_replace('_', ' ', $key)),
                    'type' => $types[$key] ?? 'text',
                ]
            );
        }

        return redirect()->back()->with('success', 'تم تحديث الإعدادات العامة بنجاح.');
    }

    // الدالة لحفظ إصدار جديد في أرشيف الثوابت العامة
    public function storeGlobalArchive(Request $request)
    {
        $validated = $request->validate([
            'batch_title' => 'required|string|max:255',
            'effective_date' => 'required|date',
            'mass_exit_threshold_percentage' => 'required|numeric|min:0|max:100',
            'loan_max_months' => 'required|integer|min:1|max:240',
            'loan_delay_penalty_percentage' => 'required|numeric|min:0|max:100',
        ]);

        FinancialSettingArchive::create($validated);

        return redirect()->back()->with('success', 'تم حفظ وتسجيل إصدار الثوابت العامة بنجاح في الأرشيف.');
    }

    protected function logRateAudit(string $action, Model $model, ?array $oldValues = null, ?array $newValues = null, ?string $description = null): void
    {
        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => $action,
            'auditable_type' => get_class($model),
            'auditable_id' => $model->id,
            'input' => [
                'old' => $oldValues,
                'new' => $newValues,
                'description' => $description,
            ],
            'metadata' => [
                'table' => $model->getTable(),
                'ip' => request()?->ip(),
            ],
        ]);
    }

    // دوال معدلات الإعارة (شرائح الاشتراكات) (SG-06: تدقيق وسريان)
    public function storeSecondment(Request $request)
    {
        $validated = $request->validate([
            'age_category' => 'required|string|max:100',
            'member_share' => 'required|numeric|min:0|max:100',
            'total_rate' => 'required|numeric|min:0|max:100',
            'effective_from' => 'nullable|date',
        ]);
        $rate = SecondmentRate::create($validated);
        $this->logRateAudit('secondment_rate.created', $rate, null, $validated, 'إضافة شريحة إعارة جديدة');

        return back()->with('success', 'تمت إضافة الشريحة بنجاح.');
    }

    public function updateSecondment(Request $request, $id)
    {
        $rate = SecondmentRate::findOrFail($id);
        $old = $rate->toArray();
        $validated = $request->validate([
            'age_category' => 'required|string|max:100',
            'member_share' => 'required|numeric|min:0|max:100',
            'total_rate' => 'required|numeric|min:0|max:100',
            'effective_from' => 'nullable|date',
        ]);
        $rate->update($validated);
        $this->logRateAudit('secondment_rate.updated', $rate, $old, $validated, 'تعديل شريحة إعارة');

        return back()->with('success', 'تم التعديل بنجاح.');
    }

    public function destroySecondment($id)
    {
        $rate = SecondmentRate::findOrFail($id);
        $old = $rate->toArray();
        $rate->delete();
        $this->logRateAudit('secondment_rate.deleted', $rate, $old, null, 'حذف شريحة إعارة');

        return back()->with('success', 'تم الحذف.');
    }

    // دوال شرائح الاشتراكات الفعلية (SG-03 & SG-06: contribution_rates المصدر الفعلي للاشتراكات)
    public function storeContributionRate(Request $request)
    {
        $validated = $request->validate([
            'age_category' => 'required|string|max:100',
            'age_from' => 'required|integer|min:0',
            'age_to' => 'nullable|integer|min:0',
            'member_rate' => 'required|numeric|min:0|max:100',
            'full_rate' => 'required|numeric|min:0|max:100',
            'effective_from' => 'nullable|date',
        ]);

        $rate = ContributionRate::create($validated);
        $this->logRateAudit('contribution_rate.created', $rate, null, $validated, 'إضافة شريحة اشتراك جديدة');

        return back()->with('success', 'تمت إضافة شريحة اشتراك جديدة بنجاح.');
    }

    public function updateContributionRate(Request $request, $id)
    {
        $rate = ContributionRate::findOrFail($id);
        $old = $rate->toArray();
        $validated = $request->validate([
            'age_category' => 'required|string|max:100',
            'age_from' => 'required|integer|min:0',
            'age_to' => 'nullable|integer|min:0',
            'member_rate' => 'required|numeric|min:0|max:100',
            'full_rate' => 'required|numeric|min:0|max:100',
            'effective_from' => 'nullable|date',
        ]);

        $rate->update($validated);
        $this->logRateAudit('contribution_rate.updated', $rate, $old, $validated, 'تحديث شريحة اشتراك');

        return back()->with('success', 'تم تحديث شريحة الاشتراك بنجاح.');
    }

    public function destroyContributionRate($id)
    {
        $rate = ContributionRate::findOrFail($id);
        $old = $rate->toArray();
        $rate->delete();
        $this->logRateAudit('contribution_rate.deleted', $rate, $old, null, 'حذف شريحة اشتراك');

        return back()->with('success', 'تم حذف شريحة الاشتراك بنجاح.');
    }

    // دوال نسب سن الخروج (T-20 & SG-06: النسبة ككسر عشري حصراً بين 0 و 1)
    public function storeExitAge(Request $request)
    {
        $validated = $request->validate([
            'exit_age' => 'required|integer|min:15|max:100|unique:exit_age_percentages,exit_age',
            'percentage' => 'required|numeric|min:0|max:1',
            'effective_from' => 'nullable|date',
        ]);
        $exitAge = ExitAgePercentage::create($validated);
        $this->logRateAudit('exit_age.created', $exitAge, null, $validated, 'إضافة نسبة سن خروج');

        return back()->with('success', 'تمت الإضافة بنجاح.');
    }

    public function updateExitAge(Request $request, $id)
    {
        $exitAge = ExitAgePercentage::findOrFail($id);
        $old = $exitAge->toArray();
        $validated = $request->validate([
            'exit_age' => 'required|integer|min:15|max:100|unique:exit_age_percentages,exit_age,'.$exitAge->id,
            'percentage' => 'required|numeric|min:0|max:1',
            'effective_from' => 'nullable|date',
        ]);
        $exitAge->update($validated);
        $this->logRateAudit('exit_age.updated', $exitAge, $old, $validated, 'تعديل نسبة سن خروج');

        return back()->with('success', 'تم التعديل بنجاح.');
    }

    public function destroyExitAge($id)
    {
        $exitAge = ExitAgePercentage::findOrFail($id);
        $old = $exitAge->toArray();
        $exitAge->delete();
        $this->logRateAudit('exit_age.deleted', $exitAge, $old, null, 'حذف نسبة سن خروج');

        return back()->with('success', 'تم الحذف.');
    }

    // دوال رسوم الانضمام (SG-05 & SG-06)
    public function storeMembershipFee(Request $request)
    {
        $validated = $request->validate([
            'age' => 'required|integer|min:15|max:100|unique:membership_fees,age',
            'remaining_years' => 'required|integer|min:0|max:70',
            'multiplier_months' => 'required|numeric|min:0|max:120',
            'effective_from' => 'nullable|date',
        ]);
        $fee = MembershipFee::create($validated);
        $this->logRateAudit('membership_fee.created', $fee, null, $validated, 'إضافة رسم عضوية جديد');

        return back()->with('success', 'تمت إضافة رسم العضوية بنجاح.');
    }

    public function updateMembershipFee(Request $request, $id)
    {
        $fee = MembershipFee::findOrFail($id);
        $old = $fee->toArray();
        $validated = $request->validate([
            'age' => 'required|integer|min:15|max:100|unique:membership_fees,age,'.$fee->id,
            'remaining_years' => 'required|integer|min:0|max:70',
            'multiplier_months' => 'required|numeric|min:0|max:120',
            'effective_from' => 'nullable|date',
        ]);
        $fee->update($validated);
        $this->logRateAudit('membership_fee.updated', $fee, $old, $validated, 'تعديل رسم عضوية');

        return back()->with('success', 'تم تعديل رسم العضوية بنجاح.');
    }

    public function batchUpdateMembershipFees(Request $request)
    {
        $validated = $request->validate([
            'fees' => 'required|array|min:1',
            'fees.*.id' => 'required|exists:membership_fees,id',
            'fees.*.age' => 'required|integer|min:15|max:100',
            'fees.*.remaining_years' => 'required|integer|min:0|max:70',
            'fees.*.multiplier_months' => 'required|numeric|min:0|max:120',
            'effective_from' => 'nullable|date',
        ], [
            'fees.required' => 'لا توجد بيانات شرائح مرسلة للحفظ.',
            'fees.*.age.required' => 'سن الاشتراك إلزامي لكل شريحة.',
            'fees.*.multiplier_months.required' => 'مضاعف الشهور إلزامي لكل شريحة.',
        ]);

        $effectiveFrom = $request->input('effective_from');
        $updatedCount = 0;

        DB::transaction(function () use ($validated, $effectiveFrom, &$updatedCount) {
            foreach ($validated['fees'] as $item) {
                $fee = MembershipFee::findOrFail($item['id']);
                $old = $fee->toArray();

                $data = [
                    'age' => (int) $item['age'],
                    'remaining_years' => (int) $item['remaining_years'],
                    'multiplier_months' => (float) $item['multiplier_months'],
                ];
                if (!empty($effectiveFrom)) {
                    $data['effective_from'] = $effectiveFrom;
                }

                $hasChange = ($fee->age != $data['age'])
                    || ($fee->remaining_years != $data['remaining_years'])
                    || (abs((float) $fee->multiplier_months - $data['multiplier_months']) > 0.0001)
                    || (!empty($effectiveFrom) && $fee->effective_from != $effectiveFrom);

                if ($hasChange) {
                    $fee->update($data);
                    $this->logRateAudit('membership_fee.updated', $fee, $old, $data, 'تعديل جماعي لشريحة سن '.$data['age'].' (المادة 4 د)');
                    $updatedCount++;
                }
            }
        });

        $msg = $updatedCount > 0
            ? "تم حفظ وتحديث ({$updatedCount}) شريحة في جدول رسوم العضوية الإضافية (المادة 4 د) بنجاح دفعة واحدة."
            : "تمت مراجعة الشرائح، ولم يُرصد أي تغيير عن القيم الحالية.";

        return redirect()->route('settings.index', ['tab' => 'subscriptions'])->with('success', $msg);
    }

    public function destroyMembershipFee($id)
    {
        $fee = MembershipFee::findOrFail($id);
        $old = $fee->toArray();
        $fee->delete();
        $this->logRateAudit('membership_fee.deleted', $fee, $old, null, 'حذف رسم عضوية');

        return back()->with('success', 'تم حذف رسم العضوية.');
    }

    // دوال المزايا
    public function storeBenefitType(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:50|unique:benefit_types,code',
            'calculation_method' => 'required|string|max:50',
            'description' => 'nullable|string|max:1000',
            'effective_from' => 'required|date',
            'effective_to' => 'nullable|date|after_or_equal:effective_from',
            'actual_service_factor' => 'nullable|numeric|min:0|max:50',
            'previous_service_factor' => 'nullable|numeric|min:0|max:50',
            'min_months_limit' => 'nullable|integer|min:0|max:600',
            'percentage_of_other_benefit' => 'nullable|numeric|min:0|max:100',
            'refund_percentage' => 'nullable|numeric|min:0|max:100',
            'min_years_threshold' => 'nullable|integer|min:0|max:60',
            'requires_committee_approval' => 'nullable',
            'is_active' => 'nullable',
        ]);
        $validated['requires_committee_approval'] = $request->boolean('requires_committee_approval');
        $validated['is_active'] = $request->has('is_active') ? $request->boolean('is_active') : true;

        $benefitType = BenefitType::create($validated);

        app(FundConfigService::class)->syncFromBenefitType($benefitType);

        return redirect()->back()->with('success', "تمت إضافة نوع وحالة الميزة التأمينية [{$benefitType->name}] بنجاح.");
    }

    public function updateBenefitType(Request $request, $id)
    {
        $benefitType = BenefitType::findOrFail($id);
        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'effective_from' => 'required|date',
            'effective_to' => 'nullable|date|after_or_equal:effective_from',
            'actual_service_factor' => 'nullable|numeric|min:0|max:50',
            'previous_service_factor' => 'nullable|numeric|min:0|max:50',
            'min_months_limit' => 'nullable|integer|min:0|max:600',
            'percentage_of_other_benefit' => 'nullable|numeric|min:0|max:100',
            'refund_percentage' => 'nullable|numeric|min:0|max:100',
            'min_years_threshold' => 'nullable|integer|min:0|max:60',
            'requires_committee_approval' => 'nullable',
            'is_active' => 'nullable',
        ]);
        $validated['requires_committee_approval'] = $request->boolean('requires_committee_approval');
        $validated['is_active'] = $request->boolean('is_active');
        $benefitType->update($validated);

        // مزامنة موحدة وشاملة مع اللائحة والدراسة الاكتوارية السارية (Single Source of Truth)
        app(FundConfigService::class)->syncFromBenefitType($benefitType);

        return redirect()->back()->with('success', 'تم تحديث مسمى وضوابط الميزة التأمينية بنجاح.');
    }

    public function destroyBenefitType($id)
    {
        $benefitType = BenefitType::findOrFail($id);

        // التحقق من عدم وجود مطالبات مسجلة بهذا النوع لمنع كسر مسار التدقيق
        $linkedClaimsCount = BenefitClaim::where('case_type', $benefitType->code)
            ->orWhere('reason', $benefitType->name)
            ->count();

        if ($linkedClaimsCount > 0) {
            return redirect()->back()->with('error', "لا يمكن حذف نوع الميزة [{$benefitType->name}] لوجود ({$linkedClaimsCount}) مطالبة مسجلة به. يمكنك إيقاف تفعيل الحالة للحفاظ على سلامة مسار التدقيق التاريخي.");
        }

        $benefitType->delete();

        return redirect()->back()->with('success', 'تم حذف نوع الميزة التأمينية بنجاح.');
    }

    public function restoreDefaultBenefitTypes()
    {
        (new \Database\Seeders\BenefitTypeSeeder())->run();

        $study = ActuarialStudy::current();
        if ($study) {
            app(FundConfigService::class)->syncFromStudyToBylawsAndBenefitTypes($study);
        }

        return redirect()->back()->with('success', 'تمت استعادة وتحديث كافة أنواع وحالات المزايا التأمينية المعتمدة في اللائحة (قرار 548 لسنة 1994) بنجاح.');
    }

    // دوال الدراسات واللوائح الاكتوارية الـ 14 (SET-03)
    public function storeActuarialStudy(ActuarialStudyRequest $request)
    {
        $data = $request->validatedStudyData();
        $study = ActuarialStudy::create($data);

        if ($study->is_active) {
            app(FundConfigService::class)->syncFromStudyToBylawsAndBenefitTypes($study);
        }

        return back()->with('success', 'تم تسجيل الدراسة الاكتوارية بنجاح.');
    }

    public function updateActuarialStudy(ActuarialStudyRequest $request, $id)
    {
        $study = ActuarialStudy::findOrFail($id);
        $data = $request->validatedStudyData();
        $study->update($data);

        if ($study->isCurrent()) {
            app(FundConfigService::class)->syncFromStudyToBylawsAndBenefitTypes($study);
        } else {
            FundConfigService::clearCache();
        }

        return back()->with('success', 'تم تحديث بيانات الدراسة الاكتوارية بنجاح.');
    }

    /**
     * توليد وتحميل السجل المرجعي الشامل للقواعد والنسب لحظياً من قاعدة البيانات (SG-04)
     */
    public function downloadReferenceDoc(FundConfigService $fundConfigService)
    {
        abort_unless(auth()->user()->can('settings.view') || auth()->user()->hasRole('super_admin'), 403, 'غير مصرح لك بتحميل السجل المرجعي.');

        $profile = $fundConfigService->profile();
        $bylawVersion = $fundConfigService->versionAsOf(now());
        $actuarialStudy = ActuarialStudy::current();
        $contributionRates = ContributionRate::orderBy('id')->get();
        $secondmentRates = SecondmentRate::orderBy('id')->get();
        $exitAgePercentages = ExitAgePercentage::orderBy('age')->get();
        $membershipFees = MembershipFee::orderBy('age_from')->get();

        $content = view('settings.reference_doc', compact(
            'profile',
            'bylawVersion',
            'actuarialStudy',
            'contributionRates',
            'secondmentRates',
            'exitAgePercentages',
            'membershipFees'
        ))->render();

        $fileName = 'السجل_المرجعي_الشامل_لقواعد_ونسب_صندوق_التأمين_'.now()->format('Y_m_d').'.doc';

        return response($content, 200, [
            'Content-Type' => 'application/msword; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ]);
    }

    /**
     * تفريغ تجريبي لكافة الإعدادات والنسب لاختبار مرونة وسير العمليات (SG-01)
     */
    public function emptySettingsSandbox(Request $request)
    {
        // SG-01: حظر التفريغ في بيئة الإنتاج ما لم يُسمح بذلك صراحة
        if (app()->environment('production') && ! $request->has('allow_production')) {
            return back()->with('error', 'مرفوض أمنياً: يُمنع منعاً باتاً تفريغ جداول الإعدادات في بيئة الإنتاج (Production).');
        }

        $exitCode = Artisan::call('fund:empty-settings', ['--force' => true]);

        if ($exitCode !== 0) {
            return back()->with('error', 'فشلت عملية تفريغ الإعدادات. رمز الخطأ: '.$exitCode);
        }

        return back()->with('warning', 'تم أخذ نسخة أمان احتياطية تلقائية وتفريغ جداول الإعدادات بنجاح لإجراء الاختبارات.');
    }

    /**
     * استعادة كافة الإعدادات والنسب الأصلية من السجل المرجعي أو النسخة الاحتياطية (SG-02)
     */
    public function restoreSettingsSnapshot(Request $request)
    {
        $mode = $request->input('mode', 'factory');
        $params = $mode === 'backup' ? ['--from-backup' => true] : ['--factory-defaults' => true];

        $exitCode = Artisan::call('fund:restore-settings', $params);

        if ($exitCode !== 0) {
            return back()->with('error', 'فشلت عملية الاستعادة. رمز الخطأ: '.$exitCode);
        }

        $message = $mode === 'backup'
            ? 'تمت استعادة كافة الإعدادات والنسب بنجاح من آخر نسخة أمان احتياطية محفوظة.'
            : 'تمت استعادة كافة الإعدادات واللوائح والنسب الأصلية من قيم المصنع اللائحية (قرار 548 لسنة 1994) بنجاح.';

        return back()->with('success', $message);
    }

    /**
     * تحديث دفعة من مسميات ومصطلحات النظام (SET-TERM)
     */
    public function updateTerminologies(Request $request, SystemTerminologyService $service)
    {
        $validated = $request->validate([
            'terms' => 'required|array',
            'terms.*' => 'nullable|string|max:255',
        ]);

        $service->updateBatch($validated['terms']);

        return redirect()->route('settings.index', ['tab' => 'terminologies'])
            ->with('success', 'تم حفظ وتحديث مسميات ومصطلحات النظام بنجاح، وسرَت التعديلات فوراً على كافة الشاشات.');
    }

    /**
     * استعادة المسمى الافتراضي لمصطلح محدد
     */
    public function resetTerminology(int $id, SystemTerminologyService $service)
    {
        $service->resetTerm($id);

        return redirect()->route('settings.index', ['tab' => 'terminologies'])
            ->with('success', 'تمت استعادة المسمى الافتراضي للمصطلح بنجاح.');
    }
}
