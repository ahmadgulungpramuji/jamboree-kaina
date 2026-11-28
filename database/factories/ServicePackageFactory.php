<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\ServiceType;
use App\Models\ServicePackage;
use App\Models\Tournament;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ServicePackage>
 */
class ServicePackageFactory extends Factory
{
    protected $model = ServicePackage::class;

    public function definition(): array
    {
        return [
            'tournament_id' => Tournament::factory(),
            'type' => ServiceType::HOTEL,
            'name' => 'Paket Hotel Rekanan (Twin Bed)',
            'description' => 'Hotel bintang 3 dekat venue GOR Darma Ayu termasuk sarapan.',
            'unit_price' => 450000,
            'unit' => 'kamar/malam',
            'is_active' => true,
        ];
    }
}
