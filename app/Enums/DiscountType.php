<?php

declare(strict_types=1);

namespace App\Enums;

enum DiscountType: string
{
    case PERCENT = 'percent';
    case FIXED = 'fixed';

    public function label(): string
    {
        return match ($this) {
            self::PERCENT => 'Persentase (%)',
            self::FIXED => 'Nominal Tetap (Rp)',
        };
    }
}
