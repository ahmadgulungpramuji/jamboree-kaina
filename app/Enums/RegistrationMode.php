<?php

declare(strict_types=1);

namespace App\Enums;

enum RegistrationMode: string
{
    case OPEN = 'open';
    case INVITE_ONLY = 'invite_only';
    case HYBRID = 'hybrid';

    public function label(): string
    {
        return match ($this) {
            self::OPEN => 'Terbuka (Pendaftaran Umum)',
            self::INVITE_ONLY => 'Hanya Jalur Undangan',
            self::HYBRID => 'Hibrida (Undangan & Umum)',
        };
    }
}
