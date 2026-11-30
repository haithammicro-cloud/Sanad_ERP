<?php

use App\Models\BoardMember;
use App\Models\FundOperator;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('management_allowance_assignments') && ! Schema::hasColumn('management_allowance_assignments', 'sort_order')) {
            Schema::table('management_allowance_assignments', function (Blueprint $table) {
                $table->unsignedInteger('sort_order')->default(0)->after('management_allowance_id')->index();
            });
        }

        // تهيئة الترتيب المبدئي للتكليفات القائمة استناداً لترتيب القائمين بالإدارة / مجلس الإدارة ثم رقم السجل
        $assignmentSortMap = [];
        if (Schema::hasTable('management_allowance_assignments')) {
            $fundOrderMap = Schema::hasTable('fund_operators')
                ? DB::table('fund_operators')->pluck('order_index', 'id')->all()
                : [];
            $boardOrderMap = Schema::hasTable('board_members')
                ? DB::table('board_members')->pluck('order_index', 'id')->all()
                : [];

            $assignmentsByAllowance = DB::table('management_allowance_assignments')
                ->get()
                ->groupBy('management_allowance_id');

            foreach ($assignmentsByAllowance as $group) {
                $sorted = $group->sortBy(function ($asgn) use ($fundOrderMap, $boardOrderMap) {
                    $entityOrder = 0;
                    if ($asgn->assignable_type === FundOperator::class) {
                        $entityOrder = (int) ($fundOrderMap[$asgn->assignable_id] ?? 0);
                    } elseif ($asgn->assignable_type === BoardMember::class) {
                        $entityOrder = (int) ($boardOrderMap[$asgn->assignable_id] ?? 0);
                    }

                    $primary = $entityOrder > 0 ? $entityOrder : 9999;

                    return [$primary, (int) $asgn->id];
                })->values();

                foreach ($sorted as $idx => $asgn) {
                    $order = $idx + 1;
                    DB::table('management_allowance_assignments')
                        ->where('id', $asgn->id)
                        ->update(['sort_order' => $order]);
                    $assignmentSortMap[(int) $asgn->id] = $order;
                }
            }
        }

        // مزامنة الترتيب المبدئي داخل لقطات الدفعات القائمة دون المساس بالمبالغ أو القيود
        if (Schema::hasTable('management_allowance_batches')) {
            $batches = DB::table('management_allowance_batches')->get(['id', 'items_snapshot']);
            foreach ($batches as $batch) {
                if (empty($batch->items_snapshot)) {
                    continue;
                }

                $items = is_string($batch->items_snapshot)
                    ? json_decode($batch->items_snapshot, true)
                    : (array) $batch->items_snapshot;

                if (! is_array($items) || empty($items)) {
                    continue;
                }

                $indexed = [];
                foreach ($items as $origIdx => $item) {
                    $asgnId = (int) ($item['assignment_id'] ?? 0);
                    $sortOrder = (int) ($item['sort_order'] ?? ($assignmentSortMap[$asgnId] ?? ($origIdx + 1)));
                    $item['sort_order'] = $sortOrder;
                    $indexed[] = [
                        'sort' => $sortOrder,
                        'orig' => $origIdx,
                        'item' => $item,
                    ];
                }

                usort($indexed, fn ($a, $b) => [$a['sort'], $a['orig']] <=> [$b['sort'], $b['orig']]);

                $normalized = [];
                foreach ($indexed as $idx => $entry) {
                    $item = $entry['item'];
                    $item['sort_order'] = $idx + 1;
                    $normalized[] = $item;
                }

                DB::table('management_allowance_batches')
                    ->where('id', $batch->id)
                    ->update(['items_snapshot' => json_encode($normalized, JSON_UNESCAPED_UNICODE)]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('management_allowance_assignments') && Schema::hasColumn('management_allowance_assignments', 'sort_order')) {
            Schema::table('management_allowance_assignments', function (Blueprint $table) {
                $table->dropColumn('sort_order');
            });
        }
    }
};
