<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('checks', function (Blueprint $table) {
            $table->string('national_id', 14)->nullable()->after('beneficiary_name');
            $table->string('relationship', 100)->nullable()->after('national_id');
            $table->text('cancellation_reason')->nullable()->after('status');
            $table->dateTime('cancelled_at')->nullable()->after('cancellation_reason');
            $table->foreignId('cancelled_by')->nullable()->after('cancelled_at')->constrained('users')->nullOnDelete();
            $table->foreignId('original_check_id')->nullable()->after('cancelled_by')->constrained('checks')->nullOnDelete();
            $table->foreignId('replaced_by_check_id')->nullable()->after('original_check_id')->constrained('checks')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('checks', function (Blueprint $table) {
            $table->dropForeign(['cancelled_by']);
            $table->dropForeign(['original_check_id']);
            $table->dropForeign(['replaced_by_check_id']);
            $table->dropColumn([
                'national_id',
                'relationship',
                'cancellation_reason',
                'cancelled_at',
                'cancelled_by',
                'original_check_id',
                'replaced_by_check_id',
            ]);
        });
    }
};
