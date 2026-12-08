<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\SubmitLoi;
use App\Actions\SubmitRoster;
use App\Actions\UploadPrivateDocument;
use App\Enums\DocumentType;
use App\Enums\EducationLevel;
use App\Enums\EligibilityStrictness;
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
use App\Models\ServicePackage;
use App\Models\Team;
use App\Models\Tournament;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Database\Seeders\ServicePackageSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->seed(ServicePackageSeeder::class);
    Storage::fake('private');
});

test('registrant can access portal dashboard and see school details', function () {
    $school = School::factory()->create(['name' => 'SMA Trinitas Bandung']);
    $tournament = Tournament::factory()->create(['status' => TournamentStatus::PUBLISHED]);

    $user = User::factory()->create([
        'name' => 'Manager Trinitas',
        'school_id' => $school->id,
    ]);
    $user->assignRole(UserRole::REGISTRANT->value);

    $response = $this->actingAs($user)->get(route('portal.dashboard'));

    $response->assertSuccessful();
    $response->assertSee('SMA Trinitas Bandung');
    $response->assertSee('Portal Pendaftar');
});

test('submit_loi_action creates teams and associates services', function () {
    $school = School::factory()->create();
    $tournament = Tournament::factory()->create(['status' => TournamentStatus::PUBLISHED]);
    $cat1 = Category::factory()->create(['tournament_id' => $tournament->id, 'level' => EducationLevel::SMA, 'gender' => Gender::PUTRA]);
    $cat2 = Category::factory()->create(['tournament_id' => $tournament->id, 'level' => EducationLevel::SMA, 'gender' => Gender::PUTRI]);
    $package = ServicePackage::first() ?? ServicePackage::factory()->create();

    $registration = Registration::factory()->create([
        'school_id' => $school->id,
        'tournament_id' => $tournament->id,
        'status' => RegistrationStatus::DRAFT,
    ]);

    $action = app(SubmitLoi::class);
    $updated = $action->execute(
        $registration,
        [$cat1->id, $cat2->id],
        [
            'manager_name' => 'Budi Santoso',
            'manager_phone' => '081234567890',
            'manager_email' => 'budi@trinitas.sch.id',
            'notes' => 'Permintaan jadwal siang',
        ],
        [$package->id => 5]
    );

    expect($updated->status)->toBe(RegistrationStatus::LOI_SUBMITTED)
        ->and($updated->manager_name)->toBe('Budi Santoso')
        ->and($updated->loi_submitted_at)->not->toBeNull()
        ->and($updated->teams)->toHaveCount(2)
        ->and($updated->services)->toHaveCount(1)
        ->and($updated->services->first()->quantity)->toBe(5);
});

test('submit roster validates minimum players count', function () {
    $tournament = Tournament::factory()->create(['status' => TournamentStatus::PUBLISHED]);
    $category = Category::factory()->create([
        'tournament_id' => $tournament->id,
        'min_players' => 8,
        'max_players' => 12,
    ]);

    $registration = Registration::factory()->create(['tournament_id' => $tournament->id]);
    $team = Team::factory()->create([
        'registration_id' => $registration->id,
        'category_id' => $category->id,
        'status' => TeamStatus::DRAFT,
    ]);

    // Create only 5 players (less than min_players 8)
    Player::factory()->count(5)->sequence(fn ($seq) => ['jersey_number' => $seq->index + 1])->create([
        'team_id' => $team->id,
    ]);

    $action = app(SubmitRoster::class);

    expect(fn () => $action->execute($team))->toThrow(ValidationException::class);
});

test('submit roster flags team for review when eligibility strictness is warn', function () {
    $tournament = Tournament::factory()->create(['status' => TournamentStatus::PUBLISHED]);
    $category = Category::factory()->create([
        'tournament_id' => $tournament->id,
        'min_players' => 3,
        'max_players' => 12,
        'min_birth_date' => Carbon::parse('2009-01-01'),
        'max_birth_date' => Carbon::parse('2011-12-31'),
        'eligibility_strictness' => EligibilityStrictness::WARN,
    ]);

    $registration = Registration::factory()->create(['tournament_id' => $tournament->id]);
    $team = Team::factory()->create([
        'registration_id' => $registration->id,
        'category_id' => $category->id,
        'status' => TeamStatus::DRAFT,
    ]);

    // 2 valid players, 1 overage player born in 2007
    Player::factory()->create(['team_id' => $team->id, 'jersey_number' => 1, 'birth_date' => '2010-05-10']);
    Player::factory()->create(['team_id' => $team->id, 'jersey_number' => 2, 'birth_date' => '2009-08-15']);
    Player::factory()->create([
        'team_id' => $team->id,
        'full_name' => 'Senior Player',
        'jersey_number' => 3,
        'birth_date' => '2007-01-01',
    ]);

    $action = app(SubmitRoster::class);
    $lockedTeam = $action->execute($team);

    expect($lockedTeam->status)->toBe(TeamStatus::ROSTER_SUBMITTED)
        ->and($lockedTeam->needs_review)->toBeTrue()
        ->and($lockedTeam->review_reason)->toContain('Senior Player');
});

test('private document upload stores file in private disk with policy protection', function () {
    $schoolA = School::factory()->create(['name' => 'Sekolah A']);
    $schoolB = School::factory()->create(['name' => 'Sekolah B']);
    $tournament = Tournament::factory()->create();

    $userA = User::factory()->create(['school_id' => $schoolA->id]);
    $userA->assignRole(UserRole::REGISTRANT->value);

    $userB = User::factory()->create(['school_id' => $schoolB->id]);
    $userB->assignRole(UserRole::REGISTRANT->value);

    $admin = User::factory()->create();
    $admin->assignRole(UserRole::SUPER_ADMIN->value);

    $regA = Registration::factory()->create([
        'school_id' => $schoolA->id,
        'tournament_id' => $tournament->id,
    ]);

    $teamA = Team::factory()->create(['registration_id' => $regA->id]);
    $playerA = Player::factory()->create(['team_id' => $teamA->id]);

    $file = UploadedFile::fake()->create('akta_kelahiran.pdf', 500, 'application/pdf');

    $uploader = app(UploadPrivateDocument::class);
    $document = $uploader->execute($playerA, $file, DocumentType::BIRTH_CERT);

    expect($document->disk)->toBe('private')
        ->and(Storage::disk('private')->exists($document->path))->toBeTrue();

    // Owner school can download
    $this->actingAs($userA)
        ->get(route('documents.download', $document))
        ->assertSuccessful();

    // Another school cannot download (Forbidden 403)
    $this->actingAs($userB)
        ->get(route('documents.download', $document))
        ->assertForbidden();

    // Super admin can download
    $this->actingAs($admin, 'admin')
        ->get(route('documents.download', $document))
        ->assertSuccessful();
});

test('livewire portal dashboard allows interactive loi and player additions', function () {
    $school = School::factory()->create();
    $tournament = Tournament::factory()->create(['status' => TournamentStatus::PUBLISHED]);
    $category = Category::factory()->create([
        'tournament_id' => $tournament->id,
        'level' => EducationLevel::SMA,
        'gender' => Gender::PUTRA,
    ]);

    $user = User::factory()->create(['school_id' => $school->id]);
    $user->assignRole(UserRole::REGISTRANT->value);

    $this->actingAs($user);

    Livewire::test(Dashboard::class)
        ->set('selectedCategories', [$category->id])
        ->set('manager_name', 'Pak Pelatih')
        ->set('manager_phone', '0855512345')
        ->set('manager_email', 'pelatih@sekolah.sch.id')
        ->call('submitLoiAction')
        ->assertHasNoErrors()
        ->assertSee('Letter of Intent (LOI) dan pilihan tim berhasil disimpan');

    $team = Team::whereHas('registration', fn ($q) => $q->where('school_id', $school->id))->firstOrFail();

    Livewire::test(Dashboard::class)
        ->set('selectedTeamId', $team->id)
        ->set('player_full_name', 'Rizky Ramadhan')
        ->set('player_nisn', '0051234567')
        ->set('player_birth_place', 'Indramayu')
        ->set('player_birth_date', '2009-03-21')
        ->set('player_grade', '10 SMA')
        ->set('player_jersey_number', 23)
        ->call('addPlayer')
        ->assertHasNoErrors();

    expect(Player::where('nisn', '0051234567')->exists())->toBeTrue();
});
