<?php

declare(strict_types=1);

namespace App\Enums;

enum UserRole: string
{
    case SUPER_ADMIN = 'super_admin';
    case COMMITTEE = 'committee';
    case REGISTRANT = 'registrant';

    public function label(): string
    {
        return match ($this) {
            self::SUPER_ADMIN => 'Super Admin',
            self::COMMITTEE => 'Panitia',
            self::REGISTRANT => 'Pendaftar Sekolah',
        };
    }
}
