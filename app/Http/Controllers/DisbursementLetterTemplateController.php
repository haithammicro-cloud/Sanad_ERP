<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\BoardMember;
use App\Models\DisbursementLetterTemplate;
use App\Models\FundOperator;
use App\Models\Setting;
use App\Models\Voucher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DisbursementLetterTemplateController extends Controller
{
    /**
     * حفظ وتحديث نص ديباجة الصرف من شاشة الإعدادات فقط
     */
    public function update(Request $request, DisbursementLetterTemplate $template): RedirectResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'addressee' => 'nullable|string|max:255',
            'subject_line' => 'nullable|string|max:255',
            'preamble_text' => 'required|string|max:5000',
            'closing_text' => 'nullable|string|max:2000',
            'is_active' => 'nullable|boolean',
        ]);

        $oldValues = $template->only(['title', 'addressee', 'subject_line', 'preamble_text', 'closing_text', 'is_active']);

        $template->update([
            'title' => $validated['title'],
            'addressee' => $validated['addressee'] ?? null,
            'subject_line' => $validated['subject_line'] ?? null,
            'preamble_text' => $validated['preamble_text'],
            'closing_text' => $validated['closing_text'] ?? null,
            'is_active' => $request->boolean('is_active', true),
            'updated_by' => auth()->id(),
        ]);

        AuditLog::create([
            'user_id' => auth()->id() ?? 1,
            'action' => 'update_disbursement_letter_template',
            'auditable_type' => DisbursementLetterTemplate::class,
            'auditable_id' => $template->id,
            'old_values' => $oldValues,
            'new_values' => $template->only(['title', 'addressee', 'subject_line', 'preamble_text', 'closing_text', 'is_active']),
            'metadata' => ['template_key' => $template->key],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()->route('settings.index', ['tab' => 'disbursement-letters'])
            ->with('success', "تم حفظ وتحديث ديباجة «{$template->name}» بنجاح.");
    }

    /**
     * استعادة النص الافتراضي المعتمد لديباجة محددة من شاشة الإعدادات
     */
    public function reset(Request $request, DisbursementLetterTemplate $template): RedirectResponse
    {
        $template->update([
            'title' => $template->default_title,
            'addressee' => $template->default_addressee,
            'subject_line' => $template->default_subject_line,
            'preamble_text' => $template->default_preamble_text,
            'closing_text' => $template->default_closing_text,
            'is_active' => true,
            'updated_by' => auth()->id(),
        ]);

        return redirect()->route('settings.index', ['tab' => 'disbursement-letters'])
            ->with('success', "تمت استعادة النص الافتراضي المعتمد لديباجة «{$template->name}».");
    }

    /**
     * تحديث يوم الموعد النهائي الشهري للتقارير الرقابية من شاشة الإعدادات
     */
    public function updateRegulatoryDeadline(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'monthly_regulatory_deadline_day' => 'required|integer|min:1|max:28',
        ]);

        Setting::updateOrCreate(
            ['key' => 'monthly_regulatory_deadline_day'],
            [
                'value' => (string) $validated['monthly_regulatory_deadline_day'],
                'display_name' => 'يوم الموعد النهائي لتسليم التقارير الرقابية من الشهر التالي',
                'type' => 'integer',
            ]
        );

        $redirectTo = $request->input('redirect_to');
        if (is_string($redirectTo) && str_starts_with($redirectTo, url('/'))) {
            return redirect($redirectTo)->with('success', "تم اعتماد يوم ({$validated['monthly_regulatory_deadline_day']}) من الشهر التالي كموعد نهائي للتقارير الرقابية الشهرية.");
        }

        return redirect()->route('settings.index', ['tab' => 'disbursement-letters'])
            ->with('success', "تم اعتماد يوم ({$validated['monthly_regulatory_deadline_day']}) من الشهر التالي كموعد نهائي للتقارير الرقابية الشهرية.");
    }

    /**
     * شاشة إصدار وطباعة خطابات الصرف الموجهة (بناءً على الديباجات المعتمدة من الإعدادات فقط)
     */
    public function index(Request $request): View
    {
        $templates = DisbursementLetterTemplate::getActiveOrdered()->where('is_active', true);
        $selectedTemplate = $request->filled('template_id')
            ? $templates->firstWhere('id', (int) $request->input('template_id'))
            : $templates->first();

        $vouchers = Voucher::with('member')->where('type', 'payment')->latest('voucher_date')->limit(40)->get();
        $operators = FundOperator::orderBy('name')->get();
        $boardMembers = BoardMember::orderBy('name')->get();

        return view('disbursement_letters.index', compact(
            'templates',
            'selectedTemplate',
            'vouchers',
            'operators',
            'boardMembers'
        ));
    }

    /**
     * طباعة خطاب الصرف الرسمي A4 باستخدام الديباجة المضبوطة في الإعدادات
     */
    public function print(Request $request): View
    {
        $validated = $request->validate([
            'template_id' => 'required|exists:disbursement_letter_templates,id',
            'beneficiary' => 'nullable|string|max:255',
            'amount' => 'nullable|numeric|min:0',
            'period' => 'nullable|string|max:100',
            'reference' => 'nullable|string|max:120',
            'item_name' => 'nullable|string|max:200',
            'letter_date' => 'nullable|date',
            'voucher_id' => 'nullable|exists:vouchers,id',
            'extra_details' => 'nullable|string|max:2000',
        ]);

        $template = DisbursementLetterTemplate::findOrFail($validated['template_id']);
        $voucher = ! empty($validated['voucher_id']) ? Voucher::with('member')->find($validated['voucher_id']) : null;

        $amount = (float) ($validated['amount'] ?? ($voucher?->amount ?? 0));
        $beneficiary = ($validated['beneficiary'] ?? null) ?: ($voucher?->member?->name ?? 'المعني بالصرف');
        $reference = ($validated['reference'] ?? null) ?: ($voucher?->voucher_number ?? 'DOC-' . date('Ymd'));
        $letterDate = ($validated['letter_date'] ?? null) ?: ($voucher?->voucher_date?->format('Y-m-d') ?? date('Y-m-d'));
        $period = ($validated['period'] ?? null) ?: date('m / Y');
        $itemName = ($validated['item_name'] ?? null) ?: $template->name;

        $rendered = $template->renderWithContext([
            'beneficiary' => $beneficiary,
            'amount' => $amount,
            'period' => $period,
            'reference' => $reference,
            'date' => $letterDate,
            'item_name' => $itemName,
        ]);

        $department = match ($template->category) {
            'benefits' => \App\Models\ReportSignature::DEPARTMENT_BENEFITS,
            'loans' => \App\Models\ReportSignature::DEPARTMENT_LOANS,
            default => \App\Models\ReportSignature::DEPARTMENT_VOUCHERS,
        };

        return view('disbursement_letters.print', [
            'template' => $template,
            'rendered' => $rendered,
            'voucher' => $voucher,
            'amount' => $amount,
            'beneficiary' => $beneficiary,
            'reference' => $reference,
            'letterDate' => $letterDate,
            'period' => $period,
            'itemName' => $itemName,
            'extraDetails' => $validated['extra_details'] ?? null,
            'department' => $department,
        ]);
    }
}
