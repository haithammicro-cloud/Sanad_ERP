<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Entity;
use App\Models\Member;
use App\Models\MemberCareerMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MemberCareerMovementController extends Controller
{
    public function store(Request $request, Member $member)
    {
        $validated = $request->validate([
            'movement_type' => 'required|string|in:secondment,secondment_end,deputation,deputation_end,unpaid_leave,unpaid_leave_end,transfer,promotion',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'from_entity_id' => 'nullable|exists:entities,id',
            'to_entity_id' => 'nullable|exists:entities,id',
            'destination_entity' => 'nullable|string|max:255',
            'from_department_id' => 'nullable|exists:departments,id',
            'to_department_id' => 'nullable|exists:departments,id',
            'contribution_percentage' => 'nullable|numeric|min:0|max:100',
            'financial_impact_type' => 'nullable|string|in:normal_member_share,full_share,custom_rate,custom_percentage,standard,exempt',
            'notes' => 'nullable|string|max:1000',
        ]);

        // 1. قواعد وضوابط صحة النقل والانتداب وحوكمة الجهات الداخلية والخارجية
        if (in_array($validated['movement_type'], ['secondment', 'deputation'])) {
            if (! empty($validated['to_entity_id'])) {
                $targetEntity = Entity::find($validated['to_entity_id']);
                if ($targetEntity && $targetEntity->isInternal()) {
                    return back()->withInput()->withErrors([
                        'to_entity_id' => 'الانتداب والإعارة مسموح بهما حصراً للجهات الخارجية (خارج الهيئة). للنقل الداخلي بين قطاعات الهيئة يرجى اختيار (نقل بين الإدارات / القطاعات).',
                    ]);
                }
            }
        } elseif ($validated['movement_type'] === 'transfer') {
            if (! empty($validated['to_entity_id'])) {
                $targetEntity = Entity::find($validated['to_entity_id']);
                if ($targetEntity && $targetEntity->isExternal()) {
                    return back()->withInput()->withErrors([
                        'to_entity_id' => 'النقل مسموح به فقط بين القطاعات والإدارات الداخلية للهيئة. للانتقال لجهة خارجية يرجى اختيار (ندب) أو (إعارة).',
                    ]);
                }
            }
        }

        // 2. التحقق من أن الإدارة المنقول إليها تتبع الجهة المحددة حصراً لمنع التضارب
        if (! empty($validated['to_entity_id']) && ! empty($validated['to_department_id'])) {
            $deptMatchesEntity = Department::where('id', $validated['to_department_id'])
                ->where('entity_id', $validated['to_entity_id'])
                ->exists();

            if (! $deptMatchesEntity) {
                return back()->withInput()->withErrors([
                    'to_department_id' => 'الإدارة المختارة لا تتبع الجهة المحددة.',
                ]);
            }
        }

        DB::transaction(function () use ($member, $validated) {
            $validated['member_id'] = $member->id;
            $validated['created_by'] = auth()->id();

            // ملء اسم الجهة تلقائياً في حال تحديد معرف الجهة المسجلة
            if (! empty($validated['to_entity_id'])) {
                $toEntity = Entity::find($validated['to_entity_id']);
                if ($toEntity && empty($validated['destination_entity'])) {
                    $validated['destination_entity'] = $toEntity->name;
                }
            }

            // في حال عدم إدخال نسبة الاستقطاع في حالات الإعارة / الإجازة / الانتداب، احتسابها تلقائياً بحسب الفئة العمرية
            if (empty($validated['contribution_percentage']) && in_array($validated['movement_type'], ['secondment', 'unpaid_leave', 'deputation'])) {
                $rateInfo = $member->getDeductionRateAsOf($validated['start_date'], true);
                $validated['contribution_percentage'] = $rateInfo['percentage'];
            }

            if (($validated['financial_impact_type'] ?? '') === 'custom_percentage') {
                $validated['financial_impact_type'] = 'custom_rate';
            } elseif (($validated['financial_impact_type'] ?? '') === 'standard') {
                $validated['financial_impact_type'] = 'normal_member_share';
            }

            MemberCareerMovement::create($validated);

            // تطبيق الأثر الوظيفي والمالي على العضو فورياً
            $memberUpdates = [];

            if (in_array($validated['movement_type'], ['secondment', 'unpaid_leave', 'deputation'])) {
                $memberUpdates['is_seconded'] = true;
            } elseif (in_array($validated['movement_type'], ['secondment_end', 'unpaid_leave_end', 'deputation_end'])) {
                $memberUpdates['is_seconded'] = false;
                // إغلاق أي إعارة أو إجازة أو انتداب سابق مفتوح
                $member->careerMovements()
                    ->whereIn('movement_type', ['secondment', 'unpaid_leave', 'deputation'])
                    ->where(function ($q) use ($validated) {
                        $q->whereNull('end_date')
                            ->orWhere('end_date', '>', $validated['start_date']);
                    })
                    ->update(['end_date' => $validated['start_date']]);
            }

            if (! empty($validated['to_entity_id'])) {
                $memberUpdates['entity_id'] = $validated['to_entity_id'];
                $toEntity = Entity::find($validated['to_entity_id']);
                if ($toEntity) {
                    $memberUpdates['organization'] = $toEntity->name;
                }
            }
            if (! empty($validated['to_department_id'])) {
                $memberUpdates['department_id'] = $validated['to_department_id'];
                $toDept = Department::find($validated['to_department_id']);
                if ($toDept) {
                    $memberUpdates['department'] = $toDept->name;
                }
            }

            if (! empty($memberUpdates)) {
                $member->update($memberUpdates);
            }
        });

        return back()->with('success', 'تم تسجيل الحركة الوظيفية وتحديث الجهة والإدارة والوضع المالي والاستقطاع للعضو بنجاح.');
    }

    public function destroy(MemberCareerMovement $movement)
    {
        $member = $movement->member;

        DB::transaction(function () use ($member, $movement) {
            $movement->delete();

            // إعادة ضبط حالة الإعارة / الإجازة والجهة والإدارة بناء على آخر حركة متبقية
            $lastMovement = $member->careerMovements()
                ->latest('start_date')
                ->first();

            if ($lastMovement) {
                $updates = [
                    'is_seconded' => in_array($lastMovement->movement_type, ['secondment', 'unpaid_leave', 'deputation']),
                ];
                if ($lastMovement->to_entity_id) {
                    $updates['entity_id'] = $lastMovement->to_entity_id;
                    $ent = Entity::find($lastMovement->to_entity_id);
                    if ($ent) {
                        $updates['organization'] = $ent->name;
                    }
                }
                if ($lastMovement->to_department_id) {
                    $updates['department_id'] = $lastMovement->to_department_id;
                    $dept = Department::find($lastMovement->to_department_id);
                    if ($dept) {
                        $updates['department'] = $dept->name;
                    }
                }
                $member->update($updates);
            } else {
                $member->update(['is_seconded' => false]);
            }
        });

        return back()->with('success', 'تم حذف السجل الوظيفي وتحديث بيانات العضو بنجاح.');
    }
}
