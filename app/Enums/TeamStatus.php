<?php

declare(strict_types=1);

namespace App\Enums;

enum TeamStatus: string
{
    case DRAFT = 'draft';
    case ROSTER_SUBMITTED = 'roster_submitted';
    case VERIFIED = 'verified';
    case REJECTED = 'rejected';
    case WAITLISTED = 'waitlisted';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'Draf Roster',
            self::ROSTER_SUBMITTED => 'Roster Diajukan',
            self::VERIFIED => 'Terverifikasi Sah',
            self::REJECTED => 'Berkas Ditolak',
            self::WAITLISTED => 'Daftar Tunggu (Waitlist)',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::DRAFT => 'gray',
            self::ROSTER_SUBMITTED => 'warning',
            self::VERIFIED => 'success',
            self::REJECTED => 'danger',
            self::WAITLISTED => 'info',
        };
    }
}
