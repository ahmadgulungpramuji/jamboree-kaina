<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\EducationLevel;
use App\Enums\EligibilityStrictness;
use App\Enums\Gender;
use App\Enums\WaitlistPromotion;
use App\Models\Category;
use App\Models\Tournament;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    protected $model = Category::class;

    public function definition(): array
    {
        return [
            'tournament_id' => Tournament::factory(),
            'level' => EducationLevel::SMA,
            'gender' => Gender::PUTRA,
            'fee' => 1500000,
            'quota' => 16,
            'waitlist_enabled' => true,
            'waitlist_promotion' => WaitlistPromotion::MANUAL,
            'min_players' => 8,
            'max_players' => 12,
            'max_officials' => 3,
            'max_teams_per_school' => 1,
            'allow_loan_players' => false,
            'eligibility_strictness' => EligibilityStrictness::BLOCK,
        ];
    }
}
