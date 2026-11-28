<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\MatchStatus;
use App\Models\TournamentGroup;

class StandingCalculator
{
    /**
     * Compute basketball group standings (Points, Won, Lost, Score For, Score Against, Diff).
     * Basketball rule: Win = 2 pts, Loss = 1 pt.
     *
     * @return list<array{
     *     rank: int,
     *     team_id: int,
     *     team_name: string,
     *     played: int,
     *     won: int,
     *     lost: int,
     *     points: int,
     *     score_for: int,
     *     score_against: int,
     *     goal_diff: int
     * }>
     */
    public function calculate(TournamentGroup $group): array
    {
        $teams = $group->teams()->with('registration.school')->get();
        $matches = $group->matches()
            ->where('status', MatchStatus::COMPLETED)
            ->get();

        $rows = [];

        foreach ($teams as $team) {
            $played = 0;
            $won = 0;
            $lost = 0;
            $points = 0;
            $scoreFor = 0;
            $scoreAgainst = 0;

            foreach ($matches as $match) {
                if ($match->home_team_id === $team->id) {
                    $played++;
                    $scoreFor += $match->home_score;
                    $scoreAgainst += $match->away_score;

                    if ($match->home_score > $match->away_score) {
                        $won++;
                        $points += 2;
                    } elseif ($match->home_score < $match->away_score) {
                        $lost++;
                        $points += 1;
                    }
                } elseif ($match->away_team_id === $team->id) {
                    $played++;
                    $scoreFor += $match->away_score;
                    $scoreAgainst += $match->home_score;

                    if ($match->away_score > $match->home_score) {
                        $won++;
                        $points += 2;
                    } elseif ($match->away_score < $match->home_score) {
                        $lost++;
                        $points += 1;
                    }
                }
            }

            $rows[] = [
                'team_id' => $team->id,
                'team_name' => $team->registration->school->name,
                'played' => $played,
                'won' => $won,
                'lost' => $lost,
                'points' => $points,
                'score_for' => $scoreFor,
                'score_against' => $scoreAgainst,
                'goal_diff' => $scoreFor - $scoreAgainst,
            ];
        }

        // Sort: Points (DESC), Goal Difference (DESC), Score For (DESC)
        usort($rows, function ($a, $b) {
            if ($b['points'] !== $a['points']) {
                return $b['points'] <=> $a['points'];
            }
            if ($b['goal_diff'] !== $a['goal_diff']) {
                return $b['goal_diff'] <=> $a['goal_diff'];
            }

            return $b['score_for'] <=> $a['score_for'];
        });

        // Add rank 1..N
        $ranked = [];
        foreach ($rows as $index => $row) {
            $row['rank'] = $index + 1;
            $ranked[] = $row;
        }

        return $ranked;
    }
}
