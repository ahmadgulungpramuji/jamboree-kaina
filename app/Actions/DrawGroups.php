<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\CompetitionDivision;
use App\Enums\SeedingPot;
use App\Enums\TeamStatus;
use App\Models\Category;
use App\Models\Team;
use App\Models\TournamentGroup;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

class DrawGroups
{
    /**
     * Draw verified teams into balanced tournament groups with seeding & regional separation.
     *
     * @return Collection<int, TournamentGroup>
     */
    public function execute(
        Category $category,
        int $groupCount = 2,
        CompetitionDivision|string $division = CompetitionDivision::INVITED
    ): Collection {
        $divisionEnum = $division instanceof CompetitionDivision
            ? $division
            : CompetitionDivision::from($division);

        if ($groupCount < 1) {
            throw ValidationException::withMessages([
                'group_count' => 'Jumlah grup minimal adalah 1.',
            ]);
        }

        // Fetch verified teams (or teams ready for drawing) for the target division
        $teams = Team::query()
            ->where('category_id', $category->id)
            ->where('competition_division', $divisionEnum->value)
            ->whereIn('status', [TeamStatus::VERIFIED, TeamStatus::ROSTER_SUBMITTED])
            ->with(['registration.school'])
            ->get();

        if ($teams->isEmpty()) {
            throw ValidationException::withMessages([
                'teams' => 'Belum ada tim terverifikasi pada kategori & divisi ini untuk dilakukan drawing.',
            ]);
        }

        // Reset existing groups and team assignments for this category + division only
        $existingGroupIds = TournamentGroup::query()
            ->where('category_id', $category->id)
            ->where('division', $divisionEnum->value)
            ->pluck('id');
        Team::query()->whereIn('id', $teams->pluck('id'))->update(['tournament_group_id' => null]);
        TournamentGroup::query()->whereIn('id', $existingGroupIds)->delete();

        // Create groups (Grup A, Grup B, etc.)
        $groupLetters = range('A', 'Z');
        /** @var array<int, TournamentGroup> $groups */
        $groups = [];
        for ($i = 0; $i < $groupCount; $i++) {
            $name = 'Grup '.$groupLetters[$i];
            $groups[] = TournamentGroup::create([
                'category_id' => $category->id,
                'division' => $divisionEnum->value,
                'name' => $name,
            ]);
        }

        // Separate teams by Pot
        $pot1Teams = $teams->filter(fn (Team $t) => $t->pot === SeedingPot::POT_1)->shuffle()->values();
        $pot2Teams = $teams->filter(fn (Team $t) => $t->pot === SeedingPot::POT_2)->shuffle()->values();
        $otherTeams = $teams->filter(fn (Team $t) => $t->pot === SeedingPot::POT_3 || $t->pot === null)->shuffle()->values();

        /** @var array<int, list<Team>> $groupBuckets [group_index => [teams]] */
        $groupBuckets = array_fill(0, $groupCount, []);

        $maxPerGroup = (int) ceil($teams->count() / $groupCount);

        // 1. Distribute Pot 1 (Top seeds evenly across groups)
        $idx = 0;
        foreach ($pot1Teams as $team) {
            $groupBuckets[$idx % $groupCount][] = $team;
            $idx++;
        }

        // 2. Distribute Pot 2 (Avoid regional overlap if possible, while respecting group capacity)
        foreach ($pot2Teams as $team) {
            $schoolCity = $team->registration->school->city ?? '';

            $bestGroupIdx = -1;
            $minScore = PHP_INT_MAX;

            for ($g = 0; $g < $groupCount; $g++) {
                $bucket = $groupBuckets[$g];
                if (count($bucket) >= $maxPerGroup) {
                    continue;
                }

                $hasCityConflict = collect($bucket)->contains(fn (Team $t) => $t->registration->school->city === $schoolCity && ! empty($schoolCity));
                $hasSchoolConflict = collect($bucket)->contains(fn (Team $t) => $t->registration_id === $team->registration_id);
                $score = (count($bucket) * 10) + ($hasSchoolConflict ? 50 : 0) + ($hasCityConflict ? 5 : 0);

                if ($score < $minScore) {
                    $minScore = $score;
                    $bestGroupIdx = $g;
                }
            }

            if ($bestGroupIdx === -1) {
                // Fallback to least filled bucket
                $bestGroupIdx = 0;
                $minBucket = PHP_INT_MAX;
                for ($g = 0; $g < $groupCount; $g++) {
                    if (count($groupBuckets[$g]) < $minBucket) {
                        $minBucket = count($groupBuckets[$g]);
                        $bestGroupIdx = $g;
                    }
                }
            }

            $groupBuckets[$bestGroupIdx][] = $team;
        }

        // 3. Distribute Remaining Teams into groups with least members, avoiding same-school clash
        foreach ($otherTeams as $team) {
            $bestGroupIdx = 0;
            $minScore = PHP_INT_MAX;

            for ($g = 0; $g < $groupCount; $g++) {
                $bucket = $groupBuckets[$g];
                $hasSchoolConflict = collect($bucket)->contains(fn (Team $t) => $t->registration_id === $team->registration_id);
                $score = (count($bucket) * 10) + ($hasSchoolConflict ? 50 : 0);
                if ($score < $minScore) {
                    $minScore = $score;
                    $bestGroupIdx = $g;
                }
            }

            $groupBuckets[$bestGroupIdx][] = $team;
        }

        // Persist team assignments
        foreach ($groupBuckets as $gIdx => $bucketTeams) {
            $groupId = $groups[$gIdx]->id;
            foreach ($bucketTeams as $bTeam) {
                $bTeam->update(['tournament_group_id' => $groupId]);
            }
        }

        activity()
            ->performedOn($category)
            ->withProperties([
                'action' => 'draw_groups',
                'division' => $divisionEnum->value,
                'group_count' => $groupCount,
                'team_count' => $teams->count(),
            ])
            ->log('Melakukan pengundian (drawing) pembagian grup');

        return TournamentGroup::query()
            ->where('category_id', $category->id)
            ->where('division', $divisionEnum->value)
            ->with('teams.registration.school')
            ->get();
    }
}
