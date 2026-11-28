<?php

declare(strict_types=1);

namespace App\Enums;

enum MatchStatus: string
{
    case SCHEDULED = 'scheduled';
    case IN_PROGRESS = 'in_progress';
    case COMPLETED = 'completed';
    case POSTPONED = 'postponed';
    case CANCELLED = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::SCHEDULED => 'Terjadwal',
            self::IN_PROGRESS => 'Sedang Berlangsung',
            self::COMPLETED => 'Selesai',
            self::POSTPONED => 'Ditunda',
            self::CANCELLED => 'Dibatalkan',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::SCHEDULED => 'gray',
            self::IN_PROGRESS => 'warning',
            self::COMPLETED => 'success',
            self::POSTPONED => 'danger',
            self::CANCELLED => 'danger',
        };
    }
}
