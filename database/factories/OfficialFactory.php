<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\OfficialRole;
use App\Models\Official;
use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Official>
 */
class OfficialFactory extends Factory
{
    protected $model = Official::class;

    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'role' => OfficialRole::HEAD_COACH,
            'full_name' => $this->faker->name(),
            'phone' => $this->faker->phoneNumber(),
            'license' => 'Lisensi B Perbasi',
        ];
    }
}
