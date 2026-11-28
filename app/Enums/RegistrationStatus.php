<?php

declare(strict_types=1);

namespace App\Enums;

enum RegistrationStatus: string
{
    case DRAFT = 'draft';
    case LOI_SUBMITTED = 'loi_submitted';
    case CONFIRMED = 'confirmed';
    case REJECTED = 'rejected';
    case WITHDRAWN = 'withdrawn';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'Draf Pengisian',
            self::LOI_SUBMITTED => 'LOI Diajukan',
            self::CONFIRMED => 'Terkonfirmasi Panitia',
            self::REJECTED => 'Ditolak',
            self::WITHDRAWN => 'Mengundurkan Diri',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::DRAFT => 'gray',
            self::LOI_SUBMITTED => 'warning',
            self::CONFIRMED => 'success',
            self::REJECTED, self::WITHDRAWN => 'danger',
        };
    }
}
