<?php

declare(strict_types=1);

namespace App\Enums;

enum CompetitionDivision: string
{
    case INVITED = 'invited';
    case OPEN = 'open';

    public function label(): string
    {
        return match ($this) {
            self::INVITED => 'Divisi Undangan',
            self::OPEN => 'Divisi Umum',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::INVITED => 'success',
            self::OPEN => 'info',
        };
    }
}
