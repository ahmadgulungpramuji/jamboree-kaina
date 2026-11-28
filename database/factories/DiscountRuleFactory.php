<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\DiscountAppliesTo;
use App\Enums\DiscountStatus;
use App\Enums\DiscountType;
use App\Models\DiscountRule;
use App\Models\Tournament;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DiscountRule>
 */
class DiscountRuleFactory extends Factory
{
    protected $model = DiscountRule::class;

    public function definition(): array
    {
        return [
            'tournament_id' => Tournament::factory(),
            'name' => 'Diskon Kontingen',
            'min_teams' => 2,
            'applies_to' => DiscountAppliesTo::SECOND_TEAM_ONWARD,
            'type' => DiscountType::PERCENT,
            'value' => 15,
            'priority' => 1,
            'stackable' => false,
            'status' => DiscountStatus::ACTIVE,
            'valid_from' => now()->subDay(),
            'valid_until' => now()->addMonth(),
        ];
    }
}
