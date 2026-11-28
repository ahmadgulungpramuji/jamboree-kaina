<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Models\School;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SchoolSeeder;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
});

test('school seeder loads 43 target schools with regional groups', function () {
    $this->seed(SchoolSeeder::class);

    expect(School::count())->toBeGreaterThanOrEqual(43);

    $jabarSchools = School::where('region_group', 'Jawa Barat')->count();
    $cirebonSchools = School::where('region_group', 'Wilayah III Cirebon')->count();
    $purwakartaSchools = School::where('region_group', 'Purwakarta')->count();
    $jogjaSchools = School::where('region_group', 'DI Yogyakarta')->count();
    $malangSchools = School::where('region_group', 'Malang Raya')->count();

    expect($jabarSchools)->toBe(10)
        ->and($cirebonSchools)->toBe(11)
        ->and($purwakartaSchools)->toBe(6)
        ->and($jogjaSchools)->toBe(12)
        ->and($malangSchools)->toBe(12);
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
