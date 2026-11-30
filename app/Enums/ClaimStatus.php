<?php

namespace App\Enums;

enum ClaimStatus: string
{
    case SUBMITTED = 'submitted';
    case APPROVED = 'approved';
    case PAID = 'paid';
    case REJECTED = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::SUBMITTED => 'مقدمة للدراسة',
            self::APPROVED => 'معتمدة وجاهزة لإصدار الشيك',
            self::PAID => 'تم إصدار الشيك / الصرف',
            self::REJECTED => 'مرفوضة',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::SUBMITTED => 'bg-warning text-dark',
            self::APPROVED => 'bg-info text-white',
            self::PAID => 'bg-success text-white',
            self::REJECTED => 'bg-danger text-white',
        };
    }
}
