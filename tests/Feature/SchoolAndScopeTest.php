<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Models\School;
use App\Models\User;
use Database\Seeders\InvitedSchoolsSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\TournamentSeeder;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
});

test('invited schools seeder only loads the 24 invited schools', function () {
    $this->seed(TournamentSeeder::class);
    $this->seed(InvitedSchoolsSeeder::class);

    expect(School::count())->toBe(24);
});

test('school scope restricts registrant to their own school while super admin can view all', function () {
    $schoolA = School::factory()->create(['name' => 'SMA A Indramayu', 'city' => 'Indramayu']);
    $schoolB = School::factory()->create(['name' => 'SMA B Cirebon', 'city' => 'Cirebon']);

    $registrant = User::factory()->create(['school_id' => $schoolA->id]);
    $registrant->assignRole(UserRole::REGISTRANT->value);

    $superAdmin = User::factory()->create();
    $superAdmin->assignRole(UserRole::SUPER_ADMIN->value);

    // As Registrant: only School A is returned
    $this->actingAs($registrant);
    $visibleSchoolsForRegistrant = School::all();
    expect($visibleSchoolsForRegistrant)->toHaveCount(1)
        ->and($visibleSchoolsForRegistrant->first()->id)->toBe($schoolA->id);

    // As Super Admin: all schools are returned
    $this->actingAs($superAdmin);
    $visibleSchoolsForAdmin = School::all();
    expect($visibleSchoolsForAdmin->count())->toBeGreaterThanOrEqual(2);
});
