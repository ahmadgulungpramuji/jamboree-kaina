<?php

declare(strict_types=1);

use App\Enums\TournamentStatus;
use App\Enums\UserRole;
use App\Filament\Pages\BillSimulation;
use App\Filament\Pages\Dashboard;
use App\Filament\Pages\SystemSettings;
use App\Filament\Resources\CategoryResource;
use App\Filament\Resources\DiscountRuleResource;
use App\Filament\Resources\DocumentTemplateResource;
use App\Filament\Resources\InvitationResource;
use App\Filament\Resources\PaymentAccountResource;
use App\Filament\Resources\RegistrationResource;
use App\Filament\Resources\RegistrationResource\Pages\ListRegistrations;
use App\Filament\Resources\SchoolResource;
use App\Filament\Resources\SchoolResource\Pages\EditSchool;
use App\Filament\Resources\SchoolResource\RelationManagers\RegistrantAccountsRelationManager;
use App\Filament\Resources\ServicePackageResource;
use App\Filament\Resources\TeamVerificationResource;
use App\Filament\Resources\TournamentResource;
use App\Models\Category;
use App\Models\Invitation;
use App\Models\Registration;
use App\Models\School;
use App\Models\ServicePackage;
use App\Models\Setting;
use App\Models\Team;
use App\Models\Tournament;
use App\Models\TournamentGroup;
use App\Models\TournamentMatch;
use App\Models\User;
use App\Support\BrandingTheme;
use Database\Seeders\RoleSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
});

test('super admin can access all admin foundation resources and simulation', function () {
    $admin = User::factory()->create();
    $admin->assignRole(UserRole::SUPER_ADMIN->value);

    $this->actingAs($admin, 'admin');

    $this->get(Dashboard::getUrl())->assertSuccessful()->assertSee('Antrian Verifikasi Tim');
    $this->get(TournamentResource::getUrl('index'))->assertSuccessful();
    $this->get(CategoryResource::getUrl('index'))->assertSuccessful();
    $this->get(SchoolResource::getUrl('index'))->assertSuccessful();
    $this->get(DiscountRuleResource::getUrl('index'))->assertSuccessful();
    $this->get(PaymentAccountResource::getUrl('index'))->assertSuccessful();
    $this->get(DocumentTemplateResource::getUrl('index'))->assertSuccessful();
    $this->get(BillSimulation::getUrl())->assertSuccessful();
    $this->get(SystemSettings::getUrl())->assertSuccessful();
    $this->get(RegistrationResource::getUrl('index'))->assertSuccessful();
    $this->get(TeamVerificationResource::getUrl('index'))->assertSuccessful();
});

test('school edit page shows the registrant accounts relation manager', function () {
    $admin = User::factory()->create();
    $admin->assignRole(UserRole::SUPER_ADMIN->value);

    $this->actingAs($admin, 'admin');

    $school = School::factory()->create();
    User::factory()->create(['school_id' => $school->id, 'email' => 'pelatih@example.com']);

    Livewire::test(RegistrantAccountsRelationManager::class, [
        'ownerRecord' => $school,
        'pageClass' => EditSchool::class,
    ])
        ->loadTable()
        ->assertSuccessful()
        ->assertSee('pelatih@example.com');
});

test('invitation list shows the linked registrant account', function () {
    $admin = User::factory()->create();
    $admin->assignRole(UserRole::SUPER_ADMIN->value);

    $this->actingAs($admin, 'admin');

    $school = School::factory()->create();
    User::factory()->create(['school_id' => $school->id, 'email' => 'pelatih@example.com']);
    Invitation::factory()->create(['school_id' => $school->id]);

    $this->get(InvitationResource::getUrl('index'))
        ->assertSuccessful()
        ->assertSee('pelatih@example.com');
});

test('registration list selects the published tournament for the export action', function () {
    $admin = User::factory()->create();
    $admin->assignRole(UserRole::SUPER_ADMIN->value);

    $this->actingAs($admin, 'admin');

    Tournament::factory()->create(['status' => TournamentStatus::ARCHIVED]);
    $published = Tournament::factory()->create(['status' => TournamentStatus::PUBLISHED]);

    Livewire::test(ListRegistrations::class)
        ->assertActionExists('exportExcel')
        ->assertActionHasUrl('exportExcel', route('admin.export.registrations', $published));
});

test('committee cannot access system settings and bill simulation pages', function () {
    $committee = User::factory()->create();
    $committee->assignRole(UserRole::COMMITTEE->value);

    $this->actingAs($committee, 'admin');

    expect(SystemSettings::canAccess())->toBeFalse()
        ->and(BillSimulation::canAccess())->toBeFalse();
    $this->get(SystemSettings::getUrl())->assertForbidden();
    $this->get(BillSimulation::getUrl())->assertForbidden();
});

test('super admin can save committee social media settings', function () {
    $admin = User::factory()->create();
    $admin->assignRole(UserRole::SUPER_ADMIN->value);

    $this->actingAs($admin, 'admin');

    Livewire::test(SystemSettings::class)
        ->fillForm([
            'social_facebook' => 'https://facebook.com/jamboreekaina',
            'social_instagram' => 'https://instagram.com/jamboreekaina',
            'social_tiktok' => 'https://tiktok.com/@jamboreekaina',
            'social_youtube' => 'https://youtube.com/@jamboreekaina',
            'social_x' => 'https://x.com/jamboreekaina',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(Setting::get('contact.social_facebook'))->toBe('https://facebook.com/jamboreekaina')
        ->and(Setting::get('contact.social_instagram'))->toBe('https://instagram.com/jamboreekaina')
        ->and(Setting::get('contact.social_tiktok'))->toBe('https://tiktok.com/@jamboreekaina')
        ->and(Setting::get('contact.social_youtube'))->toBe('https://youtube.com/@jamboreekaina')
        ->and(Setting::get('contact.social_x'))->toBe('https://x.com/jamboreekaina');
});

test('committee social media settings require valid urls', function () {
    $admin = User::factory()->create();
    $admin->assignRole(UserRole::SUPER_ADMIN->value);

    $this->actingAs($admin, 'admin');

    Livewire::test(SystemSettings::class)
        ->fillForm([
            'social_instagram' => 'bukan-url',
        ])
        ->call('save')
        ->assertHasFormErrors(['social_instagram']);

    expect(Setting::get('contact.social_instagram', ''))->toBe('');
});

test('branding theme validates accent contrast ratio', function () {
    expect(BrandingTheme::meetsContrastRequirement('#ea580c'))->toBeTrue()
        ->and(BrandingTheme::meetsContrastRequirement('#111113'))->toBeTrue()
        ->and(BrandingTheme::meetsContrastRequirement('#999999'))->toBeFalse()
        ->and(BrandingTheme::meetsContrastRequirement('invalid'))->toBeFalse();
});

test('bill simulation includes service packages in grand total', function () {
    $superAdmin = User::factory()->create();
    $superAdmin->assignRole(UserRole::SUPER_ADMIN->value);
    $this->actingAs($superAdmin, 'admin');

    $tournament = Tournament::factory()->create();
    $category = Category::factory()->create([
        'tournament_id' => $tournament->id,
        'fee' => 1000000,
    ]);
    $package = ServicePackage::create([
        'tournament_id' => $tournament->id,
        'name' => 'Paket Hotel',
        'type' => 'hotel',
        'unit_price' => 250000,
        'unit' => 'orang',
        'is_active' => true,
    ]);

    Livewire::test(BillSimulation::class)
        ->set('tournament_id', $tournament->id)
        ->call('incrementTeamCount', $category->id)
        ->call('incrementPackageCount', $package->id)
        ->call('incrementPackageCount', $package->id)
        ->assertSet('simulationResult.subtotal', 1000000)
        ->assertSet('simulationResult.package_total', 500000)
        ->assertSet('simulationResult.grand_total', 1500000);
});

test('super admin has full control while committee is restricted on service packages, teams, groups, and matches', function () {
    $superAdmin = User::factory()->create();
    $superAdmin->assignRole(UserRole::SUPER_ADMIN->value);

    $committee = User::factory()->create();
    $committee->assignRole(UserRole::COMMITTEE->value);

    $school = School::factory()->create();
    $otherSchool = School::factory()->create();

    $registrant = User::factory()->create(['school_id' => $school->id]);
    $registrant->assignRole(UserRole::REGISTRANT->value);

    $tournament = Tournament::factory()->create();
    $category = Category::factory()->create(['tournament_id' => $tournament->id]);
    $registration = Registration::factory()->create([
        'tournament_id' => $tournament->id,
        'school_id' => $school->id,
    ]);
    $team = Team::factory()->create([
        'registration_id' => $registration->id,
        'category_id' => $category->id,
    ]);
    $otherRegistration = Registration::factory()->create([
        'tournament_id' => $tournament->id,
        'school_id' => $otherSchool->id,
    ]);
    $otherTeam = Team::factory()->create([
        'registration_id' => $otherRegistration->id,
        'category_id' => $category->id,
    ]);

    $servicePackage = ServicePackage::create([
        'tournament_id' => $tournament->id,
        'name' => 'Paket Hotel',
        'type' => 'hotel',
        'unit_price' => 500000,
        'unit' => 'orang',
        'is_active' => true,
    ]);

    $group = TournamentGroup::create([
        'category_id' => $category->id,
        'division' => 'open',
        'name' => 'Grup A',
    ]);

    $match = TournamentMatch::create([
        'category_id' => $category->id,
        'division' => 'open',
        'round' => 'group_stage',
        'match_number' => 1,
        'status' => 'scheduled',
    ]);

    // Super Admin
    $this->actingAs($superAdmin, 'admin');
    $this->get(TeamVerificationResource::getUrl('edit', ['record' => $team]))->assertSuccessful();
    expect(SystemSettings::canAccess())->toBeTrue()
        ->and(ServicePackageResource::canCreate())->toBeTrue()
        ->and(ServicePackageResource::canEdit($servicePackage))->toBeTrue()
        ->and(ServicePackageResource::canDelete($servicePackage))->toBeTrue()
        ->and($superAdmin->can('delete', $servicePackage))->toBeTrue()
        ->and($superAdmin->can('delete', $team))->toBeTrue()
        ->and($superAdmin->can('delete', $group))->toBeTrue()
        ->and($superAdmin->can('delete', $match))->toBeTrue();

    // Committee
    $this->actingAs($committee, 'admin');
    expect(ServicePackageResource::canCreate())->toBeFalse()
        ->and(ServicePackageResource::canEdit($servicePackage))->toBeFalse()
        ->and(ServicePackageResource::canDelete($servicePackage))->toBeFalse()
        ->and($committee->can('view', $servicePackage))->toBeTrue()
        ->and($committee->can('create', ServicePackage::class))->toBeFalse()
        ->and($committee->can('update', $servicePackage))->toBeFalse()
        ->and($committee->can('delete', $servicePackage))->toBeFalse()
        ->and($committee->can('update', $team))->toBeTrue()
        ->and($committee->can('delete', $team))->toBeFalse()
        ->and($committee->can('update', $group))->toBeTrue()
        ->and($committee->can('delete', $group))->toBeFalse()
        ->and($committee->can('update', $match))->toBeTrue()
        ->and($committee->can('delete', $match))->toBeFalse();

    // Registrant hanya bisa melihat/edit tim sekolah sendiri, tidak bisa akses master/pertandingan
    expect($registrant->can('view', $team))->toBeTrue()
        ->and($registrant->can('update', $team))->toBeTrue()
        ->and($registrant->can('delete', $team))->toBeFalse()
        ->and($registrant->can('view', $otherTeam))->toBeFalse()
        ->and($registrant->can('viewAny', ServicePackage::class))->toBeFalse()
        ->and($registrant->can('viewAny', TournamentGroup::class))->toBeFalse()
        ->and($registrant->can('viewAny', TournamentMatch::class))->toBeFalse();
});
