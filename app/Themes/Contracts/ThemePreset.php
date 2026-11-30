<?php

namespace App\Themes\Contracts;

interface ThemePreset
{
    /** المعرّف النصي الفريد (يُستخدم في URLs) */
    public static function slug(): string;

    /** الاسم المعروض */
    public static function name(): string;

    /** التصنيف: editorial | tech | cyber | luxury | custom */
    public static function family(): string;

    /** وصف قصير */
    public static function description(): string;

    /** القيم البصرية الكاملة */
    public static function tokens(): array;

    /** بيانات إضافية (tags, fonts_url, dark_mode) */
    public static function meta(): array;
}
