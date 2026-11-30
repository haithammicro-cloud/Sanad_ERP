<?php

namespace App\Enums;

enum InstallmentStatus: string
{
    case PENDING = 'pending';
    case PAID = 'paid';
    case DELAYED = 'delayed';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'قيد الانتظار / غير مسدد',
            self::PAID => 'مسدد',
            self::DELAYED => 'متأخر',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::PENDING => 'bg-secondary',
            self::PAID => 'bg-success',
            self::DELAYED => 'bg-danger',
        };
    }
}
