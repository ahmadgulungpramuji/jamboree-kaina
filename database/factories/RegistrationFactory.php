<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\EntryPath;
use App\Enums\RegistrationStatus;
use App\Models\Registration;
use App\Models\School;
use App\Models\Tournament;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Registration>
 */
class RegistrationFactory extends Factory
{
    protected $model = Registration::class;

    public function definition(): array
    {
        return [
            'tournament_id' => Tournament::factory(),
            'school_id' => School::factory(),
            'invitation_id' => null,
            'entry_path' => EntryPath::INVITED,
            'status' => RegistrationStatus::DRAFT,
            'manager_name' => $this->faker->name(),
            'manager_phone' => $this->faker->phoneNumber(),
            'manager_email' => $this->faker->safeEmail(),
        ];
    }
}
