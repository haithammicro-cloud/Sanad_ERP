<?php

namespace App\Traits;

use App\Models\User;
use App\Services\FundConfigService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait HasApproval
{
    /**
     * المستخدم الذي أنشأ المعاملة / السجل
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * المستخدم الذي اعتمد المعاملة / السجل
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * التحقق الصارم من مبدأ الفصل بين المهام (Maker-Checker)
     * يمنع منشئ السجل/المعاملة من اعتمادها، صرفها، تنفيذها، أو إلغائها بنفسه
     *
     * @param  int|null  $creatorId  معرف منشئ المعاملة (إذا ترك فارغاً يستخرج من الموديل)
     * @param  int|null  $userId  معرف المستخدم الحالي المنفذ (افتراضياً المستخدم المسجل)
     * @param  string  $actionName  وصف العملية لإظهاره في رسالة الخطأ
     *
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException
     */
    public function assertNotSelf(?int $creatorId = null, ?int $userId = null, string $actionName = 'اعتماد أو تنفيذ المعاملة'): void
    {
        if ($creatorId === null && $this instanceof Model) {
            $creatorId = $this->getAttribute('created_by');
        }

        self::checkNotSelf($creatorId, $userId, $actionName);
    }

    /**
     * تحقق ثابت من مبدأ الفصل بين المهام
     */
    public static function checkNotSelf(?int $creatorId, ?int $userId = null, string $actionName = 'اعتماد أو تنفيذ المعاملة'): void
    {
        $userId = $userId ?? auth()->id();

        if (app(FundConfigService::class)->isMakerCheckerEnforced()
            && $creatorId
            && $userId
            && (int) $creatorId === (int) $userId) {
            abort(403, "مبدأ الفصل بين المهام (Maker-Checker): لا يجوز لمنشئ المعاملة {$actionName} بنفسه.");
        }
    }
}
