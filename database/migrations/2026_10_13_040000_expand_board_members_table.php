<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('board_members', function (Blueprint $table) {
            $table->foreignId('member_id')->nullable()->after('id')->constrained('members')->nullOnDelete();
            $table->string('national_id', 14)->nullable()->after('name'); // الرقم القومي (14 رقم)
            $table->text('authorities')->nullable()->after('position'); // تفاصيل الصلاحيات والاختصاصات
            $table->string('term_name', 100)->nullable()->after('authorities'); // الدورة الانتخابية / مسمى الفترة
            $table->string('appointment_decision', 150)->nullable()->after('term_name'); // رقم وتاريخ قرار التعيين أو محضر الجمعية
            $table->string('phone', 50)->nullable()->after('is_active');
            $table->text('notes')->nullable()->after('phone');
            $table->foreignId('created_by')->nullable()->after('notes')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('board_members', function (Blueprint $table) {
            $table->dropForeign(['member_id']);
            $table->dropForeign(['created_by']);
            $table->dropColumn([
                'member_id',
                'national_id',
                'authorities',
                'term_name',
                'appointment_decision',
                'phone',
                'notes',
                'created_by',
            ]);
        });
    }
};
