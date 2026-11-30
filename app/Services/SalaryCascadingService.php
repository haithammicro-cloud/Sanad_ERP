<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\MemberSalary;
use Illuminate\Support\Facades\DB;

class SalaryCascadingService
{
    /**
     * إعادة معايرة وحساب كافة الأجور اللاحقة المنسبة من أجر تم تعديله تسلسلياً (Cascading Ripple Recalculation)
     *
     * @param  MemberSalary  $modifiedSalary  سجل الأجر المعدل الأساسي
     * @param  bool  $dryRun  إذا كانت true لا يتم حفظ التعديلات بل إرجاع تقرير محاكاة
     * @return array تقرير بكافة السجلات التي تم (أو سيتم) تعديلها وقيمها السابقة والجديدة
     */
    public function recalibrateCascadingSalaries(MemberSalary $modifiedSalary, bool $dryRun = false): array
    {
        $changes = [];

        DB::transaction(function () use ($modifiedSalary, $dryRun, &$changes) {
            $this->cascadeRecalibrateNode($modifiedSalary, $dryRun, $changes);

            if (! $dryRun && count($changes) > 0) {
                // إعادة معايرة وتحديث السجل الزمني للعضو وتحديث basic_salary في جدول members
                MemberSalary::recalibrateTimelineForMember($modifiedSalary->member_id);

                // توثيق العملية الجنائية في AuditLog
                AuditLog::create([
                    'user_id' => auth()->id() ?? 1,
                    'action' => 'salary_cascading_recalibration',
                    'model_type' => MemberSalary::class,
                    'model_id' => $modifiedSalary->id,
                    'old_values' => ['modified_parent_id' => $modifiedSalary->id],
                    'new_values' => [
                        'recalibrated_descendants_count' => count($changes),
                        'changes' => $changes,
                    ],
                    'ip_address' => request()?->ip() ?? '127.0.0.1',
                    'user_agent' => request()?->userAgent() ?? 'System / Console',
                ]);
            }
        });

        return $changes;
    }

    /**
     * حساب وتحديث العقد التابعة لشجرة الأجر بشكل تكراري (Recursive Traversal)
     */
    protected function cascadeRecalibrateNode(MemberSalary $parentSalary, bool $dryRun, array &$changes): void
    {
        // جلب الأجور المشتقة مباشرة من هذا الأجر
        $children = MemberSalary::where('parent_salary_id', $parentSalary->id)
            ->where('member_id', $parentSalary->member_id)
            ->orderBy('salary_date', 'asc')
            ->get();

        foreach ($children as $child) {
            $oldAmount = (float) $child->basic_salary;

            // إذا كان الأجر مجمداً لاعتماد صرف ميزة تأمينية سابقة
            if ($child->is_locked_by_settlement) {
                $changes[] = [
                    'salary_id' => $child->id,
                    'title' => $child->title,
                    'salary_date' => $child->salary_date?->format('Y-m-d'),
                    'old_amount' => $oldAmount,
                    'new_amount' => $oldAmount,
                    'diff' => 0.0,
                    'derivation_label' => $child->derivation_label,
                    'status' => 'locked_skipped',
                    'notice' => 'تم تجاوز هذا الأجر لأنه مجمد بموجب مطالبة صرف ميزة تأمينية سابقة (' . ($child->lock_reason ?: 'تسوية ميزة') . ')',
                ];
                continue;
            }

            // احتساب القيمة الجديدة بناءً على أجر الأب الجديد ومعادلة الاشتقاق
            $newAmount = $child->calculateDerivedAmount($parentSalary->basic_salary);
            $diff = round($newAmount - $oldAmount, 2);

            if (! $dryRun) {
                $child->updateQuietly([
                    'basic_salary' => $newAmount,
                ]);
            }

            $changes[] = [
                'salary_id' => $child->id,
                'title' => $child->title,
                'salary_date' => $child->salary_date?->format('Y-m-d'),
                'old_amount' => $oldAmount,
                'new_amount' => $newAmount,
                'diff' => $diff,
                'derivation_label' => $child->derivation_label,
                'status' => 'updated',
                'notice' => "تم التحديث آلياً استناداً لزيادة الأجر الأب ({$parentSalary->basic_salary})",
            ];

            // التكرار الشلالي للأبناء والأحفاد (Cascading down the family tree)
            $this->cascadeRecalibrateNode($child, $dryRun, $changes);
        }
    }

    /**
     * حصر وتعداد الأجور اللاحقة المنسبة من هذا الأجر (للتنبيه المسبق قبل التعديل)
     */
    public function countDerivedDescendants(MemberSalary $salary): int
    {
        $count = 0;
        $this->countRecursive($salary, $count);
        return $count;
    }

    protected function countRecursive(MemberSalary $parent, int &$count): void
    {
        $children = MemberSalary::where('parent_salary_id', $parent->id)->get();
        $count += $children->count();

        foreach ($children as $child) {
            $this->countRecursive($child, $count);
        }
    }
}
