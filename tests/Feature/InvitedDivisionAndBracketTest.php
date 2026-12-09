<?php

declare(strict_types=1);

use App\Actions\DrawGroups;
use App\Actions\GenerateInvoice;
use App\Actions\GenerateKnockoutBracket;
use App\Actions\SubmitLoi;
use App\Actions\UpdateMatchScore;
use App\Enums\CompetitionDivision;
use App\Enums\DiscountAppliesTo;
use App\Enums\DiscountStatus;
use App\Enums\DiscountType;
use App\Enums\EducationLevel;
use App\Enums\EntryPath;
use App\Enums\Gender;
use App\Enums\InvitationStatus;
use App\Enums\MatchRound;
use App\Enums\MatchStatus;
use App\Enums\TeamStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\DiscountRule;
use App\Models\Invitation;
use App\Models\Registration;
use App\Models\School;
use App\Models\Team;
use App\Models\Tournament;
use App\Models\TournamentGroup;
use App\Models\TournamentMatch;
use App\Models\User;
use Database\Seeders\InvitedSchoolsSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\TournamentSeeder;

test('submit loi auto-assigns competition division per team and preserves admin override', function () {
    $tournament = Tournament::factory()->create([
        'loi_deadline' => now()->addDays(10),
    ]);
    $smaPutra = Category::factory()->create([
        'tournament_id' => $tournament->id,
        'level' => EducationLevel::SMA,
        'gender' => Gender::PUTRA,
        'max_teams_per_school' => 2,
    ]);
    $smaPutri = Category::factory()->create([
        'tournament_id' => $tournament->id,
        'level' => EducationLevel::SMA,
        'gender' => Gender::PUTRI,
        'max_teams_per_school' => 2,
    ]);

    $school = School::factory()->create();
    $invitation = Invitation::factory()->create([
        'tournament_id' => $tournament->id,
        'school_id' => $school->id,
        'status' => InvitationStatus::CONFIRMED,
        'invited_category_ids' => [$smaPutra->id],
        'second_team_invited' => false,
    ]);

    $registration = Registration::factory()->create([
        'tournament_id' => $tournament->id,
        'school_id' => $school->id,
        'invitation_id' => $invitation->id,
        'entry_path' => EntryPath::INVITED,
    ]);

    $submitLoi = app(SubmitLoi::class);
    $submitLoi->execute(
        $registration,
        [],
        [
            'manager_name' => 'Coach Budi',
            'manager_phone' => '081234567890',
            'manager_email' => 'budi@example.com',
        ],
        [],
        [],
        [],
        [
            $smaPutra->id => 2, // Tim A = invited, Tim B = open
            $smaPutri->id => 1, // Not in invited_category_ids => open
        ]
    );

    $teamsPutra = Team::query()
        ->where('registration_id', $registration->id)
        ->where('category_id', $smaPutra->id)
        ->orderBy('id')
        ->get();

    $teamPutri = Team::query()
        ->where('registration_id', $registration->id)
        ->where('category_id', $smaPutri->id)
        ->firstOrFail();

    expect($teamsPutra)->toHaveCount(2)
        ->and($teamsPutra[0]->competition_division)->toBe(CompetitionDivision::INVITED)
        ->and($teamsPutra[1]->competition_division)->toBe(CompetitionDivision::OPEN)
        ->and($teamPutri->competition_division)->toBe(CompetitionDivision::OPEN);

    // Admin manually overrides Tim B to invited and Tim Putri to invited
    $teamsPutra[1]->update(['competition_division' => CompetitionDivision::INVITED]);
    $teamPutri->update(['competition_division' => CompetitionDivision::INVITED]);

    // Resubmitting LOI must preserve existing team overrides
    $submitLoi->execute(
        $registration->fresh(),
        [],
        [
            'manager_name' => 'Coach Budi',
            'manager_phone' => '081234567890',
            'manager_email' => 'budi@example.com',
        ],
        [],
        [],
        [],
        [
            $smaPutra->id => 2,
            $smaPutri->id => 1,
        ]
    );

    expect($teamsPutra[1]->fresh()->competition_division)->toBe(CompetitionDivision::INVITED)
        ->and($teamPutri->fresh()->competition_division)->toBe(CompetitionDivision::INVITED);
});

test('pricing and invoice separate invited deposit from open teams and apply discounts to open teams only', function () {
    $tournament = Tournament::factory()->create([
        'invited_registration_free' => true,
        'invited_deposit_amount' => 500000,
    ]);
    $cat = Category::factory()->create([
        'tournament_id' => $tournament->id,
        'fee' => 1000000,
        'max_teams_per_school' => 3,
    ]);

    DiscountRule::factory()->create([
        'tournament_id' => $tournament->id,
        'min_teams' => 2,
        'applies_to' => DiscountAppliesTo::SECOND_TEAM_ONWARD,
        'type' => DiscountType::PERCENT,
        'value' => 20,
        'status' => DiscountStatus::ACTIVE,
    ]);

    $school = School::factory()->create();
    $registration = Registration::factory()->create([
        'tournament_id' => $tournament->id,
        'school_id' => $school->id,
        'entry_path' => EntryPath::INVITED,
    ]);

    // 1 invited team (Rp 0 reg + Rp 500.000 deposit) + 1 open team (Rp 1.000.000 reg, no multi-team discount because open count = 1)
    Team::factory()->create([
        'registration_id' => $registration->id,
        'category_id' => $cat->id,
        'competition_division' => CompetitionDivision::INVITED,
    ]);
    Team::factory()->create([
        'registration_id' => $registration->id,
        'category_id' => $cat->id,
        'competition_division' => CompetitionDivision::OPEN,
    ]);

    $invoice = app(GenerateInvoice::class)->execute($registration->fresh(['teams']));

    expect($invoice->deposit_total)->toBe(500000)
        ->and($invoice->discount_total)->toBe(0)
        ->and($invoice->subtotal)->toBe(1500000)
        ->and($invoice->final_amount)->toBe(1500000)
        ->and($invoice->items->where('item_type', 'deposit'))->toHaveCount(1);

    // Add a 2nd open team => now open teams = 2 => 20% discount applies to the 2nd open team (Rp 200.000)
    Team::factory()->create([
        'registration_id' => $registration->id,
        'category_id' => $cat->id,
        'competition_division' => CompetitionDivision::OPEN,
    ]);

    $invoice2 = app(GenerateInvoice::class)->execute($registration->fresh(['teams']));

    expect($invoice2->deposit_total)->toBe(500000)
        ->and($invoice2->discount_total)->toBe(200000)
        ->and($invoice2->subtotal)->toBe(2500000)
        ->and($invoice2->final_amount)->toBe(2300000);
});

test('draw groups and generate knockout bracket isolate divisions and advance winners', function () {
    $tournament = Tournament::factory()->create();
    $category = Category::factory()->create(['tournament_id' => $tournament->id]);

    // 2 invited teams
    $invitedTeams = collect();
    for ($i = 0; $i < 2; $i++) {
        $reg = Registration::factory()->create(['tournament_id' => $tournament->id]);
        $invitedTeams->push(Team::factory()->create([
            'registration_id' => $reg->id,
            'category_id' => $category->id,
            'competition_division' => CompetitionDivision::INVITED,
            'status' => TeamStatus::VERIFIED,
        ]));
    }

    // 3 open teams (2 from same school to verify separation + 1 from another school => 4-slot bracket with 1 BYE)
    $openReg1 = Registration::factory()->create(['tournament_id' => $tournament->id]);
    $openReg2 = Registration::factory()->create(['tournament_id' => $tournament->id]);
    $openTeamA = Team::factory()->create([
        'registration_id' => $openReg1->id,
        'category_id' => $category->id,
        'team_label' => 'Tim A',
        'competition_division' => CompetitionDivision::OPEN,
        'status' => TeamStatus::VERIFIED,
    ]);
    $openTeamB = Team::factory()->create([
        'registration_id' => $openReg1->id,
        'category_id' => $category->id,
        'team_label' => 'Tim B',
        'competition_division' => CompetitionDivision::OPEN,
        'status' => TeamStatus::VERIFIED,
    ]);
    $openTeamC = Team::factory()->create([
        'registration_id' => $openReg2->id,
        'category_id' => $category->id,
        'competition_division' => CompetitionDivision::OPEN,
        'status' => TeamStatus::VERIFIED,
    ]);

    // Draw groups for invited division only
    $groups = app(DrawGroups::class)->execute($category, 1, CompetitionDivision::INVITED);
    expect($groups)->toHaveCount(1)
        ->and($groups->first()->division)->toBe(CompetitionDivision::INVITED)
        ->and($groups->first()->teams)->toHaveCount(2);

    // Open teams remain ungrouped
    expect($openTeamA->fresh()->tournament_group_id)->toBeNull();

    // Generate knockout bracket for open division (3 teams => 4-slot bracket => 2 Round 1 matches + 1 Final = 3 matches)
    $matches = app(GenerateKnockoutBracket::class)->execute($category, CompetitionDivision::OPEN);
    expect($matches)->toHaveCount(3);

    $round1 = $matches->where('round_number', 1)->values();
    $final = $matches->where('round_number', 2)->firstOrFail();

    expect($round1)->toHaveCount(2)
        ->and($final->round)->toBe(MatchRound::FINAL);

    // One Round 1 match is a BYE and auto-advanced its home team to Final
    $byeMatch = $round1->firstWhere('status', MatchStatus::COMPLETED);
    expect($byeMatch)->not->toBeNull()
        ->and($byeMatch->notes)->toBe('Lolos otomatis (BYE)');

    // Complete the other Round 1 match and verify winner advances to Final
    $liveMatch = $round1->firstWhere('status', MatchStatus::SCHEDULED);
    expect($liveMatch)->not->toBeNull();

    app(UpdateMatchScore::class)->execute($liveMatch, 65, 50);

    $final->refresh();
    expect($final->home_team_id)->not->toBeNull()
        ->and($final->away_team_id)->not->toBeNull();
});

test('portal bagan page shows group and knockout views without division labels', function () {
    $this->seed(RoleSeeder::class);

    $tournament = Tournament::factory()->create();
    $category = Category::factory()->create([
        'tournament_id' => $tournament->id,
        'level' => EducationLevel::SMA,
        'gender' => Gender::PUTRA,
    ]);

    $school = School::factory()->create(['name' => 'SMAN Uji Coba']);
    $user = User::factory()->create([
        'school_id' => $school->id,
    ]);
    $user->assignRole(UserRole::REGISTRANT->value);
    $registration = Registration::factory()->create([
        'tournament_id' => $tournament->id,
        'school_id' => $school->id,
    ]);

    $group = TournamentGroup::create([
        'category_id' => $category->id,
        'division' => CompetitionDivision::INVITED->value,
        'name' => 'Grup A',
    ]);

    $teamA = Team::factory()->create([
        'registration_id' => $registration->id,
        'category_id' => $category->id,
        'team_label' => 'Tim A',
        'competition_division' => CompetitionDivision::INVITED,
        'tournament_group_id' => $group->id,
        'status' => TeamStatus::VERIFIED,
    ]);

    $teamB = Team::factory()->create([
        'registration_id' => $registration->id,
        'category_id' => $category->id,
        'team_label' => 'Tim B',
        'competition_division' => CompetitionDivision::OPEN,
        'tournament_group_id' => null,
        'status' => TeamStatus::VERIFIED,
    ]);

    $opponentReg = Registration::factory()->create(['tournament_id' => $tournament->id]);
    $opponentTeam = Team::factory()->create([
        'registration_id' => $opponentReg->id,
        'category_id' => $category->id,
        'competition_division' => CompetitionDivision::OPEN,
        'status' => TeamStatus::VERIFIED,
    ]);

    TournamentMatch::create([
        'category_id' => $category->id,
        'division' => CompetitionDivision::OPEN->value,
        'round' => MatchRound::FINAL,
        'round_number' => 1,
        'match_order' => 1,
        'match_number' => 1,
        'home_team_id' => $teamB->id,
        'away_team_id' => $opponentTeam->id,
        'status' => MatchStatus::SCHEDULED,
    ]);

    $response = $this->actingAs($user)->get(route('portal.brackets'));

    $response->assertOk()
        ->assertSee('Bagan & Jadwal Pertandingan Tim')
        ->assertSee('Klasemen Grup A')
        ->assertDontSee('Divisi Undangan')
        ->assertDontSee('Divisi Umum');
});

test('invited schools seeder populates 24 unique schools covering 38 invited category slots', function () {
    $this->seed(TournamentSeeder::class);
    $this->seed(InvitedSchoolsSeeder::class);

    $invitations = Invitation::withoutGlobalScopes()->get();
    $totalCategorySlots = $invitations->sum(
        fn (Invitation $inv): int => count($inv->invited_category_ids ?? [])
    );

    expect($invitations)->toHaveCount(24)
        ->and($totalCategorySlots)->toBe(38)
        ->and(School::withoutGlobalScopes()->whereNotNull('phone')->count())->toBe(17);
});
