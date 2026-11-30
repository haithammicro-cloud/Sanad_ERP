<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\BylawVersion;
use App\Models\FundProfile;
use App\Models\Setting;
use App\Services\FundConfigService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class FundSettingsController extends Controller
{
    public function __construct(
        protected FundConfigService $fundConfig
    ) {}

    /**
     * عرض شاشة الإعدادات الشاملة الموحدة للصندوق وقواعده اللائحية
     */
    public function index()
    {
        return app(SettingController::class)->index();
    }

    /**
     * تحديث بيانات وهوية الصندوق واللوجو
     */
    public function updateProfile(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'short_name' => 'nullable|string|max:100',
            'entity_name' => 'nullable|string|max:255',
            'decree_number' => 'nullable|max:50',
            'decree_year' => 'nullable|max:10',
            'decree_text' => 'nullable|string|max:500',
            'registration_number' => 'nullable|string|max:100',
            'tax_number' => 'nullable|string|max:100',
            'address' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:100',
            'website' => 'nullable|string|max:200',
            'currency_name' => 'required|string|max:50',
            'currency_symbol' => 'required|string|max:20',
            'fiscal_year_start_month' => 'required|integer|between:1,12',
            'fiscal_year_start_day' => 'required|integer|between:1,31',
            'supervisory_authority' => 'nullable|string|max:255',
            'governing_law' => 'nullable|string|max:500',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:4096',
            'stamp' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:4096',
        ]);

        if ($request->hasFile('logo')) {
            $path = $request->file('logo')->store('fund_assets', 'public');
            $validated['logo_path'] = $path;
        }

        if ($request->hasFile('stamp')) {
            $path = $request->file('stamp')->store('fund_assets', 'public');
            $validated['stamp_path'] = $path;
        }

        unset($validated['logo'], $validated['stamp']);

        $this->fundConfig->saveProfile($validated);

        return redirect()->route('settings.fund.index', ['tab' => 'identity'])
            ->with('success', 'تم حفظ وتحديث بيانات وهوية الصندوق بنجاح.');
    }

    /**
     * تحديث القواعد اللائحية والنسب التشغيلية
     */
    public function updateRules(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'rules' => 'required|array',
            'rules.subscription_rate_basic' => 'sometimes|nullable|numeric|min:0|max:100',
            'rules.subscription_rate_variable' => 'sometimes|nullable|numeric|min:0|max:100',
            'rules.has_founder_privilege' => 'sometimes|nullable|boolean',
            'rules.fund_start_date' => 'sometimes|nullable|date',
            'rules.founder_cutoff_date' => 'sometimes|nullable|date',
            'rules.past_service_cutoff_date' => 'sometimes|nullable|date',
            'rules.past_service_max_years' => 'sometimes|nullable|numeric|min:0|max:50',
            'rules.retirement_age' => 'sometimes|nullable|integer|min:40|max:80',
            'rules.actual_service_factor' => 'sometimes|nullable|numeric|min:0|max:10',
            'rules.previous_service_factor' => 'sometimes|nullable|numeric|min:0|max:10',
            'rules.min_death_disability_months' => 'sometimes|nullable|integer|min:0|max:120',
            'rules.partial_disability_percentage' => 'sometimes|nullable|numeric|min:0|max:100',
            'rules.resignation_refund_percentage' => 'sometimes|nullable|numeric|min:0|max:100',
            'rules.mass_exit_threshold_percentage' => 'sometimes|nullable|numeric|min:1|max:100',
            'rules.fund_total_assets' => 'sometimes|nullable|numeric|min:0',
            'rules.loan_max_multiplier' => 'sometimes|nullable|numeric|min:1|max:50',
            'rules.max_loan_percentage_member' => 'sometimes|nullable|numeric|min:1|max:100',
            'rules.max_loan_percentage_fund' => 'sometimes|nullable|numeric|min:1|max:100',
            'rules.loan_max_term_months' => 'sometimes|nullable|integer|min:1|max:120',
            'rules.loan_interest_rate' => 'sometimes|nullable|numeric|min:0|max:100',
            'rules.loan_delay_penalty_percentage' => 'sometimes|nullable|numeric|min:0|max:100',
            'rules.loan_delay_rate' => 'sometimes|nullable|numeric|min:0|max:100',
            'rules.enable_loan_delay_penalty' => 'sometimes|nullable|boolean',
            'rules.enable_loan_opportunity_cost' => 'sometimes|nullable|boolean',
            'rules.loan_delay_calculation_mode' => 'sometimes|nullable|in:monthly_cumulative,annual_cumulative,flat_on_overdue_total',
            'rules.loan_delay_base' => 'sometimes|nullable|in:principal,total',
            'rules.secondment_delay_interest_rate' => 'sometimes|nullable|numeric|min:0|max:100',
            'rules.waive_future_interest_on_early_settle' => 'sometimes|nullable|boolean',
            'rules.allocate_loan_fractions_to_first_installment' => 'sometimes|nullable|boolean',
            'rules.enable_maker_checker' => 'sometimes|nullable|boolean',
            'rules.enable_manual_check_selection' => 'sometimes|nullable|boolean',
            'rules.enable_benefit_fraction_deduction' => 'sometimes|nullable|boolean',
            'rules.max_cash_payment_amount' => 'sometimes|nullable|numeric|min:0',
            'rules.max_cash_on_hand' => 'sometimes|nullable|numeric|min:0',
            'rules.new_member_fixed_fee_months' => 'sometimes|nullable|numeric|min:0',
            'rules.membership_fee_interpolate_months' => 'sometimes|nullable|boolean',
            'rules.enforce_min_annual_resources' => 'sometimes|nullable|boolean',
            'rules.min_resources_enforcement_until' => 'sometimes|nullable|date',
            'effective_from' => 'sometimes|nullable|date',
            'legal_reference' => 'sometimes|nullable|string|max:255',
            'reason' => 'sometimes|nullable|string|max:1000',
        ]);

        $rules = $request->input('rules', []);

        if ($request->input('redirect_tab') === 'loans' || $request->has('rules.loan_max_multiplier') || $request->has('rules.loan_delay_rate') || $request->has('rules.enable_loan_delay_penalty') || $request->has('rules.allocate_loan_fractions_to_first_installment')) {
            $rules['enable_loan_delay_penalty'] = $request->boolean('rules.enable_loan_delay_penalty');
            $rules['enable_loan_opportunity_cost'] = $request->boolean('rules.enable_loan_opportunity_cost');
            $rules['waive_future_interest_on_early_settle'] = $request->boolean('rules.waive_future_interest_on_early_settle');
            if ($request->input('redirect_tab') === 'loans' || $request->has('rules.allocate_loan_fractions_to_first_installment')) {
                $rules['allocate_loan_fractions_to_first_installment'] = $request->boolean('rules.allocate_loan_fractions_to_first_installment');
            }
        }

        if ($request->input('redirect_tab') === 'subscriptions' || $request->has('rules.has_founder_privilege') || $request->has('rules.founder_cutoff_date') || $request->has('rules.membership_fee_interpolate_months')) {
            $rules['has_founder_privilege'] = $request->boolean('rules.has_founder_privilege');
            if ($request->has('rules.membership_fee_interpolate_months') || $request->has('has_membership_fee_rule')) {
                $rules['membership_fee_interpolate_months'] = $request->boolean('rules.membership_fee_interpolate_months');
            }
            if (empty($rules['past_service_cutoff_date']) && !empty($rules['fund_start_date'])) {
                $maxPast = (int) ($rules['past_service_max_years'] ?? 20);
                $rules['past_service_cutoff_date'] = \Carbon\Carbon::parse($rules['fund_start_date'])->subYears($maxPast)->toDateString();
            }
        }

        if ($request->has('rules.waive_future_interest_on_early_settle')) {
            $rules['waive_future_interest_on_early_settle'] = $request->boolean('rules.waive_future_interest_on_early_settle');
        }

        // T-05: حماية ضابط فصل المهام (Maker-Checker)
        if ($request->has('rules.enable_maker_checker')) {
            if (auth()->user()?->hasRole('super_admin')) {
                $newVal = $request->boolean('rules.enable_maker_checker');
                $oldVal = (bool) $this->fundConfig->rule('enable_maker_checker', true);
                $rules['enable_maker_checker'] = $newVal;

                if ($newVal !== $oldVal && class_exists(AuditLog::class)) {
                    AuditLog::create([
                        'user_id' => auth()->id(),
                        'action' => 'update_maker_checker_rule',
                        'route_name' => $request->route()?->getName() ?? 'settings.fund.rules.update',
                        'method' => $request->method(),
                        'ip_address' => $request->ip(),
                        'auditable_type' => FundProfile::class,
                        'auditable_id' => $this->fundConfig->profile()->id ?? null,
                        'input' => ['enable_maker_checker' => $newVal],
                        'metadata' => [
                            'old_value' => $oldVal,
                            'new_value' => $newVal,
                            'note' => 'تم تعديل ضابط الفصل بين المهام (Maker-Checker) بواسطة مدير النظام الأعلى',
                        ],
                    ]);
                }
            } else {
                // منع التعديل لغير مدير عام النظام والاحتفاظ بالقيمة الحالية
                unset($rules['enable_maker_checker']);
            }
        } else {
            unset($rules['enable_maker_checker']);
        }

        // ضوابط التبديل اللائحية (الاختيار اليدوي للشيك + خصم كسور المزايا لإيرادات أخرى)
        $auditedBooleanRules = [
            'enable_manual_check_selection' => [
                'action' => 'settings.manual_check_selection_rule',
                'enabled_note' => 'تم تفعيل خيار تحديد رقم الشيك يدوياً',
                'disabled_note' => 'تم تعطيل خيار تحديد رقم الشيك يدوياً والالتزام بالتسلسل الآلي الصارم',
            ],
            'enable_benefit_fraction_deduction' => [
                'action' => 'settings.benefit_fraction_deduction_rule',
                'enabled_note' => 'تم تفعيل خصم الكسور العشرية (القروش) من صافي الميزة المنصرفة وتوجيهها لحساب إيرادات أخرى (4201)',
                'disabled_note' => 'تم تعطيل خصم الكسور العشرية وصرف صافي الميزة التأمينية كاملاً بالكسور',
            ],
        ];

        foreach ($auditedBooleanRules as $ruleKey => $ruleCfg) {
            if (! $request->has("rules.{$ruleKey}")) {
                continue;
            }
            $newBool = $request->boolean("rules.{$ruleKey}");
            $oldBool = (bool) $this->fundConfig->rule($ruleKey, true);
            $rules[$ruleKey] = $newBool;

            if ($newBool !== $oldBool && class_exists(AuditLog::class)) {
                AuditLog::create([
                    'user_id' => auth()->id(),
                    'action' => $ruleCfg['action'],
                    'route_name' => $request->route()?->getName() ?? 'settings.fund.rules.update',
                    'method' => $request->method(),
                    'ip_address' => $request->ip(),
                    'auditable_type' => FundProfile::class,
                    'auditable_id' => $this->fundConfig->profile()?->id,
                    'input' => [$ruleKey => $newBool],
                    'metadata' => [
                        'old_value' => $oldBool,
                        'new_value' => $newBool,
                        'note' => $newBool ? $ruleCfg['enabled_note'] : $ruleCfg['disabled_note'],
                    ],
                ]);
            }
        }

        // ضابط تفعيل/تعطيل شرط الحد الأدنى للموارد السنوية (المادة 5)
        if ($request->has('rules.enforce_min_annual_resources')) {
            $enforce = $request->boolean('rules.enforce_min_annual_resources');
            $rules['enforce_min_annual_resources'] = $enforce ? '1' : '0';
            if (! $enforce) {
                if (empty($rules['min_resources_enforcement_until'])) {
                    return back()->withErrors(['rules.min_resources_enforcement_until' => 'يجب تحديد تاريخ انتهاء التعطيل لشرط الحد الأدنى للموارد السنوية'])->withInput();
                }
            }
            if (class_exists(AuditLog::class)) {
                AuditLog::create([
                    'user_id' => auth()->id(),
                    'action' => 'settings.min_annual_resources_enforcement',
                    'route_name' => $request->route()?->getName() ?? 'settings.fund.rules.update',
                    'method' => $request->method(),
                    'ip_address' => $request->ip(),
                    'auditable_type' => FundProfile::class,
                    'auditable_id' => $this->fundConfig->profile()?->id,
                    'input' => [
                        'enforce_min_annual_resources' => $rules['enforce_min_annual_resources'],
                        'min_resources_enforcement_until' => $rules['min_resources_enforcement_until'] ?? null,
                    ],
                    'metadata' => [
                        'note' => 'تعديل ضابط شرط الحد الأدنى للموارد السنوية (المادة 5)',
                    ],
                ]);
            }
        }

        $metadata = [
            'effective_from' => $request->input('effective_from', now()->toDateString()),
            'legal_reference' => $request->input('legal_reference', 'تعديل وتحديث القواعد والنسب اللائحية'),
            'reason' => $request->input('reason', 'تحديث النسب والقواعد اللائحية المعتمدة'),
        ];

        try {
            $this->fundConfig->updateRules($rules, $metadata);

            $syncMeta = [
                'max_loan_percentage_member' => ['display_name' => 'الحد الأقصى للقرض من اشتراكات العضو (%)', 'type' => 'decimal'],
                'max_loan_percentage_fund' => ['display_name' => 'الحد الأقصى للقروض من أموال الصندوق (%)', 'type' => 'decimal'],
                'loan_delay_rate' => ['display_name' => 'مصروف تأخير القسط لكل شهر (%)', 'type' => 'decimal'],
                'loan_delay_penalty_percentage' => ['display_name' => 'نسبة غرامة التأخير (%)', 'type' => 'decimal'],
                'enable_loan_delay_penalty' => ['display_name' => 'تفعيل تطبيق غرامة التأخير', 'type' => 'boolean'],
                'enable_loan_opportunity_cost' => ['display_name' => 'تفعيل تطبيق معدل استثمار الفرصة البديلة', 'type' => 'boolean'],
                'loan_delay_calculation_mode' => ['display_name' => 'طريقة حساب معدل استثمار الفرصة البديلة', 'type' => 'text'],
                'loan_delay_base' => ['display_name' => 'وعاء الخصم من المتأخرات', 'type' => 'text'],
                'waive_future_interest_on_early_settle' => ['display_name' => 'إسقاط وتجنيب الفوائد المستقبلية عند التسوية المبكرة', 'type' => 'boolean'],
                'allocate_loan_fractions_to_first_installment' => ['display_name' => 'جمع كسور أقساط القرض وإضافتها للقسط الأول (لتساوي باقي الأقساط)', 'type' => 'boolean'],
                'enable_maker_checker' => ['display_name' => 'تفعيل مبدأ الفصل بين المهام (Maker-Checker)', 'type' => 'boolean'],
                'enable_manual_check_selection' => ['display_name' => 'السماح باختيار وتحديد رقم الشيك يدوياً بدلاً من التلقائي الإلزامي', 'type' => 'boolean'],
                'enable_benefit_fraction_deduction' => ['display_name' => 'خصم الكسور العشرية (القروش) من صافي الميزة المنصرفة وإضافتها لإيرادات أخرى', 'type' => 'boolean'],
                'has_founder_privilege' => ['display_name' => 'ميزة الأعضاء المؤسسين واحتساب مدد الخدمة السابقة', 'type' => 'boolean'],
                'membership_fee_interpolate_months' => ['display_name' => 'احتساب أثر كسور الشهور بنسبة وتناسب في رسوم الانضمام (الاستيفاء الخطي)', 'type' => 'boolean'],
            ];

            foreach ($syncMeta as $syncKey => $meta) {
                if (isset($rules[$syncKey])) {
                    Setting::updateOrCreate(
                        ['key' => $syncKey],
                        [
                            'value' => is_bool($rules[$syncKey]) ? ($rules[$syncKey] ? '1' : '0') : (string) $rules[$syncKey],
                            'display_name' => $meta['display_name'],
                            'type' => $meta['type'],
                            'effective_from' => $metadata['effective_from'] ?? now()->toDateString(),
                        ]
                    );
                }
            }

            // مزامنة تاريخ السريان والمرجع مع الدراسة الاكتوارية السارية لضمان وحدة مصدر الحقيقة
            if (class_exists(\App\Models\ActuarialStudy::class)) {
                $currentStudy = \App\Models\ActuarialStudy::current();
                if ($currentStudy) {
                    $studyUpdates = [];
                    if (!empty($metadata['effective_from'])) {
                        $studyUpdates['effective_from'] = $metadata['effective_from'];
                    }
                    if (!empty($metadata['legal_reference'])) {
                        $studyUpdates['legal_reference'] = $metadata['legal_reference'];
                    }
                    if (!empty($studyUpdates)) {
                        $currentStudy->update($studyUpdates);
                    }
                }
            }
        } catch (\InvalidArgumentException $e) {
            $activeTab = $request->input('redirect_tab', 'bylaws');
            return redirect()->route('settings.fund.index', ['tab' => $activeTab])
                ->withErrors(['effective_from' => $e->getMessage()])
                ->withInput();
        }

        $activeTab = $request->input('redirect_tab', 'bylaws');

        return redirect()->route('settings.fund.index', ['tab' => $activeTab])
            ->with('success', 'تم حفظ وتحديث القواعد اللائحية وتسجيل إصدار لائحياً بنجاح.');
    }

    /**
     * تحديث خريطة الربط المحاسبي الآلي
     */
    public function updateAccountingMappings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'mappings' => 'required|array',
            'mappings.*' => 'nullable|max:50',
        ]);

        $this->fundConfig->updateAccountMappings($validated['mappings'] ?? []);

        return redirect()->route('settings.fund.index', ['tab' => 'mappings'])
            ->with('success', 'تم حفظ الخريطة المحاسبية الآلية بنجاح.');
    }

    /**
     * تحديث المفوضين بالتوقيع في التقارير الرسمية
     */
    public function updateSigners(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'signers' => 'required|array',
            'signers.*' => 'nullable',
        ]);

        $this->fundConfig->updateSigners($request->input('signers', []));

        return redirect()->route('settings.fund.index', ['tab' => 'signers'])
            ->with('success', 'تم حفظ توقيعات التقارير الرسمية بنجاح.');
    }

    /**
     * تحديث تواريخ وبيانات الاعتماد الرقابي لإصدار اللائحة (تاريخ السريان vs تاريخ الاعتماد)
     */
    public function updateBylawRegulatoryDates(Request $request, $id): RedirectResponse
    {
        $validated = $request->validate([
            'effective_from' => 'required|date',
            'effective_to' => 'nullable|date|after_or_equal:effective_from',
            'approval_date' => 'nullable|date',
            'decision_number' => 'nullable|string|max:100',
            'gazette_number' => 'nullable|string|max:100',
            'gazette_date' => 'nullable|date',
            'legal_reference' => 'nullable|string|max:255',
            'reason' => 'nullable|string|max:500',
        ]);

        $version = BylawVersion::findOrFail($id);
        $version->update($validated);

        return redirect()->route('settings.fund.index', ['tab' => 'bylaws'])
            ->with('success', "تم تحديث بيانات الاعتماد الرقابي للإصدار اللائحي رقم ({$version->version_no}) بنجاح.");
    }
}
