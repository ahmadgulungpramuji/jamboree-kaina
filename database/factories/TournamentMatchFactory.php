<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\MatchRound;
use App\Enums\MatchStatus;
use App\Models\Category;
use App\Models\Team;
use App\Models\TournamentGroup;
use App\Models\TournamentMatch;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TournamentMatch>
 */
class TournamentMatchFactory extends Factory
{
    protected $model = TournamentMatch::class;

    public function definition(): array
    {
        return [
            'category_id' => Category::factory(),
            'tournament_group_id' => TournamentGroup::factory(),
            'round' => MatchRound::GROUP_STAGE,
            'match_number' => $this->faker->unique()->numberBetween(1, 100),
            'scheduled_at' => now()->addDays($this->faker->numberBetween(1, 5)),
            'court' => 'GOR Darma Ayu - Lapangan Utama',
            'home_team_id' => Team::factory(),
            'away_team_id' => Team::factory(),
            'home_score' => 0,
            'away_score' => 0,
            'status' => MatchStatus::SCHEDULED,
            'notes' => null,
        ];
    }
}
