<?php

namespace App\Exceptions\Reports;

use RuntimeException;

class ExternalResourceException extends RuntimeException
{
    // استثناء حظر الموارد الخارجية في بيئة التقارير المعزولة
}
