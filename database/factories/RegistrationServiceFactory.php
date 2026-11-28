<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Registration;
use App\Models\RegistrationService;
use App\Models\ServicePackage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RegistrationService>
 */
class RegistrationServiceFactory extends Factory
{
    protected $model = RegistrationService::class;

    public function definition(): array
    {
        return [
            'registration_id' => Registration::factory(),
            'service_package_id' => ServicePackage::factory(),
            'quantity' => 2,
            'arrival_point' => 'Stasiun Jatibarang',
            'notes' => 'Tiba tanggal 23 Januari pagi',
        ];
    }
}
