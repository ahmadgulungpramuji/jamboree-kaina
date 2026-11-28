<?php

declare(strict_types=1);

namespace App\Enums;

enum Gender: string
{
    case PUTRA = 'putra';
    case PUTRI = 'putri';

    public function label(): string
    {
        return match ($this) {
            self::PUTRA => 'Putra',
            self::PUTRI => 'Putri',
        };
    }
}
