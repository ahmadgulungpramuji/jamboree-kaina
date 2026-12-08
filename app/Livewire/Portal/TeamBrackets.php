<?php

declare(strict_types=1);

namespace App\Livewire\Portal;

use App\Enums\MatchRound;
use App\Models\Registration;
use App\Models\Team;
use App\Models\Tournament;
use App\Models\TournamentMatch;
use App\Models\User;
use App\Services\StandingCalculator;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class TeamBrackets extends Component
{
    public ?int $tournamentId = null;

    public ?int $registrationId = null;

    public ?int $selectedTeamId = null;

    public function mount(): void
    {
        /** @var User|null $user */
        $user = auth()->user();
        if (! $user instanceof User || ! $user->school_id) {
            abort(403, 'Akun Anda belum terhubung dengan data sekolah.');
        }

        $tournament = Tournament::query()->latest('id')->first();
        if (! $tournament) {
            abort(404, 'Turnamen belum tersedia.');
        }

        $registration = Registration::query()
            ->where('tournament_id', $tournament->id)
            ->where('school_id', $user->school_id)
            ->with(['teams' => fn ($q) => $q->orderBy('category_id')->orderBy('id')])
            ->first();

        $this->tournamentId = $tournament->id;
        $this->registrationId = $registration?->id;
        $this->selectedTeamId = $registration?->teams->first()?->id;
    }

    public function selectTeam(int $teamId): void
    {
        if (! $this->registrationId) {
            return;
        }

        $exists = Team::query()
            ->where('id', $teamId)
            ->where('registration_id', $this->registrationId)
            ->exists();

        if ($exists) {
            $this->selectedTeamId = $teamId;
        }
    }

    public function render(StandingCalculator $standingCalculator): View
    {
        $tournament = $this->tournamentId
            ? Tournament::query()->find($this->tournamentId)
            : null;

        $registration = $this->registrationId
            ? Registration::query()
                ->with([
                    'school',
                    'teams' => fn ($q) => $q->orderBy('category_id')->orderBy('id'),
                    'teams.category',
                    'teams.tournamentGroup.teams.registration.school',
                ])
                ->find($this->registrationId)
            : null;

        $teams = $registration !== null ? $registration->teams : collect();
        /** @var Team|null $selectedTeam */
        $selectedTeam = $this->selectedTeamId
            ? $teams->firstWhere('id', $this->selectedTeamId)
            : $teams->first();

        $standings = [];
        /** @var Collection<int, TournamentMatch> $groupMatches */
        $groupMatches = collect();
        /** @var Collection<int, Collection<int, TournamentMatch>> $bracketRounds */
        $bracketRounds = collect();

        if ($selectedTeam !== null) {
            if ($selectedTeam->tournament_group_id !== null && $selectedTeam->tournamentGroup !== null) {
                $standings = $standingCalculator->calculate($selectedTeam->tournamentGroup);
                $groupMatches = TournamentMatch::query()
                    ->where('tournament_group_id', $selectedTeam->tournament_group_id)
                    ->with(['homeTeam.registration.school', 'awayTeam.registration.school'])
                    ->orderBy('match_number')
                    ->get();
            } else {
                $knockoutMatches = TournamentMatch::query()
                    ->where('category_id', $selectedTeam->category_id)
                    ->where('division', $selectedTeam->competition_division->value)
                    ->whereNull('tournament_group_id')
                    ->where('round', '!=', MatchRound::GROUP_STAGE->value)
                    ->with(['homeTeam.registration.school', 'awayTeam.registration.school'])
                    ->orderBy('round_number')
                    ->orderBy('match_order')
                    ->get();

                if ($knockoutMatches->isNotEmpty()) {
                    $bracketRounds = $knockoutMatches->groupBy(fn (TournamentMatch $m): int => (int) ($m->round_number ?? 1));
                }
            }
        }

        return view('portal.team-brackets', [
            'tournament' => $tournament,
            'registration' => $registration,
            'school' => $registration?->school,
            'teams' => $teams,
            'selectedTeam' => $selectedTeam,
            'standings' => $standings,
            'groupMatches' => $groupMatches,
            'bracketRounds' => $bracketRounds,
        ]);
    }
}
