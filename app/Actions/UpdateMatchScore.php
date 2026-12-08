<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\MatchStatus;
use App\Models\TournamentMatch;
use App\Models\User;

class UpdateMatchScore
{
    /**
     * Record match final score and mark as completed.
     */
    public function execute(TournamentMatch $match, int $homeScore, int $awayScore, ?User $scorer = null, ?string $notes = null): TournamentMatch
    {
        $match->update([
            'home_score' => $homeScore,
            'away_score' => $awayScore,
            'status' => MatchStatus::COMPLETED,
            'notes' => $notes ?? $match->notes,
        ]);

        // Advance winner to next knockout match if linked
        if ($match->next_match_id !== null && $homeScore !== $awayScore) {
            $winnerId = $homeScore > $awayScore ? $match->home_team_id : $match->away_team_id;
            $nextMatch = TournamentMatch::query()->find($match->next_match_id);

            if ($nextMatch !== null && $winnerId !== null) {
                $slotField = (($match->match_order ?? 1) % 2 === 1) ? 'home_team_id' : 'away_team_id';
                $nextMatch->update([$slotField => $winnerId]);
            }
        }

        activity()
            ->performedOn($match)
            ->causedBy($scorer)
            ->withProperties([
                'action' => 'update_score',
                'home_score' => $homeScore,
                'away_score' => $awayScore,
                'match_number' => $match->match_number,
            ])
            ->log(sprintf('Memperbarui skor pertandingan #%d: %d - %d', $match->match_number, $homeScore, $awayScore));

        return $match->fresh(['homeTeam', 'awayTeam', 'tournamentGroup']);
    }
}
