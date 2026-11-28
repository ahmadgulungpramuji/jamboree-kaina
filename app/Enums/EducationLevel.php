<?php

declare(strict_types=1);

namespace App\Enums;

enum EducationLevel: string
{
    case SD = 'sd';
    case SMP = 'smp';
    case SMA = 'sma';

    public function label(): string
    {
        return match ($this) {
            self::SD => 'SD / Sederajat',
            self::SMP => 'SMP / Sederajat',
            self::SMA => 'SMA / Sederajat',
        };
    }
}
