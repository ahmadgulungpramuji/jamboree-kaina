<?php

declare(strict_types=1);

namespace App\Enums;

enum OfficialRole: string
{
    case HEAD_COACH = 'head_coach';
    case ASSISTANT_COACH = 'assistant_coach';
    case MANAGER_MEDIC = 'manager_medic';

    public function label(): string
    {
        return match ($this) {
            self::HEAD_COACH => 'Kepala Pelatih (Head Coach)',
            self::ASSISTANT_COACH => 'Asisten Pelatih (Assistant Coach)',
            self::MANAGER_MEDIC => 'Manajer Tim / Medis',
        };
    }
}
