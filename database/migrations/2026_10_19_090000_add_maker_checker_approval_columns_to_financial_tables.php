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
        if (Schema::hasTable('vouchers')) {
            Schema::table('vouchers', function (Blueprint $table) {
                if (! Schema::hasColumn('vouchers', 'created_by')) {
                    $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                }
                if (! Schema::hasColumn('vouchers', 'approved_by')) {
                    $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                }
                if (! Schema::hasColumn('vouchers', 'approved_at')) {
                    $table->dateTime('approved_at')->nullable();
                }
            });
        }

        if (Schema::hasTable('monthly_subscriptions')) {
            Schema::table('monthly_subscriptions', function (Blueprint $table) {
                if (! Schema::hasColumn('monthly_subscriptions', 'created_by')) {
                    $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                }
                if (! Schema::hasColumn('monthly_subscriptions', 'approved_by')) {
                    $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                }
                if (! Schema::hasColumn('monthly_subscriptions', 'approved_at')) {
                    $table->dateTime('approved_at')->nullable();
                }
            });
        }

        if (Schema::hasTable('salary_updates')) {
            Schema::table('salary_updates', function (Blueprint $table) {
                if (! Schema::hasColumn('salary_updates', 'created_by')) {
                    $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                }
                if (! Schema::hasColumn('salary_updates', 'approved_by')) {
                    $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                }
                if (! Schema::hasColumn('salary_updates', 'approved_at')) {
                    $table->dateTime('approved_at')->nullable();
                }
            });
        }

        if (Schema::hasTable('journal_entries')) {
            Schema::table('journal_entries', function (Blueprint $table) {
                if (! Schema::hasColumn('journal_entries', 'approved_by')) {
                    $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                }
                if (! Schema::hasColumn('journal_entries', 'approved_at')) {
                    $table->dateTime('approved_at')->nullable();
                }
            });
        }

        if (Schema::hasTable('monthly_closings')) {
            Schema::table('monthly_closings', function (Blueprint $table) {
                if (! Schema::hasColumn('monthly_closings', 'created_by')) {
                    $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                }
                if (! Schema::hasColumn('monthly_closings', 'approved_by')) {
                    $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                }
                if (! Schema::hasColumn('monthly_closings', 'approved_at')) {
                    $table->dateTime('approved_at')->nullable();
                }
            });
        }
        if (Schema::hasTable('checks')) {
            Schema::table('checks', function (Blueprint $table) {
                if (! Schema::hasColumn('checks', 'created_by')) {
                    $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                }
            });
        }

        if (! Schema::hasTable('payroll_reconciliation_batches')) {
            Schema::create('payroll_reconciliation_batches', function (Blueprint $table) {
                $table->id();
                $table->string('batch_uuid', 64)->unique();
                $table->unsignedSmallInteger('year');
                $table->unsignedTinyInteger('month');
                $table->string('stream', 50)->default('all');
                $table->foreignId('subscription_type_id')->nullable()->constrained('subscription_types')->nullOnDelete();
                $table->foreignId('subscription_detail_id')->nullable()->constrained('subscription_details')->nullOnDelete();
                $table->string('payment_reference', 100)->nullable();
                $table->json('summary')->nullable();
                $table->longText('reconciliation_data')->nullable();
                $table->json('unidentified_rows')->nullable();
                $table->string('status', 30)->default('previewed');
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->dateTime('approved_at')->nullable();
                $table->foreignId('voucher_id')->nullable()->constrained('vouchers')->nullOnDelete();
                $table->foreignId('journal_entry_id')->nullable()->constrained('journal_entries')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payroll_reconciliation_batches');

        if (DB::getDriverName() !== 'sqlite') {
            if (Schema::hasTable('checks') && Schema::hasColumn('checks', 'created_by')) {
                Schema::table('checks', function (Blueprint $table) {
                    $table->dropConstrainedForeignId('created_by');
                });
            }

            if (Schema::hasTable('monthly_closings')) {
                Schema::table('monthly_closings', function (Blueprint $table) {
                    $table->dropConstrainedForeignId('created_by');
                    $table->dropConstrainedForeignId('approved_by');
                    $table->dropColumn('approved_at');
                });
            }

            if (Schema::hasTable('journal_entries')) {
                Schema::table('journal_entries', function (Blueprint $table) {
                    $table->dropConstrainedForeignId('approved_by');
                    $table->dropColumn('approved_at');
                });
            }

            if (Schema::hasTable('salary_updates')) {
                Schema::table('salary_updates', function (Blueprint $table) {
                    $table->dropConstrainedForeignId('created_by');
                    $table->dropConstrainedForeignId('approved_by');
                    $table->dropColumn('approved_at');
                });
            }

            if (Schema::hasTable('monthly_subscriptions')) {
                Schema::table('monthly_subscriptions', function (Blueprint $table) {
                    $table->dropConstrainedForeignId('created_by');
                    $table->dropConstrainedForeignId('approved_by');
                    $table->dropColumn('approved_at');
                });
            }

            if (Schema::hasTable('vouchers')) {
                Schema::table('vouchers', function (Blueprint $table) {
                    $table->dropConstrainedForeignId('created_by');
                    $table->dropConstrainedForeignId('approved_by');
                    $table->dropColumn('approved_at');
                });
            }
        }
    }
};
