<?php

declare(strict_types=1);

namespace App\Enums;

enum SeedingPot: string
{
    case POT_1 = 'pot_1';
    case POT_2 = 'pot_2';
    case POT_3 = 'pot_3';

    public function label(): string
    {
        return match ($this) {
            self::POT_1 => 'Pot 1 (Top Seed)',
            self::POT_2 => 'Pot 2 (Regional Seed)',
            self::POT_3 => 'Pot 3 (Challenger / Umum)',
        };
    }
}
