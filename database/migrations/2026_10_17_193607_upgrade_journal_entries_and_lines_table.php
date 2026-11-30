<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * T-38: تحويل المفاتيح الأجنبية إلى restrictOnDelete لمنع الحذف المتتالي للحسابات والقيود
     * T-39: إضافة حقول القيد العكسي وحالته ورقم السند
     * T-40: إضافة قيد التحقق CHECK لمنع المبالغ السالبة والأسطر مزدوجة الطرفين
     * T-41: رفع الدقة الحسابية للأسطر إلى DECIMAL(18, 4)
     */
    public function up(): void
    {
        // 1. تحديث جدول رؤوس القيود journal_entries (T-39)
        if (Schema::hasTable('journal_entries')) {
            Schema::table('journal_entries', function (Blueprint $table) {
                if (! Schema::hasColumn('journal_entries', 'status')) {
                    $table->string('status', 20)->default('posted')->after('description');
                    $table->index('status');
                }
                if (! Schema::hasColumn('journal_entries', 'reference_number')) {
                    $table->string('reference_number', 50)->nullable()->unique()->after('status');
                }
                if (! Schema::hasColumn('journal_entries', 'reversal_of_id')) {
                    $table->foreignId('reversal_of_id')
                        ->nullable()
                        ->after('reference_id')
                        ->constrained('journal_entries')
                        ->nullOnDelete();
                }
                if (! Schema::hasColumn('journal_entries', 'reversed_by_id')) {
                    $table->foreignId('reversed_by_id')
                        ->nullable()
                        ->after('reversal_of_id')
                        ->constrained('journal_entries')
                        ->nullOnDelete();
                }
                if (! Schema::hasColumn('journal_entries', 'reversal_reason')) {
                    $table->text('reversal_reason')->nullable()->after('reversed_by_id');
                }

                $table->index(['reference_type', 'reference_id'], 'idx_je_ref_type_id');
            });
        }

        // 2. تحديث جدول أسطر القيود journal_entry_lines (T-38, T-40, T-41)
        if (Schema::hasTable('journal_entry_lines')) {
            Schema::table('journal_entry_lines', function (Blueprint $table) {
                $table->decimal('debit', 18, 4)->default(0)->change();
                $table->decimal('credit', 18, 4)->default(0)->change();
            });

            $driver = DB::getDriverName();
            if ($driver === 'mysql') {
                // إسقاط القيود القديمة ذات onDelete('cascade') وإعادة بنائها بـ restrictOnDelete (T-38)
                try {
                    Schema::table('journal_entry_lines', function (Blueprint $table) {
                        $table->dropForeign(['journal_entry_id']);
                        $table->dropForeign(['account_id']);
                    });

                    Schema::table('journal_entry_lines', function (Blueprint $table) {
                        $table->foreign('journal_entry_id')->references('id')->on('journal_entries')->restrictOnDelete();
                        $table->foreign('account_id')->references('id')->on('accounts')->restrictOnDelete();
                    });
                } catch (Throwable $e) {
                    // تجاوز في حال كانت الأسماء مختلفة أو تم تطبيقها مسبقاً
                }

                // إضافة قيد التحقق CHECK على المدين والدائن (T-40)
                try {
                    DB::statement('ALTER TABLE `journal_entry_lines` ADD CONSTRAINT `chk_jel_amounts_valid` CHECK (`debit` >= 0 AND `credit` >= 0 AND NOT (`debit` > 0 AND `credit` > 0))');
                } catch (Throwable $e) {
                    // تجاوز في حال وجود القيد مسبقاً
                }
            }
        }

        // 3. تحديث قيد الأب في جدول الحسابات accounts (T-38)
        if (Schema::hasTable('accounts')) {
            $driver = DB::getDriverName();
            if ($driver === 'mysql') {
                try {
                    Schema::table('accounts', function (Blueprint $table) {
                        $table->dropForeign(['parent_id']);
                    });
                    Schema::table('accounts', function (Blueprint $table) {
                        $table->foreign('parent_id')->references('id')->on('accounts')->restrictOnDelete();
                    });
                } catch (Throwable $e) {
                    // تجاوز في حال تم تطبيقها
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('journal_entries')) {
            Schema::table('journal_entries', function (Blueprint $table) {
                if (Schema::hasColumn('journal_entries', 'reversal_of_id')) {
                    $table->dropForeign(['reversal_of_id']);
                }
                if (Schema::hasColumn('journal_entries', 'reversed_by_id')) {
                    $table->dropForeign(['reversed_by_id']);
                }
                $table->dropIndex('idx_je_ref_type_id');
                $table->dropColumn(['status', 'reference_number', 'reversal_of_id', 'reversed_by_id', 'reversal_reason']);
            });
        }
    }
};
