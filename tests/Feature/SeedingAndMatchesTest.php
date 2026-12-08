<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\DrawGroups;
use App\Actions\GenerateGroupSchedule;
use App\Actions\UpdateMatchScore;
use App\Enums\CompetitionDivision;
use App\Enums\EducationLevel;
use App\Enums\Gender;
use App\Enums\MatchStatus;
use App\Enums\SeedingPot;
use App\Enums\TeamStatus;
use App\Enums\TournamentStatus;
use App\Models\Category;
use App\Models\School;
use App\Models\Team;
use App\Models\Tournament;
use App\Models\TournamentGroup;
use App\Models\TournamentMatch;
use App\Services\StandingCalculator;
use Database\Seeders\RoleSeeder;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
});

test('draw groups distributes pot 1 and pot 2 teams across groups', function () {
    $tournament = Tournament::factory()->create(['status' => TournamentStatus::PUBLISHED]);
    $category = Category::factory()->create([
        'tournament_id' => $tournament->id,
        'level' => EducationLevel::SMA,
        'gender' => Gender::PUTRA,
    ]);

    $schoolBandung1 = School::factory()->create(['city' => 'Kota Bandung']);
    $schoolBandung2 = School::factory()->create(['city' => 'Kota Bandung']);
    $schoolCirebon1 = School::factory()->create(['city' => 'Kota Cirebon']);
    $schoolIndramayu1 = School::factory()->create(['city' => 'Kabupaten Indramayu']);

    // 2 Pot 1 teams, 2 Pot 2 teams
    $team1 = Team::factory()->create(['category_id' => $category->id, 'competition_division' => CompetitionDivision::INVITED, 'pot' => SeedingPot::POT_1, 'status' => TeamStatus::VERIFIED]);
    $team1->registration->update(['school_id' => $schoolBandung1->id]);

    $team2 = Team::factory()->create(['category_id' => $category->id, 'competition_division' => CompetitionDivision::INVITED, 'pot' => SeedingPot::POT_1, 'status' => TeamStatus::VERIFIED]);
    $team2->registration->update(['school_id' => $schoolCirebon1->id]);

    $team3 = Team::factory()->create(['category_id' => $category->id, 'competition_division' => CompetitionDivision::INVITED, 'pot' => SeedingPot::POT_2, 'status' => TeamStatus::VERIFIED]);
    $team3->registration->update(['school_id' => $schoolBandung2->id]);

    $team4 = Team::factory()->create(['category_id' => $category->id, 'competition_division' => CompetitionDivision::INVITED, 'pot' => SeedingPot::POT_2, 'status' => TeamStatus::VERIFIED]);
    $team4->registration->update(['school_id' => $schoolIndramayu1->id]);

    $drawer = app(DrawGroups::class);
    $groups = $drawer->execute($category, 2);

    expect($groups)->toHaveCount(2);

    // Each group should have exactly 2 teams
    foreach ($groups as $group) {
        expect($group->teams)->toHaveCount(2);
    }

    // Verify Pot 1 teams are split in different groups
    $groupA = $groups->firstWhere('name', 'Grup A');
    $groupB = $groups->firstWhere('name', 'Grup B');

    $groupAPot1Count = $groupA->teams->where('pot', SeedingPot::POT_1)->count();
    $groupBPot1Count = $groupB->teams->where('pot', SeedingPot::POT_1)->count();

    expect($groupAPot1Count)->toBe(1)
        ->and($groupBPot1Count)->toBe(1);
});

test('generate group schedule creates round-robin matches for groups', function () {
    $tournament = Tournament::factory()->create(['status' => TournamentStatus::PUBLISHED]);
    $category = Category::factory()->create(['tournament_id' => $tournament->id]);

    $group = TournamentGroup::factory()->create(['category_id' => $category->id, 'name' => 'Grup A']);

    // 3 teams in group -> 3 pairings (1vs2, 1vs3, 2vs3)
    $team1 = Team::factory()->create(['category_id' => $category->id, 'tournament_group_id' => $group->id]);
    $team2 = Team::factory()->create(['category_id' => $category->id, 'tournament_group_id' => $group->id]);
    $team3 = Team::factory()->create(['category_id' => $category->id, 'tournament_group_id' => $group->id]);

    $scheduler = app(GenerateGroupSchedule::class);
    $matches = $scheduler->execute($category);

    expect($matches)->toHaveCount(3);
    foreach ($matches as $match) {
        expect($match->tournament_group_id)->toBe($group->id)
            ->and($match->status)->toBe(MatchStatus::SCHEDULED)
            ->and($match->home_team_id)->not->toBeNull()
            ->and($match->away_team_id)->not->toBeNull();
    }
});

test('update match score sets completed status and updates standings', function () {
    $tournament = Tournament::factory()->create(['status' => TournamentStatus::PUBLISHED]);
    $category = Category::factory()->create(['tournament_id' => $tournament->id]);
    $group = TournamentGroup::factory()->create(['category_id' => $category->id, 'name' => 'Grup A']);

    $teamA = Team::factory()->create(['category_id' => $category->id, 'tournament_group_id' => $group->id]);
    $teamB = Team::factory()->create(['category_id' => $category->id, 'tournament_group_id' => $group->id]);

    $match = TournamentMatch::factory()->create([
        'category_id' => $category->id,
        'tournament_group_id' => $group->id,
        'home_team_id' => $teamA->id,
        'away_team_id' => $teamB->id,
        'status' => MatchStatus::SCHEDULED,
    ]);

    // Team A wins 75 - 60
    $action = app(UpdateMatchScore::class);
    $updatedMatch = $action->execute($match, 75, 60);

    expect($updatedMatch->status)->toBe(MatchStatus::COMPLETED)
        ->and($updatedMatch->home_score)->toBe(75)
        ->and($updatedMatch->away_score)->toBe(60);

    // Compute standings
    $calculator = app(StandingCalculator::class);
    $standings = $calculator->calculate($group);

    expect($standings)->toHaveCount(2);

    // Rank 1: Team A (Winner: 2 pts, +15 diff)
    expect($standings[0]['team_id'])->toBe($teamA->id)
        ->and($standings[0]['points'])->toBe(2)
        ->and($standings[0]['won'])->toBe(1)
        ->and($standings[0]['goal_diff'])->toBe(15);

    // Rank 2: Team B (Loser: 1 pt, -15 diff)
    expect($standings[1]['team_id'])->toBe($teamB->id)
        ->and($standings[1]['points'])->toBe(1)
        ->and($standings[1]['lost'])->toBe(1)
        ->and($standings[1]['goal_diff'])->toBe(-15);
});

test('public schedule and standings page is accessible', function () {
    $tournament = Tournament::factory()->create(['status' => TournamentStatus::PUBLISHED, 'name' => 'Jamboree 2027']);
    $category = Category::factory()->create(['tournament_id' => $tournament->id]);
    $group = TournamentGroup::factory()->create(['category_id' => $category->id]);

    $response = $this->get(route('schedule.index', ['category' => $category->id]));

    $response->assertSuccessful();
    $response->assertSee('Jadwal Pertandingan');
    $response->assertSee($category->display_name);
});
