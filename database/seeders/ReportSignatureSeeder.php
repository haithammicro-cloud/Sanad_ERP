<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class ReportSignatureSeeder extends Seeder
{
    /**
     * تم إلغاء التوليد التلقائي للتوقيعات نهائياً بناءً على توجيهات إدارة النظام.
     * تظل التوقيعات فارغة ما لم يقم المستخدم بإضافتها يدوياً عبر شاشة الإعدادات.
     */
    public function run(): void
    {
        // No automated signature seeding. Controlled exclusively by user via UI.
    }
}
