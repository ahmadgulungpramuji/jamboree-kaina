<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Category;
use App\Models\TournamentGroup;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TournamentGroup>
 */
class TournamentGroupFactory extends Factory
{
    protected $model = TournamentGroup::class;

    public function definition(): array
    {
        return [
            'category_id' => Category::factory(),
            'name' => 'Grup '.$this->faker->unique()->randomElement(['A', 'B', 'C', 'D', 'E', 'F']),
        ];
    }
}
