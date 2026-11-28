<?php

declare(strict_types=1);

namespace App\Enums;

enum PlayerPosition: string
{
    case PG = 'PG';
    case SG = 'SG';
    case SF = 'SF';
    case PF = 'PF';
    case C = 'C';

    public function label(): string
    {
        return match ($this) {
            self::PG => 'Point Guard (PG)',
            self::SG => 'Shooting Guard (SG)',
            self::SF => 'Small Forward (SF)',
            self::PF => 'Power Forward (PF)',
            self::C => 'Center (C)',
        };
    }
}
