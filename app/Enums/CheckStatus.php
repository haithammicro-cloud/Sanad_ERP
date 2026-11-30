<?php

namespace App\Enums;

enum CheckStatus: string
{
    case AVAILABLE = 'available';
    case ISSUED = 'issued';
    case APPROVED = 'approved';
    case USED = 'used';
    case HANDED_OVER = 'handed_over';
    case BANK_REVIEWED = 'bank_reviewed';
    case CASHED = 'cashed';
    case RETURNED = 'returned';
    case CANCELLED = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::AVAILABLE => 'متاح بالدفتر',
            self::ISSUED => 'محرر ومسجل',
            self::APPROVED => 'معتمد للصرف',
            self::USED => 'مستخدم',
            self::HANDED_OVER => 'مسلّم للمستفيد',
            self::BANK_REVIEWED => 'مطابق بكشف الحساب',
            self::CASHED => 'مصروف من البنك',
            self::RETURNED => 'مرتد / مردود',
            self::CANCELLED => 'ملغي',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::AVAILABLE => 'bg-secondary text-white',
            self::ISSUED => 'bg-info text-white',
            self::APPROVED => 'bg-primary text-white',
            self::USED => 'bg-info text-white',
            self::HANDED_OVER => 'bg-warning text-dark',
            self::BANK_REVIEWED => 'bg-primary text-white',
            self::CASHED => 'bg-success text-white',
            self::RETURNED => 'bg-secondary text-white',
            self::CANCELLED => 'bg-danger text-white',
        };
    }

    public function stageNumber(): int
    {
        return match ($this) {
            self::ISSUED, self::USED => 1,
            self::APPROVED => 2,
            self::HANDED_OVER => 3,
            self::BANK_REVIEWED => 4,
            self::CASHED => 5,
            default => 0,
        };
    }
}
