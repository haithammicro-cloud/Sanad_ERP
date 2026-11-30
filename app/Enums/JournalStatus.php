<?php

namespace App\Enums;

enum JournalStatus: string
{
    case POSTED = 'posted';
    case REVERSED = 'reversed';

    public function label(): string
    {
        return match ($this) {
            self::POSTED => 'مرحل لليومية العامة',
            self::REVERSED => 'معكوس وملغي بقيد تسوية',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::POSTED => 'bg-success text-white',
            self::REVERSED => 'bg-danger text-white',
        };
    }
}
