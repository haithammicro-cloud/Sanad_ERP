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
        // 1. جدول ربط وتصنيف الحسابات بالقوائم المالية
        if (! Schema::hasTable('account_report_mappings')) {
            Schema::create('account_report_mappings', function (Blueprint $table) {
                $table->id();
                $table->foreignId('account_id')->constrained('accounts')->cascadeOnDelete();
                $table->string('statement', 50)->comment('balance_sheet | income_statement | cash_flow');
                $table->string('section', 80)->comment('البند أو القسم في القائمة المالية');
                $table->integer('display_order')->default(0)->comment('ترتيب العرض داخل القسم');
                $table->smallInteger('sign')->default(1)->comment('1: موجب، -1: سالب');
                $table->string('notes')->nullable();
                $table->timestamps();

                $table->unique(['account_id', 'statement'], 'uniq_account_statement');
                $table->index(['statement', 'section', 'display_order'], 'idx_statement_section_order');
            });
        }

        // 2. جدول تجميد واعتماد لقطات التقارير المالية
        if (! Schema::hasTable('report_snapshots')) {
            Schema::create('report_snapshots', function (Blueprint $table) {
                $table->id();
                $table->string('report_key', 80);
                $table->string('period_key', 50)->comment('مفتاح الفترة المالية، مثال: 2026 أو 2026-11');
                $table->string('filters_hash', 64);
                $table->longText('payload')->comment('بيانات التقرير المجمدة بصيغة JSON');
                $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('generated_at')->nullable();
                $table->boolean('locked')->default(false)->comment('هل اللقطة معتمدة ومجمدة نهائياً');
                $table->foreignId('locked_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('locked_at')->nullable();
                $table->timestamps();

                $table->unique(['report_key', 'period_key', 'filters_hash'], 'uniq_report_period_hash');
                $table->index(['report_key', 'period_key', 'locked'], 'idx_report_period_locked');
            });
        }

        // 3. فهارس أداء القيود اليومية وحركات الاستثمار
        Schema::table('journal_entries', function (Blueprint $table) {
            $table->index(['status', 'date'], 'idx_je_status_date');
        });

        Schema::table('journal_entry_lines', function (Blueprint $table) {
            $table->index(['account_id', 'journal_entry_id'], 'idx_jel_account_entry');
        });

        Schema::table('investments', function (Blueprint $table) {
            $table->index(['status', 'type', 'start_date'], 'idx_inv_status_type_date');
            $table->index('maturity_date', 'idx_inv_maturity_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('investments', function (Blueprint $table) {
            $table->dropIndex('idx_inv_status_type_date');
            $table->dropIndex('idx_inv_maturity_date');
        });

        Schema::table('journal_entry_lines', function (Blueprint $table) {
            $table->dropIndex('idx_jel_account_entry');
        });

        Schema::table('journal_entries', function (Blueprint $table) {
            $table->dropIndex('idx_je_status_date');
        });

        Schema::dropIfExists('report_snapshots');
        Schema::dropIfExists('account_report_mappings');
    }
};
