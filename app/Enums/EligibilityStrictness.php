<?php

declare(strict_types=1);

namespace App\Enums;

enum EligibilityStrictness: string
{
    case BLOCK = 'block';
    case WARN = 'warn';

    public function label(): string
    {
        return match ($this) {
            self::BLOCK => 'Ketat (Tolak Submit Roster)',
            self::WARN => 'Toleran (Tandai Perlu Ditinjau)',
        };
    }
}
