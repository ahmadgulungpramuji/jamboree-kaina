<?php

declare(strict_types=1);

use App\Enums\EducationLevel;
use App\Enums\Gender;
use App\Enums\PaymentStatus;
use App\Enums\TeamStatus;
use App\Enums\TournamentStatus;
use App\Enums\UserRole;
use App\Filament\Pages\BillSimulation;
use App\Livewire\Portal\Dashboard;
use App\Models\Category;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Registration;
use App\Models\School;
use App\Models\ServicePackage;
use App\Models\Setting;
use App\Models\Team;
use App\Models\Tournament;
use App\Models\User;
use App\Support\BrandingTheme;
use Database\Seeders\BrandLogoSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\ServicePackageSeeder;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->seed(ServicePackageSeeder::class);
    BrandingTheme::forgetCache();
});

test('branding theme reads settings and computes accessible foreground contrast', function () {
    Setting::set('branding.accent_color', '#1D4ED8', 'branding');
    Setting::set('contact.committee_phone', '081999888777', 'contact');
    Setting::set('contact.committee_email', 'halo@kaina.id', 'contact');
    Setting::set('contact.social_instagram', 'https://instagram.com/jamboreekaina', 'contact');
    Setting::set('contact.social_tiktok', 'https://tiktok.com/@jamboreekaina', 'contact');
    Setting::set('contact.social_facebook', '', 'contact');
    BrandingTheme::forgetCache();

    $darkAccentTheme = BrandingTheme::current();
    expect($darkAccentTheme['accent'])->toBe('#1D4ED8')
        ->and($darkAccentTheme['accent_fg'])->toBe('#FFFFFF')
        ->and($darkAccentTheme['committee_phone_wa'])->toBe('6281999888777')
        ->and($darkAccentTheme['committee_email'])->toBe('halo@kaina.id')
        ->and($darkAccentTheme['socials'])
        ->toHaveKey('instagram', 'https://instagram.com/jamboreekaina')
        ->toHaveKey('tiktok', 'https://tiktok.com/@jamboreekaina')
        ->not->toHaveKey('facebook');

    Setting::set('branding.accent_color', '#FACC15', 'branding');
    BrandingTheme::forgetCache();

    $lightAccentTheme = BrandingTheme::current();
    expect($lightAccentTheme['accent'])->toBe('#FACC15')
        ->and($lightAccentTheme['accent_fg'])->toBe('#111113');
});

test('home page footer shows configured committee social media links', function () {
    Setting::set('contact.social_instagram', 'https://instagram.com/jamboreekaina', 'contact');
    Setting::set('contact.social_tiktok', 'https://tiktok.com/@jamboreekaina', 'contact');
    BrandingTheme::forgetCache();

    $this->get('/')
        ->assertSuccessful()
        ->assertSee('https://instagram.com/jamboreekaina', false)
        ->assertSee('https://tiktok.com/@jamboreekaina', false)
        ->assertSee('Jamboree Kaina di Instagram')
        ->assertSee('Jamboree Kaina di TikTok');
});

test('home page footer hides social media links when none are configured', function () {
    BrandingTheme::forgetCache();

    $this->get('/')
        ->assertSuccessful()
        ->assertDontSee('instagram.com')
        ->assertDontSee('Sosial media resmi panitia');
});

test('redesigned public and auth pages render with branding tokens and without admin leaks', function () {
    $tournament = Tournament::factory()->create(['status' => TournamentStatus::PUBLISHED]);
    Category::factory()->create([
        'tournament_id' => $tournament->id,
        'level' => EducationLevel::SMA,
        'gender' => Gender::PUTRA,
        'fee' => 750000,
    ]);

    $this->get('/')
        ->assertSuccessful()
        ->assertSee('Basketball Jamboree')
        ->assertSee('Kuota &amp; Kategori Pertandingan', false)
        ->assertDontSee('/admin')
        ->assertDontSee('Panel Admin');

    $this->get('/jadwal-klasemen')
        ->assertSuccessful()
        ->assertSee('Jadwal Pertandingan')
        ->assertDontSee('/admin');

    $this->get('/login')
        ->assertSuccessful()
        ->assertSee('Masuk ke Portal Pendaftar')
        ->assertDontSee('Panitia')
        ->assertDontSee('/admin');

    $this->get('/register')
        ->assertSuccessful()
        ->assertSee('Buat Akun Pendaftar')
        ->assertDontSee('/admin');
});

test('home page stacks the date above the venue, drops the accent pill, and enlarges brand logos', function () {
    Storage::fake('public');
    $this->seed(BrandLogoSeeder::class);

    Tournament::factory()->create([
        'status' => TournamentStatus::PUBLISHED,
        'venue' => 'GOR Darma Ayu, Kabupaten Indramayu, Jawa Barat',
        'starts_on' => '2027-01-24',
        'ends_on' => '2027-01-30',
    ]);

    $response = $this->get('/');

    $response->assertSuccessful()
        ->assertSeeInOrder([
            '24–30 Januari 2027',
            'GOR Darma Ayu, Kabupaten Indramayu, Jawa Barat',
            'logo-kaina.jpg',
            'logo-perbasi.jpg',
        ]);

    $content = (string) $response->getContent();

    // The date is plain text now: the accent badge pill is gone from the hero.
    expect($content)
        ->not->toContain('rounded-full border px-2.5 py-0.5 text-xs font-semibold leading-5 bg-accent-soft')
        // The hero logos render at the enlarged 2xl size.
        ->toContain('height: clamp(4.5rem, 4rem + 2vw, 5.5rem)')
        // The footer logos render at the md size instead of the old sm size.
        ->toContain('height: 40px; width: auto;')
        ->toContain('height: 32px; width: auto;');
});

test('livewire portal dashboard supports live pricing, service steppers, and document filter', function () {
    $school = School::factory()->create();
    $tournament = Tournament::factory()->create(['status' => TournamentStatus::PUBLISHED]);
    $cat = Category::factory()->create([
        'tournament_id' => $tournament->id,
        'level' => EducationLevel::SMP,
        'gender' => Gender::PUTRA,
        'fee' => 500000,
    ]);
    $package = ServicePackage::query()->where('is_active', true)->first()
        ?? ServicePackage::factory()->create([
            'tournament_id' => $tournament->id,
            'is_active' => true,
        ]);

    $user = User::factory()->create(['school_id' => $school->id]);
    $user->assignRole(UserRole::REGISTRANT->value);

    $this->actingAs($user);

    Livewire::test(Dashboard::class)
        ->set('selectedCategories', [$cat->id])
        ->call('incrementService', $package->id)
        ->call('incrementService', $package->id)
        ->call('decrementService', $package->id)
        ->assertSet("selectedServices.{$package->id}", 1)
        ->call('setDocFilter', 'rejected')
        ->assertSet('docFilter', 'rejected')
        ->assertSee('500.000');
});

test('redesigned invoice and roster pdf routes render successfully', function () {
    $school = School::factory()->create();
    $tournament = Tournament::factory()->create(['status' => TournamentStatus::PUBLISHED]);
    $category = Category::factory()->create(['tournament_id' => $tournament->id]);
    $registration = Registration::factory()->create([
        'tournament_id' => $tournament->id,
        'school_id' => $school->id,
    ]);
    $team = Team::factory()->create([
        'registration_id' => $registration->id,
        'category_id' => $category->id,
    ]);
    $invoice = Invoice::factory()->create([
        'registration_id' => $registration->id,
    ]);

    $user = User::factory()->create(['school_id' => $school->id]);
    $user->assignRole(UserRole::REGISTRANT->value);

    $this->actingAs($user)
        ->get(route('invoices.pdf', $invoice))
        ->assertSuccessful()
        ->assertHeader('content-type', 'application/pdf');

    $this->actingAs($user)
        ->get(route('teams.roster_pdf', $team))
        ->assertSuccessful()
        ->assertHeader('content-type', 'application/pdf');
});

test('admin bill simulation stepper updates team count and projection', function () {
    $tournament = Tournament::factory()->create(['status' => TournamentStatus::PUBLISHED]);
    $category = Category::factory()->create([
        'tournament_id' => $tournament->id,
        'fee' => 600000,
    ]);

    $admin = User::factory()->create();
    $admin->assignRole(UserRole::SUPER_ADMIN->value);

    $this->actingAs($admin, 'admin');

    Livewire::test(BillSimulation::class)
        ->set('tournament_id', $tournament->id)
        ->call('incrementTeamCount', $category->id)
        ->call('incrementTeamCount', $category->id)
        ->call('decrementTeamCount', $category->id)
        ->assertSet("team_counts.{$category->id}", 1)
        ->assertSee('600.000');
});

test('redesigned admin welcome, login, and command center dashboard render without n plus one errors', function () {
    $adminPath = '/'.trim((string) config('app.admin.path', 'admin-jambore'), '/');

    $this->get($adminPath)
        ->assertSuccessful()
        ->assertSee('Pusat Komando Panitia')
        ->assertSee('Masuk ke Panel Admin')
        ->assertDontSee('/portal')
        ->assertDontSee('/register');

    $this->get($adminPath.'/login')
        ->assertSuccessful()
        ->assertSee('Kaina Jamboree 2027')
        ->assertSee($adminPath);

    $tournament = Tournament::factory()->create([
        'status' => TournamentStatus::PUBLISHED,
        'name' => 'Jamboree Kaina 2027',
    ]);
    $category = Category::factory()->create(['tournament_id' => $tournament->id]);
    $school = School::factory()->create(['name' => 'SMAN 1 Indramayu']);
    $registration = Registration::factory()->create([
        'tournament_id' => $tournament->id,
        'school_id' => $school->id,
    ]);
    Team::factory()->create([
        'registration_id' => $registration->id,
        'category_id' => $category->id,
        'status' => TeamStatus::ROSTER_SUBMITTED,
    ]);
    $invoice = Invoice::factory()->create(['registration_id' => $registration->id]);
    Payment::factory()->create([
        'invoice_id' => $invoice->id,
        'status' => PaymentStatus::PENDING,
    ]);

    $admin = User::factory()->create();
    $admin->assignRole(UserRole::SUPER_ADMIN->value);

    $this->actingAs($admin, 'admin')
        ->get($adminPath.'/dashboard')
        ->assertSuccessful()
        ->assertSee('Pusat Komando Panitia')
        ->assertSee('Kuota per Kategori')
        ->assertSee('Antrian Menunggu Tindakan')
        ->assertSee('SMAN 1 Indramayu');
});
