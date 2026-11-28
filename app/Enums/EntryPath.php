<?php

declare(strict_types=1);

namespace App\Enums;

enum EntryPath: string
{
    case INVITED = 'invited';
    case OPEN = 'open';

    public function label(): string
    {
        return match ($this) {
            self::INVITED => 'Jalur Undangan Prestasi',
            self::OPEN => 'Jalur Pendaftaran Umum',
        };
    }
}
