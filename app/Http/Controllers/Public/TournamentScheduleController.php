<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Enums\TournamentStatus;
use App\Http\Controllers\Controller;
use App\Models\Tournament;
use App\Models\TournamentMatch;
use App\Services\StandingCalculator;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class TournamentScheduleController extends Controller
{
    /**
     * Show tournament match fixtures, scores, and group standings.
     */
    public function index(Request $request, StandingCalculator $standingCalculator): View
    {
        $tournament = Tournament::query()->where('status', TournamentStatus::PUBLISHED)->first()
            ?? Tournament::query()->first();

        $categories = $tournament ? $tournament->categories : collect();

        $firstCategory = $categories->first();
        $selectedCategoryId = (int) $request->query('category', $firstCategory ? $firstCategory->id : 0);
        $selectedCategory = $categories->firstWhere('id', $selectedCategoryId) ?? $categories->first();

        $groupsWithStandings = [];
        $matches = collect();

        if ($selectedCategory) {
            $groups = $selectedCategory->groups()->with('teams.registration.school')->get();
            foreach ($groups as $group) {
                $groupsWithStandings[] = [
                    'group' => $group,
                    'standings' => $standingCalculator->calculate($group),
                ];
            }

            $matches = TournamentMatch::query()
                ->where('category_id', $selectedCategory->id)
                ->with(['homeTeam.registration.school', 'awayTeam.registration.school', 'tournamentGroup'])
                ->orderBy('scheduled_at')
                ->orderBy('match_number')
                ->get();
        }

        return view('public.schedule.index', [
            'tournament' => $tournament,
            'categories' => $categories,
            'selectedCategory' => $selectedCategory,
            'groupsWithStandings' => $groupsWithStandings,
            'matches' => $matches,
        ]);
    }
}
