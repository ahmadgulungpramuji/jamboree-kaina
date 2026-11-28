<?php

declare(strict_types=1);

namespace App\Enums;

enum ServiceType: string
{
    case HOTEL = 'hotel';
    case SHUTTLE = 'shuttle';
    case MEAL = 'meal';
    case OTHER = 'other';

    public function label(): string
    {
        return match ($this) {
            self::HOTEL => 'Akomodasi Penginapan Hotel Rekanan',
            self::SHUTTLE => 'Transportasi / Shuttle Lokal',
            self::MEAL => 'Paket Konsumsi Harian (Meal Box)',
            self::OTHER => 'Layanan Tambahan Lainnya',
        };
    }
}
