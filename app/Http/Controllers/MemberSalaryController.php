<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\MemberSalary;
use App\Services\SalaryCascadingService;
use Illuminate\Http\Request;

class MemberSalaryController extends Controller
{
    public function index(Member $member)
    {
        $salaries = $member->salaries()
            ->orderByRaw('COALESCE(effective_from, effective_date) desc')
            ->orderBy('id', 'desc')
            ->get();

        return view('members.salaries.index', compact('member', 'salaries'));
    }

    public function store(Request $request, Member $member)
    {
        $request->validate([
            'basic_salary' => 'required|numeric|min:0',
            'effective_from' => 'required|date',
            'effective_to' => 'nullable|date',
            'reason' => 'nullable|string|max:255',
        ]);

        // حفظ الأجر الجديد
        $member->salaries()->create([
            'basic_salary' => $request->basic_salary,
            'effective_from' => $request->effective_from,
            'effective_date' => $request->effective_from,
            'effective_to' => $request->effective_to,
            'salary_date' => now()->format('Y-m-d'),
            'reason' => $request->reason,
            'notes' => $request->reason,
        ]);

        // إعادة ضبط ومعايرة فترات السريان تسلسلياً للعضو تلقائياً
        MemberSalary::recalibrateTimelineForMember($member->id);

        $redirectTo = $this->sanitizeRedirectTo($request->input('redirect_to'));
        if ($redirectTo) {
            return redirect($redirectTo)->with('success', 'تم إضافة الأجر الوظيفي الجديد ومعايرة فترات السريان بنجاح.');
        }

        return redirect()->route('members.salaries.index', $member->id)
            ->with('success', 'تم إضافة الأجر الوظيفي الجديد ومعايرة فترات السريان بنجاح.');
    }

    public function update(Request $request, $salaryId, SalaryCascadingService $cascadingService)
    {
        $request->validate([
            'basic_salary' => 'required|numeric|min:0',
            'effective_from' => 'required|date',
            'effective_to' => 'nullable|date',
            'reason' => 'nullable|string|max:255',
        ]);

        $salary = MemberSalary::findOrFail($salaryId);

        // حظر أمني لائحى: منع تعديل الأجر المجمد لاعتماد صرف ميزة سابقة
        if ($salary->is_locked_by_settlement) {
            return back()->withErrors(['error' => 'حظر أمني: لا يجوز تعديل هذا الأجر الوظيفي مباشرة؛ لأنه مجمد ومقفل لاعتماد صرف ميزة تأمينية سابقة للعضو (' . ($salary->lock_reason ?: 'تسوية ميزة') . '). يجب إجراء تسوية فروق أو استرداد مديونية رسمية.']);
        }

        $oldAmount = (float) $salary->basic_salary;
        $newAmount = (float) $request->basic_salary;

        $salary->update([
            'basic_salary' => $newAmount,
            'effective_from' => $request->effective_from,
            'effective_date' => $request->effective_from,
            'effective_to' => $request->effective_to,
            'reason' => $request->reason,
            'notes' => $request->reason,
        ]);

        $memberId = $salary->member_id;
        $cascadingChanges = [];

        // في حال تغيرت القيمة وكان للأجر أجور لاحقة منسبة -> تشغيل محرك المعايرة المتسلسلة التلقائية
        if (abs($newAmount - $oldAmount) > 0.001) {
            $cascadingChanges = $cascadingService->recalibrateCascadingSalaries($salary);
        }

        // إذا لم يُدخل المستخدم تاريخ انتهاء سريان يدوي، يتم إعادة احتساب وضبط الفترات تسلسلياً تلقائياً
        if (empty($request->effective_to)) {
            MemberSalary::recalibrateTimelineForMember($memberId);
        } else {
            // تحديث الأجر الأساسي للعضو ليتطابق مع أحدث أجر ساري حتى تاريخ اليوم (وليس المستقبلي)
            $today = date('Y-m-d');
            $latest = MemberSalary::where('member_id', $memberId)
                ->where(function ($q) use ($today) {
                    $q->whereDate('effective_from', '<=', $today)
                        ->orWhere(function ($sub) use ($today) {
                            $sub->whereNull('effective_from')
                                ->whereDate('effective_date', '<=', $today);
                        });
                })
                ->orderByRaw('COALESCE(effective_from, effective_date) desc')
                ->orderBy('id', 'desc')
                ->first();

            if (! $latest) {
                $latest = MemberSalary::where('member_id', $memberId)
                    ->orderByRaw('COALESCE(effective_from, effective_date) asc')
                    ->orderBy('id', 'asc')
                    ->first();
            }

            if ($latest) {
                Member::where('id', $memberId)->update(['basic_salary' => $latest->basic_salary]);
            }
        }

        $msg = 'تم تعديل بيانات وتاريخ سريان الأجر الوظيفي وتصحيح الفترات بنجاح.';
        $updatedCount = count(array_filter($cascadingChanges, fn ($c) => $c['status'] === 'updated'));
        if ($updatedCount > 0) {
            $msg .= " كما تم تطبيق المعايرة المتسلسلة التلقائية وتحديث عدد ({$updatedCount}) أجور لاحقة منسبة منه في شجرة تدرج أجور العضو.";
        }

        $redirectTo = $this->sanitizeRedirectTo($request->input('redirect_to'));
        if ($redirectTo) {
            return redirect($redirectTo)->with('success', $msg);
        }

        return back()->with('success', $msg);
    }

    public function recalibrateTimeline(Member $member)
    {
        MemberSalary::recalibrateTimelineForMember($member->id);

        return back()->with('success', 'تمت إعادة معايرة وضبط فترات سريان الأجور للعضو تسلسلياً بنجاح.');
    }

    public function destroy(Request $request, $salaryId)
    {
        $salary = MemberSalary::findOrFail($salaryId);

        // حظر أمني لائحى: منع حذف الأجر المجمد لاعتماد صرف ميزة سابقة
        if ($salary->is_locked_by_settlement) {
            return back()->withErrors(['error' => 'حظر أمني: لا يجوز حذف هذا الأجر الوظيفي؛ لأنه مجمد ومقفل لاعتماد صرف ميزة تأمينية سابقة للعضو (' . ($salary->lock_reason ?: 'تسوية ميزة') . ').']);
        }

        $memberId = $salary->member_id;

        // فك ارتباط أي أجور فرعية كانت منسبة من هذا الأجر لتحويلها لأجور قطعية مستقلة
        MemberSalary::where('parent_salary_id', $salary->id)->update([
            'parent_salary_id' => null,
            'derivation_type' => 'absolute',
        ]);

        $salary->delete();

        // إعادة ضبط ومعايرة فترات السريان وتحديث الأجر الأساسي بعد الحذف
        MemberSalary::recalibrateTimelineForMember($memberId);

        $redirectTo = $this->sanitizeRedirectTo($request->input('redirect_to'));
        if ($redirectTo) {
            return redirect($redirectTo)->with('success', 'تم حذف سجل الأجر الوظيفي وإعادة معايرة الفترات بنجاح.');
        }

        return redirect()->route('members.salaries.index', $memberId)
            ->with('success', 'تم حذف سجل الأجر الوظيفي وإعادة معايرة الفترات بنجاح.');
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
}
