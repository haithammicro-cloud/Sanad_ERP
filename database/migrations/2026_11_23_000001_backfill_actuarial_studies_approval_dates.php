<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $updates = [
            14 => [
                'approved_at' => '2026-03-09',
                'legal_reference' => 'قرار الهيئة العامة للرقابة المالية رقم 691 لسنة 2026',
            ],
            13 => [
                'approved_at' => '2024-09-19',
                'legal_reference' => 'قرار الهيئة العامة للرقابة المالية رقم 2278 لسنة 2024',
            ],
            12 => [
                'approved_at' => '2024-01-23',
                'legal_reference' => 'قرار الهيئة العامة للرقابة المالية لسنة 2024',
            ],
            11 => [
                'approved_at' => '2023-01-22',
                'legal_reference' => 'قرار الهيئة العامة للرقابة المالية رقم 178 لسنة 2023',
            ],
            10 => [
                'approved_at' => '2021-11-25',
                'legal_reference' => 'قرار الهيئة العامة للرقابة المالية رقم 2002 لسنة 2021',
            ],
            1 => [
                'approved_at' => '1994-06-01',
                'legal_reference' => 'قرار وزير الاقتصاد ورئيس الهيئة رقم 548 لسنة 1994',
            ],
        ];

        foreach ($updates as $studyNumber => $data) {
            DB::table('actuarial_studies')
                ->where('study_number', $studyNumber)
                ->update($data);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No destructive reverse needed for metadata backfill
    }
};
