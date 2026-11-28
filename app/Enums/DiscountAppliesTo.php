<?php

declare(strict_types=1);

namespace App\Enums;

enum DiscountAppliesTo: string
{
    case ALL = 'all';
    case SECOND_TEAM_ONWARD = 'second_team_onward';

    public function label(): string
    {
        return match ($this) {
            self::ALL => 'Semua Tim Terdaftar',
            self::SECOND_TEAM_ONWARD => 'Tim ke-2 dan Seterusnya',
        };
    }
}
