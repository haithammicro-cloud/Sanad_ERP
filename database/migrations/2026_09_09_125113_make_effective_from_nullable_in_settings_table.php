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
        Schema::table('settings', function (Blueprint $table) {
            // نجعل الحقل يقبل قيماً فارغة
            // ملاحظة: إذا كان نوع الحقل لديك datetime بدلاً من date، قم بتغيير الكلمة أدناه
            $table->date('effective_from')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            // إعادة الحقل ليصبح إجبارياً في حال التراجع عن التعديل
            $table->date('effective_from')->nullable(false)->change();
        });
    }
};
