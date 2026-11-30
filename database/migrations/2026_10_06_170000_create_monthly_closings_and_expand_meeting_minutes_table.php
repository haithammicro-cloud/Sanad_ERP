<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. جدول إغلاق الشهور المحاسبية
        if (! Schema::hasTable('monthly_closings')) {
            Schema::create('monthly_closings', function (Blueprint $table) {
                $table->id();
                $table->integer('year');
                $table->integer('month');
                $table->date('starts_at');
                $table->date('ends_at');
                $table->string('status')->default('open'); // open, closed
                $table->dateTime('closed_at')->nullable();
                $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->json('summary_data')->nullable();
                $table->text('closing_notes')->nullable();
                $table->timestamps();

                $table->unique(['year', 'month']);
            });
        }

        // 2. توسيع جدول محاضر الاجتماعات لتشمل التوصيات والنصاب والحضور
        Schema::table('meeting_minutes', function (Blueprint $table) {
            $table->text('recommendations')->nullable()->after('decisions');
            $table->text('attendees')->nullable()->after('recommendations');
            $table->text('absentees')->nullable()->after('attendees');
            $table->integer('total_members_count')->nullable()->after('absentees');
            $table->integer('attendees_count')->nullable()->after('total_members_count');
            $table->boolean('quorum_met')->default(true)->after('attendees_count');
            $table->string('assembly_nature')->nullable()->after('quorum_met'); // ordinary, extraordinary
            $table->text('voting_results')->nullable()->after('assembly_nature');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monthly_closings');

        Schema::table('meeting_minutes', function (Blueprint $table) {
            $table->dropColumn([
                'recommendations',
                'attendees',
                'absentees',
                'total_members_count',
                'attendees_count',
                'quorum_met',
                'assembly_nature',
                'voting_results',
            ]);
        });
    }
};
