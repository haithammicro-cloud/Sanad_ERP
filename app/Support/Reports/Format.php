<?php

namespace App\Support\Reports;

use Carbon\Carbon;

/**
 * أدوات التنسيق الموحدة لتقارير صندوق التأمين الخاص
 * تضمن ظهور القيم الفارغة كـ "-" والأرقام والمبالغ وفق سياسة الصندوق المحاسبية
 */
class Format
{
    /**
     * مصفوفة أسماء الشهور العربية المعتمدة
     */
    protected const MONTHS = [
        1  => 'يناير',
        2  => 'فبراير',
        3  => 'مارس',
        4  => 'أبريل',
        5  => 'مايو',
        6  => 'يونيو',
        7  => 'يوليو',
        8  => 'أغسطس',
        9  => 'سبتمبر',
        10 => 'أكتوبر',
        11 => 'نوفمبر',
        12 => 'ديسمبر',
    ];

    /**
     * تحويل الأرقام بين النمط الغربي (123) والشرقي/العربي (١٢٣)
     */
    public static function digits(?string $string, ?string $mode = null): string
    {
        if ($string === null || $string === '') {
            return '';
        }

        $targetMode = $mode ?? config('reports.digits', 'western');

        if ($targetMode === 'arabic') {
            $western = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
            $arabic  = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
            return str_replace($western, $arabic, $string);
        }

        if ($targetMode === 'western') {
            $western = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
            $arabic  = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
            return str_replace($arabic, $western, $string);
        }

        return $string;
    }

    /**
     * تنسيق المبالغ المالية
     *
     * @param float|int|string|null $value القيمة
     * @param bool $parens وضع السالب بين قوسين (للقوائم المالية)
     * @param bool $withCurrency إلحاق اسم العملة
     */
    public static function money(float|int|string|null $value, bool $parens = false, bool $withCurrency = false): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        $num = (float) $value;
        $abs = abs($num);
        $decimals = config('reports.currency.decimals', 2);
        $formatted = number_format($abs, $decimals, '.', ',');

        if ($num < 0) {
            $formatted = $parens ? "({$formatted})" : "-{$formatted}";
        }

        if ($withCurrency) {
            $currency = config('reports.currency.code', 'EGP');
            $formatted .= " {$currency}";
        }

        return self::digits($formatted);
    }

    /**
     * تنسيق الأرقام العامة أو العدادات
     */
    public static function number(float|int|string|null $value, int $decimals = 0): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        $formatted = number_format((float) $value, $decimals, '.', ',');

        return self::digits($formatted);
    }

    /**
     * تنسيق النسب المئوية
     */
    public static function percent(float|int|string|null $value, int $decimals = 2, bool $isRatio = false): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        $num = (float) $value;
        if ($isRatio) {
            $num *= 100;
        }

        $formatted = number_format($num, $decimals, '.', '') . '%';

        return self::digits($formatted);
    }

    /**
     * تنسيق التواريخ
     */
    public static function date(mixed $value, ?string $format = null): string
    {
        if (empty($value)) {
            return '-';
        }

        try {
            $carbon = $value instanceof Carbon ? $value : Carbon::parse($value);
            $targetFormat = $format ?? config('reports.date_format', 'd/m/Y');
            return self::digits($carbon->format($targetFormat));
        } catch (\Throwable $e) {
            return '-';
        }
    }

    /**
     * استرجاع اسم الشهر بالعربية
     */
    public static function monthName(int|string|null $month): string
    {
        if ($month === null || $month === '') {
            return '-';
        }

        $m = (int) $month;

        return self::MONTHS[$m] ?? '-';
    }
}
