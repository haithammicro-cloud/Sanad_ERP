<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fund_profiles', function (Blueprint $table) {
            $table->id();
            $table->string('name')->comment('اسم الصندوق الكامل');
            $table->string('short_name')->nullable()->comment('الاسم المختصر للعرض بالقوائم والشاشات');
            $table->string('entity_name')->nullable()->comment('الجهة التابع لها الصندوق');
            $table->string('decree_number')->nullable()->comment('رقم قرار الإنشاء أو الإشهار');
            $table->string('decree_year')->nullable()->comment('سنة القرار');
            $table->text('decree_text')->nullable()->comment('الصيغة القانونية للقرار');
            $table->string('registration_number')->nullable()->comment('رقم القيد بسجل الهيئة العامة للرقابة المالية FRA');
            $table->string('tax_number')->nullable()->comment('البطاقة الضريبية أو السجل التجاري');
            $table->string('address')->nullable()->comment('مقر وعنوان الصندوق');
            $table->string('phone')->nullable()->comment('هاتف التواصل');
            $table->string('email')->nullable()->comment('البريد الإلكتروني');
            $table->string('website')->nullable()->comment('الموقع الإلكتروني');
            $table->string('logo_path')->nullable()->comment('مسار ملف الشعار الرسمي');
            $table->string('stamp_path')->nullable()->comment('مسار ملف الختم الرسمي');
            $table->string('currency_name')->default('جنيه مصري')->comment('اسم العملة');
            $table->string('currency_symbol')->default('ج.م')->comment('رمز العملة');
            $table->unsignedTinyInteger('fiscal_year_start_month')->default(7)->comment('شهر بداية السنة المالية');
            $table->unsignedTinyInteger('fiscal_year_start_day')->default(1)->comment('يوم بداية السنة المالية');
            $table->string('supervisory_authority')->default('الهيئة العامة للرقابة المالية (FRA)')->comment('الجهة الرقابية المشرفة');
            $table->string('governing_law')->nullable()->comment('السند التشريعي والقانوني الحاكم');
            $table->json('signers')->nullable()->comment('المفوضون بالتوقيع في التقارير الرسمية');
            $table->json('account_mappings')->nullable()->comment('الخريطة المحاسبية الآلية للربط بين العمليات وشجرة الحسابات');
            $table->json('bylaw_rules')->nullable()->comment('القواعد اللائحية والنسب الخاصة بالصندوق');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fund_profiles');
    }
};
