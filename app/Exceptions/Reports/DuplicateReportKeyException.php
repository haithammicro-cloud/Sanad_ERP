<?php

namespace App\Exceptions\Reports;

use RuntimeException;

class DuplicateReportKeyException extends RuntimeException
{
    public function __construct(string $key, string $existingClass, string $newClass)
    {
        parent::__construct(
            "خطأ في سجل التقارير: المفتاح [{$key}] مسجل بالفعل للفئة [{$existingClass}] ولا يمكن تسجيله مجدداً للفئة [{$newClass}]."
        );
    }
}
