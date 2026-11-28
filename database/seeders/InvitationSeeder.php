<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\InvitationStatus;
use App\Enums\SeedingPot;
use App\Models\Invitation;
use App\Models\School;
use App\Models\Tournament;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class InvitationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $tournament = Tournament::query()->first();
        if (! $tournament) {
            return;
        }

        $schools = School::all();

        foreach ($schools as $index => $school) {
            $notes = strtolower((string) $school->achievement_notes);
            $isTopSeed = str_contains($notes, 'juara') || str_contains($notes, 'kawin gelar') || str_contains($notes, 'penguasa');

            Invitation::query()->updateOrCreate(
                [
                    'tournament_id' => $tournament->id,
                    'school_id' => $school->id,
                ],
                [
                    'letter_number' => sprintf('%03d/BJKI-IND/XI/2026', $index + 1),
                    'status' => InvitationStatus::SENT,
                    'is_seeded' => true,
                    'suggested_pot' => $isTopSeed ? SeedingPot::POT_1 : SeedingPot::POT_2,
                    'sent_at' => now(),
                    'token' => Str::random(64),
                ]
            );
        }
    }
}
