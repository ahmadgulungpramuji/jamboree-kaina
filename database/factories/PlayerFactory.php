<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\PlayerPosition;
use App\Enums\VerificationStatus;
use App\Models\Player;
use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Player>
 */
class PlayerFactory extends Factory
{
    protected $model = Player::class;

    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'full_name' => $this->faker->name(),
            'nisn' => $this->faker->unique()->numerify('00########'),
            'birth_place' => $this->faker->city(),
            'birth_date' => now()->subYears(16)->format('Y-m-d'),
            'grade' => 'XI',
            'jersey_number' => $this->faker->unique()->numberBetween(0, 99),
            'position' => PlayerPosition::PG,
            'is_loan_player' => false,
            'verification_status' => VerificationStatus::PENDING,
        ];
    }
}
