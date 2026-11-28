<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\TeamStatus;
use App\Models\Category;
use App\Models\Registration;
use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Team>
 */
class TeamFactory extends Factory
{
    protected $model = Team::class;

    public function definition(): array
    {
        return [
            'registration_id' => Registration::factory(),
            'category_id' => Category::factory(),
            'status' => TeamStatus::DRAFT,
            'home_color' => 'Putih',
            'away_color' => 'Hitam',
            'needs_review' => false,
        ];
    }
}
