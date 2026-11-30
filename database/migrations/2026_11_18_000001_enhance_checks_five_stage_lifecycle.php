<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('checks', function (Blueprint $table) {
            if (! Schema::hasColumn('checks', 'approved_by')) {
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('checks', 'approved_at')) {
                $table->dateTime('approved_at')->nullable();
            }
            if (! Schema::hasColumn('checks', 'approval_notes')) {
                $table->text('approval_notes')->nullable();
            }
            if (! Schema::hasColumn('checks', 'delivered_by')) {
                $table->foreignId('delivered_by')->nullable()->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('checks', 'delivery_reference')) {
                $table->string('delivery_reference')->nullable();
            }
            if (! Schema::hasColumn('checks', 'delivery_notes')) {
                $table->text('delivery_notes')->nullable();
            }
            if (! Schema::hasColumn('checks', 'bank_statement_line_id')) {
                $table->foreignId('bank_statement_line_id')->nullable()->constrained('bank_statement_lines')->nullOnDelete();
            }
            if (! Schema::hasColumn('checks', 'bank_reviewed_by')) {
                $table->foreignId('bank_reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('checks', 'bank_reviewed_at')) {
                $table->dateTime('bank_reviewed_at')->nullable();
            }
            if (! Schema::hasColumn('checks', 'bank_review_notes')) {
                $table->text('bank_review_notes')->nullable();
            }
            if (! Schema::hasColumn('checks', 'cleared_by')) {
                $table->foreignId('cleared_by')->nullable()->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('checks', 'cleared_at')) {
                $table->dateTime('cleared_at')->nullable();
            }
            if (! Schema::hasColumn('checks', 'returned_by')) {
                $table->foreignId('returned_by')->nullable()->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('checks', 'returned_at')) {
                $table->dateTime('returned_at')->nullable();
            }
            if (! Schema::hasColumn('checks', 'return_reason')) {
                $table->text('return_reason')->nullable();
            }
            if (! Schema::hasColumn('checks', 'return_stage')) {
                $table->string('return_stage')->nullable();
            }
            if (! Schema::hasColumn('checks', 'reversal_journal_entry_id')) {
                $table->foreignId('reversal_journal_entry_id')->nullable()->constrained('journal_entries')->nullOnDelete();
            }
        });

        if (Schema::hasTable('bank_statement_lines')) {
            Schema::table('bank_statement_lines', function (Blueprint $table) {
                if (! Schema::hasColumn('bank_statement_lines', 'check_id')) {
                    $table->foreignId('check_id')->nullable()->constrained('checks')->nullOnDelete();
                }
            });
        }
    }

    public function down(): void
    {
        Schema::table('checks', function (Blueprint $table) {
            $foreignKeys = [
                'approved_by',
                'delivered_by',
                'bank_statement_line_id',
                'bank_reviewed_by',
                'cleared_by',
                'returned_by',
                'reversal_journal_entry_id',
            ];
            foreach ($foreignKeys as $fk) {
                if (Schema::hasColumn('checks', $fk)) {
                    $table->dropConstrainedForeignId($fk);
                }
            }

            $columns = [
                'approved_at',
                'approval_notes',
                'delivery_reference',
                'delivery_notes',
                'bank_reviewed_at',
                'bank_review_notes',
                'cleared_at',
                'returned_at',
                'return_reason',
                'return_stage',
            ];
            foreach ($columns as $col) {
                if (Schema::hasColumn('checks', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        if (Schema::hasTable('bank_statement_lines') && Schema::hasColumn('bank_statement_lines', 'check_id')) {
            Schema::table('bank_statement_lines', function (Blueprint $table) {
                $table->dropConstrainedForeignId('check_id');
            });
        }
    }
};
