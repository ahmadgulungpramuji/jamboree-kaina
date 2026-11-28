<?php

declare(strict_types=1);

namespace App\Enums;

enum WaitlistPromotion: string
{
    case AUTO = 'auto';
    case MANUAL = 'manual';

    public function label(): string
    {
        return match ($this) {
            self::AUTO => 'Otomatis',
            self::MANUAL => 'Manual oleh Panitia',
        };
    }
}
