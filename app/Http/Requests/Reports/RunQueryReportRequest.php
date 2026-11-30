<?php

namespace App\Http\Requests\Reports;

use Illuminate\Foundation\Http\FormRequest;

class RunQueryReportRequest extends FormRequest
{
    /**
     * تحديد ما إذا كان المستخدم مصرحاً له بتنفيذ هذا الاستعلام
     */
    public function authorize(): bool
    {
        return $this->user()?->can('reports.query.run') ?? false;
    }

    /**
     * قواعد التحقق من صحة مدخلات الاستعلام
     */
    public function rules(): array
    {
        return [
            'fields' => ['required', 'array', 'min:1', 'max:25'],
            'fields.*' => ['required', 'string', 'max:100'],
            'filters' => ['nullable', 'array'],
            'filters.*.field' => ['required_with:filters', 'string', 'max:100'],
            'filters.*.op' => ['required_with:filters', 'string', 'in:eq,ne,in,range,contains'],
            'filters.*.value' => ['present'],
            'group_by' => ['nullable', 'array'],
            'group_by.*' => ['required', 'string', 'max:100'],
            'aggregates' => ['nullable', 'array'],
            'aggregates.*.field' => ['required_with:aggregates', 'string', 'max:100'],
            'aggregates.*.fn' => ['required_with:aggregates', 'string', 'in:sum,avg,count,min,max'],
            'sort' => ['nullable', 'array'],
            'sort.*.field' => ['required_with:sort', 'string', 'max:100'],
            'sort.*.dir' => ['nullable', 'string', 'in:asc,desc,ASC,DESC'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:500'],
            'bypass_monthly_summary' => ['nullable', 'boolean'],
        ];
    }

    /**
     * رسائل الخطأ بالعربية
     */
    public function messages(): array
    {
        return [
            'fields.required' => 'يجب تحديد حقل واحد على الأقل لعرضه في التقرير.',
            'fields.max' => 'تجاوز عدد الحقول المطلوبة الحد الأقصى المسموح به (25 حقلاً).',
            'filters.*.op.in' => 'معامل الفلترة غير صالح أو غير معتمد.',
            'aggregates.*.fn.in' => 'دالة التجميع غير صالحة أو غير معتمدة.',
        ];
    }
}
