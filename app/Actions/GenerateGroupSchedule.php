<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\CompetitionDivision;
use App\Enums\MatchRound;
use App\Enums\MatchStatus;
use App\Models\Category;
use App\Models\TournamentGroup;
use App\Models\TournamentMatch;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class GenerateGroupSchedule
{
    /**
     * Generate round-robin match fixtures for all groups in a category.
     *
     * @return Collection<int, TournamentMatch>
     */
    public function execute(
        Category $category,
        ?Carbon $startDate = null,
        CompetitionDivision|string $division = CompetitionDivision::INVITED
    ): Collection {
        $divisionEnum = $division instanceof CompetitionDivision
            ? $division
            : CompetitionDivision::from($division);

        $groups = TournamentGroup::query()
            ->where('category_id', $category->id)
            ->where('division', $divisionEnum->value)
            ->with(['teams.registration.school'])
            ->get();

        if ($groups->isEmpty()) {
            throw ValidationException::withMessages([
                'groups' => 'Kategori ini belum memiliki pembagian grup.',
            ]);
        }

        // Delete previous scheduled matches for this category's groups
        $groupIds = $groups->pluck('id');
        TournamentMatch::query()
            ->where('category_id', $category->id)
            ->whereIn('tournament_group_id', $groupIds)
            ->where('round', MatchRound::GROUP_STAGE)
            ->delete();

        $currentMatchNumber = (int) (TournamentMatch::query()->max('match_number') ?? 0) + 1;
        $currentDate = $startDate ? $startDate->copy()->setTime(8, 0) : now()->addDays(2)->setTime(8, 0);

        // Match time slots per day: 08:00, 09:45, 11:30, 13:30, 15:15, 17:00, 18:45
        $slots = ['08:00', '09:45', '11:30', '13:30', '15:15', '17:00', '18:45'];
        $slotIdx = 0;

        foreach ($groups as $group) {
            $teams = $group->teams->values();
            $teamCount = $teams->count();

            if ($teamCount < 2) {
                continue;
            }

            // Round-robin pairings (each team plays each other once)
            for ($i = 0; $i < $teamCount; $i++) {
                for ($j = $i + 1; $j < $teamCount; $j++) {
                    $home = $teams[$i];
                    $away = $teams[$j];

                    $timeParts = explode(':', $slots[$slotIdx % count($slots)]);
                    $matchTime = $currentDate->copy()->setTime((int) $timeParts[0], (int) $timeParts[1]);

                    TournamentMatch::create([
                        'category_id' => $category->id,
                        'division' => $divisionEnum->value,
                        'tournament_group_id' => $group->id,
                        'round' => MatchRound::GROUP_STAGE,
                        'match_number' => $currentMatchNumber++,
                        'scheduled_at' => $matchTime,
                        'court' => 'GOR Darma Ayu - Lapangan Utama',
                        'home_team_id' => $home->id,
                        'away_team_id' => $away->id,
                        'home_score' => 0,
                        'away_score' => 0,
                        'status' => MatchStatus::SCHEDULED,
                    ]);

                    $slotIdx++;
                    if ($slotIdx % count($slots) === 0) {
                        $currentDate->addDay();
                    }
                }
            }
        }

        activity()
            ->performedOn($category)
            ->withProperties([
                'action' => 'generate_group_schedule',
                'category' => $category->id,
            ])
            ->log('Membuat jadwal pertandingan fase grup otomatis');

        return TournamentMatch::query()
            ->where('category_id', $category->id)
            ->where('division', $divisionEnum->value)
            ->where('round', MatchRound::GROUP_STAGE)
            ->with(['homeTeam.registration.school', 'awayTeam.registration.school', 'tournamentGroup'])
            ->orderBy('match_number')
            ->get();
    }
}
