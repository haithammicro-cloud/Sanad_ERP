<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('board_members') && ! Schema::hasColumn('board_members', 'order_index')) {
            Schema::table('board_members', function (Blueprint $table) {
                $table->unsignedInteger('order_index')->default(0)->after('id')->index();
            });
        }

        if (Schema::hasTable('fund_operators') && ! Schema::hasColumn('fund_operators', 'order_index')) {
            Schema::table('fund_operators', function (Blueprint $table) {
                $table->unsignedInteger('order_index')->default(0)->after('id')->index();
            });
        }

        // تهيئة الترتيب الافتراضي الذكي لأعضاء مجلس الإدارة الحاليين وفق البرتوكول المؤسسي
        if (Schema::hasTable('board_members')) {
            $boardMembers = DB::table('board_members')->get();
            $sorted = $boardMembers->sortBy(function ($m) {
                $pos = $m->position ?? '';
                if (str_contains($pos, 'رئيس مجلس الإدارة') && ! str_contains($pos, 'نائب')) {
                    return 1;
                }
                if (str_contains($pos, 'نائب رئيس')) {
                    return 2;
                }
                if (str_contains($pos, 'أمين الصندوق')) {
                    return 3;
                }
                if (str_contains($pos, 'سكرتير')) {
                    return 4;
                }
                if (str_contains($pos, 'المدير المالي')) {
                    return 5;
                }
                if (str_contains($pos, 'الاستثمار')) {
                    return 6;
                }
                if (str_contains($pos, 'القانونية')) {
                    return 7;
                }

                return 10 + (int) $m->id;
            })->values();

            foreach ($sorted as $idx => $m) {
                DB::table('board_members')->where('id', $m->id)->update(['order_index' => $idx + 1]);
            }
        }

        // تهيئة الترتيب الافتراضي الذكي للقائمين على إدارة الصندوق
        if (Schema::hasTable('fund_operators')) {
            $operators = DB::table('fund_operators')->get();
            $sortedOps = $operators->sortBy(function ($o) {
                $nature = $o->work_nature ?? '';
                if (str_contains($nature, 'مدير تنفيذي') || str_contains($nature, 'تنفيذي')) {
                    return 1;
                }
                if (str_contains($nature, 'المدير المالي') || str_contains($nature, 'مدير المالي')) {
                    return 2;
                }
                if (str_contains($nature, 'المزايا التأمينية') || str_contains($nature, 'القروض')) {
                    return 3;
                }
                if (str_contains($nature, 'الأعضاء') || str_contains($nature, 'الاشتراكات')) {
                    return 4;
                }
                if (str_contains($nature, 'القيود') || str_contains($nature, 'اليومية')) {
                    return 5;
                }
                if (str_contains($nature, 'مراجع')) {
                    return 10 + (int) $o->id;
                }

                return 20 + (int) $o->id;
            })->values();

            foreach ($sortedOps as $idx => $o) {
                DB::table('fund_operators')->where('id', $o->id)->update(['order_index' => $idx + 1]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('board_members') && Schema::hasColumn('board_members', 'order_index')) {
            Schema::table('board_members', function (Blueprint $table) {
                $table->dropColumn('order_index');
            });
        }

        if (Schema::hasTable('fund_operators') && Schema::hasColumn('fund_operators', 'order_index')) {
            Schema::table('fund_operators', function (Blueprint $table) {
                $table->dropColumn('order_index');
            });
        }
    }
};
