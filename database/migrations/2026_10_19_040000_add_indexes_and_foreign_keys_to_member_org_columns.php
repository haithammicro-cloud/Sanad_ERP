<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Add indexes and foreign key constraints to member organizational structure columns
     * (entity_id, department_id, section_id, job_title_id) per DB-01.
     */
    public function up(): void
    {
        Schema::table('members', function (Blueprint $table) {
            // 1. Add indexes for high-frequency queries and filtering
            $table->index('entity_id', 'members_entity_id_index');
            $table->index('department_id', 'members_department_id_index');
            $table->index('section_id', 'members_section_id_index');
            $table->index('job_title_id', 'members_job_title_id_index');

            // 2. Add foreign key relationships with nullOnDelete to preserve member records
            $table->foreign('entity_id', 'members_entity_id_foreign')
                ->references('id')
                ->on('entities')
                ->nullOnDelete();

            $table->foreign('department_id', 'members_department_id_foreign')
                ->references('id')
                ->on('departments')
                ->nullOnDelete();

            $table->foreign('section_id', 'members_section_id_foreign')
                ->references('id')
                ->on('sections')
                ->nullOnDelete();

            $table->foreign('job_title_id', 'members_job_title_id_foreign')
                ->references('id')
                ->on('job_titles')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('members', function (Blueprint $table) {
            $table->dropForeign('members_entity_id_foreign');
            $table->dropForeign('members_department_id_foreign');
            $table->dropForeign('members_section_id_foreign');
            $table->dropForeign('members_job_title_id_foreign');

            $table->dropIndex('members_entity_id_index');
            $table->dropIndex('members_department_id_index');
            $table->dropIndex('members_section_id_index');
            $table->dropIndex('members_job_title_id_index');
        });
    }
};
