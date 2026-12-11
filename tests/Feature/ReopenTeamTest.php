<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\ReopenTeam;
use App\Enums\EducationLevel;
use App\Enums\Gender;
use App\Enums\RegistrationStatus;
use App\Enums\TeamStatus;
use App\Enums\TournamentStatus;
use App\Enums\UserRole;
use App\Livewire\Portal\Dashboard;
use App\Models\Category;
use App\Models\Player;
use App\Models\Registration;
use App\Models\School;
use App\Models\Team;
use App\Models\Tournament;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    $this->seed(RoleSeeder::class);

    $this->school = School::factory()->create(['name' => 'SMA Reopen Test']);
    $this->tournament = Tournament::factory()->create(['status' => TournamentStatus::PUBLISHED]);
    $this->category = Category::factory()->create([
        'tournament_id' => $this->tournament->id,
        'level' => EducationLevel::SMA,
        'gender' => Gender::PUTRA,
        'min_players' => 2,
        'max_players' => 12,
    ]);

    $this->registration = Registration::factory()->create([
        'tournament_id' => $this->tournament->id,
        'school_id' => $this->school->id,
        'status' => RegistrationStatus::LOI_SUBMITTED,
    ]);

    $this->team = Team::factory()->create([
        'registration_id' => $this->registration->id,
        'category_id' => $this->category->id,
        'status' => TeamStatus::REJECTED,
        'needs_review' => true,
        'review_reason' => 'Scan akta kelahiran pemain #7 buram, mohon unggah ulang.',
    ]);

    Player::factory()->create([
        'team_id' => $this->team->id,
        'jersey_number' => 7,
        'nisn' => '0076543210',
    ]);
    Player::factory()->create([
        'team_id' => $this->team->id,
        'jersey_number' => 8,
        'nisn' => '0076543211',
    ]);

    $this->registrant = User::factory()->create(['school_id' => $this->school->id]);
    $this->registrant->assignRole(UserRole::REGISTRANT->value);

    $this->committee = User::factory()->create();
    $this->committee->assignRole(UserRole::COMMITTEE->value);
});

test('reopen returns a rejected team to draft and keeps the rejection reason', function () {
    $reopened = app(ReopenTeam::class)->execute($this->team, $this->committee);

    expect($reopened->status)->toBe(TeamStatus::DRAFT)
        ->and($reopened->needs_review)->toBeFalse()
        ->and($reopened->review_reason)->toContain('Scan akta kelahiran pemain #7 buram');

    expect(Activity::query()
        ->where('description', 'Membuka kembali roster tim ke Draf')
        ->where('causer_id', $this->committee->id)
        ->exists())->toBeTrue();
});

test('reopen is rejected for teams that are not in rejected status', function () {
    foreach ([TeamStatus::DRAFT, TeamStatus::ROSTER_SUBMITTED, TeamStatus::VERIFIED, TeamStatus::WAITLISTED] as $status) {
        $team = Team::factory()->create([
            'registration_id' => $this->registration->id,
            'category_id' => $this->category->id,
            'status' => $status,
        ]);

        expect(fn () => app(ReopenTeam::class)->execute($team, $this->committee))
            ->toThrow(ValidationException::class)
            ->and($team->fresh()->status)->toBe($status);
    }
});

test('portal roster tab explains rejection to the registrant', function () {
    $this->actingAs($this->registrant);

    Livewire::test(Dashboard::class)
        ->set('selectedTeamId', $this->team->id)
        ->call('setTab', 'roster')
        ->assertSee('Tim ini ditolak panitia')
        ->assertSee('Scan akta kelahiran pemain #7 buram')
        ->assertSee('Berkas Ditolak');
});

test('after reopen the portal shows the reopened notice and roster is editable again', function () {
    app(ReopenTeam::class)->execute($this->team, $this->committee);

    $this->actingAs($this->registrant);

    Livewire::test(Dashboard::class)
        ->set('selectedTeamId', $this->team->id)
        ->call('setTab', 'roster')
        ->assertSee('Tim ini dibuka kembali oleh panitia')
        ->assertSee('Draf Roster')
        ->set('player_full_name', 'Pemain Revisi')
        ->set('player_nisn', '0099887766')
        ->set('player_birth_place', 'Indramayu')
        ->set('player_birth_date', '2010-01-01')
        ->set('player_grade', '10')
        ->set('player_jersey_number', 9)
        ->call('addPlayer')
        ->assertHasNoErrors();

    expect(Player::query()->where('nisn', '0099887766')->exists())->toBeTrue();
});

test('documents step offers the lock button again after reopen', function () {
    app(ReopenTeam::class)->execute($this->team, $this->committee);

    $this->actingAs($this->registrant);

    Livewire::test(Dashboard::class)
        ->call('setTab', 'documents')
        ->assertSee('Kunci & Serahkan ke Panitia')
        ->assertSee('Catatan panitia: Scan akta kelahiran pemain #7 buram');
});
