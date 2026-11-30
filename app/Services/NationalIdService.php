<?php

namespace App\Services;

use Carbon\Carbon;

class NationalIdService
{
    /**
     * الأكواد المعتمدة للمحافظات المصرية في بطاقة الرقم القومي
     */
    public const GOVERNORATES = [
        '01' => 'القاهرة',
        '02' => 'الإسكندرية',
        '03' => 'بورسعيد',
        '04' => 'السويس',
        '11' => 'دمياط',
        '12' => 'الدقهلية',
        '13' => 'الشرقية',
        '14' => 'القليوبية',
        '15' => 'كفر الشيخ',
        '16' => 'الغربية',
        '17' => 'المنوفية',
        '18' => 'البحيرة',
        '19' => 'الإسماعيلية',
        '21' => 'الجيزة',
        '22' => 'بني سويف',
        '23' => 'الفيوم',
        '24' => 'المنيا',
        '25' => 'أسيوط',
        '26' => 'سوهاج',
        '27' => 'قنا',
        '28' => 'أسوان',
        '29' => 'الأقصر',
        '31' => 'البحر الأحمر',
        '32' => 'الوادي الجديد',
        '33' => 'مطروح',
        '34' => 'شمال سيناء',
        '35' => 'جنوب سيناء',
        '88' => 'مواليد خارج الجمهورية',
    ];

    /**
     * تطبيع وتوحيد أرقام الرقم القومي وتحويل الأرقام العربية إلى إنجليزية
     */
    public static function normalize(string $nid): string
    {
        $nid = trim($nid);
        $eastern = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
        $western = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];

        return str_replace($eastern, $western, $nid);
    }

    /**
     * فحص وتدقيق صحة الرقم القومي المصري وإرجاع رسالة الخطأ إن وُجدت
     */
    public static function validate(string $nid): array
    {
        $clean = self::normalize($nid);

        if (strlen($clean) !== 14 || ! ctype_digit($clean)) {
            return [
                'is_valid' => false,
                'error' => 'يجب أن يتكون الرقم القومي من 14 رقماً بالضبط.',
                'data' => null,
            ];
        }

        // فحص قرن الميلاد (الرقم الأول)
        $firstDigit = $clean[0];
        if ($firstDigit === '2') {
            $century = '19';
        } elseif ($firstDigit === '3') {
            $century = '20';
        } else {
            return [
                'is_valid' => false,
                'error' => 'الرقم الأول في الرقم القومي غير صحيح (يجب أن يبدأ بـ 2 لمواليد القرن 20 أو 3 لمواليد القرن 21).',
                'data' => null,
            ];
        }

        $year = (int) ($century.substr($clean, 1, 2));
        $month = (int) substr($clean, 3, 2);
        $day = (int) substr($clean, 5, 2);

        // فحص الشهر واليوم
        if ($month < 1 || $month > 12) {
            return [
                'is_valid' => false,
                'error' => "شهر الميلاد المستخرج من الرقم القومي ({$month}) غير صحيح! لا يوجد شهر أكبر من 12.",
                'data' => null,
            ];
        }

        if ($day < 1 || $day > 31) {
            return [
                'is_valid' => false,
                'error' => "يوم الميلاد المستخرج من الرقم القومي ({$day}) غير صحيح! الأيام بين 1 و 31.",
                'data' => null,
            ];
        }

        // الفحص التقويمي الدقيق لتاريخ الميلاد (السنوات الكبيسة وشهور 30/31 يوماً)
        if (! checkdate($month, $day, $year)) {
            return [
                'is_valid' => false,
                'error' => "تاريخ الميلاد المستخرج من الرقم القومي ({$year}-{$month}-{$day}) غير موجود في التقويم الميلادي.",
                'data' => null,
            ];
        }

        $birthDateObj = Carbon::createFromDate($year, $month, $day)->startOfDay();
        if ($birthDateObj->isFuture()) {
            return [
                'is_valid' => false,
                'error' => 'تاريخ الميلاد المستخرج من الرقم القومي في المستقبل، وهذا غير منطقي.',
                'data' => null,
            ];
        }

        // فحص كود المحافظة
        $govCode = substr($clean, 7, 2);
        $govName = self::GOVERNORATES[$govCode] ?? null;
        if (! $govName) {
            return [
                'is_valid' => false,
                'error' => "كود المحافظة المستخرج من الرقم القومي ({$govCode}) غير مسجل في أكواد محافظات جمهورية مصر العربية.",
                'data' => null,
            ];
        }

        // فحص النوع (الرقم 13)
        $genderDigit = (int) $clean[12];
        $gender = ($genderDigit % 2 === 0) ? 'أنثى' : 'ذكر';

        // حساب السن وتاريخ المعاش
        $now = Carbon::now();
        $ageYears = $birthDateObj->diffInYears($now);
        $retirementDateObj = $birthDateObj->copy()->addYears(60);

        if ($ageYears < 18) {
            $intAge = (int) $ageYears;

            return [
                'is_valid' => false,
                'error' => "السن المستخرج من الرقم القومي ({$intAge} سنة) أقل من السن القانوني للعمل والاشتراك بالصندوق (18 سنة على الأقل).",
                'data' => null,
            ];
        }

        return [
            'is_valid' => true,
            'error' => null,
            'data' => [
                'national_id' => $clean,
                'birth_date' => $birthDateObj->toDateString(),
                'year' => $year,
                'month' => $month,
                'day' => $day,
                'gender' => $gender,
                'governorate' => $govName,
                'governorate_code' => $govCode,
                'age_years' => (int) $ageYears,
                'retirement_date' => $retirementDateObj->toDateString(),
            ],
        ];
    }

    /**
     * استخراج بيانات الرقم القومي السليم مباشرة
     */
    public static function extract(string $nid): ?array
    {
        $res = self::validate($nid);

        return $res['is_valid'] ? $res['data'] : null;
    }
}
