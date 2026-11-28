<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<School>
 */
class SchoolFactory extends Factory
{
    protected $model = School::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->company().' School',
            'level_flags' => ['sma'],
            'city' => $this->faker->city(),
            'regency' => null,
            'province' => 'Jawa Barat',
            'region_group' => 'Jawa Barat',
            'achievement_notes' => 'Juara regional basket pelajar',
            'contact_name' => $this->faker->name(),
            'phone' => $this->faker->phoneNumber(),
            'email' => $this->faker->unique()->safeEmail(),
        ];
    }
}
