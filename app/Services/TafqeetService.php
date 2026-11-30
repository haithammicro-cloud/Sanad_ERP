<?php

namespace App\Services;

class TafqeetService
{
    protected static array $ones = [
        0 => '',
        1 => 'واحد',
        2 => 'اثنان',
        3 => 'ثلاثة',
        4 => 'أربعة',
        5 => 'خمسة',
        6 => 'ستة',
        7 => 'سبعة',
        8 => 'ثمانية',
        9 => 'تسعة',
        10 => 'عشرة',
        11 => 'أحد عشر',
        12 => 'اثنا عشر',
        13 => 'ثلاثة عشر',
        14 => 'أربعة عشر',
        15 => 'خمسة عشر',
        16 => 'ستة عشر',
        17 => 'سبعة عشر',
        18 => 'ثمانية عشر',
        19 => 'تسعة عشر',
    ];

    protected static array $tens = [
        2 => 'عشرون',
        3 => 'ثلاثون',
        4 => 'أربعون',
        5 => 'خمسون',
        6 => 'ستون',
        7 => 'سبعون',
        8 => 'ثمانون',
        9 => 'تسعون',
    ];

    protected static array $hundreds = [
        0 => '',
        1 => 'مائة',
        2 => 'مائتان',
        3 => 'ثلاثمائة',
        4 => 'أربعمائة',
        5 => 'خمسمائة',
        6 => 'ستمائة',
        7 => 'سبعمائة',
        8 => 'ثمانمائة',
        9 => 'تسعمائة',
    ];

    /**
     * تحويل مبلغ مالي بالأرقام إلى صيغة التفقيط باللغة العربية
     */
    public static function inWords(float|int|string $amount, string $currency = 'جنيه مصري', string $subCurrency = 'قرش'): string
    {
        $amount = (float) $amount;
        if ($amount == 0) {
            return 'فقط صفر '.$currency.' لا غير';
        }

        $isNegative = $amount < 0;
        $amount = abs($amount);

        // فصل الجنيهات عن القروش (رقمين عشريين)
        $pounds = (int) floor($amount);
        $piasters = (int) round(($amount - $pounds) * 100);

        $parts = [];

        if ($pounds > 0) {
            $poundsText = self::convertNumber($pounds);
            $currencyText = self::getCurrencyUnit($pounds, $currency);
            $parts[] = $poundsText.' '.$currencyText;
        }

        if ($piasters > 0) {
            $piastersText = self::convertNumber($piasters);
            $subCurrencyText = self::getSubCurrencyUnit($piasters, $subCurrency);
            $parts[] = $piastersText.' '.$subCurrencyText;
        }

        $result = ($isNegative ? 'سالب ' : '').'فقط وقدره '.implode(' و', $parts).' لا غير';

        return $result;
    }

    /**
     * تحويل رقم صحيح إلى نص عربي
     */
    public static function convertNumber(int $number): string
    {
        if ($number === 0) {
            return 'صفر';
        }

        if ($number < 0) {
            return 'سالب '.self::convertNumber(abs($number));
        }

        $words = [];

        // المليارات
        if ($number >= 1000000000) {
            $billions = (int) floor($number / 1000000000);
            $number %= 1000000000;
            if ($billions === 1) {
                $words[] = 'مليار';
            } elseif ($billions === 2) {
                $words[] = 'ملياران';
            } elseif ($billions >= 3 && $billions <= 10) {
                $words[] = self::convertThreeDigits($billions).' مليارات';
            } else {
                $words[] = self::convertNumber($billions).' ملياراً';
            }
        }

        // الملايين
        if ($number >= 1000000) {
            $millions = (int) floor($number / 1000000);
            $number %= 1000000;
            if ($millions === 1) {
                $words[] = 'مليون';
            } elseif ($millions === 2) {
                $words[] = 'مليونان';
            } elseif ($millions >= 3 && $millions <= 10) {
                $words[] = self::convertThreeDigits($millions).' ملايين';
            } else {
                $words[] = self::convertNumber($millions).' مليوناً';
            }
        }

        // الآلاف
        if ($number >= 1000) {
            $thousands = (int) floor($number / 1000);
            $number %= 1000;
            if ($thousands === 1) {
                $words[] = 'ألف';
            } elseif ($thousands === 2) {
                $words[] = 'ألفان';
            } elseif ($thousands >= 3 && $thousands <= 10) {
                $words[] = self::convertThreeDigits($thousands).' آلاف';
            } else {
                $words[] = self::convertNumber($thousands).' ألفاً';
            }
        }

        // المئات والعشرات والآحاد
        if ($number > 0) {
            $words[] = self::convertThreeDigits($number);
        }

        return implode(' و', array_filter($words));
    }

    /**
     * تحويل عدد من 1 إلى 999
     */
    protected static function convertThreeDigits(int $num): string
    {
        $words = [];

        // المئات
        $hundredsDigit = (int) floor($num / 100);
        $remainder = $num % 100;

        if ($hundredsDigit > 0) {
            $words[] = self::$hundreds[$hundredsDigit];
        }

        // العشرات والآحاد
        if ($remainder > 0) {
            if ($remainder < 20) {
                $words[] = self::$ones[$remainder];
            } else {
                $onesDigit = $remainder % 10;
                $tensDigit = (int) floor($remainder / 10);

                if ($onesDigit > 0) {
                    $words[] = self::$ones[$onesDigit].' و'.self::$tens[$tensDigit];
                } else {
                    $words[] = self::$tens[$tensDigit];
                }
            }
        }

        return implode(' و', $words);
    }

    protected static function getCurrencyUnit(int $amount, string $currency): string
    {
        if ($currency === 'جنيه مصري' || $currency === 'جنيه') {
            if ($amount === 1) {
                return 'جنيه مصري';
            }
            if ($amount === 2) {
                return 'جنيهان مصريان';
            }
            if ($amount >= 3 && $amount <= 10) {
                return 'جنيهات مصرية';
            }

            return 'جنيهاً مصرياً';
        }

        return $currency;
    }

    protected static function getSubCurrencyUnit(int $amount, string $subCurrency): string
    {
        if ($subCurrency === 'قرش') {
            if ($amount === 1) {
                return 'قرش';
            }
            if ($amount === 2) {
                return 'قرشان';
            }
            if ($amount >= 3 && $amount <= 10) {
                return 'قروش';
            }

            return 'قرشاً';
        }

        return $subCurrency;
    }
}
