<?php

declare(strict_types=1);

namespace App\Enums;

enum MatchRound: string
{
    case GROUP_STAGE = 'group_stage';
    case ROUND_OF_16 = 'round_of_16';
    case QUARTER_FINAL = 'quarter_final';
    case SEMI_FINAL = 'semi_final';
    case THIRD_PLACE = 'third_place';
    case FINAL = 'final';

    public function label(): string
    {
        return match ($this) {
            self::GROUP_STAGE => 'Fase Grup',
            self::ROUND_OF_16 => 'Babak 16 Besar',
            self::QUARTER_FINAL => 'Perempat Final',
            self::SEMI_FINAL => 'Semifinal',
            self::THIRD_PLACE => 'Perebutan Juara 3',
            self::FINAL => 'Grand Final',
        };
    }
}
