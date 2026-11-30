<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('member_salaries') && Schema::hasTable('salary_updates')) {
            $driver = DB::getDriverName();
            if ($driver === 'mysql') {
                DB::statement('
                    UPDATE member_salaries
                    INNER JOIN salary_updates ON DATE(member_salaries.salary_date) = DATE(salary_updates.salary_date)
                    SET member_salaries.salary_update_id = salary_updates.id
                    WHERE member_salaries.salary_update_id IS NULL
                ');
            } else {
                $updates = DB::table('salary_updates')->get();
                foreach ($updates as $u) {
                    $dateStr = \Carbon\Carbon::parse($u->salary_date)->format('Y-m-d');
                    DB::table('member_salaries')
                        ->whereNull('salary_update_id')
                        ->whereDate('salary_date', $dateStr)
                        ->update(['salary_update_id' => $u->id]);
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // لا حاجة لحذف الربط عند التراجع
    }
};
