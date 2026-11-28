<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\ServiceType;
use App\Models\ServicePackage;
use App\Models\Tournament;
use Illuminate\Database\Seeder;

class ServicePackageSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $tournament = Tournament::query()->first();
        if (! $tournament) {
            return;
        }

        $packages = [
            [
                'tournament_id' => $tournament->id,
                'type' => ServiceType::HOTEL,
                'name' => 'Akomodasi Hotel Rekanan (Twin/Triple)',
                'description' => 'Tarif khusus grup di hotel rekanan dekat GOR Darma Ayu Indramayu (opsi kamar twin/triple + sarapan pagi).',
                'unit_price' => 450000,
                'unit' => 'kamar/malam',
                'is_active' => true,
            ],
            [
                'tournament_id' => $tournament->id,
                'type' => ServiceType::SHUTTLE,
                'name' => 'Shuttle Lokal Kontingen (Stasiun / Venue / Hotel)',
                'description' => 'Antar-jemput stasiun kedatangan (Jatibarang / Cirebon) ke hotel dan venue GOR Darma Ayu selama hari pertandingan.',
                'unit_price' => 750000,
                'unit' => 'kontingen/event',
                'is_active' => true,
            ],
            [
                'tournament_id' => $tournament->id,
                'type' => ServiceType::MEAL,
                'name' => 'Paket Meal Box Harian Atlet & Ofisial',
                'description' => 'Makan siang & makan malam higienis berstandar gizi atlet + suplai air mineral tim selama kompetisi.',
                'unit_price' => 35000,
                'unit' => 'porsi',
                'is_active' => true,
            ],
        ];

        foreach ($packages as $pkg) {
            ServicePackage::query()->updateOrCreate(
                [
                    'tournament_id' => $pkg['tournament_id'],
                    'name' => $pkg['name'],
                ],
                $pkg
            );
        }
    }
}
