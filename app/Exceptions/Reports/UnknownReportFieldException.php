<?php

namespace App\Exceptions\Reports;

use Exception;

class UnknownReportFieldException extends Exception
{
    public function __construct(string $fieldKey)
    {
        parent::__construct("الحقل المحدد '{$fieldKey}' غير مسجل في كتالوج حقول التقارير المعتمدة أو غير مفعّل.");
    }
}
