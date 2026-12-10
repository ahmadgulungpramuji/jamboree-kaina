<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\StorePlayerPhoto;
use App\Actions\SubmitRoster;
use App\Enums\DocumentType;
use App\Enums\EducationLevel;
use App\Enums\Gender;
use App\Enums\RegistrationStatus;
use App\Enums\TeamStatus;
use App\Enums\TournamentStatus;
use App\Enums\UserRole;
use App\Livewire\Portal\Dashboard;
use App\Models\Category;
use App\Models\Document;
use App\Models\Player;
use App\Models\Registration;
use App\Models\School;
use App\Models\Team;
use App\Models\Tournament;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    Storage::fake('private');

    $this->school = School::factory()->create(['name' => 'SMA Foto Test']);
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
        'status' => TeamStatus::DRAFT,
    ]);

    $this->user = User::factory()->create(['school_id' => $this->school->id]);
    $this->user->assignRole(UserRole::REGISTRANT->value);
});

/**
 * Create a player on $team with a jersey number and return it.
 */
function makePlayer(Team $team, int $jersey, ?string $nisn = null): Player
{
    return Player::factory()->create([
        'team_id' => $team->id,
        'jersey_number' => $jersey,
        'nisn' => $nisn ?? '00'.str_pad((string) $jersey, 8, '0', STR_PAD_LEFT),
        'birth_date' => '2010-05-01',
    ]);
}

/**
 * Attach the documents required before a roster can be locked.
 */
function attachRequiredPlayerDocuments(Player $player): void
{
    foreach ([DocumentType::BIRTH_CERT, DocumentType::REPORT_CARD] as $type) {
        Document::factory()->create([
            'documentable_type' => Player::class,
            'documentable_id' => $player->id,
            'type' => $type,
        ]);
    }
}

test('player can be added without a profile photo', function () {
    $this->actingAs($this->user);

    Livewire::test(Dashboard::class)
        ->set('selectedTeamId', $this->team->id)
        ->set('player_full_name', 'Tanpa Foto')
        ->set('player_nisn', '0011112222')
        ->set('player_birth_place', 'Indramayu')
        ->set('player_birth_date', '2010-01-01')
        ->set('player_grade', '10')
        ->set('player_jersey_number', 5)
        ->call('addPlayer')
        ->assertHasNoErrors();

    $player = Player::where('nisn', '0011112222')->firstOrFail();
    expect($player->documents()->where('type', DocumentType::PHOTO->value)->count())->toBe(0);
});

test('player can be added with an optional profile photo stored privately', function () {
    $this->actingAs($this->user);

    Livewire::test(Dashboard::class)
        ->set('selectedTeamId', $this->team->id)
        ->set('player_full_name', 'Dengan Foto')
        ->set('player_nisn', '0033334444')
        ->set('player_birth_place', 'Indramayu')
        ->set('player_birth_date', '2010-01-01')
        ->set('player_grade', '10')
        ->set('player_jersey_number', 6)
        ->set('player_photo', UploadedFile::fake()->image('foto6.jpg'))
        ->call('addPlayer')
        ->assertHasNoErrors();

    $player = Player::where('nisn', '0033334444')->firstOrFail();
    $photo = $player->documents()->where('type', DocumentType::PHOTO->value)->first();

    expect($photo)->not->toBeNull()
        ->and($photo->disk)->toBe('private')
        ->and(Storage::disk('private')->exists($photo->path))->toBeTrue();
});

test('storing a new photo replaces the previous one keeping a single active photo', function () {
    $player = makePlayer($this->team, 7);
    $action = app(StorePlayerPhoto::class);

    $first = $action->execute($player, UploadedFile::fake()->image('pertama.jpg'));
    $second = $action->execute($player, UploadedFile::fake()->image('kedua.jpg'));

    expect($player->documents()->where('type', DocumentType::PHOTO->value)->count())->toBe(1)
        ->and(Storage::disk('private')->exists($second->path))->toBeTrue()
        ->and(Storage::disk('private')->exists($first->path))->toBeFalse();
});

test('roster lock is rejected when a player has no profile photo', function () {
    makePlayer($this->team, 8);
    $withPhoto = makePlayer($this->team, 9);
    app(StorePlayerPhoto::class)->execute($withPhoto, UploadedFile::fake()->image('foto9.jpg'));

    try {
        app(SubmitRoster::class)->execute($this->team);
        $this->fail('SubmitRoster should have thrown a ValidationException.');
    } catch (ValidationException $e) {
        expect($e->validator->errors()->get('players'))->not->toBeEmpty()
            ->and(implode(' ', $e->validator->errors()->get('players')))->toContain('#8');
    }

    expect($this->team->fresh()->status)->toBe(TeamStatus::DRAFT);
});

test('roster lock succeeds when every player has a profile photo and required documents', function () {
    foreach ([10, 11] as $jersey) {
        $player = makePlayer($this->team, $jersey);
        app(StorePlayerPhoto::class)->execute($player, UploadedFile::fake()->image("foto{$jersey}.jpg"));
        attachRequiredPlayerDocuments($player);
    }

    $locked = app(SubmitRoster::class)->execute($this->team);

    expect($locked->status)->toBe(TeamStatus::ROSTER_SUBMITTED);
});

test('livewire roster lock shows players error when photo is missing', function () {
    makePlayer($this->team, 12);
    makePlayer($this->team, 13);

    $this->actingAs($this->user);

    Livewire::test(Dashboard::class)
        ->set('selectedTeamId', $this->team->id)
        ->call('submitRosterAction', $this->team->id)
        ->assertHasErrors(['players'])
        ->assertSee('Foto profil belum diunggah');

    expect($this->team->fresh()->status)->toBe(TeamStatus::DRAFT);
});

test('player photo can be uploaded and removed via livewire while team is draft', function () {
    $player = makePlayer($this->team, 14);

    $this->actingAs($this->user);

    Livewire::test(Dashboard::class)
        ->set('selectedTeamId', $this->team->id)
        ->set('photoTargetPlayerId', $player->id)
        ->set('playerPhotoFile', UploadedFile::fake()->image('live14.jpg'))
        ->call('savePlayerPhoto')
        ->assertHasNoErrors();

    expect($player->documents()->where('type', DocumentType::PHOTO->value)->count())->toBe(1);

    Livewire::test(Dashboard::class)
        ->set('selectedTeamId', $this->team->id)
        ->call('removePlayerPhoto', app(StorePlayerPhoto::class), $player->id)
        ->assertHasNoErrors();

    expect($player->documents()->where('type', DocumentType::PHOTO->value)->count())->toBe(0);
});

test('profile photo preview is only accessible to the owning school and admins', function () {
    $player = makePlayer($this->team, 15);
    $photo = app(StorePlayerPhoto::class)->execute($player, UploadedFile::fake()->image('foto15.jpg'));

    $otherSchool = School::factory()->create();
    $otherUser = User::factory()->create(['school_id' => $otherSchool->id]);
    $otherUser->assignRole(UserRole::REGISTRANT->value);

    $admin = User::factory()->create();
    $admin->assignRole(UserRole::SUPER_ADMIN->value);

    $this->actingAs($this->user)
        ->get(route('documents.preview', $photo))
        ->assertSuccessful()
        ->assertHeader('cache-control', 'no-store, private');

    $this->actingAs($otherUser)
        ->get(route('documents.preview', $photo))
        ->assertForbidden();

    $this->actingAs($admin, 'admin')
        ->get(route('documents.preview', $photo))
        ->assertSuccessful();
});

test('photo type is hidden from the documents step and photo does not complete step 3', function () {
    foreach ([16, 17] as $jersey) {
        $player = makePlayer($this->team, $jersey);
        app(StorePlayerPhoto::class)->execute($player, UploadedFile::fake()->image("foto{$jersey}.jpg"));
    }

    // Photos alone never satisfy the required player documents.
    expect(fn () => app(SubmitRoster::class)->execute($this->team->fresh()))
        ->toThrow(ValidationException::class);

    $this->actingAs($this->user);

    Livewire::test(Dashboard::class)
        ->call('setTab', 'documents')
        ->assertDontSee('Pas Foto 3x4')
        ->assertSee('Belum Ada Berkas');
});

test('photo documents are excluded from uploadable document types', function () {
    expect(DocumentType::uploadableCases())->not->toContain(DocumentType::PHOTO)
        ->and(DocumentType::cases())->toContain(DocumentType::PHOTO);
});
