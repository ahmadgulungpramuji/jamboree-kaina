<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\EducationLevel;
use App\Enums\Gender;
use App\Enums\TournamentStatus;
use App\Enums\UserRole;
use App\Livewire\Portal\Dashboard;
use App\Models\Category;
use App\Models\School;
use App\Models\Tournament;
use App\Models\User;
use App\Services\PublicSchoolRegionService;
use Database\Seeders\RoleSeeder;
use Database\Seeders\ServicePackageSeeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->seed(ServicePackageSeeder::class);
    Cache::flush();
});

test('public school region service searches devapi schools with jenjang filter and caches responses', function () {
    Http::fake([
        'https://sekolah.devapi.id/sekolah*' => Http::response([
            'success' => true,
            'data' => [
                [
                    'npsn' => '20215977',
                    'nama' => 'SMA NEGERI 1 INDRAMAYU',
                    'bentukPendidikan' => 'SMA',
                    'statusSatuanPendidikan' => 'NEGERI',
                    'alamat' => [
                        'jalan' => 'Jl. Soekarno Hatta No. 1',
                        'nama_desa' => 'PEKANDANGAN',
                        'nama_kecamatan' => 'INDRAMAYU',
                        'nama_kabupaten' => 'KAB. INDRAMAYU',
                        'nama_provinsi' => 'JAWA BARAT',
                        'kode_wilayah' => 321215,
                    ],
                ],
            ],
        ], 200),
    ]);

    $service = app(PublicSchoolRegionService::class);
    $results = $service->searchSchools('SMAN 1 Indramayu', 'SMA');

    expect($results)->toHaveCount(1)
        ->and($results[0]['npsn'])->toBe('20215977')
        ->and($results[0]['jenis'])->toBe('SMA')
        ->and($results[0]['province_id'])->toBe('32')
        ->and($results[0]['regency_id'])->toBe('32.12')
        ->and($results[0]['district_id'])->toBe('32.12.15')
        ->and($results[0]['regency_name'])->toBe('Kabupaten Indramayu')
        ->and($results[0]['province_name'])->toBe('Jawa Barat');

    // Second call served from cache
    $service->searchSchools('SMAN 1 Indramayu', 'SMA');
    Http::assertSentCount(1);
});

test('portal lookup endpoint returns devapi schools with kabupaten name and jenjang filter', function () {
    Http::fake([
        'https://sekolah.devapi.id/sekolah*' => Http::response([
            'success' => true,
            'data' => [
                [
                    'npsn' => '20215977',
                    'nama' => 'SMA NEGERI 1 INDRAMAYU',
                    'bentukPendidikan' => 'SMA',
                    'statusSatuanPendidikan' => 'NEGERI',
                    'alamat' => [
                        'jalan' => 'Jl. Soekarno Hatta No. 1',
                        'nama_desa' => 'PEKANDANGAN',
                        'nama_kecamatan' => 'INDRAMAYU',
                        'nama_kabupaten' => 'KAB. INDRAMAYU',
                        'nama_provinsi' => 'JAWA BARAT',
                        'kode_wilayah' => 321215,
                    ],
                ],
            ],
        ], 200),
    ]);

    $school = School::factory()->create();
    $user = User::factory()->create(['school_id' => $school->id]);
    $user->assignRole(UserRole::REGISTRANT->value);

    $response = $this->actingAs($user)
        ->getJson(route('portal.lookup.schools', ['q' => 'indramayu', 'jenis' => 'SMA']));

    $response->assertSuccessful()
        ->assertJsonPath('data.0.npsn', '20215977')
        ->assertJsonPath('data.0.name', 'SMA NEGERI 1 INDRAMAYU')
        ->assertJsonPath('data.0.jenis', 'SMA')
        ->assertJsonPath('data.0.regency_name', 'Kabupaten Indramayu')
        ->assertJsonPath('data.0.province_name', 'Jawa Barat');
});

test('portal loi supports wilayah.id cascading regions and school auto-fill with nullable npsn for combined schools', function () {
    Http::fake([
        'https://wilayah.id/api/provinces.json' => Http::response([
            'data' => [
                ['code' => '32', 'name' => 'Jawa Barat'],
            ],
        ], 200),
        'https://wilayah.id/api/regencies/32.json' => Http::response([
            'data' => [
                ['code' => '32.12', 'name' => 'Kabupaten Indramayu'],
            ],
        ], 200),
        'https://wilayah.id/api/districts/32.12.json' => Http::response([
            'data' => [
                ['code' => '32.12.15', 'name' => 'Indramayu'],
            ],
        ], 200),
        'https://wilayah.id/api/villages/32.12.15.json' => Http::response([
            'data' => [
                ['code' => '32.12.15.2001', 'name' => 'Pekandangan'],
            ],
        ], 200),
        'https://sekolah.devapi.id/sekolah*' => Http::response([
            'success' => true,
            'data' => [
                [
                    'npsn' => '20215977',
                    'nama' => 'SMA KAINA INDRAMAYU',
                    'bentukPendidikan' => 'SMA',
                    'statusSatuanPendidikan' => 'SWASTA',
                    'alamat' => [
                        'jalan' => 'Jl. Soekarno Hatta No. 1',
                        'nama_desa' => 'PEKANDANGAN',
                        'nama_kecamatan' => 'INDRAMAYU',
                        'nama_kabupaten' => 'KAB. INDRAMAYU',
                        'nama_provinsi' => 'JAWA BARAT',
                        'kode_wilayah' => 321215,
                    ],
                ],
            ],
        ], 200),
    ]);

    $school = School::factory()->create([
        'name' => 'Sekolah Belum Diisi #1',
        'city' => '-',
        'province' => 'Jawa Barat',
    ]);
    $tournament = Tournament::factory()->create(['status' => TournamentStatus::PUBLISHED]);
    $catSd = Category::factory()->create(['tournament_id' => $tournament->id, 'level' => EducationLevel::SD, 'gender' => Gender::PUTRA]);
    $catSmp = Category::factory()->create(['tournament_id' => $tournament->id, 'level' => EducationLevel::SMP, 'gender' => Gender::PUTRA]);
    $catSma = Category::factory()->create(['tournament_id' => $tournament->id, 'level' => EducationLevel::SMA, 'gender' => Gender::PUTRA]);

    $user = User::factory()->create(['school_id' => $school->id]);
    $user->assignRole(UserRole::REGISTRANT->value);

    $this->actingAs($user);

    Livewire::test(Dashboard::class)
        ->call('selectSchoolFromApi', '20215977')
        ->assertSet('school_name', 'SMA KAINA INDRAMAYU')
        ->assertSet('school_npsn', '20215977')
        ->assertSet('school_province', 'Jawa Barat')
        ->assertSet('school_city', 'Kabupaten Indramayu')
        ->assertSet('school_district', 'Indramayu')
        ->assertSet('school_village', 'Pekandangan')
        // Combined SD + SMP + SMA institution clears NPSN to null
        ->set('school_name', 'Yayasan Pendidikan Kaina (SD-SMP-SMA)')
        ->set('school_npsn', '')
        ->set('school_postal_code', '45216')
        ->set('principal_name', 'Dr. Ahmad')
        ->set('manager_name', 'Coach Budi')
        ->set('manager_phone', '081234567890')
        ->set('manager_email', 'budi@kaina.sch.id')
        ->set('selectedCategories', [$catSd->id, $catSmp->id, $catSma->id])
        ->call('submitLoiAction')
        ->assertHasNoErrors();

    $school->refresh();

    expect($school->name)->toBe('Yayasan Pendidikan Kaina (SD-SMP-SMA)')
        ->and($school->npsn)->toBeNull()
        ->and($school->province_code)->toBe('32')
        ->and($school->regency_code)->toBe('32.12')
        ->and($school->district_code)->toBe('32.12.15')
        ->and($school->district)->toBe('Indramayu')
        ->and($school->village_code)->toBe('32.12.15.2001')
        ->and($school->village)->toBe('Pekandangan')
        ->and($school->postal_code)->toBe('45216')
        ->and($school->level_flags)->toBe(['sd', 'smp', 'sma']);
});
