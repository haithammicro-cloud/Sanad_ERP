<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * استثناء قاعدة عمل لمطالبات المزايا التأمينية.
 *
 * يُستخدم داخل معاملات قاعدة البيانات (Transactions) بدل abort(422)
 * كي تبقى المعاملة ذرية وتُعرض الرسالة للمستخدم في النموذج
 * عبر back()->withErrors() بدل صفحة خطأ صامتة.
 */
class BenefitClaimRuleException extends RuntimeException
{
}
