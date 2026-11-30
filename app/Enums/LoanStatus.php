<?php

namespace App\Enums;

enum LoanStatus: string
{
    case PENDING = 'pending';
    case APPROVED = 'approved';
    case ACTIVE = 'active';
    case COMPLETED = 'completed';
    case REJECTED = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'قيد الانتظار',
            self::APPROVED => 'معتمد للصرف',
            self::ACTIVE => 'نشط وقيد السداد',
            self::COMPLETED => 'مكتمل ومسدد بالكامل',
            self::REJECTED => 'مرفوض',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::PENDING => 'bg-warning text-dark',
            self::APPROVED => 'bg-info text-white',
            self::ACTIVE => 'bg-primary text-white',
            self::COMPLETED => 'bg-success text-white',
            self::REJECTED => 'bg-danger text-white',
        };
    }
}
