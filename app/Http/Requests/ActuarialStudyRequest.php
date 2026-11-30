<?php

namespace App\Http\Requests;

use App\Models\ActuarialStudy;
use Illuminate\Foundation\Http\FormRequest;

class ActuarialStudyRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('settings.studies.manage')
            || $this->user()?->can('settings.globals.manage')
            || (bool) $this->user()?->hasRole('super_admin');
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        $param = $this->route('actuarial_study') ?? $this->route('id');
        $studyId = is_object($param) ? $param->id : ($param ? (int) $param : null);
        $isUpdate = $this->isMethod('PUT') || $this->isMethod('PATCH');

        $rules = [
            'study_name' => 'required|string|max:150',
            'effective_from' => 'required|date',
            'effective_to' => 'nullable|date|after_or_equal:effective_from',
            'actual_service_factor' => 'required|numeric|min:0',
            'credited_service_factor' => 'required|numeric|min:0',
            'salary_type' => 'required|in:basic,functional',
            'reference_salary_date' => 'nullable|date',
            'salary_description' => 'nullable|string|max:255',
            'annual_escalation_rate' => 'nullable|numeric|min:0',
            'escalation_start_date' => 'nullable|date',
            'resignation_refund_type' => 'required|in:contributions_percentage,salary_percentage',
            'resignation_refund_percentage' => 'required|numeric|min:0|max:100',
            'min_death_disability_months' => 'nullable|integer|min:0',
            'max_loan_percentage_of_contributions' => 'nullable|numeric|min:0|max:100',
            'max_loan_duration_months' => 'nullable|integer|min:1',
            'loan_interest_rate' => 'nullable|numeric|min:0',
            'loan_delay_penalty_rate' => 'nullable|numeric|min:0',
            'loan_settlement_waive_interest' => 'nullable',
            'secondment_rate_under_20' => 'nullable|numeric|min:0',
            'secondment_rate_20_40' => 'nullable|numeric|min:0',
            'secondment_rate_40_50' => 'nullable|numeric|min:0',
            'secondment_rate_50_plus' => 'nullable|numeric|min:0',
            'secondment_delay_interest_rate' => 'nullable|numeric|min:0',
            'secondment_advance_annual_payment' => 'nullable',
            'member_rate_under_20' => 'nullable|numeric|min:0',
            'member_rate_20_40' => 'nullable|numeric|min:0',
            'member_rate_40_50' => 'nullable|numeric|min:0',
            'member_rate_50_plus' => 'nullable|numeric|min:0',
            'mass_exit_threshold_percentage' => 'nullable|numeric|min:0|max:100',
            'max_admin_expenses_percentage' => 'nullable|numeric|min:0|max:100',
            'petty_cash_limit' => 'nullable|numeric|min:0',
            'cash_disbursement_limit' => 'nullable|numeric|min:0',
            'membership_fee_base_months' => 'nullable|numeric|min:0',
            'status' => 'nullable|in:draft,reviewed,approved,published',
            'legal_reference' => 'nullable|string|max:255',
            'is_active' => 'nullable',
            'notes' => 'nullable|string',
        ];

        if (! $isUpdate) {
            $rules['study_number'] = 'nullable|integer|unique:actuarial_studies,study_number';
        } else {
            $rules['study_number'] = 'sometimes|integer|unique:actuarial_studies,study_number,'.$studyId;
        }

        return $rules;
    }

    /**
     * Prepare the data for validation.
     * Enforce sequential study_number via SequenceService if missing (SET-10).
     */
    protected function prepareForValidation(): void
    {
        if (! $this->isMethod('PUT') && ! $this->isMethod('PATCH')) {
            if (! $this->filled('study_number')) {
                $this->merge([
                    'study_number' => app(\App\Services\SequenceService::class)->nextActuarialStudyNumber(),
                ]);
            }
        }
    }

    /**
     * Configure the validator instance with overlap verification.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $from = $this->input('effective_from');
            $to = $this->input('effective_to');
            $param = $this->route('actuarial_study') ?? $this->route('id');
            $excludeId = is_object($param) ? $param->id : ($param ? (int) $param : null);

            if ($from && ActuarialStudy::hasOverlap($from, $to, $excludeId)) {
                $validator->errors()->add(
                    'effective_from',
                    'تاريخ سريان الدراسة الاكتوارية يتداخل مع دراسة اكتوارية أخرى مسجلة مسبقاً.'
                );
            }
        });
    }

    /**
     * Get validated data with unified defaults and booleans.
     */
    public function validatedStudyData(): array
    {
        $param = $this->route('actuarial_study') ?? $this->route('id');
        $studyId = is_object($param) ? $param->id : ($param ? (int) $param : null);
        $isUpdate = $this->isMethod('PUT') || $this->isMethod('PATCH');

        $data = $this->validated();
        $data['loan_settlement_waive_interest'] = $this->boolean('loan_settlement_waive_interest');
        $data['secondment_advance_annual_payment'] = $this->boolean('secondment_advance_annual_payment');

        if ($isUpdate && $studyId) {
            $existing = ActuarialStudy::find($studyId);
            $data['status'] = $this->input('status', $existing?->status ?? 'published');
            $data['is_active'] = $this->has('is_active') ? $this->boolean('is_active') : ($existing?->is_active ?? true);
        } else {
            $data['status'] = $this->input('status', 'published');
            $data['is_active'] = $data['status'] === 'draft' ? false : $this->boolean('is_active', true);
        }

        return $data;
    }
}
