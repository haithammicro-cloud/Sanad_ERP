<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Enforce strict restrictOnDelete on journal_entry_lines foreign keys
     * to protect financial audit history per AGENTS.md §2.A.4 & SEC-07.
     */
    public function up(): void
    {
        if (! Schema::hasTable('journal_entry_lines')) {
            return;
        }

        $driver = DB::getDriverName();
        if ($driver === 'sqlite') {
            return;
        }

        Schema::table('journal_entry_lines', function (Blueprint $table) {
            try {
                $table->dropForeign(['journal_entry_id']);
            } catch (Throwable $e) {
                // Ignore if constraint does not exist
            }

            try {
                $table->dropForeign(['account_id']);
            } catch (Throwable $e) {
                // Ignore if constraint does not exist
            }
        });

        Schema::table('journal_entry_lines', function (Blueprint $table) {
            $table->foreign('journal_entry_id')->references('id')->on('journal_entries')->restrictOnDelete();
            $table->foreign('account_id')->references('id')->on('accounts')->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('journal_entry_lines')) {
            return;
        }

        $driver = DB::getDriverName();
        if ($driver === 'sqlite') {
            return;
        }

        Schema::table('journal_entry_lines', function (Blueprint $table) {
            try {
                $table->dropForeign(['journal_entry_id']);
            } catch (Throwable $e) {
                // Ignore if constraint does not exist
            }

            try {
                $table->dropForeign(['account_id']);
            } catch (Throwable $e) {
                // Ignore if constraint does not exist
            }
        });

        Schema::table('journal_entry_lines', function (Blueprint $table) {
            $table->foreign('journal_entry_id')->references('id')->on('journal_entries')->onDelete('cascade');
            $table->foreign('account_id')->references('id')->on('accounts')->onDelete('cascade');
        });
    }
};
