<?php

declare(strict_types=1);

namespace App\Enums;

enum CommunicationChannel: string
{
    case WA = 'wa';
    case PHONE = 'phone';
    case EMAIL = 'email';
    case VISIT = 'visit';

    public function label(): string
    {
        return match ($this) {
            self::WA => 'WhatsApp',
            self::PHONE => 'Panggilan Telepon',
            self::EMAIL => 'Email Resmi',
            self::VISIT => 'Kunjungan Langsung',
        };
    }
}
