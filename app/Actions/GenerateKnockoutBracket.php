<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\CompetitionDivision;
use App\Enums\MatchRound;
use App\Enums\MatchStatus;
use App\Enums\TeamStatus;
use App\Models\Category;
use App\Models\Team;
use App\Models\TournamentMatch;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GenerateKnockoutBracket
{
    /**
     * Generate a full single-elimination knockout bracket tree for a category and division.
     *
     * @return Collection<int, TournamentMatch>
     */
    public function execute(
        Category $category,
        CompetitionDivision|string $division = CompetitionDivision::OPEN
    ): Collection {
        $divisionEnum = $division instanceof CompetitionDivision
            ? $division
            : CompetitionDivision::from($division);

        $teams = Team::query()
            ->where('category_id', $category->id)
            ->where('competition_division', $divisionEnum->value)
            ->whereIn('status', [TeamStatus::VERIFIED, TeamStatus::ROSTER_SUBMITTED])
            ->with(['registration.school'])
            ->get();

        if ($teams->count() < 2) {
            throw ValidationException::withMessages([
                'teams' => 'Minimal 2 tim terverifikasi pada kategori & divisi ini dibutuhkan untuk membuat bagan sistem gugur.',
            ]);
        }

        return DB::transaction(function () use ($category, $divisionEnum, $teams): Collection {
            // Reset previous knockout matches for this category + division
            TournamentMatch::query()
                ->where('category_id', $category->id)
                ->where('division', $divisionEnum->value)
                ->whereNull('tournament_group_id')
                ->where('round', '!=', MatchRound::GROUP_STAGE->value)
                ->delete();

            // Clear group assignments for open division teams so they appear cleanly in bracket view
            if ($divisionEnum === CompetitionDivision::OPEN) {
                Team::query()
                    ->whereIn('id', $teams->pluck('id'))
                    ->update(['tournament_group_id' => null]);
            }

            $teamCount = $teams->count();
            $bracketSize = 2;
            while ($bracketSize < $teamCount) {
                $bracketSize *= 2;
            }
            $totalRounds = (int) log($bracketSize, 2);

            $baseMatchNumber = (int) (TournamentMatch::query()->max('match_number') ?? 0) + 1;

            // Create matches from Final down to Round 1 so next_match_id is known
            /** @var array<int, array<int, TournamentMatch>> $matchesByRound [round_number => [match_order => TournamentMatch]] */
            $matchesByRound = [];

            for ($r = $totalRounds; $r >= 1; $r--) {
                $matchesInRound = (int) ($bracketSize / (2 ** $r));
                $roundEnum = $this->resolveMatchRound($totalRounds - $r + 1);
                $matchesByRound[$r] = [];

                for ($m = 1; $m <= $matchesInRound; $m++) {
                    $nextMatchId = null;
                    if ($r < $totalRounds) {
                        $nextOrder = (int) ceil($m / 2);
                        $nextMatchId = $matchesByRound[$r + 1][$nextOrder]->id ?? null;
                    }

                    $matchesByRound[$r][$m] = TournamentMatch::create([
                        'category_id' => $category->id,
                        'division' => $divisionEnum->value,
                        'tournament_group_id' => null,
                        'round' => $roundEnum,
                        'round_number' => $r,
                        'match_order' => $m,
                        'next_match_id' => $nextMatchId,
                        'match_number' => $baseMatchNumber++,
                        'scheduled_at' => null,
                        'court' => 'GOR Darma Ayu - Lapangan Utama',
                        'status' => MatchStatus::SCHEDULED,
                    ]);
                }
            }

            // Order teams so teams from the same registration_id (Tim A & Tim B) are separated across halves
            $orderedTeams = $this->orderTeamsSeparatingSchools($teams->shuffle()->values());

            $firstRoundMatchesCount = (int) ($bracketSize / 2);
            /** @var array<int, array{home: ?Team, away: ?Team}> $pairings */
            $pairings = [];
            for ($m = 1; $m <= $firstRoundMatchesCount; $m++) {
                $pairings[$m] = ['home' => null, 'away' => null];
            }

            // First assign 1 team to every Round 1 match, then assign remaining teams as opponents (eliminates BYE-vs-BYE)
            $teamIdx = 0;
            for ($m = 1; $m <= $firstRoundMatchesCount && $teamIdx < $teamCount; $m++) {
                $pairings[$m]['home'] = $orderedTeams[$teamIdx++];
            }
            for ($m = 1; $m <= $firstRoundMatchesCount && $teamIdx < $teamCount; $m++) {
                $pairings[$m]['away'] = $orderedTeams[$teamIdx++];
            }

            // Populate Round 1 matches and auto-advance BYEs
            foreach ($pairings as $m => $pair) {
                $match = $matchesByRound[1][$m];
                $home = $pair['home'];
                $away = $pair['away'];

                if ($home !== null && $away === null) {
                    $match->update([
                        'home_team_id' => $home->id,
                        'status' => MatchStatus::COMPLETED,
                        'notes' => 'Lolos otomatis (BYE)',
                    ]);

                    if ($match->next_match_id !== null) {
                        $nextMatch = TournamentMatch::query()->find($match->next_match_id);
                        if ($nextMatch !== null) {
                            $slotField = ($m % 2 === 1) ? 'home_team_id' : 'away_team_id';
                            $nextMatch->update([$slotField => $home->id]);
                        }
                    }
                } else {
                    $match->update([
                        'home_team_id' => $home?->id,
                        'away_team_id' => $away?->id,
                    ]);
                }
            }

            // Assign sequential match numbers in Round 1 -> Final order
            $seq = (int) (TournamentMatch::query()
                ->where('category_id', $category->id)
                ->where('round', MatchRound::GROUP_STAGE->value)
                ->max('match_number') ?? 0) + 1;

            for ($r = 1; $r <= $totalRounds; $r++) {
                foreach ($matchesByRound[$r] as $match) {
                    $match->update(['match_number' => $seq++]);
                }
            }

            activity()
                ->performedOn($category)
                ->withProperties([
                    'action' => 'generate_knockout_bracket',
                    'division' => $divisionEnum->value,
                    'team_count' => $teamCount,
                    'bracket_size' => $bracketSize,
                ])
                ->log('Membuat bagan sistem gugur (knockout)');

            return TournamentMatch::query()
                ->where('category_id', $category->id)
                ->where('division', $divisionEnum->value)
                ->whereNull('tournament_group_id')
                ->where('round', '!=', MatchRound::GROUP_STAGE->value)
                ->with(['homeTeam.registration.school', 'awayTeam.registration.school'])
                ->orderBy('round_number')
                ->orderBy('match_order')
                ->get();
        });
    }

    /**
     * Separate teams from the same school (registration_id) so they are spread across bracket halves.
     *
     * @param  \Illuminate\Support\Collection<int, Team>  $teams
     * @return \Illuminate\Support\Collection<int, Team>
     */
    private function orderTeamsSeparatingSchools(\Illuminate\Support\Collection $teams): \Illuminate\Support\Collection
    {
        $firstPerSchool = collect();
        $secondPerSchool = collect();
        $seenRegistrations = [];

        foreach ($teams as $team) {
            if (! in_array($team->registration_id, $seenRegistrations, true)) {
                $seenRegistrations[] = $team->registration_id;
                $firstPerSchool->push($team);
            } else {
                $secondPerSchool->push($team);
            }
        }

        return $firstPerSchool->concat($secondPerSchool)->values();
    }

    private function resolveMatchRound(int $roundsFromFinal): MatchRound
    {
        return match ($roundsFromFinal) {
            1 => MatchRound::FINAL,
            2 => MatchRound::SEMI_FINAL,
            3 => MatchRound::QUARTER_FINAL,
            default => MatchRound::ROUND_OF_16,
        };
    }
}
