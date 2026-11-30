<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. إضافة حقول شجرة التبعية والنسب والحوكمة لجدول أجور الأعضاء
        Schema::table('member_salaries', function (Blueprint $table) {
            if (! Schema::hasColumn('member_salaries', 'salary_update_id')) {
                $table->foreignId('salary_update_id')
                    ->nullable()
                    ->after('member_id')
                    ->constrained('salary_updates')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('member_salaries', 'parent_salary_id')) {
                $table->foreignId('parent_salary_id')
                    ->nullable()
                    ->after('salary_update_id')
                    ->constrained('member_salaries')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('member_salaries', 'derivation_type')) {
                $table->string('derivation_type', 30)
                    ->default('absolute')
                    ->after('basic_salary')
                    ->comment('absolute (أصيل قطعي), percentage (نسبة مئوية من سابق), flat_increase (زيادة مقطوعة), compound (نسبة + مقطوع)');
            }

            if (! Schema::hasColumn('member_salaries', 'derivation_rate')) {
                $table->decimal('derivation_rate', 8, 4)
                    ->nullable()
                    ->after('derivation_type')
                    ->comment('نسبة الزيادة المطبقة مثل 7.00%');
            }

            if (! Schema::hasColumn('member_salaries', 'derivation_amount')) {
                $table->decimal('derivation_amount', 12, 4)
                    ->nullable()
                    ->after('derivation_rate')
                    ->comment('المبلغ المقطوع المضاف إن وجد');
            }

            if (! Schema::hasColumn('member_salaries', 'is_locked_by_settlement')) {
                $table->boolean('is_locked_by_settlement')
                    ->default(false)
                    ->after('notes')
                    ->comment('هل تم تجميد هذا الأجر لاعتماد صرف ميزة تأمينية عليه؟');
            }

            if (! Schema::hasColumn('member_salaries', 'lock_reason')) {
                $table->string('lock_reason', 255)
                    ->nullable()
                    ->after('is_locked_by_settlement')
                    ->comment('سبب تجميد الأجر ورقم المطالبة');
            }
        });

        // 2. إضافة حقول النسب والربط بين دفعات الأجور العامة
        Schema::table('salary_updates', function (Blueprint $table) {
            if (! Schema::hasColumn('salary_updates', 'base_salary_update_id')) {
                $table->foreignId('base_salary_update_id')
                    ->nullable()
                    ->after('id')
                    ->constrained('salary_updates')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('salary_updates', 'derivation_type')) {
                $table->string('derivation_type', 30)
                    ->default('absolute');
            }

            if (! Schema::hasColumn('salary_updates', 'status')) {
                $table->string('status', 30)
                    ->default('active')
                    ->comment('active, archived');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('salary_updates', function (Blueprint $table) {
            if (Schema::hasColumn('salary_updates', 'base_salary_update_id')) {
                $table->dropForeign(['base_salary_update_id']);
                $table->dropColumn('base_salary_update_id');
            }
            if (Schema::hasColumn('salary_updates', 'derivation_type')) {
                $table->dropColumn('derivation_type');
            }
            if (Schema::hasColumn('salary_updates', 'status')) {
                $table->dropColumn('status');
            }
        });

        Schema::table('member_salaries', function (Blueprint $table) {
            if (Schema::hasColumn('member_salaries', 'salary_update_id')) {
                $table->dropForeign(['salary_update_id']);
                $table->dropColumn('salary_update_id');
            }
            if (Schema::hasColumn('member_salaries', 'parent_salary_id')) {
                $table->dropForeign(['parent_salary_id']);
                $table->dropColumn('parent_salary_id');
            }
            if (Schema::hasColumn('member_salaries', 'derivation_type')) {
                $table->dropColumn('derivation_type');
            }
            if (Schema::hasColumn('member_salaries', 'derivation_rate')) {
                $table->dropColumn('derivation_rate');
            }
            if (Schema::hasColumn('member_salaries', 'derivation_amount')) {
                $table->dropColumn('derivation_amount');
            }
            if (Schema::hasColumn('member_salaries', 'is_locked_by_settlement')) {
                $table->dropColumn('is_locked_by_settlement');
            }
            if (Schema::hasColumn('member_salaries', 'lock_reason')) {
                $table->dropColumn('lock_reason');
            }
        });
    }
};
