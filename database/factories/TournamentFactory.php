<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\RegistrationMode;
use App\Enums\TournamentStatus;
use App\Models\Tournament;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Tournament>
 */
class TournamentFactory extends Factory
{
    protected $model = Tournament::class;

    public function definition(): array
    {
        $name = 'Basketball Jamboree '.$this->faker->year();

        return [
            'name' => $name,
            'slug' => Str::slug($name.'-'.Str::random(5)),
            'edition_year' => 2027,
            'venue' => 'GOR Darma Ayu, Kabupaten Indramayu',
            'starts_on' => '2027-01-24',
            'ends_on' => '2027-01-30',
            'registration_mode' => RegistrationMode::HYBRID,
            'registration_opens_at' => now(),
            'registration_closes_at' => now()->addMonths(1),
            'loi_deadline' => now()->addMonth(),
            'roster_deadline' => now()->addMonths(2),
            'technical_meeting_at' => now()->addMonths(2)->addDays(10),
            'status' => TournamentStatus::PUBLISHED,
        ];
    }
}
