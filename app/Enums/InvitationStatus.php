<?php

declare(strict_types=1);

namespace App\Enums;

enum InvitationStatus: string
{
    case DRAFT = 'draft';
    case SENT = 'sent';
    case OPENED = 'opened';
    case CONFIRMED = 'confirmed';
    case DECLINED = 'declined';
    case EXPIRED = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'Draf',
            self::SENT => 'Terkirim',
            self::OPENED => 'Dibuka Sekolah',
            self::CONFIRMED => 'Terkonfirmasi (LOI)',
            self::DECLINED => 'Menolak',
            self::EXPIRED => 'Kedaluwarsa',
        };
    }
}
