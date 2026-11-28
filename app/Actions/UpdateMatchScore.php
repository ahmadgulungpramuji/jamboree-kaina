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
