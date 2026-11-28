<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\InvitationStatus;
use App\Enums\SeedingPot;
use App\Models\Invitation;
use App\Models\School;
use App\Models\Tournament;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Invitation>
 */
class InvitationFactory extends Factory
{
    protected $model = Invitation::class;

    public function definition(): array
    {
        return [
            'tournament_id' => Tournament::factory(),
            'school_id' => School::factory(),
            'letter_number' => $this->faker->numerify('###/BJKI-IND/XI/2026'),
            'status' => InvitationStatus::SENT,
            'is_seeded' => true,
            'suggested_pot' => SeedingPot::POT_1,
            'sent_at' => now(),
            'responded_at' => null,
            'token' => Str::random(64),
        ];
    }
}
