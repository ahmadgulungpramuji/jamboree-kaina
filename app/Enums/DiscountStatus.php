<?php

declare(strict_types=1);

namespace App\Enums;

enum DiscountStatus: string
{
    case DRAFT = 'draft';
    case ACTIVE = 'active';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'Draf',
            self::ACTIVE => 'Aktif',
        };
    }
}
