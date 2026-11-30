<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. فحص وإنشاء جدول الهيئات
        if (! Schema::hasTable('entities')) {
            Schema::create('entities', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->text('description')->nullable();
                $table->timestamps();
            });
        }

        // 2. فحص وإنشاء جدول الإدارات
        if (! Schema::hasTable('departments')) {
            Schema::create('departments', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->text('description')->nullable();
                $table->timestamps();
            });
        }

        // 3. فحص وإنشاء جدول الأقسام الفرعية (احتياطياً)
        if (! Schema::hasTable('sections')) {
            Schema::create('sections', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->text('description')->nullable();
                $table->timestamps();
            });
        }

        // 4. فحص وإنشاء جدول المسميات الوظيفية
        if (! Schema::hasTable('job_titles')) {
            Schema::create('job_titles', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->text('description')->nullable();
                $table->timestamps();
            });
        }

        // 5. إضافة الأعمدة الناقصة لجدول الأعضاء (members) بأمان تام
        Schema::table('members', function (Blueprint $table) {
            if (! Schema::hasColumn('members', 'entity_id')) {
                $table->unsignedBigInteger('entity_id')->nullable();
            }
            if (! Schema::hasColumn('members', 'department_id')) {
                $table->unsignedBigInteger('department_id')->nullable();
            }
            if (! Schema::hasColumn('members', 'section_id')) {
                $table->unsignedBigInteger('section_id')->nullable();
            }
            if (! Schema::hasColumn('members', 'job_title_id')) {
                $table->unsignedBigInteger('job_title_id')->nullable();
            }
        });
    }

    public function down(): void
    {
        // لا داعي لكتابة شيء هنا لضمان عدم حذف البيانات بالخطأ مستقبلاً
    }
};
