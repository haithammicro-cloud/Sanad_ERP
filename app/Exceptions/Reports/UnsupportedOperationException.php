<?php

namespace App\Exceptions\Reports;

use Exception;

class UnsupportedOperationException extends Exception
{
    public function __construct(string $fieldKey, string $operation, string $type = 'filter')
    {
        $typeAr = $type === 'aggregate' ? 'دالة التجميع' : 'معامل الفلترة';
        parent::__construct("العملية غير مدعومة: {$typeAr} '{$operation}' غير مسموحة للحقل '{$fieldKey}'.");
    }
}
