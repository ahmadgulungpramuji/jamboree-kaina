<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\StorePlayerPhoto;
use App\Actions\SubmitLoi;
use App\Actions\SubmitRoster;
use App\Actions\UploadPrivateDocument;
use App\Enums\DocumentType;
use App\Enums\EducationLevel;
use App\Enums\EligibilityStrictness;
use App\Enums\Gender;
use App\Enums\RegistrationStatus;
use App\Enums\ServiceType;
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

    // 2 valid players, 1 overage player born in 2007 (all with profile photos)
    $warnPlayers = [
        Player::factory()->create(['team_id' => $team->id, 'jersey_number' => 1, 'birth_date' => '2010-05-10']),
        Player::factory()->create(['team_id' => $team->id, 'jersey_number' => 2, 'birth_date' => '2009-08-15']),
        Player::factory()->create([
            'team_id' => $team->id,
            'full_name' => 'Senior Player',
            'jersey_number' => 3,
            'birth_date' => '2007-01-01',
        ]),
    ];

    foreach ($warnPlayers as $warnPlayer) {
        app(StorePlayerPhoto::class)->execute($warnPlayer, UploadedFile::fake()->image("warn{$warnPlayer->jersey_number}.jpg"));
    }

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
        ->set('school_name', $school->name)
        ->set('school_address', 'Jl. Raya Indramayu No. 10')
        ->set('school_city', 'Kab. Indramayu')
        ->set('school_province', 'Jawa Barat')
        ->set('principal_name', 'Drs. H. Ahmad Fauzi, M.Pd')
        ->set('selectedCategories', [$category->id])
        ->set('estimated_players_sma', 12)
        ->set('total_delegation', 15)
        ->set('manager_name', 'Pak Pelatih')
        ->set('manager_phone', '0855512345')
        ->set('manager_email', 'pelatih@sekolah.sch.id')
        ->call('submitLoiAction')
        ->assertHasNoErrors()
        ->assertSee('Formulir Konfirmasi (LOI) berhasil disimpan');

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

test('new registrant without school_id gets isolated school instead of first seeded school', function () {
    $seededSchool = School::factory()->create(['name' => 'SMA 9 Bandung']);
    $tournament = Tournament::factory()->create(['status' => TournamentStatus::PUBLISHED]);

    $user = User::factory()->create(['school_id' => null]);
    $user->assignRole(UserRole::REGISTRANT->value);

    $this->actingAs($user);

    Livewire::test(Dashboard::class)
        ->assertDontSee('SMA 9 Bandung')
        ->assertSee('Lengkapi Data Sekolah');

    $user->refresh();
    expect($user->school_id)->not->toBeNull()
        ->and($user->school_id)->not->toBe($seededSchool->id);
});

test('sequential step locking blocks roster, documents, and payment until previous stage completes', function () {
    $school = School::factory()->create();
    $tournament = Tournament::factory()->create(['status' => TournamentStatus::PUBLISHED]);
    Category::factory()->create([
        'tournament_id' => $tournament->id,
        'level' => EducationLevel::SMA,
        'gender' => Gender::PUTRA,
    ]);

    $user = User::factory()->create(['school_id' => $school->id]);
    $user->assignRole(UserRole::REGISTRANT->value);

    $this->actingAs($user);

    // Tahap 2, 3, 4 can be clicked to preview locked notice, but cannot add player/upload doc
    Livewire::test(Dashboard::class)
        ->call('setTab', 'roster')
        ->assertSee('Tahap 2 Terkunci')
        ->call('addPlayer')
        ->assertSee('Selesaikan dan simpan Tahap 1')
        ->call('setTab', 'documents')
        ->assertSee('Tahap 3 Terkunci')
        ->call('setTab', 'summary')
        ->assertSee('Tahap 4 Terkunci');

    expect(Player::count())->toBe(0);
});

test('registrant can download loi 6.1 pdf and another school gets 403', function () {
    $schoolA = School::factory()->create(['name' => 'SMA Negeri 1 Indramayu', 'address' => 'Jl. Soekarno Hatta']);
    $schoolB = School::factory()->create(['name' => 'SMA Lain']);
    $tournament = Tournament::factory()->create(['status' => TournamentStatus::PUBLISHED]);

    $userA = User::factory()->create(['school_id' => $schoolA->id]);
    $userA->assignRole(UserRole::REGISTRANT->value);

    $userB = User::factory()->create(['school_id' => $schoolB->id]);
    $userB->assignRole(UserRole::REGISTRANT->value);

    $registration = Registration::factory()->create([
        'school_id' => $schoolA->id,
        'tournament_id' => $tournament->id,
        'status' => RegistrationStatus::LOI_SUBMITTED,
        'principal_name' => 'Kepala Sekolah A',
    ]);

    $this->actingAs($userA)
        ->get(route('registrations.loi_pdf', $registration))
        ->assertSuccessful()
        ->assertHeader('content-type', 'application/pdf');

    $this->actingAs($userB)
        ->get(route('registrations.loi_pdf', $registration))
        ->assertNotFound();
});

test('registrant cannot add more players than category max_players', function () {
    $school = School::factory()->create();
    $tournament = Tournament::factory()->create(['status' => TournamentStatus::PUBLISHED]);
    $category = Category::factory()->create([
        'tournament_id' => $tournament->id,
        'level' => EducationLevel::SMA,
        'gender' => Gender::PUTRA,
        'min_players' => 2,
        'max_players' => 3,
    ]);

    $registration = Registration::factory()->create([
        'school_id' => $school->id,
        'tournament_id' => $tournament->id,
        'status' => RegistrationStatus::LOI_SUBMITTED,
    ]);

    $team = Team::factory()->create([
        'registration_id' => $registration->id,
        'category_id' => $category->id,
        'status' => TeamStatus::DRAFT,
    ]);

    Player::factory()->count(3)->sequence(fn ($seq) => ['jersey_number' => $seq->index + 1])->create([
        'team_id' => $team->id,
    ]);

    $user = User::factory()->create(['school_id' => $school->id]);
    $user->assignRole(UserRole::REGISTRANT->value);

    $this->actingAs($user);

    Livewire::test(Dashboard::class)
        ->set('selectedTeamId', $team->id)
        ->assertSee('Roster Penuh (3/3)')
        ->set('player_full_name', 'Pemain Keempat')
        ->set('player_nisn', '0099887766')
        ->set('player_birth_place', 'Indramayu')
        ->set('player_birth_date', '2010-05-01')
        ->set('player_grade', '11')
        ->set('player_jersey_number', 99)
        ->call('addPlayer')
        ->assertHasErrors(['players']);

    expect($team->players()->count())->toBe(3);
});

test('loi pdf view renders category checkmarks and bagian 6.1 service labels accurately', function () {
    $school = School::factory()->create(['name' => 'SMA Negeri 1 Indramayu']);
    $tournament = Tournament::factory()->create(['status' => TournamentStatus::PUBLISHED]);
    $smpPutra = Category::factory()->create([
        'tournament_id' => $tournament->id,
        'level' => EducationLevel::SMP,
        'gender' => Gender::PUTRA,
    ]);
    $smaPutri = Category::factory()->create([
        'tournament_id' => $tournament->id,
        'level' => EducationLevel::SMA,
        'gender' => Gender::PUTRI,
    ]);

    $registration = Registration::factory()->create([
        'school_id' => $school->id,
        'tournament_id' => $tournament->id,
        'status' => RegistrationStatus::LOI_SUBMITTED,
        'estimated_players_smp' => 10,
        'estimated_players_sma' => 12,
        'total_delegation' => 24,
    ]);

    Team::factory()->create([
        'registration_id' => $registration->id,
        'category_id' => $smpPutra->id,
    ]);
    Team::factory()->create([
        'registration_id' => $registration->id,
        'category_id' => $smaPutri->id,
    ]);

    $hotelPkg = ServicePackage::factory()->create([
        'tournament_id' => $tournament->id,
        'type' => ServiceType::HOTEL,
        'name' => 'Akomodasi Hotel Rekanan (Twin/Triple)',
        'is_active' => true,
    ]);
    ServicePackage::factory()->create([
        'tournament_id' => $tournament->id,
        'type' => ServiceType::SHUTTLE,
        'name' => 'Shuttle Lokal Kontingen (Stasiun / Venue / Hotel)',
        'is_active' => true,
    ]);
    ServicePackage::factory()->create([
        'tournament_id' => $tournament->id,
        'type' => ServiceType::MEAL,
        'name' => 'Paket Meal Box Harian Atlet & Ofisial',
        'is_active' => true,
    ]);

    $registration->services()->create([
        'service_package_id' => $hotelPkg->id,
        'quantity' => 4,
    ]);

    $servicePackages = ServicePackage::query()
        ->where('tournament_id', $tournament->id)
        ->where('is_active', true)
        ->orderBy('id')
        ->get();

    $registration->load(['tournament', 'school', 'teams.category', 'services.servicePackage']);

    $html = view('pdf.loi', [
        'registration' => $registration,
        'servicePackages' => $servicePackages,
    ])->render();

    expect($html)
        ->toContain('6.1 Formulir Konfirmasi Keikutsertaan (Letter of Intent)')
        ->toContain('Paket Bundling Akomodasi Hotel Rekanan (Perkiraan kebutuhan: 4 Kamar)')
        ->toContain('Koordinasi Transportasi Lokal / Shuttle (Titik tiba: Stasiun Jatibarang / Stasiun Cirebon / Bus Rombongan)')
        ->toContain('Paket Konsumsi (Meal Box) Harian selama hari pertandingan')
        ->and(substr_count($html, '&#10003;'))->toBe(3); // 2 selected teams (SMP Putra, SMA Putri) + 1 selected hotel service
});

test('per-category player estimates sum accurately across putra and putri in same level', function () {
    $school = School::factory()->create();
    $tournament = Tournament::factory()->create(['status' => TournamentStatus::PUBLISHED]);
    $smaPutra = Category::factory()->create([
        'tournament_id' => $tournament->id,
        'level' => EducationLevel::SMA,
        'gender' => Gender::PUTRA,
    ]);
    $smaPutri = Category::factory()->create([
        'tournament_id' => $tournament->id,
        'level' => EducationLevel::SMA,
        'gender' => Gender::PUTRI,
    ]);

    $user = User::factory()->create(['school_id' => $school->id]);
    $user->assignRole(UserRole::REGISTRANT->value);

    $this->actingAs($user);

    Livewire::test(Dashboard::class)
        ->set('school_name', $school->name)
        ->set('school_address', 'Jl. Sudirman No. 1')
        ->set('school_city', 'Indramayu')
        ->set('school_province', 'Jawa Barat')
        ->set('principal_name', 'Kepala Sekolah SMA')
        ->set('selectedCategories', [$smaPutra->id, $smaPutri->id])
        ->set('estimatedPlayersByCategory', [
            $smaPutra->id => 10,
            $smaPutri->id => 10,
        ])
        ->set('total_delegation', null)
        ->set('manager_name', 'Manajer SMA')
        ->set('manager_phone', '081234567890')
        ->set('manager_email', 'sma@sekolah.sch.id')
        ->call('submitLoiAction')
        ->assertHasNoErrors();

    $registration = Registration::query()
        ->where('school_id', $school->id)
        ->with(['teams.category', 'tournament', 'school', 'services.servicePackage'])
        ->firstOrFail();

    expect($registration->estimated_players_sma)->toBe(20)
        ->and($registration->total_delegation)->toBe(20)
        ->and($registration->teams)->toHaveCount(2)
        ->and($registration->teams->pluck('estimated_players')->all())->toBe([10, 10]);

    $html = view('pdf.loi', [
        'registration' => $registration,
        'servicePackages' => collect(),
    ])->render();

    expect($html)
        ->toContain('20 Atlet')
        ->toContain('Total Tim: 2 Tim')
        ->toContain('20 Orang');
});

test('school can register two teams in the same category and cannot share duplicate nisn across teams', function () {
    $school = School::factory()->create();
    $tournament = Tournament::factory()->create(['status' => TournamentStatus::PUBLISHED]);
    $smaPutra = Category::factory()->create([
        'tournament_id' => $tournament->id,
        'level' => EducationLevel::SMA,
        'gender' => Gender::PUTRA,
        'max_teams_per_school' => 2,
    ]);

    $user = User::factory()->create(['school_id' => $school->id]);
    $user->assignRole(UserRole::REGISTRANT->value);

    $this->actingAs($user);

    // Exceeding max_teams_per_school (3 > 2) is rejected
    Livewire::test(Dashboard::class)
        ->set('school_name', $school->name)
        ->set('school_address', 'Jl. Merdeka No. 1')
        ->set('school_city', 'Indramayu')
        ->set('school_province', 'Jawa Barat')
        ->set('principal_name', 'Kepala Sekolah')
        ->set('categoryTeamCounts', [$smaPutra->id => 3])
        ->set('manager_name', 'Manajer')
        ->set('manager_phone', '081234567890')
        ->set('manager_email', 'mgr@sekolah.sch.id')
        ->call('submitLoiAction')
        ->assertHasErrors(['categories']);

    // Registering 2 teams in SMA Putra succeeds with auto Tim A & Tim B labels
    Livewire::test(Dashboard::class)
        ->set('school_name', $school->name)
        ->set('school_address', 'Jl. Merdeka No. 1')
        ->set('school_city', 'Indramayu')
        ->set('school_province', 'Jawa Barat')
        ->set('principal_name', 'Kepala Sekolah')
        ->set('categoryTeamCounts', [$smaPutra->id => 2])
        ->set('teamEstimatedPlayers', [
            $smaPutra->id => [0 => 10, 1 => 10],
        ])
        ->set('total_delegation', null)
        ->set('manager_name', 'Manajer')
        ->set('manager_phone', '081234567890')
        ->set('manager_email', 'mgr@sekolah.sch.id')
        ->call('submitLoiAction')
        ->assertHasNoErrors();

    $registration = Registration::query()
        ->where('school_id', $school->id)
        ->with(['teams.category', 'tournament', 'school', 'services.servicePackage'])
        ->firstOrFail();

    expect($registration->teams)->toHaveCount(2)
        ->and($registration->teams->pluck('team_label')->all())->toBe(['Tim A', 'Tim B'])
        ->and($registration->teams->pluck('estimated_players')->all())->toBe([10, 10])
        ->and($registration->estimated_players_sma)->toBe(20)
        ->and($registration->total_delegation)->toBe(20);

    $html = view('pdf.loi', [
        'registration' => $registration,
        'servicePackages' => collect(),
    ])->render();

    expect($html)
        ->toContain('Ya (2 Tim)')
        ->toContain('Total Tim: 2 Tim')
        ->toContain('20 Atlet')
        ->toContain('20 Orang');

    // Adding the same NISN to Tim B after registering it in Tim A is rejected
    [$teamA, $teamB] = $registration->teams->all();

    Livewire::test(Dashboard::class)
        ->set('selectedTeamId', $teamA->id)
        ->set('player_full_name', 'Pemain Satu')
        ->set('player_nisn', '1234567890')
        ->set('player_birth_place', 'Indramayu')
        ->set('player_birth_date', '2009-01-01')
        ->set('player_grade', '11')
        ->set('player_jersey_number', 7)
        ->call('addPlayer')
        ->assertHasNoErrors();

    Livewire::test(Dashboard::class)
        ->set('selectedTeamId', $teamB->id)
        ->set('player_full_name', 'Pemain Duplikat')
        ->set('player_nisn', '1234567890')
        ->set('player_birth_place', 'Indramayu')
        ->set('player_birth_date', '2009-01-01')
        ->set('player_grade', '11')
        ->set('player_jersey_number', 8)
        ->call('addPlayer')
        ->assertHasErrors(['player_nisn']);
});

test('perkiraan pemain melebihi max_players kategori ditolak saat submit LOI', function () {
    $school = School::factory()->create();
    $tournament = Tournament::factory()->create(['status' => TournamentStatus::PUBLISHED]);
    $category = Category::factory()->create([
        'tournament_id' => $tournament->id,
        'level' => EducationLevel::SMA,
        'gender' => Gender::PUTRA,
        'max_players' => 12,
        'max_teams_per_school' => 2,
    ]);

    $user = User::factory()->create(['school_id' => $school->id]);
    $user->assignRole(UserRole::REGISTRANT->value);

    $this->actingAs($user);

    Livewire::test(Dashboard::class)
        ->set('school_name', $school->name)
        ->set('school_address', 'Jl. Merdeka No. 1')
        ->set('school_city', 'Indramayu')
        ->set('school_province', 'Jawa Barat')
        ->set('principal_name', 'Kepala Sekolah')
        ->set('categoryTeamCounts', [$category->id => 1])
        ->set('teamEstimatedPlayers', [$category->id => [0 => 13]])
        ->set('manager_name', 'Manajer')
        ->set('manager_phone', '081234567890')
        ->set('manager_email', 'mgr@sekolah.sch.id')
        ->call('submitLoiAction')
        ->assertHasErrors(['teamEstimatedPlayers']);

    expect(Team::query()->where('category_id', $category->id)->count())->toBe(0);
});

test('perkiraan pemain tepat di max_players kategori diterima saat submit LOI', function () {
    $school = School::factory()->create();
    $tournament = Tournament::factory()->create(['status' => TournamentStatus::PUBLISHED]);
    $category = Category::factory()->create([
        'tournament_id' => $tournament->id,
        'level' => EducationLevel::SMA,
        'gender' => Gender::PUTRA,
        'max_players' => 12,
        'max_teams_per_school' => 2,
    ]);

    $user = User::factory()->create(['school_id' => $school->id]);
    $user->assignRole(UserRole::REGISTRANT->value);

    $this->actingAs($user);

    Livewire::test(Dashboard::class)
        ->set('school_name', $school->name)
        ->set('school_address', 'Jl. Merdeka No. 1')
        ->set('school_city', 'Indramayu')
        ->set('school_province', 'Jawa Barat')
        ->set('principal_name', 'Kepala Sekolah')
        ->set('categoryTeamCounts', [$category->id => 1])
        ->set('teamEstimatedPlayers', [$category->id => [0 => 12]])
        ->set('manager_name', 'Manajer')
        ->set('manager_phone', '081234567890')
        ->set('manager_email', 'mgr@sekolah.sch.id')
        ->call('submitLoiAction')
        ->assertHasNoErrors();

    $team = Team::query()->where('category_id', $category->id)->first();

    expect($team)->not->toBeNull()
        ->and($team?->estimated_players)->toBe(12);
});

test('perkiraan pemain legacy melebihi max_players kategori ditolak saat submit LOI', function () {
    $school = School::factory()->create();
    $tournament = Tournament::factory()->create(['status' => TournamentStatus::PUBLISHED]);
    $category = Category::factory()->create([
        'tournament_id' => $tournament->id,
        'level' => EducationLevel::SMA,
        'gender' => Gender::PUTRA,
        'max_players' => 12,
        'max_teams_per_school' => 2,
    ]);

    $user = User::factory()->create(['school_id' => $school->id]);
    $user->assignRole(UserRole::REGISTRANT->value);

    $this->actingAs($user);

    Livewire::test(Dashboard::class)
        ->set('school_name', $school->name)
        ->set('school_address', 'Jl. Merdeka No. 1')
        ->set('school_city', 'Indramayu')
        ->set('school_province', 'Jawa Barat')
        ->set('principal_name', 'Kepala Sekolah')
        ->set('categoryTeamCounts', [$category->id => 1])
        ->set('estimatedPlayersByCategory', [$category->id => 13])
        ->set('manager_name', 'Manajer')
        ->set('manager_phone', '081234567890')
        ->set('manager_email', 'mgr@sekolah.sch.id')
        ->call('submitLoiAction')
        ->assertHasErrors(['teamEstimatedPlayers']);

    expect(Team::query()->where('category_id', $category->id)->count())->toBe(0);
});

test('submit loi action menolak perkiraan pemain melebihi max_players kategori', function () {
    $school = School::factory()->create();
    $tournament = Tournament::factory()->create(['status' => TournamentStatus::PUBLISHED]);
    $category = Category::factory()->create([
        'tournament_id' => $tournament->id,
        'level' => EducationLevel::SMA,
        'gender' => Gender::PUTRA,
        'max_players' => 12,
        'max_teams_per_school' => 2,
    ]);

    $registration = Registration::factory()->create([
        'school_id' => $school->id,
        'tournament_id' => $tournament->id,
        'status' => RegistrationStatus::DRAFT,
    ]);

    $action = app(SubmitLoi::class);

    expect(fn () => $action->execute(
        $registration,
        [$category->id],
        [
            'manager_name' => 'Manajer',
            'manager_phone' => '081234567890',
            'manager_email' => 'mgr@sekolah.sch.id',
            'principal_name' => 'Kepala Sekolah',
        ],
        [],
        [],
        [],
        [$category->id => 1],
        [$category->id => [0 => 13]]
    ))->toThrow(ValidationException::class);

    expect(Team::query()->where('category_id', $category->id)->count())->toBe(0);
});
