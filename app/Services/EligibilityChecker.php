<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\DocumentType;
use App\Enums\EligibilityStrictness;
use App\Models\Category;
use App\Models\Player;
use App\Models\Team;

class EligibilityChecker
{
    /**
     * Inspect team roster and players for eligibility violations and document readiness.
     *
     * @return array{
     *     is_eligible: bool,
     *     needs_review: bool,
     *     strictness: EligibilityStrictness,
     *     violations: list<string>,
     *     warnings: list<string>,
     *     player_checks: list<array{
     *         player_id: int,
     *         player_name: string,
     *         jersey_number: int,
     *         age_valid: bool,
     *         age_message: ?string,
     *         missing_docs: list<string>
     *     }>
     * }
     */
    public function check(Team $team): array
    {
        $category = $team->category;

        if (! $category instanceof Category) {
            return [
                'is_eligible' => false,
                'needs_review' => true,
                'strictness' => EligibilityStrictness::BLOCK,
                'violations' => ['Kategori tim tidak ditemukan atau sudah dihapus.'],
                'warnings' => [],
                'player_checks' => [],
            ];
        }

        $players = $team->players()->with('documents')->get();
        $officialsCount = $team->officials()->count();

        $violations = [];
        $warnings = [];
        $playerChecks = [];

        // 1. Min and Max Players
        $playerCount = $players->count();
        if ($playerCount < $category->min_players) {
            $violations[] = sprintf('Jumlah pemain (%d) kurang dari batas minimum %d orang.', $playerCount, $category->min_players);
        }

        if ($playerCount > $category->max_players) {
            $violations[] = sprintf('Jumlah pemain (%d) melebihi batas maksimum %d orang.', $playerCount, $category->max_players);
        }

        // 2. Max Officials
        if ($officialsCount > $category->max_officials) {
            $violations[] = sprintf('Jumlah ofisial (%d) melebihi batas maksimum %d orang.', $officialsCount, $category->max_officials);
        }

        // 3. Unique Jersey Numbers
        $jerseys = $players->pluck('jersey_number')->toArray();
        if (count($jerseys) !== count(array_unique($jerseys))) {
            $violations[] = 'Terdapat nomor punggung ganda pada daftar pemain.';
        }

        // 4. Per Player Checks
        $hasAgeViolation = false;

        foreach ($players as $player) {
            $ageValid = true;
            $ageMessage = null;

            if ($category->min_birth_date && $player->birth_date->isBefore($category->min_birth_date)) {
                $ageValid = false;
                $ageMessage = sprintf('Lahir %s (sebelum batas minimum %s).', $player->birth_date->format('d/m/Y'), $category->min_birth_date->format('d/m/Y'));
            } elseif ($category->max_birth_date && $player->birth_date->isAfter($category->max_birth_date)) {
                $ageValid = false;
                $ageMessage = sprintf('Lahir %s (setelah batas maksimum %s).', $player->birth_date->format('d/m/Y'), $category->max_birth_date->format('d/m/Y'));
            }

            if (! $ageValid) {
                $hasAgeViolation = true;
                $msg = sprintf('Pemain #%d %s tidak memenuhi batas usia: %s', $player->jersey_number, $player->full_name, $ageMessage);
                if ($category->eligibility_strictness === EligibilityStrictness::BLOCK) {
                    $violations[] = $msg;
                } else {
                    $warnings[] = $msg;
                }
            }

            // Loan player check
            if ($player->is_loan_player && ! $category->allow_loan_players) {
                $msg = sprintf('Pemain #%d %s berstatus pinjaman, padahal kategori ini tidak mengizinkan pemain pinjaman.', $player->jersey_number, $player->full_name);
                $violations[] = $msg;
            }

            // Mandatory Document Check (Birth Certificate and Report/NISN)
            $uploadedDocTypes = $player->documents->pluck('type')->all();
            $missingDocs = [];

            if (! in_array(DocumentType::BIRTH_CERT, $uploadedDocTypes, true)) {
                $missingDocs[] = 'Akta Kelahiran';
            }
            if (! in_array(DocumentType::REPORT_CARD, $uploadedDocTypes, true)) {
                $missingDocs[] = 'Rapor / Kartu NISN';
            }

            if (! empty($missingDocs)) {
                $warnings[] = sprintf('Pemain #%d %s belum melengkapi berkas: %s.', $player->jersey_number, $player->full_name, implode(', ', $missingDocs));
            }

            $playerChecks[] = [
                'player_id' => $player->id,
                'player_name' => $player->full_name,
                'jersey_number' => $player->jersey_number,
                'age_valid' => $ageValid,
                'age_message' => $ageMessage,
                'missing_docs' => $missingDocs,
            ];
        }

        $isEligible = empty($violations);
        $needsReview = ! empty($warnings) || ! empty($violations) || $hasAgeViolation;

        return [
            'is_eligible' => $isEligible,
            'needs_review' => $needsReview,
            'strictness' => $category->eligibility_strictness,
            'violations' => $violations,
            'warnings' => $warnings,
            'player_checks' => $playerChecks,
        ];
    }
}
