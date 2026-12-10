<?php

declare(strict_types=1);

use App\Actions\ClaimInvitation;
use App\Actions\SubmitLoi;
use App\Enums\EducationLevel;
use App\Enums\EntryPath;
use App\Enums\Gender;
use App\Enums\InvitationStatus;
use App\Enums\RegistrationStatus;
use App\Enums\TournamentStatus;
use App\Enums\UserRole;
use App\Livewire\Portal\Dashboard;
use App\Models\Category;
use App\Models\Invitation;
use App\Models\Registration;
use App\Models\School;
use App\Models\Tournament;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
});

function registrantFor(?School $school = null): User
{
    $user = User::factory()->create(['school_id' => $school?->id]);
    $user->assignRole(UserRole::REGISTRANT->value);

    return $user;
}

test('guest is redirected to login when opening the invitation claim link', function () {
    $invitation = Invitation::factory()->create();

    $this->get(route('invitations.start', ['token' => $invitation->token]))
        ->assertRedirect(route('login'));
});

test('claim confirmation screen shows the invited school before binding the account', function () {
    $school = School::factory()->create(['name' => 'SMA Negeri 1 Indramayu']);
    $invitation = Invitation::factory()->create(['school_id' => $school->id]);
    $user = registrantFor();

    $this->actingAs($user)
        ->get(route('invitations.start', ['token' => $invitation->token]))
        ->assertOk()
        ->assertSee('Konfirmasi Keikutsertaan')
        ->assertSee('SMA Negeri 1 Indramayu')
        ->assertSee('Undangan Jalur Prestasi')
        ->assertSee($user->email);
});

test('registrant claims invitation and registration is marked as invited', function () {
    $school = School::factory()->create();
    $tournament = Tournament::factory()->create(['loi_deadline' => now()->addMonth()]);
    $invitation = Invitation::factory()->create([
        'school_id' => $school->id,
        'tournament_id' => $tournament->id,
        'status' => InvitationStatus::SENT,
    ]);

    $user = registrantFor();

    $this->actingAs($user)
        ->post(route('invitations.claim', ['token' => $invitation->token]))
        ->assertRedirect(route('portal.dashboard', ['tab' => 'loi']));

    $user->refresh();

    expect($user->school_id)->toBe($school->id);

    $registration = Registration::withoutGlobalScopes()
        ->where('tournament_id', $tournament->id)
        ->where('school_id', $school->id)
        ->firstOrFail();

    expect($registration->invitation_id)->toBe($invitation->id)
        ->and($registration->entry_path)->toBe(EntryPath::INVITED)
        ->and($invitation->fresh()->status)->toBe(InvitationStatus::OPENED);
});

test('account already linked to the invited school is sent straight to the portal', function () {
    $school = School::factory()->create();
    $invitation = Invitation::factory()->create(['school_id' => $school->id]);

    $user = registrantFor($school);

    $this->actingAs($user)
        ->get(route('invitations.start', ['token' => $invitation->token]))
        ->assertRedirect(route('portal.dashboard', ['tab' => 'loi']));
});

test('account linked to another school cannot claim the invitation', function () {
    $invitedSchool = School::factory()->create();
    $otherSchool = School::factory()->create();
    $invitation = Invitation::factory()->create(['school_id' => $invitedSchool->id]);

    $user = registrantFor($otherSchool);

    $this->actingAs($user)
        ->post(route('invitations.claim', ['token' => $invitation->token]))
        ->assertSessionHasErrors('invitation');

    $user->refresh();

    expect($user->school_id)->toBe($otherSchool->id)
        ->and(Registration::withoutGlobalScopes()->where('school_id', $invitedSchool->id)->exists())->toBeFalse();
});

test('a second account cannot claim a school that already has one', function () {
    $school = School::factory()->create();
    $invitation = Invitation::factory()->create(['school_id' => $school->id]);

    User::factory()->create(['school_id' => $school->id]);
    $user = registrantFor();

    expect(fn () => app(ClaimInvitation::class)->execute($invitation, $user))
        ->toThrow(ValidationException::class);
});

test('placeholder school is discarded when its registration is still empty', function () {
    $placeholder = School::factory()->create(['name' => 'Sekolah Belum Diisi (#99)']);
    $invitedSchool = School::factory()->create();
    $tournament = Tournament::factory()->create(['loi_deadline' => now()->addMonth()]);

    Registration::factory()->create([
        'tournament_id' => $tournament->id,
        'school_id' => $placeholder->id,
        'status' => RegistrationStatus::DRAFT,
    ]);

    $invitation = Invitation::factory()->create([
        'school_id' => $invitedSchool->id,
        'tournament_id' => $tournament->id,
    ]);

    $user = registrantFor($placeholder);

    app(ClaimInvitation::class)->execute($invitation, $user);

    expect(School::withoutGlobalScopes()->find($placeholder->id))->toBeNull()
        ->and($user->fresh()->school_id)->toBe($invitedSchool->id)
        ->and(Registration::withoutGlobalScopes()->where('school_id', $invitedSchool->id)->exists())->toBeTrue();
});

test('declined invitation cannot be claimed', function () {
    $invitation = Invitation::factory()->create(['status' => InvitationStatus::DECLINED]);
    $user = registrantFor();

    expect(fn () => app(ClaimInvitation::class)->execute($invitation, $user))
        ->toThrow(ValidationException::class);
});

test('invitation past the LOI deadline cannot be claimed', function () {
    $tournament = Tournament::factory()->create(['loi_deadline' => now()->subDay()]);
    $invitation = Invitation::factory()->create([
        'tournament_id' => $tournament->id,
        'status' => InvitationStatus::SENT,
    ]);
    $user = registrantFor();

    expect(fn () => app(ClaimInvitation::class)->execute($invitation, $user))
        ->toThrow(ValidationException::class);
});

test('submitting LOI confirms the linked invitation', function () {
    $tournament = Tournament::factory()->create(['loi_deadline' => now()->addMonth()]);
    $school = School::factory()->create();
    $category = Category::factory()->create([
        'tournament_id' => $tournament->id,
        'level' => EducationLevel::SMA,
        'gender' => Gender::PUTRA,
    ]);

    $invitation = Invitation::factory()->create([
        'tournament_id' => $tournament->id,
        'school_id' => $school->id,
        'status' => InvitationStatus::OPENED,
        'invited_category_ids' => [$category->id],
    ]);

    $registration = Registration::factory()->create([
        'tournament_id' => $tournament->id,
        'school_id' => $school->id,
        'invitation_id' => $invitation->id,
        'entry_path' => EntryPath::INVITED,
    ]);

    app(SubmitLoi::class)->execute(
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
        [$category->id => 1]
    );

    expect($invitation->fresh()->status)->toBe(InvitationStatus::CONFIRMED);
});

test('dashboard prefills invited categories and shows the invitation banner', function () {
    $tournament = Tournament::factory()->create(['status' => TournamentStatus::PUBLISHED]);
    $school = School::factory()->create();

    $category = Category::factory()->create([
        'tournament_id' => $tournament->id,
        'level' => EducationLevel::SMA,
        'gender' => Gender::PUTRA,
    ]);

    $invitation = Invitation::factory()->create([
        'tournament_id' => $tournament->id,
        'school_id' => $school->id,
        'invited_category_ids' => [$category->id],
    ]);

    Registration::factory()->create([
        'tournament_id' => $tournament->id,
        'school_id' => $school->id,
        'invitation_id' => $invitation->id,
        'entry_path' => EntryPath::INVITED,
    ]);

    $user = registrantFor($school);

    $this->actingAs($user);

    Livewire::test(Dashboard::class)
        ->assertSet('categoryTeamCounts.'.$category->id, 1)
        ->assertSee('Undangan Jalur Prestasi');
});

test('portal never labels non-invited teams as a separate division', function () {
    $tournament = Tournament::factory()->create(['status' => TournamentStatus::PUBLISHED]);
    $school = School::factory()->create();

    Category::factory()->create([
        'tournament_id' => $tournament->id,
        'level' => EducationLevel::SMA,
        'gender' => Gender::PUTRA,
    ]);

    Registration::factory()->create([
        'tournament_id' => $tournament->id,
        'school_id' => $school->id,
        'entry_path' => EntryPath::OPEN,
    ]);

    $user = registrantFor($school);
    $this->actingAs($user);

    Livewire::test(Dashboard::class)
        ->assertDontSee('Divisi Umum')
        ->assertDontSee('Jalur Pendaftaran Umum');
});
