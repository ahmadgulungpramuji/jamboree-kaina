<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\DocumentType;
use App\Enums\EligibilityStrictness;
use App\Enums\TeamStatus;
use App\Models\Player;
use App\Models\Team;
use Illuminate\Validation\ValidationException;

class SubmitRoster
{
    /**
     * Submit and lock team roster for committee review.
     */
    public function execute(Team $team): Team
    {
        $team->loadMissing(['players.documents', 'category', 'registration.tournament']);
        $category = $team->category;
        $tournament = $team->registration->tournament;

        // Check roster deadline
        if ($tournament->roster_deadline && now()->isAfter($tournament->roster_deadline)) {
            throw ValidationException::withMessages([
                'deadline' => 'Batas akhir penyerahan roster dan berkas telah berakhir pada '.$tournament->roster_deadline->translatedFormat('d F Y H:i'),
            ]);
        }

        $team->loadMissing('players.documents');

        $players = $team->players;
        $playerCount = $players->count();

        if ($playerCount < $category->min_players) {
            throw ValidationException::withMessages([
                'players' => sprintf('Jumlah pemain minimal adalah %d orang (saat ini terdaftar: %d orang).', $category->min_players, $playerCount),
            ]);
        }

        if ($playerCount > $category->max_players) {
            throw ValidationException::withMessages([
                'players' => sprintf('Jumlah pemain melebihi batas maksimal %d orang.', $category->max_players),
            ]);
        }

        // Every submitted player must have a profile photo.
        $missingPhotoPlayers = $players
            ->filter(fn (Player $player): bool => ! $player->documents->contains('type', DocumentType::PHOTO))
            ->map(fn (Player $player): string => sprintf('#%d %s', $player->jersey_number, $player->full_name))
            ->all();

        if ($missingPhotoPlayers !== []) {
            throw ValidationException::withMessages([
                'players' => sprintf(
                    'Foto profil belum diunggah untuk: %s. Lengkapi foto setiap pemain sebelum mengunci roster.',
                    implode(', ', $missingPhotoPlayers),
                ),
            ]);
        }

        $officialsCount = $team->officials()->count();
        if ($officialsCount > $category->max_officials) {
            throw ValidationException::withMessages([
                'officials' => sprintf('Jumlah ofisial melebihi batas maksimal %d orang.', $category->max_officials),
            ]);
        }

        // Validate unique jersey numbers
        $jerseyNumbers = $players->pluck('jersey_number')->toArray();
        if (count($jerseyNumbers) !== count(array_unique($jerseyNumbers))) {
            throw ValidationException::withMessages([
                'jersey_number' => 'Terdapat nomor punggung ganda pada susunan pemain tim ini.',
            ]);
        }

        // Validate NISN uniqueness across the tournament
        $tournamentTeamIds = Team::query()
            ->whereHas('registration', fn ($q) => $q->where('tournament_id', $tournament->id))
            ->where('id', '!=', $team->id)
            ->pluck('id');

        $duplicateNisn = Player::query()
            ->whereIn('team_id', $tournamentTeamIds)
            ->whereIn('nisn', $players->pluck('nisn'))
            ->value('nisn');

        if ($duplicateNisn) {
            throw ValidationException::withMessages([
                'nisn' => "NISN {$duplicateNisn} sudah terdaftar pada tim lain di turnamen ini.",
            ]);
        }

        // Check age eligibility
        $ageViolation = false;
        $ageViolationReason = null;

        foreach ($players as $player) {
            if ($category->min_birth_date && $player->birth_date->isBefore($category->min_birth_date)) {
                $ageViolation = true;
                $ageViolationReason = "Pemain {$player->full_name} lahir sebelum batas usia ({$category->min_birth_date->format('d/m/Y')}).";
                break;
            }

            if ($category->max_birth_date && $player->birth_date->isAfter($category->max_birth_date)) {
                $ageViolation = true;
                $ageViolationReason = "Pemain {$player->full_name} lahir setelah batas usia ({$category->max_birth_date->format('d/m/Y')}).";
                break;
            }
        }

        $missingDocMessages = [];
        foreach ($players as $player) {
            $uploadedTypes = $player->documents->pluck('type')->all();
            $missing = [];
            if (! in_array(DocumentType::BIRTH_CERT, $uploadedTypes, true)) {
                $missing[] = 'Akta Kelahiran';
            }
            if (! in_array(DocumentType::REPORT_CARD, $uploadedTypes, true)) {
                $missing[] = 'Rapor / Kartu NISN';
            }

            if ($missing !== []) {
                $missingDocMessages[] = sprintf(
                    '#%d %s (%s)',
                    $player->jersey_number,
                    $player->full_name,
                    implode(' & ', $missing)
                );
            }
        }

        if ($missingDocMessages !== []) {
            throw ValidationException::withMessages([
                'documents' => 'Berkas wajib belum lengkap untuk pemain: '.implode(', ', $missingDocMessages).'. Silakan lengkapi di Tahap 3 sebelum mengunci & menyerahkan.',
            ]);
        }

        if ($ageViolation) {
            if ($category->eligibility_strictness === EligibilityStrictness::BLOCK) {
                throw ValidationException::withMessages([
                    'eligibility' => $ageViolationReason ?? 'Terdapat pemain yang tidak memenuhi batas usia kategori.',
                ]);
            }

            // If strictness is WARN: allow submit but flag for committee review
            $team->update([
                'needs_review' => true,
                'review_reason' => $ageViolationReason,
                'status' => TeamStatus::ROSTER_SUBMITTED,
            ]);

            return $team->fresh(['players', 'officials']);
        }

        $team->update([
            'status' => TeamStatus::ROSTER_SUBMITTED,
            'needs_review' => false,
            'review_reason' => null,
        ]);

        return $team->fresh(['players', 'officials']);
    }
}
