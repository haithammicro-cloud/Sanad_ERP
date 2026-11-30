<?php

namespace App\Enums;

enum ClosingStatus: string
{
    case OPEN = 'open';
    case CLOSED = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::OPEN => 'مفتوح للعمليات المالية',
            self::CLOSED => 'مقفل ومحمي من التعديل',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::OPEN => 'bg-success text-white',
            self::CLOSED => 'bg-danger text-white',
        };
    }
}
